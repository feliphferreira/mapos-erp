<?php
$isDarkUsr = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$stats = $stats ?? ['total' => 0, 'ativos' => 0, 'inativos' => 0, 'expirados' => 0, 'com_2fa' => 0];
$permFiltro = $permissoes_filtro ?? [];
$fPesq = (string) ($filtro_pesquisa ?? '');
$fPerm = (int) ($filtro_permissao ?? 0);
$fSit = (string) ($filtro_situacao ?? '');
$meuId = (int) ($meu_id ?? 0);
$hoje = date('Y-m-d');
$esc = static fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$cssVer = @filemtime(FCPATH . 'assets/css/erp-acesso.css') ?: '1';

$iniciais = static function (string $nome): string {
    $partes = preg_split('/\s+/', trim($nome)) ?: [];
    if (empty($partes) || $partes[0] === '') {
        return 'U';
    }
    $ini = mb_substr($partes[0], 0, 1);
    if (count($partes) > 1) {
        $ini .= mb_substr($partes[count($partes) - 1], 0, 1);
    }

    return mb_strtoupper($ini);
};

$renderMenu = static function ($r) use ($meuId, $esc) {
    $id = (int) $r->idUsuarios;
    $isSuper = ($id === 1);
    $isSelf = ($id === $meuId);
    $ativo = ((int) $r->situacao === 1);
    $tem2fa = ! empty($r->totp_secreto);
    $nomeEsc = $esc($r->nome);
    $bloqDesativar = $ativo && ($isSuper || $isSelf);
    $motivoDesativar = $isSuper ? 'Administrador principal não pode ser desativado' : ($isSelf ? 'Você não pode desativar sua própria conta' : '');
    $bloqExcluir = $isSuper || $isSelf;
    $motivoExcluir = $isSuper ? 'Administrador principal não pode ser excluído' : ($isSelf ? 'Você não pode excluir sua própria conta' : '');
    ob_start();
    ?>
    <div class="mapos-dots-wrap" data-no-dots="1">
        <button type="button" class="btn-mapos-dots" aria-expanded="false" aria-label="Ações"><i class="bx bx-dots-vertical-rounded"></i></button>
        <div class="mapos-dots-menu" role="menu">
            <a href="<?= site_url('usuarios/editar/' . $id) ?>" class="mapos-dots-item is-edit" role="menuitem">
                <i class="bx bx-edit"></i><span class="mapos-dots-label">Editar</span>
            </a>
            <?php if ($bloqDesativar) : ?>
                <button type="button" class="mapos-dots-item is-alt is-disabled-action" disabled aria-disabled="true" title="<?= $esc($motivoDesativar) ?>" role="menuitem">
                    <i class="bx bx-user-x"></i><span class="mapos-dots-label">Desativar</span>
                </button>
            <?php else : ?>
                <button type="button" class="mapos-dots-item is-alt js-eac-action" role="menuitem"
                    data-action="<?= site_url('usuarios/alternar_situacao') ?>"
                    data-id="<?= $id ?>"
                    data-title="<?= $ativo ? 'Desativar Usuário' : 'Reativar Usuário' ?>"
                    data-msg="<?= $ativo ? 'Deseja desativar ' . $nomeEsc . ' e encerrar as sessões ativas?' : 'Deseja reativar o acesso de ' . $nomeEsc . '?' ?>"
                    data-btn="<?= $ativo ? 'Desativar' : 'Reativar' ?>"
                    data-btn-cls="<?= $ativo ? 'btn-warning' : 'btn-success' ?>"
                    data-btn-ico="<?= $ativo ? 'bx-user-x' : 'bx-user-check' ?>">
                    <i class="bx <?= $ativo ? 'bx-user-x' : 'bx-user-check' ?>"></i><span class="mapos-dots-label"><?= $ativo ? 'Desativar' : 'Reativar' ?></span>
                </button>
            <?php endif; ?>
            <button type="button" class="mapos-dots-item is-view js-eac-action" role="menuitem"
                data-action="<?= site_url('usuarios/encerrar_sessoes') ?>"
                data-id="<?= $id ?>"
                data-title="Encerrar Sessões"
                data-msg="Deseja forçar novo login de <?= $nomeEsc ?> em todos os dispositivos?"
                data-btn="Encerrar"
                data-btn-cls="btn-info"
                data-btn-ico="bx-log-out">
                <i class="bx bx-log-out"></i><span class="mapos-dots-label">Encerrar sessões</span>
            </button>
            <?php if ($tem2fa) : ?>
                <button type="button" class="mapos-dots-item is-extra js-eac-action" role="menuitem"
                    data-action="<?= site_url('usuarios/resetar_2fa') ?>"
                    data-id="<?= $id ?>"
                    data-title="Redefinir 2FA"
                    data-msg="Deseja remover a autenticação em duas etapas de <?= $nomeEsc ?>?"
                    data-btn="Redefinir"
                    data-btn-cls="btn-warning"
                    data-btn-ico="bx-shield-x">
                    <i class="bx bx-shield-x"></i><span class="mapos-dots-label">Redefinir 2FA</span>
                </button>
            <?php else : ?>
                <button type="button" class="mapos-dots-item is-extra is-disabled-action" disabled aria-disabled="true" title="Usuário sem 2FA ativo" role="menuitem">
                    <i class="bx bx-shield-x"></i><span class="mapos-dots-label">Redefinir 2FA</span>
                </button>
            <?php endif; ?>
            <?php if ($bloqExcluir) : ?>
                <button type="button" class="mapos-dots-item is-del is-disabled-action" disabled aria-disabled="true" title="<?= $esc($motivoExcluir) ?>" role="menuitem">
                    <i class="bx bx-trash"></i><span class="mapos-dots-label">Excluir</span>
                </button>
            <?php else : ?>
                <button type="button" class="mapos-dots-item is-del js-eac-action" role="menuitem"
                    data-action="<?= site_url('usuarios/excluir') ?>"
                    data-id="<?= $id ?>"
                    data-title="Excluir Usuário"
                    data-msg="Deseja excluir definitivamente <?= $nomeEsc ?>?"
                    data-btn="Excluir"
                    data-btn-cls="btn-danger"
                    data-btn-ico="bx-trash">
                    <i class="bx bx-trash"></i><span class="mapos-dots-label">Excluir</span>
                </button>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
};
?>
<link rel="stylesheet" href="<?= base_url('assets/css/erp-acesso.css?v=' . $cssVer) ?>">

