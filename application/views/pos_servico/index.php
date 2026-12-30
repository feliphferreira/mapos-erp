<?php
$isDarkThemePos = in_array($configuration['app_theme'] ?? '', ['puredark', 'darkviolet', 'darkorange'], true);
$diasMinCfg = (int) $pos_configs['pos_dias_apos'];
$diasMaxCfg = (int) ($pos_configs['pos_dias_maximo'] ?? 30);

if (! function_exists('pos_fmt_zap')) {
    function pos_fmt_zap($celular, $telefone = '')
    {
        foreach ([(string) $celular, (string) $telefone] as $raw) {
            $d = preg_replace('/\D/', '', $raw);
            if (strlen($d) >= 10) {
                return [
                    'valido' => true,
                    'display' => trim($raw),
                    'digits' => $d,
                ];
            }
        }
        return [
            'valido' => false,
            'display' => '',
            'digits' => '',
        ];
    }
}
?>
<link rel="stylesheet" href="<?= base_url() ?>assets/css/table-custom.css" />
<script src="<?= base_url() ?>assets/js/sweetalert2.all.min.js"></script>

<style>
    /* ==========================================================================
       Central de Pós-Serviço e Acompanhamento — Clean, Responsivo e Tema Claro/Escuro
       ========================================================================== */
    .pos-wrapper {
        font-family: 'Roboto', 'Open Sans', sans-serif;
        max-width: 100%;
        box-sizing: border-box;
    }
    .pos-wrapper *,
    .pos-wrapper *::before,
    .pos-wrapper *::after,
    #modal-pos-whatsapp *,
    #modal-pos-whatsapp *::before,
    #modal-pos-whatsapp *::after,
    #modal-pos-ferramentas *,
    #modal-pos-ferramentas *::before,
    #modal-pos-ferramentas *::after,
    #modal-pos-config *,
    #modal-pos-config *::before,
    #modal-pos-config *::after {
        box-sizing: border-box;
    }

    /* Cards de KPI no topo */
    .pos-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin: 12px 0 16px 0;
    }
    @media (max-width: 1100px) {
        .pos-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 540px) {
        .pos-kpi-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
    .pos-kpi-card {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        cursor: pointer;
        text-decoration: none !important;
        min-width: 0;
    }
    .pos-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
    }
    .pos-kpi-info {
        min-width: 0;
    }
    .pos-kpi-info span.kpi-label {
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
        margin-bottom: 4px;
    }
    .pos-kpi-info strong.kpi-value {
        font-size: 22px;
        font-weight: 800;
        color: #1e293b;
        line-height: 1.1;
        display: block;
    }
    .pos-kpi-info small.kpi-sub {
        display: block;
        font-size: 11px;
        color: #94a3b8;
        margin-top: 3px;
        line-height: 1.3;
    }
    .pos-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .kpi-amber { border-left: 4px solid #f59e0b; }
    .kpi-amber .pos-kpi-icon { background: rgba(245, 158, 11, 0.14); color: #d97706; }
    .kpi-green { border-left: 4px solid #10b981; }
    .kpi-green .pos-kpi-icon { background: rgba(16, 185, 129, 0.14); color: #059669; }
    .kpi-star { border-left: 4px solid #3b82f6; }
    .kpi-star .pos-kpi-icon { background: rgba(59, 130, 246, 0.14); color: #2563eb; }
    .kpi-purple { border-left: 4px solid #8b5cf6; }
    .kpi-purple .pos-kpi-icon { background: rgba(139, 92, 246, 0.14); color: #7c3aed; }

    /* Barra de filtros e pílulas deslizáveis (linha única arrastável em todas as larguras) */
    .pos-filter-bar {
        display: flex;
        flex-direction: column;
        gap: 10px;
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 10px;
        padding: 12px;
        margin-bottom: 14px;
        min-width: 0;
        max-width: 100%;
    }
    @media (min-width: 1180px) {
        .pos-filter-bar {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
        }
    }
    .pos-tabs-rail-wrap {
        min-width: 0;
        max-width: 100%;
        flex: 1 1 auto;
    }
    .pos-tabs-group {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 6px;
        padding: 2px 0;
        overflow-x: auto;
        overflow-y: hidden;
        max-width: 100%;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        -ms-overflow-style: none;
        cursor: grab;
        user-select: none;
        touch-action: pan-x;
    }
    .pos-tabs-group.is-dragging {
        cursor: grabbing;
    }
    .pos-tabs-group::-webkit-scrollbar {
        display: none;
    }
    .pos-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        text-decoration: none !important;
        white-space: nowrap;
        flex: 0 0 auto;
        transition: all 0.15s ease;
    }
    .pos-tab-btn i {
        font-size: 14px;
        color: #64748b;
    }
    .pos-tab-btn:hover {
        border-color: #48C0C0;
        color: #0f172a;
    }
    .pos-tab-btn.active {
        background: #2D335B;
        color: #ffffff !important;
        border-color: #2D335B;
        box-shadow: 0 3px 8px rgba(45, 51, 91, 0.22);
    }
    .pos-tab-btn.active i {
        color: #48C0C0;
    }
    .pos-tab-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 18px;
        height: 18px;
        padding: 0 5px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        background: rgba(15, 23, 42, 0.08);
        color: inherit;
    }
    .pos-tab-btn.active .pos-tab-count {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
    }

    .pos-search-form {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        flex: 0 0 auto;
        min-width: 0;
    }
    .pos-search-form input[type="text"] {
        margin: 0 !important;
        height: 36px !important;
        font-size: 12.5px !important;
        border-radius: 7px !important;
        padding: 4px 10px !important;
        width: 240px;
        min-width: 0;
    }
    .pos-btn-search {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 36px;
        border-radius: 7px;
        border: none;
        background: #f59e0b;
        color: #ffffff !important;
        font-size: 17px;
        cursor: pointer;
        padding: 0;
        margin: 0;
        transition: background 0.15s ease;
        flex-shrink: 0;
    }
    .pos-btn-search:hover {
        background: #d97706;
    }
    @media (max-width: 1179px) {
        .pos-search-form {
            width: 100%;
            flex-wrap: nowrap;
        }
        .pos-search-form input[type="text"] {
            flex: 1 1 0%;
            width: auto;
        }
    }

    /* ==========================================================================
       Tabela Desktop (> 960px)
       ========================================================================== */
    .pos-desktop-view {
        display: block;
    }
    .pos-mobile-view {
        display: none;
    }
    @media (max-width: 960px) {
        .pos-desktop-view {
            display: none !important;
        }
        .pos-mobile-view {
            display: block !important;
        }
    }

    .table-pos-fixed {
        width: 100% !important;
        min-width: 100% !important;
        table-layout: fixed !important;
        border-collapse: collapse;
    }
    .table-pos-fixed th,
    .table-pos-fixed td {
        vertical-align: middle !important;
        box-sizing: border-box !important;
    }
    .table-pos-fixed th.col-os,
    .table-pos-fixed td.col-os {
        width: 68px;
        text-align: center;
    }
    .table-pos-fixed th.col-nome,
    .table-pos-fixed td.col-nome {
        width: auto;
        text-align: left !important;
        overflow: hidden;
        padding: 8px 12px !important;
    }
    .table-pos-fixed th.col-dias,
    .table-pos-fixed td.col-dias {
        width: 92px;
        text-align: center;
    }
    .table-pos-fixed th.col-status,
    .table-pos-fixed td.col-status {
        width: 146px;
        text-align: center;
    }
    .table-pos-fixed th.col-acoes,
    .table-pos-fixed td.col-acoes {
        width: 58px;
        text-align: center;
    }

    .pos-main-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        width: 100%;
        min-width: 0;
    }
    .pos-nome-left {
        display: flex;
        align-items: center;
        gap: 7px;
        min-width: 0;
        flex: 1 1 auto;
        overflow: hidden;
    }
    .pos-nome-cliente {
        font-weight: 700;
        color: #1e293b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        text-decoration: none !important;
        display: block;
        flex: 0 1 auto;
        min-width: 0;
    }
    .pos-nome-cliente:hover {
        color: #2563eb;
    }
    .pos-resumo-inline {
        font-size: 11.5px;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        flex: 0 1 auto;
        min-width: 0;
    }
    .pos-inline-badges {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        flex-shrink: 0;
    }

    /* Chips de telefone ausente e envios realizados */
    .pos-no-phone-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fcd34d;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
        text-decoration: none !important;
    }
    .pos-no-phone-chip:hover {
        background: #fde68a;
        color: #92400e;
    }
    .pos-phone-ok-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
        background: #f0fdf4;
        color: #15803d;
        border: 1px solid #bbf7d0;
        white-space: nowrap;
    }
    .pos-envio-pill {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
        white-space: nowrap;
    }
    .pos-envio-pill.is-google {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }
    .pos-envio-pill.is-cupom {
        background: #f5f3ff;
        color: #6d28d9;
        border-color: #ddd6fe;
    }
    .pos-retorno-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        background: #f3e8ff;
        color: #6b21a8;
        border: 1px solid #d8b4fe;
        white-space: nowrap;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .pos-retorno-pill:hover {
        background: #e9d5ff;
    }
    .pos-retorno-pill.is-na-agenda {
        background: #ecfdf5;
        color: #047857;
        border-color: #a7f3d0;
    }

    .btn-toggle-detalhe {
        background: rgba(128, 128, 128, 0.14);
        border: 1px solid rgba(128, 128, 128, 0.25);
        border-radius: 6px;
        padding: 3px 7px;
        cursor: pointer;
        color: inherit;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: all 0.2s ease;
    }
    .btn-toggle-detalhe:hover {
        background: rgba(128, 128, 128, 0.28);
    }
    .btn-toggle-detalhe.active {
        background: #48C0C0;
        color: #0f172a;
        border-color: #3aa8a8;
    }
    .btn-toggle-detalhe.active i {
        transform: rotate(180deg);
    }
    .btn-toggle-detalhe i {
        transition: transform 0.2s ease;
        font-size: 15px;
    }

    tr.pos-detalhe-row {
        display: none;
    }
    tr.pos-detalhe-row.open {
        display: table-row;
    }
    tr.pos-detalhe-row > td.pos-detalhe-cell {
        padding: 0 !important;
        border-top: none !important;
        background: rgba(128, 128, 128, 0.03) !important;
        white-space: normal !important;
    }
    .pos-detalhe-box {
        display: none;
        padding: 12px 16px;
        border-left: 4px solid #48C0C0;
        font-size: 12px;
        line-height: 1.45;
        white-space: normal !important;
        word-break: break-word !important;
        overflow-wrap: anywhere !important;
        width: 100%;
        text-align: left;
    }
    .pos-detalhe-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 10px 14px;
        width: 100%;
    }
    .pos-detalhe-item {
        min-width: 0;
        white-space: normal !important;
        word-break: break-word !important;
        background: rgba(255, 255, 255, 0.72);
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 8px;
        padding: 8px 10px;
    }
    .pos-detalhe-label {
        display: block;
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 3px;
        letter-spacing: 0.3px;
    }
    .pos-detalhe-val {
        color: #1e293b;
        font-size: 12px;
        white-space: normal !important;
        word-break: break-word !important;
    }

    /* Badges e pílulas */
    .pos-status-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        border: none;
        transition: transform 0.1s, opacity 0.15s;
        max-width: 100%;
        white-space: nowrap;
    }
    .pos-status-pill:hover {
        opacity: 0.9;
        transform: scale(1.02);
    }
    .pos-status-pendente {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fcd34d;
    }
    .pos-status-verificado {
        background: #d1fae5;
        color: #065f46;
        border: 1px solid #6ee7b7;
    }
    .pos-status-ignorado {
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #cbd5e1;
    }

    .pos-days-tag {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    .pos-days-due {
        background: rgba(239, 68, 68, 0.12);
        color: #dc2626;
    }
    .pos-days-ok {
        background: rgba(59, 130, 246, 0.12);
        color: #2563eb;
    }

    .pos-stars-inline {
        color: #f59e0b;
        font-size: 12.5px;
        letter-spacing: 0.5px;
    }
    .pos-cupom-tag {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f3e8ff;
        color: #6b21a8;
        border: 1px dashed #c084fc;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
    }
    .pos-cupom-tag.usado {
        background: #f1f5f9;
        color: #64748b;
        border-color: #94a3b8;
        text-decoration: line-through;
    }

    /* ==========================================================================
       Cards Clean Centralizados no Mobile & Janelas Estreitas (<= 960px)
       ========================================================================== */
    .pos-m-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        max-width: 920px;
        margin: 0 auto;
        padding: 12px;
    }
    @media (max-width: 680px) {
        .pos-m-grid {
            grid-template-columns: minmax(0, 1fr);
            max-width: 540px;
            padding: 10px;
        }
    }
    .pos-m-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 13px 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        min-width: 0;
        max-width: 100%;
    }
    .pos-m-card.pos-row-focus {
        border-color: #48C0C0;
        box-shadow: 0 0 0 2px rgba(72, 192, 192, 0.28);
    }
    .pos-m-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
    }
    .pos-m-head-left {
        display: flex;
        align-items: center;
        gap: 6px;
        min-width: 0;
        flex-wrap: wrap;
    }
    .pos-m-os-id {
        font-weight: 800;
        font-size: 13px;
        color: #2D335B;
        text-decoration: none !important;
    }
    .pos-m-head-right {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }
    .pos-m-body {
        display: flex;
        flex-direction: column;
        gap: 6px;
        min-width: 0;
    }
    .pos-m-cliente {
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        text-decoration: none !important;
        word-break: break-word;
        overflow-wrap: anywhere;
        line-height: 1.3;
    }
    .pos-m-aparelho {
        font-size: 12.5px;
        color: #475569;
        word-break: break-word;
        overflow-wrap: anywhere;
        line-height: 1.35;
    }
    .pos-m-meta-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        margin-top: 2px;
    }
    .pos-m-footer {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        padding-top: 8px;
        border-top: 1px solid #f1f5f9;
    }
    .pos-m-action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 34px;
        padding: 0 10px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        border: 1px solid transparent;
        cursor: pointer;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        text-decoration: none !important;
    }
    .pos-m-action-btn.is-whats {
        background: #16a34a;
        color: #ffffff !important;
    }
    .pos-m-action-btn.is-whats:hover {
        background: #15803d;
    }
    .pos-m-action-btn.is-tools {
        background: #f1f5f9;
        color: #334155 !important;
        border-color: #cbd5e1;
    }
    .pos-m-action-btn.is-tools:hover {
        background: #e2e8f0;
    }
    .pos-empty-box {
        padding: 28px 18px;
        text-align: center;
        color: #64748b;
        font-size: 13px;
        line-height: 1.5;
    }

    /* Cabeçalho da Página Responsivo */
    .pos-header-bar {
        margin: 0 0 12px 0 !important;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        height: auto !important;
        min-height: 46px;
        padding: 10px 14px !important;
        border-radius: 10px;
    }
    .pos-header-title {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
        flex: 1 1 auto;
    }
    .pos-header-title .icon {
        float: none !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        display: inline-flex;
        align-items: center;
    }
    .pos-header-title h5 {
        float: none !important;
        margin: 0 !important;
        padding: 0 !important;
        line-height: 1.3 !important;
        white-space: normal !important;
        word-break: break-word;
    }
    .pos-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .pos-header-actions .button.btn {
        height: 34px !important;
        min-height: 34px !important;
        line-height: 34px !important;
    }
    @media (max-width: 680px) {
        .pos-header-bar {
            flex-direction: column;
            align-items: stretch;
        }
        .pos-header-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            width: 100%;
        }
        .pos-header-bar .button.btn {
            width: 100% !important;
            max-width: none !important;
        }
    }

    /* Blindagem padrão de botões .button.btn (GUIA §2.11 e §2.18) */
    .pos-wrapper .button.btn,
    #modal-pos-whatsapp .button.btn,
    #modal-pos-ferramentas .button.btn,
    #modal-pos-config .button.btn,
    #modal-pos-relatorio .button.btn,
    #modal-pos-whatsapp .modal-footer .btn + .btn,
    #modal-pos-ferramentas .modal-footer .btn + .btn,
    #modal-pos-config .modal-footer .btn + .btn,
    #modal-pos-relatorio .modal-footer .btn + .btn {
        display: inline-flex;
        align-items: center !important;
        justify-content: flex-start !important;
        min-width: 0 !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
        height: 36px !important;
        min-height: 36px !important;
        line-height: 36px !important;
        border-radius: 7px !important;
        overflow: hidden !important;
        box-sizing: border-box !important;
    }
    #mpos-btn-marcar-verificado.pos-btn-hidden {
        display: none !important;
    }
    .pos-wrapper .button.btn .button__icon,
    #modal-pos-whatsapp .button.btn .button__icon,
    #modal-pos-ferramentas .button.btn .button__icon,
    #modal-pos-config .button.btn .button__icon,
    #modal-pos-relatorio .button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100% !important;
        min-width: 34px;
        padding: 0 9px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .pos-wrapper .button.btn .button__text2,
    #modal-pos-whatsapp .button.btn .button__text2,
    #modal-pos-ferramentas .button.btn .button__text2,
    #modal-pos-config .button.btn .button__text2,
    #modal-pos-relatorio .button.btn .button__text2 {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
        height: 100% !important;
        line-height: 1.15 !important;
        padding: 0 12px !important;
        text-align: center !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    tr.pos-row-focus > td {
        background-color: rgba(72, 192, 192, 0.16) !important;
    }
    tr.pos-row-focus > td:first-child {
        box-shadow: inset 4px 0 0 #48C0C0;
    }

    /* ==========================================================================
       Modais Centralizados e Acima da #sidebar (GUIA §2.6, §2.10)
       ========================================================================== */
    html.pos-modal-open,
    body.pos-modal-open {
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }
    html.pos-modal-open .modal-backdrop,
    body.pos-modal-open .modal-backdrop {
        z-index: 100010 !important;
    }

    #modal-pos-whatsapp.modal,
    #modal-pos-ferramentas.modal,
    #modal-pos-config.modal,
    #modal-pos-relatorio.modal {
        position: fixed !important;
        top: 50% !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        margin: 0 !important;
        transform: translate(-50%, -50%) !important;
        max-height: calc(100dvh - 24px) !important;
        z-index: 100020 !important;
        border-radius: 14px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        box-shadow: 0 22px 55px rgba(15, 23, 42, 0.28);
    }
    #modal-pos-whatsapp.modal {
        width: min(520px, calc(100vw - 24px)) !important;
        transition: none !important;
    }
    #modal-pos-ferramentas.modal,
    #modal-pos-config.modal {
        width: min(780px, calc(100vw - 24px)) !important;
    }
    #modal-pos-relatorio.modal {
        width: min(840px, calc(100vw - 24px)) !important;
        transition: none !important;
    }
    #modal-pos-whatsapp.modal.hide:not(.in),
    #modal-pos-ferramentas.modal.hide:not(.in),
    #modal-pos-config.modal.hide:not(.in),
    #modal-pos-relatorio.modal.hide:not(.in) {
        display: none !important;
    }
    #modal-pos-whatsapp.modal.in,
    #modal-pos-ferramentas.modal.in,
    #modal-pos-config.modal.in,
    #modal-pos-relatorio.modal.in {
        display: flex !important;
        flex-direction: column !important;
    }
    #modal-pos-config form {
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        min-height: 0;
        margin: 0;
    }
    #modal-pos-ferramentas .modal-header,
    #modal-pos-config .modal-header,
    #modal-pos-relatorio .modal-header {
        background: #2D335B;
        color: #ffffff;
        padding: 13px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-shrink: 0;
        border-bottom: none;
    }
    #modal-pos-ferramentas .modal-header h4,
    #modal-pos-config .modal-header h4,
    #modal-pos-relatorio .modal-header h4 {
        margin: 0;
        color: #ffffff;
        font-size: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    #modal-pos-ferramentas .modal-header .close,
    #modal-pos-config .modal-header .close,
    #modal-pos-relatorio .modal-header .close {
        color: #ffffff;
        opacity: 0.85;
        text-shadow: none;
        margin: 0 0 0 8px;
        flex-shrink: 0;
    }
    #modal-pos-ferramentas .modal-body,
    #modal-pos-config .modal-body,
    #modal-pos-relatorio .modal-body {
        flex: 1 1 auto;
        min-height: 0;
        max-height: calc(100dvh - 150px);
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior: contain;
        padding: 16px 18px;
        background: #f8fafc;
    }
    #modal-pos-whatsapp .modal-footer,
    #modal-pos-ferramentas .modal-footer,
    #modal-pos-config .modal-footer,
    #modal-pos-relatorio .modal-footer {
        display: flex !important;
        flex-wrap: wrap !important;
        justify-content: space-between !important;
        align-items: center !important;
        gap: 10px;
        padding: 12px 18px !important;
        margin: 0 !important;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        flex-shrink: 0;
    }
    #modal-pos-whatsapp .modal-footer::before,
    #modal-pos-whatsapp .modal-footer::after,
    #modal-pos-ferramentas .modal-footer::before,
    #modal-pos-ferramentas .modal-footer::after,
    #modal-pos-config .modal-footer::before,
    #modal-pos-config .modal-footer::after,
    #modal-pos-relatorio .modal-footer::before,
    #modal-pos-relatorio .modal-footer::after {
        display: none !important;
        content: none !important;
    }

    /* ==========================================================================
       Modal Clean de WhatsApp / Feedback (#modal-pos-whatsapp)
       ========================================================================== */
    #modal-pos-whatsapp .modal-header {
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
    .pos-wa-head-brand {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
    }
    .pos-wa-head-icon {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #dcfce7;
        color: #16a34a;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
        flex-shrink: 0;
    }
    .pos-wa-head-titles {
        min-width: 0;
    }
    .pos-wa-head-titles h4 {
        margin: 0 !important;
        font-size: 15.5px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.25;
    }
    .pos-wa-head-meta {
        margin-top: 2px;
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    #modal-pos-whatsapp .modal-header .close {
        color: #64748b !important;
        text-shadow: none !important;
        opacity: 0.85;
        margin: 0;
        padding: 4px 8px;
        border-radius: 6px;
    }
    #modal-pos-whatsapp .modal-header .close:hover {
        background: #f1f5f9;
        color: #0f172a !important;
    }
    #modal-pos-whatsapp .modal-body {
        flex: 1 1 auto;
        min-height: 0;
        max-height: calc(100dvh - 150px);
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 15px 16px 18px;
        background: #ffffff;
    }

    /* Seletor de tipo de mensagem em pílulas */
    .pos-wa-type-pills {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 6px;
        overflow-x: auto;
        scrollbar-width: none;
        padding-bottom: 2px;
        margin-bottom: 12px;
    }
    .pos-wa-type-pills::-webkit-scrollbar {
        display: none;
    }
    .pos-wa-type-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 12px;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        flex: 0 0 auto;
        transition: all 0.15s ease;
    }
    .pos-wa-type-pill:hover {
        border-color: #16a34a;
        color: #0f172a;
    }
    .pos-wa-type-pill.active {
        background: #0f172a;
        color: #ffffff;
        border-color: #0f172a;
    }
    .pos-wa-sent-dot {
        display: inline-flex;
        align-items: center;
        gap: 2px;
        padding: 1px 6px;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 700;
        background: #dcfce7;
        color: #15803d;
    }
    .pos-wa-type-pill.active .pos-wa-sent-dot {
        background: rgba(34, 197, 94, 0.25);
        color: #86efac;
    }

    /* Caixa informativa de telefone ausente (NUNCA usar .alert por causa de funcoesGlobal.js) */
    .pos-wa-missing-box {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 10px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
        font-size: 12.2px;
        line-height: 1.4;
        margin-bottom: 12px;
    }
    .pos-wa-missing-box i {
        font-size: 18px;
        color: #d97706;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .pos-wa-field {
        margin-bottom: 12px;
    }
    .pos-wa-field-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 5px;
    }
    .pos-wa-field label {
        display: block;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #475569;
        margin: 0;
    }
    .pos-wa-char-count {
        font-size: 11px;
        color: #94a3b8;
        font-weight: 600;
    }
    .pos-wa-phone-input-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }
    .pos-wa-phone-prefix {
        position: absolute;
        left: 11px;
        font-size: 13px;
        font-weight: 700;
        color: #16a34a;
        pointer-events: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    #pos-wa-telefone {
        width: 100% !important;
        height: 40px !important;
        margin: 0 !important;
        padding: 8px 12px 8px 54px !important;
        border-radius: 9px !important;
        border: 1px solid #cbd5e1 !important;
        background: #f8fafc !important;
        color: #0f172a !important;
        font-size: 14px !important;
        font-weight: 600;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
    }
    #pos-wa-telefone:focus,
    #pos-wa-mensagem:focus {
        background: #ffffff !important;
        border-color: #16a34a !important;
        outline: none !important;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.15) !important;
    }
    #pos-wa-telefone.is-invalid {
        border-color: #ef4444 !important;
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15) !important;
    }
    .pos-wa-phone-error {
        display: none;
        font-size: 11.5px;
        font-weight: 600;
        color: #dc2626;
        margin-top: 4px;
    }
    #pos-wa-mensagem {
        width: 100% !important;
        margin: 0 !important;
        padding: 9px 11px !important;
        border-radius: 9px !important;
        border: 1px solid #cbd5e1 !important;
        background: #f8fafc !important;
        color: #0f172a !important;
        font-size: 12.8px !important;
        line-height: 1.45;
        min-height: 110px;
        resize: vertical;
    }

    /* Switch moderno para toggles */
    .pos-switch-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 12px;
        margin: 0 0 10px !important;
        border-radius: 9px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        cursor: pointer;
    }
    .pos-switch-row.is-highlight {
        background: #f0fdf4;
        border-color: #bbf7d0;
    }
    .pos-switch-text {
        display: flex;
        align-items: center;
        gap: 7px;
        min-width: 0;
        font-size: 12.2px;
        font-weight: 700;
        color: #334155;
    }
    .pos-switch-row.is-highlight .pos-switch-text {
        color: #166534;
    }
    .pos-switch-ctrl {
        position: relative;
        flex: 0 0 auto;
        width: 40px;
        height: 22px;
        display: inline-block;
    }
    .pos-switch-ctrl input {
        opacity: 0;
        width: 0;
        height: 0;
        margin: 0 !important;
    }
    .pos-switch-track {
        position: absolute;
        inset: 0;
        border-radius: 999px;
        background: #cbd5e1;
        transition: background 0.18s ease;
    }
    .pos-switch-track::before {
        content: "";
        position: absolute;
        width: 16px;
        height: 16px;
        left: 3px;
        top: 3px;
        border-radius: 50%;
        background: #ffffff;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.22);
        transition: transform 0.18s ease;
    }
    .pos-switch-ctrl input:checked + .pos-switch-track {
        background: #16a34a;
    }
    .pos-switch-ctrl input:checked + .pos-switch-track::before {
        transform: translateX(18px);
    }

    .pos-wa-quick-row {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        margin-bottom: 10px;
    }
    .pos-wa-chip-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 34px;
        padding: 0 10px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.15s ease, border-color 0.15s ease;
    }
    .pos-wa-chip-btn:hover {
        background: #e2e8f0;
        border-color: #94a3b8;
    }
    #modal-pos-whatsapp .button.btn {
        height: 38px !important;
        min-height: 38px !important;
        line-height: 38px !important;
        border-radius: 7px !important;
        border: none !important;
    }
    #modal-pos-whatsapp .button.btn .button__icon {
        min-width: 34px;
        padding: 0 9px !important;
    }
    @media (max-width: 520px) {
        #modal-pos-whatsapp .modal-footer {
            display: grid !important;
            grid-template-columns: auto minmax(0, 1fr) !important;
            gap: 8px !important;
        }
        #modal-pos-whatsapp .modal-footer .button.btn {
            width: 100% !important;
        }
        #modal-pos-whatsapp .modal-footer .button.btn .button__text2 {
            padding: 0 10px !important;
            font-size: 12px !important;
        }
    }

    /* ==========================================================================
       Grids Internos dos Modais Ferramentas e Configurações (sem .span*)
       ========================================================================== */
    .pos-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px 14px;
    }
    .pos-grid-4 {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px 12px;
    }
    @media (max-width: 720px) {
        .pos-grid-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 540px) {
        .pos-grid-2,
        .pos-grid-4 {
            grid-template-columns: minmax(0, 1fr);
        }
    }
    .pos-field-col {
        min-width: 0;
    }
    .pos-field-col label {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 4px;
        color: #334155;
    }
    .pos-field-col label i {
        position: static !important;
        float: none !important;
        margin: 0 !important;
        line-height: 1 !important;
        flex-shrink: 0;
    }
    #modal-pos-ferramentas input:not([type="checkbox"]):not([type="radio"]),
    #modal-pos-ferramentas select,
    #modal-pos-ferramentas textarea,
    #modal-pos-config input:not([type="checkbox"]):not([type="radio"]),
    #modal-pos-config select,
    #modal-pos-config textarea {
        width: 100% !important;
        margin: 0 !important;
        border-radius: 9px !important;
        border: 1px solid #cbd5e1 !important;
        background-color: #f8fafc !important;
        color: #0f172a !important;
        font-size: 13px !important;
        padding: 7px 11px !important;
        box-sizing: border-box !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
    }
    #modal-pos-ferramentas input:not([type="checkbox"]):not([type="radio"]),
    #modal-pos-config input:not([type="checkbox"]):not([type="radio"]) {
        height: 38px !important;
    }
    #modal-pos-ferramentas select,
    #modal-pos-config select {
        height: 38px !important;
        line-height: 1.35 !important;
        padding: 0 32px 0 11px !important;
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 10px center !important;
        background-size: 14px 14px !important;
        cursor: pointer;
    }
    #modal-pos-ferramentas textarea,
    #modal-pos-config textarea {
        height: auto !important;
        line-height: 1.45;
        resize: vertical;
    }
    #modal-pos-ferramentas input:not([type="checkbox"]):not([type="radio"]):focus,
    #modal-pos-ferramentas select:focus,
    #modal-pos-ferramentas textarea:focus,
    #modal-pos-config input:not([type="checkbox"]):not([type="radio"]):focus,
    #modal-pos-config select:focus,
    #modal-pos-config textarea:focus {
        background-color: #ffffff !important;
        border-color: #48C0C0 !important;
        outline: none !important;
        box-shadow: 0 0 0 3px rgba(72, 192, 192, 0.16) !important;
    }

    /* Cabeçalho clean com subtítulo e mini-tiles do Raio-X / Avaliação / Cupom */
    .pos-m-subtitulo {
        font-size: 11.5px;
        font-weight: 500;
        color: #cbd5e1;
        margin-top: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .pos-rx-kpis {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 9px;
        margin-bottom: 12px;
    }
    @media (max-width: 680px) {
        .pos-rx-kpis {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    .pos-rx-tile {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 9px 11px;
        min-width: 0;
    }
    .pos-rx-tile small {
        display: block;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
        margin-bottom: 3px;
    }
    .pos-rx-tile strong {
        display: block;
        font-size: 13.5px;
        font-weight: 800;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .pos-rx-tile strong.is-green { color: #16a34a; }

    .pos-star-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 10px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        margin-bottom: 12px;
    }
    .pos-star-picker {
        display: inline-flex;
        gap: 6px;
        font-size: 27px;
        cursor: pointer;
    }
    .pos-star-picker i {
        color: #cbd5e1;
        transition: color 0.15s, transform 0.1s;
    }
    .pos-star-picker i.active,
    .pos-star-picker i:hover {
        color: #f59e0b;
        transform: scale(1.08);
    }
    .pos-star-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 11px;
        border-radius: 999px;
        background: #fef3c7;
        color: #92400e;
        font-size: 12px;
        font-weight: 800;
    }
    .pos-switch-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        margin-top: 8px;
    }
    .pos-switch-grid-2 .pos-switch-row {
        margin: 0 !important;
    }
    @media (max-width: 640px) {
        .pos-switch-grid-2 {
            grid-template-columns: minmax(0, 1fr);
        }
    }
    .pos-cupom-ticket {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding: 10px 14px;
        margin-bottom: 12px;
        border-radius: 10px;
        border: 1.5px dashed #a78bfa;
        background: #f5f3ff;
        color: #4c1d95;
    }
    .pos-cupom-ticket.is-usado {
        border-color: #cbd5e1;
        background: #f1f5f9;
        color: #64748b;
    }
    .pos-cupom-ticket-code {
        font-size: 16px;
        font-weight: 800;
        letter-spacing: 0.5px;
    }
    .pos-cupom-ticket-meta {
        font-size: 12px;
        font-weight: 600;
    }
    .pos-msg-sent-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        background: #dcfce7;
        color: #15803d;
        font-size: 10.5px;
        font-weight: 700;
        margin-left: auto;
    }
    .pos-cfg-restore-btn {
        margin-left: auto;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 11px;
        font-weight: 700;
        text-transform: none;
        cursor: pointer;
    }
    .pos-cfg-restore-btn:hover {
        background: #e2e8f0;
    }

    .pos-modal-footer-left,
    .pos-modal-footer-right {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }
    .pos-modal-btn-row {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        justify-content: flex-end;
        margin-top: 8px;
    }
    .pos-modal-tabs {
        display: flex;
        flex-wrap: nowrap;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        gap: 6px;
        margin-bottom: 14px;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 10px;
        cursor: grab;
        user-select: none;
        touch-action: pan-x;
    }
    .pos-modal-tabs.is-dragging {
        cursor: grabbing;
    }
    .pos-modal-tabs::-webkit-scrollbar {
        display: none;
    }
    .pos-mtab {
        padding: 7px 13px;
        border-radius: 999px;
        background: #e2e8f0;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .pos-mtab.active {
        background: #48C0C0;
        color: #0f172a;
    }
    .pos-mpane {
        display: none;
    }
    .pos-mpane.active {
        display: block;
    }
    .pos-box-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 13px 15px;
        margin-bottom: 12px;
    }
    .pos-box-card h6 {
        margin: 0 0 8px 0;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        color: #475569;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .pos-inline-edit-tel {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        margin-left: 6px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #2563eb;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
    }
    .pos-inline-edit-tel:hover {
        background: #eff6ff;
        border-color: #93c5fd;
    }
    .pos-star-picker-legacy-unused { display: none; }

    /* Sincronização de retorno com Agenda & Modal de Relatório */
    .pos-agenda-sync-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin: 8px 0 6px;
        padding: 8px 10px;
        border-radius: 8px;
        background: #f5f3ff;
        border: 1px solid #ddd6fe;
    }
    .pos-agenda-btn-inline {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 11px;
        border-radius: 7px;
        border: 1px solid #7c3aed;
        background: #7c3aed;
        color: #ffffff !important;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none !important;
    }
    .pos-agenda-btn-inline:hover {
        background: #6d28d9;
    }
    .pos-agenda-ok-link {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #047857 !important;
        font-size: 11.5px;
        font-weight: 700;
        text-decoration: none !important;
    }

    .pos-rel-periods {
        display: flex;
        flex-wrap: nowrap;
        gap: 6px;
        overflow-x: auto;
        scrollbar-width: none;
        margin-bottom: 12px;
    }
    .pos-rel-periods::-webkit-scrollbar { display: none; }
    .pos-rel-period-btn {
        flex: 0 0 auto;
        padding: 6px 13px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
    }
    .pos-rel-period-btn.active {
        background: #2D335B;
        border-color: #2D335B;
        color: #ffffff;
    }
    .pos-rel-kpis {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 12px;
    }
    @media (max-width: 680px) {
        .pos-rel-kpis {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    .pos-rel-kpi {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 12px;
        min-width: 0;
    }
    .pos-rel-kpi small {
        display: block;
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 3px;
    }
    .pos-rel-kpi strong {
        display: block;
        font-size: 19px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
    }
    .pos-rel-kpi span {
        display: block;
        font-size: 11px;
        color: #64748b;
        margin-top: 2px;
    }
    .pos-rel-bar-row {
        display: grid;
        grid-template-columns: 42px minmax(0, 1fr) 36px;
        align-items: center;
        gap: 8px;
        margin-bottom: 6px;
        font-size: 12px;
        font-weight: 700;
    }
    .pos-rel-bar-track {
        height: 10px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
    }
    .pos-rel-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #f59e0b, #fbbf24);
        transition: width 0.25s ease;
    }
    .pos-rel-tec-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }
    .pos-rel-tec-table th,
    .pos-rel-tec-table td {
        padding: 7px 8px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }
    .pos-rel-tec-cards {
        display: none;
        gap: 8px;
    }
    .pos-rel-tec-card {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 9px 11px;
        font-size: 12px;
        background: #f8fafc;
    }
    @media (max-width: 600px) {
        .pos-rel-tec-table-wrap { display: none; }
        .pos-rel-tec-cards { display: grid; grid-template-columns: minmax(0, 1fr); }
        #modal-pos-relatorio .modal-footer {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
        #modal-pos-relatorio .modal-footer .button.btn {
            width: 100% !important;
        }
    }
    .pos-rel-av-item {
        padding: 8px 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 12px;
    }
    .pos-rel-av-item:last-child { border-bottom: none; }

    @media (max-width: 768px) {
        #modal-pos-ferramentas .modal-body,
        #modal-pos-config .modal-body,
        #modal-pos-relatorio .modal-body {
            padding: 12px !important;
        }
        #modal-pos-ferramentas .modal-footer,
        #modal-pos-config .modal-footer {
            flex-direction: column;
            align-items: stretch !important;
            padding: 10px 12px !important;
            gap: 6px;
        }
        .pos-modal-footer-left,
        .pos-modal-footer-right {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        #modal-pos-ferramentas .modal-footer .button,
        #modal-pos-ferramentas .modal-footer a.button,
        #modal-pos-config .modal-footer .button,
        .pos-modal-btn-row .button,
        #form-pos-avaliacao button[type="submit"],
        #form-pos-cupom button[type="submit"] {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
        }
        .pos-modal-btn-row {
            flex-direction: column;
            align-items: stretch;
        }
    }

    /* ==========================================================================
       Tema Escuro (.is-dark) — Paridade Visual Completa
       ========================================================================== */
    .pos-wrapper.is-dark .pos-header-title .icon,
    .pos-wrapper.is-dark .pos-header-title h5 {
        color: #f1f5f9 !important;
    }
    .pos-wrapper.is-dark .pos-kpi-card,
    .pos-wrapper.is-dark .pos-filter-bar,
    .pos-wrapper.is-dark .pos-m-card {
        background: #1e2433;
        border-color: #2f384c;
        color: #e2e8f0;
    }
    .pos-wrapper.is-dark .pos-kpi-info strong.kpi-value,
    .pos-wrapper.is-dark .pos-nome-cliente,
    .pos-wrapper.is-dark .pos-m-cliente {
        color: #f1f5f9;
    }
    .pos-wrapper.is-dark .pos-m-os-id {
        color: #93c5fd;
    }
    .pos-wrapper.is-dark .pos-m-aparelho,
    .pos-wrapper.is-dark .pos-resumo-inline,
    .pos-wrapper.is-dark .pos-kpi-info span.kpi-label,
    .pos-wrapper.is-dark .pos-kpi-info small.kpi-sub {
        color: #94a3b8;
    }
    .pos-wrapper.is-dark .pos-tab-btn {
        background: #273043;
        border-color: #364158;
        color: #cbd5e1;
    }
    .pos-wrapper.is-dark .pos-tab-btn.active {
        background: #48C0C0;
        border-color: #48C0C0;
        color: #0f172a !important;
    }
    .pos-wrapper.is-dark .pos-tab-btn.active i {
        color: #0f172a;
    }
    .pos-wrapper.is-dark .pos-tab-btn.active .pos-tab-count {
        background: rgba(15, 23, 42, 0.16);
        color: #0f172a;
    }
    .pos-wrapper.is-dark .pos-detalhe-item {
        background: #22293a;
        border-color: #343e54;
    }
    .pos-wrapper.is-dark .pos-detalhe-val {
        color: #e2e8f0;
    }
    .pos-wrapper.is-dark .pos-m-footer {
        border-top-color: #2f384c;
    }
    .pos-wrapper.is-dark .pos-m-action-btn.is-tools {
        background: #273043;
        color: #e2e8f0 !important;
        border-color: #3b4761;
    }
    .pos-wrapper.is-dark .pos-phone-ok-chip {
        background: rgba(22, 163, 74, 0.16);
        border-color: rgba(74, 222, 128, 0.3);
        color: #86efac;
    }
    .pos-wrapper.is-dark .pos-no-phone-chip {
        background: rgba(245, 158, 11, 0.18);
        border-color: rgba(251, 191, 36, 0.35);
        color: #fcd34d;
    }

    #modal-pos-whatsapp.is-dark,
    #modal-pos-ferramentas.is-dark,
    #modal-pos-config.is-dark,
    #modal-pos-relatorio.is-dark {
        background: #1e2433;
        border-color: #343e54;
        color: #e2e8f0;
    }
    #modal-pos-whatsapp.is-dark .modal-header,
    #modal-pos-whatsapp.is-dark .modal-body,
    #modal-pos-whatsapp.is-dark .modal-footer,
    #modal-pos-ferramentas.is-dark .modal-body,
    #modal-pos-ferramentas.is-dark .modal-footer,
    #modal-pos-config.is-dark .modal-body,
    #modal-pos-config.is-dark .modal-footer,
    #modal-pos-relatorio.is-dark .modal-body,
    #modal-pos-relatorio.is-dark .modal-footer {
        background: #1e2433 !important;
        border-color: #2f384c !important;
        color: #e2e8f0 !important;
    }
    #modal-pos-whatsapp.is-dark .pos-wa-head-titles h4,
    #modal-pos-relatorio.is-dark .pos-rel-kpi strong {
        color: #f8fafc;
    }
    #modal-pos-whatsapp.is-dark .pos-wa-head-meta,
    #modal-pos-whatsapp.is-dark .pos-wa-field label,
    #modal-pos-ferramentas.is-dark .pos-box-card h6,
    #modal-pos-config.is-dark .pos-box-card h6,
    #modal-pos-relatorio.is-dark .pos-box-card h6,
    #modal-pos-ferramentas.is-dark .pos-field-col label,
    #modal-pos-config.is-dark .pos-field-col label,
    #modal-pos-relatorio.is-dark .pos-rel-kpi small,
    #modal-pos-relatorio.is-dark .pos-rel-kpi span {
        color: #cbd5e1;
    }
    #modal-pos-whatsapp.is-dark .pos-wa-type-pill,
    #modal-pos-whatsapp.is-dark .pos-wa-chip-btn,
    #modal-pos-whatsapp.is-dark .pos-switch-row,
    #modal-pos-ferramentas.is-dark .pos-box-card,
    #modal-pos-config.is-dark .pos-box-card,
    #modal-pos-relatorio.is-dark .pos-box-card,
    #modal-pos-relatorio.is-dark .pos-rel-kpi,
    #modal-pos-relatorio.is-dark .pos-rel-period-btn,
    #modal-pos-relatorio.is-dark .pos-rel-tec-card,
    #modal-pos-ferramentas.is-dark .pos-mtab {
        background: #273043;
        border-color: #364158;
        color: #e2e8f0;
    }
    #modal-pos-relatorio.is-dark .pos-rel-period-btn.active {
        background: #48C0C0;
        border-color: #48C0C0;
        color: #0f172a;
    }
    #modal-pos-relatorio.is-dark .pos-rel-bar-track {
        background: #364158;
    }
    #modal-pos-relatorio.is-dark .pos-rel-tec-table th,
    #modal-pos-relatorio.is-dark .pos-rel-tec-table td,
    #modal-pos-relatorio.is-dark .pos-rel-av-item {
        border-color: #364158;
    }
    #modal-pos-ferramentas.is-dark .pos-agenda-sync-bar {
        background: rgba(124, 58, 237, 0.16);
        border-color: rgba(167, 139, 250, 0.35);
    }
    #modal-pos-ferramentas.is-dark .pos-rx-tile,
    #modal-pos-ferramentas.is-dark .pos-switch-row,
    #modal-pos-config.is-dark .pos-cfg-restore-btn {
        background: #273043;
        border-color: #364158;
        color: #e2e8f0;
    }
    #modal-pos-ferramentas.is-dark .pos-rx-tile strong:not(.is-green) {
        color: #f8fafc;
    }
    #modal-pos-ferramentas.is-dark .pos-rx-tile small,
    #modal-pos-ferramentas.is-dark .pos-switch-text {
        color: #cbd5e1;
    }
    #modal-pos-ferramentas.is-dark .pos-star-card {
        background: rgba(245, 158, 11, 0.14);
        border-color: rgba(251, 191, 36, 0.32);
    }
    #modal-pos-ferramentas.is-dark .pos-cupom-ticket {
        background: rgba(124, 58, 237, 0.18);
        border-color: rgba(167, 139, 250, 0.4);
        color: #ddd6fe;
    }
    #modal-pos-ferramentas.is-dark .pos-cupom-ticket.is-usado {
        background: #273043;
        border-color: #475569;
        color: #94a3b8;
    }
    #modal-pos-whatsapp.is-dark .pos-wa-type-pill.active {
        background: #48C0C0;
        border-color: #48C0C0;
        color: #0f172a;
    }
    #modal-pos-whatsapp.is-dark .pos-switch-row.is-highlight {
        background: rgba(22, 163, 74, 0.16);
        border-color: rgba(74, 222, 128, 0.35);
    }
    #modal-pos-whatsapp.is-dark .pos-switch-row.is-highlight .pos-switch-text {
        color: #86efac;
    }
    #modal-pos-whatsapp.is-dark .pos-switch-text {
        color: #e2e8f0;
    }
    #modal-pos-whatsapp.is-dark #pos-wa-telefone,
    #modal-pos-whatsapp.is-dark #pos-wa-mensagem,
    #modal-pos-ferramentas.is-dark input:not([type="checkbox"]),
    #modal-pos-ferramentas.is-dark select,
    #modal-pos-ferramentas.is-dark textarea,
    #modal-pos-config.is-dark input:not([type="checkbox"]),
    #modal-pos-config.is-dark select,
    #modal-pos-config.is-dark textarea {
        background-color: #141925 !important;
        border-color: #3b4761 !important;
        color: #f1f5f9 !important;
    }
    #modal-pos-ferramentas.is-dark select,
    #modal-pos-config.is-dark select {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
    }
    #modal-pos-ferramentas.is-dark .pos-inline-edit-tel {
        background: #1e293b;
        border-color: #3b4761;
        color: #7dd3fc;
    }
    #modal-pos-ferramentas.is-dark .pos-inline-edit-tel:hover {
        background: #273549;
        border-color: #48C0C0;
        color: #bae6fd;
    }
    #modal-pos-config.is-dark code {
        background: #141925;
        color: #7dd3fc;
        border: 1px solid #334155;
        padding: 1px 5px;
        border-radius: 4px;
    }
    #modal-pos-whatsapp.is-dark .pos-wa-missing-box {
        background: rgba(245, 158, 11, 0.14);
        border-color: rgba(251, 191, 36, 0.35);
        color: #fde68a;
    }
