<?php if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
} ?>
<?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'aCliente')) : ?>
<style>
    html.cr-modal-open,
    body.cr-modal-open {
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }

    .btn-novo-cliente-inline {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 7px;
        border-radius: 6px;
        border: 1px solid rgba(22, 163, 74, 0.38);
        background: rgba(22, 163, 74, 0.12);
        color: #15803d;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.15;
        white-space: nowrap;
        flex-shrink: 0;
        cursor: pointer;
        text-decoration: none;
        transition: background 0.15s ease, transform 0.1s ease;
    }

    .btn-novo-cliente-inline:hover,
    .btn-novo-cliente-inline:focus {
        background: rgba(22, 163, 74, 0.22);
        color: #166534;
        outline: none;
    }

    .os-label-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        flex-wrap: nowrap;
        min-height: 20px;
        margin-bottom: 5px;
    }

    .os-label-row label {
        margin-bottom: 0 !important;
    }

    html.cr-modal-open .modal-backdrop,
    body.cr-modal-open .modal-backdrop {
        z-index: 100080 !important;
    }

    #modalCadastroRapidoCliente.cr-modal,
    #modalCadastroRapidoCliente.cr-modal *,
    #modalCadastroRapidoCliente.cr-modal *::before,
    #modalCadastroRapidoCliente.cr-modal *::after {
        box-sizing: border-box;
    }

    #modalCadastroRapidoCliente.cr-modal.modal.hide:not(.in) {
        display: none !important;
    }

    #modalCadastroRapidoCliente.cr-modal.modal.in {
        display: flex !important;
        flex-direction: column !important;
        position: fixed !important;
        left: 50% !important;
        top: 50% !important;
        right: auto !important;
        bottom: auto !important;
        transform: translate(-50%, -50%) !important;
        margin: 0 !important;
        width: min(660px, calc(100vw - 16px)) !important;
        max-width: calc(100vw - 16px) !important;
        max-height: calc(100dvh - 16px) !important;
        border-radius: 12px !important;
        overflow: hidden !important;
        z-index: 100090 !important;
        background: #ffffff;
        color: #1e293b;
        border: 1px solid rgba(148, 163, 184, 0.35);
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.35);
    }

    #modalCadastroRapidoCliente .modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 13px 16px;
        border-bottom: 1px solid rgba(148, 163, 184, 0.25);
        flex-shrink: 0;
    }

    #modalCadastroRapidoCliente .modal-header h3 {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        color: inherit;
        line-height: 1.3;
    }

    #modalCadastroRapidoCliente .modal-header .close {
        margin: 0;
        padding: 4px 8px;
        opacity: 0.7;
        font-size: 20px;
        line-height: 1;
    }

    #modalCadastroRapidoCliente .modal-body {
        padding: 14px 16px !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        overscroll-behavior: contain;
        flex: 1 1 auto;
        max-height: none !important;
    }

    #modalCadastroRapidoCliente .modal-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 8px;
        padding: 11px 16px;
        border-top: 1px solid rgba(148, 163, 184, 0.25);
        flex-shrink: 0;
    }

    #modalCadastroRapidoCliente .modal-footer::before,
    #modalCadastroRapidoCliente .modal-footer::after {
        display: none !important;
        content: none !important;
    }

    #modalCadastroRapidoCliente .modal-footer .btn {
        margin: 0 !important;
    }

    #modalCadastroRapidoCliente .cr-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px 12px;
        margin-bottom: 10px;
    }

    #modalCadastroRapidoCliente .cr-grid-3 {
        display: grid;
        grid-template-columns: minmax(0, 1.3fr) minmax(0, 0.7fr) minmax(0, 1fr);
        gap: 10px 12px;
        margin-bottom: 10px;
    }

    #modalCadastroRapidoCliente .cr-field {
        min-width: 0;
        width: 100%;
    }

    #modalCadastroRapidoCliente .cr-field label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        margin: 0 0 4px 0;
        color: inherit;
    }

    #modalCadastroRapidoCliente .cr-field input[type="text"],
    #modalCadastroRapidoCliente .cr-field input[type="email"],
    #modalCadastroRapidoCliente .cr-field select {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        height: 34px !important;
        padding: 5px 9px !important;
        margin: 0 !important;
        border-radius: 6px;
    }

    #modalCadastroRapidoCliente .cr-input-btn {
        display: flex;
        align-items: stretch;
        gap: 6px;
        width: 100%;
    }

    #modalCadastroRapidoCliente .cr-input-btn input {
        flex: 1 1 auto;
        min-width: 0 !important;
    }

    #modalCadastroRapidoCliente .cr-input-btn .btn {
        flex: 0 0 auto;
        white-space: nowrap;
        height: 34px;
        padding: 0 10px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin: 0 !important;
    }

    #modalCadastroRapidoCliente .cr-section-title {
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        opacity: 0.72;
        margin: 12px 0 8px 0;
        padding-top: 10px;
        border-top: 1px dashed rgba(148, 163, 184, 0.35);
    }

    #modalCadastroRapidoCliente .cr-checkbox-inline {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 12.5px;
        font-weight: 600;
        margin: 4px 0 0 0;
        cursor: pointer;
    }

    #modalCadastroRapidoCliente .cr-checkbox-inline input[type="checkbox"] {
        margin: 0;
    }

    #crAlertBox {
        display: none;
        margin-bottom: 10px;
        font-size: 12.5px;
        padding: 8px 10px;
        border-radius: 6px;
    }

    @media (max-width: 640px) {
        #modalCadastroRapidoCliente .cr-grid-2,
        #modalCadastroRapidoCliente .cr-grid-3 {
            grid-template-columns: minmax(0, 1fr);
            gap: 8px;
        }
        #modalCadastroRapidoCliente .modal-header,
        #modalCadastroRapidoCliente .modal-body,
        #modalCadastroRapidoCliente .modal-footer {
            padding-left: 12px !important;
            padding-right: 12px !important;
        }
        #modalCadastroRapidoCliente .cr-input-btn {
            flex-wrap: wrap;
        }
        #modalCadastroRapidoCliente .cr-input-btn .btn {
            width: 100%;
            justify-content: center;
        }
    }
    @media (max-width: 480px) {
        #modalCadastroRapidoCliente .modal-footer {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(0, 1fr)) !important;
            gap: 8px !important;
        }
        #modalCadastroRapidoCliente .modal-footer .btn {
            width: 100% !important;
            min-width: 0 !important;
            justify-content: center;
        }
    }
