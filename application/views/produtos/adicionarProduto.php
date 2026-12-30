<style>
    .produto-form-card {
        padding: 18px 22px 10px 22px;
        box-sizing: border-box;
    }

    .produto-section-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #475569;
        margin: 4px 0 12px 0;
        padding-bottom: 6px;
        border-bottom: 2px solid rgba(72, 192, 192, 0.35);
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .produto-section-title i {
        color: #48C0C0;
        font-size: 16px;
    }

    .produto-grid-row {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        gap: 14px;
        margin-bottom: 14px;
        width: 100%;
        box-sizing: border-box;
    }

    .produto-field {
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        min-width: 0;
        box-sizing: border-box;
    }

    .produto-field.col-2 { flex: 1 1 140px; }
    .produto-field.col-3 { flex: 1 1 180px; }
    .produto-field.col-4 { flex: 1.5 1 220px; }
    .produto-field.col-6 { flex: 2 1 300px; }
    .produto-field.col-8 { flex: 3 1 360px; }
    .produto-field.col-12 { flex: 1 1 100%; }

    .cat-inline-wrap {
        display: flex;
        align-items: center;
        gap: 6px;
        width: 100%;
    }
    .cat-inline-wrap select {
        flex: 1 1 auto;
        min-width: 0;
    }
    #formProduto .btn-cat-quick {
        height: 36px !important;
        min-height: 36px !important;
        width: 36px !important;
        min-width: 36px !important;
        padding: 0 !important;
        margin: 0 !important;
        border-radius: 6px !important;
        border: 1px solid #cbd5e1 !important;
        background: #f8fafc !important;
        color: #334155 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer;
        flex-shrink: 0;
        font-size: 16px;
    }
    #formProduto .btn-cat-quick:hover {
        background: #e2e8f0 !important;
        border-color: #94a3b8 !important;
    }
    .cat-quick-box {
        display: none;
        margin-top: 6px;
        gap: 6px;
        align-items: center;
    }
    .cat-quick-box.open {
        display: flex;
    }
    #formProduto .cat-quick-box input {
        font-size: 12.5px !important;
    }
    .cat-quick-box button {
        height: 36px;
        padding: 0 12px;
        border-radius: 6px;
        border: none;
        background: #0ea5e9;
        color: #fff;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .produto-field label {
        font-size: 12.5px !important;
        font-weight: 600 !important;
        line-height: 18px !important;
        height: 18px !important;
        margin: 0 0 6px 0 !important;
        padding: 0 !important;
        color: #334155;
        display: flex !important;
        align-items: center !important;
        gap: 4px;
        position: static !important;
        top: auto !important;
        white-space: nowrap;
    }

    .produto-field label .required {
        color: #ef4444;
        font-weight: 700;
    }

    /* Altura e estilo 100% uniformes (36px) para todos os inputs (incluindo type="tel" do maskMoney), selects e botões */
    #formProduto input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]),
    #formProduto select,
    #formProduto .btn-calc-lucro,
    #formProduto .lucro-percent-wrap {
        height: 36px !important;
        min-height: 36px !important;
        max-height: 36px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
        border-radius: 6px !important;
        font-size: 13px !important;
        vertical-align: middle !important;
    }

    #formProduto input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]),
    #formProduto select,
    #formProduto textarea {
        width: 100% !important;
        max-width: 100% !important;
        border: 1px solid #cbd5e1 !important;
        background-color: #ffffff !important;
        color: #1e293b !important;
        box-shadow: none !important;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    #formProduto input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]) {
        padding: 0 10px !important;
        line-height: 34px !important;
    }

    #formProduto .mapos-barcode-field > input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]) {
        padding: 0 38px 0 10px !important;
        text-overflow: ellipsis;
    }

    #formProduto select {
        padding: 0 28px 0 10px !important;
        line-height: 34px !important;
    }

    #formProduto textarea {
        padding: 8px 10px !important;
        font-size: 13px !important;
        line-height: 1.45 !important;
        border-radius: 6px !important;
        box-sizing: border-box !important;
        margin: 0 !important;
        resize: vertical;
        min-height: 76px;
    }

    #formProduto input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]):focus,
    #formProduto select:focus,
    #formProduto textarea:focus {
        border-color: #48C0C0 !important;
        box-shadow: 0 0 0 3px rgba(72, 192, 192, 0.18) !important;
    }

    #formProduto input[readonly],
    #formProduto input[disabled] {
        background-color: #f8fafc !important;
        color: #64748b !important;
        border: 1px solid #94a3b8 !important;
        cursor: not-allowed !important;
        opacity: 1 !important;
    }

    /* Destaque sutil no Status Ativo / Desativado */
    #formProduto #ativo.status-ativo {
        border-color: #10b981 !important;
        background-color: #f0fdf4 !important;
        color: #065f46 !important;
        font-weight: 700;
    }

    #formProduto #ativo.status-inativo {
        border-color: #ef4444 !important;
        background-color: #fef2f2 !important;
        color: #991b1b !important;
        font-weight: 700;
    }

    /* Destaque sutil no Controle de Estoque */
    #formProduto #controla_estoque.estoque-sempre,
    #formProduto .var-controla-estoque.estoque-sempre {
        border-color: #0ea5e9 !important;
        background-color: #f0f9ff !important;
        color: #0369a1 !important;
        font-weight: 700;
    }

    /* Bloco de Lucro perfeitamente casado em altura (36px) */
    .lucro-inline-group {
        display: flex;
        align-items: center;
        gap: 6px;
        width: 100%;
        height: 36px !important;
        box-sizing: border-box;
    }

    .lucro-inline-group select {
        flex: 1.2 1 110px;
        min-width: 100px;
    }

    .lucro-percent-wrap {
        flex: 1 1 100px;
        min-width: 90px;
        display: flex !important;
        align-items: stretch !important;
        border: 1px solid #cbd5e1 !important;
        background-color: #ffffff !important;
        overflow: hidden;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    .lucro-percent-wrap:focus-within {
        border-color: #48C0C0 !important;
        box-shadow: 0 0 0 3px rgba(72, 192, 192, 0.18) !important;
    }

    #formProduto .lucro-percent-wrap input {
        border: none !important;
        box-shadow: none !important;
        border-radius: 0 !important;
        height: 34px !important;
        min-height: 34px !important;
        max-height: 34px !important;
        line-height: 34px !important;
        padding: 0 8px !important;
        text-align: right;
        font-weight: 600;
        flex: 1 1 auto;
        min-width: 0;
        background: transparent !important;
    }

    .lucro-percent-suffix {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 9px;
        height: 34px;
        background-color: #f1f5f9;
        border-left: 1px solid #cbd5e1;
        color: #475569;
        font-weight: 700;
        font-size: 12.5px;
        user-select: none;
        flex-shrink: 0;
    }

    #formProduto .btn-calc-lucro {
        padding: 0 14px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px;
        font-weight: 600 !important;
        line-height: 1 !important;
        white-space: nowrap;
        flex-shrink: 0;
        border: 1px solid #088a74 !important;
    }

    /* Botões inferiores limpos e na mesma altura (36px) */
    .produto-actions-bar {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        width: 100%;
    }

    .produto-actions-bar .button {
        margin: 0 !important;
        height: 36px !important;
        min-height: 36px !important;
        max-height: 36px !important;
        min-width: 145px !important;
        max-width: 175px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        border-radius: 6px !important;
        padding: 0 !important;
        box-sizing: border-box !important;
    }

    .produto-actions-bar .button .button__icon {
        width: 38px !important;
        height: 100% !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        background: rgba(0, 0, 0, 0.12) !important;
        flex-shrink: 0;
    }

    .produto-actions-bar .button .button__text2 {
        flex: 1 1 auto;
        justify-content: center !important;
        padding: 0 12px !important;
        font-weight: 600;
        font-size: 13px;
    }

    #formProduto .produto-field.error input,
    #formProduto .produto-field.error select {
        border-color: #ef4444 !important;
    }

    .produto-field .help-inline {
        color: #ef4444;
        font-size: 11.5px;
        margin-top: 3px;
    }

    @media (max-width: 768px) {
        .produto-form-card {
            padding: 12px 12px 6px 12px;
        }
        .produto-grid-row {
            gap: 10px;
            margin-bottom: 10px;
        }
        .produto-field.col-2,
        .produto-field.col-3 {
            flex: 1 1 calc(50% - 6px);
            min-width: 130px;
        }
        .produto-field.col-4,
        .produto-field.col-6,
        .produto-field.col-8,
        .produto-field.col-12 {
            flex: 1 1 100%;
        }
        .lucro-inline-group {
            flex-wrap: nowrap;
        }
        .lucro-inline-group select {
            flex: 1 1 95px;
            min-width: 85px;
        }
        .lucro-percent-wrap {
            flex: 1 1 90px;
            min-width: 80px;
        }
        .produto-actions-bar .button {
            flex: 1 1 135px;
        }
    }

    /* Bloco de Variações (Marcas com preços individuais) */
    .var-switch-wrap {
        margin-bottom: 14px;
        padding: 10px 14px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;
    }

    .var-switch-label {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        margin: 0 !important;
        cursor: pointer;
        user-select: none;
    }

    .var-switch-control {
        position: relative;
        display: inline-block;
        width: 42px;
        height: 24px;
        flex-shrink: 0;
    }

    .var-switch-control input[type="checkbox"] {
        opacity: 0;
        width: 0;
        height: 0;
        position: absolute;
        margin: 0;
    }

    .var-switch-slider {
        position: absolute;
        inset: 0;
        background-color: #cbd5e1;
        border-radius: 999px;
        transition: background-color 0.2s ease, box-shadow 0.2s ease;
    }

    .var-switch-slider::before {
        content: "";
        position: absolute;
        height: 18px;
        width: 18px;
        left: 3px;
        top: 3px;
        background-color: #ffffff;
        border-radius: 50%;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.25);
        transition: transform 0.2s ease;
    }

    .var-switch-control input:checked + .var-switch-slider {
        background-color: #0284c7;
    }

    .var-switch-control input:checked + .var-switch-slider::before {
        transform: translateX(18px);
    }

    .var-switch-control input:focus-visible + .var-switch-slider {
        box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.25);
    }

    .var-switch-text {
        display: flex;
        flex-direction: column;
        gap: 1px;
    }

    .var-switch-text strong {
        font-size: 13px;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.25;
    }

    .var-switch-text small {
        font-size: 11.5px;
        color: #64748b;
        line-height: 1.3;
    }

    .var-panel {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 12px 14px;
        margin-bottom: 14px;
        box-sizing: border-box;
    }

    .var-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 10px;
        flex-wrap: wrap;
    }

    .var-panel-title {
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .var-panel-title i {
        color: #0284c7;
        font-size: 15px;
    }

    .var-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 12px 14px;
        margin-bottom: 10px;
        box-sizing: border-box;
    }

    .var-card:last-child {
        margin-bottom: 0;
    }

    .var-card-head {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
    }

    .var-card-idx {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        height: 28px;
        padding: 0 7px;
        border-radius: 6px;
        background: #e0f2fe;
        color: #0369a1;
        font-size: 12px;
        font-weight: 700;
        flex-shrink: 0;
    }

    .var-card-nome-wrap {
        flex: 1 1 auto;
        min-width: 0;
    }

    #formProduto .var-card input.var-input-error {
        border-color: #ef4444 !important;
    }

    .var-panel-foot {
        margin-top: 10px;
        display: flex;
        justify-content: flex-end;
    }

    .btn-var-remove {
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        border: 1px solid #fca5a5;
        background: #fef2f2;
        color: #dc2626;
        cursor: pointer;
        padding: 0;
        flex-shrink: 0;
        transition: all 0.15s ease;
    }

    .btn-var-remove:hover {
        background: #dc2626;
        color: #ffffff;
        border-color: #dc2626;
    }

    .var-photo-ctrl {
        position: relative;
        display: inline-flex;
        align-items: center;
        flex-shrink: 0;
    }

    .btn-var-photo {
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        border: 1px dashed #94a3b8;
        background: #f8fafc;
        color: #475569;
        cursor: pointer;
        padding: 0;
        overflow: hidden;
        transition: all 0.15s ease;
    }

    .btn-var-photo:hover {
        border-color: #0f766e;
        color: #0f766e;
        background: #f0fdfa;
    }

    .btn-var-photo.has-img {
        border-style: solid;
        border-color: #0f766e;
        padding: 0;
    }

    .btn-var-photo img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .btn-var-photo-clear {
        position: absolute;
        top: -6px;
        right: -6px;
        width: 18px;
        height: 18px;
        border-radius: 999px;
        border: 1px solid #fff;
        background: #dc2626;
        color: #fff;
        font-size: 11px;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        cursor: pointer;
    }

    .btn-var-photo-clear[hidden] {
        display: none;
    }

    #varErrorAlert {
        color: #ef4444;
        font-size: 12px;
        font-weight: 600;
    }

    .var-count-badge {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
    }

    @keyframes varCardPopIn {
        0% {
            opacity: 0;
            transform: translateY(10px) scale(0.985);
            border-color: #0ea5e9;
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.22);
        }
        100% {
            opacity: 1;
            transform: translateY(0) scale(1);
            border-color: #cbd5e1;
            box-shadow: none;
        }
    }

    .var-card.var-card-new {
        animation: varCardPopIn 0.45s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }

    /* Botão Flutuante (+) animado para adicionar variações */
    .fab-add-variacao {
        position: fixed;
        right: 22px;
        bottom: 24px;
        z-index: 99992;
        width: 54px;
        height: 54px;
        border-radius: 50%;
        border: 1px solid rgba(255, 255, 255, 0.28);
        background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 55%, #0369a1 100%);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
        box-shadow: 0 10px 26px rgba(2, 132, 199, 0.38), 0 3px 8px rgba(15, 23, 42, 0.18), inset 0 1px 0 rgba(255, 255, 255, 0.32);
        opacity: 0;
        transform: translateY(18px) scale(0.55) rotate(-45deg);
        pointer-events: none;
        visibility: hidden;
        transition: opacity 0.26s cubic-bezier(0.22, 1, 0.36, 1),
                    transform 0.32s cubic-bezier(0.34, 1.56, 0.64, 1),
                    bottom 0.26s cubic-bezier(0.22, 1, 0.36, 1),
                    box-shadow 0.2s ease,
                    visibility 0s linear 0.32s;
    }

    .fab-add-variacao.is-visible {
        opacity: 1;
        transform: translateY(0) scale(1) rotate(0deg);
        pointer-events: auto;
        visibility: visible;
        transition: opacity 0.26s cubic-bezier(0.22, 1, 0.36, 1),
                    transform 0.38s cubic-bezier(0.34, 1.56, 0.64, 1),
                    bottom 0.26s cubic-bezier(0.22, 1, 0.36, 1),
                    box-shadow 0.2s ease,
                    visibility 0s linear 0s;
    }

    .fab-add-variacao i {
        font-size: 28px;
        line-height: 1;
        transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .fab-add-variacao.is-visible:hover {
        transform: translateY(-2px) scale(1.06);
        box-shadow: 0 14px 32px rgba(2, 132, 199, 0.48), 0 4px 10px rgba(15, 23, 42, 0.22), inset 0 1px 0 rgba(255, 255, 255, 0.4);
    }

    .fab-add-variacao.is-visible:hover i {
        transform: rotate(90deg);
    }

    .fab-add-variacao.is-visible:active {
        transform: translateY(0) scale(0.95);
    }

    .fab-add-variacao:focus-visible {
        outline: none;
        box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.36), 0 12px 28px rgba(2, 132, 199, 0.42);
    }

    .fab-add-tooltip {
        position: absolute;
        right: calc(100% + 10px);
        top: 50%;
        transform: translateY(-50%) translateX(6px);
        opacity: 0;
        pointer-events: none;
        white-space: nowrap;
        background: #0f172a;
        color: #f8fafc;
        font-size: 12px;
        font-weight: 600;
        padding: 6px 11px;
        border-radius: 8px;
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.28);
        transition: opacity 0.18s ease, transform 0.18s ease;
    }

    .fab-add-variacao.is-visible:hover .fab-add-tooltip {
        opacity: 1;
        transform: translateY(-50%) translateX(0);
    }

    @media (max-width: 767px) {
        .fab-add-variacao {
            right: 16px;
            bottom: 20px;
            width: 48px;
            height: 48px;
        }
        .fab-add-variacao i {
            font-size: 25px;
        }
        .fab-add-tooltip {
            display: none;
        }
    }
