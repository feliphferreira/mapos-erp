<?php
$dashPerms = $dashboard_perms ?? [];
$dashPrefs = is_array($dashboard_prefs ?? null) ? $dashboard_prefs : [];
$dashOrder = is_array($dashboard_order ?? null) ? $dashboard_order : [];
$dashEnabled = is_array($dashboard_enabled ?? null) ? $dashboard_enabled : [];
$dashCatalogMap = is_array($dashboard_catalog_map ?? null) ? $dashboard_catalog_map : [];
$dashShortcutsCat = is_array($dashboard_shortcuts_catalog ?? null) ? $dashboard_shortcuts_catalog : Mapos_model::getDashboardShortcutsCatalog();
$dashShortcutsMap = [];
foreach ($dashShortcutsCat as $scItem) {
    $dashShortcutsMap[$scItem['id']] = $scItem;
}
$dashShortcutsOrder = is_array($dashPrefs['shortcuts_order'] ?? null) ? $dashPrefs['shortcuts_order'] : array_keys($dashShortcutsMap);
$dashShortcutsEnabled = is_array($dashPrefs['shortcuts_enabled'] ?? null) ? $dashPrefs['shortcuts_enabled'] : array_fill_keys(array_keys($dashShortcutsMap), true);

$dashKpisCat = is_array($dashboard_kpis_catalog ?? null) ? $dashboard_kpis_catalog : Mapos_model::getDashboardKpisCatalog();
$dashKpisMap = [];
foreach ($dashKpisCat as $kItem) {
    $dashKpisMap[$kItem['id']] = $kItem;
}
$dashKpisOrder = is_array($dashPrefs['kpis_order'] ?? null) ? $dashPrefs['kpis_order'] : array_keys($dashKpisMap);
$dashKpisEnabled = is_array($dashPrefs['kpis_enabled'] ?? null) ? $dashPrefs['kpis_enabled'] : array_fill_keys(array_keys($dashKpisMap), true);

$dashOsTabsCat = is_array($dashboard_os_tabs_catalog ?? null) ? $dashboard_os_tabs_catalog : Mapos_model::getDashboardOsTabsCatalog();
$dashOsTabsOrder = is_array($dashPrefs['os_tabs_order'] ?? null) ? $dashPrefs['os_tabs_order'] : array_column($dashOsTabsCat, 'id');
$dashWp = is_array($dashPrefs['widget_prefs'] ?? null) ? $dashPrefs['widget_prefs'] : [];
$dashCollapsedList = is_array($dashWp['collapsed_widgets'] ?? null) ? $dashWp['collapsed_widgets'] : [];
$dashCollapsedSet = array_fill_keys(array_map('strval', $dashCollapsedList), true);
$dashAnoFiltro = (int) ($dashboard_ano_filtro ?? date('Y'));
$dashMesAtual = (int) date('n');
$dashAnoAtual = (int) date('Y');
$dashTheme = htmlspecialchars((string) ($configuration['app_theme'] ?? 'default'), ENT_QUOTES, 'UTF-8');
$defaultDarkCards = ($dashTheme === 'default') && (! array_key_exists('default_dark_cards', $dashWp) || ! empty($dashWp['default_dark_cards']));

