<style>
    /* Painel e Modal de Atualização Offline (OTA ZIP) */
    .ota-panel {
        padding: 18px 20px 22px;
        color: inherit;
        box-sizing: border-box;
    }
    .ota-meta-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 16px;
        padding: 10px 14px;
        border-radius: 8px;
        background: rgba(148, 163, 184, 0.10);
        border: 1px solid rgba(148, 163, 184, 0.28);
        margin-bottom: 16px;
        font-size: 13px;
    }
    .ota-meta-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .ota-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        border: 1px solid rgba(148, 163, 184, 0.35);
        background: rgba(148, 163, 184, 0.15);
    }
    .ota-badge-ok {
        border-color: rgba(16, 185, 129, 0.45);
        background: rgba(16, 185, 129, 0.16);
    }
    .ota-badge-err {
        border-color: rgba(239, 68, 68, 0.45);
        background: rgba(239, 68, 68, 0.16);
    }
    .ota-result {
        padding: 14px 16px;
        border-radius: 8px;
        margin-bottom: 16px;
        border: 1px solid rgba(16, 185, 129, 0.42);
        background: rgba(16, 185, 129, 0.10);
    }
    .ota-result.is-error {
        border-color: rgba(239, 68, 68, 0.45);
        background: rgba(239, 68, 68, 0.10);
    }
    .ota-result-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 700;
        font-size: 14px;
        margin-bottom: 6px;
    }
    .ota-result-stats {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 8px;
        font-size: 12.5px;
    }
    .ota-result details {
        margin-top: 10px;
        font-size: 12.5px;
    }
    .ota-result details summary {
        cursor: pointer;
        font-weight: 600;
        outline: none;
    }
    .ota-sample-list {
        margin: 6px 0 4px 16px;
        padding: 0;
        font-family: monospace;
        font-size: 12px;
        line-height: 1.5;
        word-break: break-all;
    }
    .ota-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }
    .ota-card {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 18px 20px;
        border-radius: 12px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        color: #0f172a;
        box-sizing: border-box;
    }
    html.mapos-theme-dark .ota-card,
    body.dark .ota-card {
        background: #1c1d26;
        border-color: #3a3d52;
        color: #f1f5f9;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.28);
    }
    body.darkviolet .ota-card,
    body.darkviolet .gh-card {
        background: #291a57;
        border-color: #4f3a96;
    }
    body.darkorange .ota-card,
    body.darkorange .gh-card {
        background: #142027;
        border-color: #314957;
    }
    .ota-card-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 15px;
        font-weight: 700;
        margin: 0 0 6px 0;
        color: inherit;
    }
    .ota-card-desc {
        font-size: 13px;
        line-height: 1.45;
        color: #475569;
        margin: 0 0 16px 0;
    }
    html.mapos-theme-dark .ota-card-desc,
    body.dark .ota-card-desc {
        color: #a1a9bd;
    }
    .ota-card-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }
    .gh-clean-meta-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px 16px;
        padding: 10px 12px;
        margin-bottom: 14px;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 12px;
        color: #475569;
    }
    html.mapos-theme-dark .gh-clean-meta-row,
    body.dark .gh-clean-meta-row {
        background: #252735;
        border-color: #3a3d52;
        color: #cbd5e1;
    }
    .gh-clean-meta-items {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 14px;
    }
    .gh-clean-check-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 36px;
        padding: 0 14px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .gh-clean-check-btn:hover:not(:disabled) {
        border-color: #0284c7;
        background: #f8fafc;
    }
    html.mapos-theme-dark .gh-clean-check-btn,
    body.dark .gh-clean-check-btn {
        background: #252735;
        border-color: #3a3d52;
        color: #f1f5f9;
    }
    html.mapos-theme-dark .gh-clean-check-btn:hover:not(:disabled),
    body.dark .gh-clean-check-btn:hover:not(:disabled) {
        border-color: #38bdf8;
        background: #2e3042;
    }
    #btnAbrirModalGithub:disabled {
        display: none !important;
    }
    .gh-brand-icon {
        width: 34px;
        height: 34px;
        min-width: 34px;
        border-radius: 10px;
        background: #0f172a;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
        line-height: 1;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.16);
    }
    html.mapos-theme-dark .gh-brand-icon,
    body.dark .gh-brand-icon {
        background: #2e3042;
        border: 1px solid #475569;
        color: #f8fafc;
        box-shadow: none;
    }
    .gh-info-box {
        min-height: 44px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 10px 14px;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 13px;
        line-height: 1.45;
        color: #334155;
        margin-bottom: 14px;
        box-sizing: border-box;
    }
    html.mapos-theme-dark .gh-info-box,
    body.dark .gh-info-box {
        background: #252735;
        border-color: #3a3d52;
        color: #e2e8f0;
    }
    .gh-info-box.is-err {
        border-color: #fca5a5;
        background: #fef2f2;
        color: #991b1b;
    }
    html.mapos-theme-dark .gh-info-box.is-err,
    body.dark .gh-info-box.is-err {
        border-color: rgba(239, 68, 68, 0.45);
        background: rgba(127, 29, 29, 0.25);
        color: #fca5a5;
    }
    .ota-panel .button,
    .ota-modal .button {
        justify-content: flex-start;
        width: auto;
        margin: 0 !important;
    }
    .ota-code-inline {
        font-family: monospace;
        font-size: 12px;
        padding: 1px 5px;
        border-radius: 4px;
        background: rgba(148, 163, 184, 0.18);
        border: 1px solid rgba(148, 163, 184, 0.26);
    }
    /* Modal OTA responsiva e compatível com todos os temas */
    .ota-modal {
        box-sizing: border-box;
        position: fixed !important;
        top: 8% !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        width: 580px !important;
        max-width: calc(100vw - 32px) !important;
        margin: 0 !important;
        transform: translateX(-50%) !important;
        overflow: hidden;
        border-radius: 8px;
        box-shadow: 0 18px 44px rgba(0, 0, 0, 0.35);
    }
    .ota-modal .modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 11px 16px;
        text-align: left;
        text-align-last: left;
    }
    .ota-modal .modal-header h5 {
        display: flex;
        align-items: center;
        gap: 8px;
        order: 1;
        margin: 0;
        font-size: 15px !important;
        line-height: 1.3;
    }
    .ota-modal .modal-header .close {
        order: 2;
        float: none;
        margin: 0;
        padding: 2px 6px;
        color: #ffffff;
        opacity: 0.92;
        text-shadow: none;
        font-size: 22px;
        line-height: 1;
    }
    .ota-modal .modal-header .close:hover {
        opacity: 1;
        color: #ffffff;
    }
    .ota-modal .modal-body {
        max-height: calc(100vh - 180px);
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
        padding: 16px 18px;
        box-sizing: border-box;
    }
    .ota-modal .modal-footer {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        align-items: center;
        gap: 8px;
        padding: 12px 16px;
    }
    .ota-section-label {
        display: block;
        font-size: 13px;
        font-weight: 700;
        margin: 0 0 8px 0;
    }
    .ota-file-box {
        padding: 12px 14px;
        border-radius: 8px;
        border: 1px dashed rgba(59, 130, 246, 0.55);
        background: rgba(59, 130, 246, 0.06);
        margin-bottom: 14px;
        box-sizing: border-box;
    }
    .ota-file-input {
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        font-size: 13px;
        line-height: 1.4;
    }
    .ota-file-info {
        margin-top: 8px;
        font-size: 12.5px;
        line-height: 1.4;
        word-break: break-word;
    }
    .ota-file-error {
        margin-top: 8px;
        padding: 8px 10px;
        border-radius: 6px;
        border: 1px solid rgba(239, 68, 68, 0.45);
        background: rgba(239, 68, 68, 0.14);
        font-size: 12.5px;
        display: none;
    }
    .ota-check-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .ota-check-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 9px 11px;
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, 0.28);
        background: rgba(148, 163, 184, 0.08);
        margin: 0;
        cursor: pointer;
        box-sizing: border-box;
    }
    .ota-check-item input[type="checkbox"] {
        margin: 3px 0 0 0 !important;
        flex-shrink: 0;
        width: 16px;
        height: 16px;
        cursor: pointer;
    }
    .ota-check-text {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
        flex: 1 1 auto;
    }
    .ota-check-title {
        font-size: 13px;
        font-weight: 700;
        line-height: 1.3;
    }
    .ota-check-sub {
        font-size: 12px;
        opacity: 0.84;
        line-height: 1.35;
        word-break: break-word;
    }
    .ota-warn-box {
        display: none;
        margin-top: 12px;
        padding: 9px 12px;
        border-radius: 8px;
        border: 1px solid rgba(245, 158, 11, 0.55);
        background: rgba(245, 158, 11, 0.14);
        font-size: 12.5px;
        line-height: 1.4;
    }
    .ota-badge-warn {
        border-color: rgba(245, 158, 11, 0.55);
        background: rgba(245, 158, 11, 0.18);
    }
    .ota-preview-box {
        margin-top: 8px;
        padding: 8px 10px;
        border-radius: 6px;
        border: 1px solid rgba(14, 165, 233, 0.35);
        background: rgba(14, 165, 233, 0.08);
        font-size: 12px;
        line-height: 1.45;
        display: none;
    }
    .ota-preview-warn {
        margin-top: 6px;
        padding: 6px 8px;
        border-radius: 5px;
        border: 1px solid rgba(245, 158, 11, 0.45);
        background: rgba(245, 158, 11, 0.12);
        font-size: 11.5px;
        line-height: 1.35;
    }
    .ota-progress-box {
        display: none;
        margin-top: 12px;
        padding: 12px 14px;
        border-radius: 8px;
        border: 1px solid rgba(59, 130, 246, 0.42);
        background: rgba(59, 130, 246, 0.08);
        box-sizing: border-box;
    }
    .ota-progress-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 12.5px;
        font-weight: 700;
        margin-bottom: 6px;
    }
    .ota-progress-track {
        width: 100%;
        height: 12px;
        border-radius: 999px;
        background: rgba(148, 163, 184, 0.28);
        overflow: hidden;
    }
    .ota-progress-fill {
        width: 0%;
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #0284c7, #10b981);
        transition: width 0.25s ease;
    }
    .ota-progress-sub {
        margin-top: 6px;
        font-size: 11.5px;
        opacity: 0.85;
        line-height: 1.35;
    }
    html.ota-modal-open,
    body.ota-modal-open {
        height: auto !important;
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }
    /* Indicador vermelho na aba Atualizações e seção GitHub Updater */
    .cfg-tab-upd-dot {
        display: none;
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: #ef4444;
        margin-left: 3px;
        flex: 0 0 auto;
    }
    .cfg-tab-upd-dot.is-visible {
        display: inline-block;
    }
    .ota-version-egg {
        cursor: pointer;
        user-select: none;
        transition: transform 0.12s ease, border-color 0.15s ease;
    }
    .ota-version-egg:active {
        transform: scale(0.95);
    }
    .ota-badge-beta {
        border-color: rgba(217, 119, 6, 0.5) !important;
        background: rgba(245, 158, 11, 0.18) !important;
        color: #92400e;
    }
    .ota-badge-canary {
        border-color: rgba(147, 51, 234, 0.48) !important;
        background: rgba(168, 85, 247, 0.16) !important;
        color: #6b21a8;
    }
    html.mapos-theme-dark .ota-badge-beta,
    body.dark .ota-badge-beta {
        color: #fcd34d;
    }
    html.mapos-theme-dark .ota-badge-canary,
    body.dark .ota-badge-canary {
        color: #e9d5ff;
    }
    .ota-meta-spacer {
        margin-left: auto;
    }
    .ota-meta-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 30px;
        padding: 0 11px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        line-height: 1;
        white-space: nowrap;
        box-sizing: border-box;
    }
    .ota-meta-btn:hover {
        border-color: #2563eb;
        color: #1d4ed8;
    }
    .ota-meta-btn:disabled {
        opacity: 0.6;
        cursor: wait;
    }
    html.mapos-theme-dark .ota-meta-btn,
    body.dark .ota-meta-btn {
        background: #1e293b;
        border-color: #475569;
        color: #f1f5f9;
    }
    .gh-card {
        margin-bottom: 16px;
        padding: 18px 20px;
        border-radius: 12px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
        color: #0f172a;
        box-sizing: border-box;
    }
    .gh-card.has-update {
        border-color: #60a5fa;
        border-left: 4px solid #2563eb;
    }
    html.mapos-theme-dark .gh-card,
    body.dark .gh-card {
        background: #1e2433;
        border-color: #334155;
        color: #f1f5f9;
        box-shadow: 0 8px 22px rgba(0, 0, 0, 0.3);
    }
    html.mapos-theme-dark .gh-card.has-update,
    body.dark .gh-card.has-update {
        border-color: #0284c7;
        border-left-color: #38bdf8;
    }
    .gh-card-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }
    .gh-card-title-group {
        min-width: 0;
        flex: 1 1 260px;
    }
    .gh-card-title {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin: 0 0 4px 0;
        font-size: 16px;
        font-weight: 800;
        color: inherit;
    }
    .gh-card-sub {
        font-size: 12.5px;
        color: #475569;
        line-height: 1.4;
        word-break: break-word;
    }
    html.mapos-theme-dark .gh-card-sub,
    body.dark .gh-card-sub {
        color: #cbd5e1;
    }
    .gh-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #cbd5e1;
    }
    .gh-status-pill.is-update {
        background: #dbeafe;
        color: #1d4ed8;
        border-color: #93c5fd;
    }
    .gh-status-pill.is-ok {
        background: #dcfce7;
        color: #166534;
        border-color: #86efac;
    }
    .gh-status-pill.is-err {
        background: #fee2e2;
        color: #991b1b;
        border-color: #fca5a5;
    }
    html.mapos-theme-dark .gh-status-pill,
    body.dark .gh-status-pill {
        background: #0f172a;
        color: #cbd5e1;
        border-color: #475569;
    }
    html.mapos-theme-dark .gh-status-pill.is-update,
    body.dark .gh-status-pill.is-update {
        background: rgba(56, 189, 248, 0.2);
        color: #7dd3fc;
        border-color: rgba(56, 189, 248, 0.45);
    }
    html.mapos-theme-dark .gh-status-pill.is-ok,
    body.dark .gh-status-pill.is-ok {
        background: rgba(34, 197, 94, 0.2);
        color: #86efac;
        border-color: rgba(34, 197, 94, 0.42);
    }
    html.mapos-theme-dark .gh-status-pill.is-err,
    body.dark .gh-status-pill.is-err {
        background: rgba(239, 68, 68, 0.2);
        color: #fca5a5;
        border-color: rgba(239, 68, 68, 0.45);
    }
    .gh-info-box {
        margin: 10px 0 14px 0;
        padding: 12px 14px;
        border-radius: 9px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 13px;
        line-height: 1.48;
        color: #1e293b;
        word-break: break-word;
    }
    .gh-info-box.is-err {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }
    html.mapos-theme-dark .gh-info-box,
    body.dark .gh-info-box {
        background: #141925;
        border-color: #334155;
        color: #e2e8f0;
    }
    html.mapos-theme-dark .gh-info-box.is-err,
    body.dark .gh-info-box.is-err {
        background: rgba(127, 29, 29, 0.35);
        border-color: rgba(248, 113, 113, 0.45);
        color: #fecaca;
    }
    .gh-notes-pre {
        margin: 8px 0 0 0;
        padding: 10px 12px;
        border-radius: 8px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        font-family: inherit;
        font-size: 12.5px;
        line-height: 1.5;
        white-space: pre-wrap;
        word-break: break-word;
        max-height: 190px;
        overflow-y: auto;
        color: #1e293b;
    }
    html.mapos-theme-dark .gh-notes-pre,
    body.dark .gh-notes-pre {
        background: #0f172a;
        border-color: #334155;
        color: #e2e8f0;
    }
    .gh-actions-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }
    .gh-actions-row .button.btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        height: 36px !important;
        margin: 0 !important;
        padding: 0 !important;
        min-width: 0 !important;
    }
    .gh-actions-row .button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100% !important;
    }
    .gh-actions-row .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        height: 100% !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .gh-release-link {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 12.5px;
        font-weight: 700;
        color: #2563eb !important;
        text-decoration: none;
        margin-left: auto;
    }
    .gh-release-link:hover {
        text-decoration: underline;
    }
    html.mapos-theme-dark .gh-release-link,
    body.dark .gh-release-link {
        color: #7dd3fc !important;
    }
    .gh-drawer {
        display: none;
        margin-top: 16px;
        padding-top: 16px;
        border-top: 1px solid #e2e8f0;
    }
    .gh-drawer.is-open {
        display: block;
    }
    html.mapos-theme-dark .gh-drawer,
    body.dark .gh-drawer {
        border-top-color: #334155;
    }
    .gh-form-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 12px;
        align-items: start;
    }
    .gh-field {
        display: flex;
        flex-direction: column;
        gap: 5px;
        min-width: 0;
    }
    .gh-field.is-full {
        grid-column: 1 / -1;
    }
    .gh-field label {
        margin: 0 !important;
        font-size: 12.5px;
        font-weight: 700;
        color: inherit;
        position: static !important;
        top: auto !important;
    }
    .gh-field input[type="text"],
    .gh-field input[type="password"] {
        width: 100% !important;
        height: 36px !important;
        margin: 0 !important;
        padding: 0 10px !important;
        border-radius: 8px !important;
        border: 1px solid #cbd5e1 !important;
        background: #ffffff !important;
        color: #0f172a !important;
        box-sizing: border-box !important;
        box-shadow: none !important;
        font-size: 13px !important;
    }
    html.mapos-theme-dark .gh-field input[type="text"],
    html.mapos-theme-dark .gh-field input[type="password"],
    body.dark .gh-field input[type="text"],
    body.dark .gh-field input[type="password"] {
        background: #0f172a !important;
        border-color: #475569 !important;
        color: #f8fafc !important;
    }
    .gh-switch-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 12px;
        border-radius: 9px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        margin-bottom: 12px;
    }
    html.mapos-theme-dark .gh-switch-row,
    body.dark .gh-switch-row {
        background: #141925;
        border-color: #334155;
    }
    .gh-switch-row label {
        margin: 0 !important;
        position: static !important;
        top: auto !important;
        cursor: pointer;
        font-size: 13px;
        font-weight: 700;
        color: inherit;
    }
    .gh-token-meta {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        font-size: 12px;
        color: #475569;
    }
    html.mapos-theme-dark .gh-token-meta,
    body.dark .gh-token-meta {
        color: #94a3b8;
    }
    .gh-channels-box {
        display: none;
        margin: 14px 0;
        padding: 14px;
        border-radius: 10px;
        border: 1px dashed #9333ea;
        background: #faf5ff;
    }
    .gh-channels-box.is-unlocked {
        display: block;
    }
    html.mapos-theme-dark .gh-channels-box,
    body.dark .gh-channels-box {
        background: rgba(88, 28, 135, 0.22);
        border-color: #a855f7;
    }
    .gh-channels-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }
    .gh-channels-title {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 800;
        color: #6b21a8;
    }
    html.mapos-theme-dark .gh-channels-title,
    body.dark .gh-channels-title {
        color: #e9d5ff;
    }
    .gh-channels-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }
    .gh-channel-card {
        display: flex;
        flex-direction: column;
        gap: 4px;
        padding: 11px 12px;
        border-radius: 9px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        cursor: pointer;
        margin: 0 !important;
        position: static !important;
        top: auto !important;
        box-sizing: border-box;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .gh-channel-card input[type="radio"] {
        display: none;
    }
    .gh-channel-card.is-selected {
        border-color: #2563eb;
        background: #eff6ff;
    }
    .gh-channel-card.is-beta.is-selected {
        border-color: #d97706;
        background: #fffbeb;
    }
    .gh-channel-card.is-canary.is-selected {
        border-color: #9333ea;
        background: #f3e8ff;
    }
    html.mapos-theme-dark .gh-channel-card,
    body.dark .gh-channel-card {
        background: #0f172a;
        border-color: #334155;
        color: #f1f5f9;
    }
    html.mapos-theme-dark .gh-channel-card.is-selected,
    body.dark .gh-channel-card.is-selected {
        border-color: #38bdf8;
        background: rgba(2, 132, 199, 0.2);
    }
    html.mapos-theme-dark .gh-channel-card.is-beta.is-selected,
    body.dark .gh-channel-card.is-beta.is-selected {
        border-color: #fbbf24;
        background: rgba(217, 119, 6, 0.2);
    }
    html.mapos-theme-dark .gh-channel-card.is-canary.is-selected,
    body.dark .gh-channel-card.is-canary.is-selected {
        border-color: #c084fc;
        background: rgba(147, 51, 234, 0.24);
    }
    .gh-channel-name {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 800;
    }
    .gh-channel-desc {
        font-size: 11.5px;
        opacity: 0.85;
        line-height: 1.35;
    }
    .gh-lock-btn {
        border: 1px solid #d8b4fe;
        background: #ffffff;
        color: #6b21a8;
        border-radius: 7px;
        padding: 4px 9px;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
    }
    html.mapos-theme-dark .gh-lock-btn,
    body.dark .gh-lock-btn {
        background: #1e1b4b;
        border-color: #7e22ce;
        color: #e9d5ff;
    }
    .gh-modal-summary {
        padding: 12px 14px;
        border-radius: 9px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #0f172a;
        margin-bottom: 14px;
        font-size: 13px;
        line-height: 1.45;
    }
    html.mapos-theme-dark .gh-modal-summary,
    body.dark .gh-modal-summary {
        background: #1e293b;
        border-color: #334155;
        color: #f1f5f9;
    }
    .gh-fallback-box {
        display: none;
        margin-top: 12px;
        padding: 11px 13px;
        border-radius: 8px;
        border: 1px solid #f59e0b;
        background: #fffbeb;
        color: #78350f;
        font-size: 12.5px;
        line-height: 1.45;
    }
    html.mapos-theme-dark .gh-fallback-box,
    body.dark .gh-fallback-box {
        background: rgba(120, 53, 15, 0.35);
        border-color: #fbbf24;
        color: #fef3c7;
    }
    .gh-backups-details {
        margin-top: 12px;
        padding: 10px 12px;
        border-radius: 9px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 12.5px;
        color: #1e293b;
    }
    html.mapos-theme-dark .gh-backups-details,
    body.dark .gh-backups-details {
        background: #141925;
        border-color: #334155;
        color: #e2e8f0;
    }
    .gh-backups-details summary {
        cursor: pointer;
        font-weight: 700;
        outline: none;
    }
    .gh-backups-list {
        list-style: none;
        margin: 8px 0 0 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .gh-backups-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        padding: 7px 9px;
        border-radius: 7px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
    }
    html.mapos-theme-dark .gh-backups-item,
    body.dark .gh-backups-item {
        background: #0f172a;
        border-color: #334155;
    }
    .gh-backups-name {
        font-family: monospace;
        font-size: 11.5px;
        word-break: break-all;
    }
    .gh-backups-meta {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 11.5px;
        opacity: 0.9;
    }
    .gh-hist-modal {
        width: 680px !important;
    }
    .gh-hist-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 12px;
        padding-bottom: 10px;
        border-bottom: 1px solid #e2e8f0;
    }
    html.mapos-theme-dark .gh-hist-toolbar,
    body.dark .gh-hist-toolbar {
        border-bottom-color: #334155;
    }
    .gh-hist-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .gh-hist-item {
        padding: 12px 14px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        color: #0f172a;
        box-sizing: border-box;
    }
    .gh-hist-item.is-current {
        border-color: #16a34a;
        border-left: 4px solid #16a34a;
    }
    .gh-hist-item.is-newer {
        border-color: #2563eb;
        border-left: 4px solid #2563eb;
    }
    html.mapos-theme-dark .gh-hist-item,
    body.dark .gh-hist-item {
        background: #141925;
        border-color: #334155;
        color: #f1f5f9;
    }
    html.mapos-theme-dark .gh-hist-item.is-current,
    body.dark .gh-hist-item.is-current {
        border-color: #4ade80;
        border-left-color: #4ade80;
    }
    html.mapos-theme-dark .gh-hist-item.is-newer,
    body.dark .gh-hist-item.is-newer {
        border-color: #38bdf8;
        border-left-color: #38bdf8;
    }
    .gh-hist-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }
    .gh-hist-title {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 14px;
        font-weight: 800;
    }
    .gh-hist-date {
        font-size: 12px;
        opacity: 0.78;
    }
    .gh-hist-links {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 8px;
        font-size: 12px;
        font-weight: 700;
    }
    .gh-hist-links a {
        color: #2563eb !important;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .gh-hist-links a:hover {
        text-decoration: underline;
    }
    html.mapos-theme-dark .gh-hist-links a,
    body.dark .gh-hist-links a {
        color: #7dd3fc !important;
    }
    .gh-hist-empty {
        padding: 18px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        text-align: center;
        font-size: 13px;
        color: #475569;
    }
    html.mapos-theme-dark .gh-hist-empty,
    body.dark .gh-hist-empty {
        background: #141925;
        border-color: #334155;
        color: #cbd5e1;
    }
    .gh-hist-empty.is-err {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }
    html.mapos-theme-dark .gh-hist-empty.is-err,
    body.dark .gh-hist-empty.is-err {
        background: rgba(127, 29, 29, 0.35);
        border-color: rgba(248, 113, 113, 0.45);
        color: #fecaca;
    }
    .gh-summary-link {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 6px;
        font-size: 12px;
        font-weight: 700;
        color: #2563eb !important;
        background: none;
        border: none;
        padding: 0;
        cursor: pointer;
    }
    .gh-summary-link:hover {
        text-decoration: underline;
    }
    html.mapos-theme-dark .gh-summary-link,
    body.dark .gh-summary-link {
        color: #7dd3fc !important;
    }
    @media (max-width: 960px) {
        .gh-form-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .gh-channels-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media (max-width: 680px) {
        .gh-card {
            padding: 14px;
        }
        .gh-form-grid,
        .gh-channels-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .gh-actions-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            width: 100%;
        }
        .gh-actions-row .button.btn {
            width: 100% !important;
        }
        .gh-release-link {
            grid-column: 1 / -1;
            margin-left: 0;
            justify-content: center;
        }
        .ota-meta-spacer {
            margin-left: 0;
        }
    }
    @media (max-width: 480px) {
        .gh-actions-row {
            grid-template-columns: minmax(0, 1fr);
        }
        .ota-card-actions {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            width: 100%;
        }
        .ota-card-actions .button.btn {
            width: 100% !important;
        }
    }
    .ota-modal .modal-body {
        max-height: calc(100dvh - 180px);
        overscroll-behavior: contain;
    }
    @media (max-width: 767px) {
        .ota-panel {
            padding: 12px 12px 68px;
        }
        .ota-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }
        .ota-card {
            padding: 14px;
        }
        .ota-modal {
            position: fixed !important;
            left: 10px !important;
            right: 10px !important;
            top: 12px !important;
            bottom: auto !important;
            width: auto !important;
            max-width: none !important;
            margin: 0 !important;
            transform: none !important;
        }
        .ota-modal .modal-body {
            max-height: calc(100vh - 155px);
            padding: 12px 14px;
        }
        .ota-modal .modal-footer {
            padding: 10px 12px;
        }
    }
    @media (max-width: 480px) {
        .ota-modal .modal-footer {
            justify-content: center;
        }
    }

    /* Abas em pílulas arrastáveis e aba Site e Roteamento */
    .cfg-pills-nav {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        gap: 6px !important;
        padding: 10px 12px !important;
        margin: 0 !important;
        border-bottom: 1px solid rgba(148, 163, 184, 0.25) !important;
        overflow-x: auto !important;
        overflow-y: hidden !important;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        -ms-overflow-style: none;
        cursor: grab;
        user-select: none;
        touch-action: pan-x;
        background: transparent !important;
    }
    .cfg-pills-nav::-webkit-scrollbar { display: none; }
    .cfg-pills-nav > li {
        float: none !important;
        flex: 0 0 auto !important;
        margin: 0 !important;
    }
    .cfg-pills-nav > li > a {
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        white-space: nowrap !important;
        height: 32px !important;
        line-height: 32px !important;
        padding: 0 13px !important;
        border-radius: 999px !important;
        border: 1px solid #cbd5e1 !important;
        background: #f1f5f9 !important;
        color: #334155 !important;
        font-size: 12.5px !important;
        font-weight: 700 !important;
        margin: 0 !important;
        transition: all .15s ease;
    }
    .cfg-pills-nav > li > a > i {
        font-size: 15px;
        line-height: 1;
        flex-shrink: 0;
    }
    .cfg-pills-nav > li:not(.active) > a:hover,
    .cfg-pills-nav > li:not(.active) > a:focus {
        background: #e2e8f0 !important;
        border-color: #94a3b8 !important;
        color: #0f172a !important;
    }
    .cfg-pills-nav > li.active > a,
    .cfg-pills-nav > li.active > a:hover,
    .cfg-pills-nav > li.active > a:focus {
        background: #0f766e !important;
        border-color: #0f766e !important;
        color: #ffffff !important;
    }

    .cfg-site-wrap,
    .cfg-site-wrap *,
    .cfg-site-wrap *::before,
    .cfg-site-wrap *::after {
        box-sizing: border-box;
    }
    .cfg-site-wrap {
        padding: 16px 18px 20px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        max-width: 100%;
    }
    .cfg-site-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding: 12px 14px;
        border-radius: 10px;
        border: 1px solid rgba(148, 163, 184, 0.28);
        background: rgba(148, 163, 184, 0.08);
    }
    .cfg-site-url-block {
        min-width: 0;
        flex: 1 1 260px;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .cfg-site-url-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        font-size: 13px;
        word-break: break-all;
    }
    .cfg-mode-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .cfg-mode-card {
        display: flex !important;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 14px;
        border: 2px solid rgba(148, 163, 184, 0.35);
        border-radius: 10px;
        background: rgba(148, 163, 184, 0.06);
        cursor: pointer;
        margin: 0 !important;
    }
    .cfg-mode-card.is-selected {
        border-color: #0f766e;
        background: rgba(15, 118, 110, 0.10);
    }
    .cfg-inline-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }
    .cfg-check-pill {
        display: inline-flex !important;
        align-items: center;
        gap: 8px;
        padding: 7px 12px;
        border-radius: 9px;
        border: 1px solid rgba(148, 163, 184, 0.32);
        background: rgba(148, 163, 184, 0.08);
        margin: 0 !important;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }
    .cfg-check-pill input[type="checkbox"] {
        margin: 0 !important;
        width: 17px;
        height: 17px;
        accent-color: #0f766e;
    }
    .cfg-actions-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }
    .cfg-site-wrap .button.btn {
        height: 36px !important;
        min-height: 36px !important;
        margin: 0 !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        max-width: none !important;
        white-space: nowrap;
        overflow: hidden;
    }
    .cfg-site-wrap .button.btn .button__icon { flex: 0 0 auto !important; height: 100%; padding: 0 10px; }
    .cfg-site-wrap .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        height: 100%;
        padding: 0 12px;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .cfg-details {
        border: 1px solid rgba(148, 163, 184, 0.30);
        border-radius: 10px;
        background: rgba(148, 163, 184, 0.06);
        overflow: hidden;
    }
    .cfg-details > summary {
        list-style: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 10px 14px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        user-select: none;
        outline: none;
    }
    .cfg-details > summary::-webkit-details-marker { display: none; }
    .cfg-details > summary::after {
        content: "\25BE";
        font-size: 14px;
        opacity: 0.75;
        transition: transform .15s ease;
    }
    .cfg-details[open] > summary::after {
        transform: rotate(180deg);
    }
    .cfg-details-body {
        padding: 12px 14px 14px;
        border-top: 1px solid rgba(148, 163, 184, 0.22);
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .cfg-fields-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }
    .cfg-field {
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .cfg-field label {
        font-size: 12px;
        font-weight: 700;
        margin: 0 !important;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .cfg-field input[type="text"] {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        height: 36px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
        border-radius: 7px !important;
    }
    .cfg-route-map-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .cfg-route-box {
        border: 1px solid rgba(148, 163, 184, 0.28);
        border-radius: 8px;
        padding: 10px 12px;
        font-size: 12px;
        line-height: 1.5;
        min-width: 0;
    }
    .cfg-route-box ul { margin: 5px 0 0; padding-left: 16px; }
    .cfg-route-box code {
        white-space: normal !important;
        word-break: break-all !important;
        overflow-wrap: anywhere !important;
    }
    .cfg-diag-caps {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    /* Ícone discreto ? e popup de ajuda */
    .cfg-help-tip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 17px;
        height: 17px;
        border-radius: 50%;
        border: 1px solid rgba(148, 163, 184, 0.65);
        background: rgba(148, 163, 184, 0.16);
        color: inherit;
        font-size: 11px;
        font-weight: 800;
        line-height: 1;
        padding: 0;
        cursor: pointer;
        flex-shrink: 0;
        vertical-align: middle;
    }
    .cfg-help-tip:hover {
        border-color: #0f766e;
        background: #0f766e;
        color: #ffffff;
    }
    #cfgHelpPopover {
        position: fixed;
        z-index: 100090;
        display: none;
        width: min(300px, calc(100vw - 24px));
        padding: 10px 12px;
        border-radius: 10px;
        background: #0f172a;
        color: #f8fafc;
        border: 1px solid #334155;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.42);
        font-size: 12.5px;
        line-height: 1.45;
    }
    @media (max-width: 767px) {
        html, body {
            overflow-x: clip !important;
        }
        .cfg-site-wrap { padding: 12px 12px 16px; }
        .cfg-mode-grid,
        .cfg-fields-3,
        .cfg-route-map-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .cfg-actions-row,
        .cfg-actions-row .button.btn {
            width: 100% !important;
        }
    }
    <?php if (in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true)) : ?>
    .cfg-pills-nav > li:not(.active) > a {
        background: #141925 !important;
        border-color: #334155 !important;
        color: #e2e8f0 !important;
    }
    .cfg-pills-nav > li:not(.active) > a:hover,
    .cfg-pills-nav > li:not(.active) > a:focus {
        background: #1e293b !important;
        border-color: #475569 !important;
        color: #f8fafc !important;
    }
    .cfg-site-wrap,
    .cfg-site-wrap label,
    .cfg-site-wrap strong,
    .cfg-site-wrap span,
    .cfg-details > summary,
    .cfg-route-box {
        color: #f1f5f9 !important;
    }
    .cfg-site-summary,
    .cfg-details,
    .cfg-route-box,
    .cfg-mode-card:not(.is-selected),
    .cfg-check-pill {
        background: #141925 !important;
        border-color: #334155 !important;
    }
    .cfg-site-wrap .ota-badge {
        background: #273043 !important;
        border-color: #475569 !important;
        color: #e2e8f0 !important;
    }
    .cfg-site-wrap .ota-badge.ota-badge-ok {
        background: rgba(16, 185, 129, 0.22) !important;
        border-color: rgba(16, 185, 129, 0.45) !important;
        color: #34d399 !important;
    }
    .cfg-site-wrap code {
        background: rgba(15, 23, 42, 0.82) !important;
        color: #5eead4 !important;
        border: 1px solid #334155 !important;
    }
    .cfg-site-wrap input[type="text"] {
        background: #0f172a !important;
        border-color: #3b4761 !important;
        color: #f1f5f9 !important;
    }
    <?php endif; ?>
    /* Manutenção Financeira sutil — Despesas Órfãs */
    .cfg-maint-wrap {
        margin: 18px 16px 12px;
        box-sizing: border-box;
    }
    .cfg-maint-details {
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #f8fafc;
        overflow: hidden;
        box-sizing: border-box;
    }
    .cfg-maint-details > summary {
        list-style: none;
        cursor: pointer;
        padding: 11px 14px;
        font-size: 13px;
        font-weight: 700;
        color: #334155;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        user-select: none;
    }
    .cfg-maint-details > summary::-webkit-details-marker {
        display: none;
    }
    .cfg-maint-summary-left {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
    }
    .cfg-maint-summary-badge {
        font-size: 11px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 999px;
        background: #e2e8f0;
        color: #475569;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .cfg-maint-body {
        padding: 12px 14px 14px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        gap: 12px;
        box-sizing: border-box;
    }
    .cfg-maint-head-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }
    .cfg-maint-desc {
        margin: 0;
        font-size: 12.5px;
        line-height: 1.45;
        color: #475569;
        flex: 1 1 240px;
        min-width: 0;
    }
    .cfg-maint-wrap .button.btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        height: 36px !important;
        min-height: 36px !important;
        padding: 0 !important;
        margin: 0 !important;
        max-width: none !important;
        box-sizing: border-box !important;
    }
    .cfg-maint-wrap .button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100% !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .cfg-maint-wrap .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        height: 100% !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 12px !important;
        white-space: nowrap !important;
    }
    .cfg-maint-status-box {
        padding: 10px 12px;
        border-radius: 8px;
        border: 1px solid #bae6fd;
        background: #f0f9ff;
        color: #0c4a6e;
        font-size: 12.5px;
        font-weight: 600;
        display: none;
    }
    .cfg-maint-status-box.is-ok {
        border-color: #bbf7d0;
        background: #f0fdf4;
        color: #166534;
    }
    .cfg-maint-status-box.is-warn {
        border-color: #fde68a;
        background: #fffbeb;
        color: #92400e;
    }
    .cfg-maint-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
    }
    .cfg-maint-links {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .cfg-maint-link-btn {
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #334155;
        font-size: 11.5px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
        cursor: pointer;
    }
    .cfg-maint-desktop-table {
        width: 100%;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        overflow: hidden;
        background: #fff;
    }
    .cfg-maint-desktop-table table {
        margin: 0;
        width: 100%;
    }
    .cfg-maint-mobile-cards {
        display: none;
        flex-direction: column;
        gap: 8px;
    }
    .cfg-maint-card {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        padding: 10px 12px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .cfg-maint-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .cfg-maint-card-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 6px 12px;
        font-size: 12px;
        color: #475569;
    }
    .cfg-maint-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
    }
    .cfg-maint-pill.is-pend { background: #fef3c7; color: #92400e; }
    .cfg-maint-pill.is-pago { background: #dcfce7; color: #166534; }
    @media (max-width: 680px) {
        .cfg-maint-wrap { margin: 14px 10px 10px; }
        .cfg-maint-desktop-table { display: none; }
        .cfg-maint-mobile-cards { display: flex; }
        .cfg-maint-head-row .button.btn,
        .cfg-maint-toolbar .button.btn {
            width: 100% !important;
        }
    }
    <?php if (in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true)) : ?>
    .cfg-maint-details {
        background: #141925 !important;
        border-color: #334155 !important;
    }
    .cfg-maint-details > summary {
        color: #f1f5f9 !important;
    }
    .cfg-maint-summary-badge {
        background: #273043 !important;
        color: #cbd5e1 !important;
    }
    .cfg-maint-body {
        border-top-color: #334155 !important;
    }
    .cfg-maint-desc,
    .cfg-maint-card-meta {
        color: #cbd5e1 !important;
    }
    .cfg-maint-status-box {
        background: rgba(14, 165, 233, 0.14) !important;
        border-color: rgba(56, 189, 248, 0.4) !important;
        color: #bae6fd !important;
    }
    .cfg-maint-status-box.is-ok {
        background: rgba(16, 185, 129, 0.14) !important;
        border-color: rgba(16, 185, 129, 0.4) !important;
        color: #6ee7b7 !important;
    }
    .cfg-maint-status-box.is-warn {
        background: rgba(245, 158, 11, 0.14) !important;
        border-color: rgba(245, 158, 11, 0.45) !important;
        color: #fde68a !important;
    }
    .cfg-maint-link-btn,
    .cfg-maint-desktop-table,
    .cfg-maint-card {
        background: #0f172a !important;
        border-color: #334155 !important;
        color: #e2e8f0 !important;
    }
    .cfg-maint-desktop-table th,
    .cfg-maint-desktop-table td {
        background: #0f172a !important;
        border-color: #334155 !important;
        color: #e2e8f0 !important;
    }
    <?php endif; ?>
    /* Aba Comissões */
    .cfg-com-wrap {
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 14px;
        box-sizing: border-box;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        overflow-x: hidden;
    }
    .cfg-com-wrap,
    .cfg-com-wrap * {
        box-sizing: border-box;
    }
    .cfg-com-card {
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        min-width: 0;
    }
    .cfg-com-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 8px;
    }
    .cfg-com-card-title {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 14px;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
    }
    .cfg-com-card-title i {
        color: #0284c7;
        font-size: 18px;
    }
    .cfg-com-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .cfg-com-toggle-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 12px;
        border: 1px solid #dbe4ee;
        border-radius: 9px;
        background: #f8fafc;
        cursor: pointer;
        margin: 0;
        min-height: 48px;
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    .cfg-com-toggle-card:hover {
        border-color: #38bdf8;
    }
    .cfg-com-toggle-left {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
        flex: 1 1 auto;
    }
    .cfg-com-toggle-left input[type="checkbox"] {
        margin: 0 !important;
        width: 17px;
        height: 17px;
        flex: 0 0 auto;
        cursor: pointer;
    }
    .cfg-com-toggle-label {
        font-size: 13px;
        font-weight: 600;
        color: #1e293b;
        line-height: 1.3;
    }
    .cfg-com-users-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .cfg-com-user-row {
        display: flex;
        flex-direction: column;
        gap: 6px;
        padding: 10px 12px;
        border: 1px solid #dbe4ee;
        border-radius: 9px;
        background: #f8fafc;
        min-width: 0;
    }
    .cfg-com-user-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        min-width: 0;
    }
    .cfg-com-user-name {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .cfg-com-user-email {
        font-size: 11.5px;
        color: #64748b;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .cfg-com-user-row select {
        width: 100% !important;
        height: 36px !important;
        margin: 0 !important;
        padding: 0 10px !important;
        border-radius: 8px !important;
        border: 1px solid #cbd5e1 !important;
        background: #ffffff !important;
        color: #1e293b !important;
    }
    .cfg-com-user-inativo {
        font-size: 10.5px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 999px;
        background: #fee2e2;
        color: #991b1b;
        flex: 0 0 auto;
    }
    .cfg-com-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .cfg-com-actions .button.btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        height: 36px !important;
        min-height: 36px !important;
        padding: 0 12px 0 0 !important;
        border-radius: 8px !important;
    }
    .cfg-com-actions .button__icon {
        flex: 0 0 auto !important;
    }
    .cfg-com-actions .button__text2 {
        flex: 1 1 auto !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    @media (max-width: 720px) {
        .cfg-com-wrap {
            padding: 12px 10px;
        }
        .cfg-com-grid,
        .cfg-com-users-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .cfg-com-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            width: 100%;
        }
        .cfg-com-actions .button.btn.is-primary-full {
            grid-column: 1 / -1;
            width: 100% !important;
        }
        .cfg-com-actions .button.btn {
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
        }
        .cfg-com-actions .button__text2 {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
    }
    /* Aba Labs */
    .cfg-labs-note {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 9px;
        border: 1px solid #bae6fd;
        background: #f0f9ff;
        color: #0c4a6e;
        font-size: 12.5px;
        line-height: 1.4;
    }
    .cfg-labs-note i {
        font-size: 19px;
        color: #0284c7;
        flex: 0 0 auto;
    }
    .cfg-labs-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 14px;
        border: 1px solid #dbe4ee;
        border-radius: 10px;
        background: #f8fafc;
    }
    .cfg-labs-item-main {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        min-width: 0;
        flex: 1 1 auto;
    }
    .cfg-labs-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: rgba(2, 132, 199, 0.12);
        color: #0284c7;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex: 0 0 38px;
    }
    .cfg-labs-title-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;
        margin-bottom: 3px;
    }
    .cfg-labs-title {
        font-size: 13.5px;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
    }
    .cfg-labs-badge {
        display: inline-flex;
        align-items: center;
        height: 19px;
        padding: 0 7px;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.35px;
        text-transform: uppercase;
        background: rgba(2, 132, 199, 0.14);
        color: #0284c7;
        line-height: 1;
    }
    .cfg-labs-desc {
        margin: 0;
        font-size: 12.5px;
        line-height: 1.4;
        color: #475569;
    }
    .cfg-labs-switch {
        position: relative;
        display: inline-flex;
        align-items: center;
        width: 44px;
        height: 24px;
        flex: 0 0 44px;
        cursor: pointer;
        margin: 0;
    }
    .cfg-labs-switch input {
        opacity: 0;
        width: 0;
        height: 0;
        position: absolute;
    }
    .cfg-labs-switch-track {
        position: absolute;
        inset: 0;
        border-radius: 999px;
        background: #cbd5e1;
        transition: background-color 0.18s ease;
    }
    .cfg-labs-switch-track::before {
        content: "";
        position: absolute;
        width: 18px;
        height: 18px;
        left: 3px;
        top: 3px;
        border-radius: 50%;
        background: #ffffff;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.28);
        transition: transform 0.18s ease;
    }
    .cfg-labs-switch input:checked + .cfg-labs-switch-track {
        background: #0284c7;
    }
    .cfg-labs-switch input:checked + .cfg-labs-switch-track::before {
        transform: translateX(20px);
    }
    html.mapos-theme-dark .cfg-labs-note,
    body.dark .cfg-labs-note {
        background: rgba(14, 165, 233, 0.14) !important;
        border-color: rgba(56, 189, 248, 0.35) !important;
        color: #e0f2fe !important;
    }
    html.mapos-theme-dark .cfg-labs-note i,
    body.dark .cfg-labs-note i {
        color: #38bdf8 !important;
    }
    html.mapos-theme-dark .cfg-labs-item,
    body.dark .cfg-labs-item {
        background: #0f172a !important;
        border-color: #334155 !important;
    }
    html.mapos-theme-dark .cfg-labs-title,
    body.dark .cfg-labs-title {
        color: #f1f5f9 !important;
    }
    html.mapos-theme-dark .cfg-labs-desc,
    body.dark .cfg-labs-desc {
        color: #cbd5e1 !important;
    }
    html.mapos-theme-dark .cfg-labs-icon,
    body.dark .cfg-labs-icon,
    html.mapos-theme-dark .cfg-labs-badge,
    body.dark .cfg-labs-badge {
        background: rgba(56, 189, 248, 0.2) !important;
        color: #38bdf8 !important;
    }
    html.mapos-theme-dark .cfg-labs-switch-track,
    body.dark .cfg-labs-switch-track {
        background: #475569 !important;
    }
    html.mapos-theme-dark .cfg-labs-switch input:checked + .cfg-labs-switch-track,
    body.dark .cfg-labs-switch input:checked + .cfg-labs-switch-track {
        background: #0284c7 !important;
    }
    @media (max-width: 520px) {
        .cfg-labs-item {
            padding: 12px;
            gap: 10px;
        }
    }
    <?php if (in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true)) : ?>
    .cfg-com-card {
        background: #141925 !important;
        border-color: #334155 !important;
    }
    .cfg-com-card-head {
        border-bottom-color: #334155 !important;
    }
    .cfg-com-card-title,
    .cfg-com-toggle-label,
    .cfg-com-user-name {
        color: #f1f5f9 !important;
    }
    .cfg-com-toggle-card,
    .cfg-com-user-row {
        background: #0f172a !important;
        border-color: #334155 !important;
    }
    .cfg-com-user-email {
        color: #94a3b8 !important;
    }
    .cfg-com-user-row select {
        background: #1e2433 !important;
        border-color: #475569 !important;
        color: #f1f5f9 !important;
    }
    <?php endif; ?>

    /* Aba Financeiro & Taxas da Maquininha - ERP Moderno */
    <?php $isDarkFinCfg = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true); ?>
    .cfg-fin-wrap {
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 16px;
        max-width: 1040px;
        width: 100%;
        box-sizing: border-box;
    }
    .cfg-fin-wrap,
    .cfg-fin-wrap * {
        box-sizing: border-box;
    }
    .cfg-fin-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #ffffff;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .cfg-fin-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding: 14px 18px;
        border-bottom: 1px solid #eef2f6;
        background: #f8fafc;
    }
    .cfg-fin-head-left {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
    }
    .cfg-fin-icon-box {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
        flex: 0 0 36px;
        background: rgba(2, 132, 199, 0.11);
        color: #0284c7;
    }
    .cfg-fin-icon-box.is-card {
        background: rgba(79, 70, 229, 0.11);
        color: #4f46e5;
    }
    .cfg-fin-icon-box.is-plug {
        background: rgba(13, 148, 136, 0.11);
        color: #0d9488;
    }
    .cfg-fin-title {
        margin: 0;
        font-size: 14.5px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.25;
    }
    .cfg-fin-sub {
        margin: 2px 0 0;
        font-size: 12px;
        color: #64748b;
        line-height: 1.3;
    }
    .cfg-fin-card-body {
        padding: 16px 18px;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .cfg-fin-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }
    .cfg-fin-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .cfg-fin-field {
        display: flex;
        flex-direction: column;
        gap: 5px;
        min-width: 0;
    }
    .cfg-fin-field label {
        margin: 0 !important;
        float: none !important;
        width: auto !important;
        padding: 0 !important;
        text-align: left !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        color: #334155;
    }
    .cfg-fin-field select,
    .cfg-fin-field input[type="text"],
    .cfg-fin-field input[type="number"] {
        width: 100% !important;
        max-width: none !important;
        height: 36px !important;
        margin: 0 !important;
        padding: 0 10px !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 9px !important;
        background: #f8fafc !important;
        color: #0f172a !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        box-shadow: none !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
    }
    .cfg-fin-field select {
        appearance: none !important;
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        padding: 0 30px 0 10px !important;
        line-height: normal !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 9px center !important;
        background-size: 14px 14px !important;
    }
    html.mapos-theme-dark .cfg-fin-field select,
    body.dark .cfg-fin-field select<?= $isDarkFinCfg ? ', .cfg-fin-field select' : '' ?> {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23cbd5e1' stroke-width='2.3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
    }
    .cfg-fin-field select::picker-icon {
        display: none !important;
    }
    .cfg-fin-field select:focus,
    .cfg-fin-field input[type="text"]:focus {
        border-color: #0284c7 !important;
        background: #ffffff !important;
        box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.12) !important;
        outline: none !important;
    }
    .cfg-fin-pix-row {
        max-width: 460px;
    }
    .cfg-fin-input-icon {
        position: relative;
        display: flex;
        align-items: center;
    }
    .cfg-fin-input-icon > i {
        position: absolute;
        left: 11px;
        font-size: 17px;
        color: #0d9488;
        pointer-events: none;
    }
    .cfg-fin-field .cfg-fin-input-icon input[type="text"] {
        padding-left: 38px !important;
    }
    .cfg-fin-hint {
        font-size: 11.5px;
        color: #64748b;
        margin: 0;
    }
    .cfg-fin-hint a {
        color: #0284c7;
        font-weight: 600;
    }

    /* Card Taxas da Maquininha */
    .cfg-maq-status-group {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        flex-wrap: nowrap !important;
        gap: 10px !important;
        flex: 0 0 auto;
        min-height: 26px;
        position: relative;
        z-index: 1;
    }
    .cfg-maq-status-group .cfg-labs-switch {
        position: relative !important;
        display: inline-flex !important;
        align-items: center !important;
        float: none !important;
        clear: none !important;
        margin: 0 !important;
        padding: 0 !important;
        flex: 0 0 44px !important;
        width: 44px !important;
        min-width: 44px !important;
        max-width: 44px !important;
        height: 24px !important;
        top: auto !important;
        left: auto !important;
        right: auto !important;
        bottom: auto !important;
    }
    @media (max-width: 560px) {
        .cfg-maq-status-group {
            width: 100% !important;
            justify-content: space-between !important;
            padding-top: 8px;
            border-top: 1px dashed #e2e8f0;
        }
    }
    .cfg-maq-state-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        background: rgba(22, 163, 74, 0.12);
        color: #15803d;
    }
    .cfg-maq-card.is-off .cfg-maq-state-pill {
        background: #e2e8f0;
        color: #475569;
    }
    .cfg-maq-card.is-off .cfg-maq-body {
        opacity: 0.52;
        transition: opacity 0.18s ease;
    }
    .cfg-maq-section-label {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin: 0 0 8px;
    }
    .cfg-maq-vista-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        max-width: 520px;
    }
    .cfg-maq-vista-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 11px 13px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #f8fafc;
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    .cfg-maq-vista-card:focus-within {
        border-color: #0284c7;
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.1);
    }
    .cfg-maq-vista-meta {
        display: flex;
        align-items: center;
        gap: 9px;
        min-width: 0;
        cursor: pointer;
        margin: 0;
    }
    .cfg-maq-vista-ico {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        flex: 0 0 32px;
    }
    .cfg-maq-vista-ico.is-pix {
        background: rgba(13, 148, 136, 0.12);
        color: #0d9488;
    }
    .cfg-maq-vista-ico.is-deb {
        background: rgba(37, 99, 235, 0.12);
        color: #2563eb;
    }
    .cfg-maq-vista-name {
        font-size: 13px;
        font-weight: 700;
        color: #1e293b;
        white-space: nowrap;
    }
    .cfg-maq-credito-matrix {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px 12px;
    }
    .cfg-maq-row-cell {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        height: 42px;
        padding: 0 10px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #f8fafc;
        transition: border-color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
    }
    .cfg-maq-row-cell:hover {
        border-color: #cbd5e1;
        background: #f1f5f9;
    }
    .cfg-maq-row-cell:focus-within {
        border-color: #4f46e5;
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.11);
    }
    .cfg-maq-row-lbl {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin: 0 !important;
        cursor: pointer;
        font-size: 12.5px;
        font-weight: 600;
        color: #475569;
        white-space: nowrap;
    }
    .cfg-maq-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        height: 24px;
        padding: 0 7px;
        border-radius: 7px;
        background: rgba(79, 70, 229, 0.1);
        color: #4338ca;
        font-size: 11.5px;
        font-weight: 800;
        font-variant-numeric: tabular-nums;
    }
    .cfg-maq-input-wrap {
        display: inline-flex;
        align-items: center;
        width: 90px;
        flex: 0 0 90px;
        height: 30px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #ffffff;
        overflow: hidden;
    }
    .cfg-maq-input-wrap input {
        width: 100% !important;
        min-width: 0 !important;
        height: 28px !important;
        border: 0 !important;
        box-shadow: none !important;
        background: transparent !important;
        margin: 0 !important;
        padding: 0 6px !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        color: #0f172a !important;
        text-align: right;
        font-variant-numeric: tabular-nums;
    }
    .cfg-maq-suffix {
        flex: 0 0 auto;
        padding: 0 7px;
        font-size: 11.5px;
        font-weight: 700;
        color: #64748b;
        background: #f1f5f9;
        border-left: 1px solid #e2e8f0;
        height: 100%;
        display: inline-flex;
        align-items: center;
    }
    .cfg-maq-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding-top: 12px;
        border-top: 1px dashed #e2e8f0;
    }
    .cfg-maq-sim {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        font-variant-numeric: tabular-nums;
    }
    .cfg-maq-sim i {
        color: #4f46e5;
        font-size: 16px;
    }
    .cfg-maq-sim strong {
        color: #0f172a;
    }
    .cfg-maq-sim strong.is-green {
        color: #15803d;
    }
    .cfg-maq-sim strong.is-amber {
        color: #b45309;
    }
    .cfg-maq-reset-btn {
        height: 30px;
        padding: 0 11px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: background 0.14s ease, border-color 0.14s ease;
    }
    .cfg-maq-reset-btn:hover {
        background: #fee2e2;
        border-color: #fca5a5;
        color: #b91c1c;
    }
    .cfg-gw-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        margin-left: auto;
        margin-right: 10px;
        background: #f1f5f9;
        color: #64748b;
    }
    .cfg-gw-badge.is-ok {
        background: rgba(22, 163, 74, 0.12);
        color: #15803d;
    }
    .cfg-fin-save-bar {
        display: flex;
        justify-content: flex-end;
        padding: 4px 0 6px;
    }
    .cfg-fin-save-bar .button.btn {
        margin: 0 !important;
        min-height: 38px !important;
        height: 38px !important;
        padding: 0 16px 0 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        border-radius: 9px !important;
    }
    .cfg-fin-save-bar .button.btn .button__icon {
        flex: 0 0 auto !important;
        width: 36px !important;
        height: 100% !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin: 0 !important;
    }
    .cfg-fin-save-bar .button.btn .button__text2 {
        flex: 1 1 auto !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding-left: 10px !important;
        font-weight: 700 !important;
    }
    @media (max-width: 960px) {
        .cfg-fin-grid-3 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .cfg-maq-credito-matrix {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 560px) {
        .cfg-fin-wrap {
            padding: 10px 6px;
            gap: 12px;
        }
        .cfg-fin-card-head,
        .cfg-fin-card-body {
            padding: 12px;
        }
        .cfg-fin-grid-3,
        .cfg-fin-grid-2,
        .cfg-maq-vista-grid {
            max-width: none;
            grid-template-columns: minmax(0, 1fr);
        }
        .cfg-maq-credito-matrix {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 7px;
        }
        .cfg-maq-row-cell {
            padding: 0 7px;
            gap: 4px;
            height: 38px;
        }
        .cfg-maq-badge {
            min-width: 28px;
            height: 22px;
            padding: 0 5px;
            font-size: 11px;
        }
        .cfg-maq-input-wrap {
            width: 74px;
            flex: 0 0 74px;
            height: 28px;
        }
        .cfg-maq-input-wrap input {
            font-size: 12px !important;
            padding: 0 4px !important;
        }
        .cfg-maq-suffix {
            padding: 0 5px;
            font-size: 10.5px;
        }
        .cfg-fin-save-bar .button.btn {
            width: 100% !important;
        }
    }

    /* Dark Mode - Aba Financeiro */
    html.mapos-theme-dark .cfg-fin-card,
    body.dark .cfg-fin-card<?= $isDarkFinCfg ? ', .cfg-fin-card' : '' ?> {
        background: #141925 !important;
        border-color: #334155 !important;
    }
    html.mapos-theme-dark .cfg-fin-card-head,
    body.dark .cfg-fin-card-head<?= $isDarkFinCfg ? ', .cfg-fin-card-head' : '' ?> {
        background: #0f172a !important;
        border-bottom-color: #334155 !important;
    }
    html.mapos-theme-dark .cfg-fin-title,
    html.mapos-theme-dark .cfg-fin-field label,
    html.mapos-theme-dark .cfg-maq-vista-name,
    html.mapos-theme-dark .cfg-maq-sim strong:not(.is-green):not(.is-amber),
    body.dark .cfg-fin-title,
    body.dark .cfg-fin-field label,
    body.dark .cfg-maq-vista-name<?= $isDarkFinCfg ? ', .cfg-fin-title, .cfg-fin-field label, .cfg-maq-vista-name' : '' ?> {
        color: #f1f5f9 !important;
    }
    html.mapos-theme-dark .cfg-fin-sub,
    html.mapos-theme-dark .cfg-fin-hint,
    html.mapos-theme-dark .cfg-maq-section-label,
    html.mapos-theme-dark .cfg-maq-row-lbl,
    html.mapos-theme-dark .cfg-maq-sim,
    body.dark .cfg-fin-sub,
    body.dark .cfg-maq-section-label,
    body.dark .cfg-maq-row-lbl,
    body.dark .cfg-maq-sim<?= $isDarkFinCfg ? ', .cfg-fin-sub, .cfg-maq-section-label, .cfg-maq-row-lbl, .cfg-maq-sim' : '' ?> {
        color: #94a3b8 !important;
    }
    html.mapos-theme-dark .cfg-fin-field select,
    html.mapos-theme-dark .cfg-fin-field input[type="text"],
    html.mapos-theme-dark .cfg-maq-vista-card,
    html.mapos-theme-dark .cfg-maq-row-cell,
    body.dark .cfg-fin-field select,
    body.dark .cfg-fin-field input[type="text"],
    body.dark .cfg-maq-vista-card,
    body.dark .cfg-maq-row-cell<?= $isDarkFinCfg ? ', .cfg-fin-field select, .cfg-fin-field input[type="text"], .cfg-maq-vista-card, .cfg-maq-row-cell' : '' ?> {
        background: #0f172a !important;
        border-color: #334155 !important;
        color: #f1f5f9 !important;
    }
    html.mapos-theme-dark .cfg-maq-input-wrap,
    body.dark .cfg-maq-input-wrap<?= $isDarkFinCfg ? ', .cfg-maq-input-wrap' : '' ?> {
        background: #1e2433 !important;
        border-color: #475569 !important;
    }
    html.mapos-theme-dark .cfg-maq-input-wrap input,
    body.dark .cfg-maq-input-wrap input<?= $isDarkFinCfg ? ', .cfg-maq-input-wrap input' : '' ?> {
        color: #f8fafc !important;
    }
    html.mapos-theme-dark .cfg-maq-suffix,
    body.dark .cfg-maq-suffix<?= $isDarkFinCfg ? ', .cfg-maq-suffix' : '' ?> {
        background: #141925 !important;
        border-left-color: #475569 !important;
        color: #cbd5e1 !important;
    }
    html.mapos-theme-dark .cfg-maq-badge,
    body.dark .cfg-maq-badge<?= $isDarkFinCfg ? ', .cfg-maq-badge' : '' ?> {
        background: rgba(99, 102, 241, 0.24) !important;
        color: #c7d2fe !important;
    }
    html.mapos-theme-dark .cfg-maq-state-pill,
    body.dark .cfg-maq-state-pill<?= $isDarkFinCfg ? ', .cfg-maq-state-pill' : '' ?> {
        background: rgba(22, 163, 74, 0.22) !important;
        color: #86efac !important;
    }
    html.mapos-theme-dark .cfg-maq-card.is-off .cfg-maq-state-pill,
    body.dark .cfg-maq-card.is-off .cfg-maq-state-pill<?= $isDarkFinCfg ? ', .cfg-maq-card.is-off .cfg-maq-state-pill' : '' ?> {
        background: #334155 !important;
        color: #cbd5e1 !important;
    }
    html.mapos-theme-dark .cfg-maq-foot,
    body.dark .cfg-maq-foot<?= $isDarkFinCfg ? ', .cfg-maq-foot' : '' ?> {
        border-top-color: #334155 !important;
    }
    html.mapos-theme-dark .cfg-maq-reset-btn,
    body.dark .cfg-maq-reset-btn<?= $isDarkFinCfg ? ', .cfg-maq-reset-btn' : '' ?> {
        background: #1e2433 !important;
        border-color: #475569 !important;
        color: #cbd5e1 !important;
    }
    html.mapos-theme-dark .cfg-maq-sim strong.is-green,
    body.dark .cfg-maq-sim strong.is-green<?= $isDarkFinCfg ? ', .cfg-maq-sim strong.is-green' : '' ?> {
        color: #4ade80 !important;
    }
    html.mapos-theme-dark .cfg-maq-sim strong.is-amber,
    body.dark .cfg-maq-sim strong.is-amber<?= $isDarkFinCfg ? ', .cfg-maq-sim strong.is-amber' : '' ?> {
        color: #fbbf24 !important;
    }
    html.mapos-theme-dark .cfg-gw-badge,
    body.dark .cfg-gw-badge<?= $isDarkFinCfg ? ', .cfg-gw-badge' : '' ?> {
        background: #1e293b !important;
        color: #94a3b8 !important;
    }
    html.mapos-theme-dark .cfg-gw-badge.is-ok,
    body.dark .cfg-gw-badge.is-ok<?= $isDarkFinCfg ? ', .cfg-gw-badge.is-ok' : '' ?> {
        background: rgba(22, 163, 74, 0.22) !important;
        color: #86efac !important;
    }

    /* Preenchimento rápido em lote (Cartão de Crédito 1x–12x) */
    .cfg-maq-section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 8px;
        flex-wrap: wrap;
    }
    .cfg-maq-section-head .cfg-maq-section-label {
        margin: 0;
    }
    .cfg-maq-fill-toggle {
        height: 28px;
        padding: 0 10px;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 11.5px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        transition: background-color 0.14s ease, border-color 0.14s ease, color 0.14s ease;
    }
    .cfg-maq-fill-toggle i {
        font-size: 14px;
    }
    .cfg-maq-fill-toggle:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .cfg-maq-fill-toggle.is-open {
        background: #eef2ff;
        border-color: #818cf8;
        color: #4338ca;
    }
    .cfg-maq-fill-bar {
        display: none;
        margin-bottom: 10px;
        padding: 10px 12px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        gap: 10px;
        align-items: flex-end;
        flex-wrap: wrap;
        box-sizing: border-box;
    }
    .cfg-maq-fill-bar.is-open {
        display: flex;
    }
    .cfg-maq-fill-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
        flex: 0 1 auto;
        min-width: 0;
    }
    .cfg-maq-fill-field label {
        font-size: 11px;
        font-weight: 700;
        color: #475569;
        margin: 0;
        line-height: 1.2;
    }
    .cfg-maq-fill-bar .cfg-maq-input-wrap {
        width: 96px;
        height: 32px;
        flex: 0 0 auto;
    }
    .cfg-maq-fill-apply {
        height: 32px;
        padding: 0 14px;
        border-radius: 8px;
        border: none;
        background: #0f766e;
        color: #ffffff;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        transition: background-color 0.14s ease;
    }
    .cfg-maq-fill-apply:hover {
        background: #0d625b;
    }
    .cfg-maq-fill-apply i {
        font-size: 15px;
    }
    @media (max-width: 560px) {
        .cfg-maq-fill-bar.is-open {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            align-items: end;
            gap: 8px;
        }
        .cfg-maq-fill-bar .cfg-maq-input-wrap {
            width: 100%;
            flex: 1 1 auto;
        }
        .cfg-maq-fill-apply {
            grid-column: 1 / -1;
            width: 100%;
            justify-content: center;
        }
    }
    html.mapos-theme-dark .cfg-maq-fill-toggle,
    body.dark .cfg-maq-fill-toggle<?= $isDarkFinCfg ? ', .cfg-maq-fill-toggle' : '' ?> {
        background: #1e2433 !important;
        border-color: #475569 !important;
        color: #cbd5e1 !important;
    }
    html.mapos-theme-dark .cfg-maq-fill-toggle:hover,
    body.dark .cfg-maq-fill-toggle:hover<?= $isDarkFinCfg ? ', .cfg-maq-fill-toggle:hover' : '' ?> {
        background: #273043 !important;
        color: #f8fafc !important;
    }
    html.mapos-theme-dark .cfg-maq-fill-toggle.is-open,
    body.dark .cfg-maq-fill-toggle.is-open<?= $isDarkFinCfg ? ', .cfg-maq-fill-toggle.is-open' : '' ?> {
        background: rgba(99, 102, 241, 0.22) !important;
        border-color: #818cf8 !important;
        color: #c7d2fe !important;
    }
    html.mapos-theme-dark .cfg-maq-fill-bar,
    body.dark .cfg-maq-fill-bar<?= $isDarkFinCfg ? ', .cfg-maq-fill-bar' : '' ?> {
        background: #0f172a !important;
        border-color: #334155 !important;
    }
    html.mapos-theme-dark .cfg-maq-fill-field label,
    body.dark .cfg-maq-fill-field label<?= $isDarkFinCfg ? ', .cfg-maq-fill-field label' : '' ?> {
        color: #cbd5e1 !important;
    }
    html.mapos-theme-dark .cfg-maq-fill-apply,
    body.dark .cfg-maq-fill-apply<?= $isDarkFinCfg ? ', .cfg-maq-fill-apply' : '' ?> {
        background: #0d9488 !important;
        color: #ffffff !important;
    }
    html.mapos-theme-dark .cfg-maq-fill-apply:hover,
    body.dark .cfg-maq-fill-apply:hover<?= $isDarkFinCfg ? ', .cfg-maq-fill-apply:hover' : '' ?> {
        background: #0f766e !important;
    }
