<?php
$isDarkEstudio = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$temRemoveBgKey = ! empty($vit_removebg_ativo);
?>
<style>
    html.vit-modal-open,
    body.vit-modal-open {
        overflow: hidden !important;
        overscroll-behavior: none !important;
    }
    html.vit-modal-open .modal-backdrop {
        z-index: 100030 !important;
    }
    #vitrineEstudioModal.vit-estudio-modal {
        position: fixed !important;
        top: 50% !important;
        left: 50% !important;
        right: auto !important;
        bottom: auto !important;
        margin: 0 !important;
        width: min(880px, calc(100vw - 20px)) !important;
        max-width: calc(100vw - 20px) !important;
        transform: translate(-50%, -50%) !important;
        z-index: 100040 !important;
        border-radius: 14px !important;
        overflow: hidden;
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #cbd5e1;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.32);
        box-sizing: border-box;
    }
    #vitrineEstudioModal.vit-estudio-modal.hide:not(.in) {
        display: none !important;
    }
    #vitrineEstudioModal.vit-estudio-modal.in {
        display: flex !important;
        flex-direction: column !important;
    }
    #vitrineEstudioModal.is-dark,
    html.mapos-theme-dark #vitrineEstudioModal {
        background: #1a202c !important;
        color: #f1f5f9 !important;
        border-color: #334155 !important;
    }
    #vitrineEstudioModal * {
        box-sizing: border-box;
    }
    #vitrineEstudioModal .modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 18px;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc !important;
        color: #0f172a !important;
        text-align: left !important;
        flex-shrink: 0;
    }
    #vitrineEstudioModal.is-dark .modal-header,
    html.mapos-theme-dark #vitrineEstudioModal .modal-header {
        background: #141925 !important;
        border-color: #2f384c !important;
        color: #f1f5f9 !important;
    }
    #vitrineEstudioModal .modal-header h5 {
        margin: 0;
        font-size: 15px !important;
        font-weight: 700 !important;
        line-height: 1.3 !important;
        display: flex;
        align-items: center;
        gap: 8px;
        color: inherit !important;
        text-shadow: none !important;
    }
    #vitrineEstudioModal .modal-header .close {
        margin: 0;
        width: 30px;
        height: 30px;
        border-radius: 8px;
        font-size: 20px;
        line-height: 1;
        opacity: 0.78 !important;
        color: #334155 !important;
        text-shadow: none !important;
        float: none !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    #vitrineEstudioModal .modal-header .close:hover {
        opacity: 1 !important;
        background: rgba(148, 163, 184, 0.16);
    }
    #vitrineEstudioModal.is-dark .modal-header .close,
    html.mapos-theme-dark #vitrineEstudioModal .modal-header .close {
        color: #f1f5f9 !important;
    }
    #vitrineEstudioModal .modal-body {
        padding: 12px 16px 12px !important;
        overflow: hidden !important;
        flex: 1 1 0 !important;
        min-height: 0 !important;
        max-height: none !important;
        display: flex !important;
        flex-direction: column !important;
    }
    #vitrineEstudioModal .modal-footer {
        display: flex !important;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: nowrap;
        padding: 12px 18px;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
        flex-shrink: 0;
    }
    #vitrineEstudioModal .modal-footer::before,
    #vitrineEstudioModal .modal-footer::after {
        display: none !important;
        content: none !important;
    }
    #vitrineEstudioModal.is-dark .modal-footer,
    html.mapos-theme-dark #vitrineEstudioModal .modal-footer {
        background: #141925 !important;
        border-color: #2f384c !important;
    }

    /* Abas em linha única arrastável */
    .vit-est-pills {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 6px;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        padding-bottom: 4px;
        margin-bottom: 10px;
        flex: 0 0 auto;
        cursor: grab;
    }
    .vit-est-pills::-webkit-scrollbar { display: none; }
    .vit-est-pill {
        flex: 0 0 auto;
        white-space: nowrap;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 12.5px;
        font-weight: 600;
        height: 32px;
        padding: 0 13px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: background-color .15s, border-color .15s, color .15s;
    }
    .vit-est-pill.vit-est-mob-only {
        display: none;
    }
    .vit-est-preview-dot {
        width: 7px;
        height: 7px;
        border-radius: 999px;
        background: #22c55e;
        display: none;
        flex: 0 0 auto;
    }
    .vit-est-pill.has-image .vit-est-preview-dot {
        display: inline-block;
    }
    .vit-est-pill.is-active {
        background: #0f766e;
        border-color: #0f766e;
        color: #ffffff;
    }
    #vitrineEstudioModal.is-dark .vit-est-pill:not(.is-active),
    html.mapos-theme-dark #vitrineEstudioModal .vit-est-pill:not(.is-active) {
        background: #273043;
        border-color: #3b4761;
        color: #e2e8f0;
    }

    .vit-est-grid {
        flex: 1 1 0;
        min-height: 0;
        overflow: hidden;
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
        gap: 14px;
        align-items: stretch;
    }
    .vit-est-panel {
        min-width: 0;
        min-height: 0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .vit-est-pane {
        display: none;
        min-height: 0;
    }
    .vit-est-pane.is-active {
        display: flex;
        flex-direction: column;
        flex: 1 1 0;
        min-height: 0;
        overflow: hidden;
    }

    .vit-est-dropzone {
        border: 2px dashed #94a3b8;
        border-radius: 10px;
        padding: 28px 16px;
        text-align: center;
        background: #f8fafc;
        cursor: pointer;
        transition: border-color .15s, background .15s;
    }
    .vit-est-dropzone:hover,
    .vit-est-dropzone.is-dragover {
        border-color: #0f766e;
        background: rgba(15, 118, 110, 0.06);
    }
    #vitrineEstudioModal.is-dark .vit-est-dropzone,
    html.mapos-theme-dark #vitrineEstudioModal .vit-est-dropzone {
        background: #141925;
        border-color: #475569;
    }

    .vit-est-search-bar {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 8px;
        align-items: center;
        margin-bottom: 8px;
    }
    .vit-est-search-bar input[type="text"],
    .vit-est-inline-bar input[type="text"],
    .vit-est-inline-bar select {
        width: 100%;
        min-width: 0;
        height: 36px !important;
        margin: 0 !important;
        border-radius: 8px !important;
        border: 1px solid #cbd5e1 !important;
        padding: 0 10px !important;
        font-size: 13px !important;
    }
    .vit-est-inline-bar {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 8px;
        align-items: center;
        margin-top: 10px;
    }
    .vit-est-inline-bar.is-single {
        grid-template-columns: minmax(0, 1fr);
        margin-top: 0;
        margin-bottom: 8px;
    }
    #vitrineEstudioModal select {
        display: block !important;
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        height: 36px !important;
        line-height: 34px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        padding: 0 30px 0 10px !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 10px center !important;
        background-size: 12px 12px !important;
    }
    #vitrineEstudioModal select::picker-icon {
        display: none !important;
    }
    #vitrineEstudioModal.is-dark input[type="text"],
    #vitrineEstudioModal.is-dark select,
    html.mapos-theme-dark #vitrineEstudioModal input[type="text"],
    html.mapos-theme-dark #vitrineEstudioModal select {
        background-color: #141925 !important;
        border-color: #3b4761 !important;
        color: #f1f5f9 !important;
    }
    #vitrineEstudioModal.is-dark select,
    html.mapos-theme-dark #vitrineEstudioModal select {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
    }

    .vit-est-search-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 8px;
    }
    .vit-est-chip-toggle {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 28px;
        padding: 0 10px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        user-select: none;
        margin: 0 !important;
    }
    .vit-est-chip-toggle input {
        margin: 0 !important;
    }
    #vitrineEstudioModal.is-dark .vit-est-chip-toggle,
    html.mapos-theme-dark #vitrineEstudioModal .vit-est-chip-toggle {
        background: #273043;
        border-color: #3b4761;
        color: #e2e8f0;
    }
    .vit-est-ext-link {
        font-size: 11.5px;
        font-weight: 600;
        color: #0284c7 !important;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .vit-est-ext-link:hover {
        text-decoration: underline;
    }

    .vit-est-status {
        font-size: 12px;
        margin-bottom: 6px;
        color: #64748b;
        min-height: 16px;
    }
    #vitrineEstudioModal.is-dark .vit-est-status,
    html.mapos-theme-dark #vitrineEstudioModal .vit-est-status {
        color: #94a3b8;
    }
    .vit-est-results {
        flex: 1 1 0;
        min-height: 0;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        grid-auto-rows: max-content;
        gap: 8px;
        overflow-y: auto;
        overflow-x: hidden;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        padding: 2px;
        scrollbar-width: thin;
    }
    .vit-est-thumb-btn {
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 4px;
        background: #ffffff;
        cursor: pointer;
        aspect-ratio: 1 / 1;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        transition: border-color .15s, transform .12s, box-shadow .15s;
    }
    .vit-est-thumb-btn:hover {
        border-color: #0f766e;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(15, 118, 110, 0.16);
    }
    .vit-est-thumb-btn.is-selected {
        border: 2px solid #0f766e;
        box-shadow: 0 0 0 2px rgba(15, 118, 110, 0.18);
    }
    .vit-est-thumb-btn img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
    }

    /* Palco de prévia */
    .vit-est-stage-box {
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        padding: 10px 12px;
        background: #f8fafc;
        display: flex;
        flex-direction: column;
        gap: 8px;
        flex: 1 1 0;
        min-height: 0;
        overflow-y: auto;
        overflow-x: hidden;
        overscroll-behavior: contain;
    }
    #vitrineEstudioModal.is-dark .vit-est-stage-box,
    html.mapos-theme-dark #vitrineEstudioModal .vit-est-stage-box {
        background: #141925;
        border-color: #334155;
    }
    .vit-est-stage-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .vit-est-stage-label {
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
    }
    .vit-est-seg {
        display: inline-flex;
        border-radius: 999px;
        padding: 2px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        gap: 2px;
    }
    #vitrineEstudioModal.is-dark .vit-est-seg,
    html.mapos-theme-dark #vitrineEstudioModal .vit-est-seg {
        background: #1e2433;
        border-color: #3b4761;
    }
    .vit-est-seg button {
        border: none;
        background: transparent;
        color: #475569;
        font-size: 11px;
        font-weight: 700;
        height: 24px;
        padding: 0 9px;
        border-radius: 999px;
        cursor: pointer;
        white-space: nowrap;
        transition: background-color .15s, color .15s;
    }
    #vitrineEstudioModal.is-dark .vit-est-seg button,
    html.mapos-theme-dark #vitrineEstudioModal .vit-est-seg button {
        color: #cbd5e1;
    }
    .vit-est-seg button.is-active {
        background: #0f766e;
        color: #ffffff !important;
    }
    .vit-est-seg.is-modes {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(0, 1fr));
        width: 100%;
    }
    .vit-est-seg.is-modes button {
        height: 28px;
        font-size: 11.5px;
        text-align: center;
    }

    .vit-est-canvas-frame {
        width: 100%;
        flex: 1 1 0;
        min-height: 150px;
        max-height: 270px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        position: relative;
    }
    .vit-est-canvas-frame.is-transparent-bg {
        background-image:
            linear-gradient(45deg, #e2e8f0 25%, transparent 25%),
            linear-gradient(-45deg, #e2e8f0 25%, transparent 25%),
            linear-gradient(45deg, transparent 75%, #e2e8f0 75%),
            linear-gradient(-45deg, transparent 75%, #e2e8f0 75%);
        background-size: 16px 16px;
        background-position: 0 0, 0 8px, 8px -8px, -8px 0;
        background-color: #ffffff;
    }
    .vit-est-canvas-frame.is-banner {
        aspect-ratio: 16 / 7;
    }
    #vitEstCanvas {
        max-width: 100%;
        max-height: 100%;
        display: block;
    }
    .vit-est-placeholder {
        text-align: center;
        padding: 18px;
        font-size: 12.5px;
        color: #64748b;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
    }
    .vit-est-placeholder i {
        font-size: 28px;
        opacity: 0.45;
    }

    .vit-est-bg-action {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 36px 36px;
        gap: 6px;
        align-items: center;
    }
    .vit-est-icon-btn.is-active {
        background: #0f766e !important;
        border-color: #0f766e !important;
        color: #ffffff !important;
    }

    /* Overlay e barra interativa de recorte */
    .vit-est-crop-overlay {
        position: absolute;
        inset: 0;
        overflow: hidden;
        display: none;
        touch-action: none;
        user-select: none;
        -webkit-user-select: none;
        z-index: 4;
    }
    #vitEstStagePanel.is-cropping .vit-est-crop-overlay {
        display: block;
    }
    .vit-est-crop-box {
        position: absolute;
        border: 2px solid #14b8a6;
        box-shadow: 0 0 0 9999px rgba(15, 23, 42, 0.56);
        cursor: move;
        box-sizing: border-box;
        touch-action: none;
    }
    .vit-est-crop-grid {
        position: absolute;
        inset: 0;
        pointer-events: none;
        background-image:
            linear-gradient(to right, rgba(255, 255, 255, 0.48) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(255, 255, 255, 0.48) 1px, transparent 1px);
        background-size: 33.333% 33.333%;
    }
    .vit-est-crop-h {
        position: absolute;
        width: 12px;
        height: 12px;
        background: #ffffff;
        border: 2px solid #0f766e;
        border-radius: 3px;
        box-sizing: border-box;
        transform: translate(-50%, -50%);
        touch-action: none;
    }
    .vit-est-crop-h::after {
        content: '';
        position: absolute;
        inset: -10px;
    }
    .vit-est-crop-h[data-handle="nw"] { left: 0; top: 0; cursor: nwse-resize; }
    .vit-est-crop-h[data-handle="n"]  { left: 50%; top: 0; cursor: ns-resize; }
    .vit-est-crop-h[data-handle="ne"] { left: 100%; top: 0; cursor: nesw-resize; }
    .vit-est-crop-h[data-handle="e"]  { left: 100%; top: 50%; cursor: ew-resize; }
    .vit-est-crop-h[data-handle="se"] { left: 100%; top: 100%; cursor: nwse-resize; }
    .vit-est-crop-h[data-handle="s"]  { left: 50%; top: 100%; cursor: ns-resize; }
    .vit-est-crop-h[data-handle="sw"] { left: 0; top: 100%; cursor: nesw-resize; }
    .vit-est-crop-h[data-handle="w"]  { left: 0; top: 50%; cursor: ew-resize; }

    .vit-est-crop-bar {
        display: none;
        flex-direction: column;
        gap: 8px;
    }
    #vitEstStagePanel.is-cropping .vit-est-crop-bar {
        display: flex;
    }
    #vitEstStagePanel.is-cropping .vit-est-seg.is-modes,
    #vitEstStagePanel.is-cropping .vit-est-bg-action,
    #vitEstStagePanel.is-cropping .vit-est-sliders {
        display: none !important;
    }
    .vit-est-crop-top {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 32px;
        gap: 6px;
        align-items: center;
    }
    .vit-est-icon-btn.is-sm {
        width: 32px;
        height: 32px;
        font-size: 16px;
        border-radius: 8px;
    }
    .vit-est-seg.is-crop-ratios {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        width: 100%;
    }
    .vit-est-seg.is-crop-ratios button {
        height: 28px;
        font-size: 11.5px;
        text-align: center;
        padding: 0 4px;
    }
    .vit-est-crop-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px;
    }
    .vit-est-crop-actions .button.btn {
        width: 100% !important;
        min-width: 0;
    }
    .vit-est-icon-btn {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 18px;
        transition: background-color .15s, border-color .15s;
    }
    .vit-est-icon-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }
    .vit-est-icon-btn:not(:disabled):hover {
        background: #e2e8f0;
    }
    #vitrineEstudioModal.is-dark .vit-est-icon-btn,
    html.mapos-theme-dark #vitrineEstudioModal .vit-est-icon-btn {
        background: #273043;
        border-color: #3b4761;
        color: #e2e8f0;
    }

    .vit-est-sliders {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 6px;
        font-size: 11.5px;
    }
    .vit-est-sliders label {
        display: flex;
        flex-direction: column;
        gap: 2px;
        margin: 0 !important;
        font-weight: 600;
        color: #475569;
    }
    #vitrineEstudioModal.is-dark .vit-est-sliders label,
    html.mapos-theme-dark #vitrineEstudioModal .vit-est-sliders label {
        color: #cbd5e1;
    }
    .vit-est-sliders .vit-est-sl-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .vit-est-sliders input[type="range"] {
        width: 100%;
        margin: 0;
        accent-color: #0f766e;
    }

    .vit-est-bar-wrap {
        height: 4px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
        display: none;
    }
    .vit-est-bar-wrap.is-active {
        display: block;
    }
    .vit-est-bar {
        height: 100%;
        width: 0%;
        background: #0f766e;
        transition: width .2s ease;
    }
    .vit-est-progress {
        font-size: 11.5px;
        font-weight: 600;
        color: #0f766e;
        min-height: 16px;
    }
    #vitrineEstudioModal.is-dark .vit-est-progress,
    html.mapos-theme-dark #vitrineEstudioModal .vit-est-progress {
        color: #5eead4;
    }

    /* Faixa de fotos já salvas do produto */
    .vit-est-saved-strip {
        flex: 0 0 auto;
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px solid #e2e8f0;
        display: none;
    }
    #vitrineEstudioModal.is-dark .vit-est-saved-strip,
    html.mapos-theme-dark #vitrineEstudioModal .vit-est-saved-strip {
        border-color: #2f384c;
    }
    .vit-est-saved-title {
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
        margin-bottom: 8px;
    }
    .vit-est-saved-list {
        display: flex;
        flex-wrap: nowrap;
        align-items: stretch;
        gap: 8px;
        overflow-x: auto;
        padding: 4px 2px 6px;
    }
    .vit-est-saved-item {
        flex: 0 0 74px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 3px;
        background: #ffffff;
        position: relative;
        display: flex;
        flex-direction: column;
        gap: 3px;
    }
    .vit-est-saved-item.is-capa {
        border-color: #0f766e;
        box-shadow: 0 0 0 1px #0f766e;
    }
    #vitrineEstudioModal.is-dark .vit-est-saved-item,
    html.mapos-theme-dark #vitrineEstudioModal .vit-est-saved-item {
        background: #273043;
        border-color: #3b4761;
    }
    .vit-est-saved-item img {
        width: 100%;
        height: 64px;
        object-fit: contain;
        padding: 2px;
        background: #ffffff;
        border-radius: 5px;
        cursor: pointer;
        display: block;
    }
    .vit-est-saved-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 2px;
    }
    .vit-est-saved-actions button {
        flex: 1 1 0;
        height: 20px;
        padding: 0 3px;
        border: none;
        border-radius: 4px;
        background: #f1f5f9;
        color: #334155;
        font-size: 9.5px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
    }
    .vit-est-saved-actions button.is-capa-btn {
        background: #0f766e;
        color: #ffffff;
        cursor: default;
    }
    .vit-est-saved-actions button.is-del {
        flex: 0 0 20px;
        background: #fee2e2;
        color: #dc2626;
    }

    /* Botões .button.btn padrão global */
    #vitrineEstudioModal .button.btn {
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
    #vitrineEstudioModal .button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100%;
        padding: 0 10px;
    }
    #vitrineEstudioModal .button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        height: 100%;
        padding: 0 12px;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    @media (max-width: 760px) {
        .vit-est-pill.vit-est-mob-only {
            display: inline-flex;
        }
        #vitrineEstudioModal .modal-body {
            padding: 10px 12px 10px !important;
        }
        .vit-est-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 0;
        }
        #vitrineEstudioModal:not(.is-mob-preview) #vitEstStagePanel {
            display: none !important;
        }
        #vitrineEstudioModal.is-mob-preview #vitEstSourcePanel {
            display: none !important;
        }
        #vitrineEstudioModal.is-mob-preview #vitEstStagePanel {
            display: flex !important;
        }
        .vit-est-results {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            max-height: none;
        }
        .vit-est-canvas-frame {
            max-height: 290px;
        }
        .vit-est-search-bar {
            grid-template-columns: minmax(0, 1fr) auto;
        }
        #vitrineEstudioModal .modal-footer {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        #vitrineEstudioModal .modal-footer .button.btn {
            width: 100% !important;
        }
    }
