<?php if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}
$permissaoQs = $this->session->userdata('permissao');
$atalhosAcoes = [];
if ($this->permission->checkPermission($permissaoQs, 'vPdv')) {
    $atalhosAcoes[] = ['titulo' => 'Frente de Caixa', 'subtitulo' => 'Abrir PDV rápido', 'icone' => 'bx-store-alt', 'url' => site_url('pdv')];
}
if ($this->permission->checkPermission($permissaoQs, 'aOs')) {
    $atalhosAcoes[] = ['titulo' => 'Nova Ordem de Serviço', 'subtitulo' => 'Abrir O.S.', 'icone' => 'bx-plus-circle', 'url' => site_url('os/adicionar')];
}
if ($this->permission->checkPermission($permissaoQs, 'aVenda')) {
    $atalhosAcoes[] = ['titulo' => 'Nova Venda', 'subtitulo' => 'Iniciar venda', 'icone' => 'bx-cart-alt', 'url' => site_url('vendas/adicionar')];
}
if ($this->permission->checkPermission($permissaoQs, 'aCliente')) {
    $atalhosAcoes[] = ['titulo' => 'Novo Cliente', 'subtitulo' => 'Cadastrar cliente ou fornecedor', 'icone' => 'bx-user-plus', 'url' => site_url('clientes/adicionar')];
}

