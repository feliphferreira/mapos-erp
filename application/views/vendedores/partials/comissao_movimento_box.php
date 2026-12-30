<?php
/**
 * Partial reutilizável: Comissão do Movimento (form ou view).
 *
 * Params esperados:
 * - $modo: 'form' | 'view'
 * - $origem: 'venda' | 'os'
 * - $resumo_comissao: array retornado por Vendedores_model::calcularResumoMovimento()
 * - $doc: objeto da venda/OS (opcional em modo 'form')
 * - $permitir_ajuste_comissao: bool
 * - $abater_lucro_comissao: bool
 * - $is_dark: bool (opcional)
 */
$modoCm = ($modo ?? 'view') === 'form' ? 'form' : 'view';
$resCm = is_array($resumo_comissao ?? null) ? $resumo_comissao : [];
$permitirAjusteCm = ! empty($permitir_ajuste_comissao);
$abaterLucroCm = isset($abater_lucro_comissao) ? ! empty($abater_lucro_comissao) : ! empty($resCm['abater_lucro']);
$isDarkCm = isset($is_dark)
    ? ! empty($is_dark)
    : in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);

$docObj = is_object($doc ?? null) ? $doc : null;
$comTipoVal = $docObj && ! empty($docObj->comissao_tipo)
    ? ($docObj->comissao_tipo === 'valor' ? 'valor' : 'porcentagem')
    : ((($resCm['comissao_tipo'] ?? '') === 'valor') ? 'valor' : 'porcentagem');
$comBaseVal = $docObj && ! empty($docObj->comissao_base)
    ? ($docObj->comissao_base === 'total' ? 'total' : 'lucro')
    : ((($resCm['comissao_base'] ?? '') === 'total') ? 'total' : 'lucro');
$comRawVal = ($docObj && isset($docObj->comissao_valor) && $docObj->comissao_valor !== null && $docObj->comissao_valor !== '')
    ? (float) $docObj->comissao_valor
    : ($resCm['comissao_valor'] ?? null);
$isPersCm = ($comRawVal !== null);
$comValFmt = $isPersCm ? number_format((float) $comRawVal, 2, ',', '.') : '';
$comObsVal = $docObj && ! empty($docObj->comissao_obs)
    ? (string) $docObj->comissao_obs
    : (string) ($resCm['comissao_obs'] ?? '');
$comObsManualInit = ($docObj && isset($docObj->comissao_obs) && $docObj->comissao_obs !== null && $docObj->comissao_obs !== '' && ($docObj->comissao_obs !== ($resCm['comissao_obs_auto'] ?? '')))
    ? (string) $docObj->comissao_obs
    : '';

