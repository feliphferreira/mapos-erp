<?php
$isDarkVc = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$c = is_array($carteira ?? null) ? $carteira : [];
$vend = $c['vendedor'] ?? null;
$res = is_array($c['resumo'] ?? null) ? $c['resumo'] : [];
$itensDisp = is_array($c['itens_disponiveis'] ?? null) ? $c['itens_disponiveis'] : [];
$itensRet = is_array($c['itens_retidos'] ?? null) ? $c['itens_retidos'] : [];
$pagamentos = is_array($c['pagamentos'] ?? null) ? $c['pagamentos'] : [];
$flt = is_array($filtros ?? null) ? $filtros : ['periodo' => 'todos', 'dataInicial' => '', 'dataFinal' => ''];
$abaAtiva = in_array((string) ($aba_ativa ?? 'disponivel'), ['disponivel', 'retido', 'historico'], true) ? (string) $aba_ativa : 'disponivel';
$podePagar = ! empty($podePagarCarteira);
$podeLancarFin = ! empty($podeLancarFinanceiro);
$lancarFinPadrao = ! empty($lancarFinanceiroPadrao);
$carteiraProp = ! empty($carteira_proporcional);
$podeRelatorio = ! empty($podeRelatorio);
$formasPgto = is_array($formas_pgto ?? null) ? $formas_pgto : ['PIX', 'Dinheiro', 'Transferência'];
$vendId = $vend ? (int) $vend->id : 0;
$saldoDisp = (float) ($res['disponivel'] ?? 0);
$saldoRet = (float) ($res['retido'] ?? 0);
$podeClicarPagar = $podePagar && $saldoDisp > 0.004;
$motivoBloqPagar = ! $podePagar
    ? 'Sem permissão para pagar a carteira'
    : 'Não há saldo positivo disponível para pagamento';

