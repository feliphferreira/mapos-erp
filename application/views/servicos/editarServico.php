<style>
    .servico-form-card { padding: 18px 20px; box-sizing: border-box; }
    .servico-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 12px; }
    .servico-field { min-width: 0; display: flex; flex-direction: column; gap: 4px; }
    .servico-field label { font-size: 12.5px; font-weight: 700; margin: 0 !important; }
    .servico-field input { width: 100% !important; max-width: 100% !important; height: 36px !important; margin: 0 !important; box-sizing: border-box !important; }
    .servico-actions-bar { display: flex; justify-content: center; align-items: center; gap: 10px; flex-wrap: wrap; width: 100%; }
    .servico-actions-bar .button.btn {
        height: 36px !important; min-height: 36px !important; margin: 0 !important; padding: 0 !important;
        min-width: 145px !important; max-width: none !important;
        display: inline-flex !important; align-items: center !important; justify-content: flex-start !important;
    }
    .servico-actions-bar .button.btn .button__icon { flex: 0 0 auto !important; height: 100%; padding: 0 10px; }
    .servico-actions-bar .button.btn .button__text2 { flex: 1 1 auto !important; height: 100%; padding: 0 12px; display: inline-flex !important; align-items: center !important; justify-content: center !important; }
    @media (max-width: 680px) {
        .servico-grid-2 { grid-template-columns: minmax(0, 1fr); }
        .servico-actions-bar .button.btn { width: 100% !important; }
    }
</style>
<div class="row-fluid" style="margin-top:0">
    <div class="span12">
        <div class="widget-box">
            <div class="widget-title" style="margin: -20px 0 0">
                <span class="icon">
                    <i class="fas fa-wrench"></i>
                </span>
                <h5>Editar Serviço</h5>
            </div>
            <div class="widget-content nopadding tab-content">
                <?php echo $custom_error; ?>
                <form action="<?php echo current_url(); ?>" id="formServico" method="post">
                    <?php echo form_hidden('idServicos', $result->idServicos) ?>
                    <div class="servico-form-card">
                        <div class="servico-grid-2">
                            <div class="servico-field control-group">
                                <label for="nome">Nome<span class="required">*</span></label>
                                <input id="nome" type="text" name="nome" value="<?php echo htmlspecialchars((string) $result->nome, ENT_QUOTES, 'UTF-8'); ?>" />
                            </div>
                            <div class="servico-field control-group">
                                <label for="descricao">Descrição</label>
                                <input id="descricao" type="text" name="descricao" value="<?php echo htmlspecialchars((string) $result->descricao, ENT_QUOTES, 'UTF-8'); ?>" />
                            </div>
                            <div class="servico-field control-group">
                                <label for="preco"><span class="required">Preço de Venda*</span></label>
                                <input id="preco" class="money" data-allow-zero="1" inputmode="numeric" type="text" name="preco" placeholder="0,00" value="<?php echo $result->preco ?>" />
                            </div>
                            <div class="servico-field control-group">
                                <label for="precoCusto">Preço de Custo</label>
                                <input id="precoCusto" class="money" data-allow-zero="1" inputmode="numeric" type="text" name="precoCusto" placeholder="0,00" value="<?php echo isset($result->precoCusto) ? $result->precoCusto : '0.00'; ?>" />
                            </div>
                        </div>

                        <?php $this->load->view('servicos/partials/vitrine_servico_bloco'); ?>
                    </div>
                    <div class="form-actions" style="margin-top: 0; padding: 14px 20px;">
                        <div class="servico-actions-bar">
                            <button type="submit" class="button btn btn-primary">
                                <span class="button__icon"><i class="bx bx-sync"></i></span>
                                <span class="button__text2">Atualizar</span>
                            </button>
                            <a href="<?php echo base_url() ?>index.php/servicos" id="btnAdicionar" class="button btn btn-warning">
                                <span class="button__icon"><i class="bx bx-undo"></i></span>
                                <span class="button__text2">Voltar</span>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php $this->load->view('vitrine/partials/estudio_midia_modal'); ?>
<script src="<?php echo base_url() ?>assets/js/jquery.validate.js"></script>
<script type="text/javascript">
    $(document).ready(function() {
        if (window.MaposMoneyInput) {
            window.MaposMoneyInput.attach('.money');
        }
        $('#formServico').validate({
            rules: {
                nome: {
                    required: true
                },
                preco: {
                    required: true
                }
            },
            messages: {
                nome: {
                    required: 'Campo Requerido.'
                },
                preco: {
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
    });
</script>
