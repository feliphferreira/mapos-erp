<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller de gerenciamento e troca de unidades Multi-Lojas e Filiais.
 */
class Multilojas extends MY_Controller
{
    public function __construct()
    {
        $uri = strtolower((string) ($_SERVER['REQUEST_URI'] ?? ''));
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        $xrw = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        $isJsonAction = $xrw === 'xmlhttprequest'
            || strpos($accept, 'application/json') !== false
            || (bool) preg_match('#/(testarconexao|salvarloja|excluirloja|obterloja|salvarconfiggeral|resumorede|transferirestoque|preverdestinotransferencia|estornartransferencia|sincronizarprecos|relatorioconsolidado|consultarestoquerede)(/|\?|$)#', $uri);
        if ($isJsonAction) {
            @ini_set('display_errors', '0');
            if (function_exists('ob_start')) {
                ob_start();
            }
        }

        parent::__construct();
        $this->load->library('multilojas_lib');
        $this->multilojas_lib->ensureSchema();
    }

    private function responderJson(array $payload, int $status = 200): void
    {
        $payload['MAPOS_TOKEN'] = $this->security->get_csrf_hash();
        $flags = JSON_UNESCAPED_UNICODE | (defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
        $json = json_encode($payload, $flags);
        if ($json === false) {
            $json = json_encode([
                'result' => false,
                'message' => 'Falha ao serializar resposta JSON.',
                'MAPOS_TOKEN' => $payload['MAPOS_TOKEN'],
            ], JSON_UNESCAPED_UNICODE);
        }
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output((string) $json);
    }

    private function exigirAdminMestreJson(): bool
    {
        if (! $this->multilojas_lib->isAdminMestre()) {
            $this->responderJson([
                'result' => false,
                'message' => 'Apenas o administrador principal tem acesso à configuração de Multi-Lojas e Filiais.',
            ], 403);

            return false;
        }

        return true;
    }

    public function trocar()
    {
        $email = (string) $this->session->userdata('email_admin');
        $isAjax = $this->input->is_ajax_request() || strpos(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json') !== false;

        if (! $this->multilojas_lib->podeTrocarLoja($email)) {
            if ($isAjax) {
                return $this->responderJson([
                    'result' => false,
                    'message' => 'Seu perfil não possui permissão para alternar entre unidades.',
                ], 403);
            }
            $this->session->set_flashdata('error', 'Seu perfil não possui permissão para alternar entre unidades.');

            return redirect('mapos');
        }

        $lojaId = (int) $this->input->post('loja_id');
        if ($lojaId <= 0) {
            $lojaId = (int) $this->input->get('loja_id');
        }
        $loja = $this->multilojas_lib->getLojaById($lojaId);
        if (! $loja || empty($loja['ativo'])) {
            if ($isAjax) {
                return $this->responderJson(['result' => false, 'message' => 'Unidade selecionada inválida ou inativa.'], 404);
            }
            $this->session->set_flashdata('error', 'Unidade selecionada inválida ou inativa.');

            return redirect('mapos');
        }

        $isAdmin = $this->multilojas_lib->isAdminMestre($email);
        if (! $isAdmin && (! empty($loja['em_manutencao']) || ! $this->multilojas_lib->usuarioTemAcessoLoja($email, $lojaId))) {
            if ($isAjax) {
                return $this->responderJson(['result' => false, 'message' => 'Sem permissão para acessar esta unidade no momento.'], 403);
            }
            $this->session->set_flashdata('error', 'Sem permissão para acessar esta unidade no momento.');

            return redirect('mapos');
        }

        if ($lojaId > 1) {
            $this->multilojas_lib->garantirHookDatabasePhp();
            if (! multilojas_esta_ativo()) {
                if ($isAdmin) {
                    $regAtual = multilojas_ler_registro(true);
                    $this->multilojas_lib->salvarConfigGeral(
                        1,
                        ! empty($regAtual['permitir_troca_supervisores']) ? 1 : 0,
                        (! isset($regAtual['ver_estoque_rede']) || ! empty($regAtual['ver_estoque_rede'])) ? 1 : 0
                    );
                    multilojas_limpar_cache_memoria();
                }
                if (! multilojas_esta_ativo()) {
                    $msgErr = 'Não foi possível ativar application/.multilojas.json. Verifique as permissões da pasta application/.';
                    if ($isAjax) {
                        return $this->responderJson(['result' => false, 'message' => $msgErr], 500);
                    }
                    $this->session->set_flashdata('error', $msgErr);

                    return redirect('mapos');
                }
            }

            $dbPhpContent = (string) @file_get_contents(rtrim((string) APPPATH, "/\\") . '/config/database.php');
            if (strpos($dbPhpContent, 'multilojas_aplicar_db_config') === false) {
                $msgErr = 'O arquivo application/config/database.php precisa de permissão de escrita para ativar a troca de banco entre lojas.';
                if ($isAjax) {
                    return $this->responderJson(['result' => false, 'message' => $msgErr], 500);
                }
                $this->session->set_flashdata('error', $msgErr);

                return redirect('mapos');
            }

            $connDest = $this->multilojas_lib->conectarBancoLoja($loja);
            if (! $connDest) {
                $msgErr = 'Não foi possível conectar ao banco SQL da unidade "' . $loja['nome'] . '".';
                if ($isAjax) {
                    return $this->responderJson(['result' => false, 'message' => $msgErr], 500);
                }
                $this->session->set_flashdata('error', $msgErr);

                return redirect('mapos');
            }
            $this->multilojas_lib->garantirEstruturaSessaoLoginLoja($connDest);
        }

        $redirectTo = $this->sanitizarDestinoTroca((string) ($this->input->post('redirect_to') ?: $this->input->get('redirect_to')));

        // Define cookie assinado no domínio principal (usado quando lojas compartilham domínio)
        multilojas_definir_cookie_contexto((int) $loja['id'], (string) $loja['slug']);

        $token = $this->multilojas_lib->gerarTokenTroca($email, (int) $loja['id'], $redirectTo, (string) $this->input->ip_address());
        $destUrl = multilojas_url_rota_loja($loja, 'login/assumirLoja?t=' . rawurlencode($token));

        if ($isAjax) {
            return $this->responderJson([
                'result' => true,
                'redirect' => $destUrl,
            ]);
        }

        return redirect($destUrl);
    }

    private function sanitizarDestinoTroca(string $raw): string
    {
        $clean = ltrim(trim($raw), '/');
        $clean = (string) preg_replace('#^\d+(?:/|$)#', '', $clean);
        if ($clean === '' || strpos($clean, '..') !== false || strpos($clean, '://') !== false) {
            return 'mapos';
        }
        // Evita cair em IDs de outro banco (ex.: os/editar/45)
        $partes = explode('?', $clean, 2);
        $path = trim($partes[0], '/');
        $seg = explode('/', $path);
        $modulo = strtolower((string) ($seg[0] ?? ''));
        $acao = strtolower((string) ($seg[1] ?? ''));

        $rotasComId = ['editar', 'visualizar', 'excluir', 'imprimir', 'gerar', 'download'];
        if (in_array($acao, $rotasComId, true) || (count($seg) >= 3 && ctype_digit($seg[2]))) {
            return $modulo !== '' ? $modulo : 'mapos';
        }

        if (in_array($modulo, ['login', 'logout', 'sair', 'multilojas'], true)) {
            return 'mapos';
        }

        return $path . (isset($partes[1]) && $partes[1] !== '' ? '?' . $partes[1] : '');
    }

    public function salvarConfigGeral()
    {
        if (! $this->exigirAdminMestreJson()) {
            return;
        }
        if (strtoupper((string) $this->input->method()) !== 'POST') {
            return $this->responderJson(['result' => false, 'message' => 'Método inválido.'], 405);
        }

        $ativo = $this->input->post('multilojas_ativo') ? 1 : 0;
        $trocaSup = $this->input->post('multilojas_troca_supervisores') ? 1 : 0;
        $verEstoqueRede = $this->input->post('multilojas_ver_estoque_rede');
        $verEstoqueFlag = ($verEstoqueRede === null || $verEstoqueRede === '1' || $verEstoqueRede === 'true') ? 1 : 0;

        $ok = $this->multilojas_lib->salvarConfigGeral($ativo, $trocaSup, $verEstoqueFlag);

        return $this->responderJson([
            'result' => $ok,
            'ativo' => $ativo,
            'permitir_troca_supervisores' => $trocaSup,
            'ver_estoque_rede' => $verEstoqueFlag,
            'message' => $ok
                ? ($ativo ? 'Modo Multi-Lojas ativado com sucesso!' : 'Políticas Multi-Lojas atualizadas.')
                : 'Não foi possível gravar o arquivo de roteamento application/.multilojas.json. Verifique as permissões da pasta.',
        ], $ok ? 200 : 500);
    }

    public function testarConexao()
    {
        if (! $this->exigirAdminMestreJson()) {
            return;
        }
        try {
            $ignorarId = (int) $this->input->post('loja_id');
            $usaPadrao = $this->input->post('db_usa_padrao') === '1' || $this->input->post('db_usa_padrao') === 'true';
            $sslPost = $this->input->post('db_ssl');
            $dbParams = [
                'usa_padrao' => $usaPadrao,
                'hostname' => (string) $this->input->post('db_hostname'),
                'port' => (int) ($this->input->post('db_port') ?: 3306),
                'username' => (string) $this->input->post('db_username'),
                'password' => (string) $this->input->post('db_password', false),
                'ssl' => ($sslPost === '1' || $sslPost === 'true') ? 1 : 0,
                'database' => (string) $this->input->post('db_database'),
            ];

            // Se estiver editando uma loja existente e não digitou nova senha, reaproveita senha salva
            if (! $usaPadrao && $dbParams['password'] === '' && $ignorarId > 0) {
                $lojaAnt = $this->multilojas_lib->getLojaById($ignorarId);
                if ($lojaAnt && ! empty($lojaAnt['db_password_enc'])) {
                    $dbParams['password'] = multilojas_decrypt_secret((string) $lojaAnt['db_password_enc']);
                }
            }

            $res = $this->multilojas_lib->testarConexaoOuCriarBanco($dbParams, false, $ignorarId);

            return $this->responderJson([
                'result' => ! empty($res['ok']),
                'db_missing' => ! empty($res['db_missing']),
                'tables_count' => (int) ($res['tables_count'] ?? 0),
                'existing_mapos' => ! empty($res['existing_mapos']),
                'existing_emitente' => $res['existing_emitente'] ?? null,
                'stats' => $res['stats'] ?? null,
                'error_meta' => (string) ($res['error_meta'] ?? ''),
                'message' => (string) ($res['message'] ?? ''),
            ], 200);
        } catch (\Throwable $e) {
            return $this->responderJson([
                'result' => false,
                'message' => 'Erro interno ao testar SQL: ' . $e->getMessage(),
            ], 200);
        }
    }

    public function obterLoja($id = 0)
    {
        if (! $this->exigirAdminMestreJson()) {
            return;
        }
        $lojaId = (int) $id;
        $loja = $this->multilojas_lib->getLojaById($lojaId);
        if (! $loja) {
            return $this->responderJson(['result' => false, 'message' => 'Unidade não encontrada.'], 404);
        }

        $emitente = null;
        $conn = $this->multilojas_lib->conectarBancoLoja($loja);
        if ($conn && $conn->table_exists('emitente')) {
            $emitente = $conn->order_by('id', 'ASC')->limit(1)->get('emitente')->row_array();
        }

        $matrizDb = $this->multilojas_lib->getMatrizDb();
        $acessosRows = $matrizDb->where('loja_id', $lojaId)->get('multilojas_usuarios')->result_array();
        $acessosMap = [];
        foreach ($acessosRows as $a) {
            $acessosMap[strtolower((string) $a['email'])] = [
                'ativo' => (int) $a['ativo'],
                'permissao_id' => (int) $a['permissao_id_loja'],
            ];
        }

        // Não expõe senha criptografada
        unset($loja['db_password_enc']);

        return $this->responderJson([
            'result' => true,
            'loja' => $loja,
            'emitente' => $emitente,
            'acessos' => $acessosMap,
        ]);
    }

    public function salvarLoja()
    {
        if (! $this->exigirAdminMestreJson()) {
            return;
        }
        if (strtoupper((string) $this->input->method()) !== 'POST') {
            return $this->responderJson(['result' => false, 'message' => 'Método inválido.'], 405);
        }

        $lojaId = (int) $this->input->post('loja_id');
        $isNova = $lojaId <= 0;
        $lojaExist = $isNova ? null : $this->multilojas_lib->getLojaById($lojaId);
        if (! $isNova && ! $lojaExist) {
            return $this->responderJson(['result' => false, 'message' => 'Unidade não encontrada.'], 404);
        }

        $isMatriz = ! $isNova && ! empty($lojaExist['is_matriz']);

        $nome = trim((string) $this->input->post('nome'));
        if ($nome === '') {
            return $this->responderJson(['result' => false, 'message' => 'Informe o nome de exibição da loja.'], 422);
        }

        $sigla = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', (string) $this->input->post('sigla')), 0, 8));
        if ($sigla === '') {
            $sigla = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $nome), 0, 4)) ?: 'LOJ';
        }

