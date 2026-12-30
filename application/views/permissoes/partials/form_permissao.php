<?php
$isDarkForm = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$isEdit = ! empty($is_edit);
$catalog = $catalog ?? [];
$presets = $presets ?? [];
$permMap = $perm_map ?? [];
$totalChaves = (int) ($total_chaves ?? 0);
$formNome = (string) ($form_nome ?? '');
$formSit = (int) ($form_situacao ?? 1);
$formMaxDesc = $form_max_desconto ?? null;
$formMaxDescStr = $formMaxDesc !== null ? rtrim(rtrim(number_format((float) $formMaxDesc, 2, ',', ''), '0'), ',') : '';
$permId = $isEdit && isset($result) ? (int) $result->idPermissao : 0;
$permAtualUsuario = (int) $this->session->userdata('permissao');
$isSuperPerfil = ($isEdit && $permId === 1);
$isMeuPerfil = ($isEdit && $permId === $permAtualUsuario);
$usuariosAtivos = (int) ($usuarios_ativos ?? 0);
$totalUsuarios = (int) ($total_usuarios ?? 0);
$esc = static fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$cssVer = @filemtime(FCPATH . 'assets/css/erp-acesso.css') ?: '1';

$lockedKeys = [];
if ($isSuperPerfil) {
    $lockedKeys = ['cPermissao', 'cUsuario'];
} elseif ($isMeuPerfil) {
    $lockedKeys = ['cPermissao'];
}
$sitBloqueada = $isSuperPerfil || $isMeuPerfil || ($formSit === 1 && $usuariosAtivos > 0);
$ativasInit = count(array_filter($permMap));
?>
<link rel="stylesheet" href="<?= base_url('assets/css/erp-acesso.css?v=' . $cssVer) ?>">

