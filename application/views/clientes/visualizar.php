<?php
$abaAtiva = isset($aba_ativa) && in_array($aba_ativa, ['dados', 'os', 'vendas', 'saldo', 'devolucoes'], true) ? $aba_ativa : 'dados';
$totalOs = isset($total_os) ? (int) $total_os : (is_array($results) ? count($results) : 0);
$totalVendas = isset($total_vendas) ? (int) $total_vendas : (is_array($result_vendas) ? count($result_vendas) : 0);
$totalMovs = isset($total_movimentacoes) ? (int) $total_movimentacoes : 0;
$totalDevolucoes = isset($total_devolucoes) ? (int) $total_devolucoes : 0;
$osPage = isset($os_page) ? max(1, (int) $os_page) : 1;
$osTotalPages = isset($os_total_pages) ? max(1, (int) $os_total_pages) : 1;
$vendasPage = isset($vendas_page) ? max(1, (int) $vendas_page) : 1;
$vendasTotalPages = isset($vendas_total_pages) ? max(1, (int) $vendas_total_pages) : 1;
$saldoPage = isset($saldo_page) ? max(1, (int) $saldo_page) : 1;
$saldoTotalPages = isset($saldo_total_pages) ? max(1, (int) $saldo_total_pages) : 1;
$devolucoesPage = isset($devolucoes_page) ? max(1, (int) $devolucoes_page) : 1;
$devolucoesTotalPages = isset($devolucoes_total_pages) ? max(1, (int) $devolucoes_total_pages) : 1;
$itensCanceladosCli = isset($itens_cancelados_cliente) && is_array($itens_cancelados_cliente) ? $itens_cancelados_cliente : [];
$clienteId = (int) $result->idClientes;
$saldoResumo = isset($saldo_resumo) && is_array($saldo_resumo) ? $saldo_resumo : [
    'saldo_credito' => (float) ($result->saldo_credito ?? 0),
    'debitos_abertos' => [],
    'qtd_debitos' => 0,
    'total_debitos' => 0.0,
    'saldo_liquido' => (float) ($result->saldo_credito ?? 0),
];
$saldoCreditoAtual = (float) ($saldoResumo['saldo_credito'] ?? 0);
$debitosAbertos = is_array($saldoResumo['debitos_abertos'] ?? null) ? $saldoResumo['debitos_abertos'] : [];
$totalDebitos = (float) ($saldoResumo['total_debitos'] ?? 0);
$saldoLiquido = (float) ($saldoResumo['saldo_liquido'] ?? 0);
$saldoMovs = isset($saldo_movimentacoes) && is_array($saldo_movimentacoes) ? $saldo_movimentacoes : [];
$isDarkCli = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$podeEditarCli = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'eCliente');

$corStatusCli = static function ($statusNome) {
    switch ($statusNome) {
        case 'Aberto':
            return '#00cd00';
        case 'Em Andamento':
            return '#436eee';
        case 'Orçamento':
            return '#CDB380';
        case 'Negociação':
            return '#AEB404';
        case 'Cancelado':
            return '#CD0000';
        case 'Finalizado':
            return '#256';
        case 'Faturado':
            return '#B266FF';
        case 'Aguardando Peças':
            return '#FF7F00';
        case 'Aprovado':
            return '#808080';
        default:
            return '#64748b';
    }
};