        $cor = trim((string) $this->input->post('cor'));
        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $cor)) {
            $cor = '#2563eb';
        }

        $subdominio = function_exists('vitrine_normalizar_host')
            ? vitrine_normalizar_host((string) $this->input->post('subdominio'))
            : strtolower(trim((string) $this->input->post('subdominio')));

        $emManutencao = $isMatriz ? 0 : ($this->input->post('em_manutencao') ? 1 : 0);

        $matrizDb = $this->multilojas_lib->getMatrizDb();

        // Verifica subdomínio duplicado entre lojas
        if ($subdominio !== '') {
            $dupSub = $matrizDb->where('subdominio', $subdominio)->where('id !=', $lojaId)->limit(1)->get('multilojas_unidades')->row();
            if ($dupSub) {
                return $this->responderJson(['result' => false, 'message' => 'Este subdomínio já está vinculado à unidade "' . $dupSub->nome . '".'], 422);
            }
        }

        if ($isMatriz) {
            $slug = 'matriz';
            $dbUsaPadrao = 1;
            $dbHostname = '';
            $dbPort = 3306;
            $dbUsername = '';
            $dbPasswordEnc = '';
            $dbSsl = 0;
            $dbDatabase = (string) ($this->multilojas_lib->getMatrizDbCredentials()['database'] ?? '');
        } else {
            $slugRaw = trim((string) $this->input->post('slug'));
            $slug = multilojas_sanitizar_slug($slugRaw !== '' ? $slugRaw : $nome);
            if ($slug === '' || $slug === 'matriz') {
                $slug = 'loja-' . substr(bin2hex(random_bytes(2)), 0, 4);
            }
            if (! $isNova && ! empty($lojaExist['slug'])) {
                // Mantém slug existente para não quebrar caminhos de mídia já salvos
                $slug = (string) $lojaExist['slug'];
            } else {
                $baseSlug = $slug;
                $suf = 2;
                while ($matrizDb->where('slug', $slug)->limit(1)->get('multilojas_unidades')->row()) {
                    $slug = $baseSlug . '-' . $suf;
                    $suf++;
                }
            }

            $dbUsaPadrao = $this->input->post('db_usa_padrao') === '1' ? 1 : 0;
            $sslPostSave = $this->input->post('db_ssl');
            $dbSsl = (! $dbUsaPadrao && ($sslPostSave === '1' || $sslPostSave === 'true')) ? 1 : 0;
            $dbDatabase = trim((string) $this->input->post('db_database'));
            $dbHostname = trim((string) $this->input->post('db_hostname'));
            $dbPort = max(1, min(65535, (int) ($this->input->post('db_port') ?: 3306)));
            $dbUsername = trim((string) $this->input->post('db_username'));
            $dbPasswordPlain = (string) $this->input->post('db_password', false);

            if ($dbUsaPadrao) {
                $dbHostname = '';
                $dbUsername = '';
                $dbPasswordEnc = '';
                $dbPasswordTest = '';
            } else {
                if ($dbPasswordPlain !== '') {
                    $dbPasswordEnc = multilojas_encrypt_secret($dbPasswordPlain);
                    $dbPasswordTest = $dbPasswordPlain;
                } elseif (! $isNova && ! empty($lojaExist['db_password_enc'])) {
                    $dbPasswordEnc = (string) $lojaExist['db_password_enc'];
                    $dbPasswordTest = multilojas_decrypt_secret($dbPasswordEnc);
                } else {
                    $dbPasswordEnc = '';
                    $dbPasswordTest = '';
                }
            }

            $teste = $this->multilojas_lib->testarConexaoOuCriarBanco([
                'usa_padrao' => (bool) $dbUsaPadrao,
                'hostname' => $dbHostname,
                'port' => $dbPort,
                'username' => $dbUsername,
                'password' => $dbPasswordTest,
                'ssl' => (bool) $dbSsl,
                'database' => $dbDatabase,
            ], true, $lojaId);

            if (empty($teste['ok'])) {
                return $this->responderJson(['result' => false, 'message' => (string) ($teste['message'] ?? 'Falha ao validar banco SQL.')], 422);
            }
        }

        $manterEmitenteExistente = $this->input->post('manter_emitente_existente') === '1' ? 1 : 0;

        // Upload opcional de logotipo direto na pasta isolada da unidade
        $logoUrl = '';
        if (! $manterEmitenteExistente && ! empty($_FILES['logo_emitente']['name']) && isset($_FILES['logo_emitente']['error']) && (int) $_FILES['logo_emitente']['error'] === UPLOAD_ERR_OK) {
            if (! $isMatriz) {
                $this->multilojas_lib->garantirDiretoriosLoja($slug);
            }
            $relUp = $isMatriz ? 'assets/uploads' : ('assets/uploads/lojas/' . $slug);
            $absUp = rtrim((string) FCPATH, "/\\") . '/' . $relUp;
            if (! is_dir($absUp)) {
                @mkdir($absUp, 0755, true);
            }
            $this->load->library('upload');
            $this->upload->initialize([
                'upload_path' => $absUp,
                'allowed_types' => 'png|jpg|jpeg|bmp|webp',
                'max_size' => 2048,
                'remove_space' => true,
                'encrypt_name' => true,
            ]);
            if ($this->upload->do_upload('logo_emitente')) {
                $upData = $this->upload->data();
                $logoUrl = base_url($relUp . '/' . $upData['file_name']);
            }
        }

        $now = date('Y-m-d H:i:s');
        $dadosLoja = [
            'slug' => $slug,
            'nome' => $nome,
            'sigla' => $sigla,
            'cor' => $cor,
            'subdominio' => $subdominio,
            'em_manutencao' => $emManutencao,
            'db_usa_credencial_padrao' => $dbUsaPadrao,
            'db_hostname' => $dbHostname,
            'db_port' => $dbPort,
            'db_username' => $dbUsername,
            'db_password_enc' => $dbPasswordEnc,
            'db_ssl' => $dbSsl,
            'db_database' => $dbDatabase,
            'updated_at' => $now,
        ];

        if ($isNova) {
            $maxOrdem = (int) ($matrizDb->query('SELECT COALESCE(MAX(ordem), 0) AS m FROM `multilojas_unidades`')->row()->m ?? 0);
            $dadosLoja['is_matriz'] = 0;
            $dadosLoja['ativo'] = 1;
            $dadosLoja['ordem'] = $maxOrdem + 1;
            $dadosLoja['created_at'] = $now;
            $matrizDb->insert('multilojas_unidades', $dadosLoja);
            $lojaId = (int) $matrizDb->insert_id();
        } else {
            $matrizDb->where('id', $lojaId)->update('multilojas_unidades', $dadosLoja);
        }

        $lojaSalva = $this->multilojas_lib->getLojaById($lojaId);

        $emitenteData = [
            'nome' => trim((string) $this->input->post('emit_nome')),
            'cnpj' => trim((string) $this->input->post('emit_cnpj')),
            'ie' => trim((string) $this->input->post('emit_ie')),
            'cep' => trim((string) $this->input->post('emit_cep')),
            'rua' => trim((string) $this->input->post('emit_rua')),
            'numero' => trim((string) $this->input->post('emit_numero')),
            'bairro' => trim((string) $this->input->post('emit_bairro')),
            'cidade' => trim((string) $this->input->post('emit_cidade')),
            'uf' => strtoupper(trim((string) $this->input->post('emit_uf'))),
            'telefone' => trim((string) $this->input->post('emit_telefone')),
            'email' => trim((string) $this->input->post('emit_email')),
            '_manter_existente' => $manterEmitenteExistente,
        ];
        if (! $manterEmitenteExistente && $logoUrl !== '') {
            $emitenteData['url_logo'] = $logoUrl;
        }

        $acessosRaw = $this->input->post('acessos_json');
        $acessos = is_string($acessosRaw) ? json_decode($acessosRaw, true) : [];
        if (! is_array($acessos)) {
            $acessos = [];
        }

        $opcoesClone = [
            'origem_loja_id' => max(1, (int) $this->input->post('clone_origem_loja_id')),
            'clonar_produtos' => $this->input->post('clonar_produtos') ? 1 : 0,
            'clonar_servicos' => $this->input->post('clonar_servicos') ? 1 : 0,
            'clonar_clientes' => $this->input->post('clonar_clientes') ? 1 : 0,
            'clonar_agenda' => $this->input->post('clonar_agenda') ? 1 : 0,
        ];

        $prov = $this->multilojas_lib->provisionarBancoLoja($lojaSalva, $emitenteData, $acessos, $opcoesClone, $isNova);
        if (empty($prov['ok'])) {
            if ($isNova && $lojaId > 1) {
                $matrizDb->where('id', $lojaId)->delete('multilojas_unidades');
                $this->multilojas_lib->sincronizarArquivoBoot();
            }

            return $this->responderJson([
                'result' => false,
                'message' => (string) ($prov['message'] ?? 'Falha ao provisionar estrutura da unidade.'),
            ], 500);
        }

        log_info(($isNova ? 'Criou' : 'Atualizou') . ' unidade Multi-Lojas: ' . $nome);

        return $this->responderJson([
            'result' => true,
            'loja_id' => $lojaId,
            'message' => $isNova
                ? 'Unidade "' . $nome . '" criada e banco SQL provisionado com sucesso!'
                : 'Unidade "' . $nome . '" atualizada com sucesso!',
        ]);
    }

    public function excluirLoja()
    {
        if (! $this->exigirAdminMestreJson()) {
            return;
        }
        if (strtoupper((string) $this->input->method()) !== 'POST') {
            return $this->responderJson(['result' => false, 'message' => 'Método inválido.'], 405);
        }

        $lojaId = (int) $this->input->post('loja_id');
        $senhaAdmin = (string) $this->input->post('senha_admin', false);
        $droparBancoLocal = $this->input->post('dropar_banco_local') === '1' || $this->input->post('dropar_banco_local') === 'true';
        $apagarMidias = $this->input->post('apagar_midias') === '1' || $this->input->post('apagar_midias') === 'true';

        if ($lojaId <= 1) {
            return $this->responderJson(['result' => false, 'message' => 'A Matriz principal não pode ser excluída.'], 422);
        }

        if ($senhaAdmin === '') {
            return $this->responderJson(['result' => false, 'message' => 'Informe a senha do administrador para confirmar a exclusão.'], 422);
        }

        if (! $this->multilojas_lib->verificarSenhaAdminMestre($senhaAdmin)) {
            return $this->responderJson(['result' => false, 'message' => 'Senha do administrador incorreta. A exclusão foi cancelada.'], 403);
        }

        $lojaAntes = $this->multilojas_lib->getLojaById($lojaId);
        if (! $lojaAntes) {
            return $this->responderJson(['result' => false, 'message' => 'Unidade não encontrada.'], 404);
        }

        $estavaNaExcluida = (int) multilojas_loja_atual_id() === $lojaId;
        $res = $this->multilojas_lib->excluirLoja($lojaId, $droparBancoLocal, $apagarMidias);
        if (empty($res['ok'])) {
            return $this->responderJson(['result' => false, 'message' => (string) ($res['message'] ?? 'Falha ao excluir unidade.')], 422);
        }

        $redirectMatriz = '';
        if ($estavaNaExcluida) {
            multilojas_definir_cookie_contexto(1, 'matriz');
            $matrizRow = $this->multilojas_lib->getLojaById(1);
            $redirectMatriz = $matrizRow
                ? multilojas_url_rota_loja($matrizRow, 'mapos/configurar?tab=multilojas')
                : base_url('index.php/mapos/configurar?tab=multilojas');
        }

        log_info('Excluiu unidade Multi-Lojas ID #' . $lojaId . ' (' . ($lojaAntes['nome'] ?? '') . ')');

        return $this->responderJson([
            'result' => true,
            'db_dropped' => ! empty($res['db_dropped']),
            'midias_apagadas' => (int) ($res['midias_apagadas'] ?? 0),
            'redirect_matriz' => $redirectMatriz,
            'message' => (string) ($res['message'] ?? 'Unidade excluída com sucesso.'),
        ]);
    }

    public function alternarStatusLoja()
    {
        if (! $this->exigirAdminMestreJson()) {
            return;
        }
        $lojaId = (int) $this->input->post('loja_id');
        $campo = (string) $this->input->post('campo');
        $valor = $this->input->post('valor') ? 1 : 0;

        $loja = $this->multilojas_lib->getLojaById($lojaId);
        if (! $loja) {
            return $this->responderJson(['result' => false, 'message' => 'Unidade não encontrada.'], 404);
        }
        if (! empty($loja['is_matriz']) && in_array($campo, ['ativo', 'em_manutencao'], true)) {
            return $this->responderJson(['result' => false, 'message' => 'A Matriz principal permanece sempre ativa.'], 422);
        }
        if (! in_array($campo, ['ativo', 'em_manutencao'], true)) {
            return $this->responderJson(['result' => false, 'message' => 'Ação inválida.'], 422);
        }

        $this->multilojas_lib->getMatrizDb()->where('id', $lojaId)->update('multilojas_unidades', [
            $campo => $valor,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->multilojas_lib->sincronizarArquivoBoot();

        return $this->responderJson([
            'result' => true,
            'message' => $campo === 'em_manutencao'
                ? ($valor ? 'Unidade colocada em manutenção.' : 'Unidade liberada para operação.')
                : ($valor ? 'Unidade reativada.' : 'Unidade desativada.'),
        ]);
    }

    public function resumoRede()
    {
        if (! $this->exigirAdminMestreJson()) {
            return;
        }
        $resumo = $this->multilojas_lib->obterResumoExecutivoRede();

        return $this->responderJson([
            'result' => true,
            'lojas' => $resumo['lojas'],
            'transferencias' => $resumo['transferencias'],
        ]);
    }

    public function buscarProdutosLoja()
    {
        if (! $this->exigirAdminMestreJson()) {
            return;
        }
        $lojaId = (int) $this->input->get('loja_id');
        $termo = (string) $this->input->get('q');
        $produtos = $this->multilojas_lib->buscarProdutosEstoqueLoja($lojaId, $termo);

        return $this->responderJson([
            'result' => true,
            'produtos' => $produtos,
        ]);
    }

    public function transferirEstoque()
    {
        if (! $this->exigirAdminMestreJson()) {
            return;
        }
        if (strtoupper((string) $this->input->method()) !== 'POST') {
            return $this->responderJson(['result' => false, 'message' => 'Método inválido.'], 405);
        }

        $res = $this->multilojas_lib->transferirEstoqueEntreLojas(
            (int) $this->input->post('loja_origem_id'),
            (int) $this->input->post('loja_destino_id'),
            (int) $this->input->post('produto_origem_id'),
            (int) $this->input->post('variacao_origem_id'),
            (int) $this->input->post('quantidade'),
            (string) $this->input->post('observacao'),
            (string) $this->session->userdata('email_admin')
        );

        return $this->responderJson([
            'result' => ! empty($res['ok']),
            'message' => (string) ($res['message'] ?? ''),
            'saldo_origem' => $res['saldo_origem'] ?? null,
            'saldo_destino' => $res['saldo_destino'] ?? null,
            'produto_destino_id' => $res['produto_destino_id'] ?? null,
            'produto_destino_criado' => ! empty($res['produto_destino_criado']),
            'produto_destino_reativado' => ! empty($res['produto_destino_reativado']),
        ], ! empty($res['ok']) ? 200 : 422);
    }

    public function preverDestinoTransferencia()
    {
        if (! $this->exigirAdminMestreJson()) {
            return;
        }
        $res = $this->multilojas_lib->preverDestinoTransferencia(
            (int) $this->input->get('loja_origem_id'),
            (int) $this->input->get('loja_destino_id'),
            (int) $this->input->get('produto_origem_id'),
            (int) $this->input->get('variacao_origem_id')
        );

        return $this->responderJson([
            'result' => ! empty($res['ok']),
            'status' => (string) ($res['status'] ?? ''),
            'message' => (string) ($res['message'] ?? ''),
            'produto_destino_id' => (int) ($res['produto_destino_id'] ?? 0),
            'saldo_destino_atual' => (int) ($res['saldo_destino_atual'] ?? 0),
            'variacao_destino_existe' => ! empty($res['variacao_destino_existe']),
            'saldo_variacao_destino_atual' => (int) ($res['saldo_variacao_destino_atual'] ?? 0),
        ], ! empty($res['ok']) ? 200 : 422);
    }

    public function estornarTransferencia()
    {
        if (! $this->exigirAdminMestreJson()) {
            return;
        }
        if (strtoupper((string) $this->input->method()) !== 'POST') {
            return $this->responderJson(['result' => false, 'message' => 'Método inválido.'], 405);
        }

        $res = $this->multilojas_lib->estornarTransferenciaEstoque(
            (int) $this->input->post('transferencia_id'),
            (string) $this->session->userdata('email_admin')
        );

        return $this->responderJson([
            'result' => ! empty($res['ok']),
            'message' => (string) ($res['message'] ?? ''),
            'saldo_origem' => $res['saldo_origem'] ?? null,
            'saldo_destino' => $res['saldo_destino'] ?? null,
        ], ! empty($res['ok']) ? 200 : 422);
    }

    public function backupLoja($id = 0)
    {
        if (! $this->multilojas_lib->isAdminMestre()) {
            $this->session->set_flashdata('error', 'Apenas o administrador principal pode gerar backup de outras unidades.');

            return redirect('mapos');
        }
        $res = $this->multilojas_lib->gerarSqlBackupLoja((int) $id);
        if (empty($res['ok'])) {
            $this->session->set_flashdata('error', (string) ($res['message'] ?? 'Falha ao gerar backup.'));

            return redirect('mapos/configurar?tab=multilojas');
        }

        $lojaSlug = (string) ($res['slug'] ?? ('loja-' . (int) $id));
        $this->load->library('backup_auto_lib');
        $this->backup_auto_lib->registrarExecucao([
            'arquivo' => (string) $res['filename'],
            'loja' => $lojaSlug,
            'origem' => 'multilojas',
            'usuario' => (string) ($this->session->userdata('nome_admin') ?? ''),
            'tamanho_kb' => (int) round(strlen((string) $res['content']) / 1024),
        ]);

        header('X-Mapos-Backup-Filename: ' . $res['filename']);
        header('X-Mapos-Loja-Slug: ' . $lojaSlug);
        $this->load->helper('download');
        force_download($res['filename'], $res['content']);
    }

    public function sincronizarPrecos()
    {
        if (! $this->exigirAdminMestreJson()) {
            return;
        }
        if (strtoupper((string) $this->input->method()) !== 'POST') {
            return $this->responderJson(['result' => false, 'message' => 'Método inválido.'], 405);
        }

        $res = $this->multilojas_lib->sincronizarPrecosMatrizParaLoja(
            (int) $this->input->post('loja_destino_id'),
            [
                'sync_venda' => $this->input->post('sync_venda') ? 1 : 0,
                'sync_compra' => $this->input->post('sync_compra') ? 1 : 0,
                'sync_variacoes' => $this->input->post('sync_variacoes') ? 1 : 0,
                'criar_faltantes' => $this->input->post('criar_faltantes') ? 1 : 0,
            ]
        );

        return $this->responderJson([
            'result' => ! empty($res['ok']),
            'atualizados' => (int) ($res['atualizados'] ?? 0),
            'variacoes_atualizadas' => (int) ($res['variacoes_atualizadas'] ?? 0),
            'criados' => (int) ($res['criados'] ?? 0),
            'message' => (string) ($res['message'] ?? ''),
        ], ! empty($res['ok']) ? 200 : 422);
    }

    public function relatorioConsolidado()
    {
        if (! $this->exigirAdminMestreJson()) {
            return;
        }
        $inicio = trim((string) $this->input->get('inicio'));
        $fim = trim((string) $this->input->get('fim'));
        $rel = $this->multilojas_lib->obterRelatorioConsolidadoRede($inicio, $fim);

        return $this->responderJson([
            'result' => true,
            'relatorio' => $rel,
        ]);
    }

    public function consultarEstoqueRede()
    {
        $reg = multilojas_ler_registro();
        if (empty($reg['ativo']) || (isset($reg['ver_estoque_rede']) && empty($reg['ver_estoque_rede']))) {
            return $this->responderJson([
                'result' => false,
                'message' => 'A consulta de estoque entre unidades está desativada.',
            ], 403);
        }

        $termo = (string) $this->input->get('q');
        $prodId = (int) $this->input->get('produto_id');
        $res = $this->multilojas_lib->consultarEstoqueRede($termo, $prodId);

        return $this->responderJson([
            'result' => ! empty($res['ok']),
            'termo' => (string) ($res['termo'] ?? ''),
            'lojas' => $res['lojas'] ?? [],
            'message' => (string) ($res['message'] ?? ''),
        ], ! empty($res['ok']) ? 200 : 422);
    }
}
