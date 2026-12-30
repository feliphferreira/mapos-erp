<?php
$isDarkForm = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$isEdit = ! empty($is_edit);
$src = $form_data ?? ($result ?? null);
$val = static fn (string $k, string $def = '') => (string) ($src && isset($src->{$k}) ? $src->{$k} : $def);
$esc = static fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$cssVer = @filemtime(FCPATH . 'assets/css/erp-acesso.css') ?: '1';

$dataExpRaw = $val('dataExpiracao');
if ($dataExpRaw === '0000-00-00') {
    $dataExpRaw = '';
}
$situacaoVal = $src && isset($src->situacao) ? (string) $src->situacao : '1';
$permSel = (int) ($src && isset($src->permissoes_id) ? $src->permissoes_id : 0);
$vendSel = (int) ($src && isset($src->vendedor_padrao_id) ? $src->vendedor_padrao_id : 0);
$emailInit = $val('email');
$temEndereco = ($val('cep') !== '' || $val('rua') !== '' || $val('cidade') !== '' || $val('bairro') !== '');
$temTotp = $isEdit && isset($result) && ! empty($result->totp_secreto);
$userId = $isEdit && isset($result) ? (int) $result->idUsuarios : 0;
$vendedores = $vendedores_lista ?? [];
$vinculos = $vinculos_resumo ?? [];
$meuId = (int) ($meu_id ?? 0);
$permCatalog = $perm_catalog ?? [];
$permProfilesMap = $perm_profiles_map ?? [];
$permCustomMap = $perm_custom_map ?? [];
$usuariosComOverrides = $usuarios_com_overrides ?? [];
$customCount = count($permCustomMap);
$copyOvrMap = [];
foreach ($usuariosComOverrides as $uo) {
    $decUo = Permission::decodeUserOverrides((string) ($uo->permissoes_custom ?? ''));
    if (! empty($decUo)) {
        $copyOvrMap[(int) $uo->idUsuarios] = [
            'nome' => (string) $uo->nome,
            'map' => $decUo,
        ];
    }
}
$ultLoginFmt = '';
$ultIpVal = '';
if ($isEdit && isset($result)) {
    $ulRaw = (string) ($result->ultimo_login ?? '');
    if ($ulRaw !== '' && $ulRaw !== '0000-00-00 00:00:00') {
        $ultLoginFmt = date('d/m/Y H:i', strtotime($ulRaw));
    }
    $ultIpVal = trim((string) ($result->ultimo_ip ?? ''));
}
$lockedDenyKeys = [];
if ($isEdit && $userId === 1) {
    $lockedDenyKeys = ['cUsuario', 'cPermissao'];
} elseif ($isEdit && $userId === $meuId) {
    $lockedDenyKeys = ['cUsuario'];
}
$perfilBaseAtual = $permProfilesMap[$permSel] ?? ($permProfilesMap[array_key_first($permProfilesMap) ?? 0] ?? []);
?>
<link rel="stylesheet" href="<?= base_url('assets/css/erp-acesso.css?v=' . $cssVer) ?>">
<script src="<?= base_url('assets/js/jquery.mask.min.js') ?>"></script>
<script src="<?= base_url('assets/js/funcoes.js?v=' . (@filemtime(FCPATH . 'assets/js/funcoes.js') ?: '1')) ?>"></script>

