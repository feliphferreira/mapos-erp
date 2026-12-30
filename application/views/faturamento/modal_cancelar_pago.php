<?php
if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}
$appThemeCcp = (string) ($configuration['app_theme'] ?? '');
$isDarkCcp = in_array($appThemeCcp, ['puredark', 'darkviolet', 'darkorange'], true);
?>
<style>
    html.ccp-modal-open,
    body.ccp-modal-open {
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }

    html.ccp-modal-open .modal-backdrop,
    body.ccp-modal-open .modal-backdrop {
        z-index: 100010 !important;
    }

    #modal-cancelar-pago.ccp-modal {
        position: fixed !important;
        top: 50% !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        width: min(560px, calc(100vw - 24px)) !important;
        max-width: calc(100vw - 24px) !important;
        max-height: calc(100dvh - 24px) !important;
        margin: 0 !important;
        transform: translate(-50%, -50%) !important;
        transition: opacity 0.2s ease !important;
        z-index: 100020 !important;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid rgba(15, 23, 42, 0.16);
        box-shadow: 0 18px 45px rgba(15, 23, 42, 0.35);
        background: #ffffff;
        color: #1e293b;
        overscroll-behavior: contain;
    }

    #modal-cancelar-pago.ccp-modal.ccp-dark {
        background: #1e2230;
        color: #e2e8f0;
        border-color: rgba(148, 163, 184, 0.24);
    }

    #modal-cancelar-pago.ccp-modal.hide:not(.in) {
        display: none !important;
    }

    #modal-cancelar-pago.ccp-modal.in {
        display: flex !important;
        flex-direction: column !important;
    }

    #modal-cancelar-pago * {
        box-sizing: border-box;
    }

    #modal-cancelar-pago .modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 18px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        flex-shrink: 0;
    }

    #modal-cancelar-pago.ccp-dark .modal-header {
        background: #171a26;
        border-bottom-color: rgba(148, 163, 184, 0.18);
    }

    #modal-cancelar-pago .modal-header h3 {
        margin: 0;
        font-size: 15.5px;
        font-weight: 700;
        line-height: 1.3;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    #modal-cancelar-pago.ccp-dark .modal-header h3 {
        color: #f8fafc;
    }

    #modal-cancelar-pago .modal-header h3 i {
        font-size: 20px;
        color: #ef4444;
    }

    #modal-cancelar-pago .modal-header .close {
        margin: 0;
        font-size: 22px;
        line-height: 1;
        color: #64748b;
        opacity: 0.75;
    }

    #modal-cancelar-pago.ccp-dark .modal-header .close {
        color: #cbd5e1;
        text-shadow: none;
    }

    #modal-cancelar-pago .modal-header .close:hover {
        opacity: 1;
    }

    #modal-cancelar-pago .modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto !important;
        overscroll-behavior: contain !important;
        padding: 14px 18px;
        max-height: calc(85dvh - 120px) !important;
    }

    .ccp-summary {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
        margin-bottom: 12px;
    }

    .ccp-stat {
        padding: 9px 11px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        min-width: 0;
    }

    .ccp-dark .ccp-stat {
        background: rgba(255, 255, 255, 0.04);
        border-color: rgba(148, 163, 184, 0.18);
    }

    .ccp-stat small {
        display: block;
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
        margin-bottom: 3px;
    }

    .ccp-dark .ccp-stat small {
        color: #94a3b8;
    }

    .ccp-stat strong {
        display: block;
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .ccp-dark .ccp-stat strong {
        color: #f8fafc;
    }

    .ccp-stat.is-paid strong {
        color: #16a34a;
    }

    .ccp-dark .ccp-stat.is-paid strong {
        color: #4ade80;
    }

    .ccp-note {
        font-size: 12px;
        line-height: 1.4;
        padding: 8px 11px;
        border-radius: 7px;
        background: rgba(245, 158, 11, 0.1);
        border: 1px solid rgba(245, 158, 11, 0.35);
        color: #92400e;
        margin-bottom: 12px;
    }

    .ccp-dark .ccp-note {
        color: #fcd34d;
        background: rgba(245, 158, 11, 0.12);
    }

    .ccp-section-title {
        font-size: 12.5px;
        font-weight: 700;
        color: #334155;
        margin: 0 0 8px;
    }

    .ccp-dark .ccp-section-title {
        color: #e2e8f0;
    }

    .ccp-choices {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 12px;
    }

    .ccp-choice-card {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        padding: 11px 12px;
        border-radius: 8px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        cursor: pointer;
        margin: 0;
        transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ccp-dark .ccp-choice-card {
        background: rgba(255, 255, 255, 0.03);
        border-color: rgba(148, 163, 184, 0.28);
    }

    .ccp-choice-card input[type="radio"] {
        margin: 2px 0 0;
        flex-shrink: 0;
    }

    .ccp-choice-card.is-active {
        border-color: #0284c7;
        background: rgba(14, 165, 233, 0.07);
        box-shadow: 0 0 0 2px rgba(14, 165, 233, 0.15);
    }

    .ccp-dark .ccp-choice-card.is-active {
        border-color: #38bdf8;
        background: rgba(56, 189, 248, 0.12);
    }

    .ccp-choice-title {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 2px;
    }

    .ccp-dark .ccp-choice-title {
        color: #f8fafc;
    }

    .ccp-choice-sub {
        display: block;
        font-size: 11.5px;
        line-height: 1.35;
        color: #64748b;
    }

    .ccp-dark .ccp-choice-sub {
        color: #94a3b8;
    }

    .ccp-debitos-box {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 10px 12px;
        margin-bottom: 12px;
        background: #f8fafc;
    }

    .ccp-dark .ccp-debitos-box {
        background: rgba(255, 255, 255, 0.03);
        border-color: rgba(148, 163, 184, 0.24);
    }

    .ccp-debitos-check {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        cursor: pointer;
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
    }

    .ccp-dark .ccp-debitos-check {
        color: #f8fafc;
    }

    .ccp-debitos-check input[type="checkbox"] {
        margin: 0;
        flex-shrink: 0;
    }

    .ccp-debitos-list {
        margin-top: 8px;
        max-height: 120px;
        overflow-y: auto;
        border-top: 1px dashed rgba(148, 163, 184, 0.35);
        padding-top: 6px;
    }

    .ccp-debito-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 4px 0;
        font-size: 11.8px;
        border-bottom: 1px dotted rgba(148, 163, 184, 0.25);
    }

    .ccp-debito-row:last-child {
        border-bottom: none;
    }

    .ccp-debito-desc {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        color: #475569;
    }

    .ccp-dark .ccp-debito-desc {
        color: #cbd5e1;
    }

    .ccp-debito-val {
        flex-shrink: 0;
        font-weight: 700;
        color: #dc2626;
    }

    .ccp-dark .ccp-debito-val {
        color: #f87171;
    }

    .ccp-preview {
        border-radius: 8px;
        padding: 10px 12px;
        border: 1px solid #bae6fd;
        background: #f0f9ff;
        font-size: 12.5px;
    }

    .ccp-dark .ccp-preview {
        background: rgba(14, 165, 233, 0.12);
        border-color: rgba(56, 189, 248, 0.3);
    }

    .ccp-preview-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 2px 0;
    }

    .ccp-preview-row.is-total {
        margin-top: 4px;
        padding-top: 6px;
        border-top: 1px solid rgba(14, 165, 233, 0.25);
        font-weight: 700;
        font-size: 13.5px;
        color: #0369a1;
    }

    .ccp-dark .ccp-preview-row.is-total {
        color: #38bdf8;
    }

    #modal-cancelar-pago .modal-footer {
        display: flex !important;
        align-items: center !important;
        justify-content: flex-end !important;
        gap: 10px !important;
        padding: 12px 18px !important;
        background: #f8fafc !important;
        border-top: 1px solid #e2e8f0 !important;
        margin: 0 !important;
        flex-shrink: 0;
    }

    #modal-cancelar-pago.ccp-dark .modal-footer {
        background: #171a26 !important;
        border-top-color: rgba(148, 163, 184, 0.18) !important;
    }

    #modal-cancelar-pago .modal-footer::before,
    #modal-cancelar-pago .modal-footer::after {
        display: none !important;
        content: none !important;
    }

    #modal-cancelar-pago .modal-footer .button.btn {
        margin: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        height: 36px !important;
        min-height: 36px !important;
        min-width: 0 !important;
        max-width: none !important;
        padding: 0 12px 0 0 !important;
        overflow: hidden !important;
    }

    #modal-cancelar-pago .modal-footer .button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100% !important;
        padding: 0 10px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    #modal-cancelar-pago .modal-footer .button.btn .button__text2 {
        display: block !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
        text-align: center !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        line-height: 36px !important;
        padding: 0 4px 0 8px !important;
    }

    @media (max-width: 600px) {
        .ccp-summary {
            grid-template-columns: minmax(0, 1fr);
        }
        .ccp-choices {
            grid-template-columns: minmax(0, 1fr);
        }
        #modal-cancelar-pago .modal-footer {
            padding: 10px 12px !important;
        }
        #modal-cancelar-pago .modal-footer .button.btn {
            flex: 1 1 50% !important;
        }
    }
