<?php
$isDarkPerm = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$stats = $stats ?? ['total' => 0, 'ativos' => 0, 'inativos' => 0, 'usuarios' => 0];
$fPesq = (string) ($filtro_pesquisa ?? '');
$fSit = (string) ($filtro_situacao ?? '');
$permAtualId = (int) ($perm_atual_id ?? 0);
$esc = static fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$cssVer = @filemtime(FCPATH . 'assets/css/erp-acesso.css') ?: '1';

$badgeClass = static function (string $cls): string {
    if ($cls === 'Acesso Total') {
        return 'is-pos';
    }
    if ($cls === 'Somente Leitura') {
        return 'is-purple';
    }
    if ($cls === 'Sem Acesso') {
        return 'is-neg';
    }

    return 'is-accent';
};

$renderMenu = static function ($r) use ($permAtualId, $esc) {
    $id = (int) $r->idPermissao;
    $isSuper = ($id === 1);
    $isMine = ($id === $permAtualId);
    $ativo = ((int) $r->situacao === 1);
    $totalUsr = (int) ($r->total_usuarios ?? 0);
    $ativosUsr = (int) ($r->usuarios_ativos ?? 0);
    $nomeEsc = $esc($r->nome);

    $bloqDesativar = $ativo && ($isSuper || $isMine || $ativosUsr > 0);
    $motivoDesativar = $isSuper
        ? 'Perfil Administrador principal não pode ser desativado'
        : ($isMine
            ? 'Perfil em uso pela sua própria conta'
            : ($ativosUsr > 0 ? 'Há ' . $ativosUsr . ' usuário(s) ativo(s) neste perfil' : ''));

    $bloqExcluir = ($isSuper || $isMine || $totalUsr > 0);
    $motivoExcluir = $isSuper
        ? 'Perfil Administrador principal não pode ser excluído'
        : ($isMine
            ? 'Perfil em uso pela sua própria conta'
            : ($totalUsr > 0 ? 'Há ' . $totalUsr . ' usuário(s) vinculado(s) a este perfil' : ''));

    ob_start();
    ?>
    <div class="mapos-dots-wrap" data-no-dots="1">
        <button type="button" class="btn-mapos-dots" aria-expanded="false" aria-label="Ações"><i class="bx bx-dots-vertical-rounded"></i></button>
        <div class="mapos-dots-menu" role="menu">
            <a href="<?= site_url('permissoes/editar/' . $id) ?>" class="mapos-dots-item is-edit" role="menuitem">
                <i class="bx bx-edit"></i><span class="mapos-dots-label">Editar</span>
            </a>
            <button type="button" class="mapos-dots-item is-view js-eac-action" role="menuitem"
                data-action="<?= site_url('permissoes/duplicar') ?>"
                data-id="<?= $id ?>"
                data-title="Duplicar Perfil"
                data-msg="Deseja criar uma cópia editável do perfil <?= $nomeEsc ?>?"
                data-btn="Duplicar"
                data-btn-cls="btn-info"
                data-btn-ico="bx-copy">
                <i class="bx bx-copy"></i><span class="mapos-dots-label">Duplicar</span>
            </button>
            <?php if ($bloqDesativar) : ?>
                <button type="button" class="mapos-dots-item is-alt is-disabled-action" disabled aria-disabled="true" title="<?= $esc($motivoDesativar) ?>" role="menuitem">
                    <i class="bx bx-block"></i><span class="mapos-dots-label">Desativar</span>
                </button>
            <?php else : ?>
                <button type="button" class="mapos-dots-item is-alt js-eac-action" role="menuitem"
                    data-action="<?= site_url('permissoes/alternar_situacao') ?>"
                    data-id="<?= $id ?>"
                    data-title="<?= $ativo ? 'Desativar Perfil' : 'Reativar Perfil' ?>"
                    data-msg="<?= $ativo ? 'Deseja desativar o perfil ' . $nomeEsc . '?' : 'Deseja reativar o perfil ' . $nomeEsc . '?' ?>"
                    data-btn="<?= $ativo ? 'Desativar' : 'Reativar' ?>"
                    data-btn-cls="<?= $ativo ? 'btn-warning' : 'btn-success' ?>"
                    data-btn-ico="<?= $ativo ? 'bx-block' : 'bx-check-circle' ?>">
                    <i class="bx <?= $ativo ? 'bx-block' : 'bx-check-circle' ?>"></i><span class="mapos-dots-label"><?= $ativo ? 'Desativar' : 'Reativar' ?></span>
                </button>
            <?php endif; ?>
            <?php if ($bloqExcluir) : ?>
                <button type="button" class="mapos-dots-item is-del is-disabled-action" disabled aria-disabled="true" title="<?= $esc($motivoExcluir) ?>" role="menuitem">
                    <i class="bx bx-trash"></i><span class="mapos-dots-label">Excluir</span>
                </button>
            <?php else : ?>
                <button type="button" class="mapos-dots-item is-del js-eac-action" role="menuitem"
                    data-action="<?= site_url('permissoes/excluir') ?>"
                    data-id="<?= $id ?>"
                    data-title="Excluir Perfil"
                    data-msg="Deseja excluir definitivamente o perfil <?= $nomeEsc ?>?"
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

<div class="eac-root<?= $isDarkPerm ? ' is-dark' : '' ?>">
    <div class="eac-header">
        <div class="eac-title-wrap">
            <span class="eac-title-icon"><i class="bx bx-lock-alt"></i></span>
            <div>
                <h5>Perfis e Permissões</h5>
                <div class="eac-title-sub">Controle acesso a módulos, ações críticas e relatórios por perfil</div>
            </div>
        </div>
        <div class="eac-header-actions">
            <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'cUsuario')) : ?>
                <a href="<?= site_url('usuarios') ?>" class="button btn btn-info">
                    <span class="button__icon"><i class="bx bx-group"></i></span>
                    <span class="button__text2">Usuários</span>
                </a>
            <?php endif; ?>
            <a href="<?= site_url('permissoes/adicionar') ?>" class="button btn btn-success<?= $this->permission->checkPermission($this->session->userdata('permissao'), 'cUsuario') ? '' : ' is-solo' ?>">
                <span class="button__icon"><i class="bx bx-plus-circle"></i></span>
                <span class="button__text2">Novo Perfil</span>
            </a>
        </div>
    </div>

    <div class="eac-kpis">
        <div class="eac-kpi">
            <span class="eac-kpi-ico"><i class="bx bx-shield-alt-2"></i></span>
            <div class="eac-kpi-body">
                <span class="eac-kpi-lbl">Perfis</span>
                <span class="eac-kpi-val"><?= (int) $stats['total'] ?></span>
            </div>
        </div>
        <div class="eac-kpi">
            <span class="eac-kpi-ico is-pos"><i class="bx bx-check-circle"></i></span>
            <div class="eac-kpi-body">
                <span class="eac-kpi-lbl">Ativos</span>
                <span class="eac-kpi-val"><?= (int) $stats['ativos'] ?></span>
            </div>
        </div>
        <div class="eac-kpi">
            <span class="eac-kpi-ico is-neg"><i class="bx bx-block"></i></span>
            <div class="eac-kpi-body">
                <span class="eac-kpi-lbl">Inativos</span>
                <span class="eac-kpi-val"><?= (int) $stats['inativos'] ?></span>
            </div>
        </div>
        <div class="eac-kpi">
            <span class="eac-kpi-ico is-purple"><i class="bx bx-group"></i></span>
            <div class="eac-kpi-body">
                <span class="eac-kpi-lbl">Usuários</span>
                <span class="eac-kpi-val"><?= (int) $stats['usuarios'] ?></span>
            </div>
        </div>
    </div>

    <form method="get" action="<?= site_url('permissoes') ?>" class="eac-card">
        <div class="eac-filter-grid is-perm">
            <div class="eac-field eac-f-search">
                <label for="permFiltroPesq">Buscar</label>
                <input type="search" id="permFiltroPesq" name="pesquisa" value="<?= $esc($fPesq) ?>" placeholder="Nome do perfil">
            </div>
            <div class="eac-field">
                <label for="permFiltroSit">Situação</label>
                <select id="permFiltroSit" name="situacao">
                    <option value="" <?= $fSit === '' ? 'selected' : '' ?>>Todas</option>
                    <option value="ativos" <?= $fSit === 'ativos' ? 'selected' : '' ?>>Ativos</option>
                    <option value="inativos" <?= $fSit === 'inativos' ? 'selected' : '' ?>>Inativos</option>
                </select>
            </div>
            <button type="submit" class="button btn btn-primary">
                <span class="button__icon"><i class="bx bx-search"></i></span>
                <span class="button__text2">Filtrar</span>
            </button>
            <a href="<?= site_url('permissoes') ?>" class="button btn btn-warning">
                <span class="button__icon"><i class="bx bx-eraser"></i></span>
                <span class="button__text2">Limpar</span>
            </a>
        </div>
    </form>

    <div class="eac-card eac-card-tight">
        <?php if (empty($results)) : ?>
            <div class="eac-empty">Nenhum perfil encontrado com os filtros selecionados.</div>
        <?php else : ?>
            <div class="eac-desktop-view">
                <div class="eac-table-wrap">
                    <table class="eac-table table-custom" data-no-dots="1">
                        <thead>
                            <tr>
                                <th class="tc" style="width:52px;">#</th>
                                <th>Perfil</th>
                                <th class="tc">Usuários</th>
                                <th>Permissões Ativas</th>
                                <th class="tc">Situação</th>
                                <th class="tc">Criação</th>
                                <th class="tc" style="width:68px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $r) :
                                $id = (int) $r->idPermissao;
                                $ativo = ((int) $r->situacao === 1);
                                $fillCls = $r->classificacao === 'Acesso Total' ? ' is-full' : ($r->classificacao === 'Somente Leitura' ? ' is-ro' : '');
                                $dataFmt = ! empty($r->data) && $r->data !== '0000-00-00' ? date('d/m/Y', strtotime($r->data)) : '—';
                                ?>
                                <tr>
                                    <td class="tc"><strong><?= $id ?></strong></td>
                                    <td>
                                        <div class="eac-user-name-row">
                                            <span class="eac-user-name"><?= $esc($r->nome) ?></span>
                                            <span class="eac-badge <?= $badgeClass((string) $r->classificacao) ?>"><?= $esc($r->classificacao) ?></span>
                                            <?php if (isset($r->max_desconto_pct) && $r->max_desconto_pct !== null) : ?>
                                                <span class="eac-badge is-warn">Desc. ≤ <?= number_format((float) $r->max_desconto_pct, 1, ',', '.') ?>%</span>
                                            <?php endif; ?>
                                            <?php if ($id === $permAtualId) : ?><span class="eac-badge is-warn">Seu perfil</span><?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="tc"><strong><?= (int) $r->total_usuarios ?></strong></td>
                                    <td>
                                        <div class="eac-prog-wrap">
                                            <div class="eac-prog-bar">
                                                <div class="eac-prog-fill<?= $fillCls ?>" style="width:<?= (int) $r->pct_ativas ?>%;"></div>
                                            </div>
                                            <span class="eac-prog-txt"><?= (int) $r->qtd_ativas ?>/<?= (int) $r->qtd_total ?></span>
                                        </div>
                                    </td>
                                    <td class="tc">
                                        <span class="eac-badge <?= $ativo ? 'is-pos' : 'is-neg' ?>"><?= $ativo ? 'Ativo' : 'Inativo' ?></span>
                                    </td>
                                    <td class="tc"><?= $esc($dataFmt) ?></td>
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
                        $id = (int) $r->idPermissao;
                        $ativo = ((int) $r->situacao === 1);
                        $fillCls = $r->classificacao === 'Acesso Total' ? ' is-full' : ($r->classificacao === 'Somente Leitura' ? ' is-ro' : '');
                        $dataFmt = ! empty($r->data) && $r->data !== '0000-00-00' ? date('d/m/Y', strtotime($r->data)) : '—';
                        ?>
                        <div class="eac-mcard">
                            <div class="eac-mcard-head">
                                <div style="min-width:0;">
                                    <span class="eac-user-email">#<?= $id ?> · <?= $esc($dataFmt) ?></span>
                                    <div class="eac-user-name"><?= $esc($r->nome) ?></div>
                                </div>
                                <?= $renderMenu($r) ?>
                            </div>
                            <div class="eac-mcard-badges">
                                <span class="eac-badge <?= $ativo ? 'is-pos' : 'is-neg' ?>"><?= $ativo ? 'Ativo' : 'Inativo' ?></span>
                                <span class="eac-badge <?= $badgeClass((string) $r->classificacao) ?>"><?= $esc($r->classificacao) ?></span>
                                <?php if (isset($r->max_desconto_pct) && $r->max_desconto_pct !== null) : ?>
                                    <span class="eac-badge is-warn">Desc. ≤ <?= number_format((float) $r->max_desconto_pct, 1, ',', '.') ?>%</span>
                                <?php endif; ?>
                                <?php if ($id === $permAtualId) : ?><span class="eac-badge is-warn">Seu perfil</span><?php endif; ?>
                            </div>
                            <div class="eac-prog-wrap">
                                <div class="eac-prog-bar">
                                    <div class="eac-prog-fill<?= $fillCls ?>" style="width:<?= (int) $r->pct_ativas ?>%;"></div>
                                </div>
                                <span class="eac-prog-txt"><?= (int) $r->qtd_ativas ?>/<?= (int) $r->qtd_total ?></span>
                            </div>
                            <div class="eac-mcard-rows">
                                <div class="eac-mcard-row">
                                    <small>Usuários vinculados</small>
                                    <strong><?= (int) $r->total_usuarios ?></strong>
                                </div>
                                <div class="eac-mcard-row">
                                    <small>Usuários ativos</small>
                                    <strong><?= (int) $r->usuarios_ativos ?></strong>
                                </div>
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

