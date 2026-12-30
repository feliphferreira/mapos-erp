<?php
$cfg = $vit_config;
$kpis = $vit_kpis;
$podeEditar = ! empty($vit_pode_editar);
$isDarkVit = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$abasValidas = ['produtos', 'servicos', 'paginas', 'menus', 'blocos', 'aparencia', 'contato', 'codigo'];
$abaInicial = in_array($aba_ativa ?? 'produtos', $abasValidas, true) ? $aba_ativa : 'produtos';
$vitAtiva = ! empty($cfg['vitrine_ativa']);
$paginas = is_array($vit_paginas ?? null) ? $vit_paginas : [];
$menus = is_array($vit_menus ?? null) ? $vit_menus : [];
$blocos = is_array($vit_blocos ?? null) ? $vit_blocos : [];
$tiposBlocos = is_array($vit_tipos_blocos ?? null) ? $vit_tipos_blocos : [];
$pageTemplates = is_array($vit_page_templates ?? null) ? $vit_page_templates : [];
$cssAdminVer = @filemtime(FCPATH . 'assets/css/vitrine-admin.css') ?: '1';
$jsAdminVer = @filemtime(FCPATH . 'assets/js/vitrine-admin.js') ?: '1';

$tipoMenuLabels = [
    'inicio' => 'Página Inicial',
    'catalogo' => 'Catálogo de Produtos',
    'servicos' => 'Serviços',
    'contato' => 'Contato',
    'pagina' => 'Página',
    'categoria' => 'Categoria',
    'url' => 'Link Externo',
];
$localMenuLabels = [
    'header' => 'Topo',
    'footer' => 'Rodapé',
    'ambos' => 'Topo e Rodapé',
];
$formatPtBr = static function ($num): string {
    return number_format((float) $num, 2, ',', '.');
};
?>
<link rel="stylesheet" href="<?= base_url('assets/css/vitrine-admin.css?v=' . $cssAdminVer) ?>">
<script src="<?= base_url() ?>assets/js/sweetalert2.all.min.js"></script>

