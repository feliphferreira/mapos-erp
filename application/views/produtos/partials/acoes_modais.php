<?php
    $context = isset($context) ? (string) $context : 'produtos';
    $perms = isset($perms) && is_array($perms) ? $perms : [];
    $podeVer = ! empty($perms['vProduto']);
    $podeAdicionar = ! empty($perms['aProduto']);
    $podeEditar = ! empty($perms['eProduto']);
    $podeExcluir = ! empty($perms['dProduto']);
    $isPC = ($context === 'pedido_compra');
?>
<style>
    /* Itens compartilhados do menu 3 pontinhos e modais responsivos */
    .prod-dots-menu .prod-dots-item.btn-prod-inativar i {
        color: #ea580c !important;
    }
    .prod-dots-menu .prod-dots-item.btn-prod-ativar i {
        color: #16a34a !important;
    }
    .prod-dots-menu .prod-dots-item.btn-pc-marcar-comprado i {
        color: #16a34a !important;
    }
    .prod-dots-menu .prod-dots-item.btn-pc-arquivar-item i {
        color: #6366f1 !important;
    }
    .prod-dots-menu .prod-dots-item.btn-pc-desarquivar-item i {
        color: #0d9488 !important;
    }
    .prod-dots-menu .prod-dots-item.btn-prod-copiar i {
        color: #0284c7 !important;
    }
    .prod-dots-menu .prod-dots-item.is-disabled-action,
    .prod-dots-menu .prod-dots-item.btn-estoque-disabled {
        opacity: 0.42 !important;
        filter: grayscale(65%);
        cursor: not-allowed !important;
        pointer-events: auto !important;
    }

    .modal-backdrop {
        z-index: 100040 !important;
    }
    .prod-modal.modal,
    .prod-modal.modal.fade.in {
        box-sizing: border-box !important;
        position: fixed !important;
        top: 6% !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        width: 520px !important;
        max-width: calc(100vw - 24px) !important;
        max-height: calc(100dvh - 12vh) !important;
        margin: 0 !important;
        transform: translateX(-50%) !important;
        z-index: 100050 !important;
        overflow: hidden !important;
        border-radius: 8px !important;
        box-shadow: 0 18px 44px rgba(0, 0, 0, 0.35) !important;
    }
    #modal-excluir.prod-modal,
    #atualizar-estoque.prod-modal {
        width: 440px !important;
    }
    .prod-modal .modal-header {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 10px;
        padding: 11px 16px !important;
        text-align: left !important;
        text-align-last: left !important;
    }
    .prod-modal .modal-header h5 {
        order: 1;
        margin: 0 !important;
        font-size: 16px !important;
        font-weight: 600 !important;
        line-height: 1.3 !important;
        text-align: left !important;
    }
    .prod-modal .modal-header .close {
        order: 2;
        float: none !important;
        margin: 0 !important;
        padding: 2px 6px;
        color: #ffffff !important;
        opacity: 0.92;
        text-shadow: none !important;
        font-size: 22px;
        line-height: 1;
    }
    .prod-modal .modal-header .close:hover {
        opacity: 1;
    }
    .prod-modal .modal-body {
        max-height: calc(100dvh - 200px) !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        padding: 16px !important;
        box-sizing: border-box !important;
    }
    .prod-modal .modal-body * {
        box-sizing: border-box;
    }
    .prod-modal .modal-body label {
        position: static !important;
        top: auto !important;
        display: block;
        margin: 0 0 5px 0 !important;
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.3;
    }
    .prod-modal .modal-body input[type="text"],
    .prod-modal .modal-body input[type="number"],
    .prod-modal .modal-body select {
        width: 100% !important;
        max-width: 100% !important;
        height: 34px !important;
        line-height: normal !important;
        padding: 5px 10px !important;
        margin: 0 !important;
        float: none !important;
        box-sizing: border-box !important;
        font-size: 13px !important;
        border-radius: 5px !important;
    }
    .prod-modal .modal-body textarea {
        width: 100% !important;
        max-width: 100% !important;
        min-height: 58px !important;
        padding: 7px 10px !important;
        margin: 0 !important;
        float: none !important;
        box-sizing: border-box !important;
        font-size: 13px !important;
        line-height: 1.4 !important;
        border-radius: 5px !important;
        resize: vertical;
    }
    .prod-modal .modal-body select {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        line-height: 32px !important;
        overflow: hidden !important;
        padding: 0 28px 0 10px !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 9px center !important;
        background-size: 12px 12px !important;
    }
    .prod-modal .modal-body .control-group {
        margin-bottom: 12px;
    }
    .prod-modal .modal-body .control-group:last-child {
        margin-bottom: 0;
    }
    .prod-modal .modal-footer {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        justify-content: flex-end !important;
        gap: 8px !important;
        padding: 10px 16px !important;
        margin: 0 !important;
    }
    .prod-modal .modal-footer::before,
    .prod-modal .modal-footer::after {
        display: none !important;
        content: none !important;
    }
    .prod-modal .modal-footer .button {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        width: auto !important;
        min-width: 0 !important;
        max-width: none !important;
        height: 32px !important;
        margin: 0 !important;
        padding: 0 !important;
        box-sizing: border-box !important;
    }
    .prod-modal .modal-footer .button .button__icon {
        height: 100% !important;
        padding: 0 9px !important;
        flex-shrink: 0;
    }
    .prod-modal .modal-footer .button .button__text2 {
        height: 100% !important;
        padding: 0 12px !important;
        white-space: nowrap !important;
    }

    /* Estilos específicos dos modais de Estoque e Exclusão */
    .est-prod-banner {
        display: flex;
        align-items: center;
        gap: 7px;
        padding: 7px 10px;
        margin-bottom: 12px;
        border-radius: 6px;
        background: rgba(148, 163, 184, 0.14);
        border: 1px solid rgba(148, 163, 184, 0.35);
        font-size: 12.8px;
        font-weight: 600;
        line-height: 1.35;
        word-break: break-word;
    }
    .est-prod-banner i {
        color: #0284c7;
        font-size: 16px;
        flex-shrink: 0;
    }
    .est-summary-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 12px;
    }
    .est-summary-card {
        padding: 8px 10px;
        border-radius: 6px;
        background: rgba(148, 163, 184, 0.10);
        border: 1px solid rgba(148, 163, 184, 0.32);
        text-align: center;
    }
    .est-summary-card small {
        display: block;
        font-size: 11px;
        opacity: 0.78;
        margin-bottom: 2px;
        font-weight: 600;
    }
    .est-summary-card strong {
        font-size: 18px;
        font-weight: 700;
        line-height: 1.15;
    }
    .est-summary-card.preview-entrada strong {
        color: #16a34a;
    }
    .est-summary-card.preview-saida strong {
        color: #ea580c;
    }
    .est-summary-card.preview-negativo strong {
        color: #dc2626;
    }
    .est-tipo-group {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .est-tipo-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 34px;
        padding: 0 10px;
        border-radius: 6px;
        border: 1px solid rgba(148, 163, 184, 0.45);
        background: rgba(148, 163, 184, 0.12);
        color: inherit;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .est-tipo-btn:hover {
        border-color: rgba(148, 163, 184, 0.8);
    }
    .est-tipo-btn.active-entrada {
        background: #16a34a;
        border-color: #15803d;
        color: #ffffff;
    }
    .est-tipo-btn.active-saida {
        background: #dc2626;
        border-color: #b91c1c;
        color: #ffffff;
    }
    .est-tipo-btn.active-avaria {
        background: #d97706;
        border-color: #b45309;
        color: #ffffff;
    }
    .est-devpc-wrap {
        padding: 9px 10px;
        border-radius: 6px;
        border: 1px solid rgba(148, 163, 184, 0.35);
        background: rgba(148, 163, 184, 0.08);
    }
    .est-yesno-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        margin-top: 4px;
    }
    .est-yesno-opt {
        display: flex !important;
        align-items: center !important;
        gap: 7px;
        margin: 0 !important;
        padding: 6px 10px;
        border-radius: 6px;
        border: 1px solid rgba(148, 163, 184, 0.45);
        background: rgba(148, 163, 184, 0.10);
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
    }
    .est-yesno-opt input {
        margin: 0 !important;
        flex-shrink: 0;
    }
    .est-yesno-opt.is-selected {
        border-color: #2563eb;
        background: rgba(37, 99, 235, 0.12);
    }
    .est-error-inline {
        margin-top: 6px;
        font-size: 12px;
        font-weight: 600;
        color: #dc2626;
        display: none;
    }

    @media (max-width: 480px) {
        .est-tipo-group {
            grid-template-columns: minmax(0, 1fr);
        }
        .prod-modal.modal,
        .prod-modal.modal.fade.in {
            top: 4% !important;
            max-width: calc(100vw - 16px) !important;
            max-height: calc(100dvh - 8vh) !important;
        }
        .prod-modal .modal-body {
            padding: 14px !important;
            max-height: calc(100dvh - 175px) !important;
        }
        .prod-modal .modal-footer {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(0, 1fr)) !important;
            gap: 8px !important;
        }
        .prod-modal .modal-footer .button {
            width: 100% !important;
            min-width: 0 !important;
            max-width: none !important;
            justify-content: flex-start !important;
        }
        .prod-modal .modal-footer .button .button__icon {
            flex: 0 0 auto !important;
        }
        .prod-modal .modal-footer .button .button__text2 {
            flex: 1 1 auto !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
    }
