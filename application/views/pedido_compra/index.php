<?php
    include_once APPPATH . 'views/produtos/partials/menu_acoes_helper.php';
    $podeEditarProduto = $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto');
    $podeAdicionarProduto = $this->permission->checkPermission($this->session->userdata('permissao'), 'aProduto');
    $podeExcluirProduto = $this->permission->checkPermission($this->session->userdata('permissao'), 'dProduto');
    $podeGerenciarCategorias = $podeAdicionarProduto || $podeEditarProduto || $this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema');
    $permsPC = [
        'vProduto' => $this->permission->checkPermission($this->session->userdata('permissao'), 'vProduto'),
        'eProduto' => $podeEditarProduto,
        'dProduto' => $podeExcluirProduto,
    ];
    $isDarkPc = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
?>
<link rel="stylesheet" href="<?= base_url() ?>assets/css/table-custom.css?v=<?= @filemtime(FCPATH . 'assets/css/table-custom.css') ?: '1'; ?>">
<script src="<?= base_url() ?>assets/js/sweetalert2.all.min.js"></script>
<style>
    .widget-title.pc-header-wrap {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        flex-wrap: nowrap !important;
        gap: 8px;
        margin: 0 0 8px 0 !important;
        padding: 4px 6px 6px 10px !important;
        height: auto !important;
        min-height: 0 !important;
        box-sizing: border-box !important;
    }
    .widget-title.pc-header-wrap h5 {
        margin: 0 !important;
        padding: 0 !important;
        float: none !important;
        text-align: left !important;
        font-size: 1.5em !important;
        line-height: 1.25 !important;
        flex: 1 1 auto;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .pc-header-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        flex: 0 0 auto;
        margin: 0;
    }
    .pc-pane-pad .pc-filter-bar select,
    .pc-pane-pad .pc-field select,
    .pc-pane-pad .pc-ped-filter-row select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        line-height: 32px !important;
        overflow: hidden !important;
        padding: 0 28px 0 10px !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 9px center !important;
        background-size: 12px 12px !important;
    }
    .btn-pc-cats {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 32px;
        padding: 0 11px;
        border-radius: 6px;
        border: 1px solid rgba(148, 163, 184, 0.45);
        background: rgba(148, 163, 184, 0.14);
        color: inherit;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        line-height: 1;
        transition: all 0.15s ease;
    }
    .btn-pc-cats:hover {
        background: #2D335B;
        color: #ffffff;
        border-color: #2D335B;
    }

    /* Abas do módulo em pílulas arrastáveis (linha única horizontal) */
    .pc-tabs {
        margin: 0 !important;
        padding: 10px 12px !important;
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center;
        gap: 8px;
        border-bottom: 1px solid rgba(148, 163, 184, 0.25) !important;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        -ms-overflow-style: none;
        cursor: grab;
        user-select: none;
        -webkit-user-select: none;
        touch-action: pan-x;
    }
    .pc-tabs::-webkit-scrollbar {
        display: none;
        width: 0;
        height: 0;
    }
    .pc-tabs::before,
    .pc-tabs::after {
        display: none !important;
        content: none !important;
    }
    .pc-tabs.is-dragging,
    .pc-tabs.is-dragging > li > a {
        cursor: grabbing !important;
    }
    .pc-tabs > li {
        float: none !important;
        margin: 0 !important;
        flex: 0 0 auto;
    }
    .pc-tabs > li > a {
        display: inline-flex !important;
        align-items: center;
        gap: 7px;
        height: 34px;
        padding: 0 14px !important;
        margin: 0 !important;
        border-radius: 999px !important;
        border: 1px solid rgba(148, 163, 184, 0.36) !important;
        background: rgba(148, 163, 184, 0.10) !important;
        color: inherit !important;
        font-weight: 600;
        font-size: 13px;
        line-height: 1 !important;
        white-space: nowrap !important;
        box-sizing: border-box;
        transition: all 0.16s ease;
    }
    .pc-tabs > li > a:hover,
    .pc-tabs > li > a:focus {
        border-color: #64748b !important;
        background: rgba(148, 163, 184, 0.18) !important;
        color: inherit !important;
    }
    .pc-tabs > li.active > a,
    .pc-tabs > li.active > a:hover,
    .pc-tabs > li.active > a:focus {
        background: #2D335B !important;
        border-color: #2D335B !important;
        color: #ffffff !important;
        box-shadow: 0 3px 10px rgba(45, 51, 91, 0.22);
    }
    .pc-tab-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        height: 18px;
        padding: 0 6px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: rgba(148, 163, 184, 0.25);
    }
    .pc-tabs > li.active .pc-tab-count {
        background: rgba(255, 255, 255, 0.24) !important;
        color: #ffffff !important;
    }
    .pc-page-shell.is-dark {
        color: #e2e8f0;
    }
    .pc-page-shell.is-dark .btn-pc-cats {
        background: rgba(30, 41, 59, 0.85);
        border-color: rgba(148, 163, 184, 0.35);
        color: #e2e8f0;
    }
    .pc-page-shell.is-dark .btn-pc-cats:hover {
        background: #0284c7;
        border-color: #0284c7;
        color: #ffffff;
    }
    .pc-page-shell.is-dark .pc-tabs > li > a {
        background: rgba(15, 23, 42, 0.55) !important;
        border-color: rgba(148, 163, 184, 0.32) !important;
        color: #e2e8f0 !important;
    }
    .pc-page-shell.is-dark .pc-tabs > li > a:hover,
    .pc-page-shell.is-dark .pc-tabs > li > a:focus {
        background: rgba(30, 41, 59, 0.92) !important;
        border-color: #64748b !important;
        color: #ffffff !important;
    }
    .pc-page-shell.is-dark .pc-tabs > li.active > a,
    .pc-page-shell.is-dark .pc-tabs > li.active > a:hover,
    .pc-page-shell.is-dark .pc-tabs > li.active > a:focus {
        background: #0284c7 !important;
        border-color: #0284c7 !important;
        color: #ffffff !important;
        box-shadow: 0 3px 12px rgba(2, 132, 199, 0.35);
    }
    .pc-page-shell.is-dark .pc-pill,
    .pc-page-shell.is-dark .pc-dev-chip,
    .pc-page-shell.is-dark .pc-dev-subtab {
        background: rgba(15, 23, 42, 0.55);
        border-color: rgba(148, 163, 184, 0.32);
        color: #e2e8f0;
    }
    .pc-page-shell.is-dark .pc-dev-empty {
        background: rgba(15, 23, 42, 0.45);
        border-color: rgba(148, 163, 184, 0.28);
        color: #cbd5e1;
    }

    .pc-pane-pad {
        padding: 12px;
        box-sizing: border-box;
    }

    /* Pílulas de filtro por bandeira (linha única arrastável horizontalmente) */
    .pc-pills {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 6px;
        margin-bottom: 10px;
        padding: 2px 0;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        -ms-overflow-style: none;
        cursor: grab;
        user-select: none;
        -webkit-user-select: none;
        touch-action: pan-x;
    }
    .pc-pills::-webkit-scrollbar {
        display: none;
        width: 0;
        height: 0;
    }
    .pc-pills.is-dragging,
    .pc-pills.is-dragging .pc-pill {
        cursor: grabbing;
    }
    .pc-pill {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        border: 1px solid rgba(148, 163, 184, 0.35);
        background: rgba(148, 163, 184, 0.10);
        color: inherit;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
        line-height: 1.3;
    }
    .pc-pill:hover {
        border-color: #64748b;
    }
    .pc-pill.active {
        background: #2D335B;
        color: #ffffff;
        border-color: #2D335B;
    }
    .pc-pill-count {
        opacity: 0.82;
        font-size: 11px;
    }
    .pc-flag-dot-vermelha { color: #dc2626; }
    .pc-flag-dot-amarela  { color: #ca8a04; }
    .pc-flag-dot-azul     { color: #2563eb; }
    .pc-flag-dot-verde    { color: #16a34a; }
    .pc-flag-dot-arquivados { color: #6366f1; }
    .pc-pill.active .pc-flag-dot-vermelha { color: #fca5a5; }
    .pc-pill.active .pc-flag-dot-amarela  { color: #fde047; }
    .pc-pill.active .pc-flag-dot-azul     { color: #93c5fd; }
    .pc-pill.active .pc-flag-dot-verde    { color: #86efac; }
    .pc-pill.active .pc-flag-dot-arquivados { color: #c7d2fe; }

    /* Barra de filtros responsiva */
    .pc-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        margin-bottom: 10px;
    }
    .pc-filter-bar input[type="text"],
    .pc-filter-bar select {
        height: 34px !important;
        min-height: 34px !important;
        max-height: 34px !important;
        line-height: 32px !important;
        border-radius: 6px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
        font-size: 12.5px;
        vertical-align: middle !important;
    }
    .pc-filter-search {
        flex: 2 1 190px;
        min-width: 0;
    }
    .pc-filter-cat {
        flex: 1 1 135px;
        min-width: 115px;
        width: auto !important;
    }
    .pc-filter-ordem {
        flex: 1 1 155px;
        min-width: 135px;
        width: auto !important;
    }

    .switch-inativos-wrap {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        user-select: none;
        margin: 0;
        height: 34px;
        padding: 0 10px;
        border-radius: 6px;
        background: rgba(148, 163, 184, 0.12);
        border: 1px solid rgba(148, 163, 184, 0.3);
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        box-sizing: border-box;
    }
    .switch-inativos-wrap input {
        display: none;
    }
    .switch-inativos-slider {
        position: relative;
        width: 30px;
        height: 16px;
        background-color: #94a3b8;
        border-radius: 16px;
        transition: background-color 0.2s;
        flex-shrink: 0;
    }
    .switch-inativos-slider::after {
        content: "";
        position: absolute;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #fff;
        top: 2px;
        left: 2px;
        transition: transform 0.2s;
    }
    .switch-inativos-wrap input:checked + .switch-inativos-slider {
        background-color: #48C0C0;
    }
    .switch-inativos-wrap input:checked + .switch-inativos-slider::after {
        transform: translateX(14px);
    }

    /* Tabela estreita de prioridades */
    .table-pc-prioridades {
        width: 100%;
        table-layout: fixed;
    }
    .table-pc-prioridades th,
    .table-pc-prioridades td {
        padding: 5px 7px !important;
        font-size: 12.5px;
        line-height: 1.3 !important;
    }
    .table-pc-prioridades th.col-cod,
    .table-pc-prioridades td.col-cod {
        width: 52px;
    }
    .table-pc-prioridades th.col-nome,
    .table-pc-prioridades td.col-nome {
        width: auto;
        overflow: hidden;
    }
    .table-pc-prioridades th.col-est,
    .table-pc-prioridades td.col-est {
        width: 76px;
    }
    .table-pc-prioridades th.col-comprar,
    .table-pc-prioridades td.col-comprar {
        width: 96px;
    }
    .table-pc-prioridades th.col-compra,
    .table-pc-prioridades td.col-compra {
        width: 80px;
    }
    .table-pc-prioridades th.col-acoes,
    .table-pc-prioridades td.col-acoes {
        width: 84px;
        padding-right: 10px !important;
    }
    .pc-qtd-compra-stepper {
        display: inline-flex;
        align-items: center;
        border: 1px solid rgba(148, 163, 184, 0.45);
        border-radius: 6px;
        overflow: hidden;
        height: 26px;
        background: rgba(148, 163, 184, 0.08);
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    .pc-qtd-compra-stepper.has-qty {
        border-color: #0ea5e9;
        background: rgba(14, 165, 233, 0.16);
    }
    .pc-qtd-compra-stepper button {
        border: none;
        background: rgba(148, 163, 184, 0.16);
        color: inherit;
        width: 21px;
        height: 26px;
        font-weight: 700;
        font-size: 13px;
        line-height: 1;
        cursor: pointer;
        padding: 0;
    }
    .pc-qtd-compra-stepper button:hover {
        background: rgba(148, 163, 184, 0.32);
    }
    .pc-qtd-compra-stepper input {
        width: 34px !important;
        height: 26px !important;
        border: none !important;
        margin: 0 !important;
        padding: 0 2px !important;
        text-align: center;
        font-weight: 700;
        font-size: 12px !important;
        color: inherit !important;
        background: transparent !important;
        box-shadow: none !important;
        -moz-appearance: textfield;
    }
    .pc-qtd-compra-stepper input::-webkit-outer-spin-button,
    .pc-qtd-compra-stepper input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .btn-pc-pdf {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px;
        height: 34px !important;
        min-height: 34px !important;
        max-height: 34px !important;
        padding: 0 12px !important;
        margin: 0 !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        line-height: 1 !important;
        border-radius: 6px !important;
        background: #334155 !important;
        border: 1px solid #1e293b !important;
        color: #ffffff !important;
        white-space: nowrap;
        flex-shrink: 0;
        box-sizing: border-box !important;
        transition: background 0.15s ease;
    }
    .btn-pc-pdf:hover {
        background: #1e293b !important;
        color: #ffffff !important;
    }

    .pc-prod-row-name {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 3px 6px;
        min-width: 0;
    }
    .pc-prod-link {
        color: inherit;
        text-decoration: none;
        font-weight: 600;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        flex: 0 1 auto;
        min-width: min(120px, 100%);
        max-width: 100%;
    }
    a.pc-prod-link:hover {
        color: #0284c7;
        text-decoration: underline;
    }
    .pc-cat-chip {
        display: inline-block;
        padding: 1px 6px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 600;
        background: rgba(14, 165, 233, 0.14);
        color: #0284c7;
        border: 1px solid rgba(14, 165, 233, 0.3);
        white-space: nowrap;
        flex-shrink: 0;
    }
    .pc-var-chip {
        display: inline-block;
        padding: 1px 6px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 600;
        background: rgba(99, 102, 241, 0.14);
        color: #4f46e5;
        border: 1px solid rgba(99, 102, 241, 0.3);
        white-space: nowrap;
        flex-shrink: 0;
    }
    .pc-arq-chip {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 1px 7px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 600;
        background: rgba(79, 70, 229, 0.12);
        color: #4338ca;
        border: 1px solid rgba(79, 70, 229, 0.32);
        white-space: nowrap;
        flex-shrink: 0;
        cursor: pointer;
        line-height: 1.35;
        transition: all 0.15s ease;
    }
    .pc-arq-chip:hover {
        background: rgba(79, 70, 229, 0.22);
        border-color: #4f46e5;
    }

    /* Modal de Arquivamento no Pedido de Compra */
    #modal-arquivar-pc.prod-modal {
        width: 470px !important;
    }
    .pc-arq-options {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .pc-arq-option {
        display: flex !important;
        align-items: flex-start !important;
        gap: 10px;
        padding: 10px 12px !important;
        margin: 0 !important;
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, 0.42);
        background: rgba(148, 163, 184, 0.06);
        cursor: pointer;
        font-weight: 400 !important;
        transition: all 0.15s ease;
    }
    .pc-arq-option:hover {
        border-color: rgba(99, 102, 241, 0.55);
    }
    .pc-arq-option.is-selected {
        border-color: #4f46e5;
        background: rgba(79, 70, 229, 0.09);
        box-shadow: 0 0 0 1px rgba(79, 70, 229, 0.18);
    }
    .pc-arq-option input[type="radio"] {
        margin: 3px 0 0 0 !important;
        flex-shrink: 0;
        cursor: pointer;
    }
    .pc-arq-option-body {
        flex: 1 1 auto;
        min-width: 0;
    }
    .pc-arq-option-title {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.25;
    }
    .pc-arq-option-title i {
        color: #4f46e5;
        font-size: 15px;
    }
    .pc-arq-option-desc {
        display: block;
        margin-top: 3px;
        font-size: 11.5px;
        opacity: 0.78;
        line-height: 1.35;
    }
    .pc-arq-dias-box {
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px dashed rgba(148, 163, 184, 0.45);
        display: none;
    }
    .pc-arq-dias-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    #modal-arquivar-pc .pc-arq-dias-row input[type="number"] {
        width: 72px !important;
        flex: 0 0 72px !important;
        height: 30px !important;
        padding: 3px 6px !important;
        text-align: center;
        font-weight: 700;
    }
    .pc-arq-quick-btn {
        height: 28px;
        padding: 0 9px;
        border-radius: 6px;
        border: 1px solid rgba(148, 163, 184, 0.45);
        background: rgba(148, 163, 184, 0.14);
        color: inherit;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .pc-arq-quick-btn:hover,
    .pc-arq-quick-btn.active {
        background: #4f46e5;
        border-color: #4f46e5;
        color: #ffffff;
    }
    .pc-arq-data-preview {
        margin-top: 6px;
        font-size: 11.5px;
        font-weight: 600;
        color: #4f46e5;
    }
    .badge-inativo {
        background-color: #ef4444;
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        padding: 1px 5px;
        border-radius: 10px;
        flex-shrink: 0;
    }
    tr.produto-inativo-row td {
        opacity: 0.72;
    }
    tr.row-focus-highlight > td {
        background-color: rgba(72, 192, 192, 0.18) !important;
        transition: background-color 1.2s ease;
    }

    .pc-est-ratio {
        font-weight: 700;
    }
    .pc-est-ratio small {
        font-weight: 500;
        opacity: 0.72;
    }
    .pc-est-vermelha { color: #dc2626; }
    .pc-est-amarela  { color: #ca8a04; }
    .pc-est-azul     { color: #2563eb; }
    .pc-est-verde    { color: #16a34a; }

    /* Bandeira + Menu 3 pontinhos (mesmo estilo da tela de Produtos) */
    .prod-acoes-row {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 5px;
        min-width: 57px;
    }
    .prod-flag-badge {
        width: 24px;
        height: 24px;
        box-sizing: border-box !important;
        border-radius: 6px;
        border: 1px solid transparent;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        line-height: 1;
        flex-shrink: 0;
    }
    .prod-flag-badge.flag-vermelha {
        background: #fef2f2;
        color: #dc2626 !important;
        border-color: #fca5a5;
    }
    .prod-flag-badge.flag-amarela {
        background: #fefce8;
        color: #ca8a04 !important;
        border-color: #fde047;
    }
    .prod-flag-badge.flag-azul {
        background: #eff6ff;
        color: #2563eb !important;
        border-color: #93c5fd;
    }
    .prod-flag-badge.flag-verde {
        background: #f0fdf4;
        color: #16a34a !important;
        border-color: #86efac;
    }
    .prod-dots-wrap {
        position: relative;
        display: inline-block;
    }
    .btn-prod-dots {
        width: 28px;
        height: 28px;
        box-sizing: border-box !important;
        border-radius: 6px;
        border: 1px solid rgba(148, 163, 184, 0.35);
        background: rgba(148, 163, 184, 0.12);
        color: inherit;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
        font-size: 17px;
        transition: background 0.15s, border-color 0.15s, color 0.15s;
    }
    .btn-prod-dots:hover,
    .btn-prod-dots.active {
        background: #2D335B;
        color: #ffffff;
        border-color: #2D335B;
    }
    .prod-dots-menu {
        display: none;
        position: fixed;
        z-index: 100035;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.24);
        padding: 6px;
        min-width: 195px;
        max-width: calc(100vw - 16px);
        max-height: calc(100vh - 16px);
        overflow-y: auto;
        overflow-x: hidden;
        text-align: left;
        box-sizing: border-box;
    }
    .prod-dots-menu.open {
        display: flex;
        flex-direction: column;
    }
    .prod-dots-menu .prod-dots-item,
    .table-custom td .prod-dots-menu .prod-dots-item {
        display: flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        gap: 9px !important;
        width: 100% !important;
        padding: 7px 10px !important;
        margin: 0 !important;
        border: none !important;
        background: transparent !important;
        background-image: none !important;
        box-shadow: none !important;
        text-shadow: none !important;
        border-radius: 7px !important;
        box-sizing: border-box !important;
        text-decoration: none !important;
        line-height: 1.3 !important;
        font-size: 13px !important;
        text-align: left !important;
        cursor: pointer;
        white-space: nowrap !important;
        transition: background 0.14s ease !important;
    }
    .prod-dots-menu .prod-dots-item:hover,
    .table-custom td .prod-dots-menu .prod-dots-item:hover {
        background: #f1f5f9 !important;
    }
    .prod-dots-menu .prod-dots-item i,
    .table-custom td .prod-dots-menu .prod-dots-item i {
        font-size: 18px !important;
        width: 20px !important;
        min-width: 20px;
        text-align: center !important;
        flex-shrink: 0;
        line-height: 1 !important;
        margin: 0 !important;
    }
    .prod-dots-menu .prod-dots-item .prod-dots-label,
    .table-custom td .prod-dots-menu .prod-dots-item .prod-dots-label {
        color: #1e293b;
        text-shadow: none !important;
        font-size: 12.5px;
        font-weight: 600;
        white-space: nowrap;
    }
    .prod-dots-menu .prod-dots-item.btn-estoque-disabled,
    .table-custom td .prod-dots-menu .prod-dots-item.btn-estoque-disabled {
        opacity: 0.45 !important;
        cursor: not-allowed !important;
    }
    .pc-page-shell.is-dark .prod-dots-menu {
        background: #1e293b;
        border-color: rgba(148, 163, 184, 0.3);
        box-shadow: 0 14px 36px rgba(0, 0, 0, 0.48);
    }
    .pc-page-shell.is-dark .prod-dots-menu .prod-dots-item:hover,
    .pc-page-shell.is-dark .table-custom td .prod-dots-menu .prod-dots-item:hover {
        background: rgba(148, 163, 184, 0.16) !important;
    }
    .pc-page-shell.is-dark .prod-dots-menu .prod-dots-item .prod-dots-label,
    .pc-page-shell.is-dark .table-custom td .prod-dots-menu .prod-dots-item .prod-dots-label {
        color: #e2e8f0;
    }

    /* Aba 2: Pedidos de Peças e Produtos (Solicitações de Clientes) */
    .pc-add-pedido-form {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: flex-end;
        padding: 10px 12px;
        border-radius: 8px;
        background: rgba(148, 163, 184, 0.10);
        border: 1px solid rgba(148, 163, 184, 0.28);
        margin-bottom: 10px;
    }
    .pc-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }
    .pc-field label {
        font-size: 11.5px;
        font-weight: 600;
        margin: 0;
        line-height: 1.2;
        position: static !important;
    }
    .pc-field input,
    .pc-field select {
        height: 34px !important;
        min-height: 34px !important;
        max-height: 34px !important;
        line-height: 32px !important;
        border-radius: 6px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
        width: 100% !important;
        font-size: 12.5px;
        vertical-align: middle !important;
    }
    .pc-field-desc { flex: 3 1 170px; }
    .pc-field-cat  { flex: 1.1 1 120px; }
    .pc-field-qtd  { flex: 0 0 64px; }
    .pc-field-btn  { flex: 0 0 auto; }
    .btn-pc-add {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px;
        height: 34px !important;
        min-height: 34px !important;
        max-height: 34px !important;
        padding: 0 13px !important;
        margin: 0 !important;
        border-radius: 6px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        line-height: 1 !important;
        background: #16a34a !important;
        border: 1px solid #15803d !important;
        color: #ffffff !important;
        white-space: nowrap;
        box-sizing: border-box !important;
        transition: background 0.15s ease;
    }
    .btn-pc-add:hover {
        background: #15803d !important;
        color: #ffffff !important;
    }

    .pc-ped-filter-row {
        display: grid;
        grid-template-columns: minmax(180px, 1.5fr) minmax(145px, 1fr) minmax(132px, 0.85fr) minmax(132px, 0.85fr) auto;
        gap: 8px;
        align-items: center;
        margin-bottom: 10px;
    }
    .pc-ped-filter-row input,
    .pc-ped-filter-row select {
        width: 100% !important;
        min-width: 0 !important;
        height: 34px !important;
        min-height: 34px !important;
        max-height: 34px !important;
        line-height: 32px !important;
        border-radius: 6px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
        font-size: 12.5px;
        vertical-align: middle !important;
    }
    .pc-ped-filter-row input.pc-ped-date {
        padding: 0 8px !important;
    }
    @media (max-width: 960px) {
        .pc-ped-filter-row {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .pc-ped-filter-row #pcPedBusca,
        .pc-ped-filter-row #pcPedFiltroCat,
        .pc-ped-filter-row #btnGerarPdfPedidos {
            grid-column: 1 / -1;
            width: 100% !important;
        }
    }

    .pc-pedidos-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .pc-pedido-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 10px;
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, 0.3);
        background: rgba(148, 163, 184, 0.06);
        box-sizing: border-box;
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    .pc-pedido-row:hover {
        border-color: rgba(14, 165, 233, 0.45);
        background: rgba(148, 163, 184, 0.10);
    }
    .pc-pedido-main {
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 1 1 auto;
        min-width: 0;
    }
    .pc-vote-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        padding: 2px 4px;
        border-radius: 6px;
        background: rgba(148, 163, 184, 0.14);
        border: 1px solid rgba(148, 163, 184, 0.28);
        flex-shrink: 0;
    }
    .btn-pc-vote {
        border: none;
        background: transparent;
        color: inherit;
        cursor: pointer;
        padding: 0;
        line-height: 1;
        font-size: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 18px;
        border-radius: 4px;
    }
    .btn-pc-vote.up:hover   { color: #16a34a; background: rgba(22, 163, 74, 0.12); }
    .btn-pc-vote.down:hover { color: #dc2626; background: rgba(220, 38, 38, 0.12); }
    .pc-vote-num {
        font-weight: 800;
        font-size: 13px;
        line-height: 1.15;
    }

    .pc-pedido-info {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 0;
        flex: 1 1 auto;
    }
    .pc-pedido-desc {
        font-weight: 600;
        font-size: 13px;
        line-height: 1.3;
        word-break: break-word;
    }
    .pc-pedido-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .pc-pedido-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }
    .pc-qtd-stepper {
        display: inline-flex;
        align-items: center;
        border: 1px solid rgba(148, 163, 184, 0.4);
        border-radius: 6px;
        overflow: hidden;
        height: 30px;
    }
    .pc-qtd-stepper button {
        border: none;
        background: rgba(148, 163, 184, 0.15);
        color: inherit;
        width: 26px;
        height: 30px;
        font-weight: 700;
        cursor: pointer;
        padding: 0;
    }
    .pc-qtd-stepper input {
        width: 38px !important;
        height: 30px !important;
        border: none !important;
        margin: 0 !important;
        padding: 0 2px !important;
        text-align: center;
        font-weight: 700;
        font-size: 12px !important;
        background: transparent !important;
        box-shadow: none !important;
        -moz-appearance: textfield;
    }
    .pc-qtd-stepper input::-webkit-outer-spin-button,
    .pc-qtd-stepper input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .btn-pc-cadastrar {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        height: 30px;
        padding: 0 10px;
        border-radius: 6px;
        background: #0284c7;
        color: #ffffff !important;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none !important;
        white-space: nowrap;
    }
    .btn-pc-cadastrar:hover {
        background: #0369a1;
    }
    .btn-pc-del-ped {
        width: 30px;
        height: 30px;
        border-radius: 6px;
        border: 1px solid rgba(239, 68, 68, 0.4);
        background: rgba(239, 68, 68, 0.10);
        color: #dc2626;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
        font-size: 14px;
    }
    .btn-pc-del-ped:hover {
        background: #dc2626;
        color: #ffffff;
    }
    .pc-pedido-row.pc-pedido-focus {
        border-color: #0284c7 !important;
        box-shadow: inset 3px 0 0 #0284c7;
        background: rgba(2, 132, 199, 0.10) !important;
    }
    .pc-vote-num {
        transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), color 0.2s ease;
        display: inline-block;
    }
    .pc-vote-num.vote-bump {
        transform: scale(1.25);
        color: #0284c7;
    }

    /* Overlay responsivo para gerenciar Categorias */
    #pc-cat-overlay {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 100060;
        background: rgba(15, 23, 42, 0.62);
        align-items: center;
        justify-content: center;
        padding: 10px;
        box-sizing: border-box;
    }
    #pc-cat-overlay.open {
        display: flex;
    }
    .pc-cat-dialog {
        width: calc(100vw - 20px);
        max-width: 400px;
        max-height: 90vh;
        overflow-y: auto;
        background: #ffffff;
        color: #1e293b;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        box-shadow: 0 20px 45px rgba(15, 23, 42, 0.35);
    }
    .pc-cat-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 14px;
        background: #2D335B;
        color: #ffffff;
        font-weight: 700;
        font-size: 14px;
    }
    .pc-cat-header button {
        background: transparent;
        border: none;
        color: #ffffff;
        font-size: 20px;
        cursor: pointer;
        line-height: 1;
        padding: 0 4px;
    }
    .pc-cat-body {
        padding: 12px 14px;
    }
    .pc-cat-add-row {
        display: flex;
        gap: 6px;
        margin-bottom: 10px;
    }
    .pc-cat-add-row input {
        flex: 1 1 auto;
        min-width: 0;
        height: 32px !important;
        margin: 0 !important;
        background: #ffffff !important;
        color: #1e293b !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 6px !important;
        padding: 0 8px !important;
        box-sizing: border-box !important;
    }
    .pc-cat-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    .pc-cat-modal-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a8a;
        font-size: 12.5px;
        font-weight: 600;
    }
    .pc-cat-modal-chip button {
        border: none;
        background: transparent;
        color: #dc2626;
        font-weight: 700;
        font-size: 15px;
        line-height: 1;
        cursor: pointer;
        padding: 0 2px;
    }

    /* Barra de status e carregamento incremental */
    .pc-load-more-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 8px;
        padding: 8px 10px;
        border-radius: 6px;
        background: rgba(148, 163, 184, 0.08);
        border: 1px solid rgba(148, 163, 184, 0.22);
        font-size: 12px;
    }
    .pc-load-more-info {
        font-weight: 600;
        opacity: 0.82;
    }
    .pc-load-more-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-weight: 600;
        color: #0284c7;
    }
    .btn-pc-load-more {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        height: 28px;
        padding: 0 10px;
        border-radius: 6px;
        border: 1px solid rgba(148, 163, 184, 0.45);
        background: rgba(148, 163, 184, 0.14);
        color: inherit;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        line-height: 1;
        transition: all 0.15s ease;
    }
    .btn-pc-load-more:hover {
        background: #2D335B;
        color: #ffffff;
        border-color: #2D335B;
    }

    /* Aba 3: Comprados (Conferência de Entrada) */
    .pc-comp-top-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px 12px;
        margin-bottom: 10px;
    }
    .pc-comp-subpills {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .pc-comp-subpill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 11px;
        border-radius: 999px;
        border: 1px solid rgba(148, 163, 184, 0.35);
        background: rgba(148, 163, 184, 0.10);
        color: inherit;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
        line-height: 1.3;
    }
    .pc-comp-subpill:hover {
        border-color: #64748b;
    }
    .pc-comp-subpill.active {
        background: #16a34a;
        border-color: #16a34a;
        color: #ffffff;
    }
    .pc-comp-subpill[data-comp-status="conferido"].active {
        background: #2D335B;
        border-color: #2D335B;
        color: #ffffff;
    }
    .pc-comp-resumo {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 12px;
        padding: 5px 10px;
        border-radius: 8px;
        background: rgba(22, 163, 74, 0.08);
        border: 1px solid rgba(22, 163, 74, 0.25);
        font-size: 12px;
    }
    .pc-comp-resumo-item strong {
        font-weight: 800;
        color: #15803d;
    }
    .pc-comp-filter-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        margin-bottom: 10px;
    }
    .pc-comp-filter-row input[type="text"],
    .pc-comp-filter-row select {
        height: 34px !important;
        min-height: 34px !important;
        max-height: 34px !important;
        line-height: 32px !important;
        border-radius: 6px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
        font-size: 12.5px;
        vertical-align: middle !important;
    }
    .pc-comp-filter-row input[type="text"] {
        flex: 2 1 190px;
        min-width: 0;
    }
    .pc-comp-filter-row select {
        flex: 1 1 140px;
        min-width: 120px;
        width: auto !important;
    }
    .btn-pc-confirm-all {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px;
        height: 34px !important;
        padding: 0 12px !important;
        margin: 0 !important;
        border-radius: 6px !important;
        border: 1px solid #15803d !important;
        background: #16a34a !important;
        color: #ffffff !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        white-space: nowrap;
        cursor: pointer;
        box-sizing: border-box !important;
        transition: background 0.15s ease;
    }
    .btn-pc-confirm-all:hover {
        background: #15803d !important;
    }
    .pc-comp-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .pc-comp-card {
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, 0.34);
        background: rgba(148, 163, 184, 0.06);
        padding: 10px 12px;
        box-sizing: border-box;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .pc-comp-card:hover {
        border-color: rgba(22, 163, 74, 0.45);
    }
    .pc-comp-card.is-conferido {
        border-color: rgba(148, 163, 184, 0.26);
        background: rgba(148, 163, 184, 0.04);
    }
    .pc-comp-card-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 6px 10px;
        margin-bottom: 8px;
        padding-bottom: 7px;
        border-bottom: 1px dashed rgba(148, 163, 184, 0.3);
    }
    .pc-comp-card-title {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px 7px;
        min-width: 0;
        flex: 1 1 220px;
    }
    .pc-comp-desc-badge {
        display: inline-flex;
        align-items: center;
        padding: 1px 7px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        background: rgba(245, 158, 11, 0.16);
        color: #b45309;
        border: 1px solid rgba(245, 158, 11, 0.38);
    }
    .btn-pc-comp-edit-desc {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        height: 24px;
        padding: 0 8px;
        border-radius: 6px;
        border: 1px solid rgba(100, 116, 139, 0.35);
        background: rgba(148, 163, 184, 0.12);
        color: #334155;
        font-size: 11px;
        font-weight: 600;
        line-height: 1;
        cursor: pointer;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .btn-pc-comp-edit-desc:hover {
        background: #2563eb;
        border-color: #1d4ed8;
        color: #ffffff;
    }
    .pc-comp-desc-edit-row {
        display: grid;
        grid-template-columns: minmax(0, 1.8fr) minmax(0, 1fr) minmax(0, 1fr) auto;
        gap: 6px 8px;
        align-items: end;
        margin-bottom: 8px;
        padding: 8px 10px;
        border-radius: 8px;
        background: rgba(37, 99, 235, 0.06);
        border: 1px solid rgba(37, 99, 235, 0.22);
        box-sizing: border-box;
    }
    .pc-comp-edit-field {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 0;
    }
    .pc-comp-desc-edit-row label {
        font-size: 11px;
        font-weight: 700;
        margin: 0 !important;
        opacity: 0.85;
        position: static !important;
        white-space: nowrap;
        line-height: 1.2;
    }
    .pc-comp-desc-input,
    .pc-comp-cat-select,
    .pc-comp-codbarra-input {
        min-width: 0;
        width: 100% !important;
        height: 30px !important;
        min-height: 30px !important;
        max-height: 30px !important;
        line-height: 28px !important;
        padding: 0 8px !important;
        margin: 0 !important;
        font-size: 12px !important;
        border-radius: 6px !important;
        box-sizing: border-box !important;
    }
    .btn-pc-comp-desc-reset {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        padding: 0;
        border-radius: 6px;
        border: 1px solid rgba(100, 116, 139, 0.35);
        background: rgba(148, 163, 184, 0.14);
        color: #475569;
        cursor: pointer;
        flex: 0 0 30px;
    }
    .btn-pc-comp-desc-reset:hover {
        background: #ef4444;
        border-color: #dc2626;
        color: #ffffff;
    }
    .pc-comp-var-preserve-hint {
        flex-basis: 100%;
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        font-weight: 600;
        color: #0369a1;
        background: rgba(14, 165, 233, 0.10);
        border: 1px solid rgba(14, 165, 233, 0.28);
        border-radius: 6px;
        padding: 5px 8px;
        box-sizing: border-box;
    }
    .pc-comp-var-anterior-input {
        width: 145px !important;
        min-width: 110px !important;
        max-width: 100% !important;
        height: 26px !important;
        min-height: 26px !important;
        max-height: 26px !important;
        line-height: 24px !important;
        padding: 0 7px !important;
        margin: 0 !important;
        font-size: 11.5px !important;
        font-weight: 600 !important;
        border-radius: 5px !important;
        box-sizing: border-box !important;
    }
    .pc-page-shell.is-dark .pc-comp-desc-badge {
        background: rgba(245, 158, 11, 0.2);
        color: #fcd34d;
        border-color: rgba(245, 158, 11, 0.45);
    }
    .pc-page-shell.is-dark .btn-pc-comp-edit-desc {
        background: rgba(148, 163, 184, 0.16);
        border-color: rgba(148, 163, 184, 0.35);
        color: #e2e8f0;
    }
    .pc-page-shell.is-dark .btn-pc-comp-edit-desc:hover {
        background: #3b82f6;
        border-color: #2563eb;
        color: #ffffff;
    }
    .pc-page-shell.is-dark .pc-comp-desc-edit-row {
        background: rgba(59, 130, 246, 0.12);
        border-color: rgba(96, 165, 250, 0.32);
    }
    .pc-page-shell.is-dark .btn-pc-comp-desc-reset {
        background: rgba(148, 163, 184, 0.16);
        border-color: rgba(148, 163, 184, 0.35);
        color: #e2e8f0;
    }
    .pc-page-shell.is-dark .pc-comp-var-preserve-hint {
        color: #7dd3fc;
        background: rgba(14, 165, 233, 0.16);
        border-color: rgba(56, 189, 248, 0.35);
    }
    @media (max-width: 820px) {
        .pc-comp-desc-edit-row {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .pc-comp-edit-field-desc {
            grid-column: 1 / -1;
        }
        .btn-pc-comp-desc-reset {
            grid-column: 1 / -1;
            width: 100%;
            height: 30px;
        }
    }
    @media (max-width: 520px) {
        .pc-comp-desc-edit-row {
            grid-template-columns: minmax(0, 1fr);
        }
        .pc-comp-var-anterior-input {
            width: 100% !important;
        }
    }
    .pc-comp-id {
        font-size: 11.5px;
        font-weight: 700;
        opacity: 0.68;
    }
    .pc-comp-meta-right {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        font-size: 11.5px;
        opacity: 0.8;
    }
    .pc-comp-var-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
    }
    .pc-comp-var-select-wrap {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        flex: 1 1 240px;
        min-width: 0;
    }
    .pc-comp-var-select-wrap label,
    .pc-comp-obs-wrap label {
        font-size: 11px;
        font-weight: 700;
        margin: 0 !important;
        opacity: 0.78;
        position: static !important;
        white-space: nowrap;
    }
    .pc-comp-var-select-wrap select,
    .pc-comp-var-select-wrap input,
    .pc-comp-obs-wrap input {
        height: 30px !important;
        min-height: 30px !important;
        max-height: 30px !important;
        line-height: 28px !important;
        padding: 0 8px !important;
        margin: 0 !important;
        font-size: 12px !important;
        border-radius: 6px !important;
        box-sizing: border-box !important;
    }
    .pc-comp-var-select-wrap select {
        flex: 1 1 170px;
        min-width: 140px;
        width: auto !important;
    }
    .pc-comp-nova-var-input {
        flex: 1 1 150px;
        min-width: 130px;
        width: auto !important;
    }
    .pc-comp-obs-wrap {
        display: flex;
        align-items: center;
        gap: 6px;
        flex: 1.2 1 220px;
        min-width: 0;
    }
    .pc-comp-obs-wrap input {
        flex: 1 1 auto;
        min-width: 0;
        width: 100% !important;
    }
    .pc-comp-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 8px;
        align-items: start;
    }
    @media (max-width: 1020px) {
        .pc-comp-grid {
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        }
    }
    @media (max-width: 640px) {
        .pc-comp-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .pc-comp-field-lucro,
        .pc-comp-field-venda {
            grid-column: span 2;
        }
    }
    .pc-comp-field {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 0;
    }
    .pc-comp-field label {
        font-size: 11px;
        font-weight: 700;
        margin: 0 !important;
        opacity: 0.78;
        line-height: 1.2;
        position: static !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .pc-comp-field input,
    .pc-comp-field select {
        height: 32px !important;
        min-height: 32px !important;
        max-height: 32px !important;
        line-height: 30px !important;
        padding: 0 8px !important;
        margin: 0 !important;
        font-size: 12.5px !important;
        font-weight: 600;
        border-radius: 6px !important;
        box-sizing: border-box !important;
        width: 100% !important;
    }
    .pc-comp-estoque-box {
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .pc-comp-est-atual-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 42px;
        height: 32px;
        padding: 0 7px;
        border-radius: 6px;
        background: rgba(148, 163, 184, 0.16);
        border: 1px solid rgba(148, 163, 184, 0.3);
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .pc-comp-arrow {
        font-size: 12px;
        font-weight: 700;
        opacity: 0.6;
        flex-shrink: 0;
    }
    .pc-comp-lucro-group {
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .pc-comp-lucro-group select {
        flex: 0 0 82px !important;
        width: 82px !important;
        padding: 0 4px !important;
        font-size: 11.5px !important;
    }
    .pc-comp-lucro-group input {
        flex: 1 1 56px;
        min-width: 0;
        text-align: right;
    }
    .pc-comp-hint {
        font-size: 10.5px;
        font-weight: 600;
        min-height: 14px;
        line-height: 1.25;
    }
    .pc-diff-up {
        color: #dc2626;
    }
    .pc-diff-down {
        color: #16a34a;
    }
    .pc-comp-venda-warn {
        color: #dc2626;
        font-size: 10.5px;
        font-weight: 700;
    }
    .pc-comp-card-foot {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 9px;
        padding-top: 8px;
        border-top: 1px solid rgba(148, 163, 184, 0.22);
    }
    .pc-comp-subtotal {
        font-size: 12px;
        font-weight: 700;
    }
    .pc-comp-card-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        margin-left: auto;
    }
    .btn-pc-comp-extra-var {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        height: 30px;
        padding: 0 9px;
        border-radius: 6px;
        border: 1px solid rgba(14, 165, 233, 0.45);
        background: rgba(14, 165, 233, 0.12);
        color: #0284c7;
        font-size: 11.5px;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-pc-comp-extra-var:hover {
        background: #0284c7;
        color: #ffffff;
    }
    .btn-pc-comp-remover {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        height: 30px;
        padding: 0 9px;
        border-radius: 6px;
        border: 1px solid rgba(239, 68, 68, 0.4);
        background: rgba(239, 68, 68, 0.10);
        color: #dc2626;
        font-size: 11.5px;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-pc-comp-remover:hover {
        background: #dc2626;
        color: #ffffff;
    }
    .btn-pc-comp-confirmar {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 30px;
        padding: 0 12px;
        border-radius: 6px;
        border: 1px solid #15803d;
        background: #16a34a;
        color: #ffffff;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }
    .btn-pc-comp-confirmar:hover {
        background: #15803d;
    }
    .btn-pc-comp-confirmar:disabled {
        opacity: 0.6;
        cursor: wait;
    }
    .pc-comp-history-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 6px 14px;
        font-size: 12px;
    }
    .pc-comp-history-item strong {
        font-weight: 700;
    }
    .pc-comp-badge-var {
        display: inline-block;
        padding: 1px 7px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        background: rgba(139, 92, 246, 0.14);
        color: #6d28d9;
        border: 1px solid rgba(139, 92, 246, 0.35);
    }
    .pc-comp-badge-ok {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: rgba(22, 163, 74, 0.14);
        color: #15803d;
        border: 1px solid rgba(22, 163, 74, 0.35);
    }
    #modal-marcar-comprado-pc .pc-comp-modal-row {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 10px;
    }
    #modal-marcar-comprado-pc .pc-comp-modal-col {
        flex: 1 1 160px;
        min-width: 0;
    }

    /* Botão Limpar Conferidos, trava de scroll e modais de PDF / Limpeza */
    .btn-pc-comp-limpar {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px;
        height: 34px !important;
        min-height: 34px !important;
        max-height: 34px !important;
        padding: 0 12px !important;
        margin: 0 !important;
        border-radius: 6px !important;
        border: 1px solid rgba(220, 38, 38, 0.45) !important;
        background: rgba(220, 38, 38, 0.12) !important;
        color: #dc2626 !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        line-height: 1 !important;
        white-space: nowrap;
        cursor: pointer;
        flex-shrink: 0;
        box-sizing: border-box !important;
        transition: all 0.15s ease;
    }
    .btn-pc-comp-limpar:hover {
        background: #dc2626 !important;
        border-color: #b91c1c !important;
        color: #ffffff !important;
    }
    html.pc-modal-open,
    body.pc-modal-open {
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }
    .prod-modal .modal-body {
        overscroll-behavior: contain;
    }
    #modal-pdf-conferidos-pc.prod-modal {
        width: 620px !important;
    }
    #modal-pdf-conferidos-pc .modal-body input[type="date"] {
        width: 100% !important;
        max-width: 100% !important;
        height: 34px !important;
        line-height: normal !important;
        padding: 5px 10px !important;
        margin: 0 !important;
        float: none !important;
        box-sizing: border-box !important;
        font-size: 13px !important;
        border-radius: 5px !important;
    }
    #modal-limpar-conferidos-pc.prod-modal {
        width: 470px !important;
    }
    .pc-pdf-presets {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 12px;
    }
    .pc-pdf-preset-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 30px;
        padding: 0 11px;
        border-radius: 999px;
        border: 1px solid rgba(148, 163, 184, 0.42);
        background: rgba(148, 163, 184, 0.10);
        color: inherit;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .pc-pdf-preset-btn:hover {
        border-color: #2D335B;
    }
    .pc-pdf-preset-btn.active {
        background: #2D335B;
        border-color: #2D335B;
        color: #ffffff;
    }
    .pc-pdf-section {
        padding: 10px 12px;
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, 0.30);
        background: rgba(148, 163, 184, 0.05);
        margin-bottom: 10px;
    }
    .pc-pdf-section:last-child {
        margin-bottom: 0;
    }
    .pc-pdf-section-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 8px;
        color: inherit;
    }
    .pc-pdf-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px 10px;
    }
    .pc-pdf-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px 10px;
    }
    .pc-pdf-date-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        margin-top: 8px;
    }
    .pc-pdf-quick-btn {
        height: 26px;
        padding: 0 9px;
        border-radius: 6px;
        border: 1px solid rgba(148, 163, 184, 0.42);
        background: rgba(148, 163, 184, 0.12);
        color: inherit;
        font-size: 11.5px;
        font-weight: 600;
        cursor: pointer;
    }
    .pc-pdf-quick-btn:hover,
    .pc-pdf-quick-btn.active {
        background: #2D335B;
        border-color: #2D335B;
        color: #ffffff;
    }
    .pc-pdf-cols-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px 12px;
    }
    .pc-pdf-col-chk {
        display: flex !important;
        align-items: center !important;
        gap: 7px;
        margin: 0 !important;
        padding: 5px 8px;
        border-radius: 6px;
        border: 1px solid rgba(148, 163, 184, 0.28);
        background: rgba(148, 163, 184, 0.05);
        font-size: 12px !important;
        font-weight: 600 !important;
        cursor: pointer;
        line-height: 1.25 !important;
    }
    .pc-pdf-col-chk.is-locked {
        opacity: 0.78;
        cursor: default;
    }
    .pc-pdf-col-chk input[type="checkbox"] {
        margin: 0 !important;
        width: 15px !important;
        height: 15px !important;
        flex-shrink: 0;
        cursor: pointer;
    }
    .pc-pdf-itens-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 6px;
    }
    .pc-pdf-itens-actions {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .pc-pdf-mini-link {
        border: 1px solid rgba(148, 163, 184, 0.42);
        background: rgba(148, 163, 184, 0.12);
        color: inherit;
        border-radius: 5px;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
    }
    .pc-pdf-mini-link:hover {
        background: #2D335B;
        border-color: #2D335B;
        color: #ffffff;
    }
    .pc-pdf-itens-list {
        max-height: 185px;
        overflow-y: auto;
        border: 1px solid rgba(148, 163, 184, 0.30);
        border-radius: 6px;
        padding: 4px;
        background: rgba(148, 163, 184, 0.04);
    }
    .pc-pdf-item-row {
        display: flex !important;
        align-items: flex-start !important;
        gap: 8px;
        margin: 0 !important;
        padding: 5px 7px !important;
        border-radius: 5px;
        cursor: pointer;
        font-weight: 400 !important;
        border-bottom: 1px dashed rgba(148, 163, 184, 0.22);
    }
    .pc-pdf-item-row:last-child {
        border-bottom: none;
    }
    .pc-pdf-item-row:hover {
        background: rgba(14, 165, 233, 0.08);
    }
    .pc-pdf-item-row input[type="checkbox"] {
        margin: 2px 0 0 0 !important;
        width: 15px !important;
        height: 15px !important;
        flex-shrink: 0;
    }
    .pc-pdf-item-info {
        flex: 1 1 auto;
        min-width: 0;
        font-size: 12px;
        line-height: 1.3;
    }
    .pc-pdf-item-title {
        font-weight: 700;
        word-break: break-word;
    }
    .pc-pdf-item-sub {
        font-size: 11px;
        opacity: 0.78;
        margin-top: 1px;
    }
    .pc-limpar-aviso {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        padding: 9px 11px;
        margin-bottom: 12px;
        border-radius: 7px;
        background: rgba(245, 158, 11, 0.12);
        border: 1px solid rgba(245, 158, 11, 0.38);
        font-size: 12px;
        line-height: 1.4;
    }
    .pc-limpar-aviso i {
        color: #d97706;
        font-size: 18px;
        flex-shrink: 0;
        margin-top: 1px;
    }
    #modal-limpar-conferidos-pc .pc-arq-dias-row input[type="number"] {
        width: 72px !important;
        flex: 0 0 72px !important;
        height: 30px !important;
        padding: 3px 6px !important;
        text-align: center;
        font-weight: 700;
    }
    @media (max-width: 640px) {
        .pc-pdf-grid-2,
        .pc-pdf-grid-3 {
            grid-template-columns: minmax(0, 1fr);
        }
        .pc-comp-filter-row input[type="text"] {
            flex: 1 1 100%;
        }
        .pc-comp-filter-row select {
            flex: 1 1 140px;
        }
        .pc-comp-filter-row .btn-pc-pdf,
        .pc-comp-filter-row .btn-pc-comp-limpar,
        .pc-comp-filter-row .btn-pc-confirm-all {
            flex: 1 1 auto;
        }
    }
    @media (max-width: 480px) {
        .pc-pdf-cols-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    @media (max-width: 640px) {
        .pc-pane-pad {
            padding: 8px;
        }
        .table-pc-prioridades {
            border: none !important;
        }
        .table-pc-prioridades thead {
            display: none;
        }
        .table-pc-prioridades tbody,
        .table-pc-prioridades tbody tr {
            display: block;
            width: 100%;
            box-sizing: border-box;
        }
        .table-pc-prioridades tbody tr {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 6px 8px;
            padding: 8px 6px !important;
            border-bottom: 1px solid rgba(148, 163, 184, 0.28) !important;
        }
        .table-pc-prioridades tbody td {
            border: none !important;
            padding: 0 !important;
            width: auto !important;
            white-space: normal !important;
        }
        .table-pc-prioridades tbody td[colspan="6"] {
            flex: 1 1 100%;
            text-align: center !important;
            padding: 12px 6px !important;
        }
        .table-pc-prioridades td.col-cod {
            display: none;
        }
        .table-pc-prioridades td.col-nome {
            order: 1;
            flex: 1 1 calc(100% - 76px);
            min-width: 0;
        }
        .table-pc-prioridades .pc-prod-row-name {
            flex-wrap: wrap;
        }
        .table-pc-prioridades .pc-prod-link {
            white-space: normal;
            word-break: break-word;
            line-height: 1.35;
        }
        .table-pc-prioridades td.col-acoes {
            order: 2;
            flex: 0 0 auto;
        }
        .table-pc-prioridades td.col-est {
            order: 3;
            flex: 0 0 auto;
            font-size: 12px;
        }
        .table-pc-prioridades td.col-est::before {
            content: "Est: ";
            opacity: 0.7;
            font-weight: 500;
        }
        .table-pc-prioridades td.col-compra {
            order: 4;
            flex: 0 0 auto;
            font-size: 11.5px;
            opacity: 0.85;
        }
        .table-pc-prioridades td.col-comprar {
            order: 5;
            margin-left: auto;
        }
        .pc-tabs {
            padding: 8px 10px !important;
            gap: 6px;
        }
        .pc-tabs > li > a {
            height: 32px;
            padding: 0 11px !important;
            font-size: 12px;
        }
        .pc-pedido-row {
            flex-wrap: wrap;
            gap: 8px;
        }
        .pc-pedido-actions {
            width: 100%;
            justify-content: flex-end;
            padding-top: 6px;
            border-top: 1px dashed rgba(148, 163, 184, 0.25);
        }
        .pc-field-desc {
            flex: 1 1 100%;
        }
        .pc-field-cat {
            flex: 1.5 1 120px;
        }
        .pc-field-qtd {
            flex: 0 0 64px;
        }
        .pc-field-btn {
            flex: 1 1 100%;
        }
        .btn-pc-add {
            width: 100%;
        }
    }

    /* Desktop e janelas médias (ex.: meia tela do Windows): apenas a lista rola */
    @media (min-width: 641px) and (min-height: 480px) {
        html.pc-desktop-fixed,
        body.pc-desktop-fixed {
            height: 100vh !important;
            max-height: 100vh !important;
            min-height: 0 !important;
            overflow: hidden !important;
        }
        body.pc-desktop-fixed {
            display: flex !important;
            flex-direction: column !important;
        }
        body.pc-desktop-fixed > .navebarn {
            flex: 0 0 auto !important;
            position: relative !important;
            z-index: 30 !important;
        }
        body.pc-desktop-fixed > #content {
            flex: 1 1 0% !important;
            min-height: 0 !important;
            height: auto !important;
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
            padding-bottom: 8px !important;
        }
        body.pc-desktop-fixed > #content > #content-header {
            flex: 0 0 auto !important;
        }
        body.pc-desktop-fixed > #content > .container-flu,
        body.pc-desktop-fixed > #content > .container-flu > .row-fluid,
        body.pc-desktop-fixed > #content > .container-flu > .row-fluid > .span12 {
            flex: 1 1 0% !important;
            min-height: 0 !important;
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
        }
        body.pc-desktop-fixed > #content > .container-flu > .row-fluid::before,
        body.pc-desktop-fixed > #content > .container-flu > .row-fluid::after,
        body.pc-desktop-fixed > .row-fluid::before,
        body.pc-desktop-fixed > .row-fluid::after {
            display: none !important;
            content: none !important;
        }
        body.pc-desktop-fixed > #content > .container-flu > .row-fluid > .span12 {
            float: none !important;
            width: 100% !important;
            margin-left: 0 !important;
        }
        .new122.pc-page-shell {
            flex: 1 1 0% !important;
            min-height: 0 !important;
            max-height: 100% !important;
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
            box-sizing: border-box !important;
        }
        .pc-page-shell > .widget-title.pc-header-wrap {
            flex: 0 0 auto !important;
        }
        .pc-page-shell > .widget-box {
            flex: 1 1 0% !important;
            min-height: 0 !important;
            margin: 0 !important;
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
        }
        .pc-page-shell > .widget-box > .pc-tabs {
            flex: 0 0 auto !important;
        }
        .pc-page-shell > .widget-box > .widget-content.tab-content {
            flex: 1 1 0% !important;
            min-height: 0 !important;
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
        }
        .pc-page-shell .tab-content > .tab-pane.active {
            display: flex !important;
            flex-direction: column !important;
            flex: 1 1 0% !important;
            min-height: 0 !important;
            overflow: hidden !important;
        }
        .pc-page-shell .tab-content > .tab-pane:not(.active) {
            display: none !important;
        }
        .pc-page-shell #tabPrioridades > .pc-pills,
        .pc-page-shell #tabPrioridades > .pc-filter-bar,
        .pc-page-shell #tabPedidos > #formNovoPedido,
        .pc-page-shell #tabPedidos > .pc-ped-filter-row,
        .pc-page-shell #tabComprados > .pc-comp-top-bar,
        .pc-page-shell #tabComprados > .pc-comp-filter-row,
        .pc-page-shell #tabDevolucao > .pc-dev-top-bar,
        .pc-page-shell #tabDevolucao > .pc-dev-filter-row,
        .pc-page-shell #tabDevolucao > .pc-dev-forn-chips,
        .pc-page-shell #tabDevolucao > .pc-dev-confirm-bar {
            flex: 0 0 auto !important;
        }
        .pc-page-shell #pcPrioridadesScroll,
        .pc-page-shell #pcPedidosListContainer,
        .pc-page-shell #pcCompradosListScroll,
        .pc-page-shell #pcDevolucaoScroll {
            flex: 1 1 0% !important;
            min-height: 0 !important;
            overflow-y: auto !important;
            overflow-x: auto !important;
            overscroll-behavior: contain;
            scrollbar-width: thin;
            scrollbar-color: rgba(148, 163, 184, 0.55) transparent;
        }
        .pc-page-shell #pcPrioridadesScroll::-webkit-scrollbar,
        .pc-page-shell #pcPedidosListContainer::-webkit-scrollbar,
        .pc-page-shell #pcCompradosListScroll::-webkit-scrollbar,
        .pc-page-shell #pcDevolucaoScroll::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .pc-page-shell #pcPrioridadesScroll::-webkit-scrollbar-thumb,
        .pc-page-shell #pcPedidosListContainer::-webkit-scrollbar-thumb,
        .pc-page-shell #pcCompradosListScroll::-webkit-scrollbar-thumb,
        .pc-page-shell #pcDevolucaoScroll::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.55);
            border-radius: 999px;
        }
        .pc-page-shell #pcPrioridadesScroll > .table-responsive {
            overflow: visible !important;
            margin-bottom: 0 !important;
        }
        .pc-page-shell #pcPrioridadesScroll .table-pc-prioridades {
            border-collapse: separate !important;
            border-spacing: 0 !important;
            margin-bottom: 0 !important;
        }
        .pc-page-shell #pcPrioridadesScroll .table-pc-prioridades thead th {
            position: sticky !important;
            top: 0 !important;
            z-index: 5 !important;
            background-color: var(--pc-thead-bg, var(--widget-box, #e6e9f3)) !important;
            box-shadow: inset 0 -1px 0 rgba(148, 163, 184, 0.42), inset 0 1px 0 rgba(148, 163, 184, 0.25);
        }
        body.pc-desktop-fixed > .row-fluid {
            flex: 0 0 auto !important;
            margin: 0 !important;
        }
        body.pc-desktop-fixed #footer {
            padding-top: 6px !important;
            padding-bottom: 6px !important;
            min-height: 0 !important;
        }
    }
    @media (min-width: 641px) and (max-width: 991px) and (min-height: 480px) {
        .pc-pane-pad {
            padding: 8px 10px;
        }
        .pc-pills {
            margin-bottom: 8px;
        }
        .pc-filter-bar {
            gap: 6px;
            margin-bottom: 8px;
        }
    }

    /* Aba Devolução (Peças Avariadas p/ Fornecedor) */
    .pc-dev-top-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 10px;
    }
    .pc-dev-top-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }
    .btn-pc-dev-add {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 34px;
        padding: 0 12px;
        border-radius: 7px;
        border: 1px solid #d97706;
        background: #d97706;
        color: #ffffff !important;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        box-sizing: border-box;
        white-space: nowrap;
    }
    .btn-pc-dev-add:hover {
        background: #b45309;
        border-color: #b45309;
    }
    .pc-dev-filter-row {
        display: grid;
        grid-template-columns: minmax(180px, 1.4fr) minmax(135px, 0.85fr) minmax(160px, 1fr) auto;
        gap: 8px;
        align-items: center;
        margin-bottom: 8px;
    }
    .pc-dev-filter-row input,
    .pc-dev-filter-row select {
        width: 100%;
        height: 33px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
        font-size: 12.5px;
    }
    .pc-dev-forn-chips {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 6px;
        margin-bottom: 10px;
        padding: 2px 0;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        -ms-overflow-style: none;
        cursor: grab;
        user-select: none;
        -webkit-user-select: none;
        touch-action: pan-x;
    }
    .pc-dev-forn-chips::-webkit-scrollbar {
        display: none;
        width: 0;
        height: 0;
    }
    .pc-dev-forn-chips.is-dragging,
    .pc-dev-forn-chips.is-dragging .pc-dev-chip {
        cursor: grabbing;
    }
    .pc-dev-chip {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        border: 1px solid rgba(148, 163, 184, 0.4);
        background: rgba(148, 163, 184, 0.12);
        color: inherit;
        font-size: 11.5px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        line-height: 1.3;
    }
    .pc-dev-chip.active {
        background: #2D335B;
        border-color: #2D335B;
        color: #ffffff;
    }
    .pc-dev-chip-cnt {
        padding: 0 6px;
        border-radius: 999px;
        background: rgba(148, 163, 184, 0.25);
        font-size: 11px;
        font-weight: 700;
    }
    .pc-dev-chip.active .pc-dev-chip-cnt {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }
    .table-pc-dev {
        width: 100%;
        min-width: 680px;
        margin-bottom: 0;
    }
    .table-pc-dev th,
    .table-pc-dev td {
        padding: 7px 8px !important;
        vertical-align: middle !important;
        font-size: 12.5px;
    }
    .pc-dev-qtd-input {
        width: 64px !important;
        height: 28px !important;
        margin: 0 !important;
        text-align: center;
        font-weight: 700;
        box-sizing: border-box !important;
    }
    .pc-dev-forn-cell {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-wrap: nowrap;
        white-space: nowrap;
        max-width: 100%;
    }
    .pc-dev-forn-badge {
        display: inline-block;
        max-width: 155px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        vertical-align: middle;
        background: #0284c7 !important;
        color: #ffffff !important;
    }
    .pc-dev-desktop-view {
        display: block;
    }
    .pc-dev-desktop-view .table-responsive {
        width: 100%;
        overflow-x: auto;
        margin-bottom: 0;
    }
    .pc-dev-mobile-view {
        display: none;
    }
    .pc-dev-mob-selectbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 12px;
        margin-bottom: 10px;
        border-radius: 10px;
        background: rgba(148, 163, 184, 0.12);
        border: 1px solid rgba(148, 163, 184, 0.28);
        font-size: 12.5px;
        font-weight: 600;
    }
    .pc-dev-mob-selectbar label {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        margin: 0;
        cursor: pointer;
    }
    .pc-dev-mob-selectbar input[type="checkbox"],
    .pc-dev-card-head input[type="checkbox"] {
        margin: 0 !important;
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }
    .pc-dev-cards-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        width: 100%;
        box-sizing: border-box;
    }
    .pc-dev-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px;
        display: flex;
        flex-direction: column;
        gap: 9px;
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
    }
    .pc-dev-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        min-width: 0;
    }
    .pc-dev-card-head-left {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        min-width: 0;
    }
    .pc-dev-card-title {
        font-size: 13.5px;
        font-weight: 700;
        line-height: 1.35;
        word-break: break-word;
        overflow-wrap: anywhere;
    }
    .pc-dev-card-obs {
        font-size: 12px;
        opacity: 0.78;
        margin-top: 2px;
        word-break: break-word;
        overflow-wrap: anywhere;
    }
    .pc-dev-card-forn {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 6px 9px;
        border-radius: 8px;
        background: rgba(148, 163, 184, 0.10);
        border: 1px solid rgba(148, 163, 184, 0.22);
        min-width: 0;
    }
    .pc-dev-card-forn-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        opacity: 0.72;
        flex-shrink: 0;
    }
    .pc-dev-card-metrics {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 7px;
        min-width: 0;
    }
    .pc-dev-metric {
        display: flex;
        flex-direction: column;
        gap: 3px;
        padding: 6px 8px;
        border-radius: 8px;
        background: rgba(148, 163, 184, 0.09);
        border: 1px solid rgba(148, 163, 184, 0.2);
        min-width: 0;
        box-sizing: border-box;
    }
    .pc-dev-metric-label {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        opacity: 0.72;
        line-height: 1.2;
    }
    .pc-dev-metric-val {
        font-size: 12.5px;
        font-weight: 700;
        line-height: 1.3;
        word-break: break-word;
    }
    .pc-dev-metric .pc-dev-qtd-input {
        width: 100% !important;
        max-width: 96px;
    }
    .pc-dev-hist-desktop {
        display: block;
    }
    .pc-dev-hist-mobile {
        display: none;
    }
    .pc-dev-hist-mob-item {
        padding: 8px 10px;
        border-radius: 8px;
        background: rgba(148, 163, 184, 0.08);
        border: 1px solid rgba(148, 163, 184, 0.22);
        margin-bottom: 6px;
        font-size: 12px;
    }
    .pc-dev-hist-mob-item:last-child {
        margin-bottom: 0;
    }
    .pc-page-shell.is-dark .pc-dev-card {
        background: rgba(30, 41, 59, 0.92);
        border-color: rgba(148, 163, 184, 0.24);
        color: #f1f5f9;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.28);
    }
    .pc-page-shell.is-dark .pc-dev-mob-selectbar,
    .pc-page-shell.is-dark .pc-dev-card-forn,
    .pc-page-shell.is-dark .pc-dev-metric,
    .pc-page-shell.is-dark .pc-dev-hist-card,
    .pc-page-shell.is-dark .pc-dev-hist-mob-item {
        background: rgba(15, 23, 42, 0.55);
        border-color: rgba(148, 163, 184, 0.22);
        color: #e2e8f0;
    }
    .pc-page-shell.is-dark .pc-dev-confirm-bar {
        background: rgba(120, 53, 15, 0.35);
        border-color: #d97706;
        color: #fef3c7;
    }
    .pc-page-shell.is-dark #pcDevResumoSelecao {
        color: #fde68a !important;
    }
    .pc-dev-empty-state {
        padding: 14px 16px;
        border-radius: 8px;
        border: 1px solid rgba(56, 189, 248, 0.32);
        background: rgba(14, 165, 233, 0.08);
        color: #0369a1;
        font-size: 13px;
        font-weight: 500;
        text-align: center;
    }
    .pc-page-shell.is-dark .pc-dev-empty-state {
        background: rgba(14, 165, 233, 0.14);
        border-color: rgba(56, 189, 248, 0.32);
        color: #bae6fd;
    }
    .pc-dev-pend-wrap {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    .pc-dev-pend-wrap strong,
    .pc-dev-pend-wrap > span {
        min-width: 22px;
        text-align: center;
        display: inline-block;
    }
    .btn-dev-step-qty,
    .btn-dev-add-one {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        height: 24px;
        padding: 0 6px;
        border-radius: 999px;
        border: 1px solid rgba(217, 119, 6, 0.45);
        background: rgba(245, 158, 11, 0.12);
        color: #b45309;
        font-size: 11px;
        font-weight: 700;
        line-height: 1;
        cursor: pointer;
        box-sizing: border-box;
        transition: all 0.15s ease;
    }
    .btn-dev-step-qty.is-minus {
        border-color: rgba(100, 116, 139, 0.42);
        background: rgba(148, 163, 184, 0.14);
        color: #334155;
    }
    .btn-dev-step-qty:hover:not(:disabled):not(.is-disabled-action),
    .btn-dev-add-one:hover:not(:disabled):not(.is-disabled-action) {
        background: #d97706;
        border-color: #d97706;
        color: #ffffff;
    }
    .btn-dev-step-qty.is-minus:hover:not(:disabled):not(.is-disabled-action) {
        background: #475569;
        border-color: #475569;
        color: #ffffff;
    }
    .btn-dev-step-qty:disabled,
    .btn-dev-add-one:disabled {
        opacity: 0.55;
        cursor: wait;
    }
    .btn-dev-step-qty.is-disabled-action {
        opacity: 0.42 !important;
        filter: grayscale(65%) !important;
        cursor: not-allowed !important;
        pointer-events: auto !important;
    }
    .pc-page-shell.is-dark .btn-dev-step-qty,
    .pc-page-shell.is-dark .btn-dev-add-one {
        background: rgba(245, 158, 11, 0.18);
        border-color: rgba(251, 191, 36, 0.42);
        color: #fde68a;
    }
    .pc-page-shell.is-dark .btn-dev-step-qty.is-minus {
        background: rgba(148, 163, 184, 0.18);
        border-color: rgba(148, 163, 184, 0.35);
        color: #e2e8f0;
    }
    .pc-page-shell.is-dark .btn-dev-step-qty:hover:not(:disabled):not(.is-disabled-action),
    .pc-page-shell.is-dark .btn-dev-add-one:hover:not(:disabled):not(.is-disabled-action) {
        background: #d97706;
        border-color: #d97706;
        color: #ffffff;
    }
    .pc-page-shell.is-dark .btn-dev-step-qty.is-minus:hover:not(:disabled):not(.is-disabled-action) {
        background: #475569;
        border-color: #475569;
        color: #ffffff;
    }
    .pc-page-shell.is-dark #tabDevolucao .alert-info {
        background: rgba(14, 165, 233, 0.14);
        border-color: rgba(56, 189, 248, 0.32);
        color: #bae6fd;
    }
    @media (max-width: 960px) {
        .pc-dev-filter-row {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .pc-dev-filter-row #pcDevBusca,
        .pc-dev-filter-row #btnDevSelecionarFornecedor {
            grid-column: 1 / -1;
            width: 100%;
        }
        .pc-dev-filter-row select {
            min-width: 0;
            width: 100%;
        }
    }
    @media (max-width: 680px) {
        .pc-dev-top-bar {
            flex-direction: column;
            align-items: stretch;
            gap: 8px;
        }
        .pc-dev-top-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            width: 100%;
        }
        .pc-dev-top-actions .btn-pc-pdf,
        .pc-dev-top-actions .btn-pc-dev-add {
            width: 100% !important;
            min-width: 0 !important;
        }
    }
    @media (max-width: 960px) {
        .pc-dev-desktop-view {
            display: none !important;
        }
        .pc-dev-mobile-view {
            display: block !important;
        }
    }
    @media (max-width: 680px) {
        .pc-dev-cards-grid {
            grid-template-columns: minmax(0, 1fr);
            max-width: 520px;
            margin: 0 auto;
        }
        .pc-dev-hist-desktop {
            display: none !important;
        }
        .pc-dev-hist-mobile {
            display: block !important;
        }
    }
    .btn-dev-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border-radius: 5px;
        border: 1px solid rgba(148, 163, 184, 0.4);
        background: rgba(148, 163, 184, 0.12);
        color: inherit;
        cursor: pointer;
        padding: 0;
    }
    .btn-dev-icon:hover {
        border-color: #2563eb;
        color: #2563eb;
    }
    .btn-dev-icon.is-del:hover {
        border-color: #dc2626;
        color: #dc2626;
    }
    .pc-dev-confirm-bar {
        display: none;
        margin-top: 10px;
        padding: 10px 12px;
        border-radius: 8px;
        border: 1px solid #f59e0b;
        background: rgba(254, 243, 199, 0.55);
        gap: 10px;
        flex-direction: column;
    }
    .pc-dev-confirm-grid {
        display: grid;
        grid-template-columns: minmax(180px, 1fr) minmax(200px, 1.3fr) auto;
        gap: 8px;
        align-items: end;
    }
    .pc-dev-confirm-grid label {
        display: block;
        font-size: 11.5px;
        font-weight: 700;
        margin-bottom: 3px;
    }
    .pc-dev-confirm-grid input {
        width: 100%;
        height: 33px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
        font-size: 12.5px;
    }
    .pc-dev-hist-card {
        border: 1px solid rgba(148, 163, 184, 0.35);
        border-radius: 8px;
        padding: 10px 12px;
        margin-bottom: 10px;
        background: rgba(148, 163, 184, 0.06);
    }
    .pc-dev-hist-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-bottom: 8px;
        border-bottom: 1px dashed rgba(148, 163, 184, 0.35);
        margin-bottom: 8px;
    }
    .pc-dev-hist-title {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        font-size: 13px;
    }
    .pc-dev-prod-suggest {
        position: relative;
    }
    .pc-dev-suggest-list {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 2px);
        z-index: 50;
        max-height: 190px;
        overflow-y: auto;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background: #ffffff;
        color: #1e293b;
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.22);
        display: none;
    }
    .pc-dev-suggest-item {
        padding: 6px 10px;
        font-size: 12px;
        cursor: pointer;
        border-bottom: 1px solid #f1f5f9;
    }
    .pc-dev-suggest-item:hover {
        background: #eff6ff;
    }
    #modal-avaria-avulsa .modal-footer::before,
    #modal-avaria-avulsa .modal-footer::after,
    #modal-editar-fornecedor-dev .modal-footer::before,
    #modal-editar-fornecedor-dev .modal-footer::after {
        display: none !important;
    }
    @media (max-width: 760px) {
        .pc-dev-confirm-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        #btnConfirmarDevolucaoForn {
            width: 100%;
            justify-content: flex-start !important;
        }
        #btnConfirmarDevolucaoForn .button__text2 {
            flex: 1 1 auto !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
    }
