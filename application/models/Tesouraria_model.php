<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Tesouraria ERP (Etapa 4):
 *  - Contas bancárias / carteiras com saldo real e extrato cronológico
 *  - Transferências entre contas (100% neutras no DRE e Dashboard)
 *  - Taxas de maquininha MDR por forma / bandeira / parcela / prazo de repasse
 *  - Caixa por Turno no PDV (sangria/suprimento com motivo obrigatório + conferência cega)
 *  - Conciliação bancária OFX / CSV com anti-duplicidade e regras inteligentes memorizadas
 *  - Fluxo de caixa projetado 30 / 60 / 90 dias (saldo real + recebíveis + contas a pagar + recorrências)
 */
class Tesouraria_model extends CI_Model
{
    /** @var array<string, bool> Cache de schema por banco (Multi-Lojas). */
    private static $schemaChecked = [];

    public const BANDEIRAS = [
        'todas' => 'Todas / Padrão',
        'visa_master' => 'Visa / Mastercard',
        'elo' => 'Elo',
        'hiper_amex' => 'Hipercard / Amex',
    ];

    public const TIPOS_CONTA = [
        'caixa' => 'Caixa Balcão',
        'banco' => 'Conta Bancária',
        'pix' => 'Carteira PIX',
        'maquininha' => 'Maquininha / Cartões',
        'gateway' => 'Gateway (Asaas/MP)',
        'outro' => 'Outra Carteira',
    ];

    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
    }

    public function ensureSchema(): void
    {
        $dbKey = (string) ($this->db->database ?? 'default');
        if (! empty(self::$schemaChecked[$dbKey])) {
            return;
        }

        $changed = false;

        if (! $this->db->table_exists('financeiro_contas')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `financeiro_contas` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `nome` VARCHAR(120) NOT NULL,
                    `tipo` ENUM('caixa','banco','pix','maquininha','gateway','outro') NOT NULL DEFAULT 'banco',
                    `banco_nome` VARCHAR(100) NULL DEFAULT NULL,
                    `agencia` VARCHAR(20) NULL DEFAULT NULL,
                    `numero_conta` VARCHAR(30) NULL DEFAULT NULL,
                    `saldo_inicial` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                    `data_saldo_inicial` DATE NOT NULL,
                    `cor` VARCHAR(16) NOT NULL DEFAULT '#2563eb',
                    `padrao` TINYINT(1) NOT NULL DEFAULT 0,
                    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                    `observacoes` VARCHAR(255) NULL DEFAULT NULL,
                    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `atualizado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_fc_ativo_padrao` (`ativo`, `padrao`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $changed = true;
        }

        if (! $this->db->table_exists('financeiro_transferencias')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `financeiro_transferencias` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `conta_origem_id` INT(11) NOT NULL,
                    `conta_destino_id` INT(11) NOT NULL,
                    `valor` DECIMAL(12,2) NOT NULL,
                    `data_transferencia` DATE NOT NULL,
                    `descricao` VARCHAR(200) NOT NULL,
                    `observacoes` VARCHAR(255) NULL DEFAULT NULL,
                    `usuarios_id` INT(11) NULL DEFAULT NULL,
                    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_ft_origem_data` (`conta_origem_id`, `data_transferencia`),
                    KEY `idx_ft_destino_data` (`conta_destino_id`, `data_transferencia`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $changed = true;
        }

        if (! $this->db->table_exists('financeiro_taxas_pagamento')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `financeiro_taxas_pagamento` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `forma` ENUM('debito','credito','pix') NOT NULL,
                    `bandeira` VARCHAR(40) NOT NULL DEFAULT 'todas',
                    `parcelas` TINYINT(2) UNSIGNED NOT NULL DEFAULT 1,
                    `taxa_pct` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                    `prazo_dias` SMALLINT(4) UNSIGNED NOT NULL DEFAULT 1,
                    `conta_destino_id` INT(11) NULL DEFAULT NULL,
                    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_taxa_forma_band_parc` (`forma`, `bandeira`, `parcelas`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $changed = true;
        }

        if (! $this->db->table_exists('pdv_caixas')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `pdv_caixas` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `operador_id` INT(11) NOT NULL,
                    `operador_nome` VARCHAR(120) NOT NULL,
                    `conta_id` INT(11) NULL DEFAULT NULL,
                    `status` ENUM('aberto','fechado') NOT NULL DEFAULT 'aberto',
                    `aberto_em` DATETIME NOT NULL,
                    `fechado_em` DATETIME NULL DEFAULT NULL,
                    `fechado_por` INT(11) NULL DEFAULT NULL,
                    `fechado_por_nome` VARCHAR(120) NULL DEFAULT NULL,
                    `saldo_abertura` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                    `total_suprimentos` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                    `total_sangrias` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                    `total_vendas_esperado` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                    `saldo_esperado_json` LONGTEXT NULL DEFAULT NULL,
                    `saldo_contado_json` LONGTEXT NULL DEFAULT NULL,
                    `diferenca_json` LONGTEXT NULL DEFAULT NULL,
                    `diferenca_total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                    `observacao_abertura` VARCHAR(255) NULL DEFAULT NULL,
                    `observacao_fechamento` TEXT NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_pc_status_op` (`status`, `operador_id`),
                    KEY `idx_pc_aberto` (`aberto_em`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $changed = true;
        }

        if (! $this->db->table_exists('pdv_caixa_movimentacoes')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `pdv_caixa_movimentacoes` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `caixa_id` INT(11) NOT NULL,
                    `tipo` ENUM('suprimento','sangria') NOT NULL,
                    `valor` DECIMAL(12,2) NOT NULL,
                    `forma_pgto` VARCHAR(40) NOT NULL DEFAULT 'Dinheiro',
                    `motivo` VARCHAR(255) NOT NULL,
                    `usuarios_id` INT(11) NOT NULL,
                    `usuario_nome` VARCHAR(120) NOT NULL,
                    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_pcm_caixa` (`caixa_id`, `criado_em`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $changed = true;
        }

        if (! $this->db->table_exists('financeiro_conciliacoes')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `financeiro_conciliacoes` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `conta_id` INT(11) NOT NULL,
                    `fitid` VARCHAR(120) NULL DEFAULT NULL,
                    `tx_hash` CHAR(64) NOT NULL,
                    `data_tx` DATE NOT NULL,
                    `tipo` ENUM('credito','debito') NOT NULL,
                    `valor` DECIMAL(12,2) NOT NULL,
                    `descricao` VARCHAR(255) NOT NULL,
                    `documento` VARCHAR(80) NULL DEFAULT NULL,
                    `origem_arquivo` VARCHAR(160) NULL DEFAULT NULL,
                    `status` ENUM('pendente','conciliado','ignorado') NOT NULL DEFAULT 'pendente',
                    `lancamento_id` INT(11) NULL DEFAULT NULL,
                    `regra_id` INT(11) NULL DEFAULT NULL,
                    `conciliado_em` DATETIME NULL DEFAULT NULL,
                    `conciliado_por` INT(11) NULL DEFAULT NULL,
                    `importado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_conc_conta_hash` (`conta_id`, `tx_hash`),
                    KEY `idx_conc_status_data` (`conta_id`, `status`, `data_tx`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $changed = true;
        }

        if (! $this->db->table_exists('financeiro_conciliacao_regras')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `financeiro_conciliacao_regras` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `padrao_texto` VARCHAR(120) NOT NULL,
                    `tipo` ENUM('receita','despesa') NOT NULL DEFAULT 'despesa',
                    `categoria_id` INT(11) NULL DEFAULT NULL,
                    `centro_custo_id` INT(11) NULL DEFAULT NULL,
                    `forma_pgto` VARCHAR(60) NULL DEFAULT NULL,
                    `descricao_padrao` VARCHAR(180) NULL DEFAULT NULL,
                    `vezes_aplicada` INT(11) NOT NULL DEFAULT 0,
                    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_fcr_ativo` (`ativo`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $changed = true;
        }

        if ($this->db->table_exists('lancamentos')) {
            $cols = [
                'conta_id' => 'INT(11) NULL DEFAULT NULL',
                'caixa_id' => 'INT(11) NULL DEFAULT NULL',
                'bandeira_cartao' => 'VARCHAR(40) NULL DEFAULT NULL',
                'data_repasse_prevista' => 'DATE NULL DEFAULT NULL',
                'conciliado' => 'TINYINT(1) NOT NULL DEFAULT 0',
            ];
            foreach ($cols as $col => $def) {
                if (! $this->db->field_exists($col, 'lancamentos')) {
                    $this->db->query("ALTER TABLE `lancamentos` ADD COLUMN `{$col}` {$def}");
                    $changed = true;
                }
            }
        }

        if ($changed) {
            $this->db->data_cache = [];
        }

        $this->seedContasPadrao();
        $this->seedTaxasPadrao();

        self::$schemaChecked[$dbKey] = true;
    }

    private function seedContasPadrao(): void
    {
        if (! $this->db->table_exists('financeiro_contas')) {
            return;
        }
        if ((int) $this->db->count_all('financeiro_contas') > 0) {
            return;
        }
        $hoje = date('Y-m-d');
        $defaults = [
            ['nome' => 'Caixa Balcão', 'tipo' => 'caixa', 'cor' => '#16a34a', 'padrao' => 1, 'observacoes' => 'Gaveta e troco do PDV'],
            ['nome' => 'Conta PJ', 'tipo' => 'banco', 'cor' => '#2563eb', 'padrao' => 0, 'observacoes' => 'Conta bancária principal da loja'],
            ['nome' => 'Maquininha / Cartões', 'tipo' => 'maquininha', 'cor' => '#7c3aed', 'padrao' => 0, 'observacoes' => 'Recebimentos de débito e crédito'],
        ];
        foreach ($defaults as $d) {
            $this->db->insert('financeiro_contas', [
                'nome' => $d['nome'],
                'tipo' => $d['tipo'],
                'saldo_inicial' => 0.00,
                'data_saldo_inicial' => $hoje,
                'cor' => $d['cor'],
                'padrao' => $d['padrao'],
                'ativo' => 1,
                'observacoes' => $d['observacoes'],
            ]);
        }
    }

    private function seedTaxasPadrao(): void
    {
        if (! $this->db->table_exists('financeiro_taxas_pagamento')) {
            return;
        }
        if ((int) $this->db->count_all('financeiro_taxas_pagamento') > 0) {
            return;
        }

        $cfgRaw = [];
        if ($this->db->table_exists('configuracoes')) {
            $row = $this->db->select('valor')->where('config', 'maquininha_taxas_json')->limit(1)->get('configuracoes')->row();
            if ($row && ! empty($row->valor)) {
                $dec = json_decode((string) $row->valor, true);
                if (is_array($dec)) {
                    $cfgRaw = $dec;
                }
            }
        }

        $contaMaq = $this->db->select('id')->where('tipo', 'maquininha')->where('ativo', 1)->limit(1)->get('financeiro_contas')->row();
        $contaPj = $this->db->select('id')->where('tipo', 'banco')->where('ativo', 1)->limit(1)->get('financeiro_contas')->row();
        $idMaq = $contaMaq ? (int) $contaMaq->id : null;
        $idPj = $contaPj ? (int) $contaPj->id : null;

        $pixPct = isset($cfgRaw['pix']) ? round(max(0.0, min(99.99, (float) $cfgRaw['pix'])), 2) : 0.00;
        $debPct = isset($cfgRaw['debito']) ? round(max(0.0, min(99.99, (float) $cfgRaw['debito'])), 2) : 0.00;

        $this->db->insert('financeiro_taxas_pagamento', [
            'forma' => 'pix',
            'bandeira' => 'todas',
            'parcelas' => 1,
            'taxa_pct' => $pixPct,
            'prazo_dias' => 0,
            'conta_destino_id' => $idPj,
            'ativo' => 1,
        ]);
        $this->db->insert('financeiro_taxas_pagamento', [
            'forma' => 'debito',
            'bandeira' => 'todas',
            'parcelas' => 1,
            'taxa_pct' => $debPct,
            'prazo_dias' => 1,
            'conta_destino_id' => $idMaq,
            'ativo' => 1,
        ]);
        for ($i = 1; $i <= 12; $i++) {
            $pct = 0.00;
            if (isset($cfgRaw['credito'][$i])) {
                $pct = round(max(0.0, min(99.99, (float) $cfgRaw['credito'][$i])), 2);
            } elseif (isset($cfgRaw['credito'][(string) $i])) {
                $pct = round(max(0.0, min(99.99, (float) $cfgRaw['credito'][(string) $i])), 2);
            }
            $this->db->insert('financeiro_taxas_pagamento', [
                'forma' => 'credito',
                'bandeira' => 'todas',
                'parcelas' => $i,
                'taxa_pct' => $pct,
                'prazo_dias' => 30,
                'conta_destino_id' => $idMaq,
                'ativo' => 1,
            ]);
        }
    }

    // ==================== HELPERS ====================

    public static function parseMoney($v): float
    {
        if ($v === null || $v === '') {
            return 0.0;
        }
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $s = trim((string) $v);
        $s = preg_replace('/[^0-9,.\-]/', '', $s);
        if ($s === '' || $s === '-') {
            return 0.0;
        }
        if (strpos($s, ',') !== false && strpos($s, '.') !== false) {
            $lastComma = strrpos($s, ',');
            $lastDot = strrpos($s, '.');
            if ($lastComma > $lastDot) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif (strpos($s, ',') !== false) {
            $s = str_replace(',', '.', $s);
        }

        return is_numeric($s) ? (float) $s : 0.0;
    }

    public static function parseDate(?string $v, ?string $fallback = null): string
    {
        $fallback = $fallback ?: date('Y-m-d');
        $v = trim((string) $v);
        if ($v === '') {
            return $fallback;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return $v;
        }
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $v, $m)) {
            if (checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                return "{$m[3]}-{$m[2]}-{$m[1]}";
            }
        }

        return $fallback;
    }

    public static function limparTexto($v, int $maxLen = 255): string
    {
        $s = trim(strip_tags(html_entity_decode((string) ($v ?? ''), ENT_QUOTES, 'UTF-8')));
        if (function_exists('mb_substr')) {
            return mb_substr($s, 0, $maxLen, 'UTF-8');
        }

        return substr($s, 0, $maxLen);
    }

    public static function bucketFormaPagamento(string $forma): string
    {
        $f = mb_strtolower(trim($forma), 'UTF-8');
        $norm = strtr($f, [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a',
            'é' => 'e', 'ê' => 'e', 'í' => 'i',
            'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c',
        ]);
        if ($norm === '' || strpos($norm, 'dinheiro') !== false || strpos($norm, 'especie') !== false) {
            return 'dinheiro';
        }
        if (strpos($norm, 'pix') !== false) {
            return 'pix';
        }
        if (strpos($norm, 'debito') !== false) {
            return 'debito';
        }
        if (strpos($norm, 'credito') !== false && strpos($norm, 'cliente') === false) {
            return 'credito';
        }

        return 'outros';
    }

    public function getConfigValor(string $chave, string $default = ''): string
    {
        if (! $this->db->table_exists('configuracoes')) {
            return $default;
        }
        $row = $this->db->select('valor')->where('config', $chave)->limit(1)->get('configuracoes')->row();

        return $row ? (string) $row->valor : $default;
    }

    public function setConfigValor(string $chave, string $valor): void
    {
        if (! $this->db->table_exists('configuracoes')) {
            return;
        }
        $row = $this->db->select('idConfig')->where('config', $chave)->limit(1)->get('configuracoes')->row();
        if ($row) {
            $this->db->where('idConfig', (int) $row->idConfig)->update('configuracoes', ['valor' => $valor]);
        } else {
            $this->db->insert('configuracoes', ['config' => $chave, 'valor' => $valor]);
        }
    }

    // ==================== 4.2 CONTAS BANCÁRIAS / CARTEIRAS ====================

    public function listarContasAtivas(): array
    {
        $rows = $this->db->where('ativo', 1)
            ->order_by('padrao', 'DESC')
            ->order_by('nome', 'ASC')
            ->get('financeiro_contas')
            ->result_array();

        return array_map(static function ($r) {
            $r['id'] = (int) $r['id'];
            $r['saldo_inicial'] = (float) $r['saldo_inicial'];
            $r['padrao'] = (int) $r['padrao'];
            $r['ativo'] = (int) $r['ativo'];

            return $r;
        }, $rows);
    }

    public function obterContaPadraoId(): ?int
    {
        $row = $this->db->select('id')
            ->where('ativo', 1)
            ->order_by('padrao', 'DESC')
            ->order_by('id', 'ASC')
            ->limit(1)
            ->get('financeiro_contas')
            ->row();

        return $row ? (int) $row->id : null;
    }

    public function listarContasComSaldo(bool $incluirInativas = false): array
    {
        if (! $incluirInativas) {
            $this->db->where('ativo', 1);
        }
        $contas = $this->db->order_by('ativo', 'DESC')
            ->order_by('padrao', 'DESC')
            ->order_by('nome', 'ASC')
            ->get('financeiro_contas')
            ->result_array();

        if (empty($contas)) {
            return [];
        }

        $hasTaxa = $this->db->field_exists('taxa_maquininha_valor', 'lancamentos');
        $hasStatusTitulo = $this->db->field_exists('status_titulo', 'lancamentos');
        $condCancel = $hasStatusTitulo ? " AND COALESCE(status_titulo, 'aberto') != 'cancelado'" : '';
        $exprRecLiq = $hasTaxa
            ? 'GREATEST(0, (CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto ELSE valor END) - COALESCE(taxa_maquininha_valor, 0))'
            : '(CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto ELSE valor END)';
        $exprDespLiq = '(CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto ELSE valor END)';

        $result = [];
        foreach ($contas as $c) {
            $cid = (int) $c['id'];
            $dataBase = $c['data_saldo_inicial'] ?: '2000-01-01';
            $saldoIni = round((float) $c['saldo_inicial'], 2);

            $recRow = $this->db->query(
                "SELECT COALESCE(SUM({$exprRecLiq}), 0) AS total
                 FROM lancamentos
                 WHERE conta_id = ?
                   AND tipo = 'receita'
                   AND baixado = 1
                   AND COALESCE(data_pagamento, data_vencimento) >= ?{$condCancel}",
                [$cid, $dataBase]
            )->row_array() ?: [];

            $despRow = $this->db->query(
                "SELECT COALESCE(SUM({$exprDespLiq}), 0) AS total
                 FROM lancamentos
                 WHERE conta_id = ?
                   AND tipo = 'despesa'
                   AND baixado = 1
                   AND COALESCE(cliente_fornecedor, '') != 'Custo Automático'
                   AND COALESCE(data_pagamento, data_vencimento) >= ?{$condCancel}",
                [$cid, $dataBase]
            )->row_array() ?: [];

            $tEnt = $this->db->query(
                "SELECT COALESCE(SUM(valor), 0) AS total
                 FROM financeiro_transferencias
                 WHERE conta_destino_id = ? AND data_transferencia >= ?",
                [$cid, $dataBase]
            )->row_array() ?: [];

            $tSai = $this->db->query(
                "SELECT COALESCE(SUM(valor), 0) AS total
                 FROM financeiro_transferencias
                 WHERE conta_origem_id = ? AND data_transferencia >= ?",
                [$cid, $dataBase]
            )->row_array() ?: [];

            $entradas = round((float) ($recRow['total'] ?? 0) + (float) ($tEnt['total'] ?? 0), 2);
            $saidas = round((float) ($despRow['total'] ?? 0) + (float) ($tSai['total'] ?? 0), 2);
            $saldoAtual = round($saldoIni + $entradas - $saidas, 2);

            $result[] = [
                'id' => $cid,
                'nome' => html_entity_decode((string) $c['nome'], ENT_QUOTES, 'UTF-8'),
                'tipo' => (string) $c['tipo'],
                'tipo_label' => self::TIPOS_CONTA[$c['tipo']] ?? 'Conta',
                'banco_nome' => html_entity_decode((string) ($c['banco_nome'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'agencia' => (string) ($c['agencia'] ?? ''),
                'numero_conta' => (string) ($c['numero_conta'] ?? ''),
                'saldo_inicial' => $saldoIni,
                'data_saldo_inicial' => $dataBase,
                'cor' => (string) ($c['cor'] ?: '#2563eb'),
                'padrao' => (int) $c['padrao'],
                'ativo' => (int) $c['ativo'],
                'observacoes' => html_entity_decode((string) ($c['observacoes'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'total_entradas' => $entradas,
                'total_saidas' => $saidas,
                'saldo_atual' => $saldoAtual,
            ];
        }

        return $result;
    }

    public function contarLancamentosSemConta(): int
    {
        if (! $this->db->table_exists('lancamentos')) {
            return 0;
        }
        $row = $this->db->query(
            "SELECT COUNT(*) AS qtd FROM lancamentos
             WHERE baixado = 1 AND (conta_id IS NULL OR conta_id = 0)
               AND COALESCE(cliente_fornecedor, '') != 'Custo Automático'"
        )->row_array();

        return (int) ($row['qtd'] ?? 0);
    }

    public function salvarConta(array $dados): array
    {
        $id = (int) ($dados['id'] ?? 0);
        $nome = self::limparTexto($dados['nome'] ?? '', 120);
        if (mb_strlen($nome, 'UTF-8') < 2) {
            return ['ok' => false, 'message' => 'Informe um nome válido para a conta.'];
        }
        $tipo = (string) ($dados['tipo'] ?? 'banco');
        if (! array_key_exists($tipo, self::TIPOS_CONTA)) {
            $tipo = 'banco';
        }
        $cor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($dados['cor'] ?? '')) ? (string) $dados['cor'] : '#2563eb';
        $padrao = ! empty($dados['padrao']) ? 1 : 0;
        $ativo = isset($dados['ativo']) ? (! empty($dados['ativo']) ? 1 : 0) : 1;

        $payload = [
            'nome' => $nome,
            'tipo' => $tipo,
            'banco_nome' => self::limparTexto($dados['banco_nome'] ?? '', 100) ?: null,
            'agencia' => self::limparTexto($dados['agencia'] ?? '', 20) ?: null,
            'numero_conta' => self::limparTexto($dados['numero_conta'] ?? '', 30) ?: null,
            'saldo_inicial' => number_format(self::parseMoney($dados['saldo_inicial'] ?? 0), 2, '.', ''),
            'data_saldo_inicial' => self::parseDate($dados['data_saldo_inicial'] ?? date('Y-m-d')),
            'cor' => $cor,
            'padrao' => $padrao,
            'ativo' => $ativo,
            'observacoes' => self::limparTexto($dados['observacoes'] ?? '', 255) ?: null,
        ];

        $this->db->trans_start();
        if ($padrao === 1) {
            $this->db->update('financeiro_contas', ['padrao' => 0]);
        }
        if ($id > 0) {
            $this->db->where('id', $id)->update('financeiro_contas', $payload);
        } else {
            $this->db->insert('financeiro_contas', $payload);
            $id = (int) $this->db->insert_id();
        }
        $this->db->trans_complete();

        if (! $this->db->trans_status()) {
            return ['ok' => false, 'message' => 'Erro ao salvar conta bancária.'];
        }

        return ['ok' => true, 'id' => $id, 'message' => 'Conta salva com sucesso.'];
    }

    public function excluirConta(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'message' => 'Conta inválida.'];
        }
        $emUsoLanc = (int) $this->db->where('conta_id', $id)->count_all_results('lancamentos');
        $emUsoTransf = (int) $this->db->group_start()->where('conta_origem_id', $id)->or_where('conta_destino_id', $id)->group_end()->count_all_results('financeiro_transferencias');
        $emUsoConc = (int) $this->db->where('conta_id', $id)->count_all_results('financeiro_conciliacoes');
        if ($emUsoLanc > 0 || $emUsoTransf > 0 || $emUsoConc > 0) {
            $this->db->where('id', $id)->update('financeiro_contas', ['ativo' => 0, 'padrao' => 0]);

            return ['ok' => true, 'inativada' => true, 'message' => 'Conta possui histórico e foi desativada para preservar o extrato.'];
        }
        $this->db->where('id', $id)->delete('financeiro_contas');

        return ['ok' => true, 'message' => 'Conta excluída com sucesso.'];
    }

    public function obterExtratoConta(int $contaId, int $limite = 150): array
    {
        $conta = $this->db->where('id', $contaId)->limit(1)->get('financeiro_contas')->row_array();
        if (! $conta) {
            return ['ok' => false, 'message' => 'Conta não encontrada.'];
        }
        $dataBase = $conta['data_saldo_inicial'] ?: '2000-01-01';
        $saldoIni = round((float) $conta['saldo_inicial'], 2);

        $hasTaxa = $this->db->field_exists('taxa_maquininha_valor', 'lancamentos');
        $hasStatusTitulo = $this->db->field_exists('status_titulo', 'lancamentos');
        $condCancel = $hasStatusTitulo ? " AND COALESCE(l.status_titulo, 'aberto') != 'cancelado'" : '';
        $exprRec = $hasTaxa
            ? 'GREATEST(0, (CASE WHEN COALESCE(l.valor_desconto, 0) > 0 THEN l.valor_desconto ELSE l.valor END) - COALESCE(l.taxa_maquininha_valor, 0))'
            : '(CASE WHEN COALESCE(l.valor_desconto, 0) > 0 THEN l.valor_desconto ELSE l.valor END)';

        $lancs = $this->db->query(
            "SELECT l.idLancamentos AS ref_id,
                    COALESCE(l.data_pagamento, l.data_vencimento) AS data_mov,
                    l.descricao,
                    l.tipo,
                    l.forma_pgto,
                    l.cliente_fornecedor,
                    CASE WHEN l.tipo = 'receita' THEN {$exprRec}
                         ELSE (CASE WHEN COALESCE(l.valor_desconto, 0) > 0 THEN l.valor_desconto ELSE l.valor END)
                    END AS valor,
                    l.conciliado
             FROM lancamentos l
             WHERE l.conta_id = ?
               AND l.baixado = 1
               AND COALESCE(l.cliente_fornecedor, '') != 'Custo Automático'
               AND COALESCE(l.data_pagamento, l.data_vencimento) >= ?{$condCancel}
             ORDER BY data_mov ASC, l.idLancamentos ASC",
            [$contaId, $dataBase]
        )->result_array();

        $transfs = $this->db->query(
            "SELECT t.*, co.nome AS origem_nome, cd.nome AS destino_nome
             FROM financeiro_transferencias t
             LEFT JOIN financeiro_contas co ON co.id = t.conta_origem_id
             LEFT JOIN financeiro_contas cd ON cd.id = t.conta_destino_id
             WHERE (t.conta_origem_id = ? OR t.conta_destino_id = ?)
               AND t.data_transferencia >= ?
             ORDER BY t.data_transferencia ASC, t.id ASC",
            [$contaId, $contaId, $dataBase]
        )->result_array();

        $movs = [];
        foreach ($lancs as $l) {
            $isEnt = strtolower((string) $l['tipo']) === 'receita';
            $movs[] = [
                'data' => (string) $l['data_mov'],
                'origem' => 'lancamento',
                'ref_id' => (int) $l['ref_id'],
                'descricao' => html_entity_decode((string) $l['descricao'], ENT_QUOTES, 'UTF-8'),
                'detalhe' => trim(html_entity_decode((string) ($l['cliente_fornecedor'] ?? ''), ENT_QUOTES, 'UTF-8') . ' ' . ($l['forma_pgto'] ?? '')),
                'direcao' => $isEnt ? 'entrada' : 'saida',
                'valor' => round((float) $l['valor'], 2),
                'conciliado' => ! empty($l['conciliado']),
                'sort_key' => $l['data_mov'] . '_1_' . str_pad((string) $l['ref_id'], 10, '0', STR_PAD_LEFT),
            ];
        }
        foreach ($transfs as $t) {
            $isEnt = (int) $t['conta_destino_id'] === $contaId;
            $movs[] = [
                'data' => (string) $t['data_transferencia'],
                'origem' => 'transferencia',
                'ref_id' => (int) $t['id'],
                'descricao' => html_entity_decode((string) $t['descricao'], ENT_QUOTES, 'UTF-8'),
                'detalhe' => $isEnt
                    ? 'Transferência de ' . html_entity_decode((string) ($t['origem_nome'] ?? 'Conta'), ENT_QUOTES, 'UTF-8')
                    : 'Transferência para ' . html_entity_decode((string) ($t['destino_nome'] ?? 'Conta'), ENT_QUOTES, 'UTF-8'),
                'direcao' => $isEnt ? 'entrada' : 'saida',
                'valor' => round((float) $t['valor'], 2),
                'conciliado' => false,
                'sort_key' => $t['data_transferencia'] . '_2_' . str_pad((string) $t['id'], 10, '0', STR_PAD_LEFT),
            ];
        }

        usort($movs, static function ($a, $b) {
            return strcmp($a['sort_key'], $b['sort_key']);
        });

        $saldo = $saldoIni;
        foreach ($movs as &$m) {
            $saldo = round($saldo + ($m['direcao'] === 'entrada' ? $m['valor'] : -$m['valor']), 2);
            $m['saldo_apos'] = $saldo;
            unset($m['sort_key']);
        }
        unset($m);

        $movsDesc = array_reverse($movs);
        if (count($movsDesc) > $limite) {
            $movsDesc = array_slice($movsDesc, 0, $limite);
        }

        return [
            'ok' => true,
            'conta' => [
                'id' => $contaId,
                'nome' => html_entity_decode((string) $conta['nome'], ENT_QUOTES, 'UTF-8'),
                'saldo_inicial' => $saldoIni,
                'data_saldo_inicial' => $dataBase,
                'saldo_atual' => $saldo,
            ],
            'movimentacoes' => $movsDesc,
        ];
    }

    public function listarTransferencias(int $limite = 40): array
    {
        $rows = $this->db->query(
            "SELECT t.*, co.nome AS origem_nome, co.cor AS origem_cor,
                    cd.nome AS destino_nome, cd.cor AS destino_cor,
                    u.nome AS usuario_nome
             FROM financeiro_transferencias t
             LEFT JOIN financeiro_contas co ON co.id = t.conta_origem_id
             LEFT JOIN financeiro_contas cd ON cd.id = t.conta_destino_id
             LEFT JOIN usuarios u ON u.idUsuarios = t.usuarios_id
             ORDER BY t.data_transferencia DESC, t.id DESC
             LIMIT " . max(1, min(200, $limite))
        )->result_array();

        return array_map(static function ($r) {
            $r['id'] = (int) $r['id'];
            $r['conta_origem_id'] = (int) $r['conta_origem_id'];
            $r['conta_destino_id'] = (int) $r['conta_destino_id'];
            $r['valor'] = round((float) $r['valor'], 2);
            $r['descricao'] = html_entity_decode((string) $r['descricao'], ENT_QUOTES, 'UTF-8');
            $r['origem_nome'] = html_entity_decode((string) ($r['origem_nome'] ?? ''), ENT_QUOTES, 'UTF-8');
            $r['destino_nome'] = html_entity_decode((string) ($r['destino_nome'] ?? ''), ENT_QUOTES, 'UTF-8');

            return $r;
        }, $rows);
    }

    public function criarTransferencia(array $dados, int $usuarioId): array
    {
        $origem = (int) ($dados['conta_origem_id'] ?? 0);
        $destino = (int) ($dados['conta_destino_id'] ?? 0);
        $valor = round(self::parseMoney($dados['valor'] ?? 0), 2);
        $data = self::parseDate($dados['data_transferencia'] ?? date('Y-m-d'));
        $descricao = self::limparTexto($dados['descricao'] ?? '', 200);
        $obs = self::limparTexto($dados['observacoes'] ?? '', 255);

        if ($origem <= 0 || $destino <= 0) {
            return ['ok' => false, 'message' => 'Selecione a conta de origem e a conta de destino.'];
        }
        if ($origem === $destino) {
            return ['ok' => false, 'message' => 'A conta de destino precisa ser diferente da origem.'];
        }
        if ($valor <= 0) {
            return ['ok' => false, 'message' => 'Informe um valor maior que zero.'];
        }

        $cOrig = $this->db->where('id', $origem)->where('ativo', 1)->limit(1)->get('financeiro_contas')->row();
        $cDest = $this->db->where('id', $destino)->where('ativo', 1)->limit(1)->get('financeiro_contas')->row();
        if (! $cOrig || ! $cDest) {
            return ['ok' => false, 'message' => 'Uma das contas selecionadas não existe ou está inativa.'];
        }

        if ($descricao === '') {
            $descricao = 'Transferência: ' . $cOrig->nome . ' → ' . $cDest->nome;
        }

        $this->db->insert('financeiro_transferencias', [
            'conta_origem_id' => $origem,
            'conta_destino_id' => $destino,
            'valor' => number_format($valor, 2, '.', ''),
            'data_transferencia' => $data,
            'descricao' => $descricao,
            'observacoes' => $obs ?: null,
            'usuarios_id' => $usuarioId > 0 ? $usuarioId : null,
        ]);
        $id = (int) $this->db->insert_id();

        return [
            'ok' => true,
            'id' => $id,
            'message' => 'Transferência registrada sem afetar o DRE.',
        ];
    }

    public function excluirTransferencia(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'message' => 'Transferência inválida.'];
        }
        $this->db->where('id', $id)->delete('financeiro_transferencias');

        return ['ok' => true, 'message' => 'Transferência removida com sucesso.'];
    }

    // ==================== 4.3 TAXAS DE MAQUININHA / BANDEIRAS ====================

    public function listarTaxas(string $bandeira = 'todas'): array
    {
        if (! array_key_exists($bandeira, self::BANDEIRAS)) {
            $bandeira = 'todas';
        }
        $rows = $this->db->where('bandeira', $bandeira)
            ->order_by("FIELD(forma, 'pix', 'debito', 'credito')", '', false)
            ->order_by('parcelas', 'ASC')
            ->get('financeiro_taxas_pagamento')
            ->result_array();

        $map = [];
        foreach ($rows as $r) {
            $key = $r['forma'] . ':' . (int) $r['parcelas'];
            $map[$key] = [
                'forma' => (string) $r['forma'],
                'bandeira' => $bandeira,
                'parcelas' => (int) $r['parcelas'],
                'taxa_pct' => round((float) $r['taxa_pct'], 2),
                'prazo_dias' => (int) $r['prazo_dias'],
                'conta_destino_id' => $r['conta_destino_id'] ? (int) $r['conta_destino_id'] : null,
                'ativo' => (int) $r['ativo'],
            ];
        }

        $out = [];
        $out[] = $map['pix:1'] ?? ['forma' => 'pix', 'bandeira' => $bandeira, 'parcelas' => 1, 'taxa_pct' => 0.0, 'prazo_dias' => 0, 'conta_destino_id' => null, 'ativo' => 1];
        $out[] = $map['debito:1'] ?? ['forma' => 'debito', 'bandeira' => $bandeira, 'parcelas' => 1, 'taxa_pct' => 0.0, 'prazo_dias' => 1, 'conta_destino_id' => null, 'ativo' => 1];
        for ($i = 1; $i <= 12; $i++) {
            $out[] = $map['credito:' . $i] ?? ['forma' => 'credito', 'bandeira' => $bandeira, 'parcelas' => $i, 'taxa_pct' => 0.0, 'prazo_dias' => 30, 'conta_destino_id' => null, 'ativo' => 1];
        }

        return [
            'ativo' => $this->getConfigValor('maquininha_taxas_ativo', '1') === '1',
            'bandeira' => $bandeira,
            'bandeiras' => self::BANDEIRAS,
            'itens' => $out,
        ];
    }

    public function salvarTaxasLote(string $bandeira, array $itens, ?bool $ativo = null): array
    {
        if (! array_key_exists($bandeira, self::BANDEIRAS)) {
            $bandeira = 'todas';
        }
        $this->db->trans_start();
        if ($ativo !== null) {
            $this->setConfigValor('maquininha_taxas_ativo', $ativo ? '1' : '0');
        }

        foreach ($itens as $it) {
            $forma = (string) ($it['forma'] ?? '');
            if (! in_array($forma, ['pix', 'debito', 'credito'], true)) {
                continue;
            }
            $parcelas = $forma === 'credito' ? max(1, min(12, (int) ($it['parcelas'] ?? 1))) : 1;
            $taxaPct = round(max(0.0, min(99.99, self::parseMoney($it['taxa_pct'] ?? 0))), 2);
            $prazoDias = max(0, min(365, (int) ($it['prazo_dias'] ?? ($forma === 'pix' ? 0 : ($forma === 'debito' ? 1 : 30)))));
            $contaDestinoId = ! empty($it['conta_destino_id']) ? (int) $it['conta_destino_id'] : null;

            $existe = $this->db->select('id')
                ->where('forma', $forma)
                ->where('bandeira', $bandeira)
                ->where('parcelas', $parcelas)
                ->limit(1)
                ->get('financeiro_taxas_pagamento')
                ->row();

            $payload = [
                'taxa_pct' => number_format($taxaPct, 2, '.', ''),
                'prazo_dias' => $prazoDias,
                'conta_destino_id' => $contaDestinoId,
                'ativo' => 1,
            ];
            if ($existe) {
                $this->db->where('id', (int) $existe->id)->update('financeiro_taxas_pagamento', $payload);
            } else {
                $payload['forma'] = $forma;
                $payload['bandeira'] = $bandeira;
                $payload['parcelas'] = $parcelas;
                $this->db->insert('financeiro_taxas_pagamento', $payload);
            }
        }

        // Mantém sincronia retrocompatível com configuracoes.maquininha_taxas_json
        if ($bandeira === 'todas') {
            $this->sincronizarTaxasConfiguracoes();
        }

        $this->db->trans_complete();
        if (! $this->db->trans_status()) {
            return ['ok' => false, 'message' => 'Erro ao salvar taxas da maquininha.'];
        }

        return ['ok' => true, 'message' => 'Taxas atualizadas com sucesso.'];
    }

    private function sincronizarTaxasConfiguracoes(): void
    {
        $rows = $this->db->where('bandeira', 'todas')->get('financeiro_taxas_pagamento')->result_array();
        $json = [
            'pix' => 0.0,
            'debito' => 0.0,
            'credito' => array_fill(1, 12, 0.0),
        ];
        foreach ($rows as $r) {
            if ($r['forma'] === 'pix') {
                $json['pix'] = round((float) $r['taxa_pct'], 2);
            } elseif ($r['forma'] === 'debito') {
                $json['debito'] = round((float) $r['taxa_pct'], 2);
            } elseif ($r['forma'] === 'credito') {
                $p = max(1, min(12, (int) $r['parcelas']));
                $json['credito'][$p] = round((float) $r['taxa_pct'], 2);
            }
        }
        $this->setConfigValor('maquininha_taxas_json', json_encode($json, JSON_UNESCAPED_UNICODE));
    }

    // ==================== 4.1 CAIXA POR TURNO PDV ====================

    public function exigirCaixaAbertoAtivo(): bool
    {
        return $this->getConfigValor('pdv_exigir_caixa_aberto', '0') === '1';
    }

    /**
     * Retorna dados públicos do caixa aberto (SEM revelar valores esperados para preservar conferência cega).
     */
    public function obterCaixaAberto(int $operadorId): ?array
    {
        $row = $this->db->where('operador_id', $operadorId)
            ->where('status', 'aberto')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('pdv_caixas')
            ->row_array();

        if (! $row) {
            return null;
        }

        $movs = $this->db->where('caixa_id', (int) $row['id'])
            ->order_by('id', 'DESC')
            ->get('pdv_caixa_movimentacoes')
            ->result_array();

        $contaNome = '';
        if (! empty($row['conta_id'])) {
            $c = $this->db->select('nome')->where('id', (int) $row['conta_id'])->limit(1)->get('financeiro_contas')->row();
            $contaNome = $c ? html_entity_decode((string) $c->nome, ENT_QUOTES, 'UTF-8') : '';
        }

        return [
            'id' => (int) $row['id'],
            'operador_id' => (int) $row['operador_id'],
            'operador_nome' => html_entity_decode((string) $row['operador_nome'], ENT_QUOTES, 'UTF-8'),
            'conta_id' => $row['conta_id'] ? (int) $row['conta_id'] : null,
            'conta_nome' => $contaNome,
            'status' => 'aberto',
            'aberto_em' => (string) $row['aberto_em'],
            'saldo_abertura' => round((float) $row['saldo_abertura'], 2),
            'total_suprimentos' => round((float) $row['total_suprimentos'], 2),
            'total_sangrias' => round((float) $row['total_sangrias'], 2),
            'observacao_abertura' => html_entity_decode((string) ($row['observacao_abertura'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'movimentacoes' => array_map(static function ($m) {
                return [
                    'id' => (int) $m['id'],
                    'tipo' => (string) $m['tipo'],
                    'valor' => round((float) $m['valor'], 2),
                    'forma_pgto' => (string) $m['forma_pgto'],
                    'motivo' => html_entity_decode((string) $m['motivo'], ENT_QUOTES, 'UTF-8'),
                    'usuario_nome' => html_entity_decode((string) $m['usuario_nome'], ENT_QUOTES, 'UTF-8'),
                    'criado_em' => (string) $m['criado_em'],
                ];
            }, $movs),
        ];
    }

    public function abrirCaixa(int $operadorId, string $operadorNome, float $fundoTroco, ?int $contaId = null, string $obs = ''): array
    {
        if ($operadorId <= 0) {
            return ['ok' => false, 'message' => 'Operador inválido.'];
        }
        if ($this->obterCaixaAberto($operadorId) !== null) {
            return ['ok' => false, 'message' => 'Já existe um turno de caixa aberto para este operador.'];
        }
        $fundoTroco = round(max(0.0, $fundoTroco), 2);
        if (! $contaId) {
            $rowCx = $this->db->select('id')->where('tipo', 'caixa')->where('ativo', 1)->limit(1)->get('financeiro_contas')->row();
            $contaId = $rowCx ? (int) $rowCx->id : $this->obterContaPadraoId();
        }

        $this->db->insert('pdv_caixas', [
            'operador_id' => $operadorId,
            'operador_nome' => self::limparTexto($operadorNome, 120) ?: 'Operador',
            'conta_id' => $contaId ?: null,
            'status' => 'aberto',
            'aberto_em' => date('Y-m-d H:i:s'),
            'saldo_abertura' => number_format($fundoTroco, 2, '.', ''),
            'observacao_abertura' => self::limparTexto($obs, 255) ?: null,
        ]);
        $id = (int) $this->db->insert_id();

        return [
            'ok' => true,
            'caixa' => $this->obterCaixaAberto($operadorId),
            'message' => 'Caixa #' . $id . ' aberto com sucesso.',
        ];
    }

    public function registrarMovimentacaoCaixa(int $caixaId, string $tipo, float $valor, string $motivo, string $formaPgto, int $uid, string $uNome): array
    {
        $caixa = $this->db->where('id', $caixaId)->limit(1)->get('pdv_caixas')->row_array();
        if (! $caixa || $caixa['status'] !== 'aberto') {
            return ['ok' => false, 'message' => 'Turno de caixa não está aberto.'];
        }
        if (! in_array($tipo, ['sangria', 'suprimento'], true)) {
            return ['ok' => false, 'message' => 'Tipo de movimentação inválido.'];
        }
        $valor = round($valor, 2);
        if ($valor <= 0) {
            return ['ok' => false, 'message' => 'Informe um valor maior que zero.'];
        }
        $motivoClean = self::limparTexto($motivo, 255);
        if (mb_strlen($motivoClean, 'UTF-8') < 3) {
            return ['ok' => false, 'message' => 'O motivo da ' . $tipo . ' é obrigatório.'];
        }
        $formaClean = self::limparTexto($formaPgto, 40) ?: 'Dinheiro';

        $this->db->trans_start();
        $this->db->insert('pdv_caixa_movimentacoes', [
            'caixa_id' => $caixaId,
            'tipo' => $tipo,
            'valor' => number_format($valor, 2, '.', ''),
            'forma_pgto' => $formaClean,
            'motivo' => $motivoClean,
            'usuarios_id' => $uid,
            'usuario_nome' => self::limparTexto($uNome, 120) ?: 'Operador',
        ]);
        $col = $tipo === 'suprimento' ? 'total_suprimentos' : 'total_sangrias';
        $this->db->query("UPDATE pdv_caixas SET {$col} = {$col} + ? WHERE id = ?", [number_format($valor, 2, '.', ''), $caixaId]);
        $this->db->trans_complete();

        if (! $this->db->trans_status()) {
            return ['ok' => false, 'message' => 'Falha ao registrar movimentação.'];
        }

        return [
            'ok' => true,
            'caixa' => $this->obterCaixaAberto((int) $caixa['operador_id']),
            'message' => ($tipo === 'sangria' ? 'Sangria' : 'Suprimento') . ' registrado com sucesso.',
        ];
    }

    public function fecharCaixaCego(int $caixaId, array $contadoPorForma, int $uid, string $uNome, string $obs = ''): array
    {
        $caixa = $this->db->where('id', $caixaId)->limit(1)->get('pdv_caixas')->row_array();
        if (! $caixa || $caixa['status'] !== 'aberto') {
            return ['ok' => false, 'message' => 'Turno de caixa não encontrado ou já fechado.'];
        }

        $buckets = ['dinheiro', 'pix', 'debito', 'credito', 'outros'];
        $esperado = array_fill_keys($buckets, 0.0);
        $esperado['fiado'] = 0.0;

        // Vendas do turno vinculadas explicitamente via caixa_id
        $lancs = $this->db->query(
            "SELECT forma_pgto, baixado,
                    (CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto ELSE valor END) AS valor_liq
             FROM lancamentos
             WHERE caixa_id = ?
               AND tipo = 'receita'
               AND COALESCE(cliente_fornecedor, '') != 'Custo Automático'",
            [$caixaId]
        )->result_array();

        $totalVendas = 0.0;
        foreach ($lancs as $l) {
            $val = round((float) $l['valor_liq'], 2);
            if ((int) $l['baixado'] === 1) {
                $b = self::bucketFormaPagamento((string) ($l['forma_pgto'] ?? ''));
                $esperado[$b] = round($esperado[$b] + $val, 2);
                $totalVendas = round($totalVendas + $val, 2);
            } else {
                $esperado['fiado'] = round($esperado['fiado'] + $val, 2);
            }
        }

        // Fundo de troco inicia a gaveta em dinheiro
        $esperado['dinheiro'] = round($esperado['dinheiro'] + (float) $caixa['saldo_abertura'], 2);

        // Suprimentos somam e sangrias subtraem
        $movs = $this->db->where('caixa_id', $caixaId)->get('pdv_caixa_movimentacoes')->result_array();
        foreach ($movs as $m) {
            $b = self::bucketFormaPagamento((string) ($m['forma_pgto'] ?? 'Dinheiro'));
            $v = round((float) $m['valor'], 2);
            if ($m['tipo'] === 'suprimento') {
                $esperado[$b] = round($esperado[$b] + $v, 2);
            } else {
                $esperado[$b] = round($esperado[$b] - $v, 2);
            }
        }

        $contado = [];
        $diferenca = [];
        $difTotal = 0.0;
        foreach ($buckets as $b) {
            $valContado = round(max(0.0, self::parseMoney($contadoPorForma[$b] ?? 0)), 2);
            $contado[$b] = $valContado;
            $diff = round($valContado - $esperado[$b], 2);
            $diferenca[$b] = $diff;
            $difTotal = round($difTotal + $diff, 2);
        }
        $contado['fiado'] = $esperado['fiado'];
        $diferenca['fiado'] = 0.0;

        $fechadoEm = date('Y-m-d H:i:s');
        $this->db->where('id', $caixaId)->update('pdv_caixas', [
            'status' => 'fechado',
            'fechado_em' => $fechadoEm,
            'fechado_por' => $uid,
            'fechado_por_nome' => self::limparTexto($uNome, 120) ?: 'Operador',
            'total_vendas_esperado' => number_format($totalVendas, 2, '.', ''),
            'saldo_esperado_json' => json_encode($esperado, JSON_UNESCAPED_UNICODE),
            'saldo_contado_json' => json_encode($contado, JSON_UNESCAPED_UNICODE),
            'diferenca_json' => json_encode($diferenca, JSON_UNESCAPED_UNICODE),
            'diferenca_total' => number_format($difTotal, 2, '.', ''),
            'observacao_fechamento' => self::limparTexto($obs, 1000) ?: null,
        ]);

        return [
            'ok' => true,
            'message' => $difTotal == 0.0
                ? 'Caixa fechado sem divergência.'
                : ($difTotal > 0 ? 'Caixa fechado com sobra de R$ ' . number_format($difTotal, 2, ',', '.') . '.' : 'Caixa fechado com quebra de R$ ' . number_format(abs($difTotal), 2, ',', '.') . '.'),
            'relatorio' => $this->obterComprovanteTurno($caixaId),
        ];
    }

    public function listarTurnos(int $limite = 40): array
    {
        $rows = $this->db->query(
            "SELECT pc.*, fc.nome AS conta_nome
             FROM pdv_caixas pc
             LEFT JOIN financeiro_contas fc ON fc.id = pc.conta_id
             ORDER BY pc.id DESC
             LIMIT " . max(1, min(200, $limite))
        )->result_array();

        return array_map(static function ($r) {
            return [
                'id' => (int) $r['id'],
                'operador_id' => (int) $r['operador_id'],
                'operador_nome' => html_entity_decode((string) $r['operador_nome'], ENT_QUOTES, 'UTF-8'),
                'conta_nome' => html_entity_decode((string) ($r['conta_nome'] ?? ''), ENT_QUOTES, 'UTF-8'),
                'status' => (string) $r['status'],
                'aberto_em' => (string) $r['aberto_em'],
                'fechado_em' => $r['fechado_em'] ? (string) $r['fechado_em'] : null,
                'saldo_abertura' => round((float) $r['saldo_abertura'], 2),
                'total_suprimentos' => round((float) $r['total_suprimentos'], 2),
                'total_sangrias' => round((float) $r['total_sangrias'], 2),
                'total_vendas_esperado' => $r['status'] === 'fechado' ? round((float) $r['total_vendas_esperado'], 2) : null,
                'diferenca_total' => $r['status'] === 'fechado' ? round((float) $r['diferenca_total'], 2) : null,
            ];
        }, $rows);
    }

    public function obterComprovanteTurno(int $caixaId): ?array
    {
        $r = $this->db->query(
            "SELECT pc.*, fc.nome AS conta_nome
             FROM pdv_caixas pc
             LEFT JOIN financeiro_contas fc ON fc.id = pc.conta_id
             WHERE pc.id = ? LIMIT 1",
            [$caixaId]
        )->row_array();
        if (! $r) {
            return null;
        }
        $movs = $this->db->where('caixa_id', $caixaId)->order_by('id', 'ASC')->get('pdv_caixa_movimentacoes')->result_array();

        return [
            'id' => (int) $r['id'],
            'status' => (string) $r['status'],
            'operador_nome' => html_entity_decode((string) $r['operador_nome'], ENT_QUOTES, 'UTF-8'),
            'fechado_por_nome' => html_entity_decode((string) ($r['fechado_por_nome'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'conta_nome' => html_entity_decode((string) ($r['conta_nome'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'aberto_em' => (string) $r['aberto_em'],
            'fechado_em' => $r['fechado_em'] ? (string) $r['fechado_em'] : null,
            'saldo_abertura' => round((float) $r['saldo_abertura'], 2),
            'total_suprimentos' => round((float) $r['total_suprimentos'], 2),
            'total_sangrias' => round((float) $r['total_sangrias'], 2),
            'total_vendas_esperado' => $r['status'] === 'fechado' ? round((float) $r['total_vendas_esperado'], 2) : null,
            'esperado' => $r['status'] === 'fechado' ? (json_decode((string) $r['saldo_esperado_json'], true) ?: []) : [],
            'contado' => $r['status'] === 'fechado' ? (json_decode((string) $r['saldo_contado_json'], true) ?: []) : [],
            'diferenca' => $r['status'] === 'fechado' ? (json_decode((string) $r['diferenca_json'], true) ?: []) : [],
            'diferenca_total' => $r['status'] === 'fechado' ? round((float) $r['diferenca_total'], 2) : null,
            'observacao_abertura' => html_entity_decode((string) ($r['observacao_abertura'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'observacao_fechamento' => html_entity_decode((string) ($r['observacao_fechamento'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'movimentacoes' => $movs,
        ];
    }

    // ==================== 4.4 CONCILIAÇÃO OFX / CSV + REGRAS ====================

    public function importarExtrato(int $contaId, string $conteudo, string $nomeArquivo, string $ext): array
    {
        $conta = $this->db->where('id', $contaId)->limit(1)->get('financeiro_contas')->row();
        if (! $conta) {
            return ['ok' => false, 'message' => 'Selecione uma conta bancária válida.'];
        }

        // Normaliza encoding para UTF-8
        if (! mb_check_encoding($conteudo, 'UTF-8')) {
            $conteudo = mb_convert_encoding($conteudo, 'UTF-8', 'Windows-1252, ISO-8859-1');
        }
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo);

        $ext = strtolower(trim($ext));
        $txs = $ext === 'ofx' ? $this->parseOfx($conteudo) : $this->parseCsv($conteudo);

        if (empty($txs)) {
            return ['ok' => false, 'message' => 'Nenhuma transação válida foi encontrada no arquivo.'];
        }

        $importados = 0;
        $duplicados = 0;
        $origem = self::limparTexto(basename($nomeArquivo), 160);

        foreach ($txs as $tx) {
            $valor = round(abs((float) $tx['valor']), 2);
            if ($valor <= 0) {
                continue;
            }
            $data = self::parseDate($tx['data'] ?? '', '');
            if ($data === '') {
                continue;
            }
            $tipo = ($tx['tipo'] ?? '') === 'credito' ? 'credito' : 'debito';
            $fitid = self::limparTexto($tx['fitid'] ?? '', 120);
            $desc = self::limparTexto($tx['descricao'] ?? 'Movimento bancário', 255);
            $doc = self::limparTexto($tx['documento'] ?? '', 80);

            $baseHash = $contaId . '|' . $data . '|' . $tipo . '|' . number_format($valor, 2, '.', '') . '|' . ($fitid !== '' ? $fitid : mb_strtolower($desc, 'UTF-8'));
            $txHash = hash('sha256', $baseHash);

            $existe = $this->db->select('id')->where('conta_id', $contaId)->where('tx_hash', $txHash)->limit(1)->get('financeiro_conciliacoes')->row();
            if ($existe) {
                $duplicados++;
                continue;
            }

            $this->db->insert('financeiro_conciliacoes', [
                'conta_id' => $contaId,
                'fitid' => $fitid ?: null,
                'tx_hash' => $txHash,
                'data_tx' => $data,
                'tipo' => $tipo,
                'valor' => number_format($valor, 2, '.', ''),
                'descricao' => $desc,
                'documento' => $doc ?: null,
                'origem_arquivo' => $origem ?: null,
                'status' => 'pendente',
            ]);
            $importados++;
        }

        return [
            'ok' => true,
            'importados' => $importados,
            'duplicados' => $duplicados,
            'total_lidas' => count($txs),
            'message' => $importados > 0
                ? "{$importados} transação(ões) importada(s)" . ($duplicados > 0 ? " ({$duplicados} duplicada(s) ignorada(s))." : '.')
                : "Nenhuma nova transação importada ({$duplicados} duplicada(s) já existente(s)).",
        ];
    }

    private function parseOfx(string $raw): array
    {
        $txs = [];
        if (! preg_match_all('/<STMTTRN>(.*?)(?:<\/STMTTRN>|(?=<STMTTRN>|<\/BANKTRANLIST>))/is', $raw, $blocks)) {
            return [];
        }
        foreach ($blocks[1] as $b) {
            $getTag = static function (string $tag) use ($b): string {
                if (preg_match('/<' . $tag . '>\s*([^<\r\n]+)/i', $b, $m)) {
                    return trim(strip_tags($m[1]));
                }

                return '';
            };

            $dtRaw = $getTag('DTPOSTED');
            $data = '';
            if (preg_match('/^(\d{4})(\d{2})(\d{2})/', $dtRaw, $dm)) {
                $data = "{$dm[1]}-{$dm[2]}-{$dm[3]}";
            }
            $amtRaw = $getTag('TRNAMT');
            if ($amtRaw === '' || $data === '') {
                continue;
            }
            $amt = self::parseMoney($amtRaw);
            if ($amt == 0.0) {
                continue;
            }
            $memo = $getTag('MEMO');
            $name = $getTag('NAME');
            $desc = trim($name . ($memo && $memo !== $name ? ($name ? ' - ' : '') . $memo : ''));
            if ($desc === '') {
                $desc = $getTag('TRNTYPE') ?: 'Lançamento OFX';
            }

            $txs[] = [
                'data' => $data,
                'tipo' => $amt >= 0 ? 'credito' : 'debito',
                'valor' => abs($amt),
                'fitid' => $getTag('FITID'),
                'documento' => $getTag('CHECKNUM') ?: $getTag('REFNUM'),
                'descricao' => $desc,
            ];
        }

        return $txs;
    }

    private function parseCsv(string $raw): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($raw));
        if (! $lines || count($lines) < 2) {
            return [];
        }
        $first = $lines[0];
        $delim = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';

        $header = array_map(static function ($h) {
            $h = mb_strtolower(trim($h, " \t\n\r\0\x0B\"'"), 'UTF-8');

            return strtr($h, ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);
        }, str_getcsv($first, $delim));

        $idxData = $idxDesc = $idxVal = $idxCred = $idxDeb = $idxDoc = $idxId = -1;
        foreach ($header as $i => $h) {
            if ($idxData === -1 && (strpos($h, 'data') !== false || $h === 'dt')) {
                $idxData = $i;
            } elseif ($idxDesc === -1 && (strpos($h, 'desc') !== false || strpos($h, 'hist') !== false || strpos($h, 'memo') !== false || strpos($h, 'lanc') !== false)) {
                $idxDesc = $i;
            } elseif ($idxCred === -1 && strpos($h, 'cred') !== false) {
                $idxCred = $i;
            } elseif ($idxDeb === -1 && strpos($h, 'deb') !== false) {
                $idxDeb = $i;
            } elseif ($idxVal === -1 && (strpos($h, 'valor') !== false || strpos($h, 'quantia') !== false || $h === 'amount')) {
                $idxVal = $i;
            } elseif ($idxDoc === -1 && (strpos($h, 'doc') !== false || strpos($h, 'num') !== false)) {
                $idxDoc = $i;
            } elseif ($idxId === -1 && (strpos($h, 'fitid') !== false || $h === 'id')) {
                $idxId = $i;
            }
        }

        $startIdx = ($idxData !== -1 && ($idxVal !== -1 || $idxCred !== -1 || $idxDeb !== -1)) ? 1 : 0;
        if ($startIdx === 0) {
            $idxData = 0;
            $idxDesc = 1;
            $idxVal = 2;
        }

        $txs = [];
        for ($i = $startIdx; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }
            $cols = str_getcsv($line, $delim);
            if (empty($cols[$idxData])) {
                continue;
            }
            $data = self::parseDate((string) $cols[$idxData], '');
            if ($data === '') {
                continue;
            }
            $amt = 0.0;
            if ($idxVal !== -1 && isset($cols[$idxVal]) && trim($cols[$idxVal]) !== '') {
                $amt = self::parseMoney($cols[$idxVal]);
            } elseif ($idxCred !== -1 || $idxDeb !== -1) {
                $cVal = $idxCred !== -1 ? abs(self::parseMoney($cols[$idxCred] ?? 0)) : 0.0;
                $dVal = $idxDeb !== -1 ? abs(self::parseMoney($cols[$idxDeb] ?? 0)) : 0.0;
                $amt = $cVal > 0 ? $cVal : -$dVal;
            }
            if ($amt == 0.0) {
                continue;
            }
            $txs[] = [
                'data' => $data,
                'tipo' => $amt >= 0 ? 'credito' : 'debito',
                'valor' => abs($amt),
                'fitid' => ($idxId !== -1 && ! empty($cols[$idxId])) ? trim((string) $cols[$idxId]) : '',
                'documento' => ($idxDoc !== -1 && ! empty($cols[$idxDoc])) ? trim((string) $cols[$idxDoc]) : '',
                'descricao' => ($idxDesc !== -1 && ! empty($cols[$idxDesc])) ? trim((string) $cols[$idxDesc]) : 'Lançamento CSV',
            ];
        }

        return $txs;
    }

    public function listarConciliacao(int $contaId = 0, string $status = 'pendente', int $limite = 100): array
    {
        $this->db->select('c.*, fc.nome AS conta_nome, l.descricao AS lanc_descricao, l.valor AS lanc_valor, l.data_vencimento AS lanc_data')
            ->from('financeiro_conciliacoes c')
            ->join('financeiro_contas fc', 'fc.id = c.conta_id', 'left')
            ->join('lancamentos l', 'l.idLancamentos = c.lancamento_id', 'left');
        if ($contaId > 0) {
            $this->db->where('c.conta_id', $contaId);
        }
        if (in_array($status, ['pendente', 'conciliado', 'ignorado'], true)) {
            $this->db->where('c.status', $status);
        }
        $rows = $this->db->order_by('c.data_tx', 'DESC')->order_by('c.id', 'DESC')->limit(max(1, min(300, $limite)))->get()->result_array();

        $regras = $this->listarRegras(true);
        $hasStatusTitulo = $this->db->field_exists('status_titulo', 'lancamentos');
        $condCancel = $hasStatusTitulo ? " AND COALESCE(status_titulo, 'aberto') != 'cancelado'" : '';

        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['conta_id'] = (int) $r['conta_id'];
            $r['valor'] = round((float) $r['valor'], 2);
            $r['descricao'] = html_entity_decode((string) $r['descricao'], ENT_QUOTES, 'UTF-8');
            $r['sugestoes'] = [];
            $r['regra_sugerida'] = null;

            if ($r['status'] === 'pendente') {
                $tipoLanc = $r['tipo'] === 'credito' ? 'receita' : 'despesa';
                $dMin = date('Y-m-d', strtotime($r['data_tx'] . ' -7 days'));
                $dMax = date('Y-m-d', strtotime($r['data_tx'] . ' +7 days'));
                $vMin = round($r['valor'] - 0.05, 2);
                $vMax = round($r['valor'] + 0.05, 2);

                $cands = $this->db->query(
                    "SELECT idLancamentos, descricao, cliente_fornecedor, forma_pgto, baixado,
                            COALESCE(data_pagamento, data_vencimento) AS data_ref,
                            (CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto ELSE valor END) AS valor_liq
                     FROM lancamentos
                     WHERE tipo = ?
                       AND COALESCE(conciliado, 0) = 0
                       AND COALESCE(cliente_fornecedor, '') != 'Custo Automático'{$condCancel}
                       AND (CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto ELSE valor END) BETWEEN ? AND ?
                       AND COALESCE(data_pagamento, data_vencimento) BETWEEN ? AND ?
                     LIMIT 8",
                    [$tipoLanc, $vMin, $vMax, $dMin, $dMax]
                )->result_array();

                $scored = [];
                $descLow = mb_strtolower($r['descricao'], 'UTF-8');
                foreach ($cands as $c) {
                    $score = 0;
                    $diffVal = abs((float) $c['valor_liq'] - $r['valor']);
                    if ($diffVal <= 0.009) {
                        $score += 60;
                    } elseif ($diffVal <= 0.05) {
                        $score += 40;
                    }
                    $diffDias = abs((strtotime($c['data_ref']) - strtotime($r['data_tx'])) / 86400);
                    if ($diffDias == 0) {
                        $score += 30;
                    } elseif ($diffDias <= 3) {
                        $score += 20;
                    } else {
                        $score += 10;
                    }
                    $cTxt = mb_strtolower((string) $c['descricao'] . ' ' . (string) $c['cliente_fornecedor'], 'UTF-8');
                    foreach (preg_split('/\s+/', $descLow) as $tok) {
                        if (mb_strlen($tok, 'UTF-8') >= 4 && mb_strpos($cTxt, $tok, 0, 'UTF-8') !== false) {
                            $score += 10;
                            break;
                        }
                    }
                    $scored[] = [
                        'idLancamentos' => (int) $c['idLancamentos'],
                        'descricao' => html_entity_decode((string) $c['descricao'], ENT_QUOTES, 'UTF-8'),
                        'cliente_fornecedor' => html_entity_decode((string) ($c['cliente_fornecedor'] ?? ''), ENT_QUOTES, 'UTF-8'),
                        'data_ref' => (string) $c['data_ref'],
                        'valor' => round((float) $c['valor_liq'], 2),
                        'baixado' => (int) $c['baixado'],
                        'score' => min(100, $score),
                    ];
                }
                usort($scored, static function ($a, $b) {
                    return $b['score'] <=> $a['score'];
                });
                $r['sugestoes'] = array_slice($scored, 0, 3);

                // Match de regra inteligente memorizada
                foreach ($regras as $rg) {
                    if ($rg['tipo'] !== $tipoLanc) {
                        continue;
                    }
                    $pad = mb_strtolower((string) $rg['padrao_texto'], 'UTF-8');
                    if ($pad !== '' && mb_strpos($descLow, $pad, 0, 'UTF-8') !== false) {
                        $r['regra_sugerida'] = $rg;
                        break;
                    }
                }
            }
        }
        unset($r);

        return $rows;
    }

    public function conciliarComLancamento(int $concId, int $lancamentoId, int $usuarioId): array
    {
        $conc = $this->db->where('id', $concId)->limit(1)->get('financeiro_conciliacoes')->row_array();
        if (! $conc || $conc['status'] !== 'pendente') {
            return ['ok' => false, 'message' => 'Transação do extrato não encontrada ou já processada.'];
        }
        $lanc = $this->db->where('idLancamentos', $lancamentoId)->limit(1)->get('lancamentos')->row_array();
        if (! $lanc) {
            return ['ok' => false, 'message' => 'Lançamento não encontrado.'];
        }

        $this->db->trans_start();
        $upLanc = [
            'conciliado' => 1,
            'conta_id' => (int) $conc['conta_id'],
        ];
        if ((int) $lanc['baixado'] === 0) {
            $upLanc['baixado'] = 1;
            $upLanc['data_pagamento'] = $conc['data_tx'];
            if ($this->db->field_exists('status_titulo', 'lancamentos') && $lanc['tipo'] === 'despesa') {
                $upLanc['status_titulo'] = 'pago';
                $valLiq = (float) ($lanc['valor_desconto'] > 0 ? $lanc['valor_desconto'] : $lanc['valor']);
                $upLanc['valor_pago_acumulado'] = number_format($valLiq, 2, '.', '');
            }
        }
        $this->db->where('idLancamentos', $lancamentoId)->update('lancamentos', $upLanc);
        $this->db->where('id', $concId)->update('financeiro_conciliacoes', [
            'status' => 'conciliado',
            'lancamento_id' => $lancamentoId,
            'conciliado_em' => date('Y-m-d H:i:s'),
            'conciliado_por' => $usuarioId > 0 ? $usuarioId : null,
        ]);
        $this->db->trans_complete();

        if (! $this->db->trans_status()) {
            return ['ok' => false, 'message' => 'Erro ao conciliar transação.'];
        }

        return ['ok' => true, 'message' => 'Transação conciliada com sucesso.'];
    }

    public function criarLancamentoEConciliar(int $concId, array $dados, int $usuarioId): array
    {
        $conc = $this->db->where('id', $concId)->limit(1)->get('financeiro_conciliacoes')->row_array();
        if (! $conc || $conc['status'] !== 'pendente') {
            return ['ok' => false, 'message' => 'Transação do extrato não encontrada ou já processada.'];
        }
        $tipo = $conc['tipo'] === 'credito' ? 'receita' : 'despesa';
        $descricao = self::limparTexto($dados['descricao'] ?? $conc['descricao'], 255) ?: $conc['descricao'];
        $categoriaId = ! empty($dados['categoria_id']) ? (int) $dados['categoria_id'] : null;
        $centroCustoId = ! empty($dados['centro_custo_id']) ? (int) $dados['centro_custo_id'] : null;
        $forma = self::limparTexto($dados['forma_pgto'] ?? 'Transferência', 80) ?: 'Transferência';
        $valor = round((float) $conc['valor'], 2);

        $this->db->trans_start();
        $insert = [
            'descricao' => $descricao,
            'valor' => number_format($valor, 2, '.', ''),
            'desconto' => 0.00,
            'tipo_desconto' => 'real',
            'valor_desconto' => number_format($valor, 2, '.', ''),
            'data_vencimento' => $conc['data_tx'],
            'data_pagamento' => $conc['data_tx'],
            'baixado' => 1,
            'cliente_fornecedor' => $tipo === 'receita' ? 'Conciliação Bancária' : 'Tarifa / Banco',
            'forma_pgto' => $forma,
            'tipo' => $tipo,
            'conta_id' => (int) $conc['conta_id'],
            'conciliado' => 1,
            'observacoes' => 'Criado via conciliação bancária (' . ($conc['origem_arquivo'] ?: 'OFX/CSV') . ')',
            'usuarios_id' => $usuarioId > 0 ? $usuarioId : 1,
        ];
        if ($this->db->field_exists('categoria_id', 'lancamentos')) {
            $insert['categoria_id'] = $categoriaId;
        }
        if ($this->db->field_exists('centro_custo_id', 'lancamentos')) {
            $insert['centro_custo_id'] = $centroCustoId;
        }
        if ($this->db->field_exists('status_titulo', 'lancamentos') && $tipo === 'despesa') {
            $insert['status_titulo'] = 'pago';
            $insert['valor_pago_acumulado'] = number_format($valor, 2, '.', '');
        }
        $this->db->insert('lancamentos', $insert);
        $lancId = (int) $this->db->insert_id();

        $regraId = ! empty($dados['regra_id']) ? (int) $dados['regra_id'] : null;
        if (! empty($dados['salvar_regra'])) {
            $padrao = self::limparTexto($dados['padrao_texto'] ?? $conc['descricao'], 120);
            if (mb_strlen($padrao, 'UTF-8') >= 3) {
                $rRes = $this->salvarRegra([
                    'padrao_texto' => $padrao,
                    'tipo' => $tipo,
                    'categoria_id' => $categoriaId,
                    'centro_custo_id' => $centroCustoId,
                    'forma_pgto' => $forma,
                    'descricao_padrao' => $descricao,
                ]);
                if (! empty($rRes['id'])) {
                    $regraId = (int) $rRes['id'];
                }
            }
        }
        if ($regraId) {
            $this->db->query('UPDATE financeiro_conciliacao_regras SET vezes_aplicada = vezes_aplicada + 1 WHERE id = ?', [$regraId]);
        }

        $this->db->where('id', $concId)->update('financeiro_conciliacoes', [
            'status' => 'conciliado',
            'lancamento_id' => $lancId,
            'regra_id' => $regraId,
            'conciliado_em' => date('Y-m-d H:i:s'),
            'conciliado_por' => $usuarioId > 0 ? $usuarioId : null,
        ]);
        $this->db->trans_complete();

        if (! $this->db->trans_status()) {
            return ['ok' => false, 'message' => 'Erro ao criar lançamento pela conciliação.'];
        }

        return [
            'ok' => true,
            'lancamento_id' => $lancId,
            'regra_id' => $regraId,
            'message' => 'Lançamento criado e conciliado' . (! empty($dados['salvar_regra']) ? ' com regra memorizada.' : '.'),
        ];
    }

    public function ignorarConciliacao(int $concId): array
    {
        $this->db->where('id', $concId)->update('financeiro_conciliacoes', ['status' => 'ignorado']);

        return ['ok' => true, 'message' => 'Transação marcada como ignorada.'];
    }

    public function desfazerConciliacao(int $concId): array
    {
        $conc = $this->db->where('id', $concId)->limit(1)->get('financeiro_conciliacoes')->row_array();
        if (! $conc) {
            return ['ok' => false, 'message' => 'Registro não encontrado.'];
        }
        $this->db->trans_start();
        if (! empty($conc['lancamento_id'])) {
            $this->db->where('idLancamentos', (int) $conc['lancamento_id'])->update('lancamentos', ['conciliado' => 0]);
        }
        $this->db->where('id', $concId)->update('financeiro_conciliacoes', [
            'status' => 'pendente',
            'lancamento_id' => null,
            'conciliado_em' => null,
            'conciliado_por' => null,
        ]);
        $this->db->trans_complete();

        return ['ok' => true, 'message' => 'Conciliação desfeita.'];
    }

    public function listarRegras(bool $apenasAtivas = false): array
    {
        $this->db->select('r.*');
        $hasCat = $this->db->table_exists('financeiro_categorias');
        $hasCc = $this->db->table_exists('financeiro_centros_custo');
        if ($hasCat) {
            $this->db->select('fc.nome AS categoria_nome')->join('financeiro_categorias fc', 'fc.id = r.categoria_id', 'left');
        }
        if ($hasCc) {
            $this->db->select('cc.nome AS centro_custo_nome')->join('financeiro_centros_custo cc', 'cc.id = r.centro_custo_id', 'left');
        }
        $this->db->from('financeiro_conciliacao_regras r');
        if ($apenasAtivas) {
            $this->db->where('r.ativo', 1);
        }
        $rows = $this->db->order_by('r.vezes_aplicada', 'DESC')->order_by('r.id', 'DESC')->get()->result_array();

        return array_map(static function ($r) {
            $r['id'] = (int) $r['id'];
            $r['vezes_aplicada'] = (int) $r['vezes_aplicada'];
            $r['ativo'] = (int) $r['ativo'];
            $r['padrao_texto'] = html_entity_decode((string) $r['padrao_texto'], ENT_QUOTES, 'UTF-8');

            return $r;
        }, $rows);
    }

    public function salvarRegra(array $dados): array
    {
        $id = (int) ($dados['id'] ?? 0);
        $padrao = self::limparTexto($dados['padrao_texto'] ?? '', 120);
        if (mb_strlen($padrao, 'UTF-8') < 3) {
            return ['ok' => false, 'message' => 'Informe ao menos 3 caracteres no padrão de texto.'];
        }
        $tipo = ($dados['tipo'] ?? '') === 'receita' ? 'receita' : 'despesa';
        $payload = [
            'padrao_texto' => $padrao,
            'tipo' => $tipo,
            'categoria_id' => ! empty($dados['categoria_id']) ? (int) $dados['categoria_id'] : null,
            'centro_custo_id' => ! empty($dados['centro_custo_id']) ? (int) $dados['centro_custo_id'] : null,
            'forma_pgto' => self::limparTexto($dados['forma_pgto'] ?? '', 60) ?: null,
            'descricao_padrao' => self::limparTexto($dados['descricao_padrao'] ?? '', 180) ?: null,
            'ativo' => isset($dados['ativo']) ? (! empty($dados['ativo']) ? 1 : 0) : 1,
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('financeiro_conciliacao_regras', $payload);
        } else {
            $this->db->insert('financeiro_conciliacao_regras', $payload);
            $id = (int) $this->db->insert_id();
        }

        return ['ok' => true, 'id' => $id, 'message' => 'Regra salva com sucesso.'];
    }

    public function excluirRegra(int $id): array
    {
        $this->db->where('id', $id)->delete('financeiro_conciliacao_regras');

        return ['ok' => true, 'message' => 'Regra removida.'];
    }

    // ==================== 4.5 FLUXO DE CAIXA PROJETADO (30/60/90 DIAS) ====================

    public function gerarFluxoProjetado(int $dias = 30, ?int $contaId = null, bool $incluirAtrasados = false): array
    {
        if (! in_array($dias, [30, 60, 90], true)) {
            $dias = 30;
        }
        $contas = $this->listarContasComSaldo(false);
        $saldoInicial = 0.0;
        foreach ($contas as $c) {
            if ($contaId && $c['id'] !== $contaId) {
                continue;
            }
            $saldoInicial = round($saldoInicial + $c['saldo_atual'], 2);
        }

        $hoje = date('Y-m-d');
        $fim = date('Y-m-d', strtotime('+' . ($dias - 1) . ' days'));

        $serie = [];
        for ($i = 0; $i < $dias; $i++) {
            $dt = date('Y-m-d', strtotime("+{$i} days"));
            $serie[$dt] = [
                'data' => $dt,
                'label' => date('d/m', strtotime($dt)),
                'entradas' => 0.0,
                'saidas' => 0.0,
                'recorrencias_previstas' => 0.0,
                'saldo_dia' => 0.0,
                'saldo_acumulado' => 0.0,
                'risco_negativo' => false,
                'qtd_itens' => 0,
            ];
        }

        $hasStatusTitulo = $this->db->field_exists('status_titulo', 'lancamentos');
        $hasPagoAcum = $this->db->field_exists('valor_pago_acumulado', 'lancamentos');
        $hasDescPago = $this->db->field_exists('valor_desconto_pago', 'lancamentos');
        $condCancel = $hasStatusTitulo ? " AND COALESCE(status_titulo, 'aberto') NOT IN ('pago','cancelado')" : '';
        $exprDespRest = ($hasPagoAcum && $hasDescPago)
            ? 'GREATEST(0, (CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto ELSE valor END) - COALESCE(valor_pago_acumulado, 0) - COALESCE(valor_desconto_pago, 0))'
            : '(CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto ELSE valor END)';
        $exprRec = '(CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto ELSE valor END)';
        $condConta = $contaId ? ' AND conta_id = ' . (int) $contaId : '';

        // Atrasados em aberto (KPI separado + opcional inclusão no Dia 1)
        $atrasRecRow = $this->db->query(
            "SELECT COALESCE(SUM({$exprRec}), 0) AS total FROM lancamentos
             WHERE tipo = 'receita' AND baixado = 0 AND data_vencimento < ?{$condCancel}{$condConta}",
            [$hoje]
        )->row_array() ?: [];
        $atrasDespRow = $this->db->query(
            "SELECT COALESCE(SUM({$exprDespRest}), 0) AS total FROM lancamentos
             WHERE tipo = 'despesa' AND baixado = 0 AND COALESCE(cliente_fornecedor, '') != 'Custo Automático' AND data_vencimento < ?{$condCancel}{$condConta}",
            [$hoje]
        )->row_array() ?: [];
        $atrasadosReceber = round((float) ($atrasRecRow['total'] ?? 0), 2);
        $atrasadosPagar = round((float) ($atrasDespRow['total'] ?? 0), 2);

        if ($incluirAtrasados && isset($serie[$hoje])) {
            $serie[$hoje]['entradas'] = round($serie[$hoje]['entradas'] + $atrasadosReceber, 2);
            $serie[$hoje]['saidas'] = round($serie[$hoje]['saidas'] + $atrasadosPagar, 2);
        }

        // Lançamentos futuros em aberto
        $futRec = $this->db->query(
            "SELECT data_vencimento, SUM({$exprRec}) AS total, COUNT(*) AS qtd
             FROM lancamentos
             WHERE tipo = 'receita' AND baixado = 0 AND data_vencimento BETWEEN ? AND ?{$condCancel}{$condConta}
             GROUP BY data_vencimento",
            [$hoje, $fim]
        )->result_array();
        foreach ($futRec as $fr) {
            $dt = (string) $fr['data_vencimento'];
            if (isset($serie[$dt])) {
                $serie[$dt]['entradas'] = round($serie[$dt]['entradas'] + (float) $fr['total'], 2);
                $serie[$dt]['qtd_itens'] += (int) $fr['qtd'];
            }
        }

        $futDesp = $this->db->query(
            "SELECT data_vencimento, SUM({$exprDespRest}) AS total, COUNT(*) AS qtd
             FROM lancamentos
             WHERE tipo = 'despesa' AND baixado = 0 AND COALESCE(cliente_fornecedor, '') != 'Custo Automático' AND data_vencimento BETWEEN ? AND ?{$condCancel}{$condConta}
             GROUP BY data_vencimento",
            [$hoje, $fim]
        )->result_array();
        foreach ($futDesp as $fd) {
            $dt = (string) $fd['data_vencimento'];
            if (isset($serie[$dt])) {
                $serie[$dt]['saidas'] = round($serie[$dt]['saidas'] + (float) $fd['total'], 2);
                $serie[$dt]['qtd_itens'] += (int) $fd['qtd'];
            }
        }

        // Despesas fixas recorrentes projetadas (sem duplicar competência já gerada!)
        if (! $contaId && $this->db->table_exists('financeiro_recorrencias')) {
            $recs = $this->db->where('ativo', 1)->get('financeiro_recorrencias')->result_array();
            $materializadas = [];
            if ($this->db->field_exists('recorrencia_id', 'lancamentos') && $this->db->field_exists('recorrencia_competencia', 'lancamentos')) {
                $mRows = $this->db->query(
                    'SELECT recorrencia_id, recorrencia_competencia FROM lancamentos WHERE recorrencia_id IS NOT NULL AND recorrencia_competencia IS NOT NULL'
                )->result_array();
                foreach ($mRows as $mr) {
                    $materializadas[(int) $mr['recorrencia_id'] . ':' . $mr['recorrencia_competencia']] = true;
                }
            }

            foreach ($recs as $rc) {
                $valorRec = round((float) ($rc['valor_estimado'] ?? $rc['valor'] ?? 0), 2);
                if ($valorRec <= 0) {
                    continue;
                }
                $diaVenc = max(1, min(31, (int) ($rc['dia_vencimento'] ?? 10)));
                $freq = (string) ($rc['periodicidade'] ?? 'mensal');
                $recId = (int) $rc['id'];

                // Itera meses cobertos pela janela
                $cursor = new DateTime(date('Y-m-01', strtotime($hoje)));
                $endDt = new DateTime($fim);
                $mesesPassos = 0;
                while ($cursor <= $endDt && $mesesPassos < 6) {
                    $ano = (int) $cursor->format('Y');
                    $mes = (int) $cursor->format('m');
                    $ultDia = (int) $cursor->format('t');
                    $dtVenc = sprintf('%04d-%02d-%02d', $ano, $mes, min($diaVenc, $ultDia));
                    $comp = sprintf('%04d-%02d', $ano, $mes);

                    $aplicaMes = true;
                    if ($freq === 'anual' && ! empty($rc['proxima_geracao'])) {
                        $aplicaMes = (int) date('m', strtotime($rc['proxima_geracao'])) === $mes;
                    } elseif ($freq === 'trimestral' && ! empty($rc['proxima_geracao'])) {
                        $mesBase = (int) date('m', strtotime($rc['proxima_geracao']));
                        $aplicaMes = (($mes - $mesBase + 12) % 3) === 0;
                    }

                    if ($aplicaMes && $dtVenc >= $hoje && $dtVenc <= $fim && empty($materializadas[$recId . ':' . $comp])) {
                        if (isset($serie[$dtVenc])) {
                            $serie[$dtVenc]['saidas'] = round($serie[$dtVenc]['saidas'] + $valorRec, 2);
                            $serie[$dtVenc]['recorrencias_previstas'] = round($serie[$dtVenc]['recorrencias_previstas'] + $valorRec, 2);
                            $serie[$dtVenc]['qtd_itens']++;
                        }
                    }
                    $cursor->modify('first day of next month');
                    $mesesPassos++;
                }
            }
        }

        // Acumula saldo dia a dia e detecta risco negativo
        $saldo = $saldoInicial;
        $totalEntradas = 0.0;
        $totalSaidas = 0.0;
        $menorSaldo = $saldoInicial;
        $menorSaldoData = $hoje;
        $diasNegativos = 0;

        foreach ($serie as &$d) {
            $d['saldo_dia'] = round($d['entradas'] - $d['saidas'], 2);
            $saldo = round($saldo + $d['saldo_dia'], 2);
            $d['saldo_acumulado'] = $saldo;
            $d['risco_negativo'] = $saldo < 0;
            $totalEntradas = round($totalEntradas + $d['entradas'], 2);
            $totalSaidas = round($totalSaidas + $d['saidas'], 2);
            if ($saldo < $menorSaldo) {
                $menorSaldo = $saldo;
                $menorSaldoData = $d['data'];
            }
            if ($d['risco_negativo']) {
                $diasNegativos++;
            }
        }
        unset($d);

        return [
            'ok' => true,
            'dias' => $dias,
            'conta_id' => $contaId,
            'incluir_atrasados' => $incluirAtrasados,
            'kpis' => [
                'saldo_inicial' => $saldoInicial,
                'total_entradas' => $totalEntradas,
                'total_saidas' => $totalSaidas,
                'saldo_final_projetado' => $saldo,
                'menor_saldo' => $menorSaldo,
                'menor_saldo_data' => $menorSaldoData,
                'dias_negativos' => $diasNegativos,
                'atrasados_receber' => $atrasadosReceber,
                'atrasados_pagar' => $atrasadosPagar,
            ],
            'serie' => array_values($serie),
        ];
    }
}
