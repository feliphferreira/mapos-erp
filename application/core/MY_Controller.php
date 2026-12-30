<?php

class MY_Controller extends CI_Controller
{
    public $data = [
        'configuration' => [
            'per_page' => 10,
            'next_link' => 'Próxima',
            'prev_link' => 'Anterior',
            'full_tag_open' => '<div class="pagination alternate"><ul>',
            'full_tag_close' => '</ul></div>',
            'num_tag_open' => '<li>',
            'num_tag_close' => '</li>',
            'cur_tag_open' => '<li><a style="color: #2D335B"><b>',
            'cur_tag_close' => '</b></a></li>',
            'prev_tag_open' => '<li>',
            'prev_tag_close' => '</li>',
            'next_tag_open' => '<li>',
            'next_tag_close' => '</li>',
            'first_link' => 'Primeira',
            'last_link' => 'Última',
            'first_tag_open' => '<li>',
            'first_tag_close' => '</li>',
            'last_tag_open' => '<li>',
            'last_tag_close' => '</li>',
            'app_name' => 'Map-OS',
            'app_theme' => 'default',
            'os_notification' => 'cliente',
            'control_estoque' => '1',
            'notifica_whats' => '',
            'control_baixa' => '0',
            'control_editos' => '1',
            'control_datatable' => '1',
            'pix_key' => '',
            'comissao_lancar_financeiro' => '0',
            'comissao_metas_ativo' => '1',
            'comissao_exibir_coluna_listagens' => '1',
            'comissao_abater_lucro' => '1',
            'comissao_ajuste_movimento' => '1',
        ],
    ];

    public static function getTodosStatusSistema(): array
    {
        return [
            'Aberto',
            'Orçamento',
            'Negociação',
            'Aprovado',
            'Aguardando Peças',
            'Em Andamento',
            'Finalizado',
            'Faturado',
            'Cancelado',
        ];
    }

    public function __construct()
    {
        parent::__construct();

        if ((! session_id()) || (! $this->session->userdata('logado'))) {
            $this->responderSessaoExpiradaOuRedirecionar();
        }
        $this->validarViradaDoDia();
        $this->validarSessaoVersao();
        $this->validarContextoMultiLojas();
        $this->load_configuration();
    }

    private function validarViradaDoDia(): void
    {
        $hoje = date('Y-m-d');
        $loginData = trim((string) ($this->session->userdata('login_data') ?? ''));
        if ($loginData === '') {
            $this->session->set_userdata('login_data', $hoje);

            return;
        }
        if ($loginData !== $hoje) {
            $this->session->sess_destroy();
            $this->responderSessaoExpiradaOuRedirecionar('Um novo dia começou. Faça login novamente para continuar.');
        }
    }

