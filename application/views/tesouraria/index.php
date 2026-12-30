<?php
$contas = $ts_contas ?? [];
$tiposConta = $ts_tipos_conta ?? [];
$bandeiras = $ts_bandeiras ?? [];
$cats = $ts_categorias ?? [];
$centros = $ts_centros ?? [];
$podeAdd = ! empty($ts_pode_add);
$podeEdit = ! empty($ts_pode_edit);
$podeDel = ! empty($ts_pode_del);
$exigirCaixa = ! empty($ts_exigir_caixa);
$tabIni = in_array($ts_tab_inicial ?? 'contas', ['contas', 'turnos', 'taxas', 'conciliacao', 'fluxo'], true)
    ? (string) $ts_tab_inicial
    : 'contas';
$fmt = static function ($v): string {
    return 'R$ ' . number_format((float) $v, 2, ',', '.');
};
?>
<link rel="stylesheet" href="<?= base_url('assets/css/tesouraria.css?v=' . (@filemtime(FCPATH . 'assets/css/tesouraria.css') ?: '1')); ?>" />

<div class="ts-shell" id="tsRoot">
    <div class="ts-header">
        <div class="ts-title-group">
            <span class="ts-title-icon"><i class="bx bx-wallet-alt"></i></span>
            <div>
                <h3>Caixa &amp; Bancos</h3>
                <div class="ts-sub">Carteiras, turnos de caixa PDV, taxas de cartão, conciliação e fluxo projetado.</div>
            </div>
        </div>
        <div class="ts-header-actions">
            <?php if ($podeAdd) : ?>
                <button type="button" class="button btn btn-inverse" id="tsBtnTransferir">
                    <span class="button__icon"><i class="bx bx-transfer"></i></span>
                    <span class="button__text2">Transferir</span>
                </button>
                <button type="button" class="button btn btn-success" id="tsBtnNovaConta">
                    <span class="button__icon"><i class="bx bx-plus"></i></span>
                    <span class="button__text2">Nova Conta</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="ts-tabs" id="tsTabsBar" role="tablist">
        <button type="button" class="ts-tab-btn <?= $tabIni === 'contas' ? 'is-active' : '' ?>" data-ts-tab="contas">
            <i class="bx bx-building-house"></i> Contas &amp; Transferências
        </button>
        <button type="button" class="ts-tab-btn <?= $tabIni === 'turnos' ? 'is-active' : '' ?>" data-ts-tab="turnos">
            <i class="bx bx-store-alt"></i> Caixa PDV
        </button>
        <button type="button" class="ts-tab-btn <?= $tabIni === 'taxas' ? 'is-active' : '' ?>" data-ts-tab="taxas">
            <i class="bx bx-credit-card"></i> Taxas de Cartão
        </button>
        <button type="button" class="ts-tab-btn <?= $tabIni === 'conciliacao' ? 'is-active' : '' ?>" data-ts-tab="conciliacao">
            <i class="bx bx-git-compare"></i> Conciliação OFX/CSV
        </button>
        <button type="button" class="ts-tab-btn <?= $tabIni === 'fluxo' ? 'is-active' : '' ?>" data-ts-tab="fluxo">
            <i class="bx bx-line-chart"></i> Fluxo Projetado
        </button>
    </div>

    <!-- 4 KPIs simétricos -->
    <div class="ts-kpi-grid">
        <div class="ts-kpi-card is-primary">
            <span class="ts-kpi-label">Saldo Total Ativo</span>
            <strong class="ts-kpi-val" id="tsKpiSaldo"><?= $fmt($ts_saldo_total ?? 0) ?></strong>
            <span class="ts-kpi-sub" id="tsKpiContasQtd"><?= count(array_filter($contas, static function ($c) { return ! empty($c['ativo']); })) ?> carteira(s) ativa(s)</span>
        </div>
        <div class="ts-kpi-card is-ok">
            <span class="ts-kpi-label">Turnos Abertos</span>
            <strong class="ts-kpi-val" id="tsKpiTurnos">0</strong>
            <span class="ts-kpi-sub">Frente de caixa PDV</span>
        </div>
        <div class="ts-kpi-card is-warn">
            <span class="ts-kpi-label">Pendentes Conciliação</span>
            <strong class="ts-kpi-val" id="tsKpiConc">0</strong>
            <span class="ts-kpi-sub">Extratos importados</span>
        </div>
        <div class="ts-kpi-card is-info" id="tsKpiProjCard">
            <span class="ts-kpi-label">Projeção 30 dias</span>
            <strong class="ts-kpi-val" id="tsKpiProj">R$ 0,00</strong>
            <span class="ts-kpi-sub" id="tsKpiProjSub">Saldo estimado</span>
        </div>
    </div>

    <!-- ABA 1: CONTAS & TRANSFERÊNCIAS -->
    <div class="ts-pane <?= $tabIni === 'contas' ? 'is-active' : '' ?>" data-ts-pane="contas">
        <div class="ts-notice" id="tsSemContaNotice" style="<?= ! empty($ts_sem_conta) ? '' : 'display:none;' ?>">
            <i class="bx bx-info-circle"></i>
            <span>Existem <strong id="tsSemContaQtd"><?= (int) ($ts_sem_conta ?? 0) ?></strong> lançamentos antigos baixados sem carteira vinculada. Defina a data de saldo inicial em cada conta para controlar o saldo real a partir de hoje.</span>
        </div>

        <div class="ts-accounts-grid" id="tsAccountsGrid"></div>

        <div class="ts-card">
            <div class="ts-card-head">
                <div>
                    <h4>Transferências Entre Contas</h4>
                    <div class="ts-sub">Movimentações neutras que ajustam saldos entre carteiras sem alterar o DRE.</div>
                </div>
            </div>
            <div class="ts-table-wrap">
                <table class="ts-table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Origem → Destino</th>
                            <th>Descrição</th>
                            <th style="text-align:right;">Valor</th>
                            <th style="text-align:right;">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="tsTransfBody"></tbody>
                </table>
            </div>
            <div class="ts-cards-mobile" id="tsTransfCards"></div>
            <div class="ts-empty" id="tsTransfEmpty" style="display:none;">Nenhuma transferência registrada ainda.</div>
        </div>
    </div>

    <!-- ABA 2: CAIXA PDV (TURNOS) -->
    <div class="ts-pane <?= $tabIni === 'turnos' ? 'is-active' : '' ?>" data-ts-pane="turnos">
        <div class="ts-card">
            <div class="ts-card-head">
                <div>
                    <h4>Turnos de Caixa do PDV</h4>
                    <div class="ts-sub">Conferência cega no fechamento, sangria e suprimento auditados com motivo obrigatório.</div>
                </div>
                <label class="ts-switch-inline" for="tsChkExigirCaixa">
                    <input type="checkbox" id="tsChkExigirCaixa" class="ts-switch-input" <?= $exigirCaixa ? 'checked' : '' ?> <?= $podeEdit ? '' : 'disabled' ?> />
                    <span class="ts-switch-track" aria-hidden="true"><span class="ts-switch-thumb"></span></span>
                    <span>Exigir caixa aberto no PDV</span>
                </label>
            </div>
            <div class="ts-table-wrap">
                <table class="ts-table">
                    <thead>
                        <tr>
                            <th>Turno</th>
                            <th>Operador</th>
                            <th>Abertura / Fechamento</th>
                            <th style="text-align:right;">Fundo</th>
                            <th style="text-align:right;">Supr. / Sangria</th>
                            <th style="text-align:right;">Sobra / Quebra</th>
                            <th style="text-align:right;">Comprovante</th>
                        </tr>
                    </thead>
                    <tbody id="tsTurnosBody"></tbody>
                </table>
            </div>
            <div class="ts-cards-mobile" id="tsTurnosCards"></div>
            <div class="ts-empty" id="tsTurnosEmpty" style="display:none;">Nenhum turno de caixa registrado.</div>
        </div>
    </div>

    <!-- ABA 3: TAXAS DE CARTÃO / BANDEIRAS -->
    <div class="ts-pane <?= $tabIni === 'taxas' ? 'is-active' : '' ?>" data-ts-pane="taxas">
        <div class="ts-card">
            <div class="ts-card-head">
                <div>
                    <h4>Taxas de Maquininha e Bandeiras</h4>
                    <div class="ts-sub">Configure MDR, prazo de repasse e conta de destino para ver o líquido real no PDV e no DRE.</div>
                </div>
                <label class="ts-switch-inline" for="tsChkTaxasAtivo">
                    <input type="checkbox" id="tsChkTaxasAtivo" class="ts-switch-input" checked <?= $podeEdit ? '' : 'disabled' ?> />
                    <span class="ts-switch-track" aria-hidden="true"><span class="ts-switch-thumb"></span></span>
                    <span>Cálculo ativo</span>
                </label>
            </div>

            <div class="ts-toolbar-sym">
                <div class="ts-bandeira-pills" id="tsBandeiraPills">
                    <?php foreach ($bandeiras as $bKey => $bLabel) : ?>
                        <button type="button" class="ts-pill-mini <?= $bKey === 'todas' ? 'is-active' : '' ?>" data-bandeira="<?= htmlspecialchars($bKey, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($bLabel, ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="ts-sim-inline">
                    <label for="tsSimValor">Simular venda</label>
                    <input type="text" id="tsSimValor" class="money" data-money-input="1" value="100,00" />
                </div>
            </div>

            <div class="ts-table-wrap">
                <table class="ts-table">
                    <thead>
                        <tr>
                            <th>Forma</th>
                            <th style="width:120px;">Taxa %</th>
                            <th style="width:120px;">Prazo dias</th>
                            <th>Conta destino</th>
                            <th style="text-align:right;">Líquido simulado</th>
                        </tr>
                    </thead>
                    <tbody id="tsTaxasBody"></tbody>
                </table>
            </div>
            <div class="ts-cards-mobile" id="tsTaxasCards"></div>

            <?php if ($podeEdit) : ?>
                <div class="ts-save-bar">
                    <button type="button" class="button btn btn-success" id="tsBtnSalvarTaxas">
                        <span class="button__icon"><i class="bx bx-check"></i></span>
                        <span class="button__text2">Salvar Taxas da Bandeira</span>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ABA 4: CONCILIAÇÃO OFX / CSV -->
    <div class="ts-pane <?= $tabIni === 'conciliacao' ? 'is-active' : '' ?>" data-ts-pane="conciliacao">
        <div class="ts-card">
            <div class="ts-card-head">
                <div>
                    <h4>Importar Extrato OFX ou CSV</h4>
                    <div class="ts-sub">Prevenção automática contra duplicidades e pareamento com Contas a Receber e a Pagar.</div>
                </div>
                <button type="button" class="button btn btn-inverse" id="tsBtnGerenciarRegras">
                    <span class="button__icon"><i class="bx bx-brain"></i></span>
                    <span class="button__text2">Regras Inteligentes</span>
                </button>
            </div>

            <form id="tsFormImportar" enctype="multipart/form-data" onsubmit="return false;" class="ts-import-grid">
                <div class="ts-field">
                    <label for="tsImpConta">Conta Bancária</label>
                    <select id="tsImpConta" name="conta_id"></select>
                </div>
                <div class="ts-field ts-imp-file">
                    <label>Arquivo do extrato</label>
                    <div class="ts-file-drop" data-file-drop="tsImpArquivo">
                        <input type="file" id="tsImpArquivo" name="extrato" class="ts-file-input" accept=".ofx,.csv" />
                        <label for="tsImpArquivo" class="ts-file-trigger">
                            <span class="ts-file-icon"><i class="bx bx-upload"></i></span>
                            <span class="ts-file-meta">
                                <strong class="ts-file-name">Escolher arquivo .ofx ou .csv</strong>
                                <small>Limite de 5 MB • sem gravação pública</small>
                            </span>
                        </label>
                        <button type="button" class="ts-file-clear" data-clear-file="tsImpArquivo" style="display:none;"><i class="bx bx-x"></i></button>
                    </div>
                </div>
                <?php if ($podeAdd) : ?>
                    <button type="button" class="button btn btn-primary" id="tsBtnImportar">
                        <span class="button__icon"><i class="bx bx-cloud-upload"></i></span>
                        <span class="button__text2">Importar Extrato</span>
                    </button>
                <?php endif; ?>
            </form>
        </div>

        <div class="ts-card">
            <div class="ts-conc-filters">
                <div class="ts-field">
                    <label for="tsConcFiltroConta">Conta</label>
                    <select id="tsConcFiltroConta"><option value="0">Todas as contas</option></select>
                </div>
                <div class="ts-field">
                    <label for="tsConcFiltroStatus">Situação</label>
                    <select id="tsConcFiltroStatus">
                        <option value="pendente">Pendentes</option>
                        <option value="conciliado">Conciliados</option>
                        <option value="ignorado">Ignorados</option>
                    </select>
                </div>
                <button type="button" class="button btn btn-inverse" id="tsBtnAtualizarConc">
                    <span class="button__icon"><i class="bx bx-refresh"></i></span>
                    <span class="button__text2">Atualizar</span>
                </button>
            </div>
            <div class="ts-conc-list" id="tsConcList"></div>
            <div class="ts-empty" id="tsConcEmpty" style="display:none;">Nenhuma transação encontrada para este filtro.</div>
        </div>
    </div>

    <!-- ABA 5: FLUXO DE CAIXA PROJETADO -->
    <div class="ts-pane <?= $tabIni === 'fluxo' ? 'is-active' : '' ?>" data-ts-pane="fluxo">
        <div class="ts-card">
            <div class="ts-fluxo-controls">
                <div class="ts-bandeira-pills" id="tsFluxoDias">
                    <button type="button" class="ts-pill-mini is-active" data-dias="30">30 dias</button>
                    <button type="button" class="ts-pill-mini" data-dias="60">60 dias</button>
                    <button type="button" class="ts-pill-mini" data-dias="90">90 dias</button>
                </div>
                <div class="ts-field ts-fluxo-conta-wrap">
                    <select id="tsFluxoConta"><option value="0">Todas as contas</option></select>
                </div>
                <label class="ts-switch-inline" for="tsFluxoAtrasados">
                    <input type="checkbox" id="tsFluxoAtrasados" class="ts-switch-input" />
                    <span class="ts-switch-track" aria-hidden="true"><span class="ts-switch-thumb"></span></span>
                    <span>Incluir atrasados no dia 1</span>
                </label>
            </div>

            <div class="ts-risk-banner" id="tsRiskBanner" style="display:none;">
                <i class="bx bx-error-circle"></i>
                <span id="tsRiskText"></span>
            </div>

            <div class="ts-fluxo-kpis">
                <div><span>Saldo Inicial</span><strong id="tsFlxIni">R$ 0,00</strong></div>
                <div><span>Entradas Previstas</span><strong class="is-pos" id="tsFlxEnt">R$ 0,00</strong></div>
                <div><span>Saídas Previstas</span><strong class="is-neg" id="tsFlxSai">R$ 0,00</strong></div>
                <div><span>Saldo Final Projetado</span><strong id="tsFlxFim">R$ 0,00</strong></div>
            </div>

            <div class="ts-chart-wrap">
                <canvas id="tsFluxoChart"></canvas>
            </div>
        </div>

        <div class="ts-card">
            <div class="ts-card-head">
                <h4>Agenda Financeira Diária</h4>
                <div class="ts-sub">Dias com movimentação prevista ou saldo negativo projetado.</div>
            </div>
            <div class="ts-table-wrap">
                <table class="ts-table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th style="text-align:right;">Entradas</th>
                            <th style="text-align:right;">Saídas</th>
                            <th style="text-align:right;">Recorrências</th>
                            <th style="text-align:right;">Saldo Projetado</th>
                        </tr>
                    </thead>
                    <tbody id="tsFluxoBody"></tbody>
                </table>
            </div>
            <div class="ts-cards-mobile" id="tsFluxoCards"></div>
            <div class="ts-empty" id="tsFluxoEmpty" style="display:none;">Sem movimentações futuras previstas neste período.</div>
        </div>
    </div>
