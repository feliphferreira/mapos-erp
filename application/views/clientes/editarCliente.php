<?php
$cli = isset($result) && is_object($result) ? $result : new stdClass();
$idCli = (int) ($cli->idClientes ?? $this->uri->segment(3));
$isDarkCli = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);

$decField = static function ($key) use ($cli) {
    $raw = set_value($key, html_entity_decode((string) ($cli->{$key} ?? ''), ENT_QUOTES, 'UTF-8'));
    return html_entity_decode((string) $raw, ENT_QUOTES, 'UTF-8');
};

$docVal = $decField('documento');
$nomeVal = $decField('nomeCliente');
$contatoVal = $decField('contato');
$celularVal = $decField('celular');
$telefoneVal = $decField('telefone');
$emailVal = $decField('email');
$cepVal = $decField('cep');
$ruaVal = $decField('rua');
$numeroVal = $decField('numero');
$complementoVal = $decField('complemento');
$bairroVal = $decField('bairro');
$cidadeVal = $decField('cidade');
$estadoVal = strtoupper(trim($decField('estado')));
$fornecedorChecked = ! empty($_POST) ? ! empty($_POST['fornecedor']) : ((int) ($cli->fornecedor ?? 0) === 1);
$celDigits = preg_replace('/\D/', '', $celularVal);
$waDigits = (strlen($celDigits) === 10 || strlen($celDigits) === 11) ? ('55' . $celDigits) : $celDigits;
?>
<script src="<?php echo base_url() ?>assets/js/jquery.mask.min.js"></script>
<script src="<?php echo base_url() ?>assets/js/sweetalert2.all.min.js"></script>
<script src="<?php echo base_url() ?>assets/js/funcoes.js?v=<?= @filemtime(FCPATH . 'assets/js/funcoes.js') ?: '1'; ?>"></script>
<style>
    .cli-form-shell {
        --cli-surface: #ffffff;
        --cli-card-bg: #f8fafc;
        --cli-border: rgba(148, 163, 184, 0.36);
        --cli-text: #0f172a;
        --cli-muted: #64748b;
        --cli-input-bg: #ffffff;
        --cli-input-border: #cbd5e1;
        color: var(--cli-text);
    }
    html.mapos-theme-dark .cli-form-shell,
    .cli-form-shell.is-dark {
        --cli-surface: #1e293b;
        --cli-card-bg: rgba(15, 23, 42, 0.52);
        --cli-border: rgba(148, 163, 184, 0.24);
        --cli-text: #f1f5f9;
        --cli-muted: #94a3b8;
        --cli-input-bg: #0f172a;
        --cli-input-border: rgba(148, 163, 184, 0.32);
    }
    .cli-form-shell .widget-box {
        background: var(--cli-surface);
        border: 1px solid var(--cli-border);
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
    }
    .cli-form-shell .widget-title.cli-head {
        display: flex !important;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 0 !important;
        padding: 10px 14px !important;
        height: auto !important;
        min-height: 44px;
        border-bottom: 1px solid var(--cli-border);
        box-sizing: border-box;
    }
    .cli-head-left {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
    }
    .cli-form-shell .widget-title.cli-head .icon {
        float: none !important;
        border-right: none !important;
        padding: 0 !important;
        opacity: 0.9;
    }
    .cli-form-shell .widget-title.cli-head h5 {
        float: none !important;
        margin: 0 !important;
        padding: 0 !important;
        font-size: 16px !important;
        font-weight: 700 !important;
        line-height: 1.3 !important;
        text-align: left !important;
    }
    .cli-form-body {
        padding: 16px !important;
        box-sizing: border-box;
    }
    .cli-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        align-items: start;
    }
    .cli-card {
        background: var(--cli-card-bg);
        border: 1px solid var(--cli-border);
        border-radius: 10px;
        padding: 14px 16px;
        box-sizing: border-box;
        min-width: 0;
    }
    .cli-card-title {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--cli-muted);
        margin: 0 0 12px 0;
        padding-bottom: 8px;
        border-bottom: 1px dashed var(--cli-border);
    }
    .cli-card-title-row {
        justify-content: space-between;
    }
    .cli-card-title-row > span {
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }
    .cli-btn-clear-addr {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        height: 24px;
        padding: 0 8px;
        border-radius: 999px;
        border: 1px solid var(--cli-border);
        background: transparent;
        color: var(--cli-muted);
        font-size: 11px;
        font-weight: 600;
        text-transform: none;
        letter-spacing: 0;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .cli-btn-clear-addr:hover {
        border-color: #dc2626;
        color: #dc2626;
        background: rgba(220, 38, 38, 0.08);
    }
    .cli-fields-stack {
        display: flex;
        flex-direction: column;
        gap: 11px;
    }
    .cli-pair-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        min-width: 0;
    }
    .cli-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
        margin: 0 !important;
    }
    .cli-field-label-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }
    .cli-doc-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        height: 20px;
        padding: 0 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        line-height: 1;
        background: rgba(148, 163, 184, 0.18);
        color: var(--cli-muted);
    }
    .cli-doc-badge.is-valid {
        background: rgba(22, 163, 74, 0.14);
        color: #15803d;
    }
    .cli-doc-badge.is-invalid {
        background: rgba(220, 38, 38, 0.14);
        color: #b91c1c;
    }
    html.mapos-theme-dark .cli-doc-badge.is-valid,
    .cli-form-shell.is-dark .cli-doc-badge.is-valid {
        background: rgba(34, 197, 94, 0.2);
        color: #86efac;
    }
    html.mapos-theme-dark .cli-doc-badge.is-invalid,
    .cli-form-shell.is-dark .cli-doc-badge.is-invalid {
        background: rgba(239, 68, 68, 0.2);
        color: #fca5a5;
    }
    .cli-field label {
        margin: 0 !important;
        padding: 0 !important;
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.3;
        color: var(--cli-text);
        text-align: left !important;
        float: none !important;
        width: auto !important;
    }
    .cli-wa-quick {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 11px;
        font-weight: 700;
        color: #16a34a;
        text-decoration: none;
    }
    .cli-wa-quick:hover {
        text-decoration: underline;
    }
    .cli-field input[type="text"],
    .cli-field input[type="email"],
    .cli-field input[type="password"],
    .cli-field select {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        height: 36px !important;
        min-height: 36px !important;
        padding: 6px 10px !important;
        margin: 0 !important;
        border-radius: 7px !important;
        border: 1px solid var(--cli-input-border) !important;
        background: var(--cli-input-bg) !important;
        color: var(--cli-text) !important;
        font-size: 13px !important;
        box-sizing: border-box !important;
        box-shadow: none !important;
    }
    .cli-field input:focus,
    .cli-field select:focus {
        border-color: #0284c7 !important;
        outline: none !important;
        box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.16) !important;
    }
    .cli-field.error input,
    .cli-field.error select {
        border-color: #dc2626 !important;
    }
    .cli-field .help-inline {
        margin: 2px 0 0 0 !important;
        padding: 0 !important;
        font-size: 11.5px !important;
        font-weight: 600;
        color: #dc2626 !important;
    }
    .cli-inline-group {
        display: flex;
        align-items: stretch;
        gap: 8px;
        min-width: 0;
    }
    .cli-inline-group input {
        flex: 1 1 auto !important;
    }
    .cli-btn-lookup {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 36px;
        padding: 0 12px;
        border-radius: 7px;
        border: 1px solid #0284c7;
        background: #0284c7;
        color: #ffffff;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        box-sizing: border-box;
        transition: background 0.15s ease;
    }
    .cli-btn-lookup:hover {
        background: #0369a1;
        border-color: #0369a1;
    }
    .cli-pass-wrap {
        position: relative;
        display: flex;
        align-items: center;
        min-width: 0;
    }
    .cli-pass-wrap input {
        padding-right: 38px !important;
    }
    .cli-pass-toggle {
        position: absolute;
        right: 4px;
        top: 50%;
        transform: translateY(-50%);
        width: 28px;
        height: 28px;
        border: none;
        background: transparent;
        color: var(--cli-muted);
        border-radius: 5px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
    }
    .cli-pass-toggle:hover {
        background: rgba(148, 163, 184, 0.18);
        color: var(--cli-text);
    }
    .cli-toggle-card {
        display: flex !important;
        align-items: center !important;
        gap: 9px;
        padding: 9px 12px !important;
        border-radius: 8px;
        border: 1px solid var(--cli-border);
        background: var(--cli-input-bg);
        cursor: pointer;
        user-select: none;
        margin-top: 2px !important;
        box-sizing: border-box;
    }
    .cli-toggle-card input[type="checkbox"] {
        margin: 0 !important;
        width: 16px !important;
        height: 16px !important;
        flex-shrink: 0;
    }
    .cli-toggle-card span {
        font-size: 13px;
        font-weight: 600;
        color: var(--cli-text);
    }
    .cli-dup-warn {
        display: none;
        margin-top: 3px;
        padding: 5px 8px;
        border-radius: 6px;
        background: rgba(245, 158, 11, 0.14);
        border: 1px solid rgba(217, 119, 6, 0.45);
        color: #b45309;
        font-size: 11.5px;
        font-weight: 600;
        line-height: 1.35;
    }
    html.mapos-theme-dark .cli-dup-warn,
    .cli-form-shell.is-dark .cli-dup-warn {
        background: rgba(245, 158, 11, 0.18);
        color: #fde68a;
    }
    .cli-dup-warn a {
        color: inherit;
        text-decoration: underline;
        margin-left: 5px;
    }
    .cli-form-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid var(--cli-border);
    }
    .cli-form-actions .button.btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        height: 36px !important;
        min-width: 130px;
        margin: 0 !important;
        padding: 0 !important;
        box-sizing: border-box !important;
    }
    .cli-form-actions .button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100% !important;
        padding: 0 11px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .cli-form-actions .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        height: 100% !important;
        padding: 0 14px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        white-space: nowrap !important;
    }
    .cli-autofill-decoy {
        position: absolute !important;
        left: -9999px !important;
        top: -9999px !important;
        width: 1px !important;
        height: 1px !important;
        overflow: hidden !important;
        opacity: 0 !important;
        pointer-events: none !important;
    }
    @media (max-width: 960px) {
        .cli-form-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 12px;
        }
    }
    @media (max-width: 680px) {
        .cli-form-body {
            padding: 12px !important;
        }
        .cli-card {
            padding: 12px;
        }
    }
    @media (max-width: 520px) {
        .cli-inline-group {
            flex-direction: column;
            align-items: stretch;
        }
        .cli-btn-lookup {
            width: 100%;
        }
        .cli-pair-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .cli-form-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .cli-form-actions .button.btn {
            width: 100% !important;
            min-width: 0 !important;
        }
    }
