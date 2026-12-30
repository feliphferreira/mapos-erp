<?php
$isDarkChk = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
?>
<link rel="stylesheet" href="<?= base_url() ?>assets/css/table-custom.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
    /* Integração visual do Checklist 3.0 dentro do tema nativo do MapOS */
    .checklist-module-wrapper {
        font-family: 'Open Sans', 'Segoe UI', Tahoma, sans-serif;
        color: #333;
        max-width: 100%;
    }
    .checklist-module-wrapper *,
    .checklist-module-wrapper *::before,
    .checklist-module-wrapper *::after {
        box-sizing: border-box;
    }
    .checklist-module-wrapper .widget-box {
        margin-top: 0 !important;
        border-radius: 10px;
        overflow: hidden;
    }
    .checklist-module-wrapper .widget-title {
        margin: 0 !important;
        height: auto !important;
        min-height: 40px;
        display: flex;
        align-items: center;
    }
    .checklist-module-wrapper .widget-title h5 {
        float: none !important;
        margin: 0 !important;
        padding: 9px 12px 9px 4px !important;
        line-height: 1.35 !important;
    }
    .checklist-module-wrapper .card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        margin-bottom: 16px;
    }
    .checklist-module-wrapper .card-body {
        padding: 12px;
    }
    .checklist-module-wrapper .bg-light {
        background-color: #f8fafc !important;
    }
    .checklist-module-wrapper .shadow-sm {
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
    }
    .checklist-module-wrapper .p-3 { padding: 14px !important; }
    .checklist-module-wrapper .p-4 { padding: 18px !important; }
    .checklist-module-wrapper .mb-0 { margin-bottom: 0 !important; }
    .checklist-module-wrapper .mb-1 { margin-bottom: 4px !important; }
    .checklist-module-wrapper .mb-2 { margin-bottom: 8px !important; }
    .checklist-module-wrapper .mb-3 { margin-bottom: 12px !important; }
    .checklist-module-wrapper .mb-4 { margin-bottom: 18px !important; }
    .checklist-module-wrapper .mt-2 { margin-top: 8px !important; }
    .checklist-module-wrapper .me-1 { margin-right: 4px !important; }
    .checklist-module-wrapper .me-2 { margin-right: 8px !important; }
    .checklist-module-wrapper .mx-auto { margin-left: auto !important; margin-right: auto !important; }
    .checklist-module-wrapper .text-center { text-align: center !important; }
    .checklist-module-wrapper .text-start { text-align: left !important; }
    .checklist-module-wrapper .text-end { text-align: right !important; }
    .checklist-module-wrapper .text-uppercase { text-transform: uppercase !important; }
    .checklist-module-wrapper .fw-bold { font-weight: 700 !important; }
    .checklist-module-wrapper .fw-medium { font-weight: 600 !important; }
    .checklist-module-wrapper .small { font-size: 11px !important; }
    .checklist-module-wrapper .text-muted,
    .checklist-module-wrapper .text-secondary { color: #64748b !important; }
    .checklist-module-wrapper .d-none { display: none !important; }
    .checklist-module-wrapper .d-flex { display: flex !important; }
    .checklist-module-wrapper .flex-wrap { flex-wrap: wrap !important; }
    .checklist-module-wrapper .justify-content-between { justify-content: space-between !important; }
    .checklist-module-wrapper .justify-content-md-end { justify-content: flex-end !important; }
    .checklist-module-wrapper .align-items-center { align-items: center !important; }
    .checklist-module-wrapper .gap-2 { gap: 8px !important; }
    .checklist-module-wrapper .gap-3 { gap: 14px !important; }
    .checklist-module-wrapper .position-relative { position: relative !important; }
    .checklist-module-wrapper .position-absolute { position: absolute !important; }
    .checklist-module-wrapper .top-0 { top: 0 !important; }
    .checklist-module-wrapper .end-0 { right: 0 !important; }

    /* Grid responsivo compatível com mobile e desktop */
    .checklist-module-wrapper .row {
        display: flex;
        flex-wrap: wrap;
        margin-left: -8px;
        margin-right: -8px;
    }
    .checklist-module-wrapper .row > [class*="col-"] {
        padding-left: 8px;
        padding-right: 8px;
        margin-bottom: 10px;
        width: 100%;
        min-width: 0;
    }
    @media (min-width: 768px) {
        .checklist-module-wrapper .col-md-2 { width: 16.666667%; }
        .checklist-module-wrapper .col-md-5 { width: 41.666667%; }
        .checklist-module-wrapper .col-md-6 { width: 50%; }
        .checklist-module-wrapper .col-md-12 { width: 100%; }
    }

    /* Inputs e Selects limpos sem conflito com Bootstrap 2 */
    .checklist-module-wrapper .form-label {
        display: block;
        margin-bottom: 4px;
        font-size: 12px;
        font-weight: 600;
        color: #475569;
    }
    .checklist-module-wrapper .form-control,
    .checklist-module-wrapper .form-select {
        display: block;
        width: 100% !important;
        max-width: 100% !important;
        height: 36px !important;
        padding: 6px 10px !important;
        font-size: 13px !important;
        line-height: 1.4 !important;
        color: #1e293b !important;
        background-color: #fff !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 6px !important;
        margin-bottom: 0 !important;
        box-shadow: none !important;
    }
    .checklist-module-wrapper select.form-select {
        padding-right: 22px !important;
    }
    .checklist-module-wrapper textarea.form-control {
        height: auto !important;
        min-height: 80px;
    }
    .checklist-module-wrapper .form-control-sm,
    .checklist-module-wrapper .form-select-sm {
        height: 32px !important;
        padding: 4px 6px !important;
        font-size: 12px !important;
    }
    .checklist-module-wrapper .tests-table {
        width: 100%;
        min-width: 580px;
        table-layout: auto;
    }
    .checklist-module-wrapper .tests-table th,
    .checklist-module-wrapper .tests-table td {
        vertical-align: middle !important;
        padding: 6px 8px !important;
        white-space: nowrap !important;
    }
    .checklist-module-wrapper .tests-table .col-test-item {
        width: 36%;
        min-width: 195px;
        font-size: 12.5px;
        line-height: 1.3;
    }
    .checklist-module-wrapper .tests-table .col-test-status {
        width: 28%;
        min-width: 155px;
    }
    .checklist-module-wrapper .tests-table .col-test-obs {
        width: 36%;
        min-width: 210px;
    }
    .checklist-module-wrapper .tests-table select.form-select-sm,
    .checklist-module-wrapper .tests-table input.form-control-sm {
        width: 100% !important;
        min-width: 100% !important;
    }
    .checklist-module-wrapper .form-control:focus,
    .checklist-module-wrapper .form-select:focus {
        border-color: #48C0C0 !important;
        outline: none !important;
        box-shadow: 0 0 0 2px rgba(72, 192, 192, 0.2) !important;
    }

    /* Input group alinhado perfeitamente sem estourar em telas estreitas */
    .checklist-module-wrapper .input-group {
        display: flex !important;
        align-items: center !important;
        width: 100%;
        max-width: 100%;
    }
    .checklist-module-wrapper .input-group .form-control {
        flex: 1 1 0% !important;
        width: 1% !important;
        min-width: 0 !important;
        height: 36px !important;
        margin: 0 !important;
        border-top-right-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
    }
    .checklist-module-wrapper .input-group .input-group-text {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        height: 36px !important;
        margin: 0 !important;
        padding: 0 10px;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        border-right: 0;
        border-radius: 6px 0 0 6px;
        font-size: 12px;
        color: #475569;
        box-sizing: border-box !important;
    }
    .checklist-module-wrapper .input-group .input-group-text + .form-control {
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
        border-top-right-radius: 6px !important;
        border-bottom-right-radius: 6px !important;
    }
    .checklist-module-wrapper .input-group > .btn,
    .checklist-module-wrapper .input-group > a.btn {
        display: inline-flex !important;
        flex: 0 0 auto;
        align-items: center !important;
        justify-content: center !important;
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
        border-top-right-radius: 6px !important;
        border-bottom-right-radius: 6px !important;
        margin: 0 !important;
        height: 36px !important;
        min-height: 36px !important;
        max-height: 36px !important;
        padding: 0 12px !important;
        line-height: 1 !important;
        vertical-align: middle !important;
        white-space: nowrap;
        box-sizing: border-box !important;
    }
    .checklist-module-wrapper .input-group.input-group-sm .form-control,
    .checklist-module-wrapper .input-group.input-group-sm .input-group-text,
    .checklist-module-wrapper .input-group.input-group-sm > .btn {
        height: 32px !important;
        min-height: 32px !important;
        max-height: 32px !important;
    }

    /* Botões principais uniformes */
    .checklist-module-wrapper .button.btn,
    #paymentMethodsModal .button.btn {
        display: inline-flex;
        align-items: center;
        justify-content: flex-start !important;
        height: 36px !important;
        min-height: 36px !important;
        line-height: 36px !important;
        margin: 0 !important;
        padding: 0 !important;
        border-radius: 7px !important;
        overflow: hidden;
        box-sizing: border-box !important;
    }
    .checklist-module-wrapper .button.btn .button__icon,
    #paymentMethodsModal .button.btn .button__icon {
        flex: 0 0 auto !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        padding: 0 10px;
    }
    .checklist-module-wrapper .button.btn .button__text2,
    #paymentMethodsModal .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 14px 0 4px;
        white-space: nowrap;
    }
    .checklist-actions-bar {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        align-items: center;
        gap: 8px;
        margin-top: 15px;
    }

    /* Títulos de seção, Segurança e Senha/Padrão */
    .checklist-module-wrapper .section-title {
        color: #2d3748;
        font-size: 15px;
        font-weight: 700;
        margin: 10px 0 14px 0;
        border-bottom: 2px solid #48C0C0;
        padding-bottom: 6px;
    }
    .checklist-module-wrapper .pattern-lock-container {
        display: flex;
        justify-content: center;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 10px;
        width: 220px;
        max-width: 100%;
    }
    .checklist-module-wrapper #patternLockCanvas {
        touch-action: none;
        cursor: crosshair;
        display: block;
    }
    .checklist-pattern-status {
        margin-top: 8px;
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        min-height: 18px;
    }
    .checklist-pattern-status.is-filled {
        color: #0f766e;
    }
    .checklist-sec-dot {
        display: none;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #16a34a;
        margin-left: 6px;
        vertical-align: middle;
    }
    .checklist-sec-dot.is-active {
        display: inline-block;
    }
    .checklist-pass-wrap {
        position: relative;
        display: flex;
        align-items: center;
        gap: 6px;
        margin-top: 4px;
    }
    .checklist-pass-wrap input {
        flex: 1 1 auto;
        min-width: 0;
    }
    .checklist-pass-wrap .btn,
    .chk-pattern-clear-btn {
        height: 36px !important;
        min-height: 36px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px;
        margin: 0 !important;
        padding: 0 12px !important;
        border-radius: 6px !important;
        box-sizing: border-box !important;
    }

    /* Seções em cards simétricos modernos */
    .checklist-module-wrapper .chk-equal-row {
        align-items: stretch;
    }
    .checklist-module-wrapper .chk-equal-row > [class*="col-"] {
        display: flex;
        flex-direction: column;
    }
    .checklist-module-wrapper .chk-form-section-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 16px;
        height: 100%;
        display: flex;
        flex-direction: column;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .checklist-module-wrapper .chk-sec-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        padding-bottom: 8px;
        margin-bottom: 14px;
        border-bottom: 2px solid #48C0C0;
    }
    .checklist-module-wrapper .chk-sec-head .section-title {
        margin: 0 !important;
        padding: 0 !important;
        border-bottom: none !important;
    }
    .checklist-module-wrapper .chk-sec-head-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .checklist-module-wrapper .chk-sec-head-actions .btn {
        height: 30px !important;
        min-height: 30px !important;
        padding: 0 10px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 4px;
        border-radius: 6px !important;
        font-size: 12px !important;
        margin: 0 !important;
    }

    /* Cards de toggle de Estado Físico */
    .checklist-module-wrapper .chk-damage-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }
    .checklist-module-wrapper .chk-damage-toggle {
        display: flex !important;
        align-items: center;
        gap: 10px;
        padding: 11px 13px;
        margin: 0 !important;
        border-radius: 9px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        cursor: pointer;
        user-select: none;
        transition: all 0.16s ease;
    }
    .checklist-module-wrapper .chk-damage-toggle input[type="checkbox"] {
        width: 17px !important;
        height: 17px !important;
        margin: 0 !important;
        flex: 0 0 auto;
        cursor: pointer;
        accent-color: #d97706;
    }
    .checklist-module-wrapper .chk-damage-toggle span {
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        line-height: 1.3;
        word-break: break-word;
    }
    .checklist-module-wrapper .chk-damage-toggle.is-checked {
        background: #fef3c7;
        border-color: #f59e0b;
    }
    .checklist-module-wrapper .chk-damage-toggle.is-checked span {
        color: #92400e;
    }

    /* Barra de ferramentas e filtros da Tabela de Testes */
    .checklist-module-wrapper .chk-tests-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 12px;
    }
    .checklist-module-wrapper .chk-tests-left {
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 1 1 260px;
        min-width: 0;
        max-width: 100%;
    }
    .checklist-module-wrapper .chk-tests-counter {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 30px;
        padding: 0 11px;
        border-radius: 999px;
        background: rgba(72, 192, 192, 0.15);
        color: #0f766e;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        flex: 0 0 auto;
    }
    .checklist-module-wrapper .chk-filter-pills {
        display: flex;
        flex-wrap: nowrap !important;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        gap: 6px;
        padding: 2px 0;
        min-width: 0;
        flex: 1 1 auto;
        cursor: grab;
    }
    .checklist-module-wrapper .chk-filter-pills::-webkit-scrollbar {
        display: none;
    }
    .checklist-module-wrapper .chk-filter-pill {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 30px;
        padding: 0 12px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        margin: 0;
        transition: all 0.15s ease;
    }
    .checklist-module-wrapper .chk-filter-pill.is-active {
        background: #0f766e;
        border-color: #0f766e;
        color: #ffffff;
    }
    .checklist-module-wrapper .chk-bulk-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .checklist-module-wrapper .chk-bulk-actions .btn {
        height: 30px !important;
        min-height: 30px !important;
        padding: 0 10px !important;
        border-radius: 6px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 4px;
        font-size: 12px !important;
        font-weight: 600 !important;
        margin: 0 !important;
    }

    /* Pílulas interativas de status 1-clique na Tabela de Testes */
    .checklist-module-wrapper .chk-status-group {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        align-items: center;
    }
    .checklist-module-wrapper .chk-st-btn {
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #475569;
        border-radius: 7px;
        height: 28px;
        padding: 0 8px;
        font-size: 11.5px;
        font-weight: 700;
        line-height: 1;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
        margin: 0;
        transition: all 0.14s ease;
    }
    .checklist-module-wrapper .chk-st-btn:hover {
        border-color: #94a3b8;
    }
    .checklist-module-wrapper .chk-st-btn.is-active[data-status="Sim"] {
        background: #16a34a;
        border-color: #16a34a;
        color: #ffffff;
    }
    .checklist-module-wrapper .chk-st-btn.is-active[data-status="Não"] {
        background: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }
    .checklist-module-wrapper .chk-st-btn.is-active[data-status="+/-"] {
        background: #d97706;
        border-color: #d97706;
        color: #ffffff;
    }
    .checklist-module-wrapper .chk-st-btn.is-active[data-status="não possui"] {
        background: #64748b;
        border-color: #64748b;
        color: #ffffff;
    }
    .checklist-module-wrapper .chk-st-btn.is-active[data-status="não verificado"] {
        background: #e2e8f0;
        border-color: #94a3b8;
        color: #1e293b;
    }
    .checklist-module-wrapper .chk-entry-ref-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        background: #fef3c7;
        color: #92400e;
        font-size: 10.5px;
        font-weight: 700;
    }
    .checklist-module-wrapper .tests-table tr.is-hidden-by-filter {
        display: none !important;
    }
    .checklist-module-wrapper .btn-close {
        background: transparent;
        border: none;
        font-size: 16px;
        line-height: 1;
        color: #94a3b8;
        cursor: pointer;
        padding: 4px;
    }
    .checklist-module-wrapper .btn-close::before {
        content: "×";
        font-size: 20px;
        font-weight: bold;
    }
    .checklist-module-wrapper .btn-close:hover {
        color: #ef4444;
    }
    .checklist-module-wrapper .form-check {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-right: 12px;
    }
    .checklist-module-wrapper .form-check-input {
        margin: 0 !important;
        width: 16px;
        height: 16px;
        cursor: pointer;
    }
    .checklist-module-wrapper .form-check-label {
        margin: 0 !important;
        font-size: 13px;
        cursor: pointer;
    }

    /* Paridade de Tema Escuro */
    .checklist-module-wrapper.is-dark {
        color: #e2e8f0;
    }
    .checklist-module-wrapper.is-dark .widget-box,
    .checklist-module-wrapper.is-dark .card,
    .checklist-module-wrapper.is-dark .chk-card,
    .checklist-module-wrapper.is-dark .chk-form-section-card {
        background: #1e2433 !important;
        border-color: #2f384c !important;
        color: #e2e8f0;
    }
    .checklist-module-wrapper.is-dark .chk-damage-toggle {
        background: #273043;
        border-color: #364158;
    }
    .checklist-module-wrapper.is-dark .chk-damage-toggle span {
        color: #e2e8f0;
    }
    .checklist-module-wrapper.is-dark .chk-damage-toggle.is-checked {
        background: rgba(245, 158, 11, 0.16);
        border-color: #f59e0b;
    }
    .checklist-module-wrapper.is-dark .chk-damage-toggle.is-checked span {
        color: #fcd34d;
    }
    .checklist-module-wrapper.is-dark .chk-tests-counter {
        background: rgba(94, 234, 212, 0.14);
        color: #5eead4;
    }
    .checklist-module-wrapper.is-dark .chk-filter-pill {
        background: #273043;
        border-color: #3b4761;
        color: #cbd5e1;
    }
    .checklist-module-wrapper.is-dark .chk-filter-pill.is-active {
        background: #0f766e;
        border-color: #0f766e;
        color: #ffffff;
    }
    .checklist-module-wrapper.is-dark .chk-st-btn {
        background: #273043;
        border-color: #3b4761;
        color: #cbd5e1;
    }
    .checklist-module-wrapper.is-dark .chk-st-btn.is-active[data-status="não verificado"] {
        background: #475569;
        border-color: #64748b;
        color: #f8fafc;
    }
    .checklist-module-wrapper.is-dark .chk-entry-ref-badge {
        background: rgba(245, 158, 11, 0.2);
        color: #fcd34d;
    }
    .checklist-module-wrapper.is-dark .bg-light {
        background-color: #273043 !important;
    }
    .checklist-module-wrapper.is-dark .section-title,
    .checklist-module-wrapper.is-dark .form-label,
    .checklist-module-wrapper.is-dark .text-secondary {
        color: #cbd5e1 !important;
    }
    .checklist-module-wrapper.is-dark .form-control,
    .checklist-module-wrapper.is-dark .form-select,
    .checklist-module-wrapper.is-dark textarea.form-control {
        background-color: #141925 !important;
        border-color: #3b4761 !important;
        color: #f1f5f9 !important;
    }
    .checklist-module-wrapper.is-dark .input-group-text {
        background: #1e293b;
        border-color: #3b4761;
        color: #cbd5e1;
    }
    .checklist-module-wrapper.is-dark .pattern-lock-container {
        background: #f8fafc;
        border-color: #475569;
    }
    .checklist-module-wrapper.is-dark .checklist-pattern-status.is-filled {
        color: #5eead4;
    }
    #paymentMethodsModal.is-dark {
        background: #1e2433;
        border-color: #364158;
        color: #e2e8f0;
    }
    #paymentMethodsModal.is-dark .modal-header,
    #paymentMethodsModal.is-dark .modal-body,
    #paymentMethodsModal.is-dark .modal-footer {
        background: #1e2433 !important;
        border-color: #2f384c !important;
        color: #e2e8f0 !important;
    }

    @media (max-width: 680px) {
        .checklist-module-wrapper .chk-damage-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .checklist-module-wrapper .chk-tests-left {
            flex-direction: column;
            align-items: stretch;
        }
        .checklist-module-wrapper .chk-tests-counter {
            align-self: center;
        }
        .checklist-module-wrapper .chk-bulk-actions {
            width: 100%;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .checklist-module-wrapper .chk-bulk-actions .btn {
            width: 100%;
            justify-content: center !important;
        }
        .checklist-module-wrapper .chk-status-group {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 5px;
            width: 100%;
        }
        .checklist-module-wrapper .chk-st-btn {
            width: 100%;
            height: 32px;
        }
        .checklist-module-wrapper .table-responsive {
            overflow-x: visible !important;
        }
        .checklist-module-wrapper .tests-table {
            display: block;
            width: 100% !important;
            min-width: 0 !important;
            border: none !important;
            background: transparent !important;
        }
        .checklist-module-wrapper .tests-table thead {
            display: none !important;
        }
        .checklist-module-wrapper .tests-table tbody {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 10px;
            width: 100%;
        }
        .checklist-module-wrapper .tests-table tr {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 7px;
            padding: 12px;
            border-radius: 9px;
            border: 1px solid #e2e8f0 !important;
            background: #ffffff !important;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .checklist-module-wrapper.is-dark .tests-table tr {
            background: #273043 !important;
            border-color: #364158 !important;
        }
        .checklist-module-wrapper .tests-table td {
            display: block;
            width: 100% !important;
            min-width: 0 !important;
            padding: 0 !important;
            border: none !important;
            white-space: normal !important;
            word-break: break-word;
            background: transparent !important;
        }
        .checklist-module-wrapper .tests-table td.col-test-item {
            font-size: 13px;
            color: #0f172a !important;
            margin-bottom: 2px;
        }
        .checklist-module-wrapper.is-dark .tests-table td.col-test-item {
            color: #f1f5f9 !important;
        }
        .checklist-actions-bar {
            justify-content: stretch;
        }
        .checklist-actions-bar .button.btn {
            flex: 1 1 calc(50% - 4px);
            justify-content: flex-start !important;
        }
        #osSyncBadge {
            white-space: normal !important;
            word-break: break-word;
            max-width: 100%;
            box-sizing: border-box;
            line-height: 1.35;
            padding: 4px 8px;
        }
    }
    .checklist-module-wrapper .chk-sig-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    .checklist-module-wrapper .chk-sig-card {
        min-width: 0;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 12px;
        background: #f8fafc;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .checklist-module-wrapper.is-dark .chk-sig-card {
        background: #141925;
        border-color: #364158;
    }
    .checklist-module-wrapper .chk-sig-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .checklist-module-wrapper .chk-sig-title {
        font-size: 13px;
        font-weight: 700;
        color: #1e293b;
    }
    .checklist-module-wrapper.is-dark .chk-sig-title {
        color: #f1f5f9;
    }
    .checklist-module-wrapper .chk-sig-clear-btn {
        height: 30px !important;
        min-height: 30px !important;
        padding: 0 10px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 4px;
        border-radius: 6px !important;
        font-size: 12px !important;
        margin: 0 !important;
    }
    .checklist-module-wrapper .chk-sig-canvas-wrap {
        position: relative;
        width: 100%;
        height: 150px;
        background: #ffffff;
        border: 1.5px dashed #cbd5e1;
        border-radius: 8px;
        overflow: hidden;
        touch-action: none;
    }
    .checklist-module-wrapper .chk-sig-canvas-wrap::after {
        content: "";
        position: absolute;
        left: 16px;
        right: 16px;
        bottom: 28px;
        border-bottom: 1px solid #e2e8f0;
        pointer-events: none;
    }
    .checklist-module-wrapper .chk-sig-canvas {
        width: 100%;
        height: 150px;
        display: block;
        touch-action: none;
        cursor: crosshair;
    }
    .checklist-module-wrapper .chk-sig-status {
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        min-height: 18px;
    }
    .checklist-module-wrapper .chk-sig-status.is-filled {
        color: #0f766e;
    }
    .checklist-module-wrapper.is-dark .chk-sig-status {
        color: #94a3b8;
    }
    .checklist-module-wrapper.is-dark .chk-sig-status.is-filled {
        color: #5eead4;
    }
    @media (max-width: 680px) {
        .checklist-module-wrapper .chk-sig-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
    @media (max-width: 460px) {
        .checklist-actions-bar .button.btn {
            flex: 1 1 100%;
        }
    }
    @media (max-width: 520px) {
        #paymentMethodsModal {
            width: 92vw !important;
            left: 4vw !important;
            right: auto !important;
            bottom: auto !important;
            margin-left: 0 !important;
        }
    }
