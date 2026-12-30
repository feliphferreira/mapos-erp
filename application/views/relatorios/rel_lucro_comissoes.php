<?php
$isDarkRel = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$filtros = $filtros ?? [];
$rel = $relatorio ?? [];
$res = $rel['resumo'] ?? [];
$porVendedor = is_array($rel['por_vendedor'] ?? null) ? $rel['por_vendedor'] : [];
$itens = is_array($rel['itens'] ?? null) ? $rel['itens'] : [];
$avarias = is_array($rel['avarias'] ?? null) ? $rel['avarias'] : [];
$vendedoresLista = is_array($rel['vendedores_lista'] ?? null) ? $rel['vendedores_lista'] : [];

$periodoAtual = (string) ($filtros['periodo'] ?? 'mes');
$dataInicial = (string) ($filtros['dataInicial'] ?? date('Y-m-01'));
$dataFinal = (string) ($filtros['dataFinal'] ?? date('Y-m-d'));
$vendFiltro = (string) ($filtros['vendedor_id'] ?? '');
$origemFiltro = (string) ($filtros['origem'] ?? '');
$tipoItemFiltro = (string) ($filtros['tipo_item'] ?? '');
$situacaoFiltro = (string) ($filtros['situacao'] ?? 'faturados');
$buscaFiltro = (string) ($filtros['busca'] ?? '');
$abaterLucroRel = isset($abaterLucroComissao) ? ! empty($abaterLucroComissao) : ! empty($res['abater_lucro_comissao']);
$metasAtivoRel = isset($metasAtivo) ? ! empty($metasAtivo) : ! empty($res['metas_ativo']);
$lancarFinAtivoRel = ! empty($lancarFinanceiroAtivo) && ! empty($podeLancarFinanceiro);

$baseQuery = http_build_query([
    'periodo' => $periodoAtual,
    'dataInicial' => $dataInicial,
    'dataFinal' => $dataFinal,
    'vendedor_id' => $vendFiltro,
    'origem' => $origemFiltro,
    'tipo_item' => $tipoItemFiltro,
    'situacao' => $situacaoFiltro,
    'busca' => $buscaFiltro,
]);
$urlPdf = site_url('relatorios/lucroComissoes?' . $baseQuery . '&format=pdf');
$urlXls = site_url('relatorios/lucroComissoes?' . $baseQuery . '&format=xls');

$fmtBrl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$fmtPct = static fn ($v) => number_format((float) $v, 1, ',', '.') . '%';
$fmtQtd = static fn ($v) => (floor((float) $v) == (float) $v) ? (string) (int) $v : rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
$esc = static fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