</style>

<?php
    $prefillId = (int) ($prefill_pedido['id'] ?? 0);
    $prefillDesc = set_value('descricao') !== '' ? set_value('descricao') : (string) ($prefill_pedido['descricao'] ?? '');
    $prefillCat = trim((string) ($prefill_pedido['categoria'] ?? ''));
    $prefillEstMin = set_value('estoqueMinimo') !== '' ? set_value('estoqueMinimo') : (($prefill_pedido['estoqueMinimo'] ?? '') !== '' ? $prefill_pedido['estoqueMinimo'] : '');
    $listaCategorias = isset($categorias_produto) && is_array($categorias_produto) ? $categorias_produto : [];
    $temVariacoesForm = !empty($tem_variacoes_form) ? 1 : 0;
    $variacoesLista = isset($variacoes_produto) && is_array($variacoes_produto) ? $variacoes_produto : [];
    $voltarUrl = ((!empty($return_to) && $return_to === 'pedido_compra') || $prefillId > 0) ? site_url('pedido_compra') : base_url() . 'index.php/produtos';
?>
<div class="row-fluid" style="margin-top:0">
    <div class="span12">
        <div class="widget-box">
            <div class="widget-title" style="margin: -20px 0 0">
                <span class="icon">
                    <i class="fas fa-shopping-bag"></i>
                </span>
                <h5>Cadastro de Produto</h5>
            </div>
            <div class="widget-content nopadding tab-content">
                <?php echo $custom_error; ?>
                <form action="<?php echo current_url(); ?>" id="formProduto" method="post">
                    <input type="hidden" name="pedido_compra_id" value="<?= $prefillId ?>">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars((string) ($return_to ?? '')) ?>">
                    <div class="produto-form-card">
                        <div class="produto-section-title">
                            <i class="bx bx-package"></i> Identificação e Status
                        </div>

                        <div class="produto-top-layout">
                            <?php $this->load->view('produtos/partials/produto_fotos_topo'); ?>
                            <div class="produto-top-fields">
                                <!-- 1ª Linha: Código, Status, Código de Barra, Tipo de Movimento, Unidade -->
                                <div class="produto-grid-row">
                                    <div class="produto-field col-3 control-group">
                                        <label for="codigo_manual">Código</label>
                                        <div style="display:grid;grid-template-columns:minmax(0,1.2fr) minmax(62px,0.8fr);gap:6px;width:100%;">
                                            <select id="codigo_modo" name="codigo_modo" style="padding-right:24px !important;">
                                                <option value="auto" <?= ($codigo_modo_post ?? 'auto') === 'auto' ? 'selected' : '' ?>>Automático</option>
                                                <option value="livre" <?= ($codigo_modo_post ?? '') === 'livre' ? 'selected' : '' ?>>Próximo livre</option>
                                                <option value="manual" <?= ($codigo_modo_post ?? '') === 'manual' ? 'selected' : '' ?>>Manual</option>
                                            </select>
                                            <input id="codigo_manual" type="text" name="codigo_manual" inputmode="numeric"
                                                data-next-auto="<?= (int) ($proximo_codigo_auto ?? 1) ?>"
                                                data-next-livre="<?= (int) ($proximo_codigo_livre ?? 1) ?>"
                                                value="<?= ($codigo_modo_post ?? 'auto') === 'manual' ? htmlspecialchars((string) ($codigo_manual_post ?? ''), ENT_QUOTES, 'UTF-8') : ((($codigo_modo_post ?? 'auto') === 'livre') ? (int) ($proximo_codigo_livre ?? 1) : (int) ($proximo_codigo_auto ?? 1)) ?>"
                                                <?= ($codigo_modo_post ?? 'auto') === 'manual' ? '' : 'readonly' ?>
                                                style="text-align:center;font-weight:700;" />
                                        </div>
                                    </div>

                                    <div class="produto-field col-2 control-group">
                                        <label for="ativo">Status do Produto</label>
                                        <select id="ativo" name="ativo" class="status-ativo">
                                            <option value="1" selected>Ativo</option>
                                            <option value="0">Desativado</option>
                                        </select>
                                    </div>

                                    <div class="produto-field col-3 control-group">
                                        <label for="codDeBarra">Código de Barra</label>
                                        <div class="mapos-barcode-field">
                                            <input id="codDeBarra" type="text" name="codDeBarra" placeholder="EAN / Barras"
                                                data-dup-check-url="<?= site_url('produtos/verificar_cod_barra') ?>"
                                                data-dup-exclude-id="0"
                                                value="<?php echo set_value('codDeBarra'); ?>" />
                                            <button type="button" class="mapos-barcode-cam-btn" data-mapos-barcode-btn data-target="#codDeBarra" data-title="Capturar Código de Barras" title="Ler código de barras pela câmera" aria-label="Ler código de barras pela câmera">
                                                <i class="bx bx-camera"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="produto-field col-2 control-group">
                                        <label for="tipoMovimento">Tipo de Movimento</label>
                                        <select id="tipoMovimento" name="tipoMovimento">
                                            <option value="ambos" selected>Entrada e Saída</option>
                                            <option value="entrada">Apenas Entrada</option>
                                            <option value="saida">Apenas Saída</option>
                                        </select>
                                        <input type="hidden" name="entrada" id="entrada" value="1">
                                        <input type="hidden" name="saida" id="saida" value="1">
                                    </div>

                                    <div class="produto-field col-2 control-group">
                                        <label for="unidade">Unidade<span class="required">*</span></label>
                                        <select id="unidade" name="unidade"></select>
                                    </div>
                                </div>

                                <!-- 2ª Linha: Descrição Principal e Categoria -->
                                <div class="produto-grid-row">
                                    <div class="produto-field col-8 control-group">
                                        <label for="descricao">Descrição do Produto<span class="required">*</span></label>
                                        <input id="descricao" type="text" name="descricao" maxlength="255"
                                            placeholder="Nome / Descrição principal do produto..."
                                            value="<?php echo htmlspecialchars($prefillDesc); ?>" />
                                    </div>

                                    <div class="produto-field col-4 control-group">
                                        <label for="categoria">Categoria</label>
                                        <div class="cat-inline-wrap">
                                            <select id="categoria" name="categoria">
                                                <option value="">Sem categoria</option>
                                                <?php foreach ($listaCategorias as $catOpt) : ?>
                                                    <option value="<?= htmlspecialchars($catOpt) ?>" <?= $prefillCat === $catOpt ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($catOpt) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                                <?php if ($prefillCat !== '' && !in_array($prefillCat, $listaCategorias, true)) : ?>
                                                    <option value="<?= htmlspecialchars($prefillCat) ?>" selected><?= htmlspecialchars($prefillCat) ?></option>
                                                <?php endif; ?>
                                            </select>
                                            <button type="button" class="btn-cat-quick" id="btnToggleNovaCat" title="Adicionar categoria">+</button>
                                        </div>
                                        <div class="cat-quick-box" id="catQuickBox">
                                            <input type="text" id="novaCategoriaInput" maxlength="100" placeholder="Nova categoria..." />
                                            <button type="button" id="btnSalvarNovaCategoria">OK</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3ª Linha: Descrição Detalhada -->
                        <div class="produto-grid-row" style="margin-top: 12px;">
                            <div class="produto-field col-12 control-group">
                                <label for="descricao_detalhada">Descrição Detalhada / Compatibilidades</label>
                                <textarea id="descricao_detalhada" name="descricao_detalhada" rows="3"
                                    placeholder="Informações adicionais, modelos compatíveis, especificações técnicas ou palavras-chave para pesquisa..."><?php echo set_value('descricao_detalhada'); ?></textarea>
                            </div>
                        </div>

                        <div class="produto-section-title" style="margin-top: 10px;">
                            <i class="bx bx-dollar-circle"></i> Precificação e Controle de Estoque
                        </div>

                        <div class="var-switch-wrap">
                            <label class="var-switch-label" for="tem_variacoes">
                                <span class="var-switch-control">
                                    <input type="checkbox" id="tem_variacoes" name="tem_variacoes" value="1" <?= $temVariacoesForm ? 'checked' : '' ?> />
                                    <span class="var-switch-slider"></span>
                                </span>
                                <span class="var-switch-text">
                                    <strong>Produto com variações</strong>
                                    <small>Cada marca ou modelo terá seu próprio preço, lucro e estoque. O estoque mínimo abaixo vale para a soma de todas as variações no Pedido de Compra.</small>
                                </span>
                            </label>
                        </div>

                        <!-- 4ª Linha (Precificação) do produto único -->
                        <div id="blocoPrecoIndividual" <?= $temVariacoesForm ? 'style="display:none;"' : '' ?>>
                            <div class="produto-grid-row">
                                <div class="produto-field col-3 control-group">
                                    <label for="precoCompra">Preço de Compra<span class="required">*</span></label>
                                    <input id="precoCompra" class="money" data-allow-zero="1"
                                        inputmode="numeric" type="text" name="precoCompra" placeholder="0,00"
                                        value="<?php echo set_value('precoCompra'); ?>" />
                                </div>

                                <div class="produto-field col-6 control-group">
                                    <label for="Lucro">
                                        Lucro (%)
                                        <i class="icon-info-sign tip-top" style="cursor: help; color: #64748b; margin-top: 0;"
                                            title="Markup: Porcentagem aplicada sobre o valor de compra | Margem de Lucro: Porcentagem sobre o valor de venda"></i>
                                    </label>
                                    <div class="lucro-inline-group">
                                        <select id="selectLucro" name="selectLucro">
                                            <option value="markup">Markup</option>
                                            <option value="margemLucro">Margem</option>
                                        </select>
                                        <div class="lucro-percent-wrap">
                                            <input id="Lucro" name="Lucro" type="text" placeholder="0.00" maxlength="8" value="0.00" />
                                            <span class="lucro-percent-suffix">%</span>
                                        </div>
                                        <button type="button" class="btn btn-info btn-calc-lucro" id="btnCalcularLucro" title="Calcular Preço de Venda">
                                            <i class='bx bx-calculator'></i> Calcular
                                        </button>
                                    </div>
                                </div>

                                <div class="produto-field col-3 control-group">
                                    <label for="precoVenda">Preço de Venda<span class="required">*</span></label>
                                    <input id="precoVenda" class="money" data-allow-zero="1"
                                        inputmode="numeric" type="text" name="precoVenda" placeholder="0,00"
                                        value="<?php echo set_value('precoVenda'); ?>" />
                                </div>
                            </div>
                        </div>

                        <div id="blocoVariacoes" class="var-panel" <?= $temVariacoesForm ? '' : 'style="display:none;"' ?>>
                            <div class="var-panel-head">
                                <div class="var-panel-title"><i class="bx bx-purchase-tag-alt"></i> Variações (Preços, Lucro e Estoque)</div>
                                <span id="varCountBadge" class="var-count-badge"></span>
                            </div>
                            <div id="listaVariacoes">
                                <?php foreach ($variacoesLista as $vIdx => $vItem) :
                                    $vId = isset($vItem->id) ? (int) $vItem->id : 0;
                                    $vNome = htmlspecialchars((string) ($vItem->nome ?? ''), ENT_QUOTES);
                                    $vCompraNum = (isset($vItem->precoCompra) && $vItem->precoCompra !== null && $vItem->precoCompra !== '') ? (float) $vItem->precoCompra : 0.0;
                                    $vVendaNum = isset($vItem->precoVenda) ? (float) $vItem->precoVenda : 0.0;
                                    $vCompra = (isset($vItem->precoCompra) && $vItem->precoCompra !== null && $vItem->precoCompra !== '') ? number_format($vCompraNum, 2, '.', '') : '';
                                    $vVenda = $vVendaNum > 0 ? number_format($vVendaNum, 2, '.', '') : '';
                                    $vLucroInit = ($vCompraNum > 0 && $vVendaNum > 0) ? number_format((($vVendaNum / $vCompraNum) - 1) * 100, 2, '.', '') : '0.00';
                                    $vCtrlEst = ! isset($vItem->controla_estoque) || (int) $vItem->controla_estoque === 1 ? 1 : 0;
                                    $vEst = isset($vItem->estoque) ? (string) $vItem->estoque : '0';
                                    $vImg = ltrim(str_replace('\\', '/', trim((string) ($vItem->imagem ?? ''))), '/');
                                    $vImgUrl = $vImg === '' ? '' : (preg_match('#^https?://#i', $vImg) ? $vImg : (strpos($vImg, 'assets/uploads/') === 0 ? base_url($vImg) : base_url('assets/uploads/produtos/' . $vImg)));
                                ?>
                                    <div class="var-card">
                                        <input type="hidden" name="variacao_id[]" value="<?= $vId ?>" />
                                        <input type="hidden" name="variacao_imagem[]" class="var-input-imagem" value="<?= htmlspecialchars($vImg, ENT_QUOTES, 'UTF-8') ?>" />
                                        <div class="var-card-head">
                                            <span class="var-card-idx">#<?= (int) $vIdx + 1 ?></span>
                                            <div class="var-card-nome-wrap">
                                                <input type="text" name="variacao_nome[]" class="var-input-nome" placeholder="Nome da marca / variação (Ex: Original, Incell, Dhouka...)" maxlength="120" value="<?= $vNome ?>" />
                                            </div>
                                            <div class="var-photo-ctrl">
                                                <button type="button" class="btn-var-photo<?= $vImgUrl !== '' ? ' has-img' : '' ?>" title="Foto da variação">
                                                    <?php if ($vImgUrl !== '') : ?>
                                                        <img src="<?= htmlspecialchars($vImgUrl, ENT_QUOTES, 'UTF-8') ?>" alt="">
                                                    <?php else : ?>
                                                        <i class="bx bx-image-add"></i>
                                                    <?php endif; ?>
                                                </button>
                                                <button type="button" class="btn-var-photo-clear" title="Remover foto da variação"<?= $vImgUrl === '' ? ' hidden' : '' ?>>&times;</button>
                                            </div>
                                            <button type="button" class="btn-var-remove" title="Remover variação"><i class="bx bx-trash"></i></button>
                                        </div>

                                        <div class="produto-grid-row">
                                            <div class="produto-field col-3 control-group">
                                                <label>Preço de Compra</label>
                                                <input type="text" name="variacao_preco_compra[]" class="money var-preco-compra" data-allow-zero="1" inputmode="numeric" placeholder="0,00" value="<?= $vCompra ?>" />
                                            </div>
                                            <div class="produto-field col-6 control-group">
                                                <label>
                                                    Lucro (%)
                                                    <i class="icon-info-sign tip-top" style="cursor: help; color: #64748b; margin-top: 0;"
                                                        title="Markup: Porcentagem aplicada sobre o valor de compra | Margem de Lucro: Porcentagem sobre o valor de venda"></i>
                                                </label>
                                                <div class="lucro-inline-group">
                                                    <select class="var-select-lucro">
                                                        <option value="markup">Markup</option>
                                                        <option value="margemLucro">Margem</option>
                                                    </select>
                                                    <div class="lucro-percent-wrap">
                                                        <input type="text" class="var-lucro" placeholder="0.00" maxlength="8" value="<?= $vLucroInit ?>" />
                                                        <span class="lucro-percent-suffix">%</span>
                                                    </div>
                                                    <button type="button" class="btn btn-info btn-calc-lucro btn-var-calc-lucro" title="Calcular Preço de Venda">
                                                        <i class='bx bx-calculator'></i> Calcular
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="produto-field col-3 control-group">
                                                <label>Preço de Venda<span class="required">*</span></label>
                                                <input type="text" name="variacao_preco_venda[]" class="money var-preco-venda" data-allow-zero="1" inputmode="numeric" placeholder="0,00" value="<?= $vVenda ?>" />
                                            </div>
                                        </div>

                                        <div class="produto-grid-row" style="margin-bottom: 0;">
                                            <div class="produto-field col-6 control-group">
                                                <label>Controle de Estoque</label>
                                                <select name="variacao_controla_estoque[]" class="var-controla-estoque <?= $vCtrlEst === 0 ? 'estoque-sempre' : '' ?>">
                                                    <option value="1" <?= $vCtrlEst === 1 ? 'selected' : '' ?>>Estoque Contado (Padrão)</option>
                                                    <option value="0" <?= $vCtrlEst === 0 ? 'selected' : '' ?>>Sempre em Estoque (Não Contado)</option>
                                                </select>
                                            </div>
                                            <div class="produto-field col-6 control-group">
                                                <label>Estoque Atual<span class="required var-req-estoque" <?= $vCtrlEst === 0 ? 'style="display:none;"' : '' ?>>*</span></label>
                                                <input type="text" inputmode="numeric" name="variacao_estoque[]" class="var-estoque" placeholder="0" value="<?= htmlspecialchars($vEst, ENT_QUOTES) ?>" <?= $vCtrlEst === 0 ? 'readonly' : '' ?> />
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div id="varErrorAlert" style="display:none; margin-top:8px;"></div>
                        </div>

                        <!-- 5ª Linha (Estoque): Controle individual oculta em variações; Estoque Mínimo sempre visível no produto -->
                        <div class="produto-grid-row">
                            <div class="produto-field col-4 control-group" id="wrapControlaEstoque" <?= $temVariacoesForm ? 'style="display:none;"' : '' ?>>
                                <label for="controla_estoque">Controle de Estoque</label>
                                <select id="controla_estoque" name="controla_estoque">
                                    <option value="1" selected>Estoque Contado (Padrão)</option>
                                    <option value="0">Sempre em Estoque (Não Contado)</option>
                                </select>
                            </div>

                            <div class="produto-field col-4 control-group" id="wrapEstoqueAtual" <?= $temVariacoesForm ? 'style="display:none;"' : '' ?>>
                                <label for="estoque">Estoque Atual<span class="required" id="reqEstoque">*</span></label>
                                <input id="estoque" type="text" name="estoque" placeholder="0"
                                    value="<?php echo set_value('estoque'); ?>" />
                            </div>

                            <div class="produto-field col-4 control-group" id="wrapEstoqueMinimo">
                                <label for="estoqueMinimo" id="labelEstoqueMinimo"><?= $temVariacoesForm ? 'Estoque Mínimo Total' : 'Estoque Mínimo' ?></label>
                                <input id="estoqueMinimo" type="text" name="estoqueMinimo" placeholder="0"
                                    value="<?php echo htmlspecialchars((string) $prefillEstMin); ?>" />
                                <small id="hintEstoqueMinVariacoes" style="color:#64748b; font-size:11px; margin-top:3px;<?= $temVariacoesForm ? '' : ' display:none;' ?>">Calculado sobre a soma dos estoques de todas as variações no Pedido de Compra.</small>
                            </div>
                        </div>

                        <?php $this->load->view('produtos/partials/vitrine_produto_bloco'); ?>

                        <div style="margin-bottom: 6px;">
                            <strong><span style="color: #ef4444; font-size: 12px;" id="errorAlert"></span></strong>
                        </div>
                    </div>

                    <div class="form-actions" style="margin-top: 0; padding: 14px 20px;">
                        <div class="produto-actions-bar">
                            <button type="submit" class="button btn btn-success">
                                <span class="button__icon"><i class='bx bx-plus-circle'></i></span>
                                <span class="button__text2">Adicionar</span>
                            </button>
                            <a href="<?= $voltarUrl ?>" id="" class="button btn btn-warning">
                                <span class="button__icon"><i class="bx bx-undo"></i></span>
                                <span class="button__text2">Voltar</span>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<button type="button" id="fabAddVariacao" class="fab-add-variacao btn-add-variacao-trigger<?= $temVariacoesForm ? ' is-visible' : '' ?>" aria-label="Adicionar variação" title="Adicionar nova variação">
    <span class="fab-add-tooltip">Adicionar variação</span>
    <i class="bx bx-plus"></i>
