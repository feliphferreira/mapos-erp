<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 0;
            /* Full bleed for sidebar */
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            color: #333;
            font-size: 9pt;
            line-height: 1.4;
        }

        /* LAYOUT CONTAINERS */
        .container {
            width: 100%;
            height: 100%;
        }

        .main-content {
            width: 56%;
            padding: 20px;
            padding-right: 30px;
        }

        .sidebar {
            position: absolute;
            right: 0;
            top: 0;
            bottom: 0;
            width: 38%;
            background-color: #f0f2f5;
            padding: 25px;
            border-left: 1px solid #e1e4e8;
        }

        /* TYPOGRAPHY */
        h1 {
            font-size: 24pt;
            font-weight: 800;
            color: #1a202c;
            margin: 0 0 2px 0;
            letter-spacing: -0.5px;
            text-transform: uppercase;
        }

        .subtitle {
            font-size: 9pt;
            color: #718096;
            font-weight: 500;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        h2 {
            font-size: 11pt;
            font-weight: 700;
            color: #2d3748;
            border-bottom: 2px solid #319795;
            padding-bottom: 3px;
            margin: 15px 0 10px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .sidebar h2 {
            color: #2d3748;
            border-bottom-color: #cbd5e0;
            margin-top: 0;
        }

        /* DATA BLOCKS */
        .data-row {
            margin-bottom: 8px;
        }

        .label {
            display: block;
            font-size: 7pt;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }

        .value {
            font-size: 10pt;
            font-weight: 600;
            color: #1a202c;
            word-wrap: break-word;
            overflow-wrap: break-word;
            display: block;
        }

        .value.highlight {
            color: #319795;
        }

        /* CHECKLIST */
        .checklist-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            table-layout: fixed;
            /* Enforce column widths */
        }

        .checklist-table th {
            text-align: left;
            font-size: 8pt;
            color: #718096;
            text-transform: uppercase;
            padding: 8px 2px;
            border-bottom: 1px solid #e2e8f0;
        }

        .checklist-table td {
            padding: 3px 2px;
            border-bottom: 1px solid #edf2f7;
            vertical-align: middle;
            text-align: left;
            font-size: 7.5pt;
        }

        .checklist-table td:first-child {
            text-align: left;
            /* Keep first column left-aligned */
        }

        .check-status {
            font-weight: bold;
            font-size: 5.5pt;
            text-transform: uppercase;
            text-align: center;
            padding: 4px 1px;
            border-radius: 4px;
            display: inline-block;
            max-width: 100%;
            box-sizing: border-box;
            white-space: nowrap;
        }

        .status-sim {
            background: #e6fffa;
            color: #285e61;
        }

        .status-nao {
            background: #fff5f5;
            color: #9b2c2c;
        }

        .status-na {
            color: #a0aec0;
        }

        .status-warning {
            background: #fffaf0;
            color: #dd6b20;
        }

        .table-center {
            text-align: center;
        }

        /* SIDEBAR ELEMENTS */
        .os-badge {
            background: #2d3748;
            color: #fff;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 30px;
        }

        .os-badge .title {
            font-size: 8pt;
            opacity: 0.7;
            text-transform: uppercase;
            margin-bottom: 5px;
            display: block;
        }

        .os-badge .number {
            font-size: 20pt;
            font-weight: bold;
            display: block;
            line-height: 1;
        }

        .security-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 15px;
            text-align: center;
            margin-bottom: 25px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
        }

        .pattern-lock {
            width: 120px;
            height: 120px;
            margin: 10px auto;
            border: 1px solid #edf2f7;
            border-radius: 8px;
            padding: 5px;
        }

        .damage-list {
            list-style: none;
            padding: 0;
            margin: 0 0 25px 0;
        }

        .damage-item {
            background: #fff;
            padding: 10px;
            margin-bottom: 8px;
            border-radius: 6px;
            font-size: 8pt;
            font-weight: 700;
            color: #4a5568;
            border-left: 4px solid #cbd5e0;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }

        .damage-item.critical {
            border-left-color: #e53e3e;
            color: #c53030;
        }

        .damage-item.warning {
            border-left-color: #d69e2e;
            color: #b7791f;
        }

        .damage-item.info {
            border-left-color: #319795;
            color: #285e61;
        }

        .device-visual {
            text-align: center;
            margin-top: 20px;
        }

        .device-visual img {
            width: 160px;
            opacity: 0.85;
        }

        .status-box {
            margin-top: 30px;
            padding: 15px;
            background: #2d3748;
            color: white;
            text-align: center;
            border-radius: 6px;
        }

        /* SIGNATURES */
        .signatures-grid {
            margin-top: 5px;
            padding-top: 5px;
        }

        .sig-col {
            width: 48%;
            display: inline-block;
            vertical-align: top;
        }

        .sig-box {
            height: 60px;
            border-bottom: 1px solid #cbd5e0;
            margin-bottom: 5px;
        }

        .sig-box img {
            max-height: 55px;
        }
    </style>
</head>

<body>

    <?php
    $testItems = [
        'parafusos' => 'Parafusos externos?',
        'capinha' => 'Possui Capinha?',
        'botoes' => 'Botões clicam?',
        'gaveta_chip' => 'Gaveta, Chip e SD?',
        'conector_carga' => 'Telefone carrega?',
        'ligando' => 'Aparelho Liga?',
        'display_touch' => 'Display e Touch funcionam?',
        'wifi_bt' => 'Wi-Fi e Bluetooth funcionam?',
        'biometria' => 'Biometria e Face ID funcionam?',
        'microfones' => 'Microfones funcionam?',
        'alto_falante' => 'Alto Falantes funcionam?',
        'sinal_operadora' => 'Sinal de Rede?',
        'auricular' => 'Auricular funciona?',
        'sensor_prox' => 'Sensor Proximidade?',
        'vibracall' => 'Vibracall funciona?',
        'camera_tras' => 'Câmera Traseira?',
        'camera_front' => 'Câmera Frontal?',
        'botao_home' => 'Botão Home funciona?',
        'botao_power' => 'Botão Liga / Desliga?',
        'botao_vol' => 'Botões de Volume?',
        'flash' => 'Flash funciona?',
        'nfc' => 'NFC de Pagamento?',
        'conector_fone' => 'Conector de fone?',
        'true_tone' => 'True Tone?'
    ];

    $testsEntry = isset($entryData['tests']) ? json_decode($entryData['tests'], true) : [];
    $testsExit = isset($exitData['tests']) ? json_decode($exitData['tests'], true) : [];

    $aggregatedObs = [];
    if (!empty($entryData['observations'])) {
        $aggregatedObs[] = nl2br(htmlspecialchars($entryData['observations']));
    }

    $collectObs = function ($tests) use ($testItems, &$aggregatedObs) {
        if (!is_array($tests)) {
            return;
        }
        foreach ($testItems as $key => $label) {
            if (isset($tests[$key]) && is_array($tests[$key]) && !empty(trim($tests[$key]['obs'] ?? ''))) {
                $labelClean = str_replace('?', '', $label);
                $obsLine = "<strong>{$labelClean}:</strong> " . htmlspecialchars(trim($tests[$key]['obs']));
                if (!in_array($obsLine, $aggregatedObs)) {
                    $aggregatedObs[] = $obsLine;
                }
            }
        }
    };

    $collectObs($testsEntry);
    $collectObs($testsExit);

    $finalObservationsHtml = implode('<br><br>', $aggregatedObs);
    ?>

    <!-- SIDEBAR (RIGHT) -->
    <div class="sidebar">
        <!-- OS BADGE -->
        <div class="os-badge">
            <span class="title">Ordem de Serviço</span>
            <span class="number">#<?= $entryData['os_id'] ?? '—' ?></span>
        </div>
        <div style="height: 20px; line-height: 20px; font-size: 1px;">&nbsp;</div>

        <!-- BUDGETS PROPOSAL -->
        <?php
        $budgets = isset($entryData['budgets']) ? json_decode($entryData['budgets'], true) : [];
        if (!empty($budgets) && (count($budgets) > 1 || !empty($budgets[0]['method']) || !empty($budgets[0]['amount']))): ?>
        <div style="background: #ebf8ff; border: 1px solid #bee3f8; border-radius: 6px; padding: 12px; margin-bottom: 25px;">
            <div style="font-size: 9pt; font-weight: bold; color: #2b6cb0; margin-bottom: 8px; text-transform: uppercase; text-align: center; border-bottom: 1px solid #bee3f8; padding-bottom: 4px;">
                Proposta de Orçamento
            </div>
            <table style="width: 100%; border-collapse: collapse;">
                <?php foreach ($budgets as $bg): ?>
                    <?php if (!empty($bg['method']) || !empty($bg['amount'])): ?>
                    <tr>
                        <td style="padding: 3px 0; width: 55%; font-size: 8pt; font-weight: bold; color: #4a5568;">
                            <?= htmlspecialchars($bg['method'] ?? '') ?>
                        </td>
                        <td style="padding: 3px 0; width: 45%; font-size: 10pt; font-weight: bold; color: #2f855a; text-align: right;">
                            R$ <?= htmlspecialchars($bg['amount'] ?? '0,00') ?>
                        </td>
                    </tr>
                    <?php if (!empty($bg['obs'])): ?>
                    <tr>
                        <td colspan="2" style="padding: 0 0 6px 0; font-size: 7.5pt; font-style: italic; color: #718096; line-height: 1.1;">
                            <?= htmlspecialchars($bg['obs']) ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </table>
        </div>
        <?php endif; ?>
        <div style="height: 15px; line-height: 15px; font-size: 1px;">&nbsp;</div>

        <!-- SECURITY -->
        <?php if (!empty($entryData['password_text']) || (!empty($entryData['password_pattern']) && strpos($entryData['password_pattern'], 'data:image') === 0)): ?>
            <h2>Segurança</h2>
            <div class="security-card">
                <?php if (!empty($entryData['password_text'])): ?>
                    <div style="margin-bottom: 15px;">
                        <span class="label">Senha / PIN</span>
                        <div style="font-size: 14pt; font-weight: bold; color: #2d3748;"><?= htmlspecialchars((string) $entryData['password_text'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php
                $pattern = $entryData['password_pattern'] ?? '';
                if (!empty($pattern) && strpos($pattern, 'data:image') === 0): ?>
                    <div>
                        <img src="<?= $pattern ?>" class="pattern-lock">
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div style="height: 15px; line-height: 15px; font-size: 1px;">&nbsp;</div>

        <!-- PHYSICAL STATE -->
        <h2>Estado Físico</h2>
        <?php
        $phys = isset($entryData['physical_state']) ? json_decode($entryData['physical_state'], true) : [];
        $hasDamage = false;
        ?>
        <div class="damage-list">
            <?php if ($phys['tela_trincada'] ?? 0):
                $hasDamage = true; ?>
                <div class="damage-item critical">TELA TRINCADA</div>
            <?php endif; ?>
            <?php if ($phys['liquido'] ?? 0):
                $hasDamage = true; ?>
                <div class="damage-item critical">CONTATO COM LÍQUIDO</div>
            <?php endif; ?>
            <?php if ($phys['tampa_trincada'] ?? 0):
                $hasDamage = true; ?>
                <div class="damage-item warning">TAMPA TRASEIRA DANIFICADA</div>
            <?php endif; ?>
            <?php if ($phys['arranhoes'] ?? 0):
                $hasDamage = true; ?>
                <div class="damage-item warning">MARCAS DE USO / ARRANHÕES</div>
            <?php endif; ?>
            <?php if ($phys['botoes_ruins'] ?? 0):
                $hasDamage = true; ?>
                <div class="damage-item info">BOTÕES COM DEFEITO</div>
            <?php endif; ?>

            <?php if (!$hasDamage): ?>
                <div class="damage-item info" style="border-left-color: #48bb78; color: #2f855a;">NENHUMA AVARIA VISÍVEL
                </div>
            <?php endif; ?>
        </div>
        <div style="height: 15px; line-height: 15px; font-size: 1px;">&nbsp;</div>

        <!-- DIAGRAM -->
        <?php
        $phoneNew = FCPATH . 'assets/img/smartphone_new.png';
        if (! is_file($phoneNew)) {
            $phoneNew = FCPATH . 'Checklist 2.0/Checklist 2.0/assets/img/smartphone_new.png';
        }
        if (is_file($phoneNew)) :
        ?>
            <div class="device-visual">
                <span class="label">Mapeamento Visual</span>
                <img src="<?= htmlspecialchars($phoneNew, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div style="height: 15px; line-height: 15px; font-size: 1px;">&nbsp;</div>
        <?php endif; ?>

        <!-- OBSERVATIONS (Moved here in 3.0) -->
        <?php if (!empty($finalObservationsHtml)): ?>
            <div style="margin-top: 25px;">
                <span class="label" style="color: #a0aec0;">Observações Principais</span>
                <div
                    style="background: #fff; padding: 10px; border-radius: 6px; font-size: 8.5pt; color: #4a5568; border: 1px solid #e2e8f0; word-wrap: break-word; overflow-wrap: break-word;">
                    <?= $finalObservationsHtml ?>
                </div>
            </div>
        <?php endif; ?>
        <div style="height: 15px; line-height: 15px; font-size: 1px;">&nbsp;</div>

        <!-- RETURN STATUS -->
        <?php if (!empty($exitData['return_status'])):
            $retMap = [
                'orcamento_aprovado' => 'Orçamento Aprovado',
                'reprovado' => 'Reprovado',
                'sem_conserto' => 'Sem Conserto',
            ];
            $retTxt = $retMap[$exitData['return_status']] ?? str_replace('_', ' ', (string) $exitData['return_status']);
            ?>
            <div class="status-box">
                <span class="label" style="color: #a0aec0;">Status Final</span>
                <div style="font-size: 12pt; font-weight: bold; text-transform: uppercase; margin-top: 5px;">
                    <?= htmlspecialchars($retTxt, ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- MAIN CONTENT (LEFT) -->
    <div class="main-content">
        <!-- HEADER -->
        <h1>Checklist Técnico</h1>

        <!-- INFO GRID -->
        <div style="margin-bottom: 14px; width: 100%;">
            <h2 style="margin-top:0; color:#2d3748; border-bottom: 2px solid #319795; padding-bottom:3px; margin-bottom: 6px; font-size:11pt; width: 90%;">CLIENTE</h2>

            <div style="margin-bottom: 4px; font-size: 9pt;">
                <span style="color: #718096; text-transform: uppercase; font-size: 8pt; font-weight: bold;">Nome Completo:</span>
                <span style="font-weight: bold; color: #1a202c; margin-left: 3px;"><?= htmlspecialchars((string) (($entryData['client_name'] ?? '') ?: '—'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div style="margin-bottom: 4px; font-size: 9pt;">
                <span style="color: #718096; text-transform: uppercase; font-size: 8pt; font-weight: bold;">Contato:</span>
                <span style="font-weight: bold; color: #1a202c; margin-left: 3px;"><?= htmlspecialchars((string) (!empty($entryData['contact']) ? $entryData['contact'] : '—'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <?php if (!empty($entryData['instagram'])): ?>
                <div style="margin-bottom: 6px; font-size: 9pt;">
                    <span style="color: #718096; text-transform: uppercase; font-size: 8pt; font-weight: bold;">Instagram:</span>
                    <span style="font-weight: bold; color: #1a202c; margin-left: 3px;"><?= htmlspecialchars((string) $entryData['instagram'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <h2 style="margin-top:12px; color:#2d3748; border-bottom: 2px solid #319795; padding-bottom:3px; margin-bottom: 6px; font-size:11pt; width: 90%;">DISPOSITIVO</h2>

            <div style="margin-bottom: 4px; font-size: 9pt;">
                <span style="color: #718096; text-transform: uppercase; font-size: 8pt; font-weight: bold;">Modelo:</span>
                <span style="font-weight: bold; color: #1a202c; margin-left: 3px;"><?= htmlspecialchars((string) (($entryData['device_model'] ?? $entryData['model'] ?? '') ?: '—'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div style="margin-bottom: 6px; font-size: 9pt;">
                <span style="color: #718096; text-transform: uppercase; font-size: 8pt; font-weight: bold;">IMEI:</span>
                <span style="font-weight: bold; color: #1a202c; margin-left: 3px;"><?= htmlspecialchars((string) (!empty($entryData['imei_entry']) ? $entryData['imei_entry'] : (!empty($entryData['imei']) ? $entryData['imei'] : '—')), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>

        <!-- CHECKLIST -->
        <table class="checklist-table">
            <thead>
                <tr>
                    <th width="54%">Itens Verificados</th>
                    <th width="23%" class="table-center">Entrada</th>
                    <th width="23%" class="table-center">Saída</th>
                </tr>
            </thead>
            <tbody>
                <?php
                foreach ($testItems as $key => $label):
                    $v1 = $testsEntry[$key] ?? '-';
                    $v2 = $testsExit[$key] ?? '-';

                    $parseTest = function ($val) {
                        if (is_array($val)) {
                            return [$val['status'] ?? '-', $val['obs'] ?? ''];
                        }
                        return [$val, ''];
                    };

                    list($status1, $obs1) = $parseTest($v1);
                    list($status2, $obs2) = $parseTest($v2);

                    // Helper to format status
                    $format = function ($v) {
                        $v_lower = mb_strtolower(trim($v));
                        $text = '-';
                        $class = 'status-na'; // Default gray

                        if (in_array($v_lower, ['sim', 's', 'yes', 'ok'])) {
                            $text = $v;
                            $class = 'status-sim';
                        } elseif (in_array($v_lower, ['não', 'nao', 'n', 'no'])) {
                            $text = $v;
                            $class = 'status-nao';
                        } elseif ($v_lower === '+/-') {
                            $text = $v;
                            $class = 'status-warning';
                        } elseif (in_array($v_lower, ['-', 'na', 'n/a', '', 'n pos', 'não possui', 'nao possui', 'n ver', 'não verificado', 'nao verificado'])) {
                            $text = strtoupper($v);
                            if ($v_lower == '-' || $v_lower == '') {
                                $text = 'NÃO VERIFICADO';
                            }
                            if ($v_lower == 'n pos') {
                                $text = 'NÃO POSSUI';
                            }
                            if ($v_lower == 'n ver') {
                                $text = 'NÃO VERIFICADO';
                            }
                            $class = 'status-na';
                        } else {
                            $text = strtoupper($v);
                            $class = 'status-na';
                        }
                        return [$text, $class];
                    };

                    list($t1, $c1) = $format($status1);
                    list($t2, $c2) = $format($status2);
                    ?>
                    <tr>
                        <td><?= $label ?></td>
                        <td class="table-center">
                            <span class="check-status <?= $c1 ?>"><?= $t1 ?></span>
                        </td>
                        <td class="table-center">
                            <span class="check-status <?= $c2 ?>"><?= $t2 ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- BATTERY HEALTH (Relocated) -->
        <div style="margin-top: 12px; padding: 9px; border: 1px solid #e2e8f0; border-radius: 4px; width: 65%;">
            <span class="label" style="display:inline-block; width: 120px;">Saúde da Bateria:</span>
            <span class="value" style="font-size: 10pt;">
                <?= htmlspecialchars((string) (($entryData['battery_health'] ?? '') ?: '—'), ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>


        <div style="margin-top: 5px; font-size: 8pt; color: #555; line-height: 1.3; width: 380px; overflow: hidden;">
            <p style="font-weight: bold; margin-bottom: 5px; text-transform: uppercase;">Termos de Responsabilidade e
                Ciência</p>
            <ol style="margin: 0; padding-left: 15px;">
                <li style="margin-bottom: 3px;"><strong>Aparelhos Inoperantes:</strong> A assistência não se
                    responsabiliza por
                    defeitos ocultos (ex: câmeras, rede, biometria) detectados somente após a
                    inicialização ou reparo do setor principal.</li>
                <li style="margin-bottom: 3px;"><strong>Retirada e Pagamento:</strong> A entrega do aparelho está
                    condicionada ao pagamento integral do valor aprovado. Não realizamos a liberação do equipamento sem
                    a
                    quitação do serviço.</li>
                <li style="margin-bottom: 3px;"><strong>Prazos:</strong> Após o aviso de conclusão, o cliente tem 90
                    dias
                    para a retirada. Decorrido esse prazo, o objeto será considerado abandonado (Art. 1.275, III, Código
                    Civil).</li>
            </ol>
            <p style="margin-top: 2px; margin-bottom: 2px; font-style: italic;">As presentes assinaturas confirmam a
                ciência dos termos
                acima:</p>
        </div>

        <!-- SIGNATURES -->
        <?php
        $sigClient = Checklists_model::sanitizePatternDataUri(($exitData['client_signature'] ?? '') ?: ($entryData['client_signature'] ?? ''));
        $sigTech = Checklists_model::sanitizePatternDataUri(($exitData['technician_signature'] ?? '') ?: ($entryData['technician_signature'] ?? ''));
        ?>
        <div class="signatures-grid" style="margin-top: 8px; padding-top: 4px;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="width: 48%; vertical-align: bottom; text-align: center;">
                        <div class="sig-box" style="height: 48px; margin-bottom: 3px; text-align: center;">
                            <?php if ($sigClient !== ''): ?>
                                <img src="<?= $sigClient ?>" style="max-height: 44px; max-width: 100%;">
                            <?php endif; ?>
                        </div>
                        <span class="label" style="text-align: center;">Assinatura do Cliente</span>
                    </td>
                    <td style="width: 4%;"></td>
                    <td style="width: 48%; vertical-align: bottom; text-align: center;">
                        <div class="sig-box" style="height: 48px; margin-bottom: 3px; text-align: center;">
                            <?php if ($sigTech !== ''): ?>
                                <img src="<?= $sigTech ?>" style="max-height: 44px; max-width: 100%;">
                            <?php endif; ?>
                        </div>
                        <span class="label" style="text-align: center;">Assinatura do Técnico</span>
                    </td>
                </tr>
            </table>
        </div>

        <div style="margin-top: 10px; font-size: 7pt; color: #cbd5e0; text-align: center;">
            <?= date('d/m/Y H:i') ?>
        </div>
    </div>
</body>

</html>