$hasVendCm = ! empty($resCm['has_vendedor']);
$fmtBrlCm = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$escCm = static fn ($v) => htmlspecialchars(html_entity_decode((string) ($v ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8');

if ($modoCm === 'view' && ! $hasVendCm && trim($comObsVal) === '') {
    return;
}
if ($modoCm === 'form' && ! $permitirAjusteCm && ! $hasVendCm) {
    return;
}
?>
<style>
    .cm-box,
    .cm-box * {
        box-sizing: border-box;
    }
    .cm-box {
        --cm-bg: #f8fafc;
        --cm-card: #ffffff;
        --cm-border: #dbe4ee;
        --cm-text: #1e293b;
        --cm-muted: #64748b;
        --cm-pos: #15803d;
        --cm-accent: #0284c7;
        margin: 12px 0;
        padding: 12px 14px;
        border: 1px solid var(--cm-border);
        border-radius: 10px;
        background: var(--cm-bg);
        color: var(--cm-text);
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 0;
    }
    .cm-box.is-dark,
    html.mapos-theme-dark .cm-box {
        --cm-bg: #141925;
        --cm-card: #1e2433;
        --cm-border: #334155;
        --cm-text: #f1f5f9;
        --cm-muted: #94a3b8;
        --cm-pos: #4ade80;
        --cm-accent: #38bdf8;
    }
    .cm-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }
    .cm-title {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 700;
        color: var(--cm-text);
    }
    .cm-title i {
        font-size: 17px;
        color: var(--cm-accent);
    }
    .cm-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: rgba(2, 132, 199, 0.12);
        color: var(--cm-accent);
    }
    .cm-pill.is-custom {
        background: rgba(217, 119, 6, 0.16);
        color: #b45309;
    }
    .cm-box.is-dark .cm-pill.is-custom,
    html.mapos-theme-dark .cm-box .cm-pill.is-custom {
        color: #fbbf24;
    }
    .cm-kpi-row {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
    }
    .cm-kpi {
        background: var(--cm-card);
        border: 1px solid var(--cm-border);
        border-radius: 8px;
        padding: 8px 10px;
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }
    .cm-kpi small {
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--cm-muted);
    }
    .cm-kpi strong {
        font-size: 13.5px;
        font-weight: 800;
        color: var(--cm-text);
        word-break: break-word;
    }
    .cm-kpi strong.is-pos {
        color: var(--cm-pos);
    }
    .cm-obs-line {
        font-size: 12px;
        line-height: 1.4;
        color: var(--cm-muted);
        background: var(--cm-card);
        border: 1px dashed var(--cm-border);
        border-radius: 8px;
        padding: 8px 10px;
        word-break: break-word;
    }
    .cm-obs-line strong {
        color: var(--cm-text);
    }
    .cm-toggle-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 30px;
        padding: 0 10px;
        border-radius: 999px;
        border: 1px solid var(--cm-border);
        background: var(--cm-card);
        color: var(--cm-text);
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }
    .cm-toggle-btn:hover {
        border-color: var(--cm-accent);
        color: var(--cm-accent);
    }
    .cm-adjust-panel {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding-top: 8px;
        border-top: 1px dashed var(--cm-border);
    }
    .cm-check-line {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--cm-text);
        margin: 0;
        cursor: pointer;
    }
    .cm-check-line input {
        margin: 0 !important;
        width: 16px;
        height: 16px;
    }
    .cm-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .cm-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }
    .cm-field label {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--cm-muted);
        margin: 0;
    }
    .cm-field select,
    .cm-field input {
        width: 100% !important;
        height: 36px !important;
        margin: 0 !important;
        padding: 0 10px !important;
        border-radius: 8px !important;
        border: 1px solid var(--cm-border) !important;
        background: var(--cm-card) !important;
        color: var(--cm-text) !important;
    }
    @media (max-width: 680px) {
        .cm-kpi-row {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .cm-grid-3 {
            grid-template-columns: minmax(0, 1fr);
        }
    }
</style>

<div class="cm-box<?= $isDarkCm ? ' is-dark' : '' ?>" id="cmMovimentoBox">
    <div class="cm-head">
        <span class="cm-title">
            <i class="bx bx-user-check"></i> Comissão do Movimento
            <?php if ($hasVendCm) : ?>
                <span class="cm-pill"><?= $escCm($resCm['vendedor_nome'] ?? '') ?></span>
            <?php endif; ?>
            <?php if (! empty($resCm['regra_personalizada']) || $isPersCm) : ?>
                <span class="cm-pill is-custom">Regra ajustada</span>
            <?php endif; ?>
        </span>
        <?php if ($modoCm === 'form' && $permitirAjusteCm) : ?>
            <button type="button" class="cm-toggle-btn" id="cmToggleAdjustBtn" aria-expanded="<?= ($isPersCm || $comObsManualInit !== '') ? 'true' : 'false' ?>">
                <i class="bx bx-slider-alt"></i> Ajustar comissão
            </button>
        <?php endif; ?>
    </div>

    <?php if ($hasVendCm && (float) ($resCm['faturamento_liquido'] ?? 0) > 0) : ?>
        <div class="cm-kpi-row">
            <div class="cm-kpi">
                <small>Regra</small>
                <strong><?= $escCm($resCm['regra_texto'] ?? '—') ?></strong>
            </div>
            <div class="cm-kpi">
                <small>Lucro dos Itens</small>
                <strong><?= $fmtBrlCm($resCm['lucro_bruto'] ?? 0) ?></strong>
            </div>
            <div class="cm-kpi">
                <small>Comissão</small>
                <strong class="is-pos"><?= $fmtBrlCm($resCm['comissao_calculada'] ?? 0) ?></strong>
            </div>
            <div class="cm-kpi">
                <small><?= $abaterLucroCm ? 'Lucro Líquido Loja' : 'Lucro Sem Abatimento' ?></small>
                <strong class="<?= (float) ($resCm['lucro_liquido'] ?? 0) >= 0 ? 'is-pos' : '' ?>"><?= $fmtBrlCm($resCm['lucro_liquido'] ?? 0) ?></strong>
            </div>
        </div>
    <?php endif; ?>

    <?php if (trim($comObsVal) !== '') : ?>
        <div class="cm-obs-line">
            <strong>Observação da comissão:</strong> <?= $escCm($comObsVal) ?>
        </div>
    <?php endif; ?>

    <?php if ($modoCm === 'form' && $permitirAjusteCm) : ?>
        <div class="cm-adjust-panel" id="cmAdjustPanel" style="<?= ($isPersCm || $comObsManualInit !== '') ? '' : 'display:none;' ?>">
            <label class="cm-check-line">
                <input type="hidden" name="comissao_personalizada" value="0">
                <input type="checkbox" name="comissao_personalizada" id="cmPersonalizadaChk" value="1" <?= $isPersCm ? 'checked' : '' ?>>
                <span>Sobrescrever regra padrão do vendedor neste movimento</span>
            </label>

            <div class="cm-grid-3" id="cmOverrideFields" style="<?= $isPersCm ? '' : 'opacity:0.62;' ?>">
                <div class="cm-field">
                    <label for="cmTipo">Tipo</label>
                    <select id="cmTipo" name="comissao_tipo" <?= $isPersCm ? '' : 'disabled' ?>>
                        <option value="porcentagem" <?= $comTipoVal === 'porcentagem' ? 'selected' : '' ?>>Porcentagem</option>
                        <option value="valor" <?= $comTipoVal === 'valor' ? 'selected' : '' ?>>Valor Fixo por Unidade</option>
                    </select>
                </div>
                <div class="cm-field">
                    <label for="cmBase">Base de Cálculo</label>
                    <select id="cmBase" name="comissao_base" <?= $isPersCm ? '' : 'disabled' ?>>
                        <option value="lucro" <?= $comBaseVal === 'lucro' ? 'selected' : '' ?>>Somente sobre o Lucro</option>
                        <option value="total" <?= $comBaseVal === 'total' ? 'selected' : '' ?>>Valor Total do Item</option>
                    </select>
                </div>
                <div class="cm-field">
                    <label for="cmValor">Valor</label>
                    <input type="text" id="cmValor" name="comissao_valor" inputmode="<?= $comTipoVal === 'valor' ? 'numeric' : 'decimal' ?>" value="<?= $escCm($comValFmt) ?>" placeholder="<?= $comTipoVal === 'valor' ? '0,00' : '15' ?>" <?= $isPersCm ? '' : 'disabled' ?>>
                </div>
            </div>

            <div class="cm-field">
                <label for="cmObsManual">Observação da Comissão</label>
                <input type="text" id="cmObsManual" name="comissao_obs_manual" maxlength="255" value="<?= $escCm($comObsManualInit) ?>" placeholder="Deixe vazio para gerar automaticamente">
            </div>
        </div>
        <script>
        (function () {
            var btn = document.getElementById('cmToggleAdjustBtn');
            var panel = document.getElementById('cmAdjustPanel');
            var chk = document.getElementById('cmPersonalizadaChk');
            var wrap = document.getElementById('cmOverrideFields');
            if (btn && panel) {
                btn.addEventListener('click', function () {
                    var open = panel.style.display === 'none';
                    panel.style.display = open ? 'flex' : 'none';
                    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
            }
            if (chk && wrap) {
                var sync = function () {
                    var on = chk.checked;
                    wrap.style.opacity = on ? '1' : '0.62';
                    wrap.querySelectorAll('select, input').forEach(function (el) {
                        el.disabled = !on;
                    });
                };
                chk.addEventListener('change', sync);
                sync();
            }
            if (window.MaposMoneyInput) {
                var cmTipoEl = document.getElementById('cmTipo');
                var cmValorEl = document.getElementById('cmValor');
                if (cmValorEl && cmTipoEl) {
                    window.MaposMoneyInput.attach(cmValorEl, {
                        isPercent: function () {
                            return cmTipoEl.value !== 'valor';
                        }
                    });
                    cmTipoEl.addEventListener('change', function () {
                        window.MaposMoneyInput.switchMode(cmValorEl, cmTipoEl.value === 'valor' ? 'real' : 'porcento');
                    });
                }
            }
        })();
        </script>
    <?php endif; ?>
</div>
