<?php
$totalProdutos = 0;
$isDarkVv = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$editavel = $this->vendas_model->isEditable($result->idVendas);
$podeEditarVenda = ($result->faturado != 1 || $editavel) && $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda');
$podeStatusVenda = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda');
$podeCancelarVenda = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'cancelarVenda');
$podeFaturarVenda = (int) $result->faturado !== 1
    && strtolower((string) $result->status) !== 'cancelado'
    && $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda')
    && $this->permission->checkPermission($this->session->userdata('permissao'), 'faturarVenda');
$podeCopiarVenda = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'aVenda');
$podeBaixarLanc = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'eLancamento');
$podeVerLanc = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'vLancamento');
$isCancelada = strtolower((string) ($result->status ?? '')) === 'cancelado';

$statusLowerVv = strtolower(trim((string) ($result->status ?? '')));
$statusClsVv = 'vv-st-padrao';
if ($statusLowerVv === 'aberto') {
    $statusClsVv = 'vv-st-aberto';
} elseif (strpos($statusLowerVv, 'orç') !== false || strpos($statusLowerVv, 'orc') !== false) {
    $statusClsVv = 'vv-st-orcamento';
} elseif (strpos($statusLowerVv, 'andamento') !== false || strpos($statusLowerVv, 'aguardando') !== false) {
    $statusClsVv = 'vv-st-andamento';
} elseif ($statusLowerVv === 'faturado') {
    $statusClsVv = 'vv-st-faturado';
} elseif ($statusLowerVv === 'finalizado') {
    $statusClsVv = 'vv-st-finalizado';
} elseif ($statusLowerVv === 'cancelado') {
    $statusClsVv = 'vv-st-cancelado';
}

$statusListVv = ! empty($vendas_status_list) && is_array($vendas_status_list)
    ? $vendas_status_list
    : ['Aberto', 'Orçamento', 'Em Andamento', 'Faturado', 'Finalizado', 'Cancelado'];

$lancsVv = ! empty($lancamentos_venda) && is_array($lancamentos_venda) ? $lancamentos_venda : [];
$qtdLancVv = count($lancsVv);
$sumReceitaCobradaVv = 0.0;
$sumReceitaPagaVv = 0.0;
$sumReceitaPendenteVv = 0.0;
$sumTaxaMaqVv = 0.0;
$sumDespesaVv = 0.0;
$hojeTsVv = strtotime(date('Y-m-d'));

foreach ($lancsVv as $lItem) {
    $lVal = (! empty($lItem->valor_desconto) && (float) $lItem->valor_desconto > 0)
        ? (float) $lItem->valor_desconto
        : (float) ($lItem->valor ?? 0);
    if (($lItem->tipo ?? '') === 'receita') {
        $sumReceitaCobradaVv += $lVal;
        if ((int) ($lItem->baixado ?? 0) === 1) {
            $sumReceitaPagaVv += $lVal;
        } else {
            $sumReceitaPendenteVv += $lVal;
        }
        $sumTaxaMaqVv += (float) ($lItem->taxa_maquininha_valor ?? 0);
    } else {
        $sumDespesaVv += $lVal;
    }
}
$sumLiquidoRealVv = round(max(0.0, $sumReceitaCobradaVv - $sumTaxaMaqVv), 2);
$temTaxaVv = ($sumTaxaMaqVv > 0.004);
$totalBrutoFatVv = isset($total_venda_bruto) ? (float) $total_venda_bruto : 0.0;
?>
<link rel="stylesheet" href="<?= base_url('assets/css/vendas-visualizar.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/vendas-visualizar.css') ?: time() ?>">
<script src="<?= base_url('assets/js/sweetalert2.all.min.js') ?>"></script>

