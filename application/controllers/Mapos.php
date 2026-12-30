<?php if (!defined('BASEPATH')) { exit('No direct script access allowed'); }
class Mapos extends MY_Controller {
    public function __construct()
    {
        parent::__construct();
        $this->load->model('mapos_model');
    }

    public function index()
    {
        $permId = $this->session->userdata('permissao');
        $usuarioId = (int) $this->session->userdata('id_admin');
        $perms = [
            'vCliente' => (bool) $this->permission->checkPermission($permId, 'vCliente'),
            'vProduto' => (bool) $this->permission->checkPermission($permId, 'vProduto'),
            'vServico' => (bool) $this->permission->checkPermission($permId, 'vServico'),
            'vOs' => (bool) $this->permission->checkPermission($permId, 'vOs'),
            'eOs' => (bool) $this->permission->checkPermission($permId, 'eOs'),
            'vVenda' => (bool) $this->permission->checkPermission($permId, 'vVenda'),
            'eVenda' => (bool) $this->permission->checkPermission($permId, 'eVenda'),
            'vLancamento' => (bool) $this->permission->checkPermission($permId, 'vLancamento'),
            'rFinanceiro' => (bool) $this->permission->checkPermission($permId, 'rFinanceiro'),
            'eProduto' => (bool) $this->permission->checkPermission($permId, 'eProduto'),
        ];

        $catalogRaw = Mapos_model::getDashboardWidgetsCatalog();
        $catalogPermitido = [];
        $catalogMap = [];
        foreach ($catalogRaw as $w) {
            $reqPerms = $w['permissions'] ?? [];
            $permitido = empty($reqPerms);
            if (! $permitido) {
                foreach ($reqPerms as $pk) {
                    if (! empty($perms[$pk])) {
                        $permitido = true;
                        break;
                    }
                }
            }
            if ($permitido) {
                $catalogPermitido[] = $w;
                $catalogMap[$w['id']] = $w;
            }
        }

        $prefs = $this->mapos_model->getDashboardPreferenciasUsuario($usuarioId);
        $enabled = [];
        $orderPermitida = [];
        foreach ($prefs['order'] as $wid) {
            if (! isset($catalogMap[$wid])) {
                continue;
            }
            $orderPermitida[] = $wid;
            $enabled[$wid] = ! empty($prefs['enabled'][$wid]);
        }

        $anoFiltro = intval(preg_replace('/[^0-9]/', '', (string) $this->input->get('year'))) ?: (int) date('Y');
        $mesAtual = (int) date('n');
        $anoAtual = (int) date('Y');

        $statusAtivos = $this->data['configuration']['os_status_list_array'] ?? MY_Controller::getTodosStatusSistema();
        $vendasStatusAtivos = $this->data['configuration']['vendas_status_list_array'] ?? $statusAtivos;

        // Carrega somente SQL dos cards ativos e permitidos
        if (! empty($enabled['os_status'])) {
            $status = array_values(array_intersect(['Em Andamento', 'Aguardando Peças'], $statusAtivos));
            $this->data['ordens_status'] = $this->mapos_model->getOsStatus($status);
            $this->data['ordens_orcamentos'] = $this->mapos_model->getOsOrcamentos();
            $this->data['ordens_abertas'] = $this->mapos_model->getOsAbertas();
            $this->data['ordens_aprovadas'] = $this->mapos_model->getOsAprovadas();
            $this->data['ordens_finalizadas'] = $this->mapos_model->getOsFinalizadas();
        } else {
            $this->data['ordens_status'] = [];
            $this->data['ordens_orcamentos'] = [];
            $this->data['ordens_abertas'] = [];
            $this->data['ordens_aprovadas'] = [];
            $this->data['ordens_finalizadas'] = [];
        }

        if (! empty($enabled['os_grafico'])) {
            $this->data['os'] = $this->mapos_model->getOsEstatisticas();
        } else {
            $this->data['os'] = [];
        }

        if (! empty($enabled['vendas_status'])) {
            $vstatus = array_values(array_intersect(['Aberto', 'Em Andamento', 'Aguardando Peças', 'Aprovado', 'Orçamento'], $vendasStatusAtivos));
            $this->data['vendasstatus'] = $this->mapos_model->getVendasStatus($vstatus);
        } else {
            $this->data['vendasstatus'] = [];
        }

        if (! empty($enabled['lancamentos_pendentes'])) {
            $this->data['lancamentos'] = $this->mapos_model->getLancamentos();
        } else {
            $this->data['lancamentos'] = [];
        }

        if (! empty($enabled['estoque_minimo'])) {
            $this->data['produtos'] = $this->mapos_model->getProdutosMinimo();
        } else {
            $this->data['produtos'] = [];
        }

        if (! empty($enabled['estatisticas_sistema'])) {
            $this->data['dashboard_contadores'] = $this->mapos_model->getContadoresSistema();
            $this->data['financeiro_mes_dia'] = $perms['rFinanceiro'] ? $this->mapos_model->getEstatisticasFinanceiroDia() : null;
        } else {
            $this->data['dashboard_contadores'] = [];
            $this->data['financeiro_mes_dia'] = null;
        }

        if (! empty($enabled['balanco_mensal'])) {
            $this->data['dashboard_balanco'] = $this->mapos_model->getBalancoMensalRolling();
            $this->data['financeiro_mes'] = null;
            $this->data['financeiro_mesinadipl'] = null;
        } else {
            $this->data['dashboard_balanco'] = null;
            $this->data['financeiro_mes'] = null;
            $this->data['financeiro_mesinadipl'] = null;
        }

        $wp = $prefs['widget_prefs'] ?? [];
        $this->data['dashboard_kpis_mes'] = ! empty($enabled['kpis_mes']) ? $this->mapos_model->getKpisMes($anoAtual, $mesAtual) : null;
        $this->data['dashboard_evolucao'] = ! empty($enabled['evolucao_faturamento']) ? $this->mapos_model->getEvolucaoFaturamento($wp['evolucao_modo'] ?? 'mes') : null;
        $this->data['dashboard_top_produtos'] = ! empty($enabled['top_produtos']) ? $this->mapos_model->getTopProdutos($wp['top_criterio'] ?? 'vendidos', $wp['top_periodo'] ?? '30d', 8, $wp['top_tipo'] ?? 'produtos') : null;
        $this->data['dashboard_pendencias'] = ! empty($enabled['central_pendencias']) ? $this->mapos_model->getCentralPendencias($perms) : [];
        $this->data['dashboard_formas_pgto'] = ! empty($enabled['formas_pagamento']) ? $this->mapos_model->getFormasPagamentoMes($anoAtual, $mesAtual) : null;
        $this->data['dashboard_resumo_fin'] = ! empty($enabled['estatisticas_financeiras']) ? $this->mapos_model->getResumoFinanceiroConsolidado($wp['resumo_fin_periodo'] ?? 'mes') : null;
        $this->data['dashboard_vendedores'] = ! empty($enabled['ranking_vendedores']) ? $this->mapos_model->getRankingVendedoresMes($anoAtual, $mesAtual) : null;
        $this->data['dashboard_top_clientes'] = ! empty($enabled['top_clientes']) ? $this->mapos_model->getTopClientes($wp['clientes_periodo'] ?? '90d', 8) : null;
        $this->data['dashboard_fluxo_previsto'] = ! empty($enabled['fluxo_caixa_previsto']) ? $this->mapos_model->getFluxoCaixaPrevisto((int) ($wp['fluxo_previsto_dias'] ?? 15)) : null;
        $this->data['dashboard_saude_vitrine'] = ! empty($enabled['saude_vitrine']) ? $this->mapos_model->getSaudeVitrine() : null;

        if (! empty($enabled['agenda_fluxos'])) {
            $this->load->model('agenda_model');
            $agendaPrefs = $this->agenda_model->getPreferenciasUsuario($usuarioId);
            $this->data['agenda_user_prefs'] = $agendaPrefs;
            $this->data['agenda_fluxos'] = $this->agenda_model->ordenarFluxosPorPreferencia($this->agenda_model->getFluxos(true), $agendaPrefs);
            $this->data['agenda_tecnicos'] = $this->agenda_model->getTecnicosAtivos();
            $this->data['agenda_master_token'] = $this->agenda_model->getMasterToken();
        } else {
            $this->data['agenda_user_prefs'] = null;
            $this->data['agenda_fluxos'] = [];
            $this->data['agenda_tecnicos'] = [];
            $this->data['agenda_master_token'] = '';
        }

        $this->data['dashboard_perms'] = $perms;
        $this->data['dashboard_catalog'] = $catalogPermitido;
        $this->data['dashboard_catalog_map'] = $catalogMap;
        $this->data['dashboard_prefs'] = $prefs;
        $this->data['dashboard_shortcuts_catalog'] = Mapos_model::getDashboardShortcutsCatalog();
        $this->data['dashboard_kpis_catalog'] = Mapos_model::getDashboardKpisCatalog();
        $this->data['dashboard_os_tabs_catalog'] = Mapos_model::getDashboardOsTabsCatalog();
        $this->data['dashboard_order'] = $orderPermitida;
        $this->data['dashboard_enabled'] = $enabled;
        $this->data['dashboard_ano_filtro'] = $anoFiltro;
        $this->data['menuPainel'] = 'Painel';
        $this->data['view'] = 'mapos/painel';

        return $this->layout();
    }

    public function dashboard_salvar_preferencias()
    {
        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->output->set_status_header(405)->set_output(json_encode([
                'result' => false,
                'message' => 'Método não permitido.',
            ], JSON_UNESCAPED_UNICODE));
        }

        $usuarioId = (int) $this->session->userdata('id_admin');
        if ($usuarioId <= 0) {
            return $this->output->set_status_header(401)->set_output(json_encode([
                'result' => false,
                'message' => 'Sessão inválida.',
            ], JSON_UNESCAPED_UNICODE));
        }

