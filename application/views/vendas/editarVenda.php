<link rel="stylesheet" href="<?php echo base_url(); ?>assets/js/jquery-ui/css/smoothness/jquery-ui-1.9.2.custom.css" />
<script type="text/javascript" src="<?php echo base_url() ?>assets/js/jquery-ui/js/jquery-ui-1.9.2.custom.js"></script>
<script type="text/javascript" src="<?php echo base_url() ?>assets/js/jquery.validate.js"></script>
<script src="<?php echo base_url() ?>assets/js/sweetalert2.all.min.js"></script>
<link rel="stylesheet" href="<?php echo base_url() ?>assets/trumbowyg/ui/trumbowyg.css">
<script type="text/javascript" src="<?php echo base_url() ?>assets/trumbowyg/trumbowyg.js"></script>
<script type="text/javascript" src="<?php echo base_url() ?>assets/trumbowyg/langs/pt_br.js"></script>

<link rel="stylesheet" href="<?php echo base_url(); ?>assets/css/custom.css?v=2" />
<style>
    .ui-datepicker,
    #ui-datepicker-div,
    .ui-autocomplete,
    .ui-front {
        z-index: 99999 !important;
    }

    @media (max-width: 768px) {
        .widget-title .buttons {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 6px !important;
            float: left !important;
            margin: 4px 8px 8px 8px !important;
        }
        .widget-title .buttons > .btn,
        .widget-title .buttons .button-container > .btn {
            width: 34px !important;
            min-width: 34px !important;
            max-width: 34px !important;
            height: 32px !important;
            padding: 0 !important;
            margin: 0 !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            position: relative !important;
            left: 0 !important;
        }
        .widget-title .buttons > .btn .button__text,
        .widget-title .buttons > .btn .button__text2,
        .widget-title .buttons .button-container > .btn .button__text,
        .widget-title .buttons .button-container > .btn .button__text2 {
            display: none !important;
        }
        .widget-title .buttons > .btn .button__icon,
        .widget-title .buttons .button-container > .btn .button__icon {
            width: 100% !important;
            justify-content: center !important;
            padding: 0 !important;
            background: transparent !important;
        }
    }

    .venda-form-grid-wrap,
    .venda-form-grid-wrap *,
    .venda-form-grid-wrap *::before,
    .venda-form-grid-wrap *::after {
        box-sizing: border-box;
    }

    .venda-form-grid-wrap {
        padding: 16px 18px 18px;
        width: 100%;
    }

    .venda-top-grid {
        display: grid;
        grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.4fr) minmax(0, 1.4fr) minmax(0, 1fr) minmax(0, 0.8fr);
        gap: 12px;
        margin-bottom: 14px;
        align-items: start;
    }

    .venda-editors-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 14px;
    }

    .venda-field {
        min-width: 0;
        width: 100%;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
    }

    .venda-field label {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        margin-bottom: 5px;
    }

    .venda-field input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]),
    .venda-field select {
        width: 100% !important;
        max-width: 100%;
        min-width: 0;
        height: 36px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
    }

    .venda-form-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 10px;
        padding-top: 12px;
        border-top: 1px solid rgba(148, 163, 184, 0.25);
    }

    .venda-form-actions .button.btn {
        margin: 0 !important;
    }

    @media (max-width: 980px) {
        .venda-top-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 720px) {
        .venda-form-grid-wrap {
            padding: 12px;
        }
        .venda-top-grid,
        .venda-editors-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 10px;
        }
    }

    .venda-item-add-box,
    .venda-item-add-box *,
    .venda-item-add-box *::before,
    .venda-item-add-box *::after {
        box-sizing: border-box;
    }

    .venda-item-form-grid {
        display: grid;
        grid-template-columns: minmax(0, 2.3fr) minmax(105px, 0.9fr) minmax(78px, 0.65fr) minmax(165px, 1.25fr) auto;
        gap: 10px;
        align-items: end;
        margin: 0;
    }

    .venda-item-field {
        min-width: 0;
        width: 100%;
    }

    .venda-item-field label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 4px;
    }

    .venda-item-field input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]),
    .venda-item-field select {
        display: block !important;
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        height: 36px !important;
        line-height: 22px !important;
        padding: 6px 10px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
        border-radius: 5px !important;
    }

    .item-desconto-group {
        display: flex;
        align-items: stretch;
        gap: 6px;
        width: 100%;
        min-width: 0;
    }

    .item-desconto-group input {
        flex: 1 1 0% !important;
        width: auto !important;
        min-width: 0 !important;
    }

    .item-desconto-group select {
        flex: 0 0 68px !important;
        width: 68px !important;
        min-width: 68px !important;
        padding: 6px !important;
    }

    .venda-item-submit .button.btn {
        height: 36px !important;
        min-height: 36px !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        margin: 0 !important;
        white-space: nowrap;
        box-sizing: border-box;
    }

    .venda-item-submit .button.btn .button__icon {
        flex: 0 0 auto;
        height: 100%;
        padding: 0 10px;
    }

    .venda-item-submit .button.btn .button__text2 {
        flex: 1 1 auto;
        height: 100%;
        justify-content: center;
        padding: 0 12px;
    }

    .item-desconto-badge {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
        background: #fef3c7;
        color: #92400e;
        white-space: nowrap;
    }

    .item-acoes-inline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
    }

    .btn-nwe3.editar-desconto-item {
        border: none;
        cursor: pointer;
    }

    .venda-resumo-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px 14px;
        padding: 9px 14px;
        margin: 10px 12px 0;
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, 0.35);
        background: rgba(248, 250, 252, 0.85);
        font-size: 13px;
    }
    .venda-resumo-info {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px 14px;
    }
    .venda-resumo-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .venda-resumo-link-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 6px;
        border: 1px solid rgba(37, 99, 235, 0.35);
        background: rgba(37, 99, 235, 0.08);
        color: #1d4ed8;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
    }
    .venda-resumo-link-btn:hover {
        background: rgba(37, 99, 235, 0.16);
        color: #1e40af;
        text-decoration: none;
    }

    @media (max-width: 980px) {
        .venda-item-form-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        .venda-item-form-grid .venda-item-field-main {
            grid-column: 1 / -1;
        }
        .venda-item-form-grid .venda-item-submit {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
        }
    }

    @media (max-width: 560px) {
        .venda-item-form-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .venda-item-submit {
            justify-content: stretch;
        }
        .venda-item-submit .button.btn {
            width: 100%;
            justify-content: flex-start !important;
        }
    }

    .btn-nwe2.editar-custo-item {
        border: none;
        cursor: pointer;
    }

    html.venda-desc-modal-lock,
    body.venda-desc-modal-lock {
        overflow: hidden !important;
        overscroll-behavior: none;
    }

    html.venda-desc-modal-lock .modal-backdrop,
    body.venda-desc-modal-lock .modal-backdrop {
        z-index: 100010 !important;
    }

    #modal-desconto-item.modal,
    #modal-custo-item.modal {
        position: fixed !important;
        top: 50% !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        width: min(440px, calc(100vw - 24px)) !important;
        max-width: calc(100vw - 24px) !important;
        max-height: calc(100vh - 24px) !important;
        margin: 0 !important;
        transform: translate(-50%, -50%) !important;
        transition: opacity 0.2s ease !important;
        z-index: 100020 !important;
        box-sizing: border-box;
        overscroll-behavior: contain;
        overflow: hidden;
    }
    #modal-desconto-item.modal.hide:not(.in),
    #modal-custo-item.modal.hide:not(.in) {
        display: none !important;
    }
    #modal-desconto-item .modal-body,
    #modal-custo-item .modal-body {
        max-height: calc(100vh - 165px) !important;
        overflow-y: auto;
        overscroll-behavior: contain;
    }
    #modal-desconto-item input,
    #modal-desconto-item select,
    #modal-custo-item input {
        height: 36px !important;
        box-sizing: border-box !important;
    }
    #modal-desconto-item .modal-footer::before,
    #modal-desconto-item .modal-footer::after,
    #modal-custo-item .modal-footer::before,
    #modal-custo-item .modal-footer::after {
        display: none !important;
    }
    #modal-desconto-item .desc-item-preview-box,
    #modal-custo-item .desc-item-preview-box {
        margin: 0;
        padding: 9px 12px;
        border-radius: 6px;
        background: #e0f2fe;
        border: 1px solid #bae6fd;
        color: #0369a1;
        font-size: 13px;
    }