</style>

<div class="new122 pos-wrapper<?= $isDarkThemePos ? ' is-dark' : '' ?>">
    <div class="widget-title pos-header-bar">
        <div class="pos-header-title">
            <span class="icon"><i class="bx bx-heart-circle" style="font-size:18px;"></i></span>
            <h5>Central de Acompanhamento e Pós-Serviço</h5>
        </div>
        <div class="pos-header-actions">
            <button type="button" class="button btn btn-mini btn-info" id="btn-abrir-relatorio-pos" style="margin: 0;">
                <span class="button__icon"><i class="bx bx-bar-chart-alt-2"></i></span>
                <span class="button__text2">Relatório</span>
            </button>
            <button type="button" class="button btn btn-mini btn-inverse" id="btn-abrir-config-pos" style="margin: 0;">
                <span class="button__icon"><i class="bx bx-cog"></i></span>
                <span class="button__text2">Configurações</span>
            </button>
        </div>
    </div>

    <!-- KPIs de Relacionamento e Pós-Venda -->
    <div class="pos-kpi-grid">
        <a href="<?= site_url('pos_servico?janela=elegiveis&status=pendente') ?>" class="pos-kpi-card kpi-amber">
            <div class="pos-kpi-info">
                <span class="kpi-label">Aguardando Contato</span>
                <strong class="kpi-value" id="kpi-pendentes"><?= (int) $stats['pendentes_7dias'] ?></strong>
                <small class="kpi-sub">Concluídas entre <?= $diasMinCfg ?> e <?= $diasMaxCfg ?> dias não verificadas</small>
            </div>
            <div class="pos-kpi-icon"><i class="bx bx-time-five"></i></div>
        </a>

        <a href="<?= site_url('pos_servico?janela=todas&status=verificado') ?>" class="pos-kpi-card kpi-green">
            <div class="pos-kpi-info">
                <span class="kpi-label">Clientes Verificados</span>
                <strong class="kpi-value" id="kpi-verificados"><?= (int) $stats['verificados'] ?></strong>
                <small class="kpi-sub">Pós-serviço concluído nos últimos <?= $diasMaxCfg ?> dias</small>
            </div>
            <div class="pos-kpi-icon"><i class="bx bx-check-double"></i></div>
        </a>

        <a href="<?= site_url('pos_servico?janela=todas&status=todos') ?>" class="pos-kpi-card kpi-star">
            <div class="pos-kpi-info">
                <span class="kpi-label">Satisfação Média</span>
                <strong class="kpi-value" id="kpi-media"><?= $stats['media_avaliacao'] > 0 ? number_format($stats['media_avaliacao'], 1, ',', '.') . ' ★' : '—' ?></strong>
                <small class="kpi-sub"><?= (int) $stats['total_avaliacoes'] ?> avaliações nos últimos <?= $diasMaxCfg ?> dias</small>
            </div>
            <div class="pos-kpi-icon"><i class="bx bxs-star"></i></div>
        </a>

        <a href="<?= site_url('pos_servico?janela=todas&status=com_cupom') ?>" class="pos-kpi-card kpi-purple">
            <div class="pos-kpi-info">
                <span class="kpi-label">Cupons de Retorno</span>
                <strong class="kpi-value" id="kpi-cupons"><?= (int) $stats['total_cupons'] ?></strong>
                <small class="kpi-sub"><?= (int) $stats['cupons_resgatados'] ?> resgatados nos últimos <?= $diasMaxCfg ?> dias</small>
            </div>
            <div class="pos-kpi-icon"><i class="bx bxs-coupon"></i></div>
        </a>
    </div>

    <!-- Barra de Filtros Rápidos e Pesquisa -->
    <div class="pos-filter-bar">
        <div class="pos-tabs-rail-wrap">
            <div class="pos-tabs-group" id="posFilterPills">
                <a href="<?= site_url('pos_servico?janela=elegiveis&status=pendente') ?>"
                   class="pos-tab-btn <?= ($filtro_janela === 'elegiveis' && $filtro_status === 'pendente') ? 'active' : '' ?>">
                    <i class="bx bx-bell"></i> Pendentes
                    <span class="pos-tab-count"><?= (int) $stats['pendentes_7dias'] ?></span>
                </a>
                <a href="<?= site_url('pos_servico?janela=elegiveis&status=todos') ?>"
                   class="pos-tab-btn <?= ($filtro_janela === 'elegiveis' && $filtro_status === 'todos') ? 'active' : '' ?>">
                    <i class="bx bx-calendar-check"></i> Elegíveis
                </a>
                <a href="<?= site_url('pos_servico?janela=todas&status=verificado') ?>"
                   class="pos-tab-btn <?= ($filtro_status === 'verificado') ? 'active' : '' ?>">
                    <i class="bx bx-check-circle"></i> Verificados
                    <span class="pos-tab-count"><?= (int) $stats['verificados'] ?></span>
                </a>
                <a href="<?= site_url('pos_servico?janela=recentes&status=todos') ?>"
                   class="pos-tab-btn <?= ($filtro_janela === 'recentes') ? 'active' : '' ?>">
                    <i class="bx bx-hourglass"></i> Recentes
                    <span class="pos-tab-count"><?= (int) $stats['aguardando_prazo'] ?></span>
                </a>
                <a href="<?= site_url('pos_servico?janela=todas&status=com_cupom') ?>"
                   class="pos-tab-btn <?= ($filtro_status === 'com_cupom') ? 'active' : '' ?>">
                    <i class="bx bxs-discount"></i> Com Cupom
                    <span class="pos-tab-count"><?= (int) $stats['total_cupons'] ?></span>
                </a>
                <a href="<?= site_url('pos_servico?janela=todas&status=com_retorno') ?>"
                   class="pos-tab-btn <?= ($filtro_status === 'com_retorno') ? 'active' : '' ?>">
                    <i class="bx bx-calendar-event"></i> Retornos
                    <span class="pos-tab-count"><?= (int) ($stats['com_retorno'] ?? 0) ?></span>
                </a>
                <a href="<?= site_url('pos_servico?janela=todas&status=sem_telefone') ?>"
                   class="pos-tab-btn <?= ($filtro_status === 'sem_telefone') ? 'active' : '' ?>">
                    <i class="bx bx-phone-off"></i> Sem Telefone
                    <span class="pos-tab-count" id="pill-count-sem-tel"><?= (int) ($stats['sem_telefone'] ?? 0) ?></span>
                </a>
                <a href="<?= site_url('pos_servico?janela=todas&status=ignorado') ?>"
                   class="pos-tab-btn <?= ($filtro_status === 'ignorado') ? 'active' : '' ?>">
                    <i class="bx bx-archive"></i> Arquivados
                    <span class="pos-tab-count" id="pill-count-arquivados"><?= (int) ($stats['arquivados'] ?? 0) ?></span>
                </a>
                <a href="<?= site_url('pos_servico?janela=todas&status=todos') ?>"
                   class="pos-tab-btn <?= ($filtro_janela === 'todas' && $filtro_status === 'todos') ? 'active' : '' ?>">
                    <i class="bx bx-list-ul"></i> Últimos <?= $diasMaxCfg ?> Dias
                </a>
            </div>
        </div>

        <form method="get" action="<?= site_url('pos_servico') ?>" class="pos-search-form">
            <input type="hidden" name="janela" value="<?= htmlspecialchars($filtro_janela) ?>">
            <input type="hidden" name="status" value="<?= htmlspecialchars($filtro_status) ?>">
            <input type="text" name="pesquisa" placeholder="Cliente, Nº OS, Aparelho ou Cupom..." value="<?= htmlspecialchars($filtro_pesquisa) ?>">
            <button type="submit" class="pos-btn-search" title="Pesquisar">
                <i class="bx bx-search-alt"></i>
            </button>
        </form>
    </div>

    <!-- ==========================================================================
         VISÃO DESKTOP (> 960px): Tabela Compacta com Linha Expansível
         ========================================================================== -->
    <div class="widget-box pos-desktop-view">
        <div class="widget-content nopadding">
            <table class="table table-bordered table-custom table-pos-fixed">
                <thead>
                    <tr>
                        <th class="col-os">Nº OS</th>
                        <th class="col-nome">Cliente / Aparelho</th>
                        <th class="col-dias">Faturada há</th>
                        <th class="col-status">Status</th>
                        <th class="col-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($results)) : ?>
                        <tr>
                            <td colspan="5" style="padding: 24px !important; color: #64748b; white-space: normal !important;">
                                <i class="bx bx-info-circle" style="font-size: 18px; vertical-align: middle;"></i>
                                Nenhuma Ordem de Serviço encontrada para este filtro. Assim que uma OS faturada completar <?= $diasMinCfg ?> dias, ela aparecerá automaticamente aqui e no popup do rodapé.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($results as $r) :
                            $osId = (int) $r->idOs;
                            $isFocused = ! empty($focus_os_id) && $osId === (int) $focus_os_id;
                            $servicos = ! empty($r->lista_servicos)
                                ? $r->lista_servicos
                                : (! empty($r->lista_produtos) ? $r->lista_produtos : trim(strip_tags(html_entity_decode((string) $r->defeito, ENT_QUOTES, 'UTF-8'))));
                            $aparelho = ! empty($r->modelo_aparelho)
                                ? $r->modelo_aparelho
                                : (! empty($r->checklist_modelo)
                                    ? $r->checklist_modelo
                                    : trim(strip_tags(html_entity_decode((string) $r->descricaoProduto, ENT_QUOTES, 'UTF-8'))));
                            if ($aparelho === '') {
                                $aparelho = $servicos !== '' ? $servicos : 'Atendimento técnico';
                            }

                            $telInfo = pos_fmt_zap($r->celular_cliente ?? '', $r->telefone_cliente ?? '');
                            $zapDisplay = $telInfo['valido'] ? $telInfo['display'] : 'Sem telefone';
                            $retornoDataSql = ! empty($r->retorno_agendado_data) ? (string) $r->retorno_agendado_data : '';
                            $retornoNaAgenda = ! empty($r->retorno_agenda_evento_id) && (int) $r->retorno_agenda_evento_id > 0;

                            $garantiaBadge = '<span style="color:#94a3b8;">Sem garantia</span>';
                            if (! empty($r->garantia) && is_numeric($r->garantia) && (int) $r->garantia > 0 && ! empty($r->dataFinal)) {
                                $vencTs = strtotime($r->dataFinal . ' +' . (int) $r->garantia . ' days');
                                $diasRestGarantia = (int) floor(($vencTs - strtotime(date('Y-m-d'))) / 86400);
                                if ($diasRestGarantia >= 0) {
                                    $garantiaBadge = '<span class="badge" style="background:#0d9488;">Ativa (' . $diasRestGarantia . 'd)</span>';
                                } else {
                                    $garantiaBadge = '<span class="badge" style="background:#94a3b8;">Expirada</span>';
                                }
                            }

                            $diasFat = max(0, (int) $r->dias_faturado);
                            $dataConcFmt = $r->data_conclusao ? date('d/m/Y', strtotime($r->data_conclusao)) : '—';

                            $stClass = 'pos-status-pendente';
                            $stIcon = 'bx-time';
                            $stLabel = 'Não Verificado';
                            if ($r->status === 'verificado') {
                                $stClass = 'pos-status-verificado';
                                $stIcon = 'bx-check-circle';
                                $stLabel = 'Verificado';
                            } elseif ($r->status === 'ignorado') {
                                $stClass = 'pos-status-ignorado';
                                $stIcon = 'bx-archive';
                                $stLabel = 'Arquivado';
                            }
                            ?>
                            <tr id="pos-row-<?= $osId ?>" class="<?= $isFocused ? 'pos-row-focus' : '' ?>" data-os-id="<?= $osId ?>">
                                <td class="col-os">
                                    <a href="<?= site_url('os/visualizar/' . $osId) ?>" style="font-weight: 800; color: #2D335B;">
                                        #<?= $osId ?>
                                    </a>
                                </td>

                                <td class="col-nome">
                                    <div class="pos-main-row">
                                        <div class="pos-nome-left">
                                            <a href="<?= site_url('clientes/visualizar/' . (int) $r->idClientes) ?>" class="pos-nome-cliente" title="<?= htmlspecialchars($r->nomeCliente) ?>">
                                                <?= htmlspecialchars($r->nomeCliente) ?>
                                            </a>
                                            <span class="pos-resumo-inline" title="<?= htmlspecialchars($aparelho . ($servicos ? ' - ' . $servicos : '')) ?>">
                                                • <i class="bx bx-mobile-alt" style="color:#48C0C0;"></i> <?= htmlspecialchars($aparelho) ?>
                                            </span>
                                            <div class="pos-inline-badges">
                                                <span data-pos-phone-os="<?= $osId ?>">
                                                    <?php if (! $telInfo['valido']) : ?>
                                                        <button type="button" class="pos-no-phone-chip btn-acao-whats" data-os="<?= $osId ?>" data-tipo="feedback" title="Cliente sem telefone cadastrado. Clique para cadastrar e enviar no WhatsApp.">
                                                            <i class="bx bx-phone-off"></i> Sem telefone
                                                        </button>
                                                    <?php endif; ?>
                                                </span>

                                                <span class="pos-envios-wrap" data-pos-envios-os="<?= $osId ?>">
                                                    <?php if (! empty($r->enviado_feedback_em)) : ?>
                                                        <span class="pos-envio-pill" title="Feedback enviado em <?= date('d/m/Y H:i', strtotime($r->enviado_feedback_em)) ?>">Feedback ✓</span>
                                                    <?php endif; ?>
                                                    <?php if (! empty($r->enviado_google_em)) : ?>
                                                        <span class="pos-envio-pill is-google" title="Google/Insta enviado em <?= date('d/m/Y H:i', strtotime($r->enviado_google_em)) ?>">Google ✓</span>
                                                    <?php endif; ?>
                                                    <?php if (! empty($r->enviado_cupom_em)) : ?>
                                                        <span class="pos-envio-pill is-cupom" title="Cupom enviado em <?= date('d/m/Y H:i', strtotime($r->enviado_cupom_em)) ?>">Cupom ✓</span>
                                                    <?php endif; ?>
                                                </span>

                                                <?php if (! empty($r->avaliacao_nota)) : ?>
                                                    <span class="pos-stars-inline" title="Avaliação: <?= (int) $r->avaliacao_nota ?> estrelas">
                                                        <?= (int) $r->avaliacao_nota ?>★
                                                    </span>
                                                <?php endif; ?>
                                                <span id="badge-cupom-inline-<?= $osId ?>">
                                                    <?php if (! empty($r->cupom_codigo)) : ?>
                                                        <span class="pos-cupom-tag <?= $r->cupom_utilizado ? 'usado' : '' ?> btn-abrir-ferramentas"
                                                              data-os="<?= $osId ?>" data-tab="cupom"
                                                              title="Cupom do cliente: <?= htmlspecialchars($r->cupom_codigo) ?>">
                                                            <i class="bx bxs-coupon"></i> <?= htmlspecialchars($r->cupom_codigo) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </span>

                                                <span data-pos-retorno-os="<?= $osId ?>">
                                                    <?php if ($retornoDataSql !== '') : ?>
                                                        <button type="button"
                                                                class="pos-retorno-pill <?= $retornoNaAgenda ? 'is-na-agenda' : 'btn-lancar-retorno-direto' ?>"
                                                                data-os="<?= $osId ?>"
                                                                data-data="<?= htmlspecialchars($retornoDataSql) ?>"
                                                                data-motivo="<?= htmlspecialchars((string) ($r->retorno_agendado_motivo ?? '')) ?>"
                                                                title="<?= $retornoNaAgenda ? 'Retorno já lançado na Agenda & Fluxos' : 'Clique para lançar este retorno na Agenda & Fluxos' ?>">
                                                            <i class="bx <?= $retornoNaAgenda ? 'bx-calendar-check' : 'bx-calendar-plus' ?>"></i>
                                                            Retorno <?= date('d/m', strtotime($retornoDataSql)) ?>
                                                        </button>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        </div>
                                        <button type="button" class="btn-toggle-detalhe <?= $isFocused ? 'active' : '' ?>" data-os="<?= $osId ?>" title="Ver detalhes do aparelho, serviço, garantia, avaliação e cupom">
                                            <i class="bx bx-chevron-down"></i>
                                        </button>
                                    </div>
                                </td>

                                <td class="col-dias">
                                    <span class="pos-days-tag <?= $diasFat >= $diasMinCfg ? 'pos-days-due' : 'pos-days-ok' ?>" title="Concluída em <?= $dataConcFmt ?>">
                                        <?= $diasFat === 0 ? 'Hoje' : $diasFat . ' dias' ?>
                                    </span>
                                </td>

                                <td class="col-status">
                                    <button type="button"
                                            class="pos-status-pill <?= $stClass ?> btn-toggle-status"
                                            data-os="<?= $osId ?>"
                                            data-pos-status-os="<?= $osId ?>"
                                            data-status="<?= htmlspecialchars($r->status) ?>"
                                            title="Clique para alternar entre Não Verificado e Verificado">
                                        <i class="bx <?= $stIcon ?>"></i>
                                        <span class="st-text"><?= $stLabel ?></span>
                                    </button>
                                </td>

                                <td class="col-acoes mapos-dots-cell">
                                    <div class="mapos-dots-wrap">
                                        <button type="button" class="btn-mapos-dots" title="Ações e Ferramentas" aria-label="Ações da O.S. #<?= $osId ?>" aria-expanded="false">
                                            <i class="bx bx-dots-vertical-rounded"></i>
                                        </button>
                                        <div class="mapos-dots-menu" role="menu">
                                            <a href="javascript:void(0)" class="mapos-dots-item is-zap btn-acao-whats" role="menuitem" data-os="<?= $osId ?>" data-tipo="feedback" title="Enviar mensagem de acompanhamento no WhatsApp">
                                                <i class="bx bxl-whatsapp"></i><span class="mapos-dots-label">Enviar Feedback</span>
                                            </a>
                                            <a href="javascript:void(0)" class="mapos-dots-item is-edit btn-acao-whats" role="menuitem" data-os="<?= $osId ?>" data-tipo="google" title="Solicitar avaliação no Google Maps e postagem no Instagram">
                                                <i class="bx bxs-star"></i><span class="mapos-dots-label">Avaliar Google / Insta</span>
                                            </a>
                                            <a href="javascript:void(0)" class="mapos-dots-item is-extra btn-abrir-ferramentas" role="menuitem" data-os="<?= $osId ?>" data-tab="cupom" title="Cupom de Desconto do Cliente">
                                                <i class="bx bxs-coupon"></i><span class="mapos-dots-label">Cupom de Desconto</span>
                                            </a>
                                            <a href="javascript:void(0)" class="mapos-dots-item is-view btn-abrir-ferramentas" role="menuitem" data-os="<?= $osId ?>" data-tab="raiox" title="Abrir Raio-X, Avaliação, Notas e Mensagens">
                                                <i class="bx bx-slider-alt"></i><span class="mapos-dots-label">Ferramentas &amp; Notas</span>
                                            </a>
                                            <a href="javascript:void(0)" class="mapos-dots-item is-alt btn-arquivar-pos" role="menuitem" data-os="<?= $osId ?>" data-pos-archive-os="<?= $osId ?>" data-status="<?= htmlspecialchars($r->status) ?>" title="<?= $r->status === 'ignorado' ? 'Reativar acompanhamento desta O.S.' : 'Arquivar esta O.S. do acompanhamento' ?>">
                                                <i class="bx <?= $r->status === 'ignorado' ? 'bx-undo' : 'bx-archive-in' ?>"></i><span class="mapos-dots-label"><?= $r->status === 'ignorado' ? 'Reativar' : 'Arquivar' ?></span>
                                            </a>
                                            <a href="<?= site_url('os/visualizar/' . $osId) ?>" class="mapos-dots-item is-a4" role="menuitem" title="Visualizar Ordem de Serviço Completa">
                                                <i class="bx bx-show"></i><span class="mapos-dots-label">Visualizar O.S.</span>
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>

                            <tr class="pos-detalhe-row <?= $isFocused ? 'open' : '' ?>" id="pos-detalhe-row-<?= $osId ?>">
                                <td colspan="5" class="pos-detalhe-cell">
                                    <div class="pos-detalhe-box" id="pos-detalhe-box-<?= $osId ?>" <?= $isFocused ? 'style="display:block;"' : '' ?>>
                                        <div class="pos-detalhe-grid">
                                            <div class="pos-detalhe-item">
                                                <span class="pos-detalhe-label"><i class="bx bx-mobile-alt"></i> Aparelho / Equipamento</span>
                                                <div class="pos-detalhe-val"><strong><?= htmlspecialchars($aparelho) ?></strong></div>
                                            </div>

                                            <div class="pos-detalhe-item">
                                                <span class="pos-detalhe-label"><i class="bx bx-wrench"></i> Serviço / Peças Realizadas</span>
                                                <div class="pos-detalhe-val"><?= htmlspecialchars($servicos ?: 'Não especificado') ?></div>
                                            </div>

                                            <div class="pos-detalhe-item">
                                                <span class="pos-detalhe-label"><i class="bx bxl-whatsapp" style="color:#16a34a;"></i> WhatsApp &amp; Conclusão</span>
                                                <div class="pos-detalhe-val">
                                                    <span data-pos-phone-text-os="<?= $osId ?>"><?= htmlspecialchars($zapDisplay) ?></span> • Concluída em <strong><?= $dataConcFmt ?></strong> (<?= $diasFat ?>d)
                                                </div>
                                            </div>

                                            <div class="pos-detalhe-item">
                                                <span class="pos-detalhe-label"><i class="bx bx-shield-quarter"></i> Garantia</span>
                                                <div class="pos-detalhe-val"><?= $garantiaBadge ?></div>
                                            </div>

                                            <div class="pos-detalhe-item">
                                                <span class="pos-detalhe-label"><i class="bx bxs-star" style="color:#f59e0b;"></i> Avaliação &amp; Notas</span>
                                                <div class="pos-detalhe-val">
                                                    <?php if (! empty($r->avaliacao_nota)) : ?>
                                                        <span class="pos-stars-inline"><?= str_repeat('★', (int) $r->avaliacao_nota) . str_repeat('☆', 5 - (int) $r->avaliacao_nota) ?></span>
                                                    <?php else : ?>
                                                        <span style="color:#94a3b8;">Sem nota</span>
                                                    <?php endif; ?>
                                                    <?php if (! empty($r->avaliacao_comentario) || ! empty($r->anotacoes_internas)) : ?>
                                                        — <span><?= htmlspecialchars($r->avaliacao_comentario ?: $r->anotacoes_internas) ?></span>
                                                    <?php endif; ?>
                                                    <a href="javascript:void(0)" class="btn-abrir-ferramentas" data-os="<?= $osId ?>" data-tab="avaliacao" style="font-size:11px; margin-left:4px; font-weight:600;">
                                                        [Editar nota]
                                                    </a>
                                                </div>
                                            </div>

                                            <div class="pos-detalhe-item">
                                                <span class="pos-detalhe-label"><i class="bx bxs-coupon" style="color:#7c3aed;"></i> Cupom &amp; Retorno</span>
                                                <div class="pos-detalhe-val" id="cell-cupom-<?= $osId ?>">
                                                    <?php if (! empty($r->cupom_codigo)) : ?>
                                                        <span class="pos-cupom-tag <?= $r->cupom_utilizado ? 'usado' : '' ?> btn-abrir-ferramentas"
                                                              data-os="<?= $osId ?>" data-tab="cupom"
                                                              title="Clique para gerenciar ou enviar este cupom">
                                                            <i class="bx bxs-coupon"></i> <?= htmlspecialchars($r->cupom_codigo) ?>
                                                        </span>
                                                    <?php else : ?>
                                                        <button type="button" class="btn btn-mini btn-abrir-ferramentas" data-os="<?= $osId ?>" data-tab="cupom" style="font-size:11px;">
                                                            <i class="bx bx-plus"></i> Gerar Cupom
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if ($retornoDataSql !== '') : ?>
                                                        <div style="margin-top:6px;" data-pos-retorno-os="<?= $osId ?>">
                                                            <button type="button"
                                                                    class="pos-retorno-pill <?= $retornoNaAgenda ? 'is-na-agenda' : 'btn-lancar-retorno-direto' ?>"
                                                                    data-os="<?= $osId ?>"
                                                                    data-data="<?= htmlspecialchars($retornoDataSql) ?>"
                                                                    data-motivo="<?= htmlspecialchars((string) ($r->retorno_agendado_motivo ?? '')) ?>">
                                                                <i class="bx <?= $retornoNaAgenda ? 'bx-calendar-check' : 'bx-calendar-plus' ?>"></i>
                                                                <?= $retornoNaAgenda ? 'Na Agenda • ' : 'Lançar na Agenda • ' ?><?= date('d/m/Y', strtotime($retornoDataSql)) ?>
                                                            </button>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ==========================================================================
         VISÃO MOBILE / ESTREITA (<= 960px): Cards Clean Centralizados
         ========================================================================== -->
    <div class="pos-mobile-view">
        <?php if (empty($results)) : ?>
            <div class="widget-box pos-empty-box">
                <i class="bx bx-info-circle" style="font-size: 20px; vertical-align: middle;"></i>
                Nenhuma Ordem de Serviço encontrada para este filtro. Assim que uma OS faturada completar <?= $diasMinCfg ?> dias, ela aparecerá automaticamente aqui.
            </div>
        <?php else : ?>
            <div class="pos-m-grid">
                <?php foreach ($results as $r) :
                    $osId = (int) $r->idOs;
                    $isFocused = ! empty($focus_os_id) && $osId === (int) $focus_os_id;
                    $servicos = ! empty($r->lista_servicos)
                        ? $r->lista_servicos
                        : (! empty($r->lista_produtos) ? $r->lista_produtos : trim(strip_tags(html_entity_decode((string) $r->defeito, ENT_QUOTES, 'UTF-8'))));
                    $aparelho = ! empty($r->modelo_aparelho)
                        ? $r->modelo_aparelho
                        : (! empty($r->checklist_modelo)
                            ? $r->checklist_modelo
                            : trim(strip_tags(html_entity_decode((string) $r->descricaoProduto, ENT_QUOTES, 'UTF-8'))));
                    if ($aparelho === '') {
                        $aparelho = $servicos !== '' ? $servicos : 'Atendimento técnico';
                    }

                    $telInfo = pos_fmt_zap($r->celular_cliente ?? '', $r->telefone_cliente ?? '');
                    $retornoDataSql = ! empty($r->retorno_agendado_data) ? (string) $r->retorno_agendado_data : '';
                    $retornoNaAgenda = ! empty($r->retorno_agenda_evento_id) && (int) $r->retorno_agenda_evento_id > 0;
                    $diasFat = max(0, (int) $r->dias_faturado);
                    $dataConcFmt = $r->data_conclusao ? date('d/m/Y', strtotime($r->data_conclusao)) : '—';

                    $stClass = 'pos-status-pendente';
                    $stIcon = 'bx-time';
                    $stLabel = 'Não Verificado';
                    if ($r->status === 'verificado') {
                        $stClass = 'pos-status-verificado';
                        $stIcon = 'bx-check-circle';
                        $stLabel = 'Verificado';
                    } elseif ($r->status === 'ignorado') {
                        $stClass = 'pos-status-ignorado';
                        $stIcon = 'bx-archive';
                        $stLabel = 'Arquivado';
                    }
                    ?>
                    <div class="pos-m-card <?= $isFocused ? 'pos-row-focus' : '' ?>" id="pos-m-card-<?= $osId ?>" data-os-id="<?= $osId ?>">
                        <div class="pos-m-head">
                            <div class="pos-m-head-left">
                                <a href="<?= site_url('os/visualizar/' . $osId) ?>" class="pos-m-os-id">#<?= $osId ?></a>
                                <span class="pos-days-tag <?= $diasFat >= $diasMinCfg ? 'pos-days-due' : 'pos-days-ok' ?>" title="Concluída em <?= $dataConcFmt ?>">
                                    <?= $diasFat === 0 ? 'Hoje' : $diasFat . 'd' ?>
                                </span>
                                <button type="button"
                                        class="pos-status-pill <?= $stClass ?> btn-toggle-status"
                                        data-os="<?= $osId ?>"
                                        data-pos-status-os="<?= $osId ?>"
                                        data-status="<?= htmlspecialchars($r->status) ?>">
                                    <i class="bx <?= $stIcon ?>"></i>
                                    <span class="st-text"><?= $stLabel ?></span>
                                </button>
                            </div>
                            <div class="pos-m-head-right">
                                <div class="mapos-dots-wrap">
                                    <button type="button" class="btn-mapos-dots" title="Ações e Ferramentas" aria-label="Ações da O.S. #<?= $osId ?>" aria-expanded="false">
                                        <i class="bx bx-dots-vertical-rounded"></i>
                                    </button>
                                    <div class="mapos-dots-menu" role="menu">
                                        <a href="javascript:void(0)" class="mapos-dots-item is-zap btn-acao-whats" role="menuitem" data-os="<?= $osId ?>" data-tipo="feedback">
                                            <i class="bx bxl-whatsapp"></i><span class="mapos-dots-label">Enviar Feedback</span>
                                        </a>
                                        <a href="javascript:void(0)" class="mapos-dots-item is-edit btn-acao-whats" role="menuitem" data-os="<?= $osId ?>" data-tipo="google">
                                            <i class="bx bxs-star"></i><span class="mapos-dots-label">Avaliar Google / Insta</span>
                                        </a>
                                        <a href="javascript:void(0)" class="mapos-dots-item is-extra btn-abrir-ferramentas" role="menuitem" data-os="<?= $osId ?>" data-tab="cupom">
                                            <i class="bx bxs-coupon"></i><span class="mapos-dots-label">Cupom de Desconto</span>
                                        </a>
                                        <a href="javascript:void(0)" class="mapos-dots-item is-view btn-abrir-ferramentas" role="menuitem" data-os="<?= $osId ?>" data-tab="raiox">
                                            <i class="bx bx-slider-alt"></i><span class="mapos-dots-label">Ferramentas &amp; Notas</span>
                                        </a>
                                        <a href="javascript:void(0)" class="mapos-dots-item is-alt btn-arquivar-pos" role="menuitem" data-os="<?= $osId ?>" data-pos-archive-os="<?= $osId ?>" data-status="<?= htmlspecialchars($r->status) ?>">
                                            <i class="bx <?= $r->status === 'ignorado' ? 'bx-undo' : 'bx-archive-in' ?>"></i><span class="mapos-dots-label"><?= $r->status === 'ignorado' ? 'Reativar' : 'Arquivar' ?></span>
                                        </a>
                                        <a href="<?= site_url('os/visualizar/' . $osId) ?>" class="mapos-dots-item is-a4" role="menuitem">
                                            <i class="bx bx-show"></i><span class="mapos-dots-label">Visualizar O.S.</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pos-m-body">
                            <a href="<?= site_url('clientes/visualizar/' . (int) $r->idClientes) ?>" class="pos-m-cliente">
                                <?= htmlspecialchars($r->nomeCliente) ?>
                            </a>
                            <div class="pos-m-aparelho">
                                <i class="bx bx-mobile-alt" style="color:#48C0C0;"></i>
                                <strong><?= htmlspecialchars($aparelho) ?></strong><?= ($servicos && strcasecmp($servicos, $aparelho) !== 0) ? ' — ' . htmlspecialchars($servicos) : '' ?>
                            </div>
                            <div class="pos-m-meta-row">
                                <span data-pos-phone-card-os="<?= $osId ?>">
                                    <?php if ($telInfo['valido']) : ?>
                                        <span class="pos-phone-ok-chip"><i class="bx bxl-whatsapp"></i> <?= htmlspecialchars($telInfo['display']) ?></span>
                                    <?php else : ?>
                                        <button type="button" class="pos-no-phone-chip btn-acao-whats" data-os="<?= $osId ?>" data-tipo="feedback">
                                            <i class="bx bx-phone-off"></i> Sem telefone
                                        </button>
                                    <?php endif; ?>
                                </span>

                                <span class="pos-envios-wrap" data-pos-envios-os="<?= $osId ?>">
                                    <?php if (! empty($r->enviado_feedback_em)) : ?>
                                        <span class="pos-envio-pill">Feedback ✓</span>
                                    <?php endif; ?>
                                    <?php if (! empty($r->enviado_google_em)) : ?>
                                        <span class="pos-envio-pill is-google">Google ✓</span>
                                    <?php endif; ?>
                                    <?php if (! empty($r->enviado_cupom_em)) : ?>
                                        <span class="pos-envio-pill is-cupom">Cupom ✓</span>
                                    <?php endif; ?>
                                </span>

                                <?php if (! empty($r->avaliacao_nota)) : ?>
                                    <span class="pos-stars-inline"><?= (int) $r->avaliacao_nota ?>★</span>
                                <?php endif; ?>
                                <?php if (! empty($r->cupom_codigo)) : ?>
                                    <span class="pos-cupom-tag <?= $r->cupom_utilizado ? 'usado' : '' ?> btn-abrir-ferramentas" data-os="<?= $osId ?>" data-tab="cupom">
                                        <i class="bx bxs-coupon"></i> <?= htmlspecialchars($r->cupom_codigo) ?>
                                    </span>
                                <?php endif; ?>
                                <span data-pos-retorno-os="<?= $osId ?>">
                                    <?php if ($retornoDataSql !== '') : ?>
                                        <button type="button"
                                                class="pos-retorno-pill <?= $retornoNaAgenda ? 'is-na-agenda' : 'btn-lancar-retorno-direto' ?>"
                                                data-os="<?= $osId ?>"
                                                data-data="<?= htmlspecialchars($retornoDataSql) ?>"
                                                data-motivo="<?= htmlspecialchars((string) ($r->retorno_agendado_motivo ?? '')) ?>">
                                            <i class="bx <?= $retornoNaAgenda ? 'bx-calendar-check' : 'bx-calendar-plus' ?>"></i>
                                            Retorno <?= date('d/m', strtotime($retornoDataSql)) ?>
                                        </button>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>

                        <div class="pos-m-footer">
                            <button type="button" class="pos-m-action-btn is-whats btn-acao-whats" data-os="<?= $osId ?>" data-tipo="feedback">
                                <i class="bx bxl-whatsapp"></i> Enviar Feedback
                            </button>
                            <button type="button" class="pos-m-action-btn is-tools btn-abrir-ferramentas" data-os="<?= $osId ?>" data-tab="raiox">
                                <i class="bx bx-slider-alt"></i> Detalhes
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ==========================================================================
     MODAL CLEAN DE ENVIO WHATSAPP / FEEDBACK + CADASTRO RÁPIDO DE TELEFONE
     ========================================================================== -->
