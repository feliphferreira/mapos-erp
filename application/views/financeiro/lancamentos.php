<link rel="stylesheet" href="<?php echo base_url(); ?>assets/js/jquery-ui/css/smoothness/jquery-ui-1.9.2.custom.css" />
<script type="text/javascript" src="<?php echo base_url() ?>assets/js/jquery-ui/js/jquery-ui-1.9.2.custom.js"></script>
<script src="<?php echo base_url() ?>assets/js/sweetalert2.all.min.js"></script>
<script src="<?php echo base_url() ?>assets/js/dayjs.min.js"></script>

<?php $situacao = $this->input->get('situacao');
$periodo = $this->input->get('periodo');
?>

<link rel="stylesheet" href="<?= base_url('assets/css/financeiro-lancamentos.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/financeiro-lancamentos.css') ?: time() ?>">

<?php
$periodosLista = [
    'hoje' => 'Hoje',
    'ontem' => 'Ontem',
    'semana' => 'Semana',
    'mesAnterior' => 'Mês Anterior',
    'mes' => 'Mês',
    'mesPosterior' => 'Mês Posterior',
    'ano' => 'Ano',
    'todos' => 'Todos',
    'personalizado' => 'Personalizado',
];
$periodoAtual = $this->input->get('periodo');
if ($periodoAtual === null || $periodoAtual === '' || $periodoAtual === 'dia' || ! array_key_exists($periodoAtual, $periodosLista)) {
    $periodoAtual = 'hoje';
}
$periodoAtualLabel = $periodosLista[$periodoAtual];
$isDarkThemeLanc = in_array($configuration['app_theme'] ?? '', ['puredark', 'darkviolet', 'darkorange'], true);
$totalRegistrosLanc = (int) ($configuration['total_rows'] ?? 0);
$podeAddLanc = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'aLancamento');
$podeEditarLanc = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'eLancamento');
$podeExcluirLanc = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'dLancamento');
$tipoFiltro = (string) ($this->input->get('tipo') ?? '');
$statusFiltro = $this->input->get('status');
$avariaFiltro = (string) ($this->input->get('avaria') ?? '');
$origemFiltro = (string) ($this->input->get('origem') ?? '');
$clienteFiltro = (string) ($this->input->get('cliente') ?? '');
$temFiltroEspecifico = in_array($tipoFiltro, ['receita', 'despesa'], true);
$labelTipoFiltro = $tipoFiltro === 'despesa' ? 'Despesas selecionadas' : 'Receitas selecionadas';
$temFiltroAtivoLanc = ($periodoAtual !== 'hoje'
    || $tipoFiltro !== ''
    || ($statusFiltro !== null && $statusFiltro !== '')
    || $avariaFiltro !== ''
    || $origemFiltro !== ''
    || trim($clienteFiltro) !== '');
$vencDeVal = $this->input->get('vencimento_de') !== null ? (string) $this->input->get('vencimento_de') : date('d/m/Y');
$vencAteVal = $this->input->get('vencimento_ate') !== null ? (string) $this->input->get('vencimento_ate') : date('d/m/Y');
?>

