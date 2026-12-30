<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Limite de tentativas de login (adaptado da v5.3.2).
 * Cria a tabela login_attempts automaticamente de forma idempotente caso ainda não exista.
 */
class Limite_login
{
    public const LIMITE_EMAIL = 5;

    public const LIMITE_IP = 20;

    public const BLOQUEIO_INICIAL_SEGUNDOS = 60;

    public const BLOQUEIO_MAXIMO_SEGUNDOS = 3600;

    public const JANELA_SEGUNDOS = 3600;

    public const MENSAGEM = 'Muitas tentativas de acesso. Aguarde alguns minutos e tente novamente.';

    private const TABELA = 'login_attempts';

    private const ESCOPOS = ['usuario', 'cliente', 'confirmacao', 'reset'];

    private const ROTULOS = [
        'usuario' => 'painel',
        'cliente' => 'área do cliente',
        'confirmacao' => 'confirmação de senha',
        'reset' => 'recuperação de senha',
    ];

    /** @var mixed */
    private $db;

    /** @var callable */
    private $auditar;

    /** @var callable */
    private $relogio;

    /** @var string */
    private $segredo;

    /** @var bool|null */
    private $ativo = null;

    public function __construct($opcoes = null)
    {
        $opcoes = is_array($opcoes) ? $opcoes : [];
        $ci = &get_instance();

        $this->db = $opcoes['db'] ?? $ci->db;
        $this->auditar = $opcoes['auditar'] ?? [$this, 'auditarNoBanco'];
        $this->relogio = $opcoes['relogio'] ?? 'time';
        $this->segredo = (string) ($opcoes['segredo'] ?? config_item('encryption_key'));
    }

    public static function duracaoBloqueio(int $falhas, int $limite): int
    {
        if ($falhas < $limite) {
            return 0;
        }

        $expoente = min($falhas - $limite, 16);

        return (int) min(self::BLOQUEIO_INICIAL_SEGUNDOS * (2 ** $expoente), self::BLOQUEIO_MAXIMO_SEGUNDOS);
    }

    public function bloqueado(string $escopo, ?string $email, string $ip): bool
    {
        return $this->segundosRestantes($escopo, $email, $ip) > 0;
    }

    public function segundosRestantes(string $escopo, ?string $email, string $ip): int
    {
        if (! $this->ativo()) {
            return 0;
        }

        $agora = $this->agora();
        $restantes = 0;

        foreach ($this->chaves($escopo, $email, $ip) as $par) {
            $tipo = $par[0];
            $chave = $par[1];
            $linha = $this->linha($escopo, $tipo, $chave);
            if ($linha && $linha->bloqueado_ate !== null) {
                $restantes = max($restantes, strtotime($linha->bloqueado_ate) - $agora);
            }
        }

        return $restantes;
    }

    public function registrarFalha(string $escopo, ?string $email, string $ip): bool
    {
        if (! $this->ativo()) {
            return false;
        }

        $agora = $this->agora();
        $bloqueou = false;

        foreach ($this->chaves($escopo, $email, $ip) as $par) {
            $tipo = $par[0];
            $chave = $par[1];
            $limite = $tipo === 'ip' ? self::LIMITE_IP : self::LIMITE_EMAIL;
            $linha = $this->linha($escopo, $tipo, $chave);

            $falhas = 1;
            if ($linha) {
                $recente = strtotime($linha->ultima_falha) > $agora - self::JANELA_SEGUNDOS;
                $aindaBloqueada = $linha->bloqueado_ate !== null && strtotime($linha->bloqueado_ate) > $agora;
                $falhas = ($recente || $aindaBloqueada) ? (int) $linha->falhas + 1 : 1;
            }

            $duracao = self::duracaoBloqueio($falhas, $limite);
            $dados = [
                'falhas' => $falhas,
                'bloqueado_ate' => $duracao > 0 ? date('Y-m-d H:i:s', $agora + $duracao) : null,
                'ultima_falha' => date('Y-m-d H:i:s', $agora),
            ];

            if ($linha) {
                $this->db->where('id', $linha->id)->update(self::TABELA, $dados);
            } else {
                $this->db->insert(self::TABELA, $dados + ['escopo' => $escopo, 'tipo' => $tipo, 'chave' => $chave]);
            }

            if ($duracao > 0) {
                $bloqueou = true;
                ($this->auditar)(
                    sprintf('Login bloqueado por %d min após %d tentativas com falha (%s, por %s)', intdiv($duracao, 60), $falhas, self::ROTULOS[$escopo], $tipo === 'ip' ? 'IP' : 'e-mail'),
                    $ip
                );
            }
        }

        $this->limparAntigas($agora);

        return $bloqueou;
    }