</style>

<div id="modal-cancelar-pago" class="modal hide fade ccp-modal<?= $isDarkCcp ? ' ccp-dark' : '' ?>" tabindex="-1" role="dialog" aria-labelledby="ccpTitulo" aria-hidden="true">
    <div class="modal-header">
        <h3 id="ccpTitulo"><i class="bx bx-error-circle"></i> <span id="ccpTituloTxt">Cancelar Documento Pago</span></h3>
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
    </div>

    <div class="modal-body">
        <div class="ccp-summary">
            <div class="ccp-stat">
                <small>Cliente</small>
                <strong id="ccpClienteNome">—</strong>
            </div>
            <div class="ccp-stat is-paid">
                <small>Valor Pago</small>
                <strong id="ccpValorPago">R$ 0,00</strong>
            </div>
            <div class="ccp-stat">
                <small>Crédito Atual</small>
                <strong id="ccpSaldoAtual">R$ 0,00</strong>
            </div>
        </div>

        <div class="ccp-note" id="ccpNotaPendente" style="display:none;"></div>
        <div class="ccp-note" id="ccpNotaConsumidorFinal" style="display:none;">
            Cliente marcado como <strong>Consumidor Final</strong>. Caso prefira manter crédito vinculado a um cadastro específico, selecione o cliente antes ou utilize a devolução em dinheiro.
        </div>

        <p class="ccp-section-title">Como deseja tratar o valor já pago neste documento?</p>
        <div class="ccp-choices" id="ccpChoices">
            <label class="ccp-choice-card is-active" id="ccpCardCredito">
                <input type="radio" name="ccp_destino" value="credito" checked>
                <span>
                    <span class="ccp-choice-title"><i class="bx bx-wallet"></i> Colocar em crédito</span>
                    <span class="ccp-choice-sub">Adiciona ao saldo do cliente para futuras compras ou serviços.</span>
                </span>
            </label>
            <label class="ccp-choice-card" id="ccpCardDevolucao">
                <input type="radio" name="ccp_destino" value="devolucao">
                <span>
                    <span class="ccp-choice-title"><i class="bx bx-money"></i> Devolver dinheiro</span>
                    <span class="ccp-choice-sub">Estorna o lançamento sem gerar crédito no saldo do cliente.</span>
                </span>
            </label>
        </div>

        <div class="ccp-debitos-box" id="ccpDebitosBox" style="display:none;">
            <label class="ccp-debitos-check">
                <input type="checkbox" id="ccpAbaterDebitos" checked>
                <span>Descontar débitos em aberto do cliente (<span id="ccpDebitosTotalTxt">R$ 0,00</span>)</span>
            </label>
            <div class="ccp-debitos-list" id="ccpDebitosList"></div>
        </div>

        <div class="ccp-preview" id="ccpPreviewBox"></div>
    </div>

    <div class="modal-footer">
        <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true" id="ccpBtnVoltar">
            <span class="button__icon"><i class="bx bx-x"></i></span><span class="button__text2">Voltar</span>
        </button>
        <button type="button" class="button btn btn-danger" id="ccpBtnConfirmar">
            <span class="button__icon"><i class="bx bx-check"></i></span><span class="button__text2">Confirmar</span>
        </button>
    </div>