$atalhosModulos = [];
if ($this->permission->checkPermission($permissaoQs, 'vAgenda')) {
    $atalhosModulos[] = ['titulo' => 'Agenda & Fluxos', 'subtitulo' => 'Horários e fluxos de trabalho', 'icone' => 'bx-calendar-event', 'url' => site_url('agenda')];
}
if ($this->permission->checkPermission($permissaoQs, 'vProduto')) {
    $atalhosModulos[] = ['titulo' => 'Produtos & Estoque', 'subtitulo' => 'Peças, variações e histórico', 'icone' => 'bx-package', 'url' => site_url('produtos')];
}
if ($this->permission->checkPermission($permissaoQs, 'rProduto')) {
    $atalhosModulos[] = ['titulo' => 'Raio-X de Produtos', 'subtitulo' => 'Vendas, margem e lucro por item', 'icone' => 'bx-analyse', 'url' => site_url('relatorios/produtos')];
}
if ($this->permission->checkPermission($permissaoQs, 'vPedidoCompra')) {
    $atalhosModulos[] = ['titulo' => 'Pedido de Compra', 'subtitulo' => 'Prioridades e pedidos de clientes', 'icone' => 'bx-notepad', 'url' => site_url('pedido_compra')];
}
if ($this->permission->checkPermission($permissaoQs, 'vPosServico')) {
    $atalhosModulos[] = ['titulo' => 'Pós-Serviço', 'subtitulo' => 'Feedbacks, retornos e cupons', 'icone' => 'bx-heart-circle', 'url' => site_url('pos_servico')];
}
if (
    $this->permission->checkPermission($permissaoQs, 'vVendedores')
    || $this->permission->checkPermission($permissaoQs, 'rDesempenho')
    || $this->permission->checkPermission($permissaoQs, 'cUsuario')
    || $this->permission->checkPermission($permissaoQs, 'cSistema')
) {
    $atalhosModulos[] = ['titulo' => 'Vendedores', 'subtitulo' => 'Carteira, metas e comissões', 'icone' => 'bx-user-check', 'url' => site_url('vendedores')];
}
if ($this->permission->checkPermission($permissaoQs, 'vLancamento')) {
    $atalhosModulos[] = ['titulo' => 'Lançamentos Financeiros', 'subtitulo' => 'Receitas e despesas', 'icone' => 'bx-wallet', 'url' => site_url('financeiro/lancamentos')];
}
if ($this->permission->checkPermission($permissaoQs, 'cSistema')) {
    $atalhosModulos[] = ['titulo' => 'Atualizações', 'subtitulo' => 'Verificar novas versões', 'icone' => 'bxl-github', 'url' => site_url('mapos/configurar?tab=atualizacoes')];
}
$atalhosGrupos = [];
if (! empty($atalhosAcoes)) {
    $atalhosGrupos[] = ['rotulo' => 'Ações Rápidas', 'icone' => 'bx-bolt-circle', 'itens' => $atalhosAcoes];
}
if (! empty($atalhosModulos)) {
    $atalhosGrupos[] = ['rotulo' => 'Módulos & Análises', 'icone' => 'bx-grid-alt', 'itens' => $atalhosModulos];
}
?>
<style>
    html.mapos-qs-open,
    body.mapos-qs-open {
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }

    #mapos-quick-search-overlay,
    #mapos-quick-search-overlay *,
    #mapos-quick-search-overlay *::before,
    #mapos-quick-search-overlay *::after {
        box-sizing: border-box;
    }

    #mapos-quick-search-overlay {
        position: fixed;
        inset: 0;
        z-index: 100150;
        display: none;
        align-items: flex-start;
        justify-content: center;
        padding: min(10vh, 72px) 10px 14px;
        background: rgba(15, 23, 42, 0.62);
        backdrop-filter: blur(4px);
    }

    #mapos-quick-search-overlay.is-open {
        display: flex;
    }

    #mapos-quick-search-dialog {
        width: min(620px, calc(100vw - 20px));
        max-height: calc(100dvh - 28px);
        background: #ffffff;
        color: #0f172a;
        border-radius: 14px;
        border: 1px solid rgba(148, 163, 184, 0.35);
        box-shadow: 0 25px 65px rgba(15, 23, 42, 0.38);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .mapos-qs-header {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 14px;
        border-bottom: 1px solid #e2e8f0;
        flex-shrink: 0;
        background: #f8fafc;
    }

    .mapos-qs-header > i {
        font-size: 20px;
        color: #0284c7;
        flex-shrink: 0;
    }

    #mapos-qs-input {
        flex: 1 1 auto;
        min-width: 0;
        width: 100%;
        border: none !important;
        background: transparent !important;
        box-shadow: none !important;
        outline: none !important;
        font-size: 15px !important;
        font-weight: 500;
        color: #0f172a !important;
        margin: 0 !important;
        padding: 2px 0 !important;
        height: auto !important;
    }

    .mapos-qs-close-btn {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        border-radius: 6px;
        padding: 3px 8px;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        flex-shrink: 0;
    }

    .mapos-qs-close-btn:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .mapos-qs-body {
        flex: 1 1 auto;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 10px 10px 12px;
        max-height: 64dvh;
    }

    .mapos-qs-group-title {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        padding: 8px 10px 4px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .mapos-qs-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 11px;
        border-radius: 9px;
        text-decoration: none !important;
        color: #0f172a !important;
        transition: background 0.12s ease;
        cursor: pointer;
    }

    .mapos-qs-item:hover,
    .mapos-qs-item.is-active {
        background: #e0f2fe;
        color: #0369a1 !important;
    }

    .mapos-qs-item-main {
        min-width: 0;
        flex: 1 1 auto;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .mapos-qs-item-icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        background: #f1f5f9;
        color: #0284c7;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }

    .mapos-qs-item.is-active .mapos-qs-item-icon {
        background: #bae6fd;
    }

    .mapos-qs-item-text {
        min-width: 0;
        flex: 1 1 auto;
    }

    .mapos-qs-item-title-row {
        display: flex;
        align-items: center;
        gap: 6px;
        min-width: 0;
    }

    .mapos-qs-item-title {
        font-size: 13.5px;
        font-weight: 700;
        line-height: 1.3;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        min-width: 0;
    }

    .mapos-qs-item-badge {
        display: inline-flex;
        align-items: center;
        padding: 1px 7px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        line-height: 1.4;
        background: #dbeafe;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        white-space: nowrap;
        flex-shrink: 0;
        max-width: 120px;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .mapos-qs-item-right {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }

    .mapos-qs-item-price {
        font-size: 12.5px;
        font-weight: 800;
        color: #15803d;
        background: rgba(22, 163, 74, 0.1);
        border: 1px solid rgba(22, 163, 74, 0.24);
        border-radius: 7px;
        padding: 2px 7px;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .mapos-qs-item-sub {
        font-size: 11.8px;
        color: #64748b;
        line-height: 1.3;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .mapos-qs-empty {
        text-align: center;
        padding: 26px 14px;
        color: #64748b;
        font-size: 13px;
    }

    .mapos-qs-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        padding: 9px 14px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        font-size: 11.5px;
        color: #64748b;
        flex-shrink: 0;
    }

    .mapos-qs-footer-hints {
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }

    .mapos-qs-kbd {
        display: inline-block;
        padding: 1px 5px;
        border-radius: 4px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 10.5px;
        font-weight: 700;
        font-family: inherit;
    }

    .mapos-qs-filters {
        display: none;
        align-items: center;
        gap: 6px;
        padding: 8px 12px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        overflow-x: auto;
        flex-wrap: nowrap;
        white-space: nowrap;
        scrollbar-width: none;
        flex-shrink: 0;
    }

    .mapos-qs-filters::-webkit-scrollbar {
        display: none;
    }

    .mapos-qs-filters.is-visible {
        display: flex;
    }

    .mapos-qs-filter-pill {
        flex: 0 0 auto;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 11.5px;
        font-weight: 700;
        line-height: 1.25;
        cursor: pointer;
        white-space: nowrap;
        transition: background 0.14s ease, border-color 0.14s ease, color 0.14s ease;
    }

    .mapos-qs-filter-pill:hover {
        border-color: #0284c7;
        color: #0369a1;
    }

    .mapos-qs-filter-pill.is-active {
        background: #0284c7;
        border-color: #0284c7;
        color: #ffffff;
    }

    .mapos-qs-count {
        font-size: 11.5px;
        font-weight: 600;
        color: #64748b;
    }

    html.mapos-theme-dark .mapos-qs-filters {
        background: #171b2b;
        border-color: #2e3650;
    }

    html.mapos-theme-dark .mapos-qs-filter-pill {
        background: #232a40;
        border-color: #334155;
        color: #cbd5e1;
    }

    html.mapos-theme-dark .mapos-qs-filter-pill.is-active {
        background: #0284c7;
        border-color: #0284c7;
        color: #ffffff;
    }

    html.mapos-theme-dark .mapos-qs-count {
        color: #94a3b8;
    }

    #mapos-qs-full-search {
        font-weight: 700;
        color: #0284c7;
        text-decoration: none;
    }

    #mapos-qs-full-search:hover {
        text-decoration: underline;
    }

    @media (max-width: 560px) {
        #mapos-quick-search-overlay {
            padding: 14px 8px;
        }
        .mapos-qs-footer-hints {
            display: none;
        }
    }

    html.mapos-theme-dark #mapos-quick-search-dialog {
        background: #171b2b;
        color: #e2e8f0;
        border-color: #2e3650;
        box-shadow: 0 25px 65px rgba(0, 0, 0, 0.55);
    }

    html.mapos-theme-dark .mapos-qs-header,
    html.mapos-theme-dark .mapos-qs-footer {
        background: #1e2336;
        border-color: #2e3650;
        color: #94a3b8;
    }

    html.mapos-theme-dark #mapos-qs-input {
        color: #f8fafc !important;
    }

    html.mapos-theme-dark #mapos-qs-input::placeholder {
        color: #64748b;
    }

    html.mapos-theme-dark .mapos-qs-close-btn,
    html.mapos-theme-dark .mapos-qs-kbd {
        background: #171b2b;
        border-color: #334155;
        color: #cbd5e1;
    }

    html.mapos-theme-dark .mapos-qs-close-btn:hover {
        background: #273049;
        color: #ffffff;
    }

    html.mapos-theme-dark .mapos-qs-group-title,
    html.mapos-theme-dark .mapos-qs-item-sub,
    html.mapos-theme-dark .mapos-qs-empty {
        color: #94a3b8;
    }

    html.mapos-theme-dark .mapos-qs-item {
        color: #e2e8f0 !important;
    }

    html.mapos-theme-dark .mapos-qs-item:hover,
    html.mapos-theme-dark .mapos-qs-item.is-active {
        background: rgba(56, 189, 248, 0.16);
        color: #7dd3fc !important;
    }

    html.mapos-theme-dark .mapos-qs-item-icon {
        background: #232a40;
        color: #38bdf8;
    }

    html.mapos-theme-dark .mapos-qs-item.is-active .mapos-qs-item-icon {
        background: rgba(56, 189, 248, 0.24);
        color: #bae6fd;
    }

    html.mapos-theme-dark #mapos-qs-full-search {
        color: #38bdf8;
    }

    html.mapos-theme-dark .mapos-qs-item-badge {
        background: rgba(59, 130, 246, 0.2);
        color: #93c5fd;
        border-color: rgba(96, 165, 250, 0.35);
    }

    html.mapos-theme-dark .mapos-qs-item-price {
        color: #86efac;
        background: rgba(34, 197, 94, 0.16);
        border-color: rgba(34, 197, 94, 0.32);
    }
