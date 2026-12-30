<?php
if (! defined('MAPOS_MODAL_WHATSAPP_PEDIDO_LOADED')) {
    define('MAPOS_MODAL_WHATSAPP_PEDIDO_LOADED', true);
    ?>
<style>
    html.zap-pedido-modal-lock,
    body.zap-pedido-modal-lock {
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }
    html.zap-pedido-modal-lock .modal-backdrop,
    body.zap-pedido-modal-lock .modal-backdrop {
        z-index: 100025 !important;
    }
    #modal-whatsapp-pedido.modal {
        position: fixed !important;
        top: 50% !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        width: min(460px, calc(100vw - 24px)) !important;
        max-width: calc(100vw - 24px) !important;
        max-height: calc(100dvh - 24px) !important;
        margin: 0 !important;
        transform: translate(-50%, -50%) !important;
        transition: none !important;
        z-index: 100030 !important;
        overflow: hidden;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
        box-sizing: border-box;
    }
    #modal-whatsapp-pedido.modal *,
    #modal-whatsapp-pedido.modal *::before,
    #modal-whatsapp-pedido.modal *::after {
        box-sizing: border-box;
    }
    #modal-whatsapp-pedido.modal.hide:not(.in) {
        display: none !important;
    }
    #modal-whatsapp-pedido.modal.in {
        display: flex !important;
        flex-direction: column !important;
    }
    #modal-whatsapp-pedido .modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 14px 16px;
        background: #ffffff !important;
        border-bottom: 1px solid #f1f5f9 !important;
        color: #0f172a !important;
        flex-shrink: 0;
    }
    .zap-header-brand {
        order: 1;
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    .zap-header-icon {
        flex: 0 0 auto;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: #dcfce7;
        color: #16a34a;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }
    .zap-header-titles {
        min-width: 0;
    }
    #modal-whatsapp-pedido .modal-header h3 {
        margin: 0;
        font-size: 15px;
        font-weight: 800;
        line-height: 1.2;
        color: #0f172a !important;
    }
    .zap-header-meta {
        margin-top: 2px;
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    #modal-whatsapp-pedido .modal-header .close {
        order: 2;
        color: #64748b !important;
        text-shadow: none !important;
        opacity: 0.8;
        margin: 0;
        padding: 4px 7px;
        border-radius: 6px;
    }
    #modal-whatsapp-pedido .modal-header .close:hover {
        background: #f1f5f9;
        color: #0f172a !important;
    }
    #modal-whatsapp-pedido .modal-body {
        flex: 1 1 auto;
        max-height: calc(100dvh - 140px) !important;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 14px 16px 16px;
        background: #ffffff;
    }
    .zap-pedido-field {
        margin-bottom: 12px;
    }
    .zap-pedido-field label {
        display: block;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #475569;
        margin: 0 0 5px;
    }
    .zap-pedido-field input:not([type="checkbox"]),
    .zap-pedido-field textarea {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        border-radius: 9px !important;
        border: 1px solid #cbd5e1 !important;
        background: #f8fafc !important;
        color: #0f172a !important;
        font-size: 13.5px !important;
        padding: 8px 11px !important;
        transition: border-color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
    }
    .zap-pedido-field input:not([type="checkbox"]):focus,
    .zap-pedido-field textarea:focus {
        background: #ffffff !important;
        border-color: #16a34a !important;
        outline: none !important;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.14) !important;
    }
    .zap-pedido-field input:not([type="checkbox"]) {
        height: 38px !important;
    }
    .zap-pedido-field textarea {
        min-height: 82px;
        resize: vertical;
        line-height: 1.45;
    }
    .zap-quick-bar {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 7px;
    }
    .zap-quick-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 34px;
        padding: 0 8px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none !important;
        cursor: pointer;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    .zap-quick-chip:hover {
        background: #e2e8f0;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .zap-quick-chip i {
        font-size: 15px;
        flex-shrink: 0;
    }
    #modal-whatsapp-pedido .modal-footer {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        flex-wrap: wrap !important;
        gap: 8px;
        padding: 11px 16px !important;
        margin: 0 !important;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        flex-shrink: 0;
    }
    #modal-whatsapp-pedido .modal-footer::before,
    #modal-whatsapp-pedido .modal-footer::after {
        display: none !important;
        content: none !important;
    }
    #modal-whatsapp-pedido .button.btn {
        min-width: 0 !important;
        max-width: none !important;
        height: 38px !important;
        min-height: 38px !important;
        line-height: 38px !important;
        margin: 0 !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        overflow: hidden !important;
        border: none !important;
        border-radius: 7px !important;
        background-image: none !important;
        text-decoration: none !important;
    }
    #modal-whatsapp-pedido .button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100% !important;
        min-width: 34px;
        padding: 0 9px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        background: rgba(0, 0, 0, 0.14);
        color: #ffffff !important;
        font-size: 16px !important;
    }
    #modal-whatsapp-pedido .button.btn .button__text2 {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
        height: 100% !important;
        line-height: 1.2 !important;
        padding: 0 12px !important;
        text-align: center !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        font-size: 12.5px !important;
        text-shadow: none !important;
    }
    #modal-whatsapp-pedido .button.btn.btn-inverse { background-color: #334155 !important; }
    #modal-whatsapp-pedido .button.btn.btn-success { background-color: #16a34a !important; }
    @media (max-width: 480px) {
        #modal-whatsapp-pedido .zap-quick-bar {
            grid-template-columns: minmax(0, 1fr);
        }
        #modal-whatsapp-pedido .modal-footer {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 8px !important;
        }
        #modal-whatsapp-pedido .modal-footer .button.btn {
            width: 100% !important;
        }
    }