        $reset = (bool) $this->input->post('reset');
        $payload = ['reset' => $reset];
        foreach (['order', 'enabled', 'shortcuts_order', 'shortcuts_enabled', 'kpis_order', 'kpis_enabled', 'os_tabs_order', 'widget_prefs'] as $campo) {
            $raw = $this->input->post($campo, false);
            if ($raw === null) {
                continue;
            }
            if (is_string($raw)) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $payload[$campo] = $decoded;
                }
            } elseif (is_array($raw)) {
                $payload[$campo] = $raw;
            }
        }

        $prefs = $this->mapos_model->salvarDashboardPreferenciasUsuario($usuarioId, $payload);
        $csrfName = $this->security->get_csrf_token_name();
        $csrfHash = $this->security->get_csrf_hash();

        return $this->output->set_output(json_encode([
            'result' => true,
            'prefs' => $prefs,
            $csrfName => $csrfHash,
            'MAPOS_TOKEN' => $csrfHash,
        ], JSON_UNESCAPED_UNICODE));
    }

    public function dashboard_dados()
    {
        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $permId = $this->session->userdata('permissao');
        $widget = trim((string) $this->input->get('widget', true));
        $ano = intval(preg_replace('/[^0-9]/', '', (string) $this->input->get('ano'))) ?: (int) date('Y');
        $mes = intval(preg_replace('/[^0-9]/', '', (string) $this->input->get('mes'))) ?: (int) date('n');
        $ano = max(2000, min(2100, $ano));
        $mes = max(1, min(12, $mes));

        $rFin = (bool) $this->permission->checkPermission($permId, 'rFinanceiro');
        $vProd = (bool) $this->permission->checkPermission($permId, 'vProduto');
        $vVenda = (bool) $this->permission->checkPermission($permId, 'vVenda');
        $vOs = (bool) $this->permission->checkPermission($permId, 'vOs');

        switch ($widget) {
            case 'evolucao':
                if (! $rFin) {
                    return $this->output->set_status_header(403)->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
                }
                $modo = $this->input->get('modo', true) === 'dias' ? 'dias' : 'mes';
                $fimYm = trim((string) $this->input->get('fim_ym', true));
                $fimDia = trim((string) $this->input->get('fim_dia', true));
                $data = $this->mapos_model->getEvolucaoFaturamento($modo, $fimYm ?: null, $fimDia ?: null);
                break;

            case 'top_produtos':
                if (! ($vProd || $vVenda || $vOs)) {
                    return $this->output->set_status_header(403)->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
                }
                $tipo = $this->input->get('tipo', true) === 'servicos' ? 'servicos' : 'produtos';
                $criterio = $this->input->get('criterio', true) === 'lucrativos' ? 'lucrativos' : 'vendidos';
                $periodo = (string) $this->input->get('periodo', true);
                $data = $this->mapos_model->getTopProdutos($criterio, $periodo, 8, $tipo);
                break;

            case 'kpis_mes':
                if (! $rFin) {
                    return $this->output->set_status_header(403)->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
                }
                $data = $this->mapos_model->getKpisMes($ano, $mes);
                $data['ano'] = $ano;
                $data['mes'] = $mes;
                break;

            case 'top_clientes':
                $vCli = (bool) $this->permission->checkPermission($permId, 'vCliente');
                if (! ($vCli || $vVenda || $vOs)) {
                    return $this->output->set_status_header(403)->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
                }
                $periodo = (string) $this->input->get('periodo', true);
                $data = $this->mapos_model->getTopClientes($periodo, 8);
                break;

            case 'fluxo_previsto':
                if (! $rFin) {
                    return $this->output->set_status_header(403)->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
                }
                $dias = (int) $this->input->get('dias');
                $data = $this->mapos_model->getFluxoCaixaPrevisto($dias);
                break;

            case 'formas_pagamento':
                if (! $rFin) {
                    return $this->output->set_status_header(403)->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
                }
                $data = $this->mapos_model->getFormasPagamentoMes($ano, $mes);
                break;

            case 'balanco_mensal':
                if (! $rFin) {
                    return $this->output->set_status_header(403)->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
                }
                $fimYm = trim((string) $this->input->get('fim_ym', true));
                $data = $this->mapos_model->getBalancoMensalRolling($fimYm ?: null);
                break;

            case 'resumo_financeiro':
                if (! $rFin) {
                    return $this->output->set_status_header(403)->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
                }
                $periodo = (string) $this->input->get('periodo', true);
                $data = $this->mapos_model->getResumoFinanceiroConsolidado($periodo);
                break;

            case 'vendedores':
                if (! $rFin) {
                    return $this->output->set_status_header(403)->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
                }
                $data = $this->mapos_model->getRankingVendedoresMes($ano, $mes);
                break;

            default:
                return $this->output->set_status_header(400)->set_output(json_encode(['result' => false, 'message' => 'Widget inválido.']));
        }

        return $this->output->set_output(json_encode([
            'result' => true,
            'widget' => $widget,
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE));
    }

    public function minhaConta()
    {
        $this->mapos_model->ensureTotpSchema();
        $this->mapos_model->ensureTemaModoColumn();

        $usuarioId = (int) $this->session->userdata('id_admin');
        $usuario = $this->mapos_model->getById($usuarioId);

        $this->data['usuario'] = $usuario;
        $this->data['dois_fatores_ativo'] = $usuario && ! empty($usuario->totp_ativado_em);
        $this->data['codigos_restantes'] = ($usuario && ! empty($usuario->totp_ativado_em))
            ? $this->mapos_model->contarCodigosRecuperacaoDisponiveis($usuarioId)
            : 0;
        $this->data['tema_usuario_atual'] = $usuario ? (string) ($usuario->tema_modo ?? '') : '';
        $this->data['temas_disponiveis'] = Mapos_model::temasPermitidosUsuario();
        $this->data['tema_sistema'] = (string) ($this->data['configuration']['app_theme_sistema'] ?? ($this->data['configuration']['app_theme'] ?? 'default'));
        $this->data['view'] = 'mapos/minhaConta';

        return $this->layout();
    }

    public function alterarSenha()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return redirect(site_url('mapos/minhaConta'));
        }

        $current_user = $this->mapos_model->getById($this->session->userdata('id_admin'));

        if (! $current_user) {
            $this->session->set_flashdata('error', 'Ocorreu um erro ao pesquisar usuário!');
            return redirect(site_url('mapos/minhaConta'));
        }

        $oldSenha = (string) $this->input->post('oldSenha', false);
        $senha = (string) $this->input->post('novaSenha', false);
        $confirmarSenha = (string) $this->input->post('confirmarSenha', false);

        if ($oldSenha === '' || $senha === '') {
            $this->session->set_flashdata('error', 'Preencha a senha atual e a nova senha.');
            return redirect(site_url('mapos/minhaConta'));
        }

        if (mb_strlen($senha) < 6) {
            $this->session->set_flashdata('error', 'A nova senha deve ter pelo menos 6 caracteres.');
            return redirect(site_url('mapos/minhaConta'));
        }

        if ($senha !== $confirmarSenha) {
            $this->session->set_flashdata('error', 'A confirmação da nova senha não confere.');
            return redirect(site_url('mapos/minhaConta'));
        }

        if (! password_verify($oldSenha, $current_user->senha)) {
            $this->session->set_flashdata('error', 'A senha atual não corresponde com a senha informada.');
            return redirect(site_url('mapos/minhaConta'));
        }

        $result = $this->mapos_model->alterarSenha($senha);

        if ($result) {
            if (multilojas_esta_ativo()) {
                $this->load->library('multilojas_lib');
                $atualizado = $this->mapos_model->getById($this->session->userdata('id_admin'));
                if ($atualizado && ! empty($atualizado->senha)) {
                    $this->multilojas_lib->sincronizarCredenciaisContaGlobal((string) $current_user->email, ['senha_hash' => (string) $atualizado->senha]);
                }
            }
            log_info('Alterou a própria senha de acesso.');
            $this->session->set_flashdata('success', 'Senha alterada com sucesso!');
            return redirect(site_url('mapos/minhaConta'));
        }

        $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar alterar a senha!');
        return redirect(site_url('mapos/minhaConta'));
    }

    public function alterarEmail()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return redirect(site_url('mapos/minhaConta'));
        }

        $usuarioId = (int) $this->session->userdata('id_admin');
        $current_user = $this->mapos_model->getById($usuarioId);

        if (! $current_user) {
            $this->session->set_flashdata('error', 'Ocorreu um erro ao pesquisar usuário!');
            return redirect(site_url('mapos/minhaConta'));
        }

        $novoEmail = mb_strtolower(trim((string) $this->input->post('novoEmail', true)));
        $confirmarEmail = mb_strtolower(trim((string) $this->input->post('confirmarEmail', true)));
        $senhaAtual = (string) $this->input->post('senhaAtualEmail', false);

        if (! filter_var($novoEmail, FILTER_VALIDATE_EMAIL)) {
            $this->session->set_flashdata('error', 'Informe um endereço de e-mail válido.');
            return redirect(site_url('mapos/minhaConta'));
        }

        if ($novoEmail !== $confirmarEmail) {
            $this->session->set_flashdata('error', 'Os endereços de e-mail informados não conferem.');
            return redirect(site_url('mapos/minhaConta'));
        }

        $emailAtual = mb_strtolower(trim((string) ($current_user->email ?? '')));
        if ($novoEmail === $emailAtual) {
            $this->session->set_flashdata('error', 'O novo e-mail deve ser diferente do e-mail atual.');
            return redirect(site_url('mapos/minhaConta'));
        }

        if ($senhaAtual === '' || ! password_verify($senhaAtual, $current_user->senha)) {
            $this->session->set_flashdata('error', 'A senha atual informada está incorreta.');
            return redirect(site_url('mapos/minhaConta'));
        }

        if ($this->mapos_model->emailEmUsoOutroUsuario($novoEmail, $usuarioId)) {
            $this->session->set_flashdata('error', 'Este e-mail já está em uso por outro usuário.');
            return redirect(site_url('mapos/minhaConta'));
        }

        if ($this->mapos_model->alterarEmail($usuarioId, $novoEmail)) {
            $this->session->set_userdata('email_admin', $novoEmail);
            if (multilojas_esta_ativo()) {
                $this->load->library('multilojas_lib');
                $this->multilojas_lib->sincronizarCredenciaisContaGlobal($emailAtual, ['email' => $novoEmail]);
            }
            log_info('Alterou o próprio e-mail de acesso.');
            $this->session->set_flashdata('success', 'E-mail alterado com sucesso!');
            return redirect(site_url('mapos/minhaConta'));
        }

        $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar alterar o e-mail.');
        return redirect(site_url('mapos/minhaConta'));
    }

    public function pesquisar()
    {
        $termo = trim((string) $this->input->get('termo'));
        $permissao = $this->session->userdata('permissao');

        $podeProduto = $this->permission->checkPermission($permissao, 'vProduto');
        $podeServico = $this->permission->checkPermission($permissao, 'vServico');
        $podeOs = $this->permission->checkPermission($permissao, 'vOs');
        $podeCliente = $this->permission->checkPermission($permissao, 'vCliente');

        $data['results'] = ($termo !== '' && ($podeProduto || $podeServico || $podeOs || $podeCliente))
            ? $this->mapos_model->pesquisar($termo)
            : ['produtos' => [], 'servicos' => [], 'os' => [], 'clientes' => []];

        $this->data['produtos'] = $podeProduto ? ($data['results']['produtos'] ?? []) : [];
        $this->data['servicos'] = $podeServico ? ($data['results']['servicos'] ?? []) : [];
        $this->data['os'] = $podeOs ? ($data['results']['os'] ?? []) : [];
        $this->data['clientes'] = $podeCliente ? ($data['results']['clientes'] ?? []) : [];
        $this->data['view'] = 'mapos/pesquisa';

        return $this->layout();
    }

    public function backup()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cBackup')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para efetuar backup.');
            redirect(base_url());
        }

        $mlSlug = multilojas_esta_ativo() ? (multilojas_loja_atual_slug() . '-') : '';
        $this->load->dbutil();
        $prefs = [
            'format' => 'zip',
            'foreign_key_checks' => false,
            'ignore' => ['ci_sessions', 'login_attempts', 'resets_de_senha', 'multilojas_tokens_troca'],
            'filename' => 'backup-' . $mlSlug . date('Y-m-d-H\hi') . '.sql',
        ];

        $backup = $this->dbutil->backup($prefs);

        log_info('Efetuou backup do banco de dados.');

        $this->load->helper('download');
        force_download('backup-' . $mlSlug . date('Y-m-d-H\hi') . '.zip', $backup);
    }

    public function emitente()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cEmitente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar emitente.');
            redirect(base_url());
        }

        $this->data['menuConfiguracoes'] = 'Configuracoes';
        $this->data['dados'] = $this->mapos_model->getEmitente();
        $this->data['view'] = 'mapos/emitente';

        return $this->layout();
    }

    public function do_upload()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cEmitente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar emitente.');
            redirect(base_url());
        }

        $this->load->library('upload');

        $image_upload_folder = FCPATH . multilojas_asset_rel_dir('uploads');

        if (!file_exists($image_upload_folder)) {
            mkdir($image_upload_folder, DIR_WRITE_MODE, true);
        }

        $this->upload_config = [
            'upload_path' => $image_upload_folder,
            'allowed_types' => 'png|jpg|jpeg|bmp|webp',
            'max_size' => 2048,
            'remove_space' => true,
            'encrypt_name' => true,
            'detect_mime' => true,
        ];

        $this->upload->initialize($this->upload_config);

        if (!$this->upload->do_upload()) {
            $upload_error = strip_tags($this->upload->display_errors());
            $this->session->set_flashdata('error', $upload_error !== '' ? $upload_error : 'Erro ao enviar logo. Utilize PNG, JPG, JPEG, BMP ou WebP.');
            redirect(site_url('mapos/emitente'));
            exit();
        } else {
            $file_info = $this->upload->data();
            $imgInfo = @getimagesize($file_info['full_path']);
            if (! $imgInfo || empty($imgInfo[0]) || empty($imgInfo[1])) {
                @unlink($file_info['full_path']);
                $this->session->set_flashdata('error', 'Arquivo enviado não é uma imagem válida.');
                redirect(site_url('mapos/emitente'));
                exit();
            }

            return $file_info['file_name'];
        }
    }

    public function do_upload_user()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cUsuario') && !$this->permission->checkPermission($this->session->userdata('permissao'), 'cEmitente') && !(int) $this->session->userdata('id_admin')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para mudar a foto.');
            redirect(base_url());
        }

        $this->load->library('upload');

        $image_upload_folder = FCPATH . multilojas_asset_rel_dir('userImage') . '/';

        if (!file_exists($image_upload_folder)) {
            mkdir($image_upload_folder, DIR_WRITE_MODE, true);
        }

        $this->upload_config = [
            'upload_path' => $image_upload_folder,
            'allowed_types' => 'png|jpg|jpeg|bmp|webp',
            'max_size' => 2048,
            'remove_space' => true,
            'encrypt_name' => true,
            'detect_mime' => true,
        ];

        $this->upload->initialize($this->upload_config);

        if (!$this->upload->do_upload()) {
            $upload_error = strip_tags($this->upload->display_errors());
            $this->session->set_flashdata('error', $upload_error !== '' ? $upload_error : 'Erro ao enviar foto. Utilize PNG, JPG, JPEG, BMP ou WebP.');
            redirect(site_url('mapos/minhaConta'));
            exit();
        } else {
            $file_info = $this->upload->data();
            $imgInfo = @getimagesize($file_info['full_path']);
            if (! $imgInfo || empty($imgInfo[0]) || empty($imgInfo[1])) {
                @unlink($file_info['full_path']);
                $this->session->set_flashdata('error', 'Arquivo enviado não é uma imagem válida.');
                redirect(site_url('mapos/minhaConta'));
                exit();
            }

            return $file_info['file_name'];
        }
    }

    public function cadastrarEmitente()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cEmitente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar emitente.');
            redirect(base_url());
        }

        $this->load->library('form_validation');
        $this->form_validation->set_rules('nome', 'Razão Social', 'required|trim');
        $this->form_validation->set_rules('cnpj', 'CNPJ', 'required|trim');
        $this->form_validation->set_rules('ie', 'IE', 'trim');
        $this->form_validation->set_rules('cep', 'CEP', 'required|trim');
        $this->form_validation->set_rules('logradouro', 'Logradouro', 'required|trim');
        $this->form_validation->set_rules('numero', 'Número', 'required|trim');
        $this->form_validation->set_rules('bairro', 'Bairro', 'required|trim');
        $this->form_validation->set_rules('cidade', 'Cidade', 'required|trim');
        $this->form_validation->set_rules('uf', 'UF', 'required|trim');
        $this->form_validation->set_rules('telefone', 'Telefone', 'required|trim');
        $this->form_validation->set_rules('email', 'E-mail', 'required|trim');

        if ($this->form_validation->run() == false) {
            $this->session->set_flashdata('error', 'Campos obrigatórios não foram preenchidos.');
            redirect(site_url('mapos/emitente'));
        } else {
            $nome = $this->input->post('nome');
            $cnpj = $this->input->post('cnpj');
            $ie = $this->input->post('ie');
            $cep = $this->input->post('cep');
            $logradouro = $this->input->post('logradouro');
            $numero = $this->input->post('numero');
            $bairro = $this->input->post('bairro');
            $cidade = $this->input->post('cidade');
            $uf = $this->input->post('uf');
            $telefone = $this->input->post('telefone');
            $email = $this->input->post('email');
            $image = $this->do_upload();
            $logo = base_url() . multilojas_asset_rel_dir('uploads') . '/' . $image;

            $retorno = $this->mapos_model->addEmitente($nome, $cnpj, $ie, $cep, $logradouro, $numero, $bairro, $cidade, $uf, $telefone, $email, $logo);
            if ($retorno) {
                $this->load->library('multilojas_lib');
                $this->multilojas_lib->sincronizarEmitenteLojaAtual(['nome' => $nome, 'cnpj' => $cnpj, 'cidade' => $cidade, 'uf' => $uf]);
                $this->session->set_flashdata('success', 'As informações foram inseridas com sucesso.');
                log_info('Adicionou informações de emitente.');
            } else {
                $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar inserir as informações.');
            }
            redirect(site_url('mapos/emitente'));
        }
    }

    public function editarEmitente()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cEmitente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar emitente.');
            redirect(base_url());
        }

        $this->load->library('form_validation');
        $this->form_validation->set_rules('nome', 'Razão Social', 'required|trim');
        $this->form_validation->set_rules('cnpj', 'CNPJ', 'required|trim');
        $this->form_validation->set_rules('ie', 'IE', 'trim');
        $this->form_validation->set_rules('cep', 'CEP', 'required|trim');
        $this->form_validation->set_rules('logradouro', 'Logradouro', 'required|trim');
        $this->form_validation->set_rules('numero', 'Número', 'required|trim');
        $this->form_validation->set_rules('bairro', 'Bairro', 'required|trim');
        $this->form_validation->set_rules('cidade', 'Cidade', 'required|trim');
        $this->form_validation->set_rules('uf', 'UF', 'required|trim');
        $this->form_validation->set_rules('telefone', 'Telefone', 'required|trim');
        $this->form_validation->set_rules('email', 'E-mail', 'required|trim');

        if ($this->form_validation->run() == false) {
            $this->session->set_flashdata('error', 'Campos obrigatórios não foram preenchidos.');
            redirect(site_url('mapos/emitente'));
        } else {
            $nome = $this->input->post('nome');
            $cnpj = $this->input->post('cnpj');
            $ie = $this->input->post('ie');
            $cep = $this->input->post('cep');
            $logradouro = $this->input->post('logradouro');
            $numero = $this->input->post('numero');
            $bairro = $this->input->post('bairro');
            $cidade = $this->input->post('cidade');
            $uf = $this->input->post('uf');
            $telefone = $this->input->post('telefone');
            $email = $this->input->post('email');
            $id = $this->input->post('id');

            $retorno = $this->mapos_model->editEmitente($id, $nome, $cnpj, $ie, $cep, $logradouro, $numero, $bairro, $cidade, $uf, $telefone, $email);
            if ($retorno) {
                $this->load->library('multilojas_lib');
                $this->multilojas_lib->sincronizarEmitenteLojaAtual(['nome' => $nome, 'cnpj' => $cnpj, 'cidade' => $cidade, 'uf' => $uf]);
                $this->session->set_flashdata('success', 'As informações foram alteradas com sucesso.');
                log_info('Alterou informações de emitente.');
            } else {
                $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar alterar as informações.');
            }
            redirect(site_url('mapos/emitente'));
        }
    }

    public function editarLogo()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cEmitente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar emitente.');
            redirect(base_url());
        }

        $id = $this->input->post('id');
        if ($id == null || !is_numeric($id)) {
            $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar alterar a logomarca.');
            redirect(site_url('mapos/emitente'));
        }

        $emitenteAtual = $this->mapos_model->getEmitente();
        $upRel = multilojas_asset_rel_dir('uploads');
        $image = $this->do_upload();
        $logo = base_url() . $upRel . '/' . $image;

        $retorno = $this->mapos_model->editLogo($id, $logo);
        if ($retorno) {
            if ($emitenteAtual && ! empty($emitenteAtual->url_logo)) {
                $logoPath = (string) parse_url((string) $emitenteAtual->url_logo, PHP_URL_PATH);
                $logoAntigo = basename($logoPath);
                if ($logoAntigo !== '' && $logoAntigo !== $image && strpos($logoPath, '/' . $upRel . '/') !== false) {
                    $caminhoAntigo = FCPATH . $upRel . '/' . $logoAntigo;
                    if (is_file($caminhoAntigo)) {
                        @unlink($caminhoAntigo);
                    }
                }
            }
            $this->session->set_flashdata('success', 'As informações foram alteradas com sucesso.');
            log_info('Alterou a logomarca do emitente.');
        } else {
            $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar alterar as informações.');
        }
        redirect(site_url('mapos/emitente'));
    }

    public function uploadUserImage()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cUsuario')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para mudar a foto.');
            redirect(base_url());
        }

        $id = $this->session->userdata('id_admin');
        if ($id == null || !is_numeric($id)) {
            $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar alterar sua foto.');
            redirect(site_url('mapos/minhaConta'));
        }

        $usuario = $this->mapos_model->getById($id);
        $userImgRel = multilojas_asset_rel_dir('userImage');

        if (! empty($usuario->url_image_user)) {
            $oldImgPath = FCPATH . $userImgRel . '/' . basename((string) $usuario->url_image_user);
            if (is_file($oldImgPath)) {
                @unlink($oldImgPath);
            }
        }

        $image = $this->do_upload_user();
        $imageUserPath = $image;
        $retorno = $this->mapos_model->editImageUser($id, $imageUserPath);

        if ($retorno) {
            $this->session->set_userdata('url_image_user', $imageUserPath);
            $this->session->set_userdata('url_image_user_admin', $imageUserPath);
            $this->session->set_flashdata('success', 'Foto alterada com sucesso.');
            log_info('Alterou a Imagem do Usuario.');
        } else {
            $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar alterar sua foto.');
        }
        redirect(site_url('mapos/minhaConta'));
    }

    public function emails()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cEmail')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar fila de e-mails');
            redirect(base_url());
        }

        $this->data['menuConfiguracoes'] = 'Email';

        $this->load->library('pagination');
        $this->load->model('email_model');

        $this->data['configuration']['base_url'] = site_url('mapos/emails/');
        $this->data['configuration']['total_rows'] = $this->email_model->count('email_queue');

        $this->pagination->initialize($this->data['configuration']);

        $this->data['results'] = $this->email_model->get('email_queue', '*', '', $this->data['configuration']['per_page'], $this->uri->segment(3));

        $this->data['view'] = 'emails/emails';

        return $this->layout();
    }

    public function excluirEmail()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cEmail')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir e-mail da fila.');
            redirect(base_url());
        }

        $id = $this->input->post('id');
        if ($id == null) {
            $this->session->set_flashdata('error', 'Erro ao tentar excluir e-mail da fila.');
            redirect(site_url('mapos/emails/'));
        }

        $this->load->model('email_model');
        $this->email_model->delete('email_queue', 'id', $id);

        log_info('Removeu um e-mail da fila de envio. ID: ' . $id);

        $this->session->set_flashdata('success', 'E-mail removido da fila de envio!');
        redirect(site_url('mapos/emails/'));
    }

    public function configurar()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar o sistema');
            redirect(base_url());
        }
        $this->data['menuConfiguracoes'] = 'Sistema';

        $this->load->library('form_validation');
        $this->load->model('mapos_model');
        $this->load->model('produtos_model');
        $this->load->model('vitrine_model');
        $this->load->model('vendedores_model');
        $this->vendedores_model->ensureSchema();

        $this->data['custom_error'] = '';

        $this->form_validation->set_rules('app_name', 'Nome do Sistema', 'required|trim');
        $this->form_validation->set_rules('per_page', 'Registros por página', 'required|numeric|trim');
        $this->form_validation->set_rules('app_theme', 'Tema do Sistema', 'required|trim');
        $this->form_validation->set_rules('os_notification', 'Notificação de OS', 'required|trim');
        $this->form_validation->set_rules('email_automatico', 'Enviar Email Automático', 'required|trim');
        $this->form_validation->set_rules('control_estoque', 'Controle de Estoque', 'required|trim');
        $this->form_validation->set_rules('notifica_whats', 'Notificação Whatsapp', 'required|trim');
        $this->form_validation->set_rules('control_baixa', 'Controle de Baixa', 'required|trim');
        $this->form_validation->set_rules('control_editos', 'Controle de Edição de OS', 'required|trim');
        $this->form_validation->set_rules('control_edit_vendas', 'Controle de Edição de Vendas', 'required|trim');
        $this->form_validation->set_rules('control_datatable', 'Controle de Visualização em DataTables', 'required|trim');
        $this->form_validation->set_rules('os_status_list[]', 'Status ativos de Ordens de Serviço', 'required|trim', ['required' => 'Selecione ao menos um status para Ordens de Serviço!']);
        $this->form_validation->set_rules('vendas_status_list[]', 'Status ativos de Vendas', 'required|trim', ['required' => 'Selecione ao menos um status para Vendas!']);
        $this->form_validation->set_rules('control_2vias', 'Controle Impressão 2 Vias', 'required|trim');
        $this->form_validation->set_rules('pix_key', 'Chave Pix', 'trim|valid_pix_key', [
            'valid_pix_key' => 'Chave Pix inválida!',
        ]);

        if ($this->form_validation->run() == false) {
            $this->data['custom_error'] = (validation_errors() ? '<div class="alert">' . validation_errors() . '</div>' : false);
        } else {
            // Edição do .env
            $dataDotEnv = [
                'IMPRIMIR_ANEXOS' => $this->input->post('imprmirAnexos'),
                'PAYMENT_GATEWAYS_EFI_PRODUCTION' => $this->input->post('PAYMENT_GATEWAYS_EFI_PRODUCTION'),
                'PAYMENT_GATEWAYS_EFI_CREDENTIAIS_CLIENT_ID' => $this->input->post('PAYMENT_GATEWAYS_EFI_CREDENTIAIS_CLIENT_ID'),
                'PAYMENT_GATEWAYS_EFI_CREDENTIAIS_CLIENT_SECRET' => $this->input->post('PAYMENT_GATEWAYS_EFI_CREDENTIAIS_CLIENT_SECRET'),
                'PAYMENT_GATEWAYS_EFI_BOLETO_EXPIRATION' => $this->input->post('PAYMENT_GATEWAYS_EFI_BOLETO_EXPIRATION'),
                'PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_PUBLIC_KEY' => $this->input->post('PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_PUBLIC_KEY'),
                'PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_ACCESS_TOKEN' => $this->input->post('PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_ACCESS_TOKEN'),
                'PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_CLIENT_ID' => $this->input->post('PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_CLIENT_ID'),
                'PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_CLIENT_SECRET' => $this->input->post('PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_CLIENT_SECRET'),
                'PAYMENT_GATEWAYS_MERCADO_PAGO_BOLETO_EXPIRATION' => $this->input->post('PAYMENT_GATEWAYS_MERCADO_PAGO_BOLETO_EXPIRATION'),
                'PAYMENT_GATEWAYS_ASAAS_PRODUCTION' => $this->input->post('PAYMENT_GATEWAYS_ASAAS_PRODUCTION'),
                'PAYMENT_GATEWAYS_ASAAS_NOTIFY' => $this->input->post('PAYMENT_GATEWAYS_ASAAS_NOTIFY'),
                'PAYMENT_GATEWAYS_ASAAS_CREDENTIAIS_API_KEY' => $this->input->post('PAYMENT_GATEWAYS_ASAAS_CREDENTIAIS_API_KEY'),
                'PAYMENT_GATEWAYS_ASAAS_BOLETO_EXPIRATION' => $this->input->post('PAYMENT_GATEWAYS_ASAAS_BOLETO_EXPIRATION'),
                'API_ENABLED' => $this->input->post('apiEnabled'),
                'API_TOKEN_EXPIRE_TIME' => $this->input->post('apiExpireTime'),
                'API_JWT_KEY' => $this->input->post('resetJwtToken'),
                'EMAIL_PROTOCOL' => $this->input->post('EMAIL_PROTOCOL'),
                'EMAIL_SMTP_HOST' => $this->input->post('EMAIL_SMTP_HOST'),
                'EMAIL_SMTP_CRYPTO' => $this->input->post('EMAIL_SMTP_CRYPTO'),
                'EMAIL_SMTP_PORT' => $this->input->post('EMAIL_SMTP_PORT'),
                'EMAIL_SMTP_USER' => $this->input->post('EMAIL_SMTP_USER'),
                'EMAIL_SMTP_PASS' => $this->input->post('EMAIL_SMTP_PASS'),
            ];

            if (! empty($this->data['is_admin_mestre']) && ! $this->editDontEnv($dataDotEnv)) {
                $this->data['custom_error'] = '<div class="alert">Falha ao editar o .env</div>';
            }
            // FIM Edição do .env

            $todosStatusValidos = MY_Controller::getTodosStatusSistema();
            $postStatusList = $this->input->post('os_status_list');
            $statusListSanitizados = [];
            if (is_array($postStatusList)) {
                foreach ($todosStatusValidos as $stCanon) {
                    if (in_array($stCanon, $postStatusList, true)) {
                        $statusListSanitizados[] = $stCanon;
                    }
                }
            }
            if (empty($statusListSanitizados)) {
                $statusListSanitizados = $todosStatusValidos;
            }

            $postVendasStatusList = $this->input->post('vendas_status_list');
            $vendasStatusSanitizados = [];
            if (is_array($postVendasStatusList)) {
                foreach ($todosStatusValidos as $stCanon) {
                    if (in_array($stCanon, $postVendasStatusList, true)) {
                        $vendasStatusSanitizados[] = $stCanon;
                    }
                }
            }
            if (empty($vendasStatusSanitizados)) {
                $vendasStatusSanitizados = $statusListSanitizados;
            }

            $data = [
                'app_name' => $this->input->post('app_name'),
                'per_page' => $this->input->post('per_page'),
                'app_theme' => $this->input->post('app_theme'),
                'os_notification' => $this->input->post('os_notification'),
                'email_automatico' => $this->input->post('email_automatico'),
                'control_estoque' => $this->input->post('control_estoque'),
                'notifica_whats' => $this->input->post('notifica_whats'),
                'control_baixa' => $this->input->post('control_baixa'),
                'control_editos' => $this->input->post('control_editos'),
                'control_edit_vendas' => $this->input->post('control_edit_vendas'),
                'control_datatable' => $this->input->post('control_datatable'),
                'pix_key' => $this->input->post('pix_key'),
                'os_status_list' => json_encode($statusListSanitizados, JSON_UNESCAPED_UNICODE),
                'vendas_status_list' => json_encode($vendasStatusSanitizados, JSON_UNESCAPED_UNICODE),
                'control_2vias' => $this->input->post('control_2vias'),
            ];
            if ($this->input->post('comissao_cfg_submitted') == '1') {
                $data['comissao_lancar_financeiro'] = $this->input->post('comissao_lancar_financeiro') ? '1' : '0';
                $data['comissao_metas_ativo'] = $this->input->post('comissao_metas_ativo') ? '1' : '0';
                $data['comissao_exibir_coluna_listagens'] = $this->input->post('comissao_exibir_coluna_listagens') ? '1' : '0';
                $data['comissao_abater_lucro'] = $this->input->post('comissao_abater_lucro') ? '1' : '0';
                $data['comissao_ajuste_movimento'] = $this->input->post('comissao_ajuste_movimento') ? '1' : '0';
                $data['comissao_carteira_proporcional'] = $this->input->post('comissao_carteira_proporcional') ? '1' : '0';
            }
            if ($this->input->post('labs_cfg_submitted') == '1') {
                $data['labs_menu_submenus'] = $this->input->post('labs_menu_submenus') ? '1' : '0';
            }
            if ($this->mapos_model->saveConfiguracao($data) == true) {
                if ($this->input->post('comissao_cfg_submitted') == '1') {
                    $mapaPadrao = $this->input->post('comissao_usuario_padrao');
                    $this->vendedores_model->salvarVendedoresPadraoUsuarios(is_array($mapaPadrao) ? $mapaPadrao : []);
                }
                $catJsonPost = $this->input->post('produtos_categorias_json');
                if ($catJsonPost !== null) {
                    $catsDecoded = json_decode((string) $catJsonPost, true);
                    if (is_array($catsDecoded)) {
                        $this->produtos_model->saveCategorias($catsDecoded);
                    }
                }
                if ($this->input->post('vit_routing_submitted') == '1') {
                    $this->vitrine_model->salvarConfig([
                        'routing_mode' => $this->input->post('vit_routing_mode') === 'vitrine_root' ? 'vitrine_root' : 'erp_root',
                        'dominio_principal' => trim((string) $this->input->post('vit_dominio_principal')),
                        'subdominio_painel' => trim((string) $this->input->post('vit_subdominio_painel')),
                        'subdominio_loja' => trim((string) $this->input->post('vit_subdominio_loja')),
                        'aceitar_subdominios' => $this->input->post('vit_aceitar_subdominios') ? 1 : 0,
                        'urls_amigaveis' => $this->input->post('vit_urls_amigaveis') ? 1 : 0,
                    ]);
                }
                if ($this->input->post('maquininha_taxas_submitted') == '1') {
                    $this->load->library('Faturamento_lib');
                    Faturamento_lib::ensureMaquininhaSchema($this->db);
                    $taxasPost = [
                        'pix' => $this->input->post('maquininha_taxa_pix'),
                        'debito' => $this->input->post('maquininha_taxa_debito'),
                        'credito' => $this->input->post('maquininha_taxa_credito'),
                    ];
                    $taxasNorm = Faturamento_lib::normalizarTaxasMaquininha($taxasPost);
                    $maqUpsert = [
                        'maquininha_taxas_ativo' => $this->input->post('maquininha_taxas_ativo') ? '1' : '0',
                        'maquininha_taxas_json' => json_encode($taxasNorm, JSON_UNESCAPED_UNICODE),
                    ];
                    foreach ($maqUpsert as $cfgKey => $cfgVal) {
                        $existsCfg = $this->db->where('config', $cfgKey)->limit(1)->get('configuracoes')->row();
                        if ($existsCfg) {
                            $this->db->where('config', $cfgKey)->update('configuracoes', ['valor' => $cfgVal]);
                        } else {
                            $this->db->insert('configuracoes', ['config' => $cfgKey, 'valor' => $cfgVal]);
                        }
                    }
                }
                $this->session->set_flashdata('success', 'Configurações do sistema atualizadas com sucesso!');
                redirect(site_url('mapos/configurar'));
            } else {
                $this->data['custom_error'] = '<div class="alert">Ocorreu um errro.</div>';
            }
        }

        $this->load->library('zip_updater');
        $limits = $this->zip_updater->getServerUploadLimits();
        $this->data['ota_zip_supported'] = class_exists('ZipArchive');
        $this->data['ota_upload_max_bytes'] = $limits['effective_bytes'];
        $this->data['ota_upload_max_label'] = $limits['effective_label'];
        $this->data['ota_max_client_bytes'] = 200 * 1024 * 1024;
        $this->data['ota_max_client_label'] = '200 MB';
        $this->data['ota_ini_upload'] = $limits['upload_max_filesize'];
        $this->data['ota_ini_post'] = $limits['post_max_size'];
        $this->data['ota_result'] = $this->session->flashdata('ota_result');

        $this->load->library('github_updater');
        $this->data['github_cfg'] = $this->github_updater->getSettings($this->data['configuration'], false);
        $this->data['github_status'] = $this->github_updater->getCachedStatus($this->data['configuration']);
        $this->data['github_backups'] = $this->github_updater->listPreUpdateBackups();

        $this->load->library('backup_auto_lib');
        $this->data['backup_auto_cfg'] = $this->backup_auto_lib->getConfig();
        $this->data['backup_auto_historico'] = $this->backup_auto_lib->getHistorico();
        $this->data['backup_zip_supported'] = class_exists('ZipArchive');
        $this->data['backup_multilojas_lista'] = [];

        $vitCfg = $this->vitrine_model->getConfig();
        $this->data['vit_config'] = $vitCfg;
        $this->data['vit_diagnostico'] = $this->vitrine_model->diagnosticarHospedagem();
        $this->data['vit_url_publica'] = Vitrine_model::urlVitrineBase($vitCfg);

        $this->data['categorias_produto'] = $this->produtos_model->getCategorias();
        $this->data['comissao_vendedores_ativos'] = $this->vendedores_model->getAtivos();
        $this->data['comissao_usuarios_lista'] = $this->db->select('idUsuarios, nome, email, situacao, vendedor_padrao_id')
            ->from('usuarios')
            ->order_by('situacao', 'DESC')
            ->order_by('nome', 'ASC')
            ->get()
            ->result();

        if (! empty($this->data['is_admin_mestre'])) {
            $this->load->library('multilojas_lib');
            $this->multilojas_lib->ensureSchema();
            $matrizDb = $this->multilojas_lib->getMatrizDb();
            $this->data['multilojas_painel'] = [
                'config' => $this->multilojas_lib->getConfigGeral(),
                'resumo' => $this->multilojas_lib->obterResumoExecutivoRede(),
                'usuarios_matriz' => $matrizDb->select('idUsuarios, nome, email, permissoes_id, situacao')->order_by('situacao', 'DESC')->order_by('nome', 'ASC')->get('usuarios')->result_array(),
                'permissoes' => $matrizDb->select('idPermissao, nome')->where('situacao', 1)->order_by('idPermissao', 'ASC')->get('permissoes')->result_array(),
            ];
            if (multilojas_esta_ativo()) {
                $todasLojas = $this->multilojas_lib->listarTodasLojas();
                $listaBkp = [];
                foreach ($todasLojas as $lj) {
                    if (isset($lj['ativo']) && (int) $lj['ativo'] === 0) {
                        continue;
                    }
                    $ljId = (int) ($lj['id'] ?? 0);
                    if ($ljId <= 0) {
                        continue;
                    }
                    $listaBkp[] = [
                        'id' => $ljId,
                        'nome' => html_entity_decode((string) ($lj['nome'] ?? ('Loja ' . $ljId)), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                        'slug' => (string) ($lj['slug'] ?? ('loja-' . $ljId)),
                        'url' => site_url('multilojas/backupLoja/' . $ljId),
                    ];
                }
                $this->data['backup_multilojas_lista'] = $listaBkp;
            }
        }

        $this->data['view'] = 'mapos/configurar';

        return $this->layout();
    }

    public function atualizarBanco()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar o sistema');
            redirect(base_url());
        }

        $this->load->library('migration');

        if ($this->migration->latest() === false) {
            $this->session->set_flashdata('error', $this->migration->error_string());
        } else {
            $this->session->set_flashdata('success', 'Banco de dados atualizado com sucesso!');
        }

        return redirect(site_url('mapos/configurar'));
    }

    public function atualizarMapos()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar o sistema');
            redirect(base_url());
        }

        return redirect(site_url('mapos/configurar?tab=atualizacoes'));
    }

    /**
     * Consulta o GitHub por novas versões (com cache TTL ou force=1) e retorna JSON.
     */
    public function verificarAtualizacaoGithub()
    {
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Você não tem permissão para verificar atualizações do sistema.',
            ], 403);
        }

        $force = $this->input->get('force') === '1' || $this->input->post('force') === '1';
        $this->load->library('github_updater');
        $status = $this->github_updater->checkForUpdate($force);

        return $this->jsonOtaResponse($status, 200);
    }

    /**
     * Salva configurações do repositório e canal de atualização do GitHub via AJAX.
     */
    public function salvarConfigGithub()
    {
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Você não tem permissão para configurar o sistema.',
            ], 403);
        }

        if (strtoupper((string) $this->input->server('REQUEST_METHOD')) !== 'POST') {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Método de requisição inválido.',
            ], 405);
        }

        $this->load->library('github_updater');
        $saveRes = $this->github_updater->saveSettings([
            'github_user' => $this->input->post('github_user'),
            'github_repo' => $this->input->post('github_repo'),
            'github_branch' => $this->input->post('github_branch'),
            'github_channel' => $this->input->post('github_channel'),
            'github_auto_check' => $this->input->post('github_auto_check') === '1',
            'github_token' => $this->input->post('github_token', false),
            'clear_token' => $this->input->post('clear_token') === '1',
        ]);

        if (empty($saveRes['success'])) {
            return $this->jsonOtaResponse($saveRes, 422);
        }

        $status = $this->github_updater->checkForUpdate(true);
        $saveRes['status'] = $status;

        log_info('Atualizou configurações de atualização via GitHub (' . ($saveRes['settings']['repo_slug'] ?? '') . ', canal: ' . ($saveRes['settings']['github_channel'] ?? 'stable') . ').');

        return $this->jsonOtaResponse($saveRes, 200);
    }

    /**
     * Desbloqueia ou tranca os canais experimentais Beta/Canary (Easter Egg).
     */
    public function desbloquearCanaisGithub()
    {
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Você não tem permissão para configurar o sistema.',
            ], 403);
        }

        if (strtoupper((string) $this->input->server('REQUEST_METHOD')) !== 'POST') {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Método de requisição inválido.',
            ], 405);
        }

        $action = strtolower(trim((string) $this->input->post('action')));
        $unlock = $action !== 'lock';

        $this->load->library('github_updater');
        $res = $this->github_updater->setChannelsUnlocked($unlock);
        if (! empty($res['success'])) {
            $res['status'] = $this->github_updater->checkForUpdate(true);
            log_info($unlock ? 'Desbloqueou canais Beta/Canary do atualizador GitHub.' : 'Ocultou canais Beta/Canary do atualizador GitHub.');
        }

        return $this->jsonOtaResponse($res, ! empty($res['success']) ? 200 : 500);
    }

    /**
     * Baixa e aplica a atualização online mais recente do GitHub.
     */
    public function aplicarAtualizacaoGithub()
    {
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Você não tem permissão para atualizar o sistema.',
            ], 403);
        }

        if (strtoupper((string) $this->input->server('REQUEST_METHOD')) !== 'POST') {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Método de requisição inválido.',
            ], 405);
        }

        $options = [
            'preservar_sql_env' => $this->input->post('preservar_sql_env') === '1',
            'preservar_assets_midias' => $this->input->post('preservar_assets_midias') === '1',
            'preservar_htaccess' => $this->input->post('preservar_htaccess') === '1',
            'backup_before_update' => $this->input->post('backup_before_update') === '1',
            'run_migrations' => $this->input->post('run_migrations') === '1',
        ];

        $this->load->library('github_updater');
        $result = $this->github_updater->applyUpdate($options);

        if (! empty($result['success'])) {
            $this->session->set_flashdata('ota_result', $result);
            log_info(
                'Aplicou atualização online via GitHub (' . ($result['installed_tag'] ?? '') . '): '
                . (int) ($result['updated_count'] ?? 0) . ' atualizado(s), '
                . (int) ($result['preserved_count'] ?? 0) . ' preservado(s).'
                . (! empty($result['backup_file']) ? (' Backup: ' . $result['backup_file']) : '')
            );
        }

        $code = ! empty($result['success']) ? 200 : (! empty($result['up_to_date']) ? 200 : 422);
        return $this->jsonOtaResponse($result, $code);
    }

    /**
     * Retorna em JSON o histórico de releases do GitHub compatíveis com o canal ativo.
     */
    public function historicoVersoesGithub()
    {
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Você não tem permissão para consultar o histórico de versões.',
            ], 403);
        }

        $this->load->library('github_updater');
        $history = $this->github_updater->getReleaseHistory(15);

        return $this->jsonOtaResponse($history, 200);
    }

    /**
     * Faz download seguro de um backup pré-atualização salvo em application/cache/gh_backups.
     */
    public function baixarBackupGithub($fileName = '')
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para baixar backups do sistema.');
            return redirect(base_url());
        }

        $this->load->library('github_updater');
        $fullPath = $this->github_updater->resolveBackupFilePath(rawurldecode((string) $fileName));
        if ($fullPath === null) {
            show_404();
            return;
        }

        $this->load->helper('download');
        force_download(basename($fullPath), @file_get_contents($fullPath));
    }

    public function atualizarMaposZip()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar o sistema');
            redirect(base_url());
        }

        $this->load->library('zip_updater');
        $limits = $this->zip_updater->getServerUploadLimits();

        if (strtoupper((string) $this->input->server('REQUEST_METHOD')) !== 'POST' || $this->input->post('ota_form_submitted') !== '1') {
            $this->session->set_flashdata(
                'error',
                'Envio inválido ou o arquivo ultrapassou o limite do servidor (' . $limits['effective_label'] . '). Para pacotes grandes, utilize o arquivo OTA Parcial.'
            );

            return redirect(site_url('mapos/configurar?tab=atualizacoes'));
        }

        if (!isset($_FILES['arquivo_zip']) || !is_array($_FILES['arquivo_zip'])) {
            $this->session->set_flashdata('error', 'Nenhum arquivo ZIP foi enviado.');

            return redirect(site_url('mapos/configurar?tab=atualizacoes'));
        }

        $file = $_FILES['arquivo_zip'];
        $uploadError = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;

        if ($uploadError !== UPLOAD_ERR_OK) {
            switch ($uploadError) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    $msg = 'O arquivo ZIP excede o limite de upload do servidor (' . $limits['effective_label'] . '). Utilize o pacote OTA Parcial ou aumente upload_max_filesize/post_max_size no PHP.';
                    break;
                case UPLOAD_ERR_PARTIAL:
                    $msg = 'O envio do arquivo ZIP foi interrompido antes de concluir. Tente novamente.';
                    break;
                case UPLOAD_ERR_NO_FILE:
                    $msg = 'Selecione um arquivo .zip para aplicar a atualização.';
                    break;
                case UPLOAD_ERR_NO_TMP_DIR:
                    $msg = 'Pasta temporária de upload ausente no servidor.';
                    break;
                case UPLOAD_ERR_CANT_WRITE:
                    $msg = 'Falha ao gravar o arquivo enviado em disco.';
                    break;
                case UPLOAD_ERR_EXTENSION:
                    $msg = 'Uma extensão do PHP bloqueou o envio do arquivo.';
                    break;
                default:
                    $msg = 'Erro desconhecido ao enviar o arquivo ZIP (código ' . $uploadError . ').';
                    break;
            }
            $this->session->set_flashdata('error', $msg);

            return redirect(site_url('mapos/configurar?tab=atualizacoes'));
        }

        $origName = (string) ($file['name'] ?? '');
        $tmpPath = (string) ($file['tmp_name'] ?? '');

        if (strtolower((string) pathinfo($origName, PATHINFO_EXTENSION)) !== 'zip') {
            $this->session->set_flashdata('error', 'Formato inválido. Selecione um arquivo com extensão .zip.');

            return redirect(site_url('mapos/configurar?tab=atualizacoes'));
        }

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            $this->session->set_flashdata('error', 'Arquivo temporário de upload inválido ou não encontrado.');

            return redirect(site_url('mapos/configurar?tab=atualizacoes'));
        }

        $options = [
            'preservar_sql_env' => $this->input->post('preservar_sql_env') === '1',
            'preservar_assets_midias' => $this->input->post('preservar_assets_midias') === '1',
            'preservar_assets_total' => false,
            'preservar_htaccess' => $this->input->post('preservar_htaccess') === '1',
        ];

        $result = $this->zip_updater->apply($tmpPath, $origName, $options);
        $this->session->set_flashdata('ota_result', $result);

        if (!empty($result['success'])) {
            log_info(
                'Aplicou atualização offline via ZIP (' . ($result['zip_name'] ?? $origName) . '): '
                . (int) ($result['updated_count'] ?? 0) . ' atualizado(s), '
                . (int) ($result['preserved_count'] ?? 0) . ' preservado(s).'
            );
            $this->session->set_flashdata('success', $result['message']);
        } else {
            $this->session->set_flashdata('error', $result['message']);
        }

        return redirect(site_url('mapos/configurar?tab=atualizacoes'));
    }

    private function jsonOtaResponse(array $payload, $statusCode = 200)
    {
        if (isset($this->security)) {
            $payload['csrf_token_name'] = $this->security->get_csrf_token_name();
            $payload['csrf_hash'] = $this->security->get_csrf_hash();
        }

        return $this->output
            ->set_status_header((int) $statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    /**
     * Recebe e aplica um mini-lote ZIP enviado via AJAX pelo splitter do navegador.
     */
    public function atualizarMaposZipLote()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Você não tem permissão para configurar o sistema.',
            ], 403);
        }

        $this->load->library('zip_updater');
        $limits = $this->zip_updater->getServerUploadLimits();

        if (strtoupper((string) $this->input->server('REQUEST_METHOD')) !== 'POST') {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Método de requisição inválido.',
            ], 405);
        }

        if (!isset($_FILES['arquivo_zip']) || !is_array($_FILES['arquivo_zip'])) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Nenhum mini-lote ZIP recebido (verifique se o limite do servidor ' . $limits['effective_label'] . ' foi excedido).',
            ], 400);
        }

        $file = $_FILES['arquivo_zip'];
        $uploadError = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
        if ($uploadError !== UPLOAD_ERR_OK) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Falha no upload do lote ZIP (código ' . $uploadError . '). Limite do servidor: ' . $limits['effective_label'] . '.',
            ], 400);
        }

        $origName = (string) ($file['name'] ?? 'lote.zip');
        $tmpPath = (string) ($file['tmp_name'] ?? '');

        if (strtolower((string) pathinfo($origName, PATHINFO_EXTENSION)) !== 'zip') {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Formato inválido para lote OTA.',
            ], 400);
        }

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Arquivo temporário do lote inválido ou não encontrado.',
            ], 400);
        }

        $options = [
            'preservar_sql_env' => $this->input->post('preservar_sql_env') === '1',
            'preservar_assets_midias' => $this->input->post('preservar_assets_midias') === '1',
            'preservar_assets_total' => false,
            'preservar_htaccess' => $this->input->post('preservar_htaccess') === '1',
            'reset_opcache' => $this->input->post('is_final') === '1',
        ];

        $result = $this->zip_updater->apply($tmpPath, $origName, $options);

        return $this->jsonOtaResponse($result, !empty($result['success']) ? 200 : 422);
    }

    /**
     * Recebe um pedaço (chunk) de um arquivo individual grande em mini-ZIP, remonta em arquivo temporário
     * e aplica no último pedaço sem exceder o limite por requisição do servidor.
     */
    public function atualizarMaposZipChunk()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Você não tem permissão para configurar o sistema.',
            ], 403);
        }

        $this->load->library('zip_updater');
        $limits = $this->zip_updater->getServerUploadLimits();

        if (strtoupper((string) $this->input->server('REQUEST_METHOD')) !== 'POST') {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Método de requisição inválido.',
            ], 405);
        }

        if (!isset($_FILES['chunk_blob']) || !is_array($_FILES['chunk_blob'])) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Nenhum pedaço de arquivo recebido (limite do servidor: ' . $limits['effective_label'] . ').',
            ], 400);
        }

        $file = $_FILES['chunk_blob'];
        $uploadError = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
        if ($uploadError !== UPLOAD_ERR_OK) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Falha no upload do pedaço (código ' . $uploadError . '). Limite do servidor: ' . $limits['effective_label'] . '.',
            ], 400);
        }

        $tmpChunk = (string) ($file['tmp_name'] ?? '');
        if ($tmpChunk === '' || !is_uploaded_file($tmpChunk)) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Arquivo temporário do pedaço inválido ou não encontrado.',
            ], 400);
        }

        $uploadId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $this->input->post('upload_id'));
        if ($uploadId === '' || strlen($uploadId) > 64) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Identificador de envio em pedaços inválido.',
            ], 400);
        }

        $chunkIndex = (int) $this->input->post('chunk_index');
        $chunkTotal = (int) $this->input->post('chunk_total');
        if ($chunkTotal < 1 || $chunkIndex < 0 || $chunkIndex >= $chunkTotal) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Índice de pedaço inválido.',
            ], 400);
        }

        $relPath = trim((string) $this->input->post('rel_path'));
        $chunkDir = sys_get_temp_dir();
        if (!is_dir($chunkDir) || !is_writable($chunkDir)) {
            $chunkDir = APPPATH . 'cache/ota_chunks';
            if (!is_dir($chunkDir)) {
                @mkdir($chunkDir, 0755, true);
            }
        }
        $chunkDir = rtrim($chunkDir, '/\\');
        if (!is_dir($chunkDir) || !is_writable($chunkDir)) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Diretório temporário sem permissão de escrita para remontar pedaços.',
            ], 500);
        }

        $partPath = $chunkDir . DIRECTORY_SEPARATOR . 'ota_chunk_' . $uploadId . '.part';

        if ($chunkIndex === 0) {
            foreach ((array) @glob($chunkDir . DIRECTORY_SEPARATOR . 'ota_chunk_*.part') as $oldPart) {
                if (is_file($oldPart) && (@filemtime($oldPart) ?: 0) < (time() - 3600)) {
                    @unlink($oldPart);
                }
            }
            $outMode = 'wb';
        } else {
            if (!is_file($partPath)) {
                return $this->jsonOtaResponse([
                    'success' => false,
                    'message' => 'Sessão temporária do arquivo em pedaços expirou ou não foi encontrada.',
                ], 409);
            }
            $outMode = 'ab';
        }

        $inHandle = @fopen($tmpChunk, 'rb');
        $outHandle = @fopen($partPath, $outMode);
        if (!$inHandle || !$outHandle) {
            if ($inHandle) {
                @fclose($inHandle);
            }
            if ($outHandle) {
                @fclose($outHandle);
            }
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Não foi possível gravar o pedaço temporário no servidor.',
            ], 500);
        }

        $copyOk = true;
        while (!feof($inHandle)) {
            $buf = fread($inHandle, 262144);
            if ($buf === false) {
                $copyOk = false;
                break;
            }
            if ($buf !== '' && fwrite($outHandle, $buf) !== strlen($buf)) {
                $copyOk = false;
                break;
            }
        }
        @fclose($inHandle);
        @fclose($outHandle);

        if (!$copyOk) {
            @unlink($partPath);
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Erro ao remontar pedaço no disco temporário.',
            ], 500);
        }

        if ($chunkIndex < ($chunkTotal - 1)) {
            return $this->jsonOtaResponse([
                'success' => true,
                'completed' => false,
                'chunk_index' => $chunkIndex,
                'chunk_total' => $chunkTotal,
            ]);
        }

        $options = [
            'preservar_sql_env' => $this->input->post('preservar_sql_env') === '1',
            'preservar_assets_midias' => $this->input->post('preservar_assets_midias') === '1',
            'preservar_assets_total' => false,
            'preservar_htaccess' => $this->input->post('preservar_htaccess') === '1',
            'reset_opcache' => $this->input->post('is_final') === '1',
        ];

        $result = null;
        try {
            $origLabel = ($relPath !== '' ? basename($relPath) : $uploadId) . '.zip';
            $result = $this->zip_updater->apply($partPath, $origLabel, $options);
        } finally {
            if (is_file($partPath)) {
                @unlink($partPath);
            }
        }

        $updatedCount = (int) ($result['updated_count'] ?? 0);
        $errorCount = (int) ($result['error_count'] ?? 0);
        $errs = is_array($result['errors'] ?? null) ? $result['errors'] : [];
        $onlyExtractionLimitErrors = ($updatedCount === 0 && $errorCount > 0 && !empty($errs));
        if ($onlyExtractionLimitErrors) {
            foreach ($errs as $errLine) {
                if (strpos((string) $errLine, 'Falha ao extrair:') !== 0) {
                    $onlyExtractionLimitErrors = false;
                    break;
                }
            }
        }

        if ($onlyExtractionLimitErrors) {
            return $this->jsonOtaResponse([
                'success' => true,
                'completed' => true,
                'skipped_server_limit' => true,
                'skipped_file' => $relPath !== '' ? $relPath : 'arquivo_grande',
                'updated_count' => 0,
                'error_count' => 0,
                'updated_sample' => [],
                'errors' => [],
                'message' => 'Arquivo recusado pelo limite de tamanho do servidor: ' . ($relPath !== '' ? $relPath : 'arquivo_grande'),
            ]);
        }

        $result['completed'] = true;
        $result['skipped_server_limit'] = false;

        return $this->jsonOtaResponse($result, !empty($result['success']) ? 200 : 422);
    }

    /**
     * Consolida o relatório final de uma atualização aplicada em múltiplos lotes ZIP.
     */
    public function finalizarAtualizacaoZipLote()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Você não tem permissão para configurar o sistema.',
            ], 403);
        }

        if (strtoupper((string) $this->input->server('REQUEST_METHOD')) !== 'POST') {
            return $this->jsonOtaResponse([
                'success' => false,
                'message' => 'Método de requisição inválido.',
            ], 405);
        }

        $decodeSample = function ($raw) {
            if (is_array($raw)) {
                $arr = $raw;
            } else {
                $arr = json_decode((string) $raw, true);
            }
            if (!is_array($arr)) {
                return [];
            }
            return array_slice(array_values(array_map('strval', $arr)), 0, 30);
        };

        $zipName = basename((string) ($this->input->post('zip_name') ?: 'pacote.zip'));
        $updatedCount = max(0, (int) $this->input->post('updated_count'));
        $preservedCount = max(0, (int) $this->input->post('preserved_count'));
        $ignoredCount = max(0, (int) $this->input->post('ignored_count'));
        $skippedLargeCount = max(0, (int) $this->input->post('skipped_large_count'));
        $errorCount = max(0, (int) $this->input->post('error_count'));
        $batchesTotal = max(1, (int) $this->input->post('batches_total'));
        $cancelled = $this->input->post('cancelled') === '1';

        $updatedSample = $decodeSample($this->input->post('updated_sample'));
        $preservedSample = $decodeSample($this->input->post('preserved_sample'));
        $skippedLargeSample = $decodeSample($this->input->post('skipped_large_sample'));
        $errors = $decodeSample($this->input->post('errors'));

        if ($updatedCount > 0 && function_exists('opcache_reset')) {
            @opcache_reset();
        }

        $hasFatalFailure = ($errorCount > 0 && $updatedCount === 0) || $cancelled;
        if ($cancelled) {
            $msg = 'Atualização em lotes cancelada pelo usuário. '
                . $updatedCount . ' arquivo(s) já aplicado(s), '
                . $preservedCount . ' preservado(s).';
        } elseif ($hasFatalFailure) {
            $msg = 'Não foi possível concluir a atualização em lotes: ' . $errorCount . ' erro(s).';
        } else {
            $msg = 'Atualização em ' . $batchesTotal . ' lote(s) concluída! '
                . $updatedCount . ' arquivo(s) atualizado(s), '
                . $preservedCount . ' preservado(s)';
            if ($skippedLargeCount > 0) {
                $msg .= ', ' . $skippedLargeCount . ' não suportado(s) pelo limite de arquivo do servidor';
            }
            if ($errorCount > 0) {
                $msg .= ' (' . $errorCount . ' erro(s))';
            }
            $msg .= '.';
        }

        $otaResult = [
            'success' => !$hasFatalFailure,
            'message' => $msg,
            'zip_name' => $zipName,
            'updated_count' => $updatedCount,
            'preserved_count' => $preservedCount,
            'ignored_count' => $ignoredCount,
            'skipped_large_count' => $skippedLargeCount,
            'error_count' => $errorCount,
            'updated_sample' => $updatedSample,
            'preserved_sample' => $preservedSample,
            'skipped_large_sample' => $skippedLargeSample,
            'errors' => $errors,
        ];

        $this->session->set_flashdata('ota_result', $otaResult);
        if (!$hasFatalFailure) {
            log_info(
                'Aplicou atualização offline em lotes via ZIP (' . $zipName . ', ' . $batchesTotal . ' lote(s)): '
                . $updatedCount . ' atualizado(s), '
                . $preservedCount . ' preservado(s), '
                . $skippedLargeCount . ' não suportado(s) pelo limite do servidor.'
            );
            $this->session->set_flashdata('success', $msg);
        } else {
            $this->session->set_flashdata('error', $msg);
        }

        return $this->jsonOtaResponse([
            'success' => true,
            'redirect_url' => site_url('mapos/configurar?tab=atualizacoes'),
        ]);
    }

    public function calendario()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }
        $this->load->model('os_model');
        $status = $this->input->get('status') ?: null;
        $start = $this->input->get('start') ?: null;
        $end = $this->input->get('end') ?: null;

        $allOs = $this->mapos_model->calendario(
            $start,
            $end,
            $status
        );
        $events = array_map(function ($os) {
            switch ($os->status) {
                case 'Aberto':
                    $cor = '#00cd00';
                    break;
                case 'Negociação':
                    $cor = '#AEB404';
                    break;
                case 'Em Andamento':
                    $cor = '#436eee';
                    break;
                case 'Orçamento':
                    $cor = '#CDB380';
                    break;
                case 'Cancelado':
                    $cor = '#CD0000';
                    break;
                case 'Finalizado':
                    $cor = '#256';
                    break;
                case 'Faturado':
                    $cor = '#B266FF';
                    break;
                case 'Aguardando Peças':
                    $cor = '#FF7F00';
                    break;
                case 'Aprovado':
                    $cor = '#808080';
                    break;
                default:
                    $cor = '#E0E4CC';
                    break;
            }

            return [
                'title' => "OS: {$os->idOs}, Cliente: {$os->nomeCliente}",
                'start' => $os->dataFinal,
                'end' => $os->dataFinal,
                'color' => $cor,
                'extendedProps' => [
                    'id' => $os->idOs,
                    'cliente' => '<b>Cliente:</b> ' . $os->nomeCliente,
                    'dataInicial' => '<b>Data Inicial:</b> ' . date('d/m/Y', strtotime($os->dataInicial)),
                    'dataFinal' => '<b>Data Final:</b> ' . date('d/m/Y', strtotime($os->dataFinal)),
                    'garantia' => '<b>Garantia:</b> ' . $os->garantia . ' dias',
                    'status' => '<b>Status da OS:</b> ' . $os->status,
                    'description' => '<b>Descrição/Produto:</b> ' . strip_tags(html_entity_decode($os->descricaoProduto)),
                    'defeito' => '<b>Defeito:</b> ' . strip_tags(html_entity_decode($os->defeito)),
                    'observacoes' => '<b>Observações:</b> ' . strip_tags(html_entity_decode($os->observacoes)),
                    'total' => '<b>Valor Total:</b> R$ ' . number_format($os->totalProdutos + $os->totalServicos, 2, ',', '.'),
                    'desconto' => '<b>Desconto: </b>R$ ' . number_format($this->desconto(floatval($os->valorTotal), floatval($os->desconto), strval($os->tipo_desconto)), 2, ',', '.'),
                    'valorFaturado' => '<b>Valor Faturado:</b> ' . ($os->faturado ? 'R$ ' . number_format($os->valorTotal - $this->desconto(floatval($os->valorTotal), floatval($os->desconto), strval($os->tipo_desconto)), 2, ',', '.') : 'PENDENTE'),
                    'editar' => $this->os_model->isEditable($os->idOs),
                ],
            ];
        }, $allOs);

        return $this->output
            ->set_content_type('application/json')
            ->set_status_header(200)
            ->set_output(json_encode($events));
    }

    private function desconto(
        float $valorTotal,
        float $desconto,
        string $tipoDesconto
    ) {
        return $tipoDesconto === 'porcento'
            ? $valorTotal * ($desconto / 100)
            : $desconto;
    }

    private function editDontEnv(array $data)
    {
        $env_file_path = dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . '.env';
        $env_file = file_get_contents($env_file_path);

        foreach ($data as $constante => $valor) {
            if (! preg_match('/^[A-Z0-9_]+$/', (string) $constante)) {
                continue;
            }
            $valor = str_replace(["\r", "\n", "\0"], '', (string) $valor);
            if ($constante == 'API_JWT_KEY' && $valor == 'sim') {
                $base64 = base64_encode(random_bytes(32));
                $valor = '"' . $base64 . '"';
                $env_file = str_replace("$constante=" . '"' . $_ENV[$constante] . '"', "$constante={$valor}", $env_file);
            } else {
                if (isset($_ENV[$constante])) {
                    $env_file = str_replace("$constante={$_ENV[$constante]}", "$constante={$valor}", $env_file);
                } else {
                    file_put_contents($env_file_path, $env_file . "\n{$constante}={$valor}\n");
                    $env_file = file_get_contents($env_file_path);
                }
            }
        }
        return file_put_contents($env_file_path, $env_file) ? true : false;
    }

    /**
     * Endpoint JSON da Busca Global Rápida (Ctrl+K / Cmd+K).
     */
    public function buscaRapida()
    {
        $termo = trim((string) $this->input->get('q', true));
        $termoLimpo = ltrim($termo, '# ');
        $len = function_exists('mb_strlen') ? mb_strlen($termoLimpo, 'UTF-8') : strlen($termoLimpo);

        if ($len < 2 && ! (strlen($termoLimpo) >= 1 && ctype_digit($termoLimpo) && strpos($termo, '#') === 0)) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['result' => true, 'grupos' => [], 'total' => 0], JSON_UNESCAPED_UNICODE));
        }
        $termoBuscaSql = $termoLimpo !== '' ? $termoLimpo : $termo;

        $limpar = static function ($texto) {
            return html_entity_decode(trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $texto))), ENT_QUOTES, 'UTF-8');
        };

        $permissao = $this->session->userdata('permissao');
        /** @var mixed $db */
        $db = $this->db;
        $grupos = [];
        $total = 0;

        $normalizarBusca = static function ($texto) {
            $str = mb_strtolower(trim((string) $texto), 'UTF-8');
            $mapaAcentos = [
                'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
                'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
                'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
                'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
                'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
                'ç' => 'c', 'ñ' => 'n',
            ];
            return strtr($str, $mapaAcentos);
        };

        $termoNorm = $normalizarBusca($termo);
        $tokensBusca = array_values(array_filter(preg_split('/\s+/', $termoNorm) ?: [], static fn ($t) => $t !== ''));

        $catalogoConfig = [];
        if ($this->permission->checkPermission($permissao, 'cSistema')) {
            $catalogoConfig[] = [
                'titulo' => 'Configurações · Gerais',
                'subtitulo' => 'Nome do sistema, tema, paginação e preferências gerais',
                'icone' => 'bx-cog',
                'url' => site_url('mapos/configurar?tab=gerais'),
                'keywords' => 'configuracao configuracoes sistema geral gerais tema escuro claro dark white nome registros pagina',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Configurações · Financeiro',
                'subtitulo' => 'Chave Pix, baixa automática, gateways Efí, Mercado Pago e Asaas',
                'icone' => 'bx-wallet',
                'url' => site_url('mapos/configurar?tab=financeiro'),
                'keywords' => 'configuracao configuracoes financeiro pix baixa gateway efi gerencianet mercado pago asaas boleto pagamento saneamento despesas orfas',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Configurações · Produtos',
                'subtitulo' => 'Controle de estoque e categorias de produtos',
                'icone' => 'bx-package',
                'url' => site_url('mapos/configurar?tab=produtos'),
                'keywords' => 'configuracao configuracoes produtos estoque categorias categoria controle',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Configurações · Notificações',
                'subtitulo' => 'Notificações de O.S., e-mail automático e mensagem WhatsApp',
                'icone' => 'bx-bell',
                'url' => site_url('mapos/configurar?tab=notificacoes'),
                'keywords' => 'configuracao configuracoes notificacao notificacoes whatsapp whats mensagem email automatico alerta os',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Configurações · Atualizações',
                'subtitulo' => 'Atualização online via GitHub, histórico de versões e pacote ZIP',
                'icone' => 'bx-cloud-download',
                'url' => site_url('mapos/configurar?tab=atualizacoes'),
                'keywords' => 'configuracao configuracoes atualizacao atualizacoes update github online release beta canary changelog historico versoes ota zip versao sistema instalar pacote',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Configurações · Labs',
                'subtitulo' => 'Recursos experimentais e menu lateral com submenus',
                'icone' => 'bx-test-tube',
                'url' => site_url('mapos/configurar?tab=labs'),
                'keywords' => 'configuracao configuracoes labs experimental recursos submenus menu lateral beta',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Configurações · O.S. e Vendas',
                'subtitulo' => 'Status ativos de O.S. e Vendas, impressão 2 vias e anexos na A4',
                'icone' => 'bx-slider-alt',
                'url' => site_url('mapos/configurar?tab=os'),
                'keywords' => 'configuracao configuracoes os ordem servico vendas status ativos lista impressao 2 vias anexos a4',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Configurações · API',
                'subtitulo' => 'Habilitar API REST, validade do token e chave JWT',
                'icone' => 'bx-code-alt',
                'url' => site_url('mapos/configurar?tab=api'),
                'keywords' => 'configuracao configuracoes api rest token jwt integracao chave expiracao',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Configurações · E-mail',
                'subtitulo' => 'Servidor SMTP, porta, criptografia e autenticação',
                'icone' => 'bx-envelope',
                'url' => site_url('mapos/configurar?tab=email'),
                'keywords' => 'configuracao configuracoes email e-mail smtp host porta ssl tls senha usuario envio',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Configurações · Site e Roteamento',
                'subtitulo' => 'Domínio principal, subdomínios, vitrine na raiz e URLs amigáveis',
                'icone' => 'bx-globe',
                'url' => site_url('mapos/configurar?tab=roteamento'),
                'keywords' => 'configuracao configuracoes site roteamento dominio subdominio url amigavel vitrine loja painel',
            ];
            if (! empty($this->data['is_admin_mestre'])) {
                $catalogoConfig[] = [
                    'titulo' => 'Configurações · Multi-Lojas e Filiais',
                    'subtitulo' => 'Gerenciar unidades, bancos SQL independentes, acessos e transferências',
                    'icone' => 'bx-buildings',
                    'url' => site_url('mapos/configurar?tab=multilojas'),
                    'keywords' => 'configuracao configuracoes multilojas multi lojas filiais unidade unidades banco sql transferir estoque',
                ];
            }
            $catalogoConfig[] = [
                'titulo' => 'Configurações · Comissões',
                'subtitulo' => 'Lançar no financeiro, metas mensais, impacto no lucro e vendedor padrão por usuário',
                'icone' => 'bx-user-check',
                'url' => site_url('mapos/configurar?tab=comissoes'),
                'keywords' => 'configuracao configuracoes comissao comissoes vendedor vendedores meta metas financeiro despesa padrao usuario lucro',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'cUsuario')) {
            $catalogoConfig[] = [
                'titulo' => 'Usuários do Sistema',
                'subtitulo' => 'Gerenciar contas, técnicos e acessos administrativos',
                'icone' => 'bx-group',
                'url' => site_url('usuarios'),
                'keywords' => 'usuarios usuario contas tecnicos equipe configuracoes acesso cadastro',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'cEmitente')) {
            $catalogoConfig[] = [
                'titulo' => 'Dados do Emitente',
                'subtitulo' => 'Logo, CNPJ, endereço e informações da empresa',
                'icone' => 'bx-buildings',
                'url' => site_url('mapos/emitente'),
                'keywords' => 'emitente empresa logo cnpj endereco configuracoes dados',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'cPermissao')) {
            $catalogoConfig[] = [
                'titulo' => 'Permissões e Perfis',
                'subtitulo' => 'Controlar acessos de cada perfil de usuário',
                'icone' => 'bx-shield-quarter',
                'url' => site_url('permissoes'),
                'keywords' => 'permissoes permissao perfis perfil acesso seguranca configuracoes regras',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'cAuditoria')) {
            $catalogoConfig[] = [
                'titulo' => 'Auditoria e Logs',
                'subtitulo' => 'Histórico de ações realizadas no sistema',
                'icone' => 'bx-history',
                'url' => site_url('auditoria'),
                'keywords' => 'auditoria logs historico acoes seguranca registro configuracoes',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'cEmail')) {
            $catalogoConfig[] = [
                'titulo' => 'Fila de E-mails',
                'subtitulo' => 'Consultar e reenviar e-mails pendentes na fila',
                'icone' => 'bx-mail-send',
                'url' => site_url('mapos/emails'),
                'keywords' => 'fila emails e-mails envio reenviar log email configuracoes',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'cBackup')) {
            $catalogoConfig[] = [
                'titulo' => 'Backup do Banco de Dados',
                'subtitulo' => 'Gerar e baixar cópia de segurança do sistema',
                'icone' => 'bx-data',
                'url' => site_url('mapos/backup'),
                'keywords' => 'backup copia seguranca banco dados sql exportacao configuracoes',
            ];
        }
        $catalogoConfig[] = [
            'titulo' => 'Minha Conta',
            'subtitulo' => 'Perfil, foto, tema pessoal, senha, e-mail e 2FA',
            'icone' => 'bx-user-circle',
            'url' => site_url('mapos/minhaConta'),
            'keywords' => 'minha conta perfil senha email foto tema pessoal 2fa autenticacao dois fatores totp',
        ];
        if ($this->permission->checkPermission($permissao, 'vAgenda')) {
            $catalogoConfig[] = [
                'titulo' => 'Agenda & Fluxos',
                'subtitulo' => 'Compromissos, horários e fluxos de trabalho',
                'icone' => 'bx-calendar-event',
                'url' => site_url('agenda'),
                'keywords' => 'agenda fluxos compromissos calendario horarios onibus ics google',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'vChecklist')) {
            $catalogoConfig[] = [
                'titulo' => 'Checklists',
                'subtitulo' => 'Checklists de entrada e saída de equipamentos',
                'icone' => 'bx-check-shield',
                'url' => site_url('checklists'),
                'keywords' => 'checklist checklists entrada saida imei testes aparelho assistencia',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'vGarantia')) {
            $catalogoConfig[] = [
                'titulo' => 'Termos de Garantia',
                'subtitulo' => 'Modelos de termos de garantia para O.S. e vendas',
                'icone' => 'bx-receipt',
                'url' => site_url('garantias'),
                'keywords' => 'garantia garantias termo termos modelo impressao',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'vArquivo')) {
            $catalogoConfig[] = [
                'titulo' => 'Arquivos',
                'subtitulo' => 'Documentos, comprovantes e anexos salvos',
                'icone' => 'bx-box',
                'url' => site_url('arquivos'),
                'keywords' => 'arquivo arquivos documentos anexos upload comprovante',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'vLancamento')) {
            $catalogoConfig[] = [
                'titulo' => 'Contas a Pagar',
                'subtitulo' => 'Títulos, boletos, despesas fixas e baixas parciais',
                'icone' => 'bx-money-withdraw',
                'url' => site_url('contas_pagar'),
                'keywords' => 'contas pagar despesa boleto linha digitavel fornecedor recorrencia fixa baixa parcial',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Despesas Fixas',
                'subtitulo' => 'Recorrências mensais e anuais automáticas',
                'icone' => 'bx-repeat',
                'url' => site_url('contas_pagar?tab=recorrencias'),
                'keywords' => 'despesas fixas recorrentes aluguel internet contador mensal anual',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Caixa & Bancos',
                'subtitulo' => 'Contas, carteiras, transferências e extratos',
                'icone' => 'bx-wallet-alt',
                'url' => site_url('tesouraria'),
                'keywords' => 'tesouraria caixa bancos carteiras saldo transferencia extrato',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Turnos de Caixa PDV',
                'subtitulo' => 'Abertura, sangria, suprimento e fechamento cego',
                'icone' => 'bx-store-alt',
                'url' => site_url('tesouraria?tab=turnos'),
                'keywords' => 'turno caixa pdv sangria suprimento fechamento cego quebra sobra',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Taxas de Maquininha',
                'subtitulo' => 'MDR por bandeira, parcela e prazo de repasse',
                'icone' => 'bx-credit-card',
                'url' => site_url('tesouraria?tab=taxas'),
                'keywords' => 'taxas maquininha mdr cartao bandeira visa master elo credito debito',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Conciliação OFX / CSV',
                'subtitulo' => 'Importar extrato bancário e regras automáticas',
                'icone' => 'bx-git-compare',
                'url' => site_url('tesouraria?tab=conciliacao'),
                'keywords' => 'conciliacao bancaria ofx csv extrato pareamento regra inteligente',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Fluxo de Caixa Projetado',
                'subtitulo' => 'Projeção diária de 30, 60 e 90 dias',
                'icone' => 'bx-line-chart',
                'url' => site_url('tesouraria?tab=fluxo'),
                'keywords' => 'fluxo caixa projetado 30 60 90 dias saldo negativo previsao',
            ];
            $catalogoConfig[] = [
                'titulo' => 'Plano de Contas',
                'subtitulo' => 'Categorias de despesa e centros de custo',
                'icone' => 'bx-sitemap',
                'url' => site_url('contas_pagar?tab=categorias'),
                'keywords' => 'plano contas categorias centros custo dre despesa',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'vCobranca')) {
            $catalogoConfig[] = [
                'titulo' => 'Cobranças',
                'subtitulo' => 'Boletos, links Pix e cobranças emitidas',
                'icone' => 'bx-dollar-circle',
                'url' => site_url('cobrancas/cobrancas'),
                'keywords' => 'cobranca cobrancas boleto pix link pagamento gateway',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'vVitrine')) {
            $catalogoConfig[] = [
                'titulo' => 'Vitrine Online',
                'subtitulo' => 'Catálogo público, banners, estúdio de fotos e domínio da loja',
                'icone' => 'bx-shopping-bag',
                'url' => site_url('vitrine_admin'),
                'keywords' => 'vitrine online loja catalogo banners estudio fotos publico site subdominio',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'vPdv')) {
            $catalogoConfig[] = [
                'titulo' => 'Frente de Caixa',
                'subtitulo' => 'Abrir o PDV para vendas rápidas no balcão',
                'icone' => 'bx-store-alt',
                'url' => site_url('pdv'),
                'keywords' => 'pdv frente caixa balcao venda rapida codigo barras camera',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'vProduto')) {
            $catalogoConfig[] = [
                'titulo' => 'Histórico de Produtos e Estoque',
                'subtitulo' => 'Entradas, saídas, O.S., vendas, devoluções e transferências',
                'icone' => 'bx-history',
                'url' => site_url('produtos'),
                'keywords' => 'historico produto produtos estoque movimentacoes entrada saida transferencia devolucao troca avaria',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'vPedidoCompra')) {
            $catalogoConfig[] = [
                'titulo' => 'Pedido de Compra',
                'subtitulo' => 'Prioridades de compra, pedidos de clientes e devoluções',
                'icone' => 'bx-cart',
                'url' => site_url('pedido_compra'),
                'keywords' => 'pedido compra pecas avaria devolucao fornecedor prioridades conferencia clientes',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'vPosServico')) {
            $catalogoConfig[] = [
                'titulo' => 'Pós-Serviço',
                'subtitulo' => 'Acompanhamento de O.S. concluídas, avaliações e cupons',
                'icone' => 'bx-star',
                'url' => site_url('pos_servico'),
                'keywords' => 'pos servico pos-servico avaliacao google cupom retorno garantia feedback whatsapp',
            ];
        }
        if (
            $this->permission->checkPermission($permissao, 'vVendedores')
            || $this->permission->checkPermission($permissao, 'rDesempenho')
            || $this->permission->checkPermission($permissao, 'cUsuario')
            || $this->permission->checkPermission($permissao, 'cSistema')
        ) {
            $catalogoConfig[] = [
                'titulo' => 'Vendedores & Comissões',
                'subtitulo' => 'Carteira, metas, desempenho e regras de comissão',
                'icone' => 'bx-user-check',
                'url' => site_url('vendedores'),
                'keywords' => 'vendedores vendedor comissao comissoes carteira desempenho metas ranking porcentagem valor lucro cadastro',
            ];
        }

        if (! empty($tokensBusca)) {
            $configMatches = [];
            foreach ($catalogoConfig as $idxCfg => $cfgItem) {
                $tituloNorm = $normalizarBusca($cfgItem['titulo']);
                $subNorm = $normalizarBusca($cfgItem['subtitulo']);
                $kwNorm = $normalizarBusca($cfgItem['keywords']);
                $haystack = $tituloNorm . ' ' . $subNorm . ' ' . $kwNorm;

                $matchedAll = true;
                $score = 0;
                foreach ($tokensBusca as $tk) {
                    if (strpos($haystack, $tk) === false) {
                        $matchedAll = false;
                        break;
                    }
                    if (strpos($tituloNorm, $tk) !== false) {
                        $score += 10;
                    } elseif (strpos($subNorm, $tk) !== false) {
                        $score += 5;
                    } else {
                        $score += 2;
                    }
                }

                if ($matchedAll) {
                    if (strpos($tituloNorm, $termoNorm) !== false) {
                        $score += 20;
                    }
                    $configMatches[] = [
                        'score' => $score,
                        'idx' => $idxCfg,
                        'item' => [
                            'titulo' => $cfgItem['titulo'],
                            'subtitulo' => $cfgItem['subtitulo'],
                            'icone' => $cfgItem['icone'],
                            'url' => $cfgItem['url'],
                        ],
                    ];
                }
            }

            if (! empty($configMatches)) {
                usort($configMatches, static function ($a, $b) {
                    if ($b['score'] !== $a['score']) {
                        return $b['score'] <=> $a['score'];
                    }
                    return $a['idx'] <=> $b['idx'];
                });
                $itensCfg = array_map(static fn ($m) => $m['item'], array_slice($configMatches, 0, 6));
                $total += count($itensCfg);
                $grupos[] = ['chave' => 'configuracoes', 'rotulo' => 'Configurações & Sistema', 'icone' => 'bx-cog', 'itens' => $itensCfg];
            }
        }

        $catalogoRelatorios = [];
        if ($this->permission->checkPermission($permissao, 'rCliente')) {
            $catalogoRelatorios[] = [
                'titulo' => 'Relatório de Clientes',
                'subtitulo' => 'Exportar listagem de clientes em PDF ou XLS',
                'icone' => 'bx-user',
                'url' => site_url('relatorios/clientes'),
                'keywords' => 'relatorio relatorios clientes pdf xls excel exportacao',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'rProduto')) {
            $catalogoRelatorios[] = [
                'titulo' => 'Raio-X de Produtos',
                'subtitulo' => 'Vendas, faturamento, custo médio, margem e lucro por item',
                'icone' => 'bx-analyse',
                'url' => site_url('relatorios/produtos'),
                'keywords' => 'raio x raio-x raiox produtos produto vendas lucro margem custo curva analise faturamento',
            ];
            $catalogoRelatorios[] = [
                'titulo' => 'Relatório de Produtos',
                'subtitulo' => 'Estoque, preços de custo, venda e etiquetas',
                'icone' => 'bx-package',
                'url' => site_url('relatorios/produtos'),
                'keywords' => 'relatorio relatorios produtos estoque custo venda etiquetas pdf xls',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'rServico')) {
            $catalogoRelatorios[] = [
                'titulo' => 'Relatório de Serviços',
                'subtitulo' => 'Exportar catálogo de serviços em PDF ou XLS',
                'icone' => 'bx-wrench',
                'url' => site_url('relatorios/servicos'),
                'keywords' => 'relatorio relatorios servicos pdf xls',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'rOs')) {
            $catalogoRelatorios[] = [
                'titulo' => 'Relatório de Ordens de Serviço',
                'subtitulo' => 'Filtrar O.S. por período, cliente, técnico e status',
                'icone' => 'bx-file',
                'url' => site_url('relatorios/os'),
                'keywords' => 'relatorio relatorios os ordem servico ordens tecnico status pdf xls',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'rVenda')) {
            $catalogoRelatorios[] = [
                'titulo' => 'Relatório de Vendas',
                'subtitulo' => 'Filtrar vendas por período, vendedor, cliente e status',
                'icone' => 'bx-cart-alt',
                'url' => site_url('relatorios/vendas'),
                'keywords' => 'relatorio relatorios vendas venda vendedor faturamento status pdf xls',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'rFinanceiro')) {
            $catalogoRelatorios[] = [
                'titulo' => 'Relatório Financeiro',
                'subtitulo' => 'Receitas, despesas, vencimentos e fluxo de caixa',
                'icone' => 'bx-wallet',
                'url' => site_url('relatorios/financeiro'),
                'keywords' => 'relatorio relatorios financeiro receitas despesas fluxo caixa saldo pdf xls',
            ];
        }
        if (
            $this->permission->checkPermission($permissao, 'rVenda')
            && $this->permission->checkPermission($permissao, 'rOs')
        ) {
            $catalogoRelatorios[] = [
                'titulo' => 'Relatório de SKU',
                'subtitulo' => 'Saída consolidada de itens vendidos em Vendas e O.S.',
                'icone' => 'bx-barcode',
                'url' => site_url('relatorios/sku'),
                'keywords' => 'relatorio relatorios sku pecas vendidos saida vendas os pdf xls',
            ];
        }
        if ($this->permission->checkPermission($permissao, 'rFinanceiro')) {
            $catalogoRelatorios[] = [
                'titulo' => 'Receitas Brutas - MEI',
                'subtitulo' => 'Demonstrativo mensal de receitas brutas para MEI',
                'icone' => 'bx-spreadsheet',
                'url' => site_url('relatorios/receitasBrutasMei'),
                'keywords' => 'relatorio relatorios receitas brutas mei dasn imposto faturamento mensal',
            ];
        }
        if (
            $this->permission->checkPermission($permissao, 'rFinanceiro')
            || $this->permission->checkPermission($permissao, 'rVenda')
            || $this->permission->checkPermission($permissao, 'rOs')
        ) {
            $catalogoRelatorios[] = [
                'titulo' => 'Relatório de Lucro & Comissões',
                'subtitulo' => 'Lucro por item, custo, margem, descontos, avarias e comissão devida',
                'icone' => 'bx-line-chart',
                'url' => site_url('relatorios/lucroComissoes'),
                'keywords' => 'relatorio relatorios lucro lucratividade margem custo comissao comissoes vendedor avarias descontos',
            ];
        }

        if (! empty($tokensBusca) && ! empty($catalogoRelatorios)) {
            $relMatches = [];
            foreach ($catalogoRelatorios as $idxRel => $relItem) {
                $tituloNorm = $normalizarBusca($relItem['titulo']);
                $subNorm = $normalizarBusca($relItem['subtitulo']);
                $kwNorm = $normalizarBusca($relItem['keywords']);
                $haystack = $tituloNorm . ' ' . $subNorm . ' ' . $kwNorm;

                $matchedAll = true;
                $score = 0;
                foreach ($tokensBusca as $tk) {
                    if (strpos($haystack, $tk) === false) {
                        $matchedAll = false;
                        break;
                    }
                    if (strpos($tituloNorm, $tk) !== false) {
                        $score += 10;
                    } elseif (strpos($subNorm, $tk) !== false) {
                        $score += 5;
                    } else {
                        $score += 2;
                    }
                }

                if ($matchedAll) {
                    if (strpos($tituloNorm, $termoNorm) !== false) {
                        $score += 20;
                    }
                    $relMatches[] = [
                        'score' => $score,
                        'idx' => $idxRel,
                        'item' => [
                            'titulo' => $relItem['titulo'],
                            'subtitulo' => $relItem['subtitulo'],
                            'icone' => $relItem['icone'],
                            'url' => $relItem['url'],
                        ],
                    ];
                }
            }

            if (! empty($relMatches)) {
                usort($relMatches, static function ($a, $b) {
                    if ($b['score'] !== $a['score']) {
                        return $b['score'] <=> $a['score'];
                    }
                    return $a['idx'] <=> $b['idx'];
                });
                $itensRel = array_map(static fn ($m) => $m['item'], array_slice($relMatches, 0, 6));
                $total += count($itensRel);
                $grupos[] = ['chave' => 'relatorios', 'rotulo' => 'Relatórios', 'icone' => 'bx-pie-chart-alt-2', 'itens' => $itensRel];
            }
        }

        if ($this->permission->checkPermission($permissao, 'vOs')) {
            $podeEditarOs = $this->permission->checkPermission($permissao, 'eOs');
            $db->select('os.idOs, os.status, os.descricaoProduto, os.defeito, clientes.nomeCliente')
                ->from('os')
                ->join('clientes', 'clientes.idClientes = os.clientes_id', 'left')
                ->group_start()
                ->like('os.idOs', $termoBuscaSql)
                ->or_like('clientes.nomeCliente', $termoBuscaSql)
                ->or_like('os.descricaoProduto', $termoBuscaSql)
                ->or_like('os.defeito', $termoBuscaSql)
                ->or_like('os.laudoTecnico', $termoBuscaSql)
                ->or_like('os.observacoes', $termoBuscaSql)
                ->or_like('os.status', $termoBuscaSql)
                ->group_end()
                ->order_by('os.idOs', 'DESC')
                ->limit(5);
            $rowsOs = $db->get()->result();
            if ($rowsOs) {
                $itens = [];
                foreach ($rowsOs as $r) {
                    $clienteNome = $limpar($r->nomeCliente ?: 'Consumidor Final');
                    $desc = $limpar($r->descricaoProduto ?: $r->defeito);
                    $itens[] = [
                        'titulo' => 'OS #' . (int) $r->idOs . ' · ' . $clienteNome,
                        'subtitulo' => trim(($limpar($r->status) ?: 'Sem status') . ($desc !== '' ? ' — ' . $desc : '')),
                        'url' => site_url(($podeEditarOs ? 'os/editar/' : 'os/visualizar/') . (int) $r->idOs),
                    ];
                }
                $total += count($itens);
                $grupos[] = ['chave' => 'os', 'rotulo' => 'Ordens de Serviço', 'icone' => 'bx-file', 'itens' => $itens];
            }
        }

        if ($this->permission->checkPermission($permissao, 'vVenda')) {
            $podeEditarVenda = $this->permission->checkPermission($permissao, 'eVenda');
            $db->select('vendas.idVendas, vendas.status, vendas.faturado, vendas.dataVenda, vendas.valorTotal, vendas.valor_desconto, clientes.nomeCliente')
                ->from('vendas')
                ->join('clientes', 'clientes.idClientes = vendas.clientes_id', 'left')
                ->group_start()
                ->like('vendas.idVendas', $termoBuscaSql)
                ->or_like('clientes.nomeCliente', $termoBuscaSql)
                ->or_like('vendas.status', $termoBuscaSql)
                ->group_end()
                ->order_by('vendas.idVendas', 'DESC')
                ->limit(5);
            $rowsVendas = $db->get()->result();
            if ($rowsVendas) {
                $itens = [];
                foreach ($rowsVendas as $r) {
                    $clienteNome = $limpar($r->nomeCliente ?: 'Consumidor Final');
                    $valorVenda = (float) (($r->valor_desconto != 0 ? $r->valor_desconto : $r->valorTotal) ?: 0);
                    $dataFmt = ! empty($r->dataVenda) ? date('d/m/Y', strtotime((string) $r->dataVenda)) : '';
                    $itens[] = [
                        'titulo' => 'Venda #' . (int) $r->idVendas . ' · ' . $clienteNome,
                        'subtitulo' => trim(($limpar($r->status) ?: 'Sem status') . ($dataFmt !== '' ? ' · ' . $dataFmt : '')),
                        'preco' => $valorVenda > 0 ? 'R$ ' . number_format($valorVenda, 2, ',', '.') : '',
                        'url' => site_url((($podeEditarVenda && (int) $r->faturado !== 1) ? 'vendas/editar/' : 'vendas/visualizar/') . (int) $r->idVendas),
                    ];
                }
                $total += count($itens);
                $grupos[] = ['chave' => 'vendas', 'rotulo' => 'Vendas', 'icone' => 'bx-cart-alt', 'itens' => $itens];
            }
        }

        if ($this->permission->checkPermission($permissao, 'vCliente')) {
            $db->select('idClientes, nomeCliente, documento, celular, telefone, email')
                ->from('clientes')
                ->group_start()
                ->like('nomeCliente', $termo)
                ->or_like('documento', $termo)
                ->or_like('celular', $termo)
                ->or_like('telefone', $termo)
                ->or_like('email', $termo)
                ->group_end()
                ->order_by('idClientes', 'DESC')
                ->limit(5);
            $rowsCli = $db->get()->result();
            if ($rowsCli) {
                $itens = [];
                foreach ($rowsCli as $r) {
                    $detalhes = array_filter([$limpar($r->documento), $limpar($r->celular ?: $r->telefone), $limpar($r->email)], static fn ($v) => $v !== '');
                    $itens[] = [
                        'titulo' => $limpar($r->nomeCliente),
                        'subtitulo' => $detalhes ? implode(' · ', $detalhes) : 'Cliente #' . (int) $r->idClientes,
                        'url' => site_url('clientes/visualizar/' . (int) $r->idClientes),
                    ];
                }
                $total += count($itens);
                $grupos[] = ['chave' => 'clientes', 'rotulo' => 'Clientes', 'icone' => 'bx-user', 'itens' => $itens];
            }
        }

        if ($this->permission->checkPermission($permissao, 'vProduto')) {
            $hasVarTable = $db->table_exists('produtos_variacoes') && $db->field_exists('tem_variacoes', 'produtos');
            $hasControlaEstoque = $db->field_exists('controla_estoque', 'produtos');
            $selectProd = 'idProdutos, descricao, codDeBarra, estoque, precoVenda';
            if ($hasVarTable) {
                $selectProd .= ', tem_variacoes';
            }
            if ($hasControlaEstoque) {
                $selectProd .= ', controla_estoque';
            }

            $palavrasProd = array_values(array_filter(preg_split('/\s+/', $termo) ?: [], static fn ($w) => $w !== ''));
            if (empty($palavrasProd)) {
                $palavrasProd = [$termo];
            }

            $db->select($selectProd)->from('produtos');
            foreach ($palavrasProd as $word) {
                $db->group_start();
                $db->like('produtos.descricao', $word);
                $db->or_like('produtos.codDeBarra', $word);
                if (ctype_digit($word)) {
                    $db->or_where('produtos.idProdutos', (int) $word);
                }
                if ($hasVarTable) {
                    $db->or_where(
                        'EXISTS (SELECT 1 FROM produtos_variacoes pv WHERE pv.produtos_id = produtos.idProdutos AND pv.nome LIKE ' . $db->escape('%' . $word . '%') . ')',
                        null,
                        false
                    );
                }
                $db->group_end();
            }
            $db->order_by('idProdutos', 'DESC')->limit(6);
            $rowsProd = $db->get()->result();

            if ($rowsProd) {
                $varsMap = [];
                if ($hasVarTable) {
                    $prodIds = array_map(static fn ($rp) => (int) $rp->idProdutos, $rowsProd);
                    $this->load->model('produtos_model');
                    $varsMap = $this->produtos_model->getVariacoesPorProdutos($prodIds);
                }

                $itens = [];
                foreach ($rowsProd as $r) {
                    $prodId = (int) $r->idProdutos;
                    $descLimpa = $limpar($r->descricao);
                    $vars = ($hasVarTable && ! empty($r->tem_variacoes) && ! empty($varsMap[$prodId])) ? $varsMap[$prodId] : [];

                    if (! empty($vars)) {
                        $varsFiltradas = [];
                        foreach ($vars as $v) {
                            $hayVar = $normalizarBusca($descLimpa . ' ' . ($v->nome ?? '') . ' ' . ($r->codDeBarra ?? '') . ' ' . $prodId);
                            $okVar = true;
                            foreach ($tokensBusca as $tk) {
                                if (strpos($hayVar, $tk) === false) {
                                    $okVar = false;
                                    break;
                                }
                            }
                            if ($okVar) {
                                $varsFiltradas[] = $v;
                            }
                        }
                        $varsExibir = ! empty($varsFiltradas) ? $varsFiltradas : $vars;

                        foreach ($varsExibir as $v) {
                            $nomeMarca = $limpar($v->nome ?? '');
                            $precoVar = number_format((float) ($v->precoVenda ?? 0), 2, ',', '.');
                            $ctrlVar = isset($v->controla_estoque) ? ((int) $v->controla_estoque === 1) : true;
                            $estoqueTxt = $ctrlVar ? ('Estoque: ' . (int) ($v->estoque ?? 0)) : 'Sem controle de estoque';
                            $itens[] = [
                                'titulo' => $descLimpa,
                                'badge' => $nomeMarca,
                                'subtitulo' => 'Cód #' . $prodId . ' · ' . $estoqueTxt,
                                'preco' => 'R$ ' . $precoVar,
                                'url' => site_url('produtos/visualizar/' . $prodId),
                            ];
                        }
                    } else {
                        $preco = number_format((float) $r->precoVenda, 2, ',', '.');
                        $ctrlProd = $hasControlaEstoque ? ((int) ($r->controla_estoque ?? 1) === 1) : true;
                        $estoqueTxt = $ctrlProd ? ('Estoque: ' . (int) $r->estoque) : 'Sem controle de estoque';
                        $itens[] = [
                            'titulo' => $descLimpa,
                            'subtitulo' => 'Cód #' . $prodId . ' · ' . $estoqueTxt,
                            'preco' => 'R$ ' . $preco,
                            'url' => site_url('produtos/visualizar/' . $prodId),
                        ];
                    }
                }
                $total += count($itens);
                $grupos[] = ['chave' => 'produtos', 'rotulo' => 'Produtos', 'icone' => 'bx-package', 'itens' => $itens];
            }
        }

        if ($this->permission->checkPermission($permissao, 'vServico')) {
            $podeEditarServ = $this->permission->checkPermission($permissao, 'eServico');
            $db->select('idServicos, nome, descricao, preco')
                ->from('servicos')
                ->group_start()
                ->like('nome', $termo)
                ->or_like('descricao', $termo)
                ->group_end()
                ->order_by('idServicos', 'DESC')
                ->limit(5);
            $rowsServ = $db->get()->result();
            if ($rowsServ) {
                $itens = [];
                foreach ($rowsServ as $r) {
                    $preco = number_format((float) $r->preco, 2, ',', '.');
                    $desc = $limpar($r->descricao);
                    $itens[] = [
                        'titulo' => $limpar($r->nome),
                        'subtitulo' => 'R$ ' . $preco . ($desc !== '' ? ' · ' . $desc : ''),
                        'url' => site_url($podeEditarServ ? 'servicos/editar/' . (int) $r->idServicos : 'servicos'),
                    ];
                }
                $total += count($itens);
                $grupos[] = ['chave' => 'servicos', 'rotulo' => 'Serviços', 'icone' => 'bx-wrench', 'itens' => $itens];
            }
        }

        // --- Novas buscas globais ampliadas (Ctrl+K) ---

        // 1. Lançamentos Financeiros
        if ($this->permission->checkPermission($permissao, 'vLancamento') && $db->table_exists('lancamentos')) {
            try {
                $liqSql = "CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto WHEN COALESCE(desconto, 0) > 0 THEN GREATEST(0, valor - IF(tipo_desconto = 'porcento', (COALESCE(desconto, 0) * valor) / 100, COALESCE(desconto, 0))) ELSE valor END";
                $db->select("idLancamentos, descricao, cliente_fornecedor, tipo, baixado, data_vencimento, forma_pgto, ({$liqSql}) AS valor_liquido", false)
                    ->from('lancamentos')
                    ->group_start()
                    ->like('idLancamentos', $termoBuscaSql)
                    ->or_like('descricao', $termoBuscaSql)
                    ->or_like('cliente_fornecedor', $termoBuscaSql)
                    ->or_like('forma_pgto', $termoBuscaSql)
                    ->or_like('observacoes', $termoBuscaSql)
                    ->group_end()
                    ->order_by('idLancamentos', 'DESC')
                    ->limit(5);
                $rowsLanc = $db->get()->result();
                if ($rowsLanc) {
                    $itens = [];
                    foreach ($rowsLanc as $r) {
                        $tipo = strtolower((string) $r->tipo) === 'receita' ? 'Receita' : 'Despesa';
                        $statusTxt = (int) ($r->baixado ?? 0) === 1 ? 'Pago' : 'Em aberto';
                        $venc = ! empty($r->data_vencimento) ? date('d/m/Y', strtotime((string) $r->data_vencimento)) : '';
                        $pessoa = $limpar($r->cliente_fornecedor ?? '');
                        $subParts = array_filter([$pessoa, $statusTxt, $venc], static fn ($v) => $v !== '');
                        $itens[] = [
                            'titulo' => $limpar($r->descricao ?: ($tipo . ' #' . (int) $r->idLancamentos)),
                            'badge' => $tipo,
                            'subtitulo' => implode(' · ', $subParts),
                            'preco' => 'R$ ' . number_format((float) $r->valor_liquido, 2, ',', '.'),
                            'url' => site_url('financeiro/lancamentos'),
                        ];
                    }
                    $total += count($itens);
                    $grupos[] = ['chave' => 'financeiro', 'rotulo' => 'Financeiro', 'icone' => 'bx-wallet', 'itens' => $itens];
                }
            } catch (\Throwable $e) {
                log_message('debug', 'buscaRapida lancamentos: ' . $e->getMessage());
            }
        }

        // 2. Agenda & Compromissos
        if ($this->permission->checkPermission($permissao, 'vAgenda') && $db->table_exists('agenda_eventos') && $db->table_exists('agenda_fluxos')) {
            try {
                $db->select('ae.id, ae.titulo, ae.local_ou_veiculo, ae.data_inicio, ae.hora_inicio, af.nome AS fluxo_nome')
                    ->from('agenda_eventos ae')
                    ->join('agenda_fluxos af', 'af.id = ae.fluxo_id', 'left')
                    ->where('ae.ativo', 1)
                    ->group_start()
                    ->like('ae.titulo', $termoBuscaSql)
                    ->or_like('ae.local_ou_veiculo', $termoBuscaSql)
                    ->or_like('ae.descricao', $termoBuscaSql)
                    ->group_end()
                    ->order_by('ae.data_inicio', 'DESC')
                    ->limit(5);
                $rowsAg = $db->get()->result();
                if ($rowsAg) {
                    $itens = [];
                    foreach ($rowsAg as $r) {
                        $dt = ! empty($r->data_inicio) ? date('d/m/Y', strtotime((string) $r->data_inicio)) : '';
                        $hr = ! empty($r->hora_inicio) && $r->hora_inicio !== '00:00:00' ? substr((string) $r->hora_inicio, 0, 5) : '';
                        $subParts = array_filter([$limpar($r->local_ou_veiculo ?? ''), trim($dt . ($hr !== '' ? ' ' . $hr : ''))], static fn ($v) => $v !== '');
                        $itens[] = [
                            'titulo' => $limpar($r->titulo ?: 'Compromisso'),
                            'badge' => $limpar($r->fluxo_nome ?? ''),
                            'subtitulo' => implode(' · ', $subParts),
                            'url' => site_url('agenda'),
                        ];
                    }
                    $total += count($itens);
                    $grupos[] = ['chave' => 'agenda', 'rotulo' => 'Agenda', 'icone' => 'bx-calendar-event', 'itens' => $itens];
                }
            } catch (\Throwable $e) {
                log_message('debug', 'buscaRapida agenda: ' . $e->getMessage());
            }
        }

        // 3. Checklists
        if ($this->permission->checkPermission($permissao, 'vChecklist') && $db->table_exists('checklists')) {
            try {
                $db->select('id, os_id, type, client_name, device_model, imei_entry')
                    ->from('checklists')
                    ->group_start()
                    ->like('id', $termoBuscaSql)
                    ->or_like('os_id', $termoBuscaSql)
                    ->or_like('client_name', $termoBuscaSql)
                    ->or_like('device_model', $termoBuscaSql)
                    ->or_like('imei_entry', $termoBuscaSql)
                    ->or_like('observations', $termoBuscaSql)
                    ->group_end()
                    ->order_by('id', 'DESC')
                    ->limit(5);
                $rowsChk = $db->get()->result();
                if ($rowsChk) {
                    $itens = [];
                    foreach ($rowsChk as $r) {
                        $subParts = array_filter([
                            $limpar($r->client_name ?? ''),
                            ! empty($r->os_id) ? 'OS #' . (int) $r->os_id : '',
                            $limpar($r->imei_entry ?? ''),
                        ], static fn ($v) => $v !== '');
                        $tipo = strtolower((string) ($r->type ?? ''));
                        $itens[] = [
                            'titulo' => 'Checklist #' . (int) $r->id . ($r->device_model ? ' · ' . $limpar($r->device_model) : ''),
                            'badge' => $tipo === 'saida' ? 'Saída' : ($tipo === 'entrada' ? 'Entrada' : ''),
                            'subtitulo' => implode(' · ', $subParts),
                            'url' => site_url('checklists'),
                        ];
                    }
                    $total += count($itens);
                    $grupos[] = ['chave' => 'checklists', 'rotulo' => 'Checklists', 'icone' => 'bx-check-shield', 'itens' => $itens];
                }
            } catch (\Throwable $e) {
                log_message('debug', 'buscaRapida checklists: ' . $e->getMessage());
            }
        }

        // 4. Vendedores
        if (
            (
                $this->permission->checkPermission($permissao, 'vVendedores')
                || $this->permission->checkPermission($permissao, 'rDesempenho')
                || $this->permission->checkPermission($permissao, 'cUsuario')
                || $this->permission->checkPermission($permissao, 'cSistema')
            )
            && $db->table_exists('vendedores')
        ) {
            try {
                $db->select('id, nome, telefone, email, tipo_comissao, valor_comissao, situacao')
                    ->from('vendedores')
                    ->group_start()
                    ->like('nome', $termoBuscaSql)
                    ->or_like('telefone', $termoBuscaSql)
                    ->or_like('email', $termoBuscaSql)
                    ->group_end()
                    ->order_by('nome', 'ASC')
                    ->limit(5);
                $rowsVend = $db->get()->result();
                if ($rowsVend) {
                    $itens = [];
                    foreach ($rowsVend as $r) {
                        $val = (float) ($r->valor_comissao ?? 0);
                        $comTxt = (string) ($r->tipo_comissao ?? '') === 'fixo'
                            ? 'R$ ' . number_format($val, 2, ',', '.')
                            : rtrim(rtrim(number_format($val, 2, ',', '.'), '0'), ',') . '%';
                        $subParts = array_filter([
                            'Comissão: ' . $comTxt,
                            $limpar($r->telefone ?? ''),
                            $limpar($r->email ?? ''),
                        ], static fn ($v) => $v !== '');
                        $itens[] = [
                            'titulo' => $limpar($r->nome),
                            'badge' => (int) ($r->situacao ?? 1) === 1 ? 'Ativo' : 'Inativo',
                            'subtitulo' => implode(' · ', $subParts),
                            'url' => site_url('vendedores'),
                        ];
                    }
                    $total += count($itens);
                    $grupos[] = ['chave' => 'vendedores', 'rotulo' => 'Vendedores', 'icone' => 'bx-user-check', 'itens' => $itens];
                }
            } catch (\Throwable $e) {
                log_message('debug', 'buscaRapida vendedores: ' . $e->getMessage());
            }
        }

        // 5. Pedidos de Clientes (Pedido de Compra)
        if ($this->permission->checkPermission($permissao, 'vPedidoCompra') && $db->table_exists('pedidos_compra_itens')) {
            try {
                $db->select('id, descricao, categoria, quantidade')
                    ->from('pedidos_compra_itens')
                    ->where('produto_id IS NULL', null, false)
                    ->group_start()
                    ->like('descricao', $termoBuscaSql)
                    ->or_like('categoria', $termoBuscaSql)
                    ->group_end()
                    ->order_by('id', 'DESC')
                    ->limit(5);
                $rowsPc = $db->get()->result();
                if ($rowsPc) {
                    $itens = [];
                    foreach ($rowsPc as $r) {
                        $cat = $limpar($r->categoria ?? '');
                        $itens[] = [
                            'titulo' => $limpar($r->descricao),
                            'badge' => 'Qtd ' . max(1, (int) ($r->quantidade ?? 1)),
                            'subtitulo' => $cat !== '' ? $cat : 'Pedido de cliente',
                            'url' => site_url('pedido_compra?tab=pedidos'),
                        ];
                    }
                    $total += count($itens);
                    $grupos[] = ['chave' => 'pedidos_compra', 'rotulo' => 'Pedidos de Clientes', 'icone' => 'bx-notepad', 'itens' => $itens];
                }
            } catch (\Throwable $e) {
                log_message('debug', 'buscaRapida pedidos_compra: ' . $e->getMessage());
            }
        }

        // 6. Termos de Garantia
        if ($this->permission->checkPermission($permissao, 'vGarantia') && $db->table_exists('garantias')) {
            try {
                $db->select('idGarantias, refGarantia, textoGarantia')
                    ->from('garantias')
                    ->group_start()
                    ->like('refGarantia', $termoBuscaSql)
                    ->or_like('textoGarantia', $termoBuscaSql)
                    ->group_end()
                    ->order_by('idGarantias', 'DESC')
                    ->limit(4);
                $rowsGar = $db->get()->result();
                if ($rowsGar) {
                    $itens = [];
                    foreach ($rowsGar as $r) {
                        $txt = $limpar($r->textoGarantia ?? '');
                        if (mb_strlen($txt) > 85) {
                            $txt = mb_substr($txt, 0, 82) . '...';
                        }
                        $itens[] = [
                            'titulo' => $limpar($r->refGarantia ?: 'Garantia #' . (int) $r->idGarantias),
                            'subtitulo' => $txt,
                            'url' => site_url('garantias/visualizar/' . (int) $r->idGarantias),
                        ];
                    }
                    $total += count($itens);
                    $grupos[] = ['chave' => 'garantias', 'rotulo' => 'Garantias', 'icone' => 'bx-receipt', 'itens' => $itens];
                }
            } catch (\Throwable $e) {
                log_message('debug', 'buscaRapida garantias: ' . $e->getMessage());
            }
        }

        // 7. Arquivos / Documentos
        if ($this->permission->checkPermission($permissao, 'vArquivo') && $db->table_exists('documentos')) {
            try {
                $db->select('idDocumentos, documento, descricao, categoria')
                    ->from('documentos')
                    ->group_start()
                    ->like('documento', $termoBuscaSql)
                    ->or_like('descricao', $termoBuscaSql)
                    ->or_like('categoria', $termoBuscaSql)
                    ->group_end()
                    ->order_by('idDocumentos', 'DESC')
                    ->limit(4);
                $rowsArq = $db->get()->result();
                if ($rowsArq) {
                    $itens = [];
                    foreach ($rowsArq as $r) {
                        $subParts = array_filter([$limpar($r->categoria ?? ''), $limpar($r->descricao ?? '')], static fn ($v) => $v !== '');
                        $itens[] = [
                            'titulo' => $limpar($r->documento ?: 'Arquivo #' . (int) $r->idDocumentos),
                            'subtitulo' => implode(' · ', $subParts),
                            'url' => site_url('arquivos'),
                        ];
                    }
                    $total += count($itens);
                    $grupos[] = ['chave' => 'arquivos', 'rotulo' => 'Arquivos', 'icone' => 'bx-box', 'itens' => $itens];
                }
            } catch (\Throwable $e) {
                log_message('debug', 'buscaRapida arquivos: ' . $e->getMessage());
            }
        }

        // 8. Cobranças
        if ($this->permission->checkPermission($permissao, 'vCobranca') && $db->table_exists('cobrancas')) {
            try {
                $db->select('cobrancas.idCobranca, cobrancas.charge_id, cobrancas.status, cobrancas.total, cobrancas.message, clientes.nomeCliente')
                    ->from('cobrancas')
                    ->join('clientes', 'clientes.idClientes = cobrancas.clientes_id', 'left')
                    ->group_start()
                    ->like('cobrancas.idCobranca', $termoBuscaSql)
                    ->or_like('cobrancas.charge_id', $termoBuscaSql)
                    ->or_like('cobrancas.status', $termoBuscaSql)
                    ->or_like('cobrancas.message', $termoBuscaSql)
                    ->or_like('clientes.nomeCliente', $termoBuscaSql)
                    ->group_end()
                    ->order_by('cobrancas.idCobranca', 'DESC')
                    ->limit(4);
                $rowsCob = $db->get()->result();
                if ($rowsCob) {
                    $itens = [];
                    foreach ($rowsCob as $r) {
                        $cli = $limpar($r->nomeCliente ?? 'Cliente');
                        $val = ((float) ($r->total ?? 0)) / 100;
                        $itens[] = [
                            'titulo' => 'Cobrança #' . (int) $r->idCobranca . ' · ' . $cli,
                            'badge' => $limpar($r->status ?? ''),
                            'subtitulo' => $limpar($r->message ?? ($r->charge_id ? 'ID ' . $r->charge_id : '')),
                            'preco' => $val > 0 ? 'R$ ' . number_format($val, 2, ',', '.') : '',
                            'url' => site_url('cobrancas/cobrancas'),
                        ];
                    }
                    $total += count($itens);
                    $grupos[] = ['chave' => 'cobrancas', 'rotulo' => 'Cobranças', 'icone' => 'bx-dollar-circle', 'itens' => $itens];
                }
            } catch (\Throwable $e) {
                log_message('debug', 'buscaRapida cobrancas: ' . $e->getMessage());
            }
        }

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode([
                'result' => true,
                'grupos' => $grupos,
                'total' => $total,
            ], JSON_UNESCAPED_UNICODE));
    }

    public function alterarTemaUsuario()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return redirect(site_url('mapos/minhaConta'));
        }

        $usuarioId = (int) $this->session->userdata('id_admin');
        $tema = trim((string) $this->input->post('tema_modo', true));

        if ($this->mapos_model->salvarTemaUsuario($usuarioId, $tema)) {
            $this->session->set_userdata('tema_modo_admin', $tema);
            $this->session->set_flashdata('success', 'Preferência de tema atualizada com sucesso!');
        } else {
            $this->session->set_flashdata('error', 'Tema selecionado inválido.');
        }

        return redirect(site_url('mapos/minhaConta'));
    }

    public function doisFatores()
    {
        $this->mapos_model->ensureTotpSchema();
        $this->load->library('Totp');

        $usuarioId = (int) $this->session->userdata('id_admin');
        $usuario = $this->mapos_model->getById($usuarioId);
        if (! $usuario) {
            return redirect(site_url('mapos/minhaConta'));
        }

        $ativo = ! empty($usuario->totp_ativado_em);
        $qrUri = '';
        $segredoFormatado = '';

        if (! $ativo) {
            $segredo = (string) $this->session->userdata('totp_pendente');
            if ($segredo === '') {
                $segredo = $this->totp->criarSegredo();
                $this->session->set_userdata('totp_pendente', $segredo);
            }
            $qrUri = $this->totp->qrCodeDataUri((string) $usuario->email, $segredo);
            $segredoFormatado = Totp::formatarSegredo($segredo);
        }

        $this->data['dois_fatores_ativo'] = $ativo;
        $this->data['codigos_restantes'] = $ativo ? $this->mapos_model->contarCodigosRecuperacaoDisponiveis($usuarioId) : 0;
        $this->data['novos_codigos'] = $this->session->flashdata('novos_codigos_recuperacao') ?: [];
        $this->data['qr_data_uri'] = $qrUri;
        $this->data['segredo_formatado'] = $segredoFormatado;
        $this->data['view'] = 'mapos/doisFatores';

        return $this->layout();
    }

    public function ativarDoisFatores()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return redirect(site_url('mapos/doisFatores'));
        }

        $this->mapos_model->ensureTotpSchema();
        $this->load->library('Totp');

        $usuarioId = (int) $this->session->userdata('id_admin');
        $usuario = $this->mapos_model->getById($usuarioId);
        $segredo = (string) $this->session->userdata('totp_pendente');

        if (! $usuario || ! empty($usuario->totp_ativado_em) || $segredo === '') {
            $this->session->set_flashdata('error', 'Configuração 2FA expirada. Tente novamente.');
            return redirect(site_url('mapos/doisFatores'));
        }

        $codigo = trim((string) $this->input->post('codigo'));
        $passo = $this->totp->verificar($segredo, $codigo);
        if ($passo === null) {
            $this->session->set_flashdata('error', 'Código de 6 dígitos inválido. Verifique o horário do aparelho e tente novamente.');
            return redirect(site_url('mapos/doisFatores'));
        }

        $codigos = $this->totp->gerarCodigosDeRecuperacao();
        $hashes = array_map([Totp::class, 'hashDoCodigo'], $codigos);

        if ($this->mapos_model->ativarTotp($usuarioId, $this->totp->cifrar($segredo), $hashes, $passo)) {
            $this->session->unset_userdata('totp_pendente');
            $this->session->set_flashdata('novos_codigos_recuperacao', $codigos);
            $this->session->set_flashdata('success', 'Autenticação em Dois Fatores ativada com sucesso!');
            log_info('Ativou autenticação em dois fatores (2FA)');
        } else {
            $this->session->set_flashdata('error', 'Não foi possível ativar o 2FA.');
        }

        return redirect(site_url('mapos/doisFatores'));
    }

    public function gerarCodigosRecuperacao()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return redirect(site_url('mapos/doisFatores'));
        }

        $this->mapos_model->ensureTotpSchema();
        $this->load->library('Totp');

        $usuarioId = (int) $this->session->userdata('id_admin');
        $usuario = $this->mapos_model->getById($usuarioId);
        $senha = (string) $this->input->post('senha');

        if (! $usuario || empty($usuario->totp_ativado_em) || ! password_verify($senha, (string) $usuario->senha)) {
            $this->session->set_flashdata('error', 'Senha atual incorreta.');
            return redirect(site_url('mapos/doisFatores'));
        }

        $codigos = $this->totp->gerarCodigosDeRecuperacao();
        $hashes = array_map([Totp::class, 'hashDoCodigo'], $codigos);
        $this->mapos_model->substituirCodigosRecuperacao($usuarioId, $hashes);

        $this->session->set_flashdata('novos_codigos_recuperacao', $codigos);
        $this->session->set_flashdata('success', 'Novos códigos de recuperação gerados!');
        log_info('Gerou novos códigos de recuperação 2FA');

        return redirect(site_url('mapos/doisFatores'));
    }

    public function desativarDoisFatores()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return redirect(site_url('mapos/doisFatores'));
        }

        $this->mapos_model->ensureTotpSchema();
        $usuarioId = (int) $this->session->userdata('id_admin');
        $usuario = $this->mapos_model->getById($usuarioId);
        $senha = (string) $this->input->post('senha');

        if (! $usuario || empty($usuario->totp_ativado_em) || ! password_verify($senha, (string) $usuario->senha)) {
            $this->session->set_flashdata('error', 'Senha atual incorreta.');
            return redirect(site_url('mapos/doisFatores'));
        }

        $this->mapos_model->desativarTotp($usuarioId);
        $this->session->set_flashdata('success', 'Autenticação em Dois Fatores desativada.');
        log_info('Desativou autenticação em dois fatores (2FA)');

        return redirect(site_url('mapos/doisFatores'));
    }

    /**
     * Identifica despesas automáticas de custo (Vendas/O.S.) que permaneceram órfãs
     * após cancelamentos, exclusões ou remoção de receitas antes da correção de estorno.
     */
    private function listarDespesasOrfas(): array
    {
        $hasOsIdCol = $this->db->field_exists('os_id', 'lancamentos');
        $selectCols = 'idLancamentos, descricao, valor, desconto, tipo_desconto, valor_desconto, data_vencimento, data_pagamento, baixado, cliente_fornecedor, vendas_id';
        if ($hasOsIdCol) {
            $selectCols .= ', os_id';
        }

        $this->db->select($selectCols)
            ->from('lancamentos')
            ->where('tipo', 'despesa')
            ->group_start()
            ->where('cliente_fornecedor', 'Custo Automático')
            ->or_like('descricao', 'Venda Nº ', 'after')
            ->or_like('descricao', 'OS Nº ', 'after')
            ->group_end()
            ->order_by('idLancamentos', 'DESC');

        $rows = $this->db->get()->result() ?: [];
        if (empty($rows)) {
            return [];
        }

        $candidatos = [];
        $vendaIds = [];
        $osIds = [];

        foreach ($rows as $r) {
            $desc = trim((string) ($r->descricao ?? ''));
            $isCustoAuto = trim((string) ($r->cliente_fornecedor ?? '')) === 'Custo Automático';
            $matchesCustoDesc = (bool) preg_match('/^(Venda|OS)\s*N[º°o]?\s*(\d+)\s*-\s*(Produtos|Servi[çc]os)\b/iu', $desc);
            if (! $isCustoAuto && ! $matchesCustoDesc) {
                continue;
            }

            $docTipo = '';
            $docId = 0;
            if (! empty($r->vendas_id)) {
                $docTipo = 'venda';
                $docId = (int) $r->vendas_id;
            } elseif ($hasOsIdCol && ! empty($r->os_id)) {
                $docTipo = 'os';
                $docId = (int) $r->os_id;
            } elseif (preg_match('/^Venda\s*N[º°o]?\s*(\d+)\b/iu', $desc, $m)) {
                $docTipo = 'venda';
                $docId = (int) $m[1];
            } elseif (preg_match('/^OS\s*N[º°o]?\s*(\d+)\b/iu', $desc, $m)) {
                $docTipo = 'os';
                $docId = (int) $m[1];
            }

            if ($docId <= 0 || ! in_array($docTipo, ['venda', 'os'], true)) {
                continue;
            }

            if ($docTipo === 'venda') {
                $vendaIds[$docId] = $docId;
            } else {
                $osIds[$docId] = $docId;
            }

            $candidatos[] = [
                'row' => $r,
                'doc_tipo' => $docTipo,
                'doc_id' => $docId,
            ];
        }

        if (empty($candidatos)) {
            return [];
        }

        $vendasMap = [];
        if (! empty($vendaIds)) {
            $vRows = $this->db->select('idVendas, status, faturado, lancamentos_id')
                ->from('vendas')
                ->where_in('idVendas', array_values($vendaIds))
                ->get()
                ->result() ?: [];
            foreach ($vRows as $vr) {
                $vendasMap[(int) $vr->idVendas] = $vr;
            }
        }

        $osMap = [];
        if (! empty($osIds)) {
            $oRows = $this->db->select('idOs, status, faturado, lancamento')
                ->from('os')
                ->where_in('idOs', array_values($osIds))
                ->get()
                ->result() ?: [];
            foreach ($oRows as $or) {
                $osMap[(int) $or->idOs] = $or;
            }
        }

        $avariaVenda = [];
        $avariaOs = [];
        if ($this->db->table_exists('vendas_itens_cancelados')) {
            $hasContabCusto = $this->db->field_exists('contabilizar_custo', 'vendas_itens_cancelados');
            if (! empty($vendaIds)) {
                $this->db->select('vendas_id, COALESCE(SUM(custo_total), 0) AS total_avaria')
                    ->from('vendas_itens_cancelados')
                    ->where_in('vendas_id', array_values($vendaIds))
                    ->where('retornou_estoque', 0);
                if ($hasContabCusto) {
                    $this->db->where('contabilizar_custo', 1);
                }
                $avVRows = $this->db->group_by('vendas_id')->get()->result() ?: [];
                foreach ($avVRows as $avr) {
                    $avariaVenda[(int) $avr->vendas_id] = (float) $avr->total_avaria;
                }
            }
            if (! empty($osIds)) {
                $this->db->select('os_id, COALESCE(SUM(custo_total), 0) AS total_avaria')
                    ->from('vendas_itens_cancelados')
                    ->where_in('os_id', array_values($osIds))
                    ->where('retornou_estoque', 0);
                if ($hasContabCusto) {
                    $this->db->where('contabilizar_custo', 1);
                }
                $avORows = $this->db->group_by('os_id')->get()->result() ?: [];
                foreach ($avORows as $aor) {
                    $avariaOs[(int) $aor->os_id] = (float) $aor->total_avaria;
                }
            }
        }

        $this->load->model('cliente_saldo_model');
        $orfas = [];
        $receitaDocCache = [];

        foreach ($candidatos as $c) {
            $r = $c['row'];
            $docTipo = $c['doc_tipo'];
            $docId = $c['doc_id'];

            if ($docTipo === 'venda' && ($avariaVenda[$docId] ?? 0.0) > 0.004) {
                continue;
            }
            if ($docTipo === 'os' && ($avariaOs[$docId] ?? 0.0) > 0.004) {
                continue;
            }

            $docRow = $docTipo === 'venda' ? ($vendasMap[$docId] ?? null) : ($osMap[$docId] ?? null);
            $motivo = '';

            if (! $docRow) {
                $motivo = $docTipo === 'venda' ? 'Venda excluída' : 'O.S. excluída';
            } elseif (mb_strtolower(trim((string) ($docRow->status ?? '')), 'UTF-8') === 'cancelado') {
                $motivo = $docTipo === 'venda' ? 'Venda cancelada' : 'O.S. cancelada';
            } elseif ((int) ($docRow->faturado ?? 0) === 0) {
                $cacheKey = $docTipo . ':' . $docId;
                if (! array_key_exists($cacheKey, $receitaDocCache)) {
                    $temRec = false;
                    foreach ($this->cliente_saldo_model->getLancamentosDocumento($docTipo, $docId, $docRow) as $dl) {
                        if (strtolower((string) ($dl->tipo ?? '')) === 'receita') {
                            $temRec = true;
                            break;
                        }
                    }
                    $receitaDocCache[$cacheKey] = $temRec;
                }
                if (! $receitaDocCache[$cacheKey]) {
                    $motivo = $docTipo === 'venda' ? 'Venda não faturada' : 'O.S. não faturada';
                }
            }

            if ($motivo === '') {
                continue;
            }

            $valorLiq = Cliente_saldo_model::valorLiquidoLancamento($r);
            $vencBr = (! empty($r->data_vencimento) && $r->data_vencimento !== '0000-00-00')
                ? date('d/m/Y', strtotime((string) $r->data_vencimento))
                : '—';

            $orfas[] = [
                'id' => (int) $r->idLancamentos,
                'descricao' => html_entity_decode((string) ($r->descricao ?? ''), ENT_QUOTES, 'UTF-8'),
                'documento' => ($docTipo === 'venda' ? 'Venda #' : 'O.S. #') . $docId,
                'motivo' => $motivo,
                'vencimento' => $vencBr,
                'valor' => $valorLiq,
                'baixado' => (int) ($r->baixado ?? 0) === 1 ? 1 : 0,
                'cliente_fornecedor' => html_entity_decode((string) ($r->cliente_fornecedor ?? ''), ENT_QUOTES, 'UTF-8'),
            ];
        }

        return $orfas;
    }

    public function diagnosticarDespesasOrfas()
    {
        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            return $this->output->set_status_header(403)->set_output(json_encode([
                'result' => false,
                'message' => 'Você não tem permissão para acessar esta ferramenta.',
            ], JSON_UNESCAPED_UNICODE));
        }

        $itens = $this->listarDespesasOrfas();
        $valorTotal = 0.0;
        $totalPendentes = 0;
        $totalPagas = 0;
        foreach ($itens as $it) {
            $valorTotal += (float) $it['valor'];
            if ((int) $it['baixado'] === 1) {
                $totalPagas++;
            } else {
                $totalPendentes++;
            }
        }

        return $this->output->set_output(json_encode([
            'result' => true,
            'total' => count($itens),
            'valor_total' => round($valorTotal, 2),
            'total_pendentes' => $totalPendentes,
            'total_pagas' => $totalPagas,
            'itens' => $itens,
        ], JSON_UNESCAPED_UNICODE));
    }

    public function limparDespesasOrfas()
    {
        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            return $this->output->set_status_header(403)->set_output(json_encode([
                'result' => false,
                'message' => 'Você não tem permissão para executar esta limpeza.',
            ], JSON_UNESCAPED_UNICODE));
        }

        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->output->set_status_header(405)->set_output(json_encode([
                'result' => false,
                'message' => 'Método não permitido.',
            ], JSON_UNESCAPED_UNICODE));
        }

        $idsRaw = (array) $this->input->post('ids');
        $idsSolicitados = array_values(array_unique(array_filter(array_map('intval', $idsRaw), static fn ($v) => $v > 0)));

        if (empty($idsSolicitados)) {
            return $this->output->set_status_header(422)->set_output(json_encode([
                'result' => false,
                'message' => 'Selecione ao menos uma despesa órfã para remover.',
            ], JSON_UNESCAPED_UNICODE));
        }

        $orfasAtuais = $this->listarDespesasOrfas();
        $permitidos = [];
        foreach ($orfasAtuais as $it) {
            $permitidos[(int) $it['id']] = $it;
        }

        $idsValidados = array_values(array_filter($idsSolicitados, static fn ($id) => isset($permitidos[$id])));
        if (empty($idsValidados)) {
            return $this->output->set_status_header(422)->set_output(json_encode([
                'result' => false,
                'message' => 'Nenhum dos lançamentos selecionados é uma despesa órfã elegível para remoção.',
            ], JSON_UNESCAPED_UNICODE));
        }

        $this->db->trans_start();
        $this->db->where('tipo', 'despesa')
            ->where_in('idLancamentos', $idsValidados)
            ->delete('lancamentos');
        $removidos = (int) $this->db->affected_rows();
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return $this->output->set_status_header(500)->set_output(json_encode([
                'result' => false,
                'message' => 'Erro ao remover despesas órfãs no banco de dados.',
            ], JSON_UNESCAPED_UNICODE));
        }

        log_info('Saneamento financeiro: removeu ' . $removidos . ' despesa(s) órfã(s). IDs: ' . implode(', ', $idsValidados));

        $restantes = $this->listarDespesasOrfas();
        $valorRestante = 0.0;
        foreach ($restantes as $it) {
            $valorRestante += (float) $it['valor'];
        }

        return $this->output->set_output(json_encode([
            'result' => true,
            'removidos' => $removidos,
            'message' => $removidos === 1
                ? '1 despesa órfã removida com sucesso.'
                : ($removidos . ' despesas órfãs removidas com sucesso.'),
            'total_restante' => count($restantes),
            'valor_restante' => round($valorRestante, 2),
            'itens' => $restantes,
        ], JSON_UNESCAPED_UNICODE));
    }

    public function manterSessao()
    {
        $this->session->set_userdata('sessao_ping_em', time());
        if (config_item('csrf_protection')) {
            $this->security->csrf_set_cookie();
        }

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode([
                'ok' => true,
                'data' => date('Y-m-d'),
                'MAPOS_TOKEN' => $this->security->get_csrf_hash(),
            ], JSON_UNESCAPED_UNICODE));
    }

    public function resumoNotificacoes()
    {
        if (! $this->session->userdata('logado')) {
            return $this->output
                ->set_status_header(401)
                ->set_content_type('application/json', 'utf-8')
                ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
                ->set_output(json_encode(['ok' => false, 'modulos' => []], JSON_UNESCAPED_UNICODE));
        }

        $this->load->library('notificacoes_lib');
        $resumo = $this->notificacoes_lib->obterResumoUsuario();

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode($resumo, JSON_UNESCAPED_UNICODE));
    }

    public function salvarPreferenciasNotificacoes()
    {
        if (! $this->session->userdata('logado')) {
            return $this->output
                ->set_status_header(401)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['ok' => false], JSON_UNESCAPED_UNICODE));
        }

        $this->load->library('notificacoes_lib');
        $usuarioId = (int) $this->session->userdata('id_admin');
        $this->notificacoes_lib->salvarPreferenciasUsuario($usuarioId, [
            'modulos_ocultos' => $this->input->post('modulos_ocultos'),
            'som_ativo' => $this->input->post('som_ativo'),
            'desktop_ativo' => $this->input->post('desktop_ativo'),
            'intervalo_seg' => $this->input->post('intervalo_seg'),
        ]);

        $resumo = $this->notificacoes_lib->obterResumoUsuario();
        $resumo['MAPOS_TOKEN'] = $this->security->get_csrf_hash();

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode($resumo, JSON_UNESCAPED_UNICODE));
    }

    public function acaoNotificacao()
    {
        if (! $this->session->userdata('logado')) {
            return $this->output
                ->set_status_header(401)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['ok' => false], JSON_UNESCAPED_UNICODE));
        }

        $this->load->library('notificacoes_lib');
        $usuarioId = (int) $this->session->userdata('id_admin');
        $itemChave = (string) $this->input->post('item_chave');
        $acao = (string) $this->input->post('acao');
        $res = $this->notificacoes_lib->registrarAcaoItem($usuarioId, $itemChave, $acao);
        $res['MAPOS_TOKEN'] = $this->security->get_csrf_hash();

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode($res, JSON_UNESCAPED_UNICODE));
    }

    public function restaurarNotificacoes()
    {
        if (! $this->session->userdata('logado')) {
            return $this->output
                ->set_status_header(401)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['ok' => false], JSON_UNESCAPED_UNICODE));
        }

        $this->load->library('notificacoes_lib');
        $usuarioId = (int) $this->session->userdata('id_admin');
        $restauradas = $this->notificacoes_lib->restaurarOcultasUsuario($usuarioId);
        $resumo = $this->notificacoes_lib->obterResumoUsuario();
        $resumo['restauradas'] = $restauradas;
        $resumo['MAPOS_TOKEN'] = $this->security->get_csrf_hash();

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode($resumo, JSON_UNESCAPED_UNICODE));
    }

    public function registrarCobrancaNotif()
    {
        if (! $this->session->userdata('logado')) {
            return $this->output
                ->set_status_header(401)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['ok' => false], JSON_UNESCAPED_UNICODE));
        }

        $this->load->library('notificacoes_lib');
        $lancamentoId = (int) $this->input->post('lancamento_id');
        $usuarioId = (int) $this->session->userdata('id_admin');
        $ok = $this->notificacoes_lib->registrarCobrancaFinanceiro($lancamentoId, $usuarioId);

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode([
                'ok' => $ok,
                'MAPOS_TOKEN' => $this->security->get_csrf_hash(),
            ], JSON_UNESCAPED_UNICODE));
    }

    /**
     * Retorna configurações e status do backup automático silencioso (Extensão Chrome).
     */
    public function backupAutoConfig()
    {
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        $perm = $this->session->userdata('permissao');
        if (! $this->permission->checkPermission($perm, 'cSistema') && ! $this->permission->checkPermission($perm, 'cBackup')) {
            return $this->jsonOtaResponse(['ok' => false, 'message' => 'Sem permissão.'], 403);
        }

        $this->load->library('backup_auto_lib');
        $cfg = $this->backup_auto_lib->getConfig();
        unset($cfg['backup_token']);

        $lojasBkp = [];
        if (multilojas_esta_ativo() && ! empty($this->data['is_admin_mestre'])) {
            $this->load->library('multilojas_lib');
            foreach ($this->multilojas_lib->listarTodasLojas() as $lj) {
                if (isset($lj['ativo']) && (int) $lj['ativo'] === 0) {
                    continue;
                }
                $ljId = (int) ($lj['id'] ?? 0);
                if ($ljId > 0) {
                    $lojasBkp[] = [
                        'id' => $ljId,
                        'nome' => html_entity_decode((string) ($lj['nome'] ?? ('Loja ' . $ljId)), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                        'slug' => (string) ($lj['slug'] ?? ('loja-' . $ljId)),
                        'url' => site_url('multilojas/backupLoja/' . $ljId),
                    ];
                }
            }
        }

        return $this->jsonOtaResponse([
            'ok' => true,
            'config' => $cfg,
            'deve_disparar_agora' => $this->backup_auto_lib->deveDispararAgora($cfg),
            'historico' => $this->backup_auto_lib->getHistorico(),
            'loja_slug' => multilojas_esta_ativo() ? multilojas_loja_atual_slug() : 'matriz',
            'lojas_backup' => $lojasBkp,
            'download_url' => site_url('mapos/backupAutoDownload'),
            'extensao_url' => site_url('mapos/baixarExtensaoBackup'),
        ], 200);
    }

    /**
     * Salva preferências do backup automático silencioso via AJAX.
     */
    public function salvarBackupAutoConfig()
    {
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            return $this->jsonOtaResponse(['ok' => false, 'message' => 'Você não tem permissão para alterar configurações de backup.'], 403);
        }
        if (strtoupper((string) $this->input->server('REQUEST_METHOD')) !== 'POST') {
            return $this->jsonOtaResponse(['ok' => false, 'message' => 'Método inválido.'], 405);
        }

        $this->load->library('backup_auto_lib');
        $cfg = $this->backup_auto_lib->saveConfig([
            'ativo' => $this->input->post('ativo') === '1',
            'frequencia' => (string) $this->input->post('frequencia'),
            'subpasta_padrao' => (string) $this->input->post('subpasta_padrao'),
            'organizar_por_mes' => $this->input->post('organizar_por_mes') === '1',
            'alerta_sem_backup_horas' => (int) $this->input->post('alerta_sem_backup_horas'),
            'retencao_qtd' => (int) $this->input->post('retencao_qtd'),
            'limpar_antigos_ext' => $this->input->post('limpar_antigos_ext') === '1',
        ]);
        unset($cfg['backup_token']);

        log_info('Atualizou configurações de backup automático silencioso (pasta: ' . $cfg['subpasta_padrao'] . ', freq: ' . $cfg['frequencia'] . ').');

        return $this->jsonOtaResponse([
            'ok' => true,
            'message' => 'Configurações de backup salvas com sucesso.',
            'config' => $cfg,
            'deve_disparar_agora' => $this->backup_auto_lib->deveDispararAgora($cfg),
            'MAPOS_TOKEN' => $this->security->get_csrf_hash(),
        ], 200);
    }

    /**
     * Gera e entrega o dump .sql.zip da loja ativa registrando no histórico de backup automático.
     */
    public function backupAutoDownload()
    {
        $perm = $this->session->userdata('permissao');
        if (! $this->permission->checkPermission($perm, 'cBackup') && ! $this->permission->checkPermission($perm, 'cSistema')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para efetuar backup.');
            return redirect(base_url());
        }

        $lojaSlug = multilojas_esta_ativo() ? multilojas_loja_atual_slug() : 'matriz';
        $prefix = multilojas_esta_ativo() ? ($lojaSlug . '-') : '';
        $stamp = date('Y-m-d-H\hi');
        $zipName = 'backup-' . $prefix . $stamp . '.zip';
        $sqlName = 'backup-' . $prefix . $stamp . '.sql';

        $this->load->dbutil();
        $prefs = [
            'format' => 'zip',
            'foreign_key_checks' => false,
            'ignore' => ['ci_sessions', 'login_attempts', 'resets_de_senha', 'multilojas_tokens_troca'],
            'filename' => $sqlName,
        ];
        $backup = $this->dbutil->backup($prefs);

        $origemRaw = strtolower(trim((string) $this->input->get('origem')));
        $origem = in_array($origemRaw, ['auto', 'teste', 'extensao', 'manual'], true) ? $origemRaw : 'manual';

        $this->load->library('backup_auto_lib');
        $this->backup_auto_lib->registrarExecucao([
            'arquivo' => $zipName,
            'loja' => $lojaSlug,
            'origem' => $origem,
            'usuario' => (string) ($this->session->userdata('nome_admin') ?? ''),
            'tamanho_kb' => (int) round(strlen($backup) / 1024),
        ]);

        log_info('Efetuou backup do banco de dados (' . $origem . ').');

        header('X-Mapos-Backup-Filename: ' . $zipName);
        header('X-Mapos-Loja-Slug: ' . $lojaSlug);
        $this->load->helper('download');
        force_download($zipName, $backup);
    }

    /**
     * Entrega o pacote .zip da Extensão Chrome (Manifest V3) pré-configurado para esta instalação.
     */
    public function baixarExtensaoBackup()
    {
        $perm = $this->session->userdata('permissao');
        if (! $this->permission->checkPermission($perm, 'cSistema') && ! $this->permission->checkPermission($perm, 'cBackup')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para baixar a extensão de backup.');
            return redirect(base_url());
        }

        $this->load->library('backup_auto_lib');
        $lojaSlug = multilojas_esta_ativo() ? multilojas_loja_atual_slug() : 'matriz';
        $pacote = $this->backup_auto_lib->gerarPacoteExtensaoZip(base_url(), $lojaSlug);

        if (empty($pacote['ok'])) {
            $this->session->set_flashdata('error', (string) ($pacote['message'] ?? 'Não foi possível gerar o pacote da extensão.'));
            return redirect(site_url('mapos/configurar?tab=backup'));
        }

        log_info('Baixou o pacote da Extensão Chrome de Backup Automático.');
        $this->load->helper('download');
        force_download($pacote['filename'], $pacote['bytes']);
    }
}