$renderPaginacaoCli = static function ($abaNome, $paginaAtual, $totalPaginas, $totalRegistros, $paramNome) use ($clienteId, $osPage, $vendasPage, $saldoPage, $devolucoesPage) {
    if ($totalPaginas <= 1 && $totalRegistros === 0) {
        return '';
    }
    $mkUrl = static function ($pg) use ($clienteId, $abaNome, $paramNome, $osPage, $vendasPage, $saldoPage, $devolucoesPage) {
        $params = [
            'aba' => $abaNome,
            'os_page' => $paramNome === 'os_page' ? $pg : $osPage,
            'vendas_page' => $paramNome === 'vendas_page' ? $pg : $vendasPage,
            'saldo_page' => $paramNome === 'saldo_page' ? $pg : $saldoPage,
            'devolucoes_page' => $paramNome === 'devolucoes_page' ? $pg : $devolucoesPage,
        ];
        return site_url('clientes/visualizar/' . $clienteId . '?' . http_build_query($params));
    };

    $inicioPg = max(1, $paginaAtual - 2);
    $fimPg = min($totalPaginas, $paginaAtual + 2);

    ob_start();
    ?>
    <div class="cli-pagination-bar">
        <span class="cli-pagination-info">Página <?= $paginaAtual; ?> de <?= $totalPaginas; ?> &middot; <?= $totalRegistros === 1 ? '1 registro' : $totalRegistros . ' registros'; ?></span>
        <?php if ($totalPaginas > 1) : ?>
            <div class="cli-pagination-links">
                <?php if ($paginaAtual > 1) : ?>
                    <a class="cli-page-btn" href="<?= htmlspecialchars($mkUrl($paginaAtual - 1), ENT_QUOTES, 'UTF-8'); ?>">&laquo; Anterior</a>
                <?php else : ?>
                    <span class="cli-page-btn is-disabled">&laquo; Anterior</span>
                <?php endif; ?>

                <?php for ($p = $inicioPg; $p <= $fimPg; $p++) : ?>
                    <?php if ($p === $paginaAtual) : ?>
                        <span class="cli-page-btn is-current"><?= $p; ?></span>
                    <?php else : ?>
                        <a class="cli-page-btn" href="<?= htmlspecialchars($mkUrl($p), ENT_QUOTES, 'UTF-8'); ?>"><?= $p; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($paginaAtual < $totalPaginas) : ?>
                    <a class="cli-page-btn" href="<?= htmlspecialchars($mkUrl($paginaAtual + 1), ENT_QUOTES, 'UTF-8'); ?>">Próxima &raquo;</a>
                <?php else : ?>
                    <span class="cli-page-btn is-disabled">Próxima &raquo;</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
};
?>
<link rel="stylesheet" href="<?php echo base_url(); ?>assets/css/table-custom.css?v=<?= @filemtime(FCPATH . 'assets/css/table-custom.css') ?: '1'; ?>">
<style>
    .cli-view-box,
    .cli-view-box * {
        box-sizing: border-box;
    }
    .cli-view-box {
        --clip-surface: #ffffff;
        --clip-surface-soft: #f8fafc;
        --clip-border: #e2e8f0;
        --clip-text: #1e293b;
        --clip-muted: #64748b;
        --clip-link: #1d4ed8;
        --clip-hero-bg: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
        width: 100%;
        max-width: 100%;
        min-width: 0;
        overflow: hidden;
    }
    .cli-view-box.is-dark,
    html.mapos-theme-dark .cli-view-box {
        --clip-surface: #1e2336;
        --clip-surface-soft: #171b2b;
        --clip-border: #2e3650;
        --clip-text: #e2e8f0;
        --clip-muted: #94a3b8;
        --clip-link: #60a5fa;
        --clip-hero-bg: linear-gradient(135deg, #1b2033 0%, #232942 100%);
    }
    .cli-prof-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        padding: 18px;
        margin-bottom: 16px;
        border-radius: 12px;
        border: 1px solid var(--clip-border);
        background: var(--clip-hero-bg);
    }
    .cli-prof-hero-main {
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
        flex: 1 1 300px;
    }
    .cli-prof-avatar {
        width: 56px;
        height: 56px;
        border-radius: 14px;
        background: linear-gradient(135deg, #2d335b 0%, #1d4ed8 100%);
        color: #ffffff;
        font-size: 20px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        letter-spacing: 0.04em;
        box-shadow: 0 4px 12px rgba(29, 78, 216, 0.24);
    }
    .cli-prof-identity {
        min-width: 0;
        flex: 1 1 auto;
    }
    .cli-prof-name {
        margin: 0 0 6px;
        font-size: 19px;
        font-weight: 800;
        color: var(--clip-text);
        line-height: 1.25;
        word-break: break-word;
    }
    .cli-prof-badges {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .cli-prof-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        border: 1px solid var(--clip-border);
        background: var(--clip-surface);
        color: var(--clip-text);
        white-space: nowrap;
        text-decoration: none !important;
    }
    .cli-prof-pill.is-cliente {
        background: rgba(22, 163, 74, 0.14);
        border-color: rgba(22, 163, 74, 0.3);
        color: #15803d;
    }
    .cli-prof-pill.is-fornecedor {
        background: rgba(37, 99, 235, 0.14);
        border-color: rgba(37, 99, 235, 0.3);
        color: #1d4ed8;
    }
    .cli-prof-pill.is-saldo {
        background: rgba(22, 163, 74, 0.14);
        border-color: rgba(22, 163, 74, 0.3);
        color: #15803d;
        cursor: pointer;
    }
    .cli-view-box.is-dark .cli-prof-pill.is-cliente,
    .cli-view-box.is-dark .cli-prof-pill.is-saldo,
    html.mapos-theme-dark .cli-view-box .cli-prof-pill.is-cliente,
    html.mapos-theme-dark .cli-view-box .cli-prof-pill.is-saldo {
        background: rgba(34, 197, 94, 0.18);
        border-color: rgba(34, 197, 94, 0.35);
        color: #86efac;
    }
    .cli-view-box.is-dark .cli-prof-pill.is-fornecedor,
    html.mapos-theme-dark .cli-view-box .cli-prof-pill.is-fornecedor {
        background: rgba(59, 130, 246, 0.2);
        border-color: rgba(59, 130, 246, 0.36);
        color: #93c5fd;
    }
    .cli-prof-quick-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .cli-quick-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 34px;
        padding: 0 12px;
        border-radius: 9px;
        border: 1px solid var(--clip-border);
        background: var(--clip-surface);
        color: var(--clip-text) !important;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none !important;
        white-space: nowrap;
        transition: transform 0.14s ease, border-color 0.14s ease, background 0.14s ease;
    }
    .cli-quick-btn:hover {
        border-color: #3b82f6;
        transform: translateY(-1px);
    }
    .cli-quick-btn.is-whats {
        background: rgba(22, 163, 74, 0.12);
        border-color: rgba(22, 163, 74, 0.32);
        color: #15803d !important;
    }
    .cli-view-box.is-dark .cli-quick-btn.is-whats,
    html.mapos-theme-dark .cli-view-box .cli-quick-btn.is-whats {
        background: rgba(34, 197, 94, 0.18);
        border-color: rgba(34, 197, 94, 0.38);
        color: #86efac !important;
    }
    .cli-quick-btn.is-primary {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff !important;
    }
    .cli-quick-btn.is-accent {
        background: #0d9488;
        border-color: #0d9488;
        color: #ffffff !important;
    }
    .cli-prof-cards {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }
    .cli-prof-card {
        background: var(--clip-surface);
        border: 1px solid var(--clip-border);
        border-radius: 12px;
        padding: 15px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 0;
    }
    .cli-prof-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-bottom: 9px;
        border-bottom: 1px solid var(--clip-border);
    }
    .cli-prof-card-title {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 13.5px;
        font-weight: 800;
        color: var(--clip-text);
        margin: 0;
    }
    .cli-prof-card-title i {
        font-size: 17px;
        color: #2563eb;
    }
    .cli-view-box.is-dark .cli-prof-card-title i,
    html.mapos-theme-dark .cli-view-box .cli-prof-card-title i {
        color: #60a5fa;
    }
    .cli-prof-list {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 9px;
    }
    .cli-prof-row {
        display: flex;
        flex-direction: column;
        gap: 2px;
        padding: 7px 10px;
        border-radius: 8px;
        background: var(--clip-surface-soft);
        border: 1px solid var(--clip-border);
        min-width: 0;
    }
    .cli-prof-row-lbl {
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--clip-muted);
    }
    .cli-prof-row-val {
        font-size: 13px;
        font-weight: 600;
        color: var(--clip-text);
        word-break: break-word;
    }
    .cli-prof-row-val a {
        color: var(--clip-link);
        text-decoration: none;
    }
    .cli-prof-row-val a:hover {
        text-decoration: underline;
    }
    .cli-map-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 11.5px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        background: rgba(37, 99, 235, 0.12);
        color: var(--clip-link) !important;
        text-decoration: none !important;
        white-space: nowrap;
    }
    .cli-tab-desktop {
        display: block;
    }
    .cli-tab-mobile {
        display: none;
    }
    .cli-tab-mgrid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .cli-tab-mcard {
        background: var(--clip-surface);
        border: 1px solid var(--clip-border);
        border-radius: 11px;
        padding: 13px;
        display: flex;
        flex-direction: column;
        gap: 9px;
        min-width: 0;
    }
    .cli-tab-mcard-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
    }
    .cli-tab-mcard-id {
        font-size: 13.5px;
        font-weight: 800;
        color: var(--clip-text);
    }
    .cli-tab-mcard-meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 7px;
    }
    .cli-tab-mcard-box {
        background: var(--clip-surface-soft);
        border: 1px solid var(--clip-border);
        border-radius: 7px;
        padding: 6px 8px;
        min-width: 0;
    }
    .cli-tab-mcard-box.is-full {
        grid-column: 1 / -1;
    }
    .cli-tab-mcard-lbl {
        display: block;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--clip-muted);
        margin-bottom: 2px;
    }
    .cli-tab-mcard-val {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--clip-text);
        word-break: break-word;
    }
    .cli-tab-mcard-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(0, 1fr));
        gap: 8px;
        padding-top: 6px;
        border-top: 1px dashed var(--clip-border);
    }
    .cli-card-action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid var(--clip-border);
        background: var(--clip-surface-soft);
        color: var(--clip-text) !important;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none !important;
    }
    .cli-card-action-btn.is-edit {
        background: rgba(14, 165, 233, 0.14);
        border-color: rgba(14, 165, 233, 0.32);
        color: #0284c7 !important;
    }
    .cli-view-box.is-dark .cli-card-action-btn.is-edit,
    html.mapos-theme-dark .cli-view-box .cli-card-action-btn.is-edit {
        color: #7dd3fc !important;
    }
    .cli-tab-mempty {
        grid-column: 1 / -1;
        text-align: center;
        padding: 22px 14px;
        color: var(--clip-muted);
        font-weight: 600;
        background: var(--clip-surface-soft);
        border: 1px dashed var(--clip-border);
        border-radius: 10px;
    }
    .cli-view-box .widget-title,
    .cli-view-box .widget-content,
    .cli-view-box .tab-pane,
    .csaldo-wrap,
    .csaldo-wrap > div {
        max-width: 100%;
        min-width: 0;
    }
    .cli-view-box .nav-tabs {
        display: flex;
        flex-wrap: nowrap;
        overflow-x: auto;
        max-width: 100%;
        margin: 0;
    }
    .cli-view-box .nav-tabs > li {
        flex: 0 0 auto;
    }
    .cli-view-box .nav-tabs > li > a {
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .cli-tab-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        height: 18px;
        padding: 0 6px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: rgba(14, 165, 233, 0.16);
        color: #0284c7;
    }
    .cli-view-box .table-responsive {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .cli-pagination-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 12px;
        padding-top: 10px;
        border-top: 1px solid rgba(148, 163, 184, 0.25);
    }
    .cli-pagination-info {
        font-size: 12.5px;
        font-weight: 600;
        opacity: 0.8;
    }
    .cli-pagination-links {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .cli-page-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 4px 10px;
        border-radius: 6px;
        border: 1px solid rgba(148, 163, 184, 0.4);
        background: rgba(148, 163, 184, 0.1);
        color: inherit;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none !important;
    }
    .cli-page-btn:hover {
        background: rgba(14, 165, 233, 0.14);
        border-color: #0284c7;
    }
    .cli-page-btn.is-current {
        background: #0284c7;
        border-color: #0284c7;
        color: #ffffff;
    }
    .cli-page-btn.is-disabled {
        opacity: 0.45;
        cursor: default;
    }
    .cli-footer-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 10px;
        padding: 14px;
    }
    .cli-footer-actions::before,
    .cli-footer-actions::after {
        display: none !important;
        content: none !important;
    }
    .cli-footer-actions .button.btn {
        margin: 0 !important;
        top: 0 !important;
        min-width: 130px;
        height: 36px;
        min-height: 36px;
        padding: 0 12px 0 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        box-sizing: border-box;
    }
    .cli-footer-actions .button.btn .button__icon {
        flex: 0 0 auto !important;
    }
    .cli-footer-actions .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .cli-tab-badge.is-credit {
        background: rgba(22, 163, 74, 0.16);
        color: #16a34a;
    }
    .csaldo-wrap {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .csaldo-kpis {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }
    .csaldo-kpi {
        padding: 12px 14px;
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, 0.3);
        background: rgba(148, 163, 184, 0.06);
        min-width: 0;
    }
    .csaldo-kpi small {
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        opacity: 0.78;
        margin-bottom: 4px;
    }
    .csaldo-kpi strong {
        display: block;
        font-size: 20px;
        font-weight: 800;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .csaldo-kpi.is-pos strong {
        color: #16a34a;
    }
    .csaldo-kpi.is-neg strong {
        color: #dc2626;
    }
    .csaldo-kpi.is-neu strong {
        color: #0284c7;
    }
    .csaldo-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }
    .csaldo-actions .button.btn {
        margin: 0 !important;
        min-width: 0 !important;
        max-width: none !important;
        overflow: hidden !important;
        height: 36px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        padding: 0 12px 0 0 !important;
    }
    .csaldo-actions .button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100% !important;
        padding: 0 10px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .csaldo-actions .button.btn .button__text2 {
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
    .csaldo-block-title {
        font-size: 13px;
        font-weight: 700;
        margin: 0 0 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .csaldo-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    .csaldo-badge.is-in {
        background: rgba(22, 163, 74, 0.16);
        color: #16a34a;
    }
    .csaldo-badge.is-out {
        background: rgba(234, 88, 12, 0.16);
        color: #ea580c;
    }
    .csaldo-badge.is-info {
        background: rgba(14, 165, 233, 0.16);
        color: #0284c7;
    }
    .csaldo-ver-link {
        margin-left: 8px;
        font-size: 12px;
        font-weight: 600;
        color: #0284c7;
        text-decoration: none;
    }
    .csaldo-ver-link:hover {
        text-decoration: underline;
    }
    html.csaldo-modal-open,
    body.csaldo-modal-open {
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }
    html.csaldo-modal-open .modal-backdrop,
    body.csaldo-modal-open .modal-backdrop {
        z-index: 100010 !important;
    }
    #modal-movimentar-saldo.csaldo-modal {
        position: fixed !important;
        top: 50% !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        width: min(440px, calc(100vw - 24px)) !important;
        max-width: calc(100vw - 24px) !important;
        max-height: calc(100dvh - 24px) !important;
        margin: 0 !important;
        transform: translate(-50%, -50%) !important;
        transition: opacity 0.2s ease !important;
        z-index: 100020 !important;
        border-radius: 8px;
        overflow: hidden;
        background: #ffffff;
        color: #1e293b;
    }
    #modal-movimentar-saldo.csaldo-modal.csaldo-dark {
        background: #1e2230;
        color: #e2e8f0;
        border-color: rgba(148, 163, 184, 0.25);
    }
    #modal-movimentar-saldo.csaldo-modal.hide:not(.in) {
        display: none !important;
    }
    #modal-movimentar-saldo.csaldo-modal.in {
        display: flex !important;
        flex-direction: column !important;
    }
    #modal-movimentar-saldo * {
        box-sizing: border-box;
    }
    #modal-movimentar-saldo .modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 16px;
        border-bottom: 1px solid rgba(148, 163, 184, 0.25);
    }
    #modal-movimentar-saldo .modal-header h3 {
        margin: 0;
        font-size: 15px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    #modal-movimentar-saldo .modal-body {
        padding: 14px 16px;
        overflow-y: auto;
        overscroll-behavior: contain;
    }
    #modal-movimentar-saldo label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 4px;
    }
    #modal-movimentar-saldo input[type="text"],
    #modal-movimentar-saldo input[type="tel"] {
        width: 100% !important;
        height: 36px !important;
        box-sizing: border-box !important;
        margin-bottom: 10px;
    }
    #modal-movimentar-saldo.csaldo-dark input[type="text"],
    #modal-movimentar-saldo.csaldo-dark input[type="tel"] {
        background: #151822;
        border-color: rgba(148, 163, 184, 0.28);
        color: #f8fafc;
    }
    #modal-movimentar-saldo .modal-footer {
        display: flex !important;
        align-items: center !important;
        justify-content: flex-end !important;
        gap: 8px !important;
        padding: 10px 16px !important;
        margin: 0 !important;
    }
    #modal-movimentar-saldo.csaldo-dark .modal-footer {
        background: #171a26;
        border-top-color: rgba(148, 163, 184, 0.2);
    }
    #modal-movimentar-saldo .modal-footer::before,
    #modal-movimentar-saldo .modal-footer::after {
        display: none !important;
        content: none !important;
    }
    #modal-movimentar-saldo .modal-footer .button.btn {
        margin: 0 !important;
        min-width: 0 !important;
        max-width: none !important;
        height: 36px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        padding: 0 12px 0 0 !important;
        overflow: hidden !important;
    }
    #modal-movimentar-saldo .modal-footer .button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100% !important;
        padding: 0 10px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    #modal-movimentar-saldo .modal-footer .button.btn .button__text2 {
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
    @media (max-width: 1080px) {
        .cli-prof-cards {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 960px) {
        .cli-tab-desktop {
            display: none !important;
        }
        .cli-tab-mobile {
            display: block !important;
        }
    }
    @media (max-width: 720px) {
        .csaldo-kpis {
            grid-template-columns: minmax(0, 1fr);
        }
        .csaldo-actions {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
        }
        .csaldo-actions form {
            margin: 0;
        }
        .csaldo-actions .button.btn {
            width: 100% !important;
        }
        .cli-footer-actions .button.btn {
            min-width: 0 !important;
            flex: 1 1 120px;
        }
    }
    @media (max-width: 680px) {
        .cli-prof-cards,
        .cli-tab-mgrid {
            grid-template-columns: minmax(0, 1fr);
        }
        .cli-prof-quick-actions {
            width: 100%;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .cli-quick-btn {
            width: 100%;
            justify-content: center;
            padding: 0 8px;
        }
        .cli-pagination-bar {
            justify-content: center;
            text-align: center;
        }
    }
    @media (max-width: 520px) {
        .cli-footer-actions {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(0, 1fr));
            gap: 8px;
        }
        .cli-footer-actions .button.btn {
            width: 100% !important;
            min-width: 0 !important;
        }
        #modal-movimentar-saldo .modal-footer {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(0, 1fr));
            gap: 8px;
        }
        #modal-movimentar-saldo .modal-footer .button.btn {
            width: 100% !important;
            margin: 0 !important;
        }
    }
