<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Modelo completo da Etapa 3 — Contas a Pagar, Fornecedores, Plano de Contas,
 * Centros de Custo, Despesas Fixas Recorrentes e Baixa Parcial/Auditada.
 * Opera sempre sobre $this->db (100% compatível com Multi-Lojas).
 */
class Contas_pagar_model extends CI_Model
{
    private static $schemaChecked = [];

    private const BANCOS_FEBRABAN = [
        '001' => 'Banco do Brasil',
        '033' => 'Santander',
        '077' => 'Banco Inter',
        '104' => 'Caixa Econômica',
        '208' => 'BTG Pactual',
        '212' => 'Banco Original',
        '237' => 'Bradesco',
        '260' => 'Nubank',
        '290' => 'PagSeguro',
        '318' => 'BMG',
        '323' => 'Mercado Pago',
        '336' => 'C6 Bank',
        '341' => 'Itaú',
        '380' => 'PicPay',
        '403' => 'Cora',
        '422' => 'Safra',
        '461' => 'Asaas',
        '623' => 'Banco Pan',
        '748' => 'Sicredi',
        '756' => 'Sicoob',
    ];

    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
    }

    public function ensureSchema(): void
    {
        $dbName = (string) ($this->db->database ?? 'default');
        if (! empty(self::$schemaChecked[$dbName])) {
            return;
        }
        $sessKey = 'contas_pagar_schema_v1_' . $dbName;
        if ($this->session && $this->session->userdata($sessKey) === '1'
            && $this->db->table_exists('financeiro_categorias')
            && $this->db->table_exists('financeiro_centros_custo')
            && $this->db->table_exists('financeiro_recorrencias')
            && $this->db->table_exists('fornecedores_meta')
            && $this->db->table_exists('lancamentos_pagamentos')
            && $this->db->field_exists('status_titulo', 'lancamentos')
        ) {
            self::$schemaChecked[$dbName] = true;
            return;
        }

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `financeiro_categorias` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `nome` VARCHAR(100) NOT NULL,
                `tipo` ENUM('despesa','receita') NOT NULL DEFAULT 'despesa',
                `dre_grupo` VARCHAR(40) NOT NULL DEFAULT 'despesa_operacional',
                `cor` VARCHAR(16) NOT NULL DEFAULT '#475569',
                `icone` VARCHAR(40) NOT NULL DEFAULT 'bx-tag',
                `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_fc_tipo_ativo` (`tipo`, `ativo`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `financeiro_centros_custo` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `nome` VARCHAR(80) NOT NULL,
                `codigo` VARCHAR(20) NULL,
                `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `financeiro_recorrencias` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `descricao` VARCHAR(200) NOT NULL,
                `fornecedor_id` INT NULL,
                `fornecedor_nome` VARCHAR(200) NULL,
                `categoria_id` INT NULL,
                `centro_custo_id` INT NULL,
                `valor` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `periodicidade` VARCHAR(16) NOT NULL DEFAULT 'mensal',
                `dia_vencimento` TINYINT UNSIGNED NOT NULL DEFAULT 10,
                `forma_pgto` VARCHAR(80) NULL,
                `chave_pix` VARCHAR(160) NULL,
                `observacoes` TEXT NULL,
                `data_inicio` DATE NOT NULL,
                `data_fim` DATE NULL,
                `ultima_competencia_gerada` CHAR(7) NULL,
                `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                `usuarios_id` INT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_frec_ativo` (`ativo`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `fornecedores_meta` (
                `cliente_id` INT NOT NULL,
                `razao_social` VARCHAR(180) NULL,
                `inscricao_estadual` VARCHAR(40) NULL,
                `chave_pix` VARCHAR(160) NULL,
                `banco_info` VARCHAR(180) NULL,
                `prazo_padrao_dias` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
                `categoria_padrao_id` INT NULL,
                `observacoes` TEXT NULL,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`cliente_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `lancamentos_pagamentos` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `lancamento_id` INT NOT NULL,
                `data_pagamento` DATE NOT NULL,
                `valor_principal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `valor_juros` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `valor_multa` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `valor_desconto` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `valor_total_pago` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `forma_pgto` VARCHAR(80) NULL,
                `observacao` VARCHAR(255) NULL,
                `comprovante_path` VARCHAR(255) NULL,
                `estornado` TINYINT(1) NOT NULL DEFAULT 0,
                `estornado_em` DATETIME NULL,
                `estornado_por` INT NULL,
                `usuarios_id` INT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_lp_lanc` (`lancamento_id`, `estornado`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        if ($this->db->table_exists('lancamentos')) {
            $novasColunas = [
                'categoria_id' => 'INT NULL',
                'centro_custo_id' => 'INT NULL',
                'recorrencia_id' => 'INT NULL',
                'recorrencia_competencia' => 'CHAR(7) NULL',
                'numero_documento' => 'VARCHAR(60) NULL',
                'codigo_barras' => 'VARCHAR(80) NULL',
                'chave_pix' => 'VARCHAR(160) NULL',
                'anexo_path' => 'VARCHAR(255) NULL',
                'valor_juros' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                'valor_multa' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                'valor_desconto_pago' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                'valor_pago_acumulado' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                'status_titulo' => "VARCHAR(20) NOT NULL DEFAULT 'aberto'",
                'aprovado_por' => 'INT NULL',
                'aprovado_em' => 'DATETIME NULL',
                'parcela_numero' => 'SMALLINT UNSIGNED NULL',
                'parcela_total' => 'SMALLINT UNSIGNED NULL',
                'grupo_parcelamento' => 'VARCHAR(40) NULL',
            ];
            foreach ($novasColunas as $col => $def) {
                if (! $this->db->field_exists($col, 'lancamentos')) {
                    $this->db->query("ALTER TABLE `lancamentos` ADD COLUMN `{$col}` {$def}");
                }
            }

            // Sincroniza status_titulo para despesas antigas já baixadas (executa 1x)
            $this->db->query("UPDATE `lancamentos` SET `status_titulo` = 'pago' WHERE `baixado` = 1 AND `status_titulo` = 'aberto'");
        }

        // Seed inicial de categorias brasileiras (Plano de Contas)
        if ((int) $this->db->count_all('financeiro_categorias') === 0) {
            $seedCats = [
                ['Mercadorias para Revenda', 'despesa', 'cmv', '#0284c7', 'bx-package'],
                ['Aluguel e Condomínio', 'despesa', 'despesa_operacional', '#7c3aed', 'bx-building'],
                ['Energia, Água e Internet', 'despesa', 'despesa_operacional', '#0891b2', 'bx-bolt-circle'],
                ['Folha e Pró-Labore', 'despesa', 'despesa_operacional', '#be185d', 'bx-group'],
                ['Comissões de Vendedores', 'despesa', 'despesa_operacional', '#d97706', 'bx-award'],
                ['Impostos e DAS', 'despesa', 'impostos', '#dc2626', 'bx-receipt'],
                ['Taxas de Cartão e Banco', 'despesa', 'financeira', '#9333ea', 'bx-credit-card'],
                ['Marketing e Divulgação', 'despesa', 'despesa_operacional', '#2563eb', 'bx-bullhorn'],
                ['Fretes e Logística', 'despesa', 'despesa_operacional', '#0d9488', 'bx-truck'],
                ['Manutenção e Equipamentos', 'despesa', 'despesa_operacional', '#475569', 'bx-wrench'],
                ['Contador e Softwares', 'despesa', 'despesa_operacional', '#4f46e5', 'bx-calculator'],
                ['Outras Despesas', 'despesa', 'despesa_operacional', '#64748b', 'bx-dots-horizontal-rounded'],
            ];
            foreach ($seedCats as $sc) {
                $this->db->insert('financeiro_categorias', [
                    'nome' => $sc[0],
                    'tipo' => $sc[1],
                    'dre_grupo' => $sc[2],
                    'cor' => $sc[3],
                    'icone' => $sc[4],
                    'ativo' => 1,
                ]);
            }
        }

        // Seed inicial de centros de custo
        if ((int) $this->db->count_all('financeiro_centros_custo') === 0) {
            $seedCentros = [
                ['Administrativo', 'ADM'],
                ['Comercial / Loja', 'COM'],
                ['Oficina / Assistência', 'OFI'],
            ];
            foreach ($seedCentros as $cc) {
                $this->db->insert('financeiro_centros_custo', [
                    'nome' => $cc[0],
                    'codigo' => $cc[1],
                    'ativo' => 1,
                ]);
            }
        }

        if ($this->session) {
            $this->session->set_userdata($sessKey, '1');
        }
        self::$schemaChecked[$dbName] = true;
    }

    public static function limparTexto($str, int $max = 0): string
    {
        $s = html_entity_decode((string) $str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = trim(preg_replace('/\s+/u', ' ', strip_tags($s)));
        if ($max > 0 && mb_strlen($s) > $max) {
            $s = rtrim(mb_substr($s, 0, $max));
        }

        return $s;
    }

    public static function parseFloatBr($val): float
    {
        if (is_int($val) || is_float($val)) {
            return round((float) $val, 2);
        }
        $s = trim((string) $val);
        $s = preg_replace('/[^\d.,\-]/', '', $s);
        if ($s === '' || $s === '-') {
            return 0.0;
        }
        $lastComma = strrpos($s, ',');
        $lastDot = strrpos($s, '.');
        if ($lastComma !== false && $lastDot !== false) {
            if ($lastComma > $lastDot) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif ($lastComma !== false) {
            $s = str_replace(',', '.', $s);
        }

        return round((float) $s, 2);
    }

    public static function validarDataYmd($data, ?string $fallback = null): ?string
    {
        $s = trim((string) $data);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) {
            if (checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return $s;
            }
        }
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $s, $m)) {
            if (checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                return $m[3] . '-' . $m[2] . '-' . $m[1];
            }
        }

        return $fallback;
    }

    /**
     * Decodifica linha digitável ou código de barras de boleto bancário (44/47 dígitos)
     * com suporte ao reset do fator de vencimento FEBRABAN pós-22/02/2025,
     * e guias de arrecadação/concessionárias (48 dígitos / 44 iniciados em 8).
     */
    public static function parsearLinhaDigitavel(string $raw): array
    {
        $digits = preg_replace('/\D/', '', $raw);
        $len = strlen($digits);

        if ($len === 47) {
            // Converte linha digitável bancária 47 -> código de barras 44
            $barcode = substr($digits, 0, 4)
                . substr($digits, 32, 1)
                . substr($digits, 33, 14)
                . substr($digits, 4, 5)
                . substr($digits, 10, 10)
                . substr($digits, 21, 10);
            return self::decodificarBoletoBancario44($barcode, $digits);
        }

        if ($len === 44 && $digits[0] !== '8') {
            return self::decodificarBoletoBancario44($digits, $digits);
        }

        if ($len === 48) {
            $barcode = substr($digits, 0, 11)
                . substr($digits, 12, 11)
                . substr($digits, 24, 11)
                . substr($digits, 36, 11);
            return self::decodificarArrecadacao44($barcode, $digits);
        }

        if ($len === 44 && $digits[0] === '8') {
            return self::decodificarArrecadacao44($digits, $digits);
        }

        return [
            'ok' => false,
            'message' => 'Informe uma linha digitável válida (47 dígitos para boleto bancário ou 48 para conta de consumo).',
        ];
    }

    private static function decodificarBoletoBancario44(string $barcode, string $rawDigits): array
    {
        $bancoCod = substr($barcode, 0, 3);
        $fator = (int) substr($barcode, 5, 4);
        $valorCent = (int) substr($barcode, 9, 10);
        $valor = round($valorCent / 100, 2);

        $vencimento = null;
        if ($fator >= 1000) {
            $baseAntiga = new DateTimeImmutable('1997-10-07');
            $baseNova = new DateTimeImmutable('2025-02-22');
            $candNova = $baseNova->modify('+' . ($fator - 1000) . ' days');
            $candAntiga = $baseAntiga->modify('+' . $fator . ' days');
            $hoje = new DateTimeImmutable('today');

            $diffNova = abs((int) $hoje->diff($candNova)->format('%r%a'));
            $diffAntiga = abs((int) $hoje->diff($candAntiga)->format('%r%a'));
            $escolhida = ($candNova >= new DateTimeImmutable('2025-02-22') && $diffNova <= $diffAntiga)
                ? $candNova
                : $candAntiga;
            $vencimento = $escolhida->format('Y-m-d');
        }

        return [
            'ok' => true,
            'tipo' => 'bancario',
            'codigo_barras' => $rawDigits,
            'banco_codigo' => $bancoCod,
            'banco_nome' => self::BANCOS_FEBRABAN[$bancoCod] ?? ('Banco ' . $bancoCod),
            'valor' => $valor > 0 ? $valor : null,
            'vencimento' => $vencimento,
        ];
    }

    private static function decodificarArrecadacao44(string $barcode, string $rawDigits): array
    {
        $idValor = $barcode[2];
        $valor = null;
        if ($idValor === '6' || $idValor === '7' || $idValor === '8' || $idValor === '9') {
            $valorCent = (int) substr($barcode, 4, 11);
            if ($valorCent > 0 && ($idValor === '6' || $idValor === '8')) {
                $valor = round($valorCent / 100, 2);
            }
        }

        $vencimento = null;
        $possibleDate = substr($barcode, 19, 8);
        if (preg_match('/^(20\d{2})(\d{2})(\d{2})$/', $possibleDate, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $vencimento = $m[1] . '-' . $m[2] . '-' . $m[3];
        }

        return [
            'ok' => true,
            'tipo' => 'arrecadacao',
            'codigo_barras' => $rawDigits,
            'banco_codigo' => null,
            'banco_nome' => 'Conta de Consumo / Guia',
            'valor' => $valor,
            'vencimento' => $vencimento,
        ];
    }

    private function sqlBaseDespesa(): string
    {
        return "l.tipo = 'despesa' AND COALESCE(l.cliente_fornecedor, '') != 'Custo Automático' AND COALESCE(l.status_titulo, 'aberto') != 'cancelado'";
    }

    private function sqlValorNominal(): string
    {
        return 'COALESCE(l.valor, 0)';
    }

    private function sqlSaldoRestante(): string
    {
        return "CASE WHEN l.baixado = 1 OR l.status_titulo = 'pago' THEN 0 ELSE GREATEST(0, COALESCE(l.valor, 0) - COALESCE(l.valor_pago_acumulado, 0) - COALESCE(l.valor_desconto_pago, 0)) END";
    }

    private function sqlValorEfetivoPago(): string
    {
        return "CASE WHEN COALESCE(l.valor_pago_acumulado, 0) > 0 THEN l.valor_pago_acumulado WHEN COALESCE(l.valor_desconto, 0) > 0 THEN l.valor_desconto ELSE COALESCE(l.valor, 0) END";
    }

    public function obterKpis(): array
    {
        $base = $this->sqlBaseDespesa();
        $saldo = $this->sqlSaldoRestante();
        $pago = $this->sqlValorEfetivoPago();
        $hoje = date('Y-m-d');
        $mais7 = date('Y-m-d', strtotime('+7 days'));
        $mesIni = date('Y-m-01');
        $mesFim = date('Y-m-t');

        $sql = "SELECT
            COALESCE(SUM(CASE WHEN l.baixado = 0 AND l.data_vencimento < ? THEN {$saldo} ELSE 0 END), 0) AS vencidas_valor,
            COALESCE(SUM(CASE WHEN l.baixado = 0 AND l.data_vencimento < ? THEN 1 ELSE 0 END), 0) AS vencidas_qtd,
            COALESCE(SUM(CASE WHEN l.baixado = 0 AND l.data_vencimento = ? THEN {$saldo} ELSE 0 END), 0) AS hoje_valor,
            COALESCE(SUM(CASE WHEN l.baixado = 0 AND l.data_vencimento = ? THEN 1 ELSE 0 END), 0) AS hoje_qtd,
            COALESCE(SUM(CASE WHEN l.baixado = 0 AND l.data_vencimento > ? AND l.data_vencimento <= ? THEN {$saldo} ELSE 0 END), 0) AS prox7_valor,
            COALESCE(SUM(CASE WHEN l.baixado = 0 AND l.data_vencimento > ? AND l.data_vencimento <= ? THEN 1 ELSE 0 END), 0) AS prox7_qtd,
            COALESCE(SUM(CASE WHEN l.baixado = 0 THEN {$saldo} ELSE 0 END), 0) AS aberto_valor,
            COALESCE(SUM(CASE WHEN l.baixado = 0 THEN 1 ELSE 0 END), 0) AS aberto_qtd,
            COALESCE(SUM(CASE WHEN l.baixado = 1 AND COALESCE(l.data_pagamento, l.data_vencimento) >= ? AND COALESCE(l.data_pagamento, l.data_vencimento) <= ? THEN {$pago} ELSE 0 END), 0) AS pago_mes_valor,
            COALESCE(SUM(CASE WHEN l.baixado = 1 AND COALESCE(l.data_pagamento, l.data_vencimento) >= ? AND COALESCE(l.data_pagamento, l.data_vencimento) <= ? THEN 1 ELSE 0 END), 0) AS pago_mes_qtd
            FROM lancamentos l
            WHERE {$base}";

        $row = $this->db->query($sql, [
            $hoje, $hoje,
            $hoje, $hoje,
            $hoje, $mais7, $hoje, $mais7,
            $mesIni, $mesFim, $mesIni, $mesFim,
        ])->row_array() ?: [];

        return [
            'vencidas_valor' => round((float) ($row['vencidas_valor'] ?? 0), 2),
            'vencidas_qtd' => (int) ($row['vencidas_qtd'] ?? 0),
            'hoje_valor' => round((float) ($row['hoje_valor'] ?? 0), 2),
            'hoje_qtd' => (int) ($row['hoje_qtd'] ?? 0),
            'prox7_valor' => round((float) ($row['prox7_valor'] ?? 0), 2),
            'prox7_qtd' => (int) ($row['prox7_qtd'] ?? 0),
            'aberto_valor' => round((float) ($row['aberto_valor'] ?? 0), 2),
            'aberto_qtd' => (int) ($row['aberto_qtd'] ?? 0),
            'pago_mes_valor' => round((float) ($row['pago_mes_valor'] ?? 0), 2),
            'pago_mes_qtd' => (int) ($row['pago_mes_qtd'] ?? 0),
        ];
    }

    public function listarTitulos(array $filtros = [], int $limit = 50, int $offset = 0): array
    {
        $where = [$this->sqlBaseDespesa()];
        $params = [];
        $hoje = date('Y-m-d');

        $status = trim((string) ($filtros['status'] ?? 'abertos'));
        if ($status === 'vencidas') {
            $where[] = 'l.baixado = 0 AND l.data_vencimento < ?';
            $params[] = $hoje;
        } elseif ($status === 'hoje') {
            $where[] = 'l.baixado = 0 AND l.data_vencimento = ?';
            $params[] = $hoje;
        } elseif ($status === 'prox7') {
            $where[] = 'l.baixado = 0 AND l.data_vencimento > ? AND l.data_vencimento <= ?';
            $params[] = $hoje;
            $params[] = date('Y-m-d', strtotime('+7 days'));
        } elseif ($status === 'parcial') {
            $where[] = "l.baixado = 0 AND l.status_titulo = 'parcial'";
        } elseif ($status === 'pagos') {
            $where[] = 'l.baixado = 1';
        } elseif ($status === 'abertos') {
            $where[] = 'l.baixado = 0';
        }

        if (! empty($filtros['categoria_id'])) {
            $where[] = 'l.categoria_id = ?';
            $params[] = (int) $filtros['categoria_id'];
        }
        if (! empty($filtros['centro_custo_id'])) {
            $where[] = 'l.centro_custo_id = ?';
            $params[] = (int) $filtros['centro_custo_id'];
        }
        if (! empty($filtros['fornecedor_id'])) {
            $where[] = 'l.clientes_id = ?';
            $params[] = (int) $filtros['fornecedor_id'];
        }

        $ini = self::validarDataYmd($filtros['data_inicio'] ?? '');
        $fim = self::validarDataYmd($filtros['data_fim'] ?? '');
        if ($ini) {
            $where[] = 'l.data_vencimento >= ?';
            $params[] = $ini;
        }
        if ($fim) {
            $where[] = 'l.data_vencimento <= ?';
            $params[] = $fim;
        }

        $busca = trim((string) ($filtros['busca'] ?? ''));
        if ($busca !== '') {
            $like = '%' . $busca . '%';
            $where[] = '(l.descricao LIKE ? OR l.cliente_fornecedor LIKE ? OR l.numero_documento LIKE ? OR c.nomeCliente LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) ($this->db->query(
            "SELECT COUNT(*) AS c FROM lancamentos l LEFT JOIN clientes c ON c.idClientes = l.clientes_id WHERE {$whereSql}",
            $params
        )->row()->c ?? 0);

        $saldoSql = $this->sqlSaldoRestante();
        $sql = "SELECT
                    l.*,
                    ({$saldoSql}) AS saldo_restante,
                    c.nomeCliente AS fornecedor_cadastro,
                    fm.chave_pix AS fornecedor_pix,
                    fc.nome AS categoria_nome,
                    fc.cor AS categoria_cor,
                    cc.nome AS centro_custo_nome,
                    u.nome AS aprovador_nome
                FROM lancamentos l
                LEFT JOIN clientes c ON c.idClientes = l.clientes_id
                LEFT JOIN fornecedores_meta fm ON fm.cliente_id = l.clientes_id
                LEFT JOIN financeiro_categorias fc ON fc.id = l.categoria_id
                LEFT JOIN financeiro_centros_custo cc ON cc.id = l.centro_custo_id
                LEFT JOIN usuarios u ON u.idUsuarios = l.aprovado_por
                WHERE {$whereSql}
                ORDER BY
                    CASE WHEN l.baixado = 0 AND l.data_vencimento < '{$hoje}' THEN 0
                         WHEN l.baixado = 0 AND l.data_vencimento = '{$hoje}' THEN 1
                         WHEN l.baixado = 0 THEN 2
                         ELSE 3 END ASC,
                    l.data_vencimento ASC,
                    l.idLancamentos DESC
                LIMIT " . max(1, min(200, $limit)) . ' OFFSET ' . max(0, $offset);

        $rows = $this->db->query($sql, $params)->result_array();
        $itens = array_map(function ($r) use ($hoje) {
            return $this->formatarTitulo($r, $hoje);
        }, $rows);

        return ['total' => $total, 'itens' => $itens];
    }

    private function formatarTitulo(array $r, ?string $hoje = null): array
    {
        $hoje = $hoje ?: date('Y-m-d');
        $valor = round((float) ($r['valor'] ?? 0), 2);
        $pago = round((float) ($r['valor_pago_acumulado'] ?? 0), 2);
        $descPago = round((float) ($r['valor_desconto_pago'] ?? 0), 2);
        $juros = round((float) ($r['valor_juros'] ?? 0), 2);
        $multa = round((float) ($r['valor_multa'] ?? 0), 2);
        $baixado = (int) ($r['baixado'] ?? 0) === 1;
        $statusDb = (string) ($r['status_titulo'] ?? ($baixado ? 'pago' : 'aberto'));
        $saldo = isset($r['saldo_restante'])
            ? round((float) $r['saldo_restante'], 2)
            : ($baixado ? 0.0 : max(0.0, round($valor - $pago - $descPago, 2)));
        $venc = substr((string) ($r['data_vencimento'] ?? ''), 0, 10);

        $situacao = 'a_vencer';
        $situacaoLabel = 'Em aberto';
        if ($baixado || $statusDb === 'pago') {
            $situacao = 'pago';
            $situacaoLabel = 'Pago';
        } elseif ($statusDb === 'parcial') {
            $situacao = $venc < $hoje ? 'vencida_parcial' : 'parcial';
            $situacaoLabel = $venc < $hoje ? 'Parcial vencida' : 'Pago parcial';
        } elseif ($venc < $hoje) {
            $situacao = 'vencida';
            $situacaoLabel = 'Vencida';
        } elseif ($venc === $hoje) {
            $situacao = 'hoje';
            $situacaoLabel = 'Vence hoje';
        }

        $fornecedor = self::limparTexto($r['cliente_fornecedor'] ?: ($r['fornecedor_cadastro'] ?? ''));

        return [
            'id' => (int) $r['idLancamentos'],
            'descricao' => self::limparTexto($r['descricao'] ?? ''),
            'fornecedor_id' => ! empty($r['clientes_id']) ? (int) $r['clientes_id'] : null,
            'fornecedor_nome' => $fornecedor,
            'categoria_id' => ! empty($r['categoria_id']) ? (int) $r['categoria_id'] : null,
            'categoria_nome' => self::limparTexto($r['categoria_nome'] ?? ''),
            'categoria_cor' => (string) ($r['categoria_cor'] ?? '#64748b'),
            'centro_custo_id' => ! empty($r['centro_custo_id']) ? (int) $r['centro_custo_id'] : null,
            'centro_custo_nome' => self::limparTexto($r['centro_custo_nome'] ?? ''),
            'valor' => $valor,
            'valor_pago_acumulado' => $pago,
            'valor_juros' => $juros,
            'valor_multa' => $multa,
            'valor_desconto_pago' => $descPago,
            'saldo_restante' => $saldo,
            'data_vencimento' => $venc,
            'data_pagamento' => ! empty($r['data_pagamento']) ? substr((string) $r['data_pagamento'], 0, 10) : null,
            'baixado' => $baixado,
            'status_titulo' => $statusDb,
            'situacao' => $situacao,
            'situacao_label' => $situacaoLabel,
            'forma_pgto' => self::limparTexto($r['forma_pgto'] ?? ''),
            'numero_documento' => self::limparTexto($r['numero_documento'] ?? ''),
            'codigo_barras' => self::limparTexto($r['codigo_barras'] ?? ''),
            'chave_pix' => self::limparTexto(($r['chave_pix'] ?? '') ?: ($r['fornecedor_pix'] ?? '')),
            'observacoes' => self::limparTexto($r['observacoes'] ?? ''),
            'tem_anexo' => ! empty($r['anexo_path']),
            'anexo_url' => ! empty($r['anexo_path']) ? site_url('contas_pagar/anexo/' . (int) $r['idLancamentos']) : '',
            'aprovado_por' => ! empty($r['aprovado_por']) ? (int) $r['aprovado_por'] : null,
            'aprovador_nome' => self::limparTexto($r['aprovador_nome'] ?? ''),
            'parcela_numero' => ! empty($r['parcela_numero']) ? (int) $r['parcela_numero'] : null,
            'parcela_total' => ! empty($r['parcela_total']) ? (int) $r['parcela_total'] : null,
            'recorrencia_id' => ! empty($r['recorrencia_id']) ? (int) $r['recorrencia_id'] : null,
        ];
    }

    public function obterTitulo(int $id): ?array
    {
        $row = $this->db->query(
            "SELECT l.*, c.nomeCliente AS fornecedor_cadastro, fm.chave_pix AS fornecedor_pix,
                    fc.nome AS categoria_nome, fc.cor AS categoria_cor, cc.nome AS centro_custo_nome,
                    u.nome AS aprovador_nome
             FROM lancamentos l
             LEFT JOIN clientes c ON c.idClientes = l.clientes_id
             LEFT JOIN fornecedores_meta fm ON fm.cliente_id = l.clientes_id
             LEFT JOIN financeiro_categorias fc ON fc.id = l.categoria_id
             LEFT JOIN financeiro_centros_custo cc ON cc.id = l.centro_custo_id
             LEFT JOIN usuarios u ON u.idUsuarios = l.aprovado_por
             WHERE l.idLancamentos = ? AND l.tipo = 'despesa'
             LIMIT 1",
            [$id]
        )->row_array();

        if (! $row) {
            return null;
        }
        $titulo = $this->formatarTitulo($row);
        $titulo['anexo_path_raw'] = (string) ($row['anexo_path'] ?? '');
        $titulo['pagamentos'] = $this->listarPagamentosTitulo($id);

        return $titulo;
    }

    public function listarPagamentosTitulo(int $lancamentoId): array
    {
        $rows = $this->db->query(
            "SELECT p.*, u.nome AS usuario_nome, ue.nome AS estornado_por_nome
             FROM lancamentos_pagamentos p
             LEFT JOIN usuarios u ON u.idUsuarios = p.usuarios_id
             LEFT JOIN usuarios ue ON ue.idUsuarios = p.estornado_por
             WHERE p.lancamento_id = ?
             ORDER BY p.data_pagamento DESC, p.id DESC",
            [$lancamentoId]
        )->result_array();

        return array_map(static function ($p) {
            return [
                'id' => (int) $p['id'],
                'lancamento_id' => (int) $p['lancamento_id'],
                'data_pagamento' => substr((string) $p['data_pagamento'], 0, 10),
                'valor_principal' => round((float) $p['valor_principal'], 2),
                'valor_juros' => round((float) $p['valor_juros'], 2),
                'valor_multa' => round((float) $p['valor_multa'], 2),
                'valor_desconto' => round((float) $p['valor_desconto'], 2),
                'valor_total_pago' => round((float) $p['valor_total_pago'], 2),
                'forma_pgto' => Contas_pagar_model::limparTexto($p['forma_pgto'] ?? ''),
                'observacao' => Contas_pagar_model::limparTexto($p['observacao'] ?? ''),
                'tem_comprovante' => ! empty($p['comprovante_path']),
                'comprovante_url' => ! empty($p['comprovante_path']) ? site_url('contas_pagar/comprovante/' . (int) $p['id']) : '',
                'estornado' => (int) ($p['estornado'] ?? 0) === 1,
                'estornado_em' => ! empty($p['estornado_em']) ? (string) $p['estornado_em'] : null,
                'usuario_nome' => Contas_pagar_model::limparTexto($p['usuario_nome'] ?? ''),
                'estornado_por_nome' => Contas_pagar_model::limparTexto($p['estornado_por_nome'] ?? ''),
            ];
        }, $rows);
    }

    public function obterPagamentoRaw(int $pagId): ?array
    {
        $row = $this->db->where('id', $pagId)->limit(1)->get('lancamentos_pagamentos')->row_array();

        return $row ?: null;
    }

    public function criarTituloOuParcelas(array $dados, int $usuarioId): array
    {
        $descricao = self::limparTexto($dados['descricao'] ?? '', 240);
        if ($descricao === '') {
            return ['ok' => false, 'message' => 'Informe a descrição da conta a pagar.'];
        }
        $valorBase = self::parseFloatBr($dados['valor'] ?? 0);
        if ($valorBase <= 0) {
            return ['ok' => false, 'message' => 'Informe um valor maior que zero.'];
        }
        $vencIni = self::validarDataYmd($dados['data_vencimento'] ?? '');
        if (! $vencIni) {
            return ['ok' => false, 'message' => 'Informe uma data de vencimento válida.'];
        }

        $parcelas = max(1, min(36, (int) ($dados['parcelas'] ?? 1)));
        $modoParc = ($dados['modo_parcelas'] ?? 'dividir') === 'repetir' ? 'repetir' : 'dividir';
        $fornecedorId = ! empty($dados['fornecedor_id']) ? (int) $dados['fornecedor_id'] : null;
        $fornecedorNome = self::limparTexto($dados['fornecedor_nome'] ?? '', 240);

        if ($fornecedorId && $fornecedorNome === '') {
            $cli = $this->db->select('nomeCliente')->where('idClientes', $fornecedorId)->limit(1)->get('clientes')->row();
            if ($cli) {
                $fornecedorNome = self::limparTexto($cli->nomeCliente, 240);
            }
        }

        $grupo = $parcelas > 1 ? ('CP-' . date('YmdHis') . '-' . substr(bin2hex(random_bytes(3)), 0, 6)) : null;
        $valores = [];
        if ($parcelas === 1 || $modoParc === 'repetir') {
            $valores = array_fill(0, $parcelas, $valorBase);
        } else {
            $centTotal = (int) round($valorBase * 100);
            $centBase = intdiv($centTotal, $parcelas);
            $resto = $centTotal - ($centBase * $parcelas);
            for ($i = 0; $i < $parcelas; $i++) {
                $valores[] = round(($centBase + ($i === 0 ? $resto : 0)) / 100, 2);
            }
        }

        $ids = [];
        $this->db->trans_start();
        $dtBase = new DateTimeImmutable($vencIni);
        $diaOrig = (int) $dtBase->format('d');

        for ($i = 0; $i < $parcelas; $i++) {
            $num = $i + 1;
            $dtParcela = $this->somarMesesPreservandoDia($dtBase, $i, $diaOrig)->format('Y-m-d');
            $descParcela = $parcelas > 1 ? ($descricao . " {$num}/{$parcelas}") : $descricao;
            $valParcela = $valores[$i];

            $payload = [
                'descricao' => mb_substr($descParcela, 0, 250),
                'valor' => number_format($valParcela, 2, '.', ''),
                'desconto' => '0.00',
                'valor_desconto' => number_format($valParcela, 2, '.', ''),
                'tipo_desconto' => 'real',
                'data_vencimento' => $dtParcela,
                'data_pagamento' => null,
                'baixado' => 0,
                'cliente_fornecedor' => $fornecedorNome ?: null,
                'forma_pgto' => self::limparTexto($dados['forma_pgto'] ?? '', 90) ?: null,
                'tipo' => 'despesa',
                'observacoes' => self::limparTexto($dados['observacoes'] ?? ''),
                'clientes_id' => $fornecedorId ?: null,
                'usuarios_id' => $usuarioId > 0 ? $usuarioId : 1,
                'categoria_id' => ! empty($dados['categoria_id']) ? (int) $dados['categoria_id'] : null,
                'centro_custo_id' => ! empty($dados['centro_custo_id']) ? (int) $dados['centro_custo_id'] : null,
                'numero_documento' => self::limparTexto($dados['numero_documento'] ?? '', 60) ?: null,
                'codigo_barras' => preg_replace('/\D/', '', (string) ($dados['codigo_barras'] ?? '')) ?: null,
                'chave_pix' => self::limparTexto($dados['chave_pix'] ?? '', 160) ?: null,
                'anexo_path' => ! empty($dados['anexo_path']) ? (string) $dados['anexo_path'] : null,
                'status_titulo' => 'aberto',
                'parcela_numero' => $parcelas > 1 ? $num : null,
                'parcela_total' => $parcelas > 1 ? $parcelas : null,
                'grupo_parcelamento' => $grupo,
            ];
            $this->db->insert('lancamentos', $payload);
            $ids[] = (int) $this->db->insert_id();
        }

        // Se usuário marcou "Já pago" em lançamento único
        if ($parcelas === 1 && ! empty($dados['ja_pago']) && ! empty($ids[0])) {
            $dataPag = self::validarDataYmd($dados['data_pagamento'] ?? '', $vencIni);
            $this->registrarPagamento($ids[0], [
                'data_pagamento' => $dataPag,
                'valor_principal' => $valorBase,
                'valor_juros' => 0,
                'valor_multa' => 0,
                'valor_desconto' => 0,
                'forma_pgto' => $dados['forma_pgto'] ?? '',
                'observacao' => 'Quitado no lançamento',
            ], $usuarioId);
        }

        $this->db->trans_complete();
        if (! $this->db->trans_status()) {
            return ['ok' => false, 'message' => 'Falha ao gravar título no banco de dados.'];
        }

        return [
            'ok' => true,
            'ids' => $ids,
            'message' => $parcelas > 1 ? "{$parcelas} parcelas lançadas com sucesso." : 'Conta a pagar cadastrada com sucesso.',
        ];
    }

    public function atualizarTitulo(int $id, array $dados): array
    {
        $atual = $this->db->where('idLancamentos', $id)->where('tipo', 'despesa')->limit(1)->get('lancamentos')->row_array();
        if (! $atual) {
            return ['ok' => false, 'message' => 'Título não encontrado.'];
        }

        $descricao = self::limparTexto($dados['descricao'] ?? $atual['descricao'], 250);
        $venc = self::validarDataYmd($dados['data_vencimento'] ?? $atual['data_vencimento']);
        if ($descricao === '' || ! $venc) {
            return ['ok' => false, 'message' => 'Descrição e vencimento são obrigatórios.'];
        }

        $valorNovo = self::parseFloatBr($dados['valor'] ?? $atual['valor']);
        if ($valorNovo <= 0) {
            return ['ok' => false, 'message' => 'O valor precisa ser maior que zero.'];
        }

        $fornecedorId = array_key_exists('fornecedor_id', $dados) ? ((int) $dados['fornecedor_id'] ?: null) : $atual['clientes_id'];
        $fornecedorNome = array_key_exists('fornecedor_nome', $dados)
            ? self::limparTexto($dados['fornecedor_nome'], 240)
            : (string) ($atual['cliente_fornecedor'] ?? '');
        if ($fornecedorId && $fornecedorNome === '') {
            $cli = $this->db->select('nomeCliente')->where('idClientes', $fornecedorId)->limit(1)->get('clientes')->row();
            if ($cli) {
                $fornecedorNome = self::limparTexto($cli->nomeCliente, 240);
            }
        }

        $update = [
            'descricao' => $descricao,
            'data_vencimento' => $venc,
            'valor' => number_format($valorNovo, 2, '.', ''),
            'cliente_fornecedor' => $fornecedorNome ?: null,
            'clientes_id' => $fornecedorId,
            'categoria_id' => array_key_exists('categoria_id', $dados) ? ((int) $dados['categoria_id'] ?: null) : $atual['categoria_id'],
            'centro_custo_id' => array_key_exists('centro_custo_id', $dados) ? ((int) $dados['centro_custo_id'] ?: null) : $atual['centro_custo_id'],
            'forma_pgto' => self::limparTexto($dados['forma_pgto'] ?? $atual['forma_pgto'], 90) ?: null,
            'numero_documento' => self::limparTexto($dados['numero_documento'] ?? $atual['numero_documento'], 60) ?: null,
            'codigo_barras' => preg_replace('/\D/', '', (string) ($dados['codigo_barras'] ?? $atual['codigo_barras'])) ?: null,
            'chave_pix' => self::limparTexto($dados['chave_pix'] ?? $atual['chave_pix'], 160) ?: null,
            'observacoes' => self::limparTexto($dados['observacoes'] ?? $atual['observacoes']),
        ];
        if (! empty($dados['anexo_path'])) {
            $update['anexo_path'] = (string) $dados['anexo_path'];
        }
        if ((int) ($atual['baixado'] ?? 0) === 0) {
            $update['valor_desconto'] = number_format($valorNovo, 2, '.', '');
        }

        $this->db->where('idLancamentos', $id)->update('lancamentos', $update);
        $this->recalcularAgregadosTitulo($id);

        return ['ok' => true, 'message' => 'Título atualizado com sucesso.'];
    }

    public function registrarPagamento(int $lancamentoId, array $dados, int $usuarioId): array
    {
        $atual = $this->db->where('idLancamentos', $lancamentoId)->where('tipo', 'despesa')->limit(1)->get('lancamentos')->row_array();
        if (! $atual) {
            return ['ok' => false, 'message' => 'Título não encontrado.'];
        }
        if ((int) ($atual['baixado'] ?? 0) === 1 && ($atual['status_titulo'] ?? '') === 'pago') {
            return ['ok' => false, 'message' => 'Este título já está totalmente quitado.'];
        }

        $dataPag = self::validarDataYmd($dados['data_pagamento'] ?? date('Y-m-d'), date('Y-m-d'));
        $principal = max(0.0, self::parseFloatBr($dados['valor_principal'] ?? 0));
        $juros = max(0.0, self::parseFloatBr($dados['valor_juros'] ?? 0));
        $multa = max(0.0, self::parseFloatBr($dados['valor_multa'] ?? 0));
        $desconto = max(0.0, self::parseFloatBr($dados['valor_desconto'] ?? 0));

        if ($principal <= 0 && $desconto <= 0) {
            return ['ok' => false, 'message' => 'Informe um valor de pagamento maior que zero.'];
        }

        $totalPago = round(max(0.0, $principal + $juros + $multa - $desconto), 2);
        $valorAbatido = round($principal + $desconto, 2);
        $saldoAtual = max(0.0, round((float) $atual['valor'] - (float) ($atual['valor_pago_acumulado'] ?? 0) - (float) ($atual['valor_desconto_pago'] ?? 0), 2));

        // Se o principal+desconto superar ligeiramente o saldo por arredondamento, limita ao saldo real
        if ($valorAbatido > $saldoAtual + 0.01 && $saldoAtual > 0) {
            return ['ok' => false, 'message' => 'O valor abatido ultrapassa o saldo restante de R$ ' . number_format($saldoAtual, 2, ',', '.') . '.'];
        }

        $this->db->trans_start();
        $this->db->insert('lancamentos_pagamentos', [
            'lancamento_id' => $lancamentoId,
            'data_pagamento' => $dataPag,
            'valor_principal' => number_format($principal, 2, '.', ''),
            'valor_juros' => number_format($juros, 2, '.', ''),
            'valor_multa' => number_format($multa, 2, '.', ''),
            'valor_desconto' => number_format($desconto, 2, '.', ''),
            'valor_total_pago' => number_format($totalPago, 2, '.', ''),
            'forma_pgto' => self::limparTexto($dados['forma_pgto'] ?? $atual['forma_pgto'], 80) ?: null,
            'observacao' => self::limparTexto($dados['observacao'] ?? '', 250) ?: null,
            'comprovante_path' => ! empty($dados['comprovante_path']) ? (string) $dados['comprovante_path'] : null,
            'estornado' => 0,
            'usuarios_id' => $usuarioId > 0 ? $usuarioId : null,
        ]);
        $pagId = (int) $this->db->insert_id();
        $estado = $this->recalcularAgregadosTitulo($lancamentoId);
        $contaId = ! empty($dados['conta_id']) ? (int) $dados['conta_id'] : 0;
        if ($contaId > 0 && $this->db->field_exists('conta_id', 'lancamentos')) {
            $this->db->where('idLancamentos', $lancamentoId)->update('lancamentos', ['conta_id' => $contaId]);
        }
        $this->db->trans_complete();

        if (! $this->db->trans_status()) {
            return ['ok' => false, 'message' => 'Falha ao registrar baixa.'];
        }

        $msg = ($estado['status_titulo'] === 'pago')
            ? 'Título quitado com sucesso.'
            : 'Baixa parcial registrada. Saldo restante: R$ ' . number_format($estado['saldo_restante'], 2, ',', '.');

        return [
            'ok' => true,
            'pagamento_id' => $pagId,
            'estado' => $estado,
            'message' => $msg,
        ];
    }

    public function estornarPagamento(int $pagamentoId, int $usuarioId): array
    {
        $pag = $this->db->where('id', $pagamentoId)->limit(1)->get('lancamentos_pagamentos')->row_array();
        if (! $pag || (int) ($pag['estornado'] ?? 0) === 1) {
            return ['ok' => false, 'message' => 'Pagamento não encontrado ou já estornado.'];
        }

        $this->db->trans_start();
        $this->db->where('id', $pagamentoId)->update('lancamentos_pagamentos', [
            'estornado' => 1,
            'estornado_em' => date('Y-m-d H:i:s'),
            'estornado_por' => $usuarioId > 0 ? $usuarioId : null,
        ]);
        $estado = $this->recalcularAgregadosTitulo((int) $pag['lancamento_id']);
        $this->db->trans_complete();

        if (! $this->db->trans_status()) {
            return ['ok' => false, 'message' => 'Falha ao estornar pagamento.'];
        }

        return [
            'ok' => true,
            'estado' => $estado,
            'message' => 'Pagamento estornado com sucesso.',
        ];
    }

    private function recalcularAgregadosTitulo(int $lancamentoId): array
    {
        $lanc = $this->db->where('idLancamentos', $lancamentoId)->limit(1)->get('lancamentos')->row_array();
        if (! $lanc) {
            return ['baixado' => 0, 'status_titulo' => 'aberto', 'saldo_restante' => 0.0];
        }
        $valorNominal = round((float) $lanc['valor'], 2);

        $agg = $this->db->query(
            "SELECT
                COALESCE(SUM(valor_principal), 0) AS soma_principal,
                COALESCE(SUM(valor_juros), 0) AS soma_juros,
                COALESCE(SUM(valor_multa), 0) AS soma_multa,
                COALESCE(SUM(valor_desconto), 0) AS soma_desc,
                COALESCE(SUM(valor_total_pago), 0) AS soma_total_pago,
                MAX(data_pagamento) AS ult_data
             FROM lancamentos_pagamentos
             WHERE lancamento_id = ? AND estornado = 0",
            [$lancamentoId]
        )->row_array() ?: [];

        $somaPrincipal = round((float) ($agg['soma_principal'] ?? 0), 2);
        $somaJuros = round((float) ($agg['soma_juros'] ?? 0), 2);
        $somaMulta = round((float) ($agg['soma_multa'] ?? 0), 2);
        $somaDesc = round((float) ($agg['soma_desc'] ?? 0), 2);
        $somaTotalPago = round((float) ($agg['soma_total_pago'] ?? 0), 2);
        $ultData = ! empty($agg['ult_data']) ? (string) $agg['ult_data'] : null;

        $abatidoTotal = round($somaPrincipal + $somaDesc, 2);
        $saldoRestante = max(0.0, round($valorNominal - $abatidoTotal, 2));

        if ($abatidoTotal <= 0.001) {
            $baixado = 0;
            $status = 'aberto';
            $valorEfetivoDre = $valorNominal;
            $dataPagFinal = null;
            $pagoAcumulado = 0.0;
        } elseif ($saldoRestante <= 0.009) {
            $baixado = 1;
            $status = 'pago';
            $saldoRestante = 0.0;
            $valorEfetivoDre = round(max(0.0, $valorNominal - $somaDesc) + $somaJuros + $somaMulta, 2);
            $dataPagFinal = $ultData;
            $pagoAcumulado = $somaTotalPago;
        } else {
            $baixado = 0;
            $status = 'parcial';
            $valorEfetivoDre = $valorNominal;
            $dataPagFinal = $ultData;
            $pagoAcumulado = $somaTotalPago;
        }

        $this->db->where('idLancamentos', $lancamentoId)->update('lancamentos', [
            'baixado' => $baixado,
            'status_titulo' => $status,
            'data_pagamento' => $dataPagFinal,
            'valor_juros' => number_format($somaJuros, 2, '.', ''),
            'valor_multa' => number_format($somaMulta, 2, '.', ''),
            'valor_desconto_pago' => number_format($somaDesc, 2, '.', ''),
            'valor_pago_acumulado' => number_format($pagoAcumulado, 2, '.', ''),
            'valor_desconto' => number_format($valorEfetivoDre, 2, '.', ''),
        ]);

        return [
            'baixado' => $baixado,
            'status_titulo' => $status,
            'saldo_restante' => $saldoRestante,
            'valor_pago_acumulado' => $pagoAcumulado,
        ];
    }

    public function baixarEmLote(array $ids, string $dataPag, string $formaPgto, int $usuarioId, int $contaId = 0): array
    {
        $dataVal = self::validarDataYmd($dataPag, date('Y-m-d'));
        $baixados = 0;
        $erros = 0;

        foreach (array_unique(array_map('intval', $ids)) as $id) {
            if ($id <= 0) {
                continue;
            }
            $t = $this->obterTitulo($id);
            if (! $t || $t['baixado'] || $t['saldo_restante'] <= 0) {
                $erros++;
                continue;
            }
            $res = $this->registrarPagamento($id, [
                'data_pagamento' => $dataVal,
                'valor_principal' => $t['saldo_restante'],
                'valor_juros' => 0,
                'valor_multa' => 0,
                'valor_desconto' => 0,
                'forma_pgto' => $formaPgto ?: $t['forma_pgto'],
                'conta_id' => $contaId,
                'observacao' => 'Baixa em lote',
            ], $usuarioId);
            if (! empty($res['ok'])) {
                $baixados++;
            } else {
                $erros++;
            }
        }

        return [
            'ok' => $baixados > 0,
            'baixados' => $baixados,
            'erros' => $erros,
            'message' => $baixados > 0
                ? "{$baixados} título(s) quitado(s) com sucesso."
                : 'Nenhum título pôde ser quitado.',
        ];
    }

    public function aprovarTitulo(int $id, int $usuarioId): bool
    {
        $this->db->where('idLancamentos', $id)->where('tipo', 'despesa')->update('lancamentos', [
            'aprovado_por' => $usuarioId > 0 ? $usuarioId : null,
            'aprovado_em' => date('Y-m-d H:i:s'),
        ]);

        return $this->db->affected_rows() >= 0;
    }

    public function excluirTitulo(int $id): array
    {
        $atual = $this->db->where('idLancamentos', $id)->where('tipo', 'despesa')->limit(1)->get('lancamentos')->row_array();
        if (! $atual) {
            return ['ok' => false, 'message' => 'Título não encontrado.'];
        }
        $paths = [];
        if (! empty($atual['anexo_path'])) {
            $paths[] = (string) $atual['anexo_path'];
        }
        $pags = $this->db->select('comprovante_path')->where('lancamento_id', $id)->get('lancamentos_pagamentos')->result_array();
        foreach ($pags as $p) {
            if (! empty($p['comprovante_path'])) {
                $paths[] = (string) $p['comprovante_path'];
            }
        }

        $this->db->trans_start();
        $this->db->where('lancamento_id', $id)->delete('lancamentos_pagamentos');
        $this->db->where('idLancamentos', $id)->delete('lancamentos');
        $this->db->trans_complete();

        return [
            'ok' => $this->db->trans_status(),
            'paths_para_remover' => $paths,
            'message' => 'Título excluído com sucesso.',
        ];
    }

    // ================= DESPESAS FIXAS RECORRENTES =================
    public function listarRecorrencias(): array
    {
        $rows = $this->db->query(
            "SELECT r.*, fc.nome AS categoria_nome, fc.cor AS categoria_cor, cc.nome AS centro_custo_nome
             FROM financeiro_recorrencias r
             LEFT JOIN financeiro_categorias fc ON fc.id = r.categoria_id
             LEFT JOIN financeiro_centros_custo cc ON cc.id = r.centro_custo_id
             ORDER BY r.ativo DESC, r.dia_vencimento ASC, r.descricao ASC"
        )->result_array();

        return array_map(static function ($r) {
            $r['id'] = (int) $r['id'];
            $r['valor'] = round((float) $r['valor'], 2);
            $r['dia_vencimento'] = (int) $r['dia_vencimento'];
            $r['ativo'] = (int) $r['ativo'] === 1;
            $r['descricao'] = Contas_pagar_model::limparTexto($r['descricao'] ?? '');
            $r['fornecedor_nome'] = Contas_pagar_model::limparTexto($r['fornecedor_nome'] ?? '');
            $r['categoria_nome'] = Contas_pagar_model::limparTexto($r['categoria_nome'] ?? '');
            $r['centro_custo_nome'] = Contas_pagar_model::limparTexto($r['centro_custo_nome'] ?? '');
            return $r;
        }, $rows);
    }

    public function salvarRecorrencia(array $dados, int $usuarioId): array
    {
        $id = (int) ($dados['id'] ?? 0);
        $descricao = self::limparTexto($dados['descricao'] ?? '', 200);
        $valor = self::parseFloatBr($dados['valor'] ?? 0);
        if ($descricao === '' || $valor <= 0) {
            return ['ok' => false, 'message' => 'Descrição e valor são obrigatórios.'];
        }
        $per = in_array($dados['periodicidade'] ?? 'mensal', ['mensal', 'anual'], true) ? $dados['periodicidade'] : 'mensal';
        $dia = max(1, min(31, (int) ($dados['dia_vencimento'] ?? 10)));
        $dataIni = self::validarDataYmd($dados['data_inicio'] ?? date('Y-m-01'), date('Y-m-01'));
        $dataFim = ! empty($dados['data_fim']) ? self::validarDataYmd($dados['data_fim']) : null;
        $fornId = ! empty($dados['fornecedor_id']) ? (int) $dados['fornecedor_id'] : null;
        $fornNome = self::limparTexto($dados['fornecedor_nome'] ?? '', 200);
        if ($fornId && $fornNome === '') {
            $cli = $this->db->select('nomeCliente')->where('idClientes', $fornId)->limit(1)->get('clientes')->row();
            if ($cli) {
                $fornNome = self::limparTexto($cli->nomeCliente, 200);
            }
        }

        $payload = [
            'descricao' => $descricao,
            'fornecedor_id' => $fornId,
            'fornecedor_nome' => $fornNome ?: null,
            'categoria_id' => ! empty($dados['categoria_id']) ? (int) $dados['categoria_id'] : null,
            'centro_custo_id' => ! empty($dados['centro_custo_id']) ? (int) $dados['centro_custo_id'] : null,
            'valor' => number_format($valor, 2, '.', ''),
            'periodicidade' => $per,
            'dia_vencimento' => $dia,
            'forma_pgto' => self::limparTexto($dados['forma_pgto'] ?? '', 80) ?: null,
            'chave_pix' => self::limparTexto($dados['chave_pix'] ?? '', 160) ?: null,
            'observacoes' => self::limparTexto($dados['observacoes'] ?? '') ?: null,
            'data_inicio' => $dataIni,
            'data_fim' => $dataFim,
            'ativo' => ! isset($dados['ativo']) || ! empty($dados['ativo']) ? 1 : 0,
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('financeiro_recorrencias', $payload);
            return ['ok' => true, 'id' => $id, 'message' => 'Despesa fixa atualizada.'];
        }
        $payload['usuarios_id'] = $usuarioId > 0 ? $usuarioId : null;
        $this->db->insert('financeiro_recorrencias', $payload);

        return ['ok' => true, 'id' => (int) $this->db->insert_id(), 'message' => 'Despesa fixa cadastrada.'];
    }

    public function excluirRecorrencia(int $id): bool
    {
        $this->db->where('id', $id)->delete('financeiro_recorrencias');
        return $this->db->affected_rows() > 0;
    }

    /**
     * Gera títulos pendentes da competência (YYYY-MM) de forma 100% idempotente.
     */
    public function gerarRecorrenciasPendentes(int $usuarioId, ?string $competenciaYm = null): array
    {
        $comp = ($competenciaYm && preg_match('/^\d{4}-\d{2}$/', $competenciaYm)) ? $competenciaYm : date('Y-m');
        $ano = (int) substr($comp, 0, 4);
        $mes = (int) substr($comp, 5, 2);
        $ultimoDiaMes = (int) date('t', strtotime($comp . '-01'));
        $fimMes = $comp . '-' . str_pad((string) $ultimoDiaMes, 2, '0', STR_PAD_LEFT);
        $iniMes = $comp . '-01';

        $recs = $this->db->where('ativo', 1)->get('financeiro_recorrencias')->result_array();
        $gerados = 0;

        foreach ($recs as $r) {
            if (! empty($r['data_inicio']) && $r['data_inicio'] > $fimMes) {
                continue;
            }
            if (! empty($r['data_fim']) && $r['data_fim'] < $iniMes) {
                continue;
            }
            if (($r['periodicidade'] ?? 'mensal') === 'anual') {
                $mesIni = (int) substr((string) $r['data_inicio'], 5, 2);
                if ($mesIni !== $mes) {
                    continue;
                }
            }

            $recId = (int) $r['id'];
            $jaExiste = (int) $this->db
                ->where('recorrencia_id', $recId)
                ->where('recorrencia_competencia', $comp)
                ->count_all_results('lancamentos');
            if ($jaExiste > 0) {
                continue;
            }

            $diaVenc = min($ultimoDiaMes, max(1, (int) ($r['dia_vencimento'] ?? 10)));
            $dataVenc = sprintf('%04d-%02d-%02d', $ano, $mes, $diaVenc);
            $val = round((float) $r['valor'], 2);

            $this->db->insert('lancamentos', [
                'descricao' => mb_substr($r['descricao'] . ' (' . str_pad((string) $mes, 2, '0', STR_PAD_LEFT) . '/' . $ano . ')', 0, 250),
                'valor' => number_format($val, 2, '.', ''),
                'desconto' => '0.00',
                'valor_desconto' => number_format($val, 2, '.', ''),
                'tipo_desconto' => 'real',
                'data_vencimento' => $dataVenc,
                'data_pagamento' => null,
                'baixado' => 0,
                'cliente_fornecedor' => $r['fornecedor_nome'] ?: null,
                'forma_pgto' => $r['forma_pgto'] ?: null,
                'tipo' => 'despesa',
                'observacoes' => $r['observacoes'] ?: null,
                'clientes_id' => ! empty($r['fornecedor_id']) ? (int) $r['fornecedor_id'] : null,
                'usuarios_id' => $usuarioId > 0 ? $usuarioId : (int) ($r['usuarios_id'] ?: 1),
                'categoria_id' => ! empty($r['categoria_id']) ? (int) $r['categoria_id'] : null,
                'centro_custo_id' => ! empty($r['centro_custo_id']) ? (int) $r['centro_custo_id'] : null,
                'recorrencia_id' => $recId,
                'recorrencia_competencia' => $comp,
                'chave_pix' => $r['chave_pix'] ?: null,
                'status_titulo' => 'aberto',
            ]);
            $this->db->where('id', $recId)->update('financeiro_recorrencias', [
                'ultima_competencia_gerada' => $comp,
            ]);
            $gerados++;
        }

        return [
            'ok' => true,
            'competencia' => $comp,
            'gerados' => $gerados,
            'message' => $gerados > 0
                ? "{$gerados} despesa(s) fixa(s) gerada(s) para {$comp}."
                : "Nenhuma nova despesa pendente para {$comp}.",
        ];
    }

    // ================= FORNECEDORES =================
    public function listarFornecedores(string $busca = ''): array
    {
        $params = [];
        $where = 'c.fornecedor = 1';
        if (trim($busca) !== '') {
            $like = '%' . trim($busca) . '%';
            $where .= ' AND (c.nomeCliente LIKE ? OR c.documento LIKE ? OR c.telefone LIKE ? OR c.celular LIKE ? OR fm.razao_social LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $saldoSql = $this->sqlSaldoRestante();
        $rows = $this->db->query(
            "SELECT
                c.idClientes, c.nomeCliente, c.documento, c.telefone, c.celular, c.email, c.contato, c.saldo_credito,
                fm.razao_social, fm.inscricao_estadual, fm.chave_pix, fm.banco_info, fm.prazo_padrao_dias, fm.categoria_padrao_id, fm.observacoes AS meta_obs,
                COALESCE((SELECT SUM({$saldoSql}) FROM lancamentos l WHERE l.clientes_id = c.idClientes AND l.tipo = 'despesa' AND l.baixado = 0 AND COALESCE(l.status_titulo,'aberto') != 'cancelado'), 0) AS total_aberto,
                COALESCE((SELECT SUM(CASE WHEN COALESCE(l.valor_pago_acumulado,0) > 0 THEN l.valor_pago_acumulado ELSE l.valor END) FROM lancamentos l WHERE l.clientes_id = c.idClientes AND l.tipo = 'despesa' AND l.baixado = 1), 0) AS total_pago
             FROM clientes c
             LEFT JOIN fornecedores_meta fm ON fm.cliente_id = c.idClientes
             WHERE {$where}
             ORDER BY c.nomeCliente ASC
             LIMIT 200",
            $params
        )->result_array();

        return array_map(static function ($r) {
            return [
                'id' => (int) $r['idClientes'],
                'nome' => Contas_pagar_model::limparTexto($r['nomeCliente'] ?? ''),
                'razao_social' => Contas_pagar_model::limparTexto($r['razao_social'] ?? ''),
                'documento' => Contas_pagar_model::limparTexto($r['documento'] ?? ''),
                'inscricao_estadual' => Contas_pagar_model::limparTexto($r['inscricao_estadual'] ?? ''),
                'telefone' => Contas_pagar_model::limparTexto($r['telefone'] ?? ''),
                'celular' => Contas_pagar_model::limparTexto($r['celular'] ?? ''),
                'email' => Contas_pagar_model::limparTexto($r['email'] ?? ''),
                'contato' => Contas_pagar_model::limparTexto($r['contato'] ?? ''),
                'chave_pix' => Contas_pagar_model::limparTexto($r['chave_pix'] ?? ''),
                'banco_info' => Contas_pagar_model::limparTexto($r['banco_info'] ?? ''),
                'prazo_padrao_dias' => isset($r['prazo_padrao_dias']) ? (int) $r['prazo_padrao_dias'] : 30,
                'categoria_padrao_id' => ! empty($r['categoria_padrao_id']) ? (int) $r['categoria_padrao_id'] : null,
                'observacoes' => Contas_pagar_model::limparTexto($r['meta_obs'] ?? ''),
                'saldo_credito' => round((float) ($r['saldo_credito'] ?? 0), 2),
                'total_aberto' => round((float) ($r['total_aberto'] ?? 0), 2),
                'total_pago' => round((float) ($r['total_pago'] ?? 0), 2),
            ];
        }, $rows);
    }

    public function salvarFornecedor(array $dados): array
    {
        $id = (int) ($dados['id'] ?? 0);
        $nome = self::limparTexto($dados['nome'] ?? '', 250);
        if ($nome === '') {
            return ['ok' => false, 'message' => 'Informe o nome do fornecedor.'];
        }
        $doc = self::limparTexto($dados['documento'] ?? '', 20);
        $tel = self::limparTexto($dados['telefone'] ?? '', 20);
        $cel = self::limparTexto($dados['celular'] ?? '', 20);
        $email = self::limparTexto($dados['email'] ?? '', 100);
        $contato = self::limparTexto($dados['contato'] ?? '', 45);
        $pf = strlen(preg_replace('/\D/', '', $doc)) > 11 ? 0 : 1;

        $cliPayload = [
            'nomeCliente' => $nome,
            'documento' => $doc,
            'telefone' => $tel,
            'celular' => $cel,
            'email' => $email,
            'contato' => $contato,
            'pessoa_fisica' => $pf,
            'fornecedor' => 1,
        ];

        $this->db->trans_start();
        if ($id > 0) {
            $this->db->where('idClientes', $id)->update('clientes', $cliPayload);
        } else {
            $cliPayload['senha'] = '';
            $cliPayload['dataCadastro'] = date('Y-m-d');
            $cliPayload['rua'] = '';
            $cliPayload['numero'] = '';
            $cliPayload['bairro'] = '';
            $cliPayload['cidade'] = '';
            $cliPayload['estado'] = '';
            $cliPayload['cep'] = '';
            $cliPayload['complemento'] = '';
            $this->db->insert('clientes', $cliPayload);
            $id = (int) $this->db->insert_id();
        }

        $meta = [
            'cliente_id' => $id,
            'razao_social' => self::limparTexto($dados['razao_social'] ?? '', 180) ?: null,
            'inscricao_estadual' => self::limparTexto($dados['inscricao_estadual'] ?? '', 40) ?: null,
            'chave_pix' => self::limparTexto($dados['chave_pix'] ?? '', 160) ?: null,
            'banco_info' => self::limparTexto($dados['banco_info'] ?? '', 180) ?: null,
            'prazo_padrao_dias' => max(0, min(365, (int) ($dados['prazo_padrao_dias'] ?? 30))),
            'categoria_padrao_id' => ! empty($dados['categoria_padrao_id']) ? (int) $dados['categoria_padrao_id'] : null,
            'observacoes' => self::limparTexto($dados['observacoes'] ?? '') ?: null,
        ];
        $existeMeta = $this->db->where('cliente_id', $id)->count_all_results('fornecedores_meta') > 0;
        if ($existeMeta) {
            $this->db->where('cliente_id', $id)->update('fornecedores_meta', $meta);
        } else {
            $this->db->insert('fornecedores_meta', $meta);
        }
        $this->db->trans_complete();

        return [
            'ok' => $this->db->trans_status(),
            'id' => $id,
            'message' => 'Fornecedor salvo com sucesso.',
        ];
    }

    // ================= CATEGORIAS E CENTROS DE CUSTO =================
    public function listarCategorias(bool $apenasAtivas = false): array
    {
        if ($apenasAtivas) {
            $this->db->where('ativo', 1);
        }
        $rows = $this->db->order_by('ativo', 'DESC')->order_by('nome', 'ASC')->get('financeiro_categorias')->result_array();

        return array_map(static function ($r) {
            $r['id'] = (int) $r['id'];
            $r['ativo'] = (int) $r['ativo'] === 1;
            $r['nome'] = Contas_pagar_model::limparTexto($r['nome'] ?? '');
            return $r;
        }, $rows);
    }

    public function salvarCategoria(array $dados): array
    {
        $id = (int) ($dados['id'] ?? 0);
        $nome = self::limparTexto($dados['nome'] ?? '', 100);
        if ($nome === '') {
            return ['ok' => false, 'message' => 'Informe o nome da categoria.'];
        }
        $dreGrupo = in_array($dados['dre_grupo'] ?? '', ['cmv', 'despesa_operacional', 'impostos', 'financeira'], true)
            ? $dados['dre_grupo']
            : 'despesa_operacional';
        $cor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($dados['cor'] ?? '')) ? $dados['cor'] : '#475569';

        $payload = [
            'nome' => $nome,
            'tipo' => 'despesa',
            'dre_grupo' => $dreGrupo,
            'cor' => $cor,
            'ativo' => ! isset($dados['ativo']) || ! empty($dados['ativo']) ? 1 : 0,
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('financeiro_categorias', $payload);
            return ['ok' => true, 'id' => $id, 'message' => 'Categoria atualizada.'];
        }
        $this->db->insert('financeiro_categorias', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id(), 'message' => 'Categoria criada.'];
    }

    public function listarCentrosCusto(bool $apenasAtivos = false): array
    {
        if ($apenasAtivos) {
            $this->db->where('ativo', 1);
        }
        $rows = $this->db->order_by('ativo', 'DESC')->order_by('nome', 'ASC')->get('financeiro_centros_custo')->result_array();

        return array_map(static function ($r) {
            $r['id'] = (int) $r['id'];
            $r['ativo'] = (int) $r['ativo'] === 1;
            $r['nome'] = Contas_pagar_model::limparTexto($r['nome'] ?? '');
            $r['codigo'] = Contas_pagar_model::limparTexto($r['codigo'] ?? '');
            return $r;
        }, $rows);
    }

    public function salvarCentroCusto(array $dados): array
    {
        $id = (int) ($dados['id'] ?? 0);
        $nome = self::limparTexto($dados['nome'] ?? '', 80);
        if ($nome === '') {
            return ['ok' => false, 'message' => 'Informe o nome do centro de custo.'];
        }
        $payload = [
            'nome' => $nome,
            'codigo' => mb_strtoupper(self::limparTexto($dados['codigo'] ?? '', 20)) ?: null,
            'ativo' => ! isset($dados['ativo']) || ! empty($dados['ativo']) ? 1 : 0,
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('financeiro_centros_custo', $payload);
            return ['ok' => true, 'id' => $id, 'message' => 'Centro de custo atualizado.'];
        }
        $this->db->insert('financeiro_centros_custo', $payload);
        return ['ok' => true, 'id' => (int) $this->db->insert_id(), 'message' => 'Centro de custo criado.'];
    }

    private function somarMesesPreservandoDia(DateTimeImmutable $base, int $meses, int $diaDesejado): DateTimeImmutable
    {
        if ($meses === 0) {
            return $base;
        }
        $ano = (int) $base->format('Y');
        $mes = (int) $base->format('m') + $meses;
        while ($mes > 12) {
            $mes -= 12;
            $ano++;
        }
        $ultimoDia = (int) date('t', strtotime(sprintf('%04d-%02d-01', $ano, $mes)));
        $dia = min($ultimoDia, $diaDesejado);

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $ano, $mes, $dia));
    }
}
