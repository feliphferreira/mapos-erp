<?php

defined('BASEPATH') or exit('No direct script access allowed');

require APPPATH . '/libraries/REST_Controller.php';

class UsuariosController extends REST_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->library('Authorization_Token');
        $this->load->model('Mapos_model');
        $this->load->model('usuarios_model');
    }

    public function index_get($id = '')
    {
        $this->logged_user();
        if (! $this->permission->checkPermission($this->logged_user()->level, 'cUsuario')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Visualizar Usuários',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        if (! $id) {
            $search = trim($this->get('search', true));

            if ($search) {
                $this->load->model('api_model');
                $usuarios = $this->api_model->searchUsuario($search);
            } else {
                $perPage = $this->get('perPage', true) ?: 20;
                $page = $this->get('page', true) ?: 0;
                $start = $page ? ($perPage * $page) : 0;

                $usuarios = $this->usuarios_model->get($perPage, $start);
            }

            if ($usuarios) {
                $this->response([
                    'status' => true,
                    'message' => 'Lista de Usuários',
                    'result' => $this->sanitizarUsuarioSaida($usuarios),
                ], REST_Controller::HTTP_OK);
            }
        }

        if ($id && is_numeric($id)) {
            $this->response([
                'status' => true,
                'message' => 'Detalhes do usuário',
                'result' => $this->sanitizarUsuarioSaida($this->usuarios_model->getById($id)),
            ], REST_Controller::HTTP_OK);
        }

        $this->response([
            'status' => false,
            'message' => 'Nenhum usuário localizado.',
        ], REST_Controller::HTTP_OK);
    }

    public function index_post()
    {
        $this->logged_user();
        if (! $this->permission->checkPermission($this->logged_user()->level, 'cUsuario')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Adicionar Usuários!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $_POST = (array) json_decode(file_get_contents('php://input'), true);

        $this->load->library('form_validation');

        if ($this->form_validation->run('usuarios') == false) {
            $this->response([
                'status' => false,
                'message' => validation_errors(),
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $data = [
            'nome' => $this->post('nome', true),
            'rg' => $this->post('rg', true),
            'cpf' => $this->post('cpf', true),
            'cep' => $this->post('cep', true),
            'rua' => $this->post('rua', true),
            'numero' => $this->post('numero', true),
            'bairro' => $this->post('bairro', true),
            'cidade' => $this->post('cidade', true),
            'estado' => $this->post('estado', true),
            'email' => $this->post('email', true),
            'senha' => password_hash($this->post('senha', true), PASSWORD_DEFAULT),
            'telefone' => $this->post('telefone', true),
            'celular' => $this->post('celular', true),
            'dataExpiracao' => $this->post('dataExpiracao', true),
            'situacao' => $this->post('situacao', true),
            'permissoes_id' => $this->post('permissoes_id', true),
            'dataCadastro' => date('Y-m-d'),
        ];

        if ($this->usuarios_model->add('usuarios', $data)) {

            $this->load->model('api_model');
            $data = $this->api_model->lastRow('usuarios', 'idUsuarios');

            $this->response([
                'status' => true,
                'message' => 'Usuário adicionado com sucesso!',
                'result' => $this->sanitizarUsuarioSaida($data),
            ], REST_Controller::HTTP_OK);
        }
    }

    public function index_put($id)
    {
        $this->logged_user();

        if (! $id) {
            $this->response([
                'status' => false,
                'message' => 'Informe o ID do Usuário!',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $logged = $this->logged_user();
        $podeGerenciarUsuarios = $this->permission->checkPermission($logged->level, 'cUsuario');

        if ((int) $logged->usuario->idUsuarios !== (int) $id && ! $podeGerenciarUsuarios) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar Usuários!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $camposObrigatoriosOk = $this->put(['nome'], true)
            && $this->put(['rg'], true)
            && $this->put(['cpf'], true)
            && $this->put(['cep'], true)
            && $this->put(['rua'], true)
            && $this->put(['numero'], true)
            && $this->put(['bairro'], true)
            && $this->put(['cidade'], true)
            && $this->put(['estado'], true)
            && $this->put(['email'], true)
            && $this->put(['telefone'], true);

        if ($podeGerenciarUsuarios) {
            $camposObrigatoriosOk = $camposObrigatoriosOk
                && $this->put(['situacao'], true)
                && $this->put(['permissoes_id'], true);
        }

        if (! $camposObrigatoriosOk) {
            $this->response([
                'status' => false,
                'message' => 'Preencha todos campos',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        if ($podeGerenciarUsuarios && (int) $id === 1 && (int) $this->put('situacao', true) === 0) {
            $this->response([
                'status' => false,
                'message' => 'error', 'O usuário super admin não pode ser desativado!',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $data = [
            'nome' => $this->put('nome', true),
            'rg' => $this->put('rg', true),
            'cpf' => $this->put('cpf', true),
            'cep' => $this->put('cep', true),
            'rua' => $this->put('rua', true),
            'numero' => $this->put('numero', true),
            'bairro' => $this->put('bairro', true),
            'cidade' => $this->put('cidade', true),
            'estado' => $this->put('estado', true),
            'email' => $this->put('email', true),
            'telefone' => $this->put('telefone', true),
            'celular' => $this->put('celular', true),
        ];

        // Somente quem possui cUsuario pode alterar nível de permissão, situação ou expiração (previne escalação de privilégio)
        if ($podeGerenciarUsuarios) {
            $data['dataExpiracao'] = $this->put('dataExpiracao', true);
            $data['situacao'] = $this->put('situacao', true);
            $data['permissoes_id'] = $this->put('permissoes_id', true);
        }

        $alterouSenha = false;
        if ($this->put('senha', true)) {
            $data['senha'] = password_hash((string) $this->put('senha', true), PASSWORD_DEFAULT);
            $alterouSenha = true;
        }

        $this->Mapos_model->ensureTokenVersaoColumn();
        $this->Mapos_model->ensureSessaoVersaoColumn();

        if ($this->usuarios_model->edit('usuarios', $data, 'idUsuarios', $id)) {
            if ($alterouSenha || ($podeGerenciarUsuarios && (int) $this->put('situacao', true) === 0)) {
                $this->db->set('token_versao', 'COALESCE(token_versao, 0) + 1', false)
                    ->set('sessao_versao', 'COALESCE(sessao_versao, 0) + 1', false)
                    ->where('idUsuarios', (int) $id)
                    ->update('usuarios');
                $this->load->library('Refresh_token');
                $this->refresh_token->revogarDoUsuario((int) $id);
            }
            $this->log_app('Alterou um usuário. ID: ' . $id);
            $this->response([
                'status' => true,
                'message' => 'Usuário editado com sucesso!',
                'result' => $this->sanitizarUsuarioSaida($this->usuarios_model->getById($id)),
            ], REST_Controller::HTTP_OK);
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível editar o Usuário.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function index_delete($id)
    {
        $this->logged_user();
        if (! $this->permission->checkPermission($this->logged_user()->level, 'cUsuario') || $this->logged_user()->usuario->idUsuarios == $id) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Excluir Usuários!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        if (! $id) {
            $this->response([
                'status' => false,
                'message' => 'Informe o ID do Usuário!',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        if ($id == 1) {
            $this->response([
                'status' => false,
                'message' => 'error', 'O usuário super admin não pode ser deletado!',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $this->usuarios_model->delete('usuarios', 'idUsuarios', $id);

        $this->log_app('Removeu um usuário. ID: ' . $id);

        $this->response([
            'status' => true,
            'message' => 'Usuário excluído com sucesso!',
        ], REST_Controller::HTTP_OK);
    }

    /**
     * login function.
     *
     * @return void
     */
    public function login_post()
    {
        $_POST = (array) json_decode(file_get_contents('php://input'), true);

        $this->load->library('form_validation');
        $this->form_validation->set_rules('email', 'E-mail', 'valid_email|required|trim');
        $this->form_validation->set_rules('password', 'Senha', 'required|trim');

        if ($this->form_validation->run() == false) {
            $this->response([
                'status' => false,
                'message' => strip_tags(validation_errors()),
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $email = trim((string) $this->post('email', true));
        $password = (string) $this->post('password', true);
        $ip = (string) $this->input->ip_address();

        $this->load->library('Limite_login');
        if ($this->limite_login->bloqueado('api', $email, $ip)) {
            $this->response([
                'status' => false,
                'message' => Limite_login::MENSAGEM,
            ], REST_Controller::HTTP_TOO_MANY_REQUESTS);
        }

        $this->load->model('Mapos_model');
        $this->Mapos_model->ensureTokenVersaoColumn();
        $user = $this->Mapos_model->check_credentials($email);

        if ($user && password_verify($password, (string) $user->senha)) {
            if ($this->chk_date($user->dataExpiracao ?? null)) {
                $this->response([
                    'status' => false,
                    'message' => 'A conta do usuário está expirada.',
                ], REST_Controller::HTTP_UNAUTHORIZED);
            }

            $this->limite_login->registrarSucesso('api', $email);
            $this->log_app('Efetuou login no sistema', $user->nome);

            $permissoes = $this->decodificarPermissoes((int) $user->permissoes_id);
            $this->load->library('Refresh_token');
            $userAgent = (string) ($this->input->user_agent() ?: '');
            $refreshToken = $this->refresh_token->emitir((int) $user->idUsuarios, $ip, $userAgent);
            $familia = $refreshToken ? $this->refresh_token->familiaDoToken($refreshToken) : null;

            $token_data = [
                'uid' => $user->idUsuarios,
                'email' => $user->email,
                'permissao' => $user->permissoes_id,
                'role' => 'user',
                'tv' => (int) ($user->token_versao ?? 0),
            ];
            if ($familia !== null) {
                $token_data['sid'] = $familia;
            }

            $this->load->config('jwt');
            $result = [
                'access_token' => $this->authorization_token->generateToken($token_data),
                'refresh_token' => $refreshToken,
                'expires_in' => (int) ($this->config->item('token_expire_time') ?: 3600),
                'permissions' => [$permissoes],
            ];

            $this->response([
                'status' => true,
                'message' => 'Login realizado com sucesso!',
                'result' => $result,
            ], REST_Controller::HTTP_OK);
        }

        $this->limite_login->registrarFalha('api', $email, $ip);
        $this->response([
            'status' => false,
            'message' => 'Os dados de acesso estão incorretos!',
        ], REST_Controller::HTTP_UNAUTHORIZED);
    }

    public function refresh_post()
    {
        $body = (array) json_decode((string) file_get_contents('php://input'), true);
        $token = trim((string) ($body['refresh_token'] ?? $this->post('refresh_token', true)));
        if ($token === '') {
            $this->response([
                'status' => false,
                'message' => 'Informe o refresh_token.',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $ip = (string) $this->input->ip_address();
        $userAgent = (string) ($this->input->user_agent() ?: '');
        $this->load->library('Refresh_token');
        $giro = $this->refresh_token->girar($token, $ip, $userAgent);

        if (empty($giro['ok'])) {
            $this->response([
                'status' => false,
                'message' => 'Refresh token inválido ou expirado.',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $this->load->model('Mapos_model');
        $this->Mapos_model->ensureTokenVersaoColumn();
        $user = $this->usuarios_model->getById((int) $giro['usuario_id']);

        if (! $user || (int) ($user->situacao ?? 0) !== 1 || $this->chk_date($user->dataExpiracao ?? null)) {
            $this->refresh_token->revogarFamilia((string) ($giro['familia'] ?? ''));
            $this->response([
                'status' => false,
                'message' => 'Usuário inativo ou expirado.',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $permissoes = $this->decodificarPermissoes((int) $user->permissoes_id);
        $token_data = [
            'uid' => $user->idUsuarios,
            'email' => $user->email,
            'permissao' => $user->permissoes_id,
            'role' => 'user',
            'tv' => (int) ($user->token_versao ?? 0),
            'sid' => (string) $giro['familia'],
        ];

        $this->load->config('jwt');
        $this->response([
            'status' => true,
            'message' => 'Token renovado com sucesso!',
            'result' => [
                'access_token' => $this->authorization_token->generateToken($token_data),
                'refresh_token' => (string) $giro['refresh_token'],
                'expires_in' => (int) ($this->config->item('token_expire_time') ?: 3600),
                'permissions' => [$permissoes],
            ],
        ], REST_Controller::HTTP_OK);
    }

    public function logout_post()
    {
        $body = (array) json_decode((string) file_get_contents('php://input'), true);
        $token = trim((string) ($body['refresh_token'] ?? $this->post('refresh_token', true)));

        $this->load->library('Refresh_token');
        $revogado = false;

        if ($token !== '') {
            $revogado = $this->refresh_token->revogar($token);
        } else {
            $logged = $this->logged_user();
            if (! empty($logged->data->sid)) {
                $this->refresh_token->revogarFamilia((string) $logged->data->sid);
                $revogado = true;
            }
        }

        $this->response([
            'status' => true,
            'message' => $revogado ? 'Sessão encerrada com sucesso.' : 'Nenhuma sessão ativa para encerrar.',
        ], REST_Controller::HTTP_OK);
    }

    /**
     * reGenToken function.
     *
     * @return void
     */
    public function reGenToken_get()
    {
        $user = $this->logged_user(true)->usuario;

        if (! empty($user->email)) {
            $this->Mapos_model->ensureTokenVersaoColumn();
            $token_data = [
                'uid' => $user->idUsuarios,
                'email' => $user->email,
                'permissao' => $user->permissoes_id,
                'role' => 'user',
                'tv' => (int) ($user->token_versao ?? 0),
            ];

            $permissoes = $this->decodificarPermissoes((int) $user->permissoes_id);

            $this->load->config('jwt');
            $result = [
                'access_token' => $this->authorization_token->generateToken($token_data),
                'expires_in' => (int) ($this->config->item('token_expire_time') ?: 3600),
                'permissions' => [$permissoes],
            ];

            $this->response([
                'status' => true,
                'message' => 'Token renovado com sucesso!',
                'result' => $result,
            ], REST_Controller::HTTP_OK);
        }

        $this->response([
            'status' => false,
            'message' => 'O x-api-key expirado é necessário para gerar um novo x-api-key!',
        ], REST_Controller::HTTP_OK);
    }

    public function conta_get()
    {
        $usuarioLogado = $this->logged_user();
        $usuarioLogado->usuario->url_image_user = ! is_null($usuarioLogado->usuario->url_image_user) ? multilojas_user_image_url($usuarioLogado->usuario->url_image_user, true) : null;
        unset($usuarioLogado->usuario->senha, $usuarioLogado->usuario->totp_secreto);

        $this->response([
            'status' => true,
            'message' => 'Dados do Usuário!',
            'result' => $usuarioLogado,
        ], REST_Controller::HTTP_OK);
    }

    private function sanitizarUsuarioSaida($dados)
    {
        if (is_array($dados)) {
            foreach ($dados as $k => $item) {
                $dados[$k] = $this->sanitizarUsuarioSaida($item);
            }
            return $dados;
        }
        if (is_object($dados)) {
            unset($dados->senha, $dados->totp_secreto);
            return $dados;
        }
        return $dados;
    }

    private function decodificarPermissoes($permissaoId)
    {
        $row = $this->getInstanceDatabase('permissoes', '*', 'idPermissao = ' . (int) $permissaoId, 1, true);
        if (! is_array($row) || empty($row['permissoes'])) {
            return [];
        }

        $raw = (string) $row['permissoes'];
        $decoded = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        $unserialized = @unserialize($raw, ['allowed_classes' => false]);

        return is_array($unserialized) ? $unserialized : [];
    }

    private function chk_date($data_banco)
    {
        if (empty($data_banco) || $data_banco === '0000-00-00') {
            return false;
        }
        $data_banco = new DateTime((string) $data_banco);
        $data_hoje = new DateTime('now');

        return $data_banco < $data_hoje;
    }
}
