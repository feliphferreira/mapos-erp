<?php $isDark = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true); ?>
<link rel="stylesheet" href="<?= base_url('assets/css/relatorios-erp.css?v=' . (@filemtime(FCPATH . 'assets/css/relatorios-erp.css') ?: '1')) ?>">

<div class="rerp-root<?= $isDark ? ' is-dark' : '' ?>">
    <div class="rerp-header">
        <div class="rerp-title-wrap">
            <span class="rerp-title-icon"><i class="bx bx-receipt"></i></span>
            <div>
                <h5>Receitas Brutas - MEI</h5>
                <div class="rerp-title-sub">Demonstrativo mensal oficial em PDF ou DOCX</div>
            </div>
        </div>
        <div class="rerp-header-actions">
            <a href="<?= site_url('relatorios') ?>" class="button btn btn-warning">
                <span class="button__icon"><i class="bx bx-arrow-back"></i></span>
                <span class="button__text2">Central</span>
            </a>
        </div>
    </div>

    <div class="rerp-classic-grid">
        <div class="rerp-card">
            <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-bolt-circle"></i> Mês Atual</h6>
            <div class="rerp-quick-list">
                <a target="_blank" href="<?= site_url('relatorios/receitasBrutasRapid?format=pdf') ?>" class="button btn btn-primary">
                    <span class="button__icon"><i class="bx bxs-file-pdf"></i></span>
                    <span class="button__text2">Baixar em PDF</span>
                </a>
                <a target="_blank" href="<?= site_url('relatorios/receitasBrutasRapid?format=docx') ?>" class="button btn btn-info">
                    <span class="button__icon"><i class="bx bxs-file-doc"></i></span>
                    <span class="button__text2">Baixar em DOCX</span>
                </a>
            </div>
        </div>

        <div class="rerp-card">
            <h6 class="rerp-card-title" style="margin-bottom:4px;"><i class="bx bx-sliders-h"></i> Período Customizado</h6>
            <form target="_blank" action="<?= site_url('relatorios/receitasBrutasCustom') ?>" method="get">
                <div class="rerp-filter-grid" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
                    <div class="rerp-field">
                        <label for="relMeiDataIni">Data inicial</label>
                        <input type="date" id="relMeiDataIni" name="dataInicial" />
                    </div>
                    <div class="rerp-field">
                        <label for="relMeiDataFim">Data final</label>
                        <input type="date" id="relMeiDataFim" name="dataFinal" />
                    </div>
                    <div class="rerp-field" style="grid-column: 1 / -1;">
                        <label for="relMeiFormat">Formato</label>
                        <select id="relMeiFormat" name="format">
                            <option value="pdf">PDF</option>
                            <option value="docx">DOCX</option>
                        </select>
                    </div>
                </div>
                <div class="rerp-actions-grid">
                    <button type="reset" class="button btn btn-warning">
                        <span class="button__icon"><i class="bx bx-brush-alt"></i></span>
                        <span class="button__text2">Limpar</span>
                    </button>
                    <button type="submit" class="button btn btn-inverse">
                        <span class="button__icon"><i class="bx bx-printer"></i></span>
                        <span class="button__text2">Gerar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
