<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Usuarios extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cUsuario')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar os usuários.');
            redirect(base_url());
        }

        $this->load->helper(['form', 'validation']);
        $this->load->model('usuarios_model');
        $this->load->model('permissoes_model');
        $this->data['menuUsuarios'] = 'Usuários';
        $this->data['menuConfiguracoes'] = 'Configurações';
    }

    public function index()
    {
        return $this->gerenciar();
    }

    public function gerenciar()
    {
        $this->load->library('pagination');
        $this->usuarios_model->ensurePermissoesCustomColumn();
        $this->usuarios_model->ensureAuditLoginColumns();

        $pesquisa = trim((string) ($this->input->get('pesquisa', true) ?? ''));
        $permissaoId = (int) ($this->input->get('permissao') ?? 0);
        $situacao = trim((string) ($this->input->get('situacao', true) ?? ''));
        if (! in_array($situacao, ['', 'ativos', 'inativos', 'expirados'], true)) {
            $situacao = '';
        }

        $perPage = max(10, (int) ($this->data['configuration']['per_page'] ?? 20));
        $totalRows = $this->usuarios_model->countFiltered($pesquisa, $permissaoId, $situacao);
        $offset = max(0, (int) $this->uri->segment(3));

        $config = $this->data['configuration'];
        $config['base_url'] = site_url('usuarios/gerenciar/');
        $config['total_rows'] = $totalRows;
        $config['per_page'] = $perPage;
        $config['uri_segment'] = 3;
        $config['reuse_query_string'] = true;
        $config['num_links'] = 2;
        $this->pagination->initialize($config);

        $this->data['results'] = $this->usuarios_model->getFiltered($pesquisa, $permissaoId, $situacao, $perPage, $offset);
        $this->data['stats'] = $this->usuarios_model->getResumoStats();
        $this->data['permissoes_filtro'] = $this->permissoes_model->getAllForSelect();
        $this->data['filtro_pesquisa'] = $pesquisa;
        $this->data['filtro_permissao'] = $permissaoId;
        $this->data['filtro_situacao'] = $situacao;
        $this->data['meu_id'] = (int) $this->session->userdata('id_admin');
        $this->data['view'] = 'usuarios/usuarios';

        return $this->layout();
    }

    private function carregarVendedoresAtivos(): array
    {
        if (! $this->db->field_exists('vendedor_padrao_id', 'usuarios')) {
            return [];
        }
        $this->load->model('vendedores_model');
        if (method_exists($this->vendedores_model, 'ensureSchema')) {
            $this->vendedores_model->ensureSchema();
        }
        if (method_exists($this->vendedores_model, 'getAtivos')) {
            return $this->vendedores_model->getAtivos();
        }

        return [];
    }

    private function validarCamposUsuario(bool $isEdit, int $idIgnore = 0): array
    {
        $nome = trim((string) $this->input->post('nome', true));
        $email = mb_strtolower(trim((string) $this->input->post('email', true)));
        $cpf = trim((string) $this->input->post('cpf', true));
        $senha = (string) $this->input->post('senha', false);
        $confirmarSenha = (string) $this->input->post('confirmar_senha', false);
        $situacao = (string) $this->input->post('situacao') === '0' ? 0 : 1;
        $permissoesId = (int) $this->input->post('permissoes_id');
        $dataExp = trim((string) $this->input->post('dataExpiracao', true));

        $erros = [];
        if ($nome === '') {
            $erros[] = 'Informe o nome completo.';
        }
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'Informe um e-mail válido.';
        } elseif ($this->usuarios_model->emailEmUso($email, $isEdit ? $idIgnore : null)) {
            $erros[] = 'Este e-mail já está em uso por outro usuário.';
        }
        if ($cpf !== '') {
            if (function_exists('verific_cpf_cnpj') && ! verific_cpf_cnpj($cpf)) {
                $erros[] = 'O CPF informado é inválido.';
            } elseif ($this->usuarios_model->cpfEmUso($cpf, $isEdit ? $idIgnore : null)) {
                $erros[] = 'Este CPF já está cadastrado em outro usuário.';
            }
        }
        if (! $isEdit || $senha !== '') {
            if (mb_strlen($senha) < 6) {
                $erros[] = 'A senha deve ter pelo menos 6 caracteres.';
            } elseif ($senha !== $confirmarSenha) {
                $erros[] = 'A confirmação da senha não confere.';
            }
        }
        if ($permissoesId <= 0 || ! $this->permissoes_model->getById($permissoesId)) {
            $erros[] = 'Selecione um perfil de permissão válido.';
        }
        if ($dataExp !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataExp)) {
            $erros[] = 'Data de validade inválida.';
        }

        $data = [
            'nome' => $nome,
            'rg' => trim((string) $this->input->post('rg', true)),
            'cpf' => $cpf,
            'cep' => trim((string) $this->input->post('cep', true)),
            'rua' => trim((string) $this->input->post('rua', true)),
            'numero' => trim((string) $this->input->post('numero', true)),
            'bairro' => trim((string) $this->input->post('bairro', true)),
            'cidade' => trim((string) $this->input->post('cidade', true)),
            'estado' => trim((string) $this->input->post('estado', true)),
            'email' => $email,
            'telefone' => trim((string) $this->input->post('telefone', true)),
            'celular' => trim((string) $this->input->post('celular', true)),
            'dataExpiracao' => $dataExp !== '' ? $dataExp : null,
            'situacao' => $situacao,
            'permissoes_id' => $permissoesId,
        ];

        if ($this->db->field_exists('vendedor_padrao_id', 'usuarios')) {
            $vendId = (int) $this->input->post('vendedor_padrao_id');
            $data['vendedor_padrao_id'] = $vendId > 0 ? $vendId : null;
        }

        if ($this->usuarios_model->ensurePermissoesCustomColumn()) {
            $rawCustom = $this->input->post('perm_custom');
            $overrides = [];
            if (is_array($rawCustom)) {
                $validKeys = array_flip(Permission::getAllKeys());
                foreach ($rawCustom as $k => $v) {
                    if (! isset($validKeys[$k])) {
                        continue;
                    }
                    $vs = (string) $v;
                    if ($vs === '1' || $vs === '0') {
                        $overrides[$k] = (int) $vs;
                    }
                }
            }
            if ($isEdit && $idIgnore === 1) {
                if (isset($overrides['cUsuario']) && $overrides['cUsuario'] === 0) {
                    unset($overrides['cUsuario']);
                }
                if (isset($overrides['cPermissao']) && $overrides['cPermissao'] === 0) {
                    unset($overrides['cPermissao']);
                }
            } elseif ($isEdit && $idIgnore === (int) $this->session->userdata('id_admin')) {
                if (isset($overrides['cUsuario']) && $overrides['cUsuario'] === 0) {
                    unset($overrides['cUsuario']);
                }
            }
            $data['permissoes_custom'] = ! empty($overrides) ? json_encode($overrides, JSON_UNESCAPED_UNICODE) : null;
        }

        return [$data, $senha, $erros];
    }

    private function carregarMapaPerfis(array $permissoes): array
    {
        $ids = [];
        foreach ($permissoes as $p) {
            $ids[] = (int) $p->idPermissao;
        }
        $mapa = [];
        if (empty($ids)) {
            return $mapa;
        }
        $rows = $this->db->select('idPermissao, permissoes')
            ->where_in('idPermissao', $ids)
            ->get('permissoes')
            ->result();
        foreach ($rows as $row) {
            $decoded = Permission::decodePermissions($row->permissoes ?? '');
            $mapa[(int) $row->idPermissao] = Permission::resolveEffectiveMap($decoded);
        }

        return $mapa;
    }

    public function adicionar()
    {
        $this->usuarios_model->ensurePermissoesCustomColumn();
        $this->data['custom_error'] = '';
        $this->data['form_data'] = null;

        if (strtolower((string) $this->input->method()) === 'post') {
            [$data, $senhaRaw, $erros] = $this->validarCamposUsuario(false);

            if (! empty($erros)) {
                $this->data['custom_error'] = implode('<br>', array_map(static fn ($e) => htmlspecialchars($e, ENT_QUOTES, 'UTF-8'), $erros));
                $this->data['form_data'] = (object) $data;
            } else {
                $data['senha'] = password_hash($senhaRaw, PASSWORD_DEFAULT);
                $data['dataCadastro'] = date('Y-m-d');

                if ($this->usuarios_model->add('usuarios', $data)) {
                    $novoUid = (int) $this->db->insert_id();
                    $novoUserObj = $this->usuarios_model->getById($novoUid);
                    if ($novoUserObj) {
                        $this->load->library('multilojas_lib');
                        $this->multilojas_lib->sincronizarUsuarioNaLojaAtual($novoUserObj);
                    }
                    $this->session->set_flashdata('success', 'Usuário cadastrado com sucesso.');
                    log_info('Adicionou um usuário. ID: ' . $novoUid);
                    redirect(site_url('usuarios'));
                    return;
                }
                $this->data['custom_error'] = 'Não foi possível cadastrar o usuário.';
                $this->data['form_data'] = (object) $data;
            }
        }

        $this->data['permissoes'] = $this->permissoes_model->getAllForSelect();
        $this->data['perm_catalog'] = Permission::getCatalog();
        $this->data['perm_profiles_map'] = $this->carregarMapaPerfis($this->data['permissoes']);
        $this->data['perm_custom_map'] = $this->data['form_data']
            ? Permission::decodeUserOverrides((string) ($this->data['form_data']->permissoes_custom ?? ''))
            : [];
        $this->data['usuarios_com_overrides'] = $this->usuarios_model->getOutrosComOverrides(0);
        $this->data['vendedores_lista'] = $this->carregarVendedoresAtivos();
        $this->data['is_edit'] = false;
        $this->data['view'] = 'usuarios/adicionarUsuario';

        return $this->layout();
    }

    public function editar($idParam = null)
    {
        $this->usuarios_model->ensurePermissoesCustomColumn();
        $this->usuarios_model->ensureAuditLoginColumns();
        $idSeg = $idParam !== null ? (int) $idParam : (int) $this->uri->segment(3);
        if ($idSeg <= 0) {
            $this->session->set_flashdata('error', 'Usuário não encontrado.');
            redirect(site_url('usuarios'));
            return;
        }

        $result = $this->usuarios_model->getById($idSeg);
        if (! $result) {
            $this->session->set_flashdata('error', 'Usuário não encontrado.');
            redirect(site_url('usuarios'));
            return;
        }

        $meuId = (int) $this->session->userdata('id_admin');
        $this->data['custom_error'] = '';
        $this->data['form_data'] = null;

        if (strtolower((string) $this->input->method()) === 'post') {
            $postId = (int) ($this->input->post('idUsuarios') ?: $idSeg);
            if ($postId !== $idSeg) {
                $postId = $idSeg;
            }

            [$data, $senha, $erros] = $this->validarCamposUsuario(true, $postId);

            if ($postId === 1 && (int) $data['situacao'] === 0) {
                $erros[] = 'O administrador principal não pode ser desativado.';
            }
            if ($postId === $meuId && (int) $data['situacao'] === 0) {
                $erros[] = 'Você não pode desativar o próprio usuário conectado.';
            }
            if ($postId === 1 && empty($erros)) {
                $this->permission->clearCache((int) $data['permissoes_id']);
                if (
                    ! $this->permission->checkPermission((int) $data['permissoes_id'], 'cUsuario')
                    || ! $this->permission->checkPermission((int) $data['permissoes_id'], 'cPermissao')
                ) {
                    $erros[] = 'O administrador principal precisa de um perfil com gestão de usuários e permissões.';
                }
            }
            if ($postId === $meuId && empty($erros)) {
                $this->permission->clearCache((int) $data['permissoes_id']);
                if (! $this->permission->checkPermission((int) $data['permissoes_id'], 'cUsuario')) {
                    $erros[] = 'Você não pode atribuir à sua própria conta um perfil sem gestão de usuários.';
                }
            }

            if (! empty($erros)) {
                $this->data['custom_error'] = implode('<br>', array_map(static fn ($e) => htmlspecialchars($e, ENT_QUOTES, 'UTF-8'), $erros));
                $this->data['form_data'] = (object) array_merge((array) $result, $data);
            } else {
                $alterouSenha = false;
                $novaSessaoVersao = null;
                $rowAntesSync = $result;

                if ($senha !== '') {
                    $this->load->model('mapos_model');
                    $temSessaoVersao = $this->mapos_model->ensureSessaoVersaoColumn();
                    $temTokenVersao = $this->mapos_model->ensureTokenVersaoColumn();

                    $data['senha'] = password_hash($senha, PASSWORD_DEFAULT);
                    if ($temSessaoVersao) {
                        $novaSessaoVersao = (int) ($result->sessao_versao ?? 0) + 1;
                        $data['sessao_versao'] = $novaSessaoVersao;
                    }
                    if ($temTokenVersao) {
                        $data['token_versao'] = (int) ($result->token_versao ?? 0) + 1;
                    }
                    $alterouSenha = true;
                } elseif ((int) $data['situacao'] === 0 && (int) $result->situacao === 1) {
                    $this->load->model('mapos_model');
                    if ($this->mapos_model->ensureSessaoVersaoColumn()) {
                        $data['sessao_versao'] = (int) ($result->sessao_versao ?? 0) + 1;
                    }
                }

                if ($this->usuarios_model->edit('usuarios', $data, 'idUsuarios', $postId)) {
                    $this->permission->clearCache(null, $postId);
                    $rowDepoisSync = $this->usuarios_model->getById($postId);
                    $this->load->library('multilojas_lib');
                    if ($rowDepoisSync) {
                        $this->multilojas_lib->sincronizarUsuarioNaLojaAtual($rowDepoisSync);
                        if ($alterouSenha && ! empty($rowAntesSync->email) && ! empty($rowDepoisSync->senha)) {
                            $this->multilojas_lib->sincronizarCredenciaisContaGlobal((string) $rowAntesSync->email, [
                                'senha_hash' => (string) $rowDepoisSync->senha,
                            ]);
                        }
                    }
                    if ($alterouSenha && $this->db->table_exists('api_refresh_tokens')) {
                        $this->load->library('Refresh_token');
                        $this->refresh_token->revogarDoUsuario($postId);
                    }

                    if ($postId === $meuId) {
                        $sessUpdate = [
                            'nome_admin' => $data['nome'],
                            'email_admin' => $data['email'],
                            'permissao' => $data['permissoes_id'],
                        ];
                        if ($novaSessaoVersao !== null) {
                            $sessUpdate['sessao_versao'] = $novaSessaoVersao;
                        }
                        $this->session->set_userdata($sessUpdate);
                    }

                    $this->session->set_flashdata('success', 'Usuário atualizado com sucesso.');
                    log_info('Alterou um usuário. ID: ' . $postId);
                    redirect(site_url('usuarios/editar/' . $postId));
                    return;
                }
                $this->data['custom_error'] = 'Não foi possível atualizar o usuário.';
            }
        }

        $this->data['result'] = $result;
        $this->data['permissoes'] = $this->permissoes_model->getAllForSelect((int) $result->permissoes_id);
        $this->data['perm_catalog'] = Permission::getCatalog();
        $this->data['perm_profiles_map'] = $this->carregarMapaPerfis($this->data['permissoes']);
        $customSrc = $this->data['form_data'] ?? $result;
        $this->data['perm_custom_map'] = Permission::decodeUserOverrides((string) ($customSrc->permissoes_custom ?? ''));
        $this->data['usuarios_com_overrides'] = $this->usuarios_model->getOutrosComOverrides($idSeg);
        $this->data['vendedores_lista'] = $this->carregarVendedoresAtivos();
        $this->data['vinculos_resumo'] = $this->usuarios_model->getLinkedRecordsSummary($idSeg);
        $this->data['meu_id'] = $meuId;
        $this->data['is_edit'] = true;
        $this->data['view'] = 'usuarios/editarUsuario';

        return $this->layout();
    }

    public function alternar_situacao()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            redirect(site_url('usuarios'));
            return;
        }

        $id = (int) $this->input->post('id');
        $user = $id > 0 ? $this->usuarios_model->getById($id) : null;
        if (! $user) {
            $this->session->set_flashdata('error', 'Usuário não encontrado.');
            redirect(site_url('usuarios'));
            return;
        }

        $novaSit = (int) $user->situacao === 1 ? 0 : 1;
        if ($novaSit === 0 && $id === 1) {
            $this->session->set_flashdata('error', 'O administrador principal não pode ser desativado.');
            redirect(site_url('usuarios'));
            return;
        }
        if ($novaSit === 0 && $id === (int) $this->session->userdata('id_admin')) {
            $this->session->set_flashdata('error', 'Você não pode desativar o próprio usuário conectado.');
            redirect(site_url('usuarios'));
            return;
        }

        $upd = ['situacao' => $novaSit];
        if ($novaSit === 0) {
            $this->load->model('mapos_model');
            if ($this->mapos_model->ensureSessaoVersaoColumn()) {
                $upd['sessao_versao'] = (int) ($user->sessao_versao ?? 0) + 1;
            }
        }

        if ($this->usuarios_model->edit('usuarios', $upd, 'idUsuarios', $id)) {
            $rowDepois = $this->usuarios_model->getById($id);
            if ($rowDepois) {
                $this->load->library('multilojas_lib');
                $this->multilojas_lib->sincronizarUsuarioNaLojaAtual($rowDepois);
            }
            log_info(($novaSit === 1 ? 'Ativou' : 'Desativou') . ' usuário. ID: ' . $id);
            $this->session->set_flashdata('success', $novaSit === 1 ? 'Usuário ativado com sucesso.' : 'Usuário desativado e sessões encerradas.');
        } else {
            $this->session->set_flashdata('error', 'Não foi possível alterar a situação do usuário.');
        }

        redirect(site_url('usuarios'));
    }

    public function encerrar_sessoes()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            redirect(site_url('usuarios'));
            return;
        }

        $id = (int) $this->input->post('id');
        $user = $id > 0 ? $this->usuarios_model->getById($id) : null;
        if (! $user) {
            $this->session->set_flashdata('error', 'Usuário não encontrado.');
            redirect(site_url('usuarios'));
            return;
        }

        $this->load->model('mapos_model');
        $upd = [];
        $novaVersao = null;
        if ($this->mapos_model->ensureSessaoVersaoColumn()) {
            $novaVersao = (int) ($user->sessao_versao ?? 0) + 1;
            $upd['sessao_versao'] = $novaVersao;
        }
        if ($this->mapos_model->ensureTokenVersaoColumn()) {
            $upd['token_versao'] = (int) ($user->token_versao ?? 0) + 1;
        }

        if (! empty($upd)) {
            $this->usuarios_model->edit('usuarios', $upd, 'idUsuarios', $id);
        }
        if ($this->db->table_exists('api_refresh_tokens')) {
            $this->load->library('Refresh_token');
            $this->refresh_token->revogarDoUsuario($id);
        }
        if ($id === (int) $this->session->userdata('id_admin') && $novaVersao !== null) {
            $this->session->set_userdata('sessao_versao', $novaVersao);
        }

        log_info('Encerrou sessões ativas do usuário ID: ' . $id);
        $this->session->set_flashdata('success', $id === (int) $this->session->userdata('id_admin')
            ? 'Outras sessões da sua conta foram encerradas.'
            : 'Sessões ativas do usuário encerradas.');

        $volta = $this->input->post('voltar') === 'editar' ? 'usuarios/editar/' . $id : 'usuarios';
        redirect(site_url($volta));
    }

    public function resetar_2fa()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            redirect(site_url('usuarios'));
            return;
        }

        $id = (int) $this->input->post('id');
        $user = $id > 0 ? $this->usuarios_model->getById($id) : null;
        if (! $user) {
            $this->session->set_flashdata('error', 'Usuário não encontrado.');
            redirect(site_url('usuarios'));
            return;
        }

        if (! $this->db->field_exists('totp_secreto', 'usuarios')) {
            $this->session->set_flashdata('error', 'Autenticação em duas etapas não está disponível neste banco.');
            redirect(site_url('usuarios'));
            return;
        }

        $upd = ['totp_secreto' => null];
        if ($this->db->field_exists('totp_ativado_em', 'usuarios')) {
            $upd['totp_ativado_em'] = null;
        }
        if ($this->db->field_exists('totp_ultimo_passo', 'usuarios')) {
            $upd['totp_ultimo_passo'] = null;
        }

        $this->usuarios_model->edit('usuarios', $upd, 'idUsuarios', $id);
        log_info('Removeu 2FA do usuário ID: ' . $id);
        $this->session->set_flashdata('success', 'Autenticação em duas etapas redefinida para ' . $user->nome . '.');

        $volta = $this->input->post('voltar') === 'editar' ? 'usuarios/editar/' . $id : 'usuarios';
        redirect(site_url($volta));
    }

    public function excluir()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            $this->session->set_flashdata('error', 'Ação não permitida via link direto.');
            redirect(site_url('usuarios'));
            return;
        }

        $id = (int) $this->input->post('id');
        if ($id <= 0) {
            $this->session->set_flashdata('error', 'Usuário inválido para exclusão.');
            redirect(site_url('usuarios'));
            return;
        }
        if ($id === 1) {
            $this->session->set_flashdata('error', 'O administrador principal não pode ser excluído.');
            redirect(site_url('usuarios'));
            return;
        }
        if ($id === (int) $this->session->userdata('id_admin')) {
            $this->session->set_flashdata('error', 'Você não pode excluir o próprio usuário conectado.');
            redirect(site_url('usuarios'));
            return;
        }

        $vinculos = $this->usuarios_model->getLinkedRecordsSummary($id);
        if (! empty($vinculos)) {
            $partes = [];
            foreach ($vinculos as $lbl => $qtd) {
                $partes[] = $qtd . ' ' . $lbl;
            }
            $this->session->set_flashdata(
                'error',
                'Não é possível excluir este usuário pois há registros vinculados (' . implode(', ', $partes) . '). Desative o usuário para bloquear o acesso mantendo o histórico.'
            );
            redirect(site_url('usuarios'));
            return;
        }

        if ($this->usuarios_model->delete('usuarios', 'idUsuarios', $id)) {
            $this->session->set_flashdata('success', 'Usuário removido com sucesso.');
            log_info('Removeu um usuário. ID: ' . $id);
        } else {
            $this->session->set_flashdata('error', 'Não foi possível remover o usuário.');
        }

        redirect(site_url('usuarios'));
    }
}
