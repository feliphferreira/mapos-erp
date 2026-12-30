<style>
    .btn-nwe3.btn-ocorrencia-item {
        border: none;
        cursor: pointer;
    }
    html.oc-modal-open,
    body.oc-modal-open {
        height: auto !important;
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }
    #mapos-ocorrencia-overlay {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 100060;
        background: rgba(15, 23, 42, 0.62);
        align-items: center;
        justify-content: center;
        padding: 12px;
        box-sizing: border-box;
    }
    #mapos-ocorrencia-overlay.open {
        display: flex;
    }
    .oc-dialog {
        --ocd-bg: #ffffff;
        --ocd-soft: #f8fafc;
        --ocd-border: #e2e8f0;
        --ocd-border-strong: #cbd5e1;
        --ocd-text: #0f172a;
        --ocd-muted: #64748b;
        --ocd-header-bg: #1e293b;
        --ocd-accent: #2563eb;
        --ocd-accent-bg: #eff6ff;
        --ocd-preview-bg: #f1f5f9;
        --ocd-preview-text: #1e293b;
        --ocd-input-bg: #ffffff;
        width: min(560px, calc(100vw - 20px));
        max-width: calc(100vw - 20px);
        max-height: calc(100dvh - 24px);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        background: var(--ocd-bg);
        color: var(--ocd-text);
        border-radius: 12px;
        box-shadow: 0 24px 52px rgba(15, 23, 42, 0.36);
        border: 1px solid var(--ocd-border-strong);
        box-sizing: border-box;
    }
    html.mapos-theme-dark .oc-dialog,
    body.dark .oc-dialog,
    body.puredark .oc-dialog,
    body.darkviolet .oc-dialog,
    body.darkorange .oc-dialog {
        --ocd-bg: #1e2230;
        --ocd-soft: #262b3d;
        --ocd-border: #333a4f;
        --ocd-border-strong: #434c66;
        --ocd-text: #f1f5f9;
        --ocd-muted: #94a3b8;
        --ocd-header-bg: #0f172a;
        --ocd-accent: #38bdf8;
        --ocd-accent-bg: rgba(56, 189, 248, 0.14);
        --ocd-preview-bg: #171b27;
        --ocd-preview-text: #e2e8f0;
        --ocd-input-bg: #151924;
    }
    .oc-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 16px;
        background: var(--ocd-header-bg);
        color: #ffffff;
        font-weight: 700;
        font-size: 14px;
        flex-shrink: 0;
    }
    .oc-header > span {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        min-width: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .oc-header button {
        background: rgba(255, 255, 255, 0.1);
        border: none;
        border-radius: 6px;
        color: #ffffff;
        font-size: 20px;
        cursor: pointer;
        line-height: 1;
        width: 28px;
        height: 28px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        padding: 0;
    }
    .oc-header button:hover {
        background: rgba(255, 255, 255, 0.22);
    }
    .oc-body {
        padding: 14px 16px;
        font-size: 12.5px;
        overflow-y: auto;
        overscroll-behavior: contain;
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .oc-box {
        background: var(--ocd-soft);
        border: 1px solid var(--ocd-border);
        border-radius: 8px;
        padding: 9px 11px;
        line-height: 1.45;
        word-break: break-word;
        color: var(--ocd-text);
    }
    .oc-resumo-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        font-size: 12px;
        margin-bottom: 4px;
    }
    .oc-resumo-prod {
        font-size: 12.5px;
        font-weight: 600;
        color: var(--ocd-text);
    }
    .oc-resumo-meta {
        font-size: 11.5px;
        color: var(--ocd-muted);
        margin-top: 2px;
    }
    .oc-section-label {
        font-weight: 600;
        color: var(--ocd-text) !important;
        display: block;
        font-size: 12px;
        margin: 0 0 6px 0 !important;
        position: static !important;
        top: auto !important;
    }
    .oc-qtd-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .oc-qtd-row input {
        width: 58px !important;
        height: 28px !important;
        text-align: center;
        font-weight: 700;
        margin: 0 !important;
        padding: 2px 4px !important;
        box-sizing: border-box;
        background: var(--ocd-input-bg) !important;
        color: var(--ocd-text) !important;
        border: 1px solid var(--ocd-border-strong) !important;
    }
    .oc-seg-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
    }
    .oc-seg-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px;
    }
    .oc-seg-opt {
        display: flex !important;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        padding: 9px 6px;
        border: 1px solid var(--ocd-border-strong);
        border-radius: 8px;
        cursor: pointer;
        background: var(--ocd-input-bg);
        color: var(--ocd-text) !important;
        text-align: center;
        margin: 0 !important;
        position: static !important;
        top: auto !important;
        box-sizing: border-box;
        transition: border-color 0.15s, background 0.15s;
    }
    .oc-seg-opt input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
        width: 0;
        height: 0;
    }
    .oc-seg-opt i {
        font-size: 17px;
        line-height: 1;
        color: var(--ocd-muted);
    }
    .oc-seg-opt strong {
        font-size: 12px;
        font-weight: 600;
        line-height: 1.2;
    }
    .oc-seg-opt small {
        font-size: 10.5px;
        font-weight: 400;
        color: var(--ocd-muted);
        line-height: 1.15;
    }
    .oc-seg-opt.is-selected {
        border-color: var(--ocd-accent);
        background: var(--ocd-accent-bg);
    }
    .oc-seg-opt.is-selected i,
    .oc-seg-opt.is-selected strong {
        color: var(--ocd-accent);
    }
    .oc-seg-opt.is-disabled-action {
        opacity: 0.42;
        filter: grayscale(65%);
        cursor: not-allowed !important;
        pointer-events: auto !important;
    }
    .oc-seg-compact {
        flex-direction: row;
        gap: 6px;
        padding: 8px 10px;
    }
    .oc-panel-soft {
        background: var(--ocd-soft);
        border: 1px solid var(--ocd-border);
        border-radius: 8px;
        padding: 10px 12px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .oc-switch-row {
        display: flex !important;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        cursor: pointer;
        margin: 0 !important;
        position: static !important;
        top: auto !important;
        color: var(--ocd-text) !important;
    }
    .oc-switch-meta {
        display: flex;
        flex-direction: column;
        gap: 1px;
        min-width: 0;
    }
    .oc-switch-meta strong {
        font-size: 12px;
        font-weight: 600;
        color: var(--ocd-text);
    }
    .oc-switch-meta small {
        font-size: 11px;
        color: var(--ocd-muted);
        font-weight: 400;
    }
    .oc-switch-ctrl {
        position: relative;
        width: 38px;
        height: 22px;
        flex: 0 0 38px;
        display: inline-block;
    }
    .oc-switch-ctrl input {
        opacity: 0;
        width: 0;
        height: 0;
        position: absolute;
    }
    .oc-switch-track {
        position: absolute;
        inset: 0;
        background: var(--ocd-border-strong);
        border-radius: 999px;
        transition: background 0.18s ease;
    }
    .oc-switch-track::after {
        content: "";
        position: absolute;
        top: 3px;
        left: 3px;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #ffffff;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.25);
        transition: transform 0.18s ease;
    }
    .oc-switch-ctrl input:checked + .oc-switch-track {
        background: var(--ocd-accent);
    }
    .oc-switch-ctrl input:checked + .oc-switch-track::after {
        transform: translateX(16px);
    }
    .oc-cost-pill {
        display: inline-flex;
        align-items: center;
        padding: 1px 7px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        background: rgba(217, 119, 6, 0.14);
        color: #b45309;
        margin-left: 5px;
    }
    html.mapos-theme-dark .oc-cost-pill,
    body.dark .oc-cost-pill {
        background: rgba(251, 191, 36, 0.18);
        color: #fcd34d;
    }
    .oc-troca-search-wrap {
        position: relative;
    }
    .oc-troca-dropdown {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        max-height: 210px;
        overflow-y: auto;
        background: var(--ocd-bg);
        border: 1px solid var(--ocd-border-strong);
        border-radius: 8px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.22);
        z-index: 25;
        display: none;
    }
    .oc-troca-dropdown.open {
        display: block;
    }
    .oc-troca-opt {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 10px;
        border-bottom: 1px solid var(--ocd-border);
        cursor: pointer;
        color: var(--ocd-text);
        font-size: 12px;
    }
    .oc-troca-opt:last-child {
        border-bottom: none;
    }
    .oc-troca-opt:hover {
        background: var(--ocd-accent-bg);
    }
    .oc-troca-opt-main {
        min-width: 0;
        font-weight: 600;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .oc-troca-opt-meta {
        flex: 0 0 auto;
        font-size: 11px;
        color: var(--ocd-muted);
        white-space: nowrap;
    }
    .oc-troca-selected {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 10px;
        border: 1px solid var(--ocd-accent);
        background: var(--ocd-accent-bg);
        border-radius: 8px;
    }
    .oc-troca-selected button {
        background: transparent;
        border: none;
        color: var(--ocd-muted);
        font-size: 18px;
        cursor: pointer;
        line-height: 1;
        padding: 0 4px;
    }
    .oc-troca-fields {
        display: grid;
        grid-template-columns: minmax(90px, 0.7fr) minmax(130px, 1fr);
        gap: 8px;
        align-items: start;
    }
    .oc-dialog input[type="text"],
    .oc-dialog input[type="number"],
    .oc-dialog input[type="date"],
    .oc-dialog select {
        width: 100% !important;
        box-sizing: border-box !important;
        height: 34px !important;
        margin: 0 !important;
        padding: 0 10px !important;
        font-size: 12.5px !important;
        border-radius: 6px !important;
        border: 1px solid var(--ocd-border-strong) !important;
        background: var(--ocd-input-bg) !important;
        color: var(--ocd-text) !important;
    }
    .oc-dialog .oc-qtd-row input[type="number"] {
        width: 58px !important;
        height: 28px !important;
        padding: 2px 4px !important;
    }
    .oc-dialog input[type="date"] {
        max-width: min(190px, 100%) !important;
    }
    .oc-dif-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        padding: 8px 10px;
        border-radius: 8px;
        background: var(--ocd-input-bg);
        border: 1px solid var(--ocd-border);
        font-size: 12px;
        color: var(--ocd-text);
    }
    .oc-dif-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
    }
    .oc-dif-badge.is-credit {
        background: rgba(22, 163, 74, 0.14);
        color: #15803d;
    }
    .oc-dif-badge.is-debit {
        background: rgba(234, 88, 12, 0.14);
        color: #c2410c;
    }
    .oc-dif-badge.is-even {
        background: rgba(100, 116, 139, 0.16);
        color: var(--ocd-muted);
    }
    html.mapos-theme-dark .oc-dif-badge.is-credit,
    body.dark .oc-dif-badge.is-credit {
        color: #86efac;
    }
    html.mapos-theme-dark .oc-dif-badge.is-debit,
    body.dark .oc-dif-badge.is-debit {
        color: #fdba74;
    }
    .oc-radio-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-top: 4px;
    }
    .oc-radio-opt {
        display: flex !important;
        align-items: flex-start;
        gap: 8px;
        padding: 7px 10px;
        border: 1px solid var(--ocd-border-strong);
        border-radius: 7px;
        cursor: pointer;
        font-weight: 600;
        font-size: 12px;
        color: var(--ocd-text) !important;
        background: var(--ocd-input-bg);
        margin: 0 !important;
        position: static !important;
        top: auto !important;
        box-sizing: border-box;
        transition: border-color 0.15s, background 0.15s;
    }
    .oc-radio-opt.is-selected {
        border-color: var(--ocd-accent);
        background: var(--ocd-accent-bg);
    }
    .oc-radio-opt.is-disabled-action {
        opacity: 0.45;
        filter: grayscale(65%);
        cursor: not-allowed !important;
        pointer-events: auto !important;
        background: var(--ocd-soft);
    }
    .oc-radio-opt input {
        margin: 2px 0 0 0 !important;
        flex-shrink: 0;
    }
    .oc-radio-opt-text {
        display: flex;
        flex-direction: column;
        gap: 1px;
        min-width: 0;
    }
    .oc-radio-opt-sub {
        font-weight: 400;
        font-size: 11px;
        color: var(--ocd-muted);
    }
    .oc-debitos-box {
        margin-top: 8px;
        padding: 8px 10px;
        border: 1px solid rgba(234, 88, 12, 0.35);
        background: rgba(234, 88, 12, 0.06);
        border-radius: 7px;
    }
    .oc-debitos-list {
        max-height: 120px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 5px;
        margin-top: 6px;
    }
    .oc-debito-row {
        display: flex !important;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 5px 8px;
        border: 1px solid var(--ocd-border);
        background: var(--ocd-input-bg);
        border-radius: 5px;
        font-size: 11.5px;
        cursor: pointer;
        color: var(--ocd-text);
        margin: 0 !important;
        position: static !important;
        top: auto !important;
    }
    .oc-debito-left {
        display: flex;
        align-items: center;
        gap: 6px;
        min-width: 0;
        color: var(--ocd-text);
        font-weight: 600;
    }
    .oc-debito-left input {
        margin: 0 !important;
        flex-shrink: 0;
    }
    .oc-debito-desc {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .oc-sobra-row {
        margin-top: 8px;
        padding-top: 7px;
        border-top: 1px dashed rgba(234, 88, 12, 0.35);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 11.5px;
        color: var(--ocd-text);
    }
    .oc-sobra-row select {
        height: 30px !important;
        width: auto !important;
    }
    .oc-preview {
        background: var(--ocd-preview-bg);
        border: 1px solid var(--ocd-border);
        border-left: 3px solid var(--ocd-accent);
        border-radius: 8px;
        padding: 9px 11px;
        font-size: 11.8px;
        color: var(--ocd-preview-text);
        line-height: 1.5;
        display: flex;
        flex-direction: column;
        gap: 3px;
    }
    .oc-preview i {
        color: var(--ocd-accent);
        margin-right: 3px;
    }
    .oc-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 10px 16px;
        background: var(--ocd-soft);
        border-top: 1px solid var(--ocd-border);
        flex-shrink: 0;
    }
    .oc-footer .button.btn {
        flex: 1 1 0;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        min-width: 0 !important;
        max-width: none !important;
        height: 36px !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: hidden !important;
        box-sizing: border-box !important;
    }
    .oc-footer .button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100% !important;
        min-width: 34px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 8px !important;
    }
    .oc-footer .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        height: 100% !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 10px !important;
        white-space: nowrap !important;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    @media (max-width: 480px) {
        .oc-seg-3 {
            gap: 4px;
        }
        .oc-seg-opt {
            padding: 8px 4px;
        }
        .oc-seg-opt small {
            font-size: 9.8px;
        }
        .oc-troca-fields {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
</style>

<div id="mapos-ocorrencia-overlay" role="dialog" aria-modal="true" aria-labelledby="ocHeaderTitle">
    <div class="oc-dialog">
        <div class="oc-header">
            <span id="ocHeaderTitle"><i class="bx bx-revision"></i> Ocorrência do Item</span>
            <button type="button" id="ocBtnFecharX" aria-label="Fechar">×</button>
        </div>
        <div class="oc-body">
            <div class="oc-box" id="ocResumoItem">Carregando...</div>

            <div id="ocQtdWrap" style="display:none;">
                <label class="oc-section-label" id="ocQtdLabel" for="ocQtdInput">Quantidade</label>
                <div class="oc-qtd-row">
                    <button type="button" class="btn btn-mini" id="ocBtnQtdMenos">-</button>
                    <input type="number" id="ocQtdInput" min="1" max="1" value="1" />
                    <button type="button" class="btn btn-mini" id="ocBtnQtdMais">+</button>
                    <button type="button" class="btn btn-mini btn-info" id="ocBtnQtdTodas">Todas</button>
                    <span id="ocQtdInfo" style="font-size:11.5px; color:var(--ocd-muted);"></span>
                </div>
            </div>

            <div>
                <label class="oc-section-label">Tipo de operação</label>
                <div class="oc-seg-3">
                    <label class="oc-seg-opt is-selected">
                        <input type="radio" name="oc_motivo" value="devolucao" checked />
                        <i class="bx bx-undo"></i>
                        <strong>Devolução</strong>
                        <small>Retorna estoque <span id="ocLabelQtdEst"></span></small>
                    </label>
                    <label class="oc-seg-opt">
                        <input type="radio" name="oc_motivo" value="avaria" />
                        <i class="bx bx-error-circle"></i>
                        <strong>Avaria</strong>
                        <small>Descarte / perda</small>
                    </label>
                    <label class="oc-seg-opt">
                        <input type="radio" name="oc_motivo" value="troca" />
                        <i class="bx bx-transfer-alt"></i>
                        <strong>Troca</strong>
                        <small>Substituir peça</small>
                    </label>
                </div>
            </div>

            <div class="oc-panel-soft" id="ocTrocaWrap" style="display:none;">
                <div>
                    <label class="oc-section-label">Substituir por</label>
                    <div class="oc-seg-2">
                        <label class="oc-seg-opt oc-seg-compact is-selected">
                            <input type="radio" name="oc_troca_modo" value="mesma" checked />
                            <i class="bx bx-package"></i>
                            <strong>Mesma peça</strong>
                        </label>
                        <label class="oc-seg-opt oc-seg-compact">
                            <input type="radio" name="oc_troca_modo" value="outro" />
                            <i class="bx bx-repost"></i>
                            <strong>Outro produto</strong>
                        </label>
                    </div>
                </div>

                <label class="oc-switch-row" for="ocTrocaContabilizarCusto">
                    <span class="oc-switch-meta">
                        <strong>Contabilizar custo da avaria <span class="oc-cost-pill" id="ocTrocaCustoPill" style="display:none;"></span></strong>
                        <small>Desligado por padrão para não somar custo extra na despesa</small>
                    </span>
                    <span class="oc-switch-ctrl">
                        <input type="checkbox" id="ocTrocaContabilizarCusto" value="1" />
                        <span class="oc-switch-track"></span>
                    </span>
                </label>

                <div id="ocTrocaOutroWrap" style="display:none; flex-direction:column; gap:8px;">
                    <div class="oc-troca-search-wrap" id="ocTrocaSearchBox">
                        <label class="oc-section-label" for="ocTrocaBuscaInput">Produto substituto</label>
                        <input type="text" id="ocTrocaBuscaInput" autocomplete="off" placeholder="Buscar produto, código ou variação..." />
                        <div class="oc-troca-dropdown" id="ocTrocaDropdown"></div>
                    </div>

                    <div class="oc-troca-selected" id="ocTrocaSelectedCard" style="display:none;">
                        <div style="min-width:0;">
                            <div style="font-weight:700; font-size:12px; color:var(--ocd-text); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" id="ocTrocaSelNome"></div>
                            <div style="font-size:11px; color:var(--ocd-muted);" id="ocTrocaSelMeta"></div>
                        </div>
                        <button type="button" id="ocBtnTrocaLimparProd" title="Trocar produto" aria-label="Remover seleção">×</button>
                    </div>

                    <div class="oc-troca-fields" id="ocTrocaFieldsRow" style="display:none;">
                        <div>
                            <label class="oc-section-label" for="ocTrocaQtd">Quantidade</label>
                            <input type="number" id="ocTrocaQtd" min="1" step="1" value="1" />
                        </div>
                        <div>
                            <label class="oc-section-label" for="ocTrocaPrecoUnit">Preço unitário</label>
                            <input type="text" id="ocTrocaPrecoUnit" inputmode="numeric" placeholder="0,00" />
                        </div>
                    </div>

                    <div class="oc-dif-strip" id="ocTrocaDifStrip" style="display:none;">
                        <span id="ocTrocaDifResumo">Original R$ 0,00 → Novo R$ 0,00</span>
                        <span class="oc-dif-badge is-even" id="ocTrocaDifBadge">Mesmo valor</span>
                    </div>

                    <div id="ocTrocaCobrarWrap" style="display:none; flex-direction:column; gap:8px;">
                        <div id="ocTrocaCobrarNote" style="display:none; font-size:11.5px; color:var(--ocd-muted);"></div>
                        <div id="ocTrocaCobrarOpcoes" style="display:flex; flex-direction:column; gap:8px;">
                            <label class="oc-section-label">Tratamento da diferença</label>
                            <div class="oc-seg-3">
                                <label class="oc-seg-opt is-selected" id="ocTrocaAcaoDebitoOpt">
                                    <input type="radio" name="oc_troca_acao_pos" value="debito_pendente" checked />
                                    <i class="bx bx-time-five"></i>
                                    <strong>Gerar débito</strong>
                                    <small>Fica em aberto</small>
                                </label>
                                <label class="oc-seg-opt" id="ocTrocaAcaoPagoOpt">
                                    <input type="radio" name="oc_troca_acao_pos" value="receita_paga" />
                                    <i class="bx bx-money"></i>
                                    <strong>Receber agora</strong>
                                    <small>Baixado hoje</small>
                                </label>
                                <label class="oc-seg-opt">
                                    <input type="radio" name="oc_troca_acao_pos" value="sem_cobranca" />
                                    <i class="bx bx-gift"></i>
                                    <strong>Não cobrar</strong>
                                    <small>Abonar diferença</small>
                                </label>
                            </div>
                            <div id="ocTrocaVencWrap">
                                <label class="oc-section-label" for="ocTrocaVencimento">Vencimento</label>
                                <input type="date" id="ocTrocaVencimento" />
                            </div>
                            <div id="ocTrocaFormaWrap" style="display:none;">
                                <label class="oc-section-label" for="ocTrocaFormaPgto">Forma de pagamento</label>
                                <select id="ocTrocaFormaPgto">
                                    <option value="Dinheiro">Dinheiro</option>
                                    <option value="Pix">Pix</option>
                                    <option value="Cartão de Crédito">Cartão de Crédito</option>
                                    <option value="Cartão de Débito">Cartão de Débito</option>
                                    <option value="Transferência">Transferência</option>
                                </select>
                            </div>
                            <label class="oc-switch-row" id="ocTrocaUsarCredWrap" for="ocTrocaUsarCredito" style="display:none;">
                                <span class="oc-switch-meta">
                                    <strong>Usar crédito disponível <span id="ocTrocaSaldoCredLbl" style="color:#16a34a;"></span></strong>
                                    <small>Abate automaticamente da diferença</small>
                                </span>
                                <span class="oc-switch-ctrl">
                                    <input type="checkbox" id="ocTrocaUsarCredito" value="1" />
                                    <span class="oc-switch-track"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div id="ocDestinoPagoWrap" style="display:none;">
                <label class="oc-section-label" id="ocDestinoPagoTitle">Destino do valor pago: <strong id="ocValorExcedenteTxt" style="color:var(--ocd-accent);">R$ 0,00</strong></label>
                <div class="oc-radio-group">
                    <label class="oc-radio-opt is-selected" id="ocDestOptCredito">
                        <input type="radio" name="oc_destino_fin" value="credito" checked />
                        <span class="oc-radio-opt-text">
                            <span>Crédito para o cliente</span>
                            <span class="oc-radio-opt-sub">Adiciona ao saldo na ficha do cliente</span>
                        </span>
                    </label>
                    <label class="oc-radio-opt" id="ocDestOptDevolucao">
                        <input type="radio" name="oc_destino_fin" value="devolucao" />
                        <span class="oc-radio-opt-text">
                            <span>Devolução em dinheiro</span>
                            <span class="oc-radio-opt-sub">Registra estorno em dinheiro ou PIX</span>
                        </span>
                    </label>
                    <label class="oc-radio-opt" id="ocDestOptAbatimento">
                        <input type="radio" name="oc_destino_fin" value="abatimento" />
                        <span class="oc-radio-opt-text">
                            <span>Abater saldo devedor <span id="ocDebitosBadge" style="color:#ea580c;"></span></span>
                            <span class="oc-radio-opt-sub" id="ocDebitosSub">Quita lançamentos pendentes do cliente</span>
                        </span>
                    </label>
                    <label class="oc-radio-opt" id="ocDestOptSemAjuste" style="display:none;">
                        <input type="radio" name="oc_destino_fin" value="sem_ajuste" />
                        <span class="oc-radio-opt-text">
                            <span>Não gerar ajuste</span>
                            <span class="oc-radio-opt-sub">Mantém receita original sem crédito ou devolução</span>
                        </span>
                    </label>
                </div>

                <div class="oc-debitos-box" id="ocDebitosBox" style="display:none;">
                    <div style="font-size:11.5px; font-weight:700; color:#ea580c;">Débitos em aberto:</div>
                    <div class="oc-debitos-list" id="ocDebitosList"></div>
                    <div class="oc-sobra-row" id="ocSobraRow" style="display:none;">
                        <span style="font-weight:600;">Sobra após abater:</span>
                        <select id="ocSobraDestino">
                            <option value="credito">Manter como crédito</option>
                            <option value="devolucao">Devolver em dinheiro</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="oc-panel-soft" id="ocDevPcWrap">
                <label class="oc-switch-row" for="ocEnviarDevPcChk">
                    <span class="oc-switch-meta">
                        <strong>Enviar para Devoluções ao Fornecedor</strong>
                        <small>Lista a peça na aba Devoluções do Pedido de Compra</small>
                    </span>
                    <span class="oc-switch-ctrl">
                        <input type="checkbox" id="ocEnviarDevPcChk" value="1" />
                        <span class="oc-switch-track"></span>
                    </span>
                </label>
                <div id="ocFornecedorWrap" style="display:none;">
                    <label class="oc-section-label" for="ocFornecedorInput">Fornecedor</label>
                    <input type="text" id="ocFornecedorInput" list="ocFornecedoresDatalist" maxlength="160" placeholder="Selecione ou informe o fornecedor..." />
                </div>
            </div>
            <datalist id="ocFornecedoresDatalist"></datalist>

            <div>
                <label class="oc-section-label" for="ocObsInput">Observação</label>
                <input type="text" id="ocObsInput" maxlength="255" placeholder="Detalhe opcional da operação..." />
            </div>

            <div class="oc-preview" id="ocPreviewBox"></div>
        </div>
        <div class="oc-footer">
            <button type="button" class="button btn btn-warning" id="ocBtnVoltar">
                <span class="button__icon"><i class="bx bx-arrow-back"></i></span>
                <span class="button__text2">Voltar</span>
            </button>
            <button type="button" class="button btn btn-primary" id="ocBtnConfirmar">
                <span class="button__icon"><i class="bx bx-check"></i></span>
                <span class="button__text2" id="ocBtnConfirmarTxt">Confirmar</span>
            </button>
        </div>
    </div>
</div>

<script type="text/javascript">
    (function () {
        if (window.MaposOcorrenciaItem) return;

        var ocState = {
            origem: 'venda',
            itemId: 0,
            produtoId: 0,
            resumo: null,
            devPcTouched: false,
            trocaProd: null,
            searchTimer: null,
            searchXhr: null,
            savedScrollY: 0,
            onSuccess: null
        };

        function escHtml(v) {
            return String(v === null || v === undefined ? '' : v)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function fmtBrl(n) {
            var v = parseFloat(n) || 0;
            return 'R$ ' + v.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function parseMoneyBr(val) {
            if (window.MaposMoneyInput && typeof window.MaposMoneyInput.parse === 'function') {
                return window.MaposMoneyInput.parse(val);
            }
            var s = String(val || '').replace(/\s+/g, '').replace(/\./g, '').replace(',', '.');
            var n = parseFloat(s);
            return isNaN(n) ? 0 : n;
        }

        function fmtMoneyVal(n) {
            var v = Math.max(0, parseFloat(n) || 0);
            return v.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function isoHoje() {
            var d = new Date();
            var m = String(d.getMonth() + 1).padStart(2, '0');
            var day = String(d.getDate()).padStart(2, '0');
            return d.getFullYear() + '-' + m + '-' + day;
        }

        function alertErro(tit, msg) {
            if (window.Swal && typeof window.Swal.fire === 'function') {
                window.Swal.fire(tit, msg, 'warning');
            } else if (window.showMaposToast) {
                window.showMaposToast(msg, 'error', 3500);
            } else {
                alert(msg);
            }
        }

        function bindMoney() {
            var el = document.getElementById('ocTrocaPrecoUnit');
            if (!el || el.dataset.moneyBound === '1') return;
            el.dataset.moneyBound = '1';
            if (window.MaposMoneyInput && typeof window.MaposMoneyInput.attach === 'function') {
                window.MaposMoneyInput.attach(el, { allowZero: true });
            }
        }

        function fecharOverlay() {
            $('#mapos-ocorrencia-overlay').removeClass('open');
            $('#ocTrocaDropdown').removeClass('open').empty();
            $('html, body').removeClass('oc-modal-open');
            window.scrollTo(0, ocState.savedScrollY || 0);
        }

        function buscarProdutosTroca(q) {
            if (ocState.searchXhr && ocState.searchXhr.readyState !== 4) {
                ocState.searchXhr.abort();
            }
            var $dd = $('#ocTrocaDropdown');
            ocState.searchXhr = $.ajax({
                type: 'GET',
                url: '<?= site_url('produtos/buscar_para_troca') ?>',
                dataType: 'json',
                data: { q: q || '' }
            }).done(function (res) {
                var itens = (res && res.result && Array.isArray(res.itens)) ? res.itens : [];
                if (!itens.length) {
                    $dd.html('<div style="padding:10px; font-size:12px; color:var(--ocd-muted); text-align:center;">Nenhum produto encontrado.</div>').addClass('open');
                    return;
                }
                var html = '';
                itens.forEach(function (p, idx) {
                    var estLbl = p.sempre_em_estoque ? '∞' : (p.estoque + ' un.');
                    html += '<div class="oc-troca-opt" data-idx="' + idx + '">' +
                        '<span class="oc-troca-opt-main" title="' + escHtml(p.descricao) + '">' + escHtml(p.descricao) + '</span>' +
                        '<span class="oc-troca-opt-meta">' + fmtBrl(p.preco) + ' • Est: ' + estLbl + '</span>' +
                        '</div>';
                });
                $dd.data('itens', itens).html(html).addClass('open');
            });
        }

        function selecionarProdutoTroca(p) {
            ocState.trocaProd = p;
            $('#ocTrocaDropdown').removeClass('open').empty();
            $('#ocTrocaSearchBox').hide();
            var estLbl = p.sempre_em_estoque ? 'Sempre em estoque' : ('Estoque: ' + p.estoque + ' un.');
            $('#ocTrocaSelNome').text(p.descricao);
            $('#ocTrocaSelMeta').text(fmtBrl(p.preco) + ' • ' + estLbl);
            $('#ocTrocaSelectedCard').show();
            $('#ocTrocaFieldsRow').show();
            $('#ocTrocaQtd').val(1);
            bindMoney();
            $('#ocTrocaPrecoUnit').val(fmtMoneyVal(p.preco));
            atualizarPreview();
        }

        function limparProdutoTroca() {
            ocState.trocaProd = null;
            $('#ocTrocaSelectedCard').hide();
            $('#ocTrocaFieldsRow').hide();
            $('#ocTrocaDifStrip').hide();
            $('#ocTrocaCobrarWrap').hide();
            $('#ocTrocaBuscaInput').val('');
            $('#ocTrocaSearchBox').show();
            atualizarPreview();
        }

        function estimarNovoLiquido(res, novoBruto, baseBruto) {
            if (novoBruto <= 0.004) return 0;
            var v = res && res.venda ? res.venda : {};
            var desc = parseFloat(v.desconto) || 0;
            var valDesc = parseFloat(v.valor_desconto) || 0;
            var tipoDesc = v.tipo_desconto === 'porcento' ? 'porcento' : 'real';
            if (desc <= 0 && baseBruto > 0 && valDesc > baseBruto) {
                return Math.round(novoBruto * (1 + ((valDesc - baseBruto) / baseBruto)) * 100) / 100;
            }
            if (tipoDesc === 'porcento') {
                var pct = Math.min(100, Math.max(0, desc));
                return Math.round(Math.max(0, novoBruto - (novoBruto * pct / 100)) * 100) / 100;
            }
            return Math.round(Math.max(0, novoBruto - Math.min(novoBruto, Math.max(0, desc))) * 100) / 100;
        }

        function renderDebitos(res) {
            var cli = (res && res.cliente) || {};
            var isCons = !!cli.is_consumidor_final || !cli.id;
            var debitos = Array.isArray(cli.debitos_abertos) ? cli.debitos_abertos : [];
            var totalDeb = parseFloat(cli.total_debitos) || 0;

            $('#ocDestOptCredito').toggleClass('is-disabled-action', isCons);
            $('#ocDestOptCredito input').prop('disabled', isCons);
            $('#ocTrocaAcaoDebitoOpt').toggleClass('is-disabled-action', isCons);
            $('#ocTrocaAcaoDebitoOpt input').prop('disabled', isCons);
            if (isCons && $('input[name="oc_troca_acao_pos"]:checked').val() === 'debito_pendente') {
                $('input[name="oc_troca_acao_pos"][value="receita_paga"]').prop('checked', true);
            }

            var $optAbat = $('#ocDestOptAbatimento');
            var $radioAbat = $optAbat.find('input');
            if (isCons || !debitos.length) {
                $optAbat.addClass('is-disabled-action');
                $radioAbat.prop('disabled', true);
                $('#ocDebitosBadge').text('');
                $('#ocDebitosSub').text(isCons ? 'Indisponível para Consumidor Final' : 'Nenhum débito em aberto');
                $('#ocDebitosList').empty();
                $('#ocDebitosBox').hide();
            } else {
                $optAbat.removeClass('is-disabled-action');
                $radioAbat.prop('disabled', false);
                $('#ocDebitosBadge').text('• ' + fmtBrl(totalDeb));
                $('#ocDebitosSub').text(debitos.length + ' lançamento(s) • ' + fmtBrl(totalDeb));
                var html = '';
                debitos.forEach(function (deb) {
                    html += '<label class="oc-debito-row">' +
                        '<span class="oc-debito-left">' +
                        '<input type="checkbox" class="oc-debito-check" value="' + deb.id + '" data-valor="' + deb.valor + '" checked />' +
                        '<span class="oc-debito-desc" title="' + escHtml(deb.descricao) + '">' + escHtml(deb.descricao) + ' • Venc. ' + escHtml(deb.vencimento) + '</span>' +
                        '</span>' +
                        '<strong>' + fmtBrl(deb.valor) + '</strong>' +
                        '</label>';
                });
                $('#ocDebitosList').html(html);
            }

            if (isCons && $('#ocDestOptCredito input').is(':checked')) {
                $('input[name="oc_destino_fin"][value="devolucao"]').prop('checked', true);
            }
        }

        function atualizarPreview() {
            var res = ocState.resumo;
            if (!res || !res.item || !res.venda) return;
            var it = res.item;
            var venda = res.venda;
            var cli = res.cliente || {};

            var maxQtd = parseFloat(it.quantidade) || 1;
            var qtd = parseInt($('#ocQtdInput').val(), 10) || 1;
            if (qtd < 1) qtd = 1;
            if (qtd > maxQtd) qtd = Math.floor(maxQtd) || 1;
            $('#ocQtdInput').val(qtd);

            var mv = $('input[name="oc_motivo"]:checked').val() || 'devolucao';
            var motivo = (mv === 'avaria' || mv === 'troca') ? mv : 'devolucao';
            var isTroca = motivo === 'troca';
            var retornar = motivo === 'devolucao';
            var trocaModo = $('input[name="oc_troca_modo"]:checked').val() === 'outro' ? 'outro' : 'mesma';
            var isTrocaOutro = isTroca && trocaModo === 'outro';
            var contabCusto = isTroca && $('#ocTrocaContabilizarCusto').is(':checked');

            $('input[name="oc_motivo"]').each(function () {
                $(this).closest('.oc-seg-opt').toggleClass('is-selected', $(this).is(':checked'));
            });
            $('input[name="oc_troca_modo"]').each(function () {
                $(this).closest('.oc-seg-opt').toggleClass('is-selected', $(this).is(':checked'));
            });
            $('#ocQtdLabel').text(isTroca ? 'Quantidade a trocar' : 'Quantidade a cancelar');
            $('#ocTrocaWrap').toggle(isTroca);
            $('#ocTrocaOutroWrap').css('display', isTrocaOutro ? 'flex' : 'none');

            var enviarDevPc = $('#ocEnviarDevPcChk').is(':checked');
            $('#ocFornecedorWrap').toggle(enviarDevPc);

            var controlaEst = typeof it.variacao_controla_estoque !== 'undefined'
                ? (parseInt(it.variacao_controla_estoque, 10) === 1)
                : (parseInt(it.controla_estoque, 10) === 1);
            $('#ocLabelQtdEst').text(controlaEst ? ('+' + qtd) : '');

            var valorUn = maxQtd > 0 ? ((parseFloat(it.subTotal) || 0) / maxQtd) : (parseFloat(it.precoUnit) || 0);
            var valorCancel = Math.round(qtd * valorUn * 100) / 100;
            var custoCancel = Math.round(qtd * (parseFloat(it.custoUnit) || 0) * 100) / 100;

            if (custoCancel > 0.004) {
                $('#ocTrocaCustoPill').text(fmtBrl(custoCancel)).toggle(contabCusto);
            } else {
                $('#ocTrocaCustoPill').hide();
            }

            var baseBruto = parseFloat(venda.valorTotal) || valorCancel;
            var receitaPago = parseFloat(venda.receita_pago) || 0;
            var faturado = parseInt(venda.faturado, 10) === 1;
            var despAtual = parseFloat(venda.despesa_total) || 0;
            var isCons = !!cli.is_consumidor_final || !cli.id;
            var saldoCli = parseFloat(cli.saldo_credito) || 0;
            var docTitulo = ocState.origem === 'os' ? ('O.S. #' + (venda.idOs || venda.idVendas)) : ('Venda #' + venda.idVendas);
            var fornTxt = $.trim($('#ocFornecedorInput').val());

            var diferencaTroca = 0;
            var novoProdQtd = Math.max(1, parseInt($('#ocTrocaQtd').val(), 10) || 1);
            var mostraDest = false;
            var excedente = 0;

            if (isTrocaOutro && ocState.trocaProd) {
                var precoNovo = parseMoneyBr($('#ocTrocaPrecoUnit').val());
                var novoProdValor = Math.round(novoProdQtd * precoNovo * 100) / 100;
                diferencaTroca = Math.round((novoProdValor - valorCancel) * 100) / 100;

                $('#ocTrocaDifStrip').show();
                $('#ocTrocaDifResumo').text('Original ' + fmtBrl(valorCancel) + ' → Novo ' + fmtBrl(novoProdValor));
                var $badge = $('#ocTrocaDifBadge').removeClass('is-credit is-debit is-even');
                if (diferencaTroca < -0.009) {
                    $badge.addClass('is-credit').text('Crédito ' + fmtBrl(Math.abs(diferencaTroca)));
                } else if (diferencaTroca > 0.009) {
                    $badge.addClass('is-debit').text('Diferença +' + fmtBrl(diferencaTroca));
                } else {
                    $badge.addClass('is-even').text('Mesmo valor');
                }

                if (diferencaTroca > 0.009) {
                    $('#ocTrocaCobrarWrap').css('display', 'flex');
                    if (faturado) {
                        $('#ocTrocaCobrarNote').hide();
                        $('#ocTrocaCobrarOpcoes').css('display', 'flex');
                        $('input[name="oc_troca_acao_pos"]').each(function () {
                            $(this).closest('.oc-seg-opt').toggleClass('is-selected', $(this).is(':checked'));
                        });
                        var acaoPos = $('input[name="oc_troca_acao_pos"]:checked').val() || 'debito_pendente';
                        $('#ocTrocaVencWrap').toggle(acaoPos === 'debito_pendente');
                        $('#ocTrocaFormaWrap').toggle(acaoPos === 'receita_paga');
                        var mostraCred = !isCons && saldoCli > 0.009 && acaoPos !== 'sem_cobranca';
                        $('#ocTrocaUsarCredWrap').css('display', mostraCred ? 'flex' : 'none');
                        if (mostraCred) $('#ocTrocaSaldoCredLbl').text('(' + fmtBrl(saldoCli) + ')');
                    } else {
                        $('#ocTrocaCobrarOpcoes').hide();
                        $('#ocTrocaCobrarNote').text('Como a ' + docTitulo + ' ainda não foi faturada, o novo total será atualizado nela.').show();
                    }
                } else {
                    $('#ocTrocaCobrarWrap').hide();
                }

                if (diferencaTroca < -0.009) {
                    var novoBrutoT = Math.max(0, Math.round((baseBruto + diferencaTroca) * 100) / 100);
                    var novoLiqT = estimarNovoLiquido(res, novoBrutoT, baseBruto);
                    excedente = Math.max(0, Math.round((receitaPago - novoLiqT) * 100) / 100);
                    mostraDest = excedente > 0.009;
                }
            } else {
                $('#ocTrocaDifStrip').hide();
                $('#ocTrocaCobrarWrap').hide();
                if (!isTroca) {
                    var novoBruto = Math.max(0, Math.round((baseBruto - valorCancel) * 100) / 100);
                    var novoLiq = estimarNovoLiquido(res, novoBruto, baseBruto);
                    excedente = novoBruto <= 0.004 ? receitaPago : Math.max(0, Math.round((receitaPago - novoLiq) * 100) / 100);
                    mostraDest = excedente > 0.009;
                }
            }

            $('#ocDestOptSemAjuste').toggle(isTrocaOutro);
            $('#ocDestinoPagoWrap').toggle(mostraDest);
            if (mostraDest) {
                $('#ocDestinoPagoTitle').html((isTrocaOutro ? 'Saldo a favor do cliente: ' : 'Destino do valor pago: ') + '<strong id="ocValorExcedenteTxt" style="color:var(--ocd-accent);">' + fmtBrl(excedente) + '</strong>');
                var dest = $('input[name="oc_destino_fin"]:checked').val() || (isCons ? 'devolucao' : 'credito');
                if (dest === 'sem_ajuste' && !isTrocaOutro) {
                    dest = isCons ? 'devolucao' : 'credito';
                    $('input[name="oc_destino_fin"][value="' + dest + '"]').prop('checked', true);
                }
                if ((dest === 'credito' || dest === 'abatimento') && $('input[name="oc_destino_fin"][value="' + dest + '"]').prop('disabled')) {
                    dest = isCons ? 'devolucao' : 'credito';
                    $('input[name="oc_destino_fin"][value="' + dest + '"]').prop('checked', true);
                }
                $('input[name="oc_destino_fin"]').each(function () {
                    $(this).closest('.oc-radio-opt').toggleClass('is-selected', $(this).is(':checked'));
                });
                $('#ocDebitosBox').toggle(dest === 'abatimento');
                if (dest === 'abatimento') {
                    var soma = 0;
                    $('.oc-debito-check:checked').each(function () { soma += parseFloat($(this).attr('data-valor')) || 0; });
                    $('#ocSobraRow').toggle(excedente > soma + 0.009);
                }
            }

            var linhas = [];
            if (isTroca && !isTrocaOutro) {
                linhas.push('<div><i class="bx bx-transfer-alt"></i> <strong>' + docTitulo + ':</strong> mantida ativa sem alterar valor.</div>');
                if (controlaEst) {
                    linhas.push('<div><i class="bx bx-package"></i> <strong>Estoque:</strong> -' + qtd + ' un. para entrega ao cliente.</div>');
                }
                if (contabCusto && custoCancel > 0.004) {
                    linhas.push('<div style="color:#d97706;"><i class="bx bx-trending-up"></i> <strong>Custo da avaria:</strong> +' + fmtBrl(custoCancel) + ' na despesa.</div>');
                } else {
                    linhas.push('<div><i class="bx bx-check-shield"></i> <strong>Custo da avaria:</strong> não contabilizado na despesa.</div>');
                }
            } else if (isTrocaOutro) {
                if (!ocState.trocaProd) {
                    linhas.push('<div><i class="bx bx-search"></i> Selecione o produto substituto acima.</div>');
                } else {
                    linhas.push('<div><i class="bx bx-repost"></i> <strong>' + docTitulo + ':</strong> substitui por ' + novoProdQtd + 'x <strong>' + escHtml(ocState.trocaProd.descricao) + '</strong>.</div>');
                    linhas.push('<div><i class="bx bx-check-shield"></i> <strong>Custo da avaria:</strong> ' + (contabCusto ? ('contabilizado (+' + fmtBrl(custoCancel) + ')') : 'não contabilizado') + '.</div>');
                }
            } else {
                var novoBrutoPrev = Math.max(0, Math.round((baseBruto - valorCancel) * 100) / 100);
                var novoLiqPrev = estimarNovoLiquido(res, novoBrutoPrev, baseBruto);
                if (novoBrutoPrev <= 0.004 && baseBruto <= (parseFloat(it.subTotal) || 0) + 0.004 && qtd >= maxQtd) {
                    linhas.push('<div><i class="bx bx-wallet"></i> <strong>' + docTitulo + ':</strong> cancelada e receitas estornadas.</div>');
                } else {
                    linhas.push('<div><i class="bx bx-wallet"></i> <strong>Receitas:</strong> novo total em <strong>' + fmtBrl(novoLiqPrev) + '</strong>.</div>');
                }
                if (retornar && controlaEst) {
                    linhas.push('<div><i class="bx bx-package"></i> <strong>Estoque:</strong> +' + qtd + ' un. retornam ao estoque.</div>');
                } else if (!retornar && faturado && (despAtual > 0 || custoCancel > 0)) {
                    linhas.push('<div style="color:#d97706;"><i class="bx bx-shield-x"></i> <strong>Despesa:</strong> mantida em <strong>' + fmtBrl(despAtual) + '</strong> por avaria.</div>');
                }
            }

            if (enviarDevPc) {
                linhas.push('<div><i class="bx bx-send"></i> <strong>Fornecedor:</strong> envia para Devoluções' + (fornTxt ? ' • ' + escHtml(fornTxt) : '') + '.</div>');
            }

            $('#ocPreviewBox').html(linhas.join(''));
        }

        function abrir(opts) {
            opts = opts || {};
            ocState.origem = opts.origem === 'os' ? 'os' : 'venda';
            ocState.itemId = parseInt(opts.itemId, 10) || 0;
            ocState.produtoId = parseInt(opts.produtoId, 10) || 0;
            ocState.resumo = null;
            ocState.devPcTouched = false;
            ocState.trocaProd = null;
            ocState.onSuccess = typeof opts.onSuccess === 'function' ? opts.onSuccess : null;

            if (ocState.itemId <= 0) return;

            var $ov = $('#mapos-ocorrencia-overlay');
            if ($ov.parent()[0] !== document.body) {
                $ov.appendTo(document.body);
            }
            if (!$('html').hasClass('oc-modal-open')) {
                ocState.savedScrollY = window.scrollY || window.pageYOffset || 0;
                $('html, body').addClass('oc-modal-open');
            }

            var docRotulo = ocState.origem === 'os' ? 'O.S.' : 'Venda';
            $('#ocHeaderTitle').html('<i class="bx bx-revision"></i> Ocorrência — ' + docRotulo);
            $('#ocResumoItem').html('Carregando dados do item...');
            $('#ocQtdWrap').hide();
            $('#ocDestinoPagoWrap').hide();
            $('#ocPreviewBox').empty();
            $('input[name="oc_motivo"][value="devolucao"]').prop('checked', true);
            $('input[name="oc_troca_modo"][value="mesma"]').prop('checked', true);
            $('#ocTrocaContabilizarCusto').prop('checked', false);
            $('#ocTrocaUsarCredito').prop('checked', false);
            $('input[name="oc_troca_acao_pos"][value="debito_pendente"]').prop('checked', true);
            $('#ocTrocaVencimento').val(isoHoje());
            $('#ocTrocaFormaPgto').val('Dinheiro');
            limparProdutoTroca();
            $('#ocEnviarDevPcChk').prop('checked', false);
            $('input[name="oc_destino_fin"][value="credito"]').prop('checked', true);
            $('#ocSobraDestino').val('credito');
            $('#ocFornecedorInput').val('');
            $('#ocObsInput').val('');
            $('#ocBtnConfirmar').prop('disabled', true);
            $('#ocBtnConfirmarTxt').text('Carregando...');
            $ov.addClass('open');

            var urlResumo = ocState.origem === 'os'
                ? ('<?= site_url('produtos/resumo_cancelamento_item_os/') ?>' + ocState.itemId)
                : ('<?= site_url('produtos/resumo_cancelamento_item/') ?>' + ocState.itemId);

            $.ajax({
                type: 'GET',
                url: urlResumo,
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: { _: Date.now() }
            }).done(function (res) {
                if (!res || !res.result || !res.item || !res.venda) {
                    fecharOverlay();
                    alertErro('Erro', (res && res.message) || 'Erro ao carregar item.');
                    return;
                }
                ocState.resumo = res;
                if (res.item.produtos_id) {
                    ocState.produtoId = parseInt(res.item.produtos_id, 10) || ocState.produtoId;
                }

                var fornOpts = '';
                (res.fornecedores_sugestoes || []).forEach(function (f) {
                    fornOpts += '<option value="' + escHtml(f) + '"></option>';
                });
                $('#ocFornecedoresDatalist').html(fornOpts);

                var saldoCli = parseFloat(res.cliente && res.cliente.saldo_credito) || 0;
                var prodNome = (res.item.descricao || 'Produto') + (res.item.variacaoNome ? ' - ' + res.item.variacaoNome : '');
                $('#ocResumoItem').html(
                    '<div class="oc-resumo-top"><strong>' + docRotulo + ' #' + (res.venda.idOs || res.venda.idVendas) + ' • ' + escHtml(res.venda.dataVenda) + '</strong><span>' + escHtml(res.cliente.nome) + (saldoCli > 0 ? ' <strong style="color:#16a34a;">• Crédito ' + fmtBrl(saldoCli) + '</strong>' : '') + '</span></div>' +
                    '<div class="oc-resumo-prod">' + escHtml(prodNome) + '</div>' +
                    '<div class="oc-resumo-meta">' + res.item.quantidade + ' un. × ' + fmtBrl(res.item.precoUnit) + ' = <strong>' + fmtBrl(res.item.subTotal) + '</strong>' + (res.item.custoUnit > 0 ? ' • Custo ' + fmtBrl(res.item.custoUnit) : '') + '</div>'
                );

                var maxQtd = Math.max(1, parseInt(res.item.quantidade, 10) || 1);
                $('#ocQtdInput').attr('max', maxQtd).val(1);
                $('#ocQtdInfo').text('de ' + maxQtd + ' un.');
                $('#ocQtdWrap').toggle(maxQtd > 1);

                renderDebitos(res);
                $('#ocBtnConfirmar').prop('disabled', false);
                $('#ocBtnConfirmarTxt').text('Confirmar');
                atualizarPreview();
            }).fail(function () {
                fecharOverlay();
                alertErro('Erro', 'Falha ao carregar item.');
            });
        }

        $(document).on('change', 'input[name="oc_motivo"]', function () {
            if (!ocState.devPcTouched) {
                var mv = $(this).val();
                $('#ocEnviarDevPcChk').prop('checked', mv === 'avaria' || mv === 'troca');
            }
            atualizarPreview();
        });
        $(document).on('change', 'input[name="oc_troca_modo"]', function () {
            atualizarPreview();
            if ($(this).val() === 'outro' && !ocState.trocaProd) {
                buscarProdutosTroca($('#ocTrocaBuscaInput').val());
            }
        });
        $(document).on('focus', '#ocTrocaBuscaInput', function () {
            if (!$('#ocTrocaDropdown').hasClass('open')) {
                buscarProdutosTroca($(this).val());
            }
        });
        $(document).on('input', '#ocTrocaBuscaInput', function () {
            var q = $(this).val();
            clearTimeout(ocState.searchTimer);
            ocState.searchTimer = setTimeout(function () {
                buscarProdutosTroca(q);
            }, 180);
        });
        $(document).on('click', '.oc-troca-opt', function () {
            var idx = parseInt($(this).attr('data-idx'), 10);
            var itens = $('#ocTrocaDropdown').data('itens') || [];
            if (itens[idx]) selecionarProdutoTroca(itens[idx]);
        });
        $(document).on('click', '#ocBtnTrocaLimparProd', limparProdutoTroca);
        $(document).on('click', function (e) {
            if (!$(e.target).closest('#ocTrocaSearchBox').length) {
                $('#ocTrocaDropdown').removeClass('open');
            }
        });
        $(document).on('change', '#ocEnviarDevPcChk', function () {
            ocState.devPcTouched = true;
            atualizarPreview();
        });
        $(document).on('input change', '#ocQtdInput, #ocFornecedorInput, #ocTrocaContabilizarCusto, #ocTrocaQtd, #ocTrocaPrecoUnit, input[name="oc_troca_acao_pos"], #ocTrocaUsarCredito, #ocTrocaVencimento, #ocTrocaFormaPgto, input[name="oc_destino_fin"], .oc-debito-check, #ocSobraDestino', atualizarPreview);

        $(document).on('click', '#ocBtnQtdMenos', function () {
            var v = parseInt($('#ocQtdInput').val(), 10) || 1;
            if (v > 1) $('#ocQtdInput').val(v - 1).trigger('change');
        });
        $(document).on('click', '#ocBtnQtdMais', function () {
            if (!ocState.resumo || !ocState.resumo.item) return;
            var maxQtd = parseInt(ocState.resumo.item.quantidade, 10) || 1;
            var v = parseInt($('#ocQtdInput').val(), 10) || 1;
            if (v < maxQtd) $('#ocQtdInput').val(v + 1).trigger('change');
        });
        $(document).on('click', '#ocBtnQtdTodas', function () {
            if (!ocState.resumo || !ocState.resumo.item) return;
            $('#ocQtdInput').val(parseInt(ocState.resumo.item.quantidade, 10) || 1).trigger('change');
        });

        $(document).on('click', '#ocBtnFecharX, #ocBtnVoltar', fecharOverlay);
        $(document).on('click', '#mapos-ocorrencia-overlay', function (e) {
            if (e.target === this) fecharOverlay();
        });
        $(document).on('keydown.ocEsc', function (e) {
            if (e.key === 'Escape' && $('#mapos-ocorrencia-overlay').hasClass('open')) {
                fecharOverlay();
            }
        });

        $(document).on('click', '#ocBtnConfirmar', function () {
            if (!ocState.resumo) return;
            var $btn = $(this);
            if ($btn.prop('disabled')) return;

            var qtd = parseInt($('#ocQtdInput').val(), 10) || 1;
            var mv = $('input[name="oc_motivo"]:checked').val() || 'devolucao';
            var motivo = (mv === 'avaria' || mv === 'troca') ? mv : 'devolucao';
            var isTroca = motivo === 'troca';
            var trocaModo = isTroca && $('input[name="oc_troca_modo"]:checked').val() === 'outro' ? 'outro' : 'mesma';
            var retornarEst = motivo === 'devolucao' ? 1 : 0;
            var enviarDevPc = $('#ocEnviarDevPcChk').is(':checked') ? 1 : 0;
            var destVisivel = $('#ocDestinoPagoWrap').is(':visible');
            var destFin = destVisivel ? ($('input[name="oc_destino_fin"]:checked').val() || 'credito') : '';

            if (isTroca && trocaModo === 'outro' && !ocState.trocaProd) {
                alertErro('Atenção', 'Selecione o produto substituto para concluir a troca.');
                return;
            }

            var debitoIds = [];
            if (destFin === 'abatimento') {
                $('.oc-debito-check:checked').each(function () { debitoIds.push($(this).val()); });
                if (!debitoIds.length) {
                    alertErro('Atenção', 'Selecione ao menos um débito em aberto.');
                    return;
                }
            }

            $btn.prop('disabled', true);
            $('#ocBtnConfirmarTxt').text('Processando...');

            var postUrl = ocState.origem === 'os'
                ? '<?= site_url('produtos/cancelar_item_os') ?>'
                : '<?= site_url('produtos/cancelar_item_venda') ?>';

            var payload = {
                idItens: ocState.itemId,
                idProdutos: ocState.produtoId,
                quantidade_cancelar: qtd,
                motivo: motivo,
                retornar_estoque: retornarEst,
                enviar_devolucao_pc: enviarDevPc,
                destino_financeiro: destFin === 'sem_ajuste' ? '' : destFin,
                debito_ids: debitoIds,
                sobra_destino: $('#ocSobraDestino').val() || 'credito',
                fornecedor: enviarDevPc ? ($('#ocFornecedorInput').val() || '') : '',
                observacao: $('#ocObsInput').val() || ''
            };
            if (isTroca) {
                payload.contabilizar_custo = $('#ocTrocaContabilizarCusto').is(':checked') ? 1 : 0;
                payload.troca_modo = trocaModo;
                if (trocaModo === 'outro' && ocState.trocaProd) {
                    payload.troca_produto_id = ocState.trocaProd.id;
                    payload.troca_variacao_id = ocState.trocaProd.variacao_id || 0;
                    payload.troca_quantidade = parseInt($('#ocTrocaQtd').val(), 10) || 1;
                    payload.troca_preco_unit = parseMoneyBr($('#ocTrocaPrecoUnit').val());
                    if ($('#ocTrocaCobrarWrap').is(':visible') && $('#ocTrocaCobrarOpcoes').is(':visible')) {
                        payload.troca_acao_diferenca = $('input[name="oc_troca_acao_pos"]:checked').val() || 'debito_pendente';
                        payload.troca_usar_credito = $('#ocTrocaUsarCredito').is(':checked') ? 1 : 0;
                        payload.troca_vencimento = $('#ocTrocaVencimento').val() || isoHoje();
                        payload.troca_forma_pgto = $('#ocTrocaFormaPgto').val() || 'Dinheiro';
                    } else if (destVisivel) {
                        payload.troca_acao_diferenca = destFin;
                    }
                }
            }
            if (ocState.origem === 'os') {
                payload.idProdutosOs = ocState.itemId;
            }

            $.ajax({
                type: 'POST',
                url: postUrl,
                dataType: 'json',
                data: payload
            }).done(function (resp) {
                if (!resp || !resp.result) {
                    alertErro('Erro', (resp && resp.message) || 'Não foi possível concluir a operação.');
                    $btn.prop('disabled', false);
                    $('#ocBtnConfirmarTxt').text('Confirmar');
                    return;
                }
                fecharOverlay();
                if (window.showMaposToast) {
                    window.showMaposToast(resp.message || 'Operação concluída!', 'success', 2600);
                }
                if (ocState.onSuccess) {
                    ocState.onSuccess(resp);
                }
            }).fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação.';
                alertErro('Erro', msg);
                $btn.prop('disabled', false);
                $('#ocBtnConfirmarTxt').text('Confirmar');
            });
        });

        window.MaposOcorrenciaItem = {
            abrir: abrir,
            fechar: fecharOverlay
        };
    })();
</script>
