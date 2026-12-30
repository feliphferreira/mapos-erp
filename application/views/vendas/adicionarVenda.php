<?php
$consumidorFinal = $consumidorFinal ?? ['id' => 0, 'nome' => 'Consumidor Final'];
?>
<link rel="stylesheet" href="<?php echo base_url(); ?>assets/js/jquery-ui/css/smoothness/jquery-ui-1.9.2.custom.css" />
<script type="text/javascript" src="<?php echo base_url() ?>assets/js/jquery-ui/js/jquery-ui-1.9.2.custom.js"></script>
<script type="text/javascript" src="<?php echo base_url() ?>assets/js/jquery.validate.js"></script>
<script src="<?php echo base_url() ?>assets/js/sweetalert2.all.min.js"></script>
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

    .venda-form-grid-wrap,
    .venda-form-grid-wrap *,
    .venda-form-grid-wrap *::before,
    .venda-form-grid-wrap *::after,
    .venda-item-add-box,
    .venda-item-add-box *,
    .venda-item-add-box *::before,
    .venda-item-add-box *::after {
        box-sizing: border-box;
    }

    .venda-form-grid-wrap {
        padding: 16px 18px 18px;
        width: 100%;
    }

    .venda-top-grid {
        display: grid;
        grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.4fr) minmax(0, 1.4fr) minmax(0, 1fr) minmax(0, 0.8fr);
        gap: 12px;
        margin-bottom: 14px;
        align-items: start;
    }

    .venda-editors-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 14px;
    }

    .venda-field {
        min-width: 0;
        width: 100%;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
    }

    .venda-field label {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        margin-bottom: 5px;
    }

    .venda-field input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]),
    .venda-field select {
        width: 100% !important;
        max-width: 100%;
        min-width: 0;
        height: 36px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
    }

    .venda-form-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 10px;
        padding-top: 12px;
        border-top: 1px solid rgba(148, 163, 184, 0.25);
    }

    .venda-form-actions .button.btn {
        margin: 0 !important;
    }

    .venda-resumo-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px 14px;
        padding: 9px 14px;
        margin: 10px 12px 0;
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, 0.35);
        background: rgba(248, 250, 252, 0.85);
        font-size: 13px;
    }
    .venda-resumo-info {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px 14px;
    }
    .venda-resumo-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .venda-resumo-link-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 6px;
        border: 1px solid rgba(37, 99, 235, 0.35);
        background: rgba(37, 99, 235, 0.08);
        color: #1d4ed8;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
    }
    .venda-resumo-link-btn:hover {
        background: rgba(37, 99, 235, 0.16);
        color: #1e40af;
        text-decoration: none;
    }

    .venda-item-form-grid {
        display: grid;
        grid-template-columns: minmax(0, 2.3fr) minmax(105px, 0.9fr) minmax(78px, 0.65fr) minmax(165px, 1.25fr) auto;
        gap: 10px;
        align-items: end;
        margin: 0;
    }

    .venda-item-field {
        min-width: 0;
        width: 100%;
    }

    .venda-item-field label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 4px;
    }

    .venda-item-field input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]),
    .venda-item-field select {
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

    .venda-item-submit .button.btn {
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

    .venda-item-submit .button.btn .button__icon {
        flex: 0 0 auto;
        height: 100%;
        padding: 0 10px;
    }

    .venda-item-submit .button.btn .button__text2 {
        flex: 1 1 auto;
        height: 100%;
        justify-content: center;
        padding: 0 12px;
    }

    .venda-nova-empty-tip {
        padding: 20px 14px;
        text-align: center;
        border: 1px dashed rgba(148, 163, 184, 0.45);
        border-radius: 8px;
        color: #64748b;
        font-size: 13px;
        margin-top: 8px;
    }

    @media (max-width: 980px) {
        .venda-top-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            align-items: end;
        }
        .venda-item-form-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        .venda-item-form-grid .venda-item-field-main {
            grid-column: 1 / -1;
        }
        .venda-item-form-grid .venda-item-submit {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
        }
    }

    @media (max-width: 720px) {
        .venda-form-grid-wrap {
            padding: 12px;
        }
        .venda-top-grid,
        .venda-editors-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 10px;
        }
    }

    @media (max-width: 560px) {
        .venda-item-form-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .venda-item-submit {
            justify-content: stretch;
        }
        .venda-item-submit .button.btn {
            width: 100%;
            justify-content: flex-start !important;
        }
    }
