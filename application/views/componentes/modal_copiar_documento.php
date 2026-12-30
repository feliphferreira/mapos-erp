<?php
defined('BASEPATH') or exit('No direct script access allowed');

$docTipo = (isset($tipo) && $tipo === 'os') ? 'os' : 'venda';
$docTitulo = $docTipo === 'os' ? 'Copiar Ordem de Serviço' : 'Copiar Venda';
$docPrefix = $docTipo === 'os' ? 'O.S.' : 'Venda';
$docUrl = $docTipo === 'os' ? site_url('os/copiar') : site_url('vendas/copiar');
$btnSelector = $docTipo === 'os' ? '.btn-copiar-os' : '.btn-copiar-venda';
?>
<style>
    .mapos-copy-doc-backdrop-lock .modal-backdrop {
        z-index: 100040 !important;
    }
    html.mapos-copy-doc-open,
    body.mapos-copy-doc-open {
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }
    #modal-copiar-doc.modal,
    #modal-copiar-doc.modal.fade.in {
        box-sizing: border-box !important;
        position: fixed !important;
        top: 50% !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        width: min(460px, calc(100vw - 20px)) !important;
        max-height: calc(100dvh - 24px) !important;
        margin: 0 !important;
        transform: translate(-50%, -50%) !important;
        z-index: 100050 !important;
        border-radius: 10px !important;
        overflow: hidden !important;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.35) !important;
    }
    #modal-copiar-doc.modal.hide:not(.in) {
        display: none !important;
    }
    #modal-copiar-doc.modal.in {
        display: flex !important;
        flex-direction: column !important;
    }
    #modal-copiar-doc .modal-header {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 10px;
        padding: 12px 16px !important;
        background: #2D335B !important;
        color: #ffffff !important;
        text-align: left !important;
    }
    #modal-copiar-doc .modal-header h5 {
        margin: 0 !important;
        font-size: 15px !important;
        font-weight: 700 !important;
        color: #ffffff !important;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }
    #modal-copiar-doc .modal-header .close {
        float: none !important;
        margin: 0 !important;
        color: #ffffff !important;
        opacity: 0.9;
        text-shadow: none !important;
        font-size: 22px;
        line-height: 1;
    }
    #modal-copiar-doc .modal-body {
        padding: 16px !important;
        overflow-y: auto !important;
        overscroll-behavior: contain;
        box-sizing: border-box !important;
    }
    .copy-doc-banner {
        display: flex;
        flex-direction: column;
        gap: 3px;
        padding: 9px 12px;
        margin-bottom: 12px;
        border-radius: 8px;
        background: rgba(148, 163, 184, 0.14);
        border: 1px solid rgba(148, 163, 184, 0.34);
        font-size: 12.5px;
        line-height: 1.35;
        word-break: break-word;
    }
    .copy-doc-question {
        display: block;
        margin: 0 0 8px 0 !important;
        font-size: 13px;
        font-weight: 700;
    }
    .copy-doc-options {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        align-items: stretch;
    }
    .copy-doc-opt {
        display: flex !important;
        align-items: flex-start !important;
        gap: 8px;
        margin: 0 !important;
        padding: 10px !important;
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, 0.42);
        background: rgba(148, 163, 184, 0.08);
        cursor: pointer;
        box-sizing: border-box;
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    .copy-doc-opt:hover {
        border-color: #0284c7;
    }
    .copy-doc-opt.is-selected {
        border-color: #0284c7;
        background: rgba(14, 165, 233, 0.12);
    }
    .copy-doc-opt input[type="radio"] {
        margin: 2px 0 0 0 !important;
        flex-shrink: 0;
    }
    .copy-doc-opt-text {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }
    .copy-doc-opt-text strong {
        font-size: 12.5px;
        font-weight: 700;
        line-height: 1.25;
    }
    .copy-doc-opt-text small {
        font-size: 11.5px;
        opacity: 0.8;
        line-height: 1.25;
    }
    .copy-doc-checks {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        margin-top: 10px;
    }
    .copy-doc-check {
        display: flex !important;
        align-items: center !important;
        gap: 8px;
        margin: 0 !important;
        padding: 8px 10px !important;
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, 0.36);
        background: rgba(148, 163, 184, 0.06);
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        box-sizing: border-box;
    }
    .copy-doc-check input[type="checkbox"] {
        margin: 0 !important;
        flex-shrink: 0;
    }
    .copy-doc-error {
        margin-top: 10px;
        font-size: 12px;
        font-weight: 600;
        color: #dc2626;
        display: none;
    }
    #modal-copiar-doc .modal-footer {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        justify-content: flex-end !important;
        gap: 8px !important;
        padding: 10px 16px !important;
        margin: 0 !important;
    }
    #modal-copiar-doc .modal-footer::before,
    #modal-copiar-doc .modal-footer::after {
        display: none !important;
        content: none !important;
    }
    #modal-copiar-doc .modal-footer .button.btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        width: auto !important;
        min-width: 0 !important;
        max-width: none !important;
        height: 34px !important;
        margin: 0 !important;
        padding: 0 !important;
        box-sizing: border-box !important;
    }
    #modal-copiar-doc .modal-footer .button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100% !important;
        padding: 0 10px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    #modal-copiar-doc .modal-footer .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        height: 100% !important;
        padding: 0 12px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        white-space: nowrap !important;
    }
    html.mapos-theme-dark #modal-copiar-doc.modal {
        background: #1e293b;
        color: #f1f5f9;
        border: 1px solid rgba(148, 163, 184, 0.3);
    }
    html.mapos-theme-dark #modal-copiar-doc .copy-doc-check {
        background: rgba(15, 23, 42, 0.55);
        border-color: rgba(148, 163, 184, 0.28);
        color: #e2e8f0;
    }
    html.mapos-theme-dark #modal-copiar-doc .modal-footer {
        background: #0f172a;
        border-top-color: rgba(148, 163, 184, 0.25);
    }
    @media (max-width: 480px) {
        .copy-doc-checks {
            grid-template-columns: minmax(0, 1fr);
        }
        #modal-copiar-doc .modal-footer {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(0, 1fr)) !important;
            gap: 8px !important;
        }
        #modal-copiar-doc .modal-footer .button.btn {
            width: 100% !important;
            justify-content: flex-start !important;
        }
    }
    @media (max-width: 340px) {
        .copy-doc-options {
            grid-template-columns: minmax(0, 1fr);
        }
    }