</style>

<!-- Modal Atualizar Estoque (Entrada / Saída + Motivo) -->
<div id="atualizar-estoque" class="modal hide fade prod-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <form action="<?= site_url('produtos/atualizar_estoque') ?>" method="post" id="formEstoque">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5><i class="bx bx-transfer-alt"></i> Atualizar Estoque</h5>
        </div>
        <div class="modal-body">
            <input type="hidden" id="idProdutoEstoque" class="idProduto" name="id" value="" />
            <input type="hidden" name="return_to" value="<?= htmlspecialchars($context) ?>" />
            <input type="hidden" id="estoqueTipo" name="tipo" value="entrada" />
            <input type="hidden" id="estoqueAtual" name="estoqueAtual" value="0" />

            <div class="est-prod-banner" id="estoqueProdBanner" style="display:none;">
                <i class="bx bx-package"></i>
                <span id="estoqueProdNome"></span>
            </div>

            <div class="control-group" id="estoqueVariacaoWrap" style="display:none;">
                <label for="estoqueVariacaoSelect">Variação<span class="required">*</span></label>
                <select id="estoqueVariacaoSelect" name="variacao_id"></select>
            </div>

            <div class="est-summary-grid">
                <div class="est-summary-card">
                    <small>Estoque Atual</small>
                    <strong id="estoqueAtualDisplay">0</strong>
                </div>
                <div class="est-summary-card" id="estoqueNovoCard">
                    <small>Novo Estoque</small>
                    <strong id="estoqueNovoDisplay">0</strong>
                </div>
            </div>

            <div class="control-group">
                <label>Operação</label>
                <div class="est-tipo-group">
                    <button type="button" class="est-tipo-btn active-entrada" data-tipo="entrada">
                        <i class="bx bx-plus-circle"></i> Adicionar (+)
                    </button>
                    <button type="button" class="est-tipo-btn" data-tipo="saida">
                        <i class="bx bx-minus-circle"></i> Retirar (-)
                    </button>
                    <button type="button" class="est-tipo-btn" data-tipo="avaria">
                        <i class="bx bx-error-circle"></i> Avaria
                    </button>
                </div>
            </div>

            <div class="control-group est-devpc-wrap" id="estoqueDevolucaoPcWrap" style="display:none;">
                <label>Enviar produto para a aba Devoluções no Pedido de Compra?</label>
                <div class="est-yesno-grid">
                    <label class="est-yesno-opt is-selected">
                        <input type="radio" name="enviar_devolucao_pc" value="1" checked />
                        <span>Sim</span>
                    </label>
                    <label class="est-yesno-opt">
                        <input type="radio" name="enviar_devolucao_pc" value="0" />
                        <span>Não</span>
                    </label>
                </div>
                <div id="estoqueFornecedorWrap" style="margin-top: 8px;">
                    <label for="estoqueFornecedor">Fornecedor da peça</label>
                    <input id="estoqueFornecedor" type="text" name="fornecedor" maxlength="160" placeholder="Digite o fornecedor para devolução..." autocomplete="off" />
                </div>
            </div>

            <div class="control-group">
                <label for="estoque">Quantidade<span class="required">*</span></label>
                <input id="estoque" type="text" inputmode="numeric" name="estoque" value="" placeholder="Ex.: 5" autocomplete="off" />
                <div class="est-error-inline" id="estoqueErrorMsg"></div>
            </div>

            <div class="control-group">
                <label for="estoqueMotivo">Motivo da alteração</label>
                <textarea id="estoqueMotivo" name="motivo" rows="2" maxlength="255" placeholder="Ex.: Avaria, perda, devolução, ajuste de inventário..."></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-primary" id="btnSalvarEstoque">
                <span class="button__icon"><i class="bx bx-sync"></i></span>
                <span class="button__text2">Atualizar</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Copiar Produto -->
