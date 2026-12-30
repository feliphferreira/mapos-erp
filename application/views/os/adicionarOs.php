<link rel="stylesheet" href="<?php echo base_url(); ?>assets/js/jquery-ui/css/smoothness/jquery-ui-1.9.2.custom.css" />
<script type="text/javascript" src="<?php echo base_url() ?>assets/js/jquery-ui/js/jquery-ui-1.9.2.custom.js"></script>
<script type="text/javascript" src="<?php echo base_url() ?>assets/js/jquery.validate.js"></script>

<link rel="stylesheet" href="<?php echo base_url() ?>assets/trumbowyg/ui/trumbowyg.css">
<script type="text/javascript" src="<?php echo base_url() ?>assets/trumbowyg/trumbowyg.js"></script>
<script type="text/javascript" src="<?php echo base_url() ?>assets/trumbowyg/langs/pt_br.js"></script>

<link rel="stylesheet" href="<?php echo base_url(); ?>assets/css/custom.css?v=2" />
<style>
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

    .os-form-detalhes .trumbowyg-box,
    .os-form-detalhes .trumbowyg-editor,
    #divProdutosServicos,
    .widget-box {
        max-width: 100%;
        min-width: 0;
        box-sizing: border-box;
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
</style>

<div class="row-fluid" style="margin-top:0">
    <div class="span12">
        <div class="widget-box">
            <div class="widget-title">
                <h5>Cadastro de OS</h5>
            </div>
            <div class="widget-content nopadding">
                <div class="span12" id="divProdutosServicos" style="margin-left: 0; float: none;">

                    <ul class="nav nav-tabs">
                        <li class="active" id="tabDetalhes"><a href="#tab1" data-toggle="tab">Detalhes da OS</a></li>
                        <li id="tabAgendamentoNav"><a href="#tabAgendamento" data-toggle="tab"><i class="bx bx-time-five"></i> Agendamento <span class="os-tab-ag-dot" id="osTabAgDot" title="Agendamento configurado" style="<?= ! empty($agendar_prefill['ativo']) ? '' : 'display:none;'; ?>"></span></a></li>
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane active" id="tab1">
                            <div id="divCadastrarOs" class="os-form-detalhes">
                                <?php if ($custom_error == true) { ?>
                                    <div class="alert alert-danger" id="divInfo" style="margin-bottom: 14px;">Dados incompletos, verifique os campos com asterisco ou se selecionou corretamente cliente, responsável e garantia.<br />Ou se tem um cliente e um termo de garantia cadastrado.</div>
                                <?php
                                } ?>
                                <form action="<?php echo current_url(); ?>" method="post" id="formOs" style="margin: 0;">
                                    <input type="hidden" name="agendamento_ativo" id="osHidAgendamentoAtivo" value="<?= ! empty($agendar_prefill['ativo']) ? '1' : '0'; ?>" />
                                    <input type="hidden" name="agendamento_data_inicio" id="osHidAgendamentoDataIni" value="<?= htmlspecialchars($agendar_prefill['data'] ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8'); ?>" />
                                    <input type="hidden" name="agendamento_hora_inicio" id="osHidAgendamentoHoraIni" value="<?= htmlspecialchars($agendar_prefill['hora_inicio'] ?? '09:00', ENT_QUOTES, 'UTF-8'); ?>" />
                                    <input type="hidden" name="agendamento_data_fim" id="osHidAgendamentoDataFim" value="<?= htmlspecialchars($agendar_prefill['data'] ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8'); ?>" />
                                    <input type="hidden" name="agendamento_hora_fim" id="osHidAgendamentoHoraFim" value="<?= htmlspecialchars($agendar_prefill['hora_fim'] ?? '10:00', ENT_QUOTES, 'UTF-8'); ?>" />
                                    <input type="hidden" name="agendamento_obs" id="osHidAgendamentoObs" value="" />

                                    <div class="os-grid-2">
                                        <div class="os-field">
                                            <div class="os-label-row">
                                                <label for="cliente">Cliente</label>
                                                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'aCliente')) : ?>
                                                    <button type="button" class="btn-novo-cliente-inline js-open-cadastro-rapido-cliente"><i class="bx bx-user-plus"></i> Novo cliente</button>
                                                <?php endif; ?>
                                            </div>
                                            <input id="cliente" type="text" name="cliente" value="" placeholder="Consumidor Final" onfocus="this.placeholder=''" onblur="this.placeholder='Consumidor Final'"/>
                                            <input id="clientes_id" type="hidden" name="clientes_id" value="" />
                                        </div>
                                        <div class="os-field">
                                            <label for="tecnico">Técnico / Responsável<span class="required">*</span></label>
                                            <input id="tecnico" type="text" name="tecnico" value="<?= $this->session->userdata('nome_admin'); ?>" />
                                            <input id="usuarios_id" type="hidden" name="usuarios_id" value="<?= $this->session->userdata('id_admin'); ?>" />
                                        </div>
                                    </div>

                                    <div class="os-grid-3">
                                        <div class="os-field">
                                            <label for="status">Status<span class="required">*</span></label>
                                            <?php $statusAtivosAddOs = $configuration['os_status_list_array'] ?? MY_Controller::getTodosStatusSistema(); ?>
                                            <select name="status" id="status">
                                                <?php foreach ($statusAtivosAddOs as $stOpt) : ?>
                                                    <option value="<?= htmlspecialchars($stOpt, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($stOpt, ENT_QUOTES, 'UTF-8'); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="os-field">
                                            <label for="dataInicial">Data Inicial<span class="required">*</span></label>
                                            <input id="dataInicial" autocomplete="off" class="datepicker" type="text" name="dataInicial" value="<?php echo date('d/m/Y'); ?>" />
                                        </div>
                                        <div class="os-field">
                                            <label for="dataFinal">Data Final<span class="required">*</span></label>
                                            <input id="dataFinal" autocomplete="off" class="datepicker" type="text" name="dataFinal" value="" />
                                        </div>
                                    </div>

                                    <div class="os-grid-3">
                                        <div class="os-field">
                                            <label for="modelo_aparelho">Modelo do Aparelho</label>
                                            <input id="modelo_aparelho" type="text" name="modelo_aparelho" maxlength="255" placeholder="Ex: iPhone 13, Galaxy A54..." value="" />
                                        </div>
                                        <div class="os-field">
                                            <label for="garantia">Garantia (dias)</label>
                                            <input id="garantia" type="number" placeholder="Status s/g inserir nº/0" min="0" max="9999" name="garantia" value="" />
                                            <?php echo form_error('garantia'); ?>
                                        </div>
                                        <div class="os-field">
                                            <label for="termoGarantia">Termo Garantia</label>
                                            <input id="termoGarantia" type="text" name="termoGarantia" value="" />
                                            <input id="garantias_id" type="hidden" name="garantias_id" value="" />
                                        </div>
                                    </div>

                                    <?php if (! empty($vendedores_ativos)) : ?>
                                    <div class="os-grid-3" style="grid-template-columns: minmax(0, 1fr);">
                                        <div class="os-field">
                                            <label for="vendedores_id">Vendedor Comissionado</label>
                                            <select name="vendedores_id" id="vendedores_id">
                                                <option value="0">Sem vendedor</option>
                                                <?php foreach ($vendedores_ativos as $vend) : ?>
                                                    <option value="<?= (int) $vend->id ?>" <?= (int) ($vendedor_padrao_id ?? 0) === (int) $vend->id ? 'selected' : '' ?>>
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
                                        'doc' => null,
                                        'resumo_comissao' => [],
                                        'permitir_ajuste_comissao' => ! empty($permitir_ajuste_comissao),
                                        'abater_lucro_comissao' => ! isset($abater_lucro_comissao) || ! empty($abater_lucro_comissao),
                                    ]); ?>

                                    <div class="os-editors-grid">
                                        <div class="os-editor-card">
                                            <label for="descricaoProduto">
                                                <h4>Descrição Produto/Serviço</h4>
                                            </label>
                                            <textarea class="span12 editor" name="descricaoProduto" id="descricaoProduto" cols="30" rows="5"></textarea>
                                        </div>
                                        <div class="os-editor-card">
                                            <label for="defeito">
                                                <h4>Defeito</h4>
                                            </label>
                                            <textarea class="span12 editor" name="defeito" id="defeito" cols="30" rows="5"></textarea>
                                        </div>
                                        <div class="os-editor-card">
                                            <label for="observacoes">
                                                <h4>Observações</h4>
                                            </label>
                                            <textarea class="span12 editor" name="observacoes" id="observacoes" cols="30" rows="5"></textarea>
                                        </div>
                                        <div class="os-editor-card">
                                            <label for="laudoTecnico">
                                                <h4>Laudo Técnico</h4>
                                            </label>
                                            <textarea class="span12 editor" name="laudoTecnico" id="laudoTecnico" cols="30" rows="5"></textarea>
                                        </div>
                                    </div>

                                    <div class="os-form-actions">
                                        <button class="button btn btn-success" id="btnContinuar">
                                            <span class="button__icon"><i class='bx bx-chevrons-right'></i></span><span class="button__text2">Continuar</span>
                                        </button>
                                        <a href="<?php echo base_url() ?>index.php/os" class="button btn btn-mini btn-warning">
                                            <span class="button__icon"><i class="bx bx-undo"></i></span><span class="button__text2">Voltar</span>
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <div class="tab-pane" id="tabAgendamento">
                            <?php $this->load->view('os/partials/tab_agendamento'); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $this->load->view('clientes/partials/modal_cadastro_rapido'); ?>