<div class="eac-root<?= $isDarkUsr ? ' is-dark' : '' ?>">
    <div class="eac-header">
        <div class="eac-title-wrap">
            <span class="eac-title-icon"><i class="bx bx-group"></i></span>
            <div>
                <h5>Usuários e Acessos</h5>
                <div class="eac-title-sub">Gerencie contas, perfis de permissão e segurança de acesso</div>
            </div>
        </div>
        <div class="eac-header-actions">
            <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'cPermissao')) : ?>
                <a href="<?= site_url('permissoes') ?>" class="button btn btn-info">
                    <span class="button__icon"><i class="bx bx-lock-alt"></i></span>
                    <span class="button__text2">Permissões</span>
                </a>
            <?php endif; ?>
            <a href="<?= site_url('usuarios/adicionar') ?>" class="button btn btn-success<?= $this->permission->checkPermission($this->session->userdata('permissao'), 'cPermissao') ? '' : ' is-solo' ?>">
                <span class="button__icon"><i class="bx bx-plus-circle"></i></span>
                <span class="button__text2">Novo Usuário</span>
            </a>
        </div>
    </div>

    <div class="eac-kpis">
        <div class="eac-kpi">
            <span class="eac-kpi-ico"><i class="bx bx-group"></i></span>
            <div class="eac-kpi-body">
                <span class="eac-kpi-lbl">Total</span>
                <span class="eac-kpi-val"><?= (int) $stats['total'] ?></span>
            </div>
        </div>
        <div class="eac-kpi">
            <span class="eac-kpi-ico is-pos"><i class="bx bx-user-check"></i></span>
            <div class="eac-kpi-body">
                <span class="eac-kpi-lbl">Ativos</span>
                <span class="eac-kpi-val"><?= (int) $stats['ativos'] ?></span>
            </div>
        </div>
        <div class="eac-kpi">
            <span class="eac-kpi-ico is-warn"><i class="bx bx-time-five"></i></span>
            <div class="eac-kpi-body">
                <span class="eac-kpi-lbl">Expirados</span>
                <span class="eac-kpi-val"><?= (int) $stats['expirados'] ?></span>
            </div>
        </div>
        <div class="eac-kpi">
            <span class="eac-kpi-ico is-purple"><i class="bx bx-shield-alt-2"></i></span>
            <div class="eac-kpi-body">
                <span class="eac-kpi-lbl">Com 2FA</span>
                <span class="eac-kpi-val"><?= (int) $stats['com_2fa'] ?></span>
            </div>
        </div>
    </div>

    <form method="get" action="<?= site_url('usuarios') ?>" class="eac-card">
        <div class="eac-filter-grid">
            <div class="eac-field eac-f-search">
                <label for="usrFiltroPesq">Buscar</label>
                <input type="search" id="usrFiltroPesq" name="pesquisa" value="<?= $esc($fPesq) ?>" placeholder="Nome, e-mail, CPF ou telefone">
            </div>
            <div class="eac-field">
                <label for="usrFiltroPerm">Perfil</label>
                <select id="usrFiltroPerm" name="permissao">
                    <option value="">Todos os perfis</option>
                    <?php foreach ($permFiltro as $pf) : ?>
                        <option value="<?= (int) $pf->idPermissao ?>" <?= $fPerm === (int) $pf->idPermissao ? 'selected' : '' ?>>
                            <?= $esc($pf->nome) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="eac-field">
                <label for="usrFiltroSit">Situação</label>
                <select id="usrFiltroSit" name="situacao">
                    <option value="" <?= $fSit === '' ? 'selected' : '' ?>>Todas</option>
                    <option value="ativos" <?= $fSit === 'ativos' ? 'selected' : '' ?>>Ativos</option>
                    <option value="inativos" <?= $fSit === 'inativos' ? 'selected' : '' ?>>Inativos</option>
                    <option value="expirados" <?= $fSit === 'expirados' ? 'selected' : '' ?>>Expirados</option>
                </select>
            </div>
            <button type="submit" class="button btn btn-primary">
                <span class="button__icon"><i class="bx bx-search"></i></span>
                <span class="button__text2">Filtrar</span>
            </button>
            <a href="<?= site_url('usuarios') ?>" class="button btn btn-warning">
                <span class="button__icon"><i class="bx bx-eraser"></i></span>
                <span class="button__text2">Limpar</span>
            </a>
        </div>
    </form>

    <div class="eac-card eac-card-tight">
        <?php if (empty($results)) : ?>
            <div class="eac-empty">Nenhum usuário encontrado com os filtros selecionados.</div>
        <?php else : ?>
            <div class="eac-desktop-view">
                <div class="eac-table-wrap">
                    <table class="eac-table table-custom" data-no-dots="1">
                        <thead>
                            <tr>
                                <th class="tc" style="width:52px;">#</th>
                                <th>Usuário</th>
                                <th>Contato</th>
                                <th>Perfil</th>
                                <th class="tc">Situação</th>
                                <th class="tc">Último Acesso</th>
                                <th class="tc">Validade</th>
                                <th class="tc" style="width:68px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $r) :
                                $id = (int) $r->idUsuarios;
                                $ativo = ((int) $r->situacao === 1);
                                $expRaw = (string) ($r->dataExpiracao ?? '');
                                $temExp = ($expRaw !== '' && $expRaw !== '0000-00-00');
                                $expirado = $temExp && ($expRaw < $hoje);
                                $validadeFmt = $temExp ? date('d/m/Y', strtotime($expRaw)) : 'Sem limite';
                                $contato = trim((string) ($r->celular ?: $r->telefone));
                                $tem2fa = ! empty($r->totp_secreto);
                                $usrOverrides = Permission::decodeUserOverrides((string) ($r->permissoes_custom ?? ''));
                                $ovrAllow = 0;
                                $ovrDeny = 0;
                                foreach ($usrOverrides as $ovVal) {
                                    if ($ovVal === 1) {
                                        $ovrAllow++;
                                    } else {
                                        $ovrDeny++;
                                    }
                                }
                                $ovrTotal = $ovrAllow + $ovrDeny;
                                $ovrTitle = trim(($ovrAllow > 0 ? '+' . $ovrAllow . ' liberada(s) ' : '') . ($ovrDeny > 0 ? '-' . $ovrDeny . ' bloqueada(s)' : ''));
                                ?>
                                <tr>
                                    <td class="tc"><strong><?= $id ?></strong></td>
                                    <td>
                                        <div class="eac-user-cell">
                                            <span class="eac-avatar"><?= $esc($iniciais((string) $r->nome)) ?></span>
                                            <div class="eac-user-info">
                                                <div class="eac-user-name-row">
                                                    <span class="eac-user-name"><?= $esc($r->nome) ?></span>
                                                    <?php if ($id === 1) : ?><span class="eac-badge is-accent">Admin</span><?php endif; ?>
                                                    <?php if ($id === $meuId) : ?><span class="eac-badge is-purple">Você</span><?php endif; ?>
                                                    <?php if ($tem2fa) : ?><span class="eac-badge is-pos"><i class="bx bx-shield-alt-2"></i> 2FA</span><?php endif; ?>
                                                </div>
                                                <span class="eac-user-email"><?= $esc($r->email) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= $contato !== '' ? $esc($contato) : '—' ?></td>
                                    <td>
                                        <div class="eac-user-name-row">
                                            <span class="eac-badge<?= isset($r->permissao_situacao) && (int) $r->permissao_situacao === 0 ? ' is-warn' : '' ?>">
                                                <?= $esc($r->permissao ?: 'Sem perfil') ?>
                                            </span>
                                            <?php if ($ovrTotal > 0) : ?>
                                                <span class="eac-badge is-purple" title="<?= $esc($ovrTitle) ?>">Personalizado</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="tc">
                                        <?php if (! $ativo) : ?>
                                            <span class="eac-badge is-neg">Inativo</span>
                                        <?php elseif ($expirado) : ?>
                                            <span class="eac-badge is-warn">Expirado</span>
                                        <?php else : ?>
                                            <span class="eac-badge is-pos">Ativo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="tc">
                                        <?php
                                        $ultLog = (string) ($r->ultimo_login ?? '');
                                        $ultIp = trim((string) ($r->ultimo_ip ?? ''));
                                        if ($ultLog !== '' && $ultLog !== '0000-00-00 00:00:00') : ?>
                                            <div class="eac-last-login">
                                                <span><?= date('d/m/Y H:i', strtotime($ultLog)) ?></span>
                                                <?php if ($ultIp !== '') : ?><small><?= $esc($ultIp) ?></small><?php endif; ?>
                                            </div>
                                        <?php else : ?>
                                            <span class="eac-user-email">Nunca</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="tc"><?= $esc($validadeFmt) ?></td>
                                    <td class="tc mapos-dots-cell"><?= $renderMenu($r) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="eac-mobile-view">
                <div class="eac-mobile-grid">
                    <?php foreach ($results as $r) :
                        $id = (int) $r->idUsuarios;
                        $ativo = ((int) $r->situacao === 1);
                        $expRaw = (string) ($r->dataExpiracao ?? '');
                        $temExp = ($expRaw !== '' && $expRaw !== '0000-00-00');
                        $expirado = $temExp && ($expRaw < $hoje);
                        $validadeFmt = $temExp ? date('d/m/Y', strtotime($expRaw)) : 'Sem limite';
                        $contato = trim((string) ($r->celular ?: $r->telefone));
                        $tem2fa = ! empty($r->totp_secreto);
                        $usrOverridesMob = Permission::decodeUserOverrides((string) ($r->permissoes_custom ?? ''));
                        $ovrTotalMob = count($usrOverridesMob);
                        ?>
                        <div class="eac-mcard">
                            <div class="eac-mcard-head">
                                <div class="eac-user-cell">
                                    <span class="eac-avatar"><?= $esc($iniciais((string) $r->nome)) ?></span>
                                    <div class="eac-user-info">
                                        <span class="eac-user-name"><?= $esc($r->nome) ?></span>
                                        <span class="eac-user-email">#<?= $id ?> · <?= $esc($r->email) ?></span>
                                    </div>
                                </div>
                                <?= $renderMenu($r) ?>
                            </div>
                            <div class="eac-mcard-badges">
                                <?php if (! $ativo) : ?>
                                    <span class="eac-badge is-neg">Inativo</span>
                                <?php elseif ($expirado) : ?>
                                    <span class="eac-badge is-warn">Expirado</span>
                                <?php else : ?>
                                    <span class="eac-badge is-pos">Ativo</span>
                                <?php endif; ?>
                                <?php if ($id === 1) : ?><span class="eac-badge is-accent">Admin</span><?php endif; ?>
                                <?php if ($id === $meuId) : ?><span class="eac-badge is-purple">Você</span><?php endif; ?>
                                <?php if ($tem2fa) : ?><span class="eac-badge is-pos">2FA</span><?php endif; ?>
                                <?php if ($ovrTotalMob > 0) : ?><span class="eac-badge is-purple">Personalizado</span><?php endif; ?>
                            </div>
                            <div class="eac-mcard-rows">
                                <div class="eac-mcard-row">
                                    <small>Perfil</small>
                                    <strong><?= $esc($r->permissao ?: 'Sem perfil') ?></strong>
                                </div>
                                <div class="eac-mcard-row">
                                    <small>Validade</small>
                                    <strong><?= $esc($validadeFmt) ?></strong>
                                </div>
                                <div class="eac-mcard-row is-wide">
                                    <small>Último Acesso</small>
                                    <strong><?php
                                        $ultLogMob = (string) ($r->ultimo_login ?? '');
                                        $ultIpMob = trim((string) ($r->ultimo_ip ?? ''));
                                        if ($ultLogMob !== '' && $ultLogMob !== '0000-00-00 00:00:00') {
                                            echo date('d/m/Y H:i', strtotime($ultLogMob)) . ($ultIpMob !== '' ? ' · ' . $esc($ultIpMob) : '');
                                        } else {
                                            echo 'Nunca acessou';
                                        }
                                    ?></strong>
                                </div>
                                <?php if ($contato !== '') : ?>
                                    <div class="eac-mcard-row is-wide">
                                        <small>Contato</small>
                                        <strong><?= $esc($contato) ?></strong>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="eac-pagination">
        <?= $this->pagination->create_links(); ?>
    </div>
