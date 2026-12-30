<?php
$isDark = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$perms = $perms_rel ?? [];
$rm = $resumo_mes ?? [];
$fmtBrl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$fmtPct = static fn ($v) => number_format((float) $v, 1, ',', '.') . '%';
$podeDesemp = ! empty($perms['rVenda']) || ! empty($perms['rOs']) || ! empty($perms['rProduto']) || ! empty($perms['rFinanceiro']);
$podeLucro = ! empty($perms['rFinanceiro']) || ! empty($perms['rVenda']) || ! empty($perms['rOs']);
?>
<link rel="stylesheet" href="<?= base_url('assets/css/relatorios-erp.css?v=' . (@filemtime(FCPATH . 'assets/css/relatorios-erp.css') ?: '1')) ?>">

<div class="rerp-root<?= $isDark ? ' is-dark' : '' ?>">
    <div class="rerp-header">
        <div class="rerp-title-wrap">
            <span class="rerp-title-icon"><i class="bx bx-pie-chart-alt-2"></i></span>
            <div>
                <h5>Central de Relatórios</h5>
                <div class="rerp-title-sub">Indicadores gerenciais de <?= date('01/m/Y') ?> até <?= date('d/m/Y') ?></div>
            </div>
        </div>
        <div class="rerp-header-actions">
            <?php if ($podeDesemp) : ?>
                <a href="<?= site_url('relatorios/desempenho') ?>" class="button btn btn-primary">
                    <span class="button__icon"><i class="bx bx-trending-up"></i></span>
                    <span class="button__text2">Desempenho ERP</span>
                </a>
            <?php endif; ?>
            <?php if ($podeLucro) : ?>
                <a href="<?= site_url('relatorios/lucroComissoes') ?>" class="button btn btn-success">
                    <span class="button__icon"><i class="bx bx-dollar-circle"></i></span>
                    <span class="button__text2">Lucro &amp; Comissões</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="rerp-kpis">
        <?php if ($podeDesemp) : ?>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Faturamento no Mês</span>
                <span class="rerp-kpi-val is-accent"><?= $fmtBrl($rm['faturamento_mes'] ?? 0) ?></span>
                <span class="rerp-kpi-sub"><?= (int) ($rm['qtd_docs_mes'] ?? 0) ?> documento(s)</span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Lucro Bruto</span>
                <span class="rerp-kpi-val <?= (float) ($rm['lucro_mes'] ?? 0) >= 0 ? 'is-pos' : 'is-neg' ?>"><?= $fmtBrl($rm['lucro_mes'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">Margem: <?= $fmtPct($rm['margem_mes_pct'] ?? 0) ?></span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Ticket Médio</span>
                <span class="rerp-kpi-val"><?= $fmtBrl($rm['ticket_medio'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">Média por venda/OS</span>
            </div>
        <?php endif; ?>
        <?php if (! empty($perms['rProduto'])) : ?>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Estoque Mínimo</span>
                <span class="rerp-kpi-val <?= (int) ($rm['estoque_minimo'] ?? 0) > 0 ? 'is-warn' : 'is-pos' ?>"><?= (int) ($rm['estoque_minimo'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">Itens para reposição</span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Estoque Parado</span>
                <span class="rerp-kpi-val <?= (int) ($rm['estoque_parado'] ?? 0) > 0 ? 'is-warn' : '' ?>"><?= (int) ($rm['estoque_parado'] ?? 0) ?></span>
                <span class="rerp-kpi-sub"><?= $fmtBrl($rm['capital_parado'] ?? 0) ?> parados</span>
            </div>
        <?php endif; ?>
        <?php if (! empty($perms['rFinanceiro'])) : ?>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">A Receber no Mês</span>
                <span class="rerp-kpi-val is-pos"><?= $fmtBrl($rm['a_receber_mes'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">Pendentes</span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">A Pagar no Mês</span>
                <span class="rerp-kpi-val is-neg"><?= $fmtBrl($rm['a_pagar_mes'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">Despesas operacionais</span>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($podeDesemp || $podeLucro) : ?>
        <div class="rerp-hub-group-title"><i class="bx bx-bar-chart-square"></i> Inteligência Gerencial</div>
        <div class="rerp-hub-grid">
            <?php if ($podeDesemp) : ?>
                <a class="rerp-hub-card" href="<?= site_url('relatorios/desempenho?aba=mais_vendidos') ?>">
                    <div class="rerp-hub-card-top">
                        <span class="rerp-hub-icon" style="background:rgba(2,132,199,.14);color:#0284c7;"><i class="bx bx-trophy"></i></span>
                        <h6>Mais Vendidos</h6>
                    </div>
                    <p>Ranking por quantidade e faturamento com origem em Vendas e O.S.</p>
                </a>
                <a class="rerp-hub-card" href="<?= site_url('relatorios/desempenho?aba=mais_lucrativos') ?>">
                    <div class="rerp-hub-card-top">
                        <span class="rerp-hub-icon" style="background:rgba(21,128,61,.14);color:#15803d;"><i class="bx bx-trending-up"></i></span>
                        <h6>Mais Lucrativos</h6>
                    </div>
                    <p>Produtos com maior lucro real em reais e maior margem percentual.</p>
                </a>
                <a class="rerp-hub-card" href="<?= site_url('relatorios/desempenho?aba=curva_abc') ?>">
                    <div class="rerp-hub-card-top">
                        <span class="rerp-hub-icon" style="background:rgba(109,40,217,.14);color:#6d28d9;"><i class="bx bx-layer"></i></span>
                        <h6>Curva ABC</h6>
                    </div>
                    <p>Classificação automática A, B e C pela concentração do faturamento.</p>
                </a>
                <a class="rerp-hub-card" href="<?= site_url('relatorios/desempenho?aba=resumo') ?>">
                    <div class="rerp-hub-card-top">
                        <span class="rerp-hub-icon" style="background:rgba(15,118,110,.14);color:#0f766e;"><i class="bx bx-line-chart"></i></span>
                        <h6>DRE &amp; Evolução Diária</h6>
                    </div>
                    <p>Resultado gerencial, despesas operacionais, avarias e gráficos.</p>
                </a>
            <?php endif; ?>
            <?php if ($podeLucro) : ?>
                <a class="rerp-hub-card" href="<?= site_url('relatorios/lucroComissoes') ?>">
                    <div class="rerp-hub-card-top">
                        <span class="rerp-hub-icon" style="background:rgba(16,185,129,.14);color:#059669;"><i class="bx bx-dollar-circle"></i></span>
                        <h6>Lucro &amp; Comissões</h6>
                    </div>
                    <p>Comissões por vendedor, metas, avarias e lançamento no Financeiro.</p>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="rerp-hub-group-title"><i class="bx bx-folder-open"></i> Relatórios Operacionais</div>
    <div class="rerp-hub-grid">
        <?php if (! empty($perms['rVenda'])) : ?>
            <a class="rerp-hub-card" href="<?= site_url('relatorios/vendas') ?>">
                <div class="rerp-hub-card-top">
                    <span class="rerp-hub-icon" style="background:rgba(59,130,246,.14);color:#2563eb;"><i class="bx bx-cart"></i></span>
                    <h6>Vendas</h6>
                </div>
                <p>Análise interativa com lucro, ticket médio e filtros com PDF/Excel.</p>
            </a>
        <?php endif; ?>
        <?php if (! empty($perms['rOs']) || ! empty($perms['rServico'])) : ?>
            <a class="rerp-hub-card" href="<?= ! empty($perms['rOs']) ? site_url('relatorios/os') : site_url('relatorios/servicos') ?>">
                <div class="rerp-hub-card-top">
                    <span class="rerp-hub-icon" style="background:rgba(245,158,11,.14);color:#d97706;"><i class="bx bx-wrench"></i></span>
                    <h6>Ordens de Serviço &amp; Serviços</h6>
                </div>
                <p>Peças vs serviços, atrasadas, técnicos, catálogo de serviços e Raio-X.</p>
            </a>
        <?php endif; ?>
        <?php if (! empty($perms['rProduto'])) : ?>
            <a class="rerp-hub-card" href="<?= site_url('relatorios/produtos') ?>">
                <div class="rerp-hub-card-top">
                    <span class="rerp-hub-icon" style="background:rgba(20,184,166,.14);color:#0d9488;"><i class="bx bx-box"></i></span>
                    <h6>Produtos &amp; Estoque</h6>
                </div>
                <p>Raio-X interativo por produto, vendas, lucro, margem e estoque mínimo.</p>
            </a>
        <?php endif; ?>
        <?php if (! empty($perms['rCliente'])) : ?>
            <a class="rerp-hub-card" href="<?= site_url('relatorios/clientes') ?>">
                <div class="rerp-hub-card-top">
                    <span class="rerp-hub-icon" style="background:rgba(14,165,233,.14);color:#0284c7;"><i class="bx bx-user"></i></span>
                    <h6>Clientes</h6>
                </div>
                <p>Raio-X do cliente com compras, produtos adquiridos, financeiro e pendências.</p>
            </a>
        <?php endif; ?>
        <?php if (! empty($perms['rFinanceiro'])) : ?>
            <a class="rerp-hub-card" href="<?= site_url('relatorios/financeiro') ?>">
                <div class="rerp-hub-card-top">
                    <span class="rerp-hub-icon" style="background:rgba(22,163,74,.14);color:#16a34a;"><i class="bx bx-wallet"></i></span>
                    <h6>Financeiro</h6>
                </div>
                <p>Receitas, despesas, formas de pagamento, avarias e saldo em PDF/Excel.</p>
            </a>
            <a class="rerp-hub-card" href="<?= site_url('relatorios/receitasBrutasMei') ?>">
                <div class="rerp-hub-card-top">
                    <span class="rerp-hub-icon" style="background:rgba(71,85,105,.15);color:#475569;"><i class="bx bx-receipt"></i></span>
                    <h6>Receitas Brutas - MEI</h6>
                </div>
                <p>Demonstrativo mensal oficial em DOCX ou PDF integrado ao Financeiro.</p>
            </a>
        <?php endif; ?>
    </div>
</div>
