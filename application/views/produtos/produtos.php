<?php
include_once APPPATH . 'views/produtos/partials/menu_acoes_helper.php';
$permsProd = [
    'vProduto' => $this->permission->checkPermission($this->session->userdata('permissao'), 'vProduto'),
    'aProduto' => $this->permission->checkPermission($this->session->userdata('permissao'), 'aProduto'),
    'eProduto' => $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto'),
    'dProduto' => $this->permission->checkPermission($this->session->userdata('permissao'), 'dProduto'),
];
$isDarkProdList = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$colunasConfigProd = [
    'cod' => 'Código',
    'barra' => 'Código de Barras',
    'categoria' => 'Categoria',
    'unidade' => 'Unidade',
    'estoque' => 'Estoque',
    'estoque_minimo' => 'Estoque Mínimo',
    'custo' => 'Preço de Custo',
    'venda' => 'Preço de Venda',
    'lucro' => 'Lucro',
];
$colunasPadraoProd = Produtos_model::getColunasPadraoLista();
$ordemColunasPadraoProd = Produtos_model::getOrdemColunasPadraoLista();
$colunasTodosLabelsProd = array_merge(['nome' => 'Nome'], $colunasConfigProd);
$listaPrefs = isset($lista_prefs) && is_array($lista_prefs)
    ? $lista_prefs
    : [
        'card_com_foto' => 1,
        'card_com_foto_mobile' => 1,
        'card_com_foto_desktop' => 0,
        'modo_exibicao' => 'tabela',
        'colunas' => $colunasPadraoProd,
        'ordem_colunas' => $ordemColunasPadraoProd,
    ];
$cardComFotoMobileInit = ! isset($listaPrefs['card_com_foto_mobile'])
    ? (! isset($listaPrefs['card_com_foto']) || (int) $listaPrefs['card_com_foto'] === 1)
    : ((int) $listaPrefs['card_com_foto_mobile'] === 1);
$cardComFotoDesktopInit = isset($listaPrefs['card_com_foto_desktop']) && (int) $listaPrefs['card_com_foto_desktop'] === 1;
$modoExibicaoInit = (($listaPrefs['modo_exibicao'] ?? 'tabela') === 'cards') ? 'cards' : 'tabela';
if ($cardComFotoDesktopInit) {
    $modoExibicaoInit = 'cards';
}
$colunasVisiveisInit = isset($listaPrefs['colunas']) && is_array($listaPrefs['colunas'])
    ? Produtos_model::normalizarColunasLista($listaPrefs['colunas'])
    : $colunasPadraoProd;
$ordemColunasInit = isset($listaPrefs['ordem_colunas']) && is_array($listaPrefs['ordem_colunas'])
    ? Produtos_model::normalizarOrdemColunasLista($listaPrefs['ordem_colunas'])
    : $ordemColunasPadraoProd;
$metricasCardKeys = ['venda', 'custo', 'lucro', 'estoque', 'estoque_minimo', 'categoria', 'unidade', 'barra'];
$temAlgumaMetricaCardInit = count(array_intersect($colunasVisiveisInit, $metricasCardKeys)) > 0;

$rootClassesProd = ['new122', 'prod-list-root'];
if ($isDarkProdList) {
    $rootClassesProd[] = 'is-dark';
}
if ($cardComFotoDesktopInit) {
    $rootClassesProd[] = 'has-card-photo';
}
if ($modoExibicaoInit === 'cards') {
    $rootClassesProd[] = 'mode-cards';
}
foreach (array_keys($colunasConfigProd) as $colCfgKey) {
    if (! in_array($colCfgKey, $colunasVisiveisInit, true)) {
        $rootClassesProd[] = 'prod-hide-col-' . $colCfgKey;
    }
}
if (! $temAlgumaMetricaCardInit) {
    $rootClassesProd[] = 'prod-hide-all-metrics';
}