</style>

<div id="mapos-quick-search-overlay" role="dialog" aria-modal="true" aria-labelledby="mapos-qs-input" aria-hidden="true">
    <div id="mapos-quick-search-dialog">
        <div class="mapos-qs-header">
            <i class="bx bx-search-alt"></i>
            <input id="mapos-qs-input" type="search" autocomplete="off" placeholder="Buscar O.S., venda, cliente, produto, financeiro, agenda, checklist ou módulo..." />
            <button type="button" id="mapos-qs-close" class="mapos-qs-close-btn">ESC</button>
        </div>
        <div id="mapos-qs-filters" class="mapos-qs-filters" role="tablist" aria-label="Filtrar resultados por categoria"></div>
        <div id="mapos-qs-body" class="mapos-qs-body"></div>
        <div class="mapos-qs-footer">
            <div class="mapos-qs-footer-hints">
                <span><span class="mapos-qs-kbd">↑</span> <span class="mapos-qs-kbd">↓</span> navegar</span>
                <span><span class="mapos-qs-kbd">Enter</span> abrir</span>
                <span><span class="mapos-qs-kbd">Esc</span> fechar</span>
                <span id="mapos-qs-count" class="mapos-qs-count"></span>
            </div>
            <a id="mapos-qs-full-search" href="<?= site_url('mapos/pesquisar'); ?>">Pesquisa completa &rarr;</a>
        </div>
    </div>