$periodosChips = [
    'hoje' => 'Hoje',
    'ontem' => 'Ontem',
    '7dias' => 'Últimos 7 dias',
    'mes' => 'Este Mês',
    'mes_anterior' => 'Mês Anterior',
    'personalizado' => 'Personalizado',
];
?>
<link rel="stylesheet" href="<?= base_url('assets/css/table-custom.css?v=' . (@filemtime(FCPATH . 'assets/css/table-custom.css') ?: '1')) ?>">
<style>
    .lc-root,
    .lc-root * {
        box-sizing: border-box;
    }
    .lc-root {
        --lc-surface: #ffffff;
        --lc-soft: #f8fafc;
        --lc-border: #e2e8f0;
        --lc-text: #1e293b;
        --lc-muted: #64748b;
        --lc-accent: #0284c7;
        --lc-pos: #15803d;
        --lc-neg: #b91c1c;
        --lc-warn: #c2410c;
        --lc-link: #1d4ed8;
        min-width: 0;
        max-width: 100%;
    }
    .lc-root.is-dark,
    html.mapos-theme-dark .lc-root {
        --lc-surface: #1e2433;
        --lc-soft: #171b2b;
        --lc-border: #2f384c;
        --lc-text: #e2e8f0;
        --lc-muted: #94a3b8;
        --lc-accent: #38bdf8;
        --lc-pos: #4ade80;
        --lc-neg: #f87171;
        --lc-warn: #fb923c;
        --lc-link: #60a5fa;
    }
    .lc-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin: 0 0 12px 0;
        padding: 12px 14px;
        background: var(--lc-surface);
        border: 1px solid var(--lc-border);
        border-radius: 10px;
    }
    .lc-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
    }
    .lc-title i {
        font-size: 21px;
        color: var(--lc-accent);
    }
    .lc-title h5 {
        margin: 0 !important;
        padding: 0 !important;
        float: none !important;
        font-size: 15.5px;
        font-weight: 800;
        color: var(--lc-text);
    }
    .lc-header-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .lc-root .button.btn {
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
    .lc-root .button.btn .button__icon {
        flex: 0 0 auto !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: 100%;
        padding: 0 10px;
    }
    .lc-root .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 14px 0 6px;
        line-height: 1.2;
    }
    .lc-filter-card {
        background: var(--lc-surface);
        border: 1px solid var(--lc-border);
        border-radius: 12px;
        padding: 14px;
        margin-bottom: 14px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    /* Pílulas em linha única arrastável (§2.10) */
    .lc-pills-track {
        display: flex;
        flex-wrap: nowrap;
        overflow-x: auto;
        gap: 7px;
        padding-bottom: 2px;
        scrollbar-width: none;
        -ms-overflow-style: none;
        -webkit-overflow-scrolling: touch;
        cursor: grab;
        user-select: none;
    }
    .lc-pills-track::-webkit-scrollbar {
        display: none;
    }
    .lc-pills-track.is-dragging {
        cursor: grabbing;
    }
    .lc-pill {
        flex: 0 0 auto;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 32px;
        padding: 0 13px;
        border-radius: 999px;
        border: 1px solid var(--lc-border);
        background: var(--lc-soft);
        color: var(--lc-text) !important;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none !important;
        cursor: pointer;
        transition: background-color 0.14s ease, border-color 0.14s ease, color 0.14s ease;
    }
    .lc-pill:hover {
        border-color: var(--lc-accent);
        color: var(--lc-accent) !important;
    }
    .lc-pill.is-active {
        background: #0284c7;
        border-color: #0284c7;
        color: #ffffff !important;
    }
    .lc-pill-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 19px;
        height: 18px;
        padding: 0 5px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 800;
        background: rgba(148, 163, 184, 0.22);
        color: inherit;
    }
    .lc-pill.is-active .lc-pill-count {
        background: rgba(255, 255, 255, 0.24);
        color: #ffffff;
    }
    .lc-filter-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
    }
    .lc-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }
    .lc-field.is-busca {
        grid-column: span 2;
    }
    .lc-field label {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--lc-muted);
        margin: 0;
    }
    .lc-field input,
    .lc-field select {
        width: 100% !important;
        height: 36px !important;
        margin: 0 !important;
        padding: 0 10px !important;
        border-radius: 8px !important;
        border: 1px solid var(--lc-border);
        background: var(--lc-soft);
        color: var(--lc-text);
        box-sizing: border-box !important;
    }
    .lc-filter-actions {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, auto));
        justify-content: start;
        gap: 8px;
    }
    .lc-kpis-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 14px;
    }
    .lc-kpi-card {
        background: var(--lc-surface);
        border: 1px solid var(--lc-border);
        border-radius: 12px;
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
        position: relative;
        overflow: hidden;
    }
    .lc-kpi-card::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 4px;
        background: var(--lc-kpi-bar, #0284c7);
    }
    .lc-kpi-card.is-fat { --lc-kpi-bar: #0284c7; }
    .lc-kpi-card.is-custo { --lc-kpi-bar: #64748b; }
    .lc-kpi-card.is-lucro { --lc-kpi-bar: #16a34a; }
    .lc-kpi-card.is-desc { --lc-kpi-bar: #d97706; }
    .lc-kpi-card.is-avaria { --lc-kpi-bar: #dc2626; }
    .lc-kpi-card.is-comissao { --lc-kpi-bar: #7c3aed; }
    .lc-kpi-label {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--lc-muted);
    }
    .lc-kpi-value {
        font-size: 20px;
        font-weight: 800;
        line-height: 1.2;
        color: var(--lc-text);
        word-break: break-word;
    }
    .lc-kpi-card.is-lucro .lc-kpi-value { color: var(--lc-pos); }
    .lc-kpi-card.is-avaria .lc-kpi-value { color: var(--lc-neg); }
    .lc-kpi-sub {
        font-size: 11.5px;
        font-weight: 600;
        color: var(--lc-muted);
    }
    .lc-tabs-card {
        background: var(--lc-surface);
        border: 1px solid var(--lc-border);
        border-radius: 12px;
        overflow: hidden;
    }
    .lc-tabs-head {
        padding: 12px 14px;
        border-bottom: 1px solid var(--lc-border);
        background: var(--lc-soft);
    }
    .lc-tab-pane {
        display: none;
        padding: 0;
    }
    .lc-tab-pane.is-active {
        display: block;
    }
    .lc-desktop-view {
        display: block;
    }
    .lc-mobile-view {
        display: none;
        padding: 12px;
    }
    .lc-mgrid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .lc-mcard {
        background: var(--lc-surface);
        border: 1px solid var(--lc-border);
        border-radius: 11px;
        padding: 13px;
        display: flex;
        flex-direction: column;
        gap: 9px;
        min-width: 0;
    }
    .lc-mcard-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
    }
    .lc-mcard-title {
        font-size: 13.5px;
        font-weight: 800;
        color: var(--lc-text);
        word-break: break-word;
    }
    .lc-mcard-meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 7px;
    }
    .lc-mcard-box {
        background: var(--lc-soft);
        border: 1px solid var(--lc-border);
        border-radius: 7px;
        padding: 6px 8px;
        min-width: 0;
    }
    .lc-mcard-box.is-full {
        grid-column: 1 / -1;
    }
    .lc-mcard-lbl {
        display: block;
        font-size: 9.5px;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--lc-muted);
    }
    .lc-mcard-val {
        display: block;
        font-size: 12.5px;
        font-weight: 700;
        color: var(--lc-text);
        word-break: break-word;
    }
    .lc-doc-link {
        color: var(--lc-link) !important;
        font-weight: 700;
        text-decoration: underline;
        white-space: nowrap;
    }
    .lc-badge-tipo {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        white-space: nowrap;
    }
    .lc-badge-tipo.is-prod {
        background: rgba(22, 163, 74, 0.14);
        color: #15803d;
    }
    .lc-badge-tipo.is-serv {
        background: rgba(124, 58, 237, 0.14);
        color: #6d28d9;
    }
    .lc-badge-tipo.is-av {
        background: rgba(220, 38, 38, 0.14);
        color: #b91c1c;
    }
    .lc-root.is-dark .lc-badge-tipo.is-prod,
    html.mapos-theme-dark .lc-badge-tipo.is-prod {
        background: rgba(34, 197, 94, 0.2);
        color: #86efac;
    }
    .lc-root.is-dark .lc-badge-tipo.is-serv,
    html.mapos-theme-dark .lc-badge-tipo.is-serv {
        background: rgba(167, 139, 250, 0.2);
        color: #c4b5fd;
    }
    .lc-root.is-dark .lc-badge-tipo.is-av,
    html.mapos-theme-dark .lc-badge-tipo.is-av {
        background: rgba(248, 113, 113, 0.2);
        color: #fca5a5;
    }
    .lc-pos { color: var(--lc-pos); font-weight: 700; }
    .lc-neg { color: var(--lc-neg); font-weight: 700; }
    .lc-warn { color: var(--lc-warn); font-weight: 700; }
    .lc-desktop-view.table-responsive {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .lc-desktop-view table.table-custom {
        width: 100%;
        min-width: 0;
    }
    .lc-desktop-view table.table-custom th,
    .lc-desktop-view table.table-custom td {
        padding: 7px 6px !important;
        font-size: 11.5px !important;
        vertical-align: middle !important;
    }
    .lc-meta-wrap {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 96px;
    }
    .lc-meta-bar {
        height: 6px;
        border-radius: 999px;
        background: rgba(148, 163, 184, 0.25);
        overflow: hidden;
    }
    .lc-meta-fill {
        height: 100%;
        border-radius: 999px;
        background: #7c3aed;
        transition: width 0.2s ease;
    }
    .lc-meta-fill.is-ok {
        background: #16a34a;
    }
    .lc-fin-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        height: 30px;
        padding: 0 9px;
        border-radius: 7px;
        border: 1px solid #0284c7;
        background: rgba(2, 132, 199, 0.1);
        color: #0369a1;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        text-decoration: none;
    }
    .lc-fin-btn:hover {
        background: #0284c7;
        color: #ffffff;
    }
    .lc-fin-btn.is-lancado {
        border-color: #16a34a;
        background: rgba(22, 163, 74, 0.12);
        color: #15803d;
    }
    .lc-fin-btn.is-lancado:hover {
        background: #16a34a;
        color: #ffffff;
    }
    .lc-fin-btn.is-disabled-action {
        opacity: 0.42;
        filter: grayscale(65%);
        cursor: not-allowed !important;
        pointer-events: auto !important;
        border-color: #94a3b8;
        color: #64748b;
        background: rgba(148, 163, 184, 0.12);
    }
    .lc-fin-btn.is-disabled-action:hover {
        background: rgba(148, 163, 184, 0.12);
        color: #64748b;
    }
    .lc-root.is-dark .lc-fin-btn,
    html.mapos-theme-dark .lc-fin-btn {
        border-color: #38bdf8;
        color: #7dd3fc;
    }
    .lc-root.is-dark .lc-fin-btn.is-lancado,
    html.mapos-theme-dark .lc-fin-btn.is-lancado {
        border-color: #4ade80;
        color: #86efac;
    }
    .lc-obs-chip {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 10px;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 999px;
        background: rgba(217, 119, 6, 0.15);
        color: #b45309;
        margin-top: 2px;
    }
    .lc-root.is-dark .lc-obs-chip,
    html.mapos-theme-dark .lc-obs-chip {
        color: #fbbf24;
    }
    #modal-lancar-comissao {
        position: fixed !important;
        top: 50% !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        transform: translate(-50%, -50%) !important;
        margin: 0 !important;
        width: min(94vw, 480px) !important;
        max-height: 90vh;
        border-radius: 12px;
        overflow: hidden;
        box-sizing: border-box;
    }
    #modal-lancar-comissao .modal-body {
        max-height: 62vh;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    #modal-lancar-comissao .lc-modal-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    #modal-lancar-comissao .lc-modal-field label {
        font-size: 12px;
        font-weight: 700;
        margin: 0;
    }
    #modal-lancar-comissao .lc-modal-field input,
    #modal-lancar-comissao .lc-modal-field select {
        width: 100% !important;
        height: 36px !important;
        margin: 0 !important;
        padding: 0 10px !important;
        border-radius: 8px !important;
        box-sizing: border-box !important;
    }
    #modal-lancar-comissao .modal-footer {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }
    #modal-lancar-comissao .modal-footer .button.btn {
        width: 100% !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        height: 36px !important;
        margin: 0 !important;
        padding: 0 12px 0 0 !important;
        border-radius: 8px !important;
        box-sizing: border-box !important;
    }
    #modal-lancar-comissao .modal-footer .button__icon {
        flex: 0 0 auto !important;
    }
    #modal-lancar-comissao .modal-footer .button__text2 {
        flex: 1 1 auto !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        white-space: nowrap !important;
        font-size: 12.5px !important;
    }
    html.mapos-theme-dark #modal-lancar-comissao {
        background: #1e2433 !important;
        border-color: #334155 !important;
        color: #f1f5f9 !important;
    }
    html.mapos-theme-dark #modal-lancar-comissao .modal-header,
    html.mapos-theme-dark #modal-lancar-comissao .modal-footer {
        background: #141925 !important;
        border-color: #334155 !important;
    }
    html.mapos-theme-dark #modal-lancar-comissao input,
    html.mapos-theme-dark #modal-lancar-comissao select {
        background: #0f172a !important;
        border-color: #475569 !important;
        color: #f1f5f9 !important;
    }
    html.lc-modal-open,
    body.lc-modal-open {
        overflow: hidden !important;
    }
    .lc-empty {
        grid-column: 1 / -1;
        text-align: center;
        padding: 26px 14px;
        color: var(--lc-muted);
        font-weight: 600;
    }
    @media (max-width: 1024px) {
        .lc-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .lc-field.is-busca {
            grid-column: 1 / -1;
        }
        .lc-kpis-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 960px) {
        .lc-desktop-view {
            display: none !important;
        }
        .lc-mobile-view {
            display: block !important;
        }
    }
    @media (max-width: 680px) {
        .lc-header {
            flex-direction: column;
            align-items: stretch;
        }
        .lc-header-actions {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
        }
        .lc-header-actions .button.btn {
            width: 100% !important;
        }
        .lc-filter-actions {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .lc-filter-actions .button.btn {
            width: 100% !important;
        }
        .lc-mgrid {
            grid-template-columns: minmax(0, 1fr);
            max-width: 480px;
            margin: 0 auto;
        }
    }
    @media (max-width: 460px) {
        .lc-filter-grid,
        .lc-kpis-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
</style>

<div class="new122 lc-root<?= $isDarkRel ? ' is-dark' : '' ?>">
    <div class="lc-header">
        <div class="lc-title">
            <i class="bx bx-line-chart"></i>
            <h5>Relatório de Lucro &amp; Comissões</h5>
        </div>
        <div class="lc-header-actions">
            <a href="<?= site_url('vendedores') ?>" class="button btn btn-info">
                <span class="button__icon"><i class="bx bx-user-check"></i></span>
                <span class="button__text2">Gerenciar Vendedores</span>
            </a>
        </div>
    </div>

    <div class="lc-filter-card">
        <div class="lc-pills-track js-drag-track" role="tablist" aria-label="Períodos rápidos">
            <?php foreach ($periodosChips as $pKey => $pLbl) : ?>
                <button type="button" class="lc-pill js-lc-periodo<?= $periodoAtual === $pKey ? ' is-active' : '' ?>" data-periodo="<?= $esc($pKey) ?>">
                    <?= $esc($pLbl) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <form method="get" action="<?= site_url('relatorios/lucroComissoes') ?>" id="formLucroComissoes" style="margin:0; display:flex; flex-direction:column; gap:12px;">
            <input type="hidden" name="periodo" id="lcPeriodoInput" value="<?= $esc($periodoAtual) ?>">
            <div class="lc-filter-grid">
                <div class="lc-field">
                    <label for="lcDataInicial">Data Inicial</label>
                    <input type="date" id="lcDataInicial" name="dataInicial" value="<?= $esc($dataInicial) ?>">
                </div>
                <div class="lc-field">
                    <label for="lcDataFinal">Data Final</label>
                    <input type="date" id="lcDataFinal" name="dataFinal" value="<?= $esc($dataFinal) ?>">
                </div>
                <div class="lc-field">
                    <label for="lcVendedor">Vendedor</label>
                    <select id="lcVendedor" name="vendedor_id">
                        <option value="">Todos</option>
                        <option value="0" <?= $vendFiltro === '0' ? 'selected' : '' ?>>Sem vendedor vinculado</option>
                        <?php foreach ($vendedoresLista as $vd) : ?>
                            <option value="<?= (int) $vd->id ?>" <?= $vendFiltro === (string) $vd->id ? 'selected' : '' ?>>
                                <?= $esc($vd->nome) ?><?= (int) $vd->situacao === 0 ? ' - Inativo' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="lc-field">
                    <label for="lcOrigem">Origem</label>
                    <select id="lcOrigem" name="origem">
                        <option value="">Vendas e O.S.</option>
                        <option value="venda" <?= $origemFiltro === 'venda' ? 'selected' : '' ?>>Somente Vendas</option>
                        <option value="os" <?= $origemFiltro === 'os' ? 'selected' : '' ?>>Somente O.S.</option>
                    </select>
                </div>
                <div class="lc-field">
                    <label for="lcTipoItem">Tipo de Item</label>
                    <select id="lcTipoItem" name="tipo_item">
                        <option value="">Produtos e Serviços</option>
                        <option value="produto" <?= $tipoItemFiltro === 'produto' ? 'selected' : '' ?>>Somente Produtos</option>
                        <option value="servico" <?= $tipoItemFiltro === 'servico' ? 'selected' : '' ?>>Somente Serviços</option>
                    </select>
                </div>
                <div class="lc-field">
                    <label for="lcSituacao">Situação</label>
                    <select id="lcSituacao" name="situacao">
                        <option value="faturados" <?= $situacaoFiltro === 'faturados' ? 'selected' : '' ?>>Somente Faturados</option>
                        <option value="finalizados_faturados" <?= $situacaoFiltro === 'finalizados_faturados' ? 'selected' : '' ?>>Finalizados e Faturados</option>
                        <option value="todos_validos" <?= $situacaoFiltro === 'todos_validos' ? 'selected' : '' ?>>Todos Exceto Cancelados</option>
                    </select>
                </div>
                <div class="lc-field is-busca">
                    <label for="lcBusca">Buscar</label>
                    <input type="text" id="lcBusca" name="busca" value="<?= $esc($buscaFiltro) ?>" placeholder="Item, cliente, vendedor ou nº do documento..." autocomplete="off">
                </div>
            </div>

            <div class="lc-filter-actions">
                <button type="submit" class="button btn btn-primary">
                    <span class="button__icon"><i class="bx bx-filter-alt"></i></span>
                    <span class="button__text2">Filtrar</span>
                </button>
                <a href="<?= $esc($urlPdf) ?>" target="_blank" class="button btn btn-danger">
                    <span class="button__icon"><i class="bx bxs-file-pdf"></i></span>
                    <span class="button__text2">PDF</span>
                </a>
                <a href="<?= $esc($urlXls) ?>" class="button btn btn-success">
                    <span class="button__icon"><i class="bx bx-spreadsheet"></i></span>
                    <span class="button__text2">Excel</span>
                </a>
                <a href="<?= site_url('relatorios/lucroComissoes') ?>" class="button btn btn-warning">
                    <span class="button__icon"><i class="bx bx-reset"></i></span>
                    <span class="button__text2">Limpar</span>
                </a>
            </div>
        </form>
    </div>

    <div class="lc-kpis-grid">
        <div class="lc-kpi-card is-fat">
            <span class="lc-kpi-label">Faturamento Líquido</span>
            <strong class="lc-kpi-value"><?= $fmtBrl($res['faturamento_liquido'] ?? 0) ?></strong>
            <span class="lc-kpi-sub">Bruto: <?= $fmtBrl($res['faturamento_bruto'] ?? 0) ?> · <?= (int) ($res['qtd_docs'] ?? 0) ?> docs</span>
        </div>
        <div class="lc-kpi-card is-custo">
            <span class="lc-kpi-label">Custo Total</span>
            <strong class="lc-kpi-value"><?= $fmtBrl($res['custo_total'] ?? 0) ?></strong>
            <span class="lc-kpi-sub"><?= $fmtPct($res['custo_pct'] ?? 0) ?> sobre faturamento líquido</span>
        </div>
        <div class="lc-kpi-card is-lucro">
            <span class="lc-kpi-label">Lucro dos Itens</span>
            <strong class="lc-kpi-value"><?= $fmtBrl($res['lucro_itens'] ?? 0) ?></strong>
            <span class="lc-kpi-sub">Margem: <?= $fmtPct($res['margem_itens_pct'] ?? 0) ?> · <?= (int) ($res['qtd_itens'] ?? 0) ?> itens</span>
        </div>
        <div class="lc-kpi-card is-desc">
            <span class="lc-kpi-label">Descontos Concedidos</span>
            <strong class="lc-kpi-value"><?= $fmtBrl($res['descontos_total'] ?? 0) ?></strong>
            <span class="lc-kpi-sub"><?= $fmtPct($res['desconto_pct'] ?? 0) ?> sobre valor bruto</span>
        </div>
        <div class="lc-kpi-card is-avaria">
            <span class="lc-kpi-label">Perdas por Avaria</span>
            <strong class="lc-kpi-value"><?= $fmtBrl($res['avarias_total'] ?? 0) ?></strong>
            <span class="lc-kpi-sub"><?= ((int) ($res['avarias_qtd'] ?? 0) === 1) ? '1 ocorrência no período' : ((int) ($res['avarias_qtd'] ?? 0) . ' ocorrências no período') ?></span>
        </div>
        <div class="lc-kpi-card is-comissao">
            <span class="lc-kpi-label">Comissão Devida</span>
            <strong class="lc-kpi-value"><?= $fmtBrl($res['comissao_total'] ?? 0) ?></strong>
            <span class="lc-kpi-sub"><?= $abaterLucroRel ? 'Lucro líq. loja: ' : 'Lucro loja sem abatimento: ' ?><?= $fmtBrl($res['lucro_liquido_loja'] ?? 0) ?> · <?= $fmtPct($res['margem_final_pct'] ?? 0) ?></span>
        </div>
    </div>

    <div class="lc-tabs-card">
        <div class="lc-tabs-head">
            <div class="lc-pills-track js-drag-track" role="tablist" aria-label="Visões do relatório">
                <button type="button" class="lc-pill js-lc-tab is-active" data-tab="vendedores">
                    <i class="bx bx-user-check"></i> Resumo por Vendedor <span class="lc-pill-count"><?= count($porVendedor) ?></span>
                </button>
                <button type="button" class="lc-pill js-lc-tab" data-tab="itens">
                    <i class="bx bx-list-ul"></i> Itens Detalhados <span class="lc-pill-count"><?= count($itens) ?></span>
                </button>
                <button type="button" class="lc-pill js-lc-tab" data-tab="avarias">
                    <i class="bx bx-error-circle"></i> Avarias <span class="lc-pill-count"><?= count($avarias) ?></span>
                </button>
            </div>
        </div>

        <!-- ABA 1: RESUMO POR VENDEDOR -->
        <div class="lc-tab-pane is-active" data-lc-pane="vendedores">
            <div class="lc-desktop-view table-responsive">
                <table class="table table-bordered table-custom" style="margin-bottom:0;">
                    <thead>
                        <tr>
                            <th>Vendedor</th>
                            <th>Regra</th>
                            <th>Docs</th>
                            <th>Itens</th>
                            <th>Faturamento Líq.</th>
                            <th>Custo</th>
                            <th>Lucro Itens</th>
                            <th>Margem</th>
                            <th>Descontos</th>
                            <th>Avarias</th>
                            <th>Comissão Devida</th>
                            <th>Lucro Líq.</th>
                            <?php if ($metasAtivoRel) : ?><th>Meta</th><?php endif; ?>
                            <?php if ($lancarFinAtivoRel) : ?><th>Financeiro</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $colspanVend = 12 + ($metasAtivoRel ? 1 : 0) + ($lancarFinAtivoRel ? 1 : 0);
                        ?>
                        <?php if (empty($porVendedor)) : ?>
                            <tr><td colspan="<?= $colspanVend ?>" style="text-align:center; padding:24px;">Nenhum movimento encontrado para os filtros selecionados.</td></tr>
                        <?php else : ?>
                            <?php foreach ($porVendedor as $pv) : ?>
                                <?php
                                $metaVal = (float) ($pv['meta_valor'] ?? 0);
                                $metaPct = (float) ($pv['meta_pct'] ?? 0);
                                $metaFillW = min(100.0, max(0.0, $metaPct));
                                $lancIdFin = (int) ($pv['lancamento_financeiro_id'] ?? 0);
                                $canLaunchFin = ((int) $pv['vendedor_id'] > 0 && (float) $pv['comissao_devida'] > 0.004);
                                ?>
                                <tr>
                                    <td><strong><?= $esc($pv['nome']) ?></strong></td>
                                    <td><?= $esc($pv['regra']) ?></td>
                                    <td><?= (int) $pv['qtd_docs'] ?></td>
                                    <td><?= (int) $pv['qtd_itens'] ?></td>
                                    <td><?= $fmtBrl($pv['faturamento_liquido']) ?></td>
                                    <td><?= $fmtBrl($pv['custo_total']) ?></td>
                                    <td class="<?= $pv['lucro_itens'] >= 0 ? 'lc-pos' : 'lc-neg' ?>"><?= $fmtBrl($pv['lucro_itens']) ?></td>
                                    <td><?= $fmtPct($pv['margem_pct']) ?></td>
                                    <td class="lc-warn"><?= $fmtBrl($pv['descontos']) ?></td>
                                    <td class="<?= $pv['avarias_total'] > 0 ? 'lc-neg' : '' ?>"><?= $fmtBrl($pv['avarias_total']) ?></td>
                                    <td class="lc-pos">
                                        <?= $fmtBrl($pv['comissao_devida']) ?>
                                        <?php if ($pv['abatimento_avarias'] > 0.004) : ?>
                                            <br><small style="color:var(--lc-muted);">Abatido: <?= $fmtBrl($pv['abatimento_avarias']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="<?= ((float) ($pv['lucro_liquido_loja'] ?? 0)) >= 0 ? 'lc-pos' : 'lc-neg' ?>"><?= $fmtBrl($pv['lucro_liquido_loja'] ?? 0) ?></td>
                                    <?php if ($metasAtivoRel) : ?>
                                        <td>
                                            <?php if ($metaVal > 0.004) : ?>
                                                <div class="lc-meta-wrap">
                                                    <small style="font-weight:700;"><?= $fmtPct($metaPct) ?> · <?= $fmtBrl($pv['meta_realizado'] ?? 0) ?> / <?= $fmtBrl($metaVal) ?></small>
                                                    <div class="lc-meta-bar"><div class="lc-meta-fill<?= $metaPct >= 100 ? ' is-ok' : '' ?>" style="width:<?= number_format($metaFillW, 1, '.', '') ?>%;"></div></div>
                                                </div>
                                            <?php else : ?>
                                                <span style="opacity:.5;">—</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                    <?php if ($lancarFinAtivoRel) : ?>
                                        <td class="js-fin-cell-<?= (int) $pv['vendedor_id'] ?>">
                                            <?php if ($lancIdFin > 0) : ?>
                                                <a href="<?= site_url('financeiro/lancamentos?periodo=todos&tipo=despesa') ?>" class="lc-fin-btn is-lancado" title="Ver despesa no Financeiro"><i class="bx bx-check-circle"></i> Lançado #<?= $lancIdFin ?></a>
                                            <?php elseif ($canLaunchFin) : ?>
                                                <button type="button" class="lc-fin-btn js-open-lancar-comissao" data-vendedor-id="<?= (int) $pv['vendedor_id'] ?>" data-vendedor-nome="<?= $esc($pv['nome']) ?>" data-valor="<?= $esc($fmtBrl($pv['comissao_devida'])) ?>"><i class="bx bx-wallet"></i> Lançar</button>
                                            <?php else : ?>
                                                <button type="button" class="lc-fin-btn is-disabled-action" disabled aria-disabled="true" title="Sem comissão devida para lançar"><i class="bx bx-wallet"></i> Lançar</button>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="lc-mobile-view">
                <div class="lc-mgrid">
                    <?php if (empty($porVendedor)) : ?>
                        <div class="lc-empty">Nenhum movimento encontrado para os filtros selecionados.</div>
                    <?php else : ?>
                        <?php foreach ($porVendedor as $pv) : ?>
                            <div class="lc-mcard">
                                <div class="lc-mcard-head">
                                    <span class="lc-mcard-title"><?= $esc($pv['nome']) ?></span>
                                    <span class="lc-badge-tipo is-serv"><?= $esc($pv['regra']) ?></span>
                                </div>
                                <div class="lc-mcard-meta">
                                    <div class="lc-mcard-box">
                                        <span class="lc-mcard-lbl">Faturamento Líq.</span>
                                        <span class="lc-mcard-val"><?= $fmtBrl($pv['faturamento_liquido']) ?></span>
                                    </div>
                                    <div class="lc-mcard-box">
                                        <span class="lc-mcard-lbl">Custo</span>
                                        <span class="lc-mcard-val"><?= $fmtBrl($pv['custo_total']) ?></span>
                                    </div>
                                    <div class="lc-mcard-box">
                                        <span class="lc-mcard-lbl">Lucro / Margem</span>
                                        <span class="lc-mcard-val <?= $pv['lucro_itens'] >= 0 ? 'lc-pos' : 'lc-neg' ?>"><?= $fmtBrl($pv['lucro_itens']) ?> · <?= $fmtPct($pv['margem_pct']) ?></span>
                                    </div>
                                    <div class="lc-mcard-box">
                                        <span class="lc-mcard-lbl">Descontos / Avarias</span>
                                        <span class="lc-mcard-val"><?= $fmtBrl($pv['descontos']) ?> / <?= $fmtBrl($pv['avarias_total']) ?></span>
                                    </div>
                                    <div class="lc-mcard-box">
                                        <span class="lc-mcard-lbl">Comissão Devida</span>
                                        <span class="lc-mcard-val lc-pos"><?= $fmtBrl($pv['comissao_devida']) ?></span>
                                    </div>
                                    <div class="lc-mcard-box">
                                        <span class="lc-mcard-lbl">Lucro Líq.</span>
                                        <span class="lc-mcard-val <?= ((float) ($pv['lucro_liquido_loja'] ?? 0)) >= 0 ? 'lc-pos' : 'lc-neg' ?>"><?= $fmtBrl($pv['lucro_liquido_loja'] ?? 0) ?></span>
                                    </div>
                                    <?php if ($metasAtivoRel && (float) ($pv['meta_valor'] ?? 0) > 0.004) : ?>
                                        <?php
                                        $mPctCard = (float) ($pv['meta_pct'] ?? 0);
                                        $mFillCard = min(100.0, max(0.0, $mPctCard));
                                        ?>
                                        <div class="lc-mcard-box is-full">
                                            <span class="lc-mcard-lbl">Meta · <?= $fmtPct($mPctCard) ?></span>
                                            <span class="lc-mcard-val"><?= $fmtBrl($pv['meta_realizado'] ?? 0) ?> / <?= $fmtBrl($pv['meta_valor'] ?? 0) ?></span>
                                            <div class="lc-meta-bar" style="margin-top:4px;"><div class="lc-meta-fill<?= $mPctCard >= 100 ? ' is-ok' : '' ?>" style="width:<?= number_format($mFillCard, 1, '.', '') ?>%;"></div></div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($lancarFinAtivoRel) : ?>
                                        <?php
                                        $lIdCard = (int) ($pv['lancamento_financeiro_id'] ?? 0);
                                        $canCard = ((int) $pv['vendedor_id'] > 0 && (float) $pv['comissao_devida'] > 0.004);
                                        ?>
                                        <div class="lc-mcard-box is-full js-fin-cell-<?= (int) $pv['vendedor_id'] ?>" style="display:flex; justify-content:center;">
                                            <?php if ($lIdCard > 0) : ?>
                                                <a href="<?= site_url('financeiro/lancamentos?periodo=todos&tipo=despesa') ?>" class="lc-fin-btn is-lancado" style="width:100%;"><i class="bx bx-check-circle"></i> Lançado #<?= $lIdCard ?></a>
                                            <?php elseif ($canCard) : ?>
                                                <button type="button" class="lc-fin-btn js-open-lancar-comissao" style="width:100%;" data-vendedor-id="<?= (int) $pv['vendedor_id'] ?>" data-vendedor-nome="<?= $esc($pv['nome']) ?>" data-valor="<?= $esc($fmtBrl($pv['comissao_devida'])) ?>"><i class="bx bx-wallet"></i> Lançar Despesa</button>
                                            <?php else : ?>
                                                <button type="button" class="lc-fin-btn is-disabled-action" style="width:100%;" disabled aria-disabled="true" title="Sem comissão devida para lançar"><i class="bx bx-wallet"></i> Lançar Despesa</button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ABA 2: ITENS DETALHADOS -->
        <div class="lc-tab-pane" data-lc-pane="itens">
            <div class="lc-desktop-view table-responsive">
                <table class="table table-bordered table-custom" style="margin-bottom:0;">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Doc.</th>
                            <th>Vendedor</th>
                            <th>Tipo</th>
                            <th>Item</th>
                            <th>Qtd</th>
                            <th>Líquido</th>
                            <th>Desconto</th>
                            <th>Custo</th>
                            <th>Lucro</th>
                            <th>Margem</th>
                            <th>Comissão</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($itens)) : ?>
                            <tr><td colspan="12" style="text-align:center; padding:24px;">Nenhum item encontrado para os filtros selecionados.</td></tr>
                        <?php else : ?>
                            <?php foreach ($itens as $it) : ?>
                                <tr>
                                    <td><?= $it['data'] !== '' ? date('d/m/Y', strtotime($it['data'])) : '—' ?></td>
                                    <td><a href="<?= $esc($it['doc_url']) ?>" class="lc-doc-link"><?= $esc($it['doc_label']) ?></a></td>
                                    <td><?= $esc($it['vendedor_nome']) ?></td>
                                    <td><span class="lc-badge-tipo <?= $it['tipo_item'] === 'servico' ? 'is-serv' : 'is-prod' ?>"><?= $it['tipo_item'] === 'servico' ? 'Serviço' : 'Produto' ?></span></td>
                                    <td style="white-space:normal; min-width:170px;"><strong><?= $esc($it['item']) ?></strong><br><small style="color:var(--lc-muted);"><?= $esc($it['cliente']) ?></small></td>
                                    <td><?= $fmtQtd($it['quantidade']) ?></td>
                                    <td><?= $fmtBrl($it['liquido']) ?></td>
                                    <td class="lc-warn"><?= $it['desconto'] > 0 ? $fmtBrl($it['desconto']) : '—' ?></td>
                                    <td><?= $fmtBrl($it['custo']) ?><br><small style="color:var(--lc-muted);"><?= $fmtPct($it['custo_pct']) ?></small></td>
                                    <td class="<?= $it['lucro'] >= 0 ? 'lc-pos' : 'lc-neg' ?>"><?= $fmtBrl($it['lucro']) ?></td>
                                    <td><?= $fmtPct($it['margem_pct']) ?></td>
                                    <td class="lc-pos">
                                        <?= $fmtBrl($it['comissao']) ?>
                                        <?php if (! empty($it['regra_personalizada']) || ! empty($it['comissao_obs'])) : ?>
                                            <br><span class="lc-obs-chip" title="<?= $esc($it['comissao_obs'] ?? 'Regra ajustada') ?>"><i class="bx bx-info-circle"></i> <?= ! empty($it['regra_personalizada']) ? 'Ajustada' : 'Obs.' ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="lc-mobile-view">
                <div class="lc-mgrid">
                    <?php if (empty($itens)) : ?>
                        <div class="lc-empty">Nenhum item encontrado para os filtros selecionados.</div>
                    <?php else : ?>
                        <?php foreach ($itens as $it) : ?>
                            <div class="lc-mcard">
                                <div class="lc-mcard-head">
                                    <a href="<?= $esc($it['doc_url']) ?>" class="lc-doc-link"><?= $esc($it['doc_label']) ?></a>
                                    <span class="lc-badge-tipo <?= $it['tipo_item'] === 'servico' ? 'is-serv' : 'is-prod' ?>"><?= $it['tipo_item'] === 'servico' ? 'Serviço' : 'Produto' ?></span>
                                </div>
                                <div class="lc-mcard-title"><?= $esc($it['item']) ?></div>
                                <div class="lc-mcard-meta">
                                    <div class="lc-mcard-box">
                                        <span class="lc-mcard-lbl">Data / Qtd</span>
                                        <span class="lc-mcard-val"><?= $it['data'] !== '' ? date('d/m/Y', strtotime($it['data'])) : '—' ?> · <?= $fmtQtd($it['quantidade']) ?></span>
                                    </div>
                                    <div class="lc-mcard-box">
                                        <span class="lc-mcard-lbl">Vendedor</span>
                                        <span class="lc-mcard-val"><?= $esc($it['vendedor_nome']) ?></span>
                                    </div>
                                    <div class="lc-mcard-box">
                                        <span class="lc-mcard-lbl">Líquido / Desc.</span>
                                        <span class="lc-mcard-val"><?= $fmtBrl($it['liquido']) ?> / <?= $fmtBrl($it['desconto']) ?></span>
                                    </div>
                                    <div class="lc-mcard-box">
                                        <span class="lc-mcard-lbl">Custo</span>
                                        <span class="lc-mcard-val"><?= $fmtBrl($it['custo']) ?> · <?= $fmtPct($it['custo_pct']) ?></span>
                                    </div>
                                    <div class="lc-mcard-box">
                                        <span class="lc-mcard-lbl">Lucro / Margem</span>
                                        <span class="lc-mcard-val <?= $it['lucro'] >= 0 ? 'lc-pos' : 'lc-neg' ?>"><?= $fmtBrl($it['lucro']) ?> · <?= $fmtPct($it['margem_pct']) ?></span>
                                    </div>
                                    <div class="lc-mcard-box">
                                        <span class="lc-mcard-lbl">Comissão</span>
                                        <span class="lc-mcard-val lc-pos"><?= $fmtBrl($it['comissao']) ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ABA 3: AVARIAS -->
        <div class="lc-tab-pane" data-lc-pane="avarias">
            <div class="lc-desktop-view table-responsive">
                <table class="table table-bordered table-custom" style="margin-bottom:0;">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Doc.</th>
                            <th>Vendedor</th>
                            <th>Produto</th>
                            <th>Qtd</th>
                            <th>Motivo</th>
                            <th>Custo Perda</th>
                            <th>Observação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($avarias)) : ?>
                            <tr><td colspan="8" style="text-align:center; padding:24px;">Nenhuma avaria registrada no período.</td></tr>
                        <?php else : ?>
                            <?php foreach ($avarias as $av) : ?>
                                <tr>
                                    <td><?= $av['data'] !== '' ? date('d/m/Y', strtotime($av['data'])) : '—' ?></td>
                                    <td>
                                        <?php if ($av['doc_url'] !== '') : ?>
                                            <a href="<?= $esc($av['doc_url']) ?>" class="lc-doc-link"><?= $esc($av['doc_label']) ?></a>
                                        <?php else : ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $esc($av['vendedor_nome']) ?></td>
                                    <td><strong><?= $esc($av['produto']) ?></strong></td>
                                    <td><?= $fmtQtd($av['quantidade']) ?></td>
                                    <td><span class="lc-badge-tipo is-av"><?= $esc(ucfirst($av['motivo'])) ?></span></td>
                                    <td class="lc-neg"><?= $fmtBrl($av['custo_total']) ?></td>
                                    <td style="white-space:normal;"><?= $esc($av['observacao'] ?: '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="lc-mobile-view">
                <div class="lc-mgrid">
                    <?php if (empty($avarias)) : ?>
                        <div class="lc-empty">Nenhuma avaria registrada no período.</div>
                    <?php else : ?>
                        <?php foreach ($avarias as $av) : ?>
                            <div class="lc-mcard">
                                <div class="lc-mcard-head">
                                    <?php if ($av['doc_url'] !== '') : ?>
                                        <a href="<?= $esc($av['doc_url']) ?>" class="lc-doc-link"><?= $esc($av['doc_label']) ?></a>
                                    <?php else : ?>
                                        <span>—</span>
                                    <?php endif; ?>
                                    <span class="lc-badge-tipo is-av"><?= $esc(ucfirst($av['motivo'])) ?></span>
                                </div>
                                <div class="lc-mcard-title"><?= $esc($av['produto']) ?></div>
                                <div class="lc-mcard-meta">
                                    <div class="lc-mcard-box">
                                        <span class="lc-mcard-lbl">Data / Qtd</span>
                                        <span class="lc-mcard-val"><?= $av['data'] !== '' ? date('d/m/Y', strtotime($av['data'])) : '—' ?> · <?= $fmtQtd($av['quantidade']) ?></span>
                                    </div>
                                    <div class="lc-mcard-box">
                                        <span class="lc-mcard-lbl">Perda</span>
                                        <span class="lc-mcard-val lc-neg"><?= $fmtBrl($av['custo_total']) ?></span>
                                    </div>
                                    <div class="lc-mcard-box is-full">
                                        <span class="lc-mcard-lbl">Vendedor</span>
                                        <span class="lc-mcard-val"><?= $esc($av['vendedor_nome']) ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($lancarFinAtivoRel) : ?>
<div id="modal-lancar-comissao" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="modalLancarComTitle" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h5 id="modalLancarComTitle" style="margin:0; font-size:15px;"><i class="bx bx-wallet"></i> Lançar Comissão no Financeiro</h5>
    </div>
    <form id="formLancarComissao">
        <input type="hidden" name="vendedor_id" id="lcModalVendId" value="">
        <input type="hidden" name="dataInicial" value="<?= $esc($dataInicial) ?>">
        <input type="hidden" name="dataFinal" value="<?= $esc($dataFinal) ?>">
        <input type="hidden" name="origem" value="<?= $esc($origemFiltro) ?>">
        <input type="hidden" name="tipo_item" value="<?= $esc($tipoItemFiltro) ?>">
        <input type="hidden" name="situacao" value="<?= $esc($situacaoFiltro) ?>">
        <div class="modal-body">
            <div style="font-size:13px; line-height:1.45;">
                Vendedor: <strong id="lcModalVendNome">—</strong><br>
                Comissão devida: <strong id="lcModalVendValor" style="color:#16a34a;">R$ 0,00</strong>
            </div>
            <div class="lc-modal-field">
                <label for="lcModalVenc">Data de Vencimento</label>
                <input type="date" id="lcModalVenc" name="data_vencimento" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="lc-modal-field">
                <label for="lcModalForma">Forma de Pagamento</label>
                <select id="lcModalForma" name="forma_pgto">
                    <option value="PIX">PIX</option>
                    <option value="Dinheiro">Dinheiro</option>
                    <option value="Transferência">Transferência</option>
                    <option value="Cartão Débito">Cartão Débito</option>
                    <option value="Cartão Crédito">Cartão Crédito</option>
                </select>
            </div>
            <label style="display:inline-flex; align-items:center; gap:7px; font-size:12.5px; font-weight:600; margin:0; cursor:pointer;">
                <input type="checkbox" name="baixado" id="lcModalBaixado" value="1" style="margin:0;">
                <span>Marcar despesa como paga</span>
            </label>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-success" id="lcModalSubmitBtn">
                <span class="button__icon"><i class="bx bx-check"></i></span>
                <span class="button__text2">Confirmar Despesa</span>
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<script type="text/javascript">
$(document).ready(function () {
    // Arraste horizontal nas trilhas de pílulas (§2.10)
    document.querySelectorAll('.js-drag-track').forEach(function (track) {
        var down = false, startX = 0, startScroll = 0, moved = false;
        track.addEventListener('mousedown', function (e) {
            down = true; moved = false;
            startX = e.pageX - track.offsetLeft;
            startScroll = track.scrollLeft;
            track.classList.add('is-dragging');
        });
        window.addEventListener('mouseup', function () {
            down = false;
            track.classList.remove('is-dragging');
        });
        track.addEventListener('mousemove', function (e) {
            if (!down) return;
            var x = e.pageX - track.offsetLeft;
            if (Math.abs(x - startX) > 4) {
                moved = true;
                track.scrollLeft = startScroll - (x - startX);
            }
        });
        track.addEventListener('click', function (e) {
            if (moved) {
                e.preventDefault();
                e.stopPropagation();
                moved = false;
            }
        }, true);
    });

    function isoLocal(d) {
        var y = d.getFullYear();
        var m = String(d.getMonth() + 1).padStart(2, '0');
        var day = String(d.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + day;
    }

    $('.js-lc-periodo').on('click', function () {
        var p = $(this).data('periodo');
        if (p === 'personalizado') {
            $('#lcPeriodoInput').val('personalizado');
            $('.js-lc-periodo').removeClass('is-active');
            $(this).addClass('is-active');
            $('#lcDataInicial').focus();
            return;
        }
        var hoje = new Date();
        var ini = new Date(hoje.getTime());
        var fim = new Date(hoje.getTime());
        if (p === 'ontem') {
            ini.setDate(hoje.getDate() - 1);
            fim.setDate(hoje.getDate() - 1);
        } else if (p === '7dias') {
            ini.setDate(hoje.getDate() - 6);
        } else if (p === 'mes') {
            ini = new Date(hoje.getFullYear(), hoje.getMonth(), 1);
        } else if (p === 'mes_anterior') {
            ini = new Date(hoje.getFullYear(), hoje.getMonth() - 1, 1);
            fim = new Date(hoje.getFullYear(), hoje.getMonth(), 0);
        }
        $('#lcPeriodoInput').val(p);
        $('#lcDataInicial').val(isoLocal(ini));
        $('#lcDataFinal').val(isoLocal(fim));
        $('#formLucroComissoes')[0].submit();
    });

    $('#lcDataInicial, #lcDataFinal').on('change', function () {
        $('#lcPeriodoInput').val('personalizado');
        $('.js-lc-periodo').removeClass('is-active');
        $('.js-lc-periodo[data-periodo="personalizado"]').addClass('is-active');
    });

    $('.js-lc-tab').on('click', function () {
        var tab = $(this).data('tab');
        $('.js-lc-tab').removeClass('is-active');
        $(this).addClass('is-active');
        if (this.scrollIntoView) {
            this.scrollIntoView({ inline: 'nearest', block: 'nearest' });
        }
        $('.lc-tab-pane').removeClass('is-active');
        $('.lc-tab-pane[data-lc-pane="' + tab + '"]').addClass('is-active');
    });

    var activePill = document.querySelector('.js-lc-periodo.is-active');
    if (activePill && activePill.scrollIntoView) {
        activePill.scrollIntoView({ inline: 'nearest', block: 'nearest' });
    }

    var $modalFin = $('#modal-lancar-comissao');
    if ($modalFin.length) {
        if ($modalFin.parent()[0] !== document.body) {
            $modalFin.appendTo(document.body);
        }
        $modalFin.on('shown', function () {
            $('html, body').addClass('lc-modal-open');
        }).on('hidden', function () {
            $('html, body').removeClass('lc-modal-open');
        });
        $(document).on('click', '.js-open-lancar-comissao', function () {
            $('#lcModalVendId').val($(this).attr('data-vendedor-id') || '');
            $('#lcModalVendNome').text($(this).attr('data-vendedor-nome') || '—');
            $('#lcModalVendValor').text($(this).attr('data-valor') || 'R$ 0,00');
            $modalFin.modal('show');
        });
        $('#formLancarComissao').on('submit', function (e) {
            e.preventDefault();
            var $btn = $('#lcModalSubmitBtn');
            var vendId = $('#lcModalVendId').val();
            $btn.prop('disabled', true);
            $.ajax({
                type: 'POST',
                url: '<?= site_url('relatorios/lancarComissaoFinanceiro') ?>',
                data: $(this).serialize(),
                dataType: 'json'
            }).done(function (res) {
                $btn.prop('disabled', false);
                if (res && res.csrf_token && typeof window.setCsrfTokenInAllForms === 'function') {
                    window.setCsrfTokenInAllForms(res.csrf_token);
                }
                if (res && res.result) {
                    $modalFin.modal('hide');
                    $('.modal-backdrop').remove();
                    $('html, body').removeClass('lc-modal-open modal-open');
                    var linkHtml = '<a href="' + res.financeiro_url + '" class="lc-fin-btn is-lancado"><i class="bx bx-check-circle"></i> Lançado #' + res.lancamento_id + '</a>';
                    $('.js-fin-cell-' + vendId).html(linkHtml);
                    if (typeof window.showMaposToast === 'function') {
                        window.showMaposToast(res.message || 'Comissão lançada no Financeiro!', 'success', 2600);
                    } else if (window.Swal) {
                        Swal.fire({ type: 'success', title: 'Lançado!', text: res.message });
                    } else if (window.swal) {
                        swal('Lançado!', res.message || 'Comissão lançada no Financeiro!', 'success');
                    }
                } else {
                    var msgWarn = (res && res.message) || 'Não foi possível lançar a despesa.';
                    if (window.Swal) {
                        Swal.fire({ type: 'warning', title: 'Atenção', text: msgWarn });
                    } else if (window.swal) {
                        swal('Atenção', msgWarn, 'warning');
                    } else if (typeof window.showMaposToast === 'function') {
                        window.showMaposToast(msgWarn, 'warning', 3200);
                    }
                }
            }).fail(function (xhr) {
                $btn.prop('disabled', false);
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro ao lançar despesa no Financeiro.';
                if (window.Swal) {
                    Swal.fire({ type: 'error', title: 'Atenção', text: msg });
                } else if (window.swal) {
                    swal('Atenção', msg, 'error');
                } else if (typeof window.showMaposToast === 'function') {
                    window.showMaposToast(msg, 'error', 3400);
                }
            });
        });
    }
});
</script>