<div id="modal-pos-whatsapp" class="modal hide<?= $isDarkThemePos ? ' is-dark' : '' ?>" tabindex="-1" role="dialog" aria-labelledby="posWaTitulo" aria-hidden="true">
    <div class="modal-header">
        <div class="pos-wa-head-brand">
            <span class="pos-wa-head-icon"><i class="bx bxl-whatsapp"></i></span>
            <div class="pos-wa-head-titles">
                <h4 id="posWaTitulo">Enviar Feedback no WhatsApp</h4>
                <div class="pos-wa-head-meta" id="pos-wa-meta">OS #00 • Cliente</div>
            </div>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
    </div>

    <div class="modal-body">
        <div id="pos-wa-loading" style="text-align:center; padding: 28px 10px; color:#64748b; display:none;">
            <i class="bx bx-loader-alt bx-spin" style="font-size:24px;"></i><br>Carregando dados da O.S...
        </div>

        <div id="pos-wa-conteudo">
            <div class="pos-wa-type-pills" id="pos-wa-type-pills">
                <button type="button" class="pos-wa-type-pill active" data-tipo="feedback">
                    <i class="bx bx-message-rounded-dots"></i> Feedback
                    <span class="pos-wa-sent-dot" id="pos-wa-sent-feedback" style="display:none;">Enviado</span>
                </button>
                <button type="button" class="pos-wa-type-pill" data-tipo="google">
                    <i class="bx bxs-star"></i> Google / Insta
                    <span class="pos-wa-sent-dot" id="pos-wa-sent-google" style="display:none;">Enviado</span>
                </button>
                <button type="button" class="pos-wa-type-pill" data-tipo="cupom">
                    <i class="bx bxs-coupon"></i> Cupom
                    <span class="pos-wa-sent-dot" id="pos-wa-sent-cupom" style="display:none;">Enviado</span>
                </button>
            </div>

            <div class="pos-wa-missing-box" id="pos-wa-missing-box" style="display:none;">
                <i class="bx bx-phone-incoming"></i>
                <div>
                    <strong>Cliente sem telefone cadastrado.</strong><br>
                    Preencha o WhatsApp abaixo para salvar automaticamente no cadastro do cliente e abrir a conversa no WhatsApp.
                </div>
            </div>

            <div class="pos-wa-field">
                <div class="pos-wa-field-head">
                    <label for="pos-wa-telefone">WhatsApp / Telefone com DDD</label>
                </div>
                <div class="pos-wa-phone-input-wrap">
                    <span class="pos-wa-phone-prefix">+55</span>
                    <input type="text" id="pos-wa-telefone" placeholder="(00) 00000-0000" inputmode="tel" autocomplete="off" maxlength="20" />
                </div>
                <div class="pos-wa-phone-error" id="pos-wa-phone-error">Informe um número válido com DDD de 10 ou 11 dígitos.</div>
            </div>

            <label class="pos-switch-row is-highlight" id="pos-wa-salvar-wrap" for="pos-wa-salvar-cadastro" style="display:none;">
                <span class="pos-switch-text">
                    <i class="bx bx-user-check"></i>
                    <span id="pos-wa-salvar-label">Salvar número no cadastro do cliente</span>
                </span>
                <span class="pos-switch-ctrl">
                    <input type="checkbox" id="pos-wa-salvar-cadastro" checked />
                    <span class="pos-switch-track"></span>
                </span>
            </label>

            <div id="pos-wa-no-perm-hint" style="display:none; font-size:11.5px; color:#64748b; margin: -4px 0 10px;">
                <i class="bx bx-info-circle"></i> O número será usado neste envio sem alterar o cadastro por restrição de permissão.
            </div>

            <div class="pos-wa-field">
                <div class="pos-wa-field-head">
                    <label for="pos-wa-mensagem">Mensagem</label>
                    <span class="pos-wa-char-count" id="pos-wa-char-count">0 caracteres</span>
                </div>
                <textarea id="pos-wa-mensagem" rows="5"></textarea>
            </div>

            <div class="pos-wa-quick-row">
                <button type="button" class="pos-wa-chip-btn" id="pos-wa-btn-copiar">
                    <i class="bx bx-copy"></i> Copiar texto
                </button>
                <button type="button" class="pos-wa-chip-btn" id="pos-wa-btn-restaurar">
                    <i class="bx bx-revision"></i> Restaurar padrão
                </button>
            </div>

            <label class="pos-switch-row" id="pos-wa-verificado-wrap" for="pos-wa-marcar-verificado">
                <span class="pos-switch-text">
                    <i class="bx bx-check-circle" style="color:#16a34a;"></i>
                    <span>Marcar atendimento como Verificado ao enviar</span>
                </span>
                <span class="pos-switch-ctrl">
                    <input type="checkbox" id="pos-wa-marcar-verificado" />
                    <span class="pos-switch-track"></span>
                </span>
            </label>
        </div>
    </div>

    <div class="modal-footer">
        <button type="button" class="button btn btn-inverse" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Fechar</span>
        </button>
        <button type="button" class="button btn btn-success" id="pos-wa-btn-enviar">
            <span class="button__icon"><i class="bx bxl-whatsapp"></i></span>
            <span class="button__text2" id="pos-wa-btn-enviar-txt">Abrir no WhatsApp</span>
        </button>
    </div>