<div id="eacPermModal" class="modal hide fade eac-modal<?= $isDarkPerm ? ' is-dark' : '' ?>" tabindex="-1" role="dialog" aria-labelledby="eacPermModalTitle" aria-hidden="true">
    <form method="post" action="" id="eacPermModalForm" style="margin:0;">
        <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
        <input type="hidden" name="id" id="eacPermModalId" value="">
        <div class="modal-header">
            <h5 id="eacPermModalTitle"><i class="bx bx-help-circle"></i> <span>Confirmar</span></h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">×</button>
        </div>
        <div class="modal-body" id="eacPermModalMsg">Deseja confirmar esta ação?</div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-danger" id="eacPermModalSubmit">
                <span class="button__icon"><i class="bx bx-check" id="eacPermModalIco"></i></span>
                <span class="button__text2" id="eacPermModalTxt">Confirmar</span>
            </button>
        </div>
    </form>
</div>

<script>
(function ($) {
    'use strict';
    var $modal = $('#eacPermModal');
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
        $('#eacPermModalForm').attr('action', $b.attr('data-action') || '');
        $('#eacPermModalId').val($b.attr('data-id') || '');
        $('#eacPermModalTitle span').text($b.attr('data-title') || 'Confirmar');
        $('#eacPermModalMsg').text($b.attr('data-msg') || 'Deseja confirmar esta ação?');
        var $sub = $('#eacPermModalSubmit');
        $sub.removeClass('btn-danger btn-warning btn-success btn-info btn-primary').addClass($b.attr('data-btn-cls') || 'btn-danger');
        $('#eacPermModalIco').attr('class', 'bx ' + ($b.attr('data-btn-ico') || 'bx-check'));
        $('#eacPermModalTxt').text($b.attr('data-btn') || 'Confirmar');
        if (window.MaposDotsMenu && typeof window.MaposDotsMenu.closeAll === 'function') {
            window.MaposDotsMenu.closeAll();
        }
        $modal.modal('show');
    });
})(window.jQuery);
</script>