</div>

<!-- MODAL: Nova / Editar Conta -->
<div id="tsModalConta" class="modal hide fade ts-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">×</button>
        <h4><i class="bx bx-building-house"></i> <span id="tsModalContaTitle">Nova Conta</span></h4>
    </div>
    <div class="modal-body">
        <form id="tsFormConta" onsubmit="return false;">
            <input type="hidden" id="tsContaId" name="id" value="" />
            <div class="ts-mcard-section">
                <div class="ts-form-grid">
                    <div class="ts-field ts-full-row">
                        <label for="tsContaNome">Nome da Carteira *</label>
                        <input type="text" id="tsContaNome" name="nome" placeholder="Ex.: Caixa Balcão, Itaú PJ, Mercado Pago" required />
                    </div>
                    <div class="ts-field">
                        <label for="tsContaTipo">Tipo</label>
                        <select id="tsContaTipo" name="tipo">
                            <?php foreach ($tiposConta as $tk => $tl) : ?>
                                <option value="<?= htmlspecialchars($tk, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tl, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="ts-field">
                        <label for="tsContaCor">Cor de Identificação</label>
                        <input type="color" id="tsContaCor" name="cor" value="#2563eb" />
                    </div>
                    <div class="ts-field">
                        <label for="tsContaSaldoIni">Saldo Inicial</label>
                        <input type="text" id="tsContaSaldoIni" name="saldo_inicial" class="money" data-money-input="1" data-allow-zero="1" value="0,00" />
                    </div>
                    <div class="ts-field">
                        <label for="tsContaDataIni">Data do Saldo Inicial</label>
                        <input type="date" id="tsContaDataIni" name="data_saldo_inicial" value="<?= date('Y-m-d') ?>" />
                    </div>
                    <div class="ts-field">
                        <label for="tsContaBanco">Banco</label>
                        <input type="text" id="tsContaBanco" name="banco_nome" placeholder="Ex.: Banco do Brasil, Inter" />
                    </div>
                    <div class="ts-field">
                        <label for="tsContaAg">Agência</label>
                        <input type="text" id="tsContaAg" name="agencia" />
                    </div>
                    <div class="ts-field">
                        <label for="tsContaNum">Número da Conta</label>
                        <input type="text" id="tsContaNum" name="numero_conta" />
                    </div>
                    <div class="ts-field">
                        <label for="tsContaObs">Observações</label>
                        <input type="text" id="tsContaObs" name="observacoes" />
                    </div>
                </div>
            </div>
            <div class="ts-mcard-section" style="margin-top:10px;">
                <label class="ts-switch-card" for="tsContaPadrao">
                    <input type="checkbox" id="tsContaPadrao" name="padrao" value="1" class="ts-switch-input" />
                    <span class="ts-switch-track" aria-hidden="true"><span class="ts-switch-thumb"></span></span>
                    <span class="ts-switch-copy">
                        <strong>Definir como conta padrão</strong>
                        <small>Pré-selecionada automaticamente em novos recebimentos e baixas</small>
                    </span>
                </label>
            </div>
        </form>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn ts-btn-neutral" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Cancelar</span>
        </button>
        <button type="button" class="button btn btn-success" id="tsBtnSalvarConta">
            <span class="button__icon"><i class="bx bx-check"></i></span>
            <span class="button__text2">Salvar Conta</span>
        </button>
    </div>
