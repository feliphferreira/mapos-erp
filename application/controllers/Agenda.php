<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Agenda extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('agenda_model');
        $this->load->model('os_model');
        $this->load->model('mapos_model');
        $this->data['menuAgenda'] = 'Agenda';
    }

    public function index()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vAgenda')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para acessar a Agenda de Fluxos.');
            redirect(base_url());
        }

        $usuarioId = (int) $this->session->userdata('id_admin');
        $agendaPrefs = $this->agenda_model->getPreferenciasUsuario($usuarioId);
        $this->data['agenda_user_prefs'] = $agendaPrefs;
        $this->data['agenda_fluxos'] = $this->agenda_model->ordenarFluxosPorPreferencia($this->agenda_model->getFluxos(true), $agendaPrefs);
        $this->data['agenda_tecnicos'] = $this->agenda_model->getTecnicosAtivos();
        $this->data['agenda_master_token'] = $this->agenda_model->getMasterToken();
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        $this->data['view'] = 'agenda/index';

        return $this->layout();
    }

    public function eventos()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vAgenda')) {
            return $this->jsonResponse(['error' => 'Sem permissão'], 403);
        }

        $startRaw = (string) ($this->input->get('start') ?: date('Y-m-01'));
        $endRaw = (string) ($this->input->get('end') ?: date('Y-m-t'));
        $startYmd = $this->agenda_model->normalizarDataSql(substr($startRaw, 0, 10)) ?: date('Y-m-01');
        $endYmd = $this->agenda_model->normalizarDataSql(substr($endRaw, 0, 10)) ?: date('Y-m-t');

        if ($this->input->get('inclusivo') !== '1' && $endYmd > $startYmd) {
            $endYmd = date('Y-m-d', strtotime($endYmd . ' -1 day'));
        }
        if ($endYmd < $startYmd) {
            $endYmd = $startYmd;
        }

        $fluxoIdsOpt = null;
        if ($this->input->get('fluxo_ids_present') === '1') {
            $rawIds = (string) $this->input->get('fluxo_ids');
            $fluxoIdsOpt = $rawIds !== '' ? array_values(array_unique(array_filter(array_map('intval', explode(',', $rawIds))))) : [];
        }

        $itens = $this->agenda_model->listarItensPeriodo($startYmd, $endYmd, [
            'fluxo_ids' => $fluxoIdsOpt,
            'status_os' => (string) ($this->input->get('status_os') ?: ''),
            'tecnico_id' => (int) ($this->input->get('tecnico_id') ?: 0),
        ]);

        return $this->jsonResponse($itens, 200);
    }

    public function previa_dia_os()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vAgenda')) {
            return $this->jsonResponse(['data' => date('Y-m-d'), 'itens_dia' => [], 'conflitos' => []], 200);
        }

        $dataYmd = $this->agenda_model->normalizarDataSql($this->input->get('data') ?: date('Y-m-d')) ?: date('Y-m-d');
        $inicioSql = $this->normalizarDateTimeParam($this->input->get('inicio'));
        $fimSql = $this->normalizarDateTimeParam($this->input->get('fim'));
        $tecnicoId = (int) ($this->input->get('tecnico_id') ?: 0);
        $ignorarOsId = (int) ($this->input->get('os_id') ?: 0);

        $res = $this->agenda_model->obterPreviaDiaOs($dataYmd, $inicioSql, $fimSql, $tecnicoId, $ignorarOsId);

        return $this->jsonResponse($res, 200);
    }

    public function salvar_fluxo()
    {
        if (! $this->podeEditarAgenda()) {
            return $this->jsonResponse(['success' => false, 'message' => 'Você não tem permissão para gerenciar fluxos.'], 403);
        }

        $id = (int) ($this->input->post('id') ?: 0) ?: null;
        $preset = trim((string) $this->input->post('preset'));

        $dados = [
            'nome' => $this->input->post('nome'),
            'descricao' => $this->input->post('descricao'),
            'cor' => $this->input->post('cor'),
            'icone' => $this->input->post('icone'),
            'tipo_rotulo' => $this->input->post('tipo_rotulo'),
            'origem' => $this->input->post('origem'),
            'ics_url' => $this->input->post('ics_url'),
            'visivel_padrao' => $this->input->post('visivel_padrao') !== null ? $this->input->post('visivel_padrao') : 1,
            'permite_concluir' => $this->input->post('permite_concluir') !== null ? $this->input->post('permite_concluir') : null,
            'ordem' => $this->input->post('ordem') !== null ? $this->input->post('ordem') : 10,
        ];

        if ($preset === 'onibus') {
            $dados['nome'] = trim((string) $dados['nome']) ?: 'Horários de Ônibus';
            $dados['descricao'] = trim((string) $dados['descricao']) ?: 'Chegadas, tempo de permanência em box e saídas.';
            $dados['cor'] = trim((string) $dados['cor']) ?: '#f59e0b';
            $dados['icone'] = trim((string) $dados['icone']) ?: 'bx-bus';
            $dados['tipo_rotulo'] = 'permanencia';
            $dados['origem'] = 'manual';
            $dados['permite_concluir'] = 0;
            $dados['ordem'] = 2;
        }

        $res = $this->agenda_model->salvarFluxo($dados, $id);
        if (! empty($res['success'])) {
            $prefs = $this->agenda_model->getPreferenciasUsuario((int) $this->session->userdata('id_admin'));
            $res['fluxos'] = $this->agenda_model->ordenarFluxosPorPreferencia($this->agenda_model->getFluxos(true), $prefs);
            $res['message'] = $id ? 'Fluxo atualizado com sucesso!' : 'Fluxo criado com sucesso!';
        }

        return $this->jsonResponse($res, 200);
    }

    public function excluir_fluxo()
    {
        if (! $this->podeEditarAgenda()) {
            return $this->jsonResponse(['success' => false, 'message' => 'Sem permissão para excluir fluxos.'], 403);
        }

        $id = (int) $this->input->post('id');
        $res = $this->agenda_model->excluirFluxo($id);
        if (! empty($res['success'])) {
            $prefs = $this->agenda_model->getPreferenciasUsuario((int) $this->session->userdata('id_admin'));
            $res['fluxos'] = $this->agenda_model->ordenarFluxosPorPreferencia($this->agenda_model->getFluxos(true), $prefs);
            $res['message'] = 'Fluxo excluído com sucesso!';
        }

        return $this->jsonResponse($res, 200);
    }

    public function salvar_preferencias()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vAgenda')) {
            return $this->jsonResponse(['success' => false, 'message' => 'Sem permissão para salvar preferências da agenda.'], 403);
        }

        $usuarioId = (int) $this->session->userdata('id_admin');
        $payload = [];
        foreach (['fluxo_ordem', 'view_mode', 'selected_fluxo_id', 'status_os', 'tecnico_id', 'live_lock'] as $campo) {
            if (array_key_exists($campo, $_POST)) {
                $payload[$campo] = $this->input->post($campo);
            }
        }

        $res = $this->agenda_model->salvarPreferenciasUsuario($usuarioId, $payload);

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_status_header(200)
            ->set_output(json_encode($res, JSON_UNESCAPED_UNICODE));
    }

    public function salvar_evento()
    {
        if (! $this->podeEditarAgenda()) {
            return $this->jsonResponse(['success' => false, 'message' => 'Você não tem permissão para salvar agendamentos.'], 403);
        }

        $escopo = trim((string) ($this->input->post('escopo_edicao') ?: 'serie'));
        $id = (int) ($this->input->post('id') ?: 0) ?: null;
        $dataOriginal = trim((string) $this->input->post('data_original'));

        if ($escopo === 'cancelar_dia') {
            $res = $this->agenda_model->cancelarOcorrenciaDia($id, $dataOriginal);
            if (! empty($res['success'])) {
                $res['message'] = 'Horário cancelado apenas para este dia.';
            }
            return $this->jsonResponse($res, 200);
        }

        if ($escopo === 'restaurar_dia') {
            $res = $this->agenda_model->restaurarOcorrenciaDia($id, $dataOriginal);
            if (! empty($res['success'])) {
                $res['message'] = 'Ocorrência restaurada ao horário padrão da série.';
            }
            return $this->jsonResponse($res, 200);
        }

        if ($escopo === 'excecao_dia') {
            $res = $this->agenda_model->salvarExcecao($id, $dataOriginal, [
                'cancelado' => 0,
                'novo_titulo' => $this->input->post('titulo'),
                'nova_data_inicio' => $this->input->post('data_inicio'),
                'nova_hora_inicio' => $this->input->post('hora_inicio'),
                'nova_data_fim' => $this->input->post('data_fim'),
                'nova_hora_fim' => $this->input->post('hora_fim'),
                'nova_observacao' => $this->input->post('descricao'),
            ]);
            if (! empty($res['success'])) {
                $res['message'] = 'Alteração salva apenas para este dia!';
            }
            return $this->jsonResponse($res, 200);
        }

        $res = $this->agenda_model->salvarEvento([
            'fluxo_id' => $this->input->post('fluxo_id'),
            'os_id' => $this->input->post('os_id'),
            'titulo' => $this->input->post('titulo'),
            'local_ou_veiculo' => $this->input->post('local_ou_veiculo'),
            'descricao' => $this->input->post('descricao'),
            'cor_custom' => $this->input->post('cor_custom'),
            'data_inicio' => $this->input->post('data_inicio'),
            'hora_inicio' => $this->input->post('hora_inicio'),
            'data_fim' => $this->input->post('data_fim'),
            'hora_fim' => $this->input->post('hora_fim'),
            'dia_inteiro' => $this->input->post('dia_inteiro'),
            'recorrencia_tipo' => $this->input->post('recorrencia_tipo'),
            'recorrencia_intervalo' => $this->input->post('recorrencia_intervalo'),
            'recorrencia_dias_semana' => $this->input->post('recorrencia_dias_semana'),
            'recorrencia_dias_mes' => $this->input->post('recorrencia_dias_mes'),
            'recorrencia_fim' => $this->input->post('recorrencia_fim'),
            'criado_por' => (int) $this->session->userdata('id_admin'),
        ], $id);

        if (! empty($res['success'])) {
            $res['message'] = $id ? 'Agendamento atualizado com sucesso!' : 'Agendamento criado no fluxo!';
        }

        return $this->jsonResponse($res, 200);
    }

    public function excluir_evento()
    {
        if (! $this->podeEditarAgenda()) {
            return $this->jsonResponse(['success' => false, 'message' => 'Sem permissão para excluir agendamentos.'], 403);
        }

        $id = (int) $this->input->post('id');
        $res = $this->agenda_model->excluirEvento($id);
        if (! empty($res['success'])) {
            $res['message'] = 'Agendamento excluído com sucesso!';
        }

        return $this->jsonResponse($res, 200);
    }

    public function buscar_os()
    {
        if (! session_id() || ! $this->session->userdata('logado') || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'vAgenda')) {
            return $this->jsonResponse(['ok' => false, 'itens' => []], 403);
        }

        $q = trim((string) $this->input->get('q', true));
        $itens = $this->agenda_model->buscarOsParaVinculo($q, 15);

        return $this->jsonResponse(['ok' => true, 'itens' => $itens], 200);
    }

    public function verificar_conflito()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vAgenda')) {
            return $this->jsonResponse(['tem_conflito' => false, 'conflitos' => [], 'sugestao' => null], 200);
        }

        $res = $this->agenda_model->verificarConflitoHorario([
            'fluxo_id' => (int) ($this->input->get_post('fluxo_id') ?: 0),
            'is_os' => $this->input->get_post('is_os') == '1',
            'ignorar_evento_id' => (int) ($this->input->get_post('ignorar_evento_id') ?: 0),
            'ignorar_data_original' => (string) ($this->input->get_post('ignorar_data_original') ?: ''),
            'ignorar_os_id' => (int) ($this->input->get_post('ignorar_os_id') ?: 0),
            'tecnico_id' => (int) ($this->input->get_post('tecnico_id') ?: 0),
            'data_inicio' => $this->input->get_post('data_inicio'),
            'hora_inicio' => $this->input->get_post('hora_inicio'),
            'data_fim' => $this->input->get_post('data_fim'),
            'hora_fim' => $this->input->get_post('hora_fim'),
        ]);

        return $this->jsonResponse($res, 200);
    }

    public function previa_concluir()
    {
        if (! $this->podeEditarAgenda()) {
            return $this->jsonResponse(['success' => false, 'message' => 'Você não tem permissão para concluir agendamentos.'], 403);
        }

        $tipoItem = $this->input->get_post('tipo_item') === 'os' ? 'os' : 'fluxo_evento';
        $id = (int) ($this->input->get_post('id') ?: 0);
        $dataOrig = $this->input->get_post('data_original');
        $horaConclusao = $this->input->get_post('hora_conclusao');

        $res = $this->agenda_model->obterPreviaConclusao($tipoItem, $id, $dataOrig, $horaConclusao);

        return $this->jsonResponse($res, 200);
    }

    public function concluir_item()
    {
        if (! $this->podeEditarAgenda()) {
            return $this->jsonResponse(['success' => false, 'message' => 'Você não tem permissão para concluir agendamentos.'], 403);
        }

        $tipoItem = $this->input->post('tipo_item') === 'os' ? 'os' : 'fluxo_evento';
        $id = (int) ($this->input->post('id') ?: 0);
        $dataOrig = $this->input->post('data_original');
        $horaConclusao = $this->input->post('hora_conclusao');
        $adiantarDemais = $this->input->post('adiantar_demais') == '1';
        $finalizarOs = $this->input->post('finalizar_os') == '1' && $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs');

        $res = $this->agenda_model->concluirItem($tipoItem, $id, $dataOrig, $horaConclusao, $adiantarDemais, $finalizarOs);
        if (! empty($res['success'])) {
            log_info("Concluiu agendamento na Agenda ({$tipoItem} #{$id})" . ($adiantarDemais ? ' e adiantou itens posteriores' : ''));
        }

        return $this->jsonResponse($res, 200);
    }

    public function sincronizar_ics()
    {
        if (! $this->podeEditarAgenda()) {
            return $this->jsonResponse(['success' => false, 'message' => 'Sem permissão para importar/sincronizar.'], 403);
        }

        $fluxoId = (int) $this->input->post('fluxo_id');
        $fluxo = $this->agenda_model->getFluxoById($fluxoId);
        if (! $fluxo) {
            return $this->jsonResponse(['success' => false, 'message' => 'Selecione um fluxo válido para receber os eventos do Google Agenda (.ics).'], 200);
        }

        if (isset($_FILES['arquivo_ics']) && ! empty($_FILES['arquivo_ics']['tmp_name']) && (int) ($_FILES['arquivo_ics']['error'] ?? 1) === UPLOAD_ERR_OK) {
            $conteudo = file_get_contents($_FILES['arquivo_ics']['tmp_name']);
            $res = $this->agenda_model->importarIcsTexto($fluxoId, $conteudo);
            if (! empty($res['success'])) {
                $this->db->where('id', $fluxoId)->update('agenda_fluxos', ['ics_ultima_sync' => date('Y-m-d H:i:s')]);
            }
            return $this->jsonResponse($res, 200);
        }

        $icsUrlPost = trim((string) $this->input->post('ics_url'));
        if ($icsUrlPost !== '') {
            $updIcs = ['ics_url' => $icsUrlPost];
            if ($fluxo->origem !== 'sistema_os') {
                $updIcs['origem'] = 'ics_externo';
            }
            $this->db->where('id', $fluxoId)->update('agenda_fluxos', $updIcs);
        }

        $res = $this->agenda_model->sincronizarIcsUrl($fluxoId);

        return $this->jsonResponse($res, 200);
    }

    private function podeEditarAgenda()
    {
        $perm = $this->session->userdata('permissao');
        return $this->permission->checkPermission($perm, 'eOs') || $this->permission->checkPermission($perm, 'aOs');
    }

    private function normalizarDateTimeParam($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})[ T](\d{1,2}):(\d{2})(?::(\d{2}))?$/', $raw, $m)) {
            $s = isset($m[6]) ? (int) $m[6] : 0;
            return sprintf('%04d-%02d-%02d %02d:%02d:%02d', (int) $m[3], (int) $m[2], (int) $m[1], (int) $m[4], (int) $m[5], $s);
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})[ T](\d{1,2}):(\d{2})(?::(\d{2}))?$/', $raw, $m)) {
            $s = isset($m[6]) ? (int) $m[6] : 0;
            return sprintf('%04d-%02d-%02d %02d:%02d:%02d', (int) $m[1], (int) $m[2], (int) $m[3], (int) $m[4], (int) $m[5], $s);
        }

        return null;
    }

    private function jsonResponse($payload, $statusCode = 200)
    {
        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_status_header($statusCode)
            ->set_output(json_encode($payload));
    }
}