</style>

<div id="modalCadastroRapidoCliente" class="modal hide fade cr-modal" tabindex="-1" role="dialog" aria-labelledby="crModalTitle" aria-hidden="true">
    <form id="formCadastroRapidoCliente" style="display:flex; flex-direction:column; flex:1 1 auto; min-height:0; margin:0;" autocomplete="off">
        <div style="position:absolute; left:-9999px; width:1px; height:1px; overflow:hidden; opacity:0; pointer-events:none;" aria-hidden="true">
            <input type="text" tabindex="-1" autocomplete="username" value="" />
            <input type="password" tabindex="-1" autocomplete="current-password" value="" />
        </div>
        <div class="modal-header">
            <h3 id="crModalTitle"><i class="bx bx-user-plus"></i> Cadastro Rápido de Cliente</h3>
            <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">&times;</button>
        </div>

        <div class="modal-body">
            <div id="crAlertBox" class="alert alert-danger" role="alert"></div>

            <div class="cr-grid-2">
                <div class="cr-field">
                    <label for="cr_documento">CPF / CNPJ</label>
                    <div class="cr-input-btn">
                        <input id="cr_documento" name="documento" type="text" placeholder="CPF ou CNPJ" maxlength="20" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                        <button type="button" id="cr_btn_buscar_cnpj" class="btn btn-info" title="Consultar dados pelo CNPJ">
                            <i class="bx bx-search"></i> CNPJ
                        </button>
                    </div>
                </div>
                <div class="cr-field">
                    <label for="cr_nomeCliente">Nome / Razão Social <span class="required">*</span></label>
                    <input id="cr_nomeCliente" name="nomeCliente" type="text" placeholder="Nome completo ou razão social" required autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                </div>
            </div>

            <div class="cr-grid-2">
                <div class="cr-field">
                    <label for="cr_celular">Celular / WhatsApp</label>
                    <input id="cr_celular" name="celular" type="text" placeholder="(00) 00000-0000" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                </div>
                <div class="cr-field">
                    <label for="cr_telefone">Telefone Fixo</label>
                    <input id="cr_telefone" name="telefone" type="text" placeholder="(00) 0000-0000" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                </div>
            </div>

            <div class="cr-grid-2">
                <div class="cr-field">
                    <label for="cr_email">E-mail</label>
                    <input id="cr_email" name="email" type="text" inputmode="email" placeholder="cliente@exemplo.com" readonly data-autofill-guard="1" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                </div>
                <div class="cr-field">
                    <label for="cr_contato">Contato</label>
                    <input id="cr_contato" name="contato" type="text" placeholder="Pessoa de contato" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                </div>
            </div>

            <div class="cr-section-title">Endereço</div>

            <div class="cr-grid-2">
                <div class="cr-field">
                    <label for="cr_cep">CEP</label>
                    <div class="cr-input-btn">
                        <input id="cr_cep" name="cep" type="text" placeholder="00000-000" maxlength="9" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                        <button type="button" id="cr_btn_buscar_cep" class="btn btn-default" title="Buscar endereço pelo CEP">
                            <i class="bx bx-map-pin"></i> CEP
                        </button>
                    </div>
                </div>
                <div class="cr-field">
                    <label for="cr_rua">Rua / Logradouro</label>
                    <input id="cr_rua" name="rua" type="text" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                </div>
            </div>

            <div class="cr-grid-3">
                <div class="cr-field">
                    <label for="cr_bairro">Bairro</label>
                    <input id="cr_bairro" name="bairro" type="text" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                </div>
                <div class="cr-field">
                    <label for="cr_numero">Número</label>
                    <input id="cr_numero" name="numero" type="text" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                </div>
                <div class="cr-field">
                    <label for="cr_complemento">Complemento</label>
                    <input id="cr_complemento" name="complemento" type="text" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                </div>
            </div>

            <div class="cr-grid-2">
                <div class="cr-field">
                    <label for="cr_cidade">Cidade</label>
                    <input id="cr_cidade" name="cidade" type="text" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                </div>
                <div class="cr-field">
                    <label for="cr_estado">Estado</label>
                    <select id="cr_estado" name="estado" autocomplete="off" data-lpignore="true">
                        <option value="">Selecione...</option>
                        <?php foreach (['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'] as $uf) : ?>
                            <option value="<?= $uf; ?>"><?= $uf; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <label class="cr-checkbox-inline" for="cr_fornecedor">
                <input id="cr_fornecedor" name="fornecedor" type="checkbox" value="1" />
                Cadastrar também como fornecedor
            </label>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn" data-dismiss="modal">Cancelar</button>
            <button type="submit" id="cr_btn_salvar" class="btn btn-success">
                <i class="bx bx-save"></i> Salvar e Selecionar
            </button>
        </div>
    </form>