</style>

<div id="modal-copiar-doc" class="modal hide fade" tabindex="-1" role="dialog" aria-hidden="true">
    <form id="formCopiarDoc" action="<?= $docUrl ?>" method="post">
        <div class="modal-header">
            <h5><i class="bx bx-copy"></i> <?= htmlspecialchars($docTitulo, ENT_QUOTES, 'UTF-8') ?></h5>
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="copiarDocId" name="id" value="" />
            <div class="copy-doc-banner">
                <strong id="copiarDocTitleBanner"><?= htmlspecialchars($docPrefix, ENT_QUOTES, 'UTF-8') ?></strong>
                <span id="copiarDocClienteBanner"></span>
            </div>
            <span class="copy-doc-question">Qual data deseja usar na cópia?</span>
            <div class="copy-doc-options">
                <label class="copy-doc-opt is-selected">
                    <input type="radio" name="copiar_usar_data" value="atual" checked />
                    <span class="copy-doc-opt-text">
                        <strong>Data atual</strong>
                        <small id="copiarDocDataAtualHint"><?= date('d/m/Y') ?></small>
                    </span>
                </label>
                <label class="copy-doc-opt">
                    <input type="radio" name="copiar_usar_data" value="antiga" />
                    <span class="copy-doc-opt-text">
                        <strong>Data antiga</strong>
                        <small id="copiarDocDataAntigaHint">—</small>
                    </span>
                </label>
            </div>
            <div class="copy-doc-checks">
                <label class="copy-doc-check">
                    <input type="checkbox" id="copiarDocObs" name="copiar_observacoes" value="1" checked />
                    <span>Copiar observações</span>
                </label>
                <label class="copy-doc-check">
                    <input type="checkbox" id="copiarDocGarantia" name="copiar_garantia" value="1" checked />
                    <span>Copiar garantia</span>
                </label>
            </div>
            <div class="copy-doc-error" id="copiarDocErrorMsg"></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-success" id="btnConfirmarCopiarDoc">
                <span class="button__icon"><i class="bx bx-copy"></i></span>
                <span class="button__text2">Confirmar Cópia</span>
            </button>
        </div>
    </form>