</style>

<div id="modal-whatsapp-pedido" class="modal hide" tabindex="-1" role="dialog" aria-labelledby="zapPedidoTitulo" aria-hidden="true">
    <div class="modal-header">
        <div class="zap-header-brand">
            <span class="zap-header-icon"><i class='bx bxl-whatsapp'></i></span>
            <div class="zap-header-titles">
                <h3 id="zapPedidoTitulo">Enviar no WhatsApp</h3>
                <div class="zap-header-meta" id="zapPedidoMeta">Pedido #0</div>
            </div>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
    </div>
    <div class="modal-body">
        <div id="zapPedidoLoading" style="text-align:center; padding:26px 10px; color:#64748b; display:none;">
            <i class='bx bx-loader-alt bx-spin' style="font-size:24px;"></i><br>Preparando link do pedido...
        </div>
        <div id="zapPedidoConteudo">
            <input type="hidden" id="zapPedidoUrl" value="" />

            <div class="zap-pedido-field">
                <label for="zapPedidoTelefone">WhatsApp</label>
                <input type="text" id="zapPedidoTelefone" placeholder="DDD + número ou deixe vazio para escolher" inputmode="tel" autocomplete="off" />
            </div>

            <div class="zap-pedido-field">
                <label for="zapPedidoMensagem">Mensagem</label>
                <textarea id="zapPedidoMensagem" rows="3"></textarea>
            </div>

            <div class="zap-quick-bar">
                <button type="button" class="zap-quick-chip" id="zapPedidoBtnCopiarLink">
                    <i class='bx bx-link'></i>
                    <span>Copiar link</span>
                </button>
                <a href="#" target="_blank" rel="noopener" class="zap-quick-chip" id="zapPedidoBtnAbrirLink">
                    <i class='bx bx-link-external'></i>
                    <span>Abrir link</span>
                </a>
                <button type="button" class="zap-quick-chip" id="zapPedidoBtnCopiarMsg">
                    <i class='bx bx-copy'></i>
                    <span>Copiar texto</span>
                </button>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn btn-inverse" data-dismiss="modal" aria-hidden="true">
            <span class="button__icon"><i class='bx bx-x'></i></span>
            <span class="button__text2">Fechar</span>
        </button>
        <button type="button" class="button btn btn-success" id="zapPedidoBtnEnviar">
            <span class="button__icon"><i class='bx bxl-whatsapp'></i></span>
            <span class="button__text2">Enviar no WhatsApp</span>
        </button>
    </div>
</div>