    public function registrarSucesso(string $escopo, ?string $email): void
    {
        if (! $this->ativo() || $this->normalizarEmail($email) === '') {
            return;
        }

        $this->db
            ->where('escopo', $this->escopo($escopo))
            ->where('tipo', 'email')
            ->where('chave', $this->hash('email', $this->normalizarEmail($email)))
            ->delete(self::TABELA);
    }

    private function ensureTable(): bool
    {
        if ($this->db->table_exists(self::TABELA)) {
            return true;
        }

        $sql = 'CREATE TABLE IF NOT EXISTS `' . self::TABELA . '` (
            `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `escopo` VARCHAR(20) NOT NULL,
            `tipo` VARCHAR(10) NOT NULL,
            `chave` CHAR(64) NOT NULL,
            `falhas` INT(11) UNSIGNED NOT NULL DEFAULT 0,
            `bloqueado_ate` DATETIME DEFAULT NULL,
            `ultima_falha` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `login_attempts_chave` (`escopo`, `tipo`, `chave`),
            KEY `ultima_falha` (`ultima_falha`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->query($sql);

        return $this->db->table_exists(self::TABELA);
    }

    private function chaves(string $escopo, ?string $email, string $ip): array
    {
        $this->escopo($escopo);

        $chaves = [['ip', $this->hash('ip', trim($ip))]];
        $emailNormalizado = $this->normalizarEmail($email);
        if ($emailNormalizado !== '') {
            array_unshift($chaves, ['email', $this->hash('email', $emailNormalizado)]);
        }

        return $chaves;
    }

    private function escopo(string $escopo): string
    {
        if (! in_array($escopo, self::ESCOPOS, true)) {
            throw new InvalidArgumentException("Escopo de login desconhecido: {$escopo}");
        }

        return $escopo;
    }

    private function normalizarEmail(?string $email): string
    {
        return mb_strtolower(trim((string) $email));
    }

    private function hash(string $tipo, string $valor): string
    {
        $dado = $tipo . '|' . $valor;

        return $this->segredo !== '' ? hash_hmac('sha256', $dado, $this->segredo) : hash('sha256', $dado);
    }

    private function linha(string $escopo, string $tipo, string $chave)
    {
        $linha = $this->db
            ->where('escopo', $escopo)
            ->where('tipo', $tipo)
            ->where('chave', $chave)
            ->limit(1)
            ->get(self::TABELA)
            ->row();

        return $linha ?: null;
    }

    private function limparAntigas(int $agora): void
    {
        $this->db
            ->where('ultima_falha <', date('Y-m-d H:i:s', $agora - 86400))
            ->group_start()
            ->where('bloqueado_ate', null)
            ->or_where('bloqueado_ate <', date('Y-m-d H:i:s', $agora))
            ->group_end()
            ->delete(self::TABELA);
    }

    private function ativo(): bool
    {
        if ($this->ativo === null) {
            $this->ativo = $this->ensureTable();
        }

        return $this->ativo;
    }

    private function agora(): int
    {
        return (int) ($this->relogio)();
    }

    private function auditarNoBanco(string $tarefa, string $ip): void
    {
        $ci = &get_instance();
        if (! isset($ci->Audit_model)) {
            $ci->load->model('Audit_model');
        }
        $ci->Audit_model->add([
            'usuario' => 'Sistema',
            'tarefa' => $tarefa,
            'data' => date('Y-m-d'),
            'hora' => date('H:i:s'),
            'ip' => $ip,
        ]);
    }
}
