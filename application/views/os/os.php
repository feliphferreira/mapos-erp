<link rel="stylesheet" href="<?php echo base_url(); ?>assets/js/jquery-ui/css/smoothness/jquery-ui-1.9.2.custom.css" />
<link rel="stylesheet" href="<?php echo base_url(); ?>assets/css/table-custom.css" />
<script type="text/javascript" src="<?php echo base_url() ?>assets/js/jquery-ui/js/jquery-ui-1.9.2.custom.js"></script>
<script src="<?php echo base_url() ?>assets/js/sweetalert2.all.min.js"></script>
<style>
    .table-custom th {
        text-align: center !important;
        vertical-align: middle !important;
    }

    .table-custom th,
    .table-custom td {
        white-space: nowrap;
    }

    .table-custom th.cliente,
    .table-custom td.cliente {
        width: 100%;
    }
    .table-custom td.cliente {
        text-align: left !important;
    }

    /* ── Custom Status Dropdown ── */
    .status-dropdown-wrap {
        position: relative;
        display: inline-block;
    }
    .status-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        width: 132px;
        padding: 3px 6px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        color: #fff;
        cursor: pointer;
        user-select: none;
        white-space: nowrap;
        letter-spacing: .3px;
        box-shadow: 0 2px 6px rgba(0,0,0,.25);
        transition: opacity .15s, box-shadow .15s;
        border: none;
        outline: none;
        background: none;
    }
    .status-pill:hover  { opacity: .88; box-shadow: 0 3px 10px rgba(0,0,0,.35); }
    .status-pill svg    { flex-shrink: 0; }

    .status-dropdown-menu {
        display: none;
        position: fixed;
        z-index: 100035;
        background: #1e2030;
        border-radius: 10px;
        padding: 4px;
        box-shadow: 0 8px 24px rgba(0,0,0,.45);
        width: max-content;
        overflow-y: auto;
        overflow-x: hidden;
        scrollbar-width: thin;
        scrollbar-color: rgba(255,255,255,.2) transparent;
    }
    .status-dropdown-menu::-webkit-scrollbar { width: 4px; }
    .status-dropdown-menu::-webkit-scrollbar-track { background: transparent; }
    .status-dropdown-menu::-webkit-scrollbar-thumb { background: rgba(255,255,255,.2); border-radius: 4px; }
    .status-dropdown-menu.open { display: block; }

    .status-option {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 5px 8px;
        border-radius: 7px;
        cursor: pointer;
        font-size: 11px;
        font-weight: 600;
        color: #fff;
        transition: background .15s;
        white-space: nowrap;
    }
    .status-option:hover {
        background: rgba(255,255,255,.12);
    }
    .status-option.active {
        background: rgba(255,255,255,.18);
    }
    .status-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        flex-shrink: 0;
        border: 2px solid rgba(255,255,255,.45);
    }
    tr.row-focus-highlight > td {
        background-color: rgba(72, 192, 192, 0.18) !important;
        transition: background-color 1.2s ease;
    }
    tr.row-focus-highlight > td:first-child {
        box-shadow: inset 4px 0 0 #48C0C0;
    }

    .os-list-wrapper,
    .os-list-wrapper *,
    .os-list-wrapper *::before,
    .os-list-wrapper *::after {
        box-sizing: border-box;
    }
    .os-toolbar {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin: 10px 0 12px;
        width: 100%;
    }
    .os-top-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .os-top-actions .button.btn,
    .os-filter-search-btn.button.btn {
        height: 36px !important;
        min-height: 36px !important;
        margin: 0 !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        white-space: nowrap;
        overflow: hidden;
        max-width: 100% !important;
    }
    .os-top-actions .button.btn .button__icon,
    .os-filter-search-btn.button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100%;
        padding: 0 10px;
    }
    .os-top-actions .button.btn .button__text2,
    .os-filter-search-btn.button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        height: 100%;
        padding: 0 12px;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .os-filter-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.9fr) minmax(0, 1.15fr) minmax(0, 1fr) minmax(0, 1fr) auto;
        gap: 8px;
        align-items: center;
        width: 100%;
        margin: 0;
    }
    .os-filter-field {
        min-width: 0;
    }
    .os-filter-grid input,
    .os-filter-grid select {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        height: 36px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
    }
    .os-list-wrapper.is-dark .os-filter-grid input,
    .os-list-wrapper.is-dark .os-filter-grid select {
        background-color: #252b3b !important;
        color: #f1f5f9 !important;
        border-color: #3b4761 !important;
        color-scheme: dark;
    }
    tr.is-clickable-row,
    .os-mobile-card.is-clickable-row {
        cursor: pointer;
    }
    .table-custom tbody tr.is-clickable-row:hover > td {
        background-color: rgba(72, 192, 192, 0.08) !important;
    }
    .row-primary-link {
        color: inherit;
        font-weight: 600;
        text-decoration: none;
    }
    .row-primary-link:hover {
        color: #0284c7;
        text-decoration: underline;
    }
    .os-list-wrapper.is-dark .row-primary-link:hover {
        color: #5eead4;
    }
    .os-list-device {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 2px;
        font-size: 11.5px;
        font-weight: 600;
        color: #0f766e;
        max-width: 100%;
        white-space: normal;
        word-break: break-word;
    }
    .os-list-wrapper.is-dark .os-list-device {
        color: #5eead4;
    }

    /* Mobile / telas estreitas */
    .os-mobile-view {
        display: none;
    }
    @media (max-width: 960px) {
        .os-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .os-filter-submit {
            grid-column: 1 / -1;
        }
        .os-filter-search-btn {
            width: 100% !important;
        }
        .os-desktop-view {
            display: none !important;
        }
        .os-mobile-view {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            padding: 12px;
        }
    }
    @media (max-width: 680px) {
        .os-mobile-view {
            grid-template-columns: minmax(0, 1fr);
            padding: 10px;
        }
    }
    @media (max-width: 520px) {
        .os-filter-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .os-top-actions .button.btn {
            width: 100% !important;
        }
    }
    .os-mobile-card {
        min-width: 0;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
        display: flex;
        flex-direction: column;
        gap: 8px;
        transition: border-color .15s, box-shadow .15s;
    }
    .os-mobile-card:hover {
        border-color: #48C0C0;
        box-shadow: 0 4px 12px rgba(72, 192, 192, 0.14);
    }
    .os-mobile-card.row-focus-highlight {
        border-color: #48C0C0;
        box-shadow: 0 0 0 2px rgba(72, 192, 192, 0.35);
        background: rgba(72, 192, 192, 0.07);
    }
    .os-list-wrapper.is-dark .os-mobile-card {
        background: #1e2433;
        border-color: #334155;
        color: #f1f5f9;
    }
    .os-mobile-card-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 8px;
    }
    .os-mobile-card-id {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: #f1f5f9;
        color: #334155;
    }
    .os-list-wrapper.is-dark .os-mobile-card-id {
        background: #273043;
        color: #cbd5e1;
    }
    .os-mobile-card-title {
        font-size: 14px;
        font-weight: 700;
        line-height: 1.3;
        word-break: break-word;
    }
    .os-mobile-meta-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px 10px;
        padding: 8px 0;
        border-top: 1px solid #f1f5f9;
        border-bottom: 1px solid #f1f5f9;
        font-size: 12px;
    }
    .os-list-wrapper.is-dark .os-mobile-meta-grid {
        border-color: #2f384c;
    }
    .os-mobile-meta-item {
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .os-mobile-meta-label {
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: #64748b;
    }
    .os-list-wrapper.is-dark .os-mobile-meta-label {
        color: #94a3b8;
    }
    .os-mobile-card-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
    }
    .os-mobile-empty {
        grid-column: 1 / -1;
        text-align: center;
        padding: 22px 12px;
        color: #64748b;
        font-weight: 600;
    }
    #osListaWrap.is-loading {
        opacity: 0.6;
        transition: opacity 0.15s ease;
    }