</style>
<script>
    document.documentElement.classList.add('pc-desktop-fixed');
    if (document.body) {
        document.body.classList.add('pc-desktop-fixed');
    }
</script>
<?php if (! empty($focus_id)) : ?>
<style id="focus-anti-flash">
    html.mapos-focus-pending #pcPrioridadesScroll {
        visibility: hidden !important;
    }
</style>
<script>
    document.documentElement.classList.add('mapos-focus-pending');
</script>
<?php endif; ?>

<?php
    $cats = isset($categorias_produto) && is_array($categorias_produto) ? $categorias_produto : [];
    $cnt = isset($contadores) && is_array($contadores) ? $contadores : [
        'todos' => 0, 'alerta' => 0, 'vermelha' => 0, 'amarela' => 0, 'azul' => 0, 'verde' => 0, 'arquivados' => 0, 'comprados_pendentes' => 0
    ];
    $compradosInit = isset($comprados_inicial) && is_array($comprados_inicial) ? $comprados_inicial : ['itens' => [], 'resumo' => ['total_itens' => 0, 'total_pecas' => 0, 'valor_total_custo' => 0], 'contadores' => ['pendentes' => 0, 'conferidos' => 0]];
    $compradosPendentesCnt = (int) ($compradosInit['contadores']['pendentes'] ?? ($cnt['comprados_pendentes'] ?? 0));
    $compradosConferidosCnt = (int) ($compradosInit['contadores']['conferidos'] ?? 0);
    $devolucaoPendentesCnt = (int) ($devolucao_pendentes_cnt ?? 0);
    $fornecedoresSugestoesPc = isset($fornecedores_sugestoes) && is_array($fornecedores_sugestoes) ? $fornecedores_sugestoes : [];
    $bandeiraAtual = $filtros['bandeira'] ?? 'todos';