</div>

<script type="text/javascript">
(function ($) {
    var $modal = $('#modal-cancelar-pago');
    if ($modal.length && $modal.parent()[0] !== document.body) {
        $modal.appendTo(document.body);
    }

    var state = {
        dados: null,
        onConfirmar: null
    };

    function brl(v) {
        return 'R$ ' + Number(v || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function esc(s) {
        return $('<div>').text(s === null || s === undefined ? '' : String(s)).html();
    }

    function r2(n) {
        return Math.round((Number(n || 0) + 0.0000001) * 100) / 100;
    }

    function atualizarPreview() {
        var d = state.dados;
        if (!d) return;

        var destino = $('input[name="ccp_destino"]:checked').val() === 'devolucao' ? 'devolucao' : 'credito';
        $('#ccpCardCredito').toggleClass('is-active', destino === 'credito');
        $('#ccpCardDevolucao').toggleClass('is-active', destino === 'devolucao');

        var temDebitos = Array.isArray(d.debitos_abertos) && d.debitos_abertos.length > 0;
        $('#ccpDebitosBox').toggle(destino === 'credito' && temDebitos);

        var html = '';
        if (destino === 'devolucao') {
            html += '<div class="ccp-preview-row"><span>Valor a devolver ao cliente</span><strong>' + brl(d.valor_pago) + '</strong></div>';
            html += '<div class="ccp-preview-row is-total"><span>Saldo final de crédito</span><span>' + brl(d.saldo_credito_atual) + '</span></div>';
        } else {
            var saldoComCredito = r2(d.saldo_credito_atual + d.valor_pago);
            var abater = (temDebitos && $('#ccpAbaterDebitos').is(':checked')) ? r2(Math.min(saldoComCredito, d.total_debitos)) : 0;
            var saldoFinal = r2(saldoComCredito - abater);
            var debitosRest = r2(d.total_debitos - abater);

            html += '<div class="ccp-preview-row"><span>Crédito gerado pelo cancelamento</span><strong>+ ' + brl(d.valor_pago) + '</strong></div>';
            if (abater > 0) {
                html += '<div class="ccp-preview-row"><span>Desconto automático de débitos</span><strong>− ' + brl(abater) + '</strong></div>';
                if (debitosRest > 0) {
                    html += '<div class="ccp-preview-row"><span>Débitos restantes em aberto</span><strong>' + brl(debitosRest) + '</strong></div>';
                }
            }
            html += '<div class="ccp-preview-row is-total"><span>Saldo final do cliente</span><span>' + brl(saldoFinal) + '</span></div>';
        }
        if (Number(d.despesa_paga || 0) > 0.009) {
            var despInfo = Number(d.outras_despesas_pendentes_total || 0) > 0.009
                ? ('Estorna e abate em pendentes (' + brl(d.despesa_paga) + ')')
                : ('Estorna ' + brl(d.despesa_paga));
            html += '<div class="ccp-preview-row"><span>Despesa já paga a estornar</span><strong>' + despInfo + '</strong></div>';
        }
        $('#ccpPreviewBox').html(html);
    }

    $modal.on('show', function (e) {
        if (e.target !== this) return;
        if ($modal.parent()[0] !== document.body) {
            $modal.appendTo(document.body);
        }
        $('html, body').addClass('ccp-modal-open');
    }).on('hidden', function (e) {
        if (e.target !== this) return;
        if ($('.modal.in').not('#modal-cancelar-pago').length === 0) {
            $('html, body').removeClass('ccp-modal-open');
        }
    });

    $modal.on('change', 'input[name="ccp_destino"], #ccpAbaterDebitos', atualizarPreview);

    $('#ccpBtnConfirmar').on('click', function () {
        if (!state.dados || typeof state.onConfirmar !== 'function') return;
        var destino = $('input[name="ccp_destino"]:checked').val() === 'devolucao' ? 'devolucao' : 'credito';
        var abater = destino === 'credito' && $('#ccpAbaterDebitos').is(':checked') ? 1 : 0;
        var cb = state.onConfirmar;
        $modal.modal('hide');
        cb({ destino: destino, abater_debitos: abater });
    });

    window.MaposCancelarPagoModal = {
        verificarEAbrir: function (opts) {
            opts = opts || {};
            $.getJSON(opts.urlDados).done(function (res) {
                if (!res || !res.result) {
                    Swal.fire('Atenção', (res && res.message) || 'Não foi possível consultar os dados financeiros deste documento.', 'error');
                    return;
                }
                if (!res.precisa_decisao) {
                    if (typeof opts.onSimples === 'function') opts.onSimples(res);
                    return;
                }

                state.dados = res;
                state.onConfirmar = opts.onConfirmar;

                $('#ccpTituloTxt').text('Cancelar ' + (res.titulo || opts.docLabel || 'Documento'));
                $('#ccpClienteNome').text(res.cliente_nome || 'Cliente').attr('title', res.cliente_nome || '');
                $('#ccpValorPago').text(brl(res.valor_pago));
                $('#ccpSaldoAtual').text(brl(res.saldo_credito_atual));

                if (Number(res.valor_pendente_doc || 0) > 0.009) {
                    $('#ccpNotaPendente').text('Este documento também possui ' + brl(res.valor_pendente_doc) + ' em aberto que será estornado com o cancelamento.').show();
                } else {
                    $('#ccpNotaPendente').hide();
                }
                $('#ccpNotaConsumidorFinal').toggle(Boolean(res.is_consumidor_final));

                $('input[name="ccp_destino"][value="credito"]').prop('checked', true);

                var lista = Array.isArray(res.debitos_abertos) ? res.debitos_abertos : [];
                $('#ccpDebitosTotalTxt').text(brl(res.total_debitos || 0));
                $('#ccpAbaterDebitos').prop('checked', !res.is_consumidor_final && lista.length > 0);

                var listHtml = '';
                lista.forEach(function (deb) {
                    listHtml += '<div class="ccp-debito-row">' +
                        '<span class="ccp-debito-desc" title="' + esc(deb.descricao) + '">' + esc(deb.descricao) + ' (Venc. ' + esc(deb.vencimento) + ')</span>' +
                        '<span class="ccp-debito-val">' + brl(deb.valor) + '</span>' +
                        '</div>';
                });
                $('#ccpDebitosList').html(listHtml);

                atualizarPreview();
                $modal.modal('show');
            }).fail(function () {
                Swal.fire('Erro!', 'Erro de comunicação ao verificar pagamentos do documento.', 'error');
            });
        }
    };
})(jQuery);
</script>
