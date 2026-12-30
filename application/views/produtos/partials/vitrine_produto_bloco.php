<?php
$vitAtivo = $this->input->post('vitrine_ativo') !== null
    ? (int) $this->input->post('vitrine_ativo')
    : (isset($result->vitrine_ativo) ? (int) $result->vitrine_ativo : 1);
$vitDestaque = $this->input->post('vitrine_destaque') !== null
    ? (int) $this->input->post('vitrine_destaque')
    : (! empty($result->vitrine_destaque) ? 1 : 0);
$vitSobConsulta = $this->input->post('vitrine_sob_consulta') !== null
    ? (int) $this->input->post('vitrine_sob_consulta')
    : (! empty($result->vitrine_sob_consulta) ? 1 : 0);
$vitPreco = $this->input->post('vitrine_preco') !== null
    ? (string) $this->input->post('vitrine_preco')
    : (isset($result->vitrine_preco) && $result->vitrine_preco !== null ? (string) $result->vitrine_preco : '');
$vitPrecoAntigo = $this->input->post('vitrine_preco_antigo') !== null
    ? (string) $this->input->post('vitrine_preco_antigo')
    : (isset($result->vitrine_preco_antigo) && $result->vitrine_preco_antigo !== null ? (string) $result->vitrine_preco_antigo : '');
$isDarkVitProd = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
?>
<style>
    .vit-prod-box {
        margin-top: 8px;
        margin-bottom: 14px;
        padding: 14px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #f8fafc;
        box-sizing: border-box;
    }
    body.puredark .vit-prod-box,
    body.darkviolet .vit-prod-box,
    body.darkorange .vit-prod-box,
    .vit-prod-box.is-dark,
    html.mapos-theme-dark .vit-prod-box {
        background: #1a202c;
        border-color: #334155;
        color: #f1f5f9;
    }
    .vit-prod-box select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        line-height: 34px !important;
        padding: 0 30px 0 10px !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 10px center !important;
        background-size: 12px 12px !important;
    }
    .vit-prod-box.is-dark select,
    html.mapos-theme-dark .vit-prod-box select {
        background-color: #141925 !important;
        border-color: #3b4761 !important;
        color: #f1f5f9 !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
    }
</style>

<div class="produto-section-title" style="margin-top: 14px;">
    <i class="bx bx-shopping-bag"></i> Vitrine Online
</div>

<div class="vit-prod-box<?= $isDarkVitProd ? ' is-dark' : '' ?>">
    <div class="produto-grid-row" style="margin-bottom: 0;">
        <div class="produto-field col-2 control-group">
            <label for="vitrine_ativo">Exibir na Vitrine</label>
            <select id="vitrine_ativo" name="vitrine_ativo">
                <option value="1" <?= $vitAtivo === 1 ? 'selected' : '' ?>>Sim</option>
                <option value="0" <?= $vitAtivo === 0 ? 'selected' : '' ?>>Não</option>
            </select>
        </div>

        <div class="produto-field col-2 control-group">
            <label for="vitrine_destaque">Destaque na Vitrine</label>
            <select id="vitrine_destaque" name="vitrine_destaque">
                <option value="0" <?= $vitDestaque === 0 ? 'selected' : '' ?>>Não</option>
                <option value="1" <?= $vitDestaque === 1 ? 'selected' : '' ?>>Sim</option>
            </select>
        </div>

        <div class="produto-field col-2 control-group">
            <label for="vitrine_sob_consulta">Preço Sob Consulta</label>
            <select id="vitrine_sob_consulta" name="vitrine_sob_consulta">
                <option value="0" <?= $vitSobConsulta === 0 ? 'selected' : '' ?>>Não</option>
                <option value="1" <?= $vitSobConsulta === 1 ? 'selected' : '' ?>>Sim</option>
            </select>
        </div>

        <div class="produto-field col-3 control-group">
            <label for="vitrine_preco">Preço na Vitrine</label>
            <input id="vitrine_preco" class="money" inputmode="numeric"
                type="text" name="vitrine_preco" placeholder="Padrão: Preço de Venda"
                value="<?= htmlspecialchars($vitPreco, ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="produto-field col-3 control-group">
            <label for="vitrine_preco_antigo">Preço Anterior Riscado</label>
            <input id="vitrine_preco_antigo" class="money" inputmode="numeric"
                type="text" name="vitrine_preco_antigo" placeholder="Ex: 149,90"
                value="<?= htmlspecialchars($vitPrecoAntigo, ENT_QUOTES, 'UTF-8') ?>">
        </div>
    </div>
</div>
