<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Pos_servico extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('pos_servico_model');
        $this->load->model('os_model');
        $this->load->model('mapos_model');
        $this->data['menuPosServico'] = 'PosServico';
    }

    /**
     * Página principal da Central de Acompanhamento e Pós-Serviço
     */
    public function index()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPosServico')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para acessar o Pós-Serviço de O.S.');
            redirect(base_url());
        }

        $janela = $this->input->get('janela') !== null ? $this->input->get('janela') : 'elegiveis';
        $status = $this->input->get('status') !== null ? $this->input->get('status') : 'todos';
        $pesquisa = $this->input->get('pesquisa') !== null ? trim((string) $this->input->get('pesquisa')) : '';
        $focusOsId = (int) ($this->input->get('focus_os') ?: 0);

        $configs = $this->pos_servico_model->getConfigs();

        $results = $this->pos_servico_model->getListaPosServico([
            'janela' => $janela,
            'status' => $status,
            'pesquisa' => $pesquisa,
            'dias_minimos' => $configs['pos_dias_apos'],
            'dias_maximo' => $configs['pos_dias_maximo'],
        ]);

        // Se a OS focada já está na lista, mantém sua posição natural na sequência; só busca fallback se não constar
        if ($focusOsId > 0) {
            $foundInList = false;
            foreach ($results as $r) {
                if ((int) $r->idOs === $focusOsId) {
                    $foundInList = true;
                    break;
                }
            }
            if (! $foundInList) {
                $focusedItem = $this->pos_servico_model->getByOsId($focusOsId);
                if ($focusedItem) {
                    $results = array_values($results);
                    array_unshift($results, $focusedItem);
                }
            }
        }

        $this->data['results'] = $results;
        $this->data['stats'] = $this->pos_servico_model->getEstatisticas();
        $this->data['pos_configs'] = $configs;
        $this->data['pos_default_templates'] = $this->pos_servico_model->getDefaultTemplates();
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        $this->data['filtro_janela'] = $janela;
        $this->data['filtro_status'] = $status;
        $this->data['filtro_pesquisa'] = $pesquisa;
        $this->data['focus_os_id'] = $focusOsId;
        $abrirWhats = strtolower(trim((string) $this->input->get('abrir_whats')));
        $this->data['abrir_whats'] = in_array($abrirWhats, ['feedback', 'google', 'cupom'], true) ? $abrirWhats : '';
        $this->data['pode_editar_cliente'] = (
            $this->permission->checkPermission($this->session->userdata('permissao'), 'eCliente')
            || $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')
        );
        $this->data['view'] = 'pos_servico/index';

        return $this->layout();
    }

    /**
     * Endpoint JSON para o Popup Persistente e Discreto no Rodapé
     */
    public function resumo_popup()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPosServico')) {
            return $this->output->set_content_type('application/json')->set_output(json_encode([
                'ativo' => false,
                'total' => 0,
                'itens' => [],
            ]));
        }

        $configs = $this->pos_servico_model->getConfigs();
        if (($configs['pos_popup_ativo'] ?? '1') !== '1') {
            return $this->output->set_content_type('application/json')->set_output(json_encode([
                'ativo' => false,
                'total' => 0,
                'itens' => [],
            ]));
        }

        $emitente = $this->mapos_model->getEmitente();
        $nomeEmitente = $emitente && ! empty($emitente->nome) ? $emitente->nome : ($this->data['configuration']['app_name'] ?? 'Map-OS');

        $listaPendentes = $this->pos_servico_model->getListaPosServico([
            'janela' => 'elegiveis',
            'status' => 'pendente',
            'dias_minimos' => $configs['pos_dias_apos'],
            'dias_maximo' => $configs['pos_dias_maximo'],
            'limit' => 25,
        ]);

        $itensFormatados = [];
        $osJaListadas = [];
        foreach ($listaPendentes as $item) {
            $oid = (int) $item->idOs;
            $osJaListadas[$oid] = true;

            $aparelho = ! empty($item->modelo_aparelho)
                ? $this->pos_servico_model->limparTexto($item->modelo_aparelho)
                : (! empty($item->checklist_modelo)
                    ? $this->pos_servico_model->limparTexto($item->checklist_modelo)
                    : $this->pos_servico_model->limparTexto($item->descricaoProduto));
            if ($aparelho === '') {
                $aparelho = ! empty($item->lista_servicos) ? $this->pos_servico_model->limparTexto($item->lista_servicos) : 'Serviço técnico';
            }
            if (mb_strlen($aparelho) > 55) {
                $aparelho = mb_substr($aparelho, 0, 52) . '...';
            }

            $servicosResumo = ! empty($item->lista_servicos)
                ? $this->pos_servico_model->limparTexto($item->lista_servicos)
                : (! empty($item->lista_produtos) ? $this->pos_servico_model->limparTexto($item->lista_produtos) : $aparelho);

            $zap = $this->extrairWhatsapp($item->celular_cliente ?? '', $item->telefone_cliente ?? '');

            $msgFeedback = $this->montarMensagem($configs['pos_msg_feedback'], $item, $configs, $nomeEmitente);
            $msgGoogle = $this->montarMensagem($configs['pos_msg_google'], $item, $configs, $nomeEmitente);

            $itensFormatados[] = [
                'item_tipo' => 'pos_servico',
                'os_id' => $oid,
                'cliente_id' => (int) $item->idClientes,
                'cliente_nome' => $this->pos_servico_model->limparTexto($item->nomeCliente ?? ''),
                'aparelho' => $aparelho,
                'servicos' => $servicosResumo,
                'dias_faturado' => (int) $item->dias_faturado,
                'data_conclusao' => $item->data_conclusao ? date('d/m/Y', strtotime($item->data_conclusao)) : '',
                'whatsapp' => $zap,
                'msg_feedback' => $msgFeedback,
                'msg_google' => $msgGoogle,
                'url_painel' => site_url('pos_servico?focus_os=' . $oid),
                'url_whats_feedback' => site_url('pos_servico?focus_os=' . $oid . '&abrir_whats=feedback'),
                'url_whats_google' => site_url('pos_servico?focus_os=' . $oid . '&abrir_whats=google'),
            ];
        }

        // Retornos preventivos próximos (até +7 dias) ou atrasados recentes (até -14 dias)
        $retornosProximos = $this->pos_servico_model->getRetornosProximos(7, 14, 10);
        $itensRetornoPrioritarios = [];
        $itensRetornoRestantes = [];
        foreach ($retornosProximos as $ret) {
            $oid = (int) $ret->idOs;
            $diasPara = (int) $ret->dias_para_retorno;
            if ($diasPara === 0) {
                $retBadge = 'Retorno hoje';
            } elseif ($diasPara === 1) {
                $retBadge = 'Retorno amanhã';
            } elseif ($diasPara > 1) {
                $retBadge = "Retorno em {$diasPara} dias";
            } else {
                $atraso = abs($diasPara);
                $retBadge = $atraso === 1 ? 'Retorno há 1 dia' : "Retorno há {$atraso} dias";
            }

            $dataRetFmt = date('d/m/Y', strtotime($ret->retorno_agendado_data));
            $motivoRet = $ret->retorno_agendado_motivo !== '' ? $ret->retorno_agendado_motivo : 'Revisão preventiva agendada';
            $apRet = ! empty($ret->modelo_aparelho)
                ? $ret->modelo_aparelho
                : ($ret->descricaoProduto !== '' ? $ret->descricaoProduto : 'seu equipamento');
            if (mb_strlen($apRet) > 55) {
                $apRet = mb_substr($apRet, 0, 52) . '...';
            }
            $zapRet = $this->extrairWhatsapp($ret->celular_cliente ?? '', $ret->telefone_cliente ?? '');
            $msgRetorno = "Olá, *{$ret->nomeCliente}*! Passando para lembrar da sua revisão preventiva ({$motivoRet}) referente à OS *#{$oid}* ({$apRet}), prevista para *{$dataRetFmt}*. Gostaria de confirmar o melhor horário? — *{$nomeEmitente}*";

            $cardRet = [
                'item_tipo' => 'retorno',
                'os_id' => $oid,
                'cliente_id' => (int) $ret->idClientes,
                'cliente_nome' => $ret->nomeCliente,
                'aparelho' => $apRet,
                'servicos' => $motivoRet,
                'dias_faturado' => 0,
                'retorno_data' => $dataRetFmt,
                'retorno_motivo' => $motivoRet,
                'retorno_badge' => $retBadge,
                'whatsapp' => $zapRet,
                'msg_retorno' => $msgRetorno,
                'url_painel' => site_url('pos_servico?focus_os=' . $oid),
                'url_whats_feedback' => site_url('pos_servico?focus_os=' . $oid . '&abrir_whats=feedback'),
            ];

            if (isset($osJaListadas[$oid])) {
                foreach ($itensFormatados as &$existente) {
                    if ($existente['os_id'] === $oid) {
                        $existente['retorno_badge'] = $retBadge;
                        $existente['retorno_data'] = $dataRetFmt;
                        $existente['retorno_motivo'] = $motivoRet;
                        $existente['msg_retorno'] = $msgRetorno;
                        break;
                    }
                }
                unset($existente);
            } elseif ($diasPara <= 0) {
                $itensRetornoPrioritarios[] = $cardRet;
            } else {
                $itensRetornoRestantes[] = $cardRet;
            }
        }

        $itensFinais = array_merge($itensRetornoPrioritarios, $itensFormatados, $itensRetornoRestantes);

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'ativo' => true,
            'dias_config' => (int) $configs['pos_dias_apos'],
            'total' => count($itensFinais),
            'itens' => $itensFinais,
            'url_central' => site_url('pos_servico'),
        ]));
    }

    /**
     * Detalhes completos de uma OS para o Modal de Ferramentas / Raio-X do Pós-Serviço
     */
    public function detalhes_os($os_id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPosServico')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão']));
        }

        $os_id = (int) $os_id;
        $item = $this->pos_servico_model->getByOsId($os_id);
        if (! $item) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'OS não encontrada.']));
        }

        $servicos = $this->os_model->getServicos($os_id) ?: [];
        $produtos = $this->os_model->getProdutos($os_id) ?: [];
        $anotacoes = $this->os_model->getAnotacoes($os_id) ?: [];

        $checklists = [];
        if ($this->db->table_exists('checklists')) {
            $this->load->model('checklists_model');
            $checklists = $this->checklists_model->getByOsId($os_id) ?: [];
        }

        $configs = $this->pos_servico_model->getConfigs();
        $emitente = $this->mapos_model->getEmitente();
        $nomeEmitente = $emitente && ! empty($emitente->nome) ? $emitente->nome : ($this->data['configuration']['app_name'] ?? 'Map-OS');

        $item->nomeCliente = $this->pos_servico_model->limparTexto($item->nomeCliente ?? '');
        $item->lista_servicos = $this->pos_servico_model->limparTexto($item->lista_servicos ?? '');
        $item->lista_produtos = $this->pos_servico_model->limparTexto($item->lista_produtos ?? '');
        $item->checklist_modelo = $this->pos_servico_model->limparTexto($item->checklist_modelo ?? '');

        $zap = $this->extrairWhatsapp($item->celular_cliente ?? '', $item->telefone_cliente ?? '');
        $telefoneFormatado = $zap !== ''
            ? trim((string) ($item->celular_cliente ?: ($item->telefone_cliente ?: '')))
            : '';
        $podeEditarCliente = (
            $this->permission->checkPermission($this->session->userdata('permissao'), 'eCliente')
            || $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')
        );

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => true,
            'item' => $item,
            'servicos' => $servicos,
            'produtos' => $produtos,
            'anotacoes' => $anotacoes,
            'checklists' => $checklists,
            'whatsapp' => $zap,
            'telefone_formatado' => $telefoneFormatado,
            'pode_editar_cliente' => $podeEditarCliente,
            'retorno_agenda_evento_id' => (int) ($item->retorno_agenda_evento_id ?? 0),
            'url_agenda' => site_url('agenda'),
            'envios' => [
                'feedback' => ! empty($item->enviado_feedback_em) ? date('d/m/Y H:i', strtotime($item->enviado_feedback_em)) : null,
                'google' => ! empty($item->enviado_google_em) ? date('d/m/Y H:i', strtotime($item->enviado_google_em)) : null,
                'cupom' => ! empty($item->enviado_cupom_em) ? date('d/m/Y H:i', strtotime($item->enviado_cupom_em)) : null,
            ],
            'mensagens' => [
                'feedback' => $this->montarMensagem($configs['pos_msg_feedback'], $item, $configs, $nomeEmitente),
                'google' => $this->montarMensagem($configs['pos_msg_google'], $item, $configs, $nomeEmitente),
                'cupom' => $this->montarMensagem($configs['pos_msg_cupom'], $item, $configs, $nomeEmitente),
            ],
        ]));
    }

    /**
     * Salva o telefone/WhatsApp diretamente no cadastro do cliente vinculado à OS
     */
    public function salvar_telefone_cliente()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->output->set_content_type('application/json')->set_status_header(405)
                ->set_output(json_encode(['result' => false, 'message' => 'Método não permitido.']));
        }

        $temPermissao = $this->permission->checkPermission($this->session->userdata('permissao'), 'vPosServico')
            && (
                $this->permission->checkPermission($this->session->userdata('permissao'), 'eCliente')
                || $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')
            );

        if (! $temPermissao) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para atualizar o telefone do cliente.']));
        }

        $os_id = (int) $this->input->post('os_id');
        $telefoneBruto = trim((string) $this->input->post('telefone', true));

        $item = $this->pos_servico_model->getByOsId($os_id);
        if (! $item) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Ordem de Serviço não encontrada.']));
        }

        $norm = $this->normalizarTelefone($telefoneBruto);
        if (! $norm['valido']) {
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Informe um número de telefone válido com DDD (10 ou 11 dígitos).']));
        }

        $ok = $this->pos_servico_model->atualizarTelefoneCliente((int) $item->idClientes, $norm['formatado']);
        if (! $ok) {
            return $this->output->set_content_type('application/json')->set_status_header(500)
                ->set_output(json_encode(['result' => false, 'message' => 'Não foi possível salvar o telefone no cadastro do cliente.']));
        }

        log_info("Atualizou celular/WhatsApp do cliente #{$item->idClientes} via Pós-Serviço (OS #{$os_id})");

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => true,
            'os_id' => $os_id,
            'cliente_id' => (int) $item->idClientes,
            'telefone_formatado' => $norm['formatado'],
            'whatsapp' => $norm['whatsapp'],
            'stats' => $this->pos_servico_model->getEstatisticas(),
            'message' => 'Telefone salvo no cadastro do cliente!',
        ]));
    }

    /**
     * Atualiza status (pendente / verificado / ignorado)
     */
    public function alterar_status()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPosServico')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $os_id = (int) $this->input->post('os_id');
        $status = $this->input->post('status');
        if (! in_array($status, ['pendente', 'verificado', 'ignorado'])) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'message' => 'Status inválido.']));
        }

        $data = [
            'status' => $status,
        ];
        if ($status === 'verificado') {
            $data['verificado_em'] = date('Y-m-d H:i:s');
            $data['verificado_por'] = (int) $this->session->userdata('id_admin');
        } else {
            $data['verificado_em'] = null;
        }

        $ok = $this->pos_servico_model->atualizarPosServico($os_id, $data);
        log_info("Alterou status de Pós-Serviço da OS #{$os_id} para {$status}");

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => (bool) $ok,
            'status' => $status,
            'verificado_em' => $data['verificado_em'] ? date('d/m/Y H:i', strtotime($data['verificado_em'])) : null,
            'stats' => $this->pos_servico_model->getEstatisticas(),
        ]));
    }

    /**
     * Salva avaliação do cliente (nota 1 a 5 estrelas, comentário e anotações internas de pós-venda)
     */
    public function salvar_avaliacao()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPosServico')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $os_id = (int) $this->input->post('os_id');
        $nota = $this->input->post('avaliacao_nota');
        $notaVal = ($nota !== null && $nota !== '' && (int) $nota >= 1 && (int) $nota <= 5) ? (int) $nota : null;
        $comentario = trim((string) $this->input->post('avaliacao_comentario'));
        $anotacoes = trim((string) $this->input->post('anotacoes_internas'));
        $marcarVerificado = $this->input->post('marcar_verificado') === '1';
        $retornoData = $this->input->post('retorno_agendado_data') ?: null;
        $retornoMotivo = trim((string) $this->input->post('retorno_agendado_motivo')) ?: null;

        $data = [
            'avaliacao_nota' => $notaVal,
            'avaliacao_comentario' => $comentario,
            'anotacoes_internas' => $anotacoes,
            'retorno_agendado_data' => $retornoData,
            'retorno_agendado_motivo' => $retornoMotivo,
        ];

        if ($marcarVerificado) {
            $data['status'] = 'verificado';
            $data['verificado_em'] = date('Y-m-d H:i:s');
            $data['verificado_por'] = (int) $this->session->userdata('id_admin');
        }

        $ok = $this->pos_servico_model->atualizarPosServico($os_id, $data);

        // Registra também nas anotações da OS se solicitado
        if ($this->input->post('registrar_anotacao_os') === '1' && ($comentario !== '' || $anotacoes !== '')) {
            $resumoNota = $notaVal ? " ({$notaVal}★)" : '';
            $textoAnotacao = '[Pós-Serviço' . $resumoNota . '] ' . ($comentario ?: $anotacoes);
            $this->os_model->add('anotacoes_os', [
                'anotacao' => mb_substr($textoAnotacao, 0, 250),
                'data_hora' => date('Y-m-d H:i:s'),
                'os_id' => $os_id,
            ]);
        }

        $agendaEventoId = 0;
        if ($this->input->post('lancar_na_agenda') === '1' && ! empty($retornoData)) {
            $agRes = $this->sincronizarRetornoNaAgenda($os_id, (string) $retornoData, (string) ($retornoMotivo ?? ''));
            if (! empty($agRes['evento_id'])) {
                $agendaEventoId = (int) $agRes['evento_id'];
            }
        }

        log_info("Registrou feedback/avaliação de Pós-Serviço na OS #{$os_id}");

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => (bool) $ok,
            'agenda_evento_id' => $agendaEventoId,
            'stats' => $this->pos_servico_model->getEstatisticas(),
        ]));
    }

    /**
     * Cria ou atualiza evento de retorno preventivo na Agenda & Fluxos (1 clique)
     */
    public function agendar_retorno_agenda()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->output->set_content_type('application/json')->set_status_header(405)
                ->set_output(json_encode(['result' => false, 'message' => 'Método não permitido.']));
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPosServico')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $os_id = (int) $this->input->post('os_id');
        $item = $this->pos_servico_model->getByOsId($os_id);
        if (! $item) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Ordem de Serviço não encontrada.']));
        }

        $dataSql = trim((string) $this->input->post('data')) ?: trim((string) ($item->retorno_agendado_data ?? ''));
        $motivo = trim((string) $this->input->post('motivo')) ?: trim((string) ($item->retorno_agendado_motivo ?? ''));
        if ($dataSql === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataSql)) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'message' => 'Informe uma data válida para o retorno.']));
        }

        $this->pos_servico_model->atualizarPosServico($os_id, [
            'retorno_agendado_data' => $dataSql,
            'retorno_agendado_motivo' => $motivo !== '' ? $motivo : null,
        ]);

        $resAgenda = $this->sincronizarRetornoNaAgenda($os_id, $dataSql, $motivo);
        if (empty($resAgenda['ok'])) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'message' => $resAgenda['message'] ?? 'Não foi possível lançar na Agenda.']));
        }

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => true,
            'os_id' => $os_id,
            'evento_id' => (int) $resAgenda['evento_id'],
            'atualizado' => ! empty($resAgenda['atualizado']),
            'data_fmt' => date('d/m/Y', strtotime($dataSql)),
            'url_agenda' => site_url('agenda'),
            'stats' => $this->pos_servico_model->getEstatisticas(),
            'message' => ! empty($resAgenda['atualizado'])
                ? 'Retorno atualizado na Agenda & Fluxos!'
                : 'Retorno lançado na Agenda & Fluxos!',
        ]));
    }

    /**
     * Valida código de cupom emitido no Pós-Serviço para resgate no Faturamento/PDV
     */
    public function validar_cupom()
    {
        $perm = $this->session->userdata('permissao');
        $permitido = $this->permission->checkPermission($perm, 'vOs')
            || $this->permission->checkPermission($perm, 'eOs')
            || $this->permission->checkPermission($perm, 'vVenda')
            || $this->permission->checkPermission($perm, 'aVenda')
            || $this->permission->checkPermission($perm, 'eVenda');

        if (! $permitido) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para validar cupons.']));
        }

        $codigo = strtoupper(trim((string) ($this->input->post('codigo') ?? $this->input->get('codigo'))));
        if ($codigo === '') {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'message' => 'Digite o código do cupom.']));
        }

        $cupom = $this->pos_servico_model->buscarCupomPorCodigo($codigo);
        if (! $cupom) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'message' => 'Cupom não encontrado.']));
        }
        if ((int) ($cupom->cupom_utilizado ?? 0) === 1) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'message' => 'Este cupom já foi utilizado.']));
        }
        if (! empty($cupom->cupom_validade) && $cupom->cupom_validade < date('Y-m-d')) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'message' => 'Cupom expirado em ' . date('d/m/Y', strtotime($cupom->cupom_validade)) . '.']));
        }

        $valor = (float) ($cupom->cupom_valor ?? 0);
        if ($valor <= 0) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'message' => 'Cupom sem valor de desconto válido.']));
        }

        $tipo = ($cupom->cupom_tipo ?? 'porcento') === 'real' ? 'real' : 'porcento';
        $descontoLabel = $tipo === 'real'
            ? 'R$ ' . number_format($valor, 2, ',', '.')
            : rtrim(rtrim(number_format($valor, 2, ',', '.'), '0'), ',') . '% OFF';

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => true,
            'cupom' => [
                'id' => (int) $cupom->id,
                'os_id' => (int) $cupom->os_id,
                'codigo' => (string) $cupom->cupom_codigo,
                'tipo' => $tipo,
                'valor' => $valor,
                'validade_fmt' => ! empty($cupom->cupom_validade) ? date('d/m/Y', strtotime($cupom->cupom_validade)) : 'Sem validade',
                'cliente_nome' => $cupom->nomeCliente ?? '',
                'desconto_label' => $descontoLabel,
            ],
        ]));
    }

    /**
     * Retorna JSON consolidado para o modal de Relatório de Satisfação e Pós-Venda
     */
    public function relatorio_dados()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPosServico')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $periodo = (int) $this->input->get('periodo');
        if (! in_array($periodo, [0, 30, 90, 180], true)) {
            $periodo = 30;
        }

        $dados = $this->pos_servico_model->getRelatorioSatisfacao($periodo);

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => true,
            'periodo' => $periodo,
            'dados' => $dados,
        ]));
    }

    /**
     * Exporta o relatório de Satisfação e Pós-Venda em Excel (.xlsx)
     */
    public function exportar_relatorio()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPosServico')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para exportar relatórios de Pós-Serviço.');
            redirect(site_url('pos_servico'));
        }

        $periodo = (int) $this->input->get('periodo');
        if (! in_array($periodo, [0, 30, 90, 180], true)) {
            $periodo = 30;
        }

        $dados = $this->pos_servico_model->getRelatorioSatisfacao($periodo);
        $resumo = $dados['resumo'];

        $writer = new XLSXWriter();
        $writer->writeSheetHeader('Resumo e Tecnicos', [
            'Indicador / Técnico' => 'string',
            'Valor / O.S.' => 'string',
            'Verificadas / Taxa' => 'string',
            'Avaliações' => 'string',
            'Média Nota' => 'string',
            'Cupons Gerados' => 'string',
            'Cupons Resgatados' => 'string',
        ]);

        $periodoLabel = $periodo > 0 ? "Últimos {$periodo} dias" : 'Todo o histórico';
        $linhasResumo = [
            ['Período Analisado', $periodoLabel, '', '', '', '', ''],
            ['Total de O.S. no Pós-Serviço', (string) $resumo['total_os'], $resumo['taxa_verificacao'] . '% verificadas', (string) $resumo['total_avaliacoes'], $resumo['media_geral'] > 0 ? number_format($resumo['media_geral'], 1, ',', '.') . ' ★' : '—', (string) $resumo['total_cupons'], (string) $resumo['cupons_resgatados']],
            ['Feedbacks Enviados / Retornos', (string) $resumo['feedbacks_enviados'] . ' feedbacks', (string) $resumo['retornos_agendados'] . ' retornos', 'Promotores: ' . $resumo['promotores'], 'Detratores: ' . $resumo['detratores'], 'Resgate: ' . $resumo['taxa_resgate'] . '%', ''],
            ['', '', '', '', '', '', ''],
            ['DESEMPENHO POR TÉCNICO', 'Total O.S.', 'Verificadas (%)', 'Avaliações', 'Média Nota', 'Cupons Gerados', 'Cupons Resgatados'],
        ];

        foreach ($linhasResumo as $lr) {
            $writer->writeSheetRow('Resumo e Tecnicos', $this->sanitizarLinhaXlsx($lr));
        }

        foreach ($dados['por_tecnico'] as $tec) {
            $writer->writeSheetRow('Resumo e Tecnicos', $this->sanitizarLinhaXlsx([
                $tec['tecnico_nome'],
                (string) $tec['total_os'],
                $tec['verificados'] . ' (' . $tec['taxa_verificacao'] . '%)',
                (string) $tec['total_avaliacoes'],
                $tec['media_nota'] > 0 ? number_format($tec['media_nota'], 1, ',', '.') : '—',
                (string) $tec['cupons_gerados'],
                (string) $tec['cupons_resgatados'],
            ]));
        }

        $writer->writeSheetHeader('Avaliacoes', [
            'OS' => 'string',
            'Data Conclusão' => 'string',
            'Cliente' => 'string',
            'Técnico' => 'string',
            'Nota' => 'string',
            'Comentário' => 'string',
            'Cupom' => 'string',
            'Resgatado' => 'string',
        ]);

        foreach ($dados['avaliacoes_recentes'] as $av) {
            $writer->writeSheetRow('Avaliacoes', $this->sanitizarLinhaXlsx([
                '#' . $av['os_id'],
                $av['data_conclusao'],
                $av['cliente'],
                $av['tecnico'],
                $av['nota'] . ' ★',
                $av['comentario'],
                $av['cupom_codigo'] ?: '—',
                $av['cupom_codigo'] ? ($av['cupom_utilizado'] ? 'Sim' : 'Não') : '—',
            ]));
        }

        $arquivo = $writer->writeToString();
        $this->load->helper('download');
        force_download('relatorio_pos_servico_' . date('Ymd_Hi') . '.xlsx', $arquivo);
    }

    /**
     * Sincroniza (cria/atualiza) o retorno preventivo da OS na Agenda & Fluxos de forma idempotente
     */
    private function sincronizarRetornoNaAgenda(int $osId, string $dataSql, string $motivo = '', string $horaInicio = '09:00', string $horaFim = '10:00'): array
    {
        if (! $this->db->table_exists('agenda_eventos')) {
            return ['ok' => false, 'message' => 'Módulo de Agenda ainda não inicializado.'];
        }

        $item = $this->pos_servico_model->getByOsId($osId);
        if (! $item) {
            return ['ok' => false, 'message' => 'OS não encontrada.'];
        }

        $this->load->model('agenda_model');
        $fluxo = $this->agenda_model->getFluxoSistemaOs();
        if (! $fluxo) {
            return ['ok' => false, 'message' => 'Fluxo principal da Agenda não encontrado.'];
        }

        $uidExterno = 'pos_retorno_os_' . $osId;
        $existente = $this->db->select('id')
            ->from('agenda_eventos')
            ->where('uid_externo', $uidExterno)
            ->where('ativo', 1)
            ->limit(1)
            ->get()
            ->row();

        $nomeCliente = $this->pos_servico_model->limparTexto($item->nomeCliente ?? 'Cliente');
        $aparelho = ! empty($item->modelo_aparelho)
            ? $this->pos_servico_model->limparTexto($item->modelo_aparelho)
            : (! empty($item->checklist_modelo)
                ? $this->pos_servico_model->limparTexto($item->checklist_modelo)
                : $this->pos_servico_model->limparTexto($item->descricaoProduto ?? ''));
        $telefone = trim((string) ($item->celular_cliente ?: ($item->telefone_cliente ?: '')));

        $descPartes = [];
        if ($motivo !== '') {
            $descPartes[] = 'Motivo: ' . $motivo;
        }
        if ($aparelho !== '') {
            $descPartes[] = 'Aparelho: ' . $aparelho;
        }
        if ($telefone !== '') {
            $descPartes[] = 'Contato: ' . $telefone;
        }

        $payload = [
            'fluxo_id' => (int) $fluxo->id,
            'os_id' => $osId,
            'titulo' => 'Retorno • ' . $nomeCliente . ' (OS #' . $osId . ')',
            'local_ou_veiculo' => $aparelho !== '' ? $aparelho : null,
            'descricao' => implode(' | ', $descPartes),
            'cor_custom' => '#8b5cf6',
            'data_inicio' => $dataSql,
            'hora_inicio' => $horaInicio,
            'data_fim' => $dataSql,
            'hora_fim' => $horaFim,
            'dia_inteiro' => 0,
            'recorrencia_tipo' => 'nenhuma',
            'uid_externo' => $uidExterno,
            'criado_por' => (int) $this->session->userdata('id_admin'),
        ];

        $existenteId = $existente ? (int) $existente->id : null;
        $salvo = $this->agenda_model->salvarEvento($payload, $existenteId);
        if (empty($salvo['success'])) {
            return ['ok' => false, 'message' => $salvo['message'] ?? 'Erro ao salvar evento na Agenda.'];
        }

        log_info(($existenteId ? 'Atualizou' : 'Lançou') . " retorno da OS #{$osId} na Agenda (#{$salvo['id']})");

        return [
            'ok' => true,
            'evento_id' => (int) $salvo['id'],
            'atualizado' => (bool) $existenteId,
        ];
    }

    /**
     * Neutraliza prefixos de fórmula em planilhas Excel contra CSV/Formula Injection
     */
    private function sanitizarLinhaXlsx(array $linha): array
    {
        foreach ($linha as $k => $v) {
            if (is_string($v) && $v !== '') {
                $primeiro = substr($v, 0, 1);
                if (in_array($primeiro, ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($v)) {
                    $linha[$k] = "'" . $v;
                }
            }
        }

        return $linha;
    }

    /**
     * Gera ou atualiza um Cupom de Desconto / Fidelidade para o cliente da OS
     */
    public function gerar_cupom()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPosServico')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $os_id = (int) $this->input->post('os_id');
        $item = $this->pos_servico_model->getByOsId($os_id);
        if (! $item) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => false, 'message' => 'OS não encontrada.']));
        }

        $codigo = strtoupper(trim((string) $this->input->post('cupom_codigo')));
        if ($codigo === '') {
            $codigo = $this->pos_servico_model->gerarCodigoCupom($os_id, $item->nomeCliente);
        }

        $tipo = $this->input->post('cupom_tipo') === 'real' ? 'real' : 'porcento';
        $valRaw = str_replace(['R$', ' '], '', trim((string) $this->input->post('cupom_valor')));
        if (strpos($valRaw, ',') !== false && strpos($valRaw, '.') !== false) {
            if (strrpos($valRaw, ',') > strrpos($valRaw, '.')) {
                $valRaw = str_replace(['.', ','], ['', '.'], $valRaw);
            } else {
                $valRaw = str_replace(',', '', $valRaw);
            }
        } elseif (strpos($valRaw, ',') !== false) {
            $valRaw = str_replace(',', '.', $valRaw);
        }
        $valor = (float) $valRaw;
        if ($valor <= 0) {
            $valor = 10;
        }
        $validade = $this->input->post('cupom_validade');
        if (empty($validade)) {
            $validade = date('Y-m-d', strtotime('+30 days'));
        }
        $utilizado = $this->input->post('cupom_utilizado') == '1' ? 1 : 0;

        $data = [
            'cupom_codigo' => $codigo,
            'cupom_tipo' => $tipo,
            'cupom_valor' => $valor,
            'cupom_validade' => $validade,
            'cupom_utilizado' => $utilizado,
            'cupom_utilizado_em' => $utilizado ? date('Y-m-d H:i:s') : null,
        ];

        $this->pos_servico_model->atualizarPosServico($os_id, $data);

        $itemAtualizado = $this->pos_servico_model->getByOsId($os_id);
        $configs = $this->pos_servico_model->getConfigs();
        $emitente = $this->mapos_model->getEmitente();
        $nomeEmitente = $emitente && ! empty($emitente->nome) ? $emitente->nome : ($this->data['configuration']['app_name'] ?? 'Map-OS');

        $msgCupom = $this->montarMensagem($configs['pos_msg_cupom'], $itemAtualizado, $configs, $nomeEmitente);

        log_info("Gerou/atualizou cupom {$codigo} de Pós-Serviço para OS #{$os_id}");

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => true,
            'cupom_codigo' => $codigo,
            'cupom_tipo' => $tipo,
            'cupom_valor' => $valor,
            'cupom_validade' => date('d/m/Y', strtotime($validade)),
            'cupom_utilizado' => $utilizado,
            'msg_cupom' => $msgCupom,
            'stats' => $this->pos_servico_model->getEstatisticas(),
        ]));
    }

    /**
     * Alterna status de resgate do cupom (Utilizado / Disponível)
     */
    public function alternar_uso_cupom()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPosServico')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false]));
        }

        $os_id = (int) $this->input->post('os_id');
        $utilizado = $this->input->post('utilizado') == '1' ? 1 : 0;

        $this->pos_servico_model->atualizarPosServico($os_id, [
            'cupom_utilizado' => $utilizado,
            'cupom_utilizado_em' => $utilizado ? date('Y-m-d H:i:s') : null,
        ]);

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => true,
            'cupom_utilizado' => $utilizado,
            'stats' => $this->pos_servico_model->getEstatisticas(),
        ]));
    }

    /**
     * Registra envio de mensagem (WhatsApp Feedback / Google Maps / Instagram / Cupom) e opcionalmente marca como verificado
     */
    public function registrar_envio()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPosServico')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false]));
        }

        $os_id = (int) $this->input->post('os_id');
        $tipo = $this->input->post('tipo'); // feedback | google | insta | cupom
        $marcarVerificado = $this->input->post('marcar_verificado') === '1';

        $agora = date('Y-m-d H:i:s');
        $data = [];
        if ($tipo === 'feedback') {
            $data['enviado_feedback_em'] = $agora;
        } elseif ($tipo === 'google') {
            $data['enviado_google_em'] = $agora;
            $data['enviado_insta_em'] = $agora;
        } elseif ($tipo === 'insta') {
            $data['enviado_insta_em'] = $agora;
        } elseif ($tipo === 'cupom') {
            $data['enviado_cupom_em'] = $agora;
        }

        if ($marcarVerificado) {
            $data['status'] = 'verificado';
            $data['verificado_em'] = $agora;
            $data['verificado_por'] = (int) $this->session->userdata('id_admin');
        }

        if (! empty($data)) {
            $this->pos_servico_model->atualizarPosServico($os_id, $data);
        }

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => true,
            'tipo' => $tipo,
            'status' => $marcarVerificado ? 'verificado' : null,
            'horario' => date('d/m/Y H:i', strtotime($agora)),
            'stats' => $this->pos_servico_model->getEstatisticas(),
        ]));
    }

    /**
     * Salva as configurações de Pós-Serviço (Links do Google Maps, Instagram, Prazo de dias, Templates de mensagem)
     */
    public function salvar_configuracoes()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPosServico')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $dias = max(1, min(365, (int) $this->input->post('pos_dias_apos')));
        $diasMaximo = max($dias, min(365, (int) ($this->input->post('pos_dias_maximo') ?: 30)));
        $popupAtivo = $this->input->post('pos_popup_ativo') == '0' ? '0' : '1';
        $googleUrl = trim((string) $this->input->post('pos_google_maps_url'));
        $instaUrl = trim((string) $this->input->post('pos_instagram_url'));
        $cupomTipo = $this->input->post('pos_cupom_padrao_tipo') === 'real' ? 'real' : 'porcento';
        $cupomValRaw = str_replace(['R$', ' '], '', trim((string) $this->input->post('pos_cupom_padrao_valor')));
        if (strpos($cupomValRaw, ',') !== false && strpos($cupomValRaw, '.') !== false) {
            if (strrpos($cupomValRaw, ',') > strrpos($cupomValRaw, '.')) {
                $cupomValRaw = str_replace(['.', ','], ['', '.'], $cupomValRaw);
            } else {
                $cupomValRaw = str_replace(',', '', $cupomValRaw);
            }
        } elseif (strpos($cupomValRaw, ',') !== false) {
            $cupomValRaw = str_replace(',', '.', $cupomValRaw);
        }
        $cupomValorNum = (float) $cupomValRaw;
        $cupomValor = $cupomValorNum > 0
            ? ($cupomTipo === 'real' ? number_format($cupomValorNum, 2, '.', '') : rtrim(rtrim(number_format($cupomValorNum, 2, '.', ''), '0'), '.'))
            : '10';
        $cupomDias = max(1, (int) ($this->input->post('pos_cupom_padrao_dias') ?: 30));
        $msgFeedback = trim((string) $this->input->post('pos_msg_feedback'));
        $msgGoogle = trim((string) $this->input->post('pos_msg_google'));
        $msgCupom = trim((string) $this->input->post('pos_msg_cupom'));

        $this->pos_servico_model->saveConfigs([
            'pos_dias_apos' => (string) $dias,
            'pos_dias_maximo' => (string) $diasMaximo,
            'pos_popup_ativo' => $popupAtivo,
            'pos_google_maps_url' => $googleUrl,
            'pos_instagram_url' => $instaUrl,
            'pos_cupom_padrao_tipo' => $cupomTipo,
            'pos_cupom_padrao_valor' => $cupomValor,
            'pos_cupom_padrao_dias' => (string) $cupomDias,
            'pos_msg_feedback' => $msgFeedback,
            'pos_msg_google' => $msgGoogle,
            'pos_msg_cupom' => $msgCupom,
        ]);

        log_info('Atualizou configurações do Pós-Serviço');

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'result' => true,
            'message' => 'Configurações de Pós-Serviço salvas com sucesso!',
        ]));
    }

    /**
     * Normaliza telefone brasileiro/internacional para salvamento e link wa.me/api.whatsapp.com
     */
    private function normalizarTelefone(string $bruto): array
    {
        $digits = preg_replace('/\D/', '', $bruto);
        $len = strlen($digits);

        if ($len < 10 || $len > 15) {
            return [
                'valido' => false,
                'formatado' => '',
                'whatsapp' => '',
            ];
        }

        if (($len === 12 || $len === 13) && strpos($digits, '55') === 0) {
            $local = substr($digits, 2);
            $whatsapp = $digits;
        } elseif ($len === 10 || $len === 11) {
            $local = $digits;
            $whatsapp = '55' . $digits;
        } else {
            $local = $digits;
            $whatsapp = $digits;
        }

        $localLen = strlen($local);
        if ($localLen === 11) {
            $formatado = sprintf('(%s) %s-%s', substr($local, 0, 2), substr($local, 2, 5), substr($local, 7, 4));
        } elseif ($localLen === 10) {
            $formatado = sprintf('(%s) %s-%s', substr($local, 0, 2), substr($local, 2, 4), substr($local, 6, 4));
        } else {
            $formatado = mb_substr('+' . $local, 0, 20);
        }

        return [
            'valido' => true,
            'formatado' => $formatado,
            'whatsapp' => $whatsapp,
        ];
    }

    /**
     * Extrai WhatsApp válido (>= 10 dígitos) priorizando celular e usando telefone fixo como fallback
     */
    private function extrairWhatsapp(string $celular, string $telefone = ''): string
    {
        $normCel = $this->normalizarTelefone($celular);
        if ($normCel['valido']) {
            return $normCel['whatsapp'];
        }

        $normTel = $this->normalizarTelefone($telefone);
        if ($normTel['valido']) {
            return $normTel['whatsapp'];
        }

        return '';
    }

    /**
     * Monta o texto da mensagem substituindo as variáveis dinâmicas da OS e do Cliente
     */
    private function montarMensagem($template, $item, $configs, $nomeEmitente)
    {
        $nomeCliente = $this->pos_servico_model->limparTexto($item->nomeCliente ?? '');
        $aparelho = ! empty($item->modelo_aparelho)
            ? $this->pos_servico_model->limparTexto($item->modelo_aparelho)
            : (! empty($item->checklist_modelo)
                ? $this->pos_servico_model->limparTexto($item->checklist_modelo)
                : $this->pos_servico_model->limparTexto($item->descricaoProduto));
        if ($aparelho === '') {
            $aparelho = 'seu equipamento';
        }

        $servicos = ! empty($item->lista_servicos)
            ? $this->pos_servico_model->limparTexto($item->lista_servicos)
            : (! empty($item->lista_produtos) ? $this->pos_servico_model->limparTexto($item->lista_produtos) : 'manutenção técnica');

        $valorFinal = $item->valor_desconto > 0 ? $item->valor_desconto : ($item->totalProdutos + $item->totalServicos);
        $valorFormatado = 'R$ ' . number_format((float) $valorFinal, 2, ',', '.');

        $cupomCodigo = ! empty($item->cupom_codigo)
            ? $item->cupom_codigo
            : $this->pos_servico_model->gerarCodigoCupom($item->idOs, $nomeCliente);

        $cupomTipo = ! empty($item->cupom_tipo) ? $item->cupom_tipo : ($configs['pos_cupom_padrao_tipo'] ?? 'porcento');
        $cupomVal = ! empty($item->cupom_valor) && $item->cupom_valor > 0 ? $item->cupom_valor : ($configs['pos_cupom_padrao_valor'] ?? 10);
        $cupomDescontoStr = $cupomTipo === 'real'
            ? 'R$ ' . number_format((float) $cupomVal, 2, ',', '.')
            : rtrim(rtrim(number_format((float) $cupomVal, 2, ',', '.'), '0'), ',') . '% OFF';

        $cupomValidadeStr = ! empty($item->cupom_validade)
            ? date('d/m/Y', strtotime($item->cupom_validade))
            : date('d/m/Y', strtotime('+' . ($configs['pos_cupom_padrao_dias'] ?? 30) . ' days'));

        $linkGoogle = ! empty($configs['pos_google_maps_url']) ? $configs['pos_google_maps_url'] : '[Configure o link do Google Maps]';
        $linkInsta = ! empty($configs['pos_instagram_url']) ? $configs['pos_instagram_url'] : '@' . preg_replace('/\s+/', '', strtolower($nomeEmitente));

        $map = [
            '{CLIENTE_NOME}' => $nomeCliente,
            '{NUMERO_OS}' => $item->idOs,
            '{DIAS_CONCLUIDO}' => max(1, (int) $item->dias_faturado),
            '{APARELHO}' => $aparelho,
            '{SERVICOS}' => $servicos,
            '{VALOR_OS}' => $valorFormatado,
            '{EMITENTE}' => $this->pos_servico_model->limparTexto($nomeEmitente),
            '{LINK_GOOGLE}' => $linkGoogle,
            '{LINK_INSTAGRAM}' => $linkInsta,
            '{CUPOM_CODIGO}' => $cupomCodigo,
            '{CUPOM_DESCONTO}' => $cupomDescontoStr,
            '{CUPOM_VALIDADE}' => $cupomValidadeStr,
        ];

        $texto = str_replace(array_keys($map), array_values($map), (string) $template);
        $texto = preg_replace('/\?{3,}\x{FE0F}?\s*/u', '', $texto);

        return trim((string) $texto);
    }
}