</div>

<!-- ==========================================================================
     MODAL 1: FERRAMENTAS DO PÓS-SERVIÇO (RESUMO, MENSAGENS, AVALIAÇÃO, CUPOM)
     ========================================================================== -->
<div id="modal-pos-ferramentas" class="modal hide fade<?= $isDarkThemePos ? ' is-dark' : '' ?>" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <div style="min-width:0;">
            <h4>
                <i class="bx bx-heart-circle"></i>
                <span id="mpos-titulo">Pós-Serviço • OS #00</span>
            </h4>
            <div class="pos-m-subtitulo" id="mpos-subtitulo">Resumo do atendimento e feedback</div>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
    </div>

    <div class="modal-body">
        <div class="pos-modal-tabs" id="posModalTabs">
            <button type="button" class="pos-mtab active" data-target="#mpane-raiox">
                <i class="bx bx-mobile-alt"></i> Resumo
            </button>
            <button type="button" class="pos-mtab" data-target="#mpane-mensagens">
                <i class="bx bxl-whatsapp"></i> Mensagens
            </button>
            <button type="button" class="pos-mtab" data-target="#mpane-avaliacao">
                <i class="bx bxs-star"></i> Avaliação &amp; Retorno
            </button>
            <button type="button" class="pos-mtab" data-target="#mpane-cupom">
                <i class="bx bxs-coupon"></i> Cupom
            </button>
        </div>

        <!-- ABA 1: RESUMO DO ATENDIMENTO -->
        <div class="pos-mpane active" id="mpane-raiox">
            <div class="pos-rx-kpis">
                <div class="pos-rx-tile">
                    <small>Valor Faturado</small>
                    <strong id="rx-valor" class="is-green">R$ 0,00</strong>
                </div>
                <div class="pos-rx-tile">
                    <small>Conclusão</small>
                    <strong id="rx-data-dias">—</strong>
                </div>
                <div class="pos-rx-tile">
                    <small>Garantia</small>
                    <strong id="rx-garantia">—</strong>
                </div>
                <div class="pos-rx-tile">
                    <small>Técnico</small>
                    <strong id="rx-tecnico">—</strong>
                </div>
            </div>

            <div class="pos-box-card">
                <h6><i class="bx bx-user"></i> Cliente &amp; Contato</h6>
                <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
                    <div style="min-width:0;">
                        <div style="font-size:14px; font-weight:700;" id="rx-cliente">—</div>
                        <div style="font-size:12.5px; color:#64748b;" id="rx-contato">—</div>
                    </div>
                    <button type="button" class="pos-inline-edit-tel" id="rx-btn-editar-tel" title="Cadastrar ou atualizar telefone e enviar no WhatsApp">
                        <i class="bx bxl-whatsapp"></i> WhatsApp / Telefone
                    </button>
                </div>
            </div>

            <div class="pos-box-card">
                <h6><i class="bx bx-wrench"></i> Detalhes do Serviço</h6>
                <div class="pos-grid-2">
                    <div class="pos-field-col">
                        <p style="margin:0 0 6px;"><strong>Aparelho:</strong> <span id="rx-aparelho">—</span></p>
                        <p style="margin:0;"><strong>Itens Aplicados:</strong> <span id="rx-itens">—</span></p>
                    </div>
                    <div class="pos-field-col">
                        <p style="margin:0 0 6px;"><strong>Defeito Relatado:</strong> <span id="rx-defeito">—</span></p>
                        <p style="margin:0;"><strong>Laudo Técnico:</strong> <span id="rx-laudo">—</span></p>
                    </div>
                </div>
            </div>

            <div class="pos-box-card">
                <h6><i class="bx bx-note"></i> Anotações da O.S.</h6>
                <div id="rx-anotacoes" style="max-height:130px; overflow-y:auto; font-size:12px; color:#475569;">
                    Nenhuma anotação registrada.
                </div>
            </div>
        </div>

        <!-- ABA 2: SCRIPTS PRONTOS -->
        <div class="pos-mpane" id="mpane-mensagens">
            <div class="pos-box-card">
                <h6>
                    <i class="bx bx-message-dots"></i> Acompanhamento Pós-Serviço
                    <span class="pos-msg-sent-pill" id="msg-badge-feedback" style="display:none;"></span>
                </h6>
                <textarea id="txt-msg-feedback" rows="5"></textarea>
                <div class="pos-modal-btn-row">
                    <button type="button" class="button btn btn-inverse btn-copiar-msg" data-target="#txt-msg-feedback">
                        <span class="button__icon"><i class="bx bx-copy"></i></span>
                        <span class="button__text2">Copiar Texto</span>
                    </button>
                    <button type="button" class="button btn btn-success btn-disparar-modal-whats" data-target="#txt-msg-feedback" data-tipo="feedback">
                        <span class="button__icon"><i class="bx bxl-whatsapp"></i></span>
                        <span class="button__text2">Enviar no WhatsApp</span>
                    </button>
                </div>
            </div>

            <div class="pos-box-card">
                <h6>
                    <i class="bx bxs-star" style="color:#f59e0b;"></i> Avaliação Google Maps &amp; Instagram
                    <span class="pos-msg-sent-pill" id="msg-badge-google" style="display:none;"></span>
                </h6>
                <textarea id="txt-msg-google" rows="5"></textarea>
                <div class="pos-modal-btn-row">
                    <button type="button" class="button btn btn-inverse btn-copiar-msg" data-target="#txt-msg-google">
                        <span class="button__icon"><i class="bx bx-copy"></i></span>
                        <span class="button__text2">Copiar Texto</span>
                    </button>
                    <button type="button" class="button btn btn-primary btn-disparar-modal-whats" data-target="#txt-msg-google" data-tipo="google">
                        <span class="button__icon"><i class="bx bxl-whatsapp"></i></span>
                        <span class="button__text2">Enviar Google &amp; Insta</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ABA 3: AVALIAÇÃO, FEEDBACK E REVISÃO -->
        <div class="pos-mpane" id="mpane-avaliacao">
            <form id="form-pos-avaliacao">
                <input type="hidden" name="os_id" id="aval-os-id" value="">
                <div class="pos-box-card">
                    <h6><i class="bx bxs-star" style="color:#f59e0b;"></i> Satisfação do Cliente</h6>

                    <div class="pos-star-card">
                        <div>
                            <div style="font-size:11.5px; font-weight:700; text-transform:uppercase; color:#92400e; margin-bottom:3px;">Nota do Atendimento</div>
                            <div class="pos-star-picker" id="star-picker">
                                <i class="bx bxs-star" data-val="1"></i>
                                <i class="bx bxs-star" data-val="2"></i>
                                <i class="bx bxs-star" data-val="3"></i>
                                <i class="bx bxs-star" data-val="4"></i>
                                <i class="bx bxs-star" data-val="5"></i>
                            </div>
                            <input type="hidden" name="avaliacao_nota" id="aval-nota-input" value="">
                        </div>
                        <span class="pos-star-badge" id="star-rating-label">5 ★ Excelente</span>
                    </div>

                    <div class="pos-grid-2" style="margin-bottom: 12px;">
                        <div class="pos-field-col">
                            <label>Feedback recebido do cliente:</label>
                            <textarea name="avaliacao_comentario" id="aval-comentario" rows="3" placeholder="Ex.: Cliente elogiou o atendimento e avaliou no Google"></textarea>
                        </div>
                        <div class="pos-field-col">
                            <label>Observações internas:</label>
                            <textarea name="anotacoes_internas" id="aval-internas" rows="3" placeholder="Detalhes técnicos ou internos do pós-serviço"></textarea>
                        </div>
                    </div>

                    <div class="pos-grid-2" style="margin-bottom: 10px;">
                        <div class="pos-field-col">
                            <label>Agendar Revisão Preventiva:</label>
                            <input type="date" name="retorno_agendado_data" id="aval-retorno-data">
                        </div>
                        <div class="pos-field-col">
                            <label>Motivo da Revisão Futura:</label>
                            <input type="text" name="retorno_agendado_motivo" id="aval-retorno-motivo" placeholder="Ex.: Limpeza interna / Troca de pasta térmica">
                        </div>
                    </div>

                    <div class="pos-agenda-sync-bar">
                        <label style="display:inline-flex; align-items:center; gap:7px; font-size:12px; cursor:pointer; margin:0;">
                            <input type="checkbox" name="lancar_na_agenda" id="aval-lancar-agenda" value="1" checked style="margin:0;">
                            <strong>Lançar retorno na Agenda &amp; Fluxos ao salvar</strong>
                        </label>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <a href="<?= site_url('agenda') ?>" class="pos-agenda-ok-link" id="pos-aval-agenda-badge" style="display:none;" target="_blank">
                                <i class="bx bx-calendar-check"></i> Na Agenda
                            </a>
                            <button type="button" class="pos-agenda-btn-inline" id="btn-lancar-retorno-agenda">
                                <i class="bx bx-calendar-plus"></i> Lançar na Agenda
                            </button>
                        </div>
                    </div>

                    <div class="pos-switch-grid-2">
                        <label class="pos-switch-row" for="aval-chk-verificado">
                            <span class="pos-switch-text">
                                <i class="bx bx-check-circle" style="color:#16a34a;"></i>
                                <span>Marcar como Verificado</span>
                            </span>
                            <span class="pos-switch-ctrl">
                                <input type="checkbox" id="aval-chk-verificado" name="marcar_verificado" value="1" checked />
                                <span class="pos-switch-track"></span>
                            </span>
                        </label>
                        <label class="pos-switch-row" for="aval-chk-anotacao">
                            <span class="pos-switch-text">
                                <i class="bx bx-note" style="color:#2563eb;"></i>
                                <span>Gravar nas Anotações da O.S.</span>
                            </span>
                            <span class="pos-switch-ctrl">
                                <input type="checkbox" id="aval-chk-anotacao" name="registrar_anotacao_os" value="1" checked />
                                <span class="pos-switch-track"></span>
                            </span>
                        </label>
                    </div>

                    <div class="pos-modal-btn-row" style="margin-top:12px;">
                        <button type="submit" class="button btn btn-success">
                            <span class="button__icon"><i class="bx bx-save"></i></span>
                            <span class="button__text2">Salvar Avaliação</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- ABA 4: CUPOM DE FIDELIDADE -->
        <div class="pos-mpane" id="mpane-cupom">
            <div class="pos-cupom-ticket" id="pos-cupom-preview-card" style="display:none;">
                <div>
                    <div class="pos-cupom-ticket-code" id="pos-cupom-preview-code">VIP-OS00</div>
                    <div class="pos-cupom-ticket-meta" id="pos-cupom-preview-meta">10% OFF • Válido até —</div>
                </div>
                <span class="pos-star-badge" id="pos-cupom-preview-status">Disponível</span>
            </div>

            <div class="pos-box-card">
                <h6><i class="bx bxs-coupon" style="color:#7c3aed;"></i> Configurar Cupom de Fidelidade</h6>
                <form id="form-pos-cupom">
                    <input type="hidden" name="os_id" id="cupom-os-id" value="">
                    <div class="pos-grid-4">
                        <div class="pos-field-col">
                            <label>Código do Cupom:</label>
                            <input type="text" name="cupom_codigo" id="cupom-codigo" placeholder="Automático" style="font-weight:700; text-transform:uppercase;">
                        </div>
                        <div class="pos-field-col">
                            <label>Tipo de Desconto:</label>
                            <select name="cupom_tipo" id="cupom-tipo">
                                <option value="porcento">Porcentagem</option>
                                <option value="real">Valor em R$</option>
                            </select>
                        </div>
                        <div class="pos-field-col">
                            <label>Valor:</label>
                            <input type="text" name="cupom_valor" id="cupom-valor" value="<?= htmlspecialchars($pos_configs['pos_cupom_padrao_valor']) ?>">
                        </div>
                        <div class="pos-field-col">
                            <label>Válido até:</label>
                            <input type="date" name="cupom_validade" id="cupom-validade" value="<?= date('Y-m-d', strtotime('+' . (int) $pos_configs['pos_cupom_padrao_dias'] . ' days')) ?>">
                        </div>
                    </div>

                    <div style="display:flex; align-items:center; justify-content:space-between; margin-top:12px; flex-wrap:wrap; gap:10px;">
                        <label class="pos-switch-row" for="cupom-utilizado" style="margin:0 !important; flex: 1 1 240px;">
                            <span class="pos-switch-text">
                                <i class="bx bx-check-square" style="color:#7c3aed;"></i>
                                <span>Marcar cupom como Já Utilizado</span>
                            </span>
                            <span class="pos-switch-ctrl">
                                <input type="checkbox" name="cupom_utilizado" id="cupom-utilizado" value="1" />
                                <span class="pos-switch-track"></span>
                            </span>
                        </label>
                        <button type="submit" class="button btn btn-primary">
                            <span class="button__icon"><i class="bx bx-check"></i></span>
                            <span class="button__text2">Salvar / Gerar Cupom</span>
                        </button>
                    </div>
                </form>
            </div>

            <div class="pos-box-card">
                <h6><i class="bx bxl-whatsapp"></i> Mensagem do Cupom para WhatsApp</h6>
                <textarea id="txt-msg-cupom" rows="5"></textarea>
                <div class="pos-modal-btn-row">
                    <button type="button" class="button btn btn-inverse btn-copiar-msg" data-target="#txt-msg-cupom">
                        <span class="button__icon"><i class="bx bx-copy"></i></span>
                        <span class="button__text2">Copiar Cupom</span>
                    </button>
                    <button type="button" class="button btn btn-success btn-disparar-modal-whats" data-target="#txt-msg-cupom" data-tipo="cupom">
                        <span class="button__icon"><i class="bx bxl-whatsapp"></i></span>
                        <span class="button__text2">Enviar Cupom no WhatsApp</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal-footer">
        <div class="pos-modal-footer-left">
            <a href="#" id="mpos-link-os" class="button btn btn-info" target="_blank">
                <span class="button__icon"><i class="bx bx-link-external"></i></span>
                <span class="button__text2">Abrir Ordem de Serviço</span>
            </a>
        </div>
        <div class="pos-modal-footer-right">
            <button type="button" class="button btn btn-success" id="mpos-btn-marcar-verificado">
                <span class="button__icon"><i class="bx bx-check-circle"></i></span>
                <span class="button__text2">Marcar como Verificado</span>
            </button>
            <button type="button" class="button btn btn-warning" data-dismiss="modal">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Fechar</span>
            </button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     MODAL 2: CONFIGURAÇÕES DO PÓS-SERVIÇO
     ========================================================================== -->