    private function isRequisicaoAjaxOuJson(): bool
    {
        if ($this->input->is_ajax_request()) {
            return true;
        }
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));

        return strpos($accept, 'application/json') !== false;
    }

    private function responderSessaoExpiradaOuRedirecionar(string $mensagem = 'Sua sessão expirou. Faça login novamente.'): void
    {
        $destino = $this->construirDestinoAtual();
        $loginUrl = $destino !== '' ? site_url('login?next=' . rawurlencode($destino)) : site_url('login');

        if ($this->isRequisicaoAjaxOuJson()) {
            if (! headers_sent()) {
                header('HTTP/1.1 401 Unauthorized');
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            }
            echo json_encode([
                'result' => false,
                'auth_expired' => true,
                'message' => $mensagem,
                'redirect' => $loginUrl,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($destino !== '') {
            $this->session->set_userdata('login_redirect_url', $destino);
            redirect('login?next=' . rawurlencode($destino));
        }
        redirect('login');
    }

    private function construirDestinoAtual()
    {
        if (strtolower((string) $this->input->method()) !== 'get' || $this->input->is_ajax_request()) {
            return '';
        }

        $uri = trim((string) $this->uri->uri_string(), '/');
        if ($uri === '') {
            return '';
        }

        $primeiro = strtolower(strtok($uri, '/') ?: '');
        if (in_array($primeiro, ['login', 'api', 'mine', 'logout', 'sair'], true)) {
            return '';
        }

        $query = trim((string) ($_SERVER['QUERY_STRING'] ?? ''));
        $query = str_replace(["\r", "\n"], '', $query);

        return $uri . ($query !== '' ? '?' . $query : '');
    }

    private function validarSessaoVersao()
    {
        $idUsuario = (int) $this->session->userdata('id_admin');
        if ($idUsuario <= 0 || ! $this->session->has_userdata('sessao_versao')) {
            return;
        }

        $CI = &get_instance();
        $CI->load->database();
        if (! $CI->db->field_exists('sessao_versao', 'usuarios')) {
            return;
        }

        $usuario = $CI->db->select('situacao, sessao_versao')
            ->where('idUsuarios', $idUsuario)
            ->limit(1)
            ->get('usuarios')
            ->row();

        if (! $usuario || (int) $usuario->situacao !== 1 || (int) $usuario->sessao_versao !== (int) $this->session->userdata('sessao_versao')) {
            $this->session->sess_destroy();
            $this->responderSessaoExpiradaOuRedirecionar();
        }
    }

    private function validarContextoMultiLojas(): void
    {
        $this->load->library('multilojas_lib');
        $email = (string) $this->session->userdata('email_admin');
        $isAdminMestre = $this->multilojas_lib->isAdminMestre($email);
        $this->data['is_admin_mestre'] = $isAdminMestre;

        if (multilojas_esta_ativo()) {
            $lojaAtual = multilojas_resolver_loja_ativa();
            $lojaAtualId = (int) ($lojaAtual['id'] ?? 1);

            if (! $isAdminMestre && ! empty($lojaAtual['em_manutencao'])) {
                $this->session->sess_destroy();
                $this->responderSessaoExpiradaOuRedirecionar('Esta unidade entrou em manutenção. Aguarde a liberação do administrador.');
            }

            if (! $isAdminMestre && ! $this->multilojas_lib->usuarioTemAcessoLoja($email, $lojaAtualId)) {
                $this->session->sess_destroy();
                $this->responderSessaoExpiradaOuRedirecionar('Seu acesso a esta unidade foi revogado.');
            }
        }

        $this->data['multilojas_header'] = $this->multilojas_lib->montarDadosHeader($email);
    }

    private function load_configuration()
    {
        $this->CI = &get_instance();
        $this->CI->load->database();
        $configuracoes = $this->CI->db->get('configuracoes')->result();

        foreach ($configuracoes as $c) {
            $this->data['configuration'][$c->config] = $c->valor;
        }

        $todosStatus = self::getTodosStatusSistema();
        $rawStatusList = $this->data['configuration']['os_status_list'] ?? '';
        $decodedStatus = is_string($rawStatusList) ? json_decode($rawStatusList, true) : (is_array($rawStatusList) ? $rawStatusList : null);
        $statusValidos = [];
        if (is_array($decodedStatus)) {
            foreach ($todosStatus as $stCanon) {
                if (in_array($stCanon, $decodedStatus, true)) {
                    $statusValidos[] = $stCanon;
                }
            }
        }
        if (empty($statusValidos)) {
            $statusValidos = $todosStatus;
        }
        $this->data['configuration']['os_status_list_array'] = $statusValidos;

        $rawVendasStatusList = $this->data['configuration']['vendas_status_list'] ?? '';
        $decodedVendasStatus = is_string($rawVendasStatusList)
            ? json_decode($rawVendasStatusList, true)
            : (is_array($rawVendasStatusList) ? $rawVendasStatusList : null);
        $vendasStatusValidos = [];
        if (is_array($decodedVendasStatus)) {
            foreach ($todosStatus as $stCanon) {
                if (in_array($stCanon, $decodedVendasStatus, true)) {
                    $vendasStatusValidos[] = $stCanon;
                }
            }
        }
        if (empty($vendasStatusValidos)) {
            $vendasStatusValidos = $statusValidos;
        }
        $this->data['configuration']['vendas_status_list_array'] = $vendasStatusValidos;

        $temaSistema = (string) ($this->data['configuration']['app_theme'] ?? 'default');
        $this->data['configuration']['app_theme_sistema'] = $temaSistema;

        $idUsuario = (int) $this->session->userdata('id_admin');
        if ($idUsuario > 0) {
            if (! $this->session->has_userdata('tema_modo_admin') && $this->CI->db->field_exists('tema_modo', 'usuarios')) {
                $rowTema = $this->CI->db->select('tema_modo')->where('idUsuarios', $idUsuario)->limit(1)->get('usuarios')->row();
                $this->session->set_userdata('tema_modo_admin', $rowTema ? (string) ($rowTema->tema_modo ?? '') : '');
            }

            $temaUsuario = trim((string) $this->session->userdata('tema_modo_admin'));
            $temasValidos = ['default', 'white', 'puredark', 'darkviolet', 'darkorange', 'whitegreen', 'whiteblack'];
            if ($temaUsuario !== '' && in_array($temaUsuario, $temasValidos, true)) {
                $this->data['configuration']['app_theme'] = $temaUsuario;
            }
        }

        // Status em cache da atualização online via GitHub (apenas administradores com cSistema, 0 HTTP)
        $this->data['github_can_update'] = false;
        $this->data['github_update_status'] = null;
        if (isset($this->permission) && $this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            $this->CI->load->library('github_updater');
            $this->data['github_can_update'] = true;
            $this->data['github_update_status'] = $this->CI->github_updater->getCachedStatus($this->data['configuration']);
        }
    }

    public function layout()
    {
        // load views
        $this->load->view('tema/topo', $this->data);
        $this->load->view('tema/menu');
        $this->load->view('tema/conteudo');
        $this->load->view('tema/rodape');
    }
}