</style>

<script>
    window.MaposBaseUrl = "<?= base_url() ?>";
    window.ChecklistSiteUrl = "<?= site_url('checklists') ?>";
    window.ChecklistIsDark = <?= $isDarkChk ? 'true' : 'false' ?>;
</script>

<div class="new122 checklist-module-wrapper<?= $isDarkChk ? ' is-dark' : '' ?>">
    <?php if (isset($content_view)) {
        $this->load->view($content_view);
    } ?>
</div>

<!-- Modal Gerenciar Formas de Pagamento -->
<div id="paymentMethodsModal" class="modal hide fade<?= $isDarkChk ? ' is-dark' : '' ?>" tabindex="-1" role="dialog" aria-labelledby="pmModalLabel" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h5 id="pmModalLabel" style="margin: 0;"><i class="bi bi-gear"></i> Gerenciar Formas de Pagamento</h5>
    </div>
    <div class="modal-body">
        <div style="display: flex; gap: 8px; margin-bottom: 14px; flex-wrap: wrap;">
            <input type="text" id="newPaymentMethodName" style="margin-bottom: 0; flex: 1 1 200px; height: 36px;" placeholder="Nova forma de pagamento">
            <button class="button btn btn-success" type="button" onclick="addPaymentMethod()">
                <span class="button__icon"><i class="bx bx-plus-circle"></i></span>
                <span class="button__text2">Adicionar</span>
            </button>
        </div>
        <ul id="paymentMethodsList" style="list-style: none; margin: 0; padding: 0;"></ul>
    </div>
    <div class="modal-footer" style="display: flex; justify-content: flex-end; gap: 8px;">
        <button type="button" class="button btn btn-warning" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Fechar</span>
        </button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
