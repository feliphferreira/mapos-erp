<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Refresh tokens revogáveis com detecção de reuso para a API REST.
 */
class Refresh_token
{
    public const DURACAO_PADRAO = 2592000;

    public const TOLERANCIA_SEGUNDOS = 10;

    private const TABELA = 'api_refresh_tokens';

    /** @var mixed */
    private $db;

    /** @var callable */
    private $relogio;

    /** @var int */
    private $duracao;

    /** @var bool|null */
    private $ativo = null;

    public function __construct($opcoes = null)
    {
        $opcoes = is_array($opcoes) ? $opcoes : [];
        $this->db = $opcoes['db'] ?? get_instance()->db;
        $this->relogio = $opcoes['relogio'] ?? 'time';
        $this->duracao = (int) ($opcoes['duracao'] ?? ($_ENV['API_REFRESH_TOKEN_EXPIRE_TIME'] ?? self::DURACAO_PADRAO));
        if ($this->duracao <= 0) {
            $this->duracao = self::DURACAO_PADRAO;
        }
    }

    public static function hash($token)
    {
        return hash('sha256', (string) $token);
    }

    public function duracao()
    {
        return $this->duracao;
    }

    public function ensureTable()
    {
        if ($this->ativo !== null) {
            return $this->ativo;
        }

        if (! $this->db->table_exists(self::TABELA)) {
            $this->db->query(
                "CREATE TABLE IF NOT EXISTS `" . self::TABELA . "` (
                    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `usuario_id` INT(11) NOT NULL,
                    `familia` VARCHAR(64) NOT NULL,
                    `token_hash` CHAR(64) NOT NULL,
                    `criado_em` DATETIME NOT NULL,
                    `expira_em` DATETIME NOT NULL,
                    `usado_em` DATETIME NULL DEFAULT NULL,
                    `revogado_em` DATETIME NULL DEFAULT NULL,
                    `ip` VARCHAR(45) NULL DEFAULT NULL,
                    `user_agent` VARCHAR(255) NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_api_refresh_hash` (`token_hash`),
                    KEY `idx_api_refresh_usuario` (`usuario_id`),
                    KEY `idx_api_refresh_familia` (`familia`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        $this->ativo = (bool) $this->db->table_exists(self::TABELA);

        return $this->ativo;
    }

    public function emitir($usuarioId, $ip = null, $userAgent = null, $familia = null)
    {
        if (! $this->ensureTable()) {
            return null;
        }

        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $agora = $this->agora();

        $this->db->insert(self::TABELA, [
            'usuario_id' => (int) $usuarioId,
            'familia' => $familia !== null ? (string) $familia : bin2hex(random_bytes(16)),
            'token_hash' => self::hash($token),
            'criado_em' => $this->data($agora),
            'expira_em' => $this->data($agora + $this->duracao),
            'ip' => $ip !== null ? substr((string) $ip, 0, 45) : null,
            'user_agent' => $userAgent !== null ? substr((string) $userAgent, 0, 255) : null,
        ]);

        return $token;
    }

    public function girar($token, $ip = null, $userAgent = null)
    {
        $token = (string) $token;
        if (! $this->ensureTable() || $token === '') {
            return ['ok' => false, 'motivo' => 'invalido'];
        }

        $linha = $this->db->where('token_hash', self::hash($token))->limit(1)->get(self::TABELA)->row();
        if (! $linha) {
            return ['ok' => false, 'motivo' => 'invalido'];
        }

        $agora = $this->agora();

        if ($linha->revogado_em !== null) {
            return ['ok' => false, 'motivo' => 'revogado'];
        }

        if ($linha->usado_em !== null) {
            if (($agora - strtotime($linha->usado_em)) > self::TOLERANCIA_SEGUNDOS) {
                $this->revogarFamilia($linha->familia);
            }

            return ['ok' => false, 'motivo' => 'reutilizado'];
        }

        if (strtotime($linha->expira_em) <= $agora) {
            return ['ok' => false, 'motivo' => 'expirado'];
        }

        $this->db->where('id', $linha->id)
            ->where('usado_em IS NULL', null, false)
            ->update(self::TABELA, ['usado_em' => $this->data($agora)]);

        if ($this->db->affected_rows() !== 1) {
            return ['ok' => false, 'motivo' => 'reutilizado'];
        }

        return [
            'ok' => true,
            'usuario_id' => (int) $linha->usuario_id,
            'familia' => (string) $linha->familia,
            'refresh_token' => (string) $this->emitir((int) $linha->usuario_id, $ip, $userAgent, $linha->familia),
        ];
    }

    public function familiaDoToken($token)
    {
        $token = (string) $token;
        if (! $this->ensureTable() || $token === '') {
            return null;
        }

        $linha = $this->db->select('familia')->where('token_hash', self::hash($token))->limit(1)->get(self::TABELA)->row();

        return $linha ? (string) $linha->familia : null;
    }

    public function familiaAtiva($familia)
    {
        $familia = (string) $familia;
        if ($familia === '' || ! $this->db->table_exists(self::TABELA)) {
            return true;
        }

        return $this->db->where('familia', $familia)
            ->where('revogado_em IS NOT NULL', null, false)
            ->count_all_results(self::TABELA) === 0;
    }

    public function revogar($token)
    {
        $token = (string) $token;
        if (! $this->ensureTable() || $token === '') {
            return false;
        }

        $linha = $this->db->select('familia')->where('token_hash', self::hash($token))->limit(1)->get(self::TABELA)->row();
        if (! $linha) {
            return false;
        }

        $this->revogarFamilia($linha->familia);

        return true;
    }

    public function revogarFamilia($familia)
    {
        if (! $this->ensureTable() || (string) $familia === '') {
            return;
        }

        $this->db->where('familia', (string) $familia)
            ->where('revogado_em IS NULL', null, false)
            ->update(self::TABELA, ['revogado_em' => $this->data($this->agora())]);
    }

    public function revogarDoUsuario($usuarioId)
    {
        if (! $this->db->table_exists(self::TABELA)) {
            return;
        }

        $this->db->where('usuario_id', (int) $usuarioId)
            ->where('revogado_em IS NULL', null, false)
            ->update(self::TABELA, ['revogado_em' => $this->data($this->agora())]);
    }

    private function agora()
    {
        return (int) call_user_func($this->relogio);
    }

    private function data($timestamp)
    {
        return date('Y-m-d H:i:s', (int) $timestamp);
    }
}
