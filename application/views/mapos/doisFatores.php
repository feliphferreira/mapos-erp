<?php if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}
$ativo = ! empty($dois_fatores_ativo);
$codigosRestantes = (int) ($codigos_restantes ?? 0);
$novosCodigos = isset($novos_codigos) && is_array($novos_codigos) ? $novos_codigos : [];
$qrUri = (string) ($qr_data_uri ?? '');
$segredoFmt = (string) ($segredo_formatado ?? '');
$csrfNome = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<style>
    .tfa-wrap,
    .tfa-wrap * {
        box-sizing: border-box;
    }
    .tfa-wrap {
        max-width: 860px;
        width: 100%;
    }
    .tfa-wrap .widget-title {
        height: auto !important;
        min-height: 38px;
        display: flex;
        align-items: center;
    }
    .tfa-wrap .widget-title h5 {
        float: none !important;
        line-height: 1.35 !important;
        padding: 9px 12px 9px 4px !important;
        margin: 0 !important;
    }
    .tfa-grid {
        display: grid;
        grid-template-columns: minmax(0, 260px) minmax(0, 1fr);
        gap: 18px;
        align-items: start;
    }
    .tfa-qr-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
        padding: 14px;
        border: 1px solid rgba(148, 163, 184, 0.35);
        border-radius: 10px;
        background: #ffffff;
        color: #0f172a;
        text-align: center;
    }
    .tfa-qr-card img {
        width: 210px;
        max-width: 100%;
        height: auto;
        display: block;
    }
    .tfa-secret-box {
        width: 100%;
        padding: 8px 10px;
        border-radius: 8px;
        background: #f1f5f9;
        color: #0f172a;
        font-family: monospace;
        font-size: 12.5px;
        font-weight: 700;
        word-break: break-word;
        border: 1px dashed #cbd5e1;
    }
    .tfa-codes-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        margin: 12px 0;
    }
    .tfa-code-pill {
        padding: 7px 10px;
        border-radius: 7px;
        border: 1px solid rgba(148, 163, 184, 0.38);
        background: rgba(148, 163, 184, 0.12);
        font-family: monospace;
        font-size: 13.5px;
        font-weight: 700;
        text-align: center;
        letter-spacing: 0.04em;
    }
    .tfa-actions-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin-top: 14px;
    }
    .tfa-action-card {
        min-width: 0;
        border: 1px solid rgba(148, 163, 184, 0.32);
        border-radius: 10px;
        padding: 14px;
        background: rgba(148, 163, 184, 0.06);
    }
    .tfa-action-card h5 {
        margin: 0 0 8px 0;
        font-size: 14px;
        font-weight: 700;
    }
    .tfa-field input[type="text"],
    .tfa-field input[type="password"] {
        width: 100% !important;
        max-width: 100% !important;
        height: 36px;
        margin: 0 0 10px 0 !important;
    }
    .tfa-btn-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .tfa-btn-row .button.btn,
    .tfa-btn-row .btn {
        margin: 0 !important;
    }
    @media (max-width: 720px) {
        .tfa-grid,
        .tfa-actions-grid,
        .tfa-codes-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
</style>

<div class="widget-box tfa-wrap">
    <div class="widget-title" style="margin: 0;">
        <span class="icon"><i class="bx bx-shield-quarter"></i></span>
        <h5>Autenticação em Dois Fatores (2FA / TOTP)</h5>
    </div>
    <div class="widget-content" style="padding: 16px;">
        <div class="tfa-btn-row" style="justify-content: space-between; margin-bottom: 14px;">
            <div>
                <strong>Status atual:</strong>
                <?php if ($ativo) : ?>
                    <span class="badge badge-success" style="padding: 4px 10px;">Ativada</span>
                    <span style="margin-left: 8px; font-size: 12.5px; opacity: 0.85;">
                        <?= $codigosRestantes; ?> código(s) de recuperação restante(s)
                    </span>
                <?php else : ?>
                    <span class="badge" style="padding: 4px 10px;">Desativada</span>
                <?php endif; ?>
            </div>
            <a href="<?= site_url('mapos/minhaConta'); ?>" class="button btn btn-warning">
                <span class="button__icon"><i class="bx bx-undo"></i></span>
                <span class="button__text2">Voltar à Conta</span>
            </a>
        </div>

        <?php if (! empty($novosCodigos)) : ?>
            <div class="alert alert-success" style="border-radius: 8px;">
                <strong>Guarde seus códigos de recuperação em local seguro!</strong>
                Eles não serão exibidos novamente e cada um funciona uma única vez caso você perca o aplicativo autenticador.
                <div class="tfa-codes-grid" id="tfaRecoveryList">
                    <?php foreach ($novosCodigos as $cod) : ?>
                        <div class="tfa-code-pill"><?= htmlspecialchars($cod, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endforeach; ?>
                </div>
                <button type="button" id="btnCopiarCodigos2fa" class="btn btn-small btn-info">
                    <i class="bx bx-copy"></i> Copiar todos os códigos
                </button>
            </div>
        <?php endif; ?>

        <?php if (! $ativo) : ?>
            <div class="tfa-grid">
                <div class="tfa-qr-card">
                    <?php if ($qrUri !== '') : ?>
                        <img src="<?= htmlspecialchars($qrUri, ENT_QUOTES, 'UTF-8'); ?>" alt="QR Code 2FA TOTP" />
                    <?php else : ?>
                        <div class="alert alert-warning" style="margin: 0;">QR Code indisponível; use a chave manual abaixo.</div>
                    <?php endif; ?>
                    <div style="font-size: 11.5px; color: #475569;">Chave manual (Base32):</div>
                    <div class="tfa-secret-box" id="tfaManualSecret"><?= htmlspecialchars($segredoFmt, ENT_QUOTES, 'UTF-8'); ?></div>
                    <button type="button" id="btnCopiarChave2fa" class="btn btn-mini">
                        <i class="bx bx-copy"></i> Copiar chave
                    </button>
                </div>

                <div>
                    <h4 style="margin-top: 0;">Como ativar</h4>
                    <ol style="margin-left: 18px; line-height: 1.6;">
                        <li>Abra seu aplicativo autenticador (Google Authenticator, Authy, 1Password, Microsoft Authenticator).</li>
                        <li>Escaneie o QR Code ao lado ou digite a chave manual.</li>
                        <li>Informe abaixo o código de 6 dígitos gerado pelo aplicativo para concluir a ativação.</li>
                    </ol>

                    <form action="<?= site_url('mapos/ativarDoisFatores'); ?>" method="post" class="tfa-field" style="margin-top: 14px;">
                        <input type="hidden" name="<?= $csrfNome; ?>" value="<?= $csrfHash; ?>" />
                        <label for="codigo2faAtivar"><strong>Código de 6 dígitos:</strong></label>
                        <input id="codigo2faAtivar" type="text" name="codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="10" placeholder="000000" required />
                        <div class="tfa-btn-row">
                            <button type="submit" class="button btn btn-success">
                                <span class="button__icon"><i class="bx bx-check-shield"></i></span>
                                <span class="button__text2">Ativar 2FA</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php else : ?>
            <div class="tfa-actions-grid">
                <div class="tfa-action-card">
                    <h5><i class="bx bx-refresh"></i> Gerar Novos Códigos de Recuperação</h5>
                    <p style="font-size: 12.5px; opacity: 0.85;">Substitui todos os códigos antigos por 10 novos códigos de uso único.</p>
                    <form action="<?= site_url('mapos/gerarCodigosRecuperacao'); ?>" method="post" class="tfa-field" style="margin: 0;">
                        <input type="hidden" name="<?= $csrfNome; ?>" value="<?= $csrfHash; ?>" />
                        <label for="senhaRegenerar2fa">Confirme sua senha atual:</label>
                        <input id="senhaRegenerar2fa" type="password" name="senha" required />
                        <button type="submit" class="button btn btn-info">
                            <span class="button__icon"><i class="bx bx-key"></i></span>
                            <span class="button__text2">Gerar Novos Códigos</span>
                        </button>
                    </form>
                </div>

                <div class="tfa-action-card">
                    <h5><i class="bx bx-shield-x"></i> Desativar 2FA</h5>
                    <p style="font-size: 12.5px; opacity: 0.85;">Remove a verificação em duas etapas e apaga seus códigos de recuperação.</p>
                    <form action="<?= site_url('mapos/desativarDoisFatores'); ?>" method="post" class="tfa-field" style="margin: 0;">
                        <input type="hidden" name="<?= $csrfNome; ?>" value="<?= $csrfHash; ?>" />
                        <label for="senhaDesativar2fa">Confirme sua senha atual:</label>
                        <input id="senhaDesativar2fa" type="password" name="senha" required />
                        <button type="submit" class="button btn btn-danger">
                            <span class="button__icon"><i class="bx bx-shield-minus"></i></span>
                            <span class="button__text2">Desativar 2FA</span>
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script type="text/javascript">
(function() {
    function copiarTexto(texto, msgSucesso) {
        var done = function() {
            if (typeof window.showMaposToast === 'function') {
                window.showMaposToast(msgSucesso, 'success', 2000);
            }
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(texto).then(done).catch(function() {});
            return;
        }
        var ta = document.createElement('textarea');
        ta.value = texto;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
            done();
        } catch (e) {}
        document.body.removeChild(ta);
    }

    var btnChave = document.getElementById('btnCopiarChave2fa');
    if (btnChave) {
        btnChave.addEventListener('click', function() {
            var el = document.getElementById('tfaManualSecret');
            if (el) {
                copiarTexto(el.textContent.replace(/\s+/g, ''), 'Chave manual copiada!');
            }
        });
    }

    var btnCodigos = document.getElementById('btnCopiarCodigos2fa');
    if (btnCodigos) {
        btnCodigos.addEventListener('click', function() {
            var pills = document.querySelectorAll('#tfaRecoveryList .tfa-code-pill');
            var lista = [];
            for (var i = 0; i < pills.length; i++) {
                lista.push(pills[i].textContent.trim());
            }
            if (lista.length) {
                copiarTexto(lista.join('\n'), 'Códigos de recuperação copiados!');
            }
        });
    }
})();
</script>
