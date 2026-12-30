<?php
$isDarkVend = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$podeEditar = ! empty($podeEditar);
$podePagarCarteira = ! empty($podePagarCarteira);
$podeRelatorio = ! empty($podeRelatorio);
$metasAtivoVend = ! empty($metasAtivo);
$carteirasResumo = is_array($carteiras_resumo ?? null) ? $carteiras_resumo : [];
$podeExcluirMap = is_array($pode_excluir_map ?? null) ? $pode_excluir_map : [];
$carteiraKpis = is_array($carteira_kpis ?? null) ? $carteira_kpis : ['disponivel' => 0, 'retido' => 0, 'pago_mes' => 0, 'ativos' => 0];
$pesquisaVal = (string) ($pesquisa ?? '');
$situacaoVal = (string) ($situacao_filtro ?? '');

$fmtBrlVend = static function ($v): string {
    $num = (float) $v;
    return ($num < -0.004 ? '- ' : '') . 'R$ ' . number_format(abs($num), 2, ',', '.');
};

$escVend = static function ($v) {
    return htmlspecialchars(html_entity_decode((string) ($v ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8');
};

$renderVendDots = static function ($r) use ($podeEditar, $podeRelatorio, $podeExcluirMap, $escVend) {
    $id = (int) $r->id;
    $isAtivo = ((int) $r->situacao === 1);
    $exclInfo = $podeExcluirMap[$id] ?? ['ok' => true, 'motivo' => ''];
    $podeExcluirReg = $podeEditar && ! empty($exclInfo['ok']);
    $motivoBloqExcl = ! $podeEditar ? 'Sem permissão para excluir' : (string) ($exclInfo['motivo'] ?? 'Não é possível excluir');

    $html = '<div class="mapos-dots-wrap">';
    $html .= '<button type="button" class="btn-mapos-dots" aria-label="Ações" aria-expanded="false"><i class="bx bx-dots-vertical-rounded"></i></button>';
    $html .= '<div class="mapos-dots-menu" role="menu">';

    $html .= '<a href="' . site_url('vendedores/carteira/' . $id) . '" class="mapos-dots-item is-cupom" role="menuitem"><i class="bx bx-wallet"></i><span class="mapos-dots-label">Carteira</span></a>';

    if ($podeEditar) {
        $html .= '<a href="' . site_url('vendedores/editar/' . $id) . '" class="mapos-dots-item is-edit" role="menuitem"><i class="bx bx-edit"></i><span class="mapos-dots-label">Editar</span></a>';
    } else {
        $html .= '<button type="button" class="mapos-dots-item is-edit is-disabled-action" disabled aria-disabled="true" title="Sem permissão para editar"><i class="bx bx-edit"></i><span class="mapos-dots-label">Editar</span></button>';
    }

    if ($podeRelatorio) {
        $html .= '<a href="' . site_url('relatorios/lucroComissoes?vendedor_id=' . $id) . '" class="mapos-dots-item is-view" role="menuitem"><i class="bx bx-line-chart"></i><span class="mapos-dots-label">Relatório</span></a>';
    } else {
        $html .= '<button type="button" class="mapos-dots-item is-view is-disabled-action" disabled aria-disabled="true" title="Sem permissão para relatórios"><i class="bx bx-line-chart"></i><span class="mapos-dots-label">Relatório</span></button>';
    }

    if ($podeEditar) {
        $lblSit = $isAtivo ? 'Inativar' : 'Ativar';
        $icoSit = $isAtivo ? 'bx-block' : 'bx-check-circle';
        $html .= '<button type="button" class="mapos-dots-item is-alt js-toggle-vendedor" data-url="' . $escVend(site_url('vendedores/alternarSituacao/' . $id)) . '" data-nome="' . $escVend($r->nome) . '" data-acao="' . $lblSit . '" role="menuitem"><i class="bx ' . $icoSit . '"></i><span class="mapos-dots-label">' . $lblSit . '</span></button>';
    } else {
        $html .= '<button type="button" class="mapos-dots-item is-alt is-disabled-action" disabled aria-disabled="true" title="Sem permissão para alterar"><i class="bx bx-block"></i><span class="mapos-dots-label">' . ($isAtivo ? 'Inativar' : 'Ativar') . '</span></button>';
    }

    if ($podeExcluirReg) {
        $html .= '<a href="#modal-excluir-vendedor" role="menuitem" data-toggle="modal" data-vendedor-id="' . $id . '" data-vendedor-nome="' . $escVend($r->nome) . '" class="mapos-dots-item is-del js-del-vendedor"><i class="bx bx-trash-alt"></i><span class="mapos-dots-label">Excluir</span></a>';
    } else {
        $html .= '<button type="button" class="mapos-dots-item is-del is-disabled-action" disabled aria-disabled="true" title="' . $escVend($motivoBloqExcl) . '"><i class="bx bx-trash-alt"></i><span class="mapos-dots-label">Excluir</span></button>';
    }

    $html .= '</div></div>';
    return $html;
};

$renderEscopoChips = static function ($r) use ($metasAtivoVend) {
    $chips = [];
    if (! empty($r->aplica_produtos)) {
        $chips[] = '<span class="vend-chip is-prod">Produtos</span>';
    }
    if (! empty($r->aplica_servicos)) {
        $chips[] = '<span class="vend-chip is-serv">Serviços</span>';
    }
    if (! empty($r->descontar_avarias)) {
        $chips[] = '<span class="vend-chip is-avaria">Abate avaria</span>';
    }
    if ($metasAtivoVend && (float) ($r->meta_valor ?? 0) > 0) {
        $metaLbl = (($r->meta_tipo ?? 'faturamento') === 'lucro') ? 'Meta lucro: ' : 'Meta: ';
        $chips[] = '<span class="vend-chip is-meta">' . $metaLbl . 'R$ ' . number_format((float) $r->meta_valor, 2, ',', '.') . '</span>';
    }
    return implode(' ', $chips);
};
?>
<link rel="stylesheet" href="<?= base_url('assets/css/table-custom.css?v=' . (@filemtime(FCPATH . 'assets/css/table-custom.css') ?: '1')) ?>">
<style>
    .vend-root,
    .vend-root * {
        box-sizing: border-box;
    }
    .vend-root {
        --vd-surface: #ffffff;
        --vd-surface-soft: #f8fafc;
        --vd-border: #e2e8f0;
        --vd-text: #1e293b;
        --vd-muted: #64748b;
        --vd-link: #1d4ed8;
        min-width: 0;
        max-width: 100%;
    }
    .vend-root.is-dark,
    html.mapos-theme-dark .vend-root {
        --vd-surface: #1e2433;
        --vd-surface-soft: #171b2b;
        --vd-border: #2f384c;
        --vd-text: #e2e8f0;
        --vd-muted: #94a3b8;
        --vd-link: #60a5fa;
    }
    .vend-top-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin: 0 0 12px 0;
        padding: 12px 14px;
        background: var(--vd-surface);
        border: 1px solid var(--vd-border);
        border-radius: 10px;
    }
    .vend-top-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
    }
    .vend-top-title i {
        font-size: 20px;
        color: #0284c7;
    }
    .vend-top-title h5 {
        margin: 0 !important;
        padding: 0 !important;
        float: none !important;
        font-size: 15.5px;
        font-weight: 700;
        color: var(--vd-text);
    }
    .vend-top-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .vend-root .button.btn {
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
    .vend-root .button.btn .button__icon {
        flex: 0 0 auto !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: 100%;
        padding: 0 10px;
    }
    .vend-root .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 14px 0 6px;
        line-height: 1.2;
    }
    .vend-filter-bar {
        display: grid;
        grid-template-columns: minmax(220px, 1fr) 170px auto;
        gap: 10px;
        align-items: center;
        margin: 0 0 12px 0;
        padding: 12px;
        background: var(--vd-surface);
        border: 1px solid var(--vd-border);
        border-radius: 10px;
        overflow: hidden;
    }
    .vend-filter-bar input,
    .vend-filter-bar select {
        width: 100% !important;
        height: 36px !important;
        margin: 0 !important;
        border-radius: 8px !important;
        box-sizing: border-box !important;
    }
    .vend-filter-bar select {
        -webkit-appearance: none !important;
        appearance: none !important;
        padding: 0 30px 0 10px !important;
        line-height: 34px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        background-color: var(--vd-surface) !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 10px center !important;
        background-size: 12px 12px !important;
    }
    .vend-filter-bar select::picker-icon {
        display: none !important;
    }
    .vend-root.is-dark .vend-filter-bar input,
    .vend-root.is-dark .vend-filter-bar select,
    html.mapos-theme-dark .vend-filter-bar input,
    html.mapos-theme-dark .vend-filter-bar select {
        background-color: var(--vd-surface-soft) !important;
        border-color: var(--vd-border);
        color: var(--vd-text);
    }
    .vend-root.is-dark .vend-filter-bar select,
    html.mapos-theme-dark .vend-filter-bar select {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
    }
    .vend-box {
        margin: 0 !important;
        border-radius: 10px;
        overflow: hidden;
        background: var(--vd-surface);
        border: 1px solid var(--vd-border);
    }
    .vend-desktop-view {
        display: block;
    }
    .vend-mobile-view {
        display: none;
    }
    .vend-regra-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        background: rgba(14, 165, 233, 0.14);
        color: #0369a1;
        border: 1px solid rgba(14, 165, 233, 0.28);
        white-space: nowrap;
    }
    .vend-root.is-dark .vend-regra-pill,
    html.mapos-theme-dark .vend-regra-pill {
        background: rgba(56, 189, 248, 0.18);
        color: #7dd3fc;
        border-color: rgba(56, 189, 248, 0.34);
    }
    .vend-chips-wrap {
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
    }
    .vend-chip {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        white-space: nowrap;
    }
    .vend-chip.is-prod {
        background: rgba(22, 163, 74, 0.13);
        color: #15803d;
    }
    .vend-chip.is-serv {
        background: rgba(124, 58, 237, 0.13);
        color: #6d28d9;
    }
    .vend-chip.is-avaria {
        background: rgba(234, 88, 12, 0.14);
        color: #c2410c;
    }
    .vend-chip.is-meta {
        background: #ede9fe;
        color: #5b21b6;
    }
    .vend-root.is-dark .vend-chip.is-meta,
    html.mapos-theme-dark .vend-chip.is-meta {
        background: rgba(124, 58, 237, 0.25);
        color: #ddd6fe;
    }
    .vend-root.is-dark .vend-chip.is-prod,
    html.mapos-theme-dark .vend-chip.is-prod {
        background: rgba(34, 197, 94, 0.2);
        color: #86efac;
    }
    .vend-root.is-dark .vend-chip.is-serv,
    html.mapos-theme-dark .vend-chip.is-serv {
        background: rgba(167, 139, 250, 0.2);
        color: #c4b5fd;
    }
    .vend-root.is-dark .vend-chip.is-avaria,
    html.mapos-theme-dark .vend-chip.is-avaria {
        background: rgba(251, 146, 60, 0.2);
        color: #fdba74;
    }
    .vend-sit-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    .vend-sit-pill.is-ativo {
        background: rgba(22, 163, 74, 0.14);
        color: #15803d;
    }
    .vend-sit-pill.is-inativo {
        background: rgba(220, 38, 38, 0.14);
        color: #b91c1c;
    }
    .vend-root.is-dark .vend-sit-pill.is-ativo,
    html.mapos-theme-dark .vend-sit-pill.is-ativo {
        background: rgba(34, 197, 94, 0.2);
        color: #86efac;
    }
    .vend-root.is-dark .vend-sit-pill.is-inativo,
    html.mapos-theme-dark .vend-sit-pill.is-inativo {
        background: rgba(248, 113, 113, 0.2);
        color: #fca5a5;
    }
    .vend-mobile-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        padding: 12px;
    }
    .vend-card {
        background: var(--vd-surface);
        border: 1px solid var(--vd-border);
        border-radius: 12px;
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 0;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
    }
    .vend-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .vend-card-badges {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        min-width: 0;
    }
    .vend-card-id {
        font-size: 11px;
        font-weight: 700;
        color: var(--vd-muted);
        background: var(--vd-surface-soft);
        border: 1px solid var(--vd-border);
        padding: 2px 7px;
        border-radius: 999px;
    }
    .vend-card-name {
        font-size: 15px;
        font-weight: 700;
        color: var(--vd-text);
        word-break: break-word;
    }
    .vend-card-meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        padding-top: 8px;
        border-top: 1px dashed var(--vd-border);
    }
    .vend-card-meta-box {
        background: var(--vd-surface-soft);
        border: 1px solid var(--vd-border);
        border-radius: 8px;
        padding: 7px 9px;
        min-width: 0;
    }
    .vend-card-meta-box.is-full {
        grid-column: 1 / -1;
    }
    .vend-card-meta-lbl {
        display: block;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--vd-muted);
        margin-bottom: 2px;
    }
    .vend-card-meta-val {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--vd-text);
        word-break: break-word;
    }
    .vend-empty {
        grid-column: 1 / -1;
        text-align: center;
        padding: 28px 16px;
        color: var(--vd-muted);
        font-weight: 600;
    }
    .vend-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin: 0 0 12px 0;
    }
    .vend-kpi-card {
        background: var(--vd-surface);
        border: 1px solid var(--vd-border);
        border-radius: 10px;
        padding: 12px 14px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }
    .vend-kpi-lbl {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--vd-muted);
    }
    .vend-kpi-val {
        font-size: 18px;
        font-weight: 800;
        color: var(--vd-text);
        line-height: 1.2;
        word-break: break-word;
    }
    .vend-kpi-card.is-disp .vend-kpi-val { color: #15803d; }
    .vend-kpi-card.is-ret .vend-kpi-val { color: #b45309; }
    .vend-kpi-card.is-pago .vend-kpi-val { color: #0369a1; }
    .vend-root.is-dark .vend-kpi-card.is-disp .vend-kpi-val,
    html.mapos-theme-dark .vend-kpi-card.is-disp .vend-kpi-val { color: #4ade80; }
    .vend-root.is-dark .vend-kpi-card.is-ret .vend-kpi-val,
    html.mapos-theme-dark .vend-kpi-card.is-ret .vend-kpi-val { color: #fbbf24; }
    .vend-root.is-dark .vend-kpi-card.is-pago .vend-kpi-val,
    html.mapos-theme-dark .vend-kpi-card.is-pago .vend-kpi-val { color: #38bdf8; }
    .vend-wallet-link {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none !important;
        white-space: nowrap;
        transition: filter 0.15s ease;
    }
    .vend-wallet-link:hover { filter: brightness(0.95); }
    .vend-wallet-link.is-disp {
        background: rgba(22, 163, 74, 0.14);
        color: #15803d;
        border: 1px solid rgba(22, 163, 74, 0.28);
    }
    .vend-wallet-link.is-zero {
        background: var(--vd-surface-soft);
        color: var(--vd-muted);
        border: 1px solid var(--vd-border);
    }
    .vend-wallet-link.is-ret {
        background: rgba(245, 158, 11, 0.14);
        color: #b45309;
        border: 1px solid rgba(245, 158, 11, 0.3);
    }
    .vend-root.is-dark .vend-wallet-link.is-disp,
    html.mapos-theme-dark .vend-wallet-link.is-disp {
        background: rgba(34, 197, 94, 0.2);
        color: #86efac;
        border-color: rgba(34, 197, 94, 0.34);
    }
    .vend-root.is-dark .vend-wallet-link.is-ret,
    html.mapos-theme-dark .vend-wallet-link.is-ret {
        background: rgba(251, 191, 36, 0.18);
        color: #fde68a;
        border-color: rgba(251, 191, 36, 0.34);
    }
    .vend-root.is-dark .vend-wallet-link.is-neg,
    html.mapos-theme-dark .vend-wallet-link.is-neg {
        background: rgba(248, 113, 113, 0.2);
        color: #fca5a5;
        border-color: rgba(248, 113, 113, 0.34);
    }
    .vend-wallet-link.is-neg {
        background: rgba(220, 38, 38, 0.14);
        color: #b91c1c;
        border: 1px solid rgba(220, 38, 38, 0.28);
    }
    .vend-card-wallet-btn {
        width: 100%;
    }
    html.vend-modal-open,
    body.vend-modal-open {
        overflow: hidden !important;
        height: auto !important;
        overscroll-behavior: none;
    }
    html.vend-modal-open .modal-backdrop,
    body.vend-modal-open .modal-backdrop {
        z-index: 100010 !important;
    }
    #modal-excluir-vendedor.modal {
        position: fixed !important;
        top: 50% !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        width: min(440px, calc(100vw - 24px)) !important;
        max-width: calc(100vw - 24px) !important;
        margin: 0 !important;
        transform: translate(-50%, -50%) !important;
        border-radius: 10px;
        overflow: hidden;
        z-index: 100020 !important;
    }
    #modal-excluir-vendedor.modal.hide:not(.in) {
        display: none !important;
    }
    #modal-excluir-vendedor .modal-footer {
        display: flex;
        justify-content: center;
        gap: 10px;
    }
    #modal-excluir-vendedor .modal-footer::before,
    #modal-excluir-vendedor .modal-footer::after {
        display: none !important;
        content: none !important;
    }
    #modal-excluir-vendedor .modal-footer .button.btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        height: 36px !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    #modal-excluir-vendedor .modal-footer .button.btn .button__icon {
        flex: 0 0 auto !important;
        padding: 0 10px;
    }
    #modal-excluir-vendedor .modal-footer .button.btn .button__text2 {
        flex: 1 1 auto !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 14px 0 4px;
    }
    @media (max-width: 960px) {
        .vend-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .vend-desktop-view {
            display: none !important;
        }
        .vend-mobile-view {
            display: block !important;
        }
    }
    @media (max-width: 680px) {
        .vend-top-bar {
            flex-direction: column;
            align-items: stretch;
        }
        .vend-top-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(0, 1fr));
            gap: 8px;
        }
        .vend-top-actions .button.btn {
            width: 100% !important;
        }
        .vend-filter-bar {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .vend-filter-bar input[name="pesquisa"] {
            grid-column: 1 / -1;
        }
        .vend-filter-bar .button.btn {
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
            overflow: hidden !important;
        }
        .vend-filter-bar select {
            min-width: 0 !important;
            max-width: 100% !important;
            padding: 0 26px 0 8px !important;
            font-size: 12.5px !important;
        }
        .vend-mobile-grid {
            grid-template-columns: minmax(0, 1fr);
            max-width: 480px;
            margin: 0 auto;
            padding: 10px;
        }
    }
    @media (max-width: 480px) {
        .vend-kpi-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .vend-top-actions {
            grid-template-columns: minmax(0, 1fr);
        }
        #modal-excluir-vendedor .modal-footer {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(0, 1fr));
            gap: 8px;
        }
        #modal-excluir-vendedor .modal-footer .button.btn {
            width: 100% !important;
        }
    }
