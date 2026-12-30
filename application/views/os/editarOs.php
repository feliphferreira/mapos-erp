<link rel="stylesheet" href="<?php echo base_url(); ?>assets/js/jquery-ui/css/smoothness/jquery-ui-1.9.2.custom.css" />
<script type="text/javascript" src="<?php echo base_url() ?>assets/js/jquery-ui/js/jquery-ui-1.9.2.custom.js"></script>
<script type="text/javascript" src="<?php echo base_url() ?>assets/js/jquery.validate.js"></script>
<script src="<?php echo base_url() ?>assets/js/sweetalert2.all.min.js"></script>
<link rel="stylesheet" href="<?php echo base_url() ?>assets/trumbowyg/ui/trumbowyg.css">
<script type="text/javascript" src="<?php echo base_url() ?>assets/trumbowyg/trumbowyg.js"></script>
<script type="text/javascript" src="<?php echo base_url() ?>assets/trumbowyg/langs/pt_br.js"></script>

<link rel="stylesheet" href="<?php echo base_url(); ?>assets/css/custom.css?v=2" />
<style>
    /* Garantir que o calendário (Datepicker) e Autocomplete do jQuery UI fiquem acima do Trumbowyg */
    .ui-datepicker,
    #ui-datepicker-div,
    .ui-autocomplete,
    .ui-front {
        z-index: 99999 !important;
    }

    #tabAgendamentoNav > a {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .os-tab-ag-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #0ea5e9;
        box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
        display: inline-block;
        flex-shrink: 0;
    }

    .os-form-detalhes,
    .os-form-detalhes *,
    .os-form-detalhes *::before,
    .os-form-detalhes *::after {
        box-sizing: border-box;
    }

    .os-form-detalhes {
        padding: 16px 18px 18px;
        width: 100%;
    }

    .os-form-detalhes .os-edit-heading {
        margin: 0 0 12px 0;
        font-size: 16px;
        font-weight: 700;
    }

    .os-form-detalhes .os-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 12px;
        align-items: start;
    }

    .os-form-detalhes .os-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 12px;
        align-items: start;
    }

    .os-form-detalhes .os-editors-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin-top: 6px;
        margin-bottom: 16px;
    }

    .os-form-detalhes .os-field,
    .os-form-detalhes .os-editor-card {
        min-width: 0;
        width: 100%;
    }

    .os-form-detalhes .os-field {
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
    }

    .os-form-detalhes .os-field label {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        margin-bottom: 5px;
    }

    .os-form-detalhes .os-field input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]),
    .os-form-detalhes .os-field select {
        width: 100% !important;
        max-width: 100%;
        min-width: 0;
        height: 36px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
    }

    .os-form-detalhes .os-editor-card h4 {
        font-size: 13.5px;
        font-weight: 700;
        margin: 0 0 6px 0;
    }

    .os-form-detalhes .os-form-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 10px;
        padding-top: 12px;
        border-top: 1px solid rgba(148, 163, 184, 0.25);
    }

    .os-form-detalhes .os-form-actions .button.btn {
        margin: 0 !important;
    }

    @media (max-width: 860px) {
        .os-form-detalhes {
            padding: 12px;
        }
        .os-form-detalhes .os-grid-2,
        .os-form-detalhes .os-grid-3,
        .os-form-detalhes .os-editors-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 10px;
        }
    }

    /* Telas estreitas (desktop estreito e mobile): transformar botões superiores em ícones */
    @media (max-width: 768px) {
        .widget-title .buttons {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 6px !important;
            float: left !important;
            margin: 4px 8px 8px 8px !important;
        }
        .widget-title .buttons > .btn,
        .widget-title .buttons .button-container > .btn {
            width: 34px !important;
            min-width: 34px !important;
            max-width: 34px !important;
            height: 32px !important;
            padding: 0 !important;
            margin: 0 !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            position: relative !important;
            left: 0 !important;
        }
        .widget-title .buttons > .btn .button__text,
        .widget-title .buttons > .btn .button__text2,
        .widget-title .buttons .button-container > .btn .button__text,
        .widget-title .buttons .button-container > .btn .button__text2 {
            display: none !important;
        }
        .widget-title .buttons > .btn .button__icon,
        .widget-title .buttons .button-container > .btn .button__icon {
            width: 100% !important;
            justify-content: center !important;
            padding: 0 !important;
            background: transparent !important;
        }
    }

    #divProdutosServicos .trumbowyg-box,
    #divProdutosServicos .trumbowyg-editor,
    #divProdutosServicos,
    .widget-box {
        max-width: 100%;
        min-width: 0;
        box-sizing: border-box;
    }

    .os-item-add-box,
    .os-item-add-box *,
    .os-item-add-box *::before,
    .os-item-add-box *::after {
        box-sizing: border-box;
    }

    .os-item-form-grid {
        display: grid;
        grid-template-columns: minmax(0, 2.3fr) minmax(105px, 0.9fr) minmax(78px, 0.65fr) minmax(165px, 1.25fr) auto;
        gap: 10px;
        align-items: end;
        margin: 0;
    }

    .os-item-field {
        min-width: 0;
        width: 100%;
    }

    .os-item-field label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 4px;
    }

    .os-item-field input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]),
    .os-item-field select {
        display: block !important;
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        height: 36px !important;
        line-height: 22px !important;
        padding: 6px 10px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
        border-radius: 5px !important;
    }

    .item-desconto-group {
        display: flex;
        align-items: stretch;
        gap: 6px;
        width: 100%;
        min-width: 0;
    }

    .item-desconto-group input {
        flex: 1 1 0% !important;
        width: auto !important;
        min-width: 0 !important;
    }

    .item-desconto-group select {
        flex: 0 0 68px !important;
        width: 68px !important;
        min-width: 68px !important;
        padding: 6px !important;
    }

    .os-item-submit .button.btn {
        height: 36px !important;
        min-height: 36px !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        margin: 0 !important;
        white-space: nowrap;
        box-sizing: border-box;
    }

    .os-item-submit .button.btn .button__icon {
        flex: 0 0 auto;
        height: 100%;
        padding: 0 10px;
    }

    .os-item-submit .button.btn .button__text2 {
        flex: 1 1 auto;
        height: 100%;
        justify-content: center;
        padding: 0 12px;
    }

    .item-desconto-badge {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
        background: #fef3c7;
        color: #92400e;
        white-space: nowrap;
    }

    .item-acoes-inline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
    }

    .btn-nwe3.editar-desconto-item,
    .btn-nwe2.editar-custo-item {
        border: none;
        cursor: pointer;
    }

    @media (max-width: 980px) {
        .os-item-form-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        .os-item-form-grid .os-item-field-main {
            grid-column: 1 / -1;
        }
        .os-item-form-grid .os-item-submit {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
        }
    }

    @media (max-width: 560px) {
        .os-item-form-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .os-item-form-grid .os-item-submit {
            justify-content: stretch;
        }
        .os-item-form-grid .os-item-submit .button.btn {
            width: 100%;
            justify-content: flex-start !important;
        }
    }

    html.os-desc-modal-lock,
    body.os-desc-modal-lock {
        overflow: hidden !important;
        overscroll-behavior: none;
    }

    html.os-desc-modal-lock .modal-backdrop,
    body.os-desc-modal-lock .modal-backdrop {
        z-index: 100010 !important;
    }

    #modal-desconto-item.modal,
    #modal-custo-item.modal {
        position: fixed !important;
        top: 50% !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        width: min(440px, calc(100vw - 24px)) !important;
        max-width: calc(100vw - 24px) !important;
        max-height: calc(100vh - 24px) !important;
        margin: 0 !important;
        transform: translate(-50%, -50%) !important;
        transition: opacity 0.2s ease !important;
        z-index: 100020 !important;
        box-sizing: border-box;
        overscroll-behavior: contain;
        overflow: hidden;
    }
    #modal-desconto-item.modal.hide:not(.in),
    #modal-custo-item.modal.hide:not(.in) {
        display: none !important;
    }
    #modal-desconto-item .modal-body,
    #modal-custo-item .modal-body {
        max-height: calc(100vh - 165px) !important;
        overflow-y: auto;
        overscroll-behavior: contain;
    }
    #modal-desconto-item input,
    #modal-desconto-item select,
    #modal-custo-item input {
        height: 36px !important;
        box-sizing: border-box !important;
    }
    #modal-desconto-item .modal-footer::before,
    #modal-desconto-item .modal-footer::after,
    #modal-custo-item .modal-footer::before,
    #modal-custo-item .modal-footer::after {
        display: none !important;
    }
    #modal-desconto-item .desc-item-preview-box,
    #modal-custo-item .desc-item-preview-box {
        margin: 0;
        padding: 9px 12px;
        border-radius: 6px;
        background: #e0f2fe;
        border: 1px solid #bae6fd;
        color: #0369a1;
        font-size: 13px;
    }
</style>