</div>

<!-- MODAL: Transferência Entre Contas -->
<div id="tsModalTransf" class="modal hide fade ts-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">×</button>
        <h4><i class="bx bx-transfer"></i> Transferência Entre Contas</h4>
    </div>
    <div class="modal-body">
        <form id="tsFormTransf" onsubmit="return false;">
            <div class="ts-mcard-section">
                <div class="ts-form-grid">
                    <div class="ts-field">
                        <label for="tsTrOrigem">Conta de Origem *</label>
                        <select id="tsTrOrigem" name="conta_origem_id" required></select>
                    </div>
                    <div class="ts-field">
                        <label for="tsTrDestino">Conta de Destino *</label>
                        <select id="tsTrDestino" name="conta_destino_id" required></select>
                    </div>
                    <div class="ts-field">
                        <label for="tsTrValor">Valor *</label>
                        <input type="text" id="tsTrValor" name="valor" class="money" data-money-input="1" required placeholder="0,00" />
                    </div>
                    <div class="ts-field">
                        <label for="tsTrData">Data *</label>
                        <input type="date" id="tsTrData" name="data_transferencia" value="<?= date('Y-m-d') ?>" required />
                    </div>
                    <div class="ts-field ts-full-row">
                        <label for="tsTrDesc">Descrição</label>
                        <input type="text" id="tsTrDesc" name="descricao" placeholder="Ex.: Depósito do caixa para Conta PJ" />
                    </div>
                </div>
            </div>
            <div class="ts-neutral-pill">
                <i class="bx bx-shield-quarter"></i>
                <span>Transferências não alteram receitas nem despesas no DRE.</span>
            </div>
        </form>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn ts-btn-neutral" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Cancelar</span>
        </button>
        <button type="button" class="button btn btn-success" id="tsBtnSalvarTransf">
            <span class="button__icon"><i class="bx bx-check"></i></span>
            <span class="button__text2">Confirmar</span>
        </button>
    </div>