<div class="row-fluid vv-page<?= $isDarkVv ? ' is-dark' : '' ?>" style="margin-top: 0">
    <div class="span12">
        <!-- Toolbar ERP Clean -->
        <section class="vv-toolbar-card" aria-label="Ações da venda">
            <div class="vv-toolbar-top">
                <div class="vv-title-group">
                    <div class="vv-title-icon" aria-hidden="true">
                        <i class="fas fa-cash-register"></i>
                    </div>
                    <div class="vv-title-text">
                        <h2>Venda Nº <?= (int) $result->idVendas ?></h2>
                        <div class="vv-title-meta">
                            <span><?= ! empty($result->dataVenda) ? date('d/m/Y', strtotime($result->dataVenda)) : 'Sem data' ?></span>
                            <span>&bull;</span>
                            <span><?= htmlspecialchars(html_entity_decode((string) ($result->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if ((int) $result->faturado === 1) : ?>
                                <span class="vv-faturado-badge is-ok"><i class="bx bx-check-circle"></i> Faturada</span>
                            <?php elseif (! $isCancelada) : ?>
                                <span class="vv-faturado-badge is-open"><i class="bx bx-time-five"></i> Em aberto</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div>
                    <button
                        type="button"
                        id="vvStatusTrigger"
                        class="vv-status-trigger <?= $statusClsVv ?>"
                        aria-haspopup="menu"
                        aria-expanded="false"
                        <?= $podeStatusVenda ? '' : 'disabled title="Sem permissão para alterar status"' ?>>
                        <span class="vv-status-dot" aria-hidden="true"></span>
                        <span><?= htmlspecialchars((string) $result->status, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if ($podeStatusVenda) : ?>
                            <i class="bx bx-chevron-down" aria-hidden="true"></i>
                        <?php endif; ?>
                    </button>
                </div>
            </div>

            <div class="vv-actions-bar">
                <?php if ($podeFaturarVenda) : ?>
                    <a href="#modal-faturar" data-toggle="modal" role="button" id="vvBtnFaturar" class="button btn btn-success">
                        <span class="button__icon"><i class="bx bx-dollar-circle"></i></span>
                        <span class="button__text2">Faturar</span>
                    </a>
                <?php endif; ?>

                <button type="button" id="vvBtnToggleLanc" class="button btn vv-btn-lanc-toggle" aria-expanded="false" aria-controls="vvLancBody">
                    <span class="button__icon"><i class="bx bx-wallet"></i></span>
                    <span class="button__text2">
                        Lançamentos
                        <span class="vv-count-pill"><?= $qtdLancVv ?></span>
                        <i class="bx bx-chevron-down vv-chevron" aria-hidden="true"></i>
                    </span>
                </button>

                <?php if ($podeEditarVenda) : ?>
                    <a title="Editar Venda" class="button btn btn-primary" href="<?= base_url() . 'index.php/vendas/editar/' . (int) $result->idVendas; ?>">
                        <span class="button__icon"><i class="bx bx-edit"></i></span>
                        <span class="button__text2">Editar</span>
                    </a>
                <?php else : ?>
                    <button type="button" class="button btn btn-primary is-disabled-action" disabled aria-disabled="true" title="<?= ! $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda') ? 'Sem permissão para editar venda' : 'Venda faturada bloqueada para edição' ?>">
                        <span class="button__icon"><i class="bx bx-edit"></i></span>
                        <span class="button__text2">Editar</span>
                    </button>
                <?php endif; ?>

                <button type="button" id="vvPrintTrigger" class="button btn vv-btn-print-dd" aria-haspopup="menu" aria-expanded="false">
                    <span class="button__icon"><i class="bx bx-printer"></i></span>
                    <span class="button__text2">Imprimir <i class="bx bx-chevron-down" aria-hidden="true"></i></span>
                </button>

                <?php if ($podeCancelarVenda) : ?>
                    <button
                        type="button"
                        id="vvBtnCancelarVenda"
                        class="button btn btn-danger<?= $isCancelada ? ' is-disabled-action' : '' ?>"
                        <?= $isCancelada ? 'disabled aria-disabled="true" title="Venda já está cancelada"' : 'title="Cancelar Venda"' ?>>
                        <span class="button__icon"><i class="bx bx-x-circle"></i></span>
                        <span class="button__text2">Cancelar</span>
                    </button>
                <?php endif; ?>
            </div>

            <div class="vv-btn-secondary-row">
                <?php if ($podeCopiarVenda) : ?>
                    <a href="javascript:void(0);" role="button" class="vv-chip-action btn-copiar-venda" data-id="<?= (int) $result->idVendas ?>" data-cliente="<?= htmlspecialchars((string) $result->nomeCliente, ENT_QUOTES, 'UTF-8') ?>" data-data-origem="<?= ! empty($result->dataVenda) ? date('d/m/Y', strtotime($result->dataVenda)) : '' ?>">
                        <i class="bx bx-copy"></i> Copiar Venda
                    </a>
                <?php endif; ?>

                <a href="#modal-gerar-pagamento" id="btn-forma-pagamento" role="button" data-toggle="modal" class="vv-chip-action">
                    <i class="bx bx-dollar"></i> Gerar Pagamento
                </a>

                <?php if ($qrCode) : ?>
                    <a href="#modal-pix" id="btn-pix" role="button" data-toggle="modal" class="vv-chip-action is-pix">
                        <i class="bx bx-qr"></i> Chave PIX
                    </a>
                <?php endif; ?>

                <a href="javascript:void(0);" role="button" class="vv-chip-action is-whats js-open-whatsapp-pedido" data-venda-id="<?= (int) $result->idVendas ?>">
                    <i class="bx bxl-whatsapp"></i> WhatsApp
                </a>

                <a href="<?= site_url('vendas') ?>" class="vv-chip-action" style="margin-left: auto;">
                    <i class="bx bx-arrow-back"></i> Voltar
                </a>
            </div>
        </section>

        <!-- Menus suspensos anexados ao body via JS -->
        <?php if ($podeStatusVenda) : ?>
            <div class="vv-status-menu" id="vvStatusMenu" role="menu">
                <?php foreach ($statusListVv as $stOpt) :
                    $isAtual = (strcasecmp(trim((string) $stOpt), trim((string) $result->status)) === 0);
                    $isCancOpt = (strtolower(trim((string) $stOpt)) === 'cancelado');
                    $bloqOpt = ($isCancOpt && ! $podeCancelarVenda);
                ?>
                    <button
                        type="button"
                        role="menuitem"
                        class="vv-dd-item vv-status-opt<?= $isAtual ? ' is-current' : '' ?><?= $isCancOpt ? ' is-danger' : '' ?><?= $bloqOpt ? ' is-disabled-action' : '' ?>"
                        data-status="<?= htmlspecialchars((string) $stOpt, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $bloqOpt ? 'disabled aria-disabled="true" title="Sem permissão para cancelar vendas"' : '' ?>>
                        <i class="bx <?= $isAtual ? 'bx-check' : ($isCancOpt ? 'bx-x-circle' : 'bx-radio-circle') ?>"></i>
                        <span><?= htmlspecialchars((string) $stOpt, ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="vv-print-menu" id="vvPrintMenu" role="menu">
            <a target="_blank" role="menuitem" class="vv-dd-item" href="<?= site_url('vendas/imprimir/' . (int) $result->idVendas) ?>">
                <i class="bx bx-file"></i><span>Papel A4</span>
            </a>
            <a target="_blank" role="menuitem" class="vv-dd-item" href="<?= site_url('vendas/imprimirTermica/' . (int) $result->idVendas) ?>">
                <i class="bx bx-receipt"></i><span>Cupom 80mm</span>
            </a>
            <a target="_blank" role="menuitem" class="vv-dd-item" href="<?= site_url('vendas/imprimirVendaOrcamento/' . (int) $result->idVendas) ?>">
                <i class="bx bx-printer"></i><span>Orçamento A4</span>
            </a>
        </div>

        <!-- Painel Expansível de Lançamentos da Venda -->
        <section class="vv-lanc-panel" id="vvLancPanel" aria-label="Lançamentos financeiros da venda">
            <button type="button" class="vv-lanc-head" id="vvLancHeadToggle" aria-expanded="false" aria-controls="vvLancBody">
                <div class="vv-lanc-head-left">
                    <i class="bx bx-wallet-alt" aria-hidden="true"></i>
                    <span>Lançamentos da Venda</span>
                    <span class="vv-lanc-head-badge"><?= $qtdLancVv ?></span>
                </div>
                <div class="vv-lanc-head-right">
                    <?php if ($qtdLancVv > 0) : ?>
                        <span class="vv-lanc-mini-pill is-green">Cobrado: R$ <?= number_format($sumReceitaCobradaVv, 2, ',', '.') ?></span>
                        <?php if ($temTaxaVv) : ?>
                            <span class="vv-lanc-mini-pill is-amber">Taxa: −R$ <?= number_format($sumTaxaMaqVv, 2, ',', '.') ?></span>
                            <span class="vv-lanc-mini-pill is-blue">Líquido: R$ <?= number_format($sumLiquidoRealVv, 2, ',', '.') ?></span>
                        <?php endif; ?>
                        <?php if ($sumReceitaPendenteVv > 0.004) : ?>
                            <span class="vv-lanc-mini-pill is-amber">Aberto: R$ <?= number_format($sumReceitaPendenteVv, 2, ',', '.') ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                    <span class="vv-lanc-toggle-ind">
                        <span id="vvLancToggleTxt">Abrir</span>
                        <i class="bx bx-chevron-down" aria-hidden="true"></i>
                    </span>
                </div>
            </button>

            <div class="vv-lanc-body" id="vvLancBody">
                <?php if ($qtdLancVv === 0) : ?>
                    <div class="vv-lanc-empty">
                        <i class="bx bx-receipt"></i>
                        <span>Nenhum lançamento financeiro vinculado a esta venda.</span>
                        <?php if ($podeFaturarVenda) : ?>
                            <a href="#modal-faturar" data-toggle="modal" role="button" class="vv-btn-baixa" style="height:34px; padding:0 14px;">
                                <i class="bx bx-dollar-circle"></i> Faturar agora
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else : ?>
                    <div class="vv-lanc-kpis">
                        <div class="vv-lanc-kpi">
                            <small>Receita Cobrada</small>
                            <strong class="is-green">R$ <?= number_format($sumReceitaCobradaVv, 2, ',', '.') ?></strong>
                        </div>
                        <?php if ($temTaxaVv) : ?>
                            <div class="vv-lanc-kpi">
                                <small>Taxas Maquininha</small>
                                <strong class="is-amber">−R$ <?= number_format($sumTaxaMaqVv, 2, ',', '.') ?></strong>
                            </div>
                            <div class="vv-lanc-kpi">
                                <small>Líquido Real</small>
                                <strong class="is-green">R$ <?= number_format($sumLiquidoRealVv, 2, ',', '.') ?></strong>
                            </div>
                        <?php endif; ?>
                        <div class="vv-lanc-kpi">
                            <small>Recebido</small>
                            <strong class="is-green">R$ <?= number_format($sumReceitaPagaVv, 2, ',', '.') ?></strong>
                        </div>
                        <?php if ($sumReceitaPendenteVv > 0.004) : ?>
                            <div class="vv-lanc-kpi">
                                <small>Em Aberto</small>
                                <strong class="is-amber">R$ <?= number_format($sumReceitaPendenteVv, 2, ',', '.') ?></strong>
                            </div>
                        <?php endif; ?>
                        <?php if ($sumDespesaVv > 0.004) : ?>
                            <div class="vv-lanc-kpi">
                                <small>Custos / Despesas</small>
                                <strong class="is-red">R$ <?= number_format($sumDespesaVv, 2, ',', '.') ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="vv-lanc-desktop">
                        <div class="table-responsive">
                            <table class="vv-lanc-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Tipo</th>
                                        <th>Descrição</th>
                                        <th>Vencimento</th>
                                        <th>Pagamento</th>
                                        <th class="t-center">Status</th>
                                        <th class="t-right">Valor</th>
                                        <th class="t-center">Ação</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lancsVv as $l) :
                                        $isRecL = (($l->tipo ?? '') === 'receita');
                                        $isPagoL = ((int) ($l->baixado ?? 0) === 1);
                                        $vencTsL = strtotime((string) ($l->data_vencimento ?? ''));
                                        $isVencL = (! $isPagoL && $vencTsL !== false && $vencTsL < $hojeTsVv);
                                        $stClsL = $isPagoL ? 'is-pago' : ($isVencL ? 'is-vencido' : 'is-pendente');
                                        $stTxtL = $isPagoL ? 'Pago' : ($isVencL ? 'Vencido' : 'Pendente');
                                        $valExibL = (! empty($l->valor_desconto) && (float) $l->valor_desconto > 0) ? (float) $l->valor_desconto : (float) ($l->valor ?? 0);
                                        $parcL = (int) ($l->parcelas_cartao ?? 0);
                                        $txPctL = (float) ($l->taxa_maquininha_pct ?? 0);
                                        $txValL = (float) ($l->taxa_maquininha_valor ?? 0);
                                        $liqRealL = round(max(0.0, $valExibL - $txValL), 2);
                                        $hasPgtoL = ! (empty($l->data_pagamento) || $l->data_pagamento === '0000-00-00' || $l->data_pagamento === '1969-12-31');
                                    ?>
                                        <tr>
                                            <td><strong>#<?= (int) $l->idLancamentos ?></strong></td>
                                            <td><span class="vv-pill <?= $isRecL ? 'is-receita' : 'is-despesa' ?>"><?= $isRecL ? 'Receita' : 'Despesa' ?></span></td>
                                            <td><?= htmlspecialchars((string) ($l->descricao ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td>
                                                <?= $vencTsL !== false ? date('d/m/Y', $vencTsL) : '—' ?>
                                                <?php if ($isPagoL && $hasPgtoL) : ?>
                                                    <span class="vv-val-sub is-liq">Pago <?= date('d/m/Y', strtotime((string) $l->data_pagamento)) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars((string) ($l->forma_pgto ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                                                <?php if ($parcL > 0 || $txPctL > 0) : ?>
                                                    <div style="display:flex; gap:4px; flex-wrap:wrap; margin-top:2px;">
                                                        <?php if ($parcL > 0) : ?>
                                                            <span class="vv-pill is-parc"><?= $parcL ?>x</span>
                                                        <?php endif; ?>
                                                        <?php if ($txPctL > 0) : ?>
                                                            <span class="vv-pill is-taxa"><?= number_format($txPctL, 2, ',', '.') ?>%</span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="t-center"><span class="vv-pill <?= $stClsL ?>"><?= $stTxtL ?></span></td>
                                            <td class="t-right">
                                                <span class="vv-val-main <?= $isRecL ? 'is-receita' : 'is-despesa' ?>">R$ <?= number_format($valExibL, 2, ',', '.') ?></span>
                                                <?php if ($isRecL && $txValL > 0.004) : ?>
                                                    <span class="vv-val-sub is-taxa">Taxa −R$ <?= number_format($txValL, 2, ',', '.') ?></span>
                                                    <span class="vv-val-sub is-liq">Líq. R$ <?= number_format($liqRealL, 2, ',', '.') ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="t-center">
                                                <?php if (! $isPagoL && $podeBaixarLanc) : ?>
                                                    <button type="button" class="vv-btn-baixa js-vv-baixa-rapida" data-id="<?= (int) $l->idLancamentos ?>">
                                                        <i class="bx bx-check-circle"></i> Dar baixa
                                                    </button>
                                                <?php elseif ($isPagoL) : ?>
                                                    <i class="bx bx-check" style="color:#16a34a; font-size:19px;" title="Pago"></i>
                                                <?php else : ?>
                                                    <span style="color:#94a3b8;">—</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="vv-lanc-mobile">
                        <?php foreach ($lancsVv as $l) :
                            $isRecL = (($l->tipo ?? '') === 'receita');
                            $isPagoL = ((int) ($l->baixado ?? 0) === 1);
                            $vencTsL = strtotime((string) ($l->data_vencimento ?? ''));
                            $isVencL = (! $isPagoL && $vencTsL !== false && $vencTsL < $hojeTsVv);
                            $stClsL = $isPagoL ? 'is-pago' : ($isVencL ? 'is-vencido' : 'is-pendente');
                            $stTxtL = $isPagoL ? 'Pago' : ($isVencL ? 'Vencido' : 'Pendente');
                            $valExibL = (! empty($l->valor_desconto) && (float) $l->valor_desconto > 0) ? (float) $l->valor_desconto : (float) ($l->valor ?? 0);
                            $parcL = (int) ($l->parcelas_cartao ?? 0);
                            $txPctL = (float) ($l->taxa_maquininha_pct ?? 0);
                            $txValL = (float) ($l->taxa_maquininha_valor ?? 0);
                            $liqRealL = round(max(0.0, $valExibL - $txValL), 2);
                        ?>
                            <article class="vv-lanc-mcard <?= $isRecL ? 'is-receita' : 'is-despesa' ?>">
                                <div class="vv-lanc-mcard-top">
                                    <div class="vv-lanc-mcard-badges">
                                        <strong>#<?= (int) $l->idLancamentos ?></strong>
                                        <span class="vv-pill <?= $isRecL ? 'is-receita' : 'is-despesa' ?>"><?= $isRecL ? 'Receita' : 'Despesa' ?></span>
                                        <span class="vv-pill <?= $stClsL ?>"><?= $stTxtL ?></span>
                                    </div>
                                    <div style="text-align:right;">
                                        <span class="vv-val-main <?= $isRecL ? 'is-receita' : 'is-despesa' ?>">R$ <?= number_format($valExibL, 2, ',', '.') ?></span>
                                        <?php if ($isRecL && $txValL > 0.004) : ?>
                                            <span class="vv-val-sub is-taxa">Taxa −R$ <?= number_format($txValL, 2, ',', '.') ?> · <strong class="is-liq">Líq. R$ <?= number_format($liqRealL, 2, ',', '.') ?></strong></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="vv-lanc-mcard-desc"><?= htmlspecialchars((string) ($l->descricao ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="vv-lanc-mcard-foot">
                                    <span>
                                        Venc.: <?= $vencTsL !== false ? date('d/m/Y', $vencTsL) : '—' ?>
                                        &bull; <?= htmlspecialchars((string) ($l->forma_pgto ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                                        <?php if ($parcL > 0) : ?><span class="vv-pill is-parc"><?= $parcL ?>x</span><?php endif; ?>
                                        <?php if ($txPctL > 0) : ?><span class="vv-pill is-taxa"><?= number_format($txPctL, 2, ',', '.') ?>%</span><?php endif; ?>
                                    </span>
                                    <?php if (! $isPagoL && $podeBaixarLanc) : ?>
                                        <button type="button" class="vv-btn-baixa js-vv-baixa-rapida" data-id="<?= (int) $l->idLancamentos ?>">
                                            <i class="bx bx-check-circle"></i> Dar baixa
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($podeVerLanc) : ?>
                        <div class="vv-lanc-footer">
                            <a href="<?= site_url('financeiro/lancamentos?periodo=todos&cliente=' . urlencode(html_entity_decode((string) ($result->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8'))) ?>" class="vv-chip-action">
                                <i class="bx bx-link-external"></i> Ver no Financeiro
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- Documento da Venda -->
        <div class="widget-box vv-doc-card">
            <div class="widget-content" id="printOs">
                <div class="invoice-content">
                    <div class="invoice-head">
                        <table class="table">
                            <tbody>
                                <?php if ($emitente == null) : ?>
                                    <tr>
                                        <td colspan="3" class="alert">
                                            Você precisa configurar os dados do emitente.
                                            <a href="<?= base_url(); ?>index.php/mapos/emitente">Configurar</a>
                                        </td>
                                    </tr>
                                <?php else : ?>
                                    <tr>
                                        <td style="width: 25%">
                                            <img src="<?= $emitente->url_logo; ?>" style="max-height: 100px">
                                        </td>
                                        <td>
                                            <span style="font-size: 17px;"><b><?= $emitente->nome; ?></b></span><br>
                                            <span style="font-size: 12px;">
                                                <span class="icon">
                                                    <i class="fas fa-fingerprint" style="margin:5px 1px"></i>
                                                    <?= $emitente->cnpj; ?>
                                                </span><br>
                                                <span class="icon">
                                                    <i class="fas fa-map-marker-alt" style="margin:4px 3px"></i>
                                                    <?= $emitente->rua . ', nº:' . $emitente->numero . ', ' . $emitente->bairro . ' - ' . $emitente->cidade . ' - ' . $emitente->uf; ?>
                                                </span><br>
                                                <span class="icon">
                                                    <i class="fas fa-comments" style="margin:5px 1px"></i>
                                                    E-mail: <?= $emitente->email . ' - Fone: ' . $emitente->telefone; ?>
                                                </span><br>
                                                <span class="icon">
                                                    <i class="fas fa-user-check"></i>
                                                    Vendedor: <?= $result->nome; ?>
                                                </span>
                                            </span>
                                        </td>
                                        <td style="width: 18%; text-align: center">
                                            <b>#Venda: </b><span><b><?= (int) $result->idVendas; ?></b></span><br>
                                            <br><span>Emissão: <?= date('d/m/Y'); ?></span>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <table class="table">
                            <tbody>
                                <tr>
                                    <td style="width: 50%; padding-left: 0">
                                        <ul>
                                            <li>
                                                <h5><b>CLIENTE</b></h5>
                                                <span><?= $result->nomeCliente; ?></span><br>
                                                <span><?= $result->rua . ', ' . $result->numero . ', ' . $result->bairro; ?></span><br>
                                                <span><?= $result->cidade . ' - ' . $result->estado . ' - CEP: ' . $result->cep; ?></span><br>
                                                <span>Email: <?= $result->emailCliente; ?></span><br>
                                                <?php if ($result->contato) : ?>
                                                    <span>Contato: <?= $result->contato; ?></span><br>
                                                <?php endif; ?>
                                                <span>Celular: <?= $result->celular; ?></span>
                                            </li>
                                        </ul>
                                    </td>
                                    <td style="width: 40%; padding-left: 0">
                                        <ul>
                                            <li>
                                                <h5><b>VENDEDOR</b></h5>
                                                <span><?= $result->nome; ?></span><br>
                                                <span>Telefone: <?= $result->telefone_usuario; ?></span><br>
                                                <span>Email: <?= $result->email_usuario; ?></span>
                                            </li>
                                        </ul>
                                    </td>
                                    <?php if ($qrCode) : ?>
                                        <td style="width: 15%; padding: 0; text-align: center;">
                                            <img style="margin: 12px 0 0 0;" src="<?= base_url(); ?>assets/img/logo_pix.png" width="64px" alt="QR Code de Pagamento"><br>
                                            <img style="margin: 5px 0 0 0;" width="94px" src="<?= $qrCode; ?>" alt="QR Code de Pagamento"><br>
                                            <span style="margin: 0; font-size: 80%; text-align: center;">Chave PIX: <?= $chaveFormatada; ?></span>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            </tbody>
                        </table>
                        <div style="margin-top: 0; padding-top: 0">
                            <table class="table table-condensed">
                                <tbody>
                                    <?php if ($result->dataVenda != null) : ?>
                                        <tr>
                                            <td><b>Status Venda: </b><?= $result->status; ?></td>
                                            <td><b>Data da Venda: </b><?= date('d/m/Y', strtotime($result->dataVenda)); ?></td>
                                            <td><?php if ($result->garantia) : ?><b>Garantia: </b><?= $result->garantia . ' dia(s)'; ?><?php endif; ?></td>
                                            <td><?php if (in_array($result->status, ['Finalizado', 'Faturado', 'Orçamento', 'Aberto', 'Em Andamento', 'Aguardando Peças'])) : ?><b>Venc. da Garantia: </b><?= dateInterval($result->dataVenda, $result->garantia); ?><?php endif; ?></td>
                                        </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td colspan="4"><b>Observações: </b><?= htmlspecialchars_decode((string) $result->observacoes_cliente); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div style="margin-top: 0; padding-top: 0">
                            <?php if ($produtos != null) : ?>
                                <?php $temDescVendaView = item_desconto_total($produtos) > 0; ?>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-condensed" id="tblProdutos">
                                        <thead>
                                            <tr>
                                                <th style="font-size: 15px">Cód. de barra</th>
                                                <th style="font-size: 15px">Produto</th>
                                                <th style="font-size: 15px">Quantidade</th>
                                                <th style="font-size: 15px">Preço unit.</th>
                                                <?php if ($temDescVendaView) : ?><th style="font-size: 15px">Desconto</th><?php endif; ?>
                                                <th style="font-size: 15px">Sub-total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($produtos as $p) : ?>
                                                <?php
                                                $subItem = item_valor_liquido($p);
                                                $descTxt = item_desconto_texto($p);
                                                $totalProdutos += $subItem;
                                                ?>
                                                <tr>
                                                    <td><?= $p->codDeBarra; ?></td>
                                                    <td><?= $p->descricao; ?></td>
                                                    <td><?= $p->quantidade; ?></td>
                                                    <td>R$ <?= number_format((float) ($p->preco ?: $p->precoVenda), 2, ',', '.'); ?></td>
                                                    <?php if ($temDescVendaView) : ?>
                                                        <td><?= $descTxt !== '' ? htmlspecialchars($descTxt, ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                                                    <?php endif; ?>
                                                    <td>R$ <?= number_format($subItem, 2, ',', '.'); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                            <tr>
                                                <td colspan="<?= $temDescVendaView ? 5 : 4; ?>" style="text-align: right"><strong>Total:</strong></td>
                                                <td><strong>R$ <?= number_format($totalProdutos, 2, ',', '.'); ?></strong></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <hr>
                                <h4 style="text-align: right">Total: R$ <?= number_format($totalProdutos, 2, ',', '.'); ?></h4>
                                <?php if ($result->valor_desconto != 0 && $result->desconto != 0) : ?>
                                    <h4 style="text-align: right">Desconto: R$ <?= number_format($result->valor_desconto - $totalProdutos, 2, ',', '.'); ?></h4>
                                    <h4 style="text-align: right">Total Com Desconto: R$ <?= number_format($result->valor_desconto, 2, ',', '.'); ?></h4>
                                <?php endif; ?>
                                <?php if ($temTaxaVv) : ?>
                                    <h5 style="text-align: right; color:#b45309; margin:4px 0;">Taxa da Maquininha: −R$ <?= number_format($sumTaxaMaqVv, 2, ',', '.'); ?></h5>
                                    <h4 style="text-align: right; color:#15803d; margin:4px 0;">Líquido Recebido: R$ <?= number_format($sumLiquidoRealVv, 2, ',', '.'); ?></h4>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php $this->load->view('vendas/partials/itens_cancelados', ['itens_cancelados' => $itens_cancelados ?? [], 'modo' => 'tela']); ?>
                            <?php $this->load->view('vendedores/partials/comissao_movimento_box', [
                                'modo' => 'view',
                                'origem' => 'venda',
                                'doc' => $result ?? null,
                                'resumo_comissao' => $resumo_comissao ?? [],
                                'permitir_ajuste_comissao' => false,
                                'abater_lucro_comissao' => ! isset($abater_lucro_comissao) || ! empty($abater_lucro_comissao),
                            ]); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($podeFaturarVenda) :
    $fatVis = [
        'tipo' => 'venda',
        'id' => (int) $result->idVendas,
        'id_field' => 'vendas_id',
        'titulo' => 'Faturar Venda Nº ' . (int) $result->idVendas,
        'descricao' => 'Venda Nº ' . (int) $result->idVendas,
        'cliente' => html_entity_decode((string) ($result->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8'),
        'clientes_id' => (int) $result->clientes_id,
        'total' => $totalBrutoFatVv > 0 ? $totalBrutoFatVv : $totalProdutos,
        'tipo_desconto' => $result->tipo_desconto,
        'desconto' => $result->desconto,
        'url_faturar' => site_url('vendas/faturar'),
        'url_dados' => site_url('vendas/dadosFaturamento/' . (int) $result->idVendas),
    ];
    $this->load->view('faturamento/modal_faturar', ['fat' => $fatVis]);
endif; ?>

<?php $this->load->view('faturamento/modal_cancelar_pago'); ?>
<?= $modalGerarPagamento ?>
<?php $this->load->view('vendas/partials/modal_whatsapp_pedido'); ?>

<!-- Modal PIX -->
<div id="modal-pix" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">x</button>
        <h3 id="myModalLabel">Pagamento via PIX</h3>
    </div>
    <div class="modal-body">
        <div id="div-pix" style="text-align: center">
            <img src="<?= base_url(); ?>assets/img/logo_pix.png" alt="Logo PIX" /><br>
            <img id="qrCodeImage" style="max-width:260px; width:65%;" src="<?= $qrCode ?>" alt="QR Code de Pagamento" /><br>
            <span>Chave PIX: <?= $chaveFormatada ?></span><br>
            <?php if ($totalProdutos != 0) : ?>
                <strong>Valor Total: R$ <?= number_format($result->valor_desconto != 0 ? $result->valor_desconto : $totalProdutos, 2, ',', '.') ?></strong>
            <?php endif; ?>
        </div>
    </div>
    <div class="modal-footer">
        <?php if (! empty($zapnumber)) : ?>
            <button id="pixWhatsApp" class="btn btn-success" data-dismiss="modal" aria-hidden="true" style="color: #FFF"><i class="bx bxl-whatsapp"></i> WhatsApp</button>
        <?php endif; ?>
        <button class="btn btn-primary" id="copyButton" style="margin:5px; color: #FFF"><i class="fas fa-copy"></i> Copia e Cola</button>
        <button class="btn btn-danger" data-dismiss="modal" aria-hidden="true" style="color: #FFF">Fechar</button>
    </div>
</div>

<script type="text/javascript">
    var maposPixPayloadVenda = <?= json_encode((string) ($pixCopiaECola ?? '')); ?>;
    var vvVendaId = <?= (int) $result->idVendas ?>;
    var vvCsrfName = <?= json_encode($this->security->get_csrf_token_name()) ?>;
    var vvCsrfHash = <?= json_encode($this->security->get_csrf_hash()) ?>;

    function copiarPixVendaParaClipboard(texto) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(texto);
        }
        return new Promise(function(resolve, reject) {
            try {
                var ta = document.createElement('textarea');
                ta.value = texto;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.focus();
                ta.select();
                var ok = document.execCommand('copy');
                document.body.removeChild(ta);
                ok ? resolve() : reject(new Error('execCommand false'));
            } catch (e) {
                reject(e);
            }
        });
    }

    $('#copyButton').on('click', function() {
        if (maposPixPayloadVenda) {
            copiarPixVendaParaClipboard(maposPixPayloadVenda).then(function() {
                $('#modal-pix').modal('hide');
                Swal.fire({ icon: 'success', title: 'Sucesso!', text: 'Código PIX copiado com sucesso!', timer: 2200, showConfirmButton: false });
            }).catch(function() {
                Swal.fire({ icon: 'error', title: 'Atenção', text: 'Erro ao copiar código PIX.' });
            });
        } else {
            Swal.fire({ icon: 'error', title: 'Atenção', text: 'Código PIX indisponível para esta venda.' });
        }
    });

    $('#pixWhatsApp').on('click', function() {
        if (maposPixPayloadVenda) {
            var whatsappLink = 'https://api.whatsapp.com/send?phone=55' + <?= json_encode((string) ($zapnumber ?? '')); ?> + '&text=' + encodeURIComponent(maposPixPayloadVenda);
            window.open(whatsappLink, '_blank');
        } else {
            Swal.fire({ icon: 'error', title: 'Atenção', text: 'Código PIX indisponível para esta venda.' });
        }
    });

    (function($) {
        var $lancPanel = $('#vvLancPanel');
        var $btnToggleTop = $('#vvBtnToggleLanc');
        var $btnToggleHead = $('#vvLancHeadToggle');
        var $toggleTxt = $('#vvLancToggleTxt');

        function setLancOpen(open) {
            $lancPanel.toggleClass('is-open', open);
            $btnToggleTop.attr('aria-expanded', open ? 'true' : 'false');
            $btnToggleHead.attr('aria-expanded', open ? 'true' : 'false');
            $toggleTxt.text(open ? 'Recolher' : 'Abrir');
        }

        $btnToggleTop.on('click', function() {
            var next = !$lancPanel.hasClass('is-open');
            setLancOpen(next);
            if (next && $lancPanel[0] && $lancPanel[0].scrollIntoView) {
                $lancPanel[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });

        $btnToggleHead.on('click', function() {
            setLancOpen(!$lancPanel.hasClass('is-open'));
        });

        // Menus flutuantes (Status e Imprimir) anexados ao body
        var $statusMenu = $('#vvStatusMenu');
        var $printMenu = $('#vvPrintMenu');
        if ($statusMenu.length) $statusMenu.appendTo(document.body);
        if ($printMenu.length) $printMenu.appendTo(document.body);

        function closeAllMenus() {
            $statusMenu.removeClass('is-open');
            $printMenu.removeClass('is-open');
            $('#vvStatusTrigger, #vvPrintTrigger').attr('aria-expanded', 'false');
        }

        function openMenu($trigger, $menu) {
            var isOpen = $menu.hasClass('is-open');
            closeAllMenus();
            if (isOpen) return;
            var rect = $trigger[0].getBoundingClientRect();
            $menu.addClass('is-open');
            var mw = $menu.outerWidth() || 190;
            var mh = $menu.outerHeight() || 160;
            var left = Math.min(Math.max(8, rect.left), window.innerWidth - mw - 8);
            var top = rect.bottom + 6;
            if (top + mh > window.innerHeight - 8 && rect.top - mh - 6 > 8) {
                top = rect.top - mh - 6;
            }
            $menu.css({ left: left + 'px', top: top + 'px' });
            $trigger.attr('aria-expanded', 'true');
        }

        $('#vvStatusTrigger').on('click', function(e) {
            if (this.disabled) return;
            e.stopPropagation();
            openMenu($(this), $statusMenu);
        });

        $('#vvPrintTrigger').on('click', function(e) {
            e.stopPropagation();
            openMenu($(this), $printMenu);
        });

        $(document).on('click', closeAllMenus);
        $(window).on('scroll resize', closeAllMenus);

        function enviarStatusVenda(novoStatus, extras) {
            var payload = {
                id: vvVendaId,
                status: novoStatus,
                origem: 'visualizar'
            };
            payload[vvCsrfName] = vvCsrfHash;
            if (extras && extras.destino) {
                payload.cancelamento_destino = extras.destino;
                payload.cancelamento_abater_debitos = extras.abater_debitos ? '1' : '0';
            }
            $.ajax({
                url: <?= json_encode(site_url('vendas/atualizar_status')) ?>,
                type: 'POST',
                data: payload,
                dataType: 'json',
                success: function(data) {
                    if (data && data.abrir_faturar && $('#modal-faturar').length) {
                        $('#modal-faturar').modal('show');
                    } else if (data && data.redirect) {
                        window.location.href = data.redirect;
                    } else if (data && data.precisa_decisao && window.MaposCancelarPagoModal) {
                        window.MaposCancelarPagoModal.verificarEAbrir({
                            urlDados: <?= json_encode(site_url('vendas/dadosCancelamento/')) ?> + vvVendaId,
                            docLabel: 'Venda Nº ' + vvVendaId,
                            onSimples: function() { enviarStatusVenda('Cancelado', { destino: 'devolucao', abater_debitos: 0 }); },
                            onConfirmar: function(decisao) { enviarStatusVenda('Cancelado', decisao); }
                        });
                    } else if (data && data.result === true) {
                        location.reload();
                    } else {
                        Swal.fire('Erro!', (data && data.message) || 'Ocorreu um erro ao atualizar o status.', 'error');
                    }
                },
                error: function() {
                    Swal.fire('Erro!', 'Erro de comunicação com o servidor.', 'error');
                }
            });
        }

        function acionarAlteracaoStatus(novoStatus) {
            closeAllMenus();
            if (String(novoStatus).toLowerCase() === 'cancelado' && window.MaposCancelarPagoModal) {
                window.MaposCancelarPagoModal.verificarEAbrir({
                    urlDados: <?= json_encode(site_url('vendas/dadosCancelamento/')) ?> + vvVendaId,
                    docLabel: 'Venda Nº ' + vvVendaId,
                    onSimples: function() {
                        Swal.fire({
                            title: 'Cancelar Venda?',
                            text: 'Os produtos serão devolvidos ao estoque e os lançamentos vinculados serão tratados.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#dc2626',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Sim, cancelar',
                            cancelButtonText: 'Voltar'
                        }).then(function(r) {
                            if (r.isConfirmed || r.value) {
                                enviarStatusVenda('Cancelado');
                            }
                        });
                    },
                    onConfirmar: function(decisao) {
                        enviarStatusVenda('Cancelado', decisao);
                    }
                });
                return;
            }
            if (String(novoStatus).toLowerCase() === 'faturado' && $('#modal-faturar').length) {
                $('#modal-faturar').modal('show');
                return;
            }
            Swal.fire({
                title: 'Alterar Status?',
                text: 'Deseja alterar o status desta venda para ' + novoStatus + '?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#2563eb',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Sim, alterar',
                cancelButtonText: 'Voltar'
            }).then(function(r) {
                if (r.isConfirmed || r.value) {
                    enviarStatusVenda(novoStatus);
                }
            });
        }

        $(document).on('click', '.vv-status-opt', function() {
            if (this.disabled || $(this).hasClass('is-disabled-action')) return;
            var novo = $(this).data('status');
            acionarAlteracaoStatus(novo);
        });

        $('#vvBtnCancelarVenda').on('click', function() {
            if (this.disabled || $(this).hasClass('is-disabled-action')) return;
            acionarAlteracaoStatus('Cancelado');
        });

        // Baixa rápida de lançamento pendente dentro da visualização da venda
        $(document).on('click', '.js-vv-baixa-rapida', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var idLanc = parseInt($btn.data('id'), 10) || 0;
            if (!idLanc || $btn.data('busy')) return;
            $btn.data('busy', true).prop('disabled', true);
            var payload = { id: idLanc };
            payload[vvCsrfName] = vvCsrfHash;
            $.ajax({
                url: <?= json_encode(site_url('financeiro/darBaixaRapida')) ?>,
                type: 'POST',
                data: payload,
                dataType: 'json',
                success: function(res) {
                    if (res && res.result === true) {
                        location.reload();
                    } else {
                        $btn.data('busy', false).prop('disabled', false);
                        Swal.fire('Atenção', (res && res.message) || 'Não foi possível dar baixa.', 'warning');
                    }
                },
                error: function() {
                    $btn.data('busy', false).prop('disabled', false);
                    Swal.fire('Erro!', 'Erro de comunicação ao dar baixa.', 'error');
                }
            });
        });

        // Se chegou com ?faturar=1 e o modal existir, abre automaticamente
        if (window.location.search.indexOf('faturar=1') !== -1 && $('#modal-faturar').length) {
            setTimeout(function() {
                $('#modal-faturar').modal('show');
            }, 120);
        }
    })(jQuery);
</script>
<?php $this->load->view('componentes/modal_copiar_documento', ['tipo' => 'venda']); ?>
