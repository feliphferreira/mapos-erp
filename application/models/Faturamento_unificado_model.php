<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Fonte única de cálculo de faturamento, contagem de documentos e Curva ABC
 * para Dashboard Inicial, Central de Relatórios e Desempenho Gerencial.
 *
 * Opera sempre sobre a conexão ativa ($this->db), mantendo total compatibilidade
 * com o switch de unidades do Multi-Lojas.
 */
class Faturamento_unificado_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Apura faturamento bruto, descontos, faturamento líquido, custos, documentos,
     * produtos, serviços, avulsos, clientes, evolução diária e Curva ABC
     * usando uma única regra canônica para todas as telas.
     */
    public function apurarPeriodo(array $filtros): array
    {
        $dataInicial = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($filtros['dataInicial'] ?? ''))
            ? (string) $filtros['dataInicial']
            : date('Y-m-01');
        $dataFinal = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($filtros['dataFinal'] ?? ''))
            ? (string) $filtros['dataFinal']
            : date('Y-m-d');
        if ($dataFinal < $dataInicial) {
            [$dataInicial, $dataFinal] = [$dataFinal, $dataInicial];
        }

        $origem = in_array((string) ($filtros['origem'] ?? ''), ['venda', 'os'], true) ? (string) $filtros['origem'] : '';
        $situacao = in_array((string) ($filtros['situacao'] ?? ''), ['faturados', 'todos_ativos'], true) ? (string) $filtros['situacao'] : 'todos_ativos';
        $categoria = trim((string) ($filtros['categoria'] ?? ''));
        $busca = mb_strtolower(trim((string) ($filtros['busca'] ?? '')), 'UTF-8');
        $incluirDetalhes = ! array_key_exists('incluir_detalhes', $filtros) || ! empty($filtros['incluir_detalhes']);

        $hasVarTable = $this->db->table_exists('produtos_variacoes');
        $hasVarVenda = $this->db->table_exists('itens_de_vendas') && $this->db->field_exists('variacao_id', 'itens_de_vendas');
        $hasVarNomeVenda = $this->db->table_exists('itens_de_vendas') && $this->db->field_exists('variacao_nome', 'itens_de_vendas');
        $hasCustoVenda = $this->db->table_exists('itens_de_vendas') && $this->db->field_exists('preco_compra', 'itens_de_vendas');
        $hasVarOs = $this->db->table_exists('produtos_os') && $this->db->field_exists('variacao_id', 'produtos_os');
        $hasVarNomeOs = $this->db->table_exists('produtos_os') && $this->db->field_exists('variacao_nome', 'produtos_os');
        $hasCustoOs = $this->db->table_exists('produtos_os') && $this->db->field_exists('preco_compra', 'produtos_os');
        $hasCatProd = $this->db->table_exists('produtos') && $this->db->field_exists('categoria', 'produtos');
        $hasAtivoProd = $this->db->table_exists('produtos') && $this->db->field_exists('ativo', 'produtos');
        $hasCtrlEstProd = $this->db->table_exists('produtos') && $this->db->field_exists('controla_estoque', 'produtos');
        $hasTemVarProd = $this->db->table_exists('produtos') && $this->db->field_exists('tem_variacoes', 'produtos');
        $hasDataFatOs = $this->db->table_exists('os') && $this->db->field_exists('data_faturamento', 'os');
        $hasCustoServOs = $this->db->table_exists('servicos_os') && $this->db->field_exists('preco_custo', 'servicos_os');
        $hasCustoServ = $this->db->table_exists('servicos') && $this->db->field_exists('precoCusto', 'servicos');

        $categoriasLista = [];
        $prodsMap = [];
        $varsMap = [];
        $varsByProd = [];

        if ($incluirDetalhes && $this->db->table_exists('produtos')) {
            if ($hasCatProd) {
                $catRows = $this->db->query(
                    "SELECT DISTINCT TRIM(categoria) AS cat FROM produtos WHERE categoria IS NOT NULL AND TRIM(categoria) != '' ORDER BY cat ASC"
                )->result_array();
                foreach ($catRows as $cr) {
                    $categoriasLista[] = (string) $cr['cat'];
                }
            }

            $prodSelect = 'idProdutos, descricao, precoCompra, precoVenda, estoque'
                . ($hasCatProd ? ', categoria' : ", '' AS categoria")
                . ($hasAtivoProd ? ', COALESCE(ativo, 1) AS ativo' : ', 1 AS ativo')
                . ($hasCtrlEstProd ? ', COALESCE(controla_estoque, 1) AS controla_estoque' : ', 1 AS controla_estoque')
                . ($hasTemVarProd ? ', COALESCE(tem_variacoes, 0) AS tem_variacoes' : ', 0 AS tem_variacoes');
            $prodsRaw = $this->db->select($prodSelect, false)->get('produtos')->result_array();
            foreach ($prodsRaw as $pr) {
                $prodsMap[(int) $pr['idProdutos']] = $pr;
            }

            if ($hasVarTable) {
                $varsRaw = $this->db->get('produtos_variacoes')->result_array();
                foreach ($varsRaw as $vr) {
                    $vid = (int) $vr['id'];
                    $pid = (int) $vr['produtos_id'];
                    $varsMap[$vid] = $vr;
                    $varsByProd[$pid][] = $vr;
                }
            }
        }

        $produtosAgg = [];
        $abcExtraAgg = [];
        $clientesAgg = [];
        $evolucaoAgg = [];
        $docsContados = [];

        $faturamentoBrutoProd = 0.0;
        $faturamentoBrutoServ = 0.0;
        $faturamentoBrutoAvulso = 0.0;
        $descontosTotal = 0.0;
        $faturamentoLiquidoProd = 0.0;
        $faturamentoLiquidoServ = 0.0;
        $faturamentoLiquidoAvulso = 0.0;
        $custoTotalProd = 0.0;
        $custoTotalServ = 0.0;
        $qtdItensTotal = 0.0;

        $addEvolucao = static function (string $dia, float $fat, float $lucro) use (&$evolucaoAgg, $incluirDetalhes): void {
            if (! $incluirDetalhes || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dia)) {
                return;
            }
            if (! isset($evolucaoAgg[$dia])) {
                $evolucaoAgg[$dia] = ['data' => $dia, 'faturamento' => 0.0, 'lucro' => 0.0];
            }
            $evolucaoAgg[$dia]['faturamento'] += $fat;
            $evolucaoAgg[$dia]['lucro'] += $lucro;
        };

        $addCliente = static function (int $cid, string $nome, string $docKey, string $dia, float $fat, float $custo) use (&$clientesAgg, $incluirDetalhes): void {
            if (! $incluirDetalhes) {
                return;
            }
            $key = $cid > 0 ? ('c:' . $cid) : ('n:' . mb_strtolower(trim($nome ?: 'Avulso'), 'UTF-8'));
            if (! isset($clientesAgg[$key])) {
                $clientesAgg[$key] = [
                    'clientes_id' => $cid,
                    'nome' => trim($nome) !== '' ? trim($nome) : 'Consumidor / Avulso',
                    'docs' => [],
                    'faturamento' => 0.0,
                    'custo' => 0.0,
                    'lucro' => 0.0,
                    'ultima_compra' => $dia,
                ];
            }
            $clientesAgg[$key]['docs'][$docKey] = true;
            $clientesAgg[$key]['faturamento'] += $fat;
            $clientesAgg[$key]['custo'] += $custo;
            $clientesAgg[$key]['lucro'] += ($fat - $custo);
            if ($dia > $clientesAgg[$key]['ultima_compra']) {
                $clientesAgg[$key]['ultima_compra'] = $dia;
            }
        };

        $addAbcExtra = static function (string $key, string $descricao, string $catLabel, float $qtd, float $fat, float $custo, string $tipoItem) use (&$abcExtraAgg, $incluirDetalhes): void {
            if (! $incluirDetalhes) {
                return;
            }
            if (! isset($abcExtraAgg[$key])) {
                $abcExtraAgg[$key] = [
                    'produtos_id' => 0,
                    'variacao_id' => 0,
                    'tipo_item' => $tipoItem,
                    'descricao' => $descricao,
                    'variacao_nome' => '',
                    'categoria' => $catLabel,
                    'qtd_vendida' => 0.0,
                    'faturamento_liquido' => 0.0,
                    'custo_total' => 0.0,
                    'lucro' => 0.0,
                    'estoque_atual' => 0,
                    'origem_vendas' => 0.0,
                    'origem_os' => 0.0,
                ];
            }
            $abcExtraAgg[$key]['qtd_vendida'] += $qtd;
            $abcExtraAgg[$key]['faturamento_liquido'] += $fat;
            $abcExtraAgg[$key]['custo_total'] += $custo;
            $abcExtraAgg[$key]['lucro'] += ($fat - $custo);
        };

        // ------------------------------------------------------------------
        // 1. VENDAS (itens + cabeçalhos sem itens detalhados)
        // ------------------------------------------------------------------
        if (($origem === '' || $origem === 'venda') && $this->db->table_exists('vendas')) {
            $condSitVenda = $situacao === 'faturados' ? 'AND v.faturado = 1' : '';
            $selVarV = ($hasVarVenda ? 'iv.variacao_id' : '0') . ' AS variacao_id';
            $selVarNomeV = ($hasVarNomeVenda ? "COALESCE(iv.variacao_nome, '')" : "''") . ' AS variacao_nome';
            $selCustoV = ($hasCustoVenda ? 'iv.preco_compra' : 'NULL') . ' AS item_custo';

            $vendasHeaders = $this->db->query(
                "SELECT
                    v.idVendas AS doc_id,
                    DATE(v.dataVenda) AS data_doc,
                    v.clientes_id,
                    COALESCE(c.nomeCliente, '') AS nome_cliente,
                    COALESCE(v.valorTotal, 0) AS doc_bruto,
                    COALESCE(v.valor_desconto, 0) AS doc_liq
                 FROM vendas v
                 LEFT JOIN clientes c ON c.idClientes = v.clientes_id
                 WHERE DATE(v.dataVenda) >= ?
                   AND DATE(v.dataVenda) <= ?
                   AND LOWER(COALESCE(v.status, '')) != 'cancelado'
                   {$condSitVenda}
                 ORDER BY v.idVendas ASC",
                [$dataInicial, $dataFinal]
            )->result_array();

            $byVenda = [];
            if (! empty($vendasHeaders) && $this->db->table_exists('itens_de_vendas')) {
                $vendaIds = array_map(static fn ($vh) => (int) $vh['doc_id'], $vendasHeaders);
                foreach (array_chunk($vendaIds, 500) as $chunk) {
                    $inSql = implode(',', $chunk);
                    $rowsChunk = $this->db->query(
                        "SELECT
                            iv.vendas_id AS doc_id,
                            iv.produtos_id,
                            iv.quantidade,
                            iv.preco,
                            iv.subTotal,
                            {$selVarV},
                            {$selVarNomeV},
                            {$selCustoV}
                         FROM itens_de_vendas iv
                         WHERE iv.vendas_id IN ({$inSql})"
                    )->result_array();
                    foreach ($rowsChunk as $rc) {
                        $byVenda[(int) $rc['doc_id']][] = $rc;
                    }
                }
            }

            foreach ($vendasHeaders as $vh) {
                $docId = (int) $vh['doc_id'];
                $dataDoc = (string) ($vh['data_doc'] ?? '');
                $docKey = 'V:' . $docId;
                $docBrutoRaw = (float) ($vh['doc_bruto'] ?? 0);
                $docLiqRaw = (float) ($vh['doc_liq'] ?? 0);
                $linhas = $byVenda[$docId] ?? [];

                if (empty($linhas)) {
                    // Venda sem itens detalhados: contabiliza valor do cabeçalho quando sem filtro de categoria/busca
                    if ($categoria === '' && $busca === '') {
                        $liqDoc = $docLiqRaw > 0 ? $docLiqRaw : max(0.0, $docBrutoRaw);
                        $brutoDoc = max($docBrutoRaw, $liqDoc);
                        $descDoc = max(0.0, $brutoDoc - $liqDoc);
                        if ($liqDoc > 0.004 || $brutoDoc > 0.004) {
                            $docsContados[$docKey] = true;
                            $faturamentoBrutoAvulso += $brutoDoc;
                            $descontosTotal += $descDoc;
                            $faturamentoLiquidoAvulso += $liqDoc;
                            $addEvolucao($dataDoc, $liqDoc, $liqDoc);
                            $addCliente((int) ($vh['clientes_id'] ?? 0), (string) ($vh['nome_cliente'] ?? ''), $docKey, $dataDoc, $liqDoc, 0.0);
                            $addAbcExtra('avulso:venda', 'Vendas sem item detalhado', 'Avulsos', 1.0, $liqDoc, 0.0, 'avulso');
                        }
                    }
                    continue;
                }

                $somaItens = 0.0;
                foreach ($linhas as $ln) {
                    $qtd = max(0.0, (float) ($ln['quantidade'] ?? 0));
                    $sub = (float) ($ln['subTotal'] ?? 0);
                    $somaItens += $sub > 0 ? $sub : ((float) ($ln['preco'] ?? 0) * $qtd);
                }
                $fatorDesc = ($docLiqRaw > 0 && $somaItens > 0.004 && $docLiqRaw < $somaItens) ? ($docLiqRaw / $somaItens) : 1.0;

                foreach ($linhas as $ln) {
                    $pid = (int) ($ln['produtos_id'] ?? 0);
                    $vid = (int) ($ln['variacao_id'] ?? 0);
                    $pInfo = $prodsMap[$pid] ?? null;
                    $vInfo = ($vid > 0 && isset($varsMap[$vid])) ? $varsMap[$vid] : null;
                    $catItem = trim((string) ($pInfo['categoria'] ?? ''));
                    if ($categoria !== '' && strcasecmp($catItem, $categoria) !== 0) {
                        continue;
                    }
                    $descBase = (string) ($pInfo['descricao'] ?? ('Produto #' . $pid));
                    $vNome = trim((string) ($ln['variacao_nome'] ?: ($vInfo['nome'] ?? '')));
                    if ($busca !== '') {
                        $labelBusca = mb_strtolower($descBase . ' ' . $vNome . ' ' . $catItem, 'UTF-8');
                        if (mb_strpos($labelBusca, $busca) === false) {
                            continue;
                        }
                    }

                    $qtd = max(0.0, (float) ($ln['quantidade'] ?? 0));
                    $brutoItem = (float) ($ln['subTotal'] ?? 0);
                    if ($brutoItem <= 0) {
                        $brutoItem = (float) ($ln['preco'] ?? 0) * $qtd;
                    }
                    $liqItem = $brutoItem * $fatorDesc;
                    $descItem = max(0.0, $brutoItem - $liqItem);

                    $custoUnit = 0.0;
                    if ($incluirDetalhes) {
                        if ($ln['item_custo'] !== null && (float) $ln['item_custo'] > 0) {
                            $custoUnit = (float) $ln['item_custo'];
                        } elseif ($vInfo && (float) ($vInfo['precoCompra'] ?? 0) > 0) {
                            $custoUnit = (float) $vInfo['precoCompra'];
                        } elseif ($pInfo) {
                            $custoUnit = (float) ($pInfo['precoCompra'] ?? 0);
                        }
                    }
                    $custoItem = $custoUnit * $qtd;
                    $lucroItem = $liqItem - $custoItem;

                    $docsContados[$docKey] = true;
                    $faturamentoBrutoProd += $brutoItem;
                    $descontosTotal += $descItem;
                    $faturamentoLiquidoProd += $liqItem;
                    $custoTotalProd += $custoItem;
                    $qtdItensTotal += $qtd;

                    if ($incluirDetalhes) {
                        $addEvolucao($dataDoc, $liqItem, $lucroItem);
                        $addCliente((int) ($vh['clientes_id'] ?? 0), (string) ($vh['nome_cliente'] ?? ''), $docKey, $dataDoc, $liqItem, $custoItem);

                        $pKey = $pid . ':' . ($vid > 0 ? $vid : ($vNome !== '' ? mb_strtolower($vNome, 'UTF-8') : '0'));
                        if (! isset($produtosAgg[$pKey])) {
                            $estAtual = $vInfo ? (int) ($vInfo['estoque'] ?? 0) : (int) ($pInfo['estoque'] ?? 0);
                            $produtosAgg[$pKey] = [
                                'produtos_id' => $pid,
                                'variacao_id' => $vid,
                                'tipo_item' => 'produto',
                                'descricao' => $descBase,
                                'variacao_nome' => $vNome,
                                'categoria' => $catItem !== '' ? $catItem : 'Sem categoria',
                                'qtd_vendida' => 0.0,
                                'faturamento_liquido' => 0.0,
                                'custo_total' => 0.0,
                                'lucro' => 0.0,
                                'estoque_atual' => $estAtual,
                                'origem_vendas' => 0.0,
                                'origem_os' => 0.0,
                            ];
                        }
                        $produtosAgg[$pKey]['qtd_vendida'] += $qtd;
                        $produtosAgg[$pKey]['origem_vendas'] += $qtd;
                        $produtosAgg[$pKey]['faturamento_liquido'] += $liqItem;
                        $produtosAgg[$pKey]['custo_total'] += $custoItem;
                        $produtosAgg[$pKey]['lucro'] += $lucroItem;
                    }
                }
            }
        }

        // ------------------------------------------------------------------
        // 2. ORDENS DE SERVIÇO (produtos + serviços + cabeçalhos sem itens)
        // ------------------------------------------------------------------
        if (($origem === '' || $origem === 'os') && $this->db->table_exists('os')) {
            $condSitOs = $situacao === 'faturados' ? 'AND o.faturado = 1' : '';
            $dataExprOs = $hasDataFatOs
                ? "DATE(COALESCE(NULLIF(o.data_faturamento, '0000-00-00'), NULLIF(o.dataFinal, '0000-00-00'), o.dataInicial))"
                : "DATE(COALESCE(NULLIF(o.dataFinal, '0000-00-00'), o.dataInicial))";

            $osHeaders = $this->db->query(
                "SELECT
                    o.idOs AS doc_id,
                    {$dataExprOs} AS data_doc,
                    o.clientes_id,
                    COALESCE(c.nomeCliente, '') AS nome_cliente,
                    COALESCE(o.valorTotal, 0) AS doc_bruto,
                    COALESCE(o.valor_desconto, 0) AS doc_liq
                 FROM os o
                 LEFT JOIN clientes c ON c.idClientes = o.clientes_id
                 WHERE {$dataExprOs} >= ?
                   AND {$dataExprOs} <= ?
                   AND LOWER(COALESCE(o.status, '')) != 'cancelado'
                   {$condSitOs}
                 ORDER BY o.idOs ASC",
                [$dataInicial, $dataFinal]
            )->result_array();

            $osProdsByDoc = [];
            $osServsByDoc = [];

            if (! empty($osHeaders)) {
                $osIds = array_map(static fn ($oh) => (int) $oh['doc_id'], $osHeaders);
                $selVarO = ($hasVarOs ? 'po.variacao_id' : '0') . ' AS variacao_id';
                $selVarNomeO = ($hasVarNomeOs ? "COALESCE(po.variacao_nome, '')" : "''") . ' AS variacao_nome';
                $selCustoO = ($hasCustoOs ? 'po.preco_compra' : 'NULL') . ' AS item_custo';
                $selCustoServ = $hasCustoServOs
                    ? ($hasCustoServ ? 'COALESCE(NULLIF(so.preco_custo, 0), s.precoCusto, 0)' : 'COALESCE(so.preco_custo, 0)')
                    : ($hasCustoServ ? 'COALESCE(s.precoCusto, 0)' : '0');

                foreach (array_chunk($osIds, 500) as $chunk) {
                    $inSql = implode(',', $chunk);
                    if ($this->db->table_exists('produtos_os')) {
                        $rowsP = $this->db->query(
                            "SELECT
                                po.os_id AS doc_id,
                                po.produtos_id,
                                po.quantidade,
                                po.preco,
                                po.subTotal,
                                {$selVarO},
                                {$selVarNomeO},
                                {$selCustoO}
                             FROM produtos_os po
                             WHERE po.os_id IN ({$inSql})"
                        )->result_array();
                        foreach ($rowsP as $rp) {
                            $osProdsByDoc[(int) $rp['doc_id']][] = $rp;
                        }
                    }

                    if ($this->db->table_exists('servicos_os')) {
                        $rowsS = $this->db->query(
                            "SELECT
                                so.os_id AS doc_id,
                                so.servicos_id,
                                COALESCE(s.nome, 'Serviço avulso') AS servico_nome,
                                so.quantidade,
                                so.preco,
                                CASE WHEN COALESCE(so.desconto, 0) > 0 THEN so.subTotal ELSE COALESCE(NULLIF(so.subTotal, 0), so.preco * COALESCE(NULLIF(so.quantidade, 0), 1)) END AS sub_calc,
                                {$selCustoServ} AS custo_unit
                             FROM servicos_os so
                             LEFT JOIN servicos s ON s.idServicos = so.servicos_id
                             WHERE so.os_id IN ({$inSql})"
                        )->result_array();
                        foreach ($rowsS as $rs) {
                            $osServsByDoc[(int) $rs['doc_id']][] = $rs;
                        }
                    }
                }
            }

            foreach ($osHeaders as $oh) {
                $docId = (int) $oh['doc_id'];
                $dataDoc = (string) ($oh['data_doc'] ?? '');
                $docKey = 'O:' . $docId;
                $docBrutoRaw = (float) ($oh['doc_bruto'] ?? 0);
                $docLiqRaw = (float) ($oh['doc_liq'] ?? 0);
                $prodsDoc = $osProdsByDoc[$docId] ?? [];
                $servsDoc = $osServsByDoc[$docId] ?? [];

                if (empty($prodsDoc) && empty($servsDoc)) {
                    if ($categoria === '' && $busca === '') {
                        $liqDoc = $docLiqRaw > 0 ? $docLiqRaw : max(0.0, $docBrutoRaw);
                        $brutoDoc = max($docBrutoRaw, $liqDoc);
                        $descDoc = max(0.0, $brutoDoc - $liqDoc);
                        if ($liqDoc > 0.004 || $brutoDoc > 0.004) {
                            $docsContados[$docKey] = true;
                            $faturamentoBrutoAvulso += $brutoDoc;
                            $descontosTotal += $descDoc;
                            $faturamentoLiquidoAvulso += $liqDoc;
                            $addEvolucao($dataDoc, $liqDoc, $liqDoc);
                            $addCliente((int) ($oh['clientes_id'] ?? 0), (string) ($oh['nome_cliente'] ?? ''), $docKey, $dataDoc, $liqDoc, 0.0);
                            $addAbcExtra('avulso:os', 'O.S. sem item detalhado', 'Avulsos', 1.0, $liqDoc, 0.0, 'avulso');
                        }
                    }
                    continue;
                }

                $somaDoc = 0.0;
                foreach ($prodsDoc as $ln) {
                    $qtd = max(0.0, (float) ($ln['quantidade'] ?? 0));
                    $sub = (float) ($ln['subTotal'] ?? 0);
                    $somaDoc += $sub > 0 ? $sub : ((float) ($ln['preco'] ?? 0) * $qtd);
                }
                foreach ($servsDoc as $ln) {
                    $somaDoc += (float) ($ln['sub_calc'] ?? 0);
                }
                $fatorDesc = ($docLiqRaw > 0 && $somaDoc > 0.004 && $docLiqRaw < $somaDoc) ? ($docLiqRaw / $somaDoc) : 1.0;

                foreach ($prodsDoc as $ln) {
                    $pid = (int) ($ln['produtos_id'] ?? 0);
                    $vid = (int) ($ln['variacao_id'] ?? 0);
                    $pInfo = $prodsMap[$pid] ?? null;
                    $vInfo = ($vid > 0 && isset($varsMap[$vid])) ? $varsMap[$vid] : null;
                    $catItem = trim((string) ($pInfo['categoria'] ?? ''));
                    if ($categoria !== '' && strcasecmp($catItem, $categoria) !== 0) {
                        continue;
                    }
                    $descBase = (string) ($pInfo['descricao'] ?? ('Produto #' . $pid));
                    $vNome = trim((string) ($ln['variacao_nome'] ?: ($vInfo['nome'] ?? '')));
                    if ($busca !== '') {
                        $labelBusca = mb_strtolower($descBase . ' ' . $vNome . ' ' . $catItem, 'UTF-8');
                        if (mb_strpos($labelBusca, $busca) === false) {
                            continue;
                        }
                    }

                    $qtd = max(0.0, (float) ($ln['quantidade'] ?? 0));
                    $brutoItem = (float) ($ln['subTotal'] ?? 0);
                    if ($brutoItem <= 0) {
                        $brutoItem = (float) ($ln['preco'] ?? 0) * $qtd;
                    }
                    $liqItem = $brutoItem * $fatorDesc;
                    $descItem = max(0.0, $brutoItem - $liqItem);

                    $custoUnit = 0.0;
                    if ($incluirDetalhes) {
                        if ($ln['item_custo'] !== null && (float) $ln['item_custo'] > 0) {
                            $custoUnit = (float) $ln['item_custo'];
                        } elseif ($vInfo && (float) ($vInfo['precoCompra'] ?? 0) > 0) {
                            $custoUnit = (float) $vInfo['precoCompra'];
                        } elseif ($pInfo) {
                            $custoUnit = (float) ($pInfo['precoCompra'] ?? 0);
                        }
                    }
                    $custoItem = $custoUnit * $qtd;
                    $lucroItem = $liqItem - $custoItem;

                    $docsContados[$docKey] = true;
                    $faturamentoBrutoProd += $brutoItem;
                    $descontosTotal += $descItem;
                    $faturamentoLiquidoProd += $liqItem;
                    $custoTotalProd += $custoItem;
                    $qtdItensTotal += $qtd;

                    if ($incluirDetalhes) {
                        $addEvolucao($dataDoc, $liqItem, $lucroItem);
                        $addCliente((int) ($oh['clientes_id'] ?? 0), (string) ($oh['nome_cliente'] ?? ''), $docKey, $dataDoc, $liqItem, $custoItem);

                        $pKey = $pid . ':' . ($vid > 0 ? $vid : ($vNome !== '' ? mb_strtolower($vNome, 'UTF-8') : '0'));
                        if (! isset($produtosAgg[$pKey])) {
                            $estAtual = $vInfo ? (int) ($vInfo['estoque'] ?? 0) : (int) ($pInfo['estoque'] ?? 0);
                            $produtosAgg[$pKey] = [
                                'produtos_id' => $pid,
                                'variacao_id' => $vid,
                                'tipo_item' => 'produto',
                                'descricao' => $descBase,
                                'variacao_nome' => $vNome,
                                'categoria' => $catItem !== '' ? $catItem : 'Sem categoria',
                                'qtd_vendida' => 0.0,
                                'faturamento_liquido' => 0.0,
                                'custo_total' => 0.0,
                                'lucro' => 0.0,
                                'estoque_atual' => $estAtual,
                                'origem_vendas' => 0.0,
                                'origem_os' => 0.0,
                            ];
                        }
                        $produtosAgg[$pKey]['qtd_vendida'] += $qtd;
                        $produtosAgg[$pKey]['origem_os'] += $qtd;
                        $produtosAgg[$pKey]['faturamento_liquido'] += $liqItem;
                        $produtosAgg[$pKey]['custo_total'] += $custoItem;
                        $produtosAgg[$pKey]['lucro'] += $lucroItem;
                    }
                }

                if ($categoria === '' || strcasecmp($categoria, 'Serviços') === 0) {
                    foreach ($servsDoc as $ln) {
                        $servNome = trim(html_entity_decode((string) ($ln['servico_nome'] ?? 'Serviço avulso'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                        if ($servNome === '') {
                            $servNome = 'Serviço avulso';
                        }
                        if ($busca !== '' && mb_strpos(mb_strtolower($servNome . ' serviços', 'UTF-8'), $busca) === false) {
                            continue;
                        }

                        $qtd = max(0.0, (float) ($ln['quantidade'] ?? 1));
                        $brutoItem = (float) ($ln['sub_calc'] ?? 0);
                        $liqItem = $brutoItem * $fatorDesc;
                        $descItem = max(0.0, $brutoItem - $liqItem);
                        $custoItem = (float) ($ln['custo_unit'] ?? 0) * ($qtd > 0 ? $qtd : 1);
                        $lucroItem = $liqItem - $custoItem;

                        $docsContados[$docKey] = true;
                        $faturamentoBrutoServ += $brutoItem;
                        $descontosTotal += $descItem;
                        $faturamentoLiquidoServ += $liqItem;
                        $custoTotalServ += $custoItem;

                        if ($incluirDetalhes) {
                            $addEvolucao($dataDoc, $liqItem, $lucroItem);
                            $addCliente((int) ($oh['clientes_id'] ?? 0), (string) ($oh['nome_cliente'] ?? ''), $docKey, $dataDoc, $liqItem, $custoItem);
                            $servId = (int) ($ln['servicos_id'] ?? 0);
                            $sKey = 'serv:' . ($servId > 0 ? $servId : md5(mb_strtolower($servNome, 'UTF-8')));
                            $addAbcExtra($sKey, $servNome, 'Serviços', $qtd > 0 ? $qtd : 1.0, $liqItem, $custoItem, 'servico');
                        }
                    }
                }
            }
        }

        $faturamentoBruto = round($faturamentoBrutoProd + $faturamentoBrutoServ + $faturamentoBrutoAvulso, 2);
        $descontosTotal = round($descontosTotal, 2);
        $faturamentoLiquido = round($faturamentoLiquidoProd + $faturamentoLiquidoServ + $faturamentoLiquidoAvulso, 2);
        $custoTotal = round($custoTotalProd + $custoTotalServ, 2);
        $qtdDocs = count($docsContados);
        $ticketMedio = $qtdDocs > 0 ? round($faturamentoLiquido / $qtdDocs, 2) : 0.0;

        $produtosLista = [];
        $abcItensBase = [];

        if ($incluirDetalhes) {
            foreach ($produtosAgg as $p) {
                $p['qtd_vendida'] = round($p['qtd_vendida'], 2);
                $p['faturamento_liquido'] = round($p['faturamento_liquido'], 2);
                $p['custo_total'] = round($p['custo_total'], 2);
                $p['lucro'] = round($p['lucro'], 2);
                $p['preco_medio'] = $p['qtd_vendida'] > 0 ? round($p['faturamento_liquido'] / $p['qtd_vendida'], 2) : 0.0;
                $p['margem_pct'] = $p['faturamento_liquido'] > 0.004 ? round(($p['lucro'] / $p['faturamento_liquido']) * 100.0, 2) : 0.0;
                $p['participacao_pct'] = $faturamentoLiquido > 0.004 ? round(($p['faturamento_liquido'] / $faturamentoLiquido) * 100.0, 2) : 0.0;
                $produtosLista[] = $p;
                $abcItensBase[] = $p;
            }

            foreach ($abcExtraAgg as $ex) {
                $ex['qtd_vendida'] = round($ex['qtd_vendida'], 2);
                $ex['faturamento_liquido'] = round($ex['faturamento_liquido'], 2);
                $ex['custo_total'] = round($ex['custo_total'], 2);
                $ex['lucro'] = round($ex['lucro'], 2);
                $ex['preco_medio'] = $ex['qtd_vendida'] > 0 ? round($ex['faturamento_liquido'] / $ex['qtd_vendida'], 2) : 0.0;
                $ex['margem_pct'] = $ex['faturamento_liquido'] > 0.004 ? round(($ex['lucro'] / $ex['faturamento_liquido']) * 100.0, 2) : 0.0;
                $ex['participacao_pct'] = $faturamentoLiquido > 0.004 ? round(($ex['faturamento_liquido'] / $faturamentoLiquido) * 100.0, 2) : 0.0;
                $abcItensBase[] = $ex;
            }
        }

        $abcData = $incluirDetalhes
            ? $this->classificarCurvaAbc($abcItensBase, $faturamentoLiquido)
            : [
                'itens' => [],
                'resumo' => [
                    'A' => ['qtd' => 0, 'faturamento' => 0.0, 'pct' => 0.0],
                    'B' => ['qtd' => 0, 'faturamento' => 0.0, 'pct' => 0.0],
                    'C' => ['qtd' => 0, 'faturamento' => 0.0, 'pct' => 0.0],
                ],
            ];

        return [
            'faturamento_bruto' => $faturamentoBruto,
            'faturamento_bruto_produtos' => round($faturamentoBrutoProd, 2),
            'faturamento_bruto_servicos' => round($faturamentoBrutoServ, 2),
            'faturamento_bruto_avulsos' => round($faturamentoBrutoAvulso, 2),
            'descontos' => $descontosTotal,
            'faturamento_liquido' => $faturamentoLiquido,
            'faturamento_produtos' => round($faturamentoLiquidoProd, 2),
            'faturamento_servicos' => round($faturamentoLiquidoServ, 2),
            'faturamento_avulsos' => round($faturamentoLiquidoAvulso, 2),
            'custo_total' => $custoTotal,
            'custo_produtos' => round($custoTotalProd, 2),
            'custo_servicos' => round($custoTotalServ, 2),
            'qtd_documentos' => $qtdDocs,
            'qtd_itens' => round($qtdItensTotal, 2),
            'ticket_medio' => $ticketMedio,
            'produtos_lista' => $produtosLista,
            'curva_abc' => $abcData['itens'],
            'abc_resumo' => $abcData['resumo'],
            'clientes_agg' => $clientesAgg,
            'evolucao_agg' => $evolucaoAgg,
            'categorias_lista' => $categoriasLista,
            'prods_map' => $prodsMap,
            'vars_by_prod' => $varsByProd,
            'has_data_fat_os' => $hasDataFatOs,
            'has_var_venda' => $hasVarVenda,
            'has_var_os' => $hasVarOs,
        ];
    }

    /**
     * Classifica todos os itens componentes do faturamento líquido (produtos, serviços
     * de O.S. e avulsos) na Curva ABC, reconciliando centavos e ajustando os percentuais
     * das classes A, B e C pelo método dos maiores restos para fechar exatamente em 100,0%.
     */
    public function classificarCurvaAbc(array $itensAbc, float $faturamentoTotalRef): array
    {
        $faturamentoTotalRef = round($faturamentoTotalRef, 2);
        usort($itensAbc, static function ($a, $b) {
            $fa = (float) ($a['faturamento_liquido'] ?? 0);
            $fb = (float) ($b['faturamento_liquido'] ?? 0);
            if ($fb != $fa) {
                return $fb <=> $fa;
            }
            return strcmp((string) ($a['descricao'] ?? ''), (string) ($b['descricao'] ?? ''));
        });

        // Reconcilia eventual resíduo de arredondamento de centavos no maior item positivo
        if (! empty($itensAbc) && $faturamentoTotalRef > 0.004) {
            $somaItens = 0.0;
            foreach ($itensAbc as $it) {
                $somaItens += round((float) ($it['faturamento_liquido'] ?? 0), 2);
            }
            $diff = round($faturamentoTotalRef - $somaItens, 2);
            if (abs($diff) > 0.0001) {
                $itensAbc[0]['faturamento_liquido'] = round((float) ($itensAbc[0]['faturamento_liquido'] ?? 0) + $diff, 2);
            }
        }

        $acum = 0.0;
        $abcResumo = [
            'A' => ['qtd' => 0, 'faturamento' => 0.0, 'pct' => 0.0],
            'B' => ['qtd' => 0, 'faturamento' => 0.0, 'pct' => 0.0],
            'C' => ['qtd' => 0, 'faturamento' => 0.0, 'pct' => 0.0],
        ];

        foreach ($itensAbc as &$itemAbc) {
            $fatItem = round((float) ($itemAbc['faturamento_liquido'] ?? 0), 2);
            $itemAbc['faturamento_liquido'] = $fatItem;
            $itemAbc['participacao_pct'] = $faturamentoTotalRef > 0.004
                ? round(($fatItem / $faturamentoTotalRef) * 100.0, 2)
                : 0.0;

            $acum += $fatItem;
            $acumPct = $faturamentoTotalRef > 0.004 ? ($acum / $faturamentoTotalRef) * 100.0 : 100.0;
            $classe = $acumPct <= 80.0 ? 'A' : ($acumPct <= 95.0 ? 'B' : 'C');
            if ($abcResumo['A']['qtd'] === 0 && $fatItem > 0) {
                $classe = 'A';
            }

            $itemAbc['acumulado_pct'] = round(min(100.0, $acumPct), 2);
            $itemAbc['classe_abc'] = $classe;
            $abcResumo[$classe]['qtd']++;
            $abcResumo[$classe]['faturamento'] += $fatItem;
        }
        unset($itemAbc);

        // Arredonda valores por classe e ajusta percentuais em décimos (1000 = 100.0%)
        $classesAtivas = [];
        $somaTenths = 0;
        $restos = [];

        foreach (['A', 'B', 'C'] as $cl) {
            $fatCl = round($abcResumo[$cl]['faturamento'], 2);
            $abcResumo[$cl]['faturamento'] = $fatCl;
            if ($faturamentoTotalRef > 0.004 && $fatCl > 0.0) {
                $exactTenths = ($fatCl / $faturamentoTotalRef) * 1000.0;
                $floorTenths = (int) floor($exactTenths);
                $classesAtivas[$cl] = $floorTenths;
                $somaTenths += $floorTenths;
                $restos[$cl] = [
                    'rem' => $exactTenths - $floorTenths,
                    'fat' => $fatCl,
                ];
            } else {
                $abcResumo[$cl]['pct'] = 0.0;
            }
        }

        if ($faturamentoTotalRef > 0.004 && ! empty($classesAtivas)) {
            $faltam = 1000 - $somaTenths;
            if ($faltam > 0) {
                $chaves = array_keys($restos);
                usort($chaves, static function ($a, $b) use ($restos) {
                    if ($restos[$b]['rem'] != $restos[$a]['rem']) {
                        return $restos[$b]['rem'] <=> $restos[$a]['rem'];
                    }
                    return $restos[$b]['fat'] <=> $restos[$a]['fat'];
                });
                $cnt = count($chaves);
                for ($i = 0; $i < $faltam; $i++) {
                    $cl = $chaves[$i % $cnt];
                    $classesAtivas[$cl]++;
                }
            } elseif ($faltam < 0) {
                $chaves = array_keys($restos);
                usort($chaves, static function ($a, $b) use ($restos) {
                    return $restos[$a]['rem'] <=> $restos[$b]['rem'];
                });
                $cnt = count($chaves);
                $idx = 0;
                while ($faltam < 0 && $idx < $cnt * 10) {
                    $cl = $chaves[$idx % $cnt];
                    if ($classesAtivas[$cl] > 0) {
                        $classesAtivas[$cl]--;
                        $faltam++;
                    }
                    $idx++;
                }
            }
            foreach ($classesAtivas as $cl => $tenths) {
                $abcResumo[$cl]['pct'] = round($tenths / 10.0, 1);
            }
        }

        return [
            'itens' => $itensAbc,
            'resumo' => $abcResumo,
        ];
    }
}