<script>
(function ($) {
    if (window.MaposWhatsappPedido) return;

    var urlEndpointBase = <?= json_encode(site_url('vendas/dadosLinkPublico')) ?>;
    var currentData = null;
    var baseMessage = '';
    var returnToModal = null;
    var isRestoringParent = false;

    function copiarTexto(texto) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(texto);
        }
        return new Promise(function (resolve, reject) {
            try {
                var ta = document.createElement('textarea');
                ta.value = texto;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.focus();
                ta.select();
                var ok = document.execCommand('copy');
                document.body.removeChild(ta);
                ok ? resolve() : reject(new Error('copy_failed'));
            } catch (e) {
                reject(e);
            }
        });
    }

    function avisar(msg, tipo) {
        if (typeof window.showMaposToast === 'function') {
            window.showMaposToast(msg, tipo || 'success', 2200);
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({ type: tipo || 'info', title: tipo === 'error' ? 'Atenção' : 'Sucesso', text: msg, timer: 2000, showConfirmButton: false });
        } else {
            alert(msg);
        }
    }

    function abrirModal(vendaId) {
        var id = parseInt(vendaId, 10);
        if (!id || id <= 0) {
            avisar('Venda inválida para compartilhamento.', 'warning');
            return;
        }

        var $m = $('#modal-whatsapp-pedido');
        if ($m.parent()[0] !== document.body) $m.appendTo(document.body);

        var abrirAgora = function () {
            $('#zapPedidoMeta').text('Pedido #' + id);
            $('#zapPedidoLoading').show();
            $('#zapPedidoConteudo').hide();
            $m.modal('show');

            $.getJSON(urlEndpointBase + '/' + id).done(function (res) {
                if (!res || !res.result) {
                    $m.modal('hide');
                    avisar((res && res.message) || 'Não foi possível carregar os dados do pedido.', 'error');
                    return;
                }
                currentData = res;
                baseMessage = res.mensagem || '';

                var metaParts = ['Pedido #' + res.venda_id, res.total_final_fmt || 'R$ 0,00'];
                if (res.status) metaParts.push(res.status);
                $('#zapPedidoMeta').text(metaParts.join(' • '));

                $('#zapPedidoTelefone').val(res.telefone || '');
                $('#zapPedidoUrl').val(res.url_publica || '');
                $('#zapPedidoBtnAbrirLink').attr('href', res.url_publica || '#');
                $('#zapPedidoMensagem').val(baseMessage);
                $('#zapPedidoLoading').hide();
                $('#zapPedidoConteudo').show();
            }).fail(function () {
                $m.modal('hide');
                avisar('Erro ao gerar o link público do pedido.', 'error');
            });
        };

        // Bootstrap 2 entra em recursão infinita no enforceFocus se 2 modais .in ficarem abertos ao mesmo tempo (GUIA §2.6)
        var $otherOpen = $('.modal.in').not('#modal-whatsapp-pedido').first();
        if ($otherOpen.length) {
            returnToModal = $otherOpen;
            var opened = false;
            var launchOnce = function () {
                if (opened) return;
                opened = true;
                abrirAgora();
            };
            $otherOpen.one('hidden', launchOnce);
            setTimeout(launchOnce, 280);
            $otherOpen.modal('hide');
        } else {
            returnToModal = null;
            abrirAgora();
        }
    }

    $(document).ready(function () {
        $('#modal-whatsapp-pedido').on('show shown', function () {
            $('html, body').addClass('zap-pedido-modal-lock');
        }).on('hidden', function () {
            $('html, body').removeClass('zap-pedido-modal-lock');
            if ($('.modal.in').length === 0) {
                $('.modal-backdrop').remove();
            }
            if (returnToModal && returnToModal.length && !isRestoringParent) {
                var $prev = returnToModal;
                returnToModal = null;
                isRestoringParent = true;
                setTimeout(function () {
                    $prev.modal('show');
                    isRestoringParent = false;
                }, 30);
            }
        });

        $('#zapPedidoBtnCopiarLink').on('click', function () {
            var url = $('#zapPedidoUrl').val() || '';
            if (!url) return;
            copiarTexto(url).then(function () {
                avisar('Link do pedido copiado!', 'success');
            }).catch(function () {
                avisar('Não foi possível copiar o link.', 'error');
            });
        });

        $('#zapPedidoBtnCopiarMsg').on('click', function () {
            var msg = $('#zapPedidoMensagem').val() || '';
            if (!msg) return;
            copiarTexto(msg).then(function () {
                avisar('Mensagem copiada!', 'success');
            }).catch(function () {
                avisar('Não foi possível copiar a mensagem.', 'error');
            });
        });

        $('#zapPedidoBtnEnviar').on('click', function () {
            var msg = $('#zapPedidoMensagem').val() || '';
            var digits = ($('#zapPedidoTelefone').val() || '').replace(/\D/g, '');
            if ((digits.length === 10 || digits.length === 11) && digits.slice(0, 2) !== '55') {
                digits = '55' + digits;
            }
            var url = 'https://api.whatsapp.com/send?';
            if (digits.length >= 12) {
                url += 'phone=' + encodeURIComponent(digits) + '&';
            }
            url += 'text=' + encodeURIComponent(msg);
            window.open(url, '_blank', 'noopener');
        });

        $(document).on('click', '.js-open-whatsapp-pedido', function (e) {
            e.preventDefault();
            var id = $(this).attr('data-venda-id');
            abrirModal(id);
        });
    });

    window.MaposWhatsappPedido = {
        abrir: abrirModal
    };
})(jQuery);
</script>
<?php } ?>