</style>

<div class="new122 vend-root<?= $isDarkVend ? ' is-dark' : '' ?>">
    <div class="vend-top-bar">
        <div class="vend-top-title">
            <i class="bx bx-user-check"></i>
            <h5>Vendedores e Comissões</h5>
        </div>
        <div class="vend-top-actions">
            <?php if ($podeRelatorio) : ?>
                <a href="<?= site_url('relatorios/lucroComissoes') ?>" class="button btn btn-info">
                    <span class="button__icon"><i class="bx bx-line-chart"></i></span>
                    <span class="button__text2">Lucro & Comissões</span>
                </a>
            <?php endif; ?>
            <?php if ($podeEditar) : ?>
                <a href="<?= site_url('vendedores/adicionar') ?>" class="button btn btn-success">
                    <span class="button__icon"><i class="bx bx-plus-circle"></i></span>
                    <span class="button__text2">Novo Vendedor</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="vend-kpi-grid">
        <div class="vend-kpi-card is-disp">
            <span class="vend-kpi-lbl"><i class="bx bx-wallet"></i> Nas Carteiras</span>
            <strong class="vend-kpi-val"><?= $fmtBrlVend($carteiraKpis['disponivel'] ?? 0) ?></strong>
        </div>
        <div class="vend-kpi-card is-ret">
            <span class="vend-kpi-lbl"><i class="bx bx-time-five"></i> Retido em Aberto</span>
            <strong class="vend-kpi-val"><?= $fmtBrlVend($carteiraKpis['retido'] ?? 0) ?></strong>
        </div>
        <div class="vend-kpi-card is-pago">
            <span class="vend-kpi-lbl"><i class="bx bx-check-double"></i> Pago no Mês</span>
            <strong class="vend-kpi-val"><?= $fmtBrlVend($carteiraKpis['pago_mes'] ?? 0) ?></strong>
        </div>
        <div class="vend-kpi-card">
            <span class="vend-kpi-lbl"><i class="bx bx-user-check"></i> Vendedores Ativos</span>
            <strong class="vend-kpi-val"><?= (int) ($carteiraKpis['ativos'] ?? 0) ?></strong>
        </div>
    </div>

    <form method="get" action="<?= site_url('vendedores') ?>" class="vend-filter-bar">
        <input type="text" name="pesquisa" placeholder="Buscar por nome, telefone, e-mail ou usuário..." value="<?= $escVend($pesquisaVal) ?>" autocomplete="off">
        <select name="situacao">
            <option value="">Todas as situações</option>
            <option value="1" <?= $situacaoVal === '1' ? 'selected' : '' ?>>Ativos</option>
            <option value="0" <?= $situacaoVal === '0' ? 'selected' : '' ?>>Inativos</option>
        </select>
        <button type="submit" class="button btn btn-warning">
            <span class="button__icon"><i class="bx bx-search-alt"></i></span>
            <span class="button__text2">Buscar</span>
        </button>
    </form>

    <div class="widget-box vend-box">
        <div class="widget-content nopadding">
            <div class="vend-desktop-view table-responsive">
                <table class="table table-bordered table-custom" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nome</th>
                            <th>Regra de Comissão</th>
                            <th>Na Carteira</th>
                            <th>Retido</th>
                            <th>Aplicação</th>
                            <th>Usuário</th>
                            <th>Situação</th>
                            <th class="mapos-dots-col-head">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($results)) : ?>
                            <tr><td colspan="9" style="text-align:center; padding:22px;">Nenhum vendedor cadastrado.</td></tr>
                        <?php else : ?>
                            <?php foreach ($results as $r) : ?>
                                <?php
                                $resC = $carteirasResumo[(int) $r->id] ?? ['disponivel' => 0, 'retido' => 0];
                                $dispVal = (float) ($resC['disponivel'] ?? 0);
                                $retVal = (float) ($resC['retido'] ?? 0);
                                $dispClass = $dispVal > 0.004 ? 'is-disp' : ($dispVal < -0.004 ? 'is-neg' : 'is-zero');
                                $retClass = $retVal > 0.004 ? 'is-ret' : 'is-zero';
                                ?>
                                <tr>
                                    <td><?= (int) $r->id ?></td>
                                    <td><a href="<?= site_url('vendedores/carteira/' . (int) $r->id) ?>" style="font-weight:700; color:var(--vd-link); text-decoration:none;"><?= $escVend($r->nome) ?></a></td>
                                    <td><span class="vend-regra-pill"><?= $escVend(Vendedores_model::formatarRegraComissao($r)) ?></span></td>
                                    <td>
                                        <a href="<?= site_url('vendedores/carteira/' . (int) $r->id . '?aba=disponivel') ?>" class="vend-wallet-link <?= $dispClass ?>" title="Abrir carteira">
                                            <i class="bx bx-wallet"></i> <?= $fmtBrlVend($dispVal) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <a href="<?= site_url('vendedores/carteira/' . (int) $r->id . '?aba=retido') ?>" class="vend-wallet-link <?= $retClass ?>" title="Ver comissões retidas">
                                            <i class="bx bx-time-five"></i> <?= $fmtBrlVend($retVal) ?>
                                        </a>
                                    </td>
                                    <td><div class="vend-chips-wrap"><?= $renderEscopoChips($r) ?></div></td>
                                    <td><?= ! empty($r->usuario_nome) ? $escVend($r->usuario_nome) : '<span style="opacity:.55;">—</span>' ?></td>
                                    <td><span class="vend-sit-pill <?= (int) $r->situacao === 1 ? 'is-ativo' : 'is-inativo' ?>"><?= (int) $r->situacao === 1 ? 'Ativo' : 'Inativo' ?></span></td>
                                    <td class="mapos-dots-cell"><?= $renderVendDots($r) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="vend-mobile-view">
                <div class="vend-mobile-grid">
                    <?php if (empty($results)) : ?>
                        <div class="vend-empty">Nenhum vendedor cadastrado.</div>
                    <?php else : ?>
                        <?php foreach ($results as $r) : ?>
                            <?php
                            $resC = $carteirasResumo[(int) $r->id] ?? ['disponivel' => 0, 'retido' => 0];
                            $dispVal = (float) ($resC['disponivel'] ?? 0);
                            $retVal = (float) ($resC['retido'] ?? 0);
                            ?>
                            <div class="vend-card">
                                <div class="vend-card-head">
                                    <div class="vend-card-badges">
                                        <span class="vend-card-id">#<?= (int) $r->id ?></span>
                                        <span class="vend-sit-pill <?= (int) $r->situacao === 1 ? 'is-ativo' : 'is-inativo' ?>"><?= (int) $r->situacao === 1 ? 'Ativo' : 'Inativo' ?></span>
                                    </div>
                                    <?= $renderVendDots($r) ?>
                                </div>
                                <div class="vend-card-name"><?= $escVend($r->nome) ?></div>
                                <div>
                                    <span class="vend-regra-pill"><?= $escVend(Vendedores_model::formatarRegraComissao($r)) ?></span>
                                </div>
                                <div class="vend-chips-wrap"><?= $renderEscopoChips($r) ?></div>
                                <div class="vend-card-meta">
                                    <div class="vend-card-meta-box">
                                        <span class="vend-card-meta-lbl">Na Carteira</span>
                                        <span class="vend-card-meta-val" style="color:<?= $dispVal > 0.004 ? '#16a34a' : ($dispVal < -0.004 ? '#dc2626' : 'var(--vd-muted)') ?>;"><?= $fmtBrlVend($dispVal) ?></span>
                                    </div>
                                    <div class="vend-card-meta-box">
                                        <span class="vend-card-meta-lbl">Retido</span>
                                        <span class="vend-card-meta-val" style="color:<?= $retVal > 0.004 ? '#d97706' : 'var(--vd-muted)' ?>;"><?= $fmtBrlVend($retVal) ?></span>
                                    </div>
                                    <div class="vend-card-meta-box">
                                        <span class="vend-card-meta-lbl">Contato</span>
                                        <span class="vend-card-meta-val"><?= $escVend($r->telefone ?: ($r->email ?: '—')) ?></span>
                                    </div>
                                    <div class="vend-card-meta-box">
                                        <span class="vend-card-meta-lbl">Usuário</span>
                                        <span class="vend-card-meta-val"><?= ! empty($r->usuario_nome) ? $escVend($r->usuario_nome) : '—' ?></span>
                                    </div>
                                </div>
                                <a href="<?= site_url('vendedores/carteira/' . (int) $r->id) ?>" class="button btn btn-success vend-card-wallet-btn">
                                    <span class="button__icon"><i class="bx bx-wallet"></i></span>
                                    <span class="button__text2">Abrir Carteira</span>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<form id="formToggleVendedor" method="post" action="" style="display:none;">
    <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