</div>

<script type="text/javascript">
(function() {
    if (window.__maposQuickSearchInit) {
        return;
    }
    window.__maposQuickSearchInit = true;

    var ATALHOS_GRUPOS = <?= json_encode($atalhosGrupos, JSON_UNESCAPED_UNICODE); ?>;
    var BUSCA_URL = <?= json_encode(site_url('mapos/buscaRapida')); ?>;
    var PESQUISA_URL = <?= json_encode(site_url('mapos/pesquisar')); ?>;

    function esc(str) {
        return String(str === undefined || str === null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    $(document).ready(function() {
        var $overlay = $('#mapos-quick-search-overlay');
        if (!$overlay.length) {
            return;
        }
        if ($overlay.parent()[0] !== document.body) {
            $overlay.appendTo(document.body);
        }

        var $input = $('#mapos-qs-input');
        var $filters = $('#mapos-qs-filters');
        var $body = $('#mapos-qs-body');
        var $count = $('#mapos-qs-count');
        var $fullLink = $('#mapos-qs-full-search');
        var activeIdx = -1;
        var debounceTimer = null;
        var currentReq = null;
        var reqSeq = 0;
        var lastGrupos = [];
        var lastTermo = '';
        var activeFilter = 'todos';

        function scrollItemInsideBody(el) {
            if (!el || !$body[0]) return;
            var bodyEl = $body[0];
            var br = bodyEl.getBoundingClientRect();
            var er = el.getBoundingClientRect();
            if (er.top < br.top) {
                bodyEl.scrollTop -= (br.top - er.top) + 8;
            } else if (er.bottom > br.bottom) {
                bodyEl.scrollTop += (er.bottom - br.bottom) + 8;
            }
        }

        function setActive(idx) {
            var $items = $body.find('.mapos-qs-item');
            if (!$items.length) {
                activeIdx = -1;
                return;
            }
            if (idx < 0) idx = $items.length - 1;
            if (idx >= $items.length) idx = 0;
            activeIdx = idx;
            $items.removeClass('is-active');
            var $cur = $items.eq(activeIdx).addClass('is-active');
            scrollItemInsideBody($cur[0]);
        }

        function renderFilterPills(grupos) {
            if (!grupos || grupos.length < 2) {
                $filters.removeClass('is-visible').empty();
                return;
            }
            var totalAll = 0;
            grupos.forEach(function(g) { totalAll += (g.itens ? g.itens.length : 0); });
            var html = '<button type="button" class="mapos-qs-filter-pill' + (activeFilter === 'todos' ? ' is-active' : '') + '" data-qs-filter="todos">Todos · ' + totalAll + '</button>';
            grupos.forEach(function(g) {
                if (!g.itens || !g.itens.length) return;
                html += '<button type="button" class="mapos-qs-filter-pill' + (activeFilter === g.chave ? ' is-active' : '') + '" data-qs-filter="' + esc(g.chave) + '">' + esc(g.rotulo) + ' · ' + g.itens.length + '</button>';
            });
            $filters.html(html).addClass('is-visible');
        }

        function renderAtalhos() {
            lastGrupos = [];
            lastTermo = '';
            activeFilter = 'todos';
            $filters.removeClass('is-visible').empty();
            $count.text('');
            if (!ATALHOS_GRUPOS.length) {
                $body.html('<div class="mapos-qs-empty">Digite pelo menos 2 caracteres para pesquisar.</div>');
                activeIdx = -1;
                return;
            }
            var html = '';
            var first = true;
            ATALHOS_GRUPOS.forEach(function(grp) {
                if (!grp.itens || !grp.itens.length) return;
                html += '<div class="mapos-qs-group-title"><i class="bx ' + esc(grp.icone || 'bx-bolt-circle') + '"></i> ' + esc(grp.rotulo) + '</div>';
                grp.itens.forEach(function(item) {
                    html += '<a class="mapos-qs-item' + (first ? ' is-active' : '') + '" href="' + esc(item.url) + '">' +
                        '<div class="mapos-qs-item-main">' +
                        '<span class="mapos-qs-item-icon"><i class="bx ' + esc(item.icone || 'bx-right-arrow-alt') + '"></i></span>' +
                        '<div class="mapos-qs-item-text">' +
                        '<div class="mapos-qs-item-title">' + esc(item.titulo) + '</div>' +
                        '<div class="mapos-qs-item-sub">' + esc(item.subtitulo) + '</div>' +
                        '</div></div>' +
                        '<i class="bx bx-chevron-right" style="color:#94a3b8;"></i>' +
                        '</a>';
                    first = false;
                });
            });
            $body.html(html);
            activeIdx = first ? -1 : 0;
        }

        function renderResultados(grupos, termo, keepFilter) {
            lastGrupos = grupos || [];
            lastTermo = termo || '';
            if (!keepFilter) {
                activeFilter = 'todos';
            }
            if (!lastGrupos.length) {
                $filters.removeClass('is-visible').empty();
                $count.text('');
                $body.html('<div class="mapos-qs-empty">Nenhum resultado encontrado para <strong>' + esc(termo) + '</strong>.</div>');
                activeIdx = -1;
                return;
            }
            renderFilterPills(lastGrupos);
            var filtrados = activeFilter === 'todos'
                ? lastGrupos
                : lastGrupos.filter(function(g) { return g.chave === activeFilter; });

            var html = '';
            var first = true;
            var totalVisiveis = 0;
            filtrados.forEach(function(g) {
                if (!g.itens || !g.itens.length) return;
                html += '<div class="mapos-qs-group-title"><i class="bx ' + esc(g.icone || 'bx-folder') + '"></i> ' + esc(g.rotulo) + '</div>';
                g.itens.forEach(function(it) {
                    var badgeHtml = it.badge ? '<span class="mapos-qs-item-badge">' + esc(it.badge) + '</span>' : '';
                    var precoHtml = it.preco ? '<span class="mapos-qs-item-price">' + esc(it.preco) + '</span>' : '';
                    html += '<a class="mapos-qs-item' + (first ? ' is-active' : '') + '" href="' + esc(it.url) + '">' +
                        '<div class="mapos-qs-item-main">' +
                        '<span class="mapos-qs-item-icon"><i class="bx ' + esc(it.icone || g.icone || 'bx-file') + '"></i></span>' +
                        '<div class="mapos-qs-item-text">' +
                        '<div class="mapos-qs-item-title-row"><span class="mapos-qs-item-title">' + esc(it.titulo) + '</span>' + badgeHtml + '</div>' +
                        '<div class="mapos-qs-item-sub">' + esc(it.subtitulo) + '</div>' +
                        '</div></div>' +
                        '<div class="mapos-qs-item-right">' + precoHtml + '<i class="bx bx-chevron-right" style="color:#94a3b8;"></i></div>' +
                        '</a>';
                    first = false;
                    totalVisiveis++;
                });
            });
            $body.html(html);
            $count.text(totalVisiveis === 1 ? '1 resultado' : totalVisiveis + ' resultados');
            activeIdx = first ? -1 : 0;
        }

        $filters.on('click', '.mapos-qs-filter-pill', function() {
            var chave = $(this).attr('data-qs-filter') || 'todos';
            activeFilter = chave;
            renderResultados(lastGrupos, lastTermo, true);
            $input.focus();
        });

        function executarBusca(termo) {
            $fullLink.attr('href', termo ? (PESQUISA_URL + '?termo=' + encodeURIComponent(termo)) : PESQUISA_URL);
            var mySeq = ++reqSeq;
            var limpo = termo.replace(/^#\s*/, '');
            var isHashId = /^#\d+$/.test(termo);
            if (!termo || (!isHashId && limpo.length < 2)) {
                if (currentReq) {
                    currentReq.abort();
                    currentReq = null;
                }
                renderAtalhos();
                return;
            }

            $body.html('<div class="mapos-qs-empty">Pesquisando...</div>');
            if (currentReq) {
                currentReq.abort();
            }
            currentReq = $.ajax({
                url: BUSCA_URL,
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: { q: termo, _: Date.now() },
                success: function(res) {
                    currentReq = null;
                    if (mySeq !== reqSeq) return;
                    renderResultados(res && res.grupos ? res.grupos : [], termo, false);
                },
                error: function(xhr, status) {
                    if (currentReq === xhr) currentReq = null;
                    if (status === 'abort' || (xhr && xhr.status === 401)) return;
                    if (mySeq !== reqSeq) return;
                    $body.html('<div class="mapos-qs-empty">Não foi possível consultar agora. Tente a pesquisa completa abaixo.</div>');
                }
            });
        }

        function abrir(termoInicial) {
            $('html, body').addClass('mapos-qs-open');
            $overlay.addClass('is-open').attr('aria-hidden', 'false');
            var ini = typeof termoInicial === 'string' ? termoInicial.trim() : '';
            $input.val(ini);
            executarBusca(ini);
            setTimeout(function() {
                $input.focus();
                $input.select();
            }, 30);
        }

        function fechar() {
            clearTimeout(debounceTimer);
            if (currentReq && currentReq.readyState !== 4) {
                currentReq.abort();
            }
            currentReq = null;
            $overlay.removeClass('is-open').attr('aria-hidden', 'true');
            $('html, body').removeClass('mapos-qs-open');
        }

        $(window).on('pageshow', function(e) {
            if (e.originalEvent && e.originalEvent.persisted) {
                clearTimeout(debounceTimer);
                if (currentReq && currentReq.readyState !== 4) {
                    currentReq.abort();
                }
                currentReq = null;
            }
        });

        window.openMaposQuickSearch = abrir;

        $(document).on('click', '.js-open-quick-search', function(e) {
            e.preventDefault();
            abrir('');
        });

        $('#mapos-qs-close').on('click', fechar);
        $overlay.on('click', function(e) {
            if (e.target === $overlay[0]) {
                fechar();
            }
        });

        $input.on('input', function() {
            var val = $(this).val().trim();
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function() {
                executarBusca(val);
            }, 220);
        });

        $input.on('keydown', function(e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                setActive(activeIdx + 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                setActive(activeIdx - 1);
            } else if (e.key === 'Enter') {
                var $items = $body.find('.mapos-qs-item');
                if (activeIdx >= 0 && $items.eq(activeIdx).length) {
                    e.preventDefault();
                    window.location.href = $items.eq(activeIdx).attr('href');
                }
            } else if (e.key === 'Escape') {
                e.preventDefault();
                fechar();
            }
        });

        $(document).on('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && !e.altKey && String(e.key || '').toLowerCase() === 'k') {
                e.preventDefault();
                if ($overlay.hasClass('is-open')) {
                    fechar();
                } else {
                    abrir('');
                }
            } else if (e.key === 'Escape' && $overlay.hasClass('is-open')) {
                fechar();
            }
        });
    });
})();
</script>
