<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Vendedores_model extends CI_Model
{
    private static array $schemaCheckedByDb = [];
    private static array $carteiraPropByDb = [];

    public function __construct()
    {
        parent::__construct();
    }

    public function isCarteiraProporcionalAtiva(bool $forceRefresh = false): bool
    {
        $dbKey = (string) ($this->db->database ?? 'default');
        if (! $forceRefresh && array_key_exists($dbKey, self::$carteiraPropByDb)) {
            return self::$carteiraPropByDb[$dbKey];
        }
        $ativo = false;
        if ($this->db->table_exists('configuracoes')) {
            $row = $this->db->select('valor')
                ->from('configuracoes')
                ->where('config', 'comissao_carteira_proporcional')
                ->limit(1)
                ->get()
                ->row();
            $ativo = $row && (string) ($row->valor ?? '0') === '1';
        }
        self::$carteiraPropByDb[$dbKey] = $ativo;

        return $ativo;
    }

    public function ensureSchema(): void
    {
        $dbKey = (string) ($this->db->database ?? 'default');
        if (! empty(self::$schemaCheckedByDb[$dbKey])) {
            return;
        }
        self::$schemaCheckedByDb[$dbKey] = true;
        $criouTabela = false;

        if (! $this->db->table_exists('vendedores')) {
            $criouTabela = true;
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `vendedores` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `nome` VARCHAR(150) NOT NULL,
                    `telefone` VARCHAR(30) NULL DEFAULT NULL,
                    `email` VARCHAR(120) NULL DEFAULT NULL,
                    `usuario_id` INT NULL DEFAULT NULL,
                    `tipo_comissao` VARCHAR(20) NOT NULL DEFAULT 'porcentagem',
                    `base_comissao` VARCHAR(20) NOT NULL DEFAULT 'lucro',
                    `valor_comissao` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `aplica_produtos` TINYINT(1) NOT NULL DEFAULT 1,
                    `aplica_servicos` TINYINT(1) NOT NULL DEFAULT 1,
                    `descontar_avarias` TINYINT(1) NOT NULL DEFAULT 0,
                    `meta_tipo` VARCHAR(20) NOT NULL DEFAULT 'faturamento',
                    `meta_valor` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `observacoes` TEXT NULL,
                    `situacao` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_vendedores_usuario` (`usuario_id`),
                    INDEX `idx_vendedores_situacao` (`situacao`),
                    INDEX `idx_vendedores_nome` (`nome`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        }

        if ($this->db->table_exists('vendedores')) {
            if (! $this->db->field_exists('meta_tipo', 'vendedores')) {
                $this->db->query("ALTER TABLE `vendedores` ADD COLUMN `meta_tipo` VARCHAR(20) NOT NULL DEFAULT 'faturamento' AFTER `descontar_avarias`");
            }
            if (! $this->db->field_exists('meta_valor', 'vendedores')) {
                $this->db->query('ALTER TABLE `vendedores` ADD COLUMN `meta_valor` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `meta_tipo`');
            }
        }

        if ($this->db->table_exists('usuarios') && ! $this->db->field_exists('vendedor_padrao_id', 'usuarios')) {
            $this->db->query('ALTER TABLE `usuarios` ADD COLUMN `vendedor_padrao_id` INT NULL DEFAULT NULL, ADD INDEX `idx_usuarios_vendedor_padrao` (`vendedor_padrao_id`)');
        }

        if ($this->db->table_exists('vendas')) {
            if (! $this->db->field_exists('vendedores_id', 'vendas')) {
                $this->db->query('ALTER TABLE `vendas` ADD COLUMN `vendedores_id` INT NULL DEFAULT NULL, ADD INDEX `idx_vendas_vendedores_id` (`vendedores_id`)');
            }
            if (! $this->db->field_exists('comissao_tipo', 'vendas')) {
                $this->db->query('ALTER TABLE `vendas` ADD COLUMN `comissao_tipo` VARCHAR(20) NULL DEFAULT NULL');
            }
            if (! $this->db->field_exists('comissao_base', 'vendas')) {
                $this->db->query('ALTER TABLE `vendas` ADD COLUMN `comissao_base` VARCHAR(20) NULL DEFAULT NULL');
            }
            if (! $this->db->field_exists('comissao_valor', 'vendas')) {
                $this->db->query('ALTER TABLE `vendas` ADD COLUMN `comissao_valor` DECIMAL(10,2) NULL DEFAULT NULL');
            }
            if (! $this->db->field_exists('comissao_calculada', 'vendas')) {
                $this->db->query('ALTER TABLE `vendas` ADD COLUMN `comissao_calculada` DECIMAL(10,2) NULL DEFAULT NULL');
            }
            if (! $this->db->field_exists('comissao_obs', 'vendas')) {
                $this->db->query('ALTER TABLE `vendas` ADD COLUMN `comissao_obs` VARCHAR(255) NULL DEFAULT NULL');
            }
        }

        if ($this->db->table_exists('os')) {
            if (! $this->db->field_exists('vendedores_id', 'os')) {
                $this->db->query('ALTER TABLE `os` ADD COLUMN `vendedores_id` INT NULL DEFAULT NULL, ADD INDEX `idx_os_vendedores_id` (`vendedores_id`)');
            }
            if (! $this->db->field_exists('comissao_tipo', 'os')) {
                $this->db->query('ALTER TABLE `os` ADD COLUMN `comissao_tipo` VARCHAR(20) NULL DEFAULT NULL');
            }
            if (! $this->db->field_exists('comissao_base', 'os')) {
                $this->db->query('ALTER TABLE `os` ADD COLUMN `comissao_base` VARCHAR(20) NULL DEFAULT NULL');
            }
            if (! $this->db->field_exists('comissao_valor', 'os')) {
                $this->db->query('ALTER TABLE `os` ADD COLUMN `comissao_valor` DECIMAL(10,2) NULL DEFAULT NULL');
            }
            if (! $this->db->field_exists('comissao_calculada', 'os')) {
                $this->db->query('ALTER TABLE `os` ADD COLUMN `comissao_calculada` DECIMAL(10,2) NULL DEFAULT NULL');
            }
            if (! $this->db->field_exists('comissao_obs', 'os')) {
                $this->db->query('ALTER TABLE `os` ADD COLUMN `comissao_obs` VARCHAR(255) NULL DEFAULT NULL');
            }
        }

        if (! $this->db->table_exists('comissoes_lancamentos')) {
            $criouTabela = true;
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `comissoes_lancamentos` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `vendedores_id` INT NOT NULL,
                    `lancamentos_id` INT NOT NULL,
                    `data_inicial` DATE NOT NULL,
                    `data_final` DATE NOT NULL,
                    `valor` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `usuarios_id` INT NULL DEFAULT NULL,
                    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                    INDEX `idx_cl_vendedor_periodo` (`vendedores_id`, `data_inicial`, `data_final`),
                    INDEX `idx_cl_lancamento` (`lancamentos_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        }

        if (! $this->db->table_exists('vendedores_carteira_pagamentos')) {
            $criouTabela = true;
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `vendedores_carteira_pagamentos` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `vendedores_id` INT NOT NULL,
                    `valor_pago` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `qtd_itens` INT NOT NULL DEFAULT 0,
                    `forma_pgto` VARCHAR(80) NOT NULL DEFAULT 'PIX',
                    `observacoes` VARCHAR(255) NULL DEFAULT NULL,
                    `lancamentos_id` INT NULL DEFAULT NULL,
                    `pago_por_usuario_id` INT NULL DEFAULT NULL,
                    `pago_por_nome` VARCHAR(150) NULL DEFAULT NULL,
                    `pago_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX `idx_vcp_vendedor_data` (`vendedores_id`, `pago_em`),
                    INDEX `idx_vcp_pago_em` (`pago_em`),
                    INDEX `idx_vcp_lancamento` (`lancamentos_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        }

        if (! $this->db->table_exists('vendedores_carteira_itens')) {
            $criouTabela = true;
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `vendedores_carteira_itens` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `vendedores_id` INT NOT NULL,
                    `origem` VARCHAR(12) NOT NULL,
                    `doc_id` INT NOT NULL,
                    `tipo_movimento` VARCHAR(20) NOT NULL DEFAULT 'comissao',
                    `cliente_nome` VARCHAR(160) NULL DEFAULT NULL,
                    `data_documento` DATE NULL DEFAULT NULL,
                    `valor_documento` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `valor_pago_doc` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `valor_aberto_doc` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `qtd_parcelas_total` INT NOT NULL DEFAULT 0,
                    `qtd_parcelas_abertas` INT NOT NULL DEFAULT 0,
                    `regra_resumo` VARCHAR(120) NULL DEFAULT NULL,
                    `valor_comissao` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'retido',
                    `liberado_em` DATETIME NULL DEFAULT NULL,
                    `pagamento_id` INT NULL DEFAULT NULL,
                    `observacao` VARCHAR(255) NULL DEFAULT NULL,
                    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_vci_vendedor_status` (`vendedores_id`, `status`),
                    INDEX `idx_vci_origem_doc` (`origem`, `doc_id`),
                    INDEX `idx_vci_pagamento` (`pagamento_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        }

        if ($criouTabela) {
            $this->db->data_cache = [];
            $this->db->list_tables(true);
        }
    }

    public function getLista(string $busca = '', ?int $situacao = null): array
    {
        $this->ensureSchema();

        $this->db->select('vendedores.*, usuarios.nome AS usuario_nome');
        $this->db->from('vendedores');
        $this->db->join('usuarios', 'usuarios.idUsuarios = vendedores.usuario_id', 'left');

        $busca = trim($busca);
        if ($busca !== '') {
            $this->db->group_start();
            $this->db->like('vendedores.nome', $busca);
            $this->db->or_like('vendedores.telefone', $busca);
            $this->db->or_like('vendedores.email', $busca);
            $this->db->or_like('usuarios.nome', $busca);
            $this->db->group_end();
        }

        if ($situacao !== null && ($situacao === 0 || $situacao === 1)) {
            $this->db->where('vendedores.situacao', $situacao);
        }

        $this->db->order_by('vendedores.situacao', 'DESC');
        $this->db->order_by('vendedores.nome', 'ASC');

        return $this->db->get()->result();
    }

    public function getAtivos(): array
    {
        $this->ensureSchema();

        return $this->db->from('vendedores')
            ->where('situacao', 1)
            ->order_by('nome', 'ASC')
            ->get()
            ->result();
    }

    public function getTodos(): array
    {
        $this->ensureSchema();

        return $this->db->from('vendedores')
            ->order_by('situacao', 'DESC')
            ->order_by('nome', 'ASC')
            ->get()
            ->result();
    }

    public function getById(int $id): ?object
    {
        $this->ensureSchema();
        if ($id <= 0) {
            return null;
        }

        $row = $this->db->from('vendedores')
            ->where('id', $id)
            ->limit(1)
            ->get()
            ->row();

        return $row ?: null;
    }

    public function getByUsuarioId(int $usuarioId): ?object
    {
        $this->ensureSchema();
        if ($usuarioId <= 0) {
            return null;
        }

        if ($this->db->table_exists('usuarios') && $this->db->field_exists('vendedor_padrao_id', 'usuarios')) {
            $usr = $this->db->select('vendedor_padrao_id')
                ->from('usuarios')
                ->where('idUsuarios', $usuarioId)
                ->limit(1)
                ->get()
                ->row();
            $vpId = $usr ? (int) ($usr->vendedor_padrao_id ?? 0) : 0;
            if ($vpId > 0) {
                $vendPadrao = $this->db->from('vendedores')
                    ->where('id', $vpId)
                    ->where('situacao', 1)
                    ->limit(1)
                    ->get()
                    ->row();
                if ($vendPadrao) {
                    return $vendPadrao;
                }
            }
        }

        $row = $this->db->from('vendedores')
            ->where('usuario_id', $usuarioId)
            ->where('situacao', 1)
            ->order_by('id', 'ASC')
            ->limit(1)
            ->get()
            ->row();

        return $row ?: null;
    }

    public function getMapaVendedorPadraoPorUsuario(): array
    {
        $this->ensureSchema();
        $mapa = [];
        if (! $this->db->table_exists('usuarios') || ! $this->db->field_exists('vendedor_padrao_id', 'usuarios')) {
            return $mapa;
        }
        $rows = $this->db->select('idUsuarios, vendedor_padrao_id')
            ->from('usuarios')
            ->where('vendedor_padrao_id IS NOT NULL', null, false)
            ->where('vendedor_padrao_id >', 0)
            ->get()
            ->result();
        foreach ($rows as $r) {
            $mapa[(int) $r->idUsuarios] = (int) $r->vendedor_padrao_id;
        }

        return $mapa;
    }

    public function salvarVendedoresPadraoUsuarios(array $mapa): void
    {
        $this->ensureSchema();
        if (! $this->db->table_exists('usuarios') || ! $this->db->field_exists('vendedor_padrao_id', 'usuarios')) {
            return;
        }

        $validos = [];
        $vRows = $this->db->select('id')->from('vendedores')->get()->result();
        foreach ($vRows as $vr) {
            $validos[(int) $vr->id] = true;
        }

        foreach ($mapa as $uidRaw => $vidRaw) {
            $uid = (int) $uidRaw;
            if ($uid <= 0) {
                continue;
            }
            $vid = (int) $vidRaw;
            $valDb = ($vid > 0 && isset($validos[$vid])) ? $vid : null;
            $this->db->where('idUsuarios', $uid)->update('usuarios', ['vendedor_padrao_id' => $valDb]);
        }
    }

    public function salvar(array $data, int $id = 0): int
    {
        $this->ensureSchema();

        $payload = [
            'nome' => mb_substr(trim((string) ($data['nome'] ?? '')), 0, 150),
            'telefone' => ($t = mb_substr(trim((string) ($data['telefone'] ?? '')), 0, 30)) !== '' ? $t : null,
            'email' => ($e = mb_strtolower(mb_substr(trim((string) ($data['email'] ?? '')), 0, 120))) !== '' ? $e : null,
            'usuario_id' => ! empty($data['usuario_id']) ? (int) $data['usuario_id'] : null,
            'tipo_comissao' => (($data['tipo_comissao'] ?? 'porcentagem') === 'valor') ? 'valor' : 'porcentagem',
            'base_comissao' => (($data['base_comissao'] ?? 'lucro') === 'total') ? 'total' : 'lucro',
            'valor_comissao' => round(max(0.0, (float) ($data['valor_comissao'] ?? 0)), 2),
            'aplica_produtos' => ! empty($data['aplica_produtos']) ? 1 : 0,
            'aplica_servicos' => ! empty($data['aplica_servicos']) ? 1 : 0,
            'descontar_avarias' => ! empty($data['descontar_avarias']) ? 1 : 0,
            'observacoes' => ($o = trim((string) ($data['observacoes'] ?? ''))) !== '' ? $o : null,
            'situacao' => isset($data['situacao']) ? ((int) $data['situacao'] === 0 ? 0 : 1) : 1,
        ];

        if (array_key_exists('meta_tipo', $data)) {
            $payload['meta_tipo'] = (($data['meta_tipo'] ?? 'faturamento') === 'lucro') ? 'lucro' : 'faturamento';
        } elseif ($id <= 0) {
            $payload['meta_tipo'] = 'faturamento';
        }

        if (array_key_exists('meta_valor', $data)) {
            $payload['meta_valor'] = round(max(0.0, (float) ($data['meta_valor'] ?? 0)), 2);
        } elseif ($id <= 0) {
            $payload['meta_valor'] = 0.00;
        }

        if ($id > 0) {
            $this->db->where('id', $id)->update('vendedores', $payload);
            return $id;
        }

        $this->db->insert('vendedores', $payload);
        /** @var mixed $db */
        $db = $this->db;
        return (int) $db->insert_id();
    }

    public function alterarSituacao(int $id, int $situacao): bool
    {
        $this->ensureSchema();
        if ($id <= 0) {
            return false;
        }

        $this->db->where('id', $id)->update('vendedores', [
            'situacao' => $situacao === 1 ? 1 : 0,
        ]);

        return $this->db->affected_rows() >= 0;
    }

    public function podeExcluir(int $id): array
    {
        $this->ensureSchema();
        if ($id <= 0) {
            return ['ok' => false, 'motivo' => 'Vendedor inválido.'];
        }

        if ($this->db->table_exists('vendedores_carteira_pagamentos')) {
            $qtdPag = (int) $this->db->from('vendedores_carteira_pagamentos')
                ->where('vendedores_id', $id)
                ->count_all_results();
            if ($qtdPag > 0) {
                return ['ok' => false, 'motivo' => 'Este vendedor possui histórico de pagamentos na carteira. Utilize a opção Inativar.'];
            }
        }

        if ($this->db->table_exists('vendedores_carteira_itens')) {
            $qtdItens = (int) $this->db->from('vendedores_carteira_itens')
                ->where('vendedores_id', $id)
                ->count_all_results();
            if ($qtdItens > 0) {
                return ['ok' => false, 'motivo' => 'Este vendedor possui comissões registradas na carteira. Utilize a opção Inativar.'];
            }
        }

        return ['ok' => true, 'motivo' => ''];
    }

    public function excluir(int $id): bool
    {
        $this->ensureSchema();
        if ($id <= 0) {
            return false;
        }

        $check = $this->podeExcluir($id);
        if (! $check['ok']) {
            return false;
        }

        if ($this->db->table_exists('vendas') && $this->db->field_exists('vendedores_id', 'vendas')) {
            $this->db->where('vendedores_id', $id)->update('vendas', ['vendedores_id' => null]);
        }
        if ($this->db->table_exists('os') && $this->db->field_exists('vendedores_id', 'os')) {
            $this->db->where('vendedores_id', $id)->update('os', ['vendedores_id' => null]);
        }
        if ($this->db->table_exists('usuarios') && $this->db->field_exists('vendedor_padrao_id', 'usuarios')) {
            $this->db->where('vendedor_padrao_id', $id)->update('usuarios', ['vendedor_padrao_id' => null]);
        }

        $this->db->where('id', $id)->delete('vendedores');

        return $this->db->affected_rows() > 0;
    }

    public static function calcularComissaoItem(
        ?object $vendedor,
        string $tipoItem,
        float $vendaLiquida,
        float $lucroItem,
        float $qtd = 1.0
    ): float {
        if (! $vendedor) {
            return 0.0;
        }

        if ($tipoItem === 'produto' && empty($vendedor->aplica_produtos)) {
            return 0.0;
        }
        if ($tipoItem === 'servico' && empty($vendedor->aplica_servicos)) {
            return 0.0;
        }

        $taxa = max(0.0, (float) ($vendedor->valor_comissao ?? 0));
        if ($taxa <= 0.0) {
            return 0.0;
        }

        $qtdSafe = max(0.0, $qtd);
        $tipo = (string) ($vendedor->tipo_comissao ?? 'porcentagem');
        $baseTipo = (string) ($vendedor->base_comissao ?? 'lucro');

        if ($tipo === 'valor') {
            if ($baseTipo === 'lucro') {
                return $lucroItem > 0.004 ? round($taxa * $qtdSafe, 2) : 0.0;
            }

            return round($taxa * $qtdSafe, 2);
        }

        $baseValor = ($baseTipo === 'lucro') ? max(0.0, $lucroItem) : max(0.0, $vendaLiquida);

        return round($baseValor * ($taxa / 100.0), 2);
    }

    public static function formatarRegraComissao(object $vendedor): string
    {
        $taxa = (float) ($vendedor->valor_comissao ?? 0);
        $baseTxt = (($vendedor->base_comissao ?? 'lucro') === 'total') ? 'sobre Total' : 'sobre Lucro';

        if (($vendedor->tipo_comissao ?? 'porcentagem') === 'valor') {
            return 'R$ ' . number_format($taxa, 2, ',', '.') . ' / un. ' . $baseTxt;
        }

        $pctFmt = rtrim(rtrim(number_format($taxa, 2, ',', '.'), '0'), ',');
        return ($pctFmt !== '' ? $pctFmt : '0') . '% ' . $baseTxt;
    }

    public static function parseDecimal($valor): ?float
    {
        if ($valor === null) {
            return null;
        }
        $str = trim((string) $valor);
        if ($str === '') {
            return null;
        }
        $str = preg_replace('/[^\d,.\-]/', '', $str);
        if ($str === '' || $str === '-') {
            return null;
        }
        if (strpos($str, ',') !== false && strpos($str, '.') !== false) {
            if (strrpos($str, ',') > strrpos($str, '.')) {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif (strpos($str, ',') !== false) {
            $str = str_replace(',', '.', $str);
        }

        return is_numeric($str) ? (float) $str : null;
    }

    public static function resolverRegraMovimento(?object $vendedor, ?object $doc): ?object
    {
        if (! $vendedor) {
            return null;
        }

        $regra = clone $vendedor;
        $regra->_regra_personalizada = false;

        if ($doc && isset($doc->comissao_valor) && $doc->comissao_valor !== null && $doc->comissao_valor !== '') {
            $val = max(0.0, (float) $doc->comissao_valor);
            $tipo = (isset($doc->comissao_tipo) && $doc->comissao_tipo === 'valor') ? 'valor' : 'porcentagem';
            $base = (isset($doc->comissao_base) && $doc->comissao_base === 'total') ? 'total' : 'lucro';
            if ($tipo === 'porcentagem' && $val > 100.0) {
                $val = 100.0;
            }
            $regra->tipo_comissao = $tipo;
            $regra->base_comissao = $base;
            $regra->valor_comissao = round($val, 2);
            $regra->_regra_personalizada = true;
        }

        return $regra;
    }

    public static function extrairOverridePost(array $post): array
    {
        $personalizada = ! empty($post['comissao_personalizada']);
        $obsManual = trim((string) ($post['comissao_obs_manual'] ?? ''));

        if (! $personalizada) {
            return [
                'comissao_tipo' => null,
                'comissao_base' => null,
                'comissao_valor' => null,
                'obs_manual' => $obsManual,
            ];
        }

        $val = self::parseDecimal($post['comissao_valor'] ?? null);
        if ($val === null || $val < 0) {
            return [
                'comissao_tipo' => null,
                'comissao_base' => null,
                'comissao_valor' => null,
                'obs_manual' => $obsManual,
            ];
        }

        $tipo = (($post['comissao_tipo'] ?? 'porcentagem') === 'valor') ? 'valor' : 'porcentagem';
        $base = (($post['comissao_base'] ?? 'lucro') === 'total') ? 'total' : 'lucro';
        if ($tipo === 'porcentagem' && $val > 100.0) {
            $val = 100.0;
        }

        return [
            'comissao_tipo' => $tipo,
            'comissao_base' => $base,
            'comissao_valor' => round($val, 2),
            'obs_manual' => $obsManual,
        ];
    }

    public function calcularResumoMovimento(string $origem, int $docId, bool $abaterLucro = true): array
    {
        $this->ensureSchema();
        $vazio = [
            'has_vendedor' => false,
            'vendedor_id' => 0,
            'vendedor_nome' => '',
            'regra_texto' => '',
            'regra_personalizada' => false,
            'comissao_tipo' => '',
            'comissao_base' => '',
            'comissao_valor' => null,
            'faturamento_liquido' => 0.0,
            'custo_total' => 0.0,
            'lucro_bruto' => 0.0,
            'comissao_calculada' => 0.0,
            'lucro_liquido' => 0.0,
            'abater_lucro' => $abaterLucro,
            'comissao_obs_auto' => '',
            'comissao_obs' => '',
        ];

        if ($docId <= 0) {
            return $vazio;
        }

        $isOs = ($origem === 'os');
        $tabela = $isOs ? 'os' : 'vendas';
        $pk = $isOs ? 'idOs' : 'idVendas';

        $doc = $this->db->from($tabela)->where($pk, $docId)->limit(1)->get()->row();
        if (! $doc) {
            return $vazio;
        }

        $vendedor = null;
        if (! empty($doc->vendedores_id)) {
            $vendedor = $this->getById((int) $doc->vendedores_id);
        }

        $regraEfetiva = self::resolverRegraMovimento($vendedor, $doc);
        $hasPvTable = $this->db->table_exists('produtos_variacoes');

        $this->load->helper('general');

        $itens = [];
        if ($isOs) {
            $hasPoVarId = $this->db->field_exists('variacao_id', 'produtos_os');
            $hasPoPrecoCompra = $this->db->field_exists('preco_compra', 'produtos_os');
            $selectPo = 'po.quantidade, po.preco, po.subTotal, po.desconto, po.tipo_desconto, p.precoCompra AS prod_preco_compra';
            if ($hasPoPrecoCompra) {
                $selectPo .= ', po.preco_compra AS item_preco_compra';
            }
            if ($hasPvTable && $hasPoVarId) {
                $selectPo .= ', pv.precoCompra AS var_preco_compra';
            }
            $this->db->select($selectPo)->from('produtos_os po')->join('produtos p', 'p.idProdutos = po.produtos_id', 'left');
            if ($hasPvTable && $hasPoVarId) {
                $this->db->join('produtos_variacoes pv', 'pv.id = po.variacao_id', 'left');
            }
            $rowsPo = $this->db->where('po.os_id', $docId)->get()->result();
            foreach ($rowsPo as $po) {
                $custo = 0.0;
                if ($hasPoPrecoCompra && isset($po->item_preco_compra) && (float) $po->item_preco_compra > 0) {
                    $custo = (float) $po->item_preco_compra;
                } elseif ($hasPvTable && $hasPoVarId && isset($po->var_preco_compra) && (float) $po->var_preco_compra > 0) {
                    $custo = (float) $po->var_preco_compra;
                } elseif (isset($po->prod_preco_compra) && (float) $po->prod_preco_compra > 0) {
                    $custo = (float) $po->prod_preco_compra;
                }
                $itens[] = ['row' => $po, 'tipo' => 'produto', 'custo_unit' => $custo];
            }

            $hasSoPrecoCusto = $this->db->field_exists('preco_custo', 'servicos_os');
            $selectSo = 'so.quantidade, so.preco, so.subTotal, so.desconto, so.tipo_desconto, s.precoCusto AS serv_preco_custo';
            if ($hasSoPrecoCusto) {
                $selectSo .= ', so.preco_custo AS item_preco_custo';
            }
            $rowsSo = $this->db->select($selectSo)
                ->from('servicos_os so')
                ->join('servicos s', 's.idServicos = so.servicos_id', 'left')
                ->where('so.os_id', $docId)
                ->get()
                ->result();
            foreach ($rowsSo as $so) {
                $custo = 0.0;
                if ($hasSoPrecoCusto && isset($so->item_preco_custo) && (float) $so->item_preco_custo > 0) {
                    $custo = (float) $so->item_preco_custo;
                } elseif (isset($so->serv_preco_custo) && (float) $so->serv_preco_custo > 0) {
                    $custo = (float) $so->serv_preco_custo;
                }
                $itens[] = ['row' => $so, 'tipo' => 'servico', 'custo_unit' => $custo];
            }
        } else {
            $hasIvVarId = $this->db->field_exists('variacao_id', 'itens_de_vendas');
            $hasIvPrecoCompra = $this->db->field_exists('preco_compra', 'itens_de_vendas');
            $selectIv = 'iv.quantidade, iv.preco, iv.subTotal, iv.desconto, iv.tipo_desconto, p.precoCompra AS prod_preco_compra';
            if ($hasIvPrecoCompra) {
                $selectIv .= ', iv.preco_compra AS item_preco_compra';
            }
            if ($hasPvTable && $hasIvVarId) {
                $selectIv .= ', pv.precoCompra AS var_preco_compra';
            }
            $this->db->select($selectIv)->from('itens_de_vendas iv')->join('produtos p', 'p.idProdutos = iv.produtos_id', 'left');
            if ($hasPvTable && $hasIvVarId) {
                $this->db->join('produtos_variacoes pv', 'pv.id = iv.variacao_id', 'left');
            }
            $rowsIv = $this->db->where('iv.vendas_id', $docId)->get()->result();
            foreach ($rowsIv as $iv) {
                $custo = 0.0;
                if ($hasIvPrecoCompra && isset($iv->item_preco_compra) && (float) $iv->item_preco_compra > 0) {
                    $custo = (float) $iv->item_preco_compra;
                } elseif ($hasPvTable && $hasIvVarId && isset($iv->var_preco_compra) && (float) $iv->var_preco_compra > 0) {
                    $custo = (float) $iv->var_preco_compra;
                } elseif (isset($iv->prod_preco_compra) && (float) $iv->prod_preco_compra > 0) {
                    $custo = (float) $iv->prod_preco_compra;
                }
                $itens[] = ['row' => $iv, 'tipo' => 'produto', 'custo_unit' => $custo];
            }
        }

        $somaLiqItens = 0.0;
        foreach ($itens as $it) {
            $somaLiqItens += item_valor_liquido($it['row']);
        }

        $valDesc = isset($doc->valor_desconto) ? (float) $doc->valor_desconto : 0.0;
        $desc = isset($doc->desconto) ? (float) $doc->desconto : 0.0;
        if ($valDesc > 0.004) {
            $totalDocLiq = round($valDesc, 2);
        } elseif ($desc > 0.004) {
            if (($doc->tipo_desconto ?? '') === 'porcento') {
                $totalDocLiq = round(max(0.0, $somaLiqItens * (1.0 - ($desc / 100.0))), 2);
            } else {
                $totalDocLiq = round(max(0.0, $somaLiqItens - $desc), 2);
            }
        } else {
            $totalDocLiq = round($somaLiqItens, 2);
        }
        $descGeralDoc = max(0.0, round($somaLiqItens - $totalDocLiq, 2));

        $fatLiquido = 0.0;
        $custoTotal = 0.0;
        $lucroBruto = 0.0;
        $comissaoTotal = 0.0;

        foreach ($itens as $it) {
            $row = $it['row'];
            $qtd = max(0.0, (float) ($row->quantidade ?: 1));
            $liqSemGeral = item_valor_liquido($row);
            $rateio = ($somaLiqItens > 0.004 && $descGeralDoc > 0.004)
                ? round($descGeralDoc * ($liqSemGeral / $somaLiqItens), 2)
                : 0.0;
            $vendaLiq = max(0.0, round($liqSemGeral - $rateio, 2));
            $custoItem = round($it['custo_unit'] * $qtd, 2);
            $lucroItem = round($vendaLiq - $custoItem, 2);

            $fatLiquido += $vendaLiq;
            $custoTotal += $custoItem;
            $lucroBruto += $lucroItem;
            if ($regraEfetiva) {
                $comissaoTotal += self::calcularComissaoItem($regraEfetiva, $it['tipo'], $vendaLiq, $lucroItem, $qtd);
            }
        }

        $fatLiquido = round($fatLiquido, 2);
        $custoTotal = round($custoTotal, 2);
        $lucroBruto = round($lucroBruto, 2);
        $comissaoTotal = round($comissaoTotal, 2);
        $lucroLiquido = $abaterLucro ? round($lucroBruto - $comissaoTotal, 2) : $lucroBruto;

        $obsAuto = '';
        if ($vendedor && $regraEfetiva) {
            $partes = [
                'Vendedor: ' . $vendedor->nome,
                self::formatarRegraComissao($regraEfetiva) . (! empty($regraEfetiva->_regra_personalizada) ? ' · Regra ajustada' : ''),
                'Comissão: R$ ' . number_format($comissaoTotal, 2, ',', '.'),
            ];
            if ($abaterLucro) {
                $partes[] = 'Lucro líq.: R$ ' . number_format($lucroLiquido, 2, ',', '.');
            }
            $obsAuto = mb_substr(implode(' · ', $partes), 0, 255);
        }

        $obsSalva = trim((string) ($doc->comissao_obs ?? ''));

        return [
            'has_vendedor' => $vendedor !== null,
            'vendedor_id' => $vendedor ? (int) $vendedor->id : 0,
            'vendedor_nome' => $vendedor ? (string) $vendedor->nome : '',
            'regra_texto' => $regraEfetiva ? self::formatarRegraComissao($regraEfetiva) : '',
            'regra_personalizada' => $regraEfetiva ? ! empty($regraEfetiva->_regra_personalizada) : false,
            'comissao_tipo' => (string) ($doc->comissao_tipo ?? ''),
            'comissao_base' => (string) ($doc->comissao_base ?? ''),
            'comissao_valor' => ($doc->comissao_valor !== null && $doc->comissao_valor !== '') ? (float) $doc->comissao_valor : null,
            'faturamento_liquido' => $fatLiquido,
            'custo_total' => $custoTotal,
            'lucro_bruto' => $lucroBruto,
            'comissao_calculada' => $comissaoTotal,
            'lucro_liquido' => $lucroLiquido,
            'abater_lucro' => $abaterLucro,
            'comissao_obs_auto' => $obsAuto,
            'comissao_obs' => $obsSalva !== '' ? $obsSalva : $obsAuto,
        ];
    }

    public function sincronizarObservacaoComissao(string $origem, int $docId, ?string $obsManual = null, bool $abaterLucro = true): array
    {
        $res = $this->calcularResumoMovimento($origem, $docId, $abaterLucro);
        if ($docId <= 0) {
            return $res;
        }

        $isOs = ($origem === 'os');
        $tabela = $isOs ? 'os' : 'vendas';
        $pk = $isOs ? 'idOs' : 'idVendas';

        $obsManualTrim = trim((string) ($obsManual ?? ''));
        $obsFinal = null;
        if ($res['has_vendedor']) {
            if ($obsManualTrim !== '') {
                $obsFinal = mb_substr($obsManualTrim, 0, 255);
            } else {
                $obsFinal = $res['comissao_obs_auto'] !== '' ? $res['comissao_obs_auto'] : null;
            }
        } elseif ($obsManualTrim !== '') {
            $obsFinal = mb_substr($obsManualTrim, 0, 255);
        }

        $this->db->where($pk, $docId)->update($tabela, [
            'comissao_calculada' => $res['has_vendedor'] ? $res['comissao_calculada'] : null,
            'comissao_obs' => $obsFinal,
        ]);

        $res['comissao_obs'] = (string) ($obsFinal ?? '');

        return $res;
    }

    private static function valorLiquidoLancamentoObj(object $row): float
    {
        $valDesc = isset($row->valor_desconto) ? (float) $row->valor_desconto : 0.0;
        if ($valDesc > 0.004) {
            return round($valDesc, 2);
        }
        $valor = isset($row->valor) ? (float) $row->valor : 0.0;
        $desc = isset($row->desconto) ? (float) $row->desconto : 0.0;
        if ($desc > 0.004) {
            if (($row->tipo_desconto ?? '') === 'porcento') {
                return round(max(0.0, $valor * (1.0 - ($desc / 100.0))), 2);
            }
            return round(max(0.0, $valor - $desc), 2);
        }
        return round(max(0.0, $valor), 2);
    }

    private static function limparTextoCurto(?string $val): string
    {
        return trim(strip_tags(html_entity_decode((string) ($val ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    public function obterStatusFinanceiroDocumento(string $origem, int $docId, ?object $docRow = null): array
    {
        $this->ensureSchema();
        $docId = (int) $docId;
        $origem = ($origem === 'os') ? 'os' : 'venda';

        $vazio = [
            'qtd_total' => 0,
            'qtd_pagas' => 0,
            'qtd_abertas' => 0,
            'valor_pago' => 0.0,
            'valor_aberto' => 0.0,
            'valor_total' => 0.0,
            'liberado' => false,
        ];
        if ($docId <= 0 || ! $this->db->table_exists('lancamentos')) {
            return $vazio;
        }

        $this->db->from('lancamentos');
        $this->db->where('LOWER(COALESCE(tipo, "")) =', 'receita');

        if ($origem === 'venda') {
            $lancRef = is_object($docRow) ? (int) ($docRow->lancamentos_id ?? 0) : 0;
            $this->db->group_start()
                ->where('vendas_id', $docId)
                ->or_where('descricao', "Fatura de Venda - #{$docId}")
                ->or_like('descricao', "Fatura de Venda - #{$docId} ", 'after')
                ->or_where('descricao', "Venda Nº {$docId}")
                ->or_like('descricao', "Venda Nº {$docId} ", 'after');
            if ($lancRef > 0) {
                $this->db->or_where('idLancamentos', $lancRef);
            }
            $this->db->group_end();
        } else {
            $lancRef = is_object($docRow) ? (int) ($docRow->lancamento ?? 0) : 0;
            $this->db->group_start();
            if ($this->db->field_exists('os_id', 'lancamentos')) {
                $this->db->where('os_id', $docId);
            } else {
                $this->db->where('1 = 0', null, false);
            }
            $this->db->or_where('descricao', "OS Nº {$docId}")
                ->or_like('descricao', "OS Nº {$docId} ", 'after')
                ->or_where('descricao', "Fatura de OS - #{$docId}")
                ->or_like('descricao', "Fatura de OS - #{$docId} ", 'after');
            if ($lancRef > 0) {
                $this->db->or_where('idLancamentos', $lancRef);
            }
            $this->db->group_end();
        }

        $rows = $this->db->get()->result() ?: [];
        if (empty($rows)) {
            return $vazio;
        }

        $qtdTotal = 0;
        $qtdPagas = 0;
        $qtdAbertas = 0;
        $valorPago = 0.0;
        $valorAberto = 0.0;
        foreach ($rows as $r) {
            $qtdTotal++;
            $liq = self::valorLiquidoLancamentoObj($r);
            if ((int) ($r->baixado ?? 0) === 1) {
                $qtdPagas++;
                $valorPago += $liq;
            } else {
                $qtdAbertas++;
                $valorAberto += $liq;
            }
        }

        $valorPago = round($valorPago, 2);
        $valorAberto = round($valorAberto, 2);

        return [
            'qtd_total' => $qtdTotal,
            'qtd_pagas' => $qtdPagas,
            'qtd_abertas' => $qtdAbertas,
            'valor_pago' => $valorPago,
            'valor_aberto' => $valorAberto,
            'valor_total' => round($valorPago + $valorAberto, 2),
            'liberado' => ($qtdTotal > 0 && $qtdAbertas === 0),
        ];
    }

    public function sincronizarCarteiraDocumento(string $origem, int $docId, bool $recalcularValor = false): void
    {
        $this->ensureSchema();
        $docId = (int) $docId;
        $origem = ($origem === 'os') ? 'os' : 'venda';
        if ($docId <= 0 || ! $this->db->table_exists('vendedores_carteira_itens')) {
            return;
        }

        $isOs = ($origem === 'os');
        $tabela = $isOs ? 'os' : 'vendas';
        $pk = $isOs ? 'idOs' : 'idVendas';

        $doc = $this->db->select($tabela . '.*, clientes.nomeCliente')
            ->from($tabela)
            ->join('clientes', 'clientes.idClientes = ' . $tabela . '.clientes_id', 'left')
            ->where($tabela . '.' . $pk, $docId)
            ->limit(1)
            ->get()
            ->row();

        $existentes = $this->db->from('vendedores_carteira_itens')
            ->where('origem', $origem)
            ->where('doc_id', $docId)
            ->order_by('id', 'ASC')
            ->get()
            ->result() ?: [];

        $pagoPorVendedor = [];
        $abertasPorVendedor = [];
        foreach ($existentes as $ex) {
            $vidEx = (int) $ex->vendedores_id;
            if ((string) $ex->status === 'pago' && ! empty($ex->pagamento_id)) {
                $pagoPorVendedor[$vidEx] = round(($pagoPorVendedor[$vidEx] ?? 0.0) + (float) $ex->valor_comissao, 2);
            } else {
                $abertasPorVendedor[$vidEx][] = $ex;
            }
        }

        $agora = date('Y-m-d H:i:s');
        $docValido = $doc
            && (int) ($doc->faturado ?? 0) === 1
            && strtolower(trim((string) ($doc->status ?? ''))) !== 'cancelado'
            && ! empty($doc->vendedores_id);

        $gerenciarEstornoVendedor = function (int $vid, float $valorEstorno, string $obs, ?object $refDoc) use ($origem, $docId, &$abertasPorVendedor, $agora): void {
            $linhas = $abertasPorVendedor[$vid] ?? [];
            $valorEstorno = round($valorEstorno, 2);
            if (abs($valorEstorno) <= 0.004) {
                foreach ($linhas as $ln) {
                    $this->db->where('id', (int) $ln->id)->delete('vendedores_carteira_itens');
                }
                return;
            }
            $payload = [
                'tipo_movimento' => 'estorno',
                'valor_comissao' => $valorEstorno,
                'status' => 'disponivel',
                'liberado_em' => $agora,
                'observacao' => mb_substr($obs, 0, 255),
                'valor_pago_doc' => 0.00,
                'valor_aberto_doc' => 0.00,
                'qtd_parcelas_abertas' => 0,
                'updated_at' => $agora,
            ];
            if (! empty($linhas)) {
                $primeira = array_shift($linhas);
                $this->db->where('id', (int) $primeira->id)->update('vendedores_carteira_itens', $payload);
                foreach ($linhas as $extra) {
                    $this->db->where('id', (int) $extra->id)->delete('vendedores_carteira_itens');
                }
            } else {
                $cliNome = $refDoc ? self::limparTextoCurto($refDoc->nomeCliente ?? 'Consumidor Final') : '';
                $dataDoc = null;
                if ($refDoc) {
                    $dtCand = $refDoc->data_faturamento ?? ($origem === 'os' ? ($refDoc->dataInicial ?? null) : ($refDoc->dataVenda ?? null));
                    if (! empty($dtCand) && $dtCand !== '0000-00-00') {
                        $dataDoc = date('Y-m-d', strtotime((string) $dtCand));
                    }
                }
                $this->db->insert('vendedores_carteira_itens', array_merge($payload, [
                    'vendedores_id' => $vid,
                    'origem' => $origem,
                    'doc_id' => $docId,
                    'cliente_nome' => mb_substr($cliNome !== '' ? $cliNome : 'Consumidor Final', 0, 160),
                    'data_documento' => $dataDoc,
                    'valor_documento' => 0.00,
                    'qtd_parcelas_total' => 0,
                    'regra_resumo' => 'Estorno',
                    'pagamento_id' => null,
                    'created_at' => $agora,
                ]));
            }
        };

        if (! $docValido) {
            $todosVids = array_unique(array_merge(array_keys($pagoPorVendedor), array_keys($abertasPorVendedor)));
            foreach ($todosVids as $vid) {
                $jaPago = round((float) ($pagoPorVendedor[$vid] ?? 0.0), 2);
                if ($jaPago > 0.004) {
                    $motivoEst = $doc ? 'Estorno: documento cancelado ou sem vendedor após pagamento' : 'Estorno: documento excluído após pagamento';
                    $gerenciarEstornoVendedor($vid, -$jaPago, $motivoEst, $doc ?: null);
                } elseif (! empty($abertasPorVendedor[$vid])) {
                    foreach ($abertasPorVendedor[$vid] as $ln) {
                        $this->db->where('id', (int) $ln->id)->delete('vendedores_carteira_itens');
                    }
                }
            }
            return;
        }

        $targetVid = (int) $doc->vendedores_id;
        $outrosVids = array_unique(array_merge(array_keys($pagoPorVendedor), array_keys($abertasPorVendedor)));
        foreach ($outrosVids as $vid) {
            if ($vid === $targetVid) {
                continue;
            }
            $jaPagoOutro = round((float) ($pagoPorVendedor[$vid] ?? 0.0), 2);
            if ($jaPagoOutro > 0.004) {
                $gerenciarEstornoVendedor($vid, -$jaPagoOutro, 'Estorno: vendedor alterado no documento após pagamento', $doc);
            } elseif (! empty($abertasPorVendedor[$vid])) {
                foreach ($abertasPorVendedor[$vid] as $ln) {
                    $this->db->where('id', (int) $ln->id)->delete('vendedores_carteira_itens');
                }
            }
        }

        $fin = $this->obterStatusFinanceiroDocumento($origem, $docId, $doc);
        $modoProp = $this->isCarteiraProporcionalAtiva();
        $cliNome = self::limparTextoCurto($doc->nomeCliente ?? '');
        if ($cliNome === '') {
            $cliNome = 'Consumidor Final';
        }
        $cliNome = mb_substr($cliNome, 0, 160);

        $dataDocRaw = null;
        if (! empty($doc->data_faturamento) && $doc->data_faturamento !== '0000-00-00') {
            $dataDocRaw = $doc->data_faturamento;
        } elseif ($isOs && ! empty($doc->dataInicial) && $doc->dataInicial !== '0000-00-00') {
            $dataDocRaw = $doc->dataInicial;
        } elseif (! $isOs && ! empty($doc->dataVenda) && $doc->dataVenda !== '0000-00-00') {
            $dataDocRaw = $doc->dataVenda;
        }
        $dataDoc = $dataDocRaw ? date('Y-m-d', strtotime((string) $dataDocRaw)) : date('Y-m-d');

        $valorDocBase = $fin['valor_total'] > 0.004
            ? $fin['valor_total']
            : ((float) ($doc->valor_desconto ?? 0) > 0.004 ? (float) $doc->valor_desconto : (float) ($doc->valorTotal ?? 0));
        $valorDocBase = round(max(0.0, $valorDocBase), 2);

        $abertasTarget = $abertasPorVendedor[$targetVid] ?? [];
        $jaPagoTarget = round((float) ($pagoPorVendedor[$targetVid] ?? 0.0), 2);

        $abertasDisp = [];
        $abertasRet = [];
        $regraSnapshot = '';
        $obsBaseSnapshot = null;
        $somaAbertasTarget = 0.0;
        foreach ($abertasTarget as $abRow) {
            $somaAbertasTarget += (float) $abRow->valor_comissao;
            if ((string) $abRow->status === 'retido') {
                $abertasRet[] = $abRow;
            } else {
                $abertasDisp[] = $abRow;
            }
            if ($regraSnapshot === '' && ! empty($abRow->regra_resumo) && (string) $abRow->regra_resumo !== 'Estorno') {
                $regraSnapshot = (string) $abRow->regra_resumo;
            }
            if ($obsBaseSnapshot === null && ! empty($abRow->observacao) && stripos((string) $abRow->observacao, 'Abatido ') !== false) {
                $obsBaseSnapshot = (string) $abRow->observacao;
            }
        }

        $recalcularAgora = ($recalcularValor || empty($abertasTarget));
        if ($recalcularAgora) {
            $vendedor = $this->getById($targetVid);
            if (! $vendedor) {
                if ($jaPagoTarget > 0.004) {
                    $gerenciarEstornoVendedor($targetVid, -$jaPagoTarget, 'Estorno: vendedor removido do cadastro', $doc);
                } else {
                    foreach ($abertasTarget as $ln) {
                        $this->db->where('id', (int) $ln->id)->delete('vendedores_carteira_itens');
                    }
                }
                return;
            }

            $resumoMov = $this->calcularResumoMovimento($origem, $docId, true);
            $comissaoAlvo = round(max(0.0, (float) $resumoMov['comissao_calculada']), 2);
            $obsBaseSnapshot = null;

            if (! empty($vendedor->descontar_avarias) && $this->db->table_exists('vendas_itens_cancelados')) {
                $colDocAv = $isOs ? 'os_id' : 'vendas_id';
                $avRow = $this->db->select('COALESCE(SUM(custo_total), 0) AS total_avaria')
                    ->from('vendas_itens_cancelados')
                    ->where($colDocAv, $docId)
                    ->where('retornou_estoque', 0)
                    ->get()
                    ->row();
                $totalAvaria = round(max(0.0, (float) ($avRow->total_avaria ?? 0)), 2);
                if ($totalAvaria > 0.004 && $comissaoAlvo > 0.004) {
                    $abatido = min($comissaoAlvo, $totalAvaria);
                    $comissaoAlvo = round(max(0.0, $comissaoAlvo - $abatido), 2);
                    $obsBaseSnapshot = 'Abatido R$ ' . number_format($abatido, 2, ',', '.') . ' de avaria';
                }
            }
            $regraSnapshot = mb_substr((string) ($resumoMov['regra_texto'] ?? ''), 0, 120);
        } else {
            // Snapshot preservado: jaPago + abertas = comissao total travada no faturamento
            $comissaoAlvo = round(max(0.0, $jaPagoTarget + $somaAbertasTarget), 2);
        }

        // Invariante: jaPagoTarget + deltaDisp + retidoAlvo == comissaoAlvo
        $pctPago = 0.0;
        if ($fin['liberado']) {
            $comissaoLiberadaTotal = $comissaoAlvo;
            $retidoAlvo = 0.0;
            $pctPago = 100.0;
        } elseif ($modoProp && $fin['valor_pago'] > 0.004 && $fin['valor_total'] > 0.004) {
            $ratioPago = min(1.0, max(0.0, $fin['valor_pago'] / $fin['valor_total']));
            $pctPago = round($ratioPago * 100.0, 1);
            $comissaoLiberadaTotal = round($comissaoAlvo * $ratioPago, 2);
            $retidoAlvo = round(max(0.0, $comissaoAlvo - $comissaoLiberadaTotal), 2);
        } else {
            $comissaoLiberadaTotal = 0.0;
            $retidoAlvo = $comissaoAlvo;
        }

        $deltaDisp = round($comissaoLiberadaTotal - $jaPagoTarget, 2);
        $metaComum = [
            'cliente_nome' => $cliNome,
            'data_documento' => $dataDoc,
            'valor_documento' => $valorDocBase,
            'valor_pago_doc' => $fin['valor_pago'],
            'valor_aberto_doc' => $fin['valor_aberto'],
            'qtd_parcelas_total' => $fin['qtd_total'],
            'qtd_parcelas_abertas' => $fin['qtd_abertas'],
            'regra_resumo' => $regraSnapshot,
            'updated_at' => $agora,
        ];

        // 1. Reconcilia fatia DISPONIVEL (comissao liberada ou estorno de diferenca)
        if (abs($deltaDisp) <= 0.004) {
            foreach ($abertasDisp as $ln) {
                $this->db->where('id', (int) $ln->id)->delete('vendedores_carteira_itens');
            }
        } elseif ($deltaDisp < -0.004) {
            $obsEst = 'Estorno de diferença' . ($obsBaseSnapshot ? ' · ' . $obsBaseSnapshot : '');
            $primeiraDisp = ! empty($abertasDisp) ? array_shift($abertasDisp) : null;
            $payloadDisp = array_merge($metaComum, [
                'tipo_movimento' => 'estorno',
                'valor_comissao' => $deltaDisp,
                'status' => 'disponivel',
                'liberado_em' => ($primeiraDisp && ! empty($primeiraDisp->liberado_em)) ? (string) $primeiraDisp->liberado_em : $agora,
                'observacao' => mb_substr($obsEst, 0, 255),
            ]);
            if ($primeiraDisp) {
                $this->db->where('id', (int) $primeiraDisp->id)->update('vendedores_carteira_itens', $payloadDisp);
                foreach ($abertasDisp as $extra) {
                    $this->db->where('id', (int) $extra->id)->delete('vendedores_carteira_itens');
                }
            } else {
                $this->db->insert('vendedores_carteira_itens', array_merge($payloadDisp, [
                    'vendedores_id' => $targetVid,
                    'origem' => $origem,
                    'doc_id' => $docId,
                    'pagamento_id' => null,
                    'created_at' => $agora,
                ]));
            }
        } else {
            $obsParts = [];
            if ($retidoAlvo > 0.004 && $modoProp) {
                $obsParts[] = 'Liberação proporcional · ' . rtrim(rtrim(number_format($pctPago, 1, ',', '.'), '0'), ',') . '% quitado';
            } elseif ($jaPagoTarget > 0.004) {
                $obsParts[] = 'Complemento de comissão';
            }
            if ($obsBaseSnapshot) {
                $obsParts[] = $obsBaseSnapshot;
            }
            $obsDispFinal = ! empty($obsParts) ? mb_substr(implode(' · ', $obsParts), 0, 255) : null;
            $primeiraDisp = ! empty($abertasDisp) ? array_shift($abertasDisp) : null;
            $payloadDisp = array_merge($metaComum, [
                'tipo_movimento' => 'comissao',
                'valor_comissao' => $deltaDisp,
                'status' => 'disponivel',
                'liberado_em' => ($primeiraDisp && ! empty($primeiraDisp->liberado_em)) ? (string) $primeiraDisp->liberado_em : $agora,
                'observacao' => $obsDispFinal,
            ]);
            if ($primeiraDisp) {
                $this->db->where('id', (int) $primeiraDisp->id)->update('vendedores_carteira_itens', $payloadDisp);
                foreach ($abertasDisp as $extra) {
                    $this->db->where('id', (int) $extra->id)->delete('vendedores_carteira_itens');
                }
            } else {
                $this->db->insert('vendedores_carteira_itens', array_merge($payloadDisp, [
                    'vendedores_id' => $targetVid,
                    'origem' => $origem,
                    'doc_id' => $docId,
                    'pagamento_id' => null,
                    'created_at' => $agora,
                ]));
            }
        }

        // 2. Reconcilia fatia RETIDA
        if ($retidoAlvo <= 0.004) {
            foreach ($abertasRet as $ln) {
                $this->db->where('id', (int) $ln->id)->delete('vendedores_carteira_itens');
            }
        } else {
            $obsRetParts = [];
            if ($comissaoLiberadaTotal > 0.004 && $modoProp) {
                $obsRetParts[] = 'Saldo proporcional retido';
            }
            if ($obsBaseSnapshot) {
                $obsRetParts[] = $obsBaseSnapshot;
            }
            $obsRetFinal = ! empty($obsRetParts) ? mb_substr(implode(' · ', $obsRetParts), 0, 255) : null;
            $primeiraRet = ! empty($abertasRet) ? array_shift($abertasRet) : null;
            $payloadRet = array_merge($metaComum, [
                'tipo_movimento' => 'comissao',
                'valor_comissao' => $retidoAlvo,
                'status' => 'retido',
                'liberado_em' => null,
                'observacao' => $obsRetFinal,
            ]);
            if ($primeiraRet) {
                $this->db->where('id', (int) $primeiraRet->id)->update('vendedores_carteira_itens', $payloadRet);
                foreach ($abertasRet as $extra) {
                    $this->db->where('id', (int) $extra->id)->delete('vendedores_carteira_itens');
                }
            } else {
                $this->db->insert('vendedores_carteira_itens', array_merge($payloadRet, [
                    'vendedores_id' => $targetVid,
                    'origem' => $origem,
                    'doc_id' => $docId,
                    'pagamento_id' => null,
                    'created_at' => $agora,
                ]));
            }
        }
    }

    public function sincronizarCarteiraPorLancamento(?object $lancRow, bool $recalcularValor = false): void
    {
        if (! $lancRow) {
            return;
        }
        $tipo = strtolower(trim((string) ($lancRow->tipo ?? '')));
        if ($tipo !== '' && $tipo !== 'receita') {
            return;
        }

        $vendaId = ! empty($lancRow->vendas_id) ? (int) $lancRow->vendas_id : 0;
        $osId = (isset($lancRow->os_id) && ! empty($lancRow->os_id)) ? (int) $lancRow->os_id : 0;
        $desc = (string) ($lancRow->descricao ?? '');

        if ($vendaId <= 0 && $desc !== '') {
            if (preg_match('/^(?:Venda Nº|Fatura de Venda - #)\s*(\d+)/u', $desc, $m)) {
                $vendaId = (int) $m[1];
            }
        }
        if ($osId <= 0 && $desc !== '') {
            if (preg_match('/^(?:OS Nº|Fatura de OS - #)\s*(\d+)/u', $desc, $m)) {
                $osId = (int) $m[1];
            }
        }

        if ($vendaId <= 0 && $osId <= 0 && ! empty($lancRow->idLancamentos)) {
            $lid = (int) $lancRow->idLancamentos;
            if ($this->db->table_exists('vendas')) {
                $vr = $this->db->select('idVendas')->where('lancamentos_id', $lid)->limit(1)->get('vendas')->row();
                if ($vr) {
                    $vendaId = (int) $vr->idVendas;
                }
            }
            if ($vendaId <= 0 && $this->db->table_exists('os')) {
                $or = $this->db->select('idOs')->where('lancamento', $lid)->limit(1)->get('os')->row();
                if ($or) {
                    $osId = (int) $or->idOs;
                }
            }
        }

        if ($vendaId > 0) {
            $this->sincronizarCarteiraDocumento('venda', $vendaId, $recalcularValor);
        }
        if ($osId > 0) {
            $this->sincronizarCarteiraDocumento('os', $osId, $recalcularValor);
        }
    }

    public function sincronizarCarteiraVendedor(int $vendedorId = 0): void
    {
        $this->ensureSchema();
        if (! $this->db->table_exists('vendedores_carteira_itens')) {
            return;
        }

        $pares = [];
        if ($this->db->table_exists('vendas') && $this->db->field_exists('vendedores_id', 'vendas')) {
            $this->db->select('idVendas')->from('vendas')->where('faturado', 1)->where('vendedores_id IS NOT NULL', null, false);
            if ($vendedorId > 0) {
                $this->db->where('vendedores_id', $vendedorId);
            }
            foreach ($this->db->get()->result() ?: [] as $r) {
                $pares['venda_' . (int) $r->idVendas] = ['venda', (int) $r->idVendas];
            }
        }

        if ($this->db->table_exists('os') && $this->db->field_exists('vendedores_id', 'os')) {
            $this->db->select('idOs')->from('os')->where('faturado', 1)->where('vendedores_id IS NOT NULL', null, false);
            if ($vendedorId > 0) {
                $this->db->where('vendedores_id', $vendedorId);
            }
            foreach ($this->db->get()->result() ?: [] as $r) {
                $pares['os_' . (int) $r->idOs] = ['os', (int) $r->idOs];
            }
        }

        $this->db->select('origem, doc_id')->from('vendedores_carteira_itens')->where('pagamento_id IS NULL', null, false);
        if ($vendedorId > 0) {
            $this->db->where('vendedores_id', $vendedorId);
        }
        foreach ($this->db->get()->result() ?: [] as $r) {
            $o = ((string) $r->origem === 'os') ? 'os' : 'venda';
            $d = (int) $r->doc_id;
            if ($d > 0) {
                $pares[$o . '_' . $d] = [$o, $d];
            }
        }

        foreach ($pares as $par) {
            $this->sincronizarCarteiraDocumento($par[0], $par[1], false);
        }
    }

    public function getResumoCarteirasPorVendedor(): array
    {
        $this->ensureSchema();
        $mapa = [];
        $base = static function (): array {
            return [
                'disponivel' => 0.0,
                'disponivel_qtd' => 0,
                'retido' => 0.0,
                'retido_qtd' => 0,
                'total_pago' => 0.0,
                'pagamentos_qtd' => 0,
                'pago_mes' => 0.0,
                'ultimo_pagamento_em' => null,
                'tem_movimento' => false,
            ];
        };

        if ($this->db->table_exists('vendedores_carteira_itens')) {
            $rowsItens = $this->db->select('vendedores_id, status, COUNT(*) AS qtd, COALESCE(SUM(valor_comissao), 0) AS total', false)
                ->from('vendedores_carteira_itens')
                ->where_in('status', ['disponivel', 'retido'])
                ->group_by(['vendedores_id', 'status'])
                ->get()
                ->result() ?: [];
            foreach ($rowsItens as $r) {
                $vid = (int) $r->vendedores_id;
                if (! isset($mapa[$vid])) {
                    $mapa[$vid] = $base();
                }
                $mapa[$vid]['tem_movimento'] = true;
                if ((string) $r->status === 'disponivel') {
                    $mapa[$vid]['disponivel'] = round((float) $r->total, 2);
                    $mapa[$vid]['disponivel_qtd'] = (int) $r->qtd;
                } else {
                    $mapa[$vid]['retido'] = round((float) $r->total, 2);
                    $mapa[$vid]['retido_qtd'] = (int) $r->qtd;
                }
            }
        }

        if ($this->db->table_exists('vendedores_carteira_pagamentos')) {
            $inicioMes = date('Y-m-01 00:00:00');
            $fimMes = date('Y-m-t 23:59:59');
            $rowsPag = $this->db->select('vendedores_id, COUNT(*) AS qtd, COALESCE(SUM(valor_pago), 0) AS total, MAX(pago_em) AS ultimo', false)
                ->from('vendedores_carteira_pagamentos')
                ->group_by('vendedores_id')
                ->get()
                ->result() ?: [];
            foreach ($rowsPag as $r) {
                $vid = (int) $r->vendedores_id;
                if (! isset($mapa[$vid])) {
                    $mapa[$vid] = $base();
                }
                $mapa[$vid]['tem_movimento'] = true;
                $mapa[$vid]['total_pago'] = round((float) $r->total, 2);
                $mapa[$vid]['pagamentos_qtd'] = (int) $r->qtd;
                $mapa[$vid]['ultimo_pagamento_em'] = $r->ultimo ? (string) $r->ultimo : null;
            }

            $rowsMes = $this->db->select('vendedores_id, COALESCE(SUM(valor_pago), 0) AS total_mes', false)
                ->from('vendedores_carteira_pagamentos')
                ->where('pago_em >=', $inicioMes)
                ->where('pago_em <=', $fimMes)
                ->group_by('vendedores_id')
                ->get()
                ->result() ?: [];
            foreach ($rowsMes as $rm) {
                $vid = (int) $rm->vendedores_id;
                if (! isset($mapa[$vid])) {
                    $mapa[$vid] = $base();
                }
                $mapa[$vid]['pago_mes'] = round((float) $rm->total_mes, 2);
            }
        }

        return $mapa;
    }

    public function getDadosCarteira(int $vendedorId, array $filtrosHist = []): ?array
    {
        $this->ensureSchema();
        $vendedor = $this->getById($vendedorId);
        if (! $vendedor) {
            return null;
        }

        $this->sincronizarCarteiraVendedor($vendedorId);

        $itensDisponiveis = $this->db->from('vendedores_carteira_itens')
            ->where('vendedores_id', $vendedorId)
            ->where('status', 'disponivel')
            ->where('pagamento_id IS NULL', null, false)
            ->order_by('CASE WHEN tipo_movimento = "estorno" THEN 1 ELSE 0 END', 'ASC', false)
            ->order_by('liberado_em', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->result() ?: [];

        $itensRetidos = $this->db->from('vendedores_carteira_itens')
            ->where('vendedores_id', $vendedorId)
            ->where('status', 'retido')
            ->where('pagamento_id IS NULL', null, false)
            ->order_by('data_documento', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->result() ?: [];

        $saldoDisp = 0.0;
        foreach ($itensDisponiveis as $it) {
            $saldoDisp += (float) $it->valor_comissao;
        }
        $saldoRetido = 0.0;
        foreach ($itensRetidos as $it) {
            $saldoRetido += (float) $it->valor_comissao;
        }

        $geralRow = $this->db->select('COUNT(*) AS qtd, COALESCE(SUM(valor_pago), 0) AS total, MAX(pago_em) AS ultimo', false)
            ->from('vendedores_carteira_pagamentos')
            ->where('vendedores_id', $vendedorId)
            ->get()
            ->row();

        $mesRow = $this->db->select('COALESCE(SUM(valor_pago), 0) AS total_mes', false)
            ->from('vendedores_carteira_pagamentos')
            ->where('vendedores_id', $vendedorId)
            ->where('pago_em >=', date('Y-m-01 00:00:00'))
            ->where('pago_em <=', date('Y-m-t 23:59:59'))
            ->get()
            ->row();

        $this->db->from('vendedores_carteira_pagamentos')
            ->where('vendedores_id', $vendedorId);
        $di = trim((string) ($filtrosHist['dataInicial'] ?? ''));
        $df = trim((string) ($filtrosHist['dataFinal'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $di)) {
            $this->db->where('DATE(pago_em) >=', $di, true);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $df)) {
            $this->db->where('DATE(pago_em) <=', $df, true);
        }
        $pagamentos = $this->db->order_by('pago_em', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->result() ?: [];

        $pagoPeriodo = 0.0;
        foreach ($pagamentos as $pg) {
            $pagoPeriodo += (float) $pg->valor_pago;
        }

        return [
            'vendedor' => $vendedor,
            'resumo' => [
                'disponivel' => round($saldoDisp, 2),
                'disponivel_qtd' => count($itensDisponiveis),
                'retido' => round($saldoRetido, 2),
                'retido_qtd' => count($itensRetidos),
                'pago_periodo' => round($pagoPeriodo, 2),
                'pagamentos_qtd_periodo' => count($pagamentos),
                'total_pago_geral' => round((float) ($geralRow->total ?? 0), 2),
                'pagamentos_qtd_geral' => (int) ($geralRow->qtd ?? 0),
                'pago_mes' => round((float) ($mesRow->total_mes ?? 0), 2),
                'ultimo_pagamento_em' => ! empty($geralRow->ultimo) ? (string) $geralRow->ultimo : null,
            ],
            'itens_disponiveis' => $itensDisponiveis,
            'itens_retidos' => $itensRetidos,
            'pagamentos' => $pagamentos,
        ];
    }

    public function getItensPorPagamentosIds(array $pagamentoIds): array
    {
        $this->ensureSchema();
        $ids = array_values(array_filter(array_map('intval', $pagamentoIds), static fn ($v) => $v > 0));
        if (empty($ids) || ! $this->db->table_exists('vendedores_carteira_itens')) {
            return [];
        }

        return $this->db->from('vendedores_carteira_itens')
            ->where_in('pagamento_id', $ids)
            ->order_by('pagamento_id', 'DESC')
            ->order_by('data_documento', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->result() ?: [];
    }

    public function getDetalhesPagamento(int $pagamentoId, int $vendedorId = 0): ?array
    {
        $this->ensureSchema();
        if ($pagamentoId <= 0) {
            return null;
        }

        $this->db->select('p.*, v.nome AS vendedor_nome, v.telefone AS vendedor_telefone, v.email AS vendedor_email')
            ->from('vendedores_carteira_pagamentos p')
            ->join('vendedores v', 'v.id = p.vendedores_id', 'left')
            ->where('p.id', $pagamentoId);
        if ($vendedorId > 0) {
            $this->db->where('p.vendedores_id', $vendedorId);
        }
        $pag = $this->db->limit(1)->get()->row();
        if (! $pag) {
            return null;
        }

        $itens = $this->db->from('vendedores_carteira_itens')
            ->where('pagamento_id', $pagamentoId)
            ->order_by('data_documento', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->result() ?: [];

        return [
            'pagamento' => $pag,
            'itens' => $itens,
        ];
    }

    public function pagarCarteira(
        int $vendedorId,
        int $usuarioId,
        string $usuarioNome,
        string $formaPgto,
        string $observacoes = '',
        bool $lancarFinanceiro = false
    ): array {
        $this->ensureSchema();
        if ($vendedorId <= 0) {
            return ['ok' => false, 'msg' => 'Vendedor inválido.'];
        }

        $this->sincronizarCarteiraVendedor($vendedorId);

        $this->db->trans_begin();

        $vendQuery = $this->db->query(
            'SELECT id, nome FROM `vendedores` WHERE `id` = ? LIMIT 1 FOR UPDATE',
            [$vendedorId]
        );
        $vendedor = $vendQuery ? $vendQuery->row() : null;
        if (! $vendedor) {
            $this->db->trans_rollback();
            return ['ok' => false, 'msg' => 'Vendedor não encontrado.'];
        }

        $itensQuery = $this->db->query(
            'SELECT * FROM `vendedores_carteira_itens` WHERE `vendedores_id` = ? AND `status` = ? AND `pagamento_id` IS NULL FOR UPDATE',
            [$vendedorId, 'disponivel']
        );
        $itens = $itensQuery ? $itensQuery->result() : [];
        if (empty($itens)) {
            $this->db->trans_rollback();
            return ['ok' => false, 'msg' => 'Não há valores disponíveis na carteira deste vendedor.'];
        }

        $valorPago = 0.0;
        $idsItens = [];
        foreach ($itens as $it) {
            $valorPago += (float) $it->valor_comissao;
            $idsItens[] = (int) $it->id;
        }
        $valorPago = round($valorPago, 2);

        if ($valorPago <= 0.004) {
            $this->db->trans_rollback();
            return ['ok' => false, 'msg' => 'O saldo líquido disponível na carteira é zero ou negativo após estornos.'];
        }

        $formaLimpa = mb_substr(trim($formaPgto) !== '' ? trim($formaPgto) : 'PIX', 0, 80);
        $obsLimpa = trim($observacoes) !== '' ? mb_substr(trim($observacoes), 0, 255) : null;
        $agora = date('Y-m-d H:i:s');
        $hoje = date('Y-m-d');
        $lancamentoId = null;

        if ($lancarFinanceiro && $this->db->table_exists('lancamentos')) {
            $insertLanc = [
                'descricao' => mb_substr('Pagamento Carteira Vendedor: ' . $vendedor->nome, 0, 255),
                'valor' => $valorPago,
                'data_vencimento' => $hoje,
                'data_pagamento' => $hoje,
                'baixado' => 1,
                'cliente_fornecedor' => mb_substr((string) $vendedor->nome, 0, 255),
                'forma_pgto' => $formaLimpa,
                'tipo' => 'despesa',
                'observacoes' => $obsLimpa ?: ('Liquidação de carteira com ' . count($idsItens) . ' movimento(s)'),
                'usuarios_id' => $usuarioId > 0 ? $usuarioId : null,
            ];
            if ($this->db->field_exists('valor_desconto', 'lancamentos')) {
                $insertLanc['valor_desconto'] = $valorPago;
            }
            if ($this->db->field_exists('desconto', 'lancamentos')) {
                $insertLanc['desconto'] = 0.00;
            }
            if ($this->db->field_exists('tipo_desconto', 'lancamentos')) {
                $insertLanc['tipo_desconto'] = 'real';
            }
            $this->db->insert('lancamentos', $insertLanc);
            /** @var mixed $db */
            $db = $this->db;
            $lancamentoId = (int) $db->insert_id() ?: null;
        }

        $this->db->insert('vendedores_carteira_pagamentos', [
            'vendedores_id' => $vendedorId,
            'valor_pago' => $valorPago,
            'qtd_itens' => count($idsItens),
            'forma_pgto' => $formaLimpa,
            'observacoes' => $obsLimpa,
            'lancamentos_id' => $lancamentoId,
            'pago_por_usuario_id' => $usuarioId > 0 ? $usuarioId : null,
            'pago_por_nome' => mb_substr(trim($usuarioNome) !== '' ? trim($usuarioNome) : 'Usuário', 0, 150),
            'pago_em' => $agora,
        ]);
        /** @var mixed $db */
        $db = $this->db;
        $pagamentoId = (int) $db->insert_id();

        if ($pagamentoId <= 0) {
            $this->db->trans_rollback();
            return ['ok' => false, 'msg' => 'Erro ao registrar pagamento da carteira.'];
        }

        $this->db->where_in('id', $idsItens)->update('vendedores_carteira_itens', [
            'status' => 'pago',
            'pagamento_id' => $pagamentoId,
            'updated_at' => $agora,
        ]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'msg' => 'Erro na transação ao liquidar a carteira.'];
        }

        $this->db->trans_commit();

        return [
            'ok' => true,
            'pagamento_id' => $pagamentoId,
            'vendedor_nome' => (string) $vendedor->nome,
            'valor_pago' => $valorPago,
            'qtd_itens' => count($idsItens),
            'forma_pgto' => $formaLimpa,
            'lancamentos_id' => $lancamentoId,
            'pago_em' => $agora,
            'pago_em_fmt' => date('d/m/Y H:i:s', strtotime($agora)),
        ];
    }
}