</style>

<div class="row-fluid" style="margin-top:0">
    <div class="span12">
        <div class="widget-box">
            <div class="widget-title" style="margin: -20px 0 0">
                <span class="icon">
                    <i class="fas fa-cash-register"></i>
                </span>
                <h5>Nova Venda</h5>
                <div class="buttons">
                    <a title="Abrir Frente de Caixa (PDV Ágil)" class="button btn btn-mini btn-primary" href="<?php echo site_url('pdv'); ?>">
                        <span class="button__icon"><i class="bx bx-store-alt"></i></span><span class="button__text">Frente de Caixa</span>
                    </a>
                    <a title="Voltar para Vendas" class="button btn btn-mini btn-warning" href="<?php echo site_url('vendas'); ?>">
                        <span class="button__icon"><i class="bx bx-undo"></i></span><span class="button__text">Voltar</span>
                    </a>
                </div>
            </div>
            <div class="widget-content nopadding">
                <div class="span12" id="divProdutosServicos" style="margin-left: 0; float: none;">
                    <ul class="nav nav-tabs">
                        <li class="active" id="tabProdutos"><a href="#tab2" data-toggle="tab"><i class='bx bx-package'></i> Produtos</a></li>
                        <li id="tabDetalhes"><a href="#tab1" data-toggle="tab"><i class='bx bx-detail'></i> Detalhes da Venda</a></li>
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane active" id="tab2">
                            <div class="venda-resumo-bar">
                                <div class="venda-resumo-info">
                                    <span><strong>Nova Venda</strong></span>
                                    <span><i class='bx bx-user'></i> Cliente padrão: <strong id="novaVendaClienteLabel"><?= htmlspecialchars($consumidorFinal['nome'], ENT_QUOTES, 'UTF-8') ?></strong></span>
                                    <span>Status: <strong id="novaVendaStatusLabel">Aberto</strong></span>
                                </div>
                                <div class="venda-resumo-actions">
                                    <button type="button" class="venda-resumo-link-btn" onclick="$('a[href=&quot;#tab1&quot;]').tab('show');"><i class='bx bx-edit-alt'></i> Trocar cliente / detalhes</button>
                                </div>
                            </div>
                            <div class="span12 well venda-item-add-box" style="padding: 12px; margin-left: 0; float: none;">
                                <form id="formProdutosNovaVenda" class="venda-item-form-grid" action="<?php echo site_url('vendas/criarComProduto'); ?>" method="post">
                                    <div class="venda-item-field venda-item-field-main">
                                        <input type="hidden" name="idProduto" id="idProduto" />
                                        <input type="hidden" name="variacao_id" id="variacao_id" value="" />
                                        <input type="hidden" name="variacao_nome" id="variacao_nome" value="" />
                                        <input type="hidden" name="estoque" id="estoque" value="" />
                                        <label for="produto">Produto</label>
                                        <input type="text" name="produto" id="produto" placeholder="Digite o nome ou código de barras do produto" />
                                    </div>
                                    <div class="venda-item-field">
                                        <label for="preco">Preço</label>
                                        <input type="text" placeholder="0,00" id="preco" name="preco" inputmode="numeric" />
                                    </div>
                                    <div class="venda-item-field">
                                        <label for="quantidade">Qtd</label>
                                        <input type="text" placeholder="Qtd" id="quantidade" name="quantidade" value="1" />
                                    </div>
                                    <div class="venda-item-field">
                                        <label for="desconto_produto">Desconto item</label>
                                        <div class="item-desconto-group">
                                            <input type="text" id="desconto_produto" name="descontoItem" placeholder="0,00" inputmode="decimal" />
                                            <select id="tipo_desconto_produto" name="tipoDescontoItem" aria-label="Tipo de desconto do item">
                                                <option value="real">R$</option>
                                                <option value="porcento">%</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="venda-item-submit">
                                        <button type="submit" class="button btn btn-success" id="btnAdicionarProdutoNovo">
                                            <span class="button__icon"><i class='bx bx-plus-circle'></i></span><span class="button__text2">Adicionar</span></button>
                                    </div>
                                </form>
                            </div>
                            <div class="span12" id="divProdutosNovo" style="margin-left: 0; float: none; padding: 0 12px 14px;">
                                <div class="venda-nova-empty-tip">
                                    <i class='bx bx-cart-add' style="font-size: 20px; vertical-align: middle; margin-right: 4px;"></i>
                                    Adicione o primeiro produto acima para iniciar a venda automaticamente com <strong><?= htmlspecialchars($consumidorFinal['nome'], ENT_QUOTES, 'UTF-8') ?></strong> (ou ajuste os dados na aba <strong>Detalhes da Venda</strong>).
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane" id="tab1">
                            <div id="divCadastrarOs" class="venda-form-grid-wrap">
                                <?php if ($custom_error == true) { ?>
                                    <div class="alert alert-danger" id="divInfo" style="margin-bottom: 12px;">Dados incompletos, verifique os campos com asterisco ou se selecionou corretamente cliente e responsável.</div>
                                <?php } ?>
                                <form action="<?php echo current_url(); ?>" method="post" id="formVendas" style="margin: 0;">
                                    <div class="venda-top-grid">
                                        <div class="venda-field">
                                            <label for="dataVenda">Data da Venda<span class="required">*</span></label>
                                            <input id="dataVenda" class="datepicker" type="text" name="dataVenda" value="<?php echo date('d/m/Y'); ?>" />
                                        </div>
                                        <div class="venda-field">
                                            <div class="os-label-row">
                                                <label for="cliente">Cliente</label>
                                                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'aCliente')) : ?>
                                                    <button type="button" class="btn-novo-cliente-inline js-open-cadastro-rapido-cliente"><i class="bx bx-user-plus"></i> Novo cliente</button>
                                                <?php endif; ?>
                                            </div>
                                            <input id="cliente" type="text" name="cliente" value="<?= htmlspecialchars($consumidorFinal['nome'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Consumidor Final" onfocus="this.placeholder=''" onblur="this.placeholder='Consumidor Final'" />
                                            <input id="clientes_id" type="hidden" name="clientes_id" value="<?= (int) $consumidorFinal['id'] ?>" />
                                        </div>
                                        <div class="venda-field">
                                            <label for="tecnico">Responsável<span class="required">*</span></label>
                                            <input id="tecnico" type="text" name="tecnico" value="<?= $this->session->userdata('nome_admin'); ?>" />
                                            <input id="usuarios_id" type="hidden" name="usuarios_id" value="<?= $this->session->userdata('id_admin'); ?>" />
                                        </div>
                                        <?php if (! empty($vendedores_ativos)) : ?>
                                        <div class="venda-field">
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
                                        <?php endif; ?>
                                        <div class="venda-field">
                                            <label for="status">Status<span class="required">*</span></label>
                                            <?php $statusAtivosAddVenda = $configuration['vendas_status_list_array'] ?? ($configuration['os_status_list_array'] ?? MY_Controller::getTodosStatusSistema()); ?>
                                            <select name="status" id="status">
                                                <?php foreach ($statusAtivosAddVenda as $idxSt => $stOpt) : ?>
                                                    <option value="<?= htmlspecialchars($stOpt, ENT_QUOTES, 'UTF-8'); ?>" <?= ($stOpt === 'Aberto' || (! in_array('Aberto', $statusAtivosAddVenda, true) && $idxSt === 0)) ? 'selected' : ''; ?>><?= htmlspecialchars($stOpt, ENT_QUOTES, 'UTF-8'); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="venda-field">
                                            <label for="garantia">Garantia (dias)</label>
                                            <input id="garantia" type="number" placeholder="Em Dias" min="0" max="9999" name="garantia" value="" />
                                            <?php echo form_error('garantia'); ?>
                                        </div>
                                    </div>

                                    <?php $this->load->view('vendedores/partials/comissao_movimento_box', [
                                        'modo' => 'form',
                                        'origem' => 'venda',
                                        'doc' => null,
                                        'resumo_comissao' => [],
                                        'permitir_ajuste_comissao' => ! empty($permitir_ajuste_comissao),
                                        'abater_lucro_comissao' => ! isset($abater_lucro_comissao) || ! empty($abater_lucro_comissao),
                                    ]); ?>

                                    <div class="venda-editors-grid">
                                        <div class="venda-field">
                                            <label for="observacoes">
                                                <h4>Observações</h4>
                                            </label>
                                            <textarea class="editor" name="observacoes" id="observacoes" cols="30" rows="5"></textarea>
                                        </div>

                                        <div class="venda-field">
                                            <label for="observacoes_cliente">
                                                <h4>Observações para o Cliente</h4>
                                            </label>
                                            <textarea class="editor" name="observacoes_cliente" id="observacoes_cliente" cols="30" rows="5"></textarea>
                                        </div>
                                    </div>

                                    <div class="venda-form-actions">
                                        <button class="button btn btn-success" id="btnContinuar"><span class="button__icon"><i class='bx bx-chevrons-right'></i></span><span class="button__text2">Salvar e Continuar</span></button>
                                        <a href="<?php echo base_url() ?>index.php/vendas" class="button btn btn-mini btn-warning"><span class="button__icon"><i class="bx bx-undo"></i></span> <span class="button__text2">Voltar</span></a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $this->load->view('clientes/partials/modal_cadastro_rapido'); ?>
