<?php
$testItems = [
    'parafusos' => 'Parafusos externos?',
    'capinha' => 'Está com capinha?',
    'botoes' => 'Botões clicam?',
    'gaveta_chip' => 'Gaveta, Chip e Mem. Card?',
    'conector_carga' => 'Conector de Carga Carrega?',
    'ligando' => 'Celular está ligando normal?',
    'display_touch' => 'O Display e o Touch respondem?',
    'wifi_bt' => 'Wi-Fi e Bluetooth?',
    'biometria' => 'Leitor Biométrico/Facial Funciona?',
    'microfones' => 'Os microfones funcionam?',
    'alto_falante' => 'Alto Falante Funciona?',
    'sinal_operadora' => 'Sinal de operadora?',
    'auricular' => 'Auricular Funciona?',
    'sensor_prox' => 'Sensor de Proximidade?',
    'vibracall' => 'Vibracall Funciona?',
    'camera_tras' => 'Câmera Traseira Funciona?',
    'camera_front' => 'Câmera Frontal Funciona?',
    'botao_home' => 'Botão Home Funciona?',
    'botao_power' => 'Botão Liga / Desliga Funciona?',
    'botao_vol' => 'Botão Volume + ou - Funciona?',
    'flash' => 'Flash Funciona?',
    'nfc' => 'NFC de Pagamento?',
    'conector_fone' => 'Conector de fone?',
    'true_tone' => 'True Tone?'
];

$checklist = $checklist ?? [];
$tests = isset($checklist['tests']) ? json_decode($checklist['tests'], true) : [];
$entryTests = isset($entry_tests) && is_array($entry_tests) ? $entry_tests : [];
$phys = isset($checklist['physical_state']) ? json_decode($checklist['physical_state'], true) : [];
$paymentMethods = $paymentMethods ?? [];
?>

<div class="widget-box">
    <div class="widget-title">
        <span class="icon"><i class="bx bx-check-shield"></i></span>
        <h5><?= htmlspecialchars($title ?? 'Checklist de Saída', ENT_QUOTES, 'UTF-8') ?></h5>
    </div>
    <div class="widget-content" style="padding: 15px;">