<div id="modal-copiar-produto" class="modal hide fade prod-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <form action="<?= site_url('produtos/copiar') ?>" method="post" id="formCopiarProduto">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5><i class="bx bx-copy"></i> Copiar Produto</h5>
        </div>
        <div class="modal-body">
            <input type="hidden" id="copiarProdId" name="id" value="" />
            <div class="est-prod-banner" id="copiarProdBanner" style="display:none;">
                <i class="bx bx-package"></i>
                <span id="copiarProdOrigemLabel"></span>
            </div>
            <div class="control-group">
                <label for="copiarProdDescricao">Descrição da cópia<span class="required">*</span></label>
                <input id="copiarProdDescricao" type="text" name="descricao" maxlength="80" required autocomplete="off" />
            </div>
            <div class="control-group">
                <label class="est-yesno-opt is-selected" style="width:100%; box-sizing:border-box;">
                    <input type="checkbox" id="copiarProdZerarEstoque" name="zerar_estoque" value="1" checked />
                    <span>Iniciar estoque zerado</span>
                </label>
            </div>
            <div class="est-error-inline" id="copiarProdErrorMsg"></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-success" id="btnConfirmarCopiarProd">
                <span class="button__icon"><i class="bx bx-copy"></i></span>
                <span class="button__text2">Copiar Produto</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Excluir Produto -->
<div id="modal-excluir" class="modal hide fade prod-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <form action="<?= site_url('produtos/excluir') ?>" method="post" id="formExcluirProduto">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5><i class="fas fa-trash-alt"></i> Excluir Produto</h5>
        </div>
        <div class="modal-body">
            <input type="hidden" id="idProdutoExcluir" class="idProduto" name="id" value="" />
            <input type="hidden" name="return_to" value="<?= htmlspecialchars($context) ?>" />
            <div class="est-prod-banner" id="excluirProdBanner" style="display:none;">
                <i class="bx bx-package"></i>
                <span id="excluirProdNome"></span>
            </div>
            <h5 style="text-align: center; margin: 6px 0;">Deseja realmente excluir este produto?</h5>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-warning" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-danger" id="btnConfirmarExcluirProd">
                <span class="button__icon"><i class="bx bx-trash"></i></span>
                <span class="button__text2">Excluir</span>
            </button>
        </div>
    </form>
</div>

