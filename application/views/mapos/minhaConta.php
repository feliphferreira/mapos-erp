<?php
$isDarkMc = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$codRest = (int) ($codigos_restantes ?? 0);
$temaAtualLabel = (string) ($temas_disponiveis[$tema_sistema ?? 'default'] ?? ($tema_sistema ?? 'default'));
?>
<style>
    .mc-grid,
    .mc-grid * {
        box-sizing: border-box;
    }
    .mc-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        width: 100%;
    }
    .mc-col {
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .mc-grid .widget-box {
        margin: 0 !important;
        border-radius: 10px;
        overflow: hidden;
    }
    .mc-grid .widget-title {
        height: auto !important;
        min-height: 40px;
        display: flex;
        align-items: center;
        margin: 0 !important;
    }
    .mc-grid .widget-title .icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .mc-grid .widget-title h5 {
        float: none !important;
        line-height: 1.35 !important;
        padding: 9px 12px 9px 4px !important;
        margin: 0 !important;
    }
    .mc-card-inner {
        padding: 16px;
    }
    .img-user {
        bottom: 6px;
        right: 6px;
        padding: 6px;
        background: #d4d7df;
        color: #333649;
        border-radius: 50%;
        width: 28px;
        height: 28px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        opacity: 0.95;
        position: absolute;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.2);
    }
    .profileMC {
        margin-top: 0;
        display: flex;
        justify-content: center;
        margin-bottom: 14px;
    }
    section .profileMC .profile-img {
        border: 4px solid #e6e9f3;
        padding: 0;
        height: 100px;
        width: 100px;
        position: relative;
        border-radius: 50%;
        overflow: hidden;
    }
    section .profileMC .profile-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .mc-field .control-group {
        margin-bottom: 14px !important;
    }
    .mc-field label {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        margin-bottom: 5px;
    }
    .mc-field input[type="password"],
    .mc-field input[type="email"],
    .mc-field input[type="text"],
    .mc-field select {
        width: 100% !important;
        max-width: 100% !important;
        height: 38px !important;
        min-height: 38px;
        padding: 7px 11px !important;
        margin: 0 !important;
        border-radius: 7px !important;
        box-sizing: border-box !important;
    }
    .mc-pass-wrap {
        position: relative;
        width: 100%;
    }
    .mc-pass-wrap input {
        padding-right: 40px !important;
    }
    .mc-pass-toggle {
        position: absolute;
        right: 6px;
        top: 50%;
        transform: translateY(-50%);
        width: 28px;
        height: 28px;
        border: none;
        background: transparent;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 5px;
        cursor: pointer;
        padding: 0;
    }
    .mc-pass-toggle:hover {
        color: #0f172a;
        background: rgba(148, 163, 184, 0.15);
    }
    .mc-field span.help-inline {
        display: block;
        margin: 4px 0 0 0 !important;
        padding: 0 !important;
        font-size: 11.5px;
        line-height: 1.3;
    }
    .mc-current-email-box {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 11px;
        margin-bottom: 12px;
        border-radius: 7px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        font-size: 12.5px;
        color: #334155;
        word-break: break-word;
    }
    .mc-current-email-box i {
        color: #2563eb;
        font-size: 16px;
        flex-shrink: 0;
    }
    .mc-pref-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }
    .mc-grid .button.btn,
    #modalImageUser .button.btn {
        display: inline-flex;
        align-items: center;
        justify-content: flex-start !important;
        height: 36px !important;
        min-height: 36px !important;
        line-height: 36px !important;
        margin: 0 !important;
        padding: 0 !important;
        border-radius: 7px !important;
        overflow: hidden;
        box-sizing: border-box !important;
    }
    .mc-grid .button.btn .button__icon,
    #modalImageUser .button.btn .button__icon {
        flex: 0 0 auto !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        padding: 0 10px;
    }
    .mc-grid .button.btn .button__text2,
    #modalImageUser .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 14px 0 4px;
        white-space: nowrap;
    }
    #modalImageUser .modal-footer {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    #modalImageUser .modal-footer::before,
    #modalImageUser .modal-footer::after {
        display: none !important;
        content: none !important;
    }
    .mc-autofill-decoy {
        position: absolute !important;
        left: -9999px !important;
        top: -9999px !important;
        width: 1px !important;
        height: 1px !important;
        overflow: hidden !important;
        opacity: 0 !important;
        pointer-events: none !important;
    }
    #modalImageUser .modal-footer .btn + .btn {
        margin-left: 0 !important;
    }

    /* Paridade de Tema Escuro */
    .mc-grid.is-dark .widget-box {
        background: #1e2433;
        border-color: #2f384c;
        color: #e2e8f0;
    }
    .mc-grid.is-dark .site-stats li {
        background: #273043 !important;
        border-color: #364158 !important;
        color: #f1f5f9 !important;
    }
    .mc-grid.is-dark .site-stats li strong {
        color: #f1f5f9 !important;
    }
    .mc-grid.is-dark .mc-current-email-box {
        background: #273043;
        border-color: #364158;
        color: #cbd5e1;
    }
    .mc-grid.is-dark .mc-current-email-box strong {
        color: #f8fafc;
    }
    .mc-grid.is-dark .mc-field input[type="password"],
    .mc-grid.is-dark .mc-field input[type="email"],
    .mc-grid.is-dark .mc-field input[type="text"],
    .mc-grid.is-dark .mc-field select {
        background: #141925 !important;
        border-color: #3b4761 !important;
        color: #f1f5f9 !important;
    }
    .mc-grid.is-dark .mc-pass-toggle {
        color: #94a3b8;
    }
    .mc-grid.is-dark .mc-pass-toggle:hover {
        color: #f8fafc;
        background: rgba(148, 163, 184, 0.2);
    }
    #modalImageUser.is-dark {
        background: #1e2433;
        border-color: #364158;
        color: #e2e8f0;
    }
    #modalImageUser.is-dark .modal-header,
    #modalImageUser.is-dark .modal-body,
    #modalImageUser.is-dark .modal-footer {
        background: #1e2433 !important;
        border-color: #2f384c !important;
        color: #e2e8f0 !important;
    }

    @media (max-width: 860px) {
        .mc-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
    @media (max-width: 520px) {
        .mc-card-inner {
            padding: 13px;
        }
        .mc-field .button.btn,
        .mc-pref-row .button.btn {
            width: 100%;
            justify-content: flex-start !important;
        }
        #modalImageUser .modal-footer {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(0, 1fr)) !important;
            gap: 8px !important;
        }
        #modalImageUser .modal-footer .button.btn {
            width: 100% !important;
            min-width: 0 !important;
            justify-content: flex-start !important;
        }
    }