<script src="<?= base_url('assets/checklist/js/app.js?v=' . (@filemtime(FCPATH . 'assets/checklist/js/app.js') ?: '3')) ?>"></script>
<script>
window.getChecklistCsrfPayload = function() {
    var tokenMeta = document.querySelector('meta[name="csrf-token-name"]');
    var cookieMeta = document.querySelector('meta[name="csrf-cookie-name"]');
    if (!tokenMeta || !cookieMeta) return {};
    var tokenName = tokenMeta.getAttribute('content');
    var cookieName = cookieMeta.getAttribute('content');
    if (!tokenName || !cookieName) return {};
    var match = document.cookie.match(new RegExp('(?:^|; )' + cookieName.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
    if (!match) return {};
    var obj = {};
    obj[tokenName] = decodeURIComponent(match[1]);
    return obj;
};

window.openPaymentMethodsModal = function() {
    var modalEl = document.getElementById('paymentMethodsModal');
    if (modalEl && modalEl.parentNode !== document.body) {
        document.body.appendChild(modalEl);
    }
    loadPaymentMethods();
    $('#paymentMethodsModal').modal('show');
};

window.loadPaymentMethods = function() {
    $.getJSON(window.ChecklistSiteUrl + '/payment_methods')
        .done(function(data) {
            var list = document.getElementById('paymentMethodsList');
            if (!list) return;
            list.innerHTML = '';
            (data || []).forEach(function(method) {
                var li = document.createElement('li');
                li.style.cssText = window.ChecklistIsDark
                    ? 'display:flex;justify-content:space-between;align-items:center;padding:8px 12px;border:1px solid #364158;border-radius:6px;margin-bottom:6px;background:#273043;gap:8px;'
                    : 'display:flex;justify-content:space-between;align-items:center;padding:8px 12px;border:1px solid #e2e8f0;border-radius:6px;margin-bottom:6px;background:#f8fafc;gap:8px;';

                var span = document.createElement('span');
                span.style.cssText = window.ChecklistIsDark
                    ? 'font-weight:600;color:#f1f5f9;word-break:break-word;'
                    : 'font-weight:600;color:#334155;word-break:break-word;';
                span.textContent = method.name || '';

                var delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'btn btn-danger btn-mini';
                delBtn.title = 'Excluir';
                delBtn.innerHTML = '<i class="bx bx-trash"></i>';
                delBtn.addEventListener('click', function() {
                    deletePaymentMethod(method.id);
                });

                li.appendChild(span);
                li.appendChild(delBtn);
                list.appendChild(li);
            });
        })
        .fail(function(xhr) { console.error(xhr); });
};

window.updatePaymentMethodSelects = function() {
    $.getJSON(window.ChecklistSiteUrl + '/payment_methods')
        .done(function(methods) {
            var selects = document.querySelectorAll('select[name="budget_method[]"]');
            selects.forEach(function(select) {
                var currentVal = select.value;
                select.innerHTML = '<option value="">Selecione...</option>';
                (methods || []).forEach(function(m) {
                    var opt = document.createElement('option');
                    opt.value = m.name;
                    opt.textContent = m.name;
                    select.appendChild(opt);
                });
                select.value = currentVal;
            });

            var template = document.getElementById('budgetRowTemplate');
            if (template) {
                var tplSelect = template.content.querySelector('select[name="budget_method[]"]');
                if (tplSelect) {
                    tplSelect.innerHTML = '<option value="">Selecione...</option>';
                    (methods || []).forEach(function(m) {
                        var opt = document.createElement('option');
                        opt.value = m.name;
                        opt.textContent = m.name;
                        tplSelect.appendChild(opt);
                    });
                }
            }
        })
        .fail(function(xhr) { console.error(xhr); });
};

window.addPaymentMethod = function() {
    var input = document.getElementById('newPaymentMethodName');
    var name = input ? input.value.trim() : '';
    if (!name) return;

    var payload = Object.assign({ name: name }, window.getChecklistCsrfPayload());

    $.ajax({
        url: window.ChecklistSiteUrl + '/add_payment_method',
        type: 'POST',
        dataType: 'json',
        data: payload
    }).done(function(data) {
        if (data && data.success) {
            input.value = '';
            loadPaymentMethods();
            updatePaymentMethodSelects();
        }
    }).fail(function(xhr) { console.error(xhr); });
};

window.deletePaymentMethod = function(id) {
    if (!confirm('Tem certeza que deseja excluir esta forma de pagamento?')) return;

    var payload = Object.assign({ id: id }, window.getChecklistCsrfPayload());

    $.ajax({
        url: window.ChecklistSiteUrl + '/delete_payment_method',
        type: 'POST',
        dataType: 'json',
        data: payload
    }).done(function(data) {
        if (data && data.success) {
            loadPaymentMethods();
            updatePaymentMethodSelects();
        }
    }).fail(function(xhr) { console.error(xhr); });
};

var newPmInput = document.getElementById('newPaymentMethodName');
if (newPmInput) {
    newPmInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            addPaymentMethod();
        }
    });
}
</script>