<div id="modal-pos-config" class="modal hide fade<?= $isDarkThemePos ? ' is-dark' : '' ?>" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <h4><i class="bx bx-cog"></i> Configurações de Acompanhamento e Pós-Serviço</h4>
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
    </div>
    <form id="form-pos-config">
        <div class="modal-body">
            <div class="pos-box-card">
                <h6><i class="bx bx-slider-alt"></i> Regra do Popup de Rodapé e Cupom Padrão</h6>
                <div class="pos-grid-4" style="margin-bottom:10px;">
                    <div class="pos-field-col">
                        <label>Dias para aviso:</label>
                        <input type="number" name="pos_dias_apos" min="1" max="365" value="<?= (int) $pos_configs['pos_dias_apos'] ?>">
                    </div>
                    <div class="pos-field-col">
                        <label>Ocultar após dias:</label>
                        <input type="number" name="pos_dias_maximo" min="1" max="365" value="<?= $diasMaxCfg ?>" title="Serviços com mais dias que este limite não aparecem mais na lista nem no popup">
                    </div>
                    <div class="pos-field-col">
                        <label>Popup no rodapé:</label>
                        <select name="pos_popup_ativo">
                            <option value="1" <?= $pos_configs['pos_popup_ativo'] == '1' ? 'selected' : '' ?>>Ativado</option>
                            <option value="0" <?= $pos_configs['pos_popup_ativo'] == '0' ? 'selected' : '' ?>>Desativado</option>
                        </select>
                    </div>
                    <div class="pos-field-col">
                        <label>Validade do cupom em dias:</label>
                        <input type="number" name="pos_cupom_padrao_dias" min="1" max="365" value="<?= (int) $pos_configs['pos_cupom_padrao_dias'] ?>">
                    </div>
                </div>

                <div class="pos-grid-2" style="margin-bottom:10px;">
                    <div class="pos-field-col">
                        <label>Tipo padrão do cupom:</label>
                        <select name="pos_cupom_padrao_tipo">
                            <option value="porcento" <?= $pos_configs['pos_cupom_padrao_tipo'] !== 'real' ? 'selected' : '' ?>>Porcentagem</option>
                            <option value="real" <?= $pos_configs['pos_cupom_padrao_tipo'] === 'real' ? 'selected' : '' ?>>Valor em R$</option>
                        </select>
                    </div>
                    <div class="pos-field-col">
                        <label>Valor padrão do cupom:</label>
                        <input type="text" name="pos_cupom_padrao_valor" value="<?= htmlspecialchars($pos_configs['pos_cupom_padrao_valor']) ?>">
                    </div>
                </div>

                <div class="pos-grid-2">
                    <div class="pos-field-col">
                        <label><i class="bx bxs-map" style="color:#dc2626;"></i> Link do Google Maps:</label>
                        <input type="text" name="pos_google_maps_url" value="<?= htmlspecialchars($pos_configs['pos_google_maps_url']) ?>" placeholder="Ex: https://g.page/r/SeuLink/review">
                    </div>
                    <div class="pos-field-col">
                        <label><i class="bx bxl-instagram" style="color:#db2777;"></i> Instagram da Loja:</label>
                        <input type="text" name="pos_instagram_url" value="<?= htmlspecialchars($pos_configs['pos_instagram_url']) ?>" placeholder="Ex: @suaassistencia ou https://instagram.com/...">
                    </div>
                </div>
            </div>

            <div class="pos-box-card">
                <h6>
                    <i class="bx bx-message-detail"></i> Modelos de Mensagem Automática
                    <button type="button" class="pos-cfg-restore-btn" id="btn-restaurar-templates-config">
                        <i class="bx bx-revision"></i> Restaurar modelos padrão
                    </button>
                </h6>
                <p style="font-size:11px; color:#64748b; margin-bottom:8px;">
                    Tags disponíveis: <code>{CLIENTE_NOME}</code>, <code>{NUMERO_OS}</code>, <code>{DIAS_CONCLUIDO}</code>, <code>{APARELHO}</code>, <code>{SERVICOS}</code>, <code>{VALOR_OS}</code>, <code>{EMITENTE}</code>, <code>{LINK_GOOGLE}</code>, <code>{LINK_INSTAGRAM}</code>, <code>{CUPOM_CODIGO}</code>, <code>{CUPOM_DESCONTO}</code>, <code>{CUPOM_VALIDADE}</code>
                </p>

                <label style="font-size:12px; font-weight:600; display:block; margin-bottom:4px;">1. Mensagem de Acompanhamento e Feedback:</label>
                <textarea name="pos_msg_feedback" id="cfg-msg-feedback" rows="4" style="margin-bottom:10px !important;"><?= htmlspecialchars($pos_configs['pos_msg_feedback']) ?></textarea>

                <label style="font-size:12px; font-weight:600; display:block; margin-bottom:4px;">2. Mensagem de Avaliação no Google Maps e Instagram:</label>
                <textarea name="pos_msg_google" id="cfg-msg-google" rows="4" style="margin-bottom:10px !important;"><?= htmlspecialchars($pos_configs['pos_msg_google']) ?></textarea>

                <label style="font-size:12px; font-weight:600; display:block; margin-bottom:4px;">3. Mensagem do Cupom de Desconto:</label>
                <textarea name="pos_msg_cupom" id="cfg-msg-cupom" rows="4"><?= htmlspecialchars($pos_configs['pos_msg_cupom']) ?></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-mini btn-warning" data-dismiss="modal" style="margin:0;">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-mini btn-success" style="margin:0;">
                <span class="button__icon"><i class="bx bx-save"></i></span>
                <span class="button__text2">Salvar Configurações</span>
            </button>
        </div>
    </form>