<div class="eac-root<?= $isDarkForm ? ' is-dark' : '' ?>">
    <div class="eac-header">
        <div class="eac-title-wrap">
            <span class="eac-title-icon"><i class="bx <?= $isEdit ? 'bx-shield-alt-2' : 'bx-lock-open' ?>"></i></span>
            <div>
                <h5><?= $isEdit ? 'Editar Perfil de Permissão' : 'Novo Perfil de Permissão' ?></h5>
                <div class="eac-title-sub">
                    <?= $isEdit ? ('#' . $permId . ' · ' . $totalUsuarios . ' usuário(s) vinculado(s)') : 'Escolha um modelo pronto ou personalize cada acesso' ?>
                </div>
            </div>
        </div>
        <div class="eac-header-actions">
            <a href="<?= site_url('permissoes') ?>" class="button btn btn-warning is-solo">
                <span class="button__icon"><i class="bx bx-arrow-back"></i></span>
                <span class="button__text2">Voltar</span>
            </a>
        </div>
    </div>

    <?php if (! empty($custom_error)) : ?>
        <div class="eac-alert" role="alert">
            <i class="bx bx-error-circle"></i>
            <div><?= $esc($custom_error) ?></div>
        </div>
    <?php endif; ?>

    <?php if ($isSuperPerfil) : ?>
        <div class="eac-alert is-info">
            <i class="bx bx-shield"></i>
            <div>O perfil Administrador principal mantém situação ativa e acesso à gestão de usuários e permissões.</div>
        </div>
    <?php endif; ?>

    <form action="<?= current_url() ?>" id="formPermissaoErp" method="post">
        <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
        <?php if ($isEdit) : ?>
            <input type="hidden" name="idPermissao" value="<?= $permId ?>">
        <?php endif; ?>

        <!-- Cabeçalho do Perfil + Modelos Prontos -->
        <div class="eac-card">
            <div class="eac-perm-top<?= $isEdit ? '' : ' is-add' ?>">
                <div class="eac-field eac-perm-nome">
                    <label for="permNome">Nome do Perfil<span class="eac-req">*</span></label>
                    <input type="text" id="permNome" name="nome" value="<?= $esc($formNome) ?>" maxlength="80" required placeholder="Ex.: Vendedor, Técnico, Contador">
                </div>
                <?php if ($isEdit) : ?>
                    <div class="eac-field">
                        <label for="permSituacao">Situação</label>
                        <select name="situacao" id="permSituacao" <?= $sitBloqueada ? 'disabled' : '' ?>>
                            <option value="1" <?= $formSit === 1 ? 'selected' : '' ?>>Ativo</option>
                            <option value="0" <?= $formSit === 0 ? 'selected' : '' ?>>Inativo</option>
                        </select>
                        <?php if ($sitBloqueada) : ?>
                            <input type="hidden" name="situacao" value="<?= $formSit ?>">
                        <?php endif; ?>
                    </div>
                <?php else : ?>
                    <input type="hidden" name="situacao" value="1">
                <?php endif; ?>
                <div class="eac-field">
                    <label>Cobertura</label>
                    <div class="eac-perm-counter">
                        <span>Permissões ativas</span>
                        <strong id="eacPermCount"><?= $ativasInit ?> / <?= $totalChaves ?></strong>
                    </div>
                </div>
            </div>

            <div class="eac-perm-toolbar">
                <div class="eac-pills js-eac-scroll" role="group" aria-label="Modelos prontos">
                    <?php foreach ($presets as $pKey => $pMeta) : ?>
                        <button type="button" class="eac-pill js-eac-preset<?= $pKey === 'limpar' ? ' is-danger' : '' ?>" data-preset="<?= $esc($pKey) ?>">
                            <i class="bx <?= $esc($pMeta['icon']) ?>"></i>
                            <span><?= $esc($pMeta['label']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="eac-field">
                    <select id="eacPermCompare" aria-label="Comparar com modelo">
                        <option value="">Comparar com...</option>
                        <?php foreach ($presets as $pKey => $pMeta) :
                            if ($pKey === 'limpar') {
                                continue;
                            } ?>
                            <option value="<?= $esc($pKey) ?>"><?= $esc($pMeta['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="eac-field">
                    <input type="search" id="eacPermBusca" placeholder="Filtrar permissões...">
                </div>
            </div>
            <div class="eac-compare-summary" id="eacCompareSummary"></div>
        </div>

        <!-- Grupo 1: Matriz CRUD Operação e Cadastros -->
        <?php if (! empty($catalog['crud']['itens'])) : ?>
            <div class="eac-card js-eac-group" data-group="crud">
                <div class="eac-card-head">
                    <h6 class="eac-card-title"><i class="bx <?= $esc($catalog['crud']['icon']) ?>"></i> <?= $esc($catalog['crud']['titulo']) ?></h6>
                    <div class="eac-group-head-actions">
                        <button type="button" class="eac-mini-btn js-eac-grp-all" data-val="1">Marcar grupo</button>
                        <button type="button" class="eac-mini-btn js-eac-grp-all" data-val="0">Limpar</button>
                    </div>
                </div>
                <table class="eac-crud-table">
                    <thead>
                        <tr>
                            <th>Módulo</th>
                            <th><button type="button" class="eac-col-toggle js-eac-col" data-col="v">Ver</button></th>
                            <th><button type="button" class="eac-col-toggle js-eac-col" data-col="a">Criar</button></th>
                            <th><button type="button" class="eac-col-toggle js-eac-col" data-col="e">Editar</button></th>
                            <th><button type="button" class="eac-col-toggle js-eac-col" data-col="d">Excluir</button></th>
                            <th style="width:78px;">Linha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $colLabels = ['v' => 'Ver', 'a' => 'Criar', 'e' => 'Editar', 'd' => 'Excluir'];
                        foreach ($catalog['crud']['itens'] as $rowKey => $rowMeta) : ?>
                            <tr class="js-eac-item" data-search="<?= $esc(mb_strtolower($rowMeta['label'])) ?>">
                                <td>
                                    <div class="eac-crud-mod">
                                        <i class="bx <?= $esc($rowMeta['icon']) ?>"></i>
                                        <span><?= $esc($rowMeta['label']) ?></span>
                                    </div>
                                </td>
                                <?php foreach ($colLabels as $colK => $colLbl) :
                                    $permKey = $rowMeta['keys'][$colK];
                                    $checked = ! empty($permMap[$permKey]);
                                    $locked = in_array($permKey, $lockedKeys, true);
                                    if ($locked) {
                                        $checked = true;
                                    }
                                    ?>
                                    <td data-lbl="<?= $colLbl ?>">
                                        <label class="eac-switch" title="<?= $colLbl . ' ' . $esc($rowMeta['label']) ?>">
                                            <input type="checkbox" class="js-eac-chk" data-key="<?= $esc($permKey) ?>" data-col="<?= $colK ?>" name="<?= $esc($permKey) ?>" value="1" <?= $checked ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>>
                                            <span class="eac-switch-track"></span>
                                        </label>
                                        <?php if ($locked) : ?>
                                            <input type="hidden" name="<?= $esc($permKey) ?>" value="1">
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="eac-crud-all-cell">
                                    <button type="button" class="eac-mini-btn js-eac-row">Todos</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Grupos 2..5: Módulos Adicionais, Ações Críticas, Relatórios e Administração -->
        <?php foreach (['modulos', 'criticas', 'relatorios', 'sistema'] as $grpKey) :
            if (empty($catalog[$grpKey]['itens'])) {
                continue;
            }
            $grp = $catalog[$grpKey];
            $isCrit = ($grpKey === 'criticas');
            ?>
            <div class="eac-card js-eac-group" data-group="<?= $esc($grpKey) ?>">
                <div class="eac-card-head">
                    <h6 class="eac-card-title"><i class="bx <?= $esc($grp['icon']) ?>"></i> <?= $esc($grp['titulo']) ?></h6>
                    <div class="eac-group-head-actions">
                        <button type="button" class="eac-mini-btn js-eac-grp-all" data-val="1">Marcar grupo</button>
                        <button type="button" class="eac-mini-btn js-eac-grp-all" data-val="0">Limpar</button>
                    </div>
                </div>
                <div class="eac-perm-grid">
                    <?php foreach ($grp['itens'] as $pKey => $pMeta) :
                        $checked = ! empty($permMap[$pKey]);
                        $locked = in_array($pKey, $lockedKeys, true);
                        if ($locked) {
                            $checked = true;
                        }
                        ?>
                        <label class="eac-perm-item js-eac-item<?= $isCrit ? ' is-critical' : '' ?><?= $checked ? ' is-on' : '' ?>" data-search="<?= $esc(mb_strtolower($pMeta['label'] . ' ' . $grp['titulo'])) ?>">
                            <span class="eac-perm-item-left">
                                <i class="bx <?= $esc($pMeta['icon']) ?>"></i>
                                <span class="eac-perm-lbl"><?= $esc($pMeta['label']) ?></span>
                                <span class="eac-diff-badge js-eac-diff" data-key="<?= $esc($pKey) ?>" style="display:none;"></span>
                            </span>
                            <span class="eac-switch">
                                <input type="checkbox" class="js-eac-chk" data-key="<?= $esc($pKey) ?>" name="<?= $esc($pKey) ?>" value="1" <?= $checked ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>>
                                <span class="eac-switch-track"></span>
                            </span>
                            <?php if ($locked) : ?>
                                <input type="hidden" name="<?= $esc($pKey) ?>" value="1">
                            <?php endif; ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if ($isCrit) : ?>
                    <div class="eac-desc-limit-bar<?= empty($permMap['darDesconto']) ? ' is-muted' : '' ?>" id="eacDescLimitBar">
                        <div class="eac-desc-limit-meta">
                            <strong>Limite máximo de desconto %</strong>
                            <small>Vazio mantém sem limite para quem pode aplicar descontos</small>
                        </div>
                        <div class="eac-field">
                            <input type="text" inputmode="decimal" id="eacMaxDescPct" name="max_desconto_pct" value="<?= $esc($formMaxDescStr) ?>" placeholder="Sem limite" autocomplete="off">
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="eac-form-footer">
            <div class="eac-title-sub" style="margin:0;">
                Total selecionado: <strong id="eacPermCountFoot"><?= $ativasInit ?> / <?= $totalChaves ?></strong>
            </div>
            <div class="eac-form-footer-btns">
                <a href="<?= site_url('permissoes') ?>" class="button btn btn-warning">
                    <span class="button__icon"><i class="bx bx-undo"></i></span>
                    <span class="button__text2">Voltar</span>
                </a>
                <button type="submit" class="button btn <?= $isEdit ? 'btn-primary' : 'btn-success' ?>">
                    <span class="button__icon"><i class="bx <?= $isEdit ? 'bx-save' : 'bx-plus-circle' ?>"></i></span>
                    <span class="button__text2"><?= $isEdit ? 'Salvar' : 'Criar Perfil' ?></span>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
(function ($) {
    'use strict';
    var presets = <?= json_encode($presets, JSON_UNESCAPED_UNICODE) ?>;
    var totalChaves = <?= $totalChaves ?>;

    function syncVisual($chk) {
        var $item = $chk.closest('.eac-perm-item');
        if ($item.length) {
            $item.toggleClass('is-on', $chk.prop('checked'));
        }
    }

    function atualizarContador() {
        var cnt = $('.js-eac-chk:checked').length;
        var txt = cnt + ' / ' + totalChaves;
        $('#eacPermCount').text(txt);
        $('#eacPermCountFoot').text(txt);
        $('#eacDescLimitBar').toggleClass('is-muted', !$('.js-eac-chk[data-key="darDesconto"]').prop('checked'));
        atualizarComparador();
    }

    function atualizarComparador() {
        var key = String($('#eacPermCompare').val() || '');
        var $sum = $('#eacCompareSummary');
        $('.js-eac-diff').hide().removeClass('is-extra is-removed').text('');
        $('.js-eac-row-diff').remove();
        if (!key || !presets[key]) {
            $sum.removeClass('is-visible').empty();
            return;
        }
        var ref = {};
        (presets[key].keys || []).forEach(function (k) { ref[k] = true; });
        var extras = 0;
        var removidas = 0;
        var rowStats = {};

        $('.js-eac-chk').each(function () {
            var $c = $(this);
            var pk = String($c.attr('data-key') || '');
            var cur = $c.prop('checked');
            var inRef = !!ref[pk];
            if (cur === inRef) return;
            if (cur && !inRef) extras++;
            if (!cur && inRef) removidas++;

            var $badge = $('.js-eac-diff[data-key="' + pk + '"]');
            if ($badge.length) {
                $badge.addClass(cur ? 'is-extra' : 'is-removed').text(cur ? '+ Extra' : '- Removida').show();
            } else {
                var $tr = $c.closest('tr');
                if ($tr.length) {
                    var idx = $tr.index();
                    if (!rowStats[idx]) rowStats[idx] = { tr: $tr, e: 0, r: 0 };
                    if (cur) rowStats[idx].e++; else rowStats[idx].r++;
                }
            }
        });

        Object.keys(rowStats).forEach(function (idx) {
            var st = rowStats[idx];
            var $mod = st.tr.find('.eac-crud-mod');
            if (st.e > 0) $mod.append('<span class="eac-diff-badge is-extra js-eac-row-diff">+' + st.e + '</span>');
            if (st.r > 0) $mod.append('<span class="eac-diff-badge is-removed js-eac-row-diff">-' + st.r + '</span>');
        });

        if (extras === 0 && removidas === 0) {
            $sum.addClass('is-visible').html('<span>Idêntico ao modelo <strong>' + $('<div>').text(presets[key].label).html() + '</strong>.</span>');
        } else {
            var html = '<span>Comparando com <strong>' + $('<div>').text(presets[key].label).html() + '</strong>:</span>';
            if (extras > 0) html += '<span class="eac-diff-badge is-extra">+' + extras + ' extra' + (extras > 1 ? 's' : '') + '</span>';
            if (removidas > 0) html += '<span class="eac-diff-badge is-removed">-' + removidas + ' removida' + (removidas > 1 ? 's' : '') + '</span>';
            $sum.addClass('is-visible').html(html);
        }
    }

    $('#eacPermCompare').on('change', atualizarComparador);

    function aplicarPreset(key) {
        var p = presets[key];
        if (!p) return;
        var allow = {};
        (p.keys || []).forEach(function (k) { allow[k] = true; });
        $('.js-eac-chk').each(function () {
            var $c = $(this);
            if ($c.prop('disabled')) return;
            $c.prop('checked', !!allow[$c.attr('data-key')]);
            syncVisual($c);
        });
        $('.js-eac-preset').removeClass('is-active');
        $('.js-eac-preset[data-preset="' + key + '"]').addClass('is-active');
        atualizarContador();
    }

    $(document).on('change', '.js-eac-chk', function () {
        syncVisual($(this));
        $('.js-eac-preset').removeClass('is-active');
        atualizarContador();
    });

    $(document).on('click', '.js-eac-preset', function () {
        var key = $(this).attr('data-preset');
        aplicarPreset(key);
        this.scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' });
    });

    $(document).on('click', '.js-eac-grp-all', function () {
        var marcar = $(this).attr('data-val') === '1';
        var $grp = $(this).closest('.js-eac-group');
        $grp.find('.js-eac-chk').each(function () {
            var $c = $(this);
            if ($c.prop('disabled')) return;
            $c.prop('checked', marcar);
            syncVisual($c);
        });
        $('.js-eac-preset').removeClass('is-active');
        atualizarContador();
    });

    $(document).on('click', '.js-eac-row', function () {
        var $tr = $(this).closest('tr');
        var $chks = $tr.find('.js-eac-chk:not(:disabled)');
        var todosMarcados = $chks.length > 0 && $chks.filter(':checked').length === $chks.length;
        $chks.prop('checked', !todosMarcados).each(function () { syncVisual($(this)); });
        $('.js-eac-preset').removeClass('is-active');
        atualizarContador();
    });

    $(document).on('click', '.js-eac-col', function () {
        var col = $(this).attr('data-col');
        var $chks = $('.js-eac-chk[data-col="' + col + '"]:not(:disabled)');
        var todosMarcados = $chks.length > 0 && $chks.filter(':checked').length === $chks.length;
        $chks.prop('checked', !todosMarcados);
        $('.js-eac-preset').removeClass('is-active');
        atualizarContador();
    });

    $('#eacPermBusca').on('input search', function () {
        var q = String($(this).val() || '').trim().toLowerCase();
        $('.js-eac-item').each(function () {
            var hay = String($(this).attr('data-search') || '');
            $(this).toggleClass('eac-is-hidden', q !== '' && hay.indexOf(q) === -1);
        });
        $('.js-eac-group').each(function () {
            var $g = $(this);
            var visiveis = $g.find('.js-eac-item:not(.eac-is-hidden)').length;
            $g.toggleClass('eac-is-hidden', q !== '' && visiveis === 0);
        });
    });

    // Arraste horizontal com mouse nos trilhos de pílulas (§2.10)
    document.querySelectorAll('.js-eac-scroll').forEach(function (el) {
        var isDown = false, startX = 0, scrollLeft = 0, dragged = false;
        el.addEventListener('mousedown', function (e) {
            isDown = true; dragged = false; startX = e.pageX - el.offsetLeft; scrollLeft = el.scrollLeft;
            el.classList.add('is-dragging');
        });
        window.addEventListener('mouseup', function () {
            if (!isDown) return;
            isDown = false; el.classList.remove('is-dragging');
        });
        el.addEventListener('mousemove', function (e) {
            if (!isDown) return;
            var x = e.pageX - el.offsetLeft;
            if (Math.abs(x - startX) > 5) dragged = true;
            if (dragged) { e.preventDefault(); el.scrollLeft = scrollLeft - (x - startX); }
        });
        el.addEventListener('click', function (e) {
            if (dragged) { e.preventDefault(); e.stopPropagation(); dragged = false; }
        }, true);
    });

    atualizarContador();
})(window.jQuery);
</script>