<div class="new122 vit-adm-wrap<?= $isDarkVit ? ' is-dark' : '' ?>" id="vitAdmRoot">
    <!-- Cabeçalho Executivo Clean -->
    <div class="vit-adm-hero">
        <div class="vit-hero-left">
            <div class="vit-hero-title-row">
                <h4 class="vit-hero-title">
                    <i class="bx bx-store-alt"></i>
                    <span>Vitrine Online</span>
                </h4>
                <span id="vitHeroStatusBadge" class="vit-status-badge <?= $vitAtiva ? 'is-online' : 'is-off' ?>">
                    <span class="vit-status-dot"></span>
                    <span><?= $vitAtiva ? 'Vitrine Publicada' : 'Vitrine Oculta' ?></span>
                </span>
            </div>
            <div class="vit-url-chip">
                Endereço público: <strong id="vitPublicUrlTxt"><?= htmlspecialchars($vit_url_publica, ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </div>
        <div class="vit-hero-actions">
            <?php if ($podeEditar) : ?>
                <button type="button" class="button btn <?= $vitAtiva ? 'btn-warning' : 'btn-success' ?>" id="vitBtnTogglePublicar" data-ativa="<?= $vitAtiva ? '1' : '0' ?>">
                    <span class="button__icon"><i class="bx <?= $vitAtiva ? 'bx-hide' : 'bx-globe' ?>"></i></span>
                    <span class="button__text2"><?= $vitAtiva ? 'Despublicar' : 'Publicar Vitrine' ?></span>
                </button>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($vit_url_publica, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="button btn btn-primary">
                <span class="button__icon"><i class="bx bx-link-external"></i></span>
                <span class="button__text2">Abrir Vitrine</span>
            </a>
            <button type="button" class="button btn btn-info" id="vitBtnCopyPublicUrl">
                <span class="button__icon"><i class="bx bx-copy"></i></span>
                <span class="button__text2">Copiar Link</span>
            </button>
        </div>
    </div>

    <!-- Abas em linha única arrastável -->
    <div class="mapos-scroll-hint-wrap vit-tabs-hint-wrap">
        <div class="vit-pills-track" id="vitMainTabs" role="tablist" data-mapos-scroll-hint="1" data-msh-cue="1" data-msh-distance="-18px">
            <button type="button" class="vit-pill-tab <?= $abaInicial === 'produtos' ? 'is-active' : '' ?>" data-vit-tab="produtos">
                <i class="bx bx-package"></i> Produtos <span class="vit-tab-badge"><?= (int) $kpis['produtos_publicados'] ?></span>
            </button>
            <button type="button" class="vit-pill-tab <?= $abaInicial === 'servicos' ? 'is-active' : '' ?>" data-vit-tab="servicos">
                <i class="bx bx-wrench"></i> Serviços <span class="vit-tab-badge"><?= (int) $kpis['servicos_publicados'] ?></span>
            </button>
            <button type="button" class="vit-pill-tab <?= $abaInicial === 'paginas' ? 'is-active' : '' ?>" data-vit-tab="paginas">
                <i class="bx bx-file"></i> Páginas <span class="vit-tab-badge"><?= count($paginas) ?></span>
            </button>
            <button type="button" class="vit-pill-tab <?= $abaInicial === 'menus' ? 'is-active' : '' ?>" data-vit-tab="menus">
                <i class="bx bx-menu"></i> Menus <span class="vit-tab-badge"><?= count($menus) ?></span>
            </button>
            <button type="button" class="vit-pill-tab <?= $abaInicial === 'blocos' ? 'is-active' : '' ?>" data-vit-tab="blocos">
                <i class="bx bx-layout"></i> Blocos <span class="vit-tab-badge" id="vitBlocosTabBadge"><?= count($blocos) ?></span>
            </button>
            <button type="button" class="vit-pill-tab <?= $abaInicial === 'aparencia' ? 'is-active' : '' ?>" data-vit-tab="aparencia">
                <i class="bx bx-palette"></i> Aparência e Regras
            </button>
            <button type="button" class="vit-pill-tab <?= $abaInicial === 'contato' ? 'is-active' : '' ?>" data-vit-tab="contato">
                <i class="bx bxl-whatsapp"></i> WhatsApp e Contato
            </button>
            <button type="button" class="vit-pill-tab <?= $abaInicial === 'codigo' ? 'is-active' : '' ?>" data-vit-tab="codigo">
                <i class="bx bx-code-alt"></i> Código
            </button>
        </div>
    </div>

    <!-- ABA 1: PRODUTOS -->
    <div class="vit-tab-pane <?= $abaInicial === 'produtos' ? 'is-active' : '' ?>" data-vit-pane="produtos">
        <div class="vit-card">
            <div class="vit-card-head">
                <h5 class="vit-card-title"><i class="bx bx-package"></i> Catálogo de Produtos na Vitrine</h5>
            </div>

            <div class="vit-toolbar-row">
                <form method="get" action="<?= site_url('vitrine_admin') ?>" class="vit-filter-form">
                    <input type="hidden" name="aba" value="produtos">
                    <input type="hidden" name="pfilter" value="<?= htmlspecialchars($vit_prod_filtros['pfilter'] ?? 'todos', ENT_QUOTES, 'UTF-8') ?>">
                    <input type="search" name="pq" id="vitProdSearch" class="vit-search-input" value="<?= htmlspecialchars($vit_prod_filtros['pq'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar por nome, código ou categoria...">
                    <select name="pcat" id="vitProdCatFilter">
                        <option value="">Todas categorias</option>
                        <?php foreach ($vit_categorias as $cat) : ?>
                            <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>" <?= ($vit_prod_filtros['pcat'] ?? '') === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="button btn btn-info">
                        <span class="button__icon"><i class="bx bx-search"></i></span>
                        <span class="button__text2">Filtrar</span>
                    </button>
                </form>
                <?php if ($podeEditar) : ?>
                    <div class="vit-bulk-bar">
                        <button type="button" class="button btn btn-success vit-bulk-btn" data-tipo="produto" data-acao="publicar">
                            <span class="button__icon"><i class="bx bx-show"></i></span>
                            <span class="button__text2">Publicar</span>
                        </button>
                        <button type="button" class="button btn btn-warning vit-bulk-btn" data-tipo="produto" data-acao="ocultar">
                            <span class="button__icon"><i class="bx bx-hide"></i></span>
                            <span class="button__text2">Ocultar</span>
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <div class="mapos-scroll-hint-wrap vit-filter-hint-wrap">
            <div class="vit-pills-track" id="vitProdFilterPills" data-mapos-scroll-hint="1" data-msh-cue="1" data-msh-distance="-18px">
                <?php
                $pfAtivo = $vit_prod_filtros['pfilter'] ?? 'todos';
                $pfOpts = ['todos' => 'Todos', 'publicados' => 'Publicados', 'ocultos' => 'Ocultos', 'sem_foto' => 'Sem Foto', 'destaques' => 'Destaques'];
                foreach ($pfOpts as $pfKey => $pfLabel) :
                    $pfUrl = site_url('vitrine_admin?' . http_build_query([
                        'aba' => 'produtos',
                        'pq' => $vit_prod_filtros['pq'] ?? '',
                        'pcat' => $vit_prod_filtros['pcat'] ?? '',
                        'pfilter' => $pfKey,
                    ]));
                ?>
                    <a href="<?= htmlspecialchars($pfUrl, ENT_QUOTES, 'UTF-8') ?>" class="vit-filter-pill <?= $pfAtivo === $pfKey ? 'is-active' : '' ?>"><?= $pfLabel ?></a>
                <?php endforeach; ?>
            </div>
            </div>

            <div class="table-responsive vit-desktop-view vit-table-scroll">
                <table class="table table-bordered vit-table" id="vitProdTable">
                    <thead>
                        <tr>
                            <th style="width: 34px; text-align:center;"><input type="checkbox" id="vitProdCheckAll"></th>
                            <th>Produto</th>
                            <th>Categoria</th>
                            <th>Estoque</th>
                            <th>Preço ERP</th>
                            <th>Preço Vitrine</th>
                            <th>Exibir</th>
                            <th>Destaque</th>
                            <th>Sob Consulta</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vit_produtos as $p) : ?>
                            <?php $qtdF = (int) $p['qtd_fotos']; ?>
                            <tr class="vit-prod-row"
                                data-id="<?= (int) $p['id'] ?>"
                                data-nome="<?= htmlspecialchars(mb_strtolower($p['nome'] . ' ' . $p['codigo'] . ' ' . $p['categoria']), ENT_QUOTES, 'UTF-8') ?>">
                                <td style="text-align:center;"><input type="checkbox" class="vit-prod-chk" value="<?= (int) $p['id'] ?>"></td>
                                <td>
                                    <div class="vit-item-flex-cell">
                                        <span class="vit-thumb-mini" id="vitProdThumbDesk-<?= (int) $p['id'] ?>">
                                            <?php if ($p['foto_capa'] !== '') : ?>
                                                <img src="<?= htmlspecialchars($p['foto_capa'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                                            <?php else : ?>
                                                <i class="bx bx-image" style="color:#94a3b8; font-size:20px;"></i>
                                            <?php endif; ?>
                                        </span>
                                        <div>
                                            <strong><?= htmlspecialchars($p['nome'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <div style="font-size:11.5px; opacity:.75;"><?= $qtdF ?> <?= $qtdF === 1 ? 'foto' : 'fotos' ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= $p['categoria'] !== '' ? htmlspecialchars($p['categoria'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                                <td><?= (int) $p['controla_estoque'] === 1 ? (int) $p['estoque'] : 'Ilimitado' ?></td>
                                <td>R$ <?= $formatPtBr($p['preco_padrao']) ?></td>
                                <td>
                                    <div style="display:flex; align-items:center; gap:5px;">
                                        <input type="text" inputmode="numeric" class="vit-inline-price money" id="vitProdPrecoDesk-<?= (int) $p['id'] ?>"
                                            value="<?= $p['vitrine_preco'] !== null ? $formatPtBr($p['vitrine_preco']) : '' ?>"
                                            placeholder="0,00">
                                        <?php if ($podeEditar) : ?>
                                            <button type="button" class="vit-act-btn is-teal is-icon vit-save-quick" data-tipo="produto" data-id="<?= (int) $p['id'] ?>" title="Salvar Preço"><i class="bx bx-check"></i></button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <button type="button" class="vit-chip-toggle <?= (int) $p['vitrine_ativo'] === 1 ? 'is-on' : '' ?> vit-toggle-btn"
                                        data-tipo="produto" data-id="<?= (int) $p['id'] ?>" data-campo="vitrine_ativo" data-val="<?= (int) $p['vitrine_ativo'] ?>">
                                        <?= (int) $p['vitrine_ativo'] === 1 ? 'Visível' : 'Oculto' ?>
                                    </button>
                                </td>
                                <td>
                                    <button type="button" class="vit-chip-toggle <?= (int) $p['vitrine_destaque'] === 1 ? 'is-on' : '' ?> vit-toggle-btn"
                                        data-tipo="produto" data-id="<?= (int) $p['id'] ?>" data-campo="vitrine_destaque" data-val="<?= (int) $p['vitrine_destaque'] ?>">
                                        <?= (int) $p['vitrine_destaque'] === 1 ? 'Destaque' : 'Normal' ?>
                                    </button>
                                </td>
                                <td>
                                    <button type="button" class="vit-chip-toggle <?= (int) $p['vitrine_sob_consulta'] === 1 ? 'is-on' : '' ?> vit-toggle-btn"
                                        data-tipo="produto" data-id="<?= (int) $p['id'] ?>" data-campo="vitrine_sob_consulta" data-val="<?= (int) $p['vitrine_sob_consulta'] ?>">
                                        <?= (int) $p['vitrine_sob_consulta'] === 1 ? 'Sim' : 'Não' ?>
                                    </button>
                                </td>
                                <td>
                                    <div class="vit-row-actions">
                                        <a href="<?= site_url('produtos/editar/' . (int) $p['id']) ?>" class="vit-act-btn is-soft" title="Editar Produto"><i class="bx bx-edit"></i> Editar</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="vit-mobile-view">
                <?php foreach ($vit_produtos as $p) : ?>
                    <div class="vit-mobile-card vit-prod-row"
                        data-id="<?= (int) $p['id'] ?>"
                        data-nome="<?= htmlspecialchars(mb_strtolower($p['nome'] . ' ' . $p['codigo'] . ' ' . $p['categoria']), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="vit-mobile-head">
                            <input type="checkbox" class="vit-prod-chk" value="<?= (int) $p['id'] ?>" style="margin:0;">
                            <span class="vit-thumb-mini" id="vitProdThumbMob-<?= (int) $p['id'] ?>">
                                <?php if ($p['foto_capa'] !== '') : ?>
                                    <img src="<?= htmlspecialchars($p['foto_capa'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                                <?php else : ?>
                                    <i class="bx bx-image" style="color:#94a3b8; font-size:20px;"></i>
                                <?php endif; ?>
                            </span>
                            <div style="min-width:0; flex:1 1 auto;">
                                <strong style="display:block; word-break:break-word;"><?= htmlspecialchars($p['nome'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span style="font-size:12px; opacity:.78;">R$ <?= $formatPtBr($p['preco_efetivo']) ?> • Estoque: <?= (int) $p['controla_estoque'] === 1 ? (int) $p['estoque'] : 'Ilim.' ?></span>
                            </div>
                        </div>
                        <div class="vit-mobile-toggles">
                            <button type="button" class="vit-chip-toggle <?= (int) $p['vitrine_ativo'] === 1 ? 'is-on' : '' ?> vit-toggle-btn"
                                data-tipo="produto" data-id="<?= (int) $p['id'] ?>" data-campo="vitrine_ativo" data-val="<?= (int) $p['vitrine_ativo'] ?>">
                                <?= (int) $p['vitrine_ativo'] === 1 ? 'Visível' : 'Oculto' ?>
                            </button>
                            <button type="button" class="vit-chip-toggle <?= (int) $p['vitrine_destaque'] === 1 ? 'is-on' : '' ?> vit-toggle-btn"
                                data-tipo="produto" data-id="<?= (int) $p['id'] ?>" data-campo="vitrine_destaque" data-val="<?= (int) $p['vitrine_destaque'] ?>">
                                <?= (int) $p['vitrine_destaque'] === 1 ? 'Destaque' : 'Normal' ?>
                            </button>
                            <button type="button" class="vit-chip-toggle <?= (int) $p['vitrine_sob_consulta'] === 1 ? 'is-on' : '' ?> vit-toggle-btn"
                                data-tipo="produto" data-id="<?= (int) $p['id'] ?>" data-campo="vitrine_sob_consulta" data-val="<?= (int) $p['vitrine_sob_consulta'] ?>">
                                <?= (int) $p['vitrine_sob_consulta'] === 1 ? 'Sob consulta' : 'Preço normal' ?>
                            </button>
                        </div>
                        <div class="vit-card-footer-bar">
                            <span class="vit-menu-meta-line">
                                <?php $qtdFMob = (int) $p['qtd_fotos']; ?>
                                <span><?= $qtdFMob ?> <?= $qtdFMob === 1 ? 'foto' : 'fotos' ?></span>
                                <?php if ($p['categoria'] !== '') : ?>
                                    <span>•</span>
                                    <span><?= htmlspecialchars($p['categoria'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </span>
                            <div class="vit-card-footer-right">
                                <a href="<?= site_url('produtos/editar/' . (int) $p['id']) ?>" class="vit-act-btn is-primary">
                                    <i class="bx bx-edit"></i> Editar
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (($vit_prod_filtros['total_pages'] ?? 1) > 1) : ?>
                <div style="display:flex; justify-content:center; align-items:center; flex-wrap:wrap; gap:6px; margin-top:14px;">
                    <?php
                    $curPpg = (int) ($vit_prod_filtros['ppg'] ?? 1);
                    $totPpg = (int) ($vit_prod_filtros['total_pages'] ?? 1);
                    for ($iPg = max(1, $curPpg - 2); $iPg <= min($totPpg, $curPpg + 2); $iPg++) :
                        $pgUrl = site_url('vitrine_admin?' . http_build_query([
                            'aba' => 'produtos',
                            'pq' => $vit_prod_filtros['pq'] ?? '',
                            'pcat' => $vit_prod_filtros['pcat'] ?? '',
                            'pfilter' => $vit_prod_filtros['pfilter'] ?? 'todos',
                            'ppg' => $iPg,
                        ]));
                    ?>
                        <a href="<?= htmlspecialchars($pgUrl, ENT_QUOTES, 'UTF-8') ?>" class="vit-filter-pill <?= $iPg === $curPpg ? 'is-active' : '' ?>"><?= $iPg ?></a>
                    <?php endfor; ?>
                    <span style="font-size:12px; opacity:.75;"><?= (int) ($vit_prod_filtros['total_match'] ?? 0) ?> produtos</span>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ABA 2: SERVIÇOS -->
    <div class="vit-tab-pane <?= $abaInicial === 'servicos' ? 'is-active' : '' ?>" data-vit-pane="servicos">
        <div class="vit-card">
            <div class="vit-card-head">
                <h5 class="vit-card-title"><i class="bx bx-wrench"></i> Catálogo de Serviços na Vitrine</h5>
                <div style="display:flex; align-items:center; flex-wrap:wrap; gap:12px;">
                    <?php if (! empty($vit_url_servicos)) : ?>
                        <a href="<?= htmlspecialchars((string) $vit_url_servicos, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="vit-act-btn is-soft" id="vitServOpenPageBtn"<?= empty($cfg['exibir_servicos']) ? ' style="display:none;"' : '' ?>>
                            <i class="bx bx-link-external"></i> Abrir página
                        </a>
                    <?php endif; ?>
                    <?php if ($podeEditar) : ?>
                        <div class="vit-head-switch">
                            <label for="vitServExibirSwitch" style="cursor:pointer; margin:0;">Mostrar serviços na vitrine</label>
                            <label class="vit-toggle-switch" for="vitServExibirSwitch">
                                <input type="checkbox" id="vitServExibirSwitch" value="1" <?= ! empty($cfg['exibir_servicos']) ? 'checked' : '' ?>>
                                <span class="vit-toggle-slider"></span>
                            </label>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="vit-toolbar-row">
                <form method="get" action="<?= site_url('vitrine_admin') ?>" class="vit-filter-form is-simple">
                    <input type="hidden" name="aba" value="servicos">
                    <input type="search" name="sq" id="vitServSearch" class="vit-search-input" value="<?= htmlspecialchars($vit_serv_filtros['sq'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar serviço por nome ou categoria...">
                    <button type="submit" class="button btn btn-info">
                        <span class="button__icon"><i class="bx bx-search"></i></span>
                        <span class="button__text2">Filtrar</span>
                    </button>
                </form>
                <?php if ($podeEditar) : ?>
                    <div class="vit-bulk-bar">
                        <button type="button" class="button btn btn-success vit-bulk-btn" data-tipo="servico" data-acao="publicar">
                            <span class="button__icon"><i class="bx bx-show"></i></span>
                            <span class="button__text2">Publicar</span>
                        </button>
                        <button type="button" class="button btn btn-warning vit-bulk-btn" data-tipo="servico" data-acao="ocultar">
                            <span class="button__icon"><i class="bx bx-hide"></i></span>
                            <span class="button__text2">Ocultar</span>
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <div class="table-responsive vit-desktop-view vit-table-scroll">
                <table class="table table-bordered vit-table">
                    <thead>
                        <tr>
                            <th style="width:34px; text-align:center;"><input type="checkbox" id="vitServCheckAll"></th>
                            <th>Serviço</th>
                            <th>Prazo</th>
                            <th>Preço ERP</th>
                            <th>Preço Vitrine</th>
                            <th>Exibir</th>
                            <th>Destaque</th>
                            <th>Sob Consulta</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vit_servicos as $s) : ?>
                            <tr class="vit-serv-row" data-id="<?= (int) $s['id'] ?>" data-nome="<?= htmlspecialchars(mb_strtolower($s['nome'] . ' ' . $s['categoria']), ENT_QUOTES, 'UTF-8') ?>">
                                <td style="text-align:center;"><input type="checkbox" class="vit-serv-chk" value="<?= (int) $s['id'] ?>"></td>
                                <td>
                                    <div class="vit-item-flex-cell">
                                        <span class="vit-thumb-mini" id="vitServThumbDesk-<?= (int) $s['id'] ?>">
                                            <?php if ($s['foto_capa'] !== '') : ?>
                                                <img src="<?= htmlspecialchars($s['foto_capa'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                                            <?php else : ?>
                                                <i class="bx bx-wrench" style="color:#94a3b8; font-size:20px;"></i>
                                            <?php endif; ?>
                                        </span>
                                        <div>
                                            <strong><?= htmlspecialchars($s['nome'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <?php if ($s['categoria'] !== '') : ?>
                                                <div style="font-size:11.5px; opacity:.75;"><?= htmlspecialchars($s['categoria'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?= $s['prazo'] !== '' ? htmlspecialchars($s['prazo'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                                <td>R$ <?= $formatPtBr($s['preco_padrao']) ?></td>
                                <td>
                                    <div style="display:flex; align-items:center; gap:5px;">
                                        <input type="text" inputmode="numeric" class="vit-inline-price money" id="vitServPrecoDesk-<?= (int) $s['id'] ?>"
                                            value="<?= $s['vitrine_preco'] !== null ? $formatPtBr($s['vitrine_preco']) : '' ?>"
                                            placeholder="0,00">
                                        <?php if ($podeEditar) : ?>
                                            <button type="button" class="vit-act-btn is-teal is-icon vit-save-quick" data-tipo="servico" data-id="<?= (int) $s['id'] ?>" title="Salvar Preço"><i class="bx bx-check"></i></button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <button type="button" class="vit-chip-toggle <?= (int) $s['vitrine_ativo'] === 1 ? 'is-on' : '' ?> vit-toggle-btn"
                                        data-tipo="servico" data-id="<?= (int) $s['id'] ?>" data-campo="vitrine_ativo" data-val="<?= (int) $s['vitrine_ativo'] ?>">
                                        <?= (int) $s['vitrine_ativo'] === 1 ? 'Visível' : 'Oculto' ?>
                                    </button>
                                </td>
                                <td>
                                    <button type="button" class="vit-chip-toggle <?= (int) $s['vitrine_destaque'] === 1 ? 'is-on' : '' ?> vit-toggle-btn"
                                        data-tipo="servico" data-id="<?= (int) $s['id'] ?>" data-campo="vitrine_destaque" data-val="<?= (int) $s['vitrine_destaque'] ?>">
                                        <?= (int) $s['vitrine_destaque'] === 1 ? 'Destaque' : 'Normal' ?>
                                    </button>
                                </td>
                                <td>
                                    <button type="button" class="vit-chip-toggle <?= (int) $s['vitrine_sob_consulta'] === 1 ? 'is-on' : '' ?> vit-toggle-btn"
                                        data-tipo="servico" data-id="<?= (int) $s['id'] ?>" data-campo="vitrine_sob_consulta" data-val="<?= (int) $s['vitrine_sob_consulta'] ?>">
                                        <?= (int) $s['vitrine_sob_consulta'] === 1 ? 'Sim' : 'Não' ?>
                                    </button>
                                </td>
                                <td>
                                    <div class="vit-row-actions">
                                        <button type="button" class="vit-act-btn is-soft vit-adm-open-studio"
                                            data-target-type="servico" data-target-id="<?= (int) $s['id'] ?>"
                                            data-titulo="<?= htmlspecialchars($s['nome'], ENT_QUOTES, 'UTF-8') ?>">
                                            <i class="bx bx-camera"></i> Imagem
                                        </button>
                                        <a href="<?= site_url('servicos/editar/' . (int) $s['id']) ?>" class="vit-act-btn is-icon is-soft" title="Editar Serviço"><i class="bx bx-edit"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="vit-mobile-view">
                <?php foreach ($vit_servicos as $s) : ?>
                    <div class="vit-mobile-card vit-serv-row" data-id="<?= (int) $s['id'] ?>" data-nome="<?= htmlspecialchars(mb_strtolower($s['nome'] . ' ' . $s['categoria']), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="vit-mobile-head">
                            <input type="checkbox" class="vit-serv-chk" value="<?= (int) $s['id'] ?>" style="margin:0;">
                            <span class="vit-thumb-mini" id="vitServThumbMob-<?= (int) $s['id'] ?>">
                                <?php if ($s['foto_capa'] !== '') : ?>
                                    <img src="<?= htmlspecialchars($s['foto_capa'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                                <?php else : ?>
                                    <i class="bx bx-wrench" style="color:#94a3b8; font-size:20px;"></i>
                                <?php endif; ?>
                            </span>
                            <div style="min-width:0; flex:1 1 auto;">
                                <strong style="display:block; word-break:break-word;"><?= htmlspecialchars($s['nome'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span style="font-size:12px; opacity:.78;">R$ <?= $formatPtBr($s['preco_efetivo']) ?></span>
                            </div>
                        </div>
                        <div class="vit-mobile-toggles">
                            <button type="button" class="vit-chip-toggle <?= (int) $s['vitrine_ativo'] === 1 ? 'is-on' : '' ?> vit-toggle-btn"
                                data-tipo="servico" data-id="<?= (int) $s['id'] ?>" data-campo="vitrine_ativo" data-val="<?= (int) $s['vitrine_ativo'] ?>">
                                <?= (int) $s['vitrine_ativo'] === 1 ? 'Visível' : 'Oculto' ?>
                            </button>
                            <button type="button" class="vit-chip-toggle <?= (int) $s['vitrine_destaque'] === 1 ? 'is-on' : '' ?> vit-toggle-btn"
                                data-tipo="servico" data-id="<?= (int) $s['id'] ?>" data-campo="vitrine_destaque" data-val="<?= (int) $s['vitrine_destaque'] ?>">
                                <?= (int) $s['vitrine_destaque'] === 1 ? 'Destaque' : 'Normal' ?>
                            </button>
                            <button type="button" class="vit-chip-toggle <?= (int) $s['vitrine_sob_consulta'] === 1 ? 'is-on' : '' ?> vit-toggle-btn"
                                data-tipo="servico" data-id="<?= (int) $s['id'] ?>" data-campo="vitrine_sob_consulta" data-val="<?= (int) $s['vitrine_sob_consulta'] ?>">
                                <?= (int) $s['vitrine_sob_consulta'] === 1 ? 'Sob consulta' : 'Preço normal' ?>
                            </button>
                        </div>
                        <div class="vit-card-footer-bar">
                            <span class="vit-menu-meta-line">
                                <?= $s['categoria'] !== '' ? htmlspecialchars($s['categoria'], ENT_QUOTES, 'UTF-8') : 'Serviço' ?>
                            </span>
                            <div class="vit-card-footer-right">
                                <button type="button" class="vit-act-btn is-soft vit-adm-open-studio"
                                    data-target-type="servico" data-target-id="<?= (int) $s['id'] ?>"
                                    data-titulo="<?= htmlspecialchars($s['nome'], ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="bx bx-camera"></i> Imagem
                                </button>
                                <a href="<?= site_url('servicos/editar/' . (int) $s['id']) ?>" class="vit-act-btn is-primary">
                                    <i class="bx bx-edit"></i> Editar
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (($vit_serv_filtros['total_pages'] ?? 1) > 1) : ?>
                <div style="display:flex; justify-content:center; align-items:center; flex-wrap:wrap; gap:6px; margin-top:14px;">
                    <?php
                    $curSpg = (int) ($vit_serv_filtros['spg'] ?? 1);
                    $totSpg = (int) ($vit_serv_filtros['total_pages'] ?? 1);
                    for ($iSg = max(1, $curSpg - 2); $iSg <= min($totSpg, $curSpg + 2); $iSg++) :
                        $sgUrl = site_url('vitrine_admin?' . http_build_query([
                            'aba' => 'servicos',
                            'sq' => $vit_serv_filtros['sq'] ?? '',
                            'spg' => $iSg,
                        ]));
                    ?>
                        <a href="<?= htmlspecialchars($sgUrl, ENT_QUOTES, 'UTF-8') ?>" class="vit-filter-pill <?= $iSg === $curSpg ? 'is-active' : '' ?>"><?= $iSg ?></a>
                    <?php endfor; ?>
                    <span style="font-size:12px; opacity:.75;"><?= (int) ($vit_serv_filtros['total_match'] ?? 0) ?> serviços</span>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ABA 3: PÁGINAS CUSTOMIZADAS -->
    <div class="vit-tab-pane <?= $abaInicial === 'paginas' ? 'is-active' : '' ?>" data-vit-pane="paginas">
        <div class="vit-card">
            <div class="vit-card-head">
                <h5 class="vit-card-title">
                    <i class="bx bx-file"></i> Páginas Personalizadas
                    <button type="button" class="vit-help-btn" data-help="Crie páginas próprias com HTML, CSS e JavaScript embutido ou escolha um dos modelos prontos do sistema." aria-label="Ajuda Páginas">?</button>
                </h5>
                <?php if ($podeEditar) : ?>
                    <button type="button" class="button btn btn-success" id="vitBtnNovaPagina">
                        <span class="button__icon"><i class="bx bx-plus-circle"></i></span>
                        <span class="button__text2">Nova Página</span>
                    </button>
                <?php endif; ?>
            </div>

            <?php if (empty($paginas)) : ?>
                <div class="vit-empty-state">
                    <span class="vit-empty-icon"><i class="bx bx-layout"></i></span>
                    <h6>Nenhuma página personalizada criada ainda</h6>
                    <p>Escolha um dos modelos profissionais abaixo para começar em segundos. HTML, CSS e JavaScript ficam em um único arquivo.</p>
                    <?php if ($podeEditar) : ?>
                        <div class="vit-tpl-gallery">
                            <?php foreach ($pageTemplates as $tk => $tpl) : ?>
                                <button type="button" class="vit-tpl-gallery-card vit-quick-tpl-btn" data-tpl="<?= htmlspecialchars($tk, ENT_QUOTES, 'UTF-8') ?>">
                                    <span class="vit-tpl-gallery-icon"><i class="bx <?= htmlspecialchars($tpl['icone'], ENT_QUOTES, 'UTF-8') ?>"></i></span>
                                    <strong class="vit-tpl-gallery-title"><?= htmlspecialchars($tpl['nome'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="vit-tpl-gallery-desc"><?= htmlspecialchars($tpl['descricao'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="vit-tpl-gallery-cta">Usar modelo <i class="bx bx-right-arrow-alt"></i></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else : ?>
                <div class="table-responsive vit-desktop-view vit-table-scroll">
                    <table class="table table-bordered vit-table">
                        <thead>
                            <tr>
                                <th>Título</th>
                                <th>Endereço</th>
                                <th>Modelo</th>
                                <th>Ordem</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paginas as $pg) :
                                $tplMeta = $pageTemplates[$pg['template_chave']] ?? ['nome' => 'Personalizada'];
                            ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($pg['titulo'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <?php if ($pg['resumo'] !== '') : ?>
                                            <div style="font-size:11.5px; opacity:.75;"><?= htmlspecialchars($pg['resumo'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?= htmlspecialchars($pg['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" style="color:#0f766e; font-weight:600;">
                                            /<?= htmlspecialchars($pg['slug'], ENT_QUOTES, 'UTF-8') ?> <i class="bx bx-link-external"></i>
                                        </a>
                                    </td>
                                    <td><span class="vit-cap-badge is-info"><?= htmlspecialchars($tplMeta['nome'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><?= (int) $pg['ordem'] ?></td>
                                    <td>
                                        <button type="button" class="vit-chip-toggle <?= $pg['ativo'] ? 'is-on' : '' ?> vit-toggle-page-btn" data-id="<?= (int) $pg['id'] ?>" data-val="<?= $pg['ativo'] ? '1' : '0' ?>">
                                            <?= $pg['ativo'] ? 'Publicada' : 'Rascunho' ?>
                                        </button>
                                    </td>
                                    <td>
                                        <div class="vit-row-actions">
                                            <a href="<?= htmlspecialchars($pg['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="vit-act-btn is-icon is-soft" title="Visualizar Página"><i class="bx bx-show"></i></a>
                                            <button type="button" class="vit-act-btn is-icon is-soft vit-copy-page-url-btn" data-url="<?= htmlspecialchars($pg['url'], ENT_QUOTES, 'UTF-8') ?>" title="Copiar Link"><i class="bx bx-link"></i></button>
                                            <?php if ($podeEditar) : ?>
                                                <button type="button" class="vit-act-btn is-icon is-primary vit-edit-page-btn" data-id="<?= (int) $pg['id'] ?>" title="Editar Página"><i class="bx bx-edit"></i></button>
                                                <button type="button" class="vit-act-btn is-icon is-warn vit-dup-page-btn" data-id="<?= (int) $pg['id'] ?>" title="Duplicar Página"><i class="bx bx-copy-alt"></i></button>
                                                <button type="button" class="vit-act-btn is-icon is-danger vit-del-page-btn" data-id="<?= (int) $pg['id'] ?>" title="Excluir Página"><i class="bx bx-trash"></i></button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="vit-mobile-view">
                    <?php foreach ($paginas as $pg) :
                        $tplMeta = $pageTemplates[$pg['template_chave']] ?? ['nome' => 'Personalizada'];
                    ?>
                        <div class="vit-mobile-card">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
                                <div style="min-width:0;">
                                    <strong style="display:block; word-break:break-word;"><?= htmlspecialchars($pg['titulo'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span style="font-size:12px; opacity:.75;">/<?= htmlspecialchars($pg['slug'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <button type="button" class="vit-chip-toggle <?= $pg['ativo'] ? 'is-on' : '' ?> vit-toggle-page-btn" data-id="<?= (int) $pg['id'] ?>" data-val="<?= $pg['ativo'] ? '1' : '0' ?>">
                                    <?= $pg['ativo'] ? 'Publicada' : 'Rascunho' ?>
                                </button>
                            </div>
                            <div class="vit-menu-meta-line">
                                <span class="vit-cap-badge is-info"><?= htmlspecialchars($tplMeta['nome'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span>•</span>
                                <span>Ordem <?= (int) $pg['ordem'] ?></span>
                            </div>
                            <div class="vit-card-footer-bar">
                                <div class="vit-order-group">
                                    <a href="<?= htmlspecialchars($pg['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="vit-act-btn is-icon is-soft" title="Visualizar"><i class="bx bx-show"></i></a>
                                    <button type="button" class="vit-act-btn is-icon is-soft vit-copy-page-url-btn" data-url="<?= htmlspecialchars($pg['url'], ENT_QUOTES, 'UTF-8') ?>" title="Copiar Link"><i class="bx bx-link"></i></button>
                                    <?php if ($podeEditar) : ?>
                                        <button type="button" class="vit-act-btn is-icon is-warn vit-dup-page-btn" data-id="<?= (int) $pg['id'] ?>" title="Duplicar"><i class="bx bx-copy-alt"></i></button>
                                    <?php endif; ?>
                                </div>
                                <?php if ($podeEditar) : ?>
                                    <div class="vit-card-footer-right">
                                        <button type="button" class="vit-act-btn is-primary vit-edit-page-btn" data-id="<?= (int) $pg['id'] ?>">
                                            <i class="bx bx-edit"></i> Editar
                                        </button>
                                        <button type="button" class="vit-act-btn is-icon is-danger vit-del-page-btn" data-id="<?= (int) $pg['id'] ?>" title="Excluir Página">
                                            <i class="bx bx-trash"></i>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ABA 4: MENUS DINÂMICOS -->
    <div class="vit-tab-pane <?= $abaInicial === 'menus' ? 'is-active' : '' ?>" data-vit-pane="menus">
        <div class="vit-card">
            <div class="vit-card-head">
                <h5 class="vit-card-title">
                    <i class="bx bx-menu"></i> Menus de Navegação
                    <button type="button" class="vit-help-btn" data-help="Organize os links exibidos no cabeçalho e no rodapé da vitrine pública. No celular os links aparecem em barra deslizável horizontal." aria-label="Ajuda Menus">?</button>
                </h5>
                <?php if ($podeEditar) : ?>
                    <button type="button" class="button btn btn-success" id="vitBtnNovoMenu">
                        <span class="button__icon"><i class="bx bx-plus-circle"></i></span>
                        <span class="button__text2">Novo Item</span>
                    </button>
                <?php endif; ?>
            </div>

            <div class="vit-pills-track" id="vitMenuFilterTrack">
                <button type="button" class="vit-filter-pill is-active" data-loc="todos">Todos</button>
                <button type="button" class="vit-filter-pill" data-loc="header">Topo</button>
                <button type="button" class="vit-filter-pill" data-loc="footer">Rodapé</button>
            </div>

            <?php if (empty($menus)) : ?>
                <div class="vit-empty-state">
                    <span class="vit-empty-icon"><i class="bx bx-menu-alt-left"></i></span>
                    <h6>Nenhum item de menu cadastrado</h6>
                    <p>Adicione links para o catálogo, serviços, páginas personalizadas, categorias ou URLs externas.</p>
                </div>
            <?php else :
                $totalMenus = count($menus);
            ?>
                <div class="table-responsive vit-desktop-view vit-table-scroll">
                    <table class="table table-bordered vit-table">
                        <thead>
                            <tr>
                                <th style="width: 112px;">Ordem</th>
                                <th>Título</th>
                                <th>Tipo</th>
                                <th>Destino</th>
                                <th>Local</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($menus as $mIdx => $m) :
                                $destTxt = '—';
                                if ($m['tipo'] === 'pagina') {
                                    $destTxt = $m['pagina_titulo'] ? ($m['pagina_titulo'] . ' /' . $m['pagina_slug']) : 'Página removida';
                                } elseif ($m['tipo'] === 'categoria' || $m['tipo'] === 'url') {
                                    $destTxt = (string) ($m['destino'] ?? '—');
                                } elseif ($m['tipo'] === 'inicio') {
                                    $destTxt = 'Página Inicial (/loja)';
                                } elseif ($m['tipo'] === 'catalogo') {
                                    $destTxt = 'Catálogo (/loja/produtos)';
                                } elseif ($m['tipo'] === 'servicos') {
                                    $destTxt = 'Serviços (/loja/servicos)';
                                } elseif ($m['tipo'] === 'contato') {
                                    $destTxt = 'Página de Contato';
                                }
                                $isFirstMenu = ($mIdx === 0);
                                $isLastMenu = ($mIdx === $totalMenus - 1);
                            ?>
                                <tr class="vit-menu-row" data-loc="<?= htmlspecialchars($m['localizacao'], ENT_QUOTES, 'UTF-8') ?>">
                                    <td>
                                        <div class="vit-order-group">
                                            <span style="min-width:18px; font-weight:800; font-size:12.5px; text-align:center;"><?= (int) $m['ordem'] ?></span>
                                            <?php if ($podeEditar) : ?>
                                                <button type="button" class="vit-act-btn is-icon is-soft vit-move-menu-btn" data-id="<?= (int) $m['id'] ?>" data-dir="up" title="Subir" <?= $isFirstMenu ? 'disabled' : '' ?>><i class="bx bx-chevron-up"></i></button>
                                                <button type="button" class="vit-act-btn is-icon is-soft vit-move-menu-btn" data-id="<?= (int) $m['id'] ?>" data-dir="down" title="Descer" <?= $isLastMenu ? 'disabled' : '' ?>><i class="bx bx-chevron-down"></i></button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span style="display:inline-flex; align-items:center; gap:6px; font-weight:700;">
                                            <?php if (! empty($m['icone'])) : ?><i class="bx <?= htmlspecialchars($m['icone'], ENT_QUOTES, 'UTF-8') ?>"></i><?php endif; ?>
                                            <?= htmlspecialchars($m['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td><span class="vit-cap-badge is-info"><?= htmlspecialchars($tipoMenuLabels[$m['tipo']] ?? $m['tipo'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td style="font-size:12.5px;"><?= htmlspecialchars($destTxt, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><span class="vit-cap-badge"><?= htmlspecialchars($localMenuLabels[$m['localizacao']] ?? $m['localizacao'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td>
                                        <button type="button" class="vit-chip-toggle <?= $m['ativo'] ? 'is-on' : '' ?> vit-toggle-menu-btn" data-id="<?= (int) $m['id'] ?>" data-val="<?= $m['ativo'] ? '1' : '0' ?>">
                                            <?= $m['ativo'] ? 'Ativo' : 'Oculto' ?>
                                        </button>
                                    </td>
                                    <td>
                                        <?php if ($podeEditar) : ?>
                                            <div class="vit-row-actions">
                                                <button type="button" class="vit-act-btn is-icon is-primary vit-edit-menu-btn"
                                                    data-id="<?= (int) $m['id'] ?>"
                                                    data-titulo="<?= htmlspecialchars($m['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-local="<?= htmlspecialchars($m['localizacao'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-tipo="<?= htmlspecialchars($m['tipo'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-pagina-id="<?= (int) $m['pagina_id'] ?>"
                                                    data-destino="<?= htmlspecialchars((string) $m['destino'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-icone="<?= htmlspecialchars((string) $m['icone'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-ordem="<?= (int) $m['ordem'] ?>"
                                                    data-ativo="<?= $m['ativo'] ? '1' : '0' ?>"
                                                    data-nova-aba="<?= $m['nova_aba'] ? '1' : '0' ?>"
                                                    title="Editar"><i class="bx bx-edit"></i></button>
                                                <button type="button" class="vit-act-btn is-icon is-danger vit-del-menu-btn" data-id="<?= (int) $m['id'] ?>" title="Excluir"><i class="bx bx-trash"></i></button>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="vit-mobile-view">
                    <?php foreach ($menus as $mIdx => $m) :
                        $isFirstMenu = ($mIdx === 0);
                        $isLastMenu = ($mIdx === $totalMenus - 1);
                        $tipoLbl = $tipoMenuLabels[$m['tipo']] ?? $m['tipo'];
                        $localLbl = $localMenuLabels[$m['localizacao']] ?? $m['localizacao'];
                    ?>
                        <div class="vit-mobile-card vit-menu-row" data-loc="<?= htmlspecialchars($m['localizacao'], ENT_QUOTES, 'UTF-8') ?>">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                                <strong style="display:inline-flex; align-items:center; gap:7px; font-size:14.5px; min-width:0;">
                                    <?php if (! empty($m['icone'])) : ?><i class="bx <?= htmlspecialchars($m['icone'], ENT_QUOTES, 'UTF-8') ?>" style="font-size:18px; color:#0f766e; flex-shrink:0;"></i><?php endif; ?>
                                    <span style="word-break:break-word;"><?= htmlspecialchars($m['titulo'], ENT_QUOTES, 'UTF-8') ?></span>
                                </strong>
                                <button type="button" class="vit-chip-toggle <?= $m['ativo'] ? 'is-on' : '' ?> vit-toggle-menu-btn" data-id="<?= (int) $m['id'] ?>" data-val="<?= $m['ativo'] ? '1' : '0' ?>">
                                    <?= $m['ativo'] ? 'Ativo' : 'Oculto' ?>
                                </button>
                            </div>
                            <div class="vit-menu-meta-line">
                                <span><?= htmlspecialchars($tipoLbl, ENT_QUOTES, 'UTF-8') ?></span>
                                <span>•</span>
                                <span><?= htmlspecialchars($localLbl, ENT_QUOTES, 'UTF-8') ?></span>
                                <span>•</span>
                                <span>#<?= (int) $m['ordem'] ?></span>
                            </div>
                            <?php if ($podeEditar) : ?>
                                <div class="vit-card-footer-bar">
                                    <div class="vit-order-group">
                                        <button type="button" class="vit-act-btn is-icon is-soft vit-move-menu-btn" data-id="<?= (int) $m['id'] ?>" data-dir="up" title="Subir" <?= $isFirstMenu ? 'disabled' : '' ?>>
                                            <i class="bx bx-up-arrow-alt"></i>
                                        </button>
                                        <button type="button" class="vit-act-btn is-icon is-soft vit-move-menu-btn" data-id="<?= (int) $m['id'] ?>" data-dir="down" title="Descer" <?= $isLastMenu ? 'disabled' : '' ?>>
                                            <i class="bx bx-down-arrow-alt"></i>
                                        </button>
                                    </div>
                                    <div class="vit-card-footer-right">
                                        <button type="button" class="vit-act-btn is-primary vit-edit-menu-btn"
                                            data-id="<?= (int) $m['id'] ?>"
                                            data-titulo="<?= htmlspecialchars($m['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-local="<?= htmlspecialchars($m['localizacao'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-tipo="<?= htmlspecialchars($m['tipo'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-pagina-id="<?= (int) $m['pagina_id'] ?>"
                                            data-destino="<?= htmlspecialchars((string) $m['destino'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-icone="<?= htmlspecialchars((string) $m['icone'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-ordem="<?= (int) $m['ordem'] ?>"
                                            data-ativo="<?= $m['ativo'] ? '1' : '0' ?>"
                                            data-nova-aba="<?= $m['nova_aba'] ? '1' : '0' ?>">
                                            <i class="bx bx-edit"></i> Editar
                                        </button>
                                        <button type="button" class="vit-act-btn is-icon is-danger vit-del-menu-btn" data-id="<?= (int) $m['id'] ?>" title="Excluir">
                                            <i class="bx bx-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ABA: BLOCOS DA PÁGINA INICIAL -->
    <div class="vit-tab-pane <?= $abaInicial === 'blocos' ? 'is-active' : '' ?>" data-vit-pane="blocos">
        <div class="vit-card">
            <div class="vit-card-head">
                <div>
                    <h5 class="vit-card-title"><i class="bx bx-layout"></i> Blocos da Página Inicial</h5>
                </div>
                <?php if ($podeEditar) : ?>
                    <button type="button" class="button btn btn-success" id="vitBtnNovoBloco">
                        <span class="button__icon"><i class="bx bx-plus"></i></span>
                        <span class="button__text2">Adicionar Bloco</span>
                    </button>
                <?php endif; ?>
            </div>

            <div class="vit-blocks-hint-bar">
                <i class="bx bx-move-vertical"></i>
                <span>Arraste os blocos pela alça ou use as setas para definir a ordem exata da vitrine pública.</span>
            </div>

            <div class="vit-blocks-list" id="vitBlocksList">
                <?php
                $totalBlocos = count($blocos);
                foreach ($blocos as $bIdx => $b) :
                    $isFirstBlk = ($bIdx === 0);
                    $isLastBlk = ($bIdx === $totalBlocos - 1);
                    $isCatalogo = ($b['tipo'] === 'catalogo');
                ?>
                    <div class="vit-block-row<?= ! empty($b['ativo']) ? '' : ' is-inactive' ?>"
                         draggable="<?= $podeEditar ? 'true' : 'false' ?>"
                         data-id="<?= (int) $b['id'] ?>"
                         data-tipo="<?= htmlspecialchars($b['tipo'], ENT_QUOTES, 'UTF-8') ?>">
                        <div class="vit-block-main">
                            <?php if ($podeEditar) : ?>
                                <button type="button" class="vit-drag-handle" title="Arrastar para reordenar" aria-label="Arrastar para reordenar">
                                    <i class="bx bx-grid-vertical"></i>
                                </button>
                            <?php endif; ?>
                            <span class="vit-block-order">#<?= (int) $bIdx + 1 ?></span>
                            <span class="vit-block-icon" style="--blk-color: <?= htmlspecialchars($b['tipo_color'], ENT_QUOTES, 'UTF-8') ?>;">
                                <i class="bx <?= htmlspecialchars($b['tipo_icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                            </span>
                            <div class="vit-block-info">
                                <div class="vit-block-title-row">
                                    <strong><?= htmlspecialchars($b['titulo'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="vit-block-type-pill"><?= htmlspecialchars($b['tipo_label'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="vit-block-summary"><?= htmlspecialchars($b['resumo_admin'], ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        </div>
                        <div class="vit-block-actions">
                            <button type="button"
                                    class="vit-chip-toggle <?= ! empty($b['ativo']) ? 'is-on' : '' ?> vit-toggle-block-btn"
                                    data-id="<?= (int) $b['id'] ?>"
                                    data-val="<?= ! empty($b['ativo']) ? '1' : '0' ?>"
                                    <?= $podeEditar ? '' : 'disabled' ?>>
                                <?= ! empty($b['ativo']) ? 'Ativo' : 'Oculto' ?>
                            </button>
                            <?php if ($podeEditar) : ?>
                                <div class="vit-order-group">
                                    <button type="button" class="vit-act-btn is-icon is-soft vit-move-block-btn" data-id="<?= (int) $b['id'] ?>" data-dir="up" title="Subir" <?= $isFirstBlk ? 'disabled' : '' ?>>
                                        <i class="bx bx-up-arrow-alt"></i>
                                    </button>
                                    <button type="button" class="vit-act-btn is-icon is-soft vit-move-block-btn" data-id="<?= (int) $b['id'] ?>" data-dir="down" title="Descer" <?= $isLastBlk ? 'disabled' : '' ?>>
                                        <i class="bx bx-down-arrow-alt"></i>
                                    </button>
                                </div>
                                <button type="button" class="vit-act-btn is-primary vit-edit-block-btn" data-id="<?= (int) $b['id'] ?>" title="Editar bloco">
                                    <i class="bx bx-edit"></i> Editar
                                </button>
                                <?php if (empty($b['is_core'])) : ?>
                                    <button type="button" class="vit-act-btn is-icon is-soft vit-dup-block-btn" data-id="<?= (int) $b['id'] ?>" title="Duplicar bloco">
                                        <i class="bx bx-copy"></i>
                                    </button>
                                <?php endif; ?>
                                <button type="button"
                                        class="vit-act-btn is-icon is-danger vit-del-block-btn<?= $isCatalogo ? ' is-disabled-action' : '' ?>"
                                        data-id="<?= (int) $b['id'] ?>"
                                        <?= $isCatalogo ? 'disabled aria-disabled="true" title="Catálogo principal não pode ser excluído. Desative a chave para ocultar."' : 'title="Excluir bloco"' ?>>
                                    <i class="bx bx-trash"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($podeEditar) : ?>
                <div class="vit-blocks-quick-add">
                    <div class="vit-blocks-quick-label">Adicionar rapidamente:</div>
                    <div class="vit-blocks-quick-grid">
                        <?php foreach (['banner_promo', 'galeria', 'mapa', 'instagram', 'html'] as $qtKey) :
                            if (! isset($tiposBlocos[$qtKey])) {
                                continue;
                            }
                            $qt = $tiposBlocos[$qtKey];
                        ?>
                            <button type="button" class="vit-quick-blk-btn" data-add-block-tipo="<?= htmlspecialchars($qtKey, ENT_QUOTES, 'UTF-8') ?>">
                                <span class="vit-quick-blk-ic" style="--blk-color: <?= htmlspecialchars($qt['color'], ENT_QUOTES, 'UTF-8') ?>;">
                                    <i class="bx <?= htmlspecialchars($qt['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                                </span>
                                <strong><?= htmlspecialchars($qt['label'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ABA 5: APARÊNCIA, REGRAS E BANNERS -->
    <div class="vit-tab-pane <?= $abaInicial === 'aparencia' ? 'is-active' : '' ?>" data-vit-pane="aparencia">
        <?php
        $catalogoPagAdm = Vitrine_model::catalogoFormasPagamento();
        $formasMarcadasAdm = (array) ($cfg['formas_pagamento'] ?? ['pix', 'credito', 'debito', 'dinheiro']);
        $apMostrarPreco = ! isset($cfg['mostrar_preco']) || ! empty($cfg['mostrar_preco']);
        $apMostrarEstoque = ! empty($cfg['mostrar_estoque_qtd']);
        $apMostrarCodigo = ! empty($cfg['mostrar_codigo']);
        $apExibirPag = ! empty($cfg['exibir_formas_pagamento']);
        $apTemaAtual = (string) ($cfg['tema_vitrine'] ?? 'light');
        $apEstiloAtual = (string) ($cfg['estilo_card'] ?? 'modern');
        $apProdPorPagina = (int) ($cfg['produtos_por_pagina'] ?? 12);
        $apServPorPagina = (int) ($cfg['servicos_por_pagina'] ?? 12);
        ?>
        <div class="vit-card">
            <div class="vit-card-head">
                <h5 class="vit-card-title"><i class="bx bx-palette"></i> Aparência e Regras da Vitrine</h5>
                <span class="vit-cap-badge is-info" id="vitApTemaResumo">
                    <?= $apTemaAtual === 'dark' ? 'Tema Escuro' : ($apTemaAtual === 'auto' ? 'Tema Automático' : 'Tema Claro') ?>
                </span>
            </div>

            <form method="post" action="<?= site_url('vitrine_admin/salvar_config') ?>" id="vitAparenciaForm">
                <input type="hidden" name="secao" value="aparencia">

                <div class="vit-ap-layout">
                    <!-- Coluna Principal -->
                    <div class="vit-ap-main">
                        <!-- Subcard 1: Identidade da Loja -->
                        <section class="vit-subcard">
                            <div class="vit-subcard-head">
                                <span class="vit-subcard-title"><i class="bx bx-store"></i> Identidade da Loja</span>
                            </div>
                            <div class="vit-form-grid-2" style="margin-bottom:0;">
                                <div class="vit-field">
                                    <label for="vitApNomeLoja">Nome da Loja na Vitrine</label>
                                    <input type="text" id="vitApNomeLoja" name="nome_loja" value="<?= htmlspecialchars($cfg['nome_loja'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="vit-field">
                                    <label for="vitApSlogan">Slogan da Loja</label>
                                    <input type="text" id="vitApSlogan" name="slogan" value="<?= htmlspecialchars($cfg['slogan'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="vit-field">
                                    <label for="vitApAvisoTopo">Barra de Aviso no Topo</label>
                                    <input type="text" id="vitApAvisoTopo" name="aviso_topo" placeholder="Ex: Atendimento rápido pelo WhatsApp" value="<?= htmlspecialchars($cfg['aviso_topo'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="vit-field">
                                    <label for="vitApParcelamento">Texto de Condições abaixo do Preço</label>
                                    <input type="text" id="vitApParcelamento" name="texto_parcelamento" placeholder="Ex: Até 12x no cartão" value="<?= htmlspecialchars($cfg['texto_parcelamento'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                            </div>
                        </section>

                        <!-- Subcard 2: Visual, Marca e Tema -->
                        <section class="vit-subcard">
                            <div class="vit-subcard-head">
                                <span class="vit-subcard-title"><i class="bx bx-paint"></i> Visual, Marca e Tema</span>
                            </div>

                            <div class="vit-brand-row">
                                <div class="vit-logo-box">
                                    <span class="vit-logo-frame">
                                        <img id="vitApLogoImg" src="<?= htmlspecialchars($vit_logo_url, ENT_QUOTES, 'UTF-8') ?>" alt="Logo" onerror="this.onerror=null;this.src='<?= htmlspecialchars(base_url('assets/img/logo.png'), ENT_QUOTES, 'UTF-8') ?>';">
                                    </span>
                                    <div class="vit-logo-info">
                                        <strong>Logo da Vitrine</strong>
                                        <button type="button" class="vit-act-btn is-soft vit-adm-open-studio" data-target-type="logo" data-target-id="0" data-titulo="Logo <?= htmlspecialchars($cfg['nome_loja'], ENT_QUOTES, 'UTF-8') ?>">
                                            <i class="bx bx-image"></i> Alterar Logo
                                        </button>
                                    </div>
                                </div>

                                <div class="vit-colors-pair">
                                    <div class="vit-color-box">
                                        <label for="vitApCorPrimaria">Cor Principal</label>
                                        <div class="vit-color-input-wrap">
                                            <input type="color" id="vitApCorPrimaria" name="cor_primaria" value="<?= htmlspecialchars($cfg['cor_primaria'], ENT_QUOTES, 'UTF-8') ?>">
                                            <span class="vit-color-hex"><?= htmlspecialchars(strtoupper($cfg['cor_primaria']), ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </div>
                                    <div class="vit-color-box">
                                        <label for="vitApCorSecundaria">Cor Secundária</label>
                                        <div class="vit-color-input-wrap">
                                            <input type="color" id="vitApCorSecundaria" name="cor_secundaria" value="<?= htmlspecialchars($cfg['cor_secundaria'], ENT_QUOTES, 'UTF-8') ?>">
                                            <span class="vit-color-hex"><?= htmlspecialchars(strtoupper($cfg['cor_secundaria']), ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="vit-form-grid-2" style="margin-bottom:0; margin-top:12px;">
                                <div class="vit-field">
                                    <label for="vitApTema">Tema da Vitrine</label>
                                    <select id="vitApTema" name="tema_vitrine">
                                        <option value="light" <?= $apTemaAtual === 'light' ? 'selected' : '' ?>>Claro Moderno</option>
                                        <option value="dark" <?= $apTemaAtual === 'dark' ? 'selected' : '' ?>>Escuro Moderno</option>
                                        <option value="auto" <?= $apTemaAtual === 'auto' ? 'selected' : '' ?>>Automático do dispositivo</option>
                                    </select>
                                </div>
                                <div class="vit-field">
                                    <label for="vitApEstiloCard">Estilo dos Cards</label>
                                    <select id="vitApEstiloCard" name="estilo_card">
                                        <option value="modern" <?= $apEstiloAtual === 'modern' ? 'selected' : '' ?>>Moderno Elevado</option>
                                        <option value="minimal" <?= $apEstiloAtual === 'minimal' ? 'selected' : '' ?>>Clean Minimalista</option>
                                        <option value="bordered" <?= $apEstiloAtual === 'bordered' ? 'selected' : '' ?>>Com Borda Nítida</option>
                                    </select>
                                </div>
                                <div class="vit-field">
                                    <label for="vitApProdutosPorPagina">Produtos por página</label>
                                    <select id="vitApProdutosPorPagina" name="produtos_por_pagina">
                                        <?php foreach ([8, 12, 16, 24, 32, 48] as $ppOpt) : ?>
                                            <option value="<?= $ppOpt ?>" <?= $apProdPorPagina === $ppOpt ? 'selected' : '' ?>><?= $ppOpt ?> produtos</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="vit-field">
                                    <label for="vitApServicosPorPagina">Serviços por página</label>
                                    <select id="vitApServicosPorPagina" name="servicos_por_pagina">
                                        <?php foreach ([8, 12, 16, 24, 32, 48] as $spOpt) : ?>
                                            <option value="<?= $spOpt ?>" <?= $apServPorPagina === $spOpt ? 'selected' : '' ?>><?= $spOpt ?> serviços</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </section>

                        <!-- Subcard 3: Formas de Pagamento Aceitas -->
                        <section class="vit-subcard">
                            <div class="vit-subcard-head">
                                <span class="vit-subcard-title"><i class="bx bx-wallet"></i> Formas de Pagamento Aceitas</span>
                                <label class="vit-head-switch" for="vitApExibirPag">
                                    <span>Exibir na vitrine</span>
                                    <span class="vit-toggle-switch">
                                        <input type="checkbox" id="vitApExibirPag" name="exibir_formas_pagamento" value="1" <?= $apExibirPag ? 'checked' : '' ?>>
                                        <span class="vit-toggle-slider"></span>
                                    </span>
                                </label>
                            </div>
                            <div class="vit-pay-grid" style="margin:0 0 12px; max-width:none;">
                                <?php foreach ($catalogoPagAdm as $fpKey => $fpMeta) : ?>
                                    <label class="vit-pay-opt">
                                        <span style="display:inline-flex; align-items:center; gap:6px;"><i class="bx <?= htmlspecialchars($fpMeta['icon'], ENT_QUOTES, 'UTF-8') ?>"></i> <?= htmlspecialchars($fpMeta['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <input type="checkbox" name="formas_pagamento[]" value="<?= htmlspecialchars($fpKey, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($fpKey, $formasMarcadasAdm, true) ? 'checked' : '' ?>>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <div class="vit-field">
                                <label for="vitApPagExtra">Observação de Pagamento</label>
                                <input type="text" id="vitApPagExtra" name="formas_pagamento_extra" placeholder="Ex: Até 12x no cartão ou 5% de desconto no PIX" value="<?= htmlspecialchars((string) ($cfg['formas_pagamento_extra'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </section>
                    </div>

                    <!-- Coluna Lateral: Prévia ao Vivo + Regras -->
                    <div class="vit-ap-side">
                        <!-- Subcard 4: Prévia ao Vivo -->
                        <section class="vit-subcard vit-live-preview-card">
                            <div class="vit-subcard-head">
                                <span class="vit-subcard-title"><i class="bx bx-show"></i> Prévia ao Vivo</span>
                                <span class="vit-cap-badge" id="vitLpThemePill"><?= $apTemaAtual === 'dark' ? 'Escuro' : 'Claro' ?></span>
                            </div>

                            <div class="vit-lp-stage <?= $apTemaAtual === 'dark' ? 'is-dark' : '' ?> style-<?= htmlspecialchars($apEstiloAtual, ENT_QUOTES, 'UTF-8') ?>"
                                id="vitLpStage"
                                style="--lp-primary: <?= htmlspecialchars($cfg['cor_primaria'], ENT_QUOTES, 'UTF-8') ?>; --lp-secondary: <?= htmlspecialchars($cfg['cor_secundaria'], ENT_QUOTES, 'UTF-8') ?>;">
                                <div class="vit-lp-notice" id="vitLpAviso"<?= trim((string) $cfg['aviso_topo']) === '' ? ' style="display:none;"' : '' ?>>
                                    <?= htmlspecialchars($cfg['aviso_topo'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div class="vit-lp-nav">
                                    <div class="vit-lp-brand">
                                        <span class="vit-lp-logo-dot">
                                            <img id="vitLpLogoImg" src="<?= htmlspecialchars($vit_logo_url, ENT_QUOTES, 'UTF-8') ?>" alt="" onerror="this.onerror=null;this.src='<?= htmlspecialchars(base_url('assets/img/logo.png'), ENT_QUOTES, 'UTF-8') ?>';">
                                        </span>
                                        <strong id="vitLpStoreName"><?= htmlspecialchars($cfg['nome_loja'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    </div>
                                    <div class="vit-lp-nav-icons">
                                        <i class="bx bx-search"></i>
                                        <i class="bx bx-shopping-bag"></i>
                                    </div>
                                </div>
                                <div class="vit-lp-body">
                                    <div class="vit-lp-card">
                                        <div class="vit-lp-photo">
                                            <i class="bx bx-package"></i>
                                        </div>
                                        <div class="vit-lp-card-info">
                                            <div class="vit-lp-meta-top">
                                                <span class="vit-lp-code" id="vitLpCode"<?= ! $apMostrarCodigo ? ' style="display:none;"' : '' ?>>Cód. 001</span>
                                                <span class="vit-lp-stock" id="vitLpStock"<?= ! $apMostrarEstoque ? ' style="display:none;"' : '' ?>>12 em estoque</span>
                                            </div>
                                            <div class="vit-lp-prod-title">Produto Exemplo Vitrine</div>
                                            <div class="vit-lp-price-wrap" id="vitLpPriceWrap"<?= ! $apMostrarPreco ? ' style="display:none;"' : '' ?>>
                                                <strong class="vit-lp-price">R$ 189,90</strong>
                                                <span class="vit-lp-parcel" id="vitLpParcel"><?= htmlspecialchars($cfg['texto_parcelamento'], ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                            <div class="vit-lp-consult" id="vitLpConsult"<?= $apMostrarPreco ? ' style="display:none;"' : '' ?>>Valor sob consulta</div>
                                            <span class="vit-lp-buy-btn"><i class="bx bxl-whatsapp"></i> Comprar</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Subcard 5: Regras de Exibição -->
                        <section class="vit-subcard">
                            <div class="vit-subcard-head">
                                <span class="vit-subcard-title"><i class="bx bx-slider-alt"></i> Regras de Exibição</span>
                            </div>
                            <div class="vit-rules-stack">
                                <div class="vit-switch-item is-highlight">
                                    <div class="vit-switch-label-group">
                                        <label class="vit-switch-text" for="vitApMostrarPreco">
                                            <i class="bx bx-dollar-circle" style="color:#0f766e; font-size:18px;"></i>
                                            Mostrar valores na vitrine
                                        </label>
                                        <button type="button" class="vit-help-btn" data-help="Quando desligado, oculta todos os preços, descontos, filtros de valor e total estimado na loja pública e no WhatsApp." aria-label="Ajuda Mostrar valores">?</button>
                                    </div>
                                    <label class="vit-toggle-switch" for="vitApMostrarPreco">
                                        <input type="checkbox" id="vitApMostrarPreco" name="mostrar_preco" value="1" <?= $apMostrarPreco ? 'checked' : '' ?>>
                                        <span class="vit-toggle-slider"></span>
                                    </label>
                                </div>
                                <div class="vit-switch-item is-highlight">
                                    <div class="vit-switch-label-group">
                                        <label class="vit-switch-text" for="vitApMostrarEstoque">
                                            <i class="bx bx-box" style="color:#0f766e; font-size:18px;"></i>
                                            Mostrar estoque na vitrine
                                        </label>
                                        <button type="button" class="vit-help-btn" data-help="Exibe a quantidade disponível e o filtro Somente em estoque para os clientes na vitrine e na página do produto." aria-label="Ajuda Mostrar estoque">?</button>
                                    </div>
                                    <label class="vit-toggle-switch" for="vitApMostrarEstoque">
                                        <input type="checkbox" id="vitApMostrarEstoque" name="mostrar_estoque_qtd" value="1" <?= $apMostrarEstoque ? 'checked' : '' ?>>
                                        <span class="vit-toggle-slider"></span>
                                    </label>
                                </div>

                                <div class="vit-rules-divider"></div>

                                <div class="vit-switch-item">
                                    <div class="vit-switch-label-group">
                                        <label class="vit-switch-text" for="vitApApenasFoto">Apenas itens com foto</label>
                                        <button type="button" class="vit-help-btn" data-help="Oculta automaticamente da loja produtos ou serviços sem foto cadastrada." aria-label="Ajuda Apenas com foto">?</button>
                                    </div>
                                    <label class="vit-toggle-switch" for="vitApApenasFoto">
                                        <input type="checkbox" id="vitApApenasFoto" name="apenas_com_foto" value="1" <?= ! empty($cfg['apenas_com_foto']) ? 'checked' : '' ?>>
                                        <span class="vit-toggle-slider"></span>
                                    </label>
                                </div>
                                <div class="vit-switch-item">
                                    <div class="vit-switch-label-group">
                                        <label class="vit-switch-text" for="vitApApenasEstoque">Apenas produtos com estoque</label>
                                        <button type="button" class="vit-help-btn" data-help="Esconde da loja produtos com controle de estoque quando o saldo estiver zerado." aria-label="Ajuda Apenas com estoque">?</button>
                                    </div>
                                    <label class="vit-toggle-switch" for="vitApApenasEstoque">
                                        <input type="checkbox" id="vitApApenasEstoque" name="apenas_com_estoque" value="1" <?= ! empty($cfg['apenas_com_estoque']) ? 'checked' : '' ?>>
                                        <span class="vit-toggle-slider"></span>
                                    </label>
                                </div>
                                <div class="vit-switch-item">
                                    <div class="vit-switch-label-group">
                                        <label class="vit-switch-text" for="vitApExibirServicos">Exibir serviços na vitrine</label>
                                    </div>
                                    <label class="vit-toggle-switch" for="vitApExibirServicos">
                                        <input type="checkbox" id="vitApExibirServicos" name="exibir_servicos" value="1" <?= ! empty($cfg['exibir_servicos']) ? 'checked' : '' ?>>
                                        <span class="vit-toggle-slider"></span>
                                    </label>
                                </div>
                                <div class="vit-switch-item">
                                    <div class="vit-switch-label-group">
                                        <label class="vit-switch-text" for="vitApMostrarCodigo">Exibir código do produto</label>
                                    </div>
                                    <label class="vit-toggle-switch" for="vitApMostrarCodigo">
                                        <input type="checkbox" id="vitApMostrarCodigo" name="mostrar_codigo" value="1" <?= $apMostrarCodigo ? 'checked' : '' ?>>
                                        <span class="vit-toggle-slider"></span>
                                    </label>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>

                <?php if ($podeEditar) : ?>
                    <div class="vit-ap-footer-bar">
                        <span class="vit-ap-footer-note"><i class="bx bx-info-circle"></i> As alterações são refletidas imediatamente na vitrine pública após salvar.</span>
                        <button type="submit" class="button btn btn-success">
                            <span class="button__icon"><i class="bx bx-save"></i></span>
                            <span class="button__text2">Salvar Aparência</span>
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <!-- Card dedicado para Banners Principais -->
        <div class="vit-card vit-banners-section">
            <div class="vit-card-head">
                <h5 class="vit-card-title">
                    <i class="bx bx-slideshow"></i> Banners Principais da Vitrine
                    <span class="vit-cap-badge" id="vitBannersCountBadge"><?= count($vit_banners) ?></span>
                </h5>
                <?php if ($podeEditar) : ?>
                    <button type="button" class="vit-act-btn is-primary" id="vitBtnToggleAddBanner">
                        <i class="bx bx-plus"></i> Novo Banner
                    </button>
                <?php endif; ?>
            </div>

            <?php if ($podeEditar) : ?>
                <div class="vit-add-banner-box" id="vitAddBannerBox" style="display:none;">
                    <form method="post" action="<?= site_url('vitrine_admin/salvar_banner') ?>" id="vitAddBannerForm">
                        <input type="hidden" name="ativo" value="1">
                        <div class="vit-form-grid-2">
                            <div class="vit-field">
                                <label>Título do Banner</label>
                                <input type="text" name="titulo" required placeholder="Ex: Troca de Tela Express com Garantia">
                            </div>
                            <div class="vit-field">
                                <label>Subtítulo</label>
                                <input type="text" name="subtitulo" placeholder="Ex: Atendimento rápido no WhatsApp">
                            </div>
                            <div class="vit-field">
                                <label>Texto do Botão</label>
                                <input type="text" name="texto_botao" value="Ver Ofertas">
                            </div>
                            <div class="vit-field">
                                <label>Link do Botão</label>
                                <input type="text" name="link_botao" value="#catalogo">
                            </div>
                            <div class="vit-field">
                                <label>Cor Inicial</label>
                                <div class="vit-color-input-wrap">
                                    <input type="color" name="cor_fundo" value="#0f172a">
                                    <span class="vit-color-hex">#0F172A</span>
                                </div>
                            </div>
                            <div class="vit-field">
                                <label>Cor Destaque</label>
                                <div class="vit-color-input-wrap">
                                    <input type="color" name="cor_destaque" value="#0f766e">
                                    <span class="vit-color-hex">#0F766E</span>
                                </div>
                            </div>
                        </div>
                        <div class="vit-form-actions">
                            <button type="submit" class="button btn btn-success">
                                <span class="button__icon"><i class="bx bx-plus-circle"></i></span>
                                <span class="button__text2">Adicionar Banner</span>
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <?php if (empty($vit_banners)) : ?>
                <div class="vit-empty-state" style="padding:26px 18px;">
                    <span class="vit-empty-icon"><i class="bx bx-slideshow"></i></span>
                    <h6>Nenhum banner cadastrado</h6>
                    <p>Adicione banners promocionais para destacar ofertas e serviços no topo da sua vitrine.</p>
                </div>
            <?php else : ?>
                <div class="vit-banners-list" id="vitBannersList">
                    <?php foreach ($vit_banners as $b) :
                        $bgImgStyle = $b['imagem_url'] !== '' ? "background-image: linear-gradient(90deg, rgba(15,23,42,0.82), rgba(15,23,42,0.35)), url('" . htmlspecialchars($b['imagem_url'], ENT_QUOTES, 'UTF-8') . "');" : "background: linear-gradient(135deg, " . htmlspecialchars($b['cor_fundo'], ENT_QUOTES, 'UTF-8') . ", " . htmlspecialchars($b['cor_destaque'], ENT_QUOTES, 'UTF-8') . ");";
                    ?>
                        <div class="vit-banner-card" data-banner-id="<?= (int) $b['id'] ?>">
                            <div class="vit-banner-preview" id="vitBannerPreview-<?= (int) $b['id'] ?>" style="<?= $bgImgStyle ?>">
                                <div style="font-size:15px; font-weight:800;"><?= htmlspecialchars($b['titulo'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div style="font-size:12px; opacity:.9; margin-top:4px;"><?= htmlspecialchars($b['subtitulo'], ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                            <div class="vit-card-footer-bar" style="margin-top:auto;">
                                <button type="button" class="vit-chip-toggle <?= (int) $b['ativo'] === 1 ? 'is-on' : '' ?> vit-toggle-banner" data-id="<?= (int) $b['id'] ?>" data-val="<?= (int) $b['ativo'] ?>">
                                    <?= (int) $b['ativo'] === 1 ? 'Ativo' : 'Oculto' ?>
                                </button>
                                <div class="vit-card-footer-right">
                                    <button type="button" class="vit-act-btn is-soft vit-adm-open-studio" data-target-type="banner" data-target-id="<?= (int) $b['id'] ?>" data-titulo="<?= htmlspecialchars($b['titulo'], ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="bx bx-image-add"></i> Imagem
                                    </button>
                                    <button type="button" class="vit-act-btn is-icon is-danger vit-del-banner" data-id="<?= (int) $b['id'] ?>" title="Excluir Banner"><i class="bx bx-trash"></i></button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ABA 6: WHATSAPP E CONTATO -->
    <div class="vit-tab-pane <?= $abaInicial === 'contato' ? 'is-active' : '' ?>" data-vit-pane="contato">
        <div class="vit-card">
            <div class="vit-card-head">
                <h5 class="vit-card-title"><i class="bx bxl-whatsapp"></i> WhatsApp, Sacola e Contato</h5>
            </div>
            <form method="post" action="<?= site_url('vitrine_admin/salvar_config') ?>" class="vit-form-shell" id="vitContatoForm">
                <input type="hidden" name="secao" value="contato">
                <div class="vit-form-grid-2">
                    <div class="vit-field">
                        <label>WhatsApp da Loja</label>
                        <input type="text" name="whatsapp_numero" placeholder="Ex: 11999999999" value="<?= htmlspecialchars($cfg['whatsapp_numero'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="vit-field">
                        <label>E-mail de Contato</label>
                        <input type="email" name="email_contato" value="<?= htmlspecialchars($cfg['email_contato'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="vit-field">
                        <label>Horário de Atendimento</label>
                        <input type="text" name="horario_atendimento" value="<?= htmlspecialchars($cfg['horario_atendimento'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="vit-field">
                        <label>Endereço Completo</label>
                        <input type="text" name="endereco_custom" value="<?= htmlspecialchars($cfg['endereco_custom'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="vit-field">
                        <label>Link Google Maps</label>
                        <input type="url" name="maps_url" placeholder="https://maps.google.com/..." value="<?= htmlspecialchars($cfg['maps_url'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="vit-field">
                        <label>Instagram</label>
                        <input type="url" name="instagram_url" placeholder="https://instagram.com/..." value="<?= htmlspecialchars($cfg['instagram_url'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <div class="vit-switches-grid">
                    <div class="vit-switch-item">
                        <div class="vit-switch-label-group">
                            <label class="vit-switch-text" for="vitCtSacola">Sacola com múltiplos itens</label>
                            <button type="button" class="vit-help-btn" data-help="Permite que o cliente adicione vários produtos ou serviços antes de finalizar no WhatsApp." aria-label="Ajuda Sacola">?</button>
                        </div>
                        <label class="vit-toggle-switch" for="vitCtSacola">
                            <input type="checkbox" id="vitCtSacola" name="habilitar_sacola" value="1" <?= ! empty($cfg['habilitar_sacola']) ? 'checked' : '' ?>>
                            <span class="vit-toggle-slider"></span>
                        </label>
                    </div>
                    <div class="vit-switch-item">
                        <div class="vit-switch-label-group">
                            <label class="vit-switch-text" for="vitCtOrcamento">Gerar Orçamento em Vendas</label>
                            <button type="button" class="vit-help-btn" data-help="Ao finalizar na loja, cria um Orçamento em Vendas sem baixar estoque e envia o link de conferência no WhatsApp." aria-label="Ajuda Orçamento">?</button>
                        </div>
                        <label class="vit-toggle-switch" for="vitCtOrcamento">
                            <input type="checkbox" id="vitCtOrcamento" name="registrar_orcamento_vendas" value="1" <?= ! empty($cfg['registrar_orcamento_vendas']) ? 'checked' : '' ?>>
                            <span class="vit-toggle-slider"></span>
                        </label>
                    </div>
                </div>

                <details class="vit-details">
                    <summary>
                        <span class="vit-label-row">
                            <i class="bx bx-message-square-detail"></i> Modelos de Mensagem e Sobre a Loja
                            <button type="button" class="vit-help-btn" data-help="Variáveis disponíveis: {item}, {preco}, {link}, {itens}, {total}, {loja} e {link_pedido}." aria-label="Ajuda Variáveis">?</button>
                        </span>
                    </summary>
                    <div class="vit-details-body">
                        <div class="vit-form-grid-2" style="margin-bottom:0;">
                            <div class="vit-field">
                                <label>Mensagem Rápida do Produto</label>
                                <textarea name="msg_produto_tpl" rows="3"><?= htmlspecialchars($cfg['msg_produto_tpl'], ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                            <div class="vit-field">
                                <label>Mensagem Rápida do Serviço</label>
                                <textarea name="msg_servico_tpl" rows="3"><?= htmlspecialchars($cfg['msg_servico_tpl'], ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                            <div class="vit-field">
                                <label>Mensagem da Sacola no WhatsApp</label>
                                <textarea name="msg_sacola_tpl" rows="3"><?= htmlspecialchars($cfg['msg_sacola_tpl'], ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                            <div class="vit-field">
                                <label>Texto Sobre a Loja</label>
                                <textarea name="sobre_loja" rows="3"><?= htmlspecialchars($cfg['sobre_loja'], ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                        </div>
                    </div>
                </details>

                <?php if ($podeEditar) : ?>
                    <div class="vit-form-actions">
                        <button type="submit" class="button btn btn-success">
                            <span class="button__icon"><i class="bx bx-save"></i></span>
                            <span class="button__text2">Salvar Contato</span>
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- ABA 7: CÓDIGO E INTEGRAÇÕES -->
    <div class="vit-tab-pane <?= $abaInicial === 'codigo' ? 'is-active' : '' ?>" data-vit-pane="codigo">
        <div class="vit-card">
            <div class="vit-card-head">
                <h5 class="vit-card-title">
                    <i class="bx bx-code-alt"></i> CSS, JavaScript e Integrações
                    <button type="button" class="vit-help-btn" data-help="Adicione estilos globais, scripts de analytics ou chaves de API. Se algo quebrar o visual, abra a loja em Modo Seguro." aria-label="Ajuda Código">?</button>
                </h5>
                <a href="<?= htmlspecialchars($vit_url_publica . (strpos($vit_url_publica, '?') !== false ? '&' : '?') . 'safe_mode=1', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="button btn btn-warning">
                    <span class="button__icon"><i class="bx bx-shield"></i></span>
                    <span class="button__text2">Modo Seguro</span>
                </a>
            </div>
            <form method="post" action="<?= site_url('vitrine_admin/salvar_config') ?>" class="vit-form-shell" id="vitCodigoForm">
                <input type="hidden" name="secao" value="codigo">

                <div class="vit-field" style="margin-bottom: 12px;">
                    <label>Modelos Prontos</label>
                    <div class="vit-pills-track" style="margin-bottom: 0;">
                        <button type="button" class="vit-filter-pill vit-preset-btn" data-preset="whats_pulse"><i class="bx bxl-whatsapp"></i> WhatsApp Pulsante</button>
                        <button type="button" class="vit-filter-pill vit-preset-btn" data-preset="selo_confianca"><i class="bx bx-shield-quarter"></i> Selo de Confiança</button>
                        <button type="button" class="vit-filter-pill vit-preset-btn" data-preset="ga4"><i class="bx bx-bar-chart-alt-2"></i> Google Analytics GA4</button>
                        <button type="button" class="vit-filter-pill vit-preset-btn" data-preset="meta_pixel"><i class="bx bx-bullseye"></i> Meta Pixel</button>
                    </div>
                </div>

                <details class="vit-details">
                    <summary>
                        <span class="vit-label-row">
                            <i class="bx bxl-css3"></i> CSS Personalizado
                            <?php if (trim((string) ($cfg['custom_css'] ?? '')) !== '') : ?><span class="vit-cap-badge is-ok">Configurado</span><?php endif; ?>
                        </span>
                    </summary>
                    <div class="vit-details-body">
                        <div class="vit-field">
                            <textarea name="custom_css" class="vit-code-area" placeholder="/* Ex: .vit-card-title { font-size: 16px; } */"><?= htmlspecialchars($cfg['custom_css'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                    </div>
                </details>

                <details class="vit-details">
                    <summary>
                        <span class="vit-label-row">
                            <i class="bx bx-code"></i> Tags e Scripts no &lt;head&gt;
                            <?php if (trim((string) ($cfg['custom_head_html'] ?? '')) !== '') : ?><span class="vit-cap-badge is-ok">Configurado</span><?php endif; ?>
                        </span>
                    </summary>
                    <div class="vit-details-body">
                        <div class="vit-field">
                            <textarea name="custom_head_html" class="vit-code-area" placeholder="<!-- Meta Pixel, Google Analytics, Fontes... -->"><?= htmlspecialchars($cfg['custom_head_html'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                    </div>
                </details>

                <details class="vit-details">
                    <summary>
                        <span class="vit-label-row">
                            <i class="bx bxl-javascript"></i> JavaScript antes de &lt;/body&gt;
                            <?php if (trim((string) ($cfg['custom_body_js'] ?? '')) !== '') : ?><span class="vit-cap-badge is-ok">Configurado</span><?php endif; ?>
                        </span>
                    </summary>
                    <div class="vit-details-body">
                        <div class="vit-field">
                            <textarea name="custom_body_js" class="vit-code-area" placeholder="<script>/* Seu script personalizado */</script>"><?= htmlspecialchars($cfg['custom_body_js'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                    </div>
                </details>

                <details class="vit-details">
                    <summary>
                        <span class="vit-label-row">
                            <i class="bx bx-key"></i> Chave API remove.bg
                            <?php if (trim((string) ($cfg['removebg_api_key'] ?? '')) !== '') : ?><span class="vit-cap-badge is-ok">Ativa</span><?php endif; ?>
                        </span>
                    </summary>
                    <div class="vit-details-body">
                        <div class="vit-field">
                            <textarea name="removebg_api_key" rows="3" placeholder="Uma ou várias chaves, uma por linha, para rotação automática"><?= htmlspecialchars((string) ($cfg['removebg_api_key'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <?php if ($podeEditar) : ?>
                            <div class="vit-form-actions">
                                <button type="button" id="btnVitZerarCooldown" class="button btn btn-info">
                                    <span class="button__icon"><i class="bx bx-refresh"></i></span>
                                    <span class="button__text2">Zerar Cooldown</span>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </details>

                <?php
                $vitGoogleAtivo = trim((string) ($cfg['serper_api_key'] ?? '')) !== ''
                    || (trim((string) ($cfg['google_cse_api_key'] ?? '')) !== '' && trim((string) ($cfg['google_cse_cx'] ?? '')) !== '');
                ?>
                <details class="vit-details">
                    <summary>
                        <span class="vit-label-row">
                            <i class="bx bx-search-alt"></i> Busca Google Imagens
                            <?php if ($vitGoogleAtivo) : ?><span class="vit-cap-badge is-ok">Ativa</span><?php endif; ?>
                        </span>
                    </summary>
                    <div class="vit-details-body">
                        <div class="vit-field">
                            <label>Chave API Serper.dev</label>
                            <textarea name="serper_api_key" rows="2" placeholder="Uma chave por linha"><?= htmlspecialchars((string) ($cfg['serper_api_key'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <div class="vit-field" style="margin-top:10px;">
                            <label>Google Custom Search — API Key</label>
                            <textarea name="google_cse_api_key" rows="2" placeholder="Uma chave por linha"><?= htmlspecialchars((string) ($cfg['google_cse_api_key'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <div class="vit-field" style="margin-top:10px; max-width:420px;">
                            <label>Google Custom Search — ID CX</label>
                            <input type="text" name="google_cse_cx" placeholder="Ex: a1b2c3d4e5f6g7h8i" value="<?= htmlspecialchars((string) ($cfg['google_cse_cx'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                </details>

                <?php if ($podeEditar) : ?>
                    <div class="vit-form-actions">
                        <button type="submit" class="button btn btn-success">
                            <span class="button__icon"><i class="bx bx-save"></i></span>
                            <span class="button__text2">Salvar Código</span>
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<div id="vitHelpPopover" role="tooltip"></div>

<?php $this->load->view('vitrine/partials/estudio_midia_modal', ['vit_removebg_ativo' => trim((string) ($cfg['removebg_api_key'] ?? '')) !== '']); ?>

<!-- Modal: Criar / Editar Página Personalizada (Zero-Scroll + Templates + Live Preview) -->
<div id="vitPageModal" class="modal hide fade vit-modal mapos-modal-zeroscroll<?= $isDarkVit ? ' is-dark' : '' ?>" tabindex="-1" role="dialog" aria-labelledby="vitPageModalTitle" aria-hidden="true">
    <div class="modal-header">
        <h5><i class="bx bx-file"></i> <span id="vitPageModalTitle">Nova Página da Vitrine</span></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">×</button>
    </div>
    <div class="modal-body">
        <div class="vit-page-meta-scroll">
            <input type="hidden" id="vitPgId" value="0">
            <input type="hidden" id="vitPgTemplateChave" value="personalizado">

            <div style="font-size:12px; font-weight:700; margin-bottom:6px; opacity:.85;">Escolha um modelo pronto ou comece em branco</div>
            <div class="vit-tpl-strip">
                <?php foreach ($pageTemplates as $tk => $tpl) : ?>
                    <button type="button" class="vit-tpl-card" data-tpl="<?= htmlspecialchars($tk, ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($tpl['descricao'], ENT_QUOTES, 'UTF-8') ?>">
                        <i class="bx <?= htmlspecialchars($tpl['icone'], ENT_QUOTES, 'UTF-8') ?>"></i>
                        <span><?= htmlspecialchars($tpl['nome'], ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="vit-form-grid-3">
                <div class="vit-field">
                    <label>Título</label>
                    <input type="text" id="vitPgTitulo" maxlength="160" placeholder="Ex: Quem Somos">
                </div>
                <div class="vit-field">
                    <label>Endereço da Página</label>
                    <input type="text" id="vitPgSlug" maxlength="120" placeholder="quem-somos">
                </div>
                <div class="vit-field">
                    <label>Resumo SEO</label>
                    <input type="text" id="vitPgResumo" maxlength="255" placeholder="Descrição curta para prévia">
                </div>
                <div class="vit-field">
                    <label>Layout</label>
                    <select id="vitPgLayoutModo">
                        <option value="container">Com margens</option>
                        <option value="full">Largura total</option>
                    </select>
                </div>
                <div class="vit-field">
                    <label>Status</label>
                    <select id="vitPgAtivo">
                        <option value="1">Publicada</option>
                        <option value="0">Rascunho</option>
                    </select>
                </div>
                <div class="vit-field">
                    <label>Ordem</label>
                    <input type="number" id="vitPgOrdem" value="0" min="0" max="999">
                </div>
            </div>

            <div class="vit-switch-item" id="vitPgAddMenuWrap" style="margin-bottom:8px; max-width:340px;">
                <div class="vit-switch-label-group">
                    <label class="vit-switch-text" for="vitPgAddMenu">Adicionar ao menu principal</label>
                </div>
                <label class="vit-toggle-switch" for="vitPgAddMenu">
                    <input type="checkbox" id="vitPgAddMenu" checked>
                    <span class="vit-toggle-slider"></span>
                </label>
            </div>

            <details class="vit-details" style="margin-bottom:8px; max-width:100%;">
                <summary><span class="vit-label-row"><i class="bx bx-search-alt"></i> SEO e Compartilhamento</span></summary>
                <div class="vit-details-body">
                    <div class="vit-form-grid-2" style="margin-bottom:8px;">
                        <div class="vit-field">
                            <label>Título SEO</label>
                            <input type="text" id="vitPgMetaTitle" maxlength="180" placeholder="Título exibido no Google e WhatsApp">
                        </div>
                        <div class="vit-field">
                            <label>Imagem de Prévia URL</label>
                            <input type="text" id="vitPgOgImage" maxlength="255" placeholder="https://... ou /assets/...">
                        </div>
                    </div>
                    <div class="vit-field">
                        <label>Descrição SEO</label>
                        <input type="text" id="vitPgMetaDesc" maxlength="300" placeholder="Resumo exibido nos resultados de busca e redes sociais">
                    </div>
                </div>
            </details>
        </div>

        <div class="vit-pills-track" id="vitPageEditorTabs" style="margin-bottom:8px; padding-bottom:6px; flex-shrink:0;">
            <button type="button" class="vit-pill-tab is-active" data-editor-tab="codigo"><i class="bx bx-code-alt"></i> Código</button>
            <button type="button" class="vit-pill-tab" data-editor-tab="preview"><i class="bx bx-show"></i> Pré-visualização</button>
        </div>

        <div class="vit-page-editor-area">
            <div class="vit-page-pane is-active" data-editor-pane="codigo">
                <div class="vit-code-toolbar">
                    <span class="vit-code-hint"><i class="bx bx-file-blank"></i> Arquivo único com HTML, &lt;style&gt; e &lt;script&gt;</span>
                    <div class="vit-code-tools">
                        <button type="button" class="vit-code-tool-btn" id="vitBtnInsertStyle"><i class="bx bxl-css3"></i> + &lt;style&gt;</button>
                        <button type="button" class="vit-code-tool-btn" id="vitBtnInsertScript"><i class="bx bxl-javascript"></i> + &lt;script&gt;</button>
                        <button type="button" class="vit-code-tool-btn is-danger" id="vitBtnClearCode"><i class="bx bx-eraser"></i> Limpar</button>
                    </div>
                </div>
                <div class="vit-field" style="flex:1 1 0; min-height:0;">
                    <textarea id="vitPgCodigo" class="vit-code-area" spellcheck="false" placeholder="<style>&#10;  /* Estilos da página */&#10;</style>&#10;&#10;<section>...</section>&#10;&#10;<script>&#10;  // JavaScript opcional&#10;</script>"></textarea>
                </div>
            </div>
            <div class="vit-page-pane" data-editor-pane="preview">
                <div class="vit-preview-toolbar">
                    <select id="vitPreviewTplSwitch" class="vit-preview-tpl-select" aria-label="Visualizar modelo">
                        <?php foreach ($pageTemplates as $tk => $tpl) : ?>
                            <option value="<?= htmlspecialchars($tk, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tpl['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div style="display:flex; gap:6px;">
                        <button type="button" class="vit-filter-pill vit-preview-size-btn is-active" data-size="desktop"><i class="bx bx-desktop"></i> Desktop</button>
                        <button type="button" class="vit-filter-pill vit-preview-size-btn" data-size="mobile"><i class="bx bx-mobile-alt"></i> Mobile</button>
                    </div>
                </div>
                <div class="vit-preview-frame-wrap">
                    <iframe id="vitPagePreviewFrame" sandbox="allow-scripts allow-same-origin allow-popups allow-forms" title="Pré-visualização da Página"></iframe>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn btn-warning" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Cancelar</span>
        </button>
        <button type="button" class="button btn btn-success" id="vitBtnSalvarPagina">
            <span class="button__icon"><i class="bx bx-save"></i></span>
            <span class="button__text2">Salvar Página</span>
        </button>
    </div>
</div>

<!-- Modal: Criar / Editar Item de Menu -->
<div id="vitMenuModal" class="modal hide fade vit-modal<?= $isDarkVit ? ' is-dark' : '' ?>" tabindex="-1" role="dialog" aria-labelledby="vitMenuModalTitle" aria-hidden="true">
    <div class="modal-header">
        <h5><i class="bx bx-menu"></i> <span id="vitMenuModalTitle">Novo Item de Menu</span></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">×</button>
    </div>
    <div class="modal-body">
        <input type="hidden" id="vitMenuId" value="0">
        <div class="vit-form-grid-2">
            <div class="vit-field">
                <label>Título</label>
                <input type="text" id="vitMenuTitulo" maxlength="80" placeholder="Ex: Quem Somos">
            </div>
            <div class="vit-field">
                <label>Local de Exibição</label>
                <select id="vitMenuLocal">
                    <option value="header">Topo</option>
                    <option value="footer">Rodapé</option>
                    <option value="ambos">Topo e Rodapé</option>
                </select>
            </div>
            <div class="vit-field">
                <label>Tipo de Destino</label>
                <select id="vitMenuTipo">
                    <option value="inicio">Página Inicial</option>
                    <option value="pagina">Página personalizada</option>
                    <option value="catalogo">Catálogo de Produtos</option>
                    <option value="servicos">Serviços</option>
                    <option value="contato">Contato</option>
                    <option value="categoria">Categoria</option>
                    <option value="url">Link externo ou URL</option>
                </select>
            </div>
            <div class="vit-field">
                <label>Ordem</label>
                <input type="number" id="vitMenuOrdem" value="0" min="0" max="999">
            </div>
        </div>

        <div class="vit-field" id="vitMenuPaginaWrap" style="margin-bottom:12px;">
            <label>Página</label>
            <select id="vitMenuPaginaId">
                <?php foreach ($paginas as $pgOpt) : ?>
                    <option value="<?= (int) $pgOpt['id'] ?>"><?= htmlspecialchars($pgOpt['titulo'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="vit-field" id="vitMenuCategoriaWrap" style="margin-bottom:12px; display:none;">
            <label>Categoria</label>
            <select id="vitMenuCategoria">
                <option value="">Selecione...</option>
                <?php foreach ($vit_categorias as $catOpt) : ?>
                    <option value="<?= htmlspecialchars($catOpt, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($catOpt, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="vit-field" id="vitMenuUrlWrap" style="margin-bottom:12px; display:none;">
            <label>URL de Destino</label>
            <input type="text" id="vitMenuDestinoUrl" placeholder="https://... ou /loja/...">
        </div>

        <div class="vit-field" style="margin-bottom:12px;">
            <label>Ícone Boxicons</label>
            <input type="text" id="vitMenuIcone" placeholder="Ex: bx-file, bx-star, bx-store" style="max-width:260px;">
            <div class="vit-icon-picker" id="vitIconPicker" role="group" aria-label="Selecionar ícone">
                <?php
                $iconesMenu = [
                    '' => 'Sem ícone',
                    'bx-home-alt' => 'Início',
                    'bx-store' => 'Loja',
                    'bx-package' => 'Produto',
                    'bx-wrench' => 'Serviço',
                    'bx-file' => 'Página',
                    'bx-phone' => 'Contato',
                    'bx-help-circle' => 'Ajuda',
                    'bx-shield-quarter' => 'Garantia',
                    'bx-star' => 'Destaque',
                    'bx-bolt-circle' => 'Oferta',
                    'bx-rocket' => 'Lançamento',
                    'bx-purchase-tag-alt' => 'Preço',
                    'bx-gift' => 'Promoção',
                    'bx-map' => 'Local',
                    'bx-info-circle' => 'Info',
                    'bx-message-rounded-dots' => 'Chat',
                    'bx-credit-card' => 'Pagamento',
                    'bx-globe' => 'Site',
                    'bx-link-external' => 'Link',
                    'bx-award' => 'Qualidade',
                ];
                foreach ($iconesMenu as $icClass => $icTitle) :
                ?>
                    <button type="button" class="vit-icon-pick-btn" data-icon="<?= htmlspecialchars($icClass, ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($icTitle, ENT_QUOTES, 'UTF-8') ?>">
                        <?php if ($icClass === '') : ?>
                            <i class="bx bx-block"></i>
                        <?php else : ?>
                            <i class="bx <?= htmlspecialchars($icClass, ENT_QUOTES, 'UTF-8') ?>"></i>
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="vit-switches-grid" style="margin-bottom:0;">
            <div class="vit-switch-item">
                <div class="vit-switch-label-group">
                    <label class="vit-switch-text" for="vitMenuAtivo">Item ativo</label>
                </div>
                <label class="vit-toggle-switch" for="vitMenuAtivo">
                    <input type="checkbox" id="vitMenuAtivo" checked>
                    <span class="vit-toggle-slider"></span>
                </label>
            </div>
            <div class="vit-switch-item">
                <div class="vit-switch-label-group">
                    <label class="vit-switch-text" for="vitMenuNovaAba">Abrir em nova aba</label>
                </div>
                <label class="vit-toggle-switch" for="vitMenuNovaAba">
                    <input type="checkbox" id="vitMenuNovaAba">
                    <span class="vit-toggle-slider"></span>
                </label>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn btn-warning" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Cancelar</span>
        </button>
        <button type="button" class="button btn btn-success" id="vitBtnSalvarMenu">
            <span class="button__icon"><i class="bx bx-save"></i></span>
            <span class="button__text2">Salvar Item</span>
        </button>
    </div>
</div>

<!-- MODAL: EDITOR DE BLOCO DA HOME -->
<div id="vitBlockModal" class="modal hide fade vit-modal mapos-modal-zeroscroll<?= $isDarkVit ? ' is-dark' : '' ?>" tabindex="-1" role="dialog" aria-labelledby="vitBlockModalTitle" aria-hidden="true">
    <div class="modal-header">
        <h5><i class="bx bx-layout"></i> <span id="vitBlockModalTitle">Novo Bloco</span></h5>
        <button type="button" class="vit-modal-close-btn" data-dismiss="modal" aria-label="Fechar"><i class="bx bx-x"></i></button>
    </div>
    <div class="modal-body">
        <div class="mapos-modal-scroll-area vit-block-modal-scroll">
            <input type="hidden" id="vitBlkId" value="0">
            <input type="hidden" id="vitBlkTipo" value="banner_promo">

            <div id="vitBlkTipoPickerWrap" class="vit-field" style="margin-bottom:14px;">
                <label>Tipo de Bloco</label>
                <div class="vit-blk-type-grid" id="vitBlkTypeGrid">
                    <?php foreach (['banner_promo', 'galeria', 'mapa', 'instagram', 'html'] as $tk) :
                        if (! isset($tiposBlocos[$tk])) {
                            continue;
                        }
                        $tm = $tiposBlocos[$tk];
                    ?>
                        <button type="button" class="vit-blk-type-card" data-tipo="<?= htmlspecialchars($tk, ENT_QUOTES, 'UTF-8') ?>">
                            <span class="vit-blk-type-ic" style="--blk-color: <?= htmlspecialchars($tm['color'], ENT_QUOTES, 'UTF-8') ?>;">
                                <i class="bx <?= htmlspecialchars($tm['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                            </span>
                            <span class="vit-blk-type-txt">
                                <strong><?= htmlspecialchars($tm['label'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <small><?= htmlspecialchars($tm['descricao'], ENT_QUOTES, 'UTF-8') ?></small>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div id="vitBlkSelectedTypeBadge" class="vit-blk-selected-badge" style="display:none;"></div>

            <div class="vit-form-grid-2">
                <div class="vit-field">
                    <label for="vitBlkTitulo">Título da Seção</label>
                    <input type="text" id="vitBlkTitulo" maxlength="160" placeholder="Ex: Ofertas da Semana">
                </div>
                <div class="vit-field">
                    <label for="vitBlkSubtitulo">Subtítulo</label>
                    <input type="text" id="vitBlkSubtitulo" maxlength="255" placeholder="Opcional">
                </div>
            </div>

            <div class="vit-switch-item" style="margin-bottom:14px;">
                <div class="vit-switch-label-group">
                    <label class="vit-switch-text" for="vitBlkAtivo">Exibir este bloco na página inicial</label>
                </div>
                <label class="vit-toggle-switch" for="vitBlkAtivo">
                    <input type="checkbox" id="vitBlkAtivo" checked>
                    <span class="vit-toggle-slider"></span>
                </label>
            </div>

            <!-- Campos: Banners Principais -->
            <div class="vit-blk-fields-group" data-block-fields="banners" style="display:none;">
                <div class="vit-blk-info-box">
                    <i class="bx bx-info-circle"></i>
                    <span>As imagens e textos dos banners são gerenciados na aba <strong>Aparência e Regras</strong>.</span>
                </div>
                <div class="vit-field" style="max-width:240px;">
                    <label for="vitBlkBannerAutoplay">Troca automática do carrossel</label>
                    <select id="vitBlkBannerAutoplay">
                        <option value="0">Manual</option>
                        <option value="4">A cada 4 segundos</option>
                        <option value="6" selected>A cada 6 segundos</option>
                        <option value="8">A cada 8 segundos</option>
                        <option value="12">A cada 12 segundos</option>
                    </select>
                </div>
            </div>

            <!-- Campos: Catálogo / Serviços -->
            <div class="vit-blk-fields-group" data-block-fields="catalogo" style="display:none;">
                <div class="vit-blk-info-box">
                    <i class="bx bx-store-alt"></i>
                    <span>Configure como os produtos aparecem na página inicial. A página completa continua acessível em <strong>Ver todos</strong>.</span>
                </div>
                <div class="vit-form-grid-2">
                    <div class="vit-field">
                        <label for="vitBlkCatLayout">Modo de exibição</label>
                        <select id="vitBlkCatLayout">
                            <option value="grid">Grade paginada</option>
                            <option value="carousel">Carrossel horizontal</option>
                        </select>
                    </div>
                    <div class="vit-field">
                        <label for="vitBlkCatLimite">Itens na página inicial</label>
                        <select id="vitBlkCatLimite">
                            <option value="0">Padrão da Vitrine</option>
                            <option value="4">4 produtos</option>
                            <option value="6">6 produtos</option>
                            <option value="8">8 produtos</option>
                            <option value="12">12 produtos</option>
                            <option value="16">16 produtos</option>
                            <option value="24">24 produtos</option>
                        </select>
                    </div>
                </div>
                <div class="vit-switches-grid" style="margin-bottom:0;">
                    <div class="vit-switch-item">
                        <div class="vit-switch-label-group">
                            <label class="vit-switch-text" for="vitBlkCatEnquadrado">Enquadrar em bloco</label>
                        </div>
                        <label class="vit-toggle-switch" for="vitBlkCatEnquadrado">
                            <input type="checkbox" id="vitBlkCatEnquadrado" checked>
                            <span class="vit-toggle-slider"></span>
                        </label>
                    </div>
                    <div class="vit-switch-item">
                        <div class="vit-switch-label-group">
                            <label class="vit-switch-text" for="vitBlkCatPaginacao">Exibir paginação curta</label>
                        </div>
                        <label class="vit-toggle-switch" for="vitBlkCatPaginacao">
                            <input type="checkbox" id="vitBlkCatPaginacao" checked>
                            <span class="vit-toggle-slider"></span>
                        </label>
                    </div>
                    <div class="vit-switch-item">
                        <div class="vit-switch-label-group">
                            <label class="vit-switch-text" for="vitBlkCatVerTodos">Exibir botão Ver todos</label>
                        </div>
                        <label class="vit-toggle-switch" for="vitBlkCatVerTodos">
                            <input type="checkbox" id="vitBlkCatVerTodos" checked>
                            <span class="vit-toggle-slider"></span>
                        </label>
                    </div>
                    <div class="vit-switch-item">
                        <div class="vit-switch-label-group">
                            <label class="vit-switch-text" for="vitBlkCatBusca">Exibir busca na inicial</label>
                        </div>
                        <label class="vit-toggle-switch" for="vitBlkCatBusca">
                            <input type="checkbox" id="vitBlkCatBusca" checked>
                            <span class="vit-toggle-slider"></span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="vit-blk-fields-group" data-block-fields="servicos" style="display:none;">
                <div class="vit-blk-info-box">
                    <i class="bx bx-wrench"></i>
                    <span>Exibe os serviços publicados na aba <strong>Serviços</strong>. Para ocultar completamente da loja, desligue a chave <strong>Mostrar serviços na vitrine</strong>.</span>
                </div>
                <div class="vit-form-grid-2">
                    <div class="vit-field">
                        <label for="vitBlkServLayout">Modo de exibição</label>
                        <select id="vitBlkServLayout">
                            <option value="grid">Grade paginada</option>
                            <option value="carousel">Carrossel horizontal</option>
                        </select>
                    </div>
                    <div class="vit-field">
                        <label for="vitBlkServLimite">Serviços na página inicial</label>
                        <select id="vitBlkServLimite">
                            <option value="4">4 serviços</option>
                            <option value="6">6 serviços</option>
                            <option value="8">8 serviços</option>
                            <option value="12">12 serviços</option>
                        </select>
                    </div>
                </div>
                <div class="vit-switches-grid" style="margin-bottom:0;">
                    <div class="vit-switch-item">
                        <div class="vit-switch-label-group">
                            <label class="vit-switch-text" for="vitBlkServEnquadrado">Enquadrar em bloco</label>
                        </div>
                        <label class="vit-toggle-switch" for="vitBlkServEnquadrado">
                            <input type="checkbox" id="vitBlkServEnquadrado" checked>
                            <span class="vit-toggle-slider"></span>
                        </label>
                    </div>
                    <div class="vit-switch-item">
                        <div class="vit-switch-label-group">
                            <label class="vit-switch-text" for="vitBlkServPaginacao">Exibir paginação curta</label>
                        </div>
                        <label class="vit-toggle-switch" for="vitBlkServPaginacao">
                            <input type="checkbox" id="vitBlkServPaginacao" checked>
                            <span class="vit-toggle-slider"></span>
                        </label>
                    </div>
                    <div class="vit-switch-item">
                        <div class="vit-switch-label-group">
                            <label class="vit-switch-text" for="vitBlkServVerTodos">Exibir botão Ver todos</label>
                        </div>
                        <label class="vit-toggle-switch" for="vitBlkServVerTodos">
                            <input type="checkbox" id="vitBlkServVerTodos" checked>
                            <span class="vit-toggle-slider"></span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Campos: Banner Promocional -->
            <div class="vit-blk-fields-group" data-block-fields="banner_promo" style="display:none;">
                <div class="vit-form-grid-2">
                    <div class="vit-field">
                        <label for="vitBlkPromoBtnTxt">Texto do Botão</label>
                        <input type="text" id="vitBlkPromoBtnTxt" maxlength="60" placeholder="Ex: Ver Ofertas">
                    </div>
                    <div class="vit-field">
                        <label for="vitBlkPromoBtnLink">Link do Botão</label>
                        <input type="text" id="vitBlkPromoBtnLink" maxlength="500" placeholder="#catalogo ou https://...">
                    </div>
                </div>
                <div class="vit-form-grid-2">
                    <div class="vit-field">
                        <label for="vitBlkPromoAlign">Alinhamento</label>
                        <select id="vitBlkPromoAlign">
                            <option value="left">Esquerda</option>
                            <option value="center">Centralizado</option>
                        </select>
                    </div>
                    <div class="vit-field">
                        <label for="vitBlkPromoHeight">Altura</label>
                        <select id="vitBlkPromoHeight">
                            <option value="compact">Compacto</option>
                            <option value="normal" selected>Normal</option>
                            <option value="tall">Destaque</option>
                        </select>
                    </div>
                </div>
                <div class="vit-colors-pair" style="margin-bottom:12px;">
                    <div class="vit-color-box">
                        <label for="vitBlkPromoCorIni">Cor Inicial</label>
                        <div class="vit-color-input-wrap">
                            <input type="color" id="vitBlkPromoCorIni" value="#0f172a">
                            <span class="vit-color-hex">#0F172A</span>
                        </div>
                    </div>
                    <div class="vit-color-box">
                        <label for="vitBlkPromoCorFim">Cor Final</label>
                        <div class="vit-color-input-wrap">
                            <input type="color" id="vitBlkPromoCorFim" value="#0f766e">
                            <span class="vit-color-hex">#0F766E</span>
                        </div>
                    </div>
                </div>
                <div class="vit-field">
                    <label for="vitBlkPromoImg">Imagem de Fundo</label>
                    <div class="vit-blk-img-picker-row">
                        <div class="vit-blk-img-thumb" id="vitBlkPromoImgThumb"><i class="bx bx-image"></i></div>
                        <input type="text" id="vitBlkPromoImg" placeholder="URL https:// ou envie pelo Estúdio">
                        <button type="button" class="vit-act-btn is-soft" id="vitBlkPromoPickImg"><i class="bx bx-image-add"></i> Estúdio</button>
                        <button type="button" class="vit-act-btn is-icon is-danger" id="vitBlkPromoClearImg" title="Remover imagem"><i class="bx bx-x"></i></button>
                    </div>
                </div>
                <div class="vit-blk-live-preview-wrap">
                    <div class="vit-blk-preview-head">
                        <span><i class="bx bx-show"></i> Prévia ao vivo</span>
                    </div>
                    <div id="vitBlkPromoPreview" class="vit-blk-promo-preview is-left is-normal"></div>
                </div>
            </div>

            <!-- Campos: Galeria de Fotos -->
            <div class="vit-blk-fields-group" data-block-fields="galeria" style="display:none;">
                <div class="vit-form-grid-2" style="align-items:end;">
                    <div class="vit-field">
                        <label for="vitBlkGaleriaLayout">Formato de Exibição</label>
                        <select id="vitBlkGaleriaLayout">
                            <option value="grid-3">Grade 3 colunas</option>
                            <option value="grid-4">Grade 4 colunas</option>
                            <option value="grid-2">Grade 2 colunas</option>
                            <option value="carousel">Carrossel arrastável</option>
                        </select>
                    </div>
                    <div class="vit-field" style="display:flex; justify-content:flex-end;">
                        <button type="button" class="vit-act-btn is-primary" id="vitBlkAddGaleriaItem">
                            <i class="bx bx-plus"></i> Adicionar Foto
                        </button>
                    </div>
                </div>
                <div id="vitBlkGaleriaItems" class="vit-blk-repeat-list"></div>
            </div>

            <!-- Campos: Mapa e Localização -->
            <div class="vit-blk-fields-group" data-block-fields="mapa" style="display:none;">
                <div class="vit-field">
                    <label for="vitBlkMapaEndereco">Endereço da Loja</label>
                    <input type="text" id="vitBlkMapaEndereco" maxlength="300" placeholder="Rua, número, bairro, cidade - UF">
                </div>
                <div class="vit-field">
                    <div class="vit-label-with-help">
                        <label for="vitBlkMapaUrl">Link do Google Maps ou URL Embed</label>
                        <button type="button" class="vit-help-btn" data-help="Você pode colar o link de compartilhar do Google Maps, o link src de um iframe embed ou deixar em branco para gerar automaticamente pelo endereço." aria-label="Ajuda link mapa">?</button>
                    </div>
                    <input type="text" id="vitBlkMapaUrl" maxlength="1000" placeholder="https://maps.google.com/...">
                </div>
                <div class="vit-form-grid-2">
                    <div class="vit-field">
                        <label for="vitBlkMapaHorario">Horário de Atendimento</label>
                        <input type="text" id="vitBlkMapaHorario" maxlength="200" placeholder="Seg a Sex: 08h às 18h">
                    </div>
                    <div class="vit-field">
                        <label for="vitBlkMapaAltura">Altura do Mapa</label>
                        <select id="vitBlkMapaAltura">
                            <option value="260">Compacto</option>
                            <option value="340" selected>Médio</option>
                            <option value="420">Grande</option>
                        </select>
                    </div>
                </div>
                <div class="vit-switches-grid" style="margin-bottom:0;">
                    <div class="vit-switch-item">
                        <div class="vit-switch-label-group">
                            <label class="vit-switch-text" for="vitBlkMapaCard">Mostrar cartão lateral</label>
                        </div>
                        <label class="vit-toggle-switch" for="vitBlkMapaCard">
                            <input type="checkbox" id="vitBlkMapaCard" checked>
                            <span class="vit-toggle-slider"></span>
                        </label>
                    </div>
                    <div class="vit-switch-item">
                        <div class="vit-switch-label-group">
                            <label class="vit-switch-text" for="vitBlkMapaWhats">Mostrar botão WhatsApp</label>
                        </div>
                        <label class="vit-toggle-switch" for="vitBlkMapaWhats" >
                            <input type="checkbox" id="vitBlkMapaWhats" checked>
                            <span class="vit-toggle-slider"></span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Campos: Postagens do Instagram -->
            <div class="vit-blk-fields-group" data-block-fields="instagram" style="display:none;">
                <div class="vit-form-grid-2">
                    <div class="vit-field">
                        <label for="vitBlkInstaHandle">Perfil @usuario</label>
                        <input type="text" id="vitBlkInstaHandle" maxlength="80" placeholder="@sualoja">
                    </div>
                    <div class="vit-field">
                        <label for="vitBlkInstaPerfilUrl">Link do Perfil</label>
                        <input type="text" id="vitBlkInstaPerfilUrl" maxlength="500" placeholder="https://instagram.com/sualoja">
                    </div>
                </div>
                <div class="vit-form-grid-2" style="align-items:end;">
                    <div class="vit-field">
                        <label for="vitBlkInstaLayout">Formato do Feed</label>
                        <select id="vitBlkInstaLayout">
                            <option value="grid-4">Grade 4 colunas</option>
                            <option value="grid-3">Grade 3 colunas</option>
                            <option value="carousel">Carrossel arrastável</option>
                        </select>
                    </div>
                    <div class="vit-field">
                        <label for="vitBlkInstaBtnTxt">Texto do Botão</label>
                        <input type="text" id="vitBlkInstaBtnTxt" maxlength="50" value="Seguir no Instagram">
                    </div>
                </div>
                <div class="vit-blk-repeat-head">
                    <strong>Postagens e Reels</strong>
                    <button type="button" class="vit-act-btn is-primary" id="vitBlkAddInstaPost">
                        <i class="bx bx-plus"></i> Adicionar Postagem
                    </button>
                </div>
                <div id="vitBlkInstaPosts" class="vit-blk-repeat-list"></div>
                <div class="vit-field" style="margin-top:12px;">
                    <label for="vitBlkInstaEmbed">Código Embed Oficial do Instagram</label>
                    <textarea id="vitBlkInstaEmbed" class="vit-code-area" style="min-height:84px;" placeholder="Opcional: cole aqui o código blockquote/script oficial fornecido pelo Instagram."></textarea>
                </div>
            </div>

            <!-- Campos: Código Personalizado (HTML/CSS/JS) -->
            <div class="vit-blk-fields-group" data-block-fields="html" style="display:none;">
                <div class="vit-field" style="max-width:240px;">
                    <label for="vitBlkHtmlLargura">Largura do Bloco</label>
                    <select id="vitBlkHtmlLargura">
                        <option value="container">Dentro do Container</option>
                        <option value="full">Largura Total</option>
                    </select>
                </div>
                <div class="vit-code-toolbar" style="margin-bottom:6px;">
                    <button type="button" class="vit-tb-btn" data-blk-insert="style"><i class="bx bxl-css3"></i> + &lt;style&gt;</button>
                    <button type="button" class="vit-tb-btn" data-blk-insert="script"><i class="bx bxl-javascript"></i> + &lt;script&gt;</button>
                    <button type="button" class="vit-tb-btn" data-blk-insert="clear"><i class="bx bx-eraser"></i> Limpar</button>
                </div>
                <textarea id="vitBlkHtmlCodigo" class="vit-code-area" style="min-height:180px;" placeholder="Cole ou escreva HTML, &lt;style&gt;...&lt;/style&gt; e &lt;script&gt;...&lt;/script&gt; aqui..."></textarea>
                <div class="vit-blk-live-preview-wrap">
                    <div class="vit-blk-preview-head">
                        <span><i class="bx bx-show"></i> Prévia ao vivo</span>
                        <button type="button" class="vit-tb-btn" id="vitBlkHtmlRefreshPreview"><i class="bx bx-refresh"></i> Atualizar prévia</button>
                    </div>
                    <iframe id="vitBlkHtmlPreviewFrame" class="vit-blk-html-preview" sandbox="allow-scripts allow-same-origin" title="Prévia do Bloco HTML"></iframe>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn btn-warning" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Cancelar</span>
        </button>
        <button type="button" class="button btn btn-success" id="vitBtnSalvarBloco">
            <span class="button__icon"><i class="bx bx-save"></i></span>
            <span class="button__text2">Salvar Bloco</span>
        </button>
    </div>
</div>

<script>
window.VitrineAdminCfg = {
    adminUrl: <?= json_encode(site_url('vitrine_admin')) ?>,
    corPrimaria: <?= json_encode((string) ($cfg['cor_primaria'] ?? '#0f766e')) ?>,
    corSecundaria: <?= json_encode((string) ($cfg['cor_secundaria'] ?? '#0f172a')) ?>,
    temaVitrine: <?= json_encode((string) ($cfg['tema_vitrine'] ?? 'light')) ?>,
    produtosPorPagina: <?= (int) ($cfg['produtos_por_pagina'] ?? 12) ?>,
    enderecoPadrao: <?= json_encode((string) ($cfg['endereco_custom'] ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    mapsPadrao: <?= json_encode((string) ($cfg['maps_url'] ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    horarioPadrao: <?= json_encode((string) ($cfg['horario_atendimento'] ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    instagramPadrao: <?= json_encode((string) ($cfg['instagram_url'] ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    tiposBlocos: <?= json_encode($tiposBlocos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    pageTemplates: <?= json_encode($pageTemplates, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
};
</script>
<script src="<?= base_url('assets/js/vitrine-admin.js?v=' . $jsAdminVer) ?>"></script>