</style>
<div class="row-fluid" style="margin-top:0">
    <div class="span12">
        <div class="widget-box">
            <div class="widget-title" style="margin: -20px 0 0">
                <span class="icon">
                    <i class="fas fa-wrench"></i>
                </span>
                <h5>Configurações do Sistema</h5>
            </div>
            <ul class="nav nav-tabs cfg-pills-nav" id="cfgMainTabsNav">
                <li class="active"><a data-toggle="tab" href="#home"><i class="bx bx-cog"></i> Gerais</a></li>
                <li><a data-toggle="tab" href="#menu1"><i class="bx bx-bar-chart-alt-2"></i> Financeiro</a></li>
                <li><a data-toggle="tab" href="#menu2"><i class="bx bx-package"></i> Produtos</a></li>
                <li><a data-toggle="tab" href="#menu3"><i class="bx bx-bell"></i> Notificações</a></li>
                <li><a data-toggle="tab" href="#menu4"><i class="bx bx-sync"></i> Atualizações<span id="cfgTabAtualizacoesDot" class="cfg-tab-upd-dot<?= ! empty($github_status['has_update']) ? ' is-visible' : '' ?>" aria-hidden="true"></span></a></li>
                <li><a data-toggle="tab" href="#menuBackup"><i class="bx bx-cloud-download"></i> Backup</a></li>
                <li><a data-toggle="tab" href="#menu5"><i class="bx bx-file"></i> OS</a></li>
                <li><a data-toggle="tab" href="#menu6"><i class="bx bx-code-alt"></i> API</a></li>
                <li><a data-toggle="tab" href="#menu7"><i class="bx bx-envelope"></i> E-mail</a></li>
                <li><a data-toggle="tab" href="#menu8"><i class="bx bx-globe"></i> Site e Roteamento</a></li>
                <li><a data-toggle="tab" href="#menu9"><i class="bx bx-user-check"></i> Comissões</a></li>
                <?php if (! empty($is_admin_mestre)) : ?>
                <li><a data-toggle="tab" href="#menu10"><i class="bx bx-buildings"></i> Multi-Lojas e Filiais</a></li>
                <?php endif; ?>
                <li><a data-toggle="tab" href="#menuLabs"><i class="bx bx-test-tube"></i> Labs</a></li>
            </ul>
            <form action="<?php echo current_url(); ?>" id="formConfigurar" method="post" class="form-horizontal">
                <div class="widget-content nopadding tab-content">
                    <?php echo $custom_error; ?>
                    <!-- Menu Gerais -->
                    <div id="home" class="tab-pane fade in active">
                        <div class="control-group">
                            <label for="app_name" class="control-label">Nome do Sistema</label>
                            <div class="controls">
                                <input type="text" required name="app_name" value="<?= $configuration['app_name'] ?>">
                                <span class="help-inline">Nome do sistema</span>
                            </div>
                        </div>
                        <div class="control-group">
                            <label for="app_theme" class="control-label">Tema do Sistema</label>
                            <div class="controls">
                                <?php $temaSistemaCfg = $configuration['app_theme_sistema'] ?? $configuration['app_theme']; ?>
                                <select name="app_theme" id="app_theme">
                                    <option value="default" <?= $temaSistemaCfg == 'default' ? 'selected' : ''; ?>>Escuro</option>
                                    <option value="white" <?= $temaSistemaCfg == 'white' ? 'selected' : ''; ?>>Claro</option>
                                    <option value="puredark" <?= $temaSistemaCfg == 'puredark' ? 'selected' : ''; ?>>Pure dark</option>
                                    <option value="darkorange" <?= $temaSistemaCfg == 'darkorange' ? 'selected' : ''; ?>>Dark orange</option>
                                    <option value="darkviolet" <?= $temaSistemaCfg == 'darkviolet' ? 'selected' : ''; ?>>Dark violet</option>
                                    <option value="whitegreen" <?= $temaSistemaCfg == 'whitegreen' ? 'selected' : ''; ?>>White green</option>
                                    <option value="whiteblack" <?= $temaSistemaCfg == 'whiteblack' ? 'selected' : ''; ?>>White black</option>
                                </select>
                                <span class="help-inline">Selecione o tema que deseja usar como padrão no sistema</span>
                            </div>
                        </div>
                        <div class="control-group">
                            <label for="per_page" class="control-label">Registros por Página</label>
                            <div class="controls">
                                <select name="per_page" id="theme">
                                    <option value="10">10</option>
                                    <option value="20" <?= $configuration['per_page'] == '20' ? 'selected' : ''; ?>>20</option>
                                    <option value="50" <?= $configuration['per_page'] == '50' ? 'selected' : ''; ?>>50</option>
                                    <option value="100" <?= $configuration['per_page'] == '100' ? 'selected' : ''; ?>>100</option>
                                </select>
                                <span class="help-inline">Selecione quantos registros deseja exibir nas listas</span>
                            </div>
                        </div>
                        <div class="control-group">
                            <label for="control_datatable" class="control-label">Visualização em DataTables</label>
                            <div class="controls">
                                <select name="control_datatable" id="control_datatable">
                                    <option value="1">Sim</option>
                                    <option value="0" <?= $configuration['control_datatable'] == '0' ? 'selected' : ''; ?>>Não</option>
                                </select>
                                <span class="help-inline">Ativar ou desativar a visualização em tabelas dinâmicas</span>
                            </div>
                        </div>
                        <div class="form-actions">
                            <div class="span8">
                                <div class="span9">
                                    <button type="submit" class="button btn btn-primary">
                                    <span class="button__icon"><i class='bx bx-save'></i></span><span class="button__text2">Salvar Alterações</span></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Menu Financeiro -->
                    <div id="menu1" class="tab-pane fade">
                        <?php
                        if (! class_exists('Faturamento_lib', false)) {
                            $this->load->library('Faturamento_lib');
                        }
                        $maqCfgTela = Faturamento_lib::getConfigTaxasMaquininha($this->db);
                        $maqAtivoTela = ! empty($maqCfgTela['ativo']);
                        $maqTaxasTela = $maqCfgTela['taxas'] ?? Faturamento_lib::getDefaultTaxasMaquininha();
                        $fmtTaxaMaq = static function ($v) {
                            $f = (float) $v;

                            return $f > 0 ? number_format($f, 2, ',', '') : '';
                        };
                        $efiConfigOk = trim((string) ($_ENV['PAYMENT_GATEWAYS_EFI_CREDENTIAIS_CLIENT_ID'] ?? '')) !== '';
                        $mpConfigOk = trim((string) ($_ENV['PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_ACCESS_TOKEN'] ?? '')) !== '';
                        $asaasConfigOk = trim((string) ($_ENV['PAYMENT_GATEWAYS_ASAAS_CREDENTIAIS_API_KEY'] ?? '')) !== '';
                        ?>
                        <div class="cfg-fin-wrap">
                            <!-- Card 1: Regras Financeiras e Pix -->
                            <section class="cfg-fin-card">
                                <div class="cfg-fin-card-head">
                                    <div class="cfg-fin-head-left">
                                        <span class="cfg-fin-icon-box" aria-hidden="true"><i class="bx bx-slider-alt"></i></span>
                                        <div>
                                            <h6 class="cfg-fin-title">Regras Financeiras e Pix</h6>
                                            <p class="cfg-fin-sub">Controles de edição, baixa retroativa e chave Pix para recebimentos.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="cfg-fin-card-body">
                                    <div class="cfg-fin-grid-3">
                                        <div class="cfg-fin-field">
                                            <label for="control_baixa">Baixa retroativa</label>
                                            <select name="control_baixa" id="control_baixa">
                                                <option value="1" <?= ($configuration['control_baixa'] ?? '1') != '0' ? 'selected' : ''; ?>>Ativar</option>
                                                <option value="0" <?= ($configuration['control_baixa'] ?? '') == '0' ? 'selected' : ''; ?>>Desativar</option>
                                            </select>
                                        </div>
                                        <div class="cfg-fin-field">
                                            <label for="control_editos">Edição de O.S. faturada</label>
                                            <select name="control_editos" id="control_editos">
                                                <option value="1" <?= ($configuration['control_editos'] ?? '1') != '0' ? 'selected' : ''; ?>>Ativar</option>
                                                <option value="0" <?= ($configuration['control_editos'] ?? '') == '0' ? 'selected' : ''; ?>>Desativar</option>
                                            </select>
                                        </div>
                                        <div class="cfg-fin-field">
                                            <label for="control_edit_vendas">Edição de Venda faturada</label>
                                            <select name="control_edit_vendas" id="control_edit_vendas">
                                                <option value="1" <?= ($configuration['control_edit_vendas'] ?? '1') != '0' ? 'selected' : ''; ?>>Ativar</option>
                                                <option value="0" <?= ($configuration['control_edit_vendas'] ?? '') == '0' ? 'selected' : ''; ?>>Desativar</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="cfg-fin-field cfg-fin-pix-row">
                                        <label for="pix_key">Chave Pix para Recebimentos</label>
                                        <div class="cfg-fin-input-icon">
                                            <i class="bx bx-qr-scan" aria-hidden="true"></i>
                                            <input type="text" id="pix_key" name="pix_key" placeholder="CPF, CNPJ, e-mail, telefone ou chave aleatória" value="<?= htmlspecialchars((string) ($configuration['pix_key'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <!-- Card 2: Taxas da Maquininha -->
                            <section class="cfg-fin-card cfg-maq-card<?= $maqAtivoTela ? '' : ' is-off' ?>" id="cfgMaqCard">
                                <input type="hidden" name="maquininha_taxas_submitted" value="1">
                                <div class="cfg-fin-card-head">
                                    <div class="cfg-fin-head-left">
                                        <span class="cfg-fin-icon-box is-card" aria-hidden="true"><i class="bx bx-credit-card"></i></span>
                                        <div>
                                            <h6 class="cfg-fin-title">Taxas da Maquininha</h6>
                                            <p class="cfg-fin-sub">Alíquotas descontadas automaticamente nos lançamentos e indicadores líquidos.</p>
                                        </div>
                                    </div>
                                    <div class="cfg-maq-status-group">
                                        <span class="cfg-maq-state-pill" id="cfgMaqStatePill"><?= $maqAtivoTela ? 'Ativo' : 'Inativo' ?></span>
                                        <label class="cfg-labs-switch" for="maquininha_taxas_ativo" title="Ativar ou desativar cálculo automático de taxas">
                                            <input type="checkbox" id="maquininha_taxas_ativo" name="maquininha_taxas_ativo" value="1" <?= $maqAtivoTela ? 'checked' : '' ?>>
                                            <span class="cfg-labs-switch-track"></span>
                                        </label>
                                    </div>
                                </div>
                                <div class="cfg-fin-card-body cfg-maq-body">
                                    <div>
                                        <p class="cfg-maq-section-label">Pix e Débito</p>
                                        <div class="cfg-maq-vista-grid">
                                            <div class="cfg-maq-vista-card">
                                                <label class="cfg-maq-vista-meta" for="maquininha_taxa_pix">
                                                    <span class="cfg-maq-vista-ico is-pix"><i class="bx bx-qr-scan"></i></span>
                                                    <span class="cfg-maq-vista-name">Pix</span>
                                                </label>
                                                <div class="cfg-maq-input-wrap">
                                                    <input type="text" class="js-cfg-maq-input" data-sim-label="Pix" id="maquininha_taxa_pix" name="maquininha_taxa_pix" inputmode="numeric" autocomplete="off" maxlength="6" placeholder="0,00" value="<?= $fmtTaxaMaq($maqTaxasTela['pix'] ?? 0) ?>">
                                                    <span class="cfg-maq-suffix">%</span>
                                                </div>
                                            </div>
                                            <div class="cfg-maq-vista-card">
                                                <label class="cfg-maq-vista-meta" for="maquininha_taxa_debito">
                                                    <span class="cfg-maq-vista-ico is-deb"><i class="bx bx-credit-card-front"></i></span>
                                                    <span class="cfg-maq-vista-name">Débito</span>
                                                </label>
                                                <div class="cfg-maq-input-wrap">
                                                    <input type="text" class="js-cfg-maq-input" data-sim-label="Débito" id="maquininha_taxa_debito" name="maquininha_taxa_debito" inputmode="numeric" autocomplete="off" maxlength="6" placeholder="0,00" value="<?= $fmtTaxaMaq($maqTaxasTela['debito'] ?? 0) ?>">
                                                    <span class="cfg-maq-suffix">%</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <div class="cfg-maq-section-head">
                                            <p class="cfg-maq-section-label">Cartão de Crédito</p>
                                            <button type="button" class="cfg-maq-fill-toggle" id="cfgMaqFillToggle" aria-expanded="false" aria-controls="cfgMaqFillBar">
                                                <i class="bx bx-spreadsheet" aria-hidden="true"></i> Preencher em lote
                                            </button>
                                        </div>
                                        <div class="cfg-maq-fill-bar" id="cfgMaqFillBar">
                                            <div class="cfg-maq-fill-field">
                                                <label for="cfgMaqFillBase">Taxa 1x</label>
                                                <div class="cfg-maq-input-wrap">
                                                    <input type="text" class="js-cfg-maq-mask" id="cfgMaqFillBase" inputmode="numeric" autocomplete="off" maxlength="6" placeholder="0,00">
                                                    <span class="cfg-maq-suffix">%</span>
                                                </div>
                                            </div>
                                            <div class="cfg-maq-fill-field">
                                                <label for="cfgMaqFillStep">Acréscimo por parcela</label>
                                                <div class="cfg-maq-input-wrap">
                                                    <input type="text" class="js-cfg-maq-mask" id="cfgMaqFillStep" inputmode="numeric" autocomplete="off" maxlength="6" placeholder="0,00">
                                                    <span class="cfg-maq-suffix">%</span>
                                                </div>
                                            </div>
                                            <button type="button" class="cfg-maq-fill-apply" id="cfgMaqFillApplyBtn">
                                                <i class="bx bx-check" aria-hidden="true"></i> Aplicar 1x–12x
                                            </button>
                                        </div>
                                        <div class="cfg-maq-credito-matrix">
                                            <?php for ($parcIdx = 1; $parcIdx <= 12; $parcIdx++) : ?>
                                                <div class="cfg-maq-row-cell">
                                                    <label class="cfg-maq-row-lbl" for="maquininha_taxa_cred_<?= $parcIdx ?>">
                                                        <span class="cfg-maq-badge"><?= $parcIdx ?>x</span>
                                                    </label>
                                                    <div class="cfg-maq-input-wrap">
                                                        <input type="text" class="js-cfg-maq-input" data-sim-label="Crédito <?= $parcIdx ?>x" id="maquininha_taxa_cred_<?= $parcIdx ?>" name="maquininha_taxa_credito[<?= $parcIdx ?>]" inputmode="numeric" autocomplete="off" maxlength="6" placeholder="0,00" value="<?= $fmtTaxaMaq($maqTaxasTela['credito'][$parcIdx] ?? 0) ?>">
                                                        <span class="cfg-maq-suffix">%</span>
                                                    </div>
                                                </div>
                                            <?php endfor; ?>
                                        </div>
                                    </div>

                                    <div class="cfg-maq-foot">
                                        <div class="cfg-maq-sim" id="cfgMaqSim">
                                            <i class="bx bx-calculator" aria-hidden="true"></i>
                                            <span id="cfgMaqSimText">Toque em uma taxa para simular em <strong>R$ 100,00</strong></span>
                                        </div>
                                        <button type="button" class="cfg-maq-reset-btn" id="cfgMaqZerarBtn">
                                            <i class="bx bx-reset"></i> Zerar taxas
                                        </button>
                                    </div>
                                </div>
                            </section>

                            <!-- Card 3: Gateways de Pagamento Online -->
                            <section class="cfg-fin-card">
                                <div class="cfg-fin-card-head">
                                    <div class="cfg-fin-head-left">
                                        <span class="cfg-fin-icon-box is-plug" aria-hidden="true"><i class="bx bx-plug"></i></span>
                                        <div>
                                            <h6 class="cfg-fin-title">Gateways de Pagamento</h6>
                                            <p class="cfg-fin-sub">Credenciais para geração de boletos e cobranças online.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="cfg-fin-card-body" style="gap: 10px;">
                                    <!-- EFI -->
                                    <details class="cfg-details">
                                        <summary>
                                            <span style="display:inline-flex; align-items:center; gap:8px;">
                                                <i class="bx bx-wallet"></i> EFI
                                            </span>
                                            <span class="cfg-gw-badge<?= $efiConfigOk ? ' is-ok' : '' ?>"><?= $efiConfigOk ? 'Configurado' : 'Não configurado' ?></span>
                                        </summary>
                                        <div class="cfg-details-body">
                                            <div class="cfg-fin-grid-2">
                                                <div class="cfg-fin-field">
                                                    <label for="EFI_PRODUCTION">Ambiente</label>
                                                    <select name="PAYMENT_GATEWAYS_EFI_PRODUCTION" id="EFI_PRODUCTION">
                                                        <option value="false" <?= ! filter_var($_ENV['PAYMENT_GATEWAYS_EFI_PRODUCTION'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'selected' : ''; ?>>Sandbox</option>
                                                        <option value="true" <?= filter_var($_ENV['PAYMENT_GATEWAYS_EFI_PRODUCTION'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'selected' : ''; ?>>Produção</option>
                                                    </select>
                                                </div>
                                                <div class="cfg-fin-field">
                                                    <label for="EFI_BOLETO_EXPIRATION">Dias para vencimento do boleto</label>
                                                    <select name="PAYMENT_GATEWAYS_EFI_BOLETO_EXPIRATION" id="EFI_BOLETO_EXPIRATION">
                                                        <?php for ($i = 1; $i <= 30; $i++) :
                                                            $diasEFI = "P{$i}D";
                                                        ?>
                                                            <option value="<?= $diasEFI ?>" <?= $diasEFI == ($_ENV['PAYMENT_GATEWAYS_EFI_BOLETO_EXPIRATION'] ?? '') ? 'selected' : '' ?>><?= $i ?> dia<?= $i > 1 ? 's' : '' ?></option>
                                                        <?php endfor; ?>
                                                    </select>
                                                </div>
                                                <div class="cfg-fin-field">
                                                    <label for="EFI_CREDENTIAIS_CLIENT_ID">CLIENT_ID</label>
                                                    <input type="text" name="PAYMENT_GATEWAYS_EFI_CREDENTIAIS_CLIENT_ID" value="<?= htmlspecialchars((string) ($_ENV['PAYMENT_GATEWAYS_EFI_CREDENTIAIS_CLIENT_ID'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" id="EFI_CREDENTIAIS_CLIENT_ID">
                                                </div>
                                                <div class="cfg-fin-field">
                                                    <label for="EFI_CREDENTIAIS_CLIENT_SECRET">CLIENT_SECRET</label>
                                                    <input type="text" name="PAYMENT_GATEWAYS_EFI_CREDENTIAIS_CLIENT_SECRET" value="<?= htmlspecialchars((string) ($_ENV['PAYMENT_GATEWAYS_EFI_CREDENTIAIS_CLIENT_SECRET'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" id="EFI_CREDENTIAIS_CLIENT_SECRET">
                                                </div>
                                            </div>
                                            <p class="cfg-fin-hint">Credenciais em <a href="https://app.sejaefi.com.br/api/aplicacoes" target="_blank" rel="noopener noreferrer">EFI → API → Aplicações</a>.</p>
                                        </div>
                                    </details>

                                    <!-- Mercado Pago -->
                                    <details class="cfg-details">
                                        <summary>
                                            <span style="display:inline-flex; align-items:center; gap:8px;">
                                                <i class="bx bx-store"></i> Mercado Pago
                                            </span>
                                            <span class="cfg-gw-badge<?= $mpConfigOk ? ' is-ok' : '' ?>"><?= $mpConfigOk ? 'Configurado' : 'Não configurado' ?></span>
                                        </summary>
                                        <div class="cfg-details-body">
                                            <div class="cfg-fin-grid-2">
                                                <div class="cfg-fin-field">
                                                    <label for="MERCADO_PAGO_CREDENTIALS_PUBLIC_KEY">PUBLIC_KEY</label>
                                                    <input type="text" name="PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_PUBLIC_KEY" value="<?= htmlspecialchars((string) ($_ENV['PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_PUBLIC_KEY'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" id="MERCADO_PAGO_CREDENTIALS_PUBLIC_KEY">
                                                </div>
                                                <div class="cfg-fin-field">
                                                    <label for="MERCADO_PAGO_CREDENTIALS_ACCESS_TOKEN">ACCESS_TOKEN</label>
                                                    <input type="text" name="PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_ACCESS_TOKEN" value="<?= htmlspecialchars((string) ($_ENV['PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_ACCESS_TOKEN'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" id="MERCADO_PAGO_CREDENTIALS_ACCESS_TOKEN">
                                                </div>
                                                <div class="cfg-fin-field">
                                                    <label for="MERCADO_PAGO_CREDENTIALS_CLIENT_ID">CLIENT_ID</label>
                                                    <input type="text" name="PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_CLIENT_ID" value="<?= htmlspecialchars((string) ($_ENV['PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_CLIENT_ID'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" id="MERCADO_PAGO_CREDENTIALS_CLIENT_ID">
                                                </div>
                                                <div class="cfg-fin-field">
                                                    <label for="MERCADO_PAGO_CREDENTIALS_CLIENT_SECRET">CLIENT_SECRET</label>
                                                    <input type="text" name="PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_CLIENT_SECRET" value="<?= htmlspecialchars((string) ($_ENV['PAYMENT_GATEWAYS_MERCADO_PAGO_CREDENTIALS_CLIENT_SECRET'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" id="MERCADO_PAGO_CREDENTIALS_CLIENT_SECRET">
                                                </div>
                                                <div class="cfg-fin-field">
                                                    <label for="MERCADO_PAGO_BOLETO_EXPIRATION">Dias para vencimento do boleto</label>
                                                    <select name="PAYMENT_GATEWAYS_MERCADO_PAGO_BOLETO_EXPIRATION" id="MERCADO_PAGO_BOLETO_EXPIRATION">
                                                        <?php for ($i = 1; $i <= 30; $i++) :
                                                            $diasMP = "P{$i}D";
                                                        ?>
                                                            <option value="<?= $diasMP ?>" <?= $diasMP == ($_ENV['PAYMENT_GATEWAYS_MERCADO_PAGO_BOLETO_EXPIRATION'] ?? '') ? 'selected' : '' ?>><?= $i ?> dia<?= $i > 1 ? 's' : '' ?></option>
                                                        <?php endfor; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <p class="cfg-fin-hint">Credenciais em <a href="https://www.mercadopago.com.br/settings/account/credentials" target="_blank" rel="noopener noreferrer">Mercado Pago → Credenciais</a>.</p>
                                        </div>
                                    </details>

                                    <!-- ASAAS -->
                                    <details class="cfg-details">
                                        <summary>
                                            <span style="display:inline-flex; align-items:center; gap:8px;">
                                                <i class="bx bx-building-house"></i> Asaas
                                            </span>
                                            <span class="cfg-gw-badge<?= $asaasConfigOk ? ' is-ok' : '' ?>"><?= $asaasConfigOk ? 'Configurado' : 'Não configurado' ?></span>
                                        </summary>
                                        <div class="cfg-details-body">
                                            <div class="cfg-fin-grid-2">
                                                <div class="cfg-fin-field">
                                                    <label for="ASAAS_PRODUCTION">Ambiente</label>
                                                    <select name="PAYMENT_GATEWAYS_ASAAS_PRODUCTION" id="ASAAS_PRODUCTION">
                                                        <option value="false" <?= ! filter_var($_ENV['PAYMENT_GATEWAYS_ASAAS_PRODUCTION'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'selected' : ''; ?>>Sandbox</option>
                                                        <option value="true" <?= filter_var($_ENV['PAYMENT_GATEWAYS_ASAAS_PRODUCTION'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'selected' : ''; ?>>Produção</option>
                                                    </select>
                                                </div>
                                                <div class="cfg-fin-field">
                                                    <label for="ASAAS_NOTIFY">Notify</label>
                                                    <select name="PAYMENT_GATEWAYS_ASAAS_NOTIFY" id="ASAAS_NOTIFY">
                                                        <option value="false" <?= ! filter_var($_ENV['PAYMENT_GATEWAYS_ASAAS_NOTIFY'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'selected' : ''; ?>>Desativado</option>
                                                        <option value="true" <?= filter_var($_ENV['PAYMENT_GATEWAYS_ASAAS_NOTIFY'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'selected' : ''; ?>>Ativado</option>
                                                    </select>
                                                </div>
                                                <div class="cfg-fin-field">
                                                    <label for="ASAAS_CREDENTIAIS_API_KEY">API_KEY</label>
                                                    <input type="text" name="PAYMENT_GATEWAYS_ASAAS_CREDENTIAIS_API_KEY" value="<?= htmlspecialchars((string) ($_ENV['PAYMENT_GATEWAYS_ASAAS_CREDENTIAIS_API_KEY'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" id="ASAAS_CREDENTIAIS_API_KEY">
                                                </div>
                                                <div class="cfg-fin-field">
                                                    <label for="ASAAS_BOLETO_EXPIRATION">Dias para vencimento do boleto</label>
                                                    <select name="PAYMENT_GATEWAYS_ASAAS_BOLETO_EXPIRATION" id="ASAAS_BOLETO_EXPIRATION">
                                                        <?php for ($i = 1; $i <= 30; $i++) :
                                                            $diasASAAS = "P{$i}D";
                                                        ?>
                                                            <option value="<?= $diasASAAS ?>" <?= $diasASAAS == ($_ENV['PAYMENT_GATEWAYS_ASAAS_BOLETO_EXPIRATION'] ?? '') ? 'selected' : '' ?>><?= $i ?> dia<?= $i > 1 ? 's' : '' ?></option>
                                                        <?php endfor; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <p class="cfg-fin-hint">Chave disponível em Minha Conta → Integração → Gerar API Key.</p>
                                        </div>
                                    </details>
                                </div>
                            </section>

                            <script>
                                (function () {
                                    var chk = document.getElementById('maquininha_taxas_ativo');
                                    var card = document.getElementById('cfgMaqCard');
                                    var pill = document.getElementById('cfgMaqStatePill');
                                    var simTxt = document.getElementById('cfgMaqSimText');
                                    var resetBtn = document.getElementById('cfgMaqZerarBtn');
                                    var inputs = document.querySelectorAll('.js-cfg-maq-input');

                                    if (chk && card) {
                                        chk.addEventListener('change', function () {
                                            card.classList.toggle('is-off', !chk.checked);
                                            if (pill) pill.textContent = chk.checked ? 'Ativo' : 'Inativo';
                                        });
                                    }

                                    function parsePct(v) {
                                        var s = String(v || '').replace(/[^0-9,.\-]/g, '');
                                        if (s.indexOf(',') !== -1) s = s.replace(/\./g, '').replace(',', '.');
                                        var n = parseFloat(s);
                                        return isFinite(n) && n >= 0 ? Math.min(99.99, n) : 0;
                                    }

                                    function formatTaxaDigits(raw) {
                                        var digits = String(raw || '').replace(/\D/g, '').replace(/^0+/, '');
                                        if (!digits) return '';
                                        if (digits.length > 4) digits = digits.slice(0, 4);
                                        var cents = parseInt(digits, 10);
                                        if (isNaN(cents) || cents <= 0) return '';
                                        if (cents > 9999) cents = 9999;
                                        var inteiro = Math.floor(cents / 100);
                                        var dec = String(cents % 100);
                                        if (dec.length < 2) dec = '0' + dec;
                                        return inteiro + ',' + dec;
                                    }

                                    function moveCaretEnd(el) {
                                        if (!el || document.activeElement !== el || typeof el.setSelectionRange !== 'function') return;
                                        try {
                                            var len = el.value.length;
                                            el.setSelectionRange(len, len);
                                        } catch (e) {}
                                    }

                                    function fmtBrl(n) {
                                        return 'R$ ' + Number(n || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                    }

                                    function updateSim(inp) {
                                        if (!simTxt || !inp) return;
                                        var lbl = inp.getAttribute('data-sim-label') || 'Taxa';
                                        var pct = parsePct(inp.value);
                                        var taxa = Math.round(100 * pct) / 100;
                                        var liq = Math.max(0, 100 - taxa);
                                        simTxt.innerHTML = lbl + ' em <strong>R$ 100,00</strong>: taxa <strong class="is-amber">−' + fmtBrl(taxa) + '</strong> · cai <strong class="is-green">' + fmtBrl(liq) + '</strong>';
                                    }

                                    function bindMask(el, withSim) {
                                        var initialFormatted = formatTaxaDigits(el.value);
                                        if (el.value !== initialFormatted) el.value = initialFormatted;
                                        el.addEventListener('focus', function () {
                                            if (withSim) updateSim(el);
                                            setTimeout(function () { moveCaretEnd(el); }, 0);
                                        });
                                        el.addEventListener('mouseup', function () {
                                            setTimeout(function () {
                                                if (el.selectionStart === el.selectionEnd) moveCaretEnd(el);
                                            }, 0);
                                        });
                                        el.addEventListener('input', function () {
                                            var formatted = formatTaxaDigits(el.value);
                                            if (el.value !== formatted) el.value = formatted;
                                            moveCaretEnd(el);
                                            if (withSim) updateSim(el);
                                        });
                                        el.addEventListener('paste', function (e) {
                                            e.preventDefault();
                                            var text = (e.clipboardData || window.clipboardData).getData('text') || '';
                                            var n = parsePct(text);
                                            el.value = n > 0 ? n.toFixed(2).replace('.', ',') : '';
                                            moveCaretEnd(el);
                                            if (withSim) updateSim(el);
                                        });
                                    }

                                    for (var i = 0; i < inputs.length; i++) {
                                        bindMask(inputs[i], true);
                                    }

                                    var fillToggle = document.getElementById('cfgMaqFillToggle');
                                    var fillBar = document.getElementById('cfgMaqFillBar');
                                    var fillBase = document.getElementById('cfgMaqFillBase');
                                    var fillStep = document.getElementById('cfgMaqFillStep');
                                    var fillApplyBtn = document.getElementById('cfgMaqFillApplyBtn');

                                    if (fillBase) bindMask(fillBase, false);
                                    if (fillStep) bindMask(fillStep, false);

                                    function setFillOpen(isOpen) {
                                        if (!fillBar || !fillToggle) return;
                                        fillBar.classList.toggle('is-open', !!isOpen);
                                        fillToggle.classList.toggle('is-open', !!isOpen);
                                        fillToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                                        if (isOpen && fillBase) {
                                            var cred1 = document.getElementById('maquininha_taxa_cred_1');
                                            if (!fillBase.value && cred1 && cred1.value) {
                                                fillBase.value = cred1.value;
                                            }
                                            fillBase.focus();
                                        }
                                    }

                                    function applyBatchFill() {
                                        if (!fillBase || !fillStep) return;
                                        var base = parsePct(fillBase.value);
                                        var step = parsePct(fillStep.value);
                                        for (var p = 1; p <= 12; p++) {
                                            var inpP = document.getElementById('maquininha_taxa_cred_' + p);
                                            if (!inpP) continue;
                                            var val = Math.min(99.99, Math.round((base + (p - 1) * step) * 100) / 100);
                                            inpP.value = val > 0 ? val.toFixed(2).replace('.', ',') : '';
                                        }
                                        var simTarget = document.getElementById(step > 0 ? 'maquininha_taxa_cred_12' : 'maquininha_taxa_cred_1');
                                        if (simTarget) updateSim(simTarget);
                                        setFillOpen(false);
                                    }

                                    if (fillToggle && fillBar) {
                                        fillToggle.addEventListener('click', function () {
                                            setFillOpen(!fillBar.classList.contains('is-open'));
                                        });
                                    }
                                    if (fillApplyBtn) {
                                        fillApplyBtn.addEventListener('click', applyBatchFill);
                                    }
                                    var lastFillEnterAt = 0;
                                    var mainForm = document.getElementById('formConfigurar');
                                    if (mainForm) {
                                        mainForm.addEventListener('submit', function (e) {
                                            if ((Date.now() - lastFillEnterAt) < 400 || document.activeElement === fillBase || document.activeElement === fillStep) {
                                                e.preventDefault();
                                                e.stopPropagation();
                                                return false;
                                            }
                                        });
                                    }
                                    [fillBase, fillStep].forEach(function (el) {
                                        if (!el) return;
                                        el.addEventListener('keydown', function (e) {
                                            if (e.key === 'Enter' || e.keyCode === 13) {
                                                e.preventDefault();
                                                e.stopPropagation();
                                                lastFillEnterAt = Date.now();
                                                applyBatchFill();
                                                return false;
                                            }
                                        });
                                        el.addEventListener('keypress', function (e) {
                                            if (e.key === 'Enter' || e.keyCode === 13) {
                                                e.preventDefault();
                                                e.stopPropagation();
                                                return false;
                                            }
                                        });
                                    });

                                    if (resetBtn) {
                                        resetBtn.addEventListener('click', function () {
                                            for (var j = 0; j < inputs.length; j++) {
                                                inputs[j].value = '';
                                            }
                                            if (inputs.length) updateSim(inputs[0]);
                                        });
                                    }
                                })();
                            </script>

                            <div class="cfg-maint-wrap" style="margin:0;">
                            <details class="cfg-maint-details" id="cfgDespesasOrfasDetails">
                                <summary>
                                    <span class="cfg-maint-summary-left">
                                        <i class="bx bx-broom"></i>
                                        <span>Manutenção Financeira — Despesas órfãs</span>
                                    </span>
                                    <span class="cfg-maint-summary-badge" id="cfgOrfasBadge">Opcional</span>
                                </summary>
                                <div class="cfg-maint-body">
                                    <div class="cfg-maint-head-row">
                                        <p class="cfg-maint-desc">
                                            Verifica despesas automáticas de custo vinculadas a vendas ou ordens de serviço já canceladas, excluídas ou não faturadas, preservando despesas de avaria.
                                        </p>
                                        <button type="button" class="button btn btn-info" id="btnVerificarDespesasOrfas">
                                            <span class="button__icon"><i class="bx bx-search-alt"></i></span>
                                            <span class="button__text2">Verificar agora</span>
                                        </button>
                                    </div>
                                    <div id="cfgOrfasStatusBox" class="cfg-maint-status-box"></div>
                                    <div id="cfgOrfasResultadosWrap" style="display:none; flex-direction:column; gap:10px;">
                                        <div class="cfg-maint-toolbar">
                                            <div class="cfg-maint-links">
                                                <button type="button" class="cfg-maint-link-btn" id="btnOrfasSelPendentes">Selecionar pendentes</button>
                                                <button type="button" class="cfg-maint-link-btn" id="btnOrfasSelTodas">Todas</button>
                                                <button type="button" class="cfg-maint-link-btn" id="btnOrfasSelNenhuma">Nenhuma</button>
                                            </div>
                                            <button type="button" class="button btn btn-danger" id="btnRemoverDespesasOrfas">
                                                <span class="button__icon"><i class="bx bx-trash-alt"></i></span>
                                                <span class="button__text2">Remover selecionadas</span>
                                            </button>
                                        </div>
                                        <div class="cfg-maint-desktop-table">
                                            <table class="table table-bordered table-condensed">
                                                <thead>
                                                    <tr>
                                                        <th style="width:32px; text-align:center;">#</th>
                                                        <th>Lançamento</th>
                                                        <th>Documento / Motivo</th>
                                                        <th>Vencimento</th>
                                                        <th>Situação</th>
                                                        <th style="text-align:right;">Valor</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="cfgOrfasTableBody"></tbody>
                                            </table>
                                        </div>
                                        <div class="cfg-maint-mobile-cards" id="cfgOrfasMobileCards"></div>
                                    </div>
                                </div>
                            </details>
                        </div>

                        <div class="cfg-fin-save-bar">
                            <button type="submit" class="button btn btn-primary">
                                <span class="button__icon"><i class='bx bx-save'></i></span>
                                <span class="button__text2">Salvar Alterações</span>
                            </button>
                        </div>
                        </div><!-- /.cfg-fin-wrap -->
                    </div>

                    <!-- Menu Produtos -->
                    <div id="menu2" class="tab-pane fade">
                        <div class="control-group">
                            <label for="control_estoque" class="control-label">Controlar Estoque</label>
                            <div class="controls">
                                <select name="control_estoque" id="control_estoque">
                                    <option value="1">Ativar</option>
                                    <option value="0" <?= $configuration['control_estoque'] == '0' ? 'selected' : ''; ?>>Desativar</option>
                                </select>
                                <span class="help-inline">Ativar ou desativar o controle de estoque.</span>
                            </div>
                        </div>
                        <div class="control-group">
                            <label class="control-label">Categorias de Produtos</label>
                            <div class="controls">
                                <?php $catsProdConfig = isset($categorias_produto) && is_array($categorias_produto) ? $categorias_produto : []; ?>
                                <input type="hidden" name="produtos_categorias_json" id="produtos_categorias_json"
                                    value="<?= htmlspecialchars(json_encode(array_values($catsProdConfig), JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">
                                <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center; max-width:440px;">
                                    <input type="text" id="inputNovaCategoriaConfig" maxlength="100"
                                        placeholder="Nova categoria..." style="flex:1 1 180px; margin:0;" />
                                    <button type="button" class="btn btn-info" id="btnAddCategoriaConfig" style="margin:0;">
                                        <i class="bx bx-plus"></i> Adicionar
                                    </button>
                                </div>
                                <div id="listaCategoriasConfig" style="display:flex; flex-wrap:wrap; gap:6px; margin-top:10px; max-width:520px;"></div>
                                <span class="help-inline">Adicione ou remova categorias (inclusive as padrão).</span>
                            </div>
                        </div>

                        <div class="form-actions">
                            <div class="span8">
                                <div class="span9">
                                  <button type="submit" class="button btn btn-primary">
                                  <span class="button__icon"><i class='bx bx-save'></i></span><span class="button__text2">Salvar Alterações</span></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Menu Notificações -->
                    <div id="menu3" class="tab-pane fade">
                        <div class="control-group">
                            <label for="os_notification" class="control-label">Notificação de OS</label>
                            <div class="controls">
                                <select name="os_notification" id="os_notification">
                                    <option value="todos">Notificar a Todos</option>
                                    <option value="cliente" <?= $configuration['os_notification'] == 'cliente' ? 'selected' : ''; ?>>Somente o Cliente</option>
                                    <option value="tecnico" <?= $configuration['os_notification'] == 'tecnico' ? 'selected' : ''; ?>>Somente o Técnico</option>
                                    <option value="emitente" <?= $configuration['os_notification'] == 'emitente' ? 'selected' : ''; ?>>Somente o Emitente</option>
                                    <option value="nenhum" <?= $configuration['os_notification'] == 'nenhum' ? 'selected' : ''; ?>>Não Notificar</option>
                                </select>
                                <span class="help-inline">Selecione a opção de notificação por e-mail no cadastro de OS.</span>
                            </div>
                        </div>
                        <div class="control-group">
                            <label for="email_automatico" class="control-label">Enviar Email Automático</label>
                            <div class="controls">
                                <select name="email_automatico" id="email_automatico">
                                    <option value="1">Ativar</option>
                                    <option value="0" <?= $configuration['email_automatico'] == '0' ? 'selected' : ''; ?>>Desativar</option>
                                </select>
                                <span class="help-inline">Ativar ou Desativar a opção de envio de e-mail automático no cadastro de OS.</span>
                            </div>
                        </div>
                        <div class="control-group">
                            <label for="notifica_whats" class="control-label">Notificação do whatsapp</label>
                            <div class="controls">
                                <textarea rows="5" cols="20" name="notifica_whats" id="notifica_whats" placeholder="Use as tags abaixo para criar seu texto!" style="margin: 0px; width: 606px; height: 86px;"><?php echo $configuration['notifica_whats']; ?></textarea>
                            </div>
                            <div class="span3">
                                <label for="notifica_whats_select">Tags de preenchimento<span class="required"></span></label>
                                <select class="span12" name="notifica_whats_select" id="notifica_whats_select" value="">
                                    <option value="0">Selecione...</option>
                                    <option value="{CLIENTE_NOME}">Nome do Cliente</option>
                                    <option value="{NUMERO_OS}">Número da OS</option>
                                    <option value="{STATUS_OS}">Status da OS</option>
                                    <option value="{VALOR_OS}">Valor da OS</option>
                                    <option value="{DESCRI_PRODUTOS}">Descrição produtos</option>
                                    <option value="{EMITENTE}">Nome emitente</option>
                                    <option value="{TELEFONE_EMITENTE}">Telefone emitente</option>
                                    <option value="{OBS_OS}">Observações</option>
                                    <option value="{DEFEITO_OS}">Defeitos</option>
                                    <option value="{LAUDO_OS}">Laudo</option>
                                    <option value="{DATA_FINAL}">Data Final</option>
                                    <option value="{DATA_INICIAL}">Data Inicial</option>
                                    <option value="{DATA_GARANTIA}">Data da Garantia</option>
                                </select>
                            </div>
                            <span6 class="span10">
                                Para negrito use: *palavra*
                                Para itálico use: _palavra_
                                Para riscado use: ~palavra~
                                </span>
                        </div>

                        <div class="form-actions">
                            <div class="span8">
                                <div class="span9">
                                  <button type="submit" class="button btn btn-primary">
                                  <span class="button__icon"><i class='bx bx-save'></i></span><span class="button__text2">Salvar Alterações</span></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Menu Atualização -->
                    <?php
                    $ghCfg = is_array($github_cfg ?? null) ? $github_cfg : [];
                    $ghSt = is_array($github_status ?? null) ? $github_status : [];
                    $ghHasUpd = ! empty($ghSt['has_update']);
                    $ghChannel = (string) ($ghCfg['github_channel'] ?? 'stable');
                    $ghChannelLabel = (string) ($ghCfg['github_channel_label'] ?? 'Estável');
                    $ghUnlocked = ! empty($ghCfg['github_channels_unlocked']);
                    $ghRelChannel = (string) ($ghSt['release_channel'] ?? 'stable');
                    $ghRelChannelLabel = (string) ($ghSt['release_channel_label'] ?? 'Estável');
                    $ghCurVer = htmlspecialchars((string) $this->config->item('app_version'), ENT_QUOTES, 'UTF-8');
                    ?>
                    <div id="menu4" class="tab-pane fade">
                        <div class="ota-panel">
                            <!-- Card Principal: Atualizações do Sistema (Clean) -->
                            <div class="gh-card<?= $ghHasUpd ? ' has-update' : '' ?>" id="ghUpdateCard">
                                <div class="gh-card-top">
                                    <div class="gh-card-title-group">
                                        <h5 class="gh-card-title">
                                            <span class="gh-brand-icon" aria-hidden="true"><i class="bx bxl-github"></i></span>
                                            <span>Atualizações do Sistema</span>
                                            <span id="otaCurrentVersionBadge" class="ota-badge ota-version-egg" title="Versão instalada">v<?= $ghCurVer ?></span>
                                            <span id="ghActiveChannelWrap"<?= $ghChannel === 'stable' ? ' style="display:none;"' : '' ?>>
                                                <span id="ghActiveChannelBadge" class="ota-badge<?= $ghChannel === 'beta' ? ' ota-badge-beta' : ($ghChannel === 'canary' ? ' ota-badge-canary' : '') ?>"><?= htmlspecialchars($ghChannelLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                            </span>
                                            <span id="ghRelChannelBadge" class="ota-badge<?= $ghRelChannel === 'beta' ? ' ota-badge-beta' : ($ghRelChannel === 'canary' ? ' ota-badge-canary' : '') ?>"<?= ($ghHasUpd && $ghRelChannel !== 'stable') ? '' : ' style="display:none;"' ?>><?= htmlspecialchars($ghRelChannelLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                        </h5>
                                    </div>
                                    <span id="ghStatusPill" class="gh-status-pill<?= $ghHasUpd ? ' is-update' : (! empty($ghSt['error']) ? ' is-err' : (! empty($ghSt['checked_at']) ? ' is-ok' : '')) ?>">
                                        <?php if ($ghHasUpd) : ?>
                                            <i class="bx bx-cloud-download"></i> <?= htmlspecialchars((string) ($ghSt['latest_tag'] ?? ''), ENT_QUOTES, 'UTF-8') ?> disponível
                                        <?php elseif (! empty($ghSt['error'])) : ?>
                                            <i class="bx bx-error-circle"></i> Falha na consulta
                                        <?php elseif (! empty($ghSt['checked_at'])) : ?>
                                            <i class="bx bx-check-circle"></i> Sistema atualizado
                                        <?php else : ?>
                                            <i class="bx bx-info-circle"></i> Aguardando verificação
                                        <?php endif; ?>
                                    </span>
                                </div>

                                <?php if (empty($ota_zip_supported)) : ?>
                                    <div style="margin-bottom:12px;">
                                        <span class="ota-badge ota-badge-err">Extensão ZIP indisponível no PHP</span>
                                    </div>
                                <?php endif; ?>

                                <div id="ghInfoBox" class="gh-info-box<?= ! empty($ghSt['error']) ? ' is-err' : '' ?>">
                                    <?php if ($ghHasUpd) : ?>
                                        <div>
                                            <strong>Nova versão encontrada:</strong> <?= htmlspecialchars((string) ($ghSt['latest_tag'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                            <?php if (! empty($ghSt['published_label'])) : ?>
                                                • <?= htmlspecialchars((string) $ghSt['published_label'], ENT_QUOTES, 'UTF-8') ?>
                                            <?php endif; ?>
                                            <?php if (! empty($ghSt['asset_size_label'])) : ?>
                                                • <?= htmlspecialchars((string) $ghSt['asset_size_label'], ENT_QUOTES, 'UTF-8') ?>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (! empty($ghSt['notes'])) : ?>
                                            <pre class="gh-notes-pre" id="ghNotesPre"><?= htmlspecialchars((string) $ghSt['notes'], ENT_QUOTES, 'UTF-8') ?></pre>
                                        <?php else : ?>
                                            <pre class="gh-notes-pre" id="ghNotesPre" style="display:none;"></pre>
                                        <?php endif; ?>
                                    <?php elseif (! empty($ghSt['error'])) : ?>
                                        <span id="ghInfoMessage"><?= htmlspecialchars((string) $ghSt['error'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <pre class="gh-notes-pre" id="ghNotesPre" style="display:none;"></pre>
                                    <?php elseif (! empty($ghSt['no_releases'])) : ?>
                                        <span id="ghInfoMessage">Nenhuma atualização publicada ainda.</span>
                                        <pre class="gh-notes-pre" id="ghNotesPre" style="display:none;"></pre>
                                    <?php elseif (! empty($ghSt['checked_at'])) : ?>
                                        <span id="ghInfoMessage">Você está na versão mais recente.</span>
                                        <pre class="gh-notes-pre" id="ghNotesPre" style="display:none;"></pre>
                                    <?php else : ?>
                                        <span id="ghInfoMessage">Clique em <strong>Verificar</strong> para buscar novas versões.</span>
                                        <pre class="gh-notes-pre" id="ghNotesPre" style="display:none;"></pre>
                                    <?php endif; ?>
                                </div>

                                <div class="gh-actions-row">
                                    <button
                                        type="button"
                                        id="btnAbrirModalGithub"
                                        class="button btn btn-primary"
                                        <?= ($ghHasUpd && ! empty($ota_zip_supported)) ? '' : 'disabled' ?>
                                        title="<?= empty($ota_zip_supported) ? 'Extensão PHP ZipArchive indisponível' : ($ghHasUpd ? 'Baixar e aplicar a nova versão' : 'Nenhuma nova atualização disponível') ?>">
                                        <span class="button__icon"><i class="bx bx-cloud-download"></i></span>
                                        <span class="button__text2">Atualizar agora</span>
                                    </button>
                                    <button type="button" id="btnGhCheckNow" class="gh-clean-check-btn">
                                        <i class="bx bx-refresh"></i>
                                        <span>Verificar</span>
                                    </button>
                                    <button type="button" id="btnAbrirHistoricoGh" class="button btn btn-inverse">
                                        <span class="button__icon"><i class="bx bx-history"></i></span>
                                        <span class="button__text2">Histórico</span>
                                    </button>
                                    <button type="button" id="btnToggleGhConfig" class="gh-clean-check-btn">
                                        <i class="bx bx-slider-alt"></i>
                                        <span>Avançado</span>
                                    </button>
                                </div>

                                <div id="ghConfigDrawer" class="gh-drawer">
                                    <div class="gh-clean-meta-row">
                                        <div class="gh-clean-meta-items">
                                            <span><i class="bx bxl-github"></i> <strong id="ghRepoSlugLabel"><?= htmlspecialchars((string) ($ghCfg['repo_slug'] ?? 'feliphferreira/mapos-erp'), ENT_QUOTES, 'UTF-8') ?></strong></span>
                                            <span>Branch: <strong id="ghBranchLabel"><?= htmlspecialchars((string) ($ghCfg['github_branch'] ?? 'main'), ENT_QUOTES, 'UTF-8') ?></strong></span>
                                            <span id="ghCheckedAtLabel">Verificado: <?= htmlspecialchars((string) ($ghSt['checked_at_label'] ?? 'Nunca verificado'), ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <a id="ghReleaseLink" class="gh-release-link" href="<?= htmlspecialchars((string) ($ghSt['html_url'] ?? (($ghCfg['repo_url'] ?? 'https://github.com/feliphferreira/mapos-erp') . '/releases')), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                                            <i class="bx bx-link-external"></i>
                                            <span>Ver no GitHub</span>
                                        </a>
                                    </div>

                                    <div class="gh-form-grid">
                                        <div class="gh-field">
                                            <label for="gh_input_user">Usuário GitHub</label>
                                            <input type="text" id="gh_input_user" value="<?= htmlspecialchars((string) ($ghCfg['github_user'] ?? 'feliphferreira'), ENT_QUOTES, 'UTF-8') ?>" placeholder="feliphferreira" autocomplete="off">
                                        </div>
                                        <div class="gh-field">
                                            <label for="gh_input_repo">Repositório</label>
                                            <input type="text" id="gh_input_repo" value="<?= htmlspecialchars((string) ($ghCfg['github_repo'] ?? 'mapos-erp'), ENT_QUOTES, 'UTF-8') ?>" placeholder="mapos-erp" autocomplete="off">
                                        </div>
                                        <div class="gh-field">
                                            <label for="gh_input_branch">Branch</label>
                                            <input type="text" id="gh_input_branch" value="<?= htmlspecialchars((string) ($ghCfg['github_branch'] ?? 'main'), ENT_QUOTES, 'UTF-8') ?>" placeholder="main" autocomplete="off">
                                        </div>
                                        <div class="gh-field is-full">
                                            <label for="gh_input_token">Token de acesso pessoal</label>
                                            <input type="password" id="gh_input_token" value="" placeholder="<?= ! empty($ghCfg['has_token']) ? 'Token salvo — deixe em branco para manter' : 'Opcional para repositórios privados' ?>" autocomplete="new-password">
                                            <div class="gh-token-meta" id="ghTokenMeta"<?= ! empty($ghCfg['has_token']) ? '' : ' style="display:none;"' ?>>
                                                <span><i class="bx bx-lock-alt"></i> Token salvo no banco de dados.</span>
                                                <label style="display:inline-flex; align-items:center; gap:5px; font-weight:600; cursor:pointer;">
                                                    <input type="checkbox" id="gh_clear_token" value="1" style="margin:0;">
                                                    <span>Remover token</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="gh-switch-row">
                                        <label for="gh_input_auto_check">Verificar automaticamente em segundo plano</label>
                                        <input type="checkbox" id="gh_input_auto_check" value="1" <?= ! empty($ghCfg['github_auto_check']) ? 'checked' : '' ?> style="width:18px; height:18px; margin:0; cursor:pointer;">
                                    </div>

                                    <div id="ghChannelsSection" class="gh-channels-box<?= $ghUnlocked ? ' is-unlocked' : '' ?>">
                                        <div class="gh-channels-head">
                                            <span class="gh-channels-title"><i class="bx bx-test-tube"></i> Canais de atualização</span>
                                            <button type="button" id="btnGhLockChannels" class="gh-lock-btn">Ocultar canais de teste</button>
                                        </div>
                                        <div class="gh-channels-grid">
                                            <label class="gh-channel-card<?= $ghChannel === 'stable' ? ' is-selected' : '' ?>" data-ch="stable">
                                                <input type="radio" name="gh_channel_opt" value="stable" <?= $ghChannel === 'stable' ? 'checked' : '' ?>>
                                                <span class="gh-channel-name"><i class="bx bx-shield-alt-2"></i> Estável</span>
                                                <span class="gh-channel-desc">Versões oficiais validadas.</span>
                                            </label>
                                            <label class="gh-channel-card is-beta<?= $ghChannel === 'beta' ? ' is-selected' : '' ?>" data-ch="beta">
                                                <input type="radio" name="gh_channel_opt" value="beta" <?= $ghChannel === 'beta' ? 'checked' : '' ?>>
                                                <span class="gh-channel-name"><i class="bx bx-flask"></i> Beta</span>
                                                <span class="gh-channel-desc">Versões de pré-lançamento.</span>
                                            </label>
                                            <label class="gh-channel-card is-canary<?= $ghChannel === 'canary' ? ' is-selected' : '' ?>" data-ch="canary">
                                                <input type="radio" name="gh_channel_opt" value="canary" <?= $ghChannel === 'canary' ? 'checked' : '' ?>>
                                                <span class="gh-channel-name"><i class="bx bx-rocket"></i> Canary</span>
                                                <span class="gh-channel-desc">Versões experimentais.</span>
                                            </label>
                                        </div>
                                    </div>

                                    <?php $ghBackupsList = is_array($github_backups ?? null) ? $github_backups : []; ?>
                                    <?php if (! empty($ghBackupsList)) : ?>
                                        <details class="gh-backups-details" style="margin-bottom:12px;">
                                            <summary><i class="bx bx-shield-alt-2"></i> Backups pré-atualização salvos: <?= count($ghBackupsList) ?></summary>
                                            <ul class="gh-backups-list">
                                                <?php foreach ($ghBackupsList as $ghBkp) : ?>
                                                    <li class="gh-backups-item">
                                                        <span class="gh-backups-name"><?= htmlspecialchars((string) ($ghBkp['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                                        <span class="gh-backups-meta">
                                                            <span><?= htmlspecialchars((string) ($ghBkp['date_label'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                                            <strong><?= htmlspecialchars((string) ($ghBkp['size_label'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                                                            <a class="btn btn-mini btn-inverse" href="<?= site_url('mapos/baixarBackupGithub/' . rawurlencode((string) ($ghBkp['name'] ?? ''))) ?>">
                                                                <i class="bx bx-download"></i> Baixar
                                                            </a>
                                                        </span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </details>
                                    <?php endif; ?>

                                    <div class="gh-actions-row">
                                        <button type="button" id="btnGhSaveConfig" class="button btn btn-success">
                                            <span class="button__icon"><i class="bx bx-save"></i></span>
                                            <span class="button__text2">Salvar configurações</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <?php if (!empty($ota_result) && is_array($ota_result)) : ?>
                                <?php $otaOk = !empty($ota_result['success']); ?>
                                <div class="ota-result <?= $otaOk ? '' : 'is-error' ?>">
                                    <div class="ota-result-title">
                                        <i class="bx <?= $otaOk ? 'bx-check-circle' : 'bx-error-circle' ?>" style="color: <?= $otaOk ? '#10b981' : '#ef4444' ?>; font-size:18px;"></i>
                                        <span><?= htmlspecialchars((string) ($ota_result['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <div style="font-size:12.5px; opacity:0.9;">
                                        Pacote: <span class="ota-code-inline"><?= htmlspecialchars((string) ($ota_result['zip_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if (! empty($ota_result['backup_file'])) : ?>
                                            • Backup: <a href="<?= site_url('mapos/baixarBackupGithub/' . rawurlencode((string) $ota_result['backup_file'])) ?>" class="ota-code-inline"><?= htmlspecialchars((string) $ota_result['backup_file'], ENT_QUOTES, 'UTF-8') ?></a>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ota-result-stats">
                                        <span class="ota-badge ota-badge-ok">Atualizados: <?= (int) ($ota_result['updated_count'] ?? 0) ?></span>
                                        <span class="ota-badge">Preservados: <?= (int) ($ota_result['preserved_count'] ?? 0) ?></span>
                                        <?php if ((int) ($ota_result['removed_count'] ?? 0) > 0) : ?>
                                            <span class="ota-badge ota-badge-warn">Removidos: <?= (int) $ota_result['removed_count'] ?></span>
                                        <?php endif; ?>
                                        <span class="ota-badge">Ignorados: <?= (int) ($ota_result['ignored_count'] ?? 0) ?></span>
                                        <?php if ((int) ($ota_result['skipped_large_count'] ?? 0) > 0) : ?>
                                            <span class="ota-badge ota-badge-warn">Não suportados pelo limite do servidor: <?= (int) $ota_result['skipped_large_count'] ?></span>
                                        <?php endif; ?>
                                        <?php if ((int) ($ota_result['error_count'] ?? 0) > 0) : ?>
                                            <span class="ota-badge ota-badge-err">Erros: <?= (int) $ota_result['error_count'] ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php
                                        $updSample = isset($ota_result['updated_sample']) && is_array($ota_result['updated_sample']) ? $ota_result['updated_sample'] : [];
                                        $presSample = isset($ota_result['preserved_sample']) && is_array($ota_result['preserved_sample']) ? $ota_result['preserved_sample'] : [];
                                        $remSample = isset($ota_result['removed_sample']) && is_array($ota_result['removed_sample']) ? $ota_result['removed_sample'] : [];
                                        $skipSample = isset($ota_result['skipped_large_sample']) && is_array($ota_result['skipped_large_sample']) ? $ota_result['skipped_large_sample'] : [];
                                        $errSample = isset($ota_result['errors']) && is_array($ota_result['errors']) ? $ota_result['errors'] : [];
                                    ?>
                                    <?php if (!empty($updSample) || !empty($presSample) || !empty($remSample) || !empty($skipSample) || !empty($errSample)) : ?>
                                        <details>
                                            <summary>Ver detalhes dos arquivos processados</summary>
                                            <?php if (!empty($updSample)) : ?>
                                                <div style="margin-top:8px; font-weight:600;">Atualizados (amostra de até <?= count($updSample) ?>):</div>
                                                <ul class="ota-sample-list">
                                                    <?php foreach ($updSample as $item) : ?>
                                                        <li><?= htmlspecialchars((string) $item, ENT_QUOTES, 'UTF-8') ?></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                            <?php if (!empty($presSample)) : ?>
                                                <div style="margin-top:8px; font-weight:600;">Preservados por segurança (amostra de até <?= count($presSample) ?>):</div>
                                                <ul class="ota-sample-list">
                                                    <?php foreach ($presSample as $item) : ?>
                                                        <li><?= htmlspecialchars((string) $item, ENT_QUOTES, 'UTF-8') ?></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                            <?php if (!empty($remSample)) : ?>
                                                <div style="margin-top:8px; font-weight:600;">Removidos na limpeza (amostra de até <?= count($remSample) ?>):</div>
                                                <ul class="ota-sample-list">
                                                    <?php foreach ($remSample as $item) : ?>
                                                        <li><?= htmlspecialchars((string) $item, ENT_QUOTES, 'UTF-8') ?></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                            <?php if (!empty($skipSample)) : ?>
                                                <div style="margin-top:8px; font-weight:600; color:#d97706;">Não suportados pelo limite de tamanho do servidor:</div>
                                                <ul class="ota-sample-list">
                                                    <?php foreach ($skipSample as $item) : ?>
                                                        <li><?= htmlspecialchars((string) $item, ENT_QUOTES, 'UTF-8') ?></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                            <?php if (!empty($errSample)) : ?>
                                                <div style="margin-top:8px; font-weight:600; color:#ef4444;">Erros registrados:</div>
                                                <ul class="ota-sample-list">
                                                    <?php foreach ($errSample as $item) : ?>
                                                        <li><?= htmlspecialchars((string) $item, ENT_QUOTES, 'UTF-8') ?></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                        </details>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <div class="ota-grid">
                                <div class="ota-card">
                                    <div>
                                        <h5 class="ota-card-title">
                                            <i class="bx bx-package"></i>
                                            <span>Pacote ZIP</span>
                                        </h5>
                                        <p class="ota-card-desc">
                                            Instale uma atualização manualmente usando um arquivo <span class="ota-code-inline">.zip</span>.
                                        </p>
                                    </div>
                                    <div class="ota-card-actions">
                                        <button
                                            href="#modal-atualizar-zip"
                                            data-toggle="modal"
                                            type="button"
                                            class="button btn btn-inverse"
                                            <?= empty($ota_zip_supported) ? 'disabled title="Extensão PHP ZipArchive indisponível"' : '' ?>>
                                            <span class="button__icon"><i class="bx bx-upload"></i></span>
                                            <span class="button__text2">Enviar ZIP</span>
                                        </button>
                                    </div>
                                </div>

                                <div class="ota-card">
                                    <div>
                                        <h5 class="ota-card-title">
                                            <i class="bx bx-data"></i>
                                            <span>Banco de Dados</span>
                                        </h5>
                                        <p class="ota-card-desc">
                                            Aplique atualizações pendentes na estrutura do banco de dados.
                                        </p>
                                    </div>
                                    <div class="ota-card-actions">
                                        <button href="#modal-confirmabanco" data-toggle="modal" type="button" class="button btn btn-warning">
                                            <span class="button__icon"><i class="bx bx-sync"></i></span>
                                            <span class="button__text2">Atualizar Banco</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Menu Backup Automático & Extensão Chrome -->
                    <?php
                    $bkpCfg = is_array($backup_auto_cfg ?? null) ? $backup_auto_cfg : [];
                    $bkpHist = is_array($backup_auto_historico ?? null) ? $backup_auto_historico : [];
                    $bkpAtivo = ! empty($bkpCfg['ativo']);
                    $bkpFreq = (string) ($bkpCfg['frequencia'] ?? 'diario');
                    $bkpSubpasta = (string) ($bkpCfg['subpasta_padrao'] ?? 'MapOS-Backups');
                    $bkpOrgMes = ! isset($bkpCfg['organizar_por_mes']) || ! empty($bkpCfg['organizar_por_mes']);
                    $bkpAlertaHoras = isset($bkpCfg['alerta_sem_backup_horas']) ? (int) $bkpCfg['alerta_sem_backup_horas'] : 48;
                    $bkpRetencaoQtd = isset($bkpCfg['retencao_qtd']) ? (int) $bkpCfg['retencao_qtd'] : 30;
                    $bkpLimparAntigos = ! empty($bkpCfg['limpar_antigos_ext']);
                    $bkpLojasLista = is_array($backup_multilojas_lista ?? null) ? $backup_multilojas_lista : [];
                    $bkpUltimoEm = ! empty($bkpCfg['ultimo_backup_em']) ? date('d/m/Y H:i', strtotime((string) $bkpCfg['ultimo_backup_em'])) : 'Nunca realizado';
                    $bkpZipOk = ! empty($backup_zip_supported);
                    ?>
                    <div id="menuBackup" class="tab-pane fade">
                        <div class="ota-shell bkp-auto-shell">
                            <div class="ota-card bkp-hero-card">
                                <div class="gh-clean-top">
                                    <div class="gh-clean-title-group">
                                        <span class="gh-brand-icon bkp-brand-icon" aria-hidden="true"><i class="bx bx-cloud-download"></i></span>
                                        <div>
                                            <h4 class="gh-clean-title">Backup Automático no Navegador</h4>
                                            <div class="gh-clean-sub">Salva cópias do banco em uma pasta fixa dentro de Downloads sem perguntar onde guardar.</div>
                                        </div>
                                    </div>
                                    <span id="bkpExtStatusBadge" class="bkp-status-pill is-off">
                                        <i class="bx bx-x-circle"></i>
                                        <span>Extensão não detectada</span>
                                    </span>
                                </div>

                                <?php $bkpColsClass = count($bkpLojasLista) > 1 ? 'is-cols-4' : 'is-cols-3'; ?>
                                <div class="bkp-action-grid <?= $bkpColsClass ?>">
                                    <a href="<?= site_url('mapos/baixarExtensaoBackup') ?>"
                                       class="button btn btn-primary"
                                       <?= ! $bkpZipOk ? 'aria-disabled="true" onclick="return false;" style="opacity:.45;cursor:not-allowed;"' : '' ?>>
                                        <span class="button__icon"><i class="bx bxl-chrome"></i></span>
                                        <span class="button__text2">Baixar Extensão</span>
                                    </a>
                                    <button type="button" id="btnBkpTestarAgora" class="button btn btn-success">
                                        <span class="button__icon"><i class="bx bx-play-circle"></i></span>
                                        <span class="button__text2">Testar Backup Agora</span>
                                    </button>
                                    <a href="<?= site_url('mapos/backupAutoDownload?origem=manual') ?>" id="btnBkpManualLink" class="button btn btn-inverse">
                                        <span class="button__icon"><i class="bx bx-download"></i></span>
                                        <span class="button__text2">Backup Manual</span>
                                    </a>
                                    <?php if (count($bkpLojasLista) > 1) : ?>
                                        <button type="button" id="btnBkpTodasLojas" class="button btn btn-info">
                                            <span class="button__icon"><i class="bx bx-buildings"></i></span>
                                            <span class="button__text2">Backup de Todas as Lojas</span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <div id="bkpBatchStatus" class="bkp-batch-status" style="display:none;"></div>

                                <details class="bkp-install-guide">
                                    <summary><i class="bx bx-help-circle"></i> Como instalar a extensão no Chrome ou Edge</summary>
                                    <ol class="bkp-guide-steps">
                                        <li>Clique em <strong>Baixar Extensão</strong> e extraia o arquivo <span class="ota-code-inline">.zip</span> em uma pasta fixa no computador.</li>
                                        <li>Abra o gerenciador de extensões digitando <span class="ota-code-inline">chrome://extensions</span> <button type="button" class="bkp-copy-btn" data-copy="chrome://extensions">Copiar</button> ou <span class="ota-code-inline">edge://extensions</span>.</li>
                                        <li>Ative a chave <strong>Modo do desenvolvedor</strong> no canto superior direito.</li>
                                        <li>Clique em <strong>Carregar sem compactação</strong> e selecione a pasta extraída.</li>
                                        <li>Atualize esta página e clique em <strong>Testar Backup Agora</strong>.</li>
                                        <li>Se o navegador ainda perguntar onde salvar, desative <strong>Perguntar onde salvar cada arquivo antes de fazer download</strong> em <span class="ota-code-inline">chrome://settings/downloads</span> <button type="button" class="bkp-copy-btn" data-copy="chrome://settings/downloads">Copiar</button> <button type="button" class="bkp-copy-btn" id="btnBkpOpenDlSettings" style="display:none;">Abrir</button>.</li>
                                    </ol>
                                </details>
                            </div>

                            <div class="ota-grid">
                                <div class="ota-card bkp-cfg-card">
                                    <div>
                                        <h5 class="ota-card-title">
                                            <i class="bx bx-slider-alt"></i>
                                            <span>Agendamento e Pasta</span>
                                        </h5>
                                        <div class="bkp-form-stack">
                                            <label class="bkp-switch-row">
                                                <input type="checkbox" id="bkpAutoAtivo" <?= $bkpAtivo ? 'checked' : '' ?> />
                                                <span>Disparar backup automaticamente com a extensão ativa</span>
                                            </label>
                                            <div class="bkp-field-pair">
                                                <label class="bkp-field">
                                                    <span>Frequência</span>
                                                    <select id="bkpAutoFreq">
                                                        <option value="diario" <?= $bkpFreq === 'diario' ? 'selected' : '' ?>>Diário</option>
                                                        <option value="12h" <?= $bkpFreq === '12h' ? 'selected' : '' ?>>A cada 12 horas</option>
                                                        <option value="6h" <?= $bkpFreq === '6h' ? 'selected' : '' ?>>A cada 6 horas</option>
                                                        <option value="semanal" <?= $bkpFreq === 'semanal' ? 'selected' : '' ?>>Semanal</option>
                                                        <option value="manual" <?= $bkpFreq === 'manual' ? 'selected' : '' ?>>Somente manual</option>
                                                    </select>
                                                </label>
                                                <label class="bkp-field">
                                                    <span>Subpasta em Downloads</span>
                                                    <input type="text" id="bkpAutoSubpasta" maxlength="80" value="<?= htmlspecialchars($bkpSubpasta, ENT_QUOTES, 'UTF-8') ?>" placeholder="MapOS-Backups" />
                                                </label>
                                            </div>
                                            <label class="bkp-switch-row">
                                                <input type="checkbox" id="bkpAutoOrgMes" <?= $bkpOrgMes ? 'checked' : '' ?> />
                                                <span>Organizar automaticamente por loja e mês</span>
                                            </label>
                                            <div class="bkp-field-pair">
                                                <label class="bkp-field">
                                                    <span>Alerta sem backup</span>
                                                    <select id="bkpAlertaHoras">
                                                        <option value="0" <?= $bkpAlertaHoras === 0 ? 'selected' : '' ?>>Desligado</option>
                                                        <option value="48" <?= $bkpAlertaHoras === 48 ? 'selected' : '' ?>>Após 48 horas</option>
                                                        <option value="168" <?= $bkpAlertaHoras === 168 ? 'selected' : '' ?>>Após 7 dias</option>
                                                        <option value="336" <?= $bkpAlertaHoras === 336 ? 'selected' : '' ?>>Após 14 dias</option>
                                                    </select>
                                                </label>
                                                <label class="bkp-field">
                                                    <span>Retenção na extensão</span>
                                                    <select id="bkpRetencaoQtd">
                                                        <option value="0" <?= $bkpRetencaoQtd === 0 ? 'selected' : '' ?>>Manter todos</option>
                                                        <option value="10" <?= $bkpRetencaoQtd === 10 ? 'selected' : '' ?>>Últimos 10</option>
                                                        <option value="20" <?= $bkpRetencaoQtd === 20 ? 'selected' : '' ?>>Últimos 20</option>
                                                        <option value="30" <?= $bkpRetencaoQtd === 30 ? 'selected' : '' ?>>Últimos 30</option>
                                                        <option value="60" <?= $bkpRetencaoQtd === 60 ? 'selected' : '' ?>>Últimos 60</option>
                                                    </select>
                                                </label>
                                            </div>
                                            <label class="bkp-switch-row">
                                                <input type="checkbox" id="bkpLimparAntigos" <?= $bkpLimparAntigos ? 'checked' : '' ?> />
                                                <span>Apagar backups antigos excedentes pela extensão</span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="ota-card-actions">
                                        <button type="button" id="btnBkpSalvarCfg" class="button btn btn-primary">
                                            <span class="button__icon"><i class="bx bx-save"></i></span>
                                            <span class="button__text2">Salvar Preferências</span>
                                        </button>
                                    </div>
                                </div>

                                <div class="ota-card bkp-hist-card">
                                    <div>
                                        <h5 class="ota-card-title">
                                            <i class="bx bx-history"></i>
                                            <span>Histórico Recente</span>
                                        </h5>
                                        <p class="ota-card-desc">Último backup: <strong id="bkpUltimoTxt"><?= htmlspecialchars($bkpUltimoEm, ENT_QUOTES, 'UTF-8') ?></strong></p>
                                        <div id="bkpHistLista" class="bkp-hist-list">
                                            <?php if (empty($bkpHist)) : ?>
                                                <div class="bkp-hist-empty">Nenhum backup disparado por esta aba ainda.</div>
                                            <?php else : ?>
                                                <?php foreach (array_slice($bkpHist, 0, 6) as $hi) : ?>
                                                    <div class="bkp-hist-item">
                                                        <strong><?= htmlspecialchars((string) ($hi['arquivo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                                                        <span><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) ($hi['em'] ?? 'now'))), ENT_QUOTES, 'UTF-8') ?> • <?= (int) ($hi['tamanho_kb'] ?? 0) ?> KB • <?= htmlspecialchars((string) ($hi['origem'] ?? 'manual'), ENT_QUOTES, 'UTF-8') ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Menu OS -->
                    <div id="menu5" class="tab-pane fade">
                        <div class="control-group">
                            <div class="span8" style="margin-left: 3em;">
                                <label for="control_2vias" class="control-label">Controle de Impressão em 2 Vias</label>
                                <div class="controls">
                                    <select name="control_2vias" id="control_2vias">
                                        <option value="1">Ativar</option>
                                        <option value="0" <?= $configuration['control_2vias'] == '0' ? 'selected' : ''; ?>>Desativar</option>
                                    </select>
                                    <span class="help-inline">Ativar ou desativar impressão de OS em 2 vias.</span>
                                </div>
                            </div>
                            <div class="span8 cfg-status-section">
                                <style>
                                    .cfg-status-section {
                                        margin-left: 3em;
                                        max-width: 100%;
                                        box-sizing: border-box;
                                    }
                                    .cfg-status-block + .cfg-status-block {
                                        margin-top: 18px;
                                        padding-top: 14px;
                                        border-top: 1px dashed rgba(148, 163, 184, 0.4);
                                    }
                                    .cfg-status-section label.control-label {
                                        float: none !important;
                                        width: auto !important;
                                        text-align: left !important;
                                        padding-top: 0 !important;
                                        display: block !important;
                                        margin: 0 0 4px !important;
                                        font-weight: 700;
                                    }
                                    .cfg-status-desc {
                                        display: block;
                                        font-size: 12.5px;
                                        line-height: 1.45;
                                        margin: 0 0 10px;
                                        color: #475569;
                                    }
                                    .cfg-status-grid {
                                        display: grid;
                                        grid-template-columns: repeat(3, minmax(0, 1fr));
                                        gap: 8px;
                                        width: 100%;
                                        max-width: 660px;
                                        box-sizing: border-box;
                                    }
                                    .cfg-status-item {
                                        display: flex !important;
                                        align-items: center;
                                        gap: 8px;
                                        margin: 0 !important;
                                        padding: 8px 11px !important;
                                        border-radius: 8px;
                                        border: 1px solid #cbd5e1;
                                        background: #f8fafc;
                                        cursor: pointer;
                                        font-size: 13px;
                                        font-weight: 600;
                                        color: #1e293b;
                                        min-width: 0;
                                        box-sizing: border-box;
                                        transition: border-color 0.15s ease, background-color 0.15s ease;
                                    }
                                    .cfg-status-item:hover {
                                        border-color: #3b82f6;
                                        background: #eff6ff;
                                    }
                                    .cfg-status-item input[type="checkbox"] {
                                        margin: 0 !important;
                                        flex: 0 0 auto;
                                    }
                                    .cfg-status-item .lbl {
                                        line-height: 1.25;
                                        word-break: break-word;
                                    }
                                    html.mapos-theme-dark .cfg-status-desc {
                                        color: #94a3b8;
                                    }
                                    html.mapos-theme-dark .cfg-status-item {
                                        background: #1a2033;
                                        border-color: #334155;
                                        color: #e2e8f0;
                                    }
                                    html.mapos-theme-dark .cfg-status-item:hover {
                                        background: #232c44;
                                        border-color: #60a5fa;
                                    }
                                    @media (max-width: 680px) {
                                        .cfg-status-section {
                                            margin-left: 0 !important;
                                            padding: 0 4px;
                                        }
                                        .cfg-status-grid {
                                            grid-template-columns: repeat(2, minmax(0, 1fr));
                                        }
                                    }
                                    @media (max-width: 420px) {
                                        .cfg-status-grid {
                                            grid-template-columns: minmax(0, 1fr);
                                        }
                                    }
                                </style>
                                <?php
                                $todosStatusCfg = MY_Controller::getTodosStatusSistema();
                                $statusAtivosCfg = $configuration['os_status_list_array'] ?? $todosStatusCfg;
                                $vendasStatusAtivosCfg = $configuration['vendas_status_list_array'] ?? $statusAtivosCfg;
                                ?>
                                <div class="cfg-status-block">
                                    <label class="control-label">Status Ativos de Ordens de Serviço</label>
                                    <span class="cfg-status-desc">Apenas os status marcados aparecerão na listagem padrão, filtros, formulários de O.S., Agenda, Relatório de O.S. e painel.</span>
                                    <div class="cfg-status-grid">
                                        <?php foreach ($todosStatusCfg as $stCfg) : ?>
                                            <label class="cfg-status-item">
                                                <input <?= in_array($stCfg, $statusAtivosCfg, true) ? 'checked' : ''; ?> name="os_status_list[]" class="marcar" type="checkbox" value="<?= htmlspecialchars($stCfg, ENT_QUOTES, 'UTF-8'); ?>">
                                                <span class="lbl"><?= htmlspecialchars($stCfg, ENT_QUOTES, 'UTF-8'); ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="cfg-status-block">
                                    <label class="control-label">Status Ativos de Vendas</label>
                                    <span class="cfg-status-desc">Apenas os status marcados aparecerão na listagem padrão, filtros, formulários de Vendas, Relatório de Vendas e painel.</span>
                                    <div class="cfg-status-grid">
                                        <?php foreach ($todosStatusCfg as $stCfg) : ?>
                                            <label class="cfg-status-item">
                                                <input <?= in_array($stCfg, $vendasStatusAtivosCfg, true) ? 'checked' : ''; ?> name="vendas_status_list[]" class="marcar" type="checkbox" value="<?= htmlspecialchars($stCfg, ENT_QUOTES, 'UTF-8'); ?>">
                                                <span class="lbl"><?= htmlspecialchars($stCfg, ENT_QUOTES, 'UTF-8'); ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="span8">
                                <label for="imprmirAnexos" class="control-label">Imprimir Anexos na A4?</label>
                                <div class="controls">
                                    <select name="imprmirAnexos" id="imprmirAnexos">
                                        <option value="true">Sim</option>
                                        <option value="false" <?= !filter_var($_ENV['IMPRIMIR_ANEXOS'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'selected' : ''; ?>>Não</option>
                                    </select>
                                    <span class="help-inline">Gostaria de imprimir os Anexos na impressão A4?</span>
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <div class="span8">
                                <div class="span9">
                                  <button type="submit" class="button btn btn-primary">
                                  <span class="button__icon"><i class='bx bx-save'></i></span><span class="button__text2">Salvar Alterações</span></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Menu API -->
                    <div id="menu6" class="tab-pane fade">
                        <div class="control-group">
                            <label for="apiEnabled" class="control-label">Ativar acesso à API</label>
                            <div class="controls">
                                <select name="apiEnabled" id="apiEnabled">
                                    <option value="true">Ativar</option>
                                    <option value="false" <?= !filter_var($_ENV['API_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'selected' : ''; ?>>Desativar</option>
                                </select>
                                <span class="help-inline">Ativar ou desativar acesso à API.</span>
                            </div>
                        </div>
                        <div class="control-group">
                            <label for="btnCopiarUrlApi" class="control-label">URL API</label>
                            <div class="controls">
                                <?php $apiUrlFull = rtrim((string) ($_ENV['APP_BASEURL'] ?? base_url()), '/') . '/index.php/api/v1'; ?>
                                <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 8px; max-width: 100%;">
                                    <span id="urlApi" style="word-break: break-all; font-family: monospace; font-size: 13px;"><?= htmlspecialchars($apiUrlFull, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <button type="button" id="btnCopiarUrlApi" class="btn btn-mini btn-info" onclick="(function(){ var txt = document.getElementById('urlApi') ? document.getElementById('urlApi').textContent.trim() : ''; if(!txt) return; var ok = function(){ if(window.showMaposToast){ window.showMaposToast('URL da API copiada!', 'success', 2000); } }; if(navigator.clipboard && navigator.clipboard.writeText){ navigator.clipboard.writeText(txt).then(ok).catch(function(){}); } else { var ta = document.createElement('textarea'); ta.value = txt; ta.style.position = 'fixed'; ta.style.opacity = '0'; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); ok(); } catch(e){} document.body.removeChild(ta); } })();">
                                        <i class="bx bx-copy"></i> Copiar URL
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="control-group">
                            <label for="apiExpireTime" class="control-label">Tempo de expiração</label>
                            <div class="controls">
                                <select name="apiExpireTime" id="apiExpireTime">
                                    <option value="60" <?= $_ENV['API_TOKEN_EXPIRE_TIME'] == 60 ? 'selected' : '' ?>>1 minuto</option>
                                    <option value="3600" <?= $_ENV['API_TOKEN_EXPIRE_TIME'] == 3600 ? 'selected' : '' ?>>1 hora</option>
                                    <option value="86400" <?= $_ENV['API_TOKEN_EXPIRE_TIME'] == 86400 ? 'selected' : '' ?>>1 dia</option>
                                    <option value="604800" <?= $_ENV['API_TOKEN_EXPIRE_TIME'] == 604800 ? 'selected' : '' ?>>1 semana</option>
                                    <option value="2592000" <?= $_ENV['API_TOKEN_EXPIRE_TIME'] == 2592000 ? 'selected' : '' ?>>1 mês</option>
                                </select>
                                <span class="help-inline">Tempo de duração da sessão na API.</span>
                            </div>
                        </div>
                        <div class="control-group">
                            <label for="resetJwtToken" class="control-label">Resetar token JWT</label>
                            <div class="controls">
                                <select name="resetJwtToken" id="resetJwtToken">
                                    <option value="nao" selected>Não</option>
                                    <option value="sim">Sim</option>
                                </select>
                                <span class="help-inline">Gerar um novo token JWT.</span>
                            </div>
                        </div>

                        <div class="form-actions">
                            <div class="span8">
                                <div class="span9">
                                  <button type="submit" class="button btn btn-primary">
                                  <span class="button__icon"><i class='bx bx-save'></i></span><span class="button__text2">Salvar Alterações</span></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Menu E-mail -->
                    <div id="menu7" class="tab-pane fade">
                        <div class="control-group">
                            <label for="EMAIL_PROTOCOL" class="control-label">Protocolo de E-mail</label>
                            <div class="controls">
                                <input type="text" name="EMAIL_PROTOCOL" value="<?= $_ENV['EMAIL_PROTOCOL'] ?>" id="EMAIL_PROTOCOL">
                                <span class="help-inline">Informe o protocolo que será utilizado</span>
                            </div>
                        </div>
                        <div class="control-group">
                            <label for="EMAIL_SMTP_HOST" class="control-label">Endereço do Host</label>
                            <div class="controls">
                                <input type="text" name="EMAIL_SMTP_HOST" value="<?= $_ENV['EMAIL_SMTP_HOST'] ?>" id="EMAIL_SMTP_HOST">
                                <span class="help-inline">Informe o endereço do host</span>
                            </div>
                        </div>
                        <div class="control-group">
                            <label for="EMAIL_SMTP_CRYPTO" class="control-label">Tipo de criptografia</label>
                            <div class="controls">
                                <select name="EMAIL_SMTP_CRYPTO" id="EMAIL_SMTP_CRYPTO">
                                    <option value="tls" <?= $_ENV['EMAIL_SMTP_CRYPTO'] == 'tls' ? 'selected' : ''; ?>>tls</option>
                                    <option value="ssl" <?= $_ENV['EMAIL_SMTP_CRYPTO'] == 'ssl' ? 'selected' : ''; ?>>ssl</option>
                                </select>
                                <span class="help-inline">Tipo de criptografia que será utilizada.</span>
                            </div>
                        </div>
                        <div class="control-group">
                            <label for="EMAIL_SMTP_PORT" class="control-label">Porta</label>
                            <div class="controls">
                                <input type="text" name="EMAIL_SMTP_PORT" value="<?= $_ENV['EMAIL_SMTP_PORT'] ?>" id="EMAIL_SMTP_PORT">
                                <span class="help-inline">Informe a porta que será utilizada.</span>
                            </div>
                        </div>
                        <div class="control-group">
                            <label for="EMAIL_SMTP_USER" class="control-label">Usuário</label>
                            <div class="controls">
                                <input type="text" name="EMAIL_SMTP_USER" value="<?= $_ENV['EMAIL_SMTP_USER'] ?>" id="EMAIL_SMTP_USER">
                                <span class="help-inline">Informe nome de usuáriodo e-mail.</span>
                            </div>
                        </div>
                        <div class="control-group">
                            <label for="EMAIL_SMTP_PASS" class="control-label">Senha</label>
                            <div class="controls">
                                <input type="password" name="EMAIL_SMTP_PASS" value="<?= $_ENV['EMAIL_SMTP_PASS'] ?>" id="EMAIL_SMTP_PASS">
                                <span class="help-inline">Informe a senha do e-mail.</span>
                            </div>
                        </div>

                        <div class="form-actions">
                            <div class="span8">
                                <div class="span9">
                                  <button type="submit" class="button btn btn-primary">
                                  <span class="button__icon"><i class='bx bx-save'></i></span><span class="button__text2">Salvar Alterações</span></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Menu Site e Roteamento -->
                    <?php
                    $vCfg = isset($vit_config) && is_array($vit_config) ? $vit_config : [];
                    $vDiag = isset($vit_diagnostico) && is_array($vit_diagnostico) ? $vit_diagnostico : [];
                    $vUrlPub = (string) ($vit_url_publica ?? site_url('loja'));
                    $rawHostCfg = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
                    if ($rawHostCfg === '' || ! preg_match('/^[a-zA-Z0-9.\-]+(:\d+)?$/', $rawHostCfg)) {
                        $rawHostCfg = (string) ($vDiag['host_atual'] ?: ($vCfg['dominio_principal'] ?? 'sitedousuario.com'));
                    }
                    $hostShow = preg_replace('/^www\./i', '', $rawHostCfg);
                    $schemeShow = ! empty($vDiag['https_ativo']) ? 'https' : 'http';
                    $prefixShow = $schemeShow . '://' . $hostShow . (! empty($vDiag['urls_limpas_htaccess']) && (! isset($vCfg['urls_amigaveis']) || ! empty($vCfg['urls_amigaveis'])) ? '' : '/index.php');
                    $isSubCfg = (($vDiag['tipo'] ?? '') === 'gratuita' || ! empty($vDiag['ja_em_subdominio']));
                    $domLimpoCfg = preg_replace('/^(www|painel|loja|app)\./', '', preg_replace('/:\d+$/', '', $hostShow));
                    ?>
                    <div id="menu8" class="tab-pane fade">
                        <input type="hidden" name="vit_routing_submitted" value="1">
                        <div class="cfg-site-wrap">
                            <div class="cfg-site-summary">
                                <div class="cfg-site-url-block">
                                    <div class="cfg-site-url-row">
                                        <strong>Endereço da Vitrine:</strong>
                                        <code id="cfgVitPublicUrl"><?= htmlspecialchars($vUrlPub, ENT_QUOTES, 'UTF-8') ?></code>
                                        <span class="ota-badge <?= ($vDiag['tipo'] ?? '') === 'gratuita' ? '' : 'ota-badge-ok' ?>">
                                            <?= htmlspecialchars((string) ($vDiag['titulo'] ?? 'Ambiente Detectado'), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <button type="button" class="cfg-help-tip" data-help="<?= htmlspecialchars((string) ($vDiag['resumo'] ?? 'Configure se o sistema ou a loja abre no endereço principal.'), ENT_QUOTES, 'UTF-8') ?>" aria-label="Ajuda sobre ambiente">?</button>
                                    </div>
                                </div>
                                <div class="cfg-actions-row">
                                    <a href="<?= htmlspecialchars($vUrlPub, ENT_QUOTES, 'UTF-8') ?>" id="cfgVitOpenLink" target="_blank" rel="noopener" class="button btn btn-info">
                                        <span class="button__icon"><i class="bx bx-link-external"></i></span>
                                        <span class="button__text2">Abrir Vitrine</span>
                                    </a>
                                    <a href="<?= site_url('vitrine_admin') ?>" class="button btn btn-primary">
                                        <span class="button__icon"><i class="bx bx-shopping-bag"></i></span>
                                        <span class="button__text2">Painel da Vitrine</span>
                                    </a>
                                </div>
                            </div>

                            <div class="cfg-mode-grid">
                                <label class="cfg-mode-card <?= ($vCfg['routing_mode'] ?? 'erp_root') === 'erp_root' ? 'is-selected' : '' ?>">
                                    <input type="radio" name="vit_routing_mode" value="erp_root" <?= ($vCfg['routing_mode'] ?? 'erp_root') === 'erp_root' ? 'checked' : '' ?> style="margin-top:3px;">
                                    <div style="min-width:0; flex:1 1 auto;">
                                        <strong style="display:inline-flex; align-items:center; gap:6px;">
                                            Sistema na Raiz
                                            <button type="button" class="cfg-help-tip" data-help="Mantém o ERP no endereço principal e abre a loja online em /loja ou subdomínio configurado." aria-label="Ajuda Modo Sistema na Raiz">?</button>
                                        </strong>
                                        <div style="font-size:12px; opacity:.8; margin-top:3px;">Vitrine acessível em <code>/loja</code></div>
                                    </div>
                                </label>
                                <label class="cfg-mode-card <?= ($vCfg['routing_mode'] ?? 'erp_root') === 'vitrine_root' ? 'is-selected' : '' ?>">
                                    <input type="radio" name="vit_routing_mode" value="vitrine_root" <?= ($vCfg['routing_mode'] ?? 'erp_root') === 'vitrine_root' ? 'checked' : '' ?> style="margin-top:3px;">
                                    <div style="min-width:0; flex:1 1 auto;">
                                        <strong style="display:inline-flex; align-items:center; gap:6px;">
                                            Vitrine na Raiz
                                            <button type="button" class="cfg-help-tip" data-help="Visitantes do endereço principal veem direto a loja online; o acesso do sistema fica em /painel ou /login." aria-label="Ajuda Modo Vitrine na Raiz">?</button>
                                        </strong>
                                        <div style="font-size:12px; opacity:.8; margin-top:3px;">Sistema acessível em <code>/painel</code></div>
                                    </div>
                                </label>
                            </div>

                            <div class="cfg-inline-bar">
                                <label class="cfg-check-pill">
                                    <input type="checkbox" name="vit_urls_amigaveis" id="cfgVitUrlsAmigaveis" value="1" <?= ! isset($vCfg['urls_amigaveis']) || ! empty($vCfg['urls_amigaveis']) ? 'checked' : '' ?>>
                                    <span>URLs limpas sem /index.php</span>
                                    <button type="button" class="cfg-help-tip" data-help="Exibe links curtos como /loja em vez de /index.php/loja quando o módulo rewrite do .htaccess estiver ativo." aria-label="Ajuda URLs limpas">?</button>
                                </label>

                                <div class="cfg-actions-row">
                                    <?php if (empty($vDiag['urls_limpas_htaccess'])) : ?>
                                        <button type="button" class="button btn btn-warning" id="cfgVitAtivarHtaccessBtn">
                                            <span class="button__icon"><i class="bx bx-wrench"></i></span>
                                            <span class="button__text2">Ativar no .htaccess</span>
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="button btn btn-success" id="cfgVitSaveRoutingBtn">
                                        <span class="button__icon"><i class="bx bx-save"></i></span>
                                        <span class="button__text2">Salvar Roteamento</span>
                                    </button>
                                </div>
                            </div>

                            <details class="cfg-details">
                                <summary>
                                    <span style="display:inline-flex; align-items:center; gap:6px;">
                                        <i class="bx bx-sitemap"></i> Subdomínios Dedicados
                                        <button type="button" class="cfg-help-tip" data-help="Opcional para domínio próprio. Em hospedagens gratuitas como free.nf ou rf.gd, mantenha em branco para usar /loja e /painel na mesma pasta." aria-label="Ajuda Subdomínios">?</button>
                                    </span>
                                </summary>
                                <div class="cfg-details-body">
                                    <div class="cfg-actions-row">
                                        <button type="button" class="button btn btn-info" id="cfgVitClearSubsBtn">
                                            <span class="button__icon"><i class="bx bx-folder-open"></i></span>
                                            <span class="button__text2">Usar Mesmo Endereço</span>
                                        </button>
                                        <?php if (! $isSubCfg) : ?>
                                            <button type="button" class="button btn btn-primary" id="cfgVitFillSubsBtn" data-dom="<?= htmlspecialchars($domLimpoCfg ?: 'sitedousuario.com', ENT_QUOTES, 'UTF-8') ?>">
                                                <span class="button__icon"><i class="bx bx-globe"></i></span>
                                                <span class="button__text2">Preencher painel. e loja.</span>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cfg-fields-3">
                                        <div class="cfg-field">
                                            <label>
                                                Domínio Principal
                                                <button type="button" class="cfg-help-tip" data-help="Seu domínio ou subdomínio base sem http://." aria-label="Ajuda Domínio Principal">?</button>
                                            </label>
                                            <input type="text" name="vit_dominio_principal" id="cfgVitDomPrincipal" placeholder="Ex: minhaloja.com.br" value="<?= htmlspecialchars((string) ($vCfg['dominio_principal'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                        <div class="cfg-field">
                                            <label>
                                                Subdomínio do Painel
                                                <button type="button" class="cfg-help-tip" data-help="Ex: painel.minhaloja.com.br apontando para a mesma pasta htdocs. Deixe vazio para usar /painel." aria-label="Ajuda Subdomínio Painel">?</button>
                                            </label>
                                            <input type="text" name="vit_subdominio_painel" id="cfgVitSubPainel" placeholder="Em branco para /painel" value="<?= htmlspecialchars((string) ($vCfg['subdominio_painel'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                        <div class="cfg-field">
                                            <label>
                                                Subdomínio da Vitrine
                                                <button type="button" class="cfg-help-tip" data-help="Ex: loja.minhaloja.com.br apontando para a mesma pasta htdocs. Deixe vazio para usar /loja." aria-label="Ajuda Subdomínio Vitrine">?</button>
                                            </label>
                                            <input type="text" name="vit_subdominio_loja" id="cfgVitSubLoja" placeholder="Em branco para /loja" value="<?= htmlspecialchars((string) ($vCfg['subdominio_loja'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                    </div>
                                    <label class="cfg-check-pill" style="align-self:flex-start;">
                                        <input type="checkbox" name="vit_aceitar_subdominios" id="cfgVitAceitarSub" value="1" <?= ! empty($vCfg['aceitar_subdominios']) ? 'checked' : '' ?>>
                                        <span>Adaptar links e assets aos subdomínios</span>
                                    </label>
                                </div>
                            </details>

                            <details class="cfg-details">
                                <summary>
                                    <span style="display:inline-flex; align-items:center; gap:6px;">
                                        <i class="bx bx-server"></i> Mapa de Endereços e Diagnóstico do Servidor
                                    </span>
                                </summary>
                                <div class="cfg-details-body">
                                    <div class="cfg-route-map-grid">
                                        <div class="cfg-route-box">
                                            <strong>Sistema na Raiz</strong>
                                            <ul>
                                                <li>ERP: <code><?= htmlspecialchars($schemeShow . '://' . $hostShow . '/', ENT_QUOTES, 'UTF-8') ?></code></li>
                                                <li>Loja: <code><?= htmlspecialchars($prefixShow . '/loja', ENT_QUOTES, 'UTF-8') ?></code></li>
                                                <li>Produto: <code><?= htmlspecialchars($prefixShow . '/loja/p/1-item', ENT_QUOTES, 'UTF-8') ?></code></li>
                                            </ul>
                                        </div>
                                        <div class="cfg-route-box">
                                            <strong>Vitrine na Raiz</strong>
                                            <ul>
                                                <li>Loja: <code><?= htmlspecialchars($schemeShow . '://' . $hostShow . '/', ENT_QUOTES, 'UTF-8') ?></code></li>
                                                <li>Produto: <code><?= htmlspecialchars($prefixShow . '/p/1-item', ENT_QUOTES, 'UTF-8') ?></code></li>
                                                <li>ERP: <code><?= htmlspecialchars($prefixShow . '/painel', ENT_QUOTES, 'UTF-8') ?></code></li>
                                            </ul>
                                        </div>
                                    </div>
                                    <div class="cfg-diag-caps">
                                        <span class="ota-badge <?= ! empty($vDiag['https_ativo']) ? 'ota-badge-ok' : '' ?>">HTTPS: <?= ! empty($vDiag['https_ativo']) ? 'Ativo' : 'HTTP' ?></span>
                                        <span class="ota-badge <?= ! empty($vDiag['gd_ok']) ? 'ota-badge-ok' : 'ota-badge-err' ?>">GD: <?= ! empty($vDiag['gd_ok']) ? 'OK' : 'Indisponível' ?></span>
                                        <span class="ota-badge <?= ! empty($vDiag['webp_ok']) ? 'ota-badge-ok' : '' ?>">WebP: <?= ! empty($vDiag['webp_ok']) ? 'Ativo' : 'JPEG' ?></span>
                                        <span class="ota-badge <?= ! empty($vDiag['curl_ok']) ? 'ota-badge-ok' : '' ?>">cURL: <?= ! empty($vDiag['curl_ok']) ? 'Ativo' : 'Bloqueado' ?></span>
                                        <span class="ota-badge <?= ! empty($vDiag['uploads_produtos_ok']) ? 'ota-badge-ok' : 'ota-badge-err' ?>">Uploads: <?= ! empty($vDiag['uploads_produtos_ok']) ? 'Gravável' : 'Sem escrita' ?></span>
                                        <span class="ota-badge <?= ! empty($vDiag['urls_limpas_htaccess']) ? 'ota-badge-ok' : '' ?>">.htaccess: <?= ! empty($vDiag['urls_limpas_htaccess']) ? 'Pronto' : 'Via /index.php' ?></span>
                                        <span class="ota-badge">PHP <?= htmlspecialchars((string) ($vDiag['php_versao'] ?? PHP_VERSION), ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars((string) ($vDiag['upload_max'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </div>
                            </details>
                        </div>
                    </div>
                    <!-- Menu Comissões -->
                    <?php
                    $cfgComLancarFin = ! empty($configuration['comissao_lancar_financeiro']);
                    $cfgComMetas = ! isset($configuration['comissao_metas_ativo']) || ! empty($configuration['comissao_metas_ativo']);
                    $cfgComColList = ! isset($configuration['comissao_exibir_coluna_listagens']) || ! empty($configuration['comissao_exibir_coluna_listagens']);
                    $cfgComAbateLucro = ! isset($configuration['comissao_abater_lucro']) || ! empty($configuration['comissao_abater_lucro']);
                    $cfgComAjusteMov = ! isset($configuration['comissao_ajuste_movimento']) || ! empty($configuration['comissao_ajuste_movimento']);
                    $cfgComCarteiraProp = ! empty($configuration['comissao_carteira_proporcional']);
                    $cfgVendedoresAtivos = $comissao_vendedores_ativos ?? [];
                    $cfgUsuariosLista = $comissao_usuarios_lista ?? [];
                    ?>
                    <div id="menu9" class="tab-pane fade">
                        <input type="hidden" name="comissao_cfg_submitted" value="1">
                        <div class="cfg-com-wrap">
                            <div class="cfg-com-card">
                                <div class="cfg-com-card-head">
                                    <h6 class="cfg-com-card-title"><i class="bx bx-sliders"></i> Recursos de Comissões</h6>
                                    <div class="cfg-com-actions">
                                        <a href="<?= site_url('vendedores') ?>" class="button btn btn-info">
                                            <span class="button__icon"><i class="bx bx-user-check"></i></span>
                                            <span class="button__text2">Gerenciar Vendedores</span>
                                        </a>
                                        <a href="<?= site_url('relatorios/lucroComissoes') ?>" class="button btn btn-success">
                                            <span class="button__icon"><i class="bx bx-line-chart"></i></span>
                                            <span class="button__text2">Relatório</span>
                                        </a>
                                    </div>
                                </div>

                                <div class="cfg-com-grid">
                                    <label class="cfg-com-toggle-card">
                                        <span class="cfg-com-toggle-left">
                                            <input type="hidden" name="comissao_lancar_financeiro" value="0">
                                            <input type="checkbox" name="comissao_lancar_financeiro" value="1" <?= $cfgComLancarFin ? 'checked' : '' ?>>
                                            <span class="cfg-com-toggle-label">Lançar comissão como despesa no Financeiro</span>
                                        </span>
                                        <button type="button" class="cfg-help-tip" data-help="Por padrão fica desativado. Quando ativo, exibe no Relatório de Lucro & Comissões o botão para gerar uma despesa no módulo Financeiro com o valor devido ao vendedor." aria-label="Ajuda lançar comissão no financeiro">?</button>
                                    </label>

                                    <label class="cfg-com-toggle-card">
                                        <span class="cfg-com-toggle-left">
                                            <input type="hidden" name="comissao_metas_ativo" value="0">
                                            <input type="checkbox" name="comissao_metas_ativo" value="1" <?= $cfgComMetas ? 'checked' : '' ?>>
                                            <span class="cfg-com-toggle-label">Metas mensais por vendedor</span>
                                        </span>
                                        <button type="button" class="cfg-help-tip" data-help="Habilita os campos de meta mensal no cadastro de vendedores e exibe a barra de progresso no relatório." aria-label="Ajuda metas mensais">?</button>
                                    </label>

                                    <label class="cfg-com-toggle-card">
                                        <span class="cfg-com-toggle-left">
                                            <input type="hidden" name="comissao_exibir_coluna_listagens" value="0">
                                            <input type="checkbox" name="comissao_exibir_coluna_listagens" value="1" <?= $cfgComColList ? 'checked' : '' ?>>
                                            <span class="cfg-com-toggle-label">Coluna Vendedor nas listagens</span>
                                        </span>
                                        <button type="button" class="cfg-help-tip" data-help="Exibe o nome do vendedor comissionado diretamente nas telas de Vendas e Ordens de Serviço, no desktop e nos cards mobile." aria-label="Ajuda coluna vendedor">?</button>
                                    </label>

                                    <label class="cfg-com-toggle-card">
                                        <span class="cfg-com-toggle-left">
                                            <input type="hidden" name="comissao_abater_lucro" value="0">
                                            <input type="checkbox" name="comissao_abater_lucro" value="1" <?= $cfgComAbateLucro ? 'checked' : '' ?>>
                                            <span class="cfg-com-toggle-label">Descontar comissão no lucro líquido</span>
                                        </span>
                                        <button type="button" class="cfg-help-tip" data-help="Quando ativo, a comissão devida altera o lucro líquido exibido em cada movimento e no Relatório de Lucro & Comissões." aria-label="Ajuda descontar comissão no lucro">?</button>
                                    </label>

                                    <label class="cfg-com-toggle-card">
                                        <span class="cfg-com-toggle-left">
                                            <input type="hidden" name="comissao_ajuste_movimento" value="0">
                                            <input type="checkbox" name="comissao_ajuste_movimento" value="1" <?= $cfgComAjusteMov ? 'checked' : '' ?>>
                                            <span class="cfg-com-toggle-label">Permitir ajustar comissão por venda ou O.S.</span>
                                        </span>
                                        <button type="button" class="cfg-help-tip" data-help="Permite alterar tipo, base, valor e observação da comissão pontualmente em uma venda, O.S. ou no PDV, sem alterar a regra fixa do vendedor." aria-label="Ajuda ajuste por movimento">?</button>
                                    </label>

                                    <label class="cfg-com-toggle-card">
                                        <span class="cfg-com-toggle-left">
                                            <input type="hidden" name="comissao_carteira_proporcional" value="0">
                                            <input type="checkbox" name="comissao_carteira_proporcional" value="1" <?= $cfgComCarteiraProp ? 'checked' : '' ?>>
                                            <span class="cfg-com-toggle-label">Liberar comissão proporcionalmente por parcela paga</span>
                                        </span>
                                        <button type="button" class="cfg-help-tip" data-help="Por padrão fica desativado e a comissão só entra na carteira após a quitação total do documento. Quando ativo, cada parcela paga libera imediatamente a fração proporcional da comissão na carteira." aria-label="Ajuda liberação proporcional">?</button>
                                    </label>
                                </div>
                            </div>

                            <div class="cfg-com-card">
                                <div class="cfg-com-card-head">
                                    <h6 class="cfg-com-card-title">
                                        <i class="bx bx-group"></i> Vendedor Padrão por Usuário
                                        <button type="button" class="cfg-help-tip" data-help="Define qual vendedor vem pré-selecionado quando cada usuário cria uma Venda, O.S. ou venda no PDV." aria-label="Ajuda vendedor padrão por usuário">?</button>
                                    </h6>
                                </div>

                                <?php if (empty($cfgVendedoresAtivos)) : ?>
                                    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; font-size:13px;">
                                        <span>Nenhum vendedor ativo cadastrado para vincular como padrão.</span>
                                        <a href="<?= site_url('vendedores/adicionar') ?>" class="button btn btn-success">
                                            <span class="button__icon"><i class="bx bx-plus"></i></span>
                                            <span class="button__text2">Cadastrar Vendedor</span>
                                        </a>
                                    </div>
                                <?php else : ?>
                                    <div class="cfg-com-users-grid">
                                        <?php foreach ($cfgUsuariosLista as $usrCfg) : ?>
                                            <?php $vpAtual = (int) ($usrCfg->vendedor_padrao_id ?? 0); ?>
                                            <div class="cfg-com-user-row">
                                                <div class="cfg-com-user-head">
                                                    <span class="cfg-com-user-name"><?= htmlspecialchars((string) $usrCfg->nome, ENT_QUOTES, 'UTF-8') ?></span>
                                                    <?php if ((int) ($usrCfg->situacao ?? 1) === 0) : ?>
                                                        <span class="cfg-com-user-inativo">Inativo</span>
                                                    <?php endif; ?>
                                                </div>
                                                <span class="cfg-com-user-email"><?= htmlspecialchars((string) ($usrCfg->email ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                                <select name="comissao_usuario_padrao[<?= (int) $usrCfg->idUsuarios ?>]">
                                                    <option value="0">Sem vendedor padrão</option>
                                                    <?php foreach ($cfgVendedoresAtivos as $vAtCfg) : ?>
                                                        <option value="<?= (int) $vAtCfg->id ?>" <?= $vpAtual === (int) $vAtCfg->id ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars((string) $vAtCfg->nome, ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars(Vendedores_model::formatarRegraComissao($vAtCfg), ENT_QUOTES, 'UTF-8') ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="cfg-com-actions">
                                <button type="submit" class="button btn btn-primary is-primary-full">
                                    <span class="button__icon"><i class="bx bx-save"></i></span>
                                    <span class="button__text2">Salvar Alterações</span>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php if (! empty($is_admin_mestre)) : ?>
                        <?php $this->load->view('mapos/partials/multilojas_config', ['ml_part' => 'tab']); ?>
                    <?php endif; ?>
                    <?php $cfgLabsMenuSubmenus = ! isset($configuration['labs_menu_submenus']) || (string) $configuration['labs_menu_submenus'] !== '0'; ?>
                    <div id="menuLabs" class="tab-pane fade">
                        <input type="hidden" name="labs_cfg_submitted" value="1">
                        <div class="cfg-com-wrap">
                            <div class="cfg-com-card">
                                <div class="cfg-com-card-head">
                                    <h6 class="cfg-com-card-title">
                                        <i class="bx bx-test-tube"></i> Recursos Experimentais
                                    </h6>
                                </div>
                                <div class="cfg-labs-note">
                                    <i class="bx bx-info-circle"></i>
                                    <span>Ative ou desative recursos opcionais quando quiser. Nenhuma alteração aqui modifica seus dados operacionais.</span>
                                </div>
                                <div class="cfg-labs-item">
                                    <div class="cfg-labs-item-main">
                                        <span class="cfg-labs-icon"><i class="bx bx-sidebar"></i></span>
                                        <div style="min-width:0;">
                                            <div class="cfg-labs-title-row">
                                                <h6 class="cfg-labs-title">Menu lateral com submenus</h6>
                                                <span class="cfg-labs-badge">Beta</span>
                                            </div>
                                            <p class="cfg-labs-desc">Organiza os módulos em grupos expansíveis preservando os ícones, permissões, fontes e largura originais do menu.</p>
                                        </div>
                                    </div>
                                    <label class="cfg-labs-switch" title="Ativar ou desativar menu lateral com submenus">
                                        <input type="hidden" name="labs_menu_submenus" value="0">
                                        <input type="checkbox" name="labs_menu_submenus" value="1" <?= $cfgLabsMenuSubmenus ? 'checked' : '' ?>>
                                        <span class="cfg-labs-switch-track"></span>
                                    </label>
                                </div>
                            </div>
                            <div class="cfg-com-actions">
                                <button type="submit" class="button btn btn-primary is-primary-full">
                                    <span class="button__icon"><i class="bx bx-save"></i></span>
                                    <span class="button__text2">Salvar Alterações</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<div id="cfgHelpPopover" role="tooltip"></div>
<!-- Modal Atualização Offline ZIP (OTA) -->
<div id="modal-atualizar-zip" class="modal hide ota-modal" tabindex="-1" role="dialog" aria-labelledby="otaModalLabel" aria-hidden="true">
    <form id="formAtualizarZip" action="<?= site_url('mapos/atualizarMaposZip') ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="ota_form_submitted" value="1">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5 id="otaModalLabel"><i class="bx bx-package"></i> Atualização do Sistema via ZIP</h5>
        </div>
        <div class="modal-body">
            <div class="ota-file-box">
                <label for="arquivo_zip" class="ota-section-label">Arquivo de atualização (.zip)</label>
                <input type="file" id="arquivo_zip" name="arquivo_zip" accept=".zip,application/zip" required class="ota-file-input">
                <div id="otaFileInfo" class="ota-file-info" style="display:none;"></div>
                <div id="otaPreviewBox" class="ota-preview-box"></div>
                <div id="otaFileError" class="ota-file-error"></div>
            </div>

            <span class="ota-section-label">Opções de aplicação</span>
            <div class="ota-check-group">
                <label class="ota-check-item" for="preservar_sql_env">
                    <input type="checkbox" id="preservar_sql_env" name="preservar_sql_env" value="1" checked>
                    <span class="ota-check-text">
                        <span class="ota-check-title">Conexão SQL e <code>.env</code></span>
                        <span class="ota-check-sub">Mantém acesso ao banco de dados e credenciais locais.</span>
                    </span>
                </label>

                <label class="ota-check-item" for="preservar_assets_midias">
                    <input type="checkbox" id="preservar_assets_midias" name="preservar_assets_midias" value="1" checked>
                    <span class="ota-check-text">
                        <span class="ota-check-title">Arquivos do usuário</span>
                        <span class="ota-check-sub">Mantém uploads, anexos, arquivos e fotos de perfil.</span>
                    </span>
                </label>

                <label class="ota-check-item" for="preservar_htaccess">
                    <input type="checkbox" id="preservar_htaccess" name="preservar_htaccess" value="1" checked>
                    <span class="ota-check-text">
                        <span class="ota-check-title">Configurações do servidor (<code>.htaccess</code>)</span>
                        <span class="ota-check-sub">Mantém regras locais do <code>.htaccess</code>.</span>
                    </span>
                </label>
            </div>

            <div id="otaSensitiveWarning" class="ota-warn-box">
                <i class="bx bx-error-alt"></i>
                Atenção: itens desmarcados podem ser sobrescritos se existirem no ZIP. Faça backup antes.
            </div>

            <div id="otaProgressBox" class="ota-progress-box">
                <div class="ota-progress-head">
                    <span id="otaProgressTitle">Preparando lotes...</span>
                    <span id="otaProgressPct">0%</span>
                </div>
                <div class="ota-progress-track">
                    <div id="otaProgressFill" class="ota-progress-fill"></div>
                </div>
                <div id="otaProgressSub" class="ota-progress-sub">Não feche ou atualize esta aba durante o envio.</div>
            </div>
        </div>
        <div class="modal-footer">
            <button id="btnCancelarOtaLotes" type="button" class="button btn btn-warning" style="display:none;">
                <span class="button__icon"><i class="bx bx-stop-circle"></i></span>
                <span class="button__text2">Cancelar envio</span>
            </button>
            <button id="btnFecharModalZip" type="button" class="button btn btn-danger" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button id="btnAplicarZip" type="submit" class="button btn btn-primary">
                <span class="button__icon"><i class="bx bx-check"></i></span>
                <span class="button__text2">Aplicar Atualização</span>
            </button>
        </div>
    </form>
</div>
<!-- Modal Atualização Online via GitHub -->
<div id="modal-atualizar-github" class="modal hide ota-modal" tabindex="-1" role="dialog" aria-labelledby="ghModalLabel" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h5 id="ghModalLabel"><i class="bx bxl-github"></i> Atualizar Sistema via GitHub</h5>
    </div>
    <div class="modal-body">
        <div id="ghModalSummary" class="gh-modal-summary">
            Preparando informações da atualização...
        </div>

        <span class="ota-section-label">Opções de aplicação</span>
        <div class="ota-check-group">
            <label class="ota-check-item" for="gh_preservar_sql_env">
                <input type="checkbox" id="gh_preservar_sql_env" value="1" checked>
                <span class="ota-check-text">
                    <span class="ota-check-title">Conexão SQL e <code>.env</code></span>
                    <span class="ota-check-sub">Mantém acesso ao banco de dados e credenciais locais.</span>
                </span>
            </label>

            <label class="ota-check-item" for="gh_preservar_assets_midias">
                <input type="checkbox" id="gh_preservar_assets_midias" value="1" checked>
                <span class="ota-check-text">
                    <span class="ota-check-title">Arquivos do usuário</span>
                    <span class="ota-check-sub">Mantém uploads, anexos, arquivos e fotos de perfil.</span>
                </span>
            </label>

            <label class="ota-check-item" for="gh_preservar_htaccess">
                <input type="checkbox" id="gh_preservar_htaccess" value="1" checked>
                <span class="ota-check-text">
                    <span class="ota-check-title">Configurações do servidor</span>
                    <span class="ota-check-sub">Mantém regras locais do <code>.htaccess</code>.</span>
                </span>
            </label>

            <label class="ota-check-item" for="gh_backup_before_update">
                <input type="checkbox" id="gh_backup_before_update" value="1" checked>
                <span class="ota-check-text">
                    <span class="ota-check-title">Backup automático do banco</span>
                    <span class="ota-check-sub">Salva uma cópia compactada do banco no servidor antes de aplicar os arquivos.</span>
                </span>
            </label>

            <label class="ota-check-item" for="gh_run_migrations">
                <input type="checkbox" id="gh_run_migrations" value="1" checked>
                <span class="ota-check-text">
                    <span class="ota-check-title">Atualizar banco de dados</span>
                    <span class="ota-check-sub">Executa migrações pendentes após aplicar os arquivos.</span>
                </span>
            </label>
        </div>

        <div id="ghModalProgressBox" class="ota-progress-box">
            <div class="ota-progress-head">
                <span id="ghModalProgressTitle">Baixando pacote do GitHub...</span>
                <span id="ghModalProgressPct">...</span>
            </div>
            <div class="ota-progress-track">
                <div id="ghModalProgressFill" class="ota-progress-fill" style="width:35%;"></div>
            </div>
            <div id="ghModalProgressSub" class="ota-progress-sub">Não feche esta aba durante o processo.</div>
        </div>

        <div id="ghModalFallbackBox" class="gh-fallback-box"></div>
    </div>
    <div class="modal-footer">
        <button id="btnFecharModalGh" type="button" class="button btn btn-danger" data-dismiss="modal" aria-hidden="true">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Cancelar</span>
        </button>
        <button id="btnConfirmarUpdateGh" type="button" class="button btn btn-primary">
            <span class="button__icon"><i class="bx bx-cloud-download"></i></span>
            <span class="button__text2">Baixar e Atualizar</span>
        </button>
    </div>
</div>
<!-- Modal Histórico de Versões GitHub -->
<div id="modal-historico-github" class="modal hide ota-modal gh-hist-modal" tabindex="-1" role="dialog" aria-labelledby="ghHistModalLabel" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h5 id="ghHistModalLabel"><i class="bx bx-history"></i> Histórico de Versões</h5>
    </div>
    <div class="modal-body">
        <div class="gh-hist-toolbar">
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; font-size:12.5px;">
                <span>Canal ativo:</span>
                <span id="ghHistChannelBadge" class="ota-badge">Estável</span>
                <span id="ghHistRepoLabel" style="opacity:0.8;"></span>
            </div>
            <button type="button" id="btnGhHistRefresh" class="ota-meta-btn">
                <i class="bx bx-refresh"></i>
                <span>Atualizar lista</span>
            </button>
        </div>
        <div id="ghHistContent" class="gh-hist-list">
            <div class="gh-hist-empty"><i class="bx bx-loader-alt bx-spin"></i> Carregando histórico do GitHub...</div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn btn-inverse" data-dismiss="modal" aria-hidden="true">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Fechar</span>
        </button>
    </div>
</div>
<!-- Modal Banco de Dados -->
<div id="modal-confirmabanco" class="modal hide ota-modal" tabindex="-1" role="dialog" aria-labelledby="bancoModalLabel" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h5 id="bancoModalLabel"><i class="bx bx-data"></i> Atualização do Banco de Dados</h5>
    </div>
    <div class="modal-body">
        <h5 style="text-align: left; margin-top: 0;">Deseja realmente executar a atualização do banco de dados?</h5>
        <p style="font-size: 13px; margin-bottom: 10px;">
            Recomendamos que faça um backup antes de prosseguir!
        </p>
        <a target="_blank" title="Fazer Backup" class="btn btn-mini btn-inverse" href="<?= site_url('mapos/backup') ?>">
            <i class="bx bx-download"></i> Fazer Backup
        </a>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn btn-danger" data-dismiss="modal" aria-hidden="true">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Cancelar</span>
        </button>
        <button id="update-database" type="button" class="button btn btn-warning">
            <span class="button__icon"><i class="bx bx-sync"></i></span>
            <span class="button__text2">Atualizar</span>
        </button>
    </div>
</div>
<?php if (! empty($is_admin_mestre)) : ?>
    <?php $this->load->view('mapos/partials/multilojas_config', ['ml_part' => 'modals']); ?>
<?php endif; ?>
<script src="<?= base_url() ?>assets/js/ota-zip-splitter.js?v=<?= @filemtime(FCPATH . 'assets/js/ota-zip-splitter.js') ?: '1'; ?>"></script>
<script>
    $('#update-database').click(function() {
        window.location = "<?= site_url('mapos/atualizarBanco') ?>";
    });
    $(document).ready(function() {
        $('#modal-atualizar-zip, #modal-atualizar-github, #modal-historico-github, #modal-confirmabanco').appendTo('body');
        $('#modal-atualizar-zip, #modal-atualizar-github, #modal-historico-github, #modal-confirmabanco').on('show show.bs.modal shown shown.bs.modal', function () {
            $('html, body').addClass('ota-modal-open');
        }).on('hide hide.bs.modal hidden hidden.bs.modal', function (e) {
            if (this.id === 'modal-atualizar-zip' && otaBatchRunning && e.type === 'hide') {
                e.preventDefault();
                return false;
            }
            if (this.id === 'modal-atualizar-github' && ghUpdateRunning && e.type === 'hide') {
                e.preventDefault();
                return false;
            }
            setTimeout(function () {
                if (!$('.modal.in').length) {
                    $('html, body').removeClass('ota-modal-open');
                }
            }, 30);
        });

        var otaMaxUploadBytes = <?= (int) ($ota_upload_max_bytes ?? 0) ?>;
        var otaMaxUploadLabel = <?= json_encode((string) ($ota_upload_max_label ?? 'N/D'), JSON_UNESCAPED_UNICODE) ?>;
        var otaMaxClientBytes = <?= (int) ($ota_max_client_bytes ?? (200 * 1024 * 1024)) ?>;
        var otaMaxClientLabel = <?= json_encode((string) ($ota_max_client_label ?? '200 MB'), JSON_UNESCAPED_UNICODE) ?>;
        var otaBatchUrl = <?= json_encode(site_url('mapos/atualizarMaposZipLote')) ?>;
        var otaChunkUrl = <?= json_encode(site_url('mapos/atualizarMaposZipChunk')) ?>;
        var otaFinalizeUrl = <?= json_encode(site_url('mapos/finalizarAtualizacaoZipLote')) ?>;
        var otaShouldActivateTab = <?= ($this->input->get('tab') === 'atualizacoes' || !empty($ota_result)) ? 'true' : 'false' ?>;
        var cfgActivateRoutingTab = <?= ($this->input->get('tab') === 'roteamento') ? 'true' : 'false' ?>;

        // Arraste horizontal nas pílulas de configurações
        var cfgTabsTrack = document.getElementById('cfgMainTabsNav');
        if (cfgTabsTrack) {
            var isDownCfg = false, startXCfg = 0, scrollCfg = 0, movedCfg = false;
            cfgTabsTrack.addEventListener('mousedown', function (e) {
                isDownCfg = true; movedCfg = false;
                startXCfg = e.pageX - cfgTabsTrack.offsetLeft;
                scrollCfg = cfgTabsTrack.scrollLeft;
            });
            window.addEventListener('mouseup', function () { isDownCfg = false; });
            cfgTabsTrack.addEventListener('mousemove', function (e) {
                if (!isDownCfg) return;
                var x = e.pageX - cfgTabsTrack.offsetLeft;
                if (Math.abs(x - startXCfg) > 5) {
                    movedCfg = true;
                    cfgTabsTrack.scrollLeft = scrollCfg - (x - startXCfg);
                }
            });
            cfgTabsTrack.addEventListener('click', function (e) {
                if (movedCfg) { e.preventDefault(); e.stopPropagation(); movedCfg = false; }
            }, true);
        }

        var otaLastInspection = null;
        var otaLastBatches = [];
        var otaInspectSeq = 0;
        var otaBatchRunning = false;
        var otaBatchCancelRequested = false;
        var ghUpdateRunning = false;
        var ghCurrentStatus = <?= json_encode($ghSt ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
        var ghCurrentCfg = <?= json_encode($ghCfg ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
        var ghUrls = {
            check: <?= json_encode(site_url('mapos/verificarAtualizacaoGithub')) ?>,
            save: <?= json_encode(site_url('mapos/salvarConfigGithub')) ?>,
            unlock: <?= json_encode(site_url('mapos/desbloquearCanaisGithub')) ?>,
            apply: <?= json_encode(site_url('mapos/aplicarAtualizacaoGithub')) ?>,
            history: <?= json_encode(site_url('mapos/historicoVersoesGithub')) ?>
        };
        var ghZipSupported = <?= ! empty($ota_zip_supported) ? 'true' : 'false' ?>;

        function ghEscapeHtml(text) {
            return String(text == null ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function ghChannelLabel(ch) {
            if (ch === 'canary') return 'Canary';
            if (ch === 'beta') return 'Beta';
            return 'Estável';
        }

        function ghRenderChannelBadge($el, ch) {
            $el.removeClass('ota-badge-beta ota-badge-canary');
            if (ch === 'beta') {
                $el.addClass('ota-badge-beta').text('Beta');
            } else if (ch === 'canary') {
                $el.addClass('ota-badge-canary').text('Canary');
            } else {
                $el.text('Estável');
            }
        }

        function ghSyncChannelCards(ch) {
            $('.gh-channel-card').removeClass('is-selected');
            $('.gh-channel-card input[name="gh_channel_opt"]').prop('checked', false);
            var $target = $('.gh-channel-card[data-ch="' + ch + '"]');
            if (!$target.length) $target = $('.gh-channel-card[data-ch="stable"]');
            $target.addClass('is-selected').find('input[type="radio"]').prop('checked', true);
        }

        function ghRenderStatus(st) {
            if (!st || typeof st !== 'object') return;
            ghCurrentStatus = st;
            var has = !!st.has_update && !!st.latest_tag;
            var ch = String(st.channel || ghCurrentCfg.github_channel || 'stable');
            var relCh = String(st.release_channel || 'stable');

            $('#ghCheckedAtLabel').text('Verificado: ' + (st.checked_at_label || 'Agora'));
            if (st.repo_slug) $('#ghRepoSlugLabel').text(st.repo_slug);
            if (st.branch) $('#ghBranchLabel').text(st.branch);

            if (ch !== 'stable') {
                ghRenderChannelBadge($('#ghActiveChannelBadge'), ch);
                $('#ghActiveChannelWrap').show();
            } else {
                $('#ghActiveChannelWrap').hide();
            }

            if (typeof st.channels_unlocked !== 'undefined') {
                ghCurrentCfg.github_channels_unlocked = !!st.channels_unlocked;
                $('#ghChannelsSection').toggleClass('is-unlocked', !!st.channels_unlocked);
                ghSyncChannelCards(ch);
            }

            $('#ghUpdateCard').toggleClass('has-update', has);

            var $relBadge = $('#ghRelChannelBadge');
            if (has && relCh !== 'stable') {
                ghRenderChannelBadge($relBadge, relCh);
                $relBadge.show();
            } else {
                $relBadge.hide();
            }

            var $pill = $('#ghStatusPill').removeClass('is-update is-ok is-err');
            var $info = $('#ghInfoBox').removeClass('is-err');
            var $notes = $('#ghNotesPre');

            if (has) {
                $pill.addClass('is-update').html('<i class="bx bx-cloud-download"></i> ' + ghEscapeHtml(st.latest_tag) + ' disponível');
                var summary = '<div><strong>Nova versão encontrada:</strong> ' + ghEscapeHtml(st.latest_tag);
                if (st.published_label) summary += ' • Publicada em ' + ghEscapeHtml(st.published_label);
                if (st.asset_size_label) summary += ' • Pacote: ' + ghEscapeHtml(st.asset_size_label);
                summary += '</div>';
                if (st.notes) {
                    $info.html(summary + '<pre class="gh-notes-pre" id="ghNotesPre">' + ghEscapeHtml(st.notes) + '</pre>');
                } else {
                    $info.html(summary + '<pre class="gh-notes-pre" id="ghNotesPre" style="display:none;"></pre>');
                }
            } else if (st.error) {
                $pill.addClass('is-err').html('<i class="bx bx-error-circle"></i> Falha na consulta');
                $info.addClass('is-err').html('<span id="ghInfoMessage">' + ghEscapeHtml(st.error) + '</span><pre class="gh-notes-pre" id="ghNotesPre" style="display:none;"></pre>');
            } else if (st.no_releases) {
                $pill.html('<i class="bx bx-info-circle"></i> Sem releases');
                $info.html('<span id="ghInfoMessage">Nenhuma release publicada ainda neste repositório para o canal selecionado.</span><pre class="gh-notes-pre" id="ghNotesPre" style="display:none;"></pre>');
            } else {
                $pill.addClass('is-ok').html('<i class="bx bx-check-circle"></i> Sistema atualizado');
                $info.html('<span id="ghInfoMessage">' + (ch === 'stable' ? 'Você está na versão mais recente.' : 'Você está na versão mais recente do canal ' + ghEscapeHtml(ghChannelLabel(ch)) + '.') + '</span><pre class="gh-notes-pre" id="ghNotesPre" style="display:none;"></pre>');
            }

            if (st.html_url) {
                $('#ghReleaseLink').attr('href', st.html_url);
            }

            var canApply = has && ghZipSupported;
            $('#btnAbrirModalGithub').prop('disabled', !canApply)
                .attr('title', !ghZipSupported
                    ? 'Extensão PHP ZipArchive indisponível'
                    : (has ? 'Baixar e aplicar a nova versão do GitHub' : 'Nenhuma nova atualização disponível'));

            if (typeof window.MaposApplyGithubUpdateUI === 'function') {
                window.MaposApplyGithubUpdateUI(st);
            }
        }

        function ghCheckUpdates(force, silent) {
            var $btn = $('#btnGhCheckNow');
            $btn.prop('disabled', true).find('i').addClass('bx-spin');
            $btn.find('span').text('Verificando...');
            return $.ajax({
                url: ghUrls.check,
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 18000,
                data: { force: force ? '1' : '0', _: Date.now() }
            }).done(function (res) {
                if (res && typeof res.has_update !== 'undefined') {
                    ghRenderStatus(res);
                    if (!silent && typeof window.showMaposToast === 'function') {
                        if (res.has_update) {
                            window.showMaposToast('Nova atualização disponível: ' + res.latest_tag, 'success', 2600);
                        } else if (res.error) {
                            window.showMaposToast(res.error, 'error', 3200);
                        } else {
                            window.showMaposToast('Sistema já está atualizado!', 'success', 2200);
                        }
                    }
                }
            }).fail(function (xhr) {
                if (xhr && xhr.status === 401) return;
                if (!silent && typeof window.showMaposToast === 'function') {
                    window.showMaposToast('Falha ao consultar o GitHub neste servidor.', 'error', 2800);
                }
            }).always(function () {
                $btn.prop('disabled', false).find('i').removeClass('bx-spin');
                $btn.find('span').text('Verificar agora');
            });
        }

        function ghToggleChannelsUnlock(unlock) {
            $.ajax({
                url: ghUrls.unlock,
                type: 'POST',
                dataType: 'json',
                data: { action: unlock ? 'unlock' : 'lock' }
            }).done(function (res) {
                if (res && res.success) {
                    ghCurrentCfg = res.settings || ghCurrentCfg;
                    $('#ghChannelsSection').toggleClass('is-unlocked', !!res.github_channels_unlocked);
                    ghSyncChannelCards((ghCurrentCfg && ghCurrentCfg.github_channel) || 'stable');
                    if (res.github_channels_unlocked) {
                        $('#ghConfigDrawer').addClass('is-open');
                    }
                    if (res.status) {
                        ghRenderStatus(res.status);
                    }
                    if (typeof window.showMaposToast === 'function') {
                        window.showMaposToast(res.message || (unlock ? 'Canais experimentais desbloqueados!' : 'Canais experimentais ocultados.'), 'success', 2800);
                    }
                } else if (typeof window.showMaposToast === 'function') {
                    window.showMaposToast((res && res.message) || 'Não foi possível alterar os canais.', 'error', 2600);
                }
            }).fail(function (xhr) {
                if (xhr && xhr.status === 401) return;
                if (typeof window.showMaposToast === 'function') {
                    window.showMaposToast('Falha ao atualizar canais experimentais.', 'error', 2600);
                }
            });
        }

        $('#btnGhCheckNow').on('click', function () {
            ghCheckUpdates(true, false);
        });

        $('#btnToggleGhConfig').on('click', function () {
            $('#ghConfigDrawer').toggleClass('is-open');
        });

        $(document).on('click', '.gh-channel-card', function () {
            var ch = $(this).attr('data-ch') || 'stable';
            ghSyncChannelCards(ch);
        });

        $('#btnGhLockChannels').on('click', function () {
            ghToggleChannelsUnlock(false);
        });

        $('#btnGhSaveConfig').on('click', function () {
            var $btn = $(this).prop('disabled', true);
            $btn.find('.button__text2').text('Salvando...');
            var selectedCh = $('.gh-channel-card.is-selected').attr('data-ch') || 'stable';
            $.ajax({
                url: ghUrls.save,
                type: 'POST',
                dataType: 'json',
                timeout: 20000,
                data: {
                    github_user: $.trim($('#gh_input_user').val()),
                    github_repo: $.trim($('#gh_input_repo').val()),
                    github_branch: $.trim($('#gh_input_branch').val()),
                    github_token: $('#gh_input_token').val(),
                    clear_token: $('#gh_clear_token').is(':checked') ? '1' : '0',
                    github_auto_check: $('#gh_input_auto_check').is(':checked') ? '1' : '0',
                    github_channel: selectedCh
                }
            }).done(function (res) {
                if (res && res.success) {
                    ghCurrentCfg = res.settings || ghCurrentCfg;
                    $('#gh_input_token').val('').attr('placeholder', ghCurrentCfg.has_token ? 'Token salvo — deixe em branco para manter' : 'Opcional para repositórios privados');
                    $('#gh_clear_token').prop('checked', false);
                    $('#ghTokenMeta').toggle(!!ghCurrentCfg.has_token);
                    if (res.status) ghRenderStatus(res.status);
                    if (typeof window.showMaposToast === 'function') {
                        window.showMaposToast(res.message || 'Configurações do GitHub salvas!', 'success', 2400);
                    }
                } else if (typeof swal === 'function') {
                    swal('Aviso', (res && res.message) || 'Não foi possível salvar as configurações.', 'warning');
                }
            }).fail(function (xhr) {
                if (xhr && xhr.status === 401) return;
                var msg = (xhr && xhr.responseJSON && xhr.responseJSON.message) || 'Falha ao salvar configurações do GitHub.';
                if (typeof swal === 'function') swal('Erro', msg, 'error');
            }).always(function () {
                $btn.prop('disabled', false).find('.button__text2').text('Salvar configurações');
            });
        });

        // Easter Egg 1: 7 cliques rápidos na badge da versão atual
        var eggClicks = 0;
        var eggTimer = null;
        $('#otaCurrentVersionBadge').on('click', function () {
            eggClicks++;
            if (eggTimer) clearTimeout(eggTimer);
            eggTimer = setTimeout(function () { eggClicks = 0; }, 2600);
            if (ghCurrentCfg && ghCurrentCfg.github_channels_unlocked) {
                if (eggClicks >= 3) {
                    eggClicks = 0;
                    $('#ghConfigDrawer').addClass('is-open');
                    if (typeof window.showMaposToast === 'function') {
                        window.showMaposToast('Canais Beta e Canary já estão desbloqueados.', 'success', 2200);
                    }
                }
                return;
            }
            if (eggClicks >= 4 && eggClicks < 7 && typeof window.showMaposToast === 'function') {
                var rem = 7 - eggClicks;
                window.showMaposToast('Falta(m) ' + rem + ' clique(s) para liberar canais de teste...', 'success', 1400);
            } else if (eggClicks >= 7) {
                eggClicks = 0;
                if (eggTimer) clearTimeout(eggTimer);
                ghToggleChannelsUnlock(true);
            }
        });

        // Easter Egg 2: digitar "canary" ou código Konami com a aba Atualizações ativa
        var konamiSeq = ['ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight', 'b', 'a'];
        var konamiIdx = 0;
        var wordBuffer = '';
        $(document).on('keydown', function (e) {
            if (!$('#menu4').hasClass('active')) return;
            var tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
            if (tag === 'input' || tag === 'textarea' || tag === 'select' || (e.target && e.target.isContentEditable)) return;

            var key = e.key || '';
            if (key === konamiSeq[konamiIdx] || key.toLowerCase() === konamiSeq[konamiIdx]) {
                konamiIdx++;
                if (konamiIdx === konamiSeq.length) {
                    konamiIdx = 0;
                    if (!ghCurrentCfg.github_channels_unlocked) ghToggleChannelsUnlock(true);
                    return;
                }
            } else {
                konamiIdx = 0;
            }

            if (key.length === 1 && /[a-zA-Z]/.test(key)) {
                wordBuffer = (wordBuffer + key.toLowerCase()).slice(-8);
                if (wordBuffer.slice(-6) === 'canary') {
                    wordBuffer = '';
                    if (!ghCurrentCfg.github_channels_unlocked) ghToggleChannelsUnlock(true);
                }
            }
        });

        // Modal Atualizar via GitHub
        $('#btnAbrirModalGithub').on('click', function () {
            if ($(this).prop('disabled')) return;
            var st = ghCurrentStatus || {};
            var html = '<div><strong>' + ghEscapeHtml(st.current_tag || 'v<?= $ghCurVer ?>') + '</strong> → <strong>' + ghEscapeHtml(st.latest_tag || '') + '</strong></div>';
            if (st.asset_name) {
                html += '<div style="margin-top:4px; font-size:12px; opacity:0.9;">Pacote: <code>' + ghEscapeHtml(st.asset_name) + '</code>' + (st.asset_size_label ? (' (' + ghEscapeHtml(st.asset_size_label) + ')') : '') + '</div>';
            }
            if (st.release_channel && st.release_channel !== 'stable') {
                html += '<div style="margin-top:6px;"><strong>Canal de pré-lançamento:</strong> ' + ghEscapeHtml(ghChannelLabel(st.release_channel)) + '</div>';
            }
            html += '<div><button type="button" id="btnGhModalVerHistorico" class="gh-summary-link"><i class="bx bx-history"></i> Ver histórico de versões</button></div>';
            $('#ghModalSummary').html(html);
            $('#ghModalProgressBox').hide();
            $('#ghModalFallbackBox').hide().empty();
            $('#btnConfirmarUpdateGh').prop('disabled', false).find('.button__text2').text('Baixar e Atualizar');
            $('#btnFecharModalGh').show();
            $('#modal-atualizar-github').modal('show');
        });

        $('#btnConfirmarUpdateGh').on('click', function () {
            if (ghUpdateRunning) return;
            ghUpdateRunning = true;
            var $btn = $(this).prop('disabled', true);
            $btn.find('.button__text2').text('Atualizando...');
            $('#btnFecharModalGh').hide();
            $('#ghModalFallbackBox').hide().empty();
            $('#ghModalProgressBox').show();
            $('#ghModalProgressTitle').text('Baixando e aplicando atualização...');
            $('#ghModalProgressPct').text('...');
            $('#ghModalProgressFill').css('width', '65%');
            $('#ghModalProgressSub').text('Aguarde alguns instantes. Não feche esta aba.');

            $.ajax({
                url: ghUrls.apply,
                type: 'POST',
                dataType: 'json',
                timeout: 180000,
                data: {
                    preservar_sql_env: $('#gh_preservar_sql_env').is(':checked') ? '1' : '0',
                    preservar_assets_midias: $('#gh_preservar_assets_midias').is(':checked') ? '1' : '0',
                    preservar_htaccess: $('#gh_preservar_htaccess').is(':checked') ? '1' : '0',
                    backup_before_update: $('#gh_backup_before_update').is(':checked') ? '1' : '0',
                    run_migrations: $('#gh_run_migrations').is(':checked') ? '1' : '0'
                }
            }).done(function (res) {
                ghUpdateRunning = false;
                if (res && res.success) {
                    $('#ghModalProgressFill').css('width', '100%');
                    $('#ghModalProgressPct').text('100%');
                    $('#ghModalProgressTitle').text('Atualização concluída!');
                    $('#ghModalProgressSub').text('Recarregando a página...');
                    if (typeof window.showMaposToast === 'function') {
                        window.showMaposToast(res.message || 'Atualizado com sucesso!', 'success', 2600);
                    }
                    setTimeout(function () {
                        window.location.href = '<?= site_url('mapos/configurar?tab=atualizacoes') ?>';
                    }, 900);
                } else {
                    $('#ghModalProgressBox').hide();
                    $('#btnFecharModalGh').show();
                    $btn.prop('disabled', false).find('.button__text2').text('Tentar novamente');
                    var fbHtml = '<div><strong>Não foi possível concluir automaticamente:</strong> ' + ghEscapeHtml((res && res.message) || 'Erro desconhecido.') + '</div>';
                    if (res && res.download_fallback_url) {
                        fbHtml += '<div style="margin-top:8px; display:flex; flex-wrap:wrap; gap:8px;">' +
                            '<a href="' + ghEscapeHtml(res.download_fallback_url) + '" target="_blank" rel="noopener" class="btn btn-mini btn-primary"><i class="bx bx-download"></i> Baixar ZIP do GitHub</a>' +
                            '<button type="button" class="btn btn-mini btn-inverse" id="btnGhOpenLocalZip"><i class="bx bx-upload"></i> Abrir Atualização via ZIP</button>' +
                            '</div>';
                    }
                    $('#ghModalFallbackBox').html(fbHtml).show();
                }
            }).fail(function (xhr) {
                ghUpdateRunning = false;
                if (xhr && xhr.status === 401) return;
                var resp = (xhr && xhr.responseJSON) ? xhr.responseJSON : null;
                $('#ghModalProgressBox').hide();
                $('#btnFecharModalGh').show();
                $btn.prop('disabled', false).find('.button__text2').text('Tentar novamente');
                var errMsg = (resp && resp.message) ? resp.message : 'Falha de comunicação ou timeout durante o download.';
                var fbHtml = '<div><strong>Não foi possível concluir automaticamente:</strong> ' + ghEscapeHtml(errMsg) + '</div>';
                var dlUrl = (resp && resp.download_fallback_url) ? resp.download_fallback_url : (ghCurrentStatus && ghCurrentStatus.download_url ? ghCurrentStatus.download_url : '');
                if (dlUrl) {
                    fbHtml += '<div style="margin-top:8px; display:flex; flex-wrap:wrap; gap:8px;">' +
                        '<a href="' + ghEscapeHtml(dlUrl) + '" target="_blank" rel="noopener" class="btn btn-mini btn-primary"><i class="bx bx-download"></i> Baixar ZIP do GitHub</a>' +
                        '<button type="button" class="btn btn-mini btn-inverse" id="btnGhOpenLocalZip"><i class="bx bx-upload"></i> Abrir Atualização via ZIP</button>' +
                        '</div>';
                }
                $('#ghModalFallbackBox').html(fbHtml).show();
            });
        });

        $(document).on('click', '#btnGhOpenLocalZip', function () {
            $('#modal-atualizar-github').one('hidden', function () {
                $('#modal-atualizar-zip').modal('show');
            }).modal('hide');
        });

        // Histórico de versões / Changelog GitHub
        function ghLoadHistory() {
            var $content = $('#ghHistContent');
            var $btn = $('#btnGhHistRefresh').prop('disabled', true);
            $btn.find('i').addClass('bx-spin');
            $content.html('<div class="gh-hist-empty"><i class="bx bx-loader-alt bx-spin"></i> Carregando histórico do GitHub...</div>');

            var activeCh = (ghCurrentCfg && ghCurrentCfg.github_channel) || (ghCurrentStatus && ghCurrentStatus.channel) || 'stable';
            ghRenderChannelBadge($('#ghHistChannelBadge'), activeCh);
            $('#ghHistRepoLabel').text((ghCurrentCfg && ghCurrentCfg.repo_slug) || '');

            $.ajax({
                url: ghUrls.history,
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 18000,
                data: { _: Date.now() }
            }).done(function (res) {
                if (!res || !res.success) {
                    $content.html('<div class="gh-hist-empty is-err">' + ghEscapeHtml((res && res.message) || 'Não foi possível carregar o histórico.') + '</div>');
                    return;
                }
                if (res.channel) ghRenderChannelBadge($('#ghHistChannelBadge'), res.channel);
                if (res.repo_slug) $('#ghHistRepoLabel').text(res.repo_slug);

                var items = Array.isArray(res.items) ? res.items : [];
                if (!items.length) {
                    $content.html('<div class="gh-hist-empty">Nenhuma release publicada ainda neste repositório para o canal selecionado.</div>');
                    return;
                }

                var html = [];
                for (var i = 0; i < items.length; i++) {
                    var it = items[i];
                    var cls = 'gh-hist-item' + (it.is_current ? ' is-current' : (it.is_newer ? ' is-newer' : ''));
                    var badges = '';
                    if (it.is_current) badges += '<span class="ota-badge ota-badge-ok">Instalada</span>';
                    if (it.is_newer) badges += '<span class="ota-badge ota-badge-warn">Nova</span>';
                    if (it.channel === 'beta') badges += '<span class="ota-badge ota-badge-beta">Beta</span>';
                    if (it.channel === 'canary') badges += '<span class="ota-badge ota-badge-canary">Canary</span>';

                    var metaParts = [];
                    if (it.published_label) metaParts.push(ghEscapeHtml(it.published_label));
                    if (it.asset_size_label) metaParts.push(ghEscapeHtml(it.asset_size_label));

                    html.push(
                        '<div class="' + cls + '">' +
                        '<div class="gh-hist-head">' +
                        '<div class="gh-hist-title"><span>' + ghEscapeHtml(it.tag) + '</span>' + badges + '</div>' +
                        '<span class="gh-hist-date">' + metaParts.join(' • ') + '</span>' +
                        '</div>' +
                        (it.name && it.name !== it.tag ? '<div style="font-size:12.5px; font-weight:600; margin-bottom:4px;">' + ghEscapeHtml(it.name) + '</div>' : '') +
                        (it.notes
                            ? '<pre class="gh-notes-pre">' + ghEscapeHtml(it.notes) + '</pre>'
                            : '<div style="font-size:12px; opacity:0.75;">Sem notas informadas para esta versão.</div>') +
                        '<div class="gh-hist-links">' +
                        (it.html_url ? '<a href="' + ghEscapeHtml(it.html_url) + '" target="_blank" rel="noopener"><i class="bx bx-link-external"></i> Ver no GitHub</a>' : '') +
                        (it.download_url ? '<a href="' + ghEscapeHtml(it.download_url) + '" target="_blank" rel="noopener"><i class="bx bx-download"></i> Baixar ZIP</a>' : '') +
                        '</div>' +
                        '</div>'
                    );
                }
                $content.html(html.join(''));
            }).fail(function (xhr) {
                if (xhr && xhr.status === 401) return;
                $content.html('<div class="gh-hist-empty is-err">Falha de comunicação ao consultar o histórico no GitHub.</div>');
            }).always(function () {
                $btn.prop('disabled', false).find('i').removeClass('bx-spin');
            });
        }

        $('#btnAbrirHistoricoGh').on('click', function () {
            $('#modal-historico-github').modal('show');
            ghLoadHistory();
        });
        $('#btnGhHistRefresh').on('click', function () {
            ghLoadHistory();
        });
        $(document).on('click', '#btnGhModalVerHistorico', function () {
            $('#modal-atualizar-github').one('hidden', function () {
                $('#modal-historico-github').modal('show');
                ghLoadHistory();
            }).modal('hide');
        });

        window.addEventListener('mapos:githubUpdateStatus', function (ev) {
            if (ev && ev.detail && (!ghCurrentStatus || ev.detail.checked_at !== ghCurrentStatus.checked_at)) {
                ghRenderStatus(ev.detail);
            }
        });

        function ativarAbaAtualizacoesSeSolicitado() {
            var search = window.__initialSearch || window.location.search || '';
            var hash = (window.__initialHash || window.location.hash || '').toLowerCase();
            var tabMap = {
                gerais: '#home',
                home: '#home',
                financeiro: '#menu1',
                produtos: '#menu2',
                notificacoes: '#menu3',
                atualizacoes: '#menu4',
                backup: '#menuBackup',
                os: '#menu5',
                vendas: '#menu5',
                api: '#menu6',
                email: '#menu7',
                emails: '#menu7',
                roteamento: '#menu8',
                site: '#menu8',
                comissoes: '#menu9',
                comissao: '#menu9',
                vendedores: '#menu9',
                multilojas: '#menu10',
                lojas: '#menu10',
                filiais: '#menu10',
                labs: '#menuLabs'
            };
            var validHashes = ['#home', '#menu1', '#menu2', '#menu3', '#menu4', '#menu5', '#menu6', '#menu7', '#menu8', '#menu9', '#menu10', '#menuLabs'];
            var targetHref = null;
            var tabMatch = search.match(/[?&]tab=([a-z0-9_-]+)(?:&|$)/i);
            if (otaShouldActivateTab) {
                targetHref = '#menu4';
            } else if (cfgActivateRoutingTab) {
                targetHref = '#menu8';
            } else if (tabMatch && tabMap[tabMatch[1].toLowerCase()]) {
                targetHref = tabMap[tabMatch[1].toLowerCase()];
            } else if (validHashes.indexOf(hash) !== -1) {
                targetHref = hash;
            }
            if (targetHref) {
                var $tabLink = $('.nav-tabs a[href="' + targetHref + '"]');
                if ($tabLink.length && typeof $tabLink.tab === 'function') {
                    $tabLink.tab('show');
                } else if ($tabLink.length) {
                    $('.nav-tabs li').removeClass('active');
                    $tabLink.closest('li').addClass('active');
                    $('.tab-content .tab-pane').removeClass('active in');
                    $(targetHref).addClass('active in');
                }
                if ($tabLink.length) {
                    var tabListEl = $tabLink.closest('ul.nav-tabs')[0];
                    if (tabListEl && window.MaposPillTabs && typeof window.MaposPillTabs.scrollActive === 'function') {
                        window.MaposPillTabs.scrollActive(tabListEl, false);
                    }
                }
                if (window.scrollY > 0 && (otaShouldActivateTab || hash || tabMatch)) {
                    window.scrollTo(0, 0);
                }
                if (typeof window.requestAnimationFrame === 'function' && (otaShouldActivateTab || hash || tabMatch)) {
                    window.requestAnimationFrame(function () {
                        if (window.scrollY > 0) {
                            window.scrollTo(0, 0);
                        }
                    });
                }
            }
        }
        ativarAbaAtualizacoesSeSolicitado();

        // Popover de dicas ?
        var $cfgPop = $('#cfgHelpPopover');
        function fecharCfgPop() { $cfgPop.hide(); }
        function abrirCfgPop(btn) {
            var txt = btn.getAttribute('data-help') || '';
            if (!txt) return;
            $cfgPop.text(txt).css({ display: 'block', top: '0px', left: '0px' });
            var r = btn.getBoundingClientRect();
            var pw = $cfgPop.outerWidth() || 280;
            var ph = $cfgPop.outerHeight() || 80;
            var left = Math.max(12, Math.min(r.left, window.innerWidth - pw - 12));
            var top = (r.bottom + ph + 10 <= window.innerHeight) ? (r.bottom + 8) : Math.max(12, r.top - ph - 8);
            $cfgPop.css({ left: left + 'px', top: top + 'px' });
        }
        $(document).on('click', '.cfg-help-tip', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if ($cfgPop.is(':visible') && $cfgPop.data('owner') === this) {
                fecharCfgPop();
            } else {
                $cfgPop.data('owner', this);
                abrirCfgPop(this);
            }
        });
        $(document).on('click', function (e) {
            if (!$(e.target).closest('#cfgHelpPopover, .cfg-help-tip').length) fecharCfgPop();
        });
        $(document).on('keydown', function (e) { if (e.key === 'Escape') fecharCfgPop(); });
        window.addEventListener('scroll', fecharCfgPop, { passive: true, capture: true });
        window.addEventListener('resize', fecharCfgPop, { passive: true });
        $(document).on('click', '.nav-tabs a, .pc-tabs a, .pc-tabs button', fecharCfgPop);

        // Controles da pílula Site e Roteamento
        $(document).on('change', 'input[name="vit_routing_mode"]', function () {
            $('.cfg-mode-card').removeClass('is-selected');
            $(this).closest('.cfg-mode-card').addClass('is-selected');
        });
        $('#cfgVitClearSubsBtn').on('click', function () {
            $('#cfgVitSubPainel, #cfgVitSubLoja').val('');
        });
        $('#cfgVitFillSubsBtn').on('click', function () {
            var curDom = $.trim($('#cfgVitDomPrincipal').val());
            var dom = curDom ? curDom.replace(/^(www|painel|loja|app)\./i, '') : ($(this).attr('data-dom') || 'sitedousuario.com');
            if (!curDom) $('#cfgVitDomPrincipal').val(dom);
            $('#cfgVitSubPainel').val('painel.' + dom);
            $('#cfgVitSubLoja').val('loja.' + dom);
        });
        $('#cfgVitSaveRoutingBtn').on('click', function () {
            var $btn = $(this).prop('disabled', true);
            $.post('<?= site_url('vitrine_admin/salvar_config') ?>', {
                secao: 'dominios',
                routing_mode: $('input[name="vit_routing_mode"]:checked').val() || 'erp_root',
                dominio_principal: $('#cfgVitDomPrincipal').val(),
                subdominio_painel: $('#cfgVitSubPainel').val(),
                subdominio_loja: $('#cfgVitSubLoja').val(),
                aceitar_subdominios: $('#cfgVitAceitarSub').is(':checked') ? 1 : 0,
                urls_amigaveis: $('#cfgVitUrlsAmigaveis').is(':checked') ? 1 : 0
            }, function (res) {
                if (res && res.ok) {
                    if (res.url_publica) {
                        $('#cfgVitPublicUrl').text(res.url_publica);
                        $('#cfgVitOpenLink').attr('href', res.url_publica);
                    }
                    if (typeof window.showMaposToast === 'function') {
                        window.showMaposToast('Roteamento salvo com sucesso!', 'success', 2000);
                    }
                } else if (typeof swal === 'function') {
                    swal('Aviso', (res && res.erro) || 'Não foi possível salvar.', 'warning');
                }
            }, 'json').always(function () {
                $btn.prop('disabled', false);
            });
        });
        $('#cfgVitAtivarHtaccessBtn').on('click', function () {
            var $btn = $(this).prop('disabled', true);
            $.post('<?= site_url('vitrine_admin/ativar_urls_limpas') ?>', {}, function (res) {
                if (res && res.ok) {
                    $btn.remove();
                    if (typeof window.showMaposToast === 'function') {
                        window.showMaposToast(res.mensagem || 'URLs limpas ativadas!', 'success', 2200);
                    }
                } else if (typeof swal === 'function') {
                    swal('Aviso', (res && res.erro) || 'Não foi possível atualizar o .htaccess.', 'warning');
                    $btn.prop('disabled', false);
                }
            }, 'json').fail(function () {
                $btn.prop('disabled', false);
            });
        });

        function escapeOtaHtml(text) {
            return String(text == null ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatOtaBytes(bytes) {
            if (!bytes || bytes <= 0) return '0 B';
            var units = ['B', 'KB', 'MB', 'GB'];
            var i = 0;
            var val = bytes;
            while (val >= 1024 && i < units.length - 1) {
                val = val / 1024;
                i++;
            }
            var dec = i === 0 ? 0 : (val >= 100 ? 0 : 1);
            return val.toFixed(dec).replace('.', ',') + ' ' + units[i];
        }

        function getOtaOptions() {
            return {
                preservar_sql_env: $('#preservar_sql_env').is(':checked'),
                preservar_assets_midias: $('#preservar_assets_midias').is(':checked'),
                preservar_assets_total: false,
                preservar_htaccess: $('#preservar_htaccess').is(':checked')
            };
        }

        function deveUsarModoLotes(file, inspection, batches) {
            if (!file || !inspection || !batches || !batches.length) return false;
            for (var i = 0; i < batches.length; i++) {
                if (batches[i].isChunkedFile) return true;
            }
            if (otaMaxUploadBytes > 0 && file.size > otaMaxUploadBytes) return true;
            if (batches.length > 1 && file.size > (4 * 1024 * 1024)) return true;
            return false;
        }

        function inspecionarArquivoZipSelecionado() {
            var input = document.getElementById('arquivo_zip');
            var $info = $('#otaFileInfo');
            var $preview = $('#otaPreviewBox');
            var $err = $('#otaFileError');
            otaLastInspection = null;
            otaLastBatches = [];

            if (!input || !input.files || !input.files.length) {
                $err.hide().text('');
                $info.hide().text('');
                $preview.hide().empty();
                return Promise.resolve(false);
            }

            var file = input.files[0];
            var sizeLabel = formatOtaBytes(file.size);
            $info.text(file.name + ' — ' + sizeLabel).show();

            if (!/\.zip$/i.test(file.name)) {
                $preview.hide().empty();
                $err.text('Formato inválido. Selecione um arquivo com extensão .zip.').show();
                return Promise.resolve(false);
            }

            if (file.size > otaMaxClientBytes) {
                $preview.hide().empty();
                $err.text('O arquivo (' + sizeLabel + ') excede o máximo suportado (' + otaMaxClientLabel + ').').show();
                return Promise.resolve(false);
            }

            if (!window.OtaZipSplitter) {
                if (otaMaxUploadBytes > 0 && file.size > otaMaxUploadBytes) {
                    $err.text('O arquivo (' + sizeLabel + ') excede o limite do servidor (' + otaMaxUploadLabel + ').').show();
                    return Promise.resolve(false);
                }
                $err.hide().text('');
                return Promise.resolve(true);
            }

            var mySeq = ++otaInspectSeq;
            $err.hide().text('');
            $preview.html('<i class="bx bx-loader-alt bx-spin"></i> Analisando conteúdo do pacote ZIP...').show();

            return window.OtaZipSplitter.inspectZip(file, getOtaOptions()).then(function (insp) {
                if (mySeq !== otaInspectSeq) return false;
                var batches = window.OtaZipSplitter.createBatches(insp.toUpload, {
                    serverMaxBytes: otaMaxUploadBytes
                });
                otaLastInspection = insp;
                otaLastBatches = batches;

                if (!insp.toUpload.length && !insp.preserved.length) {
                    $preview.hide().empty();
                    $err.text('Nenhum arquivo aplicável encontrado dentro de htdocs/ neste ZIP.').show();
                    return false;
                }

                var chunkedCount = 0;
                for (var c = 0; c < batches.length; c++) {
                    if (batches[c].isChunkedFile) chunkedCount++;
                }

                var html = '<div><strong>Arquivos para atualizar:</strong> ' + insp.toUpload.length +
                    ' • <strong>Preservados:</strong> ' + insp.preserved.length;
                if (deveUsarModoLotes(file, insp, batches)) {
                    html += ' • <strong>Envio em lotes:</strong> ' + batches.length + ' parte(s)';
                    if (chunkedCount > 0) {
                        html += ' (' + chunkedCount + ' grande(s) em pedaços)';
                    }
                } else {
                    html += ' • <strong>Envio direto</strong>';
                }
                html += '</div>';

                $preview.html(html).show();
                $err.hide().text('');
                return true;
            }).catch(function (err) {
                if (mySeq !== otaInspectSeq) return false;
                $preview.hide().empty();
                $err.text((err && err.message) ? err.message : 'Não foi possível ler a estrutura deste arquivo ZIP.').show();
                return false;
            });
        }

        function atualizarAvisoSensivel() {
            var envOk = $('#preservar_sql_env').is(':checked');
            var midiasOk = $('#preservar_assets_midias').is(':checked');
            var htaccessOk = $('#preservar_htaccess').is(':checked');
            if (!envOk || !midiasOk || !htaccessOk) {
                $('#otaSensitiveWarning').slideDown(150);
            } else {
                $('#otaSensitiveWarning').slideUp(150);
            }
        }

        $('#arquivo_zip').on('change', function () {
            inspecionarArquivoZipSelecionado();
        });

        $('#preservar_sql_env, #preservar_assets_midias, #preservar_htaccess').on('change', function () {
            atualizarAvisoSensivel();
            var input = document.getElementById('arquivo_zip');
            if (input && input.files && input.files.length) {
                inspecionarArquivoZipSelecionado();
            }
        });

        function readCurrentCsrf() {
            var tokenName = $('meta[name="csrf-token-name"]').attr('content') || '';
            var cookieName = $('meta[name="csrf-cookie-name"]').attr('content') || '';
            var val = '';
            if (cookieName && typeof getCookie === 'function') {
                val = getCookie(cookieName) || '';
            }
            return { name: tokenName, cookie: cookieName, value: val };
        }

        function setOtaUiRunning(running) {
            otaBatchRunning = running;
            $('#arquivo_zip, #preservar_sql_env, #preservar_assets_midias, #preservar_htaccess').prop('disabled', running);
            $('#btnAplicarZip').prop('disabled', running);
            if (running) {
                $('#btnFecharModalZip').hide();
                $('#btnCancelarOtaLotes').show().prop('disabled', false).find('.button__text2').text('Cancelar envio');
                $('#otaProgressBox').show();
                $('#btnAplicarZip').find('.button__text2').text('Enviando...');
            } else {
                $('#btnCancelarOtaLotes').hide();
                $('#btnFecharModalZip').show();
                $('#btnAplicarZip').find('.button__text2').text('Aplicar Atualização');
            }
        }

        function updateOtaProgress(pct, title, sub) {
            var p = Math.max(0, Math.min(100, Math.round(pct)));
            $('#otaProgressFill').css('width', p + '%');
            $('#otaProgressPct').text(p + '%');
            if (title) $('#otaProgressTitle').text(title);
            if (sub) $('#otaProgressSub').text(sub);
        }

        function postFormWithRetry(url, buildFormDataFn, maxRetries) {
            var attempt = 0;
            function runAttempt() {
                var fd = buildFormDataFn();
                return fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                }).then(function (res) {
                    return res.text().then(function (txt) {
                        var data = null;
                        try {
                            data = JSON.parse(txt);
                        } catch (e) {
                            data = null;
                        }
                        if (!res.ok) {
                            var errMsg = (data && data.message) ? data.message : ('Erro HTTP ' + res.status);
                            var err = new Error(errMsg);
                            err.httpStatus = res.status;
                            err.data = data;
                            throw err;
                        }
                        return data || {};
                    });
                }).catch(function (err) {
                    var status = err && err.httpStatus ? err.httpStatus : 0;
                    if (attempt < maxRetries && (status === 0 || status >= 500)) {
                        attempt++;
                        return new Promise(function (resolve) {
                            setTimeout(resolve, 800 * attempt);
                        }).then(runAttempt);
                    }
                    throw err;
                });
            }
            return runAttempt();
        }

        $('#btnCancelarOtaLotes').on('click', function () {
            if (!otaBatchRunning) return;
            otaBatchCancelRequested = true;
            $(this).prop('disabled', true).find('.button__text2').text('Cancelando...');
            $('#otaProgressSub').text('Cancelando após concluir o lote em andamento...');
        });

        async function executarAtualizacaoEmLotes(file, insp, batches) {
            var csrf = readCurrentCsrf();
            var currentCsrfVal = csrf.value;
            var opts = getOtaOptions();

            var agg = {
                zip_name: file.name,
                updated_count: 0,
                preserved_count: insp.preserved.length,
                ignored_count: insp.ignoredCount,
                skipped_large_count: 0,
                error_count: 0,
                batches_total: batches.length,
                updated_sample: [],
                preserved_sample: insp.preserved.slice(0, 25),
                skipped_large_sample: [],
                errors: [],
                cancelled: false
            };

            otaBatchCancelRequested = false;
            setOtaUiRunning(true);
            updateOtaProgress(2, 'Iniciando atualização em ' + batches.length + ' lote(s)...', 'Preparando primeiro mini-pacote...');

            var totalArquivos = insp.toUpload.length;
            var totalRequests = batches.totalRequests || batches.length;
            var doneRequests = 0;
            var processados = 0;

            function syncCsrfFromResponse(resp) {
                if (resp && resp.csrf_hash) {
                    currentCsrfVal = resp.csrf_hash;
                }
                if (typeof window.setCsrfTokenInAllForms === 'function' && csrf.name && csrf.cookie) {
                    window.setCsrfTokenInAllForms(csrf.name, csrf.cookie);
                }
            }

            function appendBasePostFields(fd, isFinal) {
                if (csrf.name) {
                    var freshCookie = (csrf.cookie && typeof getCookie === 'function') ? (getCookie(csrf.cookie) || '') : '';
                    fd.append(csrf.name, currentCsrfVal || freshCookie);
                }
                fd.append('preservar_sql_env', opts.preservar_sql_env ? '1' : '0');
                fd.append('preservar_assets_midias', opts.preservar_assets_midias ? '1' : '0');
                fd.append('preservar_htaccess', opts.preservar_htaccess ? '1' : '0');
                fd.append('is_final', isFinal ? '1' : '0');
            }

            function accumulateApplyResponse(resp) {
                if (!resp) return;
                agg.updated_count += parseInt(resp.updated_count, 10) || 0;
                agg.error_count += parseInt(resp.error_count, 10) || 0;
                if (Array.isArray(resp.updated_sample)) {
                    for (var u = 0; u < resp.updated_sample.length && agg.updated_sample.length < 25; u++) {
                        agg.updated_sample.push(resp.updated_sample[u]);
                    }
                }
                if (Array.isArray(resp.errors)) {
                    for (var er = 0; er < resp.errors.length && agg.errors.length < 25; er++) {
                        agg.errors.push(resp.errors[er]);
                    }
                }
            }

            try {
                for (var i = 0; i < batches.length; i++) {
                    if (otaBatchCancelRequested) {
                        agg.cancelled = true;
                        break;
                    }

                    var batch = batches[i];
                    var loteNum = i + 1;
                    var isFinal = (i === batches.length - 1);

                    if (!batch.isChunkedFile) {
                        var miniBlob = await window.OtaZipSplitter.buildMiniZipBlob(file, batch.items);
                        updateOtaProgress(
                            (doneRequests / totalRequests) * 100,
                            'Enviando lote ' + loteNum + ' de ' + batches.length + '...',
                            'Compactando ' + batch.items.length + ' arquivo(s) (' + processados + ' de ' + totalArquivos + ' processados)...'
                        );

                        var resp = await postFormWithRetry(otaBatchUrl, function () {
                            var fd = new FormData();
                            appendBasePostFields(fd, isFinal);
                            fd.append('arquivo_zip', miniBlob, 'lote_' + loteNum + '.zip');
                            return fd;
                        }, 2);

                        syncCsrfFromResponse(resp);
                        accumulateApplyResponse(resp);
                        doneRequests += 1;
                        processados += batch.items.length;

                        updateOtaProgress(
                            (doneRequests / totalRequests) * 100,
                            'Lote ' + loteNum + ' de ' + batches.length + ' aplicado',
                            processados + ' de ' + totalArquivos + ' arquivo(s) processado(s)...'
                        );
                    } else {
                        var chunkedZip = await window.OtaZipSplitter.prepareSingleFileMiniZip(file, batch.items[0]);
                        var chunkSize = batch.chunkSizeBytes || batches.chunkSizeBytes || Math.floor(2.5 * 1024 * 1024);
                        var realChunkTotal = Math.max(1, Math.ceil(chunkedZip.totalSize / chunkSize));
                        if (realChunkTotal !== batch.chunkTotal) {
                            totalRequests = Math.max(doneRequests + realChunkTotal, totalRequests + (realChunkTotal - batch.chunkTotal));
                        }
                        var uploadId = 'ota_' + Date.now() + '_' + i + '_' + Math.random().toString(36).slice(2, 10);
                        var fileLabel = batch.relPath || (batch.items[0] ? batch.items[0].relPath : ('lote_' + loteNum));

                        for (var ci = 0; ci < realChunkTotal; ci++) {
                            if (otaBatchCancelRequested) {
                                agg.cancelled = true;
                                break;
                            }

                            var start = ci * chunkSize;
                            var end = Math.min(chunkedZip.totalSize, start + chunkSize);
                            var sliceBlob = chunkedZip.slice(start, end);
                            var isFinalChunk = isFinal && (ci === realChunkTotal - 1);

                            updateOtaProgress(
                                (doneRequests / totalRequests) * 100,
                                'Enviando arquivo em pedaços (lote ' + loteNum + ' de ' + batches.length + ')...',
                                fileLabel + ' — parte ' + (ci + 1) + ' de ' + realChunkTotal + ' (' + formatOtaBytes(chunkedZip.totalSize) + ')'
                            );

                            var chunkResp = await postFormWithRetry(otaChunkUrl, function () {
                                var fd = new FormData();
                                appendBasePostFields(fd, isFinalChunk);
                                fd.append('upload_id', uploadId);
                                fd.append('chunk_index', String(ci));
                                fd.append('chunk_total', String(realChunkTotal));
                                fd.append('rel_path', fileLabel);
                                fd.append('chunk_blob', sliceBlob, 'chunk_' + ci + '.part');
                                return fd;
                            }, 2);

                            syncCsrfFromResponse(chunkResp);
                            doneRequests += 1;

                            if (chunkResp && chunkResp.completed) {
                                if (chunkResp.skipped_server_limit) {
                                    agg.skipped_large_count += 1;
                                    if (agg.skipped_large_sample.length < 25) {
                                        agg.skipped_large_sample.push(
                                            (chunkResp.skipped_file || fileLabel) + ' (' + formatOtaBytes(batch.uncompBytes) + ')'
                                        );
                                    }
                                } else {
                                    accumulateApplyResponse(chunkResp);
                                }
                            }
                        }

                        if (agg.cancelled) {
                            break;
                        }

                        processados += batch.items.length;
                        updateOtaProgress(
                            (doneRequests / totalRequests) * 100,
                            'Arquivo ' + fileLabel + ' processado',
                            processados + ' de ' + totalArquivos + ' arquivo(s) processado(s)...'
                        );
                    }
                }
            } catch (err) {
                agg.error_count++;
                agg.errors.push((err && err.message) ? err.message : 'Falha ao enviar lote ZIP.');
            }

            try {
                updateOtaProgress(100, 'Finalizando atualização...', 'Gerando relatório consolidado...');
                var finResp = await postFormWithRetry(otaFinalizeUrl, function () {
                    var fd = new FormData();
                    if (csrf.name) {
                        var freshCookie = (csrf.cookie && typeof getCookie === 'function') ? (getCookie(csrf.cookie) || '') : '';
                        fd.append(csrf.name, currentCsrfVal || freshCookie);
                    }
                    fd.append('zip_name', agg.zip_name);
                    fd.append('updated_count', String(agg.updated_count));
                    fd.append('preserved_count', String(agg.preserved_count));
                    fd.append('ignored_count', String(agg.ignored_count));
                    fd.append('skipped_large_count', String(agg.skipped_large_count));
                    fd.append('error_count', String(agg.error_count));
                    fd.append('batches_total', String(agg.batches_total));
                    fd.append('cancelled', agg.cancelled ? '1' : '0');
                    fd.append('updated_sample', JSON.stringify(agg.updated_sample));
                    fd.append('preserved_sample', JSON.stringify(agg.preserved_sample));
                    fd.append('skipped_large_sample', JSON.stringify(agg.skipped_large_sample));
                    fd.append('errors', JSON.stringify(agg.errors));
                    return fd;
                }, 1);

                if (finResp && finResp.redirect_url) {
                    otaBatchRunning = false;
                    window.location.href = finResp.redirect_url;
                    return;
                }
            } catch (eFin) {
                setOtaUiRunning(false);
                $('#otaFileError').text((eFin && eFin.message) ? eFin.message : 'Erro ao finalizar atualização em lotes.').show();
                return;
            }

            otaBatchRunning = false;
            window.location.href = '<?= site_url('mapos/configurar?tab=atualizacoes') ?>';
        }

        $('#formAtualizarZip').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            if ($form.data('submitting') || otaBatchRunning) {
                return false;
            }

            inspecionarArquivoZipSelecionado().then(function (ok) {
                if (!ok) {
                    return;
                }

                var input = document.getElementById('arquivo_zip');
                var file = input && input.files ? input.files[0] : null;
                if (!file) return;

                if (window.OtaZipSplitter && otaLastInspection && deveUsarModoLotes(file, otaLastInspection, otaLastBatches)) {
                    executarAtualizacaoEmLotes(file, otaLastInspection, otaLastBatches);
                    return;
                }

                var csrfTokenName = $('meta[name="csrf-token-name"]').attr('content');
                var csrfCookieName = $('meta[name="csrf-cookie-name"]').attr('content');
                if (csrfTokenName && csrfCookieName && typeof getCookie === 'function') {
                    var tokenVal = getCookie(csrfCookieName);
                    var $csrfInput = $form.find('input[name="' + csrfTokenName + '"]');
                    if (!$csrfInput.length) {
                        $csrfInput = $('<input>', { type: 'hidden', name: csrfTokenName }).appendTo($form);
                    }
                    $csrfInput.val(tokenVal || '');
                }

                $form.data('submitting', true);
                $('#btnAplicarZip')
                    .prop('disabled', true)
                    .find('.button__text2')
                    .text('Aplicando...');
                $form[0].submit();
            });
        });

        $('#notifica_whats_select').change(function() {
            if ($(this).val() != "0")
                document.getElementById("notifica_whats").value += $(this).val();
            $(this).prop('selectedIndex', 0);
        });

        var categoriasProdLista = [];
        try {
            categoriasProdLista = JSON.parse($('#produtos_categorias_json').val() || '[]');
            if (!Array.isArray(categoriasProdLista)) categoriasProdLista = [];
        } catch (e) {
            categoriasProdLista = [];
        }

        function renderCategoriasConfig() {
            var $wrap = $('#listaCategoriasConfig').empty();
            $('#produtos_categorias_json').val(JSON.stringify(categoriasProdLista));
            if (!categoriasProdLista.length) {
                $wrap.append('<span style="font-size:12px; color:#64748b;">Nenhuma categoria cadastrada.</span>');
                return;
            }
            $.each(categoriasProdLista, function (_, cat) {
                var $chip = $('<span>', {
                    style: 'display:inline-flex; align-items:center; gap:6px; padding:4px 9px; border-radius:999px; background:#eff6ff; border:1px solid #bfdbfe; color:#1e3a8a; font-size:12.5px; font-weight:600;'
                });
                $chip.append($('<span>').text(cat));
                var $del = $('<button>', {
                    type: 'button',
                    title: 'Excluir categoria',
                    'data-cat': cat,
                    class: 'btn-rem-cat-config',
                    style: 'border:none; background:transparent; color:#dc2626; font-weight:700; font-size:14px; line-height:1; padding:0 2px; cursor:pointer;'
                }).text('×');
                $chip.append($del);
                $wrap.append($chip);
            });
        }

        function executarAcaoCategoriaConfig(acao, nome) {
            $.ajax({
                type: 'POST',
                url: '<?= site_url('produtos/categorias_acao') ?>',
                dataType: 'json',
                data: { acao: acao, nome: nome }
            }).done(function (resp) {
                if (resp && resp.result && Array.isArray(resp.categorias)) {
                    categoriasProdLista = resp.categorias;
                    renderCategoriasConfig();
                }
            });
        }

        $('#btnAddCategoriaConfig').on('click', function () {
            var nome = $.trim($('#inputNovaCategoriaConfig').val());
            if (!nome) return;
            $('#inputNovaCategoriaConfig').val('');
            executarAcaoCategoriaConfig('adicionar', nome);
        });

        $('#inputNovaCategoriaConfig').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $('#btnAddCategoriaConfig').trigger('click');
            }
        });

        $(document).on('click', '.btn-rem-cat-config', function () {
            var cat = $(this).attr('data-cat');
            if (!cat) return;
            executarAcaoCategoriaConfig('excluir', cat);
        });

        renderCategoriasConfig();

        var cfgOrfasItens = [];
        var cfgOrfasXhr = null;

        function fmtBrlCfg(val) {
            return 'R$ ' + Number(val || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function setOrfasChkState(mode) {
            $('.cfg-orfa-chk').each(function () {
                var isPago = $(this).attr('data-pago') === '1';
                if (mode === 'pendentes') {
                    $(this).prop('checked', !isPago);
                } else if (mode === 'todas') {
                    $(this).prop('checked', true);
                } else {
                    $(this).prop('checked', false);
                }
            });
            syncOrfasChkVisual(null);
        }

        function syncOrfasChkVisual(changedChk) {
            if (changedChk) {
                var id = $(changedChk).val();
                var ck = $(changedChk).is(':checked');
                $('.cfg-orfa-chk[value="' + id + '"]').prop('checked', ck);
            }
            var seen = {};
            var count = 0;
            $('.cfg-orfa-chk:checked').each(function () {
                var id = String($(this).val());
                if (!seen[id]) {
                    seen[id] = true;
                    count++;
                }
            });
            $('#btnRemoverDespesasOrfas .button__text2').text(count > 0 ? ('Remover selecionadas (' + count + ')') : 'Remover selecionadas');
        }

        function renderDespesasOrfas(res) {
            cfgOrfasItens = Array.isArray(res && res.itens) ? res.itens : [];
            var total = cfgOrfasItens.length;
            var $box = $('#cfgOrfasStatusBox');
            var $wrap = $('#cfgOrfasResultadosWrap');
            var $badge = $('#cfgOrfasBadge');

            if (total === 0) {
                $badge.text('Limpo');
                $box.removeClass('is-warn').addClass('is-ok')
                    .html('<i class="bx bx-check-circle"></i> Nenhuma despesa órfã encontrada no momento.')
                    .show();
                $wrap.hide();
                $('#cfgOrfasTableBody, #cfgOrfasMobileCards').empty();
                return;
            }

            $badge.text(total + ' encontrada' + (total > 1 ? 's' : ''));
            $box.removeClass('is-ok').addClass('is-warn')
                .html('<i class="bx bx-info-circle"></i> Encontrada(s) <strong>' + total + '</strong> despesa(s) órfã(s) totalizando <strong>' + fmtBrlCfg(res.valor_total || 0) + '</strong> (' + (res.total_pendentes || 0) + ' pendente(s), ' + (res.total_pagas || 0) + ' paga(s)).')
                .show();

            var rowsHtml = [];
            var cardsHtml = [];
            $.each(cfgOrfasItens, function (_, it) {
                var idEsc = escapeOtaHtml(it.id);
                var isPago = parseInt(it.baixado, 10) === 1;
                var checkedAttr = isPago ? '' : ' checked';
                var pill = isPago
                    ? '<span class="cfg-maint-pill is-pago">Pago</span>'
                    : '<span class="cfg-maint-pill is-pend">Pendente</span>';

                rowsHtml.push(
                    '<tr>' +
                    '<td style="text-align:center;"><input type="checkbox" class="cfg-orfa-chk" value="' + idEsc + '" data-pago="' + (isPago ? '1' : '0') + '"' + checkedAttr + '></td>' +
                    '<td><strong>#' + idEsc + '</strong> — ' + escapeOtaHtml(it.descricao) + '</td>' +
                    '<td>' + escapeOtaHtml(it.documento) + ' <span style="opacity:.75;">• ' + escapeOtaHtml(it.motivo) + '</span></td>' +
                    '<td>' + escapeOtaHtml(it.vencimento) + '</td>' +
                    '<td>' + pill + '</td>' +
                    '<td style="text-align:right; font-weight:700; white-space:nowrap;">' + fmtBrlCfg(it.valor) + '</td>' +
                    '</tr>'
                );

                cardsHtml.push(
                    '<div class="cfg-maint-card">' +
                    '<div class="cfg-maint-card-head">' +
                    '<label style="display:inline-flex; align-items:center; gap:8px; margin:0; font-weight:700; cursor:pointer;">' +
                    '<input type="checkbox" class="cfg-orfa-chk" value="' + idEsc + '" data-pago="' + (isPago ? '1' : '0') + '"' + checkedAttr + ' style="margin:0;">' +
                    '<span>#' + idEsc + ' — ' + escapeOtaHtml(it.documento) + '</span>' +
                    '</label>' +
                    pill +
                    '</div>' +
                    '<div style="font-size:12.5px; word-break:break-word;">' + escapeOtaHtml(it.descricao) + '</div>' +
                    '<div class="cfg-maint-card-meta">' +
                    '<span>Motivo: ' + escapeOtaHtml(it.motivo) + '</span>' +
                    '<span>Venc.: ' + escapeOtaHtml(it.vencimento) + '</span>' +
                    '<strong>' + fmtBrlCfg(it.valor) + '</strong>' +
                    '</div>' +
                    '</div>'
                );
            });

            $('#cfgOrfasTableBody').html(rowsHtml.join(''));
            $('#cfgOrfasMobileCards').html(cardsHtml.join(''));
            $wrap.css('display', 'flex');
            syncOrfasChkVisual(null);
        }

        $('#btnVerificarDespesasOrfas').on('click', function () {
            var $btn = $(this);
            if (cfgOrfasXhr && cfgOrfasXhr.readyState !== 4) {
                cfgOrfasXhr.abort();
            }
            $btn.prop('disabled', true).find('.button__text2').text('Verificando...');
            cfgOrfasXhr = $.ajax({
                url: '<?= site_url('mapos/diagnosticarDespesasOrfas') ?>',
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: { _: Date.now() }
            }).done(function (res) {
                cfgOrfasXhr = null;
                if (res && res.result) {
                    renderDespesasOrfas(res);
                } else if (typeof swal === 'function') {
                    swal('Aviso', (res && res.message) || 'Não foi possível verificar as despesas.', 'warning');
                }
            }).fail(function (xhr, status) {
                if (cfgOrfasXhr === xhr) cfgOrfasXhr = null;
                if (status === 'abort' || (xhr && xhr.status === 401)) return;
                if (typeof swal === 'function') {
                    swal('Erro', 'Falha de comunicação ao verificar despesas órfãs.', 'error');
                }
            }).always(function () {
                $btn.prop('disabled', false).find('.button__text2').text('Verificar agora');
            });
        });

        $(document).on('change', '.cfg-orfa-chk', function () {
            syncOrfasChkVisual(this);
        });
        $('#btnOrfasSelPendentes').on('click', function () { setOrfasChkState('pendentes'); });
        $('#btnOrfasSelTodas').on('click', function () { setOrfasChkState('todas'); });
        $('#btnOrfasSelNenhuma').on('click', function () { setOrfasChkState('nenhuma'); });

        $('#btnRemoverDespesasOrfas').on('click', function () {
            var ids = [];
            var seen = {};
            $('.cfg-orfa-chk:checked').each(function () {
                var id = parseInt($(this).val(), 10) || 0;
                if (id > 0 && !seen[id]) {
                    seen[id] = true;
                    ids.push(id);
                }
            });
            if (!ids.length) {
                if (typeof window.showMaposToast === 'function') {
                    window.showMaposToast('Selecione ao menos uma despesa para remover.', 'warning', 2400);
                }
                return;
            }

            var executarLimpeza = function () {
                var $btn = $('#btnRemoverDespesasOrfas').prop('disabled', true);
                $btn.find('.button__text2').text('Removendo...');
                $.ajax({
                    url: '<?= site_url('mapos/limparDespesasOrfas') ?>',
                    type: 'POST',
                    dataType: 'json',
                    timeout: 15000,
                    data: { ids: ids }
                }).done(function (res) {
                    if (res && res.result) {
                        if (typeof window.showMaposToast === 'function') {
                            window.showMaposToast(res.message || 'Despesas removidas!', 'success', 2800);
                        }
                        renderDespesasOrfas({
                            result: true,
                            total: res.total_restante || 0,
                            valor_total: res.valor_restante || 0,
                            total_pendentes: (res.itens || []).filter(function (i) { return parseInt(i.baixado, 10) !== 1; }).length,
                            total_pagas: (res.itens || []).filter(function (i) { return parseInt(i.baixado, 10) === 1; }).length,
                            itens: res.itens || []
                        });
                    } else if (typeof swal === 'function') {
                        swal('Aviso', (res && res.message) || 'Não foi possível remover as despesas.', 'warning');
                    }
                }).fail(function (xhr) {
                    if (xhr && xhr.status === 401) return;
                    if (typeof swal === 'function') {
                        swal('Erro', 'Falha ao remover despesas selecionadas.', 'error');
                    }
                }).always(function () {
                    $btn.prop('disabled', false);
                    syncOrfasChkVisual(null);
                });
            };

            if (typeof Swal !== 'undefined' && typeof Swal.fire === 'function') {
                Swal.fire({
                    title: 'Remover despesas órfãs?',
                    text: 'Serão excluídos ' + ids.length + ' lançamento(s) selecionado(s) de documentos cancelados/excluídos.',
                    type: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Sim, remover',
                    cancelButtonText: 'Cancelar'
                }).then(function (r) {
                    if (r && r.value) executarLimpeza();
                });
            } else if (window.confirm('Remover ' + ids.length + ' despesa(s) órfã(s) selecionada(s)?')) {
                executarLimpeza();
            }
        });
    });
</script>
<style>
    .bkp-auto-shell {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .bkp-hero-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 14px 18px;
        box-sizing: border-box;
    }
    .bkp-hero-card .gh-clean-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: nowrap;
    }
    .bkp-hero-card .gh-clean-title-group {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }
    .bkp-hero-card .gh-clean-title { margin: 0 0 2px; }
    .bkp-cfg-card .ota-card-actions { margin-top: 12px; }
    html.mapos-theme-dark .bkp-hero-card,
    body.dark .bkp-hero-card {
        background: #1e2230;
        border-color: #334155;
        color: #f1f5f9;
    }
    .bkp-brand-icon { background: #1e293b !important; color: #ffffff !important; }
    .bkp-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 11px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        flex: 0 0 auto;
        border: 1px solid #cbd5e1;
        background: #f1f5f9;
        color: #334155;
    }
    .bkp-status-pill.is-ok {
        background: #ecfdf5;
        border-color: #86efac;
        color: #166534;
    }
    .bkp-action-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
        margin-top: 12px;
        width: 100%;
    }
    .bkp-action-grid.is-cols-4 {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
    .bkp-action-grid.is-cols-3 {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        max-width: 780px;
    }
    .bkp-action-grid .button.btn {
        width: 100% !important;
        height: 38px !important;
        min-height: 38px !important;
        padding: 0 !important;
        border-radius: 10px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        box-sizing: border-box !important;
        margin: 0 !important;
        overflow: hidden !important;
    }
    .bkp-action-grid .button__icon {
        flex: 0 0 auto !important;
        height: 100% !important;
        padding: 0 11px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .bkp-action-grid .button__text2 {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
        height: 100% !important;
        padding: 0 12px !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }
    .bkp-install-guide {
        margin-top: 14px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 14px;
        background: #f8fafc;
        color: #1e293b;
    }
    .bkp-install-guide summary {
        cursor: pointer;
        font-weight: 700;
        font-size: 13px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .bkp-guide-steps {
        margin: 10px 0 2px 18px;
        font-size: 12.5px;
        line-height: 1.65;
    }
    .bkp-copy-btn {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        border-radius: 6px;
        padding: 1px 7px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        margin-left: 4px;
    }
    .bkp-form-stack {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-top: 10px;
    }
    .bkp-switch-row {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }
    .bkp-switch-row input { width: 16px; height: 16px; margin: 0; flex: 0 0 auto; }
    .bkp-field-pair {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .bkp-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
        margin: 0;
        font-size: 12px;
        font-weight: 700;
        min-width: 0;
    }
    .bkp-field input, .bkp-field select {
        width: 100% !important;
        max-width: 100%;
        box-sizing: border-box;
        height: 36px;
        margin: 0;
    }
    .bkp-hist-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-top: 8px;
        max-height: 185px;
        overflow-y: auto;
    }
    .bkp-hist-item {
        padding: 7px 10px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }
    .bkp-hist-item strong { font-size: 12px; word-break: break-all; }
    .bkp-hist-item span { font-size: 11px; color: #64748b; }
    .bkp-hist-empty { font-size: 12.5px; color: #64748b; padding: 8px 0; }
    .bkp-batch-status {
        margin-top: 10px;
        padding: 9px 12px;
        border-radius: 8px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e40af;
        font-size: 12.5px;
        font-weight: 600;
    }
    .bkp-batch-status.is-done {
        background: #f0fdf4;
        border-color: #bbf7d0;
        color: #166534;
    }
    .bkp-batch-status.is-warn {
        background: #fffbeb;
        border-color: #fde68a;
        color: #92400e;
    }
    html.mapos-theme-dark .bkp-batch-status {
        background: #1e3a5f;
        border-color: #3b82f6;
        color: #dbeafe;
    }
    html.mapos-theme-dark .bkp-batch-status.is-done {
        background: #064e3b;
        border-color: #10b981;
        color: #a7f3d0;
    }
    html.mapos-theme-dark .bkp-install-guide,
    html.mapos-theme-dark .bkp-hist-item {
        background: #1e2230;
        border-color: #334155;
        color: #e2e8f0;
    }
    html.mapos-theme-dark .bkp-status-pill.is-off {
        background: #1e2230;
        border-color: #475569;
        color: #cbd5e1;
    }
    html.mapos-theme-dark .bkp-status-pill.is-ok {
        background: #064e3b;
        border-color: #10b981;
        color: #a7f3d0;
    }
    html.mapos-theme-dark .bkp-copy-btn {
        background: #0f172a;
        border-color: #475569;
        color: #f8fafc;
    }
    @media (max-width: 960px) {
        .bkp-action-grid,
        .bkp-action-grid.is-cols-4,
        .bkp-action-grid.is-cols-3 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            max-width: none;
        }
        .bkp-action-grid.is-cols-3 > :last-child {
            grid-column: 1 / -1;
        }
    }
    @media (max-width: 680px) {
        .bkp-hero-card .gh-clean-top { flex-wrap: wrap; }
        .bkp-field-pair { grid-template-columns: 1fr; }
    }
    @media (max-width: 520px) {
        .bkp-action-grid,
        .bkp-action-grid.is-cols-4,
        .bkp-action-grid.is-cols-3 {
            grid-template-columns: 1fr;
        }
        .bkp-action-grid.is-cols-3 > :last-child {
            grid-column: auto;
        }
    }
</style>
<script>
    (function ($) {
        function setExtBadge(st) {
            var $b = $('#bkpExtStatusBadge');
            if (!$b.length) return;
            if (st && st.installed) {
                $b.removeClass('is-off').addClass('is-ok')
                    .html('<i class="bx bx-check-circle"></i><span>Extensão conectada</span>');
                $('#btnBkpOpenDlSettings').show();
            }
        }
        document.addEventListener('mapos:backup-ext-ready', function (ev) {
            setExtBadge(ev.detail);
        });
        $(function () {
            if (window.MaposBackupBridge) {
                setExtBadge(window.MaposBackupBridge.getState());
                window.MaposBackupBridge.ping();
            }
            if (window.location.search.indexOf('tab=backup') !== -1 || window.location.hash === '#menuBackup') {
                $('a[href="#menuBackup"]').tab('show');
            }
            $('.bkp-copy-btn[data-copy]').on('click', function () {
                var txt = $(this).attr('data-copy') || '';
                if (navigator.clipboard && txt) {
                    navigator.clipboard.writeText(txt).then(function () {
                        if (window.showMaposToast) window.showMaposToast('Copiado: ' + txt, 'success', 1800);
                    });
                }
            });
            $('#btnBkpOpenDlSettings').on('click', function () {
                if (window.MaposBackupBridge && window.MaposBackupBridge.openDownloadsSettings) {
                    window.MaposBackupBridge.openDownloadsSettings(function (res) {
                        if (!res || !res.ok) {
                            if (window.showMaposToast) window.showMaposToast('Abra chrome://settings/downloads na barra de endereço.', 'info', 3000);
                        }
                    });
                }
            });
            $('#btnBkpManualLink').on('click', function (ev) {
                if (window.MaposBackupBridge && window.MaposBackupBridge.getState().installed) {
                    ev.preventDefault();
                    var sub = ($('#bkpAutoSubpasta').val() || '').trim() || 'MapOS-Backups';
                    var org = $('#bkpAutoOrgMes').is(':checked');
                    var retQtd = parseInt($('#bkpRetencaoQtd').val(), 10) || 0;
                    var limparAnt = $('#bkpLimparAntigos').is(':checked');
                    window.MaposBackupBridge.trigger({
                        url: this.href,
                        subpasta: sub,
                        organizarPorMes: org,
                        retencaoQtd: retQtd,
                        limparAntigos: limparAnt,
                        origem: 'manual'
                    }, function (res) {
                        if (res && res.ok && window.showMaposToast) {
                            window.showMaposToast('Backup salvo em Downloads/' + res.filename, 'success', 3800);
                        }
                    });
                }
            });
            $('#btnBkpSalvarCfg').on('click', function () {
                var $btn = $(this).prop('disabled', true);
                var sub = ($('#bkpAutoSubpasta').val() || '').trim() || 'MapOS-Backups';
                var org = $('#bkpAutoOrgMes').is(':checked');
                var retQtd = parseInt($('#bkpRetencaoQtd').val(), 10) || 0;
                var limparAnt = $('#bkpLimparAntigos').is(':checked');
                $.ajax({
                    url: '<?= site_url('mapos/salvarBackupAutoConfig') ?>',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        ativo: $('#bkpAutoAtivo').is(':checked') ? '1' : '0',
                        frequencia: $('#bkpAutoFreq').val() || 'diario',
                        subpasta_padrao: sub,
                        organizar_por_mes: org ? '1' : '0',
                        alerta_sem_backup_horas: $('#bkpAlertaHoras').val() || '0',
                        retencao_qtd: String(retQtd),
                        limpar_antigos_ext: limparAnt ? '1' : '0'
                    }
                }).done(function (res) {
                    if (res && res.ok) {
                        if (res.config && res.config.subpasta_padrao) {
                            sub = res.config.subpasta_padrao;
                            $('#bkpAutoSubpasta').val(sub);
                        }
                        if (window.MaposBackupBridge && window.MaposBackupBridge.getState().installed && window.MaposBackupBridge.syncConfig) {
                            window.MaposBackupBridge.syncConfig({
                                subpasta: sub,
                                organizarPorMes: org,
                                retencaoQtd: retQtd,
                                limparAntigos: limparAnt
                            });
                        }
                        if (window.showMaposToast) window.showMaposToast(res.message || 'Salvo!', 'success', 2500);
                    } else if (window.showMaposToast) {
                        window.showMaposToast((res && res.message) || 'Erro ao salvar.', 'error', 2800);
                    }
                }).fail(function () {
                    if (window.showMaposToast) window.showMaposToast('Falha ao salvar preferências de backup.', 'error', 2800);
                }).always(function () {
                    $btn.prop('disabled', false);
                });
            });
            var bkpLojasBatch = <?= json_encode($bkpLojasLista, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
            $('#btnBkpTodasLojas').on('click', function () {
                if (!Array.isArray(bkpLojasBatch) || !bkpLojasBatch.length) return;
                var $btn = $(this).prop('disabled', true);
                var $st = $('#bkpBatchStatus').removeClass('is-done is-warn').show();
                var sub = ($('#bkpAutoSubpasta').val() || '').trim() || 'MapOS-Backups';
                var org = $('#bkpAutoOrgMes').is(':checked');
                var retQtd = parseInt($('#bkpRetencaoQtd').val(), 10) || 0;
                var limparAnt = $('#bkpLimparAntigos').is(':checked');
                var hasExt = !!(window.MaposBackupBridge && window.MaposBackupBridge.getState().installed);
                var idx = 0;
                var okCount = 0;

                function refreshLastInfo() {
                    $.getJSON('<?= site_url('mapos/backupAutoConfig') ?>', function (j) {
                        if (j && j.ok && j.config && j.config.ultimo_backup_em) {
                            $('#bkpUltimoTxt').text(j.config.ultimo_backup_em);
                        }
                    });
                }

                function nextLoja() {
                    if (idx >= bkpLojasBatch.length) {
                        $btn.prop('disabled', false);
                        $st.addClass(okCount === bkpLojasBatch.length ? 'is-done' : 'is-warn')
                            .text(okCount + ' de ' + bkpLojasBatch.length + ' backups concluídos.');
                        if (window.showMaposToast) {
                            window.showMaposToast(okCount + ' de ' + bkpLojasBatch.length + ' backups de lojas concluídos.', okCount === bkpLojasBatch.length ? 'success' : 'warning', 4000);
                        }
                        setTimeout(refreshLastInfo, 700);
                        return;
                    }
                    var lj = bkpLojasBatch[idx];
                    idx++;
                    $st.text('Salvando ' + idx + ' de ' + bkpLojasBatch.length + ': ' + lj.nome + '...');

                    if (hasExt) {
                        window.MaposBackupBridge.trigger({
                            url: lj.url,
                            lojaSlug: lj.slug,
                            subpasta: sub,
                            organizarPorMes: org,
                            retencaoQtd: retQtd,
                            limparAntigos: limparAnt,
                            origem: 'multilojas'
                        }, function (res) {
                            if (res && res.ok) okCount++;
                            setTimeout(nextLoja, 350);
                        });
                    } else {
                        var ifr = document.createElement('iframe');
                        ifr.style.display = 'none';
                        ifr.src = lj.url;
                        document.body.appendChild(ifr);
                        okCount++;
                        setTimeout(function () {
                            if (ifr.parentNode) ifr.parentNode.removeChild(ifr);
                        }, 15000);
                        setTimeout(nextLoja, 1200);
                    }
                }
                nextLoja();
            });
            $('#btnBkpTestarAgora').on('click', function () {
                var $btn = $(this).prop('disabled', true);
                var sub = ($('#bkpAutoSubpasta').val() || '').trim() || 'MapOS-Backups';
                var org = $('#bkpAutoOrgMes').is(':checked');
                var retQtd = parseInt($('#bkpRetencaoQtd').val(), 10) || 0;
                var limparAnt = $('#bkpLimparAntigos').is(':checked');
                if (window.MaposBackupBridge && window.MaposBackupBridge.getState().installed) {
                    window.MaposBackupBridge.trigger({
                        url: '<?= site_url('mapos/backupAutoDownload?origem=teste') ?>',
                        subpasta: sub,
                        organizarPorMes: org,
                        retencaoQtd: retQtd,
                        limparAntigos: limparAnt,
                        origem: 'teste'
                    }, function (res) {
                        $btn.prop('disabled', false);
                        if (res && res.ok) {
                            if (window.showMaposToast) window.showMaposToast('Backup salvo sem prompt em Downloads/' + res.filename, 'success', 4200);
                            setTimeout(function () {
                                $.getJSON('<?= site_url('mapos/backupAutoConfig') ?>', function (j) {
                                    if (j && j.ok && j.config && j.config.ultimo_backup_em) {
                                        $('#bkpUltimoTxt').text(j.config.ultimo_backup_em);
                                    }
                                });
                            }, 800);
                        } else if (window.showMaposToast) {
                            window.showMaposToast((res && res.error) || 'Não foi possível acionar a extensão.', 'warning', 3500);
                        }
                    });
                } else {
                    $btn.prop('disabled', false);
                    if (window.showMaposToast) {
                        window.showMaposToast('Instale a extensão primeiro para salvar sem perguntar onde guardar.', 'info', 3500);
                    }
                }
            });
        });
    })(jQuery);
</script>
