<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Gerenciamento de Saldo / Crédito do Cliente, abatimento de débitos e histórico.
 *
 * @property CI_DB_mysqli_driver $db
 */
class Cliente_saldo_model extends CI_Model
{
    private static $schemaCheckedByDb = [];

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Garante de forma idempotente as colunas e tabelas necessárias para saldo de crédito.
     */
    public function ensureSchema()
    {
        $dbKey = (string) ($this->db->database ?? 'default');
        if (! empty(self::$schemaCheckedByDb[$dbKey])) {
            return;
        }
        $schemaChanged = false;

        if ($this->db->table_exists('clientes') && ! $this->db->field_exists('saldo_credito', 'clientes')) {
            $this->db->query('ALTER TABLE `clientes` ADD COLUMN `saldo_credito` DECIMAL(10,2) NOT NULL DEFAULT 0.00');
        }

        if ($this->db->table_exists('lancamentos')) {
            if (! $this->db->field_exists('os_id', 'lancamentos')) {
                $after = $this->db->field_exists('vendas_id', 'lancamentos') ? ' AFTER `vendas_id`' : '';
                $this->db->query("ALTER TABLE `lancamentos` ADD COLUMN `os_id` INT(11) NULL DEFAULT NULL{$after}");
            }

            if (! $this->db->field_exists('valor_avaria', 'lancamentos')) {
                $afterAvaria = $this->db->field_exists('valor_desconto', 'lancamentos') ? ' AFTER `valor_desconto`' : '';
                $this->db->query("ALTER TABLE `lancamentos` ADD COLUMN `valor_avaria` DECIMAL(10,2) NOT NULL DEFAULT 0.00{$afterAvaria}");
            }

            $idx = $this->db->query("SHOW INDEX FROM `lancamentos` WHERE Key_name = 'idx_lancamentos_os_id'")->result();
            if (empty($idx)) {
                $this->db->query('ALTER TABLE `lancamentos` ADD KEY `idx_lancamentos_os_id` (`os_id`)');
            }
        }

        if (! $this->db->table_exists('cliente_saldo_movimentacoes')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `cliente_saldo_movimentacoes` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `clientes_id` INT(11) NOT NULL,
                    `tipo` VARCHAR(30) NOT NULL,
                    `direcao` VARCHAR(10) NOT NULL,
                    `valor` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `saldo_anterior` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `saldo_posterior` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `origem_tipo` VARCHAR(20) NULL DEFAULT NULL,
                    `origem_id` INT(11) NULL DEFAULT NULL,
                    `lancamento_id` INT(11) NULL DEFAULT NULL,
                    `descricao` VARCHAR(255) NULL DEFAULT NULL,
                    `usuarios_id` INT(11) NULL DEFAULT NULL,
                    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_csm_cliente` (`clientes_id`, `criado_em`),
                    KEY `idx_csm_origem` (`origem_tipo`, `origem_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        if (! $this->db->table_exists('vendas_itens_cancelados')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `vendas_itens_cancelados` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `tipo_origem` VARCHAR(10) NOT NULL DEFAULT 'venda',
                    `vendas_id` INT(11) NULL DEFAULT NULL,
                    `os_id` INT(11) NULL DEFAULT NULL,
                    `clientes_id` INT(11) NULL DEFAULT NULL,
                    `produtos_id` INT(11) NOT NULL,
                    `produto_descricao` VARCHAR(255) NOT NULL,
                    `variacao_nome` VARCHAR(120) NULL DEFAULT NULL,
                    `quantidade` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
                    `valor_unitario` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `valor_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `custo_unitario` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `custo_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `contabilizar_custo` TINYINT(1) NOT NULL DEFAULT 1,
                    `motivo` VARCHAR(20) NOT NULL DEFAULT 'devolucao',
                    `retornou_estoque` TINYINT(1) NOT NULL DEFAULT 1,
                    `destino_financeiro` VARCHAR(30) NOT NULL DEFAULT 'sem_financeiro',
                    `valor_financeiro` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `detalhes_financeiros` VARCHAR(255) NULL DEFAULT NULL,
                    `observacao` VARCHAR(255) NULL DEFAULT NULL,
                    `fornecedor` VARCHAR(160) NULL DEFAULT NULL,
                    `troca_meta` TEXT NULL DEFAULT NULL,
                    `usuarios_id` INT(11) NULL DEFAULT NULL,
                    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_vic_venda` (`vendas_id`),
                    KEY `idx_vic_os` (`os_id`),
                    KEY `idx_vic_cliente` (`clientes_id`, `criado_em`),
                    KEY `idx_vic_produto` (`produtos_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        } else {
            if (! $this->db->field_exists('tipo_origem', 'vendas_itens_cancelados')) {
                $this->db->query("ALTER TABLE `vendas_itens_cancelados` ADD COLUMN `tipo_origem` VARCHAR(10) NOT NULL DEFAULT 'venda' AFTER `id`");
            }

            $colVenda = $this->db->query("SHOW COLUMNS FROM `vendas_itens_cancelados` LIKE 'vendas_id'")->row();
            if ($colVenda && strtoupper((string) ($colVenda->Null ?? '')) === 'NO') {
                $this->db->query('ALTER TABLE `vendas_itens_cancelados` MODIFY COLUMN `vendas_id` INT(11) NULL DEFAULT NULL');
            }

            if (! $this->db->field_exists('os_id', 'vendas_itens_cancelados')) {
                $this->db->query('ALTER TABLE `vendas_itens_cancelados` ADD COLUMN `os_id` INT(11) NULL DEFAULT NULL AFTER `vendas_id`');
            }

            $idxOs = $this->db->query("SHOW INDEX FROM `vendas_itens_cancelados` WHERE Key_name = 'idx_vic_os'")->result();
            if (empty($idxOs)) {
                $this->db->query('ALTER TABLE `vendas_itens_cancelados` ADD KEY `idx_vic_os` (`os_id`)');
            }

            if (! $this->db->field_exists('fornecedor', 'vendas_itens_cancelados')) {
                $afterForn = $this->db->field_exists('observacao', 'vendas_itens_cancelados') ? ' AFTER `observacao`' : '';
                $this->db->query("ALTER TABLE `vendas_itens_cancelados` ADD COLUMN `fornecedor` VARCHAR(160) NULL DEFAULT NULL{$afterForn}");
                $schemaChanged = true;
            }

            if (! $this->db->field_exists('contabilizar_custo', 'vendas_itens_cancelados')) {
                $afterCusto = $this->db->field_exists('custo_total', 'vendas_itens_cancelados') ? ' AFTER `custo_total`' : '';
                $this->db->query("ALTER TABLE `vendas_itens_cancelados` ADD COLUMN `contabilizar_custo` TINYINT(1) NOT NULL DEFAULT 1{$afterCusto}");
                $schemaChanged = true;
            }

            if (! $this->db->field_exists('troca_meta', 'vendas_itens_cancelados')) {
                $afterMeta = $this->db->field_exists('fornecedor', 'vendas_itens_cancelados') ? ' AFTER `fornecedor`' : '';
                $this->db->query("ALTER TABLE `vendas_itens_cancelados` ADD COLUMN `troca_meta` TEXT NULL DEFAULT NULL{$afterMeta}");
                $schemaChanged = true;
            }
        }

        if ($schemaChanged) {
            $this->db->data_cache = [];
        }

        self::$schemaCheckedByDb[$dbKey] = true;
    }

    /**
     * Soma o custo total de avarias/trocas contabilizadas como despesa para uma Venda ou O.S.
     */
    public function getCustoAvariasContabilizadasDocumento(string $docTipo, int $docId): float
    {
        if ($docId <= 0 || ! $this->db->table_exists('vendas_itens_cancelados')) {
            return 0.0;
        }

        $colFiltro = $docTipo === 'os' ? 'os_id' : 'vendas_id';
        $this->db->select('COALESCE(SUM(custo_total), 0) AS total_avaria')
            ->from('vendas_itens_cancelados')
            ->where($colFiltro, $docId)
            ->where('retornou_estoque', 0);

        if ($this->db->field_exists('contabilizar_custo', 'vendas_itens_cancelados')) {
            $this->db->where('contabilizar_custo', 1);
        }

        $row = $this->db->get()->row();

        return round((float) ($row->total_avaria ?? 0), 2);
    }

    /**
     * Calcula o valor líquido efetivo de um lançamento financeiro.
     */
    public static function valorLiquidoLancamento($row): float
    {
        if (! is_object($row)) {
            return 0.0;
        }

        $valor = (float) ($row->valor ?? 0);
        $desconto = (float) ($row->desconto ?? 0);
        $valorDesconto = (float) ($row->valor_desconto ?? 0);
        $tipoDesconto = (string) ($row->tipo_desconto ?? '');

        if ($valorDesconto > 0) {
            return round($valorDesconto, 2);
        }

        if ($desconto > 0) {
            if ($tipoDesconto === 'porcento') {
                return round(max(0.0, $valor - ($valor * $desconto / 100)), 2);
            }

            return round(max(0.0, $valor - $desconto), 2);
        }

        return round(max(0.0, $valor), 2);
    }

    private function limparTexto($val): string
    {
        return trim(html_entity_decode(strip_tags((string) ($val ?? '')), ENT_QUOTES, 'UTF-8'));
    }

    public function getSaldo($clienteId): float
    {
        $this->ensureSchema();
        $clienteId = (int) $clienteId;
        if ($clienteId <= 0) {
            return 0.0;
        }

        $row = $this->db->select('saldo_credito')
            ->from('clientes')
            ->where('idClientes', $clienteId)
            ->limit(1)
            ->get()
            ->row();

        return $row ? round(max(0.0, (float) $row->saldo_credito), 2) : 0.0;
    }

    public function getSaldoForUpdate($clienteId): float
    {
        $this->ensureSchema();
        $clienteId = (int) $clienteId;
        if ($clienteId <= 0) {
            return 0.0;
        }

        $row = $this->db->query('SELECT saldo_credito FROM clientes WHERE idClientes = ? LIMIT 1 FOR UPDATE', [$clienteId])->row();

        return $row ? round(max(0.0, (float) $row->saldo_credito), 2) : 0.0;
    }

    /**
     * Retorna todos os lançamentos vinculados a uma Venda ou O.S.
     */
    public function getLancamentosDocumento($tipo, $docId, $docRow = null): array
    {
        $this->ensureSchema();
        $docId = (int) $docId;
        if ($docId <= 0) {
            return [];
        }

        $tipoNorm = strtolower(trim((string) $tipo));
        $this->db->from('lancamentos');

        if ($tipoNorm === 'venda') {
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

        $this->db->order_by('idLancamentos', 'ASC');

        return $this->db->get()->result() ?: [];
    }

    /**
     * Lista lançamentos de receita em aberto (baixado = 0) do cliente.
     */
    public function getDebitosAbertosCliente($clienteId, array $excluirLancIds = []): array
    {
        $this->ensureSchema();
        $clienteId = (int) $clienteId;
        if ($clienteId <= 0) {
            return [];
        }

        $excluirIds = array_values(array_filter(array_map('intval', $excluirLancIds), static function ($v) {
            return $v > 0;
        }));

        $this->db->from('lancamentos')
            ->where('clientes_id', $clienteId)
            ->where('tipo', 'receita')
            ->where('baixado', 0);

        if (! empty($excluirIds)) {
            $this->db->where_not_in('idLancamentos', $excluirIds);
        }

        $this->db->order_by('data_vencimento', 'ASC')
            ->order_by('idLancamentos', 'ASC');

        $rows = $this->db->get()->result() ?: [];
        $lista = [];
        foreach ($rows as $row) {
            $val = self::valorLiquidoLancamento($row);
            if ($val <= 0.009) {
                continue;
            }
            $lista[] = [
                'id' => (int) $row->idLancamentos,
                'descricao' => $this->limparTexto($row->descricao ?? ('Lançamento #' . (int) $row->idLancamentos)),
                'vencimento' => ! empty($row->data_vencimento) && $row->data_vencimento !== '0000-00-00'
                    ? date('d/m/Y', strtotime((string) $row->data_vencimento))
                    : '—',
                'vencimento_iso' => (string) ($row->data_vencimento ?? ''),
                'valor' => $val,
                'row' => $row,
            ];
        }

        return $lista;
    }

    /**
     * Retorna o resumo financeiro necessário para decisão de cancelamento de Venda/OS.
     */
    public function getResumoCancelamento($tipo, $docId, $docRow): array
    {
        $this->ensureSchema();
        $docId = (int) $docId;
        $tipoNorm = strtolower(trim((string) $tipo)) === 'os' ? 'os' : 'venda';
        $lancs = $this->getLancamentosDocumento($tipoNorm, $docId, $docRow);

        $valorPago = 0.0;
        $valorPendenteDoc = 0.0;
        $despesaPagaBruta = 0.0;
        $docLancIds = [];

        foreach ($lancs as $l) {
            $docLancIds[] = (int) $l->idLancamentos;
            $tipoL = strtolower((string) ($l->tipo ?? ''));
            $liq = self::valorLiquidoLancamento($l);
            if ($tipoL === 'despesa') {
                if ((int) ($l->baixado ?? 0) === 1) {
                    $despesaPagaBruta += $liq;
                }
                continue;
            }
            if ($tipoL !== 'receita') {
                continue;
            }
            if ((int) ($l->baixado ?? 0) === 1) {
                $valorPago += $liq;
            } else {
                $valorPendenteDoc += $liq;
            }
        }

        $valorPago = round($valorPago, 2);
        $valorPendenteDoc = round($valorPendenteDoc, 2);

        $custoAvarias = $this->getCustoAvariasContabilizadasDocumento($tipoNorm, (int) $docId);
        $despesaPaga = round(max(0.0, $despesaPagaBruta - $custoAvarias), 2);

        $outrasDespesasPendTotal = 0.0;
        if ($despesaPaga > 0.009) {
            $qOutras = $this->db->select('valor, desconto, tipo_desconto, valor_desconto')
                ->from('lancamentos')
                ->where('tipo', 'despesa')
                ->where('baixado', 0);
            if (! empty($docLancIds)) {
                $qOutras->where_not_in('idLancamentos', $docLancIds);
            }
            foreach (($qOutras->get()->result() ?: []) as $odr) {
                $outrasDespesasPendTotal += self::valorLiquidoLancamento($odr);
            }
            $outrasDespesasPendTotal = round($outrasDespesasPendTotal, 2);
        }

        $clienteId = is_object($docRow) ? (int) ($docRow->clientes_id ?? 0) : 0;
        $clienteRow = null;
        if ($clienteId > 0) {
            $clienteRow = $this->db->select('idClientes, nomeCliente, saldo_credito')
                ->from('clientes')
                ->where('idClientes', $clienteId)
                ->limit(1)
                ->get()
                ->row();
        }

        $clienteNome = $clienteRow
            ? $this->limparTexto($clienteRow->nomeCliente)
            : (is_object($docRow) ? $this->limparTexto($docRow->nomeCliente ?? '') : '');
        $saldoAtual = $clienteRow ? round(max(0.0, (float) $clienteRow->saldo_credito), 2) : 0.0;
        $isConsumidorFinal = mb_strtolower($clienteNome, 'UTF-8') === 'consumidor final';

        $debitosFull = $clienteId > 0 ? $this->getDebitosAbertosCliente($clienteId, $docLancIds) : [];
        $debitosPublic = [];
        $totalDebitos = 0.0;
        foreach ($debitosFull as $d) {
            $totalDebitos += (float) $d['valor'];
            $debitosPublic[] = [
                'id' => $d['id'],
                'descricao' => $d['descricao'],
                'vencimento' => $d['vencimento'],
                'valor' => $d['valor'],
            ];
        }
        $totalDebitos = round($totalDebitos, 2);

        return [
            'precisa_decisao' => $valorPago > 0.009,
            'tipo' => $tipoNorm,
            'id' => $docId,
            'titulo' => ($tipoNorm === 'os' ? 'O.S. Nº ' : 'Venda Nº ') . $docId,
            'clientes_id' => $clienteId,
            'cliente_nome' => $clienteNome ?: 'Cliente',
            'is_consumidor_final' => $isConsumidorFinal,
            'valor_pago' => $valorPago,
            'valor_pendente_doc' => $valorPendenteDoc,
            'despesa_paga' => $despesaPaga,
            'outras_despesas_pendentes_total' => $outrasDespesasPendTotal,
            'saldo_credito_atual' => $saldoAtual,
            'debitos_abertos' => $debitosPublic,
            'total_debitos' => $totalDebitos,
            'doc_lancamento_ids' => $docLancIds,
        ];
    }

    /**
     * Retorna resumo financeiro consolidado do cliente para a ficha.
     */
    public function getResumoCliente($clienteId): array
    {
        $this->ensureSchema();
        $clienteId = (int) $clienteId;
        $saldo = $this->getSaldo($clienteId);
        $debitos = $this->getDebitosAbertosCliente($clienteId);
        $totalDebitos = 0.0;
        foreach ($debitos as $d) {
            $totalDebitos += (float) $d['valor'];
        }
        $totalDebitos = round($totalDebitos, 2);

        return [
            'saldo_credito' => $saldo,
            'debitos_abertos' => $debitos,
            'qtd_debitos' => count($debitos),
            'total_debitos' => $totalDebitos,
            'saldo_liquido' => round($saldo - $totalDebitos, 2),
        ];
    }

    public function countMovimentacoes($clienteId): int
    {
        $this->ensureSchema();
        $clienteId = (int) $clienteId;
        if ($clienteId <= 0) {
            return 0;
        }

        $this->db->where('clientes_id', $clienteId);

        return (int) $this->db->count_all_results('cliente_saldo_movimentacoes');
    }

    public function getMovimentacoesPaginado($clienteId, $limit = 15, $offset = 0): array
    {
        $this->ensureSchema();
        $clienteId = (int) $clienteId;
        if ($clienteId <= 0) {
            return [];
        }

        $this->db->select('csm.*, usuarios.nome AS usuario_nome')
            ->from('cliente_saldo_movimentacoes AS csm')
            ->join('usuarios', 'usuarios.idUsuarios = csm.usuarios_id', 'left')
            ->where('csm.clientes_id', $clienteId)
            ->order_by('csm.id', 'DESC')
            ->limit(max(1, (int) $limit), max(0, (int) $offset));

        return $this->db->get()->result() ?: [];
    }

    /**
     * Reaproveita o valor já pago de despesa estornada abatendo outras despesas pendentes
     * (priorizando custos automáticos de produtos e vencimentos mais antigos).
     */
    private function abaterOutrasDespesasPendentes(float $sobraPaga, array $excluirIds, string $rotuloDoc): array
    {
        $resumo = [
            'sobra_paga' => round(max(0.0, $sobraPaga), 2),
            'credito_aplicado' => 0.0,
            'credito_restante' => round(max(0.0, $sobraPaga), 2),
            'despesas_abatidas' => [],
        ];
        if ($sobraPaga <= 0.004) {
            return $resumo;
        }

        $this->db->from('lancamentos')
            ->where('tipo', 'despesa')
            ->where('baixado', 0);
        $excluir = array_values(array_filter(array_map('intval', $excluirIds), static fn ($v) => $v > 0));
        if (! empty($excluir)) {
            $this->db->where_not_in('idLancamentos', $excluir);
        }
        $this->db->order_by("(CASE WHEN cliente_fornecedor = 'Custo Automático' OR descricao LIKE '%Produtos%' THEN 0 ELSE 1 END)", 'ASC', false)
            ->order_by('data_vencimento', 'ASC')
            ->order_by('idLancamentos', 'ASC');
        $outrasPendentes = $this->db->get()->result() ?: [];

        $restanteCredito = round($sobraPaga, 2);
        $hoje = date('Y-m-d');

        foreach ($outrasPendentes as $odp) {
            if ($restanteCredito <= 0.004) {
                break;
            }
            $liqOdp = self::valorLiquidoLancamento($odp);
            if ($liqOdp <= 0.004) {
                continue;
            }
            $obsOdp = trim((string) ($odp->observacoes ?? ''));

            if ($restanteCredito < $liqOdp - 0.004) {
                $brutoOdp = (float) ($odp->valor ?? 0);
                if ($brutoOdp < $liqOdp) {
                    $brutoOdp = $liqOdp;
                }
                $novoLiqOdp = round($liqOdp - $restanteCredito, 2);
                $novoDescOdp = round(max(0.0, $brutoOdp - $novoLiqOdp), 2);
                $notaCred = 'Descontado R$ ' . number_format($restanteCredito, 2, ',', '.') . ' (crédito de despesa paga em ' . $rotuloDoc . ')';
                $novaObsOdp = $obsOdp !== '' ? $obsOdp . ' | ' . $notaCred : $notaCred;

                $this->db->where('idLancamentos', (int) $odp->idLancamentos)->update('lancamentos', [
                    'desconto' => $novoDescOdp,
                    'tipo_desconto' => 'real',
                    'valor_desconto' => $novoLiqOdp,
                    'baixado' => 0,
                    'observacoes' => $novaObsOdp,
                ]);

                $resumo['credito_aplicado'] = round($resumo['credito_aplicado'] + $restanteCredito, 2);
                $resumo['despesas_abatidas'][] = '#' . (int) $odp->idLancamentos . ' (' . $odp->descricao . ') - R$ ' . number_format($restanteCredito, 2, ',', '.');
                $restanteCredito = 0.0;
            } else {
                $notaCred = 'Quitado com crédito de despesa paga em ' . $rotuloDoc . ' (R$ ' . number_format($liqOdp, 2, ',', '.') . ')';
                $novaObsOdp = $obsOdp !== '' ? $obsOdp . ' | ' . $notaCred : $notaCred;

                $this->db->where('idLancamentos', (int) $odp->idLancamentos)->update('lancamentos', [
                    'valor_desconto' => $liqOdp,
                    'baixado' => 1,
                    'data_pagamento' => $hoje,
                    'observacoes' => $novaObsOdp,
                ]);

                $resumo['credito_aplicado'] = round($resumo['credito_aplicado'] + $liqOdp, 2);
                $resumo['despesas_abatidas'][] = '#' . (int) $odp->idLancamentos . ' (' . $odp->descricao . ') - Quitado R$ ' . number_format($liqOdp, 2, ',', '.');
                $restanteCredito = round($restanteCredito - $liqOdp, 2);
            }
        }

        $resumo['credito_restante'] = round(max(0.0, $restanteCredito), 2);

        return $resumo;
    }

    /**
     * Remove os lançamentos financeiros pertencentes ao documento cancelado/excluído.
     * Em cancelamentos (com $manterAvarias = true), preserva o custo de avarias já registradas
     * e opcionalmente abate despesas pagas estornadas em outras despesas pendentes.
     */
    public function removerLancamentosDocumento(
        $tipo,
        $docId,
        $docRow = null,
        bool $manterAvarias = true,
        bool $abaterDespesaPaga = false,
        ?array &$resumoDespesa = null
    ): int {
        $resumoDespesa = [
            'sobra_paga' => 0.0,
            'credito_aplicado' => 0.0,
            'credito_restante' => 0.0,
            'despesas_abatidas' => [],
        ];

        $lancs = $this->getLancamentosDocumento($tipo, $docId, $docRow);
        if (empty($lancs)) {
            return 0;
        }

        $tipoNorm = strtolower(trim((string) $tipo)) === 'os' ? 'os' : 'venda';
        $rotuloDoc = $tipoNorm === 'os' ? ('O.S. Nº ' . (int) $docId) : ('Venda Nº ' . (int) $docId);
        $idsDoc = [];
        $totalDespesaPaga = 0.0;
        foreach ($lancs as $l) {
            $idsDoc[] = (int) $l->idLancamentos;
            if (strtolower((string) ($l->tipo ?? '')) === 'despesa' && (int) ($l->baixado ?? 0) === 1) {
                $totalDespesaPaga += self::valorLiquidoLancamento($l);
            }
        }
        $totalDespesaPaga = round($totalDespesaPaga, 2);

        $custoAvarias = $manterAvarias ? $this->getCustoAvariasContabilizadasDocumento($tipoNorm, (int) $docId) : 0.0;

        $affected = 0;

        if ($custoAvarias <= 0.004) {
            $this->db->where_in('idLancamentos', $idsDoc)->delete('lancamentos');
            $affected = (int) $this->db->affected_rows();
        } else {
            $idsParaRemover = [];
            $despesasProdutos = [];
            foreach ($lancs as $l) {
                $idL = (int) $l->idLancamentos;
                $tipoL = strtolower((string) ($l->tipo ?? ''));
                $descL = (string) ($l->descricao ?? '');
                if ($tipoL === 'despesa' && ($tipoNorm === 'venda' || stripos($descL, 'Serviços') === false)) {
                    $despesasProdutos[] = $l;
                } else {
                    $idsParaRemover[] = $idL;
                }
            }

            if (! empty($despesasProdutos)) {
                $dp0 = $despesasProdutos[0];
                $upd = [
                    'valor' => $custoAvarias,
                    'desconto' => 0.00,
                    'tipo_desconto' => 'real',
                    'valor_desconto' => $custoAvarias,
                ];
                if ($this->db->field_exists('valor_avaria', 'lancamentos')) {
                    $upd['valor_avaria'] = $custoAvarias;
                }
                $this->db->where('idLancamentos', (int) $dp0->idLancamentos)->update('lancamentos', $upd);

                for ($i = 1; $i < count($despesasProdutos); $i++) {
                    $idsParaRemover[] = (int) $despesasProdutos[$i]->idLancamentos;
                }
            }

            if (! empty($idsParaRemover)) {
                $this->db->where_in('idLancamentos', $idsParaRemover)->delete('lancamentos');
                $affected = (int) $this->db->affected_rows();
            }
        }

        if ($manterAvarias && $abaterDespesaPaga) {
            $sobraPaga = round(max(0.0, $totalDespesaPaga - $custoAvarias), 2);
            if ($sobraPaga > 0.004) {
                $resumoDespesa = $this->abaterOutrasDespesasPendentes($sobraPaga, $idsDoc, $rotuloDoc);
            }
        }

        return $affected;
    }

    /**
     * Credita valor no saldo do cliente e registra movimentação.
     */
    public function creditar(
        $clienteId,
        $valor,
        $tipo,
        $origemTipo = null,
        $origemId = null,
        $descricao = '',
        $usuarioId = null,
        $lancamentoId = null
    ): array {
        $this->ensureSchema();
        $clienteId = (int) $clienteId;
        $valor = round((float) $valor, 2);

        if ($clienteId <= 0 || $valor <= 0.009) {
            return ['ok' => false, 'msg' => 'Cliente ou valor inválido para crédito.'];
        }

        $saldoAnterior = $this->getSaldoForUpdate($clienteId);
        $saldoPosterior = round($saldoAnterior + $valor, 2);

        $this->db->where('idClientes', $clienteId)
            ->update('clientes', ['saldo_credito' => $saldoPosterior]);

        $this->db->insert('cliente_saldo_movimentacoes', [
            'clientes_id' => $clienteId,
            'tipo' => mb_substr((string) $tipo, 0, 30),
            'direcao' => 'entrada',
            'valor' => $valor,
            'saldo_anterior' => $saldoAnterior,
            'saldo_posterior' => $saldoPosterior,
            'origem_tipo' => $origemTipo ? mb_substr((string) $origemTipo, 0, 20) : null,
            'origem_id' => $origemId ? (int) $origemId : null,
            'lancamento_id' => $lancamentoId ? (int) $lancamentoId : null,
            'descricao' => mb_substr($this->limparTexto($descricao), 0, 255),
            'usuarios_id' => $usuarioId ? (int) $usuarioId : null,
        ]);

        return [
            'ok' => true,
            'saldo_anterior' => $saldoAnterior,
            'saldo_posterior' => $saldoPosterior,
            'movimentacao_id' => (int) $this->db->insert_id(),
        ];
    }

    /**
     * Debita valor do saldo de crédito do cliente e registra movimentação.
     */
    public function debitar(
        $clienteId,
        $valor,
        $tipo,
        $origemTipo = null,
        $origemId = null,
        $descricao = '',
        $usuarioId = null,
        $lancamentoId = null
    ): array {
        $this->ensureSchema();
        $clienteId = (int) $clienteId;
        $valor = round((float) $valor, 2);

        if ($clienteId <= 0 || $valor <= 0.009) {
            return ['ok' => false, 'msg' => 'Cliente ou valor inválido para débito de saldo.'];
        }

        $saldoAnterior = $this->getSaldoForUpdate($clienteId);
        if ($valor - $saldoAnterior > 0.009) {
            return [
                'ok' => false,
                'msg' => 'Saldo de crédito insuficiente (disponível: R$ ' . number_format($saldoAnterior, 2, ',', '.') . ').',
                'saldo_atual' => $saldoAnterior,
            ];
        }

        $saldoPosterior = round(max(0.0, $saldoAnterior - $valor), 2);
        $this->db->where('idClientes', $clienteId)
            ->update('clientes', ['saldo_credito' => $saldoPosterior]);

        $this->db->insert('cliente_saldo_movimentacoes', [
            'clientes_id' => $clienteId,
            'tipo' => mb_substr((string) $tipo, 0, 30),
            'direcao' => 'saida',
            'valor' => $valor,
            'saldo_anterior' => $saldoAnterior,
            'saldo_posterior' => $saldoPosterior,
            'origem_tipo' => $origemTipo ? mb_substr((string) $origemTipo, 0, 20) : null,
            'origem_id' => $origemId ? (int) $origemId : null,
            'lancamento_id' => $lancamentoId ? (int) $lancamentoId : null,
            'descricao' => mb_substr($this->limparTexto($descricao), 0, 255),
            'usuarios_id' => $usuarioId ? (int) $usuarioId : null,
        ]);

        return [
            'ok' => true,
            'saldo_anterior' => $saldoAnterior,
            'saldo_posterior' => $saldoPosterior,
            'movimentacao_id' => (int) $this->db->insert_id(),
        ];
    }

    /**
     * Usa o saldo de crédito disponível para quitar/abater débitos em aberto do cliente (do mais antigo ao mais novo).
     */
    public function abaterDebitosComSaldo(
        $clienteId,
        $usuarioId = null,
        array $excluirLancIds = [],
        $origemTipo = 'manual',
        $origemId = null
    ): array {
        $this->ensureSchema();
        $clienteId = (int) $clienteId;
        $saldoDisp = $this->getSaldoForUpdate($clienteId);

        if ($clienteId <= 0 || $saldoDisp <= 0.009) {
            return [
                'valor_abatido' => 0.0,
                'quitados' => 0,
                'parciais' => 0,
                'saldo_final' => $saldoDisp,
            ];
        }

        $debitos = $this->getDebitosAbertosCliente($clienteId, $excluirLancIds);
        $valorAbatido = 0.0;
        $quitados = 0;
        $parciais = 0;
        $hoje = date('Y-m-d');
        $hojeBr = date('d/m/Y');

        foreach ($debitos as $deb) {
            if ($saldoDisp <= 0.009) {
                break;
            }

            $valDeb = (float) $deb['valor'];
            $orig = $deb['row'];

            if ($saldoDisp >= $valDeb - 0.009) {
                $abater = $valDeb;
                $obsAtual = trim((string) ($orig->observacoes ?? ''));
                $nota = '[Quitado com Crédito do Cliente em ' . $hojeBr . ']';
                $obsNova = $obsAtual !== '' ? ($obsAtual . ' | ' . $nota) : $nota;

                $this->db->where('idLancamentos', $deb['id'])->update('lancamentos', [
                    'baixado' => 1,
                    'data_pagamento' => $hoje,
                    'forma_pgto' => 'Crédito do Cliente',
                    'observacoes' => $obsNova,
                ]);
                $ciVend = &get_instance();
                $ciVend->load->model('vendedores_model');
                $ciVend->vendedores_model->sincronizarCarteiraPorLancamento($orig, false);

                $debRes = $this->debitar(
                    $clienteId,
                    $abater,
                    'abatimento_debito',
                    $origemTipo,
                    $origemId,
                    'Abatimento de débito: ' . $deb['descricao'],
                    $usuarioId,
                    $deb['id']
                );

                if ($debRes['ok']) {
                    $saldoDisp = (float) $debRes['saldo_posterior'];
                    $valorAbatido = round($valorAbatido + $abater, 2);
                    $quitados++;
                }
            } else {
                $abater = round($saldoDisp, 2);
                $brutoOrig = (float) ($orig->valor ?? 0);
                if ($brutoOrig <= 0) {
                    $brutoOrig = $valDeb;
                }
                $brutoPago = round($brutoOrig * ($abater / $valDeb), 2);
                $descPago = round(max(0.0, $brutoPago - $abater), 2);
                $valRest = round(max(0.0, $valDeb - $abater), 2);
                $brutoRest = round(max($valRest, $brutoOrig - $brutoPago), 2);
                $descRest = round(max(0.0, $brutoRest - $valRest), 2);

                $obsAtual = trim((string) ($orig->observacoes ?? ''));
                $nota = '[Abatido R$ ' . number_format($abater, 2, ',', '.') . ' com Crédito do Cliente em ' . $hojeBr . ']';
                $obsNova = $obsAtual !== '' ? ($obsAtual . ' | ' . $nota) : $nota;

                $this->db->where('idLancamentos', $deb['id'])->update('lancamentos', [
                    'valor' => $brutoRest,
                    'desconto' => $descRest,
                    'tipo_desconto' => 'real',
                    'valor_desconto' => $valRest,
                    'observacoes' => $obsNova,
                ]);

                $novoLancData = [
                    'descricao' => mb_substr($deb['descricao'] . ' - Abatimento (Crédito)', 0, 255),
                    'valor' => $brutoPago,
                    'desconto' => $descPago,
                    'tipo_desconto' => 'real',
                    'valor_desconto' => $abater,
                    'data_vencimento' => ! empty($orig->data_vencimento) && $orig->data_vencimento !== '0000-00-00' ? $orig->data_vencimento : $hoje,
                    'data_pagamento' => $hoje,
                    'baixado' => 1,
                    'cliente_fornecedor' => $orig->cliente_fornecedor ?? '',
                    'forma_pgto' => 'Crédito do Cliente',
                    'tipo' => 'receita',
                    'observacoes' => 'Abatimento parcial via Crédito do Cliente (Ref. Lanç. #' . $deb['id'] . ')',
                    'clientes_id' => $clienteId,
                    'vendas_id' => $orig->vendas_id ?? null,
                    'usuarios_id' => $usuarioId ? (int) $usuarioId : ($orig->usuarios_id ?? null),
                ];
                if ($this->db->field_exists('os_id', 'lancamentos')) {
                    $novoLancData['os_id'] = $orig->os_id ?? null;
                }

                $this->db->insert('lancamentos', $novoLancData);
                $novoLancId = (int) $this->db->insert_id();

                $debRes = $this->debitar(
                    $clienteId,
                    $abater,
                    'abatimento_debito',
                    $origemTipo,
                    $origemId,
                    'Abatimento parcial de débito: ' . $deb['descricao'],
                    $usuarioId,
                    $novoLancId
                );

                if ($debRes['ok']) {
                    $saldoDisp = (float) $debRes['saldo_posterior'];
                    $valorAbatido = round($valorAbatido + $abater, 2);
                    $parciais++;
                }
                break;
            }
        }

        return [
            'valor_abatido' => $valorAbatido,
            'quitados' => $quitados,
            'parciais' => $parciais,
            'saldo_final' => round($saldoDisp, 2),
        ];
    }

    /**
     * Processa o estorno financeiro do cancelamento de Venda/OS e aplica devolução ou crédito + abatimento.
     */
    public function processarCancelamentoPago($tipo, $docId, $docRow, $destino, $abaterDebitos, $usuarioId): array
    {
        $resumo = $this->getResumoCancelamento($tipo, $docId, $docRow);
        $resDesp = [];
        $this->removerLancamentosDocumento($tipo, $docId, $docRow, true, true, $resDesp);

        $valorPago = (float) $resumo['valor_pago'];
        $clienteId = (int) $resumo['clientes_id'];
        $saldoAtual = (float) $resumo['saldo_credito_atual'];
        $extrasDesp = [
            'sobra_despesa_paga' => (float) ($resDesp['sobra_paga'] ?? 0.0),
            'despesa_credito_aplicado' => (float) ($resDesp['credito_aplicado'] ?? 0.0),
            'despesa_credito_restante' => (float) ($resDesp['credito_restante'] ?? 0.0),
            'despesas_abatidas' => $resDesp['despesas_abatidas'] ?? [],
        ];

        if ($valorPago <= 0.009) {
            return [
                'destino' => 'sem_pagamento',
                'valor_pago' => 0.0,
                'valor_devolvido' => 0.0,
                'valor_creditado' => 0.0,
                'valor_abatido' => 0.0,
                'quitados' => 0,
                'parciais' => 0,
                'saldo_final' => $saldoAtual,
            ] + $extrasDesp;
        }

        $destinoNorm = $destino === 'credito' ? 'credito' : 'devolucao';
        if ($destinoNorm === 'devolucao' || $clienteId <= 0) {
            return [
                'destino' => 'devolucao',
                'valor_pago' => $valorPago,
                'valor_devolvido' => $valorPago,
                'valor_creditado' => 0.0,
                'valor_abatido' => 0.0,
                'quitados' => 0,
                'parciais' => 0,
                'saldo_final' => $saldoAtual,
            ] + $extrasDesp;
        }

        $tipoNorm = $resumo['tipo'];
        $descOrigem = $tipoNorm === 'os'
            ? ('Crédito por cancelamento da O.S. Nº ' . (int) $docId)
            : ('Crédito por cancelamento da Venda Nº ' . (int) $docId);

        $credRes = $this->creditar(
            $clienteId,
            $valorPago,
            'credito_cancelamento',
            $tipoNorm,
            $docId,
            $descOrigem,
            $usuarioId
        );

        $saldoFinal = $credRes['ok'] ? (float) $credRes['saldo_posterior'] : $saldoAtual;
        $abatRes = [
            'valor_abatido' => 0.0,
            'quitados' => 0,
            'parciais' => 0,
            'saldo_final' => $saldoFinal,
        ];

        if ($abaterDebitos) {
            $abatRes = $this->abaterDebitosComSaldo($clienteId, $usuarioId, [], $tipoNorm, $docId);
            $saldoFinal = (float) $abatRes['saldo_final'];
        }

        return [
            'destino' => 'credito',
            'valor_pago' => $valorPago,
            'valor_devolvido' => 0.0,
            'valor_creditado' => $valorPago,
            'valor_abatido' => (float) $abatRes['valor_abatido'],
            'quitados' => (int) $abatRes['quitados'],
            'parciais' => (int) $abatRes['parciais'],
            'saldo_final' => $saldoFinal,
        ] + $extrasDesp;
    }

    /**
     * Registra devolução em dinheiro/PIX no histórico de movimentações do cliente sem alterar o saldo de crédito.
     */
    public function registrarDevolucaoDinheiro(
        $clienteId,
        $valor,
        $origemTipo = null,
        $origemId = null,
        $descricao = '',
        $usuarioId = null,
        $lancamentoId = null
    ): array {
        $this->ensureSchema();
        $clienteId = (int) $clienteId;
        $valor = round((float) $valor, 2);

        if ($clienteId <= 0 || $valor <= 0.009) {
            return ['ok' => false, 'msg' => 'Cliente ou valor inválido para registro de devolução.'];
        }

        $saldoAtual = $this->getSaldo($clienteId);

        $this->db->insert('cliente_saldo_movimentacoes', [
            'clientes_id' => $clienteId,
            'tipo' => 'devolucao_dinheiro',
            'direcao' => 'neutro',
            'valor' => $valor,
            'saldo_anterior' => $saldoAtual,
            'saldo_posterior' => $saldoAtual,
            'origem_tipo' => $origemTipo ? mb_substr((string) $origemTipo, 0, 20) : null,
            'origem_id' => $origemId ? (int) $origemId : null,
            'lancamento_id' => $lancamentoId ? (int) $lancamentoId : null,
            'descricao' => mb_substr($this->limparTexto($descricao), 0, 255),
            'usuarios_id' => $usuarioId ? (int) $usuarioId : null,
        ]);

        return [
            'ok' => true,
            'saldo_atual' => $saldoAtual,
            'movimentacao_id' => (int) $this->db->insert_id(),
        ];
    }

    /**
     * Abate débitos em aberto do cliente (todos ou os IDs selecionados) até o limite de $valorMaximo.
     */
    public function abaterDebitosSelecionados(
        $clienteId,
        $valorMaximo,
        array $debitoIds = [],
        $usuarioId = null,
        array $excluirLancIds = [],
        $origemTipo = 'venda',
        $origemId = null,
        $notaOrigem = ''
    ): array {
        $this->ensureSchema();
        $clienteId = (int) $clienteId;
        $saldoDisp = $this->getSaldoForUpdate($clienteId);
        $limite = round(min($saldoDisp, max(0.0, (float) $valorMaximo)), 2);

        if ($clienteId <= 0 || $limite <= 0.009) {
            return [
                'valor_abatido' => 0.0,
                'quitados' => 0,
                'parciais' => 0,
                'detalhes' => [],
                'saldo_final' => $saldoDisp,
            ];
        }

        $debitos = $this->getDebitosAbertosCliente($clienteId, $excluirLancIds);
        $filtroIds = array_values(array_filter(array_map('intval', $debitoIds), static function ($v) {
            return $v > 0;
        }));
        if (! empty($filtroIds)) {
            $debitos = array_values(array_filter($debitos, static function ($d) use ($filtroIds) {
                return in_array((int) $d['id'], $filtroIds, true);
            }));
        }

        $valorRestante = $limite;
        $valorAbatido = 0.0;
        $quitados = 0;
        $parciais = 0;
        $detalhes = [];
        $hoje = date('Y-m-d');
        $hojeBr = date('d/m/Y');
        $sufixoNota = trim((string) $notaOrigem) !== '' ? (' via crédito de ' . trim((string) $notaOrigem)) : '';

        foreach ($debitos as $deb) {
            if ($valorRestante <= 0.009) {
                break;
            }

            $valDeb = (float) $deb['valor'];
            $orig = $deb['row'];

            if ($valorRestante >= $valDeb - 0.009) {
                $abater = $valDeb;
                $obsAtual = trim((string) ($orig->observacoes ?? ''));
                $nota = '[Quitado com Crédito do Cliente em ' . $hojeBr . $sufixoNota . ']';
                $obsNova = $obsAtual !== '' ? ($obsAtual . ' | ' . $nota) : $nota;

                $this->db->where('idLancamentos', $deb['id'])->update('lancamentos', [
                    'baixado' => 1,
                    'data_pagamento' => $hoje,
                    'forma_pgto' => 'Crédito do Cliente',
                    'observacoes' => $obsNova,
                ]);
                $ciVend = &get_instance();
                $ciVend->load->model('vendedores_model');
                $ciVend->vendedores_model->sincronizarCarteiraPorLancamento($orig, false);

                $debRes = $this->debitar(
                    $clienteId,
                    $abater,
                    'abatimento_debito',
                    $origemTipo,
                    $origemId,
                    'Abatimento de débito: ' . $deb['descricao'],
                    $usuarioId,
                    $deb['id']
                );

                if ($debRes['ok']) {
                    $valorRestante = round(max(0.0, $valorRestante - $abater), 2);
                    $valorAbatido = round($valorAbatido + $abater, 2);
                    $quitados++;
                    $detalhes[] = '#' . $deb['id'] . ' (' . $deb['descricao'] . ') — Quitado R$ ' . number_format($abater, 2, ',', '.');
                }
            } else {
                $abater = round($valorRestante, 2);
                $brutoOrig = (float) ($orig->valor ?? 0);
                if ($brutoOrig <= 0) {
                    $brutoOrig = $valDeb;
                }
                $brutoPago = round($brutoOrig * ($abater / $valDeb), 2);
                $descPago = round(max(0.0, $brutoPago - $abater), 2);
                $valRest = round(max(0.0, $valDeb - $abater), 2);
                $brutoRest = round(max($valRest, $brutoOrig - $brutoPago), 2);
                $descRest = round(max(0.0, $brutoRest - $valRest), 2);

                $obsAtual = trim((string) ($orig->observacoes ?? ''));
                $nota = '[Abatido R$ ' . number_format($abater, 2, ',', '.') . ' com Crédito do Cliente em ' . $hojeBr . $sufixoNota . ']';
                $obsNova = $obsAtual !== '' ? ($obsAtual . ' | ' . $nota) : $nota;

                $this->db->where('idLancamentos', $deb['id'])->update('lancamentos', [
                    'valor' => $brutoRest,
                    'desconto' => $descRest,
                    'tipo_desconto' => 'real',
                    'valor_desconto' => $valRest,
                    'observacoes' => $obsNova,
                ]);

                $novoLancData = [
                    'descricao' => mb_substr($deb['descricao'] . ' - Abatimento (Crédito)', 0, 255),
                    'valor' => $brutoPago,
                    'desconto' => $descPago,
                    'tipo_desconto' => 'real',
                    'valor_desconto' => $abater,
                    'data_vencimento' => ! empty($orig->data_vencimento) && $orig->data_vencimento !== '0000-00-00' ? $orig->data_vencimento : $hoje,
                    'data_pagamento' => $hoje,
                    'baixado' => 1,
                    'cliente_fornecedor' => $orig->cliente_fornecedor ?? '',
                    'forma_pgto' => 'Crédito do Cliente',
                    'tipo' => 'receita',
                    'observacoes' => 'Abatimento parcial via Crédito do Cliente (Ref. Lanç. #' . $deb['id'] . ')',
                    'clientes_id' => $clienteId,
                    'vendas_id' => $orig->vendas_id ?? null,
                    'usuarios_id' => $usuarioId ? (int) $usuarioId : ($orig->usuarios_id ?? null),
                ];
                if ($this->db->field_exists('os_id', 'lancamentos')) {
                    $novoLancData['os_id'] = $orig->os_id ?? null;
                }

                $this->db->insert('lancamentos', $novoLancData);
                $novoLancId = (int) $this->db->insert_id();

                $debRes = $this->debitar(
                    $clienteId,
                    $abater,
                    'abatimento_debito',
                    $origemTipo,
                    $origemId,
                    'Abatimento parcial de débito: ' . $deb['descricao'],
                    $usuarioId,
                    $novoLancId
                );

                if ($debRes['ok']) {
                    $valorRestante = round(max(0.0, $valorRestante - $abater), 2);
                    $valorAbatido = round($valorAbatido + $abater, 2);
                    $parciais++;
                    $detalhes[] = '#' . $deb['id'] . ' (' . $deb['descricao'] . ') — Abatido R$ ' . number_format($abater, 2, ',', '.');
                }
                break;
            }
        }

        return [
            'valor_abatido' => $valorAbatido,
            'quitados' => $quitados,
            'parciais' => $parciais,
            'detalhes' => $detalhes,
            'saldo_final' => $this->getSaldo($clienteId),
        ];
    }

    /**
     * Registra cancelamento de item (venda ou O.S., devolução ou avaria) para exibição na nota e na ficha do cliente.
     */
    public function registrarItemCancelado(array $dados): int
    {
        $this->ensureSchema();

        $tipoOrigem = ($dados['tipo_origem'] ?? '') === 'os' || (! empty($dados['os_id']) && empty($dados['vendas_id']))
            ? 'os'
            : 'venda';

        $motivoRaw = strtolower(trim((string) ($dados['motivo'] ?? 'devolucao')));
        $motivoValido = in_array($motivoRaw, ['devolucao', 'avaria', 'troca'], true) ? $motivoRaw : 'devolucao';

        $row = [
            'tipo_origem' => $tipoOrigem,
            'vendas_id' => ! empty($dados['vendas_id']) ? (int) $dados['vendas_id'] : null,
            'os_id' => ! empty($dados['os_id']) ? (int) $dados['os_id'] : null,
            'clientes_id' => ! empty($dados['clientes_id']) ? (int) $dados['clientes_id'] : null,
            'produtos_id' => (int) ($dados['produtos_id'] ?? 0),
            'produto_descricao' => mb_substr($this->limparTexto($dados['produto_descricao'] ?? 'Produto'), 0, 255),
            'variacao_nome' => ! empty($dados['variacao_nome']) ? mb_substr($this->limparTexto($dados['variacao_nome']), 0, 120) : null,
            'quantidade' => round((float) ($dados['quantidade'] ?? 1), 2),
            'valor_unitario' => round((float) ($dados['valor_unitario'] ?? 0), 2),
            'valor_total' => round((float) ($dados['valor_total'] ?? 0), 2),
            'custo_unitario' => round((float) ($dados['custo_unitario'] ?? 0), 2),
            'custo_total' => round((float) ($dados['custo_total'] ?? 0), 2),
            'motivo' => $motivoValido,
            'retornou_estoque' => ! empty($dados['retornou_estoque']) ? 1 : 0,
            'destino_financeiro' => mb_substr((string) ($dados['destino_financeiro'] ?? 'sem_financeiro'), 0, 30),
            'valor_financeiro' => round((float) ($dados['valor_financeiro'] ?? 0), 2),
            'detalhes_financeiros' => ! empty($dados['detalhes_financeiros']) ? mb_substr($this->limparTexto($dados['detalhes_financeiros']), 0, 255) : null,
            'observacao' => ! empty($dados['observacao']) ? mb_substr($this->limparTexto($dados['observacao']), 0, 255) : null,
            'fornecedor' => ! empty($dados['fornecedor']) ? mb_substr($this->limparTexto($dados['fornecedor']), 0, 160) : null,
            'usuarios_id' => ! empty($dados['usuarios_id']) ? (int) $dados['usuarios_id'] : null,
        ];

        if ($this->db->field_exists('contabilizar_custo', 'vendas_itens_cancelados')) {
            $row['contabilizar_custo'] = array_key_exists('contabilizar_custo', $dados)
                ? (! empty($dados['contabilizar_custo']) ? 1 : 0)
                : 1;
        }

        if ($this->db->field_exists('troca_meta', 'vendas_itens_cancelados') && ! empty($dados['troca_meta'])) {
            $row['troca_meta'] = is_string($dados['troca_meta'])
                ? $dados['troca_meta']
                : json_encode($dados['troca_meta'], JSON_UNESCAPED_UNICODE);
        }

        $this->db->insert('vendas_itens_cancelados', $row);

        return (int) $this->db->insert_id();
    }

    public function getItensCanceladosPorVenda($vendaId): array
    {
        $this->ensureSchema();
        $vendaId = (int) $vendaId;
        if ($vendaId <= 0) {
            return [];
        }

        $this->db->select('vic.*, usuarios.nome AS usuario_nome')
            ->from('vendas_itens_cancelados AS vic')
            ->join('usuarios', 'usuarios.idUsuarios = vic.usuarios_id', 'left')
            ->where('vic.vendas_id', $vendaId)
            ->order_by('vic.id', 'ASC');

        return $this->db->get()->result() ?: [];
    }

    public function getItensCanceladosPorOs($osId): array
    {
        $this->ensureSchema();
        $osId = (int) $osId;
        if ($osId <= 0) {
            return [];
        }

        $this->db->select('vic.*, usuarios.nome AS usuario_nome')
            ->from('vendas_itens_cancelados AS vic')
            ->join('usuarios', 'usuarios.idUsuarios = vic.usuarios_id', 'left')
            ->where('vic.os_id', $osId)
            ->order_by('vic.id', 'ASC');

        return $this->db->get()->result() ?: [];
    }

    public function countItensCanceladosCliente($clienteId): int
    {
        $this->ensureSchema();
        $clienteId = (int) $clienteId;
        if ($clienteId <= 0) {
            return 0;
        }

        $this->db->where('clientes_id', $clienteId);

        return (int) $this->db->count_all_results('vendas_itens_cancelados');
    }

    public function getItensCanceladosClientePaginado($clienteId, $limit = 15, $offset = 0): array
    {
        $this->ensureSchema();
        $clienteId = (int) $clienteId;
        if ($clienteId <= 0) {
            return [];
        }

        $this->db->select('vic.*, usuarios.nome AS usuario_nome')
            ->from('vendas_itens_cancelados AS vic')
            ->join('usuarios', 'usuarios.idUsuarios = vic.usuarios_id', 'left')
            ->where('vic.clientes_id', $clienteId)
            ->order_by('vic.id', 'DESC')
            ->limit(max(1, (int) $limit), max(0, (int) $offset));

        return $this->db->get()->result() ?: [];
    }

    public function deleteByCliente($clienteId)
    {
        $this->ensureSchema();
        $clienteId = (int) $clienteId;
        if ($clienteId > 0) {
            $this->db->where('clientes_id', $clienteId)->delete('cliente_saldo_movimentacoes');
            $this->db->where('clientes_id', $clienteId)->delete('vendas_itens_cancelados');
        }
    }

    /**
     * Formata mensagem objetiva de retorno após cancelamento de Venda/O.S.
     */
    public static function formatarMensagemCancelamento(string $docLabel, array $proc): string
    {
        $fmt = static function ($v) {
            return 'R$ ' . number_format((float) $v, 2, ',', '.');
        };
        $destino = (string) ($proc['destino'] ?? 'sem_pagamento');
        if ($destino === 'devolucao') {
            $msg = $docLabel . ' cancelada! Valor pago de ' . $fmt($proc['valor_devolvido'] ?? 0) . ' marcado para devolução ao cliente.';
        } elseif ($destino === 'credito') {
            $msg = $docLabel . ' cancelada! Crédito de ' . $fmt($proc['valor_creditado'] ?? 0) . ' lançado no saldo do cliente.';
            if ((float) ($proc['valor_abatido'] ?? 0) > 0.009) {
                $msg .= ' Abatido ' . $fmt($proc['valor_abatido']) . ' em débitos em aberto.';
            }
            $msg .= ' Saldo atual: ' . $fmt($proc['saldo_final'] ?? 0) . '.';
        } else {
            $msg = $docLabel . ' cancelada com sucesso!';
        }

        $sobraDesp = (float) ($proc['sobra_despesa_paga'] ?? 0.0);
        $aplicDesp = (float) ($proc['despesa_credito_aplicado'] ?? 0.0);
        $restDesp = (float) ($proc['despesa_credito_restante'] ?? 0.0);
        if ($sobraDesp > 0.004) {
            if ($aplicDesp > 0.004) {
                $msg .= ' Despesa paga estornada (' . $fmt($sobraDesp) . '): abatido ' . $fmt($aplicDesp) . ' em despesa(s) pendente(s)';
                if ($restDesp > 0.004) {
                    $msg .= ' (restante não utilizado: ' . $fmt($restDesp) . ')';
                }
                $msg .= '.';
            } else {
                $msg .= ' Despesa paga de ' . $fmt($sobraDesp) . ' estornada (nenhuma outra despesa pendente para abater).';
            }
        }

        return $msg;
    }
}
