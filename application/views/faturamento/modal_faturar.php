<?php
/**
 * Modal de faturamento compartilhado (Vendas, O.S. e PDV) — arquitetura Zero-Scroll ERP.
 *
 * Espera $fat = [
 *   'tipo' => 'venda'|'os', 'id' => int, 'titulo' => string, 'descricao' => string,
 *   'cliente' => string, 'clientes_id' => int, 'total' => float,
 *   'tipo_desconto' => 'real'|'porcento', 'desconto' => float,
 *   'url_faturar' => string, 'url_dados' => string, 'id_field' => 'vendas_id'|'os_id'
 * ]
 */
$fatFormas = ['Dinheiro', 'Pix', 'Cartão de Crédito', 'Cartão de Débito', 'Boleto', 'Depósito', 'Cheque'];
$fatModo = $fat['modo'] ?? 'padrao';
$fatUrlClientes = site_url('clientes/buscarParaModal');
$fatUrlSaldoCliente = site_url('clientes/saldoJson');
$fatIsDark = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
if (! class_exists('Faturamento_lib', false)) {
    $this->load->library('Faturamento_lib');
}
$fatMaqCfg = Faturamento_lib::getConfigTaxasMaquininha($this->db);
?>
<style>
    /* Trava scroll da página enquanto aberto e mantém backdrop acima da sidebar */
    html.fat-modal-open,
    body.fat-modal-open {
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }
    html.fat-modal-open .modal-backdrop,
    body.fat-modal-open .modal-backdrop {
        z-index: 100045 !important;
    }

    /* Itens compartilhados com dropdown de clientes do PDV (#pdvCliDropdown) */
    .fat-cli-dropdown-head {
        padding: 7px 12px;
        font-size: 10.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        position: sticky;
        top: 0;
        z-index: 1;
    }
    .fat-cli-item {
        display: flex;
        flex-direction: column;
        gap: 2px;
        padding: 9px 12px;
        cursor: pointer;
        border-bottom: 1px solid #f1f5f9;
        text-align: left;
        transition: background-color 0.12s ease;
    }
    .fat-cli-item:last-child {
        border-bottom: none;
    }
    .fat-cli-item:hover,
    .fat-cli-item.is-active {
        background: #eff6ff;
    }
    .fat-cli-item.is-selected {
        background: #f0fdf4;
    }
    .fat-cli-item-main {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
    }
    .fat-cli-item-sub {
        font-size: 11px;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .fat-cli-badge {
        font-size: 10px;
        font-weight: 700;
        padding: 1px 7px;
        border-radius: 999px;
        background: #dcfce7;
        color: #166534;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .fat-cli-badge.is-credit {
        background: #e0f2fe;
        color: #0369a1;
    }
    .fat-cli-empty {
        padding: 16px 12px;
        font-size: 12.5px;
        color: #64748b;
        text-align: center;
    }

    /* Frame fixo Zero-Scroll: zero salto de altura ou forma ao alternar abas */
    #modal-faturar.fat-modal {
        position: fixed !important;
        top: 50% !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        width: min(600px, calc(100vw - 24px)) !important;
        max-width: calc(100vw - 24px) !important;
        height: min(660px, calc(var(--fat-vh, 100dvh) - 24px)) !important;
        max-height: calc(var(--fat-vh, 100dvh) - 24px) !important;
        margin: 0 !important;
        transform: translate(-50%, -50%) !important;
        transition: opacity 0.18s ease !important;
        z-index: 100050 !important;
        border-radius: 14px !important;
        overflow: hidden !important;
        border: 1px solid rgba(15, 23, 42, 0.14) !important;
        box-shadow: 0 22px 54px rgba(15, 23, 42, 0.28) !important;
        background: #f8fafc;
        overscroll-behavior: contain;
    }
    #modal-faturar.fat-modal.fade.in {
        top: 50% !important;
    }
    #modal-faturar.fat-modal.hide:not(.in) {
        display: none !important;
    }
    #modal-faturar.fat-modal.in {
        display: flex !important;
        flex-direction: column !important;
    }
    #modal-faturar * {
        box-sizing: border-box;
    }
    #modal-faturar form#formFaturar {
        display: flex !important;
        flex-direction: column !important;
        flex: 1 1 0 !important;
        min-height: 0 !important;
        height: 100% !important;
        margin: 0 !important;
        overflow: hidden !important;
    }

    /* Cabeçalho fixo */
    #modal-faturar .modal-header {
        flex: 0 0 auto !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 10px;
        padding: 13px 18px !important;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
    }
    #modal-faturar .modal-header h3 {
        font-size: 15.5px;
        font-weight: 800;
        line-height: 1.25;
        margin: 0;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    #modal-faturar .modal-header h3 i {
        font-size: 20px;
        color: #16a34a;
        flex: 0 0 auto;
    }
    #modal-faturar .modal-header .close {
        margin: 0 !important;
        font-size: 22px;
        line-height: 1;
        opacity: 0.55;
        color: #334155;
        text-shadow: none;
        padding: 2px 4px;
        flex: 0 0 auto;
    }
    #modal-faturar .modal-header .close:hover {
        opacity: 1;
    }

    /* Corpo Zero-Scroll: somente áreas internas rolam */
    #modal-faturar .modal-body {
        flex: 1 1 0 !important;
        min-height: 0 !important;
        max-height: none !important;
        overflow: hidden !important;
        display: flex !important;
        flex-direction: column !important;
        padding: 0 !important;
        margin: 0 !important;
        background: #f8fafc;
    }

    /* Faixa fixa: Total + 4 Abas em linha única arrastável */
    .fat-top-pinned {
        flex: 0 0 auto;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        padding: 12px 16px 10px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .fat-hero-amount {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: nowrap;
    }
    .fat-hero-label {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        white-space: nowrap;
    }
    .fat-hero-values {
        display: flex;
        align-items: baseline;
        gap: 8px;
        margin-left: auto;
        min-width: 0;
    }
    .fat-hero-sub-wrap {
        display: none;
        font-size: 12.5px;
        font-weight: 600;
        color: #94a3b8;
        text-decoration: line-through;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .fat-hero-total {
        font-size: 24px;
        font-weight: 800;
        line-height: 1.08;
        color: #16a34a;
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.02em;
        white-space: nowrap;
    }
    .fat-tabs-row {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: nowrap;
        overflow-x: auto;
        scrollbar-width: none;
        -ms-overflow-style: none;
        padding: 1px 0;
    }
    .fat-tabs-row::-webkit-scrollbar {
        display: none;
    }
    .fat-tab-btn {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 32px;
        padding: 0 12px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        line-height: 1;
        white-space: nowrap;
        cursor: pointer;
        font-family: inherit;
        transition: background-color 0.14s ease, border-color 0.14s ease, color 0.14s ease, box-shadow 0.14s ease;
    }
    .fat-tab-btn i {
        font-size: 14.5px;
        flex: 0 0 auto;
    }
    .fat-tab-btn:hover {
        background: #eef2f7;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .fat-tab-btn.is-active {
        background: #0f172a;
        border-color: #0f172a;
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.18);
    }
    .fat-tab-btn.is-pending:not(.is-active) {
        background: #fff7ed;
        border-color: #fdba74;
        color: #c2410c;
    }
    .fat-tab-btn.is-set:not(.is-active) {
        background: rgba(22, 163, 74, 0.1);
        border-color: rgba(22, 163, 74, 0.35);
        color: #15803d;
    }
    .fat-tab-btn.is-set.is-acrescimo:not(.is-active) {
        background: rgba(217, 119, 6, 0.1);
        border-color: rgba(217, 119, 6, 0.35);
        color: #b45309;
    }
    .fat-tab-btn .fat-tab-lbl {
        max-width: 155px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* Paineis de aba (Zero-Scroll estrutural) */
    .fat-tab-pane {
        display: none;
        flex: 1 1 0;
        min-height: 0;
        flex-direction: column;
        overflow: hidden;
    }
    .fat-tab-pane.is-active {
        display: flex;
    }
    .fat-pane-scroll {
        flex: 1 1 0;
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        padding: 12px 16px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .fat-pane-scroll > * {
        flex-shrink: 0 !important;
    }
    .fat-pane-fixed {
        flex: 1 1 0;
        min-height: 0;
        padding: 12px 16px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        overflow: hidden;
    }

    /* Cards internos limpos */
    #modal-faturar .fat-card {
        margin: 0 !important;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 13px 14px;
        background: #ffffff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }
    #modal-faturar .fat-card-title {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin: 0 0 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
    }
    #modal-faturar .fat-card-title span.title-text {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    #modal-faturar .fat-card-title i {
        font-size: 15px;
    }

    /* Campos e selects limpos */
    #modal-faturar label {
        font-size: 11.5px;
        font-weight: 700;
        margin: 0 0 4px;
        color: #475569;
        display: block;
    }
    #modal-faturar input[type=text],
    #modal-faturar input[type=date],
    #modal-faturar input[type=number],
    #modal-faturar select {
        width: 100% !important;
        height: 36px !important;
        margin: 0 !important;
        padding: 0 10px !important;
        font-size: 13.5px !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        line-height: 34px !important;
        background-color: #ffffff !important;
        color: #1e293b !important;
        box-shadow: none !important;
    }
    #modal-faturar input:focus,
    #modal-faturar select:focus {
        border-color: #2563eb !important;
        outline: none !important;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14) !important;
    }
    #modal-faturar select {
        appearance: none !important;
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 9px center !important;
        background-size: 14px 14px !important;
        padding: 0 28px 0 10px !important;
        line-height: 34px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }
    #modal-faturar select::picker-icon {
        display: none !important;
    }

    /* Aba Pagamento */
    .fat-pag-head-actions {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .fat-btn-ghost {
        height: 28px;
        padding: 0 10px;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
        font-family: inherit;
        transition: background-color 0.14s ease, border-color 0.14s ease, color 0.14s ease;
    }
    .fat-btn-ghost:hover {
        background: #dcfce7;
        border-color: #86efac;
        color: #15803d;
    }
    .fat-btn-ghost.is-clear:hover {
        background: #fef2f2;
        border-color: #fca5a5;
        color: #dc2626;
    }
    #modal-faturar .btn-add-pag {
        height: 28px;
        padding: 0 10px;
        border-radius: 7px;
        border: none;
        background: #0f172a;
        color: #ffffff !important;
        font-size: 11.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        cursor: pointer;
        font-family: inherit;
        transition: background-color 0.14s ease;
    }
    #modal-faturar .btn-add-pag:hover {
        background: #1e293b;
    }
    .fat-pag-row {
        display: flex;
        gap: 6px;
        align-items: center;
        margin-bottom: 7px;
        flex-wrap: wrap;
    }
    .fat-pag-row:last-child {
        margin-bottom: 0;
    }
    .fat-pag-row select.fat-pag-forma {
        flex: 1 1 160px;
        min-width: 130px;
        height: 38px !important;
        line-height: 36px !important;
    }
    .fat-pag-row select.fat-pag-parcelas {
        flex: 0 0 116px;
        min-width: 100px;
        font-weight: 600;
        height: 38px !important;
        line-height: 36px !important;
    }
    .fat-pag-row input.fat-pag-valor {
        flex: 1 1 118px;
        min-width: 96px;
        text-align: right;
        font-weight: 700;
        height: 38px !important;
    }
    .fat-pag-row .fat-rm {
        flex: 0 0 36px;
        height: 38px;
        border: 1px solid #fca5a5;
        color: #ef4444;
        background: #fef2f2;
        border-radius: 8px;
        cursor: pointer;
        font-size: 18px;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background-color 0.14s ease, color 0.14s ease;
    }
    .fat-pag-row .fat-rm:hover {
        background: #ef4444;
        color: #ffffff;
    }
    .fat-empty {
        font-size: 12px;
        color: #64748b;
        padding: 4px 0 2px;
        font-style: italic;
    }

    /* Taxa da maquininha */
    .fat-maq-resumo {
        display: none;
        flex-direction: column;
        align-items: stretch;
        margin-top: 9px;
        padding: 9px 12px;
        border-radius: 9px;
        border: 1px solid #fed7aa;
        background: #fffbeb;
        color: #78350f;
        font-size: 12px;
        gap: 7px;
    }
    .fat-maq-resumo-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        width: 100%;
    }
    .fat-maq-resumo-left {
        display: flex;
        align-items: center;
        gap: 7px;
        min-width: 0;
        flex: 1 1 180px;
    }
    .fat-maq-resumo-left i {
        font-size: 17px;
        color: #d97706;
        flex: 0 0 auto;
    }
    .fat-maq-resumo-meta {
        display: flex;
        flex-direction: column;
        gap: 1px;
        min-width: 0;
    }
    .fat-maq-resumo-meta strong {
        font-size: 12.2px;
        color: #b45309;
    }
    .fat-maq-resumo-meta small {
        font-size: 11px;
        color: #92400e;
        line-height: 1.3;
    }
    .fat-maq-resumo-right {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        flex: 0 0 auto;
    }
    .fat-maq-resumo-right small {
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        color: #15803d;
        letter-spacing: 0.03em;
    }
    .fat-maq-resumo-right strong {
        font-size: 14.5px;
        font-weight: 800;
        color: #16a34a;
        font-variant-numeric: tabular-nums;
    }
    .fat-maq-repasse-lbl {
        display: inline-flex !important;
        align-items: center;
        gap: 7px;
        width: 100%;
        margin: 0 !important;
        padding-top: 7px;
        border-top: 1px dashed rgba(217, 119, 6, 0.35);
        font-size: 12px !important;
        font-weight: 700 !important;
        color: #92400e !important;
        cursor: pointer;
    }
    .fat-maq-repasse-lbl input {
        margin: 0;
    }
    .fat-maq-resumo.is-repasse {
        background: #f0f9ff;
        border-color: #7dd3fc;
        color: #0c4a6e;
    }
    .fat-maq-resumo.is-repasse .fat-maq-resumo-left i,
    .fat-maq-resumo.is-repasse .fat-maq-resumo-meta strong {
        color: #0369a1;
    }
    .fat-maq-resumo.is-repasse .fat-maq-resumo-meta small,
    .fat-maq-resumo.is-repasse .fat-maq-repasse-lbl {
        color: #075985 !important;
        border-top-color: rgba(14, 165, 233, 0.35);
    }

    /* Troco */
    .fat-troco-alerta {
        margin-top: 9px;
        padding: 10px 12px;
        border-radius: 9px;
        border: 1px solid #86efac;
        background: #f0fdf4;
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .fat-troco-label {
        font-size: 12.5px;
        font-weight: 700;
        color: #166534;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .fat-troco-val {
        font-size: 17px;
        font-weight: 800;
        color: #15803d;
        font-variant-numeric: tabular-nums;
    }

    /* Banner compacto "A receber" na aba Pagamento */
    .fat-pend-banner {
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        padding: 11px 13px;
        border-radius: 12px;
        border: 1px solid #fdba74;
        background: #fff7ed;
    }
    .fat-pend-banner-left {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
        color: #9a3412;
        font-size: 12.5px;
    }
    .fat-pend-banner-left i {
        font-size: 18px;
        color: #ea580c;
        flex: 0 0 auto;
    }
    .fat-pend-banner-left strong {
        color: #c2410c;
        font-variant-numeric: tabular-nums;
    }
    .fat-pend-banner-btn {
        height: 30px;
        padding: 0 11px;
        border-radius: 8px;
        border: 1px solid #fdba74;
        background: #ffffff;
        color: #c2410c;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        cursor: pointer;
        white-space: nowrap;
        font-family: inherit;
        transition: background-color 0.14s ease;
    }
    .fat-pend-banner-btn:hover {
        background: #ffedd5;
    }

    /* Card Crédito do Cliente */
    #modal-faturar .fat-cred-card {
        border-color: #bae6fd;
        background: #f0f9ff;
        display: none;
    }
    #modal-faturar .fat-cred-card .fat-card-title {
        color: #0369a1;
    }
    .fat-cred-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 999px;
        background: #0284c7;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        text-transform: none;
        letter-spacing: 0;
    }
    .fat-cred-prompt {
        font-size: 12px;
        font-weight: 600;
        color: #334155;
        margin: 0 0 8px;
    }
    .fat-cred-choices {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }
    .fat-cred-btn {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 2px;
        padding: 9px 11px;
        border-radius: 8px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        text-align: left;
        cursor: pointer;
        font-family: inherit;
        transition: border-color 0.14s ease, background-color 0.14s ease;
    }
    .fat-cred-btn:hover {
        border-color: #38bdf8;
    }
    .fat-cred-btn.active {
        border-color: #0284c7;
        background: #e0f2fe;
        box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.15);
    }
    .fat-cred-btn-title {
        font-size: 12.2px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .fat-cred-btn-sub {
        font-size: 11px;
        color: #64748b;
        font-weight: 600;
    }
    .fat-cred-valor-wrap {
        margin-top: 9px;
        padding-top: 9px;
        border-top: 1px dashed rgba(2, 132, 199, 0.3);
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        align-items: end;
    }
    .fat-cred-restante-info {
        text-align: right;
        font-size: 12px;
        color: #334155;
        padding-bottom: 4px;
    }
    .fat-cred-restante-info strong {
        font-size: 14px;
        color: #0369a1;
    }

    /* Aba A receber (Zero-Scroll: somente cronograma rola!) */
    .fat-receber-empty {
        flex: 1 1 0;
        min-height: 0;
        display: none;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 24px 18px;
        gap: 10px;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
        background: #ffffff;
    }
    .fat-receber-empty i {
        font-size: 38px;
        color: #16a34a;
    }
    .fat-receber-empty h5 {
        margin: 0;
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
    }
    .fat-receber-empty p {
        margin: 0;
        font-size: 12.5px;
        color: #64748b;
        max-width: 320px;
    }
    #fat-pendente-card {
        flex: 1 1 0;
        min-height: 0;
        display: none;
        flex-direction: column;
        gap: 10px;
        border-color: #fed7aa !important;
        background: #fff7ed !important;
        padding: 12px 14px !important;
        overflow: hidden;
    }
    .fat-pend-top {
        flex: 0 0 auto;
        display: flex;
        flex-direction: column;
        gap: 9px;
    }
    .fat-pend-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .fat-pend-summary-lbl {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #c2410c;
    }
    .fat-pend-summary-lbl i {
        font-size: 17px;
    }
    .fat-pend-summary-val {
        font-size: 20px;
        font-weight: 800;
        color: #ea580c;
        font-variant-numeric: tabular-nums;
    }
    .fat-seg {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        border: 1px solid #fdba74;
        border-radius: 9px;
        overflow: hidden;
        background: #ffffff;
        padding: 2px;
        gap: 2px;
    }
    .fat-seg label {
        margin: 0 !important;
        height: 32px;
        padding: 0 8px;
        border-radius: 7px;
        cursor: pointer;
        font-size: 12px !important;
        color: #475569 !important;
        font-weight: 700 !important;
        display: flex !important;
        align-items: center;
        justify-content: center;
        gap: 5px;
        transition: background-color 0.14s ease, color 0.14s ease;
    }
    .fat-seg input {
        display: none;
    }
    .fat-seg label.active {
        background: #0f172a !important;
        color: #ffffff !important;
    }
    .fat-pend-fields {
        flex: 0 0 auto;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .fat-pair-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .fat-parc-grid {
        display: grid;
        grid-template-columns: minmax(90px, 118px) minmax(0, 1fr);
        gap: 10px;
    }
    .fat-parc-grid.has-dias {
        grid-template-columns: minmax(76px, 96px) minmax(0, 1fr) minmax(70px, 90px);
    }
    .fat-parcelas-wrap {
        flex: 1 1 0;
        min-height: 120px;
        display: none;
        flex-direction: column;
        border: 1px solid #fdba74;
        border-radius: 10px;
        background: #ffffff;
        overflow: hidden;
    }
    .fat-parcelas-head {
        flex: 0 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        flex-wrap: wrap;
        padding: 6px 10px;
        background: #ffedd5;
        border-bottom: 1px solid #fed7aa;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #9a3412;
    }
    .fat-parcelas-head-left {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        min-width: 0;
        flex-wrap: nowrap;
    }
    .fat-mini-chips {
        display: flex;
        align-items: center;
        gap: 4px;
        margin-top: 5px;
        flex-wrap: nowrap;
    }
    .fat-mini-chip {
        flex: 1 1 0;
        min-width: 0;
        height: 22px;
        padding: 0 6px;
        border-radius: 6px;
        border: 1px solid #fdba74;
        background: #ffffff;
        color: #9a3412;
        font-size: 10.5px;
        font-weight: 700;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
        cursor: pointer;
        font-family: inherit;
        transition: background-color 0.13s ease, border-color 0.13s ease, color 0.13s ease;
    }
    .fat-mini-chip:hover {
        background: #ffedd5;
        border-color: #fb923c;
    }
    .fat-mini-chip.is-active {
        background: #0f172a;
        border-color: #0f172a;
        color: #ffffff;
    }
    .fat-parc-quick-group {
        display: inline-flex;
        align-items: center;
        gap: 3px;
    }
    .fat-parc-quick {
        height: 20px;
        padding: 0 7px;
        border-radius: 999px;
        border: 1px solid #fdba74;
        background: #ffffff;
        color: #9a3412;
        font-size: 10.5px;
        font-weight: 800;
        line-height: 1;
        text-transform: none;
        letter-spacing: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-family: inherit;
        transition: background-color 0.13s ease, border-color 0.13s ease, color 0.13s ease;
    }
    .fat-parc-quick:hover {
        background: #fed7aa;
    }
    .fat-parc-quick.is-active {
        background: #0f172a;
        border-color: #0f172a;
        color: #ffffff;
    }
    .fat-parcelas-prev {
        flex: 1 1 0;
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        padding: 2px 11px;
        font-size: 12.5px;
    }
    .fat-parcelas-prev > div {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 6px 0;
        border-bottom: 1px solid #f1f5f9;
        color: #334155;
        font-variant-numeric: tabular-nums;
    }
    .fat-parcelas-prev > div:last-child {
        border-bottom: none;
    }
    .fat-parcelas-prev > div strong {
        color: #0f172a;
        font-weight: 700;
    }

    /* Aba Cliente (Zero-Scroll: lista embutida ocupa o restante da aba!) */
    .fat-cli-pane-top {
        flex: 0 0 auto;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .fat-cli-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 4px;
    }
    .fat-cli-header label {
        margin: 0 !important;
        display: inline-flex !important;
        align-items: center;
        gap: 4px;
    }
    .fat-cli-actions {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .fat-cli-toggle-btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        height: 26px;
        padding: 0 9px;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        font-family: inherit;
    }
    .fat-cli-toggle-btn:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }
    #modal-faturar .fat-cli-picker {
        position: static;
        width: 100%;
    }
    #modal-faturar .fat-cli-dropdown {
        position: static !important;
        display: flex !important;
        flex-direction: column;
        flex: 1 1 0;
        min-height: 0;
        max-height: none !important;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        box-shadow: none;
    }

    /* Aba Ajustes (Desconto / Acréscimo, Cupom e Data) */
    .fat-desc-header {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        margin-bottom: 9px;
    }
    .fat-seg-ajuste {
        display: inline-flex;
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        background: #f1f5f9;
        padding: 2px;
        gap: 2px;
    }
    .fat-seg-btn {
        border: none;
        background: transparent;
        font-size: 11px;
        font-weight: 800;
        color: #64748b;
        padding: 4px 12px;
        border-radius: 999px;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-family: inherit;
        transition: background-color 0.14s ease, color 0.14s ease;
    }
    .fat-seg-btn.active {
        background: #0f172a;
        color: #ffffff;
    }
    .fat-desc-wrap {
        display: flex;
        align-items: center;
        width: 100%;
    }
    #modal-faturar .fat-desc-wrap input {
        flex: 1 1 auto !important;
        min-width: 60px !important;
        border-top-right-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
        height: 38px !important;
        font-weight: 700;
    }
    .fat-toggle {
        display: inline-flex;
        flex-shrink: 0;
        border: 1px solid #cbd5e1;
        border-left: 0;
        border-radius: 0 8px 8px 0;
        overflow: hidden;
        height: 38px;
        background: #f1f5f9;
    }
    .fat-toggle button {
        border: 0;
        background: transparent;
        padding: 0 12px;
        font-weight: 800;
        font-size: 12px;
        color: #64748b;
        cursor: pointer;
        font-family: inherit;
        transition: background-color 0.14s ease, color 0.14s ease;
    }
    .fat-toggle button.active {
        background: #0f172a;
        color: #ffffff;
    }
    .fat-desc-info {
        font-size: 11.5px;
        color: #0284c7;
        font-weight: 700;
        margin-top: 5px;
        min-height: 15px;
    }
    .fat-box-desc.is-cupom-locked {
        opacity: 0.72;
        pointer-events: none;
    }
    .fat-cupom-bar {
        margin-top: 11px;
        padding-top: 11px;
        border-top: 1px dashed #e2e8f0;
    }
    .fat-cupom-input-row {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .fat-cupom-input-wrap {
        position: relative;
        flex: 1 1 auto;
        min-width: 0;
        display: flex;
        align-items: center;
    }
    .fat-cupom-input-wrap i {
        position: absolute;
        left: 10px;
        font-size: 15px;
        color: #7c3aed;
        pointer-events: none;
    }
    #modal-faturar .fat-cupom-input-wrap #fat-cupom-input {
        padding: 0 10px 0 34px !important;
        height: 36px !important;
        font-size: 12.5px !important;
        font-weight: 700;
        text-transform: uppercase;
        background: #f8fafc !important;
    }
    #modal-faturar .fat-cupom-input-wrap #fat-cupom-input::placeholder {
        text-transform: none;
        font-weight: 500;
    }
    #fat-cupom-aplicar {
        flex: 0 0 auto;
        height: 36px;
        padding: 0 14px;
        border-radius: 8px;
        border: 1px solid #7c3aed;
        background: #7c3aed;
        color: #ffffff;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        font-family: inherit;
    }
    #fat-cupom-aplicar:hover {
        background: #6d28d9;
    }
    #fat-cupom-aplicar:disabled {
        opacity: 0.65;
        cursor: wait;
    }
    .fat-cupom-applied {
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 11px;
        border-radius: 8px;
        background: #f5f3ff;
        border: 1px solid #ddd6fe;
        color: #5b21b6;
        font-size: 12.2px;
        font-weight: 700;
    }
    .fat-cupom-applied-info {
        display: flex;
        align-items: center;
        gap: 6px;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    #fat-cupom-remover {
        flex: 0 0 auto;
        border: 1px solid #c4b5fd;
        background: #ffffff;
        color: #5b21b6;
        border-radius: 6px;
        padding: 3px 9px;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        font-family: inherit;
    }
    .fat-cupom-msg {
        display: none;
        margin-top: 5px;
        font-size: 11.5px;
        font-weight: 600;
        color: #dc2626;
    }
    .fat-date-row {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    #modal-faturar .fat-date-row input[type=date] {
        width: auto !important;
        max-width: 190px;
        flex: 0 1 180px;
    }

    /* Rodapé fixo com padrão global de ícones à esquerda (§2.22) */
    #modal-faturar .modal-footer {
        flex: 0 0 auto !important;
        display: flex !important;
        gap: 10px !important;
        justify-content: flex-end !important;
        align-items: center !important;
        padding: 12px 16px !important;
        background: #ffffff !important;
        border-top: 1px solid #e2e8f0 !important;
        margin: 0 !important;
        box-shadow: 0 -2px 10px rgba(15, 23, 42, 0.04) !important;
    }
    #modal-faturar .modal-footer .button.btn {
        margin: 0 !important;
        display: inline-flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: flex-start !important;
        height: 38px !important;
        min-height: 38px !important;
        padding: 0 14px 0 0 !important;
        border-radius: 8px !important;
        border: none !important;
        overflow: hidden !important;
        cursor: pointer !important;
        text-shadow: none !important;
        box-shadow: none !important;
    }
    #modal-faturar .modal-footer .button.btn .button__icon {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: 100% !important;
        flex: 0 0 38px !important;
        min-width: 38px !important;
        padding: 0 !important;
        background: rgba(0, 0, 0, 0.14) !important;
        color: #ffffff !important;
        font-size: 1.2em !important;
        line-height: 1 !important;
        margin: 0 !important;
    }
    #modal-faturar .modal-footer .button.btn .button__text2 {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
        height: 100% !important;
        padding: 0 6px 0 12px !important;
        color: #ffffff !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        line-height: 1.1 !important;
    }
    #fat-btn-confirmar {
        min-width: 190px !important;
    }
    #fat-btn-confirmar:disabled,
    #fat-btn-confirmar[disabled] {
        cursor: not-allowed !important;
        opacity: 0.6 !important;
        pointer-events: auto !important;
    }

    /* Responsivo mobile (<= 767px) e telas estreitas */
    @media (max-width: 767px) {
        #modal-faturar.fat-modal,
        #modal-faturar.fat-modal.fade.in,
        #modal-faturar.fat-modal.in {
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            transform: none !important;
            width: 100vw !important;
            max-width: 100vw !important;
            height: var(--fat-vh, 100dvh) !important;
            max-height: var(--fat-vh, 100dvh) !important;
            border-radius: 0 !important;
            border: none !important;
        }
        #modal-faturar .modal-header {
            padding: 12px 14px !important;
        }
        .fat-top-pinned {
            padding: 10px 12px 9px;
        }
        .fat-hero-total {
            font-size: 22px;
        }
        .fat-pane-scroll,
        .fat-pane-fixed {
            padding: 10px 12px;
            gap: 9px;
        }
        #modal-faturar .modal-footer {
            display: grid !important;
            grid-template-columns: auto minmax(0, 1fr) !important;
            gap: 8px !important;
            padding: 10px 12px calc(12px + env(safe-area-inset-bottom, 0px)) !important;
        }
        #modal-faturar .modal-footer .button.btn {
            height: 42px !important;
            min-height: 42px !important;
            width: 100% !important;
            padding-right: 10px !important;
        }
        #fat-btn-confirmar {
            min-width: 0 !important;
        }
        #modal-faturar .modal-footer .button.btn .button__text2 {
            font-size: 12.5px !important;
            padding: 0 4px 0 8px !important;
        }
        #modal-faturar input[type=text],
        #modal-faturar input[type=date],
        #modal-faturar input[type=number],
        #modal-faturar select {
            font-size: 16px !important;
        }
    }
    @media (max-width: 520px) {
        .fat-pag-row select.fat-pag-forma {
            flex: 1 1 100%;
        }
        .fat-pag-row select.fat-pag-parcelas,
        .fat-pag-row input.fat-pag-valor {
            flex: 1 1 40%;
            min-width: 0;
        }
        .fat-cred-choices,
        .fat-cred-valor-wrap {
            grid-template-columns: minmax(0, 1fr);
        }
        .fat-cred-restante-info {
            text-align: left;
            padding-bottom: 0;
        }
        .fat-parc-grid.has-dias {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .fat-parc-grid.has-dias > div:last-child {
            grid-column: 1 / -1;
        }
    }

    /* Dark Mode Universal (PHP + toggle dinâmico html.mapos-theme-dark / body.dark) */
    #modal-faturar.fat-dark,
    html.mapos-theme-dark #modal-faturar,
    body.dark #modal-faturar {
        border-color: rgba(148, 163, 184, 0.22) !important;
        background: #0b1120 !important;
    }
    #modal-faturar.fat-dark .modal-header,
    html.mapos-theme-dark #modal-faturar .modal-header,
    body.dark #modal-faturar .modal-header,
    #modal-faturar.fat-dark .fat-top-pinned,
    html.mapos-theme-dark #modal-faturar .fat-top-pinned,
    body.dark #modal-faturar .fat-top-pinned,
    #modal-faturar.fat-dark .modal-footer,
    html.mapos-theme-dark #modal-faturar .modal-footer,
    body.dark #modal-faturar .modal-footer {
        background: #141925 !important;
        border-color: #334155 !important;
    }
    #modal-faturar.fat-dark .modal-header h3,
    html.mapos-theme-dark #modal-faturar .modal-header h3,
    body.dark #modal-faturar .modal-header h3 {
        color: #f8fafc !important;
    }
    #modal-faturar.fat-dark .modal-header .close,
    html.mapos-theme-dark #modal-faturar .modal-header .close,
    body.dark #modal-faturar .modal-header .close {
        color: #cbd5e1 !important;
    }
    #modal-faturar.fat-dark .modal-body,
    html.mapos-theme-dark #modal-faturar .modal-body,
    body.dark #modal-faturar .modal-body {
        background: #0b1120 !important;
        color: #e2e8f0 !important;
    }
    #modal-faturar.fat-dark .fat-card,
    html.mapos-theme-dark #modal-faturar .fat-card,
    body.dark #modal-faturar .fat-card,
    #modal-faturar.fat-dark .fat-receber-empty,
    html.mapos-theme-dark #modal-faturar .fat-receber-empty,
    body.dark #modal-faturar .fat-receber-empty {
        background: #141925 !important;
        border-color: #334155 !important;
    }
    #modal-faturar.fat-dark .fat-receber-empty h5,
    html.mapos-theme-dark #modal-faturar .fat-receber-empty h5,
    body.dark #modal-faturar .fat-receber-empty h5,
    #modal-faturar.fat-dark .fat-parcelas-prev > div strong,
    html.mapos-theme-dark #modal-faturar .fat-parcelas-prev > div strong,
    body.dark #modal-faturar .fat-parcelas-prev > div strong {
        color: #f8fafc !important;
    }
    #modal-faturar.fat-dark .fat-card-title,
    html.mapos-theme-dark #modal-faturar .fat-card-title,
    body.dark #modal-faturar .fat-card-title,
    #modal-faturar.fat-dark label,
    html.mapos-theme-dark #modal-faturar label,
    body.dark #modal-faturar label,
    #modal-faturar.fat-dark .fat-hero-label,
    html.mapos-theme-dark #modal-faturar .fat-hero-label,
    body.dark #modal-faturar .fat-hero-label,
    #modal-faturar.fat-dark .fat-cred-prompt,
    html.mapos-theme-dark #modal-faturar .fat-cred-prompt,
    body.dark #modal-faturar .fat-cred-prompt,
    #modal-faturar.fat-dark .fat-cred-btn-sub,
    html.mapos-theme-dark #modal-faturar .fat-cred-btn-sub,
    body.dark #modal-faturar .fat-cred-btn-sub,
    #modal-faturar.fat-dark .fat-cred-restante-info,
    html.mapos-theme-dark #modal-faturar .fat-cred-restante-info,
    body.dark #modal-faturar .fat-cred-restante-info,
    #modal-faturar.fat-dark .fat-parcelas-prev > div,
    html.mapos-theme-dark #modal-faturar .fat-parcelas-prev > div,
    body.dark #modal-faturar .fat-parcelas-prev > div {
        color: #cbd5e1 !important;
    }
    #modal-faturar.fat-dark .fat-hero-total,
    html.mapos-theme-dark #modal-faturar .fat-hero-total,
    body.dark #modal-faturar .fat-hero-total {
        color: #4ade80 !important;
    }
    #modal-faturar.fat-dark input[type=text],
    html.mapos-theme-dark #modal-faturar input[type=text],
    body.dark #modal-faturar input[type=text],
    #modal-faturar.fat-dark input[type=date],
    html.mapos-theme-dark #modal-faturar input[type=date],
    body.dark #modal-faturar input[type=date],
    #modal-faturar.fat-dark input[type=number],
    html.mapos-theme-dark #modal-faturar input[type=number],
    body.dark #modal-faturar input[type=number],
    #modal-faturar.fat-dark select,
    html.mapos-theme-dark #modal-faturar select,
    body.dark #modal-faturar select {
        background-color: #1e2433 !important;
        border-color: #475569 !important;
        color: #f8fafc !important;
    }
    #modal-faturar.fat-dark select,
    html.mapos-theme-dark #modal-faturar select,
    body.dark #modal-faturar select {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23cbd5e1' stroke-width='2.3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
    }
    #modal-faturar.fat-dark .fat-tab-btn,
    html.mapos-theme-dark #modal-faturar .fat-tab-btn,
    body.dark #modal-faturar .fat-tab-btn,
    #modal-faturar.fat-dark .fat-btn-ghost,
    html.mapos-theme-dark #modal-faturar .fat-btn-ghost,
    body.dark #modal-faturar .fat-btn-ghost,
    #modal-faturar.fat-dark .fat-cli-toggle-btn,
    html.mapos-theme-dark #modal-faturar .fat-cli-toggle-btn,
    body.dark #modal-faturar .fat-cli-toggle-btn {
        background: #1e2433 !important;
        border-color: #475569 !important;
        color: #e2e8f0 !important;
    }
    #modal-faturar.fat-dark .fat-tab-btn.is-active,
    html.mapos-theme-dark #modal-faturar .fat-tab-btn.is-active,
    body.dark #modal-faturar .fat-tab-btn.is-active {
        background: #38bdf8 !important;
        border-color: #38bdf8 !important;
        color: #0f172a !important;
    }
    #modal-faturar.fat-dark .fat-tab-btn.is-pending:not(.is-active),
    html.mapos-theme-dark #modal-faturar .fat-tab-btn.is-pending:not(.is-active),
    body.dark #modal-faturar .fat-tab-btn.is-pending:not(.is-active) {
        background: rgba(234, 88, 12, 0.2) !important;
        border-color: rgba(251, 146, 60, 0.45) !important;
        color: #fdba74 !important;
    }
    #modal-faturar.fat-dark .fat-tab-btn.is-set:not(.is-active),
    html.mapos-theme-dark #modal-faturar .fat-tab-btn.is-set:not(.is-active),
    body.dark #modal-faturar .fat-tab-btn.is-set:not(.is-active) {
        background: rgba(22, 163, 74, 0.2) !important;
        border-color: rgba(74, 222, 128, 0.4) !important;
        color: #86efac !important;
    }
    #modal-faturar.fat-dark .fat-tab-btn.is-set.is-acrescimo:not(.is-active),
    html.mapos-theme-dark #modal-faturar .fat-tab-btn.is-set.is-acrescimo:not(.is-active),
    body.dark #modal-faturar .fat-tab-btn.is-set.is-acrescimo:not(.is-active) {
        background: rgba(245, 158, 11, 0.2) !important;
        border-color: rgba(251, 191, 36, 0.45) !important;
        color: #fcd34d !important;
    }
    #modal-faturar.fat-dark .btn-add-pag,
    html.mapos-theme-dark #modal-faturar .btn-add-pag,
    body.dark #modal-faturar .btn-add-pag {
        background: #334155 !important;
    }
    #modal-faturar.fat-dark .fat-pend-banner,
    html.mapos-theme-dark #modal-faturar .fat-pend-banner,
    body.dark #modal-faturar .fat-pend-banner,
    #modal-faturar.fat-dark #fat-pendente-card,
    html.mapos-theme-dark #modal-faturar #fat-pendente-card,
    body.dark #modal-faturar #fat-pendente-card {
        background: rgba(234, 88, 12, 0.12) !important;
        border-color: rgba(251, 146, 60, 0.38) !important;
    }
    #modal-faturar.fat-dark .fat-pend-banner-left,
    html.mapos-theme-dark #modal-faturar .fat-pend-banner-left,
    body.dark #modal-faturar .fat-pend-banner-left,
    #modal-faturar.fat-dark .fat-pend-banner-left strong,
    html.mapos-theme-dark #modal-faturar .fat-pend-banner-left strong,
    body.dark #modal-faturar .fat-pend-banner-left strong,
    #modal-faturar.fat-dark .fat-pend-summary-lbl,
    html.mapos-theme-dark #modal-faturar .fat-pend-summary-lbl,
    body.dark #modal-faturar .fat-pend-summary-lbl,
    #modal-faturar.fat-dark .fat-pend-summary-val,
    html.mapos-theme-dark #modal-faturar .fat-pend-summary-val,
    body.dark #modal-faturar .fat-pend-summary-val {
        color: #fdba74 !important;
    }
    #modal-faturar.fat-dark .fat-pend-banner-btn,
    html.mapos-theme-dark #modal-faturar .fat-pend-banner-btn,
    body.dark #modal-faturar .fat-pend-banner-btn {
        background: #1e2433 !important;
        border-color: rgba(251, 146, 60, 0.45) !important;
        color: #fed7aa !important;
    }
    #modal-faturar.fat-dark .fat-seg,
    html.mapos-theme-dark #modal-faturar .fat-seg,
    body.dark #modal-faturar .fat-seg,
    #modal-faturar.fat-dark .fat-parcelas-wrap,
    html.mapos-theme-dark #modal-faturar .fat-parcelas-wrap,
    body.dark #modal-faturar .fat-parcelas-wrap,
    #modal-faturar.fat-dark .fat-cli-dropdown,
    html.mapos-theme-dark #modal-faturar .fat-cli-dropdown,
    body.dark #modal-faturar .fat-cli-dropdown {
        background: #141925 !important;
        border-color: #475569 !important;
    }
    #modal-faturar.fat-dark .fat-parcelas-head,
    html.mapos-theme-dark #modal-faturar .fat-parcelas-head,
    body.dark #modal-faturar .fat-parcelas-head {
        background: rgba(234, 88, 12, 0.22) !important;
        border-bottom-color: rgba(251, 146, 60, 0.35) !important;
        color: #fed7aa !important;
    }
    #modal-faturar.fat-dark .fat-mini-chip,
    html.mapos-theme-dark #modal-faturar .fat-mini-chip,
    body.dark #modal-faturar .fat-mini-chip,
    #modal-faturar.fat-dark .fat-parc-quick,
    html.mapos-theme-dark #modal-faturar .fat-parc-quick,
    body.dark #modal-faturar .fat-parc-quick {
        background: #1e2433 !important;
        border-color: rgba(251, 146, 60, 0.45) !important;
        color: #fed7aa !important;
    }
    #modal-faturar.fat-dark .fat-mini-chip.is-active,
    html.mapos-theme-dark #modal-faturar .fat-mini-chip.is-active,
    body.dark #modal-faturar .fat-mini-chip.is-active,
    #modal-faturar.fat-dark .fat-parc-quick.is-active,
    html.mapos-theme-dark #modal-faturar .fat-parc-quick.is-active,
    body.dark #modal-faturar .fat-parc-quick.is-active {
        background: #38bdf8 !important;
        border-color: #38bdf8 !important;
        color: #0f172a !important;
    }
    #modal-faturar.fat-dark .fat-parcelas-prev > div,
    html.mapos-theme-dark #modal-faturar .fat-parcelas-prev > div,
    body.dark #modal-faturar .fat-parcelas-prev > div {
        border-bottom-color: #1e293b !important;
    }
    #modal-faturar.fat-dark .fat-seg label.active,
    html.mapos-theme-dark #modal-faturar .fat-seg label.active,
    body.dark #modal-faturar .fat-seg label.active,
    #modal-faturar.fat-dark .fat-seg-btn.active,
    html.mapos-theme-dark #modal-faturar .fat-seg-btn.active,
    body.dark #modal-faturar .fat-seg-btn.active,
    #modal-faturar.fat-dark .fat-toggle button.active,
    html.mapos-theme-dark #modal-faturar .fat-toggle button.active,
    body.dark #modal-faturar .fat-toggle button.active {
        background: #38bdf8 !important;
        color: #0f172a !important;
    }
    #modal-faturar.fat-dark .fat-seg-ajuste,
    html.mapos-theme-dark #modal-faturar .fat-seg-ajuste,
    body.dark #modal-faturar .fat-seg-ajuste,
    #modal-faturar.fat-dark .fat-toggle,
    html.mapos-theme-dark #modal-faturar .fat-toggle,
    body.dark #modal-faturar .fat-toggle {
        background: #1e2433 !important;
        border-color: #475569 !important;
    }
    #modal-faturar.fat-dark .fat-cli-dropdown-head,
    html.mapos-theme-dark #modal-faturar .fat-cli-dropdown-head,
    body.dark #modal-faturar .fat-cli-dropdown-head {
        background: #0f172a !important;
        border-bottom-color: #334155 !important;
        color: #94a3b8 !important;
    }
    #modal-faturar.fat-dark .fat-cli-item,
    html.mapos-theme-dark #modal-faturar .fat-cli-item,
    body.dark #modal-faturar .fat-cli-item {
        border-bottom-color: #1e293b !important;
    }
    #modal-faturar.fat-dark .fat-cli-item-main,
    html.mapos-theme-dark #modal-faturar .fat-cli-item-main,
    body.dark #modal-faturar .fat-cli-item-main {
        color: #f8fafc !important;
    }
    #modal-faturar.fat-dark .fat-cli-item:hover,
    html.mapos-theme-dark #modal-faturar .fat-cli-item:hover,
    body.dark #modal-faturar .fat-cli-item:hover,
    #modal-faturar.fat-dark .fat-cli-item.is-active,
    html.mapos-theme-dark #modal-faturar .fat-cli-item.is-active,
    body.dark #modal-faturar .fat-cli-item.is-active {
        background: rgba(56, 189, 248, 0.14) !important;
    }
    #modal-faturar.fat-dark .fat-cli-item.is-selected,
    html.mapos-theme-dark #modal-faturar .fat-cli-item.is-selected,
    body.dark #modal-faturar .fat-cli-item.is-selected {
        background: rgba(22, 163, 74, 0.16) !important;
    }
    #modal-faturar.fat-dark .fat-cred-card,
    html.mapos-theme-dark #modal-faturar .fat-cred-card,
    body.dark #modal-faturar .fat-cred-card {
        background: rgba(14, 165, 233, 0.1) !important;
        border-color: rgba(56, 189, 248, 0.35) !important;
    }
    #modal-faturar.fat-dark .fat-cred-card .fat-card-title,
    html.mapos-theme-dark #modal-faturar .fat-cred-card .fat-card-title,
    body.dark #modal-faturar .fat-cred-card .fat-card-title,
    #modal-faturar.fat-dark .fat-cred-restante-info strong,
    html.mapos-theme-dark #modal-faturar .fat-cred-restante-info strong,
    body.dark #modal-faturar .fat-cred-restante-info strong {
        color: #38bdf8 !important;
    }
    #modal-faturar.fat-dark .fat-cred-btn,
    html.mapos-theme-dark #modal-faturar .fat-cred-btn,
    body.dark #modal-faturar .fat-cred-btn {
        background: #1e2433 !important;
        border-color: #475569 !important;
        color: #f8fafc !important;
    }
    #modal-faturar.fat-dark .fat-cred-btn.active,
    html.mapos-theme-dark #modal-faturar .fat-cred-btn.active,
    body.dark #modal-faturar .fat-cred-btn.active {
        background: rgba(14, 165, 233, 0.22) !important;
        border-color: #38bdf8 !important;
    }
    #modal-faturar.fat-dark .fat-maq-resumo,
    html.mapos-theme-dark #modal-faturar .fat-maq-resumo,
    body.dark #modal-faturar .fat-maq-resumo {
        background: rgba(245, 158, 11, 0.12) !important;
        border-color: rgba(251, 191, 36, 0.38) !important;
        color: #fef3c7 !important;
    }
    #modal-faturar.fat-dark .fat-maq-resumo-meta strong,
    html.mapos-theme-dark #modal-faturar .fat-maq-resumo-meta strong,
    body.dark #modal-faturar .fat-maq-resumo-meta strong {
        color: #fbbf24 !important;
    }
    #modal-faturar.fat-dark .fat-maq-resumo-meta small,
    html.mapos-theme-dark #modal-faturar .fat-maq-resumo-meta small,
    body.dark #modal-faturar .fat-maq-resumo-meta small,
    #modal-faturar.fat-dark .fat-maq-repasse-lbl,
    html.mapos-theme-dark #modal-faturar .fat-maq-repasse-lbl,
    body.dark #modal-faturar .fat-maq-repasse-lbl {
        color: #fde68a !important;
        border-top-color: rgba(251, 191, 36, 0.3) !important;
    }
    #modal-faturar.fat-dark .fat-maq-resumo-right small,
    html.mapos-theme-dark #modal-faturar .fat-maq-resumo-right small,
    body.dark #modal-faturar .fat-maq-resumo-right small {
        color: #86efac !important;
    }
    #modal-faturar.fat-dark .fat-maq-resumo-right strong,
    html.mapos-theme-dark #modal-faturar .fat-maq-resumo-right strong,
    body.dark #modal-faturar .fat-maq-resumo-right strong {
        color: #4ade80 !important;
    }
    #modal-faturar.fat-dark .fat-maq-resumo.is-repasse,
    html.mapos-theme-dark #modal-faturar .fat-maq-resumo.is-repasse,
    body.dark #modal-faturar .fat-maq-resumo.is-repasse {
        background: rgba(14, 165, 233, 0.14) !important;
        border-color: rgba(56, 189, 248, 0.42) !important;
        color: #e0f2fe !important;
    }
    #modal-faturar.fat-dark .fat-maq-resumo.is-repasse .fat-maq-resumo-left i,
    html.mapos-theme-dark #modal-faturar .fat-maq-resumo.is-repasse .fat-maq-resumo-left i,
    body.dark #modal-faturar .fat-maq-resumo.is-repasse .fat-maq-resumo-left i,
    #modal-faturar.fat-dark .fat-maq-resumo.is-repasse .fat-maq-resumo-meta strong,
    html.mapos-theme-dark #modal-faturar .fat-maq-resumo.is-repasse .fat-maq-resumo-meta strong,
    body.dark #modal-faturar .fat-maq-resumo.is-repasse .fat-maq-resumo-meta strong {
        color: #38bdf8 !important;
    }
    #modal-faturar.fat-dark .fat-maq-resumo.is-repasse .fat-maq-resumo-meta small,
    html.mapos-theme-dark #modal-faturar .fat-maq-resumo.is-repasse .fat-maq-resumo-meta small,
    body.dark #modal-faturar .fat-maq-resumo.is-repasse .fat-maq-resumo-meta small,
    #modal-faturar.fat-dark .fat-maq-resumo.is-repasse .fat-maq-repasse-lbl,
    html.mapos-theme-dark #modal-faturar .fat-maq-resumo.is-repasse .fat-maq-repasse-lbl,
    body.dark #modal-faturar .fat-maq-resumo.is-repasse .fat-maq-repasse-lbl {
        color: #bae6fd !important;
    }
    #modal-faturar.fat-dark .fat-cupom-bar,
    html.mapos-theme-dark #modal-faturar .fat-cupom-bar,
    body.dark #modal-faturar .fat-cupom-bar {
        border-top-color: #334155 !important;
    }
    #modal-faturar.fat-dark .fat-cupom-applied,
    html.mapos-theme-dark #modal-faturar .fat-cupom-applied,
    body.dark #modal-faturar .fat-cupom-applied {
        background: rgba(124, 58, 237, 0.2) !important;
        border-color: rgba(167, 139, 250, 0.4) !important;
        color: #ddd6fe !important;
    }
    #modal-faturar.fat-dark #fat-cupom-remover,
    html.mapos-theme-dark #modal-faturar #fat-cupom-remover,
    body.dark #modal-faturar #fat-cupom-remover {
        background: #1e2433 !important;
        border-color: rgba(167, 139, 250, 0.45) !important;
        color: #ddd6fe !important;
    }
