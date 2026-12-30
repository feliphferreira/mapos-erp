<?php

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Relatorios extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->model('Relatorios_model');
        $this->load->model('Usuarios_model');
        $this->load->model('Mapos_model');

        $this->data['menuRelatorios'] = 'Relatórios';
    }

    private function sanitizarLinhaXlsx(array $linha)
    {
        foreach ($linha as $k => $v) {
            if (is_string($v) && $v !== '') {
                $primeiro = substr($v, 0, 1);
                if (in_array($primeiro, ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($v)) {
                    $linha[$k] = "'" . $v;
                }
            }
        }

        return $linha;
    }

    public function index()
    {
        $perm = $this->session->userdata('permissao');
        $perms = [
            'rCliente' => $this->permission->checkPermission($perm, 'rCliente'),
            'rProduto' => $this->permission->checkPermission($perm, 'rProduto'),
            'rServico' => $this->permission->checkPermission($perm, 'rServico'),
            'rOs' => $this->permission->checkPermission($perm, 'rOs'),
            'rVenda' => $this->permission->checkPermission($perm, 'rVenda'),
            'rFinanceiro' => $this->permission->checkPermission($perm, 'rFinanceiro'),
        ];
        if (! array_filter($perms)) {
            $this->session->set_flashdata('error', 'Você não tem permissão para acessar relatórios.');
            redirect(base_url());
        }

        $mesInicio = date('Y-m-01');
        $mesFim = date('Y-m-d');
        $this->data['perms_rel'] = $perms;
        $this->data['resumo_mes'] = $this->Relatorios_model->resumoCentralRelatorios($mesInicio, $mesFim, $perms);
        $this->data['mes_inicio'] = $mesInicio;
        $this->data['mes_fim'] = $mesFim;
        $this->data['view'] = 'relatorios/central_relatorios';

        return $this->layout();
    }

    public function desempenho()
    {
        $perm = $this->session->userdata('permissao');
        if (! $this->permission->checkPermission($perm, 'rDesempenho')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para acessar o relatório de desempenho.');
            redirect(base_url());
        }

        $periodo = trim((string) ($this->input->get('periodo') ?? 'mes'));
        $hoje = date('Y-m-d');
        $dataInicial = trim((string) ($this->input->get('dataInicial') ?? ''));
        $dataFinal = trim((string) ($this->input->get('dataFinal') ?? ''));

        if ($periodo !== 'personalizado' || $dataInicial === '' || $dataFinal === '') {
            switch ($periodo) {
                case 'hoje':
                    $dataInicial = $hoje;
                    $dataFinal = $hoje;
                    break;
                case 'ontem':
                    $dataInicial = date('Y-m-d', strtotime('-1 day'));
                    $dataFinal = $dataInicial;
                    break;
                case '7dias':
                    $dataInicial = date('Y-m-d', strtotime('-6 days'));
                    $dataFinal = $hoje;
                    break;
                case '30dias':
                    $dataInicial = date('Y-m-d', strtotime('-29 days'));
                    $dataFinal = $hoje;
                    break;
                case 'mes_anterior':
                    $dataInicial = date('Y-m-01', strtotime('first day of last month'));
                    $dataFinal = date('Y-m-t', strtotime('last day of last month'));
                    break;
                case 'ano':
                    $dataInicial = date('Y-01-01');
                    $dataFinal = $hoje;
                    break;
                case 'mes':
                default:
                    $periodo = 'mes';
                    $dataInicial = date('Y-m-01');
                    $dataFinal = $hoje;
                    break;
            }
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataInicial)) {
            $dataInicial = date('Y-m-01');
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataFinal)) {
            $dataFinal = $hoje;
        }
        if ($dataFinal < $dataInicial) {
            [$dataInicial, $dataFinal] = [$dataFinal, $dataInicial];
        }

        $origem = trim((string) ($this->input->get('origem') ?? ''));
        $situacao = trim((string) ($this->input->get('situacao') ?? 'todos_ativos'));
        if (! in_array($situacao, ['faturados', 'todos_ativos'], true)) {
            $situacao = 'todos_ativos';
        }
        $categoria = trim((string) ($this->input->get('categoria') ?? ''));
        $diasParado = (int) ($this->input->get('dias_parado') ?? 30);
        if (! in_array($diasParado, [15, 30, 60, 90, 180], true)) {
            $diasParado = 30;
        }
        $busca = trim((string) ($this->input->get('busca') ?? ''));
        $ordenarMv = $this->input->get('ordenar_mv') === 'faturamento' ? 'faturamento' : 'qtd';
        $ordenarLucro = $this->input->get('ordenar_lucro') === 'margem' ? 'margem' : 'lucro';
        $filtroMargem = trim((string) ($this->input->get('filtro_margem') ?? ''));
        if (! in_array($filtroMargem, ['', 'baixa', 'negativa'], true)) {
            $filtroMargem = '';
        }
        $aba = trim((string) ($this->input->get('aba') ?? 'resumo'));
        $abasValidas = ['resumo', 'mais_vendidos', 'mais_lucrativos', 'curva_abc', 'estoque_parado', 'clientes_pagamentos'];
        if (! in_array($aba, $abasValidas, true)) {
            $aba = 'resumo';
        }

        $filtros = [
            'periodo' => $periodo,
            'dataInicial' => $dataInicial,
            'dataFinal' => $dataFinal,
            'origem' => $origem,
            'situacao' => $situacao,
            'categoria' => $categoria,
            'dias_parado' => $diasParado,
            'busca' => $busca,
            'ordenar_mv' => $ordenarMv,
            'ordenar_lucro' => $ordenarLucro,
            'filtro_margem' => $filtroMargem,
            'aba' => $aba,
        ];

        $rel = $this->Relatorios_model->desempenhoErpRelatorio($filtros);

        $qtdMargemNegativa = 0;
        $qtdMargemBaixa = 0;
        foreach ($rel['mais_lucrativos'] as $pItem) {
            $mPct = (float) ($pItem['margem_pct'] ?? 0);
            if ($mPct < 0) {
                $qtdMargemNegativa++;
            }
            if ($mPct < 15) {
                $qtdMargemBaixa++;
            }
        }
        $rel['qtd_margem_total'] = count($rel['mais_lucrativos']);
        $rel['qtd_margem_baixa'] = $qtdMargemBaixa;
        $rel['qtd_margem_negativa'] = $qtdMargemNegativa;

        if ($filtroMargem === 'negativa') {
            $rel['mais_lucrativos'] = array_values(array_filter(
                $rel['mais_lucrativos'],
                static fn ($pItem) => (float) ($pItem['margem_pct'] ?? 0) < 0
            ));
        } elseif ($filtroMargem === 'baixa') {
            $rel['mais_lucrativos'] = array_values(array_filter(
                $rel['mais_lucrativos'],
                static fn ($pItem) => (float) ($pItem['margem_pct'] ?? 0) < 15
            ));
        }

        if ($ordenarMv === 'faturamento') {
            usort($rel['mais_vendidos'], static fn ($a, $b) => $b['faturamento_liquido'] <=> $a['faturamento_liquido']);
        }
        if ($ordenarLucro === 'margem') {
            usort($rel['mais_lucrativos'], static fn ($a, $b) => $b['margem_pct'] <=> $a['margem_pct']);
        }

        $format = strtolower(trim((string) ($this->input->get('format') ?? '')));
        if ($format === 'xls') {
            $writer = new XLSXWriter();
            $writer->writeSheetHeader('Resumo_DRE', ['Indicador' => 'string', 'Valor' => 'price']);
            foreach ($rel['dre'] as $dr) {
                $writer->writeSheetRow('Resumo_DRE', $this->sanitizarLinhaXlsx([$dr['label'], (float) $dr['valor']]));
            }
            $writer->writeSheetHeader('Mais_Vendidos', [
                'Produto' => 'string', 'Variação' => 'string', 'Categoria' => 'string',
                'Qtd' => 'number', 'Vendas' => 'number', 'OS' => 'number',
                'Faturamento Líq.' => 'price', 'Custo' => 'price', 'Lucro' => 'price',
                'Margem %' => '0.00', 'Participação %' => '0.00', 'Estoque Atual' => 'integer',
            ]);
            foreach ($rel['mais_vendidos'] as $p) {
                $writer->writeSheetRow('Mais_Vendidos', $this->sanitizarLinhaXlsx([
                    $p['descricao'], $p['variacao_nome'], $p['categoria'],
                    $p['qtd_vendida'], $p['origem_vendas'], $p['origem_os'],
                    $p['faturamento_liquido'], $p['custo_total'], $p['lucro'],
                    $p['margem_pct'], $p['participacao_pct'], $p['estoque_atual'],
                ]));
            }
            $writer->writeSheetHeader('Mais_Lucrativos', [
                'Produto' => 'string', 'Variação' => 'string', 'Categoria' => 'string',
                'Qtd' => 'number', 'Faturamento Líq.' => 'price', 'Custo' => 'price',
                'Lucro' => 'price', 'Margem %' => '0.00', 'Preço Médio' => 'price',
            ]);
            foreach ($rel['mais_lucrativos'] as $p) {
                $writer->writeSheetRow('Mais_Lucrativos', $this->sanitizarLinhaXlsx([
                    $p['descricao'], $p['variacao_nome'], $p['categoria'],
                    $p['qtd_vendida'], $p['faturamento_liquido'], $p['custo_total'],
                    $p['lucro'], $p['margem_pct'], $p['preco_medio'],
                ]));
            }
            $writer->writeSheetHeader('Curva_ABC', [
                'Classe' => 'string', 'Produto' => 'string', 'Variação' => 'string',
                'Faturamento Líq.' => 'price', 'Participação %' => '0.00', 'Acumulado %' => '0.00',
            ]);
            foreach ($rel['curva_abc'] as $p) {
                $writer->writeSheetRow('Curva_ABC', $this->sanitizarLinhaXlsx([
                    $p['classe_abc'], $p['descricao'], $p['variacao_nome'],
                    $p['faturamento_liquido'], $p['participacao_pct'], $p['acumulado_pct'],
                ]));
            }
            $writer->writeSheetHeader('Estoque_Parado', [
                'Produto' => 'string', 'Variação' => 'string', 'Categoria' => 'string',
                'Estoque' => 'integer', 'Custo Unit.' => 'price', 'Capital Imobilizado' => 'price',
                'Venda Potencial' => 'price', 'Última Saída' => 'string', 'Dias Parado' => 'string',
            ]);
            foreach ($rel['estoque_parado'] as $ep) {
                $writer->writeSheetRow('Estoque_Parado', $this->sanitizarLinhaXlsx([
                    $ep['descricao'], $ep['variacao_nome'], $ep['categoria'],
                    $ep['estoque'], $ep['custo_unitario'], $ep['capital_imobilizado'],
                    $ep['valor_venda_potencial'], $ep['ultima_saida'] ?: 'Sem saída',
                    $ep['dias_parado'] !== null ? (string) $ep['dias_parado'] : 'Nunca saiu',
                ]));
            }
            $writer->writeSheetHeader('Top_Clientes', [
                'Cliente' => 'string', 'Compras/OS' => 'integer', 'Faturamento Líq.' => 'price',
                'Lucro' => 'price', 'Ticket Médio' => 'price', 'Última Compra' => 'string',
            ]);
            foreach ($rel['top_clientes'] as $tc) {
                $writer->writeSheetRow('Top_Clientes', $this->sanitizarLinhaXlsx([
                    $tc['nome'], $tc['qtd_compras'], $tc['faturamento_liquido'],
                    $tc['lucro'], $tc['ticket_medio'], $tc['ultima_compra'],
                ]));
            }
            $writer->writeSheetHeader('Formas_Pagamento', [
                'Forma' => 'string', 'Qtd Recebimentos' => 'integer', 'Total' => 'price', 'Participação %' => '0.00',
            ]);
            foreach ($rel['formas_pagamento'] as $fp) {
                $writer->writeSheetRow('Formas_Pagamento', $this->sanitizarLinhaXlsx([
                    $fp['forma'], $fp['qtd'], $fp['valor_total'], $fp['participacao_pct'],
                ]));
            }

            $arquivo = $writer->writeToString();
            $this->load->helper('download');
            force_download('relatorio_desempenho_erp_' . date('Y-m-d') . '.xlsx', $arquivo);

            return;
        }

        if ($format === 'pdf') {
            $data = [
                'title' => 'Relatório Gerencial de Desempenho',
                'filtros' => $filtros,
                'relatorio' => $rel,
                'emitente' => $this->Mapos_model->getEmitente(),
            ];
            $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);
            $this->load->helper('mpdf');
            $html = $this->load->view('relatorios/imprimir/imprimirDesempenhoErp', $data, true);
            pdf_create($html, 'relatorio_desempenho_erp_' . date('Y-m-d'), true, true);

            return;
        }

        $this->data['filtros'] = $filtros;
        $this->data['relatorio'] = $rel;
        $this->data['view'] = 'relatorios/rel_desempenho_erp';

        return $this->layout();
    }

    public function clientes()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rCliente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de clientes.');
            redirect(base_url());
        }
        $filtros = [
            'periodo' => trim((string) $this->input->get('periodo')),
            'dataInicial' => trim((string) $this->input->get('dataInicial')),
            'dataFinal' => trim((string) $this->input->get('dataFinal')),
            'cliente_id' => (int) $this->input->get('cliente_id'),
            'busca' => trim((string) $this->input->get('busca')),
            'tipocliente' => $this->input->get('tipocliente') !== null && $this->input->get('tipocliente') !== '' ? trim((string) $this->input->get('tipocliente')) : 'todos',
            'situacao' => trim((string) $this->input->get('situacao')) ?: 'todos',
            'sort' => trim((string) $this->input->get('sort')) ?: 'total_gasto',
            'dir' => strtolower(trim((string) $this->input->get('dir'))) === 'asc' ? 'asc' : 'desc',
        ];
        $rel = $this->Relatorios_model->relatorioClientesErp($filtros);

        if ($this->input->get('format') === 'xls' && $rel['modo'] === 'lista') {
            $writer = new XLSXWriter();
            $writer->writeSheetHeader('Clientes', ['ID' => 'integer', 'Nome' => 'string', 'Documento' => 'string', 'Contato' => 'string', 'Tipo' => 'string', 'Compras/OS' => 'integer', 'Total Gasto' => 'price', 'Ticket Médio' => 'price', 'Em Aberto' => 'price', 'Última Compra' => 'string']);
            foreach ($rel['itens'] as $it) {
                $writer->writeSheetRow('Clientes', $this->sanitizarLinhaXlsx([$it['idClientes'], $it['nomeCliente'], $it['documento'], $it['celular'], $it['fornecedor'] ? 'Fornecedor' : 'Cliente', $it['qtd_docs'], $it['total_gasto'], $it['ticket_medio'], $it['em_aberto'], $it['ultima_compra'] ? date('d/m/Y', strtotime($it['ultima_compra'])) : '']));
            }
            $this->load->helper('download');
            force_download('relatorio_clientes_erp.xlsx', $writer->writeToString());
            return;
        }

        $this->data['filtros'] = $filtros;
        $this->data['relatorio'] = $rel;
        $this->data['view'] = 'relatorios/rel_clientes';

        return $this->layout();
    }

    public function produtos()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de produtos.');
            redirect(base_url());
        }
        $filtros = [
            'periodo' => trim((string) $this->input->get('periodo')),
            'dataInicial' => trim((string) $this->input->get('dataInicial')),
            'dataFinal' => trim((string) $this->input->get('dataFinal')),
            'produto_id' => (int) $this->input->get('produto_id'),
            'busca' => trim((string) $this->input->get('busca')),
            'categoria' => trim((string) $this->input->get('categoria')),
            'estoque_status' => trim((string) $this->input->get('estoque_status')) ?: 'todos',
            'sort' => trim((string) $this->input->get('sort')) ?: 'faturamento',
            'dir' => strtolower(trim((string) $this->input->get('dir'))) === 'asc' ? 'asc' : 'desc',
            'precoInicial' => $this->normalizarPrecoFiltro($this->input->get('precoInicial')),
            'precoFinal' => $this->normalizarPrecoFiltro($this->input->get('precoFinal')),
            'estoqueInicial' => trim((string) $this->input->get('estoqueInicial')),
            'estoqueFinal' => trim((string) $this->input->get('estoqueFinal')),
        ];
        $rel = $this->Relatorios_model->relatorioProdutosErp($filtros);

        if ($this->input->get('format') === 'xls') {
            $writer = new XLSXWriter();
            if ($rel['modo'] === 'produto_unico') {
                $writer->writeSheetHeader('Movimentacoes', ['Data' => 'string', 'Origem' => 'string', 'Documento' => 'integer', 'Cliente' => 'string', 'Variação' => 'string', 'Qtd' => '0.00', 'Preço Unit.' => 'price', 'Total' => 'price', 'Custo' => 'price', 'Lucro' => 'price', 'Margem %' => '0.00']);
                foreach ($rel['movimentacoes'] as $m) {
                    $writer->writeSheetRow('Movimentacoes', $this->sanitizarLinhaXlsx([$m['data'] ? date('d/m/Y', strtotime($m['data'])) : '', strtoupper($m['origem']), $m['doc_id'], $m['cliente_nome'], $m['variacao_nome'], $m['quantidade'], $m['preco_unit'], $m['total_liquido'], $m['custo_total'], $m['lucro'], $m['margem_pct']]));
                }
            } else {
                $writer->writeSheetHeader('Produtos', ['ID' => 'integer', 'Descrição' => 'string', 'Categoria' => 'string', 'Estoque' => 'string', 'Mínimo' => 'string', 'Custo' => 'price', 'Venda' => 'price', 'Qtd Vendida' => '0.00', 'Saídas' => 'integer', 'Faturamento' => 'price', 'Lucro' => 'price', 'Margem %' => '0.00', 'Última Saída' => 'string']);
                foreach ($rel['itens'] as $it) {
                    $estXls = ! empty($it['sempre_estoque']) ? '∞' : (string) $it['estoque'];
                    $minXls = ! empty($it['sempre_estoque']) ? '—' : (string) $it['estoqueMinimo'];
                    $writer->writeSheetRow('Produtos', $this->sanitizarLinhaXlsx([$it['idProdutos'], $it['descricao'], $it['categoria'] ?? '', $estXls, $minXls, $it['precoCompra'], $it['precoVenda'], $it['qtd_vendida'], $it['qtd_saidas'], $it['faturamento'], $it['lucro'], $it['margem_pct'], $it['ultima_saida'] ? date('d/m/Y', strtotime($it['ultima_saida'])) : '']));
                }
            }
            $this->load->helper('download');
            force_download('relatorio_produtos_erp.xlsx', $writer->writeToString());
            return;
        }

        $this->data['filtros'] = $filtros;
        $this->data['relatorio'] = $rel;
        $this->data['view'] = 'relatorios/rel_produtos';

        return $this->layout();
    }

    public function clientesCustom()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rCliente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de clientes.');
            redirect(base_url());
        }

        $dataInicial = $this->input->get('dataInicial');
        $dataFinal = $this->input->get('dataFinal');

        $data['dataInicial'] = $dataInicial ? date('d/m/Y', strtotime($dataInicial)) : 'Início';
        $data['dataFinal'] = $dataFinal ? date('d/m/Y', strtotime($dataFinal)) : 'Hoje';

        $data['clientes'] = $this->Relatorios_model->clientesCustom($dataInicial, $dataFinal, $this->input->get('tipocliente'));
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['title'] = 'Relatório de Clientes Customizado';
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $this->load->helper('mpdf');
        $html = $this->load->view('relatorios/imprimir/imprimirClientes', $data, true);
        pdf_create($html, 'relatorio_clientes' . date('d/m/y'), true);
    }

    public function clientesRapid()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rCliente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de clientes.');
            redirect(base_url());
        }

        $format = $this->input->get('format');

        if ($format == 'xls') {
            $clientes = $this->Relatorios_model->clientesRapid($array = true);
            $cabecalho = [
                'Código' => 'integer',
                'Nome' => 'string',
                'Sexo' => 'string',
                'Pessoa Física' => 'string',
                'Documento' => 'string',
                'Telefone' => 'string',
                'Celular' => 'string',
                'Contato' => 'string',
                'E-mail' => 'string',
                'Fornecedor' => 'string',
                'Data de Cadastro' => 'YYYY-MM-DD',
                'Rua' => 'string',
                'Número' => 'string',
                'Complemento' => 'string',
                'Bairro' => 'string',
                'Cidade' => 'string',
                'Estado' => 'string',
                'CEP' => 'string',
            ];

            $writer = new XLSXWriter();

            $writer->writeSheetHeader('Sheet1', $cabecalho);
            foreach ($clientes as $cliente) {
                if ($cliente['fornecedor']) {
                    $cliente['fornecedor'] = 'sim';
                } else {
                    $cliente['fornecedor'] = 'não';
                }
                if ($cliente['pessoa_fisica']) {
                    $cliente['pessoa_fisica'] = 'sim';
                } else {
                    $cliente['pessoa_fisica'] = 'não';
                }
                $writer->writeSheetRow('Sheet1', $this->sanitizarLinhaXlsx($cliente));
            }

            $arquivo = $writer->writeToString();
            $this->load->helper('download');
            force_download('relatorio_clientes.xlsx', $arquivo);

            return;
        }

        $data['clientes'] = $this->Relatorios_model->clientesRapid();
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['title'] = 'Relatório de Clientes';
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $this->load->helper('mpdf');

        $html = $this->load->view('relatorios/imprimir/imprimirClientes', $data, true);
        pdf_create($html, 'relatorio_clientes' . date('d/m/y'), true);
    }

    public function produtosRapid()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de produtos.');
            redirect(base_url());
        }

        $data['produtos'] = $this->Relatorios_model->produtosRapid();
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['title'] = 'Relatório de Produtos';
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $this->load->helper('mpdf');
        $html = $this->load->view('relatorios/imprimir/imprimirProdutos', $data, true);
        pdf_create($html, 'relatorio_produtos' . date('d/m/y'), true);
    }

    public function produtosRapidMin()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de produtos.');
            redirect(base_url());
        }

        $data['produtos'] = $this->Relatorios_model->produtosRapidMin();
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['title'] = 'Relatório de Produtos Com Estoque Mínimo';
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $this->load->helper('mpdf');
        $html = $this->load->view('relatorios/imprimir/imprimirProdutos', $data, true);
        pdf_create($html, 'relatorio_produtos' . date('d/m/y'), true);
    }

    private function normalizarPrecoFiltro($raw)
    {
        $str = str_replace(['R$', ' '], '', trim((string) $raw));
        if ($str === '') {
            return null;
        }
        $hasComma = strpos($str, ',') !== false;
        $hasDot = strpos($str, '.') !== false;
        if ($hasComma && $hasDot) {
            if (strrpos($str, ',') > strrpos($str, '.')) {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif ($hasComma) {
            $str = str_replace(',', '.', $str);
        }

        return is_numeric($str) ? number_format((float) $str, 2, '.', '') : null;
    }

    public function produtosCustom()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de produtos.');
            redirect(base_url());
        }

        $precoInicial = $this->normalizarPrecoFiltro($this->input->get('precoInicial'));
        $precoFinal = $this->normalizarPrecoFiltro($this->input->get('precoFinal'));
        $estoqueInicial = $this->input->get('estoqueInicial');
        $estoqueFinal = $this->input->get('estoqueFinal');
        $descricao = trim((string) $this->input->get('descricao'));

        $data['produtos'] = $this->Relatorios_model->produtosCustom($precoInicial, $precoFinal, $estoqueInicial, $estoqueFinal, $descricao);
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['title'] = 'Relatório de Produtos Customizado';
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $this->load->helper('mpdf');
        $html = $this->load->view('relatorios/imprimir/imprimirProdutos', $data, true);
        pdf_create($html, 'relatorio_produtos' . date('d/m/y'), true);
    }

    public function produtosEtiquetas()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar etiquetas de produtos.');
            redirect(base_url());
        }
        $de = (int) $this->input->get('de_id');
        $ate = (int) $this->input->get('ate_id');
        try {
            if ($de > 0 && $de <= $ate) {
                $data['produtos'] = $this->Relatorios_model->produtosEtiquetas($de, $ate);
                $this->load->helper('mpdf');
                $html = $this->load->view('relatorios/imprimir/imprimirEtiquetas', $data, true);
                pdf_create($html, 'etiquetas_' . $de . '_' . $ate, true);
            } else {
                $this->session->set_flashdata('error', 'O campo "<b>De</b>" deve ser válido e não pode ser maior do que o campo "<b>Até</b>"!');
                redirect('produtos');
            }
        } catch (Exception $e) {
            $this->session->set_flashdata('error', $e->getMessage());
            redirect('produtos');
        }
    }

    public function sku()
    {
        if (! ($this->permission->checkPermission($this->session->userdata('permissao'), 'rVenda')
            && $this->permission->checkPermission($this->session->userdata('permissao'), 'rOs'))) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatório SKU.');
            redirect(base_url());
        }
        $filtros = [
            'periodo' => trim((string) $this->input->get('periodo')),
            'dataInicial' => trim((string) $this->input->get('dataInicial')),
            'dataFinal' => trim((string) $this->input->get('dataFinal')),
            'clientes_id' => trim((string) $this->input->get('clientes_id')),
            'cliente' => trim((string) $this->input->get('cliente')),
            'produto' => trim((string) $this->input->get('produto')),
            'produto_nome' => trim((string) $this->input->get('produto_nome')),
            'origem' => trim((string) $this->input->get('origem')),
        ];
        $this->data['filtros'] = $filtros;
        $this->data['relatorio'] = $this->Relatorios_model->relatorioSkuErp($filtros);
        $this->data['view'] = 'relatorios/rel_sku';

        return $this->layout();
    }

    public function skuRapid()
    {
        if (! ($this->permission->checkPermission($this->session->userdata('permissao'), 'rVenda')
            && $this->permission->checkPermission($this->session->userdata('permissao'), 'rOs'))) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatório SKU.');
            redirect(base_url());
        }

        $format = $this->input->get('format');

        if ($format == 'xls') {
            $vendas = $this->Relatorios_model->skuRapid(true);

            $cabecalho = [
                'ID Cliente' => 'integer',
                'Nome Cliente' => 'string',
                'ID Produto' => 'integer',
                'Descrição Produto' => 'string',
                'Quantidade' => 'integer',
                'ID Relacionado' => 'integer',
                'Data' => 'YYYY-MM-DD',
                'Preço Unitário' => 'price',
                'Preço Total' => 'price',
                'Origem' => 'string',
            ];

            $writer = new XLSXWriter();

            $writer->writeSheetHeader('Sheet1', $cabecalho);
            foreach ($vendas as $venda) {
                $writer->writeSheetRow('Sheet1', $this->sanitizarLinhaXlsx($venda));
            }

            $arquivo = $writer->writeToString();
            $this->load->helper('download');
            force_download('relatorio_sku.xlsx', $arquivo);

            return;
        }

        $data['resultados'] = $this->Relatorios_model->skuRapid();
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['title'] = 'Relatório SKU';
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $this->load->helper('mpdf');
        $html = $this->load->view('relatorios/imprimir/imprimirSKU', $data, true);
        pdf_create($html, 'relatorio_sku_' . date('d-m-Y'), true);
    }

    public function skuCustom()
    {
        if (! ($this->permission->checkPermission($this->session->userdata('permissao'), 'rVenda')
            && $this->permission->checkPermission($this->session->userdata('permissao'), 'rOs'))) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatório SKU.');
            redirect(base_url());
        }

        $dataInicial = $this->input->get('dataInicial');
        $dataFinal = $this->input->get('dataFinal');
        $cliente = trim((string) $this->input->get('clientes_id')) ?: trim((string) $this->input->get('cliente'));
        $format = $this->input->get('format');
        $origem = $this->input->get('origem');
        $produto = trim((string) $this->input->get('produto')) ?: trim((string) $this->input->get('produto_nome'));

        if ($format == 'xls') {
            $vendas = $this->Relatorios_model->skuCustom($dataInicial, $dataFinal, $cliente, $origem, true, $produto);

            $cabecalho = [
                'ID Cliente' => 'integer',
                'Nome Cliente' => 'string',
                'ID Produto' => 'integer',
                'Descrição Produto' => 'string',
                'Quantidade' => 'integer',
                'ID Relacionado' => 'integer',
                'Data' => 'YYYY-MM-DD',
                'Preço Unitário' => 'price',
                'Preço Total' => 'price',
                'Origem' => 'string',
            ];

            $writer = new XLSXWriter();

            $writer->writeSheetHeader('Sheet1', $cabecalho);
            foreach ($vendas as $venda) {
                $writer->writeSheetRow('Sheet1', $this->sanitizarLinhaXlsx($venda));
            }

            $arquivo = $writer->writeToString();
            $this->load->helper('download');
            force_download('relatorio_sku.xlsx', $arquivo);

            return;
        }

        $data['resultados'] = $this->Relatorios_model->skuCustom($dataInicial, $dataFinal, $cliente, $origem, false, $produto);
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['title'] = 'Relatório SKU';
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $this->load->helper('mpdf');
        $html = $this->load->view('relatorios/imprimir/imprimirSKU', $data, true);
        pdf_create($html, 'relatorio_sku_' . date('d-m-Y'), true);
    }

    public function servicos()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rServico')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de serviços.');
            redirect(base_url());
        }
        $filtros = [
            'periodo' => trim((string) $this->input->get('periodo')),
            'dataInicial' => trim((string) $this->input->get('dataInicial')),
            'dataFinal' => trim((string) $this->input->get('dataFinal')),
            'servico_id' => (int) $this->input->get('servico_id'),
            'busca' => trim((string) $this->input->get('busca')),
            'precoInicial' => $this->normalizarPrecoFiltro($this->input->get('precoInicial')),
            'precoFinal' => $this->normalizarPrecoFiltro($this->input->get('precoFinal')),
            'sort' => trim((string) $this->input->get('sort')) ?: 'faturamento',
            'dir' => strtolower(trim((string) $this->input->get('dir'))) === 'asc' ? 'asc' : 'desc',
        ];
        $rel = $this->Relatorios_model->relatorioServicosErp($filtros);

        if ($this->input->get('format') === 'xls' && $rel['modo'] === 'lista') {
            $writer = new XLSXWriter();
            $writer->writeSheetHeader('Servicos', ['ID' => 'integer', 'Serviço' => 'string', 'Preço Cadastro' => 'price', 'Execuções' => '0.00', 'Faturamento' => 'price', 'Última Execução' => 'string']);
            foreach ($rel['itens'] as $it) {
                $writer->writeSheetRow('Servicos', $this->sanitizarLinhaXlsx([$it['idServicos'], $it['nome'], $it['preco'], $it['qtd_exec'], $it['faturamento'], $it['ultima'] ? date('d/m/Y', strtotime($it['ultima'])) : '']));
            }
            $this->load->helper('download');
            force_download('relatorio_servicos_erp.xlsx', $writer->writeToString());
            return;
        }

        $this->data['filtros'] = $filtros;
        $this->data['relatorio'] = $rel;
        $this->data['view'] = 'relatorios/rel_servicos';

        return $this->layout();
    }

    public function servicosCustom()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rServico')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de serviços.');
            redirect(base_url());
        }

        $precoInicial = $this->normalizarPrecoFiltro($this->input->get('precoInicial'));
        $precoFinal = $this->normalizarPrecoFiltro($this->input->get('precoFinal'));

        $data['servicos'] = $this->Relatorios_model->servicosCustom($precoInicial, $precoFinal);
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['title'] = 'Relatório de Serviços Customizado';
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $this->load->helper('mpdf');
        $html = $this->load->view('relatorios/imprimir/imprimirServicos', $data, true);
        pdf_create($html, 'relatorio_servicos' . date('d/m/y'), true);
    }

    public function servicosRapid()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rServico')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de serviços.');
            redirect(base_url());
        }

        $data['servicos'] = $this->Relatorios_model->servicosRapid();
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['title'] = 'Relatório de Serviços';
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $this->load->helper('mpdf');
        $html = $this->load->view('relatorios/imprimir/imprimirServicos', $data, true);
        pdf_create($html, 'relatorio_servicos' . date('d/m/y'), true);
    }

    public function os()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de OS.');
            redirect(base_url());
        }
        $filtros = [
            'periodo' => trim((string) $this->input->get('periodo')),
            'dataInicial' => trim((string) $this->input->get('dataInicial')),
            'dataFinal' => trim((string) $this->input->get('dataFinal')),
            'cliente' => trim((string) $this->input->get('cliente')),
            'cliente_nome' => trim((string) $this->input->get('cliente_nome')),
            'responsavel' => trim((string) $this->input->get('responsavel')),
            'responsavel_nome' => trim((string) $this->input->get('responsavel_nome')),
            'produto' => trim((string) $this->input->get('produto')),
            'produto_nome' => trim((string) $this->input->get('produto_nome')),
            'servico' => trim((string) $this->input->get('servico')),
            'servico_nome' => trim((string) $this->input->get('servico_nome')),
            'status' => trim((string) $this->input->get('status')),
            'sort' => trim((string) $this->input->get('sort')) ?: 'dataInicial',
            'dir' => strtolower(trim((string) $this->input->get('dir'))) === 'asc' ? 'asc' : 'desc',
        ];
        $this->data['filtros'] = $filtros;
        $this->data['relatorio'] = $this->Relatorios_model->relatorioOsErp($filtros);
        $this->data['view'] = 'relatorios/rel_os';

        return $this->layout();
    }

    public function osRapid()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de OS.');
            redirect(base_url());
        }

        $format = $this->input->get('format');

        $isXls = $format === 'xls';
        $os = $this->Relatorios_model->osRapid($isXls);
        $totalProdutos = 0;
        $totalServicos = 0;
        $totalDesconto = 0;
        $totalValorDesconto = 0;
        $valorTotal = 0;
        foreach ($os as $o) {
            $pVal = $isXls ? (float) ($o['total_produto'] ?? 0) : (float) ($o->total_produto ?? 0);
            $sVal = $isXls ? (float) ($o['total_servico'] ?? 0) : (float) ($o->total_servico ?? 0);
            $brutoOs = $pVal + $sVal;
            $vDescOs = $isXls ? (float) ($o['valor_desconto'] ?? 0) : (float) ($o->valor_desconto ?? 0);
            $liqOs = $vDescOs > 0 ? $vDescOs : $brutoOs;

            $totalProdutos += $pVal;
            $totalServicos += $sVal;
            $totalDesconto += max(0.0, $brutoOs - $liqOs);
            $totalValorDesconto += $liqOs;
        }

        if ($isXls) {
            $osFormatadas = array_map(function ($item) {
                $subTotal = floatval($item['total_servico']) + floatval($item['total_produto']);
                $total = floatval($item['valor_desconto']) ?: floatval($item['total_servico']) + floatval($item['total_produto']);

                return [
                    'idOs' => $item['idOs'],
                    'nomeCliente' => $item['nomeCliente'],
                    'status' => $item['status'],
                    'dataFinal' => $item['dataInicial'],
                    'descricaoProduto' => $item['descricaoProduto'],
                    'total_produto' => $item['total_produto'] ? $item['total_produto'] : 0,
                    'total_servico' => $item['total_servico'] ? $item['total_servico'] : 0,
                    'valorSubTotal' => $subTotal ? $subTotal : 0,
                    'valorTotal' => $total ? $total : 0,
                    'total_geral_desconto' => $item['desconto'] ?: 0,
                    'tipo_desconto' => $item['tipo_desconto'] ?: '-',
                ];
            }, $os);

            $cabecalho = [
                'ID OS' => 'integer',
                'Cliente' => 'string',
                'Status' => 'string',
                'Data' => 'YYYY-MM-DD',
                'Descrição' => 'string',
                'Total Produtos' => 'price',
                'Total Serviços' => 'price',
                'Total' => 'price',
                'Total Com Desconto' => 'price',
                'Desconto' => 'number',
                'Tipo Desconto' => 'string',
            ];

            $writer = new XLSXWriter();

            $writer->writeSheetHeader('Sheet1', $cabecalho);
            foreach ($osFormatadas as $os) {
                $writer->writeSheetRow('Sheet1', $this->sanitizarLinhaXlsx($os));
            }
            $writer->writeSheetRow('Sheet1', []);
            $writer->writeSheetRow('Sheet1', [
                null,
                null,
                null,
                null,
                null,
                $totalProdutos,
                $totalServicos,
                $totalProdutos + $totalServicos,
                $totalValorDesconto + $valorTotal,
            ]);

            $arquivo = $writer->writeToString();
            $this->load->helper('download');
            force_download('relatorio_os.xlsx', $arquivo);

            return;
        }

        $data['os'] = $os;
        $data['total_produtos'] = $totalProdutos;
        $data['total_servicos'] = $totalServicos;
        $data['total_geral_desconto'] = $totalDesconto;
        $data['total_geral'] = $totalValorDesconto + $valorTotal;
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['title'] = 'Relatório de OS';
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $this->load->helper('mpdf');
        $html = $this->load->view('relatorios/imprimir/imprimirOs', $data, true);
        pdf_create($html, 'relatorio_os' . date('d/m/y'), true, true);
    }

    public function osCustom()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de OS.');
            redirect(base_url());
        }

        $dataInicial = $this->input->get('dataInicial');
        $dataFinal = $this->input->get('dataFinal');
        $cliente = trim((string) $this->input->get('cliente')) ?: trim((string) $this->input->get('cliente_nome'));
        $responsavel = trim((string) $this->input->get('responsavel')) ?: trim((string) $this->input->get('responsavel_nome'));
        $status = $this->input->get('status');
        $produto = trim((string) $this->input->get('produto')) ?: trim((string) $this->input->get('produto_nome'));
        $servico = trim((string) $this->input->get('servico')) ?: trim((string) $this->input->get('servico_nome'));
        $format = $this->input->get('format');

        $isXls = $format === 'xls';
        $os = $this->Relatorios_model->osCustom($dataInicial, $dataFinal, $cliente, $responsavel, $status, $isXls, $produto, $servico);
        $totalProdutos = 0;
        $totalServicos = 0;
        $totalDesconto = 0;
        $totalValorDesconto = 0;
        $valorTotal = 0;
        foreach ($os as $o) {
            $pVal = $isXls ? (float) ($o['total_produto'] ?? 0) : (float) ($o->total_produto ?? 0);
            $sVal = $isXls ? (float) ($o['total_servico'] ?? 0) : (float) ($o->total_servico ?? 0);
            $brutoOs = $pVal + $sVal;
            $vDescOs = $isXls ? (float) ($o['valor_desconto'] ?? 0) : (float) ($o->valor_desconto ?? 0);
            $liqOs = $vDescOs > 0 ? $vDescOs : $brutoOs;

            $totalProdutos += $pVal;
            $totalServicos += $sVal;
            $totalDesconto += max(0.0, $brutoOs - $liqOs);
            $totalValorDesconto += $liqOs;
        }

        if ($isXls) {
            $osFormatadas = array_map(function ($item) {
                $subTotal = floatval($item['total_servico']) + floatval($item['total_produto']);
                $total = floatval($item['valor_desconto']) ?: floatval($item['total_servico']) + floatval($item['total_produto']);

                return [
                    'idOs' => $item['idOs'],
                    'nomeCliente' => $item['nomeCliente'],
                    'status' => $item['status'],
                    'dataFinal' => $item['dataInicial'],
                    'descricaoProduto' => $item['descricaoProduto'],
                    'total_produto' => $item['total_produto'] ? $item['total_produto'] : 0,
                    'total_servico' => $item['total_servico'] ? $item['total_servico'] : 0,
                    'valorSubTotal' => $subTotal ? $subTotal : 0,
                    'valorTotal' => $total ? $total : 0,
                    'total_geral_desconto' => $item['desconto'] ?: 0,
                    'tipo_desconto' => $item['tipo_desconto'] ?: '-',
                ];
            }, $os);

            $cabecalho = [
                'ID OS' => 'integer',
                'Cliente' => 'string',
                'Status' => 'string',
                'Data' => 'YYYY-MM-DD',
                'Descrição' => 'string',
                'Total Produtos' => 'price',
                'Total Serviços' => 'price',
                'Total' => 'price',
                'Total Com Desconto' => 'price',
                'Desconto' => 'number',
                'Tipo Desconto' => 'string',
            ];

            $writer = new XLSXWriter();

            $writer->writeSheetHeader('Sheet1', $cabecalho);
            foreach ($osFormatadas as $os) {
                $writer->writeSheetRow('Sheet1', $this->sanitizarLinhaXlsx($os));
            }
            $writer->writeSheetRow('Sheet1', []);
            $writer->writeSheetRow('Sheet1', [
                null,
                null,
                null,
                null,
                null,
                $totalProdutos,
                $totalServicos,
                $totalProdutos + $totalServicos,
                $totalValorDesconto + $valorTotal,
            ]);

            $arquivo = $writer->writeToString();
            $this->load->helper('download');
            force_download('relatorio_os_custom.xlsx', $arquivo);

            return;
        }

        $this->load->helper('mpdf');

        $title = $status == null ? 'Todas' : $status;
        $userObj = $responsavel ? $this->Usuarios_model->getById((int) $responsavel) : null;
        $usuario = $userObj && ! empty($userObj->nome) ? (string) $userObj->nome : 'Não foi selecionado';

        $data['title'] = 'Relatório de OS - ' . $title;
        $data['os'] = $os;
        $data['total_produtos'] = $totalProdutos;
        $data['total_servicos'] = $totalServicos;
        $data['total_geral_desconto'] = $totalDesconto;
        $data['total_geral'] = $totalValorDesconto + $valorTotal;
        $data['res_nome'] = $usuario;

        $data['dataInicial'] = $dataInicial != null ? date('d-m-Y', strtotime($dataInicial)) : 'indefinida';
        $data['dataFinal'] = $dataFinal != null ? date('d-m-Y', strtotime($dataFinal)) : 'indefinida';
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $html = $this->load->view('relatorios/imprimir/imprimirOs', $data, true);
        pdf_create($html, 'relatorio_os' . date('d/m/y'), true, true);
    }

    public function financeiro()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rFinanceiro')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios financeiros.');
            redirect(base_url());
        }
        $filtros = [
            'periodo' => trim((string) $this->input->get('periodo')),
            'dataInicial' => trim((string) $this->input->get('dataInicial')),
            'dataFinal' => trim((string) $this->input->get('dataFinal')),
            'tipo' => trim((string) $this->input->get('tipo')) ?: 'todos',
            'situacao' => trim((string) $this->input->get('situacao')) ?: 'todos',
            'forma_pgto' => trim((string) $this->input->get('forma_pgto')) ?: 'todos',
            'cliente' => trim((string) $this->input->get('cliente')) ?: trim((string) $this->input->get('cliente_nome')),
            'cliente_nome' => trim((string) $this->input->get('cliente_nome')),
            'somente_avaria' => (string) $this->input->get('somente_avaria') === '1',
            'sort' => trim((string) $this->input->get('sort')) ?: 'data_vencimento',
            'dir' => strtolower(trim((string) $this->input->get('dir'))) === 'desc' ? 'desc' : 'asc',
        ];
        $this->data['filtros'] = $filtros;
        $this->data['relatorio'] = $this->Relatorios_model->relatorioFinanceiroErp($filtros);
        $this->data['formas_pagamento'] = $this->Relatorios_model->getFormasPagamentoDistintas();
        $this->data['view'] = 'relatorios/rel_financeiro';

        return $this->layout();
    }

    public function financeiroRapid()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rFinanceiro')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios financeiros.');
            redirect(base_url());
        }

        $this->load->model('cliente_saldo_model');
        $this->cliente_saldo_model->ensureSchema();

        $format = $this->input->get('format');

        if ($format == 'xls') {
            $lancamentos = $this->Relatorios_model->financeiroRapid(true);

            $lancamentosFormatados = array_map(function ($item) {
                return [
                    'idLancamentos' => $item['idLancamentos'],
                    'descricao' => $item['descricao'],
                    'valor' => $item['valor'],
                    'desconto' => $item['desconto'],
                    'tipo_desconto' => $item['tipo_desconto'],
                    'valor_desconto' => $item['valor_desconto'],
                    'valor_avaria' => $item['valor_avaria'] ?? 0,
                    'data_vencimento' => $item['data_vencimento'],
                    'data_pagamento' => $item['data_pagamento'],
                    'baixado' => $item['baixado'],
                    'cliente_fornecedor' => $item['cliente_fornecedor'],
                    'forma_pgto' => $item['forma_pgto'],
                    'tipo' => $item['tipo'],
                ];
            }, $lancamentos);

            $cabecalho = [
                'ID Lançamentos' => 'integer',
                'Descricao' => 'string',
                'Valor' => 'price',
                'Desconto' => 'price',
                'Tipo Desconto' => 'string',
                'Valor Com Desc.' => 'price',
                'Perda Avaria' => 'price',
                'Data Vencimento' => 'YYYY-MM-DD',
                'Data Pagamento' => 'YYYY-MM-DD',
                'Baixado' => 'integer',
                'Cliente/Fornecedor' => 'string',
                'Forma Pagamento' => 'string',
                'Tipo' => 'string',
            ];

            $writer = new XLSXWriter();

            $writer->writeSheetHeader('Sheet1', $cabecalho);
            foreach ($lancamentosFormatados as $lancamento) {
                $writer->writeSheetRow('Sheet1', $this->sanitizarLinhaXlsx($lancamento));
            }

            $arquivo = $writer->writeToString();
            $this->load->helper('download');
            force_download('relatorio_financeiro.xlsx', $arquivo);

            return;
        }

        $data['lancamentos'] = $this->Relatorios_model->financeiroRapid();
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['title'] = 'Relatório Financeiro';
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $this->load->helper('mpdf');
        $html = $this->load->view('relatorios/imprimir/imprimirFinanceiro', $data, true);
        pdf_create($html, 'relatorio_financeiro_' . date('d-m-Y'), true);
    }

    public function financeiroCustom()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rFinanceiro')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios financeiros.');
            redirect(base_url());
        }

        $this->load->model('cliente_saldo_model');
        $this->cliente_saldo_model->ensureSchema();

        $dataInicial = $this->input->get('dataInicial');
        $dataFinal = $this->input->get('dataFinal');
        $tipo = $this->input->get('tipo');
        $situacao = $this->input->get('situacao');
        $formaPgto = $this->input->get('forma_pgto');
        $clienteId = trim((string) $this->input->get('cliente'));
        $clienteNome = trim((string) $this->input->get('cliente_nome'));
        $clienteFiltro = $clienteId !== '' ? $clienteId : $clienteNome;
        $somenteAvaria = ($this->input->get('somente_avaria') == '1');
        $format = $this->input->get('format');

        if ($format == 'xls') {
            $lancamentos = $this->Relatorios_model->financeiroCustom($dataInicial, $dataFinal, $tipo, $situacao, true, $formaPgto, $clienteFiltro, $somenteAvaria);

            $lancamentosFormatados = array_map(function ($item) {
                return [
                    'idLancamentos' => $item['idLancamentos'],
                    'descricao' => $item['descricao'],
                    'valor' => $item['valor'],
                    'desconto' => $item['desconto'],
                    'tipo_desconto' => $item['tipo_desconto'],
                    'valor_desconto' => $item['valor_desconto'],
                    'valor_avaria' => $item['valor_avaria'] ?? 0,
                    'data_vencimento' => $item['data_vencimento'],
                    'data_pagamento' => $item['data_pagamento'],
                    'baixado' => $item['baixado'],
                    'cliente_fornecedor' => $item['cliente_fornecedor'],
                    'forma_pgto' => $item['forma_pgto'],
                    'tipo' => $item['tipo'],
                ];
            }, $lancamentos);

            $cabecalho = [
                'ID Lançamentos' => 'integer',
                'Descricao' => 'string',
                'Valor' => 'price',
                'Desconto' => 'price',
                'Tipo Desconto' => 'string',
                'Valor Com Desc.' => 'price',
                'Perda Avaria' => 'price',
                'Data Vencimento' => 'YYYY-MM-DD',
                'Data Pagamento' => 'YYYY-MM-DD',
                'Baixado' => 'integer',
                'Cliente/Fornecedor' => 'string',
                'Forma Pagamento' => 'string',
                'Tipo' => 'string',
            ];

            $writer = new XLSXWriter();

            $writer->writeSheetHeader('Sheet1', $cabecalho);
            foreach ($lancamentosFormatados as $lancamento) {
                $writer->writeSheetRow('Sheet1', $this->sanitizarLinhaXlsx($lancamento));
            }

            $arquivo = $writer->writeToString();
            $this->load->helper('download');
            force_download('relatorio_financeiro_custom.xlsx', $arquivo);

            return;
        }

        $data['lancamentos'] = $this->Relatorios_model->financeiroCustom($dataInicial, $dataFinal, $tipo, $situacao, false, $formaPgto, $clienteFiltro, $somenteAvaria);
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['title'] = 'Relatório Financeiro Customizado';
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $this->load->helper('mpdf');
        $html = $this->load->view('relatorios/imprimir/imprimirFinanceiro', $data, true);
        pdf_create($html, 'relatorio_financeiro' . date('d/m/y'), true);
    }

    public function vendas()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rVenda')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de vendas.');
            redirect(base_url());
        }
        $filtros = [
            'periodo' => trim((string) $this->input->get('periodo')),
            'dataInicial' => trim((string) $this->input->get('dataInicial')),
            'dataFinal' => trim((string) $this->input->get('dataFinal')),
            'cliente' => trim((string) $this->input->get('cliente')),
            'cliente_nome' => trim((string) $this->input->get('cliente_nome')),
            'responsavel' => trim((string) $this->input->get('responsavel')),
            'responsavel_nome' => trim((string) $this->input->get('responsavel_nome')),
            'produto' => trim((string) $this->input->get('produto')),
            'produto_nome' => trim((string) $this->input->get('produto_nome')),
            'status' => trim((string) $this->input->get('status')),
            'sort' => trim((string) $this->input->get('sort')) ?: 'idVendas',
            'dir' => strtolower(trim((string) $this->input->get('dir'))) === 'asc' ? 'asc' : 'desc',
        ];
        $this->data['filtros'] = $filtros;
        $this->data['relatorio'] = $this->Relatorios_model->relatorioVendasErp($filtros);
        $this->data['view'] = 'relatorios/rel_vendas';

        return $this->layout();
    }

    public function vendasRapid()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rVenda')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de vendas.');
            redirect(base_url());
        }

        $format = $this->input->get('format');
        $isXls = $format === 'xls';
        $vendas = $this->Relatorios_model->vendasRapid($isXls);
        $totalVendas = 0;
        $totalDesconto = 0;
        $totalValorDesconto = 0;
        foreach ($vendas as $venda) {
            $brutoV = $isXls ? (float) ($venda['valorTotal'] ?? 0) : (float) ($venda->valorTotal ?? 0);
            $vDescV = $isXls ? (float) ($venda['valor_desconto'] ?? 0) : (float) ($venda->valor_desconto ?? 0);
            $liqV = $vDescV > 0 ? $vDescV : $brutoV;
            $totalVendas += $brutoV;
            $totalDesconto += max(0.0, $brutoV - $liqV);
            $totalValorDesconto += $liqV;
        }

        if ($format == 'xls') {
            $vendasFormatadas = array_map(function ($item) {
                return [
                    '#' => $item['idVendas'],
                    'cliente' => $item['nomeCliente'],
                    'vendedor' => $item['nome'],
                    'data' => $item['dataVenda'],
                    'total' => $item['valorTotal'] ?: 0,
                    'totalDesconto' => $item['valor_desconto'] ?: 0,
                    'desconto' => $item['desconto'] ?: 0,
                    'tipo_desconto' => $item['tipo_desconto'] ?: '-',
                ];
            }, $vendas);

            $cabecalho = [
                '#' => 'string',
                'Cliente' => 'string',
                'Vendedor' => 'string',
                'Data' => 'DD-MM-YYYY',
                'Total' => 'price',
                'Total Com Desconto' => 'price',
                'Desconto' => 'number',
                'Tipo Desconto' => 'string',
            ];

            $writer = new XLSXWriter();
            $writer->writeSheetHeader('Vendas', $cabecalho);
            foreach ($vendasFormatadas as $venda) {
                $writer->writeSheetRow('Vendas', $this->sanitizarLinhaXlsx($venda));
            }
            $writer->writeSheetRow('Vendas', []);
            $writer->writeSheetRow('Vendas', [
                null,
                null,
                null,
                'Total',
                $totalVendas,
                $totalValorDesconto,
            ]);

            $arquivo = $writer->writeToString();
            $this->load->helper('download');
            force_download('relatorio_vendas.xlsx', $arquivo);

            return;
        }

        $data['vendas'] = $vendas;
        $data['total_vendas'] = $totalVendas;
        $data['total_geral_desconto'] = $totalDesconto;
        $data['total_geral'] = $totalValorDesconto;
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['title'] = 'Relatório de Vendas Rápido';
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $this->load->helper('mpdf');
        $html = $this->load->view('relatorios/imprimir/imprimirVendas', $data, true);
        pdf_create($html, 'relatorio_vendas' . date('d/m/y'), true);
    }

    public function vendasCustom()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rVenda')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios de vendas.');
            redirect(base_url());
        }
        $dataInicial = $this->input->get('dataInicial');
        $dataFinal = $this->input->get('dataFinal');
        $cliente = trim((string) $this->input->get('cliente')) ?: trim((string) $this->input->get('cliente_nome'));
        $responsavel = trim((string) $this->input->get('responsavel')) ?: trim((string) $this->input->get('responsavel_nome'));
        $produto = trim((string) $this->input->get('produto')) ?: trim((string) $this->input->get('produto_nome'));
        $status = $this->input->get('status');
        $format = $this->input->get('format');

        $isXls = $format === 'xls';
        $vendas = $this->Relatorios_model->vendasCustom($dataInicial, $dataFinal, $cliente, $responsavel, $isXls, $produto, $status);
        $totalVendas = 0;
        $totalDesconto = 0;
        $totalValorDesconto = 0;
        foreach ($vendas as $venda) {
            $brutoV = $isXls ? (float) ($venda['valorTotal'] ?? 0) : (float) ($venda->valorTotal ?? 0);
            $vDescV = $isXls ? (float) ($venda['valor_desconto'] ?? 0) : (float) ($venda->valor_desconto ?? 0);
            $liqV = $vDescV > 0 ? $vDescV : $brutoV;
            $totalVendas += $brutoV;
            $totalDesconto += max(0.0, $brutoV - $liqV);
            $totalValorDesconto += $liqV;
        }

        if ($format == 'xls') {
            $vendasFormatadas = array_map(function ($item) {
                return [
                    '#' => $item['idVendas'],
                    'cliente' => $item['nomeCliente'],
                    'vendedor' => $item['nome'],
                    'data' => $item['dataVenda'],
                    'total' => $item['valorTotal'] ?: 0,
                    'totalDesconto' => $item['valor_desconto'] ?: 0,
                    'desconto' => $item['desconto'] ?: 0,
                    'tipo_desconto' => $item['tipo_desconto'] ?: '-',
                ];
            }, $vendas);

            $cabecalho = [
                '#' => 'string',
                'Cliente' => 'string',
                'Vendedor' => 'string',
                'Data' => 'DD-MM-YYYY',
                'Total' => 'price',
                'Total Com Desconto' => 'price',
                'Desconto' => 'number',
                'Tipo Desconto' => 'string',
            ];

            $writer = new XLSXWriter();
            $writer->writeSheetHeader('Vendas', $cabecalho);
            foreach ($vendasFormatadas as $venda) {
                $writer->writeSheetRow('Vendas', $this->sanitizarLinhaXlsx($venda));
            }
            $writer->writeSheetRow('Vendas', []);
            $writer->writeSheetRow('Vendas', [
                null,
                null,
                null,
                'Total',
                $totalVendas,
                $totalValorDesconto,
            ]);

            $arquivo = $writer->writeToString();
            $this->load->helper('download');
            force_download('relatorio_vendas_custom.xlsx', $arquivo);

            return;
        }

        $data['vendas'] = $vendas;
        $data['total_vendas'] = $totalVendas;
        $data['total_geral_desconto'] = $totalDesconto;
        $data['total_geral'] = $totalValorDesconto;
        $data['emitente'] = $this->Mapos_model->getEmitente();
        $data['title'] = 'Relatório de Vendas Customizado';
        $data['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $data, true);

        $this->load->helper('mpdf');
        $html = $this->load->view('relatorios/imprimir/imprimirVendas', $data, true);
        pdf_create($html, 'relatorio_vendas' . date('d/m/y'), true);
    }

    public function receitasBrutasMei()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rFinanceiro')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios financeiros.');
            redirect(base_url());
        }

        $this->data['view'] = 'relatorios/rel_receitas_brutas_mei';

        return $this->layout();
    }

    public function receitasBrutasRapid()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rFinanceiro')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios financeiros.');
            redirect(base_url());
        }

        $this->load->helper('download');
        $this->load->helper('file');

        $format = strtolower(trim((string) ($this->input->get('format') ?: 'docx')));
        if (! in_array($format, ['docx', 'pdf'], true)) {
            $format = 'docx';
        }

        $templatePath = realpath(FCPATH . 'assets/relatorios/RELATORIO_MENSAL_DAS_RECEITAS_BRUTAS_MEI.docx');
        if (! $templatePath) {
            $this->session->set_flashdata('error', 'Modelo de relatório não encontrado!');

            return redirect('/relatorios/receitasBrutasMei');
        }

        $uid = uniqid('mei_', true);
        $baseDir = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'relatorios' . DIRECTORY_SEPARATOR;
        $tempFilePath = $baseDir . $uid . '.docx';
        $generatedFilePath = $baseDir . $uid . '_out.' . $format;

        $templateProcessor = new TemplateProcessor($templatePath);
        $data = $this->Relatorios_model->receitasBrutasRapid();
        $templateProcessor->setValues($data);

        if ($format === 'docx') {
            $templateProcessor->saveAs($generatedFilePath);

            $fileContents = file_get_contents($generatedFilePath);
            @unlink($generatedFilePath);

            return force_download("relatorio_receitas_brutas_mei_rapido.$format", $fileContents);
        } else {
            Settings::setPdfRendererName(Settings::PDF_RENDERER_MPDF);
            Settings::setPdfRendererPath('.');

            $templateProcessor->saveAs($tempFilePath);
            $template = IOFactory::load($tempFilePath);
            $pdfWriter = IOFactory::createWriter($template, 'PDF');
            $pdfWriter->save($generatedFilePath);

            $fileContents = file_get_contents($generatedFilePath);
            @unlink($tempFilePath);
            @unlink($generatedFilePath);

            return $this->output
                ->set_header('Content-disposition: inline;filename=' . "relatorio_receitas_brutas_mei_rapido.$format")
                ->set_content_type('application/pdf')
                ->set_status_header(200)
                ->set_output($fileContents)
                ->_display();
        }
    }

    public function receitasBrutasCustom()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'rFinanceiro')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerar relatórios financeiros.');
            redirect(base_url());
        }

        $this->load->helper('download');
        $this->load->helper('file');

        $format = strtolower(trim((string) ($this->input->get('format') ?: 'docx')));
        if (! in_array($format, ['docx', 'pdf'], true)) {
            $format = 'docx';
        }
        $dataInicial = trim((string) $this->input->get('dataInicial'));
        $dataFinal = trim((string) $this->input->get('dataFinal'));

        $templatePath = realpath(FCPATH . 'assets/relatorios/RELATORIO_MENSAL_DAS_RECEITAS_BRUTAS_MEI.docx');
        if (! $templatePath) {
            $this->session->set_flashdata('error', 'Modelo de relatório não encontrado!');

            return redirect('/relatorios/receitasBrutasMei');
        }

        $uid = uniqid('mei_', true);
        $baseDir = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'relatorios' . DIRECTORY_SEPARATOR;
        $tempFilePath = $baseDir . $uid . '.docx';
        $generatedFilePath = $baseDir . $uid . '_out.' . $format;

        $templateProcessor = new TemplateProcessor($templatePath);
        $data = $this->Relatorios_model->receitasBrutasCustom($dataInicial, $dataFinal);
        $templateProcessor->setValues($data);

        $nomeArquivo = sprintf(
            'relatorio_receitas_brutas_mei_custom_%s_ate_%s.%s',
            preg_replace('/[^0-9\-]/', '', $dataInicial) ?: 'inicio',
            preg_replace('/[^0-9\-]/', '', $dataFinal) ?: 'hoje',
            $format
        );

        if ($format === 'docx') {
            $templateProcessor->saveAs($generatedFilePath);

            $fileContents = file_get_contents($generatedFilePath);
            @unlink($generatedFilePath);

            return force_download($nomeArquivo, $fileContents);
        } else {
            Settings::setPdfRendererName(Settings::PDF_RENDERER_MPDF);
            Settings::setPdfRendererPath('.');

            $templateProcessor->saveAs($tempFilePath);
            $template = IOFactory::load($tempFilePath);
            $pdfWriter = IOFactory::createWriter($template, 'PDF');
            $pdfWriter->save($generatedFilePath);

            $fileContents = file_get_contents($generatedFilePath);
            @unlink($tempFilePath);
            @unlink($generatedFilePath);

            return $this->output
                ->set_header('Content-disposition: inline;filename="' . $nomeArquivo . '"')
                ->set_content_type('application/pdf')
                ->set_status_header(200)
                ->set_output($fileContents)
                ->_display();
        }
    }

    public function lucroComissoes()
    {
        $perm = $this->session->userdata('permissao');
        if (! $this->permission->checkPermission($perm, 'rDesempenho')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para acessar o relatório de lucro e comissões.');
            redirect(base_url());
        }

        $periodo = (string) ($this->input->get('periodo') ?? '');
        $hoje = date('Y-m-d');
        $dataInicial = trim((string) ($this->input->get('dataInicial') ?? ''));
        $dataFinal = trim((string) ($this->input->get('dataFinal') ?? ''));

        if ($dataInicial === '' && $dataFinal === '') {
            switch ($periodo) {
                case 'hoje':
                    $dataInicial = $hoje;
                    $dataFinal = $hoje;
                    break;
                case 'ontem':
                    $ontem = date('Y-m-d', strtotime('-1 day'));
                    $dataInicial = $ontem;
                    $dataFinal = $ontem;
                    break;
                case '7dias':
                    $dataInicial = date('Y-m-d', strtotime('-6 days'));
                    $dataFinal = $hoje;
                    break;
                case 'mes_anterior':
                    $dataInicial = date('Y-m-01', strtotime('first day of last month'));
                    $dataFinal = date('Y-m-t', strtotime('last day of last month'));
                    break;
                case 'mes':
                default:
                    $periodo = 'mes';
                    $dataInicial = date('Y-m-01');
                    $dataFinal = $hoje;
                    break;
            }
        } else {
            if ($periodo === '') {
                $periodo = 'personalizado';
            }
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataInicial)) {
                $dataInicial = date('Y-m-01');
            }
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataFinal)) {
                $dataFinal = $hoje;
            }
        }

        $abaterLucroCfg = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
        $metasAtivoCfg = ! isset($this->data['configuration']['comissao_metas_ativo']) || ! empty($this->data['configuration']['comissao_metas_ativo']);
        $lancarFinCfg = ! empty($this->data['configuration']['comissao_lancar_financeiro']);
        $podeLancarFin = $this->permission->checkPermission($perm, 'aLancamento');

        $filtros = [
            'periodo' => $periodo,
            'dataInicial' => $dataInicial,
            'dataFinal' => $dataFinal,
            'vendedor_id' => $this->input->get('vendedor_id') !== null ? trim((string) $this->input->get('vendedor_id')) : '',
            'origem' => trim((string) ($this->input->get('origem') ?? '')),
            'tipo_item' => trim((string) ($this->input->get('tipo_item') ?? '')),
            'situacao' => trim((string) ($this->input->get('situacao') ?? 'faturados')),
            'busca' => trim((string) ($this->input->get('busca') ?? '')),
            'abater_lucro_comissao' => $abaterLucroCfg,
            'metas_ativo' => $metasAtivoCfg,
        ];

        $relatorio = $this->Relatorios_model->lucroComissoesRelatorio($filtros);
        $format = strtolower(trim((string) ($this->input->get('format') ?? '')));

        if ($format === 'xls') {
            $writer = new XLSXWriter();
            $res = $relatorio['resumo'];

            $writer->writeSheetHeader('Resumo', ['Indicador' => 'string', 'Valor' => 'string']);
            $resumoRows = [
                ['Período', date('d/m/Y', strtotime($dataInicial)) . ' a ' . date('d/m/Y', strtotime($dataFinal))],
                ['Documentos', (string) $res['qtd_docs']],
                ['Itens', (string) $res['qtd_itens']],
                ['Faturamento Bruto', 'R$ ' . number_format($res['faturamento_bruto'], 2, ',', '.')],
                ['Descontos', 'R$ ' . number_format($res['descontos_total'], 2, ',', '.') . ' (' . number_format($res['desconto_pct'], 1, ',', '.') . '%)'],
                ['Faturamento Líquido', 'R$ ' . number_format($res['faturamento_liquido'], 2, ',', '.')],
                ['Custo Total', 'R$ ' . number_format($res['custo_total'], 2, ',', '.') . ' (' . number_format($res['custo_pct'], 1, ',', '.') . '%)'],
                ['Lucro dos Itens', 'R$ ' . number_format($res['lucro_itens'], 2, ',', '.') . ' (' . number_format($res['margem_itens_pct'], 1, ',', '.') . '%)'],
                ['Avarias', 'R$ ' . number_format($res['avarias_total'], 2, ',', '.') . ' (' . $res['avarias_qtd'] . ' ocorr.)'],
                ['Comissão Devida', 'R$ ' . number_format($res['comissao_total'], 2, ',', '.')],
                ['Lucro Líquido Loja', 'R$ ' . number_format($res['lucro_liquido_loja'], 2, ',', '.') . ' (' . number_format($res['margem_final_pct'], 1, ',', '.') . '%)'],
            ];
            foreach ($resumoRows as $rr) {
                $writer->writeSheetRow('Resumo', $this->sanitizarLinhaXlsx($rr));
            }

            $headerVendXls = [
                'Vendedor' => 'string',
                'Regra' => 'string',
                'Docs' => 'integer',
                'Itens' => 'integer',
                'Faturamento Líquido' => 'price',
                'Custo' => 'price',
                'Lucro Itens' => 'price',
                'Margem %' => 'string',
                'Descontos' => 'price',
                'Avarias' => 'price',
                'Comissão Devida' => 'price',
                'Lucro Líquido Loja' => 'price',
            ];
            if ($metasAtivoCfg) {
                $headerVendXls['Meta'] = 'price';
                $headerVendXls['Meta %'] = 'string';
            }
            $writer->writeSheetHeader('Por Vendedor', $headerVendXls);
            foreach ($relatorio['por_vendedor'] as $pv) {
                $rowVendXls = [
                    $pv['nome'],
                    $pv['regra'],
                    $pv['qtd_docs'],
                    $pv['qtd_itens'],
                    $pv['faturamento_liquido'],
                    $pv['custo_total'],
                    $pv['lucro_itens'],
                    number_format($pv['margem_pct'], 1, ',', '.') . '%',
                    $pv['descontos'],
                    $pv['avarias_total'],
                    $pv['comissao_devida'],
                    $pv['lucro_liquido_loja'],
                ];
                if ($metasAtivoCfg) {
                    $rowVendXls[] = $pv['meta_valor'];
                    $rowVendXls[] = $pv['meta_valor'] > 0 ? (number_format($pv['meta_pct'], 1, ',', '.') . '%') : '—';
                }
                $writer->writeSheetRow('Por Vendedor', $this->sanitizarLinhaXlsx($rowVendXls));
            }

            $writer->writeSheetHeader('Itens', [
                'Data' => 'string',
                'Documento' => 'string',
                'Cliente' => 'string',
                'Vendedor' => 'string',
                'Tipo' => 'string',
                'Item' => 'string',
                'Qtd' => 'number',
                'Bruto' => 'price',
                'Desconto' => 'price',
                'Líquido' => 'price',
                'Custo' => 'price',
                'Custo %' => 'string',
                'Lucro' => 'price',
                'Margem %' => 'string',
                'Comissão' => 'price',
            ]);
            foreach ($relatorio['itens'] as $it) {
                $writer->writeSheetRow('Itens', $this->sanitizarLinhaXlsx([
                    $it['data'] !== '' ? date('d/m/Y', strtotime($it['data'])) : '',
                    $it['doc_label'],
                    $it['cliente'],
                    $it['vendedor_nome'],
                    ucfirst($it['tipo_item']),
                    $it['item'],
                    $it['quantidade'],
                    $it['bruto'],
                    $it['desconto'],
                    $it['liquido'],
                    $it['custo'],
                    number_format($it['custo_pct'], 1, ',', '.') . '%',
                    $it['lucro'],
                    number_format($it['margem_pct'], 1, ',', '.') . '%',
                    $it['comissao'],
                ]));
            }

            $writer->writeSheetHeader('Avarias', [
                'Data' => 'string',
                'Documento' => 'string',
                'Vendedor' => 'string',
                'Produto' => 'string',
                'Qtd' => 'number',
                'Motivo' => 'string',
                'Custo Perda' => 'price',
                'Observação' => 'string',
            ]);
            foreach ($relatorio['avarias'] as $av) {
                $writer->writeSheetRow('Avarias', $this->sanitizarLinhaXlsx([
                    $av['data'] !== '' ? date('d/m/Y', strtotime($av['data'])) : '',
                    $av['doc_label'],
                    $av['vendedor_nome'],
                    $av['produto'],
                    $av['quantidade'],
                    ucfirst($av['motivo']),
                    $av['custo_total'],
                    $av['observacao'],
                ]));
            }

            $arquivo = $writer->writeToString();
            $this->load->helper('download');
            force_download('relatorio_lucro_comissoes_' . date('Ymd') . '.xlsx', $arquivo);
            return;
        }

        if ($format === 'pdf') {
            $dataPdf = [
                'filtros' => $filtros,
                'relatorio' => $relatorio,
                'emitente' => $this->Mapos_model->getEmitente(),
                'title' => 'Relatório de Lucro & Comissões',
                'metasAtivo' => $metasAtivoCfg,
                'abaterLucroComissao' => $abaterLucroCfg,
            ];
            $dataPdf['topo'] = $this->load->view('relatorios/imprimir/imprimirTopo', $dataPdf, true);
            $this->load->helper('mpdf');
            $html = $this->load->view('relatorios/imprimir/imprimirLucroComissoes', $dataPdf, true);
            pdf_create($html, 'relatorio_lucro_comissoes_' . date('Ymd'), true, true);
            return;
        }

        $this->data['filtros'] = $filtros;
        $this->data['relatorio'] = $relatorio;
        $this->data['abaterLucroComissao'] = $abaterLucroCfg;
        $this->data['metasAtivo'] = $metasAtivoCfg;
        $this->data['lancarFinanceiroAtivo'] = $lancarFinCfg;
        $this->data['podeLancarFinanceiro'] = $podeLancarFin;
        $this->data['view'] = 'relatorios/rel_lucro_comissoes';
        return $this->layout();
    }

    public function lancarComissaoFinanceiro()
    {
        $jsonResp = function (int $status, array $payload) {
            return $this->output
                ->set_status_header($status)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE));
        };

        if (strtolower((string) $this->input->method()) !== 'post') {
            return $jsonResp(405, ['result' => false, 'message' => 'Método não permitido.']);
        }

        if (empty($this->data['configuration']['comissao_lancar_financeiro'])) {
            return $jsonResp(403, ['result' => false, 'message' => 'O lançamento de comissões no Financeiro está desativado nas Configurações.']);
        }

        $perm = $this->session->userdata('permissao');
        if (
            ! $this->permission->checkPermission($perm, 'aLancamento')
            || ! $this->permission->checkPermission($perm, 'rDesempenho')
        ) {
            return $jsonResp(403, ['result' => false, 'message' => 'Você não tem permissão para criar lançamentos financeiros de comissão.']);
        }

        $vendedorId = (int) $this->input->post('vendedor_id');
        $dataInicial = trim((string) ($this->input->post('dataInicial') ?? ''));
        $dataFinal = trim((string) ($this->input->post('dataFinal') ?? ''));
        $dataVenc = trim((string) ($this->input->post('data_vencimento') ?? date('Y-m-d')));
        $formaPgto = trim((string) ($this->input->post('forma_pgto') ?? 'PIX'));
        $baixado = ((string) $this->input->post('baixado') === '1') ? 1 : 0;
        $forcar = ((string) $this->input->post('forcar') === '1');
        $origem = trim((string) ($this->input->post('origem') ?? ''));
        $tipoItem = trim((string) ($this->input->post('tipo_item') ?? ''));
        $situacao = trim((string) ($this->input->post('situacao') ?? 'faturados'));

        if ($vendedorId <= 0) {
            return $jsonResp(422, ['result' => false, 'message' => 'Selecione um vendedor válido.']);
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataInicial) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataFinal)) {
            return $jsonResp(422, ['result' => false, 'message' => 'Período inválido.']);
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataVenc)) {
            $dataVenc = date('Y-m-d');
        }

        $this->load->model('vendedores_model');
        $this->vendedores_model->ensureSchema();

        $rel = $this->Relatorios_model->lucroComissoesRelatorio([
            'dataInicial' => $dataInicial,
            'dataFinal' => $dataFinal,
            'vendedor_id' => (string) $vendedorId,
            'origem' => $origem,
            'tipo_item' => $tipoItem,
            'situacao' => $situacao,
            'abater_lucro_comissao' => ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']),
            'metas_ativo' => ! isset($this->data['configuration']['comissao_metas_ativo']) || ! empty($this->data['configuration']['comissao_metas_ativo']),
        ]);

        $linhaVend = null;
        foreach ($rel['por_vendedor'] as $pv) {
            if ((int) $pv['vendedor_id'] === $vendedorId) {
                $linhaVend = $pv;
                break;
            }
        }
        if (! $linhaVend || (float) $linhaVend['comissao_devida'] <= 0.004) {
            return $jsonResp(422, ['result' => false, 'message' => 'Não há comissão devida para este vendedor no período selecionado.']);
        }

        if (! $forcar && ! empty($linhaVend['lancamento_financeiro_id'])) {
            return $jsonResp(409, [
                'result' => false,
                'duplicate' => true,
                'lancamento_id' => (int) $linhaVend['lancamento_financeiro_id'],
                'message' => 'Já existe o lançamento #' . (int) $linhaVend['lancamento_financeiro_id'] . ' para este vendedor neste período.',
            ]);
        }

        $valorDevido = round((float) $linhaVend['comissao_devida'], 2);
        $periodoTxt = date('d/m/Y', strtotime($dataInicial)) . ' a ' . date('d/m/Y', strtotime($dataFinal));
        $descricao = mb_substr('Comissão Vendedor: ' . $linhaVend['nome'] . ' - ' . $periodoTxt, 0, 255);
        $obs = mb_substr('Gerado pelo Relatório de Lucro & Comissões. Regra: ' . $linhaVend['regra'] . '. Docs: ' . $linhaVend['qtd_docs'] . '. Itens: ' . $linhaVend['qtd_itens'] . '.', 0, 255);

        $insertLanc = [
            'descricao' => $descricao,
            'valor' => $valorDevido,
            'data_vencimento' => $dataVenc,
            'data_pagamento' => $baixado ? $dataVenc : null,
            'baixado' => $baixado,
            'cliente_fornecedor' => $linhaVend['nome'],
            'forma_pgto' => $formaPgto !== '' ? mb_substr($formaPgto, 0, 80) : 'PIX',
            'tipo' => 'despesa',
            'observacoes' => $obs,
            'usuarios_id' => (int) $this->session->userdata('id_admin'),
        ];
        if ($this->db->field_exists('valor_desconto', 'lancamentos')) {
            $insertLanc['valor_desconto'] = $valorDevido;
        }
        if ($this->db->field_exists('desconto', 'lancamentos')) {
            $insertLanc['desconto'] = 0;
        }
        if ($this->db->field_exists('tipo_desconto', 'lancamentos')) {
            $insertLanc['tipo_desconto'] = 'real';
        }

        $this->db->trans_start();
        $this->db->insert('lancamentos', $insertLanc);
        /** @var mixed $db */
        $db = $this->db;
        $lancId = (int) $db->insert_id();

        if ($lancId > 0) {
            $this->db->insert('comissoes_lancamentos', [
                'vendedores_id' => $vendedorId,
                'lancamentos_id' => $lancId,
                'data_inicial' => $dataInicial,
                'data_final' => $dataFinal,
                'valor' => $valorDevido,
                'usuarios_id' => (int) $this->session->userdata('id_admin'),
            ]);
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === false || $lancId <= 0) {
            return $jsonResp(500, ['result' => false, 'message' => 'Erro ao gravar despesa no Financeiro.']);
        }

        log_info('Lançou comissão no Financeiro. Vendedor: ' . $linhaVend['nome'] . ', Lançamento ID: ' . $lancId . ', Valor: R$ ' . number_format($valorDevido, 2, ',', '.'));

        return $jsonResp(200, [
            'result' => true,
            'lancamento_id' => $lancId,
            'valor_fmt' => 'R$ ' . number_format($valorDevido, 2, ',', '.'),
            'financeiro_url' => site_url('financeiro/lancamentos?periodo=todos&tipo=despesa'),
            'message' => 'Despesa #' . $lancId . ' lançada no Financeiro com sucesso!',
        ]);
    }
}