</style>
<?php $isDarkOsList = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true); ?>
<div class="new122 os-list-wrapper<?= $isDarkOsList ? ' is-dark' : '' ?>">
    <div class="widget-title" style="margin: -20px 0 0">
        <span class="icon">
            <i class="fas fa-diagnoses"></i>
        </span>
        <h5>Ordens de Serviço</h5>
    </div>
    <div class="os-toolbar">
        <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'aOs')) { ?>
            <div class="os-top-actions">
                <a href="<?php echo base_url(); ?>index.php/os/adicionar" class="button btn btn-mini btn-success">
                    <span class="button__icon"><i class='bx bx-plus-circle'></i></span>
                    <span class="button__text2">Ordem de Serviço</span>
                </a>
            </div>
        <?php } ?>
        <form id="formFiltroOs" method="get" action="<?php echo base_url(); ?>index.php/os/gerenciar" class="os-filter-grid">
            <div class="os-filter-field">
                <input type="text" name="pesquisa" id="pesquisa" placeholder="Cliente, aparelho ou nº da O.S."
                    autocomplete="off" value="<?= htmlspecialchars((string) $this->input->get('pesquisa'), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="os-filter-field">
                <?php
                $statusAtivosOs = $configuration['os_status_list_array'] ?? MY_Controller::getTodosStatusSistema();
                $statusFiltroSel = (string) ($this->input->get('status') ?? '');
                $statusOpcoesFiltro = $statusAtivosOs;
                if ($statusFiltroSel !== '' && ! in_array($statusFiltroSel, $statusOpcoesFiltro, true)) {
                    $statusOpcoesFiltro[] = $statusFiltroSel;
                }
                ?>
                <select name="status" id="">
                    <option value="">Selecione status</option>
                    <?php foreach ($statusOpcoesFiltro as $stOpt) : ?>
                        <option value="<?= htmlspecialchars($stOpt, ENT_QUOTES, 'UTF-8') ?>" <?= $statusFiltroSel === $stOpt ? 'selected' : '' ?>><?= htmlspecialchars($stOpt, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="os-filter-field">
                <input type="text" name="data" autocomplete="off" id="data" placeholder="Data Inicial"
                    class="datepicker" value="<?= htmlspecialchars((string) $this->input->get('data'), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="os-filter-field">
                <input type="text" name="data2" autocomplete="off" id="data2" placeholder="Data Final"
                    class="datepicker" value="<?= htmlspecialchars((string) $this->input->get('data2'), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="os-filter-submit">
                <button type="submit" class="button btn btn-mini btn-warning os-filter-search-btn" title="Pesquisar">
                    <span class="button__icon"><i class='bx bx-search-alt'></i></span>
                    <span class="button__text2">Buscar</span>
                </button>
            </div>
        </form>
    </div>

    <div id="osListaWrap">
    <div class="widget-box" style="margin-top: 8px">
        <div class="widget-content nopadding">
            <?php
            $osPreparedRows = [];
            $this->load->model('os_model');
            if ($results) {
                $podeVerOs = $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');
                $podeAdicionarOs = $this->permission->checkPermission($this->session->userdata('permissao'), 'aOs');
                $podeEditarOs = $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs');
                $podeExcluirOs = $this->permission->checkPermission($this->session->userdata('permissao'), 'dOs');

                foreach ($results as $r) {
                    $isFocused = !empty($focus_id) && (int) $r->idOs === (int) $focus_id;

                    $dataInicial = date('d/m/Y', strtotime($r->dataInicial));
                    $dataFinal = $r->dataFinal != null ? date('d/m/Y', strtotime($r->dataFinal)) : '';

                    switch ($r->status) {
                        case 'Aberto': $cor = '#00cd00'; break;
                        case 'Em Andamento': $cor = '#436eee'; break;
                        case 'Orçamento': $cor = '#CDB380'; break;
                        case 'Negociação': $cor = '#AEB404'; break;
                        case 'Cancelado': $cor = '#CD0000'; break;
                        case 'Finalizado': $cor = '#256'; break;
                        case 'Faturado': $cor = '#B266FF'; break;
                        case 'Aguardando Peças': $cor = '#FF7F00'; break;
                        case 'Aprovado': $cor = '#808080'; break;
                        default: $cor = '#E0E4CC'; break;
                    }

                    $vencGarantia = '';
                    $corGarantia = '';
                    if ($r->garantia && is_numeric($r->garantia)) {
                        $vencGarantia = dateInterval($r->dataFinal, $r->garantia);
                    }
                    if (!empty($vencGarantia)) {
                        $dataGarantia = explode('/', $vencGarantia);
                        $dataGarantiaFormatada = $dataGarantia[2] . '-' . $dataGarantia[1] . '-' . $dataGarantia[0];
                        $corGarantia = (strtotime($dataGarantiaFormatada) >= strtotime(date('d-m-Y'))) ? '#4d9c79' : '#f24c6f';
                    } elseif ($r->garantia == '0') {
                        $vencGarantia = 'Sem Garantia';
                    }

                    $editavel = $this->os_model->isEditable($r->idOs);
                    $rowTargetUrl = '';
                    if ($podeEditarOs && $editavel) {
                        $rowTargetUrl = base_url() . 'index.php/os/editar/' . (int) $r->idOs;
                    } elseif ($podeVerOs) {
                        $rowTargetUrl = base_url() . 'index.php/os/visualizar/' . (int) $r->idOs;
                    }

                    $statusColors = [
                        'Aberto'           => '#00cd00',
                        'Faturado'         => '#B266FF',
                        'Negociação'       => '#AEB404',
                        'Em Andamento'     => '#436eee',
                        'Orçamento'        => '#CDB380',
                        'Finalizado'       => '#225566',
                        'Cancelado'        => '#CD0000',
                        'Aguardando Peças' => '#FF7F00',
                        'Aprovado'         => '#808080',
                    ];
                    ob_start();
                    if ($podeEditarOs) {
                        echo '<div class="status-dropdown-wrap" data-id="' . (int) $r->idOs . '" data-current="' . htmlspecialchars($r->status, ENT_QUOTES, 'UTF-8') . '">';
                        echo '<button type="button" class="status-pill" style="background-color:' . $cor . '">';
                        echo '<svg width="8" height="8" viewBox="0 0 10 10"><circle cx="5" cy="5" r="4" fill="rgba(255,255,255,0.55)"/></svg>';
                        echo htmlspecialchars($r->status, ENT_QUOTES, 'UTF-8');
                        echo '<svg width="10" height="10" viewBox="0 0 24 24" fill="white"><path d="M7 10l5 5 5-5z"/></svg>';
                        echo '</button>';
                        echo '<div class="status-dropdown-menu">';
                        foreach ($statusColors as $st => $corOpt) {
                            if (! in_array($st, $statusAtivosOs, true) && $st !== $r->status) {
                                continue;
                            }
                            $activeClass = ($st == $r->status) ? ' active' : '';
                            echo '<div class="status-option' . $activeClass . '" data-value="' . htmlspecialchars($st, ENT_QUOTES, 'UTF-8') . '" data-color="' . $corOpt . '">';
                            echo '<span class="status-dot" style="background-color:' . $corOpt . '"></span>';
                            echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8');
                            echo '</div>';
                        }
                        echo '</div>';
                        echo '</div>';
                    } else {
                        echo '<span class="badge" style="background-color: ' . $cor . '; border-color: ' . $cor . '">' . htmlspecialchars($r->status, ENT_QUOTES, 'UTF-8') . '</span>';
                    }
                    $statusHtml = ob_get_clean();

                    ob_start();
                    echo '<div class="mapos-dots-wrap">';
                    echo '<button type="button" class="btn-mapos-dots" title="Ações da O.S." aria-label="Ações da O.S. #' . (int) $r->idOs . '" aria-expanded="false"><i class="bx bx-dots-vertical-rounded"></i></button>';
                    echo '<div class="mapos-dots-menu" role="menu">';
                    if ($podeVerOs) {
                        $zapLinkOs = $this->os_model->getWhatsappLinkPublicoOs(
                            (int) $r->idOs,
                            (string) ($r->celular_cliente ?? ''),
                            (string) ($r->telefone_cliente ?? '')
                        );
                        echo '<a href="' . base_url() . 'index.php/os/visualizar/' . $r->idOs . '" class="mapos-dots-item is-view" role="menuitem" title="Visualizar O.S."><i class="bx bx-show"></i><span class="mapos-dots-label">Visualizar</span></a>';
                        echo '<a href="' . htmlspecialchars($zapLinkOs, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener" class="mapos-dots-item is-zap" role="menuitem" title="Enviar link da O.S. no WhatsApp"><i class="bx bxl-whatsapp"></i><span class="mapos-dots-label">Enviar Link</span></a>';
                        echo '<a href="' . base_url() . 'index.php/os/imprimir/' . $r->idOs . '" target="_blank" class="mapos-dots-item is-a4" role="menuitem" title="Imprimir Papel A4"><i class="bx bx-printer"></i><span class="mapos-dots-label">Imprimir A4</span></a>';
                        echo '<a href="' . base_url() . 'index.php/os/imprimirTermica/' . $r->idOs . '" target="_blank" class="mapos-dots-item is-cupom" role="menuitem" title="Imprimir Cupom 80mm"><i class="bx bx-receipt"></i><span class="mapos-dots-label">Cupom 80mm</span></a>';
                        echo '<a href="' . base_url() . 'index.php/os/editar/' . $r->idOs . '#tabChecklist" class="mapos-dots-item is-extra" role="menuitem" title="Checklist Técnico"><i class="bx bx-check-shield"></i><span class="mapos-dots-label">Checklist Técnico</span></a>';
                        if ($r->faturado == 1 || $r->status === 'Faturado') {
                            echo '<a href="' . site_url('pos_servico?focus_os=' . (int) $r->idOs) . '" class="mapos-dots-item is-alt" role="menuitem" title="Acompanhamento Pós-Serviço e Cupom"><i class="bx bx-heart-circle"></i><span class="mapos-dots-label">Pós-Serviço</span></a>';
                        }
                    } else {
                        echo '<button type="button" class="mapos-dots-item is-zap is-disabled-action" role="menuitem" disabled aria-disabled="true" title="Sem permissão para enviar link"><i class="bx bxl-whatsapp"></i><span class="mapos-dots-label">Enviar Link</span></button>';
                    }
                    if ($podeEditarOs) {
                        if ($editavel) {
                            echo '<a href="' . base_url() . 'index.php/os/editar/' . $r->idOs . '" class="mapos-dots-item is-edit" role="menuitem" title="Editar OS"><i class="bx bx-edit"></i><span class="mapos-dots-label">Editar</span></a>';
                        } else {
                            echo '<button type="button" class="mapos-dots-item is-edit is-disabled-action" role="menuitem" disabled aria-disabled="true" title="Esta O.S. não pode ser editada no status atual"><i class="bx bx-edit"></i><span class="mapos-dots-label">Editar</span></button>';
                        }
                    }
                    if ($podeAdicionarOs) {
                        $dataOsOrigemTxt = $dataInicial . ($dataFinal !== '' && $dataFinal !== $dataInicial ? (' a ' . $dataFinal) : '');
                        echo '<button type="button" class="mapos-dots-item is-alt btn-copiar-os" role="menuitem" data-id="' . (int) $r->idOs . '" data-cliente="' . htmlspecialchars((string) $r->nomeCliente, ENT_QUOTES, 'UTF-8') . '" data-data-origem="' . htmlspecialchars($dataOsOrigemTxt, ENT_QUOTES, 'UTF-8') . '" title="Copiar O.S."><i class="bx bx-copy"></i><span class="mapos-dots-label">Copiar</span></button>';
                    } else {
                        echo '<button type="button" class="mapos-dots-item is-alt is-disabled-action" role="menuitem" disabled aria-disabled="true" title="Sem permissão para adicionar O.S."><i class="bx bx-copy"></i><span class="mapos-dots-label">Copiar</span></button>';
                    }
                    if ($podeExcluirOs) {
                        if ($editavel) {
                            echo '<a href="#modal-excluir" role="menuitem" data-toggle="modal" os="' . $r->idOs . '" class="mapos-dots-item is-del" title="Excluir OS"><i class="bx bx-trash-alt"></i><span class="mapos-dots-label">Excluir</span></a>';
                        } else {
                            echo '<button type="button" class="mapos-dots-item is-del is-disabled-action" role="menuitem" disabled aria-disabled="true" title="Esta O.S. não pode ser excluída no status atual"><i class="bx bx-trash-alt"></i><span class="mapos-dots-label">Excluir</span></button>';
                        }
                    }
                    echo '</div>';
                    echo '</div>';
                    $dotsHtml = ob_get_clean();

                    $modeloLista = trim((string) ($r->modelo_aparelho ?? ''));
                    $clientSafe = htmlspecialchars((string) $r->nomeCliente, ENT_QUOTES, 'UTF-8');
                    $clientDisplayHtml = $rowTargetUrl !== ''
                        ? '<a href="' . htmlspecialchars($rowTargetUrl, ENT_QUOTES, 'UTF-8') . '" class="row-primary-link">' . $clientSafe . '</a>'
                        : '<span>' . $clientSafe . '</span>';
                    $modeloDisplayHtml = $modeloLista !== ''
                        ? '<div class="os-list-device" title="' . htmlspecialchars($modeloLista, ENT_QUOTES, 'UTF-8') . '"><i class="bx bx-mobile-alt"></i> <span>' . htmlspecialchars($modeloLista, ENT_QUOTES, 'UTF-8') . '</span></div>'
                        : '';

                    $osPreparedRows[] = [
                        'idOs' => (int) $r->idOs,
                        'isFocused' => $isFocused,
                        'rowTargetUrl' => $rowTargetUrl,
                        'clientDisplayHtml' => $clientDisplayHtml,
                        'modeloDisplayHtml' => $modeloDisplayHtml,
                        'dataInicial' => $dataInicial,
                        'dataFinal' => $dataFinal,
                        'vencGarantia' => $vencGarantia,
                        'corGarantia' => $corGarantia,
                        'valorTotalFmt' => 'R$ ' . number_format($r->totalProdutos + $r->totalServicos, 2, ',', '.'),
                        'descontoFmt' => 'R$ ' . number_format(floatval($r->desconto), 2, ',', '.'),
                        'faturadoFmt' => 'R$ ' . number_format($r->faturado ? floatval($r->valor_desconto) : 0.00, 2, ',', '.'),
                        'statusHtml' => $statusHtml,
                        'vendedorNome' => trim((string) ($r->vendedor_nome ?? '')),
                        'comissaoObs' => trim((string) ($r->comissao_obs ?? '')),
                        'dotsHtml' => $dotsHtml,
                    ];
                }
            }
            $exibirColVendedorOs = ! isset($configuration['comissao_exibir_coluna_listagens']) || ! empty($configuration['comissao_exibir_coluna_listagens']);
            ?>
            <div class="table-responsive os-desktop-view">
                <table class="table table-bordered table-custom">
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th class="cliente">Cliente</th>
                            <?php if ($exibirColVendedorOs) : ?><th>Vendedor</th><?php endif; ?>
                            <th>Data Inicial</th>
                            <th>Data Final</th>
                            <th>Venc. Garantia</th>
                            <th>Valor Total</th>
                            <th>Desconto</th>
                            <th>V.T (Faturado)</th>
                            <th>Status</th>
                            <th style="text-align:center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$osPreparedRows) {
                            echo '<tr><td colspan="' . ($exibirColVendedorOs ? 11 : 10) . '">Nenhuma OS Cadastrada</td></tr>';
                        } else {
                            foreach ($osPreparedRows as $row) {
                                $classes = [];
                                if ($row['isFocused']) {
                                    $classes[] = 'row-focus-highlight';
                                }
                                if ($row['rowTargetUrl'] !== '') {
                                    $classes[] = 'is-clickable-row';
                                }
                                $classAttr = ! empty($classes) ? ' class="' . implode(' ', $classes) . '"' : '';
                                $hrefAttr = $row['rowTargetUrl'] !== '' ? ' data-href="' . htmlspecialchars($row['rowTargetUrl'], ENT_QUOTES, 'UTF-8') . '"' : '';

                                echo '<tr id="os-row-' . $row['idOs'] . '"' . $classAttr . $hrefAttr . '>';
                                echo '<td>' . $row['idOs'] . '</td>';
                                echo '<td class="cliente">' . $row['clientDisplayHtml'] . $row['modeloDisplayHtml'] . '</td>';
                                if ($exibirColVendedorOs) {
                                    $vendTxtOs = $row['vendedorNome'] !== '' ? htmlspecialchars($row['vendedorNome'], ENT_QUOTES, 'UTF-8') : '<span style="opacity:.5;">—</span>';
                                    $vendTitleOs = $row['comissaoObs'] !== '' ? ' title="' . htmlspecialchars($row['comissaoObs'], ENT_QUOTES, 'UTF-8') . '"' : '';
                                    echo '<td' . $vendTitleOs . '>' . $vendTxtOs . '</td>';
                                }
                                echo '<td>' . $row['dataInicial'] . '</td>';
                                echo '<td>' . $row['dataFinal'] . '</td>';
                                echo '<td><span class="badge" style="background-color: ' . $row['corGarantia'] . '; border-color: ' . $row['corGarantia'] . '">' . $row['vencGarantia'] . '</span></td>';
                                echo '<td>' . $row['valorTotalFmt'] . '</td>';
                                echo '<td>' . $row['descontoFmt'] . '</td>';
                                echo '<td>' . $row['faturadoFmt'] . '</td>';
                                echo '<td>' . $row['statusHtml'] . '</td>';
                                echo '<td class="mapos-dots-cell" style="text-align:center">' . $row['dotsHtml'] . '</td>';
                                echo '</tr>';
                            }
                        } ?>
                    </tbody>
                </table>
            </div>

            <div class="os-mobile-view">
                <?php if (!$osPreparedRows) { ?>
                    <div class="os-mobile-empty">Nenhuma OS Cadastrada</div>
                <?php } else {
                    foreach ($osPreparedRows as $row) {
                        $cardClasses = ['os-mobile-card'];
                        if ($row['isFocused']) {
                            $cardClasses[] = 'row-focus-highlight';
                        }
                        if ($row['rowTargetUrl'] !== '') {
                            $cardClasses[] = 'is-clickable-row';
                        }
                        $cardHrefAttr = $row['rowTargetUrl'] !== '' ? ' data-href="' . htmlspecialchars($row['rowTargetUrl'], ENT_QUOTES, 'UTF-8') . '"' : '';
                        ?>
                        <div class="<?= implode(' ', $cardClasses) ?>"<?= $cardHrefAttr ?>>
                            <div class="os-mobile-card-head">
                                <div>
                                    <span class="os-mobile-card-id">O.S. #<?= $row['idOs'] ?></span>
                                    <div class="os-mobile-card-title" style="margin-top: 4px;"><?= $row['clientDisplayHtml'] ?></div>
                                    <?= $row['modeloDisplayHtml'] ?>
                                </div>
                                <div class="os-mobile-actions"><?= $row['dotsHtml'] ?></div>
                            </div>
                            <div class="os-mobile-meta-grid">
                                <div class="os-mobile-meta-item">
                                    <span class="os-mobile-meta-label">Entrada</span>
                                    <span><?= $row['dataInicial'] ?></span>
                                </div>
                                <div class="os-mobile-meta-item">
                                    <span class="os-mobile-meta-label">Entrega / Final</span>
                                    <span><?= $row['dataFinal'] !== '' ? $row['dataFinal'] : '—' ?></span>
                                </div>
                                <div class="os-mobile-meta-item">
                                    <span class="os-mobile-meta-label">Valor Total</span>
                                    <span><?= $row['valorTotalFmt'] ?></span>
                                </div>
                                <div class="os-mobile-meta-item">
                                    <span class="os-mobile-meta-label">Faturado</span>
                                    <span><?= $row['faturadoFmt'] ?></span>
                                </div>
                                <?php if ($exibirColVendedorOs && $row['vendedorNome'] !== '') : ?>
                                <div class="os-mobile-meta-item" style="grid-column: 1 / -1;">
                                    <span class="os-mobile-meta-label">Vendedor</span>
                                    <span><?= htmlspecialchars($row['vendedorNome'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="os-mobile-card-foot">
                                <div><?= $row['statusHtml'] ?></div>
                                <?php if ($row['vencGarantia'] !== '') { ?>
                                    <span class="badge" style="background-color: <?= $row['corGarantia'] ?>; border-color: <?= $row['corGarantia'] ?>"><?= $row['vencGarantia'] ?></span>
                                <?php } ?>
                            </div>
                        </div>
                <?php }
                } ?>
            </div>
            <script>
                (function () {
                    var targets = document.querySelectorAll('.row-focus-highlight');
                    var row = null;
                    for (var i = 0; i < targets.length; i++) {
                        if (targets[i].offsetParent !== null) {
                            row = targets[i];
                            break;
                        }
                    }
                    if (!row) return;
                    window.__posicionarFocoLista = function () {
                        var r = row.getBoundingClientRect();
                        var parent = row.parentNode;
                        var idx = parent ? Array.prototype.indexOf.call(parent.children, row) : 0;
                        if (idx === 0 && r.top >= 0 && r.top <= (window.innerHeight || 800) * 0.6) return;
                        if (Math.abs(r.top - 12) <= 4) return;
                        var targetTop = Math.max(0, (window.pageYOffset || document.documentElement.scrollTop || 0) + r.top - 12);
                        window.scrollTo(0, targetTop);
                    };
                    window.__posicionarFocoLista();
                })();
            </script>
        </div>
    </div>

    <?php echo $this->pagination->create_links(); ?>
    </div>

    <!-- Modal -->
    <div id="modal-excluir" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
        aria-hidden="true">
        <form action="<?php echo base_url() ?>index.php/os/excluir" method="post">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
                <h5 id="myModalLabel">Excluir OS</h5>
            </div>
            <div class="modal-body">
                <input type="hidden" id="idOs" name="id" value="" />
                <h5 style="text-align: center">Deseja realmente excluir esta OS?</h5>
            </div>
            <div class="modal-footer" style="display:flex;justify-content: center">
                <button class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                    <span class="button__icon"><i class="bx bx-x"></i></span><span
                        class="button__text2">Cancelar</span></button>
                <button class="button btn btn-danger"><span class="button__icon"><i class='bx bx-trash'></i></span>
                    <span class="button__text2">Excluir</span></button>
            </div>
        </form>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        $(document).on('click', 'a', function (event) {
            var os = $(this).attr('os');
            if (os) {
                $('#idOs').val(os);
            }
        });
        $(document).on('click', '#excluir-notificacao', function (event) {
            event.preventDefault();
            $.ajax({
                url: '<?php echo site_url() ?>/os/excluir_notificacao',
                type: 'GET',
                dataType: 'json',
            })
                .done(function (data) {
                    if (data.result == true) {
                        Swal.fire({
                            type: "success",
                            title: "Sucesso",
                            text: "Notificação excluída com sucesso."
                        });
                        location.reload();
                    } else {
                        Swal.fire({
                            type: "success",
                            title: "Sucesso",
                            text: "Ocorreu um problema ao tentar exlcuir notificação."
                        });
                    }
                });
        });

        /* ── Custom status dropdown ── */
        $(document).on('click', '.status-pill', function (e) {
            e.stopPropagation();
            var $btn   = $(this);
            var $wrap  = $btn.closest('.status-dropdown-wrap');
            var $menu  = $wrap.find('.status-dropdown-menu');
            var isOpen = $menu.hasClass('open');

            $('.status-dropdown-menu.open').removeClass('open');
            if (window.MaposDotsMenu) {
                window.MaposDotsMenu.closeAll();
            }

            if (!isOpen) {
                var rect       = $btn[0].getBoundingClientRect();
                var viewH      = window.innerHeight;
                var spaceBelow = viewH - rect.bottom - 10;
                var spaceAbove = rect.top - 10;
                var menuLeft   = rect.left + rect.width / 2;

                // Medir altura real sem conflitar com .open
                $menu.css({ visibility: 'hidden', display: 'block', top: '-9999px', left: '-9999px', 'max-height': 'none' });
                var menuH = $menu.outerHeight();
                $menu.css({ visibility: '', display: '' });

                if (spaceBelow >= menuH) {
                    $menu.css({
                        top: (rect.bottom + 5) + 'px',
                        left: menuLeft + 'px',
                        transform: 'translateX(-50%)',
                        'max-height': spaceBelow + 'px'
                    });
                } else if (spaceAbove >= menuH) {
                    $menu.css({
                        top: (rect.top - menuH - 5) + 'px',
                        left: menuLeft + 'px',
                        transform: 'translateX(-50%)',
                        'max-height': spaceAbove + 'px'
                    });
                } else {
                    var useSide = spaceBelow >= spaceAbove ? 'below' : 'above';
                    var maxH    = Math.max(spaceBelow, spaceAbove);
                    $menu.css({
                        top: useSide === 'below'
                            ? (rect.bottom + 5) + 'px'
                            : (rect.top - maxH - 5) + 'px',
                        left: menuLeft + 'px',
                        transform: 'translateX(-50%)',
                        'max-height': maxH + 'px'
                    });
                }

                $menu.addClass('open');
            }
        });

        $(document).on('click', '.status-option', function (e) {
            e.stopPropagation();
            var $option    = $(this);
            var $wrap      = $option.closest('.status-dropdown-wrap');
            var idOs       = $wrap.data('id');
            var novoStatus = $option.data('value');
            $('.status-dropdown-menu').removeClass('open');

            function enviarAtualizacaoStatusOs(extras) {
                var payload = {
                    id: idOs,
                    status: novoStatus,
                    "<?php echo $this->security->get_csrf_token_name(); ?>": "<?php echo $this->security->get_csrf_hash(); ?>"
                };
                if (extras && extras.destino) {
                    payload.cancelamento_destino = extras.destino;
                    payload.cancelamento_abater_debitos = extras.abater_debitos ? '1' : '0';
                }
                $.ajax({
                    url: '<?php echo base_url() ?>index.php/os/atualizar_status',
                    type: 'POST',
                    data: payload,
                    dataType: 'json',
                    success: function (data) {
                        if (data.redirect) {
                            window.location.href = data.redirect;
                        } else if (data.precisa_decisao && window.MaposCancelarPagoModal) {
                            window.MaposCancelarPagoModal.verificarEAbrir({
                                urlDados: '<?php echo site_url('os/dadosCancelamento/'); ?>' + idOs,
                                docLabel: 'O.S. Nº ' + idOs,
                                onSimples: function () { enviarAtualizacaoStatusOs({ destino: 'devolucao', abater_debitos: 0 }); },
                                onConfirmar: function (decisao) { enviarAtualizacaoStatusOs(decisao); }
                            });
                        } else if (data.result == true) {
                            location.reload();
                        } else {
                            Swal.fire('Erro!', data.message || 'Ocorreu um erro ao atualizar.', 'error')
                                .then(() => location.reload());
                        }
                    },
                    error: function () {
                        Swal.fire('Erro!', 'Ocorreu um erro de comunicação com o servidor.', 'error')
                            .then(() => location.reload());
                    }
                });
            }

            if (String(novoStatus).toLowerCase() === 'cancelado' && window.MaposCancelarPagoModal) {
                window.MaposCancelarPagoModal.verificarEAbrir({
                    urlDados: '<?php echo site_url('os/dadosCancelamento/'); ?>' + idOs,
                    docLabel: 'O.S. Nº ' + idOs,
                    onSimples: function () {
                        Swal.fire({
                            title: 'Tem certeza?',
                            text: 'Deseja alterar o status desta O.S. para ' + novoStatus + '?',
                            type: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#3085d6',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Sim, alterar!',
                            cancelButtonText: 'Cancelar'
                        }).then((result) => {
                            if (result.value) {
                                enviarAtualizacaoStatusOs();
                            }
                        });
                    },
                    onConfirmar: function (decisao) {
                        enviarAtualizacaoStatusOs(decisao);
                    }
                });
                return;
            }

            Swal.fire({
                title: 'Tem certeza?',
                text: 'Deseja alterar o status desta O.S. para ' + novoStatus + '?',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sim, alterar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.value) {
                    enviarAtualizacaoStatusOs();
                }
            });
        });

        $(document).on('click', function () {
            $('.status-dropdown-menu.open').removeClass('open');
        });
        $(".datepicker").datepicker({
            dateFormat: 'dd/mm/yy',
            onSelect: function () {
                $(this).trigger('change');
            }
        });

        if (window.__posicionarFocoLista) {
            window.__posicionarFocoLista();
        }

        // Busca inteligente em tempo real (com abort, timeout e recuperação em retorno de módulo)
        var $osForm = $('#formFiltroOs');
        var $osWrap = $('#osListaWrap');
        var osLiveTimer = null;
        var osLiveXhr = null;
        var osLiveSeq = 0;

        function executarBuscaOsLive() {
            if (!$osForm.length || !$osWrap.length) return;
            if (osLiveXhr && osLiveXhr.readyState !== 4) {
                osLiveXhr.abort();
            }
            var mySeq = ++osLiveSeq;
            var url = $osForm.attr('action') || window.location.pathname;
            var qs = $osForm.serialize();
            $osWrap.addClass('is-loading');

            osLiveXhr = $.ajax({
                url: url,
                type: 'GET',
                dataType: 'html',
                cache: false,
                timeout: 15000,
                data: qs + '&_=' + Date.now()
            }).done(function (html) {
                osLiveXhr = null;
                if (mySeq !== osLiveSeq) return;
                if (typeof window.DOMParser === 'function') {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var nextWrap = doc.getElementById('osListaWrap');
                    if (nextWrap) {
                        $osWrap.html(nextWrap.innerHTML);
                        if (window.MaposDotsMenu) {
                            window.MaposDotsMenu.enhance($osWrap[0]);
                        }
                    }
                }
            }).fail(function (xhr, status) {
                if (osLiveXhr === xhr) osLiveXhr = null;
                if (status === 'abort' || (xhr && xhr.status === 401)) return;
                if (mySeq !== osLiveSeq) return;
                if (window.showMaposToast) {
                    window.showMaposToast('Falha ao filtrar O.S. Tente novamente.', 'error', 2600);
                }
            }).always(function () {
                if (mySeq === osLiveSeq) {
                    $osWrap.removeClass('is-loading');
                }
            });
        }

        $('#pesquisa').on('input search', function () {
            clearTimeout(osLiveTimer);
            var q = $(this).val().trim();
            if (q.length > 0 && q.length < 2 && !/^\d+$/.test(q)) {
                return;
            }
            osLiveTimer = setTimeout(executarBuscaOsLive, 300);
        });
        $osForm.find('select[name="status"], #data, #data2').on('change', function () {
            clearTimeout(osLiveTimer);
            executarBuscaOsLive();
        });
        $osForm.on('submit', function (e) {
            e.preventDefault();
            clearTimeout(osLiveTimer);
            executarBuscaOsLive();
        });
        $(window).on('pageshow', function (e) {
            if (e.originalEvent && e.originalEvent.persisted) {
                clearTimeout(osLiveTimer);
                if (osLiveXhr && osLiveXhr.readyState !== 4) osLiveXhr.abort();
                osLiveXhr = null;
                $osWrap.removeClass('is-loading');
            }
        });
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible' && $osWrap.hasClass('is-loading') && (!osLiveXhr || osLiveXhr.readyState === 4)) {
                $osWrap.removeClass('is-loading');
            }
        });

        $(document).on('click', '.is-clickable-row', function (e) {
            if ($(e.target).closest('.status-dropdown-wrap, .status-dropdown-menu, .mapos-dots-wrap, .mapos-dots-menu, .os-mobile-actions, a, button, input, select, textarea').length) {
                return;
            }
            if (window.getSelection && window.getSelection().toString().length > 0) {
                return;
            }
            var href = $(this).attr('data-href');
            if (!href) return;
            if (e.ctrlKey || e.metaKey) {
                window.open(href, '_blank', 'noopener');
            } else {
                window.location.href = href;
            }
        });
    });
</script>
<?php $this->load->view('faturamento/modal_cancelar_pago'); ?>
<?php $this->load->view('componentes/modal_copiar_documento', ['tipo' => 'os']); ?>