$escVc = static function ($v): string {
    return htmlspecialchars(html_entity_decode((string) ($v ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8');
};
$fmtBrl = static function ($v): string {
    $n = (float) $v;
    return ($n < -0.004 ? '- ' : '') . 'R$ ' . number_format(abs($n), 2, ',', '.');
};
$fmtData = static function ($d): string {
    if (empty($d) || $d === '0000-00-00') {
        return '—';
    }
    return date('d/m/Y', strtotime((string) $d));
};
$fmtDataHora = static function ($dt): string {
    if (empty($dt) || $dt === '0000-00-00 00:00:00') {
        return '—';
    }
    return date('d/m/Y H:i:s', strtotime((string) $dt));
};
$urlBaseCarteira = site_url('vendedores/carteira/' . $vendId);
$urlExcelHist = $urlBaseCarteira . '?aba=historico&periodo=' . urlencode((string) ($flt['periodo'] ?? 'todos'))
    . '&dataInicial=' . urlencode((string) ($flt['dataInicial'] ?? ''))
    . '&dataFinal=' . urlencode((string) ($flt['dataFinal'] ?? ''))
    . '&format=xls';
?>
<link rel="stylesheet" href="<?= base_url('assets/css/table-custom.css?v=' . (@filemtime(FCPATH . 'assets/css/table-custom.css') ?: '1')) ?>">
<style>
    .vc-root,
    .vc-root * {
        box-sizing: border-box;
    }
    .vc-root {
        --vc-surface: #ffffff;
        --vc-surface-soft: #f8fafc;
        --vc-border: #e2e8f0;
        --vc-text: #1e293b;
        --vc-muted: #64748b;
        --vc-link: #1d4ed8;
        --vc-accent: #0284c7;
        min-width: 0;
        max-width: 100%;
    }
    .vc-root.is-dark,
    html.mapos-theme-dark .vc-root {
        --vc-surface: #1e2433;
        --vc-surface-soft: #171b2b;
        --vc-border: #2f384c;
        --vc-text: #e2e8f0;
        --vc-muted: #94a3b8;
        --vc-link: #60a5fa;
        --vc-accent: #38bdf8;
    }
    .vc-root label {
        top: auto !important;
    }
    .vc-top-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin: 0 0 12px 0;
        padding: 14px;
        background: var(--vc-surface);
        border: 1px solid var(--vc-border);
        border-radius: 10px;
    }
    .vc-top-info {
        display: flex;
        flex-direction: column;
        gap: 5px;
        min-width: 0;
    }
    .vc-title-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .vc-title-row i {
        font-size: 22px;
        color: var(--vc-accent);
    }
    .vc-title-row h5 {
        margin: 0 !important;
        padding: 0 !important;
        float: none !important;
        font-size: 16px;
        font-weight: 800;
        color: var(--vc-text);
    }
    .vc-meta-pills {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .vc-pill-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    .vc-pill-badge.is-regra {
        background: rgba(14, 165, 233, 0.14);
        color: #0369a1;
        border: 1px solid rgba(14, 165, 233, 0.28);
    }
    .vc-pill-badge.is-ativo {
        background: rgba(22, 163, 74, 0.14);
        color: #15803d;
    }
    .vc-pill-badge.is-inativo {
        background: rgba(220, 38, 38, 0.14);
        color: #b91c1c;
    }
    .vc-pill-badge.is-estorno {
        background: rgba(220, 38, 38, 0.14);
        color: #b91c1c;
    }
    .vc-pill-badge.is-ok {
        background: rgba(22, 163, 74, 0.14);
        color: #15803d;
    }
    .vc-pill-badge.is-wait {
        background: rgba(245, 158, 11, 0.16);
        color: #b45309;
    }
    .vc-pill-badge.is-venda {
        background: rgba(37, 99, 235, 0.13);
        color: #1d4ed8;
    }
    .vc-pill-badge.is-os {
        background: rgba(124, 58, 237, 0.13);
        color: #6d28d9;
    }
    .vc-root.is-dark .vc-pill-badge.is-regra,
    html.mapos-theme-dark .vc-pill-badge.is-regra {
        background: rgba(56, 189, 248, 0.18);
        color: #7dd3fc;
        border-color: rgba(56, 189, 248, 0.34);
    }
    .vc-root.is-dark .vc-pill-badge.is-ativo,
    .vc-root.is-dark .vc-pill-badge.is-ok,
    html.mapos-theme-dark .vc-pill-badge.is-ativo,
    html.mapos-theme-dark .vc-pill-badge.is-ok {
        background: rgba(34, 197, 94, 0.2);
        color: #86efac;
    }
    .vc-root.is-dark .vc-pill-badge.is-inativo,
    .vc-root.is-dark .vc-pill-badge.is-estorno,
    html.mapos-theme-dark .vc-pill-badge.is-inativo,
    html.mapos-theme-dark .vc-pill-badge.is-estorno {
        background: rgba(248, 113, 113, 0.2);
        color: #fca5a5;
    }
    .vc-root.is-dark .vc-pill-badge.is-wait,
    html.mapos-theme-dark .vc-pill-badge.is-wait {
        background: rgba(251, 191, 36, 0.2);
        color: #fde68a;
    }
    .vc-root.is-dark .vc-pill-badge.is-venda,
    html.mapos-theme-dark .vc-pill-badge.is-venda {
        background: rgba(96, 165, 250, 0.2);
        color: #93c5fd;
    }
    .vc-root.is-dark .vc-pill-badge.is-os,
    html.mapos-theme-dark .vc-pill-badge.is-os {
        background: rgba(167, 139, 250, 0.2);
        color: #ddd6fe;
    }
    .vc-top-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .vc-root .button.btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        height: 36px !important;
        min-height: 36px !important;
        margin: 0 !important;
        padding: 0 !important;
        border-radius: 8px !important;
        overflow: hidden;
        white-space: nowrap;
    }
    .vc-root .button.btn .button__icon {
        flex: 0 0 auto !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: 100%;
        padding: 0 10px;
    }
    .vc-root .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 14px 0 6px;
        line-height: 1.2;
    }
    .vc-root .button.btn.is-disabled-action {
        opacity: 0.45 !important;
        filter: grayscale(65%);
        cursor: not-allowed !important;
        pointer-events: auto !important;
        box-shadow: none !important;
    }
    .vc-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin: 0 0 12px 0;
    }
    .vc-kpi-card {
        background: var(--vc-surface);
        border: 1px solid var(--vc-border);
        border-radius: 10px;
        padding: 13px 14px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }
    .vc-kpi-lbl {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--vc-muted);
    }
    .vc-kpi-val {
        font-size: 20px;
        font-weight: 800;
        color: var(--vc-text);
        line-height: 1.2;
    }
    .vc-kpi-sub {
        font-size: 11.5px;
        color: var(--vc-muted);
        font-weight: 600;
    }
    .vc-kpi-card.is-disp .vc-kpi-val { color: #15803d; }
    .vc-kpi-card.is-disp.is-neg .vc-kpi-val { color: #dc2626; }
    .vc-kpi-card.is-ret .vc-kpi-val { color: #b45309; }
    .vc-kpi-card.is-per .vc-kpi-val { color: #0369a1; }
    .vc-root.is-dark .vc-kpi-card.is-disp .vc-kpi-val,
    html.mapos-theme-dark .vc-kpi-card.is-disp .vc-kpi-val { color: #4ade80; }
    .vc-root.is-dark .vc-kpi-card.is-disp.is-neg .vc-kpi-val,
    html.mapos-theme-dark .vc-kpi-card.is-disp.is-neg .vc-kpi-val { color: #f87171; }
    .vc-root.is-dark .vc-kpi-card.is-ret .vc-kpi-val,
    html.mapos-theme-dark .vc-kpi-card.is-ret .vc-kpi-val { color: #fbbf24; }
    .vc-root.is-dark .vc-kpi-card.is-per .vc-kpi-val,
    html.mapos-theme-dark .vc-kpi-card.is-per .vc-kpi-val { color: #38bdf8; }

    /* Trilho de abas e pílulas arrastável em linha única (§2.10) */
    .vc-rail-wrap {
        margin: 0 0 12px 0;
        min-width: 0;
        max-width: 100%;
    }
    .vc-pill-rail {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center;
        gap: 8px;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        -ms-overflow-style: none;
        cursor: grab;
        user-select: none;
        touch-action: pan-x;
        padding: 2px 0;
    }
    .vc-pill-rail::-webkit-scrollbar {
        display: none;
    }
    .vc-pill-rail.is-dragging {
        cursor: grabbing;
    }
    .vc-tab-pill {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 36px;
        padding: 0 14px;
        border-radius: 999px;
        border: 1px solid var(--vc-border);
        background: var(--vc-surface);
        color: var(--vc-text);
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
        text-decoration: none !important;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .vc-tab-pill.is-active {
        background: #2D335B;
        border-color: #2D335B;
        color: #ffffff;
    }
    .vc-root.is-dark .vc-tab-pill.is-active,
    html.mapos-theme-dark .vc-tab-pill.is-active {
        background: #0284c7;
        border-color: #0284c7;
        color: #ffffff;
    }
    .vc-tab-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 800;
        background: rgba(100, 116, 139, 0.16);
        color: inherit;
    }
    .vc-tab-pill.is-active .vc-tab-count {
        background: rgba(255, 255, 255, 0.24);
    }
    .vc-tab-pane {
        display: none;
    }
    .vc-tab-pane.is-active {
        display: block;
    }
    .vc-panel-card {
        background: var(--vc-surface);
        border: 1px solid var(--vc-border);
        border-radius: 10px;
        overflow: hidden;
    }
    .vc-panel-note {
        padding: 11px 14px;
        background: var(--vc-surface-soft);
        border-bottom: 1px solid var(--vc-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        font-size: 12.5px;
        color: var(--vc-muted);
        font-weight: 600;
    }
    .vc-panel-note strong {
        color: var(--vc-text);
    }
    .vc-filter-card {
        padding: 12px 14px;
        border-bottom: 1px solid var(--vc-border);
        background: var(--vc-surface-soft);
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .vc-period-pill {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        height: 30px;
        padding: 0 12px;
        border-radius: 999px;
        border: 1px solid var(--vc-border);
        background: var(--vc-surface);
        color: var(--vc-text);
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        text-decoration: none !important;
    }
    .vc-period-pill.is-active {
        background: #0284c7;
        border-color: #0284c7;
        color: #ffffff;
    }
    .vc-filter-form {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 10px;
        align-items: end;
        margin: 0;
    }
    .vc-date-pair {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 190px));
        gap: 10px;
    }
    .vc-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }
    .vc-field label {
        margin: 0 !important;
        font-size: 11.5px;
        font-weight: 700;
        color: var(--vc-muted);
    }
    .vc-field input,
    .vc-field select,
    .vc-field textarea {
        width: 100% !important;
        height: 36px !important;
        margin: 0 !important;
        padding: 0 10px !important;
        border-radius: 8px !important;
        border: 1px solid var(--vc-border);
        background: var(--vc-surface);
        color: var(--vc-text);
        box-sizing: border-box !important;
    }
    .vc-root.is-dark .vc-field input,
    .vc-root.is-dark .vc-field select,
    .vc-root.is-dark .vc-field textarea,
    html.mapos-theme-dark .vc-field input,
    html.mapos-theme-dark .vc-field select,
    html.mapos-theme-dark .vc-field textarea {
        background: var(--vc-surface-soft);
        border-color: var(--vc-border);
        color: var(--vc-text);
    }
    .vc-filter-btns {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .vc-desktop-view { display: block; }
    .vc-mobile-view { display: none; }
    .vc-mobile-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        padding: 12px;
    }
    .vc-card {
        background: var(--vc-surface);
        border: 1px solid var(--vc-border);
        border-radius: 12px;
        padding: 13px;
        display: flex;
        flex-direction: column;
        gap: 9px;
        min-width: 0;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
    }
    .vc-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
    }
    .vc-card-title {
        font-size: 14px;
        font-weight: 700;
        color: var(--vc-text);
        word-break: break-word;
    }
    .vc-card-val {
        font-size: 16px;
        font-weight: 800;
        color: #15803d;
    }
    .vc-card-val.is-ret { color: #b45309; }
    .vc-card-val.is-neg { color: #dc2626; }
    .vc-root.is-dark .vc-card-val,
    html.mapos-theme-dark .vc-card-val { color: #4ade80; }
    .vc-root.is-dark .vc-card-val.is-ret,
    html.mapos-theme-dark .vc-card-val.is-ret { color: #fbbf24; }
    .vc-root.is-dark .vc-card-val.is-neg,
    html.mapos-theme-dark .vc-card-val.is-neg { color: #f87171; }
    .vc-card-meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 7px;
        padding-top: 8px;
        border-top: 1px dashed var(--vc-border);
    }
    .vc-meta-box {
        background: var(--vc-surface-soft);
        border: 1px solid var(--vc-border);
        border-radius: 8px;
        padding: 6px 8px;
        min-width: 0;
    }
    .vc-meta-box.is-full { grid-column: 1 / -1; }
    .vc-meta-box small {
        display: block;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--vc-muted);
    }
    .vc-meta-box strong {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: var(--vc-text);
        word-break: break-word;
        margin-top: 1px;
    }
    .vc-empty {
        grid-column: 1 / -1;
        text-align: center;
        padding: 28px 16px;
        color: var(--vc-muted);
        font-weight: 600;
    }
    .vc-val-pos { color: #15803d; font-weight: 800; }
    .vc-val-ret { color: #b45309; font-weight: 800; }
    .vc-val-neg { color: #dc2626; font-weight: 800; }
    .vc-root.is-dark .vc-val-pos,
    html.mapos-theme-dark .vc-val-pos { color: #4ade80; }
    .vc-root.is-dark .vc-val-ret,
    html.mapos-theme-dark .vc-val-ret { color: #fbbf24; }
    .vc-root.is-dark .vc-val-neg,
    html.mapos-theme-dark .vc-val-neg { color: #f87171; }
    .vc-doc-link {
        font-weight: 700;
        color: var(--vc-link);
        text-decoration: none;
    }
    .vc-doc-link:hover { text-decoration: underline; }
    .vc-btn-det {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        height: 30px;
        padding: 0 10px;
        border-radius: 7px;
        border: 1px solid var(--vc-border);
        background: var(--vc-surface-soft);
        color: var(--vc-text);
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none !important;
        white-space: nowrap;
    }
    .vc-btn-det:hover { filter: brightness(0.95); }
    .vc-btn-det.is-pdf {
        background: rgba(220, 38, 38, 0.12);
        border-color: rgba(220, 38, 38, 0.28);
        color: #b91c1c;
    }
    .vc-btn-det.is-zap {
        background: rgba(22, 163, 74, 0.13);
        border-color: rgba(22, 163, 74, 0.3);
        color: #15803d;
    }
    .vc-root.is-dark .vc-btn-det.is-pdf,
    html.mapos-theme-dark .vc-btn-det.is-pdf {
        background: rgba(248, 113, 113, 0.18);
        border-color: rgba(248, 113, 113, 0.34);
        color: #fca5a5;
    }
    .vc-root.is-dark .vc-btn-det.is-zap,
    html.mapos-theme-dark .vc-btn-det.is-zap {
        background: rgba(34, 197, 94, 0.2);
        border-color: rgba(34, 197, 94, 0.35);
        color: #86efac;
    }
    .vc-hist-actions {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-wrap: nowrap;
    }
    .vc-card-actions-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
    }
    .vc-det-actions-bar {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
        margin-bottom: 12px;
    }

    /* Modais seguros sobre #sidebar e em todas as larguras (§2.2, §2.6, §2.18, §3.7) */
    html.vc-modal-open,
    body.vc-modal-open {
        overflow: hidden !important;
        height: auto !important;
        overscroll-behavior: none;
    }
    html.vc-modal-open .modal-backdrop,
    body.vc-modal-open .modal-backdrop {
        z-index: 100010 !important;
    }
    .vc-modal.modal {
        position: fixed !important;
        top: 50% !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        width: min(490px, calc(100vw - 24px)) !important;
        max-width: calc(100vw - 24px) !important;
        max-height: calc(100dvh - 24px) !important;
        margin: 0 !important;
        transform: translate(-50%, -50%) !important;
        border-radius: 12px;
        overflow: hidden;
        z-index: 100020 !important;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        box-shadow: 0 18px 46px rgba(15, 23, 42, 0.35);
    }
    .vc-modal.modal.is-wide-modal {
        width: min(680px, calc(100vw - 24px)) !important;
    }
    .vc-modal.modal.hide:not(.in) {
        display: none !important;
    }
    .vc-modal.modal.in {
        display: flex !important;
        flex-direction: column !important;
    }
    .vc-modal .modal-header {
        flex: 0 0 auto;
        background: #1e293b !important;
        color: #f8fafc !important;
        border-bottom: 1px solid rgba(148, 163, 184, 0.25);
        padding: 12px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .vc-modal .modal-header h5 {
        margin: 0 !important;
        font-size: 15px;
        font-weight: 800;
        color: #f8fafc !important;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }
    .vc-modal .modal-header .close {
        margin: 0 !important;
        color: #f8fafc !important;
        opacity: 0.85;
        text-shadow: none;
        font-size: 22px;
        line-height: 1;
    }
    .vc-modal .modal-body {
        flex: 1 1 auto;
        overflow-y: auto;
        max-height: calc(100dvh - 150px);
        overscroll-behavior: contain;
        padding: 14px 16px;
    }
    .vc-modal .modal-footer {
        flex: 0 0 auto;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        padding: 11px 16px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        margin: 0 !important;
    }
    .vc-modal .modal-footer::before,
    .vc-modal .modal-footer::after {
        display: none !important;
        content: none !important;
    }
    .vc-modal .modal-footer .button.btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        height: 36px !important;
        min-height: 36px !important;
        margin: 0 !important;
        padding: 0 !important;
        border-radius: 8px !important;
        overflow: hidden;
    }
    .vc-modal .modal-footer .button.btn .button__icon {
        flex: 0 0 auto !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: 100%;
        padding: 0 10px;
    }
    .vc-modal .modal-footer .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 14px 0 6px;
    }
    html.mapos-theme-dark .vc-modal.modal {
        background: #1e2433;
        border-color: #2f384c;
        color: #e2e8f0;
    }
    html.mapos-theme-dark .vc-modal .modal-footer {
        background: #171b2b;
        border-color: #2f384c;
    }
    .vc-modal label {
        top: auto !important;
        margin: 0 !important;
        font-size: 12px;
        font-weight: 700;
    }
    .vc-modal-summary {
        background: rgba(22, 163, 74, 0.1);
        border: 1px solid rgba(22, 163, 74, 0.28);
        border-radius: 10px;
        padding: 12px 14px;
        margin-bottom: 12px;
        text-align: center;
    }
    .vc-modal-summary small {
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        color: #15803d;
    }
    .vc-modal-summary strong {
        display: block;
        font-size: 24px;
        font-weight: 800;
        color: #15803d;
        margin: 2px 0;
    }
    .vc-modal-summary p {
        margin: 4px 0 0 0;
        font-size: 12px;
        color: #334155;
    }
    html.mapos-theme-dark .vc-modal-summary small,
    html.mapos-theme-dark .vc-modal-summary strong {
        color: #4ade80;
    }
    html.mapos-theme-dark .vc-modal-summary p {
        color: #cbd5e1;
    }
    .vc-form-stack {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .vc-modal-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .vc-modal-field input,
    .vc-modal-field select {
        width: 100% !important;
        height: 36px !important;
        margin: 0 !important;
        padding: 0 10px !important;
        border-radius: 8px !important;
        border: 1px solid #cbd5e1;
        background-color: #f8fafc;
        color: #1e293b;
        box-sizing: border-box !important;
    }
    .vc-modal-field select {
        -webkit-appearance: none !important;
        appearance: none !important;
        padding: 0 30px 0 10px !important;
        line-height: 34px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 10px center !important;
        background-size: 12px 12px !important;
    }
    .vc-modal-field select::picker-icon {
        display: none !important;
    }
    html.mapos-theme-dark .vc-modal-field input,
    html.mapos-theme-dark .vc-modal-field select {
        background-color: #171b2b;
        border-color: #2f384c;
        color: #e2e8f0;
    }
    html.mapos-theme-dark .vc-modal-field select {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
    }
    .vc-pwd-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }
    .vc-pwd-wrap input {
        padding-right: 40px !important;
    }
    .vc-pwd-eye {
        position: absolute;
        right: 6px;
        top: 50%;
        transform: translateY(-50%);
        border: 0;
        background: transparent;
        color: #64748b;
        width: 30px;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .vc-chk-row {
        display: flex !important;
        align-items: center;
        gap: 8px;
        padding: 8px 10px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        cursor: pointer;
        font-size: 12.5px;
        font-weight: 600;
    }
    html.mapos-theme-dark .vc-chk-row {
        background: #171b2b;
        border-color: #2f384c;
        color: #e2e8f0;
    }
    .vc-chk-row input {
        margin: 0 !important;
        width: auto !important;
        height: auto !important;
    }
    .vc-feedback-box {
        display: none;
        padding: 9px 11px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 700;
        background: rgba(220, 38, 38, 0.12);
        border: 1px solid rgba(220, 38, 38, 0.3);
        color: #b91c1c;
    }
    html.mapos-theme-dark .vc-feedback-box {
        color: #fca5a5;
    }
    .vc-decoy {
        position: absolute;
        left: -9999px;
        top: -9999px;
        width: 1px;
        height: 1px;
        opacity: 0;
        overflow: hidden;
        pointer-events: none;
    }
    .vc-det-meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        margin-bottom: 12px;
    }
    .vc-det-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 8px 10px;
    }
    html.mapos-theme-dark .vc-det-box {
        background: #171b2b;
        border-color: #2f384c;
    }
    .vc-det-box small {
        display: block;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        color: #64748b;
    }
    .vc-det-box strong {
        display: block;
        font-size: 13px;
        margin-top: 2px;
    }
    .vc-det-list {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }
    .vc-det-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 10px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
    }
    html.mapos-theme-dark .vc-det-item {
        background: #171b2b;
        border-color: #2f384c;
    }
    .vc-det-item-left {
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .vc-det-item-sub {
        font-size: 11.5px;
        color: #64748b;
        word-break: break-word;
    }

    @media (max-width: 960px) {
        .vc-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .vc-desktop-view { display: none !important; }
        .vc-mobile-view { display: block !important; }
    }
    @media (max-width: 680px) {
        .vc-top-bar {
            flex-direction: column;
            align-items: stretch;
        }
        .vc-top-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .vc-top-actions .button.btn {
            width: 100% !important;
        }
        .vc-filter-form {
            grid-template-columns: minmax(0, 1fr);
        }
        .vc-date-pair {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .vc-filter-btns {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .vc-filter-btns .button.btn {
            width: 100% !important;
        }
        .vc-filter-btns .vc-btn-excel {
            grid-column: 1 / -1;
        }
        .vc-mobile-grid {
            grid-template-columns: minmax(0, 1fr);
            max-width: 480px;
            margin: 0 auto;
            padding: 10px;
        }
    }
    @media (max-width: 480px) {
        .vc-pill-rail {
            gap: 6px;
        }
        .vc-period-pill {
            height: 28px;
            padding: 0 10px;
            font-size: 11.5px;
        }
        .vc-kpi-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .vc-top-actions {
            grid-template-columns: minmax(0, 1fr);
        }
        .vc-det-meta {
            grid-template-columns: minmax(0, 1fr);
        }
        .vc-modal .modal-footer {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(0, 1fr));
            gap: 8px;
        }
        .vc-modal .modal-footer .button.btn {
            width: 100% !important;
        }
    }
</style>

<div class="new122 vc-root<?= $isDarkVc ? ' is-dark' : '' ?>">
    <div class="vc-top-bar">
        <div class="vc-top-info">
            <div class="vc-title-row">
                <i class="bx bx-wallet"></i>
                <h5>Carteira — <?= $escVc($vend ? $vend->nome : 'Vendedor') ?></h5>
            </div>
            <div class="vc-meta-pills">
                <?php if ($vend) : ?>
                    <span class="vc-pill-badge is-regra"><?= $escVc(Vendedores_model::formatarRegraComissao($vend)) ?></span>
                    <span class="vc-pill-badge <?= (int) $vend->situacao === 1 ? 'is-ativo' : 'is-inativo' ?>"><?= (int) $vend->situacao === 1 ? 'Ativo' : 'Inativo' ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="vc-top-actions">
            <a href="<?= site_url('vendedores') ?>" class="button btn btn-warning">
                <span class="button__icon"><i class="bx bx-arrow-back"></i></span>
                <span class="button__text2">Voltar</span>
            </a>
            <?php if ($podeRelatorio) : ?>
                <a href="<?= site_url('relatorios/lucroComissoes?vendedor_id=' . $vendId) ?>" class="button btn btn-info">
                    <span class="button__icon"><i class="bx bx-line-chart"></i></span>
                    <span class="button__text2">Relatório</span>
                </a>
            <?php endif; ?>
            <?php if ($podeClicarPagar) : ?>
                <button type="button" class="button btn btn-success js-abrir-modal-pagar">
                    <span class="button__icon"><i class="bx bx-lock-open-alt"></i></span>
                    <span class="button__text2">Pagar Carteira</span>
                </button>
            <?php else : ?>
                <button type="button" class="button btn btn-success is-disabled-action" disabled aria-disabled="true" title="<?= $escVc($motivoBloqPagar) ?>">
                    <span class="button__icon"><i class="bx bx-lock-alt"></i></span>
                    <span class="button__text2">Pagar Carteira</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="vc-kpi-grid">
        <div class="vc-kpi-card is-disp<?= $saldoDisp < -0.004 ? ' is-neg' : '' ?>">
            <span class="vc-kpi-lbl"><i class="bx bx-wallet"></i> Na Carteira</span>
            <strong class="vc-kpi-val" id="vcKpiDisp"><?= $fmtBrl($saldoDisp) ?></strong>
            <span class="vc-kpi-sub"><?= (int) ($res['disponivel_qtd'] ?? 0) ?> movimento(s) liberado(s)</span>
        </div>
        <div class="vc-kpi-card is-ret">
            <span class="vc-kpi-lbl"><i class="bx bx-time-five"></i> Retido Fora</span>
            <strong class="vc-kpi-val"><?= $fmtBrl($saldoRet) ?></strong>
            <span class="vc-kpi-sub"><?= (int) ($res['retido_qtd'] ?? 0) ?> fatura(s) em aberto</span>
        </div>
        <div class="vc-kpi-card is-per">
            <span class="vc-kpi-lbl"><i class="bx bx-calendar-check"></i> Pago no Período</span>
            <strong class="vc-kpi-val"><?= $fmtBrl($res['pago_periodo'] ?? 0) ?></strong>
            <span class="vc-kpi-sub"><?= (int) ($res['pagamentos_qtd_periodo'] ?? 0) ?> pagamento(s) filtrado(s)</span>
        </div>
        <div class="vc-kpi-card">
            <span class="vc-kpi-lbl"><i class="bx bx-check-double"></i> Total Já Pago</span>
            <strong class="vc-kpi-val"><?= $fmtBrl($res['total_pago_geral'] ?? 0) ?></strong>
            <span class="vc-kpi-sub"><?= ! empty($res['ultimo_pagamento_em']) ? 'Último: ' . $fmtDataHora($res['ultimo_pagamento_em']) : 'Nenhum pagamento ainda' ?></span>
        </div>
    </div>

    <div class="vc-rail-wrap">
        <div class="vc-pill-rail js-vc-drag-rail" id="vcTabsRail" role="tablist">
            <button type="button" class="vc-tab-pill js-vc-tab<?= $abaAtiva === 'disponivel' ? ' is-active' : '' ?>" data-tab="disponivel" role="tab">
                <i class="bx bx-wallet"></i> Na Carteira <span class="vc-tab-count"><?= count($itensDisp) ?></span>
            </button>
            <button type="button" class="vc-tab-pill js-vc-tab<?= $abaAtiva === 'retido' ? ' is-active' : '' ?>" data-tab="retido" role="tab">
                <i class="bx bx-time-five"></i> Retido <span class="vc-tab-count"><?= count($itensRet) ?></span>
            </button>
            <button type="button" class="vc-tab-pill js-vc-tab<?= $abaAtiva === 'historico' ? ' is-active' : '' ?>" data-tab="historico" role="tab">
                <i class="bx bx-history"></i> Histórico de Pagamentos <span class="vc-tab-count"><?= count($pagamentos) ?></span>
            </button>
        </div>
    </div>

    <!-- ABA 1: NA CARTEIRA -->
    <div class="vc-tab-pane<?= $abaAtiva === 'disponivel' ? ' is-active' : '' ?>" data-vc-pane="disponivel">
        <div class="vc-panel-card">
            <div class="vc-panel-note">
                <span><i class="bx bx-check-circle" style="color:#16a34a;"></i> <?= $carteiraProp ? 'Liberação proporcional por parcela ativa.' : 'Comissões de vendas e O.S. faturadas e totalmente quitadas.' ?></span>
                <strong>Saldo disponível: <?= $fmtBrl($saldoDisp) ?></strong>
            </div>
            <div class="vc-desktop-view table-responsive">
                <table class="table table-bordered table-custom" style="margin-bottom:0;">
                    <thead>
                        <tr>
                            <th>Documento</th>
                            <th>Cliente</th>
                            <th>Liberado em</th>
                            <th>Valor Doc.</th>
                            <th>Regra</th>
                            <th>Comissão</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($itensDisp)) : ?>
                            <tr><td colspan="6" style="text-align:center; padding:24px;">Nenhum valor disponível na carteira no momento.</td></tr>
                        <?php else : ?>
                            <?php foreach ($itensDisp as $it) : ?>
                                <?php
                                $isOs = ((string) $it->origem === 'os');
                                $isEst = ((string) ($it->tipo_movimento ?? 'comissao') === 'estorno');
                                $docUrl = site_url(($isOs ? 'os/visualizar/' : 'vendas/visualizar/') . (int) $it->doc_id);
                                ?>
                                <tr>
                                    <td>
                                        <a href="<?= $docUrl ?>" class="vc-doc-link">
                                            <span class="vc-pill-badge <?= $isOs ? 'is-os' : 'is-venda' ?>"><?= $isOs ? 'O.S.' : 'Venda' ?></span>
                                            #<?= (int) $it->doc_id ?>
                                        </a>
                                        <?php if ($isEst) : ?>
                                            <span class="vc-pill-badge is-estorno" style="margin-left:4px;">Estorno</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $escVc($it->cliente_nome ?: 'Consumidor Final') ?></td>
                                    <td><?= $fmtDataHora($it->liberado_em) ?></td>
                                    <td><?= $isEst ? '—' : $fmtBrl($it->valor_documento) ?></td>
                                    <td>
                                        <?= $escVc($it->regra_resumo ?: '—') ?>
                                        <?php if (! empty($it->observacao)) : ?>
                                            <div style="font-size:11px; color:var(--vc-muted); margin-top:2px;"><?= $escVc($it->observacao) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="<?= $isEst || (float) $it->valor_comissao < 0 ? 'vc-val-neg' : 'vc-val-pos' ?>"><?= $fmtBrl($it->valor_comissao) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="vc-mobile-view">
                <div class="vc-mobile-grid">
                    <?php if (empty($itensDisp)) : ?>
                        <div class="vc-empty">Nenhum valor disponível na carteira no momento.</div>
                    <?php else : ?>
                        <?php foreach ($itensDisp as $it) : ?>
                            <?php
                            $isOs = ((string) $it->origem === 'os');
                            $isEst = ((string) ($it->tipo_movimento ?? 'comissao') === 'estorno');
                            $docUrl = site_url(($isOs ? 'os/visualizar/' : 'vendas/visualizar/') . (int) $it->doc_id);
                            ?>
                            <div class="vc-card">
                                <div class="vc-card-head">
                                    <a href="<?= $docUrl ?>" class="vc-doc-link">
                                        <span class="vc-pill-badge <?= $isOs ? 'is-os' : 'is-venda' ?>"><?= $isOs ? 'O.S.' : 'Venda' ?> #<?= (int) $it->doc_id ?></span>
                                    </a>
                                    <span class="vc-card-val<?= $isEst || (float) $it->valor_comissao < 0 ? ' is-neg' : '' ?>"><?= $fmtBrl($it->valor_comissao) ?></span>
                                </div>
                                <div class="vc-card-title"><?= $escVc($it->cliente_nome ?: 'Consumidor Final') ?></div>
                                <?php if ($isEst) : ?>
                                    <div><span class="vc-pill-badge is-estorno">Estorno</span></div>
                                <?php endif; ?>
                                <div class="vc-card-meta">
                                    <div class="vc-meta-box">
                                        <small>Liberado em</small>
                                        <strong><?= $fmtDataHora($it->liberado_em) ?></strong>
                                    </div>
                                    <div class="vc-meta-box">
                                        <small>Valor Doc.</small>
                                        <strong><?= $isEst ? '—' : $fmtBrl($it->valor_documento) ?></strong>
                                    </div>
                                    <?php if (! empty($it->observacao)) : ?>
                                        <div class="vc-meta-box is-full">
                                            <small>Observação</small>
                                            <strong><?= $escVc($it->observacao) ?></strong>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ABA 2: RETIDO -->
    <div class="vc-tab-pane<?= $abaAtiva === 'retido' ? ' is-active' : '' ?>" data-vc-pane="retido">
        <div class="vc-panel-card">
            <div class="vc-panel-note">
                <span><i class="bx bx-time-five" style="color:#d97706;"></i> <?= $carteiraProp ? 'Parcelas em aberto retidas até o pagamento proporcional.' : 'Valores retidos fora da carteira até a quitação total das faturas em aberto.' ?></span>
                <strong>Total retido: <?= $fmtBrl($saldoRet) ?></strong>
            </div>
            <div class="vc-desktop-view table-responsive">
                <table class="table table-bordered table-custom" style="margin-bottom:0;">
                    <thead>
                        <tr>
                            <th>Documento</th>
                            <th>Cliente</th>
                            <th>Data</th>
                            <th>Pago</th>
                            <th>Em Aberto</th>
                            <th>Parcelas</th>
                            <th>Comissão Retida</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($itensRet)) : ?>
                            <tr><td colspan="7" style="text-align:center; padding:24px;">Nenhuma comissão retida por fatura em aberto.</td></tr>
                        <?php else : ?>
                            <?php foreach ($itensRet as $it) : ?>
                                <?php
                                $isOs = ((string) $it->origem === 'os');
                                $docUrl = site_url(($isOs ? 'os/visualizar/' : 'vendas/visualizar/') . (int) $it->doc_id);
                                ?>
                                <tr>
                                    <td>
                                        <a href="<?= $docUrl ?>" class="vc-doc-link">
                                            <span class="vc-pill-badge <?= $isOs ? 'is-os' : 'is-venda' ?>"><?= $isOs ? 'O.S.' : 'Venda' ?></span>
                                            #<?= (int) $it->doc_id ?>
                                        </a>
                                    </td>
                                    <td><?= $escVc($it->cliente_nome ?: 'Consumidor Final') ?></td>
                                    <td><?= $fmtData($it->data_documento) ?></td>
                                    <td><?= $fmtBrl($it->valor_pago_doc) ?></td>
                                    <td class="vc-val-ret"><?= $fmtBrl($it->valor_aberto_doc) ?></td>
                                    <td>
                                        <span class="vc-pill-badge is-wait"><?= (int) $it->qtd_parcelas_abertas ?> aberta(s) de <?= (int) $it->qtd_parcelas_total ?></span>
                                    </td>
                                    <td class="vc-val-ret"><?= $fmtBrl($it->valor_comissao) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="vc-mobile-view">
                <div class="vc-mobile-grid">
                    <?php if (empty($itensRet)) : ?>
                        <div class="vc-empty">Nenhuma comissão retida por fatura em aberto.</div>
                    <?php else : ?>
                        <?php foreach ($itensRet as $it) : ?>
                            <?php
                            $isOs = ((string) $it->origem === 'os');
                            $docUrl = site_url(($isOs ? 'os/visualizar/' : 'vendas/visualizar/') . (int) $it->doc_id);
                            ?>
                            <div class="vc-card">
                                <div class="vc-card-head">
                                    <a href="<?= $docUrl ?>" class="vc-doc-link">
                                        <span class="vc-pill-badge <?= $isOs ? 'is-os' : 'is-venda' ?>"><?= $isOs ? 'O.S.' : 'Venda' ?> #<?= (int) $it->doc_id ?></span>
                                    </a>
                                    <span class="vc-card-val is-ret"><?= $fmtBrl($it->valor_comissao) ?></span>
                                </div>
                                <div class="vc-card-title"><?= $escVc($it->cliente_nome ?: 'Consumidor Final') ?></div>
                                <div>
                                    <span class="vc-pill-badge is-wait"><?= (int) $it->qtd_parcelas_abertas ?> aberta(s) de <?= (int) $it->qtd_parcelas_total ?></span>
                                </div>
                                <div class="vc-card-meta">
                                    <div class="vc-meta-box">
                                        <small>Pago</small>
                                        <strong><?= $fmtBrl($it->valor_pago_doc) ?></strong>
                                    </div>
                                    <div class="vc-meta-box">
                                        <small>Em Aberto</small>
                                        <strong style="color:#d97706;"><?= $fmtBrl($it->valor_aberto_doc) ?></strong>
                                    </div>
                                    <div class="vc-meta-box">
                                        <small>Data Doc.</small>
                                        <strong><?= $fmtData($it->data_documento) ?></strong>
                                    </div>
                                    <div class="vc-meta-box">
                                        <small>Regra</small>
                                        <strong><?= $escVc($it->regra_resumo ?: '—') ?></strong>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ABA 3: HISTÓRICO DE PAGAMENTOS -->
    <div class="vc-tab-pane<?= $abaAtiva === 'historico' ? ' is-active' : '' ?>" data-vc-pane="historico">
        <div class="vc-panel-card">
            <div class="vc-filter-card">
                <div class="vc-pill-rail js-vc-drag-rail" aria-label="Atalhos de período">
                    <?php
                    $atalhos = [
                        'todos' => 'Todos',
                        'hoje' => 'Hoje',
                        '7dias' => '7 dias',
                        'mes' => 'Este mês',
                        'mes_anterior' => 'Mês anterior',
                    ];
                    foreach ($atalhos as $kAt => $lblAt) :
                        $ativoAt = ($flt['periodo'] === $kAt);
                    ?>
                        <a href="<?= $urlBaseCarteira . '?aba=historico&periodo=' . $kAt ?>" class="vc-period-pill<?= $ativoAt ? ' is-active' : '' ?>"><?= $lblAt ?></a>
                    <?php endforeach; ?>
                </div>
                <form method="get" action="<?= $urlBaseCarteira ?>" class="vc-filter-form">
                    <input type="hidden" name="aba" value="historico">
                    <input type="hidden" name="periodo" value="personalizado">
                    <div class="vc-date-pair mapos-field-pair">
                        <div class="vc-field">
                            <label for="vcDataInicial">Data inicial</label>
                            <input type="date" id="vcDataInicial" name="dataInicial" value="<?= $escVc($flt['dataInicial'] ?? '') ?>">
                        </div>
                        <div class="vc-field">
                            <label for="vcDataFinal">Data final</label>
                            <input type="date" id="vcDataFinal" name="dataFinal" value="<?= $escVc($flt['dataFinal'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="vc-filter-btns">
                        <button type="submit" class="button btn btn-info">
                            <span class="button__icon"><i class="bx bx-filter-alt"></i></span>
                            <span class="button__text2">Filtrar</span>
                        </button>
                        <a href="<?= $urlBaseCarteira . '?aba=historico&periodo=todos' ?>" class="button btn btn-warning">
                            <span class="button__icon"><i class="bx bx-eraser"></i></span>
                            <span class="button__text2">Limpar</span>
                        </a>
                        <a href="<?= $escVc($urlExcelHist) ?>" class="button btn btn-success vc-btn-excel">
                            <span class="button__icon"><i class="bx bx-spreadsheet"></i></span>
                            <span class="button__text2">Excel</span>
                        </a>
                    </div>
                </form>
            </div>
            <div class="vc-panel-note">
                <span><i class="bx bx-history"></i> <?= (int) ($res['pagamentos_qtd_periodo'] ?? 0) ?> pagamento(s) no período selecionado</span>
                <strong>Total pago no período: <?= $fmtBrl($res['pago_periodo'] ?? 0) ?></strong>
            </div>
            <div class="vc-desktop-view table-responsive">
                <table class="table table-bordered table-custom" style="margin-bottom:0;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Data e Hora</th>
                            <th>Forma</th>
                            <th>Itens</th>
                            <th>Pago por</th>
                            <th>Valor Pago</th>
                            <th>Detalhes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pagamentos)) : ?>
                            <tr><td colspan="7" style="text-align:center; padding:24px;">Nenhum pagamento registrado no período selecionado.</td></tr>
                        <?php else : ?>
                            <?php foreach ($pagamentos as $pg) : ?>
                                <tr>
                                    <td>#<?= (int) $pg->id ?></td>
                                    <td><strong><?= $fmtDataHora($pg->pago_em) ?></strong></td>
                                    <td><?= $escVc($pg->forma_pgto) ?></td>
                                    <td><?= (int) $pg->qtd_itens ?></td>
                                    <td><?= $escVc($pg->pago_por_nome ?: '—') ?></td>
                                    <td class="vc-val-pos"><?= $fmtBrl($pg->valor_pago) ?></td>
                                    <td>
                                        <?php $urlCompPg = site_url('vendedores/comprovantePagamento/' . (int) $pg->id . '?vendedor_id=' . $vendId); ?>
                                        <div class="vc-hist-actions">
                                            <button type="button" class="vc-btn-det js-ver-det-pag" data-pag-id="<?= (int) $pg->id ?>">
                                                <i class="bx bx-show"></i> Itens
                                            </button>
                                            <a href="<?= $escVc($urlCompPg) ?>" target="_blank" rel="noopener" class="vc-btn-det" title="Abrir comprovante imprimível">
                                                <i class="bx bx-printer"></i> Recibo
                                            </a>
                                            <a href="<?= $escVc($urlCompPg . '&format=pdf') ?>" target="_blank" rel="noopener" class="vc-btn-det is-pdf" title="Baixar comprovante em PDF">
                                                <i class="bx bxs-file-pdf"></i> PDF
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="vc-mobile-view">
                <div class="vc-mobile-grid">
                    <?php if (empty($pagamentos)) : ?>
                        <div class="vc-empty">Nenhum pagamento registrado no período selecionado.</div>
                    <?php else : ?>
                        <?php foreach ($pagamentos as $pg) : ?>
                            <div class="vc-card">
                                <div class="vc-card-head">
                                    <span class="vc-pill-badge is-ok">#<?= (int) $pg->id ?> · Pago</span>
                                    <span class="vc-card-val"><?= $fmtBrl($pg->valor_pago) ?></span>
                                </div>
                                <div class="vc-card-title"><?= $fmtDataHora($pg->pago_em) ?></div>
                                <div class="vc-card-meta">
                                    <div class="vc-meta-box">
                                        <small>Forma</small>
                                        <strong><?= $escVc($pg->forma_pgto) ?></strong>
                                    </div>
                                    <div class="vc-meta-box">
                                        <small>Itens</small>
                                        <strong><?= (int) $pg->qtd_itens ?></strong>
                                    </div>
                                    <div class="vc-meta-box is-full">
                                        <small>Pago por</small>
                                        <strong><?= $escVc($pg->pago_por_nome ?: '—') ?></strong>
                                    </div>
                                </div>
                                <?php $urlCompCard = site_url('vendedores/comprovantePagamento/' . (int) $pg->id . '?vendedor_id=' . $vendId); ?>
                                <div class="vc-card-actions-grid">
                                    <button type="button" class="vc-btn-det js-ver-det-pag" data-pag-id="<?= (int) $pg->id ?>">
                                        <i class="bx bx-show"></i> Itens
                                    </button>
                                    <a href="<?= $escVc($urlCompCard) ?>" target="_blank" rel="noopener" class="vc-btn-det">
                                        <i class="bx bx-printer"></i> Recibo
                                    </a>
                                    <a href="<?= $escVc($urlCompCard . '&format=pdf') ?>" target="_blank" rel="noopener" class="vc-btn-det is-pdf">
                                        <i class="bx bxs-file-pdf"></i> PDF
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PAGAR CARTEIRA COM SENHA -->
<div id="modal-pagar-carteira" class="modal hide fade vc-modal" tabindex="-1" role="dialog" aria-labelledby="vcModalPagarTitle" aria-hidden="true">
    <form id="formPagarCarteira" autocomplete="off" style="margin:0; display:flex; flex-direction:column; flex:1 1 auto; min-height:0;">
        <div class="vc-decoy" aria-hidden="true">
            <input type="text" tabindex="-1" autocomplete="username">
            <input type="password" tabindex="-1" autocomplete="current-password">
        </div>
        <div class="modal-header">
            <h5 id="vcModalPagarTitle"><i class="bx bx-lock-alt"></i> Confirmar Pagamento da Carteira</h5>
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        </div>
        <div class="modal-body">
            <div class="vc-modal-summary">
                <small>Valor total a pagar</small>
                <strong><?= $fmtBrl($saldoDisp) ?></strong>
                <p>Ao confirmar, o saldo disponível de <b><?= $escVc($vend ? $vend->nome : '') ?></b> será zerado e registrado no histórico com data e hora.</p>
            </div>
            <div class="vc-form-stack">
                <div class="vc-modal-field">
                    <label for="vcFormaPgto">Forma de pagamento</label>
                    <select id="vcFormaPgto" name="forma_pgto">
                        <?php foreach ($formasPgto as $fp) : ?>
                            <option value="<?= $escVc($fp) ?>"><?= $escVc($fp) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="vc-modal-field">
                    <label for="vcObsPgto">Observações</label>
                    <input type="text" id="vcObsPgto" name="observacoes" maxlength="255" placeholder="Opcional" autocomplete="off">
                </div>
                <?php if ($podeLancarFin) : ?>
                    <label class="vc-chk-row">
                        <input type="checkbox" name="lancar_financeiro" value="1" <?= $lancarFinPadrao ? 'checked' : '' ?>>
                        <span>Registrar despesa paga no Financeiro</span>
                    </label>
                <?php endif; ?>
                <div class="vc-modal-field">
                    <label for="vcSenhaConfirm">Senha do seu usuário</label>
                    <div class="vc-pwd-wrap">
                        <input type="password" id="vcSenhaConfirm" name="senha" required readonly data-autofill-guard="1" autocomplete="new-password" data-lpignore="true" data-1p-ignore="true" placeholder="Digite sua senha para autorizar">
                        <button type="button" class="vc-pwd-eye" id="vcTogglePwd" aria-label="Mostrar ou ocultar senha"><i class="bx bx-show"></i></button>
                    </div>
                </div>
                <div class="vc-feedback-box" id="vcPagarErro"></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-success" id="vcBtnConfirmarPagar">
                <span class="button__icon"><i class="bx bx-check-shield"></i></span>
                <span class="button__text2">Confirmar Pagamento</span>
            </button>
        </div>
    </form>
</div>

<!-- MODAL DETALHES DO PAGAMENTO -->
<div id="modal-detalhes-pagamento" class="modal hide fade vc-modal is-wide-modal" tabindex="-1" role="dialog" aria-labelledby="vcModalDetTitle" aria-hidden="true">
    <div class="modal-header">
        <h5 id="vcModalDetTitle"><i class="bx bx-receipt"></i> Detalhes do Pagamento</h5>
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
    </div>
    <div class="modal-body" id="vcDetModalBody">
        <div style="text-align:center; padding:24px; color:#64748b;">Carregando...</div>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn btn-info" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-check"></i></span>
            <span class="button__text2">Fechar</span>
        </button>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function () {
    var vendId = <?= (int) $vendId ?>;
    var pagarUrl = <?= json_encode(site_url('vendedores/pagarCarteira/' . $vendId)) ?>;
    var detUrlBase = <?= json_encode(site_url('vendedores/detalhesPagamento')) ?>;
    var reloadHistUrl = <?= json_encode($urlBaseCarteira . '?aba=historico&periodo=todos') ?>;

    function escHtml(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // Move modais para document.body (§2.2 / §2.6)
    var $mPagar = $('#modal-pagar-carteira').appendTo(document.body);
    var $mDet = $('#modal-detalhes-pagamento').appendTo(document.body);
    [$mPagar, $mDet].forEach(function ($m) {
        $m.on('show', function () {
            $('html, body').addClass('vc-modal-open');
        }).on('hidden', function () {
            if ($('.modal.in').not($m).length === 0) {
                $('html, body').removeClass('vc-modal-open');
            }
        });
    });

    // Trilho horizontal arrastável (§2.10)
    document.querySelectorAll('.js-vc-drag-rail').forEach(function (rail) {
        var down = false, startX = 0, startScroll = 0, moved = false;
        rail.addEventListener('mousedown', function (e) {
            if (e.button !== 0) return;
            down = true;
            moved = false;
            startX = e.pageX;
            startScroll = rail.scrollLeft;
            rail.classList.add('is-dragging');
        });
        window.addEventListener('mousemove', function (e) {
            if (!down) return;
            var dx = e.pageX - startX;
            if (Math.abs(dx) > 5) moved = true;
            rail.scrollLeft = startScroll - dx;
        });
        window.addEventListener('mouseup', function () {
            if (!down) return;
            down = false;
            rail.classList.remove('is-dragging');
            if (moved) {
                var suppress = function (ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                };
                rail.addEventListener('click', suppress, true);
                setTimeout(function () { rail.removeEventListener('click', suppress, true); }, 150);
            }
        });
    });

    // Abas
    function ativarAba(tab) {
        $('.js-vc-tab').removeClass('is-active');
        var $btn = $('.js-vc-tab[data-tab="' + tab + '"]').addClass('is-active');
        $('.vc-tab-pane').removeClass('is-active');
        $('.vc-tab-pane[data-vc-pane="' + tab + '"]').addClass('is-active');
        if ($btn.length && $btn[0].scrollIntoView) {
            $btn[0].scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' });
        }
        try {
            var u = new URL(window.location.href);
            u.searchParams.set('aba', tab);
            window.history.replaceState({}, '', u.toString());
        } catch (err) {}
    }
    $(document).on('click', '.js-vc-tab', function () {
        ativarAba($(this).data('tab'));
    });

    // Anti-autofill senha
    var $pwd = $('#vcSenhaConfirm');
    $pwd.on('pointerdown mousedown touchstart keydown focus', function () {
        if ($pwd.prop('readonly')) {
            $pwd.prop('readonly', false);
        }
    });
    $('#vcTogglePwd').on('click', function () {
        var isPwd = $pwd.attr('type') === 'password';
        $pwd.attr('type', isPwd ? 'text' : 'password');
        $(this).find('i').toggleClass('bx-show', !isPwd).toggleClass('bx-hide', isPwd);
    });

    // Abrir modal pagar
    $(document).on('click', '.js-abrir-modal-pagar', function () {
        $('#vcPagarErro').hide().text('');
        $pwd.val('').attr('type', 'password');
        $('#vcTogglePwd i').removeClass('bx-hide').addClass('bx-show');
        $mPagar.modal('show');
        setTimeout(function () {
            $pwd.prop('readonly', false).trigger('focus');
        }, 240);
    });

    // Enviar pagamento com senha
    var pagando = false;
    $('#formPagarCarteira').on('submit', function (e) {
        e.preventDefault();
        if (pagando) return;
        var senha = $pwd.val();
        if (!senha) {
            $('#vcPagarErro').text('Informe sua senha para confirmar o pagamento.').show();
            $pwd.trigger('focus');
            return;
        }
        pagando = true;
        var $btn = $('#vcBtnConfirmarPagar').prop('disabled', true);
        $('#vcPagarErro').hide().text('');

        $.ajax({
            url: pagarUrl,
            type: 'POST',
            dataType: 'json',
            cache: false,
            data: $(this).serialize(),
            timeout: 20000
        }).done(function (res) {
            if (res && res.result) {
                $mPagar.modal('hide');
                var doneGo = function () {
                    window.location.href = reloadHistUrl;
                };
                if (typeof window.showMaposToast === 'function') {
                    window.showMaposToast(res.message || 'Pagamento registrado com sucesso!', 'success', 2000);
                    setTimeout(doneGo, 900);
                } else if (window.swal && typeof window.swal === 'function') {
                    window.swal({
                        title: 'Carteira paga!',
                        text: res.message || 'Pagamento registrado com sucesso.',
                        type: 'success'
                    }, doneGo);
                    setTimeout(doneGo, 1400);
                } else {
                    alert(res.message || 'Pagamento registrado com sucesso.');
                    doneGo();
                }
            } else {
                $('#vcPagarErro').text((res && res.message) || 'Não foi possível concluir o pagamento.').show();
            }
        }).fail(function (xhr) {
            var msg = 'Erro ao processar pagamento.';
            try {
                var j = xhr.responseJSON || JSON.parse(xhr.responseText || '{}');
                if (j && j.message) msg = j.message;
            } catch (err) {}
            $('#vcPagarErro').text(msg).show();
            $pwd.val('').trigger('focus');
        }).always(function () {
            pagando = false;
            $btn.prop('disabled', false);
        });
    });

    // Ver detalhes do pagamento
    $(document).on('click', '.js-ver-det-pag', function () {
        var pid = parseInt($(this).data('pag-id'), 10);
        if (!pid) return;
        $('#vcDetModalBody').html('<div style="text-align:center; padding:24px; color:#64748b;">Carregando...</div>');
        $mDet.modal('show');
        $.ajax({
            url: detUrlBase + '/' + pid + '?vendedor_id=' + vendId,
            type: 'GET',
            dataType: 'json',
            cache: false,
            timeout: 15000
        }).done(function (res) {
            if (!res || !res.result) {
                $('#vcDetModalBody').html('<div class="vc-empty">' + escHtml((res && res.message) || 'Pagamento não encontrado.') + '</div>');
                return;
            }
            var pg = res.pagamento;
            var html = '<div class="vc-det-meta">' +
                '<div class="vc-det-box"><small>Data e Hora</small><strong>' + escHtml(pg.pago_em_fmt) + '</strong></div>' +
                '<div class="vc-det-box"><small>Valor Pago</small><strong style="color:#16a34a;">' + escHtml(pg.valor_pago_fmt) + '</strong></div>' +
                '<div class="vc-det-box"><small>Forma</small><strong>' + escHtml(pg.forma_pgto) + '</strong></div>' +
                '<div class="vc-det-box"><small>Pago por</small><strong>' + escHtml(pg.pago_por_nome || '—') + '</strong></div>';
            if (pg.observacoes) {
                html += '<div class="vc-det-box" style="grid-column:1/-1;"><small>Observações</small><strong>' + escHtml(pg.observacoes) + '</strong></div>';
            }
            if (pg.lancamentos_id) {
                html += '<div class="vc-det-box" style="grid-column:1/-1;"><small>Lançamento Financeiro</small><strong>Despesa #' + parseInt(pg.lancamentos_id, 10) + '</strong></div>';
            }
            html += '</div>';
            if (pg.comprovante_url || pg.pdf_url || pg.whatsapp_url) {
                html += '<div class="vc-det-actions-bar">';
                if (pg.comprovante_url) {
                    html += '<a href="' + escHtml(pg.comprovante_url) + '" target="_blank" rel="noopener" class="vc-btn-det"><i class="bx bx-printer"></i> Imprimir</a>';
                }
                if (pg.pdf_url) {
                    html += '<a href="' + escHtml(pg.pdf_url) + '" target="_blank" rel="noopener" class="vc-btn-det is-pdf"><i class="bx bxs-file-pdf"></i> PDF</a>';
                }
                if (pg.whatsapp_url) {
                    html += '<a href="' + escHtml(pg.whatsapp_url) + '" target="_blank" rel="noopener" class="vc-btn-det is-zap"><i class="bx bxl-whatsapp"></i> WhatsApp</a>';
                }
                html += '</div>';
            }
            html += '<div style="font-size:12px; font-weight:800; text-transform:uppercase; margin:0 0 8px 0; color:#64748b;">Documentos quitados neste pagamento</div>';
            html += '<div class="vc-det-list">';
            if (!res.itens || !res.itens.length) {
                html += '<div class="vc-empty">Nenhum item associado.</div>';
            } else {
                res.itens.forEach(function (it) {
                    var cor = it.valor_comissao < 0 ? '#dc2626' : '#15803d';
                    var badgeCls = it.origem === 'os' ? 'is-os' : 'is-venda';
                    html += '<div class="vc-det-item">' +
                        '<div class="vc-det-item-left">' +
                        '<div><a href="' + escHtml(it.doc_url) + '" class="vc-doc-link"><span class="vc-pill-badge ' + badgeCls + '">' + escHtml(it.doc_label) + '</span></a>' +
                        (it.tipo_movimento === 'estorno' ? ' <span class="vc-pill-badge is-estorno">Estorno</span>' : '') +
                        '</div>' +
                        '<div class="vc-det-item-sub">' + escHtml(it.cliente_nome || 'Consumidor Final') + ' · ' + escHtml(it.data_documento_fmt) + (it.regra_resumo ? ' · ' + escHtml(it.regra_resumo) : '') + '</div>' +
                        (it.observacao ? '<div class="vc-det-item-sub">' + escHtml(it.observacao) + '</div>' : '') +
                        '</div>' +
                        '<strong style="color:' + cor + '; white-space:nowrap;">' + escHtml(it.valor_comissao_fmt) + '</strong>' +
                        '</div>';
                });
            }
            html += '</div>';
            $('#vcDetModalBody').html(html);
        }).fail(function () {
            $('#vcDetModalBody').html('<div class="vc-empty">Erro ao carregar detalhes do pagamento.</div>');
        });
    });

    // Ativa scrollIntoView inicial da aba ativa no mobile
    var $activeTab = $('.js-vc-tab.is-active');
    if ($activeTab.length && $activeTab[0].scrollIntoView) {
        $activeTab[0].scrollIntoView({ inline: 'nearest', block: 'nearest' });
    }
});
</script>
