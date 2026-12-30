<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Partial da aba Multi-Lojas e Filiais (Configurações).
 * Renderizado exclusivamente para o Administrador Mestre.
 * Uso: $ml_part = 'tab' (dentro de .tab-content) ou 'modals' (fora de #formConfigurar).
 * IMPORTANTE: nunca usar a substring "span" em classes CSS customizadas (colide com Bootstrap 2 [class*="span"]).
 */
$mlPart = $ml_part ?? 'tab';
$mlPainel = $multilojas_painel ?? [];
$mlCfg = $mlPainel['config'] ?? ['ativo' => 0, 'permitir_troca_supervisores' => 0];
$mlResumo = $mlPainel['resumo'] ?? ['lojas' => [], 'transferencias' => []];
$mlLojas = $mlResumo['lojas'] ?? [];
$mlTransfs = $mlResumo['transferencias'] ?? [];
$mlUsuariosMatriz = $mlPainel['usuarios_matriz'] ?? [];
$mlPermissoes = $mlPainel['permissoes'] ?? [];
$mlIsDark = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);

if ($mlPart === 'tab') :
?>
<div id="menu10" class="tab-pane fade">
    <style>
        .ml-wrap {
            padding: 18px 20px 24px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            box-sizing: border-box;
            max-width: 100%;
            min-width: 0;
        }
        .ml-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 20px;
            box-sizing: border-box;
            max-width: 100%;
            min-width: 0;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        }
        .ml-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            padding-bottom: 13px;
            margin-bottom: 15px;
            border-bottom: 1px solid #e2e8f0;
        }
        .ml-card-title {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
        }
        .ml-card-title i {
            font-size: 19px;
            color: #2563eb;
        }
        .ml-policy-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }
        .ml-rep-filter {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
            gap: 10px;
            align-items: end;
            margin-bottom: 14px;
        }
        .ml-rep-filter-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }
        .ml-rep-filter-field label {
            font-size: 12px;
            font-weight: 700;
            color: #334155;
            margin: 0 !important;
        }
        .ml-rep-filter-field input[type="date"] {
            width: 100% !important;
            height: 36px !important;
            margin: 0 !important;
            padding: 0 10px !important;
            border: 1.5px solid #cbd5e1 !important;
            border-radius: 8px !important;
            background: #ffffff !important;
            color: #0f172a !important;
            box-sizing: border-box !important;
        }
        .ml-rep-filter .button.btn {
            height: 36px !important;
            margin: 0 !important;
            min-width: 112px !important;
            padding: 0 !important;
            border-radius: 8px !important;
        }
        .ml-rep-kpis {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 14px;
        }
        .ml-rep-pills {
            display: inline-flex;
            flex-wrap: nowrap;
            align-items: center;
            gap: 4px;
            padding: 3px;
            border-radius: 999px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            overflow-x: auto;
            scrollbar-width: none;
            max-width: 100%;
        }
        .ml-rep-pills::-webkit-scrollbar {
            display: none;
        }
        .ml-rep-pill {
            flex: 0 0 auto;
            white-space: nowrap;
            border: none;
            background: transparent;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            height: 28px;
            padding: 0 12px;
            border-radius: 999px;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .ml-rep-pill.is-active {
            background: #0f766e;
            color: #ffffff !important;
        }
        html.mapos-theme-dark .ml-rep-pills
        <?= $mlIsDark ? ', .ml-rep-pills' : '' ?> {
            background: #0f172a;
            border-color: #334155;
        }
        html.mapos-theme-dark .ml-rep-pill
        <?= $mlIsDark ? ', .ml-rep-pill' : '' ?> {
            color: #cbd5e1;
        }
        html.mapos-theme-dark .ml-rep-pill.is-active
        <?= $mlIsDark ? ', .ml-rep-pill.is-active' : '' ?> {
            background: #0d9488;
            color: #ffffff !important;
        }
        .ml-rep-bar-track {
            width: 100%;
            height: 7px;
            border-radius: 999px;
            background: #e2e8f0;
            overflow: hidden;
            margin-top: 4px;
        }
        .ml-rep-bar-fill {
            height: 100%;
            border-radius: 999px;
        }
        html.mapos-theme-dark .ml-rep-filter-field label
        <?= $mlIsDark ? ', .ml-rep-filter-field label' : '' ?> {
            color: #e2e8f0 !important;
        }
        html.mapos-theme-dark .ml-rep-filter-field input[type="date"]
        <?= $mlIsDark ? ', .ml-rep-filter-field input[type="date"]' : '' ?> {
            background: #1e2433 !important;
            border-color: #475569 !important;
            color: #f1f5f9 !important;
        }
        html.mapos-theme-dark .ml-rep-bar-track
        <?= $mlIsDark ? ', .ml-rep-bar-track' : '' ?> {
            background: #1e293b !important;
        }
        .ml-toggle-card {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 15px;
            border-radius: 11px;
            border: 1.5px solid #cbd5e1;
            background: #f8fafc;
            cursor: pointer;
            margin: 0;
            box-sizing: border-box;
            min-width: 0;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .ml-toggle-card:hover {
            border-color: #93c5fd;
            background: #f0f7ff;
        }
        .ml-toggle-text {
            display: flex;
            flex-direction: column;
            gap: 3px;
            min-width: 0;
        }
        .ml-toggle-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .ml-toggle-sub {
            font-size: 12px;
            color: #64748b;
            line-height: 1.4;
        }
        .ml-toggle-card input[type="checkbox"] {
            margin: 3px 0 0 0 !important;
            width: 18px;
            height: 18px;
            flex: 0 0 auto;
            cursor: pointer;
            accent-color: #2563eb;
        }
        .ml-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }
        .ml-toolbar-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .ml-toolbar-actions .button.btn,
        .ml-policy-actions .button.btn,
        .ml-store-actions .button.btn {
            margin: 0 !important;
            height: 36px;
            min-width: 0 !important;
            max-width: none !important;
            padding: 0 !important;
            border-radius: 8px;
        }
        .ml-policy-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 14px;
        }
        .ml-stores-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(310px, 1fr));
            gap: 14px;
        }
        .ml-store-card {
            position: relative;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 13px;
            padding: 16px 16px 15px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            min-width: 0;
            max-width: 100%;
            box-sizing: border-box;
            overflow: hidden;
            transition: box-shadow 0.16s ease, border-color 0.16s ease;
        }
        .ml-store-card:hover {
            border-color: #94a3b8;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08);
        }
        .ml-store-accent {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }
        .ml-store-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding-top: 3px;
        }
        .ml-store-name-row {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }
        .ml-store-sigla {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: 0.4px;
            flex: 0 0 auto;
        }
        .ml-store-name {
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .ml-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.25;
            white-space: nowrap;
            flex: 0 0 auto;
        }
        .ml-badge-ok { background: #dcfce7; color: #166534; }
        .ml-badge-warn { background: #fef3c7; color: #92400e; }
        .ml-badge-err { background: #fee2e2; color: #991b1b; }
        .ml-badge-info { background: #dbeafe; color: #1e40af; }
        .ml-badge-neutral { background: #e2e8f0; color: #334155; }
        .ml-store-meta {
            display: flex;
            flex-direction: column;
            gap: 5px;
            font-size: 12px;
            color: #475569;
            word-break: break-word;
        }
        .ml-store-meta-row {
            display: flex;
            align-items: center;
            gap: 7px;
            min-width: 0;
        }
        .ml-store-meta-row i {
            font-size: 15px;
            color: #64748b;
            flex: 0 0 auto;
        }
        .ml-store-meta-row code {
            white-space: normal;
            word-break: break-all;
            font-size: 11.5px;
            padding: 1px 6px;
            border-radius: 5px;
        }
        .ml-kpi-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .ml-kpi-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            padding: 9px 11px;
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
        }
        .ml-kpi-lbl {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
        }
        .ml-kpi-val {
            font-size: 13.5px;
            font-weight: 800;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .ml-kpi-val.is-danger { color: #dc2626; }
        .ml-kpi-val.is-success { color: #15803d; }
        .ml-store-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            margin-top: auto;
        }
        .ml-store-actions .button.btn {
            width: 100% !important;
        }
        .ml-store-actions .ml-btn-del-full {
            grid-column: 1 / -1;
        }
        .ml-danger-box {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 11px 12px;
            margin-bottom: 13px;
            border-radius: 9px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 12.5px;
            line-height: 1.4;
        }
        .ml-danger-box i {
            font-size: 20px;
            flex-shrink: 0;
            margin-top: 1px;
        }
        html.mapos-theme-dark .ml-danger-box
        <?= $mlIsDark ? ', .ml-danger-box' : '' ?> {
            background: rgba(220, 38, 38, 0.16) !important;
            border-color: #ef4444 !important;
            color: #fecaca !important;
        }
        .ml-transf-desktop {
            display: block;
            overflow-x: auto;
        }
        .ml-transf-desktop table {
            width: 100%;
            margin: 0;
            border-collapse: collapse;
        }
        .ml-transf-mobile {
            display: none;
            flex-direction: column;
            gap: 8px;
        }
        .ml-transf-card {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            border-radius: 10px;
            padding: 11px 12px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            text-align: center;
            word-break: break-word;
            font-size: 12.5px;
        }
        .ml-empty-box {
            text-align: center;
            padding: 20px 14px;
            color: #64748b;
            font-size: 13px;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
        }
        /* Tema Escuro */
        html.mapos-theme-dark .ml-card,
        html.mapos-theme-dark .ml-store-card
        <?= $mlIsDark ? ', .ml-card, .ml-store-card' : '' ?> {
            background: #141925 !important;
            border-color: #334155 !important;
        }
        html.mapos-theme-dark .ml-card-head
        <?= $mlIsDark ? ', .ml-card-head' : '' ?> {
            border-bottom-color: #334155 !important;
        }
        html.mapos-theme-dark .ml-card-title,
        html.mapos-theme-dark .ml-toggle-title,
        html.mapos-theme-dark .ml-store-name,
        html.mapos-theme-dark .ml-kpi-val
        <?= $mlIsDark ? ', .ml-card-title, .ml-toggle-title, .ml-store-name, .ml-kpi-val' : '' ?> {
            color: #f1f5f9 !important;
        }
        html.mapos-theme-dark .ml-toggle-card,
        html.mapos-theme-dark .ml-kpi-box,
        html.mapos-theme-dark .ml-transf-card
        <?= $mlIsDark ? ', .ml-toggle-card, .ml-kpi-box, .ml-transf-card' : '' ?> {
            background: #0f172a !important;
            border-color: #334155 !important;
            color: #e2e8f0 !important;
        }
        html.mapos-theme-dark .ml-toggle-sub,
        html.mapos-theme-dark .ml-store-meta,
        html.mapos-theme-dark .ml-kpi-lbl,
        html.mapos-theme-dark .ml-empty-box
        <?= $mlIsDark ? ', .ml-toggle-sub, .ml-store-meta, .ml-kpi-lbl, .ml-empty-box' : '' ?> {
            color: #94a3b8 !important;
        }
        html.mapos-theme-dark .ml-badge-neutral
        <?= $mlIsDark ? ', .ml-badge-neutral' : '' ?> {
            background: #1e293b !important;
            color: #cbd5e1 !important;
        }
        html.mapos-theme-dark .ml-transf-desktop th,
        html.mapos-theme-dark .ml-transf-desktop td
        <?= $mlIsDark ? ', .ml-transf-desktop th, .ml-transf-desktop td' : '' ?> {
            border-color: #334155 !important;
            color: #e2e8f0 !important;
        }
        @media (max-width: 960px) {
            .ml-policy-grid {
                grid-template-columns: minmax(0, 1fr);
            }
            .ml-rep-kpis {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .ml-transf-desktop {
                display: none;
            }
            .ml-transf-mobile {
                display: flex;
            }
        }
        @media (max-width: 680px) {
            .ml-wrap {
                padding: 12px 10px 18px;
                gap: 12px;
            }
            .ml-card {
                padding: 13px 12px;
            }
            .ml-stores-grid {
                grid-template-columns: minmax(0, 1fr);
            }
            .ml-toolbar-actions {
                width: 100%;
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
            }
            .ml-toolbar-actions .button.btn {
                width: 100% !important;
            }
            .ml-toolbar-actions .ml-btn-full-sm {
                grid-column: auto;
            }
            .ml-rep-filter {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .ml-rep-filter .button.btn {
                grid-column: 1 / -1;
                width: 100% !important;
            }
            .ml-policy-actions .button.btn {
                width: 100% !important;
            }
        }
        .ml-transf-badge {
            display: inline-block;
            margin-left: 5px;
            padding: 1px 6px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
            vertical-align: middle;
            white-space: nowrap;
        }
        .ml-transf-badge.is-dest {
            background: rgba(37, 99, 235, 0.12);
            color: #1d4ed8;
        }
        .ml-transf-badge.is-warn {
            background: rgba(220, 38, 38, 0.12);
            color: #dc2626;
        }
        .ml-transf-badge.is-estornada {
            background: rgba(100, 116, 139, 0.16);
            color: #475569;
        }
        .ml-btn-estornar-transf {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            height: 28px;
            padding: 0 10px;
            border-radius: 6px;
            border: 1px solid #f59e0b;
            background: rgba(245, 158, 11, 0.12);
            color: #b45309;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .ml-btn-estornar-transf:hover:not(.is-disabled-action) {
            background: #d97706;
            color: #ffffff;
        }
        .ml-btn-estornar-transf.is-disabled-action {
            opacity: 0.42;
            filter: grayscale(65%);
            cursor: not-allowed !important;
            pointer-events: auto !important;
        }
        .ml-transf-row-estornada {
            opacity: 0.72;
        }
        .ml-transf-card-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 6px;
            padding-top: 6px;
            border-top: 1px dashed rgba(148, 163, 184, 0.25);
        }
        html.mapos-theme-dark .ml-transf-badge.is-dest {
            background: rgba(59, 130, 246, 0.22);
            color: #93c5fd;
        }
        html.mapos-theme-dark .ml-transf-badge.is-warn {
            background: rgba(239, 68, 68, 0.22);
            color: #fca5a5;
        }
        html.mapos-theme-dark .ml-transf-badge.is-estornada {
            background: rgba(148, 163, 184, 0.22);
            color: #cbd5e1;
        }
        html.mapos-theme-dark .ml-btn-estornar-transf {
            border-color: rgba(251, 191, 36, 0.5);
            background: rgba(245, 158, 11, 0.18);
            color: #fcd34d;
        }
    </style>

    <div class="ml-wrap">
        <!-- Políticas da Rede -->
        <div class="ml-card">
            <div class="ml-card-head">
                <h5 class="ml-card-title">
                    <i class="bx bx-sliders"></i>
                    <span>Políticas da Rede</span>
                </h5>
                <span id="mlHeaderStateBadge" class="ml-badge <?= ! empty($mlCfg['ativo']) ? 'ml-badge-ok' : 'ml-badge-neutral' ?>">
                    <?= ! empty($mlCfg['ativo']) ? 'Ativo' : 'Desativado' ?>
                </span>
            </div>

            <div class="ml-policy-grid">
                <label class="ml-toggle-card" for="mlCfgAtivo">
                    <span class="ml-toggle-text">
                        <span class="ml-toggle-title">
                            Ativar modo Multi-Lojas e Filiais
                            <button type="button" class="cfg-help-tip" data-help="Exibe o indicador da unidade no cabeçalho em todas as páginas, habilita bancos SQL isolados e permite ao administrador alternar de loja em 1 clique." aria-label="Ajuda">?</button>
                        </span>
                        <span class="ml-toggle-sub">Compartilha o mesmo código do servidor mantendo dados, ativos e temas de usuário isolados por unidade.</span>
                    </span>
                    <input type="checkbox" id="mlCfgAtivo" value="1" <?= ! empty($mlCfg['ativo']) ? 'checked' : '' ?>>
                </label>

                <label class="ml-toggle-card" for="mlCfgTrocaSup">
                    <span class="ml-toggle-text">
                        <span class="ml-toggle-title">
                            Liberar troca de loja para supervisores
                            <button type="button" class="cfg-help-tip" data-help="Mantido desativado por padrão. Quando desativado, apenas o Administrador Principal pode alternar de loja no cabeçalho; funcionários permanecem travados em sua unidade." aria-label="Ajuda">?</button>
                        </span>
                        <span class="ml-toggle-sub">Permite que usuários não administradores com acesso a duas ou mais lojas alternem pelo cabeçalho.</span>
                    </span>
                    <input type="checkbox" id="mlCfgTrocaSup" value="1" <?= ! empty($mlCfg['permitir_troca_supervisores']) ? 'checked' : '' ?>>
                </label>

                <label class="ml-toggle-card" for="mlCfgVerEstoqueRede">
                    <span class="ml-toggle-text">
                        <span class="ml-toggle-title">
                            Consultar estoque de outras filiais
                            <button type="button" class="cfg-help-tip" data-help="Exibe o botão Estoque na Rede nas telas de PDV, Vendas e O.S. para que vendedores consultem o saldo das outras unidades em modo somente leitura." aria-label="Ajuda">?</button>
                        </span>
                        <span class="ml-toggle-sub">Mostra apenas quantidades e variações sem expor custo ou dados financeiros.</span>
                    </span>
                    <input type="checkbox" id="mlCfgVerEstoqueRede" value="1" <?= ! isset($mlCfg['ver_estoque_rede']) || ! empty($mlCfg['ver_estoque_rede']) ? 'checked' : '' ?>>
                </label>
            </div>

            <div class="ml-policy-actions">
                <button type="button" class="button btn btn-primary" id="btnMlSalvarPoliticas">
                    <span class="button__icon"><i class="bx bx-save"></i></span>
                    <span class="button__text2">Salvar Políticas</span>
                </button>
            </div>
        </div>

        <!-- Unidades e Resumo Consolidado -->
        <div class="ml-card">
            <div class="ml-card-head ml-toolbar">
                <h5 class="ml-card-title">
                    <i class="bx bx-store-alt"></i>
                    <span>Unidades e Resumo da Rede</span>
                </h5>
                <div class="ml-toolbar-actions">
                    <button type="button" class="button btn btn-success ml-btn-full-sm" id="btnMlNovaLoja">
                        <span class="button__icon"><i class="bx bx-plus-circle"></i></span>
                        <span class="button__text2">Nova Loja</span>
                    </button>
                    <button type="button" class="button btn btn-info" id="btnMlAbrirTransf">
                        <span class="button__icon"><i class="bx bx-transfer"></i></span>
                        <span class="button__text2">Transferir</span>
                    </button>
                    <button type="button" class="button btn btn-warning" id="btnMlAbrirSyncPrecos">
                        <span class="button__icon"><i class="bx bx-sync"></i></span>
                        <span class="button__text2">Sinc. Preços</span>
                    </button>
                    <button type="button" class="button btn btn-inverse" id="btnMlAtualizarResumo">
                        <span class="button__icon"><i class="bx bx-refresh"></i></span>
                        <span class="button__text2">Atualizar</span>
                    </button>
                </div>
            </div>

            <div id="mlStoresGrid" class="ml-stores-grid"></div>
        </div>

        <!-- Relatório Consolidado da Rede -->
        <div class="ml-card">
            <div class="ml-card-head">
                <h5 class="ml-card-title">
                    <i class="bx bx-bar-chart-alt-2"></i>
                    <span>Relatório Consolidado da Rede</span>
                </h5>
                <div class="ml-rep-pills" id="mlRepModeTabs" role="tablist" aria-label="Modo do relatório">
                    <button type="button" class="ml-rep-pill is-active" data-rep-mode="realizado" role="tab" aria-selected="true">Realizado</button>
                    <button type="button" class="ml-rep-pill" data-rep-mode="pendentes" role="tab" aria-selected="false">Pendentes</button>
                </div>
            </div>
            <div class="ml-rep-filter">
                <div class="ml-rep-filter-field">
                    <label for="mlRepInicio">Data inicial</label>
                    <input type="date" id="mlRepInicio" value="<?= date('Y-m-01') ?>">
                </div>
                <div class="ml-rep-filter-field">
                    <label for="mlRepFim">Data final</label>
                    <input type="date" id="mlRepFim" value="<?= date('Y-m-t') ?>">
                </div>
                <button type="button" class="button btn btn-primary" id="btnMlFiltrarRelatorio">
                    <span class="button__icon"><i class="bx bx-filter-alt"></i></span>
                    <span class="button__text2">Filtrar</span>
                </button>
            </div>
            <div id="mlRepKpis" class="ml-rep-kpis"></div>
            <div id="mlRepWrap"></div>
        </div>

        <!-- Últimas Transferências -->
        <div class="ml-card">
            <div class="ml-card-head">
                <h5 class="ml-card-title">
                    <i class="bx bx-history"></i>
                    <span>Últimas Transferências entre Lojas</span>
                </h5>
            </div>
            <div id="mlTransfWrap"></div>
        </div>
    </div>
</div>
<?php
    return;
endif;
?>

<!-- Estilos dos Modais Multi-Lojas (moderno, clean, sem colisão com [class*="span"] do Bootstrap 2) -->
<style>
    .ml-modal {
        width: min(740px, calc(100vw - 24px)) !important;
        max-width: 740px !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        margin: 0 !important;
        transform: translateX(-50%) !important;
        top: 26px !important;
        border: none !important;
        border-radius: 14px !important;
        box-shadow: 0 24px 64px rgba(15, 23, 42, 0.28) !important;
        overflow: hidden;
        box-sizing: border-box;
        background-color: #ffffff !important;
        z-index: 100050 !important;
    }
    .ml-modal.in {
        opacity: 1 !important;
        z-index: 100050 !important;
    }
    body.ml-modal-open {
        overflow: hidden !important;
    }
    body.ml-modal-open .modal-backdrop {
        z-index: 100040 !important;
    }
    .ml-modal form {
        margin: 0 !important;
    }
    .ml-modal .modal-header {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        color: #f8fafc;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        padding: 14px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .ml-modal .modal-header h5 {
        margin: 0;
        padding: 0;
        font-size: 15.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #f8fafc;
    }
    .ml-modal .modal-header h5 i {
        color: #60a5fa;
        font-size: 19px;
    }
    .ml-modal .modal-header .close {
        color: #cbd5e1;
        opacity: 1;
        text-shadow: none;
        margin: 0;
        padding: 4px 8px;
        font-size: 22px;
        line-height: 1;
        border-radius: 6px;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .ml-modal .modal-header .close:hover {
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff;
    }
    /* Abas internas em pílulas (linha única arrastável) */
    .ml-modal-tabs {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 6px;
        padding: 10px 18px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        overflow-x: auto;
        overflow-y: hidden;
        scrollbar-width: none;
        -ms-overflow-style: none;
        box-sizing: border-box;
    }
    .ml-modal-tabs::-webkit-scrollbar {
        display: none;
        width: 0;
        height: 0;
    }
    .ml-modal-tab-btn {
        position: relative;
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 34px;
        padding: 0 13px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 12.5px;
        font-weight: 700;
        white-space: nowrap;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .ml-modal-tab-btn:hover {
        border-color: #93c5fd;
        color: #1d4ed8;
    }
    .ml-modal-tab-btn.is-active {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
        box-shadow: 0 3px 10px rgba(37, 99, 235, 0.25);
    }
    .ml-modal-tab-btn i {
        font-size: 15px;
    }
    .ml-modal-tab-pane {
        display: none;
    }
    .ml-modal-tab-pane.is-active {
        display: block;
    }
    .ml-modal .modal-body {
        max-height: calc(100vh - 210px);
        overflow-y: auto;
        overflow-x: hidden;
        -webkit-overflow-scrolling: touch;
        padding: 18px 20px;
        box-sizing: border-box;
        background: #ffffff;
    }
    .ml-modal .modal-footer {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 10px;
        padding: 13px 18px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        text-align: left;
    }
    .ml-modal .modal-footer::before,
    .ml-modal .modal-footer::after {
        display: none !important;
        content: none !important;
    }
    .ml-modal .modal-footer .button.btn {
        width: 100% !important;
        min-width: 0 !important;
        max-width: none !important;
        margin: 0 !important;
        height: 38px;
        padding: 0 !important;
        border-radius: 9px;
    }
    .ml-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 13px;
        width: 100%;
        box-sizing: border-box;
    }
    .ml-form-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        width: 100%;
        box-sizing: border-box;
    }
    .ml-grid-name-sigla {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 128px;
        gap: 12px;
        width: 100%;
        box-sizing: border-box;
    }
    .ml-grid-num-bairro {
        display: grid;
        grid-template-columns: 108px minmax(0, 1fr);
        gap: 12px;
        width: 100%;
        box-sizing: border-box;
    }
    .ml-grid-cid-uf {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 86px;
        gap: 12px;
        width: 100%;
        box-sizing: border-box;
    }
    .ml-full-row {
        grid-column: 1 / -1;
        min-width: 0;
        width: 100%;
        box-sizing: border-box;
    }
        .ml-field {
            display: flex;
            flex-direction: column;
            gap: 5px;
            min-width: 0;
            width: 100%;
            margin: 0 !important;
            box-sizing: border-box;
        }
        .ml-field.ml-clone-origin-wrap {
            margin: 0 0 12px !important;
        }
        #mlCloneSection .ml-subhead {
            margin: 16px 0 10px !important;
        }
        #mlCloneSection .ml-clone-grid {
            margin-top: 2px;
            gap: 10px;
        }
    .ml-field label {
        font-size: 12px;
        font-weight: 700;
        color: #334155;
        margin: 0 !important;
        padding: 0 !important;
        min-height: 18px;
        line-height: 18px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .ml-modal input[type="text"],
    .ml-modal input[type="password"],
    .ml-modal input[type="email"],
    .ml-modal input[type="number"],
    .ml-modal select {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        height: 38px !important;
        min-height: 38px !important;
        margin: 0 !important;
        padding: 0 11px !important;
        border: 1.5px solid #cbd5e1 !important;
        border-radius: 8px !important;
        background-color: #ffffff !important;
        color: #0f172a !important;
        font-size: 13px !important;
        line-height: normal !important;
        box-sizing: border-box !important;
        box-shadow: none !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .ml-modal select {
        display: block !important;
        appearance: none !important;
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        padding: 0 32px 0 11px !important;
        line-height: 36px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 10px center !important;
        background-size: 13px 13px !important;
        cursor: pointer;
    }
    .ml-modal select::-ms-expand {
        display: none !important;
    }
    .ml-modal select::picker-icon {
        display: none !important;
    }
    html.mapos-theme-dark .ml-modal select
    <?= $mlIsDark ? ', .ml-modal select' : '' ?> {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23cbd5e1' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
    }
    .ml-modal input::placeholder {
        color: #94a3b8 !important;
    }
    .ml-modal input:focus,
    .ml-modal select:focus {
        border-color: #2563eb !important;
        outline: none !important;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14) !important;
    }
    /* Seletor de cor moderno */
    .ml-color-row {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        min-height: 38px;
    }
    .ml-color-swatch {
        width: 26px;
        height: 26px;
        border-radius: 999px;
        border: 2px solid transparent;
        padding: 0;
        cursor: pointer;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.2);
        transition: transform 0.12s ease, border-color 0.12s ease;
    }
    .ml-color-swatch:hover {
        transform: scale(1.1);
    }
    .ml-color-swatch.is-selected {
        border-color: #0f172a;
        box-shadow: 0 0 0 2px #ffffff inset;
    }
    .ml-color-native {
        width: 38px !important;
        height: 30px !important;
        padding: 1px !important;
        margin: 0 !important;
        border-radius: 7px !important;
        border: 1.5px solid #cbd5e1 !important;
        background: #ffffff !important;
        cursor: pointer;
        box-sizing: border-box;
    }
    /* Linha input + botão .button.btn */
    .ml-input-btn-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 8px;
        align-items: center;
        width: 100%;
        box-sizing: border-box;
    }
    .ml-input-btn-row .button.btn {
        height: 38px !important;
        margin: 0 !important;
        min-width: 112px !important;
        max-width: none !important;
        padding: 0 !important;
        border-radius: 8px !important;
    }
    /* Origem SQL */
    .ml-sql-origin-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 14px;
    }
    .ml-sql-origin-card {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 13px;
        border-radius: 10px;
        border: 1.5px solid #cbd5e1;
        background: #f8fafc;
        cursor: pointer;
        margin: 0 !important;
        box-sizing: border-box;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .ml-sql-origin-card.is-selected {
        border-color: #2563eb;
        background: #eff6ff;
    }
    .ml-sql-origin-card input[type="radio"] {
        margin: 3px 0 0 0 !important;
        flex: 0 0 auto;
        accent-color: #2563eb;
    }
    .ml-sql-origin-txt {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }
    .ml-sql-origin-title {
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.25;
    }
    .ml-sql-origin-sub {
        font-size: 11.5px;
        color: #64748b;
        line-height: 1.35;
    }
    /* Sub-seção dentro da aba */
    .ml-subhead {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 12.5px;
        font-weight: 800;
        color: #1e293b;
        margin: 16px 0 9px;
        padding-bottom: 6px;
        border-bottom: 1px solid #e2e8f0;
    }
    .ml-subhead i {
        color: #2563eb;
        font-size: 16px;
    }
    /* Caixas de clonagem / SSL */
    .ml-clone-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 9px;
    }
    .ml-clone-item {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 10px 12px;
        border-radius: 9px;
        border: 1.5px solid #cbd5e1;
        background: #f8fafc;
        margin: 0 !important;
        cursor: pointer;
        font-size: 12.5px;
        font-weight: 600;
        color: #1e293b;
        box-sizing: border-box;
        transition: border-color 0.15s ease;
    }
    .ml-clone-item:hover {
        border-color: #93c5fd;
    }
    .ml-clone-item input[type="checkbox"] {
        margin: 0 !important;
        flex: 0 0 auto;
        width: 16px;
        height: 16px;
        accent-color: #2563eb;
    }
    /* Upload moderno de logotipo */
    .ml-logo-upload {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 12px;
        border: 1.5px dashed #cbd5e1;
        border-radius: 10px;
        background: #f8fafc;
        box-sizing: border-box;
    }
    .ml-logo-preview {
        width: 52px;
        height: 52px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex: 0 0 auto;
        color: #94a3b8;
        font-size: 24px;
    }
    .ml-logo-preview img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }
    .ml-logo-meta {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
        flex: 1 1 auto;
    }
    .ml-logo-name {
        font-size: 12px;
        color: #64748b;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .ml-logo-pick {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        width: fit-content;
        padding: 5px 11px;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        margin: 0 !important;
    }
    .ml-logo-pick:hover {
        border-color: #2563eb;
        color: #2563eb;
    }
    /* Feedback inline (não usa classe .alert que some em 3.5s) */
    .ml-status-feedback {
        padding: 10px 12px;
        border-radius: 9px;
        font-size: 12.5px;
        font-weight: 600;
        margin-bottom: 12px;
        display: none;
        word-break: break-word;
        line-height: 1.4;
        align-items: flex-start;
        gap: 9px;
    }
    .ml-status-feedback.is-ok {
        display: flex;
        background: #dcfce7;
        color: #166534;
        border: 1px solid #86efac;
    }
    .ml-status-feedback.is-err {
        display: flex;
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fca5a5;
    }
    .ml-status-feedback > i {
        font-size: 17px;
        line-height: 1.25;
        flex: 0 0 auto;
    }
    .ml-status-feedback-body {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
        flex: 1 1 auto;
    }
    .ml-status-feedback-meta {
        font-size: 11px;
        font-weight: 500;
        opacity: 0.78;
    }
    /* Lista de usuários sem scroll horizontal */
    .ml-users-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
        font-size: 12.5px;
        color: #475569;
    }
    .ml-users-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
        max-height: 290px;
        overflow-y: auto;
        overflow-x: hidden;
        padding-right: 2px;
        box-sizing: border-box;
    }
    .ml-user-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 176px;
        gap: 10px;
        align-items: center;
        padding: 9px 12px;
        border-radius: 10px;
        border: 1.5px solid #e2e8f0;
        background: #f8fafc;
        box-sizing: border-box;
        width: 100%;
        min-width: 0;
    }
    .ml-user-row.is-master {
        border-color: #bfdbfe;
        background: #eff6ff;
    }
    .ml-user-check {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0 !important;
        cursor: pointer;
        min-width: 0;
    }
    .ml-user-check input[type="checkbox"] {
        margin: 0 !important;
        flex: 0 0 auto;
        width: 17px;
        height: 17px;
        accent-color: #2563eb;
    }
    .ml-user-info {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    .ml-user-name {
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .ml-user-email {
        font-size: 11.5px;
        color: #64748b;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .ml-user-row select {
        width: 100% !important;
        min-width: 0 !important;
        max-width: 100% !important;
        height: 34px !important;
        min-height: 34px !important;
        line-height: 34px !important;
    }
    .ml-pass-wrap {
        position: relative;
        width: 100%;
    }
    .ml-pass-wrap input {
        padding-right: 40px !important;
    }
    .ml-pass-eye-btn {
        position: absolute;
        right: 4px;
        top: 50%;
        transform: translateY(-50%);
        width: 32px;
        height: 32px;
        padding: 0;
        border: none;
        background: transparent;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #64748b;
        font-size: 18px;
        cursor: pointer;
        transition: color 0.15s ease, background-color 0.15s ease;
    }
    .ml-pass-eye-btn:hover {
        color: #1e293b;
        background: rgba(15, 23, 42, 0.06);
    }
    .ml-sql-status-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }
    .ml-copy-mini-btn {
        height: 30px;
        padding: 0 11px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 11.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .ml-copy-mini-btn:hover {
        border-color: #2563eb;
        color: #1d4ed8;
        background: #eff6ff;
    }
    .ml-copy-mini-btn.is-copied {
        border-color: #86efac;
        background: #dcfce7;
        color: #166534;
    }
    .ml-tab-dot {
        position: absolute;
        top: 3px;
        right: 4px;
        width: 7px;
        height: 7px;
        border-radius: 999px;
        background: #16a34a;
        display: inline-block;
        flex: 0 0 auto;
        box-shadow: 0 0 0 2px rgba(22, 163, 74, 0.22);
        pointer-events: none;
    }
    .ml-modal-tab-btn.is-active .ml-tab-dot {
        background: #86efac;
        box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.35);
    }
    .ml-emit-detected-banner {
        display: none;
        flex-direction: column;
        gap: 10px;
        padding: 12px 13px;
        margin-bottom: 14px;
        border-radius: 10px;
        border: 1.5px solid #86efac;
        background: #f0fdf4;
        color: #14532d;
        box-sizing: border-box;
    }
    .ml-emit-banner-head {
        display: flex;
        align-items: flex-start;
        gap: 9px;
    }
    .ml-emit-banner-head > i {
        font-size: 20px;
        color: #16a34a;
        flex: 0 0 auto;
        line-height: 1.15;
    }
    .ml-emit-banner-txt {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
        flex: 1 1 auto;
    }
    .ml-emit-banner-title {
        font-size: 13px;
        font-weight: 800;
        line-height: 1.25;
    }
    .ml-emit-banner-sub {
        font-size: 11.5px;
        font-weight: 500;
        color: #166534;
        line-height: 1.35;
    }
    .ml-emit-banner-controls {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        padding-top: 8px;
        border-top: 1px solid rgba(22, 163, 74, 0.22);
    }
    .ml-emit-keep-toggle {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        margin: 0 !important;
        font-size: 12.5px;
        font-weight: 700;
        color: #14532d;
        cursor: pointer;
    }
    .ml-emit-keep-toggle input[type="checkbox"] {
        margin: 0 !important;
        width: 16px;
        height: 16px;
        accent-color: #16a34a;
        flex: 0 0 auto;
    }
    .ml-emit-banner-actions {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .ml-emit-fields-locked input[type="text"],
    .ml-emit-fields-locked input[type="email"] {
        opacity: 0.76;
        background-color: #f1f5f9 !important;
        cursor: not-allowed !important;
    }
    .ml-emit-fields-locked .ml-logo-pick,
    .ml-emit-fields-locked .ml-input-btn-row .button.btn {
        opacity: 0.55;
        cursor: not-allowed !important;
    }
    /* Tema Escuro dos Modais */
    html.mapos-theme-dark .ml-modal,
    html.mapos-theme-dark .ml-modal .modal-body
    <?= $mlIsDark ? ', .ml-modal, .ml-modal .modal-body' : '' ?> {
        background: #141925 !important;
        color: #e2e8f0 !important;
    }
    html.mapos-theme-dark .ml-modal-tabs,
    html.mapos-theme-dark .ml-modal .modal-footer
    <?= $mlIsDark ? ', .ml-modal-tabs, .ml-modal .modal-footer' : '' ?> {
        background: #0f172a !important;
        border-color: #334155 !important;
    }
    html.mapos-theme-dark .ml-modal-tab-btn
    <?= $mlIsDark ? ', .ml-modal-tab-btn' : '' ?> {
        background: #1e2433 !important;
        border-color: #334155 !important;
        color: #cbd5e1 !important;
    }
    html.mapos-theme-dark .ml-modal-tab-btn.is-active
    <?= $mlIsDark ? ', .ml-modal-tab-btn.is-active' : '' ?> {
        background: #2563eb !important;
        border-color: #2563eb !important;
        color: #ffffff !important;
    }
    html.mapos-theme-dark .ml-field label,
    html.mapos-theme-dark .ml-subhead,
    html.mapos-theme-dark .ml-user-name,
    html.mapos-theme-dark .ml-clone-item,
    html.mapos-theme-dark .ml-sql-origin-title
    <?= $mlIsDark ? ', .ml-field label, .ml-subhead, .ml-user-name, .ml-clone-item, .ml-sql-origin-title' : '' ?> {
        color: #f1f5f9 !important;
        border-color: #334155 !important;
    }
    html.mapos-theme-dark .ml-clone-item,
    html.mapos-theme-dark .ml-user-row,
    html.mapos-theme-dark .ml-sql-origin-card,
    html.mapos-theme-dark .ml-logo-upload
    <?= $mlIsDark ? ', .ml-clone-item, .ml-user-row, .ml-sql-origin-card, .ml-logo-upload' : '' ?> {
        background: #0f172a !important;
        border-color: #334155 !important;
    }
    html.mapos-theme-dark .ml-user-row.is-master,
    html.mapos-theme-dark .ml-sql-origin-card.is-selected
    <?= $mlIsDark ? ', .ml-user-row.is-master, .ml-sql-origin-card.is-selected' : '' ?> {
        border-color: #3b82f6 !important;
        background: rgba(37, 99, 235, 0.18) !important;
    }
    html.mapos-theme-dark .ml-logo-preview,
    html.mapos-theme-dark .ml-logo-pick,
    html.mapos-theme-dark .ml-modal input[type="text"],
    html.mapos-theme-dark .ml-modal input[type="password"],
    html.mapos-theme-dark .ml-modal input[type="email"],
    html.mapos-theme-dark .ml-modal input[type="number"],
    html.mapos-theme-dark .ml-modal select
    <?= $mlIsDark ? ', .ml-logo-preview, .ml-logo-pick, .ml-modal input[type="text"], .ml-modal input[type="password"], .ml-modal input[type="email"], .ml-modal input[type="number"], .ml-modal select' : '' ?> {
        background-color: #1e2433 !important;
        border-color: #475569 !important;
        color: #f1f5f9 !important;
    }
    html.mapos-theme-dark .ml-pass-eye-btn
    <?= $mlIsDark ? ', .ml-pass-eye-btn' : '' ?> {
        color: #94a3b8 !important;
    }
    html.mapos-theme-dark .ml-pass-eye-btn:hover
    <?= $mlIsDark ? ', .ml-pass-eye-btn:hover' : '' ?> {
        color: #f1f5f9 !important;
        background: rgba(255, 255, 255, 0.08) !important;
    }
    html.mapos-theme-dark .ml-copy-mini-btn
    <?= $mlIsDark ? ', .ml-copy-mini-btn' : '' ?> {
        background: #1e2433 !important;
        border-color: #475569 !important;
        color: #cbd5e1 !important;
    }
    html.mapos-theme-dark .ml-copy-mini-btn:hover
    <?= $mlIsDark ? ', .ml-copy-mini-btn:hover' : '' ?> {
        border-color: #3b82f6 !important;
        color: #93c5fd !important;
        background: rgba(37, 99, 235, 0.18) !important;
    }
    html.mapos-theme-dark .ml-copy-mini-btn.is-copied
    <?= $mlIsDark ? ', .ml-copy-mini-btn.is-copied' : '' ?> {
        border-color: #22c55e !important;
        background: rgba(22, 163, 74, 0.2) !important;
        color: #86efac !important;
    }
    html.mapos-theme-dark .ml-emit-detected-banner
    <?= $mlIsDark ? ', .ml-emit-detected-banner' : '' ?> {
        background: rgba(22, 163, 74, 0.14) !important;
        border-color: #22c55e !important;
        color: #dcfce7 !important;
    }
    html.mapos-theme-dark .ml-emit-banner-sub,
    html.mapos-theme-dark .ml-emit-keep-toggle
    <?= $mlIsDark ? ', .ml-emit-banner-sub, .ml-emit-keep-toggle' : '' ?> {
        color: #bbf7d0 !important;
    }
    html.mapos-theme-dark .ml-emit-fields-locked input[type="text"],
    html.mapos-theme-dark .ml-emit-fields-locked input[type="email"]
    <?= $mlIsDark ? ', .ml-emit-fields-locked input[type="text"], .ml-emit-fields-locked input[type="email"]' : '' ?> {
        background-color: #0f172a !important;
    }
    html.mapos-theme-dark .ml-sql-origin-sub,
    html.mapos-theme-dark .ml-user-email,
    html.mapos-theme-dark .ml-logo-name,
    html.mapos-theme-dark .ml-users-toolbar
    <?= $mlIsDark ? ', .ml-sql-origin-sub, .ml-user-email, .ml-logo-name, .ml-users-toolbar' : '' ?> {
        color: #94a3b8 !important;
    }
    @media (max-width: 680px) {
        .ml-modal {
            width: calc(100vw - 14px) !important;
            top: 8px !important;
            max-height: calc(100vh - 16px) !important;
        }
        .ml-modal-tabs {
            padding: 8px 10px;
            gap: 4px;
        }
        .ml-modal-tab-btn {
            height: 32px;
            padding: 0 8px;
            font-size: 11.5px;
            gap: 4px;
        }
        .ml-modal .modal-body {
            padding: 13px 12px;
            max-height: calc(100vh - 186px) !important;
        }
        .ml-modal .modal-footer {
            padding: 10px 12px !important;
            gap: 8px;
        }
        .ml-form-grid,
        .ml-form-grid-3,
        .ml-clone-grid,
        .ml-sql-origin-grid,
        .ml-grid-name-sigla,
        .ml-grid-num-bairro,
        .ml-grid-cid-uf {
            grid-template-columns: minmax(0, 1fr);
        }
        .ml-user-row {
            grid-template-columns: minmax(0, 1fr);
            gap: 7px;
        }
        .ml-input-btn-row .button.btn {
            min-width: 96px !important;
        }
        .ml-emit-banner-controls {
            flex-direction: column;
            align-items: stretch;
        }
        .ml-emit-banner-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            width: 100%;
        }
        .ml-emit-banner-actions .ml-copy-mini-btn {
            justify-content: center;
            width: 100%;
        }
    }
    .ml-dest-preview {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        padding: 9px 12px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 12.5px;
        line-height: 1.4;
    }
    .ml-dest-preview i {
        flex: 0 0 auto;
        font-size: 17px;
        margin-top: 1px;
    }
    .ml-dest-preview.is-existente {
        background: rgba(22, 163, 74, 0.08);
        border-color: rgba(22, 163, 74, 0.32);
        color: #166534;
    }
    .ml-dest-preview.is-criar {
        background: rgba(37, 99, 235, 0.08);
        border-color: rgba(37, 99, 235, 0.3);
        color: #1e40af;
    }
    .ml-dest-preview.is-reativar {
        background: rgba(217, 119, 6, 0.1);
        border-color: rgba(217, 119, 6, 0.35);
        color: #92400e;
    }
    .ml-dest-preview.is-erro {
        background: rgba(220, 38, 38, 0.08);
        border-color: rgba(220, 38, 38, 0.3);
        color: #991b1b;
    }
    html.mapos-theme-dark .ml-dest-preview {
        background: rgba(15, 23, 42, 0.55);
        border-color: rgba(148, 163, 184, 0.28);
        color: #cbd5e1;
    }
    html.mapos-theme-dark .ml-dest-preview.is-existente {
        background: rgba(22, 163, 74, 0.16);
        border-color: rgba(74, 222, 128, 0.32);
        color: #86efac;
    }
    html.mapos-theme-dark .ml-dest-preview.is-criar {
        background: rgba(59, 130, 246, 0.16);
        border-color: rgba(96, 165, 250, 0.32);
        color: #93c5fd;
    }
    html.mapos-theme-dark .ml-dest-preview.is-reativar {
        background: rgba(245, 158, 11, 0.18);
        border-color: rgba(251, 191, 36, 0.35);
        color: #fcd34d;
    }
    html.mapos-theme-dark .ml-dest-preview.is-erro {
        background: rgba(239, 68, 68, 0.18);
        border-color: rgba(248, 113, 113, 0.35);
        color: #fca5a5;
    }
</style>

<!-- Modal Criar / Editar Loja (4 abas em pílulas) -->
<div id="modalMultiLojaForm" class="modal hide fade ml-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <form id="formMultiLojaModal" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="loja_id" id="mlLojaId" value="0">
        <div class="modal-header">
            <h5 id="mlModalTitulo"><i class="bx bx-store-alt"></i> Nova Loja ou Filial</h5>
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        </div>

        <div class="ml-modal-tabs" id="mlModalTabs" role="tablist">
            <button type="button" class="ml-modal-tab-btn is-active" data-ml-tab="unidade" role="tab">
                <i class="bx bx-id-card"></i><span>Unidade</span>
            </button>
            <button type="button" class="ml-modal-tab-btn" data-ml-tab="sql" id="mlTabBtnSql" role="tab">
                <i class="bx bx-data"></i><span>Banco SQL</span>
            </button>
            <button type="button" class="ml-modal-tab-btn" data-ml-tab="emitente" id="mlTabBtnEmitente" role="tab">
                <i class="bx bx-receipt"></i><span>Emitente</span><span class="ml-tab-dot" id="mlTabEmitDot" style="display:none;"></span>
            </button>
            <button type="button" class="ml-modal-tab-btn" data-ml-tab="usuarios" role="tab">
                <i class="bx bx-group"></i><span>Usuários</span>
            </button>
        </div>

        <div class="modal-body">
            <div id="mlFormError" class="ml-status-feedback"></div>

            <!-- Aba 1: Unidade -->
            <div class="ml-modal-tab-pane is-active" data-ml-pane="unidade">
                <div class="ml-grid-name-sigla">
                    <div class="ml-field">
                        <label for="mlNome">Nome da Unidade</label>
                        <input type="text" name="nome" id="mlNome" required placeholder="Ex.: Filial Centro">
                    </div>
                    <div class="ml-field">
                        <label for="mlSigla">Sigla</label>
                        <input type="text" name="sigla" id="mlSigla" maxlength="8" placeholder="FIL2">
                    </div>
                </div>

                <div class="ml-form-grid" style="margin-top:13px;">
                    <div class="ml-field">
                        <label for="mlSubdominio">
                            Subdomínio ou Domínio
                            <button type="button" class="cfg-help-tip" data-help="Opcional. Informe por exemplo filial2.seudominio.com ou apenas filial2. Deixe em branco para operar no mesmo domínio principal." aria-label="Ajuda">?</button>
                        </label>
                        <input type="text" name="subdominio" id="mlSubdominio" placeholder="Deixe vazio para domínio principal">
                    </div>
                    <div class="ml-field" id="mlManutFieldWrap">
                        <label for="mlManutencao">Operação</label>
                        <select name="em_manutencao" id="mlManutencao">
                            <option value="0">Ativa</option>
                            <option value="1">Em Manutenção</option>
                        </select>
                    </div>
                    <div class="ml-field ml-full-row">
                        <label for="mlCor">Cor de Identificação</label>
                        <div class="ml-color-row">
                            <button type="button" class="ml-color-swatch" data-color="#2563eb" style="background:#2563eb;" aria-label="Azul"></button>
                            <button type="button" class="ml-color-swatch" data-color="#0ea5e9" style="background:#0ea5e9;" aria-label="Azul claro"></button>
                            <button type="button" class="ml-color-swatch" data-color="#0f766e" style="background:#0f766e;" aria-label="Verde petróleo"></button>
                            <button type="button" class="ml-color-swatch" data-color="#16a34a" style="background:#16a34a;" aria-label="Verde"></button>
                            <button type="button" class="ml-color-swatch" data-color="#ea580c" style="background:#ea580c;" aria-label="Laranja"></button>
                            <button type="button" class="ml-color-swatch" data-color="#dc2626" style="background:#dc2626;" aria-label="Vermelho"></button>
                            <button type="button" class="ml-color-swatch" data-color="#7c3aed" style="background:#7c3aed;" aria-label="Roxo"></button>
                            <button type="button" class="ml-color-swatch" data-color="#475569" style="background:#475569;" aria-label="Grafite"></button>
                            <input type="color" name="cor" id="mlCor" class="ml-color-native" value="#0ea5e9" title="Escolher outra cor">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aba 2: Banco SQL -->
            <div class="ml-modal-tab-pane" data-ml-pane="sql">
                <div class="ml-sql-status-bar">
                    <span id="mlSqlModeBadge" class="ml-badge ml-badge-info"><i class="bx bx-server"></i> SQL Local</span>
                    <button type="button" id="btnMlCopySqlInfo" class="ml-copy-mini-btn" title="Copiar dados de conexão sem a senha"><i class="bx bx-copy"></i> <span>Copiar dados</span></button>
                </div>
                <div class="ml-sql-origin-grid">
                    <label class="ml-sql-origin-card is-selected" for="mlDbOrigemLocal">
                        <input type="radio" name="ml_db_origem" id="mlDbOrigemLocal" value="1" checked>
                        <span class="ml-sql-origin-txt">
                            <span class="ml-sql-origin-title">Mesmo Servidor SQL Instalado</span>
                            <span class="ml-sql-origin-sub">Cria um novo banco ou conecta a um banco no MySQL local.</span>
                        </span>
                    </label>
                    <label class="ml-sql-origin-card" for="mlDbOrigemRemoto">
                        <input type="radio" name="ml_db_origem" id="mlDbOrigemRemoto" value="0">
                        <span class="ml-sql-origin-txt">
                            <span class="ml-sql-origin-title">Banco SQL Online de Qualquer Hospedagem</span>
                            <span class="ml-sql-origin-sub">Conecta a MySQL ou MariaDB remoto via host, porta e credenciais.</span>
                        </span>
                    </label>
                </div>

                <div class="ml-field">
                    <label for="mlDbDatabase">Nome do Banco SQL Exclusivo</label>
                    <div class="ml-input-btn-row">
                        <input type="text" name="db_database" id="mlDbDatabase" placeholder="Ex.: mapos_filial2">
                        <button type="button" class="button btn btn-info" id="btnMlTestarSql">
                            <span class="button__icon"><i class="bx bx-plug"></i></span>
                            <span class="button__text2">Testar SQL</span>
                        </button>
                    </div>
                </div>

                <div id="mlSqlFeedback" class="ml-status-feedback" style="margin-top:10px;margin-bottom:0;"></div>

                <div id="mlDbCustomFields" class="ml-form-grid-3" style="display:none; margin-top:13px;">
                    <div class="ml-field">
                        <label for="mlDbHost">Servidor Host</label>
                        <input type="text" name="db_hostname" id="mlDbHost" placeholder="sql.suahospedagem.com">
                    </div>
                    <div class="ml-field">
                        <label for="mlDbPort">Porta</label>
                        <input type="number" name="db_port" id="mlDbPort" value="3306">
                    </div>
                    <div class="ml-field">
                        <label for="mlDbUser">Usuário SQL</label>
                        <input type="text" name="db_username" id="mlDbUser" placeholder="usuario_sql">
                    </div>
                    <div class="ml-field ml-full-row">
                        <label for="mlDbPass">Senha SQL</label>
                        <div class="ml-pass-wrap">
                            <input type="password" name="db_password" id="mlDbPass" autocomplete="new-password" placeholder="Deixe vazio ao editar para manter a senha salva">
                            <button type="button" id="btnMlTogglePass" class="ml-pass-eye-btn" aria-label="Mostrar ou ocultar senha" title="Mostrar ou ocultar senha"><i class="bx bx-show"></i></button>
                        </div>
                    </div>
                    <label class="ml-clone-item ml-full-row" for="mlDbSsl">
                        <input type="checkbox" name="db_ssl" id="mlDbSsl" value="1">
                        <span>Conexão segura SSL/TLS</span>
                    </label>
                </div>

                <div id="mlCloneSection">
                    <div class="ml-subhead"><i class="bx bx-copy-alt"></i> Clonagem Inicial de Outra Unidade</div>
                    <div class="ml-field ml-clone-origin-wrap">
                        <label for="mlCloneOrigemLoja">Copiar estrutura e cadastros selecionados de</label>
                        <select name="clone_origem_loja_id" id="mlCloneOrigemLoja"></select>
                    </div>
                    <div class="ml-clone-grid">
                        <label class="ml-clone-item">
                            <input type="checkbox" name="clonar_produtos" id="mlCloneProdutos" value="1" checked>
                            <span>Produtos e variações zerados</span>
                        </label>
                        <label class="ml-clone-item">
                            <input type="checkbox" name="clonar_servicos" id="mlCloneServicos" value="1" checked>
                            <span>Serviços cadastrados</span>
                        </label>
                        <label class="ml-clone-item">
                            <input type="checkbox" name="clonar_agenda" id="mlCloneAgenda" value="1" checked>
                            <span>Fluxos da agenda e categorias</span>
                        </label>
                        <label class="ml-clone-item">
                            <input type="checkbox" name="clonar_clientes" id="mlCloneClientes" value="1">
                            <span>Clientes cadastrados</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Aba 3: Emitente -->
            <div class="ml-modal-tab-pane" data-ml-pane="emitente">
                <div id="mlEmitDetectedBanner" class="ml-emit-detected-banner">
                    <div class="ml-emit-banner-head">
                        <i class="bx bx-check-shield"></i>
                        <div class="ml-emit-banner-txt">
                            <span class="ml-emit-banner-title">Emitente encontrado neste banco SQL</span>
                            <span class="ml-emit-banner-sub">Os dados puxados aparecem abaixo. Mantenha marcado para preservar sem alterar, ou desmarque para editar.</span>
                        </div>
                    </div>
                    <div class="ml-emit-banner-controls">
                        <label class="ml-emit-keep-toggle" for="mlEmitManterExistente">
                            <input type="checkbox" id="mlEmitManterExistente" name="manter_emitente_existente" value="1">
                            <span>Manter emitente atual sem alterar</span>
                        </label>
                        <div class="ml-emit-banner-actions">
                            <button type="button" class="ml-copy-mini-btn" id="btnMlToggleEditEmit"><i class="bx bx-edit-alt"></i> <span>Alterar dados</span></button>
                            <button type="button" class="ml-copy-mini-btn" id="btnMlReloadEmitDb"><i class="bx bx-revision"></i> <span>Recarregar</span></button>
                        </div>
                    </div>
                </div>
                <div class="ml-form-grid" id="mlEmitFieldsGrid">
                    <div class="ml-field">
                        <label for="mlEmitCnpj">CNPJ</label>
                        <div class="ml-input-btn-row">
                            <input type="text" name="emit_cnpj" id="mlEmitCnpj" placeholder="00.000.000/0000-00">
                            <button type="button" class="button btn btn-inverse" id="btnMlBuscarCnpj">
                                <span class="button__icon"><i class="bx bx-search"></i></span>
                                <span class="button__text2">Buscar</span>
                            </button>
                        </div>
                    </div>
                    <div class="ml-field">
                        <label for="mlEmitNome">Razão Social ou Fantasia</label>
                        <input type="text" name="emit_nome" id="mlEmitNome" placeholder="Nome exibido nos documentos">
                    </div>
                    <div class="ml-field">
                        <label for="mlEmitIe">Inscrição Estadual</label>
                        <input type="text" name="emit_ie" id="mlEmitIe" placeholder="Opcional">
                    </div>
                    <div class="ml-field">
                        <label for="mlEmitTelefone">Telefone</label>
                        <input type="text" name="emit_telefone" id="mlEmitTelefone" placeholder="(00) 00000-0000">
                    </div>
                    <div class="ml-field">
                        <label for="mlEmitEmail">E-mail</label>
                        <input type="email" name="emit_email" id="mlEmitEmail" placeholder="contato@unidade.com.br">
                    </div>
                    <div class="ml-field">
                        <label for="mlEmitCep">CEP</label>
                        <div class="ml-input-btn-row">
                            <input type="text" name="emit_cep" id="mlEmitCep" placeholder="00000-000">
                            <button type="button" class="button btn btn-inverse" id="btnMlBuscarCep">
                                <span class="button__icon"><i class="bx bx-map"></i></span>
                                <span class="button__text2">CEP</span>
                            </button>
                        </div>
                    </div>
                    <div class="ml-field">
                        <label for="mlEmitRua">Logradouro</label>
                        <input type="text" name="emit_rua" id="mlEmitRua" placeholder="Rua ou avenida">
                    </div>
                    <div class="ml-grid-num-bairro">
                        <div class="ml-field">
                            <label for="mlEmitNumero">Número</label>
                            <input type="text" name="emit_numero" id="mlEmitNumero" placeholder="Nº">
                        </div>
                        <div class="ml-field">
                            <label for="mlEmitBairro">Bairro</label>
                            <input type="text" name="emit_bairro" id="mlEmitBairro" placeholder="Bairro">
                        </div>
                    </div>
                    <div class="ml-grid-cid-uf">
                        <div class="ml-field">
                            <label for="mlEmitCidade">Cidade</label>
                            <input type="text" name="emit_cidade" id="mlEmitCidade" placeholder="Cidade">
                        </div>
                        <div class="ml-field">
                            <label for="mlEmitUf">UF</label>
                            <input type="text" name="emit_uf" id="mlEmitUf" maxlength="2" placeholder="UF">
                        </div>
                    </div>
                    <div class="ml-field ml-full-row">
                        <label>Logotipo da Unidade</label>
                        <div class="ml-logo-upload">
                            <div class="ml-logo-preview" id="mlEmitLogoPreview">
                                <i class="bx bx-image-alt"></i>
                            </div>
                            <div class="ml-logo-meta">
                                <label class="ml-logo-pick" for="mlEmitLogo">
                                    <i class="bx bx-upload"></i><span>Selecionar imagem</span>
                                </label>
                                <span class="ml-logo-name" id="mlEmitLogoName">Nenhum arquivo selecionado</span>
                                <input type="file" name="logo_emitente" id="mlEmitLogo" accept="image/png,image/jpeg,image/webp,image/bmp" style="display:none;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aba 4: Usuários -->
            <div class="ml-modal-tab-pane" data-ml-pane="usuarios">
                <div class="ml-users-toolbar">
                    <span>Selecione quais contas têm acesso a esta unidade e seu perfil nesta loja.</span>
                    <span class="ml-badge ml-badge-info" id="mlUsersCountBadge">0 ativo(s)</span>
                </div>
                <div id="mlUsersList" class="ml-users-list"></div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="button btn btn-danger" data-dismiss="modal">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-primary" id="btnMlSalvarLoja">
                <span class="button__icon"><i class="bx bx-save"></i></span>
                <span class="button__text2">Salvar Unidade</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Transferir Estoque entre Lojas -->
<div id="modalTransferirEstoqueLojas" class="modal hide fade ml-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <form id="formMlTransfEstoque">
        <div class="modal-header">
            <h5><i class="bx bx-transfer"></i> Transferir Estoque entre Lojas</h5>
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        </div>
        <div class="modal-body">
            <div id="mlTransfFeedback" class="ml-status-feedback"></div>
            <div class="ml-form-grid">
                <div class="ml-field">
                    <label for="mlTrOrigem">Unidade de Origem</label>
                    <select id="mlTrOrigem" name="loja_origem_id" required></select>
                </div>
                <div class="ml-field">
                    <label for="mlTrDestino">Unidade de Destino</label>
                    <select id="mlTrDestino" name="loja_destino_id" required></select>
                </div>
                <div class="ml-field ml-full-row">
                    <label for="mlTrBuscaProd">Buscar Produto na Origem</label>
                    <div class="ml-input-btn-row">
                        <input type="text" id="mlTrBuscaProd" placeholder="Descrição ou código de barras">
                        <button type="button" class="button btn btn-info" id="btnMlTrBuscar">
                            <span class="button__icon"><i class="bx bx-search"></i></span>
                            <span class="button__text2">Buscar</span>
                        </button>
                    </div>
                </div>
                <div class="ml-field ml-full-row">
                    <label for="mlTrProduto">Produto</label>
                    <select id="mlTrProduto" name="produto_origem_id" required>
                        <option value="">Selecione a origem e busque um produto</option>
                    </select>
                </div>
                <div class="ml-field ml-full-row" id="mlTrVarWrap" style="display:none;">
                    <label for="mlTrVariacao">Variação</label>
                    <select id="mlTrVariacao" name="variacao_origem_id">
                        <option value="0">Selecione uma variação</option>
                    </select>
                </div>
                <div class="ml-field ml-full-row" id="mlTrDestPreviewWrap" style="display:none;">
                    <div id="mlTrDestPreview" class="ml-dest-preview"></div>
                </div>
                <div class="ml-field">
                    <label for="mlTrQtd">Quantidade</label>
                    <input type="number" id="mlTrQtd" name="quantidade" min="1" value="1" required>
                </div>
                <div class="ml-field">
                    <label for="mlTrObs">Observação</label>
                    <input type="text" id="mlTrObs" name="observacao" placeholder="Motivo ou romaneio">
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-danger" data-dismiss="modal">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-success" id="btnMlConfirmarTransf">
                <span class="button__icon"><i class="bx bx-check"></i></span>
                <span class="button__text2">Transferir</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Sincronizar Preços da Matriz para Filial -->
<div id="modalMlSyncPrecos" class="modal hide fade ml-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <form id="formMlSyncPrecos">
        <div class="modal-header">
            <h5><i class="bx bx-sync"></i> Sincronizar Preços da Matriz</h5>
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        </div>
        <div class="modal-body">
            <div id="mlSyncFeedback" class="ml-status-feedback"></div>
            <div class="ml-field" style="margin-bottom:14px !important;">
                <label for="mlSyncDestino">Filial de Destino</label>
                <select id="mlSyncDestino" name="loja_destino_id" required></select>
            </div>
            <div class="ml-clone-grid">
                <label class="ml-clone-item">
                    <input type="checkbox" name="sync_venda" value="1" checked>
                    <span>Atualizar preço de venda</span>
                </label>
                <label class="ml-clone-item">
                    <input type="checkbox" name="sync_compra" value="1">
                    <span>Atualizar preço de custo</span>
                </label>
                <label class="ml-clone-item">
                    <input type="checkbox" name="sync_variacoes" value="1" checked>
                    <span>Sincronizar variações</span>
                </label>
                <label class="ml-clone-item">
                    <input type="checkbox" name="criar_faltantes" value="1">
                    <span>Criar faltantes com estoque zerado</span>
                </label>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-danger" data-dismiss="modal">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-warning" id="btnMlConfirmarSync">
                <span class="button__icon"><i class="bx bx-sync"></i></span>
                <span class="button__text2">Sincronizar</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Excluir Unidade (com senha do administrador) -->
<div id="modalMlExcluirLoja" class="modal hide fade ml-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <form id="formMlExcluirLoja" novalidate>
        <input type="hidden" name="loja_id" id="mlDelLojaId" value="0">
        <div class="modal-header">
            <h5><i class="bx bx-trash" style="color:#dc2626;"></i> Excluir Unidade</h5>
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        </div>
        <div class="modal-body">
            <div class="ml-danger-box">
                <i class="bx bx-error-circle"></i>
                <div>
                    <strong>Ação irreversível.</strong> Você está prestes a remover a unidade <strong id="mlDelLojaNome">—</strong>
                    (banco: <code id="mlDelLojaDb">—</code>) do painel Multi-Lojas.
                </div>
            </div>
            <div id="mlDelFeedback" class="ml-status-feedback" style="margin-bottom:12px;"></div>
            <div class="ml-clone-grid" style="grid-template-columns:minmax(0,1fr); margin-bottom:13px;">
                <label class="ml-clone-item" id="mlDelDropDbWrap" for="mlDelDropDb">
                    <input type="checkbox" name="dropar_banco_local" id="mlDelDropDb" value="1">
                    <span>Apagar permanentemente o banco SQL local</span>
                </label>
                <label class="ml-clone-item" for="mlDelMidias">
                    <input type="checkbox" name="apagar_midias" id="mlDelMidias" value="1">
                    <span>Apagar mídias e uploads isolados da unidade</span>
                </label>
            </div>
            <div class="ml-field">
                <label for="mlDelSenhaAdmin">Senha do Administrador</label>
                <div class="ml-pass-wrap">
                    <input type="password" name="senha_admin" id="mlDelSenhaAdmin" autocomplete="current-password" placeholder="Digite sua senha de administrador para confirmar" required>
                    <button type="button" id="btnMlToggleDelPass" class="ml-pass-eye-btn" aria-label="Mostrar ou ocultar senha" title="Mostrar ou ocultar senha"><i class="bx bx-show"></i></button>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button btn btn-inverse" data-dismiss="modal">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-danger" id="btnMlConfirmarExcluir">
                <span class="button__icon"><i class="bx bx-trash"></i></span>
                <span class="button__text2">Excluir Unidade</span>
            </button>
        </div>
    </form>
</div>

<script>
(function () {
    var mlInitialLojas = <?= json_encode($mlLojas, JSON_UNESCAPED_UNICODE) ?>;
    var mlInitialTransfs = <?= json_encode($mlTransfs, JSON_UNESCAPED_UNICODE) ?>;
    var mlUsersMatriz = <?= json_encode($mlUsuariosMatriz, JSON_UNESCAPED_UNICODE) ?>;
    var mlPermissoes = <?= json_encode($mlPermissoes, JSON_UNESCAPED_UNICODE) ?>;
    var mlProdutosCache = [];

    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function fmtMoney(v) {
        var n = parseFloat(v) || 0;
        return 'R$ ' + n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function setFeedback($el, ok, msg, meta) {
        var icon = ok ? 'bx-check-circle' : 'bx-error-circle';
        var html = '<i class="bx ' + icon + '"></i>' +
            '<div class="ml-status-feedback-body">' +
            '<span>' + esc(msg || '') + '</span>' +
            (meta ? '<span class="ml-status-feedback-meta">' + esc(meta) + '</span>' : '') +
            '</div>';
        $el.removeClass('is-ok is-err').addClass(ok ? 'is-ok' : 'is-err').html(html).show();
    }

    function ativarAbaModal(nome) {
        $('#mlModalTabs .ml-modal-tab-btn').removeClass('is-active');
        $('#mlModalTabs .ml-modal-tab-btn[data-ml-tab="' + nome + '"]').addClass('is-active');
        $('#modalMultiLojaForm .ml-modal-tab-pane').removeClass('is-active');
        $('#modalMultiLojaForm .ml-modal-tab-pane[data-ml-pane="' + nome + '"]').addClass('is-active');
        var btn = $('#mlModalTabs .ml-modal-tab-btn[data-ml-tab="' + nome + '"]')[0];
        if (btn && btn.scrollIntoView) {
            btn.scrollIntoView({ inline: 'nearest', block: 'nearest' });
        }
    }

    function syncColorSwatches(hex) {
        var norm = String(hex || '#0ea5e9').toLowerCase();
        $('#mlCor').val(norm);
        $('.ml-color-swatch').removeClass('is-selected');
        $('.ml-color-swatch[data-color="' + norm + '"]').addClass('is-selected');
    }

    function resetLogoPreview(url) {
        var $prev = $('#mlEmitLogoPreview').empty();
        if (url) {
            $prev.append($('<img>', { src: url, alt: 'Logotipo' }));
            $('#mlEmitLogoName').text('Logotipo atual carregado');
        } else {
            $prev.html('<i class="bx bx-image-alt"></i>');
            $('#mlEmitLogoName').text('Nenhum arquivo selecionado');
        }
    }

    function updateUsersCount() {
        var total = $('#mlUsersList .ml-user-chk:checked').length;
        $('#mlUsersCountBadge').text(total + ' ativo' + (total === 1 ? '' : 's'));
    }

    function renderUsersMatrix(acessosMap) {
        var $wrap = $('#mlUsersList').empty();
        if (!mlUsersMatriz.length) {
            $wrap.html('<div class="ml-empty-box">Nenhum usuário encontrado na Matriz.</div>');
            updateUsersCount();
            return;
        }
        mlUsersMatriz.forEach(function (u) {
            var emailLower = String(u.email || '').toLowerCase();
            var isMaster = (parseInt(u.idUsuarios, 10) === 1 || parseInt(u.permissoes_id, 10) === 1);
            var acc = (acessosMap && acessosMap[emailLower]) ? acessosMap[emailLower] : null;
            var checked = isMaster || (acc ? parseInt(acc.ativo, 10) === 1 : false);
            var permSel = acc ? parseInt(acc.permissao_id, 10) : (parseInt(u.permissoes_id, 10) || 2);

            var opts = '';
            mlPermissoes.forEach(function (p) {
                var sel = parseInt(p.idPermissao, 10) === permSel ? ' selected' : '';
                opts += '<option value="' + esc(p.idPermissao) + '"' + sel + '>' + esc(p.nome) + '</option>';
            });

            var rowHtml = '<div class="ml-user-row' + (isMaster ? ' is-master' : '') + '" data-email="' + esc(emailLower) + '">' +
                '<label class="ml-user-check">' +
                '<input type="checkbox" class="ml-user-chk"' + (checked ? ' checked' : '') + (isMaster ? ' disabled' : '') + '>' +
                '<span class="ml-user-info">' +
                '<span class="ml-user-name">' + esc(u.nome) + (isMaster ? ' · Admin Mestre' : '') + '</span>' +
                '<span class="ml-user-email">' + esc(u.email) + '</span>' +
                '</span>' +
                '</label>' +
                '<select class="ml-user-perm"' + (isMaster ? ' disabled' : '') + '>' + opts + '</select>' +
                '</div>';
            $wrap.append(rowHtml);
        });
        updateUsersCount();
    }

    function renderStores(lojas) {
        mlInitialLojas = lojas || [];
        var $grid = $('#mlStoresGrid').empty();
        if (!mlInitialLojas.length) {
            $grid.html('<div class="ml-empty-box">Nenhuma unidade cadastrada.</div>');
            return;
        }
        mlInitialLojas.forEach(function (l) {
            var cor = esc(l.cor || '#2563eb');
            var topStatusBadge = l.is_atual
                ? '<span class="ml-badge ml-badge-ok">Unidade atual</span>'
                : (parseInt(l.em_manutencao, 10) === 1
                    ? '<span class="ml-badge ml-badge-warn">Manutenção</span>'
                    : (parseInt(l.ativo, 10) === 1 ? '<span class="ml-badge ml-badge-info">' + (parseInt(l.is_matriz, 10) === 1 ? 'Matriz' : 'Ativa') + '</span>' : '<span class="ml-badge ml-badge-err">Inativa</span>'));
            var dbStatusHtml = l.db_online
                ? '<span style="color:#16a34a;font-weight:700;">● ' + esc(l.latency_ms) + ' ms</span>'
                : '<span style="color:#dc2626;font-weight:700;">● Offline</span>';
            var isRemoto = (parseInt(l.db_usa_credencial_padrao, 10) === 0 || parseInt(l.db_usa_padrao, 10) === 0);
            var sqlTipo = isRemoto ? ('SQL Remoto' + (parseInt(l.db_ssl, 10) === 1 ? ' · SSL' : '')) : 'SQL Local';

            var hostText = l.subdominio
                ? ('<code>' + esc(l.subdominio) + '</code>')
                : (parseInt(l.is_matriz, 10) === 1 ? 'Domínio principal' : ('Atalho direto: <code>/' + esc(l.id) + '</code>'));
            var emitText = l.emitente_resumo ? esc(l.emitente_resumo) : 'Emitente não configurado';
            var saldoClass = parseFloat(l.saldo_mes) < 0 ? 'is-danger' : 'is-success';

            var btnAcessar = l.is_atual
                ? '<button type="button" class="button btn btn-success is-disabled-action" disabled aria-disabled="true" title="Você já está nesta unidade" style="opacity:0.6;cursor:not-allowed!important;"><span class="button__icon"><i class="bx bx-check-circle"></i></span><span class="button__text2">Aberta</span></button>'
                : '<button type="button" class="button btn btn-success btn-ml-switch" data-id="' + esc(l.id) + '"><span class="button__icon"><i class="bx bx-log-in-circle"></i></span><span class="button__text2">Acessar</span></button>';

            var btnManut = parseInt(l.is_matriz, 10) === 1
                ? '<button type="button" class="button btn btn-inverse is-disabled-action" disabled aria-disabled="true" title="A Matriz permanece sempre ativa" style="opacity:0.45;cursor:not-allowed!important;"><span class="button__icon"><i class="bx bx-shield"></i></span><span class="button__text2">Principal</span></button>'
                : '<button type="button" class="button btn ' + (parseInt(l.em_manutencao, 10) === 1 ? 'btn-primary' : 'btn-warning') + ' btn-ml-manut" data-id="' + esc(l.id) + '" data-val="' + (parseInt(l.em_manutencao, 10) === 1 ? '0' : '1') + '"><span class="button__icon"><i class="bx bx-wrench"></i></span><span class="button__text2">' + (parseInt(l.em_manutencao, 10) === 1 ? 'Liberar' : 'Manutenção') + '</span></button>';

            var isLocalDb = parseInt(l.db_usa_credencial_padrao, 10) === 1 || parseInt(l.db_usa_padrao, 10) === 1;
            var btnExcluir = parseInt(l.is_matriz, 10) === 1
                ? '<button type="button" class="button btn btn-danger ml-btn-del-full is-disabled-action" disabled aria-disabled="true" title="A Matriz principal não pode ser excluída" style="opacity:0.42;filter:grayscale(65%);cursor:not-allowed!important;"><span class="button__icon"><i class="bx bx-trash"></i></span><span class="button__text2">Excluir Unidade</span></button>'
                : '<button type="button" class="button btn btn-danger ml-btn-del-full btn-ml-delete" data-id="' + esc(l.id) + '" data-nome="' + esc(l.nome) + '" data-db="' + esc(l.db_database) + '" data-local="' + (isLocalDb ? '1' : '0') + '"><span class="button__icon"><i class="bx bx-trash"></i></span><span class="button__text2">Excluir Unidade</span></button>';

            var html = '<div class="ml-store-card">' +
                '<div class="ml-store-accent" style="background:' + cor + ';"></div>' +
                '<div class="ml-store-top">' +
                '<div class="ml-store-name-row">' +
                '<span class="ml-store-sigla" style="background:' + cor + ';">' + esc(l.sigla) + '</span>' +
                '<span class="ml-store-name">' + esc(l.nome) + '</span>' +
                '</div>' +
                topStatusBadge +
                '</div>' +
                '<div class="ml-store-meta">' +
                '<div class="ml-store-meta-row"><i class="bx bx-receipt"></i><span>' + emitText + (l.cnpj ? ' · ' + esc(l.cnpj) : '') + '</span></div>' +
                '<div class="ml-store-meta-row"><i class="bx bx-globe"></i><span>' + hostText + '</span></div>' +
                '<div class="ml-store-meta-row"><i class="bx bx-data"></i><span><code>' + esc(l.db_database) + '</code> · ' + sqlTipo + ' · ' + dbStatusHtml + '</span></div>' +
                '</div>' +
                '<div class="ml-kpi-grid">' +
                '<div class="ml-kpi-box"><span class="ml-kpi-lbl">Vendas no mês</span><span class="ml-kpi-val">' + fmtMoney(l.vendas_mes_total) + '</span></div>' +
                '<div class="ml-kpi-box"><span class="ml-kpi-lbl">O.S. abertas</span><span class="ml-kpi-val">' + esc(l.os_abertas_qtd) + '</span></div>' +
                '<div class="ml-kpi-box"><span class="ml-kpi-lbl">Saldo do mês</span><span class="ml-kpi-val ' + saldoClass + '">' + fmtMoney(l.saldo_mes) + '</span></div>' +
                '<div class="ml-kpi-box"><span class="ml-kpi-lbl">Estoque crítico</span><span class="ml-kpi-val ' + (parseInt(l.estoque_critico_qtd, 10) > 0 ? 'is-danger' : '') + '">' + esc(l.estoque_critico_qtd) + '</span></div>' +
                '</div>' +
                '<div class="ml-store-actions">' +
                btnAcessar +
                '<button type="button" class="button btn btn-info btn-ml-edit" data-id="' + esc(l.id) + '"><span class="button__icon"><i class="bx bx-edit"></i></span><span class="button__text2">Editar</span></button>' +
                '<a class="button btn btn-inverse" href="<?= site_url('multilojas/backupLoja/') ?>' + esc(l.id) + '" target="_blank"><span class="button__icon"><i class="bx bx-download"></i></span><span class="button__text2">Backup SQL</span></a>' +
                btnManut +
                btnExcluir +
                '</div>' +
                '</div>';
            $grid.append(html);
        });
    }

    function renderTransfs(rows) {
        mlInitialTransfs = rows || [];
        var $wrap = $('#mlTransfWrap').empty();
        if (!mlInitialTransfs.length) {
            $wrap.html('<div class="ml-empty-box">Nenhuma transferência registrada entre unidades.</div>');
            return;
        }
        var tbl = '<div class="ml-transf-desktop"><table class="table table-bordered table-condensed">' +
            '<thead><tr><th>Data</th><th>Origem</th><th>Destino</th><th>Produto</th><th style="text-align:center;">Qtd.</th><th>Responsável</th><th style="text-align:center;width:104px;">Ações</th></tr></thead><tbody>';
        var cards = '<div class="ml-transf-mobile">';
        mlInitialTransfs.forEach(function (t) {
            var trId = parseInt(t.id, 10) || 0;
            var prodDestId = parseInt(t.produto_destino_id, 10) || 0;
            var isEstornada = parseInt(t.estornada, 10) === 1;
            var destBadge = prodDestId > 0
                ? ' <span class="ml-transf-badge is-dest">Dest. #' + esc(prodDestId) + '</span>'
                : ' <span class="ml-transf-badge is-warn" title="Registro legado sem ID confirmado no destino">Sem ID dest.</span>';
            var estBadge = isEstornada
                ? ' <span class="ml-transf-badge is-estornada">Estornada</span>'
                : '';
            var prodLabel = esc(t.descricao_produto) + (t.variacao_chave ? ' · ' + esc(t.variacao_chave) : '') + destBadge + estBadge;
            var dt = esc((t.created_at || '').substring(0, 16).replace('T', ' '));
            var btnHtml = '';
            if (!isEstornada && prodDestId > 0 && trId > 0) {
                btnHtml = '<button type="button" class="ml-btn-estornar-transf btn-ml-estornar-transf"'
                    + ' data-id="' + trId + '"'
                    + ' data-prod="' + esc(t.descricao_produto) + (t.variacao_chave ? ' · ' + esc(t.variacao_chave) : '') + '"'
                    + ' data-qtd="' + esc(t.quantidade) + '"'
                    + ' data-orig="' + esc(t.origem_nome || t.origem_sigla) + '"'
                    + ' data-dest="' + esc(t.destino_nome || t.destino_sigla) + '"'
                    + ' title="Estornar transferência e devolver o saldo para a origem">'
                    + '<i class="bx bx-undo"></i> Estornar</button>';
            } else {
                var motivoDis = isEstornada
                    ? 'Estornada em ' + esc((t.estornada_em || '').substring(0, 16).replace('T', ' ')) + (t.estornada_por ? ' por ' + esc(t.estornada_por) : '')
                    : 'Registro legado sem ID confirmado no destino';
                btnHtml = '<button type="button" class="ml-btn-estornar-transf is-disabled-action" disabled aria-disabled="true" title="' + motivoDis + '"><i class="bx bx-undo"></i> Estornar</button>';
            }
            var rowCls = isEstornada ? ' class="ml-transf-row-estornada"' : '';
            tbl += '<tr' + rowCls + '><td>' + dt + '</td><td>' + esc(t.origem_nome || t.origem_sigla) + '</td><td>' + esc(t.destino_nome || t.destino_sigla) + '</td><td>' + prodLabel + '</td><td style="text-align:center;font-weight:700;">' + esc(t.quantidade) + '</td><td>' + esc(t.usuario_email) + '</td><td style="text-align:center;">' + btnHtml + '</td></tr>';
            cards += '<div class="ml-transf-card' + (isEstornada ? ' ml-transf-row-estornada' : '') + '"><strong>' + prodLabel + '</strong><span>' + esc(t.origem_nome || t.origem_sigla) + ' → ' + esc(t.destino_nome || t.destino_sigla) + ' · Qtd.: <b>' + esc(t.quantidade) + '</b></span><div class="ml-transf-card-foot"><span style="opacity:0.8;font-size:11.5px;">' + dt + ' · ' + esc(t.usuario_email) + '</span>' + btnHtml + '</div></div>';
        });
        tbl += '</tbody></table></div>';
        cards += '</div>';
        $wrap.html(tbl + cards);
    }

    function refreshResumo() {
        var $btn = $('#btnMlAtualizarResumo').prop('disabled', true);
        $.getJSON('<?= site_url('multilojas/resumoRede') ?>', function (res) {
            if (res && res.result) {
                renderStores(res.lojas || []);
                renderTransfs(res.transferencias || []);
                if (typeof window.MaposMlRebuildHeaderMenu === 'function') {
                    window.MaposMlRebuildHeaderMenu(res.lojas || []);
                }
            }
        }).always(function () {
            $btn.prop('disabled', false);
        });
    }

    function populateCloneOriginStores() {
        var $sel = $('#mlCloneOrigemLoja').empty();
        var lista = Array.isArray(mlInitialLojas) ? mlInitialLojas : [];
        if (!lista.length) {
            $sel.append('<option value="1">Matriz principal</option>');
            return;
        }
        lista.forEach(function (l) {
            var isMat = parseInt(l.is_matriz, 10) === 1;
            var txt = l.nome + ' (' + l.sigla + ')' + (isMat ? ' · Principal' : '') + (l.db_database ? ' — ' + l.db_database : '');
            $sel.append('<option value="' + esc(l.id) + '"' + (isMat ? ' selected' : '') + '>' + esc(txt) + '</option>');
        });
    }

    function populateTransfStores() {
        var $orig = $('#mlTrOrigem').empty();
        var $dest = $('#mlTrDestino').empty();
        mlInitialLojas.forEach(function (l, idx) {
            $orig.append('<option value="' + esc(l.id) + '">' + esc(l.nome) + '</option>');
            $dest.append('<option value="' + esc(l.id) + '"' + (idx === 1 ? ' selected' : '') + '>' + esc(l.nome) + '</option>');
        });
    }

    function buscarProdutosOrigem() {
        var lojaId = $('#mlTrOrigem').val();
        var termo = $('#mlTrBuscaProd').val() || '';
        if (!lojaId) return;
        $('#mlTrProduto').html('<option value="">Carregando...</option>');
        $('#mlTrVariacao').html('<option value="0">Padrão</option>').prop('required', false);
        $('#mlTrVarWrap').hide();
        $.getJSON('<?= site_url('multilojas/buscarProdutosLoja') ?>', { loja_id: lojaId, q: termo }, function (res) {
            mlProdutosCache = (res && res.produtos) ? res.produtos : [];
            var $sel = $('#mlTrProduto').empty();
            if (!mlProdutosCache.length) {
                $sel.append('<option value="">Nenhum produto com estoque encontrado</option>');
                return;
            }
            $sel.append('<option value="">Selecione um produto</option>');
            mlProdutosCache.forEach(function (p) {
                $sel.append('<option value="' + esc(p.id) + '">' + esc(p.descricao) + ' · Saldo: ' + esc(p.estoque) + '</option>');
            });
        });
    }

    var mlDetectedEmitente = null;

    function aplicarEstadoTravaEmitente(travado) {
        var lock = !!travado;
        $('#mlEmitFieldsGrid').toggleClass('ml-emit-fields-locked', lock);
        $('#mlEmitFieldsGrid input[type="text"], #mlEmitFieldsGrid input[type="email"]').prop('readonly', lock);
        $('#btnMlBuscarCnpj, #btnMlBuscarCep, #mlEmitLogo').prop('disabled', lock);
        if (lock) {
            $('#btnMlToggleEditEmit').html('<i class="bx bx-edit-alt"></i> <span>Alterar dados</span>');
        } else {
            $('#btnMlToggleEditEmit').html('<i class="bx bx-lock-alt"></i> <span>Manter intacto</span>');
        }
    }

    function aplicarEmitenteDetectado(em) {
        if (!em || typeof em !== 'object') {
            limparEmitenteDetectado();
            return;
        }
        mlDetectedEmitente = em;
        $('#mlEmitNome').val(em.nome || '');
        $('#mlEmitCnpj').val(em.cnpj || '');
        $('#mlEmitIe').val(em.ie || '');
        $('#mlEmitTelefone').val(em.telefone || '');
        $('#mlEmitEmail').val(em.email || '');
        $('#mlEmitCep').val(em.cep || '');
        $('#mlEmitRua').val(em.rua || '');
        $('#mlEmitNumero').val(em.numero || '');
        $('#mlEmitBairro').val(em.bairro || '');
        $('#mlEmitCidade').val(em.cidade || '');
        $('#mlEmitUf').val(em.uf || '');
        $('#mlEmitLogo').val('');
        resetLogoPreview(em.url_logo || '');
        $('#mlEmitDetectedBanner').css('display', 'flex');
        $('#mlTabEmitDot').show();
        $('#mlEmitManterExistente').prop('checked', true);
        aplicarEstadoTravaEmitente(true);
    }

    function limparEmitenteDetectado() {
        mlDetectedEmitente = null;
        $('#mlEmitDetectedBanner').hide();
        $('#mlTabEmitDot').hide();
        $('#mlEmitManterExistente').prop('checked', false);
        aplicarEstadoTravaEmitente(false);
    }

    function syncSqlModeBadge() {
        var usaLocal = $('input[name="ml_db_origem"]:checked').val() === '1';
        var useSsl = !usaLocal && $('#mlDbSsl').is(':checked');
        var $b = $('#mlSqlModeBadge');
        if (usaLocal) {
            $b.removeClass('ml-badge-warn ml-badge-ok').addClass('ml-badge-info').html('<i class="bx bx-server"></i> SQL Local');
        } else if (useSsl) {
            $b.removeClass('ml-badge-info ml-badge-warn').addClass('ml-badge-ok').html('<i class="bx bx-lock-alt"></i> SQL Remoto · SSL');
        } else {
            $b.removeClass('ml-badge-info ml-badge-ok').addClass('ml-badge-warn').html('<i class="bx bx-globe"></i> SQL Remoto');
        }
    }

    function setSqlOriginUi(usaLocal) {
        $('#mlDbOrigemLocal').prop('checked', usaLocal);
        $('#mlDbOrigemRemoto').prop('checked', !usaLocal);
        $('.ml-sql-origin-card').removeClass('is-selected');
        $(usaLocal ? '#mlDbOrigemLocal' : '#mlDbOrigemRemoto').closest('.ml-sql-origin-card').addClass('is-selected');
        $('#mlDbCustomFields').toggle(!usaLocal);
        syncSqlModeBadge();
    }

    $(function () {
        // Move modais para body (Bootstrap 2 armadilha §2.6)
        $('#modalMultiLojaForm, #modalTransferirEstoqueLojas, #modalMlSyncPrecos, #modalMlExcluirLoja').appendTo(document.body);
        $('#modalMultiLojaForm, #modalTransferirEstoqueLojas, #modalMlSyncPrecos, #modalMlExcluirLoja').on('show shown hidden', function (e) {
            if (e.type === 'show' || e.type === 'shown') {
                $('body').addClass('ml-modal-open');
                $('html, body').css('overflow', 'hidden');
            } else if (!$('.ml-modal.in').length) {
                $('body').removeClass('ml-modal-open');
                $('html, body').css('overflow', '');
            }
        });

        renderStores(mlInitialLojas);
        renderTransfs(mlInitialTransfs);

        $(document).on('click', '#mlModalTabs .ml-modal-tab-btn', function () {
            ativarAbaModal($(this).attr('data-ml-tab'));
        });

        $(document).on('click', '.ml-color-swatch', function () {
            syncColorSwatches($(this).attr('data-color'));
        });
        $('#mlCor').on('input change', function () {
            syncColorSwatches($(this).val());
        });

        $('#mlEmitLogo').on('change', function () {
            var f = this.files && this.files[0];
            if (!f) {
                resetLogoPreview('');
                return;
            }
            $('#mlEmitLogoName').text(f.name);
            if (window.FileReader) {
                var reader = new FileReader();
                reader.onload = function (ev) {
                    $('#mlEmitLogoPreview').empty().append($('<img>', { src: ev.target.result, alt: 'Prévia' }));
                };
                reader.readAsDataURL(f);
            }
        });

        $(document).on('change', '#mlUsersList .ml-user-chk', updateUsersCount);

        $('input[name="ml_db_origem"]').on('change', function () {
            setSqlOriginUi($(this).val() === '1');
        });
        $('#mlDbSsl').on('change', syncSqlModeBadge);

        $('#mlEmitManterExistente').on('change', function () {
            aplicarEstadoTravaEmitente($(this).is(':checked'));
        });

        $('#btnMlToggleEditEmit').on('click', function () {
            var manter = $('#mlEmitManterExistente').is(':checked');
            $('#mlEmitManterExistente').prop('checked', !manter);
            aplicarEstadoTravaEmitente(!manter);
            if (manter) {
                $('#mlEmitNome').focus();
            }
        });

        $('#btnMlReloadEmitDb').on('click', function () {
            if (mlDetectedEmitente) {
                aplicarEmitenteDetectado(mlDetectedEmitente);
            }
        });

        var mlCopyTimer = null;
        $('#btnMlCopySqlInfo').on('click', function () {
            var $btn = $(this);
            var usaLocal = $('input[name="ml_db_origem"]:checked').val() === '1';
            var lines = [
                'Origem: ' + (usaLocal ? 'SQL Local' : 'SQL Remoto'),
                'Banco: ' + ($.trim($('#mlDbDatabase').val()) || '-')
            ];
            if (!usaLocal) {
                lines.push('Host: ' + ($.trim($('#mlDbHost').val()) || '-'));
                lines.push('Porta: ' + ($.trim($('#mlDbPort').val()) || '3306'));
                lines.push('Usuário: ' + ($.trim($('#mlDbUser').val()) || '-'));
                lines.push('SSL: ' + ($('#mlDbSsl').is(':checked') ? 'Sim' : 'Não'));
            }
            var text = lines.join('\n');
            var done = function () {
                $btn.addClass('is-copied').html('<i class="bx bx-check"></i> <span>Copiado!</span>');
                if (mlCopyTimer) clearTimeout(mlCopyTimer);
                mlCopyTimer = setTimeout(function () {
                    $btn.removeClass('is-copied').html('<i class="bx bx-copy"></i> <span>Copiar dados</span>');
                }, 1800);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done).catch(function () {
                    var ta = document.createElement('textarea');
                    ta.value = text;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    try { document.execCommand('copy'); } catch (e) {}
                    document.body.removeChild(ta);
                    done();
                });
            } else {
                var ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); } catch (e) {}
                document.body.removeChild(ta);
                done();
            }
        });

        $('#btnMlSalvarPoliticas').on('click', function () {
            var $btn = $(this).prop('disabled', true);
            var ativo = $('#mlCfgAtivo').is(':checked') ? 1 : 0;
            var sup = $('#mlCfgTrocaSup').is(':checked') ? 1 : 0;
            var verEst = $('#mlCfgVerEstoqueRede').is(':checked') ? 1 : 0;
            $.post('<?= site_url('multilojas/salvarConfigGeral') ?>', {
                multilojas_ativo: ativo,
                multilojas_troca_supervisores: sup,
                multilojas_ver_estoque_rede: verEst
            }, function (res) {
                if (res && res.result) {
                    $('#mlHeaderStateBadge')
                        .removeClass('ml-badge-ok ml-badge-neutral')
                        .addClass(ativo ? 'ml-badge-ok' : 'ml-badge-neutral')
                        .text(ativo ? 'Ativo' : 'Desativado');
                    if (typeof window.showMaposToast === 'function') {
                        window.showMaposToast(res.message || 'Políticas salvas!', 'success', 2000);
                    }
                    setTimeout(function () { window.location.href = '<?= site_url('mapos/configurar?tab=multilojas') ?>'; }, 650);
                } else if (typeof swal === 'function') {
                    swal('Aviso', (res && res.message) || 'Falha ao salvar políticas.', 'warning');
                }
            }, 'json').always(function () { $btn.prop('disabled', false); });
        });

        $('#btnMlAtualizarResumo').on('click', refreshResumo);

        $('#btnMlNovaLoja').on('click', function () {
            $('#formMultiLojaModal')[0].reset();
            $('#mlLojaId').val('0');
            $('#mlModalTitulo').html('<i class="bx bx-plus-circle"></i> Nova Loja ou Filial');
            $('#mlTabBtnSql, #mlCloneSection, #mlManutFieldWrap').show();
            populateCloneOriginStores();
            setSqlOriginUi(true);
            $('#mlDbSsl').prop('checked', false);
            syncSqlModeBadge();
            $('#mlDbPass').attr('type', 'password').val('');
            $('#btnMlTogglePass i').removeClass('bx-hide').addClass('bx-show');
            $('#mlFormError, #mlSqlFeedback').hide().text('');
            syncColorSwatches('#0ea5e9');
            resetLogoPreview('');
            limparEmitenteDetectado();
            renderUsersMatrix({});
            ativarAbaModal('unidade');
            $('#modalMultiLojaForm').modal('show');
        });

        $(document).on('click', '.btn-ml-edit', function () {
            var id = $(this).data('id');
            $('#mlFormError, #mlSqlFeedback').hide().text('');
            $.getJSON('<?= site_url('multilojas/obterLoja/') ?>' + id, function (res) {
                if (!res || !res.result || !res.loja) {
                    if (typeof swal === 'function') swal('Aviso', (res && res.message) || 'Não foi possível carregar a loja.', 'warning');
                    return;
                }
                var l = res.loja;
                var em = res.emitente || {};
                var isMat = parseInt(l.is_matriz, 10) === 1;
                $('#mlLojaId').val(l.id);
                $('#mlModalTitulo').html('<i class="bx bx-edit"></i> Editar Unidade · ' + esc(l.nome));
                $('#mlNome').val(l.nome || '');
                $('#mlSigla').val(l.sigla || '');
                syncColorSwatches(l.cor || '#2563eb');
                $('#mlSubdominio').val(l.subdominio || '');
                $('#mlManutencao').val(String(l.em_manutencao || 0));
                $('#mlManutFieldWrap').toggle(!isMat);
                $('#mlTabBtnSql').toggle(!isMat);
                $('#mlCloneSection').hide();

                if (!isMat) {
                    var usaP = parseInt(l.db_usa_credencial_padrao, 10) === 1;
                    setSqlOriginUi(usaP);
                    $('#mlDbDatabase').val(l.db_database || '');
                    $('#mlDbHost').val(l.db_hostname || '');
                    $('#mlDbPort').val(l.db_port || 3306);
                    $('#mlDbUser').val(l.db_username || '');
                    $('#mlDbPass').attr('type', 'password').val('');
                    $('#btnMlTogglePass i').removeClass('bx-hide').addClass('bx-show');
                    $('#mlDbSsl').prop('checked', parseInt(l.db_ssl, 10) === 1);
                    syncSqlModeBadge();
                }

                $('#mlEmitCnpj').val(em.cnpj || '');
                $('#mlEmitNome').val(em.nome || '');
                $('#mlEmitIe').val(em.ie || '');
                $('#mlEmitTelefone').val(em.telefone || '');
                $('#mlEmitEmail').val(em.email || '');
                $('#mlEmitCep').val(em.cep || '');
                $('#mlEmitRua').val(em.rua || '');
                $('#mlEmitNumero').val(em.numero || '');
                $('#mlEmitBairro').val(em.bairro || '');
                $('#mlEmitCidade').val(em.cidade || '');
                $('#mlEmitUf').val(em.uf || '');
                $('#mlEmitLogo').val('');
                resetLogoPreview(em.url_logo || '');
                limparEmitenteDetectado();

                renderUsersMatrix(res.acessos || {});
                ativarAbaModal('unidade');
                $('#modalMultiLojaForm').modal('show');
            });
        });

        $('#btnMlTogglePass').on('click', function () {
            var $inp = $('#mlDbPass');
            var show = $inp.attr('type') === 'password';
            $inp.attr('type', show ? 'text' : 'password');
            $(this).find('i').toggleClass('bx-show', !show).toggleClass('bx-hide', show);
        });

        $('#btnMlTestarSql').on('click', function () {
            var usaLocal = $('input[name="ml_db_origem"]:checked').val() === '1';
            var dbName = $.trim($('#mlDbDatabase').val() || '');
            var dbHost = $.trim($('#mlDbHost').val() || '');
            var dbUser = $.trim($('#mlDbUser').val() || '');
            $('#mlDbDatabase').val(dbName);
            if (!usaLocal) {
                $('#mlDbHost').val(dbHost);
                $('#mlDbUser').val(dbUser);
            }
            if (!dbName) {
                setFeedback($('#mlSqlFeedback'), false, 'Informe o nome do banco SQL antes de testar a conexão.');
                $('#mlDbDatabase').focus();
                return;
            }
            if (!usaLocal && !dbHost) {
                setFeedback($('#mlSqlFeedback'), false, 'Informe o servidor host do banco SQL remoto.');
                $('#mlDbHost').focus();
                return;
            }
            if (!usaLocal && !dbUser) {
                setFeedback($('#mlSqlFeedback'), false, 'Informe o usuário SQL do banco remoto.');
                $('#mlDbUser').focus();
                return;
            }

            var $btn = $(this).prop('disabled', true);
            $('#mlSqlFeedback').hide();
            $.ajax({
                type: 'POST',
                url: '<?= site_url('multilojas/testarConexao') ?>',
                dataType: 'json',
                timeout: 18000,
                data: {
                    loja_id: $('#mlLojaId').val(),
                    db_usa_padrao: usaLocal ? 1 : 0,
                    db_database: dbName,
                    db_hostname: dbHost,
                    db_port: $('#mlDbPort').val(),
                    db_username: dbUser,
                    db_password: $('#mlDbPass').val(),
                    db_ssl: $('#mlDbSsl').is(':checked') ? 1 : 0
                }
            }).done(function (res) {
                var ok = !!(res && (res.result || res.db_missing));
                var msg = (res && res.message) || 'Sem resposta.';
                if (res && res.existing_mapos && res.stats) {
                    msg += ' (' + res.stats.produtos + ' produtos, ' + res.stats.clientes + ' clientes, ' + res.stats.usuarios + ' usuários)';
                    $('#mlCloneProdutos, #mlCloneServicos, #mlCloneAgenda, #mlCloneClientes').prop('checked', false);
                }
                if (res && res.existing_emitente) {
                    aplicarEmitenteDetectado(res.existing_emitente);
                    msg += ' Emitente carregado na aba Emitente.';
                } else {
                    limparEmitenteDetectado();
                }
                setFeedback($('#mlSqlFeedback'), ok, msg, res && res.error_meta);
            }).fail(function (xhr, textStatus) {
                var msg = 'Erro de comunicação ao testar SQL.';
                var meta = '';
                var recovered = null;
                if (xhr && xhr.status === 200 && xhr.responseText) {
                    var rawTxt = String(xhr.responseText);
                    var firstBrace = rawTxt.indexOf('{');
                    var lastBrace = rawTxt.lastIndexOf('}');
                    if (firstBrace !== -1 && lastBrace > firstBrace) {
                        try {
                            var parsed = JSON.parse(rawTxt.slice(firstBrace, lastBrace + 1));
                            if (parsed && (typeof parsed.result !== 'undefined' || typeof parsed.message !== 'undefined')) {
                                recovered = parsed;
                            }
                        } catch (e) {}
                    }
                }
                if (recovered) {
                    var recOk = !!(recovered.result || recovered.db_missing);
                    var recMsg = recovered.message || 'Sem resposta.';
                    if (recovered.existing_mapos && recovered.stats) {
                        recMsg += ' (' + recovered.stats.produtos + ' produtos, ' + recovered.stats.clientes + ' clientes, ' + recovered.stats.usuarios + ' usuários)';
                        $('#mlCloneProdutos, #mlCloneServicos, #mlCloneAgenda, #mlCloneClientes').prop('checked', false);
                    }
                    if (recovered.existing_emitente) {
                        aplicarEmitenteDetectado(recovered.existing_emitente);
                        recMsg += ' Emitente carregado na aba Emitente.';
                    } else {
                        limparEmitenteDetectado();
                    }
                    setFeedback($('#mlSqlFeedback'), recOk, recMsg, recovered.error_meta || '');
                    return;
                }
                if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                    meta = xhr.responseJSON.error_meta || '';
                } else if (xhr && xhr.status === 403) {
                    msg = 'Sessão expirada. Recarregue a página e tente novamente.';
                    meta = 'HTTP 403';
                } else if (textStatus === 'timeout') {
                    msg = 'Tempo esgotado ao aguardar o servidor SQL.';
                    meta = 'Timeout';
                } else if (xhr && xhr.status === 200) {
                    var clean200 = String(xhr.responseText || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
                    if (!clean200) {
                        msg = 'O servidor retornou resposta vazia ao testar SQL.';
                        meta = 'HTTP 200 · Resposta vazia';
                    } else {
                        msg = 'Resposta inesperada do servidor ao testar SQL.';
                        meta = 'HTTP 200 · ' + clean200.slice(0, 90);
                    }
                } else {
                    meta = (xhr && xhr.status) ? ('HTTP ' + xhr.status) : (textStatus || 'Sem resposta');
                }
                setFeedback($('#mlSqlFeedback'), false, msg, meta);
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        $('#btnMlBuscarCnpj').on('click', function () {
            var cnpj = ($('#mlEmitCnpj').val() || '').replace(/[^a-zA-Z0-9]/g, '');
            if (cnpj.length !== 14) return;
            var $btn = $(this).prop('disabled', true);
            $.getJSON('https://brasilapi.com.br/api/cnpj/v1/' + encodeURIComponent(cnpj))
                .done(function (d) {
                    if (d && d.razao_social) {
                        $('#mlEmitNome').val(d.nome_fantasia || d.razao_social);
                        $('#mlEmitCep').val(d.cep || '');
                        $('#mlEmitRua').val(d.logradouro || '');
                        $('#mlEmitNumero').val(d.numero || '');
                        $('#mlEmitBairro').val(d.bairro || '');
                        $('#mlEmitCidade').val(d.municipio || '');
                        $('#mlEmitUf').val(d.uf || '');
                        if (d.ddd_telefone_1) $('#mlEmitTelefone').val(d.ddd_telefone_1);
                        if (d.email) $('#mlEmitEmail').val(d.email);
                    }
                })
                .always(function () { $btn.prop('disabled', false); });
        });

        $('#btnMlBuscarCep').on('click', function () {
            var cep = ($('#mlEmitCep').val() || '').replace(/\D/g, '');
            if (cep.length !== 8) return;
            var $btn = $(this).prop('disabled', true);
            $.getJSON('https://viacep.com.br/ws/' + cep + '/json/')
                .done(function (d) {
                    if (d && !d.erro) {
                        $('#mlEmitRua').val(d.logradouro || '');
                        $('#mlEmitBairro').val(d.bairro || '');
                        $('#mlEmitCidade').val(d.localidade || '');
                        $('#mlEmitUf').val(d.uf || '');
                    }
                })
                .always(function () { $btn.prop('disabled', false); });
        });

        $('#formMultiLojaModal').on('submit', function (e) {
            e.preventDefault();
            $('#mlFormError').hide();

            var nome = $.trim($('#mlNome').val());
            if (!nome) {
                ativarAbaModal('unidade');
                setFeedback($('#mlFormError'), false, 'Informe o nome de exibição da unidade.');
                $('#mlNome').focus();
                return;
            }
            var sqlVisivel = $('#mlTabBtnSql').is(':visible');
            if (sqlVisivel && !$.trim($('#mlDbDatabase').val())) {
                ativarAbaModal('sql');
                setFeedback($('#mlFormError'), false, 'Informe o nome do banco SQL exclusivo da unidade.');
                $('#mlDbDatabase').focus();
                return;
            }

            var $btn = $('#btnMlSalvarLoja').prop('disabled', true);
            var acessos = [];
            $('#mlUsersList .ml-user-row').each(function () {
                acessos.push({
                    email: $(this).attr('data-email'),
                    ativo: $(this).find('.ml-user-chk').is(':checked') ? 1 : 0,
                    permissao_id: parseInt($(this).find('.ml-user-perm').val(), 10) || 2
                });
            });

            var fd = new FormData(this);
            var usaLocal = $('input[name="ml_db_origem"]:checked').val() === '1';
            fd.set('db_usa_padrao', usaLocal ? '1' : '0');
            fd.set('db_ssl', (!usaLocal && $('#mlDbSsl').is(':checked')) ? '1' : '0');
            fd.set('manter_emitente_existente', ($('#mlEmitDetectedBanner').is(':visible') && $('#mlEmitManterExistente').is(':checked')) ? '1' : '0');
            fd.set('acessos_json', JSON.stringify(acessos));
            var csrfName = $('meta[name="csrf-token-name"]').attr('content');
            var csrfCookie = $('meta[name="csrf-cookie-name"]').attr('content');
            if (csrfName && csrfCookie && typeof getCookie === 'function') {
                fd.set(csrfName, getCookie(csrfCookie) || '');
            }

            fetch('<?= site_url('multilojas/salvarLoja') ?>', {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (res && res.result) {
                    $('#modalMultiLojaForm').modal('hide');
                    if (typeof window.showMaposToast === 'function') {
                        window.showMaposToast(res.message || 'Unidade salva!', 'success', 2400);
                    }
                    refreshResumo();
                } else {
                    setFeedback($('#mlFormError'), false, (res && res.message) || 'Erro ao salvar unidade.');
                }
            }).catch(function () {
                setFeedback($('#mlFormError'), false, 'Falha de comunicação ao salvar unidade.');
            }).finally(function () {
                $btn.prop('disabled', false);
            });
        });

        $(document).on('click', '.btn-ml-switch', function () {
            var lojaId = $(this).data('id');
            var $btn = $(this).prop('disabled', true);
            $.post('<?= site_url('multilojas/trocar') ?>', {
                loja_id: lojaId,
                redirect_to: 'mapos'
            }, function (res) {
                if (res && res.result && res.redirect) {
                    window.location.href = res.redirect;
                } else {
                    $btn.prop('disabled', false);
                    if (typeof swal === 'function') swal('Aviso', (res && res.message) || 'Não foi possível trocar de loja.', 'warning');
                }
            }, 'json').fail(function () {
                $btn.prop('disabled', false);
            });
        });

        $(document).on('click', '.btn-ml-delete', function () {
            var id = parseInt($(this).attr('data-id'), 10) || 0;
            var nome = $(this).attr('data-nome') || ('Unidade #' + id);
            var db = $(this).attr('data-db') || '-';
            var isLocal = String($(this).attr('data-local')) === '1';
            $('#mlDelLojaId').val(String(id));
            $('#mlDelLojaNome').text(nome);
            $('#mlDelLojaDb').text(db);
            $('#mlDelDropDb').prop('checked', false);
            $('#mlDelDropDbWrap').toggle(isLocal);
            $('#mlDelMidias').prop('checked', false);
            $('#mlDelSenhaAdmin').attr('type', 'password').val('');
            $('#btnMlToggleDelPass i').removeClass('bx-hide').addClass('bx-show');
            $('#mlDelFeedback').hide().text('');
            $('#btnMlConfirmarExcluir').prop('disabled', false);
            $('#modalMlExcluirLoja').modal('show');
            setTimeout(function () { $('#mlDelSenhaAdmin').focus(); }, 200);
        });

        $('#btnMlToggleDelPass').on('click', function () {
            var $inp = $('#mlDelSenhaAdmin');
            var show = $inp.attr('type') === 'password';
            $inp.attr('type', show ? 'text' : 'password');
            $(this).find('i').toggleClass('bx-show', !show).toggleClass('bx-hide', show);
        });

        $('#formMlExcluirLoja').on('submit', function (e) {
            e.preventDefault();
            $('#mlDelFeedback').hide();
            var senha = String($('#mlDelSenhaAdmin').val() || '');
            if (!senha) {
                setFeedback($('#mlDelFeedback'), false, 'Informe a senha do administrador para confirmar a exclusão.');
                $('#mlDelSenhaAdmin').focus();
                return;
            }
            var $btn = $('#btnMlConfirmarExcluir').prop('disabled', true);
            $.ajax({
                url: '<?= site_url('multilojas/excluirLoja') ?>',
                type: 'POST',
                dataType: 'json',
                data: {
                    loja_id: $('#mlDelLojaId').val(),
                    senha_admin: senha,
                    dropar_banco_local: $('#mlDelDropDb').is(':checked') ? '1' : '0',
                    apagar_midias: $('#mlDelMidias').is(':checked') ? '1' : '0'
                }
            }).done(function (res) {
                if (res && res.result) {
                    $('#modalMlExcluirLoja').modal('hide');
                    if (typeof window.showMaposToast === 'function') {
                        window.showMaposToast(res.message || 'Unidade excluída!', 'success', 3200);
                    }
                    if (res.redirect_matriz) {
                        setTimeout(function () { window.location.href = res.redirect_matriz; }, 500);
                    } else {
                        refreshResumo();
                    }
                } else {
                    setFeedback($('#mlDelFeedback'), false, (res && res.message) || 'Não foi possível excluir a unidade.');
                }
            }).fail(function (xhr) {
                var msg = 'Erro ao excluir unidade.';
                if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                setFeedback($('#mlDelFeedback'), false, msg);
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        $(document).on('click', '.btn-ml-manut', function () {
            var lojaId = $(this).data('id');
            var val = $(this).data('val');
            $.post('<?= site_url('multilojas/alternarStatusLoja') ?>', {
                loja_id: lojaId,
                campo: 'em_manutencao',
                valor: val
            }, function (res) {
                if (res && res.result) {
                    if (typeof window.showMaposToast === 'function') window.showMaposToast(res.message, 'success', 2000);
                    refreshResumo();
                }
            }, 'json');
        });

        var mlPreviewXhr = null;
        function limparPreviewDestino() {
            if (mlPreviewXhr && typeof mlPreviewXhr.abort === 'function') {
                mlPreviewXhr.abort();
                mlPreviewXhr = null;
            }
            $('#mlTrDestPreviewWrap').hide();
            $('#mlTrDestPreview').removeClass('is-existente is-criar is-reativar is-erro').html('');
        }
        function atualizarPreviewDestino() {
            var origId = parseInt($('#mlTrOrigem').val(), 10) || 0;
            var destId = parseInt($('#mlTrDestino').val(), 10) || 0;
            var prodId = parseInt($('#mlTrProduto').val(), 10) || 0;
            var varVis = $('#mlTrVarWrap').is(':visible');
            var varId = varVis ? (parseInt($('#mlTrVariacao').val(), 10) || 0) : 0;
            if (!origId || !destId || !prodId || origId === destId || (varVis && varId <= 0)) {
                limparPreviewDestino();
                return;
            }
            if (mlPreviewXhr && typeof mlPreviewXhr.abort === 'function') {
                mlPreviewXhr.abort();
            }
            $('#mlTrDestPreviewWrap').show();
            $('#mlTrDestPreview').removeClass('is-existente is-criar is-reativar is-erro').html('<i class="bx bx-loader-alt bx-spin"></i><span>Consultando destino...</span>');
            mlPreviewXhr = $.getJSON('<?= site_url('multilojas/preverDestinoTransferencia') ?>', {
                loja_origem_id: origId,
                loja_destino_id: destId,
                produto_origem_id: prodId,
                variacao_origem_id: varId
            }).done(function (res) {
                var st = (res && res.status) || 'erro';
                var icon = 'bx-info-circle';
                if (st === 'existente') icon = 'bx-check-circle';
                else if (st === 'criar') icon = 'bx-plus-circle';
                else if (st === 'reativar') icon = 'bx-refresh';
                else icon = 'bx-error-circle';
                $('#mlTrDestPreview').removeClass('is-existente is-criar is-reativar is-erro').addClass('is-' + st).html('<i class="bx ' + icon + '"></i><span>' + esc((res && res.message) || 'Prévia indisponível.') + '</span>');
            }).fail(function (xhr, status) {
                if (status === 'abort') return;
                var msg = 'Não foi possível consultar o destino.';
                try { msg = JSON.parse(xhr.responseText).message || msg; } catch (e) {}
                $('#mlTrDestPreview').removeClass('is-existente is-criar is-reativar is-erro').addClass('is-erro').html('<i class="bx bx-error-circle"></i><span>' + esc(msg) + '</span>');
            });
        }

        $(document).on('click', '#btnMlAbrirTransf', function () {
            if (!$('.ml-modal.in').length) {
                $('.modal-backdrop').remove();
                $('html, body').css('overflow', '');
            }
            $('#mlTransfFeedback').hide();
            limparPreviewDestino();
            populateTransfStores();
            $('#modalTransferirEstoqueLojas').modal('show');
            buscarProdutosOrigem();
        });
        $('#mlTrOrigem, #btnMlTrBuscar').on('change click', function (e) {
            if (e.type === 'change' || this.id === 'btnMlTrBuscar') {
                limparPreviewDestino();
                buscarProdutosOrigem();
            }
        });
        $('#mlTrDestino, #mlTrVariacao').on('change', atualizarPreviewDestino);
        $('#mlTrProduto').on('change', function () {
            var pid = parseInt($(this).val(), 10) || 0;
            var prod = mlProdutosCache.find(function (x) { return x.id === pid; });
            var $vWrap = $('#mlTrVarWrap');
            var $vSel = $('#mlTrVariacao').empty();
            if (prod && prod.tem_variacoes && prod.variacoes && prod.variacoes.length) {
                $vSel.append('<option value="">Selecione a variação</option>');
                prod.variacoes.forEach(function (v) {
                    $vSel.append('<option value="' + esc(v.id) + '">' + esc(v.nome) + ' · Saldo: ' + esc(v.estoque) + '</option>');
                });
                $vSel.prop('required', true);
                $vWrap.show();
                limparPreviewDestino();
            } else {
                $vSel.append('<option value="0">Padrão</option>');
                $vSel.prop('required', false);
                $vWrap.hide();
                atualizarPreviewDestino();
            }
        });

        $(document).on('click', '.btn-ml-estornar-transf', function () {
            var $btn = $(this);
            if ($btn.prop('disabled') || $btn.hasClass('is-disabled-action')) return;
            var trId = parseInt($btn.attr('data-id'), 10) || 0;
            var prod = $btn.attr('data-prod') || '';
            var qtd = $btn.attr('data-qtd') || '0';
            var orig = $btn.attr('data-orig') || 'Origem';
            var dest = $btn.attr('data-dest') || 'Destino';
            var executarEstorno = function () {
                $btn.prop('disabled', true);
                $.post('<?= site_url('multilojas/estornarTransferencia') ?>', { transferencia_id: trId }, function (res) {
                    if (res && res.result) {
                        if (typeof window.showMaposToast === 'function') window.showMaposToast(res.message, 'success', 3000);
                        refreshResumo();
                    } else {
                        var msg = (res && res.message) || 'Não foi possível estornar.';
                        if (typeof window.showMaposToast === 'function') window.showMaposToast(msg, 'error', 3500);
                        else alert(msg);
                    }
                }, 'json').fail(function (xhr) {
                    var msg = 'Erro ao estornar transferência.';
                    try { msg = JSON.parse(xhr.responseText).message || msg; } catch (e) {}
                    if (typeof window.showMaposToast === 'function') window.showMaposToast(msg, 'error', 3500);
                    else alert(msg);
                }).always(function () {
                    $btn.prop('disabled', false);
                });
            };
            var texto = 'Devolver ' + qtd + ' unidade(s) de "' + prod + '" de ' + dest + ' para ' + orig + '?';
            if (typeof window.Swal === 'function' && typeof window.Swal.fire === 'function') {
                window.Swal.fire({
                    icon: 'question',
                    title: 'Estornar transferência #' + trId + '?',
                    text: texto,
                    showCancelButton: true,
                    confirmButtonText: 'Sim, estornar',
                    cancelButtonText: 'Cancelar'
                }).then(function (r) { if (r && r.isConfirmed) executarEstorno(); });
            } else if (window.confirm('Estornar transferência #' + trId + '?\n' + texto)) {
                executarEstorno();
            }
        });
        $('#formMlTransfEstoque').on('submit', function (e) {
            e.preventDefault();
            $('#mlTransfFeedback').hide();
            if ($('#mlTrVarWrap').is(':visible') && (parseInt($('#mlTrVariacao').val(), 10) || 0) <= 0) {
                setFeedback($('#mlTransfFeedback'), false, 'Este produto possui variações. Selecione qual variação deseja transferir.');
                $('#mlTrVariacao').focus();
                return;
            }
            var $btn = $('#btnMlConfirmarTransf').prop('disabled', true);
            $.post('<?= site_url('multilojas/transferirEstoque') ?>', $(this).serialize(), function (res) {
                if (res && res.result) {
                    if (typeof window.showMaposToast === 'function') window.showMaposToast(res.message, 'success', 2800);
                    $('#modalTransferirEstoqueLojas').modal('hide');
                    refreshResumo();
                } else {
                    setFeedback($('#mlTransfFeedback'), false, (res && res.message) || 'Falha na transferência.');
                }
            }, 'json').fail(function (xhr) {
                var msg = 'Erro ao transferir estoque.';
                try { msg = JSON.parse(xhr.responseText).message || msg; } catch (e) {}
                setFeedback($('#mlTransfFeedback'), false, msg);
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        var mlLastRelatorio = null;
        var mlRepMode = 'realizado';

        function renderRelatorioConsolidado(rel, mode) {
            if (!rel) return;
            mode = mode === 'pendentes' ? 'pendentes' : 'realizado';
            var tot = rel.totais || {};
            var lojas = rel.lojas || [];

            if (mode === 'pendentes') {
                var spNum = parseFloat(tot.saldo_pendente) || 0;
                var spCls = spNum < 0 ? 'is-danger' : 'is-success';
                var qtdPend = lojas.filter(function (l) {
                    return (parseFloat(l.receitas_pendentes) || 0) > 0 || (parseFloat(l.despesas_pendentes) || 0) > 0;
                }).length;
                $('#mlRepKpis').html(
                    '<div class="ml-kpi-box"><span class="ml-kpi-lbl">A receber</span><span class="ml-kpi-val is-success">' + fmtMoney(tot.receitas_pendentes) + '</span></div>' +
                    '<div class="ml-kpi-box"><span class="ml-kpi-lbl">A pagar</span><span class="ml-kpi-val is-danger">' + fmtMoney(tot.despesas_pendentes) + '</span></div>' +
                    '<div class="ml-kpi-box"><span class="ml-kpi-lbl">Saldo pendente</span><span class="ml-kpi-val ' + spCls + '">' + fmtMoney(tot.saldo_pendente) + '</span></div>' +
                    '<div class="ml-kpi-box"><span class="ml-kpi-lbl">Unidades com pendência</span><span class="ml-kpi-val">' + esc(qtdPend) + '</span></div>'
                );
                if (!lojas.length) {
                    $('#mlRepWrap').html('<div class="ml-empty-box">Nenhuma unidade ativa para o período.</div>');
                    return;
                }
                var tblP = '<div class="ml-transf-desktop"><table class="table table-bordered table-condensed">' +
                    '<thead><tr><th>Unidade</th><th>A receber</th><th>A pagar</th><th>Saldo pendente</th></tr></thead><tbody>';
                var cardsP = '<div class="ml-transf-mobile">';
                lojas.forEach(function (l) {
                    var cor = /^#[0-9a-fA-F]{6}$/.test(String(l.cor || '')) ? String(l.cor) : '#2563eb';
                    var sCls = (parseFloat(l.saldo_pendente) || 0) < 0 ? 'color:#dc2626;' : 'color:#15803d;';
                    tblP += '<tr><td><span class="ml-store-sigla" style="background:' + cor + ';margin-right:6px;">' + esc(l.sigla) + '</span><b>' + esc(l.nome) + '</b></td>' +
                        '<td style="color:#15803d;font-weight:700;">' + fmtMoney(l.receitas_pendentes) + '</td>' +
                        '<td style="color:#dc2626;font-weight:700;">' + fmtMoney(l.despesas_pendentes) + '</td>' +
                        '<td style="font-weight:700;' + sCls + '">' + fmtMoney(l.saldo_pendente) + '</td></tr>';
                    cardsP += '<div class="ml-transf-card">' +
                        '<strong><span class="ml-store-sigla" style="background:' + cor + ';margin-right:6px;">' + esc(l.sigla) + '</span>' + esc(l.nome) + '</strong>' +
                        '<span>A receber: <b style="color:#15803d;">' + fmtMoney(l.receitas_pendentes) + '</b> · A pagar: <b style="color:#dc2626;">' + fmtMoney(l.despesas_pendentes) + '</b></span>' +
                        '<span style="font-weight:700;' + sCls + '">Saldo pendente: ' + fmtMoney(l.saldo_pendente) + '</span>' +
                        '</div>';
                });
                tblP += '</tbody></table></div>';
                cardsP += '</div>';
                $('#mlRepWrap').html(tblP + cardsP);
                return;
            }

            var saldoCls = parseFloat(tot.saldo) < 0 ? 'is-danger' : 'is-success';
            $('#mlRepKpis').html(
                '<div class="ml-kpi-box"><span class="ml-kpi-lbl">Faturamento da rede</span><span class="ml-kpi-val">' + fmtMoney(tot.faturamento_bruto) + '</span></div>' +
                '<div class="ml-kpi-box"><span class="ml-kpi-lbl">Receitas</span><span class="ml-kpi-val is-success">' + fmtMoney(tot.receitas) + '</span></div>' +
                '<div class="ml-kpi-box"><span class="ml-kpi-lbl">Despesas</span><span class="ml-kpi-val is-danger">' + fmtMoney(tot.despesas) + '</span></div>' +
                '<div class="ml-kpi-box"><span class="ml-kpi-lbl">Saldo líquido</span><span class="ml-kpi-val ' + saldoCls + '">' + fmtMoney(tot.saldo) + '</span></div>'
            );
            if (!lojas.length) {
                $('#mlRepWrap').html('<div class="ml-empty-box">Nenhuma unidade ativa para o período.</div>');
                return;
            }
            var tbl = '<div class="ml-transf-desktop"><table class="table table-bordered table-condensed">' +
                '<thead><tr><th>Unidade</th><th>Vendas</th><th>O.S.</th><th>Faturamento</th><th>Participação</th><th>Saldo</th></tr></thead><tbody>';
            var cards = '<div class="ml-transf-mobile">';
            lojas.forEach(function (l) {
                var cor = /^#[0-9a-fA-F]{6}$/.test(String(l.cor || '')) ? String(l.cor) : '#2563eb';
                var sCls = parseFloat(l.saldo) < 0 ? 'color:#dc2626;' : 'color:#15803d;';
                var pct = parseFloat(l.participacao_pct) || 0;
                var barHtml = '<div style="min-width:110px;"><span style="font-size:11.5px;font-weight:700;">' + pct.toFixed(1) + '%</span><div class="ml-rep-bar-track"><div class="ml-rep-bar-fill" style="width:' + Math.min(100, pct) + '%;background:' + cor + ';"></div></div></div>';
                tbl += '<tr><td><span class="ml-store-sigla" style="background:' + cor + ';margin-right:6px;">' + esc(l.sigla) + '</span><b>' + esc(l.nome) + '</b></td>' +
                    '<td>' + esc(l.vendas_qtd) + ' · ' + fmtMoney(l.vendas_total) + '</td>' +
                    '<td>' + esc(l.os_qtd) + ' · ' + fmtMoney(l.os_total) + '</td>' +
                    '<td><b>' + fmtMoney(l.faturamento_bruto) + '</b></td>' +
                    '<td>' + barHtml + '</td>' +
                    '<td style="font-weight:700;' + sCls + '">' + fmtMoney(l.saldo) + '</td></tr>';
                cards += '<div class="ml-transf-card">' +
                    '<strong><span class="ml-store-sigla" style="background:' + cor + ';margin-right:6px;">' + esc(l.sigla) + '</span>' + esc(l.nome) + '</strong>' +
                    '<span>Faturamento: <b>' + fmtMoney(l.faturamento_bruto) + '</b> · ' + pct.toFixed(1) + '%</span>' +
                    '<div class="ml-rep-bar-track"><div class="ml-rep-bar-fill" style="width:' + Math.min(100, pct) + '%;background:' + cor + ';"></div></div>' +
                    '<span>Vendas: ' + esc(l.vendas_qtd) + ' (' + fmtMoney(l.vendas_total) + ') · O.S.: ' + esc(l.os_qtd) + ' (' + fmtMoney(l.os_total) + ')</span>' +
                    '<span style="font-weight:700;' + sCls + '">Saldo: ' + fmtMoney(l.saldo) + '</span>' +
                    '</div>';
            });
            tbl += '</tbody></table></div>';
            cards += '</div>';
            $('#mlRepWrap').html(tbl + cards);
        }

        function carregarRelatorioConsolidado() {
            var $btn = $('#btnMlFiltrarRelatorio').prop('disabled', true);
            var ini = $('#mlRepInicio').val() || '';
            var fim = $('#mlRepFim').val() || '';
            $('#mlRepWrap').html('<div class="ml-empty-box">Carregando indicadores consolidados...</div>');
            $.getJSON('<?= site_url('multilojas/relatorioConsolidado') ?>', { inicio: ini, fim: fim }, function (res) {
                if (!res || !res.result || !res.relatorio) {
                    $('#mlRepWrap').html('<div class="ml-empty-box">Não foi possível carregar o relatório consolidado.</div>');
                    return;
                }
                mlLastRelatorio = res.relatorio;
                renderRelatorioConsolidado(mlLastRelatorio, mlRepMode);
            }).always(function () {
                $btn.prop('disabled', false);
            });
        }

        $(document).on('click', '#mlRepModeTabs .ml-rep-pill', function () {
            var mode = $(this).attr('data-rep-mode') === 'pendentes' ? 'pendentes' : 'realizado';
            mlRepMode = mode;
            $('#mlRepModeTabs .ml-rep-pill').each(function () {
                var act = $(this).attr('data-rep-mode') === mode;
                $(this).toggleClass('is-active', act).attr('aria-selected', act ? 'true' : 'false');
            });
            if (mlLastRelatorio) {
                renderRelatorioConsolidado(mlLastRelatorio, mlRepMode);
            }
        });

        $('#btnMlFiltrarRelatorio').on('click', carregarRelatorioConsolidado);
        carregarRelatorioConsolidado();

        $(document).on('click', '#btnMlAbrirSyncPrecos', function () {
            if (!$('.ml-modal.in').length) {
                $('.modal-backdrop').remove();
                $('html, body').css('overflow', '');
            }
            $('#mlSyncFeedback').hide();
            var $sel = $('#mlSyncDestino').empty();
            var filiais = mlInitialLojas.filter(function (l) { return parseInt(l.is_matriz, 10) !== 1; });
            if (!filiais.length) {
                $sel.append('<option value="">Cadastre ao menos uma filial</option>');
            } else {
                filiais.forEach(function (l) {
                    $sel.append('<option value="' + esc(l.id) + '">' + esc(l.nome) + ' (' + esc(l.sigla) + ')</option>');
                });
            }
            $('#modalMlSyncPrecos').modal('show');
        });

        $('#formMlSyncPrecos').on('submit', function (e) {
            e.preventDefault();
            var dest = parseInt($('#mlSyncDestino').val(), 10) || 0;
            if (!dest) {
                setFeedback($('#mlSyncFeedback'), false, 'Selecione uma filial de destino válida.');
                return;
            }
            var $btn = $('#btnMlConfirmarSync').prop('disabled', true);
            $('#mlSyncFeedback').hide();
            $.post('<?= site_url('multilojas/sincronizarPrecos') ?>', $(this).serialize(), function (res) {
                setFeedback($('#mlSyncFeedback'), !!(res && res.result), (res && res.message) || 'Erro na sincronização.');
                if (res && res.result && typeof window.showMaposToast === 'function') {
                    window.showMaposToast('Preços sincronizados!', 'success', 2200);
                }
            }, 'json').fail(function (xhr) {
                var msg = 'Erro ao sincronizar preços.';
                try { msg = JSON.parse(xhr.responseText).message || msg; } catch (e) {}
                setFeedback($('#mlSyncFeedback'), false, msg);
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });
    });
})();
</script>