</style>

<div class="mc-grid<?= $isDarkMc ? ' is-dark' : '' ?>">
    <div class="mc-col">
        <div class="widget-box">
            <div class="widget-title">
                <span class="icon"><i class="fas fa-user"></i></span>
                <h5>Minha Conta</h5>
            </div>
            <div class="widget-content mc-card-inner">
                <section>
                    <div class="profileMC">
                        <div class="profile-img">
                            <img src="<?= multilojas_user_image_url($usuario->url_image_user ?? '') ?>" alt="Avatar">
                            <a href="#modalImageUser" data-toggle="modal" role="button"><span class="tip-top img-user" title="Alterar Foto"><i class='bx bxs-camera'></i></span></a>
                        </div>
                    </div>
                </section>

                <ul class="site-stats" style="margin: 0;">
                    <li class="bg_ls span12" style="margin-left: 0"><strong>Nome: <?= htmlspecialchars((string) $usuario->nome, ENT_QUOTES, 'UTF-8'); ?></strong></li>
                    <li class="bg_lb span12" style="margin-left: 0"><strong>Telefone: <?= htmlspecialchars((string) $usuario->telefone, ENT_QUOTES, 'UTF-8'); ?></strong></li>
                    <li class="bg_lg span12" style="margin-left: 0"><strong id="mc-resumo-email">E-mail: <?= htmlspecialchars((string) $usuario->email, ENT_QUOTES, 'UTF-8'); ?></strong></li>
                    <li class="bg_lo span12" style="margin-left: 0"><strong>Nível: <?= htmlspecialchars((string) $usuario->permissao, ENT_QUOTES, 'UTF-8'); ?></strong></li>
                    <li class="bg_lh span12" style="margin-left: 0; border-bottom-left-radius: 9px; border-bottom-right-radius: 9px"><strong>Acesso expira em: <?= ! empty($usuario->dataExpiracao) ? date('d/m/Y', strtotime($usuario->dataExpiracao)) : '—'; ?></strong></li>
                </ul>
            </div>
        </div>

        <!-- Card Preferência de Tema Pessoal -->
        <div class="widget-box">
            <div class="widget-title">
                <span class="icon"><i class="bx bx-palette"></i></span>
                <h5>Tema Pessoal</h5>
            </div>
            <div class="widget-content mc-card-inner">
                <form action="<?= site_url('mapos/alterarTemaUsuario'); ?>" method="post" class="mc-field" style="margin: 0;">
                    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>" />
                    <div class="control-group">
                        <label for="tema_modo_usuario">Escolha o tema apenas para o seu usuário:</label>
                        <select id="tema_modo_usuario" name="tema_modo">
                            <option value="" <?= ($tema_usuario_atual ?? '') === '' ? 'selected' : ''; ?>>
                                Padrão do sistema — <?= htmlspecialchars($temaAtualLabel, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                            <?php foreach (($temas_disponiveis ?? []) as $chaveTema => $rotuloTema) : ?>
                                <option value="<?= htmlspecialchars($chaveTema, ENT_QUOTES, 'UTF-8'); ?>" <?= ($tema_usuario_atual ?? '') === $chaveTema ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($rotuloTema, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="button btn btn-info">
                        <span class="button__icon"><i class="bx bx-check"></i></span>
                        <span class="button__text2">Aplicar Tema</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Card Autenticação em Dois Fatores -->
        <div class="widget-box">
            <div class="widget-title">
                <span class="icon"><i class="bx bx-shield-quarter"></i></span>
                <h5>Autenticação em Dois Fatores</h5>
            </div>
            <div class="widget-content mc-card-inner">
                <div class="mc-pref-row">
                    <div>
                        <div style="margin-bottom: 5px;">
                            <strong>Status:</strong>
                            <?php if (! empty($dois_fatores_ativo)) : ?>
                                <span class="badge badge-success">Ativada</span>
                            <?php else : ?>
                                <span class="badge">Desativada</span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size: 12.5px; opacity: 0.85;">
                            <?php if (! empty($dois_fatores_ativo)) : ?>
                                Protegida por código TOTP — <?= $codRest === 1 ? '1 código de recuperação disponível.' : $codRest . ' códigos de recuperação disponíveis.'; ?>
                            <?php else : ?>
                                Adicione uma camada extra de segurança com aplicativo autenticador.
                            <?php endif; ?>
                        </div>
                    </div>
                    <a href="<?= site_url('mapos/doisFatores'); ?>" id="btnGerenciar2fa" class="button btn <?= ! empty($dois_fatores_ativo) ? 'btn-info' : 'btn-success'; ?>">
                        <span class="button__icon"><i class="bx bx-shield-quarter"></i></span>
                        <span class="button__text2"><?= ! empty($dois_fatores_ativo) ? 'Gerenciar' : 'Configurar'; ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="mc-col">
        <!-- Card Alterar E-mail -->
        <div class="widget-box">
            <div class="widget-title">
                <span class="icon"><i class="bx bx-envelope"></i></span>
                <h5>Alterar Meu E-mail</h5>
            </div>
            <div class="widget-content mc-card-inner">
                <div class="mc-current-email-box">
                    <i class="bx bx-at"></i>
                    <span>E-mail atual: <strong><?= htmlspecialchars((string) $usuario->email, ENT_QUOTES, 'UTF-8'); ?></strong></span>
                </div>
                <form id="formEmail" action="<?= site_url('mapos/alterarEmail'); ?>" method="post" class="mc-field" style="margin: 0;" autocomplete="off">
                    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>" />
                    <div class="mc-autofill-decoy" aria-hidden="true">
                        <input type="text" tabindex="-1" autocomplete="username" value="" />
                        <input type="password" tabindex="-1" autocomplete="current-password" value="" />
                    </div>
                    <div class="control-group">
                        <label for="novoEmail">Novo E-mail</label>
                        <input type="text" inputmode="email" id="novoEmail" name="novoEmail" value="" data-initial-value="" readonly data-autofill-guard="1" placeholder="Digite o novo e-mail de acesso" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                    </div>
                    <div class="control-group">
                        <label for="confirmarEmail">Confirmar Novo E-mail</label>
                        <input type="text" inputmode="email" id="confirmarEmail" name="confirmarEmail" value="" data-initial-value="" readonly data-autofill-guard="1" placeholder="Repita o novo e-mail" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                    </div>
                    <div class="control-group">
                        <label for="senhaAtualEmail">Senha Atual para Confirmar</label>
                        <div class="mc-pass-wrap">
                            <input type="password" id="senhaAtualEmail" name="senhaAtualEmail" value="" data-initial-value="" readonly data-autofill-guard="1" placeholder="Informe sua senha atual" autocomplete="new-password" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" />
                            <button type="button" class="mc-pass-toggle" data-target="#senhaAtualEmail" title="Mostrar ou ocultar senha" aria-label="Mostrar ou ocultar senha">
                                <i class="bx bx-show"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" id="btnSalvarEmailMc" class="button btn btn-info">
                        <span class="button__icon"><i class='bx bx-mail-send'></i></span>
                        <span class="button__text2">Alterar E-mail</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Card Alterar Senha -->
        <div class="widget-box">
            <div class="widget-title">
                <span class="icon"><i class="fas fa-lock"></i></span>
                <h5>Alterar Minha Senha</h5>
            </div>
            <div class="widget-content mc-card-inner">
                <form id="formSenha" action="<?= site_url('mapos/alterarSenha'); ?>" method="post" class="mc-field" style="margin: 0;">
                    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>" />
                    <div class="control-group">
                        <label for="oldSenha">Senha Atual</label>
                        <div class="mc-pass-wrap">
                            <input type="password" id="oldSenha" name="oldSenha" placeholder="Digite sua senha atual" autocomplete="current-password" />
                            <button type="button" class="mc-pass-toggle" data-target="#oldSenha" title="Mostrar ou ocultar senha" aria-label="Mostrar ou ocultar senha">
                                <i class="bx bx-show"></i>
                            </button>
                        </div>
                    </div>
                    <div class="control-group">
                        <label for="novaSenha">Nova Senha</label>
                        <div class="mc-pass-wrap">
                            <input type="password" id="novaSenha" name="novaSenha" placeholder="Mínimo de 6 caracteres" autocomplete="new-password" />
                            <button type="button" class="mc-pass-toggle" data-target="#novaSenha" title="Mostrar ou ocultar senha" aria-label="Mostrar ou ocultar senha">
                                <i class="bx bx-show"></i>
                            </button>
                        </div>
                    </div>
                    <div class="control-group">
                        <label for="confirmarSenha">Confirmar Nova Senha</label>
                        <div class="mc-pass-wrap">
                            <input type="password" id="confirmarSenha" name="confirmarSenha" placeholder="Repita a nova senha" autocomplete="new-password" />
                            <button type="button" class="mc-pass-toggle" data-target="#confirmarSenha" title="Mostrar ou ocultar senha" aria-label="Mostrar ou ocultar senha">
                                <i class="bx bx-show"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" id="btnSalvarSenhaMc" class="button btn btn-primary">
                        <span class="button__icon"><i class='bx bx-lock-alt'></i></span>
                        <span class="button__text2">Alterar Senha</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div id="modalImageUser" class="modal hide fade<?= $isDarkMc ? ' is-dark' : '' ?>" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <form action="<?= site_url('mapos/uploadUserImage'); ?>" id="formImageUser" enctype="multipart/form-data" method="post" class="form-horizontal" style="margin: 0;">
        <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>" />
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h3 id="myModalLabel">Atualizar Foto do Usuário</h3>
        </div>
        <div class="modal-body">
            <div class="alert alert-info">Selecione uma nova imagem de perfil. Tamanho indicado: 130 × 130 px.</div>
            <div class="control-group">
                <label for="userfile" class="control-label"><span class="required">Foto*</span></label>
                <div class="controls">
                    <input type="file" id="userfile" name="userfile" value="" />
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" id="btnCancelExcluir">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-primary">
                <span class="button__icon"><i class="bx bx-sync"></i></span>
                <span class="button__text2">Atualizar</span>
            </button>
        </div>
    </form>
</div>

<script src="<?= base_url() ?>assets/js/jquery.validate.js"></script>
<script type="text/javascript">
    $(document).ready(function() {
        var $formEmailMc = $('#formEmail');
        function limparAutofillEmailMc() {
            $formEmailMc.find('input[data-initial-value]').each(function() {
                var $el = $(this);
                if ($el.attr('data-user-edited') === '1') return;
                if ($el.val() !== '') {
                    $el.val('');
                }
            });
        }
        $formEmailMc.on('pointerdown mousedown touchstart keydown', 'input[data-autofill-guard="1"]', function() {
            $(this).prop('readonly', false).removeAttr('readonly');
        });
        $formEmailMc.on('click', 'label[for]', function() {
            var fid = $(this).attr('for');
            if (fid) $('#' + fid + '[data-autofill-guard="1"]').prop('readonly', false).removeAttr('readonly');
        });
        $formEmailMc.on('input change', 'input[data-initial-value]', function(e) {
            if (e.originalEvent) {
                $(this).attr('data-user-edited', '1');
            }
        });
        limparAutofillEmailMc();
        setTimeout(limparAutofillEmailMc, 120);
        setTimeout(limparAutofillEmailMc, 450);
        setTimeout(limparAutofillEmailMc, 1000);
        $(window).on('pageshow', limparAutofillEmailMc);

        $('.mc-pass-toggle').on('click', function() {
            var $btn = $(this);
            var $input = $($btn.data('target'));
            if (!$input.length) return;
            var showing = $input.attr('type') === 'text';
            $input.attr('type', showing ? 'password' : 'text');
            $btn.find('i').toggleClass('bx-show', showing).toggleClass('bx-hide', !showing);
        });

        $("#formImageUser").validate({
            rules: {
                userfile: { required: true }
            },
            messages: {
                userfile: { required: 'Campo obrigatório.' }
            },
            errorClass: "help-inline",
            errorElement: "span",
            highlight: function(element) {
                $(element).parents('.control-group').addClass('error').removeClass('success');
            },
            unhighlight: function(element) {
                $(element).parents('.control-group').removeClass('error').addClass('success');
            }
        });

        $('#formEmail').validate({
            rules: {
                novoEmail: { required: true, email: true },
                confirmarEmail: { required: true, email: true, equalTo: "#novoEmail" },
                senhaAtualEmail: { required: true }
            },
            messages: {
                novoEmail: {
                    required: 'Informe o novo e-mail.',
                    email: 'Informe um e-mail válido.'
                },
                confirmarEmail: {
                    required: 'Confirme o novo e-mail.',
                    email: 'Informe um e-mail válido.',
                    equalTo: 'Os e-mails não conferem.'
                },
                senhaAtualEmail: {
                    required: 'Informe sua senha atual para confirmar.'
                }
            },
            errorPlacement: function(error, element) {
                var $wrap = element.closest('.mc-pass-wrap');
                if ($wrap.length) {
                    error.insertAfter($wrap);
                } else {
                    error.insertAfter(element);
                }
            },
            errorClass: "help-inline",
            errorElement: "span",
            highlight: function(element) {
                $(element).parents('.control-group').addClass('error');
            },
            unhighlight: function(element) {
                $(element).parents('.control-group').removeClass('error').addClass('success');
            }
        });

        $('#formSenha').validate({
            rules: {
                oldSenha: { required: true },
                novaSenha: { required: true, minlength: 6 },
                confirmarSenha: { required: true, equalTo: "#novaSenha" }
            },
            messages: {
                oldSenha: { required: 'Informe a senha atual.' },
                novaSenha: {
                    required: 'Informe a nova senha.',
                    minlength: 'A nova senha deve ter no mínimo 6 caracteres.'
                },
                confirmarSenha: {
                    required: 'Confirme a nova senha.',
                    equalTo: 'As senhas não combinam.'
                }
            },
            errorPlacement: function(error, element) {
                var $wrap = element.closest('.mc-pass-wrap');
                if ($wrap.length) {
                    error.insertAfter($wrap);
                } else {
                    error.insertAfter(element);
                }
            },
            errorClass: "help-inline",
            errorElement: "span",
            highlight: function(element) {
                $(element).parents('.control-group').addClass('error');
            },
            unhighlight: function(element) {
                $(element).parents('.control-group').removeClass('error').addClass('success');
            }
        });
    });
</script>
