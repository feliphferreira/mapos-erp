<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Tesouraria ERP (Etapa 4):
 *  - Contas bancárias / carteiras, extratos e transferências neutras no DRE
 *  - Turnos de caixa do PDV e comprovantes térmicos/A4
 *  - Taxas MDR por forma / bandeira / parcela / prazo de repasse
 *  - Conciliação bancária OFX / CSV com anti-duplicidade e regras inteligentes
 *  - Fluxo de caixa projetado 30 / 60 / 90 dias
 *
 * @property Tesouraria_model $tesouraria_model
 * @property CI_Input $input
 * @property CI_Output $output
 * @property CI_DB_query_builder $db
 */
class Tesouraria extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('tesouraria_model');
        $this->data['menuTesouraria'] = 'Caixa & Bancos';
    }

    private function exigirPermJson(string $perm): bool
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), $perm)) {
            $this->jsonResp(['ok' => false, 'message' => 'Você não tem permissão para esta operação.'], 403);

            return false;
        }

        return true;
    }

    private function exigirPostJson(): bool
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            $this->jsonResp(['ok' => false, 'message' => 'Método não permitido.'], 405);

            return false;
        }

        return true;
    }

    private function jsonResp(array $payload, int $status = 200): void
    {
        $payload['csrf_token'] = $this->security->get_csrf_hash();
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    private function carregarCategoriasECentros(): array
    {
        $cats = [];
        $centros = [];
        if ($this->db->table_exists('financeiro_categorias')) {
            $cats = $this->db->where('ativo', 1)->order_by('nome', 'ASC')->get('financeiro_categorias')->result_array();
        }
        if ($this->db->table_exists('financeiro_centros_custo')) {
            $centros = $this->db->where('ativo', 1)->order_by('nome', 'ASC')->get('financeiro_centros_custo')->result_array();
        }

        return [$cats, $centros];
    }

    public function index()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vLancamento')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para acessar Caixa & Bancos.');
            redirect(base_url());
        }

        $permissao = $this->session->userdata('permissao');
        [$cats, $centros] = $this->carregarCategoriasECentros();

        $tab = (string) $this->input->get('tab');
        if (! in_array($tab, ['contas', 'turnos', 'taxas', 'conciliacao', 'fluxo'], true)) {
            $tab = 'contas';
        }

        $contas = $this->tesouraria_model->listarContasComSaldo(true);
        $saldoTotal = 0.0;
        foreach ($contas as $c) {
            if (! empty($c['ativo'])) {
                $saldoTotal = round($saldoTotal + $c['saldo_atual'], 2);
            }
        }

        $this->data['ts_tab_inicial'] = $tab;
        $this->data['ts_contas'] = $contas;
        $this->data['ts_saldo_total'] = $saldoTotal;
        $this->data['ts_tipos_conta'] = Tesouraria_model::TIPOS_CONTA;
        $this->data['ts_bandeiras'] = Tesouraria_model::BANDEIRAS;
        $this->data['ts_categorias'] = $cats;
        $this->data['ts_centros'] = $centros;
        $this->data['ts_exigir_caixa'] = $this->tesouraria_model->exigirCaixaAbertoAtivo();
        $this->data['ts_sem_conta'] = $this->tesouraria_model->contarLancamentosSemConta();
        $this->data['ts_pode_add'] = $this->permission->checkPermission($permissao, 'aLancamento');
        $this->data['ts_pode_edit'] = $this->permission->checkPermission($permissao, 'eLancamento');
        $this->data['ts_pode_del'] = $this->permission->checkPermission($permissao, 'dLancamento');
        $this->data['view'] = 'tesouraria/index';

        return $this->layout();
    }

    public function resumoJson(): void
    {
        if (! $this->exigirPermJson('vLancamento')) {
            return;
        }
        $contas = $this->tesouraria_model->listarContasComSaldo(true);
        $saldoTotal = 0.0;
        foreach ($contas as $c) {
            if (! empty($c['ativo'])) {
                $saldoTotal = round($saldoTotal + $c['saldo_atual'], 2);
            }
        }
        $turnos = $this->tesouraria_model->listarTurnos(30);
        $turnosAbertos = 0;
        foreach ($turnos as $t) {
            if ($t['status'] === 'aberto') {
                $turnosAbertos++;
            }
        }
        $concPend = (int) $this->db->where('status', 'pendente')->count_all_results('financeiro_conciliacoes');
        $fluxo30 = $this->tesouraria_model->gerarFluxoProjetado(30, null, false);

        $this->jsonResp([
            'ok' => true,
            'saldo_total' => $saldoTotal,
            'turnos_abertos' => $turnosAbertos,
            'conciliacao_pendentes' => $concPend,
            'projecao_30d' => (float) ($fluxo30['kpis']['saldo_final_projetado'] ?? 0),
            'dias_negativos_30d' => (int) ($fluxo30['kpis']['dias_negativos'] ?? 0),
            'sem_conta_qtd' => $this->tesouraria_model->contarLancamentosSemConta(),
            'contas' => $contas,
            'transferencias' => $this->tesouraria_model->listarTransferencias(40),
            'exigir_caixa_aberto' => $this->tesouraria_model->exigirCaixaAbertoAtivo(),
        ]);
    }

    // ---- CONTAS & TRANSFERÊNCIAS ----

    public function salvarConta(): void
    {
        if (! $this->exigirPostJson()) {
            return;
        }
        $id = (int) $this->input->post('id');
        if (! $this->exigirPermJson($id > 0 ? 'eLancamento' : 'aLancamento')) {
            return;
        }
        $res = $this->tesouraria_model->salvarConta([
            'id' => $id,
            'nome' => $this->input->post('nome'),
            'tipo' => $this->input->post('tipo'),
            'banco_nome' => $this->input->post('banco_nome'),
            'agencia' => $this->input->post('agencia'),
            'numero_conta' => $this->input->post('numero_conta'),
            'saldo_inicial' => $this->input->post('saldo_inicial'),
            'data_saldo_inicial' => $this->input->post('data_saldo_inicial'),
            'cor' => $this->input->post('cor'),
            'padrao' => $this->input->post('padrao') ? 1 : 0,
            'ativo' => $this->input->post('ativo') !== '0' ? 1 : 0,
            'observacoes' => $this->input->post('observacoes'),
        ]);
        if (! empty($res['ok'])) {
            log_info(($id > 0 ? 'Atualizou' : 'Cadastrou') . ' conta bancária #' . ($res['id'] ?? $id));
        }
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function excluirConta(): void
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('dLancamento')) {
            return;
        }
        $id = (int) $this->input->post('id');
        $res = $this->tesouraria_model->excluirConta($id);
        if (! empty($res['ok'])) {
            log_info('Removeu/desativou conta bancária #' . $id);
        }
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function extratoConta($id = 0): void
    {
        if (! $this->exigirPermJson('vLancamento')) {
            return;
        }
        $res = $this->tesouraria_model->obterExtratoConta((int) $id, 180);
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 404);
    }

    public function criarTransferencia(): void
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('aLancamento')) {
            return;
        }
        $uid = (int) $this->session->userdata('id_admin');
        $res = $this->tesouraria_model->criarTransferencia([
            'conta_origem_id' => $this->input->post('conta_origem_id'),
            'conta_destino_id' => $this->input->post('conta_destino_id'),
            'valor' => $this->input->post('valor'),
            'data_transferencia' => $this->input->post('data_transferencia'),
            'descricao' => $this->input->post('descricao'),
            'observacoes' => $this->input->post('observacoes'),
        ], $uid);
        if (! empty($res['ok'])) {
            log_info('Registrou transferência entre contas #' . ($res['id'] ?? 0));
        }
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function excluirTransferencia(): void
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('dLancamento')) {
            return;
        }
        $id = (int) $this->input->post('id');
        $res = $this->tesouraria_model->excluirTransferencia($id);
        if (! empty($res['ok'])) {
            log_info('Excluiu transferência entre contas #' . $id);
        }
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    // ---- TAXAS DE MAQUININHA / BANDEIRAS ----

    public function listarTaxas(): void
    {
        if (! $this->exigirPermJson('vLancamento')) {
            return;
        }
        $bandeira = (string) ($this->input->get('bandeira') ?: 'todas');
        $res = $this->tesouraria_model->listarTaxas($bandeira);
        $res['ok'] = true;
        $this->jsonResp($res);
    }

    public function salvarTaxasLote(): void
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('eLancamento')) {
            return;
        }
        $bandeira = (string) ($this->input->post('bandeira') ?: 'todas');
        $ativoPost = $this->input->post('ativo');
        $ativo = $ativoPost !== null ? ((string) $ativoPost === '1') : null;
        $itensRaw = json_decode((string) $this->input->post('itens_json'), true);
        if (! is_array($itensRaw)) {
            $this->jsonResp(['ok' => false, 'message' => 'Lista de taxas inválida.'], 422);

            return;
        }
        $res = $this->tesouraria_model->salvarTaxasLote($bandeira, $itensRaw, $ativo);
        if (! empty($res['ok'])) {
            log_info('Atualizou taxas de maquininha (bandeira: ' . $bandeira . ')');
        }
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    // ---- TURNOS DE CAIXA PDV ----

    public function listarTurnos(): void
    {
        if (! $this->exigirPermJson('vLancamento')) {
            return;
        }
        $this->jsonResp([
            'ok' => true,
            'exigir_caixa_aberto' => $this->tesouraria_model->exigirCaixaAbertoAtivo(),
            'turnos' => $this->tesouraria_model->listarTurnos(60),
        ]);
    }

    public function salvarConfigCaixa(): void
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('eLancamento')) {
            return;
        }
        $exigir = (string) $this->input->post('exigir_caixa_aberto') === '1' ? '1' : '0';
        $this->tesouraria_model->setConfigValor('pdv_exigir_caixa_aberto', $exigir);
        log_info('Configurou exigência de caixa aberto no PDV: ' . $exigir);
        $this->jsonResp([
            'ok' => true,
            'exigir_caixa_aberto' => $exigir === '1',
            'message' => $exigir === '1'
                ? 'Agora o PDV exige caixa aberto para finalizar vendas.'
                : 'Abertura obrigatória de caixa desativada.',
        ]);
    }

    public function comprovanteTurno($id = 0)
    {
        $perm = $this->session->userdata('permissao');
        if (! $this->permission->checkPermission($perm, 'vLancamento') && ! $this->permission->checkPermission($perm, 'vPdv')) {
            $this->session->set_flashdata('error', 'Sem permissão para visualizar comprovante de caixa.');
            redirect(base_url());
        }
        $rel = $this->tesouraria_model->obterComprovanteTurno((int) $id);
        if (! $rel) {
            show_404();
        }
        $emitente = $this->db->limit(1)->get('emitente')->row_array() ?: [];
        $formato = $this->input->get('formato') === 'a4' ? 'a4' : '80mm';

        $this->load->view('tesouraria/comprovante_turno', [
            'turno' => $rel,
            'emitente' => $emitente,
            'formato' => $formato,
        ]);
    }

    // ---- CONCILIAÇÃO OFX / CSV + REGRAS ----

    public function importarExtrato(): void
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('aLancamento')) {
            return;
        }
        $contaId = (int) $this->input->post('conta_id');
        if ($contaId <= 0) {
            $this->jsonResp(['ok' => false, 'message' => 'Selecione a conta bancária do extrato.'], 422);

            return;
        }
        if (empty($_FILES['extrato']['tmp_name']) || ! is_uploaded_file($_FILES['extrato']['tmp_name'])) {
            $this->jsonResp(['ok' => false, 'message' => 'Envie um arquivo .ofx ou .csv válido.'], 422);

            return;
        }
        $nome = (string) ($_FILES['extrato']['name'] ?? '');
        $ext = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        if (! in_array($ext, ['ofx', 'csv'], true)) {
            $this->jsonResp(['ok' => false, 'message' => 'Formato não suportado. Envie apenas arquivos .ofx ou .csv.'], 422);

            return;
        }
        $tam = (int) ($_FILES['extrato']['size'] ?? 0);
        if ($tam <= 0 || $tam > 5 * 1024 * 1024) {
            $this->jsonResp(['ok' => false, 'message' => 'Arquivo vazio ou maior que o limite de 5 MB.'], 422);

            return;
        }

        $conteudo = (string) @file_get_contents($_FILES['extrato']['tmp_name']);
        $res = $this->tesouraria_model->importarExtrato($contaId, $conteudo, $nome, $ext);
        if (! empty($res['ok'])) {
            log_info('Importou extrato ' . strtoupper($ext) . ' na conta #' . $contaId . ': ' . ($res['importados'] ?? 0) . ' novos');
        }
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function listarConciliacao(): void
    {
        if (! $this->exigirPermJson('vLancamento')) {
            return;
        }
        $contaId = (int) $this->input->get('conta_id');
        $status = (string) ($this->input->get('status') ?: 'pendente');
        $itens = $this->tesouraria_model->listarConciliacao($contaId, $status, 120);
        $this->jsonResp([
            'ok' => true,
            'itens' => $itens,
            'regras' => $this->tesouraria_model->listarRegras(false),
        ]);
    }

    public function conciliarItem(): void
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('eLancamento')) {
            return;
        }
        $concId = (int) $this->input->post('conciliacao_id');
        $lancId = (int) $this->input->post('lancamento_id');
        $uid = (int) $this->session->userdata('id_admin');
        $res = $this->tesouraria_model->conciliarComLancamento($concId, $lancId, $uid);
        if (! empty($res['ok'])) {
            log_info('Conciliou item #' . $concId . ' com lançamento #' . $lancId);
        }
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function criarLancamentoConciliacao(): void
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('aLancamento')) {
            return;
        }
        $concId = (int) $this->input->post('conciliacao_id');
        $uid = (int) $this->session->userdata('id_admin');
        $res = $this->tesouraria_model->criarLancamentoEConciliar($concId, [
            'descricao' => $this->input->post('descricao'),
            'categoria_id' => $this->input->post('categoria_id'),
            'centro_custo_id' => $this->input->post('centro_custo_id'),
            'forma_pgto' => $this->input->post('forma_pgto'),
            'salvar_regra' => (string) $this->input->post('salvar_regra') === '1',
            'padrao_texto' => $this->input->post('padrao_texto'),
            'regra_id' => $this->input->post('regra_id'),
        ], $uid);
        if (! empty($res['ok'])) {
            log_info('Criou lançamento via conciliação #' . ($res['lancamento_id'] ?? 0));
        }
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function ignorarConciliacao(): void
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('eLancamento')) {
            return;
        }
        $res = $this->tesouraria_model->ignorarConciliacao((int) $this->input->post('conciliacao_id'));
        $this->jsonResp($res);
    }

    public function desfazerConciliacao(): void
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('eLancamento')) {
            return;
        }
        $res = $this->tesouraria_model->desfazerConciliacao((int) $this->input->post('conciliacao_id'));
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function listarRegras(): void
    {
        if (! $this->exigirPermJson('vLancamento')) {
            return;
        }
        $this->jsonResp([
            'ok' => true,
            'regras' => $this->tesouraria_model->listarRegras(false),
        ]);
    }

    public function salvarRegra(): void
    {
        if (! $this->exigirPostJson()) {
            return;
        }
        $id = (int) $this->input->post('id');
        if (! $this->exigirPermJson($id > 0 ? 'eLancamento' : 'aLancamento')) {
            return;
        }
        $res = $this->tesouraria_model->salvarRegra([
            'id' => $id,
            'padrao_texto' => $this->input->post('padrao_texto'),
            'tipo' => $this->input->post('tipo'),
            'categoria_id' => $this->input->post('categoria_id'),
            'centro_custo_id' => $this->input->post('centro_custo_id'),
            'forma_pgto' => $this->input->post('forma_pgto'),
            'descricao_padrao' => $this->input->post('descricao_padrao'),
            'ativo' => $this->input->post('ativo') !== '0' ? 1 : 0,
        ]);
        $this->jsonResp($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function excluirRegra(): void
    {
        if (! $this->exigirPostJson() || ! $this->exigirPermJson('dLancamento')) {
            return;
        }
        $res = $this->tesouraria_model->excluirRegra((int) $this->input->post('id'));
        $this->jsonResp($res);
    }

    // ---- FLUXO DE CAIXA PROJETADO ----

    public function fluxoProjetadoJson(): void
    {
        if (! $this->exigirPermJson('vLancamento')) {
            return;
        }
        $dias = (int) ($this->input->get('dias') ?: 30);
        $contaId = (int) $this->input->get('conta_id');
        $incluirAtrasados = (string) $this->input->get('incluir_atrasados') === '1';

        $res = $this->tesouraria_model->gerarFluxoProjetado($dias, $contaId > 0 ? $contaId : null, $incluirAtrasados);
        $this->jsonResp($res);
    }
}