</div>

<!-- MODAL: Extrato da Conta -->
<div id="tsModalExtrato" class="modal hide fade ts-modal ts-modal-wide" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">×</button>
        <h4><i class="bx bx-list-ul"></i> <span id="tsExtTitle">Extrato da Conta</span></h4>
    </div>
    <div class="modal-body">
        <div class="ts-mcard-section">
            <div class="ts-fluxo-kpis" style="margin-bottom:0;">
                <div><span>Saldo Inicial</span><strong id="tsExtIni">R$ 0,00</strong></div>
                <div><span>Data Base</span><strong id="tsExtData">-</strong></div>
                <div><span>Saldo Atual</span><strong id="tsExtAtual">R$ 0,00</strong></div>
                <div><span>Movimentos</span><strong id="tsExtQtd">0</strong></div>
            </div>
        </div>
        <div class="ts-mcard-section">
            <div id="tsExtList" class="ts-ext-list"></div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn ts-btn-neutral" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Fechar</span>
        </button>
    </div>
</div>

<!-- MODAL: Criar Lançamento na Conciliação -->
<div id="tsModalConcLanc" class="modal hide fade ts-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">×</button>
        <h4><i class="bx bx-plus-circle"></i> Lançar e Conciliar</h4>
    </div>
    <div class="modal-body">
        <form id="tsFormConcLanc" onsubmit="return false;">
            <input type="hidden" id="tsClId" name="conciliacao_id" value="" />
            <input type="hidden" id="tsClRegraId" name="regra_id" value="" />
            <div class="ts-mcard-section">
                <div class="ts-form-grid">
                    <div class="ts-field ts-full-row">
                        <label for="tsClDesc">Descrição do Lançamento *</label>
                        <input type="text" id="tsClDesc" name="descricao" required />
                    </div>
                    <div class="ts-field">
                        <label for="tsClCat">Categoria</label>
                        <select id="tsClCat" name="categoria_id">
                            <option value="">Sem categoria</option>
                            <?php foreach ($cats as $ct) : ?>
                                <option value="<?= (int) $ct['id'] ?>"><?= htmlspecialchars((string) $ct['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="ts-field">
                        <label for="tsClCentro">Centro de Custo</label>
                        <select id="tsClCentro" name="centro_custo_id">
                            <option value="">Sem centro</option>
                            <?php foreach ($centros as $cc) : ?>
                                <option value="<?= (int) $cc['id'] ?>"><?= htmlspecialchars((string) $cc['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="ts-field">
                        <label for="tsClForma">Forma de Pagamento</label>
                        <input type="text" id="tsClForma" name="forma_pgto" value="Transferência" />
                    </div>
                    <div class="ts-field">
                        <label for="tsClPadrao">Texto da Regra</label>
                        <input type="text" id="tsClPadrao" name="padrao_texto" placeholder="Trecho para reconhecer" />
                    </div>
                </div>
            </div>
            <div class="ts-mcard-section" style="margin-top:10px;">
                <label class="ts-switch-card" for="tsClSalvarRegra">
                    <input type="checkbox" id="tsClSalvarRegra" name="salvar_regra" value="1" class="ts-switch-input" />
                    <span class="ts-switch-track" aria-hidden="true"><span class="ts-switch-thumb"></span></span>
                    <span class="ts-switch-copy">
                        <strong>Lembrar regra nas próximas importações</strong>
                        <small>Sugere automaticamente esta categoria quando o texto aparecer no extrato</small>
                    </span>
                </label>
            </div>
        </form>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn ts-btn-neutral" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Cancelar</span>
        </button>
        <button type="button" class="button btn btn-success" id="tsBtnSalvarConcLanc">
            <span class="button__icon"><i class="bx bx-check"></i></span>
            <span class="button__text2">Criar e Conciliar</span>
        </button>
    </div>
</div>

<!-- MODAL: Regras Inteligentes Memorizadas -->
<div id="tsModalRegras" class="modal hide fade ts-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">×</button>
        <h4><i class="bx bx-brain"></i> Regras Inteligentes de Conciliação</h4>
    </div>
    <div class="modal-body">
        <div class="ts-mcard-section">
            <div id="tsRegrasList" class="ts-ext-list"></div>
            <div class="ts-empty" id="tsRegrasEmpty" style="display:none;">Nenhuma regra memorizada ainda. Marque "Lembrar regra" ao lançar um item na conciliação.</div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn ts-btn-neutral" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Fechar</span>
        </button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js"></script>
<script>
window.MAPOS_TS_CFG = {
    urls: {
        resumo: <?= json_encode(site_url('tesouraria/resumoJson')) ?>,
        salvarConta: <?= json_encode(site_url('tesouraria/salvarConta')) ?>,
        excluirConta: <?= json_encode(site_url('tesouraria/excluirConta')) ?>,
        extratoConta: <?= json_encode(site_url('tesouraria/extratoConta/')) ?>,
        criarTransferencia: <?= json_encode(site_url('tesouraria/criarTransferencia')) ?>,
        excluirTransferencia: <?= json_encode(site_url('tesouraria/excluirTransferencia')) ?>,
        listarTaxas: <?= json_encode(site_url('tesouraria/listarTaxas')) ?>,
        salvarTaxasLote: <?= json_encode(site_url('tesouraria/salvarTaxasLote')) ?>,
        listarTurnos: <?= json_encode(site_url('tesouraria/listarTurnos')) ?>,
        salvarConfigCaixa: <?= json_encode(site_url('tesouraria/salvarConfigCaixa')) ?>,
        comprovanteTurno: <?= json_encode(site_url('tesouraria/comprovanteTurno/')) ?>,
        importarExtrato: <?= json_encode(site_url('tesouraria/importarExtrato')) ?>,
        listarConciliacao: <?= json_encode(site_url('tesouraria/listarConciliacao')) ?>,
        conciliarItem: <?= json_encode(site_url('tesouraria/conciliarItem')) ?>,
        criarLancamentoConciliacao: <?= json_encode(site_url('tesouraria/criarLancamentoConciliacao')) ?>,
        ignorarConciliacao: <?= json_encode(site_url('tesouraria/ignorarConciliacao')) ?>,
        desfazerConciliacao: <?= json_encode(site_url('tesouraria/desfazerConciliacao')) ?>,
        listarRegras: <?= json_encode(site_url('tesouraria/listarRegras')) ?>,
        excluirRegra: <?= json_encode(site_url('tesouraria/excluirRegra')) ?>,
        fluxoProjetado: <?= json_encode(site_url('tesouraria/fluxoProjetadoJson')) ?>
    },
    perms: {
        add: <?= $podeAdd ? 'true' : 'false' ?>,
        edit: <?= $podeEdit ? 'true' : 'false' ?>,
        del: <?= $podeDel ? 'true' : 'false' ?>
    },
    tabInicial: <?= json_encode($tabIni) ?>
};
</script>
<script src="<?= base_url('assets/js/tesouraria.js?v=' . (@filemtime(FCPATH . 'assets/js/tesouraria.js') ?: '1')); ?>"></script>
