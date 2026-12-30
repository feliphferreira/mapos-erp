<?php
defined('BASEPATH') or exit('No direct script access allowed');
?>
<style>
    .ml-net-modal {
        width: min(680px, calc(100vw - 20px)) !important;
        max-width: 680px !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        margin: 0 !important;
        transform: translateX(-50%) !important;
        top: 28px !important;
        border: none !important;
        border-radius: 14px !important;
        box-shadow: 0 22px 58px rgba(15, 23, 42, 0.28) !important;
        overflow: hidden;
        box-sizing: border-box;
        background-color: #ffffff !important;
        z-index: 100035 !important;
    }
    .ml-net-modal.in {
        opacity: 1 !important;
        z-index: 100035 !important;
    }
    body.ml-net-modal-open .modal-backdrop {
        z-index: 100030 !important;
    }
    .ml-net-modal .modal-header {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        color: #f8fafc;
        border-bottom: none;
        padding: 13px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .ml-net-modal .modal-header h5 {
        margin: 0;
        font-size: 15px;
        font-weight: 700;
        color: #f8fafc;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .ml-net-modal .modal-header h5 i {
        color: #38bdf8;
        font-size: 19px;
    }
    .ml-net-modal .modal-header .close {
        color: #cbd5e1;
        opacity: 1;
        text-shadow: none;
        margin: 0;
        padding: 4px 8px;
    }
    .ml-net-modal .modal-body {
        max-height: calc(100vh - 176px);
        overflow-y: auto;
        overflow-x: hidden;
        padding: 16px 18px;
        box-sizing: border-box;
    }
    .ml-net-search-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 8px;
        align-items: center;
        margin-bottom: 14px;
    }
    .ml-net-search-row input[type="text"] {
        width: 100% !important;
        height: 38px !important;
        min-height: 38px !important;
        margin: 0 !important;
        padding: 0 12px !important;
        border: 1.5px solid #cbd5e1 !important;
        border-radius: 8px !important;
        background: #ffffff !important;
        color: #0f172a !important;
        box-sizing: border-box !important;
    }
    .ml-net-search-row .button.btn {
        height: 38px !important;
        margin: 0 !important;
        min-width: 108px !important;
        padding: 0 !important;
        border-radius: 8px !important;
    }
    .ml-net-results {
        display: flex;
        flex-direction: column;
        gap: 11px;
    }
    .ml-net-store-box {
        border: 1.5px solid #cbd5e1;
        border-radius: 11px;
        padding: 12px 14px;
        background: #f8fafc;
        box-sizing: border-box;
    }
    .ml-net-store-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 8px;
        flex-wrap: wrap;
    }
    .ml-net-store-title {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 13.5px;
        font-weight: 800;
        color: #0f172a;
    }
    .ml-net-sigla {
        padding: 2px 7px;
        border-radius: 5px;
        color: #fff;
        font-size: 10.5px;
        font-weight: 800;
    }
    .ml-net-item {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 10px;
        border-radius: 8px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        margin-top: 6px;
        box-sizing: border-box;
    }
    .ml-net-item-info {
        min-width: 0;
        flex: 1 1 auto;
    }
    .ml-net-item-name {
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
        word-break: break-word;
    }
    .ml-net-vars {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-top: 5px;
    }
    .ml-net-var-pill {
        font-size: 11px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #cbd5e1;
    }
    .ml-net-qty {
        flex: 0 0 auto;
        font-size: 12px;
        font-weight: 800;
        padding: 3px 10px;
        border-radius: 999px;
        white-space: nowrap;
    }
    .ml-net-qty.is-ok { background: #dcfce7; color: #166534; }
    .ml-net-qty.is-low { background: #fef3c7; color: #92400e; }
    .ml-net-qty.is-zero { background: #fee2e2; color: #991b1b; }
    .ml-net-empty {
        text-align: center;
        padding: 16px 12px;
        font-size: 12.5px;
        color: #64748b;
        border: 1px dashed #cbd5e1;
        border-radius: 9px;
    }
    .ml-net-stock-trigger {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-left: 8px;
        padding: 2px 9px;
        height: 22px;
        border-radius: 999px;
        border: 1px solid #93c5fd;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 11px;
        font-weight: 700;
        line-height: 1;
        cursor: pointer;
        vertical-align: middle;
        white-space: nowrap;
    }
    .ml-net-stock-trigger:hover {
        background: #dbeafe;
        border-color: #3b82f6;
    }
    .ml-net-modal .modal-footer {
        padding: 11px 16px;
        display: flex;
        justify-content: flex-end;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
    }
    .ml-net-modal .modal-footer::before,
    .ml-net-modal .modal-footer::after {
        display: none !important;
        content: none !important;
    }
    .ml-net-modal .modal-footer .button.btn {
        height: 36px !important;
        margin: 0 !important;
        min-width: 120px !important;
        padding: 0 !important;
        border-radius: 8px !important;
    }
    html.mapos-theme-dark .ml-net-modal,
    html.mapos-theme-dark .ml-net-modal .modal-body {
        background: #141925;
        color: #e2e8f0;
    }
    html.mapos-theme-dark .ml-net-modal .modal-footer {
        background: #0f172a;
        border-top-color: #334155;
    }
    html.mapos-theme-dark .ml-net-search-row input[type="text"],
    html.mapos-theme-dark .ml-net-item {
        background: #1e2433 !important;
        border-color: #475569 !important;
        color: #f1f5f9 !important;
    }
    html.mapos-theme-dark .ml-net-store-box {
        background: #0f172a;
        border-color: #334155;
    }
    html.mapos-theme-dark .ml-net-store-title,
    html.mapos-theme-dark .ml-net-item-name {
        color: #f1f5f9;
    }
    html.mapos-theme-dark .ml-net-var-pill {
        background: #1e293b;
        border-color: #334155;
        color: #e2e8f0;
    }
    html.mapos-theme-dark .ml-net-stock-trigger {
        background: rgba(37, 99, 235, 0.22);
        border-color: rgba(96, 165, 250, 0.5);
        color: #93c5fd;
    }
    @media (max-width: 680px) {
        .ml-net-modal {
            width: calc(100vw - 14px) !important;
            top: 10px !important;
        }
        .ml-net-modal .modal-body {
            padding: 12px;
            max-height: calc(100vh - 150px);
        }
        .ml-net-modal .modal-footer .button.btn {
            width: 100% !important;
        }
    }
</style>

<div id="modalMlEstoqueRede" class="modal hide fade ml-net-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <h5><i class="bx bx-buildings"></i> Estoque na Rede</h5>
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
    </div>
    <div class="modal-body">
        <div class="ml-net-search-row">
            <input type="text" id="mlNetStockQuery" placeholder="Digite nome ou código de barras do produto" autocomplete="off">
            <button type="button" class="button btn btn-info" id="btnMlNetStockSearch">
                <span class="button__icon"><i class="bx bx-search"></i></span>
                <span class="button__text2">Consultar</span>
            </button>
        </div>
        <div id="mlNetStockResults" class="ml-net-results">
            <div class="ml-net-empty">Busque um produto para verificar o saldo disponível nas outras unidades.</div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn btn-inverse" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Fechar</span>
        </button>
    </div>
</div>

<script>
(function () {
    function escNet(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function executarBuscaRede(produtoId) {
        var q = jQuery.trim(jQuery('#mlNetStockQuery').val() || '');
        var $out = jQuery('#mlNetStockResults');
        if (!produtoId && q.length < 2) {
            $out.html('<div class="ml-net-empty">Digite ao menos 2 caracteres para pesquisar.</div>');
            return;
        }
        $out.html('<div class="ml-net-empty">Consultando todas as unidades...</div>');
        jQuery.getJSON('<?= site_url('multilojas/consultarEstoqueRede') ?>', {
            q: q,
            produto_id: produtoId || 0
        }, function (res) {
            if (!res || !res.result || !Array.isArray(res.lojas)) {
                $out.html('<div class="ml-net-empty">' + escNet((res && res.message) || 'Não foi possível consultar.') + '</div>');
                return;
            }
            if (res.termo && !q) {
                jQuery('#mlNetStockQuery').val(res.termo);
            }
            var html = '';
            res.lojas.forEach(function (l) {
                var cor = /^#[0-9a-fA-F]{6}$/.test(String(l.cor || '')) ? String(l.cor) : '#2563eb';
                html += '<div class="ml-net-store-box">' +
                    '<div class="ml-net-store-head">' +
                    '<span class="ml-net-store-title"><span class="ml-net-sigla" style="background:' + cor + ';">' + escNet(l.sigla) + '</span>' + escNet(l.nome) + '</span>' +
                    (l.is_atual ? '<span style="font-size:11px;font-weight:700;color:#2563eb;">Unidade atual</span>' : (!l.db_online ? '<span style="font-size:11px;font-weight:700;color:#dc2626;">Indisponível</span>' : '')) +
                    '</div>';
                if (!l.itens || !l.itens.length) {
                    html += '<div style="font-size:12px;color:#64748b;">Nenhum item encontrado nesta unidade.</div>';
                } else {
                    l.itens.forEach(function (it) {
                        var est = parseInt(it.estoque, 10) || 0;
                        var cls = est <= 0 ? 'is-zero' : (est <= 3 ? 'is-low' : 'is-ok');
                        var varsHtml = '';
                        if (Array.isArray(it.variacoes) && it.variacoes.length) {
                            varsHtml = '<div class="ml-net-vars">';
                            it.variacoes.forEach(function (v) {
                                varsHtml += '<span class="ml-net-var-pill">' + escNet(v.nome) + ': <b>' + escNet(v.estoque) + '</b></span>';
                            });
                            varsHtml += '</div>';
                        }
                        html += '<div class="ml-net-item">' +
                            '<div class="ml-net-item-info"><div class="ml-net-item-name">' + escNet(it.descricao) + '</div>' + varsHtml + '</div>' +
                            '<span class="ml-net-qty ' + cls + '">' + escNet(est) + ' ' + escNet(it.unidade || 'UN') + '</span>' +
                            '</div>';
                    });
                }
                html += '</div>';
            });
            $out.html(html);
        }).fail(function (xhr) {
            var msg = 'Erro ao consultar estoque na rede.';
            try { msg = JSON.parse(xhr.responseText).message || msg; } catch (e) {}
            $out.html('<div class="ml-net-empty">' + escNet(msg) + '</div>');
        });
    }

    window.MaposAbrirEstoqueRede = function (termoInicial, produtoId) {
        var $m = jQuery('#modalMlEstoqueRede');
        if ($m.parent()[0] !== document.body) {
            $m.appendTo(document.body);
        }
        jQuery('#mlNetStockQuery').val(termoInicial || '');
        $m.modal('show');
        if (produtoId || (termoInicial && termoInicial.length >= 2)) {
            executarBuscaRede(produtoId || 0);
        }
        setTimeout(function () { jQuery('#mlNetStockQuery').focus(); }, 180);
    };

    jQuery(function () {
        jQuery('#modalMlEstoqueRede').on('show shown hide hidden', function (e) {
            if (e.type === 'show' || e.type === 'shown') {
                jQuery('body').addClass('ml-net-modal-open');
                jQuery('html, body').css('overflow', 'hidden');
            } else if (e.type === 'hidden') {
                jQuery('body').removeClass('ml-net-modal-open');
                if (!jQuery('.modal.in').length) {
                    jQuery('html, body').css('overflow', '');
                }
            }
        });
        jQuery(document).on('click', '.ml-net-stock-trigger', function (e) {
            e.preventDefault();
            var srcSel = jQuery(this).attr('data-source') || '';
            var prodIdSel = jQuery(this).attr('data-prod-id-source') || '';
            var termo = srcSel ? (jQuery(srcSel).val() || '') : '';
            var pid = prodIdSel ? (parseInt(jQuery(prodIdSel).val(), 10) || 0) : 0;
            window.MaposAbrirEstoqueRede(termo, pid);
        });
        jQuery('#btnMlNetStockSearch').on('click', function () {
            executarBuscaRede(0);
        });
        jQuery('#mlNetStockQuery').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                executarBuscaRede(0);
            }
        });
    });
})();
</script>