</style>

<div id="modal-faturar" class="modal hide fade fat-modal<?= $fatIsDark ? ' fat-dark' : '' ?>" tabindex="-1" role="dialog" aria-labelledby="fatTitulo" aria-hidden="true">
    <form id="formFaturar" action="<?= $fat['url_faturar'] ?>" method="post" autocomplete="off" onsubmit="return false;">
        <div class="modal-header">
            <h3 id="fatTitulo"><i class="bx bx-dollar-circle"></i> <?= htmlspecialchars($fat['titulo']) ?></h3>
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        </div>

        <div class="modal-body">
            <input type="hidden" name="<?= $fat['id_field'] ?>" id="fat-record-id" value="<?= (int) $fat['id'] ?>">
            <input type="hidden" name="clientes_id" id="fat-clientes-id" value="<?= (int) ($fat['clientes_id'] ?? 0) ?>">
            <input type="hidden" name="valor" id="fat-valor" value="<?= number_format($fat['total'], 2, '.', '') ?>">
            <input type="hidden" name="ajuste_modo" id="fat-ajuste-modo" value="desconto">
            <input type="hidden" name="desconto_tipo" id="fat-desconto-tipo" value="<?= $fat['tipo_desconto'] === 'porcento' ? 'porcento' : 'real' ?>">
            <input type="hidden" name="usar_credito" id="fat-usar-credito" value="0">
            <input type="hidden" name="credito_valor" id="fat-credito-valor-post" value="0">
            <input type="hidden" name="cupom_codigo" id="fat-cupom-codigo" value="">
            <input type="hidden" name="repassar_taxa_maquininha" id="fat-repassar-taxa-post" value="0">

            <!-- Faixa fixa superior: Total + 4 Abas estáveis -->
            <div class="fat-top-pinned">
                <div class="fat-hero-amount">
                    <span class="fat-hero-label">Total a receber</span>
                    <div class="fat-hero-values">
                        <span class="fat-hero-sub-wrap" id="fat-subtotal-wrap"><span id="fat-subtotal">R$ 0,00</span></span>
                        <strong class="fat-hero-total" id="fat-liquido">R$ 0,00</strong>
                    </div>
                </div>
                <div class="fat-tabs-row" role="tablist" aria-label="Etapas do faturamento" data-mapos-scroll-hint="1">
                    <button type="button" class="fat-tab-btn is-active" id="fat-tab-btn-pagamento" data-fat-tab="pagamento" role="tab" aria-selected="true" aria-controls="fat-pane-pagamento">
                        <i class="bx bx-wallet"></i><span class="fat-tab-lbl">Pagamento</span>
                    </button>
                    <button type="button" class="fat-tab-btn" id="fat-tab-btn-receber" data-fat-tab="receber" role="tab" aria-selected="false" aria-controls="fat-pane-receber">
                        <i class="bx bx-time-five"></i><span class="fat-tab-lbl" id="fat-tab-receber-txt">A receber</span>
                    </button>
                    <button type="button" class="fat-tab-btn" id="fat-tab-btn-cliente" data-fat-tab="cliente" role="tab" aria-selected="false" aria-controls="fat-pane-cliente">
                        <i class="bx bx-user"></i><span class="fat-tab-lbl" id="fat-tab-cliente-txt"><?= htmlspecialchars($fat['cliente'] ?: 'Cliente') ?></span>
                    </button>
                    <button type="button" class="fat-tab-btn" id="fat-tab-btn-ajustes" data-fat-tab="ajustes" role="tab" aria-selected="false" aria-controls="fat-pane-ajustes">
                        <i class="bx bxs-discount"></i><span class="fat-tab-lbl" id="fat-tab-ajustes-txt">Ajustes</span>
                    </button>
                </div>
            </div>

            <!-- Aba 1: Pagamento -->
            <div class="fat-tab-pane is-active" id="fat-pane-pagamento" role="tabpanel" aria-labelledby="fat-tab-btn-pagamento">
                <div class="fat-pane-scroll">
                    <div class="fat-card fat-cred-card" id="fat-credito-card">
                        <div class="fat-card-title">
                            <span class="title-text"><i class="bx bx-credit-card-front"></i> Crédito do Cliente</span>
                            <span class="fat-cred-pill" id="fat-cred-saldo-badge">R$ 0,00</span>
                        </div>
                        <p class="fat-cred-prompt">Deseja descontar do crédito ou faturar o valor total?</p>
                        <div class="fat-cred-choices">
                            <button type="button" class="fat-cred-btn" data-acao="usar" id="fat-cred-btn-usar">
                                <span class="fat-cred-btn-title"><i class="bx bx-check-circle"></i> Descontar do crédito</span>
                                <span class="fat-cred-btn-sub" id="fat-cred-usar-sub">Abate até R$ 0,00</span>
                            </button>
                            <button type="button" class="fat-cred-btn" data-acao="nao_usar" id="fat-cred-btn-nao">
                                <span class="fat-cred-btn-title"><i class="bx bx-receipt"></i> Faturar valor total</span>
                                <span class="fat-cred-btn-sub" id="fat-cred-nao-sub">Mantém o crédito no saldo</span>
                            </button>
                        </div>
                        <div class="fat-cred-valor-wrap" id="fat-cred-valor-wrap" style="display:none;">
                            <div>
                                <label for="fat-cred-valor-input">Valor a descontar</label>
                                <input type="text" inputmode="numeric" id="fat-cred-valor-input" placeholder="0,00">
                            </div>
                            <div class="fat-cred-restante-info">
                                Restante após crédito<br>
                                <strong id="fat-cred-restante">R$ 0,00</strong>
                            </div>
                        </div>
                    </div>

                    <div class="fat-card">
                        <div class="fat-card-title">
                            <span class="title-text"><i class="bx bx-wallet"></i> Pagamento no ato</span>
                            <div class="fat-pag-head-actions">
                                <button type="button" class="fat-btn-ghost" id="fat-btn-valor-total" title="Preencher valor restante integral">
                                    <i class="bx bx-check-double"></i> <span id="fat-btn-valor-total-txt">Valor total</span>
                                </button>
                                <button type="button" class="btn-add-pag" id="fat-add-pagamento">
                                    <i class="bx bx-plus"></i> Dividir
                                </button>
                            </div>
                        </div>

                        <div id="fat-pagamentos"></div>
                        <div class="fat-empty" id="fat-pag-vazio">Nenhum pagamento informado. O valor ficará em aberto para recebimento futuro.</div>

                        <div class="fat-maq-resumo" id="fat-maq-resumo">
                            <div class="fat-maq-resumo-top">
                                <div class="fat-maq-resumo-left">
                                    <i class="bx bx-credit-card"></i>
                                    <div class="fat-maq-resumo-meta">
                                        <strong id="fat-maq-taxa-txt">Taxa maquininha: −R$ 0,00</strong>
                                        <small id="fat-maq-detalhe"></small>
                                    </div>
                                </div>
                                <div class="fat-maq-resumo-right">
                                    <small id="fat-maq-liq-lbl">Líquido a cair</small>
                                    <strong id="fat-maq-liq-txt">R$ 0,00</strong>
                                </div>
                            </div>
                            <label class="fat-maq-repasse-lbl" for="fat-repassar-taxa">
                                <input type="checkbox" id="fat-repassar-taxa">
                                <span>Repassar taxa ao cliente</span>
                            </label>
                        </div>

                        <div class="fat-troco-alerta" id="fat-troco-alerta">
                            <div class="fat-troco-label"><i class="bx bx-money"></i> Troco a devolver</div>
                            <div class="fat-troco-val" id="fat-troco-val">R$ 0,00</div>
                        </div>
                    </div>

                    <div class="fat-pend-banner" id="fat-pend-banner">
                        <div class="fat-pend-banner-left">
                            <i class="bx bx-time-five"></i>
                            <span id="fat-pend-banner-txt">A receber: <strong>R$ 0,00</strong> · Venc. Hoje</span>
                        </div>
                        <button type="button" class="fat-pend-banner-btn" id="fat-btn-ir-receber">
                            Configurar <i class="bx bx-right-arrow-alt"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Aba 2: A receber / Parcelamento (Zero-Scroll: só o cronograma rola) -->
            <div class="fat-tab-pane" id="fat-pane-receber" role="tabpanel" aria-labelledby="fat-tab-btn-receber">
                <div class="fat-pane-fixed">
                    <div class="fat-receber-empty" id="fat-receber-empty">
                        <i class="bx bx-check-shield"></i>
                        <h5>Valor integralmente pago</h5>
                        <p>Não há saldo pendente para agendar vencimento ou parcelamento.</p>
                        <button type="button" class="fat-btn-ghost" id="fat-btn-limpar-para-receber">
                            <i class="bx bx-reset"></i> Zerar pagamento para faturar a receber
                        </button>
                    </div>

                    <div class="fat-card" id="fat-pendente-card">
                        <div class="fat-pend-top">
                            <div class="fat-pend-summary">
                                <span class="fat-pend-summary-lbl"><i class="bx bx-time-five"></i> Saldo a receber</span>
                                <strong class="fat-pend-summary-val" id="fat-pend-valor">R$ 0,00</strong>
                            </div>
                            <div class="fat-seg" role="radiogroup" aria-label="Modo do saldo a receber">
                                <label class="active"><input type="radio" name="pend_modo" value="unico" checked> <i class="bx bx-calendar"></i> Vencimento único</label>
                                <label><input type="radio" name="pend_modo" value="parcelado"> <i class="bx bx-layer"></i> Parcelado</label>
                            </div>
                        </div>

                        <div class="fat-pend-fields">
                            <div class="fat-pair-grid">
                                <div>
                                    <label for="fat-pend-venc" id="fat-pend-venc-label">Data de Vencimento</label>
                                    <input type="date" name="pend_vencimento" id="fat-pend-venc" value="<?= date('Y-m-d') ?>">
                                    <div class="fat-mini-chips" role="group" aria-label="Atalhos de vencimento">
                                        <button type="button" class="fat-mini-chip" data-pend-venc-days="0">Hoje</button>
                                        <button type="button" class="fat-mini-chip" data-pend-venc-days="7">+7d</button>
                                        <button type="button" class="fat-mini-chip" data-pend-venc-days="15">+15d</button>
                                        <button type="button" class="fat-mini-chip" data-pend-venc-days="30">+30d</button>
                                    </div>
                                </div>
                                <div>
                                    <label for="fat-pend-forma">Forma prevista</label>
                                    <select name="pend_forma" id="fat-pend-forma">
                                        <?php foreach ($fatFormas as $f) { ?><option value="<?= $f ?>"><?= $f ?></option><?php } ?>
                                    </select>
                                </div>
                            </div>

                            <div class="fat-parc-grid fat-parc-only" id="fat-parc-grid" style="display:none;">
                                <div>
                                    <label for="fat-pend-parcelas">Parcelas</label>
                                    <input type="number" name="pend_parcelas" id="fat-pend-parcelas" min="1" max="120" value="2">
                                </div>
                                <div>
                                    <label for="fat-pend-freq">Frequência</label>
                                    <select name="pend_frequencia" id="fat-pend-freq">
                                        <option value="mensal">Mensal</option>
                                        <option value="quinzenal">Quinzenal</option>
                                        <option value="semanal">Semanal</option>
                                        <option value="personalizado">A cada X dias</option>
                                    </select>
                                </div>
                                <div id="fat-pend-dias-wrap" style="display:none;">
                                    <label for="fat-pend-dias">Dias</label>
                                    <input type="number" name="pend_dias" id="fat-pend-dias" min="1" max="365" value="10">
                                </div>
                            </div>
                        </div>

                        <div class="fat-parcelas-wrap" id="fat-parcelas-wrap">
                            <div class="fat-parcelas-head">
                                <span class="fat-parcelas-head-left">
                                    <span>Cronograma</span>
                                    <span class="fat-parc-quick-group" role="group" aria-label="Atalhos de parcelas">
                                        <button type="button" class="fat-parc-quick" data-pend-parc="2">2x</button>
                                        <button type="button" class="fat-parc-quick" data-pend-parc="3">3x</button>
                                        <button type="button" class="fat-parc-quick" data-pend-parc="6">6x</button>
                                        <button type="button" class="fat-parc-quick" data-pend-parc="12">12x</button>
                                    </span>
                                </span>
                                <span id="fat-parcelas-count">2x</span>
                            </div>
                            <div class="fat-parcelas-prev" id="fat-parcelas-prev"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aba 3: Cliente & Descrição (Zero-Scroll: lista embutida rola) -->
            <div class="fat-tab-pane" id="fat-pane-cliente" role="tabpanel" aria-labelledby="fat-tab-btn-cliente">
                <div class="fat-pane-fixed">
                    <div class="fat-cli-pane-top">
                        <div>
                            <label for="fat-descricao"><i class="bx bx-file"></i> Descrição</label>
                            <input type="text" name="descricao" id="fat-descricao" value="<?= htmlspecialchars($fat['descricao']) ?>">
                        </div>
                        <div class="fat-cli-picker" id="fat-cli-picker">
                            <div class="fat-cli-header">
                                <label for="fat-cliente"><i class="bx bx-user"></i> Cliente*</label>
                                <div class="fat-cli-actions">
                                    <button type="button" class="fat-cli-toggle-btn" id="fat-cli-toggle-btn" title="Exibir todos os clientes">
                                        <i class="bx bx-list-ul"></i> Todos
                                    </button>
                                    <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'aCliente')) : ?>
                                        <button type="button" class="btn-novo-cliente-inline js-open-cadastro-rapido-cliente" data-cr-target="faturar" title="Cadastrar novo cliente">
                                            <i class="bx bx-user-plus"></i> Novo
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <input type="text" name="cliente" id="fat-cliente" value="<?= htmlspecialchars($fat['cliente']) ?>" placeholder="Digite para buscar ou selecione abaixo..." autocomplete="off">
                        </div>
                    </div>

                    <div class="fat-cli-dropdown" id="fat-cli-dropdown" role="listbox" aria-label="Clientes cadastrados"></div>
                </div>
            </div>

            <!-- Aba 4: Ajustes (Desconto / Acréscimo, Cupom e Data) -->
            <div class="fat-tab-pane" id="fat-pane-ajustes" role="tabpanel" aria-labelledby="fat-tab-btn-ajustes">
                <div class="fat-pane-scroll">
                    <div class="fat-card">
                        <div class="fat-card-title">
                            <span class="title-text"><i class="bx bxs-discount"></i> Desconto ou Acréscimo</span>
                        </div>
                        <div class="fat-box-desc">
                            <div class="fat-desc-header">
                                <div class="fat-seg-ajuste" title="Alternar entre Desconto e Acréscimo">
                                    <button type="button" class="fat-seg-btn active" data-modo="desconto">Desconto</button>
                                    <button type="button" class="fat-seg-btn" data-modo="acrescimo">Acréscimo</button>
                                </div>
                            </div>
                            <div class="fat-desc-wrap">
                                <input type="text" inputmode="<?= $fat['tipo_desconto'] === 'porcento' ? 'decimal' : 'numeric' ?>" name="desconto_valor" id="fat-desconto" placeholder="<?= $fat['tipo_desconto'] === 'porcento' ? '0' : '0,00' ?>" value="<?= (float) $fat['desconto'] > 0 ? ($fat['tipo_desconto'] === 'porcento' ? rtrim(rtrim(number_format($fat['desconto'], 2, ',', ''), '0'), ',') : number_format($fat['desconto'], 2, ',', '.')) : '' ?>">
                                <div class="fat-toggle">
                                    <button type="button" data-tipo="real">R$</button>
                                    <button type="button" data-tipo="porcento">%</button>
                                </div>
                            </div>
                            <div class="fat-desc-info" id="fat-desc-info"></div>
                        </div>

                        <div class="fat-cupom-bar" id="fat-cupom-bar">
                            <div class="fat-cupom-input-row" id="fat-cupom-input-row">
                                <div class="fat-cupom-input-wrap">
                                    <i class="bx bxs-coupon"></i>
                                    <input type="text" id="fat-cupom-input" placeholder="Cupom de desconto" autocomplete="off" maxlength="50">
                                </div>
                                <button type="button" id="fat-cupom-aplicar">Aplicar</button>
                            </div>
                            <div class="fat-cupom-applied" id="fat-cupom-applied">
                                <span class="fat-cupom-applied-info">
                                    <i class="bx bxs-coupon"></i>
                                    <span id="fat-cupom-applied-txt">CUPOM</span>
                                </span>
                                <button type="button" id="fat-cupom-remover">× Remover</button>
                            </div>
                            <div class="fat-cupom-msg" id="fat-cupom-msg"></div>
                        </div>
                    </div>

                    <div class="fat-card" id="fat-data-pag-wrap">
                        <div class="fat-card-title">
                            <span class="title-text"><i class="bx bx-calendar"></i> Data do recebimento</span>
                        </div>
                        <div class="fat-date-row">
                            <input type="date" name="data_pagamento" id="fat-data-pagamento" value="<?= date('Y-m-d') ?>">
                            <button type="button" class="fat-btn-ghost" id="fat-btn-data-hoje">Hoje</button>
                            <button type="button" class="fat-btn-ghost" id="fat-btn-data-ontem">Ontem</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true" id="btn-cancelar-faturar">
                <span class="button__icon"><i class="bx bx-x"></i></span><span class="button__text2">Cancelar</span>
            </button>
            <button type="button" class="button btn btn-success" id="fat-btn-confirmar">
                <span class="button__icon"><i class="bx bx-check"></i></span><span class="button__text2" id="fat-btn-texto">Faturar</span>
            </button>
        </div>
    </form>