</button>

<?php $this->load->view('vitrine/partials/estudio_midia_modal'); ?>

<script src="<?php echo base_url() ?>assets/js/jquery.validate.js"></script>
<script type="text/javascript">
    (function() {
        var modoEl = document.getElementById('codigo_modo');
        var codEl = document.getElementById('codigo_manual');
        if (!modoEl || !codEl) return;
        var isPost = <?= $this->input->method(true) === 'POST' ? 'true' : 'false' ?>;
        function applyModo(modo, focar) {
            if (modo === 'manual') {
                codEl.readOnly = false;
                if (codEl.value === codEl.getAttribute('data-next-auto') || codEl.value === codEl.getAttribute('data-next-livre')) {
                    codEl.value = '';
                }
                codEl.placeholder = 'Ex.: 40';
                if (focar) codEl.focus();
            } else if (modo === 'livre') {
                codEl.readOnly = true;
                codEl.value = codEl.getAttribute('data-next-livre') || '';
                codEl.placeholder = '';
            } else {
                codEl.readOnly = true;
                codEl.value = codEl.getAttribute('data-next-auto') || '';
                codEl.placeholder = '';
            }
        }
        if (!isPost) {
            try {
                var saved = localStorage.getItem('mapos_prod_cod_modo');
                if (saved === 'auto' || saved === 'livre' || saved === 'manual') {
                    modoEl.value = saved;
                }
            } catch (e) {}
            applyModo(modoEl.value, false);
        }
        modoEl.addEventListener('change', function() {
            try { localStorage.setItem('mapos_prod_cod_modo', this.value); } catch (e) {}
            applyModo(this.value, true);
        });
        codEl.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    })();
    function syncStatusVisual() {
        var $ativo = $('#ativo');
        if ($ativo.val() === '1') {
            $ativo.removeClass('status-inativo').addClass('status-ativo');
        } else {
            $ativo.removeClass('status-ativo').addClass('status-inativo');
        }
    }
    $('#ativo').on('change', syncStatusVisual);

    var backupEstoque = '';
    var backupEstoqueMin = '';
    function syncControlaEstoque() {
        if ($('#tem_variacoes').is(':checked')) {
            return;
        }
        var $ctrl = $('#controla_estoque');
        var $est = $('#estoque');
        var $estMin = $('#estoqueMinimo');
        if ($ctrl.val() === '0') {
            $ctrl.addClass('estoque-sempre');
            if (!$est.prop('readonly')) {
                backupEstoque = $est.val();
                backupEstoqueMin = $estMin.val();
            }
            if ($est.val() === '') {
                $est.val('0');
            }
            if ($estMin.val() === '') {
                $estMin.val('0');
            }
            $est.prop('readonly', true);
            $estMin.prop('readonly', true);
            $('#reqEstoque').hide();
            $('#wrapEstoqueAtual').removeClass('error');
            $('#wrapEstoqueAtual .help-inline').remove();
        } else {
            $ctrl.removeClass('estoque-sempre');
            $est.prop('readonly', false);
            $estMin.prop('readonly', false);
            if (backupEstoque !== '') {
                $est.val(backupEstoque);
            }
            if (backupEstoqueMin !== '') {
                $estMin.val(backupEstoqueMin);
            }
            $('#reqEstoque').show();
        }
    }
    $('#controla_estoque').on('change', syncControlaEstoque);

    function syncTipoMovimento() {
        var val = $('#tipoMovimento').val();
        if (val === 'entrada') {
            $('#entrada').val('1');
            $('#saida').val('0');
        } else if (val === 'saida') {
            $('#entrada').val('0');
            $('#saida').val('1');
        } else {
            $('#entrada').val('1');
            $('#saida').val('1');
        }
    }
    $('#tipoMovimento').on('change', syncTipoMovimento);

    function parseMoneyVal(val) {
        if (window.MaposMoneyInput && typeof window.MaposMoneyInput.parse === 'function') {
            return window.MaposMoneyInput.parse(val);
        }
        if (!val) return 0;
        var clean = String(val).replace(/\s/g, '');
        if (clean.indexOf(',') !== -1 && clean.indexOf('.') !== -1) {
            if (clean.lastIndexOf(',') > clean.lastIndexOf('.')) {
                clean = clean.replace(/\./g, '').replace(',', '.');
            } else {
                clean = clean.replace(/,/g, '');
            }
        } else if (clean.indexOf(',') !== -1) {
            clean = clean.replace(',', '.');
        }
        var num = parseFloat(clean);
        return isNaN(num) ? 0 : num;
    }

    function formatMoneyInputVal(val) {
        if (window.MaposMoneyInput && typeof window.MaposMoneyInput.formatNumber === 'function') {
            return window.MaposMoneyInput.formatNumber(val, true);
        }
        var num = parseMoneyVal(val);
        return num.toFixed(2).replace('.', ',');
    }

    function calcLucro(precoCompra, Lucro) {
        var lucroTipo = $('#selectLucro').val();
        var precoVenda;

        if (lucroTipo === 'markup') {
            precoVenda = (precoCompra * (1 + Lucro / 100)).toFixed(2);
        } else if (lucroTipo === 'margemLucro') {
            var divisor = 1 - (Lucro / 100);
            precoVenda = divisor > 0 ? (precoCompra / divisor).toFixed(2) : precoCompra.toFixed(2);
        }

        return precoVenda;
    }

    function atualizarLucro() {
        var precoCompra = parseMoneyVal($("#precoCompra").val());
        var precoVenda = parseMoneyVal($("#precoVenda").val());
        var lucroTipo = $('#selectLucro').val();

        if (precoCompra > 0 && precoVenda > 0) {
            var lucro = 0;
            if (lucroTipo === 'markup') {
                lucro = ((precoVenda / precoCompra) - 1) * 100;
            } else if (lucroTipo === 'margemLucro') {
                lucro = (1 - (precoCompra / precoVenda)) * 100;
            }
            $('#Lucro').val(lucro.toFixed(2));
        } else {
            $('#Lucro').val('0.00');
        }
    }

    $("#btnCalcularLucro").click(function () {
        var precoCompra = parseMoneyVal($("#precoCompra").val());
        var lucroValue = String($("#Lucro").val()).replace('%', '').trim();

        if (precoCompra > 0 && lucroValue !== '') {
            var lucro = parseFloat(lucroValue);
            if (!isNaN(lucro) && lucro >= 0) {
                $('#precoVenda').val(formatMoneyInputVal(calcLucro(precoCompra, lucro)));
                atualizarLucro();
            }
        }
    });

    $("#precoCompra, #precoVenda, #selectLucro").on('input change keyup blur', function () {
        atualizarLucro();
    });

    $("#Lucro").keyup(function () {
        this.value = this.value.replace(/[^0-9.-]/g, '');
    });

    $('#precoVenda').focusout(function () {
        if (parseMoneyVal($('#precoVenda').val()) < parseMoneyVal($("#precoCompra").val()) && parseMoneyVal($('#precoVenda').val()) > 0) {
            $('#errorAlert').text('Preço de venda não pode ser menor que o preço de compra.').css("display", "inline").fadeOut(6000);
            $('#precoVenda').val('');
            atualizarLucro();
        }
    });

    function renumerarVariacoes() {
        var $cards = $('#listaVariacoes .var-card');
        $cards.each(function (idx) {
            $(this).find('.var-card-idx').text('#' + (idx + 1));
        });
        var total = $cards.length;
        $('#varCountBadge').text(total === 1 ? '1 variação' : total + ' variações');
    }

    function capturarDadosBaseProduto() {
        var estVal = $.trim($('#estoque').val());
        return {
            id: 0,
            nome: '',
            precoCompra: $.trim($('#precoCompra').val()),
            precoVenda: $.trim($('#precoVenda').val()),
            selectLucro: $('#selectLucro').val() || 'markup',
            lucro: $.trim($('#Lucro').val()),
            controla_estoque: $('#controla_estoque').val() || '1',
            estoque: estVal !== '' ? estVal : '0',
            autoSeeded: true
        };
    }

    function syncEstoqueMinimoGlobal() {
        var ativo = $('#tem_variacoes').is(':checked');
        var $estMin = $('#estoqueMinimo');
        if (ativo) {
            $('#wrapControlaEstoque, #wrapEstoqueAtual').hide();
            $('#wrapEstoqueAtual .control-group, #wrapEstoqueAtual').removeClass('error');
            $('#wrapEstoqueAtual .help-inline').remove();
            $('#labelEstoqueMinimo').text('Estoque Mínimo (Total das marcas)');
            $('#hintEstoqueMinVariacoes').show();

            var temContado = false;
            $('#listaVariacoes .var-controla-estoque').each(function () {
                if ($(this).val() === '1') {
                    temContado = true;
                    return false;
                }
            });
            $estMin.prop('readonly', !temContado);
            if (!temContado && $estMin.val() === '') {
                $estMin.val('0');
            }
        } else {
            $('#wrapControlaEstoque, #wrapEstoqueAtual').show();
            $('#labelEstoqueMinimo').text('Estoque Mínimo');
            $('#hintEstoqueMinVariacoes').hide();
            syncControlaEstoque();
        }
    }

    function syncVarControlaEstoque($card) {
        var $ctrl = $card.find('.var-controla-estoque');
        var $est = $card.find('.var-estoque');
        var $req = $card.find('.var-req-estoque');
        var $errSpan = $('#varErrorAlert');
        if ($ctrl.val() === '0') {
            if ($est.data('backupEst') === undefined && $.trim($est.val()) !== '') {
                $est.data('backupEst', $est.val());
            }
            $ctrl.addClass('estoque-sempre');
            $est.val('0').prop('readonly', true).removeClass('var-input-error');
            $req.hide();
            $errSpan.hide().text('');
        } else {
            $ctrl.removeClass('estoque-sempre');
            $est.prop('readonly', false);
            if ($est.data('backupEst') !== undefined) {
                $est.val($est.data('backupEst'));
                $est.removeData('backupEst');
            }
            $req.show();
        }
        syncEstoqueMinimoGlobal();
    }

    function atualizarLucroCard($card) {
        var compra = parseMoneyVal($card.find('.var-preco-compra').val());
        var venda = parseMoneyVal($card.find('.var-preco-venda').val());
        var tipo = $card.find('.var-select-lucro').val();
        var lucro = 0;
        if (compra > 0 && venda > 0) {
            if (tipo === 'markup') {
                lucro = ((venda / compra) - 1) * 100;
            } else if (tipo === 'margemLucro') {
                lucro = ((venda - compra) / venda) * 100;
            }
            if (!isNaN(lucro) && isFinite(lucro)) {
                $card.find('.var-lucro').val(lucro.toFixed(2));
            }
        }
    }

    function criarLinhaVariacao(v) {
        v = v || {};
        var ctrlVal = (typeof v.controla_estoque !== 'undefined' && String(v.controla_estoque) === '0') ? '0' : '1';
        var $card = $('<div class="var-card"></div>');
        if (v.autoSeeded) {
            $card.attr('data-auto-seeded', '1');
        }
        $card.append($('<input type="hidden" name="variacao_id[]" />').val(v.id || 0));
        var vImgVal = v.imagem || '';
        var vImgUrl = v.imagem_url || '';
        if (!vImgUrl && vImgVal) {
            vImgUrl = /^https?:\/\//i.test(vImgVal) ? vImgVal : (vImgVal.indexOf('assets/uploads/') === 0 ? ('<?= rtrim(base_url(), '/') ?>/' + vImgVal) : ('<?= rtrim(base_url('assets/uploads/produtos'), '/') ?>/' + vImgVal));
        }
        $card.append($('<input type="hidden" name="variacao_imagem[]" class="var-input-imagem" />').val(vImgVal));

        var $head = $('<div class="var-card-head"></div>');
        $head.append('<span class="var-card-idx">#</span>');
        $head.append(
            $('<div class="var-card-nome-wrap"></div>')
                .append($('<input type="text" name="variacao_nome[]" class="var-input-nome" placeholder="Nome da marca / variação (Ex: Original, Incell, Dhouka...)" maxlength="120" />').val(v.nome || ''))
        );
        var $photoCtrl = $('<div class="var-photo-ctrl"></div>');
        var $photoBtn = $('<button type="button" class="btn-var-photo" title="Foto da variação"></button>');
        if (vImgUrl) {
            $photoBtn.addClass('has-img').append($('<img>').attr('src', vImgUrl).attr('alt', ''));
        } else {
            $photoBtn.append('<i class="bx bx-image-add"></i>');
        }
        var $clearBtn = $('<button type="button" class="btn-var-photo-clear" title="Remover foto da variação">&times;</button>');
        if (!vImgUrl) $clearBtn.attr('hidden', 'hidden');
        $photoCtrl.append($photoBtn, $clearBtn);
        $head.append($photoCtrl);
        $head.append('<button type="button" class="btn-var-remove" title="Remover variação"><i class="bx bx-trash"></i></button>');
        $card.append($head);

        var $rowPrecos = $('<div class="produto-grid-row"></div>');
        $rowPrecos.append(
            $('<div class="produto-field col-3 control-group"></div>')
                .append('<label>Preço de Compra</label>')
                .append($('<input type="text" name="variacao_preco_compra[]" class="money var-preco-compra" data-allow-zero="1" inputmode="numeric" placeholder="0,00" />').val(v.precoCompra || ''))
        );

        var $selLucroCard = $('<select class="var-select-lucro"><option value="markup">Markup</option><option value="margemLucro">Margem</option></select>');
        if (v.selectLucro) {
            $selLucroCard.val(v.selectLucro);
        }
        var $inputLucroCard = $('<input type="text" class="var-lucro" placeholder="0.00" maxlength="8" />').val(
            (typeof v.lucro !== 'undefined' && v.lucro !== '') ? v.lucro : '0.00'
        );
        var $lucroInline = $('<div class="lucro-inline-group"></div>')
            .append($selLucroCard)
            .append($('<div class="lucro-percent-wrap"></div>').append($inputLucroCard).append('<span class="lucro-percent-suffix">%</span>'))
            .append('<button type="button" class="btn btn-info btn-calc-lucro btn-var-calc-lucro" title="Calcular Preço de Venda"><i class="bx bx-calculator"></i> Calcular</button>');
        $rowPrecos.append(
            $('<div class="produto-field col-6 control-group"></div>')
                .append('<label>Lucro (%) <i class="icon-info-sign tip-top" style="cursor: help; color: #64748b; margin-top: 0;" title="Markup: Porcentagem aplicada sobre o valor de compra | Margem de Lucro: Porcentagem sobre o valor de venda"></i></label>')
                .append($lucroInline)
        );
        $rowPrecos.append(
            $('<div class="produto-field col-3 control-group"></div>')
                .append('<label>Preço de Venda<span class="required">*</span></label>')
                .append($('<input type="text" name="variacao_preco_venda[]" class="money var-preco-venda" data-allow-zero="1" inputmode="numeric" placeholder="0,00" />').val(v.precoVenda || ''))
        );
        $card.append($rowPrecos);

        var $rowEst = $('<div class="produto-grid-row" style="margin-bottom: 0;"></div>');
        var $selCtrl = $('<select name="variacao_controla_estoque[]" class="var-controla-estoque"><option value="1">Estoque Contado (Padrão)</option><option value="0">Sempre em Estoque (Não Contado)</option></select>').val(ctrlVal);
        $rowEst.append(
            $('<div class="produto-field col-6 control-group"></div>')
                .append('<label>Controle de Estoque</label>')
                .append($selCtrl)
        );
        $rowEst.append(
            $('<div class="produto-field col-6 control-group"></div>')
                .append('<label>Estoque Atual<span class="required var-req-estoque">*</span></label>')
                .append($('<input type="text" inputmode="numeric" name="variacao_estoque[]" class="var-estoque" placeholder="0" />').val(typeof v.estoque !== 'undefined' ? v.estoque : '0'))
        );
        $card.append($rowEst);

        if (window.MaposMoneyInput) {
            window.MaposMoneyInput.attach($card.find('.money'));
        }
        syncVarControlaEstoque($card);
        atualizarLucroCard($card);
        return $card;
    }

    function atualizarPosicaoFabVariacao() {
        var fab = document.getElementById('fabAddVariacao');
        if (!fab) {
            return;
        }
        var isMobile = window.innerWidth <= 767;
        var baseBottom = isMobile ? 20 : 24;
        var alvoBottom = baseBottom;
        var posWrap = document.getElementById('mapos-pos-popup-wrap');

        if (posWrap && window.getComputedStyle(posWrap).display !== 'none') {
            var rect = posWrap.getBoundingClientRect();
            if (rect.height > 0 && rect.width > 0) {
                var folga = isMobile ? 12 : 14;
                var topoPopup = Math.round(window.innerHeight - rect.top);
                var maxBottom = Math.max(baseBottom, window.innerHeight - (isMobile ? 96 : 120));
                alvoBottom = Math.min(Math.max(baseBottom, topoPopup + folga), maxBottom);
            }
        }

        fab.style.bottom = alvoBottom + 'px';
    }

    function syncModoVariacoes(focarNovo) {
        var ativo = $('#tem_variacoes').is(':checked');
        if (ativo) {
            $('#blocoPrecoIndividual').hide();
            $('#blocoVariacoes').show();
            atualizarPosicaoFabVariacao();
            $('#fabAddVariacao').addClass('is-visible');
            $('#blocoPrecoIndividual .control-group').removeClass('error');
            $('#blocoPrecoIndividual .help-inline').remove();
            if ($('#listaVariacoes .var-card').length === 0) {
                var $nova = criarLinhaVariacao(capturarDadosBaseProduto());
                $('#listaVariacoes').append($nova);
                renumerarVariacoes();
                if (focarNovo) {
                    $nova.find('.var-input-nome').focus();
                }
            } else {
                renumerarVariacoes();
                if (focarNovo) {
                    $('#listaVariacoes .var-card').first().find('.var-input-nome').focus();
                }
            }
        } else {
            $('#fabAddVariacao').removeClass('is-visible');
            $('#blocoVariacoes').hide();
            $('#blocoPrecoIndividual').show();
            $('#varErrorAlert').hide().text('');
            var $cardsOff = $('#listaVariacoes .var-card');
            if ($cardsOff.length === 1 && $cardsOff.first().attr('data-auto-seeded') === '1') {
                $cardsOff.first().remove();
            }
        }
        syncEstoqueMinimoGlobal();
    }

    function validarVariacoesForm() {
        $('#listaVariacoes input').removeClass('var-input-error');
        $('#varErrorAlert').hide().text('');
        if (!$('#tem_variacoes').is(':checked')) {
            return true;
        }
        var validCount = 0;
        var erro = '';
        var $focusEl = null;

        $('#listaVariacoes .var-card').each(function () {
            var $card = $(this);
            var $nome = $card.find('input[name="variacao_nome[]"]');
            var $compra = $card.find('input[name="variacao_preco_compra[]"]');
            var $venda = $card.find('input[name="variacao_preco_venda[]"]');
            var $est = $card.find('input[name="variacao_estoque[]"]');
            var ctrl = $card.find('.var-controla-estoque').val();
            var nome = $.trim($nome.val());
            var compra = $.trim($compra.val());
            var venda = $.trim($venda.val());
            var est = $.trim($est.val());
            if (!nome && !compra && !venda) {
                return true;
            }
            if (!nome) {
                if (!erro) {
                    erro = 'Informe o nome da marca/variação em todos os cartões preenchidos.';
                    $focusEl = $nome;
                }
                $nome.addClass('var-input-error');
                return true;
            }
            if (parseMoneyVal(venda) <= 0) {
                if (!erro) {
                    erro = 'Informe um preço de venda maior que zero para "' + nome + '".';
                    $focusEl = $venda;
                }
                $venda.addClass('var-input-error');
                return true;
            }
            if (ctrl === '1' && (est === '' || !/^-?\d+$/.test(est))) {
                if (!erro) {
                    erro = 'Informe um estoque inteiro válido para "' + nome + '".';
                    $focusEl = $est;
                }
                $est.addClass('var-input-error');
                return true;
            }
            validCount++;
        });

        if (!erro && validCount === 0) {
            erro = 'Adicione pelo menos uma variação com nome, preço de venda e estoque válidos.';
            $focusEl = $('#listaVariacoes .var-input-nome').first();
        }
        if (erro) {
            $('#varErrorAlert').text(erro).show();
            if ($focusEl && $focusEl.length) {
                $focusEl.focus();
            }
            return false;
        }
        return true;
    }

    $(document).ready(function () {
        if (window.MaposMoneyInput) {
            window.MaposMoneyInput.attach('.money');
        }
        syncStatusVisual();
        syncControlaEstoque();
        syncModoVariacoes(false);
        atualizarLucro();
        setTimeout(atualizarLucro, 150);

        atualizarPosicaoFabVariacao();
        setTimeout(atualizarPosicaoFabVariacao, 500);
        $(window).on('resize', atualizarPosicaoFabVariacao);
        var posWrapEl = document.getElementById('mapos-pos-popup-wrap');
        if (posWrapEl) {
            if (typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(atualizarPosicaoFabVariacao).observe(posWrapEl);
            }
            if (typeof MutationObserver !== 'undefined') {
                new MutationObserver(atualizarPosicaoFabVariacao).observe(posWrapEl, {
                    attributes: true,
                    attributeFilter: ['style', 'class'],
                    childList: true,
                    subtree: true
                });
            }
        }

        $('#tem_variacoes').on('change', function () {
            syncModoVariacoes(true);
        });

        $(document).on('click', '.btn-add-variacao-trigger', function () {
            var $nova = criarLinhaVariacao();
            $nova.addClass('var-card-new');
            $('#listaVariacoes').append($nova);
            renumerarVariacoes();
            syncEstoqueMinimoGlobal();
            if ($nova[0] && typeof $nova[0].scrollIntoView === 'function') {
                $nova[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            $nova.find('.var-input-nome').focus();
            setTimeout(function () {
                $nova.removeClass('var-card-new');
            }, 700);
        });

        $('#listaVariacoes').on('input change', '.var-card input, .var-card select', function () {
            $(this).closest('.var-card').removeAttr('data-auto-seeded');
        });

        $('#listaVariacoes').on('click', '.btn-var-photo', function () {
            if (!window.VitrineEstudio) return;
            var $card = $(this).closest('.var-card');
            var varId = parseInt($card.find('input[name="variacao_id[]"]').val() || '0', 10) || 0;
            var varNome = ($card.find('.var-input-nome').val() || '').trim();
            window.VitrineEstudio.abrir({
                targetType: 'variacao',
                targetId: varId,
                titulo: varNome || 'Variação do produto',
                abaInicial: 'upload',
                onSaved: function (res) {
                    if (!res || !res.arquivo) return;
                    $card.find('.var-input-imagem').val(res.arquivo);
                    var $btn = $card.find('.btn-var-photo');
                    $btn.addClass('has-img').html('').append($('<img>').attr('src', res.url || '').attr('alt', ''));
                    $card.find('.btn-var-photo-clear').removeAttr('hidden');
                }
            });
        });

        $('#listaVariacoes').on('click', '.btn-var-photo-clear', function () {
            var $card = $(this).closest('.var-card');
            $card.find('.var-input-imagem').val('');
            $card.find('.btn-var-photo').removeClass('has-img').html('<i class="bx bx-image-add"></i>');
            $(this).attr('hidden', 'hidden');
        });

        $('#listaVariacoes').on('click', '.btn-var-remove', function () {
            var $cards = $('#listaVariacoes .var-card');
            var $card = $(this).closest('.var-card');
            if ($cards.length > 1) {
                $card.remove();
                renumerarVariacoes();
                syncEstoqueMinimoGlobal();
            } else {
                $card.find('input[type="hidden"]').val('0');
                $card.find('.var-input-imagem').val('');
                $card.find('.btn-var-photo').removeClass('has-img').html('<i class="bx bx-image-add"></i>');
                $card.find('.btn-var-photo-clear').attr('hidden', 'hidden');
                $card.find('input[type="text"]').val('').removeClass('var-input-error');
                $card.find('.var-lucro').val('0.00');
                $card.find('.var-controla-estoque').val('1');
                $card.find('.var-estoque').val('0').removeData('backupEst');
                syncVarControlaEstoque($card);
                $card.find('.var-input-nome').focus();
            }
            $('#varErrorAlert').hide().text('');
        });

        $('#listaVariacoes').on('input change keyup blur', '.var-preco-compra, .var-preco-venda, .var-select-lucro', function () {
            atualizarLucroCard($(this).closest('.var-card'));
        });

        $('#listaVariacoes').on('keyup', '.var-lucro', function () {
            this.value = this.value.replace(/[^0-9.-]/g, '');
        });

        $('#listaVariacoes').on('click', '.btn-var-calc-lucro', function () {
            var $card = $(this).closest('.var-card');
            var compra = parseMoneyVal($card.find('.var-preco-compra').val());
            var lucro = parseMoneyVal($card.find('.var-lucro').val());
            var tipo = $card.find('.var-select-lucro').val();
            if (compra <= 0) {
                $('#varErrorAlert').text('Informe o Preço de Compra da variação para calcular o Preço de Venda.').show();
                $card.find('.var-preco-compra').focus();
                return;
            }
            var pv = compra;
            if (tipo === 'markup') {
                pv = compra * (1 + lucro / 100);
            } else if (tipo === 'margemLucro') {
                var divisor = 1 - (lucro / 100);
                if (divisor <= 0) {
                    $('#varErrorAlert').text('A margem de lucro deve ser menor que 100%.').show();
                    $card.find('.var-lucro').focus();
                    return;
                }
                pv = compra / divisor;
            }
            $card.find('.var-preco-venda').val(formatMoneyInputVal(pv));
            $('#varErrorAlert').hide().text('');
        });

        $('#listaVariacoes').on('change', '.var-controla-estoque', function () {
            syncVarControlaEstoque($(this).closest('.var-card'));
        });

        $.getJSON('<?php echo base_url() ?>assets/json/tabela_medidas.json', {}, function (data) {
            for (i in data.medidas) {
                $('#unidade').append(new Option(data.medidas[i].descricao, data.medidas[i].sigla));
            }
        });

        $('#btnToggleNovaCat').on('click', function () {
            $('#catQuickBox').toggleClass('open');
            if ($('#catQuickBox').hasClass('open')) {
                $('#novaCategoriaInput').focus();
            }
        });

        function salvarNovaCategoriaRapida() {
            var nome = $.trim($('#novaCategoriaInput').val());
            if (!nome) {
                return;
            }
            var $btn = $('#btnSalvarNovaCategoria').prop('disabled', true);
            $.ajax({
                type: 'POST',
                url: '<?= site_url('produtos/categorias_acao') ?>',
                dataType: 'json',
                data: { acao: 'adicionar', nome: nome }
            }).done(function (resp) {
                if (resp && resp.result && Array.isArray(resp.categorias)) {
                    var $sel = $('#categoria');
                    $sel.empty().append($('<option>', { value: '', text: 'Sem categoria' }));
                    $.each(resp.categorias, function (_, cat) {
                        $sel.append($('<option>', { value: cat, text: cat }));
                    });
                    $sel.val(nome);
                    $('#novaCategoriaInput').val('');
                    $('#catQuickBox').removeClass('open');
                }
            }).always(function () {
                $btn.prop('disabled', false);
            });
        }

        $('#btnSalvarNovaCategoria').on('click', salvarNovaCategoriaRapida);
        $('#novaCategoriaInput').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                salvarNovaCategoriaRapida();
            }
        });
        $('#formProduto').validate({
            rules: {
                descricao: { required: true },
                unidade: { required: true },
                precoCompra: {
                    required: function () {
                        return !$('#tem_variacoes').is(':checked');
                    }
                },
                precoVenda: {
                    required: function () {
                        return !$('#tem_variacoes').is(':checked');
                    }
                },
                estoque: {
                    required: function () {
                        return !$('#tem_variacoes').is(':checked') && $('#controla_estoque').val() === '1';
                    }
                }
            },
            messages: {
                descricao: { required: 'Campo Requerido.' },
                unidade: { required: 'Campo Requerido.' },
                precoCompra: { required: 'Campo Requerido.' },
                precoVenda: { required: 'Campo Requerido.' },
                estoque: { required: 'Campo Requerido.' }
            },
            errorClass: "help-inline",
            errorElement: "span",
            highlight: function (element, errorClass, validClass) {
                $(element).closest('.control-group').addClass('error');
            },
            unhighlight: function (element, errorClass, validClass) {
                $(element).closest('.control-group').removeClass('error');
                $(element).closest('.control-group').addClass('success');
            },
            submitHandler: function (form) {
                if (!validarVariacoesForm()) {
                    return false;
                }
                form.submit();
            }
        });
    });
</script>