?>

<div class="new122 pc-page-shell<?= $isDarkPc ? ' is-dark' : '' ?>">
    <div class="widget-title pc-header-wrap">
        <h5>Pedido de Compra</h5>
        <?php if ($podeGerenciarCategorias) : ?>
            <div class="pc-header-actions">
                <button type="button" class="btn-pc-cats" id="btnAbrirOverlayCats">
                    <i class="bx bx-purchase-tag-alt"></i> Categorias
                </button>
            </div>
        <?php endif; ?>
    </div>

    <div class="widget-box">
        <ul class="nav nav-tabs pc-tabs" id="pcMainTabs">
            <li class="<?= $aba_ativa === 'prioridades' ? 'active' : '' ?>">
                <a data-toggle="tab" href="#tabPrioridades">
                    <i class="bx bxs-flag"></i>
                    <span>Reposição</span>
                    <span class="pc-tab-count" id="pcCountAlertaTab"><?= (int) ($cnt['alerta'] ?? 0) ?></span>
                </a>
            </li>
            <li class="<?= $aba_ativa === 'pedidos' ? 'active' : '' ?>">
                <a data-toggle="tab" href="#tabPedidos">
                    <i class="bx bx-list-plus"></i>
                    <span>Pedidos de Clientes</span>
                    <span class="pc-tab-count" id="pcCountPedidosTab"><?= count($pedidos_clientes) ?></span>
                </a>
            </li>
            <li class="<?= $aba_ativa === 'comprados' ? 'active' : '' ?>">
                <a data-toggle="tab" href="#tabComprados">
                    <i class="bx bx-package"></i>
                    <span>Comprados</span>
                    <span class="pc-tab-count" id="pcCountCompradosTab"><?= $compradosPendentesCnt ?></span>
                </a>
            </li>
            <li class="<?= $aba_ativa === 'devolucao' ? 'active' : '' ?>">
                <a data-toggle="tab" href="#tabDevolucao">
                    <i class="bx bx-undo"></i>
                    <span>Devolução</span>
                    <span class="pc-tab-count" id="pcCountDevolucaoTab"><?= $devolucaoPendentesCnt ?></span>
                </a>
            </li>
        </ul>

        <div class="widget-content nopadding tab-content">
            <!-- ABA 1: PRIORIDADES DE ESTOQUE MÍNIMO -->
            <div id="tabPrioridades" class="tab-pane <?= $aba_ativa === 'prioridades' ? 'active' : '' ?> pc-pane-pad">
                <div class="pc-pills" id="pcPillsContainer">
                    <button type="button" class="pc-pill <?= $bandeiraAtual === 'todos' ? 'active' : '' ?>" data-bandeira="todos">
                        <span>Todos</span>
                        <span class="pc-pill-count" data-cnt="todos"><?= (int) $cnt['todos'] ?></span>
                    </button>
                    <button type="button" class="pc-pill <?= $bandeiraAtual === 'alerta' ? 'active' : '' ?>" data-bandeira="alerta" title="Vermelha + Amarela + Azul">
                        <i class="bx bx-error-circle"></i>
                        <span>Em Alerta</span>
                        <span class="pc-pill-count" data-cnt="alerta"><?= (int) $cnt['alerta'] ?></span>
                    </button>
                    <button type="button" class="pc-pill <?= $bandeiraAtual === 'vermelha' ? 'active' : '' ?>" data-bandeira="vermelha" title="Abaixo de ~70% do mínimo">
                        <i class="bx bxs-flag pc-flag-dot-vermelha"></i>
                        <span>Crítico</span>
                        <span class="pc-pill-count" data-cnt="vermelha"><?= (int) $cnt['vermelha'] ?></span>
                    </button>
                    <button type="button" class="pc-pill <?= $bandeiraAtual === 'amarela' ? 'active' : '' ?>" data-bandeira="amarela" title="Entre ~70% e o mínimo">
                        <i class="bx bxs-flag pc-flag-dot-amarela"></i>
                        <span>Atenção</span>
                        <span class="pc-pill-count" data-cnt="amarela"><?= (int) $cnt['amarela'] ?></span>
                    </button>
                    <button type="button" class="pc-pill <?= $bandeiraAtual === 'azul' ? 'active' : '' ?>" data-bandeira="azul" title="Até 20% acima do mínimo">
                        <i class="bx bxs-flag pc-flag-dot-azul"></i>
                        <span>OK</span>
                        <span class="pc-pill-count" data-cnt="azul"><?= (int) $cnt['azul'] ?></span>
                    </button>
                    <button type="button" class="pc-pill <?= $bandeiraAtual === 'verde' ? 'active' : '' ?>" data-bandeira="verde" title="Acima de 20% do mínimo">
                        <i class="bx bxs-flag pc-flag-dot-verde"></i>
                        <span>Bom</span>
                        <span class="pc-pill-count" data-cnt="verde"><?= (int) $cnt['verde'] ?></span>
                    </button>
                    <button type="button" class="pc-pill <?= $bandeiraAtual === 'arquivados' ? 'active' : '' ?>" data-bandeira="arquivados" title="Itens arquivados no Pedido de Compra">
                        <i class="bx bx-archive pc-flag-dot-arquivados"></i>
                        <span>Arquivados</span>
                        <span class="pc-pill-count" data-cnt="arquivados"><?= (int) ($cnt['arquivados'] ?? 0) ?></span>
                    </button>
                </div>

                <div class="pc-filter-bar">
                    <input type="text" id="pcBuscaProd" class="pc-filter-search"
                        placeholder="Buscar produto, código ou categoria..."
                        value="<?= htmlspecialchars((string) ($filtros['pesquisa'] ?? '')) ?>" />

                    <select id="pcFiltroCat" class="pc-filter-cat">
                        <option value="">Todas categorias</option>
                        <option value="__sem_categoria__" <?= ($filtros['categoria'] ?? '') === '__sem_categoria__' ? 'selected' : '' ?>>Sem categoria</option>
                        <?php foreach ($cats as $cat) : ?>
                            <option value="<?= htmlspecialchars($cat) ?>" <?= ($filtros['categoria'] ?? '') === $cat ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select id="pcFiltroOrdem" class="pc-filter-ordem">
                        <option value="prioridade" <?= ($filtros['ordem'] ?? 'prioridade') === 'prioridade' ? 'selected' : '' ?>>Prioridade de Mínimo</option>
                        <option value="alfabetica_asc" <?= ($filtros['ordem'] ?? '') === 'alfabetica_asc' ? 'selected' : '' ?>>Alfabética (A-Z)</option>
                        <option value="alfabetica_desc" <?= ($filtros['ordem'] ?? '') === 'alfabetica_desc' ? 'selected' : '' ?>>Alfabética (Z-A)</option>
                        <option value="menor_estoque" <?= ($filtros['ordem'] ?? '') === 'menor_estoque' ? 'selected' : '' ?>>Menor Estoque</option>
                        <option value="maior_falta" <?= ($filtros['ordem'] ?? '') === 'maior_falta' ? 'selected' : '' ?>>Maior Falta p/ Mínimo</option>
                    </select>

                    <label class="switch-inativos-wrap" title="Incluir produtos inativos">
                        <input type="checkbox" id="pcToggleInativos" value="1" <?= !empty($filtros['inativos']) ? 'checked' : '' ?>>
                        <span class="switch-inativos-slider"></span>
                        <span>Inativos</span>
                    </label>

                    <button type="button" class="btn btn-inverse btn-pc-pdf" id="btnGerarPdfPrioridades" title="Gerar folha PDF para impressão com os filtros atuais">
                        <i class="bx bxs-file-pdf"></i> PDF
                    </button>
                </div>

                <div id="pcPrioridadesScroll" class="pc-prioridades-scroll">
                    <div class="table-responsive" style="margin-bottom:0;">
                        <table class="table table-bordered table-custom table-pc-prioridades">
                        <thead>
                            <tr>
                                <th class="col-cod">Cód.</th>
                                <th class="col-nome">Produto</th>
                                <th class="col-est">Est./Mín.</th>
                                <th class="col-comprar">Comprar</th>
                                <th class="col-compra">Compra</th>
                                <th class="col-acoes">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="pcTabelaProdutosBody">
                            <?php if (empty($produtos_compra)) : ?>
                                <tr><td colspan="6">Nenhum produto encontrado</td></tr>
                            <?php else : ?>
                                <?php foreach ($produtos_compra as $r) :
                                    $isAtivo = !isset($r->ativo) || (int) $r->ativo === 1;
                                    $ctrlEst = !isset($r->controla_estoque) || (int) $r->controla_estoque === 1;
                                    $band = $r->bandeira;
                                    $estMin = (int) ($r->estoqueMinimo ?? 0);
                                    $estAtual = (int) ($r->estoque ?? 0);
                                    $qtdComprar = (int) ($r->qtd_comprar ?? 0);
                                    $isFocused = !empty($focus_id) && (int) $focus_id === (int) $r->idProdutos;
                                    $varsPc = (!empty($r->variacoes) && (int) ($r->tem_variacoes ?? 0) === 1) ? $r->variacoes : [];
                                    $precoCompraDisplay = number_format((float) ($r->precoCompra ?? 0), 2, ',', '.');
                                    $variacoesResumo = '';
                                    $varsPcJson = [];
                                    if (!empty($varsPc)) {
                                        $comprasPc = [];
                                        $partesPc = [];
                                        foreach ($varsPc as $vp) {
                                            $ctrlVp = !isset($vp->controla_estoque) || (int) $vp->controla_estoque === 1 ? 1 : 0;
                                            $estVp = $ctrlVp === 0 ? 0 : (int) ($vp->estoque ?? 0);
                                            $estTxt = $ctrlVp === 0 ? 'Sempre em estoque' : ('Est. ' . $estVp);
                                            $cVar = $vp->precoCompra !== null ? (float) $vp->precoCompra : null;
                                            if ($cVar !== null) {
                                                $comprasPc[] = $cVar;
                                                $partesPc[] = $vp->nome . ': ' . $estTxt . ' | Compra R$ ' . number_format($cVar, 2, ',', '.') . ' | Venda R$ ' . number_format((float) $vp->precoVenda, 2, ',', '.');
                                            } else {
                                                $partesPc[] = $vp->nome . ': ' . $estTxt . ' | Venda R$ ' . number_format((float) $vp->precoVenda, 2, ',', '.');
                                            }
                                            $varsPcJson[] = [
                                                'id' => (int) $vp->id,
                                                'nome' => (string) $vp->nome,
                                                'controla_estoque' => $ctrlVp,
                                                'estoque' => $estVp,
                                                'precoCompra' => $cVar,
                                                'precoVenda' => round((float) ($vp->precoVenda ?? 0), 2),
                                            ];
                                        }
                                        $variacoesResumo = implode("\n", $partesPc);
                                        if (!empty($comprasPc)) {
                                            $minC = min($comprasPc);
                                            $maxC = max($comprasPc);
                                            $precoCompraDisplay = abs($maxC - $minC) < 0.01
                                                ? number_format($minC, 2, ',', '.')
                                                : number_format($minC, 2, ',', '.') . '–' . number_format($maxC, 2, ',', '.');
                                        }
                                    }
                                    $rowClasses = [];
                                    if (!$isAtivo) {
                                        $rowClasses[] = 'produto-inativo-row';
                                    }
                                    if ($isFocused) {
                                        $rowClasses[] = 'row-focus-highlight';
                                    }
                                    $clsStr = !empty($rowClasses) ? ' class="' . implode(' ', $rowClasses) . '"' : '';
                                    $varsAttrPc = !empty($varsPcJson) ? ' data-variacoes="' . htmlspecialchars(json_encode($varsPcJson), ENT_QUOTES) . '"' : '';
                                    $estClass = !empty($band['cor']) ? 'pc-est-' . $band['cor'] : '';
                                    $pcArqStatus = isset($r->pc_arquivado) ? (int) $r->pc_arquivado : 0;
                                    $pcArqTipo = (string) ($r->pc_arquivado_tipo ?? 'permanente');
                                    $pcArqDias = isset($r->pc_arquivado_dias) ? max(1, (int) $r->pc_arquivado_dias) : 7;
                                    $pcArqLabel = (string) ($r->pc_arquivado_label ?? '');
                                    $pcArqResumo = (string) ($r->pc_arquivado_resumo ?? '');
                                    ?>
                                    <tr id="pc-prod-row-<?= (int) $r->idProdutos ?>"<?= $clsStr . $varsAttrPc ?>>
                                        <td class="col-cod"><?= (int) $r->idProdutos ?></td>
                                        <td class="col-nome">
                                            <div class="pc-prod-row-name">
                                                <?php if ($podeEditarProduto) : ?>
                                                    <a href="<?= site_url('produtos/editar/' . (int) $r->idProdutos . '?return_to=pedido_compra') ?>" class="pc-prod-link" title="<?= htmlspecialchars((string) $r->descricao) ?>">
                                                        <?= htmlspecialchars((string) $r->descricao) ?>
                                                    </a>
                                                <?php else : ?>
                                                    <span class="pc-prod-link" title="<?= htmlspecialchars((string) $r->descricao) ?>">
                                                        <?= htmlspecialchars((string) $r->descricao) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($r->categoria)) : ?>
                                                    <span class="pc-cat-chip"><?= htmlspecialchars((string) $r->categoria) ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($varsPc)) : ?>
                                                    <span class="pc-var-chip" title="<?= htmlspecialchars($variacoesResumo) ?>"><?= count($varsPc) . (count($varsPc) === 1 ? ' marca' : ' marcas') ?></span>
                                                <?php endif; ?>
                                                <?php if ($pcArqStatus === 1 && $pcArqLabel !== '') : ?>
                                                    <button type="button" class="pc-arq-chip btn-pc-arquivar-item"
                                                        data-produto="<?= (int) $r->idProdutos ?>"
                                                        data-estoque="<?= $estAtual ?>"
                                                        data-nome="<?= htmlspecialchars((string) $r->descricao, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-arq-status="1"
                                                        data-arq-tipo="<?= htmlspecialchars($pcArqTipo, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-arq-dias="<?= $pcArqDias ?>"
                                                        title="<?= htmlspecialchars($pcArqResumo, ENT_QUOTES, 'UTF-8') ?>">
                                                        <i class="bx bx-archive"></i> <?= htmlspecialchars($pcArqLabel) ?>
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (!$isAtivo) : ?>
                                                    <span class="badge-inativo">Inativo</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="col-est">
                                            <?php if ($ctrlEst) : ?>
                                                <span class="pc-est-ratio <?= $estClass ?>"><?= $estAtual ?> <small>/ <?= $estMin ?></small></span>
                                            <?php else : ?>
                                                <span title="Sempre em Estoque">&infin;</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="col-comprar">
                                            <div class="pc-qtd-compra-stepper <?= $qtdComprar > 0 ? 'has-qty' : '' ?>" title="Quantidade para comprar">
                                                <button type="button" class="btn-prod-compra-menos" data-id="<?= (int) $r->idProdutos ?>">-</button>
                                                <input type="number" class="pc-input-qtd-compra" data-id="<?= (int) $r->idProdutos ?>" min="0" value="<?= $qtdComprar ?>" />
                                                <button type="button" class="btn-prod-compra-mais" data-id="<?= (int) $r->idProdutos ?>">+</button>
                                            </div>
                                        </td>
                                        <td class="col-compra"<?= $variacoesResumo !== '' ? ' title="' . htmlspecialchars($variacoesResumo) . '"' : '' ?>>R$ <?= $precoCompraDisplay ?></td>
                                        <td class="col-acoes">
                                            <div class="prod-acoes-row">
                                                <?php if (!empty($band['cor'])) : ?>
                                                    <span class="prod-flag-badge flag-<?= htmlspecialchars($band['cor']) ?>" title="<?= htmlspecialchars($band['titulo']) ?>">
                                                        <i class="bx bxs-flag"></i>
                                                    </span>
                                                <?php endif; ?>
                                                <div class="prod-dots-wrap">
                                                    <button type="button" class="btn-prod-dots" title="Ações do Produto"><i class="bx bx-dots-vertical-rounded"></i></button>
                                                    <?= render_produto_dots_menu([
                                                        'id' => (int) $r->idProdutos,
                                                        'descricao' => (string) $r->descricao,
                                                        'estoque' => $estAtual,
                                                        'estoqueMinimo' => $estMin,
                                                        'controla_estoque' => $ctrlEst ? 1 : 0,
                                                        'ativo' => $isAtivo ? 1 : 0,
                                                        'precoCompra' => (float) ($r->precoCompra ?? 0),
                                                        'precoVenda' => (float) ($r->precoVenda ?? 0),
                                                        'tem_variacoes' => ! empty($varsPc) ? 1 : 0,
                                                        'pc_arquivado' => $pcArqStatus,
                                                        'pc_arquivado_tipo' => $pcArqTipo,
                                                        'pc_arquivado_dias' => $pcArqDias,
                                                    ], $permsPC, 'pedido_compra') ?>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php
                    $pcTotalInicial = isset($pc_total_filtrado) ? (int) $pc_total_filtrado : count($produtos_compra);
                    $pcCarregadosInicial = count($produtos_compra);
                    $pcTemMaisInicial = !empty($pc_has_more);
                ?>
                <div id="pcLoadMoreBar" class="pc-load-more-bar"<?= $pcTotalInicial === 0 ? ' style="display:none;"' : '' ?>>
                    <span id="pcLoadMoreInfo" class="pc-load-more-info">
                        Exibindo <?= $pcCarregadosInicial ?> de <?= $pcTotalInicial ?> <?= $pcTotalInicial === 1 ? 'item' : 'itens' ?>
                    </span>
                    <span id="pcLoadMoreSpinner" class="pc-load-more-status" style="display:none;">
                        <i class="bx bx-loader-alt bx-spin"></i> Carregando mais itens...
                    </span>
                    <button type="button" id="btnPcCarregarMais" class="btn-pc-load-more"<?= !$pcTemMaisInicial ? ' style="display:none;"' : '' ?>>
                        <i class="bx bx-chevron-down"></i> Carregar mais
                    </button>
                </div>
                </div>
                <script>
                    (function () {
                        var row = document.querySelector('#pcTabelaProdutosBody tr.row-focus-highlight');
                        function revealPC() {
                            document.documentElement.classList.remove('mapos-focus-pending');
                            var st = document.getElementById('focus-anti-flash');
                            if (st && st.parentNode) st.parentNode.removeChild(st);
                        }
                        if (!row) {
                            revealPC();
                            return;
                        }
                        window.__posicionarFocoPC = function () {
                            var sc = document.getElementById('pcPrioridadesScroll');
                            var vh = window.innerHeight || document.documentElement.clientHeight || 800;
                            if (sc) {
                                var st = window.getComputedStyle(sc);
                                if ((st.overflowY === 'auto' || st.overflowY === 'scroll') && sc.clientHeight > 0 && sc.clientHeight < vh) {
                                    var scRect = sc.getBoundingClientRect();
                                    var rowRect = row.getBoundingClientRect();
                                    var theadEl = sc.querySelector('.table-pc-prioridades thead');
                                    var theadH = theadEl ? theadEl.getBoundingClientRect().height : 0;
                                    var delta = rowRect.top - scRect.top - theadH;
                                    if (Math.abs(delta) > 2) {
                                        sc.scrollTop = Math.max(0, sc.scrollTop + delta);
                                    }
                                    return true;
                                }
                            }
                            var parent = row.parentNode;
                            var idx = parent ? Array.prototype.indexOf.call(parent.children, row) : 0;
                            if (idx > 0) {
                                var rect = row.getBoundingClientRect();
                                if (Math.abs(rect.top - 12) > 2) {
                                    var targetTop = Math.max(0, (window.pageYOffset || document.documentElement.scrollTop || 0) + rect.top - 12);
                                    window.scrollTo(0, targetTop);
                                }
                            }
                            return true;
                        };
                        var positioned = window.__posicionarFocoPC();
                        if (positioned) {
                            revealPC();
                        } else {
                            document.addEventListener('DOMContentLoaded', function () {
                                if (window.__posicionarFocoPC) window.__posicionarFocoPC();
                                revealPC();
                            }, { once: true });
                            setTimeout(revealPC, 180);
                        }
                    })();
                </script>
            </div>

            <!-- ABA 2: PEDIDOS DE PEÇAS E PRODUTOS (SOLICITAÇÕES DE CLIENTES) -->
            <div id="tabPedidos" class="tab-pane <?= $aba_ativa === 'pedidos' ? 'active' : '' ?> pc-pane-pad">
                <form id="formNovoPedido" class="pc-add-pedido-form">
                    <div class="pc-field pc-field-desc">
                        <label for="pcNovoDesc">Descrição da peça / produto</label>
                        <input type="text" id="pcNovoDesc" maxlength="255" placeholder="Ex.: Frontal Moto G54, Bateria iPhone 13..." required />
                    </div>
                    <div class="pc-field pc-field-cat">
                        <label for="pcNovoCat">Categoria</label>
                        <select id="pcNovoCat">
                            <option value="">Sem categoria</option>
                            <?php foreach ($cats as $cat) : ?>
                                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="pc-field pc-field-qtd">
                        <label for="pcNovoQtd">Qtd.</label>
                        <input type="number" id="pcNovoQtd" min="1" value="1" />
                    </div>
                    <div class="pc-field pc-field-btn">
                        <button type="submit" class="btn btn-pc-add" id="btnAddPedidoItem">
                            <i class="bx bx-plus-circle"></i> Adicionar
                        </button>
                    </div>
                </form>

                <div class="pc-ped-filter-row">
                    <input type="text" id="pcPedBusca" placeholder="Filtrar pedidos de clientes..." />
                    <select id="pcPedFiltroCat">
                        <option value="">Todas categorias</option>
                        <?php foreach ($cats as $cat) : ?>
                            <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="date" id="pcPedDataIni" class="pc-ped-date" title="Data inicial" aria-label="Data inicial" />
                    <input type="date" id="pcPedDataFim" class="pc-ped-date" title="Data final" aria-label="Data final" />
                    <button type="button" class="btn btn-inverse btn-pc-pdf" id="btnGerarPdfPedidos" title="Gerar folha PDF para impressão dos pedidos">
                        <i class="bx bxs-file-pdf"></i> PDF
                    </button>
                </div>

                <div class="pc-pedidos-list" id="pcPedidosListContainer">
                    <?php if (empty($pedidos_clientes)) : ?>
                        <div class="alert alert-info" style="margin-bottom:0;">Nenhum pedido de cliente registrado ainda.</div>
                    <?php else : ?>
                        <?php foreach ($pedidos_clientes as $ped) :
                            $urlCad = site_url('produtos/adicionar?' . http_build_query([
                                'pedido_id' => (int) $ped->id,
                                'descricao' => (string) $ped->descricao,
                                'categoria' => (string) ($ped->categoria ?? ''),
                                'estoqueMinimo' => (int) $ped->quantidade,
                                'return_to' => 'pedido_compra',
                            ]));
                            ?>
                            <div class="pc-pedido-row" data-id="<?= (int) $ped->id ?>">
                                <div class="pc-pedido-main">
                                    <div class="pc-vote-box">
                                        <button type="button" class="btn-pc-vote up" data-id="<?= (int) $ped->id ?>" data-dir="up" title="Mais pedidos">
                                            <i class="bx bxs-up-arrow"></i>
                                        </button>
                                        <span class="pc-vote-num"><?= (int) $ped->votos ?></span>
                                        <button type="button" class="btn-pc-vote down" data-id="<?= (int) $ped->id ?>" data-dir="down" title="Menos pedidos">
                                            <i class="bx bxs-down-arrow"></i>
                                        </button>
                                    </div>
                                    <div class="pc-pedido-info">
                                        <span class="pc-pedido-desc"><?= htmlspecialchars((string) $ped->descricao) ?></span>
                                        <div class="pc-pedido-meta">
                                            <?php if (!empty($ped->categoria)) : ?>
                                                <span class="pc-cat-chip"><?= htmlspecialchars((string) $ped->categoria) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="pc-pedido-actions">
                                    <div class="pc-qtd-stepper" title="Quantidade desejada">
                                        <button type="button" class="btn-ped-qtd-menos" data-id="<?= (int) $ped->id ?>">-</button>
                                        <input type="number" class="pc-qtd-input" data-id="<?= (int) $ped->id ?>" min="1" value="<?= (int) $ped->quantidade ?>" />
                                        <button type="button" class="btn-ped-qtd-mais" data-id="<?= (int) $ped->id ?>">+</button>
                                    </div>
                                    <?php if ($podeAdicionarProduto) : ?>
                                        <a href="<?= $urlCad ?>" class="btn-pc-cadastrar" title="Cadastrar em Produtos">
                                            <i class="bx bx-plus-circle"></i> Cadastrar
                                        </a>
                                    <?php endif; ?>
                                    <button type="button" class="btn-pc-del-ped" data-id="<?= (int) $ped->id ?>" title="Excluir pedido">
                                        <i class="bx bx-trash-alt"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ABA 3: COMPRADOS (CONFERÊNCIA DE ENTRADA DE PEÇAS) -->
            <div id="tabComprados" class="tab-pane <?= $aba_ativa === 'comprados' ? 'active' : '' ?> pc-pane-pad">
                <div class="pc-comp-top-bar">
                    <div class="pc-comp-subpills" id="pcCompStatusPills">
                        <button type="button" class="pc-comp-subpill active" data-comp-status="pendente">
                            <i class="bx bx-time-five"></i>
                            <span>Pendentes</span>
                            <span class="pc-pill-count" id="pcCompCntPendentes"><?= $compradosPendentesCnt ?></span>
                        </button>
                        <button type="button" class="pc-comp-subpill" data-comp-status="conferido">
                            <i class="bx bx-check-double"></i>
                            <span>Conferidos</span>
                            <span class="pc-pill-count" id="pcCompCntConferidos"><?= $compradosConferidosCnt ?></span>
                        </button>
                    </div>

                    <div class="pc-comp-resumo" id="pcCompResumoBar">
                        <span class="pc-comp-resumo-item">Itens: <strong id="pcCompResumoItens"><?= (int) ($compradosInit['resumo']['total_itens'] ?? 0) ?></strong></span>
                        <span class="pc-comp-resumo-item">Peças: <strong id="pcCompResumoPecas"><?= (int) ($compradosInit['resumo']['total_pecas'] ?? 0) ?></strong></span>
                        <span class="pc-comp-resumo-item">Total Custo: <strong id="pcCompResumoTotal">R$ <?= number_format((float) ($compradosInit['resumo']['valor_total_custo'] ?? 0), 2, ',', '.') ?></strong></span>
                    </div>
                </div>

                <div class="pc-comp-filter-row">
                    <input type="text" id="pcCompBusca" placeholder="Buscar peça, código, marca ou fornecedor/nota..." />
                    <select id="pcCompFiltroCat">
                        <option value="">Todas categorias</option>
                        <option value="__sem_categoria__">Sem categoria</option>
                        <?php foreach ($cats as $cat) : ?>
                            <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($podeEditarProduto) : ?>
                        <button type="button" class="btn-pc-confirm-all" id="btnConfirmarTodosComprados" style="<?= $compradosPendentesCnt > 0 ? '' : 'display:none;' ?>">
                            <i class="bx bx-check-circle"></i> Confirmar Todos
                        </button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-inverse btn-pc-pdf" id="btnAbrirPdfConferidos" style="display:none;" title="Imprimir PDF das peças conferidas com filtros e colunas personalizáveis">
                        <i class="bx bxs-file-pdf"></i> Imprimir PDF
                    </button>
                    <?php if ($podeEditarProduto || $podeExcluirProduto) : ?>
                        <button type="button" class="btn-pc-comp-limpar" id="btnAbrirLimparConferidos" style="display:none;" title="Limpar histórico de peças conferidas">
                            <i class="bx bx-trash-alt"></i> Limpar Conferidos
                        </button>
                    <?php endif; ?>
                </div>

                <div id="pcCompradosListScroll">
                    <div class="pc-comp-list" id="pcCompradosListContainer">
                        <div class="alert alert-info" style="margin-bottom:0;">Carregando conferência de comprados...</div>
                    </div>
                </div>
            </div>

            <!-- ABA 4: DEVOLUÇÃO AO FORNECEDOR (PEÇAS AVARIADAS) -->
            <div id="tabDevolucao" class="tab-pane <?= $aba_ativa === 'devolucao' ? 'active' : '' ?> pc-pane-pad">
                <div class="pc-dev-top-bar">
                    <div class="pc-comp-subpills" id="pcDevSubPills">
                        <button type="button" class="pc-comp-subpill active" data-dev-view="pendentes">
                            <i class="bx bx-time-five"></i>
                            <span>Pendentes</span>
                            <span class="pc-pill-count" id="pcDevCntPendentes"><?= $devolucaoPendentesCnt ?></span>
                        </button>
                        <button type="button" class="pc-comp-subpill" data-dev-view="historico">
                            <i class="bx bx-history"></i>
                            <span>Histórico</span>
                            <span class="pc-pill-count" id="pcDevCntHistorico">0</span>
                        </button>
                    </div>
                    <div class="pc-dev-top-actions">
                        <button type="button" class="btn btn-inverse btn-pc-pdf" id="btnGerarPdfDevolucao" title="Gerar relatório PDF com os filtros atuais">
                            <i class="bx bxs-file-pdf"></i> PDF
                        </button>
                        <button type="button" class="btn-pc-dev-add" id="btnAbrirModalAvariaAvulsa">
                            <i class="bx bx-plus-circle"></i> Registrar Avaria
                        </button>
                    </div>
                </div>

                <div class="pc-dev-filter-row">
                    <input type="text" id="pcDevBusca" placeholder="Buscar peça, origem ou fornecedor..." />
                    <select id="pcDevFiltroTipo">
                        <option value="">Todos os tipos</option>
                        <option value="avaria">Avaria</option>
                        <option value="troca">Troca</option>
                        <option value="devolucao">Devolução</option>
                    </select>
                    <select id="pcDevFiltroForn">
                        <option value="">Todos os fornecedores</option>
                    </select>
                    <button type="button" class="btn btn-info btn-small" id="btnDevSelecionarFornecedor" style="height:33px; display:none;">
                        <i class="bx bx-check-square"></i> Selecionar fornecedor
                    </button>
                </div>

                <div class="pc-dev-forn-chips" id="pcDevFornChips"></div>

                <div id="pcDevolucaoScroll">
                    <div id="pcDevFeedbackBanner" style="display:none; margin-bottom:10px;"></div>
                    <div id="pcDevPendentesContainer">
                        <div class="pc-dev-empty-state">Carregando peças avariadas...</div>
                    </div>
                    <div id="pcDevHistoricoContainer" style="display:none;">
                        <div class="pc-dev-empty-state">Nenhum lote de devolução confirmado até o momento.</div>
                    </div>
                </div>

                <div class="pc-dev-confirm-bar" id="pcDevConfirmBar">
                    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px;">
                        <strong id="pcDevResumoSelecao" style="font-size:12.5px; color:#92400e;">0 peça selecionada</strong>
                        <span id="pcDevAlertaMultiFornecedor" style="display:none; color:#dc2626; font-size:12px; font-weight:700;"></span>
                    </div>
                    <div class="pc-dev-confirm-grid">
                        <div>
                            <label for="pcDevConfirmFornecedor">Fornecedor desta devolução</label>
                            <input type="text" id="pcDevConfirmFornecedor" list="pcDevFornDatalist" maxlength="160" placeholder="Nome do fornecedor..." />
                        </div>
                        <div>
                            <label for="pcDevConfirmObs">Observação da devolução</label>
                            <input type="text" id="pcDevConfirmObs" maxlength="480" placeholder="NF de retorno, contato, protocolo..." />
                        </div>
                        <div>
                            <button type="button" class="button btn btn-success" id="btnConfirmarDevolucaoForn" style="margin:0;">
                                <span class="button__icon"><i class="bx bxs-file-pdf"></i></span>
                                <span class="button__text2">Confirmar Devolução e Gerar PDF</span>
                            </button>
                        </div>
                    </div>
                </div>

                <datalist id="pcDevFornDatalist">
                    <?php foreach ($fornecedoresSugestoesPc as $fSugPc) : ?>
                        <option value="<?= htmlspecialchars((string) $fSugPc, ENT_QUOTES, 'UTF-8') ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
        </div>
    </div>
</div>

<?php $this->load->view('produtos/partials/acoes_modais', ['context' => 'pedido_compra', 'perms' => $permsPC]); ?>