</style>

<div class="row-fluid" style="margin-top:0">
    <div class="span12">
        <div class="widget-box">
            <div class="widget-title" style="margin: -20px 0 0">
                <span class="icon">
                    <i class="fas fa-cash-register"></i>
                </span>
                <h5>Editar Venda</h5>
                <div class="buttons">
                    <?php if ($result->faturado == 0) { ?>
                        <a href="#modal-faturar" id="btn-faturar" role="button" data-toggle="modal" class="button btn btn-mini btn-danger">
                            <span class="button__icon"><i class='bx bx-dollar'></i></span> <span class="button__text">Faturar</span>
                        </a>
                    <?php } ?>
                    <a title="Visualizar Venda" class="button btn btn-primary" href="<?php echo site_url() ?>/vendas/visualizar/<?php echo $result->idVendas; ?>">
                        <span class="button__icon"><i class="bx bx-show"></i></span><span class="button__text">Visualizar Venda</span>
                    </a>
                    <a href="javascript:void(0);" role="button" class="button btn btn-mini btn-success js-open-whatsapp-pedido" data-venda-id="<?php echo (int) $result->idVendas; ?>" title="Enviar link do pedido via WhatsApp">
                        <span class="button__icon"><i class="bx bxl-whatsapp"></i></span><span class="button__text">WhatsApp</span>
                    </a>
                    <div class="button-container">
                        <a target="_blank" title="Imprimir Venda" class="button btn btn-mini btn-inverse">
                            <span class="button__icon"><i class="bx bx-printer"></i></span><span class="button__text">Imprimir</span>
                        </a>
                        <div class="cascading-buttons">
                            <a target="_blank" title="Impressão em Papel A4" class="button btn btn-mini btn-inverse" href="<?php echo site_url() ?>/vendas/imprimir/<?php echo $result->idVendas; ?>">
                                <span class="button__icon"><i class='bx bx-file'></i></span> <span class="button__text">Papel A4</span>
                            </a>
                            <a target="_blank" title="Impressão Cupom Não Fical" class="button btn btn-mini btn-inverse" href="<?php echo site_url() ?>/vendas/imprimirTermica/<?php echo $result->idVendas; ?>">
                                <span class="button__icon"><i class='bx bx-receipt'></i></span> <span class="button__text">Cupom 80mm</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="widget-content nopadding">
                <div class="span12" id="divProdutosServicos" style="margin-left: 0; float: none;">
                    <ul class="nav nav-tabs">
                        <li class="active" id="tabProdutos"><a href="#tab2" data-toggle="tab"><i class='bx bx-package'></i> Produtos</a></li>
                        <li id="tabDetalhes"><a href="#tab1" data-toggle="tab"><i class='bx bx-detail'></i> Detalhes da Venda</a></li>
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane active" id="tab2">
                            <div class="venda-resumo-bar">
                                <div class="venda-resumo-info">
                                    <span><strong>Venda Nº <?= (int) $result->idVendas ?></strong></span>
                                    <span><i class='bx bx-user'></i> Cliente: <strong id="resumoClienteVenda"><?= htmlspecialchars(html_entity_decode((string) ($result->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></strong></span>
                                    <span>Status: <strong><?= htmlspecialchars($result->status, ENT_QUOTES, 'UTF-8') ?></strong></span>
                                </div>
                                <div class="venda-resumo-actions">
                                    <button type="button" class="venda-resumo-link-btn" onclick="$('a[href=&quot;#tab1&quot;]').tab('show');"><i class='bx bx-edit-alt'></i> Alterar cliente / detalhes</button>
                                    <a href="<?= site_url('pdv') ?>" class="venda-resumo-link-btn" title="Ir para o Frente de Caixa (PDV)"><i class='bx bx-store-alt'></i> Frente de Caixa</a>
                                </div>
                            </div>
                            <div class="span12 well venda-item-add-box" style="padding: 12px; margin-left: 0; float: none;">
                                <form id="formProdutos" class="venda-item-form-grid" action="<?php echo base_url(); ?>index.php/vendas/adicionarProduto" method="post">
                                    <div class="venda-item-field venda-item-field-main">
                                        <input type="hidden" name="idProduto" id="idProduto" />
                                        <input type="hidden" name="variacao_id" id="variacao_id" value="" />
                                        <input type="hidden" name="variacao_nome" id="variacao_nome" value="" />
                                        <input type="hidden" name="idVendasProduto" id="idVendasProduto" value="<?php echo $result->idVendas ?>" />
                                        <input type="hidden" name="estoque" id="estoque" value="" />
                                        <label for="produto">Produto<?php if (! empty($multilojas_header['ver_estoque_rede'])) : ?><button type="button" class="ml-net-stock-trigger" data-source="#produto" data-prod-id-source="#idProduto" title="Consultar saldo nas outras lojas"><i class='bx bx-buildings'></i> Estoque na Rede</button><?php endif; ?></label>
                                        <input type="text" name="produto" id="produto" placeholder="Digite o nome do produto" />
                                    </div>
                                    <div class="venda-item-field">
                                        <label for="preco">Preço</label>
                                        <input type="text" placeholder="0,00" id="preco" name="preco" inputmode="numeric" />
                                    </div>
                                    <div class="venda-item-field">
                                        <label for="quantidade">Qtd</label>
                                        <input type="text" placeholder="Qtd" id="quantidade" name="quantidade" value="1" />
                                    </div>
                                    <div class="venda-item-field">
                                        <label for="desconto_produto">Desconto item</label>
                                        <div class="item-desconto-group">
                                            <input type="text" id="desconto_produto" name="descontoItem" placeholder="0,00" inputmode="decimal" />
                                            <select id="tipo_desconto_produto" name="tipoDescontoItem" aria-label="Tipo de desconto do item">
                                                <option value="real">R$</option>
                                                <option value="porcento">%</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="venda-item-submit">
                                        <button class="button btn btn-success" id="btnAdicionarProduto">
                                            <span class="button__icon"><i class='bx bx-plus-circle'></i></span><span class="button__text2">Adicionar</span></button>
                                    </div>
                                </form>
                            </div>
                            <div class="span12" id="divProdutos" style="margin-left: 0; float: none;">
                                <div class="table-responsive">
                                <table class="table table-bordered" id="tblProdutos">
                                    <thead>
                                        <tr>
                                            <th>Produto</th>
                                            <th width="8%">Qtd</th>
                                            <th width="10%">Preço</th>
                                            <th width="14%">Desconto</th>
                                            <th width="10%">Ações</th>
                                            <th width="11%">Sub-total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $total = 0;
                                        $totalDescontoItens = item_desconto_total($produtos);
                                        foreach ($produtos as $p) {
                                            $preco = $p->preco ?: $p->precoVenda;
                                            $liquidoItem = item_valor_liquido($p);
                                            $brutoItem = item_valor_bruto($p);
                                            $descTxt = item_desconto_texto($p);
                                            $custoUnit = (float) ($p->precoCompra ?? 0);
                                            $total = $total + $liquidoItem;
                                            echo '<tr>';
                                            echo '<td>' . $p->descricao . ($custoUnit > 0 ? '<br><small class="muted">Custo un.: R$ ' . number_format($custoUnit, 2, ',', '.') . '</small>' : '') . '</td>';
                                            echo '<td><div align="center">' . $p->quantidade . '</div></td>';
                                            echo '<td><div align="center">R$ ' . number_format((float) $preco, 2, ',', '.') . '</div></td>';
                                            echo '<td><div align="center">' . ($descTxt !== '' ? '<span class="item-desconto-badge">' . htmlspecialchars($descTxt, ENT_QUOTES, 'UTF-8') . '</span>' : '<span class="muted">—</span>') . '</div></td>';
                                            echo '<td><div align="center" class="item-acoes-inline">';
                                            echo '<button type="button" class="btn-nwe3 editar-desconto-item" title="Aplicar ou editar desconto do item" data-id="' . (int) $p->idItens . '" data-nome="' . htmlspecialchars($p->descricao, ENT_QUOTES, 'UTF-8') . '" data-bruto="' . number_format($brutoItem, 2, '.', '') . '" data-desconto="' . number_format((float) ($p->desconto ?? 0), 2, '.', '') . '" data-tipo-desconto="' . htmlspecialchars(($p->tipo_desconto ?? 'real') === 'porcento' ? 'porcento' : 'real', ENT_QUOTES, 'UTF-8') . '"><i class="bx bxs-discount"></i></button>';
                                            echo '<button type="button" class="btn-nwe2 editar-custo-item" title="Alterar custo unitário do produto" data-id="' . (int) $p->idItens . '" data-nome="' . htmlspecialchars($p->descricao, ENT_QUOTES, 'UTF-8') . '" data-qtd="' . (float) $p->quantidade . '" data-custo="' . number_format($custoUnit, 2, '.', '') . '"><i class="bx bx-dollar-circle"></i></button>';
                                            if (strtolower((string) ($result->status ?? '')) !== 'cancelado'
                                                && ($this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
                                                    || $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda'))) {
                                                echo '<button type="button" class="btn-nwe3 btn-ocorrencia-item" title="Devolução, Avaria ou Troca" data-dots-label="Devolver / Trocar" data-origem="venda" data-item-id="' . (int) $p->idItens . '" data-produto-id="' . (int) $p->idProdutos . '"><i class="bx bx-revision"></i></button>';
                                            }
                                            echo '<a href="" idAcao="' . $p->idItens . '" prodAcao="' . $p->idProdutos . '" quantAcao="' . $p->quantidade . '" title="Excluir Produto" class="btn-nwe4"><i class="bx bx-trash-alt"></i></a>';
                                            echo '</div></td>';
                                            echo '<td><div align="center">R$ ' . number_format($liquidoItem, 2, ',', '.') . '</div></td>';
                                            echo '</tr>';
                                        } ?>
                                    </tbody>
                                    <tfoot>
                                        <?php if ($totalDescontoItens > 0) : ?>
                                            <tr>
                                                <td colspan="5" style="text-align: right"><small><strong>Descontos nos itens:</strong></small></td>
                                                <td><div align="center"><small style="color: #b45309;"><strong>- R$ <?php echo number_format($totalDescontoItens, 2, ',', '.'); ?></strong></small></div></td>
                                            </tr>
                                        <?php endif; ?>
                                        <tr>
                                            <td colspan="5" style="text-align: right"><strong>Total:</strong></td>
                                            <td>
                                                <div align="center"><strong>R$: <?php echo number_format($total, 2, '.', ''); ?></strong></div> <input type="hidden" id="total-venda" value="<?php echo number_format($total, 2, '.', ''); ?>">
                                            </td>
                                        </tr>
                                        <?php if ($result->valor_desconto != 0 && $result->desconto != 0) {
                                            ?>
                                            <tr>
                                                <td colspan="5" style="text-align: right"><strong>Desconto:</strong></td>
                                                <td>
                                                    <div align="center"><strong><?php echo $result->tipo_desconto == "real" ? "R$ " : ""; ?> <?php echo number_format($result->desconto, 2, '.', ''); ?> <?php echo $result->tipo_desconto == "porcento" ? " %" : ""; ?></strong></div>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td colspan="5" style="text-align: right"><strong>Total Com Desconto:</strong></td>
                                                <td>
                                                    <div align="center"><strong>R$: <?php echo number_format($result->valor_desconto, 2, '.', ''); ?></strong></div><input type="hidden" id="total-desconto" value="<?php echo number_format($result->valor_desconto, 2, '.', ''); ?>">
                                                </td>
                                            </tr>
                                        <?php
                                        } ?>
                                    </tfoot>
                                </table>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane" id="tab1">
                            <div id="divEditarVenda" class="venda-form-grid-wrap">
                                <form action="<?php echo current_url(); ?>" method="post" id="formVendas" style="margin: 0;">
                                    <?php echo form_hidden('idVendas', $result->idVendas) ?>
                                    <input type="hidden" name="cancelamento_destino" id="cancelamentoDestinoVenda" value="" />
                                    <input type="hidden" name="cancelamento_abater_debitos" id="cancelamentoAbaterVenda" value="0" />
                                    <h3 style="margin: 0 0 12px 0;">Venda: <?php echo $result->idVendas ?></h3>
                                    <div class="venda-top-grid">
                                        <div class="venda-field">
                                            <label for="dataVenda">Data Final</label>
                                            <input id="dataVenda" class="datepicker" type="text" name="dataVenda" value="<?php echo date('d/m/Y', strtotime($result->dataVenda)); ?>" />
                                        </div>
                                        <div class="venda-field">
                                            <div class="os-label-row">
                                                <label for="cliente">Cliente</label>
                                                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'aCliente')) : ?>
                                                    <button type="button" class="btn-novo-cliente-inline js-open-cadastro-rapido-cliente"><i class="bx bx-user-plus"></i> Novo cliente</button>
                                                <?php endif; ?>
                                            </div>
                                            <input id="cliente" type="text" name="cliente" value="<?php echo htmlspecialchars(html_entity_decode((string) ($result->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Consumidor Final" onfocus="this.placeholder=''" onblur="this.placeholder='Consumidor Final'" />
                                            <input id="clientes_id" type="hidden" name="clientes_id" value="<?php echo $result->clientes_id ?>" />
                                            <input id="valorTotal" type="hidden" name="valorTotal" value="" />
                                        </div>
                                        <div class="venda-field">
                                            <label for="tecnico">Responsável<span class="required">*</span></label>
                                            <input id="tecnico" type="text" name="tecnico" value="<?php echo $result->nome ?>" />
                                            <input id="usuarios_id" type="hidden" name="usuarios_id" value="<?php echo $result->usuarios_id ?>" />
                                        </div>
                                        <?php if (! empty($vendedores_ativos)) : ?>
                                        <div class="venda-field">
                                            <label for="vendedores_id">Vendedor Comissionado</label>
                                            <select name="vendedores_id" id="vendedores_id">
                                                <option value="0">Sem vendedor</option>
                                                <?php foreach ($vendedores_ativos as $vend) : ?>
                                                    <option value="<?= (int) $vend->id ?>" <?= (int) ($result->vendedores_id ?? 0) === (int) $vend->id ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars((string) $vend->nome, ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars(Vendedores_model::formatarRegraComissao($vend), ENT_QUOTES, 'UTF-8') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <?php endif; ?>
                                        <div class="venda-field">
                                            <label for="status">Status<span class="required">*</span></label>
                                            <?php
                                            $statusAtivosEditVenda = $configuration['vendas_status_list_array'] ?? ($configuration['os_status_list_array'] ?? MY_Controller::getTodosStatusSistema());
                                            $statusAtualEditVenda = (string) ($result->status ?? '');
                                            if ($statusAtualEditVenda !== '' && ! in_array($statusAtualEditVenda, $statusAtivosEditVenda, true)) {
                                                $statusAtivosEditVenda[] = $statusAtualEditVenda;
                                            }
                                            ?>
                                            <select name="status" id="status">
                                                <?php foreach ($statusAtivosEditVenda as $stOpt) : ?>
                                                    <option <?= $statusAtualEditVenda === $stOpt ? 'selected' : ''; ?> value="<?= htmlspecialchars($stOpt, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($stOpt, ENT_QUOTES, 'UTF-8'); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="venda-field">
                                            <label for="garantia">Garantia (dias)</label>
                                            <input id="garantia" type="number" placeholder="Em dias" min="0" max="9999"
                                                name="garantia"
                                                value="<?php echo $result->garantia ?>" />
                                            <?php echo form_error('garantia'); ?>
                                        </div>
                                    </div>

                                    <?php $this->load->view('vendedores/partials/comissao_movimento_box', [
                                        'modo' => 'form',
                                        'origem' => 'venda',
                                        'doc' => $result ?? null,
                                        'resumo_comissao' => $resumo_comissao ?? [],
                                        'permitir_ajuste_comissao' => ! empty($permitir_ajuste_comissao),
                                        'abater_lucro_comissao' => ! isset($abater_lucro_comissao) || ! empty($abater_lucro_comissao),
                                    ]); ?>

                                    <div class="venda-editors-grid">
                                        <div class="venda-field">
                                            <label for="observacoes">
                                                <h4>Observações</h4>
                                            </label>
                                            <textarea class="editor" name="observacoes" id="observacoes" cols="30" rows="5"><?php echo $result->observacoes ?></textarea>
                                        </div>

                                        <div class="venda-field">
                                            <label for="observacoes_cliente">
                                                <h4>Observações para o Cliente</h4>
                                            </label>
                                            <textarea class="editor" name="observacoes_cliente" id="observacoes_cliente" cols="30" rows="5"><?php echo $result->observacoes_cliente ?></textarea>
                                        </div>
                                    </div>

                                    <div class="venda-form-actions">
                                        <button class="button btn btn-primary" id="btnContinuar">
                                            <span class="button__icon"><i class="bx bx-sync"></i></span>
                                            <span class="button__text2">Atualizar</span>
                                        </button>
                                        <a href="<?php echo site_url('vendas/gerenciar?focus_id=' . (int) $result->idVendas); ?>" class="button btn btn-mini btn-warning">
                                            <span class="button__icon"><i class="bx bx-undo"></i></span>
                                            <span class="button__text2">Voltar</span>
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                &nbsp
            </div>
        </div>
    </div>
</div>

<?php
$fat = [
    'tipo' => 'venda',
    'id' => $result->idVendas,
    'id_field' => 'vendas_id',
    'titulo' => 'Faturar Venda Nº ' . $result->idVendas,
    'descricao' => 'Venda Nº ' . $result->idVendas,
    'cliente' => html_entity_decode((string) ($result->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8'),
    'clientes_id' => $result->clientes_id,
    'total' => $total,
    'tipo_desconto' => $result->tipo_desconto,
    'desconto' => $result->desconto,
    'url_faturar' => site_url('vendas/faturar'),
    'url_dados' => site_url('vendas/dadosFaturamento/' . $result->idVendas),
];
$this->load->view('faturamento/modal_faturar', ['fat' => $fat]);
?>

<!-- Modal desconto individual do item -->
<div id="modal-desconto-item" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="tituloDescontoItemVenda" aria-hidden="true">
    <form id="formDescontoItemVenda" action="#" method="POST" style="margin: 0;">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h3 id="tituloDescontoItemVenda"><i class="bx bxs-discount"></i> Desconto no Item</h3>
        </div>
        <div class="modal-body" style="padding: 15px;">
            <input type="hidden" name="idVendas" value="<?php echo (int) $result->idVendas; ?>" />
            <input type="hidden" name="idItem" id="descItemIdVenda" value="" />
            <input type="hidden" id="descItemBrutoVenda" value="0" />
            <p style="margin: 0 0 8px;"><strong>Item:</strong> <span id="descItemNomeVenda">—</span></p>
            <p style="margin: 0 0 12px;"><strong>Valor bruto:</strong> <span id="descItemBrutoTextoVenda">R$ 0,00</span></p>
            <div style="display: grid; grid-template-columns: 95px minmax(0, 1fr); gap: 10px; align-items: end; margin-bottom: 12px;">
                <div>
                    <label for="descItemSelectTipoVenda" style="display:block;font-weight:600;font-size:12px;">Tipo</label>
                    <select id="descItemSelectTipoVenda" name="tipoDescontoItem" style="width:100%;height:34px;margin:0;box-sizing:border-box;">
                        <option value="real">R$</option>
                        <option value="porcento">%</option>
                    </select>
                </div>
                <div>
                    <label for="descItemValorVenda" style="display:block;font-weight:600;font-size:12px;">Valor do desconto</label>
                    <input type="text" id="descItemValorVenda" name="descontoItem" placeholder="0,00" inputmode="decimal" style="width:100%;height:34px;margin:0;box-sizing:border-box;" />
                </div>
            </div>
            <div class="desc-item-preview-box">
                <strong>Novo sub-total:</strong> <span id="descItemPreviewVenda">R$ 0,00</span>
            </div>
        </div>
        <div class="modal-footer" style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px;">
            <button type="button" class="btn btn-warning" id="btnRemoverDescontoItemVenda">Remover desconto</button>
            <div style="display:flex;gap:6px;margin-left:auto;">
                <button type="button" class="btn" data-dismiss="modal" aria-hidden="true">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnSalvarDescontoItemVenda">Aplicar</button>
            </div>
        </div>
    </form>
</div>

<!-- Modal custo individual do item -->
<div id="modal-custo-item" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="tituloCustoItemVenda" aria-hidden="true">
    <form id="formCustoItemVenda" action="#" method="POST" style="margin: 0;">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h3 id="tituloCustoItemVenda"><i class="bx bx-dollar-circle"></i> Alterar Custo do Produto</h3>
        </div>
        <div class="modal-body" style="padding: 15px;">
            <input type="hidden" name="idVendas" value="<?php echo (int) $result->idVendas; ?>" />
            <input type="hidden" name="idItem" id="custoItemIdVenda" value="" />
            <input type="hidden" id="custoItemQtdVenda" value="1" />
            <p style="margin: 0 0 8px;"><strong>Item:</strong> <span id="custoItemNomeVenda">—</span></p>
            <p style="margin: 0 0 12px;"><strong>Quantidade:</strong> <span id="custoItemQtdTextoVenda">1</span></p>
            <div style="margin-bottom: 12px;">
                <label for="custoItemValorVenda" style="display:block;font-weight:600;font-size:12px;">Custo unitário</label>
                <input type="text" id="custoItemValorVenda" name="custoItem" placeholder="0,00" inputmode="numeric" style="width:100%;height:34px;margin:0;box-sizing:border-box;" />
            </div>
            <div class="desc-item-preview-box">
                <strong>Custo total lançado:</strong> <span id="custoItemPreviewVenda">R$ 0,00</span>
            </div>
        </div>
        <div class="modal-footer" style="display:flex;justify-content:flex-end;flex-wrap:wrap;gap:6px;">
            <button type="button" class="btn" data-dismiss="modal" aria-hidden="true">Cancelar</button>
            <button type="submit" class="btn btn-primary" id="btnSalvarCustoItemVenda">Salvar custo</button>
        </div>
    </form>
</div>
<script type="text/javascript">
    $("#quantidade").keyup(function() {
        this.value = this.value.replace(/[^0-9.]/g, '');
    });

    $(document).ready(function() {
        if (window.MaposMoneyInput) {
            window.MaposMoneyInput.attach('#preco');
            window.MaposMoneyInput.attach('#desconto_produto', {
                isPercent: function() { return $('#tipo_desconto_produto').val() === 'porcento'; }
            });
            window.MaposMoneyInput.attach('#descItemValorVenda', {
                isPercent: function() { return $('#descItemSelectTipoVenda').val() === 'porcento'; }
            });
            window.MaposMoneyInput.attach('#custoItemValorVenda');
            $('#tipo_desconto_produto').on('change', function() {
                window.MaposMoneyInput.switchMode('#desconto_produto', $(this).val());
            });
            $('#descItemSelectTipoVenda').on('change', function() {
                window.MaposMoneyInput.switchMode('#descItemValorVenda', $(this).val());
            });
        }
        var selectedProdutoVendaLabel = '';
        $("#produto").autocomplete({
            source: "<?php echo base_url(); ?>index.php/os/autoCompleteProdutoSaida",
            minLength: 2,
            select: function(event, ui) {
                $("#idProduto").val(ui.item.id);
                $("#variacao_id").val(ui.item.variacao_id || '');
                $("#variacao_nome").val(ui.item.variacao_nome || '');
                $("#estoque").val(ui.item.estoque);
                $("#preco").val(window.MaposMoneyInput ? window.MaposMoneyInput.formatNumber(ui.item.preco) : ui.item.preco);
                selectedProdutoVendaLabel = (ui.item.value || ui.item.label || '').trim();
                if (!$.trim($("#quantidade").val())) {
                    $("#quantidade").val('1');
                }
                $("#quantidade").focus().select();
            }
        }).on('input', function() {
            if ($(this).val().trim() !== selectedProdutoVendaLabel) {
                $("#idProduto").val('');
                $("#variacao_id").val('');
                $("#variacao_nome").val('');
            }
        });
        var selectedClienteNameEdit = $("#cliente").val() ? $("#cliente").val().trim() : '';
        function sincronizarClienteVenda(id, nome, confirmado) {
            var nomeLimpo = String(nome || '').trim();
            var nomeExibicao = nomeLimpo.split(' | Telefone:')[0].trim();
            var idNum = parseInt(id, 10) || 0;
            if (confirmado) {
                selectedClienteNameEdit = nomeLimpo;
            }
            $('#resumoClienteVenda').text(nomeExibicao || 'Consumidor Final');
            if (window.MaposFaturarModal && typeof window.MaposFaturarModal.setCliente === 'function') {
                if (idNum > 0 || nomeExibicao !== '') {
                    window.MaposFaturarModal.setCliente(idNum, nomeExibicao, { fromPage: true });
                } else {
                    window.MaposFaturarModal.setCliente(0, '', { fromPage: false });
                }
            }
        }
        $(document).on('mapos:clienteCadastrado', function(e, cliente, target) {
            if (cliente && cliente.nome && target !== 'faturar') {
                sincronizarClienteVenda(cliente.id || 0, cliente.nome, true);
            }
        });
        $("#cliente").autocomplete({
            source: "<?php echo base_url(); ?>index.php/os/autoCompleteCliente",
            minLength: 2,
            select: function(event, ui) {
                $("#clientes_id").val(ui.item.id);
                sincronizarClienteVenda(ui.item.id, ui.item.value || ui.item.label || '', true);
            }
        }).on('input', function() {
            var val = ($(this).val() || '').trim();
            if (val !== selectedClienteNameEdit) {
                $("#clientes_id").val('');
                sincronizarClienteVenda(0, val, false);
            }
        });
        $("#tecnico").autocomplete({
            source: "<?php echo base_url(); ?>index.php/os/autoCompleteUsuario",
            minLength: 2,
            select: function(event, ui) {
                $("#usuarios_id").val(ui.item.id);
            }
        });
        $("#formVendas").validate({
            rules: {
                tecnico: {
                    required: true
                },
                dataVenda: {
                    required: true
                }
            },
            messages: {
                tecnico: {
                    required: 'Campo Requerido.'
                },
                dataVenda: {
                    required: 'Campo Requerido.'
                }
            },
            errorClass: "help-inline",
            errorElement: "span",
            highlight: function(element, errorClass, validClass) {
                $(element).parents('.control-group').addClass('error');
            },
            unhighlight: function(element, errorClass, validClass) {
                $(element).parents('.control-group').removeClass('error');
                $(element).parents('.control-group').addClass('success');
            }
        });
        $("#formProdutos").validate({
            rules: {
                preco: {
                    required: true
                },
                quantidade: {
                    required: true
                }
            },
            messages: {
                preco: {
                    required: 'Insira o preço'
                },
                quantidade: {
                    required: 'Insira a quantidade'
                }
            },
            submitHandler: function(form) {
                var quantidade = parseInt($("#quantidade").val());
                var estoque = parseInt($("#estoque").val());

                <?php if (!$configuration['control_estoque']) {
                    echo 'estoque = 1000000';
                }; ?>

                if (!$("#idProduto").val() && !$("#produto").val().trim()) {
                    Swal.fire({
                        type: "warning",
                        title: "Atenção",
                        text: "Selecione um produto na lista de sugestões."
                    });
                    return false;
                }
                if (estoque < quantidade) {
                    Swal.fire({
                        type: "warning",
                        title: "Atenção",
                        text: "Você não possui estoque suficiente."
                    });
                } else {
                    var dados = $(form).serialize();
                    $("#divProdutos").html("<div class='progress progress-info progress-striped active'><div class='bar' style='width: 100%'></div></div>");
                    $.ajax({
                        type: "POST",
                        url: "<?php echo base_url(); ?>index.php/vendas/adicionarProduto",
                        data: dados,
                        dataType: 'json',
                        success: function(data) {
                            if (data.result == true) {
                                $("#divProdutos").load("<?php echo current_url(); ?> #divProdutos");
                                $("#idProduto").val('');
                                $("#quantidade").val('1');
                                $("#preco").val('');
                                $("#desconto_produto").val('');
                                $("#tipo_desconto_produto").val('real');
                                $("#variacao_id").val('');
                                $("#variacao_nome").val('');
                                selectedProdutoVendaLabel = '';
                                $("#produto").val('').focus();
                                if ($("#status").val() && $("#status").val().toLowerCase() === 'cancelado') {
                                    $("#status").val('Aberto');
                                }
                                if (window.showMaposToast) window.showMaposToast('Produto adicionado com sucesso!', 'success', 2000);
                            } else {
                                Swal.fire({
                                    type: "error",
                                    title: "Atenção",
                                    html: data.messages || "Ocorreu um erro ao tentar adicionar produto."
                                });
                                $("#divProdutos").load("<?php echo current_url(); ?> #divProdutos");
                            }
                        },
                        error: function(xhr) {
                            $("#divProdutos").load("<?php echo current_url(); ?> #divProdutos");
                            var errMsg = (xhr && xhr.responseJSON && xhr.responseJSON.messages)
                                ? xhr.responseJSON.messages
                                : "Ocorreu um erro ao tentar adicionar produto.";
                            Swal.fire({
                                type: "error",
                                title: "Atenção",
                                html: errMsg
                            });
                        }
                    });
                    return false;
                }
            }
        });
        $(document).on('click', 'a', function(event) {
            var idProduto = $(this).attr('idAcao');
            var quantidade = $(this).attr('quantAcao');
            var produto = $(this).attr('prodAcao');
            if ((idProduto % 1) == 0) {
                $("#divProdutos").html("<div class='progress progress-info progress-striped active'><div class='bar' style='width: 100%'></div></div>");
                $.ajax({
                    type: "POST",
                    url: "<?php echo base_url(); ?>index.php/vendas/excluirProduto",
                    data: "idProduto=" + idProduto + "&idVendas=" + <?= $result->idVendas ?> + "&quantidade=" + quantidade + "&produto=" + produto,
                    dataType: 'json',
                    success: function(data) {
                        if (data.result == true) {
                            $("#divProdutos").load("<?php echo current_url(); ?> #divProdutos");
                            if ($("#status").val() && $("#status").val().toLowerCase() === 'cancelado') {
                                $("#status").val('Aberto');
                            }
                            if (window.showMaposToast) window.showMaposToast('Produto removido com sucesso!', 'success', 2000);
                        } else {
                            Swal.fire({
                                type: "error",
                                title: "Atenção",
                                html: "Ocorreu um erro ao tentar excluir produto." + data.messages
                            });
                            $("#divProdutos").load("<?php echo current_url(); ?> #divProdutos");
                        }
                    }
                });
                return false;
            }
        });

        function parseDescontoItemNumVenda(str) {
            var s = String(str || '').trim().replace(/\s+/g, '');
            if (!s) return 0;
            if (s.indexOf(',') !== -1 && s.indexOf('.') !== -1) {
                if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
                    s = s.replace(/\./g, '').replace(',', '.');
                } else {
                    s = s.replace(/,/g, '');
                }
            } else if (s.indexOf(',') !== -1) {
                s = s.replace(',', '.');
            }
            var n = parseFloat(s);
            return isNaN(n) || n < 0 ? NaN : n;
        }

        function formatBRLVenda(num) {
            return 'R$ ' + Number(num || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function atualizarPreviewDescontoItemVenda() {
            var bruto = parseFloat($('#descItemBrutoVenda').val()) || 0;
            var tipo = $('#descItemSelectTipoVenda').val();
            var val = parseDescontoItemNumVenda($('#descItemValorVenda').val());
            if (isNaN(val)) {
                $('#descItemPreviewVenda').text('Valor inválido');
                return;
            }
            var descReais = tipo === 'porcento' ? (bruto * Math.min(100, val) / 100) : Math.min(bruto, val);
            var novoSub = Math.max(0, bruto - descReais);
            $('#descItemPreviewVenda').text(formatBRLVenda(novoSub));
        }

        $(document).on('click', '.editar-desconto-item', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if ($('#modal-desconto-item').parent()[0] !== document.body) {
                $('#modal-desconto-item').appendTo('body');
            }
            var btn = $(this);
            var idItem = btn.data('id');
            var nome = btn.data('nome') || 'Item';
            var bruto = parseFloat(btn.data('bruto')) || 0;
            var descAtual = parseFloat(btn.data('desconto')) || 0;
            var tipoDesc = btn.data('tipo-desconto') === 'porcento' ? 'porcento' : 'real';

            $('#descItemIdVenda').val(idItem);
            $('#descItemBrutoVenda').val(bruto.toFixed(2));
            $('#descItemNomeVenda').text(nome);
            $('#descItemBrutoTextoVenda').text(formatBRLVenda(bruto));
            $('#descItemSelectTipoVenda').val(tipoDesc);
            if (window.MaposMoneyInput) {
                $('#descItemValorVenda').val(descAtual > 0 ? (tipoDesc === 'porcento' ? window.MaposMoneyInput.formatPercentTrimmed(descAtual) : window.MaposMoneyInput.formatNumber(descAtual)) : '');
                $('#descItemValorVenda').attr('inputmode', tipoDesc === 'porcento' ? 'decimal' : 'numeric').attr('placeholder', tipoDesc === 'porcento' ? '0' : '0,00');
            } else {
                $('#descItemValorVenda').val(descAtual > 0 ? String(descAtual).replace('.', ',') : '');
            }
            atualizarPreviewDescontoItemVenda();
            $('#modal-desconto-item').modal('show');
            setTimeout(function() { $('#descItemValorVenda').focus(); }, 200);
        });

        $('#modal-desconto-item').on('show shown', function() {
            $('html, body').addClass('venda-desc-modal-lock');
        }).on('hidden', function() {
            if ($('.modal.in').not('#modal-desconto-item').length === 0) {
                $('html, body').removeClass('venda-desc-modal-lock');
            }
        });

        $('#descItemValorVenda, #descItemSelectTipoVenda').on('input change', atualizarPreviewDescontoItemVenda);

        function enviarDescontoItemVenda(valorOverride) {
            $.ajax({
                type: 'POST',
                url: "<?php echo site_url('vendas/descontoProduto'); ?>",
                data: {
                    idVendas: "<?php echo (int) $result->idVendas; ?>",
                    idItem: $('#descItemIdVenda').val(),
                    tipoDescontoItem: $('#descItemSelectTipoVenda').val(),
                    descontoItem: typeof valorOverride !== 'undefined' ? valorOverride : $('#descItemValorVenda').val()
                },
                dataType: 'json',
                success: function(res) {
                    if (res && res.result) {
                        $('#modal-desconto-item').modal('hide');
                        $("#divProdutos").load("<?php echo current_url(); ?> #divProdutos");
                        if (window.showMaposToast) window.showMaposToast(res.messages || 'Desconto atualizado!', 'success', 2000);
                    } else {
                        Swal.fire({
                            type: 'error',
                            title: 'Atenção',
                            text: (res && res.messages) ? res.messages : 'Erro ao atualizar desconto do item.'
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        type: 'error',
                        title: 'Atenção',
                        text: 'Erro ao comunicar com o servidor.'
                    });
                }
            });
        }

        $('#formDescontoItemVenda').on('submit', function(e) {
            e.preventDefault();
            enviarDescontoItemVenda();
        });

        $('#btnRemoverDescontoItemVenda').on('click', function() {
            enviarDescontoItemVenda('0');
        });

        function atualizarPreviewCustoItemVenda() {
            var qtd = parseFloat($('#custoItemQtdVenda').val()) || 1;
            var custo = parseDescontoItemNumVenda($('#custoItemValorVenda').val());
            if (isNaN(custo)) {
                $('#custoItemPreviewVenda').text('Valor inválido');
                return;
            }
            $('#custoItemPreviewVenda').text(formatBRLVenda(custo * qtd));
        }

        $(document).on('click', '.editar-custo-item', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if ($('#modal-custo-item').parent()[0] !== document.body) {
                $('#modal-custo-item').appendTo('body');
            }
            var btn = $(this);
            var idItem = btn.data('id');
            var nome = btn.data('nome') || 'Item';
            var qtd = parseFloat(btn.data('qtd')) || 1;
            var custoAtual = parseFloat(btn.data('custo')) || 0;

            $('#custoItemIdVenda').val(idItem);
            $('#custoItemQtdVenda').val(qtd);
            $('#custoItemNomeVenda').text(nome);
            $('#custoItemQtdTextoVenda').text(String(qtd).replace('.', ','));
            if (window.MaposMoneyInput) {
                $('#custoItemValorVenda').val(custoAtual > 0 ? window.MaposMoneyInput.formatNumber(custoAtual) : '0,00');
            } else {
                $('#custoItemValorVenda').val(custoAtual.toFixed(2).replace('.', ','));
            }
            atualizarPreviewCustoItemVenda();
            $('#modal-custo-item').modal('show');
            setTimeout(function() { $('#custoItemValorVenda').focus().select(); }, 200);
        });

        $('#modal-custo-item').on('show shown', function() {
            $('html, body').addClass('venda-desc-modal-lock');
        }).on('hidden', function() {
            if ($('.modal.in').not('#modal-custo-item').length === 0) {
                $('html, body').removeClass('venda-desc-modal-lock');
            }
        });

        $('#custoItemValorVenda').on('input change', atualizarPreviewCustoItemVenda);

        $('#formCustoItemVenda').on('submit', function(e) {
            e.preventDefault();
            var btnSalvar = $('#btnSalvarCustoItemVenda');
            btnSalvar.prop('disabled', true);
            $.ajax({
                type: 'POST',
                url: "<?php echo site_url('vendas/custoProduto'); ?>",
                data: {
                    idVendas: "<?php echo (int) $result->idVendas; ?>",
                    idItem: $('#custoItemIdVenda').val(),
                    custoItem: $('#custoItemValorVenda').val()
                },
                dataType: 'json',
                success: function(res) {
                    if (res && res.result) {
                        $('#modal-custo-item').modal('hide');
                        $("#divProdutos").load("<?php echo current_url(); ?> #divProdutos");
                        if (window.showMaposToast) window.showMaposToast(res.messages || 'Custo atualizado!', 'success', 2200);
                    } else {
                        Swal.fire({
                            type: 'error',
                            title: 'Atenção',
                            text: (res && res.messages) ? res.messages : 'Erro ao atualizar custo do item.'
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        type: 'error',
                        title: 'Atenção',
                        text: 'Erro ao comunicar com o servidor.'
                    });
                },
                complete: function() {
                    btnSalvar.prop('disabled', false);
                }
            });
        });
        $(".datepicker").datepicker({
            dateFormat: 'dd/mm/yy'
        });
        $('.editor').trumbowyg({
            lang: 'pt_br',
            semantic: { 'strikethrough': 's', }
        });

        var autoOpenFaturar = <?php echo ($this->input->get('faturar') == '1' && (int) $result->faturado === 0) ? 'true' : 'false'; ?>;
        if (autoOpenFaturar) {
            setTimeout(function() {
                $('#modal-faturar').modal('show');
            }, 150);
        }

        var forceDetalhesTab = <?php echo ($this->session->flashdata('active_tab') === 'tab1') ? 'true' : 'false'; ?>;
        if (forceDetalhesTab || window.location.hash === '#tab1' || window.location.search.indexOf('aba=detalhes') !== -1) {
            $('a[href="#tab1"]').tab('show');
        } else {
            setTimeout(function() { $('#produto').focus(); }, 120);
        }

        $(document).on('fat:clienteAlterado', function(e, cli) {
            if (cli && cli.nome) {
                selectedClienteNameEdit = String(cli.nome).trim();
                $('#resumoClienteVenda').text(selectedClienteNameEdit);
                $('#cliente').val(selectedClienteNameEdit);
                $('#clientes_id').val(cli.id || '');
            }
        });

        <?php if ((int) $result->faturado === 1 && strtolower((string) $result->status) !== 'cancelado') : ?>
        var cancelamentoVendaConfirmado = false;
        $('#formVendas').on('submit', function(e) {
            if (cancelamentoVendaConfirmado) {
                return true;
            }
            var statusSel = String($('#status').val() || '').toLowerCase();
            if (statusSel === 'cancelado' && window.MaposCancelarPagoModal) {
                e.preventDefault();
                var formEl = this;
                window.MaposCancelarPagoModal.verificarEAbrir({
                    urlDados: "<?php echo site_url('vendas/dadosCancelamento/' . (int) $result->idVendas); ?>",
                    docLabel: "Venda Nº <?php echo (int) $result->idVendas; ?>",
                    onSimples: function() {
                        cancelamentoVendaConfirmado = true;
                        formEl.submit();
                    },
                    onConfirmar: function(decisao) {
                        $('#cancelamentoDestinoVenda').val(decisao.destino || 'devolucao');
                        $('#cancelamentoAbaterVenda').val(decisao.abater_debitos ? '1' : '0');
                        cancelamentoVendaConfirmado = true;
                        formEl.submit();
                    }
                });
                return false;
            }
        });
        <?php endif; ?>

        $(document).on('click', '.btn-ocorrencia-item', function() {
            if (!window.MaposOcorrenciaItem) return;
            window.MaposOcorrenciaItem.abrir({
                origem: 'venda',
                itemId: parseInt($(this).attr('data-item-id'), 10) || 0,
                produtoId: parseInt($(this).attr('data-produto-id'), 10) || 0,
                onSuccess: function() {
                    window.location.reload();
                }
            });
        });

        <?php if ((int) $result->faturado === 0) : ?>
        if (window.shortcut && typeof window.shortcut.remove === 'function') {
            window.shortcut.remove('f3');
        }
        $(document).on('keydown.vendaEditFaturar', function(e) {
            if (e.which === 114 || e.key === 'F3') {
                e.preventDefault();
                if ($('#modal-faturar').hasClass('in')) {
                    if (window.MaposFaturarModal) window.MaposFaturarModal.submit();
                } else {
                    $('#modal-faturar').modal('show');
                }
            }
        });
        <?php endif; ?>
    });
</script>
<?php $this->load->view('clientes/partials/modal_cadastro_rapido'); ?>
<?php $this->load->view('vendas/partials/modal_whatsapp_pedido'); ?>
<?php $this->load->view('faturamento/modal_cancelar_pago'); ?>
<?php $this->load->view('produtos/partials/modal_ocorrencia_item'); ?>