</style>
<?php
$nomeCliLimpo = trim(html_entity_decode((string) $result->nomeCliente, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$docCliLimpo = trim((string) $result->documento);
$dataCadCli = !empty($result->dataCadastro) ? date('d/m/Y', strtotime((string) $result->dataCadastro)) : '—';
$contatoCli = trim(html_entity_decode((string) $result->contato, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$telCli = trim((string) $result->telefone);
$celCli = trim((string) $result->celular);
$emailCli = trim((string) $result->email);
$ruaCli = trim(html_entity_decode((string) $result->rua, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$numCli = trim((string) $result->numero);
$compCli = trim(html_entity_decode((string) $result->complemento, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$bairroCli = trim(html_entity_decode((string) $result->bairro, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$cidadeCli = trim(html_entity_decode((string) $result->cidade, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$estadoCli = trim((string) $result->estado);
$cepCli = trim((string) $result->cep);

$iniciaisCli = 'CL';
if ($nomeCliLimpo !== '') {
    $palavrasCli = preg_split('/\s+/u', $nomeCliLimpo, -1, PREG_SPLIT_NO_EMPTY);
    if (!empty($palavrasCli)) {
        $p1 = mb_strtoupper(mb_substr($palavrasCli[0], 0, 1, 'UTF-8'), 'UTF-8');
        $p2 = count($palavrasCli) > 1
            ? mb_strtoupper(mb_substr($palavrasCli[count($palavrasCli) - 1], 0, 1, 'UTF-8'), 'UTF-8')
            : mb_strtoupper(mb_substr($palavrasCli[0], 1, 1, 'UTF-8'), 'UTF-8');
        $iniciaisCli = $p1 . ($p2 !== '' ? $p2 : '');
    }
}

$whatsDigitsCli = preg_replace('/\D+/', '', $celCli !== '' ? $celCli : $telCli);
$whatsHrefCli = '';
if (strlen($whatsDigitsCli) >= 10) {
    $whatsNumCli = (strlen($whatsDigitsCli) <= 11) ? ('55' . $whatsDigitsCli) : $whatsDigitsCli;
    $whatsHrefCli = 'https://wa.me/' . $whatsNumCli;
}

$endPartesCli = array_filter([
    trim($ruaCli . ($numCli !== '' ? ', ' . $numCli : '')),
    $bairroCli,
    trim($cidadeCli . ($estadoCli !== '' ? ' - ' . $estadoCli : '')),
    $cepCli,
], static function ($v) {
    return $v !== '' && $v !== '-';
});
$mapsUrlCli = !empty($endPartesCli)
    ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(implode(', ', $endPartesCli))
    : '';

$podeNovaOsCli = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'aOs');
$podeNovaVendaCli = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'aVenda');
?>
<div class="widget-box cli-view-box<?= $isDarkCli ? ' is-dark' : ''; ?>">
    <div class="widget-title" style="margin: 0;font-size: 1.1em">
        <ul class="nav nav-tabs">
            <li class="<?= $abaAtiva === 'dados' ? 'active' : ''; ?>"><a data-toggle="tab" href="#tab1">Dados do Cliente</a></li>
            <li class="<?= $abaAtiva === 'os' ? 'active' : ''; ?>"><a data-toggle="tab" href="#tab2">Ordens de Serviço <span class="cli-tab-badge"><?= $totalOs; ?></span></a></li>
            <li class="<?= $abaAtiva === 'vendas' ? 'active' : ''; ?>"><a data-toggle="tab" href="#tab3">Vendas <span class="cli-tab-badge"><?= $totalVendas; ?></span></a></li>
            <li class="<?= $abaAtiva === 'saldo' ? 'active' : ''; ?>"><a data-toggle="tab" href="#tab4">Saldo & Crédito <?php if ($saldoCreditoAtual > 0.009) : ?><span class="cli-tab-badge is-credit">R$ <?= number_format($saldoCreditoAtual, 2, ',', '.'); ?></span><?php endif; ?></a></li>
            <li class="<?= $abaAtiva === 'devolucoes' ? 'active' : ''; ?>"><a data-toggle="tab" href="#tab5">Devoluções & Avarias <?php if ($totalDevolucoes > 0) : ?><span class="cli-tab-badge"><?= $totalDevolucoes; ?></span><?php endif; ?></a></li>
        </ul>
    </div>
    <div class="widget-content tab-content">
        <div id="tab1" class="tab-pane <?= $abaAtiva === 'dados' ? 'active' : ''; ?>" style="min-height: 300px">
            <div class="cli-prof-hero">
                <div class="cli-prof-hero-main">
                    <div class="cli-prof-avatar" aria-hidden="true"><?= htmlspecialchars($iniciaisCli, ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="cli-prof-identity">
                        <h4 class="cli-prof-name"><?= htmlspecialchars($nomeCliLimpo ?: 'Cliente #' . $clienteId, ENT_QUOTES, 'UTF-8'); ?></h4>
                        <div class="cli-prof-badges">
                            <span class="cli-prof-pill">#<?= $clienteId; ?></span>
                            <span class="cli-prof-pill <?= $result->fornecedor == true ? 'is-fornecedor' : 'is-cliente'; ?>">
                                <?= $result->fornecedor == true ? 'Fornecedor' : 'Cliente'; ?>
                            </span>
                            <span class="cli-prof-pill"><i class="bx bx-calendar"></i> Desde <?= htmlspecialchars($dataCadCli, ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="cli-prof-pill"><?= $totalOs; ?> O.S. &middot; <?= $totalVendas; ?> <?= $totalVendas === 1 ? 'Venda' : 'Vendas'; ?></span>
                            <a href="#tab4" class="cli-prof-pill is-saldo js-ir-aba-saldo">
                                <i class="bx bx-wallet"></i> R$ <?= number_format($saldoCreditoAtual, 2, ',', '.'); ?>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="cli-prof-quick-actions">
                    <?php if ($whatsHrefCli !== '') : ?>
                        <a href="<?= htmlspecialchars($whatsHrefCli, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="cli-quick-btn is-whats">
                            <i class="bx bxl-whatsapp"></i> WhatsApp
                        </a>
                    <?php endif; ?>
                    <?php if ($emailCli !== '') : ?>
                        <a href="<?= site_url('mine?e=' . rawurlencode($emailCli)); ?>" target="_blank" rel="noopener" class="cli-quick-btn">
                            <i class="bx bx-key"></i> Área do Cliente
                        </a>
                    <?php endif; ?>
                    <?php if ($podeNovaOsCli) : ?>
                        <a href="<?= site_url('os/adicionar?clientes_id=' . $clienteId); ?>" class="cli-quick-btn is-primary">
                            <i class="bx bx-wrench"></i> Nova O.S.
                        </a>
                    <?php endif; ?>
                    <?php if ($podeNovaVendaCli) : ?>
                        <a href="<?= site_url('vendas/adicionar?clientes_id=' . $clienteId); ?>" class="cli-quick-btn is-accent">
                            <i class="bx bx-cart-add"></i> Nova Venda
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="cli-prof-cards">
                <div class="cli-prof-card">
                    <div class="cli-prof-card-head">
                        <h5 class="cli-prof-card-title"><i class="bx bx-id-card"></i> Identificação</h5>
                    </div>
                    <div class="cli-prof-list">
                        <div class="cli-prof-row">
                            <span class="cli-prof-row-lbl">Nome Completo</span>
                            <span class="cli-prof-row-val"><?= htmlspecialchars($nomeCliLimpo !== '' ? $nomeCliLimpo : '—', ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="cli-prof-row">
                            <span class="cli-prof-row-lbl">CPF / CNPJ</span>
                            <span class="cli-prof-row-val"><?= htmlspecialchars($docCliLimpo !== '' ? $docCliLimpo : '—', ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="cli-prof-row">
                            <span class="cli-prof-row-lbl">Data de Cadastro</span>
                            <span class="cli-prof-row-val"><?= htmlspecialchars($dataCadCli, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="cli-prof-row">
                            <span class="cli-prof-row-lbl">Saldo de Crédito</span>
                            <span class="cli-prof-row-val">
                                <strong style="color: <?= $saldoCreditoAtual > 0.009 ? '#16a34a' : 'inherit'; ?>;">R$ <?= number_format($saldoCreditoAtual, 2, ',', '.'); ?></strong>
                                <a href="#tab4" class="csaldo-ver-link js-ir-aba-saldo">Ver extrato</a>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="cli-prof-card">
                    <div class="cli-prof-card-head">
                        <h5 class="cli-prof-card-title"><i class="bx bx-phone-call"></i> Contatos</h5>
                    </div>
                    <div class="cli-prof-list">
                        <div class="cli-prof-row">
                            <span class="cli-prof-row-lbl">Pessoa de Contato</span>
                            <span class="cli-prof-row-val"><?= htmlspecialchars($contatoCli !== '' ? $contatoCli : '—', ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="cli-prof-row">
                            <span class="cli-prof-row-lbl">Telefone</span>
                            <span class="cli-prof-row-val"><?= htmlspecialchars($telCli !== '' ? $telCli : '—', ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="cli-prof-row">
                            <span class="cli-prof-row-lbl">Celular</span>
                            <span class="cli-prof-row-val">
                                <?php if ($celCli !== '' && $whatsHrefCli !== '') : ?>
                                    <a href="<?= htmlspecialchars($whatsHrefCli, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><?= htmlspecialchars($celCli, ENT_QUOTES, 'UTF-8'); ?></a>
                                <?php else : ?>
                                    <?= htmlspecialchars($celCli !== '' ? $celCli : '—', ENT_QUOTES, 'UTF-8'); ?>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="cli-prof-row">
                            <span class="cli-prof-row-lbl">E-mail</span>
                            <span class="cli-prof-row-val">
                                <?php if ($emailCli !== '') : ?>
                                    <a href="mailto:<?= htmlspecialchars($emailCli, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($emailCli, ENT_QUOTES, 'UTF-8'); ?></a>
                                <?php else : ?>
                                    —
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="cli-prof-card">
                    <div class="cli-prof-card-head">
                        <h5 class="cli-prof-card-title"><i class="bx bx-map-pin"></i> Endereço</h5>
                        <?php if ($mapsUrlCli !== '') : ?>
                            <a href="<?= htmlspecialchars($mapsUrlCli, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="cli-map-chip">
                                <i class="bx bx-map"></i> Mapa
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="cli-prof-list">
                        <div class="cli-prof-row">
                            <span class="cli-prof-row-lbl">Logradouro / Número</span>
                            <span class="cli-prof-row-val">
                                <?php
                                $logrExib = trim($ruaCli . ($numCli !== '' ? ', ' . $numCli : ''));
                                echo htmlspecialchars($logrExib !== '' ? $logrExib : '—', ENT_QUOTES, 'UTF-8');
                                ?>
                            </span>
                        </div>
                        <div class="cli-prof-row">
                            <span class="cli-prof-row-lbl">Complemento</span>
                            <span class="cli-prof-row-val"><?= htmlspecialchars($compCli !== '' ? $compCli : '—', ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="cli-prof-row">
                            <span class="cli-prof-row-lbl">Bairro</span>
                            <span class="cli-prof-row-val"><?= htmlspecialchars($bairroCli !== '' ? $bairroCli : '—', ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="cli-prof-row">
                            <span class="cli-prof-row-lbl">Cidade / UF &middot; CEP</span>
                            <span class="cli-prof-row-val">
                                <?php
                                $cidUfExib = trim($cidadeCli . ($estadoCli !== '' ? ' - ' . $estadoCli : ''));
                                $cidCepExib = trim($cidUfExib . ($cepCli !== '' ? ($cidUfExib !== '' ? ' · ' : '') . $cepCli : ''));
                                echo htmlspecialchars($cidCepExib !== '' ? $cidCepExib : '—', ENT_QUOTES, 'UTF-8');
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!--Tab 2: Ordens de Serviço-->
        <div id="tab2" class="tab-pane <?= $abaAtiva === 'os' ? 'active' : ''; ?>" style="min-height: 300px">
            <div class="cli-tab-desktop table-responsive">
                <table class="table table-bordered table-custom" style="white-space: nowrap;">
                    <thead>
                        <tr>
                            <th>N° OS</th>
                            <th>Data Inicial</th>
                            <th>Data Final</th>
                            <th>Status</th>
                            <th>Descrição</th>
                            <th>Defeito</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (! $results) : ?>
                            <tr>
                                <td colspan="7">Nenhuma OS Cadastrada</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($results as $r) :
                                $dataInicial = $r->dataInicial ? date('d/m/Y', strtotime($r->dataInicial)) : '';
                                $dataFinal = $r->dataFinal ? date('d/m/Y', strtotime($r->dataFinal)) : '';
                                $corOs = $corStatusCli($r->status ?? '');
                                $descLimpa = trim(strip_tags(html_entity_decode((string) $r->descricaoProduto, ENT_QUOTES, 'UTF-8')));
                                $defLimpo = trim(strip_tags(html_entity_decode((string) $r->defeito, ENT_QUOTES, 'UTF-8')));
                                ?>
                                <tr>
                                    <td><?= (int) $r->idOs; ?></td>
                                    <td><?= $dataInicial; ?></td>
                                    <td><?= $dataFinal; ?></td>
                                    <td><span class="badge" style="background-color: <?= $corOs; ?>; border-color: <?= $corOs; ?>;"><?= htmlspecialchars((string) ($r->status ?: '—'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td style="white-space: normal; min-width: 160px;"><?= htmlspecialchars(mb_strimwidth($descLimpa, 0, 90, '...'), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td style="white-space: normal; min-width: 140px;"><?= htmlspecialchars(mb_strimwidth($defLimpo, 0, 90, '...'), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) : ?>
                                            <a href="<?= base_url() ?>index.php/os/visualizar/<?= (int) $r->idOs ?>" style="margin-right: 4px" class="btn tip-top" title="Ver mais detalhes"><i class="fas fa-eye"></i></a>
                                        <?php endif; ?>
                                        <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) : ?>
                                            <a href="<?= base_url() ?>index.php/os/editar/<?= (int) $r->idOs ?>" class="btn btn-info tip-top" title="Editar OS"><i class="fas fa-edit"></i></a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="cli-tab-mobile">
                <div class="cli-tab-mgrid">
                    <?php if (! $results) : ?>
                        <div class="cli-tab-mempty">Nenhuma OS Cadastrada</div>
                    <?php else : ?>
                        <?php foreach ($results as $r) :
                            $dataInicial = $r->dataInicial ? date('d/m/Y', strtotime($r->dataInicial)) : '—';
                            $dataFinal = $r->dataFinal ? date('d/m/Y', strtotime($r->dataFinal)) : '—';
                            $corOs = $corStatusCli($r->status ?? '');
                            $descLimpa = trim(strip_tags(html_entity_decode((string) $r->descricaoProduto, ENT_QUOTES, 'UTF-8')));
                            $defLimpo = trim(strip_tags(html_entity_decode((string) $r->defeito, ENT_QUOTES, 'UTF-8')));
                            $podeVerOsCard = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');
                            $podeEditOsCard = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs');
                            ?>
                            <div class="cli-tab-mcard">
                                <div class="cli-tab-mcard-head">
                                    <span class="cli-tab-mcard-id">OS #<?= (int) $r->idOs; ?></span>
                                    <span class="badge" style="background-color: <?= $corOs; ?>; border-color: <?= $corOs; ?>;"><?= htmlspecialchars((string) ($r->status ?: '—'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="cli-tab-mcard-meta">
                                    <div class="cli-tab-mcard-box">
                                        <span class="cli-tab-mcard-lbl">Data Inicial</span>
                                        <span class="cli-tab-mcard-val"><?= $dataInicial; ?></span>
                                    </div>
                                    <div class="cli-tab-mcard-box">
                                        <span class="cli-tab-mcard-lbl">Data Final</span>
                                        <span class="cli-tab-mcard-val"><?= $dataFinal; ?></span>
                                    </div>
                                    <?php if ($descLimpa !== '') : ?>
                                        <div class="cli-tab-mcard-box is-full">
                                            <span class="cli-tab-mcard-lbl">Descrição</span>
                                            <span class="cli-tab-mcard-val"><?= htmlspecialchars(mb_strimwidth($descLimpa, 0, 120, '...'), ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($defLimpo !== '') : ?>
                                        <div class="cli-tab-mcard-box is-full">
                                            <span class="cli-tab-mcard-lbl">Defeito</span>
                                            <span class="cli-tab-mcard-val"><?= htmlspecialchars(mb_strimwidth($defLimpo, 0, 120, '...'), ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php if ($podeVerOsCard || $podeEditOsCard) : ?>
                                    <div class="cli-tab-mcard-actions">
                                        <?php if ($podeVerOsCard) : ?>
                                            <a href="<?= base_url() ?>index.php/os/visualizar/<?= (int) $r->idOs ?>" class="cli-card-action-btn"><i class="fas fa-eye"></i> Visualizar</a>
                                        <?php endif; ?>
                                        <?php if ($podeEditOsCard) : ?>
                                            <a href="<?= base_url() ?>index.php/os/editar/<?= (int) $r->idOs ?>" class="cli-card-action-btn is-edit"><i class="fas fa-edit"></i> Editar</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <?= $renderPaginacaoCli('os', $osPage, $osTotalPages, $totalOs, 'os_page'); ?>
        </div>

        <!--Tab 3: Vendas-->
        <div id="tab3" class="tab-pane <?= $abaAtiva === 'vendas' ? 'active' : ''; ?>" style="min-height: 300px">
            <div class="cli-tab-desktop table-responsive">
                <table class="table table-bordered table-custom" style="white-space: nowrap;">
                    <thead>
                        <tr>
                            <th>N° Venda</th>
                            <th>Data</th>
                            <th>Status</th>
                            <th>Faturado</th>
                            <th>Total</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (! $result_vendas) : ?>
                            <tr>
                                <td colspan="6">Nenhuma venda cadastrada</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($result_vendas as $r) :
                                $dataVenda = $r->dataVenda ? date('d/m/Y', strtotime($r->dataVenda)) : '';
                                $faturado = $r->faturado == 1 ? 'Sim' : 'Não';
                                $corVenda = $corStatusCli($r->status ?? '');
                                $valorVenda = (float) (($r->valor_desconto != 0 ? $r->valor_desconto : $r->valorTotal) ?: 0);
                                ?>
                                <tr>
                                    <td><?= (int) $r->idVendas; ?></td>
                                    <td><?= $dataVenda; ?></td>
                                    <td><span class="badge" style="background-color: <?= $corVenda; ?>; border-color: <?= $corVenda; ?>;"><?= htmlspecialchars((string) ($r->status ?: '—'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td><?= $faturado; ?></td>
                                    <td>R$ <?= number_format($valorVenda, 2, ',', '.'); ?></td>
                                    <td>
                                        <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vVenda')) : ?>
                                            <a href="<?= base_url() ?>index.php/vendas/visualizar/<?= (int) $r->idVendas ?>" style="margin-right: 4px" class="btn tip-top" title="Ver mais detalhes"><i class="fas fa-eye"></i></a>
                                        <?php endif; ?>
                                        <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda')) : ?>
                                            <a href="<?= base_url() ?>index.php/vendas/editar/<?= (int) $r->idVendas ?>" class="btn btn-info tip-top" title="Editar Venda"><i class="fas fa-edit"></i></a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="cli-tab-mobile">
                <div class="cli-tab-mgrid">
                    <?php if (! $result_vendas) : ?>
                        <div class="cli-tab-mempty">Nenhuma venda cadastrada</div>
                    <?php else : ?>
                        <?php foreach ($result_vendas as $r) :
                            $dataVenda = $r->dataVenda ? date('d/m/Y', strtotime($r->dataVenda)) : '—';
                            $faturado = $r->faturado == 1 ? 'Sim' : 'Não';
                            $corVenda = $corStatusCli($r->status ?? '');
                            $valorVenda = (float) (($r->valor_desconto != 0 ? $r->valor_desconto : $r->valorTotal) ?: 0);
                            $podeVerVendaCard = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'vVenda');
                            $podeEditVendaCard = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda');
                            ?>
                            <div class="cli-tab-mcard">
                                <div class="cli-tab-mcard-head">
                                    <span class="cli-tab-mcard-id">Venda #<?= (int) $r->idVendas; ?></span>
                                    <span class="badge" style="background-color: <?= $corVenda; ?>; border-color: <?= $corVenda; ?>;"><?= htmlspecialchars((string) ($r->status ?: '—'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="cli-tab-mcard-meta">
                                    <div class="cli-tab-mcard-box">
                                        <span class="cli-tab-mcard-lbl">Data</span>
                                        <span class="cli-tab-mcard-val"><?= $dataVenda; ?></span>
                                    </div>
                                    <div class="cli-tab-mcard-box">
                                        <span class="cli-tab-mcard-lbl">Faturado</span>
                                        <span class="cli-tab-mcard-val"><?= $faturado; ?></span>
                                    </div>
                                    <div class="cli-tab-mcard-box is-full">
                                        <span class="cli-tab-mcard-lbl">Total</span>
                                        <span class="cli-tab-mcard-val">R$ <?= number_format($valorVenda, 2, ',', '.'); ?></span>
                                    </div>
                                </div>
                                <?php if ($podeVerVendaCard || $podeEditVendaCard) : ?>
                                    <div class="cli-tab-mcard-actions">
                                        <?php if ($podeVerVendaCard) : ?>
                                            <a href="<?= base_url() ?>index.php/vendas/visualizar/<?= (int) $r->idVendas ?>" class="cli-card-action-btn"><i class="fas fa-eye"></i> Visualizar</a>
                                        <?php endif; ?>
                                        <?php if ($podeEditVendaCard) : ?>
                                            <a href="<?= base_url() ?>index.php/vendas/editar/<?= (int) $r->idVendas ?>" class="cli-card-action-btn is-edit"><i class="fas fa-edit"></i> Editar</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <?= $renderPaginacaoCli('vendas', $vendasPage, $vendasTotalPages, $totalVendas, 'vendas_page'); ?>
        </div>

        <!--Tab 4: Saldo & Crédito-->
        <div id="tab4" class="tab-pane <?= $abaAtiva === 'saldo' ? 'active' : ''; ?>" style="min-height: 300px">
            <div class="csaldo-wrap">
                <div class="csaldo-kpis">
                    <div class="csaldo-kpi is-pos">
                        <small>Crédito Disponível</small>
                        <strong>R$ <?= number_format($saldoCreditoAtual, 2, ',', '.'); ?></strong>
                    </div>
                    <div class="csaldo-kpi <?= $totalDebitos > 0.009 ? 'is-neg' : 'is-neu'; ?>">
                        <small>Débitos em Aberto (<?= count($debitosAbertos); ?>)</small>
                        <strong>R$ <?= number_format($totalDebitos, 2, ',', '.'); ?></strong>
                    </div>
                    <div class="csaldo-kpi <?= $saldoLiquido >= 0 ? 'is-neu' : 'is-neg'; ?>">
                        <small>Posição Líquida</small>
                        <strong><?= $saldoLiquido < 0 ? '− ' : ''; ?>R$ <?= number_format(abs($saldoLiquido), 2, ',', '.'); ?></strong>
                    </div>
                </div>

                <?php if ($podeEditarCli) : ?>
                    <div class="csaldo-actions">
                        <button type="button" class="button btn btn-success js-open-mov-saldo" data-acao="adicionar_credito">
                            <span class="button__icon"><i class="bx bx-plus-circle"></i></span>
                            <span class="button__text2">Adicionar Crédito</span>
                        </button>
                        <?php if ($saldoCreditoAtual > 0.009) : ?>
                            <button type="button" class="button btn btn-warning js-open-mov-saldo" data-acao="devolver_saldo">
                                <span class="button__icon"><i class="bx bx-money"></i></span>
                                <span class="button__text2">Devolver / Resgatar</span>
                            </button>
                        <?php endif; ?>
                        <?php if ($saldoCreditoAtual > 0.009 && $totalDebitos > 0.009) : ?>
                            <form method="post" action="<?= site_url('clientes/movimentarSaldo'); ?>" id="formAbaterDebitosCliente" style="margin:0;">
                                <input type="hidden" name="clientes_id" value="<?= $clienteId; ?>">
                                <input type="hidden" name="acao" value="abater_debitos">
                                <button type="button" class="button btn btn-info" id="btnAbaterDebitosCliente">
                                    <span class="button__icon"><i class="bx bx-check-double"></i></span>
                                    <span class="button__text2">Abater Débitos</span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (! empty($debitosAbertos)) : ?>
                    <div>
                        <h5 class="csaldo-block-title"><i class="bx bx-time-five" style="color:#dc2626;"></i> Débitos em Aberto</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered table-custom" style="white-space: nowrap;">
                                <thead>
                                    <tr>
                                        <th>Lançamento</th>
                                        <th>Descrição</th>
                                        <th>Vencimento</th>
                                        <th>Valor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($debitosAbertos as $deb) : ?>
                                        <tr>
                                            <td>#<?= (int) $deb['id']; ?></td>
                                            <td style="white-space: normal; min-width: 180px;"><?= htmlspecialchars((string) $deb['descricao'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?= htmlspecialchars((string) $deb['vencimento'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><strong>R$ <?= number_format((float) $deb['valor'], 2, ',', '.'); ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <div>
                    <h5 class="csaldo-block-title"><i class="bx bx-history" style="color:#0284c7;"></i> Histórico de Movimentações</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-custom" style="white-space: nowrap;">
                            <thead>
                                <tr>
                                    <th>Data/Hora</th>
                                    <th>Tipo</th>
                                    <th>Descrição</th>
                                    <th>Valor</th>
                                    <th>Saldo Após</th>
                                    <th>Operador</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($saldoMovs)) : ?>
                                    <tr>
                                        <td colspan="6">Nenhuma movimentação de saldo registrada para este cliente.</td>
                                    </tr>
                                <?php else : ?>
                                    <?php foreach ($saldoMovs as $mov) :
                                        $dirMov = (string) ($mov->direcao ?? '');
                                        $isEntrada = $dirMov === 'entrada';
                                        $isNeutro = $dirMov === 'neutro';
                                        $tipoLbl = 'Movimentação';
                                        $badgeCls = $isNeutro ? 'is-info' : ($isEntrada ? 'is-in' : 'is-out');
                                        switch ((string) ($mov->tipo ?? '')) {
                                            case 'credito_cancelamento':
                                                $tipoLbl = 'Crédito Cancelamento';
                                                break;
                                            case 'credito_devolucao':
                                                $tipoLbl = 'Crédito Devolução';
                                                break;
                                            case 'credito_avaria':
                                                $tipoLbl = 'Crédito Avaria';
                                                break;
                                            case 'devolucao_dinheiro':
                                                $tipoLbl = 'Devolução em Dinheiro';
                                                $badgeCls = 'is-info';
                                                break;
                                            case 'uso_faturamento':
                                                $tipoLbl = 'Uso no Faturamento';
                                                $badgeCls = 'is-info';
                                                break;
                                            case 'abatimento_debito':
                                                $tipoLbl = 'Abatimento de Débito';
                                                $badgeCls = 'is-info';
                                                break;
                                            case 'ajuste_credito':
                                                $tipoLbl = 'Crédito Manual';
                                                break;
                                            case 'devolucao_saldo':
                                                $tipoLbl = 'Devolução / Resgate';
                                                break;
                                        }
                                        $dataMov = ! empty($mov->criado_em) ? date('d/m/Y H:i', strtotime((string) $mov->criado_em)) : '—';
                                        $descMov = html_entity_decode((string) ($mov->descricao ?? ''), ENT_QUOTES, 'UTF-8');
                                        $opNome = trim(html_entity_decode((string) ($mov->usuario_nome ?? ''), ENT_QUOTES, 'UTF-8')) ?: '—';
                                        $valorCor = $isNeutro ? '#0284c7' : ($isEntrada ? '#16a34a' : '#ea580c');
                                        $valorSinal = $isNeutro ? '' : ($isEntrada ? '+ ' : '− ');
                                        ?>
                                        <tr>
                                            <td><?= $dataMov; ?></td>
                                            <td><span class="csaldo-badge <?= $badgeCls; ?>"><?= $tipoLbl; ?></span></td>
                                            <td style="white-space: normal; min-width: 180px;"><?= htmlspecialchars($descMov, ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td style="font-weight: 700; color: <?= $valorCor; ?>;">
                                                <?= $valorSinal; ?>R$ <?= number_format((float) $mov->valor, 2, ',', '.'); ?>
                                            </td>
                                            <td><strong>R$ <?= number_format((float) $mov->saldo_posterior, 2, ',', '.'); ?></strong></td>
                                            <td><?= htmlspecialchars($opNome, ENT_QUOTES, 'UTF-8'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?= $renderPaginacaoCli('saldo', $saldoPage, $saldoTotalPages, $totalMovs, 'saldo_page'); ?>
                </div>
            </div>
        </div>

        <!--Tab 5: Devoluções & Avarias-->
        <div id="tab5" class="tab-pane <?= $abaAtiva === 'devolucoes' ? 'active' : ''; ?>" style="min-height: 300px">
            <div class="csaldo-wrap">
                <h5 class="csaldo-block-title"><i class="bx bx-revision" style="color:#b45309;"></i> Histórico de Itens Devolvidos ou Cancelados por Avaria</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-custom" style="white-space: nowrap;">
                        <thead>
                            <tr>
                                <th>Data/Hora</th>
                                <th>Documento</th>
                                <th>Produto</th>
                                <th>Qtd.</th>
                                <th>Motivo</th>
                                <th>Estoque</th>
                                <th>Valor</th>
                                <th>Destino Financeiro</th>
                                <th>Operador</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($itensCanceladosCli)) : ?>
                                <tr>
                                    <td colspan="9">Nenhuma devolução ou avaria registrada para este cliente.</td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ($itensCanceladosCli as $ic) :
                                    $motivoIc = (string) ($ic->motivo ?? 'devolucao');
                                    $isAvaria = $motivoIc === 'avaria';
                                    $isTroca = $motivoIc === 'troca';
                                    $nomeProdIc = trim((string) ($ic->produto_descricao ?? 'Produto') . (! empty($ic->variacao_nome) ? ' - ' . $ic->variacao_nome : ''));
                                    $dataIc = ! empty($ic->criado_em) ? date('d/m/Y H:i', strtotime((string) $ic->criado_em)) : '—';
                                    $qtdIc = (float) ($ic->quantidade ?? 0);
                                    $qtdFmt = floor($qtdIc) == $qtdIc ? (string) (int) $qtdIc : rtrim(rtrim(number_format($qtdIc, 2, ',', ''), '0'), ',');
                                    switch ((string) ($ic->destino_financeiro ?? '')) {
                                        case 'credito':
                                            $destLbl = 'Crédito ao cliente';
                                            $destCls = 'is-in';
                                            break;
                                        case 'devolucao_dinheiro':
                                            $destLbl = 'Devolução em dinheiro';
                                            $destCls = 'is-info';
                                            break;
                                        case 'abatimento_debito':
                                            $destLbl = 'Abatimento de débito';
                                            $destCls = 'is-info';
                                            break;
                                        case 'ajuste_pendente':
                                            $destLbl = 'Abatido do pendente';
                                            $destCls = 'is-out';
                                            break;
                                        case 'troca_peca':
                                            $destLbl = 'Troca de peça';
                                            $destCls = 'is-info';
                                            break;
                                        case 'troca_credito':
                                            $destLbl = 'Troca com crédito';
                                            $destCls = 'is-in';
                                            break;
                                        case 'troca_debito':
                                            $destLbl = 'Troca com débito';
                                            $destCls = 'is-out';
                                            break;
                                        case 'troca_pago':
                                            $destLbl = 'Troca paga';
                                            $destCls = 'is-in';
                                            break;
                                        case 'troca_abatimento':
                                            $destLbl = 'Troca com abatimento';
                                            $destCls = 'is-info';
                                            break;
                                        case 'troca_devolucao':
                                            $destLbl = 'Troca com devolução';
                                            $destCls = 'is-info';
                                            break;
                                        case 'troca_outro':
                                            $destLbl = 'Troca por outro produto';
                                            $destCls = 'is-info';
                                            break;
                                        default:
                                            $destLbl = 'Sem financeiro';
                                            $destCls = 'is-out';
                                            break;
                                    }
                                    $opIc = trim(html_entity_decode((string) ($ic->usuario_nome ?? ''), ENT_QUOTES, 'UTF-8')) ?: '—';
                                    $isOsDoc = (($ic->tipo_origem ?? '') === 'os') || (! empty($ic->os_id) && empty($ic->vendas_id));
                                    $docIdIc = $isOsDoc ? (int) ($ic->os_id ?? 0) : (int) ($ic->vendas_id ?? 0);
                                    $docUrlIc = $isOsDoc ? site_url('os/visualizar/' . $docIdIc) : site_url('vendas/visualizar/' . $docIdIc);
                                    $docLabelIc = ($isOsDoc ? 'OS #' : 'Venda #') . $docIdIc;
                                    ?>
                                    <tr>
                                        <td><?= $dataIc; ?></td>
                                        <td>
                                            <?php if ($docIdIc > 0) : ?>
                                                <a href="<?= $docUrlIc; ?>" target="_blank" style="font-weight:700;"><?= $docLabelIc; ?></a>
                                            <?php else : ?>
                                                <span>—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="white-space: normal; min-width: 170px;">
                                            <strong><?= htmlspecialchars($nomeProdIc, ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <?php if (! empty($ic->observacao)) : ?>
                                                <br><small class="muted"><?= htmlspecialchars((string) $ic->observacao, ENT_QUOTES, 'UTF-8'); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?= $qtdFmt; ?></strong></td>
                                        <td>
                                            <span class="csaldo-badge <?= $isAvaria ? 'is-out' : 'is-info'; ?>"><?= $isTroca ? 'Troca' : ($isAvaria ? 'Avaria' : 'Devolução'); ?></span>
                                            <?php if (($isAvaria || $isTroca) && ! empty($ic->fornecedor)) : ?>
                                                <br><small class="muted">Fornecedor: <?= htmlspecialchars((string) $ic->fornecedor, ENT_QUOTES, 'UTF-8'); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $isTroca ? 'Nova peça retirada' : (! empty($ic->retornou_estoque) ? 'Retornou' : 'Descarte'); ?></td>
                                        <td><strong>R$ <?= number_format((float) $ic->valor_total, 2, ',', '.'); ?></strong></td>
                                        <td style="white-space: normal; min-width: 180px;">
                                            <span class="csaldo-badge <?= $destCls; ?>"><?= $destLbl; ?></span>
                                            <?php if (! empty($ic->detalhes_financeiros)) : ?>
                                                <br><small class="muted"><?= htmlspecialchars((string) $ic->detalhes_financeiros, ENT_QUOTES, 'UTF-8'); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($opIc, ENT_QUOTES, 'UTF-8'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?= $renderPaginacaoCli('devolucoes', $devolucoesPage, $devolucoesTotalPages, $totalDevolucoes, 'devolucoes_page'); ?>
            </div>
        </div>
    </div>
    <div class="modal-footer cli-footer-actions">
        <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'rCliente')) : ?>
            <a title="Raio-X do Cliente" class="button btn btn-mini btn-primary" href="<?= site_url('relatorios/clientes?cliente_id=' . $clienteId . '&periodo=todos') ?>">
                <span class="button__icon"><i class="bx bx-line-chart"></i></span>
                <span class="button__text2">Raio-X</span>
            </a>
        <?php endif; ?>
        <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'eCliente')) : ?>
            <a title="Editar Cliente" class="button btn btn-mini btn-info" href="<?= base_url() ?>index.php/clientes/editar/<?= $clienteId; ?>">
                <span class="button__icon"><i class="bx bx-edit"></i></span> <span class="button__text2">Editar</span>
            </a>
        <?php endif; ?>
        <a title="Voltar" class="button btn btn-mini btn-warning" href="<?= site_url('clientes/gerenciar?focus_id=' . $clienteId); ?>">
            <span class="button__icon"><i class="bx bx-undo"></i></span><span class="button__text2">Voltar</span>
        </a>
    </div>
</div>

<?php if ($podeEditarCli) : ?>
<div id="modal-movimentar-saldo" class="modal hide fade csaldo-modal<?= $isDarkCli ? ' csaldo-dark' : ''; ?>" tabindex="-1" role="dialog" aria-labelledby="movSaldoTitulo" aria-hidden="true">
    <form method="post" action="<?= site_url('clientes/movimentarSaldo'); ?>" id="formMovimentarSaldo" style="margin:0;">
        <div class="modal-header">
            <h3 id="movSaldoTitulo"><i class="bx bx-wallet"></i> <span id="movSaldoTituloTxt">Movimentar Saldo</span></h3>
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="clientes_id" value="<?= $clienteId; ?>">
            <input type="hidden" name="acao" id="movSaldoAcao" value="adicionar_credito">
            <p style="margin: 0 0 10px; font-size: 12.5px;">Saldo atual disponível: <strong>R$ <?= number_format($saldoCreditoAtual, 2, ',', '.'); ?></strong></p>
            <label for="movSaldoValor">Valor (R$)*</label>
            <input type="text" name="valor" id="movSaldoValor" inputmode="numeric" placeholder="0,00" required>
            <label for="movSaldoDesc">Motivo / Observação</label>
            <input type="text" name="descricao" id="movSaldoDesc" placeholder="Opcional">
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span><span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-success" id="movSaldoSubmitBtn">
                <span class="button__icon"><i class="bx bx-check"></i></span><span class="button__text2">Confirmar</span>
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<script type="text/javascript">
(function ($) {
    $(document).on('click', '.js-ir-aba-saldo', function (e) {
        e.preventDefault();
        $('a[href="#tab4"]').tab('show');
    });

    var $movModal = $('#modal-movimentar-saldo');
    if ($movModal.length) {
        if ($movModal.parent()[0] !== document.body) {
            $movModal.appendTo(document.body);
        }
        if (window.MaposMoneyInput) {
            window.MaposMoneyInput.attach('#movSaldoValor');
        }
        $movModal.on('show', function (e) {
            if (e.target !== this) return;
            $('html, body').addClass('csaldo-modal-open');
        }).on('hidden', function (e) {
            if (e.target !== this) return;
            if ($('.modal.in').not('#modal-movimentar-saldo').length === 0) {
                $('html, body').removeClass('csaldo-modal-open');
            }
        });

        $(document).on('click', '.js-open-mov-saldo', function () {
            var acao = $(this).data('acao');
            $('#movSaldoAcao').val(acao);
            $('#movSaldoValor').val('');
            $('#movSaldoDesc').val('');
            if (acao === 'devolver_saldo') {
                $('#movSaldoTituloTxt').text('Devolver / Resgatar Saldo');
                $('#movSaldoDesc').attr('placeholder', 'Ex.: Devolução em dinheiro / PIX ao cliente');
            } else {
                $('#movSaldoTituloTxt').text('Adicionar Crédito ao Cliente');
                $('#movSaldoDesc').attr('placeholder', 'Ex.: Crédito antecipado / bonificação');
            }
            $movModal.modal('show');
            setTimeout(function () { $('#movSaldoValor').focus(); }, 180);
        });
    }

    $('#btnAbaterDebitosCliente').on('click', function () {
        Swal.fire({
            type: 'question',
            title: 'Abater débitos com crédito?',
            text: 'O saldo disponível será utilizado para quitar ou abater os lançamentos em aberto deste cliente.',
            showCancelButton: true,
            confirmButtonText: 'Sim, abater',
            cancelButtonText: 'Cancelar'
        }).then(function (res) {
            if (res && res.value) {
                $('#formAbaterDebitosCliente').submit();
            }
        });
    });
})(jQuery);
</script>