<!-- Modal Arquivar Produto no Pedido de Compra -->
<div id="modal-arquivar-pc" class="modal hide fade prod-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <form id="formArquivarPc" action="javascript:void(0);">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5><i class="bx bx-archive-in"></i> <span id="pcArqModalTitle">Arquivar no Pedido de Compra</span></h5>
        </div>
        <div class="modal-body">
            <input type="hidden" id="pcArqIdProduto" value="" />
            <input type="hidden" id="pcArqEstAtualVal" value="0" />

            <div class="est-prod-banner" id="pcArqProdBanner">
                <i class="bx bx-package"></i>
                <span id="pcArqProdNome"></span>
            </div>

            <div class="control-group">
                <label>Como este produto deve ser gerenciado enquanto arquivado?</label>
                <div class="pc-arq-options">
                    <label class="pc-arq-option is-selected" data-arq-card="permanente">
                        <input type="radio" name="pcArqTipo" value="permanente" checked />
                        <div class="pc-arq-option-body">
                            <span class="pc-arq-option-title"><i class="bx bx-archive"></i> Permanecer arquivado</span>
                            <span class="pc-arq-option-desc">Fica oculto da lista de prioridades até você desarquivar manualmente.</span>
                        </div>
                    </label>

                    <label class="pc-arq-option" data-arq-card="dias">
                        <input type="radio" name="pcArqTipo" value="dias" />
                        <div class="pc-arq-option-body">
                            <span class="pc-arq-option-title"><i class="bx bx-time-five"></i> Desarquivar após X dias</span>
                            <span class="pc-arq-option-desc">Retorna automaticamente para a lista ao vencer o prazo definido.</span>
                            <div class="pc-arq-dias-box" id="pcArqDiasBox">
                                <div class="pc-arq-dias-row">
                                    <input type="number" id="pcArqDiasInput" min="1" max="3650" value="7" />
                                    <span style="font-size:12px; font-weight:600;">dias</span>
                                    <button type="button" class="pc-arq-quick-btn" data-dias="3">3d</button>
                                    <button type="button" class="pc-arq-quick-btn active" data-dias="7">7d</button>
                                    <button type="button" class="pc-arq-quick-btn" data-dias="15">15d</button>
                                    <button type="button" class="pc-arq-quick-btn" data-dias="30">30d</button>
                                </div>
                                <div class="pc-arq-data-preview" id="pcArqDataPreview"></div>
                            </div>
                        </div>
                    </label>

                    <label class="pc-arq-option" data-arq-card="estoque">
                        <input type="radio" name="pcArqTipo" value="estoque" />
                        <div class="pc-arq-option-body">
                            <span class="pc-arq-option-title"><i class="bx bx-transfer-alt"></i> Desarquivar após mudança de estoque</span>
                            <span class="pc-arq-option-desc">Volta automaticamente assim que o estoque atual (<strong id="pcArqEstAtualLbl">0 un.</strong>) sofrer qualquer alteração.</span>
                        </div>
                    </label>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-primary" id="btnConfirmarArquivarPc">
                <span class="button__icon"><i class="bx bx-archive-in"></i></span>
                <span class="button__text2" id="btnConfirmarArquivarPcTxt">Arquivar</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Marcar Peça como Comprada -->
<div id="modal-marcar-comprado-pc" class="modal hide fade prod-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <form id="formMarcarCompradoPc" action="javascript:void(0);">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5><i class="bx bx-cart-add"></i> Marcar Peça como Comprada</h5>
        </div>
        <div class="modal-body">
            <input type="hidden" id="pcCompIdProduto" value="" />
            <input type="hidden" id="pcCompTemVariacoes" value="0" />
            <input type="hidden" id="pcCompPrecoCompraBase" value="0.00" />

            <div class="est-prod-banner" id="pcCompProdBanner">
                <i class="bx bx-package"></i>
                <span id="pcCompProdNome"></span>
            </div>

            <div class="control-group" id="pcCompVarGroup" style="display:none; margin-top:10px;">
                <label for="pcCompVariacaoSelect">Marca / Variação comprada</label>
                <select id="pcCompVariacaoSelect"></select>
                <div id="pcCompNovaVarWrap" style="display:none; margin-top:8px;">
                    <label for="pcCompNovaVarNome">Nome da nova marca / variação</label>
                    <input type="text" id="pcCompNovaVarNome" maxlength="120" placeholder="Ex.: Original, Incell, Dhouka..." />
                </div>
            </div>

            <div class="pc-comp-modal-row">
                <div class="pc-comp-modal-col control-group">
                    <label for="pcCompQtdInput">Quantidade comprada</label>
                    <input type="number" id="pcCompQtdInput" min="1" value="1" required />
                </div>
                <div class="pc-comp-modal-col control-group">
                    <label for="pcCompPrecoCompra">Preço de Custo</label>
                    <input type="text" id="pcCompPrecoCompra" inputmode="numeric" data-allow-zero="1" placeholder="0,00" />
                </div>
            </div>

            <div class="control-group" style="margin-top:10px;">
                <label for="pcCompFornecedorObs">Fornecedor / Nº da Nota / Observação</label>
                <input type="text" id="pcCompFornecedorObs" maxlength="255" placeholder="Ex.: Distribuidora X - NF 1234..." />
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-success" id="btnConfirmarMarcarComprado">
                <span class="button__icon"><i class="bx bx-check"></i></span>
                <span class="button__text2">Enviar para Conferência</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Imprimir PDF Personalizável de Peças Conferidas -->
