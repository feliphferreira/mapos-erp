<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Biblioteca mestre para gerenciamento de Multi-Lojas e Filiais.
 * Sempre utiliza a conexão $db['matriz'] como fonte oficial do registro de lojas e permissões globais.
 */
class Multilojas_lib
{
    private const SCHEMA_VER = '2';

    /** @var CI_Controller */
    private $CI;

    /** @var CI_DB_query_builder|null */
    private $matrizDb = null;

    /** @var bool */
    private $schemaChecked = false;

    /** @var array<int, object> */
    private $connCache = [];

    public function __construct()
    {
        $this->CI = &get_instance();
        if (! function_exists('multilojas_ler_registro')) {
            require_once APPPATH . 'helpers/multilojas_boot_helper.php';
        }
        if (! function_exists('vitrine_normalizar_host')) {
            require_once APPPATH . 'helpers/vitrine_host_helper.php';
        }
        $this->CI->load->database();
    }

    public function getMatrizDb()
    {
        if ($this->matrizDb !== null) {
            return $this->matrizDb;
        }

        if (multilojas_is_matriz_ativa()) {
            $this->matrizDb = $this->CI->db;
        } else {
            $mDb = @$this->CI->load->database('matriz', true);
            $this->matrizDb = ($mDb && ! empty($mDb->conn_id)) ? $mDb : $this->CI->db;
        }

        return $this->matrizDb;
    }

    public function getMatrizDbCredentials(): array
    {
        $db = $this->getMatrizDb();
        $rawHost = trim((string) (($db && isset($db->hostname) && $db->hostname !== '') ? $db->hostname : ($_ENV['DB_HOSTNAME'] ?? '127.0.0.1')));
        [$host, $port] = $this->normalizarHostPorta($rawHost);
        if ($db && isset($db->port) && (int) $db->port > 0) {
            $port = max(1, min(65535, (int) $db->port));
        }

        return [
            'hostname' => $host !== '' ? $host : '127.0.0.1',
            'port' => $port > 0 ? $port : 3306,
            'username' => (string) (($db && isset($db->username) && $db->username !== '') ? $db->username : ($_ENV['DB_USERNAME'] ?? 'root')),
            'password' => (string) (($db && property_exists($db, 'password') && $db->password !== null && $db->password !== '') ? $db->password : ($_ENV['DB_PASSWORD'] ?? '')),
            'database' => (string) (($db && isset($db->database) && $db->database !== '') ? $db->database : ($_ENV['DB_DATABASE'] ?? '')),
            'dbdriver' => (string) (($db && isset($db->dbdriver) && $db->dbdriver !== '') ? $db->dbdriver : ($_ENV['DB_DRIVER'] ?? 'mysqli')),
            'dbprefix' => (string) (($db && isset($db->dbprefix) && $db->dbprefix !== null) ? $db->dbprefix : ($_ENV['DB_PREFIX'] ?? '')),
            'char_set' => (string) (($db && isset($db->char_set) && $db->char_set !== '') ? $db->char_set : ($_ENV['DB_CHARSET'] ?? 'utf8mb4')),
            'dbcollat' => (string) (($db && isset($db->dbcollat) && $db->dbcollat !== '') ? $db->dbcollat : ($_ENV['DB_COLLATION'] ?? 'utf8mb4_unicode_ci')),
        ];
    }

    public function garantirHookDatabasePhp(): bool
    {
        $path = rtrim((string) APPPATH, "/\\") . '/config/database.php';
        if (! is_file($path)) {
            return false;
        }
        $content = (string) @file_get_contents($path);
        if ($content === '') {
            return false;
        }
        if (strpos($content, 'multilojas_aplicar_db_config') !== false) {
            return true;
        }
        if (! is_writable($path)) {
            return false;
        }
        $trimmed = rtrim($content);
        if (substr($trimmed, -2) === '?>') {
            $trimmed = rtrim(substr($trimmed, 0, -2));
        }
        $hook = "\n\n// Multi-Lojas e Filiais (hook automático preservando credenciais existentes)\n"
            . "if (is_file(__DIR__ . '/../helpers/multilojas_boot_helper.php')) {\n"
            . "    require_once __DIR__ . '/../helpers/vitrine_host_helper.php';\n"
            . "    require_once __DIR__ . '/../helpers/multilojas_boot_helper.php';\n"
            . "    if (! isset(\$db['matriz']) && isset(\$db['default'])) {\n"
            . "        \$db['matriz'] = \$db['default'];\n"
            . "    }\n"
            . "    if (isset(\$db['matriz'])) {\n"
            . "        \$db['default'] = multilojas_aplicar_db_config(\$db['matriz']);\n"
            . "    }\n"
            . "}\n";

        return @file_put_contents($path, $trimmed . $hook, LOCK_EX) !== false;
    }