<script type="text/javascript">
    (function () {
        var CONTEXT = <?= json_encode($context) ?>;
        var PODE_VER = <?= $podeVer ? 'true' : 'false' ?>;
        var PODE_ADICIONAR = <?= $podeAdicionar ? 'true' : 'false' ?>;
        var PODE_EDITAR = <?= $podeEditar ? 'true' : 'false' ?>;
        var PODE_EXCLUIR = <?= $podeExcluir ? 'true' : 'false' ?>;
        var RET_PARAM = <?= $isPC ? "'?return_to=pedido_compra'" : "''" ?>;
        var HIST_RET_PARAM = <?= $isPC ? "'&return_to=pedido_compra'" : "''" ?>;

        var URL_VISUALIZAR = '<?= site_url('produtos/visualizar/') ?>';
        var URL_EDITAR = '<?= site_url('produtos/editar/') ?>';
        var URL_COPIAR = '<?= site_url('produtos/copiar') ?>';
        var URL_ATUALIZAR_ESTOQUE = '<?= site_url('produtos/atualizar_estoque') ?>';
        var URL_ALTERNAR_ATIVO = '<?= site_url('produtos/alternar_ativo') ?>';
        var URL_EXCLUIR = '<?= site_url('produtos/excluir') ?>';

        var callbacks = {
            getExtraParams: null,
            onStockUpdated: null,
            onActiveToggled: null,
            onDeleted: null
        };

        function escHtml(text) {
            return String(text == null ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function fecharTodosMenusDots() {
            $('.prod-dots-menu.open').removeClass('open');
            $('.btn-prod-dots.active').removeClass('active');
        }

        function buildMenuHtml(r) {
            var id = parseInt(r.id, 10) || 0;
            var estoque = parseInt(r.estoque, 10) || 0;
            var estoqueMin = parseInt(r.estoqueMinimo, 10) || 0;
            var ctrlEst = (typeof r.controla_estoque === 'undefined' || parseInt(r.controla_estoque, 10) === 1);
            var isAtivo = (typeof r.ativo === 'undefined' || parseInt(r.ativo, 10) === 1);
            var descEsc = escHtml(r.descricao || '');
            var menu = '';

            if (PODE_VER) {
                menu += '<a href="' + URL_VISUALIZAR + id + RET_PARAM + '" class="btn-nwe prod-dots-item" title="Visualizar Produto"><i class="bx bx-show bx-xs"></i><span class="prod-dots-label">Visualizar</span></a>';
                menu += '<a href="' + URL_VISUALIZAR + id + '?tab=historico' + HIST_RET_PARAM + '" class="btn-nwe2 prod-dots-item" title="Histórico do Estoque"><i class="bx bx-history bx-xs"></i><span class="prod-dots-label">Histórico do Estoque</span></a>';
            }
            if (PODE_EDITAR) {
                menu += '<a href="' + URL_EDITAR + id + RET_PARAM + '" class="btn-nwe3 prod-dots-item" title="Editar Produto"><i class="bx bx-edit bx-xs"></i><span class="prod-dots-label">Editar</span></a>';
                if (CONTEXT !== 'pedido_compra') {
                    if (PODE_ADICIONAR) {
                        menu += '<a href="javascript:void(0);" class="prod-dots-item btn-prod-copiar" data-produto="' + id + '" data-nome="' + descEsc + '" title="Copiar Produto"><i class="bx bx-copy bx-xs"></i><span class="prod-dots-label">Copiar</span></a>';
                    } else {
                        menu += '<button type="button" class="prod-dots-item btn-prod-copiar is-disabled-action" disabled aria-disabled="true" title="Sem permissão para adicionar produtos"><i class="bx bx-copy bx-xs"></i><span class="prod-dots-label">Copiar</span></button>';
                    }
                }
                if (ctrlEst) {
                    menu += '<a href="#atualizar-estoque" role="button" data-toggle="modal" produto="' + id + '" estoque="' + estoque + '" data-min="' + estoqueMin + '" data-nome="' + descEsc + '" class="btn-nwe5 prod-dots-item" title="Atualizar Estoque"><i class="bx bx-transfer-alt bx-xs"></i><span class="prod-dots-label">Atualizar Estoque</span></a>';
                } else {
                    menu += '<a href="javascript:void(0);" class="btn-nwe5 prod-dots-item btn-estoque-disabled" title="Sempre em Estoque (Não Contado)"><i class="bx bx-transfer-alt bx-xs"></i><span class="prod-dots-label">Sempre em Estoque</span></a>';
                }
                if (isAtivo) {
                    menu += '<a href="javascript:void(0);" class="prod-dots-item btn-prod-toggle-ativo btn-prod-inativar" data-produto="' + id + '" data-ativo="1" data-nome="' + descEsc + '" title="Inativar Produto"><i class="bx bx-block bx-xs"></i><span class="prod-dots-label">Inativar</span></a>';
                } else {
                    menu += '<a href="javascript:void(0);" class="prod-dots-item btn-prod-toggle-ativo btn-prod-ativar" data-produto="' + id + '" data-ativo="0" data-nome="' + descEsc + '" title="Ativar Produto"><i class="bx bx-check-circle bx-xs"></i><span class="prod-dots-label">Ativar</span></a>';
                }
            }
            if (CONTEXT === 'pedido_compra' && PODE_VER) {
                var pcCompraAttr = escHtml(String(r.precoCompra || '0.00'));
                var pcVendaAttr = escHtml(String(r.precoVenda || '0.00'));
                var pcTemVar = parseInt(r.tem_variacoes, 10) === 1 ? 1 : 0;
                menu += '<a href="javascript:void(0);" class="prod-dots-item btn-pc-marcar-comprado" data-produto="' + id + '" data-estoque="' + estoque + '" data-preco-compra="' + pcCompraAttr + '" data-preco-venda="' + pcVendaAttr + '" data-tem-variacoes="' + pcTemVar + '" data-nome="' + descEsc + '" title="Marcar Peça como Comprada (Enviar para Conferência)"><i class="bx bx-cart-alt bx-xs"></i><span class="prod-dots-label">Peça Comprada</span></a>';

                var arqStatus = parseInt(r.pc_arquivado, 10) === 1 ? 1 : 0;
                var arqTipo = escHtml(r.pc_arquivado_tipo || 'permanente');
                var arqDias = Math.max(1, parseInt(r.pc_arquivado_dias, 10) || 7);
                if (arqStatus === 1) {
                    menu += '<a href="javascript:void(0);" class="prod-dots-item btn-pc-desarquivar-item" data-produto="' + id + '" data-nome="' + descEsc + '" title="Desarquivar no Pedido de Compra"><i class="bx bx-archive-out bx-xs"></i><span class="prod-dots-label">Desarquivar</span></a>';
                    menu += '<a href="javascript:void(0);" class="prod-dots-item btn-pc-arquivar-item" data-produto="' + id + '" data-estoque="' + estoque + '" data-nome="' + descEsc + '" data-arq-status="1" data-arq-tipo="' + arqTipo + '" data-arq-dias="' + arqDias + '" title="Alterar Regra de Arquivamento"><i class="bx bx-time-five bx-xs"></i><span class="prod-dots-label">Regra de Arquivo</span></a>';
                } else {
                    menu += '<a href="javascript:void(0);" class="prod-dots-item btn-pc-arquivar-item" data-produto="' + id + '" data-estoque="' + estoque + '" data-nome="' + descEsc + '" data-arq-status="0" data-arq-tipo="permanente" data-arq-dias="7" title="Arquivar no Pedido de Compra"><i class="bx bx-archive-in bx-xs"></i><span class="prod-dots-label">Arquivar</span></a>';
                }
            }
            if (PODE_EXCLUIR) {
                menu += '<a href="#modal-excluir" role="button" data-toggle="modal" produto="' + id + '" data-nome="' + descEsc + '" class="btn-nwe4 prod-dots-item" title="Excluir Produto"><i class="bx bx-trash-alt bx-xs"></i><span class="prod-dots-label">Excluir</span></a>';
            }

            return menu;
        }

        window.MaposProdutoAcoes = {
            setCallbacks: function (cbs) {
                callbacks = $.extend({}, callbacks, cbs || {});
            },
            buildMenuHtml: buildMenuHtml,
            fecharTodosMenusDots: fecharTodosMenusDots
        };

        $(document).ready(function () {
            $('#modal-copiar-produto').appendTo('body');
            $('#modal-copiar-produto').on('show show.bs.modal shown shown.bs.modal', function () {
                $('html, body').addClass('prod-modal-open');
            }).on('hidden hidden.bs.modal', function () {
                if (!$('.modal.in').length) {
                    $('html, body').removeClass('prod-modal-open');
                }
            });

            /* ── Clique e Submit AJAX: Copiar Produto ── */
            $(document).on('click', '.btn-prod-copiar', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var $btn = $(this);
                if ($btn.hasClass('is-disabled-action') || $btn.prop('disabled')) return;
                var pid = parseInt($btn.attr('data-produto'), 10) || 0;
                var nomeOrig = $.trim($btn.attr('data-nome') || '');
                if (pid <= 0) return;
                fecharTodosMenusDots();
                $('#copiarProdId').val(pid);
                $('#copiarProdOrigemLabel').text('#' + pid + (nomeOrig ? (' — ' + nomeOrig) : ''));
                $('#copiarProdBanner').show();
                $('#copiarProdDescricao').val((nomeOrig ? (nomeOrig + ' - Cópia') : 'Produto - Cópia').slice(0, 80));
                $('#copiarProdZerarEstoque').prop('checked', true);
                $('#copiarProdErrorMsg').hide().text('');
                $('#btnConfirmarCopiarProd').prop('disabled', false);
                $('#modal-copiar-produto').modal('show');
            });

            $('#modal-copiar-produto').on('shown shown.bs.modal', function () {
                var $inp = $('#copiarProdDescricao');
                $inp.focus();
                if ($inp[0] && $inp[0].select) $inp[0].select();
            });

            $('#formCopiarProduto').on('submit', function (e) {
                e.preventDefault();
                var $btn = $('#btnConfirmarCopiarProd');
                if ($btn.prop('disabled')) return;
                var pid = parseInt($('#copiarProdId').val(), 10) || 0;
                var desc = $.trim($('#copiarProdDescricao').val());
                var zerar = $('#copiarProdZerarEstoque').is(':checked') ? 1 : 0;
                if (pid <= 0 || !desc) {
                    $('#copiarProdErrorMsg').text('Informe a descrição para a cópia do produto.').show();
                    return;
                }
                $btn.prop('disabled', true);
                $('#copiarProdErrorMsg').hide();
                $.ajax({
                    url: URL_COPIAR,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        id: pid,
                        descricao: desc,
                        zerar_estoque: zerar
                    }
                }).done(function (resp) {
                    if (resp && resp.result) {
                        $('#modal-copiar-produto').modal('hide');
                        if (resp.redirect) {
                            window.location.href = resp.redirect;
                        } else {
                            showToastMsg(resp.message || 'Produto copiado!', 'success');
                        }
                    } else {
                        $('#copiarProdErrorMsg').text((resp && resp.message) || 'Erro ao copiar produto.').show();
                        $btn.prop('disabled', false);
                    }
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação ao copiar produto.';
                    $('#copiarProdErrorMsg').text(msg).show();
                    $btn.prop('disabled', false);
                });
            });

            function syncEstoqueDevPcUi() {
                var isAvaria = $('#estoqueTipo').val() === 'avaria';
                $('#estoqueDevolucaoPcWrap').toggle(isAvaria);
                if (isAvaria) {
                    var enviar = $('input[name="enviar_devolucao_pc"]:checked').val() === '1';
                    $('.est-yesno-opt').removeClass('is-selected');
                    $('input[name="enviar_devolucao_pc"]:checked').closest('.est-yesno-opt').addClass('is-selected');
                    $('#estoqueFornecedorWrap').toggle(enviar);
                }
            }

            function setTipoOperacao(tipo) {
                var cleanTipo = (tipo === 'saida' || tipo === 'avaria') ? tipo : 'entrada';
                $('#estoqueTipo').val(cleanTipo);
                $('.est-tipo-btn').removeClass('active-entrada active-saida active-avaria');
                if (cleanTipo === 'saida') {
                    $('.est-tipo-btn[data-tipo="saida"]').addClass('active-saida');
                } else if (cleanTipo === 'avaria') {
                    $('.est-tipo-btn[data-tipo="avaria"]').addClass('active-avaria');
                } else {
                    $('.est-tipo-btn[data-tipo="entrada"]').addClass('active-entrada');
                }
                syncEstoqueDevPcUi();
                atualizarPreviewNovoEstoque();
            }

            function atualizarPreviewNovoEstoque() {
                var atual = parseInt($('#estoqueAtual').val(), 10);
                if (isNaN(atual)) atual = 0;
                var tipo = $('#estoqueTipo').val();
                var isSubtracao = (tipo === 'saida' || tipo === 'avaria');
                var qtd = parseInt(String($('#estoque').val() || '').replace(/[^\d]/g, ''), 10);
                if (isNaN(qtd)) qtd = 0;

                var novo = isSubtracao ? (atual - qtd) : (atual + qtd);
                $('#estoqueNovoDisplay').text(novo);

                var $card = $('#estoqueNovoCard').removeClass('preview-entrada preview-saida preview-negativo');
                if (qtd > 0) {
                    if (novo < 0) {
                        $card.addClass('preview-negativo');
                    } else if (isSubtracao) {
                        $card.addClass('preview-saida');
                    } else {
                        $card.addClass('preview-entrada');
                    }
                }
            }

            function getRowById(id) {
                return $('#produto-row-' + id + ', #pc-prod-row-' + id).first();
            }

            function syncEstoqueAtualFromVariacao() {
                if (!$('#estoqueVariacaoSelect option').length) return;
                var $opt = $('#estoqueVariacaoSelect option:selected');
                var estVar = parseInt($opt.attr('data-estoque'), 10);
                if (isNaN(estVar)) estVar = 0;
                $('#estoqueAtual').val(estVar);
                $('#estoqueAtualDisplay').text(estVar);
                atualizarPreviewNovoEstoque();
            }

            function showToastMsg(msg, type) {
                if (!msg) return;
                if (window.showMaposToast) {
                    window.showMaposToast(msg, type || 'success', 2400);
                }
            }

            /* ── Menu 3 Pontinhos Vertical ── */
            $(document).on('click', '.btn-prod-dots', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var $btn = $(this);
                var $menu = $btn.siblings('.prod-dots-menu');
                var isOpen = $menu.hasClass('open');

                fecharTodosMenusDots();

                if (!isOpen) {
                    var rect = this.getBoundingClientRect();
                    $menu.css({ visibility: 'hidden', display: 'block', top: '-9999px', left: '-9999px' });
                    var menuH = $menu.outerHeight() || 220;
                    var menuW = $menu.outerWidth() || 195;
                    $menu.css({ visibility: '', display: '' });

                    var leftPos = Math.max(8, Math.min(window.innerWidth - menuW - 8, rect.right - menuW));
                    var spaceBelow = window.innerHeight - rect.bottom - 8;
                    var topPos = (spaceBelow >= menuH || rect.top < menuH + 8)
                        ? Math.min(window.innerHeight - menuH - 8, rect.bottom + 4)
                        : Math.max(8, rect.top - menuH - 4);

                    $menu.css({ top: topPos + 'px', left: leftPos + 'px' }).addClass('open');
                    $btn.addClass('active');
                }
            });

            $(document).on('click', '.prod-dots-menu a.prod-dots-item', function () {
                if ($(this).hasClass('btn-estoque-disabled')) {
                    return false;
                }
                fecharTodosMenusDots();
            });

            $(document).on('click', function (e) {
                if (!$(e.target).closest('.prod-dots-wrap').length) {
                    fecharTodosMenusDots();
                }
            });

            $(window).on('scroll resize', fecharTodosMenusDots);
            $('.table-responsive, #pcPrioridadesScroll, #pcPedidosListContainer').on('scroll', fecharTodosMenusDots);

            /* ── Popular Modais ao Clicar nos Itens ── */
            $(document).on('click', 'a[produto]', function () {
                var $a = $(this);
                var produtoId = $a.attr('produto') || '';
                var estoque = parseInt($a.attr('estoque'), 10);
                if (isNaN(estoque)) estoque = 0;
                var nome = $a.attr('data-nome') || '';

                $('.idProduto').val(produtoId);
                $('#estoqueAtual').val(estoque);
                $('#estoqueAtualDisplay').text(estoque);
                $('#estoque').val('');
                $('#estoqueMotivo').val('');
                $('#estoqueFornecedor').val('');
                $('input[name="enviar_devolucao_pc"][value="1"]').prop('checked', true);
                $('#estoqueErrorMsg').hide().text('');
                $('#btnSalvarEstoque').prop('disabled', false);
                $('#btnConfirmarExcluirProd').prop('disabled', false);
                setTipoOperacao('entrada');

                var $row = getRowById(produtoId);
                var rawVars = $row.length ? ($row.attr('data-variacoes') || '') : '';
                var parsedVars = [];
                if (rawVars) {
                    try {
                        parsedVars = JSON.parse(rawVars);
                    } catch (e) {
                        parsedVars = [];
                    }
                }
                var countedVars = $.grep(Array.isArray(parsedVars) ? parsedVars : [], function (v) {
                    return typeof v.controla_estoque === 'undefined' || parseInt(v.controla_estoque, 10) === 1;
                });

                if (countedVars.length > 0) {
                    var $selVar = $('#estoqueVariacaoSelect').empty();
                    var preSel = $row.find('.prod-var-select').val() || '';
                    var foundPre = false;
                    $.each(countedVars, function (_, v) {
                        var vidStr = String(v.id);
                        if (preSel !== '' && vidStr === String(preSel)) {
                            foundPre = true;
                        }
                        $selVar.append(
                            $('<option></option>')
                                .val(vidStr)
                                .attr('data-estoque', parseInt(v.estoque, 10) || 0)
                                .text((v.nome || '') + ' (Est.: ' + (parseInt(v.estoque, 10) || 0) + ')')
                        );
                    });
                    if (foundPre) {
                        $selVar.val(String(preSel));
                    }
                    $('#estoqueVariacaoWrap').show();
                    syncEstoqueAtualFromVariacao();
                } else {
                    $('#estoqueVariacaoWrap').hide();
                    $('#estoqueVariacaoSelect').empty();
                }

                if (nome) {
                    $('#estoqueProdNome').text('#' + produtoId + ' — ' + nome);
                    $('#estoqueProdBanner').show();
                    $('#excluirProdNome').text('#' + produtoId + ' — ' + nome);
                    $('#excluirProdBanner').show();
                } else {
                    $('#estoqueProdBanner').hide();
                    $('#excluirProdBanner').hide();
                }
            });

            $('#estoqueVariacaoSelect').on('change', function () {
                syncEstoqueAtualFromVariacao();
                $('#estoqueErrorMsg').hide();
            });

            $('#atualizar-estoque').on('shown shown.bs.modal', function () {
                $('#estoque').focus();
            });

            $(document).on('click', '.est-tipo-btn', function () {
                setTipoOperacao($(this).attr('data-tipo'));
                $('#estoqueErrorMsg').hide();
                $('#estoque').focus();
            });

            $(document).on('change', 'input[name="enviar_devolucao_pc"]', syncEstoqueDevPcUi);

            $('#estoque').on('input', function () {
                var raw = String($(this).val() || '');
                if (raw.indexOf('-') !== -1) {
                    setTipoOperacao('saida');
                    raw = raw.replace(/-/g, '');
                } else if (raw.indexOf('+') !== -1) {
                    setTipoOperacao('entrada');
                    raw = raw.replace(/\+/g, '');
                }
                var digits = raw.replace(/[^\d]/g, '');
                if ($(this).val() !== digits) {
                    $(this).val(digits);
                }
                $('#estoqueErrorMsg').hide();
                atualizarPreviewNovoEstoque();
            });

            /* ── Submit AJAX: Atualizar Estoque (+/- + Motivo) ── */
            $('#formEstoque').on('submit', function (e) {
                e.preventDefault();
                var $form = $(this);
                var $btn = $('#btnSalvarEstoque');
                if ($btn.prop('disabled')) return;

                var id = parseInt($('#idProdutoEstoque').val(), 10) || 0;
                var tipoRaw = $('#estoqueTipo').val();
                var tipo = (tipoRaw === 'saida' || tipoRaw === 'avaria') ? tipoRaw : 'entrada';
                var qtd = parseInt(String($('#estoque').val() || '').replace(/[^\d]/g, ''), 10) || 0;
                var motivo = $.trim($('#estoqueMotivo').val());
                var enviarDevPc = (tipo === 'avaria' && $('input[name="enviar_devolucao_pc"]:checked').val() === '1') ? 1 : 0;
                var fornecedorAv = enviarDevPc ? $.trim($('#estoqueFornecedor').val()) : '';

                if (qtd <= 0) {
                    $('#estoqueErrorMsg').text('Informe uma quantidade válida maior que zero.').show();
                    $('#estoque').focus();
                    return;
                }

                $btn.prop('disabled', true);
                var params = $.extend({}, callbacks.getExtraParams ? callbacks.getExtraParams() : {}, {
                    id: id,
                    tipo: tipo,
                    estoque: qtd,
                    motivo: motivo,
                    enviar_devolucao_pc: enviarDevPc,
                    fornecedor: fornecedorAv,
                    return_to: CONTEXT,
                    ajax: 1,
                    _: Date.now()
                });
                if ($('#estoqueVariacaoSelect option').length > 0) {
                    params.variacao_id = parseInt($('#estoqueVariacaoSelect').val(), 10) || 0;
                }

                $.getJSON(URL_ATUALIZAR_ESTOQUE, params).done(function (resp) {
                    if (resp && resp.result) {
                        $('#atualizar-estoque').modal('hide');
                        if (callbacks.onStockUpdated) {
                            callbacks.onStockUpdated(resp, getRowById(id));
                        }
                        showToastMsg(resp.message || 'Estoque atualizado com sucesso!', 'success');
                    } else {
                        $('#estoqueErrorMsg').text((resp && resp.message) || 'Erro ao atualizar estoque.').show();
                    }
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação ao atualizar estoque.';
                    $('#estoqueErrorMsg').text(msg).show();
                }).always(function () {
                    $btn.prop('disabled', false);
                });
            });

            /* ── Clique AJAX: Inativar / Ativar Direto no Menu de Ações ── */
            $(document).on('click', '.btn-prod-toggle-ativo', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var $item = $(this);
                if ($item.attr('data-busy') === '1') return;

                var id = parseInt($item.attr('data-produto'), 10) || 0;
                if (id <= 0) return;

                var estavaAtivo = parseInt($item.attr('data-ativo'), 10) === 1;
                var novoAtivo = estavaAtivo ? 0 : 1;

                $item.attr('data-busy', '1');
                fecharTodosMenusDots();

                var params = $.extend({}, callbacks.getExtraParams ? callbacks.getExtraParams() : {}, {
                    id: id,
                    ativo: novoAtivo,
                    return_to: CONTEXT,
                    ajax: 1,
                    _: Date.now()
                });

                $.getJSON(URL_ALTERNAR_ATIVO, params).done(function (resp) {
                    if (resp && resp.result) {
                        if (callbacks.onActiveToggled) {
                            callbacks.onActiveToggled(resp, getRowById(id));
                        }
                        showToastMsg(resp.message || 'Status atualizado!', 'success');
                    } else {
                        showToastMsg((resp && resp.message) || 'Não foi possível alterar o status.', 'error');
                    }
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação ao alterar status.';
                    showToastMsg(msg, 'error');
                }).always(function () {
                    $item.removeAttr('data-busy');
                });
            });

            /* ── Submit AJAX: Excluir Produto ── */
            $('#formExcluirProduto').on('submit', function (e) {
                e.preventDefault();
                var $btn = $('#btnConfirmarExcluirProd');
                if ($btn.prop('disabled')) return;

                var id = parseInt($('#idProdutoExcluir').val(), 10) || 0;
                if (id <= 0) return;

                $btn.prop('disabled', true);
                var params = $.extend({}, callbacks.getExtraParams ? callbacks.getExtraParams() : {}, {
                    id: id,
                    return_to: CONTEXT,
                    ajax: 1,
                    _: Date.now()
                });

                $.getJSON(URL_EXCLUIR, params).done(function (resp) {
                    if (resp && resp.result) {
                        $('#modal-excluir').modal('hide');
                        if (callbacks.onDeleted) {
                            callbacks.onDeleted(resp, getRowById(id));
                        }
                        showToastMsg(resp.message || 'Produto excluído com sucesso!', 'success');
                    } else {
                        showToastMsg((resp && resp.message) || 'Erro ao excluir produto.', 'error');
                    }
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação ao excluir produto.';
                    showToastMsg(msg, 'error');
                }).always(function () {
                    $btn.prop('disabled', false);
                });
            });

            /* ── Ao ir para Editar/Visualizar em Pedido de Compra, envia vizinho como fallback de foco ── */
            if (CONTEXT === 'pedido_compra') {
                $(document).on('click', '#pcTabelaProdutosBody a[href*="produtos/editar"], #pcTabelaProdutosBody a[href*="produtos/visualizar"]', function () {
                    var $link = $(this);
                    var href = $link.attr('href') || '';
                    if (!href || href.indexOf('fallback_focus_id=') !== -1) return;
                    var $row = $link.closest('tr');
                    if (!$row.length) return;
                    var $neighbor = $row.prev('tr[id^="pc-prod-row-"]');
                    if (!$neighbor.length) $neighbor = $row.next('tr[id^="pc-prod-row-"]');
                    if (!$neighbor.length) return;
                    var neighborId = parseInt(String($neighbor.attr('id')).replace('pc-prod-row-', ''), 10) || 0;
                    if (neighborId > 0) {
                        $link.attr('href', href + (href.indexOf('?') === -1 ? '?' : '&') + 'fallback_focus_id=' + neighborId);
                    }
                });
            }
        });
    })();
</script>
