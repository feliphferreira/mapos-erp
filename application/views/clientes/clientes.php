<?php
$isDarkCliList = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$podeAddCli = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'aCliente');
$podeVerCli = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'vCliente');
$podeEditarCli = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'eCliente');
$podeExcluirCli = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'dCliente');
$termoPesquisaCli = (string) ($this->input->get('pesquisa') ?? '');

$escCli = static function ($value) {
    $decoded = html_entity_decode((string) ($value ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return htmlspecialchars($decoded, ENT_QUOTES, 'UTF-8');
};

$renderCliDotsMenu = static function ($id, $email, $podeVer, $podeEditar, $podeExcluir) use ($escCli) {
    $idInt = (int) $id;
    $emailStr = trim((string) ($email ?? ''));
    $html = '<div class="mapos-dots-wrap">';
    $html .= '<button type="button" class="btn-mapos-dots" aria-label="Ações" aria-expanded="false"><i class="bx bx-dots-vertical-rounded"></i></button>';
    $html .= '<div class="mapos-dots-menu" role="menu">';

    if ($podeVer) {
        $html .= '<a href="' . site_url('clientes/visualizar/' . $idInt) . '" class="mapos-dots-item is-view" role="menuitem"><i class="bx bx-show"></i><span class="mapos-dots-label">Visualizar</span></a>';
    } else {
        $html .= '<button type="button" class="mapos-dots-item is-view is-disabled-action" disabled aria-disabled="true" title="Sem permissão para visualizar"><i class="bx bx-show"></i><span class="mapos-dots-label">Visualizar</span></button>';
    }

    if ($podeVer && $emailStr !== '') {
        $html .= '<a href="' . site_url('mine') . '?e=' . rawurlencode($emailStr) . '" target="_blank" rel="noopener" class="mapos-dots-item is-alt" role="menuitem"><i class="bx bx-key"></i><span class="mapos-dots-label">Área do Cliente</span></a>';
    } else {
        $motivoArea = !$podeVer ? 'Sem permissão para acessar' : 'Cliente sem e-mail cadastrado';
        $html .= '<button type="button" class="mapos-dots-item is-alt is-disabled-action" disabled aria-disabled="true" title="' . $escCli($motivoArea) . '"><i class="bx bx-key"></i><span class="mapos-dots-label">Área do Cliente</span></button>';
    }

    if ($podeEditar) {
        $html .= '<a href="' . site_url('clientes/editar/' . $idInt) . '" class="mapos-dots-item is-edit" role="menuitem"><i class="bx bx-edit"></i><span class="mapos-dots-label">Editar</span></a>';
    } else {
        $html .= '<button type="button" class="mapos-dots-item is-edit is-disabled-action" disabled aria-disabled="true" title="Sem permissão para editar"><i class="bx bx-edit"></i><span class="mapos-dots-label">Editar</span></button>';
    }

    if ($podeExcluir) {
        $html .= '<a href="#modal-excluir" role="menuitem" data-toggle="modal" data-cliente="' . $idInt . '" cliente="' . $idInt . '" class="mapos-dots-item is-del"><i class="bx bx-trash-alt"></i><span class="mapos-dots-label">Excluir</span></a>';
    } else {
        $html .= '<button type="button" class="mapos-dots-item is-del is-disabled-action" disabled aria-disabled="true" title="Sem permissão para excluir"><i class="bx bx-trash-alt"></i><span class="mapos-dots-label">Excluir</span></button>';
    }

    $html .= '</div></div>';
    return $html;
};
?>
<link rel="stylesheet" href="<?= base_url() ?>assets/css/table-custom.css?v=<?= @filemtime(FCPATH . 'assets/css/table-custom.css') ?: '1'; ?>">
<style>
    .cli-list-root {
        --cli-surface: #ffffff;
        --cli-surface-soft: #f8fafc;
        --cli-border: #e2e8f0;
        --cli-text: #1e293b;
        --cli-muted: #64748b;
        --cli-link: #1d4ed8;
        --cli-accent: #f97316;
        min-width: 0;
        max-width: 100%;
        box-sizing: border-box;
    }

    .cli-list-root.is-dark,
    html.mapos-theme-dark .cli-list-root {
        --cli-surface: #1e2336;
        --cli-surface-soft: #171b2b;
        --cli-border: #2e3650;
        --cli-text: #e2e8f0;
        --cli-muted: #94a3b8;
        --cli-link: #60a5fa;
    }

    .cli-list-root .widget-title {
        margin: 0 0 14px;
    }

    .cli-list-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin: 0 0 14px;
        width: 100%;
        box-sizing: border-box;
    }

    .cli-list-toolbar .cli-add-btn {
        min-height: 36px;
        height: 36px;
        padding: 0 14px 0 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        box-sizing: border-box;
        white-space: nowrap;
        flex: 0 0 auto;
    }

    .cli-list-toolbar .cli-add-btn .button__icon,
    .cli-search-form .cli-search-btn .button__icon {
        flex: 0 0 auto !important;
    }

    .cli-list-toolbar .cli-add-btn .button__text2,
    .cli-search-form .cli-search-btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    .cli-search-form {
        display: grid;
        grid-template-columns: minmax(220px, 360px) auto;
        align-items: center;
        gap: 8px;
        margin: 0 0 0 auto;
        max-width: 100%;
    }

    .cli-search-form input[type="text"] {
        width: 100% !important;
        height: 36px !important;
        margin: 0 !important;
        border-radius: 8px !important;
        box-sizing: border-box !important;
        padding: 0 12px !important;
    }

    .cli-search-form .cli-search-btn {
        height: 36px;
        min-height: 36px;
        min-width: 104px;
        padding: 0 12px 0 0 !important;
        margin: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        box-sizing: border-box;
    }

    .cli-list-widget {
        border-radius: 10px;
        overflow: hidden;
        min-width: 0;
        max-width: 100%;
    }

    .cli-desktop-view {
        display: block;
    }

    .cli-mobile-view {
        display: none;
    }

    tr.row-focus-highlight > td {
        background-color: rgba(72, 192, 192, 0.18) !important;
        transition: background-color 1.2s ease;
    }

    tr.row-focus-highlight > td:first-child {
        box-shadow: inset 4px 0 0 #48C0C0;
    }

    .cli-mobile-card.row-focus-highlight {
        border-color: #48C0C0 !important;
        box-shadow: 0 0 0 2px rgba(72, 192, 192, 0.25) !important;
    }

    .cli-saldo-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        background: rgba(22, 163, 74, 0.14);
        color: #15803d;
        border: 1px solid rgba(22, 163, 74, 0.28);
        text-decoration: none !important;
        white-space: nowrap;
    }

    .cli-list-root.is-dark .cli-saldo-pill,
    html.mapos-theme-dark .cli-saldo-pill {
        background: rgba(34, 197, 94, 0.18);
        color: #86efac;
        border-color: rgba(34, 197, 94, 0.36);
    }

    .cli-tipo-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .cli-tipo-pill.is-cliente {
        background: rgba(22, 163, 74, 0.14);
        color: #15803d;
    }

    .cli-tipo-pill.is-fornecedor {
        background: rgba(37, 99, 235, 0.14);
        color: #1d4ed8;
    }

    .cli-list-root.is-dark .cli-tipo-pill.is-cliente,
    html.mapos-theme-dark .cli-tipo-pill.is-cliente {
        background: rgba(34, 197, 94, 0.2);
        color: #86efac;
    }

    .cli-list-root.is-dark .cli-tipo-pill.is-fornecedor,
    html.mapos-theme-dark .cli-tipo-pill.is-fornecedor {
        background: rgba(59, 130, 246, 0.22);
        color: #93c5fd;
    }

    .cli-mobile-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        padding: 12px;
        box-sizing: border-box;
    }

    .cli-mobile-card {
        background: var(--cli-surface);
        border: 1px solid var(--cli-border);
        border-radius: 12px;
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 0;
        box-sizing: border-box;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
    }

    .cli-mobile-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        min-width: 0;
    }

    .cli-mobile-card-badges {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        min-width: 0;
    }

    .cli-mobile-id {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--cli-muted);
        background: var(--cli-surface-soft);
        border: 1px solid var(--cli-border);
        padding: 2px 8px;
        border-radius: 999px;
    }

    .cli-mobile-name {
        display: block;
        font-size: 15px;
        font-weight: 700;
        color: var(--cli-link);
        text-decoration: none;
        line-height: 1.3;
        word-break: break-word;
    }

    .cli-mobile-name:hover {
        text-decoration: underline;
    }

    .cli-mobile-meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        padding-top: 8px;
        border-top: 1px dashed var(--cli-border);
    }

    .cli-mobile-meta-item {
        background: var(--cli-surface-soft);
        border: 1px solid var(--cli-border);
        border-radius: 8px;
        padding: 7px 9px;
        min-width: 0;
    }

    .cli-mobile-meta-label {
        display: block;
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--cli-muted);
        margin-bottom: 2px;
    }

    .cli-mobile-meta-value {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--cli-text);
        word-break: break-word;
    }

    .cli-mobile-empty {
        grid-column: 1 / -1;
        text-align: center;
        padding: 24px 16px;
        color: var(--cli-muted);
        font-weight: 600;
        background: var(--cli-surface-soft);
        border: 1px dashed var(--cli-border);
        border-radius: 10px;
    }

    .cli-pagination-wrap {
        display: flex;
        justify-content: center;
        margin-top: 10px;
    }

    /* Modal excluir simétrico */
    #modal-excluir .modal-footer {
        display: flex;
        justify-content: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    #modal-excluir .modal-footer::before,
    #modal-excluir .modal-footer::after {
        display: none !important;
        content: none !important;
    }

    #modal-excluir .modal-footer .button.btn {
        min-height: 36px;
        height: 36px;
        padding: 0 14px 0 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        box-sizing: border-box;
    }

    #modal-excluir .modal-footer .button.btn .button__icon {
        flex: 0 0 auto !important;
    }

    #modal-excluir .modal-footer .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    @media (max-width: 960px) {
        .cli-desktop-view {
            display: none !important;
        }

        .cli-mobile-view {
            display: block !important;
        }

        .cli-search-form {
            grid-template-columns: minmax(0, 1fr) auto;
            flex: 1 1 320px;
        }
    }

    @media (max-width: 680px) {
        .cli-list-toolbar {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 10px;
        }

        .cli-list-toolbar .cli-add-btn {
            width: 100%;
            max-width: none !important;
        }

        .cli-search-form {
            width: 100%;
            margin-left: 0;
            grid-template-columns: minmax(0, 1fr) auto;
        }

        .cli-mobile-grid {
            grid-template-columns: minmax(0, 1fr);
            max-width: 480px;
            margin: 0 auto;
            padding: 10px;
        }
    }

    @media (max-width: 480px) {
        #modal-excluir {
            width: calc(100vw - 24px) !important;
            max-width: 420px !important;
            left: 50% !important;
            right: auto !important;
            margin-left: 0 !important;
            transform: translateX(-50%) !important;
        }

        #modal-excluir .modal-footer {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(0, 1fr));
            gap: 8px;
        }

        #modal-excluir .modal-footer .button.btn {
            width: 100% !important;
            margin: 0 !important;
        }
    }