<form id="exitForm" method="POST" action="<?= site_url('checklists/salvar') ?>">
    <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
    <input type="hidden" name="type" value="saida">
    <?php if (!empty($return_to_os)): ?>
        <input type="hidden" name="return_to_os" value="1">
    <?php endif; ?>
    <?php if (!empty($checklist['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $checklist['id'] ?>">
    <?php endif; ?>
    <input type="hidden" name="original_os_id" value="<?= htmlspecialchars((string) ($checklist['os_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

    <!-- DADOS DO CLIENTE E APARELHO -->
    <div class="card p-3 mb-4 bg-light">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h6 class="text-uppercase text-muted fw-bold mb-0" style="font-size: 12px; letter-spacing: 0.5px;">Dados do Cliente e Aparelho — Saída</h6>
            <span id="osSyncBadge" class="label label-info d-none"><i class="bi bi-check2-circle me-1"></i>Sincronizado com O.S. do MapOS</span>
        </div>
        <div class="row">
            <div class="col-md-2">
                <label class="form-label">Nº OS *</label>
                <div class="input-group">
                    <input type="number" name="os_id" id="os_id_input" class="form-control fw-bold" required
                        value="<?= htmlspecialchars((string) ($checklist['os_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="button" id="btnFetchOs" class="btn" title="Buscar cliente da OS no MapOS">
                        <i class="bi bi-arrow-repeat"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-5">
                <label class="form-label">Nome do Cliente</label>
                <input type="text" name="client_name" id="client_name" list="clientsList" class="form-control"
                    value="<?= htmlspecialchars((string) ($checklist['client_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
                <datalist id="clientsList"></datalist>
            </div>
            <div class="col-md-5">
                <label class="form-label">WhatsApp / Contato</label>
                <div class="input-group">
                    <input type="text" name="contact" id="client_contact" class="form-control"
                        value="<?= htmlspecialchars((string) ($checklist['contact'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="(00) 90000-0000">
                    <button class="btn btn-success" type="button" onclick="openWhatsApp('client_contact')" title="Chamar no WhatsApp">
                        <i class="bi bi-whatsapp"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Modelo do Aparelho</label>
                <input type="text" name="device_model" id="device_model_input" class="form-control"
                    value="<?= htmlspecialchars((string) ($checklist['device_model'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">IMEI</label>
                <div class="input-group">
                    <input type="text" name="imei_entry" id="imei_entry" class="form-control"
                        value="<?= htmlspecialchars((string) ($checklist['imei_entry'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Digite o IMEI">
                    <a href="https://www.consultaaparelhoimpedido.com.br/public-web/home?cid=133955" target="_blank"
                        class="btn btn-warning" onclick="copyImei(event, this)">
                        <i class="bi bi-search me-1"></i> Confira aqui
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4 chk-equal-row">
        <!-- SEGURANÇA -->
        <div class="col-md-6">
            <div class="chk-form-section-card">
                <div class="chk-sec-head">
                    <h5 class="section-title">Segurança</h5>
                </div>

                <?php
                $hasText = ! empty($checklist['password_text']);
                $hasPattern = ! empty($checklist['password_pattern']) && strpos((string) $checklist['password_pattern'], 'data:image') === 0;
                $activeTab = ($hasText && ! $hasPattern) ? 'password' : 'pattern';
                ?>
                <ul class="nav nav-tabs mb-3" id="securityTab">
                    <li class="<?= $activeTab == 'pattern' ? 'active' : '' ?>">
                        <a href="#pattern" data-toggle="tab">Padrão<span id="badgeTabPattern" class="checklist-sec-dot<?= $hasPattern ? ' is-active' : '' ?>"></span></a>
                    </li>
                    <li class="<?= $activeTab == 'password' ? 'active' : '' ?>">
                        <a href="#password" data-toggle="tab">Senha de Texto<span id="badgeTabPassword" class="checklist-sec-dot<?= $hasText ? ' is-active' : '' ?>"></span></a>
                    </li>
                </ul>

                <div class="tab-content" id="securityTabContent" style="border: none; padding: 0;">
                    <div class="tab-pane <?= $activeTab == 'pattern' ? 'active' : '' ?>" id="pattern">
                        <div class="pattern-lock-container mx-auto">
                            <canvas id="patternLockCanvas" width="200" height="200"></canvas>
                            <input type="hidden" name="password_pattern" id="patternInput"
                                value="<?= htmlspecialchars((string) ($checklist['password_pattern'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="text-center">
                            <div id="patternStatusText" class="checklist-pattern-status"></div>
                            <div class="mt-2">
                                <button type="button" class="btn btn-small chk-pattern-clear-btn" onclick="clearPattern()"><i class="bx bx-eraser"></i> Limpar Padrão</button>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane <?= $activeTab == 'password' ? 'active' : '' ?>" id="password">
                        <label class="form-label" for="passwordTextInput">Digite a senha ou PIN de desbloqueio:</label>
                        <div class="checklist-pass-wrap">
                            <input type="text" name="password_text" id="passwordTextInput" class="form-control text-center" style="font-size: 16px; font-weight: bold;"
                                placeholder="Ex: 1234 ou ABC123" value="<?= htmlspecialchars((string) ($checklist['password_text'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="button" class="btn btn-small" onclick="togglePasswordTextVisibility(this)" title="Ocultar ou mostrar senha">
                                <i class="bx bx-hide"></i>
                            </button>
                            <button type="button" class="btn btn-small" onclick="clearPasswordText()" title="Limpar senha">
                                Limpar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PROPOSTA DE ORÇAMENTO -->
        <div class="col-md-6">
            <div class="chk-form-section-card">
                <div class="chk-sec-head">
                    <h5 class="section-title">Proposta de Orçamento</h5>
                    <div class="chk-sec-head-actions">
                        <button type="button" class="btn btn-info" onclick="addBudgetRow()">
                            <i class="bi bi-plus"></i> Opção
                        </button>
                        <button type="button" class="btn" onclick="openPaymentMethodsModal()">
                            <i class="bi bi-gear"></i> Formas
                        </button>
                    </div>
                </div>

                <div id="payment_method" style="display:none;"></div>

                <div id="budgetsContainer">
                    <?php
                    $budgets = isset($checklist['budgets']) ? json_decode($checklist['budgets'], true) : [];
                    if (empty($budgets)) {
                        $budgets = [['method' => '', 'amount' => '', 'obs' => '']];
                    }

                    foreach ($budgets as $index => $bg): ?>
                    <div class="card card-body border-0 shadow-sm mb-3 budget-row position-relative bg-light">
                        <?php if (count($budgets) > 1 || $index > 0): ?>
                        <button type="button" class="btn-close position-absolute top-0 end-0 mt-2 me-2" onclick="removeBudgetRow(this)"></button>
                        <?php endif; ?>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-secondary">Forma</label>
                                <select name="budget_method[]" class="form-select form-select-sm border-0 shadow-sm">
                                    <option value="">Selecione...</option>
                                    <?php foreach ($paymentMethods as $method): ?>
                                        <option value="<?= htmlspecialchars($method['name'], ENT_QUOTES, 'UTF-8') ?>" <?= ($bg['method'] ?? '') === $method['name'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($method['name'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-secondary">Valor R$</label>
                                <div class="input-group input-group-sm shadow-sm">
                                    <span class="input-group-text border-0 text-secondary">R$</span>
                                    <input type="text" name="budget_amount[]" class="form-control border-0"
                                           placeholder="0,00" value="<?= htmlspecialchars((string) ($bg['amount'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" oninput="maskCurrency(this)">
                                </div>
                            </div>
                        </div>
                        <div>
                            <input type="text" name="budget_obs[]" class="form-control form-control-sm border-0 shadow-sm" placeholder="Observação" value="<?= htmlspecialchars((string) ($bg['obs'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <template id="budgetRowTemplate">
                    <div class="card card-body border-0 shadow-sm mb-3 budget-row position-relative bg-light">
                        <button type="button" class="btn-close position-absolute top-0 end-0 mt-2 me-2" onclick="removeBudgetRow(this)"></button>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-secondary">Forma</label>
                                <select name="budget_method[]" class="form-select form-select-sm border-0 shadow-sm">
                                    <option value="">Selecione...</option>
                                    <?php foreach ($paymentMethods as $method): ?>
                                        <option value="<?= htmlspecialchars($method['name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($method['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-secondary">Valor R$</label>
                                <div class="input-group input-group-sm shadow-sm">
                                    <span class="input-group-text border-0 text-secondary">R$</span>
                                    <input type="text" name="budget_amount[]" class="form-control border-0"
                                           placeholder="0,00" oninput="maskCurrency(this)">
                                </div>
                            </div>
                        </div>
                        <div>
                            <input type="text" name="budget_obs[]" class="form-control form-control-sm border-0 shadow-sm" placeholder="Observação">
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- ESTADO FÍSICO -->
    <div class="chk-form-section-card mb-4">
        <div class="chk-sec-head">
            <h5 class="section-title">Estado Físico e Avarias</h5>
        </div>
        <div class="chk-damage-grid">
            <label class="chk-damage-toggle <?= !empty($phys['tela_trincada']) ? 'is-checked' : '' ?>" for="telaTrincada">
                <input type="checkbox" name="tela_trincada" value="1" id="telaTrincada" <?= !empty($phys['tela_trincada']) ? 'checked' : '' ?>>
                <span>Tela / Tampa Trincada</span>
            </label>
            <label class="chk-damage-toggle <?= !empty($phys['arranhoes']) ? 'is-checked' : '' ?>" for="arranhoes">
                <input type="checkbox" name="arranhoes" value="1" id="arranhoes" <?= !empty($phys['arranhoes']) ? 'checked' : '' ?>>
                <span>Arranhões / Marcas de Uso</span>
            </label>
            <label class="chk-damage-toggle <?= !empty($phys['liquido']) ? 'is-checked' : '' ?>" for="liquido">
                <input type="checkbox" name="liquido" value="1" id="liquido" <?= !empty($phys['liquido']) ? 'checked' : '' ?>>
                <span>Contato com Líquido</span>
            </label>
        </div>
    </div>

    <!-- TABELA DE TESTES -->
    <div class="chk-form-section-card mb-4">
        <div class="chk-sec-head">
            <h5 class="section-title">Tabela de Testes — Saída</h5>
        </div>
        <div class="chk-tests-toolbar">
            <div class="chk-tests-left">
                <span class="chk-tests-counter" id="chkTestsVerifiedCounter">0 / <?= count($testItems) ?> verificados</span>
                <div class="chk-filter-pills" role="tablist" aria-label="Filtrar itens de teste">
                    <button type="button" class="chk-filter-pill is-active" data-filter="all">Todos</button>
                    <button type="button" class="chk-filter-pill" data-filter="pending">Pendentes</button>
                    <button type="button" class="chk-filter-pill" data-filter="issues">Com Defeito</button>
                </div>
            </div>
            <div class="chk-bulk-actions">
                <button type="button" id="btnChkMarkAllSim" class="btn btn-success"><i class="bx bx-check-double"></i> Marcar todos Sim</button>
                <button type="button" id="btnChkClearAllTests" class="btn"><i class="bx bx-reset"></i> Limpar todos</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle tests-table" style="margin-bottom: 0;">
                <thead>
                    <tr class="table-light">
                        <th class="col-test-item">Item de Teste</th>
                        <th class="col-test-status">Status</th>
                        <th class="col-test-obs">Observação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $statusBtns = [
                        'Sim' => 'Sim',
                        'Não' => 'Não',
                        '+/-' => '+/-',
                        'não possui' => 'Não possui',
                        'não verificado' => 'N/Verif.',
                    ];
                    foreach ($testItems as $key => $label):
                        $testData = $tests[$key] ?? '-';
                        if (!is_array($testData)) {
                            $testData = ['status' => $testData, 'obs' => ''];
                        }
                        $rawSt = mb_strtolower(trim((string) ($testData['status'] ?? '-')));
                        if ($rawSt === 'sim' || $rawSt === 'ok') {
                            $normSt = 'Sim';
                        } elseif ($rawSt === 'não' || $rawSt === 'nao') {
                            $normSt = 'Não';
                        } elseif ($rawSt === '+/-') {
                            $normSt = '+/-';
                        } elseif ($rawSt === 'n pos' || $rawSt === 'não possui' || $rawSt === 'nao possui') {
                            $normSt = 'não possui';
                        } else {
                            $normSt = 'não verificado';
                        }
                        $obs = $testData['obs'] ?? '';

                        $entryStRaw = $entryTests[$key] ?? '';
                        $entrySt = is_array($entryStRaw) ? (string) ($entryStRaw['status'] ?? '') : (string) $entryStRaw;
                        $entryLow = mb_strtolower(trim($entrySt));
                        $entryIssueLabel = ($entryLow === 'não' || $entryLow === 'nao') ? 'Não' : ($entryLow === '+/-' ? '+/-' : '');
                        ?>
                        <tr data-test-key="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" data-test-status="<?= htmlspecialchars($normSt, ENT_QUOTES, 'UTF-8') ?>">
                            <td class="fw-bold text-secondary col-test-item">
                                <div><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if ($entryIssueLabel !== ''): ?>
                                    <span class="chk-entry-ref-badge"><i class="bi bi-info-circle"></i> Entrada: <?= htmlspecialchars($entryIssueLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="col-test-status">
                                <input type="hidden" name="tests[<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>][status]" class="chk-test-status-input" value="<?= htmlspecialchars($normSt, ENT_QUOTES, 'UTF-8') ?>">
                                <div class="chk-status-group">
                                    <?php foreach ($statusBtns as $val => $txt): ?>
                                        <button type="button" class="chk-st-btn <?= $normSt === $val ? 'is-active' : '' ?>" data-status="<?= htmlspecialchars($val, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($txt, ENT_QUOTES, 'UTF-8') ?></button>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td class="col-test-obs">
                                <input type="text" name="tests[<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>][obs]" class="form-control form-control-sm border-0 bg-light shadow-sm" placeholder="Obs..." value="<?= htmlspecialchars((string) $obs, ENT_QUOTES, 'UTF-8') ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="row mb-4 chk-equal-row">
        <div class="col-md-6">
            <div class="chk-form-section-card">
                <div class="chk-sec-head">
                    <h5 class="section-title">Saúde da Bateria</h5>
                </div>
                <select name="battery_health" class="form-select">
                    <option value="" disabled <?= empty($checklist['battery_health']) ? 'selected' : '' ?>>Selecione a situação...</option>
                    <?php
                    $opts = ['A verificar', 'Não precisa trocar', 'Necessário troca'];
                    $current = $checklist['battery_health'] ?? '';
                    foreach ($opts as $opt): ?>
                        <option value="<?= $opt ?>" <?= $current == $opt ? 'selected' : '' ?>><?= $opt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="chk-form-section-card">
                <div class="chk-sec-head">
                    <h5 class="section-title">Status de Devolução</h5>
                </div>
                <select name="return_status" class="form-select">
                    <?php $status = $checklist['return_status'] ?? 'orcamento_aprovado'; ?>
                    <option value="orcamento_aprovado" <?= $status == 'orcamento_aprovado' ? 'selected' : '' ?>>Orçamento Aprovado</option>
                    <option value="reprovado" <?= $status == 'reprovado' ? 'selected' : '' ?>>Reprovado</option>
                    <option value="sem_conserto" <?= $status == 'sem_conserto' ? 'selected' : '' ?>>Sem Conserto</option>
                </select>
            </div>
        </div>
    </div>

    <div class="chk-form-section-card mb-4">
        <div class="chk-sec-head">
            <h5 class="section-title">Observações</h5>
        </div>
        <textarea name="observations" id="observations_input" class="form-control" rows="3" placeholder="Detalhes finais da entrega ou observações ao cliente..."><?= htmlspecialchars((string) ($checklist['observations'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
    </div>

    <?php
    $savedClientSig = Checklists_model::sanitizePatternDataUri($checklist['client_signature'] ?? '');
    $savedTechSig = Checklists_model::sanitizePatternDataUri($checklist['technician_signature'] ?? '');
    ?>
    <div class="chk-form-section-card mb-4">
        <div class="chk-sec-head">
            <h5 class="section-title">Assinaturas Digitais</h5>
        </div>
        <div class="chk-sig-grid">
            <div class="chk-sig-card">
                <div class="chk-sig-head">
                    <span class="chk-sig-title">Assinatura do Cliente</span>
                    <button type="button" id="btnClearClientSig" class="btn btn-outline-secondary btn-sm chk-sig-clear-btn">
                        <i class="bx bx-eraser"></i> Limpar
                    </button>
                </div>
                <div class="chk-sig-canvas-wrap">
                    <canvas id="clientSignaturePad" class="chk-sig-canvas"></canvas>
                </div>
                <input type="hidden" name="client_signature" id="clientSignatureInput" value="<?= htmlspecialchars($savedClientSig, ENT_QUOTES, 'UTF-8') ?>">
                <div id="clientSignatureStatus" class="chk-sig-status <?= $savedClientSig !== '' ? 'is-filled' : '' ?>">
                    <?= $savedClientSig !== '' ? 'Assinatura salva carregada' : 'Assine no quadro acima' ?>
                </div>
            </div>

            <div class="chk-sig-card">
                <div class="chk-sig-head">
                    <span class="chk-sig-title">Assinatura do Técnico</span>
                    <button type="button" id="btnClearTechSig" class="btn btn-outline-secondary btn-sm chk-sig-clear-btn">
                        <i class="bx bx-eraser"></i> Limpar
                    </button>
                </div>
                <div class="chk-sig-canvas-wrap">
                    <canvas id="techSignaturePad" class="chk-sig-canvas"></canvas>
                </div>
                <input type="hidden" name="technician_signature" id="techSignatureInput" value="<?= htmlspecialchars($savedTechSig, ENT_QUOTES, 'UTF-8') ?>">
                <div id="techSignatureStatus" class="chk-sig-status <?= $savedTechSig !== '' ? 'is-filled' : '' ?>">
                    <?= $savedTechSig !== '' ? 'Assinatura salva carregada' : 'Assine no quadro acima' ?>
                </div>
            </div>
        </div>
    </div>

    <div class="checklist-actions-bar">
        <?php if (!empty($checklist['os_id'])): ?>
            <a href="<?= site_url('os/editar/' . (int) $checklist['os_id'] . '?tab=checklist#tabChecklist') ?>" class="button btn btn-warning">
                <span class="button__icon"><i class="bx bx-undo"></i></span><span class="button__text2">Cancelar</span>
            </a>
        <?php else: ?>
            <a href="<?= site_url('checklists') ?>" class="button btn btn-warning">
                <span class="button__icon"><i class="bx bx-undo"></i></span><span class="button__text2">Cancelar</span>
            </a>
        <?php endif; ?>
        <button type="submit" class="button btn btn-info">
            <span class="button__icon"><i class="bx bx-save"></i></span><span class="button__text2">Salvar Checklist</span>
        </button>
        <button type="submit" name="generate_pdf" value="1" class="button btn btn-primary" formtarget="_blank">
            <span class="button__icon"><i class="bx bx-printer"></i></span><span class="button__text2">Gerar PDF</span>
        </button>
        <button type="submit" name="generate_pdf_and_send" value="1" class="button btn btn-success" formtarget="_blank">
            <span class="button__icon"><i class="bx bxl-whatsapp"></i></span><span class="button__text2">Salvar e Enviar</span>
        </button>
    </div>
</form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('exitForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const submitter = e.submitter;
            if (submitter && submitter.hasAttribute('formtarget') && submitter.getAttribute('formtarget') === '_blank') {
                setTimeout(() => {
                    <?php if (!empty($checklist['os_id'])): ?>
                    window.location.href = '<?= site_url('os/editar/' . (int) $checklist['os_id'] . '?tab=checklist#tabChecklist') ?>';
                    <?php else: ?>
                    window.location.href = '<?= site_url('checklists') ?>';
                    <?php endif; ?>
                }, 1000);
            }
        });
    }

    const nameInput = document.getElementById('client_name');
    const contactInput = document.getElementById('client_contact');
    const dataList = document.getElementById('clientsList');

    let debounceTimer;

    if (nameInput) {
        nameInput.addEventListener('input', function() {
            const query = this.value;
            if (query.length < 2) return;

            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                fetch(`${window.ChecklistSiteUrl}/buscar_clientes?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(data => {
                        dataList.innerHTML = '';
                        data.forEach(client => {
                            const option = document.createElement('option');
                            option.value = client.name;
                            option.dataset.phone = client.phone;
                            dataList.appendChild(option);
                        });
                    });
            }, 300);
        });

        nameInput.addEventListener('change', function() {
            const options = dataList.options;
            for (let i = 0; i < options.length; i++) {
                if (options[i].value === this.value) {
                    const phone = options[i].dataset.phone;
                    if (phone && !contactInput.value) {
                        contactInput.value = phone;
                    }
                    break;
                }
            }
        });
    }
});
</script>