<div id="modal-pdf-conferidos-pc" class="modal hide fade prod-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <form id="formPdfConferidosPc" action="javascript:void(0);">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5><i class="bx bxs-file-pdf"></i> Imprimir PDF de Peças Conferidas</h5>
        </div>
        <div class="modal-body">
            <div class="pc-pdf-presets" id="pcPdfConfPresets">
                <button type="button" class="pc-pdf-preset-btn" data-preset="cliente" title="Oculta preço de custo, lucro, estoque, fornecedor e responsável">
                    <i class="bx bx-user"></i> Para o Cliente
                </button>
                <button type="button" class="pc-pdf-preset-btn" data-preset="simples" title="Apenas descrição, marca, quantidade e data">
                    <i class="bx bx-list-ul"></i> Lista Simples
                </button>
                <button type="button" class="pc-pdf-preset-btn active" data-preset="completo" title="Relatório interno com custos, lucro, venda, fornecedor e responsável">
                    <i class="bx bx-spreadsheet"></i> Relatório Interno
                </button>
            </div>

            <div class="pc-pdf-section">
                <div class="pc-pdf-section-title">
                    <span><i class="bx bx-heading"></i> Cabeçalho do Documento</span>
                </div>
                <div class="pc-pdf-grid-2">
                    <div class="control-group" style="margin-bottom:0;">
                        <label for="pcPdfConfTitulo">Título do PDF</label>
                        <input type="text" id="pcPdfConfTitulo" maxlength="120" value="Relatório de Peças Conferidas" />
                    </div>
                    <div class="control-group" style="margin-bottom:0;">
                        <label for="pcPdfConfSubtitulo">Subtítulo / Cliente</label>
                        <input type="text" id="pcPdfConfSubtitulo" maxlength="180" placeholder="Ex.: Pedido Cliente João, Remessa #12..." />
                    </div>
                </div>
            </div>

            <div class="pc-pdf-section">
                <div class="pc-pdf-section-title">
                    <span><i class="bx bx-filter-alt"></i> Filtros e Ordenação</span>
                </div>
                <div class="pc-pdf-grid-2">
                    <div class="control-group">
                        <label for="pcPdfConfBusca">Busca (peça, código, marca)</label>
                        <input type="text" id="pcPdfConfBusca" placeholder="Filtrar descrição, código ou marca..." />
                    </div>
                    <div class="control-group">
                        <label for="pcPdfConfFornecedor">Fornecedor / Nota / Obs.</label>
                        <input type="text" id="pcPdfConfFornecedor" placeholder="Filtrar fornecedor ou NF..." />
                    </div>
                    <div class="control-group">
                        <label for="pcPdfConfCategoria">Categoria</label>
                        <select id="pcPdfConfCategoria">
                            <option value="">Todas categorias</option>
                            <option value="__sem_categoria__">Sem categoria</option>
                            <?php foreach ($cats as $cat) : ?>
                                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="control-group">
                        <label for="pcPdfConfOrdem">Ordenação</label>
                        <select id="pcPdfConfOrdem">
                            <option value="conferido_desc">Mais recentes primeiro</option>
                            <option value="conferido_asc">Mais antigos primeiro</option>
                            <option value="descricao_asc">Descrição (A–Z)</option>
                            <option value="descricao_desc">Descrição (Z–A)</option>
                            <option value="categoria_asc">Categoria (A–Z)</option>
                        </select>
                    </div>
                    <div class="control-group" style="margin-bottom:0;">
                        <label for="pcPdfConfDataIni">Conferido de</label>
                        <input type="date" id="pcPdfConfDataIni" />
                    </div>
                    <div class="control-group" style="margin-bottom:0;">
                        <label for="pcPdfConfDataFim">Até</label>
                        <input type="date" id="pcPdfConfDataFim" />
                    </div>
                </div>
                <div class="pc-pdf-date-row">
                    <span style="font-size:11.5px; font-weight:600; opacity:0.78;">Período rápido:</span>
                    <button type="button" class="pc-pdf-quick-btn" data-periodo="hoje">Hoje</button>
                    <button type="button" class="pc-pdf-quick-btn" data-periodo="7d">Últimos 7d</button>
                    <button type="button" class="pc-pdf-quick-btn" data-periodo="30d">Últimos 30d</button>
                    <button type="button" class="pc-pdf-quick-btn active" data-periodo="tudo">Tudo</button>
                </div>
            </div>

            <div class="pc-pdf-section">
                <div class="pc-pdf-section-title">
                    <span><i class="bx bx-columns"></i> Campos Visíveis no PDF</span>
                    <select id="pcPdfConfOrientacao" style="width:auto !important; min-width:140px; height:28px !important; line-height:26px !important; font-size:11.5px !important;">
                        <option value="auto">Orientação: Auto</option>
                        <option value="P">Retrato (A4)</option>
                        <option value="L">Paisagem (A4-L)</option>
                    </select>
                </div>
                <div class="pc-pdf-cols-grid">
                    <label class="pc-pdf-col-chk is-locked">
                        <input type="checkbox" checked disabled />
                        <span>Descrição da Peça (sempre)</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" class="pc-pdf-col-opt" value="marca" checked />
                        <span>Marca / Variação</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" class="pc-pdf-col-opt" value="quantidade" checked />
                        <span>Quantidade</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" class="pc-pdf-col-opt" value="custo" checked />
                        <span>Preço de Custo</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" class="pc-pdf-col-opt" value="subtotal_custo" checked />
                        <span>Subtotal de Custo</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" class="pc-pdf-col-opt" value="venda" checked />
                        <span>Preço de Venda</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" class="pc-pdf-col-opt" value="subtotal_venda" />
                        <span>Subtotal de Venda</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" class="pc-pdf-col-opt" value="lucro" checked />
                        <span>Lucro (%)</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" class="pc-pdf-col-opt" value="fornecedor" checked />
                        <span>Fornecedor / Obs.</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" class="pc-pdf-col-opt" value="estoque" checked />
                        <span>Estoque (Ant. &rarr; Novo)</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" class="pc-pdf-col-opt" value="categoria" checked />
                        <span>Categoria</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" class="pc-pdf-col-opt" value="codigo" checked />
                        <span>Código (#ID)</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" class="pc-pdf-col-opt" value="codbar" />
                        <span>Código de Barras</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" class="pc-pdf-col-opt" value="data" checked />
                        <span>Data da Conferência</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" class="pc-pdf-col-opt" value="usuario" checked />
                        <span>Responsável</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" id="pcPdfConfMostrarTotais" checked />
                        <span>Rodapé com Totais</span>
                    </label>
                    <label class="pc-pdf-col-chk">
                        <input type="checkbox" id="pcPdfConfMostrarFiltros" checked />
                        <span>Barra de Filtros Aplicados</span>
                    </label>
                </div>
            </div>

            <div class="pc-pdf-section">
                <div class="pc-pdf-itens-head">
                    <span class="pc-pdf-section-title" style="margin-bottom:0;">
                        <span><i class="bx bx-check-square"></i> Peças Incluídas (<span id="pcPdfConfItensCount">0 de 0</span>)</span>
                    </span>
                    <div class="pc-pdf-itens-actions">
                        <button type="button" class="pc-pdf-mini-link" id="btnPcPdfMarcarTodas">Marcar todas</button>
                        <button type="button" class="pc-pdf-mini-link" id="btnPcPdfDesmarcarTodas">Desmarcar todas</button>
                    </div>
                </div>
                <div class="pc-pdf-itens-list" id="pcPdfConfItensList">
                    <div style="padding:12px; text-align:center; font-size:12px; opacity:0.75;">Carregando peças conferidas...</div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-inverse" id="btnGerarPdfConferidosSubmit">
                <span class="button__icon"><i class="bx bxs-file-pdf"></i></span>
                <span class="button__text2">Gerar PDF</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Limpar Peças Conferidas -->
<div id="modal-limpar-conferidos-pc" class="modal hide fade prod-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <form id="formLimparConferidosPc" action="javascript:void(0);">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5><i class="bx bx-trash-alt"></i> Limpar Peças Conferidas</h5>
        </div>
        <div class="modal-body">
            <div class="pc-limpar-aviso">
                <i class="bx bx-info-circle"></i>
                <div>
                    Esta ação remove apenas os registros antigos da lista <strong>Conferidos</strong>. O estoque, os preços dos produtos e o histórico de movimentações permanecem intactos.
                </div>
            </div>

            <div class="control-group">
                <label>O que deseja limpar?</label>
                <div class="pc-arq-options">
                    <label class="pc-arq-option is-selected" data-limpar-card="todos">
                        <input type="radio" name="pcLimparEscopo" value="todos" checked />
                        <div class="pc-arq-option-body">
                            <span class="pc-arq-option-title">
                                <i class="bx bx-trash"></i> Limpar todos os conferidos (<span id="pcLimparQtdTodos">0</span>)
                            </span>
                            <span class="pc-arq-option-desc">Remove todo o histórico acumulado da aba Conferidos.</span>
                        </div>
                    </label>

                    <label class="pc-arq-option" data-limpar-card="filtrados" id="pcLimparCardFiltrados" style="display:none;">
                        <input type="radio" name="pcLimparEscopo" value="filtrados" />
                        <div class="pc-arq-option-body">
                            <span class="pc-arq-option-title">
                                <i class="bx bx-filter-alt"></i> Limpar apenas os filtrados atualmente (<span id="pcLimparQtdFiltrados">0</span>)
                            </span>
                            <span class="pc-arq-option-desc">Remove somente os itens correspondentes à busca/categoria selecionada na aba.</span>
                        </div>
                    </label>

                    <label class="pc-arq-option" data-limpar-card="anteriores">
                        <input type="radio" name="pcLimparEscopo" value="anteriores" />
                        <div class="pc-arq-option-body">
                            <span class="pc-arq-option-title">
                                <i class="bx bx-calendar-minus"></i> Limpar conferências mais antigas que X dias
                            </span>
                            <span class="pc-arq-option-desc">Mantém as conferências recentes e remove apenas registros antigos.</span>
                            <div class="pc-arq-dias-box" id="pcLimparDiasBox">
                                <div class="pc-arq-dias-row">
                                    <input type="number" id="pcLimparDiasInput" min="1" max="3650" value="30" />
                                    <span style="font-size:12px; font-weight:600;">dias</span>
                                    <button type="button" class="pc-arq-quick-btn pc-limpar-quick-btn" data-dias="7">7d</button>
                                    <button type="button" class="pc-arq-quick-btn pc-limpar-quick-btn" data-dias="15">15d</button>
                                    <button type="button" class="pc-arq-quick-btn pc-limpar-quick-btn active" data-dias="30">30d</button>
                                    <button type="button" class="pc-arq-quick-btn pc-limpar-quick-btn" data-dias="60">60d</button>
                                </div>
                            </div>
                        </div>
                    </label>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-danger" id="btnConfirmarLimparConferidos">
                <span class="button__icon"><i class="bx bx-trash-alt"></i></span>
                <span class="button__text2">Limpar Agora</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Registrar Avaria Avulsa -->
<div id="modal-avaria-avulsa" class="modal hide fade prod-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <form id="formAvariaAvulsaPc" action="javascript:void(0);">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5><i class="bx bx-error-circle"></i> Registrar Peça Avariada</h5>
        </div>
        <div class="modal-body">
            <input type="hidden" id="avAvulsaProdId" value="" />
            <input type="hidden" id="avAvulsaVarId" value="" />
            <input type="hidden" id="avAvulsaVarNome" value="" />

            <div class="control-group pc-dev-prod-suggest">
                <label for="avAvulsaDescricao">Peça ou Produto</label>
                <input type="text" id="avAvulsaDescricao" maxlength="255" autocomplete="off" placeholder="Digite para buscar no estoque ou informe o nome da peça..." required />
                <div class="pc-dev-suggest-list" id="avAvulsaProdSuggest"></div>
            </div>

            <div class="control-group" id="avAvulsaVarWrap" style="display:none;">
                <label for="avAvulsaVarSelect">Variação</label>
                <select id="avAvulsaVarSelect"></select>
            </div>

            <div class="control-group">
                <label for="avAvulsaFornecedor">Fornecedor</label>
                <input type="text" id="avAvulsaFornecedor" list="pcDevFornDatalist" maxlength="160" placeholder="Digite ou selecione o fornecedor..." />
            </div>

            <div class="pc-pdf-grid-2">
                <div class="control-group">
                    <label for="avAvulsaQtd">Quantidade</label>
                    <input type="number" id="avAvulsaQtd" min="1" step="1" value="1" required />
                </div>
                <div class="control-group">
                    <label for="avAvulsaCusto">Custo unitário</label>
                    <input type="text" id="avAvulsaCusto" placeholder="0,00" value="0,00" />
                </div>
            </div>

            <div class="control-group" id="avAvulsaBaixarWrap" style="display:none;">
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:600;">
                    <input type="checkbox" id="avAvulsaBaixarEstoque" value="1" checked style="margin:0 !important;" />
                    <span>Abater esta quantidade do estoque do produto</span>
                </label>
            </div>

            <div class="control-group">
                <label for="avAvulsaObs">Observação</label>
                <input type="text" id="avAvulsaObs" maxlength="255" placeholder="Motivo da avaria ou detalhe da peça..." />
            </div>
        </div>
        <div class="modal-footer" style="display:flex; justify-content:flex-end; flex-wrap:wrap; gap:8px;">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-success" id="btnSalvarAvariaAvulsa">
                <span class="button__icon"><i class="bx bx-check"></i></span>
                <span class="button__text2">Salvar Avaria</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Editar Fornecedor da Avaria -->
<div id="modal-editar-fornecedor-dev" class="modal hide fade prod-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <form id="formEditarFornecedorDev" action="javascript:void(0);">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5><i class="bx bx-edit"></i> Fornecedor da Peça Avariada</h5>
        </div>
        <div class="modal-body">
            <input type="hidden" id="editDevAvariaId" value="" />
            <div class="est-prod-banner" id="editDevProdNome" style="margin-bottom:10px;"></div>
            <div class="control-group">
                <label for="editDevFornecedorInput">Fornecedor</label>
                <input type="text" id="editDevFornecedorInput" list="pcDevFornDatalist" maxlength="160" placeholder="Nome do fornecedor..." />
            </div>
            <div class="control-group">
                <label for="editDevObsInput">Observação</label>
                <input type="text" id="editDevObsInput" maxlength="255" placeholder="Observação da peça..." />
            </div>
        </div>
        <div class="modal-footer" style="display:flex; justify-content:flex-end; flex-wrap:wrap; gap:8px;">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-primary" id="btnSalvarFornecedorDev">
                <span class="button__icon"><i class="bx bx-save"></i></span>
                <span class="button__text2">Salvar</span>
            </button>
        </div>
    </form>
</div>
<div id="pc-cat-overlay" role="dialog" aria-modal="true">
    <div class="pc-cat-dialog">
        <div class="pc-cat-header">
            <span><i class="bx bx-purchase-tag-alt"></i> Categorias de Produtos</span>
            <button type="button" id="btnFecharOverlayCats" aria-label="Fechar">×</button>
        </div>
        <div class="pc-cat-body">
            <div class="pc-cat-add-row">
                <input type="text" id="pcOverlayCatInput" maxlength="100" placeholder="Nova categoria..." />
                <button type="button" class="btn btn-info" id="pcOverlayCatAddBtn" style="height:32px;">Adicionar</button>
            </div>
            <div class="pc-cat-chips" id="pcOverlayCatList"></div>
        </div>
    </div>
</div>

<script src="<?= base_url() ?>assets/js/jquery.validate.js"></script>
<script type="text/javascript">
    $(document).ready(function () {
        document.documentElement.classList.add('pc-desktop-fixed');
        document.body.classList.add('pc-desktop-fixed');
        $('#breadcrumb a[href*="pedido_compra"]').text('Pedido de Compra').attr('title', 'Pedido de Compra');

        function syncTheadBg() {
            var targets = [
                document.querySelector('.pc-page-shell .widget-content.tab-content'),
                document.querySelector('.pc-page-shell .widget-box'),
                document.querySelector('.pc-page-shell'),
                document.body
            ];
            for (var i = 0; i < targets.length; i++) {
                var el = targets[i];
                if (!el) continue;
                var bg = window.getComputedStyle(el).backgroundColor;
                if (bg && bg !== 'transparent' && bg !== 'rgba(0, 0, 0, 0)') {
                    document.documentElement.style.setProperty('--pc-thead-bg', bg);
                    break;
                }
            }
        }
        syncTheadBg();

        var PODE_EDITAR = <?= $podeEditarProduto ? 'true' : 'false' ?>;
        var PODE_ADD = <?= $podeAdicionarProduto ? 'true' : 'false' ?>;
        var PODE_EXCLUIR = <?= $podeExcluirProduto ? 'true' : 'false' ?>;
        var bandeiraAtiva = <?= json_encode((string) $bandeiraAtual) ?>;
        var pcSomenteInativos = <?= !empty($filtros['somente_inativos']) ? 'true' : 'false' ?>;
        var categoriasLista = <?= json_encode(array_values($cats), JSON_UNESCAPED_UNICODE) ?>;

        var PC_PAGE_LIMIT = <?= (int) ($pc_limit ?? 50) ?>;
        var pcLoadedCount = <?= (int) count($produtos_compra) ?>;
        var pcTotalFiltrado = <?= (int) ($pc_total_filtrado ?? count($produtos_compra)) ?>;
        var pcHasMore = <?= !empty($pc_has_more) ? 'true' : 'false' ?>;
        var pcIsLoading = false;
        var pcRequestSeq = 0;
        var pcProdXhr = null;
        var dirtyQtds = {};
        var qtdInputTimers = {};
        var suppressPillClickUntil = 0;
        var pcPrioridadesDirty = false;
        var pcCompradosDirty = true;
        var pcCompStatusAtual = 'pendente';
        var pcCompRequestSeq = 0;
        var pcCompXhr = null;
        var pcPedRequestSeq = 0;
        var pcPedXhr = null;
        var pcDevRequestSeq = 0;
        var pcDevXhr = null;
        var pcCompAutoSaveTimers = {};
        var pcCompConferidosTotal = <?= (int) $compradosConferidosCnt ?>;
        var pcCompConferidosFiltradosCount = 0;

        function escapeHtml(text) {
            return String(text == null ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        /* ── Abas e pílulas em linha única arrastáveis horizontalmente ── */
        function habilitarTrilhoArrastavel(trilhoEl, aoSuprimirClique) {
            if (!trilhoEl || trilhoEl.getAttribute('data-pill-tabs-drag') === '1') return;
            trilhoEl.setAttribute('data-pill-tabs-drag', '1');
            var isDragging = false;
            var didDrag = false;
            var dragStartX = 0;
            var dragStartScroll = 0;
            var suppressUntil = 0;

            trilhoEl.addEventListener('mousedown', function (e) {
                if (e.button !== 0) return;
                isDragging = true;
                didDrag = false;
                dragStartX = e.pageX;
                dragStartScroll = trilhoEl.scrollLeft;
            });

            document.addEventListener('mousemove', function (e) {
                if (!isDragging) return;
                var dx = e.pageX - dragStartX;
                if (!didDrag && Math.abs(dx) > 5) {
                    didDrag = true;
                    trilhoEl.classList.add('is-dragging');
                }
                if (didDrag) {
                    e.preventDefault();
                    trilhoEl.scrollLeft = dragStartScroll - dx;
                }
            });

            function finalizarArraste() {
                if (!isDragging) return;
                if (didDrag) {
                    suppressUntil = Date.now() + 150;
                    if (typeof aoSuprimirClique === 'function') {
                        aoSuprimirClique(suppressUntil);
                    }
                }
                isDragging = false;
                didDrag = false;
                trilhoEl.classList.remove('is-dragging');
            }

            document.addEventListener('mouseup', finalizarArraste);
            window.addEventListener('blur', finalizarArraste);
            trilhoEl.addEventListener('dragstart', function (e) {
                e.preventDefault();
            });
            trilhoEl.addEventListener('click', function (e) {
                if (Date.now() < suppressUntil) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            }, true);
        }

        habilitarTrilhoArrastavel(document.getElementById('pcMainTabs'));
        habilitarTrilhoArrastavel(document.getElementById('pcPillsContainer'), function (ts) {
            suppressPillClickUntil = ts;
        });
        habilitarTrilhoArrastavel(document.getElementById('pcDevFornChips'));

        function centralizarAbaAtivaTrilho() {
            var activeTab = document.querySelector('#pcMainTabs > li.active > a');
            if (activeTab && typeof activeTab.scrollIntoView === 'function') {
                activeTab.scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' });
            }
        }
        $('#pcMainTabs a[data-toggle="tab"]').on('shown shown.bs.tab', centralizarAbaAtivaTrilho);
        setTimeout(centralizarAbaAtivaTrilho, 60);

        /* ── Sincronização de Categorias ── */
        function renderOverlayCategorias() {
            var $list = $('#pcOverlayCatList').empty();
            if (!categoriasLista.length) {
                $list.append('<span style="font-size:12px; color:#64748b;">Nenhuma categoria cadastrada.</span>');
                return;
            }
            $.each(categoriasLista, function (_, cat) {
                var $chip = $('<span>', { class: 'pc-cat-modal-chip' });
                $chip.append($('<span>').text(cat));
                $chip.append(
                    $('<button>', {
                        type: 'button',
                        class: 'btn-pc-rem-cat',
                        'data-cat': cat,
                        title: 'Excluir categoria'
                    }).text('×')
                );
                $list.append($chip);
            });
        }

        function syncSelectsCategorias() {
            var v1 = $('#pcFiltroCat').val();
            var $s1 = $('#pcFiltroCat').empty()
                .append($('<option>', { value: '', text: 'Todas categorias' }))
                .append($('<option>', { value: '__sem_categoria__', text: 'Sem categoria' }));

            var v2 = $('#pcNovoCat').val();
            var $s2 = $('#pcNovoCat').empty().append($('<option>', { value: '', text: 'Sem categoria' }));

            var v3 = $('#pcPedFiltroCat').val();
            var $s3 = $('#pcPedFiltroCat').empty().append($('<option>', { value: '', text: 'Todas categorias' }));

            var v4 = $('#pcCompFiltroCat').val();
            var $s4 = $('#pcCompFiltroCat').empty()
                .append($('<option>', { value: '', text: 'Todas categorias' }))
                .append($('<option>', { value: '__sem_categoria__', text: 'Sem categoria' }));

            var v5 = $('#pcPdfConfCategoria').val();
            var $s5 = $('#pcPdfConfCategoria').empty()
                .append($('<option>', { value: '', text: 'Todas categorias' }))
                .append($('<option>', { value: '__sem_categoria__', text: 'Sem categoria' }));

            $.each(categoriasLista, function (_, cat) {
                $s1.append($('<option>', { value: cat, text: cat }));
                $s2.append($('<option>', { value: cat, text: cat }));
                $s3.append($('<option>', { value: cat, text: cat }));
                $s4.append($('<option>', { value: cat, text: cat }));
                $s5.append($('<option>', { value: cat, text: cat }));
            });

            if (v1) $s1.val(v1);
            if (v2) $s2.val(v2);
            if (v3) $s3.val(v3);
            if (v4) $s4.val(v4);
            if (v5) $s5.val(v5);

            $('.pc-comp-cat-select').each(function () {
                var $cs = $(this);
                var prevVal = $cs.val();
                var origCat = String($cs.closest('.pc-comp-card').attr('data-cat-orig') || '').trim();
                $cs.empty().append($('<option>', { value: '', text: 'Sem categoria' }));
                var foundPrev = (prevVal === '');
                var foundOrig = (origCat === '');
                $.each(categoriasLista, function (_, cat) {
                    $cs.append($('<option>', { value: cat, text: cat }));
                    if (cat === prevVal) foundPrev = true;
                    if (cat === origCat) foundOrig = true;
                });
                if (origCat && !foundOrig) {
                    $cs.append($('<option>', { value: origCat, text: origCat }));
                    if (origCat === prevVal) foundPrev = true;
                }
                $cs.val(foundPrev ? prevVal : origCat);
            });
        }

        function executarAcaoCategoria(acao, nome) {
            $.getJSON('<?= site_url('produtos/categorias_acao') ?>', {
                acao: acao,
                nome: nome,
                _: Date.now()
            }).done(function (resp) {
                if (resp && resp.result && Array.isArray(resp.categorias)) {
                    categoriasLista = resp.categorias;
                    renderOverlayCategorias();
                    syncSelectsCategorias();
                }
            });
        }

        $('#btnAbrirOverlayCats').on('click', function () {
            renderOverlayCategorias();
            $('#pc-cat-overlay').addClass('open');
            $('#pcOverlayCatInput').focus();
        });
        $('#btnFecharOverlayCats').on('click', function () {
            $('#pc-cat-overlay').removeClass('open');
        });
        $('#pc-cat-overlay').on('click', function (e) {
            if (e.target === this) $(this).removeClass('open');
        });
        $('#pcOverlayCatAddBtn').on('click', function () {
            var nome = $.trim($('#pcOverlayCatInput').val());
            if (!nome) return;
            $('#pcOverlayCatInput').val('');
            executarAcaoCategoria('adicionar', nome);
        });
        $('#pcOverlayCatInput').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $('#pcOverlayCatAddBtn').trigger('click');
            }
        });
        $(document).on('click', '.btn-pc-rem-cat', function () {
            var cat = $(this).attr('data-cat');
            if (!cat) return;
            executarAcaoCategoria('excluir', cat);
        });

        function bandeiraPermaneceNoFiltro(bandCor) {
            if (!bandeiraAtiva || bandeiraAtiva === 'todos') {
                return true;
            }
            if (bandeiraAtiva === 'alerta') {
                return bandCor === 'vermelha' || bandCor === 'amarela' || bandCor === 'azul';
            }
            return bandCor === bandeiraAtiva;
        }

        function destacarLinhaPc($target) {
            $('#pcTabelaProdutosBody tr.row-focus-highlight').removeClass('row-focus-highlight');
            if ($target && $target.length) {
                $target.addClass('row-focus-highlight');
            }
        }

        function removerLinhaPcMantendoPosicao($row) {
            if (!$row || !$row.length) return;
            var sc = getScrollContainer();
            var prevScroll = sc ? sc.scrollTop : null;
            var $prev = $row.prev('tr[id^="pc-prod-row-"]');
            var $next = $row.next('tr[id^="pc-prod-row-"]');
            var scTop = sc ? sc.getBoundingClientRect().top : 0;
            var $vizinho = ($prev.length && $prev[0].getBoundingClientRect().top >= scTop + 20)
                ? $prev
                : ($next.length ? $next : $prev);

            $row.remove();
            pcLoadedCount = Math.max(0, pcLoadedCount - 1);
            pcTotalFiltrado = Math.max(0, pcTotalFiltrado - 1);
            atualizarBarraCarregamento();
            destacarLinhaPc($vizinho);

            if (!$('#pcTabelaProdutosBody tr').length) {
                $('#pcTabelaProdutosBody').html('<tr><td colspan="6">Nenhum produto encontrado</td></tr>');
            }
            if (sc && prevScroll !== null) {
                sc.scrollTop = prevScroll;
            }
        }

        if (window.MaposProdutoAcoes) {
            window.MaposProdutoAcoes.setCallbacks({
                getExtraParams: function () {
                    return {
                        pc_pesquisa: $.trim($('#pcBuscaProd').val()),
                        pc_categoria: $('#pcFiltroCat').val(),
                        pc_bandeira: bandeiraAtiva,
                        pc_ordem: $('#pcFiltroOrdem').val(),
                        pc_inativos: $('#pcToggleInativos').is(':checked') ? 1 : 0
                    };
                },
                onStockUpdated: function (resp, $row) {
                    if (!resp) return;
                    if (resp.contadores) {
                        atualizarContadores(resp.contadores);
                    }
                    if (!resp.produto) return;
                    var p = resp.produto;
                    var $target = ($row && $row.length) ? $row : $('#pc-prod-row-' + p.id);
                    if (!$target.length) return;

                    var estClass = (p.bandeira && p.bandeira.cor) ? 'pc-est-' + escapeHtml(p.bandeira.cor) : '';
                    $target.find('td.col-est').html('<span class="pc-est-ratio ' + estClass + '">' + p.estoque + ' <small>/ ' + p.estoqueMinimo + '</small></span>');
                    $target.find('a[href="#atualizar-estoque"]').attr('estoque', p.estoque);
                    $target.find('.btn-pc-arquivar-item').attr('data-estoque', p.estoque);
                    if (Array.isArray(p.variacoes)) {
                        $target.attr('data-variacoes', JSON.stringify(p.variacoes));
                    }

                    if (bandeiraAtiva === 'arquivados') {
                        if (parseInt(p.pc_arquivado, 10) === 0 || p.desarquivado_auto) {
                            removerLinhaPcMantendoPosicao($target);
                            return;
                        }
                        destacarLinhaPc($target);
                        return;
                    }

                    var band = p.bandeira || {};
                    if (!bandeiraPermaneceNoFiltro(band.cor || '')) {
                        removerLinhaPcMantendoPosicao($target);
                        return;
                    }

                    if (parseInt(p.qtd_comprar, 10) === 0) {
                        delete dirtyQtds[p.id];
                        $target.find('.pc-input-qtd-compra').val(0);
                        $target.find('.pc-qtd-compra-stepper').removeClass('has-qty');
                    }

                    var $acoesRow = $target.find('.prod-acoes-row');
                    $acoesRow.find('.prod-flag-badge').remove();
                    if (band.cor) {
                        var flagHtml = '<span class="prod-flag-badge flag-' + escapeHtml(band.cor) + '" title="' + escapeHtml(band.titulo || '') + '"><i class="bx bxs-flag"></i></span>';
                        $acoesRow.prepend(flagHtml);
                    }
                    destacarLinhaPc($target);
                },
                onActiveToggled: function (resp, $row) {
                    if (!resp) return;
                    if (resp.contadores) {
                        atualizarContadores(resp.contadores);
                    }
                    var $target = ($row && $row.length) ? $row : $('#pc-prod-row-' + resp.id);
                    if (!$target.length) return;

                    var incluirInativos = $('#pcToggleInativos').is(':checked');
                    var agoraAtivo = parseInt(resp.ativo, 10) === 1;
                    if (!agoraAtivo && !incluirInativos) {
                        removerLinhaPcMantendoPosicao($target);
                        return;
                    }

                    $target.toggleClass('produto-inativo-row', !agoraAtivo);
                    var $nomeBox = $target.find('.pc-prod-row-name');
                    $nomeBox.find('.badge-inativo').remove();
                    if (!agoraAtivo) {
                        $nomeBox.append('<span class="badge-inativo">Inativo</span>');
                    }

                    var $toggleItem = $target.find('.btn-prod-toggle-ativo');
                    if (agoraAtivo) {
                        $toggleItem
                            .removeClass('btn-prod-ativar')
                            .addClass('btn-prod-inativar')
                            .attr('data-ativo', '1')
                            .attr('title', 'Inativar Produto')
                            .html('<i class="bx bx-block bx-xs"></i><span class="prod-dots-label">Inativar</span>');
                    } else {
                        $toggleItem
                            .removeClass('btn-prod-inativar')
                            .addClass('btn-prod-ativar')
                            .attr('data-ativo', '0')
                            .attr('title', 'Ativar Produto')
                            .html('<i class="bx bx-check-circle bx-xs"></i><span class="prod-dots-label">Ativar</span>');
                    }
                    destacarLinhaPc($target);
                },
                onDeleted: function (resp, $row) {
                    if (resp && resp.contadores) {
                        atualizarContadores(resp.contadores);
                    }
                    var $target = ($row && $row.length) ? $row : $('#pc-prod-row-' + (resp && resp.id ? resp.id : '0'));
                    removerLinhaPcMantendoPosicao($target);
                }
            });
        }

        /* ── Aba 1: Filtro Dinâmico de Prioridades e Carregamento Incremental ── */
        function atualizarContadores(cnt) {
            if (!cnt) return;
            $('#pcCountAlertaTab').text(cnt.alerta || 0);
            if (typeof cnt.comprados_pendentes !== 'undefined') {
                $('#pcCountCompradosTab').text(cnt.comprados_pendentes);
                $('#pcCompCntPendentes').text(cnt.comprados_pendentes);
            }
            $.each(cnt, function (key, val) {
                $('#pcPillsContainer .pc-pill-count[data-cnt="' + key + '"]').text(val);
            });
        }

        function atualizarBarraCarregamento() {
            var $bar = $('#pcLoadMoreBar');
            if (!$bar.length) return;
            if (pcTotalFiltrado <= 0 && !pcIsLoading) {
                $bar.hide();
                return;
            }
            $bar.show();
            var rotulo = pcTotalFiltrado === 1 ? 'item' : 'itens';
            $('#pcLoadMoreInfo').text('Exibindo ' + pcLoadedCount + ' de ' + pcTotalFiltrado + ' ' + rotulo);
            if (pcIsLoading) {
                $('#pcLoadMoreSpinner').show();
                $('#btnPcCarregarMais').hide();
            } else {
                $('#pcLoadMoreSpinner').hide();
                if (pcHasMore) {
                    $('#btnPcCarregarMais').show();
                } else {
                    $('#btnPcCarregarMais').hide();
                }
            }
        }

        function montarLinhaProdutoHtml(r) {
            var isAtivo = parseInt(r.ativo, 10) === 1;
            var ctrlEst = parseInt(r.controla_estoque, 10) === 1;
            var band = r.bandeira || {};
            var estClass = band.cor ? 'pc-est-' + escapeHtml(band.cor) : '';
            var rowCls = isAtivo ? '' : ' class="produto-inativo-row"';

            var nomeInner = PODE_EDITAR
                ? '<a href="<?= site_url('produtos/editar/') ?>' + r.id + '?return_to=pedido_compra" class="pc-prod-link" title="' + escapeHtml(r.descricao) + '">' + escapeHtml(r.descricao) + '</a>'
                : '<span class="pc-prod-link" title="' + escapeHtml(r.descricao) + '">' + escapeHtml(r.descricao) + '</span>';

            if (r.categoria) {
                nomeInner += '<span class="pc-cat-chip">' + escapeHtml(r.categoria) + '</span>';
            }
            var varsCount = parseInt(r.variacoes_count, 10) || 0;
            if (parseInt(r.tem_variacoes, 10) === 1 && varsCount > 0) {
                nomeInner += '<span class="pc-var-chip" title="' + escapeHtml(r.variacoes_resumo || '').replace(/"/g, '&quot;') + '">' + varsCount + (varsCount === 1 ? ' marca' : ' marcas') + '</span>';
            }
            if (parseInt(r.pc_arquivado, 10) === 1 && r.pc_arquivado_label) {
                nomeInner += '<button type="button" class="pc-arq-chip btn-pc-arquivar-item"' +
                    ' data-produto="' + r.id + '"' +
                    ' data-estoque="' + (parseInt(r.estoque, 10) || 0) + '"' +
                    ' data-nome="' + escapeHtml(r.descricao) + '"' +
                    ' data-arq-status="1"' +
                    ' data-arq-tipo="' + escapeHtml(r.pc_arquivado_tipo || 'permanente') + '"' +
                    ' data-arq-dias="' + (parseInt(r.pc_arquivado_dias, 10) || 7) + '"' +
                    ' title="' + escapeHtml(r.pc_arquivado_resumo || '') + '">' +
                    '<i class="bx bx-archive"></i> ' + escapeHtml(r.pc_arquivado_label) +
                    '</button>';
            }
            if (!isAtivo) {
                nomeInner += '<span class="badge-inativo">Inativo</span>';
            }

            var estHtml = ctrlEst
                ? '<span class="pc-est-ratio ' + estClass + '">' + r.estoque + ' <small>/ ' + r.estoqueMinimo + '</small></span>'
                : '<span title="Sempre em Estoque">&infin;</span>';

            var qtdComprar = parseInt(r.qtd_comprar, 10);
            if (isNaN(qtdComprar) || qtdComprar < 0) qtdComprar = 0;
            if (Object.prototype.hasOwnProperty.call(dirtyQtds, r.id)) {
                qtdComprar = dirtyQtds[r.id];
            }

            var comprarHtml = '<div class="pc-qtd-compra-stepper' + (qtdComprar > 0 ? ' has-qty' : '') + '" title="Quantidade para comprar">' +
                '<button type="button" class="btn-prod-compra-menos" data-id="' + r.id + '">-</button>' +
                '<input type="number" class="pc-input-qtd-compra" data-id="' + r.id + '" min="0" value="' + qtdComprar + '" />' +
                '<button type="button" class="btn-prod-compra-mais" data-id="' + r.id + '">+</button>' +
                '</div>';

            var menu = window.MaposProdutoAcoes ? window.MaposProdutoAcoes.buildMenuHtml(r) : '';

            var flagHtml = band.cor
                ? '<span class="prod-flag-badge flag-' + escapeHtml(band.cor) + '" title="' + escapeHtml(band.titulo || '') + '"><i class="bx bxs-flag"></i></span>'
                : '';

            var acoesHtml = '<div class="prod-acoes-row">' + flagHtml +
                '<div class="prod-dots-wrap">' +
                '<button type="button" class="btn-prod-dots" title="Ações do Produto"><i class="bx bx-dots-vertical-rounded"></i></button>' +
                '<div class="prod-dots-menu">' + menu + '</div>' +
                '</div></div>';

            var compraTitleAttr = r.variacoes_resumo ? ' title="' + escapeHtml(r.variacoes_resumo).replace(/"/g, '&quot;') + '"' : '';
            var compraVal = r.precoCompraDisplay || r.precoCompra;
            var varsAttr = (Array.isArray(r.variacoes) && r.variacoes.length > 0)
                ? ' data-variacoes="' + escapeHtml(JSON.stringify(r.variacoes)).replace(/"/g, '&quot;') + '"'
                : '';

            return '<tr id="pc-prod-row-' + r.id + '"' + rowCls + varsAttr + '>' +
                '<td class="col-cod">' + r.id + '</td>' +
                '<td class="col-nome"><div class="pc-prod-row-name">' + nomeInner + '</div></td>' +
                '<td class="col-est">' + estHtml + '</td>' +
                '<td class="col-comprar">' + comprarHtml + '</td>' +
                '<td class="col-compra"' + compraTitleAttr + '>R$ ' + escapeHtml(compraVal) + '</td>' +
                '<td class="col-acoes">' + acoesHtml + '</td>' +
                '</tr>';
        }

        function getScrollContainer() {
            var sc = document.getElementById('pcPrioridadesScroll');
            if (!sc) return null;
            var st = window.getComputedStyle(sc);
            var vh = window.innerHeight || document.documentElement.clientHeight || 800;
            if ((st.overflowY === 'auto' || st.overflowY === 'scroll') && sc.clientHeight > 0 && sc.clientHeight < vh) {
                return sc;
            }
            return null;
        }

        function verificarCarregamentoProximo() {
            if (!pcHasMore || pcIsLoading) return;
            if (!$('#tabPrioridades').hasClass('active')) return;
            var bar = document.getElementById('pcLoadMoreBar');
            if (!bar || bar.style.display === 'none') return;
            var rect = bar.getBoundingClientRect();
            var sc = getScrollContainer();
            if (sc) {
                var scRect = sc.getBoundingClientRect();
                if (rect.top <= scRect.bottom + 250) {
                    carregarProdutosPrioridade(true);
                }
            } else {
                var vh = window.innerHeight || document.documentElement.clientHeight || 800;
                if (rect.top <= vh + 250) {
                    carregarProdutosPrioridade(true);
                }
            }
        }

        function carregarProdutosPrioridade(append) {
            var isAppend = append === true;
            if (isAppend && (!pcHasMore || pcIsLoading)) {
                return;
            }
            if (!isAppend && pcProdXhr && pcProdXhr.readyState !== 4) {
                pcProdXhr.abort();
            }

            var mySeq = isAppend ? pcRequestSeq : (++pcRequestSeq);
            var reqOffset = isAppend ? pcLoadedCount : 0;

            pcIsLoading = true;
            atualizarBarraCarregamento();

            pcProdXhr = $.ajax({
                url: '<?= site_url('pedido_compra/listar_produtos_json') ?>',
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: {
                    pesquisa: $.trim($('#pcBuscaProd').val()),
                    categoria: $('#pcFiltroCat').val(),
                    bandeira: bandeiraAtiva,
                    ordem: $('#pcFiltroOrdem').val(),
                    inativos: $('#pcToggleInativos').is(':checked') ? 1 : 0,
                    somente_inativos: pcSomenteInativos ? 1 : 0,
                    limit: PC_PAGE_LIMIT,
                    offset: reqOffset,
                    _: Date.now()
                }
            }).done(function (resp) {
                pcProdXhr = null;
                if (mySeq !== pcRequestSeq) {
                    return;
                }
                pcIsLoading = false;
                if (!resp || !resp.result) {
                    atualizarBarraCarregamento();
                    return;
                }

                atualizarContadores(resp.contadores);

                var $tbody = $('#pcTabelaProdutosBody');
                var itens = resp.itens || [];

                if (!isAppend && !itens.length) {
                    $tbody.html('<tr><td colspan="6">Nenhum produto encontrado</td></tr>');
                    pcLoadedCount = 0;
                    pcTotalFiltrado = 0;
                    pcHasMore = false;
                    var scEmpty = getScrollContainer();
                    if (scEmpty) scEmpty.scrollTop = 0;
                    atualizarBarraCarregamento();
                    return;
                }

                var rowsHtml = [];
                for (var i = 0; i < itens.length; i++) {
                    rowsHtml.push(montarLinhaProdutoHtml(itens[i]));
                }

                if (isAppend) {
                    if (rowsHtml.length) {
                        $tbody.append(rowsHtml.join(''));
                    }
                    pcLoadedCount += itens.length;
                } else {
                    $tbody.html(rowsHtml.join(''));
                    pcLoadedCount = itens.length;
                    var scReset = getScrollContainer();
                    if (scReset) scReset.scrollTop = 0;
                }

                pcTotalFiltrado = typeof resp.total_filtrado !== 'undefined'
                    ? parseInt(resp.total_filtrado, 10)
                    : pcLoadedCount;
                if (isNaN(pcTotalFiltrado)) pcTotalFiltrado = pcLoadedCount;

                pcHasMore = Boolean(resp.has_more) && itens.length > 0;
                atualizarBarraCarregamento();

                if (pcHasMore) {
                    setTimeout(verificarCarregamentoProximo, 80);
                }
            }).fail(function (xhr, status) {
                if (pcProdXhr === xhr) pcProdXhr = null;
                if (status === 'abort') return;
                if (mySeq !== pcRequestSeq) {
                    return;
                }
                pcIsLoading = false;
                atualizarBarraCarregamento();
                if (xhr && xhr.status !== 401) {
                    showPcToast('Falha ao consultar produtos. Tente novamente.', 'error');
                }
            });
        }

        $('#btnPcCarregarMais').on('click', function () {
            carregarProdutosPrioridade(true);
        });

        var loadMoreBarEl = document.getElementById('pcLoadMoreBar');
        var pcObserver = null;
        var pcObserverRoot = undefined;

        function configurarObserverInfiniteScroll() {
            if (!loadMoreBarEl || !('IntersectionObserver' in window)) return;
            var currentRoot = getScrollContainer();
            if (pcObserver && pcObserverRoot === currentRoot) {
                return;
            }
            if (pcObserver) {
                pcObserver.disconnect();
            }
            pcObserverRoot = currentRoot;
            pcObserver = new IntersectionObserver(function (entries) {
                for (var i = 0; i < entries.length; i++) {
                    if (entries[i].isIntersecting) {
                        verificarCarregamentoProximo();
                        break;
                    }
                }
            }, {
                root: currentRoot,
                rootMargin: '250px 0px',
                threshold: 0
            });
            pcObserver.observe(loadMoreBarEl);
        }
        configurarObserverInfiniteScroll();

        var pcScrollTicking = false;
        function agendarVerificacaoScroll() {
            if (!pcScrollTicking) {
                pcScrollTicking = true;
                window.requestAnimationFrame(function () {
                    pcScrollTicking = false;
                    verificarCarregamentoProximo();
                });
            }
        }
        $('#pcPrioridadesScroll').on('scroll', agendarVerificacaoScroll);
        $(window).on('scroll', agendarVerificacaoScroll);
        $(window).on('resize', function () {
            syncTheadBg();
            configurarObserverInfiniteScroll();
            agendarVerificacaoScroll();
        });
        $('a[data-toggle="tab"][href="#tabPrioridades"]').on('shown shown.bs.tab', function () {
            if (pcPrioridadesDirty) {
                pcPrioridadesDirty = false;
                carregarProdutosPrioridade(false);
            }
            setTimeout(function () {
                configurarObserverInfiniteScroll();
                verificarCarregamentoProximo();
            }, 60);
        });
        $('a[data-toggle="tab"][href="#tabComprados"]').on('shown shown.bs.tab', function () {
            if (pcCompradosDirty) {
                carregarComprados();
            }
        });

        function atualizarVisualQtdStepper($inp, qtd) {
            if (qtd > 0) {
                $inp.closest('.pc-qtd-compra-stepper').addClass('has-qty');
            } else {
                $inp.closest('.pc-qtd-compra-stepper').removeClass('has-qty');
            }
        }

        function salvarQtdCompraProduto(idProduto, val) {
            var qtd = Math.max(0, parseInt(val, 10) || 0);
            dirtyQtds[idProduto] = qtd;
            $.getJSON('<?= site_url('pedido_compra/salvar_qtd_compra') ?>', {
                idProdutos: idProduto,
                qtd_compra: qtd,
                _: Date.now()
            }).done(function (resp) {
                if (resp && resp.result) {
                    if (dirtyQtds[idProduto] === qtd) {
                        delete dirtyQtds[idProduto];
                    }
                } else {
                    Swal.fire('Atenção', 'Não foi possível salvar a quantidade. Recarregue a página.', 'warning');
                }
            }).fail(function (xhr) {
                if (xhr && (xhr.status === 401 || xhr.status === 403 || (xhr.responseText && xhr.responseText.indexOf('login') !== -1))) {
                    Swal.fire('Sessão expirada', 'Faça login novamente para continuar salvando as quantidades.', 'warning');
                }
            });
        }

        $(document).on('click', '.btn-prod-compra-menos', function () {
            var id = $(this).attr('data-id');
            var $inp = $(this).siblings('.pc-input-qtd-compra');
            var val = Math.max(0, (parseInt($inp.val(), 10) || 0) - 1);
            $inp.val(val);
            atualizarVisualQtdStepper($inp, val);
            clearTimeout(qtdInputTimers[id]);
            salvarQtdCompraProduto(id, val);
        });
        $(document).on('click', '.btn-prod-compra-mais', function () {
            var id = $(this).attr('data-id');
            var $inp = $(this).siblings('.pc-input-qtd-compra');
            var val = Math.max(0, (parseInt($inp.val(), 10) || 0) + 1);
            $inp.val(val);
            atualizarVisualQtdStepper($inp, val);
            clearTimeout(qtdInputTimers[id]);
            salvarQtdCompraProduto(id, val);
        });
        $(document).on('input', '.pc-input-qtd-compra', function () {
            var $inp = $(this);
            var id = $inp.attr('data-id');
            var raw = String($inp.val()).trim();
            if (raw === '') {
                atualizarVisualQtdStepper($inp, 0);
                return;
            }
            var val = Math.max(0, parseInt(raw, 10) || 0);
            dirtyQtds[id] = val;
            atualizarVisualQtdStepper($inp, val);
            clearTimeout(qtdInputTimers[id]);
            qtdInputTimers[id] = setTimeout(function () {
                salvarQtdCompraProduto(id, val);
            }, 300);
        });
        $(document).on('change', '.pc-input-qtd-compra', function () {
            var $inp = $(this);
            var id = $inp.attr('data-id');
            var val = Math.max(0, parseInt($inp.val(), 10) || 0);
            $inp.val(val);
            atualizarVisualQtdStepper($inp, val);
            clearTimeout(qtdInputTimers[id]);
            salvarQtdCompraProduto(id, val);
        });

        $('#btnGerarPdfPrioridades').on('click', function () {
            var params = {
                aba: 'prioridades',
                pesquisa: $.trim($('#pcBuscaProd').val()),
                categoria: $('#pcFiltroCat').val(),
                bandeira: bandeiraAtiva,
                ordem: $('#pcFiltroOrdem').val(),
                inativos: $('#pcToggleInativos').is(':checked') ? 1 : 0,
                somente_inativos: pcSomenteInativos ? 1 : 0
            };
            $.each(dirtyQtds, function (idDirty, valDirty) {
                params['qtds[' + idDirty + ']'] = valDirty;
            });
            $('.pc-input-qtd-compra').each(function () {
                var $inp = $(this);
                var idDom = String($inp.attr('data-id') || '');
                if (!idDom) return;
                var raw = String($inp.val() || '').trim();
                if (raw === '') return;
                var valDom = Math.max(0, parseInt(raw, 10) || 0);
                if (dirtyQtds[idDom] !== undefined || qtdInputTimers[idDom]) {
                    params['qtds[' + idDom + ']'] = valDom;
                }
            });
            window.open('<?= site_url('pedido_compra/gerar_pdf') ?>?' + $.param(params), '_blank');
        });

        $('#btnGerarPdfPedidos').on('click', function () {
            var qs = $.param({
                aba: 'pedidos',
                pesquisa: $.trim($('#pcPedBusca').val()),
                categoria: $('#pcPedFiltroCat').val(),
                data_inicio: $('#pcPedDataIni').val() || '',
                data_fim: $('#pcPedDataFim').val() || ''
            });
            window.open('<?= site_url('pedido_compra/gerar_pdf') ?>?' + qs, '_blank');
        });

        $(document).on('click', '#pcPillsContainer .pc-pill', function (e) {
            if (Date.now() < suppressPillClickUntil) {
                e.preventDefault();
                return false;
            }
            $('#pcPillsContainer .pc-pill').removeClass('active');
            $(this).addClass('active');
            if (this.scrollIntoView) {
                this.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
            }
            bandeiraAtiva = $(this).attr('data-bandeira') || 'todos';
            carregarProdutosPrioridade(false);
        });

        var debounceProdTimer;
        $('#pcBuscaProd').on('input', function () {
            clearTimeout(debounceProdTimer);
            debounceProdTimer = setTimeout(function () {
                carregarProdutosPrioridade(false);
            }, 280);
        });
        $('#pcFiltroCat, #pcFiltroOrdem, #pcToggleInativos').on('change', function () {
            carregarProdutosPrioridade(false);
        });

        /* ── Arquivamento no Pedido de Compra (Permanente, X Dias, Mudança de Estoque) ── */
        $('#modal-arquivar-pc').appendTo('body');
        function showPcToast(msg, type) {
            if (!msg) return;
            if (window.showMaposToast) {
                window.showMaposToast(msg, type || 'success', 2600);
            } else if (window.Swal) {
                Swal.fire({ toast: true, position: 'top-end', icon: type || 'success', title: msg, showConfirmButton: false, timer: 2500 });
            }
        }

        function syncModalArquivarUi() {
            var tipo = $('input[name="pcArqTipo"]:checked').val() || 'permanente';
            $('.pc-arq-option').removeClass('is-selected');
            $('.pc-arq-option[data-arq-card="' + tipo + '"]').addClass('is-selected');
            if (tipo === 'dias') {
                $('#pcArqDiasBox').slideDown(130);
            } else {
                $('#pcArqDiasBox').slideUp(100);
            }

            var dias = Math.max(1, parseInt($('#pcArqDiasInput').val(), 10) || 7);
            $('.pc-arq-quick-btn').removeClass('active');
            $('.pc-arq-quick-btn[data-dias="' + dias + '"]').addClass('active');

            var dtRetorno = new Date();
            dtRetorno.setDate(dtRetorno.getDate() + dias);
            var dd = ('0' + dtRetorno.getDate()).slice(-2);
            var mm = ('0' + (dtRetorno.getMonth() + 1)).slice(-2);
            var yyyy = dtRetorno.getFullYear();
            $('#pcArqDataPreview').text('Retorna em ' + dd + '/' + mm + '/' + yyyy);
        }

        $(document).on('change', 'input[name="pcArqTipo"]', syncModalArquivarUi);
        $('#pcArqDiasInput').on('input change', syncModalArquivarUi);
        $(document).on('click', '.pc-arq-quick-btn', function () {
            var d = parseInt($(this).attr('data-dias'), 10) || 7;
            $('#pcArqDiasInput').val(d);
            $('input[name="pcArqTipo"][value="dias"]').prop('checked', true);
            syncModalArquivarUi();
        });

        $(document).on('click', '.btn-pc-arquivar-item', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (window.MaposProdutoAcoes && window.MaposProdutoAcoes.fecharTodosMenusDots) {
                window.MaposProdutoAcoes.fecharTodosMenusDots();
            }

            var $btn = $(this);
            var id = parseInt($btn.attr('data-produto'), 10) || 0;
            if (id <= 0) return;

            var $row = $('#pc-prod-row-' + id);
            var nome = $btn.attr('data-nome') || ($row.find('.pc-prod-link').first().text().trim()) || ('Produto #' + id);
            var estoqueRaw = $btn.attr('data-estoque');
            var estoque = (typeof estoqueRaw !== 'undefined' && estoqueRaw !== '') ? parseInt(estoqueRaw, 10) : 0;
            if (isNaN(estoque)) estoque = 0;

            var jaArquivado = parseInt($btn.attr('data-arq-status'), 10) === 1;
            var tipoAtual = $btn.attr('data-arq-tipo') || 'permanente';
            if (['permanente', 'dias', 'estoque'].indexOf(tipoAtual) === -1) tipoAtual = 'permanente';
            var diasAtual = Math.max(1, parseInt($btn.attr('data-arq-dias'), 10) || 7);

            $('#pcArqIdProduto').val(id);
            $('#pcArqEstAtualVal').val(estoque);
            $('#pcArqEstAtualLbl').text(estoque + ' un.');
            $('#pcArqProdNome').text('#' + id + ' — ' + nome);
            $('#pcArqModalTitle').text(jaArquivado ? 'Editar Regra de Arquivamento' : 'Arquivar no Pedido de Compra');
            $('#btnConfirmarArquivarPcTxt').text(jaArquivado ? 'Salvar Regra' : 'Arquivar');

            $('input[name="pcArqTipo"][value="' + tipoAtual + '"]').prop('checked', true);
            $('#pcArqDiasInput').val(diasAtual);
            syncModalArquivarUi();

            $('#modal-arquivar-pc').modal('show');
        });

        $('#formArquivarPc').on('submit', function (e) {
            e.preventDefault();
            var $btn = $('#btnConfirmarArquivarPc');
            if ($btn.prop('disabled')) return;

            var id = parseInt($('#pcArqIdProduto').val(), 10) || 0;
            if (id <= 0) return;

            var tipo = $('input[name="pcArqTipo"]:checked').val() || 'permanente';
            var dias = Math.max(1, parseInt($('#pcArqDiasInput').val(), 10) || 7);

            $btn.prop('disabled', true);
            $.getJSON('<?= site_url('pedido_compra/arquivar_produto') ?>', {
                idProdutos: id,
                tipo: tipo,
                dias: dias,
                pc_pesquisa: $.trim($('#pcBuscaProd').val()),
                pc_categoria: $('#pcFiltroCat').val(),
                pc_bandeira: bandeiraAtiva,
                pc_ordem: $('#pcFiltroOrdem').val(),
                pc_inativos: $('#pcToggleInativos').is(':checked') ? 1 : 0,
                _: Date.now()
            }).done(function (resp) {
                if (resp && resp.result) {
                    $('#modal-arquivar-pc').modal('hide');
                    if (resp.contadores) {
                        atualizarContadores(resp.contadores);
                    }
                    var $row = $('#pc-prod-row-' + id);
                    if (bandeiraAtiva !== 'arquivados') {
                        removerLinhaPcMantendoPosicao($row);
                    } else if ($row.length && resp.arquivo) {
                        var arq = resp.arquivo;
                        var $chip = $row.find('.pc-arq-chip');
                        if ($chip.length) {
                            $chip.html('<i class="bx bx-archive"></i> ' + escapeHtml(arq.pc_arquivado_label || ''))
                                .attr('title', arq.pc_arquivado_resumo || '')
                                .attr('data-arq-tipo', arq.pc_arquivado_tipo || 'permanente')
                                .attr('data-arq-dias', arq.pc_arquivado_dias || 7);
                        }
                        $row.find('.btn-pc-arquivar-item')
                            .attr('data-arq-status', '1')
                            .attr('data-arq-tipo', arq.pc_arquivado_tipo || 'permanente')
                            .attr('data-arq-dias', arq.pc_arquivado_dias || 7);
                        destacarLinhaPc($row);
                    }
                    showPcToast(resp.message || 'Produto arquivado com sucesso!', 'success');
                } else {
                    showPcToast((resp && resp.message) || 'Não foi possível arquivar.', 'error');
                }
            }).fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação ao arquivar.';
                showPcToast(msg, 'error');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        $(document).on('click', '.btn-pc-desarquivar-item', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $btn = $(this);
            if ($btn.attr('data-busy') === '1') return;

            var id = parseInt($btn.attr('data-produto'), 10) || 0;
            if (id <= 0) return;

            $btn.attr('data-busy', '1');
            if (window.MaposProdutoAcoes && window.MaposProdutoAcoes.fecharTodosMenusDots) {
                window.MaposProdutoAcoes.fecharTodosMenusDots();
            }

            $.getJSON('<?= site_url('pedido_compra/desarquivar_produto') ?>', {
                idProdutos: id,
                pc_pesquisa: $.trim($('#pcBuscaProd').val()),
                pc_categoria: $('#pcFiltroCat').val(),
                pc_bandeira: bandeiraAtiva,
                pc_ordem: $('#pcFiltroOrdem').val(),
                pc_inativos: $('#pcToggleInativos').is(':checked') ? 1 : 0,
                _: Date.now()
            }).done(function (resp) {
                if (resp && resp.result) {
                    if (resp.contadores) {
                        atualizarContadores(resp.contadores);
                    }
                    var $row = $('#pc-prod-row-' + id);
                    if (bandeiraAtiva === 'arquivados') {
                        removerLinhaPcMantendoPosicao($row);
                    }
                    showPcToast(resp.message || 'Produto desarquivado!', 'success');
                } else {
                    showPcToast((resp && resp.message) || 'Não foi possível desarquivar.', 'error');
                }
            }).fail(function () {
                showPcToast('Erro de comunicação ao desarquivar.', 'error');
            }).always(function () {
                $btn.removeAttr('data-busy');
            });
        });

        /* ── Aba 3: Marcar Peça Comprada e Conferência de Entrada ── */
        $('#modal-marcar-comprado-pc').appendTo('body');

        if (window.MaposMoneyInput) {
            window.MaposMoneyInput.attach('#pcCompPrecoCompra', { allowZero: true });
            window.MaposMoneyInput.attach('#avAvulsaCusto');
            window.MaposMoneyInput.bindDelegated('#pcCompradosListContainer', '.pc-comp-custo, .pc-comp-venda');
        }

        function parseMoneyPc(val) {
            if (window.MaposMoneyInput && typeof window.MaposMoneyInput.parse === 'function') {
                return window.MaposMoneyInput.parse(val);
            }
            if (typeof val === 'number') return isNaN(val) ? 0 : val;
            var clean = String(val == null ? '' : val).replace(/R\$/gi, '').replace(/\s+/g, '').trim();
            if (!clean) return 0;
            if (clean.indexOf(',') !== -1 && clean.indexOf('.') !== -1) {
                if (clean.lastIndexOf(',') > clean.lastIndexOf('.')) {
                    clean = clean.replace(/\./g, '').replace(',', '.');
                } else {
                    clean = clean.replace(/,/g, '');
                }
            } else if (clean.indexOf(',') !== -1) {
                clean = clean.replace(',', '.');
            }
            var n = parseFloat(clean);
            return isNaN(n) ? 0 : n;
        }

        function fmtMoneyInputPc(num) {
            if (window.MaposMoneyInput && typeof window.MaposMoneyInput.formatNumber === 'function') {
                return window.MaposMoneyInput.formatNumber(num, true);
            }
            var n = parseFloat(num);
            if (isNaN(n) || n < 0) n = 0;
            return n.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function fmtMoneyDot(num) {
            var n = parseFloat(num);
            if (isNaN(n) || n < 0) n = 0;
            return n.toFixed(2);
        }

        function fmtMoneyBr(num) {
            var n = parseFloat(num);
            if (isNaN(n)) n = 0;
            return 'R$ ' + n.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function calcVendaPc(custo, lucro, tipo) {
            var c = Math.max(0, parseFloat(custo) || 0);
            var l = parseFloat(lucro) || 0;
            if (c <= 0) return 0;
            if (tipo === 'margemLucro') {
                var div = 1 - (l / 100);
                return div > 0 ? Math.max(0, c / div) : c;
            }
            return Math.max(0, c * (1 + (l / 100)));
        }

        function calcLucroPc(custo, venda, tipo) {
            var c = parseFloat(custo) || 0;
            var v = parseFloat(venda) || 0;
            if (c <= 0 || v <= 0) return 0;
            if (tipo === 'margemLucro') {
                return (1 - (c / v)) * 100;
            }
            return ((v / c) - 1) * 100;
        }

        function atualizarContadoresComprados(cnt) {
            if (!cnt) return;
            if (typeof cnt.pendentes !== 'undefined') {
                $('#pcCountCompradosTab').text(cnt.pendentes);
                $('#pcCompCntPendentes').text(cnt.pendentes);
            }
            if (typeof cnt.conferidos !== 'undefined') {
                pcCompConferidosTotal = parseInt(cnt.conferidos, 10) || 0;
                $('#pcCompCntConferidos').text(pcCompConferidosTotal);
            }
        }

        function syncModalCompradoVariacaoUi() {
            var val = $('#pcCompVariacaoSelect').val();
            if (val === '__nova__') {
                $('#pcCompNovaVarWrap').slideDown(120);
                var baseCompra = parseMoneyPc($('#pcCompPrecoCompraBase').val());
                $('#pcCompPrecoCompra').val(fmtMoneyInputPc(baseCompra));
            } else {
                $('#pcCompNovaVarWrap').slideUp(90);
                var $opt = $('#pcCompVariacaoSelect option:selected');
                var varCompra = $opt.attr('data-compra');
                if (typeof varCompra !== 'undefined' && varCompra !== '') {
                    $('#pcCompPrecoCompra').val(fmtMoneyInputPc(parseMoneyPc(varCompra)));
                } else {
                    $('#pcCompPrecoCompra').val(fmtMoneyInputPc(parseMoneyPc($('#pcCompPrecoCompraBase').val())));
                }
            }
        }

        function abrirModalMarcarComprado(cfg) {
            var id = parseInt(cfg.id, 10) || 0;
            if (id <= 0) return;

            var nome = cfg.nome || ('Produto #' + id);
            var temVar = parseInt(cfg.temVariacoes, 10) === 1;
            var variacoes = Array.isArray(cfg.variacoes) ? cfg.variacoes : [];
            var qtd = Math.max(1, parseInt(cfg.qtd, 10) || 1);
            var precoCompraBase = parseMoneyPc(cfg.precoCompra);

            $('#pcCompIdProduto').val(id);
            $('#pcCompTemVariacoes').val(temVar ? '1' : '0');
            $('#pcCompPrecoCompraBase').val(fmtMoneyDot(precoCompraBase));
            $('#pcCompProdNome').text('#' + id + ' — ' + nome);
            $('#pcCompQtdInput').val(qtd);
            $('#pcCompPrecoCompra').val(fmtMoneyInputPc(precoCompraBase));
            $('#pcCompFornecedorObs').val('');
            $('#pcCompNovaVarNome').val('');

            var $sel = $('#pcCompVariacaoSelect').empty();
            if (temVar) {
                $sel.append($('<option>', { value: '', text: 'Selecione a marca / variação...' }));
                $.each(variacoes, function (_, v) {
                    var estInfo = parseInt(v.controla_estoque, 10) === 0 ? 'Sempre est.' : ('Est: ' + (parseInt(v.estoque, 10) || 0));
                    var labelOpt = String(v.nome || '') + ' (' + estInfo + ')';
                    var $o = $('<option>', { value: v.id, text: labelOpt });
                    if (v.precoCompra !== null && typeof v.precoCompra !== 'undefined' && v.precoCompra !== '') {
                        $o.attr('data-compra', fmtMoneyDot(v.precoCompra));
                    }
                    $sel.append($o);
                });
                $sel.append($('<option>', { value: '__nova__', text: '+ Nova marca / variação...' }));
                if (variacoes.length === 1) {
                    $sel.val(String(variacoes[0].id));
                }
            } else {
                $sel.append($('<option>', { value: '', text: 'Sem variação' }));
                $sel.append($('<option>', { value: '__nova__', text: '+ Nova marca / variação...' }));
            }
            $('#pcCompVarGroup').show();
            syncModalCompradoVariacaoUi();

            $('#modal-marcar-comprado-pc').modal('show');
        }

        $('#pcCompVariacaoSelect').on('change', syncModalCompradoVariacaoUi);

        $(document).on('click', '.btn-pc-marcar-comprado', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (window.MaposProdutoAcoes && window.MaposProdutoAcoes.fecharTodosMenusDots) {
                window.MaposProdutoAcoes.fecharTodosMenusDots();
            }

            var $btn = $(this);
            var id = parseInt($btn.attr('data-produto'), 10) || 0;
            if (id <= 0) return;

            var $row = $('#pc-prod-row-' + id);
            var nome = $btn.attr('data-nome') || ($row.find('.pc-prod-link').first().text().trim()) || ('Produto #' + id);
            var qtdRow = $row.length ? (parseInt($row.find('.pc-input-qtd-compra').val(), 10) || 0) : 0;
            var vars = [];
            if ($row.length && $row.attr('data-variacoes')) {
                try {
                    vars = JSON.parse($row.attr('data-variacoes')) || [];
                } catch (err) {
                    vars = [];
                }
            }

            abrirModalMarcarComprado({
                id: id,
                nome: nome,
                temVariacoes: $btn.attr('data-tem-variacoes') || (vars.length > 0 ? 1 : 0),
                variacoes: vars,
                qtd: Math.max(1, qtdRow),
                precoCompra: $btn.attr('data-preco-compra') || '0.00'
            });
        });

        $('#formMarcarCompradoPc').on('submit', function (e) {
            e.preventDefault();
            var $btn = $('#btnConfirmarMarcarComprado');
            if ($btn.prop('disabled')) return;

            var id = parseInt($('#pcCompIdProduto').val(), 10) || 0;
            if (id <= 0) return;

            var temVar = $('#pcCompTemVariacoes').val() === '1';
            var varVal = $('#pcCompVariacaoSelect').val();
            var variacaoId = 0;
            var novaVarNome = '';

            if (varVal === '__nova__') {
                novaVarNome = $.trim($('#pcCompNovaVarNome').val());
                if (!novaVarNome) {
                    showPcToast('Informe o nome da nova marca/variação.', 'warning');
                    $('#pcCompNovaVarNome').focus();
                    return;
                }
            } else if (temVar) {
                variacaoId = parseInt(varVal, 10) || 0;
                if (variacaoId <= 0) {
                    showPcToast('Selecione a marca/variação comprada ou crie uma nova.', 'warning');
                    $('#pcCompVariacaoSelect').focus();
                    return;
                }
            }

            var qtd = Math.max(1, parseInt($('#pcCompQtdInput').val(), 10) || 1);
            var precoCompra = fmtMoneyDot(parseMoneyPc($('#pcCompPrecoCompra').val()));
            var obs = $.trim($('#pcCompFornecedorObs').val());

            $btn.prop('disabled', true);
            $.post('<?= site_url('pedido_compra/marcar_comprado') ?>', {
                idProdutos: id,
                variacao_id: variacaoId,
                nova_variacao_nome: novaVarNome,
                quantidade_comprada: qtd,
                preco_compra: precoCompra,
                fornecedor_obs: obs,
                pc_pesquisa: $.trim($('#pcBuscaProd').val()),
                pc_categoria: $('#pcFiltroCat').val(),
                pc_bandeira: bandeiraAtiva,
                pc_ordem: $('#pcFiltroOrdem').val(),
                pc_inativos: $('#pcToggleInativos').is(':checked') ? 1 : 0
            }, null, 'json').done(function (resp) {
                if (resp && resp.result) {
                    $('#modal-marcar-comprado-pc').modal('hide');
                    if (resp.contadores) {
                        atualizarContadores(resp.contadores);
                    }
                    if (resp.comprados_contadores) {
                        atualizarContadoresComprados(resp.comprados_contadores);
                    }
                    var $row = $('#pc-prod-row-' + id);
                    if ($row.length && bandeiraAtiva !== 'arquivados') {
                        removerLinhaPcMantendoPosicao($row);
                    }
                    pcCompradosDirty = true;
                    if ($('#tabComprados').hasClass('active')) {
                        carregarComprados();
                    }
                    showPcToast(resp.message || 'Peça enviada para Comprados!', 'success');
                } else {
                    showPcToast((resp && resp.message) || 'Não foi possível enviar para Comprados.', 'error');
                }
            }).fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação ao salvar compra.';
                showPcToast(msg, 'error');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        function syncDiffCustoCard($card) {
            var custoRef = parseFloat($card.attr('data-custo-ref')) || 0;
            var custo = parseMoneyPc($card.find('.pc-comp-custo').val());
            var venda = parseMoneyPc($card.find('.pc-comp-venda').val());
            var $diffEl = $card.find('.pc-comp-cost-diff');
            var diff = custo - custoRef;
            if (diff >= 0.01) {
                $diffEl.html('<span class="pc-diff-up">▲ +' + fmtMoneyBr(diff) + ' vs atual</span>');
            } else if (diff <= -0.01) {
                $diffEl.html('<span class="pc-diff-down">▼ -' + fmtMoneyBr(Math.abs(diff)) + ' vs atual</span>');
            } else {
                $diffEl.html('');
            }
            var $warnEl = $card.find('.pc-comp-venda-hint');
            if (venda > 0 && custo > venda) {
                $warnEl.html('<span class="pc-comp-venda-warn">Abaixo do custo!</span>');
            } else {
                $warnEl.html('');
            }
        }

        function recalcularTotalizadorComprados() {
            var $cards = $('#pcCompradosListContainer .pc-comp-card[data-comp-status="pendente"]');
            var totalItens = $cards.length;
            var totalPecas = 0;
            var totalCusto = 0;

            $cards.each(function () {
                var $c = $(this);
                var qtd = Math.max(1, parseInt($c.find('.pc-comp-qtd').val(), 10) || 1);
                var custo = Math.max(0, parseMoneyPc($c.find('.pc-comp-custo').val()));
                var sub = qtd * custo;
                totalPecas += qtd;
                totalCusto += sub;
                $c.find('.pc-comp-subtotal-val').text(fmtMoneyBr(sub));
            });

            $('#pcCompResumoItens').text(totalItens);
            $('#pcCompResumoPecas').text(totalPecas);
            $('#pcCompResumoTotal').text(fmtMoneyBr(totalCusto));
            if (pcCompStatusAtual === 'pendente' && totalItens > 0) {
                $('#btnConfirmarTodosComprados').show();
            } else {
                $('#btnConfirmarTodosComprados').hide();
            }
        }

        function coletarDadosCardComprado($card) {
            var id = parseInt($card.attr('data-id'), 10) || 0;
            var selVal = $card.find('.pc-comp-card-var').val() || '';
            var variacaoId = 0;
            var novaVarNome = '';
            if (selVal === '__nova__') {
                novaVarNome = $.trim($card.find('.pc-comp-nova-var-input').val());
            } else {
                variacaoId = parseInt(selVal, 10) || 0;
            }
            var descOrig = String($card.attr('data-desc-orig') || '').trim();
            var $descInp = $card.find('.pc-comp-desc-input');
            var descVal = $descInp.length ? $.trim($descInp.val()) : descOrig;
            var novaDescricao = (descVal !== '' && descVal !== descOrig) ? descVal : '';

            var catOrig = String($card.attr('data-cat-orig') || '').trim();
            var $catSel = $card.find('.pc-comp-cat-select');
            var catVal = $catSel.length ? String($catSel.val() || '').trim() : catOrig;
            var novaCategoria = '';
            if (catVal !== catOrig) {
                novaCategoria = catVal === '' ? '__sem_categoria__' : catVal;
            }

            var codOrig = String($card.attr('data-cod-orig') || '').trim();
            var $codInp = $card.find('.pc-comp-codbarra-input');
            var codVal = $codInp.length ? $.trim($codInp.val()) : codOrig;
            var novoCodBarra = '';
            if (codVal !== codOrig) {
                novoCodBarra = codVal === '' ? '__limpar__' : codVal;
            }

            var $varAntInp = $card.find('.pc-comp-var-anterior-input');
            var varAnteriorNome = ($varAntInp.length && selVal === '__nova__') ? $.trim($varAntInp.val()) : '';

            var qtd = Math.max(1, parseInt($card.find('.pc-comp-qtd').val(), 10) || 1);
            var estoqueManual = $card.attr('data-estoque-manual') === '1' ? 1 : 0;
            var estoqueNovo = Math.max(0, parseInt($card.find('.pc-comp-nova-qtd').val(), 10) || 0);
            var custo = fmtMoneyDot(parseMoneyPc($card.find('.pc-comp-custo').val()));
            var tipoLucro = $card.find('.pc-comp-tipo-lucro').val() || 'markup';
            var lucro = fmtMoneyDot(parseMoneyPc($card.find('.pc-comp-lucro').val()));
            var venda = fmtMoneyDot(parseMoneyPc($card.find('.pc-comp-venda').val()));
            var obs = $.trim($card.find('.pc-comp-obs').val());

            return {
                id: id,
                nova_descricao: novaDescricao,
                nova_categoria: novaCategoria,
                novo_cod_barra: novoCodBarra,
                variacao_id: variacaoId,
                nova_variacao_nome: novaVarNome,
                variacao_anterior_nome: varAnteriorNome,
                quantidade_comprada: qtd,
                estoque_manual: estoqueManual,
                estoque_novo: estoqueNovo,
                preco_compra: custo,
                tipo_lucro: tipoLucro,
                lucro_percent: lucro,
                preco_venda: venda,
                fornecedor_obs: obs,
                _var_sel: selVal
            };
        }

        function agendarAutoSaveComprado($card) {
            var id = parseInt($card.attr('data-id'), 10) || 0;
            if (id <= 0) return;
            clearTimeout(pcCompAutoSaveTimers[id]);
            pcCompAutoSaveTimers[id] = setTimeout(function () {
                var payload = coletarDadosCardComprado($card);
                $.post('<?= site_url('pedido_compra/atualizar_comprado') ?>', payload, null, 'json');
            }, 550);
        }

        function montarCardCompradoHtml(it) {
            var isPend = (it.status === 'pendente');
            var descEsc = escapeHtml(it.descricao || '');
            var linkHtml = PODE_EDITAR
                ? '<a href="<?= site_url('produtos/editar/') ?>' + it.produtos_id + '?return_to=pedido_compra" class="pc-prod-link" title="' + descEsc + '">' + descEsc + '</a>'
                : '<span class="pc-prod-link" title="' + descEsc + '">' + descEsc + '</span>';
            var catHtml = it.categoria ? '<span class="pc-cat-chip">' + escapeHtml(it.categoria) + '</span>' : '';
            var varsList = Array.isArray(it.variacoes) ? it.variacoes : [];
            var varsAttr = varsList.length ? ' data-variacoes="' + escapeHtml(JSON.stringify(varsList)).replace(/"/g, '&quot;') + '"' : '';

            if (!isPend) {
                var varBadge = it.variacao_nome
                    ? '<span class="pc-comp-badge-var">' + escapeHtml(it.variacao_nome) + '</span>'
                    : '';
                var obsHtml = it.fornecedor_obs
                    ? '<span class="pc-comp-history-item"><strong>Fornecedor/Obs.:</strong> ' + escapeHtml(it.fornecedor_obs) + '</span>'
                    : '';
                var userHtml = it.usuario_conferencia
                    ? '<span>por <strong>' + escapeHtml(it.usuario_conferencia) + '</strong></span>'
                    : '';
                var lucroLbl = it.tipo_lucro === 'margemLucro' ? 'Margem' : 'Markup';
                var diffHist = (parseFloat(it.preco_compra) || 0) - (parseFloat(it.preco_compra_anterior) || 0);
                var diffHistHtml = '';
                if (diffHist >= 0.01) {
                    diffHistHtml = ' <span class="pc-diff-up">(+' + fmtMoneyBr(diffHist) + ')</span>';
                } else if (diffHist <= -0.01) {
                    diffHistHtml = ' <span class="pc-diff-down">(-' + fmtMoneyBr(Math.abs(diffHist)) + ')</span>';
                }

                return '<div class="pc-comp-card is-conferido" data-id="' + it.id + '" data-comp-status="conferido">' +
                    '<div class="pc-comp-card-head">' +
                    '<div class="pc-comp-card-title">' +
                    '<span class="pc-comp-id">#' + it.produtos_id + '</span>' +
                    linkHtml + catHtml + varBadge +
                    '</div>' +
                    '<div class="pc-comp-meta-right">' +
                    '<span class="pc-comp-badge-ok"><i class="bx bx-check"></i> Conferido</span>' +
                    '<span>' + escapeHtml(it.conferido_em_fmt || it.created_at_fmt || '') + '</span>' +
                    userHtml +
                    '</div>' +
                    '</div>' +
                    '<div class="pc-comp-history-grid">' +
                    '<span class="pc-comp-history-item"><strong>Comprada:</strong> ' + it.quantidade_comprada + ' un.</span>' +
                    '<span class="pc-comp-history-item"><strong>Estoque:</strong> ' + it.estoque_anterior + ' &rarr; ' + it.estoque_novo_calc + ' un.</span>' +
                    '<span class="pc-comp-history-item"><strong>Custo:</strong> ' + fmtMoneyBr(it.preco_compra) + diffHistHtml + '</span>' +
                    '<span class="pc-comp-history-item"><strong>' + lucroLbl + ':</strong> ' + escapeHtml(it.lucro_percent_fmt) + '%</span>' +
                    '<span class="pc-comp-history-item"><strong>Venda:</strong> ' + fmtMoneyBr(it.preco_venda) + '</span>' +
                    obsHtml +
                    '</div>' +
                    '</div>';
            }

            var temVar = parseInt(it.tem_variacoes, 10) === 1;
            var estProdBase = parseInt(it.produto_estoque_base, 10) || 0;
            var custoProdBase = parseFloat(it.produto_preco_compra_base) || 0;
            var isNovaVar = (parseInt(it.variacao_id, 10) <= 0 && Boolean(it.nova_variacao_nome));
            var descOrigVal = String(it.descricao || '');
            var novaDescVal = String(it.nova_descricao || '').trim();
            var hasNovaDesc = (novaDescVal !== '' && novaDescVal !== descOrigVal.trim());
            var descExibida = hasNovaDesc ? novaDescVal : descOrigVal;
            var descExibEsc = escapeHtml(descExibida);

            var catOrigVal = String(it.categoria || '').trim();
            var novaCatRaw = String(it.nova_categoria || '').trim();
            var catExibida = novaCatRaw === '__sem_categoria__' ? '' : (novaCatRaw !== '' ? novaCatRaw : catOrigVal);
            var hasNovaCat = (catExibida !== catOrigVal);
            var catPendHtml = '<span class="pc-cat-chip" style="' + (catExibida ? '' : 'display:none;') + '">' + escapeHtml(catExibida) + '</span>';

            var codOrigVal = String(it.codDeBarra || '').trim();
            var novoCodRaw = String(it.novo_cod_barra || '').trim();
            var codExibido = novoCodRaw === '__limpar__' ? '' : (novoCodRaw !== '' ? novoCodRaw : codOrigVal);
            var hasNovoCod = (codExibido !== codOrigVal);

            var hasDadosEdit = (hasNovaDesc || hasNovaCat || hasNovoCod);
            var catOptsHtml = '<option value=""' + (catExibida === '' ? ' selected' : '') + '>Sem categoria</option>';
            var catOrigFound = (catOrigVal === '');
            var catExibFound = (catExibida === '');
            for (var ci = 0; ci < categoriasLista.length; ci++) {
                var cItem = String(categoriasLista[ci] || '');
                if (cItem === catOrigVal) catOrigFound = true;
                if (cItem === catExibida) catExibFound = true;
                catOptsHtml += '<option value="' + escapeHtml(cItem) + '"' + (cItem === catExibida ? ' selected' : '') + '>' + escapeHtml(cItem) + '</option>';
            }
            if (catOrigVal !== '' && !catOrigFound) {
                catOptsHtml += '<option value="' + escapeHtml(catOrigVal) + '"' + (catOrigVal === catExibida ? ' selected' : '') + '>' + escapeHtml(catOrigVal) + '</option>';
                if (catOrigVal === catExibida) catExibFound = true;
            }
            if (catExibida !== '' && !catExibFound) {
                catOptsHtml += '<option value="' + escapeHtml(catExibida) + '" selected>' + escapeHtml(catExibida) + '</option>';
            }

            var linkPendHtml = PODE_EDITAR
                ? '<a href="<?= site_url('produtos/editar/') ?>' + it.produtos_id + '?return_to=pedido_compra" class="pc-prod-link" title="' + descExibEsc + '">' + descExibEsc + '</a>'
                : '<span class="pc-prod-link" title="' + descExibEsc + '">' + descExibEsc + '</span>';
            var badgeDescHtml = '<span class="pc-comp-desc-badge" style="' + (hasDadosEdit ? '' : 'display:none;') + '">Editado</span>';
            var btnEditDescHtml = PODE_EDITAR
                ? '<button type="button" class="btn-pc-comp-edit-desc" title="Editar descrição, categoria ou código de barras"><i class="bx bx-pencil"></i><span>Editar dados</span></button>'
                : '';
            var descEditRowHtml = PODE_EDITAR
                ? '<div class="pc-comp-desc-edit-row" style="' + (hasDadosEdit ? '' : 'display:none;') + '">' +
                    '<div class="pc-comp-edit-field pc-comp-edit-field-desc">' +
                        '<label>Descrição:</label>' +
                        '<input type="text" class="pc-comp-desc-input" maxlength="255" placeholder="Descrição do produto..." value="' + escapeHtml(descExibida) + '" />' +
                    '</div>' +
                    '<div class="pc-comp-edit-field">' +
                        '<label>Categoria:</label>' +
                        '<select class="pc-comp-cat-select">' + catOptsHtml + '</select>' +
                    '</div>' +
                    '<div class="pc-comp-edit-field">' +
                        '<label>Código de barras:</label>' +
                        '<input type="text" class="pc-comp-codbarra-input" maxlength="70" placeholder="EAN / Código de barras..." value="' + escapeHtml(codExibido) + '" />' +
                    '</div>' +
                    '<button type="button" class="btn-pc-comp-desc-reset" title="Restaurar dados originais"><i class="bx bx-undo"></i></button>' +
                  '</div>'
                : '';

            var optsHtml = '';
            if (temVar) {
                optsHtml = '<option value="">Selecione a marca / variação...</option>';
                for (var i = 0; i < varsList.length; i++) {
                    var v = varsList[i];
                    var selAttr = (parseInt(it.variacao_id, 10) === parseInt(v.id, 10)) ? ' selected' : '';
                    var vEstTxt = parseInt(v.controla_estoque, 10) === 0 ? 'Sempre est.' : ('Est: ' + (parseInt(v.estoque, 10) || 0));
                    optsHtml += '<option value="' + v.id + '"' + selAttr + '>' + escapeHtml(v.nome) + ' (' + vEstTxt + ')</option>';
                }
            } else {
                optsHtml = '<option value=""' + (!isNovaVar ? ' selected' : '') + '>Sem variação</option>';
            }
            optsHtml += '<option value="__nova__"' + (isNovaVar ? ' selected' : '') + '>+ Nova marca / variação...</option>';

            var varAntVal = String(it.variacao_anterior_nome || '').trim() || 'Padrão';
            var preserveHintHtml = (!temVar && estProdBase > 0)
                ? '<div class="pc-comp-var-preserve-hint" style="' + (isNovaVar ? '' : 'display:none;') + '">' +
                    '<i class="bx bx-info-circle"></i>' +
                    '<span>Estoque atual de <strong>' + estProdBase + ' un.</strong> na variação:</span>' +
                    '<input type="text" class="pc-comp-var-anterior-input" maxlength="120" value="' + escapeHtml(varAntVal) + '" placeholder="Padrão" />' +
                  '</div>'
                : '';
            var varRowHtml = '<div class="pc-comp-var-select-wrap">' +
                '<label>Marca:</label>' +
                '<select class="pc-comp-card-var">' + optsHtml + '</select>' +
                '<input type="text" class="pc-comp-nova-var-input" maxlength="120" placeholder="Nome da nova marca..." value="' + escapeHtml(it.nova_variacao_nome || '') + '" style="' + (isNovaVar ? '' : 'display:none;') + '" />' +
                preserveHintHtml +
                '</div>';

            var diffVal = (parseFloat(it.preco_compra) || 0) - (parseFloat(it.preco_compra_ref) || 0);
            var diffHtml = '';
            if (diffVal >= 0.01) {
                diffHtml = '<span class="pc-diff-up">▲ +' + fmtMoneyBr(diffVal) + ' vs atual</span>';
            } else if (diffVal <= -0.01) {
                diffHtml = '<span class="pc-diff-down">▼ -' + fmtMoneyBr(Math.abs(diffVal)) + ' vs atual</span>';
            }
            var vendaWarn = (parseFloat(it.preco_venda) > 0 && parseFloat(it.preco_compra) > parseFloat(it.preco_venda))
                ? '<span class="pc-comp-venda-warn">Abaixo do custo!</span>'
                : '';

            var btnExtraVar = '<button type="button" class="btn-pc-comp-extra-var" title="Adicionar outra variação deste mesmo produto"><i class="bx bx-plus"></i> Outra variação</button>';
            var btnConfirm = PODE_EDITAR
                ? '<button type="button" class="btn-pc-comp-confirmar"><i class="bx bx-check-circle"></i> Confirmar Entrada</button>'
                : '';

            return '<div class="pc-comp-card" data-id="' + it.id + '" data-produto="' + it.produtos_id + '" data-comp-status="pendente" data-tem-variacoes="' + (temVar ? '1' : '0') + '" data-desc-orig="' + escapeHtml(descOrigVal).replace(/"/g, '&quot;') + '" data-cat-orig="' + escapeHtml(catOrigVal).replace(/"/g, '&quot;') + '" data-cod-orig="' + escapeHtml(codOrigVal).replace(/"/g, '&quot;') + '" data-est-prod="' + estProdBase + '" data-custo-prod="' + fmtMoneyDot(custoProdBase) + '" data-est-atual="' + it.estoque_atual + '" data-estoque-manual="' + (it.estoque_manual ? '1' : '0') + '" data-custo-ref="' + fmtMoneyDot(it.preco_compra_ref) + '"' + varsAttr + '>' +
                '<div class="pc-comp-card-head">' +
                '<div class="pc-comp-card-title">' +
                '<span class="pc-comp-id">#' + it.produtos_id + '</span>' +
                linkPendHtml + catPendHtml + badgeDescHtml + btnEditDescHtml +
                '</div>' +
                '<div class="pc-comp-meta-right">' +
                '<span>Comprado em ' + escapeHtml(it.created_at_fmt || '') + '</span>' +
                '</div>' +
                '</div>' +
                descEditRowHtml +
                '<div class="pc-comp-var-row">' +
                varRowHtml +
                '<div class="pc-comp-obs-wrap">' +
                '<label>Fornecedor/Obs.:</label>' +
                '<input type="text" class="pc-comp-obs" maxlength="255" placeholder="NF, fornecedor..." value="' + escapeHtml(it.fornecedor_obs || '') + '" />' +
                '</div>' +
                '</div>' +
                '<div class="pc-comp-grid">' +
                '<div class="pc-comp-field">' +
                '<label>Qtd. Comprada</label>' +
                '<input type="number" class="pc-comp-qtd" min="1" value="' + it.quantidade_comprada + '" />' +
                '<div class="pc-comp-hint">Unidades compradas</div>' +
                '</div>' +
                '<div class="pc-comp-field">' +
                '<label>Est. Atual &rarr; Nova Qtd.</label>' +
                '<div class="pc-comp-estoque-box">' +
                '<span class="pc-comp-est-atual-badge" title="Estoque atual cadastrado">' + it.estoque_atual + '</span>' +
                '<span class="pc-comp-arrow">&rarr;</span>' +
                '<input type="number" class="pc-comp-nova-qtd" min="0" value="' + it.estoque_novo_calc + '" />' +
                '</div>' +
                '<div class="pc-comp-hint">Estoque após confirmar</div>' +
                '</div>' +
                '<div class="pc-comp-field">' +
                '<label>Preço de Custo</label>' +
                '<input type="text" inputmode="numeric" data-allow-zero="1" placeholder="0,00" class="pc-comp-custo" value="' + escapeHtml(fmtMoneyInputPc(it.preco_compra)) + '" />' +
                '<div class="pc-comp-hint pc-comp-cost-diff">' + diffHtml + '</div>' +
                '</div>' +
                '<div class="pc-comp-field pc-comp-field-lucro">' +
                '<label>Lucro %</label>' +
                '<div class="pc-comp-lucro-group">' +
                '<select class="pc-comp-tipo-lucro">' +
                '<option value="markup"' + (it.tipo_lucro === 'markup' ? ' selected' : '') + '>Markup</option>' +
                '<option value="margemLucro"' + (it.tipo_lucro === 'margemLucro' ? ' selected' : '') + '>Margem</option>' +
                '</select>' +
                '<input type="text" class="pc-comp-lucro" value="' + escapeHtml(it.lucro_percent_fmt) + '" />' +
                '</div>' +
                '<div class="pc-comp-hint">Calculado sobre custo/venda</div>' +
                '</div>' +
                '<div class="pc-comp-field pc-comp-field-venda">' +
                '<label>Valor de Venda</label>' +
                '<input type="text" inputmode="numeric" data-allow-zero="1" placeholder="0,00" class="pc-comp-venda" value="' + escapeHtml(fmtMoneyInputPc(it.preco_venda)) + '" />' +
                '<div class="pc-comp-hint pc-comp-venda-hint">' + vendaWarn + '</div>' +
                '</div>' +
                '</div>' +
                '<div class="pc-comp-card-foot">' +
                '<span class="pc-comp-subtotal">Subtotal custo: <strong class="pc-comp-subtotal-val">' + fmtMoneyBr(it.subtotal_custo) + '</strong></span>' +
                '<div class="pc-comp-card-actions">' +
                btnExtraVar +
                '<button type="button" class="btn-pc-comp-remover" title="Cancelar e devolver produto para Reposição"><i class="bx bx-trash-alt"></i> Remover</button>' +
                btnConfirm +
                '</div>' +
                '</div>' +
                '</div>';
        }

        function renderCompradosLista(itens, status, resumo, contadores) {
            if (contadores) {
                atualizarContadoresComprados(contadores);
            }
            var $wrap = $('#pcCompradosListContainer');
            if (!itens || !itens.length) {
                var emptyMsg = status === 'conferido'
                    ? 'Nenhuma entrada conferida registrada ainda.'
                    : 'Nenhuma peça pendente na conferência de compras. Use o menu [⋮] &rarr; Peça Comprada na aba Reposição.';
                $wrap.html('<div class="alert alert-info" style="margin-bottom:0;">' + emptyMsg + '</div>');
            } else {
                var html = [];
                for (var i = 0; i < itens.length; i++) {
                    html.push(montarCardCompradoHtml(itens[i]));
                }
                $wrap.html(html.join(''));
            }

            if (status === 'pendente') {
                $('#pcCompResumoBar').show();
                $('#btnAbrirPdfConferidos, #btnAbrirLimparConferidos').hide();
                recalcularTotalizadorComprados();
            } else {
                pcCompConferidosFiltradosCount = itens ? itens.length : 0;
                $('#pcCompResumoBar').hide();
                $('#btnConfirmarTodosComprados').hide();
                $('#btnAbrirPdfConferidos, #btnAbrirLimparConferidos').show();
            }
        }

        function carregarComprados() {
            if (pcCompXhr && pcCompXhr.readyState !== 4) {
                pcCompXhr.abort();
            }
            var mySeq = ++pcCompRequestSeq;
            pcCompradosDirty = false;
            pcCompXhr = $.ajax({
                url: '<?= site_url('pedido_compra/listar_comprados_json') ?>',
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: {
                    status: pcCompStatusAtual,
                    pesquisa: $.trim($('#pcCompBusca').val()),
                    categoria: $('#pcCompFiltroCat').val(),
                    _: Date.now()
                }
            }).done(function (resp) {
                pcCompXhr = null;
                if (mySeq !== pcCompRequestSeq) return;
                if (resp && resp.result) {
                    renderCompradosLista(resp.itens || [], resp.status || pcCompStatusAtual, resp.resumo, resp.contadores);
                }
            }).fail(function (xhr, status) {
                if (pcCompXhr === xhr) pcCompXhr = null;
                if (status === 'abort' || (xhr && xhr.status === 401)) return;
            });
        }

        $(document).on('click', '#pcCompStatusPills .pc-comp-subpill', function () {
            $('#pcCompStatusPills .pc-comp-subpill').removeClass('active');
            $(this).addClass('active');
            pcCompStatusAtual = $(this).attr('data-comp-status') || 'pendente';
            carregarComprados();
        });

        var debounceCompTimer;
        $('#pcCompBusca').on('input', function () {
            clearTimeout(debounceCompTimer);
            debounceCompTimer = setTimeout(carregarComprados, 250);
        });
        $('#pcCompFiltroCat').on('change', carregarComprados);

        $(document).on('input change', '.pc-comp-qtd', function (e) {
            var $card = $(this).closest('.pc-comp-card');
            var raw = String($(this).val()).trim();
            if (raw === '' && e && e.type === 'input') return;
            var qtd = Math.max(1, parseInt(raw, 10) || 1);
            if (e && e.type === 'change') {
                $(this).val(qtd);
            }
            var estAtual = parseInt($card.attr('data-est-atual'), 10) || 0;
            $card.attr('data-estoque-manual', '0');
            $card.find('.pc-comp-nova-qtd').val(estAtual + qtd);
            recalcularTotalizadorComprados();
            agendarAutoSaveComprado($card);
        });

        $(document).on('input change', '.pc-comp-nova-qtd', function (e) {
            var $card = $(this).closest('.pc-comp-card');
            var raw = String($(this).val()).trim();
            if (raw === '' && e && e.type === 'input') return;
            var novaQtd = Math.max(0, parseInt(raw, 10) || 0);
            if (e && e.type === 'change') {
                $(this).val(novaQtd);
            }
            var estAtual = parseInt($card.attr('data-est-atual'), 10) || 0;
            if (novaQtd > estAtual) {
                $card.find('.pc-comp-qtd').val(novaQtd - estAtual);
                $card.attr('data-estoque-manual', '0');
            } else {
                $card.attr('data-estoque-manual', '1');
            }
            recalcularTotalizadorComprados();
            agendarAutoSaveComprado($card);
        });

        $(document).on('input', '.pc-comp-custo', function () {
            var $card = $(this).closest('.pc-comp-card');
            var custo = parseMoneyPc($(this).val());
            var tipo = $card.find('.pc-comp-tipo-lucro').val() || 'markup';
            var $lucroInp = $card.find('.pc-comp-lucro');
            var vendaAtual = parseMoneyPc($card.find('.pc-comp-venda').val());

            if (custo > 0 && vendaAtual > 0) {
                $lucroInp.val(fmtMoneyDot(calcLucroPc(custo, vendaAtual, tipo)));
            } else {
                $lucroInp.val('0.00');
            }
            syncDiffCustoCard($card);
            recalcularTotalizadorComprados();
            agendarAutoSaveComprado($card);
        });

        $(document).on('change', '.pc-comp-tipo-lucro', function () {
            var $card = $(this).closest('.pc-comp-card');
            var custo = parseMoneyPc($card.find('.pc-comp-custo').val());
            var venda = parseMoneyPc($card.find('.pc-comp-venda').val());
            var tipo = $(this).val() || 'markup';
            if (custo > 0 && venda > 0) {
                $card.find('.pc-comp-lucro').val(fmtMoneyDot(calcLucroPc(custo, venda, tipo)));
            }
            agendarAutoSaveComprado($card);
        });

        $(document).on('input', '.pc-comp-lucro', function () {
            var $card = $(this).closest('.pc-comp-card');
            var custo = parseMoneyPc($card.find('.pc-comp-custo').val());
            var lucro = parseMoneyPc($(this).val());
            var tipo = $card.find('.pc-comp-tipo-lucro').val() || 'markup';
            if (custo > 0 && lucro >= 0) {
                $card.find('.pc-comp-venda').val(fmtMoneyInputPc(calcVendaPc(custo, lucro, tipo)));
            }
            syncDiffCustoCard($card);
            agendarAutoSaveComprado($card);
        });

        $(document).on('input', '.pc-comp-venda', function () {
            var $card = $(this).closest('.pc-comp-card');
            var custo = parseMoneyPc($card.find('.pc-comp-custo').val());
            var venda = parseMoneyPc($(this).val());
            var tipo = $card.find('.pc-comp-tipo-lucro').val() || 'markup';
            $card.find('.pc-comp-lucro').val(fmtMoneyDot(calcLucroPc(custo, venda, tipo)));
            syncDiffCustoCard($card);
            agendarAutoSaveComprado($card);
        });

        $(document).on('input change', '.pc-comp-obs, .pc-comp-nova-var-input, .pc-comp-var-anterior-input', function () {
            agendarAutoSaveComprado($(this).closest('.pc-comp-card'));
        });

        function syncBadgeEditadoCard($card) {
            var descOrig = String($card.attr('data-desc-orig') || '').trim();
            var descVal = $.trim($card.find('.pc-comp-desc-input').val());
            var catOrig = String($card.attr('data-cat-orig') || '').trim();
            var catVal = String($card.find('.pc-comp-cat-select').val() || '').trim();
            var codOrig = String($card.attr('data-cod-orig') || '').trim();
            var codVal = $.trim($card.find('.pc-comp-codbarra-input').val());
            var alterado = (descVal !== '' && descVal !== descOrig) || (catVal !== catOrig) || (codVal !== codOrig);
            if (alterado) {
                $card.find('.pc-comp-desc-badge').show();
            } else {
                $card.find('.pc-comp-desc-badge').hide();
            }
        }

        $(document).on('click', '.btn-pc-comp-edit-desc', function () {
            var $card = $(this).closest('.pc-comp-card');
            var $row = $card.find('.pc-comp-desc-edit-row');
            if ($row.is(':visible')) {
                $row.hide();
            } else {
                $row.css('display', 'grid');
                var $inp = $row.find('.pc-comp-desc-input');
                $inp.focus();
                var len = String($inp.val() || '').length;
                if ($inp[0] && typeof $inp[0].setSelectionRange === 'function') {
                    try { $inp[0].setSelectionRange(len, len); } catch (e) {}
                }
            }
        });

        $(document).on('input', '.pc-comp-desc-input', function () {
            var $card = $(this).closest('.pc-comp-card');
            var descOrig = String($card.attr('data-desc-orig') || '').trim();
            var val = $.trim($(this).val());
            var exib = val || descOrig;
            $card.find('.pc-prod-link').first().text(exib).attr('title', exib);
            syncBadgeEditadoCard($card);
            agendarAutoSaveComprado($card);
        });

        $(document).on('change', '.pc-comp-cat-select', function () {
            var $card = $(this).closest('.pc-comp-card');
            var catVal = String($(this).val() || '').trim();
            var $chip = $card.find('.pc-comp-card-title .pc-cat-chip');
            if (catVal) {
                $chip.text(catVal).show();
            } else {
                $chip.text('').hide();
            }
            syncBadgeEditadoCard($card);
            agendarAutoSaveComprado($card);
        });

        $(document).on('input', '.pc-comp-codbarra-input', function () {
            var $card = $(this).closest('.pc-comp-card');
            syncBadgeEditadoCard($card);
            agendarAutoSaveComprado($card);
        });

        $(document).on('click', '.btn-pc-comp-desc-reset', function () {
            var $card = $(this).closest('.pc-comp-card');
            var descOrig = String($card.attr('data-desc-orig') || '').trim();
            var catOrig = String($card.attr('data-cat-orig') || '').trim();
            var codOrig = String($card.attr('data-cod-orig') || '').trim();
            $card.find('.pc-comp-desc-input').val(descOrig);
            $card.find('.pc-comp-cat-select').val(catOrig);
            $card.find('.pc-comp-codbarra-input').val(codOrig);
            $card.find('.pc-prod-link').first().text(descOrig).attr('title', descOrig);
            var $chip = $card.find('.pc-comp-card-title .pc-cat-chip');
            if (catOrig) {
                $chip.text(catOrig).show();
            } else {
                $chip.text('').hide();
            }
            $card.find('.pc-comp-desc-badge').hide();
            $card.find('.pc-comp-desc-edit-row').hide();
            agendarAutoSaveComprado($card);
        });

        $(document).on('change', '.pc-comp-card-var', function () {
            var $card = $(this).closest('.pc-comp-card');
            var temVar = $card.attr('data-tem-variacoes') === '1';
            var estProdBase = parseInt($card.attr('data-est-prod'), 10) || 0;
            var custoProdBase = parseFloat($card.attr('data-custo-prod')) || 0;
            var val = $(this).val();
            var qtd = Math.max(1, parseInt($card.find('.pc-comp-qtd').val(), 10) || 1);
            var estAtual = 0;

            if (val === '__nova__') {
                $card.find('.pc-comp-nova-var-input').show().focus();
                if (!temVar && estProdBase > 0) {
                    $card.find('.pc-comp-var-preserve-hint').css('display', 'inline-flex');
                }
            } else {
                $card.find('.pc-comp-nova-var-input').hide();
                $card.find('.pc-comp-var-preserve-hint').hide();
                var vid = parseInt(val, 10) || 0;
                if (!temVar && vid <= 0) {
                    estAtual = estProdBase;
                    $card.attr('data-custo-ref', fmtMoneyDot(custoProdBase));
                } else if (vid > 0 && $card.attr('data-variacoes')) {
                    try {
                        var vars = JSON.parse($card.attr('data-variacoes')) || [];
                        for (var i = 0; i < vars.length; i++) {
                            if (parseInt(vars[i].id, 10) === vid) {
                                estAtual = parseInt(vars[i].controla_estoque, 10) === 0 ? 0 : (parseInt(vars[i].estoque, 10) || 0);
                                if (vars[i].precoCompra !== null && typeof vars[i].precoCompra !== 'undefined') {
                                    $card.attr('data-custo-ref', fmtMoneyDot(vars[i].precoCompra));
                                }
                                break;
                            }
                        }
                    } catch (err) {}
                }
            }

            $card.attr('data-est-atual', estAtual);
            $card.attr('data-estoque-manual', '0');
            $card.find('.pc-comp-est-atual-badge').text(estAtual);
            $card.find('.pc-comp-nova-qtd').val(estAtual + qtd);
            syncDiffCustoCard($card);
            agendarAutoSaveComprado($card);
        });

        $(document).on('click', '.btn-pc-comp-extra-var', function () {
            var $card = $(this).closest('.pc-comp-card');
            var pid = parseInt($card.attr('data-produto'), 10) || 0;
            if (pid <= 0) return;
            var temVar = parseInt($card.attr('data-tem-variacoes'), 10) === 1 ? 1 : 0;
            var nome = $card.find('.pc-prod-link').first().text().trim();
            var vars = [];
            if ($card.attr('data-variacoes')) {
                try {
                    vars = JSON.parse($card.attr('data-variacoes')) || [];
                } catch (err) {
                    vars = [];
                }
            }
            abrirModalMarcarComprado({
                id: pid,
                nome: nome,
                temVariacoes: temVar,
                variacoes: vars,
                qtd: 1,
                precoCompra: $card.attr('data-custo-ref') || '0.00'
            });
            if (!temVar) {
                $('#pcCompVariacaoSelect').val('__nova__').trigger('change');
                setTimeout(function () { $('#pcCompNovaVarNome').focus(); }, 180);
            }
        });

        $(document).on('click', '.btn-pc-comp-confirmar', function () {
            var $btn = $(this);
            if ($btn.prop('disabled')) return;
            var $card = $btn.closest('.pc-comp-card');
            var payload = coletarDadosCardComprado($card);
            var varSel = payload._var_sel;
            delete payload._var_sel;

            if (varSel === '__nova__' && !payload.nova_variacao_nome) {
                showPcToast('Informe o nome da nova marca/variação antes de confirmar.', 'warning');
                $card.find('.pc-comp-nova-var-input').focus();
                return;
            }
            if ($card.attr('data-tem-variacoes') === '1' && payload.variacao_id <= 0 && !payload.nova_variacao_nome) {
                showPcToast('Selecione a marca/variação ou informe uma nova antes de confirmar.', 'warning');
                return;
            }

            var pid = parseInt($card.attr('data-produto'), 10) || 0;
            var eraSemVar = $card.attr('data-tem-variacoes') !== '1';
            var temIrmao = $('#pcCompradosListContainer .pc-comp-card[data-produto="' + pid + '"]').length > 1;

            clearTimeout(pcCompAutoSaveTimers[payload.id]);
            $btn.prop('disabled', true);

            $.post('<?= site_url('pedido_compra/confirmar_comprado') ?>', payload, null, 'json').done(function (resp) {
                if (resp && resp.result) {
                    if (resp.contadores) {
                        atualizarContadores(resp.contadores);
                    }
                    if (resp.comprados_contadores) {
                        atualizarContadoresComprados(resp.comprados_contadores);
                    }
                    var converteuVar = eraSemVar && parseInt(resp.produto_tem_variacoes, 10) === 1;
                    var mudouDados = Boolean(resp.descricao_atualizada) || parseInt(resp.dados_produto_atualizados, 10) === 1;
                    $card.remove();
                    if (!$('#pcCompradosListContainer .pc-comp-card').length) {
                        renderCompradosLista([], pcCompStatusAtual, null, resp.comprados_contadores);
                    } else if (temIrmao && (converteuVar || mudouDados)) {
                        carregarComprados();
                    } else {
                        recalcularTotalizadorComprados();
                    }
                    pcPrioridadesDirty = true;
                    showPcToast(resp.message || 'Entrada confirmada!', 'success');
                } else {
                    $btn.prop('disabled', false);
                    showPcToast((resp && resp.message) || 'Não foi possível confirmar entrada.', 'error');
                }
            }).fail(function (xhr) {
                $btn.prop('disabled', false);
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação ao confirmar entrada.';
                showPcToast(msg, 'error');
            });
        });

        $('#btnConfirmarTodosComprados').on('click', function () {
            var $cards = $('#pcCompradosListContainer .pc-comp-card[data-comp-status="pendente"]');
            if (!$cards.length) return;

            var itensPayload = [];
            var erroVarMsg = '';
            $cards.each(function () {
                var $c = $(this);
                var dados = coletarDadosCardComprado($c);
                var varSel = dados._var_sel;
                delete dados._var_sel;
                if (varSel === '__nova__' && !dados.nova_variacao_nome) {
                    erroVarMsg = 'Há item com nova marca/variação sem nome preenchido. Informe o nome antes de confirmar todos.';
                    return false;
                }
                if ($c.attr('data-tem-variacoes') === '1' && dados.variacao_id <= 0 && !dados.nova_variacao_nome) {
                    erroVarMsg = 'Há item com marca/variação não selecionada. Selecione antes de confirmar todos.';
                    return false;
                }
                itensPayload.push(dados);
            });

            if (erroVarMsg) {
                showPcToast(erroVarMsg, 'warning');
                return;
            }

            Swal.fire({
                title: 'Confirmar todas as entradas?',
                text: 'Isso dará entrada no estoque e atualizará custos/preços de ' + itensPayload.length + ' item(ns) pendente(s).',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#16a34a',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Sim, confirmar todos',
                cancelButtonText: 'Cancelar'
            }).then(function (result) {
                if (!result.isConfirmed) return;
                var $btnAll = $('#btnConfirmarTodosComprados').prop('disabled', true);
                $.post('<?= site_url('pedido_compra/confirmar_todos_comprados') ?>', {
                    itens: JSON.stringify(itensPayload),
                    pc_pesquisa: $.trim($('#pcBuscaProd').val()),
                    pc_categoria: $('#pcFiltroCat').val(),
                    pc_bandeira: bandeiraAtiva,
                    pc_ordem: $('#pcFiltroOrdem').val(),
                    pc_inativos: $('#pcToggleInativos').is(':checked') ? 1 : 0
                }, null, 'json').done(function (resp) {
                    if (resp && resp.contadores) {
                        atualizarContadores(resp.contadores);
                    }
                    if (resp && resp.comprados_contadores) {
                        atualizarContadoresComprados(resp.comprados_contadores);
                    }
                    if (resp && resp.result) {
                        pcPrioridadesDirty = true;
                        carregarComprados();
                        showPcToast(resp.message || 'Entradas confirmadas!', 'success');
                    } else {
                        showPcToast((resp && resp.message) || 'Não foi possível confirmar os itens.', 'error');
                    }
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação ao confirmar em lote.';
                    showPcToast(msg, 'error');
                }).always(function () {
                    $btnAll.prop('disabled', false);
                });
            });
        });

        $(document).on('click', '.btn-pc-comp-remover', function () {
            var $btn = $(this);
            var $card = $btn.closest('.pc-comp-card');
            var id = parseInt($card.attr('data-id'), 10) || 0;
            if (id <= 0) return;

            Swal.fire({
                title: 'Remover de Comprados?',
                text: 'A peça será cancelada da conferência e retornará para a lista de Reposição.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Remover',
                cancelButtonText: 'Voltar'
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $btn.prop('disabled', true);
                $.post('<?= site_url('pedido_compra/remover_comprado') ?>', {
                    id: id,
                    pc_pesquisa: $.trim($('#pcBuscaProd').val()),
                    pc_categoria: $('#pcFiltroCat').val(),
                    pc_bandeira: bandeiraAtiva,
                    pc_ordem: $('#pcFiltroOrdem').val(),
                    pc_inativos: $('#pcToggleInativos').is(':checked') ? 1 : 0
                }, null, 'json').done(function (resp) {
                    if (resp && resp.result) {
                        if (resp.contadores) {
                            atualizarContadores(resp.contadores);
                        }
                        if (resp.comprados_contadores) {
                            atualizarContadoresComprados(resp.comprados_contadores);
                        }
                        $card.remove();
                        if (!$('#pcCompradosListContainer .pc-comp-card').length) {
                            renderCompradosLista([], pcCompStatusAtual, null, resp.comprados_contadores);
                        } else {
                            recalcularTotalizadorComprados();
                        }
                        pcPrioridadesDirty = true;
                        showPcToast(resp.message || 'Item removido de Comprados!', 'success');
                    } else {
                        $btn.prop('disabled', false);
                        showPcToast((resp && resp.message) || 'Não foi possível remover o item.', 'error');
                    }
                }).fail(function () {
                    $btn.prop('disabled', false);
                    showPcToast('Erro de comunicação ao remover.', 'error');
                });
            });
        });

        /* ── PDF Personalizável & Limpeza de Peças Conferidas ── */
        $('#modal-pdf-conferidos-pc, #modal-limpar-conferidos-pc').appendTo('body');

        $('#modal-arquivar-pc, #modal-marcar-comprado-pc, #modal-pdf-conferidos-pc, #modal-limpar-conferidos-pc').on('show show.bs.modal shown shown.bs.modal', function () {
            $('html, body').addClass('pc-modal-open');
        }).on('hide hide.bs.modal hidden hidden.bs.modal', function () {
            setTimeout(function () {
                if (!$('.modal.in').length) {
                    $('html, body').removeClass('pc-modal-open');
                }
            }, 30);
        });

        var pcPdfConfReqSeq = 0;
        var pcPdfConfItensTotal = 0;

        function aplicarPresetPdfConferidos(preset) {
            $('#pcPdfConfPresets .pc-pdf-preset-btn').removeClass('active');
            $('#pcPdfConfPresets .pc-pdf-preset-btn[data-preset="' + preset + '"]').addClass('active');

            var presetsMap = {
                cliente: {
                    titulo: 'Lista de Peças Recebidas',
                    cols: ['marca', 'quantidade', 'venda', 'subtotal_venda'],
                    totais: true,
                    filtros: false
                },
                simples: {
                    titulo: 'Peças Recebidas',
                    cols: ['marca', 'quantidade', 'data'],
                    totais: true,
                    filtros: false
                },
                completo: {
                    titulo: 'Relatório de Peças Conferidas',
                    cols: ['codigo', 'categoria', 'marca', 'quantidade', 'estoque', 'custo', 'subtotal_custo', 'lucro', 'venda', 'fornecedor', 'data', 'usuario'],
                    totais: true,
                    filtros: true
                }
            };

            var cfg = presetsMap[preset] || presetsMap.completo;
            $('#pcPdfConfTitulo').val(cfg.titulo);
            $('.pc-pdf-col-opt').each(function () {
                var val = $(this).val();
                $(this).prop('checked', cfg.cols.indexOf(val) !== -1);
            });
            $('#pcPdfConfMostrarTotais').prop('checked', Boolean(cfg.totais));
            $('#pcPdfConfMostrarFiltros').prop('checked', Boolean(cfg.filtros));
        }

        function atualizarContadorItensPdfConf() {
            var total = $('#pcPdfConfItensList .pc-pdf-item-chk').length;
            var marcados = $('#pcPdfConfItensList .pc-pdf-item-chk:checked').length;
            pcPdfConfItensTotal = total;
            $('#pcPdfConfItensCount').text(marcados + ' de ' + total);
        }

        function carregarItensPdfConferidosModal() {
            var mySeq = ++pcPdfConfReqSeq;
            var $list = $('#pcPdfConfItensList').html('<div style="padding:12px; text-align:center; font-size:12px; opacity:0.75;"><i class="bx bx-loader-alt bx-spin"></i> Carregando peças conferidas...</div>');

            $.getJSON('<?= site_url('pedido_compra/listar_comprados_json') ?>', {
                status: 'conferido',
                pesquisa: $.trim($('#pcPdfConfBusca').val()),
                categoria: $('#pcPdfConfCategoria').val(),
                fornecedor: $.trim($('#pcPdfConfFornecedor').val()),
                data_inicio: $('#pcPdfConfDataIni').val(),
                data_fim: $('#pcPdfConfDataFim').val(),
                ordem: $('#pcPdfConfOrdem').val(),
                limit: 0,
                _: Date.now()
            }).done(function (resp) {
                if (mySeq !== pcPdfConfReqSeq) return;
                if (!resp || !resp.result || !Array.isArray(resp.itens) || !resp.itens.length) {
                    $list.html('<div style="padding:12px; text-align:center; font-size:12px; opacity:0.75;">Nenhuma peça conferida encontrada para estes filtros.</div>');
                    atualizarContadorItensPdfConf();
                    return;
                }

                var rows = [];
                $.each(resp.itens, function (_, it) {
                    var metaPartes = [];
                    if (it.variacao_nome) metaPartes.push('Marca: ' + escapeHtml(it.variacao_nome));
                    metaPartes.push('Qtd: ' + (parseInt(it.quantidade_comprada, 10) || 1));
                    metaPartes.push('Venda: ' + fmtMoneyBr(it.preco_venda));
                    if (it.fornecedor_obs) metaPartes.push('Forn/Obs: ' + escapeHtml(it.fornecedor_obs));
                    if (it.conferido_em_fmt) metaPartes.push(escapeHtml(it.conferido_em_fmt));

                    rows.push(
                        '<label class="pc-pdf-item-row">' +
                        '<input type="checkbox" class="pc-pdf-item-chk" value="' + it.id + '" checked />' +
                        '<div class="pc-pdf-item-info">' +
                        '<div class="pc-pdf-item-title">#' + it.produtos_id + ' — ' + escapeHtml(it.descricao) + '</div>' +
                        '<div class="pc-pdf-item-sub">' + metaPartes.join(' • ') + '</div>' +
                        '</div>' +
                        '</label>'
                    );
                });
                $list.html(rows.join(''));
                atualizarContadorItensPdfConf();
            }).fail(function () {
                if (mySeq !== pcPdfConfReqSeq) return;
                $list.html('<div style="padding:12px; text-align:center; font-size:12px; color:#dc2626;">Erro ao carregar lista de peças conferidas.</div>');
                atualizarContadorItensPdfConf();
            });
        }

        function formatIsoDate(d) {
            var yyyy = d.getFullYear();
            var mm = ('0' + (d.getMonth() + 1)).slice(-2);
            var dd = ('0' + d.getDate()).slice(-2);
            return yyyy + '-' + mm + '-' + dd;
        }

        $('#btnAbrirPdfConferidos').on('click', function () {
            $('#pcPdfConfBusca').val($.trim($('#pcCompBusca').val()));
            $('#pcPdfConfCategoria').val($('#pcCompFiltroCat').val());
            $('#pcPdfConfFornecedor').val('');
            $('#pcPdfConfOrdem').val('conferido_desc');
            $('#pcPdfConfDataIni').val('');
            $('#pcPdfConfDataFim').val('');
            $('.pc-pdf-quick-btn').removeClass('active');
            $('.pc-pdf-quick-btn[data-periodo="tudo"]').addClass('active');
            $('#modal-pdf-conferidos-pc').modal('show');
            carregarItensPdfConferidosModal();
        });

        $(document).on('click', '#pcPdfConfPresets .pc-pdf-preset-btn', function () {
            aplicarPresetPdfConferidos($(this).attr('data-preset'));
        });

        $(document).on('click', '.pc-pdf-quick-btn', function () {
            var periodo = $(this).attr('data-periodo');
            $('.pc-pdf-quick-btn').removeClass('active');
            $(this).addClass('active');
            var hoje = new Date();
            if (periodo === 'hoje') {
                var hStr = formatIsoDate(hoje);
                $('#pcPdfConfDataIni').val(hStr);
                $('#pcPdfConfDataFim').val(hStr);
            } else if (periodo === '7d') {
                var d7 = new Date();
                d7.setDate(hoje.getDate() - 6);
                $('#pcPdfConfDataIni').val(formatIsoDate(d7));
                $('#pcPdfConfDataFim').val(formatIsoDate(hoje));
            } else if (periodo === '30d') {
                var d30 = new Date();
                d30.setDate(hoje.getDate() - 29);
                $('#pcPdfConfDataIni').val(formatIsoDate(d30));
                $('#pcPdfConfDataFim').val(formatIsoDate(hoje));
            } else {
                $('#pcPdfConfDataIni').val('');
                $('#pcPdfConfDataFim').val('');
            }
            carregarItensPdfConferidosModal();
        });

        var debouncePdfConfTimer;
        $('#pcPdfConfBusca, #pcPdfConfFornecedor').on('input', function () {
            clearTimeout(debouncePdfConfTimer);
            debouncePdfConfTimer = setTimeout(carregarItensPdfConferidosModal, 260);
        });
        $('#pcPdfConfCategoria, #pcPdfConfOrdem, #pcPdfConfDataIni, #pcPdfConfDataFim').on('change', function () {
            if (this.id === 'pcPdfConfDataIni' || this.id === 'pcPdfConfDataFim') {
                $('.pc-pdf-quick-btn').removeClass('active');
            }
            carregarItensPdfConferidosModal();
        });

        $(document).on('change', '#pcPdfConfItensList .pc-pdf-item-chk', atualizarContadorItensPdfConf);
        $('#btnPcPdfMarcarTodas').on('click', function () {
            $('#pcPdfConfItensList .pc-pdf-item-chk').prop('checked', true);
            atualizarContadorItensPdfConf();
        });
        $('#btnPcPdfDesmarcarTodas').on('click', function () {
            $('#pcPdfConfItensList .pc-pdf-item-chk').prop('checked', false);
            atualizarContadorItensPdfConf();
        });

        $('#formPdfConferidosPc').on('submit', function (e) {
            e.preventDefault();
            var $chks = $('#pcPdfConfItensList .pc-pdf-item-chk');
            var $marcados = $('#pcPdfConfItensList .pc-pdf-item-chk:checked');
            if (!$chks.length) {
                showPcToast('Nenhuma peça conferida encontrada para imprimir.', 'warning');
                return;
            }
            if (!$marcados.length) {
                showPcToast('Selecione pelo menos uma peça para gerar o PDF.', 'warning');
                return;
            }

            var cols = [];
            $('.pc-pdf-col-opt:checked').each(function () {
                cols.push($(this).val());
            });

            var params = {
                titulo: $.trim($('#pcPdfConfTitulo').val()) || 'Lista de Peças Conferidas',
                subtitulo: $.trim($('#pcPdfConfSubtitulo').val()),
                pesquisa: $.trim($('#pcPdfConfBusca').val()),
                categoria: $('#pcPdfConfCategoria').val(),
                fornecedor: $.trim($('#pcPdfConfFornecedor').val()),
                data_inicio: $('#pcPdfConfDataIni').val(),
                data_fim: $('#pcPdfConfDataFim').val(),
                ordem: $('#pcPdfConfOrdem').val(),
                orientacao: $('#pcPdfConfOrientacao').val() || 'auto',
                mostrar_totais: $('#pcPdfConfMostrarTotais').is(':checked') ? 1 : 0,
                mostrar_filtros: $('#pcPdfConfMostrarFiltros').is(':checked') ? 1 : 0,
                cols: cols.join(',')
            };

            if ($marcados.length < $chks.length) {
                var idsSel = [];
                $marcados.each(function () {
                    idsSel.push($(this).val());
                });
                params.selecao_parcial = 1;
                params.ids = idsSel.join(',');
            }

            window.open('<?= site_url('pedido_compra/gerar_pdf_conferidos') ?>?' + $.param(params), '_blank');
        });

        function syncModalLimparConferidosUi() {
            var escopo = $('input[name="pcLimparEscopo"]:checked').val() || 'todos';
            $('#modal-limpar-conferidos-pc .pc-arq-option').removeClass('is-selected');
            $('#modal-limpar-conferidos-pc .pc-arq-option[data-limpar-card="' + escopo + '"]').addClass('is-selected');
            if (escopo === 'anteriores') {
                $('#pcLimparDiasBox').slideDown(130);
            } else {
                $('#pcLimparDiasBox').slideUp(100);
            }
            var dias = Math.max(1, parseInt($('#pcLimparDiasInput').val(), 10) || 30);
            $('.pc-limpar-quick-btn').removeClass('active');
            $('.pc-limpar-quick-btn[data-dias="' + dias + '"]').addClass('active');
        }

        $(document).on('change', 'input[name="pcLimparEscopo"]', syncModalLimparConferidosUi);
        $('#pcLimparDiasInput').on('input change', syncModalLimparConferidosUi);
        $(document).on('click', '.pc-limpar-quick-btn', function () {
            var d = parseInt($(this).attr('data-dias'), 10) || 30;
            $('#pcLimparDiasInput').val(d);
            $('input[name="pcLimparEscopo"][value="anteriores"]').prop('checked', true);
            syncModalLimparConferidosUi();
        });

        $('#btnAbrirLimparConferidos').on('click', function () {
            if (pcCompConferidosTotal <= 0) {
                showPcToast('Não há registros na aba Conferidos para limpar.', 'info');
                return;
            }
            $('#pcLimparQtdTodos').text(pcCompConferidosTotal);
            var temFiltroAtivo = Boolean($.trim($('#pcCompBusca').val()) || $('#pcCompFiltroCat').val());
            if (temFiltroAtivo) {
                $('#pcLimparQtdFiltrados').text(pcCompConferidosFiltradosCount);
                $('#pcLimparCardFiltrados').show();
            } else {
                $('#pcLimparCardFiltrados').hide();
            }
            $('input[name="pcLimparEscopo"][value="todos"]').prop('checked', true);
            syncModalLimparConferidosUi();
            $('#modal-limpar-conferidos-pc').modal('show');
        });

        $('#formLimparConferidosPc').on('submit', function (e) {
            e.preventDefault();
            var $btn = $('#btnConfirmarLimparConferidos');
            if ($btn.prop('disabled')) return;

            var escopo = $('input[name="pcLimparEscopo"]:checked').val() || 'todos';
            var dias = Math.max(1, parseInt($('#pcLimparDiasInput').val(), 10) || 30);

            $btn.prop('disabled', true);
            $.post('<?= site_url('pedido_compra/limpar_comprados_conferidos') ?>', {
                escopo: escopo,
                pesquisa: $.trim($('#pcCompBusca').val()),
                categoria: $('#pcCompFiltroCat').val(),
                dias: dias
            }, null, 'json').done(function (resp) {
                if (resp && resp.result) {
                    $('#modal-limpar-conferidos-pc').modal('hide');
                    if (resp.comprados_contadores) {
                        atualizarContadoresComprados(resp.comprados_contadores);
                    }
                    carregarComprados();
                    showPcToast(resp.message || 'Registros conferidos removidos!', resp.removidos > 0 ? 'success' : 'info');
                } else {
                    showPcToast((resp && resp.message) || 'Não foi possível limpar os conferidos.', 'error');
                }
            }).fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação ao limpar conferidos.';
                showPcToast(msg, 'error');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        if ($('#tabComprados').hasClass('active')) {
            carregarComprados();
        }

        /* ── Aba 2: Pedidos de Peças e Produtos (Up/Down Votes com FLIP Suave e Cursor Travado) ── */
        var pcTopSpacerCollapseTimer = null;

        function resetarEspacadoresPedidos(suave) {
            var topSp = document.getElementById('pcPedidosTopSpacer');
            if (topSp && parseFloat(topSp.style.height || '0') > 0) {
                if (suave) {
                    topSp.style.transition = 'height 260ms cubic-bezier(0.22, 1, 0.36, 1)';
                } else {
                    topSp.style.transition = 'none';
                }
                topSp.style.height = '0px';
            }
        }

        function renderPedidosLista(itens, totalGeral, focusId, anchorScreenTop) {
            if (typeof totalGeral !== 'undefined') {
                $('#pcCountPedidosTab').text(totalGeral);
            }
            var $wrap = $('#pcPedidosListContainer');
            var wrapEl = $wrap[0];
            if (!itens || !itens.length) {
                if (wrapEl) wrapEl.style.paddingBottom = '';
                $wrap.html('<div class="alert alert-info" style="margin-bottom:0;">Nenhum pedido de cliente encontrado.</div>');
                return;
            }

            var focusTarget = parseInt(focusId, 10) || 0;
            var oldTops = {};
            if (wrapEl) {
                var prevRows = wrapEl.querySelectorAll('.pc-pedido-row[data-id]');
                for (var p = 0; p < prevRows.length; p++) {
                    var pid = prevRows[p].getAttribute('data-id');
                    if (pid) {
                        oldTops[pid] = prevRows[p].getBoundingClientRect().top;
                    }
                }
            }

            var prevTopSp = document.getElementById('pcPedidosTopSpacer');
            var prevTopSpacerH = prevTopSp ? (parseFloat(prevTopSp.style.height || '0') || 0) : 0;

            var rowsHtml = ['<div id="pcPedidosTopSpacer" style="height:' + (focusTarget > 0 ? prevTopSpacerH : 0) + 'px;flex-shrink:0;pointer-events:none;"></div>'];
            $.each(itens, function (_, ped) {
                var catChip = ped.categoria ? '<span class="pc-cat-chip">' + escapeHtml(ped.categoria) + '</span>' : '';
                var cadBtn = PODE_ADD
                    ? '<a href="' + ped.url_cadastrar + '" class="btn-pc-cadastrar" title="Cadastrar em Produtos"><i class="bx bx-plus-circle"></i> Cadastrar</a>'
                    : '';
                var focusCls = (focusTarget > 0 && parseInt(ped.id, 10) === focusTarget) ? ' pc-pedido-focus' : '';

                rowsHtml.push(
                    '<div class="pc-pedido-row' + focusCls + '" data-id="' + ped.id + '">' +
                    '<div class="pc-pedido-main">' +
                    '<div class="pc-vote-box">' +
                    '<button type="button" class="btn-pc-vote up" data-id="' + ped.id + '" data-dir="up" title="Mais pedidos"><i class="bx bxs-up-arrow"></i></button>' +
                    '<span class="pc-vote-num">' + ped.votos + '</span>' +
                    '<button type="button" class="btn-pc-vote down" data-id="' + ped.id + '" data-dir="down" title="Menos pedidos"><i class="bx bxs-down-arrow"></i></button>' +
                    '</div>' +
                    '<div class="pc-pedido-info">' +
                    '<span class="pc-pedido-desc">' + escapeHtml(ped.descricao) + '</span>' +
                    '<div class="pc-pedido-meta">' + catChip + '</div>' +
                    '</div>' +
                    '</div>' +
                    '<div class="pc-pedido-actions">' +
                    '<div class="pc-qtd-stepper" title="Quantidade desejada">' +
                    '<button type="button" class="btn-ped-qtd-menos" data-id="' + ped.id + '">-</button>' +
                    '<input type="number" class="pc-qtd-input" data-id="' + ped.id + '" min="1" value="' + ped.quantidade + '" />' +
                    '<button type="button" class="btn-ped-qtd-mais" data-id="' + ped.id + '">+</button>' +
                    '</div>' +
                    cadBtn +
                    '<button type="button" class="btn-pc-del-ped" data-id="' + ped.id + '" title="Excluir pedido"><i class="bx bx-trash-alt"></i></button>' +
                    '</div>' +
                    '</div>'
                );
            });
            rowsHtml.push('<div id="pcPedidosBottomSpacer" style="height:0px;flex-shrink:0;pointer-events:none;"></div>');
            $wrap.html(rowsHtml.join(''));

            if (!wrapEl) return;

            var topSpacerEl = document.getElementById('pcPedidosTopSpacer');
            var bottomSpacerEl = document.getElementById('pcPedidosBottomSpacer');

            if (focusTarget > 0) {
                var rowEl = wrapEl.querySelector('.pc-pedido-row[data-id="' + focusTarget + '"]');
                if (rowEl) {
                    var st = window.getComputedStyle(wrapEl);
                    var vh = window.innerHeight || document.documentElement.clientHeight || 800;
                    var isInternalScroll = (st.overflowY === 'auto' || st.overflowY === 'scroll') && wrapEl.clientHeight > 0 && wrapEl.clientHeight < vh;
                    var wrapRect = wrapEl.getBoundingClientRect();

                    if (isInternalScroll) {
                        var targetScreenY = (typeof anchorScreenTop === 'number' && !isNaN(anchorScreenTop))
                            ? Math.max(wrapRect.top, Math.min(wrapRect.bottom - rowEl.offsetHeight, anchorScreenTop))
                            : wrapRect.top;

                        if (topSpacerEl) {
                            topSpacerEl.style.transition = 'none';
                            topSpacerEl.style.height = '0px';
                        }
                        if (bottomSpacerEl) {
                            bottomSpacerEl.style.height = Math.max(8, wrapEl.clientHeight) + 'px';
                        }

                        var rowRect0 = rowEl.getBoundingClientRect();
                        var naturalRelTop = (rowRect0.top - wrapRect.top) + wrapEl.scrollTop;
                        var desiredRelTop = targetScreenY - wrapRect.top;

                        if (naturalRelTop >= desiredRelTop) {
                            wrapEl.scrollTop = naturalRelTop - desiredRelTop;
                        } else {
                            var needTopPad = desiredRelTop - naturalRelTop;
                            if (topSpacerEl) {
                                topSpacerEl.style.height = needTopPad + 'px';
                            }
                            wrapEl.scrollTop = 0;
                        }
                    } else if (typeof anchorScreenTop === 'number' && !isNaN(anchorScreenTop)) {
                        if (bottomSpacerEl) {
                            bottomSpacerEl.style.height = Math.max(8, Math.round(vh * 0.65)) + 'px';
                        }
                        var curRectMob = rowEl.getBoundingClientRect();
                        var diffMob = curRectMob.top - anchorScreenTop;
                        if (Math.abs(diffMob) > 1) {
                            var curWinY = window.pageYOffset || document.documentElement.scrollTop || 0;
                            if (curWinY + diffMob >= 0) {
                                window.scrollTo(0, curWinY + diffMob);
                            } else if (topSpacerEl) {
                                topSpacerEl.style.transition = 'none';
                                topSpacerEl.style.height = Math.abs(curWinY + diffMob) + 'px';
                                window.scrollTo(0, 0);
                            }
                        }
                    }

                    // Animação FLIP suave nos cards que trocaram de posição ao redor do item votado
                    var newRows = wrapEl.querySelectorAll('.pc-pedido-row[data-id]');
                    var movedEls = [];
                    for (var k = 0; k < newRows.length; k++) {
                        var el = newRows[k];
                        var idStr = el.getAttribute('data-id');
                        if (!idStr || !Object.prototype.hasOwnProperty.call(oldTops, idStr)) continue;
                        var newTop = el.getBoundingClientRect().top;
                        var dy = oldTops[idStr] - newTop;
                        if (Math.abs(dy) > 1.5) {
                            el.style.transition = 'none';
                            el.style.transform = 'translateY(' + dy + 'px)';
                            el.style.zIndex = (parseInt(idStr, 10) === focusTarget) ? '3' : '1';
                            movedEls.push(el);
                        }
                    }

                    if (movedEls.length) {
                        void wrapEl.offsetHeight;
                        requestAnimationFrame(function () {
                            for (var m = 0; m < movedEls.length; m++) {
                                movedEls[m].style.transition = 'transform 260ms cubic-bezier(0.22, 1, 0.36, 1)';
                                movedEls[m].style.transform = 'translateY(0)';
                            }
                        });
                    }

                    var voteNumEl = rowEl.querySelector('.pc-vote-num');
                    if (voteNumEl) {
                        voteNumEl.classList.add('vote-bump');
                        setTimeout(function () {
                            voteNumEl.classList.remove('vote-bump');
                        }, 200);
                    }
                    return;
                }
            }
            wrapEl.style.paddingBottom = '';
        }

        $('#pcPedidosListContainer').on('mouseleave', function () {
            clearTimeout(pcTopSpacerCollapseTimer);
            pcTopSpacerCollapseTimer = setTimeout(function () {
                resetarEspacadoresPedidos(true);
            }, 600);
        }).on('mouseenter', function () {
            clearTimeout(pcTopSpacerCollapseTimer);
        }).on('wheel touchmove', function () {
            clearTimeout(pcTopSpacerCollapseTimer);
            resetarEspacadoresPedidos(true);
        });

        function carregarPedidosFiltrados() {
            if (pcPedXhr && pcPedXhr.readyState !== 4) {
                pcPedXhr.abort();
            }
            var mySeq = ++pcPedRequestSeq;
            pcPedXhr = $.ajax({
                url: '<?= site_url('pedido_compra/listar_pedidos_json') ?>',
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: {
                    pesquisa: $.trim($('#pcPedBusca').val()),
                    categoria: $('#pcPedFiltroCat').val(),
                    data_inicio: $('#pcPedDataIni').val() || '',
                    data_fim: $('#pcPedDataFim').val() || '',
                    _: Date.now()
                }
            }).done(function (resp) {
                pcPedXhr = null;
                if (mySeq !== pcPedRequestSeq) return;
                if (resp && resp.result) {
                    renderPedidosLista(resp.itens);
                }
            }).fail(function (xhr, status) {
                if (pcPedXhr === xhr) pcPedXhr = null;
                if (status === 'abort' || (xhr && xhr.status === 401)) return;
            });
        }

        var debouncePedTimer;
        $('#pcPedBusca').on('input', function () {
            clearTimeout(debouncePedTimer);
            debouncePedTimer = setTimeout(carregarPedidosFiltrados, 250);
        });
        $('#pcPedFiltroCat, #pcPedDataIni, #pcPedDataFim').on('change', carregarPedidosFiltrados);

        $('#formNovoPedido').on('submit', function (e) {
            e.preventDefault();
            var desc = $.trim($('#pcNovoDesc').val());
            if (!desc) return;
            var $btn = $('#btnAddPedidoItem').prop('disabled', true);
            $.getJSON('<?= site_url('pedido_compra/adicionar_pedido') ?>', {
                descricao: desc,
                categoria: $('#pcNovoCat').val(),
                quantidade: parseInt($('#pcNovoQtd').val(), 10) || 1,
                filtro_pesquisa: $.trim($('#pcPedBusca').val()),
                filtro_categoria: $('#pcPedFiltroCat').val(),
                filtro_data_inicio: $('#pcPedDataIni').val() || '',
                filtro_data_fim: $('#pcPedDataFim').val() || '',
                _: Date.now()
            }).done(function (resp) {
                if (resp && resp.result) {
                    $('#pcNovoDesc').val('').focus();
                    $('#pcNovoQtd').val(1);
                    renderPedidosLista(resp.itens, resp.total_geral, resp.novo_id);
                } else {
                    Swal.fire('Erro!', (resp && resp.message) || 'Não foi possível adicionar.', 'error');
                }
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        $(document).on('click', '.btn-pc-vote', function () {
            var $btn = $(this);
            var id = $btn.attr('data-id');
            var dir = $btn.attr('data-dir');
            var $row = $btn.closest('.pc-pedido-row');
            var anchorScreenTop = $row.length ? $row[0].getBoundingClientRect().top : undefined;

            $.getJSON('<?= site_url('pedido_compra/votar_pedido') ?>', {
                id: id,
                direcao: dir,
                filtro_pesquisa: $.trim($('#pcPedBusca').val()),
                filtro_categoria: $('#pcPedFiltroCat').val(),
                filtro_data_inicio: $('#pcPedDataIni').val() || '',
                filtro_data_fim: $('#pcPedDataFim').val() || '',
                _: Date.now()
            }).done(function (resp) {
                if (resp && resp.result) {
                    renderPedidosLista(resp.itens, resp.total_geral, id, anchorScreenTop);
                }
            });
        });

        function salvarQtdPedido(id, novaQtd, anchorScreenTop) {
            $.getJSON('<?= site_url('pedido_compra/atualizar_pedido') ?>', {
                id: id,
                quantidade: Math.max(1, parseInt(novaQtd, 10) || 1),
                filtro_pesquisa: $.trim($('#pcPedBusca').val()),
                filtro_categoria: $('#pcPedFiltroCat').val(),
                filtro_data_inicio: $('#pcPedDataIni').val() || '',
                filtro_data_fim: $('#pcPedDataFim').val() || '',
                _: Date.now()
            }).done(function (resp) {
                if (resp && resp.result) {
                    renderPedidosLista(resp.itens, resp.total_geral, id, anchorScreenTop);
                }
            });
        }

        $(document).on('click', '.btn-ped-qtd-menos', function () {
            var $btn = $(this);
            var id = $btn.attr('data-id');
            var $inp = $btn.siblings('.pc-qtd-input');
            var $row = $btn.closest('.pc-pedido-row');
            var anchorTop = $row.length ? $row[0].getBoundingClientRect().top : undefined;
            var val = Math.max(1, (parseInt($inp.val(), 10) || 1) - 1);
            $inp.val(val);
            salvarQtdPedido(id, val, anchorTop);
        });
        $(document).on('click', '.btn-ped-qtd-mais', function () {
            var $btn = $(this);
            var id = $btn.attr('data-id');
            var $inp = $btn.siblings('.pc-qtd-input');
            var $row = $btn.closest('.pc-pedido-row');
            var anchorTop = $row.length ? $row[0].getBoundingClientRect().top : undefined;
            var val = (parseInt($inp.val(), 10) || 1) + 1;
            $inp.val(val);
            salvarQtdPedido(id, val, anchorTop);
        });
        $(document).on('change', '.pc-qtd-input', function () {
            var $inp = $(this);
            var id = $inp.attr('data-id');
            var $row = $inp.closest('.pc-pedido-row');
            var anchorTop = $row.length ? $row[0].getBoundingClientRect().top : undefined;
            salvarQtdPedido(id, $inp.val(), anchorTop);
        });

        $(document).on('click', '.btn-pc-del-ped', function () {
            var id = $(this).attr('data-id');
            $.getJSON('<?= site_url('pedido_compra/excluir_pedido') ?>', {
                id: id,
                filtro_pesquisa: $.trim($('#pcPedBusca').val()),
                filtro_categoria: $('#pcPedFiltroCat').val(),
                filtro_data_inicio: $('#pcPedDataIni').val() || '',
                filtro_data_fim: $('#pcPedDataFim').val() || '',
                _: Date.now()
            }).done(function (resp) {
                if (resp && resp.result) {
                    renderPedidosLista(resp.itens, resp.total_geral);
                }
            });
        });

        if (window.__posicionarFocoPC) {
            window.__posicionarFocoPC();
        }

        window.addEventListener('pageshow', function (evt) {
            if (evt.persisted) {
                carregarProdutosPrioridade(false);
                carregarPedidosFiltrados();
            }
        });
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') {
                carregarPedidosFiltrados();
            }
        });

        /* ── Aba 4: Devolução de Peças Avariadas ao Fornecedor ── */
        var pcDevViewAtual = 'pendentes';
        var pcDevPendentesData = { itens: [], por_fornecedor: [], total_registros: 0, total_geral: 0 };
        var pcDevHistoricoData = [];
        var pcDevSuggestTimer = null;

        function fmtDevQtd(q) {
            var n = parseFloat(q) || 0;
            return Math.floor(n) === n ? String(Math.round(n)) : n.toFixed(2).replace('.', ',');
        }
        function fmtDevBrl(v) {
            var n = parseFloat(v) || 0;
            return 'R$ ' + n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        function atualizarDatalistFornecedoresPc(lista) {
            if (!Array.isArray(lista)) return;
            var html = '';
            lista.forEach(function (f) {
                html += '<option value="' + escapeHtml(f) + '"></option>';
            });
            $('#pcDevFornDatalist').html(html);
        }

        function renderChipsFornecedoresDev(porForn, totalGeral) {
            var filtroAtual = $('#pcDevFiltroForn').val() || '';
            var selHtml = '<option value="">Todos os fornecedores</option>';
            var chipsHtml = '<button type="button" class="pc-dev-chip ' + (filtroAtual === '' ? 'active' : '') + '" data-forn="">' +
                '<span>Todos</span><span class="pc-dev-chip-cnt">' + (parseInt(totalGeral, 10) || 0) + '</span></button>';

            (porForn || []).forEach(function (pf) {
                var val = pf.fornecedor;
                var lbl = pf.label || pf.fornecedor;
                var isAct = filtroAtual.toLowerCase() === String(val).toLowerCase();
                selHtml += '<option value="' + escapeHtml(val) + '"' + (isAct ? ' selected' : '') + '>' + escapeHtml(lbl) + ' (' + pf.itens + ')</option>';
                chipsHtml += '<button type="button" class="pc-dev-chip ' + (isAct ? 'active' : '') + '" data-forn="' + escapeHtml(val) + '">' +
                    '<span>' + escapeHtml(lbl) + '</span>' +
                    '<span class="pc-dev-chip-cnt">' + pf.itens + '</span></button>';
            });

            $('#pcDevFiltroForn').html(selHtml);
            $('#pcDevFornChips').html(chipsHtml).toggle(pcDevViewAtual === 'pendentes');
            $('#btnDevSelecionarFornecedor').toggle(pcDevViewAtual === 'pendentes' && (pcDevPendentesData.itens || []).length > 0 && filtroAtual !== '' && filtroAtual !== '__sem_fornecedor__');
        }

        function syncBarraConfirmacaoDev() {
            var checks = $('.pc-dev-check:checked');
            if (pcDevViewAtual !== 'pendentes' || checks.length === 0) {
                $('#pcDevConfirmBar').hide();
                return;
            }
            var totalQtd = 0;
            var totalCusto = 0;
            var itensCount = 0;
            var seenIds = {};
            var fornecedoresSet = {};
            var listaForns = [];
            checks.each(function () {
                var idKey = String($(this).val() || '');
                if (!idKey || seenIds[idKey]) return;
                seenIds[idKey] = true;
                itensCount++;
                var $item = $(this).closest('tr, .pc-dev-card');
                var qtd = parseFloat($item.find('.pc-dev-qtd-input').val()) || 0;
                var custoUn = parseFloat($item.attr('data-custo')) || 0;
                var forn = $.trim($item.attr('data-fornecedor') || '');
                totalQtd += qtd;
                totalCusto += qtd * custoUn;
                if (forn !== '') {
                    var k = forn.toLowerCase();
                    if (!fornecedoresSet[k]) {
                        fornecedoresSet[k] = forn;
                        listaForns.push(forn);
                    }
                }
            });

            var itemRot = itensCount === 1 ? ' item selecionado' : ' itens selecionados';
            var unRot = Math.abs(totalQtd - 1) < 0.001 ? ' unidade' : ' unidades';
            $('#pcDevResumoSelecao').text(
                itensCount + itemRot + ' • ' + fmtDevQtd(totalQtd) + unRot + ' • Custo: ' + fmtDevBrl(totalCusto)
            );
            if (listaForns.length > 1) {
                $('#pcDevAlertaMultiFornecedor').text('Selecione apenas peças do mesmo fornecedor para confirmar.').show();
                $('#btnConfirmarDevolucaoForn').prop('disabled', true);
            } else {
                $('#pcDevAlertaMultiFornecedor').hide();
                $('#btnConfirmarDevolucaoForn').prop('disabled', false);
                if (listaForns.length === 1) {
                    $('#pcDevConfirmFornecedor').val(listaForns[0]);
                }
            }
            $('#pcDevConfirmBar').css('display', 'flex');
        }

        function syncCheckAllDevolucao() {
            var seen = {};
            var totalUnique = 0;
            var checkedUnique = 0;
            $('.pc-dev-check').each(function () {
                var id = String($(this).val() || '');
                if (!id || seen[id]) return;
                seen[id] = true;
                totalUnique++;
                if ($(this).is(':checked')) checkedUnique++;
            });
            var allChecked = totalUnique > 0 && checkedUnique === totalUnique;
            $('#pcDevCheckAll, #pcDevCheckAllMob').prop('checked', allChecked);
        }

        function renderDevPendentes(pend) {
            var checkedSnapshot = {};
            $('.pc-dev-check:checked').each(function () {
                var cid = String($(this).val() || '');
                if (cid) checkedSnapshot[cid] = true;
            });

            pcDevPendentesData = pend || { itens: [], por_fornecedor: [], total_registros: 0, total_geral: 0 };
            var itens = pcDevPendentesData.itens || [];
            $('#pcDevCntPendentes').text(pcDevPendentesData.total_geral || itens.length || 0);
            $('#pcCountDevolucaoTab').text(pcDevPendentesData.total_geral || itens.length || 0);
            renderChipsFornecedoresDev(pcDevPendentesData.por_fornecedor, pcDevPendentesData.total_geral);

            if (!itens.length) {
                $('#pcDevPendentesContainer').html('<div class="pc-dev-empty-state">Nenhuma peça avariada pendente de devolução para os filtros atuais.</div>');
                syncBarraConfirmacaoDev();
                return;
            }

            var html = '<div class="pc-dev-desktop-view"><div class="table-responsive"><table class="table table-bordered table-custom table-pc-dev">' +
                '<thead><tr>' +
                '<th style="width:34px; text-align:center;"><input type="checkbox" id="pcDevCheckAll" title="Selecionar todos" /></th>' +
                '<th>Peça / Produto</th>' +
                '<th>Origem</th>' +
                '<th>Fornecedor</th>' +
                '<th>Pendente</th>' +
                '<th>Qtd. Devolver</th>' +
                '<th>Custo Un.</th>' +
                '<th>Data</th>' +
                '<th style="width:54px; text-align:center;">Ações</th>' +
                '</tr></thead><tbody>';

            var cardsHtml = '<div class="pc-dev-mobile-view">' +
                '<div class="pc-dev-mob-selectbar">' +
                '<label><input type="checkbox" id="pcDevCheckAllMob" /> <span>Selecionar todos</span></label>' +
                '<span>' + itens.length + (itens.length === 1 ? ' item' : ' itens') + '</span>' +
                '</div><div class="pc-dev-cards-grid">';

            var renderTipoOcorrenciaBadge = function (tipo) {
                var t = String(tipo || 'avaria');
                if (t === 'troca') {
                    return '<span class="badge" style="background:#7c3aed; border-radius:999px; margin-left:4px;">Troca</span>';
                }
                if (t === 'devolucao') {
                    return '<span class="badge" style="background:#0284c7; border-radius:999px; margin-left:4px;">Devolução</span>';
                }
                return '<span class="badge" style="background:#dc2626; border-radius:999px; margin-left:4px;">Avaria</span>';
            };

            itens.forEach(function (it) {
                var nomeBase = escapeHtml(it.produto_descricao) + (it.variacao_nome ? ' <span class="hist-var-badge">' + escapeHtml(it.variacao_nome) + '</span>' : '');
                var obsVisivel = (it.observacao_exibicao !== undefined) ? it.observacao_exibicao : it.observacao;
                var nomeFull = nomeBase + (obsVisivel ? '<br><small class="muted">' + escapeHtml(obsVisivel) + '</small>' : '');
                var origHtml = '<span class="badge">Avulsa</span>';
                if (it.origem_tipo === 'venda' && it.origem_id) {
                    origHtml = '<a href="<?= site_url('vendas/visualizar/') ?>' + it.origem_id + '" target="_blank" style="font-weight:700;">Venda #' + it.origem_id + '</a>';
                } else if (it.origem_tipo === 'os' && it.origem_id) {
                    origHtml = '<a href="<?= site_url('os/visualizar/') ?>' + it.origem_id + '" target="_blank" style="font-weight:700;">OS #' + it.origem_id + '</a>';
                }
                origHtml += renderTipoOcorrenciaBadge(it.tipo_ocorrencia);
                var fornTxt = it.fornecedor
                    ? '<span class="badge pc-dev-forn-badge" title="' + escapeHtml(it.fornecedor) + '">' + escapeHtml(it.fornecedor) + '</span>'
                    : '<span class="muted">Sem fornecedor</span>';
                var editFornBtn = '<button type="button" class="btn-dev-icon btn-dev-edit-forn" data-id="' + it.id + '" title="Definir ou alterar fornecedor"><i class="bx bx-edit-alt"></i></button>';
                var delBtn = it.pode_excluir
                    ? '<button type="button" class="btn-dev-icon is-del btn-dev-del-avulsa" data-id="' + it.id + '" title="Excluir avaria avulsa"><i class="bx bx-trash-alt"></i></button>'
                    : '';
                var dataAttrs = 'data-id="' + it.id + '" data-fornecedor="' + escapeHtml(it.fornecedor || '') + '" data-custo="' + it.custo_unitario + '" data-obs="' + escapeHtml(it.observacao || '') + '" data-nome="' + escapeHtml(it.produto_descricao) + '"';
                var qtdDefault = Math.max(1, parseInt(it.quantidade_pendente, 10) || 1);
                var podeReduzir = parseFloat(it.quantidade_pendente) > 1.004;
                var minusBtnHtml = podeReduzir
                    ? '<button type="button" class="btn-dev-step-qty is-minus" data-id="' + it.id + '" data-delta="-1" title="Remover -1 unidade">-1</button>'
                    : '<button type="button" class="btn-dev-step-qty is-minus is-disabled-action" data-id="' + it.id + '" data-delta="-1" disabled aria-disabled="true" title="Quantidade mínima pendente é 1">-1</button>';
                var plusBtnHtml = '<button type="button" class="btn-dev-step-qty btn-dev-add-one" data-id="' + it.id + '" data-delta="1" title="Adicionar +1 unidade">+1</button>';
                var pendQtyHtml = '<span class="pc-dev-pend-wrap">' + minusBtnHtml + '<strong>' + fmtDevQtd(it.quantidade_pendente) + '</strong>' + plusBtnHtml + '</span>';

                html += '<tr ' + dataAttrs + '>' +
                    '<td style="text-align:center;"><input type="checkbox" class="pc-dev-check" value="' + it.id + '" /></td>' +
                    '<td style="min-width:170px;">' + nomeFull + '</td>' +
                    '<td style="white-space:nowrap;">' + origHtml + '</td>' +
                    '<td><div class="pc-dev-forn-cell">' + fornTxt + editFornBtn + '</div></td>' +
                    '<td style="text-align:center;">' + pendQtyHtml + '</td>' +
                    '<td style="text-align:center;"><input type="number" class="pc-dev-qtd-input" min="1" max="' + it.quantidade_pendente + '" step="1" value="' + qtdDefault + '" /></td>' +
                    '<td style="white-space:nowrap;">' + fmtDevBrl(it.custo_unitario) + '</td>' +
                    '<td style="white-space:nowrap;">' + escapeHtml(it.criado_em_br || '-') + '</td>' +
                    '<td style="white-space:nowrap; text-align:center;">' + (delBtn || '—') + '</td>' +
                    '</tr>';

                cardsHtml += '<article class="pc-dev-card" ' + dataAttrs + '>' +
                    '<div class="pc-dev-card-head">' +
                    '<div class="pc-dev-card-head-left">' +
                    '<input type="checkbox" class="pc-dev-check" value="' + it.id + '" />' +
                    '<span>' + origHtml + '</span>' +
                    '</div>' +
                    (delBtn ? '<div>' + delBtn + '</div>' : '') +
                    '</div>' +
                    '<div><div class="pc-dev-card-title">' + nomeBase + '</div>' +
                    (obsVisivel ? '<div class="pc-dev-card-obs">' + escapeHtml(obsVisivel) + '</div>' : '') +
                    '</div>' +
                    '<div class="pc-dev-card-forn">' +
                    '<span class="pc-dev-card-forn-label">Fornecedor</span>' +
                    '<div class="pc-dev-forn-cell">' + fornTxt + editFornBtn + '</div>' +
                    '</div>' +
                    '<div class="pc-dev-card-metrics">' +
                    '<div class="pc-dev-metric"><span class="pc-dev-metric-label">Pendente</span><div class="pc-dev-metric-val">' + pendQtyHtml + '</div></div>' +
                    '<div class="pc-dev-metric"><span class="pc-dev-metric-label">Qtd. Devolver</span><div class="pc-dev-metric-val"><input type="number" class="pc-dev-qtd-input" min="1" max="' + it.quantidade_pendente + '" step="1" value="' + qtdDefault + '" /></div></div>' +
                    '<div class="pc-dev-metric"><span class="pc-dev-metric-label">Custo Un.</span><div class="pc-dev-metric-val">' + fmtDevBrl(it.custo_unitario) + '</div></div>' +
                    '<div class="pc-dev-metric"><span class="pc-dev-metric-label">Data</span><div class="pc-dev-metric-val">' + escapeHtml(it.criado_em_br || '-') + '</div></div>' +
                    '</div></article>';
            });

            html += '</tbody></table></div></div>';
            cardsHtml += '</div></div>';
            $('#pcDevPendentesContainer').html(html + cardsHtml);
            Object.keys(checkedSnapshot).forEach(function (cid) {
                $('.pc-dev-check[value="' + cid + '"]').prop('checked', true);
            });
            syncCheckAllDevolucao();
            syncBarraConfirmacaoDev();
        }

        function renderDevHistorico(lotes) {
            pcDevHistoricoData = Array.isArray(lotes) ? lotes : [];
            $('#pcDevCntHistorico').text(pcDevHistoricoData.length);
            if (!pcDevHistoricoData.length) {
                $('#pcDevHistoricoContainer').html('<div class="pc-dev-empty-state">Nenhum lote de devolução ao fornecedor confirmado até o momento.</div>');
                return;
            }
            var html = '';
            pcDevHistoricoData.forEach(function (lote) {
                var itensHtml = '<div class="pc-dev-hist-desktop"><div class="table-responsive" style="margin-bottom:0;"><table class="table table-bordered table-condensed" style="margin-bottom:0; font-size:12px;"><thead><tr>' +
                    '<th>Peça / Produto</th><th>Origem</th><th style="text-align:center;">Qtd.</th><th style="text-align:right;">Custo Total</th>' +
                    '</tr></thead><tbody>';
                var itensMobHtml = '<div class="pc-dev-hist-mobile">';
                (lote.itens || []).forEach(function (it) {
                    var orig = it.origem_tipo === 'venda' && it.origem_id ? ('Venda #' + it.origem_id) : (it.origem_tipo === 'os' && it.origem_id ? ('OS #' + it.origem_id) : 'Avulsa');
                    var tipoHist = String(it.tipo_ocorrencia || 'avaria');
                    var tipoBadge = tipoHist === 'troca'
                        ? '<span class="badge" style="background:#7c3aed; border-radius:999px; margin-left:4px;">Troca</span>'
                        : (tipoHist === 'devolucao'
                            ? '<span class="badge" style="background:#0284c7; border-radius:999px; margin-left:4px;">Devolução</span>'
                            : '<span class="badge" style="background:#dc2626; border-radius:999px; margin-left:4px;">Avaria</span>');
                    itensHtml += '<tr>' +
                        '<td>' + escapeHtml(it.produto_descricao) + (it.variacao_nome ? ' - ' + escapeHtml(it.variacao_nome) : '') + (it.observacao ? '<br><small class="muted">' + escapeHtml(it.observacao) + '</small>' : '') + '</td>' +
                        '<td style="white-space:nowrap;">' + orig + tipoBadge + '</td>' +
                        '<td style="text-align:center;"><strong>' + fmtDevQtd(it.quantidade) + '</strong></td>' +
                        '<td style="text-align:right;">' + fmtDevBrl(it.custo_total) + '</td>' +
                        '</tr>';

                    itensMobHtml += '<div class="pc-dev-hist-mob-item">' +
                        '<div style="font-weight:700; word-break:break-word;">' + escapeHtml(it.produto_descricao) + (it.variacao_nome ? ' - ' + escapeHtml(it.variacao_nome) : '') + '</div>' +
                        (it.observacao ? '<div class="muted" style="font-size:11px; margin-top:2px;">' + escapeHtml(it.observacao) + '</div>' : '') +
                        '<div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:6px; margin-top:6px;">' +
                        '<span>' + orig + tipoBadge + '</span>' +
                        '<span><strong>' + fmtDevQtd(it.quantidade) + 'x</strong> • <strong>' + fmtDevBrl(it.custo_total) + '</strong></span>' +
                        '</div></div>';
                });
                itensHtml += '</tbody></table></div></div>' + itensMobHtml + '</div>';

                var qtdBadgeText = fmtDevQtd(lote.total_quantidade) + (Math.abs((parseFloat(lote.total_quantidade) || 0) - 1) < 0.001 ? ' peça' : ' peças');
                html += '<div class="pc-dev-hist-card">' +
                    '<div class="pc-dev-hist-head">' +
                    '<div class="pc-dev-hist-title">' +
                    '<span class="badge" style="background:#2D335B;">Lote #' + lote.id + '</span>' +
                    '<strong>' + escapeHtml(lote.fornecedor) + '</strong>' +
                    '<span class="muted">• ' + escapeHtml(lote.data_devolucao_br) + '</span>' +
                    (lote.usuario_nome ? '<span class="muted">• ' + escapeHtml(lote.usuario_nome) + '</span>' : '') +
                    '</div>' +
                    '<div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">' +
                    '<span class="badge" style="background:#16a34a;">' + qtdBadgeText + ' • ' + fmtDevBrl(lote.total_custo) + '</span>' +
                    '<a href="' + escapeHtml(lote.pdf_url) + '" target="_blank" class="btn btn-inverse btn-small"><i class="bx bxs-file-pdf"></i> Abrir PDF</a>' +
                    '</div></div>' +
                    (lote.observacao ? '<div style="font-size:12px; margin-bottom:8px;"><strong>Obs.:</strong> ' + escapeHtml(lote.observacao) + '</div>' : '') +
                    itensHtml + '</div>';
            });
            $('#pcDevHistoricoContainer').html(html);
        }

        function carregarDevolucoes() {
            if (pcDevXhr && pcDevXhr.readyState !== 4) {
                pcDevXhr.abort();
            }
            var mySeq = ++pcDevRequestSeq;
            var forn = $('#pcDevFiltroForn').val() || '';
            var busca = $.trim($('#pcDevBusca').val() || '');
            var tipo = $('#pcDevFiltroTipo').val() || '';
            pcDevXhr = $.ajax({
                url: '<?= site_url('pedido_compra/listar_devolucoes_json') ?>',
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: {
                    fornecedor: forn,
                    pesquisa: busca,
                    tipo: tipo,
                    hist_fornecedor: (forn && forn !== '__sem_fornecedor__') ? forn : '',
                    hist_pesquisa: busca,
                    hist_tipo: tipo,
                    _: Date.now()
                }
            }).done(function (resp) {
                pcDevXhr = null;
                if (mySeq !== pcDevRequestSeq) return;
                if (!resp || !resp.result) return;
                atualizarDatalistFornecedoresPc(resp.fornecedores_sugestoes);
                renderDevPendentes(resp.pendentes);
                renderDevHistorico(resp.historico);
            }).fail(function (xhr, status) {
                if (pcDevXhr === xhr) pcDevXhr = null;
                if (status === 'abort' || (xhr && xhr.status === 401)) return;
            });
        }

        function recuperarEstadoBuscasPc() {
            if (pcIsLoading && (!pcProdXhr || pcProdXhr.readyState === 4)) {
                pcIsLoading = false;
                atualizarBarraCarregamento();
            }
        }
        $(window).on('pageshow', function (e) {
            if (e.originalEvent && e.originalEvent.persisted) {
                [pcProdXhr, pcCompXhr, pcPedXhr, pcDevXhr].forEach(function (x) {
                    if (x && x.readyState !== 4) x.abort();
                });
                pcProdXhr = pcCompXhr = pcPedXhr = pcDevXhr = null;
                pcIsLoading = false;
                atualizarBarraCarregamento();
                return;
            }
            recuperarEstadoBuscasPc();
        });
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') {
                recuperarEstadoBuscasPc();
            }
        });

        $('a[data-toggle="tab"][href="#tabDevolucao"]').on('shown shown.bs.tab', function () {
            carregarDevolucoes();
        });
        if ($('#tabDevolucao').hasClass('active')) {
            carregarDevolucoes();
        }

        $(document).on('click', '#pcDevSubPills .pc-comp-subpill', function () {
            var view = $(this).attr('data-dev-view') === 'historico' ? 'historico' : 'pendentes';
            pcDevViewAtual = view;
            $('#pcDevSubPills .pc-comp-subpill').removeClass('active');
            $(this).addClass('active');
            $('#pcDevPendentesContainer').toggle(view === 'pendentes');
            $('#pcDevHistoricoContainer').toggle(view === 'historico');
            $('#pcDevFornChips').toggle(view === 'pendentes');
            syncBarraConfirmacaoDev();
            carregarDevolucoes();
        });

        $(document).on('click', '.pc-dev-chip', function () {
            $('#pcDevFiltroForn').val($(this).attr('data-forn') || '');
            carregarDevolucoes();
        });
        $('#pcDevFiltroForn').on('change', carregarDevolucoes);
        $('#pcDevFiltroTipo').on('change', carregarDevolucoes);
        $('#pcDevBusca').on('input', function () {
            clearTimeout(pcDevSuggestTimer);
            pcDevSuggestTimer = setTimeout(carregarDevolucoes, 250);
        });

        $('#btnGerarPdfDevolucao').on('click', function () {
            var params = {
                visao: pcDevViewAtual === 'historico' ? 'historico' : 'pendentes',
                pesquisa: $.trim($('#pcDevBusca').val() || ''),
                fornecedor: $('#pcDevFiltroForn').val() || '',
                tipo: $('#pcDevFiltroTipo').val() || ''
            };
            if (params.visao === 'pendentes') {
                var idsArr = [];
                var seenIds = {};
                $('.pc-dev-check:checked').each(function () {
                    var cid = String($(this).val() || '');
                    if (cid && !seenIds[cid]) {
                        seenIds[cid] = true;
                        idsArr.push(cid);
                    }
                });
                if (idsArr.length > 0) {
                    params.ids = idsArr.join(',');
                }
            }
            window.open('<?= site_url('pedido_compra/gerar_pdf_avarias') ?>?' + $.param(params), '_blank');
        });

        $(document).on('click', '.btn-dev-step-qty', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $btn = $(this);
            if ($btn.hasClass('is-disabled-action') || $btn.prop('disabled')) return;
            var id = parseInt($btn.attr('data-id'), 10) || 0;
            var delta = parseFloat($btn.attr('data-delta')) || 1;
            if (id <= 0) return;
            $btn.prop('disabled', true);
            $.post('<?= site_url('pedido_compra/incrementar_avaria_pendente') ?>', {
                id: id,
                delta: delta
            }, null, 'json').done(function (resp) {
                if (resp && resp.result) {
                    showPcToast(resp.message || 'Quantidade atualizada.', 'success');
                    carregarDevolucoes();
                } else {
                    showPcToast((resp && resp.message) || 'Não foi possível atualizar a quantidade.', 'error');
                    $btn.prop('disabled', false);
                }
            }).fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro ao atualizar quantidade.';
                showPcToast(msg, 'error');
                $btn.prop('disabled', false);
            });
        });

        $(document).on('change', '#pcDevCheckAll, #pcDevCheckAllMob', function () {
            var checked = $(this).is(':checked');
            $('.pc-dev-check, #pcDevCheckAll, #pcDevCheckAllMob').prop('checked', checked);
            syncBarraConfirmacaoDev();
        });
        $(document).on('change', '.pc-dev-check', function () {
            var valId = String($(this).val() || '');
            var checked = $(this).is(':checked');
            if (valId) {
                $('.pc-dev-check[value="' + valId + '"]').prop('checked', checked);
            }
            syncCheckAllDevolucao();
            syncBarraConfirmacaoDev();
        });
        $(document).on('input change', '.pc-dev-qtd-input', function () {
            var $inp = $(this);
            var $item = $inp.closest('tr, .pc-dev-card');
            var idVal = $item.attr('data-id');
            if (idVal) {
                var valNow = $inp.val();
                $('tr[data-id="' + idVal + '"] .pc-dev-qtd-input, .pc-dev-card[data-id="' + idVal + '"] .pc-dev-qtd-input')
                    .not($inp)
                    .val(valNow);
            }
            syncBarraConfirmacaoDev();
        });

        $('#btnDevSelecionarFornecedor').on('click', function () {
            $('.pc-dev-check, #pcDevCheckAll, #pcDevCheckAllMob').prop('checked', true);
            syncBarraConfirmacaoDev();
        });

        $(document).on('click', '.btn-dev-edit-forn', function () {
            var $item = $(this).closest('tr, .pc-dev-card');
            if ($('#modal-editar-fornecedor-dev').parent()[0] !== document.body) {
                $('#modal-editar-fornecedor-dev').appendTo(document.body);
            }
            $('#editDevAvariaId').val($(this).attr('data-id'));
            $('#editDevProdNome').text($item.attr('data-nome') || 'Peça');
            $('#editDevFornecedorInput').val($item.attr('data-fornecedor') || '');
            $('#editDevObsInput').val($item.attr('data-obs') || '');
            $('#modal-editar-fornecedor-dev').modal('show');
        });

        $('#formEditarFornecedorDev').on('submit', function (e) {
            e.preventDefault();
            var $btn = $('#btnSalvarFornecedorDev');
            $btn.prop('disabled', true);
            $.post('<?= site_url('pedido_compra/atualizar_fornecedor_avaria') ?>', {
                id: $('#editDevAvariaId').val(),
                fornecedor: $('#editDevFornecedorInput').val(),
                observacao: $('#editDevObsInput').val()
            }, null, 'json').done(function (resp) {
                if (resp && resp.result) {
                    $('#modal-editar-fornecedor-dev').modal('hide');
                    carregarDevolucoes();
                    showPcToast(resp.message || 'Fornecedor atualizado!', 'success');
                } else {
                    showPcToast((resp && resp.message) || 'Erro ao atualizar fornecedor.', 'error');
                }
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        $(document).on('click', '.btn-dev-del-avulsa', function () {
            var id = $(this).attr('data-id');
            $.post('<?= site_url('pedido_compra/excluir_avaria_pendente') ?>', { id: id }, null, 'json').done(function (resp) {
                if (resp && resp.result) {
                    carregarDevolucoes();
                    showPcToast(resp.message || 'Registro removido.', 'success');
                } else {
                    showPcToast((resp && resp.message) || 'Não foi possível remover.', 'error');
                }
            });
        });

        $('#btnConfirmarDevolucaoForn').on('click', function () {
            var $btn = $(this);
            if ($btn.prop('disabled')) return;
            var fornecedor = $.trim($('#pcDevConfirmFornecedor').val() || '');
            if (!fornecedor) {
                showPcToast('Informe o fornecedor antes de confirmar a devolução.', 'error');
                $('#pcDevConfirmFornecedor').focus();
                return;
            }
            var itens = [];
            var seenSubmitIds = {};
            var erroQtd = '';
            $('.pc-dev-check:checked').each(function () {
                var idStr = String($(this).val() || '');
                if (!idStr || seenSubmitIds[idStr]) return;
                seenSubmitIds[idStr] = true;
                var $item = $(this).closest('tr, .pc-dev-card');
                var id = parseInt(idStr, 10);
                var $inp = $item.find('.pc-dev-qtd-input');
                var maxQ = parseFloat($inp.attr('max')) || 1;
                var q = parseFloat($inp.val()) || 0;
                if (q <= 0 || q > maxQ + 0.004) {
                    erroQtd = 'Verifique a quantidade informada para "' + ($item.attr('data-nome') || 'peça') + '".';
                    return false;
                }
                itens.push({ id: id, quantidade: q });
            });
            if (erroQtd) {
                showPcToast(erroQtd, 'error');
                return;
            }
            if (!itens.length) return;

            $btn.prop('disabled', true);
            $.post('<?= site_url('pedido_compra/confirmar_devolucao_fornecedor') ?>', {
                fornecedor: fornecedor,
                observacao: $.trim($('#pcDevConfirmObs').val() || ''),
                itens: JSON.stringify(itens)
            }, null, 'json').done(function (resp) {
                if (!resp || !resp.result) {
                    showPcToast((resp && resp.message) || 'Não foi possível confirmar a devolução.', 'error');
                    return;
                }
                $('#pcDevConfirmObs').val('');
                $('#pcDevConfirmFornecedor').val('');
                $('#pcDevFeedbackBanner').html(
                    '<div class="alert alert-success" style="margin-bottom:0;">' +
                    '<strong>' + escapeHtml(resp.message) + '</strong> ' +
                    '<a href="' + escapeHtml(resp.pdf_url) + '" target="_blank" style="font-weight:700; text-decoration:underline;">Abrir Comprovante PDF</a>' +
                    '</div>'
                ).show();
                showPcToast(resp.message, 'success');
                if (resp.pdf_url) {
                    window.open(resp.pdf_url, '_blank');
                }
                carregarDevolucoes();
            }).fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação ao confirmar devolução.';
                showPcToast(msg, 'error');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        $('#btnAbrirModalAvariaAvulsa').on('click', function () {
            if ($('#modal-avaria-avulsa').parent()[0] !== document.body) {
                $('#modal-avaria-avulsa').appendTo(document.body);
            }
            $('#avAvulsaProdId').val('');
            $('#avAvulsaVarId').val('');
            $('#avAvulsaVarNome').val('');
            $('#avAvulsaDescricao').val('');
            $('#avAvulsaFornecedor').val($('#pcDevFiltroForn').val() && $('#pcDevFiltroForn').val() !== '__sem_fornecedor__' ? $('#pcDevFiltroForn').val() : '');
            $('#avAvulsaQtd').val(1);
            $('#avAvulsaCusto').val('0,00');
            $('#avAvulsaObs').val('');
            $('#avAvulsaVarWrap').hide();
            $('#avAvulsaBaixarWrap').hide();
            $('#avAvulsaProdSuggest').hide().empty();
            $('#modal-avaria-avulsa').modal('show');
            setTimeout(function () { $('#avAvulsaDescricao').focus(); }, 200);
        });

        var avulsaSearchTimer = null;
        $('#avAvulsaDescricao').on('input', function () {
            var termo = $.trim($(this).val());
            $('#avAvulsaProdId').val('');
            $('#avAvulsaVarId').val('');
            $('#avAvulsaVarNome').val('');
            $('#avAvulsaVarWrap').hide();
            $('#avAvulsaBaixarWrap').hide();
            clearTimeout(avulsaSearchTimer);
            if (termo.length < 2) {
                $('#avAvulsaProdSuggest').hide().empty();
                return;
            }
            avulsaSearchTimer = setTimeout(function () {
                $.getJSON('<?= site_url('pedido_compra/listar_produtos_json') ?>', {
                    pesquisa: termo,
                    bandeira: 'todos',
                    limit: 8,
                    offset: 0
                }).done(function (resp) {
                    var prods = (resp && resp.itens) || [];
                    if (!prods.length) {
                        $('#avAvulsaProdSuggest').hide().empty();
                        return;
                    }
                    var html = '';
                    prods.forEach(function (p) {
                        html += '<div class="pc-dev-suggest-item" data-prod=\'' + escapeHtml(JSON.stringify(p)) + '\'>' +
                            '<strong>' + escapeHtml(p.descricao) + '</strong> <span class="muted">• Estoque: ' + p.estoque + ' • Compra: R$ ' + escapeHtml(p.precoCompra) + '</span></div>';
                    });
                    $('#avAvulsaProdSuggest').html(html).show();
                });
            }, 220);
        });

        $(document).on('click', '.pc-dev-suggest-item', function () {
            var raw = $(this).attr('data-prod');
            var p = null;
            try { p = JSON.parse(raw); } catch (e) {}
            if (!p) return;
            $('#avAvulsaProdId').val(p.id);
            $('#avAvulsaDescricao').val(p.descricao);
            $('#avAvulsaCusto').val(p.precoCompra || '0,00');
            $('#avAvulsaProdSuggest').hide().empty();
            $('#avAvulsaBaixarWrap').toggle(parseInt(p.controla_estoque, 10) === 1);
            if (p.tem_variacoes && Array.isArray(p.variacoes) && p.variacoes.length) {
                var vHtml = '';
                p.variacoes.forEach(function (v) {
                    vHtml += '<option value="' + v.id + '" data-nome="' + escapeHtml(v.nome) + '" data-custo="' + (v.precoCompra !== null ? v.precoCompra : '') + '">' + escapeHtml(v.nome) + ' (Est. ' + v.estoque + ')</option>';
                });
                $('#avAvulsaVarSelect').html(vHtml).trigger('change');
                $('#avAvulsaVarWrap').show();
            } else {
                $('#avAvulsaVarWrap').hide();
            }
        });

        $('#avAvulsaVarSelect').on('change', function () {
            var $opt = $(this).find('option:selected');
            $('#avAvulsaVarId').val($opt.val() || '');
            $('#avAvulsaVarNome').val($opt.attr('data-nome') || '');
            var c = $opt.attr('data-custo');
            if (c !== undefined && c !== '') {
                $('#avAvulsaCusto').val(fmtMoneyInputPc(parseMoneyPc(c)));
            }
        });

        $('#formAvariaAvulsaPc').on('submit', function (e) {
            e.preventDefault();
            var $btn = $('#btnSalvarAvariaAvulsa');
            if ($btn.prop('disabled')) return;
            $btn.prop('disabled', true);
            $.post('<?= site_url('pedido_compra/adicionar_avaria_avulsa') ?>', {
                produtos_id: $('#avAvulsaProdId').val(),
                variacao_id: $('#avAvulsaVarId').val(),
                variacao_nome: $('#avAvulsaVarNome').val(),
                produto_descricao: $.trim($('#avAvulsaDescricao').val()),
                fornecedor: $.trim($('#avAvulsaFornecedor').val()),
                quantidade: $('#avAvulsaQtd').val(),
                custo_unitario: $('#avAvulsaCusto').val(),
                baixar_estoque: ($('#avAvulsaBaixarWrap').is(':visible') && $('#avAvulsaBaixarEstoque').is(':checked')) ? 1 : 0,
                observacao: $.trim($('#avAvulsaObs').val())
            }, null, 'json').done(function (resp) {
                if (resp && resp.result) {
                    $('#modal-avaria-avulsa').modal('hide');
                    carregarDevolucoes();
                    showPcToast(resp.message || 'Avaria registrada!', 'success');
                } else {
                    showPcToast((resp && resp.message) || 'Erro ao registrar avaria.', 'error');
                }
            }).fail(function (xhr) {
                showPcToast((xhr.responseJSON && xhr.responseJSON.message) || 'Erro ao registrar avaria.', 'error');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });
    });
</script>
