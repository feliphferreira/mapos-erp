<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * @property Financeiro_model $financeiro_model
 * @property CI_Input $input
 * @property CI_Session $session
 * @property CI_DB $db
 * @property Permission $permission
 */
class Financeiro extends MY_Controller
{
    private function limparValorMonetario($v)
    {
        if ($v === null || $v === '') {
            return 0.0;
        }
        if (is_numeric($v)) {
            return (float) $v;
        }
        $str = trim((string) $v);
        $str = preg_replace('/[^0-9,.\-]/', '', $str);

        if (strpos($str, ',') !== false && strpos($str, '.') !== false) {
            // Ex: 1.250,50 ou 1,250.50
            if (strrpos($str, ',') > strrpos($str, '.')) {
                // Padrão brasileiro: 1.250,50
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                // Padrão americano: 1,250.50
                $str = str_replace(',', '', $str);
            }
        } elseif (strpos($str, ',') !== false) {
            // Ex: 0,10 ou 10,5
            $str = str_replace(',', '.', $str);
        }

        return is_numeric($str) ? (float) $str : 0.0;
    }

    public function __construct()
    {
        parent::__construct();
        $this->load->model('financeiro_model');
        $this->load->helper('codegen_helper');
        $this->data['menuLancamentos'] = 'financeiro';
    }

    public function index()
    {
        $this->lancamentos();
    }

