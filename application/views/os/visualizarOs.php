<link href="<?= base_url('assets/css/custom.css'); ?>" rel="stylesheet">
<style>
    .os-view-wrap,
    .os-view-wrap * {
        box-sizing: border-box;
    }
    .os-view-wrap .table-responsive {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .os-view-sections-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin: 12px 0 14px;
        width: 100%;
    }
    .os-view-section-card {
        min-width: 0;
        border: 1px solid rgba(148, 163, 184, 0.32);
        border-radius: 8px;
        background: rgba(148, 163, 184, 0.05);
        padding: 10px 12px;
    }
    .os-view-section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 6px;
        padding-bottom: 6px;
        margin-bottom: 8px;
        border-bottom: 1px solid rgba(148, 163, 184, 0.22);
    }
    .os-view-section-title {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .os-view-section-edit {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 5px;
        border: 1px solid rgba(14, 165, 233, 0.38);
        background: rgba(14, 165, 233, 0.1);
        color: #0284c7 !important;
        font-size: 11px;
        font-weight: 700;
        text-decoration: none !important;
        line-height: 1.3;
    }
    .os-view-section-edit:hover {
        background: rgba(14, 165, 233, 0.2);
    }
    .os-view-section-body {
        font-size: 13px;
        line-height: 1.45;
        overflow-wrap: anywhere;
    }
    .os-view-section-empty {
        font-style: italic;
        opacity: 0.65;
    }
    .os-view-model-row td {
        background: #f8fafc;
        border-left: 4px solid #48C0C0;
        color: #0f172a;
    }
    .os-view-model-row b {
        color: #0f766e;
    }
    .os-view-wrap.is-dark .os-view-model-row td {
        background: rgba(72, 192, 192, 0.12);
        border-left-color: #48C0C0;
        color: #f1f5f9;
    }
    .os-view-wrap.is-dark .os-view-model-row b {
        color: #5eead4;
    }
    .os-view-agendamento-row td {
        background: #f8fafc;
        border-left: 4px solid #0284c7;
    }
    .os-view-wrap.is-dark #printOs,
    .os-view-wrap.is-dark .invoice-content,
    .os-view-wrap.is-dark .invoice-content p,
    .os-view-wrap.is-dark .invoice-content span,
    .os-view-wrap.is-dark .invoice-content li {
        color: #e2e8f0;
    }
    .os-view-wrap.is-dark .invoice-content h3,
    .os-view-wrap.is-dark .invoice-content h4,
    .os-view-wrap.is-dark .invoice-content h5,
    .os-view-wrap.is-dark .invoice-content b,
    .os-view-wrap.is-dark .invoice-content strong {
        color: #f8fafc;
    }
    .os-view-wrap.is-dark .invoice-content .table th {
        background: #273043 !important;
        color: #f8fafc !important;
        border-color: #364158 !important;
    }
    .os-view-wrap.is-dark .invoice-content .table td {
        color: #e2e8f0 !important;
        border-color: #364158 !important;
        background-color: transparent;
    }
    .os-view-wrap.is-dark .os-view-section-card {
        background: #1e2433;
        border-color: #364158;
    }
    .os-view-wrap.is-dark .os-view-section-head {
        border-bottom-color: #364158;
    }
    .os-view-wrap.is-dark .os-view-section-title {
        color: #f8fafc;
    }
    .os-view-wrap.is-dark .os-view-section-body {
        color: #e2e8f0;
    }
    .os-view-wrap.is-dark .os-view-section-empty {
        color: #94a3b8;
        opacity: 1;
    }
    .os-view-wrap.is-dark .os-view-section-edit {
        color: #38bdf8 !important;
        background: rgba(56, 189, 248, 0.14);
        border-color: rgba(56, 189, 248, 0.35);
    }
    .os-view-wrap.is-dark .os-view-agendamento-row td {
        background: rgba(2, 132, 199, 0.16) !important;
        border-left-color: #38bdf8;
        color: #e2e8f0 !important;
    }
    .os-view-wrap.is-dark .muted {
        color: #94a3b8 !important;
    }
    @media (max-width: 680px) {
        .os-view-sections-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
</style>
<?php $isDarkOsView = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true); ?>
<div class="row-fluid os-view-wrap<?= $isDarkOsView ? ' is-dark' : '' ?>" style="margin-top: 0">
    <div class="span12">
        <div class="widget-box">
            <div class="widget-title" style="margin: 10px 0 0">
                <div class="buttons">
                    <?php if ($editavel) {
                        echo '<a title="Editar OS" class="button btn btn-mini btn-success" href="' . base_url() . 'index.php/os/editar/' . $result->idOs . '">
                            <span class="button__icon"><i class="bx bx-edit"></i> </span> <span class="button__text">Editar</span>
                        </a>';
                    } ?>

                    <div class="button-container">
                        <a target="_blank" title="Imprimir Ordem de Serviço" class="button btn btn-mini btn-inverse"> <span class="button__icon"><i class="bx bx-printer"></i></span><span class="button__text">Imprimir</span></a>
                        <div class="cascading-buttons">
                            <a target="_blank" title="Impressão em Papel A4" class="button btn btn-mini btn-inverse" href="<?php echo site_url() ?>/os/imprimir/<?php echo $result->idOs; ?>">
                                <span class="button__icon"><i class='bx bx-file'></i></span> <span class="button__text">Papel A4</span>
                            </a>
                            <a target="_blank" title="Impressão Cupom Não Fical" class="button btn btn-mini btn-inverse" href="<?php echo site_url() ?>/os/imprimirTermica/<?php echo $result->idOs; ?>">
                                <span class="button__icon"><i class='bx bx-receipt'></i></span> <span class="button__text">Cupom 80mm</span>
                            </a>
                            <?php if ($result->garantias_id) { ?>
                                <a target="_blank" title="Imprimir Termo de Garantia" class="button btn btn-mini btn-inverse" href="<?php echo site_url() ?>/garantias/imprimirGarantiaOs/<?php echo $result->idOs; ?>">
                                    <span class="button__icon"><i class="bx bx-paperclip"></i></span> <span class="button__text">Termo Garantia</span>
                                </a>
                            <?php } ?>
                            <?php if (! empty($checklists_os)) { ?>
                                <a target="_blank" title="Imprimir Checklist PDF" class="button btn btn-mini btn-inverse" href="<?php echo site_url('checklists/pdf?os_id=' . $result->idOs); ?>">
                                    <span class="button__icon"><i class="bx bx-check-shield"></i></span> <span class="button__text">Checklist PDF</span>
                                </a>
                            <?php } ?>
                        </div>
                    </div>

                    <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
                        $this->load->model('os_model');
                        $zapnumber = preg_replace("/[^0-9]/", "", $result->celular_cliente);
                        $troca = [$result->nomeCliente, $result->idOs, $result->status, 'R$ ' . ($result->desconto != 0 && $result->valor_desconto != 0 ? number_format($result->valor_desconto, 2, ',', '.') : number_format($totalProdutos + $totalServico, 2, ',', '.')), strip_tags($result->descricaoProduto), ($emitente ? $emitente->nome : ''), ($emitente ? $emitente->telefone : ''), strip_tags($result->observacoes), strip_tags($result->defeito), strip_tags($result->laudoTecnico), date('d/m/Y', strtotime($result->dataFinal)), date('d/m/Y', strtotime($result->dataInicial)), $result->garantia . ' dias'];
                        $texto_de_notificacao = $this->os_model->criarTextoWhats($texto_de_notificacao, $troca);
                        if (!empty($zapnumber)) {
                            echo '<a title="Enviar Por WhatsApp" class="button btn btn-mini btn-success" id="enviarWhatsApp" target="_blank" href="https://api.whatsapp.com/send?phone=55' . $zapnumber . '&text=' . $texto_de_notificacao . '">
                                <span class="button__icon"><i class="bx bxl-whatsapp"></i></span> <span class="button__text">WhatsApp</span>
                            </a>';
                        }
                    } ?>

                    <a title="Enviar OS por E-mail" class="button btn btn-mini btn-warning" href="<?php echo site_url() ?>/os/enviar_email/<?php echo $result->idOs; ?>">
                        <span class="button__icon"><i class="bx bx-envelope"></i></span> <span class="button__text">via E-mail</span>
                    </a>

                    <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'aOs')) :
                        $dataOsIniView = !empty($result->dataInicial) ? date('d/m/Y', strtotime($result->dataInicial)) : '';
                        $dataOsFimView = !empty($result->dataFinal) ? date('d/m/Y', strtotime($result->dataFinal)) : '';
                        $dataOsOrigemView = $dataOsIniView . ($dataOsFimView !== '' && $dataOsFimView !== $dataOsIniView ? (' a ' . $dataOsFimView) : '');
                    ?>
                        <a href="javascript:void(0);" role="button" class="button btn btn-mini btn-info btn-copiar-os" data-id="<?= (int) $result->idOs ?>" data-cliente="<?= htmlspecialchars((string) $result->nomeCliente, ENT_QUOTES, 'UTF-8') ?>" data-data-origem="<?= htmlspecialchars($dataOsOrigemView, ENT_QUOTES, 'UTF-8') ?>" title="Copiar O.S.">
                            <span class="button__icon"><i class="bx bx-copy"></i></span> <span class="button__text">Copiar</span>
                        </a>
                    <?php endif; ?>

                    <a href="#modal-gerar-pagamento" id="btn-forma-pagamento" role="button" data-toggle="modal" class="button btn btn-mini btn-primary">
                        <span class="button__icon"><i class='bx bx-dollar'></i></span><span class="button__text">Gerar Pagamento</span>
                    </a>

                    <?php if ($qrCode): ?>
                        <a href="#modal-pix" id="btn-pix" role="button" data-toggle="modal" class="button btn btn-mini btn-info">
                            <span class="button__icon"><i class='bx bx-qr'></i></span><span class="button__text">Chave PIX</span>
                        </a>
                    <?php endif ?>
                </div>
            </div>
            <div class="widget-content" id="printOs">
                <div class="invoice-content">
                    <div class="invoice-head" style="margin-bottom: 0; margin-top:-30px">
                        <table class="table table-condensed">
                            <tbody>
                                <?php if ($emitente == null) { ?>
                                    <tr>
                                        <td colspan="3" class="alert">Você precisa configurar os dados do emitente. >>><a href="<?php echo base_url(); ?>index.php/mapos/emitente">Configurar <<< </a></td>
                                    </tr>
                                <?php } ?>
                                <h3><i class='bx bx-file'></i> Ordem de Serviço #<?php echo sprintf('%04d', $result->idOs) ?></h3>
                            </tbody>
                        </table>
                        <table class="table table-condensend">
                            <tbody>
                                <tr>
                                    <td style="width: 60%; padding-left: 0">
                                        <span>
                                            <h5><b>CLIENTE</b></h5>
                                            <span><i class='bx bxs-business'></i> <b><?php echo $result->nomeCliente ?></b></span><br />
                                            <?php if (!empty($result->celular_cliente) || !empty($result->telefone_cliente) || !empty($result->contato_cliente)): ?>
                                                <span><i class='bx bxs-phone'></i>
                                                    <?= !empty($result->contato_cliente) ? $result->contato_cliente . ' ' : "" ?>
                                                    <?php if ($result->celular_cliente == $result->telefone_cliente) { ?>
                                                        <?= $result->celular_cliente ?>
                                                    <?php } else { ?>
                                                        <?= !empty($result->telefone_cliente) ? $result->telefone_cliente : "" ?>
                                                        <?= !empty($result->celular_cliente) && !empty($result->telefone_cliente) ? ' / ' : "" ?>
                                                        <?= !empty($result->celular_cliente) ? $result->celular_cliente : "" ?>
                                                    <?php } ?>
                                                </span></br>
                                            <?php endif; ?>
                                            <?php
                                            $retorno_end = array_filter([$result->rua, $result->numero, $result->complemento, $result->bairro . ' - ']);
                                            $endereco = implode(', ', $retorno_end);
                                            echo '<i class="fas fa-map-marker-alt"></i> ';
                                            if (!empty($endereco)) {
                                                echo $endereco;
                                            }
                                            if (!empty($result->cidade) || !empty($result->estado) || !empty($result->cep)) {
                                                echo "<span> {$result->cep}, {$result->cidade}/{$result->estado}</span><br>";
                                            }
                                            ?>
                                            <?php if (!empty($result->email)): ?>
                                                <span><i class="fas fa-envelope"></i>
                                                    <?php echo $result->email ?></span><br>
                                            <?php endif; ?>
                                        </span>
                                    </td>
                                    <td style="width: 40%; padding-left: 0">
                                        <ul>
                                            <li>
                                                <span>
                                                    <h5><b>RESPONSÁVEL</b></h5>
                                                </span>
                                                <span><b><i class="fas fa-user"></i>
                                                        <?php echo $result->nome ?></b></span><br />
                                                <span><i class="fas fa-phone"></i>
                                                    <?php echo $result->telefone_usuario ?></span><br />
                                                <span><i class="fas fa-envelope"></i>
                                                    <?php echo $result->email_usuario ?></span>
                                            </li>
                                        </ul>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                    </div>

                    <div style="margin-top: 0; padding-top: 0">
                        <div class="table-responsive">
                        <table class="table table-condensed">
                            <tbody>
                                <?php if ($result->dataInicial != null) { ?>
                                    <tr>
                                        <td>
                                            <b>STATUS OS: </b><br>
                                            <?php echo $result->status ?>
                                        </td>

                                        <td>
                                            <b>DATA INICIAL: </b><br>
                                            <?php echo date('d/m/Y', strtotime($result->dataInicial)); ?>
                                        </td>

                                        <td>
                                            <b>DATA FINAL: </b><br>
                                            <?php echo $result->dataFinal ? date('d/m/Y', strtotime($result->dataFinal)) : ''; ?>
                                        </td>

                                        <td>
                                            <?php if ($result->garantia) { ?>
                                                <b>GARANTIA: </b><br><?php echo $result->garantia . ' dias'; ?>
                                            <?php } ?>
                                        </td>

                                        <?php if (in_array($result->status, ['Finalizado', 'Faturado', 'Orçamento', 'Aberto'])): ?>
                                            <td>
                                                <b>VENC. DA GARANTIA:</b><br>
                                                <?= dateInterval($result->dataFinal, $result->garantia); ?>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php } ?>

                                <?php if (! empty($result->modelo_aparelho)) : ?>
                                    <tr class="os-view-model-row">
                                        <td colspan="5">
                                            <b><i class="bx bx-mobile-alt"></i> MODELO DO APARELHO: </b>
                                            <span><?= htmlspecialchars((string) $result->modelo_aparelho, ENT_QUOTES, 'UTF-8'); ?></span>
                                        </td>
                                    </tr>
                                <?php endif; ?>

                                <?php if (! empty($result->agendamento_inicio) && ! empty($result->agendamento_fim)) : ?>
                                    <tr class="os-view-agendamento-row">
                                        <td colspan="5">
                                            <b><i class="bx bx-time-five"></i> AGENDAMENTO MARCADO: </b>
                                            <?= date('d/m/Y H:i', strtotime($result->agendamento_inicio)); ?>
                                            até
                                            <?= date('d/m/Y H:i', strtotime($result->agendamento_fim)); ?>
                                            <?php if (! empty($result->agendamento_obs)) : ?>
                                                — <span class="muted"><?= htmlspecialchars($result->agendamento_obs, ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php endif; ?>
                                            <?php if (! empty($agendamento_google_url)) : ?>
                                                <a href="<?= htmlspecialchars($agendamento_google_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="button btn btn-mini btn-info" style="display:inline-flex;align-items:center;min-width:0;width:auto;height:28px;margin:2px 0 2px 8px;padding:0;vertical-align:middle;text-decoration:none;">
                                                    <span class="button__icon" style="height:100%;padding:0 7px;font-size:14px;"><i class="bx bxl-google"></i></span>
                                                    <span class="button__text2" style="height:100%;padding:0 9px;font-size:12px;">Google Agenda</span>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>

                                <?php if ($result->garantias_id != null) { ?>
                                    <tr>
                                        <td colspan="5">
                                            <strong>TERMO DE GARANTIA </strong><br>
                                            <?php echo htmlspecialchars_decode($result->textoGarantia) ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        </div>

                        <?php
                        $osSecoesFixas = [
                            ['campo' => 'descricaoProduto', 'titulo' => 'Descrição Produto/Serviço', 'html' => $result->descricaoProduto ?? ''],
                            ['campo' => 'defeito', 'titulo' => 'Defeito Apresentado', 'html' => $result->defeito ?? ''],
                            ['campo' => 'observacoes', 'titulo' => 'Observações', 'html' => $result->observacoes ?? ''],
                            ['campo' => 'laudoTecnico', 'titulo' => 'Laudo Técnico', 'html' => $result->laudoTecnico ?? ''],
                        ];
                        ?>
                        <div class="os-view-sections-grid">
                            <?php foreach ($osSecoesFixas as $sec) :
                                $conteudoHtml = htmlspecialchars_decode((string) $sec['html']);
                                $vazioSecao = trim(strip_tags($conteudoHtml)) === '';
                                ?>
                                <div class="os-view-section-card" data-os-section="<?= htmlspecialchars($sec['campo'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <div class="os-view-section-head">
                                        <span class="os-view-section-title"><?= htmlspecialchars($sec['titulo'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php if ($editavel) : ?>
                                            <a class="os-view-section-edit" href="<?= site_url('os/editar/' . (int) $result->idOs . '#' . $sec['campo']); ?>">
                                                <i class="bx bx-edit-alt"></i> <?= $vazioSecao ? 'Preencher' : 'Editar'; ?>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                    <div class="os-view-section-body">
                                        <?php if ($vazioSecao) : ?>
                                            <span class="os-view-section-empty">Não informado.</span>
                                        <?php else : ?>
                                            <?= $conteudoHtml; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php $this->load->view('vendedores/partials/comissao_movimento_box', [
                            'modo' => 'view',
                            'origem' => 'os',
                            'doc' => $result ?? null,
                            'resumo_comissao' => $resumo_comissao ?? [],
                            'permitir_ajuste_comissao' => false,
                            'abater_lucro_comissao' => ! isset($abater_lucro_comissao) || ! empty($abater_lucro_comissao),
                        ]); ?>

                        <?php if ($anotacoes != null) { ?>
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Anotação</th>
                                        <th>Data/Hora</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($anotacoes as $a) {
                                        echo '<tr>';
                                        echo '<td>' . $a->anotacao . '</td>';
                                        echo '<td>' . date('d/m/Y H:i:s', strtotime($a->data_hora)) . '</td>';
                                        echo '</tr>';
                                    }
                                    if (!$anotacoes) {
                                        echo '<tr><td colspan="2">Nenhuma anotação cadastrada</td></tr>';
                                    } ?>
                                </tbody>
                            </table>
                        <?php } ?>

                        <?php if ($anexos != null) { ?>
                            <table class="table table-bordered table-condensed">
                                <thead>
                                    <tr>
                                        <th>Anexo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <th colspan="5">
                                        <?php foreach ($anexos as $a) {
                                            if ($a->thumb == null) {
                                                $thumb = base_url() . 'assets/img/icon-file.png';
                                                $link = base_url() . 'assets/img/icon-file.png';
                                            } else {
                                                $thumb = $a->url . '/thumbs/' . $a->thumb;
                                                $link = $a->url . '/' . $a->anexo;
                                            }
                                            echo '<div class="span3" style="min-height: 150px; margin-left: 0"><a style="min-height: 150px;" href="#modal-anexo" imagem="' . $a->idAnexos . '" link="' . $link . '" role="button" class="btn anexo span12" data-toggle="modal"><img src="' . $thumb . '" alt=""></a></div>';
                                        } ?>
                                    </th>
                                </tbody>
                            </table>
                        <?php } ?>

                        <?php if ($produtos != null) { ?>
                            <?php $temDescProdView = item_desconto_total($produtos) > 0; ?>
                            <br />
                            <div class="table-responsive">
                            <table class="table table-bordered table-condensed" id="tblProdutos">
                                <thead>
                                    <tr>
                                        <th>PRODUTO</th>
                                        <th>QTD</th>
                                        <th>UNT</th>
                                        <?php if ($temDescProdView) { ?><th>DESC.</th><?php } ?>
                                        <th>SUBTOTAL</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($produtos as $p) {
                                        $precoUnit = (float) ($p->preco ?: $p->precoVenda);
                                        $subProd = item_valor_liquido($p);
                                        $descProdTxt = item_desconto_texto($p);
                                        echo '<tr>';
                                        echo '<td>' . $p->descricao . '</td>';
                                        echo '<td>' . $p->quantidade . '</td>';
                                        echo '<td>R$ ' . number_format($precoUnit, 2, ',', '.') . '</td>';
                                        if ($temDescProdView) {
                                            echo '<td>' . ($descProdTxt !== '' ? htmlspecialchars($descProdTxt, ENT_QUOTES, 'UTF-8') : '—') . '</td>';
                                        }
                                        echo '<td>R$ ' . number_format($subProd, 2, ',', '.') . '</td>';
                                        echo '</tr>';
                                    } ?>
                                    <tr>
                                        <td></td>
                                        <td colspan="<?= $temDescProdView ? 3 : 2; ?>" style="text-align: right"><strong>TOTAL:</strong></td>
                                        <td><strong>R$ <?php echo number_format($totalProdutos, 2, ',', '.'); ?></strong>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            </div>
                        <?php } ?>
                        <?php if ($servicos != null) { ?>
                            <?php $temDescServView = item_desconto_total($servicos) > 0; ?>
                            <div class="table-responsive">
                            <table class="table table-bordered table-condensed">
                                <thead>
                                    <tr>
                                        <th>SERVIÇO</th>
                                        <th>QTD</th>
                                        <th>UNT</th>
                                        <?php if ($temDescServView) { ?><th>DESC.</th><?php } ?>
                                        <th>SUBTOTAL</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php setlocale(LC_MONETARY, 'en_US');
                                    foreach ($servicos as $s) {
                                        $preco = (float) ($s->preco ?: $s->precoVenda);
                                        $subtotal = item_valor_liquido($s);
                                        $descServTxt = item_desconto_texto($s);
                                        echo '<tr>';
                                        echo '<td>' . $s->nome . '</td>';
                                        echo '<td>' . ($s->quantidade ?: 1) . '</td>';
                                        echo '<td>R$ ' . number_format($preco, 2, ',', '.') . '</td>';
                                        if ($temDescServView) {
                                            echo '<td>' . ($descServTxt !== '' ? htmlspecialchars($descServTxt, ENT_QUOTES, 'UTF-8') : '—') . '</td>';
                                        }
                                        echo '<td>R$ ' . number_format($subtotal, 2, ',', '.') . '</td>';
                                        echo '</tr>';
                                    } ?>
                                    <tr>
                                        <td colspan="<?= $temDescServView ? 4 : 3; ?>" style="text-align: right"><strong>TOTAL:</strong></td>
                                        <td><strong>R$ <?php echo number_format($totalServico, 2, ',', '.'); ?></strong>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            </div>
                        <?php } ?>
                        <div class="table-responsive">
                        <table class="table table-bordered table-condensed">
                            <?php if ($totalProdutos != 0 || $totalServico != 0) {
                                if ($result->valor_desconto != 0) {
                                    echo "<td>";
                                    echo "<h4 style='text-align: right'>SUBTOTAL: R$ " . number_format($totalProdutos + $totalServico, 2, ',', '.') . "</h4>";
                                    echo $result->valor_desconto != 0 ? "<h4 style='text-align: right'>DESCONTO: R$ " . number_format($result->valor_desconto != 0 ? $result->valor_desconto - ($totalProdutos + $totalServico) : 0.00, 2, ',', '.') . "</h4>" : "";
                                    echo "<h4 style='text-align: right'>TOTAL: R$ " . number_format($result->valor_desconto, 2, ',', '.') . "</h4>";
                                    echo "</td>";
                                } else {
                                    echo "<td>";
                                    echo "<h4 style='text-align: right'>TOTAL: R$ " . number_format($totalProdutos + $totalServico, 2, ',', '.') . "</h4>";
                                    echo "</td>";
                                }
                            } ?>
                        </table>
                        </div>
                        <?php $this->load->view('vendas/partials/itens_cancelados', ['itens_cancelados' => $itens_cancelados ?? [], 'modo' => 'tela']); ?>
                        <div style="margin-top: 14px; border: 1px solid rgba(148, 163, 184, 0.28); border-radius: 10px;">
                            <?php $this->load->view('os/partials/historico_status'); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $modalGerarPagamento ?>

<!-- Modal visualizar anexo -->
<div id="modal-anexo" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
    aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">x</button>
        <h3 id="myModalLabel">Visualizar Anexo</h3>
    </div>
    <div class="modal-body">
        <div class="span12" id="div-visualizar-anexo" style="text-align: center">
            <div class='progress progress-info progress-striped active'>
                <div class='bar' style='width: 100%'></div>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button class="btn" data-dismiss="modal" aria-hidden="true">Fechar</button>
        <a href="" id-imagem="" class="btn btn-inverse" id="download">Download</a>
        <a href="" link="" class="btn btn-danger" id="excluir-anexo">Excluir Anexo</a>
    </div>
</div>

<!-- Modal PIX -->
<div id="modal-pix" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
    aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">x</button>
        <h3 id="myModalLabel">Pagamento via PIX</h3>
    </div>
    <div class="modal-body">
        <div class="span12" id="div-pix" style="text-align: center">
            <td style="width: 15%; padding: 0;text-align:center;">
                <img src="<?php echo base_url(); ?>assets/img/logo_pix.png" alt="QR Code de Pagamento" /></br>
                <img id="qrCodeImage" width="50%" src="<?= $qrCode ?>" alt="QR Code de Pagamento" /></br>
                <?php echo '<span>Chave PIX: ' . $chaveFormatada . '</span>'; ?></br>
                <?php if ($totalProdutos != 0 || $totalServico != 0) {
                    if ($result->valor_desconto != 0) {
                        echo "Valor Total: R$ " . number_format($result->valor_desconto, 2, ',', '.');
                    } else {
                        echo "Valor Total: R$ " . number_format($totalProdutos + $totalServico, 2, ',', '.');
                    }
                } ?>
            </td>
        </div>
    </div>
    <div class="modal-footer">
        <?php if (!empty($zapnumber)) {
            echo "<button id='pixWhatsApp' class='btn btn-success' data-dismiss='modal' aria-hidden='true' style='color: #FFF'><i class='bx bxl-whatsapp'></i> WhatsApp</button>";
        } ?>
        <button class="btn btn-primary" id="copyButton" style="margin:5px; color: #FFF"><i class="fas fa-copy"></i> Copia e Cola</button>
        <button class="btn btn-danger" data-dismiss="modal" aria-hidden="true" style="color: #FFF">Fechar</button>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        $(document).on('click', '.anexo', function(event) {
            event.preventDefault();
            var link = $(this).attr('link');
            var id = $(this).attr('imagem');
            var url = '<?php echo base_url(); ?>index.php/os/excluirAnexo/';
            $("#div-visualizar-anexo").html('<img src="' + link + '" alt="">');
            $("#excluir-anexo").attr('link', url + id);
            $("#download").attr('href', "<?php echo base_url(); ?>index.php/os/downloadanexo/" + id);

        });

        $(document).on('click', '#excluir-anexo', function(event) {
            event.preventDefault();

            var link = $(this).attr('link');
            var idOS = "<?php echo $result->idOs; ?>"

            $('#modal-anexo').modal('hide');
            $("#divAnexos").html("<div class='progress progress-info progress-striped active'><div class='bar' style='width: 100%'></div></div>");

            $.ajax({
                type: "POST",
                url: link,
                dataType: 'json',
                data: "idOs=" + idOS,
                success: function(data) {
                    if (data.result == true) {
                        $("#divAnexos").load("<?php echo current_url(); ?> #divAnexos");
                    } else {
                        swal({
                            type: "error",
                            title: "Atenção",
                            text: data.mensagem
                        });
                    }
                }
            });
        });
    });

    var maposPixPayloadOs = <?= json_encode((string) ($pixCopiaECola ?? '')); ?>;

    function copiarPixOsParaClipboard(texto) {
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
        if (maposPixPayloadOs) {
            copiarPixOsParaClipboard(maposPixPayloadOs).then(function() {
                $('#modal-pix').modal('hide');
                swal({
                    type: "success",
                    title: "Sucesso!",
                    text: "Código PIX copiado com sucesso!",
                    icon: "success",
                    timer: 2500,
                    showConfirmButton: false,
                });
            }).catch(function() {
                swal({
                    type: "error",
                    title: "Atenção",
                    text: "Erro ao copiar código PIX.",
                });
            });
        } else {
            swal({
                type: "error",
                title: "Atenção",
                text: "Código PIX indisponível para esta O.S.",
            });
        }
    });

    $('#pixWhatsApp').on('click', function() {
        if (maposPixPayloadOs) {
            var whatsappLink = 'https://api.whatsapp.com/send?phone=55' + <?= json_encode((string) ($zapnumber ?? '')); ?> + '&text=' + encodeURIComponent(maposPixPayloadOs);
            window.open(whatsappLink, '_blank');
        } else {
            swal({
                type: "error",
                title: "Atenção",
                text: "Código PIX indisponível para esta O.S.",
            });
        }
    });
</script>
<?php $this->load->view('componentes/modal_copiar_documento', ['tipo' => 'os']); ?>