<script type="text/javascript">
    $("#quantidade").keyup(function() {
        this.value = this.value.replace(/[^0-9.]/g, '');
    });

    $(document).ready(function() {
        if (window.MaposMoneyInput) {
            window.MaposMoneyInput.attach('#preco');
            window.MaposMoneyInput.attach('#desconto_produto', {
                isPercent: function() { return $('#tipo_desconto_produto').val() === 'porcento'; }
            });
            $('#tipo_desconto_produto').on('change', function() {
                window.MaposMoneyInput.switchMode('#desconto_produto', $(this).val());
            });
        }

        function atualizarResumoNovaVenda() {
            var cli = $.trim($('#cliente').val()) || 'Consumidor Final';
            $('#novaVendaClienteLabel').text(cli);
            $('#novaVendaStatusLabel').text($('#status').val() || 'Aberto');
        }

        var selectedClienteName = ($('#cliente').val() || '').trim();
        $(document).on('mapos:clienteCadastrado', function(e, cliente) {
            if (cliente && cliente.nome) {
                selectedClienteName = String(cliente.nome).trim();
                atualizarResumoNovaVenda();
            }
        });

        $("#cliente").autocomplete({
            source: "<?php echo base_url(); ?>index.php/vendas/autoCompleteCliente",
            minLength: 1,
            select: function(event, ui) {
                $("#clientes_id").val(ui.item.id);
                selectedClienteName = (ui.item.value || '').trim();
                setTimeout(atualizarResumoNovaVenda, 10);
            }
        }).on('input change', function() {
            if ($(this).val().trim() !== selectedClienteName) {
                $("#clientes_id").val('');
            }
            atualizarResumoNovaVenda();
        });

        $('#status').on('change', atualizarResumoNovaVenda);

        $("#tecnico").autocomplete({
            source: "<?php echo base_url(); ?>index.php/vendas/autoCompleteUsuario",
            minLength: 1,
            select: function(event, ui) {
                $("#usuarios_id").val(ui.item.id);
            }
        });

        var selectedProdutoNovaLabel = '';
        $("#produto").autocomplete({
            source: "<?php echo base_url(); ?>index.php/os/autoCompleteProdutoSaida",
            minLength: 2,
            select: function(event, ui) {
                $("#idProduto").val(ui.item.id);
                $("#variacao_id").val(ui.item.variacao_id || '');
                $("#variacao_nome").val(ui.item.variacao_nome || '');
                $("#estoque").val(ui.item.estoque);
                $("#preco").val(window.MaposMoneyInput ? window.MaposMoneyInput.formatNumber(ui.item.preco) : ui.item.preco);
                selectedProdutoNovaLabel = (ui.item.value || ui.item.label || '').trim();
                if (!$.trim($("#quantidade").val())) {
                    $("#quantidade").val('1');
                }
                $("#quantidade").focus().select();
            }
        }).on('input', function() {
            if ($(this).val().trim() !== selectedProdutoNovaLabel) {
                $("#idProduto").val('');
                $("#variacao_id").val('');
                $("#variacao_nome").val('');
            }
        });

        $("#formProdutosNovaVenda").validate({
            rules: {
                preco: { required: true },
                quantidade: { required: true }
            },
            messages: {
                preco: { required: 'Insira o preço' },
                quantidade: { required: 'Insira a quantidade' }
            },
            submitHandler: function(form) {
                var idProd = parseInt($("#idProduto").val(), 10) || 0;
                if (idProd <= 0) {
                    Swal.fire({ type: 'warning', title: 'Atenção', text: 'Selecione um produto válido da lista.' });
                    $("#produto").focus();
                    return false;
                }
                var quantidade = parseInt($("#quantidade").val(), 10) || 0;
                var estoque = parseInt($("#estoque").val(), 10) || 0;
                <?php if (!$configuration['control_estoque']) {
                    echo 'estoque = 1000000;';
                } ?>
                if (estoque < quantidade) {
                    Swal.fire({ type: 'warning', title: 'Atenção', text: 'Você não possui estoque suficiente.' });
                    return false;
                }

                var $btn = $("#btnAdicionarProdutoNovo");
                $btn.prop('disabled', true);

                var payload = $(form).serializeArray();
                payload.push({ name: 'dataVenda', value: $('#dataVenda').val() || '' });
                payload.push({ name: 'clientes_id', value: $('#clientes_id').val() || '' });
                payload.push({ name: 'cliente', value: $('#cliente').val() || '' });
                payload.push({ name: 'usuarios_id', value: $('#usuarios_id').val() || '' });
                payload.push({ name: 'status', value: $('#status').val() || 'Aberto' });
                payload.push({ name: 'garantia', value: $('#garantia').val() || '' });
                payload.push({ name: 'observacoes', value: $('#observacoes').val() || '' });
                payload.push({ name: 'observacoes_cliente', value: $('#observacoes_cliente').val() || '' });

                $.ajax({
                    type: 'POST',
                    url: "<?php echo site_url('vendas/criarComProduto'); ?>",
                    data: $.param(payload),
                    dataType: 'json',
                    success: function(res) {
                        if (res && res.result && res.redirect) {
                            window.location.href = res.redirect;
                            return;
                        }
                        $btn.prop('disabled', false);
                        Swal.fire({ type: 'error', title: 'Atenção', html: (res && res.messages) || 'Erro ao adicionar produto.' });
                    },
                    error: function() {
                        $btn.prop('disabled', false);
                        Swal.fire({ type: 'error', title: 'Atenção', text: 'Erro ao comunicar com o servidor.' });
                    }
                });
                return false;
            }
        });

        $("#formVendas").validate({
            rules: {
                tecnico: { required: true },
                dataVenda: { required: true }
            },
            messages: {
                tecnico: { required: 'Campo Requerido.' },
                dataVenda: { required: 'Campo Requerido.' }
            },
            errorClass: "help-inline",
            errorElement: "span",
            highlight: function(element) {
                $(element).parents('.control-group').addClass('error');
            },
            unhighlight: function(element) {
                $(element).parents('.control-group').removeClass('error');
                $(element).parents('.control-group').addClass('success');
            }
        });
        $(".datepicker").datepicker({
            dateFormat: 'dd/mm/yy'
        });
        $('.editor').trumbowyg({
            lang: 'pt_br',
            semantic: { 'strikethrough': 's' }
        });

        if (window.location.hash === '#tab1' || window.location.search.indexOf('aba=detalhes') !== -1) {
            $('a[href="#tab1"]').tab('show');
        } else {
            setTimeout(function() { $('#produto').focus(); }, 120);
        }
    });
</script>
