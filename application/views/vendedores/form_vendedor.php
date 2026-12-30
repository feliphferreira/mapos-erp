<?php
$isDarkVendForm = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$isEdit = ! empty($result) && ! empty($result->id);
$vendNome = $isEdit ? (string) $result->nome : (string) set_value('nome', '');
$vendTel = $isEdit ? (string) ($result->telefone ?? '') : (string) set_value('telefone', '');
$vendEmail = $isEdit ? (string) ($result->email ?? '') : (string) set_value('email', '');
$vendUsuarioId = $isEdit ? (int) ($result->usuario_id ?? 0) : (int) set_value('usuario_id', 0);
$vendTipo = $isEdit ? (string) ($result->tipo_comissao ?? 'porcentagem') : (string) set_value('tipo_comissao', 'porcentagem');
$vendBase = $isEdit ? (string) ($result->base_comissao ?? 'lucro') : (string) set_value('base_comissao', 'lucro');
$vendValor = $isEdit ? number_format((float) ($result->valor_comissao ?? 0), 2, ',', '') : (string) set_value('valor_comissao', '20,00');
$vendProd = $isEdit ? ! empty($result->aplica_produtos) : true;
$vendServ = $isEdit ? ! empty($result->aplica_servicos) : true;
$vendAbateAvaria = $isEdit ? ! empty($result->descontar_avarias) : false;
$vendMetaTipo = $isEdit ? ((($result->meta_tipo ?? 'faturamento') === 'lucro') ? 'lucro' : 'faturamento') : 'faturamento';
$vendMetaValor = $isEdit ? number_format((float) ($result->meta_valor ?? 0), 2, ',', '.') : '0,00';
$metasAtivoForm = ! empty($metasAtivo);
$vendSituacao = $isEdit ? (int) ($result->situacao ?? 1) : 1;
$vendObs = $isEdit ? (string) ($result->observacoes ?? '') : (string) set_value('observacoes', '');
$usuariosLista = is_array($usuarios ?? null) ? $usuarios : [];
$formAction = $isEdit ? site_url('vendedores/editar/' . (int) $result->id) : site_url('vendedores/adicionar');
?>
<script src="<?= base_url('assets/js/jquery.mask.min.js') ?>"></script>
<style>
    .vf-root,
    .vf-root * {
        box-sizing: border-box;
    }
    .vf-root {
        --vf-surface: #ffffff;
        --vf-surface-soft: #f8fafc;
        --vf-border: #e2e8f0;
        --vf-text: #1e293b;
        --vf-muted: #64748b;
        --vf-accent: #0284c7;
        min-width: 0;
        max-width: 100%;
    }
    .vf-root.is-dark,
    html.mapos-theme-dark .vf-root {
        --vf-surface: #1e2433;
        --vf-surface-soft: #171b2b;
        --vf-border: #2f384c;
        --vf-text: #e2e8f0;
        --vf-muted: #94a3b8;
        --vf-accent: #38bdf8;
    }
    .vf-header {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0 0 12px 0;
        padding: 12px 14px;
        background: var(--vf-surface);
        border: 1px solid var(--vf-border);
        border-radius: 10px;
    }
    .vf-header i {
        font-size: 20px;
        color: var(--vf-accent);
    }
    .vf-header h5 {
        margin: 0 !important;
        padding: 0 !important;
        float: none !important;
        font-size: 15.5px;
        font-weight: 700;
        color: var(--vf-text);
    }
    .vf-error-box {
        margin: 0 0 12px 0;
        padding: 10px 14px;
        border-radius: 9px;
        border: 1px solid rgba(220, 38, 38, 0.35);
        background: rgba(220, 38, 38, 0.1);
        color: #b91c1c;
        font-size: 13px;
        font-weight: 600;
    }
    .vf-root.is-dark .vf-error-box,
    html.mapos-theme-dark .vf-error-box {
        color: #fca5a5;
        background: rgba(239, 68, 68, 0.16);
    }
    .vf-autofill-decoy {
        position: absolute;
        left: -9999px;
        top: -9999px;
        width: 1px;
        height: 1px;
        opacity: 0;
        overflow: hidden;
        pointer-events: none;
    }
    .vf-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    .vf-card {
        background: var(--vf-surface);
        border: 1px solid var(--vf-border);
        border-radius: 12px;
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        min-width: 0;
    }
    .vf-card-title {
        display: flex;
        align-items: center;
        gap: 7px;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--vf-border);
        font-size: 14px;
        font-weight: 800;
        color: var(--vf-text);
    }
    .vf-card-title i {
        font-size: 18px;
        color: var(--vf-accent);
    }
    .vf-row-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .vf-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }
    .vf-field label {
        font-size: 12px;
        font-weight: 700;
        color: var(--vf-text);
        margin: 0;
    }
    .vf-field input,
    .vf-field select,
    .vf-field textarea {
        width: 100% !important;
        margin: 0 !important;
        border-radius: 8px !important;
        box-sizing: border-box !important;
        border: 1px solid var(--vf-border);
        background: var(--vf-surface-soft);
        color: var(--vf-text);
    }
    .vf-field input,
    .vf-field select {
        height: 36px !important;
        padding: 0 10px !important;
    }
    .vf-field textarea {
        min-height: 76px;
        padding: 8px 10px;
        resize: vertical;
    }
    .vf-input-unit-wrap {
        display: grid;
        grid-template-columns: 42px minmax(0, 1fr);
        align-items: stretch;
        border: 1px solid var(--vf-border);
        border-radius: 8px;
        overflow: hidden;
        background: var(--vf-surface-soft);
    }
    .vf-unit-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12.5px;
        font-weight: 800;
        color: var(--vf-accent);
        background: rgba(14, 165, 233, 0.12);
        border-right: 1px solid var(--vf-border);
    }
    .vf-input-unit-wrap input {
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        background: transparent !important;
    }
    .vf-toggles-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .vf-toggle-item {
        display: flex !important;
        align-items: center;
        gap: 7px;
        padding: 9px 10px;
        border-radius: 8px;
        border: 1px solid var(--vf-border);
        background: var(--vf-surface-soft);
        color: var(--vf-text);
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        margin: 0 !important;
        min-width: 0;
    }
    .vf-toggle-item input {
        width: auto !important;
        height: auto !important;
        margin: 0 !important;
        flex: 0 0 auto;
    }
    .vf-sim-box {
        background: var(--vf-surface-soft);
        border: 1px dashed var(--vf-accent);
        border-radius: 10px;
        padding: 12px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .vf-sim-title {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--vf-accent);
    }
    .vf-sim-results {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .vf-sim-kpi {
        background: var(--vf-surface);
        border: 1px solid var(--vf-border);
        border-radius: 8px;
        padding: 8px 10px;
        text-align: center;
        min-width: 0;
    }
    .vf-sim-kpi small {
        display: block;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--vf-muted);
    }
    .vf-sim-kpi strong {
        display: block;
        font-size: 14px;
        font-weight: 800;
        color: var(--vf-text);
        margin-top: 2px;
    }
    .vf-sim-kpi.is-comissao strong {
        color: #16a34a;
    }
    .vf-root.is-dark .vf-sim-kpi.is-comissao strong,
    html.mapos-theme-dark .vf-sim-kpi.is-comissao strong {
        color: #4ade80;
    }
    .vf-footer-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        margin-top: 14px;
        padding: 14px;
        background: var(--vf-surface);
        border: 1px solid var(--vf-border);
        border-radius: 10px;
    }
    .vf-root .button.btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        height: 36px !important;
        min-height: 36px !important;
        min-width: 140px;
        margin: 0 !important;
        padding: 0 !important;
        border-radius: 8px !important;
        overflow: hidden;
    }
    .vf-root .button.btn .button__icon {
        flex: 0 0 auto !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: 100%;
        padding: 0 10px;
    }
    .vf-root .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 14px 0 6px;
    }
    @media (max-width: 900px) {
        .vf-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
    @media (max-width: 560px) {
        .vf-row-2,
        .vf-toggles-grid,
        .vf-sim-results {
            grid-template-columns: minmax(0, 1fr);
        }
        .vf-footer-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .vf-root .button.btn {
            width: 100% !important;
            min-width: 0 !important;
        }
    }
</style>

<div class="new122 vf-root<?= $isDarkVendForm ? ' is-dark' : '' ?>">
    <div class="vf-header">
        <i class="bx <?= $isEdit ? 'bx-edit' : 'bx-user-plus' ?>"></i>
        <h5><?= $isEdit ? 'Editar Vendedor #' . (int) $result->id : 'Novo Vendedor' ?></h5>
    </div>

    <?php if (! empty($custom_error)) : ?>
        <div class="vf-error-box"><?= $custom_error ?></div>
    <?php endif; ?>

    <form action="<?= $formAction ?>" method="post" autocomplete="off" id="formVendedor" style="margin:0;">
        <div class="vf-autofill-decoy" aria-hidden="true">
            <input type="text" tabindex="-1" autocomplete="username">
            <input type="password" tabindex="-1" autocomplete="current-password">
        </div>

        <div class="vf-grid">
            <div class="vf-card">
                <div class="vf-card-title"><i class="bx bx-id-card"></i> Dados do Vendedor</div>

                <div class="vf-field">
                    <label for="vend_nome">Nome <span style="color:#dc2626;">*</span></label>
                    <input type="text" id="vend_nome" name="nome" maxlength="150" required value="<?= htmlspecialchars($vendNome, ENT_QUOTES, 'UTF-8') ?>" autocomplete="off" data-lpignore="true">
                </div>

                <div class="vf-row-2">
                    <div class="vf-field">
                        <label for="vend_telefone">Telefone</label>
                        <input type="text" id="vend_telefone" name="telefone" maxlength="30" value="<?= htmlspecialchars($vendTel, ENT_QUOTES, 'UTF-8') ?>" placeholder="(00) 00000-0000" autocomplete="off">
                    </div>
                    <div class="vf-field">
                        <label for="vend_email">E-mail</label>
                        <input type="email" id="vend_email" name="email" maxlength="120" value="<?= htmlspecialchars($vendEmail, ENT_QUOTES, 'UTF-8') ?>" <?= $vendEmail === '' ? 'readonly data-autofill-guard="1"' : '' ?> data-initial-value="<?= htmlspecialchars($vendEmail, ENT_QUOTES, 'UTF-8') ?>" autocomplete="off" data-lpignore="true" data-1p-ignore="true">
                    </div>
                </div>

                <div class="vf-row-2">
                    <div class="vf-field">
                        <label for="vend_usuario_id">Vincular a Usuário</label>
                        <select id="vend_usuario_id" name="usuario_id">
                            <option value="0">Sem vínculo</option>
                            <?php foreach ($usuariosLista as $u) : ?>
                                <option value="<?= (int) $u->idUsuarios ?>" <?= $vendUsuarioId === (int) $u->idUsuarios ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $u->nome, ENT_QUOTES, 'UTF-8') ?><?= (int) $u->situacao === 0 ? ' - Inativo' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="vf-field">
                        <label for="vend_situacao">Situação</label>
                        <select id="vend_situacao" name="situacao">
                            <option value="1" <?= $vendSituacao === 1 ? 'selected' : '' ?>>Ativo</option>
                            <option value="0" <?= $vendSituacao === 0 ? 'selected' : '' ?>>Inativo</option>
                        </select>
                    </div>
                </div>

                <div class="vf-field">
                    <label for="vend_obs">Observações</label>
                    <textarea id="vend_obs" name="observacoes" placeholder="Opcional"><?= htmlspecialchars($vendObs, ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
            </div>

            <div class="vf-card">
                <div class="vf-card-title"><i class="bx bx-calculator"></i> Regra de Comissão</div>

                <div class="vf-row-2">
                    <div class="vf-field">
                        <label for="vend_tipo_comissao">Tipo de Comissão</label>
                        <select id="vend_tipo_comissao" name="tipo_comissao">
                            <option value="porcentagem" <?= $vendTipo === 'porcentagem' ? 'selected' : '' ?>>Porcentagem</option>
                            <option value="valor" <?= $vendTipo === 'valor' ? 'selected' : '' ?>>Valor Fixo por Unidade</option>
                        </select>
                    </div>
                    <div class="vf-field">
                        <label for="vend_base_comissao">Base de Cálculo</label>
                        <select id="vend_base_comissao" name="base_comissao">
                            <option value="lucro" <?= $vendBase === 'lucro' ? 'selected' : '' ?>>Somente sobre o Lucro</option>
                            <option value="total" <?= $vendBase === 'total' ? 'selected' : '' ?>>Valor Total do Item</option>
                        </select>
                    </div>
                </div>

                <div class="vf-field">
                    <label for="vend_valor_comissao">Valor da Comissão</label>
                    <div class="vf-input-unit-wrap">
                        <span class="vf-unit-badge" id="vfUnitBadge"><?= $vendTipo === 'valor' ? 'R$' : '%' ?></span>
                        <input type="text" id="vend_valor_comissao" name="valor_comissao" inputmode="<?= $vendTipo === 'valor' ? 'numeric' : 'decimal' ?>" required value="<?= htmlspecialchars($vendValor, ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= $vendTipo === 'valor' ? '0,00' : '20,00' ?>">
                    </div>
                </div>

                <div class="vf-field">
                    <label>Aplicar Comissão Em</label>
                    <div class="vf-toggles-grid">
                        <label class="vf-toggle-item">
                            <input type="checkbox" name="aplica_produtos" value="1" <?= $vendProd ? 'checked' : '' ?>>
                            <span>Produtos</span>
                        </label>
                        <label class="vf-toggle-item">
                            <input type="checkbox" name="aplica_servicos" value="1" <?= $vendServ ? 'checked' : '' ?>>
                            <span>Serviços</span>
                        </label>
                        <label class="vf-toggle-item">
                            <input type="checkbox" name="descontar_avarias" value="1" <?= $vendAbateAvaria ? 'checked' : '' ?>>
                            <span>Abater Avarias</span>
                        </label>
                    </div>
                </div>

                <?php if ($metasAtivoForm) : ?>
                <div class="vf-row-2">
                    <div class="vf-field">
                        <label for="vend_meta_tipo">Meta Mensal Sobre</label>
                        <select id="vend_meta_tipo" name="meta_tipo">
                            <option value="faturamento" <?= $vendMetaTipo === 'faturamento' ? 'selected' : '' ?>>Faturamento Líquido</option>
                            <option value="lucro" <?= $vendMetaTipo === 'lucro' ? 'selected' : '' ?>>Lucro dos Itens</option>
                        </select>
                    </div>
                    <div class="vf-field">
                        <label for="vend_meta_valor">Valor da Meta R$</label>
                        <input type="text" id="vend_meta_valor" name="meta_valor" inputmode="numeric" value="<?= htmlspecialchars($vendMetaValor, ENT_QUOTES, 'UTF-8') ?>" placeholder="0,00">
                    </div>
                </div>
                <?php endif; ?>

                <div class="vf-sim-box">
                    <div class="vf-sim-title"><i class="bx bx-show"></i> Simulador de Comissão</div>
                    <div class="vf-row-2">
                        <div class="vf-field">
                            <label for="vfSimCusto">Custo R$</label>
                            <input type="text" id="vfSimCusto" value="20,00" inputmode="numeric" placeholder="0,00">
                        </div>
                        <div class="vf-field">
                            <label for="vfSimVenda">Venda R$</label>
                            <input type="text" id="vfSimVenda" value="35,00" inputmode="numeric" placeholder="0,00">
                        </div>
                    </div>
                    <div class="vf-sim-results">
                        <div class="vf-sim-kpi">
                            <small>Lucro</small>
                            <strong id="vfSimLucro">R$ 15,00</strong>
                        </div>
                        <div class="vf-sim-kpi">
                            <small>Margem</small>
                            <strong id="vfSimMargem">42,9%</strong>
                        </div>
                        <div class="vf-sim-kpi is-comissao">
                            <small>Comissão</small>
                            <strong id="vfSimComissao">R$ 3,00</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="vf-footer-actions">
            <a href="<?= site_url('vendedores') ?>" class="button btn btn-warning">
                <span class="button__icon"><i class="bx bx-undo"></i></span>
                <span class="button__text2">Voltar</span>
            </a>
            <button type="submit" class="button btn btn-success">
                <span class="button__icon"><i class="bx bx-save"></i></span>
                <span class="button__text2">Salvar</span>
            </button>
        </div>
    </form>
</div>

<script type="text/javascript">
$(document).ready(function () {
    // Anti-autofill guard em e-mail vazio
    var $email = $('#vend_email');
    if ($email.length && $email.attr('data-autofill-guard') === '1') {
        $email.on('pointerdown mousedown touchstart keydown focus', function () {
            if ($email.prop('readonly')) {
                $email.prop('readonly', false);
            }
        });
        $email.on('input', function () {
            $email.attr('data-user-edited', '1');
        });
        [0, 150, 500].forEach(function (ms) {
            setTimeout(function () {
                if ($email.attr('data-user-edited') !== '1' && $email.val() !== ($email.attr('data-initial-value') || '')) {
                    $email.val($email.attr('data-initial-value') || '');
                }
            }, ms);
        });
    }

    var spMask = function (val) {
        return val.replace(/\D/g, '').length === 11 ? '(00) 00000-0000' : '(00) 0000-00009';
    };
    $('#vend_telefone').mask(spMask, {
        onKeyPress: function (val, e, field, options) {
            field.mask(spMask.apply({}, arguments), options);
        }
    });

    function parseNum(str) {
        if (window.MaposMoneyInput && typeof window.MaposMoneyInput.parse === 'function') {
            return window.MaposMoneyInput.parse(str);
        }
        var s = String(str || '').trim().replace(/[^\d,.\-]/g, '');
        if (!s || s === '-') return 0;
        if (s.indexOf(',') !== -1 && s.indexOf('.') !== -1) {
            if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
                s = s.replace(/\./g, '').replace(',', '.');
            } else {
                s = s.replace(/,/g, '');
            }
        } else if (s.indexOf(',') !== -1) {
            s = s.replace(',', '.');
        }
        var n = parseFloat(s);
        return isNaN(n) ? 0 : n;
    }

    if (window.MaposMoneyInput) {
        window.MaposMoneyInput.attach('#vend_meta_valor, #vfSimCusto, #vfSimVenda');
        window.MaposMoneyInput.attach('#vend_valor_comissao', {
            isPercent: function () {
                return $('#vend_tipo_comissao').val() !== 'valor';
            }
        });
        $('#vend_tipo_comissao').on('change', function () {
            window.MaposMoneyInput.switchMode('#vend_valor_comissao', $(this).val() === 'valor' ? 'real' : 'porcento');
        });
    }

    function fmtBRL(n) {
        return 'R$ ' + Number(n || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function atualizarSimulador() {
        var tipo = $('#vend_tipo_comissao').val();
        var base = $('#vend_base_comissao').val();
        var taxa = Math.max(0, parseNum($('#vend_valor_comissao').val()));
        var custo = Math.max(0, parseNum($('#vfSimCusto').val()));
        var venda = Math.max(0, parseNum($('#vfSimVenda').val()));
        var lucro = venda - custo;
        var margem = venda > 0 ? (lucro / venda) * 100 : 0;

        $('#vfUnitBadge').text(tipo === 'valor' ? 'R$' : '%');

        var comissao = 0;
        if (tipo === 'valor') {
            comissao = (base === 'lucro') ? (lucro > 0.004 ? taxa : 0) : taxa;
        } else {
            var valorBase = (base === 'lucro') ? Math.max(0, lucro) : Math.max(0, venda);
            comissao = valorBase * (taxa / 100);
        }

        $('#vfSimLucro').text(fmtBRL(lucro));
        $('#vfSimMargem').text(margem.toLocaleString('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + '%');
        $('#vfSimComissao').text(fmtBRL(comissao));
    }

    $('#vend_tipo_comissao, #vend_base_comissao, #vend_valor_comissao, #vfSimCusto, #vfSimVenda').on('input change', atualizarSimulador);
    atualizarSimulador();
});
</script>