    public function ensureSchema(bool $force = false): void
    {
        if ($this->schemaChecked && ! $force) {
            return;
        }
        $this->schemaChecked = true;

        $db = $this->getMatrizDb();
        if (! $db) {
            return;
        }

        $verRow = $db->table_exists('configuracoes')
            ? $db->select('valor')->where('config', 'multilojas_schema_ver')->limit(1)->get('configuracoes')->row()
            : null;

        $precisaMigracao = $force
            || ! $verRow
            || (string) ($verRow->valor ?? '') !== self::SCHEMA_VER
            || ! $db->table_exists('multilojas_unidades')
            || ! $db->table_exists('multilojas_usuarios')
            || ! $db->table_exists('multilojas_tokens_troca')
            || ! $db->table_exists('multilojas_transferencias');

        if (! $precisaMigracao) {
            if ($db->table_exists('multilojas_unidades') && ! $db->field_exists('db_ssl', 'multilojas_unidades')) {
                $db->query('ALTER TABLE `multilojas_unidades` ADD COLUMN `db_ssl` TINYINT(1) NOT NULL DEFAULT 0 AFTER `db_password_enc`');
                $this->sincronizarArquivoBoot();
            }
            if (! is_file(multilojas_registry_path())) {
                $this->sincronizarArquivoBoot();
            }
            $this->garantirHookDatabasePhp();

            return;
        }

        $db->query("CREATE TABLE IF NOT EXISTS `multilojas_unidades` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `slug` VARCHAR(64) NOT NULL,
            `nome` VARCHAR(120) NOT NULL,
            `sigla` VARCHAR(12) NOT NULL DEFAULT '',
            `cor` VARCHAR(16) NOT NULL DEFAULT '#2563eb',
            `subdominio` VARCHAR(190) NOT NULL DEFAULT '',
            `is_matriz` TINYINT(1) NOT NULL DEFAULT 0,
            `ativo` TINYINT(1) NOT NULL DEFAULT 1,
            `em_manutencao` TINYINT(1) NOT NULL DEFAULT 0,
            `db_usa_credencial_padrao` TINYINT(1) NOT NULL DEFAULT 1,
            `db_hostname` VARCHAR(190) NOT NULL DEFAULT '',
            `db_port` INT UNSIGNED NOT NULL DEFAULT 3306,
            `db_username` VARCHAR(120) NOT NULL DEFAULT '',
            `db_password_enc` TEXT NULL,
            `db_ssl` TINYINT(1) NOT NULL DEFAULT 0,
            `db_database` VARCHAR(128) NOT NULL DEFAULT '',
            `emitente_resumo` VARCHAR(190) NOT NULL DEFAULT '',
            `cnpj` VARCHAR(30) NOT NULL DEFAULT '',
            `cidade_uf` VARCHAR(100) NOT NULL DEFAULT '',
            `ordem` INT NOT NULL DEFAULT 1,
            `created_at` DATETIME NULL,
            `updated_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_ml_slug` (`slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `multilojas_usuarios` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `loja_id` INT UNSIGNED NOT NULL,
            `email` VARCHAR(160) NOT NULL,
            `nome` VARCHAR(120) NOT NULL DEFAULT '',
            `usuario_id_loja` INT UNSIGNED NOT NULL DEFAULT 0,
            `permissao_id_loja` INT UNSIGNED NOT NULL DEFAULT 1,
            `ativo` TINYINT(1) NOT NULL DEFAULT 1,
            `updated_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_ml_loja_email` (`loja_id`, `email`),
            KEY `idx_ml_email` (`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `multilojas_tokens_troca` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `nonce` VARCHAR(64) NOT NULL,
            `email` VARCHAR(160) NOT NULL,
            `loja_destino_id` INT UNSIGNED NOT NULL,
            `redirect_to` VARCHAR(255) NOT NULL DEFAULT '',
            `ip` VARCHAR(64) NOT NULL DEFAULT '',
            `expires_at` INT UNSIGNED NOT NULL,
            `consumed_at` INT UNSIGNED NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_ml_nonce` (`nonce`),
            KEY `idx_ml_exp` (`expires_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `multilojas_transferencias` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `loja_origem_id` INT UNSIGNED NOT NULL,
            `loja_destino_id` INT UNSIGNED NOT NULL,
            `produto_origem_id` INT UNSIGNED NOT NULL,
            `produto_destino_id` INT UNSIGNED NOT NULL,
            `variacao_chave` VARCHAR(120) NOT NULL DEFAULT '',
            `descricao_produto` VARCHAR(200) NOT NULL,
            `quantidade` INT NOT NULL,
            `usuario_email` VARCHAR(160) NOT NULL,
            `observacao` VARCHAR(255) NOT NULL DEFAULT '',
            `estornada` TINYINT(1) NOT NULL DEFAULT 0,
            `estornada_em` DATETIME DEFAULT NULL,
            `estornada_por` VARCHAR(160) DEFAULT NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_ml_transf_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        if ($db->table_exists('multilojas_transferencias')) {
            $trCols = array_flip($db->list_fields('multilojas_transferencias'));
            $trAlter = false;
            if (! isset($trCols['estornada'])) {
                $db->query("ALTER TABLE `multilojas_transferencias` ADD COLUMN `estornada` TINYINT(1) NOT NULL DEFAULT 0 AFTER `observacao`");
                $trAlter = true;
            }
            if (! isset($trCols['estornada_em'])) {
                $db->query("ALTER TABLE `multilojas_transferencias` ADD COLUMN `estornada_em` DATETIME DEFAULT NULL AFTER `estornada`");
                $trAlter = true;
            }
            if (! isset($trCols['estornada_por'])) {
                $db->query("ALTER TABLE `multilojas_transferencias` ADD COLUMN `estornada_por` VARCHAR(160) DEFAULT NULL AFTER `estornada_em`");
                $trAlter = true;
            }
            if ($trAlter) {
                $db->data_cache = [];
                $db->list_tables(true);
            }
        }

        $this->garantirConfigMatriz('multilojas_ativo', '0');
        $this->garantirConfigMatriz('multilojas_troca_supervisores', '0');
        $this->garantirConfigMatriz('multilojas_ver_estoque_rede', '1');
        $this->salvarConfigMatriz('multilojas_schema_ver', self::SCHEMA_VER);

        $countLojas = (int) $db->count_all('multilojas_unidades');
        if ($countLojas === 0) {
            $emit = $db->table_exists('emitente') ? $db->order_by('id', 'ASC')->limit(1)->get('emitente')->row() : null;
            $nomeMatriz = ($emit && ! empty($emit->nome)) ? trim((string) $emit->nome) : 'Matriz';
            $cnpjMatriz = ($emit && ! empty($emit->cnpj)) ? trim((string) $emit->cnpj) : '';
            $cidadeUf = '';
            if ($emit && (! empty($emit->cidade) || ! empty($emit->uf))) {
                $cidadeUf = trim((string) ($emit->cidade ?? '') . (! empty($emit->uf) ? '/' . strtoupper((string) $emit->uf) : ''));
            }
            $now = date('Y-m-d H:i:s');
            $db->insert('multilojas_unidades', [
                'id' => 1,
                'slug' => 'matriz',
                'nome' => 'Matriz',
                'sigla' => 'MAT',
                'cor' => '#2563eb',
                'subdominio' => '',
                'is_matriz' => 1,
                'ativo' => 1,
                'em_manutencao' => 0,
                'db_usa_credencial_padrao' => 1,
                'db_hostname' => '',
                'db_port' => 3306,
                'db_username' => '',
                'db_password_enc' => '',
                'db_database' => (string) ($this->getMatrizDbCredentials()['database'] ?? ''),
                'emitente_resumo' => $nomeMatriz,
                'cnpj' => $cnpjMatriz,
                'cidade_uf' => $cidadeUf,
                'ordem' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($db->table_exists('usuarios')) {
                $users = $db->select('idUsuarios, nome, email, permissoes_id, situacao')->get('usuarios')->result();
                foreach ($users as $u) {
                    $em = strtolower(trim((string) ($u->email ?? '')));
                    if ($em === '') {
                        continue;
                    }
                    $db->query(
                        'INSERT INTO `multilojas_usuarios` (`loja_id`, `email`, `nome`, `usuario_id_loja`, `permissao_id_loja`, `ativo`, `updated_at`)
                         VALUES (?, ?, ?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE `nome` = VALUES(`nome`), `usuario_id_loja` = VALUES(`usuario_id_loja`), `permissao_id_loja` = VALUES(`permissao_id_loja`), `ativo` = VALUES(`ativo`), `updated_at` = VALUES(`updated_at`)',
                        [1, $em, (string) ($u->nome ?? ''), (int) $u->idUsuarios, (int) ($u->permissoes_id ?? 1), (int) ($u->situacao ?? 1) === 1 ? 1 : 0, $now]
                    );
                }
            }
        }

        $this->sincronizarArquivoBoot();
        $this->garantirHookDatabasePhp();
    }

    private function garantirConfigMatriz(string $chave, string $valorPadrao): void
    {
        $db = $this->getMatrizDb();
        if (! $db->table_exists('configuracoes')) {
            return;
        }
        $exists = $db->where('config', $chave)->limit(1)->get('configuracoes')->row();
        if (! $exists) {
            $db->insert('configuracoes', ['config' => $chave, 'valor' => $valorPadrao]);
        }
    }

    public function salvarConfigMatriz(string $chave, string $valor): void
    {
        $db = $this->getMatrizDb();
        if (! $db->table_exists('configuracoes')) {
            return;
        }
        $exists = $db->where('config', $chave)->limit(1)->get('configuracoes')->row();
        if ($exists) {
            $db->where('config', $chave)->update('configuracoes', ['valor' => $valor]);
        } else {
            $db->insert('configuracoes', ['config' => $chave, 'valor' => $valor]);
        }
    }

    public function getConfigGeral(): array
    {
        $this->ensureSchema();
        $db = $this->getMatrizDb();
        $rows = $db->where_in('config', ['multilojas_ativo', 'multilojas_troca_supervisores', 'multilojas_ver_estoque_rede'])->get('configuracoes')->result();
        $map = [
            'ativo' => 0,
            'permitir_troca_supervisores' => 0,
            'ver_estoque_rede' => 1,
        ];
        foreach ($rows as $r) {
            if ($r->config === 'multilojas_ativo') {
                $map['ativo'] = (string) $r->valor === '1' ? 1 : 0;
            } elseif ($r->config === 'multilojas_troca_supervisores') {
                $map['permitir_troca_supervisores'] = (string) $r->valor === '1' ? 1 : 0;
            } elseif ($r->config === 'multilojas_ver_estoque_rede') {
                $map['ver_estoque_rede'] = (string) $r->valor === '0' ? 0 : 1;
            }
        }

        return $map;
    }

    public function salvarConfigGeral(int $ativo, int $permitirTrocaSupervisores, int $verEstoqueRede = 1): bool
    {
        $this->ensureSchema();
        $this->salvarConfigMatriz('multilojas_ativo', $ativo ? '1' : '0');
        $this->salvarConfigMatriz('multilojas_troca_supervisores', $permitirTrocaSupervisores ? '1' : '0');
        $this->salvarConfigMatriz('multilojas_ver_estoque_rede', $verEstoqueRede ? '1' : '0');

        $this->garantirHookDatabasePhp();

        return $this->sincronizarArquivoBoot();
    }

    public function sincronizarArquivoBoot(): bool
    {
        $db = $this->getMatrizDb();
        if (! $db->table_exists('multilojas_unidades')) {
            return false;
        }

        $ativo = 0;
        $trocaSup = 0;
        $verEstoqueRede = 1;
        if ($db->table_exists('configuracoes')) {
            $cfgRows = $db->where_in('config', ['multilojas_ativo', 'multilojas_troca_supervisores', 'multilojas_ver_estoque_rede'])->get('configuracoes')->result();
            foreach ($cfgRows as $r) {
                if ($r->config === 'multilojas_ativo') {
                    $ativo = (string) $r->valor === '1' ? 1 : 0;
                } elseif ($r->config === 'multilojas_troca_supervisores') {
                    $trocaSup = (string) $r->valor === '1' ? 1 : 0;
                } elseif ($r->config === 'multilojas_ver_estoque_rede') {
                    $verEstoqueRede = (string) $r->valor === '0' ? 0 : 1;
                }
            }
        }

        $rows = $db->order_by('is_matriz', 'DESC')->order_by('ordem', 'ASC')->order_by('id', 'ASC')->get('multilojas_unidades')->result_array();
        $lojas = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $lojas[$id] = [
                'id' => $id,
                'slug' => (string) $row['slug'],
                'nome' => (string) $row['nome'],
                'sigla' => (string) $row['sigla'],
                'cor' => (string) $row['cor'],
                'is_matriz' => (int) $row['is_matriz'],
                'ativo' => (int) $row['ativo'],
                'em_manutencao' => (int) $row['em_manutencao'],
                'subdominio' => (string) $row['subdominio'],
                'db_usa_credencial_padrao' => (int) $row['db_usa_credencial_padrao'],
                'db_usa_padrao' => (int) $row['db_usa_credencial_padrao'],
                'db_hostname' => (string) $row['db_hostname'],
                'db_port' => (int) ($row['db_port'] ?: 3306),
                'db_username' => (string) $row['db_username'],
                'db_password_enc' => (string) ($row['db_password_enc'] ?? ''),
                'db_ssl' => ! empty($row['db_ssl']) ? 1 : 0,
                'db_database' => (string) $row['db_database'],
            ];
        }

        $payload = [
            'ativo' => $ativo,
            'permitir_troca_supervisores' => $trocaSup,
            'ver_estoque_rede' => $verEstoqueRede,
            'updated_at' => date('c'),
            'lojas' => $lojas,
        ];

        $path = multilojas_registry_path();
        $tmp = $path . '.tmp.' . uniqid('', true);
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || @file_put_contents($tmp, $json, LOCK_EX) === false) {
            @unlink($tmp);

            return false;
        }
        @chmod($tmp, 0600);
        if (! @rename($tmp, $path)) {
            @unlink($tmp);

            return false;
        }

        multilojas_limpar_cache_memoria();

        return true;
    }

    public function isAdminMestre(?string $email = null, ?int $idUsuarioAtual = null): bool
    {
        $emailCheck = strtolower(trim((string) ($email ?? $this->CI->session->userdata('email_admin') ?? '')));
        if ($emailCheck === '') {
            return false;
        }

        $db = $this->getMatrizDb();
        if (! $db || ! $db->table_exists('usuarios')) {
            return false;
        }

        $row = $db->select('u.idUsuarios, u.permissoes_id, u.situacao, p.nome AS permissao_nome')
            ->from('usuarios u')
            ->join('permissoes p', 'p.idPermissao = u.permissoes_id', 'left')
            ->where('LOWER(u.email)', $emailCheck)
            ->limit(1)
            ->get()
            ->row();

        if (! $row || (int) $row->situacao !== 1) {
            return false;
        }

        if ((int) $row->idUsuarios === 1 || (int) $row->permissoes_id === 1) {
            return true;
        }

        $permNome = strtolower(trim((string) ($row->permissao_nome ?? '')));
        if ($permNome === 'administrador' || $permNome === 'admin') {
            return true;
        }

        return false;
    }

    public function verificarSenhaAdminMestre(string $senhaPlain, ?string $email = null): bool
    {
        if ($senhaPlain === '') {
            return false;
        }
        $emailCheck = strtolower(trim((string) ($email ?? $this->CI->session->userdata('email_admin') ?? '')));
        if ($emailCheck === '' || ! $this->isAdminMestre($emailCheck)) {
            return false;
        }

        $db = $this->getMatrizDb();
        if (! $db || ! $db->table_exists('usuarios')) {
            return false;
        }

        $row = $db->select('senha, situacao')
            ->from('usuarios')
            ->where('LOWER(email)', $emailCheck)
            ->limit(1)
            ->get()
            ->row();

        if (! $row || (int) $row->situacao !== 1) {
            return false;
        }

        return password_verify($senhaPlain, (string) $row->senha);
    }

    private function removerDiretorioRecursivoSeguro(string $dirAbs, string $basePermitidaAbs): bool
    {
        $realBase = @realpath($basePermitidaAbs);
        $realDir = @realpath($dirAbs);
        if (! $realBase || ! $realDir || ! is_dir($realDir)) {
            return false;
        }
        $prefix = rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (strpos($realDir . DIRECTORY_SEPARATOR, $prefix) !== 0 || $realDir === rtrim($realBase, DIRECTORY_SEPARATOR)) {
            return false;
        }

        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($realDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $item) {
            $path = $item->getPathname();
            if ($item->isDir() && ! $item->isLink()) {
                @rmdir($path);
            } else {
                @unlink($path);
            }
        }

        return @rmdir($realDir);
    }

    public function excluirLoja(int $lojaId, bool $droparBancoLocal = false, bool $apagarMidias = false): array
    {
        $this->ensureSchema();
        if ($lojaId <= 1) {
            return ['ok' => false, 'message' => 'A Matriz principal não pode ser excluída.'];
        }

        $loja = $this->getLojaById($lojaId);
        if (! $loja) {
            return ['ok' => false, 'message' => 'Unidade não encontrada.'];
        }
        if (! empty($loja['is_matriz'])) {
            return ['ok' => false, 'message' => 'A Matriz principal não pode ser excluída.'];
        }

        $matrizDb = $this->getMatrizDb();
        $nomeLoja = (string) ($loja['nome'] ?? ('Unidade #' . $lojaId));
        $slug = (string) ($loja['slug'] ?? '');
        $dbName = trim((string) ($loja['db_database'] ?? ''));
        $matrizDbName = trim((string) ($this->getMatrizDbCredentials()['database'] ?? ''));
        $isLocalDb = ! empty($loja['db_usa_credencial_padrao']);

        $dbDropped = false;
        $avisoExtra = '';

        if ($droparBancoLocal) {
            if (! $isLocalDb) {
                $avisoExtra = ' O banco SQL remoto foi preservado por segurança.';
            } elseif ($dbName === '' || $dbName === $matrizDbName || ! preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
                $avisoExtra = ' O banco SQL não foi removido por segurança.';
            } else {
                $emUsoPorOutra = (int) $matrizDb->where('db_database', $dbName)->where('id !=', $lojaId)->count_all_results('multilojas_unidades');
                if ($emUsoPorOutra > 0) {
                    $avisoExtra = ' O banco SQL "' . $dbName . '" foi mantido porque outra unidade também o utiliza.';
                } else {
                    try {
                        $resDrop = $matrizDb->query("DROP DATABASE IF EXISTS `{$dbName}`");
                        if ($resDrop) {
                            $dbDropped = true;
                        } else {
                            $avisoExtra = ' A unidade foi removida, mas o usuário SQL não possui permissão DROP para apagar o banco "' . $dbName . '".';
                        }
                    } catch (\Throwable $e) {
                        $avisoExtra = ' A unidade foi removida, mas não foi possível apagar o banco "' . $dbName . '": ' . $e->getMessage();
                    }
                }
            }
        }

        if ($matrizDb->table_exists('multilojas_usuarios')) {
            $matrizDb->where('loja_id', $lojaId)->delete('multilojas_usuarios');
        }
        if ($matrizDb->table_exists('multilojas_tokens_troca')) {
            $matrizDb->where('loja_destino_id', $lojaId)->delete('multilojas_tokens_troca');
        }
        if ($matrizDb->table_exists('multilojas_transferencias')) {
            $matrizDb->group_start()
                ->where('loja_origem_id', $lojaId)
                ->or_where('loja_destino_id', $lojaId)
                ->group_end()
                ->delete('multilojas_transferencias');
        }

        $matrizDb->where('id', $lojaId)->delete('multilojas_unidades');

        $midiasApagadas = 0;
        if ($apagarMidias && $slug !== '' && $slug !== 'matriz' && preg_match('/^[a-z0-9_-]+$/', $slug)) {
            $rootAssets = rtrim((string) FCPATH, "/\\") . '/assets';
            foreach (['uploads', 'anexos', 'arquivos', 'userImage'] as $sub) {
                $baseLojas = $rootAssets . '/' . $sub . '/lojas';
                $alvo = $baseLojas . '/' . $slug;
                if (is_dir($alvo) && $this->removerDiretorioRecursivoSeguro($alvo, $baseLojas)) {
                    $midiasApagadas++;
                }
            }
        }

        $this->sincronizarArquivoBoot();

        $msg = 'Unidade "' . $nomeLoja . '" excluída com sucesso.';
        if ($dbDropped) {
            $msg .= ' Banco SQL "' . $dbName . '" apagado.';
        }
        if ($midiasApagadas > 0) {
            $msg .= ' Pastas de mídias isoladas removidas (' . $midiasApagadas . ').';
        }
        $msg .= $avisoExtra;

        return [
            'ok' => true,
            'db_dropped' => $dbDropped,
            'midias_apagadas' => $midiasApagadas,
            'message' => $msg,
        ];
    }

    public function listarTodasLojas(): array
    {
        $this->ensureSchema();
        $db = $this->getMatrizDb();

        return $db->order_by('is_matriz', 'DESC')
            ->order_by('ordem', 'ASC')
            ->order_by('id', 'ASC')
            ->get('multilojas_unidades')
            ->result_array();
    }

    public function getLojaById(int $id): ?array
    {
        $this->ensureSchema();
        $db = $this->getMatrizDb();
        $row = $db->where('id', $id)->limit(1)->get('multilojas_unidades')->row_array();

        return $row ?: null;
    }

    public function listarLojasPermitidasUsuario(string $email, bool $incluirManutencao = false): array
    {
        $this->ensureSchema();
        $emailNorm = strtolower(trim($email));
        if ($emailNorm === '') {
            return [];
        }

        $db = $this->getMatrizDb();
        if ($this->isAdminMestre($emailNorm)) {
            return $db->where('ativo', 1)
                ->order_by('is_matriz', 'DESC')
                ->order_by('ordem', 'ASC')
                ->order_by('id', 'ASC')
                ->get('multilojas_unidades')
                ->result_array();
        }

        $db->select('l.*, mu.permissao_id_loja, mu.usuario_id_loja')
            ->from('multilojas_unidades l')
            ->join('multilojas_usuarios mu', 'mu.loja_id = l.id AND LOWER(mu.email) = ' . $db->escape($emailNorm), 'inner')
            ->where('l.ativo', 1)
            ->where('mu.ativo', 1);

        if (! $incluirManutencao) {
            $db->where('l.em_manutencao', 0);
        }

        return $db->order_by('l.is_matriz', 'DESC')
            ->order_by('l.ordem', 'ASC')
            ->order_by('l.id', 'ASC')
            ->get()
            ->result_array();
    }

    public function usuarioTemAcessoLoja(string $email, int $lojaId): bool
    {
        $this->ensureSchema();
        $emailNorm = strtolower(trim($email));
        if ($emailNorm === '' || $lojaId <= 0) {
            return false;
        }

        if ($this->isAdminMestre($emailNorm)) {
            return true;
        }

        $db = $this->getMatrizDb();
        $row = $db->select('mu.id, l.ativo, l.em_manutencao')
            ->from('multilojas_usuarios mu')
            ->join('multilojas_unidades l', 'l.id = mu.loja_id', 'inner')
            ->where('mu.loja_id', $lojaId)
            ->where('LOWER(mu.email)', $emailNorm)
            ->where('mu.ativo', 1)
            ->where('l.ativo', 1)
            ->limit(1)
            ->get()
            ->row();

        return (bool) $row;
    }

    public function podeTrocarLoja(string $email): bool
    {
        $emailNorm = strtolower(trim($email));
        if ($emailNorm === '') {
            return false;
        }

        if ($this->isAdminMestre($emailNorm)) {
            return true;
        }

        $cfg = $this->getConfigGeral();
        if (empty($cfg['permitir_troca_supervisores'])) {
            return false;
        }

        return count($this->listarLojasPermitidasUsuario($emailNorm, false)) >= 2;
    }

    public function montarDadosHeader(?string $email = null): array
    {
        $reg = multilojas_ler_registro();
        $emailNorm = strtolower(trim((string) ($email ?? $this->CI->session->userdata('email_admin') ?? '')));
        $isAdmin = $emailNorm !== '' ? $this->isAdminMestre($emailNorm) : false;

        if (empty($reg['ativo'])) {
            return [
                'ativo' => false,
                'is_admin_mestre' => $isAdmin,
                'pode_trocar' => false,
                'ver_estoque_rede' => false,
                'loja_atual' => $reg['lojas'][1] ?? null,
                'lojas_disponiveis' => [],
            ];
        }

        $lojaAtual = multilojas_resolver_loja_ativa();
        $podeTrocar = $emailNorm !== '' ? $this->podeTrocarLoja($emailNorm) : false;
        $lojasDisp = $podeTrocar ? $this->listarLojasPermitidasUsuario($emailNorm, $isAdmin) : [];
        $lojasAtivasCount = 0;
        foreach ($reg['lojas'] as $lr) {
            if (! empty($lr['ativo'])) {
                $lojasAtivasCount++;
            }
        }
        $verEstoqueRede = (! isset($reg['ver_estoque_rede']) || ! empty($reg['ver_estoque_rede'])) && $lojasAtivasCount >= 2;

        return [
            'ativo' => true,
            'is_admin_mestre' => $isAdmin,
            'pode_trocar' => $podeTrocar && count($lojasDisp) >= 1,
            'ver_estoque_rede' => $verEstoqueRede,
            'loja_atual' => $lojaAtual,
            'lojas_disponiveis' => $lojasDisp,
        ];
    }

    public function conectarBancoLoja(array $loja)
    {
        $id = (int) ($loja['id'] ?? 0);
        if ($id === 1 || ! empty($loja['is_matriz'])) {
            return $this->getMatrizDb();
        }
        if ($id === multilojas_loja_atual_id()) {
            return $this->CI->db;
        }
        if (isset($this->connCache[$id])) {
            return $this->connCache[$id];
        }

        $usaPadrao = ! isset($loja['db_usa_credencial_padrao'])
            ? ! empty($loja['db_usa_padrao'])
            : ! empty($loja['db_usa_credencial_padrao']);

        $mCred = $this->getMatrizDbCredentials();
        $dbDatabase = trim((string) ($loja['db_database'] ?? ''));
        if ($dbDatabase === '') {
            return null;
        }
        $rawHost = $usaPadrao ? $mCred['hostname'] : (trim((string) ($loja['db_hostname'] ?? '')) ?: 'localhost');
        [$hostNorm, $portNorm] = $this->normalizarHostPorta($rawHost);
        $cfg = [
            'dsn' => '',
            'hostname' => $hostNorm !== '' ? $hostNorm : 'localhost',
            'username' => $usaPadrao ? $mCred['username'] : trim((string) ($loja['db_username'] ?? '')),
            'password' => $usaPadrao ? $mCred['password'] : multilojas_decrypt_secret((string) ($loja['db_password_enc'] ?? '')),
            'database' => $dbDatabase,
            'dbdriver' => $mCred['dbdriver'],
            'dbprefix' => $mCred['dbprefix'],
            'pconnect' => false,
            'db_debug' => false,
            'cache_on' => false,
            'cachedir' => '',
            'char_set' => $mCred['char_set'],
            'dbcollat' => $mCred['dbcollat'],
            'swap_pre' => '',
            'encrypt' => ! empty($loja['db_ssl']) ? ['ssl_verify' => false] : false,
            'compress' => false,
            'stricton' => false,
            'failover' => [],
            'save_queries' => false,
        ];

        $port = $usaPadrao ? (int) $mCred['port'] : (int) ($loja['db_port'] ?? $portNorm);
        if ($port <= 0) {
            $port = $portNorm > 0 ? $portNorm : 3306;
        }
        if ($port > 0 && $port !== 3306) {
            $cfg['port'] = $port;
        }

        $conn = @$this->CI->load->database($cfg, true);
        if (! $conn || empty($conn->conn_id)) {
            return null;
        }

        $this->connCache[$id] = $conn;

        return $conn;
    }

    public function normalizarHostPorta(string $hostname): array
    {
        $h = trim($hostname);
        $h = (string) preg_replace('#^(?:mysqli?|https?)://#i', '', $h);
        $h = rtrim(trim($h), '/');
        $p = 3306;
        if (strpos($h, ':') !== false && substr_count($h, ':') === 1) {
            [$partHost, $partPort] = explode(':', $h, 2);
            if (ctype_digit($partPort)) {
                $h = trim($partHost);
                $p = max(1, min(65535, (int) $partPort));
            }
        }

        return [$h, $p];
    }

    private function formatarErroConexaoMysql(int $errno, string $err, string $host, int $port, string $user, string $dbName, bool $useSsl, bool $usaPadrao): string
    {
        $hostLow = strtolower($host);

        if (in_array($errno, [2002, 2003, 2005], true)) {
            $ehInfinity = strpos($hostLow, 'infinityfree') !== false
                || strpos($hostLow, 'epizy') !== false
                || strpos($hostLow, 'byethost') !== false;
            if ($ehInfinity) {
                return 'Host da InfinityFree acessível apenas dentro da própria hospedagem. Na mesma conta, use "Mesmo Servidor SQL Instalado".';
            }

            return 'Não foi possível alcançar o servidor SQL. Verifique host, porta e acesso remoto.';
        }
        if ($errno === 1045) {
            return 'Usuário ou senha SQL incorretos, ou IP sem permissão no MySQL remoto.';
        }
        if ($errno === 1044) {
            return 'Usuário conectado, mas sem permissão no banco informado.';
        }
        if ($errno === 2026) {
            return 'Falha no SSL/TLS. Desmarque "Conexão segura SSL/TLS" e teste novamente.';
        }
        if ($errno === 3159) {
            return 'Este servidor exige SSL/TLS. Marque "Conexão segura SSL/TLS" e teste novamente.';
        }
        if ($errno === 2006) {
            return 'Conexão encerrada pelo servidor SQL. Verifique porta e SSL/TLS.';
        }

        return 'Não foi possível conectar ao banco SQL.';
    }

    private function formatarMetaErroMysql(string $host, int $port, int $errno): string
    {
        return $host . ':' . $port . ($errno > 0 ? ' · Erro #' . $errno : '');
    }

    public function testarConexaoOuCriarBanco(array $dbParams, bool $tentarCriarBanco = true, int $ignorarLojaId = 0): array
    {
        $this->ensureSchema();
        $usaPadrao = ! empty($dbParams['usa_padrao']);
        $useSsl = ! $usaPadrao && ! empty($dbParams['ssl']);
        $dbName = trim((string) ($dbParams['database'] ?? ''));

        if ($dbName === '' || ! preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $dbName)) {
            return [
                'ok' => false,
                'message' => 'Informe um nome de banco SQL válido usando apenas letras, números, hífen e underline.',
            ];
        }

        $mCred = $this->getMatrizDbCredentials();
        if ($usaPadrao) {
            $host = (string) $mCred['hostname'];
            $port = (int) $mCred['port'];
            $user = (string) $mCred['username'];
            $pass = (string) $mCred['password'];
        } else {
            $hostRaw = trim((string) ($dbParams['hostname'] ?? 'localhost'));
            [$host, $port] = $this->normalizarHostPorta($hostRaw);
            if (! empty($dbParams['port'])) {
                $port = max(1, min(65535, (int) $dbParams['port']));
            }
            $user = trim((string) ($dbParams['username'] ?? ''));
            $pass = (string) ($dbParams['password'] ?? '');
        }

        // Impede duas lojas apontarem para o mesmo (host, porta, database)
        $matrizHost = (string) $mCred['hostname'];
        $matrizPort = (int) $mCred['port'];
        $lojasExist = $this->listarTodasLojas();
        foreach ($lojasExist as $lx) {
            if ((int) $lx['id'] === $ignorarLojaId) {
                continue;
            }
            $lxDb = strtolower(trim((string) $lx['db_database']));
            if ($lxDb === strtolower($dbName)) {
                $lxHostRaw = ! empty($lx['db_usa_credencial_padrao']) ? $matrizHost : trim((string) $lx['db_hostname']);
                $lxPort = ! empty($lx['db_usa_credencial_padrao']) ? $matrizPort : (int) ($lx['db_port'] ?: 3306);
                $mesmoHost = strtolower($lxHostRaw) === strtolower($host)
                    || (in_array(strtolower($lxHostRaw), ['localhost', '127.0.0.1'], true) && in_array(strtolower($host), ['localhost', '127.0.0.1'], true));
                if ($mesmoHost && $lxPort === $port) {
                    return [
                        'ok' => false,
                        'message' => 'Este banco SQL já está em uso pela unidade "' . $lx['nome'] . '". Escolha um banco exclusivo.',
                    ];
                }
            }
        }

        if (! class_exists('mysqli')) {
            return ['ok' => false, 'message' => 'Extensão PHP mysqli indisponível neste servidor.'];
        }

        $socket = null;
        $envSocket = ini_get('mysqli.default_socket');
        if ($envSocket && strtolower($host) === 'localhost' && is_file($envSocket)) {
            $socket = $envSocket;
        }

        $prevMode = null;
        if (function_exists('mysqli_report') && class_exists('mysqli_driver')) {
            $prevMode = (new mysqli_driver())->report_mode;
            mysqli_report(MYSQLI_REPORT_OFF);
        }

        $t0 = microtime(true);
        $criadoAgora = false;
        $jaExistia = false;
        $tabelasCount = 0;

        try {
            $mysqli = mysqli_init();
            if (! $mysqli) {
                return ['ok' => false, 'message' => 'Não foi possível inicializar o driver PHP mysqli.'];
            }
            @$mysqli->options(MYSQLI_OPT_CONNECT_TIMEOUT, 8);
            if (defined('MYSQLI_OPT_READ_TIMEOUT')) {
                @$mysqli->options(MYSQLI_OPT_READ_TIMEOUT, 8);
            }
            $flags = 0;
            if ($useSsl && defined('MYSQLI_CLIENT_SSL')) {
                $flags |= MYSQLI_CLIENT_SSL;
                if (defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')) {
                    $flags |= MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
                }
            }

            $connected = @$mysqli->real_connect($host, $user, $pass, $dbName, $port, $socket, $flags);
            if (! $connected) {
                $errno = (int) $mysqli->connect_errno;
                $err = (string) $mysqli->connect_error;

                if ($errno === 1049 && $tentarCriarBanco) {
                    // Banco ainda não existe — tenta criar automaticamente
                    $m2 = mysqli_init();
                    if (! $m2) {
                        return ['ok' => false, 'message' => 'Não foi possível inicializar o driver PHP mysqli para criar o banco.'];
                    }
                    @$m2->options(MYSQLI_OPT_CONNECT_TIMEOUT, 8);
                    if (defined('MYSQLI_OPT_READ_TIMEOUT')) {
                        @$m2->options(MYSQLI_OPT_READ_TIMEOUT, 8);
                    }
                    $okSrv = @$m2->real_connect($host, $user, $pass, '', $port, $socket, $flags);
                    if (! $okSrv) {
                        $m2Err = (int) $m2->connect_errno;
                        return [
                            'ok' => false,
                            'error_meta' => $this->formatarMetaErroMysql($host, $port, $m2Err),
                            'message' => $this->formatarErroConexaoMysql($m2Err, (string) $m2->connect_error, $host, $port, $user, $dbName, $useSsl, $usaPadrao),
                        ];
                    }
                    $sqlCreate = "CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
                    if (! @$m2->query($sqlCreate)) {
                        $ce = (string) $m2->error;
                        $m2->close();

                        return [
                            'ok' => false,
                            'message' => 'O banco "' . $dbName . '" não existe e o usuário SQL não tem permissão para criá-lo. Crie-o pelo painel da hospedagem e teste novamente. Detalhe: ' . $ce,
                        ];
                    }
                    $m2->close();
                    $criadoAgora = true;

                    $mysqli = mysqli_init();
                    @$mysqli->options(MYSQLI_OPT_CONNECT_TIMEOUT, 8);
                    if (defined('MYSQLI_OPT_READ_TIMEOUT')) {
                        @$mysqli->options(MYSQLI_OPT_READ_TIMEOUT, 8);
                    }
                    if (! @$mysqli->real_connect($host, $user, $pass, $dbName, $port, $socket, $flags)) {
                        $rcErr = (int) $mysqli->connect_errno;
                        return [
                            'ok' => false,
                            'error_meta' => $this->formatarMetaErroMysql($host, $port, $rcErr),
                            'message' => $this->formatarErroConexaoMysql($rcErr, (string) $mysqli->connect_error, $host, $port, $user, $dbName, $useSsl, $usaPadrao),
                        ];
                    }
                } else {
                    if ($errno === 1049) {
                        return [
                            'ok' => false,
                            'db_missing' => true,
                            'message' => 'Conexão ao servidor OK, mas o banco "' . $dbName . '" ainda não existe. Ao salvar a loja, o sistema tentará criá-lo automaticamente.',
                        ];
                    }

                    return [
                        'ok' => false,
                        'error_meta' => $this->formatarMetaErroMysql($host, $port, $errno),
                        'message' => $this->formatarErroConexaoMysql($errno, $err, $host, $port, $user, $dbName, $useSsl, $usaPadrao),
                    ];
                }
            } else {
                $jaExistia = true;
            }

            if (! @$mysqli->set_charset('utf8mb4')) {
                @$mysqli->set_charset('utf8');
            }

            $resTabs = @$mysqli->query('SHOW TABLES');
            if ($resTabs) {
                $tabelasCount = (int) $resTabs->num_rows;
                $resTabs->free();
            }
            $existingMapos = false;
            $existingEmitente = null;
            $stats = null;
            if ($jaExistia && $tabelasCount > 0) {
                $tabNames = [];
                $rt = @$mysqli->query('SHOW TABLES');
                if ($rt) {
                    while ($rw = $rt->fetch_row()) {
                        $tabNames[strtolower((string) $rw[0])] = true;
                    }
                    $rt->free();
                }
                if (isset($tabNames['emitente'])) {
                    $re = @$mysqli->query('SELECT nome, cnpj, ie, rua, numero, bairro, cidade, uf, telefone, email, cep, url_logo FROM `emitente` ORDER BY id ASC LIMIT 1');
                    if (! $re) {
                        $re = @$mysqli->query('SELECT nome, cnpj, ie, rua, numero, bairro, cidade, uf, telefone, email, cep FROM `emitente` ORDER BY id ASC LIMIT 1');
                    }
                    if ($re && ($emitRow = $re->fetch_assoc())) {
                        $existingMapos = ($tabelasCount >= 10) || isset($tabNames['usuarios']);
                        $emitSanitizado = [];
                        foreach ($emitRow as $ek => $ev) {
                            $sv = (string) ($ev ?? '');
                            if ($sv !== '' && function_exists('mb_check_encoding') && ! mb_check_encoding($sv, 'UTF-8')) {
                                $sv = function_exists('mb_convert_encoding')
                                    ? (string) mb_convert_encoding($sv, 'UTF-8', 'ISO-8859-1')
                                    : $sv;
                            }
                            $emitSanitizado[$ek] = html_entity_decode($sv, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        }
                        if (! isset($emitSanitizado['url_logo'])) {
                            $emitSanitizado['url_logo'] = '';
                        }
                        $existingEmitente = $emitSanitizado;
                        if ($existingMapos) {
                            $stats = ['produtos' => 0, 'clientes' => 0, 'usuarios' => 0];
                            foreach (['produtos', 'clientes', 'usuarios'] as $stTb) {
                                if (isset($tabNames[$stTb])) {
                                    $rc = @$mysqli->query("SELECT COUNT(*) AS c FROM `{$stTb}`");
                                    if ($rc && ($cw = $rc->fetch_assoc())) {
                                        $stats[$stTb] = (int) $cw['c'];
                                    }
                                }
                            }
                        }
                    }
                    if ($re) {
                        $re->free();
                    }
                }
            }
            $mysqli->close();
            $ms = (int) round((microtime(true) - $t0) * 1000);

            if ($criadoAgora) {
                $msg = 'Banco "' . $dbName . '" criado automaticamente e conectado com sucesso (' . $ms . ' ms).';
            } elseif ($existingMapos) {
                $msg = 'Banco Map-OS existente detectado (' . $ms . ' ms, ' . $tabelasCount . ' tabelas)! Emitente e cadastros existentes serão aproveitados sem sobrescrever seus dados.';
            } elseif ($jaExistia && $tabelasCount > 0) {
                $msg = 'Conexão OK (' . $ms . ' ms). Banco "' . $dbName . '" encontrado com ' . $tabelasCount . ' tabelas.';
            } else {
                $msg = 'Conexão OK (' . $ms . ' ms). Banco "' . $dbName . '" vazio e pronto para provisionamento.';
            }

            return [
                'ok' => true,
                'created' => $criadoAgora,
                'tables_count' => $tabelasCount,
                'latency_ms' => $ms,
                'existing_mapos' => $existingMapos,
                'existing_emitente' => $existingEmitente,
                'stats' => $stats,
                'message' => $msg,
            ];
        } catch (\Throwable $e) {
            $eCode = (int) $e->getCode();
            return [
                'ok' => false,
                'error_meta' => $this->formatarMetaErroMysql($host, $port, $eCode),
                'message' => $this->formatarErroConexaoMysql($eCode, (string) $e->getMessage(), $host, $port, $user, $dbName, $useSsl, $usaPadrao),
            ];
        } finally {
            if ($prevMode !== null && function_exists('mysqli_report')) {
                mysqli_report($prevMode);
            }
        }
    }

    public function garantirDiretoriosLoja(string $slug): void
    {
        $cleanSlug = multilojas_sanitizar_slug($slug);
        if ($cleanSlug === '' || $cleanSlug === 'matriz') {
            return;
        }
        $root = rtrim((string) FCPATH, "/\\");
        $dirs = [
            $root . '/assets/uploads/lojas/' . $cleanSlug,
            $root . '/assets/uploads/lojas/' . $cleanSlug . '/produtos',
            $root . '/assets/uploads/lojas/' . $cleanSlug . '/vitrine',
            $root . '/assets/uploads/lojas/' . $cleanSlug . '/temp',
            $root . '/assets/anexos/lojas/' . $cleanSlug,
            $root . '/assets/arquivos/lojas/' . $cleanSlug,
            $root . '/assets/userImage/lojas/' . $cleanSlug,
        ];
        $htaccess = "<FilesMatch \"\\.(?i:php|phtml|php\\d+|phar|pl|py|cgi|sh)$\">\n    Order allow,deny\n    Deny from all\n</FilesMatch>\n";
        foreach ($dirs as $d) {
            if (! is_dir($d)) {
                @mkdir($d, 0755, true);
            }
            if (is_dir($d) && ! is_file($d . '/.htaccess')) {
                @file_put_contents($d . '/.htaccess', $htaccess);
            }
        }
    }

    private function listarUsuariosMatrizIndexados(): array
    {
        $db = $this->getMatrizDb();
        $rows = $db->get('usuarios')->result_array();
        $map = [];
        foreach ($rows as $r) {
            $em = strtolower(trim((string) ($r['email'] ?? '')));
            if ($em !== '') {
                $map[$em] = $r;
            }
        }

        return $map;
    }

    private function clonarTabelaCompleta($srcDb, $dstDb, string $table, ?callable $transformRow = null): void
    {
        if (! $srcDb->table_exists($table) || ! $dstDb->table_exists($table)) {
            return;
        }
        $rows = $srcDb->get($table)->result_array();
        if (empty($rows)) {
            return;
        }

        $dstCols = $dstDb->list_fields($table);
        $dstColsMap = array_flip($dstCols);
        $batch = [];
        foreach ($rows as $row) {
            if ($transformRow !== null) {
                $row = $transformRow($row);
                if (! is_array($row)) {
                    continue;
                }
            }
            $filtered = [];
            foreach ($row as $k => $v) {
                if (isset($dstColsMap[$k])) {
                    $filtered[$k] = $v;
                }
            }
            if (! empty($filtered)) {
                $batch[] = $filtered;
            }
            if (count($batch) >= 150) {
                $dstDb->insert_batch($table, $batch);
                $batch = [];
            }
        }
        if (! empty($batch)) {
            $dstDb->insert_batch($table, $batch);
        }
    }

    public function garantirEstruturaSessaoLoginLoja($targetDb): void
    {
        if (! $targetDb || empty($targetDb->conn_id)) {
            return;
        }
        $matrizDb = $this->getMatrizDb();
        $criouAlgo = false;

        if (! $targetDb->table_exists('ci_sessions')) {
            $targetDb->query("CREATE TABLE IF NOT EXISTS `ci_sessions` (
                `id` VARCHAR(128) NOT NULL,
                `ip_address` VARCHAR(45) NOT NULL,
                `timestamp` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                `data` BLOB NOT NULL,
                PRIMARY KEY (`id`),
                KEY `ci_sessions_timestamp` (`timestamp`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $criouAlgo = true;
        }

        if (! $targetDb->table_exists('login_attempts') && $matrizDb && $matrizDb->table_exists('login_attempts')) {
            $createRow = $matrizDb->query('SHOW CREATE TABLE `login_attempts`')->row_array();
            $createSql = (string) ($createRow['Create Table'] ?? (is_array($createRow) ? (array_values($createRow)[1] ?? '') : ''));
            if ($createSql !== '') {
                $createSql = preg_replace('/\bAUTO_INCREMENT=\d+\s*/i', '', $createSql);
                $createSql = preg_replace('/^CREATE TABLE\s+/i', 'CREATE TABLE IF NOT EXISTS ', $createSql);
                $targetDb->query($createSql);
                $criouAlgo = true;
            }
        }

        if ($criouAlgo) {
            $targetDb->data_cache = [];
            $targetDb->list_tables(true);
        }

        if ($targetDb->table_exists('usuarios')) {
            $colDefs = [
                'sessao_versao' => 'INT(11) UNSIGNED NOT NULL DEFAULT 0',
                'tema_modo' => 'VARCHAR(20) NULL DEFAULT NULL',
                'totp_secreto' => 'VARCHAR(128) NULL DEFAULT NULL',
                'totp_ativado_em' => 'DATETIME NULL DEFAULT NULL',
                'totp_ultimo_passo' => 'BIGINT UNSIGNED NULL DEFAULT NULL',
            ];
            $alterouCol = false;
            foreach ($colDefs as $col => $def) {
                if (! $targetDb->field_exists($col, 'usuarios')) {
                    $targetDb->query("ALTER TABLE `usuarios` ADD COLUMN `{$col}` {$def}");
                    $alterouCol = true;
                }
            }
            if ($alterouCol) {
                $targetDb->data_cache = [];
                $targetDb->list_tables(true);
            }
        }

        if ($targetDb->table_exists('permissoes') && (int) $targetDb->count_all('permissoes') === 0 && $matrizDb && $matrizDb->table_exists('permissoes')) {
            $this->clonarTabelaCompleta($matrizDb, $targetDb, 'permissoes');
        }
    }

    public function provisionarBancoLoja(
        array $lojaRow,
        array $emitenteData,
        array $acessosUsuarios,
        array $opcoesClone,
        bool $isNovaLoja = false
    ): array {
        $this->ensureSchema();
        $lojaId = (int) $lojaRow['id'];
        $slug = (string) $lojaRow['slug'];
        $isMatriz = ! empty($lojaRow['is_matriz']) || $lojaId === 1;

        if (! $isMatriz) {
            $this->garantirDiretoriosLoja($slug);
        }

        $matrizDb = $this->getMatrizDb();
        $targetDb = $this->conectarBancoLoja($lojaRow);
        if (! $targetDb) {
            return ['ok' => false, 'message' => 'Não foi possível abrir conexão com o banco SQL da loja "' . $lojaRow['nome'] . '".'];
        }

        // Clona estrutura completa caso o banco da filial esteja vazio
        $precisaSchema = ! $isMatriz && (
            ! $targetDb->table_exists('usuarios')
            || ! $targetDb->table_exists('configuracoes')
            || ! $targetDb->table_exists('permissoes')
            || ! $targetDb->table_exists('emitente')
        );

        $origemLojaId = (int) ($opcoesClone['origem_loja_id'] ?? 1);
        $sourceDb = $matrizDb;
        if ($precisaSchema && $origemLojaId > 1 && $origemLojaId !== $lojaId) {
            $lojaOrigem = $this->getLojaById($origemLojaId);
            if (! $lojaOrigem) {
                return ['ok' => false, 'message' => 'A unidade de origem selecionada para cópia não foi encontrada.'];
            }
            $connOrig = $this->conectarBancoLoja($lojaOrigem);
            if (
                ! $connOrig
                || ! $connOrig->table_exists('usuarios')
                || ! $connOrig->table_exists('configuracoes')
                || ! $connOrig->table_exists('permissoes')
            ) {
                return ['ok' => false, 'message' => 'Não foi possível conectar à unidade de origem selecionada ("' . ($lojaOrigem['nome'] ?? '#' . $origemLojaId) . '") para copiar a estrutura e os dados.'];
            }
            $sourceDb = $connOrig;
        }

        $tabelasIgnorarSchema = [
            'multilojas_unidades',
            'multilojas_usuarios',
            'multilojas_tokens_troca',
            'multilojas_transferencias',
        ];

        $targetDb->query('SET FOREIGN_KEY_CHECKS = 0');

        try {
            if ($precisaSchema) {
                $resTables = $sourceDb->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
                $tabelas = $resTables ? $resTables->result_array() : [];
                foreach ($tabelas as $tbInfo) {
                    $tbName = (string) reset($tbInfo);
                    if ($tbName === '' || in_array($tbName, $tabelasIgnorarSchema, true)) {
                        continue;
                    }
                    if ($targetDb->table_exists($tbName)) {
                        continue;
                    }
                    $createRow = $sourceDb->query("SHOW CREATE TABLE `{$tbName}`")->row_array();
                    if (! $createRow) {
                        continue;
                    }
                    $createSql = (string) ($createRow['Create Table'] ?? array_values($createRow)[1] ?? '');
                    if ($createSql === '') {
                        continue;
                    }
                    $createSql = preg_replace('/\bAUTO_INCREMENT=\d+\s*/i', '', $createSql);
                    $createSql = preg_replace('/^CREATE TABLE\s+/i', 'CREATE TABLE IF NOT EXISTS ', $createSql);
                    $targetDb->query($createSql);
                }

                // CRÍTICO (CI3): table_exists() armazena lista vazia em data_cache['table_names']
                // antes do CREATE TABLE. Limpamos o cache para enxergar todas as 52+ tabelas criadas!
                $targetDb->data_cache = [];
                $targetDb->list_tables(true);

                // Seed obrigatório de permissões
                if ((int) $targetDb->count_all('permissoes') === 0 && $sourceDb->table_exists('permissoes')) {
                    $this->clonarTabelaCompleta($sourceDb, $targetDb, 'permissoes');
                }

                // Seed obrigatório de configurações
                if ((int) $targetDb->count_all('configuracoes') === 0 && $sourceDb->table_exists('configuracoes')) {
                    $this->clonarTabelaCompleta($sourceDb, $targetDb, 'configuracoes', function (array $r) use ($lojaRow, $emitenteData) {
                        $cfg = (string) ($r['config'] ?? '');
                        if (in_array($cfg, ['multilojas_ativo', 'multilojas_troca_supervisores', 'multilojas_ver_estoque_rede', 'multilojas_schema_ver'], true)) {
                            return null;
                        }
                        if ($cfg === 'app_name') {
                            $r['valor'] = (string) $lojaRow['nome'];
                        }
                        if ($cfg === 'vitrine_routing_cache') {
                            $r['valor'] = '';
                        }
                        if ($cfg === 'vitrine_config_json') {
                            $vDec = @json_decode((string) ($r['valor'] ?? ''), true);
                            if (is_array($vDec)) {
                                $vDec['nome_loja'] = trim((string) ($emitenteData['nome'] ?? '')) ?: (string) $lojaRow['nome'];
                                $vDec['logo_custom'] = '';
                                $vDec['whatsapp_numero'] = preg_replace('/\D+/', '', (string) ($emitenteData['telefone'] ?? ''));
                                $vDec['dominio_principal'] = '';
                                $vDec['subdominio_painel'] = '';
                                $vDec['subdominio_loja'] = '';
                                $vDec['routing_mode'] = 'erp_root';
                                $r['valor'] = json_encode($vDec, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                            }
                        }

                        return $r;
                    });
                }

                // Garante tabelas auxiliares básicas vazias/clonadas quando desejado (a partir da loja de origem selecionada)
                if (! empty($opcoesClone['clonar_produtos']) && $sourceDb->table_exists('produtos') && (int) $targetDb->count_all('produtos') === 0) {
                    $this->clonarTabelaCompleta($sourceDb, $targetDb, 'produtos', function (array $r) {
                        $r['estoque'] = 0;

                        return $r;
                    });
                    if ($targetDb->table_exists('produtos_variacoes') && $sourceDb->table_exists('produtos_variacoes') && (int) $targetDb->count_all('produtos_variacoes') === 0) {
                        $this->clonarTabelaCompleta($sourceDb, $targetDb, 'produtos_variacoes', function (array $r) {
                            $r['estoque'] = 0;

                            return $r;
                        });
                    }
                    if ($targetDb->table_exists('produtos_fotos') && $sourceDb->table_exists('produtos_fotos') && (int) $targetDb->count_all('produtos_fotos') === 0) {
                        $this->clonarTabelaCompleta($sourceDb, $targetDb, 'produtos_fotos');
                    }
                    if ($targetDb->table_exists('vitrine_produtos_fotos') && $sourceDb->table_exists('vitrine_produtos_fotos') && (int) $targetDb->count_all('vitrine_produtos_fotos') === 0) {
                        $this->clonarTabelaCompleta($sourceDb, $targetDb, 'vitrine_produtos_fotos');
                    }
                }

                if (! empty($opcoesClone['clonar_servicos']) && $sourceDb->table_exists('servicos') && (int) $targetDb->count_all('servicos') === 0) {
                    $this->clonarTabelaCompleta($sourceDb, $targetDb, 'servicos');
                }

                if (! empty($opcoesClone['clonar_clientes']) && $sourceDb->table_exists('clientes') && (int) $targetDb->count_all('clientes') === 0) {
                    $this->clonarTabelaCompleta($sourceDb, $targetDb, 'clientes');
                }

                if (! empty($opcoesClone['clonar_agenda'])) {
                    foreach (['agenda_fluxos', 'categorias', 'contas', 'marcas', 'payment_methods', 'garantias'] as $auxTb) {
                        if ($targetDb->table_exists($auxTb) && $sourceDb->table_exists($auxTb) && (int) $targetDb->count_all($auxTb) === 0) {
                            $this->clonarTabelaCompleta($sourceDb, $targetDb, $auxTb);
                        }
                    }
                }
            }

            // Atualiza ou insere emitente na base da loja (preservando emitente existente quando solicitado ou se nome vier vazio)
            if ($targetDb->table_exists('emitente')) {
                $emitAtual = $targetDb->order_by('id', 'ASC')->limit(1)->get('emitente')->row();
                $nomePostado = trim((string) ($emitenteData['nome'] ?? ''));
                $manterExistente = ! empty($emitenteData['_manter_existente']);
                unset($emitenteData['_manter_existente']);
                $preservarRemoto = ($emitAtual && ($manterExistente || (! $precisaSchema && $nomePostado === '')));

                if ($preservarRemoto) {
                    $cidadeUf = trim((string) ($emitAtual->cidade ?? '') . (! empty($emitAtual->uf) ? '/' . strtoupper((string) $emitAtual->uf) : ''));
                    $matrizDb->where('id', $lojaId)->update('multilojas_unidades', [
                        'emitente_resumo' => (string) ($emitAtual->nome ?? ''),
                        'cnpj' => (string) ($emitAtual->cnpj ?? ''),
                        'cidade_uf' => $cidadeUf,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                } elseif (! empty($emitenteData)) {
                    $payloadEmit = [
                        'nome' => $nomePostado !== '' ? $nomePostado : (string) $lojaRow['nome'],
                        'cnpj' => (string) ($emitenteData['cnpj'] ?? ''),
                        'ie' => (string) ($emitenteData['ie'] ?? ''),
                        'rua' => (string) ($emitenteData['rua'] ?? ''),
                        'numero' => (string) ($emitenteData['numero'] ?? ''),
                        'bairro' => (string) ($emitenteData['bairro'] ?? ''),
                        'cidade' => (string) ($emitenteData['cidade'] ?? ''),
                        'uf' => strtoupper(substr(trim((string) ($emitenteData['uf'] ?? '')), 0, 2)),
                        'telefone' => (string) ($emitenteData['telefone'] ?? ''),
                        'email' => (string) ($emitenteData['email'] ?? ''),
                        'cep' => (string) ($emitenteData['cep'] ?? ''),
                    ];
                    if (! empty($emitenteData['url_logo'])) {
                        $payloadEmit['url_logo'] = (string) $emitenteData['url_logo'];
                    }

                    if ($emitAtual) {
                        $targetDb->where('id', (int) $emitAtual->id)->update('emitente', $payloadEmit);
                    } else {
                        if (! isset($payloadEmit['url_logo'])) {
                            $payloadEmit['url_logo'] = '';
                        }
                        $targetDb->insert('emitente', $payloadEmit);
                    }

                    $cidadeUf = trim($payloadEmit['cidade'] . ($payloadEmit['uf'] !== '' ? '/' . $payloadEmit['uf'] : ''));
                    $matrizDb->where('id', $lojaId)->update('multilojas_unidades', [
                        'emitente_resumo' => $payloadEmit['nome'],
                        'cnpj' => $payloadEmit['cnpj'],
                        'cidade_uf' => $cidadeUf,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            // Garante sempre tabelas/colunas de sessão e login (inclusive em bancos Map-OS pré-existentes)
            $this->garantirEstruturaSessaoLoginLoja($targetDb);

            // Sincroniza acessos de usuários na base da loja (preservando tema_modo já configurado nesta loja!)
            $preservarUsuariosRemotos = ($isNovaLoja && ! $precisaSchema);
            $this->sincronizarAcessosUsuariosLoja($lojaRow, $targetDb, $acessosUsuarios, $preservarUsuariosRemotos);
        } finally {
            $targetDb->query('SET FOREIGN_KEY_CHECKS = 1');
        }

        // Atualiza cache de roteamento isolado da vitrine caso não exista na filial
        if (! $isMatriz) {
            $vitCache = rtrim((string) FCPATH, "/\\") . '/assets/uploads/lojas/' . $slug . '/temp/vitrine_routing_cache.json';
            if (! is_file($vitCache)) {
                @file_put_contents($vitCache, json_encode([
                    'routing_mode' => 'erp_root',
                    'vitrine_ativa' => 1,
                    'dominio_principal' => '',
                    'subdominio_painel' => '',
                    'subdominio_loja' => '',
                    'aceitar_subdominios' => 1,
                    'urls_amigaveis' => 1,
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
        }

        $this->sincronizarArquivoBoot();

        return ['ok' => true, 'schema_clonado' => $precisaSchema];
    }

    public function sincronizarAcessosUsuariosLoja(array $lojaRow, $targetDb, array $acessosUsuarios, bool $preservarUsuariosRemotos = false): void
    {
        $lojaId = (int) $lojaRow['id'];
        $isMatriz = ! empty($lojaRow['is_matriz']) || $lojaId === 1;
        $matrizDb = $this->getMatrizDb();
        $usersMatriz = $this->listarUsuariosMatrizIndexados();
        $now = date('Y-m-d H:i:s');
        $targetCols = array_flip($targetDb->list_fields('usuarios'));

        $emailsPermitidos = [];

        // Admins Mestres têm sempre acesso garantido em todas as lojas
        foreach ($usersMatriz as $em => $u) {
            if ((int) ($u['situacao'] ?? 0) === 1 && $this->isAdminMestre($em)) {
                $emailsPermitidos[$em] = (int) ($u['permissoes_id'] ?? 1);
            }
        }

        // Aplica escolhas explícitas do formulário de acessos
        foreach ($acessosUsuarios as $acc) {
            $em = strtolower(trim((string) ($acc['email'] ?? '')));
            if ($em === '' || empty($acc['ativo'])) {
                continue;
            }
            $permId = max(1, (int) ($acc['permissao_id'] ?? 2));
            $emailsPermitidos[$em] = $permId;
        }

        // Upsert dos autorizados no banco da loja
        foreach ($emailsPermitidos as $em => $permId) {
            $src = $usersMatriz[$em] ?? null;
            $existing = $targetDb->where('LOWER(email)', $em)->limit(1)->get('usuarios')->row_array();

            if ($existing) {
                $upd = [
                    'permissoes_id' => $permId,
                    'situacao' => 1,
                ];
                if ($src && $this->isAdminMestre($em)) {
                    if (isset($targetCols['senha']) && ! empty($src['senha'])) {
                        $upd['senha'] = (string) $src['senha'];
                    }
                    if (isset($targetCols['dataExpiracao'])) {
                        $upd['dataExpiracao'] = $src['dataExpiracao'];
                    }
                }
                // Na edição de loja, NÃO sobrescrevemos tema_modo existente do usuário nesta loja!
                $targetDb->where('idUsuarios', (int) $existing['idUsuarios'])->update('usuarios', $upd);
                $userIdLoja = (int) $existing['idUsuarios'];
                $nomeLoja = (string) ($existing['nome'] ?? ($src['nome'] ?? $em));
            } elseif ($src) {
                $ins = [];
                foreach ($src as $col => $val) {
                    if ($col === 'idUsuarios') {
                        continue;
                    }
                    if (isset($targetCols[$col])) {
                        $ins[$col] = $val;
                    }
                }
                $ins['permissoes_id'] = $permId;
                $ins['situacao'] = 1;
                if (isset($targetCols['sessao_versao'])) {
                    $ins['sessao_versao'] = 0;
                }
                $targetDb->insert('usuarios', $ins);
                $userIdLoja = (int) $targetDb->insert_id();
                $nomeLoja = (string) ($src['nome'] ?? $em);
            } else {
                continue;
            }

            $matrizDb->query(
                'INSERT INTO `multilojas_usuarios` (`loja_id`, `email`, `nome`, `usuario_id_loja`, `permissao_id_loja`, `ativo`, `updated_at`)
                 VALUES (?, ?, ?, ?, ?, 1, ?)
                 ON DUPLICATE KEY UPDATE `nome` = VALUES(`nome`), `usuario_id_loja` = VALUES(`usuario_id_loja`), `permissao_id_loja` = VALUES(`permissao_id_loja`), `ativo` = 1, `updated_at` = VALUES(`updated_at`)',
                [$lojaId, $em, $nomeLoja, $userIdLoja, $permId, $now]
            );
        }

        // Desativa usuários não-admin cujo acesso foi desmarcado nesta loja
        $todosDaLoja = $targetDb->select('idUsuarios, nome, email, permissoes_id, situacao, sessao_versao')->get('usuarios')->result_array();
        foreach ($todosDaLoja as $uLoja) {
            $em = strtolower(trim((string) ($uLoja['email'] ?? '')));
            if ($em === '' || isset($emailsPermitidos[$em])) {
                continue;
            }
            if ($preservarUsuariosRemotos && (int) ($uLoja['situacao'] ?? 0) === 1) {
                $matrizDb->query(
                    'INSERT INTO `multilojas_usuarios` (`loja_id`, `email`, `nome`, `usuario_id_loja`, `permissao_id_loja`, `ativo`, `updated_at`)
                     VALUES (?, ?, ?, ?, ?, 1, ?)
                     ON DUPLICATE KEY UPDATE `nome` = VALUES(`nome`), `usuario_id_loja` = VALUES(`usuario_id_loja`), `permissao_id_loja` = VALUES(`permissao_id_loja`), `ativo` = 1, `updated_at` = VALUES(`updated_at`)',
                    [$lojaId, $em, (string) ($uLoja['nome'] ?? $em), (int) $uLoja['idUsuarios'], (int) ($uLoja['permissoes_id'] ?? 2), $now]
                );
                continue;
            }
            if ($isMatriz && (int) $uLoja['idUsuarios'] === 1) {
                continue;
            }
            // Se não foi enviado no payload, só desativa se veio da lista gerenciada
            $upd = ['situacao' => 0];
            if (isset($targetCols['sessao_versao'])) {
                $upd['sessao_versao'] = ((int) ($uLoja['sessao_versao'] ?? 0)) + 1;
            }
            $targetDb->where('idUsuarios', (int) $uLoja['idUsuarios'])->update('usuarios', $upd);
            $matrizDb->where('loja_id', $lojaId)->where('LOWER(email)', $em)->update('multilojas_usuarios', [
                'ativo' => 0,
                'updated_at' => $now,
            ]);
        }
    }

    public function sincronizarUsuarioNaLojaAtual($userRow, ?int $lojaId = null): void
    {
        if (! $userRow) {
            return;
        }
        $this->ensureSchema();
        $idLoja = $lojaId ?? multilojas_loja_atual_id();
        $em = strtolower(trim((string) ($userRow->email ?? '')));
        if ($em === '') {
            return;
        }
        $db = $this->getMatrizDb();
        $db->query(
            'INSERT INTO `multilojas_usuarios` (`loja_id`, `email`, `nome`, `usuario_id_loja`, `permissao_id_loja`, `ativo`, `updated_at`)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE `nome` = VALUES(`nome`), `usuario_id_loja` = VALUES(`usuario_id_loja`), `permissao_id_loja` = VALUES(`permissao_id_loja`), `ativo` = VALUES(`ativo`), `updated_at` = VALUES(`updated_at`)',
            [
                $idLoja,
                $em,
                (string) ($userRow->nome ?? ''),
                (int) ($userRow->idUsuarios ?? 0),
                (int) ($userRow->permissoes_id ?? 2),
                (int) ($userRow->situacao ?? 1) === 1 ? 1 : 0,
                date('Y-m-d H:i:s'),
            ]
        );
    }

    public function sincronizarEmitenteLojaAtual(array $emitenteData): void
    {
        $this->ensureSchema();
        $idLoja = multilojas_loja_atual_id();
        $cidade = trim((string) ($emitenteData['cidade'] ?? ''));
        $uf = strtoupper(trim((string) ($emitenteData['uf'] ?? '')));
        $cidadeUf = trim($cidade . ($uf !== '' ? '/' . $uf : ''));
        $upd = ['updated_at' => date('Y-m-d H:i:s')];
        if (! empty($emitenteData['nome'])) {
            $upd['emitente_resumo'] = (string) $emitenteData['nome'];
        }
        if (array_key_exists('cnpj', $emitenteData)) {
            $upd['cnpj'] = (string) $emitenteData['cnpj'];
        }
        if ($cidadeUf !== '') {
            $upd['cidade_uf'] = $cidadeUf;
        }
        $this->getMatrizDb()->where('id', $idLoja)->update('multilojas_unidades', $upd);
    }

    public function sincronizarCredenciaisContaGlobal(string $emailAntigo, array $camposSync): void
    {
        $emailNorm = strtolower(trim($emailAntigo));
        if ($emailNorm === '' || empty($camposSync)) {
            return;
        }
        $this->ensureSchema();
        $matrizDb = $this->getMatrizDb();
        $lojas = $this->listarTodasLojas();

        $updBase = [];
        if (! empty($camposSync['senha_hash'])) {
            $updBase['senha'] = (string) $camposSync['senha_hash'];
        }
        if (! empty($camposSync['email'])) {
            $updBase['email'] = trim((string) $camposSync['email']);
        }
        if (! empty($camposSync['nome'])) {
            $updBase['nome'] = trim((string) $camposSync['nome']);
        }
        if (empty($updBase)) {
            return;
        }

        foreach ($lojas as $loja) {
            $conn = $this->conectarBancoLoja($loja);
            if (! $conn || ! $conn->table_exists('usuarios')) {
                continue;
            }
            $u = $conn->select('idUsuarios')->where('LOWER(email)', $emailNorm)->limit(1)->get('usuarios')->row();
            if ($u) {
                $conn->where('idUsuarios', (int) $u->idUsuarios)->update('usuarios', $updBase);
            }
        }

        $updMu = ['updated_at' => date('Y-m-d H:i:s')];
        if (! empty($updBase['email'])) {
            $updMu['email'] = strtolower($updBase['email']);
        }
        if (! empty($updBase['nome'])) {
            $updMu['nome'] = $updBase['nome'];
        }
        if (count($updMu) > 1) {
            $matrizDb->where('LOWER(email)', $emailNorm)->update('multilojas_usuarios', $updMu);
        }
    }

    public function gerarTokenTroca(string $email, int $lojaDestinoId, string $redirectTo = '', string $ip = ''): string
    {
        $this->ensureSchema();
        $db = $this->getMatrizDb();
        $now = time();
        $exp = $now + 120;
        $nonce = bin2hex(random_bytes(20));

        // Limpa tokens expirados antigos
        $db->where('expires_at <', $now - 60)->delete('multilojas_tokens_troca');

        $db->insert('multilojas_tokens_troca', [
            'nonce' => $nonce,
            'email' => strtolower(trim($email)),
            'loja_destino_id' => $lojaDestinoId,
            'redirect_to' => substr(trim($redirectTo), 0, 250),
            'ip' => substr(trim($ip), 0, 60),
            'expires_at' => $exp,
            'consumed_at' => null,
        ]);

        $payload = $nonce . '.' . $lojaDestinoId . '.' . $exp;

        return $payload . '.' . multilojas_hmac_sign($payload);
    }

    public function inspecionarTokenTroca(string $token): array
    {
        $parts = explode('.', trim($token));
        if (count($parts) !== 4) {
            return ['ok' => false, 'message' => 'Token de troca de loja inválido.'];
        }
        [$nonce, $lojaIdStr, $expStr, $sig] = $parts;
        if (! ctype_xdigit($nonce) || ! ctype_digit($lojaIdStr) || ! ctype_digit($expStr)) {
            return ['ok' => false, 'message' => 'Formato de token inválido.'];
        }
        $payload = $nonce . '.' . $lojaIdStr . '.' . $expStr;
        if (! multilojas_hmac_verify($payload, $sig)) {
            return ['ok' => false, 'message' => 'Assinatura de token inválida.'];
        }
        if ((int) $expStr < time()) {
            return ['ok' => false, 'message' => 'Token de troca expirado. Tente novamente.'];
        }

        return [
            'ok' => true,
            'loja_id' => (int) $lojaIdStr,
        ];
    }

    public function consumirTokenTroca(string $token, string $ip = ''): array
    {
        $this->ensureSchema();
        $parts = explode('.', trim($token));
        if (count($parts) !== 4) {
            return ['ok' => false, 'message' => 'Token de troca de loja inválido.'];
        }
        [$nonce, $lojaIdStr, $expStr, $sig] = $parts;
        if (! ctype_xdigit($nonce) || ! ctype_digit($lojaIdStr) || ! ctype_digit($expStr)) {
            return ['ok' => false, 'message' => 'Formato de token inválido.'];
        }
        $payload = $nonce . '.' . $lojaIdStr . '.' . $expStr;
        if (! multilojas_hmac_verify($payload, $sig)) {
            return ['ok' => false, 'message' => 'Assinatura de token inválida.'];
        }
        $now = time();
        if ((int) $expStr < $now) {
            return ['ok' => false, 'message' => 'Token de troca expirado. Tente novamente.'];
        }

        $db = $this->getMatrizDb();
        $db->where('nonce', $nonce)
            ->where('consumed_at IS NULL', null, false)
            ->where('expires_at >=', $now)
            ->update('multilojas_tokens_troca', ['consumed_at' => $now]);

        if ((int) $db->affected_rows() !== 1) {
            return ['ok' => false, 'message' => 'Token já utilizado ou expirado.'];
        }

        $row = $db->where('nonce', $nonce)->limit(1)->get('multilojas_tokens_troca')->row_array();
        if (! $row) {
            return ['ok' => false, 'message' => 'Token não encontrado.'];
        }

        return [
            'ok' => true,
            'email' => (string) $row['email'],
            'loja_id' => (int) $row['loja_destino_id'],
            'redirect_to' => (string) ($row['redirect_to'] ?? ''),
        ];
    }

    public function garantirUsuarioNaLoja(string $email, int $lojaId, bool $forcarSyncAdmin = false): ?object
    {
        $loja = $this->getLojaById($lojaId);
        if (! $loja) {
            return null;
        }
        $conn = $this->conectarBancoLoja($loja);
        if (! $conn || ! $conn->table_exists('usuarios')) {
            return null;
        }
        $this->garantirEstruturaSessaoLoginLoja($conn);
        $em = strtolower(trim($email));
        $row = $conn->where('LOWER(email)', $em)->limit(1)->get('usuarios')->row();
        if ($row) {
            if ($this->isAdminMestre($em)) {
                $src = $this->getMatrizDb()->where('LOWER(email)', $em)->limit(1)->get('usuarios')->row_array();
                if ($src) {
                    $cols = array_flip($conn->list_fields('usuarios'));
                    $upd = [];
                    if ((int) ($row->situacao ?? 0) !== 1) {
                        $upd['situacao'] = 1;
                    }
                    $expAtual = trim((string) ($row->dataExpiracao ?? ''));
                    $expSrc = $src['dataExpiracao'] ?? null;
                    $expirada = ($expAtual !== '' && $expAtual !== '0000-00-00' && strtotime($expAtual) < strtotime(date('Y-m-d')));
                    if (isset($cols['dataExpiracao']) && ($forcarSyncAdmin || $expirada || $expAtual !== trim((string) ($expSrc ?? '')))) {
                        $upd['dataExpiracao'] = $expSrc;
                    }
                    if (isset($cols['senha']) && ! empty($src['senha']) && ($forcarSyncAdmin || (string) ($row->senha ?? '') !== (string) $src['senha'])) {
                        $upd['senha'] = (string) $src['senha'];
                    }
                    if (isset($cols['permissoes_id']) && ! empty($src['permissoes_id']) && (int) ($row->permissoes_id ?? 0) !== (int) $src['permissoes_id']) {
                        $upd['permissoes_id'] = (int) $src['permissoes_id'];
                    }
                    if (! empty($upd)) {
                        $conn->where('idUsuarios', (int) $row->idUsuarios)->update('usuarios', $upd);
                        $row = $conn->where('idUsuarios', (int) $row->idUsuarios)->limit(1)->get('usuarios')->row();
                    }
                }
            }

            return $row;
        }

        // Se for Admin Mestre acessando filial recém-criada, cria/espelha conta do Admin Mestre automaticamente
        if ($this->isAdminMestre($em)) {
            $src = $this->getMatrizDb()->where('LOWER(email)', $em)->limit(1)->get('usuarios')->row_array();
            if ($src) {
                $cols = array_flip($conn->list_fields('usuarios'));
                $ins = [];
                foreach ($src as $k => $v) {
                    if ($k === 'idUsuarios') {
                        continue;
                    }
                    if (isset($cols[$k])) {
                        $ins[$k] = $v;
                    }
                }
                $ins['situacao'] = 1;
                $ins['permissoes_id'] = (int) ($src['permissoes_id'] ?? 1);
                $conn->insert('usuarios', $ins);

                return $conn->where('LOWER(email)', $em)->limit(1)->get('usuarios')->row();
            }
        }

        return null;
    }

    public function resolverAutenticacaoLogin(string $email, string $password): array
    {
        $this->ensureSchema();
        $emailNorm = strtolower(trim($email));
        $lojaAtual = multilojas_resolver_loja_ativa();
        $lojaAtualId = (int) ($lojaAtual['id'] ?? 1);
        $resolvedBy = (string) ($lojaAtual['resolved_by'] ?? 'default');

        $isAdmin = $this->isAdminMestre($emailNorm);

        // Se a loja atual foi resolvida por subdomínio dedicado, respeita o isolamento rígido
        if ($resolvedBy === 'host') {
            if (! empty($lojaAtual['em_manutencao']) && ! $isAdmin) {
                return ['ok' => false, 'message' => 'Esta unidade está temporariamente em manutenção. Aguarde a liberação do administrador.'];
            }
            if (! $isAdmin && ! $this->usuarioTemAcessoLoja($emailNorm, $lojaAtualId)) {
                return ['ok' => false, 'message' => 'Sua conta não possui acesso liberado para esta unidade.'];
            }

            return ['ok' => true, 'local' => true];
        }

        // Em domínio principal compartilhado:
        if ($isAdmin) {
            return ['ok' => true, 'local' => true];
        }

        $permitidas = $this->listarLojasPermitidasUsuario($emailNorm, false);
        if (empty($permitidas)) {
            // Verifica se usuário existe mas todas suas lojas estão em manutenção
            $todasComManut = $this->listarLojasPermitidasUsuario($emailNorm, true);
            if (! empty($todasComManut)) {
                return ['ok' => false, 'message' => 'Sua unidade vinculada está em manutenção no momento.'];
            }

            return ['ok' => false, 'message' => 'Os dados de acesso estão incorretos.'];
        }

        // Se o funcionário tem acesso à loja atualmente selecionada no cookie, autentica nela normalmente
        foreach ($permitidas as $pl) {
            if ((int) $pl['id'] === $lojaAtualId) {
                return ['ok' => true, 'local' => true];
            }
        }

        // Funcionário não tem acesso à loja do cookie (ex.: Matriz), mas tem acesso à outra loja (ex.: Filial 2)
        // Testa a senha na primeira loja autorizada para redirecioná-lo diretamente para lá!
        foreach ($permitidas as $pl) {
            $conn = $this->conectarBancoLoja($pl);
            if (! $conn || ! $conn->table_exists('usuarios')) {
                continue;
            }
            $uAlvo = $conn->where('LOWER(email)', $emailNorm)->where('situacao', 1)->limit(1)->get('usuarios')->row();
            if ($uAlvo && password_verify($password, (string) $uAlvo->senha)) {
                return [
                    'ok' => true,
                    'local' => false,
                    'redirect_store' => $pl,
                    'user' => $uAlvo,
                ];
            }
        }

        return ['ok' => false, 'message' => 'Os dados de acesso estão incorretos.'];
    }

    public function obterResumoExecutivoRede(): array
    {
        $this->ensureSchema();
        $lojas = $this->listarTodasLojas();
        $inicioMes = date('Y-m-01');
        $fimMes = date('Y-m-t');
        $hoje = date('Y-m-d');
        $cards = [];

        foreach ($lojas as $loja) {
            $t0 = microtime(true);
            $conn = $this->conectarBancoLoja($loja);
            $ms = (int) round((microtime(true) - $t0) * 1000);

            $card = [
                'id' => (int) $loja['id'],
                'slug' => (string) $loja['slug'],
                'nome' => (string) $loja['nome'],
                'sigla' => (string) $loja['sigla'],
                'cor' => (string) $loja['cor'],
                'subdominio' => (string) $loja['subdominio'],
                'is_matriz' => (int) $loja['is_matriz'],
                'ativo' => (int) $loja['ativo'],
                'em_manutencao' => (int) $loja['em_manutencao'],
                'db_usa_credencial_padrao' => (int) ($loja['db_usa_credencial_padrao'] ?? 1),
                'db_ssl' => (int) ($loja['db_ssl'] ?? 0),
                'db_database' => (string) $loja['db_database'],
                'emitente_resumo' => (string) $loja['emitente_resumo'],
                'cnpj' => (string) $loja['cnpj'],
                'cidade_uf' => (string) $loja['cidade_uf'],
                'is_atual' => (int) $loja['id'] === multilojas_loja_atual_id(),
                'db_online' => (bool) $conn,
                'latency_ms' => $ms,
                'vendas_hoje_qtd' => 0,
                'vendas_mes_total' => 0.0,
                'os_abertas_qtd' => 0,
                'receitas_mes' => 0.0,
                'despesas_mes' => 0.0,
                'saldo_mes' => 0.0,
                'estoque_critico_qtd' => 0,
                'usuarios_ativos_qtd' => 0,
            ];

            if ($conn) {
                if ($conn->table_exists('vendas')) {
                    $qHoje = $conn->query('SELECT COUNT(*) AS qtd FROM `vendas` WHERE DATE(`dataVenda`) = ?', [$hoje])->row();
                    $card['vendas_hoje_qtd'] = (int) ($qHoje->qtd ?? 0);
                    $qMes = $conn->query("SELECT COALESCE(SUM(`valorTotal`), 0) AS total FROM `vendas` WHERE DATE(`dataVenda`) BETWEEN ? AND ? AND `status` <> 'Cancelado'", [$inicioMes, $fimMes])->row();
                    $card['vendas_mes_total'] = round((float) ($qMes->total ?? 0), 2);
                }
                if ($conn->table_exists('os')) {
                    $qOs = $conn->query("SELECT COUNT(*) AS qtd FROM `os` WHERE `status` NOT IN ('Faturado', 'Finalizado', 'Cancelado')")->row();
                    $card['os_abertas_qtd'] = (int) ($qOs->qtd ?? 0);
                }
                if ($conn->table_exists('lancamentos')) {
                    $qRec = $conn->query("SELECT COALESCE(SUM(`valor` - COALESCE(`valor_desconto`, 0)), 0) AS total FROM `lancamentos` WHERE `tipo` = 'receita' AND `data_vencimento` BETWEEN ? AND ?", [$inicioMes, $fimMes])->row();
                    $qDes = $conn->query("SELECT COALESCE(SUM(`valor` - COALESCE(`valor_desconto`, 0)), 0) AS total FROM `lancamentos` WHERE `tipo` = 'despesa' AND `data_vencimento` BETWEEN ? AND ?", [$inicioMes, $fimMes])->row();
                    $card['receitas_mes'] = round((float) ($qRec->total ?? 0), 2);
                    $card['despesas_mes'] = round((float) ($qDes->total ?? 0), 2);
                    $card['saldo_mes'] = round($card['receitas_mes'] - $card['despesas_mes'], 2);
                }
                if ($conn->table_exists('produtos')) {
                    $qEst = $conn->query('SELECT COUNT(*) AS qtd FROM `produtos` WHERE `estoqueMinimo` > 0 AND `estoque` <= `estoqueMinimo` AND `controla_estoque` = 1')->row();
                    $card['estoque_critico_qtd'] = (int) ($qEst->qtd ?? 0);
                }
                if ($conn->table_exists('usuarios')) {
                    $qUsr = $conn->query('SELECT COUNT(*) AS qtd FROM `usuarios` WHERE `situacao` = 1')->row();
                    $card['usuarios_ativos_qtd'] = (int) ($qUsr->qtd ?? 0);
                }
                if ($conn->table_exists('emitente')) {
                    $emRow = $conn->order_by('id', 'ASC')->limit(1)->get('emitente')->row();
                    if ($emRow && ! empty($emRow->nome)) {
                        $card['emitente_resumo'] = (string) $emRow->nome;
                        $card['cnpj'] = (string) ($emRow->cnpj ?? '');
                        $card['cidade_uf'] = trim((string) ($emRow->cidade ?? '') . (! empty($emRow->uf) ? '/' . strtoupper((string) $emRow->uf) : ''));
                    }
                }
            }

            $cards[] = $card;
        }

        $transferencias = $this->getMatrizDb()->select('t.*, lo.nome AS origem_nome, lo.sigla AS origem_sigla, ld.nome AS destino_nome, ld.sigla AS destino_sigla')
            ->from('multilojas_transferencias t')
            ->join('multilojas_unidades lo', 'lo.id = t.loja_origem_id', 'left')
            ->join('multilojas_unidades ld', 'ld.id = t.loja_destino_id', 'left')
            ->order_by('t.id', 'DESC')
            ->limit(25)
            ->get()
            ->result_array();

        return [
            'lojas' => $cards,
            'transferencias' => $transferencias,
        ];
    }

    public function buscarProdutosEstoqueLoja(int $lojaId, string $termo = ''): array
    {
        $loja = $this->getLojaById($lojaId);
        if (! $loja) {
            return [];
        }
        $conn = $this->conectarBancoLoja($loja);
        if (! $conn || ! $conn->table_exists('produtos')) {
            return [];
        }

        $conn->select('idProdutos, codDeBarra, descricao, unidade, estoque, tem_variacoes, precoCompra, precoVenda')
            ->from('produtos')
            ->where('controla_estoque', 1);

        $q = trim($termo);
        if ($q !== '') {
            $conn->group_start()
                ->like('descricao', $q)
                ->or_like('codDeBarra', $q)
                ->group_end();
        }

        $produtos = $conn->order_by('descricao', 'ASC')->limit(30)->get()->result_array();
        $temVarTabela = $conn->table_exists('produtos_variacoes');

        $out = [];
        foreach ($produtos as $p) {
            $vars = [];
            if ($temVarTabela && ! empty($p['tem_variacoes'])) {
                $vars = $conn->select('id, nome, estoque, precoCompra, precoVenda')
                    ->where('produtos_id', (int) $p['idProdutos'])
                    ->order_by('ordem', 'ASC')
                    ->order_by('id', 'ASC')
                    ->get('produtos_variacoes')
                    ->result_array();
            }
            $out[] = [
                'id' => (int) $p['idProdutos'],
                'descricao' => html_entity_decode((string) $p['descricao'], ENT_QUOTES, 'UTF-8'),
                'codDeBarra' => (string) ($p['codDeBarra'] ?? ''),
                'unidade' => (string) ($p['unidade'] ?? 'UN'),
                'estoque' => (int) $p['estoque'],
                'tem_variacoes' => ! empty($p['tem_variacoes']) ? 1 : 0,
                'variacoes' => $vars,
            ];
        }

        return $out;
    }

    private function normalizarTextoComparacao(string $texto): string
    {
        $s = html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = (string) preg_replace('/\s+/u', ' ', trim($s));
        return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
    }

    private function assinaturaConexaoDb($db): string
    {
        if (! $db) {
            return '';
        }
        $rawHost = trim((string) ($db->hostname ?? ''));
        [$host, $port] = $this->normalizarHostPorta($rawHost);
        if (isset($db->port) && (int) $db->port > 0) {
            $port = (int) $db->port;
        }
        $hostLow = strtolower($host);
        if ($hostLow === 'localhost' || $hostLow === '::1') {
            $hostLow = '127.0.0.1';
        }
        $dbName = strtolower(trim((string) ($db->database ?? '')));

        return $hostLow . '|' . $port . '|' . $dbName;
    }

    private function garantirEstruturaProdutosTransferencia($db, bool $precisaVariacoes = false): array
    {
        if (! $db || empty($db->conn_id)) {
            return ['ok' => false, 'message' => 'Conexão inválida com o banco de destino.'];
        }
        if (! $db->table_exists('produtos')) {
            return ['ok' => false, 'message' => 'Tabela "produtos" não encontrada no banco da unidade de destino.'];
        }

        $ddlAlterado = false;
        $prodCols = array_flip($db->list_fields('produtos'));
        if (! isset($prodCols['ativo'])) {
            $db->query("ALTER TABLE `produtos` ADD COLUMN `ativo` TINYINT(1) NOT NULL DEFAULT 1");
            $ddlAlterado = true;
        }
        if (! isset($prodCols['controla_estoque'])) {
            $db->query("ALTER TABLE `produtos` ADD COLUMN `controla_estoque` TINYINT(1) NOT NULL DEFAULT 1");
            $ddlAlterado = true;
        }
        if (! isset($prodCols['tem_variacoes'])) {
            $db->query("ALTER TABLE `produtos` ADD COLUMN `tem_variacoes` TINYINT(1) NOT NULL DEFAULT 0");
            $ddlAlterado = true;
        }

        if ($precisaVariacoes) {
            if (! $db->table_exists('produtos_variacoes')) {
                $okVarTb = $db->query("CREATE TABLE IF NOT EXISTS `produtos_variacoes` (
                    `id` INT NOT NULL AUTO_INCREMENT,
                    `produtos_id` INT NOT NULL,
                    `nome` VARCHAR(120) NOT NULL,
                    `precoCompra` DECIMAL(10,2) DEFAULT NULL,
                    `precoVenda` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `ordem` INT NOT NULL DEFAULT 0,
                    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                    `controla_estoque` TINYINT(1) NOT NULL DEFAULT 1,
                    `estoque` INT NOT NULL DEFAULT 0,
                    `estoqueMinimo` INT NOT NULL DEFAULT 0,
                    `imagem` VARCHAR(255) DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_pv_produto` (`produtos_id`),
                    KEY `idx_pv_nome` (`nome`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                if ($okVarTb === false) {
                    $err = $db->error();
                    return ['ok' => false, 'message' => 'Falha ao criar tabela de variações no destino: ' . ($err['message'] ?? 'erro SQL')];
                }
                $ddlAlterado = true;
            } else {
                $pvCols = array_flip($db->list_fields('produtos_variacoes'));
                $addCols = [
                    'controla_estoque' => "TINYINT(1) NOT NULL DEFAULT 1",
                    'estoque' => "INT NOT NULL DEFAULT 0",
                    'estoqueMinimo' => "INT NOT NULL DEFAULT 0",
                    'ordem' => "INT NOT NULL DEFAULT 0",
                    'created_at' => "TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP",
                    'imagem' => "VARCHAR(255) DEFAULT NULL",
                ];
                foreach ($addCols as $col => $def) {
                    if (! isset($pvCols[$col])) {
                        $db->query("ALTER TABLE `produtos_variacoes` ADD COLUMN `{$col}` {$def}");
                        $ddlAlterado = true;
                    }
                }
            }
        }

        if ($ddlAlterado) {
            $db->data_cache = [];
            $db->list_tables(true);
        }

        return ['ok' => true, 'message' => ''];
    }

    private function localizarProdutoDestino($dbDest, array $prodOrig, $dbOrig = null): ?array
    {
        $descOrigNorm = $this->normalizarTextoComparacao((string) ($prodOrig['descricao'] ?? ''));
        $barcode = trim((string) ($prodOrig['codDeBarra'] ?? ''));
        $barcodeValido = ($barcode !== '' && $barcode !== '0');

        $rowsPorBarcode = [];
        if ($barcodeValido) {
            $qBar = $dbDest->where('TRIM(codDeBarra) =', $barcode)
                ->order_by('ativo', 'DESC')
                ->order_by('idProdutos', 'ASC')
                ->get('produtos');
            if ($qBar !== false) {
                $rowsPorBarcode = $qBar->result_array();
                foreach ($rowsPorBarcode as $rb) {
                    if ($descOrigNorm !== '' && $this->normalizarTextoComparacao((string) ($rb['descricao'] ?? '')) === $descOrigNorm) {
                        return $rb;
                    }
                }
            }
        }

        if ($descOrigNorm !== '') {
            $qDesc = $dbDest->query(
                "SELECT * FROM `produtos` WHERE LOWER(TRIM(descricao)) = ? ORDER BY ativo DESC, idProdutos ASC LIMIT 10",
                [$descOrigNorm]
            );
            if ($qDesc !== false) {
                $rowsDesc = $qDesc->result_array();
                foreach ($rowsDesc as $rd) {
                    if ($this->normalizarTextoComparacao((string) ($rd['descricao'] ?? '')) === $descOrigNorm) {
                        return $rd;
                    }
                }
            }
            $rawDescTrim = trim((string) ($prodOrig['descricao'] ?? ''));
            if ($rawDescTrim !== '') {
                $qLike = $dbDest->query(
                    "SELECT * FROM `produtos` WHERE descricao = ? ORDER BY ativo DESC, idProdutos ASC LIMIT 5",
                    [$rawDescTrim]
                );
                if ($qLike !== false) {
                    foreach ($qLike->result_array() as $rl) {
                        if ($this->normalizarTextoComparacao((string) ($rl['descricao'] ?? '')) === $descOrigNorm) {
                            return $rl;
                        }
                    }
                }
            }
        }

        if (count($rowsPorBarcode) === 1 && $barcodeValido) {
            $barcodeUnicoNaOrigem = true;
            if ($dbOrig) {
                $qtdOrigBar = (int) $dbOrig->where('TRIM(codDeBarra) =', $barcode)->count_all_results('produtos');
                if ($qtdOrigBar > 1) {
                    $barcodeUnicoNaOrigem = false;
                }
            }
            if ($barcodeUnicoNaOrigem) {
                return $rowsPorBarcode[0];
            }
        }

        return null;
    }

    private function inserirMovimentacaoSegura($db, array $dados): void
    {
        if (! $db || ! $db->table_exists('produtos_movimentacoes')) {
            return;
        }
        $cols = array_flip($db->list_fields('produtos_movimentacoes'));
        $payload = [];
        foreach ($dados as $k => $v) {
            if (isset($cols[$k])) {
                $payload[$k] = $v;
            }
        }
        if (! empty($payload)) {
            $db->insert('produtos_movimentacoes', $payload);
        }
    }

    public function transferirEstoqueEntreLojas(
        int $origemId,
        int $destinoId,
        int $produtoOrigemId,
        int $variacaoOrigemId,
        int $quantidade,
        string $observacao,
        string $usuarioEmail
    ): array {
        $this->ensureSchema();
        if ($origemId <= 0 || $destinoId <= 0 || $origemId === $destinoId) {
            return ['ok' => false, 'message' => 'Selecione duas unidades diferentes para transferir o estoque.'];
        }
        if ($produtoOrigemId <= 0 || $quantidade <= 0) {
            return ['ok' => false, 'message' => 'Informe um produto válido e quantidade maior que zero.'];
        }

        $lojaOrig = $this->getLojaById($origemId);
        $lojaDest = $this->getLojaById($destinoId);
        if (! $lojaOrig || ! $lojaDest) {
            return ['ok' => false, 'message' => 'Unidade de origem ou destino não encontrada.'];
        }

        $dbOrig = $this->conectarBancoLoja($lojaOrig);
        $dbDest = $this->conectarBancoLoja($lojaDest);
        if (! $dbOrig || ! $dbDest) {
            return ['ok' => false, 'message' => 'Falha ao conectar no banco de uma das unidades.'];
        }

        $sigOrig = $this->assinaturaConexaoDb($dbOrig);
        $sigDest = $this->assinaturaConexaoDb($dbDest);
        if ($sigOrig !== '' && $sigOrig === $sigDest) {
            return ['ok' => false, 'message' => 'As unidades de origem e destino estão apontando para o mesmo banco SQL. Verifique a configuração em Multi-Lojas.'];
        }

        $prodOrig = $dbOrig->where('idProdutos', $produtoOrigemId)->limit(1)->get('produtos')->row_array();
        if (! $prodOrig) {
            return ['ok' => false, 'message' => 'Produto não encontrado na unidade de origem.'];
        }

        $temTabVarOrig = $dbOrig->table_exists('produtos_variacoes');
        $varOrig = null;
        if ($variacaoOrigemId > 0 && $temTabVarOrig) {
            $varOrig = $dbOrig->where('id', $variacaoOrigemId)
                ->where('produtos_id', $produtoOrigemId)
                ->limit(1)
                ->get('produtos_variacoes')
                ->row_array();
            if (! $varOrig) {
                return ['ok' => false, 'message' => 'Variação selecionada não encontrada na origem.'];
            }
            $estoqueOrigAtual = (int) $varOrig['estoque'];
        } else {
            if (! empty($prodOrig['tem_variacoes']) && $temTabVarOrig) {
                $qtdVarsOrig = (int) $dbOrig->where('produtos_id', $produtoOrigemId)->count_all_results('produtos_variacoes');
                if ($qtdVarsOrig > 0) {
                    return ['ok' => false, 'message' => 'Este produto possui variações. Selecione qual variação deseja transferir.'];
                }
            }
            $estoqueOrigAtual = (int) $prodOrig['estoque'];
        }

        if ($estoqueOrigAtual < $quantidade) {
            return ['ok' => false, 'message' => 'Estoque insuficiente na unidade de origem (disponível: ' . $estoqueOrigAtual . ').'];
        }

        $checkDestSchema = $this->garantirEstruturaProdutosTransferencia($dbDest, (bool) $varOrig);
        if (empty($checkDestSchema['ok'])) {
            return ['ok' => false, 'message' => (string) $checkDestSchema['message']];
        }

        $now = date('Y-m-d H:i:s');
        $obsLimpa = trim($observacao);
        $varChave = $varOrig ? trim((string) $varOrig['nome']) : '';
        $varChaveNorm = $varChave !== '' ? $this->normalizarTextoComparacao($varChave) : '';
        $produtoCriado = false;
        $produtoReativado = false;
        $prodDestId = 0;
        $varDestId = 0;
        $varDestNome = $varChave;
        $estDestAnt = 0;
        $estDestNovo = 0;
        $estOrigNovo = 0;
        $origTxOpen = false;
        $destTxOpen = false;

        // Fase 1: Grava e valida integralmente no banco da unidade de DESTINO antes de debitar a origem
        $dbDest->trans_begin();
        $destTxOpen = true;

        $prodDest = $this->localizarProdutoDestino($dbDest, $prodOrig, $dbOrig);
        if (! $prodDest) {
            $colsDest = array_flip($dbDest->list_fields('produtos'));
            $novoProd = [];
            foreach ($prodOrig as $k => $v) {
                if ($k === 'idProdutos') {
                    continue;
                }
                if (isset($colsDest[$k])) {
                    $novoProd[$k] = $v;
                }
            }
            $novoProd['codDeBarra'] = (string) ($prodOrig['codDeBarra'] ?? '');
            $novoProd['descricao'] = (string) ($prodOrig['descricao'] ?? '');
            $novoProd['precoVenda'] = isset($prodOrig['precoVenda']) && $prodOrig['precoVenda'] !== null ? $prodOrig['precoVenda'] : 0;
            $novoProd['estoque'] = 0;
            if (isset($colsDest['ativo'])) {
                $novoProd['ativo'] = 1;
            }
            if (isset($colsDest['controla_estoque'])) {
                $novoProd['controla_estoque'] = 1;
            }
            if (isset($colsDest['tem_variacoes'])) {
                $novoProd['tem_variacoes'] = $varOrig ? 1 : 0;
            }
            $okInsProd = $dbDest->insert('produtos', $novoProd);
            $prodDestId = (int) $dbDest->insert_id();
            if ($okInsProd === false || $prodDestId <= 0) {
                $errDest = $dbDest->error();
                $dbDest->trans_rollback();
                return ['ok' => false, 'message' => 'Falha ao cadastrar o produto na unidade de destino (' . $lojaDest['nome'] . '): ' . ($errDest['message'] ?? 'erro SQL') . '. Nenhum estoque foi descontado da origem.'];
            }
            $prodDest = $dbDest->where('idProdutos', $prodDestId)->limit(1)->get('produtos')->row_array();
            $produtoCriado = true;
        } else {
            $prodDestId = (int) $prodDest['idProdutos'];
            $reativarUpd = [];
            if (array_key_exists('ativo', $prodDest) && (int) $prodDest['ativo'] === 0) {
                $reativarUpd['ativo'] = 1;
            }
            if (array_key_exists('controla_estoque', $prodDest) && (int) $prodDest['controla_estoque'] === 0) {
                $reativarUpd['controla_estoque'] = 1;
            }
            if (! empty($reativarUpd)) {
                $okReat = $dbDest->where('idProdutos', $prodDestId)->update('produtos', $reativarUpd);
                if ($okReat === false) {
                    $errDest = $dbDest->error();
                    $dbDest->trans_rollback();
                    return ['ok' => false, 'message' => 'Falha ao reativar o produto no destino: ' . ($errDest['message'] ?? 'erro SQL') . '.'];
                }
                $produtoReativado = true;
            }
        }

        if ($varOrig) {
            $okFlag = $dbDest->where('idProdutos', $prodDestId)->update('produtos', ['tem_variacoes' => 1]);
            if ($okFlag === false) {
                $errDest = $dbDest->error();
                $dbDest->trans_rollback();
                return ['ok' => false, 'message' => 'Falha ao preparar variação no destino: ' . ($errDest['message'] ?? 'erro SQL') . '.'];
            }

            $varsDestRows = $dbDest->where('produtos_id', $prodDestId)->get('produtos_variacoes')->result_array();
            $varDest = null;
            foreach ($varsDestRows as $vdRow) {
                if ($this->normalizarTextoComparacao((string) ($vdRow['nome'] ?? '')) === $varChaveNorm) {
                    $varDest = $vdRow;
                    break;
                }
            }

            if (! $varDest) {
                $pvColsDest = array_flip($dbDest->list_fields('produtos_variacoes'));
                $novaVar = [
                    'produtos_id' => $prodDestId,
                    'nome' => $varChave,
                    'precoCompra' => $varOrig['precoCompra'] ?? null,
                    'precoVenda' => isset($varOrig['precoVenda']) && $varOrig['precoVenda'] !== null ? $varOrig['precoVenda'] : 0,
                    'ordem' => (int) ($varOrig['ordem'] ?? 0),
                    'created_at' => $now,
                    'controla_estoque' => 1,
                    'estoque' => 0,
                    'estoqueMinimo' => (int) ($varOrig['estoqueMinimo'] ?? 0),
                    'imagem' => $varOrig['imagem'] ?? null,
                ];
                $payloadVar = [];
                foreach ($novaVar as $vk => $vv) {
                    if (isset($pvColsDest[$vk])) {
                        $payloadVar[$vk] = $vv;
                    }
                }
                $okInsVar = $dbDest->insert('produtos_variacoes', $payloadVar);
                $varDestId = (int) $dbDest->insert_id();
                if ($okInsVar === false || $varDestId <= 0) {
                    $errDest = $dbDest->error();
                    $dbDest->trans_rollback();
                    return ['ok' => false, 'message' => 'Falha ao criar a variação "' . $varChave . '" no destino: ' . ($errDest['message'] ?? 'erro SQL') . '.'];
                }
                $estDestAnt = 0;
            } else {
                $varDestId = (int) $varDest['id'];
                $estDestAnt = (int) $varDest['estoque'];
            }

            $estDestNovo = $estDestAnt + $quantidade;
            $okUpdVarDest = $dbDest->where('id', $varDestId)->update('produtos_variacoes', ['estoque' => $estDestNovo, 'controla_estoque' => 1]);
            $sumDestRow = $dbDest->query('SELECT COALESCE(SUM(estoque),0) AS s FROM `produtos_variacoes` WHERE `produtos_id` = ?', [$prodDestId]);
            $sumDest = ($sumDestRow !== false && $sumDestRow->row()) ? (int) $sumDestRow->row()->s : $estDestNovo;
            $okUpdPaiDest = $dbDest->where('idProdutos', $prodDestId)->update('produtos', ['estoque' => $sumDest]);

            if ($okUpdVarDest === false || $okUpdPaiDest === false) {
                $errDest = $dbDest->error();
                $dbDest->trans_rollback();
                return ['ok' => false, 'message' => 'Falha ao creditar estoque da variação no destino: ' . ($errDest['message'] ?? 'erro SQL') . '.'];
            }

            // Verificação pós-escrita no destino
            $chkVarDest = $dbDest->where('id', $varDestId)->limit(1)->get('produtos_variacoes')->row_array();
            if (! $chkVarDest || (int) $chkVarDest['estoque'] !== $estDestNovo) {
                $dbDest->trans_rollback();
                return ['ok' => false, 'message' => 'Não foi possível confirmar o saldo creditado na variação de destino. Nenhum estoque foi descontado da origem.'];
            }
        } else {
            $destTemVars = ! empty($prodDest['tem_variacoes'])
                && $dbDest->table_exists('produtos_variacoes')
                && ((int) $dbDest->where('produtos_id', $prodDestId)->count_all_results('produtos_variacoes') > 0);

            if ($destTemVars) {
                $varsDestRows = $dbDest->where('produtos_id', $prodDestId)->get('produtos_variacoes')->result_array();
                $varPadrao = null;
                foreach ($varsDestRows as $vdRow) {
                    if ($this->normalizarTextoComparacao((string) ($vdRow['nome'] ?? '')) === 'padrão'
                        || $this->normalizarTextoComparacao((string) ($vdRow['nome'] ?? '')) === 'padrao') {
                        $varPadrao = $vdRow;
                        break;
                    }
                }
                if (! $varPadrao) {
                    $pvColsDest = array_flip($dbDest->list_fields('produtos_variacoes'));
                    $novaVarP = [
                        'produtos_id' => $prodDestId,
                        'nome' => 'Padrão',
                        'precoCompra' => $prodOrig['precoCompra'] ?? null,
                        'precoVenda' => isset($prodOrig['precoVenda']) && $prodOrig['precoVenda'] !== null ? $prodOrig['precoVenda'] : 0,
                        'ordem' => 0,
                        'created_at' => $now,
                        'controla_estoque' => 1,
                        'estoque' => 0,
                        'estoqueMinimo' => 0,
                    ];
                    $payloadVarP = [];
                    foreach ($novaVarP as $vk => $vv) {
                        if (isset($pvColsDest[$vk])) {
                            $payloadVarP[$vk] = $vv;
                        }
                    }
                    $okInsVarP = $dbDest->insert('produtos_variacoes', $payloadVarP);
                    $varDestId = (int) $dbDest->insert_id();
                    if ($okInsVarP === false || $varDestId <= 0) {
                        $errDest = $dbDest->error();
                        $dbDest->trans_rollback();
                        return ['ok' => false, 'message' => 'O produto no destino usa variações e houve falha ao criar a variação Padrão: ' . ($errDest['message'] ?? 'erro SQL') . '.'];
                    }
                    $estDestAnt = 0;
                    $varDestNome = 'Padrão';
                } else {
                    $varDestId = (int) $varPadrao['id'];
                    $estDestAnt = (int) $varPadrao['estoque'];
                    $varDestNome = (string) $varPadrao['nome'];
                }
                $estDestNovo = $estDestAnt + $quantidade;
                $okUpdVarP = $dbDest->where('id', $varDestId)->update('produtos_variacoes', ['estoque' => $estDestNovo, 'controla_estoque' => 1]);
                $sumDestRow = $dbDest->query('SELECT COALESCE(SUM(estoque),0) AS s FROM `produtos_variacoes` WHERE `produtos_id` = ?', [$prodDestId]);
                $sumDest = ($sumDestRow !== false && $sumDestRow->row()) ? (int) $sumDestRow->row()->s : $estDestNovo;
                $okUpdPaiP = $dbDest->where('idProdutos', $prodDestId)->update('produtos', ['estoque' => $sumDest]);
                if ($okUpdVarP === false || $okUpdPaiP === false) {
                    $errDest = $dbDest->error();
                    $dbDest->trans_rollback();
                    return ['ok' => false, 'message' => 'Falha ao atualizar estoque da variação Padrão no destino: ' . ($errDest['message'] ?? 'erro SQL') . '.'];
                }
            } else {
                $estDestAnt = (int) ($prodDest['estoque'] ?? 0);
                $estDestNovo = $estDestAnt + $quantidade;
                $okUpdDest = $dbDest->where('idProdutos', $prodDestId)->update('produtos', ['estoque' => $estDestNovo]);
                if ($okUpdDest === false) {
                    $errDest = $dbDest->error();
                    $dbDest->trans_rollback();
                    return ['ok' => false, 'message' => 'Falha ao creditar estoque no destino: ' . ($errDest['message'] ?? 'erro SQL') . '.'];
                }

                // Verificação pós-escrita no destino
                $chkProdDest = $dbDest->where('idProdutos', $prodDestId)->limit(1)->get('produtos')->row_array();
                if (! $chkProdDest || (int) $chkProdDest['estoque'] !== $estDestNovo) {
                    $dbDest->trans_rollback();
                    return ['ok' => false, 'message' => 'Não foi possível confirmar o saldo creditado na unidade de destino. Nenhum estoque foi descontado da origem.'];
                }
            }
        }

        if ($dbDest->trans_status() === false) {
            $errDest = $dbDest->error();
            $dbDest->trans_rollback();
            return ['ok' => false, 'message' => 'Erro na transação da unidade de destino: ' . ($errDest['message'] ?? 'erro SQL') . '.'];
        }

        // Fase 2: Debita na ORIGEM somente após destino validado e ainda aberto na transação
        $dbOrig->trans_begin();
        $origTxOpen = true;

        if ($varOrig) {
            $estOrigNovo = $estoqueOrigAtual - $quantidade;
            $okUpdVarOrig = $dbOrig->where('id', (int) $varOrig['id'])->update('produtos_variacoes', ['estoque' => $estOrigNovo]);
            $sumOrigRow = $dbOrig->query('SELECT COALESCE(SUM(estoque),0) AS s FROM `produtos_variacoes` WHERE `produtos_id` = ?', [$produtoOrigemId]);
            $sumOrig = ($sumOrigRow !== false && $sumOrigRow->row()) ? (int) $sumOrigRow->row()->s : $estOrigNovo;
            $okUpdPaiOrig = $dbOrig->where('idProdutos', $produtoOrigemId)->update('produtos', ['estoque' => $sumOrig]);
            if ($okUpdVarOrig === false || $okUpdPaiOrig === false) {
                $errOrig = $dbOrig->error();
                $dbOrig->trans_rollback();
                $dbDest->trans_rollback();
                return ['ok' => false, 'message' => 'Falha ao descontar estoque da variação na origem: ' . ($errOrig['message'] ?? 'erro SQL') . '.'];
            }
        } else {
            $estOrigNovo = $estoqueOrigAtual - $quantidade;
            $okUpdOrig = $dbOrig->where('idProdutos', $produtoOrigemId)->update('produtos', ['estoque' => $estOrigNovo]);
            if ($okUpdOrig === false) {
                $errOrig = $dbOrig->error();
                $dbOrig->trans_rollback();
                $dbDest->trans_rollback();
                return ['ok' => false, 'message' => 'Falha ao descontar estoque na origem: ' . ($errOrig['message'] ?? 'erro SQL') . '.'];
            }
        }

        if ($dbOrig->trans_status() === false) {
            $errOrig = $dbOrig->error();
            $dbOrig->trans_rollback();
            $dbDest->trans_rollback();
            return ['ok' => false, 'message' => 'Erro na transação da unidade de origem: ' . ($errOrig['message'] ?? 'erro SQL') . '.'];
        }

        // Commit das duas fases
        $dbDest->trans_commit();
        $destTxOpen = false;
        $dbOrig->trans_commit();
        $origTxOpen = false;
        unset($destTxOpen, $origTxOpen);

        // Registra movimentações seguras em ambos os bancos (pós-commit para não invalidar transação principal)
        $this->inserirMovimentacaoSegura($dbOrig, [
            'produtos_id' => $produtoOrigemId,
            'origem' => 'transferencia',
            'origem_id' => $destinoId,
            'referencia' => 'TRANSF-' . $lojaDest['sigla'],
            'tipo' => 'saida',
            'quantidade' => $quantidade,
            'estoque_anterior' => $estoqueOrigAtual,
            'estoque_novo' => $estOrigNovo,
            'motivo' => 'Transferência enviada para ' . $lojaDest['nome'] . ($obsLimpa !== '' ? ' · ' . $obsLimpa : ''),
            'usuario' => $usuarioEmail,
            'created_at' => $now,
            'variacao_id' => $varOrig ? (int) $varOrig['id'] : null,
            'variacao_nome' => $varOrig ? $varChave : null,
        ]);

        $this->inserirMovimentacaoSegura($dbDest, [
            'produtos_id' => $prodDestId,
            'origem' => 'transferencia',
            'origem_id' => $origemId,
            'referencia' => 'TRANSF-' . $lojaOrig['sigla'],
            'tipo' => 'entrada',
            'quantidade' => $quantidade,
            'estoque_anterior' => $estDestAnt,
            'estoque_novo' => $estDestNovo,
            'motivo' => 'Transferência recebida de ' . $lojaOrig['nome'] . ($obsLimpa !== '' ? ' · ' . $obsLimpa : ''),
            'usuario' => $usuarioEmail,
            'created_at' => $now,
            'variacao_id' => $varDestId > 0 ? $varDestId : null,
            'variacao_nome' => $varDestNome !== '' ? $varDestNome : null,
        ]);

        $this->getMatrizDb()->insert('multilojas_transferencias', [
            'loja_origem_id' => $origemId,
            'loja_destino_id' => $destinoId,
            'produto_origem_id' => $produtoOrigemId,
            'produto_destino_id' => $prodDestId,
            'variacao_chave' => $varDestNome,
            'descricao_produto' => substr((string) $prodOrig['descricao'], 0, 200),
            'quantidade' => $quantidade,
            'usuario_email' => $usuarioEmail,
            'observacao' => substr($obsLimpa, 0, 250),
            'created_at' => $now,
        ]);

        $detalheDest = 'ID #' . $prodDestId;
        if ($varDestNome !== '') {
            $detalheDest .= ' · ' . $varDestNome;
        }
        if ($produtoCriado) {
            $detalheDest .= ' · criado na filial';
        } elseif ($produtoReativado) {
            $detalheDest .= ' · reativado na filial';
        }

        return [
            'ok' => true,
            'message' => 'Transferência concluída! ' . $lojaOrig['nome'] . ': ' . $estOrigNovo . ' · ' . $lojaDest['nome'] . ' (' . $detalheDest . '): ' . $estDestNovo . '.',
            'saldo_origem' => $estOrigNovo,
            'saldo_destino' => $estDestNovo,
            'produto_destino_id' => $prodDestId,
            'produto_destino_criado' => $produtoCriado,
            'produto_destino_reativado' => $produtoReativado,
        ];
    }

    public function preverDestinoTransferencia(
        int $origemId,
        int $destinoId,
        int $produtoOrigemId,
        int $variacaoOrigemId = 0
    ): array {
        $this->ensureSchema();
        if ($origemId <= 0 || $destinoId <= 0 || $origemId === $destinoId) {
            return ['ok' => false, 'status' => 'erro', 'message' => 'Selecione duas unidades diferentes.'];
        }
        if ($produtoOrigemId <= 0) {
            return ['ok' => false, 'status' => 'erro', 'message' => 'Selecione um produto na origem.'];
        }

        $lojaOrig = $this->getLojaById($origemId);
        $lojaDest = $this->getLojaById($destinoId);
        if (! $lojaOrig || ! $lojaDest) {
            return ['ok' => false, 'status' => 'erro', 'message' => 'Unidade de origem ou destino não encontrada.'];
        }

        $dbOrig = $this->conectarBancoLoja($lojaOrig);
        $dbDest = $this->conectarBancoLoja($lojaDest);
        if (! $dbOrig || ! $dbDest) {
            return ['ok' => false, 'status' => 'erro', 'message' => 'Não foi possível conectar ao banco de uma das unidades.'];
        }

        $sigOrig = $this->assinaturaConexaoDb($dbOrig);
        $sigDest = $this->assinaturaConexaoDb($dbDest);
        if ($sigOrig !== '' && $sigOrig === $sigDest) {
            return ['ok' => false, 'status' => 'erro', 'message' => 'Origem e destino estão apontando para o mesmo banco SQL.'];
        }

        if (! $dbDest->table_exists('produtos')) {
            return ['ok' => false, 'status' => 'erro', 'message' => 'Tabela "produtos" não encontrada em ' . $lojaDest['nome'] . '.'];
        }

        $prodOrig = $dbOrig->where('idProdutos', $produtoOrigemId)->limit(1)->get('produtos')->row_array();
        if (! $prodOrig) {
            return ['ok' => false, 'status' => 'erro', 'message' => 'Produto não encontrado na origem.'];
        }

        $varOrig = null;
        if ($variacaoOrigemId > 0 && $dbOrig->table_exists('produtos_variacoes')) {
            $varOrig = $dbOrig->where('id', $variacaoOrigemId)
                ->where('produtos_id', $produtoOrigemId)
                ->limit(1)
                ->get('produtos_variacoes')
                ->row_array();
        }

        $prodDest = $this->localizarProdutoDestino($dbDest, $prodOrig, $dbOrig);
        if (! $prodDest) {
            return [
                'ok' => true,
                'status' => 'criar',
                'produto_destino_id' => 0,
                'saldo_destino_atual' => 0,
                'variacao_destino_existe' => false,
                'saldo_variacao_destino_atual' => 0,
                'message' => 'Não existe em ' . $lojaDest['nome'] . ' — será criado automaticamente' . ($varOrig ? ' com a variação "' . trim((string) $varOrig['nome']) . '"' : '') . '.',
            ];
        }

        $prodDestId = (int) $prodDest['idProdutos'];
        $saldoDestPai = (int) ($prodDest['estoque'] ?? 0);
        $inativo = array_key_exists('ativo', $prodDest) && (int) $prodDest['ativo'] === 0;
        $semControle = array_key_exists('controla_estoque', $prodDest) && (int) $prodDest['controla_estoque'] === 0;
        $varDestExiste = false;
        $saldoVarDest = 0;

        if ($varOrig && $dbDest->table_exists('produtos_variacoes')) {
            $varChaveNorm = $this->normalizarTextoComparacao((string) $varOrig['nome']);
            $varsDest = $dbDest->where('produtos_id', $prodDestId)->get('produtos_variacoes')->result_array();
            foreach ($varsDest as $vd) {
                if ($this->normalizarTextoComparacao((string) ($vd['nome'] ?? '')) === $varChaveNorm) {
                    $varDestExiste = true;
                    $saldoVarDest = (int) ($vd['estoque'] ?? 0);
                    break;
                }
            }
        }

        if ($inativo || $semControle) {
            $motivo = $inativo ? 'inativo' : 'sem controle de estoque';
            $msg = 'Encontrado em ' . $lojaDest['nome'] . ' (ID #' . $prodDestId . ', ' . $motivo . ') — será reativado automaticamente. Saldo atual: ' . ($varOrig ? ($varDestExiste ? $saldoVarDest : 0) : $saldoDestPai) . '.';
            return [
                'ok' => true,
                'status' => 'reativar',
                'produto_destino_id' => $prodDestId,
                'saldo_destino_atual' => $varOrig ? ($varDestExiste ? $saldoVarDest : 0) : $saldoDestPai,
                'variacao_destino_existe' => $varDestExiste,
                'saldo_variacao_destino_atual' => $saldoVarDest,
                'message' => $msg,
            ];
        }

        if ($varOrig) {
            $varNome = trim((string) $varOrig['nome']);
            $msg = $varDestExiste
                ? 'Encontrado em ' . $lojaDest['nome'] . ' (ID #' . $prodDestId . ' · ' . $varNome . '). Saldo atual da variação: ' . $saldoVarDest . '.'
                : 'Produto ID #' . $prodDestId . ' encontrado em ' . $lojaDest['nome'] . ' — variação "' . $varNome . '" será criada com saldo inicial 0.';
            return [
                'ok' => true,
                'status' => 'existente',
                'produto_destino_id' => $prodDestId,
                'saldo_destino_atual' => $varDestExiste ? $saldoVarDest : 0,
                'variacao_destino_existe' => $varDestExiste,
                'saldo_variacao_destino_atual' => $saldoVarDest,
                'message' => $msg,
            ];
        }

        return [
            'ok' => true,
            'status' => 'existente',
            'produto_destino_id' => $prodDestId,
            'saldo_destino_atual' => $saldoDestPai,
            'variacao_destino_existe' => false,
            'saldo_variacao_destino_atual' => 0,
            'message' => 'Encontrado em ' . $lojaDest['nome'] . ' (ID #' . $prodDestId . '). Saldo atual: ' . $saldoDestPai . '.',
        ];
    }

    public function estornarTransferenciaEstoque(int $transferenciaId, string $usuarioEmail): array
    {
        $this->ensureSchema();
        if ($transferenciaId <= 0) {
            return ['ok' => false, 'message' => 'Transferência inválida.'];
        }

        $matrizDb = $this->getMatrizDb();
        $tr = $matrizDb->where('id', $transferenciaId)->limit(1)->get('multilojas_transferencias')->row_array();
        if (! $tr) {
            return ['ok' => false, 'message' => 'Registro de transferência não encontrado.'];
        }
        if (! empty($tr['estornada'])) {
            return ['ok' => false, 'message' => 'Esta transferência já foi estornada anteriormente.'];
        }

        $origemId = (int) ($tr['loja_origem_id'] ?? 0);
        $destinoId = (int) ($tr['loja_destino_id'] ?? 0);
        $prodOrigId = (int) ($tr['produto_origem_id'] ?? 0);
        $prodDestId = (int) ($tr['produto_destino_id'] ?? 0);
        $quantidade = (int) ($tr['quantidade'] ?? 0);
        $varChave = trim((string) ($tr['variacao_chave'] ?? ''));

        if ($prodDestId <= 0) {
            return ['ok' => false, 'message' => 'Este registro legado não possui ID confirmado no destino e não pode ser estornado automaticamente.'];
        }
        if ($origemId <= 0 || $destinoId <= 0 || $origemId === $destinoId || $prodOrigId <= 0 || $quantidade <= 0) {
            return ['ok' => false, 'message' => 'Dados da transferência incompletos para estorno automático.'];
        }

        $lojaOrig = $this->getLojaById($origemId);
        $lojaDest = $this->getLojaById($destinoId);
        if (! $lojaOrig || ! $lojaDest) {
            return ['ok' => false, 'message' => 'Unidade de origem ou destino não encontrada.'];
        }

        $dbOrig = $this->conectarBancoLoja($lojaOrig);
        $dbDest = $this->conectarBancoLoja($lojaDest);
        if (! $dbOrig || ! $dbDest) {
            return ['ok' => false, 'message' => 'Falha ao conectar no banco de uma das unidades.'];
        }
        $sigOrig = $this->assinaturaConexaoDb($dbOrig);
        $sigDest = $this->assinaturaConexaoDb($dbDest);
        if ($sigOrig !== '' && $sigOrig === $sigDest) {
            return ['ok' => false, 'message' => 'Origem e destino apontam para o mesmo banco SQL.'];
        }

        $prodDest = $dbDest->where('idProdutos', $prodDestId)->limit(1)->get('produtos')->row_array();
        if (! $prodDest) {
            return ['ok' => false, 'message' => 'Produto #' . $prodDestId . ' não existe mais em ' . $lojaDest['nome'] . '.'];
        }
        $prodOrig = $dbOrig->where('idProdutos', $prodOrigId)->limit(1)->get('produtos')->row_array();
        if (! $prodOrig) {
            return ['ok' => false, 'message' => 'Produto #' . $prodOrigId . ' não existe mais em ' . $lojaOrig['nome'] . '.'];
        }

        $temVar = ($varChave !== '');
        $varChaveNorm = $temVar ? $this->normalizarTextoComparacao($varChave) : '';
        $varDest = null;
        $varOrig = null;
        $estDestAnt = 0;
        $estDestNovo = 0;
        $estOrigAnt = 0;
        $estOrigNovo = 0;
        $varDestId = 0;
        $varOrigId = 0;
        $now = date('Y-m-d H:i:s');

        if ($temVar) {
            if (! $dbDest->table_exists('produtos_variacoes')) {
                return ['ok' => false, 'message' => 'Tabela de variações ausente em ' . $lojaDest['nome'] . '.'];
            }
            foreach ($dbDest->where('produtos_id', $prodDestId)->get('produtos_variacoes')->result_array() as $vdRow) {
                if ($this->normalizarTextoComparacao((string) ($vdRow['nome'] ?? '')) === $varChaveNorm) {
                    $varDest = $vdRow;
                    break;
                }
            }
            if (! $varDest) {
                return ['ok' => false, 'message' => 'Variação "' . $varChave . '" não encontrada em ' . $lojaDest['nome'] . '.'];
            }
            $estDestAnt = (int) $varDest['estoque'];
            if ($estDestAnt < $quantidade) {
                return ['ok' => false, 'message' => 'Saldo insuficiente em ' . $lojaDest['nome'] . ' para estornar "' . $varChave . '" (disponível: ' . $estDestAnt . ', necessário: ' . $quantidade . ').'];
            }
            $varDestId = (int) $varDest['id'];

            $checkOrigSchema = $this->garantirEstruturaProdutosTransferencia($dbOrig, true);
            if (empty($checkOrigSchema['ok'])) {
                return ['ok' => false, 'message' => (string) $checkOrigSchema['message']];
            }
            foreach ($dbOrig->where('produtos_id', $prodOrigId)->get('produtos_variacoes')->result_array() as $voRow) {
                if ($this->normalizarTextoComparacao((string) ($voRow['nome'] ?? '')) === $varChaveNorm) {
                    $varOrig = $voRow;
                    break;
                }
            }
        } else {
            $estDestAnt = (int) ($prodDest['estoque'] ?? 0);
            if ($estDestAnt < $quantidade) {
                return ['ok' => false, 'message' => 'Saldo insuficiente em ' . $lojaDest['nome'] . ' para estornar (disponível: ' . $estDestAnt . ', necessário: ' . $quantidade . ').'];
            }
        }

        // Fase 1: Debita do DESTINO
        $dbDest->trans_begin();
        if ($temVar) {
            $estDestNovo = $estDestAnt - $quantidade;
            $okD1 = $dbDest->where('id', $varDestId)->update('produtos_variacoes', ['estoque' => $estDestNovo]);
            $sumDRow = $dbDest->query('SELECT COALESCE(SUM(estoque),0) AS s FROM `produtos_variacoes` WHERE `produtos_id` = ?', [$prodDestId]);
            $sumD = ($sumDRow !== false && $sumDRow->row()) ? (int) $sumDRow->row()->s : $estDestNovo;
            $okD2 = $dbDest->where('idProdutos', $prodDestId)->update('produtos', ['estoque' => $sumD]);
            if ($okD1 === false || $okD2 === false) {
                $errD = $dbDest->error();
                $dbDest->trans_rollback();
                return ['ok' => false, 'message' => 'Falha ao debitar a variação no destino: ' . ($errD['message'] ?? 'erro SQL') . '.'];
            }
            $chkD = $dbDest->where('id', $varDestId)->limit(1)->get('produtos_variacoes')->row_array();
            if (! $chkD || (int) $chkD['estoque'] !== $estDestNovo) {
                $dbDest->trans_rollback();
                return ['ok' => false, 'message' => 'Não foi possível confirmar o débito no destino.'];
            }
        } else {
            $estDestNovo = $estDestAnt - $quantidade;
            $okD = $dbDest->where('idProdutos', $prodDestId)->update('produtos', ['estoque' => $estDestNovo]);
            if ($okD === false) {
                $errD = $dbDest->error();
                $dbDest->trans_rollback();
                return ['ok' => false, 'message' => 'Falha ao debitar no destino: ' . ($errD['message'] ?? 'erro SQL') . '.'];
            }
            $chkD = $dbDest->where('idProdutos', $prodDestId)->limit(1)->get('produtos')->row_array();
            if (! $chkD || (int) $chkD['estoque'] !== $estDestNovo) {
                $dbDest->trans_rollback();
                return ['ok' => false, 'message' => 'Não foi possível confirmar o débito no destino.'];
            }
        }
        if ($dbDest->trans_status() === false) {
            $dbDest->trans_rollback();
            return ['ok' => false, 'message' => 'Erro na transação de débito do destino.'];
        }

        // Fase 2: Credita de volta na ORIGEM
        $dbOrig->trans_begin();
        if ($temVar) {
            if (! $varOrig) {
                $pvColsOrig = array_flip($dbOrig->list_fields('produtos_variacoes'));
                $novaVo = [
                    'produtos_id' => $prodOrigId,
                    'nome' => $varChave,
                    'precoCompra' => $varDest['precoCompra'] ?? null,
                    'precoVenda' => isset($varDest['precoVenda']) && $varDest['precoVenda'] !== null ? $varDest['precoVenda'] : 0,
                    'ordem' => (int) ($varDest['ordem'] ?? 0),
                    'created_at' => $now,
                    'controla_estoque' => 1,
                    'estoque' => 0,
                    'estoqueMinimo' => (int) ($varDest['estoqueMinimo'] ?? 0),
                ];
                $payloadVo = [];
                foreach ($novaVo as $vk => $vv) {
                    if (isset($pvColsOrig[$vk])) {
                        $payloadVo[$vk] = $vv;
                    }
                }
                $okInsVo = $dbOrig->insert('produtos_variacoes', $payloadVo);
                $varOrigId = (int) $dbOrig->insert_id();
                if ($okInsVo === false || $varOrigId <= 0) {
                    $dbOrig->trans_rollback();
                    $dbDest->trans_rollback();
                    return ['ok' => false, 'message' => 'Falha ao recriar a variação na origem durante o estorno.'];
                }
                $estOrigAnt = 0;
            } else {
                $varOrigId = (int) $varOrig['id'];
                $estOrigAnt = (int) $varOrig['estoque'];
            }
            $estOrigNovo = $estOrigAnt + $quantidade;
            $okO1 = $dbOrig->where('id', $varOrigId)->update('produtos_variacoes', ['estoque' => $estOrigNovo, 'controla_estoque' => 1]);
            $sumORow = $dbOrig->query('SELECT COALESCE(SUM(estoque),0) AS s FROM `produtos_variacoes` WHERE `produtos_id` = ?', [$prodOrigId]);
            $sumO = ($sumORow !== false && $sumORow->row()) ? (int) $sumORow->row()->s : $estOrigNovo;
            $updOrigPai = ['estoque' => $sumO, 'tem_variacoes' => 1];
            if (array_key_exists('ativo', $prodOrig) && (int) $prodOrig['ativo'] === 0) {
                $updOrigPai['ativo'] = 1;
            }
            $okO2 = $dbOrig->where('idProdutos', $prodOrigId)->update('produtos', $updOrigPai);
            if ($okO1 === false || $okO2 === false) {
                $dbOrig->trans_rollback();
                $dbDest->trans_rollback();
                return ['ok' => false, 'message' => 'Falha ao devolver estoque da variação na origem.'];
            }
        } else {
            $estOrigAnt = (int) ($prodOrig['estoque'] ?? 0);
            $estOrigNovo = $estOrigAnt + $quantidade;
            $updOrig = ['estoque' => $estOrigNovo];
            if (array_key_exists('ativo', $prodOrig) && (int) $prodOrig['ativo'] === 0) {
                $updOrig['ativo'] = 1;
            }
            $okO = $dbOrig->where('idProdutos', $prodOrigId)->update('produtos', $updOrig);
            if ($okO === false) {
                $dbOrig->trans_rollback();
                $dbDest->trans_rollback();
                return ['ok' => false, 'message' => 'Falha ao devolver estoque na origem.'];
            }
        }

        if ($dbOrig->trans_status() === false) {
            $dbOrig->trans_rollback();
            $dbDest->trans_rollback();
            return ['ok' => false, 'message' => 'Erro na transação de devolução na origem.'];
        }

        $dbDest->trans_commit();
        $dbOrig->trans_commit();

        $matrizDb->where('id', $transferenciaId)->update('multilojas_transferencias', [
            'estornada' => 1,
            'estornada_em' => $now,
            'estornada_por' => $usuarioEmail,
        ]);

        $this->inserirMovimentacaoSegura($dbDest, [
            'produtos_id' => $prodDestId,
            'origem' => 'estorno_transf',
            'origem_id' => $transferenciaId,
            'referencia' => 'ESTORNO-TR#' . $transferenciaId,
            'tipo' => 'saida',
            'quantidade' => $quantidade,
            'estoque_anterior' => $estDestAnt,
            'estoque_novo' => $estDestNovo,
            'motivo' => 'Estorno da transferência #' . $transferenciaId . ' devolvido para ' . $lojaOrig['nome'],
            'usuario' => $usuarioEmail,
            'created_at' => $now,
            'variacao_id' => $varDestId > 0 ? $varDestId : null,
            'variacao_nome' => $temVar ? $varChave : null,
        ]);

        $this->inserirMovimentacaoSegura($dbOrig, [
            'produtos_id' => $prodOrigId,
            'origem' => 'estorno_transf',
            'origem_id' => $transferenciaId,
            'referencia' => 'ESTORNO-TR#' . $transferenciaId,
            'tipo' => 'entrada',
            'quantidade' => $quantidade,
            'estoque_anterior' => $estOrigAnt,
            'estoque_novo' => $estOrigNovo,
            'motivo' => 'Estorno da transferência #' . $transferenciaId . ' recebido de ' . $lojaDest['nome'],
            'usuario' => $usuarioEmail,
            'created_at' => $now,
            'variacao_id' => $varOrigId > 0 ? $varOrigId : null,
            'variacao_nome' => $temVar ? $varChave : null,
        ]);

        return [
            'ok' => true,
            'message' => 'Transferência #' . $transferenciaId . ' estornada! ' . $lojaOrig['nome'] . ': ' . $estOrigNovo . ' · ' . $lojaDest['nome'] . ': ' . $estDestNovo . '.',
            'saldo_origem' => $estOrigNovo,
            'saldo_destino' => $estDestNovo,
        ];
    }

    public function gerarSqlBackupLoja(int $lojaId): array
    {
        $loja = $this->getLojaById($lojaId);
        if (! $loja) {
            return ['ok' => false, 'message' => 'Unidade não encontrada.'];
        }
        $conn = $this->conectarBancoLoja($loja);
        if (! $conn) {
            return ['ok' => false, 'message' => 'Não foi possível conectar ao banco desta unidade.'];
        }

        $this->CI->load->dbutil();
        $dbUtil = $this->CI->load->dbutil($conn, true);
        $prefs = [
            'ignore' => ['ci_sessions', 'login_attempts', 'resets_de_senha', 'multilojas_tokens_troca'],
            'format' => 'zip',
            'filename' => 'backup-' . $loja['slug'] . '-' . date('Y-m-d-H\hi') . '.sql',
        ];
        $backup = $dbUtil->backup($prefs);

        $filename = 'backup-' . $loja['slug'] . '-' . date('Y-m-d-H\hi') . '.zip';

        return [
            'ok' => true,
            'filename' => $filename,
            'slug' => (string) $loja['slug'],
            'nome' => (string) ($loja['nome'] ?? $loja['slug']),
            'content' => $backup,
        ];
    }

    /**
     * Sincroniza preços (e opcionalmente produtos faltantes com estoque zerado) da Matriz para uma filial.
     */
    public function sincronizarPrecosMatrizParaLoja(int $lojaDestinoId, array $opts = []): array
    {
        $this->ensureSchema();
        if ($lojaDestinoId <= 1) {
            return ['ok' => false, 'message' => 'Selecione uma filial diferente da Matriz.'];
        }
        $lojaDest = $this->getLojaById($lojaDestinoId);
        if (! $lojaDest || ! empty($lojaDest['is_matriz'])) {
            return ['ok' => false, 'message' => 'Filial de destino inválida.'];
        }

        $syncVenda = ! array_key_exists('sync_venda', $opts) || ! empty($opts['sync_venda']);
        $syncCompra = ! empty($opts['sync_compra']);
        $syncVars = ! array_key_exists('sync_variacoes', $opts) || ! empty($opts['sync_variacoes']);
        $criarFaltantes = ! empty($opts['criar_faltantes']);

        if (! $syncVenda && ! $syncCompra && ! $criarFaltantes) {
            return ['ok' => false, 'message' => 'Marque ao menos uma opção de sincronização.'];
        }

        $dbMat = $this->getMatrizDb();
        $dbDest = $this->conectarBancoLoja($lojaDest);
        if (! $dbDest || ! $dbDest->table_exists('produtos')) {
            return ['ok' => false, 'message' => 'Não foi possível conectar ao banco da filial selecionada.'];
        }

        $colsDest = array_flip($dbDest->list_fields('produtos'));
        $prodsMat = $dbMat->get('produtos')->result_array();
        $temVarMat = $dbMat->table_exists('produtos_variacoes');
        $temVarDest = $dbDest->table_exists('produtos_variacoes');

        $atualizados = 0;
        $varsAtualizadas = 0;
        $criados = 0;

        foreach ($prodsMat as $pm) {
            $barcode = trim((string) ($pm['codDeBarra'] ?? ''));
            $destRow = null;
            if ($barcode !== '') {
                $destRow = $dbDest->where('codDeBarra', $barcode)->limit(1)->get('produtos')->row_array();
            }
            if (! $destRow) {
                $descNorm = strtolower(trim((string) ($pm['descricao'] ?? '')));
                if ($descNorm !== '') {
                    $destRow = $dbDest->where('LOWER(TRIM(descricao)) =', $descNorm)->limit(1)->get('produtos')->row_array();
                }
            }

            if ($destRow) {
                $upd = [];
                if ($syncVenda && isset($colsDest['precoVenda'])) {
                    $upd['precoVenda'] = $pm['precoVenda'];
                }
                if ($syncCompra && isset($colsDest['precoCompra'])) {
                    $upd['precoCompra'] = $pm['precoCompra'];
                }
                if (! empty($upd)) {
                    $dbDest->where('idProdutos', (int) $destRow['idProdutos'])->update('produtos', $upd);
                    $atualizados++;
                }
                $destProdId = (int) $destRow['idProdutos'];
            } elseif ($criarFaltantes) {
                $novo = [];
                foreach ($pm as $k => $v) {
                    if ($k === 'idProdutos') {
                        continue;
                    }
                    if (isset($colsDest[$k])) {
                        $novo[$k] = $v;
                    }
                }
                $novo['estoque'] = 0;
                $dbDest->insert('produtos', $novo);
                $destProdId = (int) $dbDest->insert_id();
                $criados++;
            } else {
                continue;
            }

            if ($syncVars && $temVarMat && $temVarDest && ! empty($pm['tem_variacoes'])) {
                $varsMat = $dbMat->where('produtos_id', (int) $pm['idProdutos'])->get('produtos_variacoes')->result_array();
                foreach ($varsMat as $vm) {
                    $vNome = strtolower(trim((string) ($vm['nome'] ?? '')));
                    if ($vNome === '') {
                        continue;
                    }
                    $vd = $dbDest->where('produtos_id', $destProdId)->where('LOWER(TRIM(nome)) =', $vNome)->limit(1)->get('produtos_variacoes')->row_array();
                    if ($vd) {
                        $updV = [];
                        if ($syncVenda) {
                            $updV['precoVenda'] = $vm['precoVenda'];
                        }
                        if ($syncCompra) {
                            $updV['precoCompra'] = $vm['precoCompra'];
                        }
                        if (! empty($updV)) {
                            $dbDest->where('id', (int) $vd['id'])->update('produtos_variacoes', $updV);
                            $varsAtualizadas++;
                        }
                    } elseif ($criarFaltantes) {
                        $dbDest->where('idProdutos', $destProdId)->update('produtos', ['tem_variacoes' => 1]);
                        $dbDest->insert('produtos_variacoes', [
                            'produtos_id' => $destProdId,
                            'nome' => (string) $vm['nome'],
                            'precoCompra' => $vm['precoCompra'],
                            'precoVenda' => $vm['precoVenda'],
                            'ordem' => (int) ($vm['ordem'] ?? 0),
                            'created_at' => date('Y-m-d H:i:s'),
                            'controla_estoque' => (int) ($vm['controla_estoque'] ?? 1),
                            'estoque' => 0,
                            'estoqueMinimo' => (int) ($vm['estoqueMinimo'] ?? 0),
                        ]);
                        $varsAtualizadas++;
                    }
                }
            }
        }

        return [
            'ok' => true,
            'atualizados' => $atualizados,
            'variacoes_atualizadas' => $varsAtualizadas,
            'criados' => $criados,
            'message' => 'Sincronização concluída em ' . $lojaDest['nome'] . ': ' . $atualizados . ' produto(s) atualizado(s), ' . $varsAtualizadas . ' variação(ões) e ' . $criados . ' novo(s) com estoque zerado.',
        ];
    }

    /**
     * Relatório consolidado financeiro e comercial de toda a rede por período.
     */
    public function obterRelatorioConsolidadoRede(string $dataInicio = '', string $dataFim = ''): array
    {
        $this->ensureSchema();
        $ini = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataInicio) ? $dataInicio : date('Y-m-01');
        $fim = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataFim) ? $dataFim : date('Y-m-t');
        if ($ini > $fim) {
            [$ini, $fim] = [$fim, $ini];
        }

        $lojas = $this->listarTodasLojas();
        $itens = [];
        $tot = [
            'vendas_qtd' => 0,
            'vendas_total' => 0.0,
            'os_qtd' => 0,
            'os_total' => 0.0,
            'faturamento_bruto' => 0.0,
            'receitas' => 0.0,
            'despesas' => 0.0,
            'saldo' => 0.0,
            'receitas_pendentes' => 0.0,
            'despesas_pendentes' => 0.0,
            'saldo_pendente' => 0.0,
        ];

        foreach ($lojas as $loja) {
            if (empty($loja['ativo'])) {
                continue;
            }
            $conn = $this->conectarBancoLoja($loja);
            $row = [
                'id' => (int) $loja['id'],
                'nome' => (string) $loja['nome'],
                'sigla' => (string) $loja['sigla'],
                'cor' => (string) $loja['cor'],
                'db_online' => (bool) $conn,
                'vendas_qtd' => 0,
                'vendas_total' => 0.0,
                'os_qtd' => 0,
                'os_total' => 0.0,
                'faturamento_bruto' => 0.0,
                'receitas' => 0.0,
                'despesas' => 0.0,
                'saldo' => 0.0,
                'receitas_pendentes' => 0.0,
                'despesas_pendentes' => 0.0,
                'saldo_pendente' => 0.0,
                'ticket_medio' => 0.0,
                'participacao_pct' => 0.0,
            ];

            if ($conn) {
                if ($conn->table_exists('vendas')) {
                    $vTotalExpr = $conn->field_exists('valor_desconto', 'vendas')
                        ? 'COALESCE(NULLIF(`valor_desconto`, 0), `valorTotal`)'
                        : '`valorTotal`';
                    $qv = $conn->query("SELECT COUNT(*) AS qtd, COALESCE(SUM({$vTotalExpr}), 0) AS total FROM `vendas` WHERE DATE(`dataVenda`) BETWEEN ? AND ? AND `status` <> 'Cancelado'", [$ini, $fim])->row();
                    $row['vendas_qtd'] = (int) ($qv->qtd ?? 0);
                    $row['vendas_total'] = round((float) ($qv->total ?? 0), 2);
                }
                if ($conn->table_exists('os')) {
                    $oTotalExpr = $conn->field_exists('valor_desconto', 'os')
                        ? 'COALESCE(NULLIF(`valor_desconto`, 0), `valorTotal`)'
                        : '`valorTotal`';
                    $qo = $conn->query("SELECT COUNT(*) AS qtd, COALESCE(SUM({$oTotalExpr}), 0) AS total FROM `os` WHERE DATE(`dataInicial`) BETWEEN ? AND ? AND `status` <> 'Cancelado'", [$ini, $fim])->row();
                    $row['os_qtd'] = (int) ($qo->qtd ?? 0);
                    $row['os_total'] = round((float) ($qo->total ?? 0), 2);
                }
                if ($conn->table_exists('lancamentos')) {
                    $hasValDesc = $conn->field_exists('valor_desconto', 'lancamentos');
                    $hasDesc = $conn->field_exists('desconto', 'lancamentos');
                    $hasTipoDesc = $conn->field_exists('tipo_desconto', 'lancamentos');
                    $descExpr = ($hasDesc && $hasTipoDesc)
                        ? "GREATEST(0, `valor` - IF(`tipo_desconto` = 'porcento', (COALESCE(`desconto`, 0) * `valor`) / 100, COALESCE(`desconto`, 0)))"
                        : ($hasDesc ? 'GREATEST(0, `valor` - COALESCE(`desconto`, 0))' : '`valor`');
                    $liqExpr = $hasValDesc
                        ? "CASE WHEN COALESCE(`valor_desconto`, 0) > 0 THEN `valor_desconto` WHEN " . ($hasDesc ? 'COALESCE(`desconto`, 0) > 0' : '1 = 0') . " THEN {$descExpr} ELSE `valor` END"
                        : $descExpr;
                    $dtExpr = "CASE WHEN `data_pagamento` IS NOT NULL AND CAST(`data_pagamento` AS CHAR) <> '0000-00-00' AND CAST(`data_pagamento` AS CHAR) <> '' THEN DATE(`data_pagamento`) ELSE DATE(`data_vencimento`) END";
                    $qr = $conn->query("SELECT COALESCE(SUM({$liqExpr}), 0) AS total FROM `lancamentos` WHERE `baixado` = 1 AND `tipo` = 'receita' AND {$dtExpr} BETWEEN ? AND ?", [$ini, $fim])->row();
                    $qd = $conn->query("SELECT COALESCE(SUM({$liqExpr}), 0) AS total FROM `lancamentos` WHERE `baixado` = 1 AND `tipo` = 'despesa' AND {$dtExpr} BETWEEN ? AND ?", [$ini, $fim])->row();
                    $qrp = $conn->query("SELECT COALESCE(SUM({$liqExpr}), 0) AS total FROM `lancamentos` WHERE `baixado` = 0 AND `tipo` = 'receita' AND DATE(`data_vencimento`) BETWEEN ? AND ?", [$ini, $fim])->row();
                    $qdp = $conn->query("SELECT COALESCE(SUM({$liqExpr}), 0) AS total FROM `lancamentos` WHERE `baixado` = 0 AND `tipo` = 'despesa' AND DATE(`data_vencimento`) BETWEEN ? AND ?", [$ini, $fim])->row();
                    $row['receitas'] = round((float) ($qr->total ?? 0), 2);
                    $row['despesas'] = round((float) ($qd->total ?? 0), 2);
                    $row['saldo'] = round($row['receitas'] - $row['despesas'], 2);
                    $row['receitas_pendentes'] = round((float) ($qrp->total ?? 0), 2);
                    $row['despesas_pendentes'] = round((float) ($qdp->total ?? 0), 2);
                    $row['saldo_pendente'] = round($row['receitas_pendentes'] - $row['despesas_pendentes'], 2);
                }
                $row['faturamento_bruto'] = round($row['vendas_total'] + $row['os_total'], 2);
                $docs = $row['vendas_qtd'] + $row['os_qtd'];
                $row['ticket_medio'] = $docs > 0 ? round($row['faturamento_bruto'] / $docs, 2) : 0.0;
            }

            foreach (['vendas_qtd', 'vendas_total', 'os_qtd', 'os_total', 'faturamento_bruto', 'receitas', 'despesas', 'saldo', 'receitas_pendentes', 'despesas_pendentes', 'saldo_pendente'] as $k) {
                $tot[$k] += $row[$k];
            }
            $itens[] = $row;
        }

        $tot['vendas_total'] = round($tot['vendas_total'], 2);
        $tot['os_total'] = round($tot['os_total'], 2);
        $tot['faturamento_bruto'] = round($tot['faturamento_bruto'], 2);
        $tot['receitas'] = round($tot['receitas'], 2);
        $tot['despesas'] = round($tot['despesas'], 2);
        $tot['saldo'] = round($tot['saldo'], 2);
        $tot['receitas_pendentes'] = round($tot['receitas_pendentes'], 2);
        $tot['despesas_pendentes'] = round($tot['despesas_pendentes'], 2);
        $tot['saldo_pendente'] = round($tot['saldo_pendente'], 2);

        foreach ($itens as &$it) {
            $it['participacao_pct'] = $tot['faturamento_bruto'] > 0
                ? round(($it['faturamento_bruto'] / $tot['faturamento_bruto']) * 100, 1)
                : 0.0;
        }
        unset($it);

        return [
            'inicio' => $ini,
            'fim' => $fim,
            'totais' => $tot,
            'lojas' => $itens,
        ];
    }

    /**
     * Consulta SOMENTE LEITURA do estoque em todas as unidades ativas (sem expor custo ou financeiro).
     */
    public function consultarEstoqueRede(string $termo = '', int $produtoIdAtual = 0): array
    {
        $this->ensureSchema();
        $busca = trim($termo);
        $barcodeRef = '';

        if ($produtoIdAtual > 0 && $this->CI->db->table_exists('produtos')) {
            $ref = $this->CI->db->select('codDeBarra, descricao')->where('idProdutos', $produtoIdAtual)->limit(1)->get('produtos')->row();
            if ($ref) {
                $barcodeRef = trim((string) ($ref->codDeBarra ?? ''));
                if ($busca === '') {
                    $busca = trim((string) ($ref->descricao ?? ''));
                }
            }
        }

        $len = function_exists('mb_strlen') ? mb_strlen($busca, 'UTF-8') : strlen($busca);
        if ($barcodeRef === '' && $len < 2) {
            return ['ok' => false, 'message' => 'Digite ao menos 2 caracteres para consultar o estoque na rede.'];
        }

        $lojas = $this->listarTodasLojas();
        $atualId = multilojas_loja_atual_id();
        $resultados = [];

        foreach ($lojas as $loja) {
            if (empty($loja['ativo'])) {
                continue;
            }
            $conn = $this->conectarBancoLoja($loja);
            $bloco = [
                'loja_id' => (int) $loja['id'],
                'nome' => (string) $loja['nome'],
                'sigla' => (string) $loja['sigla'],
                'cor' => (string) $loja['cor'],
                'is_atual' => (int) $loja['id'] === $atualId,
                'db_online' => (bool) $conn,
                'itens' => [],
            ];

            if ($conn && $conn->table_exists('produtos')) {
                $conn->select('idProdutos, codDeBarra, descricao, unidade, estoque, tem_variacoes')->from('produtos');
                if ($barcodeRef !== '') {
                    $conn->group_start()
                        ->where('codDeBarra', $barcodeRef)
                        ->or_like('descricao', $busca)
                        ->group_end();
                } else {
                    $conn->group_start()
                        ->like('descricao', $busca)
                        ->or_like('codDeBarra', $busca)
                        ->group_end();
                }
                $prods = $conn->order_by('descricao', 'ASC')->limit(15)->get()->result_array();
                $temVar = $conn->table_exists('produtos_variacoes');

                foreach ($prods as $p) {
                    $vars = [];
                    if ($temVar && ! empty($p['tem_variacoes'])) {
                        $vRows = $conn->select('nome, estoque')->where('produtos_id', (int) $p['idProdutos'])->order_by('ordem', 'ASC')->order_by('id', 'ASC')->get('produtos_variacoes')->result_array();
                        foreach ($vRows as $vr) {
                            $vars[] = [
                                'nome' => html_entity_decode((string) $vr['nome'], ENT_QUOTES, 'UTF-8'),
                                'estoque' => (int) $vr['estoque'],
                            ];
                        }
                    }
                    $bloco['itens'][] = [
                        'descricao' => html_entity_decode((string) $p['descricao'], ENT_QUOTES, 'UTF-8'),
                        'codDeBarra' => (string) ($p['codDeBarra'] ?? ''),
                        'unidade' => (string) ($p['unidade'] ?? 'UN'),
                        'estoque' => (int) $p['estoque'],
                        'variacoes' => $vars,
                    ];
                }
            }

            $resultados[] = $bloco;
        }

        return [
            'ok' => true,
            'termo' => $busca,
            'lojas' => $resultados,
        ];
    }
}