</div>

<script type="text/javascript">
(function ($) {
    var FAT = {
        modo: <?= json_encode($fatModo) ?>,
        urlDados: <?= json_encode($fat['url_dados']) ?>,
        urlFaturar: <?= json_encode($fat['url_faturar']) ?>,
        urlClientes: <?= json_encode($fatUrlClientes) ?>,
        urlSaldoCliente: <?= json_encode($fatUrlSaldoCliente) ?>,
        formas: <?= json_encode($fatFormas) ?>,
        bruto: <?= json_encode(round((float) $fat['total'], 2)) ?>,
        itens: 0,
        pdvOnSubmit: null,
        maquininha: <?= json_encode($fatMaqCfg) ?>
    };
    var $m = $('#modal-faturar');
    if ($m.length && $m.parent()[0] !== document.body) {
        $m.appendTo(document.body);
    }

    var activeTab = 'pagamento';
    var cliState = {
        cacheDefault: null,
        items: [],
        activeIdx: -1,
        timer: null,
        xhr: null,
        seq: 0,
        loadedQuery: null,
        selectedName: ($('#fat-cliente').val() || '').trim(),
        hasLocalChange: false
    };
    var creditoState = {
        clienteId: parseInt($('#fat-clientes-id').val(), 10) || 0,
        saldo: 0,
        decisao: '',
        valorManual: null,
        reqId: 0
    };

    function syncFatVh() {
        var h = (window.visualViewport && window.visualViewport.height) ? window.visualViewport.height : window.innerHeight;
        if (h > 100) {
            document.documentElement.style.setProperty('--fat-vh', Math.round(h) + 'px');
        }
    }
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', function () {
            if ($m.hasClass('in')) syncFatVh();
        });
        window.visualViewport.addEventListener('scroll', function () {
            if ($m.hasClass('in')) syncFatVh();
        });
    }
    window.addEventListener('orientationchange', function () {
        if ($m.hasClass('in')) setTimeout(syncFatVh, 100);
    });

    function esc(s) {
        return $('<div>').text(s === null || s === undefined ? '' : String(s)).html();
    }
    function parseMoney(v) {
        if (v === null || v === undefined) return 0;
        v = String(v).replace(/[^0-9,.\-]/g, '');
        if (v.indexOf(',') !== -1) v = v.replace(/\./g, '').replace(',', '.');
        var n = parseFloat(v);
        return isNaN(n) ? 0 : n;
    }
    function r2(n) { return Math.round((n + 0.0000001) * 100) / 100; }
    function brl(n) { return 'R$ ' + (n || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function fmtInput(n) { return n > 0 ? n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : ''; }
    function getHojeIso(offsetDias) {
        var now = new Date();
        if (offsetDias) now.setDate(now.getDate() + offsetDias);
        var y = now.getFullYear();
        var m = String(now.getMonth() + 1).padStart(2, '0');
        var d = String(now.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + d;
    }

    function switchTab(tab, opts) {
        var valid = { pagamento: 1, receber: 1, cliente: 1, ajustes: 1 };
        if (!valid[tab]) tab = 'pagamento';
        activeTab = tab;

        $m.find('.fat-tab-btn').each(function () {
            var isAct = $(this).data('fat-tab') === tab;
            $(this).toggleClass('is-active', isAct).attr('aria-selected', isAct ? 'true' : 'false');
            if (isAct && typeof this.scrollIntoView === 'function') {
                try { this.scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' }); } catch (e) {}
            }
        });
        $m.find('.fat-tab-pane').removeClass('is-active');
        $('#fat-pane-' + tab).addClass('is-active');

        if (tab === 'cliente') {
            if (cliState.loadedQuery === null || !cliState.items.length) {
                openCliList(true);
            }
            if (opts && opts.focusInput) {
                setTimeout(function () { $('#fat-cliente').trigger('focus'); }, 40);
            }
        } else if (tab === 'ajustes' && opts && opts.focusInput) {
            setTimeout(function () { $('#fat-desconto').trigger('focus'); }, 40);
        } else if (tab === 'receber' && opts && opts.focusInput) {
            setTimeout(function () { $('#fat-pend-venc').trigger('focus'); }, 40);
        }
    }

    function setClienteSaldo(clienteId, saldoVal, resetDecisao) {
        var cid = parseInt(clienteId, 10) || 0;
        var mudouCliente = cid !== creditoState.clienteId;
        creditoState.clienteId = cid;
        creditoState.saldo = r2(Math.max(0, parseFloat(saldoVal) || 0));
        if (mudouCliente || resetDecisao) {
            creditoState.decisao = '';
            creditoState.valorManual = null;
        }
        atualizar();
    }

    function carregarSaldoCliente(clienteId, resetDecisao) {
        var cid = parseInt(clienteId, 10) || 0;
        if (cid <= 0) {
            setClienteSaldo(0, 0, true);
            return $.Deferred().resolve().promise();
        }
        var req = ++creditoState.reqId;
        return $.getJSON(FAT.urlSaldoCliente + '/' + cid).done(function (res) {
            if (req !== creditoState.reqId) return;
            if (res && res.result) {
                setClienteSaldo(cid, res.saldo_credito || 0, resetDecisao);
            }
        });
    }

    function getClienteFormularioPagina() {
        if (FAT.modo === 'pdv') return null;
        var $nome = $('#cliente');
        if (!$nome.length) return null;
        var nome = ($nome.val() || '').trim().split(' | Telefone:')[0].trim();
        var id = parseInt($('#clientes_id').val(), 10) || 0;
        return { id: id, nome: nome };
    }

    function closeCliDropdown() {
        $('#fat-cli-dropdown').removeClass('open');
        cliState.activeIdx = -1;
    }

    function selectCliente(c, triggerEvent) {
        if (!c) return;
        var cid = parseInt(c.id, 10) || 0;
        var mudouCliente = cid !== creditoState.clienteId;
        $('#fat-clientes-id').val(cid || '');
        $('#fat-cliente').val(c.nome || '');
        cliState.selectedName = (c.nome || '').trim();
        if (triggerEvent !== false) {
            cliState.hasLocalChange = true;
        }
        if (typeof c.saldo_credito !== 'undefined') {
            setClienteSaldo(cid, c.saldo_credito, mudouCliente);
        } else if (mudouCliente) {
            setClienteSaldo(cid, 0, true);
            if (cid > 0) {
                carregarSaldoCliente(cid, true);
            }
        }
        atualizar();
        if (triggerEvent !== false) {
            $(document).trigger('fat:clienteAlterado', [c]);
            cliState.loadedQuery = null;
            switchTab('pagamento');
        }
    }

    function renderCliDropdown(list, termo) {
        var $dd = $('#fat-cli-dropdown');
        cliState.items = Array.isArray(list) ? list : [];
        cliState.activeIdx = -1;
        cliState.loadedQuery = String(termo || '');
        var currentId = parseInt($('#fat-clientes-id').val(), 10) || 0;

        var headTxt = termo
            ? 'Resultados para "' + esc(termo) + '"'
            : 'Clientes cadastrados';
        var html = '<div class="fat-cli-dropdown-head">' + headTxt + '</div>';

        if (!cliState.items.length) {
            html += '<div class="fat-cli-empty">Nenhum cliente encontrado.</div>';
        } else {
            cliState.items.forEach(function (c, idx) {
                var isSel = currentId > 0 && parseInt(c.id, 10) === currentId;
                var subs = [];
                if (c.celular) subs.push('Cel: ' + c.celular);
                else if (c.telefone) subs.push('Tel: ' + c.telefone);
                if (c.documento) subs.push('Doc: ' + c.documento);
                var saldoCli = r2(parseFloat(c.saldo_credito) || 0);
                var badges = '';
                if (saldoCli > 0.009) {
                    badges += '<span class="fat-cli-badge is-credit">Crédito ' + brl(saldoCli) + '</span>';
                }
                if (c.is_consumidor_final) {
                    badges += '<span class="fat-cli-badge">Padrão</span>';
                } else if (isSel) {
                    badges += '<span class="fat-cli-badge">Selecionado</span>';
                }

                html += '<div class="fat-cli-item' + (isSel ? ' is-selected' : '') + '" data-idx="' + idx + '" role="option">' +
                    '<div class="fat-cli-item-main"><span>' + esc(c.nome) + '</span>' + (badges ? '<span style="display:inline-flex;gap:4px;flex-shrink:0;">' + badges + '</span>' : '') + '</div>' +
                    (subs.length ? '<div class="fat-cli-item-sub">' + esc(subs.join(' • ')) + '</div>' : '') +
                    '</div>';
            });
        }
        $dd.html(html).addClass('open');
    }

    function fetchClientes(q) {
        var termo = String(q || '').trim();
        if (!termo && Array.isArray(cliState.cacheDefault)) {
            renderCliDropdown(cliState.cacheDefault, '');
            return;
        }
        if (cliState.xhr && cliState.xhr.readyState !== 4) {
            cliState.xhr.abort();
        }
        var mySeq = ++cliState.seq;
        $('#fat-cli-dropdown').html('<div class="fat-cli-empty">Carregando clientes...</div>').addClass('open');
        cliState.xhr = $.ajax({
            url: FAT.urlClientes,
            type: 'GET',
            dataType: 'json',
            cache: false,
            timeout: 15000,
            data: { q: termo, limit: 25, _: Date.now() }
        }).done(function (res) {
            cliState.xhr = null;
            if (mySeq !== cliState.seq) return;
            var list = (res && res.result && Array.isArray(res.clientes)) ? res.clientes : [];
            if (!termo) {
                cliState.cacheDefault = list;
            }
            renderCliDropdown(list, termo);
        }).fail(function (xhr, status) {
            if (cliState.xhr === xhr) cliState.xhr = null;
            if (status === 'abort' || (xhr && xhr.status === 401)) return;
            if (mySeq !== cliState.seq) return;
            $('#fat-cli-dropdown').html('<div class="fat-cli-empty">Erro ao carregar clientes.</div>').addClass('open');
        });
    }

    function openCliList(forceAll) {
        var q = forceAll ? '' : ($('#fat-cliente').val() || '').trim();
        if (!forceAll && cliState.selectedName && q === cliState.selectedName) {
            q = '';
        }
        fetchClientes(q);
    }

    function calcularAjuste() {
        var modo = $('#fat-ajuste-modo').val();
        var tipo = $('#fat-desconto-tipo').val();
        var v = Math.max(0, parseMoney($('#fat-desconto').val()));
        var val = 0;
        if (tipo === 'porcento') {
            if (modo === 'desconto') v = Math.min(100, v);
            val = FAT.bruto * v / 100;
        } else {
            val = v;
        }
        if (modo === 'desconto') {
            val = Math.min(FAT.bruto, val);
        }
        return r2(val);
    }

    function liquido() {
        var modo = $('#fat-ajuste-modo').val();
        var ajuste = calcularAjuste();
        if (modo === 'acrescimo') {
            return r2(FAT.bruto + ajuste);
        }
        return r2(FAT.bruto - ajuste);
    }

    function classificarFormaMaq(forma) {
        var f = String(forma || '').trim().toLowerCase()
            .replace(/[áàâã]/g, 'a').replace(/[éê]/g, 'e').replace(/í/g, 'i')
            .replace(/[óôõ]/g, 'o').replace(/ú/g, 'u').replace(/ç/g, 'c');
        if (f.indexOf('pix') !== -1) return 'pix';
        if (f.indexOf('debito') !== -1) return 'debito';
        if (f.indexOf('credito') !== -1 && f.indexOf('cliente') === -1) return 'credito';
        return '';
    }

    function obterTaxaInfoMaq(forma, parcelas, bandeira) {
        var cfg = FAT.maquininha || {};
        var tipo = classificarFormaMaq(forma);
        var defaultPrazo = tipo === 'pix' ? 0 : (tipo === 'debito' ? 1 : (tipo === 'credito' ? 30 : 0));
        if (!tipo) return { pct: 0, prazo: 0 };
        var p = tipo === 'credito' ? Math.max(1, Math.min(12, parseInt(parcelas, 10) || 1)) : 1;
        var bKey = bandeira || 'todas';
        var entry = null;
        if (cfg.bandeiras && cfg.bandeiras[bKey] && cfg.bandeiras[bKey][tipo] && cfg.bandeiras[bKey][tipo][p]) {
            var cand = cfg.bandeiras[bKey][tipo][p];
            if ((parseFloat(cand.taxa_pct) || 0) > 0 || cand.conta_destino_id) {
                entry = cand;
            }
        }
        if (!entry && cfg.bandeiras && cfg.bandeiras.todas && cfg.bandeiras.todas[tipo] && cfg.bandeiras.todas[tipo][p]) {
            entry = cfg.bandeiras.todas[tipo][p];
        }
        if (entry) {
            return {
                pct: cfg.ativo ? (parseFloat(entry.taxa_pct) || 0) : 0,
                prazo: Math.max(0, parseInt(entry.prazo_dias, 10) || 0)
            };
        }
        if (!cfg.ativo || !cfg.taxas) return { pct: 0, prazo: defaultPrazo };
        if (tipo === 'pix') return { pct: parseFloat(cfg.taxas.pix) || 0, prazo: defaultPrazo };
        if (tipo === 'debito') return { pct: parseFloat(cfg.taxas.debito) || 0, prazo: defaultPrazo };
        var cred = cfg.taxas.credito || {};
        return { pct: parseFloat(cred[p] || cred[String(p)]) || 0, prazo: defaultPrazo };
    }

    function obterTaxaPctMaq(forma, parcelas, bandeira) {
        return obterTaxaInfoMaq(forma, parcelas, bandeira).pct;
    }

    function buildParcelasOptions(selected) {
        var cfg = FAT.maquininha || {};
        var ativo = !!cfg.ativo && !!cfg.taxas;
        var cred = (cfg.taxas && cfg.taxas.credito) ? cfg.taxas.credito : {};
        var sel = Math.max(1, Math.min(12, parseInt(selected, 10) || 1));
        var html = '';
        for (var i = 1; i <= 12; i++) {
            var pct = ativo ? (parseFloat(cred[i] || cred[String(i)]) || 0) : 0;
            var label = i + 'x' + (pct > 0 ? ' · ' + pct.toFixed(2).replace('.', ',') + '%' : '');
            html += '<option value="' + i + '"' + (i === sel ? ' selected' : '') + '>' + label + '</option>';
        }
        return html;
    }

    function syncParcelasVisibility($row) {
        var forma = $row.find('.fat-pag-forma').val();
        var tipo = classificarFormaMaq(forma);
        var isCred = tipo === 'credito';
        var $parc = $row.find('.fat-pag-parcelas');
        if (isCred) {
            $parc.show();
        } else {
            $parc.val('1').hide();
        }
        var $band = $row.find('.fat-pag-bandeira');
        if ($band.length) {
            if (tipo === 'credito' || tipo === 'debito') {
                $band.show();
            } else {
                $band.val('todas').hide();
            }
        }
    }

    function getTotaisPagamentos() {
        var s = 0, din = 0, taxaSimulada = 0, detalhes = [];
        var repassar = $('#fat-repassar-taxa').is(':checked');
        $('#fat-pagamentos .fat-pag-row').each(function () {
            var $row = $(this);
            var forma = $row.find('.fat-pag-forma').val();
            var parcelas = parseInt($row.find('.fat-pag-parcelas').val(), 10) || 1;
            var bandeira = $row.find('.fat-pag-bandeira').val() || 'todas';
            var val = parseMoney($row.find('.fat-pag-valor').val());
            s += val;
            if (forma === 'Dinheiro') din += val;
            if (val > 0.004) {
                var info = obterTaxaInfoMaq(forma, parcelas, bandeira);
                if (info.pct > 0 && info.pct < 100) {
                    var tx = r2(val * info.pct / 100);
                    taxaSimulada += tx;
                    var tag = classificarFormaMaq(forma) === 'credito' ? ('Crédito ' + parcelas + 'x') : forma;
                    var prazoTxt = info.prazo > 0 ? (' · D+' + info.prazo) : ' · D+0';
                    detalhes.push(tag + ' · ' + info.pct.toFixed(2).replace('.', ',') + '%' + prazoTxt);
                }
            }
        });
        return {
            total: r2(s),
            dinheiro: r2(din),
            taxaTotal: repassar ? 0 : r2(taxaSimulada),
            taxaOriginal: r2(taxaSimulada),
            repassar: repassar,
            detalhes: detalhes
        };
    }

    function addPagamento(forma, valor, parcelas, skipFocus) {
        var opts = FAT.formas.map(function (f) {
            return '<option value="' + esc(f) + '"' + (f === forma ? ' selected' : '') + '>' + esc(f) + '</option>';
        }).join('');
        var tipo = classificarFormaMaq(forma);
        var isCred = tipo === 'credito';
        var showBand = !!(FAT.maquininha && FAT.maquininha.tem_bandeiras_custom);
        var bandHtml = showBand
            ? '<select name="pag_bandeira[]" class="fat-pag-bandeira" aria-label="Bandeira"' + ((tipo === 'credito' || tipo === 'debito') ? '' : ' style="display:none;"') + '>' +
                '<option value="todas">Todas</option>' +
                '<option value="visa_master">Visa/Master</option>' +
                '<option value="elo">Elo</option>' +
                '<option value="hiper_amex">Hiper/Amex</option>' +
              '</select>'
            : '<input type="hidden" name="pag_bandeira[]" class="fat-pag-bandeira" value="todas">';
        var valStr = valor > 0 ? fmtInput(valor) : '';
        var $row = $('<div class="fat-pag-row">' +
            '<select name="pag_forma[]" class="fat-pag-forma">' + opts + '</select>' +
            bandHtml +
            '<select name="pag_parcelas[]" class="fat-pag-parcelas" aria-label="Parcelas no cartão"' + (isCred ? '' : ' style="display:none;"') + '>' + buildParcelasOptions(parcelas || 1) + '</select>' +
            '<input type="text" inputmode="numeric" class="fat-pag-valor" name="pag_valor[]" placeholder="0,00" value="' + valStr + '">' +
            '<button type="button" class="fat-rm" title="Remover"><i class="bx bx-x"></i></button></div>');
        $('#fat-pagamentos').append($row);
        atualizar();
        if (!skipFocus && window.innerWidth > 767) {
            var $inp = $row.find('.fat-pag-valor');
            setTimeout(function () { $inp.trigger('focus').trigger('select'); }, 30);
        }
        return $row;
    }

    function renderParcelas(pend) {
        var $wrap = $('#fat-parcelas-wrap');
        var $prev = $('#fat-parcelas-prev').empty();
        var modo = $('input[name=pend_modo]:checked').val();
        if (modo !== 'parcelado' || pend <= 0.004) {
            $wrap.hide();
            return;
        }
        var n = Math.max(1, Math.min(120, parseInt($('#fat-pend-parcelas').val(), 10) || 1));
        var freq = $('#fat-pend-freq').val();
        var dias = Math.max(1, parseInt($('#fat-pend-dias').val(), 10) || 1);
        var ini = $('#fat-pend-venc').val();
        if (!ini) {
            $wrap.hide();
            return;
        }
        var p = ini.split('-'), base = new Date(+p[0], +p[1] - 1, +p[2]);
        var cents = Math.round(pend * 100), parc = Math.floor(cents / n), resto = cents - parc * n;
        var html = '';
        for (var i = 0; i < n; i++) {
            var d = new Date(base.getTime());
            if (i > 0) {
                if (freq === 'semanal') d.setDate(d.getDate() + i * 7);
                else if (freq === 'quinzenal') d.setDate(d.getDate() + i * 15);
                else if (freq === 'personalizado') d.setDate(d.getDate() + i * dias);
                else {
                    var dia = base.getDate();
                    d = new Date(base.getFullYear(), base.getMonth() + i, 1);
                    var ult = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
                    d.setDate(Math.min(dia, ult));
                }
            }
            var val = (parc + (i === n - 1 ? resto : 0)) / 100;
            html += '<div><span>' + (i + 1) + 'ª — ' + d.toLocaleDateString('pt-BR') + '</span><strong>' + brl(val) + '</strong></div>';
        }
        $prev.html(html);
        $('#fat-parcelas-count').text(n + 'x · ' + brl(pend / n) + ' méd.');
        $wrap.css('display', 'flex');
    }

    function getCreditoAplicado(liq) {
        if (creditoState.saldo <= 0.009 || creditoState.decisao !== 'usar') {
            return 0;
        }
        var maxCred = r2(Math.min(creditoState.saldo, Math.max(0, liq)));
        if (maxCred <= 0.004) return 0;
        if (creditoState.valorManual !== null) {
            return r2(Math.min(maxCred, Math.max(0, creditoState.valorManual)));
        }
        return maxCred;
    }

    function resetModalState() {
        $('input[name=pend_modo][value="unico"]').prop('checked', true);
        $('.fat-seg label').removeClass('active');
        $('input[name=pend_modo]:checked').closest('label').addClass('active');
        $('#fat-pend-parcelas').val('2');
        $('#fat-pend-freq').val('mensal');
        $('#fat-pend-dias').val('10');
        $('#fat-repassar-taxa').prop('checked', false);
        $('#fat-repassar-taxa-post').val('0');
        cliState.loadedQuery = null;
        switchTab('pagamento');
    }

    function atualizar() {
        var modoAjuste = $('#fat-ajuste-modo').val();
        var ajuste = calcularAjuste();
        var liq = liquido();
        var tipo = $('#fat-desconto-tipo').val();

        var temCredito = creditoState.saldo > 0.009 && (parseInt($('#fat-clientes-id').val(), 10) || 0) > 0;
        var creditoUsado = getCreditoAplicado(liq);
        var restante = r2(Math.max(0, liq - creditoUsado));

        $('#fat-credito-card').toggle(temCredito);
        if (temCredito) {
            var maxPossivel = r2(Math.min(creditoState.saldo, liq));
            var sobraSeUsarMax = r2(creditoState.saldo - maxPossivel);
            $('#fat-cred-saldo-badge').text(brl(creditoState.saldo));
            $('#fat-cred-btn-usar').toggleClass('active', creditoState.decisao === 'usar');
            $('#fat-cred-btn-nao').toggleClass('active', creditoState.decisao === 'nao_usar');
            $('#fat-cred-usar-sub').text('Abate ' + brl(maxPossivel) + ' • Sobra ' + brl(sobraSeUsarMax));
            $('#fat-cred-nao-sub').text('Mantém ' + brl(creditoState.saldo) + ' no saldo');
            $('#fat-cred-valor-wrap').toggle(creditoState.decisao === 'usar');
            if (creditoState.decisao === 'usar') {
                if (!$('#fat-cred-valor-input').is(':focus')) {
                    $('#fat-cred-valor-input').val(creditoUsado > 0 ? fmtInput(creditoUsado) : '');
                }
                $('#fat-cred-restante').text(brl(restante));
            }
        }
        $('#fat-usar-credito').val(creditoUsado > 0.004 ? '1' : '0');
        $('#fat-credito-valor-post').val(creditoUsado.toFixed(2));

        $('#fat-pagamentos .fat-pag-row').each(function () {
            syncParcelasVisibility($(this));
        });
        var totais = getTotaisPagamentos();
        var pago = totais.total;
        var diff = r2(pago - restante);

        if (totais.taxaOriginal > 0.004) {
            var valorRecebidoEfetivo = r2(Math.min(pago, restante > 0 ? restante : pago));
            var $maqBox = $('#fat-maq-resumo');
            if (totais.repassar) {
                $maqBox.addClass('is-repasse');
                $('#fat-maq-taxa-txt').text('Taxa por conta do cliente');
                $('#fat-maq-detalhe').text(totais.detalhes.join('  •  ') + '  •  Sem desconto no recebimento');
                $('#fat-maq-liq-lbl').text('Você recebe líquido');
                $('#fat-maq-liq-txt').text(brl(valorRecebidoEfetivo));
                $('#fat-repassar-taxa-post').val('1');
            } else {
                var liquidoPosTaxa = r2(Math.max(0, valorRecebidoEfetivo - totais.taxaOriginal));
                $maqBox.removeClass('is-repasse');
                $('#fat-maq-taxa-txt').text('Taxa maquininha: −' + brl(totais.taxaOriginal));
                $('#fat-maq-detalhe').text(totais.detalhes.join('  •  '));
                $('#fat-maq-liq-lbl').text('Líquido a cair');
                $('#fat-maq-liq-txt').text(brl(liquidoPosTaxa));
                $('#fat-repassar-taxa-post').val('0');
            }
            $maqBox.css('display', 'flex');
        } else {
            $('#fat-maq-resumo').removeClass('is-repasse').hide();
            $('#fat-repassar-taxa-post').val('0');
        }

        $('#fat-subtotal').text(brl(FAT.bruto));
        $('#fat-subtotal-wrap').toggle(ajuste > 0.004);
        $('#fat-liquido').text(brl(liq));
        $('.fat-toggle button').removeClass('active').filter('[data-tipo="' + tipo + '"]').addClass('active');

        // Atualiza rótulos das 4 abas
        var cliNomeAtual = $.trim($('#fat-cliente').val()) || 'Cliente';
        $('#fat-tab-cliente-txt').text(cliNomeAtual);

        var cupomAtivo = $.trim($('#fat-cupom-codigo').val());
        var dataPg = $('#fat-data-pagamento').val();
        var dataCustom = Boolean(dataPg && dataPg !== getHojeIso());
        var $tabAjustes = $('#fat-tab-btn-ajustes');
        if (cupomAtivo) {
            $('#fat-tab-ajustes-txt').text('Cupom ' + cupomAtivo);
            $tabAjustes.addClass('is-set').removeClass('is-acrescimo');
        } else if (ajuste > 0.004) {
            var prefixoAj = modoAjuste === 'acrescimo' ? '+ ' : '− ';
            $('#fat-tab-ajustes-txt').text((modoAjuste === 'acrescimo' ? 'Acrésc. ' : 'Desc. ') + prefixoAj + brl(ajuste));
            $tabAjustes.addClass('is-set').toggleClass('is-acrescimo', modoAjuste === 'acrescimo');
        } else if (dataCustom) {
            var dp = dataPg.split('-');
            $('#fat-tab-ajustes-txt').text(dp.length === 3 ? (dp[2] + '/' + dp[1]) : 'Ajustes');
            $tabAjustes.addClass('is-set').removeClass('is-acrescimo');
        } else {
            $('#fat-tab-ajustes-txt').text('Ajustes');
            $tabAjustes.removeClass('is-set is-acrescimo');
        }

        var sinal = modoAjuste === 'acrescimo' ? '+ ' : '− ';
        var pctStr = FAT.bruto > 0 ? (ajuste / FAT.bruto * 100).toFixed(1).replace('.', ',') : 0;
        $('#fat-desc-info').text(ajuste > 0 ? (tipo === 'porcento' ? sinal + brl(ajuste) : sinal + pctStr + '%') : '');

        var temPag = $('#fat-pagamentos .fat-pag-row').length > 0;
        $('#fat-pag-vazio').toggle(!temPag && restante > 0.004);

        // Troco automático
        var troco = 0;
        var erroExcedente = false;
        if (diff > 0.004) {
            if (totais.dinheiro > 0) {
                troco = r2(Math.min(diff, totais.dinheiro));
                $('#fat-troco-alerta').css('display', 'flex');
                $('#fat-troco-val').text(brl(troco));
                if (diff > totais.dinheiro + 0.004) {
                    erroExcedente = true;
                }
            } else {
                $('#fat-troco-alerta').hide();
                erroExcedente = true;
            }
        } else {
            $('#fat-troco-alerta').hide();
        }

        // Botão inteligente "Valor total" <-> "Limpar"
        var $btnTot = $('#fat-btn-valor-total');
        var quitado = restante > 0.004 && pago > 0.004 && diff >= -0.004 && !erroExcedente;
        $btnTot.toggleClass('is-clear', quitado);
        $('#fat-btn-valor-total-txt').text(quitado ? 'Limpar' : 'Valor total');
        $btnTot.find('i').attr('class', quitado ? 'bx bx-eraser' : 'bx bx-check-double');

        // Saldo Pendente / Parcelamento
        var pend = (diff < -0.004) ? -diff : 0;
        var parcelado = $('input[name=pend_modo]:checked').val() === 'parcelado';
        var qtdPendParc = Math.max(1, Math.min(120, parseInt($('#fat-pend-parcelas').val(), 10) || 1));
        var isPers = parcelado && $('#fat-pend-freq').val() === 'personalizado';

        $('#fat-pendente-card').css('display', pend > 0.004 ? 'flex' : 'none');
        $('#fat-receber-empty').css('display', pend <= 0.004 ? 'flex' : 'none');
        $('#fat-pend-valor').text(brl(pend));
        $('#fat-parc-grid').toggle(parcelado).toggleClass('has-dias', isPers);
        $('#fat-pend-dias-wrap').toggle(isPers);
        $('#fat-pend-venc-label').text(parcelado ? '1º vencimento' : 'Data de Vencimento');

        var pendVencVal = $('#fat-pend-venc').val();
        var pendVencLabel = 'Hoje';
        if (pendVencVal && pendVencVal !== getHojeIso()) {
            var pvp = pendVencVal.split('-');
            pendVencLabel = pvp.length === 3 ? (pvp[2] + '/' + pvp[1]) : pendVencVal;
        }
        $m.find('.fat-mini-chip[data-pend-venc-days]').each(function () {
            var offset = parseInt($(this).attr('data-pend-venc-days'), 10) || 0;
            $(this).toggleClass('is-active', pendVencVal === getHojeIso(offset));
        });
        $m.find('.fat-parc-quick[data-pend-parc]').each(function () {
            var nQuick = parseInt($(this).attr('data-pend-parc'), 10) || 0;
            $(this).toggleClass('is-active', parcelado && qtdPendParc === nQuick);
        });
        var $tabReceber = $('#fat-tab-btn-receber');
        if (pend > 0.004) {
            $tabReceber.addClass('is-pending');
            $('#fat-tab-receber-txt').text(parcelado ? ('A receber · ' + qtdPendParc + 'x') : ('A receber · ' + brl(pend)));
            $('#fat-pend-banner-txt').html('A receber: <strong>' + brl(pend) + '</strong> · ' + (parcelado ? (qtdPendParc + 'x · ') : '') + 'Venc. ' + esc(pendVencLabel));
            $('#fat-pend-banner').css('display', 'flex');
        } else {
            $tabReceber.removeClass('is-pending');
            $('#fat-tab-receber-txt').text('A receber');
            $('#fat-pend-banner').hide();
        }
        renderParcelas(pend);

        // Rótulo do botão confirmar (sem parênteses redundantes)
        var txt;
        if (erroExcedente) {
            txt = 'Pagamento excede o restante';
            $('#fat-btn-confirmar').prop('disabled', true);
        } else if (creditoUsado > 0.004 && restante <= 0.004) {
            txt = 'Faturar com Crédito · ' + brl(creditoUsado);
            $('#fat-btn-confirmar').prop('disabled', false);
        } else if (creditoUsado > 0.004 && pend > 0.004) {
            txt = 'Faturar · Crédito + A receber';
            $('#fat-btn-confirmar').prop('disabled', false);
        } else if (pago <= 0 && restante > 0.004) {
            txt = 'Faturar a receber · ' + brl(restante);
            $('#fat-btn-confirmar').prop('disabled', false);
        } else if (troco > 0) {
            txt = 'Faturar · Troco ' + brl(troco);
            $('#fat-btn-confirmar').prop('disabled', false);
        } else if (pend > 0.004) {
            txt = 'Faturar · A receber ' + brl(pend);
            $('#fat-btn-confirmar').prop('disabled', false);
        } else {
            txt = 'Faturar · ' + brl(liq);
            $('#fat-btn-confirmar').prop('disabled', false);
        }
        $('#fat-btn-texto').text(txt);
    }

    function aplicarDados(d) {
        if (typeof d.total !== 'undefined' && d.total !== null) {
            FAT.bruto = r2(parseFloat(d.total) || 0);
            $('#fat-valor').val(FAT.bruto.toFixed(2));
        }
        if (typeof d.cliente_saldo !== 'undefined' && d.cliente_saldo !== null) {
            var cidAtual = parseInt($('#fat-clientes-id').val(), 10) || 0;
            if (!d.clientes_id || cidAtual === (parseInt(d.clientes_id, 10) || 0)) {
                setClienteSaldo(cidAtual, d.cliente_saldo, true);
                return;
            }
        }
        atualizar();
    }

    function carregarDados(resetDesconto) {
        if (FAT.modo === 'pdv' || !FAT.urlDados) {
            return $.Deferred().resolve().promise();
        }
        return $.getJSON(FAT.urlDados).done(function (d) {
            if (!d || !d.result) return;
            if (resetDesconto) {
                var dataHoje = (d.data_hoje && /^\d{4}-\d{2}-\d{2}$/.test(d.data_hoje)) ? d.data_hoje : getHojeIso();
                $('#fat-data-pagamento').val(dataHoje);
                $('#fat-pend-venc').val(dataHoje);
                var tipoInicial = d.tipo_desconto === 'porcento' ? 'porcento' : 'real';
                $('#fat-desconto-tipo').val(tipoInicial);
                var ds = parseFloat(d.desconto) || 0;
                if (window.MaposMoneyInput) {
                    $('#fat-desconto').val(ds > 0 ? (tipoInicial === 'porcento' ? window.MaposMoneyInput.formatPercentTrimmed(ds) : window.MaposMoneyInput.formatNumber(ds)) : '');
                    $('#fat-desconto').attr('inputmode', tipoInicial === 'porcento' ? 'decimal' : 'numeric').attr('placeholder', tipoInicial === 'porcento' ? '0' : '0,00');
                } else {
                    $('#fat-desconto').val(ds > 0 ? String(r2(ds)).replace('.', ',') : '');
                }
                $('#fat-ajuste-modo').val('desconto');
                $('.fat-seg-btn').removeClass('active').filter('[data-modo="desconto"]').addClass('active');
                resetarCupomFat(true);
                var pageCli = getClienteFormularioPagina();
                var serverId = parseInt(d.clientes_id, 10) || 0;
                var serverNome = String(d.cliente || '').trim();
                var pageTemCliente = pageCli && (pageCli.id > 0 || pageCli.nome !== '');
                var pageMudou = pageTemCliente && (
                    (pageCli.id > 0 && pageCli.id !== serverId) ||
                    (pageCli.id === 0 && pageCli.nome.toLowerCase() !== serverNome.toLowerCase())
                );
                if (pageMudou) {
                    selectCliente({ id: pageCli.id, nome: pageCli.nome }, false);
                    carregarSaldoCliente(pageCli.id, true);
                } else if (cliState.hasLocalChange && ($('#fat-cliente').val() || '').trim() !== '') {
                    var cidLocal = parseInt($('#fat-clientes-id').val(), 10) || 0;
                    if (cidLocal > 0) {
                        carregarSaldoCliente(cidLocal, false);
                    }
                } else if (serverId || serverNome) {
                    selectCliente({ id: serverId, nome: serverNome, saldo_credito: d.cliente_saldo }, false);
                }
            }
            FAT.itens = d.itens;
            aplicarDados(d);
        });
    }

    // Eventos do modal
    $m.on('show', function (e) {
        if (e.target !== this) return;
        if ($m.parent()[0] !== document.body) {
            $m.appendTo(document.body);
        }
        syncFatVh();
        $('html, body').addClass('fat-modal-open');
        $('#fat-btn-confirmar').prop('disabled', false);
        if (FAT.modo === 'pdv') {
            atualizar();
            return;
        }
        var hojeIso = getHojeIso();
        $('#fat-data-pagamento').val(hojeIso);
        $('#fat-pend-venc').val(hojeIso);
        var pageCli = getClienteFormularioPagina();
        if (pageCli && (pageCli.id > 0 || pageCli.nome !== '')) {
            selectCliente({ id: pageCli.id, nome: pageCli.nome }, false);
        }
        $('#fat-pagamentos').empty();
        resetModalState();
        atualizar();
        carregarDados(true).always(function () {
            if ($('#fat-pagamentos .fat-pag-row').length === 0) {
                addPagamento('Dinheiro', 0, 1, window.innerWidth <= 767);
            }
        });
    });

    $m.on('hidden', function (e) {
        if (e.target !== this) return;
        closeCliDropdown();
        $('html, body').removeClass('fat-modal-open');
    });

    // Alternância entre as 4 abas fixas
    $m.on('click', '.fat-tab-btn', function () {
        var tab = $(this).data('fat-tab');
        switchTab(tab, { focusInput: tab === 'ajustes' });
    });
    $m.on('click', '#fat-btn-ir-receber', function () {
        switchTab('receber');
    });
    $m.on('click', '#fat-btn-limpar-para-receber', function () {
        $('#fat-pagamentos .fat-pag-valor').val('');
        atualizar();
    });

    // Atalhos rápidos de data na aba Ajustes
    $m.on('click', '#fat-btn-data-hoje', function () {
        $('#fat-data-pagamento').val(getHojeIso(0));
        atualizar();
    });
    $m.on('click', '#fat-btn-data-ontem', function () {
        $('#fat-data-pagamento').val(getHojeIso(-1));
        atualizar();
    });

    // Atalhos rápidos de vencimento e parcelas na aba A receber
    $m.on('click', '.fat-mini-chip[data-pend-venc-days]', function () {
        var offset = parseInt($(this).attr('data-pend-venc-days'), 10) || 0;
        $('#fat-pend-venc').val(getHojeIso(offset));
        atualizar();
    });
    $m.on('click', '.fat-parc-quick[data-pend-parc]', function () {
        var qtd = parseInt($(this).attr('data-pend-parc'), 10) || 2;
        $('input[name=pend_modo][value="parcelado"]').prop('checked', true);
        $('.fat-seg label').removeClass('active');
        $('input[name=pend_modo]:checked').closest('label').addClass('active');
        $('#fat-pend-parcelas').val(String(qtd));
        atualizar();
    });

    // Eventos da aba Cliente (sem resetar busca ao clicar no input)
    $m.on('click', '#fat-cli-toggle-btn', function (e) {
        e.preventDefault();
        fetchClientes('');
        $('#fat-cliente').trigger('focus');
    });
    $m.on('input', '#fat-cliente', function () {
        var val = ($(this).val() || '').trim();
        if (val !== cliState.selectedName) {
            $('#fat-clientes-id').val('');
            cliState.hasLocalChange = true;
        }
        clearTimeout(cliState.timer);
        cliState.timer = setTimeout(function () {
            fetchClientes(val);
        }, 160);
    });
    $m.on('keydown', '#fat-cliente', function (e) {
        var $rows = $('#fat-cli-dropdown .fat-cli-item');
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if ($rows.length) {
                cliState.activeIdx = (cliState.activeIdx + 1) % $rows.length;
                $rows.removeClass('is-active').eq(cliState.activeIdx).addClass('is-active')[0].scrollIntoView({ block: 'nearest' });
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if ($rows.length) {
                cliState.activeIdx = cliState.activeIdx <= 0 ? $rows.length - 1 : cliState.activeIdx - 1;
                $rows.removeClass('is-active').eq(cliState.activeIdx).addClass('is-active')[0].scrollIntoView({ block: 'nearest' });
            }
        } else if (e.key === 'Enter') {
            e.preventDefault();
            e.stopPropagation();
            var idx = cliState.activeIdx >= 0 ? cliState.activeIdx : 0;
            if (cliState.items[idx]) {
                selectCliente(cliState.items[idx], true);
            }
        }
    });
    $m.on('mousedown', '.fat-cli-item', function (e) {
        e.preventDefault();
        var idx = parseInt($(this).attr('data-idx'), 10);
        if (!isNaN(idx) && cliState.items[idx]) {
            selectCliente(cliState.items[idx], true);
        }
    });
    $(document).on('mapos:clienteCadastrado', function (e, cliente, target) {
        cliState.cacheDefault = null;
        cliState.loadedQuery = null;
        if (target === 'faturar' && cliente && cliente.id) {
            selectCliente({ id: cliente.id, nome: cliente.nome }, true);
        } else if (FAT.modo !== 'pdv' && cliente && cliente.id) {
            cliState.hasLocalChange = true;
            selectCliente({ id: cliente.id, nome: cliente.nome }, false);
        }
    });

    // Alternador Desconto <-> Acréscimo
    $m.on('click', '.fat-seg-btn', function () {
        var modo = $(this).data('modo');
        $('.fat-seg-btn').removeClass('active');
        $(this).addClass('active');
        $('#fat-ajuste-modo').val(modo);
        atualizar();
    });

    if (window.MaposMoneyInput) {
        window.MaposMoneyInput.attach('#fat-desconto', {
            isPercent: function () { return $('#fat-desconto-tipo').val() === 'porcento'; }
        });
        window.MaposMoneyInput.attach('#fat-cred-valor-input');
        window.MaposMoneyInput.bindDelegated('#fat-pagamentos', '.fat-pag-valor');
    }

    function aplicarDecisaoCredito(acao, ajustarPagamentos) {
        creditoState.decisao = acao;
        if (acao === 'usar') {
            creditoState.valorManual = null;
        }
        var liq = liquido();
        var cred = getCreditoAplicado(liq);
        var rest = r2(Math.max(0, liq - cred));

        if (ajustarPagamentos !== false) {
            var $rows = $('#fat-pagamentos .fat-pag-row');
            if (acao === 'usar') {
                if (rest <= 0.004) {
                    $rows.remove();
                } else if ($rows.length === 1) {
                    var $inp = $rows.first().find('.fat-pag-valor');
                    var valAtual = parseMoney($inp.val());
                    if (FAT.modo === 'pdv' || Math.abs(valAtual - liq) < 0.01) {
                        $inp.val(fmtInput(rest));
                    }
                }
            } else if (acao === 'nao_usar' && FAT.modo === 'pdv') {
                if ($rows.length === 0) {
                    addPagamento('Dinheiro', liq);
                } else if ($rows.length === 1) {
                    var $inpNao = $rows.first().find('.fat-pag-valor');
                    var vNao = parseMoney($inpNao.val());
                    if (vNao <= 0.004 || vNao < liq - 0.004) {
                        $inpNao.val(fmtInput(liq));
                    }
                }
            }
        }
        atualizar();
    }

    $m.on('click', '.fat-cred-btn', function () {
        aplicarDecisaoCredito($(this).data('acao'), true);
    });
    $m.on('input', '#fat-cred-valor-input', function () {
        creditoState.decisao = 'usar';
        creditoState.valorManual = Math.max(0, parseMoney($(this).val()));
        atualizar();
    });
    $m.on('blur', '#fat-cred-valor-input', function () {
        var liq = liquido();
        var maxCred = r2(Math.min(creditoState.saldo, Math.max(0, liq)));
        var v = Math.min(maxCred, Math.max(0, parseMoney($(this).val())));
        creditoState.valorManual = v;
        $(this).val(v > 0 ? fmtInput(v) : '');
        atualizar();
    });

    $m.on('input change', '#fat-desconto, .fat-pag-valor, #fat-pagamentos select, #fat-pend-parcelas, #fat-pend-freq, #fat-pend-dias, #fat-pend-venc, #fat-data-pagamento, #fat-cliente, #fat-repassar-taxa', atualizar);

    // Botão alternável "Valor total" / "Limpar"
    $m.on('click', '#fat-btn-valor-total', function () {
        if ($(this).hasClass('is-clear')) {
            $('#fat-pagamentos .fat-pag-valor').val('');
            atualizar();
            return;
        }
        var liq = liquido();
        var rest = r2(Math.max(0, liq - getCreditoAplicado(liq)));
        if (rest <= 0.004) return;
        var $rows = $('#fat-pagamentos .fat-pag-row');
        if ($rows.length === 0) {
            addPagamento('Dinheiro', rest);
            return;
        }
        var $first = $rows.first();
        var outros = 0;
        $rows.slice(1).each(function () {
            outros += parseMoney($(this).find('.fat-pag-valor').val());
        });
        var preencher = r2(Math.max(0, rest - outros));
        $first.find('.fat-pag-valor').val(preencher > 0 ? fmtInput(preencher) : '');
        atualizar();
    });

    $m.on('click', '.fat-toggle button', function () {
        var novoTipo = $(this).data('tipo');
        $('#fat-desconto-tipo').val(novoTipo);
        if (window.MaposMoneyInput) {
            window.MaposMoneyInput.switchMode('#fat-desconto', novoTipo);
        }
        atualizar();
    });

    $m.on('click', '#fat-add-pagamento', function () {
        var totais = getTotaisPagamentos();
        var liq = liquido();
        var rest = r2(Math.max(0, liq - getCreditoAplicado(liq)));
        var falta = r2(rest - totais.total);
        addPagamento('Dinheiro', falta > 0 ? falta : 0);
    });

    $m.on('click', '.fat-rm', function () {
        $(this).closest('.fat-pag-row').remove();
        atualizar();
    });

    $m.on('change', 'input[name=pend_modo]', function () {
        $('.fat-seg label').removeClass('active');
        $(this).closest('label').addClass('active');
        atualizar();
    });

    $m.on('blur', '.fat-pag-valor', function () {
        var v = parseMoney($(this).val());
        $(this).val(v > 0 ? fmtInput(v) : '');
        atualizar();
    });

    var fatCupomUrlValidar = <?= json_encode(site_url('pos_servico/validar_cupom')) ?>;

    function ajustarPagamentoUnicoSeIgual(liqAntes, liqDepois) {
        var $rows = $('#fat-pagamentos .fat-pag-row');
        if ($rows.length !== 1) return;
        var $inp = $rows.first().find('.fat-pag-valor');
        var valAtual = parseMoney($inp.val());
        var credAntes = getCreditoAplicado(liqAntes);
        var restAntes = r2(Math.max(0, liqAntes - credAntes));
        if (valAtual > 0.004 && Math.abs(valAtual - restAntes) < 0.02) {
            var credDepois = getCreditoAplicado(liqDepois);
            var restDepois = r2(Math.max(0, liqDepois - credDepois));
            $inp.val(restDepois > 0 ? fmtInput(restDepois) : '');
        }
    }

    function resetarCupomFat(manterDesconto) {
        var liqAntes = liquido();
        $('#fat-cupom-codigo').val('');
        $('#fat-cupom-input').val('');
        $('#fat-cupom-applied').hide();
        $('#fat-cupom-input-row').show();
        $('#fat-cupom-msg').hide().text('');
        $('.fat-box-desc').removeClass('is-cupom-locked');
        if (!manterDesconto) {
            $('#fat-desconto').val('');
            atualizar();
            var liqDepois = liquido();
            ajustarPagamentoUnicoSeIgual(liqAntes, liqDepois);
            atualizar();
        }
    }

    function aplicarCupomFat(cupom) {
        var liqAntes = liquido();
        var tipo = cupom.tipo === 'real' ? 'real' : 'porcento';
        var val = parseFloat(cupom.valor) || 0;

        $('#fat-cupom-codigo').val(cupom.codigo);
        $('#fat-ajuste-modo').val('desconto');
        $('.fat-seg-btn').removeClass('active').filter('[data-modo="desconto"]').addClass('active');
        $('#fat-desconto-tipo').val(tipo);
        if (window.MaposMoneyInput) {
            window.MaposMoneyInput.switchMode('#fat-desconto', tipo);
            $('#fat-desconto').val(tipo === 'porcento' ? window.MaposMoneyInput.formatPercentTrimmed(val) : window.MaposMoneyInput.formatNumber(val));
        } else {
            $('#fat-desconto').val(String(r2(val)).replace('.', ','));
        }

        $('.fat-box-desc').addClass('is-cupom-locked');
        $('#fat-cupom-input-row').hide();
        $('#fat-cupom-msg').hide().text('');
        $('#fat-cupom-applied-txt').text(cupom.codigo + ' • ' + cupom.desconto_label);
        $('#fat-cupom-applied').css('display', 'flex');

        atualizar();
        var liqDepois = liquido();
        ajustarPagamentoUnicoSeIgual(liqAntes, liqDepois);
        atualizar();
    }

    $m.on('click', '#fat-cupom-aplicar', function () {
        var codigo = $.trim($('#fat-cupom-input').val()).toUpperCase();
        var $msg = $('#fat-cupom-msg');
        if (!codigo) {
            $msg.text('Informe o código do cupom.').show();
            $('#fat-cupom-input').focus();
            return;
        }
        var $btn = $(this);
        $btn.prop('disabled', true).text('...');
        $msg.hide().text('');

        $.getJSON(fatCupomUrlValidar, { codigo: codigo }).done(function (res) {
            if (res && res.result && res.cupom) {
                aplicarCupomFat(res.cupom);
                if (window.showMaposToast) window.showMaposToast('Cupom ' + res.cupom.codigo + ' aplicado!', 'success', 2200);
            } else {
                $msg.text((res && res.message) || 'Cupom inválido.').show();
            }
        }).fail(function () {
            $msg.text('Não foi possível validar o cupom.').show();
        }).always(function () {
            $btn.prop('disabled', false).text('Aplicar');
        });
    });

    $m.on('click', '#fat-cupom-remover', function () {
        resetarCupomFat(false);
    });

    $m.on('keydown keypress', 'input', function (e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault();
            if (e.type === 'keydown' && this.id === 'fat-cupom-input') {
                $('#fat-cupom-aplicar').trigger('click');
            }
        }
    });

    function executarSubmissaoFaturamento() {
        var $btn = $('#fat-btn-confirmar');
        if ($btn.prop('disabled')) return;
        var liq = liquido();
        var cred = getCreditoAplicado(liq);
        var rest = r2(Math.max(0, liq - cred));
        var totais = getTotaisPagamentos();
        var pend = r2(rest - totais.total);
        if (pend > 0.004 && !$('#fat-pend-venc').val()) {
            switchTab('receber', { focusInput: true });
            return;
        }
        $btn.prop('disabled', true);
        $('#fat-btn-texto').html('<i class="bx bx-loader-alt bx-spin"></i> Faturando...');

        if (FAT.modo === 'pdv' && typeof FAT.pdvOnSubmit === 'function') {
            var payload = $('#formFaturar').serializeArray();
            FAT.pdvOnSubmit(payload, function () {
                $btn.prop('disabled', false);
                atualizar();
            });
            return;
        }

        $.ajax({
            type: 'POST',
            url: FAT.urlFaturar,
            data: $('#formFaturar').serialize(),
            dataType: 'json'
        }).done(function (data) {
            if (data && data.result) {
                window.location.href = data.redirect;
                return;
            }
            if (data && data.refresh) { aplicarDados(data); }
            Swal.fire({ type: 'warning', title: 'Atenção', text: (data && data.messages) || 'Ocorreu um erro ao faturar.' });
            $btn.prop('disabled', false);
            atualizar();
        }).fail(function (xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.messages) || 'Ocorreu um erro ao faturar.';
            Swal.fire({ type: 'error', title: 'Atenção', text: msg });
            $btn.prop('disabled', false);
            atualizar();
        });
    }

    $('#fat-btn-confirmar').on('click', function () {
        var $btn = $(this);
        if ($btn.prop('disabled')) return;
        if (FAT.itens === 0 || FAT.bruto <= 0) {
            Swal.fire({ type: 'error', title: 'Atenção', text: 'Não é possível faturar sem produtos ou serviços.' });
            return;
        }
        if (!$.trim($('#fat-cliente').val())) {
            switchTab('cliente', { focusInput: true });
            if (window.showMaposToast) window.showMaposToast('Informe o cliente.', 'error', 2500);
            return;
        }

        var cidAtual = parseInt($('#fat-clientes-id').val(), 10) || 0;
        if (cidAtual > 0 && creditoState.saldo > 0.009 && creditoState.decisao === '') {
            var liq = liquido();
            var abateMax = r2(Math.min(creditoState.saldo, liq));
            var sobraRest = r2(Math.max(0, liq - abateMax));
            Swal.fire({
                type: 'question',
                title: 'Cliente possui crédito disponível',
                html: 'Saldo disponível: <strong>' + brl(creditoState.saldo) + '</strong>.<br>' +
                      'Deseja descontar <strong>' + brl(abateMax) + '</strong> do crédito' +
                      (sobraRest > 0.004 ? (' (restará ' + brl(sobraRest) + ')') : ' (quita 100% da nota)') +
                      ' ou faturar o valor total?',
                showCancelButton: true,
                showCloseButton: true,
                confirmButtonColor: '#0284c7',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Descontar do crédito',
                cancelButtonText: 'Faturar valor total'
            }).then(function (res) {
                if (res && res.value) {
                    aplicarDecisaoCredito('usar', true);
                    var liqPos = liquido();
                    var restPos = r2(Math.max(0, liqPos - getCreditoAplicado(liqPos)));
                    if (restPos <= 0.004 || FAT.modo === 'pdv') {
                        executarSubmissaoFaturamento();
                    } else if (window.showMaposToast) {
                        window.showMaposToast('Crédito aplicado! Confira o valor restante e confirme.', 'info', 2800);
                    }
                } else if (res && res.dismiss === 'cancel') {
                    aplicarDecisaoCredito('nao_usar', true);
                    executarSubmissaoFaturamento();
                }
            });
            return;
        }

        executarSubmissaoFaturamento();
    });

    window.MaposFaturarModal = {
        openPdv: function (opts) {
            opts = opts || {};
            FAT.modo = 'pdv';
            FAT.bruto = r2(parseFloat(opts.total) || 0);
            FAT.itens = parseInt(opts.itens, 10) || 0;
            FAT.pdvOnSubmit = typeof opts.onSubmit === 'function' ? opts.onSubmit : null;

            $('#fat-valor').val(FAT.bruto.toFixed(2));
            $('#fat-descricao').val(opts.descricao || 'Venda PDV');
            selectCliente({ id: opts.clienteId || 0, nome: opts.clienteNome || 'Consumidor Final' }, false);
            carregarSaldoCliente(opts.clienteId || 0, true);

            var descVal = Math.max(0, parseFloat(opts.desconto) || 0);
            var descTipo = opts.tipoDesconto === 'porcento' ? 'porcento' : 'real';
            var liquidoInicial = FAT.bruto;

            $('#fat-ajuste-modo').val('desconto');
            $('.fat-seg-btn').removeClass('active').filter('[data-modo="desconto"]').addClass('active');
            $('#fat-desconto-tipo').val(descTipo);
            if (descVal > 0) {
                var descFmt = '';
                if (window.MaposMoneyInput) {
                    descFmt = descTipo === 'porcento'
                        ? window.MaposMoneyInput.formatPercentTrimmed(descVal)
                        : window.MaposMoneyInput.formatNumber(descVal);
                } else {
                    descFmt = descVal.toFixed(2).replace('.', ',');
                }
                $('#fat-desconto')
                    .val(descFmt)
                    .attr('inputmode', descTipo === 'porcento' ? 'decimal' : 'numeric')
                    .attr('placeholder', descTipo === 'porcento' ? '0' : '0,00');
                var descReais = descTipo === 'porcento'
                    ? r2(FAT.bruto * Math.min(100, descVal) / 100)
                    : r2(Math.min(FAT.bruto, descVal));
                liquidoInicial = r2(Math.max(0, FAT.bruto - descReais));
            } else {
                $('#fat-desconto').val('').attr('inputmode', 'numeric').attr('placeholder', '0,00');
            }
            resetarCupomFat(true);
            var hojePdv = getHojeIso();
            $('#fat-data-pagamento').val(hojePdv);
            $('#fat-pend-venc').val(hojePdv);

            $('#fat-pagamentos').empty();
            resetModalState();
            addPagamento(opts.formaPadrao || 'Dinheiro', liquidoInicial, 1, window.innerWidth <= 767);
            atualizar();
            $m.modal('show');
        },
        setCliente: function (id, nome, opts) {
            if (opts && opts.fromPage) {
                cliState.hasLocalChange = Boolean((parseInt(id, 10) || 0) > 0 || String(nome || '').trim() !== '');
            }
            selectCliente({ id: id || 0, nome: nome || '' }, false);
        },
        isOpen: function () {
            return $m.hasClass('in');
        },
        openClienteList: function () {
            if (!$m.hasClass('in')) return;
            switchTab('cliente', { focusInput: true });
            openCliList(true);
        },
        submit: function () {
            $('#fat-btn-confirmar').trigger('click');
        },
        refreshSaldo: function (novoSaldo) {
            var cid = parseInt($('#fat-clientes-id').val(), 10) || 0;
            setClienteSaldo(cid, novoSaldo, true);
        }
    };

    atualizar();
})(jQuery);
</script>