</style>

<div id="vitrineEstudioModal" class="modal hide fade vit-estudio-modal mapos-modal-zeroscroll<?= $isDarkEstudio ? ' is-dark' : '' ?>" tabindex="-1" role="dialog" aria-labelledby="vitEstModalLabel" aria-hidden="true">
    <div class="modal-header">
        <h5 id="vitEstModalLabel"><i class="bx bx-images"></i> Estúdio de Fotos</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">×</button>
    </div>
    <div class="modal-body">
        <div class="vit-est-pills" id="vitEstTabs">
            <button type="button" class="vit-est-pill is-active" data-est-tab="pesquisa"><i class="bx bx-search-alt"></i> Pesquisar Online</button>
            <button type="button" class="vit-est-pill" data-est-tab="upload"><i class="bx bx-upload"></i> Enviar / Colar</button>
            <button type="button" class="vit-est-pill" data-est-tab="ia"><i class="bx bxs-magic-wand"></i> Gerar IA</button>
            <button type="button" class="vit-est-pill vit-est-mob-only" data-est-tab="preview" id="vitEstTabPreview"><i class="bx bx-image"></i> Prévia / Fundo <span class="vit-est-preview-dot"></span></button>
        </div>

        <div class="vit-est-grid">
            <div class="vit-est-panel" id="vitEstSourcePanel">
                <!-- Aba Pesquisa Online -->
                <div class="vit-est-pane is-active" data-est-pane="pesquisa">
                    <div class="vit-est-search-bar">
                        <input type="text" id="vitEstSearchQuery" placeholder="Ex: Tela iPhone 13 original">
                        <button type="button" id="vitEstBtnSearch" class="button btn btn-primary">
                            <span class="button__icon"><i class="bx bx-search"></i></span>
                            <span class="button__text2">Buscar</span>
                        </button>
                    </div>
                    <div class="vit-est-search-meta">
                        <label class="vit-est-chip-toggle">
                            <input type="checkbox" id="vitEstFundoBrancoCheck" checked> Fundo branco
                        </label>
                        <a href="#" id="vitEstExtGoogleLink" class="vit-est-ext-link" target="_blank" rel="noopener noreferrer">
                            <i class="bx bx-link-external"></i> Abrir no Google Imagens
                        </a>
                    </div>
                    <div id="vitEstSearchStatus" class="vit-est-status"></div>
                    <div class="vit-est-results" id="vitEstResultsGrid"></div>
                </div>

                <!-- Aba Enviar / Colar -->
                <div class="vit-est-pane" data-est-pane="upload">
                    <div class="vit-est-dropzone" id="vitEstDropzone">
                        <i class="bx bx-cloud-upload" style="font-size: 32px; color: #0f766e;"></i>
                        <div style="font-weight: 700; margin-top: 6px; font-size: 13.5px;">Clique, arraste ou pressione Ctrl+V</div>
                        <div style="font-size: 12px; opacity: .7; margin-top: 4px;">JPG, PNG ou WebP</div>
                        <input type="file" id="vitEstFileInput" accept="image/*" style="display: none;">
                    </div>
                    <div class="vit-est-inline-bar">
                        <input type="text" id="vitEstImportUrl" placeholder="Colar link direto https://...">
                        <button type="button" id="vitEstBtnImportUrl" class="button btn btn-info">
                            <span class="button__icon"><i class="bx bx-link"></i></span>
                            <span class="button__text2">Importar</span>
                        </button>
                    </div>
                </div>

                <!-- Aba Gerar IA -->
                <div class="vit-est-pane" data-est-pane="ia">
                    <div class="vit-est-inline-bar is-single">
                        <input type="text" id="vitEstAiPrompt" placeholder="Descreva o produto ou serviço...">
                    </div>
                    <div class="vit-est-inline-bar" style="margin-top: 0;">
                        <select id="vitEstAiStyle">
                            <option value="produto">Foto comercial em fundo branco</option>
                            <option value="servico">Imagem de serviço técnico</option>
                            <option value="banner">Banner promocional</option>
                        </select>
                        <button type="button" id="vitEstBtnGenerateAi" class="button btn btn-success">
                            <span class="button__icon"><i class="bx bxs-magic-wand"></i></span>
                            <span class="button__text2">Gerar</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Palco de Prévia + Remover Fundo -->
            <div class="vit-est-panel" id="vitEstStagePanel">
                <div class="vit-est-stage-box">
                    <div class="vit-est-stage-head">
                        <span class="vit-est-stage-label">Prévia</span>
                        <div class="vit-est-seg" id="vitEstBgOutputToggle">
                            <button type="button" class="is-active" data-bg-out="white">Branco</button>
                            <button type="button" data-bg-out="transparent">Transparente</button>
                        </div>
                    </div>

                    <div class="vit-est-canvas-frame" id="vitEstCanvasFrame">
                        <canvas id="vitEstCanvas" style="display: none;"></canvas>
                        <div class="vit-est-placeholder" id="vitEstPlaceholder">
                            <i class="bx bx-image-alt"></i>
                            <span>Selecione uma foto ao lado</span>
                        </div>
                        <div class="vit-est-crop-overlay" id="vitEstCropOverlay">
                            <div class="vit-est-crop-box" id="vitEstCropBox">
                                <div class="vit-est-crop-grid"></div>
                                <span class="vit-est-crop-h" data-handle="nw"></span>
                                <span class="vit-est-crop-h" data-handle="n"></span>
                                <span class="vit-est-crop-h" data-handle="ne"></span>
                                <span class="vit-est-crop-h" data-handle="e"></span>
                                <span class="vit-est-crop-h" data-handle="se"></span>
                                <span class="vit-est-crop-h" data-handle="s"></span>
                                <span class="vit-est-crop-h" data-handle="sw"></span>
                                <span class="vit-est-crop-h" data-handle="w"></span>
                            </div>
                        </div>
                    </div>

                    <div class="vit-est-seg is-modes" id="vitEstBgModeToggle">
                        <button type="button" class="is-active" data-bg-mode="ai">IA Preciso</button>
                        <button type="button" data-bg-mode="fast">Rápido</button>
                        <?php if ($temRemoveBgKey) : ?>
                            <button type="button" data-bg-mode="api">remove.bg</button>
                        <?php endif; ?>
                    </div>

                    <div class="vit-est-bg-action">
                        <button type="button" id="vitEstBtnRemoveBg" class="button btn btn-primary" style="width: 100%;" disabled>
                            <span class="button__icon"><i class="bx bx-cut"></i></span>
                            <span class="button__text2">Remover Fundo</span>
                        </button>
                        <button type="button" id="vitEstBtnCropToggle" class="vit-est-icon-btn" title="Recortar imagem" aria-label="Recortar imagem" disabled>
                            <i class="bx bx-crop"></i>
                        </button>
                        <button type="button" id="vitEstBtnResetOrig" class="vit-est-icon-btn" title="Restaurar original" aria-label="Restaurar original" disabled>
                            <i class="bx bx-undo"></i>
                        </button>
                    </div>

                    <div class="vit-est-crop-bar" id="vitEstCropBar">
                        <div class="vit-est-crop-top">
                            <div class="vit-est-seg is-crop-ratios" id="vitEstCropRatioToggle">
                                <button type="button" class="is-active" data-crop-ratio="free">Livre</button>
                                <button type="button" data-crop-ratio="1:1">1:1</button>
                                <button type="button" data-crop-ratio="4:3">4:3</button>
                                <button type="button" data-crop-ratio="16:9">16:9</button>
                            </div>
                            <button type="button" id="vitEstBtnCropRotate" class="vit-est-icon-btn is-sm" title="Girar 90°" aria-label="Girar 90 graus">
                                <i class="bx bx-rotate-right"></i>
                            </button>
                        </div>
                        <div class="vit-est-crop-actions">
                            <button type="button" id="vitEstBtnCropCancel" class="button btn btn-warning">
                                <span class="button__icon"><i class="bx bx-x"></i></span>
                                <span class="button__text2">Cancelar</span>
                            </button>
                            <button type="button" id="vitEstBtnCropApply" class="button btn btn-success">
                                <span class="button__icon"><i class="bx bx-check"></i></span>
                                <span class="button__text2">Aplicar Recorte</span>
                            </button>
                        </div>
                    </div>

                    <div class="vit-est-sliders">
                        <label>
                            <span class="vit-est-sl-head"><span>Margem</span><span id="vitEstPadVal">8%</span></span>
                            <input type="range" id="vitEstPadRange" min="0" max="16" value="8">
                        </label>
                        <label id="vitEstTolWrap" style="display: none;">
                            <span class="vit-est-sl-head"><span>Tolerância</span><span id="vitEstTolVal">28</span></span>
                            <input type="range" id="vitEstTolRange" min="10" max="65" value="28">
                        </label>
                    </div>

                    <div class="vit-est-bar-wrap" id="vitEstBarWrap">
                        <div class="vit-est-bar" id="vitEstBar"></div>
                    </div>
                    <div class="vit-est-progress" id="vitEstProgress"></div>
                </div>
            </div>
        </div>

        <div class="vit-est-saved-strip" id="vitEstSavedStrip">
            <div class="vit-est-saved-title">Fotos salvas</div>
            <div class="vit-est-saved-list" id="vitEstSavedList"></div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="button btn btn-warning" data-dismiss="modal">
            <span class="button__icon"><i class="bx bx-x"></i></span>
            <span class="button__text2">Fechar</span>
        </button>
        <button type="button" id="vitEstBtnSave" class="button btn btn-success" disabled>
            <span class="button__icon"><i class="bx bx-check"></i></span>
            <span class="button__text2">Salvar Foto</span>
        </button>
    </div>
</div>
<script>
    window.VitrineAdminBaseUrl = <?= json_encode(site_url('vitrine_admin'), JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="<?= base_url('assets/js/vitrine-estudio-midia.js?v=' . (@filemtime(FCPATH . 'assets/js/vitrine-estudio-midia.js') ?: '1')) ?>"></script>