</div>

<!-- ==========================================================================
     MODAL 3: RELATÓRIO DE SATISFAÇÃO E PÓS-VENDA
     ========================================================================== -->
<div id="modal-pos-relatorio" class="modal hide<?= $isDarkThemePos ? ' is-dark' : '' ?>" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <h4><i class="bx bx-bar-chart-alt-2"></i> Relatório de Satisfação e Pós-Venda</h4>
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
    </div>
    <div class="modal-body">
        <div class="pos-rel-periods" id="pos-rel-period-pills">
            <button type="button" class="pos-rel-period-btn active" data-periodo="30">Últimos 30 dias</button>
            <button type="button" class="pos-rel-period-btn" data-periodo="90">Últimos 90 dias</button>
            <button type="button" class="pos-rel-period-btn" data-periodo="180">Últimos 180 dias</button>
            <button type="button" class="pos-rel-period-btn" data-periodo="0">Todo o histórico</button>
        </div>

        <div id="pos-rel-loading" style="text-align:center; padding: 30px 10px; color:#64748b; display:none;">
            <i class="bx bx-loader-alt bx-spin" style="font-size:24px;"></i><br>Consolidando indicadores...
        </div>

        <div id="pos-rel-conteudo">
            <div class="pos-rel-kpis">
                <div class="pos-rel-kpi">
                    <small>Taxa de Verificação</small>
                    <strong id="rel-taxa-verif">0%</strong>
                    <span id="rel-taxa-verif-sub">0 de 0 O.S.</span>
                </div>
                <div class="pos-rel-kpi">
                    <small>Satisfação Média</small>
                    <strong id="rel-media">—</strong>
                    <span id="rel-media-sub">0 avaliações</span>
                </div>
                <div class="pos-rel-kpi">
                    <small>Feedbacks &amp; Retornos</small>
                    <strong id="rel-feedbacks">0</strong>
                    <span id="rel-retornos-sub">0 retornos agendados</span>
                </div>
                <div class="pos-rel-kpi">
                    <small>Cupons Resgatados</small>
                    <strong id="rel-cupons">0 / 0</strong>
                    <span id="rel-cupons-sub">0% de conversão</span>
                </div>
            </div>

            <div class="pos-box-card">
                <h6><i class="bx bxs-star" style="color:#f59e0b;"></i> Distribuição das Notas</h6>
                <div id="pos-rel-dist"></div>
            </div>

            <div class="pos-box-card">
                <h6><i class="bx bx-group"></i> Desempenho por Técnico</h6>
                <div class="pos-rel-tec-table-wrap">
                    <table class="pos-rel-tec-table">
                        <thead>
                            <tr>
                                <th>Técnico</th>
                                <th>O.S.</th>
                                <th>Verificadas</th>
                                <th>Média</th>
                                <th>Cupons</th>
                            </tr>
                        </thead>
                        <tbody id="pos-rel-tec-tbody"></tbody>
                    </table>
                </div>
                <div class="pos-rel-tec-cards" id="pos-rel-tec-cards"></div>
            </div>

            <div class="pos-box-card">
                <h6><i class="bx bx-comment-detail"></i> Avaliações Recentes</h6>
                <div id="pos-rel-recentes"></div>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn btn-inverse" data-dismiss="modal" style="margin:0;">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Fechar</span>
        </button>
        <a href="<?= site_url('pos_servico/exportar_relatorio?periodo=30') ?>" id="btn-exportar-rel-xlsx" class="button btn btn-success" style="margin:0;">
            <span class="button__icon"><i class="bx bx-spreadsheet"></i></span>
            <span class="button__text2">Exportar Excel</span>
        </a>
    </div>
</div>

