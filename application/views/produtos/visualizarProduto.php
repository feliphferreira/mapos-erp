<link rel="stylesheet" href="<?php echo base_url(); ?>assets/css/table-custom.css">
<script src="<?php echo base_url(); ?>assets/js/sweetalert2.all.min.js"></script>
<?php
$abrirHistorico = ($this->input->get('tab') === 'historico');
$subtabReq = (string) $this->input->get('subtab');
$filtroOrigemMap = [
    'vendas' => 'venda',
    'venda' => 'venda',
    'os' => 'os',
    'ajustes' => 'ajuste',
    'ajuste' => 'ajuste',
    'cadastro' => 'cadastro',
];
$filtroOrigemInicial = $filtroOrigemMap[$subtabReq] ?? 'todos';
$historicoVendas = isset($historico_vendas) && is_array($historico_vendas) ? $historico_vendas : [];
$historicoOs = isset($historico_os) && is_array($historico_os) ? $historico_os : [];
$movimentacoesEstoque = isset($movimentacoes_estoque) && is_array($movimentacoes_estoque) ? $movimentacoes_estoque : [];
$historicoUnificado = isset($historico_unificado) && is_array($historico_unificado) ? $historico_unificado : [];
$cntPorOrigem = ['todos' => count($historicoUnificado), 'venda' => 0, 'os' => 0, 'ajuste' => 0, 'cadastro' => 0];
foreach ($historicoUnificado as $hu) {
    $origKey = (string) ($hu['origem'] ?? 'ajuste');
    if (isset($cntPorOrigem[$origKey])) {
        $cntPorOrigem[$origKey]++;
    }
}
$fornecedoresSugestoes = isset($fornecedores_sugestoes) && is_array($fornecedores_sugestoes) ? $fornecedores_sugestoes : [];
$podeCancelarItem = ($this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
    || $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda'));
$podeCancelarItemOs = ($this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
    || $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs'));
$podeEditarProduto = $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto');
$controlaEstoque = !isset($result->controla_estoque) || (int) $result->controla_estoque === 1;
$variacoesProduto = isset($variacoes_produto) && is_array($variacoes_produto) ? $variacoes_produto : [];
$temVariacoes = !empty($result->tem_variacoes) && !empty($variacoesProduto);
$fotosProduto = isset($fotos_produto) && is_array($fotos_produto) ? $fotos_produto : [];
$fotoPrincipal = isset($foto_principal) ? (string) $foto_principal : '';
$isDarkProd = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$statusAtivo = isset($result->ativo) ? (int) $result->ativo : 1;
$descProdLimpa = trim(html_entity_decode((string) ($result->descricao ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$catProdLimpa = trim(html_entity_decode((string) ($result->categoria ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$codBarraLimpo = trim((string) ($result->codDeBarra ?? ''));
$unidLimpa = trim((string) ($result->unidade ?? ''));
$pvProdNum = (float) ($result->precoVenda ?? 0);
$pcProdNum = (float) ($result->precoCompra ?? 0);
$margemProdPct = $pvProdNum > 0 ? (($pvProdNum - $pcProdNum) / $pvProdNum) * 100 : 0.0;
$minVarPv = null;
$maxVarPv = null;
if ($temVariacoes) {
    foreach ($variacoesProduto as $vpCalc) {
        $vv = (float) ($vpCalc->precoVenda ?? 0);
        $minVarPv = ($minVarPv === null || $vv < $minVarPv) ? $vv : $minVarPv;
        $maxVarPv = ($maxVarPv === null || $vv > $maxVarPv) ? $vv : $maxVarPv;
    }
}
$returnToVis = trim((string) $this->input->get('return_to'));
$fallbackVis = isset($fallback_focus_id) ? (int) $fallback_focus_id : (int) $this->input->get('fallback_focus_id');
$pcQuery = '?focus_id=' . (int) $result->idProdutos . ($fallbackVis > 0 ? '&fallback_focus_id=' . $fallbackVis : '');
$voltarProdUrl = ($returnToVis === 'pedido_compra')
    ? site_url('pedido_compra' . $pcQuery)
    : site_url('produtos/gerenciar?focus_id=' . (int) $result->idProdutos);
$editarProdUrl = site_url('produtos/editar/' . (int) $result->idProdutos)
    . ($returnToVis === 'pedido_compra' ? '?return_to=pedido_compra' . ($fallbackVis > 0 ? '&fallback_focus_id=' . $fallbackVis : '') : '');
$estAtualInt = (int) ($result->estoque ?? 0);
$estMinInt = (int) ($result->estoqueMinimo ?? 0);
$estCriticoPv = ($controlaEstoque && $estAtualInt <= $estMinInt);
$podeRelProduto = $this->permission->checkPermission($this->session->userdata('permissao'), 'rProduto');
?>
<style>
    .table-historico-compact th,
    .table-historico-compact td {
        padding: 4px 8px !important;
        line-height: 1.25 !important;
        font-size: 12.5px;
        white-space: nowrap !important;
        vertical-align: middle !important;
    }
    .table-historico-compact th.col-nome,
    .table-historico-compact td.col-nome {
        text-align: left !important;
    }
    .hist-var-badge {
        display: inline-block;
        margin-left: 6px;
        padding: 1px 6px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 600;
        background: rgba(14, 165, 233, 0.14);
        color: #0284c7;
        border: 1px solid rgba(14, 165, 233, 0.3);
        vertical-align: middle;
    }
    .table-var-detalhe {
        margin: 0 !important;
        width: 100%;
        font-size: 12.5px;
    }
    .table-var-detalhe th,
    .table-var-detalhe td {
        padding: 4px 8px !important;
        line-height: 1.3 !important;
    }
    .btn-cancelar-item-hist {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 2px 8px;
        border-radius: 4px;
        border: 1px solid #fca5a5;
        background: #fef2f2;
        color: #dc2626 !important;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.3;
        cursor: pointer;
        transition: all 0.15s;
        white-space: nowrap;
    }
    .btn-cancelar-item-hist:hover {
        background: #dc2626;
        color: #ffffff !important;
        border-color: #dc2626;
    }
    html.hist-cancel-modal-open,
    body.hist-cancel-modal-open {
        height: auto !important;
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }
    #hist-cancel-overlay,
    #hist-ajuste-overlay {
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
    #hist-cancel-overlay.open,
    #hist-ajuste-overlay.open {
        display: flex;
    }
    .hist-cancel-dialog {
        --hcd-bg: #ffffff;
        --hcd-soft: #f8fafc;
        --hcd-border: #e2e8f0;
        --hcd-border-strong: #cbd5e1;
        --hcd-text: #0f172a;
        --hcd-muted: #64748b;
        --hcd-header-bg: #1e293b;
        --hcd-accent: #2563eb;
        --hcd-accent-bg: #eff6ff;
        --hcd-preview-bg: #f1f5f9;
        --hcd-preview-text: #1e293b;
        --hcd-input-bg: #ffffff;
        width: min(560px, calc(100vw - 20px));
        max-width: calc(100vw - 20px);
        max-height: calc(100dvh - 24px);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        background: var(--hcd-bg);
        color: var(--hcd-text);
        border-radius: 12px;
        box-shadow: 0 24px 52px rgba(15, 23, 42, 0.36);
        border: 1px solid var(--hcd-border-strong);
        box-sizing: border-box;
    }
    html.mapos-theme-dark .hist-cancel-dialog,
    body.dark .hist-cancel-dialog,
    body.puredark .hist-cancel-dialog,
    body.darkviolet .hist-cancel-dialog,
    body.darkorange .hist-cancel-dialog {
        --hcd-bg: #1e2230;
        --hcd-soft: #262b3d;
        --hcd-border: #333a4f;
        --hcd-border-strong: #434c66;
        --hcd-text: #f1f5f9;
        --hcd-muted: #94a3b8;
        --hcd-header-bg: #0f172a;
        --hcd-accent: #38bdf8;
        --hcd-accent-bg: rgba(56, 189, 248, 0.14);
        --hcd-preview-bg: #171b27;
        --hcd-preview-text: #e2e8f0;
        --hcd-input-bg: #151924;
    }
    .hist-cancel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 16px;
        background: var(--hcd-header-bg);
        color: #ffffff;
        font-weight: 700;
        font-size: 14px;
        flex-shrink: 0;
    }
    .hist-cancel-header > span {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        min-width: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .hist-cancel-header button {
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
    .hist-cancel-header button:hover {
        background: rgba(255, 255, 255, 0.22);
    }
    .hist-cancel-body {
        padding: 14px 16px;
        font-size: 12.5px;
        overflow-y: auto;
        overscroll-behavior: contain;
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .hist-cancel-box {
        background: var(--hcd-soft);
        border: 1px solid var(--hcd-border);
        border-radius: 8px;
        padding: 9px 11px;
        line-height: 1.45;
        word-break: break-word;
        color: var(--hcd-text);
    }
    .hist-resumo-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        font-size: 12px;
        margin-bottom: 4px;
    }
    .hist-resumo-prod {
        font-size: 12.5px;
        font-weight: 600;
        color: var(--hcd-text);
    }
    .hist-resumo-meta {
        font-size: 11.5px;
        color: var(--hcd-muted);
        margin-top: 2px;
    }
    .hist-cancel-preview {
        background: var(--hcd-preview-bg);
        border: 1px solid var(--hcd-border);
        border-left: 3px solid var(--hcd-accent);
        border-radius: 8px;
        padding: 9px 11px;
        font-size: 11.8px;
        color: var(--hcd-preview-text);
        line-height: 1.5;
        display: flex;
        flex-direction: column;
        gap: 3px;
    }
    .hist-cancel-preview i {
        color: var(--hcd-accent);
        margin-right: 3px;
    }
    .hist-section-label {
        font-weight: 600;
        color: var(--hcd-text) !important;
        display: block;
        font-size: 12px;
        margin: 0 0 6px 0 !important;
        position: static !important;
        top: auto !important;
    }
    .hist-seg-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
    }
    .hist-seg-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px;
    }
    .hist-seg-opt {
        display: flex !important;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        padding: 9px 6px;
        border: 1px solid var(--hcd-border-strong);
        border-radius: 8px;
        cursor: pointer;
        background: var(--hcd-input-bg);
        color: var(--hcd-text) !important;
        text-align: center;
        margin: 0 !important;
        position: static !important;
        top: auto !important;
        box-sizing: border-box;
        transition: border-color 0.15s, background 0.15s;
    }
    .hist-seg-opt input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
        width: 0;
        height: 0;
    }
    .hist-seg-opt i {
        font-size: 17px;
        line-height: 1;
        color: var(--hcd-muted);
    }
    .hist-seg-opt strong {
        font-size: 12px;
        font-weight: 600;
        line-height: 1.2;
    }
    .hist-seg-opt small {
        font-size: 10.5px;
        font-weight: 400;
        color: var(--hcd-muted);
        line-height: 1.15;
    }
    .hist-seg-opt.is-selected {
        border-color: var(--hcd-accent);
        background: var(--hcd-accent-bg);
    }
    .hist-seg-opt.is-selected i,
    .hist-seg-opt.is-selected strong {
        color: var(--hcd-accent);
    }
    .hist-seg-opt.is-disabled-action {
        opacity: 0.42;
        filter: grayscale(65%);
        cursor: not-allowed !important;
        pointer-events: auto !important;
    }
    .hist-seg-compact {
        flex-direction: row;
        gap: 6px;
        padding: 8px 10px;
    }
    .hist-panel-soft {
        background: var(--hcd-soft);
        border: 1px solid var(--hcd-border);
        border-radius: 8px;
        padding: 10px 12px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .hist-switch-row {
        display: flex !important;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        cursor: pointer;
        margin: 0 !important;
        position: static !important;
        top: auto !important;
        color: var(--hcd-text) !important;
    }
    .hist-switch-meta {
        display: flex;
        flex-direction: column;
        gap: 1px;
        min-width: 0;
    }
    .hist-switch-meta strong {
        font-size: 12px;
        font-weight: 600;
        color: var(--hcd-text);
    }
    .hist-switch-meta small {
        font-size: 11px;
        color: var(--hcd-muted);
        font-weight: 400;
    }
    .hist-switch-ctrl {
        position: relative;
        width: 38px;
        height: 22px;
        flex: 0 0 38px;
        display: inline-block;
    }
    .hist-switch-ctrl input {
        opacity: 0;
        width: 0;
        height: 0;
        position: absolute;
    }
    .hist-switch-track {
        position: absolute;
        inset: 0;
        background: var(--hcd-border-strong);
        border-radius: 999px;
        transition: background 0.18s ease;
    }
    .hist-switch-track::after {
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
    .hist-switch-ctrl input:checked + .hist-switch-track {
        background: var(--hcd-accent);
    }
    .hist-switch-ctrl input:checked + .hist-switch-track::after {
        transform: translateX(16px);
    }
    .hist-cost-pill {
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
    html.mapos-theme-dark .hist-cost-pill,
    body.dark .hist-cost-pill {
        background: rgba(251, 191, 36, 0.18);
        color: #fcd34d;
    }
    .hist-troca-search-wrap {
        position: relative;
    }
    .hist-troca-dropdown {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        max-height: 210px;
        overflow-y: auto;
        background: var(--hcd-bg);
        border: 1px solid var(--hcd-border-strong);
        border-radius: 8px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.22);
        z-index: 25;
        display: none;
    }
    .hist-troca-dropdown.open {
        display: block;
    }
    .hist-troca-opt {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 10px;
        border-bottom: 1px solid var(--hcd-border);
        cursor: pointer;
        color: var(--hcd-text);
        font-size: 12px;
    }
    .hist-troca-opt:last-child {
        border-bottom: none;
    }
    .hist-troca-opt:hover {
        background: var(--hcd-accent-bg);
    }
    .hist-troca-opt-main {
        min-width: 0;
        font-weight: 600;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .hist-troca-opt-meta {
        flex: 0 0 auto;
        font-size: 11px;
        color: var(--hcd-muted);
        white-space: nowrap;
    }
    .hist-troca-selected {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 10px;
        border: 1px solid var(--hcd-accent);
        background: var(--hcd-accent-bg);
        border-radius: 8px;
    }
    .hist-troca-selected button {
        background: transparent;
        border: none;
        color: var(--hcd-muted);
        font-size: 18px;
        cursor: pointer;
        line-height: 1;
        padding: 0 4px;
    }
    .hist-troca-fields {
        display: grid;
        grid-template-columns: minmax(90px, 0.7fr) minmax(130px, 1fr);
        gap: 8px;
        align-items: start;
    }
    .hist-troca-fields input,
    .hist-dif-extra select,
    .hist-dif-extra input {
        width: 100% !important;
        height: 34px !important;
        box-sizing: border-box !important;
        margin: 0 !important;
        padding: 0 10px !important;
        border-radius: 6px !important;
        border: 1px solid var(--hcd-border-strong) !important;
        background: var(--hcd-input-bg) !important;
        color: var(--hcd-text) !important;
        font-size: 12.5px !important;
    }
    .hist-dif-extra input[type="date"] {
        max-width: min(190px, 100%) !important;
    }
    .hist-dif-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        padding: 8px 10px;
        border-radius: 8px;
        background: var(--hcd-input-bg);
        border: 1px solid var(--hcd-border);
        font-size: 12px;
        color: var(--hcd-text);
    }
    .hist-dif-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
    }
    .hist-dif-badge.is-credit {
        background: rgba(22, 163, 74, 0.14);
        color: #15803d;
    }
    .hist-dif-badge.is-debit {
        background: rgba(234, 88, 12, 0.14);
        color: #c2410c;
    }
    .hist-dif-badge.is-even {
        background: rgba(100, 116, 139, 0.16);
        color: var(--hcd-muted);
    }
    html.mapos-theme-dark .hist-dif-badge.is-credit,
    body.dark .hist-dif-badge.is-credit {
        color: #86efac;
    }
    html.mapos-theme-dark .hist-dif-badge.is-debit,
    body.dark .hist-dif-badge.is-debit {
        color: #fdba74;
    }
    .hist-radio-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-top: 4px;
    }
    .hist-radio-opt {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        padding: 7px 10px;
        border: 1px solid var(--hcd-border-strong);
        border-radius: 7px;
        cursor: pointer;
        font-weight: 600;
        font-size: 12px;
        color: var(--hcd-text) !important;
        background: var(--hcd-input-bg);
        margin: 0 !important;
        position: static !important;
        top: auto !important;
        transition: border-color 0.15s, background 0.15s;
    }
    .hist-radio-opt.is-selected {
        border-color: var(--hcd-accent);
        background: var(--hcd-accent-bg);
    }
    .hist-radio-opt.is-disabled-action {
        opacity: 0.45;
        filter: grayscale(65%);
        cursor: not-allowed !important;
        pointer-events: auto !important;
        background: var(--hcd-soft);
    }
    .hist-radio-opt input {
        margin: 2px 0 0 0 !important;
        flex-shrink: 0;
    }
    .hist-radio-opt-text {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }
    .hist-radio-opt-sub {
        font-weight: 400;
        font-size: 11px;
        color: var(--hcd-muted);
    }
    .hist-debitos-box {
        margin-top: 8px;
        padding: 8px 10px;
        border: 1px solid rgba(234, 88, 12, 0.35);
        background: rgba(234, 88, 12, 0.06);
        border-radius: 7px;
    }
    .hist-debitos-list {
        max-height: 120px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 5px;
        margin-top: 6px;
    }
    .hist-debito-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 5px 8px;
        border: 1px solid var(--hcd-border);
        background: var(--hcd-input-bg);
        border-radius: 5px;
        font-size: 11.5px;
        cursor: pointer;
        color: var(--hcd-text);
        margin: 0 !important;
        position: static !important;
        top: auto !important;
    }
    .hist-debito-row-left {
        display: flex;
        align-items: center;
        gap: 6px;
        min-width: 0;
        color: var(--hcd-text);
        font-weight: 600;
    }
    .hist-debito-row-left input {
        margin: 0 !important;
        flex-shrink: 0;
    }
    .hist-debito-desc {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .hist-sobra-row {
        margin-top: 8px;
        padding-top: 7px;
        border-top: 1px dashed rgba(234, 88, 12, 0.35);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 11.5px;
        color: var(--hcd-text);
    }
    .hist-sobra-row select {
        height: 30px !important;
        font-size: 11.5px !important;
        padding: 2px 8px !important;
        margin: 0 !important;
        width: auto !important;
        max-width: 100%;
        background: var(--hcd-input-bg) !important;
        color: var(--hcd-text) !important;
        border: 1px solid var(--hcd-border-strong) !important;
    }
    #histCancelObs,
    #histCancelFornecedor,
    #histAjusteFornecedor,
    #histTrocaBuscaInput,
    #histAjusteQtd,
    #histAjusteMotivo,
    #histAjusteVariacao {
        width: 100% !important;
        box-sizing: border-box !important;
        height: 34px !important;
        margin: 0 !important;
        padding: 0 10px !important;
        font-size: 12.5px !important;
        border-radius: 6px !important;
        border: 1px solid var(--hcd-border-strong) !important;
        background: var(--hcd-input-bg) !important;
        color: var(--hcd-text) !important;
    }
    .hist-qtd-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        margin-top: 4px;
    }
    .hist-qtd-row input {
        width: 58px !important;
        height: 28px !important;
        text-align: center;
        font-weight: 700;
        margin: 0 !important;
        padding: 2px 4px !important;
        background: var(--hcd-input-bg) !important;
        color: var(--hcd-text) !important;
        border: 1px solid var(--hcd-border-strong) !important;
    }
    .hist-cancel-footer {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        padding: 10px 16px;
        background: var(--hcd-soft);
        border-top: 1px solid var(--hcd-border);
        flex-shrink: 0;
    }
    .hist-cancel-footer .button.btn {
        flex: 1 1 0;
        min-width: 0 !important;
        max-width: none !important;
        margin: 0 !important;
        height: 36px;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        padding: 0 !important;
        overflow: hidden !important;
    }
    .hist-cancel-footer .button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100% !important;
        min-width: 34px !important;
        padding: 0 8px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .hist-cancel-footer .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        height: 100% !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 12.5px !important;
        padding: 0 10px !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .hist-feedback-banner {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 14px;
        border-radius: 8px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
        font-size: 12.5px;
        line-height: 1.45;
    }
    html.mapos-theme-dark .hist-feedback-banner,
    body.dark .hist-feedback-banner {
        background: rgba(16, 185, 129, 0.14);
        border-color: rgba(16, 185, 129, 0.35);
        color: #a7f3d0;
    }
    .hist-feedback-banner a {
        color: inherit;
        font-weight: 700;
        text-decoration: underline;
    }
    .hist-feedback-close {
        background: transparent;
        border: none;
        color: inherit;
        font-size: 18px;
        line-height: 1;
        cursor: pointer;
        padding: 0 2px;
        opacity: 0.7;
    }
    .hist-feedback-close:hover {
        opacity: 1;
    }
    @media (max-width: 480px) {
        .hist-seg-3 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 4px;
        }
        .hist-seg-opt {
            padding: 8px 4px;
        }
        .hist-seg-opt small {
            font-size: 9.8px;
        }
        .hist-troca-fields {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    .swal2-container {
        z-index: 100200 !important;
    }
    .hist-header-summary {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
        min-width: 0;
        max-width: 100%;
        box-sizing: border-box;
    }
    .hist-stock-card {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 6px 12px;
        border-radius: 10px;
        border: 1px solid rgba(37, 99, 235, 0.28);
        background: rgba(37, 99, 235, 0.08);
        min-width: 0;
        max-width: 100%;
        box-sizing: border-box;
    }
    .hist-stock-card.hist-stock-always {
        border-color: rgba(14, 165, 233, 0.30);
        background: rgba(14, 165, 233, 0.08);
    }
    .hist-stock-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: rgba(37, 99, 235, 0.14);
        color: #2563eb;
        font-size: 16px;
        flex: 0 0 auto;
    }
    .hist-stock-card.hist-stock-always .hist-stock-icon {
        background: rgba(14, 165, 233, 0.14);
        color: #0284c7;
    }
    .hist-stock-info {
        display: flex;
        align-items: baseline;
        gap: 8px;
        min-width: 0;
    }
    .hist-stock-label {
        font-size: 12px;
        font-weight: 600;
        opacity: 0.78;
        white-space: nowrap;
    }
    .hist-stock-value {
        font-size: 15px;
        font-weight: 800;
        color: #2563eb;
        white-space: nowrap;
    }
    .hist-stock-card.hist-stock-always .hist-stock-value {
        color: #0284c7;
        font-size: 13px;
    }
    .hist-pills-wrap {
        padding-bottom: 10px;
        margin-bottom: 10px;
        border-bottom: 1px solid rgba(148, 163, 184, 0.28);
        min-width: 0;
        max-width: 100%;
        box-sizing: border-box;
    }
    .hist-subtabs {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 6px;
        padding: 2px 0;
        width: 100%;
        min-width: 0;
        max-width: 100%;
        box-sizing: border-box;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        -ms-overflow-style: none;
        cursor: grab;
        user-select: none;
        -webkit-user-select: none;
        touch-action: pan-x;
    }
    .hist-subtabs::-webkit-scrollbar {
        display: none;
        width: 0;
        height: 0;
    }
    .hist-subtabs.is-dragging,
    .hist-subtabs.is-dragging .hist-subtab-btn {
        cursor: grabbing;
    }
    .btn-hist-ajuste-estoque {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 6px;
        border: 1px solid #16a34a;
        background: #16a34a;
        color: #ffffff !important;
        font-size: 12.5px;
        font-weight: 700;
        line-height: 1.3;
        cursor: pointer;
        white-space: nowrap;
        transition: background 0.15s ease, border-color 0.15s ease;
    }
    .btn-hist-ajuste-estoque:hover:not(.is-disabled-action) {
        background: #15803d;
        border-color: #15803d;
    }
    .btn-hist-ajuste-estoque.is-disabled-action {
        opacity: 0.42;
        filter: grayscale(65%);
        cursor: not-allowed !important;
        pointer-events: auto !important;
    }
    .hist-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        margin-bottom: 10px;
    }
    .hist-filter-input,
    .hist-filter-select,
    .hist-filter-date {
        height: 32px !important;
        padding: 4px 10px !important;
        margin: 0 !important;
        border-radius: 6px !important;
        border: 1px solid rgba(148, 163, 184, 0.48) !important;
        background: rgba(148, 163, 184, 0.08) !important;
        color: inherit !important;
        font-size: 12.5px !important;
        box-sizing: border-box !important;
    }
    .hist-filter-input {
        flex: 1 1 220px;
        min-width: 0;
    }
    .hist-filter-select {
        flex: 0 1 185px;
        min-width: 145px;
    }
    .hist-filter-custom-wrap {
        display: none;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .hist-filter-date {
        width: 138px !important;
        min-width: 0;
    }
    .hist-filter-clear {
        display: none;
        align-items: center;
        gap: 4px;
        height: 32px;
        padding: 0 10px;
        border-radius: 6px;
        border: 1px solid rgba(148, 163, 184, 0.48);
        background: rgba(148, 163, 184, 0.12);
        color: inherit;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
    }
    .hist-filter-clear:hover {
        border-color: #2D335B;
    }
    .hist-ajuste-field {
        margin-bottom: 10px;
    }
    .hist-ajuste-field select,
    .hist-ajuste-field input[type="number"],
    .hist-ajuste-field input[type="text"] {
        width: 100%;
        box-sizing: border-box;
        height: 34px;
        margin: 0;
        padding: 5px 10px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        font-size: 13px;
    }
    .hist-ajuste-op-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .hist-ajuste-op-grid .hist-radio-opt {
        margin: 0;
        min-width: 0;
    }
    .hist-yesno-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        margin-top: 4px;
    }
    .hist-yesno-grid .hist-radio-opt {
        margin: 0;
        min-width: 0;
        align-items: center;
    }
    .hist-devpc-box {
        margin-bottom: 0;
        padding: 9px 11px;
        border-radius: 8px;
        border: 1px solid var(--hcd-border);
        background: var(--hcd-soft);
    }
    .hist-ajuste-preview {
        background: var(--hcd-soft);
        border: 1px solid var(--hcd-border-strong);
        border-radius: 8px;
        padding: 9px 11px;
        font-size: 12.5px;
        color: var(--hcd-text);
        margin-bottom: 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
    }
    .hist-delta-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        height: 22px;
        padding: 0 9px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        line-height: 1;
        color: #ffffff;
        white-space: nowrap;
    }
    .hist-delta-in {
        background-color: #16a34a;
    }
    .hist-delta-out {
        background-color: #dc2626;
    }
    .hist-desktop-view {
        display: block;
    }
    .hist-mobile-cards {
        display: none;
        flex-direction: column;
        gap: 8px;
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
    }
    .hist-mobile-card {
        border: 1px solid rgba(148, 163, 184, 0.32);
        background: rgba(148, 163, 184, 0.05);
        border-radius: 10px;
        padding: 10px 12px;
        display: flex;
        flex-direction: column;
        gap: 7px;
        min-width: 0;
        max-width: 100%;
        box-sizing: border-box;
    }
    .hist-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        min-width: 0;
    }
    .hist-card-top-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        min-width: 0;
    }
    .hist-card-date {
        font-size: 12px;
        font-weight: 600;
        opacity: 0.85;
        white-space: nowrap;
    }
    .hist-card-docsub {
        font-size: 11px;
        opacity: 0.72;
        white-space: nowrap;
    }
    .hist-card-details {
        font-size: 12.5px;
        line-height: 1.45;
        min-width: 0;
        word-break: break-word;
        overflow-wrap: anywhere;
    }
    .hist-card-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        padding-top: 6px;
        border-top: 1px dashed rgba(148, 163, 184, 0.30);
    }
    .hist-prod-footer {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 10px;
    }
    .hist-prod-footer .button.btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        margin: 0 !important;
        box-sizing: border-box;
    }
    .hist-prod-footer .button.btn .button__icon {
        flex: 0 0 auto !important;
    }
    .hist-prod-footer .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    @media (max-width: 680px) {
        .hist-header-summary {
            flex-direction: column;
            align-items: stretch;
            gap: 8px;
        }
        .hist-stock-card {
            width: 100%;
            justify-content: flex-start;
        }
        .hist-subtabs {
            width: 100%;
        }
        .btn-hist-ajuste-estoque {
            width: 100%;
            justify-content: center;
        }
        .hist-filter-input,
        .hist-filter-select,
        .hist-filter-custom-wrap,
        .hist-filter-date {
            flex: 1 1 100%;
            width: 100% !important;
            max-width: 100%;
        }
        .hist-ajuste-op-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .hist-desktop-view {
            display: none !important;
        }
        .hist-mobile-cards {
            display: flex !important;
        }
        .hist-prod-footer .button.btn {
            flex: 1 1 130px;
            min-width: 0 !important;
            max-width: 100%;
        }
    }
    @media (max-width: 520px) {
        .hist-prod-footer {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(0, 1fr));
            gap: 8px;
        }
        .hist-prod-footer .button.btn {
            width: 100% !important;
            min-width: 0 !important;
        }
    }
    .hist-subtab-btn {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 12px;
        border-radius: 999px;
        border: 1px solid rgba(148, 163, 184, 0.35);
        background: rgba(148, 163, 184, 0.10);
        color: inherit;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
        line-height: 1.3;
    }
    .hist-subtab-btn:hover {
        border-color: #64748b;
    }
    .hist-subtab-btn.active {
        background: #2D335B;
        border-color: #2D335B;
        color: #ffffff;
    }
    .hist-subtab-btn[data-origem-filter="venda"] i { color: #2563eb; }
    .hist-subtab-btn[data-origem-filter="os"] i { color: #7c3aed; }
    .hist-subtab-btn[data-origem-filter="ajuste"] i { color: #d97706; }
    .hist-subtab-btn[data-origem-filter="cadastro"] i { color: #059669; }
    .hist-subtab-btn[data-origem-filter="venda"].active i { color: #93c5fd; }
    .hist-subtab-btn[data-origem-filter="os"].active i { color: #c4b5fd; }
    .hist-subtab-btn[data-origem-filter="ajuste"].active i { color: #fcd34d; }
    .hist-subtab-btn[data-origem-filter="cadastro"].active i { color: #6ee7b7; }
    .hist-subtab-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 18px;
        height: 17px;
        padding: 0 6px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: rgba(148, 163, 184, 0.25);
    }
    .hist-subtab-btn.active .hist-subtab-count {
        background: rgba(255, 255, 255, 0.24);
        color: #ffffff;
    }
    .hist-origem-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.3;
        white-space: nowrap;
    }
    .hist-origem-venda {
        background: rgba(37, 99, 235, 0.14);
        color: #2563eb;
        border: 1px solid rgba(37, 99, 235, 0.30);
    }
    .hist-origem-os {
        background: rgba(124, 58, 237, 0.14);
        color: #7c3aed;
        border: 1px solid rgba(124, 58, 237, 0.30);
    }
    .hist-origem-ajuste {
        background: rgba(217, 119, 6, 0.14);
        color: #b45309;
        border: 1px solid rgba(217, 119, 6, 0.30);
    }
    .hist-origem-cadastro {
        background: rgba(5, 150, 105, 0.14);
        color: #047857;
        border: 1px solid rgba(5, 150, 105, 0.30);
    }
    .hist-mov-meta {
        font-size: 11.5px;
        opacity: 0.78;
        margin-left: 4px;
    }
    .hist-data-sub {
        display: block;
        font-size: 10.5px;
        opacity: 0.72;
        margin-top: 1px;
    }
    .hist-detalhes-meta {
        font-size: 11.5px;
        opacity: 0.78;
    }

    /* Visualização ERP Moderna — Produtos */
    .pv-root,
    .pv-root * {
        box-sizing: border-box;
    }
    .pv-root {
        --pv-surface: #ffffff;
        --pv-soft: #f8fafc;
        --pv-border: #e2e8f0;
        --pv-text: #1e293b;
        --pv-muted: #64748b;
        --pv-accent: #0284c7;
        --pv-accent-soft: rgba(2, 132, 199, 0.12);
        --pv-pos: #15803d;
        --pv-pos-soft: rgba(21, 128, 61, 0.13);
        --pv-neg: #b91c1c;
        --pv-neg-soft: rgba(185, 28, 28, 0.13);
        --pv-warn: #b45309;
        --pv-warn-soft: rgba(180, 83, 9, 0.14);
        display: flex;
        flex-direction: column;
        gap: 12px;
        min-width: 0;
        max-width: 100%;
        padding-bottom: 18px;
        color: var(--pv-text);
    }
    .pv-root.is-dark,
    html.mapos-theme-dark .pv-root,
    body.dark .pv-root,
    body.puredark .pv-root,
    body.darkviolet .pv-root,
    body.darkorange .pv-root {
        --pv-surface: #1e2433;
        --pv-soft: #151a27;
        --pv-border: #334155;
        --pv-text: #f1f5f9;
        --pv-muted: #cbd5e1;
        --pv-accent: #38bdf8;
        --pv-accent-soft: rgba(56, 189, 248, 0.18);
        --pv-pos: #4ade80;
        --pv-pos-soft: rgba(74, 222, 128, 0.16);
        --pv-neg: #f87171;
        --pv-neg-soft: rgba(248, 113, 113, 0.16);
        --pv-warn: #fbbf24;
        --pv-warn-soft: rgba(251, 191, 36, 0.16);
    }
    .pv-hero {
        background: var(--pv-surface);
        border: 1px solid var(--pv-border);
        border-radius: 14px;
        padding: 16px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }
    .pv-hero-main {
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
        flex: 1 1 280px;
    }
    .pv-thumb {
        width: 72px;
        height: 72px;
        border-radius: 14px;
        background: var(--pv-soft);
        border: 1px solid var(--pv-border);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex: 0 0 72px;
        color: var(--pv-muted);
        font-size: 30px;
    }
    .pv-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .pv-identity {
        min-width: 0;
        flex: 1 1 auto;
    }
    .pv-title {
        margin: 0 0 6px 0 !important;
        padding: 0 !important;
        float: none !important;
        font-size: 19px;
        font-weight: 800;
        line-height: 1.25;
        color: var(--pv-text);
        word-break: break-word;
    }
    .pv-pills {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .pv-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        height: 22px;
        padding: 0 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: var(--pv-soft);
        border: 1px solid var(--pv-border);
        color: var(--pv-muted);
        white-space: nowrap;
        line-height: 1;
    }
    .pv-pill.is-pos { background: var(--pv-pos-soft); border-color: transparent; color: var(--pv-pos); }
    .pv-pill.is-neg { background: var(--pv-neg-soft); border-color: transparent; color: var(--pv-neg); }
    .pv-pill.is-accent { background: var(--pv-accent-soft); border-color: transparent; color: var(--pv-accent); }
    .pv-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .pv-actions .button.btn {
        margin: 0 !important;
        top: 0 !important;
        height: 36px;
        min-height: 36px;
        min-width: 112px;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
    }
    .pv-actions .button.btn .button__icon { flex: 0 0 auto !important; }
    .pv-actions .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .pv-tabs {
        display: flex !important;
        flex-wrap: nowrap !important;
        overflow-x: auto !important;
        gap: 8px;
        margin: 0 !important;
        padding: 2px 0 !important;
        border: none !important;
        background: transparent !important;
        scrollbar-width: none;
        -webkit-overflow-scrolling: touch;
    }
    .pv-tabs::before,
    .pv-tabs::after {
        display: none !important;
        content: none !important;
    }
    .pv-tabs::-webkit-scrollbar { display: none; }
    .pv-tabs > li {
        float: none !important;
        flex: 0 0 auto !important;
        margin: 0 !important;
    }
    .pv-tabs > li > a {
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px;
        height: 34px;
        padding: 0 14px !important;
        margin: 0 !important;
        border-radius: 999px !important;
        border: 1px solid var(--pv-border) !important;
        background: var(--pv-surface) !important;
        color: var(--pv-text) !important;
        font-size: 12.5px;
        font-weight: 700;
        white-space: nowrap;
        text-decoration: none !important;
        text-shadow: none !important;
        line-height: 1 !important;
        transition: border-color 0.15s ease, color 0.15s ease, background-color 0.15s ease;
    }
    .pv-tabs > li > a:hover,
    .pv-tabs > li > a:focus {
        border-color: var(--pv-accent) !important;
        color: var(--pv-accent) !important;
        background: var(--pv-surface) !important;
    }
    .pv-tabs > li > a .hist-subtab-count {
        background: var(--pv-soft);
        color: var(--pv-text);
    }
    .pv-tabs > li.active > a,
    .pv-tabs > li.active > a:hover,
    .pv-tabs > li.active > a:focus {
        background: #0284c7 !important;
        border-color: #0284c7 !important;
        color: #ffffff !important;
        box-shadow: 0 3px 10px rgba(2, 132, 199, 0.28) !important;
    }
    .pv-tabs > li.active > a .hist-subtab-count {
        background: rgba(255, 255, 255, 0.24);
        color: #ffffff;
    }
    .pv-tab-content {
        background: transparent !important;
        border: none !important;
        padding: 0 !important;
        margin: 0 !important;
        overflow: visible !important;
    }
    .pv-kpis {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 12px;
    }
    .pv-kpi {
        background: var(--pv-surface);
        border: 1px solid var(--pv-border);
        border-radius: 12px;
        padding: 13px 15px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
        text-decoration: none !important;
        color: var(--pv-text) !important;
    }
    .pv-kpi.is-link:hover {
        border-color: var(--pv-accent);
    }
    .pv-kpi-lbl {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.35px;
        color: var(--pv-muted);
    }
    .pv-kpi-val {
        font-size: 20px;
        font-weight: 800;
        line-height: 1.2;
        color: var(--pv-text);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        word-break: break-word;
    }
    .pv-kpi-val.is-accent { color: var(--pv-accent); }
    .pv-kpi-val.is-pos { color: var(--pv-pos); }
    .pv-kpi-val.is-neg { color: var(--pv-neg); }
    .pv-kpi-sub {
        font-size: 11.5px;
        color: var(--pv-muted);
    }
    .pv-inf-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 24px;
        min-width: 34px;
        padding: 0 8px;
        border-radius: 999px;
        background: var(--pv-accent-soft);
        color: var(--pv-accent);
        font-size: 17px;
        font-weight: 800;
        line-height: 1;
    }
    .pv-details-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .pv-card {
        background: var(--pv-surface);
        border: 1px solid var(--pv-border);
        border-radius: 12px;
        padding: 15px 16px;
        min-width: 0;
    }
    .pv-card.is-full {
        grid-column: 1 / -1;
    }
    .pv-card-title {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 13.5px;
        font-weight: 800;
        color: var(--pv-text);
        margin: 0 0 12px 0;
    }
    .pv-card-title i {
        color: var(--pv-accent);
        font-size: 17px;
    }
    .pv-specs {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px 14px;
    }
    .pv-spec-item {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
        padding: 8px 10px;
        border-radius: 9px;
        background: var(--pv-soft);
        border: 1px solid var(--pv-border);
    }
    .pv-spec-lbl {
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: var(--pv-muted);
    }
    .pv-spec-val {
        font-size: 13px;
        font-weight: 700;
        color: var(--pv-text);
        word-break: break-word;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .pv-copy-btn {
        border: 1px solid var(--pv-border);
        background: var(--pv-surface);
        color: var(--pv-accent);
        border-radius: 6px;
        width: 24px;
        height: 24px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 13px;
        flex: 0 0 auto;
    }
    .pv-copy-btn:hover {
        background: var(--pv-accent);
        border-color: var(--pv-accent);
        color: #ffffff;
    }
    .pv-desc-text {
        margin: 0;
        font-size: 13px;
        line-height: 1.55;
        color: var(--pv-text);
        white-space: pre-wrap;
        word-break: break-word;
    }
    .pv-gallery {
        display: flex;
        flex-wrap: nowrap;
        overflow-x: auto;
        gap: 10px;
        padding-bottom: 4px;
    }
    .pv-gallery-item {
        flex: 0 0 88px;
        width: 88px;
        height: 88px;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid var(--pv-border);
        background: var(--pv-soft);
        display: block;
    }
    .pv-gallery-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .pv-var-table-wrap {
        width: 100%;
        overflow-x: auto;
        border: 1px solid var(--pv-border);
        border-radius: 10px;
    }
    .pv-var-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        font-size: 13px;
        color: var(--pv-text);
    }
    .pv-var-table th {
        background: var(--pv-soft);
        color: var(--pv-muted);
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        padding: 9px 12px;
        border-bottom: 1px solid var(--pv-border);
        text-align: left;
        white-space: nowrap;
    }
    .pv-var-table td {
        padding: 9px 12px;
        border-bottom: 1px solid var(--pv-border);
        white-space: nowrap;
        vertical-align: middle;
    }
    .pv-var-table tbody tr:last-child td { border-bottom: none; }
    .pv-var-table .tr { text-align: right; }
    .pv-var-table .tc { text-align: center; }
    .pv-var-mobile { display: none; }
    .pv-hist-card {
        background: var(--pv-surface);
        border: 1px solid var(--pv-border);
        border-radius: 12px;
        padding: 14px 16px;
    }
    .pv-root.is-dark .hist-filter-input,
    .pv-root.is-dark .hist-filter-select,
    .pv-root.is-dark .hist-filter-date,
    html.mapos-theme-dark .pv-root .hist-filter-input,
    html.mapos-theme-dark .pv-root .hist-filter-select,
    html.mapos-theme-dark .pv-root .hist-filter-date,
    body.dark .pv-root .hist-filter-input,
    body.dark .pv-root .hist-filter-select,
    body.dark .pv-root .hist-filter-date {
        background: var(--pv-soft) !important;
        border-color: var(--pv-border) !important;
        color: var(--pv-text) !important;
    }
    @media (max-width: 960px) {
        .pv-details-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
    @media (max-width: 768px) {
        .pv-kpis {
            display: flex !important;
            flex-wrap: nowrap !important;
            overflow-x: auto !important;
            overflow-y: hidden !important;
            padding: 4px 18px 10px 2px !important;
            margin: -4px 0 6px 0 !important;
            -webkit-mask-image: linear-gradient(to right, #000 0, #000 calc(100% - 18px), rgba(0, 0, 0, 0.35) 100%);
            mask-image: linear-gradient(to right, #000 0, #000 calc(100% - 18px), rgba(0, 0, 0, 0.35) 100%);
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
            touch-action: pan-x pan-y;
        }
        .pv-kpis::-webkit-scrollbar { display: none; }
        .pv-kpis > .pv-kpi {
            flex: 0 0 185px !important;
            min-width: 185px !important;
        }
        .pv-var-desktop { display: none; }
        .pv-var-mobile {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 8px;
        }
        .pv-var-mcard {
            background: var(--pv-soft);
            border: 1px solid var(--pv-border);
            border-radius: 10px;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .pv-var-mcard-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-weight: 800;
            font-size: 13px;
        }
        .pv-var-mcard-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: var(--pv-muted);
        }
        .pv-var-mcard-row strong { color: var(--pv-text); }
    }
    @media (max-width: 520px) {
        .pv-hero { padding: 14px; }
        .pv-thumb { width: 58px; height: 58px; flex: 0 0 58px; font-size: 24px; }
        .pv-title { font-size: 16.5px; }
        .pv-actions {
            width: 100%;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(0, 1fr));
            gap: 8px;
        }
        .pv-actions .button.btn {
            width: 100% !important;
            min-width: 0 !important;
        }
        .pv-specs {
            grid-template-columns: minmax(0, 1fr);
        }
    }
</style>

<div class="pv-root<?= $isDarkProd ? ' is-dark' : '' ?>">
    <div class="pv-hero">
        <div class="pv-hero-main">
            <div class="pv-thumb">
                <?php if ($fotoPrincipal !== '') : ?>
                    <img src="<?= htmlspecialchars($fotoPrincipal, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($descProdLimpa, ENT_QUOTES, 'UTF-8') ?>" id="pvHeroImg" onerror="this.style.display='none';if(this.nextElementSibling){this.nextElementSibling.style.display='inline-flex';}" />
                    <span style="display:none;align-items:center;justify-content:center;"><i class="bx bx-package"></i></span>
                <?php else : ?>
                    <i class="bx bx-package"></i>
                <?php endif; ?>
            </div>
            <div class="pv-identity">
                <h4 class="pv-title"><?= htmlspecialchars($descProdLimpa ?: ('Produto #' . (int) $result->idProdutos), ENT_QUOTES, 'UTF-8') ?></h4>
                <div class="pv-pills">
                    <span class="pv-pill">#<?= (int) $result->idProdutos ?></span>
                    <span class="pv-pill <?= $statusAtivo === 1 ? 'is-pos' : 'is-neg' ?>"><?= $statusAtivo === 1 ? 'Ativo' : 'Desativado' ?></span>
                    <?php if ($catProdLimpa !== '') : ?>
                        <span class="pv-pill is-accent"><?= htmlspecialchars($catProdLimpa, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                    <?php if ($unidLimpa !== '') : ?>
                        <span class="pv-pill"><?= htmlspecialchars($unidLimpa, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="pv-actions">
            <?php if ($podeRelProduto) : ?>
                <a title="Raio-X de Vendas e Lucro" class="button btn btn-primary" href="<?= site_url('relatorios/produtos?produto_id=' . (int) $result->idProdutos . '&periodo=todos') ?>">
                    <span class="button__icon"><i class="bx bx-line-chart"></i></span>
                    <span class="button__text2">Raio-X</span>
                </a>
            <?php endif; ?>
            <?php if ($podeEditarProduto) : ?>
                <a title="Editar Produto" class="button btn btn-info" href="<?= $editarProdUrl ?>">
                    <span class="button__icon"><i class="bx bx-edit"></i></span>
                    <span class="button__text2">Editar</span>
                </a>
            <?php endif; ?>
            <a title="Voltar" class="button btn btn-warning" href="<?= $voltarProdUrl ?>">
                <span class="button__icon"><i class="bx bx-undo"></i></span>
                <span class="button__text2">Voltar</span>
            </a>
        </div>
    </div>

    <ul class="nav nav-tabs no-pill-tabs pv-tabs" role="tablist">
        <li class="<?= $abrirHistorico ? '' : 'active' ?>"><a data-toggle="tab" href="#tab1"><i class="bx bx-info-circle"></i> Visão Geral</a></li>
        <li class="<?= $abrirHistorico ? 'active' : '' ?>"><a data-toggle="tab" href="#tab2"><i class="bx bx-history"></i> Histórico do Estoque <span class="hist-subtab-count" id="histCountTab"><?= count($historicoUnificado) ?></span></a></li>
    </ul>

    <div class="tab-content pv-tab-content">
        <div id="tab1" class="tab-pane <?= $abrirHistorico ? '' : 'active' ?>">
            <div class="pv-kpis">
                <div class="pv-kpi">
                    <span class="pv-kpi-lbl">Preço de Venda</span>
                    <span class="pv-kpi-val is-accent">
                        <?php if ($temVariacoes && $minVarPv !== null && $maxVarPv !== null && $minVarPv != $maxVarPv) : ?>
                            R$ <?= number_format($minVarPv, 2, ',', '.') ?> – <?= number_format($maxVarPv, 2, ',', '.') ?>
                        <?php elseif ($temVariacoes && $minVarPv !== null) : ?>
                            R$ <?= number_format($minVarPv, 2, ',', '.') ?>
                        <?php else : ?>
                            R$ <?= number_format($pvProdNum, 2, ',', '.') ?>
                        <?php endif; ?>
                    </span>
                    <span class="pv-kpi-sub"><?= $temVariacoes ? (count($variacoesProduto) . ' marca(s) / variação') : 'Valor unitário' ?></span>
                </div>
                <div class="pv-kpi">
                    <span class="pv-kpi-lbl">Custo &amp; Margem</span>
                    <span class="pv-kpi-val">
                        <?= $temVariacoes ? 'Por marca' : ('R$ ' . number_format($pcProdNum, 2, ',', '.')) ?>
                    </span>
                    <span class="pv-kpi-sub"><?= $temVariacoes ? 'Veja a tabela abaixo' : ('Margem: ' . number_format($margemProdPct, 1, ',', '.') . '%') ?></span>
                </div>
                <div class="pv-kpi">
                    <span class="pv-kpi-lbl">Estoque Atual</span>
                    <span class="pv-kpi-val <?= $controlaEstoque ? ($estCriticoPv ? 'is-neg' : 'is-pos') : '' ?>">
                        <?php if ($controlaEstoque) : ?>
                            <span id="produto-estoque-val"><?= $estAtualInt ?></span>
                        <?php else : ?>
                            <span class="pv-inf-badge" title="Sempre em estoque">∞</span>
                        <?php endif; ?>
                    </span>
                    <span class="pv-kpi-sub">
                        <?php if ($controlaEstoque) : ?>
                            <?= $estCriticoPv ? ('Crítico · Mín: ' . $estMinInt) : ('Mínimo: ' . $estMinInt) ?>
                        <?php else : ?>
                            Sempre em estoque
                        <?php endif; ?>
                    </span>
                </div>
                <a href="#tab2" class="pv-kpi is-link" onclick="if(window.jQuery){$('a[href=\'#tab2\']').tab('show');return false;}">
                    <span class="pv-kpi-lbl">Movimentações</span>
                    <span class="pv-kpi-val"><?= (int) $cntPorOrigem['todos'] ?></span>
                    <span class="pv-kpi-sub"><?= (int) $cntPorOrigem['venda'] ?> vendas · <?= (int) $cntPorOrigem['os'] ?> O.S.</span>
                </a>
            </div>

            <div class="pv-details-grid">
                <div class="pv-card<?= empty($result->descricao_detalhada) ? ' is-full' : '' ?>">
                    <h6 class="pv-card-title"><i class="bx bx-spreadsheet"></i> Ficha Técnica</h6>
                    <div class="pv-specs">
                        <?php if ($codBarraLimpo !== '') : ?>
                            <div class="pv-spec-item">
                                <span class="pv-spec-lbl">Código de Barras</span>
                                <span class="pv-spec-val">
                                    <span><?= htmlspecialchars($codBarraLimpo, ENT_QUOTES, 'UTF-8') ?></span>
                                    <button type="button" class="pv-copy-btn" title="Copiar código" onclick="if(navigator.clipboard){navigator.clipboard.writeText(<?= json_encode($codBarraLimpo) ?>);if(window.showMaposToast){window.showMaposToast('Código copiado','success',1200);}}"><i class="bx bx-copy"></i></button>
                                </span>
                            </div>
                        <?php endif; ?>
                        <?php if ($catProdLimpa !== '') : ?>
                            <div class="pv-spec-item">
                                <span class="pv-spec-lbl">Categoria</span>
                                <span class="pv-spec-val"><?= htmlspecialchars($catProdLimpa, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="pv-spec-item">
                            <span class="pv-spec-lbl">Unidade</span>
                            <span class="pv-spec-val"><?= htmlspecialchars($unidLimpa ?: 'UN', ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="pv-spec-item">
                            <span class="pv-spec-lbl">Controle de Estoque</span>
                            <span class="pv-spec-val"><?= $controlaEstoque ? 'Estoque contado' : 'Sempre em estoque' ?></span>
                        </div>
                        <?php if ($controlaEstoque) : ?>
                            <div class="pv-spec-item">
                                <span class="pv-spec-lbl">Estoque Mínimo</span>
                                <span class="pv-spec-val"><?= $estMinInt ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="pv-spec-item">
                            <span class="pv-spec-lbl">Situação</span>
                            <span class="pv-spec-val"><?= $statusAtivo === 1 ? 'Ativo' : 'Desativado' ?></span>
                        </div>
                    </div>
                </div>

                <?php if (!empty($result->descricao_detalhada)) : ?>
                    <div class="pv-card">
                        <h6 class="pv-card-title"><i class="bx bx-align-left"></i> Descrição Detalhada</h6>
                        <p class="pv-desc-text"><?= htmlspecialchars((string) $result->descricao_detalhada, ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($temVariacoes) : ?>
                    <div class="pv-card is-full">
                        <h6 class="pv-card-title"><i class="bx bx-layer"></i> Marcas / Variações · <?= count($variacoesProduto) ?></h6>
                        <div class="pv-var-desktop">
                            <div class="pv-var-table-wrap">
                                <table class="pv-var-table">
                                    <thead>
                                        <tr>
                                            <th>Marca</th>
                                            <th class="tr">Compra</th>
                                            <th class="tr">Venda</th>
                                            <th class="tc">Estoque</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($variacoesProduto as $vp) :
                                            $ctrlVp = !isset($vp->controla_estoque) || (int) $vp->controla_estoque === 1;
                                        ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars((string) $vp->nome, ENT_QUOTES, 'UTF-8') ?></strong></td>
                                                <td class="tr"><?= ($vp->precoCompra !== null && $vp->precoCompra !== '') ? 'R$ ' . number_format((float) $vp->precoCompra, 2, ',', '.') : '—' ?></td>
                                                <td class="tr"><strong>R$ <?= number_format((float) $vp->precoVenda, 2, ',', '.') ?></strong></td>
                                                <td class="tc" data-var-estoque-id="<?= (int) $vp->id ?>"><?= $ctrlVp ? '<strong>' . (int) ($vp->estoque ?? 0) . '</strong>' : '<span class="pv-inf-badge" title="Sempre em estoque" style="height:20px;font-size:14px;">∞</span>' ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="pv-var-mobile">
                            <?php foreach ($variacoesProduto as $vp) :
                                $ctrlVp = !isset($vp->controla_estoque) || (int) $vp->controla_estoque === 1;
                            ?>
                                <div class="pv-var-mcard">
                                    <div class="pv-var-mcard-top">
                                        <span><?= htmlspecialchars((string) $vp->nome, ENT_QUOTES, 'UTF-8') ?></span>
                                        <span data-var-estoque-id="<?= (int) $vp->id ?>"><?= $ctrlVp ? ((int) ($vp->estoque ?? 0) . ' un.') : '<span class="pv-inf-badge" title="Sempre em estoque" style="height:20px;font-size:14px;">∞</span>' ?></span>
                                    </div>
                                    <div class="pv-var-mcard-row"><span>Compra / Venda</span><strong><?= ($vp->precoCompra !== null && $vp->precoCompra !== '') ? 'R$ ' . number_format((float) $vp->precoCompra, 2, ',', '.') : '—' ?> · R$ <?= number_format((float) $vp->precoVenda, 2, ',', '.') ?></strong></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (count($fotosProduto) > 1) : ?>
                    <div class="pv-card is-full">
                        <h6 class="pv-card-title"><i class="bx bx-images"></i> Fotos · <?= count($fotosProduto) ?></h6>
                        <div class="pv-gallery">
                            <?php foreach ($fotosProduto as $fpItem) :
                                $fpUrl = is_object($fpItem) ? (string) ($fpItem->url ?? '') : (string) ($fpItem['url'] ?? '');
                                if ($fpUrl === '') {
                                    continue;
                                }
                            ?>
                                <a href="<?= htmlspecialchars($fpUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="pv-gallery-item">
                                    <img src="<?= htmlspecialchars($fpUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($descProdLimpa, ENT_QUOTES, 'UTF-8') ?>" loading="lazy" />
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div id="tab2" class="tab-pane <?= $abrirHistorico ? 'active' : '' ?>">
            <div class="pv-hist-card">
            <div id="histFeedbackBannerView" style="display:none; margin-bottom: 10px;"></div>

            <div class="hist-header-summary">
                <?php if ($controlaEstoque) : ?>
                    <div class="hist-stock-card">
                        <span class="hist-stock-icon"><i class="bx bx-package"></i></span>
                        <div class="hist-stock-info">
                            <span class="hist-stock-label">Estoque atual</span>
                            <strong class="hist-stock-value" id="histEstoqueAtualVal"><?= (int) $result->estoque ?></strong>
                        </div>
                    </div>
                <?php else : ?>
                    <div class="hist-stock-card hist-stock-always">
                        <span class="hist-stock-icon"><i class="bx bx-infinite"></i></span>
                        <div class="hist-stock-info">
                            <span class="hist-stock-label">Controle de estoque</span>
                            <strong class="hist-stock-value">Sempre em estoque</strong>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($podeEditarProduto) : ?>
                    <?php if ($controlaEstoque) : ?>
                        <button type="button" id="btnAbrirAjusteEstoqueHist" class="btn-hist-ajuste-estoque">
                            <i class="bx bx-transfer-alt"></i>
                            <span>Atualizar Estoque</span>
                        </button>
                    <?php else : ?>
                        <button type="button" class="btn-hist-ajuste-estoque is-disabled-action" disabled aria-disabled="true" title="Produto configurado como Sempre em Estoque">
                            <i class="bx bx-transfer-alt"></i>
                            <span>Atualizar Estoque</span>
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="hist-pills-wrap">
                <div class="hist-subtabs" id="histPillsContainer" role="tablist">
                    <button type="button" class="hist-subtab-btn <?= $filtroOrigemInicial === 'todos' ? 'active' : '' ?>" data-origem-filter="todos">
                        <i class="bx bx-list-ul"></i>
                        <span>Todos</span>
                        <span class="hist-subtab-count" id="histTodosCount"><?= $cntPorOrigem['todos'] ?></span>
                    </button>
                    <button type="button" class="hist-subtab-btn <?= $filtroOrigemInicial === 'venda' ? 'active' : '' ?>" data-origem-filter="venda">
                        <i class="bx bx-cart"></i>
                        <span>Venda</span>
                        <span class="hist-subtab-count" id="histVendasCount"><?= $cntPorOrigem['venda'] ?></span>
                    </button>
                    <button type="button" class="hist-subtab-btn <?= $filtroOrigemInicial === 'os' ? 'active' : '' ?>" data-origem-filter="os">
                        <i class="bx bx-wrench"></i>
                        <span>O.S.</span>
                        <span class="hist-subtab-count" id="histOsCount"><?= $cntPorOrigem['os'] ?></span>
                    </button>
                    <button type="button" class="hist-subtab-btn <?= $filtroOrigemInicial === 'ajuste' ? 'active' : '' ?>" data-origem-filter="ajuste">
                        <i class="bx bx-transfer-alt"></i>
                        <span>Ajuste</span>
                        <span class="hist-subtab-count" id="histAjustesCount"><?= $cntPorOrigem['ajuste'] ?></span>
                    </button>
                    <button type="button" class="hist-subtab-btn <?= $filtroOrigemInicial === 'cadastro' ? 'active' : '' ?>" data-origem-filter="cadastro">
                        <i class="bx bx-package"></i>
                        <span>Cadastro</span>
                        <span class="hist-subtab-count" id="histCadastroCount"><?= $cntPorOrigem['cadastro'] ?></span>
                    </button>
                </div>
            </div>

            <div class="hist-filter-bar">
                <input type="text" id="histBuscaInput" class="hist-filter-input" placeholder="Buscar por documento, cliente, motivo, variação ou usuário..." autocomplete="off" />
                <select id="histPeriodoSelect" class="hist-filter-select" aria-label="Filtrar por período">
                    <option value="todos">Todo o período</option>
                    <option value="hoje">Hoje</option>
                    <option value="7">Últimos 7 dias</option>
                    <option value="30">Últimos 30 dias</option>
                    <option value="90">Últimos 90 dias</option>
                    <option value="custom">Período personalizado</option>
                </select>
                <div id="histPeriodoCustomWrap" class="hist-filter-custom-wrap">
                    <input type="date" id="histDataInicio" class="hist-filter-date" aria-label="Data inicial" />
                    <input type="date" id="histDataFim" class="hist-filter-date" aria-label="Data final" />
                </div>
                <button type="button" id="btnHistLimparFiltros" class="hist-filter-clear">
                    <i class="bx bx-x"></i>
                    <span>Limpar filtros</span>
                </button>
            </div>

            <div id="histTabelaUnificadaContainer">
                <?php
                $listaInicial = array_values(array_filter($historicoUnificado, function ($row) use ($filtroOrigemInicial) {
                    return $filtroOrigemInicial === 'todos' || ($row['origem'] ?? '') === $filtroOrigemInicial;
                }));
                ?>
                <?php if (empty($listaInicial)) : ?>
                    <div class="alert alert-info" style="margin-bottom:0;">Nenhuma movimentação de estoque registrada para este filtro.</div>
                <?php else : ?>
                    <?php
                    $montarDetalhesHtml = static function (array $item) {
                        $motivoRow = trim((string) ($item['motivo'] ?? ''));
                        $refRow = trim((string) ($item['referencia'] ?? ''));
                        $temPrev = false;
                        $out = '';
                        if (! empty($item['doc_label']) && ! empty($item['doc_url'])) {
                            $temPrev = true;
                            $out .= '<a href="' . htmlspecialchars((string) $item['doc_url']) . '" target="_blank" style="color:#2563eb; font-weight:700;">'
                                . htmlspecialchars((string) $item['doc_label']) . '</a>';
                        }
                        if (! empty($item['cliente_nome'])) {
                            if ($temPrev) {
                                $out .= ' &middot; ';
                            }
                            $temPrev = true;
                            if (! empty($item['cliente_url'])) {
                                $out .= '<a href="' . htmlspecialchars((string) $item['cliente_url']) . '" target="_blank" style="font-weight:600;">'
                                    . htmlspecialchars((string) $item['cliente_nome']) . '</a>';
                            } else {
                                $out .= '<span>' . htmlspecialchars((string) $item['cliente_nome']) . '</span>';
                            }
                        } else {
                            if ($motivoRow !== '') {
                                if ($temPrev) {
                                    $out .= ' &middot; ';
                                }
                                $temPrev = true;
                                $out .= '<span>' . htmlspecialchars($motivoRow) . '</span>';
                            }
                            if ($refRow !== '' && strcasecmp($refRow, $motivoRow) !== 0) {
                                if ($temPrev) {
                                    $out .= ' &middot; ';
                                }
                                $temPrev = true;
                                $out .= '<span class="hist-detalhes-meta">' . htmlspecialchars($refRow) . '</span>';
                            }
                        }
                        if (! empty($item['variacao_nome'])) {
                            $out .= '<span class="hist-var-badge">' . htmlspecialchars((string) $item['variacao_nome']) . '</span>';
                        }
                        if (! empty($item['usuario'])) {
                            $temAntesUsuario = $temPrev || ! empty($item['variacao_nome']);
                            $out .= '<span class="hist-detalhes-meta">' . ($temAntesUsuario ? ' &middot; ' : '') . 'Por: ' . htmlspecialchars((string) $item['usuario']) . '</span>';
                        }

                        return $out;
                    };
                    ?>
                    <div class="hist-desktop-view">
                        <div class="table-responsive">
                            <table class="table table-bordered table-custom table-historico-compact">
                                <thead>
                                    <tr>
                                        <th>Data / Hora</th>
                                        <th>Origem</th>
                                        <th>Movimento</th>
                                        <th class="col-nome">Detalhes</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($listaInicial as $item) :
                                        $orig = (string) ($item['origem'] ?? 'ajuste');
                                        $origLabel = (string) ($item['origem_label'] ?? 'Ajuste');
                                        $isSaida = ((string) ($item['tipo'] ?? 'entrada') === 'saida');
                                        $qtdMov = (int) ($item['quantidade'] ?? 0);
                                        $isCanc = strtolower((string) ($item['status'] ?? '')) === 'cancelado';
                                        $permCanc = ($orig === 'venda') ? $podeCancelarItem : (($orig === 'os') ? $podeCancelarItemOs : false);
                                        ?>
                                        <tr>
                                            <td>
                                                <?= htmlspecialchars((string) ($item['data_hora'] ?? '-')) ?>
                                                <?php if (! empty($item['data_doc'])) : ?>
                                                    <span class="hist-data-sub">Doc: <?= htmlspecialchars((string) $item['data_doc']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="hist-origem-pill hist-origem-<?= htmlspecialchars($orig) ?>"><?= htmlspecialchars($origLabel) ?></span>
                                            </td>
                                            <td>
                                                <span class="hist-delta-pill <?= $isSaida ? 'hist-delta-out' : 'hist-delta-in' ?>"><?= $isSaida ? '-' : '+' ?><?= $qtdMov ?></span>
                                            </td>
                                            <td class="col-nome" style="white-space: normal !important; min-width: 190px;">
                                                <?= $montarDetalhesHtml($item) ?>
                                            </td>
                                            <td>
                                                <?php if (! empty($item['pode_cancelar']) && $permCanc) : ?>
                                                    <button type="button" class="btn-cancelar-item-hist" data-origem="<?= htmlspecialchars((string) ($item['cancel_origem'] ?? '')) ?>" data-idx="<?= (int) ($item['cancel_idx'] ?? -1) ?>">
                                                        <i class="bx bx-revision"></i> Devolver / Trocar
                                                    </button>
                                                <?php elseif ($isCanc) : ?>
                                                    <span style="color:#dc2626; font-weight:700; font-size:11px;">Cancelada</span>
                                                <?php else : ?>
                                                    <span style="opacity:0.55;">&mdash;</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="hist-mobile-cards">
                        <?php foreach ($listaInicial as $item) :
                            $orig = (string) ($item['origem'] ?? 'ajuste');
                            $origLabel = (string) ($item['origem_label'] ?? 'Ajuste');
                            $isSaida = ((string) ($item['tipo'] ?? 'entrada') === 'saida');
                            $qtdMov = (int) ($item['quantidade'] ?? 0);
                            $isCanc = strtolower((string) ($item['status'] ?? '')) === 'cancelado';
                            $permCanc = ($orig === 'venda') ? $podeCancelarItem : (($orig === 'os') ? $podeCancelarItemOs : false);
                            $temAcaoCard = (! empty($item['pode_cancelar']) && $permCanc) || $isCanc;
                            ?>
                            <div class="hist-mobile-card">
                                <div class="hist-card-top">
                                    <div class="hist-card-top-left">
                                        <span class="hist-origem-pill hist-origem-<?= htmlspecialchars($orig) ?>"><?= htmlspecialchars($origLabel) ?></span>
                                        <span class="hist-card-date"><?= htmlspecialchars((string) ($item['data_hora'] ?? '-')) ?></span>
                                        <?php if (! empty($item['data_doc'])) : ?>
                                            <span class="hist-card-docsub">(Doc: <?= htmlspecialchars((string) $item['data_doc']) ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="hist-delta-pill <?= $isSaida ? 'hist-delta-out' : 'hist-delta-in' ?>"><?= $isSaida ? '-' : '+' ?><?= $qtdMov ?></span>
                                </div>
                                <div class="hist-card-details"><?= $montarDetalhesHtml($item) ?></div>
                                <?php if ($temAcaoCard) : ?>
                                    <div class="hist-card-actions">
                                        <?php if (! empty($item['pode_cancelar']) && $permCanc) : ?>
                                            <button type="button" class="btn-cancelar-item-hist" data-origem="<?= htmlspecialchars((string) ($item['cancel_origem'] ?? '')) ?>" data-idx="<?= (int) ($item['cancel_idx'] ?? -1) ?>">
                                                <i class="bx bx-revision"></i> Devolver / Trocar
                                            </button>
                                        <?php else : ?>
                                            <span style="color:#dc2626; font-weight:700; font-size:11px;">Cancelada</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            </div>
        </div>
    </div>
</div>

<!-- Overlay de Devolução, Avaria ou Troca de Item -->
<div id="hist-cancel-overlay" role="dialog" aria-modal="true">
    <div class="hist-cancel-dialog">
        <div class="hist-cancel-header">
            <span id="histCancelHeaderTitle"><i class="bx bx-revision"></i> Ocorrência do Item</span>
            <button type="button" id="btnFecharCancelOverlay" aria-label="Fechar">×</button>
        </div>
        <div class="hist-cancel-body">
            <div class="hist-cancel-box" id="histCancelResumoItem"></div>

            <div id="histCancelQtdWrap" style="display:none;">
                <label class="hist-section-label" id="histCancelQtdLabel">Quantidade</label>
                <div class="hist-qtd-row">
                    <button type="button" class="btn btn-mini" id="btnHistQtdMenos">-</button>
                    <input type="number" id="histCancelQtd" min="1" max="1" value="1" />
                    <button type="button" class="btn btn-mini" id="btnHistQtdMais">+</button>
                    <button type="button" class="btn btn-mini btn-info" id="btnHistQtdTodas">Todas</button>
                    <span id="histCancelQtdInfo" style="font-size:11.5px; color:var(--hcd-muted);"></span>
                </div>
            </div>

            <div>
                <label class="hist-section-label">Tipo de operação</label>
                <div class="hist-seg-3">
                    <label class="hist-seg-opt is-selected">
                        <input type="radio" name="hist_motivo" value="devolucao" checked />
                        <i class="bx bx-undo"></i>
                        <strong>Devolução</strong>
                        <small>Retorna estoque <span id="histLabelQtdEstoque"></span></small>
                    </label>
                    <label class="hist-seg-opt">
                        <input type="radio" name="hist_motivo" value="avaria" />
                        <i class="bx bx-error-circle"></i>
                        <strong>Avaria</strong>
                        <small>Descarte / perda</small>
                    </label>
                    <label class="hist-seg-opt">
                        <input type="radio" name="hist_motivo" value="troca" />
                        <i class="bx bx-transfer-alt"></i>
                        <strong>Troca</strong>
                        <small>Substituir peça</small>
                    </label>
                </div>
            </div>

            <!-- Painel progressivo da Troca -->
            <div class="hist-panel-soft" id="histTrocaWrap" style="display:none;">
                <div>
                    <label class="hist-section-label">Substituir por</label>
                    <div class="hist-seg-2">
                        <label class="hist-seg-opt hist-seg-compact is-selected">
                            <input type="radio" name="hist_troca_modo" value="mesma" checked />
                            <i class="bx bx-package"></i>
                            <strong>Mesma peça</strong>
                        </label>
                        <label class="hist-seg-opt hist-seg-compact">
                            <input type="radio" name="hist_troca_modo" value="outro" />
                            <i class="bx bx-repost"></i>
                            <strong>Outro produto</strong>
                        </label>
                    </div>
                </div>

                <label class="hist-switch-row" for="histTrocaContabilizarCusto">
                    <span class="hist-switch-meta">
                        <strong>Contabilizar custo da avaria <span class="hist-cost-pill" id="histTrocaCustoPill" style="display:none;"></span></strong>
                        <small>Desligado por padrão para não somar custo extra na despesa</small>
                    </span>
                    <span class="hist-switch-ctrl">
                        <input type="checkbox" id="histTrocaContabilizarCusto" value="1" />
                        <span class="hist-switch-track"></span>
                    </span>
                </label>

                <div id="histTrocaOutroWrap" style="display:none; flex-direction:column; gap:8px;">
                    <div class="hist-troca-search-wrap" id="histTrocaSearchBox">
                        <label class="hist-section-label" for="histTrocaBuscaInput">Produto substituto</label>
                        <input type="text" id="histTrocaBuscaInput" autocomplete="off" placeholder="Buscar produto, código ou variação..." />
                        <div class="hist-troca-dropdown" id="histTrocaDropdown"></div>
                    </div>

                    <div class="hist-troca-selected" id="histTrocaSelectedCard" style="display:none;">
                        <div style="min-width:0;">
                            <div style="font-weight:700; font-size:12px; color:var(--hcd-text); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" id="histTrocaSelNome"></div>
                            <div style="font-size:11px; color:var(--hcd-muted);" id="histTrocaSelMeta"></div>
                        </div>
                        <button type="button" id="btnHistTrocaLimparProd" title="Trocar produto" aria-label="Remover seleção">×</button>
                    </div>

                    <div class="hist-troca-fields" id="histTrocaFieldsRow" style="display:none;">
                        <div>
                            <label class="hist-section-label" for="histTrocaQtd">Quantidade</label>
                            <input type="number" id="histTrocaQtd" min="1" step="1" value="1" />
                        </div>
                        <div>
                            <label class="hist-section-label" for="histTrocaPrecoUnit">Preço unitário</label>
                            <input type="text" id="histTrocaPrecoUnit" inputmode="numeric" placeholder="0,00" />
                        </div>
                    </div>

                    <div class="hist-dif-strip" id="histTrocaDifStrip" style="display:none;">
                        <span id="histTrocaDifResumo">Original R$ 0,00 → Novo R$ 0,00</span>
                        <span class="hist-dif-badge is-even" id="histTrocaDifBadge">Mesmo valor</span>
                    </div>

                    <!-- Diferença > 0 (novo produto mais caro) -->
                    <div id="histTrocaCobrarWrap" style="display:none; flex-direction:column; gap:8px;">
                        <div id="histTrocaCobrarNote" style="display:none; font-size:11.5px; color:var(--hcd-muted);"></div>
                        <div id="histTrocaCobrarOpcoes" style="display:flex; flex-direction:column; gap:8px;">
                            <label class="hist-section-label">Tratamento da diferença</label>
                            <div class="hist-seg-3">
                                <label class="hist-seg-opt is-selected" id="histTrocaAcaoDebitoOpt">
                                    <input type="radio" name="hist_troca_acao_pos" value="debito_pendente" checked />
                                    <i class="bx bx-time-five"></i>
                                    <strong>Gerar débito</strong>
                                    <small>Fica em aberto</small>
                                </label>
                                <label class="hist-seg-opt" id="histTrocaAcaoPagoOpt">
                                    <input type="radio" name="hist_troca_acao_pos" value="receita_paga" />
                                    <i class="bx bx-money"></i>
                                    <strong>Receber agora</strong>
                                    <small>Baixado hoje</small>
                                </label>
                                <label class="hist-seg-opt">
                                    <input type="radio" name="hist_troca_acao_pos" value="sem_cobranca" />
                                    <i class="bx bx-gift"></i>
                                    <strong>Não cobrar</strong>
                                    <small>Abonar diferença</small>
                                </label>
                            </div>
                            <div class="hist-dif-extra" id="histTrocaVencWrap">
                                <label class="hist-section-label" for="histTrocaVencimento">Vencimento</label>
                                <input type="date" id="histTrocaVencimento" />
                            </div>
                            <div class="hist-dif-extra" id="histTrocaFormaWrap" style="display:none;">
                                <label class="hist-section-label" for="histTrocaFormaPgto">Forma de pagamento</label>
                                <select id="histTrocaFormaPgto">
                                    <option value="Dinheiro">Dinheiro</option>
                                    <option value="Pix">Pix</option>
                                    <option value="Cartão de Crédito">Cartão de Crédito</option>
                                    <option value="Cartão de Débito">Cartão de Débito</option>
                                    <option value="Transferência">Transferência</option>
                                </select>
                            </div>
                            <label class="hist-switch-row" id="histTrocaUsarCredWrap" for="histTrocaUsarCredito" style="display:none;">
                                <span class="hist-switch-meta">
                                    <strong>Usar crédito disponível <span id="histTrocaSaldoCredLbl" style="color:#16a34a;"></span></strong>
                                    <small>Abate automaticamente da diferença</small>
                                </span>
                                <span class="hist-switch-ctrl">
                                    <input type="checkbox" id="histTrocaUsarCredito" value="1" />
                                    <span class="hist-switch-track"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div id="histDestinoPagoWrap" style="display:none;">
                <label class="hist-section-label" id="histDestinoPagoTitle">Destino do valor já pago: <strong id="histValorExcedenteTxt" style="color:var(--hcd-accent);">R$ 0,00</strong></label>
                <div class="hist-radio-group">
                    <label class="hist-radio-opt is-selected" id="histDestOptCredito">
                        <input type="radio" name="hist_destino_fin" value="credito" checked />
                        <span class="hist-radio-opt-text">
                            <span>Crédito para o cliente</span>
                            <span class="hist-radio-opt-sub">Adiciona ao saldo na ficha do cliente</span>
                        </span>
                    </label>
                    <label class="hist-radio-opt" id="histDestOptDevolucao">
                        <input type="radio" name="hist_destino_fin" value="devolucao" />
                        <span class="hist-radio-opt-text">
                            <span>Devolução em dinheiro</span>
                            <span class="hist-radio-opt-sub">Registra estorno em dinheiro ou PIX</span>
                        </span>
                    </label>
                    <label class="hist-radio-opt" id="histDestOptAbatimento" title="Abater débitos em aberto do cliente">
                        <input type="radio" name="hist_destino_fin" value="abatimento" />
                        <span class="hist-radio-opt-text">
                            <span>Abater saldo devedor <span id="histDebitosTotalBadge" style="color:#ea580c;"></span></span>
                            <span class="hist-radio-opt-sub" id="histDestAbatimentoSub">Quita lançamentos pendentes do cliente</span>
                        </span>
                    </label>
                    <label class="hist-radio-opt" id="histDestOptSemAjuste" style="display:none;">
                        <input type="radio" name="hist_destino_fin" value="sem_ajuste" />
                        <span class="hist-radio-opt-text">
                            <span>Não gerar ajuste</span>
                            <span class="hist-radio-opt-sub">Mantém receita original sem crédito ou devolução</span>
                        </span>
                    </label>
                </div>

                <div class="hist-debitos-box" id="histDebitosBox" style="display:none;">
                    <div style="font-size:11.5px; font-weight:700; color:#ea580c;">Selecione os débitos em aberto:</div>
                    <div class="hist-debitos-list" id="histDebitosList"></div>
                    <div class="hist-sobra-row" id="histSobraRow" style="display:none;">
                        <span style="font-weight:600;">Sobra após abater:</span>
                        <select id="histSobraDestino">
                            <option value="credito">Manter como crédito</option>
                            <option value="devolucao">Devolver em dinheiro</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="hist-panel-soft" id="histEnviarDevolucaoPcWrap">
                <label class="hist-switch-row" for="histEnviarDevPcChk">
                    <span class="hist-switch-meta">
                        <strong>Enviar para Devoluções ao Fornecedor</strong>
                        <small>Lista a peça na aba Devoluções do Pedido de Compra</small>
                    </span>
                    <span class="hist-switch-ctrl">
                        <input type="checkbox" id="histEnviarDevPcChk" value="1" />
                        <span class="hist-switch-track"></span>
                    </span>
                </label>
                <div id="histCancelFornecedorWrap" style="display:none;">
                    <label class="hist-section-label" for="histCancelFornecedor">Fornecedor</label>
                    <input type="text" id="histCancelFornecedor" list="histFornecedoresDatalist" maxlength="160" placeholder="Digite ou selecione o fornecedor..." />
                </div>
            </div>
            <datalist id="histFornecedoresDatalist">
                <?php foreach ($fornecedoresSugestoes as $fSug) : ?>
                    <option value="<?= htmlspecialchars((string) $fSug, ENT_QUOTES, 'UTF-8') ?>"></option>
                <?php endforeach; ?>
            </datalist>

            <div>
                <label class="hist-section-label" for="histCancelObs">Observação</label>
                <input type="text" id="histCancelObs" maxlength="255" placeholder="Detalhe opcional da operação..." />
            </div>

            <div class="hist-cancel-preview" id="histCancelPreview"></div>
        </div>
        <div class="hist-cancel-footer">
            <button type="button" class="button btn btn-warning" id="btnVoltarCancelOverlay">
                <span class="button__icon"><i class="bx bx-arrow-back"></i></span>
                <span class="button__text2">Voltar</span>
            </button>
            <button type="button" class="button btn btn-primary" id="btnConfirmarCancelItem">
                <span class="button__icon"><i class="bx bx-check"></i></span>
                <span class="button__text2" id="btnConfirmarCancelTexto">Confirmar</span>
            </button>
        </div>
    </div>
</div>

<?php if ($podeEditarProduto) : ?>
<div id="hist-ajuste-overlay" role="dialog" aria-modal="true">
    <div class="hist-cancel-dialog">
        <div class="hist-cancel-header" style="background: #16a34a;">
            <span><i class="bx bx-transfer-alt"></i> Atualizar Estoque</span>
            <button type="button" id="btnFecharAjusteOverlay" aria-label="Fechar">×</button>
        </div>
        <div class="hist-cancel-body">
            <div class="hist-cancel-box" id="histAjusteResumoProd"></div>

            <div class="hist-ajuste-field" id="histAjusteVarWrap" style="display:none;">
                <label class="hist-section-label" for="histAjusteVariacao">Variação</label>
                <select id="histAjusteVariacao"></select>
            </div>

            <div class="hist-ajuste-field">
                <label class="hist-section-label">Tipo de movimentação</label>
                <div class="hist-ajuste-op-grid">
                    <label class="hist-radio-opt is-selected">
                        <input type="radio" name="hist_ajuste_tipo" value="entrada" checked />
                        <span class="hist-radio-opt-text">
                            <span style="color:#15803d;">+ Entrada</span>
                            <span class="hist-radio-opt-sub">Soma ao estoque</span>
                        </span>
                    </label>
                    <label class="hist-radio-opt">
                        <input type="radio" name="hist_ajuste_tipo" value="saida" />
                        <span class="hist-radio-opt-text">
                            <span style="color:#b91c1c;">- Saída</span>
                            <span class="hist-radio-opt-sub">Subtrai do estoque</span>
                        </span>
                    </label>
                    <label class="hist-radio-opt">
                        <input type="radio" name="hist_ajuste_tipo" value="avaria" />
                        <span class="hist-radio-opt-text">
                            <span style="color:#b45309;">Avaria</span>
                            <span class="hist-radio-opt-sub">Baixa peça avariada</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="hist-devpc-box" id="histAjusteDevolucaoPcWrap" style="display:none;">
                <label class="hist-section-label">Enviar produto para a aba Devoluções no Pedido de Compra?</label>
                <div class="hist-yesno-grid">
                    <label class="hist-radio-opt is-selected">
                        <input type="radio" name="hist_ajuste_dev_pc" value="1" checked />
                        <span class="hist-radio-opt-text"><span>Sim</span></span>
                    </label>
                    <label class="hist-radio-opt">
                        <input type="radio" name="hist_ajuste_dev_pc" value="0" />
                        <span class="hist-radio-opt-text"><span>Não</span></span>
                    </label>
                </div>
                <div id="histAjusteFornecedorWrap" style="margin-top: 8px;">
                    <label class="hist-section-label" for="histAjusteFornecedor">Fornecedor da peça</label>
                    <input type="text" id="histAjusteFornecedor" list="histFornecedoresDatalist" maxlength="160" placeholder="Digite ou selecione o fornecedor para devolução..." />
                </div>
            </div>

            <div class="hist-ajuste-field">
                <label class="hist-section-label" for="histAjusteQtd">Quantidade</label>
                <input type="number" id="histAjusteQtd" min="1" step="1" value="1" />
            </div>

            <div class="hist-ajuste-preview" id="histAjustePreviewBox">
                <span>Estoque após ajuste:</span>
                <strong id="histAjustePreviewSaldo">-</strong>
            </div>

            <div class="hist-ajuste-field" style="margin-bottom:0;">
                <label class="hist-section-label" for="histAjusteMotivo">Motivo do ajuste</label>
                <input type="text" id="histAjusteMotivo" maxlength="255" placeholder="Informe o motivo do ajuste" />
            </div>
        </div>
        <div class="hist-cancel-footer">
            <button type="button" class="button btn btn-warning" id="btnVoltarAjusteOverlay">
                <span class="button__icon"><i class="bx bx-arrow-back"></i></span>
                <span class="button__text2">Voltar</span>
            </button>
            <button type="button" class="button btn btn-success" id="btnConfirmarAjusteHist">
                <span class="button__icon"><i class="bx bx-check"></i></span>
                <span class="button__text2" id="btnConfirmarAjusteTexto">Confirmar</span>
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<script type="text/javascript">
    $(document).ready(function () {
        var PODE_CANCELAR_ITEM_VENDA = <?= $podeCancelarItem ? 'true' : 'false' ?>;
        var PODE_CANCELAR_ITEM_OS = <?= $podeCancelarItemOs ? 'true' : 'false' ?>;
        var ID_PRODUTO_VIEW = <?= (int) $result->idProdutos ?>;
        var histProdutoAtual = {
            idProdutos: ID_PRODUTO_VIEW,
            descricao: <?= json_encode((string) $result->descricao) ?>,
            estoque: <?= (int) $result->estoque ?>,
            controla_estoque: <?= $controlaEstoque ? 1 : 0 ?>,
            precoCompra: <?= round((float) ($result->precoCompra ?? 0), 2) ?>,
            precoVenda: <?= round((float) ($result->precoVenda ?? 0), 2) ?>
        };
        var histItensAtuais = <?= json_encode(array_values(array_map(function ($h) use ($result) {
            $qtd = (float) $h->quantidade;
            $precoUnit = (float) $h->preco > 0 ? (float) $h->preco : ($qtd > 0 ? round((float) $h->subTotal / $qtd, 2) : (float) $result->precoVenda);
            $subTotal = (float) $h->subTotal > 0 ? (float) $h->subTotal : round($precoUnit * $qtd, 2);
            $custoUnit = (isset($h->item_preco_compra) && $h->item_preco_compra !== null && $h->item_preco_compra !== '')
                ? round((float) $h->item_preco_compra, 2)
                : round((float) ($result->precoCompra ?? 0), 2);
            $isCancelada = strtolower((string) $h->status) === 'cancelado';
            return [
                'tipoOrigem' => 'venda',
                'idItens' => (int) $h->idItens,
                'idVendas' => (int) $h->idVendas,
                'urlVenda' => site_url('vendas/visualizar/' . (int) $h->idVendas),
                'idClientes' => (int) ($h->clientes_id ?? 0),
                'nomeCliente' => $h->nomeCliente ?: 'Consumidor Final',
                'urlCliente' => !empty($h->clientes_id) ? site_url('clientes/visualizar/' . (int) $h->clientes_id) : '',
                'variacaoNome' => (string) ($h->variacao_nome ?? ''),
                'dataVenda' => !empty($h->dataVenda) ? date('d/m/Y', strtotime($h->dataVenda)) : '-',
                'quantidade' => $qtd,
                'precoUnit' => round($precoUnit, 2),
                'subTotal' => round($subTotal, 2),
                'custoUnit' => $custoUnit,
                'status' => (string) $h->status,
                'faturado' => (int) $h->faturado,
                'valorTotalVenda' => round((float) $h->valorTotal, 2),
                'valorDescontoVenda' => round((float) $h->valor_desconto, 2),
                'despesaValor' => round((float) $h->despesa_valor, 2),
                'despesaPago' => round((float) $h->despesa_pago, 2),
                'despesaPendente' => round((float) $h->despesa_pendente, 2),
                'despesaBaixado' => (int) $h->despesa_baixado,
                'receitaPago' => round((float) $h->receita_pago, 2),
                'receitaPendente' => round((float) $h->receita_pendente, 2),
                'receitaBaixado' => (int) $h->receita_baixado,
                'podeCancelar' => !$isCancelada && $qtd > 0,
            ];
        }, $historicoVendas))) ?>;
        var histItensOsAtuais = <?= json_encode(array_values(array_map(function ($hOs) use ($result) {
            $qtd = (float) $hOs->quantidade;
            $precoUnit = (float) $hOs->preco > 0 ? (float) $hOs->preco : ($qtd > 0 ? round((float) $hOs->subTotal / $qtd, 2) : (float) $result->precoVenda);
            $subTotal = (float) $hOs->subTotal > 0 ? (float) $hOs->subTotal : round($precoUnit * $qtd, 2);
            $custoUnit = (isset($hOs->item_preco_compra) && $hOs->item_preco_compra !== null && $hOs->item_preco_compra !== '')
                ? round((float) $hOs->item_preco_compra, 2)
                : round((float) ($result->precoCompra ?? 0), 2);
            $isCancelada = strtolower((string) $hOs->status) === 'cancelado';
            return [
                'tipoOrigem' => 'os',
                'idItens' => (int) $hOs->idProdutos_os,
                'idProdutosOs' => (int) $hOs->idProdutos_os,
                'idOs' => (int) $hOs->idOs,
                'idVendas' => (int) $hOs->idOs,
                'urlVenda' => site_url('os/visualizar/' . (int) $hOs->idOs),
                'idClientes' => (int) ($hOs->clientes_id ?? 0),
                'nomeCliente' => $hOs->nomeCliente ?: 'Consumidor Final',
                'urlCliente' => !empty($hOs->clientes_id) ? site_url('clientes/visualizar/' . (int) $hOs->clientes_id) : '',
                'variacaoNome' => (string) ($hOs->variacao_nome ?? ''),
                'dataVenda' => !empty($hOs->dataInicial) ? date('d/m/Y', strtotime($hOs->dataInicial)) : '-',
                'quantidade' => $qtd,
                'precoUnit' => round($precoUnit, 2),
                'subTotal' => round($subTotal, 2),
                'custoUnit' => $custoUnit,
                'status' => (string) $hOs->status,
                'faturado' => (int) $hOs->faturado,
                'valorTotalVenda' => round((float) $hOs->valorTotal, 2),
                'valorDescontoVenda' => round((float) $hOs->valor_desconto_os, 2),
                'despesaValor' => round((float) $hOs->despesa_valor, 2),
                'despesaPago' => round((float) $hOs->despesa_pago, 2),
                'despesaPendente' => round((float) $hOs->despesa_pendente, 2),
                'despesaBaixado' => (int) $hOs->despesa_baixado,
                'receitaPago' => round((float) $hOs->receita_pago, 2),
                'receitaPendente' => round((float) $hOs->receita_pendente, 2),
                'receitaBaixado' => (int) $hOs->receita_baixado,
                'podeCancelar' => !$isCancelada && $qtd > 0,
            ];
        }, $historicoOs))) ?>;
        var histTimelineAtual = <?= json_encode($historicoUnificado) ?>;
        var histFiltroOrigemAtivo = <?= json_encode($filtroOrigemInicial) ?>;
        var histVariacoesAtuais = <?= json_encode(array_values(array_map(function ($vp) {
            return [
                'id' => (int) $vp->id,
                'nome' => (string) $vp->nome,
                'estoque' => (int) ($vp->estoque ?? 0),
                'controla_estoque' => ! isset($vp->controla_estoque) || (int) $vp->controla_estoque === 1 ? 1 : 0,
            ];
        }, $variacoesProduto))) ?>;
        var histBuscaTermo = '';
        var histPeriodoTipo = 'todos';
        var histDataInicio = '';
        var histDataFim = '';
        var histItemSelecionado = null;
        var histResumoCancelAtual = null;

        if ($('#hist-cancel-overlay').length) {
            $('#hist-cancel-overlay').appendTo('body');
        }
        if ($('#hist-ajuste-overlay').length) {
            $('#hist-ajuste-overlay').appendTo('body');
        }

        function escapeHtml(text) {
            return $('<div>').text(text || '').html();
        }
        function normalizarTextoFiltro(txt) {
            var s = String(txt || '').toLowerCase();
            if (typeof s.normalize === 'function') {
                s = s.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            }
            return s;
        }
        function isoHojeLocal() {
            var d = new Date();
            var m = String(d.getMonth() + 1).padStart(2, '0');
            var day = String(d.getDate()).padStart(2, '0');
            return d.getFullYear() + '-' + m + '-' + day;
        }
        function isoDiasAtras(dias) {
            var d = new Date();
            d.setDate(d.getDate() - dias);
            var m = String(d.getMonth() + 1).padStart(2, '0');
            var day = String(d.getDate()).padStart(2, '0');
            return d.getFullYear() + '-' + m + '-' + day;
        }
        function filtrarPorBuscaEPeriodo(lista) {
            var termo = normalizarTextoFiltro($.trim(histBuscaTermo));
            var minIso = '';
            var maxIso = '';
            if (histPeriodoTipo === 'hoje') {
                minIso = isoHojeLocal();
                maxIso = minIso;
            } else if (histPeriodoTipo === '7' || histPeriodoTipo === '30' || histPeriodoTipo === '90') {
                var diasNum = parseInt(histPeriodoTipo, 10) || 0;
                minIso = isoDiasAtras(diasNum > 0 ? (diasNum - 1) : 0);
                maxIso = isoHojeLocal();
            } else if (histPeriodoTipo === 'custom') {
                minIso = histDataInicio || '';
                maxIso = histDataFim || '';
            }

            return $.grep(lista || [], function (it) {
                var dataIso = String(it.data_iso || '');
                if ((minIso || maxIso) && !dataIso) {
                    return false;
                }
                if (minIso && dataIso < minIso) return false;
                if (maxIso && dataIso > maxIso) return false;

                if (termo !== '') {
                    var alvo = normalizarTextoFiltro([
                        it.data_hora,
                        it.data_doc,
                        it.origem_label,
                        it.doc_label,
                        it.cliente_nome,
                        it.motivo,
                        it.referencia,
                        it.variacao_nome,
                        it.usuario
                    ].join(' '));
                    if (alvo.indexOf(termo) === -1) {
                        return false;
                    }
                }
                return true;
            });
        }
        function fmtBrl(v) {
            var n = parseFloat(v) || 0;
            return 'R$ ' + n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        function atualizarDatalistFornecedores(lista) {
            if (!Array.isArray(lista)) return;
            var html = '';
            lista.forEach(function (f) {
                html += '<option value="' + escapeHtml(f) + '"></option>';
            });
            $('#histFornecedoresDatalist').html(html);
        }

        function atualizarContadoresOrigem(listaFiltrada, totalGeral) {
            var counts = { todos: (listaFiltrada || []).length, venda: 0, os: 0, ajuste: 0, cadastro: 0 };
            $.each(listaFiltrada || [], function (_, it) {
                var o = String(it.origem || 'ajuste');
                if (Object.prototype.hasOwnProperty.call(counts, o)) {
                    counts[o]++;
                }
            });
            if (typeof totalGeral === 'number') {
                $('#histCountTab').text(totalGeral);
            }
            $('#histTodosCount').text(counts.todos);
            $('#histVendasCount').text(counts.venda);
            $('#histOsCount').text(counts.os);
            $('#histAjustesCount').text(counts.ajuste);
            $('#histCadastroCount').text(counts.cadastro);
        }

        function atualizarEstadoLimparFiltros() {
            var temFiltro = ($.trim(histBuscaTermo) !== '' || histPeriodoTipo !== 'todos');
            $('#btnHistLimparFiltros').css('display', temFiltro ? 'inline-flex' : 'none');
        }

        function renderTabelaUnificada(lista) {
            atualizarEstadoLimparFiltros();
            var baseFiltrada = filtrarPorBuscaEPeriodo(lista || []);
            atualizarContadoresOrigem(baseFiltrada, (lista || []).length);

            var filtrado = $.grep(baseFiltrada, function (it) {
                return histFiltroOrigemAtivo === 'todos' || String(it.origem || '') === histFiltroOrigemAtivo;
            });
            if (!filtrado.length) {
                $('#histTabelaUnificadaContainer').html('<div class="alert alert-info" style="margin-bottom:0;">Nenhuma movimentação de estoque registrada para este filtro.</div>');
                return;
            }
            var htmlDesktop = '<div class="hist-desktop-view"><div class="table-responsive"><table class="table table-bordered table-custom table-historico-compact"><thead><tr>' +
                '<th>Data / Hora</th><th>Origem</th><th>Movimento</th><th class="col-nome">Detalhes</th><th>Ações</th>' +
                '</tr></thead><tbody>';
            var htmlMobile = '<div class="hist-mobile-cards">';

            $.each(filtrado, function (_, it) {
                var orig = String(it.origem || 'ajuste');
                var origLabel = String(it.origem_label || 'Ajuste');
                var isSaida = String(it.tipo || 'entrada') === 'saida';
                var qtdMov = parseInt(it.quantidade, 10) || 0;
                var dataHtml = escapeHtml(it.data_hora || '-');
                if (it.data_doc) {
                    dataHtml += '<span class="hist-data-sub">Doc: ' + escapeHtml(it.data_doc) + '</span>';
                }

                var movBadge = '<span class="hist-delta-pill ' + (isSaida ? 'hist-delta-out' : 'hist-delta-in') + '">' +
                    (isSaida ? '-' : '+') + qtdMov + '</span>';

                var detalhesParts = [];
                if (it.doc_label && it.doc_url) {
                    detalhesParts.push('<a href="' + escapeHtml(it.doc_url) + '" target="_blank" style="color:#2563eb; font-weight:700;">' + escapeHtml(it.doc_label) + '</a>');
                }
                if (it.cliente_nome) {
                    if (it.cliente_url) {
                        detalhesParts.push('<a href="' + escapeHtml(it.cliente_url) + '" target="_blank" style="font-weight:600;">' + escapeHtml(it.cliente_nome) + '</a>');
                    } else {
                        detalhesParts.push('<span>' + escapeHtml(it.cliente_nome) + '</span>');
                    }
                } else {
                    var motivoTxt = $.trim(it.motivo || '');
                    var refTxt = $.trim(it.referencia || '');
                    if (motivoTxt) {
                        detalhesParts.push('<span>' + escapeHtml(motivoTxt) + '</span>');
                    }
                    if (refTxt && refTxt.toLowerCase() !== motivoTxt.toLowerCase()) {
                        detalhesParts.push('<span class="hist-detalhes-meta">' + escapeHtml(refTxt) + '</span>');
                    }
                }
                var detalhesHtml = detalhesParts.join(' &middot; ');
                if (it.variacao_nome) {
                    detalhesHtml += '<span class="hist-var-badge">' + escapeHtml(it.variacao_nome) + '</span>';
                }
                if (it.usuario) {
                    detalhesHtml += '<span class="hist-detalhes-meta">' + (detalhesHtml ? ' &middot; ' : '') + 'Por: ' + escapeHtml(it.usuario) + '</span>';
                }

                var permCanc = orig === 'venda' ? PODE_CANCELAR_ITEM_VENDA : (orig === 'os' ? PODE_CANCELAR_ITEM_OS : false);
                var acaoHtml = '<span style="opacity:0.55;">&mdash;</span>';
                var acaoCardHtml = '';
                if (it.pode_cancelar && permCanc) {
                    acaoHtml = '<button type="button" class="btn-cancelar-item-hist" data-origem="' + escapeHtml(it.cancel_origem || orig) + '" data-idx="' + (parseInt(it.cancel_idx, 10) || 0) + '"><i class="bx bx-revision"></i> Devolver / Trocar</button>';
                    acaoCardHtml = '<div class="hist-card-actions">' + acaoHtml + '</div>';
                } else if (String(it.status || '').toLowerCase() === 'cancelado') {
                    acaoHtml = '<span style="color:#dc2626; font-weight:700; font-size:11px;">Cancelada</span>';
                    acaoCardHtml = '<div class="hist-card-actions">' + acaoHtml + '</div>';
                }

                htmlDesktop += '<tr>' +
                    '<td>' + dataHtml + '</td>' +
                    '<td><span class="hist-origem-pill hist-origem-' + escapeHtml(orig) + '">' + escapeHtml(origLabel) + '</span></td>' +
                    '<td>' + movBadge + '</td>' +
                    '<td class="col-nome" style="white-space: normal !important; min-width: 190px;">' + detalhesHtml + '</td>' +
                    '<td>' + acaoHtml + '</td>' +
                    '</tr>';

                htmlMobile += '<div class="hist-mobile-card">' +
                    '<div class="hist-card-top">' +
                    '<div class="hist-card-top-left">' +
                    '<span class="hist-origem-pill hist-origem-' + escapeHtml(orig) + '">' + escapeHtml(origLabel) + '</span>' +
                    '<span class="hist-card-date">' + escapeHtml(it.data_hora || '-') + '</span>' +
                    (it.data_doc ? '<span class="hist-card-docsub">(Doc: ' + escapeHtml(it.data_doc) + ')</span>' : '') +
                    '</div>' +
                    movBadge +
                    '</div>' +
                    '<div class="hist-card-details">' + detalhesHtml + '</div>' +
                    acaoCardHtml +
                    '</div>';
            });

            htmlDesktop += '</tbody></table></div></div>';
            htmlMobile += '</div>';
            $('#histTabelaUnificadaContainer').html(htmlDesktop + htmlMobile);
        }

        /* Pílulas de origem em linha única arrastável horizontalmente */
        var histPillsEl = document.getElementById('histPillsContainer');
        var histSuppressPillClickUntil = 0;
        if (histPillsEl) {
            var isDraggingHistPills = false;
            var didDragHistPills = false;
            var histDragStartX = 0;
            var histDragStartScroll = 0;

            histPillsEl.addEventListener('mousedown', function (e) {
                if (e.button !== 0) return;
                isDraggingHistPills = true;
                didDragHistPills = false;
                histDragStartX = e.pageX;
                histDragStartScroll = histPillsEl.scrollLeft;
            });

            document.addEventListener('mousemove', function (e) {
                if (!isDraggingHistPills) return;
                var dx = e.pageX - histDragStartX;
                if (!didDragHistPills && Math.abs(dx) > 5) {
                    didDragHistPills = true;
                    histPillsEl.classList.add('is-dragging');
                }
                if (didDragHistPills) {
                    e.preventDefault();
                    histPillsEl.scrollLeft = histDragStartScroll - dx;
                }
            });

            function finalizarArrasteHistPills() {
                if (!isDraggingHistPills) return;
                if (didDragHistPills) {
                    histSuppressPillClickUntil = Date.now() + 150;
                }
                isDraggingHistPills = false;
                didDragHistPills = false;
                histPillsEl.classList.remove('is-dragging');
            }

            document.addEventListener('mouseup', finalizarArrasteHistPills);
            window.addEventListener('blur', finalizarArrasteHistPills);
            histPillsEl.addEventListener('dragstart', function (e) {
                e.preventDefault();
            });
            histPillsEl.addEventListener('click', function (e) {
                if (Date.now() < histSuppressPillClickUntil) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            }, true);
        }

        $(document).on('click', '.hist-subtab-btn', function () {
            if (Date.now() < histSuppressPillClickUntil) return;
            var filtro = $(this).attr('data-origem-filter') || 'todos';
            if ($.inArray(filtro, ['todos', 'venda', 'os', 'ajuste', 'cadastro']) === -1) {
                filtro = 'todos';
            }
            histFiltroOrigemAtivo = filtro;
            $('.hist-subtab-btn').removeClass('active');
            $(this).addClass('active');
            if (this.scrollIntoView) {
                this.scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' });
            }
            renderTabelaUnificada(histTimelineAtual);
        });

        $(document).on('input', '#histBuscaInput', function () {
            histBuscaTermo = $(this).val() || '';
            renderTabelaUnificada(histTimelineAtual);
        });

        $(document).on('change', '#histPeriodoSelect', function () {
            histPeriodoTipo = $(this).val() || 'todos';
            $('#histPeriodoCustomWrap').css('display', histPeriodoTipo === 'custom' ? 'flex' : 'none');
            renderTabelaUnificada(histTimelineAtual);
        });

        $(document).on('change input', '#histDataInicio, #histDataFim', function () {
            histDataInicio = $('#histDataInicio').val() || '';
            histDataFim = $('#histDataFim').val() || '';
            renderTabelaUnificada(histTimelineAtual);
        });

        $(document).on('click', '#btnHistLimparFiltros', function () {
            histBuscaTermo = '';
            histPeriodoTipo = 'todos';
            histDataInicio = '';
            histDataFim = '';
            $('#histBuscaInput').val('');
            $('#histPeriodoSelect').val('todos');
            $('#histDataInicio').val('');
            $('#histDataFim').val('');
            $('#histPeriodoCustomWrap').hide();
            renderTabelaUnificada(histTimelineAtual);
        });

        function recarregarHistoricoView() {
            $.getJSON('<?= base_url() ?>index.php/produtos/historico/' + ID_PRODUTO_VIEW, { _: Date.now() }, function (data) {
                if (!data || !data.result) return;
                histProdutoAtual = data.produto;
                histItensAtuais = $.map(data.itens || [], function (x) { x.tipoOrigem = 'venda'; return x; });
                histItensOsAtuais = $.map(data.itens_os || [], function (x) {
                    x.tipoOrigem = 'os';
                    x.idItens = x.idProdutosOs;
                    x.idVendas = x.idOs;
                    x.urlVenda = x.urlOs;
                    x.dataVenda = x.dataOs;
                    x.valorTotalVenda = x.valorTotalOs;
                    x.valorDescontoVenda = x.valorDescontoOs;
                    return x;
                });
                histTimelineAtual = Array.isArray(data.timeline) ? data.timeline : [];
                atualizarDatalistFornecedores(data.fornecedores_sugestoes);

                if (Array.isArray(data.variacoes)) {
                    $.each(data.variacoes, function (_, vUpd) {
                        $('[data-var-estoque-id="' + vUpd.id + '"]').html(
                            parseInt(vUpd.controla_estoque, 10) === 1
                                ? ('<strong>' + (parseInt(vUpd.estoque, 10) || 0) + '</strong>')
                                : '<span class="badge" style="background-color: #0ea5e9; border-color: #0ea5e9;">&infin; Sempre</span>'
                        );
                    });
                    histVariacoesAtuais = $.map(data.variacoes, function (vUpd) {
                        return {
                            id: parseInt(vUpd.id, 10) || 0,
                            nome: String(vUpd.nome || ''),
                            estoque: parseInt(vUpd.estoque, 10) || 0,
                            controla_estoque: parseInt(vUpd.controla_estoque, 10) === 1 ? 1 : 0
                        };
                    });
                }

                var controlaEst = parseInt(histProdutoAtual.controla_estoque, 10) === 1;
                if (controlaEst) {
                    $('#produto-estoque-val').text(histProdutoAtual.estoque);
                    $('#histEstoqueAtualVal').text(histProdutoAtual.estoque);
                }

                renderTabelaUnificada(histTimelineAtual);
            });
        }

        var histSavedScrollY = 0;
        function lockHistModalScroll() {
            if ($('html').hasClass('hist-cancel-modal-open')) return;
            histSavedScrollY = window.scrollY || window.pageYOffset || 0;
            $('html, body').addClass('hist-cancel-modal-open');
        }
        function unlockHistModalScroll() {
            if ($('#hist-ajuste-overlay').hasClass('open') || $('#hist-cancel-overlay').hasClass('open')) return;
            $('html, body').removeClass('hist-cancel-modal-open');
            window.scrollTo(0, histSavedScrollY);
        }

        function fecharAjusteOverlay() {
            $('#hist-ajuste-overlay').removeClass('open');
            unlockHistModalScroll();
        }

        function atualizarPreviewAjusteOverlay() {
            if (!$('#hist-ajuste-overlay').length) return;
            var tipo = $('input[name="hist_ajuste_tipo"]:checked').val() || 'entrada';
            if (tipo !== 'saida' && tipo !== 'avaria') tipo = 'entrada';
            $('#hist-ajuste-overlay .hist-ajuste-op-grid .hist-radio-opt').removeClass('is-selected');
            $('#hist-ajuste-overlay input[name="hist_ajuste_tipo"]:checked').closest('.hist-radio-opt').addClass('is-selected');

            var isAvaria = tipo === 'avaria';
            $('#histAjusteDevolucaoPcWrap').toggle(isAvaria);
            if (isAvaria) {
                var enviarDev = $('input[name="hist_ajuste_dev_pc"]:checked').val() === '1';
                $('#histAjusteDevolucaoPcWrap .hist-yesno-grid .hist-radio-opt').removeClass('is-selected');
                $('input[name="hist_ajuste_dev_pc"]:checked').closest('.hist-radio-opt').addClass('is-selected');
                $('#histAjusteFornecedorWrap').toggle(enviarDev);
            }

            var estAtualBase = parseInt(histProdutoAtual.estoque, 10) || 0;
            var varsCont = $.grep(histVariacoesAtuais || [], function (v) {
                return parseInt(v.controla_estoque, 10) === 1;
            });
            if (varsCont.length > 0) {
                var varSelId = parseInt($('#histAjusteVariacao').val(), 10) || 0;
                var varObj = $.grep(varsCont, function (v) { return parseInt(v.id, 10) === varSelId; })[0];
                if (varObj) {
                    estAtualBase = parseInt(varObj.estoque, 10) || 0;
                }
            }

            var qtd = Math.max(0, parseInt($('#histAjusteQtd').val(), 10) || 0);
            var estNovo = (tipo === 'saida' || tipo === 'avaria') ? (estAtualBase - qtd) : (estAtualBase + qtd);
            var corNovo = estNovo < 0 ? '#dc2626' : 'var(--hcd-text)';
            $('#histAjustePreviewSaldo').html(estAtualBase + ' &rarr; <span style="color:' + corNovo + ';">' + estNovo + ' un.</span>');
        }

        $(document).on('click', '#btnAbrirAjusteEstoqueHist', function () {
            if ($(this).prop('disabled') || $(this).hasClass('is-disabled-action')) return;
            if (!$('#hist-ajuste-overlay').length) return;

            var varsCont = $.grep(histVariacoesAtuais || [], function (v) {
                return parseInt(v.controla_estoque, 10) === 1;
            });
            if (histVariacoesAtuais && histVariacoesAtuais.length > 0 && varsCont.length === 0) {
                Swal.fire('Atenção', 'Todas as variações deste produto estão configuradas como Sempre em Estoque.', 'info');
                return;
            }

            if (varsCont.length > 0) {
                var optsHtml = '';
                $.each(varsCont, function (_, v) {
                    optsHtml += '<option value="' + v.id + '">' + escapeHtml(v.nome) + ' (Estoque: ' + v.estoque + ')</option>';
                });
                $('#histAjusteVariacao').html(optsHtml);
                $('#histAjusteVarWrap').show();
            } else {
                $('#histAjusteVariacao').empty();
                $('#histAjusteVarWrap').hide();
            }

            $('#histAjusteResumoProd').html(
                '<div><strong>Produto:</strong> ' + escapeHtml(histProdutoAtual.descricao) + '</div>' +
                '<div><strong>Estoque atual total:</strong> <strong style="color:#2563eb;">' + (parseInt(histProdutoAtual.estoque, 10) || 0) + ' un.</strong></div>'
            );
            $('input[name="hist_ajuste_tipo"][value="entrada"]').prop('checked', true);
            $('input[name="hist_ajuste_dev_pc"][value="1"]').prop('checked', true);
            $('#histAjusteFornecedor').val('');
            $('#histAjusteQtd').val(1);
            $('#histAjusteMotivo').val('');
            $('#btnConfirmarAjusteHist').prop('disabled', false);
            $('#btnConfirmarAjusteTexto').text('Confirmar');
            atualizarPreviewAjusteOverlay();
            lockHistModalScroll();
            $('#hist-ajuste-overlay').addClass('open');
            setTimeout(function () { $('#histAjusteQtd').focus().select(); }, 60);
        });

        $(document).on('change input', '#histAjusteVariacao, input[name="hist_ajuste_tipo"], input[name="hist_ajuste_dev_pc"], #histAjusteQtd', atualizarPreviewAjusteOverlay);
        $(document).on('click', '#btnFecharAjusteOverlay, #btnVoltarAjusteOverlay', fecharAjusteOverlay);
        $(document).on('click', '#hist-ajuste-overlay', function (e) {
            if (e.target === this) fecharAjusteOverlay();
        });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                if ($('#hist-ajuste-overlay').hasClass('open')) fecharAjusteOverlay();
                if ($('#hist-cancel-overlay').hasClass('open')) fecharCancelOverlay();
            }
        });

        $(document).on('click', '#btnConfirmarAjusteHist', function () {
            var $btn = $(this);
            if ($btn.prop('disabled')) return;
            var qtd = parseInt($('#histAjusteQtd').val(), 10) || 0;
            if (qtd <= 0) {
                Swal.fire('Atenção', 'Informe uma quantidade maior que zero.', 'warning');
                return;
            }
            var tipo = $('input[name="hist_ajuste_tipo"]:checked').val() || 'entrada';
            if (tipo !== 'saida' && tipo !== 'avaria') tipo = 'entrada';
            var motivo = $.trim($('#histAjusteMotivo').val() || '');
            var varId = $('#histAjusteVarWrap').is(':visible') ? (parseInt($('#histAjusteVariacao').val(), 10) || 0) : 0;
            var enviarDevPc = tipo === 'avaria' && $('input[name="hist_ajuste_dev_pc"]:checked').val() === '1' ? 1 : 0;
            var fornAjuste = enviarDevPc ? $.trim($('#histAjusteFornecedor').val() || '') : '';

            $btn.prop('disabled', true);
            $('#btnConfirmarAjusteTexto').text('Salvando...');

            $.ajax({
                type: 'POST',
                url: '<?= base_url() ?>index.php/produtos/atualizar_estoque',
                dataType: 'json',
                data: {
                    id: ID_PRODUTO_VIEW,
                    tipo: tipo,
                    estoque: qtd,
                    motivo: motivo,
                    variacao_id: varId > 0 ? varId : '',
                    enviar_devolucao_pc: enviarDevPc,
                    fornecedor: fornAjuste,
                    ajax: 1
                }
            }).done(function (resp) {
                if (!resp || !resp.result) {
                    Swal.fire('Erro!', (resp && resp.message) || 'Não foi possível atualizar o estoque.', 'error');
                    $btn.prop('disabled', false);
                    $('#btnConfirmarAjusteTexto').text('Confirmar');
                    return;
                }
                fecharAjusteOverlay();

                if (resp.produto) {
                    histProdutoAtual.estoque = parseInt(resp.produto.estoque, 10) || 0;
                    $('#produto-estoque-val').text(histProdutoAtual.estoque);
                    $('#histEstoqueAtualVal').text(histProdutoAtual.estoque);
                    if (Array.isArray(resp.produto.variacoes)) {
                        $.each(resp.produto.variacoes, function (_, vUpd) {
                            $('[data-var-estoque-id="' + vUpd.id + '"]').html(
                                parseInt(vUpd.controla_estoque, 10) === 1
                                    ? ('<strong>' + (parseInt(vUpd.estoque, 10) || 0) + '</strong>')
                                    : '<span class="badge" style="background-color: #0ea5e9; border-color: #0ea5e9;">&infin; Sempre</span>'
                            );
                        });
                        histVariacoesAtuais = $.map(resp.produto.variacoes, function (vUpd) {
                            return {
                                id: parseInt(vUpd.id, 10) || 0,
                                nome: String(vUpd.nome || ''),
                                estoque: parseInt(vUpd.estoque, 10) || 0,
                                controla_estoque: parseInt(vUpd.controla_estoque, 10) === 1 ? 1 : 0
                            };
                        });
                    }
                }

                var bannerHtml = '<strong>' + escapeHtml(resp.message || 'Estoque atualizado com sucesso!') + '</strong>';
                if (resp.enviou_devolucao_pc && resp.url_devolucao_fornecedor) {
                    bannerHtml += '<br><small>Peça listada em <a href="' + escapeHtml(resp.url_devolucao_fornecedor) + '" target="_blank" style="font-weight:700; text-decoration:underline;">Pedido de Compra &rarr; Devolução</a>.</small>';
                }
                exibirFeedbackHist(bannerHtml);

                if (window.showMaposToast) {
                    window.showMaposToast(resp.message || 'Estoque atualizado com sucesso!', 'success', 2600);
                }

                recarregarHistoricoView();
            }).fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação ao atualizar estoque.';
                Swal.fire('Erro!', msg, 'error');
                $btn.prop('disabled', false);
                $('#btnConfirmarAjusteTexto').text('Confirmar');
            });
        });

        function exibirFeedbackHist(html) {
            $('#histFeedbackBannerView')
                .html('<div class="hist-feedback-banner"><div>' + html + '</div><button type="button" class="hist-feedback-close" aria-label="Fechar">×</button></div>')
                .show();
        }
        $(document).on('click', '.hist-feedback-close', function () {
            $('#histFeedbackBannerView').hide().empty();
        });

        function fecharCancelOverlay() {
            $('#hist-cancel-overlay').removeClass('open');
            $('#histTrocaDropdown').removeClass('open').empty();
            unlockHistModalScroll();
        }

        function parseMoneyBr(val) {
            if (window.MaposMoneyInput && typeof window.MaposMoneyInput.parse === 'function') {
                return window.MaposMoneyInput.parse(val);
            }
            var s = String(val || '').replace(/\s+/g, '').replace(/\./g, '').replace(',', '.');
            var n = parseFloat(s);
            return isNaN(n) ? 0 : n;
        }

        function formatMoneyInputVal(n) {
            var v = Math.max(0, parseFloat(n) || 0);
            return v.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        var histTrocaProdSel = null;
        var histTrocaSearchTimer = null;
        var histTrocaSearchXhr = null;
        var histDevPcTouched = false;

        function bindHistMoneyInput() {
            var el = document.getElementById('histTrocaPrecoUnit');
            if (!el || el.dataset.moneyBound === '1') return;
            el.dataset.moneyBound = '1';
            if (window.MaposMoneyInput && typeof window.MaposMoneyInput.attach === 'function') {
                window.MaposMoneyInput.attach(el, { allowZero: true });
            }
        }

        function buscarProdutosTrocaHist(q) {
            if (histTrocaSearchXhr && histTrocaSearchXhr.readyState !== 4) {
                histTrocaSearchXhr.abort();
            }
            var $dd = $('#histTrocaDropdown');
            histTrocaSearchXhr = $.ajax({
                type: 'GET',
                url: '<?= base_url() ?>index.php/produtos/buscar_para_troca',
                dataType: 'json',
                data: { q: q || '' }
            }).done(function (res) {
                var itens = (res && res.result && Array.isArray(res.itens)) ? res.itens : [];
                if (!itens.length) {
                    $dd.html('<div style="padding:10px; font-size:12px; color:var(--hcd-muted); text-align:center;">Nenhum produto encontrado.</div>').addClass('open');
                    return;
                }
                var html = '';
                itens.forEach(function (p, idx) {
                    var estLbl = p.sempre_em_estoque ? '∞' : (p.estoque + ' un.');
                    html += '<div class="hist-troca-opt" data-idx="' + idx + '">' +
                        '<span class="hist-troca-opt-main" title="' + escapeHtml(p.descricao) + '">' + escapeHtml(p.descricao) + '</span>' +
                        '<span class="hist-troca-opt-meta">' + fmtBrl(p.preco) + ' • Est: ' + estLbl + '</span>' +
                        '</div>';
                });
                $dd.data('itens', itens).html(html).addClass('open');
            });
        }

        function selecionarProdutoTrocaHist(p) {
            histTrocaProdSel = p;
            $('#histTrocaDropdown').removeClass('open').empty();
            $('#histTrocaSearchBox').hide();
            var estLbl = p.sempre_em_estoque ? 'Sempre em estoque' : ('Estoque: ' + p.estoque + ' un.');
            $('#histTrocaSelNome').text(p.descricao);
            $('#histTrocaSelMeta').text(fmtBrl(p.preco) + ' • ' + estLbl);
            $('#histTrocaSelectedCard').show();
            $('#histTrocaFieldsRow').show();
            $('#histTrocaQtd').val(1);
            bindHistMoneyInput();
            $('#histTrocaPrecoUnit').val(formatMoneyInputVal(p.preco));
            atualizarPreviewCancelamento();
        }

        function limparProdutoTrocaHist() {
            histTrocaProdSel = null;
            $('#histTrocaSelectedCard').hide();
            $('#histTrocaFieldsRow').hide();
            $('#histTrocaDifStrip').hide();
            $('#histTrocaCobrarWrap').hide();
            $('#histTrocaBuscaInput').val('');
            $('#histTrocaSearchBox').show();
            atualizarPreviewCancelamento();
        }

        function estimarNovoLiquidoVenda(res, novoBrutoEst, baseVenda) {
            if (novoBrutoEst <= 0.004) return 0;
            var vendaObj = res && res.venda ? res.venda : {};
            var descAtual = parseFloat(vendaObj.desconto) || 0;
            var tipoDesc = vendaObj.tipo_desconto === 'porcento' ? 'porcento' : 'real';
            var valDescVenda = parseFloat(vendaObj.valor_desconto) || 0;
            if (descAtual <= 0 && baseVenda > 0 && valDescVenda > baseVenda) {
                var ratio = (valDescVenda - baseVenda) / baseVenda;
                return Math.round(novoBrutoEst * (1 + ratio) * 100) / 100;
            }
            if (tipoDesc === 'porcento') {
                var pct = Math.min(100, Math.max(0, descAtual));
                return Math.round(Math.max(0, novoBrutoEst - (novoBrutoEst * pct / 100)) * 100) / 100;
            }
            var descReal = Math.min(novoBrutoEst, Math.max(0, descAtual));
            return Math.round(Math.max(0, novoBrutoEst - descReal) * 100) / 100;
        }

        function renderDebitosCancelOverlay(res) {
            var cli = res && res.cliente ? res.cliente : {};
            var isCons = !!cli.is_consumidor_final || (parseInt(cli.id, 10) || 0) <= 0;
            var debitos = Array.isArray(cli.debitos_abertos) ? cli.debitos_abertos : [];
            var totalDeb = parseFloat(cli.total_debitos) || 0;

            $('#histDestOptCredito').toggleClass('is-disabled-action', isCons).attr('title', isCons ? 'Indisponível para Consumidor Final.' : '');
            $('#histDestOptCredito input').prop('disabled', isCons);
            $('#histTrocaAcaoDebitoOpt').toggleClass('is-disabled-action', isCons).attr('title', isCons ? 'Indisponível para Consumidor Final.' : '');
            $('#histTrocaAcaoDebitoOpt input').prop('disabled', isCons);
            if (isCons && $('input[name="hist_troca_acao_pos"]:checked').val() === 'debito_pendente') {
                $('input[name="hist_troca_acao_pos"][value="receita_paga"]').prop('checked', true);
            }

            var $optAbat = $('#histDestOptAbatimento');
            var $radioAbat = $optAbat.find('input[type="radio"]');

            if (isCons || debitos.length === 0) {
                $optAbat.addClass('is-disabled-action').attr('title', isCons ? 'Indisponível para Consumidor Final.' : 'Este cliente não possui débitos em aberto para abater.');
                $radioAbat.prop('disabled', true).attr('aria-disabled', 'true');
                if ($radioAbat.is(':checked')) {
                    $('input[name="hist_destino_fin"][value="' + (isCons ? 'devolucao' : 'credito') + '"]').prop('checked', true);
                }
                $('#histDebitosTotalBadge').text('');
                $('#histDestAbatimentoSub').text(isCons ? 'Indisponível para Consumidor Final' : 'Nenhum débito em aberto');
                $('#histDebitosList').empty();
            } else {
                $optAbat.removeClass('is-disabled-action').attr('title', 'Abater débitos em aberto do cliente');
                $radioAbat.prop('disabled', false).removeAttr('aria-disabled');
                $('#histDebitosTotalBadge').text('• ' + fmtBrl(totalDeb));
                $('#histDestAbatimentoSub').text(debitos.length + ' lançamento(s) • ' + fmtBrl(totalDeb));
                var html = '';
                debitos.forEach(function (deb) {
                    html += '<label class="hist-debito-row">' +
                        '<span class="hist-debito-row-left">' +
                        '<input type="checkbox" class="hist-debito-check" value="' + deb.id + '" data-valor="' + deb.valor + '" checked />' +
                        '<span class="hist-debito-desc" title="' + escapeHtml(deb.descricao) + '">' + escapeHtml(deb.descricao) + ' • Venc. ' + escapeHtml(deb.vencimento) + '</span>' +
                        '</span>' +
                        '<strong>' + fmtBrl(deb.valor) + '</strong>' +
                        '</label>';
                });
                $('#histDebitosList').html(html);
            }
            if (isCons && $('#histDestOptCredito input').is(':checked')) {
                $('input[name="hist_destino_fin"][value="devolucao"]').prop('checked', true);
            }
        }

        function atualizarPreviewCancelamento() {
            if (!histItemSelecionado || !histProdutoAtual) return;
            var it = histItemSelecionado;
            var maxQtd = parseFloat(it.quantidade) || 1;
            var qtdCancel = parseInt($('#histCancelQtd').val(), 10) || 1;
            if (qtdCancel < 1) qtdCancel = 1;
            if (qtdCancel > maxQtd) qtdCancel = Math.floor(maxQtd) || 1;
            $('#histCancelQtd').val(qtdCancel);

            var motivoVal = $('input[name="hist_motivo"]:checked').val() || 'devolucao';
            var motivo = (motivoVal === 'avaria' || motivoVal === 'troca') ? motivoVal : 'devolucao';
            var retornar = (motivo === 'devolucao');
            var isTroca = (motivo === 'troca');
            var trocaModo = $('input[name="hist_troca_modo"]:checked').val() === 'outro' ? 'outro' : 'mesma';
            var isTrocaOutro = isTroca && trocaModo === 'outro';
            var contabCusto = isTroca && $('#histTrocaContabilizarCusto').is(':checked');

            $('input[name="hist_motivo"]').each(function () {
                $(this).closest('.hist-seg-opt').toggleClass('is-selected', $(this).is(':checked'));
            });
            $('input[name="hist_troca_modo"]').each(function () {
                $(this).closest('.hist-seg-opt').toggleClass('is-selected', $(this).is(':checked'));
            });
            $('#histCancelQtdLabel').text(isTroca ? 'Quantidade a trocar' : 'Quantidade a cancelar');
            $('#histTrocaWrap').toggle(isTroca);
            $('#histTrocaOutroWrap').css('display', isTrocaOutro ? 'flex' : 'none');

            var enviarDevPc = $('#histEnviarDevPcChk').is(':checked');
            $('#histCancelFornecedorWrap').toggle(enviarDevPc);

            var controlaEst = (histResumoCancelAtual && histResumoCancelAtual.item && typeof histResumoCancelAtual.item.variacao_controla_estoque !== 'undefined')
                ? (parseInt(histResumoCancelAtual.item.variacao_controla_estoque, 10) === 1)
                : (parseInt(histProdutoAtual.controla_estoque, 10) === 1);
            $('#histLabelQtdEstoque').text(controlaEst ? ('+' + qtdCancel) : '');

            var valorPorUn = maxQtd > 0 ? ((parseFloat(it.subTotal) || 0) / maxQtd) : (parseFloat(it.precoUnit) || 0);
            var valorCancelado = Math.round(qtdCancel * valorPorUn * 100) / 100;
            var custoUnit = (histResumoCancelAtual && histResumoCancelAtual.item)
                ? (parseFloat(histResumoCancelAtual.item.custoUnit) || 0)
                : (parseFloat(it.custoUnit) || 0);
            var custoCancelado = Math.round(qtdCancel * custoUnit * 100) / 100;

            if (custoCancelado > 0.004) {
                $('#histTrocaCustoPill').text(fmtBrl(custoCancelado)).toggle(contabCusto);
            } else {
                $('#histTrocaCustoPill').hide();
            }

            var baseVenda = (histResumoCancelAtual && histResumoCancelAtual.venda)
                ? (parseFloat(histResumoCancelAtual.venda.valorTotal) || it.subTotal)
                : (it.valorTotalVenda > 0 ? it.valorTotalVenda : it.subTotal);
            var faturado = (histResumoCancelAtual && histResumoCancelAtual.venda)
                ? (parseInt(histResumoCancelAtual.venda.faturado, 10) === 1)
                : (parseInt(it.faturado, 10) === 1);
            var receitaPago = (histResumoCancelAtual && histResumoCancelAtual.venda)
                ? (parseFloat(histResumoCancelAtual.venda.receita_pago) || 0)
                : (parseFloat(it.receitaPago) || 0);
            var saldoCli = (histResumoCancelAtual && histResumoCancelAtual.cliente)
                ? (parseFloat(histResumoCancelAtual.cliente.saldo_credito) || 0)
                : 0;
            var isCons = (histResumoCancelAtual && histResumoCancelAtual.cliente)
                ? (!!histResumoCancelAtual.cliente.is_consumidor_final || (parseInt(histResumoCancelAtual.cliente.id, 10) || 0) <= 0)
                : ((parseInt(it.idClientes, 10) || 0) <= 0);
            var despAtual = (histResumoCancelAtual && histResumoCancelAtual.venda)
                ? (parseFloat(histResumoCancelAtual.venda.despesa_total) || 0)
                : (parseFloat(it.despesaValor) || 0);
            var isOsOrigem = it.tipoOrigem === 'os';
            var docTitulo = isOsOrigem ? ('O.S. #' + it.idVendas) : ('Venda #' + it.idVendas);
            var fornTxt = $.trim($('#histCancelFornecedor').val());

            var diferencaTroca = 0;
            var novoProdValor = 0;
            var novoProdQtd = Math.max(1, parseInt($('#histTrocaQtd').val(), 10) || 1);
            var mostraDestino = false;
            var excedentePago = 0;

            if (isTrocaOutro && histTrocaProdSel) {
                var precoNovo = parseMoneyBr($('#histTrocaPrecoUnit').val());
                novoProdValor = Math.round(novoProdQtd * precoNovo * 100) / 100;
                diferencaTroca = Math.round((novoProdValor - valorCancelado) * 100) / 100;

                $('#histTrocaDifStrip').show();
                $('#histTrocaDifResumo').text('Original ' + fmtBrl(valorCancelado) + ' → Novo ' + fmtBrl(novoProdValor));
                var $badge = $('#histTrocaDifBadge').removeClass('is-credit is-debit is-even');
                if (diferencaTroca < -0.009) {
                    $badge.addClass('is-credit').text('Crédito ' + fmtBrl(Math.abs(diferencaTroca)));
                } else if (diferencaTroca > 0.009) {
                    $badge.addClass('is-debit').text('Diferença +' + fmtBrl(diferencaTroca));
                } else {
                    $badge.addClass('is-even').text('Mesmo valor');
                }

                if (diferencaTroca > 0.009) {
                    $('#histTrocaCobrarWrap').css('display', 'flex');
                    if (faturado) {
                        $('#histTrocaCobrarNote').hide();
                        $('#histTrocaCobrarOpcoes').css('display', 'flex');
                        $('input[name="hist_troca_acao_pos"]').each(function () {
                            $(this).closest('.hist-seg-opt').toggleClass('is-selected', $(this).is(':checked'));
                        });
                        var acaoPos = $('input[name="hist_troca_acao_pos"]:checked').val() || 'debito_pendente';
                        $('#histTrocaVencWrap').toggle(acaoPos === 'debito_pendente');
                        $('#histTrocaFormaWrap').toggle(acaoPos === 'receita_paga');
                        var mostraUsarCred = !isCons && saldoCli > 0.009 && acaoPos !== 'sem_cobranca';
                        $('#histTrocaUsarCredWrap').css('display', mostraUsarCred ? 'flex' : 'none');
                        if (mostraUsarCred) {
                            $('#histTrocaSaldoCredLbl').text('(' + fmtBrl(saldoCli) + ')');
                        }
                    } else {
                        $('#histTrocaCobrarOpcoes').hide();
                        $('#histTrocaCobrarNote').text('Como a ' + docTitulo + ' ainda não foi faturada, o novo total será atualizado nela.').show();
                    }
                } else {
                    $('#histTrocaCobrarWrap').hide();
                }

                if (diferencaTroca < -0.009) {
                    var novoBrutoTroca = Math.max(0, Math.round((baseVenda + diferencaTroca) * 100) / 100);
                    var novoLiqTroca = estimarNovoLiquidoVenda(histResumoCancelAtual || { venda: { desconto: 0, tipo_desconto: 'real', valor_desconto: it.valorDescontoVenda } }, novoBrutoTroca, baseVenda);
                    excedentePago = Math.max(0, Math.round((receitaPago - novoLiqTroca) * 100) / 100);
                    mostraDestino = excedentePago > 0.009;
                }
            } else {
                $('#histTrocaDifStrip').hide();
                $('#histTrocaCobrarWrap').hide();
                if (!isTroca) {
                    var novoBrutoEst = Math.max(0, Math.round((baseVenda - valorCancelado) * 100) / 100);
                    var novoLiqEst = estimarNovoLiquidoVenda(histResumoCancelAtual || { venda: { desconto: 0, tipo_desconto: 'real', valor_desconto: it.valorDescontoVenda } }, novoBrutoEst, baseVenda);
                    excedentePago = novoBrutoEst <= 0.004 ? receitaPago : Math.max(0, Math.round((receitaPago - novoLiqEst) * 100) / 100);
                    mostraDestino = excedentePago > 0.009;
                }
            }

            $('#histDestOptSemAjuste').toggle(isTrocaOutro);
            $('#histDestinoPagoWrap').toggle(mostraDestino);
            if (mostraDestino) {
                $('#histDestinoPagoTitle').html((isTrocaOutro ? 'Saldo a favor do cliente: ' : 'Destino do valor já pago: ') + '<strong id="histValorExcedenteTxt" style="color:var(--hcd-accent);">' + fmtBrl(excedentePago) + '</strong>');
                var dest = $('input[name="hist_destino_fin"]:checked').val() || (isCons ? 'devolucao' : 'credito');
                if (dest === 'sem_ajuste' && !isTrocaOutro) {
                    dest = isCons ? 'devolucao' : 'credito';
                    $('input[name="hist_destino_fin"][value="' + dest + '"]').prop('checked', true);
                }
                if ((dest === 'credito' || dest === 'abatimento') && $('input[name="hist_destino_fin"][value="' + dest + '"]').prop('disabled')) {
                    dest = isCons ? 'devolucao' : 'credito';
                    $('input[name="hist_destino_fin"][value="' + dest + '"]').prop('checked', true);
                }
                $('input[name="hist_destino_fin"]').each(function () {
                    $(this).closest('.hist-radio-opt').toggleClass('is-selected', $(this).is(':checked'));
                });
                $('#histDebitosBox').toggle(dest === 'abatimento');
                if (dest === 'abatimento') {
                    var somaSel = 0;
                    $('.hist-debito-check:checked').each(function () {
                        somaSel += parseFloat($(this).attr('data-valor')) || 0;
                    });
                    $('#histSobraRow').toggle(excedentePago > somaSel + 0.009);
                }
            }

            var linhas = [];
            if (isTroca && !isTrocaOutro) {
                linhas.push('<div><i class="bx bx-transfer-alt"></i> <strong>' + docTitulo + ':</strong> mantida ativa sem alterar valor ou receita.</div>');
                if (controlaEst) {
                    linhas.push('<div><i class="bx bx-package"></i> <strong>Estoque:</strong> -' + qtdCancel + ' un. retirada para o cliente.</div>');
                }
                if (contabCusto && custoCancelado > 0.004) {
                    linhas.push('<div style="color:#d97706;"><i class="bx bx-trending-up"></i> <strong>Custo da avaria:</strong> +' + fmtBrl(custoCancelado) + ' somado na despesa.</div>');
                } else {
                    linhas.push('<div><i class="bx bx-check-shield"></i> <strong>Custo da avaria:</strong> não contabilizado na despesa.</div>');
                }
            } else if (isTrocaOutro) {
                if (!histTrocaProdSel) {
                    linhas.push('<div><i class="bx bx-search"></i> Selecione o produto substituto acima para calcular o abatimento.</div>');
                } else {
                    linhas.push('<div><i class="bx bx-repost"></i> <strong>' + docTitulo + ':</strong> substitui ' + qtdCancel + ' un. por ' + novoProdQtd + 'x <strong>' + escapeHtml(histTrocaProdSel.descricao) + '</strong>.</div>');
                    if (diferencaTroca > 0.009 && faturado) {
                        var acaoPosPrev = $('input[name="hist_troca_acao_pos"]:checked').val() || 'debito_pendente';
                        var usarCredPrev = $('#histTrocaUsarCredito').is(':checked') && saldoCli > 0.009 && acaoPosPrev !== 'sem_cobranca';
                        var abatCredPrev = usarCredPrev ? Math.min(saldoCli, diferencaTroca) : 0;
                        var restPrev = Math.max(0, diferencaTroca - abatCredPrev);
                        if (acaoPosPrev === 'sem_cobranca') {
                            linhas.push('<div><i class="bx bx-gift"></i> <strong>Diferença:</strong> ' + fmtBrl(diferencaTroca) + ' abonada.</div>');
                        } else if (restPrev <= 0.009) {
                            linhas.push('<div><i class="bx bx-credit-card"></i> <strong>Diferença:</strong> quitada integralmente com crédito do cliente.</div>');
                        } else {
                            linhas.push('<div><i class="bx bx-wallet"></i> <strong>Diferença:</strong> ' + fmtBrl(restPrev) + (acaoPosPrev === 'receita_paga' ? ' recebida hoje' : ' em débito pendente') + (abatCredPrev > 0.009 ? ' + ' + fmtBrl(abatCredPrev) + ' de crédito.' : '.') + '</div>');
                        }
                    } else if (diferencaTroca < -0.009 && mostraDestino) {
                        var dEsc = $('input[name="hist_destino_fin"]:checked').val() || 'credito';
                        var dTxt = dEsc === 'credito' ? 'lançado como crédito' : (dEsc === 'devolucao' ? 'devolvido em dinheiro' : (dEsc === 'abatimento' ? 'abatido em débitos' : 'sem ajuste financeiro'));
                        linhas.push('<div><i class="bx bx-credit-card"></i> <strong>Saldo:</strong> ' + fmtBrl(excedentePago) + ' ' + dTxt + '.</div>');
                    }
                    linhas.push('<div><i class="bx bx-check-shield"></i> <strong>Custo da avaria:</strong> ' + (contabCusto ? ('contabilizado (+' + fmtBrl(custoCancelado) + ')') : 'não contabilizado') + '.</div>');
                }
            } else {
                var novoBrutoPrev = Math.max(0, Math.round((baseVenda - valorCancelado) * 100) / 100);
                var novoLiqPrev = estimarNovoLiquidoVenda(histResumoCancelAtual || { venda: { desconto: 0, tipo_desconto: 'real', valor_desconto: it.valorDescontoVenda } }, novoBrutoPrev, baseVenda);
                if (novoBrutoPrev <= 0.004 && baseVenda <= it.subTotal + 0.004 && qtdCancel >= maxQtd) {
                    linhas.push('<div><i class="bx bx-wallet"></i> <strong>' + docTitulo + ':</strong> marcada como cancelada e receitas ajustadas.</div>');
                } else {
                    linhas.push('<div><i class="bx bx-wallet"></i> <strong>Receitas:</strong> novo total estimado em <strong>' + fmtBrl(novoLiqPrev) + '</strong>.</div>');
                }
                if (retornar && controlaEst) {
                    linhas.push('<div><i class="bx bx-package"></i> <strong>Estoque:</strong> +' + qtdCancel + ' un. retornam ao estoque.</div>');
                } else if (!retornar && faturado && (despAtual > 0 || custoCancelado > 0)) {
                    linhas.push('<div style="color:#d97706;"><i class="bx bx-shield-x"></i> <strong>Despesa:</strong> mantida em <strong>' + fmtBrl(despAtual) + '</strong> por avaria.</div>');
                }
            }

            if (enviarDevPc) {
                linhas.push('<div><i class="bx bx-send"></i> <strong>Fornecedor:</strong> envia para aba Devoluções' + (fornTxt ? ' • ' + escapeHtml(fornTxt) : '') + '.</div>');
            }

            $('#histCancelPreview').html(linhas.join(''));
        }

        $(document).on('click', '.btn-cancelar-item-hist', function () {
            var origem = $(this).attr('data-origem') === 'os' ? 'os' : 'venda';
            var idx = parseInt($(this).data('idx'), 10);
            var it = origem === 'os' ? histItensOsAtuais[idx] : histItensAtuais[idx];
            if (!it) return;
            it.tipoOrigem = origem;
            histItemSelecionado = it;
            histResumoCancelAtual = null;
            histDevPcTouched = false;
            histTrocaProdSel = null;

            if ($('#hist-cancel-overlay').parent()[0] !== document.body) {
                $('#hist-cancel-overlay').appendTo(document.body);
            }
            lockHistModalScroll();

            var docRotulo = origem === 'os' ? 'O.S.' : 'Venda';
            var qtdAcaoLbl = origem === 'os' ? 'lançada' : 'vendida';
            $('#histCancelHeaderTitle').html('<i class="bx bx-revision"></i> Ocorrência — ' + docRotulo + ' #' + it.idVendas);

            $('#histCancelResumoItem').html(
                '<div class="hist-resumo-top"><strong>' + docRotulo + ' #' + it.idVendas + ' • ' + escapeHtml(it.dataVenda) + '</strong><span>' + escapeHtml(it.nomeCliente) + '</span></div>' +
                '<div class="hist-resumo-prod">' + escapeHtml(histProdutoAtual.descricao) + (it.variacaoNome ? ' - ' + escapeHtml(it.variacaoNome) : '') + '</div>' +
                '<div class="hist-resumo-meta">' + it.quantidade + ' un. × ' + fmtBrl(it.precoUnit) + ' = <strong>' + fmtBrl(it.subTotal) + '</strong>' + (it.custoUnit > 0 ? ' • Custo ' + fmtBrl(it.custoUnit) : '') + '</div>'
            );

            var maxQtd = parseInt(it.quantidade, 10) || 1;
            $('#histCancelQtd').attr('max', maxQtd).val(1);
            $('#histCancelQtdInfo').text('de ' + maxQtd + ' ' + qtdAcaoLbl);
            $('#histCancelQtdWrap').toggle(maxQtd > 1);

            $('input[name="hist_motivo"][value="devolucao"]').prop('checked', true);
            $('input[name="hist_troca_modo"][value="mesma"]').prop('checked', true);
            $('#histTrocaContabilizarCusto').prop('checked', false);
            $('#histTrocaUsarCredito').prop('checked', false);
            $('input[name="hist_troca_acao_pos"][value="debito_pendente"]').prop('checked', true);
            $('#histTrocaVencimento').val(isoHojeLocal());
            $('#histTrocaFormaPgto').val('Dinheiro');
            limparProdutoTrocaHist();
            $('#histEnviarDevPcChk').prop('checked', false);
            $('input[name="hist_destino_fin"][value="credito"]').prop('checked', true);
            $('#histSobraDestino').val('credito');
            $('#histCancelObs').val('');
            $('#histCancelFornecedor').val('');
            renderDebitosCancelOverlay({ cliente: { id: it.idClientes, is_consumidor_final: !it.idClientes, debitos_abertos: [], total_debitos: 0 } });
            $('#btnConfirmarCancelItem').prop('disabled', true);
            $('#btnConfirmarCancelTexto').text('Carregando...');
            atualizarPreviewCancelamento();
            $('#hist-cancel-overlay').addClass('open');

            var urlResumo = origem === 'os'
                ? ('<?= base_url() ?>index.php/produtos/resumo_cancelamento_item_os/' + it.idItens)
                : ('<?= base_url() ?>index.php/produtos/resumo_cancelamento_item/' + it.idItens);

            $.getJSON(urlResumo, { _: Date.now() }, function (res) {
                if (!res || !res.result || !histItemSelecionado || histItemSelecionado.idItens !== it.idItens || histItemSelecionado.tipoOrigem !== origem) return;
                histResumoCancelAtual = res;
                atualizarDatalistFornecedores(res.fornecedores_sugestoes);
                var saldoCli = parseFloat(res.cliente && res.cliente.saldo_credito) || 0;
                $('#histCancelResumoItem').html(
                    '<div class="hist-resumo-top"><strong>' + docRotulo + ' #' + res.venda.idVendas + ' • ' + escapeHtml(res.venda.dataVenda) + '</strong><span>' + escapeHtml(res.cliente.nome) + (saldoCli > 0 ? ' <strong style="color:#16a34a;">• Crédito ' + fmtBrl(saldoCli) + '</strong>' : '') + '</span></div>' +
                    '<div class="hist-resumo-prod">' + escapeHtml(histProdutoAtual.descricao) + (res.item.variacaoNome ? ' - ' + escapeHtml(res.item.variacaoNome) : '') + '</div>' +
                    '<div class="hist-resumo-meta">' + res.item.quantidade + ' un. × ' + fmtBrl(res.item.precoUnit) + ' = <strong>' + fmtBrl(res.item.subTotal) + '</strong>' + (res.item.custoUnit > 0 ? ' • Custo ' + fmtBrl(res.item.custoUnit) : '') + '</div>'
                );
                renderDebitosCancelOverlay(res);
                $('#btnConfirmarCancelItem').prop('disabled', false);
                $('#btnConfirmarCancelTexto').text('Confirmar');
                atualizarPreviewCancelamento();
            }).fail(function () {
                fecharCancelOverlay();
                if (window.Swal) Swal.fire('Erro!', 'Falha ao carregar dados do item.', 'error');
            });
        });

        $(document).on('click', '#btnHistQtdMenos', function () {
            var v = parseInt($('#histCancelQtd').val(), 10) || 1;
            if (v > 1) $('#histCancelQtd').val(v - 1).trigger('change');
        });
        $(document).on('click', '#btnHistQtdMais', function () {
            if (!histItemSelecionado) return;
            var maxQtd = parseInt(histItemSelecionado.quantidade, 10) || 1;
            var v = parseInt($('#histCancelQtd').val(), 10) || 1;
            if (v < maxQtd) $('#histCancelQtd').val(v + 1).trigger('change');
        });
        $(document).on('click', '#btnHistQtdTodas', function () {
            if (!histItemSelecionado) return;
            $('#histCancelQtd').val(parseInt(histItemSelecionado.quantidade, 10) || 1).trigger('change');
        });
        $(document).on('change', 'input[name="hist_motivo"]', function () {
            if (!histDevPcTouched) {
                var mv = $(this).val();
                $('#histEnviarDevPcChk').prop('checked', mv === 'avaria' || mv === 'troca');
            }
            atualizarPreviewCancelamento();
        });
        $(document).on('change', 'input[name="hist_troca_modo"]', function () {
            atualizarPreviewCancelamento();
            if ($(this).val() === 'outro' && !histTrocaProdSel) {
                buscarProdutosTrocaHist($('#histTrocaBuscaInput').val());
            }
        });
        $(document).on('focus', '#histTrocaBuscaInput', function () {
            if (!$('#histTrocaDropdown').hasClass('open')) {
                buscarProdutosTrocaHist($(this).val());
            }
        });
        $(document).on('input', '#histTrocaBuscaInput', function () {
            var q = $(this).val();
            clearTimeout(histTrocaSearchTimer);
            histTrocaSearchTimer = setTimeout(function () {
                buscarProdutosTrocaHist(q);
            }, 180);
        });
        $(document).on('click', '.hist-troca-opt', function () {
            var idx = parseInt($(this).attr('data-idx'), 10);
            var itens = $('#histTrocaDropdown').data('itens') || [];
            if (itens[idx]) selecionarProdutoTrocaHist(itens[idx]);
        });
        $(document).on('click', '#btnHistTrocaLimparProd', limparProdutoTrocaHist);
        $(document).on('click', function (e) {
            if (!$(e.target).closest('#histTrocaSearchBox').length) {
                $('#histTrocaDropdown').removeClass('open');
            }
        });
        $(document).on('change', '#histEnviarDevPcChk', function () {
            histDevPcTouched = true;
            atualizarPreviewCancelamento();
        });
        $(document).on('input change', '#histCancelQtd, #histCancelFornecedor, #histTrocaContabilizarCusto, #histTrocaQtd, #histTrocaPrecoUnit, input[name="hist_troca_acao_pos"], #histTrocaUsarCredito, #histTrocaVencimento, #histTrocaFormaPgto, input[name="hist_destino_fin"], .hist-debito-check, #histSobraDestino', atualizarPreviewCancelamento);

        $(document).on('click', '#btnFecharCancelOverlay, #btnVoltarCancelOverlay', fecharCancelOverlay);
        $(document).on('click', '#hist-cancel-overlay', function (e) {
            if (e.target === this) fecharCancelOverlay();
        });

        $(document).on('click', '#btnConfirmarCancelItem', function () {
            if (!histItemSelecionado) return;
            var $btn = $(this);
            if ($btn.prop('disabled')) return;

            var origem = histItemSelecionado.tipoOrigem === 'os' ? 'os' : 'venda';
            var qtdCancelar = parseInt($('#histCancelQtd').val(), 10) || 1;
            var motivoVal = $('input[name="hist_motivo"]:checked').val() || 'devolucao';
            var motivo = (motivoVal === 'avaria' || motivoVal === 'troca') ? motivoVal : 'devolucao';
            var isTroca = motivo === 'troca';
            var trocaModo = isTroca && $('input[name="hist_troca_modo"]:checked').val() === 'outro' ? 'outro' : 'mesma';
            var retornarEstoque = motivo === 'devolucao' ? 1 : 0;
            var enviarDevPc = $('#histEnviarDevPcChk').is(':checked') ? 1 : 0;
            var destinoVisivel = $('#histDestinoPagoWrap').is(':visible');
            var destinoFin = destinoVisivel ? ($('input[name="hist_destino_fin"]:checked').val() || 'credito') : '';

            if (isTroca && trocaModo === 'outro' && !histTrocaProdSel) {
                Swal.fire('Atenção', 'Selecione o produto substituto para concluir a troca.', 'warning');
                return;
            }

            var debitoIds = [];
            if (destinoFin === 'abatimento') {
                $('.hist-debito-check:checked').each(function () {
                    debitoIds.push($(this).val());
                });
                if (!debitoIds.length) {
                    Swal.fire('Atenção', 'Selecione ao menos um débito em aberto para abater.', 'warning');
                    return;
                }
            }

            $btn.prop('disabled', true);
            $('#btnConfirmarCancelTexto').text('Processando...');

            var postUrl = origem === 'os'
                ? '<?= base_url() ?>index.php/produtos/cancelar_item_os'
                : '<?= base_url() ?>index.php/produtos/cancelar_item_venda';
            var payload = {
                idItens: histItemSelecionado.idItens,
                idProdutos: ID_PRODUTO_VIEW,
                quantidade_cancelar: qtdCancelar,
                motivo: motivo,
                retornar_estoque: retornarEstoque,
                enviar_devolucao_pc: enviarDevPc,
                destino_financeiro: destinoFin === 'sem_ajuste' ? '' : destinoFin,
                debito_ids: debitoIds,
                sobra_destino: $('#histSobraDestino').val() || 'credito',
                fornecedor: enviarDevPc ? ($('#histCancelFornecedor').val() || '') : '',
                observacao: $('#histCancelObs').val() || ''
            };
            if (isTroca) {
                payload.contabilizar_custo = $('#histTrocaContabilizarCusto').is(':checked') ? 1 : 0;
                payload.troca_modo = trocaModo;
                if (trocaModo === 'outro' && histTrocaProdSel) {
                    payload.troca_produto_id = histTrocaProdSel.id;
                    payload.troca_variacao_id = histTrocaProdSel.variacao_id || 0;
                    payload.troca_quantidade = parseInt($('#histTrocaQtd').val(), 10) || 1;
                    payload.troca_preco_unit = parseMoneyBr($('#histTrocaPrecoUnit').val());
                    if ($('#histTrocaCobrarWrap').is(':visible') && $('#histTrocaCobrarOpcoes').is(':visible')) {
                        payload.troca_acao_diferenca = $('input[name="hist_troca_acao_pos"]:checked').val() || 'debito_pendente';
                        payload.troca_usar_credito = $('#histTrocaUsarCredito').is(':checked') ? 1 : 0;
                        payload.troca_vencimento = $('#histTrocaVencimento').val() || isoHojeLocal();
                        payload.troca_forma_pgto = $('#histTrocaFormaPgto').val() || 'Dinheiro';
                    } else if (destinoVisivel) {
                        payload.troca_acao_diferenca = destinoFin;
                    }
                }
            }
            if (origem === 'os') {
                payload.idProdutosOs = histItemSelecionado.idItens;
            }

            $.ajax({
                type: 'POST',
                url: postUrl,
                dataType: 'json',
                data: payload
            }).done(function (resp) {
                if (!resp || !resp.result) {
                    Swal.fire('Erro!', (resp && resp.message) || 'Não foi possível processar a solicitação.', 'error');
                    $btn.prop('disabled', false);
                    $('#btnConfirmarCancelTexto').text('Confirmar');
                    return;
                }

                fecharCancelOverlay();

                var d = resp.detalhes || {};
                var controlaEst = parseInt(histProdutoAtual.controla_estoque, 10) === 1;
                var docRotuloRes = (d.tipoOrigem === 'os') ? ('O.S. #' + (d.idOs || d.idVendas)) : ('Venda #' + d.idVendas);
                var resumoMsg = '';
                if (d.motivo === 'troca') {
                    var trocaTit = d.trocaModo === 'outro' ? 'Troca por outro produto concluída!' : 'Troca de peça registrada!';
                    resumoMsg = '<strong>' + trocaTit + '</strong> <a href="' + escapeHtml(d.urlVenda || '#') + '" target="_blank">' + docRotuloRes + '</a> atualizada em ' + escapeHtml(d.dataVenda) + '.';
                    if (d.produtoSubstituto) {
                        resumoMsg += '<br><small>Substituto: <strong>' + escapeHtml(d.produtoSubstituto) + '</strong></small>';
                    }
                    if (d.valorCreditado > 0) {
                        resumoMsg += '<br>Crédito lançado ao cliente: <strong>' + fmtBrl(d.valorCreditado) + '</strong> (Saldo: <strong>' + fmtBrl(d.saldoFinalCliente) + '</strong>).';
                    }
                    if (d.valorDebitoGerado > 0) {
                        resumoMsg += '<br>Débito gerado: <strong>' + fmtBrl(d.valorDebitoGerado) + '</strong>.';
                    }
                    if (d.creditoUsadoTroca > 0) {
                        resumoMsg += '<br>Crédito abatido na diferença: <strong>' + fmtBrl(d.creditoUsadoTroca) + '</strong>.';
                    }
                    if (d.valorDevolvido > 0) {
                        resumoMsg += '<br>Devolução em dinheiro: <strong>' + fmtBrl(d.valorDevolvido) + '</strong>.';
                    }
                    if (d.valorAbatido > 0) {
                        resumoMsg += '<br>Abatido em débitos: <strong>' + fmtBrl(d.valorAbatido) + '</strong>.';
                    }
                    if (d.contabilizouCusto) {
                        resumoMsg += '<br><small>Custo da avaria contabilizado na despesa (' + fmtBrl(d.novoCustoDespesa) + ').</small>';
                    }
                } else {
                    resumoMsg = '<strong>Item cancelado (' + (d.motivo === 'avaria' ? 'Avaria' : 'Devolução') + ')!</strong> <a href="' + escapeHtml(d.urlVenda || '#') + '" target="_blank">' + docRotuloRes + '</a> atualizada em ' + escapeHtml(d.dataVenda) + '.';
                    if (d.retornouEstoque && controlaEst) {
                        resumoMsg += ' Estoque atual: <strong>' + resp.estoque_atual + '</strong>.';
                    }
                    if (d.valorCreditado > 0) {
                        resumoMsg += '<br>Crédito lançado ao cliente: <strong>' + fmtBrl(d.valorCreditado) + '</strong> (Saldo: <strong>' + fmtBrl(d.saldoFinalCliente) + '</strong>).';
                    }
                    if (d.valorDevolvido > 0) {
                        resumoMsg += '<br>Devolução em dinheiro: <strong>' + fmtBrl(d.valorDevolvido) + '</strong>.';
                    }
                    if (d.valorAbatido > 0) {
                        resumoMsg += '<br>Abatido em débitos: <strong>' + fmtBrl(d.valorAbatido) + '</strong>.';
                    }
                    if (d.urlCliente) {
                        resumoMsg += ' <a href="' + escapeHtml(d.urlCliente) + '" target="_blank">Ver ficha do cliente</a>.';
                    }
                    if (d.despesaMantidaPorAvaria) {
                        resumoMsg += '<br><small>Despesa mantida em ' + fmtBrl(d.novoCustoDespesa) + ' devido à avaria.</small>';
                    }
                }
                if (d.enviouDevolucaoPc && d.urlDevolucaoFornecedor) {
                    resumoMsg += '<br><small>Enviada para <a href="' + escapeHtml(d.urlDevolucaoFornecedor) + '" target="_blank">Pedido de Compra &rarr; Devoluções</a>' + (d.fornecedor ? (' — ' + escapeHtml(d.fornecedor)) : '') + '.</small>';
                }

                exibirFeedbackHist(resumoMsg);

                if (window.showMaposToast) {
                    window.showMaposToast(resp.message, 'success', 2800);
                }

                recarregarHistoricoView();
            }).fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação ao processar operação.';
                Swal.fire('Erro!', msg, 'error');
                $btn.prop('disabled', false);
                $('#btnConfirmarCancelTexto').text('Confirmar');
            });
        });
    });
</script>
