<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * @property CI_Input $input
 * @property CI_URI $uri
 * @property CI_DB_query_builder $db
 * @property CI_Output $output
 */
class Os extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('form');
        $this->load->model('os_model');
        $this->load->model('agenda_model');
        $this->data['menuOs'] = 'OS';
    }

    public function index()
    {
        $this->gerenciar();
    }

    public function gerenciar()
    {
        $this->load->library('pagination');
        $this->load->model('mapos_model');

        $where_array = [];

        $hasFilterGet = ($this->input->get('pesquisa') !== null
            || $this->input->get('status') !== null
            || $this->input->get('data') !== null
            || $this->input->get('data2') !== null);

        if ($hasFilterGet) {
            $savedFilters = [
                'pesquisa' => $this->input->get('pesquisa'),
                'status' => $this->input->get('status'),
                'data' => $this->input->get('data'),
                'data2' => $this->input->get('data2'),
            ];
            $this->session->set_userdata('filtro_os', $savedFilters);
        } else {
            $savedFilters = $this->session->userdata('filtro_os') ?: [];
        }

        $statusAtivos = $this->data['configuration']['os_status_list_array'] ?? MY_Controller::getTodosStatusSistema();
        $statusVeioGet = $this->input->get('status') !== null;
        $pesquisa = $this->input->get('pesquisa') !== null ? $this->input->get('pesquisa') : ($savedFilters['pesquisa'] ?? null);
        $status = $statusVeioGet ? $this->input->get('status') : ($savedFilters['status'] ?? null);
        $inputDe = $this->input->get('data') !== null ? $this->input->get('data') : ($savedFilters['data'] ?? null);
        $inputAte = $this->input->get('data2') !== null ? $this->input->get('data2') : ($savedFilters['data2'] ?? null);

        if (! $statusVeioGet && $status !== null && trim((string) $status) !== '' && ! in_array((string) $status, $statusAtivos, true)) {
            $status = '';
            $savedFilters['status'] = '';
            $this->session->set_userdata('filtro_os', $savedFilters);
        }

        if ($pesquisa !== null) {
            $_GET['pesquisa'] = $pesquisa;
        }
        if ($status !== null) {
            $_GET['status'] = $status;
        }
        if ($inputDe !== null) {
            $_GET['data'] = $inputDe;
        }
        if ($inputAte !== null) {
            $_GET['data2'] = $inputAte;
        }

        $focusId = (int) ($this->input->get('focus_id') ?: $this->session->flashdata('focus_os_id'));
        $pesquisaTrim = trim((string) ($pesquisa ?? ''));
        $statusTrim = trim((string) ($status ?? ''));

        if ($pesquisaTrim !== '') {
            $where_array['pesquisa'] = $pesquisaTrim;
        }
        if ($statusTrim !== '') {
            $where_array['status'] = [$statusTrim];
        } elseif ($pesquisaTrim === '') {
            $where_array['status'] = $statusAtivos;
            if ($focusId > 0) {
                $where_array['status_focus_id'] = $focusId;
            }
        }
        if ($inputDe) {
            $de = explode('/', $inputDe);
            $de = $de[2] . '-' . $de[1] . '-' . $de[0];

            $where_array['de'] = $de;
        }
        if ($inputAte) {
            $ate = explode('/', $inputAte);
            $ate = $ate[2] . '-' . $ate[1] . '-' . $ate[0];

            $where_array['ate'] = $ate;
        }

        $rawSegmentOffset = $this->uri->segment(3);
        $perPage = max(1, (int) ($this->data['configuration']['per_page'] ?? 50));
        $startOffset = (int) $rawSegmentOffset;

        $this->data['configuration']['base_url'] = site_url('os/gerenciar/');
        $this->data['configuration']['total_rows'] = $this->os_model->countFiltered($where_array);
        if ($pesquisaTrim !== '' || $statusTrim !== '' || $inputDe || $inputAte) {
            $this->data['configuration']['suffix'] = "?pesquisa={$pesquisa}&status={$status}&data={$inputDe}&data2={$inputAte}";
            $this->data['configuration']['first_url'] = base_url("index.php/os/gerenciar")."?pesquisa={$pesquisa}&status={$status}&data={$inputDe}&data2={$inputAte}";
        }

        if ($focusId > 0 && ($rawSegmentOffset === null || $rawSegmentOffset === '')) {
            $focusPos = $this->os_model->getFocusPosition($focusId, $where_array);
            if ($focusPos !== null) {
                $rank = (int) $focusPos['rank'];
                $totalMatching = (int) $focusPos['total'];
                $contextBefore = min(15, (int) floor($perPage / 3));
                $startOffset = max(0, $rank - $contextBefore);
                $startOffset = min($startOffset, max(0, $totalMatching - $perPage));
                $this->data['configuration']['cur_page'] = (int) (floor($rank / $perPage) * $perPage);
            }
        }

        $this->pagination->initialize($this->data['configuration']);

        $this->os_model->ensureDescontoItensColumns();
        $this->load->model('vendedores_model');
        $this->vendedores_model->ensureSchema();

        $this->data['results'] = $this->os_model->getOs(
            'os',
            'os.*,
            COALESCE((SELECT SUM(produtos_os.subTotal) FROM produtos_os WHERE produtos_os.os_id = os.idOs), 0) totalProdutos,
            COALESCE((SELECT SUM(CASE WHEN servicos_os.desconto > 0 THEN servicos_os.subTotal ELSE COALESCE(NULLIF(servicos_os.subTotal, 0), servicos_os.preco * COALESCE(NULLIF(servicos_os.quantidade, 0), 1)) END) FROM servicos_os WHERE servicos_os.os_id = os.idOs), 0) totalServicos',
            $where_array,
            $perPage,
            $startOffset
        );

        $this->data['focus_id'] = $focusId;

        $this->data['texto_de_notificacao'] = $this->data['configuration']['notifica_whats'];
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        $this->data['view'] = 'os/os';

        return $this->layout();
    }

    public function adicionar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar O.S.');
            redirect(base_url());
        }

        $this->load->library('form_validation');
        $this->data['custom_error'] = '';

        if ($this->form_validation->run('os') == false) {
            $this->data['custom_error'] = (validation_errors() ? true : false);
        } else {
            $dataInicial = $this->input->post('dataInicial');
            $dataFinal = $this->input->post('dataFinal');
            $termoGarantiaId = $this->input->post('termoGarantia');

            try {
                $dataInicial = explode('/', $dataInicial);
                $dataInicial = $dataInicial[2] . '-' . $dataInicial[1] . '-' . $dataInicial[0];

                if ($dataFinal) {
                    $dataFinal = explode('/', $dataFinal);
                    $dataFinal = $dataFinal[2] . '-' . $dataFinal[1] . '-' . $dataFinal[0];
                } else {
                    $dataFinal = date('Y/m/d');
                }

                $termoGarantiaId = (! $termoGarantiaId == null || ! $termoGarantiaId == '')
                    ? $this->input->post('garantias_id')
                    : null;
            } catch (Exception $e) {
                $dataInicial = date('Y/m/d');
                $dataFinal = date('Y/m/d');
            }

            $clientes_id = $this->input->post('clientes_id');
            $nomeClienteInput = trim($this->input->post('cliente') ?? '');
            if (empty($clientes_id)) {
                $nomeBusca = $nomeClienteInput !== '' ? $nomeClienteInput : 'Consumidor Final';
                $cliente = $this->db->where('nomeCliente', $nomeBusca)->limit(1)->get('clientes')->row();
                if ($cliente) {
                    $clientes_id = $cliente->idClientes;
                } else {
                    $dataC = [
                        'nomeCliente' => $nomeBusca,
                        'contato' => $nomeBusca,
                        'pessoa_fisica' => 1,
                        'documento' => '',
                        'telefone' => '',
                        'celular' => '',
                        'email' => '',
                        'senha' => password_hash(uniqid(), PASSWORD_DEFAULT),
                        'rua' => '',
                        'numero' => '',
                        'bairro' => '',
                        'cidade' => '',
                        'estado' => '',
                        'cep' => '',
                        'complemento' => '',
                        'fornecedor' => 0,
                        'dataCadastro' => date('Y-m-d'),
                    ];
                    $this->db->insert('clientes', $dataC);
                    /** @var mixed $db */
                    $db = $this->db;
                    $clientes_id = $db->insert_id();
                }
            }

            $agendamento = $this->processarAgendamentoPost();
            $this->os_model->ensureModeloAparelhoColumn();
            $this->load->model('vendedores_model');
            $this->vendedores_model->ensureSchema();
            $modeloAparelho = mb_substr(trim((string) $this->input->post('modelo_aparelho')), 0, 255);
            $vendedorOsPost = (int) $this->input->post('vendedores_id');
            $permitirAjusteOsAdd = ! isset($this->data['configuration']['comissao_ajuste_movimento']) || ! empty($this->data['configuration']['comissao_ajuste_movimento']);
            $abaterLucroOsAdd = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
            $overrideOsAdd = $permitirAjusteOsAdd ? Vendedores_model::extrairOverridePost($this->input->post()) : ['comissao_tipo' => null, 'comissao_base' => null, 'comissao_valor' => null, 'obs_manual' => ''];

            $data = [
                'dataInicial' => $dataInicial,
                'clientes_id' => $clientes_id, //set_value('idCliente'),
                'usuarios_id' => $this->input->post('usuarios_id'), //set_value('idUsuario'),
                'vendedores_id' => $vendedorOsPost > 0 ? $vendedorOsPost : null,
                'comissao_tipo' => $overrideOsAdd['comissao_tipo'],
                'comissao_base' => $overrideOsAdd['comissao_base'],
                'comissao_valor' => $overrideOsAdd['comissao_valor'],
                'dataFinal' => $dataFinal,
                'agendamento_inicio' => $agendamento['agendamento_inicio'],
                'agendamento_fim' => $agendamento['agendamento_fim'],
                'agendamento_obs' => $agendamento['agendamento_obs'],
                'garantia' => set_value('garantia'),
                'garantias_id' => $termoGarantiaId,
                'modelo_aparelho' => $modeloAparelho,
                'descricaoProduto' => $this->input->post('descricaoProduto'),
                'defeito' => $this->input->post('defeito'),
                'status' => set_value('status'),
                'observacoes' => $this->input->post('observacoes'),
                'laudoTecnico' => $this->input->post('laudoTecnico'),
                'faturado' => 0,
            ];

            if (is_numeric($id = $this->os_model->add('os', $data, true))) {
                $this->vendedores_model->sincronizarObservacaoComissao('os', (int) $id, $overrideOsAdd['obs_manual'], $abaterLucroOsAdd);
                $this->os_model->registrarHistoricoStatus($id, null, $data['status']);
                $this->load->model('mapos_model');
                $this->load->model('usuarios_model');

                $idOs = $id;
                $os = $this->os_model->getById($idOs);
                $emitente = $this->mapos_model->getEmitente();

                $tecnico = $this->usuarios_model->getById($os->usuarios_id);

                // Verificar configuração de notificação
                if ($this->data['configuration']['os_notification'] != 'nenhum' && $this->data['configuration']['email_automatico'] == 1) {
                    $remetentes = [];
                    switch ($this->data['configuration']['os_notification']) {
                        case 'todos':
                            array_push($remetentes, $os->email);
                            array_push($remetentes, $tecnico->email);
                            array_push($remetentes, $emitente->email);
                            break;
                        case 'cliente':
                            array_push($remetentes, $os->email);
                            break;
                        case 'tecnico':
                            array_push($remetentes, $tecnico->email);
                            break;
                        case 'emitente':
                            array_push($remetentes, $emitente->email);
                            break;
                        default:
                            array_push($remetentes, $os->email);
                            break;
                    }
                    $this->enviarOsPorEmail($idOs, $remetentes, 'Ordem de Serviço - Criada');
                }

                $this->session->set_flashdata('success', 'OS adicionada com sucesso, você pode adicionar produtos ou serviços a essa OS nas abas de Produtos e Serviços!');
                log_info('Adicionou uma OS. ID: ' . $id);
                redirect(site_url('os/editar/') . $id);
            } else {
                $this->data['custom_error'] = '<div class="alert">Ocorreu um erro.</div>';
            }
        }

        $this->data['agendar_prefill'] = [
            'ativo' => $this->input->get('agendar_data') ? true : false,
            'data' => $this->agenda_model->normalizarDataSql($this->input->get('agendar_data') ?: '') ?: date('Y-m-d'),
            'hora_inicio' => substr($this->agenda_model->normalizarHoraSql($this->input->get('agendar_hora_inicio') ?: '09:00'), 0, 5),
            'hora_fim' => substr($this->agenda_model->normalizarHoraSql($this->input->get('agendar_hora_fim') ?: '10:00'), 0, 5),
        ];

        $this->load->model('vendedores_model');
        $this->vendedores_model->ensureSchema();
        $vendedorVinculadoOs = $this->vendedores_model->getByUsuarioId((int) $this->session->userdata('id_admin'));
        $this->data['vendedores_ativos'] = $this->vendedores_model->getAtivos();
        $this->data['vendedor_padrao_id'] = $vendedorVinculadoOs ? (int) $vendedorVinculadoOs->id : 0;
        $this->data['permitir_ajuste_comissao'] = ! isset($this->data['configuration']['comissao_ajuste_movimento']) || ! empty($this->data['configuration']['comissao_ajuste_movimento']);
        $this->data['abater_lucro_comissao'] = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
        $this->data['view'] = 'os/adicionarOs';

        return $this->layout();
    }

    public function editar()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para editar O.S.');
            redirect(base_url());
        }

        $this->load->library('form_validation');
        $this->data['custom_error'] = '';
        $this->data['texto_de_notificacao'] = $this->data['configuration']['notifica_whats'];

        $this->data['editavel'] = $this->os_model->isEditable($this->input->post('idOs'));
        if (! $this->data['editavel']) {
            $this->session->set_flashdata('error', 'Esta OS já e seu status não pode ser alterado e nem suas informações atualizadas. Por favor abrir uma nova OS.');

            redirect(site_url('os'));
        }

        if ($this->form_validation->run('os') == false) {
            $this->data['custom_error'] = (validation_errors() ? '<div class="form_error">' . validation_errors() . '</div>' : false);
        } else {
            $dataInicial = $this->input->post('dataInicial');
            $dataFinal = $this->input->post('dataFinal');
            $termoGarantiaId = $this->input->post('garantias_id') ?: null;

            try {
                $dataInicial = explode('/', $dataInicial);
                $dataInicial = $dataInicial[2] . '-' . $dataInicial[1] . '-' . $dataInicial[0];

                $dataFinal = explode('/', $dataFinal);
                $dataFinal = $dataFinal[2] . '-' . $dataFinal[1] . '-' . $dataFinal[0];
            } catch (Exception $e) {
                $dataInicial = date('Y/m/d');
            }

            $clientes_id = $this->input->post('clientes_id');
            $nomeClienteInput = trim($this->input->post('cliente') ?? '');
            if (empty($clientes_id)) {
                $nomeBusca = $nomeClienteInput !== '' ? $nomeClienteInput : 'Consumidor Final';
                $cliente = $this->db->where('nomeCliente', $nomeBusca)->limit(1)->get('clientes')->row();
                if ($cliente) {
                    $clientes_id = $cliente->idClientes;
                } else {
                    $dataC = [
                        'nomeCliente' => $nomeBusca,
                        'contato' => $nomeBusca,
                        'pessoa_fisica' => 1,
                        'documento' => '',
                        'telefone' => '',
                        'celular' => '',
                        'email' => '',
                        'senha' => password_hash(uniqid(), PASSWORD_DEFAULT),
                        'rua' => '',
                        'numero' => '',
                        'bairro' => '',
                        'cidade' => '',
                        'estado' => '',
                        'cep' => '',
                        'complemento' => '',
                        'fornecedor' => 0,
                        'dataCadastro' => date('Y-m-d'),
                    ];
                    $this->db->insert('clientes', $dataC);
                    /** @var mixed $db */
                    $db = $this->db;
                    $clientes_id = $db->insert_id();
                }
            }

            $agendamento = $this->processarAgendamentoPost();
            $this->os_model->ensureModeloAparelhoColumn();
            $modeloAparelhoEdit = mb_substr(trim((string) $this->input->post('modelo_aparelho')), 0, 255);

            $data = [
                'dataInicial' => $dataInicial,
                'dataFinal' => $dataFinal,
                'agendamento_inicio' => $agendamento['agendamento_inicio'],
                'agendamento_fim' => $agendamento['agendamento_fim'],
                'agendamento_obs' => $agendamento['agendamento_obs'],
                'garantia' => $this->input->post('garantia'),
                'garantias_id' => $termoGarantiaId,
                'modelo_aparelho' => $modeloAparelhoEdit,
                'descricaoProduto' => $this->input->post('descricaoProduto'),
                'defeito' => $this->input->post('defeito'),
                'status' => $this->input->post('status'),
                'observacoes' => $this->input->post('observacoes'),
                'laudoTecnico' => $this->input->post('laudoTecnico'),
                'usuarios_id' => $this->input->post('usuarios_id'),
                'vendedores_id' => ((int) $this->input->post('vendedores_id') > 0) ? (int) $this->input->post('vendedores_id') : null,
                'clientes_id' => $clientes_id,
            ];
            $this->load->model('vendedores_model');
            $this->vendedores_model->ensureSchema();
            $permitirAjusteOsEdit = ! isset($this->data['configuration']['comissao_ajuste_movimento']) || ! empty($this->data['configuration']['comissao_ajuste_movimento']);
            $abaterLucroOsEdit = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
            $overrideOsEdit = $permitirAjusteOsEdit ? Vendedores_model::extrairOverridePost($this->input->post()) : null;
            if ($overrideOsEdit !== null && $this->input->post('comissao_personalizada') !== null) {
                $data['comissao_tipo'] = $overrideOsEdit['comissao_tipo'];
                $data['comissao_base'] = $overrideOsEdit['comissao_base'];
                $data['comissao_valor'] = $overrideOsEdit['comissao_valor'];
            }
            $os = $this->os_model->getById($this->input->post('idOs'));

            if ($os && strtolower($os->status) == 'cancelado' && strtolower($data['status']) == 'cancelado') {
                $changedMainFields = (
                    (string) $os->clientes_id !== (string) $data['clientes_id'] ||
                    (string) $os->usuarios_id !== (string) $data['usuarios_id'] ||
                    date('Y-m-d', strtotime($os->dataInicial)) !== date('Y-m-d', strtotime($data['dataInicial'])) ||
                    (string) ($os->dataFinal ? date('Y-m-d', strtotime($os->dataFinal)) : '') !== (string) ($data['dataFinal'] ? date('Y-m-d', strtotime($data['dataFinal'])) : '') ||
                    (string) $os->garantia !== (string) $data['garantia'] ||
                    (string) $os->garantias_id !== (string) $data['garantias_id'] ||
                    (string) ($os->modelo_aparelho ?? '') !== (string) $data['modelo_aparelho'] ||
                    (string) $os->descricaoProduto !== (string) $data['descricaoProduto'] ||
                    (string) $os->defeito !== (string) $data['defeito'] ||
                    (string) $os->observacoes !== (string) $data['observacoes'] ||
                    (string) $os->laudoTecnico !== (string) $data['laudoTecnico']
                );
                if ($changedMainFields) {
                    $data['status'] = 'Aberto';
                }
            }

            $cancelarLancamentos = false;
            $cancelamentoDestino = trim((string) $this->input->post('cancelamento_destino'));
            $cancelamentoAbater = (string) $this->input->post('cancelamento_abater_debitos') === '1';
            $msgSucesso = 'O.S. salva com sucesso!';
            //Verifica para poder fazer a devolução do produto para o estoque caso OS seja cancelada.

            if (strtolower($data['status']) == 'faturado' && (int) $os->faturado !== 1) {
                $data['status'] = $os->status;
                $abrirModalFaturar = true;
            }

            $editId = (int) $this->input->post('idOs');
            $this->db->trans_start();

            if (strtolower($data['status']) == 'cancelado' && strtolower($os->status) != 'cancelado') {
                if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cancelarOs')) {
                    $this->db->trans_rollback();
                    $this->session->set_flashdata('error', 'Você não tem permissão para cancelar O.S.');
                    redirect(site_url('os/editar/' . $editId));
                    return;
                }
                $this->devolucaoEstoque($editId);

                $data['faturado'] = 0;
                $data['lancamento'] = null;
                if ($this->db->field_exists('data_faturamento', 'os')) {
                    $data['data_faturamento'] = null;
                }
                $cancelarLancamentos = true;
            }

            if (strtolower($os->status) == 'cancelado' && strtolower($data['status']) != 'cancelado') {
                $this->debitarEstoque($editId);
            }

            $editOk = $this->os_model->edit('os', $data, 'idOs', $editId);

            if ($editOk) {
                $this->os_model->registrarHistoricoStatus($editId, $os ? $os->status : null, $data['status']);
                if ($modeloAparelhoEdit !== '' && $this->db->table_exists('checklists')) {
                    $this->db->where('os_id', $editId)->update('checklists', ['device_model' => $modeloAparelhoEdit]);
                }
                if ($cancelarLancamentos) {
                    $this->load->model('cliente_saldo_model');
                    $destinoFinal = in_array($cancelamentoDestino, ['devolucao', 'credito'], true) ? $cancelamentoDestino : 'devolucao';
                    $procCancel = $this->cliente_saldo_model->processarCancelamentoPago(
                        'os',
                        $editId,
                        $os,
                        $destinoFinal,
                        $cancelamentoAbater,
                        (int) $this->session->userdata('id_admin')
                    );
                    if (($procCancel['destino'] ?? '') !== 'sem_pagamento' || ($procCancel['sobra_despesa_paga'] ?? 0) > 0.004) {
                        $msgSucesso = Cliente_saldo_model::formatarMensagemCancelamento('O.S. Nº ' . $editId, $procCancel);
                    }
                }
            }

            $this->db->trans_complete();

            if ($editOk && $this->db->trans_status() !== false) {
                $obsManOsEdit = ($overrideOsEdit !== null) ? $overrideOsEdit['obs_manual'] : null;
                $this->vendedores_model->sincronizarObservacaoComissao('os', (int) $editId, $obsManOsEdit, $abaterLucroOsEdit);
                $this->vendedores_model->sincronizarCarteiraDocumento('os', (int) $editId, true);
                $this->load->model('mapos_model');
                $this->load->model('usuarios_model');

                $idOs = $editId;

                $os = $this->os_model->getById($idOs);
                $emitente = $this->mapos_model->getEmitente();
                $tecnico = $this->usuarios_model->getById($os->usuarios_id);

                // Verificar configuração de notificação
                if ($this->data['configuration']['os_notification'] != 'nenhum' && $this->data['configuration']['email_automatico'] == 1) {
                    $remetentes = [];
                    switch ($this->data['configuration']['os_notification']) {
                        case 'todos':
                            array_push($remetentes, $os->email);
                            array_push($remetentes, $tecnico->email);
                            array_push($remetentes, $emitente->email);
                            break;
                        case 'cliente':
                            array_push($remetentes, $os->email);
                            break;
                        case 'tecnico':
                            array_push($remetentes, $tecnico->email);
                            break;
                        case 'emitente':
                            array_push($remetentes, $emitente->email);
                            break;
                        default:
                            array_push($remetentes, $os->email);
                            break;
                    }
                    $this->enviarOsPorEmail($idOs, $remetentes, 'Ordem de Serviço - Editada');
                }

                $this->session->set_flashdata('focus_os_id', $editId);
                $this->session->set_flashdata('success', $msgSucesso);
                log_info('Alterou uma OS. ID: ' . $editId);
                if (! empty($abrirModalFaturar)) {
                    $this->session->set_flashdata('success', 'O.S. salva! Confirme os dados de pagamento para concluir o faturamento.');
                    redirect(site_url('os/editar/' . $editId . '?faturar=1'));
                }
                redirect(site_url('os/editar/' . $editId));
            } else {
                $this->data['custom_error'] = '<div class="form_error"><p>Ocorreu um erro</p></div>';
            }
        }

        $this->load->model('vendedores_model');
        $this->vendedores_model->ensureSchema();
        $abaterLucroOsView = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
        $this->data['vendedores_ativos'] = $this->vendedores_model->getAtivos();
        $this->data['permitir_ajuste_comissao'] = ! isset($this->data['configuration']['comissao_ajuste_movimento']) || ! empty($this->data['configuration']['comissao_ajuste_movimento']);
        $this->data['abater_lucro_comissao'] = $abaterLucroOsView;
        $this->data['resumo_comissao'] = $this->vendedores_model->calcularResumoMovimento('os', (int) $this->uri->segment(3), $abaterLucroOsView);
        $this->data['result'] = $this->os_model->getById($this->uri->segment(3));

        $this->data['produtos'] = $this->os_model->getProdutos($this->uri->segment(3));
        $this->data['servicos'] = $this->os_model->getServicos($this->uri->segment(3));
        $this->data['itens_cancelados'] = $this->os_model->getItensCancelados($this->uri->segment(3));
        $this->data['anexos'] = $this->os_model->getAnexos($this->uri->segment(3));
        $this->data['anotacoes'] = $this->os_model->getAnotacoes($this->uri->segment(3));

        $this->load->model('checklists_model');
        $this->data['checklists_os'] = $this->checklists_model->getByOsId($this->uri->segment(3));
        $this->data['historico_status'] = $this->os_model->getHistoricoStatus($this->uri->segment(3));

        if ($return = $this->os_model->valorTotalOS($this->uri->segment(3))) {
            $this->data['totalServico'] = $return['totalServico'];
            $this->data['totalProdutos'] = $return['totalProdutos'];
        }

        $this->load->model('mapos_model');
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        $this->data['agendamento_google_url'] = $this->buildGoogleUrlForOs($this->data['result']);

        $this->data['view'] = 'os/editarOs';

        return $this->layout();
    }

    public function dadosCancelamento($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'cancelarOs')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para cancelar O.S.']));
        }

        $idOs = (int) $id;
        $os = $this->os_model->getById($idOs);
        if (! $os) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'O.S. não encontrada.']));
        }

        $this->load->model('cliente_saldo_model');
        $resumo = $this->cliente_saldo_model->getResumoCancelamento('os', $idOs, $os);

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode(['result' => true] + $resumo));
    }

    public function atualizar_status()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            echo json_encode(['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);
            return;
        }

        $idOs = (int) $this->input->post('id');
        $status = $this->input->post('status');

        $os = $this->os_model->getById($idOs);
        if (!$os) {
            echo json_encode(['result' => false, 'message' => 'O.S. não encontrada']);
            return;
        }

        $data = ['status' => $status];
        $cancelarLancamentos = false;

        if (strtolower($status) == 'faturado' && (int) $os->faturado !== 1) {
            echo json_encode([
                'result' => false,
                'redirect' => site_url('os/editar/' . $idOs . '?faturar=1'),
                'message' => 'Redirecionando para o faturamento da O.S...',
            ]);
            return;
        }

        $destino = trim((string) $this->input->post('cancelamento_destino'));
        $abaterDebitos = (string) $this->input->post('cancelamento_abater_debitos') === '1';
        $msgSucesso = 'Status da O.S. atualizado com sucesso!';

        if (strtolower($status) == 'cancelado' && strtolower($os->status) != 'cancelado') {
            if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cancelarOs')) {
                echo json_encode(['result' => false, 'message' => 'Você não tem permissão para cancelar O.S.']);
                return;
            }
            $this->load->model('cliente_saldo_model');
            $resumoCancel = $this->cliente_saldo_model->getResumoCancelamento('os', $idOs, $os);
            if ($resumoCancel['precisa_decisao'] && ! in_array($destino, ['devolucao', 'credito'], true)) {
                echo json_encode([
                    'result' => false,
                    'precisa_decisao' => true,
                    'dados' => $resumoCancel,
                ]);
                return;
            }
            $cancelarLancamentos = true;
        }

        $this->db->trans_start();

        if ($cancelarLancamentos) {
            $this->devolucaoEstoque($idOs);
            $data['faturado'] = 0;
            $data['lancamento'] = null;
            if ($this->db->field_exists('data_faturamento', 'os')) {
                $data['data_faturamento'] = null;
            }
        } elseif (strtolower($os->status) == 'cancelado' && strtolower($status) != 'cancelado') {
            $this->debitarEstoque($idOs);
        }

        $okEdit = $this->os_model->edit('os', $data, 'idOs', $idOs);
        if ($okEdit) {
            $this->os_model->registrarHistoricoStatus($idOs, $os->status, $status);
            if ($cancelarLancamentos) {
                $this->load->model('cliente_saldo_model');
                $procCancel = $this->cliente_saldo_model->processarCancelamentoPago(
                    'os',
                    $idOs,
                    $os,
                    $destino ?: 'devolucao',
                    $abaterDebitos,
                    (int) $this->session->userdata('id_admin')
                );
                if (($procCancel['destino'] ?? '') !== 'sem_pagamento' || ($procCancel['sobra_despesa_paga'] ?? 0) > 0.004) {
                    $msgSucesso = Cliente_saldo_model::formatarMensagemCancelamento('O.S. Nº ' . $idOs, $procCancel);
                }
            }
        }

        $this->db->trans_complete();

        if ($okEdit && $this->db->trans_status() !== false) {
            $this->load->model('vendedores_model');
            $this->vendedores_model->sincronizarCarteiraDocumento('os', (int) $idOs, true);
            $this->session->set_flashdata('focus_os_id', (int) $idOs);
            $this->session->set_flashdata('success', $msgSucesso);
            log_info('Alterou o status da O.S. de forma rápida. ID: ' . $idOs . ' para o status: ' . $status);
            echo json_encode(['result' => true, 'message' => $msgSucesso]);
        } else {
            echo json_encode(['result' => false, 'message' => 'Erro ao atualizar status da O.S.']);
        }
    }

    public function visualizar()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }

        $this->data['custom_error'] = '';
        $this->data['texto_de_notificacao'] = $this->data['configuration']['notifica_whats'];

        $this->load->model('mapos_model');
        $this->load->model('vendedores_model');
        $this->vendedores_model->ensureSchema();
        $abaterLucroOsVis = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
        $this->data['abater_lucro_comissao'] = $abaterLucroOsVis;
        $this->data['resumo_comissao'] = $this->vendedores_model->calcularResumoMovimento('os', (int) $this->uri->segment(3), $abaterLucroOsVis);
        $this->data['result'] = $this->os_model->getById($this->uri->segment(3));
        $this->data['produtos'] = $this->os_model->getProdutos($this->uri->segment(3));
        $this->data['servicos'] = $this->os_model->getServicos($this->uri->segment(3));
        $this->data['itens_cancelados'] = $this->os_model->getItensCancelados($this->uri->segment(3));
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        $this->data['anexos'] = $this->os_model->getAnexos($this->uri->segment(3));
        $this->data['anotacoes'] = $this->os_model->getAnotacoes($this->uri->segment(3));
        $this->data['editavel'] = $this->os_model->isEditable($this->uri->segment(3));

        $this->load->model('checklists_model');
        $this->data['checklists_os'] = $this->checklists_model->getByOsId($this->uri->segment(3));
        $this->data['historico_status'] = $this->os_model->getHistoricoStatus($this->uri->segment(3));
        $this->data['qrCode'] = $this->os_model->getQrCode(
            $this->uri->segment(3),
            $this->data['configuration']['pix_key'],
            $this->data['emitente']
        );
        $this->data['pixCopiaECola'] = $this->os_model->getPixCode(
            $this->uri->segment(3),
            $this->data['configuration']['pix_key'],
            $this->data['emitente']
        );
        $this->data['modalGerarPagamento'] = $this->load->view(
            'cobrancas/modalGerarPagamento',
            [
                'id' => $this->uri->segment(3),
                'tipo' => 'os',
            ],
            true
        );
        $this->data['view'] = 'os/visualizarOs';
        $this->data['chaveFormatada'] = $this->formatarChave($this->data['configuration']['pix_key']);
        $this->data['agendamento_google_url'] = $this->buildGoogleUrlForOs($this->data['result']);

        if ($return = $this->os_model->valorTotalOS($this->uri->segment(3))) {
            $this->data['totalServico'] = $return['totalServico'];
            $this->data['totalProdutos'] = $return['totalProdutos'];
        }

        return $this->layout();
    }

    public function validarCPF($cpf)
    {
        $cpf = preg_replace('/[^0-9]/', '', $cpf);
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1+$/', $cpf)) {
            return false;
        }
        $soma1 = 0;
        for ($i = 0; $i < 9; $i++) {
            $soma1 += $cpf[$i] * (10 - $i);
        }
        $resto1 = $soma1 % 11;
        $dv1 = ($resto1 < 2) ? 0 : 11 - $resto1;
        if ($dv1 != $cpf[9]) {
            return false;
        }
        $soma2 = 0;
        for ($i = 0; $i < 10; $i++) {
            $soma2 += $cpf[$i] * (11 - $i);
        }
        $resto2 = $soma2 % 11;
        $dv2 = ($resto2 < 2) ? 0 : 11 - $resto2;

        return $dv2 == $cpf[10];
    }

    public function validarCNPJ($cnpj)
    {
        $cnpj = preg_replace('/[^0-9]/', '', $cnpj);
        if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1+$/', $cnpj)) {
            return false;
        }
        $soma1 = 0;
        for ($i = 0, $pos = 5; $i < 12; $i++, $pos--) {
            $pos = ($pos < 2) ? 9 : $pos;
            $soma1 += $cnpj[$i] * $pos;
        }
        $dv1 = ($soma1 % 11 < 2) ? 0 : 11 - ($soma1 % 11);
        if ($dv1 != $cnpj[12]) {
            return false;
        }
        $soma2 = 0;
        for ($i = 0, $pos = 6; $i < 13; $i++, $pos--) {
            $pos = ($pos < 2) ? 9 : $pos;
            $soma2 += $cnpj[$i] * $pos;
        }
        $dv2 = ($soma2 % 11 < 2) ? 0 : 11 - ($soma2 % 11);

        return $dv2 == $cnpj[13];
    }

    public function formatarChave($chave)
    {
        if ($this->validarCPF($chave)) {
            return substr($chave, 0, 3) . '.' . substr($chave, 3, 3) . '.' . substr($chave, 6, 3) . '-' . substr($chave, 9);
        } elseif ($this->validarCNPJ($chave)) {
            return substr($chave, 0, 2) . '.' . substr($chave, 2, 3) . '.' . substr($chave, 5, 3) . '/' . substr($chave, 8, 4) . '-' . substr($chave, 12);
        } elseif (strlen($chave) === 11) {
            return '(' . substr($chave, 0, 2) . ') ' . substr($chave, 2, 5) . '-' . substr($chave, 7);
        }

        return $chave;
    }

    public function imprimir()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }

        $this->data['custom_error'] = '';
        $this->load->model('mapos_model');
        $this->data['result'] = $this->os_model->getById($this->uri->segment(3));
        $this->data['produtos'] = $this->os_model->getProdutos($this->uri->segment(3));
        $this->data['servicos'] = $this->os_model->getServicos($this->uri->segment(3));
        $this->data['itens_cancelados'] = $this->os_model->getItensCancelados($this->uri->segment(3));
        $this->data['anexos'] = $this->os_model->getAnexos($this->uri->segment(3));
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        if ($this->data['configuration']['pix_key']) {
            $this->data['qrCode'] = $this->os_model->getQrCode(
                $this->uri->segment(3),
                $this->data['configuration']['pix_key'],
                $this->data['emitente']
            );
            $this->data['chaveFormatada'] = $this->formatarChave($this->data['configuration']['pix_key']);
        }
        
        $this->data['imprimirAnexo'] = isset($_ENV['IMPRIMIR_ANEXOS']) ? (filter_var($_ENV['IMPRIMIR_ANEXOS'] ?? false, FILTER_VALIDATE_BOOLEAN)) : false;

        $this->load->view('os/imprimirOs', $this->data);
    }

    public function imprimirTermica()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }

        $this->data['custom_error'] = '';
        $this->load->model('mapos_model');
        $this->data['result'] = $this->os_model->getById($this->uri->segment(3));
        $this->data['produtos'] = $this->os_model->getProdutos($this->uri->segment(3));
        $this->data['servicos'] = $this->os_model->getServicos($this->uri->segment(3));
        $this->data['itens_cancelados'] = $this->os_model->getItensCancelados($this->uri->segment(3));
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        $this->data['qrCode'] = $this->os_model->getQrCode(
            $this->uri->segment(3),
            $this->data['configuration']['pix_key'],
            $this->data['emitente']
        );
        $this->data['pixCopiaECola'] = $this->os_model->getPixCode(
            $this->uri->segment(3),
            $this->data['configuration']['pix_key'],
            $this->data['emitente']
        );
        $this->data['chaveFormatada'] = $this->formatarChave($this->data['configuration']['pix_key']);

        $this->load->view('os/imprimirOsTermica', $this->data);
    }

    public function enviar_email()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para enviar O.S. por e-mail.');
            redirect(base_url());
        }

        $this->load->model('mapos_model');
        $this->load->model('usuarios_model');
        $this->data['result'] = $this->os_model->getById($this->uri->segment(3));
        if (! isset($this->data['result']->email)) {
            $this->session->set_flashdata('error', 'O cliente não tem e-mail cadastrado.');
            redirect(site_url('os'));
        }

        $this->data['produtos'] = $this->os_model->getProdutos($this->uri->segment(3));
        $this->data['servicos'] = $this->os_model->getServicos($this->uri->segment(3));
        $this->data['itens_cancelados'] = $this->os_model->getItensCancelados($this->uri->segment(3));
        $this->data['emitente'] = $this->mapos_model->getEmitente();

        if (! isset($this->data['emitente']->email)) {
            $this->session->set_flashdata('error', 'Efetue o cadastro dos dados de emitente');
            redirect(site_url('os'));
        }

        $idOs = $this->uri->segment(3);

        $emitente = $this->data['emitente'];
        $tecnico = $this->usuarios_model->getById($this->data['result']->usuarios_id);

        // Verificar configuração de notificação
        $ValidarEmail = false;
        if ($this->data['configuration']['os_notification'] != 'nenhum') {
            $remetentes = [];
            switch ($this->data['configuration']['os_notification']) {
                case 'todos':
                    array_push($remetentes, $this->data['result']->email);
                    array_push($remetentes, $tecnico->email);
                    array_push($remetentes, $emitente->email);
                    $ValidarEmail = true;
                    break;
                case 'cliente':
                    array_push($remetentes, $this->data['result']->email);
                    $ValidarEmail = true;
                    break;
                case 'tecnico':
                    array_push($remetentes, $tecnico->email);
                    break;
                case 'emitente':
                    array_push($remetentes, $emitente->email);
                    break;
                default:
                    array_push($remetentes, $this->data['result']->email);
                    $ValidarEmail = true;
                    break;
            }

            if ($ValidarEmail) {
                if (empty($this->data['result']->email) || ! filter_var($this->data['result']->email, FILTER_VALIDATE_EMAIL)) {
                    $this->session->set_flashdata('error', 'Por favor preencha o email do cliente');
                    redirect(site_url('os/visualizar/') . $this->uri->segment(3));
                }
            }

            $enviouEmail = $this->enviarOsPorEmail($idOs, $remetentes, 'Ordem de Serviço');

            if ($enviouEmail) {
                $this->session->set_flashdata('success', 'O email está sendo processado e será enviado em breve.');
                log_info('Enviou e-mail para o cliente: ' . $this->data['result']->nomeCliente . '. E-mail: ' . $this->data['result']->email);
                redirect(site_url('os'));
            } else {
                $this->session->set_flashdata('error', 'Ocorreu um erro ao enviar e-mail.');
                redirect(site_url('os'));
            }
        }

        $this->session->set_flashdata('success', 'O sistema está com uma configuração ativada para não notificar. Entre em contato com o administrador.');
        redirect(site_url('os'));
    }

    private function devolucaoEstoque($id)
    {
        if ($produtos = $this->os_model->getProdutos($id)) {
            $this->load->model('produtos_model');
            if ($this->data['configuration']['control_estoque']) {
                $osDoc = $this->os_model->getById($id);
                $refCliOs = ($osDoc && ! empty($osDoc->nomeCliente)) ? (string) $osDoc->nomeCliente : 'Consumidor Final';
                $usuarioNome = (string) ($this->session->userdata('nome_admin') ?: '');
                foreach ($produtos as $p) {
                    $varId = (int) ($p->variacao_id ?? 0);
                    $estAntes = $this->produtos_model->getEstoqueAtualItem($p->produtos_id, $varId);
                    $this->produtos_model->updateEstoque($p->produtos_id, $p->quantidade, '+', $varId);
                    $estDepois = $this->produtos_model->getEstoqueAtualItem($p->produtos_id, $varId);
                    if ($estDepois !== $estAntes) {
                        $this->produtos_model->registrarMovimentacaoEstoque(
                            $p->produtos_id,
                            'entrada',
                            (int) round((float) $p->quantidade),
                            $estAntes,
                            $estDepois,
                            'Estorno por cancelamento/exclusão',
                            $usuarioNome,
                            $varId > 0 ? $varId : null,
                            $p->variacao_nome ?? null,
                            'os',
                            (int) $id,
                            $refCliOs
                        );
                    }
                    log_info('ESTOQUE: Produto id ' . $p->produtos_id . ' voltou ao estoque. Quantidade: ' . $p->quantidade . '. Motivo: Cancelamento/Exclusão');
                }
            }
        }
    }

    private function debitarEstoque($id)
    {
        if ($produtos = $this->os_model->getProdutos($id)) {
            $this->load->model('produtos_model');
            if ($this->data['configuration']['control_estoque']) {
                $osDoc = $this->os_model->getById($id);
                $refCliOs = ($osDoc && ! empty($osDoc->nomeCliente)) ? (string) $osDoc->nomeCliente : 'Consumidor Final';
                $usuarioNome = (string) ($this->session->userdata('nome_admin') ?: '');
                foreach ($produtos as $p) {
                    $varId = (int) ($p->variacao_id ?? 0);
                    $estAntes = $this->produtos_model->getEstoqueAtualItem($p->produtos_id, $varId);
                    $this->produtos_model->updateEstoque($p->produtos_id, $p->quantidade, '-', $varId);
                    $estDepois = $this->produtos_model->getEstoqueAtualItem($p->produtos_id, $varId);
                    if ($estDepois !== $estAntes) {
                        $this->produtos_model->registrarMovimentacaoEstoque(
                            $p->produtos_id,
                            'saida',
                            (int) round((float) $p->quantidade),
                            $estAntes,
                            $estDepois,
                            'Reabertura da O.S.',
                            $usuarioNome,
                            $varId > 0 ? $varId : null,
                            $p->variacao_nome ?? null,
                            'os',
                            (int) $id,
                            $refCliOs
                        );
                    }
                    log_info('ESTOQUE: Produto id ' . $p->produtos_id . ' baixa do estoque. Quantidade: ' . $p->quantidade . '. Motivo: Mudou status que já estava Cancelado para outro');
                }
            }
        }
    }

    public function excluir()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'dOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir O.S.');
            redirect(base_url());
        }

        $id = $this->input->post('id');
        $os = $this->os_model->getByIdCobrancas($id);
        if ($os == null) {
            $os = $this->os_model->getById($id);
            if ($os == null) {
                $this->session->set_flashdata('error', 'Erro ao tentar excluir OS.');
                redirect(base_url() . 'index.php/os/gerenciar/');
            }
        }

        if (isset($os->idCobranca) != null) {
            if ($os->status == 'canceled') {
                $this->os_model->delete('cobrancas', 'os_id', $id);
            } else {
                $this->session->set_flashdata('error', 'Existe uma cobrança associada a esta OS, deve cancelar e/ou excluir a cobrança primeiro!');
                redirect(site_url('os/gerenciar/'));
            }
        }

        $this->db->trans_start();

        $osStockRefund = $this->os_model->getById($id);
        //Verifica para poder fazer a devolução do produto para o estoque caso OS seja excluida.
        if (strtolower($osStockRefund->status) != 'cancelado') {
            $this->devolucaoEstoque($id);
        }

        $this->os_model->delete('servicos_os', 'os_id', $id);
        $this->os_model->delete('produtos_os', 'os_id', $id);
        $this->os_model->delete('anexos', 'os_id', $id);
        $this->load->model('checklists_model');
        $this->checklists_model->deleteByOsId($id);
        if ($this->db->table_exists('pos_servico')) {
            $this->os_model->delete('pos_servico', 'os_id', $id);
        }
        $this->os_model->delete('os', 'idOs', $id);

        $this->load->model('cliente_saldo_model');
        $this->cliente_saldo_model->removerLancamentosDocumento('os', $id, $os, false);

        $this->db->trans_complete();

        $this->load->model('vendedores_model');
        $this->vendedores_model->sincronizarCarteiraDocumento('os', (int) $id, true);

        log_info('Removeu uma OS. ID: ' . $id);
        $this->session->set_flashdata('success', 'OS excluída com sucesso!');
        redirect(site_url('os/gerenciar/'));
    }

    public function autoCompleteProduto()
    {
        if (isset($_GET['term'])) {
            $q = strtolower($_GET['term']);
            $this->os_model->autoCompleteProduto($q);
        }
    }

    public function autoCompleteProdutoSaida()
    {
        if (isset($_GET['term'])) {
            $q = strtolower($_GET['term']);
            $this->os_model->autoCompleteProdutoSaida($q);
        }
    }

    public function autoCompleteCliente()
    {
        if (isset($_GET['term'])) {
            $q = strtolower($_GET['term']);
            $this->os_model->autoCompleteCliente($q);
        }
    }

    public function autoCompleteUsuario()
    {
        if (isset($_GET['term'])) {
            $q = strtolower($_GET['term']);
            $this->os_model->autoCompleteUsuario($q);
        }
    }

    public function autoCompleteTermoGarantia()
    {
        if (isset($_GET['term'])) {
            $q = strtolower($_GET['term']);
            $this->os_model->autoCompleteTermoGarantia($q);
        }
    }

    public function autoCompleteServico()
    {
        if (isset($_GET['term'])) {
            $q = strtolower($_GET['term']);
            $this->os_model->autoCompleteServico($q);
        }
    }

    public function adicionarProduto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Você não tem permissão para editar O.S.']));
        }

        if (isset($_POST['preco'])) {
            $precoNorm = item_parse_decimal($_POST['preco']);
            if ($precoNorm !== null) {
                $_POST['preco'] = number_format($precoNorm, 2, '.', '');
            }
        }
        if (isset($_POST['quantidade'])) {
            $qtdNorm = item_parse_decimal($_POST['quantidade']);
            if ($qtdNorm !== null) {
                $_POST['quantidade'] = (string) $qtdNorm;
            }
        }
        if (empty($_POST['idProduto']) && ! empty($_POST['produto'])) {
            $prodTermo = trim(explode(' | ', (string) $_POST['produto'])[0]);
            $prodMatch = $prodTermo !== '' ? $this->db->select('idProdutos')->where('descricao', $prodTermo)->limit(1)->get('produtos')->row() : null;
            if ($prodMatch) {
                $_POST['idProduto'] = (string) $prodMatch->idProdutos;
            }
        }

        $this->load->library('form_validation');

        if ($this->form_validation->run('adicionar_produto_os') === false) {
            $errors = trim(strip_tags(validation_errors()));
            if (empty($_POST['idProduto'])) {
                $errors = 'Selecione um produto válido na lista de sugestões.';
            }

            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(200)
                ->set_output(json_encode(['result' => false, 'messages' => $errors ?: 'Verifique os dados do produto.']));
        }

        $this->os_model->ensureDescontoItensColumns();
        $this->load->model('produtos_model');
        $this->produtos_model->ensureColumns();
        $preco = item_parse_decimal($this->input->post('preco')) ?? (float) $this->input->post('preco');
        $quantidade = item_parse_decimal($this->input->post('quantidade')) ?? (float) $this->input->post('quantidade');
        $bruto = round($preco * $quantidade, 2);
        [$descItemCalc, $erroDesconto] = item_calcular_desconto(
            $bruto,
            $this->input->post('tipoDescontoItem'),
            $this->input->post('descontoItem')
        );
        if ($erroDesconto !== null) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(200)
                ->set_output(json_encode(['result' => false, 'messages' => $erroDesconto]));
        }

        $subtotal = $descItemCalc['subTotal'];
        $produto = $this->input->post('idProduto');
        $variacaoId = (int) $this->input->post('variacao_id');
        $variacaoNome = trim((string) $this->input->post('variacao_nome'));
        $prodObj = $this->produtos_model->getById((int) $produto);
        if (! $prodObj) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'messages' => 'Produto não encontrado nesta unidade. Recarregue a página e tente novamente.']));
        }
        $precoCompraItem = (float) ($prodObj->precoCompra ?? 0);

        if ($variacaoId > 0) {
            $varObj = $this->produtos_model->getVariacaoById($variacaoId);
            if ($varObj && (int) $varObj->produtos_id === (int) $produto) {
                $variacaoNome = (string) $varObj->nome;
                if ($varObj->precoCompra !== null && $varObj->precoCompra !== '') {
                    $precoCompraItem = (float) $varObj->precoCompra;
                }
            } else {
                $variacaoId = 0;
                $variacaoNome = '';
            }
        }

        $descItem = $prodObj
            ? mb_substr((string) $prodObj->descricao . ($variacaoNome !== '' ? ' - ' . $variacaoNome : ''), 0, 255)
            : null;

        $data = [
            'quantidade' => $quantidade,
            'subTotal' => $subtotal,
            'desconto' => $descItemCalc['desconto'],
            'tipo_desconto' => $descItemCalc['tipo_desconto'],
            'produtos_id' => $produto,
            'preco' => $preco,
            'os_id' => $this->input->post('idOsProduto'),
            'descricao' => $descItem,
            'variacao_id' => $variacaoId > 0 ? $variacaoId : null,
            'variacao_nome' => $variacaoNome !== '' ? mb_substr($variacaoNome, 0, 120) : null,
            'preco_compra' => $precoCompraItem,
        ];

        $id = (int) $this->input->post('idOsProduto');
        $os = $this->os_model->getById($id);
        if ($os == null) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'messages' => 'Ordem de Serviço não encontrada nesta unidade. Recarregue a página e tente novamente.']));
        }

        if ($this->os_model->add('produtos_os', $data) == true) {
            /** @var mixed $db */
            $db = $this->db;
            $os_id = $db->insert_id();

            if ($os && strtolower($os->status) == 'cancelado') {
                $this->debitarEstoque($id);
                $this->db->set('status', 'Aberto');
            } elseif ($this->data['configuration']['control_estoque']) {
                $this->produtos_model->updateEstoque($produto, $quantidade, '-', $variacaoId);
            }

            $this->db->set('desconto', 0.00);
            $this->db->set('valor_desconto', 0.00);
            $this->db->set('tipo_desconto', null);
            $this->db->where('idOs', $id);
            $this->db->update('os');

            $this->load->model('vendedores_model');
            $this->vendedores_model->sincronizarObservacaoComissao('os', (int) $id, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));

            log_info('Adicionou produto a uma OS. ID (OS): ' . $this->input->post('idOsProduto'));

            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(200)
                ->set_output(json_encode(['result' => true]));
        } else {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(500)
                ->set_output(json_encode(['result' => false]));
        }
    }

    public function excluirProduto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            echo json_encode(['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);
            return;
        }
        $id = $this->input->post('idProduto');
        $idOs = (int) $this->input->post('idOs');

        $os = $this->os_model->getById($idOs);
        if ($os == null) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'messages' => 'Ordem de Serviço não encontrada nesta unidade.']));
        }

        $itemOs = $this->db->select('variacao_id, variacao_nome')->where('idProdutos_os', $id)->limit(1)->get('produtos_os')->row();
        $variacaoIdOs = $itemOs && isset($itemOs->variacao_id) ? (int) $itemOs->variacao_id : 0;
        $variacaoNomeOs = $itemOs && isset($itemOs->variacao_nome) ? (string) $itemOs->variacao_nome : null;

        if ($this->os_model->delete('produtos_os', 'idProdutos_os', $id) == true) {
            $quantidade = $this->input->post('quantidade');
            $produto = $this->input->post('produto');

            $this->load->model('produtos_model');

            if ($os && strtolower($os->status) == 'cancelado') {
                $this->debitarEstoque($idOs);
                $this->db->set('status', 'Aberto');
            } elseif ($this->data['configuration']['control_estoque']) {
                $estAntesOs = $this->produtos_model->getEstoqueAtualItem($produto, $variacaoIdOs);
                $this->produtos_model->updateEstoque($produto, $quantidade, '+', $variacaoIdOs);
                $estDepoisOs = $this->produtos_model->getEstoqueAtualItem($produto, $variacaoIdOs);
                if ($estDepoisOs !== $estAntesOs) {
                    $this->produtos_model->registrarMovimentacaoEstoque(
                        $produto,
                        'entrada',
                        (int) round((float) $quantidade),
                        $estAntesOs,
                        $estDepoisOs,
                        'Produto removido',
                        (string) ($this->session->userdata('nome_admin') ?: ''),
                        $variacaoIdOs > 0 ? $variacaoIdOs : null,
                        $variacaoNomeOs,
                        'os',
                        (int) $idOs,
                        ($os && ! empty($os->nomeCliente)) ? (string) $os->nomeCliente : 'Consumidor Final'
                    );
                }
            }

            $this->db->set('desconto', 0.00);
            $this->db->set('valor_desconto', 0.00);
            $this->db->set('tipo_desconto', null);
            $this->db->where('idOs', $idOs);
            $this->db->update('os');

            $this->load->model('vendedores_model');
            $this->vendedores_model->sincronizarObservacaoComissao('os', (int) $idOs, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));

            log_info('Removeu produto de uma OS. ID (OS): ' . $idOs);

            echo json_encode(['result' => true]);
        } else {
            echo json_encode(['result' => false]);
        }
    }

    public function adicionarServico()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Você não tem permissão para editar O.S.']));
        }

        $this->load->model('servicos_model');
        $this->servicos_model->ensureSchema();

        if (isset($_POST['preco'])) {
            $precoNorm = item_parse_decimal($_POST['preco']);
            if ($precoNorm !== null) {
                $_POST['preco'] = number_format($precoNorm, 2, '.', '');
            }
        }
        if (isset($_POST['quantidade'])) {
            $qtdNorm = item_parse_decimal($_POST['quantidade']);
            if ($qtdNorm !== null) {
                $_POST['quantidade'] = (string) $qtdNorm;
            }
        }
        if (empty($_POST['idServico']) && ! empty($_POST['servico'])) {
            $servTermo = trim(explode(' | Preço:', (string) $_POST['servico'])[0]);
            $servMatch = $servTermo !== '' ? $this->db->select('idServicos')->where('nome', $servTermo)->limit(1)->get('servicos')->row() : null;
            if ($servMatch) {
                $_POST['idServico'] = (string) $servMatch->idServicos;
            }
        }

        $this->load->library('form_validation');

        if ($this->form_validation->run('adicionar_servico_os') === false) {
            $errors = trim(strip_tags(validation_errors()));
            if (empty($_POST['idServico'])) {
                $errors = 'Selecione um serviço válido na lista de sugestões.';
            }

            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(200)
                ->set_output(json_encode(['result' => false, 'messages' => $errors ?: 'Verifique os dados do serviço.']));
        }

        $this->os_model->ensureDescontoItensColumns();
        $preco = item_parse_decimal($this->input->post('preco')) ?? (float) $this->input->post('preco');
        $quantidade = item_parse_decimal($this->input->post('quantidade')) ?? (float) $this->input->post('quantidade');
        if ($quantidade <= 0) {
            $quantidade = 1.0;
        }
        $bruto = round($preco * $quantidade, 2);
        [$descItemCalc, $erroDesconto] = item_calcular_desconto(
            $bruto,
            $this->input->post('tipoDescontoItem'),
            $this->input->post('descontoItem')
        );
        if ($erroDesconto !== null) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(200)
                ->set_output(json_encode(['result' => false, 'messages' => $erroDesconto]));
        }

        $servicoId = (int) $this->input->post('idServico');
        $hasPrecoCustoServ = $this->db->field_exists('precoCusto', 'servicos');
        $servObj = $servicoId > 0
            ? $this->db->select('nome' . ($hasPrecoCustoServ ? ', precoCusto' : ''))->where('idServicos', $servicoId)->limit(1)->get('servicos')->row()
            : null;
        if (! $servObj) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(200)
                ->set_output(json_encode(['result' => false, 'messages' => 'Serviço não encontrado. Selecione novamente na lista.']));
        }
        $custoServ = ($hasPrecoCustoServ && $servObj->precoCusto !== null && $servObj->precoCusto !== '')
            ? (float) $servObj->precoCusto
            : null;
        $servNome = html_entity_decode((string) ($servObj->nome ?? $this->input->post('servico')), ENT_QUOTES, 'UTF-8');

        $idOsServico = (int) $this->input->post('idOsServico');
        $osExiste = $idOsServico > 0
            ? $this->db->select('idOs')->where('idOs', $idOsServico)->limit(1)->get('os')->row()
            : null;
        if (! $osExiste) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(422)
                ->set_output(json_encode([
                    'result' => false,
                    'messages' => 'Ordem de Serviço #' . $idOsServico . ' não encontrada nesta unidade. Recarregue a página e tente novamente.',
                ]));
        }

        $data = [
            'servicos_id' => $servicoId,
            'quantidade' => $quantidade,
            'preco' => $preco,
            'preco_custo' => $custoServ,
            'os_id' => $idOsServico,
            'subTotal' => $descItemCalc['subTotal'],
            'desconto' => $descItemCalc['desconto'],
            'tipo_desconto' => $descItemCalc['tipo_desconto'],
        ];
        if ($this->db->field_exists('servico', 'servicos_os')) {
            $data['servico'] = mb_substr($servNome, 0, 80);
        }

        if ($this->os_model->add('servicos_os', $data) == true) {
            log_info('Adicionou serviço a uma OS. ID (OS): ' . $idOsServico);

            $osServico = $this->os_model->getById($idOsServico);
            if ($osServico && strtolower($osServico->status) == 'cancelado') {
                $this->debitarEstoque($idOsServico);
                $this->db->set('status', 'Aberto');
            }

            $this->db->set('desconto', 0.00);
            $this->db->set('valor_desconto', 0.00);
            $this->db->set('tipo_desconto', null);
            $this->db->where('idOs', $idOsServico);
            $this->db->update('os');

            $this->load->model('vendedores_model');
            $this->vendedores_model->sincronizarObservacaoComissao('os', $idOsServico, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));

            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(200)
                ->set_output(json_encode(['result' => true]));
        } else {
            $dbErr = $this->db->error();
            log_message('error', 'Os::adicionarServico falha DB: ' . json_encode($dbErr));
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(500)
                ->set_output(json_encode(['result' => false, 'messages' => ! empty($dbErr['message']) ? (string) $dbErr['message'] : 'Erro ao gravar serviço na O.S.']));
        }
    }

    public function descontoProduto()
    {
        return $this->descontoDoItem('produto');
    }

    public function descontoServico()
    {
        return $this->descontoDoItem('servico');
    }

    public function custoProduto()
    {
        return $this->custoDoItem('produto');
    }

    public function custoServico()
    {
        return $this->custoDoItem('servico');
    }

    private function custoDoItem(string $tipo)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'editarCusto')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'messages' => 'Você não tem permissão para editar O.S.']));
        }

        $idOs = (int) $this->input->post('idOs');
        $idItem = (int) $this->input->post('idItem');
        if ($idOs <= 0 || $idItem <= 0) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Item ou OS inválido.']));
        }

        if (! $this->os_model->isEditable($idOs)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'OS já faturada ou não editável.']));
        }

        $custo = item_parse_decimal($this->input->post('custoItem'));
        if ($custo === null || $custo < 0) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Informe um custo unitário válido (maior ou igual a zero).']));
        }
        $custo = round($custo, 2);

        $this->os_model->ensureDescontoItensColumns();
        $produto = $tipo === 'produto';
        $tabela = $produto ? 'produtos_os' : 'servicos_os';
        $chave = $produto ? 'idProdutos_os' : 'idServicos_os';
        $coluna = $produto ? 'preco_compra' : 'preco_custo';

        $item = $this->db->where($chave, $idItem)->where('os_id', $idOs)->limit(1)->get($tabela)->row();
        if (! $item) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Item não encontrado nesta OS.']));
        }

        if (! $this->os_model->edit($tabela, [$coluna => $custo], $chave, $idItem)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Erro ao atualizar custo do item.']));
        }

        $os = $this->os_model->getById($idOs);
        if ($os && (int) $os->faturado === 1) {
            $custosOS = $this->os_model->valorTotalCustoOS($idOs);
            $novoCustoGrupo = round((float) ($produto ? $custosOS['totalCustoProdutos'] : $custosOS['totalCustoServico']), 2);
            if ($produto && $this->db->table_exists('vendas_itens_cancelados')) {
                $this->db->select('COALESCE(SUM(custo_total), 0) AS total_avaria')
                    ->from('vendas_itens_cancelados')
                    ->where('os_id', $idOs)
                    ->where('retornou_estoque', 0);
                if ($this->db->field_exists('contabilizar_custo', 'vendas_itens_cancelados')) {
                    $this->db->where('contabilizar_custo', 1);
                }
                $avariaRow = $this->db->get()->row();
                $novoCustoGrupo = round($novoCustoGrupo + (float) ($avariaRow->total_avaria ?? 0), 2);
            }
            $descGrupo = 'OS Nº ' . $idOs . ' - ' . ($produto ? 'Produtos' : 'Serviços');
            $hasOsIdCol = $this->db->field_exists('os_id', 'lancamentos');
            $this->db->where('tipo', 'despesa')
                ->where('baixado', 0)
                ->group_start()
                ->where('descricao', $descGrupo);
            if ($hasOsIdCol) {
                $this->db->or_group_start()
                    ->where('os_id', $idOs)
                    ->like('descricao', $produto ? 'Produtos' : 'Serviços')
                    ->group_end();
            }
            $this->db->group_end()
                ->update('lancamentos', [
                    'valor' => $novoCustoGrupo,
                    'desconto' => 0.00,
                    'valor_desconto' => $novoCustoGrupo,
                ]);
        }

        $this->load->model('vendedores_model');
        $this->vendedores_model->sincronizarObservacaoComissao('os', (int) $idOs, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));
        $this->vendedores_model->sincronizarCarteiraDocumento('os', (int) $idOs, true);

        log_info('Alterou custo de ' . ($produto ? 'produto' : 'serviço') . ' na OS. ID (OS): ' . $idOs . ' | Custo un.: R$ ' . number_format($custo, 2, ',', '.'));

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'custo' => $custo,
                'messages' => 'Custo atualizado com sucesso!',
            ]));
    }

    private function descontoDoItem(string $tipo)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'darDesconto')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'messages' => 'Você não tem permissão para editar O.S.']));
        }

        $idOs = (int) $this->input->post('idOs');
        $idItem = (int) $this->input->post('idItem');
        if ($idOs <= 0 || $idItem <= 0) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Item ou OS inválido.']));
        }

        if (! $this->os_model->isEditable($idOs)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'OS já faturada ou não editável.']));
        }

        $this->os_model->ensureDescontoItensColumns();

        $produto = $tipo === 'produto';
        if ($produto) {
            $item = $this->db->select('produtos_os.*, produtos.precoVenda')
                ->from('produtos_os')
                ->join('produtos', 'produtos.idProdutos = produtos_os.produtos_id', 'left')
                ->where('produtos_os.idProdutos_os', $idItem)
                ->where('produtos_os.os_id', $idOs)
                ->limit(1)
                ->get()
                ->row();
            $tabela = 'produtos_os';
            $chave = 'idProdutos_os';
        } else {
            $item = $this->db->select('servicos_os.*, servicos.preco AS precoVenda')
                ->from('servicos_os')
                ->join('servicos', 'servicos.idServicos = servicos_os.servicos_id', 'left')
                ->where('servicos_os.idServicos_os', $idItem)
                ->where('servicos_os.os_id', $idOs)
                ->limit(1)
                ->get()
                ->row();
            $tabela = 'servicos_os';
            $chave = 'idServicos_os';
        }

        if (! $item) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Item não encontrado nesta OS.']));
        }

        $bruto = item_valor_bruto($item);
        [$descItemCalc, $erroDesconto] = item_calcular_desconto(
            $bruto,
            $this->input->post('tipoDescontoItem'),
            $this->input->post('descontoItem')
        );
        if ($erroDesconto !== null) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => $erroDesconto]));
        }
        $pctItemOs = $bruto > 0 ? (($bruto - (float) $descItemCalc['subTotal']) / $bruto) * 100 : 0.0;
        if ($erroLimItem = $this->permission->validarLimiteDesconto($pctItemOs)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'messages' => $erroLimItem]));
        }

        $updateData = [
            'desconto' => $descItemCalc['desconto'],
            'tipo_desconto' => $descItemCalc['tipo_desconto'],
            'subTotal' => $descItemCalc['subTotal'],
        ];

        if (! $this->os_model->edit($tabela, $updateData, $chave, $idItem)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Erro ao atualizar desconto do item.']));
        }

        // Zera desconto geral da OS porque o subtotal mudou
        $this->db->set('desconto', 0.00);
        $this->db->set('valor_desconto', 0.00);
        $this->db->set('tipo_desconto', null);
        $this->db->where('idOs', $idOs);
        $this->db->update('os');

        $this->load->model('vendedores_model');
        $this->vendedores_model->sincronizarObservacaoComissao('os', (int) $idOs, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));
        $this->vendedores_model->sincronizarCarteiraDocumento('os', (int) $idOs, true);

        log_info('Alterou desconto de ' . ($produto ? 'produto' : 'serviço') . ' na OS. ID (OS): ' . $idOs);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'messages' => $descItemCalc['desconto'] > 0 ? 'Desconto do item aplicado!' : 'Desconto do item removido!',
            ]));
    }

    public function excluirServico()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            echo json_encode(['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);
            return;
        }
        $ID = $this->input->post('idServico');
        $idOs = $this->input->post('idOs');

        if ($this->os_model->delete('servicos_os', 'idServicos_os', $ID) == true) {
            log_info('Removeu serviço de uma OS. ID (OS): ' . $idOs);

            $osServico = $this->os_model->getById($idOs);
            if ($osServico && strtolower($osServico->status) == 'cancelado') {
                $this->debitarEstoque($idOs);
                $this->db->set('status', 'Aberto');
            }

            $this->db->set('desconto', 0.00);
            $this->db->set('valor_desconto', 0.00);
            $this->db->set('tipo_desconto', null);
            $this->db->where('idOs', $idOs);
            $this->db->update('os');
            $this->load->model('vendedores_model');
            $this->vendedores_model->sincronizarObservacaoComissao('os', (int) $idOs, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));
            echo json_encode(['result' => true]);
        } else {
            echo json_encode(['result' => false]);
        }
    }

    public function anexar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->output->set_status_header(403)->set_content_type('application/json', 'utf-8');
            echo json_encode(['result' => false, 'mensagem' => 'Você não tem permissão para editar O.S.']);
            return;
        }

        $idOsServico = (int) $this->input->post('idOsServico');
        if ($idOsServico <= 0 || $this->db->where('idOs', $idOsServico)->count_all_results('os') <= 0) {
            $this->output->set_status_header(404)->set_content_type('application/json', 'utf-8');
            echo json_encode(['result' => false, 'mensagem' => 'Ordem de serviço inválida ou não encontrada.']);
            return;
        }

        if (empty($_FILES['userfile']) || ! is_array($_FILES['userfile'])) {
            $this->output->set_status_header(400)->set_content_type('application/json', 'utf-8');
            echo json_encode(['result' => false, 'mensagem' => 'Nenhum arquivo enviado.']);
            return;
        }

        $this->load->library('upload');
        $this->load->library('image_lib');

        $anexosRel = multilojas_asset_rel_dir('anexos');
        $directory = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $anexosRel) . DIRECTORY_SEPARATOR . date('m-Y') . DIRECTORY_SEPARATOR . 'OS-' . $idOsServico;

        // If it exist, check if it's a directory
        if (! is_dir($directory . DIRECTORY_SEPARATOR . 'thumbs')) {
            // make directory for images and thumbs
            try {
                mkdir($directory . DIRECTORY_SEPARATOR . 'thumbs', 0755, true);
            } catch (Exception $e) {
                echo json_encode(['result' => false, 'mensagem' => $e->getMessage()]);
                exit();
            }
        }

        $upload_conf = [
            'upload_path' => $directory,
            'allowed_types' => 'jpg|png|gif|jpeg|JPG|PNG|GIF|JPEG|pdf|PDF|cdr|CDR|docx|DOCX|txt', // formatos permitidos para anexos de os
            'max_size' => 15360,
            'detect_mime' => true,
        ];

        $this->upload->initialize($upload_conf);

        foreach ($_FILES['userfile'] as $key => $val) {
            $i = 1;
            foreach ($val as $v) {
                $field_name = 'file_' . $i;
                $_FILES[$field_name][$key] = $v;
                $i++;
            }
        }
        unset($_FILES['userfile']);

        $error = [];
        $success = [];
        $extPermitidas = ['jpg', 'png', 'gif', 'jpeg', 'pdf', 'cdr', 'docx', 'txt'];

        foreach ($_FILES as $field_name => $file) {
            if (! $this->upload->do_upload($field_name)) {
                $error['upload'][] = $this->upload->display_errors();
            } else {
                $upload_data = $this->upload->data();

                $ext = strtolower((string) pathinfo($upload_data['file_name'], PATHINFO_EXTENSION));
                if (! in_array($ext, $extPermitidas, true)) {
                    @unlink($upload_data['full_path']);
                    $error['upload'][] = 'Extensão de arquivo não permitida.';
                    continue;
                }

                // Gera um nome de arquivo aleatório seguro mantendo a extensão validada
                $new_file_name = bin2hex(random_bytes(8)) . '.' . $ext;
                $new_file_path = $upload_data['file_path'] . $new_file_name;

                rename($upload_data['full_path'], $new_file_path);

                if ($upload_data['is_image'] == 1) {
                    $resize_conf = [
                        'source_image' => $new_file_path,
                        'new_image' => $upload_data['file_path'] . 'thumbs' . DIRECTORY_SEPARATOR . 'thumb_' . $new_file_name,
                        'width' => 200,
                        'height' => 125,
                    ];

                    $this->image_lib->initialize($resize_conf);

                    if (! $this->image_lib->resize()) {
                        $error['resize'][] = $this->image_lib->display_errors();
                    } else {
                        $success[] = $upload_data;
                        $this->load->model('Os_model');
                        $result = $this->Os_model->anexar($idOsServico, $new_file_name, base_url($anexosRel . '/' . date('m-Y') . '/OS-' . $idOsServico), 'thumb_' . $new_file_name, $directory);
                        if (! $result) {
                            $error['db'][] = 'Erro ao inserir no banco de dados.';
                        }
                    }
                } else {
                    $success[] = $upload_data;

                    $this->load->model('Os_model');

                    $result = $this->Os_model->anexar($idOsServico, $new_file_name, base_url($anexosRel . '/' . date('m-Y') . '/OS-' . $idOsServico), '', $directory);
                    if (! $result) {
                        $error['db'][] = 'Erro ao inserir no banco de dados.';
                    }
                }
            }
        }

        if (count($error) > 0) {
            echo json_encode(['result' => false, 'mensagem' => 'Ocorreu um erro ao processar os arquivos.', 'errors' => $error]);
        } else {
            log_info('Adicionou anexo(s) a uma OS. ID (OS): ' . $idOsServico);
            echo json_encode(['result' => true, 'mensagem' => 'Arquivo(s) anexado(s) com sucesso.']);
        }
    }

    public function excluirAnexo($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            echo json_encode(['result' => false, 'mensagem' => 'Você não tem permissão para editar O.S.']);
            return;
        }
        if ($id == null || ! is_numeric($id)) {
            echo json_encode(['result' => false, 'mensagem' => 'Erro ao tentar excluir anexo.']);
        } else {
            $id = (int) $id;
            $this->db->where('idAnexos', $id);
            $file = $this->db->get('anexos', 1)->row();
            $idOs = (int) $this->input->post('idOs');

            if (! $file || ($idOs > 0 && (int) ($file->os_id ?? 0) !== $idOs)) {
                echo json_encode(['result' => false, 'mensagem' => 'Anexo não encontrado para esta O.S.']);
                return;
            }

            $baseAnexos = realpath(FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'anexos');
            $targetFile = realpath($file->path . DIRECTORY_SEPARATOR . $file->anexo);
            if ($baseAnexos && $targetFile && strpos($targetFile, $baseAnexos . DIRECTORY_SEPARATOR) === 0 && is_file($targetFile)) {
                @unlink($targetFile);
            }

            if (! empty($file->thumb)) {
                $targetThumb = realpath($file->path . DIRECTORY_SEPARATOR . 'thumbs' . DIRECTORY_SEPARATOR . $file->thumb);
                if ($baseAnexos && $targetThumb && strpos($targetThumb, $baseAnexos . DIRECTORY_SEPARATOR) === 0 && is_file($targetThumb)) {
                    @unlink($targetThumb);
                }
            }

            if ($this->os_model->delete('anexos', 'idAnexos', $id) == true) {
                log_info('Removeu anexo de uma OS. ID (OS): ' . (int) ($file->os_id ?? $idOs));
                echo json_encode(['result' => true, 'mensagem' => 'Anexo excluído com sucesso.']);
            } else {
                echo json_encode(['result' => false, 'mensagem' => 'Erro ao tentar excluir anexo.']);
            }
        }
    }

    public function downloadanexo($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
            return;
        }
        if ($id != null && is_numeric($id)) {
            $this->db->where('idAnexos', (int) $id);
            $file = $this->db->get('anexos', 1)->row();

            if (! $file || empty($file->path) || empty($file->anexo)) {
                $this->session->set_flashdata('error', 'Anexo não encontrado.');
                redirect(site_url('os'));
                return;
            }

            $baseAnexos = realpath(FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'anexos');
            $realPath = realpath($file->path . DIRECTORY_SEPARATOR . $file->anexo);
            if (! $baseAnexos || ! $realPath || strpos($realPath, $baseAnexos . DIRECTORY_SEPARATOR) !== 0 || ! is_file($realPath)) {
                $this->session->set_flashdata('error', 'Arquivo de anexo inválido ou indisponível.');
                redirect(site_url('os'));
                return;
            }

            $this->load->library('zip');
            $this->zip->read_file($realPath);
            $this->zip->download('file' . date('d-m-Y-H.i.s') . '.zip');
        } else {
            redirect(site_url('os'));
        }
    }

    public function adicionarDesconto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'darDesconto')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'messages' => 'Você não tem permissão para aplicar descontos.']));
        }
        if ($this->input->post('desconto') == '') {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['messages' => 'Campo desconto vazio']));
        } else {
            $idOs = $this->input->post('idOs');
            $tipoDescPost = (string) $this->input->post('tipoDesconto');
            $descRawPost = trim((string) $this->input->post('desconto'));
            $descNumPost = (float) (strpos($descRawPost, ',') !== false ? str_replace(['.', ','], ['', '.'], $descRawPost) : $descRawPost);
            if ($descNumPost > 0) {
                $pctEfetivoOs = $descNumPost;
                if ($tipoDescPost !== 'porcento') {
                    $totOsArr = $this->os_model->valorTotalOS($idOs);
                    $brutoOs = (float) ($totOsArr['totalServico'] ?? 0) + (float) ($totOsArr['totalProdutos'] ?? 0);
                    $pctEfetivoOs = $brutoOs > 0 ? ($descNumPost / $brutoOs) * 100 : 0.0;
                }
                if ($erroLimOs = $this->permission->validarLimiteDesconto($pctEfetivoOs)) {
                    return $this->output
                        ->set_content_type('application/json')
                        ->set_status_header(403)
                        ->set_output(json_encode(['result' => false, 'messages' => $erroLimOs]));
                }
            }
            $data = [
                'tipo_desconto' => $tipoDescPost,
                'desconto' => $this->input->post('desconto'),
                'valor_desconto' => $this->input->post('resultado'),
            ];
            $editavel = $this->os_model->isEditable($idOs);
            if (! $editavel) {
                return $this->output
                    ->set_content_type('application/json')
                    ->set_status_header(400)
                    ->set_output(json_encode(['result' => false, 'messages', 'Desconto não pode ser adiciona. Os não ja Faturada/Cancelada']));
            }
            if ($this->os_model->edit('os', $data, 'idOs', $idOs) == true) {
                $this->load->model('vendedores_model');
                $this->vendedores_model->sincronizarObservacaoComissao('os', (int) $idOs, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));
                $this->vendedores_model->sincronizarCarteiraDocumento('os', (int) $idOs, true);
                log_info('Adicionou um desconto na OS. ID: ' . $idOs);

                return $this->output
                    ->set_content_type('application/json')
                    ->set_status_header(201)
                    ->set_output(json_encode(['result' => true, 'messages' => 'Desconto adicionado com sucesso!']));
            } else {
                log_info('Ocorreu um erro ao tentar adiciona desconto a OS: ' . $idOs);

                return $this->output
                    ->set_content_type('application/json')
                    ->set_status_header(400)
                    ->set_output(json_encode(['result' => false, 'messages', 'Ocorreu um erro ao tentar adiciona desconto a OS.']));
            }
        }

        return $this->output
            ->set_content_type('application/json')
            ->set_status_header(400)
            ->set_output(json_encode(['result' => false, 'messages', 'Ocorreu um erro ao tentar adiciona desconto a OS.']));
    }

    /**
     * Dados atualizados para o modal de faturamento (total, desconto atual).
     */
    public function dadosFaturamento($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'faturarOs')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'messages' => 'Sem permissão para faturar O.S.']));
        }
        $os = $this->os_model->getById($id);
        if (! $os) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'messages' => 'OS não encontrada.']));
        }
        $t = $this->os_model->valorTotalOS($id);
        $this->load->model('cliente_saldo_model');
        $saldoCliente = $this->cliente_saldo_model->getSaldo((int) $os->clientes_id);

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => true,
            'total' => round($t['totalServico'] + $t['totalProdutos'], 2),
            'itens' => count($this->os_model->getProdutos($id) ?: []) + count($this->os_model->getServicos($id) ?: []),
            'tipo_desconto' => $os->tipo_desconto === 'porcento' ? 'porcento' : 'real',
            'desconto' => (float) $os->desconto,
            'faturado' => (int) $os->faturado,
            'clientes_id' => (int) $os->clientes_id,
            'cliente' => html_entity_decode((string) ($os->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8'),
            'cliente_saldo' => $saldoCliente,
            'data_hoje' => date('Y-m-d'),
        ]));
    }

    public function faturar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'faturarOs')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'messages' => 'Você não tem permissão para faturar O.S.']));
        }

        $this->load->library('faturamento_lib');

        $os_id = (int) $this->input->post('os_id');
        $os = $this->os_model->getById($os_id);
        if (! $os) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'messages' => 'OS não encontrada.']));
        }
        if ((int) $os->faturado === 1) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Esta OS já foi faturada.']));
        }
        if (! $this->os_model->isEditable($os_id)) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Esta OS não pode ser editada/faturada.']));
        }

        $t = $this->os_model->valorTotalOS($os_id);
        $bruto = round($t['totalServico'] + $t['totalProdutos'], 2);
        $brutoTela = Faturamento_lib::parseMoney($this->input->post('valor'));
        if (abs($brutoTela - $bruto) > 0.009) {
            return $this->output->set_content_type('application/json')->set_output(json_encode([
                'result' => false,
                'refresh' => true,
                'total' => $bruto,
                'messages' => 'O total da OS mudou (R$ ' . number_format($bruto, 2, ',', '.') . '). Valores atualizados, confira e fature novamente.',
            ]));
        }

        $clienteIdPost = (int) $this->input->post('clientes_id');
        $clienteIdFinal = (int) $os->clientes_id;
        $clienteNomePost = trim((string) $this->input->post('cliente'));
        $clienteNomeAtual = html_entity_decode((string) ($os->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8');
        $clienteNomeFinal = $clienteNomePost !== '' ? $clienteNomePost : $clienteNomeAtual;
        if ($clienteIdPost > 0) {
            $cliRow = $this->db->select('idClientes, nomeCliente')->where('idClientes', $clienteIdPost)->limit(1)->get('clientes')->row();
            if ($cliRow) {
                $clienteIdFinal = (int) $cliRow->idClientes;
                $clienteNomeFinal = html_entity_decode((string) $cliRow->nomeCliente, ENT_QUOTES, 'UTF-8');
            }
        } elseif ($clienteNomePost !== '' && mb_strtolower($clienteNomePost, 'UTF-8') !== mb_strtolower(trim($clienteNomeAtual), 'UTF-8')) {
            $cliRow = $this->db->select('idClientes, nomeCliente')->where('nomeCliente', $clienteNomePost)->limit(1)->get('clientes')->row();
            if ($cliRow) {
                $clienteIdFinal = (int) $cliRow->idClientes;
                $clienteNomeFinal = html_entity_decode((string) $cliRow->nomeCliente, ENT_QUOTES, 'UTF-8');
            } else {
                $dataC = [
                    'nomeCliente' => $clienteNomePost,
                    'contato' => $clienteNomePost,
                    'pessoa_fisica' => 1,
                    'documento' => '',
                    'telefone' => '',
                    'celular' => '',
                    'email' => '',
                    'senha' => password_hash(uniqid(), PASSWORD_DEFAULT),
                    'rua' => '',
                    'numero' => '',
                    'bairro' => '',
                    'cidade' => '',
                    'estado' => '',
                    'cep' => '',
                    'complemento' => '',
                    'fornecedor' => 0,
                    'dataCadastro' => date('Y-m-d'),
                ];
                $this->db->insert('clientes', $dataC);
                /** @var mixed $db */
                $db = $this->db;
                $clienteIdFinal = (int) $db->insert_id();
                $clienteNomeFinal = $clienteNomePost;
            }
        }
        $descricao = trim(strip_tags((string) $this->input->post('descricao'))) ?: ('OS Nº ' . $os_id);

        $this->db->trans_start();

        $res = $this->faturamento_lib->processar([
            'bruto' => $bruto,
            'descricao' => $descricao,
            'cliente' => $clienteNomeFinal,
            'clientes_id' => $clienteIdFinal,
            'os_id' => $os_id,
            'origem_tipo' => 'os',
            'origem_id' => $os_id,
        ]);

        if (! $res['ok']) {
            $this->db->trans_rollback();

            return $this->output->set_content_type('application/json')
                ->set_output(json_encode([
                    'result' => false,
                    'refresh' => ! empty($res['refresh']),
                    'cliente_saldo' => $res['cliente_saldo'] ?? null,
                    'messages' => $res['msg'],
                ]));
        }

        $hoje = date('Y-m-d');
        $dataFaturamento = Faturamento_lib::parseDate($this->input->post('data_pagamento'), $hoje);

        $custosOS = $this->os_model->valorTotalCustoOS($os_id);
        $avariaOsTotal = 0.0;
        if ($this->db->table_exists('vendas_itens_cancelados')) {
            $this->db->select('COALESCE(SUM(custo_total), 0) AS total_avaria')
                ->from('vendas_itens_cancelados')
                ->where('os_id', $os_id)
                ->where('retornou_estoque', 0);
            if ($this->db->field_exists('contabilizar_custo', 'vendas_itens_cancelados')) {
                $this->db->where('contabilizar_custo', 1);
            }
            $avariaOsRow = $this->db->get()->row();
            $avariaOsTotal = round((float) ($avariaOsRow->total_avaria ?? 0), 2);
            $custosOS['totalCustoProdutos'] = round((float) $custosOS['totalCustoProdutos'] + $avariaOsTotal, 2);
        }
        $custos = [
            ['Serviços', $custosOS['totalCustoServico'], 'Custo de Serviços', false],
            ['Produtos', $custosOS['totalCustoProdutos'], 'Custo de produtos', true],
        ];
        $hasOsIdCol = $this->db->field_exists('os_id', 'lancamentos');
        $hasValorAvariaCol = $this->db->field_exists('valor_avaria', 'lancamentos');
        foreach ($custos as $c) {
            if ($c[1] > 0) {
                $despData = [
                    'descricao' => 'OS Nº ' . $os_id . ' - ' . $c[0],
                    'valor' => $c[1],
                    'tipo_desconto' => 'real',
                    'desconto' => 0,
                    'valor_desconto' => $c[1],
                    'clientes_id' => $clienteIdFinal,
                    'data_vencimento' => $dataFaturamento,
                    'data_pagamento' => null,
                    'baixado' => 0,
                    'cliente_fornecedor' => 'Custo Automático',
                    'forma_pgto' => 'Dinheiro',
                    'tipo' => 'despesa',
                    'observacoes' => $c[2],
                    'usuarios_id' => $this->session->userdata('id_admin'),
                ];
                if ($hasOsIdCol) {
                    $despData['os_id'] = $os_id;
                }
                if ($c[3] && $avariaOsTotal > 0.004 && $hasValorAvariaCol) {
                    $despData['valor_avaria'] = $avariaOsTotal;
                }
                $this->os_model->add('lancamentos', $despData);
            }
        }

        if (strtolower($os->status) == 'cancelado') {
            $this->debitarEstoque($os_id);
        }

        $this->db->set('clientes_id', $clienteIdFinal);
        $this->db->set('faturado', 1);
        if ($this->db->field_exists('data_faturamento', 'os')) {
            $this->db->set('data_faturamento', $dataFaturamento);
        }
        $this->db->set('valorTotal', $res['bruto']);
        $this->db->set('desconto', $res['desconto_input']);
        $this->db->set('tipo_desconto', $res['tipo_desconto']);
        $this->db->set('valor_desconto', $res['liquido']);
        $this->db->set('lancamento', $res['first_id']);
        $this->db->set('status', 'Faturado');
        $this->db->where('idOs', $os_id);
        $this->db->update('os');

        $this->load->model('vendedores_model');
        $this->vendedores_model->sincronizarObservacaoComissao('os', (int) $os_id, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));
        $this->vendedores_model->sincronizarCarteiraDocumento('os', (int) $os_id, true);

        $this->os_model->registrarHistoricoStatus($os_id, $os->status, 'Faturado');

        $this->load->model('agenda_model');
        $agRes = $this->agenda_model->concluirAgendamentosPorOs((int) $os_id);
        if (! empty($agRes['os_atualizada']) || ! empty($agRes['eventos_concluidos'])) {
            log_info('Concluiu agendamento(s) da Agenda automaticamente ao faturar OS #' . $os_id . ' (eventos: ' . (int) $agRes['eventos_concluidos'] . ').');
        }

        log_info('Faturou uma OS. ID: ' . $os_id);

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Ocorreu um erro ao tentar faturar OS.']));
        }

        $msg = 'OS faturada com sucesso!';
        if (! empty($res['credito_usado']) && (float) $res['credito_usado'] > 0) {
            $msg .= ' Crédito utilizado: R$ ' . number_format((float) $res['credito_usado'], 2, ',', '.') . '.';
        }
        if ($res['pendente'] > 0) {
            $msg .= ' Pendente: R$ ' . number_format($res['pendente'], 2, ',', '.');
        }
        $this->session->set_flashdata('focus_os_id', $os_id);
        $this->session->set_flashdata('success', $msg);

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => true,
            'redirect' => site_url('os/gerenciar?focus_id=' . $os_id),
        ]));
    }

    private function enviarOsPorEmail($idOs, $remetentes, $assunto)
    {
        $dados = [];

        $this->load->model('mapos_model');
        $dados['result'] = $this->os_model->getById($idOs);
        if (! isset($dados['result']->email)) {
            return false;
        }

        $dados['produtos'] = $this->os_model->getProdutos($idOs);
        $dados['servicos'] = $this->os_model->getServicos($idOs);
        $dados['emitente'] = $this->mapos_model->getEmitente();
        $emitente = $dados['emitente'];
        if (! isset($emitente->email)) {
            return false;
        }

        $html = $this->load->view('os/emails/os', $dados, true);

        $this->load->model('email_model');

        $remetentes = array_unique($remetentes);
        foreach ($remetentes as $remetente) {
            if ($remetente) {
                $headers = ['From' => $emitente->email, 'Subject' => $assunto, 'Return-Path' => ''];
                $email = [
                    'to' => $remetente,
                    'message' => $html,
                    'status' => 'pending',
                    'date' => date('Y-m-d H:i:s'),
                    'headers' => serialize($headers),
                ];
                $this->email_model->add('email_queue', $email);
            } else {
                log_info('Email não adicionado a Lista de envio de e-mails. Verifique se o remetente esta cadastrado. OS ID: ' . $idOs);
            }
        }

        return true;
    }

    public function adicionarAnotacao()
    {
        $this->load->library('form_validation');
        if ($this->form_validation->run('anotacoes_os') == false) {
            echo json_encode(validation_errors());
        } else {
            $data = [
                'anotacao' => '[' . $this->session->userdata('nome_admin') . '] ' . $this->input->post('anotacao'),
                'data_hora' => date('Y-m-d H:i:s'),
                'os_id' => $this->input->post('os_id'),
            ];

            if ($this->os_model->add('anotacoes_os', $data) == true) {
                log_info('Adicionou anotação a uma OS. ID (OS): ' . $this->input->post('os_id'));
                echo json_encode(['result' => true]);
            } else {
                echo json_encode(['result' => false]);
            }
        }
    }

    public function excluirAnotacao()
    {
        $id = $this->input->post('idAnotacao');
        $idOs = $this->input->post('idOs');

        if ($this->os_model->delete('anotacoes_os', 'idAnotacoes', $id) == true) {
            log_info('Removeu anotação de uma OS. ID (OS): ' . $idOs);
            echo json_encode(['result' => true]);
        } else {
            echo json_encode(['result' => false]);
        }
    }

    public function salvarAgendamento()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(403)
                ->set_output(json_encode(['success' => false, 'message' => 'Você não tem permissão para editar O.S.']));
        }

        $idOs = (int) $this->input->post('idOs');
        $os = $idOs > 0 ? $this->os_model->getById($idOs) : null;
        if (! $os || ! $this->os_model->isEditable($idOs)) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['success' => false, 'message' => 'O.S. não encontrada ou bloqueada para edição.']));
        }

        $payload = $this->processarAgendamentoPost();
        if ($this->os_model->edit('os', $payload, 'idOs', $idOs)) {
            log_info('Atualizou agendamento da OS. ID: ' . $idOs);
            $osAtualizada = $this->os_model->getById($idOs);
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode([
                    'success' => true,
                    'message' => $payload['agendamento_inicio'] ? 'Agendamento da O.S. salvo com sucesso!' : 'Agendamento removido da O.S.',
                    'agendamento_inicio' => $payload['agendamento_inicio'],
                    'agendamento_fim' => $payload['agendamento_fim'],
                    'agendamento_obs' => $payload['agendamento_obs'],
                    'google_url' => $this->buildGoogleUrlForOs($osAtualizada),
                ]));
        }

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode(['success' => false, 'message' => 'Falha ao salvar agendamento.']));
    }

    private function buildGoogleUrlForOs($os)
    {
        if (! $os || empty($os->agendamento_inicio) || empty($os->agendamento_fim)) {
            return '';
        }
        $tsIni = strtotime($os->agendamento_inicio);
        $tsFim = strtotime($os->agendamento_fim);
        $desc = trim("Status: {$os->status}\nTécnico: " . ($os->nome ?? '-') . "\n" . strip_tags(html_entity_decode((string) $os->descricaoProduto)));

        return $this->agenda_model->gerarGoogleTemplateUrl([
            'titulo' => "OS #{$os->idOs} - " . ($os->nomeCliente ?? 'Cliente'),
            'local' => (string) ($os->agendamento_obs ?: 'Atendimento OS #' . $os->idOs),
            'descricao' => $desc,
            'dia_inteiro' => false,
            'data_inicio' => date('Y-m-d', $tsIni),
            'hora_inicio' => date('H:i', $tsIni),
            'data_fim' => date('Y-m-d', $tsFim),
            'hora_fim' => date('H:i', $tsFim),
        ]);
    }

    private function processarAgendamentoPost()
    {
        if ($this->input->post('agendamento_ativo') !== '1') {
            return [
                'agendamento_inicio' => null,
                'agendamento_fim' => null,
                'agendamento_obs' => null,
                'agendamento_concluido' => 0,
                'agendamento_concluido_em' => null,
            ];
        }

        $dIni = $this->agenda_model->normalizarDataSql($this->input->post('agendamento_data_inicio') ?: date('Y-m-d')) ?: date('Y-m-d');
        $dFim = $this->agenda_model->normalizarDataSql($this->input->post('agendamento_data_fim') ?: $dIni) ?: $dIni;
        $hIni = $this->agenda_model->normalizarHoraSql($this->input->post('agendamento_hora_inicio') ?: '09:00');
        $hFim = $this->agenda_model->normalizarHoraSql($this->input->post('agendamento_hora_fim') ?: '10:00');

        $tsIni = strtotime($dIni . ' ' . $hIni);
        $tsFim = strtotime($dFim . ' ' . $hFim);
        if (! $tsFim || $tsFim <= $tsIni) {
            $tsFim = $tsIni + 3600;
        }

        $obs = trim((string) $this->input->post('agendamento_obs'));

        return [
            'agendamento_inicio' => date('Y-m-d H:i:s', $tsIni),
            'agendamento_fim' => date('Y-m-d H:i:s', $tsFim),
            'agendamento_obs' => $obs !== '' ? substr($obs, 0, 255) : null,
            'agendamento_concluido' => 0,
            'agendamento_concluido_em' => null,
        ];
    }

    /**
     * Duplica uma Ordem de Serviço existente (produtos e serviços) permitindo escolher data atual ou original.
     */
    public function copiar()
    {
        if (
            ! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'aOs')
        ) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para copiar Ordens de Serviço.']));
        }

        $id = (int) $this->input->post('id');
        if ($id <= 0) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'O.S. inválida.']));
        }

        $osOrig = $this->db->where('idOs', $id)->limit(1)->get('os')->row();
        if (! $osOrig) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Ordem de Serviço não encontrada.']));
        }

        $usarData = strtolower(trim((string) $this->input->post('usar_data')));
        $copiarObs = $this->input->post('copiar_observacoes') === null ? true : ((string) $this->input->post('copiar_observacoes') === '1');
        $copiarGarantia = $this->input->post('copiar_garantia') === null ? true : ((string) $this->input->post('copiar_garantia') === '1');
        $origIni = trim((string) ($osOrig->dataInicial ?? ''));
        $origFim = trim((string) ($osOrig->dataFinal ?? ''));
        $hoje = date('Y-m-d');

        if ($usarData === 'antiga' && $origIni !== '' && $origIni !== '0000-00-00') {
            $dataInicial = $origIni;
            $dataFinal = ($origFim !== '' && $origFim !== '0000-00-00') ? $origFim : $origIni;
        } else {
            $dataInicial = $hoje;
            $dataFinal = $hoje;
            $tsIniOrig = ($origIni !== '' && $origIni !== '0000-00-00') ? strtotime($origIni) : false;
            $tsFimOrig = ($origFim !== '' && $origFim !== '0000-00-00') ? strtotime($origFim) : false;
            if ($tsIniOrig && $tsFimOrig && $tsFimOrig > $tsIniOrig) {
                $diffDias = (int) round(($tsFimOrig - $tsIniOrig) / 86400);
                if ($diffDias > 0 && $diffDias <= 3650) {
                    $dataFinal = date('Y-m-d', strtotime('+' . $diffDias . ' days', strtotime($hoje)));
                }
            }
        }

        $this->os_model->ensureDescontoItensColumns();
        $this->os_model->ensureModeloAparelhoColumn();
        $this->load->model('produtos_model');

        $prodsOrig = $this->db->where('os_id', $id)->order_by('idProdutos_os', 'ASC')->get('produtos_os')->result() ?: [];
        $servsOrig = $this->db->where('os_id', $id)->order_by('idServicos_os', 'ASC')->get('servicos_os')->result() ?: [];

        $camposOs = array_flip($this->db->list_fields('os'));
        $camposProdOs = array_flip($this->db->list_fields('produtos_os'));
        $camposServOs = array_flip($this->db->list_fields('servicos_os'));

        $usuarioAtual = (int) ($osOrig->usuarios_id ?: $this->session->userdata('id_admin'));
        $novaOsData = [
            'dataInicial' => $dataInicial,
            'dataFinal' => $dataFinal,
            'garantia' => $copiarGarantia ? ($osOrig->garantia ?? null) : null,
            'descricaoProduto' => $osOrig->descricaoProduto ?? null,
            'defeito' => $osOrig->defeito ?? null,
            'status' => 'Aberto',
            'observacoes' => $copiarObs ? ($osOrig->observacoes ?? null) : null,
            'laudoTecnico' => $osOrig->laudoTecnico ?? null,
            'valorTotal' => $osOrig->valorTotal ?? 0,
            'clientes_id' => $osOrig->clientes_id,
            'usuarios_id' => $usuarioAtual > 0 ? $usuarioAtual : 1,
            'lancamento' => null,
            'faturado' => 0,
            'garantias_id' => ($copiarGarantia && ! empty($osOrig->garantias_id)) ? $osOrig->garantias_id : null,
        ];
        foreach (['desconto', 'valor_desconto', 'tipo_desconto', 'modelo_aparelho', 'vendedores_id', 'comissao_tipo', 'comissao_base', 'comissao_valor'] as $colOs) {
            if (isset($camposOs[$colOs]) && property_exists($osOrig, $colOs)) {
                $novaOsData[$colOs] = $osOrig->{$colOs};
            }
        }
        foreach (['agendamento_inicio' => null, 'agendamento_fim' => null, 'agendamento_obs' => null, 'agendamento_concluido' => 0, 'agendamento_concluido_em' => null, 'data_faturamento' => null] as $resetCol => $resetVal) {
            if (isset($camposOs[$resetCol])) {
                $novaOsData[$resetCol] = $resetVal;
            }
        }

        $this->db->trans_start();
        $novoId = (int) $this->os_model->add('os', $novaOsData, true);
        if ($novoId > 0) {
            foreach ($prodsOrig as $po) {
                $prodData = [
                    'quantidade' => $po->quantidade,
                    'preco' => $po->preco,
                    'subTotal' => $po->subTotal,
                    'produtos_id' => $po->produtos_id,
                    'os_id' => $novoId,
                ];
                foreach (['descricao', 'desconto', 'tipo_desconto', 'variacao_id', 'variacao_nome', 'preco_compra'] as $colPo) {
                    if (isset($camposProdOs[$colPo]) && property_exists($po, $colPo)) {
                        $prodData[$colPo] = $po->{$colPo};
                    }
                }
                $this->os_model->add('produtos_os', $prodData);

                if (! empty($this->data['configuration']['control_estoque']) && ! empty($po->produtos_id)) {
                    $this->produtos_model->updateEstoque(
                        (int) $po->produtos_id,
                        (float) $po->quantidade,
                        '-',
                        (int) ($po->variacao_id ?? 0)
                    );
                }
            }

            foreach ($servsOrig as $so) {
                $servData = [
                    'servico' => $so->servico,
                    'quantidade' => $so->quantidade ?? 1,
                    'preco' => $so->preco,
                    'subTotal' => $so->subTotal,
                    'os_id' => $novoId,
                    'servicos_id' => $so->servicos_id,
                ];
                foreach (['desconto', 'tipo_desconto', 'preco_custo'] as $colSo) {
                    if (isset($camposServOs[$colSo]) && property_exists($so, $colSo)) {
                        $servData[$colSo] = $so->{$colSo};
                    }
                }
                $this->os_model->add('servicos_os', $servData);
            }

            $this->os_model->registrarHistoricoStatus($novoId, null, 'Aberto');
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === false || $novoId <= 0) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(500)
                ->set_output(json_encode(['result' => false, 'message' => 'Erro ao copiar Ordem de Serviço.']));
        }

        log_info('Copiou O.S. #' . $id . ' para O.S. #' . $novoId . ' (dataInicial: ' . $dataInicial . ')');
        $this->load->model('vendedores_model');
        $this->vendedores_model->sincronizarObservacaoComissao('os', $novoId, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));
        $this->session->set_flashdata('focus_os_id', $novoId);
        $this->session->set_flashdata('success', 'O.S. #' . $id . ' copiada para a O.S. #' . $novoId . '!');

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode([
                'result' => true,
                'id' => $novoId,
                'redirect' => site_url('os/editar/' . $novoId),
                'message' => 'Ordem de Serviço copiada com sucesso!',
            ]));
    }
}