$dashEsc = static function ($str): string {
    $s = html_entity_decode((string) $str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
};

$dashBrl = static function ($val): string {
    return 'R$ ' . number_format((float) $val, 2, ',', '.');
};

$dashDeltaHtml = static function ($pct, bool $invertColor = false, string $tooltipReal = '', string $tooltipOculto = ''): string {
    $tooltipAttr = '';
    if ($tooltipReal !== '') {
        $oculto = $tooltipOculto !== '' ? $tooltipOculto : $tooltipReal;
        $tooltipAttr = ' title="' . htmlspecialchars($tooltipReal, ENT_QUOTES, 'UTF-8') . '"'
            . ' data-tooltip-real="' . htmlspecialchars($tooltipReal, ENT_QUOTES, 'UTF-8') . '"'
            . ' data-tooltip-oculto="' . htmlspecialchars($oculto, ENT_QUOTES, 'UTF-8') . '"';
    }
    if ($pct === null) {
        return '<span class="dash-delta-badge is-flat"' . $tooltipAttr . '>novo</span>';
    }
    $p = (float) $pct;
    if (abs($p) < 0.05) {
        return '<span class="dash-delta-badge is-flat"' . $tooltipAttr . '>0%</span>';
    }
    $up = $p > 0;
    $good = $invertColor ? !$up : $up;
    $cls = $good ? 'is-up' : 'is-down';
    $icon = $up ? 'bx-trending-up' : 'bx-trending-down';
    $sinal = $up ? '+' : '';
    return '<span class="dash-delta-badge ' . $cls . '"' . $tooltipAttr . '><i class="bx ' . $icon . '"></i> ' . $sinal . number_format($p, 1, ',', '.') . '%</span>';
};

$dashStatusCor = static function ($statusNome): string {
    switch ((string) $statusNome) {
        case 'Aberto':
            return '#16a34a';
        case 'Em Andamento':
            return '#2563eb';
        case 'Orçamento':
            return '#b45309';
        case 'Negociação':
            return '#a16207';
        case 'Cancelado':
            return '#dc2626';
        case 'Finalizado':
            return '#334155';
        case 'Faturado':
            return '#7c3aed';
        case 'Aguardando Peças':
            return '#ea580c';
        case 'Aprovado':
            return '#0d9488';
        default:
            return '#64748b';
    }
};

$diasSemanaPt = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
$mesesPtLong = [1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'];
$mesesPtCurt = [1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'];
$hojeLabel = ($diasSemanaPt[(int) date('w')] ?? '') . ', ' . (int) date('j') . ' de ' . ($mesesPtLong[$dashMesAtual] ?? '') . ' de ' . $dashAnoAtual;

// Prepara dados do gráfico de O.S. quando ativo
$statusAtivosPainel = $configuration['os_status_list_array'] ?? MY_Controller::getTodosStatusSistema();
$osChartLabels = [];
$osChartQtds = [];
$osChartValores = [];
$osChartCores = [];
if (! empty($dashEnabled['os_grafico']) && ! empty($os) && is_array($os)) {
    foreach ($os as $estOs) {
        $stNome = (string) ($estOs->status ?: 'Sem status');
        if ($stNome !== 'Sem status' && ! in_array($stNome, $statusAtivosPainel, true)) {
            continue;
        }
        $osChartLabels[] = $stNome;
        $osChartQtds[] = (int) ($estOs->total ?? 0);
        $osChartValores[] = round((float) ($estOs->valor_total ?? 0), 2);
        $osChartCores[] = $dashStatusCor($stNome);
    }
}

// Prepara dados iniciais do Balanço Mensal (janela móvel de 12 meses até o mês atual)
$balancoInitData = (! empty($dashEnabled['balanco_mensal']) && is_array($dashboard_balanco ?? null)) ? $dashboard_balanco : null;

// Prepara abas de O.S. quando ativo
$osAbasPainel = [];
$abaAtivaId = '';
if (! empty($dashEnabled['os_status'])) {
    $temEmAnd = in_array('Em Andamento', $statusAtivosPainel, true);
    $temAguard = in_array('Aguardando Peças', $statusAtivosPainel, true);
    if ($temEmAnd || $temAguard) {
        $tituloAnd = ($temEmAnd && $temAguard) ? 'Andamento / Peças' : ($temEmAnd ? 'Em Andamento' : 'Aguardando Peças');
        $vazioAnd = ($temEmAnd && $temAguard) ? 'Nenhuma OS em andamento ou aguardando peças.' : ($temEmAnd ? 'Nenhuma OS em andamento.' : 'Nenhuma OS aguardando peças.');
        $osAbasPainel[] = ['id' => 'andamento', 'titulo' => $tituloAnd, 'vazio' => $vazioAnd, 'itens' => is_array($ordens_status ?? null) ? $ordens_status : []];
    }
    if (in_array('Aberto', $statusAtivosPainel, true)) {
        $osAbasPainel[] = ['id' => 'abertas', 'titulo' => 'Aberto', 'vazio' => 'Nenhuma OS em aberto.', 'itens' => is_array($ordens_abertas ?? null) ? $ordens_abertas : []];
    }
    if (in_array('Orçamento', $statusAtivosPainel, true)) {
        $osAbasPainel[] = ['id' => 'orcamentos', 'titulo' => 'Orçamento', 'vazio' => 'Nenhuma OS em orçamento.', 'itens' => is_array($ordens_orcamentos ?? null) ? $ordens_orcamentos : []];
    }
    if (in_array('Aprovado', $statusAtivosPainel, true)) {
        $osAbasPainel[] = ['id' => 'aprovadas', 'titulo' => 'Aprovado', 'vazio' => 'Nenhuma OS aprovada.', 'itens' => is_array($ordens_aprovadas ?? null) ? $ordens_aprovadas : []];
    }
    if (in_array('Finalizado', $statusAtivosPainel, true)) {
        $osAbasPainel[] = ['id' => 'finalizadas', 'titulo' => 'Finalizado', 'vazio' => 'Nenhuma OS finalizada.', 'itens' => is_array($ordens_finalizadas ?? null) ? $ordens_finalizadas : []];
    }
    if (! empty($osAbasPainel) && ! empty($dashOsTabsOrder)) {
        $posMap = array_flip($dashOsTabsOrder);
        usort($osAbasPainel, static function ($a, $b) use ($posMap) {
            $pa = $posMap[$a['id']] ?? 999;
            $pb = $posMap[$b['id']] ?? 999;
            return $pa <=> $pb;
        });
    }
    $abaAtivaId = ! empty($osAbasPainel) ? $osAbasPainel[0]['id'] : '';
    foreach ($osAbasPainel as $cand) {
        if (! empty($cand['itens'])) {
            $abaAtivaId = $cand['id'];
            break;
        }
    }
}

$totalAtivosCount = 0;
foreach ($dashEnabled as $enFlag) {
    if ($enFlag) {
        $totalAtivosCount++;
    }
}
?>
<link rel="stylesheet" href="<?= base_url('assets/css/dashboard-erp.css?v=' . (@filemtime(FCPATH . 'assets/css/dashboard-erp.css') ?: '1')); ?>" />
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js"></script>

<div class="dash-erp-root<?= $defaultDarkCards ? ' is-default-dark-cards' : ''; ?>" data-dash-theme="<?= $dashTheme; ?>">
    <!-- Topbar Limpa do Dashboard -->
    <div class="dash-topbar">
        <div class="dash-topbar-left">
            <h2 class="dash-title">Dashboard</h2>
            <span class="dash-subtitle"><?= htmlspecialchars($hojeLabel, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>

        <div class="dash-topbar-actions">
            <?php if (! empty($dashPerms['rFinanceiro'])) : ?>
                <button type="button" id="btnToggleValoresPainel" class="dash-tool-btn" aria-pressed="false" title="Ocultar ou mostrar valores financeiros">
                    <i class="bx bx-hide"></i>
                    <span class="js-toggle-label">Ocultar Valores</span>
                </button>
            <?php endif; ?>

            <button type="button" id="btnOpenDashConfig" class="dash-tool-btn" title="Ativar, desativar e reordenar cards, atalhos e pílulas">
                <i class="bx bx-slider-alt"></i>
                <span>Personalizar</span>
            </button>

            <?php if (! empty($dashPerms['vVenda'])) : ?>
                <a href="<?= site_url('pdv'); ?>" class="dash-tool-btn is-primary is-full-mobile" title="Abrir Frente de Caixa">
                    <i class="bx bx-store-alt"></i>
                    <span>Frente de Caixa</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php
    $dashGhCan = ! empty($github_can_update);
    $dashGhSt = ($dashGhCan && is_array($github_update_status ?? null)) ? $github_update_status : [];
    $dashGhHas = $dashGhCan && ! empty($dashGhSt['has_update']);
    $dashGhCh = (string) ($dashGhSt['release_channel'] ?? 'stable');
    $dashGhChLabel = (string) ($dashGhSt['release_channel_label'] ?? 'Estável');
    $dashGhTag = (string) ($dashGhSt['latest_tag'] ?? '');
    $dashGhCur = (string) ($dashGhSt['current_tag'] ?? ('v' . ltrim((string) $this->config->item('app_version'), 'vV')));
    $dashGhPub = (string) ($dashGhSt['published_label'] ?? '');
    $dashGhNotes = (string) ($dashGhSt['notes_short'] ?? '');
    ?>
    <?php if ($dashGhCan) : ?>
        <div id="dashGhUpdateBanner" class="dash-upd-banner<?= $dashGhHas ? ' is-visible' : ''; ?>" data-latest-tag="<?= htmlspecialchars($dashGhTag, ENT_QUOTES, 'UTF-8'); ?>" role="status">
            <div class="dash-upd-main">
                <span class="dash-upd-icon"><i class="bx bx-cloud-download"></i></span>
                <div class="dash-upd-copy">
                    <div class="dash-upd-title-row">
                        <strong class="dash-upd-title" id="dashGhUpdTitle">Nova atualização disponível: <?= htmlspecialchars($dashGhTag, ENT_QUOTES, 'UTF-8'); ?></strong>
                        <span id="dashGhUpdChannel" class="dash-upd-pill<?= $dashGhCh === 'beta' ? ' is-beta' : ($dashGhCh === 'canary' ? ' is-canary' : ''); ?>"<?= $dashGhCh === 'stable' ? ' style="display:none;"' : ''; ?>><?= htmlspecialchars($dashGhChLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="dash-upd-sub" id="dashGhUpdSub">
                        Versão instalada: <?= htmlspecialchars($dashGhCur, ENT_QUOTES, 'UTF-8'); ?><?= $dashGhPub !== '' ? (' • Publicada em ' . htmlspecialchars($dashGhPub, ENT_QUOTES, 'UTF-8')) : ''; ?>
                    </div>
                    <div class="dash-upd-notes" id="dashGhUpdNotes"<?= $dashGhNotes === '' ? ' style="display:none;"' : ''; ?>><?= htmlspecialchars($dashGhNotes, ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
            </div>
            <div class="dash-upd-actions">
                <a href="<?= site_url('mapos/configurar?tab=atualizacoes'); ?>" class="dash-tool-btn is-primary">
                    <i class="bx bx-sync"></i>
                    <span>Atualizar agora</span>
                </a>
                <button type="button" id="dashGhUpdLater" class="dash-tool-btn">
                    <i class="bx bx-time-five"></i>
                    <span>Lembrar depois</span>
                </button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Grade Configurável de Widgets -->
    <div class="dash-grid" id="dashGrid">
        <?php if ($totalAtivosCount === 0) : ?>
            <div class="dash-widget dash-col-full">
                <div class="dash-card">
                    <div class="dash-card-body">
                        <div class="dash-empty-box">
                            <i class="bx bx-slider-alt"></i>
                            <span>Todos os cards estão ocultos. Clique em <strong>Personalizar</strong> para ativar os widgets que deseja acompanhar.</span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($dashOrder as $wid) :
            if (empty($dashEnabled[$wid]) || ! isset($dashCatalogMap[$wid])) {
                continue;
            }
            $meta = $dashCatalogMap[$wid];
            $wClass = 'dash-col-half';
            if ($meta['width'] === 'full') {
                $wClass = 'dash-col-full';
            } elseif ($meta['width'] === 'wide') {
                $wClass = 'dash-col-wide';
            } elseif ($meta['width'] === 'side') {
                $wClass = 'dash-col-side';
            }
            $colCls = ! empty($dashCollapsedSet[$wid]) ? ' is-collapsed' : '';
            ?>

            <?php if ($wid === 'atalhos_rapidos') : ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="atalhos_rapidos" data-widget-title="Atalhos Rápidos">
                    <div class="dash-shortcuts-grid" id="dashShortcutsGrid">
                        <?php foreach ($dashShortcutsOrder as $scId) :
                            if (empty($dashShortcutsEnabled[$scId]) || ! isset($dashShortcutsMap[$scId])) {
                                continue;
                            }
                            $sc = $dashShortcutsMap[$scId];
                            if (! empty($sc['perm']) && empty($dashPerms[$sc['perm']])) {
                                continue;
                            }
                            ?>
                            <a href="<?= site_url($sc['url']); ?>" class="dash-shortcut" data-sc-id="<?= htmlspecialchars($sc['id'], ENT_QUOTES, 'UTF-8'); ?>" style="--sc-color:<?= htmlspecialchars($sc['color'], ENT_QUOTES, 'UTF-8'); ?>;--sc-bg:<?= htmlspecialchars($sc['bg'], ENT_QUOTES, 'UTF-8'); ?>;">
                                <span class="dash-shortcut-icon"><i class="bx <?= htmlspecialchars($sc['icone'], ENT_QUOTES, 'UTF-8'); ?>"></i></span>
                                <span class="dash-shortcut-meta">
                                    <span class="dash-shortcut-title"><?= htmlspecialchars($sc['titulo'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="dash-shortcut-key"><?= htmlspecialchars($sc['sub'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php elseif ($wid === 'kpis_mes' && ! empty($dashboard_kpis_mes)) :
                $kp = $dashboard_kpis_mes;
                $salVal = (float) ($kp['saldo']['valor'] ?? 0);
                $kpCompLabel = (string) ($kp['comparativo_label'] ?? 'vs mês anterior');
                $kpCompTooltip = (string) ($kp['comparativo_tooltip'] ?? '');
                $kpPerAtual = (string) ($kp['comparativo_periodo_atual'] ?? ($kp['periodo_label'] ?? 'Atual'));
                $kpPerAnt = (string) ($kp['comparativo_periodo_anterior'] ?? 'Anterior');
                $kpTooltipPorKpi = static function (array $kpiArr) use ($dashBrl, $kpPerAtual, $kpPerAnt): string {
                    $vAtu = $kpiArr['atual_comparado'] ?? ($kpiArr['valor'] ?? 0);
                    $vAnt = $kpiArr['anterior'] ?? 0;
                    return $kpPerAtual . ': ' . $dashBrl($vAtu) . ' · ' . $kpPerAnt . ': ' . $dashBrl($vAnt);
                };
                $kpQtdDocs = (int) ($kp['ticket_medio']['qtd_docs'] ?? 0);
                ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="kpis_mes" data-widget-title="KPIs Financeiros do Mês">
                    <div class="dash-kpi-head">
                        <span class="dash-kpi-head-title"><i class="bx bx-pulse"></i> Indicadores do Mês</span>
                        <div class="dash-kpi-head-right">
                            <span class="dash-kpi-comp-pill" id="kpiComparativoLabel" title="<?= htmlspecialchars($kpCompTooltip, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($kpCompLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                            <div class="dash-nav-group">
                                <button type="button" class="dash-nav-btn js-kpi-nav" data-delta="-1" aria-label="Mês anterior"><i class="bx bx-chevron-left"></i></button>
                                <span class="dash-nav-label" id="kpiPeriodoLabel"><?= htmlspecialchars($kp['periodo_label'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                                <button type="button" class="dash-nav-btn js-kpi-nav" data-delta="1" aria-label="Próximo mês"><i class="bx bx-chevron-right"></i></button>
                            </div>
                        </div>
                    </div>
                    <div class="mapos-scroll-hint-wrap dash-kpi-rail-wrap">
                        <div class="dash-kpi-grid" id="dashKpiGrid" data-mapos-scroll-hint="1" data-msh-cue="1" data-msh-distance="-18px">
                            <?php foreach ($dashKpisOrder as $kpiId) :
                                if (empty($dashKpisEnabled[$kpiId])) {
                                    continue;
                                }
                                if ($kpiId === 'receita') :
                                    $kpRecTaxa = (float) ($kp['receita']['taxas_maquininha'] ?? 0);
                                    $kpRecLiqPos = (float) ($kp['receita']['liquido_pos_taxa'] ?? ($kp['receita']['valor'] ?? 0));
                                    $kpRecMaqTxt = 'Líq. ' . $dashBrl($kpRecLiqPos) . ' · Taxa −' . $dashBrl($kpRecTaxa);
                                ?>
                                    <a href="<?= site_url('financeiro/lancamentos?periodo=mes&tipo=receita'); ?>" class="dash-kpi-card" data-kpi-id="receita">
                                        <div class="dash-kpi-top">
                                            <span class="dash-kpi-label">Receita do Mês</span>
                                            <span class="dash-kpi-icon is-rec"><i class="bx bx-trending-up"></i></span>
                                        </div>
                                        <div class="dash-kpi-value is-pos js-valor-sensivel" id="kpiRecVal" data-valor-real="<?= htmlspecialchars($dashBrl($kp['receita']['valor'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($kp['receita']['valor'] ?? 0); ?></div>
                                        <div class="dash-kpi-maq-sub js-valor-sensivel" id="kpiRecMaqSub" data-valor-real="<?= htmlspecialchars($kpRecMaqTxt, ENT_QUOTES, 'UTF-8'); ?>"<?= $kpRecTaxa > 0.004 ? '' : ' style="display:none;"'; ?>><?= htmlspecialchars($kpRecMaqTxt, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="dash-kpi-foot">
                                            <span id="kpiRecPeriod"><?= htmlspecialchars($kp['periodo_label'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                                            <span id="kpiRecDelta"><?= $dashDeltaHtml($kp['receita']['var_pct'] ?? null, false, $kpTooltipPorKpi((array) ($kp['receita'] ?? [])), $kpCompTooltip); ?></span>
                                        </div>
                                    </a>
                                <?php elseif ($kpiId === 'despesa') : ?>
                                    <a href="<?= site_url('financeiro/lancamentos?periodo=mes&tipo=despesa'); ?>" class="dash-kpi-card" data-kpi-id="despesa">
                                        <div class="dash-kpi-top">
                                            <span class="dash-kpi-label">Despesas do Mês</span>
                                            <span class="dash-kpi-icon is-des"><i class="bx bx-trending-down"></i></span>
                                        </div>
                                        <div class="dash-kpi-value js-valor-sensivel" id="kpiDesVal" data-valor-real="<?= htmlspecialchars($dashBrl($kp['despesa']['valor'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($kp['despesa']['valor'] ?? 0); ?></div>
                                        <div class="dash-kpi-foot">
                                            <span id="kpiDesPeriod"><?= htmlspecialchars($kpCompLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                            <span id="kpiDesDelta"><?= $dashDeltaHtml($kp['despesa']['var_pct'] ?? null, true, $kpTooltipPorKpi((array) ($kp['despesa'] ?? [])), $kpCompTooltip); ?></span>
                                        </div>
                                    </a>
                                <?php elseif ($kpiId === 'saldo') :
                                    $kpSalTaxa = (float) ($kp['saldo']['taxas_maquininha'] ?? 0);
                                    $kpSalLiqPos = (float) ($kp['saldo']['liquido_pos_taxa'] ?? $salVal);
                                    $kpSalMaqTxt = 'Pós-maquininha: ' . $dashBrl($kpSalLiqPos);
                                ?>
                                    <a href="<?= site_url('financeiro/lancamentos?periodo=mes'); ?>" class="dash-kpi-card" data-kpi-id="saldo">
                                        <div class="dash-kpi-top">
                                            <span class="dash-kpi-label">Resultado Líquido</span>
                                            <span class="dash-kpi-icon is-sal"><i class="bx bx-wallet"></i></span>
                                        </div>
                                        <div class="dash-kpi-value <?= $salVal < 0 ? 'is-neg' : 'is-pos'; ?> js-valor-sensivel" id="kpiSalVal" data-valor-real="<?= htmlspecialchars($dashBrl($salVal), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($salVal); ?></div>
                                        <div class="dash-kpi-maq-sub js-valor-sensivel" id="kpiSalMaqSub" data-valor-real="<?= htmlspecialchars($kpSalMaqTxt, ENT_QUOTES, 'UTF-8'); ?>"<?= $kpSalTaxa > 0.004 ? '' : ' style="display:none;"'; ?>><?= htmlspecialchars($kpSalMaqTxt, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="dash-kpi-foot">
                                            <span>Receitas - Despesas</span>
                                            <span id="kpiSalDelta"><?= $dashDeltaHtml($kp['saldo']['var_pct'] ?? null, false, $kpTooltipPorKpi((array) ($kp['saldo'] ?? [])), $kpCompTooltip); ?></span>
                                        </div>
                                    </a>
                                <?php elseif ($kpiId === 'ticket_medio') : ?>
                                    <a href="<?= site_url('vendas'); ?>" class="dash-kpi-card" data-kpi-id="ticket_medio">
                                        <div class="dash-kpi-top">
                                            <span class="dash-kpi-label">Ticket Médio</span>
                                            <span class="dash-kpi-icon is-tic"><i class="bx bx-receipt"></i></span>
                                        </div>
                                        <div class="dash-kpi-value js-valor-sensivel" id="kpiTicVal" data-valor-real="<?= htmlspecialchars($dashBrl($kp['ticket_medio']['valor'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($kp['ticket_medio']['valor'] ?? 0); ?></div>
                                        <div class="dash-kpi-foot">
                                            <span id="kpiTicDocs"><?= $kpQtdDocs; ?> <?= $kpQtdDocs === 1 ? 'venda/O.S.' : 'vendas/O.S.'; ?></span>
                                            <span id="kpiTicDelta"><?= $dashDeltaHtml($kp['ticket_medio']['var_pct'] ?? null, false, $kpTooltipPorKpi((array) ($kp['ticket_medio'] ?? [])), $kpCompTooltip); ?></span>
                                        </div>
                                    </a>
                                <?php endif;
                            endforeach; ?>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'agenda_fluxos') : ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="agenda_fluxos">
                    <div class="dash-card<?= $colCls; ?> dash-card-agenda af-painel-grid" data-af-theme="<?= $dashTheme; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon"><i class="bx bx-calendar-event"></i></span>
                                <div style="min-width:0;">
                                    <h5 class="dash-card-title">Agenda &amp; Fluxos</h5>
                                </div>
                            </div>
                        </div>
                        <div class="dash-card-body is-flush-agenda">
                            <?php
                            $this->load->view('agenda/partials/calendario_fluxo_widget', [
                                'af_context' => 'painel',
                            ]);
                            ?>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'estatisticas_sistema') :
                $cnt = $dashboard_contadores ?? [];
                ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="estatisticas_sistema">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon is-indigo"><i class="bx bx-layer"></i></span>
                                <h5 class="dash-card-title">Estatísticas do Sistema</h5>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <div class="dash-stat-grid">
                                <a href="<?= site_url('clientes/adicionar'); ?>" class="dash-stat-tile" title="Adicionar cliente">
                                    <i class="bx bxs-group" style="color:#4f46e5;"></i>
                                    <div style="min-width:0;">
                                        <div class="dash-stat-num"><?= (int) ($cnt['clientes'] ?? 0); ?></div>
                                        <div class="dash-stat-lbl">Clientes</div>
                                    </div>
                                </a>
                                <a href="<?= site_url('produtos/adicionar'); ?>" class="dash-stat-tile" title="Adicionar produto">
                                    <i class="bx bxs-package" style="color:#d97706;"></i>
                                    <div style="min-width:0;">
                                        <div class="dash-stat-num"><?= (int) ($cnt['produtos'] ?? 0); ?></div>
                                        <div class="dash-stat-lbl">Produtos</div>
                                    </div>
                                </a>
                                <a href="<?= site_url('servicos/adicionar'); ?>" class="dash-stat-tile" title="Adicionar serviço">
                                    <i class="bx bxs-stopwatch" style="color:#0d9488;"></i>
                                    <div style="min-width:0;">
                                        <div class="dash-stat-num"><?= (int) ($cnt['servicos'] ?? 0); ?></div>
                                        <div class="dash-stat-lbl">Serviços</div>
                                    </div>
                                </a>
                                <a href="<?= site_url('os/adicionar'); ?>" class="dash-stat-tile" title="Adicionar O.S.">
                                    <i class="bx bxs-spreadsheet" style="color:#e11d48;"></i>
                                    <div style="min-width:0;">
                                        <div class="dash-stat-num"><?= (int) ($cnt['os'] ?? 0); ?></div>
                                        <div class="dash-stat-lbl">Ordens</div>
                                    </div>
                                </a>
                                <a href="<?= site_url('garantias'); ?>" class="dash-stat-tile" title="Ver garantias">
                                    <i class="bx bxs-receipt" style="color:#0284c7;"></i>
                                    <div style="min-width:0;">
                                        <div class="dash-stat-num"><?= (int) ($cnt['garantias'] ?? 0); ?></div>
                                        <div class="dash-stat-lbl">Garantias</div>
                                    </div>
                                </a>
                                <a href="<?= site_url('vendas/adicionar'); ?>" class="dash-stat-tile" title="Adicionar venda">
                                    <i class="bx bxs-cart-alt" style="color:#15803d;"></i>
                                    <div style="min-width:0;">
                                        <div class="dash-stat-num"><?= (int) ($cnt['vendas'] ?? 0); ?></div>
                                        <div class="dash-stat-lbl">Vendas</div>
                                    </div>
                                </a>
                            </div>

                            <?php if (! empty($dashPerms['rFinanceiro']) && ! empty($financeiro_mes_dia)) :
                                $diaRec = 'VALOR_' . date('m') . '_REC';
                                $diaDes = 'VALOR_' . date('m') . '_DES';
                                $recDiaNum = (float) ($financeiro_mes_dia->receita_dia ?? ($financeiro_mes_dia->$diaRec ?? 0));
                                $desDiaNum = (float) ($financeiro_mes_dia->despesa_dia ?? ($financeiro_mes_dia->$diaDes ?? 0));
                                $saldoDiaNum = round($recDiaNum - $desDiaNum, 2);
                                ?>
                                <a href="<?= site_url('financeiro/lancamentos?periodo=hoje&vencimento_de=&vencimento_ate=&tipo=&status=&cliente=&origem=&avaria='); ?>" class="dash-dia-pill" id="painelDiaPill" title="Resumo financeiro de hoje">
                                    <span class="dash-dia-item is-rec">
                                        <span class="dash-dia-lbl"><i class="bx bx-up-arrow-circle"></i> Receitas</span>
                                        <span class="dash-dia-val is-rec js-valor-sensivel" data-valor-real="<?= htmlspecialchars($dashBrl($recDiaNum), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($recDiaNum); ?></span>
                                    </span>
                                    <span class="dash-dia-item is-des">
                                        <span class="dash-dia-lbl"><i class="bx bx-down-arrow-circle"></i> Despesas</span>
                                        <span class="dash-dia-val is-des js-valor-sensivel" data-valor-real="<?= htmlspecialchars($dashBrl($desDiaNum), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($desDiaNum); ?></span>
                                    </span>
                                    <span class="dash-dia-item <?= $saldoDiaNum < 0 ? 'is-neg' : 'is-pos'; ?>">
                                        <span class="dash-dia-lbl"><i class="bx bx-wallet"></i> Hoje</span>
                                        <span class="dash-dia-val <?= $saldoDiaNum < 0 ? 'is-neg' : 'is-pos'; ?> js-valor-sensivel" data-valor-real="<?= htmlspecialchars($dashBrl($saldoDiaNum), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($saldoDiaNum); ?></span>
                                    </span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'evolucao_faturamento' && ! empty($dashboard_evolucao)) :
                $evo = $dashboard_evolucao;
                ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="evolucao_faturamento">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon"><i class="bx bx-trending-up"></i></span>
                                <div style="min-width:0;">
                                    <h5 class="dash-card-title">Evolução de Faturamento</h5>
                                </div>
                            </div>
                            <div class="dash-card-controls">
                                <div class="dash-seg" role="group" aria-label="Agrupamento da evolução">
                                    <button type="button" class="dash-seg-btn js-evo-mode<?= ($evo['modo'] ?? 'mes') === 'mes' ? ' is-active' : ''; ?>" data-modo="mes">12 Meses</button>
                                    <button type="button" class="dash-seg-btn js-evo-mode<?= ($evo['modo'] ?? 'mes') === 'dias' ? ' is-active' : ''; ?>" data-modo="dias">30 Dias</button>
                                </div>
                                <div class="dash-nav-group">
                                    <button type="button" class="dash-nav-btn js-evo-nav" data-delta="-1" aria-label="Período anterior"><i class="bx bx-chevron-left"></i></button>
                                    <span class="dash-nav-label" id="evoPeriodoLabel"><?= htmlspecialchars($evo['periodo_label'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                                    <button type="button" class="dash-nav-btn js-evo-nav" data-delta="1" aria-label="Próximo período"<?= empty($evo['can_next']) ? ' disabled' : ''; ?>><i class="bx bx-chevron-right"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <div class="dash-mini-metrics">
                                <div class="dash-mini-metric">
                                    <div class="dash-mini-metric-lbl">Total Receita</div>
                                    <div class="dash-mini-metric-val js-valor-sensivel" id="evoTotalRec" data-valor-real="<?= htmlspecialchars($dashBrl($evo['total_receita'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($evo['total_receita'] ?? 0); ?></div>
                                </div>
                                <div class="dash-mini-metric">
                                    <div class="dash-mini-metric-lbl" id="evoMediaLabel"><?= htmlspecialchars($evo['media_label'] ?? 'Média', ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="dash-mini-metric-val js-valor-sensivel" id="evoMediaVal" data-valor-real="<?= htmlspecialchars($dashBrl($evo['media_valor'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($evo['media_valor'] ?? 0); ?></div>
                                </div>
                                <div class="dash-mini-metric">
                                    <div class="dash-mini-metric-lbl" id="evoMelhorLabel">Melhor • <?= htmlspecialchars($evo['melhor_label'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="dash-mini-metric-val js-valor-sensivel" id="evoMelhorVal" data-valor-real="<?= htmlspecialchars($dashBrl($evo['melhor_valor'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($evo['melhor_valor'] ?? 0); ?></div>
                                </div>
                            </div>
                            <?php
                            $evoZoomDias = max(2, min(30, (int) ($dashWp['evolucao_zoom_dias'] ?? 30)));
                            $evoHasRange = is_array($dashWp['evolucao_zoom_range'] ?? null);
                            $evoShowReset = $evoHasRange || $evoZoomDias < 30;
                            ?>
                            <div class="dash-evo-zoom-bar" id="evoZoomBar"<?= ($evo['modo'] ?? 'mes') === 'dias' ? '' : ' style="display:none;"'; ?>>
                                <div class="dash-evo-zoom-top">
                                    <div class="dash-evo-zoom-presets" role="group" aria-label="Atalhos de zoom diário">
                                        <button type="button" class="dash-evo-zoom-btn js-evo-zoom-preset<?= (! $evoHasRange && $evoZoomDias >= 30) ? ' is-active' : ''; ?>" data-days="30">30d</button>
                                        <button type="button" class="dash-evo-zoom-btn js-evo-zoom-preset<?= (! $evoHasRange && $evoZoomDias === 15) ? ' is-active' : ''; ?>" data-days="15">15d</button>
                                        <button type="button" class="dash-evo-zoom-btn js-evo-zoom-preset<?= (! $evoHasRange && $evoZoomDias === 7) ? ' is-active' : ''; ?>" data-days="7">7d</button>
                                        <button type="button" class="dash-evo-zoom-btn js-evo-zoom-step" data-step="-1" title="Afastar zoom" aria-label="Afastar zoom"><i class="bx bx-zoom-out"></i></button>
                                        <button type="button" class="dash-evo-zoom-btn js-evo-zoom-step" data-step="1" title="Aproximar zoom" aria-label="Aproximar zoom"><i class="bx bx-zoom-in"></i></button>
                                        <button type="button" class="dash-evo-zoom-btn js-evo-zoom-reset" id="evoZoomResetBtn"<?= $evoShowReset ? '' : ' style="display:none;"'; ?> title="Mostrar todos os 30 dias">Reset</button>
                                    </div>
                                    <span class="dash-evo-zoom-range-pill" id="evoZoomRangeText"></span>
                                </div>
                                <div class="dash-evo-zoom-slider-wrap" aria-label="Intervalo de dias visíveis">
                                    <div class="dash-evo-zoom-track">
                                        <div class="dash-evo-zoom-fill" id="evoZoomFill"></div>
                                    </div>
                                    <input type="range" id="evoZoomStart" class="dash-evo-range" min="0" max="29" value="0" aria-label="Dia inicial do zoom">
                                    <input type="range" id="evoZoomEnd" class="dash-evo-range" min="0" max="29" value="29" aria-label="Dia final do zoom">
                                </div>
                            </div>
                            <div class="dash-chart-box dash-chart-sensitive">
                                <canvas id="dashEvolucaoChart"></canvas>
                                <div class="dash-evo-brush-box" id="evoBrushOverlay"></div>
                                <div class="dash-chart-hidden-overlay">
                                    <span><i class="bx bx-hide"></i> Valores ocultos</span>
                                    <button type="button" class="dash-show-btn js-mostrar-valores-btn">Mostrar</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'top_produtos' && ! empty($dashboard_top_produtos)) :
                $tp = $dashboard_top_produtos;
                $tpTipo = ($tp['tipo'] ?? 'produtos') === 'servicos' ? 'servicos' : 'produtos';
                $tpCrit = ($tp['criterio'] ?? 'vendidos') === 'lucrativos' ? 'lucrativos' : 'vendidos';
                $tpPer = (string) ($tp['periodo'] ?? '30d');
                ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="top_produtos">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon is-amber"><i class="bx bx-trophy"></i></span>
                                <h5 class="dash-card-title" id="dashTopTitle"><?= $tpTipo === 'servicos' ? 'Top Serviços' : 'Top Produtos'; ?></h5>
                            </div>
                            <div class="dash-card-controls">
                                <div class="dash-seg" role="group" aria-label="Tipo de item">
                                    <button type="button" class="dash-seg-btn js-top-tipo<?= $tpTipo === 'produtos' ? ' is-active' : ''; ?>" data-tipo="produtos">Produtos</button>
                                    <button type="button" class="dash-seg-btn js-top-tipo<?= $tpTipo === 'servicos' ? ' is-active' : ''; ?>" data-tipo="servicos">Serviços</button>
                                </div>
                                <div class="dash-seg" role="group" aria-label="Critério do ranking">
                                    <button type="button" class="dash-seg-btn js-top-criterio<?= $tpCrit === 'vendidos' ? ' is-active' : ''; ?>" data-criterio="vendidos">Vendidos</button>
                                    <button type="button" class="dash-seg-btn js-top-criterio<?= $tpCrit === 'lucrativos' ? ' is-active' : ''; ?>" data-criterio="lucrativos">Lucrativos</button>
                                </div>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <div class="dash-pills-row">
                                <button type="button" class="dash-pill js-top-periodo<?= $tpPer === '7d' ? ' is-active' : ''; ?>" data-periodo="7d">7 dias</button>
                                <button type="button" class="dash-pill js-top-periodo<?= $tpPer === '30d' ? ' is-active' : ''; ?>" data-periodo="30d">30 dias</button>
                                <button type="button" class="dash-pill js-top-periodo<?= $tpPer === 'mes' ? ' is-active' : ''; ?>" data-periodo="mes">Este mês</button>
                                <button type="button" class="dash-pill js-top-periodo<?= $tpPer === 'ano' ? ' is-active' : ''; ?>" data-periodo="ano">Este ano</button>
                            </div>
                            <div id="dashTopProdutosBody"></div>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'central_pendencias') :
                $pendLista = is_array($dashboard_pendencias ?? null) ? $dashboard_pendencias : [];
                ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="central_pendencias">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon is-red"><i class="bx bx-bell"></i></span>
                                <h5 class="dash-card-title">Central de Pendências</h5>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <?php if (empty($pendLista)) : ?>
                                <div class="dash-empty-box">
                                    <i class="bx bx-check-circle"></i>
                                    <span>Nenhuma pendência monitorada para seu perfil.</span>
                                </div>
                            <?php else : ?>
                                <div class="dash-alerts-grid">
                                    <?php foreach ($pendLista as $al) :
                                        $sev = (string) ($al['severidade'] ?? 'ok');
                                        ?>
                                        <a href="<?= htmlspecialchars($al['url'], ENT_QUOTES, 'UTF-8'); ?>" class="dash-alert-tile is-<?= $sev; ?>">
                                            <span class="dash-alert-icon"><i class="bx <?= htmlspecialchars($al['icone'], ENT_QUOTES, 'UTF-8'); ?>"></i></span>
                                            <div class="dash-alert-meta">
                                                <div class="dash-alert-title"><?= htmlspecialchars($al['titulo'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                <div class="dash-alert-sub">
                                                    <?php if (($al['detalhe_tipo'] ?? '') === 'moeda' && (int) $al['qtd'] > 0) : ?>
                                                        <span class="js-valor-sensivel" data-valor-real="<?= htmlspecialchars($dashBrl($al['valor'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($al['valor'] ?? 0); ?></span>
                                                    <?php else : ?>
                                                        <?= htmlspecialchars($al['detalhe'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <span class="dash-alert-count"><?= (int) $al['qtd']; ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'formas_pagamento' && ! empty($dashboard_formas_pgto)) : ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="formas_pagamento">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon is-indigo"><i class="bx bx-credit-card"></i></span>
                                <h5 class="dash-card-title">Formas de Pagamento</h5>
                            </div>
                            <div class="dash-card-controls">
                                <div class="dash-nav-group">
                                    <button type="button" class="dash-nav-btn js-pay-nav" data-delta="-1" aria-label="Mês anterior"><i class="bx bx-chevron-left"></i></button>
                                    <span class="dash-nav-label" id="payPeriodoLabel"><?= htmlspecialchars(($mesesPtCurt[$dashMesAtual] ?? '') . '/' . $dashAnoAtual, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <button type="button" class="dash-nav-btn js-pay-nav" data-delta="1" aria-label="Próximo mês"><i class="bx bx-chevron-right"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <div id="dashFormasPgtoWrap"></div>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'balanco_mensal' && $balancoInitData !== null) : ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="balanco_mensal">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon is-green"><i class="bx bx-bar-chart-square"></i></span>
                                <h5 class="dash-card-title">Balanço Mensal</h5>
                            </div>
                            <div class="dash-card-controls">
                                <div class="dash-nav-group">
                                    <button type="button" class="dash-nav-btn js-bal-nav" data-delta="-1" aria-label="12 meses anteriores"><i class="bx bx-chevron-left"></i></button>
                                    <span class="dash-nav-label" id="balAnoLabel"><?= htmlspecialchars($balancoInitData['periodo_label'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                                    <button type="button" class="dash-nav-btn js-bal-nav" data-delta="1" aria-label="Próximos 12 meses"<?= empty($balancoInitData['can_next']) ? ' disabled' : ''; ?>><i class="bx bx-chevron-right"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <div class="dash-chart-box dash-chart-sensitive">
                                <canvas id="dashBalancoChart"></canvas>
                                <div class="dash-chart-hidden-overlay">
                                    <span><i class="bx bx-hide"></i> Valores ocultos</span>
                                    <button type="button" class="dash-show-btn js-mostrar-valores-btn">Mostrar</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'estatisticas_financeiras' && ! empty($dashboard_resumo_fin)) :
                $rf = $dashboard_resumo_fin;
                $recDen = max(0.01, (float) ($rf['receita_total'] ?? 0));
                $desDen = max(0.01, (float) ($rf['despesa_total'] ?? 0));
                ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="estatisticas_financeiras">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon is-green"><i class="bx bx-wallet"></i></span>
                                <h5 class="dash-card-title">Resumo Financeiro</h5>
                            </div>
                            <div class="dash-card-controls">
                                <div class="dash-seg" role="group" aria-label="Período do resumo financeiro">
                                    <button type="button" class="dash-seg-btn js-rf-periodo<?= ($rf['periodo'] ?? 'mes') === 'mes' ? ' is-active' : ''; ?>" data-periodo="mes">Mês</button>
                                    <button type="button" class="dash-seg-btn js-rf-periodo<?= ($rf['periodo'] ?? 'mes') === 'ano' ? ' is-active' : ''; ?>" data-periodo="ano">Ano</button>
                                    <button type="button" class="dash-seg-btn js-rf-periodo<?= ($rf['periodo'] ?? 'mes') === 'geral' ? ' is-active' : ''; ?>" data-periodo="geral">Geral</button>
                                </div>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <div class="dash-fin-summary">
                                <div class="dash-fin-group">
                                    <div class="dash-fin-group-head">
                                        <span style="color:var(--d-success);">Receitas</span>
                                        <span class="js-valor-sensivel" id="rfRecTotal" data-valor-real="<?= htmlspecialchars($dashBrl($rf['receita_total'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($rf['receita_total'] ?? 0); ?></span>
                                    </div>
                                    <div class="dash-fin-bar-row">
                                        <div class="dash-fin-bar-meta">
                                            <span>Recebido</span>
                                            <strong class="js-valor-sensivel" id="rfRecPaga" data-valor-real="<?= htmlspecialchars($dashBrl($rf['receita_paga'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($rf['receita_paga'] ?? 0); ?></strong>
                                        </div>
                                        <div class="dash-bar-track"><div class="dash-bar-fill is-profit" id="rfRecPagaBar" style="width:<?= min(100, ((float) ($rf['receita_paga'] ?? 0) / $recDen) * 100); ?>%"></div></div>
                                    </div>
                                    <div class="dash-fin-bar-row">
                                        <div class="dash-fin-bar-meta">
                                            <span>A receber</span>
                                            <strong class="js-valor-sensivel" id="rfRecPend" data-valor-real="<?= htmlspecialchars($dashBrl($rf['receita_pendente'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($rf['receita_pendente'] ?? 0); ?></strong>
                                        </div>
                                        <div class="dash-bar-track"><div class="dash-bar-fill is-amber" id="rfRecPendBar" style="width:<?= min(100, ((float) ($rf['receita_pendente'] ?? 0) / $recDen) * 100); ?>%"></div></div>
                                    </div>
                                </div>

                                <div class="dash-fin-group">
                                    <div class="dash-fin-group-head">
                                        <span style="color:var(--d-danger);">Despesas</span>
                                        <span class="js-valor-sensivel" id="rfDesTotal" data-valor-real="<?= htmlspecialchars($dashBrl($rf['despesa_total'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($rf['despesa_total'] ?? 0); ?></span>
                                    </div>
                                    <div class="dash-fin-bar-row">
                                        <div class="dash-fin-bar-meta">
                                            <span>Pago</span>
                                            <strong class="js-valor-sensivel" id="rfDesPaga" data-valor-real="<?= htmlspecialchars($dashBrl($rf['despesa_paga'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($rf['despesa_paga'] ?? 0); ?></strong>
                                        </div>
                                        <div class="dash-bar-track"><div class="dash-bar-fill is-danger" id="rfDesPagaBar" style="width:<?= min(100, ((float) ($rf['despesa_paga'] ?? 0) / $desDen) * 100); ?>%"></div></div>
                                    </div>
                                    <div class="dash-fin-bar-row">
                                        <div class="dash-fin-bar-meta">
                                            <span>A pagar</span>
                                            <strong class="js-valor-sensivel" id="rfDesPend" data-valor-real="<?= htmlspecialchars($dashBrl($rf['despesa_pendente'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($rf['despesa_pendente'] ?? 0); ?></strong>
                                        </div>
                                        <div class="dash-bar-track"><div class="dash-bar-fill is-amber" id="rfDesPendBar" style="width:<?= min(100, ((float) ($rf['despesa_pendente'] ?? 0) / $desDen) * 100); ?>%"></div></div>
                                    </div>
                                </div>

                                <div class="dash-fin-totals">
                                    <div class="dash-fin-total-box">
                                        <div class="dash-fin-total-lbl">Saldo Realizado</div>
                                        <div class="dash-fin-total-val <?= (float) ($rf['saldo_realizado'] ?? 0) < 0 ? 'is-neg' : 'is-pos'; ?> js-valor-sensivel" id="rfSaldoReal" data-valor-real="<?= htmlspecialchars($dashBrl($rf['saldo_realizado'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($rf['saldo_realizado'] ?? 0); ?></div>
                                    </div>
                                    <div class="dash-fin-total-box">
                                        <div class="dash-fin-total-lbl">Saldo Previsto</div>
                                        <div class="dash-fin-total-val <?= (float) ($rf['saldo_previsto'] ?? 0) < 0 ? 'is-neg' : 'is-pos'; ?> js-valor-sensivel" id="rfSaldoPrev" data-valor-real="<?= htmlspecialchars($dashBrl($rf['saldo_previsto'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($rf['saldo_previsto'] ?? 0); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'ranking_vendedores' && ! empty($dashboard_vendedores)) :
                $rv = $dashboard_vendedores;
                $rvItens = is_array($rv['itens'] ?? null) ? $rv['itens'] : [];
                ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="ranking_vendedores">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon is-amber"><i class="bx bx-medal"></i></span>
                                <h5 class="dash-card-title">Metas &amp; Vendedores</h5>
                            </div>
                            <div class="dash-card-controls">
                                <div class="dash-nav-group">
                                    <button type="button" class="dash-nav-btn js-vend-nav" data-delta="-1" aria-label="Mês anterior"><i class="bx bx-chevron-left"></i></button>
                                    <span class="dash-nav-label" id="vendPeriodoLabel"><?= htmlspecialchars(($mesesPtCurt[$dashMesAtual] ?? '') . '/' . $dashAnoAtual, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <button type="button" class="dash-nav-btn js-vend-nav" data-delta="1" aria-label="Próximo mês"><i class="bx bx-chevron-right"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <div id="dashVendedoresBody">
                                <?php if (empty($rvItens)) : ?>
                                    <div class="dash-empty-box">
                                        <i class="bx bx-medal"></i>
                                        <span>Sem vendas ou O.S. faturadas em <?= htmlspecialchars($rv['periodo_label'] ?? 'neste mês', ENT_QUOTES, 'UTF-8'); ?>.</span>
                                    </div>
                                <?php else : ?>
                                    <div class="dash-vend-list">
                                        <?php foreach ($rvItens as $v) :
                                            $partes = preg_split('/\s+/', trim((string) $v['nome'])) ?: ['?'];
                                            $inics = mb_strtoupper(mb_substr($partes[0], 0, 1) . (count($partes) > 1 ? mb_substr(end($partes), 0, 1) : mb_substr($partes[0], 1, 1)));
                                            $metaVal = (float) ($v['meta_valor'] ?? 0);
                                            $metaPct = min(100, max(0, (float) ($v['meta_pct'] ?? 0)));
                                            ?>
                                            <div class="dash-vend-row">
                                                <div class="dash-vend-top">
                                                    <div class="dash-vend-user">
                                                        <span class="dash-avatar"><?= htmlspecialchars($inics, ENT_QUOTES, 'UTF-8'); ?></span>
                                                        <div style="min-width:0;">
                                                            <div class="dash-vend-name" title="<?= $dashEsc($v['nome']); ?>"><?= $dashEsc($v['nome']); ?></div>
                                                            <div class="dash-vend-docs"><?= (int) $v['qtd_docs']; ?> documento(s)</div>
                                                        </div>
                                                    </div>
                                                    <div class="dash-vend-values">
                                                        <div class="dash-vend-fat js-valor-sensivel" data-valor-real="<?= htmlspecialchars($dashBrl($v['faturamento']), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($v['faturamento']); ?></div>
                                                        <div class="dash-vend-meta-txt">
                                                            <?php if ($metaVal > 0) : ?>
                                                                Meta <?= number_format((float) $v['meta_pct'], 0, ',', '.'); ?>%
                                                            <?php else : ?>
                                                                Lucro <span class="js-valor-sensivel" data-valor-real="<?= htmlspecialchars($dashBrl($v['lucro']), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($v['lucro']); ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php if ($metaVal > 0) : ?>
                                                    <div class="dash-bar-track"><div class="dash-bar-fill<?= $metaPct >= 100 ? ' is-profit' : ($metaPct < 45 ? ' is-amber' : ''); ?>" style="width:<?= $metaPct; ?>%"></div></div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'os_status') : ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="os_status">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon"><i class="bx bx-wrench"></i></span>
                                <h5 class="dash-card-title">Ordens de Serviço por Status</h5>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <?php if (empty($osAbasPainel)) : ?>
                                <div class="dash-empty-box"><i class="bx bx-wrench"></i><span>Nenhum status de O.S. ativo nas configurações.</span></div>
                            <?php else : ?>
                                <div class="mapos-scroll-hint-wrap dash-os-tabs-rail-wrap">
                                    <div class="painel-os-tabs-bar" role="tablist" aria-label="Status das Ordens de Serviço" data-mapos-scroll-hint="1" data-msh-cue="1" data-msh-distance="-16px">
                                        <?php foreach ($osAbasPainel as $abaOs) :
                                            $ativa = $abaOs['id'] === $abaAtivaId;
                                            ?>
                                            <button type="button"
                                                class="painel-os-tab-btn<?= $ativa ? ' is-active' : ''; ?>"
                                                role="tab"
                                                aria-selected="<?= $ativa ? 'true' : 'false'; ?>"
                                                data-os-tab="<?= $abaOs['id']; ?>">
                                                <span><?= htmlspecialchars($abaOs['titulo'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                <span class="painel-os-tab-count"><?= count($abaOs['itens']); ?></span>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <?php foreach ($osAbasPainel as $abaOs) :
                                    $ativa = $abaOs['id'] === $abaAtivaId;
                                    ?>
                                    <div class="painel-os-pane<?= $ativa ? ' is-active' : ''; ?>" data-os-pane="<?= $abaOs['id']; ?>">
                                        <?php if (empty($abaOs['itens'])) : ?>
                                            <div class="dash-empty-box"><i class="bx bx-file-blank"></i><span><?= htmlspecialchars($abaOs['vazio'], ENT_QUOTES, 'UTF-8'); ?></span></div>
                                        <?php else : ?>
                                            <div class="dash-desktop-table dash-table-wrap">
                                                <table class="dash-table table">
                                                    <thead>
                                                        <tr>
                                                            <th>Nº</th>
                                                            <th>Cliente</th>
                                                            <th>Data Final</th>
                                                            <th>Status</th>
                                                            <th>Ações</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($abaOs['itens'] as $o) :
                                                            $cor = $dashStatusCor($o->status);
                                                            ?>
                                                            <tr>
                                                                <td>#<?= (int) $o->idOs; ?></td>
                                                                <td class="is-trunc" title="<?= $dashEsc($o->nomeCliente); ?>"><?= $dashEsc($o->nomeCliente); ?></td>
                                                                <td><?= $o->dataFinal ? date('d/m/Y', strtotime($o->dataFinal)) : '—'; ?></td>
                                                                <td><span class="badge" style="background-color:<?= $cor; ?>;border-color:<?= $cor; ?>;"><?= $dashEsc($o->status); ?></span></td>
                                                                <td>
                                                                    <?php if (! empty($dashPerms['vOs'])) : ?>
                                                                        <a href="<?= site_url('os/visualizar/' . (int) $o->idOs); ?>" class="btn-nwe tip-top" title="Visualizar"><i class="bx bx-show"></i></a>
                                                                    <?php endif; ?>
                                                                    <?php if (! empty($dashPerms['eOs'])) : ?>
                                                                        <a href="<?= site_url('os/editar/' . (int) $o->idOs); ?>" class="btn-nwe3 tip-top" title="Editar"><i class="bx bx-edit"></i></a>
                                                                    <?php endif; ?>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="dash-mobile-cards">
                                                <?php foreach ($abaOs['itens'] as $o) :
                                                    $cor = $dashStatusCor($o->status);
                                                    ?>
                                                    <div class="dash-m-card">
                                                        <div class="dash-m-card-head">
                                                            <span class="dash-m-card-id">O.S. #<?= (int) $o->idOs; ?></span>
                                                            <span class="badge" style="background-color:<?= $cor; ?>;border-color:<?= $cor; ?>;"><?= $dashEsc($o->status); ?></span>
                                                        </div>
                                                        <div class="dash-m-card-title"><?= $dashEsc($o->nomeCliente); ?></div>
                                                        <div class="dash-m-card-foot">
                                                            <span>Prazo: <?= $o->dataFinal ? date('d/m/Y', strtotime($o->dataFinal)) : '—'; ?></span>
                                                            <div class="dash-m-card-actions">
                                                                <?php if (! empty($dashPerms['vOs'])) : ?>
                                                                    <a href="<?= site_url('os/visualizar/' . (int) $o->idOs); ?>" class="btn-nwe" title="Visualizar"><i class="bx bx-show"></i></a>
                                                                <?php endif; ?>
                                                                <?php if (! empty($dashPerms['eOs'])) : ?>
                                                                    <a href="<?= site_url('os/editar/' . (int) $o->idOs); ?>" class="btn-nwe3" title="Editar"><i class="bx bx-edit"></i></a>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'os_grafico') : ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="os_grafico">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon is-indigo"><i class="bx bx-pie-chart-alt-2"></i></span>
                                <h5 class="dash-card-title">Resumo Gráfico de O.S.</h5>
                            </div>
                            <div class="dash-card-controls">
                                <div class="dash-seg" role="group" aria-label="Modo do gráfico de O.S.">
                                    <button type="button" class="dash-seg-btn js-os-chart-mode is-active" data-mode="qtd">Qtd</button>
                                    <button type="button" class="dash-seg-btn js-os-chart-mode" data-mode="valor">Valor</button>
                                </div>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <?php if (empty($osChartLabels)) : ?>
                                <div class="dash-empty-box"><i class="bx bx-bar-chart"></i><span>Sem ordens de serviço registradas ainda.</span></div>
                            <?php else : ?>
                                <div class="dash-chart-box dash-chart-sensitive dash-os-chart-wrap" id="painelOsChartWrap">
                                    <canvas id="osStatusBarChart"></canvas>
                                    <div class="dash-chart-hidden-overlay">
                                        <span><i class="bx bx-hide"></i> Valores ocultos</span>
                                        <button type="button" class="dash-show-btn js-mostrar-valores-btn">Mostrar</button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'vendas_status') : ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="vendas_status">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon is-green"><i class="bx bx-cart"></i></span>
                                <h5 class="dash-card-title">Status de Vendas</h5>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <?php if (empty($vendasstatus)) : ?>
                                <div class="dash-empty-box"><i class="bx bx-cart"></i><span>Nenhuma venda em aberto ou andamento.</span></div>
                            <?php else : ?>
                                <div class="dash-desktop-table dash-table-wrap">
                                    <table class="dash-table table">
                                        <thead>
                                            <tr>
                                                <th>Nº</th>
                                                <th>Cliente</th>
                                                <th>Data</th>
                                                <th>Status</th>
                                                <th>Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($vendasstatus as $v) :
                                                $cor = $dashStatusCor($v->status);
                                                ?>
                                                <tr>
                                                    <td>#<?= (int) $v->idVendas; ?></td>
                                                    <td class="is-trunc" title="<?= $dashEsc($v->nomeCliente); ?>"><?= $dashEsc($v->nomeCliente); ?></td>
                                                    <td><?= $v->dataVenda ? date('d/m/Y', strtotime($v->dataVenda)) : '—'; ?></td>
                                                    <td><span class="badge" style="background-color:<?= $cor; ?>;border-color:<?= $cor; ?>;"><?= $dashEsc($v->status); ?></span></td>
                                                    <td>
                                                        <?php if (! empty($dashPerms['vVenda'])) : ?>
                                                            <a href="<?= site_url('vendas/visualizar/' . (int) $v->idVendas); ?>" class="btn-nwe tip-top" title="Visualizar"><i class="bx bx-show"></i></a>
                                                        <?php endif; ?>
                                                        <?php if (! empty($dashPerms['eVenda'])) : ?>
                                                            <a href="<?= site_url('vendas/editar/' . (int) $v->idVendas); ?>" class="btn-nwe3 tip-top" title="Editar"><i class="bx bx-edit"></i></a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="dash-mobile-cards">
                                    <?php foreach ($vendasstatus as $v) :
                                        $cor = $dashStatusCor($v->status);
                                        ?>
                                        <div class="dash-m-card">
                                            <div class="dash-m-card-head">
                                                <span class="dash-m-card-id">Venda #<?= (int) $v->idVendas; ?></span>
                                                <span class="badge" style="background-color:<?= $cor; ?>;border-color:<?= $cor; ?>;"><?= $dashEsc($v->status); ?></span>
                                            </div>
                                            <div class="dash-m-card-title"><?= $dashEsc($v->nomeCliente); ?></div>
                                            <div class="dash-m-card-foot">
                                                <span>Data: <?= $v->dataVenda ? date('d/m/Y', strtotime($v->dataVenda)) : '—'; ?></span>
                                                <div class="dash-m-card-actions">
                                                    <?php if (! empty($dashPerms['vVenda'])) : ?>
                                                        <a href="<?= site_url('vendas/visualizar/' . (int) $v->idVendas); ?>" class="btn-nwe" title="Visualizar"><i class="bx bx-show"></i></a>
                                                    <?php endif; ?>
                                                    <?php if (! empty($dashPerms['eVenda'])) : ?>
                                                        <a href="<?= site_url('vendas/editar/' . (int) $v->idVendas); ?>" class="btn-nwe3" title="Editar"><i class="bx bx-edit"></i></a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'lancamentos_pendentes') : ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="lancamentos_pendentes">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon is-red"><i class="bx bx-receipt"></i></span>
                                <h5 class="dash-card-title">Lançamentos Pendentes</h5>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <?php if (empty($lancamentos)) : ?>
                                <div class="dash-empty-box"><i class="bx bx-check-circle"></i><span>Nenhum lançamento pendente.</span></div>
                            <?php else : ?>
                                <div class="dash-desktop-table dash-table-wrap">
                                    <table class="dash-table table">
                                        <thead>
                                            <tr>
                                                <th>Tipo</th>
                                                <th>Cliente/Fornecedor</th>
                                                <th>Descrição</th>
                                                <th>Vencimento</th>
                                                <th>Valor</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($lancamentos as $lanc) :
                                                $vLiq = (float) ($lanc->valor_liquido ?? ($lanc->valor_desconto > 0 ? $lanc->valor_desconto : ($lanc->valor ?? 0)));
                                                $vFmt = $dashBrl($vLiq);
                                                $isRec = strtolower((string) $lanc->tipo) === 'receita';
                                                ?>
                                                <tr>
                                                    <td><span class="label <?= $isRec ? 'label-success' : 'label-important'; ?>"><b><?= $dashEsc(ucfirst((string) $lanc->tipo)); ?></b></span></td>
                                                    <td class="is-trunc" title="<?= $dashEsc($lanc->cliente_fornecedor); ?>"><?= $dashEsc($lanc->cliente_fornecedor); ?></td>
                                                    <td class="is-trunc" title="<?= $dashEsc($lanc->descricao); ?>"><?= $dashEsc($lanc->descricao); ?></td>
                                                    <td><?= $lanc->data_vencimento ? date('d/m/Y', strtotime($lanc->data_vencimento)) : '—'; ?></td>
                                                    <td class="js-valor-sensivel" data-valor-real="<?= htmlspecialchars($vFmt, ENT_QUOTES, 'UTF-8'); ?>"><?= $vFmt; ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="dash-mobile-cards">
                                    <?php foreach ($lancamentos as $lanc) :
                                        $vLiq = (float) ($lanc->valor_liquido ?? ($lanc->valor_desconto > 0 ? $lanc->valor_desconto : ($lanc->valor ?? 0)));
                                        $vFmt = $dashBrl($vLiq);
                                        $isRec = strtolower((string) $lanc->tipo) === 'receita';
                                        ?>
                                        <div class="dash-m-card">
                                            <div class="dash-m-card-head">
                                                <span class="label <?= $isRec ? 'label-success' : 'label-important'; ?>"><b><?= $dashEsc(ucfirst((string) $lanc->tipo)); ?></b></span>
                                                <strong class="js-valor-sensivel" data-valor-real="<?= htmlspecialchars($vFmt, ENT_QUOTES, 'UTF-8'); ?>"><?= $vFmt; ?></strong>
                                            </div>
                                            <div class="dash-m-card-title"><?= $dashEsc($lanc->cliente_fornecedor); ?></div>
                                            <div class="dash-m-card-foot">
                                                <span><?= $dashEsc($lanc->descricao); ?></span>
                                                <span style="white-space:nowrap;"><?= $lanc->data_vencimento ? date('d/m/Y', strtotime($lanc->data_vencimento)) : '—'; ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'estoque_minimo') : ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="estoque_minimo">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon is-amber"><i class="bx bx-package"></i></span>
                                <h5 class="dash-card-title">Estoque Mínimo</h5>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <?php if (empty($produtos)) : ?>
                                <div class="dash-empty-box"><i class="bx bx-check-circle"></i><span>Nenhum produto com estoque baixo.</span></div>
                            <?php else : ?>
                                <div class="dash-desktop-table dash-table-wrap">
                                    <table class="dash-table table">
                                        <thead>
                                            <tr>
                                                <th>Cód.</th>
                                                <th>Produto</th>
                                                <th>Preço</th>
                                                <th>Estoque</th>
                                                <th>Mín.</th>
                                                <th>Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($produtos as $p) : ?>
                                                <tr>
                                                    <td>#<?= (int) $p->idProdutos; ?></td>
                                                    <td class="is-trunc" title="<?= $dashEsc($p->descricao); ?>"><?= $dashEsc($p->descricao); ?></td>
                                                    <td><?= $dashBrl($p->precoVenda ?? 0); ?></td>
                                                    <td><strong style="color:var(--d-danger);"><?= $dashEsc($p->estoque); ?></strong></td>
                                                    <td><?= $dashEsc($p->estoqueMinimo); ?></td>
                                                    <td>
                                                        <?php if (! empty($dashPerms['eProduto'])) : ?>
                                                            <a href="<?= site_url('produtos/editar/' . (int) $p->idProdutos); ?>" class="btn-nwe3 tip-top" title="Editar"><i class="bx bx-edit"></i></a>
                                                            <a href="#atualizar-estoque" role="button" data-toggle="modal" produto="<?= (int) $p->idProdutos; ?>" estoque="<?= htmlspecialchars((string) $p->estoque, ENT_QUOTES, 'UTF-8'); ?>" class="btn-nwe5 tip-top" title="Atualizar Estoque"><i class="bx bx-plus-circle"></i></a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="dash-mobile-cards">
                                    <?php foreach ($produtos as $p) : ?>
                                        <div class="dash-m-card">
                                            <div class="dash-m-card-head">
                                                <span class="dash-m-card-id">Cód. #<?= (int) $p->idProdutos; ?></span>
                                                <strong style="color:var(--d-danger);"><?= $dashEsc($p->estoque); ?> / mín. <?= $dashEsc($p->estoqueMinimo); ?></strong>
                                            </div>
                                            <div class="dash-m-card-title"><?= $dashEsc($p->descricao); ?></div>
                                            <div class="dash-m-card-foot">
                                                <span><?= $dashBrl($p->precoVenda ?? 0); ?></span>
                                                <div class="dash-m-card-actions">
                                                    <?php if (! empty($dashPerms['eProduto'])) : ?>
                                                        <a href="<?= site_url('produtos/editar/' . (int) $p->idProdutos); ?>" class="btn-nwe3" title="Editar"><i class="bx bx-edit"></i></a>
                                                        <a href="#atualizar-estoque" role="button" data-toggle="modal" produto="<?= (int) $p->idProdutos; ?>" estoque="<?= htmlspecialchars((string) $p->estoque, ENT_QUOTES, 'UTF-8'); ?>" class="btn-nwe5" title="Atualizar Estoque"><i class="bx bx-plus-circle"></i></a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'top_clientes' && ! empty($dashboard_top_clientes)) :
                $tc = $dashboard_top_clientes;
                $tcPer = (string) ($tc['periodo'] ?? '90d');
                ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="top_clientes">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon is-indigo"><i class="bx bx-user-check"></i></span>
                                <h5 class="dash-card-title">Top Clientes</h5>
                            </div>
                            <div class="dash-card-controls">
                                <div class="dash-seg" role="group" aria-label="Período top clientes">
                                    <button type="button" class="dash-seg-btn js-cli-periodo<?= $tcPer === '30d' ? ' is-active' : ''; ?>" data-periodo="30d">30d</button>
                                    <button type="button" class="dash-seg-btn js-cli-periodo<?= $tcPer === '90d' ? ' is-active' : ''; ?>" data-periodo="90d">90d</button>
                                    <button type="button" class="dash-seg-btn js-cli-periodo<?= $tcPer === 'ano' ? ' is-active' : ''; ?>" data-periodo="ano">Ano</button>
                                </div>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <div id="dashTopClientesBody"></div>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'fluxo_caixa_previsto' && ! empty($dashboard_fluxo_previsto)) :
                $fp = $dashboard_fluxo_previsto;
                $fpDias = (int) ($fp['dias'] ?? 15);
                $fpSaldo = (float) ($fp['saldo_projetado'] ?? 0);
                ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="fluxo_caixa_previsto">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon"><i class="bx bx-line-chart"></i></span>
                                <h5 class="dash-card-title">Fluxo de Caixa Previsto</h5>
                            </div>
                            <div class="dash-card-controls">
                                <div class="dash-seg" role="group" aria-label="Horizonte de projeção">
                                    <button type="button" class="dash-seg-btn js-fp-dias<?= $fpDias === 7 ? ' is-active' : ''; ?>" data-dias="7">7d</button>
                                    <button type="button" class="dash-seg-btn js-fp-dias<?= $fpDias === 15 ? ' is-active' : ''; ?>" data-dias="15">15d</button>
                                    <button type="button" class="dash-seg-btn js-fp-dias<?= $fpDias === 30 ? ' is-active' : ''; ?>" data-dias="30">30d</button>
                                </div>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <div class="dash-mini-metrics">
                                <div class="dash-mini-metric">
                                    <div class="dash-mini-metric-lbl">A Receber</div>
                                    <div class="dash-mini-metric-val js-valor-sensivel" style="color:var(--d-success);" id="fpTotalEnt" data-valor-real="<?= htmlspecialchars($dashBrl($fp['total_entradas'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($fp['total_entradas'] ?? 0); ?></div>
                                </div>
                                <div class="dash-mini-metric">
                                    <div class="dash-mini-metric-lbl">A Pagar</div>
                                    <div class="dash-mini-metric-val js-valor-sensivel" style="color:var(--d-danger);" id="fpTotalSai" data-valor-real="<?= htmlspecialchars($dashBrl($fp['total_saidas'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($fp['total_saidas'] ?? 0); ?></div>
                                </div>
                                <div class="dash-mini-metric">
                                    <div class="dash-mini-metric-lbl">Saldo Projetado</div>
                                    <div class="dash-mini-metric-val js-valor-sensivel <?= $fpSaldo < 0 ? 'is-neg' : 'is-pos'; ?>" id="fpSaldoProj" data-valor-real="<?= htmlspecialchars($dashBrl($fpSaldo), ENT_QUOTES, 'UTF-8'); ?>"><?= $dashBrl($fpSaldo); ?></div>
                                </div>
                            </div>
                            <div class="dash-chart-box is-compact dash-chart-sensitive">
                                <canvas id="dashFluxoPrevChart"></canvas>
                                <div class="dash-chart-hidden-overlay">
                                    <span><i class="bx bx-hide"></i> Valores ocultos</span>
                                    <button type="button" class="dash-show-btn js-mostrar-valores-btn">Mostrar</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($wid === 'saude_vitrine' && ! empty($dashboard_saude_vitrine)) :
                $sv = $dashboard_saude_vitrine;
                $svAtiva = ! empty($sv['ativa']);
                ?>
                <div class="dash-widget <?= $wClass; ?>" data-widget-id="saude_vitrine">
                    <div class="dash-card<?= $colCls; ?>">
                        <div class="dash-card-head">
                            <div class="dash-card-title-wrap">
                                <span class="dash-card-icon is-green"><i class="bx bx-store"></i></span>
                                <h5 class="dash-card-title">Vitrine Online</h5>
                            </div>
                            <div class="dash-card-controls">
                                <span class="dash-status-pill <?= $svAtiva ? 'is-on' : 'is-off'; ?>"><?= $svAtiva ? 'Ativa' : 'Inativa'; ?></span>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <div class="dash-alerts-grid">
                                <a href="<?= htmlspecialchars($sv['url_admin'], ENT_QUOTES, 'UTF-8'); ?>" class="dash-alert-tile is-ok">
                                    <span class="dash-alert-icon"><i class="bx bx-package"></i></span>
                                    <div class="dash-alert-meta">
                                        <div class="dash-alert-title">Produtos ativos</div>
                                        <div class="dash-alert-sub">Publicados na loja</div>
                                    </div>
                                    <span class="dash-alert-count"><?= (int) ($sv['produtos_publicados'] ?? 0); ?></span>
                                </a>
                                <a href="<?= htmlspecialchars($sv['url_admin'], ENT_QUOTES, 'UTF-8'); ?>" class="dash-alert-tile <?= ((int) ($sv['produtos_sem_foto'] ?? 0) > 0) ? 'is-warning' : 'is-ok'; ?>">
                                    <span class="dash-alert-icon"><i class="bx bx-image-alt"></i></span>
                                    <div class="dash-alert-meta">
                                        <div class="dash-alert-title">Sem foto</div>
                                        <div class="dash-alert-sub"><?= ((int) ($sv['produtos_sem_foto'] ?? 0) > 0) ? 'Recomendado adicionar' : 'Catálogo completo'; ?></div>
                                    </div>
                                    <span class="dash-alert-count"><?= (int) ($sv['produtos_sem_foto'] ?? 0); ?></span>
                                </a>
                                <a href="<?= htmlspecialchars($sv['url_admin'], ENT_QUOTES, 'UTF-8'); ?>" class="dash-alert-tile is-info">
                                    <span class="dash-alert-icon"><i class="bx bx-star"></i></span>
                                    <div class="dash-alert-meta">
                                        <div class="dash-alert-title">Em destaque</div>
                                        <div class="dash-alert-sub">Topo da vitrine</div>
                                    </div>
                                    <span class="dash-alert-count"><?= (int) ($sv['produtos_destaque'] ?? 0); ?></span>
                                </a>
                                <a href="<?= htmlspecialchars($sv['url_admin'], ENT_QUOTES, 'UTF-8'); ?>" class="dash-alert-tile is-ok">
                                    <span class="dash-alert-icon"><i class="bx bx-wrench"></i></span>
                                    <div class="dash-alert-meta">
                                        <div class="dash-alert-title">Serviços &amp; Banners</div>
                                        <div class="dash-alert-sub"><?= (int) ($sv['banners_ativos'] ?? 0); ?> banner(s) ativo(s)</div>
                                    </div>
                                    <span class="dash-alert-count"><?= (int) ($sv['servicos_publicados'] ?? 0); ?></span>
                                </a>
                            </div>
                            <div class="dash-vit-actions">
                                <a href="<?= htmlspecialchars($sv['url_admin'], ENT_QUOTES, 'UTF-8'); ?>" class="dash-tool-btn">
                                    <i class="bx bx-cog"></i><span>Gerenciar Vitrine</span>
                                </a>
                                <a href="<?= htmlspecialchars($sv['url_loja'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="dash-tool-btn is-primary">
                                    <i class="bx bx-link-external"></i><span>Abrir Loja</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <script>
    (function () {
        if (window.innerWidth <= 1020) return;
        var grid = document.getElementById('dashGrid');
        if (!grid) return;
        var widgets = grid.querySelectorAll(':scope > .dash-widget');
        for (var i = 0; i < widgets.length; i++) {
            var w = widgets[i];
            var innerH = 0;
            for (var c = 0; c < w.children.length; c++) {
                var ch = w.children[c];
                var cs = window.getComputedStyle(ch);
                if (cs.display === 'none') continue;
                innerH += ch.getBoundingClientRect().height + (parseFloat(cs.marginTop) || 0) + (parseFloat(cs.marginBottom) || 0);
            }
            var rows = Math.max(1, Math.ceil((innerH + 16) / 8));
            w.dataset.masonryRows = String(rows);
            w.style.gridRowEnd = 'span ' + rows;
        }
        grid.classList.add('is-masonry-ready');
    })();
    </script>
</div>

<!-- Modal Personalizar Dashboard (Zero-Scroll + Reordenação) -->
<div id="dashModalConfig" class="modal hide fade mapos-modal-zeroscroll" tabindex="-1" role="dialog" aria-labelledby="dashModalCfgLabel" aria-hidden="true">
    <div class="modal-header">
        <h4 id="dashModalCfgLabel"><i class="bx bx-slider-alt"></i> Personalizar Dashboard</h4>
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
    </div>
    <div class="modal-body">
        <div class="dash-cfg-tabs" role="tablist" aria-label="Categorias de personalização">
            <button type="button" class="dash-cfg-tab is-active" data-cfg-tab="widgets" role="tab" aria-selected="true"><i class="bx bx-grid-alt"></i> Cards &amp; Widgets</button>
            <button type="button" class="dash-cfg-tab" data-cfg-tab="shortcuts" role="tab" aria-selected="false"><i class="bx bx-bolt-circle"></i> Atalhos Rápidos</button>
            <button type="button" class="dash-cfg-tab" data-cfg-tab="pills" role="tab" aria-selected="false"><i class="bx bx-purchase-tag"></i> KPIs &amp; Pílulas</button>
        </div>

        <div class="dash-cfg-pane is-active mapos-modal-scroll-area" data-cfg-pane="widgets">
            <?php if ($dashTheme === 'default') : ?>
                <div class="dash-cfg-item dash-cfg-theme-opt">
                    <span class="dash-cfg-icon"><i class="bx bx-moon"></i></span>
                    <div class="dash-cfg-info">
                        <div class="dash-cfg-name">Cards escuros no tema Padrão</div>
                        <div class="dash-cfg-desc">Harmoniza os cards com o fundo azul escuro do painel.</div>
                    </div>
                    <label class="dash-switch" title="Alternar cards escuros no tema Padrão">
                        <input type="checkbox" id="dashCfgDefaultDarkCards"<?= $defaultDarkCards ? ' checked' : ''; ?> />
                        <span class="dash-switch-track"></span>
                    </label>
                </div>
            <?php endif; ?>
            <p class="dash-cfg-intro">Ative, desative ou arraste para definir a ordem dos cards do painel.</p>
            <div class="dash-cfg-list" id="dashCfgList">
                <?php foreach ($dashOrder as $wid) :
                    if (! isset($dashCatalogMap[$wid])) {
                        continue;
                    }
                    $m = $dashCatalogMap[$wid];
                    $isOn = ! empty($dashEnabled[$wid]);
                    ?>
                    <div class="dash-cfg-item<?= $isOn ? '' : ' is-off'; ?>" draggable="true" data-wid="<?= htmlspecialchars($wid, ENT_QUOTES, 'UTF-8'); ?>">
                        <i class="bx bx-grid-vertical dash-cfg-grip" aria-hidden="true"></i>
                        <span class="dash-cfg-icon"><i class="bx <?= htmlspecialchars($m['icone'], ENT_QUOTES, 'UTF-8'); ?>"></i></span>
                        <div class="dash-cfg-info">
                            <div class="dash-cfg-name"><?= htmlspecialchars($m['titulo'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="dash-cfg-desc"><?= htmlspecialchars($m['descricao'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <label class="dash-switch" title="Ativar ou ocultar card">
                            <input type="checkbox" class="js-dash-cfg-toggle"<?= $isOn ? ' checked' : ''; ?> />
                            <span class="dash-switch-track"></span>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="dash-cfg-pane mapos-modal-scroll-area" data-cfg-pane="shortcuts">
            <p class="dash-cfg-intro">Escolha quais atalhos aparecem no topo e em qual ordem.</p>
            <div class="dash-cfg-list" id="dashCfgShortcutsList">
                <?php foreach ($dashShortcutsOrder as $scId) :
                    if (! isset($dashShortcutsMap[$scId])) {
                        continue;
                    }
                    $sc = $dashShortcutsMap[$scId];
                    if (! empty($sc['perm']) && empty($dashPerms[$sc['perm']])) {
                        continue;
                    }
                    $isOn = ! empty($dashShortcutsEnabled[$scId]);
                    ?>
                    <div class="dash-cfg-item<?= $isOn ? '' : ' is-off'; ?>" draggable="true" data-sc-id="<?= htmlspecialchars($scId, ENT_QUOTES, 'UTF-8'); ?>">
                        <i class="bx bx-grid-vertical dash-cfg-grip" aria-hidden="true"></i>
                        <span class="dash-cfg-icon" style="color:<?= htmlspecialchars($sc['color'], ENT_QUOTES, 'UTF-8'); ?>;background:<?= htmlspecialchars($sc['bg'], ENT_QUOTES, 'UTF-8'); ?>;"><i class="bx <?= htmlspecialchars($sc['icone'], ENT_QUOTES, 'UTF-8'); ?>"></i></span>
                        <div class="dash-cfg-info">
                            <div class="dash-cfg-name"><?= htmlspecialchars($sc['titulo'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="dash-cfg-desc">Atalho <?= htmlspecialchars($sc['sub'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <label class="dash-switch" title="Ativar ou ocultar atalho">
                            <input type="checkbox" class="js-dash-cfg-toggle"<?= $isOn ? ' checked' : ''; ?> />
                            <span class="dash-switch-track"></span>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="dash-cfg-pane mapos-modal-scroll-area" data-cfg-pane="pills">
            <?php if (! empty($dashPerms['rFinanceiro'])) : ?>
                <p class="dash-cfg-section-title">Ordem dos KPIs Financeiros do Mês</p>
                <div class="dash-cfg-list" id="dashCfgKpisList">
                    <?php foreach ($dashKpisOrder as $kpiId) :
                        if (! isset($dashKpisMap[$kpiId])) {
                            continue;
                        }
                        $km = $dashKpisMap[$kpiId];
                        $isOn = ! empty($dashKpisEnabled[$kpiId]);
                        ?>
                        <div class="dash-cfg-item<?= $isOn ? '' : ' is-off'; ?>" draggable="true" data-kpi-id="<?= htmlspecialchars($kpiId, ENT_QUOTES, 'UTF-8'); ?>">
                            <i class="bx bx-grid-vertical dash-cfg-grip" aria-hidden="true"></i>
                            <span class="dash-cfg-icon"><i class="bx <?= htmlspecialchars($km['icone'], ENT_QUOTES, 'UTF-8'); ?>"></i></span>
                            <div class="dash-cfg-info">
                                <div class="dash-cfg-name"><?= htmlspecialchars($km['titulo'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <label class="dash-switch" title="Ativar ou ocultar KPI">
                                <input type="checkbox" class="js-dash-cfg-toggle"<?= $isOn ? ' checked' : ''; ?> />
                                <span class="dash-switch-track"></span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (! empty($dashPerms['vOs'])) :
                $osTabTitleMap = [];
                foreach ($dashOsTabsCat as $ot) {
                    $osTabTitleMap[$ot['id']] = $ot['titulo'];
                }
                ?>
                <p class="dash-cfg-section-title" style="margin-top: 12px;">Ordem das Pílulas de O.S. por Status</p>
                <div class="dash-cfg-list" id="dashCfgOsTabsList">
                    <?php foreach ($dashOsTabsOrder as $tabId) :
                        if (! isset($osTabTitleMap[$tabId])) {
                            continue;
                        }
                        ?>
                        <div class="dash-cfg-item" draggable="true" data-os-tab-id="<?= htmlspecialchars($tabId, ENT_QUOTES, 'UTF-8'); ?>">
                            <i class="bx bx-grid-vertical dash-cfg-grip" aria-hidden="true"></i>
                            <span class="dash-cfg-icon"><i class="bx bx-purchase-tag"></i></span>
                            <div class="dash-cfg-info">
                                <div class="dash-cfg-name"><?= htmlspecialchars($osTabTitleMap[$tabId], ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <p class="dash-cfg-intro" style="margin-top: 10px;">Dica: as pílulas de fluxos da Agenda também podem ser reordenadas arrastando diretamente pela barra da Agenda.</p>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn btn-inverse" id="dashCfgResetBtn">
            <span class="button__icon"><i class="bx bx-reset"></i></span>
            <span class="button__text2">Restaurar padrão</span>
        </button>
        <div class="dash-cfg-footer-right">
            <button type="button" class="button btn btn-warning" data-dismiss="modal">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="button" class="button btn btn-success" id="dashCfgSaveBtn">
                <span class="button__icon"><i class="bx bx-check"></i></span>
                <span class="button__text2">Salvar</span>
            </button>
        </div>
    </div>
</div>

<!-- Modal Excluir OS -->
<div id="modal-excluir-os" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="modalExcluirOsLabel" aria-hidden="true">
    <form action="<?= site_url('os/excluir'); ?>" method="post">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5 id="modalExcluirOsLabel">Excluir OS</h5>
        </div>
        <div class="modal-body">
            <input type="hidden" id="modalIdExcluir" name="id" value="" />
            <h5 style="text-align: center">Deseja realmente excluir esta OS?</h5>
        </div>
        <div class="modal-footer" style="display:flex;justify-content:center;gap:8px;">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true"><span class="button__icon"><i class="bx bx-x"></i></span><span class="button__text2">Cancelar</span></button>
            <button type="submit" class="button btn btn-danger"><span class="button__icon"><i class="bx bx-trash"></i></span><span class="button__text2">Excluir</span></button>
        </div>
    </form>
</div>

<!-- Modal Atualizar Estoque -->
<div id="atualizar-estoque" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="modalEstoqueLabel" aria-hidden="true">
    <form action="<?= site_url('produtos/atualizar_estoque'); ?>" method="post" id="formEstoque">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5 id="modalEstoqueLabel"><i class="bx bx-plus-circle"></i> Atualizar Estoque</h5>
        </div>
        <div class="modal-body">
            <div class="control-group">
                <label for="estoqueAtual" class="control-label">Estoque Atual</label>
                <div class="controls">
                    <input id="estoqueAtual" type="text" name="estoqueAtual" value="" readonly />
                </div>
            </div>
            <div class="control-group">
                <label for="estoque" class="control-label">Adicionar Produtos<span class="required">*</span></label>
                <div class="controls">
                    <input type="hidden" id="idProduto" class="idProduto" name="id" value="" />
                    <input id="estoque" type="text" name="estoque" value="" />
                </div>
            </div>
        </div>
        <div class="modal-footer" style="display:flex;justify-content:center;gap:8px;">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true"><span class="button__icon"><i class="bx bx-x"></i></span><span class="button__text2">Cancelar</span></button>
            <button type="submit" class="button btn btn-primary"><span class="button__icon"><i class="bx bx-sync"></i></span><span class="button__text2">Atualizar</span></button>
        </div>
    </form>
</div>

<script src="<?= base_url('assets/js/jquery.validate.js'); ?>"></script>
<script>
window.MAPOS_DASH_CONFIG = {
    urls: {
        dados: <?= json_encode(site_url('mapos/dashboard_dados')); ?>,
        salvarPrefs: <?= json_encode(site_url('mapos/dashboard_salvar_preferencias')); ?>,
        produtoVer: <?= json_encode(site_url('produtos/visualizar/')); ?>,
        servicoEditar: <?= json_encode(site_url('servicos/editar/')); ?>,
        clienteVer: <?= json_encode(site_url('clientes/visualizar/')); ?>
    }
};
window.MAPOS_DASH_DATA = {
    kpisMes: <?= json_encode($dashboard_kpis_mes ? array_merge($dashboard_kpis_mes, ['ano' => $dashAnoAtual, 'mes' => $dashMesAtual]) : null, JSON_UNESCAPED_UNICODE); ?>,
    evolucao: <?= json_encode($dashboard_evolucao ?? null, JSON_UNESCAPED_UNICODE); ?>,
    topProdutos: <?= json_encode($dashboard_top_produtos ?? null, JSON_UNESCAPED_UNICODE); ?>,
    formasPgto: <?= json_encode($dashboard_formas_pgto ?? null, JSON_UNESCAPED_UNICODE); ?>,
    balanco: <?= json_encode($balancoInitData, JSON_UNESCAPED_UNICODE); ?>,
    vendedores: <?= json_encode($dashboard_vendedores ?? null, JSON_UNESCAPED_UNICODE); ?>,
    topClientes: <?= json_encode($dashboard_top_clientes ?? null, JSON_UNESCAPED_UNICODE); ?>,
    fluxoPrevisto: <?= json_encode($dashboard_fluxo_previsto ?? null, JSON_UNESCAPED_UNICODE); ?>,
    widgetPrefs: <?= json_encode($dashWp, JSON_UNESCAPED_UNICODE); ?>,
    osChart: <?= ! empty($osChartLabels) ? json_encode([
        'labels' => $osChartLabels,
        'qtds' => $osChartQtds,
        'valores' => $osChartValores,
        'cores' => $osChartCores,
    ], JSON_UNESCAPED_UNICODE) : 'null'; ?>
};
</script>
<script src="<?= base_url('assets/js/dashboard-erp.js?v=' . (@filemtime(FCPATH . 'assets/js/dashboard-erp.js') ?: '1')); ?>"></script>
<?php if (! empty($github_can_update)) : ?>
<script>
(function() {
    var banner = document.getElementById('dashGhUpdateBanner');
    if (!banner) return;
    var dismissKeyPrefix = 'mapos_gh_dismiss_dash_';

    function isDismissed(tag) {
        if (!tag) return false;
        try { return window.localStorage.getItem(dismissKeyPrefix + tag) === '1'; } catch (e) { return false; }
    }

    function applyStatus(st) {
        if (!st) return;
        var has = !!st.has_update && !!st.latest_tag;
        banner.setAttribute('data-latest-tag', st.latest_tag || '');
        var titleEl = document.getElementById('dashGhUpdTitle');
        var subEl = document.getElementById('dashGhUpdSub');
        var notesEl = document.getElementById('dashGhUpdNotes');
        var chEl = document.getElementById('dashGhUpdChannel');

        if (has) {
            if (titleEl) titleEl.textContent = 'Nova atualização disponível: ' + st.latest_tag;
            if (subEl) {
                var sub = 'Versão instalada: ' + (st.current_tag || '');
                if (st.published_label) sub += ' • Publicada em ' + st.published_label;
                subEl.textContent = sub;
            }
            if (notesEl) {
                if (st.notes_short) {
                    notesEl.textContent = st.notes_short;
                    notesEl.style.display = 'block';
                } else {
                    notesEl.textContent = '';
                    notesEl.style.display = 'none';
                }
            }
            if (chEl) {
                var ch = String(st.release_channel || 'stable');
                chEl.classList.remove('is-beta', 'is-canary');
                if (ch === 'beta') {
                    chEl.classList.add('is-beta');
                    chEl.textContent = 'Beta';
                    chEl.style.display = 'inline-flex';
                } else if (ch === 'canary') {
                    chEl.classList.add('is-canary');
                    chEl.textContent = 'Canary';
                    chEl.style.display = 'inline-flex';
                } else {
                    chEl.style.display = 'none';
                }
            }
        }
        banner.classList.toggle('is-visible', has && !isDismissed(st.latest_tag));
    }

    var initTag = banner.getAttribute('data-latest-tag') || '';
    if (initTag && isDismissed(initTag)) {
        banner.classList.remove('is-visible');
    }

    var laterBtn = document.getElementById('dashGhUpdLater');
    if (laterBtn) {
        laterBtn.addEventListener('click', function() {
            var tag = banner.getAttribute('data-latest-tag') || '';
            if (tag) {
                try { window.localStorage.setItem(dismissKeyPrefix + tag, '1'); } catch (e) {}
            }
            banner.classList.remove('is-visible');
        });
    }

    window.addEventListener('mapos:githubUpdateStatus', function(ev) {
        applyStatus(ev && ev.detail ? ev.detail : null);
    });
})();
</script>
<?php endif; ?>