</form>

<div id="modal-excluir-vendedor" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="modalDelVendTitle" aria-hidden="true">
    <form action="<?= site_url('vendedores/excluir') ?>" method="post" style="margin:0;">
        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5 id="modalDelVendTitle">Excluir Vendedor</h5>
        </div>
        <div class="modal-body">
            <input type="hidden" id="excluirVendedorId" name="id" value="">
            <p style="text-align:center; margin: 6px 0;">Deseja realmente excluir o vendedor <strong id="excluirVendedorNome"></strong>? As vendas e O.S. antigas serão mantidas sem vínculo de vendedor.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-danger">
                <span class="button__icon"><i class="bx bx-trash"></i></span>
                <span class="button__text2">Excluir</span>
            </button>
        </div>
    </form>
</div>

<script type="text/javascript">
$(document).ready(function () {
    var $modalDel = $('#modal-excluir-vendedor');
    if ($modalDel.length && $modalDel.parent()[0] !== document.body) {
        $modalDel.appendTo(document.body);
    }

    $modalDel.on('show', function () {
        $('html, body').addClass('vend-modal-open');
    }).on('hidden', function () {
        if ($('.modal.in').not($modalDel).length === 0) {
            $('html, body').removeClass('vend-modal-open');
        }
    });

    $(document).on('click', '.js-del-vendedor', function () {
        $('#excluirVendedorId').val($(this).data('vendedor-id') || '');
        $('#excluirVendedorNome').text($(this).data('vendedor-nome') || '');
    });

    $(document).on('click', '.js-toggle-vendedor', function (e) {
        e.preventDefault();
        var url = $(this).data('url');
        var nome = $(this).data('nome') || '';
        var acao = $(this).data('acao') || 'Alterar';
        if (!url) return;
        var enviar = function () {
            $('#formToggleVendedor').attr('action', url).submit();
        };
        if (window.swal && typeof window.swal === 'function') {
            var p = window.swal({
                title: acao + ' vendedor?',
                text: 'Confirmar ação para ' + nome + '.',
                icon: 'warning',
                buttons: ['Cancelar', acao],
                dangerMode: acao === 'Inativar',
            });
            if (p && typeof p.then === 'function') {
                p.then(function (ok) {
                    if (ok) enviar();
                });
            }
        } else if (confirm('Confirmar ' + acao.toLowerCase() + ' do vendedor ' + nome + '?')) {
            enviar();
        }
    });
});
</script>