<script type="text/javascript">
(function($) {
    var currentModalOsId = 0;
    var currentModalZap = '';
    var waState = {
        osId: 0,
        tipo: 'feedback',
        originalDigits: '',
        podeEditarCliente: <?= ! empty($pode_editar_cliente) ? 'true' : 'false' ?>,
        mensagensPadrao: { feedback: '', google: '', cupom: '' },
        mensagensEditadas: { feedback: null, google: null, cupom: null },
        envios: { feedback: null, google: null, cupom: null },
        statusAtual: 'pendente'
    };

    var focusOsInicial = <?= (int) $focus_os_id ?>;
    var abrirWhatsInicial = <?= json_encode($abrir_whats ?? '') ?>;
    var defaultTemplatesCfg = <?= json_encode($pos_default_templates ?? []) ?>;
    var currentModalStatus = 'pendente';

    function avisa(msg, tipo) {
        if (window.showMaposToast) {
            window.showMaposToast(msg, tipo || 'success', 2400);
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({ type: tipo || 'info', title: tipo === 'error' ? 'Atenção' : 'Aviso', text: msg, timer: 2200, showConfirmButton: false });
        } else {
            alert(msg);
        }
    }

    function copiarTexto(texto) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(texto);
        }
        return new Promise(function(resolve, reject) {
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

    function extrairDigitosTelefone(val) {
        return String(val || '').replace(/\D/g, '');
    }

    function normalizarDigitosLocal(digits) {
        var d = extrairDigitosTelefone(digits);
        if ((d.length === 12 || d.length === 13) && d.slice(0, 2) === '55') {
            return d.slice(2);
        }
        return d;
    }

    function formatarTelefoneBr(raw) {
        var local = normalizarDigitosLocal(raw).slice(0, 11);
        if (local.length === 0) return '';
        if (local.length <= 2) return '(' + local;
        if (local.length <= 6) return '(' + local.slice(0, 2) + ') ' + local.slice(2);
        if (local.length <= 10) return '(' + local.slice(0, 2) + ') ' + local.slice(2, 6) + '-' + local.slice(6);
        return '(' + local.slice(0, 2) + ') ' + local.slice(2, 7) + '-' + local.slice(7, 11);
    }

    function montarNumeroWhatsapp(raw) {
        var d = extrairDigitosTelefone(raw);
        if (d.length < 10 || d.length > 15) return '';
        if (d.length === 10 || d.length === 11) {
            return '55' + d;
        }
        return d;
    }

    function atualizarKpis(stats) {
        if (!stats) return;
        $('#kpi-pendentes').text(stats.pendentes_7dias || 0);
        $('#kpi-verificados').text(stats.verificados || 0);
        $('#kpi-cupons').text(stats.total_cupons || 0);
        if (typeof stats.sem_telefone !== 'undefined') {
            $('#pill-count-sem-tel').text(stats.sem_telefone);
        }
        if (typeof stats.arquivados !== 'undefined') {
            $('#pill-count-arquivados').text(stats.arquivados);
        }
        if (stats.media_avaliacao && stats.media_avaliacao > 0) {
            $('#kpi-media').text(String(Number(stats.media_avaliacao).toFixed(1)).replace('.', ',') + ' ★');
        }
    }

    function atualizarStatusNoDom(osId, novoStatus) {
        var $btns = $('[data-pos-status-os="' + osId + '"]');
        $btns.each(function() {
            var $b = $(this);
            $b.data('status', novoStatus);
            $b.removeClass('pos-status-pendente pos-status-verificado pos-status-ignorado');
            if (novoStatus === 'verificado') {
                $b.addClass('pos-status-verificado');
                $b.find('i').attr('class', 'bx bx-check-circle');
                $b.find('.st-text').text('Verificado');
            } else if (novoStatus === 'ignorado') {
                $b.addClass('pos-status-ignorado');
                $b.find('i').attr('class', 'bx bx-archive');
                $b.find('.st-text').text('Arquivado');
            } else {
                $b.addClass('pos-status-pendente');
                $b.find('i').attr('class', 'bx bx-time');
                $b.find('.st-text').text('Não Verificado');
            }
        });

        var $archBtns = $('[data-pos-archive-os="' + osId + '"]');
        $archBtns.each(function() {
            var $ab = $(this);
            $ab.data('status', novoStatus);
            if (novoStatus === 'ignorado') {
                $ab.find('i').attr('class', 'bx bx-undo');
                $ab.find('.mapos-dots-label').text('Reativar');
                $ab.attr('title', 'Reativar acompanhamento desta O.S.');
            } else {
                $ab.find('i').attr('class', 'bx bx-archive-in');
                $ab.find('.mapos-dots-label').text('Arquivar');
                $ab.attr('title', 'Arquivar esta O.S. do acompanhamento');
            }
        });
    }

    function atualizarTelefoneNoDom(osId, telefoneFormatado) {
        $('[data-pos-phone-os="' + osId + '"]').empty();
        $('[data-pos-phone-text-os="' + osId + '"]').text(telefoneFormatado);
        var $cardPhone = $('[data-pos-phone-card-os="' + osId + '"]');
        if ($cardPhone.length) {
            $cardPhone.html($('<span class="pos-phone-ok-chip"><i class="bx bxl-whatsapp"></i> </span>').append(document.createTextNode(telefoneFormatado)));
        }
    }

    function adicionarBadgeEnvioNoDom(osId, tipo, horario) {
        var cls = 'pos-envio-pill';
        var label = 'Feedback ✓';
        if (tipo === 'google') {
            cls += ' is-google';
            label = 'Google ✓';
        } else if (tipo === 'cupom') {
            cls += ' is-cupom';
            label = 'Cupom ✓';
        }

        $('[data-pos-envios-os="' + osId + '"]').each(function() {
            var $wrap = $(this);
            var seletor = tipo === 'google' ? '.is-google' : (tipo === 'cupom' ? '.is-cupom' : ':not(.is-google):not(.is-cupom)');
            var $existente = $wrap.find('.pos-envio-pill' + seletor);
            if ($existente.length) {
                $existente.attr('title', 'Enviado em ' + (horario || 'agora'));
            } else {
                $('<span></span>')
                    .addClass(cls)
                    .attr('title', 'Enviado em ' + (horario || 'agora'))
                    .text(label)
                    .appendTo($wrap);
            }
        });
    }

    function pintarEstrelas(nota) {
        nota = parseInt(nota, 10) || 0;
        $('#aval-nota-input').val(nota > 0 ? nota : '');
        $('#star-picker i').each(function() {
            var v = parseInt($(this).data('val'), 10);
            $(this).toggleClass('active', v <= nota);
        });
        var labels = {
            5: '5 ★ Excelente',
            4: '4 ★ Muito bom',
            3: '3 ★ Regular',
            2: '2 ★ Ruim',
            1: '1 ★ Insatisfeito'
        };
        $('#star-rating-label').text(labels[nota] || 'Sem nota');
    }

    function atualizarPreviewCupomModal() {
        var cod = $.trim($('#cupom-codigo').val()).toUpperCase();
        var tipo = $('#cupom-tipo').val();
        var val = (window.MaposMoneyInput && typeof window.MaposMoneyInput.parse === 'function')
            ? window.MaposMoneyInput.parse($('#cupom-valor').val())
            : (parseFloat(String($('#cupom-valor').val() || '0').replace(',', '.')) || 0);
        var valDt = $('#cupom-validade').val();
        var usado = $('#cupom-utilizado').is(':checked');

        if (!cod) {
            $('#pos-cupom-preview-card').hide();
            return;
        }
        var descStr = tipo === 'real'
            ? ('R$ ' + val.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }))
            : (String(val).replace('.', ',') + '% OFF');
        var dtFmt = valDt ? valDt.split('-').reverse().join('/') : 'Sem validade';

        $('#pos-cupom-preview-code').text(cod);
        $('#pos-cupom-preview-meta').text(descStr + ' • Válido até ' + dtFmt);
        $('#pos-cupom-preview-status').text(usado ? 'Utilizado' : 'Disponível');
        $('#pos-cupom-preview-card').toggleClass('is-usado', usado).css('display', 'flex');
    }

    function atualizarBotaoVerificarRodape(targetTab) {
        var esconder = (currentModalStatus === 'verificado') || (targetTab === '#mpane-avaliacao');
        $('#mpos-btn-marcar-verificado').toggleClass('pos-btn-hidden', !!esconder).toggle(!esconder);
    }

    function fecharModaisAbertosEAbrir(alvoSelector, callbackAbrir) {
        var $outros = $('.modal.in').not(alvoSelector);
        if ($outros.length) {
            var opened = false;
            var disparar = function() {
                if (opened) return;
                opened = true;
                callbackAbrir();
            };
            $outros.first().one('hidden', disparar);
            setTimeout(disparar, 300);
            $outros.modal('hide');
        } else {
            callbackAbrir();
        }
    }

    function atualizarUiTelefoneModalWa() {
        var atualDigits = normalizarDigitosLocal($('#pos-wa-telefone').val());
        var origLocal = normalizarDigitosLocal(waState.originalDigits);
        var semCadastro = origLocal.length < 10;
        var alterado = atualDigits !== origLocal;

        $('#pos-wa-telefone').removeClass('is-invalid');
        $('#pos-wa-phone-error').hide();

        if (!waState.podeEditarCliente) {
            $('#pos-wa-salvar-wrap').hide();
            $('#pos-wa-no-perm-hint').toggle(semCadastro || alterado);
            $('#pos-wa-btn-enviar-txt').text('Abrir no WhatsApp');
            return;
        }

        $('#pos-wa-no-perm-hint').hide();
        var mostrarSalvar = false;
        if (semCadastro) {
            mostrarSalvar = true;
            $('#pos-wa-salvar-wrap').show();
            $('#pos-wa-salvar-label').text('Salvar número no cadastro do cliente');
            if (!$('#pos-wa-salvar-cadastro').data('touched')) {
                $('#pos-wa-salvar-cadastro').prop('checked', true);
            }
        } else if (alterado) {
            mostrarSalvar = true;
            $('#pos-wa-salvar-wrap').show();
            $('#pos-wa-salvar-label').text('Atualizar número no cadastro do cliente');
            if (!$('#pos-wa-salvar-cadastro').data('touched')) {
                $('#pos-wa-salvar-cadastro').prop('checked', true);
            }
        } else {
            $('#pos-wa-salvar-wrap').hide();
        }

        var vaiSalvar = mostrarSalvar && $('#pos-wa-salvar-cadastro').is(':checked');
        $('#pos-wa-btn-enviar-txt').text(vaiSalvar ? 'Salvar e Abrir WhatsApp' : 'Abrir no WhatsApp');
    }

    function atualizarContadorCaracteres() {
        var len = ($('#pos-wa-mensagem').val() || '').length;
        $('#pos-wa-char-count').text(len + (len === 1 ? ' caractere' : ' caracteres'));
    }

    function selecionarTipoMensagemWa(tipo) {
        if (!tipo) tipo = 'feedback';
        waState.tipo = tipo;

        $('#pos-wa-type-pills .pos-wa-type-pill').removeClass('active');
        $('#pos-wa-type-pills .pos-wa-type-pill[data-tipo="' + tipo + '"]').addClass('active');

        var titulos = {
            feedback: 'Enviar Feedback no WhatsApp',
            google: 'Solicitar Avaliação Google & Instagram',
            cupom: 'Enviar Cupom de Fidelidade'
        };
        $('#posWaTitulo').text(titulos[tipo] || titulos.feedback);

        var texto = waState.mensagensEditadas[tipo] !== null
            ? waState.mensagensEditadas[tipo]
            : (waState.mensagensPadrao[tipo] || '');
        $('#pos-wa-mensagem').val(texto);
        atualizarContadorCaracteres();
    }

    function abrirModalWhatsapp(osId, tipoInicial, textoCustomizado) {
        var $modal = $('#modal-pos-whatsapp');
        if ($modal.parent()[0] !== document.body) {
            $modal.appendTo(document.body);
        }

        fecharModaisAbertosEAbrir('#modal-pos-whatsapp', function() {
            waState.osId = parseInt(osId, 10) || 0;
            waState.tipo = tipoInicial || 'feedback';
            waState.mensagensEditadas = { feedback: null, google: null, cupom: null };
            if (typeof textoCustomizado === 'string' && textoCustomizado.trim() !== '') {
                waState.mensagensEditadas[waState.tipo] = textoCustomizado;
            }
            $('#pos-wa-salvar-cadastro').data('touched', false);
            $('#pos-wa-meta').text('OS #' + waState.osId);
            $('#pos-wa-loading').show();
            $('#pos-wa-conteudo').hide();
            $modal.modal('show');

            $.getJSON('<?= site_url("pos_servico/detalhes_os") ?>/' + waState.osId, function(res) {
                if (!res || !res.result) {
                    $modal.modal('hide');
                    avisa('Não foi possível carregar os dados da O.S.', 'error');
                    return;
                }

                var it = res.item;
                waState.podeEditarCliente = !!res.pode_editar_cliente;
                waState.originalDigits = res.whatsapp || '';
                waState.statusAtual = it.status || 'pendente';
                waState.envios = res.envios || { feedback: null, google: null, cupom: null };
                waState.mensagensPadrao = {
                    feedback: (res.mensagens && res.mensagens.feedback) ? res.mensagens.feedback : '',
                    google: (res.mensagens && res.mensagens.google) ? res.mensagens.google : '',
                    cupom: (res.mensagens && res.mensagens.cupom) ? res.mensagens.cupom : ''
                };

                var ap = it.modelo_aparelho || it.checklist_modelo || $('<div>').html(it.descricaoProduto || '').text().trim() || 'Atendimento técnico';
                $('#pos-wa-meta').text('OS #' + it.idOs + ' • ' + (it.nomeCliente || 'Cliente') + ' • ' + ap);

                $('#pos-wa-sent-feedback').toggle(!!waState.envios.feedback).attr('title', waState.envios.feedback ? 'Enviado em ' + waState.envios.feedback : '');
                $('#pos-wa-sent-google').toggle(!!waState.envios.google).attr('title', waState.envios.google ? 'Enviado em ' + waState.envios.google : '');
                $('#pos-wa-sent-cupom').toggle(!!waState.envios.cupom).attr('title', waState.envios.cupom ? 'Enviado em ' + waState.envios.cupom : '');

                var semTel = !res.whatsapp;
                $('#pos-wa-missing-box').toggle(semTel);
                $('#pos-wa-telefone').val(semTel ? '' : formatarTelefoneBr(res.telefone_formatado || res.whatsapp));
                $('#pos-wa-salvar-cadastro').prop('checked', semTel);

                if (waState.statusAtual === 'verificado') {
                    $('#pos-wa-verificado-wrap').hide();
                    $('#pos-wa-marcar-verificado').prop('checked', false);
                } else {
                    $('#pos-wa-verificado-wrap').show();
                    $('#pos-wa-marcar-verificado').prop('checked', false);
                }

                $('#pos-wa-loading').hide();
                $('#pos-wa-conteudo').show();

                selecionarTipoMensagemWa(waState.tipo);
                atualizarUiTelefoneModalWa();

                if (semTel) {
                    setTimeout(function() {
                        $('#pos-wa-telefone').focus();
                    }, 60);
                }
            }).fail(function() {
                $modal.modal('hide');
                avisa('Erro ao consultar detalhes da O.S.', 'error');
            });
        });
    }

    function abrirModalFerramentas(osId, initialTab) {
        currentModalOsId = osId;
        var $modal = $('#modal-pos-ferramentas');
        if ($modal.parent()[0] !== document.body) {
            $modal.appendTo(document.body);
        }

        $.getJSON('<?= site_url("pos_servico/detalhes_os") ?>/' + osId, function(res) {
            if (!res || !res.result) {
                avisa('Erro ao carregar detalhes da OS.', 'error');
                return;
            }
            var it = res.item;
            currentModalZap = res.whatsapp || '';
            currentModalStatus = it.status || 'pendente';

            $('#mpos-titulo').text('OS #' + it.idOs + ' • ' + it.nomeCliente);
            $('#mpos-link-os').attr('href', '<?= site_url("os/visualizar") ?>/' + it.idOs);

            var dataFmt = it.data_conclusao ? it.data_conclusao.split('-').reverse().join('/') : '—';
            var diasNum = parseInt(it.dias_faturado || 0, 10);
            var diasTxt = diasNum === 0 ? 'Hoje' : (diasNum === 1 ? '1 dia' : diasNum + ' dias');
            var statusMap = { verificado: 'Verificado', ignorado: 'Arquivado', pendente: 'Não Verificado' };

            $('#rx-cliente').text(it.nomeCliente || '—');
            $('#rx-contato').text((res.telefone_formatado || 'Sem telefone') + (it.email_cliente ? ' | ' + it.email_cliente : ''));
            $('#rx-tecnico').text(it.nome_tecnico || '—');
            $('#rx-data-dias').text(dataFmt + ' (' + diasTxt + ')');

            var vFinal = parseFloat(it.valor_desconto) > 0 ? parseFloat(it.valor_desconto) : (parseFloat(it.totalProdutos || 0) + parseFloat(it.totalServicos || 0));
            $('#rx-valor').text('R$ ' + vFinal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
            $('#rx-garantia').text(it.garantia ? it.garantia + ' dias' : 'Sem garantia');

            var ap = it.modelo_aparelho || it.checklist_modelo || $('<div>').html(it.descricaoProduto || '').text().trim() || 'Não especificado';
            if (it.checklist_bateria) ap += ' (Bateria: ' + it.checklist_bateria + ')';
            $('#rx-aparelho').text(ap);
            $('#rx-defeito').text($('<div>').html(it.defeito || '').text().trim() || '—');
            $('#rx-laudo').text($('<div>').html(it.laudoTecnico || '').text().trim() || '—');
            $('#mpos-subtitulo').text(ap + ' • ' + (statusMap[currentModalStatus] || 'Não Verificado'));

            if (it.lista_servicos && it.lista_produtos) {
                $('#rx-itens').text('Serviços: ' + it.lista_servicos + ' | Peças: ' + it.lista_produtos);
            } else {
                $('#rx-itens').text(it.lista_servicos || it.lista_produtos || '—');
            }

            if (res.anotacoes && res.anotacoes.length) {
                var htmlAnot = '<ul style="margin:0; padding-left:16px;">';
                res.anotacoes.forEach(function(a) {
                    htmlAnot += '<li style="margin-bottom:3px;"><strong>' + a.data_hora + ':</strong> ' + $('<div>').text(a.anotacao).html() + '</li>';
                });
                htmlAnot += '</ul>';
                $('#rx-anotacoes').html(htmlAnot);
            } else {
                $('#rx-anotacoes').text('Nenhuma anotação registrada nesta OS.');
            }

            $('#txt-msg-feedback').val(res.mensagens.feedback || '');
            $('#txt-msg-google').val(res.mensagens.google || '');
            $('#txt-msg-cupom').val(res.mensagens.cupom || '');
            if (res.envios && res.envios.feedback) {
                $('#msg-badge-feedback').text('Enviado em ' + res.envios.feedback).show();
            } else {
                $('#msg-badge-feedback').hide();
            }
            if (res.envios && res.envios.google) {
                $('#msg-badge-google').text('Enviado em ' + res.envios.google).show();
            } else {
                $('#msg-badge-google').hide();
            }

            $('#aval-os-id').val(it.idOs);
            pintarEstrelas(it.avaliacao_nota || 5);
            $('#aval-comentario').val(it.avaliacao_comentario || '');
            $('#aval-internas').val(it.anotacoes_internas || '');
            $('#aval-retorno-data').val(it.retorno_agendado_data || '');
            $('#aval-retorno-motivo').val(it.retorno_agendado_motivo || '');
            var temNaAgenda = parseInt(res.retorno_agenda_evento_id || 0, 10) > 0;
            $('#pos-aval-agenda-badge').toggle(temNaAgenda).attr('href', res.url_agenda || '<?= site_url("agenda") ?>');
            $('#btn-lancar-retorno-agenda').html(
                temNaAgenda
                    ? '<i class="bx bx-refresh"></i> Atualizar na Agenda'
                    : '<i class="bx bx-calendar-plus"></i> Lançar na Agenda'
            );

            $('#cupom-os-id').val(it.idOs);
            $('#cupom-codigo').val(it.cupom_codigo || '');
            $('#cupom-tipo').val(it.cupom_tipo || 'porcento');
            var cValRaw = it.cupom_valor && parseFloat(it.cupom_valor) > 0 ? it.cupom_valor : '<?= htmlspecialchars($pos_configs["pos_cupom_padrao_valor"]) ?>';
            if (window.MaposMoneyInput) {
                window.MaposMoneyInput.setValue('#cupom-valor', cValRaw, {
                    isPercent: function () { return $('#cupom-tipo').val() !== 'real'; }
                });
            } else {
                $('#cupom-valor').val(cValRaw);
            }
            if (it.cupom_validade) {
                $('#cupom-validade').val(it.cupom_validade);
            }
            $('#cupom-utilizado').prop('checked', parseInt(it.cupom_utilizado, 10) === 1);
            atualizarPreviewCupomModal();

            $('.pos-mtab').removeClass('active');
            $('.pos-mpane').removeClass('active');
            var targetId = '#mpane-raiox';
            if (initialTab === 'cupom') targetId = '#mpane-cupom';
            else if (initialTab === 'mensagens') targetId = '#mpane-mensagens';
            else if (initialTab === 'avaliacao') targetId = '#mpane-avaliacao';

            $('.pos-mtab[data-target="' + targetId + '"]').addClass('active');
            $(targetId).addClass('active');
            atualizarBotaoVerificarRodape(targetId);

            fecharModaisAbertosEAbrir('#modal-pos-ferramentas', function() {
                $modal.modal('show');
            });
        });
    }

    function ativarArrastePills(seletor) {
        var el = document.querySelector(seletor);
        if (!el) return;
        var isDown = false;
        var startX = 0;
        var scrollLeft = 0;
        var dragged = false;
        var lastDragTime = 0;

        el.addEventListener('mousedown', function(e) {
            if (e.button !== 0) return;
            isDown = true;
            dragged = false;
            startX = e.pageX - el.offsetLeft;
            scrollLeft = el.scrollLeft;
        });
        window.addEventListener('mouseup', function() {
            if (!isDown) return;
            isDown = false;
            el.classList.remove('is-dragging');
            if (dragged) {
                lastDragTime = Date.now();
            }
        });
        el.addEventListener('mousemove', function(e) {
            if (!isDown) return;
            var x = e.pageX - el.offsetLeft;
            var walk = x - startX;
            if (Math.abs(walk) > 5) {
                dragged = true;
                el.classList.add('is-dragging');
                e.preventDefault();
                el.scrollLeft = scrollLeft - walk;
            }
        });
        el.addEventListener('click', function(e) {
            if (Date.now() - lastDragTime < 150) {
                e.preventDefault();
                e.stopPropagation();
            }
        }, true);

        var activeEl = el.querySelector('.active');
        if (activeEl && activeEl.scrollIntoView) {
            setTimeout(function() {
                activeEl.scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' });
            }, 80);
        }
    }

    $(document).ready(function() {
        $('#modal-pos-whatsapp, #modal-pos-ferramentas, #modal-pos-config, #modal-pos-relatorio').each(function() {
            if (this.parentNode !== document.body) {
                document.body.appendChild(this);
            }
        });

        $('#modal-pos-whatsapp, #modal-pos-ferramentas, #modal-pos-config, #modal-pos-relatorio')
            .on('show shown', function() {
                $('html, body').addClass('pos-modal-open');
            })
            .on('hidden', function() {
                if (!$('#modal-pos-whatsapp').hasClass('in')
                    && !$('#modal-pos-ferramentas').hasClass('in')
                    && !$('#modal-pos-config').hasClass('in')
                    && !$('#modal-pos-relatorio').hasClass('in')) {
                    $('html, body').removeClass('pos-modal-open');
                }
            });

        ativarArrastePills('#posFilterPills');
        ativarArrastePills('#posModalTabs');

        function atualizarColspanDetalhes() {
            var cols = (window.innerWidth <= 960) ? 4 : 5;
            $('td.pos-detalhe-cell').attr('colspan', cols);
        }
        atualizarColspanDetalhes();
        $(window).on('resize', atualizarColspanDetalhes);

        $(document).on('click', '.btn-toggle-detalhe', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var osId = $btn.data('os') || $btn.closest('tr').data('os-id');
            var $row = $('#pos-detalhe-row-' + osId);
            var $box = $('#pos-detalhe-box-' + osId);
            var isOpen = $btn.hasClass('active');

            atualizarColspanDetalhes();

            if (isOpen) {
                $btn.removeClass('active');
                $box.stop(true, true).slideUp(150, function() {
                    $row.removeClass('open');
                });
            } else {
                $btn.addClass('active');
                $row.addClass('open');
                $box.stop(true, true).slideDown(150);
            }
        });

        $(document).on('click', '.pos-mtab', function() {
            var target = $(this).data('target');
            $('.pos-mtab').removeClass('active');
            $(this).addClass('active');
            $('.pos-mpane').removeClass('active');
            $(target).addClass('active');
            atualizarBotaoVerificarRodape(target);
        });

        $('#star-picker i').on('click', function() {
            pintarEstrelas($(this).data('val'));
        });

        $(document).on('click', '.btn-abrir-ferramentas', function() {
            var osId = $(this).data('os');
            var tab = $(this).data('tab') || 'raiox';
            abrirModalFerramentas(osId, tab);
        });

        // Alternar status diretamente (Não Verificado <-> Verificado)
        $(document).on('click', '.btn-toggle-status', function() {
            var $btn = $(this);
            var osId = $btn.data('os');
            var atual = $btn.data('status');
            var novo = (atual === 'verificado') ? 'pendente' : 'verificado';

            $.post('<?= site_url("pos_servico/alterar_status") ?>', { os_id: osId, status: novo }, function(res) {
                if (res && res.result) {
                    atualizarStatusNoDom(osId, novo);
                    atualizarKpis(res.stats);
                    avisa(novo === 'verificado' ? 'OS #' + osId + ' marcada como Verificada!' : 'OS #' + osId + ' voltou para Não Verificado.', 'success');
                }
            }, 'json');
        });

        // Arquivar / Reativar no menu de ações
        $(document).on('click', '.btn-arquivar-pos', function() {
            var $btn = $(this);
            var osId = $btn.data('os');
            var atual = $btn.data('status');
            var novo = (atual === 'ignorado') ? 'pendente' : 'ignorado';

            $.post('<?= site_url("pos_servico/alterar_status") ?>', { os_id: osId, status: novo }, function(res) {
                if (res && res.result) {
                    atualizarStatusNoDom(osId, novo);
                    atualizarKpis(res.stats);
                    avisa(novo === 'ignorado' ? 'OS #' + osId + ' arquivada.' : 'OS #' + osId + ' reativada.', 'success');
                }
            }, 'json');
        });

        // Ação de Enviar Feedback / Avaliar Google/Insta (abre menu clean moderno)
        $(document).on('click', '.btn-acao-whats', function(e) {
            e.preventDefault();
            var osId = $(this).data('os');
            var tipo = $(this).data('tipo') || 'feedback';
            abrirModalWhatsapp(osId, tipo);
        });

        // Botão Cadastrar/Editar telefone dentro do Raio-X
        $('#rx-btn-editar-tel').on('click', function() {
            if (!currentModalOsId) return;
            abrirModalWhatsapp(currentModalOsId, 'feedback');
        });

        // Eventos do Modal WhatsApp
        $('#pos-wa-type-pills').on('click', '.pos-wa-type-pill', function() {
            var novoTipo = $(this).data('tipo');
            selecionarTipoMensagemWa(novoTipo);
        });

        $('#pos-wa-telefone').on('input', function() {
            var raw = $(this).val();
            var fmt = formatarTelefoneBr(raw);
            if (fmt !== raw) {
                $(this).val(fmt);
            }
            atualizarUiTelefoneModalWa();
        }).on('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $('#pos-wa-btn-enviar').trigger('click');
            }
        });

        $('#pos-wa-salvar-cadastro').on('change', function() {
            $(this).data('touched', true);
            atualizarUiTelefoneModalWa();
        });

        $('#pos-wa-mensagem').on('input', function() {
            waState.mensagensEditadas[waState.tipo] = $(this).val();
            atualizarContadorCaracteres();
        });

        $('#pos-wa-btn-copiar').on('click', function() {
            var txt = $('#pos-wa-mensagem').val() || '';
            if (!txt) return;
            copiarTexto(txt).then(function() {
                avisa('Mensagem copiada!', 'success');
            }).catch(function() {
                avisa('Não foi possível copiar a mensagem.', 'error');
            });
        });

        $('#pos-wa-btn-restaurar').on('click', function() {
            waState.mensagensEditadas[waState.tipo] = null;
            $('#pos-wa-mensagem').val(waState.mensagensPadrao[waState.tipo] || '');
            atualizarContadorCaracteres();
        });

        $('#pos-wa-btn-enviar').on('click', function() {
            var $btn = $(this);
            if ($btn.prop('disabled')) return;

            var telVal = $('#pos-wa-telefone').val() || '';
            var waNum = montarNumeroWhatsapp(telVal);
            if (!waNum) {
                $('#pos-wa-telefone').addClass('is-invalid').focus();
                $('#pos-wa-phone-error').show();
                avisa('Informe um número de telefone válido com DDD.', 'error');
                return;
            }

            var msg = $('#pos-wa-mensagem').val() || '';
            var waUrl = 'https://api.whatsapp.com/send?phone=' + encodeURIComponent(waNum) + '&text=' + encodeURIComponent(msg);
            var marcarVerif = $('#pos-wa-marcar-verificado').is(':checked') ? '1' : '0';
            var vaiSalvar = $('#pos-wa-salvar-wrap').is(':visible') && $('#pos-wa-salvar-cadastro').is(':checked');

            var registrarEFechar = function(msgSucesso) {
                $.post('<?= site_url("pos_servico/registrar_envio") ?>', {
                    os_id: waState.osId,
                    tipo: waState.tipo,
                    marcar_verificado: marcarVerif
                }, function(regRes) {
                    if (regRes && regRes.result) {
                        adicionarBadgeEnvioNoDom(waState.osId, waState.tipo, regRes.horario);
                        if (regRes.status) {
                            atualizarStatusNoDom(waState.osId, regRes.status);
                        }
                        if (regRes.stats) {
                            atualizarKpis(regRes.stats);
                        }
                    }
                }, 'json');

                avisa(msgSucesso, 'success');
                $('#modal-pos-whatsapp').modal('hide');
            };

            if (vaiSalvar) {
                var waWin = window.open('about:blank', '_blank');
                $btn.prop('disabled', true);
                $('#pos-wa-btn-enviar-txt').text('Salvando...');

                $.post('<?= site_url("pos_servico/salvar_telefone_cliente") ?>', {
                    os_id: waState.osId,
                    telefone: telVal
                }, function(res) {
                    if (!res || !res.result) {
                        if (waWin) { try { waWin.close(); } catch (err) {} }
                        avisa((res && res.message) || 'Não foi possível salvar o telefone.', 'error');
                        return;
                    }

                    waState.originalDigits = res.whatsapp || waNum;
                    currentModalZap = waState.originalDigits;
                    atualizarTelefoneNoDom(waState.osId, res.telefone_formatado || formatarTelefoneBr(telVal));
                    if (res.stats) {
                        atualizarKpis(res.stats);
                    }

                    var finalUrl = 'https://api.whatsapp.com/send?phone=' + encodeURIComponent(res.whatsapp || waNum) + '&text=' + encodeURIComponent(msg);
                    if (waWin && !waWin.closed) {
                        waWin.location.href = finalUrl;
                    } else {
                        window.open(finalUrl, '_blank', 'noopener');
                    }

                    registrarEFechar('Telefone salvo no cadastro e WhatsApp aberto!');
                }, 'json').fail(function(xhr) {
                    if (waWin) { try { waWin.close(); } catch (err) {} }
                    var errMsg = 'Erro ao salvar o telefone no cadastro do cliente.';
                    if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                        errMsg = xhr.responseJSON.message;
                    }
                    avisa(errMsg, 'error');
                }).always(function() {
                    $btn.prop('disabled', false);
                    atualizarUiTelefoneModalWa();
                });
            } else {
                window.open(waUrl, '_blank', 'noopener');
                registrarEFechar('WhatsApp aberto para envio!');
            }
        });

        // Copiar texto no modal Ferramentas
        $(document).on('click', '.btn-copiar-msg', function() {
            var target = $(this).data('target');
            var txt = $(target).val();
            if (!txt) return;
            copiarTexto(txt).then(function() {
                avisa('Mensagem copiada para a área de transferência!', 'success');
            }).catch(function() {
                avisa('Não foi possível copiar a mensagem.', 'error');
            });
        });

        // Enviar pelo WhatsApp a partir do modal Ferramentas (se sem telefone, abre o menu de cadastro + WhatsApp)
        $(document).on('click', '.btn-disparar-modal-whats', function() {
            var target = $(this).data('target');
            var tipo = $(this).data('tipo') || 'feedback';
            var txt = $(target).val();
            if (!currentModalZap) {
                abrirModalWhatsapp(currentModalOsId, tipo, txt);
                return;
            }
            window.open('https://api.whatsapp.com/send?phone=' + encodeURIComponent(currentModalZap) + '&text=' + encodeURIComponent(txt || ''), '_blank', 'noopener');
            $.post('<?= site_url("pos_servico/registrar_envio") ?>', { os_id: currentModalOsId, tipo: tipo }, function(regRes) {
                if (regRes && regRes.result) {
                    adicionarBadgeEnvioNoDom(currentModalOsId, tipo, regRes.horario);
                }
            }, 'json');
        });

        // Salvar Avaliação e Feedback
        $('#form-pos-avaliacao').on('submit', function(e) {
            e.preventDefault();
            $.post('<?= site_url("pos_servico/salvar_avaliacao") ?>', $(this).serialize(), function(res) {
                if (res && res.result) {
                    avisa('Avaliação e acompanhamento salvos com sucesso!', 'success');
                    $('#modal-pos-ferramentas').modal('hide');
                    setTimeout(function() { location.reload(); }, 500);
                }
            }, 'json');
        });

        // Gerar / Salvar Cupom
        $('#form-pos-cupom').on('submit', function(e) {
            e.preventDefault();
            $.post('<?= site_url("pos_servico/gerar_cupom") ?>', $(this).serialize(), function(res) {
                if (res && res.result) {
                    $('#cupom-codigo').val(res.cupom_codigo);
                    $('#txt-msg-cupom').val(res.msg_cupom);
                    atualizarKpis(res.stats);
                    var usadoCls = res.cupom_utilizado ? 'usado' : '';
                    var cupomHtml = '<span class="pos-cupom-tag ' + usadoCls + ' btn-abrir-ferramentas" data-os="' + currentModalOsId + '" data-tab="cupom"><i class="bx bxs-coupon"></i> ' + res.cupom_codigo + '</span>';
                    $('#cell-cupom-' + currentModalOsId).html(cupomHtml);
                    $('#badge-cupom-inline-' + currentModalOsId).html(cupomHtml);
                    atualizarPreviewCupomModal();
                    avisa('Cupom ' + res.cupom_codigo + ' gerado e mensagem atualizada!', 'success');
                }
            }, 'json');
        });

        // Botão Marcar como Verificado no rodapé do modal Ferramentas
        $('#mpos-btn-marcar-verificado').on('click', function() {
            if (!currentModalOsId) return;
            $.post('<?= site_url("pos_servico/alterar_status") ?>', { os_id: currentModalOsId, status: 'verificado' }, function(res) {
                if (res && res.result) {
                    atualizarStatusNoDom(currentModalOsId, 'verificado');
                    atualizarKpis(res.stats);
                    avisa('OS #' + currentModalOsId + ' marcada como Verificada!', 'success');
                    $('#modal-pos-ferramentas').modal('hide');
                }
            }, 'json');
        });

        // Abrir e salvar Configurações
        $('#btn-abrir-config-pos').on('click', function() {
            var $cfg = $('#modal-pos-config');
            if ($cfg.parent()[0] !== document.body) {
                $cfg.appendTo(document.body);
            }
            $cfg.modal('show');
        });

        // Lançar / Atualizar retorno na Agenda & Fluxos (botão no modal e clique direto na listagem)
        function atualizarRetornoAgendaNoDom(osId, dataFmt) {
            var curto = dataFmt ? dataFmt.slice(0, 5) : '';
            $('[data-pos-retorno-os="' + osId + '"]').each(function() {
                var isDetalhe = $(this).closest('.pos-detalhe-val').length > 0;
                var txt = isDetalhe ? ('Na Agenda • ' + dataFmt) : ('Retorno ' + curto);
                $(this).html(
                    '<button type="button" class="pos-retorno-pill is-na-agenda" title="Retorno lançado na Agenda & Fluxos">' +
                    '<i class="bx bx-calendar-check"></i> ' + txt + '</button>'
                );
            });
        }

        function executarLancamentoAgenda(osId, dataSql, motivo, onOk) {
            if (!osId || !dataSql) {
                avisa('Informe a data da revisão preventiva antes de lançar na Agenda.', 'error');
                return;
            }
            $.post('<?= site_url("pos_servico/agendar_retorno_agenda") ?>', {
                os_id: osId,
                data: dataSql,
                motivo: motivo || ''
            }, function(res) {
                if (res && res.result) {
                    atualizarRetornoAgendaNoDom(osId, res.data_fmt);
                    if (res.stats) atualizarKpis(res.stats);
                    avisa(res.message || 'Retorno lançado na Agenda!', 'success');
                    if (typeof onOk === 'function') onOk(res);
                } else {
                    avisa((res && res.message) || 'Não foi possível lançar na Agenda.', 'error');
                }
            }, 'json').fail(function() {
                avisa('Erro ao comunicar com a Agenda.', 'error');
            });
        }

        $('#btn-lancar-retorno-agenda').on('click', function() {
            var dataSql = $('#aval-retorno-data').val();
            var motivo = $('#aval-retorno-motivo').val();
            executarLancamentoAgenda(currentModalOsId, dataSql, motivo, function(res) {
                $('#pos-aval-agenda-badge').show().attr('href', res.url_agenda || '<?= site_url("agenda") ?>');
                $('#btn-lancar-retorno-agenda').html('<i class="bx bx-refresh"></i> Atualizar na Agenda');
            });
        });

        $(document).on('click', '.btn-lancar-retorno-direto', function() {
            var $btn = $(this);
            executarLancamentoAgenda($btn.data('os'), $btn.data('data'), $btn.data('motivo'));
        });

        // Relatório de Satisfação e Pós-Venda
        function carregarRelatorioPos(periodo) {
            $('#pos-rel-period-pills .pos-rel-period-btn').removeClass('active')
                .filter('[data-periodo="' + periodo + '"]').addClass('active');
            $('#btn-exportar-rel-xlsx').attr('href', '<?= site_url("pos_servico/exportar_relatorio") ?>?periodo=' + encodeURIComponent(periodo));
            $('#pos-rel-loading').show();
            $('#pos-rel-conteudo').hide();

            $.getJSON('<?= site_url("pos_servico/relatorio_dados") ?>', { periodo: periodo }, function(res) {
                if (!res || !res.result || !res.dados) {
                    avisa('Não foi possível carregar o relatório.', 'error');
                    return;
                }
                var r = res.dados.resumo || {};
                var dist = res.dados.distribuicao || {};
                var tecs = res.dados.por_tecnico || [];
                var avs = res.dados.avaliacoes_recentes || [];

                $('#rel-taxa-verif').text((r.taxa_verificacao || 0) + '%');
                $('#rel-taxa-verif-sub').text((r.verificados || 0) + ' de ' + (r.total_os || 0) + ' O.S.');
                $('#rel-media').text(r.media_geral > 0 ? String(Number(r.media_geral).toFixed(1)).replace('.', ',') + ' ★' : '—');
                $('#rel-media-sub').text((r.total_avaliacoes || 0) + ' avaliações');
                $('#rel-feedbacks').text(r.feedbacks_enviados || 0);
                $('#rel-retornos-sub').text((r.retornos_agendados || 0) + ' retornos agendados');
                $('#rel-cupons').text((r.cupons_resgatados || 0) + ' / ' + (r.total_cupons || 0));
                $('#rel-cupons-sub').text((r.taxa_resgate || 0) + '% de conversão');

                var totalAv = Math.max(1, r.total_avaliacoes || 0);
                var distHtml = '';
                [5, 4, 3, 2, 1].forEach(function(n) {
                    var qtd = parseInt(dist[n] || 0, 10);
                    var pct = r.total_avaliacoes > 0 ? Math.round((qtd / totalAv) * 100) : 0;
                    distHtml += '<div class="pos-rel-bar-row">' +
                        '<span>' + n + ' ★</span>' +
                        '<div class="pos-rel-bar-track"><div class="pos-rel-bar-fill" style="width:' + pct + '%;"></div></div>' +
                        '<span style="text-align:right;">' + qtd + '</span>' +
                        '</div>';
                });
                $('#pos-rel-dist').html(distHtml);

                var tbodyHtml = '';
                var cardsHtml = '';
                if (!tecs.length) {
                    tbodyHtml = '<tr><td colspan="5" style="color:#64748b;">Nenhum registro neste período.</td></tr>';
                    cardsHtml = '<div style="color:#64748b; font-size:12px;">Nenhum registro neste período.</div>';
                } else {
                    tecs.forEach(function(t) {
                        var mediaStr = t.media_nota > 0 ? String(Number(t.media_nota).toFixed(1)).replace('.', ',') + ' ★' : '—';
                        var nomeEsc = $('<div>').text(t.tecnico_nome).html();
                        tbodyHtml += '<tr>' +
                            '<td><strong>' + nomeEsc + '</strong></td>' +
                            '<td>' + t.total_os + '</td>' +
                            '<td>' + t.verificados + ' (' + t.taxa_verificacao + '%)</td>' +
                            '<td>' + mediaStr + '</td>' +
                            '<td>' + t.cupons_resgatados + ' / ' + t.cupons_gerados + '</td>' +
                            '</tr>';
                        cardsHtml += '<div class="pos-rel-tec-card">' +
                            '<div style="display:flex; justify-content:space-between; font-weight:700; margin-bottom:4px;">' +
                            '<span>' + nomeEsc + '</span><span>' + mediaStr + '</span></div>' +
                            '<div style="color:#64748b;">O.S.: <strong>' + t.total_os + '</strong> • Verificadas: <strong>' + t.verificados + ' (' + t.taxa_verificacao + '%)</strong> • Cupons: <strong>' + t.cupons_resgatados + '/' + t.cupons_gerados + '</strong></div>' +
                            '</div>';
                    });
                }
                $('#pos-rel-tec-tbody').html(tbodyHtml);
                $('#pos-rel-tec-cards').html(cardsHtml);

                var avHtml = '';
                if (!avs.length) {
                    avHtml = '<div style="color:#64748b; font-size:12px;">Nenhuma avaliação registrada neste período.</div>';
                } else {
                    avs.forEach(function(a) {
                        var cliEsc = $('<div>').text(a.cliente).html();
                        var tecEsc = $('<div>').text(a.tecnico).html();
                        var comEsc = a.comentario ? $('<div>').text(a.comentario).html() : '<em>Sem comentário</em>';
                        avHtml += '<div class="pos-rel-av-item">' +
                            '<div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">' +
                            '<strong>OS #' + a.os_id + ' • ' + cliEsc + '</strong>' +
                            '<span style="color:#f59e0b; font-weight:700;">' + a.nota + ' ★</span>' +
                            '</div>' +
                            '<div style="color:#64748b; font-size:11px; margin:2px 0;">Técnico: ' + tecEsc + ' • ' + a.data_conclusao + '</div>' +
                            '<div>' + comEsc + '</div>' +
                            '</div>';
                    });
                }
                $('#pos-rel-recentes').html(avHtml);

                $('#pos-rel-loading').hide();
                $('#pos-rel-conteudo').show();
            }).fail(function() {
                $('#pos-rel-loading').hide();
                avisa('Erro ao carregar indicadores do relatório.', 'error');
            });
        }

        $('#btn-abrir-relatorio-pos').on('click', function() {
            var $rel = $('#modal-pos-relatorio');
            if ($rel.parent()[0] !== document.body) {
                $rel.appendTo(document.body);
            }
            fecharModaisAbertosEAbrir('#modal-pos-relatorio', function() {
                $rel.modal('show');
                carregarRelatorioPos(30);
            });
        });

        $('#pos-rel-period-pills').on('click', '.pos-rel-period-btn', function() {
            carregarRelatorioPos(parseInt($(this).data('periodo'), 10) || 0);
        });

        if (window.MaposMoneyInput) {
            window.MaposMoneyInput.attach('#cupom-valor', {
                isPercent: function () { return $('#cupom-tipo').val() !== 'real'; }
            });
            window.MaposMoneyInput.attach('input[name="pos_cupom_padrao_valor"]', {
                isPercent: function () { return $('select[name="pos_cupom_padrao_tipo"]').val() !== 'real'; }
            });
            $('#cupom-tipo').on('change', function () {
                window.MaposMoneyInput.switchMode('#cupom-valor', $(this).val() === 'real' ? 'real' : 'porcento');
                atualizarPreviewCupomModal();
            });
            $('select[name="pos_cupom_padrao_tipo"]').on('change', function () {
                window.MaposMoneyInput.switchMode('input[name="pos_cupom_padrao_valor"]', $(this).val() === 'real' ? 'real' : 'porcento');
            });
        }

        $('#cupom-codigo, #cupom-tipo, #cupom-valor, #cupom-validade, #cupom-utilizado').on('input change', atualizarPreviewCupomModal);

        $('#btn-restaurar-templates-config').on('click', function() {
            if (defaultTemplatesCfg.pos_msg_feedback) $('#cfg-msg-feedback').val(defaultTemplatesCfg.pos_msg_feedback);
            if (defaultTemplatesCfg.pos_msg_google) $('#cfg-msg-google').val(defaultTemplatesCfg.pos_msg_google);
            if (defaultTemplatesCfg.pos_msg_cupom) $('#cfg-msg-cupom').val(defaultTemplatesCfg.pos_msg_cupom);
            avisa('Modelos padrão restaurados. Clique em Salvar Configurações para aplicar.', 'info');
        });

        $('#form-pos-config').on('submit', function(e) {
            e.preventDefault();
            $.post('<?= site_url("pos_servico/salvar_configuracoes") ?>', $(this).serialize(), function(res) {
                if (res && res.result) {
                    $('#modal-pos-config').modal('hide');
                    avisa(res.message || 'Configurações salvas!', 'success');
                    setTimeout(function() { location.reload(); }, 500);
                }
            }, 'json');
        });

        // Auto-abrir modal de WhatsApp quando vier do popup de rodapé (?focus_os=X&abrir_whats=...)
        if (focusOsInicial > 0 && abrirWhatsInicial) {
            if (window.history && window.history.replaceState) {
                try {
                    var cleanUrl = new URL(window.location.href);
                    cleanUrl.searchParams.delete('abrir_whats');
                    window.history.replaceState({}, '', cleanUrl.toString());
                } catch (err) {}
            }
            abrirModalWhatsapp(focusOsInicial, abrirWhatsInicial);
        }
    });
})(jQuery);
</script>