    public function lancamentos()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vLancamento')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar lançamentos.');
            redirect(base_url());
        }

        $this->load->model('cliente_saldo_model');
        $this->cliente_saldo_model->ensureSchema();
        $this->financeiro_model->ensureMaquininhaSchema();
        if (! class_exists('Faturamento_lib', false)) {
            $this->load->library('Faturamento_lib');
        }
        $this->data['maquininha_cfg'] = Faturamento_lib::getConfigTaxasMaquininha($this->db);

        $where = '';
        $periodoGet = $this->input->get('periodo');
        if ($periodoGet === 'dia') {
            $periodoGet = 'hoje';
        }

        $hasFilterGet = ($this->input->get('vencimento_de') !== null
            || $this->input->get('vencimento_ate') !== null
            || $this->input->get('cliente') !== null
            || $this->input->get('tipo') !== null
            || $this->input->get('avaria') !== null
            || $this->input->get('origem') !== null
            || $this->input->get('status') !== null
            || $periodoGet !== null);

        if ($hasFilterGet) {
            $savedFilters = [
                'vencimento_de' => $this->input->get('vencimento_de'),
                'vencimento_ate' => $this->input->get('vencimento_ate'),
                'cliente' => $this->input->get('cliente'),
                'tipo' => $this->input->get('tipo'),
                'avaria' => $this->input->get('avaria'),
                'origem' => $this->input->get('origem'),
                'status' => $this->input->get('status'),
                'periodo' => $periodoGet,
            ];
            $this->session->set_userdata('filtro_financeiro', $savedFilters);
        } else {
            $savedFilters = $this->session->userdata('filtro_financeiro') ?: [];
        }

        $periodo = $periodoGet !== null ? $periodoGet : ($savedFilters['periodo'] ?? null);
        if ($periodo === null || $periodo === '' || $periodo === 'dia') {
            $periodo = 'hoje';
        }

        $semFiltroData = in_array($periodo, ['todos', 'personalizado'], true);
        $hasDataGet = ($this->input->get('vencimento_de') !== null || $this->input->get('vencimento_ate') !== null);
        if ($periodoGet !== null && ! $hasDataGet) {
            [$vencimento_de, $vencimento_ate] = $this->resolverIntervaloPeriodo($periodo);
        } else {
            $rawVencDe = $this->input->get('vencimento_de') !== null ? (string) $this->input->get('vencimento_de') : (string) ($savedFilters['vencimento_de'] ?? '');
            $rawVencAte = $this->input->get('vencimento_ate') !== null ? (string) $this->input->get('vencimento_ate') : (string) ($savedFilters['vencimento_ate'] ?? '');

            if ($rawVencDe === '' && $rawVencAte === '' && ! $semFiltroData) {
                [$vencimento_de, $vencimento_ate] = $this->resolverIntervaloPeriodo($periodo);
            } else {
                $vencimento_de = $rawVencDe;
                $vencimento_ate = $rawVencAte;
            }
        }
        $cliente = $this->input->get('cliente') !== null ? $this->input->get('cliente') : ($savedFilters['cliente'] ?? null);
        $tipo = $this->input->get('tipo') !== null ? $this->input->get('tipo') : ($savedFilters['tipo'] ?? null);
        $avaria = $this->input->get('avaria') !== null ? $this->input->get('avaria') : ($savedFilters['avaria'] ?? null);
        $origem = $this->input->get('origem') !== null ? $this->input->get('origem') : ($savedFilters['origem'] ?? null);
        $status = $this->input->get('status') !== null ? $this->input->get('status') : ($savedFilters['status'] ?? null);
        $valor_desconto = $this->input->get('valor_desconto');
        $desconto = $this->input->get('desconto');

        $_GET['vencimento_de'] = $vencimento_de;
        $_GET['vencimento_ate'] = $vencimento_ate;
        if ($cliente !== null) {
            $_GET['cliente'] = $cliente;
        }
        if ($tipo !== null) {
            $_GET['tipo'] = $tipo;
        }
        if ($avaria !== null) {
            $_GET['avaria'] = $avaria;
        }
        if ($origem !== null) {
            $_GET['origem'] = $origem;
        }
        if ($status !== null) {
            $_GET['status'] = $status;
        }
        if ($periodo !== null) {
            $_GET['periodo'] = $periodo;
        }

        $where = [];

        if (! empty($vencimento_de) && $vencimento_de !== '00/00/0000') {
            $date = DateTime::createFromFormat('d/m/Y', $vencimento_de);

            if ($date) {
                $where['vencimento_de'] = $date->format('Y-m-d');
            }
        }

        if (! empty($vencimento_ate) && $vencimento_ate !== '00/00/0000') {
            $dateObj = DateTime::createFromFormat('d/m/Y', $vencimento_ate);

            if ($dateObj) {
                $where['vencimento_ate'] = $dateObj->format('Y-m-d');
            }
        }

        if (isset($status) && in_array((string) $status, ['0', '1'], true)) {
            $where['baixado'] = (int) $status;
        } elseif ((string) $status === 'vencido') {
            $where['vencido'] = '1';
        }

        if (! empty($cliente)) {
            $where['cliente'] = trim((string) $cliente);
        }

        if (! empty($tipo) && in_array((string) $tipo, ['receita', 'despesa'], true)) {
            $where['tipo'] = (string) $tipo;
        }
        if ((string) $avaria === '1') {
            $where['avaria'] = '1';
        }
        if (! empty($origem) && in_array((string) $origem, ['venda', 'os', 'manual'], true)) {
            $where['origem'] = (string) $origem;
        }

        $this->load->library('pagination');

        $queryPaginacao = http_build_query([
            'vencimento_de' => $vencimento_de,
            'vencimento_ate' => $vencimento_ate,
            'cliente' => $cliente ?? '',
            'tipo' => $tipo ?? '',
            'avaria' => $avaria ?? '',
            'origem' => $origem ?? '',
            'status' => $status ?? '',
            'periodo' => $periodo ?? '',
        ]);
        $this->data['configuration']['base_url'] = site_url('financeiro/lancamentos/?' . $queryPaginacao);
        $this->data['configuration']['total_rows'] = $this->financeiro_model->count('lancamentos', $where);
        $this->data['configuration']['page_query_string'] = true;

        $this->pagination->initialize($this->data['configuration']);

        $this->data['results'] = $this->financeiro_model->get('lancamentos', '*', $where, $this->data['configuration']['per_page'], $this->input->get('per_page'));
        $this->enriquecerOrigensLancamentos($this->data['results']);
        $this->data['totals'] = $this->financeiro_model->getTotals($where);

        $this->data['estatisticas_financeiro'] = $this->financeiro_model->getEstatisticasFinanceiro2();

        $this->data['view'] = 'financeiro/lancamentos';

        return $this->layout();
    }

    /**
     * Resolve e valida em lote a venda ou O.S. originária de cada lançamento.
     *
     * @param array<int, object>|null $results
     */
    private function enriquecerOrigensLancamentos(&$results): void
    {
        if (empty($results) || ! is_array($results)) {
            return;
        }

        $regexVenda = '/\b(?:Fatura\s+de\s+Venda\s*-\s*#|Venda\s*(?:N[º°o\.]*|#))\s*(\d+)\b/iu';
        $regexOs = '/\b(?:Fatura\s+de\s+O\.?S\.?\s*-\s*#|O\.?S\.?\s*(?:N[º°o\.]*|#))\s*(\d+)\b/iu';

        $idsSemOrigemParaReverso = [];
        $vendaIds = [];
        $osIds = [];

        foreach ($results as $r) {
            $tipo = '';
            $origId = 0;

            if (! empty($r->vendas_id)) {
                $tipo = 'venda';
                $origId = (int) $r->vendas_id;
            } elseif (isset($r->os_id) && ! empty($r->os_id)) {
                $tipo = 'os';
                $origId = (int) $r->os_id;
            } else {
                $textoDesc = (string) ($r->descricao ?? '');
                $textoObs = (string) ($r->observacoes ?? '');

                if (preg_match($regexVenda, $textoDesc, $m)) {
                    $tipo = 'venda';
                    $origId = (int) $m[1];
                } elseif (preg_match($regexOs, $textoDesc, $m)) {
                    $tipo = 'os';
                    $origId = (int) $m[1];
                } elseif (preg_match($regexVenda, $textoObs, $m)) {
                    $tipo = 'venda';
                    $origId = (int) $m[1];
                } elseif (preg_match($regexOs, $textoObs, $m)) {
                    $tipo = 'os';
                    $origId = (int) $m[1];
                } elseif (! empty($r->idLancamentos)) {
                    $idsSemOrigemParaReverso[] = (int) $r->idLancamentos;
                }
            }

            $r->origem_tipo = $tipo;
            $r->origem_id = $origId;
            $r->origem_existe = false;

            if ($tipo === 'venda' && $origId > 0) {
                $vendaIds[$origId] = true;
            } elseif ($tipo === 'os' && $origId > 0) {
                $osIds[$origId] = true;
            }
        }

        // Busca reversa para receitas legadas vinculadas via vendas.lancamentos_id
        if (! empty($idsSemOrigemParaReverso) && $this->db->table_exists('vendas') && $this->db->field_exists('lancamentos_id', 'vendas')) {
            $reversos = $this->db->select('idVendas, lancamentos_id')
                ->from('vendas')
                ->where_in('lancamentos_id', array_values(array_unique($idsSemOrigemParaReverso)))
                ->get()
                ->result();
            $mapaReverso = [];
            foreach ($reversos as $rv) {
                $mapaReverso[(int) $rv->lancamentos_id] = (int) $rv->idVendas;
                $vendaIds[(int) $rv->idVendas] = true;
            }
            if (! empty($mapaReverso)) {
                foreach ($results as $r) {
                    $idLanc = (int) ($r->idLancamentos ?? 0);
                    if ($r->origem_tipo === '' && isset($mapaReverso[$idLanc])) {
                        $r->origem_tipo = 'venda';
                        $r->origem_id = $mapaReverso[$idLanc];
                    }
                }
            }
        }

        $vendasExistentes = [];
        if (! empty($vendaIds) && $this->db->table_exists('vendas')) {
            $rowsV = $this->db->select('idVendas')
                ->from('vendas')
                ->where_in('idVendas', array_keys($vendaIds))
                ->get()
                ->result();
            foreach ($rowsV as $v) {
                $vendasExistentes[(int) $v->idVendas] = true;
            }
        }

        $osExistentes = [];
        if (! empty($osIds) && $this->db->table_exists('os')) {
            $rowsO = $this->db->select('idOs')
                ->from('os')
                ->where_in('idOs', array_keys($osIds))
                ->get()
                ->result();
            foreach ($rowsO as $o) {
                $osExistentes[(int) $o->idOs] = true;
            }
        }

        foreach ($results as $r) {
            if ($r->origem_tipo === 'venda' && $r->origem_id > 0) {
                $r->origem_existe = isset($vendasExistentes[$r->origem_id]);
            } elseif ($r->origem_tipo === 'os' && $r->origem_id > 0) {
                $r->origem_existe = isset($osExistentes[$r->origem_id]);
            }
        }
    }

    public function adicionarReceita()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'aLancamento')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar lançamentos.');
            redirect(base_url());
        }
        $this->load->library('form_validation');
        $this->data['custom_error'] = '';
        $urlAtual = $this->input->post('urlAtual');
        if ($this->form_validation->run('receita') == false) {
            $this->data['custom_error'] = (validation_errors() ? '<div class="form_error">' . validation_errors() . '</div>' : false);
        } else {
            $vencimento = $this->input->post('vencimento');
            $recebimento = $this->input->post('recebimento');
            if ($recebimento != null) {
                $recebimento = explode('/', $recebimento);
                $recebimento = $recebimento[2] . '-' . $recebimento[1] . '-' . $recebimento[0];
            }
            if ($vencimento == null) {
                $vencimento = date('d/m/Y');
            }
            try {
                $vencimento = explode('/', $vencimento);
                $vencimento = $vencimento[2] . '-' . $vencimento[1] . '-' . $vencimento[0];
            } catch (Exception $e) {
                $vencimento = date('Y/m/d');
            }
            // Formatação correta dos valores (suporte PT-BR/US)
            $valor = $this->limparValorMonetario($this->input->post('valor'));
            $valor_desconto = $this->limparValorMonetario($this->input->post('valor_desconto'));
            $desconto = $valor_desconto;
            $total_sem_desconto = $valor + $valor_desconto;
            $valor = $total_sem_desconto;
            $total_com_desconto = $valor - $valor_desconto;
            $valor_desconto = $total_com_desconto;
            // Criação do array de dados
            $this->financeiro_model->ensureMaquininhaSchema();
            if (! class_exists('Faturamento_lib', false)) {
                $this->load->library('Faturamento_lib');
            }
            $baixadoRec = $this->input->post('recebido') ? 1 : 0;
            $formaPgtoRec = (string) $this->input->post('formaPgto');
            $tipoRec = (string) set_value('tipo');
            $data = [
                'descricao' => set_value('descricao'),
                'valor' => number_format($valor, 2, '.', ''), // Formatação para garantir 2 casas decimais
                'valor_desconto' => number_format($valor_desconto, 2, '.', ''), // Formatação para garantir 2 casas decimais
                'desconto' => $desconto,
                'tipo_desconto' => 'real',
                'data_vencimento' => $vencimento,
                'data_pagamento' => $baixadoRec ? ($recebimento != null ? $recebimento : $vencimento) : null,
                'baixado' => $baixadoRec,
                'cliente_fornecedor' => set_value('cliente'),
                'forma_pgto' => $formaPgtoRec,
                'tipo' => $tipoRec,
                'observacoes' => set_value('observacoes'),
                'usuarios_id' => $this->session->userdata('id_admin'),
            ];
            if ($this->db->field_exists('taxa_maquininha_valor', 'lancamentos')) {
                if ($tipoRec === 'receita' && $baixadoRec === 1) {
                    $calcMaqRec = Faturamento_lib::calcularTaxaMaquininha($formaPgtoRec, $this->input->post('parcelas_cartao'), $valor_desconto);
                    $data['parcelas_cartao'] = $calcMaqRec['parcelas_cartao'];
                    $data['taxa_maquininha_pct'] = $calcMaqRec['taxa_pct'];
                    $data['taxa_maquininha_valor'] = $calcMaqRec['taxa_valor'];
                } else {
                    $data['parcelas_cartao'] = null;
                    $data['taxa_maquininha_pct'] = 0.00;
                    $data['taxa_maquininha_valor'] = 0.00;
                }
            }
            if ($this->input->post('idFornecedor')) {
                $data['clientes_id'] = $this->input->post('idFornecedor');
            }
            if ($this->input->post('idCliente')) {
                $data['clientes_id'] = $this->input->post('idCliente');
            }
            // Inserção dos dados no banco
            if ($this->financeiro_model->add('lancamentos', $data) == true) {
                $this->session->set_flashdata('success', 'Lançamento adicionado com sucesso!');
                log_info('Adicionou um lançamento em Financeiro');
                redirect($urlAtual);
            } else {
                $this->data['custom_error'] = '<div class="form_error"><p>Ocorreu um erro.</p></div>';
            }
        }
        $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar adicionar o lançamento.');
        redirect($urlAtual);
    }

    public function adicionarReceita_parc()
    {
        //$this->load->library('form_validation');
        //$this->data['custom_error'] = '';
        $urlAtual = $this->input->post('urlAtual');
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aLancamento')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar lançamentos.');
            redirect(base_url());
        } else {

            $valor_desconto = $this->limparValorMonetario($this->input->post('desconto_parc') ?: 0);
            $entrada = $this->limparValorMonetario($this->input->post('entrada') ?: 0);

            $qtdparcelas_parc = max(1, (int) ($this->input->post('qtdparcelas_parc') ?: 1)); //4x
            $valor_parc = $this->limparValorMonetario($this->input->post('valor_parc')); //450
            $valorparcelas = ($valor_parc - $entrada) / $qtdparcelas_parc;

            $desconto_por_parcela = $valor_desconto > 0 ? ($valor_desconto / $qtdparcelas_parc) : 0;

            //para por na descrição, valor total sem desconto e sem parcelamento
            $descricao_parc_valor = $valor_parc + $valor_desconto;

            //cria variavel para pegar o valor total ja com o desconto e diminui com o desconto
            $total_com_desconto = $valorparcelas + $desconto_por_parcela;

            if ($entrada >= $valor_parc) {
                $this->session->set_flashdata('error', 'O valor da entrada não pode ser maior ou igual ao valor total da receita/Despesa!');
                redirect($urlAtual);
            }

            $dia_pgto = $this->input->post('dia_pgto');
            $dia_base_pgto = $this->input->post('dia_base_pgto');
            $recebimento = $this->input->post('recebimento');

            try {
                $dia_pgto = explode('/', $dia_pgto);
                $dia_pgto = $dia_pgto[2] . '-' . $dia_pgto[1] . '-' . $dia_pgto[0];

                $dia_base_pgto = explode('/', $dia_base_pgto);
                $dia_base_pgto = $dia_base_pgto[2] . '-' . $dia_base_pgto[1] . '-' . $dia_base_pgto[0];
            } catch (Exception $e) {
                $dia_pgto = date('Y/m/d');
                $dia_base_pgto = date('Y/m/d');
            }

            if ($recebimento) {
                try {

                    $recebimento = explode('/', $recebimento);
                    $recebimento = $recebimento[2] . '-' . $recebimento[1] . '-' . $recebimento[0];
                } catch (Exception) {
                }
            }

            $comissao = $this->input->post('comissao');

            if (! validate_money($comissao)) {
                $comissao = str_replace([',', '.'], ['', ''], $comissao);
            }

            if ($entrada == 0) {
                $loops = 1;
                while ($loops <= $qtdparcelas_parc) {
                    $myDateTimeISO = $dia_base_pgto;
                    $loopsmes = $loops - 1;
                    $addThese = $loopsmes;
                    $myDateTime = new DateTime($myDateTimeISO);
                    $myDayOfMonth = date_format($myDateTime, 'j');
                    date_modify($myDateTime, "+$addThese months");

                    //Descobre se o dia do mês caiu
                    $myNewDayOfMonth = date_format($myDateTime, 'j');
                    if ($myDayOfMonth > 28 && $myNewDayOfMonth < 4) {
                        //Em caso afirmativo, corrija voltando o número de dias que transbordaram
                        date_modify($myDateTime, "-$myNewDayOfMonth days");
                    }

                    $data = [
                        'descricao' => $this->input->post('descricao_parc') . ' - Parcelamento de R$' . $descricao_parc_valor . '  [' . $loops . '/' . $qtdparcelas_parc . ']',
                        'valor' => $total_com_desconto,
                        'desconto' => $desconto_por_parcela,
                        'tipo_desconto' => 'real',
                        'valor_desconto' => $valorparcelas,
                        'data_vencimento' => date_format($myDateTime, 'Y-m-d'),
                        'data_pagamento' => $recebimento ?: date_format($myDateTime, 'Y-m-d'),
                        'baixado' => 0,
                        'cliente_fornecedor' => $this->input->post('cliente_parc'),
                        'clientes_id' => $this->input->post('idCliente_parc'),
                        'observacoes' => $this->input->post('observacoes_parc'),
                        'forma_pgto' => $this->input->post('formaPgto_parc'),
                        'tipo' => $this->input->post('tipo_parc'),
                        'usuarios_id' => $this->session->userdata('id_admin'),
                    ];

                    if ($this->financeiro_model->add('lancamentos', $data) == true) {
                        $this->session->set_flashdata('success', 'Lançamento adicionado com sucesso!');
                        log_info('Adicionou um lançamento em Financeiro');
                    } else {
                        $this->data['custom_error'] = '<div class="form_error"><p>Ocorreu um erro.</p></div>';
                    }
                    $loops++;
                }

                redirect($urlAtual);
            } else {
                $desconto_entrada = '0';
                $data1 = [
                    'descricao' => $this->input->post('descricao_parc') . ' - Entrada do parc. de R$' . $descricao_parc_valor . ' ',
                    'valor' => $entrada,
                    'desconto' => $desconto_entrada,
                    'valor_desconto' => $entrada,
                    'tipo_desconto' => 'real',
                    'data_vencimento' => $dia_pgto,
                    'data_pagamento' => $dia_pgto != null ? $dia_pgto : date('Y-m-d'),
                    'baixado' => 1,
                    'cliente_fornecedor' => $this->input->post('cliente_parc'),
                    'clientes_id' => $this->input->post('idCliente_parc'),
                    'observacoes' => $this->input->post('observacoes_parc'),
                    'forma_pgto' => $this->input->post('formaPgto_parc'),
                    'tipo' => $this->input->post('tipo_parc'),
                    'usuarios_id' => $this->session->userdata('id_admin'),
                ];
                // if (empty($data['valor_desconto'])) {
                //     $data['valor_desconto'] =  "0";
                // }

                $this->financeiro_model->add1('lancamentos', $data1);

                $loops = 1;
                while ($loops <= $qtdparcelas_parc) {
                    $myDateTimeISO = $dia_base_pgto;
                    $loopsmes = $loops - 1;
                    $addThese = $loopsmes;
                    $myDateTime = new DateTime($myDateTimeISO);
                    $myDayOfMonth = date_format($myDateTime, 'j');
                    date_modify($myDateTime, "+$addThese months");

                    //Find out if the day-of-month has dropped
                    $myNewDayOfMonth = date_format($myDateTime, 'j');
                    if ($myDayOfMonth > 28 && $myNewDayOfMonth < 4) {
                        //If so, fix by going back the number of days that have spilled over
                        date_modify($myDateTime, "-$myNewDayOfMonth days");
                    }

                    $data = [
                        'descricao' => $this->input->post('descricao_parc') . ' - Parcelamento de R$' . $descricao_parc_valor . ' [' . $loops . '/' . $qtdparcelas_parc . ']',
                        'valor' => $total_com_desconto,
                        'desconto' => $desconto_por_parcela,
                        'tipo_desconto' => 'real',
                        'valor_desconto' => $valorparcelas,
                        'data_vencimento' => date_format($myDateTime, 'Y-m-d'),
                        'data_pagamento' => date_format($myDateTime, 'Y-m-d'),
                        'baixado' => 0,
                        'cliente_fornecedor' => $this->input->post('cliente_parc'),
                        'observacoes' => $this->input->post('observacoes_parc'),
                        'forma_pgto' => $this->input->post('formaPgto_parc'),
                        'tipo' => $this->input->post('tipo_parc'),
                        'usuarios_id' => $this->session->userdata('id_admin'),

                    ];

                    // if (empty($data['valor_desconto'])) {
                    //     $data['valor_desconto'] =  "0";
                    // }

                    if ($this->financeiro_model->add('lancamentos', $data) == true) {
                        $this->session->set_flashdata('success', 'Lançamento adicionado com sucesso!');
                        log_info('Adicionou um lançamento em Financeiro');
                    } else {
                        $this->data['custom_error'] = '<div class="form_error"><p>Ocorreu um erro.</p></div>';
                    }
                    $loops++;
                }

                redirect($urlAtual);
            }
        }

        $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar adicionar o lançamento');
        redirect($urlAtual);
    }

    public function adicionarDespesa()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aLancamento')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar lançamentos.');
            redirect(base_url());
        }

        $this->load->library('form_validation');
        $this->data['custom_error'] = '';
        $urlAtual = $this->input->post('urlAtual');
        if ($this->form_validation->run('despesa') == false) {
            $this->data['custom_error'] = (validation_errors() ? '<div class="form_error">' . validation_errors() . '</div>' : false);
        } else {
            $vencimento = $this->input->post('vencimento');
            $pagamento = $this->input->post('pagamento');

            if ($pagamento != null) {
                $pagamento = explode('/', $pagamento);
                $pagamento = $pagamento[2] . '-' . $pagamento[1] . '-' . $pagamento[0];
            }

            if ($vencimento == null) {
                $vencimento = date('d/m/Y');
            }

            try {
                $vencimento = explode('/', $vencimento);
                $vencimento = $vencimento[2] . '-' . $vencimento[1] . '-' . $vencimento[0];
            } catch (Exception $e) {
                $vencimento = date('Y/m/d');
            }

            $valor = number_format($this->limparValorMonetario($this->input->post('valor')), 2, '.', '');

            $baixadoDes = $this->input->post('pago') ? 1 : 0;
            $data = [
                'descricao' => set_value('descricao'),
                'valor' => $valor,
                'data_vencimento' => $vencimento,
                'data_pagamento' => $baixadoDes ? ($pagamento != null ? $pagamento : $vencimento) : null,
                'baixado' => $baixadoDes,
                'cliente_fornecedor' => set_value('fornecedor'),
                'forma_pgto' => $this->input->post('formaPgto'),
                'tipo' => set_value('tipo'),
                'observacoes' => set_value('observacoes'),
                'usuarios_id' => $this->session->userdata('id_admin'),
            ];

            if (set_value('idFornecedor')) {
                $data['clientes_id'] = set_value('idFornecedor');
            }
            if (set_value('idCliente')) {
                $data['clientes_id'] = set_value('idCliente');
            }
            if ($this->financeiro_model->add('lancamentos', $data) == true) {
                $this->session->set_flashdata('success', 'Despesa adicionada com sucesso!');
                log_info('Adicionou uma despesa');
                redirect($urlAtual);
            } else {
                $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar adicionar despesa!');
                redirect($urlAtual);
            }
        }

        $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar adicionar despesa.');
        redirect($urlAtual);
    }

    public function editar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eLancamento')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para editar lançamentos.');
            redirect(base_url());
        }

        $this->load->library('form_validation');
        $this->data['custom_error'] = '';
        $urlAtual = $this->input->post('urlAtual');

        $this->form_validation->set_rules('descricao', '', 'trim|required');
        $this->form_validation->set_rules('fornecedor', '', 'trim|required');
        $this->form_validation->set_rules('valor', '', 'trim|required');
        $this->form_validation->set_rules('vencimento', '', 'trim|required');
        $this->form_validation->set_rules('pagamento', '', 'trim');

        if ($this->form_validation->run() == false) {
            $this->data['custom_error'] = (validation_errors() ? '<div class="form_error">' . validation_errors() . '</div>' : false);
        } else {
            $vencimento = $this->input->post('vencimento');
            $pagamento = $this->input->post('pagamento');

            try {
                $vencimento = explode('/', $vencimento);
                $vencimento = $vencimento[2] . '-' . $vencimento[1] . '-' . $vencimento[0];

                if ($pagamento) {
                    $pagamento = explode('/', $pagamento);
                    $pagamento = $pagamento[2] . '-' . $pagamento[1] . '-' . $pagamento[0];
                }
            } catch (Exception $e) {
                $vencimento = date('Y/m/d');
            }

            $valor = $this->limparValorMonetario($this->input->post('valor'));
            //Se o valor_desconto for vázio, seta a variavel com valor 0, se não for vazio recebe o valor de desconto
            $valor_desconto = $this->limparValorMonetario($this->input->post('valor_desconto_editar')); // valor do total + desconto

            $valor_total = $valor + $valor_desconto; //90 + 10=100
            $valor_com_desconto = $valor_total - $valor_desconto;

            $this->financeiro_model->ensureMaquininhaSchema();
            if (! class_exists('Faturamento_lib', false)) {
                $this->load->library('Faturamento_lib');
            }
            $baixado = $this->input->post('pago') ? 1 : 0;
            $formaEdit = (string) $this->input->post('formaPgto');
            $tipoEdit = (string) $this->input->post('tipo');

            $data = [
                'descricao' => $this->input->post('descricao'),
                'data_vencimento' => $vencimento,
                'data_pagamento' => $baixado ? ($pagamento ?: $vencimento) : null,
                'valor' => $valor_total,
                'desconto' => $valor_desconto,
                'tipo_desconto' => 'real',
                'valor_desconto' => $valor_com_desconto,
                'baixado' => $baixado,
                'cliente_fornecedor' => $this->input->post('fornecedor'),
                'forma_pgto' => $formaEdit,
                'tipo' => $tipoEdit,
                'observacoes' => $this->input->post('observacoes'),
                'usuarios_id' => $this->session->userdata('id_admin'),
            ];

            if ($this->input->post('idFornecedor')) {
                $data['clientes_id'] = $this->input->post('idFornecedor');
            }
            if (empty($data['valor_desconto'])) {
                $data['valor_desconto'] = '0';
            }

            if ($this->input->post('idCliente')) {
                $data['clientes_id'] = $this->input->post('idCliente');
            }

            $valorPagoParcial = $this->limparValorMonetario($this->input->post('valor_pago_parcial'));
            $idEditLanc = (int) $this->input->post('id');
            $lancOrig = $idEditLanc > 0
                ? $this->db->where('idLancamentos', $idEditLanc)->limit(1)->get('lancamentos')->row()
                : null;

            $hasMaqEdit = $this->db->field_exists('taxa_maquininha_valor', 'lancamentos');
            $parcelasEditPost = $this->input->post('parcelas_cartao');
            $parcelasEditVal = ($parcelasEditPost !== null && $parcelasEditPost !== '')
                ? (int) $parcelasEditPost
                : (int) ($lancOrig->parcelas_cartao ?? 1);

            $this->db->trans_start();

            if ($baixado == 1 && $valorPagoParcial > 0 && $valorPagoParcial < $valor_com_desconto) {
                $data['valor_desconto'] = $valorPagoParcial;
                $data['valor'] = $valorPagoParcial + $valor_desconto;

                $saldoRestante = $valor_com_desconto - $valorPagoParcial;
                $dataNovaParcela = $data;
                $dataNovaParcela['valor'] = $saldoRestante;
                $dataNovaParcela['desconto'] = 0;
                $dataNovaParcela['valor_desconto'] = $saldoRestante;
                $dataNovaParcela['baixado'] = 0;
                $dataNovaParcela['data_pagamento'] = null;
                if ($hasMaqEdit) {
                    if ($tipoEdit === 'receita') {
                        $calcMaqPaga = Faturamento_lib::calcularTaxaMaquininha($formaEdit, $parcelasEditVal, $valorPagoParcial);
                        $data['parcelas_cartao'] = $calcMaqPaga['parcelas_cartao'];
                        $data['taxa_maquininha_pct'] = $calcMaqPaga['taxa_pct'];
                        $data['taxa_maquininha_valor'] = $calcMaqPaga['taxa_valor'];
                    } else {
                        $data['parcelas_cartao'] = null;
                        $data['taxa_maquininha_pct'] = 0.00;
                        $data['taxa_maquininha_valor'] = 0.00;
                    }
                    $dataNovaParcela['parcelas_cartao'] = null;
                    $dataNovaParcela['taxa_maquininha_pct'] = 0.00;
                    $dataNovaParcela['taxa_maquininha_valor'] = 0.00;
                }
                if ($lancOrig) {
                    if (! empty($lancOrig->vendas_id)) {
                        $dataNovaParcela['vendas_id'] = (int) $lancOrig->vendas_id;
                    }
                    if ($this->db->field_exists('os_id', 'lancamentos') && ! empty($lancOrig->os_id)) {
                        $dataNovaParcela['os_id'] = (int) $lancOrig->os_id;
                    }
                }
                $descricaoBase = $data['descricao'];
                // Remover sufixo duplicado caso o lançamento já seja um saldo restante
                if (str_ends_with($descricaoBase, ' (Saldo Restante)')) {
                    $descricaoBase = substr($descricaoBase, 0, -strlen(' (Saldo Restante)'));
                }
                $dataNovaParcela['descricao'] = $descricaoBase . ' (Saldo Restante)';
                
                $this->financeiro_model->add('lancamentos', $dataNovaParcela);
            } elseif ($hasMaqEdit) {
                if ($tipoEdit === 'receita' && $baixado == 1) {
                    $calcMaqFull = Faturamento_lib::calcularTaxaMaquininha($formaEdit, $parcelasEditVal, $valor_com_desconto);
                    $data['parcelas_cartao'] = $calcMaqFull['parcelas_cartao'];
                    $data['taxa_maquininha_pct'] = $calcMaqFull['taxa_pct'];
                    $data['taxa_maquininha_valor'] = $calcMaqFull['taxa_valor'];
                } else {
                    $data['parcelas_cartao'] = null;
                    $data['taxa_maquininha_pct'] = 0.00;
                    $data['taxa_maquininha_valor'] = 0.00;
                }
            }

            if ($this->financeiro_model->edit('lancamentos', $data, 'idLancamentos', $this->input->post('id')) == true) {
                $this->db->trans_complete();
                if ($this->db->trans_status() === false) {
                    $this->db->trans_rollback();
                    $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar editar lançamento!');
                } else {
                    $this->load->model('vendedores_model');
                    $this->vendedores_model->sincronizarCarteiraPorLancamento($lancOrig, false);
                    $this->session->set_flashdata('success', 'Lançamento editado com sucesso!');
                    log_info('Alterou um lançamento no financeiro. ID' . $this->input->post('id'));
                }
                redirect($urlAtual);
            } else {
                $this->db->trans_rollback();
                $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar editar lançamento!');
                redirect($urlAtual);
            }
        }

        $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar editar lançamento.');
        redirect($urlAtual);
    }

    /**
     * Calcula o intervalo padrão (d/m/Y) para URLs diretas com ?periodo=...
     *
     * @return array{0: string, 1: string}
     */
    private function resolverIntervaloPeriodo(string $periodo): array
    {
        switch ($periodo) {
            case 'hoje':
                $hoje = date('d/m/Y');
                return [$hoje, $hoje];
            case 'ontem':
                $ontem = date('d/m/Y', strtotime('-1 day'));
                return [$ontem, $ontem];
            case 'semana':
                $dow = (int) date('w');
                $de = date('d/m/Y', strtotime('-' . $dow . ' days'));
                $ate = date('d/m/Y', strtotime('+' . (6 - $dow) . ' days'));
                return [$de, $ate];
            case 'mesAnterior':
                return [
                    date('d/m/Y', strtotime('first day of last month')),
                    date('d/m/Y', strtotime('last day of last month')),
                ];
            case 'mes':
                return [date('01/m/Y'), date('t/m/Y')];
            case 'mesPosterior':
                return [
                    date('d/m/Y', strtotime('first day of next month')),
                    date('d/m/Y', strtotime('last day of next month')),
                ];
            case 'ano':
                return [date('01/01/Y'), date('31/12/Y')];
            case 'todos':
            case 'personalizado':
            default:
                return ['', ''];
        }
    }

    public function darBaixaRapida()
    {
        $this->output->set_content_type('application/json', 'utf-8');

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eLancamento')) {
            echo json_encode(['result' => false, 'message' => 'Você não tem permissão para editar lançamentos.']);
            return;
        }

        $id = (int) $this->input->post('id');
        if ($id <= 0) {
            echo json_encode(['result' => false, 'message' => 'ID de lançamento inválido.']);
            return;
        }

        $lanc = $this->db->where('idLancamentos', $id)->limit(1)->get('lancamentos')->row();
        if (! $lanc) {
            echo json_encode(['result' => false, 'message' => 'Lançamento não encontrado.']);
            return;
        }
        if ((int) $lanc->baixado === 1) {
            echo json_encode(['result' => false, 'message' => 'Este lançamento já está pago.']);
            return;
        }

        $this->financeiro_model->ensureMaquininhaSchema();
        if (! class_exists('Faturamento_lib', false)) {
            $this->load->library('Faturamento_lib');
        }
        $hasMaqBaixa = $this->db->field_exists('taxa_maquininha_valor', 'lancamentos');
        $dataUpdate = [
            'baixado' => 1,
            'data_pagamento' => date('Y-m-d'),
            'usuarios_id' => $this->session->userdata('id_admin'),
        ];
        if ($hasMaqBaixa && ($lanc->tipo ?? '') === 'receita') {
            $baseBaixa = (! empty($lanc->valor_desconto) && (float) $lanc->valor_desconto > 0) ? (float) $lanc->valor_desconto : (float) ($lanc->valor ?? 0);
            $calcBaixa = Faturamento_lib::calcularTaxaMaquininha($lanc->forma_pgto ?? '', $lanc->parcelas_cartao ?? 1, $baseBaixa);
            $dataUpdate['parcelas_cartao'] = $calcBaixa['parcelas_cartao'];
            $dataUpdate['taxa_maquininha_pct'] = $calcBaixa['taxa_pct'];
            $dataUpdate['taxa_maquininha_valor'] = $calcBaixa['taxa_valor'];
        }

        $this->db->trans_start();
        $ok = $this->financeiro_model->edit('lancamentos', $dataUpdate, 'idLancamentos', $id);
        $this->db->trans_complete();

        if (! $ok || $this->db->trans_status() === false) {
            $this->db->trans_rollback();
            echo json_encode(['result' => false, 'message' => 'Ocorreu um erro ao dar baixa no lançamento.']);
            return;
        }

        $this->load->model('vendedores_model');
        $this->vendedores_model->sincronizarCarteiraPorLancamento($lanc, false);
        log_info('Realizou baixa rápida no lançamento financeiro. ID ' . $id);

        echo json_encode(['result' => true, 'message' => 'Lançamento baixado com sucesso!']);
    }

    public function excluirLancamento()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'dLancamento')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir lançamentos.');
            redirect(base_url());
        }

        $id = (int) $this->input->post('id');

        if ($id <= 0) {
            $json = ['result' => false, 'message' => 'ID inválido'];
            echo json_encode($json);
            exit();
        }

        // Começa a transação
        /** @var CI_DB_mysqli_driver $db */
        $db = $this->db;
        $lanc = $db->where('idLancamentos', $id)->limit(1)->get('lancamentos')->row();

        $db->trans_start();

        $hasOsIdCol = $db->field_exists('os_id', 'lancamentos');
        $vendaId = ($lanc && ! empty($lanc->vendas_id)) ? (int) $lanc->vendas_id : 0;
        if ($vendaId <= 0) {
            $vRef = $db->select('idVendas')->where('lancamentos_id', $id)->limit(1)->get('vendas')->row();
            if ($vRef) {
                $vendaId = (int) $vRef->idVendas;
            }
        }

        if ($vendaId > 0 && (! $lanc || strtolower((string) ($lanc->tipo ?? '')) === 'receita')) {
            $outraRec = $db->select('idLancamentos')
                ->from('lancamentos')
                ->where('tipo', 'receita')
                ->where('idLancamentos !=', $id)
                ->group_start()
                ->where('vendas_id', $vendaId)
                ->or_where('descricao', 'Fatura de Venda - #' . $vendaId)
                ->or_like('descricao', 'Fatura de Venda - #' . $vendaId . ' ', 'after')
                ->or_where('descricao', 'Venda Nº ' . $vendaId)
                ->or_like('descricao', 'Venda Nº ' . $vendaId . ' ', 'after')
                ->group_end()
                ->order_by('idLancamentos', 'ASC')
                ->limit(1)
                ->get()
                ->row();

            if ($outraRec) {
                $db->set('lancamentos_id', (int) $outraRec->idLancamentos)
                    ->where('idVendas', $vendaId)
                    ->where('lancamentos_id', $id)
                    ->update('vendas');
            } else {
                $db->set('lancamentos_id', null)
                    ->set('faturado', 0)
                    ->where('idVendas', $vendaId)
                    ->update('vendas');
                $db->set('status', 'Finalizado')
                    ->where('idVendas', $vendaId)
                    ->where('status', 'Faturado')
                    ->update('vendas');
                $db->where('tipo', 'despesa')
                    ->where('baixado', 0)
                    ->where('cliente_fornecedor', 'Custo Automático')
                    ->group_start()
                    ->where('vendas_id', $vendaId)
                    ->or_where('descricao', 'Venda Nº ' . $vendaId . ' - Produtos')
                    ->or_like('descricao', 'Venda Nº ' . $vendaId . ' - Produtos ', 'after')
                    ->group_end()
                    ->delete('lancamentos');
            }
        } else {
            // Fallback para lançamentos legados sem vendas_id
            $db->set('lancamentos_id', null);
            $db->set('faturado', 0);
            $db->set('status', 'Finalizado');
            $db->where('lancamentos_id', $id);
            $db->update('vendas');
        }

        $osId = ($lanc && $hasOsIdCol && ! empty($lanc->os_id)) ? (int) $lanc->os_id : 0;
        if ($osId <= 0) {
            $osRef = $db->select('idOs')->where('lancamento', $id)->limit(1)->get('os')->row();
            if ($osRef) {
                $osId = (int) $osRef->idOs;
            }
        }

        if ($osId > 0 && (! $lanc || strtolower((string) ($lanc->tipo ?? '')) === 'receita')) {
            $outraRecOsQuery = $db->select('idLancamentos')
                ->from('lancamentos')
                ->where('tipo', 'receita')
                ->where('idLancamentos !=', $id)
                ->group_start();
            if ($hasOsIdCol) {
                $outraRecOsQuery->where('os_id', $osId);
            } else {
                $outraRecOsQuery->where('1 = 0', null, false);
            }
            $outraRecOs = $outraRecOsQuery
                ->or_where('descricao', 'OS Nº ' . $osId)
                ->or_like('descricao', 'OS Nº ' . $osId . ' ', 'after')
                ->or_where('descricao', 'Fatura de OS - #' . $osId)
                ->or_like('descricao', 'Fatura de OS - #' . $osId . ' ', 'after')
                ->group_end()
                ->order_by('idLancamentos', 'ASC')
                ->limit(1)
                ->get()
                ->row();

            if ($outraRecOs) {
                $db->set('lancamento', (int) $outraRecOs->idLancamentos)
                    ->where('idOs', $osId)
                    ->where('lancamento', $id)
                    ->update('os');
            } else {
                $db->set('lancamento', null)
                    ->set('faturado', 0);
                if ($db->field_exists('data_faturamento', 'os')) {
                    $db->set('data_faturamento', null);
                }
                $db->where('idOs', $osId)->update('os');
                $db->set('status', 'Finalizado')
                    ->where('idOs', $osId)
                    ->where('status', 'Faturado')
                    ->update('os');

                $delDespOs = $db->where('tipo', 'despesa')
                    ->where('baixado', 0)
                    ->where('cliente_fornecedor', 'Custo Automático')
                    ->group_start();
                if ($hasOsIdCol) {
                    $delDespOs->where('os_id', $osId);
                } else {
                    $delDespOs->where('1 = 0', null, false);
                }
                $delDespOs->or_where('descricao', 'OS Nº ' . $osId . ' - Produtos')
                    ->or_like('descricao', 'OS Nº ' . $osId . ' - Produtos ', 'after')
                    ->or_where('descricao', 'OS Nº ' . $osId . ' - Serviços')
                    ->or_like('descricao', 'OS Nº ' . $osId . ' - Serviços ', 'after')
                    ->group_end()
                    ->delete('lancamentos');
            }
        }

        if ($db->table_exists('vendedores_carteira_pagamentos')) {
            $db->where('lancamentos_id', $id)->update('vendedores_carteira_pagamentos', ['lancamentos_id' => null]);
        }

        // Exclui o lançamento
        $result = $this->financeiro_model->delete('lancamentos', 'idLancamentos', $id);

        if ($result) {
            $this->db->trans_complete();

            if ($this->db->trans_status() === FALSE) {
                $this->db->trans_rollback();
                $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar excluir o lançamento.');
                $json = ['result' => false, 'message' => 'Erro na transação'];
            } else {
                $this->load->model('vendedores_model');
                $this->vendedores_model->sincronizarCarteiraPorLancamento($lanc, false);
                log_info('Excluiu um lançamento. ID: ' . $id);
                $this->session->set_flashdata('success', 'Lançamento excluído com sucesso!');
                $json = ['result' => true];
            }
        } else {
            $this->db->trans_rollback();
            $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar excluir o lançamento.');
            $json = ['result' => false, 'message' => 'Erro ao excluir lançamento'];
        }

        echo json_encode($json);
        exit();
    }

    public function baixarColetivo()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eLancamento')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para editar lançamentos.');
            redirect(base_url() . 'index.php/financeiro/lancamentos');
        }

        $ids = $this->input->post('ids');
        if (empty($ids) || !is_array($ids)) {
            $this->session->set_flashdata('error', 'Nenhum lançamento válido selecionado para baixa.');
            redirect($this->input->post('urlAtual') ?: base_url() . 'index.php/financeiro/lancamentos');
        }

        // Sanitizar IDs
        $ids = array_map('intval', $ids);
        $ids = array_filter($ids, function($v) { return $v > 0; });
        if (empty($ids)) {
            $this->session->set_flashdata('error', 'Lançamentos inválidos.');
            redirect($this->input->post('urlAtual') ?: base_url() . 'index.php/financeiro/lancamentos');
        }

        $opcaoDataBaixa = $this->input->post('opcao_data_baixa') ?: 'calendario';

        $pagamentoManual = $this->input->post('data_pagamento');
        if ($pagamentoManual) {
            $pFormat = explode('/', $pagamentoManual);
            if (count($pFormat) == 3) {
                $pagamentoManual = $pFormat[2] . '-' . $pFormat[1] . '-' . $pFormat[0];
            }
        } else {
            $pagamentoManual = date('Y-m-d');
        }

        $formaPgto = $this->input->post('forma_pgto') ?: 'Dinheiro';
        $valorInformadoStr = $this->input->post('valor_pago');
        $valorInformado = null;
        if ($valorInformadoStr !== null && $valorInformadoStr !== '') {
            $valorInformado = $this->limparValorMonetario($valorInformadoStr);
        }

        // Helper para resolver qual data de pagamento aplicar no lançamento
        $obterDataPagamento = function($lancamentoObj) use ($opcaoDataBaixa, $pagamentoManual) {
            if ($opcaoDataBaixa === 'original') {
                if (!empty($lancamentoObj->data_vencimento) && $lancamentoObj->data_vencimento !== '0000-00-00') {
                    return $lancamentoObj->data_vencimento;
                }
            }
            return $pagamentoManual;
        };

        // Buscar os lançamentos selecionados pendentes ordenados por data de vencimento (e id)
        $this->db->where_in('idLancamentos', $ids);
        $this->db->where('baixado', 0);
        $this->db->order_by('data_vencimento', 'ASC');
        $this->db->order_by('idLancamentos', 'ASC');
        $lancamentos = $this->db->get('lancamentos')->result();

        if (empty($lancamentos)) {
            $this->session->set_flashdata('error', 'Nenhum lançamento pendente encontrado dentre os selecionados.');
            redirect($this->input->post('urlAtual') ?: base_url() . 'index.php/financeiro/lancamentos');
        }

        // Calcular total real selecionado (considerando valor_desconto ou valor)
        $totalOriginal = 0;
        foreach ($lancamentos as $l) {
            $val = (!empty($l->valor_desconto) && floatval($l->valor_desconto) > 0) ? floatval($l->valor_desconto) : floatval($l->valor);
            $totalOriginal += $val;
        }

        if ($valorInformado === null || $valorInformado <= 0) {
            $valorInformado = $totalOriginal;
        }

        $this->financeiro_model->ensureMaquininhaSchema();
        if (! class_exists('Faturamento_lib', false)) {
            $this->load->library('Faturamento_lib');
        }
        $hasMaqColetivo = $this->db->field_exists('taxa_maquininha_valor', 'lancamentos');

        $this->db->trans_start();

        // Cenário 1: Pagamento Integral ou Superior
        if ($valorInformado >= round($totalOriginal, 2)) {
            foreach ($lancamentos as $l) {
                $dataBaixa = $obterDataPagamento($l);
                $upData = [
                    'baixado' => 1,
                    'data_pagamento' => $dataBaixa,
                    'forma_pgto' => $formaPgto,
                    'usuarios_id' => $this->session->userdata('id_admin')
                ];
                if ($hasMaqColetivo && ($l->tipo ?? '') === 'receita') {
                    $baseL = (! empty($l->valor_desconto) && (float) $l->valor_desconto > 0) ? (float) $l->valor_desconto : (float) ($l->valor ?? 0);
                    $calcL = Faturamento_lib::calcularTaxaMaquininha($formaPgto, $l->parcelas_cartao ?? 1, $baseL);
                    $upData['parcelas_cartao'] = $calcL['parcelas_cartao'];
                    $upData['taxa_maquininha_pct'] = $calcL['taxa_pct'];
                    $upData['taxa_maquininha_valor'] = $calcL['taxa_valor'];
                }
                $this->financeiro_model->edit('lancamentos', $upData, 'idLancamentos', $l->idLancamentos);
            }
            $msgSucesso = count($lancamentos) . ' lançamentos baixados com sucesso!';
        } else {
            // Cenário 2: Pagamento Parcial Coletivo
            // Vai cobrindo os lançamentos na ordem. Se o saldo não cobrir o último integralmente, faz a baixa parcial nele e cria (Saldo Restante).
            $restantePagar = $valorInformado;
            $baixadosCount = 0;

            foreach ($lancamentos as $l) {
                $valAtual = (!empty($l->valor_desconto) && floatval($l->valor_desconto) > 0) ? floatval($l->valor_desconto) : floatval($l->valor);
                $descontoAtual = floatval($l->desconto);
                $dataBaixa = $obterDataPagamento($l);

                if ($restantePagar >= $valAtual) {
                    // Cobre este lançamento integralmente
                    $upData = [
                        'baixado' => 1,
                        'data_pagamento' => $dataBaixa,
                        'forma_pgto' => $formaPgto,
                        'usuarios_id' => $this->session->userdata('id_admin')
                    ];
                    if ($hasMaqColetivo && ($l->tipo ?? '') === 'receita') {
                        $calcL = Faturamento_lib::calcularTaxaMaquininha($formaPgto, $l->parcelas_cartao ?? 1, $valAtual);
                        $upData['parcelas_cartao'] = $calcL['parcelas_cartao'];
                        $upData['taxa_maquininha_pct'] = $calcL['taxa_pct'];
                        $upData['taxa_maquininha_valor'] = $calcL['taxa_valor'];
                    }
                    $this->financeiro_model->edit('lancamentos', $upData, 'idLancamentos', $l->idLancamentos);
                    $restantePagar -= $valAtual;
                    $baixadosCount++;
                } elseif ($restantePagar > 0) {
                    // Cobre parcialmente este lançamento
                    $valorPagoNeste = $restantePagar;
                    $saldoDevedor = $valAtual - $valorPagoNeste;

                    // Baixa o atual com o valor que restava
                    $upData = [
                        'valor' => $valorPagoNeste + $descontoAtual,
                        'valor_desconto' => $valorPagoNeste,
                        'baixado' => 1,
                        'data_pagamento' => $dataBaixa,
                        'forma_pgto' => $formaPgto,
                        'usuarios_id' => $this->session->userdata('id_admin')
                    ];
                    if ($hasMaqColetivo && ($l->tipo ?? '') === 'receita') {
                        $calcLP = Faturamento_lib::calcularTaxaMaquininha($formaPgto, $l->parcelas_cartao ?? 1, $valorPagoNeste);
                        $upData['parcelas_cartao'] = $calcLP['parcelas_cartao'];
                        $upData['taxa_maquininha_pct'] = $calcLP['taxa_pct'];
                        $upData['taxa_maquininha_valor'] = $calcLP['taxa_valor'];
                    }
                    $this->financeiro_model->edit('lancamentos', $upData, 'idLancamentos', $l->idLancamentos);
                    $baixadosCount++;

                    // Criar lançamento com saldo restante pendente
                    $dataNovaParcela = (array) $l;
                    unset($dataNovaParcela['idLancamentos']);
                    $dataNovaParcela['valor'] = $saldoDevedor;
                    $dataNovaParcela['desconto'] = 0;
                    $dataNovaParcela['tipo_desconto'] = 'real';
                    $dataNovaParcela['valor_desconto'] = $saldoDevedor;
                    $dataNovaParcela['baixado'] = 0;
                    $dataNovaParcela['data_pagamento'] = null;
                    $dataNovaParcela['usuarios_id'] = $this->session->userdata('id_admin');
                    if ($hasMaqColetivo) {
                        $dataNovaParcela['parcelas_cartao'] = null;
                        $dataNovaParcela['taxa_maquininha_pct'] = 0.00;
                        $dataNovaParcela['taxa_maquininha_valor'] = 0.00;
                    }

                    $descricaoBase = $l->descricao;
                    if (str_ends_with($descricaoBase, ' (Saldo Restante)')) {
                        $descricaoBase = substr($descricaoBase, 0, -strlen(' (Saldo Restante)'));
                    }
                    $dataNovaParcela['descricao'] = $descricaoBase . ' (Saldo Restante)';

                    $this->financeiro_model->add('lancamentos', $dataNovaParcela);
                    $restantePagar = 0;
                } else {
                    // Não há mais saldo para pagar os demais lançamentos da lista
                    break;
                }
            }

            $saldoRestanteTotal = $totalOriginal - $valorInformado;
            $msgSucesso = "Baixa parcial realizada! {$baixadosCount} lançamento(s) baixado(s) com R$ " . number_format($valorInformado, 2, ',', '.') . ". Saldo restante de R$ " . number_format($saldoRestanteTotal, 2, ',', '.') . " mantido como pendente.";
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            $this->session->set_flashdata('error', 'Ocorreu um erro ao processar a baixa coletiva.');
        } else {
            $this->load->model('vendedores_model');
            $lancSincronizados = [];
            foreach ($lancamentos as $lSync) {
                $vKey = ! empty($lSync->vendas_id) ? ('v_' . (int) $lSync->vendas_id) : '';
                $oKey = (! empty($lSync->os_id)) ? ('o_' . (int) $lSync->os_id) : '';
                $dKey = ($vKey !== '' || $oKey !== '') ? ($vKey . $oKey) : ('id_' . (int) $lSync->idLancamentos);
                if (isset($lancSincronizados[$dKey])) {
                    continue;
                }
                $lancSincronizados[$dKey] = true;
                $this->vendedores_model->sincronizarCarteiraPorLancamento($lSync, false);
            }
            log_info('Realizou baixa coletiva nos lançamentos: ' . implode(',', $ids));
            $this->session->set_flashdata('success', $msgSucesso);
        }

        redirect($this->input->post('urlAtual') ?: base_url() . 'index.php/financeiro/lancamentos');
    }
    
    public function autoCompleteClienteFornecedor()
    {
        if (isset($_GET['term'])) {
            $q = strtolower($_GET['term']);
            $this->financeiro_model->autoCompleteClienteFornecedor($q);
        }
    }

    public function autoCompleteClienteAddReceita()
    {
        if (isset($_GET['term'])) {
            $q = strtolower($_GET['term']);
            $this->financeiro_model->autoCompleteClienteReceita($q);
        }
    }

    protected function getThisYear()
    {
        $dias = date('z');
        $primeiro = date('Y-m-d', strtotime('-' . ($dias) . ' day'));
        $ultimo = date('Y-m-d', strtotime('+' . (364 - $dias) . ' day'));

        return [$primeiro, $ultimo];
    }

    protected function getThisWeek()
    {
        return [date('Y/m/d', strtotime('last sunday', strtotime('now'))), date('Y/m/d', strtotime('next saturday', strtotime('now')))];
    }

    protected function getLastSevenDays()
    {
        return [date('Y-m-d', strtotime('-7 day', strtotime('now'))), date('Y-m-d', strtotime('now'))];
    }

    protected function getThisMonth()
    {
        $mes = date('m');
        $ano = date('Y');
        $qtdDiasMes = date('t');
        $inicia = $ano . '-' . $mes . '-01';

        $ate = $ano . '-' . $mes . '-' . $qtdDiasMes;

        return [$inicia, $ate];
    }
}
