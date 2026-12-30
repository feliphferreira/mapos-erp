<?php

/**
 * @property CI_Input $input
 * @property CI_Session $session
 * @property CI_Security $security
 * @property CI_Form_validation $form_validation
 * @property Limite_login $limite_login
 * @property Mapos_model $Mapos_model
 */
class Login extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('mapos_model');
    }

    public function index()
    {
        $nextRaw = $this->input->get('next');
        if ($nextRaw === null || $nextRaw === '') {
            $nextRaw = $this->session->userdata('login_redirect_url');
        }
        $nextClean = $this->sanitizarCaminhoDestino($nextRaw);

        if ($this->session->userdata('logado')) {
            $loginData = trim((string) ($this->session->userdata('login_data') ?? ''));
            if ($loginData !== '' && $loginData !== date('Y-m-d')) {
                $this->session->sess_destroy();
            } else {
                $this->session->unset_userdata('login_redirect_url');

                return redirect($this->resolverUrlPosLogin($nextClean));
            }
        }

        if ($nextClean !== '') {
            $this->session->set_userdata('login_redirect_url', $nextClean);
        }

        $mlErrCode = strtolower(trim((string) $this->input->get('ml_err')));
        $mlErrMap = [
            'ctx' => 'Não foi possível alternar o contexto para a filial. Verifique as permissões de application/config/database.php e tente novamente.',
            'db' => 'Não foi possível conectar ao banco SQL desta unidade no momento.',
        ];
        $mlErroFixo = $mlErrMap[$mlErrCode] ?? '';

        $mlAtivo = multilojas_esta_ativo();
        $mlLojaAtiva = multilojas_resolver_loja_ativa();
        $mlLojasAtivas = [];
        if ($mlAtivo) {
            $regMl = multilojas_ler_registro();
            foreach ($regMl['lojas'] as $lj) {
                if (empty($lj['ativo'])) {
                    continue;
                }
                $ljId = (int) $lj['id'];
                $mlLojasAtivas[] = [
                    'id' => $ljId,
                    'nome' => (string) $lj['nome'],
                    'sigla' => (string) $lj['sigla'],
                    'cor' => (string) $lj['cor'],
                    'slug' => (string) $lj['slug'],
                    'subdominio' => (string) $lj['subdominio'],
                    'is_matriz' => ! empty($lj['is_matriz']) || $ljId === 1 ? 1 : 0,
                    'em_manutencao' => ! empty($lj['em_manutencao']) ? 1 : 0,
                    'url_atalho' => multilojas_url_atalho_loja($lj),
                    'url_selecionar' => multilojas_url_rota_loja($regMl['lojas'][1], 'login/selecionarLoja/' . $ljId),
                ];
            }
        }

        $this->load->view('mapos/login', [
            'redirect_to' => $nextClean,
            'ml_erro_fixo' => $mlErroFixo,
            'multilojas_ativo' => $mlAtivo,
            'multilojas_loja_ativa' => $mlLojaAtiva,
            'multilojas_lojas_ativas' => $mlLojasAtivas,
        ]);
    }

    public function selecionarLoja($id = 1)
    {
        $reg = multilojas_ler_registro();
        $targetId = (int) $id;
        if (empty($reg['ativo']) || ! isset($reg['lojas'][$targetId]) || empty($reg['lojas'][$targetId]['ativo'])) {
            $targetId = 1;
        }
        $loja = $reg['lojas'][$targetId];
        if (function_exists('multilojas_definir_cookie_contexto')) {
            multilojas_definir_cookie_contexto((int) $loja['id'], (string) $loja['slug']);
        }

        return redirect(multilojas_url_rota_loja($loja, 'login'));
    }

    public function voltarMatriz()
    {
        $reg = multilojas_ler_registro();
        if (function_exists('multilojas_definir_cookie_contexto')) {
            multilojas_definir_cookie_contexto(1, 'matriz');
        }

        return redirect(multilojas_url_rota_loja($reg['lojas'][1], 'login'));
    }

    public function sair()
    {
        $this->session->sess_destroy();

        return redirect('login');
    }

    public function verificarLogin()
    {
        header('Access-Control-Allow-Origin: ' . base_url());
        header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
        header('Access-Control-Max-Age: 1000');
        header('Access-Control-Allow-Headers: Content-Type');

        $this->load->library('form_validation');
        $this->form_validation->set_rules('email', 'E-mail', 'valid_email|required|trim');
        $this->form_validation->set_rules('senha', 'Senha', 'required|trim');
        if ($this->form_validation->run() == false) {
            $json = ['result' => false, 'message' => validation_errors(), 'MAPOS_TOKEN' => $this->security->get_csrf_hash()];
            echo json_encode($json);
        } else {
            $email = trim((string) $this->input->post('email'));
            $password = (string) $this->input->post('senha');
            $ip = (string) $this->input->ip_address();

            $this->load->library('Limite_login');
            if ($this->limite_login->bloqueado('usuario', $email, $ip)) {
                $json = ['result' => false, 'message' => Limite_login::MENSAGEM, 'MAPOS_TOKEN' => $this->security->get_csrf_hash()];
                echo json_encode($json);
                exit();
            }

            $this->load->model('Mapos_model');
            $this->Mapos_model->ensureSessaoVersaoColumn();
            $this->Mapos_model->ensureTotpSchema();
            $this->Mapos_model->ensureTemaModoColumn();

            if (multilojas_esta_ativo()) {
                $this->load->library('multilojas_lib');
                $mlAuth = $this->multilojas_lib->resolverAutenticacaoLogin($email, $password);
                if (empty($mlAuth['ok'])) {
                    $this->limite_login->registrarFalha('usuario', $email, $ip);
                    $json = ['result' => false, 'message' => (string) ($mlAuth['message'] ?? 'Os dados de acesso estão incorretos.'), 'MAPOS_TOKEN' => $this->security->get_csrf_hash()];
                    echo json_encode($json);
                    exit();
                }
                if (empty($mlAuth['local']) && ! empty($mlAuth['redirect_store']) && ! empty($mlAuth['user'])) {
                    $uDest = $mlAuth['user'];
                    $lojaDest = $mlAuth['redirect_store'];
                    if ($this->chk_date($uDest->dataExpiracao ?? null)) {
                        $json = ['result' => false, 'message' => 'A conta do usuário está expirada, por favor entre em contato com o administrador do sistema.', 'MAPOS_TOKEN' => $this->security->get_csrf_hash()];
                        echo json_encode($json);
                        exit();
                    }
                    $this->limite_login->registrarSucesso('usuario', $email);
                    $destinoRaw = $this->input->post('redirect_to') ?: $this->session->userdata('login_redirect_url');
                    $destinoClean = $this->sanitizarCaminhoDestino($destinoRaw);
                    if (! empty($uDest->totp_ativado_em) && ! empty($uDest->totp_secreto)) {
                        $this->session->sess_regenerate(true);
                        if ($destinoClean !== '') {
                            $this->session->set_userdata('login_redirect_url', $destinoClean);
                        }
                        $this->session->set_userdata('dois_fatores_pendente', [
                            'usuario_id' => (int) $uDest->idUsuarios,
                            'email' => (string) $uDest->email,
                            'expira' => time() + 300,
                            'tentativas' => 0,
                            'redirect_to' => $destinoClean,
                            'loja_destino_id' => (int) $lojaDest['id'],
                        ]);
                        echo json_encode(['result' => true, 'redirect' => site_url('login/doisFatores')]);
                        exit();
                    }
                    multilojas_definir_cookie_contexto((int) $lojaDest['id'], (string) $lojaDest['slug']);
                    $token = $this->multilojas_lib->gerarTokenTroca($email, (int) $lojaDest['id'], $destinoClean, $ip);
                    echo json_encode([
                        'result' => true,
                        'redirect' => multilojas_url_rota_loja($lojaDest, 'login/assumirLoja?t=' . rawurlencode($token)),
                    ]);
                    exit();
                }
            }

            $user = $this->Mapos_model->check_credentials($email);
            if (multilojas_esta_ativo() && isset($this->multilojas_lib) && $this->multilojas_lib->isAdminMestre($email)) {
                $localValido = $user && password_verify($password, (string) $user->senha) && ! $this->chk_date($user->dataExpiracao ?? null);
                if (! $localValido) {
                    $adminMatriz = $this->multilojas_lib->getMatrizDb()
                        ->where('LOWER(email)', strtolower(trim($email)))
                        ->where('situacao', 1)
                        ->limit(1)
                        ->get('usuarios')
                        ->row();
                    if ($adminMatriz && password_verify($password, (string) $adminMatriz->senha) && ! $this->chk_date($adminMatriz->dataExpiracao ?? null)) {
                        $user = $this->multilojas_lib->garantirUsuarioNaLoja($email, multilojas_loja_atual_id(), true);
                    }
                }
            }

            if ($user && password_verify($password, (string) $user->senha)) {
                // Só verifica expiração após confirmar a senha para não vazar status de contas.
                if ($this->chk_date($user->dataExpiracao ?? null)) {
                    $json = ['result' => false, 'message' => 'A conta do usuário está expirada, por favor entre em contato com o administrador do sistema.', 'MAPOS_TOKEN' => $this->security->get_csrf_hash()];
                    echo json_encode($json);
                    exit();
                }

                $this->limite_login->registrarSucesso('usuario', $email);

                $destinoRaw = $this->input->post('redirect_to');
                if ($destinoRaw === null || $destinoRaw === '') {
                    $destinoRaw = $this->session->userdata('login_redirect_url');
                }
                $destinoClean = $this->sanitizarCaminhoDestino($destinoRaw);

                if (! empty($user->totp_ativado_em) && ! empty($user->totp_secreto)) {
                    $this->session->sess_regenerate(true);
                    if ($destinoClean !== '') {
                        $this->session->set_userdata('login_redirect_url', $destinoClean);
                    }
                    $this->session->set_userdata('dois_fatores_pendente', [
                        'usuario_id' => (int) $user->idUsuarios,
                        'email' => (string) $user->email,
                        'expira' => time() + 300,
                        'tentativas' => 0,
                        'redirect_to' => $destinoClean,
                    ]);
                    $json = ['result' => true, 'redirect' => site_url('login/doisFatores')];
                    echo json_encode($json);
                    exit();
                }

                $this->iniciarSessaoUsuario($user);
                $this->session->unset_userdata('login_redirect_url');
                log_info('Efetuou login no sistema');
                $json = ['result' => true, 'redirect' => $this->resolverUrlPosLogin($destinoClean)];
                echo json_encode($json);
            } else {
                $this->limite_login->registrarFalha('usuario', $email, $ip);
                $json = ['result' => false, 'message' => 'Os dados de acesso estão incorretos.', 'MAPOS_TOKEN' => $this->security->get_csrf_hash()];
                echo json_encode($json);
            }
        }
        exit();
    }

    public function doisFatores()
    {
        if ($this->session->userdata('logado')) {
            return redirect('mapos');
        }

        $pendente = $this->session->userdata('dois_fatores_pendente');
        if (! is_array($pendente) || empty($pendente['usuario_id']) || (int) ($pendente['expira'] ?? 0) < time()) {
            $this->session->unset_userdata('dois_fatores_pendente');
            $this->session->set_flashdata('error', 'Sua sessão de verificação em duas etapas expirou. Faça login novamente.');

            return redirect('login');
        }

        return $this->load->view('mapos/login_dois_fatores', [
            'email' => (string) ($pendente['email'] ?? ''),
            'erro' => $this->session->flashdata('error'),
        ]);
    }

    public function verificarDoisFatores()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return redirect('login/doisFatores');
        }

        $pendente = $this->session->userdata('dois_fatores_pendente');
        if (! is_array($pendente) || empty($pendente['usuario_id']) || (int) ($pendente['expira'] ?? 0) < time()) {
            $this->session->unset_userdata('dois_fatores_pendente');
            $this->session->set_flashdata('error', 'Tempo esgotado. Faça login novamente.');

            return redirect('login');
        }

        $email = (string) ($pendente['email'] ?? '');
        $ip = (string) $this->input->ip_address();
        $this->load->library('Limite_login');
        if ($this->limite_login->bloqueado('usuario_2fa', $email, $ip)) {
            $this->session->unset_userdata('dois_fatores_pendente');
            $this->session->set_flashdata('error', Limite_login::MENSAGEM);

            return redirect('login');
        }

        $codigo = trim((string) $this->input->post('codigo'));
        $this->load->model('Mapos_model');
        $this->Mapos_model->ensureSessaoVersaoColumn();
        $this->Mapos_model->ensureTotpSchema();
        $this->Mapos_model->ensureTemaModoColumn();
        $lojaDestId2fa = (int) ($pendente['loja_destino_id'] ?? 0);
        $this->load->library('Totp');

        if ($lojaDestId2fa > 0 && multilojas_esta_ativo() && $lojaDestId2fa !== multilojas_loja_atual_id()) {
            $this->load->library('multilojas_lib');
            $lojaDest = $this->multilojas_lib->getLojaById($lojaDestId2fa);
            $connDest = $lojaDest ? $this->multilojas_lib->conectarBancoLoja($lojaDest) : null;
            $user = ($connDest && $connDest->table_exists('usuarios'))
                ? $connDest->where('LOWER(email)', strtolower(trim($email)))->where('situacao', 1)->limit(1)->get('usuarios')->row()
                : null;
            $passo = ($user && ! $this->chk_date($user->dataExpiracao ?? null) && ! empty($user->totp_secreto))
                ? $this->totp->verificar((string) $user->totp_secreto, $codigo, $user->totp_ultimo_passo ?? null)
                : null;
            if ($passo !== null) {
                $connDest->where('idUsuarios', (int) $user->idUsuarios)->update('usuarios', ['totp_ultimo_passo' => $passo]);
                $destinoClean = $this->sanitizarCaminhoDestino($pendente['redirect_to'] ?? $this->session->userdata('login_redirect_url'));
                $this->limite_login->registrarSucesso('usuario_2fa', $email);
                $this->session->unset_userdata('dois_fatores_pendente');
                $this->session->unset_userdata('login_redirect_url');
                multilojas_definir_cookie_contexto((int) $lojaDest['id'], (string) $lojaDest['slug']);
                $token = $this->multilojas_lib->gerarTokenTroca($email, (int) $lojaDest['id'], $destinoClean, $ip);

                return redirect(multilojas_url_rota_loja($lojaDest, 'login/assumirLoja?t=' . rawurlencode($token)));
            }
            $ok = false;
        } else {
            $user = $this->Mapos_model->check_credentials($email);
            $ok = $user && ! $this->chk_date($user->dataExpiracao ?? null) && $this->totp->aceitar($this->Mapos_model, $user, $codigo);
        }

        if ($ok) {
            $destinoClean = $this->sanitizarCaminhoDestino($pendente['redirect_to'] ?? $this->session->userdata('login_redirect_url'));
            $this->limite_login->registrarSucesso('usuario_2fa', $email);
            $this->session->unset_userdata('dois_fatores_pendente');
            $this->session->unset_userdata('login_redirect_url');
            $this->iniciarSessaoUsuario($user);
            log_info('Efetuou login no sistema (2FA)');

            return redirect($this->resolverUrlPosLogin($destinoClean));
        }

        $this->limite_login->registrarFalha('usuario_2fa', $email, $ip);
        $pendente['tentativas'] = ((int) ($pendente['tentativas'] ?? 0)) + 1;
        if ($pendente['tentativas'] >= 5) {
            $this->session->unset_userdata('dois_fatores_pendente');
            $this->session->set_flashdata('error', 'Número máximo de tentativas 2FA excedido. Faça login novamente.');

            return redirect('login');
        }

        $this->session->set_userdata('dois_fatores_pendente', $pendente);
        $this->session->set_flashdata('error', 'Código de verificação inválido ou já utilizado.');

        return redirect('login/doisFatores');
    }

    public function cancelarDoisFatores()
    {
        $this->session->unset_userdata('dois_fatores_pendente');

        return redirect('login');
    }

    public function assumirLoja()
    {
        $token = trim((string) $this->input->get('t'));
        if ($token === '') {
            $this->session->set_flashdata('error', 'Token de troca de unidade ausente.');

            return redirect('login');
        }

        $this->load->library('multilojas_lib');
        $peek = $this->multilojas_lib->inspecionarTokenTroca($token);
        if (empty($peek['ok'])) {
            $this->session->set_flashdata('error', (string) ($peek['message'] ?? 'Não foi possível alternar de unidade.'));

            return redirect('login');
        }
        $peekLojaId = (int) $peek['loja_id'];
        $lojaPeek = $this->multilojas_lib->getLojaById($peekLojaId);
        if (! $lojaPeek || empty($lojaPeek['ativo'])) {
            $regMat = multilojas_ler_registro();
            multilojas_definir_cookie_contexto(1, 'matriz');

            return redirect(multilojas_url_rota_loja($regMat['lojas'][1], 'login?ml_err=db'));
        }
        if (multilojas_loja_atual_id() !== $peekLojaId && ! $this->input->get('r')) {
            multilojas_definir_cookie_contexto($peekLojaId, (string) $lojaPeek['slug']);

            return redirect(multilojas_url_rota_loja($lojaPeek, 'login/assumirLoja?t=' . rawurlencode($token) . '&r=1'));
        }
        $dbAtivo = strtolower(trim((string) ($this->db->database ?? '')));
        $dbEsperado = strtolower(trim((string) ($lojaPeek['db_database'] ?? '')));
        if (multilojas_loja_atual_id() !== $peekLojaId || ($peekLojaId > 1 && $dbEsperado !== '' && $dbAtivo !== $dbEsperado)) {
            $regMat = multilojas_ler_registro();
            multilojas_definir_cookie_contexto(1, 'matriz');

            return redirect(multilojas_url_rota_loja($regMat['lojas'][1], 'login?ml_err=ctx'));
        }

        $res = $this->multilojas_lib->consumirTokenTroca($token, (string) $this->input->ip_address());
        if (empty($res['ok'])) {
            $this->session->set_flashdata('error', (string) ($res['message'] ?? 'Não foi possível alternar de unidade.'));

            return redirect('login');
        }

        $lojaId = (int) $res['loja_id'];
        $loja = $this->multilojas_lib->getLojaById($lojaId);
        if (! $loja || empty($loja['ativo'])) {
            $this->session->set_flashdata('error', 'Unidade de destino indisponível.');

            return redirect('login');
        }

        $email = (string) $res['email'];
        $isAdmin = $this->multilojas_lib->isAdminMestre($email);
        if (! $isAdmin && (! empty($loja['em_manutencao']) || ! $this->multilojas_lib->usuarioTemAcessoLoja($email, $lojaId))) {
            $this->session->set_flashdata('error', 'Sem permissão para acessar esta unidade.');

            return redirect('login');
        }

        $this->multilojas_lib->garantirEstruturaSessaoLoginLoja($this->db);
        $this->load->model('Mapos_model');
        $this->Mapos_model->ensureSessaoVersaoColumn();
        $this->Mapos_model->ensureTemaModoColumn();

        $user = $this->multilojas_lib->garantirUsuarioNaLoja($email, $lojaId, $isAdmin);
        if (! $user || (int) ($user->situacao ?? 0) !== 1 || $this->chk_date($user->dataExpiracao ?? null)) {
            $this->session->set_flashdata('error', 'Sua conta está inativa ou expirada nesta unidade.');

            return redirect('login');
        }

        $this->iniciarSessaoUsuario($user);
        $this->session->unset_userdata('login_redirect_url');
        log_info('Acessou a unidade ' . $loja['nome']);
        @session_write_close();

        return redirect($this->resolverUrlPosLogin($res['redirect_to'] ?? ''));
    }

    private function iniciarSessaoUsuario($user)
    {
        $this->session->sess_regenerate(false);

        try {
            $afSessionUid = bin2hex(random_bytes(8));
        } catch (Exception $e) {
            $afSessionUid = sha1(uniqid('afsess_', true));
        }

        $this->session->set_userdata([
            'nome_admin' => $user->nome,
            'email_admin' => $user->email,
            'url_image_user_admin' => $user->url_image_user,
            'id_admin' => $user->idUsuarios,
            'permissao' => $user->permissoes_id,
            'logado' => true,
            'sessao_versao' => (int) ($user->sessao_versao ?? 0),
            'tema_modo_admin' => (string) ($user->tema_modo ?? ''),
            'af_session_uid' => $afSessionUid,
            'login_data' => date('Y-m-d'),
        ]);

        try {
            if ($this->db->table_exists('usuarios')) {
                $changedAudit = false;
                if (! $this->db->field_exists('ultimo_login', 'usuarios')) {
                    $this->db->query('ALTER TABLE `usuarios` ADD COLUMN `ultimo_login` DATETIME NULL DEFAULT NULL');
                    $changedAudit = true;
                }
                if (! $this->db->field_exists('ultimo_ip', 'usuarios')) {
                    $this->db->query('ALTER TABLE `usuarios` ADD COLUMN `ultimo_ip` VARCHAR(45) NULL DEFAULT NULL');
                    $changedAudit = true;
                }
                if ($changedAudit && isset($this->db->data_cache)) {
                    $this->db->data_cache = [];
                }
                if ($this->db->field_exists('ultimo_login', 'usuarios') && $this->db->field_exists('ultimo_ip', 'usuarios')) {
                    $ipRaw = mb_substr(trim((string) $this->input->ip_address()), 0, 45);
                    $this->db->where('idUsuarios', (int) $user->idUsuarios)->update('usuarios', [
                        'ultimo_login' => date('Y-m-d H:i:s'),
                        'ultimo_ip' => $ipRaw !== '' ? $ipRaw : null,
                    ]);
                }
            }
        } catch (Throwable $e) {
            log_message('debug', 'Falha ao registrar ultimo_login: ' . $e->getMessage());
        }
    }

    private function sanitizarCaminhoDestino($raw)
    {
        $val = trim((string) $raw);
        if ($val === '' || preg_match('/[\r\n\\\\]/', $val)) {
            return '';
        }
        if (strpos($val, '://') !== false || strpos($val, '//') === 0) {
            return '';
        }
        if (preg_match('/^[a-zA-Z][a-zA-Z0-9+\-.]*:/', $val)) {
            return '';
        }

        $val = ltrim($val, '/');
        if (stripos($val, 'index.php/') === 0) {
            $val = substr($val, 10);
            $val = ltrim($val, '/');
        }
        $val = (string) preg_replace('#^\d+(?:/|$)#', '', $val);
        $val = ltrim($val, '/');
        if ($val === '' || strpos($val, '..') !== false) {
            return '';
        }

        $parts = explode('?', $val, 2);
        $path = trim($parts[0], '/');
        $query = isset($parts[1]) ? trim($parts[1]) : '';

        if ($path === '' || ! preg_match('/^[a-zA-Z0-9_\/\-\.]+$/', $path)) {
            return '';
        }

        $primeiro = strtolower(strtok($path, '/') ?: '');
        if (in_array($primeiro, ['login', 'api', 'mine', 'logout', 'sair'], true)) {
            return '';
        }

        return $path . ($query !== '' ? '?' . $query : '');
    }

    private function resolverUrlPosLogin($raw = null)
    {
        $clean = $this->sanitizarCaminhoDestino($raw);
        if ($clean === '') {
            return site_url('mapos');
        }

        $parts = explode('?', $clean, 2);
        $url = site_url($parts[0]);

        return $url . (isset($parts[1]) && $parts[1] !== '' ? '?' . $parts[1] : '');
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