</div>

<div id="eacActionModal" class="modal hide fade eac-modal<?= $isDarkUsr ? ' is-dark' : '' ?>" tabindex="-1" role="dialog" aria-labelledby="eacActionModalTitle" aria-hidden="true">
    <form method="post" action="" id="eacActionForm" style="margin:0;">
        <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
        <input type="hidden" name="id" id="eacActionId" value="">
        <div class="modal-header">
            <h5 id="eacActionModalTitle"><i class="bx bx-help-circle"></i> <span>Confirmar</span></h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">×</button>
        </div>
        <div class="modal-body" id="eacActionMsg">Deseja confirmar esta ação?</div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-danger" id="eacActionSubmit">
                <span class="button__icon"><i class="bx bx-check" id="eacActionSubmitIco"></i></span>
                <span class="button__text2" id="eacActionSubmitTxt">Confirmar</span>
            </button>
        </div>
    </form>
</div>

<script>
(function ($) {
    'use strict';
    var $modal = $('#eacActionModal');
    if ($modal.length && $modal[0].parentNode !== document.body) {
        document.body.appendChild($modal[0]);
    }
    $modal.on('show show.bs.modal', function () {
        document.documentElement.classList.add('eac-modal-open');
        document.body.classList.add('eac-modal-open');
    });
    $modal.on('hidden hidden.bs.modal', function () {
        document.documentElement.classList.remove('eac-modal-open');
        document.body.classList.remove('eac-modal-open');
    });
    $(document).on('click', '.js-eac-action', function (e) {
        e.preventDefault();
        var $b = $(this);
        $('#eacActionForm').attr('action', $b.attr('data-action') || '');
        $('#eacActionId').val($b.attr('data-id') || '');
        $('#eacActionModalTitle span').text($b.attr('data-title') || 'Confirmar');
        $('#eacActionMsg').text($b.attr('data-msg') || 'Deseja confirmar esta ação?');
        var $sub = $('#eacActionSubmit');
        $sub.removeClass('btn-danger btn-warning btn-success btn-info btn-primary').addClass($b.attr('data-btn-cls') || 'btn-danger');
        $('#eacActionSubmitIco').attr('class', 'bx ' + ($b.attr('data-btn-ico') || 'bx-check'));
        $('#eacActionSubmitTxt').text($b.attr('data-btn') || 'Confirmar');
        if (window.MaposDotsMenu && typeof window.MaposDotsMenu.closeAll === 'function') {
            window.MaposDotsMenu.closeAll();
        }
        $modal.modal('show');
    });
})(window.jQuery);
</script>
