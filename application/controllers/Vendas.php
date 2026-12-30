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
class Vendas extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->helper('form');
        $this->load->model('vendas_model');
        $this->data['menuVendas'] = 'Vendas';
    }

    public function index()
    {
        $this->gerenciar();
    }

    public function gerenciar()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'vVenda')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar vendas.');
            redirect(base_url());
        }

        $this->load->library('pagination');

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
            $this->session->set_userdata('filtro_vendas', $savedFilters);
        } else {
            $savedFilters = $this->session->userdata('filtro_vendas') ?: [];
        }

        $statusAtivos = $this->data['configuration']['vendas_status_list_array'] ?? ($this->data['configuration']['os_status_list_array'] ?? MY_Controller::getTodosStatusSistema());
        $statusVeioGet = $this->input->get('status') !== null;
        $pesquisa = $this->input->get('pesquisa') !== null ? $this->input->get('pesquisa') : ($savedFilters['pesquisa'] ?? null);
        $status = $statusVeioGet ? $this->input->get('status') : ($savedFilters['status'] ?? null);
        $de = $this->input->get('data') !== null ? $this->input->get('data') : ($savedFilters['data'] ?? null);
        $ate = $this->input->get('data2') !== null ? $this->input->get('data2') : ($savedFilters['data2'] ?? null);

        if (! $statusVeioGet && $status !== null && trim((string) $status) !== '' && ! in_array((string) $status, $statusAtivos, true)) {
            $status = '';
            $savedFilters['status'] = '';
            $this->session->set_userdata('filtro_vendas', $savedFilters);
        }

        if ($pesquisa !== null) {
            $_GET['pesquisa'] = $pesquisa;
        }
        if ($status !== null) {
            $_GET['status'] = $status;
        }
        if ($de !== null) {
            $_GET['data'] = $de;
        }
        if ($ate !== null) {
            $_GET['data2'] = $ate;
        }

        $focusId = (int) ($this->input->get('focus_id') ?: $this->session->flashdata('focus_venda_id'));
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
        if ($de) {
            $where_array['de'] = $de;
        }
        if ($ate) {
            $where_array['ate'] = $ate;
        }

        $rawSegmentOffset = $this->uri->segment(3);
        $perPage = max(1, (int) ($this->data['configuration']['per_page'] ?? 50));
        $startOffset = (int) $rawSegmentOffset;

        $this->data['configuration']['base_url'] = site_url('vendas/gerenciar/');
        $this->data['configuration']['total_rows'] = $this->vendas_model->countFiltered($where_array);

        if ($pesquisaTrim !== '' || $statusTrim !== '' || $de || $ate) {
            $this->data['configuration']['suffix'] = "?pesquisa={$pesquisa}&status={$status}&data={$de}&data2={$ate}";
            $this->data['configuration']['first_url'] = base_url("index.php/vendas/gerenciar")."?pesquisa={$pesquisa}&status={$status}&data={$de}&data2={$ate}";
        }

        if ($focusId > 0 && ($rawSegmentOffset === null || $rawSegmentOffset === '')) {
            $focusPos = $this->vendas_model->getFocusPosition($focusId, $where_array);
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

        $this->load->model('vendedores_model');
        $this->vendedores_model->ensureSchema();
        $this->data['results'] = $this->vendas_model->get('vendas', '*', $where_array, $perPage, $startOffset);

        $this->data['focus_id'] = $focusId;

        foreach ($this->data['results'] as $key => $venda) {
            $this->data['results'][$key]->totalProdutos = $this->vendas_model->getTotalVendas($venda->idVendas);
        }

        $this->data['view'] = 'vendas/vendas';

        return $this->layout();
    }

    private function getOrCreateConsumidorFinal()
    {
        $cliente = $this->db->select('idClientes, nomeCliente')->where('nomeCliente', 'Consumidor Final')->limit(1)->get('clientes')->row();
        if ($cliente) {
            return [
                'id' => (int) $cliente->idClientes,
                'nome' => html_entity_decode((string) $cliente->nomeCliente, ENT_QUOTES, 'UTF-8'),
            ];
        }

        $dataC = [
            'nomeCliente' => 'Consumidor Final',
            'contato' => 'Consumidor Final',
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

        return [
            'id' => (int) $db->insert_id(),
            'nome' => 'Consumidor Final',
        ];
    }

    public function adicionar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aVenda')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar Vendas.');
            redirect(base_url());
        }

        $this->load->library('form_validation');
        $this->data['custom_error'] = '';

        if ($this->form_validation->run('vendas') == false) {
            $this->data['custom_error'] = (validation_errors() ? true : false);
        } else {
            $dataVenda = $this->input->post('dataVenda');

            try {
                $dataVenda = explode('/', $dataVenda);
                $dataVenda = $dataVenda[2] . '-' . $dataVenda[1] . '-' . $dataVenda[0];
            } catch (Exception $e) {
                $dataVenda = date('Y-m-d');
            }

            $clientes_id = (int) $this->input->post('clientes_id');
            $nomeClienteInput = trim((string) ($this->input->post('cliente') ?? ''));
            if ($clientes_id <= 0) {
                if ($nomeClienteInput === '' || mb_strtolower($nomeClienteInput, 'UTF-8') === 'consumidor final') {
                    $cf = $this->getOrCreateConsumidorFinal();
                    $clientes_id = $cf['id'];
                } else {
                    $cliente = $this->db->where('nomeCliente', $nomeClienteInput)->limit(1)->get('clientes')->row();
                    if ($cliente) {
                        $clientes_id = (int) $cliente->idClientes;
                    } else {
                        $dataC = [
                            'nomeCliente' => $nomeClienteInput,
                            'contato' => $nomeClienteInput,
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
                        $clientes_id = (int) $db->insert_id();
                    }
                }
            }

            $this->load->model('vendedores_model');
            $this->vendedores_model->ensureSchema();
            $vendedorPostId = (int) $this->input->post('vendedores_id');
            $permitirAjusteAdd = ! isset($this->data['configuration']['comissao_ajuste_movimento']) || ! empty($this->data['configuration']['comissao_ajuste_movimento']);
            $abaterLucroAdd = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
            $overrideAdd = $permitirAjusteAdd ? Vendedores_model::extrairOverridePost($this->input->post()) : ['comissao_tipo' => null, 'comissao_base' => null, 'comissao_valor' => null, 'obs_manual' => ''];

            $data = [
                'dataVenda' => $dataVenda,
                'observacoes' => $this->input->post('observacoes'),
                'observacoes_cliente' => $this->input->post('observacoes_cliente'),
                'clientes_id' => $clientes_id,
                'usuarios_id' => $this->input->post('usuarios_id'),
                'vendedores_id' => $vendedorPostId > 0 ? $vendedorPostId : null,
                'comissao_tipo' => $overrideAdd['comissao_tipo'],
                'comissao_base' => $overrideAdd['comissao_base'],
                'comissao_valor' => $overrideAdd['comissao_valor'],
                'faturado' => 0,
                'status' => $this->input->post('status'),
                'garantia' => $this->input->post('garantia')
            ];

            $id = $this->vendas_model->add('vendas', $data, true);

            if (is_numeric($id)) {
                $this->vendedores_model->sincronizarObservacaoComissao('venda', (int) $id, $overrideAdd['obs_manual'], $abaterLucroAdd);
                $this->session->set_flashdata('success', 'Venda iniciada com sucesso, adicione os produtos.');
                log_info('Adicionou uma venda. ID: ' . $id);
                redirect(site_url('vendas/editar/') . $id);
            } else {
                $this->data['custom_error'] = '<div class="form_error"><p>Ocorreu um erro.</p></div>';
            }
        }

        $this->load->model('vendedores_model');
        $this->vendedores_model->ensureSchema();
        $vendedorVinculado = $this->vendedores_model->getByUsuarioId((int) $this->session->userdata('id_admin'));
        $this->data['vendedores_ativos'] = $this->vendedores_model->getAtivos();
        $this->data['vendedor_padrao_id'] = $vendedorVinculado ? (int) $vendedorVinculado->id : 0;
        $this->data['permitir_ajuste_comissao'] = ! isset($this->data['configuration']['comissao_ajuste_movimento']) || ! empty($this->data['configuration']['comissao_ajuste_movimento']);
        $this->data['abater_lucro_comissao'] = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
        $this->data['consumidorFinal'] = $this->getOrCreateConsumidorFinal();
        $this->data['view'] = 'vendas/adicionarVenda';

        return $this->layout();
    }

    public function criarComProduto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aVenda')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'messages' => 'Você não tem permissão para adicionar vendas.']));
        }

        $this->load->model('produtos_model');

        $produtoId = (int) $this->input->post('idProduto');
        $preco = item_parse_decimal($this->input->post('preco'));
        $quantidade = item_parse_decimal($this->input->post('quantidade'));

        if ($produtoId <= 0) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Selecione um produto válido.']));
        }
        if ($preco === null || $preco < 0) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Informe um preço válido.']));
        }
        if ($quantidade === null || $quantidade <= 0) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Informe uma quantidade maior que zero.']));
        }

        $prodObj = $this->produtos_model->getById($produtoId);
        if (! $prodObj) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Produto não encontrado.']));
        }

        $variacaoId = (int) $this->input->post('variacao_id');
        $variacaoNome = trim((string) $this->input->post('variacao_nome'));
        $precoCompraItem = (float) ($prodObj->precoCompra ?? 0);
        $estoqueDisp = (int) ($prodObj->estoque ?? 0);
        $sempreEmEstoque = isset($prodObj->controla_estoque) && (int) $prodObj->controla_estoque === 0;

        if ($variacaoId > 0) {
            $varObj = $this->produtos_model->getVariacaoById($variacaoId);
            if ($varObj && (int) $varObj->produtos_id === $produtoId) {
                $variacaoNome = (string) $varObj->nome;
                if ($varObj->precoCompra !== null && $varObj->precoCompra !== '') {
                    $precoCompraItem = (float) $varObj->precoCompra;
                }
                $sempreEmEstoque = isset($varObj->controla_estoque) && (int) $varObj->controla_estoque === 0;
                $estoqueDisp = (int) ($varObj->estoque ?? 0);
            } else {
                $variacaoId = 0;
                $variacaoNome = '';
            }
        }

        if (! empty($this->data['configuration']['control_estoque']) && ! $sempreEmEstoque && $estoqueDisp < $quantidade) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Você não possui estoque suficiente.']));
        }

        $bruto = round($preco * $quantidade, 2);
        [$descItemCalc, $erroDesconto] = item_calcular_desconto(
            $bruto,
            $this->input->post('tipoDescontoItem'),
            $this->input->post('descontoItem')
        );
        if ($erroDesconto !== null) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => $erroDesconto]));
        }

        $dataVendaRaw = trim((string) $this->input->post('dataVenda'));
        $dataVenda = date('Y-m-d');
        if ($dataVendaRaw !== '') {
            $dt = DateTime::createFromFormat('d/m/Y', $dataVendaRaw);
            if ($dt) {
                $dataVenda = $dt->format('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataVendaRaw)) {
                $dataVenda = $dataVendaRaw;
            }
        }

        $clientes_id = (int) $this->input->post('clientes_id');
        if ($clientes_id > 0) {
            $cliExists = $this->db->select('idClientes')->where('idClientes', $clientes_id)->limit(1)->get('clientes')->row();
            if (! $cliExists) {
                $clientes_id = 0;
            }
        }
        if ($clientes_id <= 0) {
            $nomeCli = trim((string) $this->input->post('cliente'));
            if ($nomeCli !== '' && mb_strtolower($nomeCli, 'UTF-8') !== 'consumidor final') {
                $cliRow = $this->db->select('idClientes')->where('nomeCliente', $nomeCli)->limit(1)->get('clientes')->row();
                if ($cliRow) {
                    $clientes_id = (int) $cliRow->idClientes;
                }
            }
        }
        if ($clientes_id <= 0) {
            $cf = $this->getOrCreateConsumidorFinal();
            $clientes_id = $cf['id'];
        }

        $usuarios_id = (int) $this->input->post('usuarios_id');
        if ($usuarios_id <= 0) {
            $usuarios_id = (int) $this->session->userdata('id_admin');
        }

        $status = trim((string) $this->input->post('status')) ?: 'Aberto';
        $garantia = trim((string) $this->input->post('garantia'));

        $this->vendas_model->ensureDescontoItensColumns();

        $this->db->trans_start();

        $vendaData = [
            'dataVenda' => $dataVenda,
            'observacoes' => (string) $this->input->post('observacoes'),
            'observacoes_cliente' => (string) $this->input->post('observacoes_cliente'),
            'clientes_id' => $clientes_id,
            'usuarios_id' => $usuarios_id,
            'faturado' => 0,
            'status' => $status,
            'garantia' => $garantia,
        ];
        $idVenda = (int) $this->vendas_model->add('vendas', $vendaData, true);

        if ($idVenda > 0) {
            $itemData = [
                'quantidade' => $quantidade,
                'subTotal' => $descItemCalc['subTotal'],
                'desconto' => $descItemCalc['desconto'],
                'tipo_desconto' => $descItemCalc['tipo_desconto'],
                'produtos_id' => $produtoId,
                'preco' => $preco,
                'vendas_id' => $idVenda,
                'variacao_id' => $variacaoId > 0 ? $variacaoId : null,
                'variacao_nome' => $variacaoNome !== '' ? mb_substr($variacaoNome, 0, 120) : null,
                'preco_compra' => $precoCompraItem,
            ];
            $this->vendas_model->add('itens_de_vendas', $itemData);

            if (! empty($this->data['configuration']['control_estoque']) && strtolower($status) !== 'cancelado') {
                $this->produtos_model->updateEstoque($produtoId, $quantidade, '-', $variacaoId);
            }
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === false || $idVenda <= 0) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Erro ao iniciar venda com produto.']));
        }

        log_info('Adicionou uma venda direta com produto. ID: ' . $idVenda);

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => true,
            'idVendas' => $idVenda,
            'redirect' => site_url('vendas/editar/' . $idVenda),
        ]));
    }

    public function adicionar_rapido()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aVenda')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar Vendas.');
            redirect(base_url());
        }

        $cf = $this->getOrCreateConsumidorFinal();
        $clientes_id = $cf['id'];

        $data = [
            'dataVenda' => date('Y-m-d'),
            'observacoes' => '',
            'observacoes_cliente' => '',
            'clientes_id' => $clientes_id,
            'usuarios_id' => $this->session->userdata('id_admin'),
            'faturado' => 0,
            'status' => 'Aberto',
            'garantia' => ''
        ];

        $id = $this->vendas_model->add('vendas', $data, true);

        if (is_numeric($id)) {
            log_info('Adicionou uma venda rápida (F2). ID: ' . $id);
            redirect(site_url('vendas/editar/') . $id);
        } else {
            $this->session->set_flashdata('error', 'Ocorreu um erro ao criar venda rápida.');
            redirect(base_url('index.php/vendas'));
        }
    }

    public function editar()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para editar vendas');
            redirect(base_url());
        }

        $this->load->library('form_validation');
        $this->data['custom_error'] = '';

        $this->data['editavel'] = $this->vendas_model->isEditable($this->input->post('idVendas'));
        if (! $this->data['editavel']) {
            $this->session->set_flashdata('error', 'Essa Venda já tem seu status Faturada e não pode ser alterado e nem suas informações atualizadas. Por favor abrir uma nova Venda.');

            redirect(site_url('vendas'));
        }

        if ($this->form_validation->run('vendas') == false) {
            $this->data['custom_error'] = (validation_errors() ? '<div class="form_error">' . validation_errors() . '</div>' : false);
        } else {
            $dataVenda = $this->input->post('dataVenda');

            try {
                $dataVenda = explode('/', $dataVenda);
                $dataVenda = $dataVenda[2] . '-' . $dataVenda[1] . '-' . $dataVenda[0];
            } catch (Exception $e) {
                $dataVenda = date('Y/m/d');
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

            $this->load->model('vendedores_model');
            $this->vendedores_model->ensureSchema();
            $vendedorPostEdit = (int) $this->input->post('vendedores_id');
            $permitirAjusteEdit = ! isset($this->data['configuration']['comissao_ajuste_movimento']) || ! empty($this->data['configuration']['comissao_ajuste_movimento']);
            $abaterLucroEdit = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
            $overrideEdit = $permitirAjusteEdit ? Vendedores_model::extrairOverridePost($this->input->post()) : null;

            $data = [
                'dataVenda' => $dataVenda,
                'observacoes' => $this->input->post('observacoes'),
                'observacoes_cliente' => $this->input->post('observacoes_cliente'),
                'usuarios_id' => $this->input->post('usuarios_id'),
                'vendedores_id' => $vendedorPostEdit > 0 ? $vendedorPostEdit : null,
                'clientes_id' => $clientes_id,
                'status' => $this->input->post('status'),
                'garantia' => $this->input->post('garantia')
            ];
            if ($overrideEdit !== null && $this->input->post('comissao_personalizada') !== null) {
                $data['comissao_tipo'] = $overrideEdit['comissao_tipo'];
                $data['comissao_base'] = $overrideEdit['comissao_base'];
                $data['comissao_valor'] = $overrideEdit['comissao_valor'];
            }

            $venda = $this->vendas_model->getById($this->input->post('idVendas'));

            if ($venda && strtolower($venda->status) == 'cancelado' && strtolower($data['status']) == 'cancelado') {
                $changedMainFields = (
                    (string) $venda->clientes_id !== (string) $data['clientes_id'] ||
                    (string) $venda->usuarios_id !== (string) $data['usuarios_id'] ||
                    date('Y-m-d', strtotime($venda->dataVenda)) !== date('Y-m-d', strtotime($data['dataVenda'])) ||
                    (string) $venda->garantia !== (string) $data['garantia'] ||
                    (string) $venda->observacoes !== (string) $data['observacoes'] ||
                    (string) $venda->observacoes_cliente !== (string) $data['observacoes_cliente']
                );
                if ($changedMainFields) {
                    $data['status'] = 'Aberto';
                }
            }

            $cancelarLancamentos = false;
            $cancelamentoDestino = trim((string) $this->input->post('cancelamento_destino'));
            $cancelamentoAbater = (string) $this->input->post('cancelamento_abater_debitos') === '1';
            $msgSucesso = 'Venda salva com sucesso!';

            if (strtolower($data['status']) == 'faturado' && (int) $venda->faturado !== 1) {
                $data['status'] = $venda->status;
                $abrirModalFaturar = true;
            }

            $editId = (int) $this->input->post('idVendas');
            $this->db->trans_start();

            if (strtolower($data['status']) == 'cancelado' && strtolower($venda->status) != 'cancelado') {
                if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cancelarVenda')) {
                    $this->db->trans_rollback();
                    $this->session->set_flashdata('error', 'Você não tem permissão para cancelar vendas.');
                    redirect(site_url('vendas/editar/' . $editId));
                    return;
                }
                $this->devolucaoEstoque($editId);

                $data['faturado'] = 0;
                $data['lancamentos_id'] = null;
                $cancelarLancamentos = true;
            }

            if (strtolower($venda->status) == 'cancelado' && strtolower($data['status']) != 'cancelado') {
                $this->debitarEstoque($editId);
            }

            $editOk = $this->vendas_model->edit('vendas', $data, 'idVendas', $editId);

            if ($editOk && $cancelarLancamentos) {
                $this->load->model('cliente_saldo_model');
                $destinoFinal = in_array($cancelamentoDestino, ['devolucao', 'credito'], true) ? $cancelamentoDestino : 'devolucao';
                $procCancel = $this->cliente_saldo_model->processarCancelamentoPago(
                    'venda',
                    $editId,
                    $venda,
                    $destinoFinal,
                    $cancelamentoAbater,
                    (int) $this->session->userdata('id_admin')
                );
                if (($procCancel['destino'] ?? '') !== 'sem_pagamento' || ($procCancel['sobra_despesa_paga'] ?? 0) > 0.004) {
                    $msgSucesso = Cliente_saldo_model::formatarMensagemCancelamento('Venda Nº ' . $editId, $procCancel);
                }
            }

            $this->db->trans_complete();

            if ($editOk && $this->db->trans_status() !== false) {
                $obsManEdit = ($overrideEdit !== null) ? $overrideEdit['obs_manual'] : null;
                $this->vendedores_model->sincronizarObservacaoComissao('venda', $editId, $obsManEdit, $abaterLucroEdit);
                $this->vendedores_model->sincronizarCarteiraDocumento('venda', $editId, true);
                $this->session->set_flashdata('focus_venda_id', $editId);
                $this->session->set_flashdata('success', $msgSucesso);
                log_info('Alterou uma venda. ID: ' . $editId);
                if (! empty($abrirModalFaturar)) {
                    $this->session->set_flashdata('success', 'Venda salva! Confirme os dados de pagamento para concluir o faturamento.');
                    redirect(site_url('vendas/editar/' . $editId . '?faturar=1'));
                }
                $this->session->set_flashdata('active_tab', 'tab1');
                redirect(site_url('vendas/editar/' . $editId));
            } else {
                $this->data['custom_error'] = '<div class="form_error"><p>Ocorreu um erro</p></div>';
            }
        }

        $this->load->model('vendedores_model');
        $this->vendedores_model->ensureSchema();
        $abaterLucroView = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
        $this->data['vendedores_ativos'] = $this->vendedores_model->getAtivos();
        $this->data['permitir_ajuste_comissao'] = ! isset($this->data['configuration']['comissao_ajuste_movimento']) || ! empty($this->data['configuration']['comissao_ajuste_movimento']);
        $this->data['abater_lucro_comissao'] = $abaterLucroView;
        $this->data['resumo_comissao'] = $this->vendedores_model->calcularResumoMovimento('venda', (int) $this->uri->segment(3), $abaterLucroView);
        $this->data['result'] = $this->vendas_model->getById($this->uri->segment(3));
        $this->data['produtos'] = $this->vendas_model->getProdutos($this->uri->segment(3));
        $this->data['view'] = 'vendas/editarVenda';

        return $this->layout();
    }

    public function dadosCancelamento($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'cancelarVenda')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para cancelar vendas.']));
        }

        $idVendas = (int) $id;
        $venda = $this->vendas_model->getById($idVendas);
        if (! $venda) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Venda não encontrada.']));
        }

        $this->load->model('cliente_saldo_model');
        $resumo = $this->cliente_saldo_model->getResumoCancelamento('venda', $idVendas, $venda);

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode(['result' => true] + $resumo));
    }

    public function atualizar_status()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda')) {
            echo json_encode(['result' => false, 'message' => 'Você não tem permissão para editar vendas']);
            return;
        }

        $idVendas = (int) $this->input->post('id');
        $status = $this->input->post('status');

        $venda = $this->vendas_model->getById($idVendas);
        if (!$venda) {
            echo json_encode(['result' => false, 'message' => 'Venda não encontrada']);
            return;
        }

        $data = ['status' => $status];
        $cancelarLancamentos = false;

        if (strtolower($status) == 'faturado' && (int) $venda->faturado !== 1) {
            $origem = trim((string) $this->input->post('origem'));
            $destUrl = $origem === 'visualizar'
                ? site_url('vendas/visualizar/' . $idVendas . '?faturar=1')
                : site_url('vendas/editar/' . $idVendas . '?faturar=1');
            echo json_encode([
                'result' => false,
                'redirect' => $destUrl,
                'abrir_faturar' => ($origem === 'visualizar'),
                'message' => 'Redirecionando para o faturamento da venda...',
            ]);
            return;
        }

        $destino = trim((string) $this->input->post('cancelamento_destino'));
        $abaterDebitos = (string) $this->input->post('cancelamento_abater_debitos') === '1';
        $msgSucesso = 'Status da venda atualizado com sucesso!';

        if (strtolower($status) == 'cancelado' && strtolower($venda->status) != 'cancelado') {
            if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cancelarVenda')) {
                echo json_encode(['result' => false, 'message' => 'Você não tem permissão para cancelar vendas.']);
                return;
            }
            $this->load->model('cliente_saldo_model');
            $resumoCancel = $this->cliente_saldo_model->getResumoCancelamento('venda', $idVendas, $venda);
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
            $this->devolucaoEstoque($idVendas);
            $data['faturado'] = 0;
            $data['lancamentos_id'] = null;
        } elseif (strtolower($venda->status) == 'cancelado' && strtolower($status) != 'cancelado') {
            $this->debitarEstoque($idVendas);
        }

        $okEdit = $this->vendas_model->edit('vendas', $data, 'idVendas', $idVendas);
        if ($okEdit && $cancelarLancamentos) {
            $this->load->model('cliente_saldo_model');
            $procCancel = $this->cliente_saldo_model->processarCancelamentoPago(
                'venda',
                $idVendas,
                $venda,
                $destino ?: 'devolucao',
                $abaterDebitos,
                (int) $this->session->userdata('id_admin')
            );
            if (($procCancel['destino'] ?? '') !== 'sem_pagamento' || ($procCancel['sobra_despesa_paga'] ?? 0) > 0.004) {
                $msgSucesso = Cliente_saldo_model::formatarMensagemCancelamento('Venda Nº ' . $idVendas, $procCancel);
            }
        }

        $this->db->trans_complete();

        if ($okEdit && $this->db->trans_status() !== false) {
            $this->load->model('vendedores_model');
            $this->vendedores_model->sincronizarCarteiraDocumento('venda', (int) $idVendas, true);
            $this->session->set_flashdata('focus_venda_id', (int) $idVendas);
            $this->session->set_flashdata('success', $msgSucesso);
            log_info('Alterou o status da Venda de forma rápida. ID: ' . $idVendas . ' para o status: ' . $status);
            echo json_encode(['result' => true, 'message' => $msgSucesso]);
        } else {
            echo json_encode(['result' => false, 'message' => 'Erro ao atualizar status da Venda']);
        }
    }

    public function visualizar()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vVenda')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar vendas.');
            redirect(base_url());
        }

        $vendaIdVis = (int) $this->uri->segment(3);
        $this->data['custom_error'] = '';
        $this->load->model('mapos_model');
        $this->load->model('vendedores_model');
        $this->load->library('Faturamento_lib');
        $this->vendedores_model->ensureSchema();
        Faturamento_lib::ensureMaquininhaSchema($this->db);

        $this->data['result'] = $this->vendas_model->getById($vendaIdVis);
        if (! $this->data['result']) {
            $this->session->set_flashdata('error', 'Venda não encontrada.');
            redirect(site_url('vendas'));
        }

        $abaterLucroVis = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
        $this->data['abater_lucro_comissao'] = $abaterLucroVis;
        $this->data['resumo_comissao'] = $this->vendedores_model->calcularResumoMovimento('venda', $vendaIdVis, $abaterLucroVis);
        $zapRaw = preg_replace('/\D/', '', (string) (! empty($this->data['result']->celular) ? $this->data['result']->celular : ($this->data['result']->telefone ?? '')));
        if (strlen($zapRaw) >= 12 && substr($zapRaw, 0, 2) === '55') {
            $zapRaw = substr($zapRaw, 2);
        }
        $this->data['zapnumber'] = $zapRaw;
        $this->data['produtos'] = $this->vendas_model->getProdutos($vendaIdVis);
        $this->data['itens_cancelados'] = $this->vendas_model->getItensCancelados($vendaIdVis);
        $this->data['lancamentos_venda'] = $this->db->table_exists('lancamentos')
            ? $this->db
                ->where('vendas_id', $vendaIdVis)
                ->order_by('tipo', 'DESC')
                ->order_by('data_vencimento', 'ASC')
                ->order_by('idLancamentos', 'ASC')
                ->get('lancamentos')
                ->result()
            : [];
        $statusListCfg = $this->data['configuration']['vendas_status_list_array'] ?? [];
        if (empty($statusListCfg) || ! is_array($statusListCfg)) {
            $statusListCfg = ['Aberto', 'Orçamento', 'Em Andamento', 'Faturado', 'Finalizado', 'Cancelado'];
        }
        $this->data['vendas_status_list'] = $statusListCfg;
        $totalVendaBruto = 0.0;
        if (! empty($this->data['produtos'])) {
            foreach ($this->data['produtos'] as $prodItem) {
                $totalVendaBruto += item_valor_liquido($prodItem);
            }
        }
        $this->data['total_venda_bruto'] = round($totalVendaBruto, 2);
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        $this->data['qrCode'] = $this->vendas_model->getQrCode(
            $this->uri->segment(3),
            $this->data['configuration']['pix_key'],
            $this->data['emitente']
        );
        $this->data['pixCopiaECola'] = $this->vendas_model->getPixCode(
            $this->uri->segment(3),
            $this->data['configuration']['pix_key'],
            $this->data['emitente']
        );
        $this->data['chaveFormatada'] = $this->formatarChave($this->data['configuration']['pix_key']);
        $this->data['modalGerarPagamento'] = $this->load->view(
            'cobrancas/modalGerarPagamento',
            [
                'id' => $this->uri->segment(3),
                'tipo' => 'venda',
            ],
            true
        );

        $this->data['view'] = 'vendas/visualizarVenda';

        return $this->layout();
    }

    public function imprimir()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vVenda')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar vendas.');
            redirect(base_url());
        }

        $this->data['custom_error'] = '';
        $this->load->model('mapos_model');
        $this->data['result'] = $this->vendas_model->getById($this->uri->segment(3));
        $zapRaw = preg_replace('/\D/', '', (string) (! empty($this->data['result']->celular) ? $this->data['result']->celular : ($this->data['result']->telefone ?? '')));
        if (strlen($zapRaw) >= 12 && substr($zapRaw, 0, 2) === '55') {
            $zapRaw = substr($zapRaw, 2);
        }
        $this->data['zapnumber'] = $zapRaw;
        $this->data['produtos'] = $this->vendas_model->getProdutos($this->uri->segment(3));
        $this->data['itens_cancelados'] = $this->vendas_model->getItensCancelados($this->uri->segment(3));
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        $this->data['qrCode'] = $this->vendas_model->getQrCode(
            $this->uri->segment(3),
            $this->data['configuration']['pix_key'],
            $this->data['emitente']
        );
        $this->data['pixCopiaECola'] = $this->vendas_model->getPixCode(
            $this->uri->segment(3),
            $this->data['configuration']['pix_key'],
            $this->data['emitente']
        );
        $this->data['chaveFormatada'] = $this->formatarChave($this->data['configuration']['pix_key']);

        $this->load->view('vendas/imprimirVenda', $this->data);
    }

    public function imprimirTermica()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vVenda')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar vendas.');
            redirect(base_url());
        }

        $this->data['custom_error'] = '';
        $this->load->model('mapos_model');
        $this->data['result'] = $this->vendas_model->getById($this->uri->segment(3));
        $zapRaw = preg_replace('/\D/', '', (string) (! empty($this->data['result']->celular) ? $this->data['result']->celular : ($this->data['result']->telefone ?? '')));
        if (strlen($zapRaw) >= 12 && substr($zapRaw, 0, 2) === '55') {
            $zapRaw = substr($zapRaw, 2);
        }
        $this->data['zapnumber'] = $zapRaw;
        $this->data['produtos'] = $this->vendas_model->getProdutos($this->uri->segment(3));
        $this->data['itens_cancelados'] = $this->vendas_model->getItensCancelados($this->uri->segment(3));
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        $this->data['qrCode'] = $this->vendas_model->getQrCode(
            $this->uri->segment(3),
            $this->data['configuration']['pix_key'],
            $this->data['emitente']
        );
        $this->data['pixCopiaECola'] = $this->vendas_model->getPixCode(
            $this->uri->segment(3),
            $this->data['configuration']['pix_key'],
            $this->data['emitente']
        );
        
        $this->data['chaveFormatada'] = $this->formatarChave($this->data['configuration']['pix_key']);

        $this->load->view('vendas/imprimirVendaTermica', $this->data);
    }

    public function imprimirVendaOrcamento()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vVenda')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar vendas.');
            redirect(base_url());
        }

        $this->data['custom_error'] = '';
        $this->load->model('mapos_model');
        $this->data['result'] = $this->vendas_model->getById($this->uri->segment(3));
        $zapRaw = preg_replace('/\D/', '', (string) (! empty($this->data['result']->celular) ? $this->data['result']->celular : ($this->data['result']->telefone ?? '')));
        if (strlen($zapRaw) >= 12 && substr($zapRaw, 0, 2) === '55') {
            $zapRaw = substr($zapRaw, 2);
        }
        $this->data['zapnumber'] = $zapRaw;
        $this->data['produtos'] = $this->vendas_model->getProdutos($this->uri->segment(3));
        $this->data['itens_cancelados'] = $this->vendas_model->getItensCancelados($this->uri->segment(3));
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        $this->data['qrCode'] = $this->vendas_model->getQrCode(
            $this->uri->segment(3),
            $this->data['configuration']['pix_key'],
            $this->data['emitente']
        );
        $this->data['pixCopiaECola'] = $this->vendas_model->getPixCode(
            $this->uri->segment(3),
            $this->data['configuration']['pix_key'],
            $this->data['emitente']
        );
        
        $this->data['chaveFormatada'] = $this->formatarChave($this->data['configuration']['pix_key']);
        $this->load->view('vendas/imprimirVendaOrcamento', $this->data);
    }

    private function devolucaoEstoque($id)
    {
        if ($produtos = $this->vendas_model->getProdutos($id)) {
            $this->load->model('produtos_model');
            if ($this->data['configuration']['control_estoque']) {
                $vendaDoc = $this->vendas_model->getById($id);
                $refCli = ($vendaDoc && ! empty($vendaDoc->nomeCliente)) ? (string) $vendaDoc->nomeCliente : 'Consumidor Final';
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
                            'venda',
                            (int) $id,
                            $refCli
                        );
                    }
                    log_info('ESTOQUE: Produto id ' . $p->produtos_id . ' voltou ao estoque. Quantidade: ' . $p->quantidade . '. Motivo: Cancelamento/Exclusão da Venda');
                }
            }
        }
    }

    private function debitarEstoque($id)
    {
        if ($produtos = $this->vendas_model->getProdutos($id)) {
            $this->load->model('produtos_model');
            if ($this->data['configuration']['control_estoque']) {
                $vendaDoc = $this->vendas_model->getById($id);
                $refCli = ($vendaDoc && ! empty($vendaDoc->nomeCliente)) ? (string) $vendaDoc->nomeCliente : 'Consumidor Final';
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
                            'Reabertura da venda',
                            $usuarioNome,
                            $varId > 0 ? $varId : null,
                            $p->variacao_nome ?? null,
                            'venda',
                            (int) $id,
                            $refCli
                        );
                    }
                    log_info('ESTOQUE: Produto id ' . $p->produtos_id . ' baixa do estoque. Quantidade: ' . $p->quantidade . '. Motivo: Mudou status que já estava Cancelado para outro na Venda');
                }
            }
        }
    }

    public function excluir()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'dVenda')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir vendas');
            redirect(base_url());
        }

        $this->load->model('vendas_model');

        $id = $this->input->post('id');

        $editavel = $this->vendas_model->isEditable($id);
        if (! $editavel) {
            $this->session->set_flashdata('error', 'Erro ao tentar excluir. Venda já faturada');
            redirect(site_url('vendas/gerenciar/'));
        }

        $venda = $this->vendas_model->getByIdCobrancas($id);
        if ($venda == null) {
            $venda = $this->vendas_model->getById($id);
            if ($venda == null) {
                $this->session->set_flashdata('error', 'Erro ao tentar excluir venda.');
                redirect(site_url('vendas/gerenciar/'));
            }
        }

        if (isset($venda->idCobranca) != null) {
            if ($venda->status == 'canceled') {
                $this->vendas_model->delete('cobrancas', 'vendas_id', $id);
            } else {
                $this->session->set_flashdata('error', 'Existe uma cobrança associada a esta venda, deve cancelar e/ou excluir a cobrança primeiro!');
                redirect(site_url('vendas/gerenciar/'));
            }
        }

        $this->db->trans_start();

        $vendaStockRefund = $this->vendas_model->getById($id);
        if ($vendaStockRefund && strtolower($vendaStockRefund->status) != 'cancelado') {
            $this->devolucaoEstoque($id);
        }

        $this->vendas_model->delete('itens_de_vendas', 'vendas_id', $id);
        $this->vendas_model->delete('vendas', 'idVendas', $id);

        $this->load->model('cliente_saldo_model');
        $this->cliente_saldo_model->removerLancamentosDocumento('venda', $id, $venda, false);

        $this->db->trans_complete();

        $this->load->model('vendedores_model');
        $this->vendedores_model->sincronizarCarteiraDocumento('venda', (int) $id, true);

        log_info('Removeu uma venda. ID: ' . $id);

        $this->session->set_flashdata('success', 'Venda excluída com sucesso!');
        redirect(site_url('vendas/gerenciar/'));
    }

    public function autoCompleteProduto()
    {
        if (isset($_GET['term'])) {
            $q = strtolower($_GET['term']);
            $this->vendas_model->autoCompleteProduto($q);
        }
    }

    public function autoCompleteCliente()
    {
        if (isset($_GET['term'])) {
            $q = strtolower($_GET['term']);
            $this->vendas_model->autoCompleteCliente($q);
        }
    }

    public function autoCompleteUsuario()
    {
        if (isset($_GET['term'])) {
            $q = strtolower($_GET['term']);
            $this->vendas_model->autoCompleteUsuario($q);
        }
    }

    public function adicionarProduto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Você não tem permissão para editar vendas.']));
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
        $this->form_validation->set_rules('quantidade', 'Quantidade', 'trim|required');
        $this->form_validation->set_rules('idProduto', 'Produto', 'trim|required');
        $this->form_validation->set_rules('idVendasProduto', 'Vendas', 'trim|required');

        $idVenda = $this->input->post('idVendasProduto');
        $editavel = $this->vendas_model->isEditable($idVenda);
        if (!$editavel) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'messages' => '<br /><br /> <strong>Motivo:</strong> Venda já faturada']));
        }

        if ($this->form_validation->run() == false) {
            $errMsg = trim(strip_tags(validation_errors()));
            if (empty($_POST['idProduto'])) {
                $errMsg = 'Selecione um produto válido na lista de sugestões.';
            }
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => $errMsg ?: 'Verifique os dados do produto.']));
        } else {
            $this->vendas_model->ensureDescontoItensColumns();
            $this->load->model('produtos_model');
            $this->produtos_model->ensureColumns();
            $preco = item_parse_decimal($this->input->post('preco'));
            if ($preco === null) {
                return $this->output
                    ->set_content_type('application/json')
                    ->set_output(json_encode(['result' => false, 'messages' => 'Informe um preço válido.']));
            }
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

            $data = [
                'quantidade' => $quantidade,
                'subTotal' => $subtotal,
                'desconto' => $descItemCalc['desconto'],
                'tipo_desconto' => $descItemCalc['tipo_desconto'],
                'produtos_id' => $produto,
                'preco' => $preco,
                'vendas_id' => $idVenda,
                'variacao_id' => $variacaoId > 0 ? $variacaoId : null,
                'variacao_nome' => $variacaoNome !== '' ? mb_substr($variacaoNome, 0, 120) : null,
                'preco_compra' => $precoCompraItem,
            ];

            $venda = $this->vendas_model->getById($idVenda);
            if (! $venda) {
                return $this->output
                    ->set_content_type('application/json')
                    ->set_status_header(422)
                    ->set_output(json_encode(['result' => false, 'messages' => 'Venda #' . (int) $idVenda . ' não encontrada nesta unidade. Recarregue a página e tente novamente.']));
            }

            if ($this->vendas_model->add('itens_de_vendas', $data) == true) {

                if ($venda && strtolower($venda->status) == 'cancelado') {
                    $this->debitarEstoque($idVenda);
                    $this->db->set('status', 'Aberto');
                } elseif ($this->data['configuration']['control_estoque']) {
                    $this->produtos_model->updateEstoque($produto, $quantidade, '-', $variacaoId);
                }

                // Atualiza o desconto da venda
                $this->db->set('desconto', 0.00);
                $this->db->set('valor_desconto', 0.00);
                $this->db->set('tipo_desconto', null);
                $this->db->where('idVendas', $idVenda);
                $this->db->update('vendas');

                $this->load->model('vendedores_model');
                $this->vendedores_model->sincronizarObservacaoComissao('venda', (int) $idVenda, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));

                // Registra a ação nos logs com o ID da venda
                log_info('Adicionou produto à venda com ID: ' . $idVenda);

                echo json_encode(['result' => true]);
            } else {
                echo json_encode(['result' => false]);
            }
        }
    }

    public function excluirProduto()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'messages' => 'Você não tem permissão para editar Vendas.']));
        }

        $this->load->library('form_validation');
        $this->form_validation->set_rules('idProduto', 'Produto', 'trim|required');
        $this->form_validation->set_rules('idVendas', 'Venda', 'trim|required');
        $this->form_validation->set_rules('quantidade', 'Quantidade', 'trim|required');
        $this->form_validation->set_rules('produto', 'Produto', 'trim|required');

        if ($this->form_validation->run() == false) {
            echo json_encode(['result' => false, 'messages' => 'Dados inválidos']);
            return;
        }

        $idProduto = $this->input->post('idProduto');
        $idVendas = $this->input->post('idVendas');
        $quantidade = $this->input->post('quantidade');
        $produto = $this->input->post('produto');

        $editavel = $this->vendas_model->isEditable($idVendas);
        if (!$editavel) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'messages' => '<br /><br /> <strong>Motivo:</strong> Venda já faturada']));
        }

        $venda = $this->vendas_model->getById($idVendas);

        $itemVenda = $this->db->select('variacao_id, variacao_nome')->where('idItens', $idProduto)->limit(1)->get('itens_de_vendas')->row();
        $variacaoIdVenda = $itemVenda && isset($itemVenda->variacao_id) ? (int) $itemVenda->variacao_id : 0;
        $variacaoNomeVenda = $itemVenda && isset($itemVenda->variacao_nome) ? (string) $itemVenda->variacao_nome : null;

        $this->db->trans_start();

        $this->vendas_model->delete('itens_de_vendas', 'idItens', $idProduto);

        if ($venda && strtolower($venda->status) == 'cancelado') {
            $this->debitarEstoque($idVendas);
            $this->db->set('status', 'Aberto');
        } elseif ($this->data['configuration']['control_estoque']) {
            $this->load->model('produtos_model');
            $estAntes = $this->produtos_model->getEstoqueAtualItem($produto, $variacaoIdVenda);
            $this->produtos_model->updateEstoque($produto, $quantidade, '+', $variacaoIdVenda);
            $estDepois = $this->produtos_model->getEstoqueAtualItem($produto, $variacaoIdVenda);
            if ($estDepois !== $estAntes) {
                $this->produtos_model->registrarMovimentacaoEstoque(
                    $produto,
                    'entrada',
                    (int) round((float) $quantidade),
                    $estAntes,
                    $estDepois,
                    'Produto removido',
                    (string) ($this->session->userdata('nome_admin') ?: ''),
                    $variacaoIdVenda > 0 ? $variacaoIdVenda : null,
                    $variacaoNomeVenda,
                    'venda',
                    (int) $idVendas,
                    ($venda && ! empty($venda->nomeCliente)) ? (string) $venda->nomeCliente : 'Consumidor Final'
                );
            }
        }

        $this->db->set('desconto', 0.00);
        $this->db->set('valor_desconto', 0.00);
        $this->db->set('tipo_desconto', null);
        $this->db->where('idVendas', $idVendas);
        $this->db->update('vendas');

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            echo json_encode(['result' => false, 'messages' => 'Erro ao excluir o produto']);
        } else {
            $this->db->trans_complete();
            $this->load->model('vendedores_model');
            $this->vendedores_model->sincronizarObservacaoComissao('venda', (int) $idVendas, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));
            log_info('Removeu produto da venda. ID da Venda: ' . $idVendas . ', ID do Produto: ' . $idProduto);
            echo json_encode(['result' => true, 'messages' => 'Produto removido com sucesso']);
        }
    }

    public function adicionarDesconto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda')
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
            $idVendas = $this->input->post('idVendas');
            $tipoDescPost = (string) $this->input->post('tipoDesconto');
            $descRawPost = trim((string) $this->input->post('desconto'));
            $descNumPost = (float) (strpos($descRawPost, ',') !== false ? str_replace(['.', ','], ['', '.'], $descRawPost) : $descRawPost);
            if ($descNumPost > 0) {
                $pctEfetivoVenda = $descNumPost;
                if ($tipoDescPost !== 'porcento') {
                    $itensVendaRow = $this->db->select_sum('subTotal')->where('vendas_id', (int) $idVendas)->get('itens_de_vendas')->row();
                    $brutoVenda = (float) ($itensVendaRow->subTotal ?? 0);
                    $pctEfetivoVenda = $brutoVenda > 0 ? ($descNumPost / $brutoVenda) * 100 : 0.0;
                }
                if ($erroLimVenda = $this->permission->validarLimiteDesconto($pctEfetivoVenda)) {
                    return $this->output
                        ->set_content_type('application/json')
                        ->set_status_header(403)
                        ->set_output(json_encode(['result' => false, 'messages' => $erroLimVenda]));
                }
            }
            $data = [
                'desconto' => $this->input->post('desconto'),
                'tipo_desconto' => $tipoDescPost,
                'valor_desconto' => $this->input->post('resultado'),
            ];
            $editavel = $this->vendas_model->isEditable($idVendas);
            if (! $editavel) {
                return $this->output
                    ->set_content_type('application/json')
                    ->set_status_header(400)
                    ->set_output(json_encode(['result' => false, 'messages', 'Desconto não pode ser adiciona. Venda não ja Faturada/Cancelada']));
            }
            if ($this->vendas_model->edit('vendas', $data, 'idVendas', $idVendas) == true) {
                $this->load->model('vendedores_model');
                $this->vendedores_model->sincronizarObservacaoComissao('venda', (int) $idVendas, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));
                $this->vendedores_model->sincronizarCarteiraDocumento('venda', (int) $idVendas, true);
                log_info('Adicionou um desconto na Venda. ID: ' . $idVendas);

                return $this->output
                    ->set_content_type('application/json')
                    ->set_status_header(201)
                    ->set_output(json_encode(['result' => true, 'messages' => 'Desconto adicionado com sucesso!']));
            } else {
                log_info('Ocorreu um erro ao tentar adiciona desconto a Venda: ' . $idVendas);

                return $this->output
                    ->set_content_type('application/json')
                    ->set_status_header(400)
                    ->set_output(json_encode(['result' => false, 'messages', 'Ocorreu um erro ao tentar adiciona desconto a Venda.']));
            }
        }

        return $this->output
            ->set_content_type('application/json')
            ->set_status_header(400)
            ->set_output(json_encode(['result' => false, 'messages', 'Ocorreu um erro ao tentar adiciona desconto a OS.']));
    }

    public function descontoProduto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'darDesconto')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'messages' => 'Você não tem permissão para editar vendas.']));
        }

        $idVendas = (int) $this->input->post('idVendas');
        $idItem = (int) $this->input->post('idItem');
        if ($idVendas <= 0 || $idItem <= 0) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Item ou venda inválida.']));
        }

        if (! $this->vendas_model->isEditable($idVendas)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Venda já faturada ou não editável.']));
        }

        $this->vendas_model->ensureDescontoItensColumns();

        $item = $this->db->select('itens_de_vendas.*, produtos.precoVenda')
            ->from('itens_de_vendas')
            ->join('produtos', 'produtos.idProdutos = itens_de_vendas.produtos_id', 'left')
            ->where('itens_de_vendas.idItens', $idItem)
            ->where('itens_de_vendas.vendas_id', $idVendas)
            ->limit(1)
            ->get()
            ->row();

        if (! $item) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Item não encontrado nesta venda.']));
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
        $pctItemVenda = $bruto > 0 ? (($bruto - (float) $descItemCalc['subTotal']) / $bruto) * 100 : 0.0;
        if ($erroLimItemVenda = $this->permission->validarLimiteDesconto($pctItemVenda)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'messages' => $erroLimItemVenda]));
        }

        $updateData = [
            'desconto' => $descItemCalc['desconto'],
            'tipo_desconto' => $descItemCalc['tipo_desconto'],
            'subTotal' => $descItemCalc['subTotal'],
        ];

        if (! $this->vendas_model->edit('itens_de_vendas', $updateData, 'idItens', $idItem)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Erro ao atualizar desconto do item.']));
        }

        $this->db->set('desconto', 0.00);
        $this->db->set('valor_desconto', 0.00);
        $this->db->set('tipo_desconto', null);
        $this->db->where('idVendas', $idVendas);
        $this->db->update('vendas');

        $this->load->model('vendedores_model');
        $this->vendedores_model->sincronizarObservacaoComissao('venda', (int) $idVendas, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));
        $this->vendedores_model->sincronizarCarteiraDocumento('venda', (int) $idVendas, true);

        log_info('Alterou desconto de item na Venda. ID: ' . $idVendas);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'messages' => $descItemCalc['desconto'] > 0 ? 'Desconto do item aplicado!' : 'Desconto do item removido!',
            ]));
    }

    public function custoProduto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'editarCusto')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'messages' => 'Você não tem permissão para editar vendas.']));
        }

        $idVendas = (int) $this->input->post('idVendas');
        $idItem = (int) $this->input->post('idItem');
        if ($idVendas <= 0 || $idItem <= 0) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Item ou venda inválida.']));
        }

        if (! $this->vendas_model->isEditable($idVendas)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Venda já faturada ou não editável.']));
        }

        $custo = item_parse_decimal($this->input->post('custoItem'));
        if ($custo === null || $custo < 0) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Informe um custo unitário válido (maior ou igual a zero).']));
        }
        $custo = round($custo, 2);

        $item = $this->db->where('idItens', $idItem)->where('vendas_id', $idVendas)->limit(1)->get('itens_de_vendas')->row();
        if (! $item) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Item não encontrado nesta venda.']));
        }

        if (! $this->vendas_model->edit('itens_de_vendas', ['preco_compra' => $custo], 'idItens', $idItem)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Erro ao atualizar custo do item.']));
        }

        $venda = $this->vendas_model->getById($idVendas);
        if ($venda && (int) $venda->faturado === 1) {
            $novoCusto = round((float) $this->vendas_model->valorTotalCustoVenda($idVendas), 2);
            if ($this->db->table_exists('vendas_itens_cancelados')) {
                $this->db->select('COALESCE(SUM(custo_total), 0) AS total_avaria')
                    ->from('vendas_itens_cancelados')
                    ->where('vendas_id', $idVendas)
                    ->where('retornou_estoque', 0);
                if ($this->db->field_exists('contabilizar_custo', 'vendas_itens_cancelados')) {
                    $this->db->where('contabilizar_custo', 1);
                }
                $avariaRow = $this->db->get()->row();
                $novoCusto = round($novoCusto + (float) ($avariaRow->total_avaria ?? 0), 2);
            }
            $this->db->where('tipo', 'despesa')
                ->where('baixado', 0)
                ->group_start()
                ->where('vendas_id', $idVendas)
                ->or_where('descricao', 'Venda Nº ' . $idVendas . ' - Produtos')
                ->group_end()
                ->update('lancamentos', [
                    'valor' => $novoCusto,
                    'desconto' => 0.00,
                    'valor_desconto' => $novoCusto,
                ]);
        }

        $this->load->model('vendedores_model');
        $this->vendedores_model->sincronizarObservacaoComissao('venda', (int) $idVendas, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));
        $this->vendedores_model->sincronizarCarteiraDocumento('venda', (int) $idVendas, true);

        log_info('Alterou custo de produto na Venda. ID: ' . $idVendas . ' | Custo un.: R$ ' . number_format($custo, 2, ',', '.'));

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'custo' => $custo,
                'messages' => 'Custo atualizado com sucesso!',
            ]));
    }

    /**
     * Dados atualizados para o modal de faturamento (total, desconto atual, cliente).
     */
    public function dadosFaturamento($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'faturarVenda')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'messages' => 'Sem permissão para faturar vendas.']));
        }
        $venda = $this->vendas_model->getById($id);
        if (! $venda) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'messages' => 'Venda não encontrada.']));
        }

        $this->load->model('cliente_saldo_model');
        $saldoCliente = $this->cliente_saldo_model->getSaldo((int) $venda->clientes_id);

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => true,
            'total' => round($this->calcularBrutoVenda($id), 2),
            'itens' => count($this->vendas_model->getProdutos($id) ?: []),
            'tipo_desconto' => $venda->tipo_desconto === 'porcento' ? 'porcento' : 'real',
            'desconto' => (float) $venda->desconto,
            'faturado' => (int) $venda->faturado,
            'clientes_id' => (int) $venda->clientes_id,
            'cliente' => html_entity_decode((string) ($venda->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8'),
            'cliente_saldo' => $saldoCliente,
            'data_hoje' => date('Y-m-d'),
        ]));
    }

    private function calcularBrutoVenda($venda_id)
    {
        $total = 0;
        foreach (($this->vendas_model->getProdutos($venda_id) ?: []) as $p) {
            $total += (float) $p->subTotal;
        }

        return $total;
    }

    public function faturar()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda')
            || !$this->permission->checkPermission($this->session->userdata('permissao'), 'faturarVenda')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'messages' => 'Você não tem permissão para faturar vendas.']));
        }

        $this->load->library('faturamento_lib');

        $venda_id = (int) $this->input->post('vendas_id');
        $vendas = $this->vendas_model->getById($venda_id);
        if (! $vendas) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'messages' => 'Venda não encontrada.']));
        }
        if ((int) $vendas->faturado === 1) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Esta venda já foi faturada.']));
        }

        $bruto = round($this->calcularBrutoVenda($venda_id), 2);
        $brutoTela = Faturamento_lib::parseMoney($this->input->post('valor'));
        if (abs($brutoTela - $bruto) > 0.009) {
            return $this->output->set_content_type('application/json')->set_output(json_encode([
                'result' => false,
                'refresh' => true,
                'total' => $bruto,
                'messages' => 'O total da venda mudou (R$ ' . number_format($bruto, 2, ',', '.') . '). Valores atualizados, confira e fature novamente.',
            ]));
        }

        $clienteIdPost = (int) $this->input->post('clientes_id');
        $clienteIdFinal = (int) $vendas->clientes_id;
        $clienteNomePost = trim((string) $this->input->post('cliente'));
        $clienteNomeAtual = html_entity_decode((string) ($vendas->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8');
        $clienteNomeFinal = $clienteNomePost !== '' ? $clienteNomePost : $clienteNomeAtual;
        if ($clienteIdPost > 0) {
            $cliRow = $this->db->select('idClientes, nomeCliente')->where('idClientes', $clienteIdPost)->limit(1)->get('clientes')->row();
            if ($cliRow) {
                $clienteIdFinal = (int) $cliRow->idClientes;
                $clienteNomeFinal = html_entity_decode((string) $cliRow->nomeCliente, ENT_QUOTES, 'UTF-8');
            }
        } elseif ($clienteNomePost !== '' && mb_strtolower($clienteNomePost, 'UTF-8') !== mb_strtolower(trim($clienteNomeAtual), 'UTF-8')) {
            if (mb_strtolower($clienteNomePost, 'UTF-8') === 'consumidor final') {
                $cf = $this->getOrCreateConsumidorFinal();
                $clienteIdFinal = $cf['id'];
                $clienteNomeFinal = $cf['nome'];
            } else {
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
        }
        $descricao = trim(strip_tags((string) $this->input->post('descricao'))) ?: ('Venda Nº ' . $venda_id);

        $this->db->trans_start();

        $res = $this->faturamento_lib->processar([
            'bruto' => $bruto,
            'descricao' => $descricao,
            'cliente' => $clienteNomeFinal,
            'clientes_id' => $clienteIdFinal,
            'vendas_id' => $venda_id,
            'origem_tipo' => 'venda',
            'origem_id' => $venda_id,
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

        $custosVenda = (float) $this->vendas_model->valorTotalCustoVenda($venda_id);
        $avariaVendaTotal = 0.0;
        if ($this->db->table_exists('vendas_itens_cancelados')) {
            $this->db->select('COALESCE(SUM(custo_total), 0) AS total_avaria')
                ->from('vendas_itens_cancelados')
                ->where('vendas_id', $venda_id)
                ->where('retornou_estoque', 0);
            if ($this->db->field_exists('contabilizar_custo', 'vendas_itens_cancelados')) {
                $this->db->where('contabilizar_custo', 1);
            }
            $avariaVendaRow = $this->db->get()->row();
            $avariaVendaTotal = round((float) ($avariaVendaRow->total_avaria ?? 0), 2);
            $custosVenda = round($custosVenda + $avariaVendaTotal, 2);
        }
        if ($custosVenda > 0) {
            $despVendaData = [
                'descricao' => 'Venda Nº ' . $venda_id . ' - Produtos',
                'valor' => $custosVenda,
                'tipo_desconto' => 'real',
                'desconto' => 0,
                'valor_desconto' => $custosVenda,
                'clientes_id' => $clienteIdFinal,
                'data_vencimento' => $dataFaturamento,
                'data_pagamento' => null,
                'baixado' => 0,
                'cliente_fornecedor' => 'Custo Automático',
                'forma_pgto' => 'Dinheiro',
                'tipo' => 'despesa',
                'observacoes' => 'Custo de produtos',
                'usuarios_id' => $this->session->userdata('id_admin'),
                'vendas_id' => $venda_id,
            ];
            if ($avariaVendaTotal > 0.004 && $this->db->field_exists('valor_avaria', 'lancamentos')) {
                $despVendaData['valor_avaria'] = $avariaVendaTotal;
            }
            $this->vendas_model->add('lancamentos', $despVendaData);
        }

        if (strtolower($vendas->status) == 'cancelado') {
            $this->debitarEstoque($venda_id);
        }

        $this->db->set('clientes_id', $clienteIdFinal);
        $this->db->set('faturado', 1);
        $this->db->set('valorTotal', $res['bruto']);
        $this->db->set('desconto', $res['desconto_input']);
        $this->db->set('tipo_desconto', $res['tipo_desconto']);
        $this->db->set('valor_desconto', $res['liquido']);
        $this->db->set('lancamentos_id', $res['first_id']);
        $this->db->set('status', 'Faturado');
        $this->db->where('idVendas', $venda_id);
        $this->db->update('vendas');

        $this->load->model('vendedores_model');
        $this->vendedores_model->sincronizarObservacaoComissao('venda', (int) $venda_id, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));
        $this->vendedores_model->sincronizarCarteiraDocumento('venda', (int) $venda_id, true);

        log_info('Faturou a venda com ID.' . $venda_id);

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'messages' => 'Ocorreu um erro ao tentar faturar venda.']));
        }

        $msg = 'Venda faturada com sucesso!';
        if (! empty($res['credito_usado']) && (float) $res['credito_usado'] > 0) {
            $msg .= ' Crédito utilizado: R$ ' . number_format((float) $res['credito_usado'], 2, ',', '.') . '.';
        }
        if ($res['pendente'] > 0) {
            $msg .= ' Pendente: R$ ' . number_format($res['pendente'], 2, ',', '.');
        }
        $this->session->set_flashdata('focus_venda_id', $venda_id);
        $this->session->set_flashdata('success', $msg);

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => true,
            'redirect' => site_url('vendas/gerenciar?focus_id=' . $venda_id),
        ]));
    }

    public function validarCPF($cpf) {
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
    
    public function validarCNPJ($cnpj) {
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
    
    public function formatarChave($chave) {
        if ($this->validarCPF($chave)) {
            return substr($chave, 0, 3) . '.' . substr($chave, 3, 3) . '.' . substr($chave, 6, 3) . '-' . substr($chave, 9);
        }
        elseif ($this->validarCNPJ($chave)) {
            return substr($chave, 0, 2) . '.' . substr($chave, 2, 3) . '.' . substr($chave, 5, 3) . '/' . substr($chave, 8, 4) . '-' . substr($chave, 12);
        }
        elseif (strlen($chave) === 11) {
            return '(' . substr($chave, 0, 2) . ') ' . substr($chave, 2, 5) . '-' . substr($chave, 7);
        }
        return $chave;
    }

    public function dadosLinkPublico($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vVenda')) {
            return $this->output
                ->set_status_header(403)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para visualizar vendas.']));
        }

        $id = (int) $id;
        if ($id <= 0) {
            return $this->output
                ->set_status_header(422)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['result' => false, 'message' => 'Venda inválida.']));
        }

        $this->load->model('mapos_model');
        $emitente = $this->mapos_model->getEmitente();
        $pixKey = (string) ($this->data['configuration']['pix_key'] ?? '');
        $resumo = $this->vendas_model->getResumoPublicoVenda($id, $pixKey, $emitente);

        if (! $resumo) {
            return $this->output
                ->set_status_header(404)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['result' => false, 'message' => 'Venda não encontrada.']));
        }

        $fmt = function ($v) {
            return 'R$ ' . number_format((float) $v, 2, ',', '.');
        };

        return $this->output
            ->set_status_header(200)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode([
                'result' => true,
                'venda_id' => $resumo['venda_id'],
                'status' => $resumo['status'],
                'cliente' => $resumo['cliente'],
                'telefone' => $resumo['telefone'],
                'url_publica' => $resumo['url_publica'],
                'mensagem' => $resumo['mensagem_whatsapp'],
                'pix_disponivel' => (bool) $resumo['pix_disponivel'],
                'pix_valor' => $resumo['pix_valor'],
                'pix_valor_fmt' => $fmt($resumo['pix_valor']),
                'pix_chave_raw' => $resumo['pix_chave_raw'],
                'pix_chave_formatada' => $resumo['pix_chave_formatada'],
                'pix_copia_cola' => $resumo['pix_copia_cola'],
                'total_final_fmt' => $fmt($resumo['total_final']),
                'total_descontos_fmt' => $fmt($resumo['total_descontos']),
                'is_pago' => (bool) $resumo['is_pago'],
            ]));
    }

    public function visualizarVenda($id)
    {
        $venda = $this->vendas_model->getById($id);
        $produtos = $this->vendas_model->getProdutos($id);
        $total = $this->vendas_model->getTotalVendas($id);
        
        $data['venda'] = $venda;
        $data['produtos'] = $produtos;
        $data['total'] = $total;

        $this->load->view('vendas/vendas', $data);
    }

    /**
     * Duplica uma venda existente (com todos os itens) permitindo escolher entre data atual ou original.
     */
    public function copiar()
    {
        if (
            ! $this->permission->checkPermission($this->session->userdata('permissao'), 'vVenda')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'aVenda')
        ) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para copiar vendas.']));
        }

        $id = (int) $this->input->post('id');
        if ($id <= 0) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Venda inválida.']));
        }

        $vendaOrig = $this->db->where('idVendas', $id)->limit(1)->get('vendas')->row();
        if (! $vendaOrig) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Venda não encontrada.']));
        }

        $usarData = strtolower(trim((string) $this->input->post('usar_data')));
        $copiarObs = $this->input->post('copiar_observacoes') === null ? true : ((string) $this->input->post('copiar_observacoes') === '1');
        $copiarGarantia = $this->input->post('copiar_garantia') === null ? true : ((string) $this->input->post('copiar_garantia') === '1');
        $dataOrig = trim((string) ($vendaOrig->dataVenda ?? ''));
        $dataVenda = ($usarData === 'antiga' && $dataOrig !== '' && $dataOrig !== '0000-00-00')
            ? $dataOrig
            : date('Y-m-d');

        $this->vendas_model->ensureDescontoItensColumns();
        $this->load->model('produtos_model');

        $itensOrig = $this->db->where('vendas_id', $id)->order_by('idItens', 'ASC')->get('itens_de_vendas')->result() ?: [];
        $camposVenda = array_flip($this->db->list_fields('vendas'));
        $camposItem = array_flip($this->db->list_fields('itens_de_vendas'));

        $usuarioAtual = (int) ($vendaOrig->usuarios_id ?: $this->session->userdata('id_admin'));
        $novaVendaData = [
            'dataVenda' => $dataVenda,
            'valorTotal' => $vendaOrig->valorTotal ?? 0,
            'desconto' => $vendaOrig->desconto ?? 0,
            'faturado' => 0,
            'observacoes' => $copiarObs ? ($vendaOrig->observacoes ?? null) : null,
            'observacoes_cliente' => $copiarObs ? ($vendaOrig->observacoes_cliente ?? null) : null,
            'clientes_id' => $vendaOrig->clientes_id,
            'usuarios_id' => $usuarioAtual > 0 ? $usuarioAtual : 1,
            'lancamentos_id' => null,
            'status' => 'Aberto',
            'garantia' => $copiarGarantia ? ($vendaOrig->garantia ?? null) : null,
        ];
        if (isset($camposVenda['valor_desconto'])) {
            $novaVendaData['valor_desconto'] = $vendaOrig->valor_desconto ?? 0;
        }
        if (isset($camposVenda['tipo_desconto'])) {
            $novaVendaData['tipo_desconto'] = $vendaOrig->tipo_desconto ?? null;
        }
        if (isset($camposVenda['emitido'])) {
            $novaVendaData['emitido'] = 0;
        }
        if (isset($camposVenda['vendedores_id']) && property_exists($vendaOrig, 'vendedores_id')) {
            $novaVendaData['vendedores_id'] = ! empty($vendaOrig->vendedores_id) ? (int) $vendaOrig->vendedores_id : null;
        }
        foreach (['comissao_tipo', 'comissao_base', 'comissao_valor'] as $colComVenda) {
            if (isset($camposVenda[$colComVenda]) && property_exists($vendaOrig, $colComVenda)) {
                $novaVendaData[$colComVenda] = $vendaOrig->{$colComVenda};
            }
        }

        $this->db->trans_start();
        $novoId = (int) $this->vendas_model->add('vendas', $novaVendaData, true);
        if ($novoId > 0) {
            foreach ($itensOrig as $it) {
                $itemData = [
                    'quantidade' => $it->quantidade,
                    'preco' => $it->preco,
                    'subTotal' => $it->subTotal,
                    'produtos_id' => $it->produtos_id,
                    'vendas_id' => $novoId,
                ];
                foreach (['desconto', 'tipo_desconto', 'variacao_id', 'variacao_nome', 'preco_compra'] as $colIt) {
                    if (isset($camposItem[$colIt]) && property_exists($it, $colIt)) {
                        $itemData[$colIt] = $it->{$colIt};
                    }
                }
                $this->vendas_model->add('itens_de_vendas', $itemData);

                if (! empty($this->data['configuration']['control_estoque']) && ! empty($it->produtos_id)) {
                    $this->produtos_model->updateEstoque(
                        (int) $it->produtos_id,
                        (float) $it->quantidade,
                        '-',
                        (int) ($it->variacao_id ?? 0)
                    );
                }
            }
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === false || $novoId <= 0) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(500)
                ->set_output(json_encode(['result' => false, 'message' => 'Erro ao copiar venda.']));
        }

        log_info('Copiou venda #' . $id . ' para venda #' . $novoId . ' (data: ' . $dataVenda . ')');
        $this->load->model('vendedores_model');
        $this->vendedores_model->sincronizarObservacaoComissao('venda', $novoId, null, ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']));
        $this->session->set_flashdata('focus_venda_id', $novoId);
        $this->session->set_flashdata('success', 'Venda #' . $id . ' copiada para a Venda #' . $novoId . '!');

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode([
                'result' => true,
                'id' => $novoId,
                'redirect' => site_url('vendas/editar/' . $novoId),
                'message' => 'Venda copiada com sucesso!',
            ]));
    }
}