if (! function_exists('mapos_prod_format_lucro_html')) {
    function mapos_prod_format_lucro_html(float $compra, float $venda): string
    {
        if ($compra <= 0) {
            return '<span class="prod-lucro-pill is-zero">&mdash;</span>';
        }
        $diff = $venda - $compra;
        $pct = round(($diff / $compra) * 100, 1);
        $cls = $pct > 0.04 ? 'is-pos' : ($pct < -0.04 ? 'is-neg' : 'is-zero');
        $pctFmt = (abs($pct - round($pct)) < 0.05)
            ? (string) round($pct)
            : str_replace('.', ',', number_format($pct, 1, '.', ''));

        return '<span class="prod-lucro-pill ' . $cls . '">' . htmlspecialchars($pctFmt . '%', ENT_QUOTES, 'UTF-8') . '</span>';
    }
}
?>
<link rel="stylesheet" href="<?= base_url() ?>assets/css/table-custom.css?v=<?= @filemtime(FCPATH . 'assets/css/table-custom.css') ?: '1'; ?>">
<style>
    /* Cabeçalho da página de Produtos com controles de visualização e colunas */
    .widget-title.prod-page-head {
        display: flex !important;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        height: auto !important;
        min-height: 38px;
        margin: 0 0 8px 0 !important;
        padding: 6px 10px !important;
        box-sizing: border-box;
    }
    .prod-head-left {
        display: inline-flex;
        align-items: center;
        min-width: 0;
    }
    .widget-title.prod-page-head .prod-head-left .icon {
        float: none !important;
    }
    .widget-title.prod-page-head .prod-head-left h5 {
        float: none !important;
        padding: 0 10px !important;
        line-height: 1.3 !important;
        margin: 0 !important;
    }
    .prod-head-controls {
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-left: auto;
    }
    .prod-head-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 30px;
        padding: 0 10px;
        border-radius: 999px;
        border: 1px solid rgba(148, 163, 184, 0.42);
        background: rgba(255, 255, 255, 0.85);
        color: #1e293b;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        user-select: none;
        -webkit-user-select: none;
        transition: all 0.16s ease;
        box-sizing: border-box;
        white-space: nowrap;
        line-height: 1;
    }
    .prod-head-pill:hover {
        border-color: #0284c7;
        color: #0284c7;
    }
    .prod-head-pill.is-active {
        background: #e0f2fe;
        border-color: #38bdf8;
        color: #0369a1;
    }
    .prod-head-pill i {
        font-size: 15px;
        line-height: 1;
    }
    .prod-head-switch-track {
        position: relative;
        width: 26px;
        height: 15px;
        border-radius: 999px;
        background: #94a3b8;
        transition: background-color 0.18s ease;
        flex-shrink: 0;
    }
    .prod-head-switch-track::after {
        content: "";
        position: absolute;
        top: 2px;
        left: 2px;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        background: #ffffff;
        transition: transform 0.18s ease;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.28);
    }
    .prod-head-pill.is-active .prod-head-switch-track {
        background: #0284c7;
    }
    .prod-head-pill.is-active .prod-head-switch-track::after {
        transform: translateX(11px);
    }
    .prod-cols-count-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        height: 18px;
        padding: 0 6px;
        border-radius: 999px;
        background: rgba(148, 163, 184, 0.22);
        font-size: 11px;
        font-weight: 700;
        line-height: 1;
    }
    .prod-list-root.is-dark .prod-head-pill {
        background: rgba(30, 41, 59, 0.85);
        border-color: rgba(148, 163, 184, 0.32);
        color: #e2e8f0;
    }
    .prod-list-root.is-dark .prod-head-pill:hover {
        border-color: #38bdf8;
        color: #7dd3fc;
    }
    .prod-list-root.is-dark .prod-head-pill.is-active {
        background: rgba(14, 165, 233, 0.22);
        border-color: #38bdf8;
        color: #bae6fd;
    }
    .prod-view-mode-group {
        display: inline-flex;
        align-items: center;
        padding: 2px;
        border-radius: 999px;
        border: 1px solid rgba(148, 163, 184, 0.42);
        background: rgba(255, 255, 255, 0.85);
        box-sizing: border-box;
    }
    .prod-mode-btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        height: 24px;
        padding: 0 9px;
        border: none;
        border-radius: 999px;
        background: transparent;
        color: #475569;
        font-size: 11.5px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
        line-height: 1;
    }
    .prod-mode-btn i {
        font-size: 14px;
        line-height: 1;
    }
    .prod-mode-btn.is-active {
        background: #2D335B;
        color: #ffffff;
    }
    .prod-list-root.is-dark .prod-view-mode-group {
        background: rgba(30, 41, 59, 0.85);
        border-color: rgba(148, 163, 184, 0.32);
    }
    .prod-list-root.is-dark .prod-mode-btn {
        color: #94a3b8;
    }
    .prod-list-root.is-dark .prod-mode-btn.is-active {
        background: #0284c7;
        color: #ffffff;
    }
    @media (min-width: 961px) {
        #prodListRoot.mode-cards .prod-desktop-view {
            display: none !important;
        }
        #prodListRoot.mode-cards .prod-mobile-view {
            display: block !important;
        }
        #prodListRoot.mode-cards .pm-cards-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }
    }
    @media (min-width: 1360px) {
        #prodListRoot.mode-cards .pm-cards-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }
    @media (max-width: 960px) {
        .prod-view-mode-group {
            display: none !important;
        }
    }

    /* Popover de seleção de colunas */
    #prodColsPopover {
        display: none;
        position: fixed;
        z-index: 100025;
        width: 256px;
        max-width: calc(100vw - 16px);
        max-height: calc(100dvh - 24px);
        overflow-y: auto;
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        box-shadow: 0 16px 40px rgba(15, 23, 42, 0.24);
        padding: 10px;
        box-sizing: border-box;
    }
    #prodColsPopover.open {
        display: block;
    }
    #prodColsPopover.is-dark {
        background: #1e293b;
        color: #f1f5f9;
        border-color: rgba(148, 163, 184, 0.32);
        box-shadow: 0 18px 44px rgba(0, 0, 0, 0.45);
    }
    .prod-cols-pop-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 2px 4px 8px;
        margin-bottom: 6px;
        border-bottom: 1px solid rgba(148, 163, 184, 0.24);
        font-size: 12px;
        font-weight: 700;
    }
    .prod-cols-reset-btn {
        background: transparent;
        border: 1px solid rgba(148, 163, 184, 0.4);
        border-radius: 6px;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 600;
        color: #0284c7;
        cursor: pointer;
    }
    .prod-cols-reset-btn:hover {
        background: #0284c7;
        border-color: #0284c7;
        color: #ffffff;
    }
    #prodColsPopover.is-dark .prod-cols-reset-btn {
        color: #7dd3fc;
    }
    .prod-cols-pop-list {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .prod-cols-opt {
        position: relative;
        display: flex !important;
        align-items: center !important;
        gap: 6px;
        margin: 0 !important;
        padding: 5px 8px 5px 6px !important;
        border-radius: 8px;
        border-top: 2px solid transparent;
        border-bottom: 2px solid transparent;
        cursor: grab;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        line-height: 1.25 !important;
        transition: background 0.12s ease, opacity 0.12s ease;
        user-select: none;
        -webkit-user-select: none;
    }
    .prod-cols-opt:hover {
        background: rgba(14, 165, 233, 0.09);
    }
    .prod-cols-opt.is-dragging {
        opacity: 0.42;
        cursor: grabbing;
    }
    .prod-cols-opt.is-drop-before {
        border-top-color: #0284c7;
        background: rgba(14, 165, 233, 0.08);
    }
    .prod-cols-opt.is-drop-after {
        border-bottom-color: #0284c7;
        background: rgba(14, 165, 233, 0.08);
    }
    .prod-col-drag-handle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 22px;
        color: #94a3b8;
        font-size: 15px;
        cursor: grab;
        flex-shrink: 0;
        touch-action: none;
    }
    .prod-cols-opt:hover .prod-col-drag-handle {
        color: #0284c7;
    }
    #prodColsPopover.is-dark .prod-cols-opt:hover .prod-col-drag-handle {
        color: #7dd3fc;
    }
    .prod-cols-opt-label {
        display: flex !important;
        align-items: center !important;
        gap: 8px;
        flex: 1 1 auto;
        min-width: 0;
        margin: 0 !important;
        cursor: pointer;
        font-size: inherit !important;
        font-weight: inherit !important;
        line-height: inherit !important;
    }
    .prod-cols-opt.is-locked .prod-cols-opt-label {
        opacity: 0.65;
        cursor: default;
    }
    .prod-cols-opt input[type="checkbox"] {
        width: 15px !important;
        height: 15px !important;
        margin: 0 !important;
        flex-shrink: 0;
        cursor: pointer;
    }

    /* Estrutura uniforme da tabela de produtos */
    .table-produtos-fixed {
        width: 100%;
        min-width: 620px;
        table-layout: fixed !important;
    }
    .table-custom.table-produtos-fixed th,
    .table-custom.table-produtos-fixed td {
        white-space: nowrap !important;
        padding: 7px 6px !important;
        vertical-align: middle !important;
        box-sizing: border-box !important;
    }
    .table-custom.table-produtos-fixed th.col-nome,
    .table-custom.table-produtos-fixed td.col-nome {
        width: auto;
        min-width: 210px;
        text-align: left !important;
        padding: 7px 8px !important;
        overflow: hidden;
    }
    .table-custom.table-produtos-fixed td.col-nome {
        vertical-align: top !important;
    }
    .table-produtos-fixed th.col-cod,
    .table-produtos-fixed td.col-cod {
        width: 56px;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .table-produtos-fixed th.col-barra,
    .table-produtos-fixed td.col-barra {
        width: 96px;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .table-produtos-fixed th.col-categoria,
    .table-produtos-fixed td.col-categoria {
        width: 112px;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .table-produtos-fixed th.col-unidade,
    .table-produtos-fixed td.col-unidade {
        width: 68px;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .table-produtos-fixed th.col-estoque,
    .table-produtos-fixed td.col-estoque {
        width: 74px;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .table-produtos-fixed th.col-estoque_minimo,
    .table-produtos-fixed td.col-estoque_minimo {
        width: 82px;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .table-produtos-fixed th.col-custo,
    .table-produtos-fixed td.col-custo {
        width: 88px;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .table-produtos-fixed th.col-venda,
    .table-produtos-fixed td.col-venda {
        width: 88px;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .table-produtos-fixed th.col-lucro,
    .table-produtos-fixed td.col-lucro {
        width: 76px;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .prod-lucro-pill {
        display: inline-block;
        font-size: 11.5px;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
    }
    .prod-lucro-pill.is-pos {
        color: #15803d;
    }
    .prod-lucro-pill.is-neg {
        color: #dc2626;
    }
    .prod-lucro-pill.is-zero {
        opacity: 0.72;
    }
    .prod-list-root.is-dark .prod-lucro-pill.is-pos {
        color: #4ade80;
    }
    .prod-list-root.is-dark .prod-lucro-pill.is-neg {
        color: #f87171;
    }
    .badge-sempre-estoque {
        background: transparent;
        color: inherit;
        font-family: inherit;
        font-size: 1.5em;
        font-weight: inherit;
        padding: 0;
        border-radius: 0;
        display: inline-block;
        line-height: 1;
        vertical-align: middle;
    }
    .btn-estoque-disabled {
        opacity: 0.35 !important;
        filter: grayscale(100%);
        cursor: not-allowed !important;
    }
    .table-produtos-fixed th.col-acoes,
    .table-produtos-fixed td.col-acoes {
        width: 78px;
    }
    .table-custom.table-produtos-fixed th.col-acoes,
    .table-custom.table-produtos-fixed td.col-acoes {
        padding-right: 8px !important;
    }

    /* Ocultação reativa de colunas na tabela e campos nos cards */
    #prodListRoot.prod-hide-col-cod .col-cod,
    #prodListRoot.prod-hide-col-cod .pm-field-cod,
    #prodListRoot.prod-hide-col-barra .col-barra,
    #prodListRoot.prod-hide-col-barra .pm-field-barra,
    #prodListRoot.prod-hide-col-categoria .col-categoria,
    #prodListRoot.prod-hide-col-categoria .pm-field-categoria,
    #prodListRoot.prod-hide-col-unidade .col-unidade,
    #prodListRoot.prod-hide-col-unidade .pm-field-unidade,
    #prodListRoot.prod-hide-col-estoque .col-estoque,
    #prodListRoot.prod-hide-col-estoque .pm-field-estoque,
    #prodListRoot.prod-hide-col-estoque_minimo .col-estoque_minimo,
    #prodListRoot.prod-hide-col-estoque_minimo .pm-field-estoque_minimo,
    #prodListRoot.prod-hide-col-custo .col-custo,
    #prodListRoot.prod-hide-col-custo .pm-field-custo,
    #prodListRoot.prod-hide-col-venda .col-venda,
    #prodListRoot.prod-hide-col-venda .pm-field-venda,
    #prodListRoot.prod-hide-col-lucro .col-lucro,
    #prodListRoot.prod-hide-col-lucro .pm-field-lucro {
        display: none !important;
    }
    #prodListRoot.prod-hide-all-metrics .pm-card-metrics {
        display: none !important;
    }

    /* Bandeira de estoque mínimo + Menu 3 pontinhos vertical na coluna Ações */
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
        text-decoration: none !important;
        transition: transform 0.12s ease;
    }
    .prod-flag-badge:hover {
        transform: scale(1.08);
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
    .prod-list-root.is-dark .prod-dots-menu {
        background: #1e293b;
        border-color: rgba(148, 163, 184, 0.3);
        box-shadow: 0 14px 36px rgba(0, 0, 0, 0.48);
    }
    .prod-list-root.is-dark .prod-dots-menu .prod-dots-item:hover,
    .prod-list-root.is-dark .table-custom td .prod-dots-menu .prod-dots-item:hover {
        background: rgba(148, 163, 184, 0.16) !important;
    }
    .prod-list-root.is-dark .prod-dots-menu .prod-dots-item .prod-dots-label,
    .prod-list-root.is-dark .table-custom td .prod-dots-menu .prod-dots-item .prod-dots-label {
        color: #e2e8f0;
    }
    .produto-nome-row {
        display: flex;
        align-items: center;
        gap: 6px;
        width: 100%;
        min-width: 0;
        min-height: 28px;
    }
    .produto-nome-texto {
        display: inline-block;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        vertical-align: middle;
        flex: 0 1 auto;
        min-width: 0;
    }
    a.produto-nome-texto {
        color: inherit;
        text-decoration: none;
        cursor: pointer;
    }
    a.produto-nome-texto:hover {
        color: #0284c7;
        text-decoration: underline;
    }
    .badge-inativo {
        background-color: #ef4444;
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 10px;
        flex-shrink: 0;
        line-height: 1.4;
    }
    tr.produto-inativo-row td {
        opacity: 0.72;
    }
    .prod-var-select {
        height: 24px !important;
        min-height: 24px !important;
        line-height: 20px !important;
        padding: 0 20px 0 6px !important;
        margin: 0 !important;
        font-size: 11.5px !important;
        font-weight: 600;
        max-width: 142px;
        min-width: 82px;
        width: auto !important;
        flex: 0 0 auto;
        border-radius: 5px;
        border: 1px solid rgba(14, 165, 233, 0.45) !important;
        background-color: rgba(14, 165, 233, 0.08) !important;
        color: inherit !important;
        cursor: pointer;
        box-sizing: border-box;
    }
    .prod-var-select option {
        background: #ffffff;
        color: #0f172a;
    }
    .prod-var-select.var-pulse {
        box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.35);
        border-color: #0284c7 !important;
    }
    .prod-preco-selecionar,
    .prod-preco-var-btn,
    .prod-estoque-selecionar,
    .prod-var-pick-btn {
        background: transparent;
        border: none;
        padding: 0;
        margin: 0;
        color: #0284c7;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: underline;
        text-underline-offset: 2px;
        white-space: nowrap;
    }
    .prod-preco-var-btn {
        font-size: 12.5px;
        text-decoration: none;
    }
    .prod-preco-var-btn:hover,
    .prod-preco-selecionar:hover,
    .prod-estoque-selecionar:hover,
    .prod-var-pick-btn:hover {
        text-decoration: underline;
        color: #0369a1;
    }
    .prod-estoque-selecionar,
    .prod-var-pick-btn.is-muted {
        text-decoration: none;
        font-size: 13px;
        opacity: 0.78;
    }
    .prod-list-root.is-dark .prod-preco-selecionar,
    .prod-list-root.is-dark .prod-preco-var-btn,
    .prod-list-root.is-dark .prod-estoque-selecionar,
    .prod-list-root.is-dark .prod-var-pick-btn {
        color: #38bdf8;
    }

    /* Popup de seleção rápida de marca/variação */
    #modal-selecionar-variacao {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 100060;
        background: rgba(15, 23, 42, 0.62);
        align-items: center;
        justify-content: center;
        padding: 12px;
        box-sizing: border-box;
    }
    #modal-selecionar-variacao.open {
        display: flex;
    }
    .var-pick-dialog {
        width: 100%;
        max-width: 430px;
        max-height: 88vh;
        background: #ffffff;
        color: #0f172a;
        border-radius: 10px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.35);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        box-sizing: border-box;
    }
    .var-pick-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 16px;
        background: #1e293b;
        color: #ffffff;
    }
    .var-pick-header-title {
        font-size: 14px;
        font-weight: 700;
        line-height: 1.3;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .var-pick-close {
        background: transparent;
        border: none;
        color: #cbd5e1;
        font-size: 22px;
        line-height: 1;
        padding: 2px 6px;
        cursor: pointer;
        flex-shrink: 0;
    }
    .var-pick-close:hover {
        color: #ffffff;
    }
    .var-pick-body {
        padding: 14px 16px;
        overflow-y: auto;
        box-sizing: border-box;
    }
    .var-pick-subtitle {
        font-size: 12px;
        color: #64748b;
        margin: 0 0 10px 0;
        font-weight: 600;
    }
    .var-pick-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .var-pick-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        width: 100%;
        text-align: left;
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #f8fafc;
        color: #0f172a;
        cursor: pointer;
        box-sizing: border-box;
        transition: all 0.15s ease;
    }
    .var-pick-item:hover {
        border-color: #0284c7;
        background: #f0f9ff;
    }
    .var-pick-item.is-selected {
        border-color: #0284c7;
        background: #e0f2fe;
        box-shadow: inset 3px 0 0 #0284c7;
    }
    .var-pick-info {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 0;
    }
    .var-pick-name {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        word-break: break-word;
    }
    .var-pick-stock {
        font-size: 11.5px;
        font-weight: 600;
        color: #047857;
    }
    .var-pick-stock.is-zero {
        color: #dc2626;
    }
    .var-pick-stock.is-always {
        color: #0284c7;
    }
    .var-pick-price {
        font-size: 13.5px;
        font-weight: 700;
        color: #0284c7;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .btn-toggle-detalhe {
        background: transparent;
        border: 1px solid #d1d5db;
        border-radius: 4px;
        color: #6b7280;
        cursor: pointer;
        padding: 1px 5px;
        font-size: 11px;
        line-height: 1.2;
        vertical-align: middle;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .btn-toggle-detalhe:hover {
        background: #f3f4f6;
        color: #111827;
        border-color: #9ca3af;
    }
    .btn-toggle-detalhe.active {
        background: #eef2ff;
        color: #4f46e5;
        border-color: #a5b4fc;
    }
    .btn-toggle-detalhe i {
        transition: transform 0.2s ease;
        font-size: 14px;
    }
    .btn-toggle-detalhe.active i {
        transform: rotate(180deg);
    }
    .produto-detalhe-box {
        display: none;
        margin-top: 6px;
        padding: 6px 10px;
        background-color: #f8fafc;
        border-left: 3px solid #48C0C0;
        border-radius: 0 4px 4px 0;
        font-size: 12px;
        color: #475569;
        white-space: pre-wrap !important;
        word-break: break-word !important;
        overflow-wrap: anywhere !important;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        line-height: 1.4;
    }

    /* Chave (Switch) ao lado da busca para incluir Inativos */
    .switch-inativos-wrap {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        user-select: none;
        margin: 0 8px 0 0;
        height: 30px;
        padding: 0 8px;
        border-radius: 6px;
        background: rgba(148, 163, 184, 0.12);
        border: 1px solid rgba(148, 163, 184, 0.28);
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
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

    /* Visualização Mobile / Telas Estreitas em Cards Clean */
    .prod-mobile-view {
        display: none;
        padding: 12px;
        box-sizing: border-box;
    }
    .prod-mobile-sort-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 12px;
        padding: 8px 12px;
        border-radius: 10px;
        background: rgba(148, 163, 184, 0.1);
        border: 1px solid rgba(148, 163, 184, 0.24);
        box-sizing: border-box;
    }
    .prod-list-root.is-dark .prod-mobile-sort-bar {
        background: rgba(30, 41, 59, 0.78);
        border-color: rgba(148, 163, 184, 0.28);
        color: #e2e8f0;
    }
    .prod-mobile-sort-label {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 12px;
        font-weight: 700;
        color: #334155;
        white-space: nowrap;
    }
    .prod-list-root.is-dark .prod-mobile-sort-label {
        color: #e2e8f0;
    }
    #prodMobileSortSelect {
        flex: 1 1 auto;
        min-width: 0;
        max-width: 240px;
        height: 32px !important;
        line-height: 30px !important;
        margin: 0 !important;
        padding: 0 28px 0 10px !important;
        border-radius: 7px !important;
        font-size: 12.5px !important;
        font-weight: 600;
        box-sizing: border-box !important;
        overflow: hidden !important;
        text-overflow: ellipsis;
        white-space: nowrap;
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 9px center !important;
        background-size: 12px 12px !important;
    }
    .prod-list-root.is-dark #prodMobileSortSelect {
        background-color: #0f172a !important;
        color: #f1f5f9 !important;
        border-color: rgba(148, 163, 184, 0.35) !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
    }
    .pm-cards-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
        width: 100%;
        box-sizing: border-box;
    }
    .pm-card {
        --pm-card-bg: rgb(255, 255, 255);
        --pm-card-bg-rgb: 255, 255, 255;
        --pm-card-border: #e2e8f0;
        --pm-hero-bg: #f1f5f9;
        --pm-title: #0f172a;
        --pm-muted: #64748b;
        --pm-chip-bg: #f8fafc;
        --pm-chip-border: #e2e8f0;
        --pm-highlight-bg: rgba(14, 165, 233, 0.08);
        --pm-highlight-border: rgba(14, 165, 233, 0.25);
        position: relative;
        background: var(--pm-card-bg);
        border: 1px solid var(--pm-card-border);
        border-radius: 14px;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
        display: flex;
        flex-direction: column;
        min-width: 0;
        box-sizing: border-box;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .prod-list-root.is-dark .pm-card {
        --pm-card-bg: rgb(30, 38, 52);
        --pm-card-bg-rgb: 30, 38, 52;
        --pm-card-border: rgba(148, 163, 184, 0.22);
        --pm-hero-bg: rgb(22, 29, 41);
        --pm-title: #f1f5f9;
        --pm-muted: #94a3b8;
        --pm-chip-bg: rgba(15, 23, 42, 0.5);
        --pm-chip-border: rgba(148, 163, 184, 0.18);
        --pm-highlight-bg: rgba(56, 189, 248, 0.13);
        --pm-highlight-border: rgba(56, 189, 248, 0.34);
        box-shadow: 0 8px 22px rgba(0, 0, 0, 0.28);
    }
    .pm-card.produto-inativo-row {
        opacity: 0.78;
    }
    .pm-card.row-focus-highlight {
        border-color: #48C0C0 !important;
        box-shadow: 0 0 0 2px rgba(72, 192, 192, 0.35), 0 8px 20px rgba(15, 23, 42, 0.12) !important;
    }
    .pm-card-hero {
        position: relative;
        width: 100%;
        height: 184px;
        border-radius: 13px 13px 0 0;
        overflow: hidden;
        background: var(--pm-hero-bg);
        flex-shrink: 0;
    }
    .pm-card-hero:not(.is-no-photo) {
        cursor: zoom-in;
    }
    .pm-photo-zoom-hint {
        position: absolute;
        right: 10px;
        bottom: 36px;
        z-index: 4;
        width: 26px;
        height: 26px;
        border-radius: 999px;
        background: rgba(15, 23, 42, 0.62);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        opacity: 0.85;
        pointer-events: none;
        transition: transform 0.15s ease, opacity 0.15s ease;
    }
    .pm-card-hero:not(.is-no-photo):hover .pm-photo-zoom-hint {
        transform: scale(1.08);
        opacity: 1;
    }
    #prodPhotoLightbox {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 100070;
        background: rgba(15, 23, 42, 0.78);
        -webkit-backdrop-filter: blur(4px);
        backdrop-filter: blur(4px);
        align-items: center;
        justify-content: center;
        padding: 16px;
        box-sizing: border-box;
    }
    #prodPhotoLightbox.open {
        display: flex;
    }
    .prod-lightbox-dialog {
        width: 100%;
        max-width: 680px;
        max-height: 92dvh;
        background: #ffffff;
        color: #0f172a;
        border-radius: 14px;
        box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        box-sizing: border-box;
    }
    #prodPhotoLightbox.is-dark .prod-lightbox-dialog {
        background: #1e293b;
        color: #f1f5f9;
        border: 1px solid rgba(148, 163, 184, 0.28);
    }
    .prod-lightbox-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 16px;
        border-bottom: 1px solid rgba(148, 163, 184, 0.24);
    }
    .prod-lightbox-title {
        font-size: 14px;
        font-weight: 700;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .prod-lightbox-actions {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }
    .prod-lightbox-link {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        height: 28px;
        padding: 0 10px;
        border-radius: 999px;
        border: 1px solid rgba(148, 163, 184, 0.42);
        font-size: 12px;
        font-weight: 600;
        color: inherit !important;
        text-decoration: none !important;
    }
    .prod-lightbox-link:hover {
        border-color: #0284c7;
        color: #0284c7 !important;
    }
    .prod-lightbox-close {
        width: 30px;
        height: 30px;
        border-radius: 999px;
        border: 1px solid rgba(148, 163, 184, 0.36);
        background: rgba(148, 163, 184, 0.14);
        color: inherit;
        font-size: 20px;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .prod-lightbox-body {
        padding: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(148, 163, 184, 0.08);
        min-height: 220px;
        max-height: calc(92dvh - 64px);
        overflow: auto;
    }
    .prod-lightbox-body img {
        max-width: 100%;
        max-height: 70dvh;
        object-fit: contain;
        border-radius: 8px;
        display: block;
    }
    #prodListRoot:not(.has-card-photo) .pm-card-hero {
        display: none !important;
    }
    .pm-card-hero::before {
        content: "";
        position: absolute;
        left: 0;
        right: 0;
        top: 0;
        height: 54px;
        pointer-events: none;
        z-index: 1;
        background: linear-gradient(180deg, rgba(15, 23, 42, 0.34) 0%, rgba(15, 23, 42, 0) 100%);
    }
    .pm-card-hero::after {
        content: "";
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 76%;
        pointer-events: none;
        z-index: 2;
        background: linear-gradient(
            180deg,
            rgba(var(--pm-card-bg-rgb), 0) 0%,
            rgba(var(--pm-card-bg-rgb), 0.12) 34%,
            rgba(var(--pm-card-bg-rgb), 0.68) 72%,
            rgba(var(--pm-card-bg-rgb), 0.95) 90%,
            rgba(var(--pm-card-bg-rgb), 1) 100%
        );
    }
    .pm-card-photo {
        width: 100%;
        height: 100%;
        display: block;
        object-fit: cover;
        object-position: center 42%;
        -webkit-mask-image: linear-gradient(180deg, #000 0%, #000 32%, rgba(0, 0, 0, 0.58) 68%, transparent 100%);
        mask-image: linear-gradient(180deg, #000 0%, #000 32%, rgba(0, 0, 0, 0.58) 68%, transparent 100%);
    }
    .pm-card-hero.is-no-photo {
        height: 102px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: radial-gradient(circle at 50% 34%, rgba(72, 192, 192, 0.16), rgba(148, 163, 184, 0.08) 72%);
    }
    .pm-card-hero.is-no-photo::before {
        opacity: 0.35;
    }
    .pm-card-no-photo-icon {
        position: relative;
        z-index: 1;
        padding-bottom: 16px;
        color: var(--pm-muted);
        opacity: 0.45;
        font-size: 32px;
        line-height: 1;
    }
    .pm-card-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        box-sizing: border-box;
    }
    #prodListRoot.has-card-photo .pm-card-topbar {
        position: absolute;
        top: 10px;
        left: 10px;
        right: 10px;
        z-index: 5;
        pointer-events: none;
    }
    #prodListRoot.has-card-photo .pm-card-topbar .pm-top-badges,
    #prodListRoot.has-card-photo .pm-card-topbar .prod-acoes-row {
        pointer-events: auto;
    }
    #prodListRoot:not(.has-card-photo) .pm-card-topbar {
        position: static;
        padding: 12px 14px 0;
    }
    .pm-top-badges {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-width: 0;
        flex-wrap: wrap;
    }
    .pm-card-topbar .prod-acoes-row {
        margin-left: auto;
        min-width: 0;
    }
    .pm-id-pill {
        display: inline-flex;
        align-items: center;
        height: 24px;
        padding: 0 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        line-height: 1;
        background: rgba(15, 23, 42, 0.72);
        color: #f8fafc;
        border: 1px solid rgba(255, 255, 255, 0.2);
        -webkit-backdrop-filter: blur(6px);
        backdrop-filter: blur(6px);
    }
    #prodListRoot:not(.has-card-photo) .pm-id-pill {
        background: var(--pm-chip-bg);
        color: var(--pm-muted);
        border: 1px solid var(--pm-chip-border);
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }
    #prodListRoot.has-card-photo .pm-card-topbar .btn-prod-dots {
        background: rgba(15, 23, 42, 0.72);
        color: #ffffff;
        border-color: rgba(255, 255, 255, 0.24);
        -webkit-backdrop-filter: blur(6px);
        backdrop-filter: blur(6px);
    }
    #prodListRoot.has-card-photo .pm-card-topbar .btn-prod-dots:hover,
    #prodListRoot.has-card-photo .pm-card-topbar .btn-prod-dots.active {
        background: #2D335B;
        border-color: #ffffff;
    }
    .pm-card-body {
        position: relative;
        z-index: 3;
        padding: 10px 14px 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 0;
        flex: 1 1 auto;
    }
    #prodListRoot.has-card-photo .pm-card-body {
        margin-top: -32px;
        padding-top: 0;
    }
    .pm-card-title-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 8px;
        min-width: 0;
    }
    .pm-card-title {
        display: block !important;
        white-space: normal !important;
        overflow: visible !important;
        text-overflow: unset !important;
        word-break: break-word;
        overflow-wrap: anywhere;
        font-size: 14.5px;
        font-weight: 700;
        line-height: 1.35;
        color: var(--pm-title) !important;
        flex: 1 1 auto;
        min-width: 0;
    }
    a.pm-card-title:hover {
        color: #0284c7 !important;
    }
    .prod-list-root.is-dark a.pm-card-title:hover {
        color: #38bdf8 !important;
    }
    .pm-var-wrap {
        width: 100%;
    }
    .pm-var-select {
        width: 100% !important;
        max-width: none !important;
        height: 30px !important;
        min-height: 30px !important;
        font-size: 12px !important;
        padding: 0 24px 0 8px !important;
    }
    .pm-card-metrics {
        display: flex;
        flex-wrap: nowrap;
        gap: 8px;
        min-width: 0;
        width: 100%;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        -ms-overflow-style: none;
        scroll-snap-type: x proximity;
        cursor: grab;
        box-sizing: border-box;
    }
    .pm-card-metrics::-webkit-scrollbar {
        display: none;
    }
    .pm-card-metrics.is-dragging-strip {
        cursor: grabbing;
        user-select: none;
        -webkit-user-select: none;
        scroll-snap-type: none;
    }
    .pm-metric {
        display: flex;
        flex-direction: column;
        gap: 2px;
        flex: 1 0 auto;
        min-width: 104px;
        max-width: 190px;
        padding: 7px 9px;
        border-radius: 9px;
        background: var(--pm-chip-bg);
        border: 1px solid var(--pm-chip-border);
        scroll-snap-align: start;
        box-sizing: border-box;
    }
    .pm-metric.is-highlight {
        background: var(--pm-highlight-bg);
        border-color: var(--pm-highlight-border);
    }
    .pm-metric-label {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--pm-muted);
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .pm-metric-val {
        font-size: 12.5px;
        font-weight: 700;
        color: var(--pm-title);
        line-height: 1.3;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        min-width: 0;
    }
    .pm-metric.is-highlight .pm-metric-val {
        color: #0284c7;
        font-size: 13.5px;
    }
    .prod-list-root.is-dark .pm-metric.is-highlight .pm-metric-val {
        color: #38bdf8;
    }
    .pm-empty-state {
        grid-column: 1 / -1;
        text-align: center;
        padding: 28px 16px;
        border-radius: 12px;
        border: 1px dashed rgba(148, 163, 184, 0.45);
        font-size: 13px;
        font-weight: 600;
        opacity: 0.78;
    }
    .prod-list-root.is-dark .produto-detalhe-box {
        background-color: rgba(15, 23, 42, 0.55);
        color: #cbd5e1;
    }
    #modal-selecionar-variacao.is-dark .var-pick-dialog {
        background: #1e293b;
        color: #f1f5f9;
        border: 1px solid rgba(148, 163, 184, 0.25);
    }
    #modal-selecionar-variacao.is-dark .var-pick-subtitle {
        color: #94a3b8;
    }
    #modal-selecionar-variacao.is-dark .var-pick-item {
        background: rgba(15, 23, 42, 0.55);
        border-color: rgba(148, 163, 184, 0.26);
        color: #f1f5f9;
    }
    #modal-selecionar-variacao.is-dark .var-pick-name {
        color: #f1f5f9;
    }
    #modal-selecionar-variacao.is-dark .var-pick-item.is-selected {
        background: rgba(14, 165, 233, 0.2);
        border-color: #38bdf8;
    }

    /* Breakpoint <= 960px: alterna tabela desktop por cards responsivos */
    @media (max-width: 960px) {
        .prod-desktop-view {
            display: none !important;
        }
        .prod-mobile-view {
            display: block !important;
        }
        .prod-acoes-row {
            gap: 4px;
            min-width: 0;
        }
        .btn-prod-dots {
            width: 28px;
            height: 28px;
            font-size: 16px;
        }
        .prod-flag-badge {
            width: 24px;
            height: 24px;
            font-size: 13px;
        }
    }
    @media (max-width: 680px) {
        .prod-mobile-view {
            padding: 10px;
        }
        .pm-cards-grid {
            grid-template-columns: minmax(0, 1fr);
            max-width: 460px;
            margin: 0 auto;
            gap: 14px;
        }
        .pm-card-hero {
            height: 196px;
        }
    }
    @media (max-width: 559px) {
        .widget-title.prod-page-head {
            padding: 6px 8px !important;
        }
        .prod-head-controls {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            width: 100%;
            margin-left: 0;
            gap: 6px;
        }
        .prod-head-controls .prod-head-pill {
            width: 100%;
            min-width: 0;
            justify-content: center;
            height: 30px;
            padding: 0 8px;
            font-size: 11.5px;
        }
    }
    @media (max-width: 440px) {
        .pm-cards-grid {
            max-width: 100%;
            gap: 12px;
        }
        .pm-card-hero {
            height: 184px;
        }
    }

    /* Barra superior responsiva de ações e busca */
    .prod-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: nowrap;
        gap: 10px;
        width: 100%;
        margin: 10px 0 12px !important;
        padding: 0;
        box-sizing: border-box;
    }
    .prod-toolbar-buttons {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
        gap: 8px;
        flex-shrink: 0;
    }
    .prod-toolbar .prod-tb-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        width: auto !important;
        min-width: 0 !important;
        max-width: none !important;
        height: 32px !important;
        margin: 0 !important;
        padding: 0 !important;
        box-sizing: border-box !important;
        white-space: nowrap !important;
        flex-shrink: 0;
    }
    .prod-toolbar .prod-tb-btn .button__icon {
        height: 100% !important;
        padding: 0 8px !important;
        justify-content: center;
        flex-shrink: 0;
    }
    .prod-toolbar .prod-tb-btn .button__text2 {
        height: 100% !important;
        padding: 0 10px !important;
        white-space: nowrap !important;
    }
    .prod-toolbar .switch-inativos-wrap {
        position: static !important;
        top: auto !important;
        margin: 0 !important;
        height: 32px !important;
        padding: 0 10px !important;
        box-sizing: border-box !important;
        flex-shrink: 0;
    }
    .prod-search-group {
        display: flex;
        align-items: center;
        gap: 6px;
        flex: 1 1 350px;
        max-width: 470px;
        min-width: 270px;
        box-sizing: border-box;
    }
    .prod-search-group select#filtroCategoria {
        flex: 0 0 155px;
        width: 155px !important;
        min-width: 120px;
        height: 32px !important;
        line-height: 30px !important;
        padding: 0 26px 0 9px !important;
        margin: 0 !important;
        border-radius: 5px !important;
        font-size: 12.5px !important;
        box-sizing: border-box !important;
        overflow: hidden !important;
        text-overflow: ellipsis;
        white-space: nowrap;
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 8px center !important;
        background-size: 12px 12px !important;
    }
    .prod-search-group .prod-search-input-wrap {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        width: auto;
    }
    .prod-search-group input#pesquisa {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        width: 100% !important;
        height: 32px !important;
        line-height: 20px !important;
        padding: 5px 34px 5px 10px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
    }
    .prod-toolbar .prod-search-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex: 0 0 36px !important;
        width: 36px !important;
        min-width: 36px !important;
        max-width: 36px !important;
        height: 32px !important;
        margin: 0 !important;
        padding: 0 !important;
        box-sizing: border-box !important;
    }
    .prod-toolbar .prod-search-btn .button__icon {
        width: 100% !important;
        height: 100% !important;
        padding: 0 !important;
        justify-content: center !important;
        background: transparent !important;
    }

    /* Janelas estreitas e tablets (560px a 1360px): linha 1 botões/switch, linha 2 categoria + busca + lupa em 100% */
    @media (max-width: 1360px) {
        .prod-toolbar {
            flex-wrap: wrap;
            gap: 8px;
        }
        .prod-toolbar-buttons {
            width: 100%;
            flex-wrap: wrap;
            justify-content: flex-start;
            gap: 8px;
        }
        .prod-search-group {
            width: 100%;
            max-width: none;
            min-width: 0;
            flex: 1 1 100%;
        }
        .prod-search-group select#filtroCategoria {
            flex: 0 0 165px;
            width: 165px !important;
        }
    }

    /* Mobile (<= 559px): botões em grade 2 colunas, switch simétrico e categoria em largura total */
    @media (max-width: 559px) {
        .prod-toolbar-buttons {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 8px !important;
            width: 100% !important;
        }
        .prod-toolbar .prod-tb-btn {
            width: 100% !important;
            height: 34px !important;
        }
        .prod-toolbar .prod-tb-btn .button__text2 {
            flex: 1 1 auto !important;
            justify-content: center !important;
            padding: 0 6px !important;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .prod-toolbar .switch-inativos-wrap {
            grid-column: 1 / -1;
            width: 100% !important;
            height: 34px !important;
            justify-content: center !important;
        }
        .prod-search-group {
            flex-wrap: wrap;
            gap: 6px;
        }
        .prod-search-group select#filtroCategoria {
            flex: 1 1 100% !important;
            width: 100% !important;
            height: 34px !important;
            line-height: 32px !important;
        }
        .prod-search-group .prod-search-input-wrap {
            flex: 1 1 0 !important;
            min-width: 0 !important;
            width: auto;
        }
        .prod-search-group input#pesquisa {
            flex: 1 1 0 !important;
            min-width: 0 !important;
            height: 34px !important;
        }
        .prod-toolbar .prod-search-btn {
            flex: 0 0 38px !important;
            width: 38px !important;
            min-width: 38px !important;
            max-width: 38px !important;
            height: 34px !important;
        }
    }

    /* Popup discreto e elegante para descrição longa */
    #produto-hover-popup {
        display: none;
        position: fixed;
        z-index: 100003;
        max-width: 380px;
        background: #1e293b;
        color: #f8fafc;
        padding: 8px 12px;
        border-radius: 8px;
        font-size: 12.5px;
        line-height: 1.45;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.32);
        border: 1px solid rgba(72, 192, 192, 0.45);
        pointer-events: none;
        word-wrap: break-word;
        white-space: normal;
    }
    #produto-hover-popup .popup-detalhe {
        margin-top: 5px;
        padding-top: 5px;
        border-top: 1px solid rgba(255, 255, 255, 0.14);
        font-size: 11.5px;
        color: #cbd5e1;
        white-space: pre-wrap;
    }
    tr.row-focus-highlight > td {
        background-color: rgba(72, 192, 192, 0.18) !important;
        transition: background-color 1.2s ease;
    }
    tr.row-focus-highlight > td:first-child {
        box-shadow: inset 4px 0 0 #48C0C0;
    }

    /* Etiquetas — estilos específicos do modal de etiquetas */
    .prod-etiq-info {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 9px 12px;
        margin-bottom: 14px;
        border-radius: 6px;
        background: rgba(59, 130, 246, 0.12);
        border: 1px solid rgba(59, 130, 246, 0.3);
        font-size: 12.8px;
        line-height: 1.4;
    }
    .prod-etiq-info i {
        font-size: 18px;
        color: #3b82f6;
        flex-shrink: 0;
    }
    .prod-etiq-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px 14px;
        width: 100%;
        align-items: end;
    }
    .prod-etiq-field {
        min-width: 0;
    }
    .prod-modal .modal-body label.prod-etiq-check-label {
        display: flex !important;
        align-items: center !important;
        gap: 8px;
        height: 34px;
        padding: 0 10px;
        margin: 0 !important;
        border-radius: 5px;
        background: rgba(148, 163, 184, 0.12);
        border: 1px solid rgba(148, 163, 184, 0.35);
        cursor: pointer;
        user-select: none;
        font-weight: 600;
        font-size: 12.5px;
    }
    .prod-modal .modal-body label.prod-etiq-check-label input[type="checkbox"] {
        width: 16px !important;
        height: 16px !important;
        min-height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        flex-shrink: 0;
    }
    @media (max-width: 480px) {
        .prod-etiq-grid {
            grid-template-columns: 1fr;
            gap: 10px;
        }
    }

    /* Barra de carregamento progressivo / scroll infinito */
    .prod-load-more-bar,
    .prod-load-prev-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 10px 14px;
        border-top: 1px solid rgba(148, 163, 184, 0.25);
        font-size: 12px;
    }
    .prod-load-prev-bar {
        border-top: none;
        border-bottom: 1px solid rgba(148, 163, 184, 0.25);
        justify-content: center;
    }
    .prod-load-more-info {
        font-weight: 600;
        opacity: 0.78;
    }
    .prod-load-more-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 600;
        color: #0284c7;
    }
    .btn-prod-load-more {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 28px;
        padding: 0 12px;
        border-radius: 6px;
        border: 1px solid rgba(148, 163, 184, 0.45);
        background: rgba(148, 163, 184, 0.14);
        color: inherit;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-prod-load-more:hover {
        background: #2D335B;
        color: #ffffff;
        border-color: #2D335B;
    }

    /* Modal PDF Personalizável de Produtos e trava de scroll */
    html.prod-modal-open,
    body.prod-modal-open {
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }
    .prod-modal .modal-body {
        overscroll-behavior: contain;
    }
    #modal-pdf-produtos.prod-modal {
        width: 620px !important;
    }
    .prod-pdf-presets {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 12px;
    }
    .prod-pdf-preset-btn {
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
    .prod-pdf-preset-btn:hover {
        border-color: #2D335B;
    }
    .prod-pdf-preset-btn.active {
        background: #2D335B;
        border-color: #2D335B;
        color: #ffffff;
    }
    .prod-pdf-section {
        padding: 10px 12px;
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, 0.30);
        background: rgba(148, 163, 184, 0.05);
        margin-bottom: 10px;
    }
    .prod-pdf-section:last-child {
        margin-bottom: 0;
    }
    .prod-pdf-section-title {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 8px;
        color: inherit;
    }
    .prod-pdf-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px 10px;
    }
    .prod-pdf-cols-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px 12px;
    }
    .prod-pdf-col-chk {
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
    .prod-pdf-col-chk.is-locked {
        opacity: 0.78;
        cursor: default;
    }
    .prod-pdf-col-chk input[type="checkbox"] {
        margin: 0 !important;
        width: 15px !important;
        height: 15px !important;
        flex-shrink: 0;
        cursor: pointer;
    }
    .prod-pdf-itens-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 6px;
    }
    .prod-pdf-itens-actions {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .prod-pdf-mini-link {
        border: 1px solid rgba(148, 163, 184, 0.42);
        background: rgba(148, 163, 184, 0.12);
        color: inherit;
        border-radius: 5px;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
    }
    .prod-pdf-mini-link:hover {
        background: #2D335B;
        border-color: #2D335B;
        color: #ffffff;
    }
    .prod-pdf-limit-hint {
        font-size: 11px;
        color: #0284c7;
        font-weight: 600;
        margin-bottom: 6px;
    }
    .prod-pdf-itens-list {
        max-height: 185px;
        overflow-y: auto;
        border: 1px solid rgba(148, 163, 184, 0.30);
        border-radius: 6px;
        padding: 4px;
        background: rgba(148, 163, 184, 0.04);
    }
    .prod-pdf-item-row {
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
    .prod-pdf-item-row:last-child {
        border-bottom: none;
    }
    .prod-pdf-item-row:hover {
        background: rgba(14, 165, 233, 0.08);
    }
    .prod-pdf-item-row input[type="checkbox"] {
        margin: 2px 0 0 0 !important;
        width: 15px !important;
        height: 15px !important;
        flex-shrink: 0;
    }
    .prod-pdf-item-info {
        flex: 1 1 auto;
        min-width: 0;
        font-size: 12px;
        line-height: 1.3;
    }
    .prod-pdf-item-title {
        font-weight: 700;
        word-break: break-word;
    }
    .prod-pdf-item-sub {
        font-size: 11px;
        opacity: 0.78;
        margin-top: 1px;
    }
    @media (max-width: 640px) {
        .prod-pdf-grid-2 {
            grid-template-columns: minmax(0, 1fr);
        }
    }
    @media (max-width: 480px) {
        .prod-pdf-cols-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    /* Setas de ordenação nos cabeçalhos das colunas */
    .prod-th-sort {
        background: transparent;
        border: none;
        padding: 0;
        margin: 0;
        font: inherit;
        color: inherit;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        width: 100%;
        line-height: 1.2;
        user-select: none;
        -webkit-user-select: none;
    }
    .table-custom.table-produtos-fixed th.col-nome .prod-th-sort {
        justify-content: flex-start;
    }
    .prod-sort-arrows {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        flex-shrink: 0;
        opacity: 0.34;
        transition: opacity 0.15s ease;
    }
    .prod-th-sort:hover .prod-sort-arrows,
    .prod-th-sort:focus-visible .prod-sort-arrows {
        opacity: 0.72;
    }
    .prod-th-sort.is-asc .prod-sort-arrows,
    .prod-th-sort.is-desc .prod-sort-arrows {
        opacity: 1;
    }
    .prod-sort-arrows .sort-up,
    .prod-sort-arrows .sort-down {
        display: block;
        width: 0;
        height: 0;
        border-left: 3.5px solid transparent;
        border-right: 3.5px solid transparent;
    }
    .prod-sort-arrows .sort-up {
        border-bottom: 4px solid currentColor;
    }
    .prod-sort-arrows .sort-down {
        border-top: 4px solid currentColor;
    }
    .prod-th-sort.is-asc .sort-up {
        color: #0284c7;
        opacity: 1;
    }
    .prod-th-sort.is-asc .sort-down {
        opacity: 0.22;
    }
    .prod-th-sort.is-desc .sort-down {
        color: #0284c7;
        opacity: 1;
    }
    .prod-th-sort.is-desc .sort-up {
        opacity: 0.22;
    }
</style>
<?php if (! empty($focus_id)): ?>
<style id="focus-anti-flash">
    html.mapos-focus-pending .new122 .table-responsive,
    html.mapos-focus-pending .new122 .prod-mobile-view {
        visibility: hidden !important;
    }
</style>
<script>
    document.documentElement.classList.add('mapos-focus-pending');
</script>
<?php endif; ?>
<div id="produto-hover-popup"></div>
<div id="prodColsPopover" class="<?= $isDarkProdList ? 'is-dark' : '' ?>" role="dialog" aria-label="Selecionar colunas visíveis">
    <div class="prod-cols-pop-head">
        <span>Colunas e ordem</span>
        <button type="button" class="prod-cols-reset-btn" id="btnResetProdCols">Padrão</button>
    </div>
    <div class="prod-cols-pop-list" id="prodColsPopList">
        <?php foreach ($ordemColunasInit as $cKey):
            $cLabel = $colunasTodosLabelsProd[$cKey] ?? $cKey;
            $isNomeLock = ($cKey === 'nome');
        ?>
            <div class="prod-cols-opt<?= $isNomeLock ? ' is-locked' : '' ?>" draggable="true" data-col-key="<?= htmlspecialchars($cKey, ENT_QUOTES, 'UTF-8') ?>">
                <span class="prod-col-drag-handle" title="Arraste para reordenar" aria-hidden="true"><i class="bx bx-grid-vertical"></i></span>
                <label class="prod-cols-opt-label">
                    <?php if ($isNomeLock): ?>
                        <input type="checkbox" checked disabled />
                    <?php else: ?>
                        <input type="checkbox" class="prod-col-vis-chk" value="<?= htmlspecialchars($cKey, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($cKey, $colunasVisiveisInit, true) ? 'checked' : '' ?> />
                    <?php endif; ?>
                    <span><?= htmlspecialchars($cLabel, ENT_QUOTES, 'UTF-8') ?></span>
                </label>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<div id="prodListRoot" class="<?= htmlspecialchars(implode(' ', $rootClassesProd), ENT_QUOTES, 'UTF-8') ?>">
    <div class="widget-title prod-page-head">
        <div class="prod-head-left">
            <span class="icon">
                <i class="fas fa-shopping-bag"></i>
            </span>
            <h5>Produtos</h5>
        </div>
        <div class="prod-head-controls">
            <div class="prod-view-mode-group" role="group" aria-label="Modo de visualização">
                <button type="button" class="prod-mode-btn<?= $modoExibicaoInit !== 'cards' ? ' is-active' : '' ?>" data-mode="tabela" title="Visualizar em tabela">
                    <i class="bx bx-table"></i>
                    <span>Tabela</span>
                </button>
                <button type="button" class="prod-mode-btn<?= $modoExibicaoInit === 'cards' ? ' is-active' : '' ?>" data-mode="cards" title="Visualizar em cards">
                    <i class="bx bx-grid-alt"></i>
                    <span>Cards</span>
                </button>
            </div>
            <button type="button" id="btnToggleCardFoto" class="prod-head-pill<?= $cardComFotoDesktopInit ? ' is-active' : '' ?>" aria-pressed="<?= $cardComFotoDesktopInit ? 'true' : 'false' ?>" title="Alternar exibição de foto nos cards">
                <i class="bx <?= $cardComFotoDesktopInit ? 'bx-image' : 'bx-image-alt' ?>"></i>
                <span>Card com foto</span>
                <span class="prod-head-switch-track" aria-hidden="true"></span>
            </button>
            <script>
                (function () {
                    var isMobInit = window.innerWidth <= 960;
                    var fotoInit = isMobInit ? <?= $cardComFotoMobileInit ? 'true' : 'false' ?> : <?= $cardComFotoDesktopInit ? 'true' : 'false' ?>;
                    var rootEl = document.getElementById('prodListRoot');
                    var btnEl = document.getElementById('btnToggleCardFoto');
                    if (rootEl) rootEl.classList.toggle('has-card-photo', fotoInit);
                    if (btnEl) {
                        btnEl.classList.toggle('is-active', fotoInit);
                        btnEl.setAttribute('aria-pressed', fotoInit ? 'true' : 'false');
                        var iconEl = btnEl.querySelector('i');
                        if (iconEl) {
                            iconEl.classList.toggle('bx-image', fotoInit);
                            iconEl.classList.toggle('bx-image-alt', !fotoInit);
                        }
                    }
                })();
            </script>
            <button type="button" id="btnProdColunas" class="prod-head-pill" aria-expanded="false" aria-controls="prodColsPopover" title="Adicionar ou remover colunas">
                <i class="bx bx-columns"></i>
                <span>Colunas</span>
                <span class="prod-cols-count-badge" id="prodColsCountBadge"><?= count($colunasVisiveisInit) ?>/<?= count($colunasConfigProd) ?></span>
                <i class="bx bx-chevron-down"></i>
            </button>
        </div>
    </div>
    <?php
        $categoriaAtual = isset($categoria_atual) ? (string) $categoria_atual : trim((string) $this->input->get('categoria'));
        $listaCats = isset($categorias_produto) && is_array($categorias_produto) ? $categorias_produto : [];
        $pesquisaParam = (string) $this->input->get('pesquisa');
        $catParamQs = $categoriaAtual !== '' ? '&categoria=' . urlencode($categoriaAtual) : '';
    ?>
    <form class="prod-toolbar" id="formBuscaProdutos" method="get" action="<?= base_url() ?>index.php/produtos">
        <input type="hidden" name="somente_inativos" id="inputSomenteInativos" value="<?= !empty($somente_inativos) ? '1' : '0' ?>">
        <div class="prod-toolbar-buttons">
            <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'aProduto')): ?>
                <a href="<?= base_url() ?>index.php/produtos/adicionar" class="button btn btn-mini btn-success prod-tb-btn">
                    <span class="button__icon"><i class='bx bx-plus-circle'></i></span>
                    <span class="button__text2">Produtos</span>
                </a>
                <a href="#modal-etiquetas" role="button" data-toggle="modal" class="button btn btn-mini btn-warning prod-tb-btn">
                    <span class="button__icon"><i class='bx bx-barcode-reader'></i></span>
                    <span class="button__text2">Gerar Etiquetas</span>
                </a>
            <?php endif; ?>
            <button type="button" id="btnAbrirPdfProdutos" class="button btn btn-mini btn-inverse prod-tb-btn" title="Imprimir PDF de produtos com filtros e colunas personalizáveis">
                <span class="button__icon"><i class='bx bxs-file-pdf'></i></span>
                <span class="button__text2">Imprimir PDF</span>
            </button>
            <?php if (!empty($somente_inativos)): ?>
                <a href="<?= base_url() ?>index.php/produtos?somente_inativos=0&inativos=0&pesquisa=<?= urlencode($pesquisaParam) . $catParamQs ?>" id="btnToggleSomenteInativos" class="button btn btn-mini btn-info prod-tb-btn" title="Voltar a listar produtos ativos">
                    <span class="button__icon"><i class='bx bx-check-circle'></i></span>
                    <span class="button__text2">Ver Ativos</span>
                </a>
            <?php else: ?>
                <a href="<?= base_url() ?>index.php/produtos?somente_inativos=1&pesquisa=<?= urlencode($pesquisaParam) . $catParamQs ?>" id="btnToggleSomenteInativos" class="button btn btn-mini btn-danger prod-tb-btn" title="Listar todos os produtos desativados">
                    <span class="button__icon"><i class='bx bx-block'></i></span>
                    <span class="button__text2">Listar Inativos</span>
                </a>
            <?php endif; ?>
            <label class="switch-inativos-wrap" title="Incluir produtos desativados junto aos ativos na busca">
                <input type="checkbox" name="inativos" id="toggleInativos" value="1" <?= (!empty($inativos) || !empty($somente_inativos)) ? 'checked' : '' ?>>
                <span class="switch-inativos-slider"></span>
                <span>Inativos</span>
            </label>
        </div>
        <div class="prod-search-group">
            <select name="categoria" id="filtroCategoria" class="prod-cat-select" title="Filtrar por categoria">
                <option value="">Todas categorias</option>
                <option value="__sem_categoria__" <?= $categoriaAtual === '__sem_categoria__' ? 'selected' : '' ?>>Sem categoria</option>
                <?php foreach ($listaCats as $cat) : ?>
                    <option value="<?= htmlspecialchars($cat) ?>" <?= $categoriaAtual === $cat ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat) ?>
                    </option>
                <?php endforeach; ?>
                <?php if ($categoriaAtual !== '' && $categoriaAtual !== '__sem_categoria__' && ! in_array($categoriaAtual, $listaCats, true)) : ?>
                    <option value="<?= htmlspecialchars($categoriaAtual) ?>" selected><?= htmlspecialchars($categoriaAtual) ?></option>
                <?php endif; ?>
            </select>
            <div class="mapos-barcode-field prod-search-input-wrap">
                <input type="text" name="pesquisa" id="pesquisa" placeholder="Buscar por Nome ou Cod. barra..." value="<?= htmlspecialchars($pesquisaParam) ?>">
                <button type="button" class="mapos-barcode-cam-btn" data-mapos-barcode-btn data-target="#pesquisa" data-trigger-search="1" data-title="Pesquisar por Código de Barras" title="Ler código de barras pela câmera" aria-label="Ler código de barras pela câmera">
                    <i class="bx bx-camera"></i>
                </button>
            </div>
            <button type="submit" class="button btn btn-mini btn-warning prod-search-btn" title="Buscar">
                <span class="button__icon"><i class='bx bx-search-alt'></i></span>
            </button>
        </div>
    </form>

    <div class="widget-box">
        <h5 style="padding: 3px 0"></h5>
        <div class="widget-content nopadding tab-content">
            <?php
                $prodStartInit = isset($prod_offset_start) ? (int) $prod_offset_start : 0;
                $prodLoadedInit = is_array($results) ? count($results) : 0;
                $prodTotalInit = isset($prod_total) ? (int) $prod_total : $prodLoadedInit;
                $prodHasMoreInit = ! empty($prod_has_more);
                $prodHasPrevInit = ! empty($prod_has_prev);
                $rotuloInit = $prodTotalInit === 1 ? 'item' : 'itens';
                $infoTextInit = $prodStartInit > 0
                    ? 'Exibindo ' . ($prodStartInit + 1) . '–' . ($prodStartInit + $prodLoadedInit) . ' de ' . $prodTotalInit . ' ' . $rotuloInit
                    : 'Exibindo ' . $prodLoadedInit . ' de ' . $prodTotalInit . ' ' . $rotuloInit;
            ?>
            <div id="prodLoadPrevBar" class="prod-load-prev-bar"<?= $prodHasPrevInit ? '' : ' style="display:none;"' ?>>
                <span id="prodLoadPrevSpinner" class="prod-load-more-status" style="display:none;">
                    <i class="bx bx-loader-alt bx-spin"></i> Carregando itens anteriores...
                </span>
                <button type="button" id="btnProdCarregarAnteriores" class="btn-prod-load-more">
                    <i class="bx bx-chevron-up"></i> Carregar itens anteriores
                </button>
            </div>
            <?php
                $ordenarAtual = isset($ordenar_por) ? (string) $ordenar_por : 'id';
                $dirAtual = isset($ordem_dir) ? (string) $ordem_dir : 'desc';
                $colunasOrdenaveisPorChave = [
                    'cod' => ['sort' => 'id', 'th' => 'col-cod', 'label' => 'Cod.', 'default' => 'desc', 'title' => 'Ordenar por Código'],
                    'barra' => ['sort' => 'codbarra', 'th' => 'col-barra', 'label' => 'Cod. Barra', 'default' => 'asc', 'title' => 'Ordenar por Código de Barras'],
                    'nome' => ['sort' => 'nome', 'th' => 'col-nome', 'label' => 'Nome', 'default' => 'asc', 'title' => 'Ordenar por Nome'],
                    'categoria' => ['sort' => 'categoria', 'th' => 'col-categoria', 'label' => 'Categoria', 'default' => 'asc', 'title' => 'Ordenar por Categoria'],
                    'unidade' => ['sort' => 'unidade', 'th' => 'col-unidade', 'label' => 'Unidade', 'default' => 'asc', 'title' => 'Ordenar por Unidade'],
                    'estoque' => ['sort' => 'estoque', 'th' => 'col-estoque', 'label' => 'Estoque', 'default' => 'asc', 'title' => 'Ordenar por Estoque'],
                    'estoque_minimo' => ['sort' => 'estoque_minimo', 'th' => 'col-estoque_minimo', 'label' => 'Est. Mín.', 'default' => 'asc', 'title' => 'Ordenar por Estoque Mínimo'],
                    'custo' => ['sort' => 'custo', 'th' => 'col-custo', 'label' => 'Custo', 'default' => 'asc', 'title' => 'Ordenar por Preço de Custo'],
                    'venda' => ['sort' => 'preco', 'th' => 'col-venda col-preco', 'label' => 'Venda', 'default' => 'asc', 'title' => 'Ordenar por Preço de Venda'],
                    'lucro' => ['sort' => 'lucro', 'th' => 'col-lucro', 'label' => 'Lucro', 'default' => 'desc', 'title' => 'Ordenar por Lucro'],
                ];
                $podeEditarProduto = $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto');
                $fotosPorProd = isset($fotos_por_produto) && is_array($fotos_por_produto) ? $fotos_por_produto : [];
                $mobileCardsHtml = [];
                $totalColsTabela = count($colunasOrdenaveisPorChave) + 1;
            ?>
            <div class="prod-desktop-view">
                <div class="table-responsive">
                    <table class="table table-bordered table-custom table-produtos-fixed" id="tabelaProdutos">
                        <thead>
                            <tr>
                                <?php foreach ($ordemColunasInit as $colOrdenKey) :
                                    if (! isset($colunasOrdenaveisPorChave[$colOrdenKey])) {
                                        continue;
                                    }
                                    $colCfg = $colunasOrdenaveisPorChave[$colOrdenKey];
                                    $sortKeyCol = $colCfg['sort'];
                                    $isAtiva = ($ordenarAtual === $sortKeyCol);
                                    $clsSort = $isAtiva ? ('is-' . $dirAtual) : '';
                                    $ariaSort = $isAtiva ? ($dirAtual === 'asc' ? 'ascending' : 'descending') : 'none';
                                    ?>
                                    <th class="<?= $colCfg['th'] ?>" data-col-key="<?= htmlspecialchars($colOrdenKey, ENT_QUOTES, 'UTF-8') ?>" aria-sort="<?= $ariaSort ?>">
                                        <button type="button" class="prod-th-sort <?= $clsSort ?>" data-sort="<?= $sortKeyCol ?>" data-default-dir="<?= $colCfg['default'] ?>" title="<?= $colCfg['title'] ?>">
                                            <span><?= $colCfg['label'] ?></span>
                                            <span class="prod-sort-arrows" aria-hidden="true"><i class="sort-up"></i><i class="sort-down"></i></span>
                                        </button>
                                    </th>
                                <?php endforeach; ?>
                                <th class="col-acoes">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tabela-corpo">
                            <?php
                            if (! $results) {
                                echo '<tr><td colspan="' . $totalColsTabela . '">Nenhum Produto Cadastrado</td></tr>';
                            }
                            foreach ($results as $r) {
                                $prodId = (int) $r->idProdutos;
                                $temDetalhe = ! empty($r->descricao_detalhada) && trim((string) $r->descricao_detalhada) !== '';
                                $isAtivo = ! isset($r->ativo) || (int) $r->ativo === 1;
                                $isFocused = ! empty($focus_id) && $prodId === (int) $focus_id;
                                $varsProd = (! empty($r->tem_variacoes) && ! empty($variacoes_por_produto[$prodId]))
                                    ? $variacoes_por_produto[$prodId]
                                    : [];
                                $temVars = ! empty($varsProd);
                                $varsJsonArr = [];
                                if ($temVars) {
                                    foreach ($varsProd as $vp) {
                                        $ctrlVp = ! isset($vp->controla_estoque) || (int) $vp->controla_estoque === 1 ? 1 : 0;
                                        $pCompraVp = isset($vp->precoCompra) && $vp->precoCompra !== null ? (float) $vp->precoCompra : null;
                                        $pVendaVp = (float) ($vp->precoVenda ?? 0);
                                        $varsJsonArr[] = [
                                            'id' => (int) $vp->id,
                                            'nome' => (string) $vp->nome,
                                            'precoCompra' => $pCompraVp,
                                            'precoCompraBr' => $pCompraVp !== null ? number_format($pCompraVp, 2, ',', '.') : '',
                                            'precoVenda' => $pVendaVp,
                                            'precoVendaBr' => number_format($pVendaVp, 2, ',', '.'),
                                            'controla_estoque' => $ctrlVp,
                                            'estoque' => $ctrlVp === 0 ? 0 : (int) ($vp->estoque ?? 0),
                                            'estoqueMinimo' => $ctrlVp === 0 ? 0 : max(0, (int) ($vp->estoqueMinimo ?? 0)),
                                        ];
                                    }
                                }
                                $classes = [];
                                if (! $isAtivo) {
                                    $classes[] = 'produto-inativo-row';
                                }
                                if ($isFocused) {
                                    $classes[] = 'row-focus-highlight';
                                }
                                $rowClass = ! empty($classes) ? ' class="' . implode(' ', $classes) . '"' : '';
                                $descStr = (string) ($r->descricao ?? '');
                                $descEsc = htmlspecialchars($descStr, ENT_QUOTES, 'UTF-8');
                                $rowAttrs = ' data-prod-id="' . $prodId . '" data-prod-nome="' . $descEsc . '"';
                                if ($temVars) {
                                    $rowAttrs .= ' data-variacoes="' . htmlspecialchars(json_encode($varsJsonArr), ENT_QUOTES, 'UTF-8') . '"';
                                }

                                $codBarraStr = (string) ($r->codDeBarra ?? '');
                                $codBarraEsc = htmlspecialchars($codBarraStr, ENT_QUOTES, 'UTF-8');
                                $categoriaStr = trim((string) ($r->categoria ?? ''));
                                $categoriaEsc = $categoriaStr !== '' ? htmlspecialchars($categoriaStr, ENT_QUOTES, 'UTF-8') : '&mdash;';
                                $unidadeStr = trim((string) ($r->unidade ?? ''));
                                $unidadeEsc = $unidadeStr !== '' ? htmlspecialchars($unidadeStr, ENT_QUOTES, 'UTF-8') : '&mdash;';
                                $controlaEstoque = ! isset($r->controla_estoque) || (int) $r->controla_estoque === 1;
                                $estMin = max(0, (int) ($r->estoqueMinimo ?? 0));
                                $precoCompraNum = (float) ($r->precoCompra ?? 0);
                                $precoVendaNum = (float) ($r->precoVenda ?? 0);
                                $precoCompraBr = number_format($precoCompraNum, 2, ',', '.');
                                $precoVendaBr = number_format($precoVendaNum, 2, ',', '.');
                                $bandeira = $this->produtos_model->calcularBandeiraEstoque($r->estoque ?? 0, $estMin, $controlaEstoque ? 1 : 0);
                                $fotoUrl = isset($fotosPorProd[$prodId]) ? (string) $fotosPorProd[$prodId] : '';

                                $menuDotsHtml = render_produto_dots_menu([
                                    'id' => $prodId,
                                    'descricao' => $descStr,
                                    'estoque' => $r->estoque,
                                    'estoqueMinimo' => $estMin,
                                    'controla_estoque' => $controlaEstoque ? 1 : 0,
                                    'ativo' => $isAtivo ? 1 : 0,
                                ], $permsProd, 'produtos');

                                $acoesHtml = '<div class="prod-acoes-row">';
                                if (! empty($bandeira['cor'])) {
                                    $acoesHtml .= '<a href="' . site_url('pedido_compra?focus_id=' . $prodId) . '" class="prod-flag-badge flag-' . htmlspecialchars($bandeira['cor'], ENT_QUOTES, 'UTF-8') . '" title="' . htmlspecialchars($bandeira['titulo'], ENT_QUOTES, 'UTF-8') . '"><i class="bx bxs-flag"></i></a>';
                                }
                                $acoesHtml .= '<div class="prod-dots-wrap">';
                                $acoesHtml .= '<button type="button" class="btn-prod-dots" title="Ações do Produto"><i class="bx bx-dots-vertical-rounded"></i></button>';
                                $acoesHtml .= $menuDotsHtml;
                                $acoesHtml .= '</div></div>';

                                $varOptionsHtml = '';
                                if ($temVars) {
                                    $varOptionsHtml .= '<option value="" disabled selected hidden>Selecionar</option>';
                                    foreach ($varsJsonArr as $vp) {
                                        $varOptionsHtml .= '<option value="' . (int) $vp['id'] . '"'
                                            . ' data-compra-num="' . htmlspecialchars($vp['precoCompra'] !== null ? (string) $vp['precoCompra'] : '', ENT_QUOTES, 'UTF-8') . '"'
                                            . ' data-compra="' . htmlspecialchars($vp['precoCompraBr'], ENT_QUOTES, 'UTF-8') . '"'
                                            . ' data-preco-num="' . htmlspecialchars((string) $vp['precoVenda'], ENT_QUOTES, 'UTF-8') . '"'
                                            . ' data-preco="' . htmlspecialchars($vp['precoVendaBr'], ENT_QUOTES, 'UTF-8') . '"'
                                            . ' data-estoque="' . (int) $vp['estoque'] . '"'
                                            . ' data-ctrl="' . (int) $vp['controla_estoque'] . '">'
                                            . htmlspecialchars($vp['nome'], ENT_QUOTES, 'UTF-8')
                                            . '</option>';
                                    }
                                }

                                // Linha na tabela desktop
                                $nomeTdHtml = '<div class="produto-nome-row">';
                                if ($podeEditarProduto) {
                                    $nomeTdHtml .= '<a href="' . base_url() . 'index.php/produtos/editar/' . $prodId . '" class="produto-nome-texto" data-full-desc="' . $descEsc . '" title="Clique para editar">' . $descEsc . '</a>';
                                } else {
                                    $nomeTdHtml .= '<span class="produto-nome-texto" data-full-desc="' . $descEsc . '">' . $descEsc . '</span>';
                                }
                                if ($temVars) {
                                    $nomeTdHtml .= '<select class="prod-var-select" aria-label="Selecionar variação" title="Selecione para ver preços e estoque">' . $varOptionsHtml . '</select>';
                                }
                                if (! $isAtivo) {
                                    $nomeTdHtml .= '<span class="badge-inativo">Inativo</span>';
                                }
                                if ($temDetalhe) {
                                    $nomeTdHtml .= '<button type="button" class="btn-toggle-detalhe" title="Mostrar ou ocultar descrição detalhada"><i class="bx bx-chevron-down"></i></button>';
                                }
                                $nomeTdHtml .= '</div>';
                                if ($temDetalhe) {
                                    $nomeTdHtml .= '<div class="produto-detalhe-box">' . htmlspecialchars((string) $r->descricao_detalhada, ENT_QUOTES, 'UTF-8') . '</div>';
                                }

                                $estoqueCel = $temVars
                                    ? '<button type="button" class="prod-estoque-selecionar" title="Clique para selecionar e ver o estoque individual">&mdash;</button>'
                                    : ($controlaEstoque ? (int) $r->estoque : '<span class="badge-sempre-estoque" title="Sempre em Estoque">&infin;</span>');
                                $estMinCel = $controlaEstoque ? (string) $estMin : '<span class="badge-sempre-estoque" title="Sempre em Estoque">&infin;</span>';
                                $custoCel = $temVars
                                    ? '<button type="button" class="prod-var-pick-btn is-muted" title="Clique para escolher a variação">&mdash;</button>'
                                    : htmlspecialchars($precoCompraBr, ENT_QUOTES, 'UTF-8');
                                $vendaCel = $temVars
                                    ? '<button type="button" class="prod-preco-selecionar" title="Clique para escolher a variação">Selecionar</button>'
                                    : htmlspecialchars($precoVendaBr, ENT_QUOTES, 'UTF-8');
                                $lucroCel = $temVars
                                    ? '<button type="button" class="prod-var-pick-btn is-muted" title="Clique para escolher a variação">&mdash;</button>'
                                    : mapos_prod_format_lucro_html($precoCompraNum, $precoVendaNum);

                                $tdsPorCol = [
                                    'cod' => '<td class="col-cod" data-col-key="cod">' . $prodId . '</td>',
                                    'barra' => '<td class="col-barra" data-col-key="barra" title="' . $codBarraEsc . '">' . ($codBarraEsc !== '' ? $codBarraEsc : '&mdash;') . '</td>',
                                    'nome' => '<td class="col-nome" data-col-key="nome">' . $nomeTdHtml . '</td>',
                                    'categoria' => '<td class="col-categoria" data-col-key="categoria" title="' . htmlspecialchars($categoriaStr, ENT_QUOTES, 'UTF-8') . '">' . $categoriaEsc . '</td>',
                                    'unidade' => '<td class="col-unidade" data-col-key="unidade">' . $unidadeEsc . '</td>',
                                    'estoque' => '<td class="col-estoque" data-col-key="estoque">' . $estoqueCel . '</td>',
                                    'estoque_minimo' => '<td class="col-estoque_minimo" data-col-key="estoque_minimo">' . $estMinCel . '</td>',
                                    'custo' => '<td class="col-custo" data-col-key="custo">' . $custoCel . '</td>',
                                    'venda' => '<td class="col-venda col-preco" data-col-key="venda">' . $vendaCel . '</td>',
                                    'lucro' => '<td class="col-lucro" data-col-key="lucro">' . $lucroCel . '</td>',
                                ];

                                echo '<tr id="produto-row-' . $prodId . '"' . $rowClass . $rowAttrs . '>';
                                foreach ($ordemColunasInit as $colOrdKey) {
                                    if (isset($tdsPorCol[$colOrdKey])) {
                                        echo $tdsPorCol[$colOrdKey];
                                    }
                                }
                                echo '<td class="col-acoes">' . $acoesHtml . '</td>';
                                echo '</tr>';

                                // Monta card mobile espelhado
                                $cardClasses = ['pm-card'];
                                if (! $isAtivo) {
                                    $cardClasses[] = 'produto-inativo-row';
                                }
                                if ($isFocused) {
                                    $cardClasses[] = 'row-focus-highlight';
                                }
                                $cardHtml = '<article id="produto-card-' . $prodId . '" class="' . implode(' ', $cardClasses) . '"' . $rowAttrs . '>';
                                $cardHtml .= '<div class="pm-card-hero' . ($fotoUrl === '' ? ' is-no-photo' : '') . '">';
                                if ($fotoUrl !== '') {
                                    $cardHtml .= '<img class="pm-card-photo" src="' . htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8') . '" alt="' . $descEsc . '" loading="lazy" decoding="async" onerror="var p=this.parentNode;if(p){p.classList.add(\'is-no-photo\');p.innerHTML=\'<div class=pm-card-no-photo-icon><i class=\\\'bx bx-image-alt\\\'></i></div>\';}">';
                                    $cardHtml .= '<span class="pm-photo-zoom-hint" aria-hidden="true"><i class="bx bx-zoom-in"></i></span>';
                                } else {
                                    $cardHtml .= '<div class="pm-card-no-photo-icon"><i class="bx bx-image-alt"></i></div>';
                                }
                                $cardHtml .= '</div>';

                                $cardHtml .= '<div class="pm-card-topbar">';
                                $cardHtml .= '<div class="pm-top-badges">';
                                $cardHtml .= '<span class="pm-id-pill pm-field-cod">#' . $prodId . '</span>';
                                if (! $isAtivo) {
                                    $cardHtml .= '<span class="badge-inativo">Inativo</span>';
                                }
                                $cardHtml .= '</div>';
                                $cardHtml .= $acoesHtml;
                                $cardHtml .= '</div>';

                                $cardHtml .= '<div class="pm-card-body">';
                                $cardHtml .= '<div class="pm-card-title-row">';
                                if ($podeEditarProduto) {
                                    $cardHtml .= '<a href="' . base_url() . 'index.php/produtos/editar/' . $prodId . '" class="produto-nome-texto pm-card-title" data-full-desc="' . $descEsc . '">' . $descEsc . '</a>';
                                } else {
                                    $cardHtml .= '<span class="produto-nome-texto pm-card-title" data-full-desc="' . $descEsc . '">' . $descEsc . '</span>';
                                }
                                if ($temDetalhe) {
                                    $cardHtml .= '<button type="button" class="btn-toggle-detalhe" title="Mostrar ou ocultar descrição detalhada"><i class="bx bx-chevron-down"></i></button>';
                                }
                                $cardHtml .= '</div>';
                                if ($temDetalhe) {
                                    $cardHtml .= '<div class="produto-detalhe-box">' . htmlspecialchars((string) $r->descricao_detalhada, ENT_QUOTES, 'UTF-8') . '</div>';
                                }
                                if ($temVars) {
                                    $cardHtml .= '<div class="pm-var-wrap"><select class="prod-var-select pm-var-select" aria-label="Selecionar variação">' . $varOptionsHtml . '</select></div>';
                                }

                                $vendaCardVal = $temVars
                                    ? '<button type="button" class="prod-preco-selecionar">Selecionar</button>'
                                    : ('R$ ' . htmlspecialchars($precoVendaBr, ENT_QUOTES, 'UTF-8'));
                                $custoCardVal = $temVars
                                    ? '<button type="button" class="prod-var-pick-btn is-muted">Selecionar</button>'
                                    : ('R$ ' . htmlspecialchars($precoCompraBr, ENT_QUOTES, 'UTF-8'));
                                $lucroCardVal = $temVars
                                    ? '<button type="button" class="prod-var-pick-btn is-muted">&mdash;</button>'
                                    : mapos_prod_format_lucro_html($precoCompraNum, $precoVendaNum);
                                $estoqueCardVal = $temVars
                                    ? '<button type="button" class="prod-estoque-selecionar">Selecionar</button>'
                                    : ($controlaEstoque ? (int) $r->estoque : '<span class="badge-sempre-estoque" title="Sempre em Estoque">&infin;</span>');

                                $metricasPorCol = [
                                    'venda' => '<div class="pm-metric is-highlight pm-field-venda" data-col-key="venda"><span class="pm-metric-label">Venda</span><div class="pm-metric-val pm-val-venda">' . $vendaCardVal . '</div></div>',
                                    'custo' => '<div class="pm-metric pm-field-custo" data-col-key="custo"><span class="pm-metric-label">Custo</span><div class="pm-metric-val pm-val-custo">' . $custoCardVal . '</div></div>',
                                    'lucro' => '<div class="pm-metric pm-field-lucro" data-col-key="lucro"><span class="pm-metric-label">Lucro</span><div class="pm-metric-val pm-val-lucro">' . $lucroCardVal . '</div></div>',
                                    'estoque' => '<div class="pm-metric pm-field-estoque" data-col-key="estoque"><span class="pm-metric-label">Estoque</span><div class="pm-metric-val pm-val-estoque">' . $estoqueCardVal . '</div></div>',
                                    'estoque_minimo' => '<div class="pm-metric pm-field-estoque_minimo" data-col-key="estoque_minimo"><span class="pm-metric-label">Est. Mínimo</span><div class="pm-metric-val pm-val-estoque-minimo">' . $estMinCel . '</div></div>',
                                    'categoria' => '<div class="pm-metric pm-field-categoria" data-col-key="categoria"><span class="pm-metric-label">Categoria</span><div class="pm-metric-val pm-val-categoria">' . $categoriaEsc . '</div></div>',
                                    'unidade' => '<div class="pm-metric pm-field-unidade" data-col-key="unidade"><span class="pm-metric-label">Unidade</span><div class="pm-metric-val pm-val-unidade">' . $unidadeEsc . '</div></div>',
                                    'barra' => '<div class="pm-metric pm-field-barra" data-col-key="barra"><span class="pm-metric-label">Cód. Barras</span><div class="pm-metric-val pm-val-barra">' . ($codBarraEsc !== '' ? $codBarraEsc : '&mdash;') . '</div></div>',
                                ];

                                $cardHtml .= '<div class="pm-card-metrics">';
                                foreach ($ordemColunasInit as $colOrdKey) {
                                    if (isset($metricasPorCol[$colOrdKey])) {
                                        $cardHtml .= $metricasPorCol[$colOrdKey];
                                    }
                                }
                                $cardHtml .= '</div>';

                                $cardHtml .= '</div></article>';
                                $mobileCardsHtml[] = $cardHtml;
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="prod-mobile-view" id="prodMobileView">
                <div class="prod-mobile-sort-bar">
                    <span class="prod-mobile-sort-label"><i class="bx bx-sort-alt-2"></i> Ordenar</span>
                    <?php $sortKeyAtual = $ordenarAtual . ':' . $dirAtual; ?>
                    <select id="prodMobileSortSelect" aria-label="Ordenar produtos">
                        <option value="id:desc" <?= $sortKeyAtual === 'id:desc' ? 'selected' : '' ?>>Mais recentes</option>
                        <option value="id:asc" <?= $sortKeyAtual === 'id:asc' ? 'selected' : '' ?>>Mais antigos</option>
                        <option value="nome:asc" <?= $sortKeyAtual === 'nome:asc' ? 'selected' : '' ?>>Nome A–Z</option>
                        <option value="nome:desc" <?= $sortKeyAtual === 'nome:desc' ? 'selected' : '' ?>>Nome Z–A</option>
                        <option value="estoque:asc" <?= $sortKeyAtual === 'estoque:asc' ? 'selected' : '' ?>>Menor estoque</option>
                        <option value="estoque:desc" <?= $sortKeyAtual === 'estoque:desc' ? 'selected' : '' ?>>Maior estoque</option>
                        <option value="preco:asc" <?= $sortKeyAtual === 'preco:asc' ? 'selected' : '' ?>>Menor venda</option>
                        <option value="preco:desc" <?= $sortKeyAtual === 'preco:desc' ? 'selected' : '' ?>>Maior venda</option>
                        <option value="custo:asc" <?= $sortKeyAtual === 'custo:asc' ? 'selected' : '' ?>>Menor custo</option>
                        <option value="custo:desc" <?= $sortKeyAtual === 'custo:desc' ? 'selected' : '' ?>>Maior custo</option>
                        <option value="lucro:desc" <?= $sortKeyAtual === 'lucro:desc' ? 'selected' : '' ?>>Maior lucro</option>
                        <option value="categoria:asc" <?= $sortKeyAtual === 'categoria:asc' ? 'selected' : '' ?>>Categoria A–Z</option>
                    </select>
                </div>
                <div class="pm-cards-grid" id="produtos-mobile-cards">
                    <?php
                    if (! $results) {
                        echo '<div class="pm-empty-state">Nenhum Produto Cadastrado</div>';
                    } else {
                        echo implode("\n", $mobileCardsHtml);
                    }
                    ?>
                </div>
            </div>

            <div id="prodLoadMoreBar" class="prod-load-more-bar"<?= $prodTotalInit === 0 ? ' style="display:none;"' : '' ?>>
                <span id="prodLoadMoreInfo" class="prod-load-more-info">
                    <?= htmlspecialchars($infoTextInit) ?>
                </span>
                <span id="prodLoadMoreSpinner" class="prod-load-more-status" style="display:none;">
                    <i class="bx bx-loader-alt bx-spin"></i> Carregando mais itens...
                </span>
                <button type="button" id="btnProdCarregarMais" class="btn-prod-load-more"<?= ! $prodHasMoreInit ? ' style="display:none;"' : '' ?>>
                    <i class="bx bx-chevron-down"></i> Carregar mais
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Lightbox da Foto do Produto -->
<div id="prodPhotoLightbox" class="<?= $isDarkProdList ? 'is-dark' : '' ?>" role="dialog" aria-modal="true" aria-labelledby="prodLightboxTitle">
    <div class="prod-lightbox-dialog">
        <div class="prod-lightbox-head">
            <div class="prod-lightbox-title" id="prodLightboxTitle">Foto do Produto</div>
            <div class="prod-lightbox-actions">
                <a href="#" id="prodLightboxViewLink" class="prod-lightbox-link">
                    <i class="bx bx-show"></i>
                    <span>Ver produto</span>
                </a>
                <button type="button" class="prod-lightbox-close" id="btnFecharProdLightbox" aria-label="Fechar">&times;</button>
            </div>
        </div>
        <div class="prod-lightbox-body">
            <img id="prodLightboxImg" src="" alt="" />
        </div>
    </div>
</div>

<!-- Pop-up de Seleção Rápida de Marca / Variação -->
<div id="modal-selecionar-variacao" class="<?= $isDarkProdList ? 'is-dark' : '' ?>" role="dialog" aria-modal="true" aria-labelledby="varPickModalTitle">
    <div class="var-pick-dialog">
        <div class="var-pick-header">
            <div class="var-pick-header-title" id="varPickModalTitle">Selecionar Variação</div>
            <button type="button" class="var-pick-close" id="btnFecharVarPick" aria-label="Fechar">&times;</button>
        </div>
        <div class="var-pick-body">
            <p class="var-pick-subtitle">Escolha uma opção abaixo para visualizar preço e estoque na lista:</p>
            <div class="var-pick-list" id="varPickList"></div>
        </div>
    </div>
</div>
<script>
    (function () {
        var rowDesktop = document.querySelector('#tabela-corpo tr.row-focus-highlight, table tr.row-focus-highlight');
        var cardMobile = document.querySelector('#produtos-mobile-cards .pm-card.row-focus-highlight');
        function getActiveFocusEl() {
            var rootEl = document.getElementById('prodListRoot');
            var usingCards = (window.innerWidth <= 960) || (rootEl && rootEl.classList.contains('mode-cards'));
            if (usingCards && cardMobile) {
                return cardMobile;
            }
            return rowDesktop || cardMobile;
        }
        function revealList() {
            document.documentElement.classList.remove('mapos-focus-pending');
            var st = document.getElementById('focus-anti-flash');
            if (st && st.parentNode) st.parentNode.removeChild(st);
        }
        if (!rowDesktop && !cardMobile) {
            revealList();
            return;
        }
        window.__posicionarFocoLista = function () {
            var targetEl = getActiveFocusEl();
            if (!targetEl) return;
            var r = targetEl.getBoundingClientRect();
            var parent = targetEl.parentNode;
            var idx = parent ? Array.prototype.indexOf.call(parent.children, targetEl) : 0;
            if (idx === 0 && r.top >= 0 && r.top <= (window.innerHeight || 800) * 0.6) return;
            if (Math.abs(r.top - 12) <= 4) return;
            var targetTop = Math.max(0, (window.pageYOffset || document.documentElement.scrollTop || 0) + r.top - 12);
            window.scrollTo(0, targetTop);
        };
        window.__posicionarFocoLista();
        var activeEl = getActiveFocusEl();
        var rCheck = activeEl ? activeEl.getBoundingClientRect() : null;
        var idxCheck = (activeEl && activeEl.parentNode) ? Array.prototype.indexOf.call(activeEl.parentNode.children, activeEl) : 0;
        if (rCheck && ((idxCheck === 0 && rCheck.top >= 0 && rCheck.top <= (window.innerHeight || 800) * 0.6) || Math.abs(rCheck.top - 12) <= 6)) {
            revealList();
        } else {
            document.addEventListener('DOMContentLoaded', function () {
                if (window.__posicionarFocoLista) window.__posicionarFocoLista();
                revealList();
            }, { once: true });
            setTimeout(revealList, 180);
        }
    })();
</script>

<?php $this->load->view('produtos/partials/acoes_modais', ['context' => 'produtos', 'perms' => $permsProd]); ?>

<!-- Modal Etiquetas -->
<div id="modal-etiquetas" class="modal hide fade prod-modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
    aria-hidden="true">
    <form action="<?php echo base_url() ?>index.php/relatorios/produtosEtiquetas" method="get">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5 id="myModalLabel">Gerar etiquetas com Código de Barras</h5>
        </div>
        <div class="modal-body">
            <div class="prod-etiq-info">
                <i class='bx bx-barcode'></i>
                <span>Escolha o intervalo de produtos para gerar as etiquetas.</span>
            </div>

            <div class="prod-etiq-grid">
                <div class="prod-etiq-field">
                    <label for="de_id">De</label>
                    <input type="text" id="de_id" name="de_id" placeholder="ID do primeiro produto" value="" />
                </div>

                <div class="prod-etiq-field">
                    <label for="ate_id">Até</label>
                    <input type="text" id="ate_id" name="ate_id" placeholder="ID do último produto" value="" />
                </div>

                <div class="prod-etiq-field">
                    <label for="etiquetaCode">Formato Etiqueta</label>
                    <select id="etiquetaCode" name="etiquetaCode">
                        <option value="EAN13">EAN-13</option>
                        <option value="UPCA">UPCA</option>
                        <option value="C93">CODE 93</option>
                        <option value="C128A">CODE 128</option>
                        <option value="CODABAR">CODABAR</option>
                        <option value="QR">QR-CODE</option>
                    </select>
                </div>

                <div class="prod-etiq-field">
                    <label class="prod-etiq-check-label" for="qtdEtiqueta">
                        <input type="checkbox" id="qtdEtiqueta" name="qtdEtiqueta" value="true" />
                        <span>Usar Qtd. do Estoque</span>
                    </label>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true"><span class="button__icon"><i
                        class="bx bx-x"></i></span><span class="button__text2">Cancelar</span></button>
            <button type="submit" class="button btn btn-success"><span class="button__icon"><i class='bx bx-barcode'></i></span><span
                    class="button__text2">Gerar</span></button>
        </div>
    </form>
</div>

<!-- Modal Imprimir PDF Personalizável de Produtos -->
<div id="modal-pdf-produtos" class="modal hide fade prod-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <form id="formPdfProdutos" action="javascript:void(0);">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5><i class="bx bxs-file-pdf"></i> Imprimir PDF de Produtos</h5>
        </div>
        <div class="modal-body">
            <div class="prod-pdf-presets" id="prodPdfPresets">
                <button type="button" class="prod-pdf-preset-btn" data-preset="cliente" title="Oculta preço de custo, lucro, estoque e status interno">
                    <i class="bx bx-user"></i> Para o Cliente
                </button>
                <button type="button" class="prod-pdf-preset-btn" data-preset="simples" title="Apenas descrição, marca, estoque e unidade">
                    <i class="bx bx-list-ul"></i> Lista Simples
                </button>
                <button type="button" class="prod-pdf-preset-btn active" data-preset="completo" title="Relatório interno completo com custos, lucro, venda e totais">
                    <i class="bx bx-spreadsheet"></i> Relatório Interno
                </button>
            </div>

            <div class="prod-pdf-section">
                <div class="prod-pdf-section-title">
                    <span><i class="bx bx-heading"></i> Cabeçalho do Documento</span>
                </div>
                <div class="prod-pdf-grid-2">
                    <div class="control-group" style="margin-bottom:0;">
                        <label for="prodPdfTitulo">Título do PDF</label>
                        <input type="text" id="prodPdfTitulo" maxlength="120" value="Relatório de Produtos" />
                    </div>
                    <div class="control-group" style="margin-bottom:0;">
                        <label for="prodPdfSubtitulo">Subtítulo / Cliente (opcional)</label>
                        <input type="text" id="prodPdfSubtitulo" maxlength="180" placeholder="Ex.: Tabela de Preços, Orçamento..." />
                    </div>
                </div>
            </div>

            <div class="prod-pdf-section">
                <div class="prod-pdf-section-title">
                    <span><i class="bx bx-filter-alt"></i> Filtros e Ordenação</span>
                </div>
                <div class="prod-pdf-grid-2">
                    <div class="control-group">
                        <label for="prodPdfBusca">Busca (descrição, cód. barras, marca)</label>
                        <input type="text" id="prodPdfBusca" placeholder="Filtrar descrição, código ou marca..." />
                    </div>
                    <div class="control-group">
                        <label for="prodPdfMarca">Marca / Variação</label>
                        <input type="text" id="prodPdfMarca" placeholder="Ex.: Original, Incell..." />
                    </div>
                    <div class="control-group">
                        <label for="prodPdfCategoria">Categoria</label>
                        <select id="prodPdfCategoria">
                            <option value="">Todas categorias</option>
                            <option value="__sem_categoria__">Sem categoria</option>
                            <?php foreach ($listaCats as $cat) : ?>
                                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="control-group">
                        <label for="prodPdfStatus">Status do Produto</label>
                        <select id="prodPdfStatus">
                            <option value="ativos">Somente Ativos</option>
                            <option value="inativos">Somente Inativos</option>
                            <option value="todos">Ativos e Inativos</option>
                        </select>
                    </div>
                    <div class="control-group" style="margin-bottom:0;">
                        <label for="prodPdfEstoque">Situação de Estoque</label>
                        <select id="prodPdfEstoque">
                            <option value="todos">Todos</option>
                            <option value="com_estoque">Com Estoque</option>
                            <option value="sem_estoque">Sem Estoque (&le; 0)</option>
                            <option value="abaixo_minimo">Abaixo ou no Mínimo</option>
                            <option value="sempre_estoque">Sempre em Estoque (&infin;)</option>
                        </select>
                    </div>
                    <div class="control-group" style="margin-bottom:0;">
                        <label for="prodPdfOrdem">Ordenação</label>
                        <select id="prodPdfOrdem">
                            <option value="descricao_asc">Descrição (A–Z)</option>
                            <option value="descricao_desc">Descrição (Z–A)</option>
                            <option value="id_desc">Mais recentes (#ID)</option>
                            <option value="id_asc">Mais antigos (#ID)</option>
                            <option value="categoria_asc">Categoria (A–Z)</option>
                            <option value="menor_estoque">Menor Estoque</option>
                            <option value="maior_estoque">Maior Estoque</option>
                            <option value="menor_preco">Menor Preço de Venda</option>
                            <option value="maior_preco">Maior Preço de Venda</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="prod-pdf-section">
                <div class="prod-pdf-section-title">
                    <span><i class="bx bx-columns"></i> Campos Visíveis no PDF</span>
                    <select id="prodPdfOrientacao" style="width:auto !important; min-width:140px; height:28px !important; line-height:26px !important; font-size:11.5px !important;">
                        <option value="auto">Orientação: Auto</option>
                        <option value="P">Retrato (A4)</option>
                        <option value="L">Paisagem (A4-L)</option>
                    </select>
                </div>
                <div class="prod-pdf-cols-grid">
                    <label class="prod-pdf-col-chk is-locked">
                        <input type="checkbox" checked disabled />
                        <span>Descrição do Produto (sempre)</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" class="prod-pdf-col-opt" value="marca" checked />
                        <span>Marca / Variação</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" class="prod-pdf-col-opt" value="categoria" checked />
                        <span>Categoria</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" class="prod-pdf-col-opt" value="custo" checked />
                        <span>Preço de Custo</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" class="prod-pdf-col-opt" value="subtotal_custo" checked />
                        <span>Subtotal Custo (Est.)</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" class="prod-pdf-col-opt" value="venda" checked />
                        <span>Preço de Venda</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" class="prod-pdf-col-opt" value="subtotal_venda" checked />
                        <span>Subtotal Venda (Est.)</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" class="prod-pdf-col-opt" value="lucro" checked />
                        <span>Lucro (%)</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" class="prod-pdf-col-opt" value="estoque" checked />
                        <span>Estoque Atual</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" class="prod-pdf-col-opt" value="estoque_minimo" checked />
                        <span>Estoque Mínimo</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" class="prod-pdf-col-opt" value="codigo" checked />
                        <span>Código (#ID)</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" class="prod-pdf-col-opt" value="codbar" />
                        <span>Código de Barras</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" class="prod-pdf-col-opt" value="unidade" />
                        <span>Unidade</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" class="prod-pdf-col-opt" value="descricao_detalhada" />
                        <span>Descrição Detalhada</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" class="prod-pdf-col-opt" value="status" checked />
                        <span>Status (Ativo / Inativo)</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" id="prodPdfExpandirVars" checked />
                        <span>Expandir marcas em linhas</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" id="prodPdfMostrarTotais" checked />
                        <span>Rodapé com Totais</span>
                    </label>
                    <label class="prod-pdf-col-chk">
                        <input type="checkbox" id="prodPdfMostrarFiltros" checked />
                        <span>Barra de Filtros Aplicados</span>
                    </label>
                </div>
            </div>

            <div class="prod-pdf-section">
                <div class="prod-pdf-itens-head">
                    <span class="prod-pdf-section-title" style="margin-bottom:0;">
                        <span><i class="bx bx-check-square"></i> Produtos Incluídos (<span id="prodPdfItensCount">0 de 0</span>)</span>
                    </span>
                    <div class="prod-pdf-itens-actions">
                        <button type="button" class="prod-pdf-mini-link" id="btnProdPdfMarcarTodos">Marcar todos</button>
                        <button type="button" class="prod-pdf-mini-link" id="btnProdPdfDesmarcarTodos">Desmarcar todos</button>
                    </div>
                </div>
                <div id="prodPdfLimitHint" class="prod-pdf-limit-hint" style="display:none;"></div>
                <div class="prod-pdf-itens-list" id="prodPdfItensList">
                    <div style="padding:12px; text-align:center; font-size:12px; opacity:0.75;">Carregando produtos...</div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-inverse" id="btnGerarPdfProdutosSubmit">
                <span class="button__icon"><i class="bx bxs-file-pdf"></i></span>
                <span class="button__text2">Gerar PDF</span>
            </button>
        </div>
    </form>
</div>
<script src="<?php echo base_url() ?>assets/js/jquery.validate.js"></script>
<script type="text/javascript">
    $(document).ready(function () {
        function escapeHtml(text) {
            return $('<div>').text(text == null ? '' : text).html();
        }

        function formatarMoedaBr(val) {
            var num = parseFloat(val);
            if (isNaN(num)) num = 0;
            return num.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function formatarLucroInfoHtml(compraVal, vendaVal) {
            var compra = parseFloat(compraVal);
            var venda = parseFloat(vendaVal);
            if (isNaN(compra)) compra = 0;
            if (isNaN(venda)) venda = 0;
            if (compra <= 0) {
                return '<span class="prod-lucro-pill is-zero">&mdash;</span>';
            }
            var diff = venda - compra;
            var pct = Math.round(((diff / compra) * 100) * 10) / 10;
            var cls = pct > 0.04 ? 'is-pos' : (pct < -0.04 ? 'is-neg' : 'is-zero');
            var pctStr = Math.abs(pct - Math.round(pct)) < 0.05
                ? String(Math.round(pct))
                : pct.toFixed(1).replace('.', ',');
            return '<span class="prod-lucro-pill ' + cls + '">' + escapeHtml(pctStr + '%') + '</span>';
        }

        function getParElementosProduto(id) {
            return $('#produto-row-' + id + ', #produto-card-' + id);
        }

        function destacarLinhaTabela($target) {
            $('#tabela-corpo tr.row-focus-highlight, #produtos-mobile-cards .pm-card.row-focus-highlight').removeClass('row-focus-highlight');
            if ($target && $target.length) {
                var pid = $target.attr('data-prod-id');
                if (pid) {
                    getParElementosProduto(pid).addClass('row-focus-highlight');
                } else {
                    $target.addClass('row-focus-highlight');
                }
            }
        }

        var PROD_COL_KEYS = ['cod', 'barra', 'categoria', 'unidade', 'estoque', 'estoque_minimo', 'custo', 'venda', 'lucro'];
        var PROD_COL_DEFAULT = <?= json_encode(array_values($colunasPadraoProd)) ?>;
        var PROD_COL_ORDER_DEFAULT = <?= json_encode(array_values($ordemColunasPadraoProd)) ?>;
        var PROD_CARD_METRIC_KEYS = ['venda', 'custo', 'lucro', 'estoque', 'estoque_minimo', 'categoria', 'unidade', 'barra'];
        var PROD_COL_WIDTHS = {
            cod: 56,
            barra: 96,
            categoria: 112,
            unidade: 68,
            estoque: 74,
            estoque_minimo: 82,
            custo: 88,
            venda: 88,
            lucro: 76
        };
        var prodCardComFotoMobile = <?= $cardComFotoMobileInit ? 'true' : 'false' ?>;
        var prodCardComFotoDesktop = <?= $cardComFotoDesktopInit ? 'true' : 'false' ?>;
        var prodModoExibicao = <?= json_encode($modoExibicaoInit) ?>;
        var prodVisibleCols = <?= json_encode(array_values($colunasVisiveisInit)) ?>;
        var prodColOrder = <?= json_encode(array_values($ordemColunasInit)) ?>;
        var prodPrefsSaveTimer = null;

        function isViewportMobileProd() {
            return window.innerWidth <= 960;
        }
        function isCardFotoAtivoAtual() {
            return isViewportMobileProd() ? prodCardComFotoMobile : prodCardComFotoDesktop;
        }
        var prodWasMobileVp = isViewportMobileProd();

        $('#prodColsPopover, #modal-selecionar-variacao, #prodPhotoLightbox').appendTo('body');

        function aplicarOrdemColunasDOM() {
            var $tbl = $('#tabelaProdutos');
            var $theadRow = $tbl.find('thead tr').first();
            var $acoesTh = $theadRow.children('th.col-acoes').first();
            if ($theadRow.length) {
                for (var i = 0; i < prodColOrder.length; i++) {
                    var key = prodColOrder[i];
                    var $th = $theadRow.children('th[data-col-key="' + key + '"]').first();
                    if ($th.length) {
                        if ($acoesTh.length) {
                            $th.insertBefore($acoesTh);
                        } else {
                            $theadRow.append($th);
                        }
                    }
                }
            }

            $('#tabela-corpo tr[data-prod-id]').each(function () {
                var $tr = $(this);
                var $acoesTd = $tr.children('td.col-acoes').first();
                for (var j = 0; j < prodColOrder.length; j++) {
                    var k = prodColOrder[j];
                    var $td = $tr.children('td[data-col-key="' + k + '"]').first();
                    if ($td.length) {
                        if ($acoesTd.length) {
                            $td.insertBefore($acoesTd);
                        } else {
                            $tr.append($td);
                        }
                    }
                }
            });

            $('#produtos-mobile-cards .pm-card-metrics').each(function () {
                var $grid = $(this);
                for (var m = 0; m < prodColOrder.length; m++) {
                    var mk = prodColOrder[m];
                    var $tile = $grid.children('.pm-metric[data-col-key="' + mk + '"]').first();
                    if ($tile.length) {
                        $grid.append($tile);
                    }
                }
            });
        }

        function sincronizarOrdemPopover() {
            var $list = $('#prodColsPopList');
            if (!$list.length) return;
            for (var i = 0; i < prodColOrder.length; i++) {
                var $item = $list.children('.prod-cols-opt[data-col-key="' + prodColOrder[i] + '"]').first();
                if ($item.length) {
                    $list.append($item);
                }
            }
        }

        function lerOrdemPopoverAtual() {
            var novaOrdem = [];
            $('#prodColsPopList .prod-cols-opt[data-col-key]').each(function () {
                var k = $(this).attr('data-col-key');
                if (k && novaOrdem.indexOf(k) === -1) {
                    novaOrdem.push(k);
                }
            });
            for (var i = 0; i < PROD_COL_ORDER_DEFAULT.length; i++) {
                if (novaOrdem.indexOf(PROD_COL_ORDER_DEFAULT[i]) === -1) {
                    novaOrdem.push(PROD_COL_ORDER_DEFAULT[i]);
                }
            }
            return novaOrdem;
        }

        function salvarPreferenciasListaServidor() {
            $.ajax({
                url: '<?= site_url('produtos/salvar_preferencias_lista') ?>',
                type: 'POST',
                dataType: 'json',
                data: {
                    card_com_foto: prodCardComFotoMobile ? 1 : 0,
                    card_com_foto_mobile: prodCardComFotoMobile ? 1 : 0,
                    card_com_foto_desktop: prodCardComFotoDesktop ? 1 : 0,
                    modo_exibicao: prodModoExibicao,
                    colunas: prodVisibleCols.join(','),
                    ordem_colunas: prodColOrder.join(',')
                }
            });
        }
        function aplicarPreferenciasVisualizacao(deveSalvar) {
            var $root = $('#prodListRoot');
            var fotoAtiva = isCardFotoAtivoAtual();
            $root.toggleClass('has-card-photo', Boolean(fotoAtiva));
            $root.toggleClass('mode-cards', prodModoExibicao === 'cards');

            $('.prod-mode-btn').each(function () {
                $(this).toggleClass('is-active', $(this).attr('data-mode') === prodModoExibicao);
            });

            var $btnFoto = $('#btnToggleCardFoto');
            $btnFoto.toggleClass('is-active', Boolean(fotoAtiva))
                .attr('aria-pressed', fotoAtiva ? 'true' : 'false');
            $btnFoto.find('i').first()
                .toggleClass('bx-image', Boolean(fotoAtiva))
                .toggleClass('bx-image-alt', !fotoAtiva);

            var fixedSum = 78; // col-acoes fixa
            var visibleTableCols = 2; // col-nome e col-acoes sempre visíveis
            var visibleMetricsCount = 0;

            for (var i = 0; i < PROD_COL_KEYS.length; i++) {
                var key = PROD_COL_KEYS[i];
                var vis = prodVisibleCols.indexOf(key) !== -1;
                $root.toggleClass('prod-hide-col-' + key, !vis);
                if (vis) {
                    fixedSum += (PROD_COL_WIDTHS[key] || 84);
                    visibleTableCols++;
                    if (PROD_CARD_METRIC_KEYS.indexOf(key) !== -1) {
                        visibleMetricsCount++;
                    }
                }
            }

            $root.toggleClass('prod-hide-all-metrics', visibleMetricsCount === 0);
            $('#prodColsCountBadge').text(prodVisibleCols.length + '/' + PROD_COL_KEYS.length);

            var $tbl = $('#tabelaProdutos');
            if ($tbl.length) {
                $tbl.css('min-width', Math.max(460, fixedSum + 210) + 'px');
                $tbl.find('tr.prod-empty-row td').attr('colspan', visibleTableCols);
            }

            $('.prod-col-vis-chk').each(function () {
                $(this).prop('checked', prodVisibleCols.indexOf($(this).val()) !== -1);
            });

            if (deveSalvar) {
                clearTimeout(prodPrefsSaveTimer);
                prodPrefsSaveTimer = setTimeout(salvarPreferenciasListaServidor, 100);
            }
        }

        function fecharPopoverColunas() {
            $('#prodColsPopover').removeClass('open');
            $('#btnProdColunas').removeClass('is-active').attr('aria-expanded', 'false');
        }

        function posicionarPopoverColunas() {
            var btn = document.getElementById('btnProdColunas');
            var pop = document.getElementById('prodColsPopover');
            if (!btn || !pop) return;
            var rect = btn.getBoundingClientRect();
            var popW = Math.min(256, window.innerWidth - 16);
            pop.style.width = popW + 'px';
            var popH = pop.offsetHeight || 340;
            var left = Math.max(8, Math.min(window.innerWidth - popW - 8, rect.right - popW));
            var top = rect.bottom + 6;
            if (top + popH > window.innerHeight - 8) {
                top = Math.max(8, rect.top - popH - 6);
            }
            pop.style.left = left + 'px';
            pop.style.top = top + 'px';
        }

        $('.prod-mode-btn').on('click', function () {
            var novoModo = $(this).attr('data-mode') === 'cards' ? 'cards' : 'tabela';
            if (novoModo === prodModoExibicao) return;
            prodModoExibicao = novoModo;
            if (novoModo === 'tabela' && !isViewportMobileProd()) {
                prodCardComFotoDesktop = false;
            }
            aplicarPreferenciasVisualizacao(true);
        });

        $('#btnToggleCardFoto').on('click', function () {
            if (isViewportMobileProd()) {
                prodCardComFotoMobile = !prodCardComFotoMobile;
            } else {
                prodCardComFotoDesktop = !prodCardComFotoDesktop;
                if (prodCardComFotoDesktop) {
                    prodModoExibicao = 'cards';
                }
            }
            aplicarPreferenciasVisualizacao(true);
        });

        function abrirLightboxFotoProduto($card) {
            var $img = $card.find('.pm-card-photo').first();
            if (!$img.length) return;
            var src = $img.attr('src') || '';
            if (!src) return;
            var prodId = $card.attr('data-prod-id') || '';
            var prodNome = $card.attr('data-prod-nome') || 'Produto';
            $('#prodLightboxTitle').text((prodId ? ('#' + prodId + ' — ') : '') + prodNome);
            $('#prodLightboxImg').attr('src', src).attr('alt', prodNome);
            if (prodId) {
                $('#prodLightboxViewLink').attr('href', '<?= site_url('produtos/visualizar/') ?>' + prodId).show();
            } else {
                $('#prodLightboxViewLink').hide();
            }
            $('#prodPhotoLightbox').addClass('open');
            $('html, body').addClass('prod-modal-open');
        }

        function fecharLightboxFotoProduto() {
            $('#prodPhotoLightbox').removeClass('open');
            if (!$('.modal.in').length) {
                $('html, body').removeClass('prod-modal-open');
            }
        }

        $(document).on('click', '.pm-card-hero:not(.is-no-photo)', function (e) {
            if ($(e.target).closest('.pm-card-topbar, .btn-prod-dots, .prod-dots-menu, .prod-flag-badge').length) {
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            abrirLightboxFotoProduto($(this).closest('.pm-card'));
        });
        $('#btnFecharProdLightbox').on('click', fecharLightboxFotoProduto);
        $('#prodPhotoLightbox').on('click', function (e) {
            if (e.target === this) {
                fecharLightboxFotoProduto();
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            if ($('#prodPhotoLightbox').hasClass('open')) {
                e.preventDefault();
                e.stopPropagation();
                if (e.stopImmediatePropagation) e.stopImmediatePropagation();
                fecharLightboxFotoProduto();
                return;
            }
            if ($('#modal-selecionar-variacao').hasClass('open')) {
                e.preventDefault();
                e.stopPropagation();
                if (e.stopImmediatePropagation) e.stopImmediatePropagation();
                fecharModalSelecionarVariacao();
                return;
            }
            if ($('#prodColsPopover').hasClass('open')) {
                e.preventDefault();
                e.stopPropagation();
                if (e.stopImmediatePropagation) e.stopImmediatePropagation();
                fecharPopoverColunas();
            }
        }, true);

        $('#btnProdColunas').on('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $pop = $('#prodColsPopover');
            if ($pop.hasClass('open')) {
                fecharPopoverColunas();
                return;
            }
            if (window.MaposProdutoAcoes && window.MaposProdutoAcoes.fecharTodosMenusDots) {
                window.MaposProdutoAcoes.fecharTodosMenusDots();
            }
            $pop.addClass('open');
            $(this).addClass('is-active').attr('aria-expanded', 'true');
            posicionarPopoverColunas();
        });

        $(document).on('change', '.prod-col-vis-chk', function () {
            var selecionadas = [];
            $('.prod-col-vis-chk:checked').each(function () {
                selecionadas.push($(this).val());
            });
            prodVisibleCols = selecionadas;
            aplicarPreferenciasVisualizacao(true);
        });

        $('#btnResetProdCols').on('click', function () {
            prodVisibleCols = PROD_COL_DEFAULT.slice();
            prodColOrder = PROD_COL_ORDER_DEFAULT.slice();
            sincronizarOrdemPopover();
            aplicarOrdemColunasDOM();
            aplicarPreferenciasVisualizacao(true);
        });

        (function initDragDropColunas() {
            var popList = document.getElementById('prodColsPopList');
            if (!popList) return;
            var dragItem = null;
            var touchDragItem = null;

            function limparIndicadoresDrop() {
                var items = popList.querySelectorAll('.prod-cols-opt');
                for (var i = 0; i < items.length; i++) {
                    items[i].classList.remove('is-drop-before', 'is-drop-after');
                }
            }

            function concluirReordenacao() {
                prodColOrder = lerOrdemPopoverAtual();
                aplicarOrdemColunasDOM();
                aplicarPreferenciasVisualizacao(true);
            }

            popList.addEventListener('dragstart', function (e) {
                var opt = e.target.closest ? e.target.closest('.prod-cols-opt') : null;
                if (!opt) return;
                dragItem = opt;
                opt.classList.add('is-dragging');
                if (e.dataTransfer) {
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', opt.getAttribute('data-col-key') || '');
                }
            });

            popList.addEventListener('dragover', function (e) {
                if (!dragItem) return;
                e.preventDefault();
                var target = e.target.closest ? e.target.closest('.prod-cols-opt') : null;
                limparIndicadoresDrop();
                if (!target || target === dragItem) return;
                var rect = target.getBoundingClientRect();
                var after = (e.clientY - rect.top) > (rect.height / 2);
                target.classList.add(after ? 'is-drop-after' : 'is-drop-before');
            });

            popList.addEventListener('drop', function (e) {
                if (!dragItem) return;
                e.preventDefault();
                var target = e.target.closest ? e.target.closest('.prod-cols-opt') : null;
                limparIndicadoresDrop();
                if (target && target !== dragItem) {
                    var rect = target.getBoundingClientRect();
                    var after = (e.clientY - rect.top) > (rect.height / 2);
                    popList.insertBefore(dragItem, after ? target.nextSibling : target);
                    concluirReordenacao();
                }
                dragItem.classList.remove('is-dragging');
                dragItem = null;
            });

            popList.addEventListener('dragend', function () {
                if (dragItem) {
                    dragItem.classList.remove('is-dragging');
                    dragItem = null;
                }
                limparIndicadoresDrop();
            });

            popList.addEventListener('touchstart', function (e) {
                var handle = e.target.closest ? e.target.closest('.prod-col-drag-handle') : null;
                if (!handle) return;
                var opt = handle.closest('.prod-cols-opt');
                if (!opt) return;
                touchDragItem = opt;
                opt.classList.add('is-dragging');
                e.preventDefault();
            }, { passive: false });

            popList.addEventListener('touchmove', function (e) {
                if (!touchDragItem || !e.touches || !e.touches.length) return;
                e.preventDefault();
                var t = e.touches[0];
                var elem = document.elementFromPoint(t.clientX, t.clientY);
                var target = elem && elem.closest ? elem.closest('.prod-cols-opt') : null;
                if (target && target.parentNode === popList && target !== touchDragItem) {
                    var rect = target.getBoundingClientRect();
                    var after = (t.clientY - rect.top) > (rect.height / 2);
                    popList.insertBefore(touchDragItem, after ? target.nextSibling : target);
                }
            }, { passive: false });

            function finalizarTouchDrag() {
                if (!touchDragItem) return;
                touchDragItem.classList.remove('is-dragging');
                touchDragItem = null;
                concluirReordenacao();
            }
            popList.addEventListener('touchend', finalizarTouchDrag);
            popList.addEventListener('touchcancel', finalizarTouchDrag);
        })();

        (function initDragScrollMetricasCard() {
            var grid = document.getElementById('produtos-mobile-cards');
            if (!grid) return;
            var activeStrip = null;
            var startX = 0;
            var startScrollLeft = 0;
            var moved = false;
            var blockNextClick = false;

            grid.addEventListener('mousedown', function (e) {
                if (e.button !== 0) return;
                var strip = e.target.closest ? e.target.closest('.pm-card-metrics') : null;
                if (!strip || strip.scrollWidth <= strip.clientWidth + 2) return;
                activeStrip = strip;
                startX = e.clientX;
                startScrollLeft = strip.scrollLeft;
                moved = false;
            });

            document.addEventListener('mousemove', function (e) {
                if (!activeStrip) return;
                var dx = e.clientX - startX;
                if (!moved && Math.abs(dx) > 4) {
                    moved = true;
                    activeStrip.classList.add('is-dragging-strip');
                }
                if (moved) {
                    activeStrip.scrollLeft = startScrollLeft - dx;
                }
            });

            function endDragStrip() {
                if (!activeStrip) return;
                if (moved) {
                    blockNextClick = true;
                    setTimeout(function () { blockNextClick = false; }, 60);
                }
                activeStrip.classList.remove('is-dragging-strip');
                activeStrip = null;
                moved = false;
            }
            document.addEventListener('mouseup', endDragStrip);
            window.addEventListener('blur', endDragStrip);

            grid.addEventListener('click', function (e) {
                if (blockNextClick) {
                    e.preventDefault();
                    e.stopPropagation();
                    blockNextClick = false;
                }
            }, true);
        })();

        $(document).on('click', function (e) {
            if (!$(e.target).closest('#prodColsPopover, #btnProdColunas').length) {
                fecharPopoverColunas();
            }
        });

        function sincronizarViewportProdutos(forcar) {
            if ($('#prodColsPopover').hasClass('open')) {
                posicionarPopoverColunas();
            }
            var mobNow = isViewportMobileProd();
            if (forcar || mobNow !== prodWasMobileVp) {
                prodWasMobileVp = mobNow;
                aplicarPreferenciasVisualizacao(false);
            }
        }

        $(window).on('resize', function () {
            sincronizarViewportProdutos(false);
        });
        $(window).on('load pageshow', function () {
            sincronizarViewportProdutos(true);
        });
        if (window.matchMedia) {
            var prodMq = window.matchMedia('(max-width: 960px)');
            if (prodMq.addEventListener) {
                prodMq.addEventListener('change', function () {
                    sincronizarViewportProdutos(true);
                });
            } else if (prodMq.addListener) {
                prodMq.addListener(function () {
                    sincronizarViewportProdutos(true);
                });
            }
        }
        $(window).on('scroll', fecharPopoverColunas);

        sincronizarViewportProdutos(true);

        var PROD_PAGE_LIMIT = <?= (int) ($prod_limit ?? 50) ?>;
        var prodStartOffset = <?= (int) ($prod_offset_start ?? 0) ?>;
        var prodLoadedCount = <?= (int) ($results ? count($results) : 0) ?>;
        var prodTotal = <?= (int) ($prod_total ?? ($results ? count($results) : 0)) ?>;
        var prodHasMore = <?= ! empty($prod_has_more) ? 'true' : 'false' ?>;
        var prodIsLoading = false;
        var prodIsLoadingPrev = false;
        var prodRequestSeq = 0;
        var prodCurrentXhr = null;
        var prodPrevXhr = null;
        var prodLastResetQuery = $('#pesquisa').val().trim();
        var prodSortCol = <?= json_encode((string) ($ordenar_por ?? 'id')) ?>;
        var prodSortDir = <?= json_encode((string) ($ordem_dir ?? 'desc')) ?>;

        function sincronizarSortSelectMobile() {
            var $sel = $('#prodMobileSortSelect');
            if (!$sel.length) return;
            var key = prodSortCol + ':' + prodSortDir;
            if ($sel.find('option[value="' + key + '"]').length) {
                $sel.val(key);
            }
        }

        function atualizarBarraCarregamentoProdutos() {
            var $prevBar = $('#prodLoadPrevBar');
            if ($prevBar.length) {
                if (prodStartOffset > 0) {
                    $prevBar.show();
                    if (prodIsLoadingPrev) {
                        $('#prodLoadPrevSpinner').show();
                        $('#btnProdCarregarAnteriores').hide();
                    } else {
                        $('#prodLoadPrevSpinner').hide();
                        $('#btnProdCarregarAnteriores').show();
                    }
                } else {
                    $prevBar.hide();
                }
            }

            var $bar = $('#prodLoadMoreBar');
            if (!$bar.length) return;
            if (prodTotal <= 0 && !prodIsLoading) {
                $bar.hide();
                return;
            }
            $bar.show();
            var rotulo = prodTotal === 1 ? 'item' : 'itens';
            var infoTxt = prodStartOffset > 0
                ? ('Exibindo ' + (prodStartOffset + 1) + '–' + (prodStartOffset + prodLoadedCount) + ' de ' + prodTotal + ' ' + rotulo)
                : ('Exibindo ' + prodLoadedCount + ' de ' + prodTotal + ' ' + rotulo);
            $('#prodLoadMoreInfo').text(infoTxt);
            if (prodIsLoading) {
                $('#prodLoadMoreSpinner').show();
                $('#btnProdCarregarMais').hide();
            } else {
                $('#prodLoadMoreSpinner').hide();
                if (prodHasMore) {
                    $('#btnProdCarregarMais').show();
                } else {
                    $('#btnProdCarregarMais').hide();
                }
            }
        }

        function syncToggleSomenteLink() {
            var $link = $('#btnToggleSomenteInativos');
            if (!$link.length) return;
            var somente = $('#inputSomenteInativos').val() === '1';
            var q = $('#pesquisa').val().trim();
            var cat = $('#filtroCategoria').val() || '';
            var url = '<?= base_url() ?>index.php/produtos?somente_inativos=' + (somente ? '0&inativos=0' : '1') + '&pesquisa=' + encodeURIComponent(q);
            if (cat !== '') {
                url += '&categoria=' + encodeURIComponent(cat);
            }
            url += '&ordenar_por=' + encodeURIComponent(prodSortCol) + '&ordem_dir=' + encodeURIComponent(prodSortDir);
            $link.attr('href', url);
        }

        function removerLinhaMantendoPosicao($row) {
            if (!$row || !$row.length) return;
            var pid = $row.attr('data-prod-id') || String($row.attr('id') || '').replace('produto-row-', '').replace('produto-card-', '');
            var $rowDesk = pid ? $('#produto-row-' + pid) : $row;
            var $cardMob = pid ? $('#produto-card-' + pid) : $();
            var $prev = $rowDesk.prev('tr[id^="produto-row-"]');
            var $next = $rowDesk.next('tr[id^="produto-row-"]');
            var $vizinho = ($prev.length && $prev[0].getBoundingClientRect().top >= 0)
                ? $prev
                : ($next.length ? $next : $prev);
            $rowDesk.remove();
            $cardMob.remove();
            prodLoadedCount = Math.max(0, prodLoadedCount - 1);
            prodTotal = Math.max(0, prodTotal - 1);
            atualizarBarraCarregamentoProdutos();
            destacarLinhaTabela($vizinho);
            var $tbody = $('#tabela-corpo');
            var totalCols = $('#tabelaProdutos thead th').length || 11;
            if (!$tbody.find('tr').length) {
                $tbody.html('<tr class="prod-empty-row"><td colspan="' + totalCols + '">Nenhum Produto Cadastrado</td></tr>');
            }
            var $cardsGrid = $('#produtos-mobile-cards');
            if (!$cardsGrid.find('.pm-card').length) {
                $cardsGrid.html('<div class="pm-empty-state">Nenhum Produto Cadastrado</div>');
            }
        }

        if (window.MaposProdutoAcoes) {
            window.MaposProdutoAcoes.setCallbacks({
                onStockUpdated: function (resp, $row) {
                    if (!resp || !resp.produto) return;
                    var p = resp.produto;
                    var $targets = getParElementosProduto(p.id);
                    if (!$targets.length && $row && $row.length) {
                        $targets = $row;
                    }
                    if (!$targets.length) return;

                    $targets.find('a[href="#atualizar-estoque"]').attr('estoque', p.estoque);

                    if (resp.variacao && Array.isArray(p.variacoes)) {
                        $targets.attr('data-variacoes', JSON.stringify(p.variacoes));
                        var vidStr = String(resp.variacao.id);
                        $targets.each(function () {
                            var $el = $(this);
                            var $sel = $el.find('.prod-var-select');
                            var $opt = $sel.find('option[value="' + vidStr + '"]');
                            if ($opt.length) {
                                $opt.attr('data-estoque', resp.variacao.estoque);
                            }
                            if ($sel.val() === vidStr) {
                                var isSempre = parseInt(resp.variacao.controla_estoque, 10) === 0;
                                var estHtml = isSempre
                                    ? '<span class="badge-sempre-estoque" title="Sempre em Estoque">&infin;</span>'
                                    : escapeHtml(resp.variacao.estoque);
                                $el.find('td.col-estoque, .pm-val-estoque').html(estHtml);
                            }
                        });
                    } else if (!resp.variacao) {
                        $targets.find('td.col-estoque, .pm-val-estoque').text(p.estoque);
                    }

                    $targets.each(function () {
                        var $acoesRow = $(this).find('.prod-acoes-row');
                        $acoesRow.find('.prod-flag-badge').remove();
                        if (p.bandeira && p.bandeira.cor) {
                            var flagHtml = '<a href="<?= site_url('pedido_compra') ?>?focus_id=' + p.id + '" class="prod-flag-badge flag-' + escapeHtml(p.bandeira.cor) + '" title="' + escapeHtml(p.bandeira.titulo || '') + '"><i class="bx bxs-flag"></i></a>';
                            $acoesRow.prepend(flagHtml);
                        }
                    });
                    destacarLinhaTabela($targets.first());
                },
                onActiveToggled: function (resp, $row) {
                    if (!resp) return;
                    var $targets = getParElementosProduto(resp.id);
                    if (!$targets.length && $row && $row.length) {
                        $targets = $row;
                    }
                    if (!$targets.length) return;

                    var somenteInativos = $('#inputSomenteInativos').val() === '1';
                    var incluirInativos = $('#toggleInativos').is(':checked');
                    var agoraAtivo = parseInt(resp.ativo, 10) === 1;
                    var permanece = somenteInativos ? !agoraAtivo : (incluirInativos ? true : agoraAtivo);

                    if (!permanece) {
                        removerLinhaMantendoPosicao($targets.first());
                        return;
                    }

                    $targets.toggleClass('produto-inativo-row', !agoraAtivo);

                    // Desktop badge
                    var $rowDesk = $('#produto-row-' + resp.id);
                    var $nomeRow = $rowDesk.find('.produto-nome-row');
                    $nomeRow.find('.badge-inativo').remove();
                    if (!agoraAtivo) {
                        var $detBtn = $nomeRow.find('.btn-toggle-detalhe');
                        if ($detBtn.length) {
                            $detBtn.before('<span class="badge-inativo">Inativo</span>');
                        } else {
                            $nomeRow.append('<span class="badge-inativo">Inativo</span>');
                        }
                    }

                    // Mobile card badge
                    var $cardMob = $('#produto-card-' + resp.id);
                    var $topBadges = $cardMob.find('.pm-top-badges');
                    $topBadges.find('.badge-inativo').remove();
                    if (!agoraAtivo) {
                        $topBadges.append('<span class="badge-inativo">Inativo</span>');
                    }

                    var $toggleItem = $targets.find('.btn-prod-toggle-ativo');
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
                    destacarLinhaTabela($targets.first());
                },
                onDeleted: function (resp, $row) {
                    var pid = resp && resp.id ? resp.id : ($row && $row.length ? $row.attr('data-prod-id') : '0');
                    var $target = $('#produto-row-' + pid);
                    if (!$target.length && $row && $row.length) $target = $row;
                    removerLinhaMantendoPosicao($target);
                }
            });
        }

        // Alternar exibição sutil da descrição detalhada do produto
        $(document).on('click', '.btn-toggle-detalhe', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var btn = $(this);
            var box = btn.closest('.col-nome, .pm-card-body').find('.produto-detalhe-box').first();
            btn.toggleClass('active');
            box.slideToggle(150);
        });

        // Popup discreto e elegante para descrições longas ao passar o mouse
        var $hoverPopup = $('#produto-hover-popup');
        $(document).on('mouseenter', '.produto-nome-texto', function (e) {
            var el = this;
            var fullDesc = $(el).attr('data-full-desc') || $(el).text();
            var isTruncated = (el.scrollWidth > el.clientWidth) || (fullDesc && fullDesc.length > 42);
            if (!isTruncated || $(el).hasClass('pm-card-title')) {
                return;
            }
            $hoverPopup.text(fullDesc).fadeIn(120);
        }).on('mousemove', '.produto-nome-texto', function (e) {
            if ($hoverPopup.is(':visible')) {
                var left = e.clientX + 14;
                var top = e.clientY + 14;
                var popupWidth = $hoverPopup.outerWidth() || 320;
                var popupHeight = $hoverPopup.outerHeight() || 60;
                if (left + popupWidth > window.innerWidth - 12) {
                    left = Math.max(10, e.clientX - popupWidth - 10);
                }
                if (top + popupHeight > window.innerHeight - 12) {
                    top = Math.max(10, e.clientY - popupHeight - 10);
                }
                $hoverPopup.css({ left: left + 'px', top: top + 'px' });
            }
        }).on('mouseleave', '.produto-nome-texto', function () {
            $hoverPopup.hide();
        });

        function buildProdutoViewMeta(r) {
            var menuItens = window.MaposProdutoAcoes ? window.MaposProdutoAcoes.buildMenuHtml(r) : '';
            var controlaEstoque = (typeof r.controla_estoque === 'undefined' || parseInt(r.controla_estoque, 10) === 1);
            var estMin = Math.max(0, parseInt(r.estoqueMinimo, 10) || 0);
            var escapedDesc = escapeHtml(r.descricao);
            var attrDesc = escapedDesc.replace(/"/g, '&quot;');
            var bandeiraHtml = '';
            if (r.bandeira && r.bandeira.cor) {
                bandeiraHtml = '<a href="<?= site_url('pedido_compra') ?>?focus_id=' + r.id + '" class="prod-flag-badge flag-' + escapeHtml(r.bandeira.cor) + '" title="' + escapeHtml(r.bandeira.titulo || '') + '"><i class="bx bxs-flag"></i></a>';
            }
            var acoes = '<div class="prod-acoes-row">' +
                bandeiraHtml +
                '<div class="prod-dots-wrap">' +
                '<button type="button" class="btn-prod-dots" title="Ações do Produto"><i class="bx bx-dots-vertical-rounded"></i></button>' +
                '<div class="prod-dots-menu">' + menuItens + '</div>' +
                '</div>' +
                '</div>';

            var isAtivo = (typeof r.ativo === 'undefined' || parseInt(r.ativo, 10) === 1);
            var varsProd = (parseInt(r.tem_variacoes, 10) === 1 && Array.isArray(r.variacoes) && r.variacoes.length > 0) ? r.variacoes : [];
            var temVars = varsProd.length > 0;
            var varOptsHtml = '';
            if (temVars) {
                varOptsHtml += '<option value="" disabled selected hidden>Selecionar</option>';
                for (var vi = 0; vi < varsProd.length; vi++) {
                    var vp = varsProd[vi];
                    var pCompraVp = (vp.precoCompra !== null && typeof vp.precoCompra !== 'undefined') ? String(vp.precoCompra) : '';
                    var pCompraBrVp = vp.precoCompraBr || (pCompraVp !== '' ? formatarMoedaBr(vp.precoCompra) : '');
                    var pVendaNumVp = (typeof vp.precoVenda !== 'undefined') ? String(vp.precoVenda) : '0';
                    var pVendaBrVp = vp.precoVendaBr || formatarMoedaBr(vp.precoVenda);
                    var ctrlVp = (typeof vp.controla_estoque === 'undefined' || parseInt(vp.controla_estoque, 10) === 1) ? 1 : 0;
                    var estVp = ctrlVp === 0 ? 0 : (parseInt(vp.estoque, 10) || 0);
                    varOptsHtml += '<option value="' + escapeHtml(vp.id) + '"' +
                        ' data-compra-num="' + escapeHtml(pCompraVp).replace(/"/g, '&quot;') + '"' +
                        ' data-compra="' + escapeHtml(pCompraBrVp).replace(/"/g, '&quot;') + '"' +
                        ' data-preco-num="' + escapeHtml(pVendaNumVp).replace(/"/g, '&quot;') + '"' +
                        ' data-preco="' + escapeHtml(pVendaBrVp).replace(/"/g, '&quot;') + '"' +
                        ' data-estoque="' + estVp + '"' +
                        ' data-ctrl="' + ctrlVp + '">' + escapeHtml(vp.nome) + '</option>';
                }
            }

            var precoCompraNum = parseFloat(r.precoCompra) || 0;
            var precoVendaNum = typeof r.precoVendaNum !== 'undefined' ? (parseFloat(r.precoVendaNum) || 0) : (parseFloat(String(r.precoVenda || '0').replace(/\./g, '').replace(',', '.')) || 0);
            var precoCompraBr = r.precoCompraBr || formatarMoedaBr(precoCompraNum);
            var precoVendaBr = r.precoVenda || formatarMoedaBr(precoVendaNum);
            var categoriaRaw = $.trim(r.categoria || '');
            var unidadeRaw = $.trim(r.unidade || '');
            var codBarraRaw = String(r.codDeBarra || '');

            return {
                r: r,
                acoes: acoes,
                isAtivo: isAtivo,
                controlaEstoque: controlaEstoque,
                estMin: estMin,
                escapedDesc: escapedDesc,
                attrDesc: attrDesc,
                varsProd: varsProd,
                temVars: temVars,
                varOptsHtml: varOptsHtml,
                varsAttr: temVars ? ' data-variacoes="' + escapeHtml(JSON.stringify(varsProd)).replace(/"/g, '&quot;') + '"' : '',
                temDetalhe: Boolean(r.descricao_detalhada && $.trim(r.descricao_detalhada) !== ''),
                detalheEsc: escapeHtml(r.descricao_detalhada || ''),
                precoCompraNum: precoCompraNum,
                precoVendaNum: precoVendaNum,
                precoCompraBr: escapeHtml(precoCompraBr),
                precoVendaBr: escapeHtml(precoVendaBr),
                categoriaHtml: categoriaRaw !== '' ? escapeHtml(categoriaRaw) : '&mdash;',
                categoriaTitle: escapeHtml(categoriaRaw).replace(/"/g, '&quot;'),
                unidadeHtml: unidadeRaw !== '' ? escapeHtml(unidadeRaw) : '&mdash;',
                codBarraHtml: codBarraRaw !== '' ? escapeHtml(codBarraRaw) : '&mdash;',
                codBarraTitle: escapeHtml(codBarraRaw).replace(/"/g, '&quot;'),
                fotoUrl: String(r.foto_url || '')
            };
        }

        function montarLinhaProduto(r, metaObj) {
            var m = metaObj || buildProdutoViewMeta(r);
            var rowClass = m.isAtivo ? '' : ' class="produto-inativo-row"';

            var nomeHtml = '<div class="produto-nome-row">';
            <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')): ?>
                nomeHtml += '<a href="<?= base_url() ?>index.php/produtos/editar/' + r.id + '" class="produto-nome-texto" data-full-desc="' + m.attrDesc + '" title="Clique para editar">' + m.escapedDesc + '</a>';
            <?php else: ?>
                nomeHtml += '<span class="produto-nome-texto" data-full-desc="' + m.attrDesc + '">' + m.escapedDesc + '</span>';
            <?php endif; ?>
            if (m.temVars) {
                nomeHtml += '<select class="prod-var-select" aria-label="Selecionar variação" title="Selecione para ver preços e estoque">' + m.varOptsHtml + '</select>';
            }
            if (!m.isAtivo) {
                nomeHtml += '<span class="badge-inativo">Inativo</span>';
            }
            if (m.temDetalhe) {
                nomeHtml += '<button type="button" class="btn-toggle-detalhe" title="Mostrar ou ocultar descrição detalhada"><i class="bx bx-chevron-down"></i></button>';
            }
            nomeHtml += '</div>';
            if (m.temDetalhe) {
                nomeHtml += '<div class="produto-detalhe-box">' + m.detalheEsc + '</div>';
            }

            var estoqueHtml = m.temVars
                ? '<button type="button" class="prod-estoque-selecionar" title="Clique para selecionar e ver o estoque individual">&mdash;</button>'
                : (m.controlaEstoque ? r.estoque : '<span class="badge-sempre-estoque" title="Sempre em Estoque">&infin;</span>');
            var estMinHtml = m.controlaEstoque ? m.estMin : '<span class="badge-sempre-estoque" title="Sempre em Estoque">&infin;</span>';
            var custoHtml = m.temVars
                ? '<button type="button" class="prod-var-pick-btn is-muted" title="Clique para escolher a variação">&mdash;</button>'
                : m.precoCompraBr;
            var precoCellHtml = m.temVars
                ? '<button type="button" class="prod-preco-selecionar" title="Clique para escolher a variação">Selecionar</button>'
                : m.precoVendaBr;
            var lucroHtml = m.temVars
                ? '<button type="button" class="prod-var-pick-btn is-muted" title="Clique para escolher a variação">&mdash;</button>'
                : formatarLucroInfoHtml(m.precoCompraNum, m.precoVendaNum);

            var tdsPorCol = {
                cod: '<td class="col-cod" data-col-key="cod">' + r.id + '</td>',
                barra: '<td class="col-barra" data-col-key="barra" title="' + m.codBarraTitle + '">' + m.codBarraHtml + '</td>',
                nome: '<td class="col-nome" data-col-key="nome">' + nomeHtml + '</td>',
                categoria: '<td class="col-categoria" data-col-key="categoria" title="' + m.categoriaTitle + '">' + m.categoriaHtml + '</td>',
                unidade: '<td class="col-unidade" data-col-key="unidade">' + m.unidadeHtml + '</td>',
                estoque: '<td class="col-estoque" data-col-key="estoque">' + estoqueHtml + '</td>',
                estoque_minimo: '<td class="col-estoque_minimo" data-col-key="estoque_minimo">' + estMinHtml + '</td>',
                custo: '<td class="col-custo" data-col-key="custo">' + custoHtml + '</td>',
                venda: '<td class="col-venda col-preco" data-col-key="venda">' + precoCellHtml + '</td>',
                lucro: '<td class="col-lucro" data-col-key="lucro">' + lucroHtml + '</td>'
            };

            var colsRowHtml = '';
            for (var cIdx = 0; cIdx < prodColOrder.length; cIdx++) {
                var cKey = prodColOrder[cIdx];
                if (tdsPorCol[cKey]) {
                    colsRowHtml += tdsPorCol[cKey];
                }
            }

            return '<tr id="produto-row-' + r.id + '"' + rowClass + ' data-prod-id="' + r.id + '" data-prod-nome="' + m.attrDesc + '"' + m.varsAttr + '>' +
                colsRowHtml +
                '<td class="col-acoes">' + m.acoes + '</td></tr>';
        }

        function montarCardProdutoMobile(r, metaObj) {
            var m = metaObj || buildProdutoViewMeta(r);
            var cls = 'pm-card' + (m.isAtivo ? '' : ' produto-inativo-row');
            var hasPhoto = m.fotoUrl !== '';
            var heroHtml = '<div class="pm-card-hero' + (hasPhoto ? '' : ' is-no-photo') + '">';
            if (hasPhoto) {
                heroHtml += '<img class="pm-card-photo" src="' + escapeHtml(m.fotoUrl) + '" alt="' + m.attrDesc + '" loading="lazy" decoding="async" onerror="var p=this.parentNode;if(p){p.classList.add(\'is-no-photo\');p.innerHTML=\'<div class=pm-card-no-photo-icon><i class=\\\'bx bx-image-alt\\\'></i></div>\';}">';
                heroHtml += '<span class="pm-photo-zoom-hint" aria-hidden="true"><i class="bx bx-zoom-in"></i></span>';
            } else {
                heroHtml += '<div class="pm-card-no-photo-icon"><i class="bx bx-image-alt"></i></div>';
            }
            heroHtml += '</div>';

            var topBarHtml = '<div class="pm-card-topbar">' +
                '<div class="pm-top-badges">' +
                '<span class="pm-id-pill pm-field-cod">#' + r.id + '</span>' +
                (!m.isAtivo ? '<span class="badge-inativo">Inativo</span>' : '') +
                '</div>' +
                m.acoes +
                '</div>';

            var titleHtml = '<div class="pm-card-title-row">';
            <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')): ?>
                titleHtml += '<a href="<?= base_url() ?>index.php/produtos/editar/' + r.id + '" class="produto-nome-texto pm-card-title" data-full-desc="' + m.attrDesc + '">' + m.escapedDesc + '</a>';
            <?php else: ?>
                titleHtml += '<span class="produto-nome-texto pm-card-title" data-full-desc="' + m.attrDesc + '">' + m.escapedDesc + '</span>';
            <?php endif; ?>
            if (m.temDetalhe) {
                titleHtml += '<button type="button" class="btn-toggle-detalhe" title="Mostrar ou ocultar descrição detalhada"><i class="bx bx-chevron-down"></i></button>';
            }
            titleHtml += '</div>';
            if (m.temDetalhe) {
                titleHtml += '<div class="produto-detalhe-box">' + m.detalheEsc + '</div>';
            }
            if (m.temVars) {
                titleHtml += '<div class="pm-var-wrap"><select class="prod-var-select pm-var-select" aria-label="Selecionar variação">' + m.varOptsHtml + '</select></div>';
            }

            var vendaCardVal = m.temVars
                ? '<button type="button" class="prod-preco-selecionar">Selecionar</button>'
                : ('R$ ' + m.precoVendaBr);
            var custoCardVal = m.temVars
                ? '<button type="button" class="prod-var-pick-btn is-muted">Selecionar</button>'
                : ('R$ ' + m.precoCompraBr);
            var lucroCardVal = m.temVars
                ? '<button type="button" class="prod-var-pick-btn is-muted">&mdash;</button>'
                : formatarLucroInfoHtml(m.precoCompraNum, m.precoVendaNum);
            var estoqueCardVal = m.temVars
                ? '<button type="button" class="prod-estoque-selecionar">Selecionar</button>'
                : (m.controlaEstoque ? r.estoque : '<span class="badge-sempre-estoque" title="Sempre em Estoque">&infin;</span>');
            var estMinCardVal = m.controlaEstoque ? m.estMin : '<span class="badge-sempre-estoque" title="Sempre em Estoque">&infin;</span>';

            var metricasPorCol = {
                venda: '<div class="pm-metric is-highlight pm-field-venda" data-col-key="venda"><span class="pm-metric-label">Venda</span><div class="pm-metric-val pm-val-venda">' + vendaCardVal + '</div></div>',
                custo: '<div class="pm-metric pm-field-custo" data-col-key="custo"><span class="pm-metric-label">Custo</span><div class="pm-metric-val pm-val-custo">' + custoCardVal + '</div></div>',
                lucro: '<div class="pm-metric pm-field-lucro" data-col-key="lucro"><span class="pm-metric-label">Lucro</span><div class="pm-metric-val pm-val-lucro">' + lucroCardVal + '</div></div>',
                estoque: '<div class="pm-metric pm-field-estoque" data-col-key="estoque"><span class="pm-metric-label">Estoque</span><div class="pm-metric-val pm-val-estoque">' + estoqueCardVal + '</div></div>',
                estoque_minimo: '<div class="pm-metric pm-field-estoque_minimo" data-col-key="estoque_minimo"><span class="pm-metric-label">Est. Mínimo</span><div class="pm-metric-val pm-val-estoque-minimo">' + estMinCardVal + '</div></div>',
                categoria: '<div class="pm-metric pm-field-categoria" data-col-key="categoria"><span class="pm-metric-label">Categoria</span><div class="pm-metric-val pm-val-categoria">' + m.categoriaHtml + '</div></div>',
                unidade: '<div class="pm-metric pm-field-unidade" data-col-key="unidade"><span class="pm-metric-label">Unidade</span><div class="pm-metric-val pm-val-unidade">' + m.unidadeHtml + '</div></div>',
                barra: '<div class="pm-metric pm-field-barra" data-col-key="barra"><span class="pm-metric-label">Cód. Barras</span><div class="pm-metric-val pm-val-barra">' + m.codBarraHtml + '</div></div>'
            };

            var metricsInnerHtml = '';
            for (var mIdx = 0; mIdx < prodColOrder.length; mIdx++) {
                var mKey = prodColOrder[mIdx];
                if (metricasPorCol[mKey]) {
                    metricsInnerHtml += metricasPorCol[mKey];
                }
            }
            var metricsHtml = '<div class="pm-card-metrics">' + metricsInnerHtml + '</div>';

            return '<article id="produto-card-' + r.id + '" class="' + cls + '" data-prod-id="' + r.id + '" data-prod-nome="' + m.attrDesc + '"' + m.varsAttr + '>' +
                heroHtml +
                topBarHtml +
                '<div class="pm-card-body">' + titleHtml + metricsHtml + '</div>' +
                '</article>';
        }

        function verificarCarregamentoProximo() {
            if (!prodHasMore || prodIsLoading) return;
            var bar = document.getElementById('prodLoadMoreBar');
            if (!bar || bar.style.display === 'none') return;
            var rect = bar.getBoundingClientRect();
            var vh = window.innerHeight || document.documentElement.clientHeight || 800;
            if (rect.top <= vh + 300) {
                carregarProdutos('append');
            }
        }

        function carregarProdutos(modo) {
            var op = modo || 'reset';
            if (op === 'append' && (!prodHasMore || prodIsLoading)) return;
            if (op === 'prepend' && (prodStartOffset <= 0 || prodIsLoadingPrev)) return;

            var q = $('#pesquisa').val().trim();
            var categoria = $('#filtroCategoria').val() || '';
            var inativos = $('#toggleInativos').is(':checked') ? 1 : 0;
            var somenteInativos = $('#inputSomenteInativos').val() === '1' ? 1 : 0;

            var reqOffset = 0;
            var reqLimit = PROD_PAGE_LIMIT;
            var mySeq = prodRequestSeq;

            if (op === 'reset') {
                if (prodCurrentXhr && prodCurrentXhr.readyState !== 4) {
                    prodCurrentXhr.abort();
                }
                if (prodPrevXhr && prodPrevXhr.readyState !== 4) {
                    prodPrevXhr.abort();
                }
                mySeq = (++prodRequestSeq);
                prodIsLoading = true;
                prodIsLoadingPrev = false;
                prodStartOffset = 0;
                prodLastResetQuery = q;
                syncToggleSomenteLink();
            } else if (op === 'append') {
                prodIsLoading = true;
                reqOffset = prodStartOffset + prodLoadedCount;
            } else if (op === 'prepend') {
                prodIsLoadingPrev = true;
                reqLimit = Math.min(PROD_PAGE_LIMIT, prodStartOffset);
                reqOffset = Math.max(0, prodStartOffset - reqLimit);
            }

            atualizarBarraCarregamentoProdutos();

            var xhrProd = $.ajax({
                url: '<?= site_url('produtos/pesquisar') ?>',
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: {
                    q: q,
                    categoria: categoria,
                    inativos: inativos,
                    somente_inativos: somenteInativos,
                    ordenar_por: prodSortCol,
                    ordem_dir: prodSortDir,
                    limit: reqLimit,
                    offset: reqOffset,
                    _: Date.now()
                }
            }).done(function (data) {
                if (op === 'prepend') {
                    prodPrevXhr = null;
                } else {
                    prodCurrentXhr = null;
                }
                if (mySeq !== prodRequestSeq) return;
                if (op === 'prepend') {
                    prodIsLoadingPrev = false;
                } else {
                    prodIsLoading = false;
                }

                var $tbody = $('#tabela-corpo');
                var $cardsGrid = $('#produtos-mobile-cards');
                var itens = (data && Array.isArray(data.result)) ? data.result : [];
                var totalResp = (data && typeof data.total !== 'undefined') ? parseInt(data.total, 10) : itens.length;
                if (isNaN(totalResp)) totalResp = itens.length;
                var totalCols = $('#tabelaProdutos thead th').length || 11;

                if (op === 'reset') {
                    $tbody.empty();
                    $cardsGrid.empty();
                    if (!itens.length) {
                        $tbody.html('<tr class="prod-empty-row"><td colspan="' + totalCols + '">Nenhum resultado encontrado</td></tr>');
                        $cardsGrid.html('<div class="pm-empty-state">Nenhum resultado encontrado</div>');
                        prodLoadedCount = 0;
                        prodTotal = 0;
                        prodHasMore = false;
                        atualizarBarraCarregamentoProdutos();
                        return;
                    }
                    var htmlReset = [];
                    var cardsReset = [];
                    for (var i = 0; i < itens.length; i++) {
                        var metaR = buildProdutoViewMeta(itens[i]);
                        htmlReset.push(montarLinhaProduto(itens[i], metaR));
                        cardsReset.push(montarCardProdutoMobile(itens[i], metaR));
                    }
                    $tbody.html(htmlReset.join(''));
                    $cardsGrid.html(cardsReset.join(''));
                    prodStartOffset = 0;
                    prodLoadedCount = itens.length;
                    prodTotal = totalResp;
                    prodHasMore = Boolean(data.has_more) && itens.length > 0;
                    atualizarBarraCarregamentoProdutos();
                    if (prodHasMore) {
                        setTimeout(verificarCarregamentoProximo, 80);
                    }
                } else if (op === 'append') {
                    var appended = 0;
                    var htmlAppend = [];
                    var cardsAppend = [];
                    for (var j = 0; j < itens.length; j++) {
                        if (!document.getElementById('produto-row-' + itens[j].id)) {
                            var metaA = buildProdutoViewMeta(itens[j]);
                            htmlAppend.push(montarLinhaProduto(itens[j], metaA));
                            cardsAppend.push(montarCardProdutoMobile(itens[j], metaA));
                            appended++;
                        }
                    }
                    if (htmlAppend.length) {
                        $tbody.append(htmlAppend.join(''));
                        $cardsGrid.append(cardsAppend.join(''));
                    }
                    prodLoadedCount += appended;
                    prodTotal = totalResp;
                    prodHasMore = Boolean(data.has_more) && itens.length > 0;
                    atualizarBarraCarregamentoProdutos();
                    if (prodHasMore && appended > 0) {
                        setTimeout(verificarCarregamentoProximo, 80);
                    }
                } else if (op === 'prepend') {
                    var prevScrollHeight = document.documentElement.scrollHeight;
                    var prevScrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
                    var prepended = 0;
                    var htmlPre = [];
                    var cardsPre = [];
                    for (var k = 0; k < itens.length; k++) {
                        if (!document.getElementById('produto-row-' + itens[k].id)) {
                            var metaP = buildProdutoViewMeta(itens[k]);
                            htmlPre.push(montarLinhaProduto(itens[k], metaP));
                            cardsPre.push(montarCardProdutoMobile(itens[k], metaP));
                            prepended++;
                        }
                    }
                    if (htmlPre.length) {
                        $tbody.prepend(htmlPre.join(''));
                        $cardsGrid.prepend(cardsPre.join(''));
                    }
                    prodStartOffset = reqOffset;
                    prodLoadedCount += prepended;
                    prodTotal = totalResp;
                    atualizarBarraCarregamentoProdutos();
                    var heightDiff = document.documentElement.scrollHeight - prevScrollHeight;
                    if (heightDiff > 0) {
                        window.scrollTo(0, prevScrollY + heightDiff);
                    }
                }
            }).fail(function (xhr, status) {
                if (op === 'prepend') {
                    if (prodPrevXhr === xhr) prodPrevXhr = null;
                } else {
                    if (prodCurrentXhr === xhr) prodCurrentXhr = null;
                }
                if (status === 'abort') return;
                if (mySeq !== prodRequestSeq) return;
                if (op === 'prepend') {
                    prodIsLoadingPrev = false;
                } else {
                    prodIsLoading = false;
                }
                atualizarBarraCarregamentoProdutos();
                if (xhr && xhr.status === 401) return;
                showProdToast('Falha ao consultar produtos. Tente novamente.', 'error');
            });

            if (op === 'prepend') {
                prodPrevXhr = xhrProd;
            } else {
                prodCurrentXhr = xhrProd;
            }
        }

        $('#btnProdCarregarMais').on('click', function () {
            carregarProdutos('append');
        });
        $('#btnProdCarregarAnteriores').on('click', function () {
            carregarProdutos('prepend');
        });

        var loadMoreBarEl = document.getElementById('prodLoadMoreBar');
        if (loadMoreBarEl && 'IntersectionObserver' in window) {
            var prodObserver = new IntersectionObserver(function (entries) {
                for (var i = 0; i < entries.length; i++) {
                    if (entries[i].isIntersecting) {
                        verificarCarregamentoProximo();
                        break;
                    }
                }
            }, {
                root: null,
                rootMargin: '300px 0px',
                threshold: 0
            });
            prodObserver.observe(loadMoreBarEl);
        }

        var prodScrollTicking = false;
        $(window).on('scroll resize', function () {
            if (!prodScrollTicking) {
                prodScrollTicking = true;
                window.requestAnimationFrame(function () {
                    prodScrollTicking = false;
                    verificarCarregamentoProximo();
                });
            }
        });

        // Busca inteligente em tempo real, filtro de categoria e alternância da chave de Inativos
        var debounceTimer;
        $('#pesquisa').on('input search', function () {
            clearTimeout(debounceTimer);
            var q = $(this).val().trim();
            if (q === prodLastResetQuery && (!prodCurrentXhr || prodCurrentXhr.readyState === 4)) {
                return;
            }
            if (q.length > 0 && q.length < 2 && !/^\d+$/.test(q)) {
                return;
            }
            debounceTimer = setTimeout(function () {
                carregarProdutos('reset');
            }, 300);
        });

        $('#pesquisa').on('mapos:barcode-scanned', function () {
            clearTimeout(debounceTimer);
            carregarProdutos('reset');
        });

        function recuperarEstadoBuscaProdutos() {
            clearTimeout(debounceTimer);
            if (prodIsLoading && (!prodCurrentXhr || prodCurrentXhr.readyState === 4)) {
                prodIsLoading = false;
                atualizarBarraCarregamentoProdutos();
            }
            if (prodIsLoadingPrev && (!prodPrevXhr || prodPrevXhr.readyState === 4)) {
                prodIsLoadingPrev = false;
                atualizarBarraCarregamentoProdutos();
            }
        }

        $(window).on('pageshow', function (e) {
            if (e.originalEvent && e.originalEvent.persisted) {
                if (prodCurrentXhr && prodCurrentXhr.readyState !== 4) prodCurrentXhr.abort();
                if (prodPrevXhr && prodPrevXhr.readyState !== 4) prodPrevXhr.abort();
                prodCurrentXhr = null;
                prodPrevXhr = null;
                prodIsLoading = false;
                prodIsLoadingPrev = false;
                atualizarBarraCarregamentoProdutos();
                return;
            }
            recuperarEstadoBuscaProdutos();
        });
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') {
                recuperarEstadoBuscaProdutos();
            }
        });

        $('#toggleInativos, #filtroCategoria').on('change', function () {
            if ($(this).is('#toggleInativos') && !$(this).is(':checked')) {
                $('#inputSomenteInativos').val('0');
            }
            clearTimeout(debounceTimer);
            carregarProdutos('reset');
        });

        $('#formBuscaProdutos').on('submit', function (e) {
            e.preventDefault();
            clearTimeout(debounceTimer);
            carregarProdutos('reset');
        });

        $(document).on('click', '.prod-th-sort', function () {
            var $btn = $(this);
            var col = $btn.attr('data-sort') || 'id';
            var defDir = $btn.attr('data-default-dir') || 'asc';

            if (prodSortCol === col) {
                prodSortDir = (prodSortDir === 'asc') ? 'desc' : 'asc';
            } else {
                prodSortCol = col;
                prodSortDir = defDir;
            }

            $('.prod-th-sort').removeClass('is-asc is-desc').closest('th').attr('aria-sort', 'none');
            $btn.addClass('is-' + prodSortDir).closest('th').attr('aria-sort', prodSortDir === 'asc' ? 'ascending' : 'descending');
            sincronizarSortSelectMobile();

            syncToggleSomenteLink();
            clearTimeout(debounceTimer);
            carregarProdutos('reset');
        });

        $('#prodMobileSortSelect').on('change', function () {
            var parts = String($(this).val() || 'id:desc').split(':');
            prodSortCol = parts[0] || 'id';
            prodSortDir = parts[1] === 'asc' ? 'asc' : 'desc';

            $('.prod-th-sort').removeClass('is-asc is-desc').closest('th').attr('aria-sort', 'none');
            var $btnDesk = $('.prod-th-sort[data-sort="' + prodSortCol + '"]');
            if ($btnDesk.length) {
                $btnDesk.addClass('is-' + prodSortDir).closest('th').attr('aria-sort', prodSortDir === 'asc' ? 'ascending' : 'descending');
            }

            syncToggleSomenteLink();
            clearTimeout(debounceTimer);
            carregarProdutos('reset');
        });

        var $varPickRowAtual = null;

        function fecharModalSelecionarVariacao() {
            $('#modal-selecionar-variacao').removeClass('open');
            $varPickRowAtual = null;
        }

        function abrirModalSelecionarVariacao($container) {
            if (!$container || !$container.length) return;
            var rawJson = $container.attr('data-variacoes') || '[]';
            var vars = [];
            try {
                vars = JSON.parse(rawJson);
            } catch (e) {
                vars = [];
            }
            if (!Array.isArray(vars) || !vars.length) return;

            $varPickRowAtual = $container;
            var prodId = $container.attr('data-prod-id') || String($container.attr('id') || '').replace('produto-row-', '').replace('produto-card-', '');
            var prodNome = $container.attr('data-prod-nome') || 'Produto';
            var selectedVal = String($container.find('.prod-var-select').val() || '');

            $('#varPickModalTitle').text('#' + prodId + ' — ' + prodNome);
            var $list = $('#varPickList').empty();

            $.each(vars, function (_, v) {
                var idStr = String(v.id);
                var isSelected = (selectedVal !== '' && selectedVal === idStr);
                var ctrl = (typeof v.controla_estoque === 'undefined' || parseInt(v.controla_estoque, 10) === 1) ? 1 : 0;
                var est = parseInt(v.estoque, 10) || 0;
                var stockClass = 'var-pick-stock';
                var stockText = 'Estoque: ' + est;
                if (ctrl === 0) {
                    stockClass += ' is-always';
                    stockText = 'Sempre em estoque';
                } else if (est <= 0) {
                    stockClass += ' is-zero';
                    stockText = 'Sem estoque (' + est + ')';
                }

                var $btn = $('<button type="button" class="var-pick-item' + (isSelected ? ' is-selected' : '') + '"></button>')
                    .attr('data-var-id', idStr);
                $btn.append(
                    $('<div class="var-pick-info"></div>')
                        .append($('<span class="var-pick-name"></span>').text(v.nome || ''))
                        .append($('<span></span>').addClass(stockClass).text(stockText))
                );
                $btn.append($('<span class="var-pick-price"></span>').text('R$ ' + (v.precoVendaBr || '0,00')));
                $list.append($btn);
            });

            $('#modal-selecionar-variacao').addClass('open');
        }

        $(document).on('change', '.prod-var-select', function () {
            var $sel = $(this);
            var valStr = String($sel.val() || '');
            var $container = $sel.closest('tr[id^="produto-row-"], .pm-card[id^="produto-card-"]');
            if (!$container.length) return;
            var prodId = $container.attr('data-prod-id') || String($container.attr('id') || '').replace('produto-row-', '').replace('produto-card-', '');
            var $targets = prodId ? getParElementosProduto(prodId) : $container;

            $targets.find('.prod-var-select').each(function () {
                if ($(this).val() !== valStr) {
                    $(this).val(valStr);
                }
            });

            var $opt = $sel.find('option:selected');
            var preco = $opt.attr('data-preco') || '';
            var precoNum = $opt.attr('data-preco-num') || '0';
            var compra = $opt.attr('data-compra') || '';
            var compraNum = $opt.attr('data-compra-num') || '';
            var est = $opt.attr('data-estoque');
            var ctrl = $opt.attr('data-ctrl');

            $targets.each(function () {
                var $el = $(this);
                var isCard = $el.hasClass('pm-card');
                var $celVenda = $el.find(isCard ? '.pm-val-venda' : 'td.col-venda');
                var $celCusto = $el.find(isCard ? '.pm-val-custo' : 'td.col-custo');
                var $celLucro = $el.find(isCard ? '.pm-val-lucro' : 'td.col-lucro');
                var $celEstoque = $el.find(isCard ? '.pm-val-estoque' : 'td.col-estoque');

                if (valStr && preco !== '') {
                    var precoLabel = isCard ? ('R$ ' + preco) : preco;
                    var custoLabel = compra !== '' ? (isCard ? ('R$ ' + compra) : compra) : '&mdash;';
                    $celVenda.html('<button type="button" class="prod-preco-var-btn" title="Clique para trocar a variação">' + escapeHtml(precoLabel) + '</button>');
                    $celCusto.html(compra !== '' ? escapeHtml(custoLabel) : '&mdash;');
                    $celLucro.html(compraNum !== '' ? formatarLucroInfoHtml(compraNum, precoNum) : '<span class="prod-lucro-pill is-zero">&mdash;</span>');
                    if (parseInt(ctrl, 10) === 0) {
                        $celEstoque.html('<span class="badge-sempre-estoque" title="Sempre em Estoque">&infin;</span>');
                    } else {
                        $celEstoque.text(est !== undefined ? est : '0');
                    }
                } else {
                    $celVenda.html('<button type="button" class="prod-preco-selecionar" title="Clique para escolher a variação">Selecionar</button>');
                    $celCusto.html('<button type="button" class="prod-var-pick-btn is-muted" title="Clique para escolher a variação">' + (isCard ? 'Selecionar' : '&mdash;') + '</button>');
                    $celLucro.html('<button type="button" class="prod-var-pick-btn is-muted" title="Clique para escolher a variação">&mdash;</button>');
                    $celEstoque.html('<button type="button" class="prod-estoque-selecionar" title="Clique para selecionar e ver o estoque individual">' + (isCard ? 'Selecionar' : '&mdash;') + '</button>');
                }
            });
        });

        $(document).on('click', '.prod-preco-selecionar, .prod-preco-var-btn, .prod-estoque-selecionar, .prod-var-pick-btn', function (e) {
            e.preventDefault();
            e.stopPropagation();
            abrirModalSelecionarVariacao($(this).closest('tr[id^="produto-row-"], .pm-card[id^="produto-card-"]'));
        });

        $(document).on('click', '#varPickList .var-pick-item', function () {
            var vid = $(this).attr('data-var-id');
            if ($varPickRowAtual && $varPickRowAtual.length && vid) {
                $varPickRowAtual.find('.prod-var-select').val(String(vid)).trigger('change');
            }
            fecharModalSelecionarVariacao();
        });

        $('#btnFecharVarPick').on('click', fecharModalSelecionarVariacao);
        $('#modal-selecionar-variacao').on('click', function (e) {
            if (e.target === this) {
                fecharModalSelecionarVariacao();
            }
        });

        /* ── PDF Personalizável de Produtos ── */
        $('#modal-pdf-produtos').appendTo('body');

        $('#modal-pdf-produtos, #modal-etiquetas, #atualizar-estoque, #modal-excluir').on('show show.bs.modal shown shown.bs.modal', function () {
            $('html, body').addClass('prod-modal-open');
        }).on('hide hide.bs.modal hidden hidden.bs.modal', function () {
            setTimeout(function () {
                if (!$('.modal.in').length) {
                    $('html, body').removeClass('prod-modal-open');
                }
            }, 30);
        });

        function showProdToast(msg, type) {
            if (!msg) return;
            if (window.showMaposToast) {
                window.showMaposToast(msg, type || 'warning', 2600);
            } else if (window.Swal) {
                Swal.fire({ toast: true, position: 'top-end', icon: type || 'warning', title: msg, showConfirmButton: false, timer: 2500 });
            } else {
                alert(msg);
            }
        }

        var prodPdfReqSeq = 0;

        function aplicarPresetPdfProdutos(preset) {
            $('#prodPdfPresets .prod-pdf-preset-btn').removeClass('active');
            $('#prodPdfPresets .prod-pdf-preset-btn[data-preset="' + preset + '"]').addClass('active');

            var presetsMap = {
                cliente: {
                    titulo: 'Lista de Produtos',
                    cols: ['categoria', 'marca', 'venda'],
                    expandir: true,
                    totais: true,
                    filtros: false
                },
                simples: {
                    titulo: 'Catálogo de Produtos',
                    cols: ['marca', 'estoque', 'unidade'],
                    expandir: true,
                    totais: true,
                    filtros: false
                },
                completo: {
                    titulo: 'Relatório de Produtos',
                    cols: ['codigo', 'categoria', 'marca', 'estoque', 'estoque_minimo', 'custo', 'subtotal_custo', 'lucro', 'venda', 'subtotal_venda', 'status'],
                    expandir: true,
                    totais: true,
                    filtros: true
                }
            };

            var cfg = presetsMap[preset] || presetsMap.completo;
            $('#prodPdfTitulo').val(cfg.titulo);
            $('.prod-pdf-col-opt').each(function () {
                var val = $(this).val();
                $(this).prop('checked', cfg.cols.indexOf(val) !== -1);
            });
            $('#prodPdfExpandirVars').prop('checked', Boolean(cfg.expandir));
            $('#prodPdfMostrarTotais').prop('checked', Boolean(cfg.totais));
            $('#prodPdfMostrarFiltros').prop('checked', Boolean(cfg.filtros));
        }

        function atualizarContadorItensPdfProd() {
            var total = $('#prodPdfItensList .prod-pdf-item-chk').length;
            var marcados = $('#prodPdfItensList .prod-pdf-item-chk:checked').length;
            $('#prodPdfItensCount').text(marcados + ' de ' + total);
        }

        var prodPdfReqSeq = 0;
        var prodPdfXhr = null;
        function carregarItensPdfProdutosModal() {
            if (prodPdfXhr && prodPdfXhr.readyState !== 4) {
                prodPdfXhr.abort();
            }
            var mySeq = ++prodPdfReqSeq;
            var $list = $('#prodPdfItensList').html('<div style="padding:12px; text-align:center; font-size:12px; opacity:0.75;"><i class="bx bx-loader-alt bx-spin"></i> Carregando produtos...</div>');
            $('#prodPdfLimitHint').hide().text('');

            prodPdfXhr = $.ajax({
                url: '<?= site_url('produtos/listar_para_pdf_json') ?>',
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: {
                    pesquisa: $.trim($('#prodPdfBusca').val()),
                    marca: $.trim($('#prodPdfMarca').val()),
                    categoria: $('#prodPdfCategoria').val(),
                    status: $('#prodPdfStatus').val(),
                    estoque: $('#prodPdfEstoque').val(),
                    ordem: $('#prodPdfOrdem').val(),
                    limit: 500,
                    _: Date.now()
                }
            }).done(function (resp) {
                prodPdfXhr = null;
                if (mySeq !== prodPdfReqSeq) return;
                if (!resp || !resp.result || !Array.isArray(resp.itens) || !resp.itens.length) {
                    $list.html('<div style="padding:12px; text-align:center; font-size:12px; opacity:0.75;">Nenhum produto encontrado para estes filtros.</div>');
                    atualizarContadorItensPdfProd();
                    return;
                }

                var totalGlobal = parseInt(resp.total, 10) || resp.itens.length;
                if (totalGlobal > resp.itens.length) {
                    $('#prodPdfLimitHint')
                        .text('Exibindo os primeiros ' + resp.itens.length + ' de ' + totalGlobal + ' produtos para seleção. Mantendo todos marcados, o PDF exporta todos os ' + totalGlobal + ' produtos.')
                        .show();
                }

                var rows = [];
                $.each(resp.itens, function (_, it) {
                    var metaPartes = [];
                    if (it.categoria) metaPartes.push(escapeHtml(it.categoria));
                    if (it.variacoes_nomes) {
                        metaPartes.push('Marcas: ' + escapeHtml(it.variacoes_nomes));
                    }
                    metaPartes.push('Est: ' + (parseInt(it.controla_estoque, 10) === 0 ? '∞' : (parseInt(it.estoque, 10) || 0)));
                    metaPartes.push('Venda: R$ ' + escapeHtml(it.precoVendaBr || '0,00'));
                    if (parseInt(it.ativo, 10) === 0) metaPartes.push('Inativo');

                    rows.push(
                        '<label class="prod-pdf-item-row">' +
                        '<input type="checkbox" class="prod-pdf-item-chk" value="' + it.id + '" checked />' +
                        '<div class="prod-pdf-item-info">' +
                        '<div class="prod-pdf-item-title">#' + it.id + ' — ' + escapeHtml(it.descricao) + '</div>' +
                        '<div class="prod-pdf-item-sub">' + metaPartes.join(' • ') + '</div>' +
                        '</div>' +
                        '</label>'
                    );
                });
                $list.html(rows.join(''));
                atualizarContadorItensPdfProd();
            }).fail(function (xhr, status) {
                if (prodPdfXhr === xhr) prodPdfXhr = null;
                if (status === 'abort') return;
                if (mySeq !== prodPdfReqSeq) return;
                $list.html('<div style="padding:12px; text-align:center; font-size:12px; color:#dc2626;">Erro ao carregar lista de produtos.</div>');
                atualizarContadorItensPdfProd();
            });
        }

        $('#btnAbrirPdfProdutos').on('click', function () {
            $('#prodPdfBusca').val($.trim($('#pesquisa').val()));
            $('#prodPdfMarca').val('');
            $('#prodPdfCategoria').val($('#filtroCategoria').val() || '');
            var somenteInat = $('#inputSomenteInativos').val() === '1';
            var inclInat = $('#toggleInativos').is(':checked');
            $('#prodPdfStatus').val(somenteInat ? 'inativos' : (inclInat ? 'todos' : 'ativos'));
            $('#prodPdfEstoque').val('todos');
            var pdfOrdemMap = {
                'nome:asc': 'descricao_asc',
                'nome:desc': 'descricao_desc',
                'id:desc': 'id_desc',
                'id:asc': 'id_asc',
                'estoque:asc': 'menor_estoque',
                'estoque:desc': 'maior_estoque',
                'preco:asc': 'menor_preco',
                'preco:desc': 'maior_preco'
            };
            $('#prodPdfOrdem').val(pdfOrdemMap[prodSortCol + ':' + prodSortDir] || 'descricao_asc');
            $('#modal-pdf-produtos').modal('show');
            carregarItensPdfProdutosModal();
        });

        $(document).on('click', '#prodPdfPresets .prod-pdf-preset-btn', function () {
            aplicarPresetPdfProdutos($(this).attr('data-preset'));
        });

        var debounceProdPdfTimer;
        $('#prodPdfBusca, #prodPdfMarca').on('input', function () {
            clearTimeout(debounceProdPdfTimer);
            debounceProdPdfTimer = setTimeout(carregarItensPdfProdutosModal, 260);
        });
        $('#prodPdfCategoria, #prodPdfStatus, #prodPdfEstoque, #prodPdfOrdem').on('change', carregarItensPdfProdutosModal);

        $(document).on('change', '#prodPdfItensList .prod-pdf-item-chk', atualizarContadorItensPdfProd);
        $('#btnProdPdfMarcarTodos').on('click', function () {
            $('#prodPdfItensList .prod-pdf-item-chk').prop('checked', true);
            atualizarContadorItensPdfProd();
        });
        $('#btnProdPdfDesmarcarTodos').on('click', function () {
            $('#prodPdfItensList .prod-pdf-item-chk').prop('checked', false);
            atualizarContadorItensPdfProd();
        });

        $('#formPdfProdutos').on('submit', function (e) {
            e.preventDefault();
            var $chks = $('#prodPdfItensList .prod-pdf-item-chk');
            var $marcados = $('#prodPdfItensList .prod-pdf-item-chk:checked');
            if (!$chks.length) {
                showProdToast('Nenhum produto encontrado para imprimir.', 'warning');
                return;
            }
            if (!$marcados.length) {
                showProdToast('Selecione pelo menos um produto para gerar o PDF.', 'warning');
                return;
            }

            var cols = [];
            $('.prod-pdf-col-opt:checked').each(function () {
                cols.push($(this).val());
            });

            var params = {
                titulo: $.trim($('#prodPdfTitulo').val()) || 'Lista de Produtos',
                subtitulo: $.trim($('#prodPdfSubtitulo').val()),
                pesquisa: $.trim($('#prodPdfBusca').val()),
                marca: $.trim($('#prodPdfMarca').val()),
                categoria: $('#prodPdfCategoria').val(),
                status: $('#prodPdfStatus').val(),
                estoque: $('#prodPdfEstoque').val(),
                ordem: $('#prodPdfOrdem').val(),
                orientacao: $('#prodPdfOrientacao').val() || 'auto',
                expandir_variacoes: $('#prodPdfExpandirVars').is(':checked') ? 1 : 0,
                mostrar_totais: $('#prodPdfMostrarTotais').is(':checked') ? 1 : 0,
                mostrar_filtros: $('#prodPdfMostrarFiltros').is(':checked') ? 1 : 0,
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

            window.open('<?= site_url('produtos/gerar_pdf') ?>?' + $.param(params), '_blank');
        });

        if (window.__posicionarFocoLista) {
            window.__posicionarFocoLista();
        }
        setTimeout(verificarCarregamentoProximo, 120);
    });
</script>