</div>

<script type="text/javascript">
    (function () {
        var DOC_PREFIX = <?= json_encode($docPrefix) ?>;
        var URL_COPIAR_DOC = <?= json_encode($docUrl) ?>;
        var BTN_SELECTOR = <?= json_encode($btnSelector) ?>;

        function syncCopyDocDateUi() {
            $('#modal-copiar-doc .copy-doc-opt').removeClass('is-selected');
            $('#modal-copiar-doc input[name="copiar_usar_data"]:checked').closest('.copy-doc-opt').addClass('is-selected');
        }

        $(document).ready(function () {
            var $modal = $('#modal-copiar-doc');
            if (!$modal.length) return;
            $modal.appendTo('body');

            $modal.on('show show.bs.modal shown shown.bs.modal', function () {
                $('html, body').addClass('mapos-copy-doc-open mapos-copy-doc-backdrop-lock');
            }).on('hidden hidden.bs.modal', function () {
                $('html, body').removeClass('mapos-copy-doc-open mapos-copy-doc-backdrop-lock');
            });

            $(document).on('change', '#modal-copiar-doc input[name="copiar_usar_data"]', syncCopyDocDateUi);

            $(document).on('click', BTN_SELECTOR, function (e) {
                e.preventDefault();
                e.stopPropagation();
                var $btn = $(this);
                if ($btn.hasClass('is-disabled-action') || $btn.prop('disabled')) return;

                var docId = parseInt($btn.attr('data-id'), 10) || 0;
                if (docId <= 0) return;

                var cliente = $.trim($btn.attr('data-cliente') || '');
                var dataOrig = $.trim($btn.attr('data-data-origem') || '') || '—';

                if (window.MaposDotsMenu && typeof window.MaposDotsMenu.closeAll === 'function') {
                    window.MaposDotsMenu.closeAll();
                }
                $('.mapos-dots-menu.open').removeClass('open');
                $('.btn-mapos-dots.active').removeClass('active');

                $('#copiarDocId').val(docId);
                $('#copiarDocTitleBanner').text(DOC_PREFIX + ' #' + docId);
                $('#copiarDocClienteBanner').text(cliente);
                $('#copiarDocDataAntigaHint').text(dataOrig);
                $('#modal-copiar-doc input[name="copiar_usar_data"][value="atual"]').prop('checked', true);
                $('#copiarDocObs, #copiarDocGarantia').prop('checked', true);
                syncCopyDocDateUi();
                $('#copiarDocErrorMsg').hide().text('');
                $('#btnConfirmarCopiarDoc').prop('disabled', false);
                $modal.modal('show');
            });

            $('#formCopiarDoc').on('submit', function (e) {
                e.preventDefault();
                var $btn = $('#btnConfirmarCopiarDoc');
                if ($btn.prop('disabled')) return;

                var docId = parseInt($('#copiarDocId').val(), 10) || 0;
                var usarData = $('#modal-copiar-doc input[name="copiar_usar_data"]:checked').val() === 'antiga' ? 'antiga' : 'atual';
                if (docId <= 0) return;

                $btn.prop('disabled', true);
                $('#copiarDocErrorMsg').hide();

                $.ajax({
                    url: URL_COPIAR_DOC,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        id: docId,
                        usar_data: usarData,
                        copiar_observacoes: $('#copiarDocObs').is(':checked') ? 1 : 0,
                        copiar_garantia: $('#copiarDocGarantia').is(':checked') ? 1 : 0
                    }
                }).done(function (resp) {
                    if (resp && resp.result) {
                        $modal.modal('hide');
                        if (resp.redirect) {
                            window.location.href = resp.redirect;
                        } else {
                            window.location.reload();
                        }
                    } else {
                        $('#copiarDocErrorMsg').text((resp && resp.message) || 'Não foi possível copiar.').show();
                        $btn.prop('disabled', false);
                    }
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação ao copiar.';
                    $('#copiarDocErrorMsg').text(msg).show();
                    $btn.prop('disabled', false);
                });
            });
        });
    })();
</script>
