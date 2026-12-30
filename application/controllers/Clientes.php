<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Clientes extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->model('clientes_model');
        $this->load->model('cliente_saldo_model');
        $this->data['menuClientes'] = 'clientes';
    }

    public function index()
    {
        $this->gerenciar();
    }

    public function gerenciar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vCliente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar clientes.');
            redirect(base_url());
        }

        $this->cliente_saldo_model->ensureSchema();

        if ($this->input->get('pesquisa') !== null) {
            $pesquisa = $this->input->get('pesquisa');
            $this->session->set_userdata('filtro_clientes', ['pesquisa' => $pesquisa]);
        } else {
            $savedFilters = $this->session->userdata('filtro_clientes') ?: [];
            $pesquisa = $savedFilters['pesquisa'] ?? null;
        }
        if ($pesquisa !== null) {
            $_GET['pesquisa'] = $pesquisa;
        }

        $this->load->library('pagination');

        $focusId = (int) ($this->input->get('focus_id') ?: $this->session->flashdata('focus_cliente_id'));
        $rawSegmentOffset = $this->uri->segment(3);
        $perPage = max(1, (int) ($this->data['configuration']['per_page'] ?? 50));
        $startOffset = (int) $rawSegmentOffset;

        $this->data['configuration']['base_url'] = site_url('clientes/gerenciar/');
        $this->data['configuration']['total_rows'] = $this->clientes_model->count('clientes');
        if($pesquisa) {
            $this->data['configuration']['suffix'] = "?pesquisa={$pesquisa}";
            $this->data['configuration']['first_url'] = base_url("index.php/clientes")."\?pesquisa={$pesquisa}";
        }

        if ($focusId > 0 && ($rawSegmentOffset === null || $rawSegmentOffset === '')) {
            $focusPos = $this->clientes_model->getFocusPosition($focusId, $pesquisa);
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

        $this->data['results'] = $this->clientes_model->get('clientes', '*', $pesquisa, $perPage, $startOffset);

        $this->data['focus_id'] = $focusId;

        $this->data['view'] = 'clientes/clientes';

        return $this->layout();
    }

    public function adicionar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aCliente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar clientes.');
            redirect(base_url());
        }

        $this->load->library('form_validation');
        $this->data['custom_error'] = '';

        $docRaw = trim((string) $this->input->post('documento'));
        $docAlnum = strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', $docRaw));
        $senhaRaw = trim((string) $this->input->post('senha'));
        $senhaCliente = $senhaRaw !== '' ? $senhaRaw : ($docAlnum !== '' ? $docAlnum : bin2hex(random_bytes(8)));
        $pessoaFisica = (strlen($docAlnum) === 11 && ctype_digit($docAlnum)) ? 1 : 0;

        if ($this->form_validation->run('clientes') == false) {
            $this->data['custom_error'] = (validation_errors() ? '<div class="form_error">' . validation_errors() . '</div>' : false);
        } elseif ($docRaw !== '' && $this->documentoJaCadastrado($docRaw)) {
            $this->data['custom_error'] = '<div class="form_error"><p>Este CPF/CNPJ já está cadastrado para outro cliente.</p></div>';
        } elseif ($this->emailJaCadastrado((string) $this->input->post('email'))) {
            $this->data['custom_error'] = '<div class="form_error"><p>Este e-mail já está cadastrado para outro cliente.</p></div>';
        } else {
            $data = [
                'nomeCliente' => trim((string) set_value('nomeCliente')),
                'contato' => trim((string) set_value('contato')),
                'pessoa_fisica' => $pessoaFisica,
                'documento' => $docRaw,
                'telefone' => trim((string) set_value('telefone')),
                'celular' => trim((string) set_value('celular')),
                'email' => trim((string) set_value('email')),
                'senha' => password_hash($senhaCliente, PASSWORD_DEFAULT),
                'rua' => trim((string) set_value('rua')),
                'numero' => trim((string) set_value('numero')),
                'complemento' => trim((string) set_value('complemento')),
                'bairro' => trim((string) set_value('bairro')),
                'cidade' => trim((string) set_value('cidade')),
                'estado' => strtoupper(trim((string) set_value('estado'))),
                'cep' => trim((string) set_value('cep')),
                'dataCadastro' => date('Y-m-d'),
                'fornecedor' => ($this->input->post('fornecedor') ? 1 : 0),
            ];

            if ($this->clientes_model->add('clientes', $data) == true) {
                /** @var mixed $db */
                $db = $this->db;
                $novoId = (int) $db->insert_id();
                $this->session->set_flashdata('focus_cliente_id', $novoId);
                $this->session->set_flashdata('success', 'Cliente adicionado com sucesso!');
                log_info('Adicionou um cliente.');
                redirect(site_url('clientes/gerenciar?focus_id=' . $novoId));
            } else {
                $this->data['custom_error'] = '<div class="form_error"><p>Ocorreu um erro.</p></div>';
            }
        }

        $this->data['view'] = 'clientes/adicionarCliente';

        return $this->layout();
    }

    public function editar()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eCliente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para editar clientes.');
            redirect(base_url());
        }

        $this->load->library('form_validation');
        $this->data['custom_error'] = '';

        $editId = (int) ($this->input->post('idClientes') ?: $this->uri->segment(3));
        $docRaw = trim((string) $this->input->post('documento'));
        $docAlnum = strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', $docRaw));
        $pessoaFisica = (strlen($docAlnum) === 11 && ctype_digit($docAlnum)) ? 1 : 0;

        if ($this->form_validation->run('clientes') == false) {
            $this->data['custom_error'] = (validation_errors() ? '<div class="form_error">' . validation_errors() . '</div>' : false);
        } elseif ($docRaw !== '' && $this->documentoJaCadastrado($docRaw, $editId)) {
            $this->data['custom_error'] = '<div class="form_error"><p>Este CPF/CNPJ já está cadastrado para outro cliente.</p></div>';
        } elseif ($this->emailJaCadastrado((string) $this->input->post('email'), $editId)) {
            $this->data['custom_error'] = '<div class="form_error"><p>Este e-mail já está cadastrado para outro cliente.</p></div>';
        } else {
            $data = [
                'nomeCliente' => trim((string) $this->input->post('nomeCliente')),
                'contato' => trim((string) $this->input->post('contato')),
                'pessoa_fisica' => $pessoaFisica,
                'documento' => $docRaw,
                'telefone' => trim((string) $this->input->post('telefone')),
                'celular' => trim((string) $this->input->post('celular')),
                'email' => trim((string) $this->input->post('email')),
                'rua' => trim((string) $this->input->post('rua')),
                'numero' => trim((string) $this->input->post('numero')),
                'complemento' => trim((string) $this->input->post('complemento')),
                'bairro' => trim((string) $this->input->post('bairro')),
                'cidade' => trim((string) $this->input->post('cidade')),
                'estado' => strtoupper(trim((string) $this->input->post('estado'))),
                'cep' => trim((string) $this->input->post('cep')),
                'fornecedor' => ($this->input->post('fornecedor') ? 1 : 0),
            ];
            $senha = trim((string) $this->input->post('senha'));
            if ($senha !== '') {
                $data['senha'] = password_hash($senha, PASSWORD_DEFAULT);
            }

            if ($this->clientes_model->edit('clientes', $data, 'idClientes', $editId) == true) {
                $this->session->set_flashdata('focus_cliente_id', $editId);
                $this->session->set_flashdata('success', 'Cliente editado com sucesso!');
                log_info('Alterou um cliente. ID' . $editId);
                redirect(site_url('clientes/gerenciar?focus_id=' . $editId));
            } else {
                $this->data['custom_error'] = '<div class="form_error"><p>Ocorreu um erro</p></div>';
            }
        }

        $this->data['result'] = $this->clientes_model->getById($this->uri->segment(3));
        $this->data['view'] = 'clientes/editarCliente';

        return $this->layout();
    }

    public function visualizar()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vCliente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar clientes.');
            redirect(base_url());
        }

        $this->cliente_saldo_model->ensureSchema();
        $clienteId = (int) $this->uri->segment(3);
        $porPagina = 10;
        $porPaginaSaldo = 15;
        $porPaginaDevolucoes = 15;
        $aba = (string) $this->input->get('aba');
        if (! in_array($aba, ['dados', 'os', 'vendas', 'saldo', 'devolucoes'], true)) {
            $aba = 'dados';
        }

        $totalOs = $this->clientes_model->countOsByCliente($clienteId);
        $totalVendas = $this->clientes_model->countVendasByCliente($clienteId);
        $totalMovimentacoes = $this->cliente_saldo_model->countMovimentacoes($clienteId);
        $totalDevolucoes = $this->cliente_saldo_model->countItensCanceladosCliente($clienteId);
        $osTotalPages = max(1, (int) ceil($totalOs / $porPagina));
        $vendasTotalPages = max(1, (int) ceil($totalVendas / $porPagina));
        $saldoTotalPages = max(1, (int) ceil($totalMovimentacoes / $porPaginaSaldo));
        $devolucoesTotalPages = max(1, (int) ceil($totalDevolucoes / $porPaginaDevolucoes));

        $osPage = max(1, min($osTotalPages, (int) ($this->input->get('os_page') ?: 1)));
        $vendasPage = max(1, min($vendasTotalPages, (int) ($this->input->get('vendas_page') ?: 1)));
        $saldoPage = max(1, min($saldoTotalPages, (int) ($this->input->get('saldo_page') ?: 1)));
        $devolucoesPage = max(1, min($devolucoesTotalPages, (int) ($this->input->get('devolucoes_page') ?: 1)));

        $this->data['custom_error'] = '';
        $this->data['result'] = $this->clientes_model->getById($clienteId);
        $this->data['results'] = $this->clientes_model->getOsByClientePaginado($clienteId, $porPagina, ($osPage - 1) * $porPagina);
        $this->data['result_vendas'] = $this->clientes_model->getVendasByClientePaginado($clienteId, $porPagina, ($vendasPage - 1) * $porPagina);
        $this->data['saldo_resumo'] = $this->cliente_saldo_model->getResumoCliente($clienteId);
        $this->data['saldo_movimentacoes'] = $this->cliente_saldo_model->getMovimentacoesPaginado($clienteId, $porPaginaSaldo, ($saldoPage - 1) * $porPaginaSaldo);
        $this->data['itens_cancelados_cliente'] = $this->cliente_saldo_model->getItensCanceladosClientePaginado($clienteId, $porPaginaDevolucoes, ($devolucoesPage - 1) * $porPaginaDevolucoes);
        $this->data['aba_ativa'] = $aba;
        $this->data['total_os'] = $totalOs;
        $this->data['total_vendas'] = $totalVendas;
        $this->data['total_movimentacoes'] = $totalMovimentacoes;
        $this->data['total_devolucoes'] = $totalDevolucoes;
        $this->data['os_page'] = $osPage;
        $this->data['os_total_pages'] = $osTotalPages;
        $this->data['vendas_page'] = $vendasPage;
        $this->data['vendas_total_pages'] = $vendasTotalPages;
        $this->data['saldo_page'] = $saldoPage;
        $this->data['saldo_total_pages'] = $saldoTotalPages;
        $this->data['devolucoes_page'] = $devolucoesPage;
        $this->data['devolucoes_total_pages'] = $devolucoesTotalPages;
        $this->data['view'] = 'clientes/visualizar';

        return $this->layout();
    }

    public function excluir()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'dCliente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir clientes.');
            redirect(base_url());
        }

        $id = $this->input->post('id');
        if ($id == null) {
            $this->session->set_flashdata('error', 'Erro ao tentar excluir cliente.');
            redirect(site_url('clientes/gerenciar/'));
        }

        $os = $this->clientes_model->getAllOsByClient($id);
        if ($os != null) {
            $this->clientes_model->removeClientOs($os);
        }

        // excluindo Vendas vinculadas ao cliente
        $vendas = $this->clientes_model->getAllVendasByClient($id);
        if ($vendas != null) {
            $this->clientes_model->removeClientVendas($vendas);
        }

        $this->cliente_saldo_model->deleteByCliente((int) $id);
        $this->clientes_model->delete('clientes', 'idClientes', $id);
        log_info('Removeu um cliente. ID' . $id);

        $this->session->set_flashdata('success', 'Cliente excluido com sucesso!');
        redirect(site_url('clientes/gerenciar/'));
    }

    public function pesquisar()
    {
        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vCliente')) {
            return $this->output->set_output(json_encode(['result' => []]));
        }

        $q = trim((string) $this->input->get('q'));
        $this->session->set_userdata('filtro_clientes', ['pesquisa' => $q]);
        $perPage = max(1, (int) ($this->data['configuration']['per_page'] ?? 50));

        $this->cliente_saldo_model->ensureSchema();
        $results = $q === ''
            ? $this->clientes_model->get('clientes', '*', '', $perPage, 0)
            : $this->clientes_model->get('clientes', '*', $q, 50, 0);
        $data = [];
        foreach ($results as $r) {
            $data[] = [
                'id' => $r->idClientes,
                'nome' => html_entity_decode((string) $r->nomeCliente, ENT_QUOTES, 'UTF-8'),
                'contato' => html_entity_decode((string) ($r->contato ?? ''), ENT_QUOTES, 'UTF-8'),
                'documento' => $r->documento,
                'telefone' => $r->telefone,
                'celular' => $r->celular,
                'email' => $r->email,
                'fornecedor' => $r->fornecedor,
                'saldo_credito' => round((float) ($r->saldo_credito ?? 0), 2),
            ];
        }

        return $this->output->set_output(json_encode(['result' => $data], JSON_UNESCAPED_UNICODE));
    }

    /**
     * Cadastro rápido de cliente via modal em O.S. e Vendas.
     */
    public function cadastroRapido()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aCliente')) {
            $this->responderJson(403, [
                'result' => false,
                'message' => 'Você não tem permissão para adicionar clientes.',
            ]);

            return;
        }

        if (strtolower((string) $this->input->method()) !== 'post') {
            $this->responderJson(405, [
                'result' => false,
                'message' => 'Método não permitido.',
            ]);

            return;
        }

        $nomeCliente = trim((string) $this->input->post('nomeCliente', true));
        $documento = trim((string) $this->input->post('documento', true));
        $email = trim((string) $this->input->post('email', true));
        $celular = trim((string) $this->input->post('celular', true));
        $telefone = trim((string) $this->input->post('telefone', true));
        $contato = trim((string) $this->input->post('contato', true));
        $cep = trim((string) $this->input->post('cep', true));
        $rua = trim((string) $this->input->post('rua', true));
        $numero = trim((string) $this->input->post('numero', true));
        $complemento = trim((string) $this->input->post('complemento', true));
        $bairro = trim((string) $this->input->post('bairro', true));
        $cidade = trim((string) $this->input->post('cidade', true));
        $estado = strtoupper(trim((string) $this->input->post('estado', true)));
        $fornecedor = $this->input->post('fornecedor') ? 1 : 0;

        if ($nomeCliente === '') {
            $this->responderJson(422, [
                'result' => false,
                'message' => 'Informe o Nome / Razão Social do cliente.',
            ]);

            return;
        }

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->responderJson(422, [
                'result' => false,
                'message' => 'Informe um endereço de e-mail válido.',
            ]);

            return;
        }

        if ($email !== '' && $this->emailJaCadastrado($email)) {
            $this->responderJson(422, [
                'result' => false,
                'message' => 'Este e-mail já está cadastrado para outro cliente.',
            ]);

            return;
        }

        $docAlnum = strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', $documento));
        if ($documento !== '') {
            if (! $this->validarCpfCnpjRapido($docAlnum)) {
                $this->responderJson(422, [
                    'result' => false,
                    'message' => 'O CPF ou CNPJ informado é inválido.',
                ]);

                return;
            }

            /** @var mixed $db */
            $db = $this->db;
            $existente = $db->select('idClientes')
                ->from('clientes')
                ->group_start()
                ->where('documento', $documento)
                ->or_where('documento', $docAlnum)
                ->group_end()
                ->limit(1)
                ->get()
                ->row();
            if ($existente) {
                $this->responderJson(422, [
                    'result' => false,
                    'message' => 'Este CPF/CNPJ já está cadastrado para outro cliente.',
                ]);

                return;
            }
        }

        $senhaInicial = $docAlnum !== '' ? $docAlnum : bin2hex(random_bytes(8));
        $pessoaFisica = strlen($docAlnum) === 11 ? 1 : 0;

        $data = [
            'nomeCliente' => $nomeCliente,
            'contato' => $contato,
            'pessoa_fisica' => $pessoaFisica,
            'documento' => $documento,
            'telefone' => $telefone,
            'celular' => $celular,
            'email' => $email,
            'senha' => password_hash($senhaInicial, PASSWORD_DEFAULT),
            'rua' => $rua,
            'numero' => $numero,
            'complemento' => $complemento,
            'bairro' => $bairro,
            'cidade' => $cidade,
            'estado' => $estado,
            'cep' => $cep,
            'dataCadastro' => date('Y-m-d'),
            'fornecedor' => $fornecedor,
        ];

        $novoId = (int) $this->clientes_model->add('clientes', $data);
        if ($novoId <= 0) {
            $this->responderJson(500, [
                'result' => false,
                'message' => 'Não foi possível salvar o cliente.',
            ]);

            return;
        }

        log_info('Adicionou um cliente via cadastro rápido. ID ' . $novoId);
        $cliente = $this->clientes_model->getById($novoId);

        $dec = static function ($valor) {
            return html_entity_decode(trim((string) $valor), ENT_QUOTES, 'UTF-8');
        };

        $this->responderJson(201, [
            'result' => true,
            'message' => 'Cliente cadastrado e selecionado!',
            'cliente' => [
                'id' => (string) $novoId,
                'nome' => $dec($cliente ? $cliente->nomeCliente : $nomeCliente),
                'documento' => $dec($cliente ? $cliente->documento : $documento),
                'celular' => $dec($cliente ? $cliente->celular : $celular),
                'telefone' => $dec($cliente ? $cliente->telefone : $telefone),
                'email' => $dec($cliente ? $cliente->email : $email),
            ],
        ]);
    }

    private function emailJaCadastrado($email, $ignorarId = null)
    {
        return (bool) $this->buscarClientePorEmail($email, $ignorarId);
    }

    private function buscarClientePorEmail($email, $ignorarId = null)
    {
        $emailNorm = strtolower(trim((string) $email));
        if ($emailNorm === '') {
            return null;
        }

        /** @var mixed $db */
        $db = $this->db;
        $db->select('idClientes, nomeCliente');
        $db->from('clientes');
        $db->where('LOWER(TRIM(email)) =', $emailNorm);
        if ($ignorarId !== null && (int) $ignorarId > 0) {
            $db->where('idClientes !=', (int) $ignorarId);
        }
        $db->limit(1);

        return $db->get()->row() ?: null;
    }

    private function documentoJaCadastrado($documento, $ignorarId = null)
    {
        return (bool) $this->buscarClientePorDocumento($documento, $ignorarId);
    }

    private function buscarClientePorDocumento($documento, $ignorarId = null)
    {
        $docTrim = trim((string) $documento);
        $docAlnum = strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', $docTrim));
        if ($docAlnum === '') {
            return null;
        }

        /** @var mixed $db */
        $db = $this->db;
        $db->select('idClientes, nomeCliente, documento');
        $db->from('clientes');
        if ($ignorarId !== null && (int) $ignorarId > 0) {
            $db->where('idClientes !=', (int) $ignorarId);
        }
        $db->limit(25);
        $candidatos = $db->group_start()
            ->where('documento', $docTrim)
            ->or_where('documento', $docAlnum)
            ->or_like('documento', substr($docAlnum, -4), 'both')
            ->group_end()
            ->get()
            ->result() ?: [];

        foreach ($candidatos as $cand) {
            $candAlnum = strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', (string) ($cand->documento ?? '')));
            if ($candAlnum === $docAlnum) {
                return $cand;
            }
        }

        return null;
    }

    /**
     * Validação em tempo real de e-mail ou CPF/CNPJ duplicado no cadastro/edição de clientes.
     */
    public function verificar_duplicidade()
    {
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $perm = $this->session->userdata('permissao');
        if (! $this->permission->checkPermission($perm, 'aCliente') && ! $this->permission->checkPermission($perm, 'eCliente')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Sem permissão para validar clientes.']);

            return;
        }

        $campo = strtolower(trim((string) ($this->input->get('campo') ?? $this->input->post('campo'))));
        $valor = trim((string) ($this->input->get('valor') ?? $this->input->post('valor')));
        $ignorarId = (int) ($this->input->get('ignorar_id') ?: $this->input->post('ignorar_id'));

        $encontrado = null;
        $msg = '';
        if ($campo === 'email' && $valor !== '') {
            $encontrado = $this->buscarClientePorEmail($valor, $ignorarId);
            if ($encontrado) {
                $msg = 'E-mail já cadastrado para "' . html_entity_decode((string) $encontrado->nomeCliente, ENT_QUOTES, 'UTF-8') . '".';
            }
        } elseif ($campo === 'documento' && $valor !== '') {
            $encontrado = $this->buscarClientePorDocumento($valor, $ignorarId);
            if ($encontrado) {
                $msg = 'CPF/CNPJ já cadastrado para "' . html_entity_decode((string) $encontrado->nomeCliente, ENT_QUOTES, 'UTF-8') . '".';
            }
        }

        $this->responderJson(200, [
            'result' => true,
            'duplicado' => (bool) $encontrado,
            'cliente_id' => $encontrado ? (int) $encontrado->idClientes : 0,
            'cliente_nome' => $encontrado ? html_entity_decode((string) $encontrado->nomeCliente, ENT_QUOTES, 'UTF-8') : '',
            'message' => $msg,
        ]);
    }

    private function validarCpfCnpjRapido($valor)
    {
        $doc = strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', (string) $valor));
        $len = strlen($doc);

        if ($len === 11 && ctype_digit($doc)) {
            if (preg_match('/^(\d)\1{10}$/', $doc)) {
                return false;
            }
            for ($t = 9; $t < 11; $t++) {
                $d = 0;
                for ($c = 0; $c < $t; $c++) {
                    $d += ((int) $doc[$c]) * (($t + 1) - $c);
                }
                $d = ((10 * $d) % 11) % 10;
                if ((int) $doc[$c] !== $d) {
                    return false;
                }
            }

            return true;
        }

        if ($len === 14 && preg_match('/^[0-9A-Z]{12}[0-9]{2}$/', $doc)) {
            if (preg_match('/^([0-9A-Z])\1{13}$/', $doc)) {
                return false;
            }
            $soma1 = 0;
            $peso = 5;
            for ($i = 0; $i < 12; $i++) {
                $soma1 += (ord($doc[$i]) - 48) * $peso;
                $peso = ($peso === 2) ? 9 : $peso - 1;
            }
            $dv1 = ($soma1 % 11) < 2 ? 0 : 11 - ($soma1 % 11);
            if ((int) $doc[12] !== $dv1) {
                return false;
            }

            $soma2 = 0;
            $peso = 6;
            for ($i = 0; $i < 13; $i++) {
                $soma2 += (ord($doc[$i]) - 48) * $peso;
                $peso = ($peso === 2) ? 9 : $peso - 1;
            }
            $dv2 = ($soma2 % 11) < 2 ? 0 : 11 - ($soma2 % 11);

            return (int) $doc[13] === $dv2;
        }

        return false;
    }

    /**
     * Lista/busca rápida de clientes para o seletor do Modal de Faturamento e Frente de Caixa.
     */
    public function buscarParaModal()
    {
        $perm = $this->session->userdata('permissao');
        $autorizado = false;
        foreach (['vCliente', 'vOs', 'eOs', 'vVenda', 'eVenda', 'aVenda'] as $p) {
            if ($this->permission->checkPermission($perm, $p)) {
                $autorizado = true;
                break;
            }
        }
        if (! $autorizado) {
            $this->output
                ->set_status_header(403)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para consultar clientes.'], JSON_UNESCAPED_UNICODE));

            return;
        }

        $this->cliente_saldo_model->ensureSchema();
        $q = trim((string) $this->input->get('q'));
        $limit = max(5, min(50, (int) ($this->input->get('limit') ?: 25)));

        /** @var mixed $db */
        $db = $this->db;
        $db->select('idClientes, nomeCliente, documento, celular, telefone, email, saldo_credito');
        $db->from('clientes');

        if ($q !== '') {
            $db->group_start();
            $db->like('nomeCliente', $q);
            $db->or_like('documento', $q);
            $db->or_like('celular', $q);
            $db->or_like('telefone', $q);
            $db->or_like('email', $q);
            $db->group_end();

            $qPrefixEsc = $db->escape_like_str(mb_strtolower($q, 'UTF-8')) . '%';
            $db->order_by("CASE WHEN LOWER(nomeCliente) LIKE '" . $qPrefixEsc . "' THEN 0 ELSE 1 END", 'ASC', false);
            $db->order_by('nomeCliente', 'ASC');
        } else {
            $db->order_by("CASE WHEN LOWER(nomeCliente) = 'consumidor final' THEN 0 ELSE 1 END", 'ASC', false);
            $db->order_by('idClientes', 'DESC');
        }

        $db->limit($limit);
        $rows = $db->get()->result();

        $limparTexto = static function ($val) {
            return trim(html_entity_decode(strip_tags((string) ($val ?? '')), ENT_QUOTES, 'UTF-8'));
        };

        $clientes = [];
        foreach ($rows as $row) {
            $nome = $limparTexto($row->nomeCliente);
            $clientes[] = [
                'id' => (int) $row->idClientes,
                'nome' => $nome,
                'documento' => $limparTexto($row->documento),
                'celular' => $limparTexto($row->celular),
                'telefone' => $limparTexto($row->telefone),
                'email' => $limparTexto($row->email),
                'saldo_credito' => round(max(0.0, (float) ($row->saldo_credito ?? 0)), 2),
                'is_consumidor_final' => mb_strtolower($nome, 'UTF-8') === 'consumidor final',
            ];
        }

        $this->output
            ->set_status_header(200)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode([
                'result' => true,
                'clientes' => $clientes,
            ], JSON_UNESCAPED_UNICODE));
    }

    /**
     * Consulta o saldo de crédito atual e débitos em aberto de um cliente (JSON).
     */
    public function saldoJson($id = null)
    {
        $perm = $this->session->userdata('permissao');
        $autorizado = false;
        foreach (['vCliente', 'vOs', 'eOs', 'vVenda', 'eVenda', 'aVenda'] as $p) {
            if ($this->permission->checkPermission($perm, $p)) {
                $autorizado = true;
                break;
            }
        }
        if (! $autorizado) {
            $this->responderJson(403, ['result' => false, 'message' => 'Sem permissão para consultar saldo do cliente.']);

            return;
        }

        $clienteId = (int) $id;
        if ($clienteId <= 0) {
            $this->responderJson(200, [
                'result' => true,
                'clientes_id' => 0,
                'saldo_credito' => 0.0,
                'total_debitos' => 0.0,
            ]);

            return;
        }

        $resumo = $this->cliente_saldo_model->getResumoCliente($clienteId);
        $this->responderJson(200, [
            'result' => true,
            'clientes_id' => $clienteId,
            'saldo_credito' => (float) $resumo['saldo_credito'],
            'total_debitos' => (float) $resumo['total_debitos'],
        ]);
    }

    /**
     * Movimentação manual de saldo/crédito na ficha do cliente.
     */
    public function movimentarSaldo()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eCliente')) {
            if ($this->input->is_ajax_request()) {
                $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para movimentar saldo de clientes.']);
            } else {
                $this->session->set_flashdata('error', 'Você não tem permissão para movimentar saldo de clientes.');
                redirect(base_url());
            }

            return;
        }

        if (strtolower((string) $this->input->method()) !== 'post') {
            redirect(site_url('clientes/gerenciar'));
            return;
        }

        $this->load->library('faturamento_lib');
        $this->cliente_saldo_model->ensureSchema();

        $clienteId = (int) $this->input->post('clientes_id');
        $acao = trim((string) $this->input->post('acao'));
        $valor = round(max(0.0, Faturamento_lib::parseMoney($this->input->post('valor'))), 2);
        $obs = trim(strip_tags((string) $this->input->post('descricao')));
        $usuarioId = (int) $this->session->userdata('id_admin');

        $cliente = $this->clientes_model->getById($clienteId);
        if (! $cliente) {
            $msg = 'Cliente não encontrado.';
            if ($this->input->is_ajax_request()) {
                $this->responderJson(404, ['result' => false, 'message' => $msg]);
            } else {
                $this->session->set_flashdata('error', $msg);
                redirect(site_url('clientes/gerenciar'));
            }

            return;
        }

        $redirectUrl = site_url('clientes/visualizar/' . $clienteId . '?aba=saldo');
        $ok = false;
        $msg = 'Ação inválida.';

        $this->db->trans_start();

        if ($acao === 'adicionar_credito') {
            if ($valor <= 0.009) {
                $msg = 'Informe um valor válido maior que zero para adicionar crédito.';
            } else {
                $res = $this->cliente_saldo_model->creditar(
                    $clienteId,
                    $valor,
                    'ajuste_credito',
                    'manual',
                    null,
                    $obs !== '' ? $obs : 'Crédito manual adicionado',
                    $usuarioId
                );
                $ok = ! empty($res['ok']);
                $msg = $ok
                    ? ('Crédito de R$ ' . number_format($valor, 2, ',', '.') . ' adicionado! Saldo atual: R$ ' . number_format((float) $res['saldo_posterior'], 2, ',', '.') . '.')
                    : ($res['msg'] ?? 'Erro ao adicionar crédito.');
            }
        } elseif ($acao === 'devolver_saldo') {
            if ($valor <= 0.009) {
                $msg = 'Informe um valor válido maior que zero para devolver ao cliente.';
            } else {
                $res = $this->cliente_saldo_model->debitar(
                    $clienteId,
                    $valor,
                    'devolucao_saldo',
                    'manual',
                    null,
                    $obs !== '' ? $obs : 'Devolução / resgate de saldo ao cliente',
                    $usuarioId
                );
                $ok = ! empty($res['ok']);
                $msg = $ok
                    ? ('Devolução de R$ ' . number_format($valor, 2, ',', '.') . ' registrada! Saldo restante: R$ ' . number_format((float) $res['saldo_posterior'], 2, ',', '.') . '.')
                    : ($res['msg'] ?? 'Erro ao registrar devolução.');
            }
        } elseif ($acao === 'abater_debitos') {
            $res = $this->cliente_saldo_model->abaterDebitosComSaldo($clienteId, $usuarioId, [], 'manual', null);
            if ((float) ($res['valor_abatido'] ?? 0) > 0.009) {
                $ok = true;
                $msg = 'Abatido R$ ' . number_format((float) $res['valor_abatido'], 2, ',', '.') . ' em débitos em aberto! Saldo restante: R$ ' . number_format((float) $res['saldo_final'], 2, ',', '.') . '.';
            } else {
                $msg = 'Não há saldo suficiente ou débitos em aberto para abater.';
            }
        }

        if (! $ok) {
            $this->db->trans_rollback();
        } else {
            $this->db->trans_complete();
            if ($this->db->trans_status() === false) {
                $ok = false;
                $msg = 'Erro ao gravar movimentação de saldo.';
            } else {
                log_info('Movimentou saldo do cliente ID ' . $clienteId . ' (' . $acao . '): ' . $msg);
            }
        }

        if ($this->input->is_ajax_request()) {
            $this->responderJson($ok ? 200 : 422, ['result' => $ok, 'message' => $msg]);

            return;
        }

        $this->session->set_flashdata($ok ? 'success' : 'error', $msg);
        redirect($redirectUrl);
    }

    private function responderJson($status, array $corpo)
    {
        $corpo['csrf_token'] = $this->security->get_csrf_hash();
        $this->output
            ->set_status_header((int) $status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($corpo, JSON_UNESCAPED_UNICODE));
    }
}
