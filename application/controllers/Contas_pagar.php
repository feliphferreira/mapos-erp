<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Contas_pagar extends MY_Controller
{
    private const UPLOAD_SUBDIR = 'assets/uploads/contas_pagar';
    private const MAX_UPLOAD_BYTES = 10485760; // 10 MB
    private const EXT_MIME_MAP = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
    ];

    public function __construct()
    {
        parent::__construct();
        if (! $this->session->userdata('logado')) {
            if ($this->isAjaxRequest()) {
                $this->jsonResp(['ok' => false, 'message' => 'Sessão expirada.'], 401);
                exit;
            }
            redirect('login');
        }
        $this->load->model('Contas_pagar_model', 'cp_model');
        $this->data['menuContasPagar'] = 'Contas a Pagar';
    }

    private function isAjaxRequest(): bool
    {
        return $this->input->is_ajax_request()
            || stripos((string) $this->input->server('HTTP_ACCEPT'), 'application/json') !== false;
    }

    private function temPerm(string $perm): bool
    {
        return (bool) $this->permission->checkPermission($this->session->userdata('permissao'), $perm);
    }

    private function exigirPermJson(string $perm): bool
    {
        if (! $this->temPerm($perm)) {
            $this->jsonResp(['ok' => false, 'message' => 'Você não tem permissão para esta ação.'], 403);
            return false;
        }
        return true;
    }

    private function exigirPostJson(): bool
    {
        if (strtoupper((string) $this->input->server('REQUEST_METHOD')) !== 'POST') {
            $this->jsonResp(['ok' => false, 'message' => 'Método inválido.'], 405);
            return false;
        }
        return true;
    }

    private function jsonResp(array $payload, int $status = 200): void
    {
        if (! isset($payload['MAPOS_TOKEN'])) {
            $payload['MAPOS_TOKEN'] = $this->security->get_csrf_hash();
        }
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function garantirDiretorioUpload(): string
    {
        $base = rtrim((string) FCPATH, '/\\') . '/' . self::UPLOAD_SUBDIR;
        if (! is_dir($base)) {
            @mkdir($base, 0755, true);
        }
        $ht = $base . '/.htaccess';
        if (! file_exists($ht)) {
            @file_put_contents(
                $ht,
                "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|php7|php8|phar|svg|html|htm|js)$\">\n    Require all denied\n</FilesMatch>\n"
            );
        }
        return $base;
    }

    private function salvarAnexoSeguro(string $fieldName): array
    {
        if (empty($_FILES[$fieldName]) || ! is_array($_FILES[$fieldName])) {
            return ['ok' => true, 'path' => null];
        }
        $f = $_FILES[$fieldName];
        if ((int) ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'path' => null];
        }
        if ((int) ($f['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'message' => 'Falha ao receber arquivo enviado.'];
        }
        if ((int) ($f['size'] ?? 0) <= 0 || (int) $f['size'] > self::MAX_UPLOAD_BYTES) {
            return ['ok' => false, 'message' => 'Arquivo inválido ou maior que 10 MB.'];
        }

        $ext = strtolower(pathinfo((string) ($f['name'] ?? ''), PATHINFO_EXTENSION));
        if (! array_key_exists($ext, self::EXT_MIME_MAP)) {
            return ['ok' => false, 'message' => 'Formato não permitido. Envie PDF, JPG, PNG ou WEBP.'];
        }

        $tmp = (string) ($f['tmp_name'] ?? '');
        if ($tmp === '' || ! is_uploaded_file($tmp)) {
            return ['ok' => false, 'message' => 'Upload inválido.'];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string) finfo_file($finfo, $tmp) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
        if (! in_array($mime, self::EXT_MIME_MAP[$ext], true)) {
            return ['ok' => false, 'message' => 'O conteúdo do arquivo não corresponde à extensão enviada.'];
        }

        if ($ext !== 'pdf' && @getimagesize($tmp) === false) {
            return ['ok' => false, 'message' => 'Imagem corrompida ou inválida.'];
        }

        $dir = $this->garantirDiretorioUpload();
        $fileName = 'cp_' . date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dest = $dir . '/' . $fileName;

        if (! @move_uploaded_file($tmp, $dest)) {
            return ['ok' => false, 'message' => 'Não foi possível salvar o arquivo no servidor.'];
        }

        return ['ok' => true, 'path' => self::UPLOAD_SUBDIR . '/' . $fileName];
    }

    private function servirArquivoSeguro(?string $relPath): void
    {
        if (! $relPath) {
            show_404();
            return;
        }
        $baseDir = realpath(rtrim((string) FCPATH, '/\\') . '/' . self::UPLOAD_SUBDIR);
        $target = realpath(rtrim((string) FCPATH, '/\\') . '/' . ltrim($relPath, '/\\'));
        if (! $baseDir || ! $target || strpos($target, $baseDir . DIRECTORY_SEPARATOR) !== 0 || ! is_file($target)) {
            show_404();
            return;
        }
        $ext = strtolower(pathinfo($target, PATHINFO_EXTENSION));
        if (! isset(self::EXT_MIME_MAP[$ext])) {
            show_error('Tipo de arquivo bloqueado.', 403);
            return;
        }
        $mime = self::EXT_MIME_MAP[$ext][0];
        $downloadName = basename($target);
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($target));
        readfile($target);
        exit;
    }

    private function removerArquivosSeguros(array $relPaths): void
    {
        $baseDir = realpath(rtrim((string) FCPATH, '/\\') . '/' . self::UPLOAD_SUBDIR);
        if (! $baseDir) {
            return;
        }
        foreach ($relPaths as $rel) {
            $target = realpath(rtrim((string) FCPATH, '/\\') . '/' . ltrim((string) $rel, '/\\'));
            if ($target && strpos($target, $baseDir . DIRECTORY_SEPARATOR) === 0 && is_file($target)) {
                @unlink($target);
            }
        }
    }

    public function index()
    {
        if (! $this->temPerm('vLancamento')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar Contas a Pagar.');
            return redirect(base_url());
        }

        // Geração idempotente silenciosa das despesas fixas da competência atual ao abrir a tela
        if ($this->temPerm('aLancamento')) {
            $this->cp_model->gerarRecorrenciasPendentes((int) $this->session->userdata('id_admin'));
        }

        $this->load->model('tesouraria_model');
        $this->data['cp_kpis'] = $this->cp_model->obterKpis();
        $this->data['cp_categorias'] = $this->cp_model->listarCategorias(false);
        $this->data['cp_centros'] = $this->cp_model->listarCentrosCusto(false);
        $this->data['cp_fornecedores'] = $this->cp_model->listarFornecedores('');
        $this->data['cp_contas'] = $this->tesouraria_model->listarContasAtivas();
        $this->data['cp_pode_add'] = $this->temPerm('aLancamento');
        $this->data['cp_pode_edit'] = $this->temPerm('eLancamento');
        $this->data['cp_pode_del'] = $this->temPerm('dLancamento');
        $tabReq = (string) ($this->input->get('tab') ?: 'titulos');
        $this->data['cp_tab_inicial'] = in_array($tabReq, ['titulos', 'recorrencias', 'categorias'], true) ? $tabReq : 'titulos';
        $this->data['cp_pagar_id'] = (int) $this->input->get('pagar');
        $this->data['view'] = 'contas_pagar/index';

        return $this->layout();
    }

    public function dados()
    {
        if (! $this->exigirPermJson('vLancamento')) {
            return;
        }
        $filtros = [
            'status' => (string) ($this->input->get('status') ?: 'abertos'),
            'busca' => (string) $this->input->get('busca'),
            'categoria_id' => (int) $this->input->get('categoria_id'),
            'centro_custo_id' => (int) $this->input->get('centro_custo_id'),
            'fornecedor_id' => (int) $this->input->get('fornecedor_id'),
            'data_inicio' => (string) $this->input->get('data_inicio'),
            'data_fim' => (string) $this->input->get('data_fim'),
        ];
        $pagina = max(1, (int) ($this->input->get('pagina') ?: 1));
        $limit = 30;
        $offset = ($pagina - 1) * $limit;

        $lista = $this->cp_model->listarTitulos($filtros, $limit, $offset);

        $this->jsonResp([
            'ok' => true,
            'kpis' => $this->cp_model->obterKpis(),
            'total' => $lista['total'],
            'pagina' => $pagina,
            'paginas' => max(1, (int) ceil($lista['total'] / $limit)),
            'itens' => $lista['itens'],
            'recorrencias' => $this->cp_model->listarRecorrencias(),
            'fornecedores' => $this->cp_model->listarFornecedores((string) $this->input->get('busca_forn')),
            'categorias' => $this->cp_model->listarCategorias(false),
            'centros' => $this->cp_model->listarCentrosCusto(false),
        ]);
    }

    public function detalhes($id = 0)
    {
        if (! $this->exigirPermJson('vLancamento')) {
            return;
        }
        $titulo = $this->cp_model->obterTitulo((int) $id);
        if (! $titulo) {
            $this->jsonResp(['ok' => false, 'message' => 'Título não encontrado.'], 404);
            return;
        }
        unset($titulo['anexo_path_raw']);
        $this->jsonResp(['ok' => true, 'titulo' => $titulo]);
    }

    public function parsearBoleto()
    {
        if (! $this->exigirPermJson('vLancamento')) {
            return;
        }
        $codigo = (string) ($this->input->post('codigo') ?: $this->input->get('codigo'));
        $res = Contas_pagar_model::parsearLinhaDigitavel($codigo);
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function salvarTitulo()
    {
        if (! $this->exigirPostJson()) {
            return;
        }
        $id = (int) $this->input->post('id');
        if ($id > 0 ? ! $this->exigirPermJson('eLancamento') : ! $this->exigirPermJson('aLancamento')) {
            return;
        }

        $upload = $this->salvarAnexoSeguro('anexo');
        if (empty($upload['ok'])) {
            $this->jsonResp($upload, 422);
            return;
        }

        $dados = [
            'descricao' => $this->input->post('descricao'),
            'fornecedor_id' => $this->input->post('fornecedor_id'),
            'fornecedor_nome' => $this->input->post('fornecedor_nome'),
            'categoria_id' => $this->input->post('categoria_id'),
            'centro_custo_id' => $this->input->post('centro_custo_id'),
            'valor' => $this->input->post('valor'),
            'data_vencimento' => $this->input->post('data_vencimento'),
            'data_pagamento' => $this->input->post('data_pagamento'),
            'parcelas' => $this->input->post('parcelas'),
            'modo_parcelas' => $this->input->post('modo_parcelas'),
            'forma_pgto' => $this->input->post('forma_pgto'),
            'numero_documento' => $this->input->post('numero_documento'),
            'codigo_barras' => $this->input->post('codigo_barras'),
            'chave_pix' => $this->input->post('chave_pix'),
            'observacoes' => $this->input->post('observacoes'),
            'ja_pago' => $this->input->post('ja_pago') === '1',
            'anexo_path' => $upload['path'],
        ];

        $uid = (int) $this->session->userdata('id_admin');
        if ($id > 0) {
            $res = $this->cp_model->atualizarTitulo($id, $dados);
            if (! empty($res['ok'])) {
                log_info('Atualizou conta a pagar #' . $id);
            }
        } else {
            $res = $this->cp_model->criarTituloOuParcelas($dados, $uid);
            if (! empty($res['ok'])) {
                log_info('Cadastrou conta a pagar (' . count($res['ids'] ?? []) . ' título(s))');
            }
        }

        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function pagar()
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('eLancamento')) {
            return;
        }
        $id = (int) $this->input->post('lancamento_id');
        if ($id <= 0) {
            $this->jsonResp(['ok' => false, 'message' => 'Título inválido.'], 422);
            return;
        }

        $upload = $this->salvarAnexoSeguro('comprovante');
        if (empty($upload['ok'])) {
            $this->jsonResp($upload, 422);
            return;
        }

        $uid = (int) $this->session->userdata('id_admin');
        $res = $this->cp_model->registrarPagamento($id, [
            'data_pagamento' => $this->input->post('data_pagamento'),
            'valor_principal' => $this->input->post('valor_principal'),
            'valor_juros' => $this->input->post('valor_juros'),
            'valor_multa' => $this->input->post('valor_multa'),
            'valor_desconto' => $this->input->post('valor_desconto'),
            'forma_pgto' => $this->input->post('forma_pgto'),
            'conta_id' => (int) $this->input->post('conta_id'),
            'observacao' => $this->input->post('observacao'),
            'comprovante_path' => $upload['path'],
        ], $uid);

        if (! empty($res['ok'])) {
            log_info('Registrou pagamento na conta a pagar #' . $id . ' (' . ($res['estado']['status_titulo'] ?? '') . ')');
        }
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function pagarLote()
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('eLancamento')) {
            return;
        }
        $ids = $this->input->post('ids');
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }
        if (! is_array($ids) || empty($ids)) {
            $this->jsonResp(['ok' => false, 'message' => 'Selecione ao menos um título.'], 422);
            return;
        }
        $uid = (int) $this->session->userdata('id_admin');
        $res = $this->cp_model->baixarEmLote(
            $ids,
            (string) $this->input->post('data_pagamento'),
            (string) $this->input->post('forma_pgto'),
            $uid,
            (int) $this->input->post('conta_id')
        );
        if (! empty($res['ok'])) {
            log_info('Realizou baixa em lote em Contas a Pagar (' . (int) ($res['baixados'] ?? 0) . ' títulos)');
        }
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function estornarPagamento()
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('eLancamento')) {
            return;
        }
        $pagId = (int) $this->input->post('pagamento_id');
        $uid = (int) $this->session->userdata('id_admin');
        $res = $this->cp_model->estornarPagamento($pagId, $uid);
        if (! empty($res['ok'])) {
            log_info('Estornou pagamento #' . $pagId . ' em Contas a Pagar');
        }
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function aprovar()
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('eLancamento')) {
            return;
        }
        $id = (int) $this->input->post('id');
        $uid = (int) $this->session->userdata('id_admin');
        $ok = $this->cp_model->aprovarTitulo($id, $uid);
        if ($ok) {
            log_info('Aprovou pagamento da conta a pagar #' . $id);
        }
        $this->jsonResp(['ok' => $ok, 'message' => $ok ? 'Título aprovado para pagamento.' : 'Falha ao aprovar.']);
    }

    public function excluirTitulo()
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('dLancamento')) {
            return;
        }
        $id = (int) $this->input->post('id');
        $res = $this->cp_model->excluirTitulo($id);
        if (! empty($res['ok'])) {
            $this->removerArquivosSeguros($res['paths_para_remover'] ?? []);
            log_info('Excluiu conta a pagar #' . $id);
        }
        unset($res['paths_para_remover']);
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function anexo($id = 0)
    {
        if (! $this->temPerm('vLancamento')) {
            show_error('Sem permissão.', 403);
            return;
        }
        $t = $this->cp_model->obterTitulo((int) $id);
        if (! $t || empty($t['anexo_path_raw'])) {
            show_404();
            return;
        }
        $this->servirArquivoSeguro($t['anexo_path_raw']);
    }

    public function comprovante($pagId = 0)
    {
        if (! $this->temPerm('vLancamento')) {
            show_error('Sem permissão.', 403);
            return;
        }
        $p = $this->cp_model->obterPagamentoRaw((int) $pagId);
        if (! $p || empty($p['comprovante_path'])) {
            show_404();
            return;
        }
        $this->servirArquivoSeguro($p['comprovante_path']);
    }

    public function salvarRecorrencia()
    {
        if (! $this->exigirPostJson()) {
            return;
        }
        $id = (int) $this->input->post('id');
        if ($id > 0 ? ! $this->exigirPermJson('eLancamento') : ! $this->exigirPermJson('aLancamento')) {
            return;
        }
        $uid = (int) $this->session->userdata('id_admin');
        $res = $this->cp_model->salvarRecorrencia($this->input->post(null, false) ?: [], $uid);
        if (! empty($res['ok'])) {
            log_info('Salvou despesa fixa recorrente #' . (int) ($res['id'] ?? 0));
        }
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function gerarRecorrencias()
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('aLancamento')) {
            return;
        }
        $comp = (string) ($this->input->post('competencia') ?: date('Y-m'));
        $uid = (int) $this->session->userdata('id_admin');
        $res = $this->cp_model->gerarRecorrenciasPendentes($uid, $comp);
        if (! empty($res['gerados'])) {
            log_info('Gerou ' . (int) $res['gerados'] . ' despesa(s) fixa(s) para ' . $res['competencia']);
        }
        $this->jsonResp($res, 200);
    }

    public function excluirRecorrencia()
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('dLancamento')) {
            return;
        }
        $ok = $this->cp_model->excluirRecorrencia((int) $this->input->post('id'));
        if ($ok) {
            log_info('Excluiu despesa fixa recorrente #' . (int) $this->input->post('id'));
        }
        $this->jsonResp(['ok' => $ok, 'message' => $ok ? 'Despesa fixa removida.' : 'Registro não encontrado.']);
    }

    public function salvarFornecedor()
    {
        if (! $this->exigirPostJson()) {
            return;
        }
        $id = (int) $this->input->post('id');
        if ($id > 0 ? ! $this->exigirPermJson('eLancamento') : ! $this->exigirPermJson('aLancamento')) {
            return;
        }
        $res = $this->cp_model->salvarFornecedor($this->input->post(null, false) ?: []);
        if (! empty($res['ok'])) {
            log_info('Salvou fornecedor #' . (int) ($res['id'] ?? 0));
        }
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function salvarCategoria()
    {
        if (! $this->exigirPostJson() || ! ($this->temPerm('aLancamento') || $this->temPerm('eLancamento'))) {
            $this->jsonResp(['ok' => false, 'message' => 'Sem permissão.'], 403);
            return;
        }
        $res = $this->cp_model->salvarCategoria($this->input->post(null, false) ?: []);
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function salvarCentroCusto()
    {
        if (! $this->exigirPostJson() || ! ($this->temPerm('aLancamento') || $this->temPerm('eLancamento'))) {
            $this->jsonResp(['ok' => false, 'message' => 'Sem permissão.'], 403);
            return;
        }
        $res = $this->cp_model->salvarCentroCusto($this->input->post(null, false) ?: []);
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }
}