</style>

<div class="new122 cli-form-shell<?= $isDarkCli ? ' is-dark' : '' ?>">
    <div class="widget-box">
        <div class="widget-title cli-head">
            <div class="cli-head-left">
                <span class="icon"><i class="fas fa-user-edit"></i></span>
                <h5>Editar Cliente #<?= $idCli ?></h5>
            </div>
        </div>

        <div class="cli-form-body">
            <?php if (! empty($custom_error)) : ?>
                <div class="alert alert-danger" style="margin-bottom:14px;"><?php echo $custom_error; ?></div>
            <?php endif; ?>

            <form action="<?php echo current_url(); ?>" id="formCliente" method="post" autocomplete="off">
                <?php echo form_hidden('idClientes', $idCli); ?>
                <div class="cli-autofill-decoy" aria-hidden="true">
                    <input type="text" tabindex="-1" autocomplete="username" value="" />
                    <input type="password" tabindex="-1" autocomplete="current-password" value="" />
                </div>

                <div class="cli-form-grid">
                    <section class="cli-card">
                        <h6 class="cli-card-title"><i class="bx bx-id-card"></i> Dados do Cliente</h6>
                        <div class="cli-fields-stack">
                            <div class="control-group cli-field">
                                <div class="cli-field-label-row">
                                    <label for="documento">CPF / CNPJ</label>
                                    <span id="cliDocTypeBadge" class="cli-doc-badge" style="display:none;"></span>
                                </div>
                                <div class="cli-inline-group">
                                    <input id="documento" class="cpfcnpj" type="text" name="documento"
                                        value="<?= htmlspecialchars($docVal, ENT_QUOTES, 'UTF-8') ?>"
                                        data-initial-value="<?= htmlspecialchars($docVal, ENT_QUOTES, 'UTF-8') ?>"
                                        autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                                    <button id="buscar_info_cnpj" class="cli-btn-lookup" type="button">
                                        <i class="bx bx-search"></i> Buscar CNPJ
                                    </button>
                                </div>
                                <div id="cliDocDupWarn" class="cli-dup-warn"></div>
                            </div>

                            <div class="control-group cli-field">
                                <label for="nomeCliente">Nome / Razão Social <span class="required">*</span></label>
                                <input id="nomeCliente" type="text" name="nomeCliente"
                                    value="<?= htmlspecialchars($nomeVal, ENT_QUOTES, 'UTF-8') ?>"
                                    data-initial-value="<?= htmlspecialchars($nomeVal, ENT_QUOTES, 'UTF-8') ?>"
                                    autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                            </div>

                            <div class="control-group cli-field">
                                <label for="contato">Contato</label>
                                <input id="contato" class="contato" type="text" name="contato"
                                    value="<?= htmlspecialchars($contatoVal, ENT_QUOTES, 'UTF-8') ?>"
                                    data-initial-value="<?= htmlspecialchars($contatoVal, ENT_QUOTES, 'UTF-8') ?>"
                                    autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                            </div>

                            <div class="cli-pair-grid">
                                <div class="control-group cli-field">
                                    <div class="cli-field-label-row">
                                        <label for="celular">Celular</label>
                                        <?php if (strlen($waDigits) >= 10) : ?>
                                            <a href="https://wa.me/<?= htmlspecialchars($waDigits, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="cli-wa-quick" title="Abrir conversa no WhatsApp">
                                                <i class="bx bxl-whatsapp"></i> WhatsApp
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                    <input id="celular" type="text" name="celular"
                                        value="<?= htmlspecialchars($celularVal, ENT_QUOTES, 'UTF-8') ?>"
                                        data-initial-value="<?= htmlspecialchars($celularVal, ENT_QUOTES, 'UTF-8') ?>"
                                        autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                                </div>
                                <div class="control-group cli-field">
                                    <label for="telefone">Telefone Fixo</label>
                                    <input id="telefone" type="text" name="telefone"
                                        value="<?= htmlspecialchars($telefoneVal, ENT_QUOTES, 'UTF-8') ?>"
                                        data-initial-value="<?= htmlspecialchars($telefoneVal, ENT_QUOTES, 'UTF-8') ?>"
                                        autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                                </div>
                            </div>

                            <div class="control-group cli-field">
                                <label for="email">E-mail</label>
                                <input id="email" type="text" inputmode="email" name="email"
                                    value="<?= htmlspecialchars($emailVal, ENT_QUOTES, 'UTF-8') ?>"
                                    data-initial-value="<?= htmlspecialchars($emailVal, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $emailVal === '' ? 'readonly data-autofill-guard="1"' : '' ?>
                                    autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                                <div id="cliEmailDupWarn" class="cli-dup-warn"></div>
                            </div>

                            <div class="control-group cli-field">
                                <label for="senha">Senha</label>
                                <div class="cli-pass-wrap">
                                    <input id="senha" type="password" name="senha" value=""
                                        placeholder="Em branco mantém a senha atual"
                                        data-initial-value=""
                                        readonly data-autofill-guard="1"
                                        autocomplete="new-password" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                                    <button type="button" id="btnToggleSenhaCli" class="cli-pass-toggle" aria-label="Mostrar ou ocultar senha">
                                        <i class="bx bx-show"></i>
                                    </button>
                                </div>
                            </div>

                            <label class="cli-toggle-card" for="fornecedor">
                                <input type="checkbox" id="fornecedor" name="fornecedor" value="1"<?= $fornecedorChecked ? ' checked' : '' ?> />
                                <span>Cadastrar também como fornecedor</span>
                            </label>
                        </div>
                    </section>

                    <section class="cli-card">
                        <h6 class="cli-card-title cli-card-title-row">
                            <span><i class="bx bx-map-pin"></i> Endereço</span>
                            <button type="button" id="btnLimparEndereco" class="cli-btn-clear-addr" title="Limpar endereço">
                                <i class="bx bx-eraser"></i> Limpar
                            </button>
                        </h6>
                        <div class="cli-fields-stack">
                            <div class="control-group cli-field">
                                <label for="cep">CEP</label>
                                <div class="cli-inline-group">
                                    <input id="cep" type="text" name="cep"
                                        value="<?= htmlspecialchars($cepVal, ENT_QUOTES, 'UTF-8') ?>"
                                        data-initial-value="<?= htmlspecialchars($cepVal, ENT_QUOTES, 'UTF-8') ?>"
                                        autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                                    <button id="buscar_info_cep" class="cli-btn-lookup" type="button">
                                        <i class="bx bx-search"></i> Buscar CEP
                                    </button>
                                </div>
                            </div>

                            <div class="control-group cli-field">
                                <label for="rua">Rua / Logradouro</label>
                                <input id="rua" type="text" name="rua"
                                    value="<?= htmlspecialchars($ruaVal, ENT_QUOTES, 'UTF-8') ?>"
                                    data-initial-value="<?= htmlspecialchars($ruaVal, ENT_QUOTES, 'UTF-8') ?>"
                                    autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                            </div>

                            <div class="cli-pair-grid">
                                <div class="control-group cli-field">
                                    <label for="numero">Número</label>
                                    <input id="numero" type="text" name="numero"
                                        value="<?= htmlspecialchars($numeroVal, ENT_QUOTES, 'UTF-8') ?>"
                                        data-initial-value="<?= htmlspecialchars($numeroVal, ENT_QUOTES, 'UTF-8') ?>"
                                        autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                                </div>
                                <div class="control-group cli-field">
                                    <label for="complemento">Complemento</label>
                                    <input id="complemento" type="text" name="complemento"
                                        value="<?= htmlspecialchars($complementoVal, ENT_QUOTES, 'UTF-8') ?>"
                                        data-initial-value="<?= htmlspecialchars($complementoVal, ENT_QUOTES, 'UTF-8') ?>"
                                        autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                                </div>
                            </div>

                            <div class="control-group cli-field">
                                <label for="bairro">Bairro</label>
                                <input id="bairro" type="text" name="bairro"
                                    value="<?= htmlspecialchars($bairroVal, ENT_QUOTES, 'UTF-8') ?>"
                                    data-initial-value="<?= htmlspecialchars($bairroVal, ENT_QUOTES, 'UTF-8') ?>"
                                    autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                            </div>

                            <div class="cli-pair-grid">
                                <div class="control-group cli-field">
                                    <label for="cidade">Cidade</label>
                                    <input id="cidade" type="text" name="cidade"
                                        value="<?= htmlspecialchars($cidadeVal, ENT_QUOTES, 'UTF-8') ?>"
                                        data-initial-value="<?= htmlspecialchars($cidadeVal, ENT_QUOTES, 'UTF-8') ?>"
                                        autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                                </div>
                                <div class="control-group cli-field">
                                    <label for="estado">Estado</label>
                                    <select id="estado" name="estado" autocomplete="off" data-lpignore="true">
                                        <option value="">Selecione...</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <div class="cli-form-actions">
                    <a title="Voltar" class="button btn btn-warning" href="<?php echo site_url('clientes/gerenciar?focus_id=' . $idCli); ?>">
                        <span class="button__icon"><i class="bx bx-undo"></i></span>
                        <span class="button__text2">Voltar</span>
                    </a>
                    <button type="submit" class="button btn btn-primary" id="btnAtualizarCliente">
                        <span class="button__icon"><i class="bx bx-sync"></i></span>
                        <span class="button__text2">Atualizar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="<?php echo base_url() ?>assets/js/jquery.validate.js"></script>