</div>

<script type="text/javascript">
(function() {
    if (window.__maposCadastroRapidoInit) {
        return;
    }
    window.__maposCadastroRapidoInit = true;

    function loadFuncoesIfNeeded(cb) {
        if (typeof window.maposBuscarCnpj === 'function' && typeof window.maposBuscarCep === 'function') {
            cb();
            return;
        }
        var scriptUrl = '<?= base_url('assets/js/funcoes.js'); ?>?v=<?= @filemtime(FCPATH . 'assets/js/funcoes.js') ?: '1'; ?>';
        var existing = document.querySelector('script[src*="assets/js/funcoes.js"]');
        if (existing) {
            setTimeout(cb, 150);
            return;
        }
        var s = document.createElement('script');
        s.src = scriptUrl;
        s.onload = cb;
        document.head.appendChild(s);
    }

    $(document).ready(function() {
        var $modal = $('#modalCadastroRapidoCliente');
        if (!$modal.length) {
            return;
        }
        if ($modal.parent()[0] !== document.body) {
            $modal.appendTo(document.body);
        }

        function setAlert(msg) {
            var $box = $('#crAlertBox');
            if (!msg) {
                $box.hide().text('');
            } else {
                $box.text(msg).show();
            }
        }

        var crTarget = 'default';

        function updateScrollLock(open) {
            if (open) {
                $('html, body').addClass('cr-modal-open');
            } else {
                $('html, body').removeClass('cr-modal-open');
            }
        }

        $modal.on('show shown', function() {
            updateScrollLock(true);
            setAlert('');
        });
        $modal.on('shown', function() {
            $('#cr_nomeCliente').focus();
        });
        $modal.on('hidden', function() {
            updateScrollLock(false);
        });

        $(document).on('pointerdown mousedown touchstart keydown', '#modalCadastroRapidoCliente input[data-autofill-guard="1"]', function() {
            $(this).prop('readonly', false).removeAttr('readonly');
        });
        $(document).on('input', '#modalCadastroRapidoCliente input', function(e) {
            if (e.originalEvent) {
                $(this).attr('data-user-edited', '1');
            }
        });

        $(document).on('click', '.js-open-cadastro-rapido-cliente', function(e) {
            e.preventDefault();
            crTarget = $(this).attr('data-cr-target') || 'default';
            var form = $('#formCadastroRapidoCliente')[0];
            if (form) {
                form.reset();
            }
            $('#modalCadastroRapidoCliente input').removeAttr('data-user-edited');
            $('#cr_email').val('').attr('readonly', 'readonly').prop('readonly', true);
            setAlert('');
            if (crTarget === 'default') {
                var typed = ($('#cliente').val() || '').trim();
                if (typed && !$('#clientes_id').val() && typed.toLowerCase() !== 'consumidor final') {
                    $('#cr_nomeCliente').val(typed).attr('data-user-edited', '1');
                }
            } else if (crTarget === 'faturar') {
                var typedFat = ($('#fat-cliente').val() || '').trim();
                if (typedFat && !$('#fat-clientes-id').val() && typedFat.toLowerCase() !== 'consumidor final') {
                    $('#cr_nomeCliente').val(typedFat).attr('data-user-edited', '1');
                }
            }
            loadFuncoesIfNeeded(function() {});
            $modal.modal('show');
            setTimeout(function() {
                if ($('#cr_email').attr('data-user-edited') !== '1') {
                    $('#cr_email').val('');
                }
            }, 120);
        });

        function preencherEndereco(dados) {
            if (!dados) return;
            if (dados.rua !== undefined) $('#cr_rua').val(dados.rua || '');
            if (dados.bairro !== undefined) $('#cr_bairro').val(dados.bairro || '');
            if (dados.cidade !== undefined) $('#cr_cidade').val(dados.cidade || '');
            if (dados.estado !== undefined) $('#cr_estado').val((dados.estado || '').toUpperCase());
        }

        $('#cr_btn_buscar_cnpj').on('click', function() {
            var doc = $('#cr_documento').val() || '';
            var $btn = $(this);
            setAlert('');
            loadFuncoesIfNeeded(function() {
                if (typeof window.maposBuscarCnpj !== 'function') {
                    setAlert('Serviço de consulta CNPJ indisponível.');
                    return;
                }
                $btn.prop('disabled', true);
                window.maposBuscarCnpj(doc).then(function(dados) {
                    if (dados.nome) $('#cr_nomeCliente').val(dados.nome).attr('data-user-edited', '1');
                    if (dados.email) $('#cr_email').prop('readonly', false).removeAttr('readonly').val(dados.email).attr('data-user-edited', '1');
                    if (dados.telefone) $('#cr_telefone').val(dados.telefone).attr('data-user-edited', '1');
                    if (dados.cep) $('#cr_cep').val(dados.cep).attr('data-user-edited', '1');
                    if (dados.numero) $('#cr_numero').val(dados.numero).attr('data-user-edited', '1');
                    if (dados.complemento) $('#cr_complemento').val(dados.complemento).attr('data-user-edited', '1');
                    preencherEndereco(dados);
                }).catch(function(err) {
                    setAlert((err && err.message) ? err.message : 'Não foi possível consultar o CNPJ.');
                }).finally(function() {
                    $btn.prop('disabled', false);
                });
            });
        });

        function consultarCepModal() {
            var cep = ($('#cr_cep').val() || '').replace(/\D/g, '');
            if (!cep) return;
            var $btn = $('#cr_btn_buscar_cep');
            setAlert('');
            loadFuncoesIfNeeded(function() {
                if (typeof window.maposBuscarCep !== 'function') return;
                $btn.prop('disabled', true);
                window.maposBuscarCep(cep).then(function(dados) {
                    preencherEndereco(dados);
                }).catch(function(err) {
                    setAlert((err && err.message) ? err.message : 'CEP não encontrado.');
                }).finally(function() {
                    $btn.prop('disabled', false);
                });
            });
        }

        $('#cr_btn_buscar_cep').on('click', consultarCepModal);
        $('#cr_cep').on('blur', function() {
            if (($(this).val() || '').replace(/\D/g, '').length === 8) {
                consultarCepModal();
            }
        });

        $('#formCadastroRapidoCliente').on('submit', function(e) {
            e.preventDefault();
            setAlert('');
            var nome = ($('#cr_nomeCliente').val() || '').trim();
            if (!nome) {
                setAlert('Informe o Nome ou Razão Social do cliente.');
                $('#cr_nomeCliente').focus();
                return;
            }

            var $btn = $('#cr_btn_salvar');
            $btn.prop('disabled', true);

            $.ajax({
                url: '<?= site_url('clientes/cadastroRapido'); ?>',
                type: 'POST',
                dataType: 'json',
                data: $(this).serialize(),
                success: function(res) {
                    if (res && res.csrf_token && typeof window.setCsrfTokenInAllForms === 'function') {
                        window.setCsrfTokenInAllForms(res.csrf_token);
                    }
                    if (res && res.result && res.cliente) {
                        if (crTarget === 'default') {
                            $('#clientes_id').val(res.cliente.id).trigger('change');
                            $('#cliente').val(res.cliente.nome).trigger('change');
                        }
                        $(document).trigger('mapos:clienteCadastrado', [res.cliente, crTarget]);
                        $modal.modal('hide');
                        if (typeof window.showMaposToast === 'function') {
                            window.showMaposToast(res.message || 'Cliente cadastrado e selecionado!', 'success', 2500);
                        }
                    } else {
                        setAlert((res && res.message) ? res.message : 'Não foi possível cadastrar o cliente.');
                    }
                },
                error: function(xhr) {
                    var msg = 'Erro ao cadastrar cliente.';
                    if (xhr && xhr.responseJSON) {
                        if (xhr.responseJSON.csrf_token && typeof window.setCsrfTokenInAllForms === 'function') {
                            window.setCsrfTokenInAllForms(xhr.responseJSON.csrf_token);
                        }
                        if (xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                    }
                    setAlert(msg);
                },
                complete: function() {
                    $btn.prop('disabled', false);
                }
            });
        });
    });
})();
</script>
<?php endif; ?>