<div class="row-fluid" style="margin-top:0">
    <div class="span12">
        <div class="widget-box">
            <div class="widget-title" style="margin: -20px 0 0">
                <span class="icon"><i class="fas fa-diagnoses"></i></span>
                <h5>Editar Ordem de Serviço</h5>
                <div class="buttons">
                    <?php if ($result->faturado == 0) { ?>
                        <a href="#modal-faturar" id="btn-faturar" role="button" data-toggle="modal" class="button btn btn-mini btn-danger">
                            <span class="button__icon"><i class='bx bx-dollar'></i></span> <span class="button__text">Faturar</span>
                        </a>
                    <?php } ?>
                    <a title="Visualizar OS" class="button btn btn-primary" href="<?php echo site_url() ?>/os/visualizar/<?php echo $result->idOs; ?>">
                        <span class="button__icon"><i class="bx bx-show"></i></span><span class="button__text">Visualizar OS</span>
                    </a>
                    <div class="button-container">
                        <a target="_blank" title="Imprimir Ordem de Serviço" class="button btn btn-mini btn-inverse">
                            <span class="button__icon"><i class="bx bx-printer"></i></span><span class="button__text">Imprimir</span>
                        </a>
                        <div class="cascading-buttons">
                            <a target="_blank" title="Impressão em Papel A4" class="button btn btn-mini btn-inverse" href="<?php echo site_url() ?>/os/imprimir/<?php echo $result->idOs; ?>">
                                <span class="button__icon"><i class='bx bx-file'></i></span> <span class="button__text">Papel A4</span>
                            </a>
                            <a target="_blank" title="Impressão Cupom Não Fical" class="button btn btn-mini btn-inverse" href="<?php echo site_url() ?>/os/imprimirTermica/<?php echo $result->idOs; ?>">
                                <span class="button__icon"><i class='bx bx-receipt'></i></span> <span class="button__text">Cupom 80mm</span>
                            </a>
                            <?php if ($result->garantias_id) { ?>
                                <a target="_blank" title="Imprimir Termo de Garantia" class="button btn btn-mini btn-inverse" href="<?php echo site_url() ?>/garantias/imprimirGarantiaOs/<?php echo $result->idOs; ?>">
                                    <span class="button__icon"><i class="bx bx-paperclip"></i></span> <span class="button__text">Termo Garantia</span>
                                </a>
                            <?php } ?>
                            <?php if (! empty($checklists_os)) { ?>
                                <a target="_blank" title="Imprimir Checklist PDF" class="button btn btn-mini btn-inverse" href="<?php echo site_url('checklists/pdf?os_id=' . $result->idOs); ?>">
                                    <span class="button__icon"><i class="bx bx-check-shield"></i></span> <span class="button__text">Checklist PDF</span>
                                </a>
                            <?php } ?>
                        </div>
                    </div>
                    <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
                        $this->load->model('os_model');
                        $zapnumber = preg_replace("/[^0-9]/", "", $result->celular_cliente);
                        $troca = [$result->nomeCliente, $result->idOs, $result->status, 'R$ ' . ($result->desconto != 0 && $result->valor_desconto != 0 ? number_format($result->valor_desconto, 2, ',', '.') : number_format($totalProdutos + $totalServico, 2, ',', '.')), strip_tags($result->descricaoProduto), ($emitente ? $emitente->nome : ''), ($emitente ? $emitente->telefone : ''), strip_tags($result->observacoes), strip_tags($result->defeito), strip_tags($result->laudoTecnico), date('d/m/Y', strtotime($result->dataFinal)), date('d/m/Y', strtotime($result->dataInicial)), $result->garantia . ' dias'];
                        $texto_de_notificacao = $this->os_model->criarTextoWhats($texto_de_notificacao, $troca);
                        if (!empty($zapnumber)) {
                            echo '<a title="Via WhatsApp" class="button btn btn-mini btn-success" id="enviarWhatsApp" target="_blank" href="https://wa.me/send?phone=55' . $zapnumber . '&text=' . $texto_de_notificacao . '" ' . ($zapnumber == '' ? 'disabled' : '') . '>
                                <span class="button__icon"><i class="bx bxl-whatsapp"></i></span> <span class="button__text">WhatsApp</span>
                            </a>';
                        }
                    } ?>
                    <a title="Enviar por E-mail" class="button btn btn-mini btn-warning" href="<?php echo site_url() ?>/os/enviar_email/<?php echo $result->idOs; ?>">
                        <span class="button__icon"><i class="bx bx-envelope"></i></span> <span class="button__text">Via E-mail</span>
                    </a>
                </div>
            </div>
            <div class="widget-content nopadding">
                <div class="span12" id="divProdutosServicos" style="margin-left: 0; float: none;">
                    <ul class="nav nav-tabs">
                        <li class="active" id="tabDetalhes"><a href="#tab1" data-toggle="tab">Detalhes da OS</a></li>
                        <li id="tabAgendamentoNav"><a href="#tabAgendamento" data-toggle="tab"><i class="bx bx-time-five"></i> Agendamento <span class="os-tab-ag-dot" id="osTabAgDot" title="Agendamento configurado" style="<?= (! empty($result->agendamento_inicio)) ? '' : 'display:none;'; ?>"></span></a></li>
                        <li id="tabProdutos"><a href="#tab3" data-toggle="tab">Produtos</a></li>
                        <li id="tabServicos"><a href="#tab4" data-toggle="tab">Serviços</a></li>
                        <li id="tabAnexos"><a href="#tab5" data-toggle="tab">Anexos</a></li>
                        <li id="tabAnotacoes"><a href="#tab6" data-toggle="tab">Anotações</a></li>
                        <li id="tabChecklistNav"><a href="#tabChecklist" data-toggle="tab"><i class="bx bx-check-shield"></i> Checklist</a></li>
                        <li id="tabHistoricoNav"><a href="#tabHistorico" data-toggle="tab"><i class="bx bx-history"></i> Histórico</a></li>
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane active" id="tab1">
                            <div id="divCadastrarOs" class="os-form-detalhes">
                                <form action="<?php echo current_url(); ?>" method="post" id="formOs" style="margin: 0;">
                                    <?php echo form_hidden('idOs', $result->idOs) ?>
                                    <input type="hidden" name="cancelamento_destino" id="cancelamentoDestinoOs" value="" />
                                    <input type="hidden" name="cancelamento_abater_debitos" id="cancelamentoAbaterOs" value="0" />
                                    <input type="hidden" name="agendamento_ativo" id="osHidAgendamentoAtivo" value="<?= ! empty($result->agendamento_inicio) ? '1' : '0'; ?>" />
                                    <input type="hidden" name="agendamento_data_inicio" id="osHidAgendamentoDataIni" value="<?= ! empty($result->agendamento_inicio) ? date('Y-m-d', strtotime($result->agendamento_inicio)) : date('Y-m-d'); ?>" />
                                    <input type="hidden" name="agendamento_hora_inicio" id="osHidAgendamentoHoraIni" value="<?= ! empty($result->agendamento_inicio) ? date('H:i', strtotime($result->agendamento_inicio)) : '09:00'; ?>" />
                                    <input type="hidden" name="agendamento_data_fim" id="osHidAgendamentoDataFim" value="<?= ! empty($result->agendamento_fim) ? date('Y-m-d', strtotime($result->agendamento_fim)) : date('Y-m-d'); ?>" />
                                    <input type="hidden" name="agendamento_hora_fim" id="osHidAgendamentoHoraFim" value="<?= ! empty($result->agendamento_fim) ? date('H:i', strtotime($result->agendamento_fim)) : '10:00'; ?>" />
                                    <input type="hidden" name="agendamento_obs" id="osHidAgendamentoObs" value="<?= htmlspecialchars((string) ($result->agendamento_obs ?? ''), ENT_QUOTES, 'UTF-8'); ?>" />

                                    <h3 class="os-edit-heading">N° OS: <?php echo $result->idOs; ?></h3>

                                    <div class="os-grid-2">
                                        <div class="os-field">
                                            <div class="os-label-row">
                                                <label for="cliente">Cliente</label>
                                                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'aCliente')) : ?>
                                                    <button type="button" class="btn-novo-cliente-inline js-open-cadastro-rapido-cliente"><i class="bx bx-user-plus"></i> Novo cliente</button>
                                                <?php endif; ?>
                                            </div>
                                            <input id="cliente" type="text" name="cliente" value="<?php echo htmlspecialchars(html_entity_decode((string) ($result->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Consumidor Final" onfocus="this.placeholder=''" onblur="this.placeholder='Consumidor Final'" />
                                            <input id="clientes_id" type="hidden" name="clientes_id" value="<?php echo $result->clientes_id ?>" />
                                            <input id="valor" type="hidden" name="valor" value="" />
                                        </div>
                                        <div class="os-field">
                                            <label for="tecnico">Técnico / Responsável<span class="required">*</span></label>
                                            <input id="tecnico" type="text" name="tecnico" value="<?php echo $result->nome ?>" />
                                            <input id="usuarios_id" type="hidden" name="usuarios_id" value="<?php echo $result->usuarios_id ?>" />
                                        </div>
                                    </div>

                                    <div class="os-grid-3">
                                        <div class="os-field">
                                            <label for="status">Status<span class="required">*</span></label>
                                            <?php
                                            $statusAtivosEditOs = $configuration['os_status_list_array'] ?? MY_Controller::getTodosStatusSistema();
                                            $statusAtualEditOs = (string) ($result->status ?? '');
                                            if ($statusAtualEditOs !== '' && ! in_array($statusAtualEditOs, $statusAtivosEditOs, true)) {
                                                $statusAtivosEditOs[] = $statusAtualEditOs;
                                            }
                                            ?>
                                            <select name="status" id="status">
                                                <?php foreach ($statusAtivosEditOs as $stOpt) : ?>
                                                    <option <?= $statusAtualEditOs === $stOpt ? 'selected' : ''; ?> value="<?= htmlspecialchars($stOpt, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($stOpt, ENT_QUOTES, 'UTF-8'); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="os-field">
                                            <label for="dataInicial">Data Inicial<span class="required">*</span></label>
                                            <input id="dataInicial" autocomplete="off" class="datepicker" type="text" name="dataInicial" value="<?php echo date('d/m/Y', strtotime($result->dataInicial)); ?>" />
                                        </div>
                                        <div class="os-field">
                                            <label for="dataFinal">Data Final<span class="required">*</span></label>
                                            <input id="dataFinal" autocomplete="off" class="datepicker" type="text" name="dataFinal" value="<?php echo date('d/m/Y', strtotime($result->dataFinal)); ?>" />
                                        </div>
                                    </div>

                                    <div class="os-grid-3">
                                        <div class="os-field">
                                            <label for="modelo_aparelho">Modelo do Aparelho</label>
                                            <input id="modelo_aparelho" type="text" name="modelo_aparelho" maxlength="255" placeholder="Ex: iPhone 13, Galaxy A54..." value="<?php echo htmlspecialchars(html_entity_decode((string) ($result->modelo_aparelho ?? ''), ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8'); ?>" />
                                        </div>
                                        <div class="os-field">
                                            <label for="garantia">Garantia (dias)</label>
                                            <input id="garantia" type="number" placeholder="Status s/g inserir nº/0" min="0" max="9999" name="garantia" value="<?php echo $result->garantia ?>" />
                                            <?php echo form_error('garantia'); ?>
                                        </div>
                                        <div class="os-field">
                                            <label for="termoGarantia">Termo Garantia</label>
                                            <input id="termoGarantia" type="text" name="termoGarantia" value="<?php echo $result->refGarantia ?>" />
                                            <input id="garantias_id" type="hidden" name="garantias_id" value="<?php echo $result->garantias_id ?>" />
                                        </div>
                                    </div>

                                    <?php if (! empty($vendedores_ativos)) : ?>
                                    <div class="os-grid-3" style="grid-template-columns: minmax(0, 1fr);">
                                        <div class="os-field">
                                            <label for="vendedores_id">Vendedor Comissionado</label>
                                            <select name="vendedores_id" id="vendedores_id">
                                                <option value="0">Sem vendedor</option>
                                                <?php foreach ($vendedores_ativos as $vend) : ?>
                                                    <option value="<?= (int) $vend->id ?>" <?= (int) ($result->vendedores_id ?? 0) === (int) $vend->id ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars((string) $vend->nome, ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars(Vendedores_model::formatarRegraComissao($vend), ENT_QUOTES, 'UTF-8') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <?php $this->load->view('vendedores/partials/comissao_movimento_box', [
                                        'modo' => 'form',
                                        'origem' => 'os',
                                        'doc' => $result ?? null,
                                        'resumo_comissao' => $resumo_comissao ?? [],
                                        'permitir_ajuste_comissao' => ! empty($permitir_ajuste_comissao),
                                        'abater_lucro_comissao' => ! isset($abater_lucro_comissao) || ! empty($abater_lucro_comissao),
                                    ]); ?>

                                    <div class="os-editors-grid">
                                        <div class="os-editor-card">
                                            <label for="descricaoProduto"><h4>Descrição Produto/Serviço</h4></label>
                                            <textarea class="span12 editor" name="descricaoProduto" id="descricaoProduto" cols="30" rows="5"><?php echo $result->descricaoProduto ?></textarea>
                                        </div>
                                        <div class="os-editor-card">
                                            <label for="defeito"><h4>Defeito</h4></label>
                                            <textarea class="span12 editor" name="defeito" id="defeito" cols="30" rows="5"><?php echo $result->defeito ?></textarea>
                                        </div>
                                        <div class="os-editor-card">
                                            <label for="observacoes"><h4>Observações</h4></label>
                                            <textarea class="span12 editor" name="observacoes" id="observacoes" cols="30" rows="5"><?php echo $result->observacoes ?></textarea>
                                        </div>
                                        <div class="os-editor-card">
                                            <label for="laudoTecnico"><h4>Laudo Técnico</h4></label>
                                            <textarea class="span12 editor" name="laudoTecnico" id="laudoTecnico" cols="30" rows="5"><?php echo $result->laudoTecnico ?></textarea>
                                        </div>
                                    </div>

                                    <div class="os-form-actions">
                                        <button class="button btn btn-primary" id="btnContinuar"><span class="button__icon"><i class="bx bx-sync"></i></span><span class="button__text2">Atualizar</span></button>
                                        <a href="<?php echo site_url('os/gerenciar?focus_id=' . (int) $result->idOs); ?>" class="button btn btn-mini btn-warning"><span class="button__icon"><i class="bx bx-undo"></i></span> <span class="button__text2">Voltar</span></a>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <?php $total = 0; foreach ($produtos as $p) { $total += item_valor_liquido($p); } ?>
                        <?php $totals = 0; foreach ($servicos as $s) { $totals += item_valor_liquido($s); } ?>

                        <!--Produtos-->
                        <div class="tab-pane" id="tab3">
                            <div class="span12 well os-item-add-box" style="padding: 12px; margin-left: 0; float: none;">
                                <form id="formProdutos" class="os-item-form-grid" action="<?php echo base_url() ?>index.php/os/adicionarProduto" method="post">
                                    <div class="os-item-field os-item-field-main">
                                        <input type="hidden" name="idProduto" id="idProduto" />
                                        <input type="hidden" name="variacao_id" id="variacao_id" value="" />
                                        <input type="hidden" name="variacao_nome" id="variacao_nome" value="" />
                                        <input type="hidden" name="idOsProduto" id="idOsProduto" value="<?php echo $result->idOs; ?>" />
                                        <input type="hidden" name="estoque" id="estoque" value="" />
                                        <label for="produto">Produto<?php if (! empty($multilojas_header['ver_estoque_rede'])) : ?><button type="button" class="ml-net-stock-trigger" data-source="#produto" data-prod-id-source="#idProduto" title="Consultar saldo nas outras lojas"><i class='bx bx-buildings'></i> Estoque na Rede</button><?php endif; ?></label>
                                        <input type="text" name="produto" id="produto" placeholder="Digite o nome do produto" />
                                    </div>
                                    <div class="os-item-field">
                                        <label for="preco">Preço</label>
                                        <input type="text" placeholder="0,00" id="preco" name="preco" inputmode="numeric" />
                                    </div>
                                    <div class="os-item-field">
                                        <label for="quantidade">Qtd</label>
                                        <input type="text" placeholder="Qtd" id="quantidade" name="quantidade" />
                                    </div>
                                    <div class="os-item-field">
                                        <label for="desconto_produto">Desconto item</label>
                                        <div class="item-desconto-group">
                                            <input type="text" id="desconto_produto" name="descontoItem" placeholder="0,00" inputmode="decimal" />
                                            <select id="tipo_desconto_produto" name="tipoDescontoItem" aria-label="Tipo de desconto do produto">
                                                <option value="real">R$</option>
                                                <option value="porcento">%</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="os-item-submit">
                                        <button class="button btn btn-success" id="btnAdicionarProduto">
                                            <span class="button__icon"><i class='bx bx-plus-circle'></i></span> <span class="button__text2">Adicionar</span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                            <div class="widget-box" id="divProdutos">
                                <div class="widget_content nopadding">
                                    <div class="table-responsive">
                                        <table width="100%" class="table table-bordered" id="tblProdutos">
                                        <thead>
                                            <tr>
                                                <th>Produto</th>
                                                <th width="8%">Qtd</th>
                                                <th width="10%">Preço unit.</th>
                                                <th width="14%">Desconto</th>
                                                <th width="10%">Ações</th>
                                                <th width="11%">Sub-total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $total = 0;
                                            $totalDescontoProdutos = item_desconto_total($produtos);
                                            foreach ($produtos as $p) {
                                                $liquidoItem = item_valor_liquido($p);
                                                $brutoItem = item_valor_bruto($p);
                                                $descTexto = item_desconto_texto($p);
                                                $custoUnit = (float) ($p->precoCompra ?? 0);
                                                $total = $total + $liquidoItem;
                                                echo '<tr>';
                                                echo '<td>' . $p->descricao . ($custoUnit > 0 ? '<br><small class="muted">Custo un.: R$ ' . number_format($custoUnit, 2, ',', '.') . '</small>' : '') . '</td>';
                                                echo '<td><div align="center">' . $p->quantidade . '</div></td>';
                                                echo '<td><div align="center">R$ ' . number_format($p->preco ?: $p->precoVenda, 2, ',', '.') . '</div></td>';
                                                echo '<td><div align="center">' . ($descTexto !== '' ? '<span class="item-desconto-badge">' . htmlspecialchars($descTexto, ENT_QUOTES, 'UTF-8') . '</span>' : '<span class="muted">—</span>') . '</div></td>';
                                                echo '<td><div align="center" class="item-acoes-inline">';
                                                if (strtolower($result->status) != "cancelado") {
                                                    echo '<button type="button" class="btn-nwe3 editar-desconto-item" title="Aplicar ou editar desconto do item" data-tipo="produto" data-id="' . (int) $p->idProdutos_os . '" data-nome="' . htmlspecialchars($p->descricao, ENT_QUOTES, 'UTF-8') . '" data-bruto="' . number_format($brutoItem, 2, '.', '') . '" data-desconto="' . number_format((float) ($p->desconto ?? 0), 2, '.', '') . '" data-tipo-desconto="' . htmlspecialchars(($p->tipo_desconto ?? 'real') === 'porcento' ? 'porcento' : 'real', ENT_QUOTES, 'UTF-8') . '"><i class="bx bxs-discount"></i></button>';
                                                    echo '<button type="button" class="btn-nwe2 editar-custo-item" title="Alterar custo unitário do produto" data-tipo="produto" data-id="' . (int) $p->idProdutos_os . '" data-nome="' . htmlspecialchars($p->descricao, ENT_QUOTES, 'UTF-8') . '" data-qtd="' . (float) $p->quantidade . '" data-custo="' . number_format($custoUnit, 2, '.', '') . '"><i class="bx bx-dollar-circle"></i></button>';
                                                    if ($this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
                                                        || $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
                                                        echo '<button type="button" class="btn-nwe3 btn-ocorrencia-item" title="Devolução, Avaria ou Troca" data-dots-label="Devolver / Trocar" data-origem="os" data-item-id="' . (int) $p->idProdutos_os . '" data-produto-id="' . (int) $p->idProdutos . '"><i class="bx bx-revision"></i></button>';
                                                    }
                                                    echo '<a href="" idAcao="' . $p->idProdutos_os . '" prodAcao="' . $p->idProdutos . '" quantAcao="' . $p->quantidade . '" title="Excluir Produto" class="btn-nwe4"><i class="bx bx-trash-alt"></i></a>';
                                                }
                                                echo '</div></td>';
                                                echo '<td><div align="center">R$ ' . number_format($liquidoItem, 2, ',', '.') . '</div></td>';
                                                echo '</tr>';
                                            } ?>
                                        </tbody>
                                        <tfoot>
                                            <?php if ($totalDescontoProdutos > 0) : ?>
                                                <tr>
                                                    <td colspan="5" style="text-align: right"><small><strong>Descontos nos produtos:</strong></small></td>
                                                    <td><div align="center"><small style="color: #b45309;"><strong>- R$ <?php echo number_format($totalDescontoProdutos, 2, ',', '.'); ?></strong></small></div></td>
                                                </tr>
                                            <?php endif; ?>
                                            <tr>
                                                <td colspan="5" style="text-align: right"><strong>Total:</strong>
                                                </td>
                                                <td>
                                                    <div align="center"><strong>R$
                                                            <?php echo number_format($total, 2, ',', '.'); ?><input
                                                                type="hidden" id="total-venda"
                                                                value="<?php echo number_format($total, 2); ?>"></strong>
                                                    </div>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!--Serviços-->
                        <div class="tab-pane" id="tab4">
                            <div class="span12 well os-item-add-box" style="padding: 12px; margin-left: 0; float: none;">
                                <form id="formServicos" class="os-item-form-grid" action="<?php echo base_url() ?>index.php/os/adicionarServico"
                                    method="post">
                                    <div class="os-item-field os-item-field-main">
                                        <input type="hidden" name="idServico" id="idServico" />
                                        <input type="hidden" name="idOsServico" id="idOsServico"
                                            value="<?php echo $result->idOs; ?>" />
                                        <label for="servico">Serviço</label>
                                        <input type="text" name="servico" id="servico"
                                            placeholder="Digite o nome do serviço" />
                                    </div>
                                    <div class="os-item-field">
                                        <label for="preco_servico">Preço</label>
                                        <input type="text" placeholder="0,00" id="preco_servico" name="preco" inputmode="numeric" />
                                    </div>
                                    <div class="os-item-field">
                                        <label for="quantidade_servico">Qtd</label>
                                        <input type="text" placeholder="Qtd" id="quantidade_servico"
                                            name="quantidade" />
                                    </div>
                                    <div class="os-item-field">
                                        <label for="desconto_servico">Desconto item</label>
                                        <div class="item-desconto-group">
                                            <input type="text" id="desconto_servico" name="descontoItem" placeholder="0,00" inputmode="decimal" />
                                            <select id="tipo_desconto_servico" name="tipoDescontoItem" aria-label="Tipo de desconto do serviço">
                                                <option value="real">R$</option>
                                                <option value="porcento">%</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="os-item-submit">
                                        <button class="button btn btn-success">
                                            <span class="button__icon"><i class='bx bx-plus-circle'></i></span><span
                                                class="button__text2">Adicionar</span></button>
                                    </div>
                                </form>
                            </div>
                            <div class="widget-box" id="divServicos">
                                <div class="widget_content nopadding">
                                    <div class="table-responsive">
                                        <table width="100%" class="table table-bordered" id="tblServicos">
                                        <thead>
                                            <tr>
                                                <th>Serviço</th>
                                                <th width="8%">Qtd</th>
                                                <th width="10%">Preço</th>
                                                <th width="14%">Desconto</th>
                                                <th width="10%">Ações</th>
                                                <th width="11%">Sub-total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $totals = 0;
                                            $totalDescontoServicos = item_desconto_total($servicos);
                                            foreach ($servicos as $s) {
                                                $preco = $s->preco ?: $s->precoVenda;
                                                $subtotals = item_valor_liquido($s);
                                                $brutoServ = item_valor_bruto($s);
                                                $descServTxt = item_desconto_texto($s);
                                                $qtdServ = (float) ($s->quantidade ?: 1);
                                                $custoServ = (float) ($s->precoCusto ?? 0);
                                                $totals = $totals + $subtotals;
                                                echo '<tr>';
                                                echo '<td>' . $s->nome . ($custoServ > 0 ? '<br><small class="muted">Custo un.: R$ ' . number_format($custoServ, 2, ',', '.') . '</small>' : '') . '</td>';
                                                echo '<td><div align="center">' . ($s->quantidade ?: 1) . '</div></td>';
                                                echo '<td><div align="center">R$ ' . number_format((float) $preco, 2, ',', '.') . '</div></td>';
                                                echo '<td><div align="center">' . ($descServTxt !== '' ? '<span class="item-desconto-badge">' . htmlspecialchars($descServTxt, ENT_QUOTES, 'UTF-8') . '</span>' : '<span class="muted">—</span>') . '</div></td>';
                                                echo '<td><div align="center" class="item-acoes-inline">';
                                                echo '<button type="button" class="btn-nwe3 editar-desconto-item" title="Aplicar ou editar desconto do serviço" data-tipo="servico" data-id="' . (int) $s->idServicos_os . '" data-nome="' . htmlspecialchars($s->nome, ENT_QUOTES, 'UTF-8') . '" data-bruto="' . number_format($brutoServ, 2, '.', '') . '" data-desconto="' . number_format((float) ($s->desconto ?? 0), 2, '.', '') . '" data-tipo-desconto="' . htmlspecialchars(($s->tipo_desconto ?? 'real') === 'porcento' ? 'porcento' : 'real', ENT_QUOTES, 'UTF-8') . '"><i class="bx bxs-discount"></i></button>';
                                                echo '<button type="button" class="btn-nwe2 editar-custo-item" title="Alterar custo unitário do serviço" data-tipo="servico" data-id="' . (int) $s->idServicos_os . '" data-nome="' . htmlspecialchars($s->nome, ENT_QUOTES, 'UTF-8') . '" data-qtd="' . $qtdServ . '" data-custo="' . number_format($custoServ, 2, '.', '') . '"><i class="bx bx-dollar-circle"></i></button>';
                                                echo '<span idAcao="' . $s->idServicos_os . '" title="Excluir Serviço" class="btn-nwe4 servico"><i class="bx bx-trash-alt"></i></span>';
                                                echo '</div></td>';
                                                echo '<td><div align="center">R$ ' . number_format($subtotals, 2, ',', '.') . '</div></td>';
                                                echo '</tr>';
                                            } ?>
                                        </tbody>
                                        <tfoot>
                                            <?php if ($totalDescontoServicos > 0) : ?>
                                                <tr>
                                                    <td colspan="5" style="text-align: right"><small><strong>Descontos nos serviços:</strong></small></td>
                                                    <td><div align="center"><small style="color: #b45309;"><strong>- R$ <?php echo number_format($totalDescontoServicos, 2, ',', '.'); ?></strong></small></div></td>
                                                </tr>
                                            <?php endif; ?>
                                            <tr>
                                                <td colspan="5" style="text-align: right"><strong>Total:</strong>
                                                </td>
                                                <td>
                                                    <div align="center"><strong>R$
                                                            <?php echo number_format($totals, 2, ',', '.'); ?><input
                                                                type="hidden" id="total-servico"
                                                                value="<?php echo number_format($totals, 2); ?>"></strong>
                                                    </div>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!--Anexos-->
                        <div class="tab-pane" id="tab5">
                            <div class="span12" style="padding: 1%; margin-left: 0">
                                <div class="span12 well" style="padding: 1%; margin-left: 0" id="form-anexos">
                                    <form id="formAnexos" enctype="multipart/form-data" action="javascript:;"
                                        accept-charset="utf-8" s method="post">
                                        <div class="span10">
                                            <input type="hidden" name="idOsServico" id="idOsServico"
                                                value="<?php echo $result->idOs; ?>" />
                                            <label for="">Anexo</label>
                                            <input type="file" class="span12" name="userfile[]" multiple="multiple"
                                                size="20" />
                                        </div>
                                        <div class="span2">
                                            <label for="">.</label>
                                            <button class="button btn btn-success">
                                                <span class="button__icon"><i class='bx bx-paperclip'></i></span><span
                                                    class="button__text2">Anexar</span></button>
                                        </div>
                                    </form>
                                </div>
                                <div class="span12 pull-left" id="divAnexos" style="margin-left: 0">
                                    <?php
                                    foreach ($anexos as $a) {
                                        if ($a->thumb == null) {
                                            $thumb = base_url() . 'assets/img/icon-file.png';
                                            $link = base_url() . 'assets/img/icon-file.png';
                                        } else {
                                            $thumb = $a->url . '/thumbs/' . $a->thumb;
                                            $link = $a->url . '/' . $a->anexo;
                                        }
                                        echo '<div class="span3" style="min-height: 150px; margin-left: 0">
                                                    <a style="min-height: 150px;" href="#modal-anexo" imagem="' . $a->idAnexos . '" link="' . $link . '" role="button" class="btn anexo span12" data-toggle="modal">
                                                        <img src="' . $thumb . '" alt="">
                                                    </a>
                                                </div>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>

                        <!--Anotações-->
                        <div class="tab-pane" id="tab6">
                            <div class="span12" style="padding: 1%; margin-left: 0">

                                <div class="span12" id="divAnotacoes" style="margin-left: 0">

                                    <a href="#modal-anotacao" id="btn-anotacao" role="button" data-toggle="modal"
                                        class="button btn btn-success" style="max-width: 160px">
                                        <span class="button__icon"><i class='bx bx-plus-circle'></i></span><span
                                            class="button__text2">Adicionar anotação</span></a>
                                    <hr>
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Data/Hora</th>
                                                <th>Anotação</th>
                                                <th>Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            foreach ($anotacoes as $a) {
                                                echo '<tr>';
                                                echo '<td>' . date('d/m/Y H:i:s', strtotime($a->data_hora)) . '</td>';
                                                echo '<td>' . $a->anotacao . '</td>';
                                                echo '<td><span idAcao="' . $a->idAnotacoes . '" title="Excluir Anotação" class="btn-nwe4 anotacao"><i class="bx bx-trash-alt"></i></span></td>';
                                                echo '</tr>';
                                            }
                                            if (!$anotacoes) {
                                                echo '<tr><td colspan="3">Nenhuma anotação cadastrada</td></tr>';
                                            }

                                            ?>
                                        </tbody>
                                    </table>
                                </div>

                            </div>
                        </div>
                        <!-- Fim tab anotações -->

                        <!-- Checklist Técnico -->
                        <?php
                        $isDarkChkOs = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
                        $chkEntrada = null;
                        $chkSaida = null;
                        if (! empty($checklists_os)) {
                            foreach ($checklists_os as $chkItem) {
                                if ($chkItem['type'] == 'entrada') {
                                    $chkEntrada = $chkItem;
                                } elseif ($chkItem['type'] == 'saida') {
                                    $chkSaida = $chkItem;
                                }
                            }
                        }
                        $chkMain = $chkEntrada ?? $chkSaida;

                        $chkModel = trim((string) (($result->modelo_aparelho ?? '') ?: ($chkEntrada['device_model'] ?? '') ?: ($chkSaida['device_model'] ?? '')));
                        $chkImei = trim((string) (($chkEntrada['imei_entry'] ?? '') ?: ($chkSaida['imei_entry'] ?? '')));
                        $chkPassText = trim((string) (($chkEntrada['password_text'] ?? '') ?: ($chkSaida['password_text'] ?? '')));
                        $chkPatternRaw = ($chkEntrada['password_pattern'] ?? '') ?: ($chkSaida['password_pattern'] ?? '');
                        $chkPattern = class_exists('Checklists_model') ? Checklists_model::sanitizePatternDataUri($chkPatternRaw) : '';
                        $chkBattery = trim((string) (($chkSaida['battery_health'] ?? '') ?: ($chkEntrada['battery_health'] ?? '')));

                        $chkBudgetRaw = ($chkSaida['budgets'] ?? '') ?: ($chkEntrada['budgets'] ?? '');
                        $chkBudgetsArr = ! empty($chkBudgetRaw) ? json_decode($chkBudgetRaw, true) : [];
                        $chkBudgetItems = [];
                        if (is_array($chkBudgetsArr)) {
                            foreach ($chkBudgetsArr as $bgItem) {
                                $m = trim((string) ($bgItem['method'] ?? ''));
                                $a = trim((string) ($bgItem['amount'] ?? ''));
                                if ($m !== '' || $a !== '') {
                                    $chkBudgetItems[] = ['method' => $m, 'amount' => $a];
                                }
                            }
                        }

                        $chkResumoTests = function ($row) {
                            if (! $row) {
                                return ['total' => 0, 'tested' => 0, 'sim' => 0, 'nao' => 0, 'parcial' => 0, 'avarias' => 0];
                            }
                            $tests = ! empty($row['tests']) ? json_decode($row['tests'], true) : [];
                            $tested = 0;
                            $sim = 0;
                            $nao = 0;
                            $parcial = 0;
                            $total = 0;
                            if (is_array($tests)) {
                                foreach ($tests as $t) {
                                    $stRaw = is_array($t) ? (string) ($t['status'] ?? '') : (string) $t;
                                    $st = mb_strtolower(trim($stRaw));
                                    if ($st !== '' && $st !== '-' && $st !== 'não verificado' && $st !== 'nao verificado' && $st !== 'n ver') {
                                        $tested++;
                                        if ($st === 'sim' || $st === 'ok') {
                                            $sim++;
                                        } elseif ($st === 'não' || $st === 'nao') {
                                            $nao++;
                                        } elseif ($st === '+/-') {
                                            $parcial++;
                                        }
                                    }
                                    $total++;
                                }
                            }
                            $phys = ! empty($row['physical_state']) ? json_decode($row['physical_state'], true) : [];
                            $avarias = 0;
                            if (is_array($phys)) {
                                foreach (['tela_trincada', 'tampa_trincada', 'arranhoes', 'liquido'] as $pk) {
                                    if (! empty($phys[$pk])) {
                                        $avarias++;
                                    }
                                }
                            }
                            return ['total' => $total, 'tested' => $tested, 'sim' => $sim, 'nao' => $nao, 'parcial' => $parcial, 'avarias' => $avarias];
                        };
                        $chkEntradaStats = $chkResumoTests($chkEntrada);
                        $chkSaidaStats = $chkResumoTests($chkSaida);
                        $returnLabels = [
                            'orcamento_aprovado' => ['Orçamento Aprovado', 'is-success'],
                            'reprovado' => ['Reprovado', 'is-danger'],
                            'sem_conserto' => ['Sem Conserto', 'is-warning'],
                        ];
                        $saidaReturnKey = $chkSaida['return_status'] ?? '';
                        $saidaReturnInfo = $returnLabels[$saidaReturnKey] ?? null;

                        $chkPublicPdfUrl = multilojas_anexar_param_publico(site_url('pedido/checklist/' . (int) $result->idOs . '/' . $this->os_model->gerarTokenPublico((int) $result->idOs)));
                        $chkFoneDigits = preg_replace('/\D/', '', (string) (! empty($result->celular_cliente) ? $result->celular_cliente : ($result->telefone_cliente ?? '')));
                        if (strlen($chkFoneDigits) >= 10 && strlen($chkFoneDigits) <= 11) {
                            $chkFoneDigits = '55' . $chkFoneDigits;
                        }
                        $chkZapMsg = "Olá! Segue o checklist técnico da Ordem de Serviço #" . (int) $result->idOs . " para conferência:\n" . $chkPublicPdfUrl;
                        $chkZapQuery = strlen($chkFoneDigits) >= 12 ? ['phone' => $chkFoneDigits, 'text' => $chkZapMsg] : ['text' => $chkZapMsg];
                        $chkZapUrl = 'https://api.whatsapp.com/send?' . http_build_query($chkZapQuery, '', '&', PHP_QUERY_RFC3986);
                        ?>
                        <style>
                            .chk-os-shell,
                            .chk-os-shell * {
                                box-sizing: border-box;
                            }
                            .chk-os-shell {
                                padding: 14px;
                                display: flex;
                                flex-direction: column;
                                gap: 14px;
                                max-width: 100%;
                            }
                            .chk-os-header {
                                display: flex;
                                flex-direction: column;
                                align-items: center;
                                text-align: center;
                                gap: 12px;
                                padding: 18px 16px;
                                background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
                                border: 1px solid #e2e8f0;
                                border-top: 3px solid #48C0C0;
                                border-radius: 12px;
                                box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
                            }
                            .chk-os-head-info {
                                display: flex;
                                flex-direction: column;
                                align-items: center;
                                gap: 8px;
                                width: 100%;
                                min-width: 0;
                            }
                            .chk-os-head-icon {
                                width: 44px;
                                height: 44px;
                                border-radius: 12px;
                                background: rgba(72, 192, 192, 0.16);
                                color: #0f766e;
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                font-size: 22px;
                                flex-shrink: 0;
                            }
                            .chk-os-head-titles {
                                width: 100%;
                                min-width: 0;
                            }
                            .chk-os-head-titles h4 {
                                margin: 0 0 4px 0 !important;
                                font-size: 16px;
                                font-weight: 700;
                                color: #0f172a;
                                line-height: 1.25;
                            }
                            .chk-os-head-meta {
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                flex-wrap: wrap;
                                gap: 8px;
                                font-size: 12.5px;
                                color: #64748b;
                            }
                            .chk-os-stepper {
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                flex-wrap: wrap;
                                gap: 6px;
                                margin-top: 4px;
                            }
                            .chk-os-step-line {
                                width: 22px;
                                height: 2px;
                                border-radius: 2px;
                                background: #cbd5e1;
                            }
                            .chk-os-step-line.is-done {
                                background: #16a34a;
                            }
                            .chk-os-pill {
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                gap: 4px;
                                min-height: 24px;
                                padding: 2px 10px;
                                border-radius: 999px;
                                font-size: 11px;
                                font-weight: 700;
                                white-space: nowrap;
                            }
                            .chk-os-pill.is-done-in { background: #dbeafe; color: #1d4ed8; }
                            .chk-os-pill.is-done-out { background: #dcfce7; color: #15803d; }
                            .chk-os-pill.is-pending { background: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1; }
                            .chk-os-pill.is-success { background: #dcfce7; color: #15803d; }
                            .chk-os-pill.is-warning { background: #fef3c7; color: #b45309; }
                            .chk-os-pill.is-danger { background: #fee2e2; color: #b91c1c; }

                            .chk-os-top-actions {
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                flex-wrap: wrap;
                                gap: 8px;
                                width: 100%;
                                padding-top: 4px;
                            }
                            .chk-os-shell .button.btn {
                                display: inline-flex;
                                align-items: center;
                                justify-content: flex-start !important;
                                height: 36px !important;
                                min-height: 36px !important;
                                line-height: 36px !important;
                                margin: 0 !important;
                                padding: 0 !important;
                                border-radius: 7px !important;
                                overflow: hidden;
                                box-sizing: border-box !important;
                            }
                            .chk-os-shell .button.btn .button__icon {
                                flex: 0 0 auto !important;
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                height: 100%;
                                padding: 0 10px;
                            }
                            .chk-os-shell .button.btn .button__text2 {
                                flex: 1 1 auto !important;
                                min-width: 0;
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                padding: 0 14px 0 4px;
                                white-space: nowrap;
                            }

                            /* Cards Consolidados Centralizados do Aparelho */
                            .chk-os-kpi-grid {
                                display: grid;
                                grid-template-columns: repeat(4, minmax(0, 1fr));
                                gap: 12px;
                            }
                            .chk-os-kpi-card {
                                background: #ffffff;
                                border: 1px solid #e2e8f0;
                                border-radius: 12px;
                                padding: 14px 12px;
                                min-width: 0;
                                display: flex;
                                flex-direction: column;
                                align-items: center;
                                text-align: center;
                                justify-content: center;
                                gap: 6px;
                                box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
                            }
                            .chk-os-kpi-icon {
                                width: 34px;
                                height: 34px;
                                border-radius: 9px;
                                background: #f1f5f9;
                                color: #0f766e;
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                font-size: 18px;
                            }
                            .chk-os-kpi-label {
                                font-size: 10.5px;
                                font-weight: 700;
                                text-transform: uppercase;
                                letter-spacing: 0.5px;
                                color: #64748b;
                            }
                            .chk-os-kpi-value {
                                font-size: 13.5px;
                                font-weight: 700;
                                color: #0f172a;
                                word-break: break-word;
                                line-height: 1.35;
                                max-width: 100%;
                            }
                            .chk-os-kpi-sub {
                                font-size: 12px;
                                color: #64748b;
                                word-break: break-word;
                                max-width: 100%;
                            }
                            .chk-os-unlock-row {
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                flex-wrap: wrap;
                                gap: 6px;
                                max-width: 100%;
                            }
                            .chk-os-secret-pill {
                                display: inline-flex;
                                align-items: center;
                                gap: 6px;
                                height: 32px;
                                padding: 0 10px;
                                border-radius: 8px;
                                background: #0f172a;
                                color: #f8fafc;
                                font-size: 12.5px;
                                font-weight: 700;
                                letter-spacing: 0.3px;
                            }
                            .chk-os-secret-btn {
                                background: transparent;
                                border: none;
                                color: #93c5fd;
                                padding: 2px;
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                cursor: pointer;
                                font-size: 15px;
                                line-height: 1;
                            }
                            .chk-os-secret-btn:hover {
                                color: #ffffff;
                            }
                            .chk-os-pattern-pill {
                                display: inline-flex;
                                align-items: center;
                                gap: 5px;
                                height: 32px;
                                padding: 0 11px;
                                border-radius: 8px;
                                border: 1px solid #0ea5e9;
                                background: rgba(14, 165, 233, 0.1);
                                color: #0284c7;
                                font-size: 12px;
                                font-weight: 700;
                                cursor: pointer;
                                margin: 0;
                            }
                            .chk-os-pattern-pill:hover {
                                background: #0284c7;
                                color: #ffffff;
                            }

                            /* Cards das Etapas Entrada / Saída */
                            .chk-os-stages-grid {
                                display: grid;
                                grid-template-columns: repeat(2, minmax(0, 1fr));
                                gap: 12px;
                            }
                            .chk-os-stage-card {
                                background: #ffffff;
                                border: 1px solid #e2e8f0;
                                border-radius: 12px;
                                padding: 16px;
                                min-width: 0;
                                display: flex;
                                flex-direction: column;
                                justify-content: space-between;
                                gap: 12px;
                                box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
                            }
                            .chk-os-stage-head {
                                display: flex;
                                align-items: center;
                                justify-content: space-between;
                                flex-wrap: wrap;
                                gap: 8px;
                            }
                            .chk-os-stage-time {
                                font-size: 12px;
                                color: #64748b;
                                font-weight: 600;
                            }
                            .chk-os-stage-body {
                                font-size: 13px;
                                color: #334155;
                                display: flex;
                                flex-direction: column;
                                gap: 8px;
                            }
                            .chk-os-progress-track {
                                width: 100%;
                                height: 7px;
                                border-radius: 999px;
                                background: #e2e8f0;
                                overflow: hidden;
                            }
                            .chk-os-progress-fill {
                                height: 100%;
                                border-radius: 999px;
                                background: #3b82f6;
                                transition: width 0.25s ease;
                            }
                            .chk-os-progress-fill.is-out {
                                background: #16a34a;
                            }
                            .chk-os-stage-metrics {
                                display: flex;
                                align-items: center;
                                justify-content: space-between;
                                flex-wrap: wrap;
                                gap: 6px;
                                font-size: 12px;
                            }
                            .chk-os-stage-chips {
                                display: flex;
                                align-items: center;
                                flex-wrap: wrap;
                                gap: 6px;
                            }
                            .chk-os-stage-actions {
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                flex-wrap: wrap;
                                gap: 8px;
                                padding-top: 10px;
                                border-top: 1px solid #f1f5f9;
                            }
                            .chk-os-stage-actions .button.btn {
                                width: 100%;
                            }
                            .chk-os-empty-card {
                                background: #f8fafc;
                                border: 1px dashed #cbd5e1;
                                border-radius: 12px;
                                padding: 26px 20px;
                                text-align: center;
                                display: flex;
                                flex-direction: column;
                                align-items: center;
                                gap: 12px;
                            }
                            .chk-os-empty-actions {
                                display: flex;
                                flex-wrap: wrap;
                                justify-content: center;
                                gap: 10px;
                            }

                            /* Paridade Tema Escuro */
                            .chk-os-shell.is-dark .chk-os-header {
                                background: linear-gradient(180deg, #22293a 0%, #1e2433 100%);
                                border-color: #2f384c;
                                border-top-color: #48C0C0;
                                color: #e2e8f0;
                            }
                            .chk-os-shell.is-dark .chk-os-kpi-card,
                            .chk-os-shell.is-dark .chk-os-stage-card,
                            .chk-os-shell.is-dark .chk-os-empty-card {
                                background: #1e2433;
                                border-color: #2f384c;
                                color: #e2e8f0;
                            }
                            .chk-os-shell.is-dark .chk-os-kpi-icon {
                                background: #273043;
                                color: #5eead4;
                            }
                            .chk-os-shell.is-dark .chk-os-head-titles h4,
                            .chk-os-shell.is-dark .chk-os-kpi-value {
                                color: #f8fafc;
                            }
                            .chk-os-shell.is-dark .chk-os-head-meta,
                            .chk-os-shell.is-dark .chk-os-kpi-label,
                            .chk-os-shell.is-dark .chk-os-kpi-sub,
                            .chk-os-shell.is-dark .chk-os-stage-time,
                            .chk-os-shell.is-dark .chk-os-stage-body {
                                color: #cbd5e1;
                            }
                            .chk-os-shell.is-dark .chk-os-pill.is-pending {
                                background: #273043;
                                border-color: #364158;
                                color: #cbd5e1;
                            }
                            .chk-os-shell.is-dark .chk-os-progress-track,
                            .chk-os-shell.is-dark .chk-os-step-line {
                                background: #334155;
                            }
                            .chk-os-shell.is-dark .chk-os-stage-actions {
                                border-top-color: #2f384c;
                            }
                            .chk-os-shell.is-dark .chk-os-secret-pill {
                                background: #0f172a;
                                border: 1px solid #334155;
                            }
                            .chk-os-shell.is-dark .chk-os-pattern-pill {
                                background: rgba(56, 189, 248, 0.14);
                                border-color: #38bdf8;
                                color: #7dd3fc;
                            }

                            @media (max-width: 960px) {
                                .chk-os-kpi-grid {
                                    grid-template-columns: repeat(2, minmax(0, 1fr));
                                }
                            }
                            @media (max-width: 720px) {
                                .chk-os-stages-grid {
                                    grid-template-columns: minmax(0, 1fr);
                                }
                            }
                            @media (max-width: 520px) {
                                .chk-os-shell {
                                    padding: 10px 4px;
                                }
                                .chk-os-kpi-grid {
                                    grid-template-columns: minmax(0, 1fr);
                                }
                                .chk-os-top-actions {
                                    display: grid;
                                    grid-template-columns: minmax(0, 1fr);
                                    width: 100%;
                                }
                                .chk-os-top-actions .button.btn,
                                .chk-os-stage-actions .button.btn,
                                .chk-os-empty-actions .button.btn {
                                    width: 100%;
                                    min-width: 0 !important;
                                    max-width: 100%;
                                    justify-content: flex-start !important;
                                }
                                .chk-os-stage-head {
                                    justify-content: center;
                                    text-align: center;
                                }
                                .chk-os-stage-chips {
                                    justify-content: center;
                                }
                            }
                        </style>

                        <div class="tab-pane" id="tabChecklist">
                            <div class="chk-os-shell<?= $isDarkChkOs ? ' is-dark' : '' ?>">
                                <div class="chk-os-header">
                                    <div class="chk-os-head-info">
                                        <span class="chk-os-head-icon"><i class="bx bx-check-shield"></i></span>
                                        <div class="chk-os-head-titles">
                                            <h4>Checklist Técnico — OS #<?php echo (int) $result->idOs; ?></h4>
                                            <div class="chk-os-head-meta">
                                                <span>Cliente: <strong><?php echo htmlspecialchars((string) $result->nomeCliente, ENT_QUOTES, 'UTF-8'); ?></strong></span>
                                            </div>
                                        </div>
                                        <div class="chk-os-stepper">
                                            <span class="chk-os-pill <?php echo $chkEntrada ? 'is-done-in' : 'is-pending'; ?>">
                                                <i class="bx <?php echo $chkEntrada ? 'bx-check' : 'bx-time'; ?>"></i>
                                                1. Entrada <?php echo $chkEntrada ? 'OK' : 'Pendente'; ?>
                                            </span>
                                            <span class="chk-os-step-line <?php echo ($chkEntrada && $chkSaida) ? 'is-done' : ''; ?>"></span>
                                            <span class="chk-os-pill <?php echo $chkSaida ? 'is-done-out' : 'is-pending'; ?>">
                                                <i class="bx <?php echo $chkSaida ? 'bx-check' : 'bx-time'; ?>"></i>
                                                2. Saída <?php echo $chkSaida ? 'OK' : 'Pendente'; ?>
                                            </span>
                                        </div>
                                    </div>

                                    <?php if ($chkMain): ?>
                                        <div class="chk-os-top-actions">
                                            <a href="<?php echo site_url('checklists/pdf?os_id=' . (int) $result->idOs); ?>" target="_blank" class="button btn btn-inverse" title="Imprimir PDF Completo">
                                                <span class="button__icon"><i class="bx bx-printer"></i></span>
                                                <span class="button__text2">Imprimir PDF</span>
                                            </a>
                                            <a href="<?php echo htmlspecialchars($chkZapUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="button btn btn-success" title="Enviar checklist no WhatsApp">
                                                <span class="button__icon"><i class="bx bxl-whatsapp"></i></span>
                                                <span class="button__text2">Enviar WhatsApp</span>
                                            </a>
                                            <a href="<?php echo site_url('checklists/delete?os_id=' . (int) $result->idOs . '&return_to_os=1'); ?>" onclick="return confirm('Tem certeza que deseja excluir o checklist desta OS?');" class="button btn btn-danger" title="Excluir Checklist">
                                                <span class="button__icon"><i class="bx bx-trash"></i></span>
                                                <span class="button__text2">Excluir</span>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <?php if (! $chkMain): ?>
                                    <div class="chk-os-empty-card">
                                        <div style="font-size: 32px; color: #48C0C0;"><i class="bx bx-clipboard"></i></div>
                                        <div style="font-size: 14.5px; font-weight: 700;">Nenhum checklist preenchido para esta Ordem de Serviço</div>
                                        <div class="chk-os-kpi-sub" style="max-width: 480px;">
                                            Inicie o checklist de entrada para registrar avarias, testes do aparelho, senha de desbloqueio e orçamento com os dados já preenchidos.
                                        </div>
                                        <div class="chk-os-empty-actions">
                                            <a href="<?php echo site_url('checklists/entrada?os_id=' . (int) $result->idOs . '&return_to_os=1'); ?>" class="button btn btn-success">
                                                <span class="button__icon"><i class="bx bx-plus-circle"></i></span>
                                                <span class="button__text2">Checklist de Entrada</span>
                                            </a>
                                            <a href="<?php echo site_url('checklists/saida?os_id=' . (int) $result->idOs . '&return_to_os=1'); ?>" class="button btn btn-warning">
                                                <span class="button__icon"><i class="bx bx-log-out-circle"></i></span>
                                                <span class="button__text2">Checklist de Saída</span>
                                            </a>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <!-- Resumo Consolidado Centralizado -->
                                    <div class="chk-os-kpi-grid">
                                        <div class="chk-os-kpi-card">
                                            <span class="chk-os-kpi-icon"><i class="bx bx-mobile-alt"></i></span>
                                            <div class="chk-os-kpi-label">Aparelho & IMEI</div>
                                            <div class="chk-os-kpi-value"><?php echo htmlspecialchars($chkModel !== '' ? $chkModel : 'Não informado', ENT_QUOTES, 'UTF-8'); ?></div>
                                            <div class="chk-os-kpi-sub">IMEI: <?php echo htmlspecialchars($chkImei !== '' ? $chkImei : '—', ENT_QUOTES, 'UTF-8'); ?></div>
                                        </div>

                                        <div class="chk-os-kpi-card">
                                            <span class="chk-os-kpi-icon"><i class="bx bx-lock-open-alt"></i></span>
                                            <div class="chk-os-kpi-label">Desbloqueio / Senha</div>
                                            <?php if ($chkPassText === '' && $chkPattern === ''): ?>
                                                <div class="chk-os-kpi-sub">Sem senha cadastrada</div>
                                            <?php else: ?>
                                                <div class="chk-os-unlock-row">
                                                    <?php if ($chkPassText !== ''): ?>
                                                        <span class="chk-os-secret-pill">
                                                            <span class="chk-os-pass-val" data-revealed="0" data-pass="<?php echo htmlspecialchars($chkPassText, ENT_QUOTES, 'UTF-8'); ?>">••••••</span>
                                                            <button type="button" class="chk-os-secret-btn chk-os-pass-toggle" title="Mostrar ou ocultar senha">
                                                                <i class="bx bx-show"></i>
                                                            </button>
                                                            <button type="button" class="chk-os-secret-btn chk-os-pass-copy" title="Copiar senha">
                                                                <i class="bx bx-copy"></i>
                                                            </button>
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if ($chkPattern !== ''): ?>
                                                        <button type="button" class="chk-os-pattern-pill chk-os-pattern-btn" data-pattern="<?php echo htmlspecialchars($chkPattern, ENT_QUOTES, 'UTF-8'); ?>" title="Visualizar desenho de desbloqueio">
                                                            <i class="bx bx-grid-alt"></i> Ver Padrão
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="chk-os-kpi-card">
                                            <span class="chk-os-kpi-icon"><i class="bx bx-battery"></i></span>
                                            <div class="chk-os-kpi-label">Saúde da Bateria</div>
                                            <div>
                                                <?php if ($chkBattery === ''): ?>
                                                    <span class="chk-os-pill is-pending">Não informada</span>
                                                <?php elseif ($chkBattery === 'Não precisa trocar'): ?>
                                                    <span class="chk-os-pill is-success"><?php echo htmlspecialchars($chkBattery, ENT_QUOTES, 'UTF-8'); ?></span>
                                                <?php elseif ($chkBattery === 'Necessário troca'): ?>
                                                    <span class="chk-os-pill is-danger"><?php echo htmlspecialchars($chkBattery, ENT_QUOTES, 'UTF-8'); ?></span>
                                                <?php else: ?>
                                                    <span class="chk-os-pill is-warning"><?php echo htmlspecialchars($chkBattery, ENT_QUOTES, 'UTF-8'); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="chk-os-kpi-card">
                                            <span class="chk-os-kpi-icon"><i class="bx bx-receipt"></i></span>
                                            <div class="chk-os-kpi-label">Proposta de Orçamento</div>
                                            <?php if (empty($chkBudgetItems)): ?>
                                                <div class="chk-os-kpi-sub">Sem proposta registrada</div>
                                            <?php else: ?>
                                                <div class="chk-os-kpi-value" style="font-size: 13px;">
                                                    <?php foreach ($chkBudgetItems as $bi): ?>
                                                        <div>
                                                            <?php echo htmlspecialchars($bi['method'] ?: 'Orçamento', ENT_QUOTES, 'UTF-8'); ?>
                                                            <?php if ($bi['amount'] !== ''): ?>
                                                                • <strong>R$ <?php echo htmlspecialchars($bi['amount'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Cartões das Etapas (Entrada e Saída) -->
                                    <div class="chk-os-stages-grid">
                                        <div class="chk-os-stage-card">
                                            <div class="chk-os-stage-head">
                                                <span class="chk-os-pill <?php echo $chkEntrada ? 'is-done-in' : 'is-pending'; ?>">
                                                    <i class="bx bx-log-in-circle"></i> Checklist de Entrada
                                                </span>
                                                <span class="chk-os-stage-time">
                                                    <?php echo ($chkEntrada && ! empty($chkEntrada['created_at'])) ? date('d/m/Y H:i', strtotime($chkEntrada['created_at'])) : 'Não preenchido'; ?>
                                                </span>
                                            </div>
                                            <div class="chk-os-stage-body">
                                                <?php if ($chkEntrada):
                                                    $pctIn = $chkEntradaStats['total'] > 0 ? min(100, round(($chkEntradaStats['tested'] / $chkEntradaStats['total']) * 100)) : 0;
                                                    ?>
                                                    <div class="chk-os-stage-metrics">
                                                        <span><strong><?php echo (int) $chkEntradaStats['tested']; ?></strong> de <strong><?php echo (int) $chkEntradaStats['total']; ?></strong> itens verificados</span>
                                                        <span class="chk-os-kpi-sub"><?php echo $pctIn; ?>%</span>
                                                    </div>
                                                    <div class="chk-os-progress-track">
                                                        <div class="chk-os-progress-fill" style="width: <?php echo $pctIn; ?>%;"></div>
                                                    </div>
                                                    <div class="chk-os-stage-chips">
                                                        <span class="chk-os-pill is-success"><?php echo (int) $chkEntradaStats['sim']; ?> Sim</span>
                                                        <?php if ($chkEntradaStats['nao'] > 0): ?>
                                                            <span class="chk-os-pill is-danger"><?php echo (int) $chkEntradaStats['nao']; ?> Não</span>
                                                        <?php endif; ?>
                                                        <?php if ($chkEntradaStats['parcial'] > 0): ?>
                                                            <span class="chk-os-pill is-warning"><?php echo (int) $chkEntradaStats['parcial']; ?> Parcial</span>
                                                        <?php endif; ?>
                                                        <?php if ($chkEntradaStats['avarias'] > 0): ?>
                                                            <span class="chk-os-pill is-warning"><?php echo (int) $chkEntradaStats['avarias']; ?> <?php echo $chkEntradaStats['avarias'] === 1 ? 'avaria' : 'avarias'; ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="chk-os-kpi-sub" style="text-align:center;">Ainda não registrado para esta O.S.</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="chk-os-stage-actions">
                                                <?php if ($chkEntrada): ?>
                                                    <a href="<?php echo site_url('checklists/entrada?id=' . (int) $chkEntrada['id'] . '&return_to_os=1'); ?>" class="button btn btn-info">
                                                        <span class="button__icon"><i class="bx bx-edit"></i></span>
                                                        <span class="button__text2">Editar Entrada</span>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="<?php echo site_url('checklists/entrada?os_id=' . (int) $result->idOs . '&return_to_os=1'); ?>" class="button btn btn-success">
                                                        <span class="button__icon"><i class="bx bx-plus-circle"></i></span>
                                                        <span class="button__text2">Iniciar Entrada</span>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="chk-os-stage-card">
                                            <div class="chk-os-stage-head">
                                                <span class="chk-os-pill <?php echo $chkSaida ? 'is-done-out' : 'is-pending'; ?>">
                                                    <i class="bx bx-log-out-circle"></i> Checklist de Saída
                                                </span>
                                                <span class="chk-os-stage-time">
                                                    <?php echo ($chkSaida && ! empty($chkSaida['created_at'])) ? date('d/m/Y H:i', strtotime($chkSaida['created_at'])) : 'Não preenchido'; ?>
                                                </span>
                                            </div>
                                            <div class="chk-os-stage-body">
                                                <?php if ($chkSaida):
                                                    $pctOut = $chkSaidaStats['total'] > 0 ? min(100, round(($chkSaidaStats['tested'] / $chkSaidaStats['total']) * 100)) : 0;
                                                    ?>
                                                    <div class="chk-os-stage-metrics">
                                                        <span><strong><?php echo (int) $chkSaidaStats['tested']; ?></strong> de <strong><?php echo (int) $chkSaidaStats['total']; ?></strong> itens verificados</span>
                                                        <span class="chk-os-kpi-sub"><?php echo $pctOut; ?>%</span>
                                                    </div>
                                                    <div class="chk-os-progress-track">
                                                        <div class="chk-os-progress-fill is-out" style="width: <?php echo $pctOut; ?>%;"></div>
                                                    </div>
                                                    <div class="chk-os-stage-chips">
                                                        <span class="chk-os-pill is-success"><?php echo (int) $chkSaidaStats['sim']; ?> Sim</span>
                                                        <?php if ($chkSaidaStats['nao'] > 0): ?>
                                                            <span class="chk-os-pill is-danger"><?php echo (int) $chkSaidaStats['nao']; ?> Não</span>
                                                        <?php endif; ?>
                                                        <?php if ($chkSaidaStats['parcial'] > 0): ?>
                                                            <span class="chk-os-pill is-warning"><?php echo (int) $chkSaidaStats['parcial']; ?> Parcial</span>
                                                        <?php endif; ?>
                                                        <?php if ($saidaReturnInfo): ?>
                                                            <span class="chk-os-pill <?php echo $saidaReturnInfo[1]; ?>"><?php echo $saidaReturnInfo[0]; ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="chk-os-kpi-sub" style="text-align:center;">Preencha ao concluir o serviço para conferência de entrega.</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="chk-os-stage-actions">
                                                <?php if ($chkSaida): ?>
                                                    <a href="<?php echo site_url('checklists/saida?id=' . (int) $chkSaida['id'] . '&return_to_os=1'); ?>" class="button btn btn-primary">
                                                        <span class="button__icon"><i class="bx bx-edit"></i></span>
                                                        <span class="button__text2">Editar Saída</span>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="<?php echo site_url('checklists/saida?os_id=' . (int) $result->idOs . '&return_to_os=1'); ?>" class="button btn btn-warning">
                                                        <span class="button__icon"><i class="bx bx-plus-circle"></i></span>
                                                        <span class="button__text2">Iniciar Saída</span>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <!-- Fim tab Checklist -->
                        <!-- Tab Agendamento -->
                        <div class="tab-pane" id="tabAgendamento">
                            <?php $this->load->view('os/partials/tab_agendamento'); ?>
                        </div>
                        <!-- Fim Tab Agendamento -->
                        <!-- Tab Historico -->
                        <div class="tab-pane" id="tabHistorico">
                            <?php $this->load->view('os/partials/historico_status'); ?>
                        </div>
                        <!-- Fim Tab Historico -->
                    </div>
                </div>
                &nbsp
            </div>
        </div>
    </div>
<?php $this->load->view('clientes/partials/modal_cadastro_rapido'); ?>
<?php $this->load->view('faturamento/modal_cancelar_pago'); ?>
</div>

<!-- Modal visualizar padrão de desbloqueio do Checklist -->
<style>
    #modal-chk-pattern {
        z-index: 100060 !important;
        width: 340px;
        max-width: 92vw;
        margin-left: -170px;
        border-radius: 10px;
        overflow: hidden;
    }
    #modal-chk-pattern.is-dark,
    #modal-chk-pattern.is-dark .modal-header,
    #modal-chk-pattern.is-dark .modal-body,
    #modal-chk-pattern.is-dark .modal-footer {
        background: #1e2433 !important;
        border-color: #2f384c !important;
        color: #f1f5f9 !important;
    }
    #modal-chk-pattern .button.btn {
        display: inline-flex;
        align-items: center;
        justify-content: flex-start !important;
        height: 36px !important;
        line-height: 36px !important;
        margin: 0 !important;
        padding: 0 !important;
        border-radius: 7px !important;
        overflow: hidden;
    }
    #modal-chk-pattern .button.btn .button__icon {
        flex: 0 0 auto !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        padding: 0 10px;
    }
    #modal-chk-pattern .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 14px 0 4px;
    }
    @media (max-width: 520px) {
        #modal-chk-pattern {
            width: 92vw !important;
            left: 4vw !important;
            right: 4vw !important;
            margin-left: 0 !important;
        }
    }
</style>
<div id="modal-chk-pattern" class="modal hide<?= $isDarkChkOs ? ' is-dark' : '' ?>" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h3 style="margin:0; font-size:16px;"><i class="bx bx-grid-alt"></i> Padrão de Desbloqueio</h3>
    </div>
    <div class="modal-body" style="text-align:center; padding:18px;">
        <div style="display:inline-block; background:#fff; border:1px solid #cbd5e1; border-radius:8px; padding:10px;">
            <img id="modal-chk-pattern-img" src="" alt="Padrão de desbloqueio" style="width:200px; height:200px; display:block;" />
        </div>
    </div>
    <div class="modal-footer" style="display:flex; justify-content:flex-end;">
        <button type="button" class="button btn btn-warning" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Fechar</span>
        </button>
    </div>
</div>

<!-- Modal visualizar anexo -->
<div id="modal-anexo" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
    aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h3 id="myModalLabel">Visualizar Anexo</h3>
    </div>
    <div class="modal-body">
        <div class="span12" id="div-visualizar-anexo" style="text-align: center">
            <div class='progress progress-info progress-striped active'>
                <div class='bar' style='width: 100%'></div>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button class="btn" data-dismiss="modal" aria-hidden="true">Fechar</button>
        <a href="" id-imagem="" class="btn btn-inverse" id="download">Download</a>
        <a href="" link="" class="btn btn-danger" id="excluir-anexo">Excluir Anexo</a>
    </div>
</div>

<!-- Modal cadastro anotações -->
<div id="modal-anotacao" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
    aria-hidden="true">
    <form action="#" method="POST" id="formAnotacao">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h3 id="myModalLabel">Adicionar Anotação</h3>
        </div>
        <div class="modal-body">
            <div class="span12" id="divFormAnotacoes" style="margin-left: 0"></div>
            <div class="span12" style="margin-left: 0">
                <label for="anotacao">Anotação</label>
                <textarea class="span12" name="anotacao" id="anotacao" cols="30" rows="3"></textarea>
                <input type="hidden" name="os_id" value="<?php echo $result->idOs; ?>">
            </div>
        </div>
        <div class="modal-footer" style="display:flex;justify-content: center">
            <button class="btn" data-dismiss="modal" aria-hidden="true" id="btn-close-anotacao">Fechar</button>
            <button class="btn btn-primary">Adicionar</button>
        </div>
    </form>
</div>

<!-- Modal desconto individual do item -->
<div id="modal-desconto-item" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="tituloDescontoItemOs" aria-hidden="true">
    <form id="formDescontoItemOs" action="#" method="POST" style="margin: 0;">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h3 id="tituloDescontoItemOs"><i class="bx bxs-discount"></i> Desconto no Item</h3>
        </div>
        <div class="modal-body" style="padding: 15px;">
            <input type="hidden" name="idOs" value="<?php echo (int) $result->idOs; ?>" />
            <input type="hidden" name="idItem" id="descItemIdOs" value="" />
            <input type="hidden" id="descItemTipoEntOs" value="produto" />
            <input type="hidden" id="descItemBrutoOs" value="0" />
            <p style="margin: 0 0 8px;"><strong>Item:</strong> <span id="descItemNomeOs">—</span></p>
            <p style="margin: 0 0 12px;"><strong>Valor bruto:</strong> <span id="descItemBrutoTextoOs">R$ 0,00</span></p>
            <div style="display: grid; grid-template-columns: 95px minmax(0, 1fr); gap: 10px; align-items: end; margin-bottom: 12px;">
                <div>
                    <label for="descItemSelectTipoOs" style="display:block;font-weight:600;font-size:12px;">Tipo</label>
                    <select id="descItemSelectTipoOs" name="tipoDescontoItem" style="width:100%;height:34px;margin:0;box-sizing:border-box;">
                        <option value="real">R$</option>
                        <option value="porcento">%</option>
                    </select>
                </div>
                <div>
                    <label for="descItemValorOs" style="display:block;font-weight:600;font-size:12px;">Valor do desconto</label>
                    <input type="text" id="descItemValorOs" name="descontoItem" placeholder="0,00" inputmode="decimal" style="width:100%;height:34px;margin:0;box-sizing:border-box;" />
                </div>
            </div>
            <div class="desc-item-preview-box">
                <strong>Novo sub-total:</strong> <span id="descItemPreviewOs">R$ 0,00</span>
            </div>
        </div>
        <div class="modal-footer" style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px;">
            <button type="button" class="btn btn-warning" id="btnRemoverDescontoItemOs">Remover desconto</button>
            <div style="display:flex;gap:6px;margin-left:auto;">
                <button type="button" class="btn" data-dismiss="modal" aria-hidden="true">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnSalvarDescontoItemOs">Aplicar</button>
            </div>
        </div>
    </form>
</div>

<!-- Modal custo individual do item -->
<div id="modal-custo-item" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="tituloCustoItemOs" aria-hidden="true">
    <form id="formCustoItemOs" action="#" method="POST" style="margin: 0;">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h3 id="tituloCustoItemOs"><i class="bx bx-dollar-circle"></i> Alterar Custo do Item</h3>
        </div>
        <div class="modal-body" style="padding: 15px;">
            <input type="hidden" name="idOs" value="<?php echo (int) $result->idOs; ?>" />
            <input type="hidden" name="idItem" id="custoItemIdOs" value="" />
            <input type="hidden" id="custoItemTipoEntOs" value="produto" />
            <input type="hidden" id="custoItemQtdOs" value="1" />
            <p style="margin: 0 0 8px;"><strong>Item:</strong> <span id="custoItemNomeOs">—</span></p>
            <p style="margin: 0 0 12px;"><strong>Quantidade:</strong> <span id="custoItemQtdTextoOs">1</span></p>
            <div style="margin-bottom: 12px;">
                <label for="custoItemValorOs" style="display:block;font-weight:600;font-size:12px;">Custo unitário</label>
                <input type="text" id="custoItemValorOs" name="custoItem" placeholder="0,00" inputmode="numeric" style="width:100%;height:34px;margin:0;box-sizing:border-box;" />
            </div>
            <div class="desc-item-preview-box">
                <strong>Custo total lançado:</strong> <span id="custoItemPreviewOs">R$ 0,00</span>
            </div>
        </div>
        <div class="modal-footer" style="display:flex;justify-content:flex-end;flex-wrap:wrap;gap:6px;">
            <button type="button" class="btn" data-dismiss="modal" aria-hidden="true">Cancelar</button>
            <button type="submit" class="btn btn-primary" id="btnSalvarCustoItemOs">Salvar custo</button>
        </div>
    </form>
</div>

<?php
$fat = [
    'tipo' => 'os',
    'id' => $result->idOs,
    'id_field' => 'os_id',
    'titulo' => 'Faturar OS Nº ' . $result->idOs,
    'descricao' => 'OS Nº ' . $result->idOs,
    'cliente' => html_entity_decode((string) ($result->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8'),
    'clientes_id' => $result->clientes_id,
    'total' => $totals + $total,
    'tipo_desconto' => $result->tipo_desconto,
    'desconto' => $result->desconto,
    'url_faturar' => site_url('os/faturar'),
    'url_dados' => site_url('os/dadosFaturamento/' . $result->idOs),
];
$this->load->view('faturamento/modal_faturar', ['fat' => $fat]);
?>

<script type="text/javascript">
    $("#quantidade").keyup(function () {
        this.value = this.value.replace(/[^0-9.]/g, '');
    });

    $("#quantidade_servico").keyup(function () {
        this.value = this.value.replace(/[^0-9.]/g, '');
    });

    $(document).ready(function () {

        if (window.MaposMoneyInput) {
            window.MaposMoneyInput.attach('#preco');
            window.MaposMoneyInput.attach('#preco_servico');
            window.MaposMoneyInput.attach('#desconto_produto', {
                isPercent: function () { return $('#tipo_desconto_produto').val() === 'porcento'; }
            });
            window.MaposMoneyInput.attach('#desconto_servico', {
                isPercent: function () { return $('#tipo_desconto_servico').val() === 'porcento'; }
            });
            window.MaposMoneyInput.attach('#descItemValorOs', {
                isPercent: function () { return $('#descItemSelectTipoOs').val() === 'porcento'; }
            });
            window.MaposMoneyInput.attach('#custoItemValorOs');
            $('#tipo_desconto_produto').on('change', function () {
                window.MaposMoneyInput.switchMode('#desconto_produto', $(this).val());
            });
            $('#tipo_desconto_servico').on('change', function () {
                window.MaposMoneyInput.switchMode('#desconto_servico', $(this).val());
            });
            $('#descItemSelectTipoOs').on('change', function () {
                window.MaposMoneyInput.switchMode('#descItemValorOs', $(this).val());
            });
        }

        $("#formwhatsapp").validate({
            rules: {
                descricao: {
                    required: true
                },
                cliente: {
                    required: true
                },
                valor: {
                    required: true
                },
                vencimento: {
                    required: true
                }

            },
            messages: {
                descricao: {
                    required: 'Campo Requerido.'
                },
                cliente: {
                    required: 'Campo Requerido.'
                },
                valor: {
                    required: 'Campo Requerido.'
                },
                vencimento: {
                    required: 'Campo Requerido.'
                }
            },
            submitHandler: function (form) {
                var dados = $(form).serialize();
                $('#btn-cancelar-faturar').trigger('click');
                $.ajax({
                    type: "POST",
                    url: "<?php echo base_url(); ?>index.php/os/faturar",
                    data: dados,
                    dataType: 'json',
                    success: function (data) {
                        if (data.result == true) {
                            window.location.href = data.redirect || "<?php echo site_url('os/gerenciar?focus_id=' . $result->idOs); ?>";
                        } else {
                            Swal.fire({
                                type: "error",
                                title: "Atenção",
                                text: "Ocorreu um erro ao tentar  OS."
                            });
                            $('#progress-fatura').hide();
                        }
                    }
                });

                return false;
            }
        });

        var selectedProdutoOsLabel = '';
        $("#produto").autocomplete({
            source: "<?php echo base_url(); ?>index.php/os/autoCompleteProduto",
            minLength: 2,
            select: function (event, ui) {
                $("#codDeBarra").val(ui.item.codbar);
                $("#idProduto").val(ui.item.id);
                $("#variacao_id").val(ui.item.variacao_id || '');
                $("#variacao_nome").val(ui.item.variacao_nome || '');
                $("#estoque").val(ui.item.estoque);
                $("#preco").val(window.MaposMoneyInput ? window.MaposMoneyInput.formatNumber(ui.item.preco) : ui.item.preco);
                selectedProdutoOsLabel = (ui.item.value || ui.item.label || '').trim();
                $("#quantidade").val(1);
                $("#quantidade").focus();
            }
        }).on('input', function () {
            if ($(this).val().trim() !== selectedProdutoOsLabel) {
                $("#idProduto").val('');
                $("#variacao_id").val('');
                $("#variacao_nome").val('');
            }
        });

        var selectedServicoOsLabel = '';
        $("#servico").autocomplete({
            source: "<?php echo base_url(); ?>index.php/os/autoCompleteServico",
            minLength: 2,
            select: function (event, ui) {
                $("#idServico").val(ui.item.id);
                $("#preco_servico").val(window.MaposMoneyInput ? window.MaposMoneyInput.formatNumber(ui.item.preco) : ui.item.preco);
                selectedServicoOsLabel = (ui.item.value || ui.item.label || '').trim();
                $("#quantidade_servico").val(1);
                $("#quantidade_servico").focus();
            }
        }).on('input', function () {
            if ($(this).val().trim() !== selectedServicoOsLabel) {
                $("#idServico").val('');
            }
        });


        var selectedClienteNameEdit = $("#cliente").val() ? $("#cliente").val().trim() : '';
        function sincronizarClienteOs(id, nome, confirmado) {
            var nomeLimpo = String(nome || '').trim();
            var nomeExibicao = nomeLimpo.split(' | Telefone:')[0].trim();
            var idNum = parseInt(id, 10) || 0;
            if (confirmado) {
                selectedClienteNameEdit = nomeLimpo;
            }
            if (window.MaposFaturarModal && typeof window.MaposFaturarModal.setCliente === 'function') {
                if (idNum > 0 || nomeExibicao !== '') {
                    window.MaposFaturarModal.setCliente(idNum, nomeExibicao, { fromPage: true });
                } else {
                    window.MaposFaturarModal.setCliente(0, '', { fromPage: false });
                }
            }
        }
        $(document).on('mapos:clienteCadastrado', function(e, cliente, target) {
            if (cliente && cliente.nome && target !== 'faturar') {
                sincronizarClienteOs(cliente.id || 0, cliente.nome, true);
            }
        });
        $("#cliente").autocomplete({
            source: "<?php echo base_url(); ?>index.php/os/autoCompleteCliente",
            minLength: 2,
            select: function (event, ui) {
                $("#clientes_id").val(ui.item.id);
                sincronizarClienteOs(ui.item.id, ui.item.value || ui.item.label || '', true);
            }
        }).on('input', function () {
            var val = ($(this).val() || '').trim();
            if (val !== selectedClienteNameEdit) {
                $("#clientes_id").val('');
                sincronizarClienteOs(0, val, false);
            }
        });
        $(document).on('fat:clienteAlterado', function (e, cli) {
            if (cli && cli.nome) {
                selectedClienteNameEdit = String(cli.nome).trim();
                $('#cliente').val(selectedClienteNameEdit);
                $('#clientes_id').val(cli.id || '');
            }
        });

        $("#tecnico").autocomplete({
            source: "<?php echo base_url(); ?>index.php/os/autoCompleteUsuario",
            minLength: 2,
            select: function (event, ui) {
                $("#usuarios_id").val(ui.item.id);
            }
        });

        $("#termoGarantia").autocomplete({
            source: "<?php echo base_url(); ?>index.php/os/autoCompleteTermoGarantia",
            minLength: 1,
            select: function (event, ui) {
                if (ui.item.id) {
                    $("#garantias_id").val(ui.item.id);
                }
            }
        });

        $('#termoGarantia').on('change', function () {
            if (!$(this).val() && $("#garantias_id").val()) {
                $("#garantias_id").val('');
                Swal.fire({
                    type: "success",
                    title: "Sucesso",
                    text: "Termo de garantia removido"
                });
            }
        });

        $("#formOs").validate({
            rules: {
                cliente: {
                    required: true
                },
                tecnico: {
                    required: true
                },
                dataInicial: {
                    required: true
                }
            },
            messages: {
                cliente: {
                    required: 'Campo Requerido.'
                },
                tecnico: {
                    required: 'Campo Requerido.'
                },
                dataInicial: {
                    required: 'Campo Requerido.'
                }
            },
            errorClass: "help-inline",
            errorElement: "span",
            highlight: function (element, errorClass, validClass) {
                $(element).parents('.control-group').addClass('error');
            },
            unhighlight: function (element, errorClass, validClass) {
                $(element).parents('.control-group').removeClass('error');
                $(element).parents('.control-group').addClass('success');
            }
        });

        $("#formProdutos").validate({
            rules: {
                preco: {
                    required: true
                },
                quantidade: {
                    required: true
                }
            },
            messages: {
                preco: {
                    required: 'Inserir o preço'
                },
                quantidade: {
                    required: 'Insira a quantidade'
                }
            },
            submitHandler: function (form) {
                var quantidade = parseInt($("#quantidade").val());
                var estoque = parseInt($("#estoque").val());

                <?php if (!$configuration['control_estoque']) {
                    echo 'estoque = 1000000';
                }
                ; ?>

                if (!$("#idProduto").val() && !$("#produto").val().trim()) {
                    Swal.fire({
                        type: "warning",
                        title: "Atenção",
                        text: "Selecione um produto na lista de sugestões."
                    });
                    return false;
                }
                if (estoque < quantidade) {
                    Swal.fire({
                        type: "error",
                        title: "Atenção",
                        text: "Você não possui estoque suficiente."
                    });
                } else {
                    var dados = $(form).serialize();
                    $("#divProdutos").html("<div class='progress progress-info progress-striped active'><div class='bar' style='width: 100%'></div></div>");
                    $.ajax({
                        type: "POST",
                        url: "<?php echo base_url(); ?>index.php/os/adicionarProduto",
                        data: dados,
                        dataType: 'json',
                        success: function (data) {
                            if (data.result == true) {
                                $("#divProdutos").load("<?php echo current_url(); ?> #divProdutos");
                                $("#idProduto").val('');
                                $("#quantidade").val('');
                                $("#preco").val('');
                                $("#desconto_produto").val('');
                                $("#tipo_desconto_produto").val('real');
                                $("#variacao_id").val('');
                                $("#variacao_nome").val('');
                                selectedProdutoOsLabel = '';
                                $("#produto").val('').focus();
                                if ($("#status").val() && $("#status").val().toLowerCase() === 'cancelado') {
                                    $("#status").val('Aberto');
                                }
                                if (window.showMaposToast) window.showMaposToast('Produto adicionado com sucesso!', 'success', 2000);
                            } else {
                                $("#divProdutos").load("<?php echo current_url(); ?> #divProdutos");
                                Swal.fire({
                                    type: "error",
                                    title: "Atenção",
                                    text: data.messages || "Ocorreu um erro ao tentar adicionar produto."
                                });
                            }
                        },
                        error: function (xhr) {
                            $("#divProdutos").load("<?php echo current_url(); ?> #divProdutos");
                            var errMsg = (xhr && xhr.responseJSON && xhr.responseJSON.messages)
                                ? xhr.responseJSON.messages
                                : "Ocorreu um erro ao tentar adicionar produto.";
                            Swal.fire({
                                type: "error",
                                title: "Atenção",
                                text: errMsg
                            });
                        }
                    });
                    return false;
                }
            }
        });

        $("#formServicos").validate({
            rules: {
                servico: {
                    required: true
                },
                preco: {
                    required: true
                },
                quantidade: {
                    required: true
                },
            },
            messages: {
                servico: {
                    required: 'Insira um serviço'
                },
                preco: {
                    required: 'Insira o preço'
                },
                quantidade: {
                    required: 'Insira a quantidade'
                },
            },
            submitHandler: function (form) {
                if (!$("#idServico").val() && !$("#servico").val().trim()) {
                    Swal.fire({
                        type: "warning",
                        title: "Atenção",
                        text: "Selecione um serviço na lista de sugestões."
                    });
                    return false;
                }
                var dados = $(form).serialize();

                $("#divServicos").html("<div class='progress progress-info progress-striped active'><div class='bar' style='width: 100%'></div></div>");
                $.ajax({
                    type: "POST",
                    url: "<?php echo base_url(); ?>index.php/os/adicionarServico",
                    data: dados,
                    dataType: 'json',
                    success: function (data) {
                        if (data.result == true) {
                            $("#divServicos").load("<?php echo current_url(); ?> #divServicos");
                            $("#idServico").val('');
                            selectedServicoOsLabel = '';
                            $("#quantidade_servico").val('');
                            $("#preco_servico").val('');
                            $("#desconto_servico").val('');
                            $("#tipo_desconto_servico").val('real');
                            $("#servico").val('').focus();
                            if ($("#status").val() && $("#status").val().toLowerCase() === 'cancelado') {
                                $("#status").val('Aberto');
                            }
                            if (window.showMaposToast) window.showMaposToast('Serviço adicionado com sucesso!', 'success', 2000);
                        } else {
                            $("#divServicos").load("<?php echo current_url(); ?> #divServicos");
                            Swal.fire({
                                type: "error",
                                title: "Atenção",
                                text: data.messages || "Ocorreu um erro ao tentar adicionar serviço."
                            });
                        }
                    },
                    error: function (xhr) {
                        $("#divServicos").load("<?php echo current_url(); ?> #divServicos");
                        var errMsg = (xhr && xhr.responseJSON && xhr.responseJSON.messages)
                            ? xhr.responseJSON.messages
                            : "Ocorreu um erro ao tentar adicionar serviço.";
                        Swal.fire({
                            type: "error",
                            title: "Atenção",
                            text: errMsg
                        });
                    }
                });
                return false;
            }
        });

        $("#formAnotacao").validate({
            rules: {
                anotacao: {
                    required: true
                }
            },
            messages: {
                anotacao: {
                    required: 'Insira a anotação'
                }
            },
            submitHandler: function (form) {
                var dados = $(form).serialize();
                $("#divFormAnotacoes").html("<div class='progress progress-info progress-striped active'><div class='bar' style='width: 100%'></div></div>");

                $.ajax({
                    type: "POST",
                    url: "<?php echo base_url(); ?>index.php/os/adicionarAnotacao",
                    data: dados,
                    dataType: 'json',
                    success: function (data) {
                        if (data.result == true) {
                            $("#divAnotacoes").load("<?php echo current_url(); ?> #divAnotacoes");
                            $("#anotacao").val('');
                            $('#btn-close-anotacao').trigger('click');
                            $("#divFormAnotacoes").html('');
                            if (window.showMaposToast) window.showMaposToast('Anotação adicionada com sucesso!', 'success', 2000);
                        } else {
                            Swal.fire({
                                type: "error",
                                title: "Atenção",
                                text: "Ocorreu um erro ao tentar adicionar anotação."
                            });
                        }
                    }
                });
                return false;
            }
        });

        $("#formAnexos").validate({
            submitHandler: function (form) {
                //var dados = $( form ).serialize();
                var dados = new FormData(form);
                $("#form-anexos").hide('1000');
                $("#divAnexos").html("<div class='progress progress-info progress-striped active'><div class='bar' style='width: 100%'></div></div>");
                $.ajax({
                    type: "POST",
                    url: "<?php echo base_url(); ?>index.php/os/anexar",
                    data: dados,
                    mimeType: "multipart/form-data",
                    contentType: false,
                    cache: false,
                    processData: false,
                    dataType: 'json',
                    success: function (data) {
                        if (data.result == true) {
                            $("#divAnexos").load("<?php echo current_url(); ?> #divAnexos");
                            $("#userfile").val('');
                            if (window.showMaposToast) window.showMaposToast('Anexo adicionado com sucesso!', 'success', 2000);
                        } else {
                            $("#divAnexos").html('<div class="alert fade in"><button type="button" class="close" data-dismiss="alert">×</button><strong>Atenção!</strong> ' + data.mensagem + '</div>');
                        }
                    },
                    error: function () {
                        $("#divAnexos").html('<div class="alert alert-danger fade in"><button type="button" class="close" data-dismiss="alert">×</button><strong>Atenção!</strong> Ocorreu um erro. Verifique se você anexou o(s) arquivo(s).</div>');
                    }
                });
                $("#form-anexos").show('1000');
                return false;
            }
        });

        $(document).on('click', 'a', function (event) {
            var idProduto = $(this).attr('idAcao');
            var quantidade = $(this).attr('quantAcao');
            var produto = $(this).attr('prodAcao');
            var idOS = "<?php echo $result->idOs ?>"
            if ((idProduto % 1) == 0) {
                $("#divProdutos").html("<div class='progress progress-info progress-striped active'><div class='bar' style='width: 100%'></div></div>");
                $.ajax({
                    type: "POST",
                    url: "<?php echo base_url(); ?>index.php/os/excluirProduto",
                    data: "idProduto=" + idProduto + "&quantidade=" + quantidade + "&produto=" + produto + "&idOs=" + idOS,
                    dataType: 'json',
                    success: function (data) {
                        if (data.result == true) {
                            $("#divProdutos").load("<?php echo current_url(); ?> #divProdutos");
                            if ($("#status").val() && $("#status").val().toLowerCase() === 'cancelado') {
                                $("#status").val('Aberto');
                            }
                            if (window.showMaposToast) window.showMaposToast('Produto removido com sucesso!', 'success', 2000);
                        } else {
                            Swal.fire({
                                type: "error",
                                title: "Atenção",
                                text: "Ocorreu um erro ao tentar excluir produto."
                            });
                        }
                    }
                });
                return false;
            }

        });

        $(document).on('click', '.servico', function (event) {
            var idServico = $(this).attr('idAcao');
            var idOS = "<?php echo $result->idOs ?>"
            if ((idServico % 1) == 0) {
                $("#divServicos").html("<div class='progress progress-info progress-striped active'><div class='bar' style='width: 100%'></div></div>");
                $.ajax({
                    type: "POST",
                    url: "<?php echo base_url(); ?>index.php/os/excluirServico",
                    data: "idServico=" + idServico + "&idOs=" + idOS,
                    dataType: 'json',
                    success: function (data) {
                        if (data.result == true) {
                            $("#divServicos").load("<?php echo current_url(); ?> #divServicos");
                            if ($("#status").val() && $("#status").val().toLowerCase() === 'cancelado') {
                                $("#status").val('Aberto');
                            }
                            if (window.showMaposToast) window.showMaposToast('Serviço removido com sucesso!', 'success', 2000);
                        } else {
                            Swal.fire({
                                type: "error",
                                title: "Atenção",
                                text: "Ocorreu um erro ao tentar excluir serviço."
                            });
                        }
                    }
                });
                return false;
            }
        });

        function parseDescontoItemNumOs(str) {
            var s = String(str || '').trim().replace(/\s+/g, '');
            if (!s) return 0;
            if (s.indexOf(',') !== -1 && s.indexOf('.') !== -1) {
                if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
                    s = s.replace(/\./g, '').replace(',', '.');
                } else {
                    s = s.replace(/,/g, '');
                }
            } else if (s.indexOf(',') !== -1) {
                s = s.replace(',', '.');
            }
            var n = parseFloat(s);
            return isNaN(n) || n < 0 ? NaN : n;
        }

        function formatBRLOs(num) {
            return 'R$ ' + Number(num || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function atualizarPreviewDescontoItemOs() {
            var bruto = parseFloat($('#descItemBrutoOs').val()) || 0;
            var tipo = $('#descItemSelectTipoOs').val();
            var val = parseDescontoItemNumOs($('#descItemValorOs').val());
            if (isNaN(val)) {
                $('#descItemPreviewOs').text('Valor inválido');
                return;
            }
            var descReais = tipo === 'porcento' ? (bruto * Math.min(100, val) / 100) : Math.min(bruto, val);
            var novoSub = Math.max(0, bruto - descReais);
            $('#descItemPreviewOs').text(formatBRLOs(novoSub));
        }

        $(document).on('click', '.editar-desconto-item', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if ($('#modal-desconto-item').parent()[0] !== document.body) {
                $('#modal-desconto-item').appendTo('body');
            }
            var btn = $(this);
            var tipoEnt = btn.data('tipo');
            var idItem = btn.data('id');
            var nome = btn.data('nome') || 'Item';
            var bruto = parseFloat(btn.data('bruto')) || 0;
            var descAtual = parseFloat(btn.data('desconto')) || 0;
            var tipoDesc = btn.data('tipo-desconto') === 'porcento' ? 'porcento' : 'real';

            $('#descItemTipoEntOs').val(tipoEnt);
            $('#descItemIdOs').val(idItem);
            $('#descItemBrutoOs').val(bruto.toFixed(2));
            $('#descItemNomeOs').text(nome);
            $('#descItemBrutoTextoOs').text(formatBRLOs(bruto));
            $('#descItemSelectTipoOs').val(tipoDesc);
            if (window.MaposMoneyInput) {
                $('#descItemValorOs').val(descAtual > 0 ? (tipoDesc === 'porcento' ? window.MaposMoneyInput.formatPercentTrimmed(descAtual) : window.MaposMoneyInput.formatNumber(descAtual)) : '');
                $('#descItemValorOs').attr('inputmode', tipoDesc === 'porcento' ? 'decimal' : 'numeric').attr('placeholder', tipoDesc === 'porcento' ? '0' : '0,00');
            } else {
                $('#descItemValorOs').val(descAtual > 0 ? String(descAtual).replace('.', ',') : '');
            }
            atualizarPreviewDescontoItemOs();
            $('#modal-desconto-item').modal('show');
            setTimeout(function () { $('#descItemValorOs').focus(); }, 200);
        });

        $('#modal-desconto-item').on('show shown', function () {
            $('html, body').addClass('os-desc-modal-lock');
        }).on('hidden', function () {
            if ($('.modal.in').not('#modal-desconto-item').length === 0) {
                $('html, body').removeClass('os-desc-modal-lock');
            }
        });

        $('#descItemValorOs, #descItemSelectTipoOs').on('input change', atualizarPreviewDescontoItemOs);

        function enviarDescontoItemOs(valorOverride) {
            var tipoEnt = $('#descItemTipoEntOs').val();
            var endpoint = tipoEnt === 'servico'
                ? "<?php echo site_url('os/descontoServico'); ?>"
                : "<?php echo site_url('os/descontoProduto'); ?>";
            var payload = {
                idOs: "<?php echo (int) $result->idOs; ?>",
                idItem: $('#descItemIdOs').val(),
                tipoDescontoItem: $('#descItemSelectTipoOs').val(),
                descontoItem: typeof valorOverride !== 'undefined' ? valorOverride : $('#descItemValorOs').val()
            };

            $.ajax({
                type: 'POST',
                url: endpoint,
                data: payload,
                dataType: 'json',
                success: function (res) {
                    if (res && res.result) {
                        $('#modal-desconto-item').modal('hide');
                        if (tipoEnt === 'servico') {
                            $("#divServicos").load("<?php echo current_url(); ?> #divServicos");
                        } else {
                            $("#divProdutos").load("<?php echo current_url(); ?> #divProdutos");
                        }
                        if (window.showMaposToast) window.showMaposToast(res.messages || 'Desconto atualizado!', 'success', 2000);
                    } else {
                        Swal.fire({
                            type: 'error',
                            title: 'Atenção',
                            text: (res && res.messages) ? res.messages : 'Erro ao atualizar desconto do item.'
                        });
                    }
                },
                error: function () {
                    Swal.fire({
                        type: 'error',
                        title: 'Atenção',
                        text: 'Erro ao comunicar com o servidor.'
                    });
                }
            });
        }

        $('#formDescontoItemOs').on('submit', function (e) {
            e.preventDefault();
            enviarDescontoItemOs();
        });

        $('#btnRemoverDescontoItemOs').on('click', function () {
            enviarDescontoItemOs('0');
        });

        function atualizarPreviewCustoItemOs() {
            var qtd = parseFloat($('#custoItemQtdOs').val()) || 1;
            var custo = parseDescontoItemNumOs($('#custoItemValorOs').val());
            if (isNaN(custo)) {
                $('#custoItemPreviewOs').text('Valor inválido');
                return;
            }
            $('#custoItemPreviewOs').text(formatBRLOs(custo * qtd));
        }

        $(document).on('click', '.editar-custo-item', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if ($('#modal-custo-item').parent()[0] !== document.body) {
                $('#modal-custo-item').appendTo('body');
            }
            var btn = $(this);
            var tipoEnt = btn.data('tipo') === 'servico' ? 'servico' : 'produto';
            var idItem = btn.data('id');
            var nome = btn.data('nome') || 'Item';
            var qtd = parseFloat(btn.data('qtd')) || 1;
            var custoAtual = parseFloat(btn.data('custo')) || 0;

            $('#custoItemTipoEntOs').val(tipoEnt);
            $('#custoItemIdOs').val(idItem);
            $('#custoItemQtdOs').val(qtd);
            $('#custoItemNomeOs').text(nome);
            $('#custoItemQtdTextoOs').text(String(qtd).replace('.', ','));
            $('#tituloCustoItemOs').html('<i class="bx bx-dollar-circle"></i> Alterar Custo do ' + (tipoEnt === 'servico' ? 'Serviço' : 'Produto'));
            if (window.MaposMoneyInput) {
                $('#custoItemValorOs').val(custoAtual > 0 ? window.MaposMoneyInput.formatNumber(custoAtual) : '0,00');
            } else {
                $('#custoItemValorOs').val(custoAtual.toFixed(2).replace('.', ','));
            }
            atualizarPreviewCustoItemOs();
            $('#modal-custo-item').modal('show');
            setTimeout(function () { $('#custoItemValorOs').focus().select(); }, 200);
        });

        $('#modal-custo-item').on('show shown', function () {
            $('html, body').addClass('os-desc-modal-lock');
        }).on('hidden', function () {
            if ($('.modal.in').not('#modal-custo-item').length === 0) {
                $('html, body').removeClass('os-desc-modal-lock');
            }
        });

        $('#custoItemValorOs').on('input change', atualizarPreviewCustoItemOs);

        $('#formCustoItemOs').on('submit', function (e) {
            e.preventDefault();
            var tipoEnt = $('#custoItemTipoEntOs').val();
            var endpoint = tipoEnt === 'servico'
                ? "<?php echo site_url('os/custoServico'); ?>"
                : "<?php echo site_url('os/custoProduto'); ?>";
            var btnSalvar = $('#btnSalvarCustoItemOs');
            btnSalvar.prop('disabled', true);
            $.ajax({
                type: 'POST',
                url: endpoint,
                data: {
                    idOs: "<?php echo (int) $result->idOs; ?>",
                    idItem: $('#custoItemIdOs').val(),
                    custoItem: $('#custoItemValorOs').val()
                },
                dataType: 'json',
                success: function (res) {
                    if (res && res.result) {
                        $('#modal-custo-item').modal('hide');
                        if (tipoEnt === 'servico') {
                            $("#divServicos").load("<?php echo current_url(); ?> #divServicos");
                        } else {
                            $("#divProdutos").load("<?php echo current_url(); ?> #divProdutos");
                        }
                        if (window.showMaposToast) window.showMaposToast(res.messages || 'Custo atualizado!', 'success', 2200);
                    } else {
                        Swal.fire({
                            type: 'error',
                            title: 'Atenção',
                            text: (res && res.messages) ? res.messages : 'Erro ao atualizar custo do item.'
                        });
                    }
                },
                error: function () {
                    Swal.fire({
                        type: 'error',
                        title: 'Atenção',
                        text: 'Erro ao comunicar com o servidor.'
                    });
                },
                complete: function () {
                    btnSalvar.prop('disabled', false);
                }
            });
        });

        $(document).on('click', '.anexo', function (event) {
            event.preventDefault();
            var link = $(this).attr('link');
            var id = $(this).attr('imagem');
            var url = '<?php echo base_url(); ?>index.php/os/excluirAnexo/';
            $("#div-visualizar-anexo").html('<img src="' + link + '" alt="">');
            $("#excluir-anexo").attr('link', url + id);

            $("#download").attr('href', "<?php echo base_url(); ?>index.php/os/downloadanexo/" + id);

        });

        $(document).on('click', '#excluir-anexo', function (event) {
            event.preventDefault();
            var link = $(this).attr('link');
            var idOS = "<?php echo $result->idOs ?>"
            $('#modal-anexo').modal('hide');
            $("#divAnexos").html("<div class='progress progress-info progress-striped active'><div class='bar' style='width: 100%'></div></div>");

            $.ajax({
                type: "POST",
                url: link,
                dataType: 'json',
                data: "idOs=" + idOS,
                success: function (data) {
                    if (data.result == true) {
                        $("#divAnexos").load("<?php echo current_url(); ?> #divAnexos");
                        if (window.showMaposToast) window.showMaposToast('Anexo excluído com sucesso!', 'success', 2000);
                    } else {
                        Swal.fire({
                            type: "error",
                            title: "Atenção",
                            text: data.mensagem
                        });
                    }
                }
            });
        });

        $(document).on('click', '.anotacao', function (event) {
            var idAnotacao = $(this).attr('idAcao');
            var idOS = "<?php echo $result->idOs ?>"
            if ((idAnotacao % 1) == 0) {
                $("#divAnotacoes").html("<div class='progress progress-info progress-striped active'><div class='bar' style='width: 100%'></div></div>");
                $.ajax({
                    type: "POST",
                    url: "<?php echo base_url(); ?>index.php/os/excluirAnotacao",
                    data: "idAnotacao=" + idAnotacao + "&idOs=" + idOS,
                    dataType: 'json',
                    success: function (data) {
                        if (data.result == true) {
                            $("#divAnotacoes").load("<?php echo current_url(); ?> #divAnotacoes");
                            if (window.showMaposToast) window.showMaposToast('Anotação excluída com sucesso!', 'success', 2000);
                        } else {
                            Swal.fire({
                                type: "error",
                                title: "Atenção",
                                text: "Ocorreu um erro ao tentar excluir Anotação."
                            });
                        }
                    }
                });
                return false;
            }
        });

        $(".datepicker").datepicker({
            dateFormat: 'dd/mm/yy'
        });

        $('.editor').trumbowyg({
            lang: 'pt_br',
            semantic: { 'strikethrough': 's', }
        });

        var forceChecklistTab = <?php echo ($this->session->flashdata('active_tab') === 'tabChecklist' || $this->input->get('tab') === 'checklist') ? 'true' : 'false'; ?>;
        if (forceChecklistTab || window.location.hash === '#tabChecklist' || window.__initialHash === '#tabChecklist') {
            $('a[href="#tabChecklist"]').tab('show');
        }

        $(document).on('click', '.chk-os-pass-toggle', function () {
            var $wrap = $(this).closest('.chk-os-secret-pill');
            var $val = $wrap.find('.chk-os-pass-val');
            var revealed = $val.attr('data-revealed') === '1';
            $val.text(revealed ? '••••••' : ($val.attr('data-pass') || ''));
            $val.attr('data-revealed', revealed ? '0' : '1');
            $(this).find('i').toggleClass('bx-show', revealed).toggleClass('bx-hide', !revealed);
        });

        $(document).on('click', '.chk-os-pass-copy', function () {
            var $btn = $(this);
            var $wrap = $btn.closest('.chk-os-secret-pill');
            var pass = $wrap.find('.chk-os-pass-val').attr('data-pass') || '';
            if (!pass) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(pass).catch(function () {});
            } else {
                var tmp = document.createElement('input');
                tmp.value = pass;
                document.body.appendChild(tmp);
                tmp.select();
                document.execCommand('copy');
                document.body.removeChild(tmp);
            }
            var $icon = $btn.find('i');
            $icon.removeClass('bx-copy').addClass('bx-check');
            setTimeout(function () {
                $icon.removeClass('bx-check').addClass('bx-copy');
            }, 1400);
        });

        $(document).on('click', '.chk-os-pattern-btn', function () {
            var src = $(this).attr('data-pattern') || '';
            if (!src) return;
            var $modal = $('#modal-chk-pattern');
            if ($modal.parent()[0] !== document.body) {
                $modal.appendTo(document.body);
            }
            $('#modal-chk-pattern-img').attr('src', src);
            $modal.modal('show');
        });

        var forceAgendamentoTab = <?php echo ($this->session->flashdata('active_tab') === 'tabAgendamento' || $this->input->get('tab') === 'agendamento') ? 'true' : 'false'; ?>;
        if (forceAgendamentoTab || window.location.hash === '#tabAgendamento' || window.__initialHash === '#tabAgendamento') {
            $('a[href="#tabAgendamento"]').tab('show');
        }

        <?php if ((int) $result->faturado === 1 && strtolower((string) $result->status) !== 'cancelado') : ?>
        var cancelamentoOsConfirmado = false;
        $('#formOs').on('submit', function (e) {
            if (cancelamentoOsConfirmado) {
                return true;
            }
            var statusSel = String($('#status').val() || '').toLowerCase();
            if (statusSel === 'cancelado' && window.MaposCancelarPagoModal) {
                e.preventDefault();
                var formEl = this;
                window.MaposCancelarPagoModal.verificarEAbrir({
                    urlDados: "<?php echo site_url('os/dadosCancelamento/' . (int) $result->idOs); ?>",
                    docLabel: "O.S. Nº <?php echo (int) $result->idOs; ?>",
                    onSimples: function () {
                        cancelamentoOsConfirmado = true;
                        formEl.submit();
                    },
                    onConfirmar: function (decisao) {
                        $('#cancelamentoDestinoOs').val(decisao.destino || 'devolucao');
                        $('#cancelamentoAbaterOs').val(decisao.abater_debitos ? '1' : '0');
                        cancelamentoOsConfirmado = true;
                        formEl.submit();
                    }
                });
                return false;
            }
        });
        <?php endif; ?>

        $(document).on('click', '.btn-ocorrencia-item', function () {
            if (!window.MaposOcorrenciaItem) return;
            window.MaposOcorrenciaItem.abrir({
                origem: 'os',
                itemId: parseInt($(this).attr('data-item-id'), 10) || 0,
                produtoId: parseInt($(this).attr('data-produto-id'), 10) || 0,
                onSuccess: function () {
                    window.location.reload();
                }
            });
        });

        var autoOpenFaturar = <?php echo ($this->input->get('faturar') == '1' && (int) $result->faturado === 0) ? 'true' : 'false'; ?>;
        if (autoOpenFaturar) {
            setTimeout(function () {
                $('#modal-faturar').modal('show');
            }, 150);
        }
    });
</script>
<?php $this->load->view('produtos/partials/modal_ocorrencia_item'); ?>