<div class="eac-root<?= $isDarkForm ? ' is-dark' : '' ?>">
    <div class="eac-header">
        <div class="eac-title-wrap">
            <span class="eac-title-icon"><i class="bx <?= $isEdit ? 'bx-user-check' : 'bx-user-plus' ?>"></i></span>
            <div>
                <h5><?= $isEdit ? 'Editar Usuário' : 'Novo Usuário' ?></h5>
                <div class="eac-title-sub">
                    <?= $isEdit ? ('#' . $userId . ' · ' . $esc($result->nome ?? '')) : 'Cadastre um acesso e vincule ao perfil desejado' ?>
                </div>
            </div>
        </div>
        <div class="eac-header-actions">
            <a href="<?= site_url('usuarios') ?>" class="button btn btn-warning is-solo">
                <span class="button__icon"><i class="bx bx-arrow-back"></i></span>
                <span class="button__text2">Voltar</span>
            </a>
        </div>
    </div>

    <?php if (! empty($custom_error)) : ?>
        <div class="eac-alert" role="alert">
            <i class="bx bx-error-circle"></i>
            <div><?= $custom_error ?></div>
        </div>
    <?php endif; ?>

    <form action="<?= current_url() ?>" id="formUsuarioErp" method="post" autocomplete="off">
        <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
        <?php if ($isEdit) : ?>
            <input type="hidden" name="idUsuarios" value="<?= $userId ?>">
        <?php endif; ?>

        <div class="eac-autofill-decoy" aria-hidden="true">
            <input type="text" tabindex="-1" autocomplete="username" value="">
            <input type="password" tabindex="-1" autocomplete="current-password" value="">
        </div>

        <div class="eac-form-layout">
            <!-- Card 1: Dados de Acesso -->
            <div class="eac-card" style="margin-bottom:0;">
                <div class="eac-card-head">
                    <h6 class="eac-card-title"><i class="bx bx-lock-open-alt"></i> Dados de Acesso</h6>
                </div>
                <div class="eac-form-grid-2">
                    <div class="eac-field is-wide">
                        <label for="nome">Nome Completo<span class="eac-req">*</span></label>
                        <input id="nome" type="text" name="nome" value="<?= $esc($val('nome')) ?>" data-initial-value="<?= $esc($val('nome')) ?>" required autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other">
                    </div>

                    <div class="eac-field is-wide">
                        <label for="email">E-mail de Login<span class="eac-req">*</span></label>
                        <input id="email" type="text" inputmode="email" name="email" value="<?= $esc($emailInit) ?>" data-initial-value="<?= $esc($emailInit) ?>" <?= $emailInit === '' ? 'readonly data-autofill-guard="1"' : '' ?> required autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other">
                    </div>

                    <div class="eac-field">
                        <label for="permissoes_id">Perfil de Permissão<span class="eac-req">*</span></label>
                        <select name="permissoes_id" id="permissoes_id" required>
                            <?php foreach ($permissoes as $p) : ?>
                                <option value="<?= (int) $p->idPermissao ?>" <?= $permSel === (int) $p->idPermissao ? 'selected' : '' ?>>
                                    <?= $esc($p->nome) ?><?= isset($p->situacao) && (int) $p->situacao === 0 ? ' — Inativo' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="eac-field">
                        <label for="situacao">Situação<span class="eac-req">*</span></label>
                        <select name="situacao" id="situacao" required <?= ($isEdit && ($userId === 1 || $userId === $meuId)) ? 'disabled' : '' ?>>
                            <option value="1" <?= $situacaoVal === '1' ? 'selected' : '' ?>>Ativo</option>
                            <option value="0" <?= $situacaoVal === '0' ? 'selected' : '' ?>>Inativo</option>
                        </select>
                        <?php if ($isEdit && ($userId === 1 || $userId === $meuId)) : ?>
                            <input type="hidden" name="situacao" value="1">
                        <?php endif; ?>
                    </div>

                    <div class="eac-field">
                        <label for="senha"><?= $isEdit ? 'Nova Senha' : 'Senha' ?><?= $isEdit ? '' : '<span class="eac-req">*</span>' ?></label>
                        <div class="eac-input-group">
                            <div class="eac-pass-wrap">
                                <input id="senha" type="password" name="senha" value="" data-initial-value="" readonly data-autofill-guard="1" <?= $isEdit ? 'placeholder="Vazio mantém a atual"' : 'placeholder="Mínimo 6 caracteres" required' ?> autocomplete="new-password" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other">
                                <button type="button" class="eac-pass-eye" data-target="#senha" aria-label="Mostrar ou ocultar senha"><i class="bx bx-show"></i></button>
                            </div>
                            <button type="button" class="eac-icon-btn" id="btnEacGerarSenha" title="Gerar senha aleatória"><i class="bx bx-key"></i> Gerar</button>
                        </div>
                    </div>

                    <div class="eac-field">
                        <label for="confirmar_senha"><?= $isEdit ? 'Confirmar Nova Senha' : 'Confirmar Senha' ?><?= $isEdit ? '' : '<span class="eac-req">*</span>' ?></label>
                        <div class="eac-pass-wrap">
                            <input id="confirmar_senha" type="password" name="confirmar_senha" value="" data-initial-value="" readonly data-autofill-guard="1" <?= $isEdit ? 'placeholder="Repita se alterar"' : 'placeholder="Repita a senha" required' ?> autocomplete="new-password" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other">
                            <button type="button" class="eac-pass-eye" data-target="#confirmar_senha" aria-label="Mostrar ou ocultar senha"><i class="bx bx-show"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Contato, Documentos e Vínculo -->
            <div class="eac-card" style="margin-bottom:0;">
                <div class="eac-card-head">
                    <h6 class="eac-card-title"><i class="bx bx-id-card"></i> Contato e Identificação</h6>
                </div>
                <div class="eac-form-grid-2">
                    <div class="eac-field">
                        <label for="celular">Celular</label>
                        <input id="celular" type="text" name="celular" value="<?= $esc($val('celular')) ?>" data-initial-value="<?= $esc($val('celular')) ?>" placeholder="(00) 00000-0000" autocomplete="off" data-lpignore="true">
                    </div>

                    <div class="eac-field">
                        <label for="telefone">Telefone</label>
                        <input id="telefone" type="text" name="telefone" value="<?= $esc($val('telefone')) ?>" data-initial-value="<?= $esc($val('telefone')) ?>" placeholder="(00) 0000-0000" autocomplete="off" data-lpignore="true">
                    </div>

                    <div class="eac-field">
                        <label for="cpfUsuario">CPF</label>
                        <input id="cpfUsuario" type="text" name="cpf" value="<?= $esc($val('cpf')) ?>" data-initial-value="<?= $esc($val('cpf')) ?>" placeholder="000.000.000-00" autocomplete="off" data-lpignore="true">
                    </div>

                    <div class="eac-field">
                        <label for="rg">RG</label>
                        <input id="rg" type="text" name="rg" value="<?= $esc($val('rg')) ?>" data-initial-value="<?= $esc($val('rg')) ?>" autocomplete="off" data-lpignore="true">
                    </div>

                    <div class="eac-field<?= empty($vendedores) ? ' is-wide' : '' ?>">
                        <label for="dataExpiracao">Expira em</label>
                        <input id="dataExpiracao" type="date" name="dataExpiracao" value="<?= $esc($dataExpRaw) ?>">
                    </div>

                    <?php if (! empty($vendedores)) : ?>
                        <div class="eac-field">
                            <label for="vendedor_padrao_id">Vendedor Padrão</label>
                            <select name="vendedor_padrao_id" id="vendedor_padrao_id">
                                <option value="">Nenhum</option>
                                <?php foreach ($vendedores as $v) : ?>
                                    <option value="<?= (int) $v->id ?>" <?= $vendSel === (int) $v->id ? 'selected' : '' ?>>
                                        <?= $esc($v->nome) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <?php if ($isEdit && ! empty($vinculos)) : ?>
                        <div class="eac-field is-wide">
                            <div class="eac-alert is-info" style="margin-bottom:0;font-weight:500;">
                                <i class="bx bx-info-circle"></i>
                                <div>Registros vinculados: <?php
                                    $parts = [];
                                    foreach ($vinculos as $k => $q) {
                                        $parts[] = '<strong>' . (int) $q . '</strong> ' . $esc($k);
                                    }
                                    echo implode(' · ', $parts);
                                ?></div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Endereço recolhível -->
        <details class="eac-details" <?= $temEndereco ? 'open' : '' ?>>
            <summary>
                <span class="eac-sum-left"><i class="bx bx-map"></i> Endereço</span>
                <i class="bx bx-chevron-down eac-sum-chev"></i>
            </summary>
            <div class="eac-details-body">
                <div class="eac-form-grid-3">
                    <div class="eac-field">
                        <label for="cep">CEP</label>
                        <div class="eac-input-group">
                            <input id="cep" type="text" name="cep" value="<?= $esc($val('cep')) ?>" placeholder="00000-000">
                            <button type="button" class="eac-icon-btn" id="buscar_info_cep" title="Buscar endereço pelo CEP"><i class="bx bx-search"></i></button>
                        </div>
                    </div>
                    <div class="eac-field">
                        <label for="rua">Rua</label>
                        <input id="rua" type="text" name="rua" value="<?= $esc($val('rua')) ?>">
                    </div>
                    <div class="eac-field">
                        <label for="numero">Número</label>
                        <input id="numero" type="text" name="numero" value="<?= $esc($val('numero')) ?>">
                    </div>
                    <div class="eac-field">
                        <label for="bairro">Bairro</label>
                        <input id="bairro" type="text" name="bairro" value="<?= $esc($val('bairro')) ?>">
                    </div>
                    <div class="eac-field">
                        <label for="cidade">Cidade</label>
                        <input id="cidade" type="text" name="cidade" value="<?= $esc($val('cidade')) ?>">
                    </div>
                    <div class="eac-field">
                        <label for="estado">Estado</label>
                        <input id="estado" type="text" name="estado" value="<?= $esc($val('estado')) ?>" maxlength="20">
                    </div>
                </div>
            </div>
        </details>

        <?php if (! empty($permCatalog)) : ?>
            <details class="eac-details" id="eacUserCustomPerms" <?= $customCount > 0 ? 'open' : '' ?>>
                <summary>
                    <span class="eac-sum-left">
                        <i class="bx bx-slider-alt"></i> Permissões Personalizadas
                        <span class="eac-badge<?= $customCount > 0 ? ' is-purple' : '' ?>" id="eacCustomBadge">
                            <?= $customCount > 0 ? ($customCount . ($customCount === 1 ? ' ajuste' : ' ajustes')) : 'Herdando do perfil' ?>
                        </span>
                    </span>
                    <i class="bx bx-chevron-down eac-sum-chev"></i>
                </summary>
                <div class="eac-details-body">
                    <div class="eac-custom-toolbar<?= empty($copyOvrMap) ? ' is-no-copy' : '' ?>">
                        <div class="eac-field">
                            <input type="search" id="eacUsrPermBusca" placeholder="Filtrar permissões...">
                        </div>
                        <?php if (! empty($copyOvrMap)) : ?>
                            <div class="eac-copy-wrap">
                                <select id="eacCopyOverridesSel" aria-label="Copiar ajustes de outro usuário">
                                    <option value="">Copiar ajustes de...</option>
                                    <?php foreach ($copyOvrMap as $uoId => $uoMeta) : ?>
                                        <option value="<?= (int) $uoId ?>"><?= $esc($uoMeta['nome']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" class="eac-icon-btn" id="btnEacCopyOverrides" title="Aplicar ajustes do usuário selecionado">
                                    <i class="bx bx-copy"></i> Copiar
                                </button>
                            </div>
                        <?php endif; ?>
                        <button type="button" class="eac-icon-btn" id="btnEacResetCustomPerms">
                            <i class="bx bx-reset"></i> Restaurar padrão do perfil
                        </button>
                    </div>

                    <?php
                    $crudVerbLabels = ['v' => 'Ver', 'a' => 'Criar', 'e' => 'Editar', 'd' => 'Excluir'];
                    foreach ($permCatalog as $grpKey => $grpMeta) :
                        $itensList = [];
                        if ($grpKey === 'crud') {
                            foreach ($grpMeta['itens'] as $rowMeta) {
                                foreach ($crudVerbLabels as $vk => $vlbl) {
                                    $itensList[] = [
                                        'key' => $rowMeta['keys'][$vk],
                                        'label' => $rowMeta['label'] . ' · ' . $vlbl,
                                    ];
                                }
                            }
                        } else {
                            foreach ($grpMeta['itens'] as $pk => $pm) {
                                $itensList[] = [
                                    'key' => $pk,
                                    'label' => $pm['label'],
                                ];
                            }
                        }
                        ?>
                        <div class="eac-tri-group js-eac-tri-grp">
                            <div class="eac-tri-group-title">
                                <i class="bx <?= $esc($grpMeta['icon']) ?>"></i>
                                <span><?= $esc($grpMeta['titulo']) ?></span>
                            </div>
                            <div class="eac-tri-grid">
                                <?php foreach ($itensList as $it) :
                                    $pk = $it['key'];
                                    $curVal = array_key_exists($pk, $permCustomMap) ? (string) $permCustomMap[$pk] : '';
                                    $baseYes = ! empty($perfilBaseAtual[$pk]);
                                    $denyLocked = in_array($pk, $lockedDenyKeys, true);
                                    if ($denyLocked && $curVal === '0') {
                                        $curVal = '';
                                    }
                                    $itemCls = $curVal === '1' ? ' is-allow' : ($curVal === '0' ? ' is-deny' : '');
                                    ?>
                                    <div class="eac-tri-item js-eac-tri-item<?= $itemCls ?>" data-key="<?= $esc($pk) ?>" data-search="<?= $esc(mb_strtolower($it['label'] . ' ' . $grpMeta['titulo'])) ?>">
                                        <input type="hidden" name="perm_custom[<?= $esc($pk) ?>]" value="<?= $esc($curVal) ?>" class="js-eac-tri-val">
                                        <div class="eac-tri-meta">
                                            <span class="eac-tri-lbl"><?= $esc($it['label']) ?></span>
                                            <span class="eac-tri-base js-eac-tri-base<?= $baseYes ? ' is-yes' : '' ?>"><?= $baseYes ? 'Perfil: Sim' : 'Perfil: Não' ?></span>
                                        </div>
                                        <div class="eac-tri-seg" role="group" aria-label="<?= $esc($it['label']) ?>">
                                            <button type="button" class="eac-tri-btn js-eac-tri-btn<?= $curVal === '' ? ' is-active' : '' ?>" data-val="">Herdar</button>
                                            <button type="button" class="eac-tri-btn js-eac-tri-btn<?= $curVal === '1' ? ' is-active' : '' ?>" data-val="1">Permitir</button>
                                            <button type="button" class="eac-tri-btn js-eac-tri-btn<?= $curVal === '0' ? ' is-active' : '' ?>" data-val="0" <?= $denyLocked ? 'disabled title="Proteção de acesso administrativo"' : '' ?>>Bloquear</button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endif; ?>

        <div class="eac-form-footer">
            <div class="eac-title-sub" style="margin:0;">
                Campos com <strong style="color:var(--eac-neg);">*</strong> são obrigatórios.
            </div>
            <div class="eac-form-footer-btns">
                <a href="<?= site_url('usuarios') ?>" class="button btn btn-warning">
                    <span class="button__icon"><i class="bx bx-undo"></i></span>
                    <span class="button__text2">Voltar</span>
                </a>
                <button type="submit" class="button btn <?= $isEdit ? 'btn-primary' : 'btn-success' ?>">
                    <span class="button__icon"><i class="bx <?= $isEdit ? 'bx-save' : 'bx-plus-circle' ?>"></i></span>
                    <span class="button__text2"><?= $isEdit ? 'Salvar' : 'Cadastrar' ?></span>
                </button>
            </div>
        </div>
    </form>

    <?php if ($isEdit) : ?>
        <div class="eac-card" style="margin-top:12px;">
            <div class="eac-card-head">
                <h6 class="eac-card-title"><i class="bx bx-shield-quarter"></i> Segurança da Conta</h6>
            </div>
            <div class="eac-form-grid-2">
                <div class="eac-sec-row">
                    <div class="eac-sec-info">
                        <strong>Sessões Ativas</strong>
                        <small>Encerra acessos abertos em outros dispositivos</small>
                    </div>
                    <form method="post" action="<?= site_url('usuarios/encerrar_sessoes') ?>" style="margin:0;">
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
                        <input type="hidden" name="id" value="<?= $userId ?>">
                        <input type="hidden" name="voltar" value="editar">
                        <button type="submit" class="button btn btn-info">
                            <span class="button__icon"><i class="bx bx-log-out"></i></span>
                            <span class="button__text2">Encerrar</span>
                        </button>
                    </form>
                </div>
                <div class="eac-sec-row">
                    <div class="eac-sec-info">
                        <strong>Último Acesso</strong>
                        <small><?= $ultLoginFmt !== '' ? ($ultLoginFmt . ($ultIpVal !== '' ? ' · IP ' . $esc($ultIpVal) : '')) : 'Nenhum login registrado' ?></small>
                    </div>
                    <span class="eac-badge<?= $ultLoginFmt !== '' ? ' is-accent' : '' ?>"><?= $ultLoginFmt !== '' ? 'Registrado' : 'Sem registro' ?></span>
                </div>
                <div class="eac-sec-row">
                    <div class="eac-sec-info">
                        <strong>Autenticação em Duas Etapas</strong>
                        <small><?= $temTotp ? 'Ativa nesta conta' : 'Não configurada' ?></small>
                    </div>
                    <?php if ($temTotp) : ?>
                        <form method="post" action="<?= site_url('usuarios/resetar_2fa') ?>" style="margin:0;">
                            <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
                            <input type="hidden" name="id" value="<?= $userId ?>">
                            <input type="hidden" name="voltar" value="editar">
                            <button type="submit" class="button btn btn-warning">
                                <span class="button__icon"><i class="bx bx-shield-x"></i></span>
                                <span class="button__text2">Redefinir</span>
                            </button>
                        </form>
                    <?php else : ?>
                        <span class="eac-badge">Inativa</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
(function ($) {
    'use strict';
    var $form = $('#formUsuarioErp');

    if ($.fn && typeof $.fn.mask === 'function') {
        $('#cpfUsuario').mask('000.000.000-00', { reverse: true });
    }

    function limparAutofill() {
        $form.find('input[data-initial-value]').each(function () {
            var $el = $(this);
            if ($el.attr('data-user-edited') === '1') return;
            var init = String($el.attr('data-initial-value') || '');
            if ($el.val() !== init) $el.val(init);
        });
    }

    function destravar($el) {
        if ($el.attr('data-autofill-guard') === '1' && $el.prop('readonly')) {
            $el.prop('readonly', false).removeAttr('readonly');
        }
    }

    $form.on('pointerdown mousedown touchstart keydown', 'input[data-autofill-guard="1"]', function () {
        destravar($(this));
    });
    $form.on('click', 'label[for]', function () {
        var fid = $(this).attr('for');
        if (fid) destravar($('#' + fid));
    });
    $form.on('input change', 'input[data-initial-value]', function (e) {
        if (e.originalEvent) $(this).attr('data-user-edited', '1');
    });

    limparAutofill();
    setTimeout(limparAutofill, 120);
    setTimeout(limparAutofill, 450);
    setTimeout(limparAutofill, 1000);
    $(window).on('pageshow', limparAutofill);

    $('.eac-pass-eye').on('click', function () {
        var $btn = $(this);
        var $inp = $($btn.data('target'));
        if (!$inp.length) return;
        destravar($inp);
        var showing = $inp.attr('type') === 'text';
        $inp.attr('type', showing ? 'password' : 'text');
        $btn.find('i').toggleClass('bx-show', showing).toggleClass('bx-hide', !showing);
    });

    $('#btnEacGerarSenha').on('click', function () {
        var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789@#$';
        var pwd = '';
        if (window.crypto && window.crypto.getRandomValues) {
            var arr = new Uint32Array(10);
            window.crypto.getRandomValues(arr);
            for (var i = 0; i < arr.length; i++) pwd += chars[arr[i] % chars.length];
        } else {
            for (var j = 0; j < 10; j++) pwd += chars[Math.floor(Math.random() * chars.length)];
        }
        var $s = $('#senha');
        var $c = $('#confirmar_senha');
        destravar($s);
        destravar($c);
        $s.val(pwd).attr('type', 'text').attr('data-user-edited', '1');
        $c.val(pwd).attr('type', 'text').attr('data-user-edited', '1');
        $('.eac-pass-eye i').removeClass('bx-show').addClass('bx-hide');
    });

    $form.on('submit', function () {
        limparAutofill();
        if ($('#senha').attr('data-user-edited') !== '1') {
            $('#senha').val('');
        }
        if ($('#confirmar_senha').attr('data-user-edited') !== '1') {
            $('#confirmar_senha').val('');
        }
    });

    // Permissões personalizadas (3 estados)
    var profilesMap = <?= json_encode($permProfilesMap, JSON_UNESCAPED_UNICODE) ?>;
    var copyOvrData = <?= json_encode($copyOvrMap, JSON_UNESCAPED_UNICODE) ?>;

    function atualizarBadgeCustom() {
        var total = 0;
        $('.js-eac-tri-val').each(function () {
            if ($(this).val() === '1' || $(this).val() === '0') total++;
        });
        var $b = $('#eacCustomBadge');
        if (!$b.length) return;
        if (total > 0) {
            $b.addClass('is-purple').text(total + (total === 1 ? ' ajuste' : ' ajustes'));
        } else {
            $b.removeClass('is-purple').text('Herdando do perfil');
        }
    }

    function atualizarBasePerfil() {
        var pid = String($('#permissoes_id').val() || '');
        var mapa = profilesMap[pid] || {};
        $('.js-eac-tri-item').each(function () {
            var $it = $(this);
            var key = String($it.attr('data-key') || '');
            var yes = !!mapa[key];
            $it.find('.js-eac-tri-base').toggleClass('is-yes', yes).text(yes ? 'Perfil: Sim' : 'Perfil: Não');
        });
    }

    $(document).on('click', '.js-eac-tri-btn', function () {
        var $btn = $(this);
        if ($btn.prop('disabled')) return;
        var val = String($btn.attr('data-val') || '');
        var $item = $btn.closest('.js-eac-tri-item');
        $item.find('.js-eac-tri-val').val(val);
        $item.find('.js-eac-tri-btn').removeClass('is-active');
        $btn.addClass('is-active');
        $item.toggleClass('is-allow', val === '1').toggleClass('is-deny', val === '0');
        atualizarBadgeCustom();
    });

    $('#btnEacCopyOverrides').on('click', function () {
        var uid = String($('#eacCopyOverridesSel').val() || '');
        if (!uid || !copyOvrData[uid]) return;
        var map = copyOvrData[uid].map || {};
        $('.js-eac-tri-item').each(function () {
            var $it = $(this);
            var key = String($it.attr('data-key') || '');
            var nextVal = Object.prototype.hasOwnProperty.call(map, key) ? String(map[key]) : '';
            var $targetBtn = $it.find('.js-eac-tri-btn[data-val="' + nextVal + '"]');
            if ($targetBtn.prop('disabled')) nextVal = '';
            $it.find('.js-eac-tri-val').val(nextVal);
            $it.removeClass('is-allow is-deny').toggleClass('is-allow', nextVal === '1').toggleClass('is-deny', nextVal === '0');
            $it.find('.js-eac-tri-btn').removeClass('is-active').filter('[data-val="' + nextVal + '"]').addClass('is-active');
        });
        atualizarBadgeCustom();
    });

    $('#btnEacResetCustomPerms').on('click', function () {
        $('.js-eac-tri-item').each(function () {
            var $it = $(this);
            $it.find('.js-eac-tri-val').val('');
            $it.removeClass('is-allow is-deny');
            $it.find('.js-eac-tri-btn').removeClass('is-active').filter('[data-val=""]').addClass('is-active');
        });
        atualizarBadgeCustom();
    });

    $('#eacUsrPermBusca').on('input search', function () {
        var q = String($(this).val() || '').trim().toLowerCase();
        $('.js-eac-tri-item').each(function () {
            var hay = String($(this).attr('data-search') || '');
            $(this).toggleClass('eac-is-hidden', q !== '' && hay.indexOf(q) === -1);
        });
        $('.js-eac-tri-grp').each(function () {
            var $g = $(this);
            var vis = $g.find('.js-eac-tri-item:not(.eac-is-hidden)').length;
            $g.toggleClass('eac-is-hidden', q !== '' && vis === 0);
        });
    });

    $('#permissoes_id').on('change', atualizarBasePerfil);
    atualizarBadgeCustom();
    atualizarBasePerfil();
})(window.jQuery);
</script>