</style>

<div class="new122 cli-list-root<?= $isDarkCliList ? ' is-dark' : ''; ?>">
    <div class="widget-title">
        <span class="icon">
            <i class="fas fa-user"></i>
        </span>
        <h5>Clientes</h5>
    </div>

    <div class="cli-list-toolbar">
        <?php if ($podeAddCli) { ?>
            <a href="<?= base_url() ?>index.php/clientes/adicionar" class="button btn btn-mini btn-success cli-add-btn">
                <span class="button__icon"><i class='bx bx-plus-circle'></i></span>
                <span class="button__text2">Cliente / Fornecedor</span>
            </a>
        <?php } ?>

        <form class="cli-search-form" method="get" action="<?= base_url() ?>index.php/clientes">
            <input type="text" name="pesquisa" id="pesquisa"
                placeholder="Buscar por Nome, Doc, Email ou Telefone..."
                value="<?= $escCli($termoPesquisaCli) ?>">
            <button type="submit" class="button btn btn-mini btn-warning cli-search-btn" aria-label="Pesquisar">
                <span class="button__icon"><i class='bx bx-search-alt'></i></span>
                <span class="button__text2">Buscar</span>
            </button>
        </form>
    </div>

    <div class="widget-box cli-list-widget">
        <div class="widget-content nopadding tab-content">
            <div class="cli-desktop-view table-responsive">
                <table class="table table-bordered table-custom">
                    <thead>
                        <tr>
                            <th>Cod.</th>
                            <th class="col-nome">Nome</th>
                            <th>CPF/CNPJ</th>
                            <th>Contato</th>
                            <th>Celular</th>
                            <th>Saldo</th>
                            <th>Tipo</th>
                            <th class="mapos-dots-col-head">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="tabela-corpo">
                        <?php
                        if (!$results) {
                            echo '<tr><td colspan="8">Nenhum Cliente Cadastrado</td></tr>';
                        } else {
                            foreach ($results as $r) {
                                $isFocused = !empty($focus_id) && (int) $r->idClientes === (int) $focus_id;
                                $rowClass = $isFocused ? ' class="row-focus-highlight"' : '';
                                $saldoCli = (float) ($r->saldo_credito ?? 0);
                                $nomeEsc = $escCli($r->nomeCliente);
                                $docEsc = $escCli($r->documento);
                                $contatoEsc = $escCli($r->contato);
                                $celularEsc = $escCli($r->celular);
                                $saldoHtml = $saldoCli > 0.009
                                    ? '<a href="' . site_url('clientes/visualizar/' . (int) $r->idClientes . '?aba=saldo') . '" class="cli-saldo-pill">R$ ' . number_format($saldoCli, 2, ',', '.') . '</a>'
                                    : '<span style="opacity:.55;">—</span>';
                                $tipoHtml = ((int) ($r->fornecedor ?? 0) === 1)
                                    ? '<span class="cli-tipo-pill is-fornecedor">Fornecedor</span>'
                                    : '<span class="cli-tipo-pill is-cliente">Cliente</span>';

                                echo '<tr id="cliente-row-' . (int) $r->idClientes . '"' . $rowClass . '>';
                                echo '<td>' . (int) $r->idClientes . '</td>';
                                echo '<td class="col-nome"><a href="' . site_url('clientes/visualizar/' . (int) $r->idClientes) . '">' . $nomeEsc . '</a></td>';
                                echo '<td>' . ($docEsc !== '' ? $docEsc : '—') . '</td>';
                                echo '<td>' . ($contatoEsc !== '' ? $contatoEsc : '—') . '</td>';
                                echo '<td>' . ($celularEsc !== '' ? $celularEsc : '—') . '</td>';
                                echo '<td>' . $saldoHtml . '</td>';
                                echo '<td>' . $tipoHtml . '</td>';
                                echo '<td class="mapos-dots-cell">' . $renderCliDotsMenu($r->idClientes, $r->email ?? '', $podeVerCli, $podeEditarCli, $podeExcluirCli) . '</td>';
                                echo '</tr>';
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="cli-mobile-view">
                <div class="cli-mobile-grid" id="cli-mobile-cards">
                    <?php if (!$results) { ?>
                        <div class="cli-mobile-empty">Nenhum Cliente Cadastrado</div>
                    <?php } else { ?>
                        <?php foreach ($results as $r) {
                            $isFocused = !empty($focus_id) && (int) $r->idClientes === (int) $focus_id;
                            $saldoCli = (float) ($r->saldo_credito ?? 0);
                            $nomeEsc = $escCli($r->nomeCliente);
                            $docEsc = $escCli($r->documento);
                            $contatoEsc = $escCli($r->contato);
                            $celularEsc = $escCli($r->celular ?: ($r->telefone ?? ''));
                            $isForn = ((int) ($r->fornecedor ?? 0) === 1);
                            ?>
                            <div class="cli-mobile-card<?= $isFocused ? ' row-focus-highlight' : ''; ?>" id="cli-mobile-card-<?= (int) $r->idClientes; ?>">
                                <div class="cli-mobile-card-head">
                                    <div class="cli-mobile-card-badges">
                                        <span class="cli-mobile-id">#<?= (int) $r->idClientes; ?></span>
                                        <span class="cli-tipo-pill <?= $isForn ? 'is-fornecedor' : 'is-cliente'; ?>">
                                            <?= $isForn ? 'Fornecedor' : 'Cliente'; ?>
                                        </span>
                                    </div>
                                    <?= $renderCliDotsMenu($r->idClientes, $r->email ?? '', $podeVerCli, $podeEditarCli, $podeExcluirCli); ?>
                                </div>

                                <a href="<?= site_url('clientes/visualizar/' . (int) $r->idClientes); ?>" class="cli-mobile-name">
                                    <?= $nomeEsc; ?>
                                </a>

                                <div class="cli-mobile-meta">
                                    <div class="cli-mobile-meta-item">
                                        <span class="cli-mobile-meta-label">CPF/CNPJ</span>
                                        <span class="cli-mobile-meta-value"><?= $docEsc !== '' ? $docEsc : '—'; ?></span>
                                    </div>
                                    <div class="cli-mobile-meta-item">
                                        <span class="cli-mobile-meta-label">Celular</span>
                                        <span class="cli-mobile-meta-value"><?= $celularEsc !== '' ? $celularEsc : '—'; ?></span>
                                    </div>
                                    <div class="cli-mobile-meta-item">
                                        <span class="cli-mobile-meta-label">Contato</span>
                                        <span class="cli-mobile-meta-value"><?= $contatoEsc !== '' ? $contatoEsc : '—'; ?></span>
                                    </div>
                                    <div class="cli-mobile-meta-item">
                                        <span class="cli-mobile-meta-label">Saldo</span>
                                        <span class="cli-mobile-meta-value">
                                            <?php if ($saldoCli > 0.009) { ?>
                                                <a href="<?= site_url('clientes/visualizar/' . (int) $r->idClientes . '?aba=saldo'); ?>" class="cli-saldo-pill">
                                                    R$ <?= number_format($saldoCli, 2, ',', '.'); ?>
                                                </a>
                                            <?php } else { ?>
                                                —
                                            <?php } ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>

    <div class="cli-pagination-wrap">
        <?php echo $this->pagination->create_links(); ?>
    </div>
</div>

<!-- Modal Excluir -->
<div id="modal-excluir" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <form action="<?php echo base_url() ?>index.php/clientes/excluir" method="post">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5 id="myModalLabel">Excluir Cliente</h5>
        </div>
        <div class="modal-body">
            <input type="hidden" id="idCliente" name="id" value="" />
            <h5 style="text-align: center">Deseja realmente excluir este cliente e os dados associados a ele (OS,
                Vendas, Receitas)?</h5>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true"><span class="button__icon"><i
                        class="bx bx-x"></i></span><span class="button__text2">Cancelar</span></button>
            <button type="submit" class="button btn btn-danger"><span class="button__icon"><i class='bx bx-trash'></i></span> <span
                    class="button__text2">Excluir</span></button>
        </div>
    </form>
</div>

<script type="text/javascript">
    (function () {
        window.__posicionarFocoLista = function () {
            var targets = document.querySelectorAll('tr.row-focus-highlight, .cli-mobile-card.row-focus-highlight');
            var row = null;
            for (var i = 0; i < targets.length; i++) {
                if (targets[i].offsetParent !== null) {
                    row = targets[i];
                    break;
                }
            }
            if (!row) return;
            var r = row.getBoundingClientRect();
            var parent = row.parentNode;
            var idx = parent ? Array.prototype.indexOf.call(parent.children, row) : 0;
            if (idx === 0 && r.top >= 0 && r.top <= (window.innerHeight || 800) * 0.6) return;
            if (Math.abs(r.top - 12) <= 4) return;
            var targetTop = Math.max(0, (window.pageYOffset || document.documentElement.scrollTop || 0) + r.top - 12);
            window.scrollTo(0, targetTop);
        };
    })();

    $(document).ready(function () {
        var cliPerms = {
            ver: <?= $podeVerCli ? 'true' : 'false'; ?>,
            editar: <?= $podeEditarCli ? 'true' : 'false'; ?>,
            excluir: <?= $podeExcluirCli ? 'true' : 'false'; ?>
        };

        $(document).on('click', '[data-cliente], [cliente]', function () {
            var cliente = $(this).attr('data-cliente') || $(this).attr('cliente');
            if (cliente) {
                $('#idCliente').val(cliente);
            }
        });

        function decodeAndEscapeHtml(text) {
            var raw = String(text === undefined || text === null ? '' : text);
            if (raw.indexOf('&') !== -1) {
                var ta = document.createElement('textarea');
                ta.innerHTML = raw;
                raw = ta.value;
            }
            return raw
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function buildDotsMenuJs(r) {
            var idEnc = encodeURIComponent(r.id);
            var idEsc = decodeAndEscapeHtml(r.id);
            var emailStr = String(r.email || '').trim();
            var html = '<div class="mapos-dots-wrap">';
            html += '<button type="button" class="btn-mapos-dots" aria-label="Ações" aria-expanded="false"><i class="bx bx-dots-vertical-rounded"></i></button>';
            html += '<div class="mapos-dots-menu" role="menu">';

            if (cliPerms.ver) {
                html += '<a href="<?= site_url('clientes/visualizar/') ?>' + idEnc + '" class="mapos-dots-item is-view" role="menuitem"><i class="bx bx-show"></i><span class="mapos-dots-label">Visualizar</span></a>';
            } else {
                html += '<button type="button" class="mapos-dots-item is-view is-disabled-action" disabled aria-disabled="true" title="Sem permissão para visualizar"><i class="bx bx-show"></i><span class="mapos-dots-label">Visualizar</span></button>';
            }

            if (cliPerms.ver && emailStr !== '') {
                html += '<a href="<?= site_url('mine') ?>?e=' + encodeURIComponent(emailStr) + '" target="_blank" rel="noopener" class="mapos-dots-item is-alt" role="menuitem"><i class="bx bx-key"></i><span class="mapos-dots-label">Área do Cliente</span></a>';
            } else {
                var motivo = !cliPerms.ver ? 'Sem permissão para acessar' : 'Cliente sem e-mail cadastrado';
                html += '<button type="button" class="mapos-dots-item is-alt is-disabled-action" disabled aria-disabled="true" title="' + decodeAndEscapeHtml(motivo) + '"><i class="bx bx-key"></i><span class="mapos-dots-label">Área do Cliente</span></button>';
            }

            if (cliPerms.editar) {
                html += '<a href="<?= site_url('clientes/editar/') ?>' + idEnc + '" class="mapos-dots-item is-edit" role="menuitem"><i class="bx bx-edit"></i><span class="mapos-dots-label">Editar</span></a>';
            } else {
                html += '<button type="button" class="mapos-dots-item is-edit is-disabled-action" disabled aria-disabled="true" title="Sem permissão para editar"><i class="bx bx-edit"></i><span class="mapos-dots-label">Editar</span></button>';
            }

            if (cliPerms.excluir) {
                html += '<a href="#modal-excluir" role="menuitem" data-toggle="modal" data-cliente="' + idEsc + '" cliente="' + idEsc + '" class="mapos-dots-item is-del"><i class="bx bx-trash-alt"></i><span class="mapos-dots-label">Excluir</span></a>';
            } else {
                html += '<button type="button" class="mapos-dots-item is-del is-disabled-action" disabled aria-disabled="true" title="Sem permissão para excluir"><i class="bx bx-trash-alt"></i><span class="mapos-dots-label">Excluir</span></button>';
            }

            html += '</div></div>';
            return html;
        }

        // Busca inteligente em tempo real
        var debounceTimer;
        var cliSearchXhr = null;
        var cliSearchSeq = 0;

        function executarBuscaClientes(q) {
            if (cliSearchXhr && cliSearchXhr.readyState !== 4) {
                cliSearchXhr.abort();
            }
            var mySeq = ++cliSearchSeq;
            cliSearchXhr = $.ajax({
                url: '<?= site_url('clientes/pesquisar') ?>',
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: { q: q, _: Date.now() }
            }).done(function (data) {
                cliSearchXhr = null;
                if (mySeq !== cliSearchSeq) return;
                var tbody = $('#tabela-corpo');
                var mobileGrid = $('#cli-mobile-cards');
                tbody.empty();
                mobileGrid.empty();

                var itens = (data && Array.isArray(data.result)) ? data.result : [];
                if (itens.length === 0) {
                    tbody.append('<tr><td colspan="8">Nenhum resultado encontrado</td></tr>');
                    mobileGrid.append('<div class="cli-mobile-empty">Nenhum resultado encontrado</div>');
                    return;
                }

                $.each(itens, function (i, r) {
                    var isForn = parseInt(r.fornecedor, 10) === 1;
                    var tipoHtml = isForn
                        ? '<span class="cli-tipo-pill is-fornecedor">Fornecedor</span>'
                        : '<span class="cli-tipo-pill is-cliente">Cliente</span>';
                    var saldoVal = parseFloat(r.saldo_credito || 0) || 0;
                    var saldoHtml = saldoVal > 0.009
                        ? '<a href="<?= site_url('clientes/visualizar/'); ?>' + encodeURIComponent(r.id) + '?aba=saldo" class="cli-saldo-pill">R$ ' + saldoVal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</a>'
                        : '<span style="opacity:.55;">—</span>';
                    var saldoMobileHtml = saldoVal > 0.009
                        ? '<a href="<?= site_url('clientes/visualizar/'); ?>' + encodeURIComponent(r.id) + '?aba=saldo" class="cli-saldo-pill">R$ ' + saldoVal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</a>'
                        : '—';

                    var nomeEsc = decodeAndEscapeHtml(r.nome);
                    var docEsc = decodeAndEscapeHtml(r.documento || '') || '—';
                    var contatoEsc = decodeAndEscapeHtml(r.contato || '') || '—';
                    var celEsc = decodeAndEscapeHtml(r.celular || '') || '—';
                    var celMobileEsc = decodeAndEscapeHtml(r.celular || r.telefone || '') || '—';
                    var idEsc = decodeAndEscapeHtml(r.id);
                    var dotsHtml = buildDotsMenuJs(r);

                    var row = '<tr id="cliente-row-' + idEsc + '">' +
                        '<td>' + idEsc + '</td>' +
                        '<td class="col-nome"><a href="<?= site_url('clientes/visualizar/') ?>' + encodeURIComponent(r.id) + '">' + nomeEsc + '</a></td>' +
                        '<td>' + docEsc + '</td>' +
                        '<td>' + contatoEsc + '</td>' +
                        '<td>' + celEsc + '</td>' +
                        '<td>' + saldoHtml + '</td>' +
                        '<td>' + tipoHtml + '</td>' +
                        '<td class="mapos-dots-cell">' + dotsHtml + '</td></tr>';
                    tbody.append(row);

                    var card = '<div class="cli-mobile-card" id="cli-mobile-card-' + idEsc + '">' +
                        '<div class="cli-mobile-card-head">' +
                            '<div class="cli-mobile-card-badges">' +
                                '<span class="cli-mobile-id">#' + idEsc + '</span>' +
                                tipoHtml +
                            '</div>' +
                            dotsHtml +
                        '</div>' +
                        '<a href="<?= site_url('clientes/visualizar/') ?>' + encodeURIComponent(r.id) + '" class="cli-mobile-name">' + nomeEsc + '</a>' +
                        '<div class="cli-mobile-meta">' +
                            '<div class="cli-mobile-meta-item"><span class="cli-mobile-meta-label">CPF/CNPJ</span><span class="cli-mobile-meta-value">' + docEsc + '</span></div>' +
                            '<div class="cli-mobile-meta-item"><span class="cli-mobile-meta-label">Celular</span><span class="cli-mobile-meta-value">' + celMobileEsc + '</span></div>' +
                            '<div class="cli-mobile-meta-item"><span class="cli-mobile-meta-label">Contato</span><span class="cli-mobile-meta-value">' + contatoEsc + '</span></div>' +
                            '<div class="cli-mobile-meta-item"><span class="cli-mobile-meta-label">Saldo</span><span class="cli-mobile-meta-value">' + saldoMobileHtml + '</span></div>' +
                        '</div>' +
                    '</div>';
                    mobileGrid.append(card);
                });

                if (window.MaposDotsMenu) {
                    window.MaposDotsMenu.enhance(tbody[0]);
                    window.MaposDotsMenu.enhance(mobileGrid[0]);
                }
            }).fail(function (xhr, status) {
                if (cliSearchXhr === xhr) cliSearchXhr = null;
                if (status === 'abort' || (xhr && xhr.status === 401)) return;
                if (mySeq !== cliSearchSeq) return;
                if (window.showMaposToast) {
                    window.showMaposToast('Falha ao pesquisar clientes. Tente novamente.', 'error', 2600);
                }
            });
        }

        $('#pesquisa').on('input search', function () {
            clearTimeout(debounceTimer);
            var q = $(this).val().trim();
            if (q.length > 0 && q.length < 2 && !/^\d+$/.test(q)) {
                return;
            }
            debounceTimer = setTimeout(function () {
                executarBuscaClientes(q);
            }, 300);
        });

        $(window).on('pageshow', function (e) {
            if (e.originalEvent && e.originalEvent.persisted) {
                clearTimeout(debounceTimer);
                if (cliSearchXhr && cliSearchXhr.readyState !== 4) {
                    cliSearchXhr.abort();
                }
                cliSearchXhr = null;
            }
        });

        if (window.__posicionarFocoLista) {
            window.__posicionarFocoLista();
        }
    });
</script>