<div class="new122 lanc-page<?= $isDarkThemeLanc ? ' is-dark' : '' ?>">
    <header class="lanc-hero">
        <div class="lanc-hero-left">
            <div class="lanc-hero-icon" aria-hidden="true">
                <i class="bx bx-wallet"></i>
            </div>
            <div class="lanc-hero-text">
                <h1 class="lanc-hero-title">Lançamentos Financeiros</h1>
                <p class="lanc-hero-sub">
                    <span>Período: <strong><?= htmlspecialchars($periodoAtualLabel, ENT_QUOTES, 'UTF-8') ?></strong></span>
                    <span class="lanc-hero-dot" aria-hidden="true">&bull;</span>
                    <span><?= number_format($totalRegistrosLanc, 0, ',', '.') ?> <?= $totalRegistrosLanc === 1 ? 'lançamento' : 'lançamentos' ?></span>
                </p>
            </div>
        </div>
        <?php if ($podeAddLanc) : ?>
            <div class="lanc-hero-actions">
                <a href="#modalReceita" data-toggle="modal" role="button" class="button btn btn-success lanc-btn-novo">
                    <span class="button__icon"><i class="bx bx-plus-circle"></i></span>
                    <span class="button__text2" title="Cadastrar nova receita ou despesa">Receita / Despesa</span>
                </a>
            </div>
        <?php endif; ?>
    </header>

    <?php
    $statusFiltroStr = ($statusFiltro === null) ? '' : (string) $statusFiltro;
    $quickAtivo = 'todos';
    if ($statusFiltroStr === 'vencido' && $tipoFiltro === '') {
        $quickAtivo = 'vencido';
    } elseif ($statusFiltroStr === '0' && $tipoFiltro === '') {
        $quickAtivo = 'pendente';
    } elseif ($tipoFiltro === 'receita' && $statusFiltroStr === '') {
        $quickAtivo = 'receita';
    } elseif ($tipoFiltro === 'despesa' && $statusFiltroStr === '') {
        $quickAtivo = 'despesa';
    } elseif ($tipoFiltro !== '' || $statusFiltroStr !== '') {
        $quickAtivo = '';
    }
    ?>
    <nav class="lanc-quick-bar" aria-label="Filtros rápidos">
        <div class="lanc-quick-pills" data-mapos-scroll-hint="1">
            <button type="button" class="lanc-quick-pill<?= $quickAtivo === 'todos' ? ' is-active' : '' ?>" data-quick-tipo="" data-quick-status="">
                <i class="bx bx-list-ul" aria-hidden="true"></i>
                <span>Todos</span>
            </button>
            <button type="button" class="lanc-quick-pill is-receita<?= $quickAtivo === 'receita' ? ' is-active' : '' ?>" data-quick-tipo="receita" data-quick-status="">
                <i class="bx bx-trending-up" aria-hidden="true"></i>
                <span>Receitas</span>
            </button>
            <button type="button" class="lanc-quick-pill is-despesa<?= $quickAtivo === 'despesa' ? ' is-active' : '' ?>" data-quick-tipo="despesa" data-quick-status="">
                <i class="bx bx-trending-down" aria-hidden="true"></i>
                <span>Despesas</span>
            </button>
            <button type="button" class="lanc-quick-pill is-pendente<?= $quickAtivo === 'pendente' ? ' is-active' : '' ?>" data-quick-tipo="" data-quick-status="0">
                <i class="bx bx-time-five" aria-hidden="true"></i>
                <span>Pendentes</span>
            </button>
            <button type="button" class="lanc-quick-pill is-vencido<?= $quickAtivo === 'vencido' ? ' is-active' : '' ?>" data-quick-tipo="" data-quick-status="vencido">
                <i class="bx bx-error-circle" aria-hidden="true"></i>
                <span>Vencidos</span>
            </button>
        </div>
    </nav>

    <section class="lanc-filter-card" aria-label="Filtros de lançamentos">
        <form id="formFiltrosLancamentos" action="<?= current_url(); ?>" method="get" class="lanc-filtros-grid">
            <div class="lanc-filtro-item is-col-2 is-full-mobile">
                <label for="lancPeriodoBtn">Período</label>
                <input type="hidden" id="periodo" name="periodo" value="<?= htmlspecialchars($periodoAtual, ENT_QUOTES, 'UTF-8') ?>">
                <div class="lanc-periodo-dd<?= $isDarkThemeLanc ? ' is-dark' : '' ?>" id="lancPeriodoDropdown">
                    <button type="button" id="lancPeriodoBtn" class="lanc-periodo-trigger" aria-haspopup="listbox" aria-expanded="false" aria-controls="lancPeriodoMenu">
                        <span class="lanc-periodo-trigger-label"><?= htmlspecialchars($periodoAtualLabel, ENT_QUOTES, 'UTF-8') ?></span>
                        <i class="bx bx-chevron-down lanc-periodo-caret" aria-hidden="true"></i>
                    </button>
                    <div class="lanc-periodo-menu" id="lancPeriodoMenu" role="listbox" aria-label="Período">
                        <?php foreach ($periodosLista as $pVal => $pLabel) :
                            $isAtivo = ($periodoAtual === $pVal);
                            $isHojeOpt = ($pVal === 'hoje');
                        ?>
                            <button type="button"
                                    role="option"
                                    aria-selected="<?= $isAtivo ? 'true' : 'false' ?>"
                                    class="lanc-periodo-opt<?= $isAtivo ? ' is-active' : '' ?><?= $isHojeOpt ? ' is-hoje' : '' ?>"
                                    data-value="<?= htmlspecialchars($pVal, ENT_QUOTES, 'UTF-8') ?>">
                                <span><?= htmlspecialchars($pLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($isHojeOpt) : ?>
                                    <i class="bx bx-reset" aria-hidden="true" title="Resetar filtros para hoje"></i>
                                <?php endif; ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="lanc-filtro-item is-col-2">
                <label for="vencimento_de">Vencimento de</label>
                <input id="vencimento_de" type="text" class="datepicker" name="vencimento_de" value="<?= htmlspecialchars($vencDeVal, ENT_QUOTES, 'UTF-8') ?>" placeholder="dd/mm/aaaa">
            </div>

            <div class="lanc-filtro-item is-col-2">
                <label for="vencimento_ate">Vencimento até</label>
                <input id="vencimento_ate" type="text" class="datepicker" name="vencimento_ate" value="<?= htmlspecialchars($vencAteVal, ENT_QUOTES, 'UTF-8') ?>" placeholder="dd/mm/aaaa">
            </div>

            <div class="lanc-filtro-item is-col-2">
                <label for="filtro_tipo">Tipo</label>
                <select id="filtro_tipo" name="tipo">
                    <option value="">Todos</option>
                    <option value="receita" <?= $tipoFiltro === 'receita' ? 'selected' : '' ?>>Receita</option>
                    <option value="despesa" <?= $tipoFiltro === 'despesa' ? 'selected' : '' ?>>Despesa</option>
                </select>
            </div>

            <div class="lanc-filtro-item is-col-2">
                <label for="filtro_status">Status</label>
                <select id="filtro_status" name="status">
                    <option value="">Todos</option>
                    <option value="0" <?= (string) $statusFiltro === '0' && $statusFiltro !== null ? 'selected' : '' ?>>Pendente</option>
                    <option value="1" <?= (string) $statusFiltro === '1' ? 'selected' : '' ?>>Pago</option>
                    <option value="vencido" <?= (string) $statusFiltro === 'vencido' ? 'selected' : '' ?>>Vencido</option>
                </select>
            </div>

            <div class="lanc-filtro-item is-col-2">
                <label for="filtro_origem">Origem</label>
                <select id="filtro_origem" name="origem">
                    <option value="">Todos</option>
                    <option value="venda" <?= $origemFiltro === 'venda' ? 'selected' : '' ?>>Vendas</option>
                    <option value="os" <?= $origemFiltro === 'os' ? 'selected' : '' ?>>O.S.</option>
                    <option value="manual" <?= $origemFiltro === 'manual' ? 'selected' : '' ?>>Manuais</option>
                </select>
            </div>

            <div class="lanc-filtro-item is-col-3">
                <label for="filtro_avaria">Perdas por Avaria</label>
                <select id="filtro_avaria" name="avaria">
                    <option value="">Todos</option>
                    <option value="1" <?= $avariaFiltro === '1' ? 'selected' : '' ?>>Com avaria</option>
                </select>
            </div>

            <div class="lanc-filtro-item is-col-6 is-full-mobile">
                <label for="cliente_busca">Cliente / Fornecedor</label>
                <input id="cliente_busca" type="text" name="cliente" value="<?= htmlspecialchars($clienteFiltro, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar cliente ou fornecedor...">
            </div>

            <div class="lanc-filtro-action">
                <?php if ($temFiltroAtivoLanc) : ?>
                    <button type="button" id="btnLimparFiltrosLanc" class="lanc-btn-limpar" title="Resetar filtros para hoje">
                        <i class="bx bx-reset" aria-hidden="true"></i>
                        <span>Limpar</span>
                    </button>
                <?php endif; ?>
                <button type="submit" class="button btn btn-primary">
                    <span class="button__icon"><i class="bx bx-filter-alt"></i></span>
                    <span class="button__text2">Filtrar</span>
                </button>
            </div>
        </form>
    </section>

    <div>
        <?php if ($temFiltroEspecifico) : ?>
            <div id="barraBaixaColetiva" class="barra-baixa-coletiva">
                <div class="info-stats">
                    <div>
                        <span class="badge-count" id="countSelecionados">0</span>
                        <strong><?= htmlspecialchars($labelTipoFiltro, ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="total-container">
                        <span class="total-label">Total Selecionado:</span>
                        <span class="valor-destaque" id="totalSelecionadoTexto">R$ 0,00</span>
                    </div>
                </div>
                <div class="btn-container">
                    <button type="button" class="button btn btn-success" id="btnAbrirModalBaixaColetiva">
                        <span class="button__icon"><i class="bx bx-check-double"></i></span>
                        <span class="button__text2">Baixar Selecionadas</span>
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <div id="lancamentosConteudo">
            <?php
            $totals = (array) $totals;
            $totalReceitasPeriodo = (float) ($totals['receitas'] ?? 0);
            $totalDespesasPeriodo = (float) ($totals['despesas'] ?? 0);
            $totalAvariasPeriodo = (float) ($totals['total_avarias'] ?? 0);
            $totalTaxasMaquininha = (float) ($totals['total_taxas_maquininha'] ?? 0);
            $temAvariaPeriodo = ($totalAvariasPeriodo > 0.004);
            $temTaxaPeriodo = ($totalTaxasMaquininha > 0.004);
            $receitasLiquidasReais = round($totalReceitasPeriodo - $totalTaxasMaquininha, 2);
            $saldoPeriodo = $totalReceitasPeriodo - $totalDespesasPeriodo;
            $saldoLiquidoReal = round($receitasLiquidasReais - $totalDespesasPeriodo, 2);
            $taxaMediaPct = ($totalReceitasPeriodo > 0.004 && $temTaxaPeriodo)
                ? round(($totalTaxasMaquininha / $totalReceitasPeriodo) * 100, 2)
                : 0.0;
            $kpiColsCount = 3 + ($temAvariaPeriodo ? 1 : 0) + ($temTaxaPeriodo ? 1 : 0);
            $hojeTimestamp = strtotime(date('Y-m-d'));

            $podeVerVendaLanc = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'vVenda');
            $podeVerOsLanc = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');

            $resolverLinkOrigem = function ($r) use ($podeVerVendaLanc, $podeVerOsLanc) {
                $tipo = (string) ($r->origem_tipo ?? '');
                $id = (int) ($r->origem_id ?? 0);
                $existe = ! empty($r->origem_existe);
                if ($tipo === 'venda' && $id > 0 && $existe && $podeVerVendaLanc) {
                    return [
                        'tipo' => 'venda',
                        'id' => $id,
                        'url' => site_url('vendas/visualizar/' . $id),
                        'label' => 'Venda #' . $id,
                    ];
                }
                if ($tipo === 'os' && $id > 0 && $existe && $podeVerOsLanc) {
                    return [
                        'tipo' => 'os',
                        'id' => $id,
                        'url' => site_url('os/visualizar/' . $id),
                        'label' => 'O.S. #' . $id,
                    ];
                }
                return ['tipo' => '', 'id' => 0, 'url' => '', 'label' => ''];
            };

            $formatarTextoComOrigem = function ($texto, $origem, $anexarChipSeAusente = false) {
                $esc = htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
                if (empty($origem['url'])) {
                    return $esc;
                }
                $urlEsc = htmlspecialchars((string) $origem['url'], ENT_QUOTES, 'UTF-8');
                $labelEsc = htmlspecialchars((string) $origem['label'], ENT_QUOTES, 'UTF-8');
                $pattern = $origem['tipo'] === 'venda'
                    ? '/\b(?:Fatura\s+de\s+Venda\s*-\s*#|Venda\s*(?:N[º°o\.]*|#))\s*' . (int) $origem['id'] . '\b/iu'
                    : '/\b(?:Fatura\s+de\s+O\.?S\.?\s*-\s*#|O\.?S\.?\s*(?:N[º°o\.]*|#))\s*' . (int) $origem['id'] . '\b/iu';
                $count = 0;
                $linked = preg_replace(
                    $pattern,
                    '<a href="' . $urlEsc . '" class="lanc-origem-link" title="Abrir ' . $labelEsc . '">$0</a>',
                    $esc,
                    -1,
                    $count
                );
                if ($linked === null) {
                    $linked = $esc;
                }
                if ($anexarChipSeAusente && $count === 0) {
                    $linked .= ' <a href="' . $urlEsc . '" class="lanc-origem-chip" title="Abrir ' . $labelEsc . '"><i class="bx bx-link-external"></i> ' . $labelEsc . '</a>';
                }
                return $linked;
            };

            $renderTextoExpansivel = function ($texto, $isDesc = false, $origem = null, $limite = 52) use ($formatarTextoComOrigem) {
                $textoStr = trim((string) $texto);
                $temChipOrigem = $isDesc && ! empty($origem['url']);
                if ($textoStr === '' && ! $temChipOrigem) {
                    return '';
                }
                $comprimento = function_exists('mb_strlen') ? mb_strlen($textoStr, 'UTF-8') : strlen($textoStr);
                $temPipe = strpos($textoStr, '|') !== false;
                $simpleCls = $isDesc ? 'lanc-cell-desc-simple' : 'lanc-cell-obs-simple';

                if ($comprimento <= $limite && ! $temPipe) {
                    $safeTitle = htmlspecialchars($textoStr, ENT_QUOTES, 'UTF-8');
                    return '<span class="' . $simpleCls . '" title="' . $safeTitle . '">' . $formatarTextoComOrigem($textoStr, $origem, $isDesc) . '</span>';
                }

                $partes = array_values(array_filter(array_map('trim', explode('|', $textoStr)), function ($v) {
                    return $v !== '';
                }));
                if (empty($partes)) {
                    $partes = [$textoStr];
                }

                $linhasHtml = '';
                $matchedAnyLine = false;
                $partesHtml = [];
                foreach ($partes as $parte) {
                    $htmlParte = $formatarTextoComOrigem($parte, $origem, false);
                    if ($htmlParte !== htmlspecialchars($parte, ENT_QUOTES, 'UTF-8')) {
                        $matchedAnyLine = true;
                    }
                    $partesHtml[] = $htmlParte;
                }
                if ($isDesc && ! $matchedAnyLine && ! empty($origem['url'])) {
                    $urlEscChip = htmlspecialchars((string) $origem['url'], ENT_QUOTES, 'UTF-8');
                    $labelEscChip = htmlspecialchars((string) $origem['label'], ENT_QUOTES, 'UTF-8');
                    $partesHtml[0] .= ' <a href="' . $urlEscChip . '" class="lanc-origem-chip" title="Abrir ' . $labelEscChip . '"><i class="bx bx-link-external"></i> ' . $labelEscChip . '</a>';
                }
                foreach ($partesHtml as $htmlParte) {
                    $linhasHtml .= '<span class="lanc-exp-line">' . $htmlParte . '</span>';
                }

                $previewSafe = htmlspecialchars($textoStr, ENT_QUOTES, 'UTF-8');
                $previewHtml = $formatarTextoComOrigem($textoStr, $origem, $isDesc);
                return '<div class="lanc-exp-box">'
                    . '<div class="lanc-exp-head">'
                    . '<span class="lanc-exp-preview" title="' . $previewSafe . '">' . $previewHtml . '</span>'
                    . '<button type="button" class="lanc-exp-btn" aria-expanded="false" title="Expandir">'
                    . '<i class="bx bx-chevron-down"></i>'
                    . '</button>'
                    . '</div>'
                    . '<div class="lanc-exp-body">' . $linhasHtml . '</div>'
                    . '</div>';
            };

            $renderDotsAcoes = function ($r, $vencimentoFmt, $dataPagamentoFmt, $isPago = false) use ($podeEditarLanc, $podeExcluirLanc) {
                $attrDesc = htmlspecialchars((string) ($r->descricao ?? ''), ENT_QUOTES, 'UTF-8');
                $attrCli = htmlspecialchars((string) ($r->cliente_fornecedor ?? ''), ENT_QUOTES, 'UTF-8');
                $attrObs = htmlspecialchars((string) ($r->observacoes ?? ''), ENT_QUOTES, 'UTF-8');
                $attrUsu = htmlspecialchars((string) ($r->nome ?? ''), ENT_QUOTES, 'UTF-8');
                $attrForma = htmlspecialchars((string) ($r->forma_pgto ?? ''), ENT_QUOTES, 'UTF-8');
                $attrTipo = htmlspecialchars((string) ($r->tipo ?? ''), ENT_QUOTES, 'UTF-8');
                $idLanc = (int) $r->idLancamentos;

                $html = '<div class="mapos-dots-wrap">';
                $html .= '<button type="button" class="btn-mapos-dots" aria-expanded="false" title="Ações"><i class="bx bx-dots-vertical-rounded"></i></button>';
                $html .= '<div class="mapos-dots-menu" role="menu">';
                if ($podeEditarLanc && ! $isPago) {
                    $html .= '<button type="button" role="menuitem" class="mapos-dots-item is-baixa lanc-btn-baixa-rapida" data-id="' . $idLanc . '" title="Marcar lançamento como pago">'
                        . '<i class="bx bx-check-circle"></i>'
                        . '<span class="mapos-dots-label">Dar baixa</span>'
                        . '</button>';
                } else {
                    $motivoBaixa = $isPago ? 'Lançamento já está pago' : 'Sem permissão para dar baixa';
                    $html .= '<button type="button" role="menuitem" class="mapos-dots-item is-baixa is-disabled-action" disabled aria-disabled="true" title="' . $motivoBaixa . '">'
                        . '<i class="bx bx-check-circle"></i>'
                        . '<span class="mapos-dots-label">Dar baixa</span>'
                        . '</button>';
                }
                if ($podeEditarLanc) {
                    $html .= '<a href="#modalEditar" data-toggle="modal" role="menuitem"'
                        . ' idLancamento="' . $idLanc . '"'
                        . ' descricao="' . $attrDesc . '"'
                        . ' valor="' . $r->valor . '"'
                        . ' vencimento="' . $vencimentoFmt . '"'
                        . ' pagamento="' . $dataPagamentoFmt . '"'
                        . ' baixado="' . $r->baixado . '"'
                        . ' cliente="' . $attrCli . '"'
                        . ' cliente_id="' . $r->clientes_id . '"'
                        . ' formaPgto="' . $attrForma . '"'
                        . ' parcelas_cartao="' . (int) ($r->parcelas_cartao ?? 0) . '"'
                        . ' tipo="' . $attrTipo . '"'
                        . ' observacoes="' . $attrObs . '"'
                        . ' descontos_editar="' . $r->desconto . '"'
                        . ' valor_desconto_editar="' . $r->valor_desconto . '"'
                        . ' usuario="' . $attrUsu . '"'
                        . ' class="mapos-dots-item is-edit editar">'
                        . '<i class="bx bx-edit"></i>'
                        . '<span class="mapos-dots-label">Editar</span>'
                        . '</a>';
                } else {
                    $html .= '<button type="button" role="menuitem" class="mapos-dots-item is-edit is-disabled-action" disabled aria-disabled="true" title="Sem permissão para editar">'
                        . '<i class="bx bx-edit"></i>'
                        . '<span class="mapos-dots-label">Editar</span>'
                        . '</button>';
                }
                if ($podeExcluirLanc) {
                    $html .= '<a href="#modalExcluir" data-toggle="modal" role="menuitem"'
                        . ' idLancamento="' . $idLanc . '"'
                        . ' class="mapos-dots-item is-del excluir">'
                        . '<i class="bx bx-trash-alt"></i>'
                        . '<span class="mapos-dots-label">Excluir</span>'
                        . '</a>';
                } else {
                    $html .= '<button type="button" role="menuitem" class="mapos-dots-item is-del is-disabled-action" disabled aria-disabled="true" title="Sem permissão para excluir">'
                        . '<i class="bx bx-trash-alt"></i>'
                        . '<span class="mapos-dots-label">Excluir</span>'
                        . '</button>';
                }
                $html .= '</div></div>';
                return $html;
            };

            $linhasPreparadas = [];
            if (! empty($results)) {
                foreach ($results as $r) {
                    $isReceita = ($r->tipo === 'receita');
                    $isPago = ((int) $r->baixado === 1);
                    $vencTs = strtotime((string) $r->data_vencimento);
                    $isVencido = (! $isPago && $vencTs !== false && $vencTs < $hojeTimestamp);
                    $vencimentoFmt = $vencTs !== false ? date('d/m/Y', $vencTs) : '';
                    $hasDataPgto = ! (empty($r->data_pagamento) || $r->data_pagamento === '0000-00-00' || $r->data_pagamento === '1969-12-31');
                    $pgtoTs = $hasDataPgto ? strtotime((string) $r->data_pagamento) : false;
                    $dataPagamentoFmt = $pgtoTs !== false ? date('d/m/Y', $pgtoTs) : '';
                    $dataPagamentoCurta = ($isPago && $pgtoTs !== false && $dataPagamentoFmt !== $vencimentoFmt) ? date('d/m', $pgtoTs) : '';
                    $valorLiquido = (! empty($r->valor_desconto) && (float) $r->valor_desconto > 0) ? (float) $r->valor_desconto : (float) $r->valor;
                    $valorExibicao = ($r->valor_desconto != 0) ? (float) $r->valor_desconto : (float) $r->valor;
                    $temDesconto = ($r->valor_desconto != 0 && (float) $r->desconto > 0);
                    $descNum = (float) ($r->desconto ?? 0);
                    $descFormatado = '';
                    if ($temDesconto) {
                        if ($r->tipo_desconto === 'porcento') {
                            $pctFmt = (fmod($descNum, 1.0) == 0.0) ? number_format($descNum, 0, ',', '.') : number_format($descNum, 2, ',', '.');
                            $descFormatado = $pctFmt . '%';
                        } else {
                            $descFormatado = 'R$ ' . number_format($descNum, 2, ',', '.');
                        }
                    }
                    $valAvaria = isset($r->valor_avaria) ? (float) $r->valor_avaria : 0.0;
                    $temAvaria = ($r->tipo === 'despesa') && ($valAvaria > 0.004 || stripos((string) ($r->observacoes ?? ''), 'avaria') !== false);
                    $parcelasCartao = isset($r->parcelas_cartao) ? (int) $r->parcelas_cartao : 0;
                    $taxaPct = isset($r->taxa_maquininha_pct) ? (float) $r->taxa_maquininha_pct : 0.0;
                    $taxaValor = isset($r->taxa_maquininha_valor) ? (float) $r->taxa_maquininha_valor : 0.0;
                    $temTaxa = $isReceita && ($taxaValor > 0.004);
                    $valorLiquidoPosTaxa = $temTaxa ? round(max(0.0, $valorExibicao - $taxaValor), 2) : $valorExibicao;
                    $origemRow = $resolverLinkOrigem($r);
                    $statusCls = $isPago ? 'is-pago' : ($isVencido ? 'is-vencido' : 'is-pendente');
                    $statusLabel = $isPago ? 'Pago' : ($isVencido ? 'Vencido' : 'Pendente');
                    $linhasPreparadas[] = [
                        'row' => $r,
                        'isReceita' => $isReceita,
                        'isPago' => $isPago,
                        'isVencido' => $isVencido,
                        'statusCls' => $statusCls,
                        'statusLabel' => $statusLabel,
                        'vencimentoFmt' => $vencimentoFmt,
                        'dataPagamentoFmt' => $dataPagamentoFmt,
                        'dataPagamentoCurta' => $dataPagamentoCurta,
                        'valorLiquido' => $valorLiquido,
                        'valorExibicao' => $valorExibicao,
                        'temDesconto' => $temDesconto,
                        'descFormatado' => $descFormatado,
                        'valAvaria' => $valAvaria,
                        'temAvaria' => $temAvaria,
                        'parcelasCartao' => $parcelasCartao,
                        'taxaPct' => $taxaPct,
                        'taxaValor' => $taxaValor,
                        'temTaxa' => $temTaxa,
                        'valorLiquidoPosTaxa' => $valorLiquidoPosTaxa,
                        'origem' => $origemRow,
                        'clienteEsc' => htmlspecialchars((string) ($r->cliente_fornecedor ?? ''), ENT_QUOTES, 'UTF-8'),
                        'formaEsc' => htmlspecialchars((string) ($r->forma_pgto ?? ''), ENT_QUOTES, 'UTF-8'),
                    ];
                }
            }
            ?>

            <!-- Bloco 1: KPIs do Período (Unificado Desktop + Mobile) -->
            <section class="lanc-kpi-strip kpi-cols-<?= (int) $kpiColsCount ?><?= $temAvariaPeriodo ? ' has-avaria' : '' ?><?= $temTaxaPeriodo ? ' has-taxa' : '' ?>" aria-label="Resumo do período">
                <div class="lanc-kpi-card is-receita">
                    <div class="lanc-kpi-icon" aria-hidden="true"><i class="bx bx-trending-up"></i></div>
                    <div class="lanc-kpi-body">
                        <span class="lanc-kpi-label">Receitas do Período</span>
                        <span class="lanc-kpi-value is-green">R$ <?= number_format($totalReceitasPeriodo, 2, ',', '.') ?></span>
                        <?php if ($temTaxaPeriodo) : ?>
                            <span class="lanc-kpi-sub is-green">Líquido: R$ <?= number_format($receitasLiquidasReais, 2, ',', '.') ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($temTaxaPeriodo) : ?>
                    <div class="lanc-kpi-card is-taxa">
                        <div class="lanc-kpi-icon" aria-hidden="true"><i class="bx bx-credit-card"></i></div>
                        <div class="lanc-kpi-body">
                            <span class="lanc-kpi-label">Taxas Maquininha</span>
                            <span class="lanc-kpi-value is-amber">−R$ <?= number_format($totalTaxasMaquininha, 2, ',', '.') ?></span>
                            <span class="lanc-kpi-sub"><?= number_format($taxaMediaPct, 2, ',', '.') ?>% das receitas</span>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="lanc-kpi-card is-despesa">
                    <div class="lanc-kpi-icon" aria-hidden="true"><i class="bx bx-trending-down"></i></div>
                    <div class="lanc-kpi-body">
                        <span class="lanc-kpi-label">Despesas do Período</span>
                        <span class="lanc-kpi-value is-red">R$ <?= number_format($totalDespesasPeriodo, 2, ',', '.') ?></span>
                    </div>
                </div>
                <?php if ($temAvariaPeriodo) : ?>
                    <div class="lanc-kpi-card is-avaria">
                        <div class="lanc-kpi-icon" aria-hidden="true"><i class="bx bx-error-circle"></i></div>
                        <div class="lanc-kpi-body">
                            <span class="lanc-kpi-label">Perdas por Avaria</span>
                            <span class="lanc-kpi-value is-amber">R$ <?= number_format($totalAvariasPeriodo, 2, ',', '.') ?></span>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="lanc-kpi-card is-saldo <?= ($temTaxaPeriodo ? $saldoLiquidoReal : $saldoPeriodo) >= 0 ? 'is-pos' : 'is-neg' ?>">
                    <div class="lanc-kpi-icon" aria-hidden="true"><i class="bx bx-wallet-alt"></i></div>
                    <div class="lanc-kpi-body">
                        <span class="lanc-kpi-label"><?= $temTaxaPeriodo ? 'Saldo Líquido Real' : 'Saldo do Período' ?></span>
                        <span class="lanc-kpi-value <?= ($temTaxaPeriodo ? $saldoLiquidoReal : $saldoPeriodo) >= 0 ? 'is-green' : 'is-red' ?>">R$ <?= number_format($temTaxaPeriodo ? $saldoLiquidoReal : $saldoPeriodo, 2, ',', '.') ?></span>
                        <?php if ($temTaxaPeriodo) : ?>
                            <span class="lanc-kpi-sub">Bruto: R$ <?= number_format($saldoPeriodo, 2, ',', '.') ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- Bloco 2: Tabela Desktop Zero-Scroll (7 colunas; 8 com checkbox) -->
            <div class="lanc-desktop-view">
                <div class="lanc-table-card">
                    <div class="table-responsive">
                        <table class="table" id="divLancamentos">
                            <colgroup>
                                <?php if ($temFiltroEspecifico) : ?>
                                    <col class="col-check">
                                <?php endif; ?>
                                <col class="col-lanc">
                                <col class="col-main">
                                <col class="col-venc">
                                <col class="col-pgto">
                                <col class="col-status">
                                <col class="col-valor">
                                <col class="col-acoes">
                            </colgroup>
                            <thead>
                                <tr>
                                    <?php if ($temFiltroEspecifico) : ?>
                                        <th class="th-center">
                                            <input type="checkbox" id="selecionarTodosLancamentos" title="Selecionar todos pendentes">
                                        </th>
                                    <?php endif; ?>
                                    <th>Lançamento</th>
                                    <th>Cliente / Descrição</th>
                                    <th>Vencimento</th>
                                    <th>Pagamento</th>
                                    <th class="th-center">Status</th>
                                    <th class="th-right">Valor</th>
                                    <th class="th-center th-acoes">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($linhasPreparadas)) : ?>
                                    <tr>
                                        <td colspan="<?= $temFiltroEspecifico ? 8 : 7 ?>" class="lanc-empty-cell">
                                            <div class="lanc-empty-inner">
                                                <i class="bx bx-receipt" aria-hidden="true"></i>
                                                <span>Nenhum lançamento encontrado para os filtros atuais.</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else : ?>
                                    <?php foreach ($linhasPreparadas as $item) :
                                        $r = $item['row'];
                                        $descDesktop = $renderTextoExpansivel($r->descricao ?? '', true, $item['origem'], 56);
                                        $obsDesktop = trim((string) ($r->observacoes ?? '')) !== ''
                                            ? $renderTextoExpansivel($r->observacoes ?? '', false, $item['origem'], 48)
                                            : '';
                                    ?>
                                        <tr>
                                            <?php if ($temFiltroEspecifico) : ?>
                                                <td class="td-center">
                                                    <?php if (! $item['isPago']) : ?>
                                                        <input type="checkbox" class="check-lancamento" value="<?= (int) $r->idLancamentos ?>" data-valor="<?= $item['valorLiquido'] ?>">
                                                    <?php else : ?>
                                                        <i class="bx bx-check lanc-check-paid" title="Já baixado"></i>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endif; ?>
                                            <td>
                                                <div class="lanc-cell-id-wrap">
                                                    <span class="lanc-id-code">#<?= (int) $r->idLancamentos ?></span>
                                                    <span class="lanc-pill <?= $item['isReceita'] ? 'is-receita' : 'is-despesa' ?>"><?= $item['isReceita'] ? 'Receita' : 'Despesa' ?></span>
                                                    <?php if ($item['temAvaria']) : ?>
                                                        <span class="lanc-pill is-avaria" title="Despesa com perda por avaria"><?= $item['valAvaria'] > 0.004 ? 'Avaria R$ ' . number_format($item['valAvaria'], 2, ',', '.') : 'Avaria' ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="lanc-cell-main">
                                                    <div class="lanc-cell-cliente" title="<?= $item['clienteEsc'] ?>"><?= $item['clienteEsc'] !== '' ? $item['clienteEsc'] : 'Sem cliente/fornecedor' ?></div>
                                                    <?php if ($descDesktop !== '') : ?>
                                                        <div class="lanc-cell-desc"><?= $descDesktop ?></div>
                                                    <?php endif; ?>
                                                    <?php if ($obsDesktop !== '') : ?>
                                                        <div class="lanc-cell-obs">
                                                            <span class="lanc-obs-tag">Obs.</span>
                                                            <?= $obsDesktop ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="lanc-date-main"><?= $item['vencimentoFmt'] ?></span>
                                                <?php if ($item['dataPagamentoCurta'] !== '') : ?>
                                                    <span class="lanc-date-sub">Pago <?= $item['dataPagamentoCurta'] ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="lanc-pgto-text" title="<?= $item['formaEsc'] ?>"><?= $item['formaEsc'] !== '' ? $item['formaEsc'] : '&mdash;' ?></span>
                                                <?php if ($item['parcelasCartao'] > 0 || $item['taxaPct'] > 0) : ?>
                                                    <div class="lanc-pgto-badges">
                                                        <?php if ($item['parcelasCartao'] > 0) : ?>
                                                            <span class="lanc-pgto-chip is-parc"><?= (int) $item['parcelasCartao'] ?>x</span>
                                                        <?php endif; ?>
                                                        <?php if ($item['taxaPct'] > 0) : ?>
                                                            <span class="lanc-pgto-chip is-taxa"><?= number_format($item['taxaPct'], 2, ',', '.') ?>%</span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="td-center">
                                                <span class="lanc-pill <?= $item['statusCls'] ?>"><?= $item['statusLabel'] ?></span>
                                            </td>
                                            <td class="td-right">
                                                <span class="lanc-valor-main <?= $item['isReceita'] ? 'is-receita' : 'is-despesa' ?>">R$ <?= number_format($item['valorExibicao'], 2, ',', '.') ?></span>
                                                <?php if ($item['temDesconto']) : ?>
                                                    <span class="lanc-valor-sub" title="Bruto: R$ <?= number_format((float) $r->valor, 2, ',', '.') ?> · Desc.: <?= htmlspecialchars($item['descFormatado'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <span class="lanc-valor-sub-row">Bruto R$ <?= number_format((float) $r->valor, 2, ',', '.') ?></span>
                                                        <span class="lanc-valor-sub-row">Desc. <?= htmlspecialchars($item['descFormatado'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($item['temTaxa']) : ?>
                                                    <span class="lanc-valor-sub lanc-valor-maq">
                                                        <span class="lanc-valor-sub-row is-taxa-row">Taxa −R$ <?= number_format($item['taxaValor'], 2, ',', '.') ?></span>
                                                        <span class="lanc-valor-sub-row is-liq-row">Líq. R$ <?= number_format($item['valorLiquidoPosTaxa'], 2, ',', '.') ?></span>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="td-center mapos-dots-cell">
                                                <?= $renderDotsAcoes($r, $item['vencimentoFmt'], $item['dataPagamentoFmt'], $item['isPago']) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Bloco 3: Cards Mobile (<= 960px) -->
            <div class="lanc-mobile-view<?= $isDarkThemeLanc ? ' is-dark' : '' ?>">
                <?php if ($temFiltroEspecifico && ! empty($linhasPreparadas)) : ?>
                    <div class="lanc-m-select-bar">
                        <label class="lanc-m-select-label" for="selecionarTodosLancamentosMobile">
                            <input type="checkbox" id="selecionarTodosLancamentosMobile">
                            <span>Selecionar todos pendentes</span>
                        </label>
                    </div>
                <?php endif; ?>

                <?php if (empty($linhasPreparadas)) : ?>
                    <div class="lanc-m-empty">Nenhum lançamento encontrado para os filtros atuais.</div>
                <?php else : ?>
                    <div class="lanc-m-cards">
                        <?php foreach ($linhasPreparadas as $item) :
                            $r = $item['row'];
                            $descCard = $renderTextoExpansivel($r->descricao ?? '', true, $item['origem'], 55);
                            $obsCard = trim((string) ($r->observacoes ?? '')) !== ''
                                ? $renderTextoExpansivel($r->observacoes ?? '', false, $item['origem'], 42)
                                : '';
                        ?>
                            <article class="lanc-m-card <?= $item['isReceita'] ? 'is-receita' : 'is-despesa' ?>">
                                <div class="lanc-m-head">
                                    <div class="lanc-m-head-left">
                                        <?php if ($temFiltroEspecifico) : ?>
                                            <?php if (! $item['isPago']) : ?>
                                                <input type="checkbox" class="check-lancamento-mobile" value="<?= (int) $r->idLancamentos ?>" data-valor="<?= $item['valorLiquido'] ?>">
                                            <?php else : ?>
                                                <i class="bx bx-check lanc-check-paid" title="Já baixado"></i>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <div class="lanc-m-badges">
                                            <span class="lanc-m-id">#<?= (int) $r->idLancamentos ?></span>
                                            <span class="lanc-m-pill <?= $item['isReceita'] ? 'is-receita' : 'is-despesa' ?>"><?= $item['isReceita'] ? 'Receita' : 'Despesa' ?></span>
                                            <span class="lanc-m-pill <?= $item['statusCls'] ?>"><?= $item['statusLabel'] ?></span>
                                            <?php if ($item['temAvaria']) : ?>
                                                <span class="lanc-m-pill is-avaria"><?= $item['valAvaria'] > 0.004 ? 'Avaria: R$ ' . number_format($item['valAvaria'], 2, ',', '.') : 'Avaria' ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($podeEditarLanc || $podeExcluirLanc) : ?>
                                        <div class="lanc-m-head-right">
                                            <?= $renderDotsAcoes($r, $item['vencimentoFmt'], $item['dataPagamentoFmt'], $item['isPago']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="lanc-m-main">
                                    <div class="lanc-m-cliente"><?= $item['clienteEsc'] !== '' ? $item['clienteEsc'] : 'Sem cliente/fornecedor' ?></div>
                                    <div class="lanc-m-valor-box">
                                        <div class="lanc-m-valor <?= $item['isReceita'] ? 'is-receita' : 'is-despesa' ?>">
                                            R$ <?= number_format($item['valorExibicao'], 2, ',', '.') ?>
                                        </div>
                                        <?php if ($item['temDesconto']) : ?>
                                            <div class="lanc-m-valor-sub">
                                                Bruto: R$ <?= number_format((float) $r->valor, 2, ',', '.') ?> · Desc.: <?= htmlspecialchars($item['descFormatado'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($item['temTaxa']) : ?>
                                            <div class="lanc-m-valor-sub is-taxa-row">
                                                Taxa −R$ <?= number_format($item['taxaValor'], 2, ',', '.') ?> · <strong class="is-liq-row">Líq. R$ <?= number_format($item['valorLiquidoPosTaxa'], 2, ',', '.') ?></strong>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if ($descCard !== '' || $obsCard !== '') : ?>
                                    <div class="lanc-m-body">
                                        <?php if ($descCard !== '') : ?>
                                            <div class="lanc-m-field">
                                                <span class="lanc-m-field-label">Descrição</span>
                                                <?= $descCard ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($obsCard !== '') : ?>
                                            <div class="lanc-m-field">
                                                <span class="lanc-m-field-label">Observações</span>
                                                <?= $obsCard ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="lanc-m-meta">
                                    <span class="lanc-m-meta-item"><i class="bx bx-calendar"></i> Venc.: <?= $item['vencimentoFmt'] ?><?= $item['dataPagamentoCurta'] !== '' ? ' · Pago ' . $item['dataPagamentoCurta'] : '' ?></span>
                                    <?php if ($item['formaEsc'] !== '') : ?>
                                        <span class="lanc-m-meta-item">
                                            <i class="bx bx-credit-card"></i>
                                            <?= $item['formaEsc'] ?>
                                            <?php if ($item['parcelasCartao'] > 0) : ?>
                                                <span class="lanc-pgto-chip is-parc"><?= (int) $item['parcelasCartao'] ?>x</span>
                                            <?php endif; ?>
                                            <?php if ($item['taxaPct'] > 0) : ?>
                                                <span class="lanc-pgto-chip is-taxa"><?= number_format($item['taxaPct'], 2, ',', '.') ?>%</span>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Bloco 4: Estatísticas Gerais do Financeiro (Colapsável Unificado Desktop + Mobile) -->
            <?php
            $statRecPago = (float) ($estatisticas_financeiro->total_receita ?? 0);
            $statDespPago = (float) ($estatisticas_financeiro->total_despesa ?? 0);
            $statSaldoLiq = $statRecPago - $statDespPago;
            $statMovPago = $statRecPago + $statDespPago;
            $statRecPend = (float) ($estatisticas_financeiro->total_receita_pendente ?? 0);
            $statDespPend = (float) ($estatisticas_financeiro->total_despesa_pendente ?? 0);
            $statSaldoPend = $statRecPend - $statDespPend;
            $statTotalPend = $statRecPend + $statDespPend;
            $statDescPago = (float) ($estatisticas_financeiro->total_valor_desconto ?? 0);
            $statDescPend = (float) ($estatisticas_financeiro->total_valor_desconto_pendente ?? 0);
            $statDescTotal = $statDescPago + $statDescPend;
            $statRecBruto = (float) ($estatisticas_financeiro->total_receita_sem_desconto ?? 0);
            $statDespBruto = (float) ($estatisticas_financeiro->total_despesa_sem_desconto ?? 0);
            $statTaxaMaq = (float) ($estatisticas_financeiro->total_taxa_maquininha ?? 0);
            $statRecLiqReal = round($statRecPago - $statTaxaMaq, 2);
            ?>
            <section class="lanc-stats-card is-collapsed" aria-label="Estatísticas Gerais do Financeiro">
                <button type="button" class="lanc-stats-toggle lanc-m-stats-toggle" aria-expanded="false">
                    <span class="lanc-stats-toggle-left">
                        <i class="bx bx-bar-chart-alt-2" aria-hidden="true"></i>
                        <span class="lanc-stats-toggle-title">Estatísticas Gerais do Financeiro</span>
                    </span>
                    <span class="lanc-stats-toggle-right">
                        <span class="lanc-stats-preview-pill <?= $statSaldoLiq >= 0 ? 'is-green' : 'is-red' ?>">Saldo Liquidado: R$ <?= number_format($statSaldoLiq, 2, ',', '.') ?></span>
                        <i class="bx bx-chevron-down lanc-stats-chevron" aria-hidden="true"></i>
                    </span>
                </button>
                <div class="lanc-stats-body">
                    <div class="lanc-stats-groups">
                        <div class="lanc-stat-group">
                            <h4 class="lanc-stat-group-title"><i class="bx bx-check-circle" aria-hidden="true"></i> Liquidados</h4>
                            <div class="lanc-stat-row">
                                <span class="lanc-stat-label">Receitas Pagas</span>
                                <span class="lanc-stat-val is-green">R$ <?= number_format($statRecPago, 2, ',', '.') ?></span>
                            </div>
                            <div class="lanc-stat-row">
                                <span class="lanc-stat-label">Despesas Pagas</span>
                                <span class="lanc-stat-val is-red">R$ <?= number_format($statDespPago, 2, ',', '.') ?></span>
                            </div>
                            <div class="lanc-stat-row">
                                <span class="lanc-stat-label">Total Movimentado Pago</span>
                                <span class="lanc-stat-val">R$ <?= number_format($statMovPago, 2, ',', '.') ?></span>
                            </div>
                            <div class="lanc-stat-row is-total">
                                <span class="lanc-stat-label">Saldo Líquido Geral</span>
                                <span class="lanc-stat-val <?= $statSaldoLiq >= 0 ? 'is-green' : 'is-red' ?>">R$ <?= number_format($statSaldoLiq, 2, ',', '.') ?></span>
                            </div>
                        </div>

                        <div class="lanc-stat-group">
                            <h4 class="lanc-stat-group-title"><i class="bx bx-time-five" aria-hidden="true"></i> Pendentes</h4>
                            <div class="lanc-stat-row">
                                <span class="lanc-stat-label">Receitas Pendentes</span>
                                <span class="lanc-stat-val is-green">R$ <?= number_format($statRecPend, 2, ',', '.') ?></span>
                            </div>
                            <div class="lanc-stat-row">
                                <span class="lanc-stat-label">Despesas Pendentes</span>
                                <span class="lanc-stat-val is-red">R$ <?= number_format($statDespPend, 2, ',', '.') ?></span>
                            </div>
                            <div class="lanc-stat-row">
                                <span class="lanc-stat-label">Saldo Pendente</span>
                                <span class="lanc-stat-val <?= $statSaldoPend >= 0 ? 'is-green' : 'is-red' ?>">R$ <?= number_format($statSaldoPend, 2, ',', '.') ?></span>
                            </div>
                            <div class="lanc-stat-row is-total">
                                <span class="lanc-stat-label">Total Pendente</span>
                                <span class="lanc-stat-val">R$ <?= number_format($statTotalPend, 2, ',', '.') ?></span>
                            </div>
                        </div>

                        <div class="lanc-stat-group">
                            <h4 class="lanc-stat-group-title"><i class="bx bx-purchase-tag-alt" aria-hidden="true"></i> Descontos e Bruto</h4>
                            <div class="lanc-stat-row">
                                <span class="lanc-stat-label">Descontos em Pagos</span>
                                <span class="lanc-stat-val">R$ <?= number_format($statDescPago, 2, ',', '.') ?></span>
                            </div>
                            <div class="lanc-stat-row">
                                <span class="lanc-stat-label">Descontos em Pendentes</span>
                                <span class="lanc-stat-val">R$ <?= number_format($statDescPend, 2, ',', '.') ?></span>
                            </div>
                            <div class="lanc-stat-row is-total">
                                <span class="lanc-stat-label">Total de Descontos</span>
                                <span class="lanc-stat-val">R$ <?= number_format($statDescTotal, 2, ',', '.') ?></span>
                            </div>
                            <div class="lanc-stat-row">
                                <span class="lanc-stat-label">Receitas sem Descontos</span>
                                <span class="lanc-stat-val is-green">R$ <?= number_format($statRecBruto, 2, ',', '.') ?></span>
                            </div>
                            <div class="lanc-stat-row">
                                <span class="lanc-stat-label">Despesas sem Descontos</span>
                                <span class="lanc-stat-val is-red">R$ <?= number_format($statDespBruto, 2, ',', '.') ?></span>
                            </div>
                            <?php if ($statTaxaMaq > 0.004) : ?>
                                <div class="lanc-stat-row">
                                    <span class="lanc-stat-label">Taxas da Maquininha</span>
                                    <span class="lanc-stat-val is-amber">−R$ <?= number_format($statTaxaMaq, 2, ',', '.') ?></span>
                                </div>
                                <div class="lanc-stat-row is-total">
                                    <span class="lanc-stat-label">Receita Líquida Real</span>
                                    <span class="lanc-stat-val is-green">R$ <?= number_format($statRecLiqReal, 2, ',', '.') ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <div class="lanc-pagination-wrap"><?php echo $this->pagination->create_links(); ?></div>
</div>

<?php $currentFullUrl = current_url() . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''); ?>
<!-- Modal nova receita e despesa -->
<div id="modalReceita" class="modal hide lanc-modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <form id="formReceita" action="<?php echo base_url() ?>index.php/financeiro/adicionarReceita" method="post">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h3 id="myModalLabel">Adicionar Receita/Despesa</h3>
        </div>
        <div class="modal-body">
            <div class="alert alert-info lanc-alert-top">Obrigatório o preenchimento dos campos com asterisco.</div>

            <div class="lanc-grid-2">
                <div class="lanc-field">
                    <label for="tipo">Tipo</label>
                    <select name="tipo" id="tipo">
                        <option value="receita">Receita</option>
                        <option value="despesa">Despesa</option>
                    </select>
                </div>
                <div class="lanc-field">
                    <label for="descricao">Descrição/Referência*</label>
                    <input id="descricao" type="text" name="descricao" required />
                    <input id="urlAtual" type="hidden" name="urlAtual" value="<?php echo htmlspecialchars($currentFullUrl, ENT_QUOTES); ?>" />
                </div>
            </div>

            <div class="lanc-field">
                <label for="cliente">Cliente/Fornecedor*</label>
                <input id="cliente" type="text" name="cliente" value="" required />
                <input id="idCliente" type="hidden" name="idCliente" value="" />
            </div>

            <div class="lanc-field">
                <label for="observacoes">Observações</label>
                <textarea id="observacoes" name="observacoes"></textarea>
            </div>

            <div class="lanc-grid-3">
                <div class="lanc-field">
                    <label for="valor">Valor*</label>
                    <input class="money" id="valor" type="text" name="valor" inputmode="numeric" placeholder="0,00" required />
                </div>
                <div class="lanc-field">
                    <label for="descontos">Desconto</label>
                    <div class="lanc-desc-row">
                        <input class="money" id="descontos" type="text" name="descontos" value="" inputmode="numeric" placeholder="0,00" />
                        <input class="btn btn-inverse" onclick="mostrarValores();" type="button" name="valor_desconto" value="Aplicar" />
                    </div>
                </div>
                <div class="lanc-field">
                    <label for="valor_desconto">Val.Desc <i class="icon-info-sign tip-left" title="Não altere esta campo, caso clicar nele e sair e ficar vázio, terá que recarregar á pagina e inserir de novo"></i></label>
                    <input class="money" id="valor_desconto" readOnly="true" title="Não altere este campo" type="text" name="valor_desconto" value="<?php echo number_format("0.00", 2, ',', '.') ?>" />
                </div>
            </div>

            <div class="lanc-grid-2">
                <div class="lanc-field">
                    <label for="vencimento">Data Vencimento*</label>
                    <input class="datepicker" autocomplete="off" id="vencimento" type="text" name="vencimento" required />
                </div>
                <div class="lanc-field">
                    <label for="qtdparcelas">Qtd Parcelas</label>
                    <select name="qtdparcelas" id="qtdparcelas">
                        <option value="0">Pagamento á vista</option>
                        <option value="1">1x</option>
                        <option value="2">2x</option>
                        <option value="3">3x</option>
                        <option value="4">4x</option>
                        <option value="5">5x</option>
                        <option value="6">6x</option>
                        <option value="7">7x</option>
                        <option value="8">8x</option>
                        <option value="9">9x</option>
                        <option value="10">10x</option>
                        <option value="11">11x</option>
                        <option value="12">12x</option>
                    </select>
                    <a href="#modalReceitaParcelada" id="abrirmodalreceitaparcelada" data-toggle="modal" style="display: none;" role="button"></a>
                </div>
            </div>

            <label class="lanc-check-row" for="recebido">
                <input id="recebido" type="checkbox" name="recebido" value="1" />
                <span>Recebido?</span>
            </label>

            <div id="divRecebimento" style="display: none;">
                <div class="lanc-grid-2">
                    <div class="lanc-field">
                        <label for="recebimento">Data Recebimento</label>
                        <input class="datepicker" autocomplete="off" id="recebimento" type="text" name="recebimento" />
                    </div>
                    <div class="lanc-field">
                        <label for="formaPgto">Forma Pgto</label>
                        <select name="formaPgto" id="formaPgto">
                            <option value="Dinheiro">Dinheiro</option>
                            <option value="Pix">Pix</option>
                            <option value="Boleto">Boleto</option>
                            <option value="Cartão de Crédito" selected>Cartão de Crédito</option>
                            <option value="Cartão de Débito">Cartão de Débito</option>
                            <option value="Cheque">Cheque</option>
                            <option value="Cheque Pré-datado">Cheque Pré-datado</option>
                            <option value="Depósito">Depósito</option>
                            <option value="Transferência DOC">Transferência DOC</option>
                            <option value="Transferência TED">Transferência TED</option>
                            <option value="Promissória">Promissória</option>
                        </select>
                    </div>
                </div>
                <div class="lanc-field" id="wrapParcelasCartaoAdd" style="display:none; margin-top:8px;">
                    <label for="parcelasCartaoAdd">Parcelas no Cartão</label>
                    <select name="parcelas_cartao" id="parcelasCartaoAdd" style="max-width: 220px;">
                        <?php for ($pAdd = 1; $pAdd <= 12; $pAdd++) : ?>
                            <option value="<?= $pAdd ?>"><?= $pAdd ?>x</option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" id="cancelar_nova_receita" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span><span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-primary">
                <span class="button__icon"><i class='bx bx-save'></i></span><span class="button__text2">Adicionar Registro</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal nova receita e despesa parcelada -->
<div id="modalReceitaParcelada" class="modal hide lanc-modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <form id="formReceita_parc" action="<?php echo base_url() ?>index.php/financeiro/adicionarReceita_parc" method="post">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h3 id="myModalLabel">Adicionar Receita/Despesa Parcelada</h3>
        </div>
        <div class="modal-body">
            <div class="alert alert-info lanc-alert-top">Obrigatório o preenchimento dos campos com asterisco.</div>

            <div class="lanc-grid-2">
                <div class="lanc-field">
                    <label for="tipo_parc">Tipo</label>
                    <select name="tipo_parc" id="tipo_parc">
                        <option value="receita">Receita</option>
                        <option value="despesa">Despesa</option>
                    </select>
                </div>
                <div class="lanc-field">
                    <label for="descricao_parc">Descrição/Referência*</label>
                    <input id="descricao_parc" type="text" name="descricao_parc" required />
                    <input id="urlAtualParc" type="hidden" name="urlAtual" value="<?php echo htmlspecialchars($currentFullUrl, ENT_QUOTES); ?>" />
                </div>
            </div>

            <div class="lanc-field">
                <label for="cliente_parc">Cliente/Fornecedor*</label>
                <input id="cliente_parc" type="text" name="cliente_parc" required />
                <input id="idCliente_parc" type="hidden" name="idCliente_parc" value="" />
            </div>

            <div class="lanc-field">
                <label for="observacoes_parc">Observações</label>
                <textarea id="observacoes_parc" name="observacoes_parc"></textarea>
            </div>

            <div class="lanc-grid-3">
                <div class="lanc-field">
                    <label for="valor_parc">Valor*</label>
                    <input class="money" id="valor_parc" type="text" name="valor_parc" required />
                </div>
                <div class="lanc-field">
                    <label for="descontos_parc">Desconto</label>
                    <div class="lanc-desc-row">
                        <input class="money" id="descontos_parc" type="text" name="descontos_parc" value="" inputmode="numeric" placeholder="0,00" />
                        <input class="btn btn-inverse" onclick="mostrarValoresParc();" type="button" name="desconto_parc_btn" value="Aplicar" />
                    </div>
                </div>
                <div class="lanc-field">
                    <label for="desconto_parc">Val.Desc <i class="icon-info-sign tip-left" title="Não altere esta campo, caso clicar nele e sair e ficar vázio, terá que recarregar á pagina e inserir de novo"></i></label>
                    <input class="money" id="desconto_parc" readOnly="true" title="Não altere este campo" type="text" name="desconto_parc" value="<?php echo number_format("0.00", 2, ',', '.') ?>" />
                </div>
            </div>

            <div class="lanc-grid-2">
                <div id="divParcelamento" class="lanc-field">
                    <label for="qtdparcelas_parc">Parcelas</label>
                    <select name="qtdparcelas_parc" id="qtdparcelas_parc">
                        <option value="1">1x</option>
                        <option value="2">2x</option>
                        <option value="3">3x</option>
                        <option value="4">4x</option>
                        <option value="5">5x</option>
                        <option value="6">6x</option>
                        <option value="7">7x</option>
                        <option value="8">8x</option>
                        <option value="9">9x</option>
                        <option value="10">10x</option>
                        <option value="11">11x</option>
                        <option value="12">12x</option>
                    </select>
                </div>
                <div class="lanc-field">
                    <label for="formaPgto_parc">Forma Pgto</label>
                    <select name="formaPgto_parc" id="formaPgto_parc">
                        <option value="Dinheiro">Dinheiro</option>
                        <option value="Pix">Pix</option>
                        <option value="Boleto">Boleto</option>
                        <option value="Cartão de Crédito">Cartão de Crédito</option>
                        <option value="Cartão de Débito">Cartão de Débito</option>
                        <option value="Cheque">Cheque</option>
                        <option value="Cheque Pré-datado">Cheque Pré-datado</option>
                        <option value="Depósito">Depósito</option>
                        <option value="Transferência DOC">Transferência DOC</option>
                        <option value="Transferência TED">Transferência TED</option>
                        <option value="Promissória">Promissória</option>
                    </select>
                </div>
            </div>

            <div class="lanc-grid-3">
                <div class="lanc-field">
                    <label for="entrada">Entrada <i class="icon-info-sign tip-right" title="O valor da entrada será lançado como pago no dia atual (Hoje)"></i></label>
                    <input class="money" id="entrada" type="text" name="entrada" value="0" />
                </div>
                <div class="lanc-field">
                    <label for="dia_pgto">Data da Entrada*</label>
                    <input class="datepicker" id="dia_pgto" type="text" name="dia_pgto" value="<?php echo date('d/m/Y'); ?>" autocomplete="off" required />
                </div>
                <div class="lanc-field">
                    <label for="dia_base_pgto">Data Base de Pgto* <i class="icon-info-sign tip-left" title="Dia do mês que serão lançadas as parcelas restantes, iniciando-se pela data selecionada."></i></label>
                    <input class="datepicker" id="dia_base_pgto" type="text" autocomplete="off" name="dia_base_pgto" required />
                </div>
            </div>

            <div class="lanc-parc-resumo">
                <input id="valorparcelas" type="hidden" name="valorparcelas" readonly />
                <label id="string_parc" style="font-weight: bold; margin: 0;"></label>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span><span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-success" id="submitReceita">
                <span class="button__icon"><i class='bx bx-plus-circle'></i></span><span class="button__text2">Adicionar Registro</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal editar lançamento -->
<div id="modalEditar" class="modal hide lanc-modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <form id="formEditar" action="<?php echo base_url() ?>index.php/financeiro/editar" method="post">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h3 id="myModalLabel">Editar Lançamento</h3>
        </div>
        <div class="modal-body">
            <div class="alert alert-info lanc-alert-top">Obrigatório o preenchimento dos campos com asterisco.</div>

            <div class="lanc-field">
                <label for="descricaoEditar">Descrição/Referência*</label>
                <input id="descricaoEditar" type="text" name="descricao" required />
                <input id="urlAtualEditar" type="hidden" name="urlAtual" value="<?php echo htmlspecialchars($currentFullUrl, ENT_QUOTES); ?>" />
                <input id="idClienteEditar" type="hidden" name="idCliente" value="" />
            </div>

            <div class="lanc-field">
                <label for="fornecedorEditar">Cliente/Fornecedor*</label>
                <input id="fornecedorEditar" type="text" name="fornecedor" required />
            </div>

            <div class="lanc-field">
                <label for="observacoes_edit">Observações</label>
                <textarea id="observacoes_edit" name="observacoes"></textarea>
            </div>

            <div class="lanc-grid-3">
                <div class="lanc-field">
                    <label for="valorEditar">Valor*</label>
                    <input type="hidden" id="idEditar" name="id" value="" />
                    <input class="money" type="text" name="valor" id="valorEditar" value="<?php echo number_format("0.00", 2, ',', '.') ?>" required />
                </div>
                <div class="lanc-field">
                    <label for="descontos_editar">Desconto</label>
                    <div class="lanc-desc-row">
                        <input class="money" id="descontos_editar" type="text" name="descontos_editar" value="" inputmode="numeric" placeholder="0,00" />
                        <input class="btn btn-inverse" onclick="mostrarValoresEditar();" type="button" name="valor_desconto_editar_btn" value="Aplicar" />
                    </div>
                </div>
                <div class="lanc-field">
                    <label for="descontoEditar">Val.Desc</label>
                    <input class="money" id="descontoEditar" name="valor_desconto_editar" type="text" value="<?php echo number_format("0.00", 2, ',', '.') ?>" />
                </div>
            </div>

            <div class="lanc-grid-2">
                <div class="lanc-field">
                    <label for="vencimentoEditar">Data Vencimento*</label>
                    <input class="datepicker2" type="text" name="vencimento" id="vencimentoEditar" autocomplete="off" required />
                </div>
                <div class="lanc-field">
                    <label for="tipoEditar">Tipo*</label>
                    <select name="tipo" id="tipoEditar">
                        <option value="receita">Receita</option>
                        <option value="despesa">Despesa</option>
                    </select>
                </div>
            </div>

            <label class="lanc-check-row" for="pagoEditar">
                <input id="pagoEditar" type="checkbox" name="pago" value="1" />
                <span>Foi Pago?</span>
            </label>

            <div id="divPagamentoEditar" style="display: none;">
                <div class="lanc-grid-3">
                    <div class="lanc-field">
                        <label for="pagamentoEditar">Data Pagamento</label>
                        <input class="datepicker2" id="pagamentoEditar" type="text" name="pagamento" autocomplete="off" />
                    </div>
                    <div class="lanc-field">
                        <label for="formaPgtoEditar">Forma Pgto</label>
                        <select name="formaPgto" id="formaPgtoEditar">
                            <option value="Dinheiro">Dinheiro</option>
                            <option value="Pix">Pix</option>
                            <option value="Boleto">Boleto</option>
                            <option value="Cartão de Crédito">Cartão de Crédito</option>
                            <option value="Cartão de Débito">Cartão de Débito</option>
                            <option value="Cheque">Cheque</option>
                            <option value="Cheque Pré-datado">Cheque Pré-datado</option>
                            <option value="Depósito">Depósito</option>
                            <option value="Transferência DOC">Transferência DOC</option>
                            <option value="Transferência TED">Transferência TED</option>
                            <option value="Promissória">Promissória</option>
                        </select>
                    </div>
                    <div class="lanc-field">
                        <label for="valor_pago_parcial">Val. Pago Parcial <i class="icon-info-sign tip-top" title="Opcional. Para baixa parcial, digite o valor. O saldo devedor irá gerar um novo lançamento pendente."></i></label>
                        <input class="money" id="valor_pago_parcial" type="text" name="valor_pago_parcial" value="" />
                    </div>
                </div>
                <div class="lanc-field" id="wrapParcelasCartaoEdit" style="display:none; margin-top:8px;">
                    <label for="parcelasCartaoEdit">Parcelas no Cartão</label>
                    <select name="parcelas_cartao" id="parcelasCartaoEdit" style="max-width: 220px;">
                        <?php for ($pEd = 1; $pEd <= 12; $pEd++) : ?>
                            <option value="<?= $pEd ?>"><?= $pEd ?>x</option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <div class="lanc-modificado-por">
                <span>Modificado por:</span>
                <input disabled id="usuarioEditar" value="" />
            </div>
            <div class="lanc-footer-actions">
                <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true" id="btnCancelarEditar">
                    <span class="button__icon"><i class="bx bx-x"></i></span><span class="button__text2">Cancelar</span>
                </button>
                <button type="submit" class="button btn btn-primary">
                    <span class="button__icon"><i class='bx bx-save'></i></span><span class="button__text2">Salvar</span>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Modal Excluir lançamento-->
<div id="modalExcluir" class="modal hide lanc-modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h3 id="myModalLabel">Excluir Lançamento</h3>
    </div>
    <div class="modal-body">
        <h5 style="text-align: center; margin: 10px 0;">Deseja realmente excluir esse lançamento?</h5>
        <input name="id" id="idExcluir" type="hidden" value="" />
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true" id="btnCancelExcluir">
            <span class="button__icon"><i class="bx bx-x"></i></span><span class="button__text2">Cancelar</span>
        </button>
        <button type="button" class="button btn btn-danger" id="btnExcluir">
            <span class="button__icon"><i class='bx bx-trash'></i></span><span class="button__text2">Excluir</span>
        </button>
    </div>
</div>

<!-- Modal Baixa Coletiva -->
<div id="modalBaixaColetiva" class="modal hide lanc-modal" tabindex="-1" role="dialog" aria-labelledby="modalBaixaColetivaLabel" aria-hidden="true">
    <form id="formBaixaColetiva" action="<?php echo base_url(); ?>index.php/financeiro/baixarColetivo" method="post">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h3 id="modalBaixaColetivaLabel">Baixa Coletiva - <span id="tituloModalColetiva"><?= $labelTipoFiltro ?></span></h3>
        </div>
        <div class="modal-body">
            <input type="hidden" name="urlAtual" value="<?php echo htmlspecialchars($currentFullUrl, ENT_QUOTES); ?>">
            <div id="containerIdsColetivos"></div>

            <div class="alert alert-info" style="margin-bottom: 15px;">
                <i class="bx bx-info-circle"></i> Você está baixando <strong id="modalQtdSelecionados">0</strong> lançamentos selecionados. Caso informe um valor pago menor, o sistema baixará até onde o valor cobrir e manterá o saldo restante pendente.
            </div>

            <div class="grid-2col">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px; text-align: center;">
                    <span style="font-size: 12px; color: #64748b; font-weight: 600; text-transform: uppercase;">Total Selecionado</span>
                    <div id="modalDisplayTotal" style="font-size: 20px; font-weight: 800; color: #1e293b; margin-top: 4px;">R$ 0,00</div>
                </div>
                <div id="cardSaldoRestante" style="background: #fffbeb; border: 1px solid #fef3c7; border-radius: 8px; padding: 10px; text-align: center;">
                    <span style="font-size: 12px; color: #b45309; font-weight: 600; text-transform: uppercase;">Saldo Pendente</span>
                    <div id="modalDisplayRestante" style="font-size: 20px; font-weight: 800; color: #d97706; margin-top: 4px;">R$ 0,00</div>
                </div>
            </div>

            <div class="grid-2col">
                <div>
                    <label for="coletivo_valor_pago"><strong>Valor a Baixar / Pago (R$)*</strong></label>
                    <input class="money" id="coletivo_valor_pago" type="text" name="valor_pago" required style="font-size: 16px; font-weight: bold; color: #2D335B; height: 38px !important; width: 100%; box-sizing: border-box;" />
                    <small style="color: #64748b; display: block; margin-top: 2px;">Deixe o total para quitar tudo ou digite o valor parcial.</small>
                </div>
                <div>
                    <label for="coletivo_forma_pgto"><strong>Forma de Pagamento*</strong></label>
                    <select name="forma_pgto" id="coletivo_forma_pgto" required style="height: 38px !important; width: 100%; box-sizing: border-box;">
                        <option value="Dinheiro">Dinheiro</option>
                        <option value="Pix" selected>Pix</option>
                        <option value="Boleto">Boleto</option>
                        <option value="Cartão de Crédito">Cartão de Crédito</option>
                        <option value="Cartão de Débito">Cartão de Débito</option>
                        <option value="Transferência TED">Transferência TED</option>
                        <option value="Transferência DOC">Transferência DOC</option>
                        <option value="Depósito">Depósito</option>
                        <option value="Cheque">Cheque</option>
                        <option value="Promissória">Promissória</option>
                    </select>
                </div>
            </div>

            <!-- Bloco Data de Pagamento Integrado e Moderno -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; box-sizing: border-box; width: 100%;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
                    <label style="margin: 0; font-weight: 700; color: #1e293b; font-size: 13px;">
                        <i class="bx bx-calendar" style="color: #2D335B; font-size: 16px; vertical-align: middle;"></i> Data de Pagamento / Baixa*
                    </label>

                    <input type="hidden" name="opcao_data_baixa" id="opcao_data_baixa" value="original">
                    <div class="toggle-data-pill" role="group">
                        <button type="button" class="btn-toggle-data active" id="btnDataOriginal" data-modo="original">
                            <i class="bx bx-history"></i> Data Original
                        </button>
                        <button type="button" class="btn-toggle-data" id="btnDataCalendario" data-modo="calendario">
                            <i class="bx bx-calendar-event"></i> Data Específica
                        </button>
                    </div>
                </div>

                <div id="avisoDataOriginal" style="padding: 10px 12px; background: #e0f2fe; border-left: 4px solid #0284c7; border-radius: 4px; color: #0369a1; font-size: 12px; font-weight: 500; text-align: center;">
                    <i class="bx bx-check-circle" style="font-size: 15px; vertical-align: middle;"></i> Cada lançamento será baixado preservando sua respectiva <strong>data de vencimento original</strong>.
                </div>

                <div id="campoDataManual" style="display: none; text-align: center; margin-top: 10px;">
                    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%;">
                        <input class="datepicker2" id="coletivo_data_pagamento" type="text" name="data_pagamento" value="<?= date('d/m/Y') ?>" autocomplete="off" placeholder="DD/MM/AAAA" />
                        <small class="texto-ajuda-data">Todos os lançamentos selecionados serão baixados com esta data.</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span><span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-success" id="btnConfirmarBaixaColetiva">
                <span class="button__icon"><i class='bx bx-check'></i></span><span class="button__text2">Confirmar Baixa</span>
            </button>
        </div>
    </form>
</div>

<script src="<?php echo base_url() ?>assets/js/jquery.validate.js"></script>
<script type="text/javascript">

    function parseMoneyLanc(val) {
        if (window.MaposMoneyInput && typeof window.MaposMoneyInput.parse === 'function') {
            return window.MaposMoneyInput.parse(val);
        }
        var n = parseFloat(String(val || '').replace(/\./g, '').replace(',', '.'));
        return isNaN(n) ? 0 : n;
    }

    function fmtMoneyLanc(val) {
        if (window.MaposMoneyInput && typeof window.MaposMoneyInput.formatNumber === 'function') {
            return window.MaposMoneyInput.formatNumber(val, true);
        }
        var n = parseFloat(val);
        if (isNaN(n)) n = 0;
        return n.toFixed(2).replace('.', ',');
    }

    function mostrarValor() {
		if (document.getElementById('valor').value == "" || document.getElementById('desconto').value == ""){
			
		}else{
			
			var valor = parseMoneyLanc(document.getElementById('valor').value);
			var desconto = parseInt(document.getElementById('desconto').value, 10) || 0; 
			var resultado = valor / 100;
			var total = valor - (desconto * resultado);
			var totaldesc = valor - total;
			
			document.getElementById('valor').value = fmtMoneyLanc(total);
			document.getElementById('valor_desconto').value = fmtMoneyLanc(totaldesc);
		}
	}
	
    function mostrarValores() {
		if (document.getElementById('valor').value == "" || document.getElementById('descontos').value == "" || document.getElementById('valor_desconto').value == ""){
			
		}else{
			var valor = parseMoneyLanc(document.getElementById('valor').value);
			var desconto = parseMoneyLanc(document.getElementById('descontos').value); 
			var total = Math.max(0, valor - desconto);
			var totaldesc = valor - total;
			
			document.getElementById('valor').value = fmtMoneyLanc(total);
			document.getElementById('valor_desconto').value = fmtMoneyLanc(totaldesc);
		}
	}

    function mostrarValoresEditar() {
		if (document.getElementById('valorEditar').value == "" || document.getElementById('descontos_editar').value == "" || document.getElementById('descontoEditar').value == ""){
			
		}else{
			var valor = parseMoneyLanc(document.getElementById('valorEditar').value);
			var desconto = parseMoneyLanc(document.getElementById('descontos_editar').value); 
			var total = Math.max(0, valor - desconto);
			var totaldesc = valor - total;
			
			document.getElementById('valorEditar').value = fmtMoneyLanc(total);
			document.getElementById('descontoEditar').value = fmtMoneyLanc(totaldesc);
		}
	}

    function mostrarValoresParc() {
		if (document.getElementById('valor_parc').value == "" || document.getElementById('descontos_parc').value == "" || document.getElementById('desconto_parc').value == ""){
			
		}else{
			var valor = parseMoneyLanc(document.getElementById('valor_parc').value);
			var desconto = parseMoneyLanc(document.getElementById('descontos_parc').value); 
			var total = Math.max(0, valor - desconto);
			var totaldesc = valor - total;
			
			document.getElementById('valor_parc').value = fmtMoneyLanc(total);
			document.getElementById('desconto_parc').value = fmtMoneyLanc(totaldesc);
		}
    }

    jQuery(document).ready(function($) {

        if (window.MaposMoneyInput) {
            window.MaposMoneyInput.attach('.money', { allowZero: false });
        }

        $('#pago').click(function(event) {
            var flag = $(this).is(':checked');
            if (flag == true) {
                $('#divPagamento').show();
            } else {
                $('#divPagamento').hide();
            }
        });


        $('#recebido').click(function(event) {
            var flag = $(this).is(':checked');
            if (flag == true) {
                $('#divRecebimento').show();
            } else {
                $('#divRecebimento').hide();
            }
        });

        $('#pagoEditar').click(function(event) {
            var flag = $(this).is(':checked');
            if (flag == true) {
                $('#divPagamentoEditar').show();
            } else {
                $('#divPagamentoEditar').hide();
            }
        });


        $("#formReceita").validate({
            rules: {
                descricao: {
                    required: true
                },
                cliente: {
                    required: true
                },
                valor: {
                    required: true
                },
                vencimento: {
                    required: true
                }

            },
            messages: {
                descricao: {
                    required: 'Campo Requerido.'
                },
                cliente: {
                    required: 'Campo Requerido.'
                },
                valor: {
                    required: 'Campo Requerido.'
                },
                vencimento: {
                    required: 'Campo Requerido.'
                }
            },
            submitHandler: function(form) {
                $("#submitReceita").attr("disabled", true);
                form.submit();
            }
        });


        $("#formDespesa").validate({
            rules: {
                descricao: {
                    required: true
                },
                fornecedor: {
                    required: true
                },
                valor: {
                    required: true
                },
                vencimento: {
                    required: true
                }

            },
            messages: {
                descricao: {
                    required: 'Campo Requerido.'
                },
                fornecedor: {
                    required: 'Campo Requerido.'
                },
                valor: {
                    required: 'Campo Requerido.'
                },
                vencimento: {
                    required: 'Campo Requerido.'
                }
            },
            submitHandler: function(form) {
                $("#submitDespesa").attr("disabled", true);
                form.submit();
            }
        });


        $(document).on('click', '.excluir', function(event) {
            $("#idExcluir").val($(this).attr('idLancamento'));
        });


        $(document).on('click', '.editar', function(event) {
            $("#idEditar").val($(this).attr('idLancamento'));
            $("#descricaoEditar").val($(this).attr('descricao'));
            $("#usuarioEditar").val($(this).attr('usuario'));
            $("#fornecedorEditar").val($(this).attr('cliente'));
            $("#idClienteEditar").val($(this).attr('cliente_id'));
            $("#observacoes_edit").val($(this).attr('observacoes'));
            $("#vencimentoEditar").val($(this).attr('vencimento'));
            $("#pagamentoEditar").val($(this).attr('pagamento'));
            $("#formaPgtoEditar").val($(this).attr('formaPgto'));
            $("#tipoEditar").val($(this).attr('tipo'));
            var parcEdit = parseInt($(this).attr('parcelas_cartao'), 10) || 1;
            $("#parcelasCartaoEdit").val(parcEdit >= 1 && parcEdit <= 12 ? parcEdit : 1);
            syncParcelasLancModal('#tipoEditar', '#formaPgtoEditar', '#wrapParcelasCartaoEdit');
            $("#urlAtualEditar").val(window.__fullRealUrl || $(location).attr('href'));
            $("#valor_pago_parcial").val('');

            var valorBruto = parseFloat($(this).attr('valor')) || 0;
            var valorDesconto = parseFloat($(this).attr('valor_desconto_editar')) || 0;
            var descontoAplicado = parseFloat($(this).attr('descontos_editar')) || 0;

            // Se há um desconto já gravado, pre-popular o campo valor com o valor já descontado
            if (valorDesconto > 0) {
                $("#valorEditar").val(fmtMoneyLanc(valorDesconto));
                $("#descontos_editar").val(descontoAplicado > 0 ? fmtMoneyLanc(descontoAplicado) : '');
                $("#descontoEditar").val(fmtMoneyLanc(Math.max(0, valorBruto - valorDesconto)));
            } else {
                $("#valorEditar").val(fmtMoneyLanc(valorBruto));
                $("#descontos_editar").val('');
                $("#descontoEditar").val('0,00');
            }

            var baixado = $(this).attr('baixado');
            if (baixado == 1) {
                $("#pagoEditar").prop('checked', true);
                $("#divPagamentoEditar").show();
            } else {
                $("#pagoEditar").prop('checked', false);
                $("#divPagamentoEditar").hide();
            }
        });

        $(document).on('click', '#btnExcluir', function(event) {
            var id = $("#idExcluir").val();

            $.ajax({
                type: "POST",
                url: "<?php echo base_url(); ?>index.php/financeiro/excluirLancamento",
                data: "id=" + id,
                dataType: 'json',
                success: function(data) {
                    if (data.result == true) {
                        $("#btnCancelExcluir").trigger('click');
                        $("#lancamentosConteudo").html('<div class="progress progress-striped active"><div class="bar" style="width: 100%;"></div></div>');
                        $("#lancamentosConteudo").load((window.__fullRealUrl || $(location).attr('href')) + " #lancamentosConteudo > *", function () {
                            if (window.MaposDotsMenu) {
                                window.MaposDotsMenu.enhance(document.getElementById('lancamentosConteudo'));
                            }
                            recalcularSelecaoColetiva();
                        });
                        if (window.showMaposToast) window.showMaposToast('Lançamento excluído com sucesso!', 'success', 2000);
                    } else {
                        $("#btnCancelExcluir").trigger('click');
                        Swal.fire({
                            type: "error",
                            title: "Atenção",
                            text: "Ocorreu um erro ao tentar excluir lançamento."
                        });
                    }
                }
            });
            return false;
        });
        let controlBaixa = "<?php echo $configuration['control_baixa']; ?>";
        let datePickerOptions = {
            dateFormat: 'dd/mm/yy',
        };
        if (controlBaixa === '1') {
            datePickerOptions.minDate = 0;
            datePickerOptions.maxDate = 0;
        }
        $(".datepicker2").datepicker(
            datePickerOptions
        );
        $(".datepicker").datepicker();
        const $periodoDd = $('#lancPeriodoDropdown');
        const $periodoBtn = $('#lancPeriodoBtn');
        const $periodoMenu = $('#lancPeriodoMenu');
        const $formFiltros = $('#formFiltrosLancamentos');

        function fecharDropdownPeriodo() {
            $periodoDd.removeClass('is-open');
            $periodoBtn.attr('aria-expanded', 'false');
        }

        function abrirDropdownPeriodo() {
            $periodoDd.addClass('is-open');
            $periodoBtn.attr('aria-expanded', 'true');
        }

        function definirPeriodoVisual(period) {
            if (!period) return;
            const $opt = $periodoMenu.find('.lanc-periodo-opt[data-value="' + period + '"]');
            const label = $opt.length ? $opt.find('span').first().text() : period;

            $('#periodo').val(period);
            $periodoBtn.find('.lanc-periodo-trigger-label').text(label);
            $periodoMenu.find('.lanc-periodo-opt').removeClass('is-active').attr('aria-selected', 'false');
            $opt.addClass('is-active').attr('aria-selected', 'true');
        }

        function aplicarPeriodoLancamento(period) {
            if (!period) return;
            definirPeriodoVisual(period);
            fecharDropdownPeriodo();

            const today = dayjs().locale('pt-br');
            let autoSubmeter = true;

            switch (period) {
                case 'hoje':
                    $('#vencimento_de').val(today.format('DD/MM/YYYY'));
                    $('#vencimento_ate').val(today.format('DD/MM/YYYY'));
                    $formFiltros.find('select[name="tipo"]').val('');
                    $formFiltros.find('select[name="status"]').val('');
                    $('#filtro_avaria').val('');
                    $('#filtro_origem').val('');
                    $('#cliente_busca').val('');
                    break;
                case 'ontem': {
                    const yesterday = today.subtract(1, 'day').format('DD/MM/YYYY');
                    $('#vencimento_de').val(yesterday);
                    $('#vencimento_ate').val(yesterday);
                    break;
                }
                case 'semana':
                    $('#vencimento_de').val(today.startOf('week').format('DD/MM/YYYY'));
                    $('#vencimento_ate').val(today.endOf('week').format('DD/MM/YYYY'));
                    break;
                case 'mesAnterior':
                    $('#vencimento_de').val(today.subtract(1, 'month').startOf('month').format('DD/MM/YYYY'));
                    $('#vencimento_ate').val(today.subtract(1, 'month').endOf('month').format('DD/MM/YYYY'));
                    break;
                case 'mes':
                    $('#vencimento_de').val(today.startOf('month').format('DD/MM/YYYY'));
                    $('#vencimento_ate').val(today.endOf('month').format('DD/MM/YYYY'));
                    break;
                case 'mesPosterior':
                    $('#vencimento_de').val(today.add(1, 'month').startOf('month').format('DD/MM/YYYY'));
                    $('#vencimento_ate').val(today.add(1, 'month').endOf('month').format('DD/MM/YYYY'));
                    break;
                case 'ano':
                    $('#vencimento_de').val(today.startOf('year').format('DD/MM/YYYY'));
                    $('#vencimento_ate').val(today.endOf('year').format('DD/MM/YYYY'));
                    break;
                case 'todos':
                    $('#vencimento_de').val('');
                    $('#vencimento_ate').val('');
                    break;
                case 'personalizado':
                    $('#vencimento_de').val('');
                    $('#vencimento_ate').val('');
                    autoSubmeter = false;
                    $('#vencimento_de').focus();
                    break;
            }

            if (autoSubmeter && $formFiltros.length) {
                $formFiltros[0].submit();
            }
        }

        $periodoBtn.on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if ($periodoDd.hasClass('is-open')) {
                fecharDropdownPeriodo();
            } else {
                abrirDropdownPeriodo();
            }
        });

        $periodoBtn.on('keydown', function(e) {
            if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                abrirDropdownPeriodo();
                const $active = $periodoMenu.find('.lanc-periodo-opt.is-active').first();
                ($active.length ? $active : $periodoMenu.find('.lanc-periodo-opt').first()).focus();
            } else if (e.key === 'Escape') {
                fecharDropdownPeriodo();
            }
        });

        $periodoMenu.on('keydown', '.lanc-periodo-opt', function(e) {
            const $opts = $periodoMenu.find('.lanc-periodo-opt');
            const idx = $opts.index(this);
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                $opts.eq((idx + 1) % $opts.length).focus();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                $opts.eq((idx - 1 + $opts.length) % $opts.length).focus();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                fecharDropdownPeriodo();
                $periodoBtn.focus();
            } else if (e.key === 'Tab') {
                fecharDropdownPeriodo();
            }
        });

        $(document).on('click', '#lancPeriodoMenu .lanc-periodo-opt', function(e) {
            e.preventDefault();
            e.stopPropagation();
            aplicarPeriodoLancamento($(this).data('value'));
        });

        $(document).on('click', function(e) {
            if (!$(e.target).closest('#lancPeriodoDropdown').length) {
                fecharDropdownPeriodo();
            }
        });

        $formFiltros.find('input, select').on('focus', function() {
            fecharDropdownPeriodo();
        });

        $formFiltros.find('select[name="tipo"], select[name="status"], #filtro_avaria, #filtro_origem').on('change', function() {
            if ($formFiltros.length) {
                $formFiltros[0].submit();
            }
        });

        function marcarPeriodoPersonalizadoManual() {
            if ($('#periodo').val() !== 'personalizado') {
                definirPeriodoVisual('personalizado');
            }
        }

        $('#vencimento_de, #vencimento_ate')
            .on('input change', marcarPeriodoPersonalizadoManual)
            .datepicker('option', 'onSelect', marcarPeriodoPersonalizadoManual);

        $("#fornecedorEditar").autocomplete({
            source: "<?php echo base_url(); ?>index.php/financeiro/autoCompleteClienteAddReceita",
            minLength: 1,
            select: function(event, ui) {
                $("#fornecedorEditar").val(ui.item.label);
                $("#idClienteEditar").val(ui.item.id);
            }
        });
    
        $("#cliente").autocomplete({
            source: "<?php echo base_url(); ?>index.php/financeiro/autoCompleteClienteAddReceita",
            minLength: 1,
            select: function(event, ui) {
                $("#cliente").val(ui.item.label);
                $("#idCliente").val(ui.item.id);
            }
        });

          $("#cliente_busca").autocomplete({
            source: "<?php echo base_url(); ?>index.php/financeiro/autoCompleteClienteAddReceita",
            minLength: 1,
            select: function(event, ui) {
                $("#cliente_busca").val(ui.item.label);
            }
        });

        $("#cliente_parc").autocomplete({
            source: "<?php echo base_url(); ?>index.php/financeiro/autoCompleteClienteAddReceita",
            minLength: 1,
            select: function(event, ui) {
                $("#cliente_parc").val(ui.item.label);
                $("#idCliente_parc").val(ui.item.id);
            }
        });

        $("#fornecedor").autocomplete({
            source: "<?php echo base_url(); ?>index.php/financeiro/autoCompleteClienteAddReceita",
            minLength: 1,
            select: function(event, ui) {
                $("#fornecedor").val(ui.item.label);
                $("#idFornecedor").val(ui.item.id);
            }
        });

        function valorParcelas(){
			var valor_parc = $("#valor_parc").val();
			var qtdparc = $("#qtdparcelas_parc").val();
			var entrada = $("#entrada").val();
			var result = (valor_parc - entrada) / qtdparc;
			
			if(qtdparc > 1){
				if(entrada > 0){
					$("#string_parc").text('R$ '+entrada+' de entrada mais '+qtdparc+' parcelas de R$ '+parseFloat(Math.round(result * 100) / 100).toFixed(2));
				$("#valorparcelas").val(parseFloat(Math.round(result * 100) / 100).toFixed(2));
				}else{
					$("#string_parc").text(qtdparc+' parcelas de R$ '+parseFloat(Math.round(result * 100) / 100).toFixed(2));
				$("#valorparcelas").val(parseFloat(Math.round(result * 100) / 100).toFixed(2));
				}
			}else{
				if(entrada > 0){
					$("#string_parc").text('R$ '+entrada+' de entrada mais '+qtdparc+' parcela de R$ '+parseFloat(Math.round(result * 100) / 100).toFixed(2));
				$("#valorparcelas").val(parseFloat(Math.round(result * 100) / 100).toFixed(2));
				}else{
					$("#string_parc").text(qtdparc+' parcela de R$ '+parseFloat(Math.round(result * 100) / 100).toFixed(2));
				$("#valorparcelas").val(parseFloat(Math.round(result * 100) / 100).toFixed(2));
				}
			}
		}

		$('#qtdparcelas').change(function(event) {
			var parcelas = $("#qtdparcelas").val();
			if(parcelas > 1){
				$('#cancelar_nova_receita').trigger('click');
				$('#abrirmodalreceitaparcelada').trigger('click');
				$("#descricao_parc").val($("#descricao").val());
				$("#cliente_parc").val($("#cliente").val());
                $("#idCliente_parc").val($("#idCliente").val());
                $("#tipo_parc").val($("#tipo").val());
                $("#formaPgto_parc").val($("#formaPgto").val());
				$("#pcontas_parc").val($("#pcontas").val());
				$("#categoria_parc").val($("#categoria").val());
				$("#observacoes_parc").val($("#observacoes").val());
				$("#valor_parc").val($("#valor").val());
				$("#desconto_parc").val($("#valor_desconto").val());
				$("#qtdparcelas_parc").val($("#qtdparcelas").val());		
			valorParcelas();
			}
			else{
				if(parcelas == 1){
					$('#cancelar_nova_receita').trigger('click');
					$('#abrirmodalreceitaparcelada').trigger('click');
					$("#descricao_parc").val($("#descricao").val());
					$("#cliente_parc").val($("#cliente").val());
                    $("#idCliente_parc").val($("#idCliente").val());
                    $("#tipo_parc").val($("#tipo").val());
                    $("#formaPgto_parc").val($("#formaPgto").val());
					$("#pcontas_parc").val($("#pcontas").val());
					$("#categoria_parc").val($("#categoria").val());
					$("#observacoes_parc").val($("#observacoes").val());
					$("#desconto_parc").val($("#valor_desconto").val());
					$("#valor_parc").val($("#valor").val());
					$("#qtdparcelas_parc").val(1);		
					valorParcelas();
				}
			}
		});
							
		$('#valor_parc').keypress(function(event) {
			valorParcelas();
		});

		$('#qtdparcelas_parc').change(function(event) {
			valorParcelas();
		});
		
		$('#entrada').keypress(function(event){
			valorParcelas();
			var entrada = $("#entrada").val();
			if(entrada > 0){
				$('#dia_pgto').css("color", "#444444");
			}else{
				$('#dia_pgto').css("color", "#eeeeee");
			}
		});
		
		$('#valor_parc, #qtdparcelas_parc, #formaPgto_parc, #entrada, #dia_pgto, #dia_base_pgto').click(function(event){
			valorParcelas();
		});
		
		$('#add_receita').mouseover(function(event){
			valorParcelas();
		});
		
		$('#entrada').keypress(function(event){
			valorParcelas();
			var entrada = $("#entrada").val();
			if(entrada > 0){
				$('#dia_pgto').css("color", "#444444");
			}else{
				$('#dia_pgto').css("color", "#eeeeee");
			}
		});
		$('#valor_parc, #qtdparcela_parc, #formaPgto_parc, #entrada, #dia_pgto, #dia_base_pgto').click(function(event){
			valorParcelas();
		});
		
		$('#add_receita').mouseover(function(event){
			valorParcelas();
		});

        // ==========================================
        // LÓGICA DE SELEÇÃO E BAIXA COLETIVA
        // ==========================================
        function formatarMoedaBR(valor) {
            return 'R$ ' + parseFloat(valor).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function recalcularSelecaoColetiva() {
            var total = 0;
            var count = 0;
            var ids = [];
            var seenIds = {};

            $('.check-lancamento:checked, .check-lancamento-mobile:checked').each(function() {
                var id = String($(this).val());
                if (seenIds[id]) {
                    return;
                }
                seenIds[id] = true;
                var val = parseFloat($(this).data('valor')) || 0;
                total += val;
                count++;
                ids.push(id);
            });

            $('#countSelecionados').text(count);
            $('#totalSelecionadoTexto').text(formatarMoedaBR(total));

            if (count > 0) {
                $('#barraBaixaColetiva').slideDown(150).css('display', 'flex');
            } else {
                $('#barraBaixaColetiva').slideUp(150);
            }

            // Contar total único de checkboxes pendentes disponíveis
            var allUnique = {};
            var totalUnicos = 0;
            $('.check-lancamento, .check-lancamento-mobile').each(function() {
                var id = String($(this).val());
                if (!allUnique[id]) {
                    allUnique[id] = true;
                    totalUnicos++;
                }
            });
            var todosMarcados = (totalUnicos > 0 && count === totalUnicos);
            $('#selecionarTodosLancamentos, #selecionarTodosLancamentosMobile').prop('checked', todosMarcados);

            return { total: total, count: count, ids: ids };
        }

        $(document).on('change', '#selecionarTodosLancamentos, #selecionarTodosLancamentosMobile', function() {
            var checked = $(this).is(':checked');
            $('.check-lancamento, .check-lancamento-mobile').prop('checked', checked);
            recalcularSelecaoColetiva();
        });

        $(document).on('change', '.check-lancamento, .check-lancamento-mobile', function() {
            var id = String($(this).val());
            var checked = $(this).is(':checked');
            $('.check-lancamento[value="' + id + '"], .check-lancamento-mobile[value="' + id + '"]').prop('checked', checked);
            recalcularSelecaoColetiva();
        });

        $(document).on('click', '.lanc-stats-toggle, .lanc-m-stats-toggle', function(e) {
            e.preventDefault();
            var $card = $(this).closest('.lanc-stats-card, .lanc-m-stats-card');
            var collapsed = $card.toggleClass('is-collapsed').hasClass('is-collapsed');
            $(this).attr('aria-expanded', collapsed ? 'false' : 'true');
        });

        $(document).on('click', '#btnLimparFiltrosLanc', function(e) {
            e.preventDefault();
            aplicarPeriodoLancamento('hoje');
        });

        // Pílulas rápidas de filtro (linha única arrastável)
        $(document).on('click', '.lanc-quick-pill', function(e) {
            e.preventDefault();
            var $pill = $(this);
            var tipo = String($pill.data('quick-tipo') || '');
            var status = String($pill.data('quick-status') !== undefined ? $pill.data('quick-status') : '');
            $('#filtro_tipo').val(tipo);
            $('#filtro_status').val(status);
            if ($formFiltros.length) {
                $formFiltros[0].submit();
            }
        });

        function centralizarPillAtivaLanc() {
            var rail = document.querySelector('.lanc-quick-pills');
            var ativa = rail ? rail.querySelector('.lanc-quick-pill.is-active') : null;
            if (!rail || !ativa) return;
            if (rail.scrollWidth <= rail.clientWidth) return;
            var left = ativa.offsetLeft - Math.max(12, Math.round((rail.clientWidth - ativa.offsetWidth) / 2));
            rail.scrollLeft = Math.max(0, Math.min(rail.scrollWidth - rail.clientWidth, left));
            rail.dispatchEvent(new Event('scroll'));
        }
        centralizarPillAtivaLanc();
        if (window.requestAnimationFrame) {
            window.requestAnimationFrame(centralizarPillAtivaLanc);
        }
        setTimeout(centralizarPillAtivaLanc, 180);
        $(window).on('load resize', centralizarPillAtivaLanc);

        // Dar baixa rápida (1 clique) no menu [⋮]
        $(document).on('click', '.lanc-btn-baixa-rapida', function(e) {
            e.preventDefault();
            var $btn = $(this);
            if ($btn.prop('disabled') || $btn.hasClass('is-disabled-action') || $btn.data('busy')) {
                return;
            }
            var id = parseInt($btn.data('id'), 10) || 0;
            if (id <= 0) {
                return;
            }
            $btn.data('busy', true);
            if (window.MaposDotsMenu && typeof window.MaposDotsMenu.closeAll === 'function') {
                window.MaposDotsMenu.closeAll();
            }
            $.ajax({
                type: 'POST',
                url: '<?php echo base_url(); ?>index.php/financeiro/darBaixaRapida',
                data: { id: id },
                dataType: 'json',
                success: function(data) {
                    if (data && data.result === true) {
                        var realUrl = window.__fullRealUrl || $(location).attr('href');
                        $('#lancamentosConteudo').load(realUrl + ' #lancamentosConteudo > *', function() {
                            if (window.MaposDotsMenu && typeof window.MaposDotsMenu.enhance === 'function') {
                                window.MaposDotsMenu.enhance(document.getElementById('lancamentosConteudo'));
                            }
                            recalcularSelecaoColetiva();
                        });
                        if (window.showMaposToast) {
                            window.showMaposToast(data.message || 'Lançamento baixado com sucesso!', 'success', 2200);
                        }
                    } else {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Atenção',
                            text: (data && data.message) ? data.message : 'Não foi possível dar baixa neste lançamento.'
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erro',
                        text: 'Ocorreu um erro de comunicação ao tentar dar baixa.'
                    });
                },
                complete: function() {
                    $btn.data('busy', false);
                }
            });
        });

        $('#btnAbrirModalBaixaColetiva').on('click', function() {
            var sel = recalcularSelecaoColetiva();
            if (sel.count === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Atenção',
                    text: 'Selecione ao menos um lançamento para realizar a baixa coletiva.'
                });
                return;
            }

            $('#modalQtdSelecionados').text(sel.count);
            $('#modalDisplayTotal').text(formatarMoedaBR(sel.total));
            $('#coletivo_valor_pago').val('').attr('placeholder', 'Ex: ' + parseFloat(sel.total).toFixed(2).replace('.', ','));
            $('#modalDisplayRestante').text(formatarMoedaBR(sel.total));

            // Preencher inputs hidden com os IDs selecionados
            var htmlIds = '';
            sel.ids.forEach(function(id) {
                htmlIds += '<input type="hidden" name="ids[]" value="' + id + '">';
            });
            $('#containerIdsColetivos').html(htmlIds);

            // Resetar modo de data padrão: Data Original
            $('#opcao_data_baixa').val('original');
            $('.btn-toggle-data').removeClass('active');
            $('#btnDataOriginal').addClass('active');
            $('#campoDataManual').hide();
            $('#avisoDataOriginal').show();

            $('#modalBaixaColetiva').modal('show');
        });

        // Trava scroll da página enquanto qualquer modal estiver aberto
        $(document).on('show shown', '.lanc-modal', function () {
            $('body').addClass('lanc-modal-open');
        });
        $(document).on('hidden', '.lanc-modal', function () {
            if (!$('.lanc-modal.in, .lanc-modal:visible').length) {
                $('body').removeClass('lanc-modal-open');
            }
        });

        function syncParcelasLancModal(tipoSel, formaSel, wrapSel) {
            var isRec = $(tipoSel).val() === 'receita';
            var forma = String($(formaSel).val() || '').toLowerCase()
                .replace(/[áàâã]/g, 'a').replace(/[éê]/g, 'e');
            var isCred = forma.indexOf('credito') !== -1 && forma.indexOf('cliente') === -1;
            $(wrapSel).toggle(isRec && isCred);
        }
        $('#tipo, #formaPgto').on('change', function() {
            syncParcelasLancModal('#tipo', '#formaPgto', '#wrapParcelasCartaoAdd');
        });
        $('#tipoEditar, #formaPgtoEditar').on('change', function() {
            syncParcelasLancModal('#tipoEditar', '#formaPgtoEditar', '#wrapParcelasCartaoEdit');
        });
        syncParcelasLancModal('#tipo', '#formaPgto', '#wrapParcelasCartaoAdd');

        // Expandir/recolher descrição ou observação longa somente na vertical
        $(document).on('click', '.lanc-exp-btn', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $btn = $(this);
            var $box = $btn.closest('.lanc-exp-box');
            if (!$box.length) return;
            var aberto = $box.toggleClass('is-open').hasClass('is-open');
            $btn.attr('aria-expanded', aberto ? 'true' : 'false')
                .attr('title', aberto ? 'Recolher' : 'Expandir');
        });

        function parseMoedaInput(str) {
            if (!str) return 0;
            var s = $.trim(str.toString());
            // Se tiver vírgula e ponto (ex: 1.250,50)
            if (s.indexOf(',') !== -1 && s.indexOf('.') !== -1) {
                if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
                    s = s.replace(/\./g, '').replace(',', '.');
                } else {
                    s = s.replace(/,/g, '');
                }
            } else if (s.indexOf(',') !== -1) {
                // Apenas vírgula (ex: 0,10)
                s = s.replace(',', '.');
            }
            // Apenas ponto (ex: 0.10) já é aceito direto pelo parseFloat
            var num = parseFloat(s);
            return isNaN(num) ? 0 : num;
        }

        // Monitorar digitação do valor pago no modal de baixa coletiva
        $('#coletivo_valor_pago').on('input keyup change', function() {
            var sel = recalcularSelecaoColetiva();
            var valorDigitadoStr = $(this).val();
            
            var valorPago = parseMoedaInput(valorDigitadoStr);

            var restante = sel.total - valorPago;
            if (restante < 0) {
                restante = 0;
            }

            $('#modalDisplayRestante').text(formatarMoedaBR(restante));
            if (restante > 0) {
                $('#cardSaldoRestante').show();
            } else {
                $('#cardSaldoRestante').show();
            }
        });

        // Alternância moderna de opção de data de baixa (Pill Switch)
        $('.btn-toggle-data').on('click', function(e) {
            e.preventDefault();
            $('.btn-toggle-data').removeClass('active');
            $(this).addClass('active');

            var modo = $(this).data('modo');
            $('#opcao_data_baixa').val(modo);

            if (modo === 'original') {
                $('#campoDataManual').slideUp(150);
                $('#avisoDataOriginal').slideDown(150);
            } else {
                $('#campoDataManual').slideDown(150);
                $('#avisoDataOriginal').slideUp(150);
            }
        });
    });
</script>
