<?php
$kpis = $cp_kpis ?? [];
$cats = $cp_categorias ?? [];
$centros = $cp_centros ?? [];
$forns = $cp_fornecedores ?? [];
$contas = $cp_contas ?? [];
$podeAdd = ! empty($cp_pode_add);
$podeEdit = ! empty($cp_pode_edit);
$podeDel = ! empty($cp_pode_del);
$tabIni = in_array($cp_tab_inicial ?? 'titulos', ['titulos', 'recorrencias', 'categorias'], true)
    ? (string) $cp_tab_inicial
    : 'titulos';
$fmt = static function ($v): string {
    return 'R$ ' . number_format((float) $v, 2, ',', '.');
};
?>
<link rel="stylesheet" href="<?= base_url('assets/css/contas-pagar.css?v=' . (@filemtime(FCPATH . 'assets/css/contas-pagar.css') ?: '1')); ?>" />

<div class="cp-shell" id="cpRoot">
    <div class="cp-header">
        <div class="cp-title-group">
            <span class="cp-title-icon"><i class="bx bx-money-withdraw"></i></span>
            <div>
                <h3>Contas a Pagar</h3>
                <div class="cp-sub">Títulos, boletos, fornecedores, despesas fixas e baixas parciais.</div>
            </div>
        </div>
        <div class="cp-header-actions">
            <?php if ($podeAdd) : ?>
                <button type="button" class="button btn btn-inverse" id="cpBtnGerarRec">
                    <span class="button__icon"><i class="bx bx-refresh"></i></span>
                    <span class="button__text2">Gerar Fixas</span>
                </button>
                <button type="button" class="button btn btn-success" id="cpBtnNovoTitulo">
                    <span class="button__icon"><i class="bx bx-plus"></i></span>
                    <span class="button__text2">Nova Conta</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="cp-tabs" id="cpTabsBar" role="tablist">
        <button type="button" class="cp-tab-btn <?= $tabIni === 'titulos' ? 'is-active' : '' ?>" data-cp-tab="titulos">
            <i class="bx bx-receipt"></i> Títulos a Pagar
        </button>
        <button type="button" class="cp-tab-btn <?= $tabIni === 'recorrencias' ? 'is-active' : '' ?>" data-cp-tab="recorrencias">
            <i class="bx bx-repeat"></i> Despesas Fixas
        </button>
        <button type="button" class="cp-tab-btn <?= $tabIni === 'categorias' ? 'is-active' : '' ?>" data-cp-tab="categorias">
            <i class="bx bx-sitemap"></i> Plano de Contas
        </button>
    </div>

    <!-- KPIs -->
    <div class="cp-kpi-grid">
        <button type="button" class="cp-kpi-card is-danger" data-cp-kpi="vencidas">
            <span class="cp-kpi-label">Vencidas</span>
            <strong class="cp-kpi-val" id="cpKpiVencVal"><?= $fmt($kpis['vencidas_valor'] ?? 0) ?></strong>
            <span class="cp-kpi-sub" id="cpKpiVencQtd"><?= (int) ($kpis['vencidas_qtd'] ?? 0) ?> título(s)</span>
        </button>
        <button type="button" class="cp-kpi-card is-warn" data-cp-kpi="hoje">
            <span class="cp-kpi-label">Vence Hoje</span>
            <strong class="cp-kpi-val" id="cpKpiHojeVal"><?= $fmt($kpis['hoje_valor'] ?? 0) ?></strong>
            <span class="cp-kpi-sub" id="cpKpiHojeQtd"><?= (int) ($kpis['hoje_qtd'] ?? 0) ?> título(s)</span>
        </button>
        <button type="button" class="cp-kpi-card is-info" data-cp-kpi="prox7">
            <span class="cp-kpi-label">Próximos 7 dias</span>
            <strong class="cp-kpi-val" id="cpKpiProx7Val"><?= $fmt($kpis['prox7_valor'] ?? 0) ?></strong>
            <span class="cp-kpi-sub" id="cpKpiProx7Qtd"><?= (int) ($kpis['prox7_qtd'] ?? 0) ?> título(s)</span>
        </button>
        <button type="button" class="cp-kpi-card is-slate" data-cp-kpi="abertos">
            <span class="cp-kpi-label">Total em Aberto</span>
            <strong class="cp-kpi-val" id="cpKpiAbertoVal"><?= $fmt($kpis['aberto_valor'] ?? 0) ?></strong>
            <span class="cp-kpi-sub" id="cpKpiAbertoQtd"><?= (int) ($kpis['aberto_qtd'] ?? 0) ?> título(s)</span>
        </button>
        <button type="button" class="cp-kpi-card is-ok" data-cp-kpi="pagos">
            <span class="cp-kpi-label">Pago no Mês</span>
            <strong class="cp-kpi-val" id="cpKpiPagoVal"><?= $fmt($kpis['pago_mes_valor'] ?? 0) ?></strong>
            <span class="cp-kpi-sub" id="cpKpiPagoQtd"><?= (int) ($kpis['pago_mes_qtd'] ?? 0) ?> quitado(s)</span>
        </button>
    </div>

    <!-- ABA 1: Títulos a Pagar -->
    <div class="cp-pane <?= $tabIni === 'titulos' ? 'is-active' : '' ?>" data-cp-pane="titulos">
        <div class="cp-card">
            <div class="cp-filters-grid">
                <div class="cp-field cp-filter-search">
                    <label for="cpFilBusca">Buscar</label>
                    <input type="text" id="cpFilBusca" placeholder="Descrição, fornecedor ou documento..." />
                </div>
                <div class="cp-field">
                    <label for="cpFilStatus">Situação</label>
                    <select id="cpFilStatus">
                        <option value="abertos">Em aberto</option>
                        <option value="vencidas">Vencidas</option>
                        <option value="hoje">Vence hoje</option>
                        <option value="prox7">Próximos 7 dias</option>
                        <option value="parcial">Pago parcial</option>
                        <option value="pagos">Pagos</option>
                        <option value="todos">Todos</option>
                    </select>
                </div>
                <div class="cp-field">
                    <label for="cpFilCategoria">Categoria</label>
                    <select id="cpFilCategoria">
                        <option value="">Todas</option>
                    </select>
                </div>
                <div class="cp-field">
                    <label for="cpFilCentro">Centro de Custo</label>
                    <select id="cpFilCentro">
                        <option value="">Todos</option>
                    </select>
                </div>
                <div class="cp-field">
                    <label for="cpFilFornecedor">Fornecedor</label>
                    <select id="cpFilFornecedor">
                        <option value="">Todos</option>
                    </select>
                </div>
                <button type="button" class="button btn btn-primary" id="cpBtnFiltrar">
                    <span class="button__icon"><i class="bx bx-search"></i></span>
                    <span class="button__text2">Filtrar</span>
                </button>
            </div>
        </div>

        <?php if ($podeEdit) : ?>
            <div class="cp-batch-bar" id="cpBatchBar">
                <span id="cpBatchText">0 selecionados</span>
                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <input type="date" id="cpBatchData" value="<?= date('Y-m-d') ?>" style="height:32px;margin:0;border-radius:7px;" />
                    <select id="cpBatchForma" style="height:34px;margin:0;border-radius:8px;">
                        <option value="PIX">PIX</option>
                        <option value="Transferência">Transferência</option>
                        <option value="Boleto">Boleto</option>
                        <option value="Dinheiro">Dinheiro</option>
                        <option value="Cartão Débito">Cartão Débito</option>
                        <option value="Cartão Crédito">Cartão Crédito</option>
                    </select>
                    <select id="cpBatchContaId" style="height:34px;margin:0;border-radius:8px;">
                        <option value="">Carteira opcional</option>
                        <?php foreach ($contas as $ctOpt) : ?>
                            <option value="<?= (int) $ctOpt['id'] ?>"><?= htmlspecialchars((string) $ctOpt['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="button btn btn-success" id="cpBtnPagarLote">
                        <span class="button__icon"><i class="bx bx-check-double"></i></span>
                        <span class="button__text2">Quitar Selecionados</span>
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <div class="cp-card">
            <div class="cp-table-wrap">
                <table class="cp-table">
                    <thead>
                        <tr>
                            <?php if ($podeEdit) : ?><th style="width:32px;"><input type="checkbox" id="cpCheckAll" /></th><?php endif; ?>
                            <th>Descrição e Fornecedor</th>
                            <th>Categoria</th>
                            <th>Vencimento</th>
                            <th>Situação</th>
                            <th style="text-align:right;">Saldo / Valor</th>
                            <th style="text-align:right;">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="cpTableBody"></tbody>
                </table>
            </div>
            <div class="cp-cards-grid" id="cpCardsBody"></div>
            <div id="cpEmptyState" class="cp-empty" style="display:none;">Nenhuma conta a pagar encontrada para este filtro.</div>
            <div class="cp-pagination" id="cpPagination" style="margin-top:12px;"></div>
        </div>
    </div>

    <!-- ABA 2: Despesas Fixas Recorrentes -->
    <div class="cp-pane <?= $tabIni === 'recorrencias' ? 'is-active' : '' ?>" data-cp-pane="recorrencias">
        <div class="cp-card">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
                <div>
                    <h4 style="margin:0;font-size:15px;font-weight:800;">Despesas Fixas Mensais e Anuais</h4>
                    <div class="cp-sub">Aluguel, internet, contador, energia e outros custos gerados automaticamente sem duplicar.</div>
                </div>
                <?php if ($podeAdd) : ?>
                    <button type="button" class="button btn btn-success" id="cpBtnNovaRec">
                        <span class="button__icon"><i class="bx bx-plus"></i></span>
                        <span class="button__text2">Nova Despesa Fixa</span>
                    </button>
                <?php endif; ?>
            </div>
            <div class="cp-simple-list" id="cpRecList"></div>
        </div>
    </div>

    <!-- ABA 3: Plano de Contas & Centros de Custo -->
    <div class="cp-pane <?= $tabIni === 'categorias' ? 'is-active' : '' ?>" data-cp-pane="categorias">
        <div class="cp-dual-grid">
            <div class="cp-card">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;">
                    <h4 style="margin:0;font-size:15px;font-weight:800;">Categorias de Despesa</h4>
                    <?php if ($podeAdd || $podeEdit) : ?>
                        <button type="button" class="button btn btn-primary" id="cpBtnNovaCat">
                            <span class="button__icon"><i class="bx bx-plus"></i></span>
                            <span class="button__text2">Nova Categoria</span>
                        </button>
                    <?php endif; ?>
                </div>
                <div class="cp-simple-list" id="cpCatList"></div>
            </div>
            <div class="cp-card">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;">
                    <h4 style="margin:0;font-size:15px;font-weight:800;">Centros de Custo</h4>
                    <?php if ($podeAdd || $podeEdit) : ?>
                        <button type="button" class="button btn btn-primary" id="cpBtnNovoCentro">
                            <span class="button__icon"><i class="bx bx-plus"></i></span>
                            <span class="button__text2">Novo Centro</span>
                        </button>
                    <?php endif; ?>
                </div>
                <div class="cp-simple-list" id="cpCentroList"></div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Nova / Editar Conta a Pagar (Zero-Scroll Card-Based) -->
<div id="cpModalTitulo" class="modal hide fade cp-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">×</button>
        <h4><i class="bx bx-receipt"></i> <span id="cpModalTituloLabel">Nova Conta a Pagar</span></h4>
    </div>
    <div class="modal-body">
        <div class="cp-modal-tabs" id="cpTitModalTabs" role="tablist">
            <button type="button" class="cp-mtab-btn is-active" data-cp-mtab="dados">
                <i class="bx bx-file"></i> Dados da Conta
            </button>
            <button type="button" class="cp-mtab-btn" data-cp-mtab="detalhes">
                <i class="bx bx-slider-alt"></i> Parcelas, PIX e Anexo
            </button>
        </div>

        <form id="cpFormTitulo" enctype="multipart/form-data" onsubmit="return false;">
            <input type="hidden" id="cpTitId" name="id" value="" />

            <div class="cp-mtab-pane is-active" data-cp-mpane="dados">
                <div class="cp-mcard-section">
                    <div class="cp-boleto-box">
                        <input type="text" id="cpTitBarcode" name="codigo_barras" placeholder="Cole a linha digitável do boleto ou guia..." />
                        <button type="button" class="button btn btn-info cp-btn-read" id="cpBtnLerBoleto">
                            <span class="button__icon"><i class="bx bx-barcode"></i></span>
                            <span class="button__text2">Ler Boleto</span>
                        </button>
                    </div>
                    <div class="cp-boleto-info" id="cpBoletoInfo" style="display:none;"></div>
                    <div class="cp-form-grid">
                        <div class="cp-field cp-full-row">
                            <label for="cpTitDesc">Descrição *</label>
                            <input type="text" id="cpTitDesc" name="descricao" required placeholder="Ex.: Aluguel da loja, Compra de peças, Energia elétrica" />
                        </div>
                        <div class="cp-field">
                            <label for="cpTitValor">Valor *</label>
                            <input type="text" id="cpTitValor" name="valor" class="money" data-money-input="1" inputmode="numeric" placeholder="0,00" required />
                        </div>
                        <div class="cp-field">
                            <label for="cpTitVenc">Vencimento *</label>
                            <input type="date" id="cpTitVenc" name="data_vencimento" value="<?= date('Y-m-d') ?>" required />
                        </div>
                    </div>
                </div>

                <div class="cp-mcard-section">
                    <div class="cp-form-grid">
                        <div class="cp-field">
                            <label for="cpTitFornSel">Fornecedor Cadastrado</label>
                            <select id="cpTitFornSel" name="fornecedor_id">
                                <option value="">Selecionar ou digitar ao lado</option>
                            </select>
                        </div>
                        <div class="cp-field">
                            <label for="cpTitFornNome">Nome do Fornecedor</label>
                            <input type="text" id="cpTitFornNome" name="fornecedor_nome" placeholder="Nome exibido no título" />
                        </div>
                        <div class="cp-field">
                            <label for="cpTitCat">Categoria</label>
                            <select id="cpTitCat" name="categoria_id"></select>
                        </div>
                        <div class="cp-field">
                            <label for="cpTitCentro">Centro de Custo</label>
                            <select id="cpTitCentro" name="centro_custo_id"></select>
                        </div>
                    </div>
                </div>

                <div class="cp-mcard-section" id="cpJaPagoWrap">
                    <label class="cp-switch-card" for="cpTitJaPago">
                        <input type="checkbox" id="cpTitJaPago" name="ja_pago" value="1" class="cp-switch-input" />
                        <span class="cp-switch-track" aria-hidden="true"><span class="cp-switch-thumb"></span></span>
                        <span class="cp-switch-copy">
                            <strong>Marcar como já pago agora</strong>
                            <small>Registra a baixa imediata com a data de vencimento</small>
                        </span>
                    </label>
                </div>
            </div>

            <div class="cp-mtab-pane" data-cp-mpane="detalhes">
                <div class="cp-mcard-section" id="cpParcelasRow">
                    <div class="cp-form-grid-3">
                        <div class="cp-field">
                            <label for="cpTitParcelas">Parcelas</label>
                            <input type="number" id="cpTitParcelas" name="parcelas" min="1" max="36" value="1" />
                        </div>
                        <div class="cp-field">
                            <label for="cpTitModoParc">Valor nas Parcelas</label>
                            <select id="cpTitModoParc" name="modo_parcelas">
                                <option value="dividir">Dividir total</option>
                                <option value="repetir">Repetir valor</option>
                            </select>
                        </div>
                        <div class="cp-field">
                            <label for="cpTitForma">Forma de Pagamento</label>
                            <select id="cpTitForma" name="forma_pgto">
                                <option value="Boleto">Boleto</option>
                                <option value="PIX">PIX</option>
                                <option value="Transferência">Transferência</option>
                                <option value="Dinheiro">Dinheiro</option>
                                <option value="Cartão Crédito">Cartão Crédito</option>
                                <option value="Cartão Débito">Cartão Débito</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="cp-mcard-section">
                    <div class="cp-form-grid">
                        <div class="cp-field">
                            <label for="cpTitDoc">Nº Documento / Nota</label>
                            <input type="text" id="cpTitDoc" name="numero_documento" placeholder="Ex.: NF 1045" />
                        </div>
                        <div class="cp-field">
                            <label for="cpTitPix">Chave PIX</label>
                            <input type="text" id="cpTitPix" name="chave_pix" placeholder="CNPJ, e-mail, celular ou aleatória" />
                        </div>
                        <div class="cp-field cp-full-row">
                            <label>Anexo de Boleto ou Nota Fiscal</label>
                            <div class="cp-file-drop" data-file-drop="cpTitAnexo">
                                <input type="file" id="cpTitAnexo" name="anexo" class="cp-file-input" accept=".pdf,.jpg,.jpeg,.png,.webp" capture="environment" />
                                <label for="cpTitAnexo" class="cp-file-trigger">
                                    <span class="cp-file-icon"><i class="bx bx-cloud-upload"></i></span>
                                    <span class="cp-file-meta">
                                        <strong class="cp-file-name">Selecionar PDF ou imagem</strong>
                                        <small>Formatos PDF, JPG, PNG ou WEBP</small>
                                    </span>
                                </label>
                                <button type="button" class="cp-file-clear" data-clear-file="cpTitAnexo" title="Remover arquivo" style="display:none;"><i class="bx bx-x"></i></button>
                            </div>
                        </div>
                        <div class="cp-field cp-full-row">
                            <label for="cpTitObs">Observações</label>
                            <textarea id="cpTitObs" name="observacoes" rows="2" placeholder="Anotações internas..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn cp-btn-neutral" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Cancelar</span>
        </button>
        <button type="button" class="button btn btn-success" id="cpBtnSalvarTitulo">
            <span class="button__icon"><i class="bx bx-check"></i></span>
            <span class="button__text2">Salvar Conta</span>
        </button>
    </div>
</div>

<!-- MODAL: Baixa / Pagamento Parcial / Histórico -->
<div id="cpModalPagar" class="modal hide fade cp-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">×</button>
        <h4><i class="bx bx-wallet"></i> Registrar Pagamento</h4>
    </div>
    <div class="modal-body">
        <div id="cpPayTitleInfo" style="font-weight:800;font-size:15px;margin-bottom:8px;"></div>
        <div class="cp-pay-summary">
            <div><span>Valor Original</span><strong id="cpPaySumOrig">R$ 0,00</strong></div>
            <div><span>Já Pago</span><strong id="cpPaySumPago">R$ 0,00</strong></div>
            <div><span>Saldo Restante</span><strong id="cpPaySumSaldo">R$ 0,00</strong></div>
        </div>

        <form id="cpFormPagar" enctype="multipart/form-data" onsubmit="return false;">
            <input type="hidden" id="cpPayId" name="lancamento_id" value="" />
            <div class="cp-form-grid">
                <div class="cp-field">
                    <label for="cpPayData">Data do Pagamento *</label>
                    <input type="date" id="cpPayData" name="data_pagamento" value="<?= date('Y-m-d') ?>" required />
                </div>
                <div class="cp-field">
                    <label for="cpPayForma">Forma de Pagamento</label>
                    <select id="cpPayForma" name="forma_pgto">
                        <option value="PIX">PIX</option>
                        <option value="Boleto">Boleto</option>
                        <option value="Transferência">Transferência</option>
                        <option value="Dinheiro">Dinheiro</option>
                        <option value="Cartão Débito">Cartão Débito</option>
                        <option value="Cartão Crédito">Cartão Crédito</option>
                    </select>
                </div>
                <div class="cp-field">
                    <label for="cpPayPrincipal">Valor Principal *</label>
                    <input type="text" id="cpPayPrincipal" name="valor_principal" class="money" data-money-input="1" inputmode="numeric" placeholder="0,00" required />
                </div>
                <div class="cp-field">
                    <label for="cpPayJuros">Juros</label>
                    <input type="text" id="cpPayJuros" name="valor_juros" class="money" data-money-input="1" data-allow-zero="1" inputmode="numeric" placeholder="0,00" />
                </div>
                <div class="cp-field">
                    <label for="cpPayMulta">Multa</label>
                    <input type="text" id="cpPayMulta" name="valor_multa" class="money" data-money-input="1" data-allow-zero="1" inputmode="numeric" placeholder="0,00" />
                </div>
                <div class="cp-field">
                    <label for="cpPayDesc">Desconto Obtido</label>
                    <input type="text" id="cpPayDesc" name="valor_desconto" class="money" data-money-input="1" data-allow-zero="1" inputmode="numeric" placeholder="0,00" />
                </div>
                <div class="cp-field cp-full-row">
                    <div style="padding:10px 12px;border-radius:10px;background:#dcfce7;border:1px solid #86efac;color:#14532d;font-size:14px;font-weight:800;display:flex;justify-content:space-between;align-items:center;">
                        <span>Total a desembolsar</span>
                        <span id="cpPayTotalLive">R$ 0,00</span>
                    </div>
                </div>
                <div class="cp-field">
                    <label for="cpPayContaId">Conta / Carteira</label>
                    <select id="cpPayContaId" name="conta_id">
                        <option value="">Selecionar carteira</option>
                        <?php foreach ($contas as $ctOpt) : ?>
                            <option value="<?= (int) $ctOpt['id'] ?>" <?= ! empty($ctOpt['padrao']) ? 'selected' : '' ?>><?= htmlspecialchars((string) $ctOpt['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="cp-field">
                    <label for="cpPayObs">Observação</label>
                    <input type="text" id="cpPayObs" name="observacao" placeholder="Ex.: Pagamento parcial" />
                </div>
                <div class="cp-field cp-full-row">
                    <label>Comprovante de Pagamento</label>
                    <div class="cp-file-drop" data-file-drop="cpPayComprovante">
                        <input type="file" id="cpPayComprovante" name="comprovante" class="cp-file-input" accept=".pdf,.jpg,.jpeg,.png,.webp" capture="environment" />
                        <label for="cpPayComprovante" class="cp-file-trigger">
                            <span class="cp-file-icon"><i class="bx bx-cloud-upload"></i></span>
                            <span class="cp-file-meta">
                                <strong class="cp-file-name">Anexar comprovante</strong>
                                <small>Formatos PDF, JPG, PNG ou WEBP</small>
                            </span>
                        </label>
                        <button type="button" class="cp-file-clear" data-clear-file="cpPayComprovante" title="Remover arquivo" style="display:none;"><i class="bx bx-x"></i></button>
                    </div>
                </div>
            </div>
        </form>

        <div id="cpPayHistWrap" style="margin-top:12px;display:none;">
            <div style="font-size:12px;font-weight:800;text-transform:uppercase;color:#64748b;margin-bottom:6px;">Histórico de Baixas</div>
            <div id="cpPayHistList"></div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn cp-btn-neutral" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Fechar</span>
        </button>
        <button type="button" class="button btn btn-success" id="cpBtnConfirmarPagar">
            <span class="button__icon"><i class="bx bx-check"></i></span>
            <span class="button__text2">Confirmar Pagamento</span>
        </button>
    </div>
</div>

<!-- MODAL: Despesa Fixa Recorrente -->
<div id="cpModalRec" class="modal hide fade cp-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">×</button>
        <h4><i class="bx bx-repeat"></i> Despesa Fixa Recorrente</h4>
    </div>
    <div class="modal-body">
        <form id="cpFormRec" onsubmit="return false;">
            <input type="hidden" id="cpRecId" name="id" value="" />
            <div class="cp-form-grid">
                <div class="cp-field cp-full-row">
                    <label for="cpRecDesc">Descrição *</label>
                    <input type="text" id="cpRecDesc" name="descricao" required placeholder="Ex.: Aluguel da Loja" />
                </div>
                <div class="cp-field">
                    <label for="cpRecValor">Valor *</label>
                    <input type="text" id="cpRecValor" name="valor" class="money" data-money-input="1" inputmode="numeric" required />
                </div>
                <div class="cp-field">
                    <label for="cpRecDia">Dia do Vencimento *</label>
                    <input type="number" id="cpRecDia" name="dia_vencimento" min="1" max="31" value="10" required />
                </div>
                <div class="cp-field">
                    <label for="cpRecPer">Periodicidade</label>
                    <select id="cpRecPer" name="periodicidade">
                        <option value="mensal">Mensal</option>
                        <option value="anual">Anual</option>
                    </select>
                </div>
                <div class="cp-field">
                    <label for="cpRecCat">Categoria</label>
                    <select id="cpRecCat" name="categoria_id"></select>
                </div>
                <div class="cp-field">
                    <label for="cpRecForn">Fornecedor</label>
                    <select id="cpRecForn" name="fornecedor_id"></select>
                </div>
                <div class="cp-field">
                    <label for="cpRecCentro">Centro de Custo</label>
                    <select id="cpRecCentro" name="centro_custo_id"></select>
                </div>
                <div class="cp-field">
                    <label for="cpRecInicio">Início</label>
                    <input type="date" id="cpRecInicio" name="data_inicio" value="<?= date('Y-m-01') ?>" />
                </div>
                <div class="cp-field">
                    <label for="cpRecPix">Chave PIX</label>
                    <input type="text" id="cpRecPix" name="chave_pix" />
                </div>
            </div>
        </form>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn cp-btn-neutral" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Cancelar</span>
        </button>
        <button type="button" class="button btn btn-success" id="cpBtnSalvarRec">
            <span class="button__icon"><i class="bx bx-check"></i></span>
            <span class="button__text2">Salvar Fixa</span>
        </button>
    </div>
</div>

<!-- MODAL: Categoria / Centro de Custo -->
<div id="cpModalSimple" class="modal hide fade cp-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">×</button>
        <h4><i class="bx bx-sitemap"></i> <span id="cpSimpleTitle">Nova Categoria</span></h4>
    </div>
    <div class="modal-body">
        <form id="cpFormSimple" onsubmit="return false;">
            <input type="hidden" id="cpSimpleTipo" value="categoria" />
            <input type="hidden" id="cpSimpleId" name="id" value="" />
            <div class="cp-form-grid">
                <div class="cp-field cp-full-row">
                    <label for="cpSimpleNome">Nome *</label>
                    <input type="text" id="cpSimpleNome" name="nome" required />
                </div>
                <div class="cp-field" id="cpSimpleGrupoWrap">
                    <label for="cpSimpleGrupo">Grupo no DRE</label>
                    <select id="cpSimpleGrupo" name="dre_grupo">
                        <option value="despesa_operacional">Despesa Operacional</option>
                        <option value="cmv">Custo de Mercadorias</option>
                        <option value="impostos">Impostos e DAS</option>
                        <option value="financeira">Despesa Financeira</option>
                    </select>
                </div>
                <div class="cp-field" id="cpSimpleCorWrap">
                    <label for="cpSimpleCor">Cor</label>
                    <input type="color" id="cpSimpleCor" name="cor" value="#0284c7" style="height:36px;" />
                </div>
                <div class="cp-field cp-full-row" id="cpSimpleCodigoWrap" style="display:none;">
                    <label for="cpSimpleCodigo">Sigla</label>
                    <input type="text" id="cpSimpleCodigo" name="codigo" maxlength="20" placeholder="Ex.: ADM" />
                </div>
            </div>
        </form>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn cp-btn-neutral" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Cancelar</span>
        </button>
        <button type="button" class="button btn btn-success" id="cpBtnSalvarSimple">
            <span class="button__icon"><i class="bx bx-check"></i></span>
            <span class="button__text2">Salvar</span>
        </button>
    </div>
</div>

<script>
window.MAPOS_CP_CFG = {
    urls: {
        dados: <?= json_encode(site_url('contas_pagar/dados')) ?>,
        detalhes: <?= json_encode(site_url('contas_pagar/detalhes/')) ?>,
        parsearBoleto: <?= json_encode(site_url('contas_pagar/parsearBoleto')) ?>,
        salvarTitulo: <?= json_encode(site_url('contas_pagar/salvarTitulo')) ?>,
        pagar: <?= json_encode(site_url('contas_pagar/pagar')) ?>,
        pagarLote: <?= json_encode(site_url('contas_pagar/pagarLote')) ?>,
        estornarPagamento: <?= json_encode(site_url('contas_pagar/estornarPagamento')) ?>,
        aprovar: <?= json_encode(site_url('contas_pagar/aprovar')) ?>,
        excluirTitulo: <?= json_encode(site_url('contas_pagar/excluirTitulo')) ?>,
        salvarRecorrencia: <?= json_encode(site_url('contas_pagar/salvarRecorrencia')) ?>,
        gerarRecorrencias: <?= json_encode(site_url('contas_pagar/gerarRecorrencias')) ?>,
        excluirRecorrencia: <?= json_encode(site_url('contas_pagar/excluirRecorrencia')) ?>,
        salvarFornecedor: <?= json_encode(site_url('contas_pagar/salvarFornecedor')) ?>,
        salvarCategoria: <?= json_encode(site_url('contas_pagar/salvarCategoria')) ?>,
        salvarCentroCusto: <?= json_encode(site_url('contas_pagar/salvarCentroCusto')) ?>
    },
    perms: {
        add: <?= $podeAdd ? 'true' : 'false' ?>,
        edit: <?= $podeEdit ? 'true' : 'false' ?>,
        del: <?= $podeDel ? 'true' : 'false' ?>
    },
    tabInicial: <?= json_encode($tabIni) ?>,
    pagarId: <?= (int) ($cp_pagar_id ?? 0) ?>
};
</script>
<script src="<?= base_url('assets/js/contas-pagar.js?v=' . (@filemtime(FCPATH . 'assets/js/contas-pagar.js') ?: '1')); ?>"></script>