<script type="text/javascript">
    $(document).ready(function () {
        var $form = $('#formCliente');
        var IGNORAR_ID = <?= $idCli ?>;
        var DUP_URL = '<?= site_url('clientes/verificar_duplicidade') ?>';
        var CLIENTE_URL = '<?= site_url('clientes/visualizar/') ?>';

        function limparAutofillIndevido() {
            $form.find('input[data-initial-value]').each(function () {
                var $el = $(this);
                if ($el.attr('data-user-edited') === '1') return;
                var initVal = String($el.attr('data-initial-value') || '');
                if ($el.val() !== initVal) {
                    $el.val(initVal);
                }
            });
        }

        function destravarCampo($el) {
            if ($el.attr('data-autofill-guard') === '1' && $el.prop('readonly')) {
                $el.prop('readonly', false).removeAttr('readonly');
            }
        }

        $form.on('pointerdown mousedown touchstart keydown', 'input[data-autofill-guard="1"]', function () {
            destravarCampo($(this));
        });
        $form.on('click', 'label[for]', function () {
            var fid = $(this).attr('for');
            if (fid) {
                destravarCampo($('#' + fid));
            }
        });
        $form.on('input change', 'input[data-initial-value]', function (e) {
            if (e.originalEvent) {
                $(this).attr('data-user-edited', '1');
            }
        });

        limparAutofillIndevido();
        setTimeout(limparAutofillIndevido, 120);
        setTimeout(limparAutofillIndevido, 450);
        setTimeout(limparAutofillIndevido, 1000);
        $(window).on('pageshow', limparAutofillIndevido);

        $('#btnToggleSenhaCli').on('click', function () {
            var $inp = $('#senha');
            var $icon = $(this).find('i');
            if ($inp.attr('type') === 'password') {
                $inp.attr('type', 'text');
                $icon.removeClass('bx-show').addClass('bx-hide');
            } else {
                $inp.attr('type', 'password');
                $icon.removeClass('bx-hide').addClass('bx-show');
            }
        });

        var dupTimers = {};
        function checarDuplicidade(campo, $input, $warnBox) {
            clearTimeout(dupTimers[campo]);
            var valor = $.trim($input.val() || '');
            if (valor === '') {
                $warnBox.hide().empty();
                return;
            }
            dupTimers[campo] = setTimeout(function () {
                $.ajax({
                    url: DUP_URL,
                    type: 'GET',
                    dataType: 'json',
                    cache: false,
                    data: { campo: campo, valor: valor, ignorar_id: IGNORAR_ID, _: Date.now() }
                }).done(function (resp) {
                    if (resp && resp.result && resp.duplicado) {
                        var safeMsg = $('<div>').text(resp.message || 'Registro já cadastrado.').html();
                        var linkHtml = resp.cliente_id
                            ? '<a href="' + CLIENTE_URL + encodeURIComponent(resp.cliente_id) + '" target="_blank">Ver cadastro</a>'
                            : '';
                        $warnBox.html('<i class="bx bx-error-circle"></i> ' + safeMsg + linkHtml).show();
                    } else {
                        $warnBox.hide().empty();
                    }
                });
            }, 250);
        }

        $('#email').on('blur input', function () {
            if ($(this).attr('data-user-edited') === '1' || $.trim($(this).val()) !== '') {
                checarDuplicidade('email', $(this), $('#cliEmailDupWarn'));
            } else {
                $('#cliEmailDupWarn').hide().empty();
            }
        });
        function validarCpfLocal(cpfDigits) {
            if (!/^\d{11}$/.test(cpfDigits) || /^(\d)\1{10}$/.test(cpfDigits)) {
                return false;
            }
            for (var t = 9; t < 11; t++) {
                var soma = 0;
                for (var c = 0; c < t; c++) {
                    soma += parseInt(cpfDigits.charAt(c), 10) * ((t + 1) - c);
                }
                var dig = ((10 * soma) % 11) % 10;
                if (parseInt(cpfDigits.charAt(t), 10) !== dig) {
                    return false;
                }
            }
            return true;
        }

        function atualizarBadgeDocumento() {
            var $badge = $('#cliDocTypeBadge');
            var raw = String($('#documento').val() || '');
            var clean = raw.toUpperCase().replace(/[^0-9A-Z]/g, '');
            if (!clean) {
                $badge.hide().removeClass('is-valid is-invalid').text('');
                return;
            }
            $badge.removeClass('is-valid is-invalid');
            var temLetra = /[A-Z]/.test(clean);
            if (!temLetra && clean.length <= 11) {
                if (clean.length < 11) {
                    $badge.text('CPF').show();
                } else if (validarCpfLocal(clean)) {
                    $badge.addClass('is-valid').text('CPF válido').show();
                } else {
                    $badge.addClass('is-invalid').text('CPF inválido').show();
                }
                return;
            }
            if (clean.length < 14) {
                $badge.text('CNPJ').show();
            } else if (typeof window.maposValidarCNPJ === 'function' && window.maposValidarCNPJ(clean)) {
                $badge.addClass('is-valid').text('CNPJ válido').show();
            } else {
                $badge.addClass('is-invalid').text('CNPJ inválido').show();
            }
        }

        $('#documento').on('blur input change', function () {
            atualizarBadgeDocumento();
            checarDuplicidade('documento', $(this), $('#cliDocDupWarn'));
        });
        atualizarBadgeDocumento();

        $('#btnLimparEndereco').on('click', function () {
            $('#cep, #rua, #numero, #complemento, #bairro, #cidade').val('').attr('data-user-edited', '1');
            $('#estado').val('');
        });

        $.getJSON('<?php echo base_url() ?>assets/json/estados.json', function (data) {
            var curState = <?php echo json_encode($estadoVal); ?>;
            if (data && Array.isArray(data.estados)) {
                for (var i = 0; i < data.estados.length; i++) {
                    $('#estado').append(new Option(data.estados[i].nome, data.estados[i].sigla));
                }
            }
            if (curState) {
                $('#estado').val(curState);
            }
        });

        $form.validate({
            rules: {
                nomeCliente: { required: true }
            },
            messages: {
                nomeCliente: { required: 'Campo obrigatório.' }
            },
            errorClass: 'help-inline',
            errorElement: 'span',
            highlight: function (element) {
                $(element).closest('.cli-field').addClass('error');
            },
            unhighlight: function (element) {
                $(element).closest('.cli-field').removeClass('error');
            },
            submitHandler: function (form) {
                limparAutofillIndevido();
                if ($('#senha').attr('data-user-edited') !== '1') {
                    $('#senha').val('');
                }
                form.submit();
            }
        });
    });
</script>