<script type="text/javascript">
    $(document).ready(function() {
        var selectedClienteName = '';
        $(document).on('mapos:clienteCadastrado', function(e, cliente) {
            if (cliente && cliente.nome) {
                selectedClienteName = String(cliente.nome).trim();
            }
        });
        $("#cliente").autocomplete({
            source: "<?php echo base_url(); ?>index.php/os/autoCompleteCliente",
            minLength: 1,
            select: function(event, ui) {
                $("#clientes_id").val(ui.item.id);
                selectedClienteName = (ui.item.value || '').trim();
            }
        }).on('input', function() {
            if ($(this).val().trim() !== selectedClienteName) {
                $("#clientes_id").val('');
            }
        });
        $("#tecnico").autocomplete({
            source: "<?php echo base_url(); ?>index.php/os/autoCompleteUsuario",
            minLength: 1,
            select: function(event, ui) {
                $("#usuarios_id").val(ui.item.id);
            }
        });
        $("#termoGarantia").autocomplete({
            source: "<?php echo base_url(); ?>index.php/os/autoCompleteTermoGarantia",
            minLength: 1,
            select: function(event, ui) {
                $("#garantias_id").val(ui.item.id);
            }
        });

        $("#formOs").validate({
            rules: {
                tecnico: {
                    required: true
                },
                dataInicial: {
                    required: true
                },
                dataFinal: {
                    required: true
                }

            },
            messages: {
                tecnico: {
                    required: 'Campo Requerido.'
                },
                dataInicial: {
                    required: 'Campo Requerido.'
                },
                dataFinal: {
                    required: 'Campo Requerido.'
                }
            },
            errorClass: "help-inline",
            errorElement: "span",
            highlight: function(element, errorClass, validClass) {
                $(element).parents('.control-group').addClass('error');
            },
            unhighlight: function(element, errorClass, validClass) {
                $(element).parents('.control-group').removeClass('error');
                $(element).parents('.control-group').addClass('success');
            }
        });
        $(".datepicker").datepicker({
            dateFormat: 'dd/mm/yy'
        });
        $('.editor').trumbowyg({
            lang: 'pt_br',
            semantic: { 'strikethrough': 's', }
        });
    });
</script>
