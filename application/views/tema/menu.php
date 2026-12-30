<?php
$sbTheme = (string) ($configuration['app_theme'] ?? '');
$sbLightSidebar = in_array($sbTheme, ['white', 'whitegreen'], true);
$sbAccent = '#38bdf8';
$sbAccentBg = 'rgba(56, 189, 248, 0.20)';
$sbAccentBgRail = 'rgba(56, 189, 248, 0.26)';
if ($sbTheme === 'darkorange') {
    $sbAccent = '#fb923c';
    $sbAccentBg = 'rgba(251, 146, 60, 0.22)';
    $sbAccentBgRail = 'rgba(251, 146, 60, 0.28)';
} elseif ($sbTheme === 'darkviolet') {
    $sbAccent = '#a78bfa';
    $sbAccentBg = 'rgba(167, 139, 250, 0.22)';
    $sbAccentBgRail = 'rgba(167, 139, 250, 0.28)';
}
?>
<style>
    /* Barra lateral rolável (sem barra de rolagem visível) e isolada do scroll da página */
    #sidebar {
        height: 100vh !important;
        height: 100dvh !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: flex-start !important;
        overflow: visible !important;
        overscroll-behavior: contain;
    }
    #sidebar .mode {
        top: 50% !important;
        top: 50svh !important;
        z-index: 30 !important;
        transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease, right 0.2s ease !important;
    }
    #sidebar.open .mode {
        z-index: 30 !important;
        transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease, right 0.2s ease !important;
    }
    #sidebar #newlog,
    #sidebar > .search-box {
        flex-shrink: 0 !important;
    }
    #sidebar .menu-bar {
        position: relative;
        z-index: 1;
        flex: 1 1 auto !important;
        min-height: 0 !important;
        height: auto !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        overscroll-behavior: contain !important;
        overscroll-behavior-y: contain !important;
        -webkit-overflow-scrolling: touch;
        touch-action: pan-y;
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
        padding-bottom: 18px;
        box-sizing: border-box;
    }
    #sidebar .menu-bar::-webkit-scrollbar {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
        background: transparent !important;
    }
    #sidebar ul.menu-links {
        width: 100% !important;
        padding: 10px 20px 0 !important;
        margin: 0 !important;
        box-sizing: border-box !important;
    }
    #sidebar ul.menu-links > li,
    #sidebar .botton-content > li {
        width: 100% !important;
        height: 40px !important;
        box-sizing: border-box !important;
    }
    #sidebar ul.menu-links > li > a,
    #sidebar .botton-content > li > a {
        width: 100% !important;
        height: 100% !important;
        margin-right: 0 !important;
        box-sizing: border-box !important;
        display: flex !important;
        align-items: center !important;
    }
    #sidebar .botton-content {
        flex-shrink: 0;
        margin: 12px 20px 16px !important;
        box-sizing: border-box !important;
    }
    #sidebar .search-box button {
        padding: 0 !important;
        margin: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    /* Desktop amplo (> 1366px): manter proporções originais e centralizar ícone quando recolhido (#sidebar.open) */
    @media (min-width: 1367px) {
        #sidebar li .title {
            font-size: 13px !important;
            font-weight: 400 !important;
        }
        #sidebar li .iconX {
            font-size: 19.7px !important;
        }
        #sidebar.open ul.menu-links > li > a,
        #sidebar.open .botton-content > li > a {
            justify-content: center !important;
        }
        #sidebar.open li .iconX {
            min-width: 40px !important;
            width: 40px !important;
        }
        #sidebar.open li .title {
            display: none !important;
            opacity: 0 !important;
        }
    }

    /* Telas médias e janelas estreitas (481px a 1366px): tipografia, espaçamento e caixa ativa idênticos ao original (Imagem 3) */
    @media (min-width: 481px) and (max-width: 1366px) {
        #sidebar {
            width: 82px !important;
        }
        #sidebar.open {
            width: 200px !important;
        }
        #sidebar ul.menu-links > li {
            margin-top: 1px !important;
        }
        #sidebar li .title {
            font-size: 12.5px !important;
            font-weight: 400 !important;
            line-height: 1.25 !important;
        }
        #sidebar li .iconX {
            font-size: 18.5px !important;
        }
        #sidebar .search-box input {
            font-size: 12.5px !important;
        }
        /* Estado recolhido (apenas ícones): quadrado ativo centralizado sem corte */
        #sidebar:not(.open) ul.menu-links > li > a,
        #sidebar:not(.open) .botton-content > li > a {
            justify-content: center !important;
        }
        #sidebar:not(.open) li .iconX {
            min-width: 42px !important;
            width: 42px !important;
        }
        #sidebar:not(.open) li .title {
            display: none !important;
            opacity: 0 !important;
        }
        /* Estado expandido (#sidebar.open): ícone + título alinhados como no original */
        #sidebar.open ul.menu-links > li > a,
        #sidebar.open .botton-content > li > a {
            justify-content: flex-start !important;
        }
        #sidebar.open li .iconX {
            min-width: 41px !important;
            width: 41px !important;
        }
        #sidebar.open li .title {
            display: block !important;
            opacity: 1 !important;
        }
        #sidebar.open .mode {
            right: -15px !important;
        }
    }
    @media (min-width: 481px) and (max-width: 768px) {
        #sidebar .mode,
        #sidebar.open .mode {
            right: -21px !important;
        }
        #sidebar.open ul.menu-links {
            padding: 10px 24px 0 16px !important;
        }
    }

    /* Mobile (<= 480px) */
    @media (max-width: 480px) {
        #sidebar .menu-bar {
            padding-bottom: calc(20px + env(safe-area-inset-bottom));
        }
        #sidebar ul.menu-links {
            padding: 10px 24px 0 14px !important;
        }
        #sidebar .botton-content {
            margin: 12px 24px 24px 14px !important;
        }
        #sidebar.open li .iconX {
            min-width: 42px !important;
            width: 42px !important;
            font-size: 18.5px !important;
        }
        #sidebar.open li .title {
            font-size: 13px !important;
            font-weight: 400 !important;
        }
    }

    body.sidebar-float-tip-ready #sidebar li .title-tooltip {
        display: none !important;
    }
    #sidebar-float-tip {
        position: fixed;
        z-index: 100002;
        pointer-events: none;
        display: none;
        white-space: nowrap;
        width: max-content;
        background: #08080c;
        color: #f1f5f9;
        border: 1px solid rgba(148, 163, 184, 0.32);
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 12.5px;
        line-height: 1.4;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.32);
        transform: translateY(-50%);
    }
    #sidebar-mobile-backdrop {
        display: none;
    }
    @media (max-width: 480px) {
        #sidebar-mobile-backdrop.is-open {
            display: block;
            position: fixed;
            inset: 0;
            z-index: 99998;
            background: rgba(15, 23, 42, 0.46);
            backdrop-filter: blur(1px);
            -webkit-backdrop-filter: blur(1px);
        }
    }

    /* Labs: Menu lateral com submenus (escopado em #sidebar.is-labs-submenus) */
    #sidebar.is-labs-submenus ul.menu-links > li.sb-has-sub {
        display: flex !important;
        flex-direction: column !important;
        align-items: stretch !important;
        height: auto !important;
        min-height: 40px !important;
        background: transparent !important;
    }
    #sidebar.is-labs-submenus ul.menu-links > li.sb-has-sub > a.sb-group-toggle {
        width: 100% !important;
        flex: 0 0 auto !important;
        height: 40px !important;
        position: relative !important;
        cursor: pointer;
    }
    #sidebar.is-labs-submenus ul.menu-links > li.sb-has-sub.has-active-child:not(.is-expanded) > a.sb-group-toggle {
        background: rgba(148, 163, 184, 0.20) !important;
        box-shadow: inset 3px 0 0 #0284c7;
        border-radius: 6px;
    }
    #sidebar.is-labs-submenus .sb-chevron {
        font-size: 16px;
        line-height: 1;
        margin-left: auto;
        margin-right: 6px;
        opacity: <?= $sbLightSidebar ? '0.85' : '0.92' ?>;
        flex: 0 0 auto;
        transition: transform 0.2s ease, opacity 0.15s ease;
        color: <?= $sbLightSidebar ? '#334155' : '#ffffff' ?> !important;
    }
    #sidebar.is-labs-submenus li.sb-has-sub > a.sb-group-toggle:hover .sb-chevron {
        color: <?= $sbLightSidebar ? '#0f172a' : '#ffffff' ?> !important;
        opacity: 1;
    }
    #sidebar.is-labs-submenus li.sb-has-sub.is-expanded > a.sb-group-toggle .sb-chevron {
        transform: rotate(180deg);
        opacity: 1;
    }
    #sidebar.is-labs-submenus .sb-sub-wrap {
        width: 100% !important;
        display: grid;
        grid-template-rows: 0fr;
        visibility: hidden;
        transition: grid-template-rows 0.22s ease, visibility 0.22s ease;
    }
    #sidebar.is-labs-submenus li.sb-has-sub.is-expanded > .sb-sub-wrap {
        grid-template-rows: 1fr;
        visibility: visible;
    }
    #sidebar.is-labs-submenus .sb-sub-inner {
        overflow: hidden;
        min-height: 0;
    }
    #sidebar.is-labs-submenus ul.sb-sub-list {
        width: auto !important;
        list-style: none !important;
        margin: 2px 0 6px 19px !important;
        padding: 2px 0 2px 8px !important;
        border-left: 1.5px solid rgba(148, 163, 184, 0.35);
        box-sizing: border-box !important;
    }
    #sidebar.is-labs-submenus ul.sb-sub-list > li {
        width: 100% !important;
        height: 36px !important;
        margin-top: 2px !important;
        box-sizing: border-box !important;
    }
    #sidebar.is-labs-submenus ul.sb-sub-list > li > a {
        width: 100% !important;
        height: 100% !important;
        min-width: 0;
        overflow: hidden;
        margin-right: 0 !important;
        padding: 0 6px !important;
        box-sizing: border-box !important;
        display: flex !important;
        align-items: center !important;
        border-radius: 6px;
    }
    #sidebar.is-labs-submenus ul.sb-sub-list > li .iconX {
        min-width: 28px !important;
        width: 28px !important;
        font-size: 16.5px !important;
        line-height: 1 !important;
        text-align: center;
    }
    #sidebar.is-labs-submenus ul.sb-sub-list > li .title {
        font-size: 12.5px !important;
        font-weight: 400 !important;
        line-height: 1.25 !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    <?php if (! $sbLightSidebar) : ?>
    #sidebar.is-labs-submenus ul.sb-sub-list > li.active,
    #sidebar.is-labs-submenus ul.menu-links > li.active {
        background: transparent !important;
    }
    #sidebar.is-labs-submenus ul.sb-sub-list > li.active > a,
    #sidebar.is-labs-submenus ul.menu-links > li.active > a {
        background: <?= $sbAccentBg ?> !important;
        box-shadow: inset 3px 0 0 <?= $sbAccent ?>;
        border-radius: 6px;
    }
    #sidebar.is-labs-submenus ul.sb-sub-list > li.active > a .iconX,
    #sidebar.is-labs-submenus ul.sb-sub-list > li.active > a .title,
    #sidebar.is-labs-submenus ul.menu-links > li.active > a .iconX,
    #sidebar.is-labs-submenus ul.menu-links > li.active > a .title {
        color: #ffffff !important;
        font-weight: 600 !important;
    }
    #sidebar.is-labs-submenus ul.menu-links > li.sb-has-sub.has-active-child:not(.is-expanded) > a.sb-group-toggle {
        background: <?= $sbAccentBg ?> !important;
        box-shadow: inset 3px 0 0 <?= $sbAccent ?>;
    }
    #sidebar.is-labs-submenus ul.menu-links > li.sb-has-sub.has-active-child:not(.is-expanded) > a.sb-group-toggle .iconX,
    #sidebar.is-labs-submenus ul.menu-links > li.sb-has-sub.has-active-child:not(.is-expanded) > a.sb-group-toggle .title {
        color: #ffffff !important;
        font-weight: 600 !important;
    }
    <?php else : ?>
    #sidebar.is-labs-submenus ul.sb-sub-list > li.active {
        background: transparent !important;
    }
    #sidebar.is-labs-submenus ul.sb-sub-list > li.active > a {
        background: #c5d1d6 !important;
        border-radius: 6px;
    }
    #sidebar.is-labs-submenus ul.sb-sub-list > li.active > a .iconX,
    #sidebar.is-labs-submenus ul.sb-sub-list > li.active > a .title {
        color: #04395b !important;
        font-weight: 600 !important;
    }
    <?php endif; ?>
    /* Modo compacto só-ícones (> 1366px recolhido via .open) */
    @media (min-width: 1367px) {
        #sidebar.is-labs-submenus.open li.sb-has-sub > a.sb-group-toggle .sb-chevron {
            position: absolute;
            right: 3px;
            bottom: 4px;
            margin: 0;
            font-size: 10.5px;
            opacity: 0.78;
        }
        #sidebar.is-labs-submenus.open ul.sb-sub-list {
            width: 100% !important;
            margin: 4px 0 6px 0 !important;
            padding: 4px 0 !important;
            border-left: none !important;
            background: rgba(148, 163, 184, 0.14);
            border-radius: 10px;
        }
        #sidebar.is-labs-submenus.open ul.sb-sub-list > li {
            height: 36px !important;
            margin-top: 2px !important;
        }
        #sidebar.is-labs-submenus.open ul.sb-sub-list > li > a {
            justify-content: center !important;
            padding: 0 !important;
        }
        #sidebar.is-labs-submenus.open ul.sb-sub-list > li .iconX {
            min-width: 38px !important;
            width: 38px !important;
            font-size: 17px !important;
        }
        <?php if (! $sbLightSidebar) : ?>
        #sidebar.is-labs-submenus.open ul.sb-sub-list > li.active > a,
        #sidebar.is-labs-submenus.open ul.menu-links > li.active > a {
            background: <?= $sbAccentBgRail ?> !important;
            box-shadow: none !important;
            border-radius: 8px;
        }
        <?php endif; ?>
    }
    /* Modo compacto só-ícones (481px a 1366px recolhido sem .open) */
    @media (min-width: 481px) and (max-width: 1366px) {
        #sidebar.is-labs-submenus:not(.open) li.sb-has-sub > a.sb-group-toggle .sb-chevron {
            position: absolute;
            right: 3px;
            bottom: 4px;
            margin: 0;
            font-size: 10.5px;
            opacity: 0.78;
        }
        #sidebar.is-labs-submenus:not(.open) ul.sb-sub-list {
            width: 100% !important;
            margin: 4px 0 6px 0 !important;
            padding: 4px 0 !important;
            border-left: none !important;
            background: rgba(148, 163, 184, 0.14);
            border-radius: 10px;
        }
        #sidebar.is-labs-submenus:not(.open) ul.sb-sub-list > li {
            height: 36px !important;
            margin-top: 2px !important;
        }
        #sidebar.is-labs-submenus:not(.open) ul.sb-sub-list > li > a {
            justify-content: center !important;
            padding: 0 !important;
        }
        #sidebar.is-labs-submenus:not(.open) ul.sb-sub-list > li .iconX {
            min-width: 38px !important;
            width: 38px !important;
            font-size: 17px !important;
        }
        <?php if (! $sbLightSidebar) : ?>
        #sidebar.is-labs-submenus:not(.open) ul.sb-sub-list > li.active > a,
        #sidebar.is-labs-submenus:not(.open) ul.menu-links > li.active > a {
            background: <?= $sbAccentBgRail ?> !important;
            box-shadow: none !important;
            border-radius: 8px;
        }
        <?php endif; ?>
        #sidebar.is-labs-submenus.open ul.sb-sub-list {
            margin: 2px 0 6px 12px !important;
            padding: 2px 0 2px 6px !important;
        }
        #sidebar.is-labs-submenus.open ul.sb-sub-list > li > a {
            padding: 0 4px !important;
        }
        #sidebar.is-labs-submenus.open ul.sb-sub-list > li .iconX {
            min-width: 24px !important;
            width: 24px !important;
            font-size: 15.5px !important;
        }
        #sidebar.is-labs-submenus.open ul.sb-sub-list > li .title {
            font-size: 12px !important;
        }
    }

    /* Labs: Painel flutuante lateral (Flyout ERP) no hover */
    #sidebar.is-labs-submenus li.sb-has-sub.is-flyout-open > a.sb-group-toggle {
        background: <?= $sbLightSidebar ? '#e2e8f0' : $sbAccentBg ?> !important;
        border-radius: 6px;
    }
    #sidebar.is-labs-submenus li.sb-has-sub.is-flyout-open:not(.is-expanded) > a.sb-group-toggle .sb-chevron {
        transform: rotate(-90deg);
        opacity: 1;
    }
    #sidebar-labs-flyout {
        position: fixed;
        z-index: 100003;
        display: none;
        min-width: 216px;
        max-width: 256px;
        border-radius: 12px;
        padding: 8px;
        box-sizing: border-box;
        opacity: 0;
        transform: translateX(-4px);
        transition: opacity 0.13s ease, transform 0.13s ease;
        <?php if ($sbLightSidebar) : ?>
        background: #ffffff;
        border: 1px solid #e2e8f0;
        box-shadow: 0 14px 34px -8px rgba(15, 23, 42, 0.22), 0 4px 12px rgba(15, 23, 42, 0.08);
        <?php else : ?>
        background: #1e2433;
        border: 1px solid rgba(148, 163, 184, 0.22);
        box-shadow: 0 18px 38px -8px rgba(0, 0, 0, 0.55);
        <?php endif; ?>
    }
    #sidebar-labs-flyout::before {
        content: '';
        position: absolute;
        left: -14px;
        top: -8px;
        bottom: -8px;
        width: 14px;
    }
    #sidebar-labs-flyout.is-open {
        display: block;
        opacity: 1;
        transform: translateX(0);
    }
    #sidebar-labs-flyout .sb-flyout-head {
        display: flex;
        align-items: center;
        gap: 7px;
        padding: 6px 10px 8px;
        margin-bottom: 4px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        line-height: 1.2;
        <?php if ($sbLightSidebar) : ?>
        color: #64748b;
        border-bottom: 1px solid #eef2f7;
        <?php else : ?>
        color: #94a3b8;
        border-bottom: 1px solid rgba(148, 163, 184, 0.14);
        <?php endif; ?>
    }
    #sidebar-labs-flyout .sb-flyout-head i {
        font-size: 14px;
        opacity: 0.9;
    }
    #sidebar-labs-flyout .sb-flyout-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    #sidebar-labs-flyout .sb-flyout-item {
        margin: 0;
        padding: 0;
    }
    #sidebar-labs-flyout .sb-flyout-link {
        height: 36px;
        padding: 0 10px;
        border-radius: 8px;
        gap: 9px;
        font-size: 13px;
        font-weight: 500;
        text-decoration: none;
        display: flex;
        align-items: center;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        box-sizing: border-box;
        transition: background-color 0.12s ease, color 0.12s ease;
        <?php if ($sbLightSidebar) : ?>
        color: #1e293b;
        <?php else : ?>
        color: #e2e8f0;
        <?php endif; ?>
    }
    #sidebar-labs-flyout .sb-flyout-link i {
        font-size: 17px;
        width: 20px;
        flex: 0 0 20px;
        text-align: center;
        line-height: 1;
        opacity: 0.9;
    }
    #sidebar-labs-flyout .sb-flyout-link span {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    #sidebar-labs-flyout .sb-flyout-link:hover,
    #sidebar-labs-flyout .sb-flyout-link:focus-visible,
    #sidebar-labs-flyout .sb-flyout-link.is-kbd-focus {
        outline: none;
        <?php if ($sbLightSidebar) : ?>
        background: #f1f5f9;
        color: #0f172a;
        <?php else : ?>
        background: rgba(148, 163, 184, 0.14);
        color: #ffffff;
        <?php endif; ?>
    }
    #sidebar-labs-flyout .sb-flyout-link:focus-visible,
    #sidebar-labs-flyout .sb-flyout-link.is-kbd-focus {
        <?php if ($sbLightSidebar) : ?>
        box-shadow: inset 0 0 0 2px #0284c7;
        <?php else : ?>
        box-shadow: inset 0 0 0 2px <?= $sbAccent ?>;
        <?php endif; ?>
    }
    #sidebar-labs-flyout .sb-flyout-item.active .sb-flyout-link {
        font-weight: 600;
        <?php if ($sbLightSidebar) : ?>
        background: #e0f2fe;
        color: #0369a1;
        <?php else : ?>
        background: <?= $sbAccentBg ?>;
        color: #ffffff;
        box-shadow: inset 3px 0 0 <?= $sbAccent ?>;
        <?php endif; ?>
    }
    <?php if ($sbLightSidebar) : ?>
    html.mapos-theme-dark #sidebar-labs-flyout,
    body.dark #sidebar-labs-flyout {
        background: #1e2433;
        border-color: rgba(148, 163, 184, 0.22);
        box-shadow: 0 18px 38px -8px rgba(0, 0, 0, 0.55);
    }
    html.mapos-theme-dark #sidebar-labs-flyout .sb-flyout-head,
    body.dark #sidebar-labs-flyout .sb-flyout-head {
        color: #94a3b8;
        border-bottom-color: rgba(148, 163, 184, 0.14);
    }
    html.mapos-theme-dark #sidebar-labs-flyout .sb-flyout-link,
    body.dark #sidebar-labs-flyout .sb-flyout-link {
        color: #e2e8f0;
    }
    html.mapos-theme-dark #sidebar-labs-flyout .sb-flyout-link:hover,
    body.dark #sidebar-labs-flyout .sb-flyout-link:hover,
    html.mapos-theme-dark #sidebar-labs-flyout .sb-flyout-link:focus-visible,
    body.dark #sidebar-labs-flyout .sb-flyout-link:focus-visible,
    html.mapos-theme-dark #sidebar-labs-flyout .sb-flyout-link.is-kbd-focus,
    body.dark #sidebar-labs-flyout .sb-flyout-link.is-kbd-focus {
        background: rgba(148, 163, 184, 0.14);
        color: #ffffff;
    }
    html.mapos-theme-dark #sidebar-labs-flyout .sb-flyout-link:focus-visible,
    body.dark #sidebar-labs-flyout .sb-flyout-link:focus-visible,
    html.mapos-theme-dark #sidebar-labs-flyout .sb-flyout-link.is-kbd-focus,
    body.dark #sidebar-labs-flyout .sb-flyout-link.is-kbd-focus {
        box-shadow: inset 0 0 0 2px <?= $sbAccent ?>;
    }
    html.mapos-theme-dark #sidebar-labs-flyout .sb-flyout-item.active .sb-flyout-link,
    body.dark #sidebar-labs-flyout .sb-flyout-item.active .sb-flyout-link {
        background: <?= $sbAccentBg ?>;
        color: #ffffff;
        box-shadow: inset 3px 0 0 <?= $sbAccent ?>;
    }
    html.mapos-theme-dark #sidebar.is-labs-submenus li.sb-has-sub.is-flyout-open > a.sb-group-toggle,
    body.dark #sidebar.is-labs-submenus li.sb-has-sub.is-flyout-open > a.sb-group-toggle {
        background: <?= $sbAccentBg ?> !important;
    }
    <?php endif; ?>
    @media (max-width: 480px) {
        #sidebar-labs-flyout {
            display: none !important;
        }
    }
</style>
<?php $labsMenuSubmenus = ! isset($configuration['labs_menu_submenus']) || (string) $configuration['labs_menu_submenus'] !== '0'; ?>
<!--sidebar-menu-->
<nav id="sidebar"<?= $labsMenuSubmenus ? ' class="is-labs-submenus"' : '' ?>>
    <div id="newlog">
        <div class="icon2">
            <img src="<?php echo base_url() ?>assets/img/logo-two.png">
        </div>
        <div class="title1">
            <?= $configuration['app_theme'] == 'white' ||  $configuration['app_theme'] == 'whitegreen' ? '<img src="' . base_url() . 'assets/img/logo-mapos.png">' : '<img src="' . base_url() . 'assets/img/logo-mapos-branco.png">'; ?>
        </div>
    </div>
    <a href="#" class="visible-phone">
        <div class="mode">
            <div class="moon-menu">
                <i class='bx bx-chevron-right iconX open-2'></i>
                <i class='bx bx-chevron-left iconX close-2'></i>
            </div>
        </div>
    </a>
    <!-- Start Pesquisar-->
    <li class="search-box">
        <form style="display: flex" action="<?= site_url('mapos/pesquisar') ?>">
        <button style="background:transparent;border:transparent" type="submit" class="tip-bottom" title="Pesquisar (Ctrl+K)" onclick="var inp=this.form.querySelector('input[name=termo]'); if(!inp.value.trim() && window.openMaposQuickSearch){ window.openMaposQuickSearch(''); return false; }">
                <i class='bx bx-search iconX'></i></button>
                <input style="background:transparent;<?= $configuration['app_theme'] == 'white' ? 'color:#313030;' : 'color:#fff;' ?>border:transparent" type="search" name="termo" placeholder="Pesquisar (Ctrl+K)...">
            <span class="title-tooltip">Pesquisar (Ctrl+K)</span>
        </form>
    </li>
    <!-- End Pesquisar-->

    <div class="menu-bar">
        <div class="menu">

            <ul class="menu-links" style="position: relative;">
                <?php if ($labsMenuSubmenus) :
                    $sbPerm = $this->session->userdata('permissao');
                    $sbPodeVendedores = $this->permission->checkPermission($sbPerm, 'vVendedores')
                        || $this->permission->checkPermission($sbPerm, 'rDesempenho')
                        || $this->permission->checkPermission($sbPerm, 'cUsuario')
                        || $this->permission->checkPermission($sbPerm, 'cSistema');
                    $sbCadastrosItens = [
                        ['url' => 'clientes', 'icon' => 'bx bx-user', 'title' => 'Clientes / Forn.', 'tip' => 'Clientes e Fornecedores', 'active' => isset($menuClientes), 'perm' => 'vCliente'],
                    ];
                    if ($sbPodeVendedores) {
                        $sbCadastrosItens[] = [
                            'url' => 'vendedores',
                            'icon' => 'bx bx-user-check',
                            'title' => 'Vendedores',
                            'tip' => 'Vendedores',
                            'active' => isset($menuVendedores) || strtolower((string) $this->uri->segment(1)) === 'vendedores',
                            'perm' => null,
                        ];
                    }
                    $sbCadastrosItens[] = ['url' => 'produtos', 'icon' => 'bx bx-package', 'title' => 'Produtos', 'tip' => 'Produtos', 'active' => isset($menuProdutos), 'perm' => 'vProduto'];
                    $sbCadastrosItens[] = ['url' => 'pedido_compra', 'icon' => 'bx bx-notepad', 'title' => 'Pedido de Compra', 'tip' => 'Pedido de Compra', 'active' => isset($menuPedidoCompra), 'perm' => 'vPedidoCompra'];
                    $sbArvore = [
                        ['tipo' => 'link', 'url' => 'mapos', 'icon' => 'bx bx-home-alt', 'title' => 'Home', 'tip' => 'Início', 'active' => isset($menuPainel), 'perm' => null],
                        ['tipo' => 'link', 'url' => 'agenda', 'icon' => 'bx bx-calendar-event', 'title' => 'Agenda', 'tip' => 'Agenda', 'active' => isset($menuAgenda), 'perm' => 'vAgenda'],
                        ['tipo' => 'link', 'url' => 'vitrine_admin', 'icon' => 'bx bx-shopping-bag', 'title' => 'Vitrine Online', 'tip' => 'Vitrine Online', 'active' => isset($menuVitrine), 'perm' => 'vVitrine'],
                        [
                            'tipo' => 'group',
                            'id' => 'cadastros',
                            'icon' => 'bx bx-collection',
                            'title' => 'Cadastros',
                            'tip' => 'Cadastros',
                            'items' => $sbCadastrosItens,
                        ],
                        [
                            'tipo' => 'group',
                            'id' => 'comercial',
                            'icon' => 'bx bx-cart-alt',
                            'title' => 'Comercial',
                            'tip' => 'Comercial',
                            'items' => [
                                ['url' => 'pdv', 'icon' => 'bx bx-store-alt', 'title' => 'Frente de Caixa', 'tip' => 'Frente de Caixa', 'active' => isset($menuPdv), 'perm' => 'vPdv'],
                                ['url' => 'vendas', 'icon' => 'bx bx-purchase-tag-alt', 'title' => 'Pedido de Vendas', 'tip' => 'Pedido de Vendas', 'active' => isset($menuVendas), 'perm' => 'vVenda'],
                            ],
                        ],
                        [
                            'tipo' => 'group',
                            'id' => 'assistencia',
                            'icon' => 'bx bx-wrench',
                            'title' => 'Assistência',
                            'tip' => 'Assistência',
                            'items' => [
                                ['url' => 'os', 'icon' => 'bx bx-file', 'title' => 'Ordens de Serviço', 'tip' => 'Ordens', 'active' => isset($menuOs), 'perm' => 'vOs'],
                                ['url' => 'servicos', 'icon' => 'bx bx-wrench', 'title' => 'Serviços', 'tip' => 'Serviços', 'active' => isset($menuServicos), 'perm' => 'vServico'],
                                ['url' => 'pos_servico', 'icon' => 'bx bx-heart-circle', 'title' => 'Pós-Serviço', 'tip' => 'Pós-Serviço', 'active' => isset($menuPosServico), 'perm' => 'vPosServico'],
                                ['url' => 'checklists', 'icon' => 'bx bx-check-shield', 'title' => 'Checklists', 'tip' => 'Checklists', 'active' => isset($menuChecklists), 'perm' => 'vChecklist'],
                                ['url' => 'garantias', 'icon' => 'bx bx-receipt', 'title' => 'Garantias', 'tip' => 'Garantias', 'active' => isset($menuGarantia), 'perm' => 'vGarantia'],
                            ],
                        ],
                        [
                            'tipo' => 'group',
                            'id' => 'financeiro',
                            'icon' => 'bx bx-bar-chart-alt-2',
                            'title' => 'Financeiro',
                            'tip' => 'Financeiro',
                            'items' => [
                                ['url' => 'financeiro/lancamentos', 'icon' => 'bx bx-bar-chart-alt-2', 'title' => 'Lançamentos', 'tip' => 'Lançamentos', 'active' => isset($menuLancamentos), 'perm' => 'vLancamento'],
                                ['url' => 'contas_pagar', 'icon' => 'bx bx-money-withdraw', 'title' => 'Contas a Pagar', 'tip' => 'Contas a Pagar', 'active' => isset($menuContasPagar), 'perm' => 'vLancamento'],
                                ['url' => 'tesouraria', 'icon' => 'bx bx-wallet-alt', 'title' => 'Caixa & Bancos', 'tip' => 'Caixa e Bancos', 'active' => isset($menuTesouraria), 'perm' => 'vLancamento'],
                                ['url' => 'cobrancas/cobrancas', 'icon' => 'bx bx-dollar-circle', 'title' => 'Cobranças', 'tip' => 'Cobranças', 'active' => isset($menuCobrancas), 'perm' => 'vCobranca'],
                            ],
                        ],
                        ['tipo' => 'link', 'url' => 'arquivos', 'icon' => 'bx bx-box', 'title' => 'Arquivos', 'tip' => 'Arquivos', 'active' => isset($menuArquivos), 'perm' => 'vArquivo'],
                    ];
                    foreach ($sbArvore as $sbEntry) :
                        if ($sbEntry['tipo'] === 'link') :
                            if ($sbEntry['perm'] !== null && ! $this->permission->checkPermission($sbPerm, $sbEntry['perm'])) {
                                continue;
                            }
                ?>
                    <li class="<?= $sbEntry['active'] ? 'active' : '' ?>">
                        <a class="tip-bottom" title="" href="<?= site_url($sbEntry['url']) ?>">
                            <i class="<?= $sbEntry['icon'] ?> iconX"></i>
                            <span class="title<?= $sbEntry['url'] === 'mapos' ? ' nav-title' : '' ?>"><?= htmlspecialchars($sbEntry['title'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="title-tooltip"><?= htmlspecialchars($sbEntry['tip'], ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                    </li>
                <?php
                        else :
                            $sbFilhos = [];
                            $sbHasActive = false;
                            foreach ($sbEntry['items'] as $it) {
                                if ($it['perm'] === null || $this->permission->checkPermission($sbPerm, $it['perm'])) {
                                    $sbFilhos[] = $it;
                                    if (! empty($it['active'])) {
                                        $sbHasActive = true;
                                    }
                                }
                            }
                            if (empty($sbFilhos)) {
                                continue;
                            }
                            if (count($sbFilhos) === 1) :
                                $single = $sbFilhos[0];
                ?>
                    <li class="<?= $single['active'] ? 'active' : '' ?>">
                        <a class="tip-bottom" title="" href="<?= site_url($single['url']) ?>">
                            <i class="<?= $single['icon'] ?> iconX"></i>
                            <span class="title"><?= htmlspecialchars($single['title'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="title-tooltip"><?= htmlspecialchars($single['tip'], ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                    </li>
                <?php       else : ?>
                    <li class="sb-has-sub<?= $sbHasActive ? ' is-expanded has-active-child' : '' ?>" data-sb-group="<?= htmlspecialchars($sbEntry['id'], ENT_QUOTES, 'UTF-8') ?>">
                        <a class="sb-group-toggle" href="#" role="button" aria-expanded="<?= $sbHasActive ? 'true' : 'false' ?>">
                            <i class="<?= $sbEntry['icon'] ?> iconX"></i>
                            <span class="title"><?= htmlspecialchars($sbEntry['title'], ENT_QUOTES, 'UTF-8') ?></span>
                            <i class="bx bx-chevron-down sb-chevron" aria-hidden="true"></i>
                            <span class="title-tooltip"><?= htmlspecialchars($sbEntry['tip'], ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                        <div class="sb-sub-wrap">
                            <div class="sb-sub-inner">
                                <ul class="sb-sub-list">
                                    <?php foreach ($sbFilhos as $sub) : ?>
                                        <li class="sb-sub-item<?= ! empty($sub['active']) ? ' active' : '' ?>">
                                            <a class="tip-bottom" title="" href="<?= site_url($sub['url']) ?>">
                                                <i class="<?= $sub['icon'] ?> iconX"></i>
                                                <span class="title"><?= htmlspecialchars($sub['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <span class="title-tooltip"><?= htmlspecialchars($sub['tip'], ENT_QUOTES, 'UTF-8') ?></span>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </li>
                <?php
                            endif;
                        endif;
                    endforeach;
                else : ?>
                <li class="<?php if (isset($menuPainel)) {
                    echo 'active';
                }; ?>">
                    <a class="tip-bottom" title="" href="<?= site_url('mapos') ?>"><i class='bx bx-home-alt iconX'></i>
                        <span class="title nav-title">Home</span>
                        <span class="title-tooltip">Início</span>
                    </a>
                </li>

                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vAgenda')) { ?>
                    <li class="<?php if (isset($menuAgenda)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('agenda') ?>"><i class='bx bx-calendar-event iconX'></i>
                            <span class="title">Agenda</span>
                            <span class="title-tooltip">Agenda</span>
                        </a>
                    </li>
                <?php } ?>

                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vCliente')) { ?>
                    <li class="<?php if (isset($menuClientes)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('clientes') ?>"><i class='bx bx-user iconX'></i>
                            <span class="title">Cliente / Fornecedor</span>
                            <span class="title-tooltip">Clientes</span>
                        </a>
                    </li>
                <?php } ?>

                <?php
                $permMenuVend = $this->session->userdata('permissao');
                $podeMenuVend = $this->permission->checkPermission($permMenuVend, 'vVendedores')
                    || $this->permission->checkPermission($permMenuVend, 'rDesempenho')
                    || $this->permission->checkPermission($permMenuVend, 'cUsuario')
                    || $this->permission->checkPermission($permMenuVend, 'cSistema');
                if ($podeMenuVend) { ?>
                    <li class="<?php if (isset($menuVendedores) || strtolower((string) $this->uri->segment(1)) === 'vendedores') {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('vendedores') ?>"><i class='bx bx-user-check iconX'></i>
                            <span class="title">Vendedores</span>
                            <span class="title-tooltip">Vendedores</span>
                        </a>
                    </li>
                <?php } ?>

                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vProduto')) { ?>
                    <li class="<?php if (isset($menuProdutos)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('produtos') ?>"><i class='bx bx-basket iconX'></i>
                            <span class="title">Produtos</span>
                            <span class="title-tooltip">Produtos</span>
                        </a>
                    </li>
                <?php } ?>

                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) { ?>
                    <li class="<?php if (isset($menuPedidoCompra)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('pedido_compra') ?>"><i class='bx bx-notepad iconX'></i>
                            <span class="title">Pedido de Compra</span>
                            <span class="title-tooltip" style="white-space: nowrap; width: max-content; line-height: 26px; padding: 2px 10px; z-index: 9999;">Pedido de Compra</span>
                        </a>
                    </li>
                <?php } ?>

                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vServico')) { ?>
                    <li class="<?php if (isset($menuServicos)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('servicos') ?>"><i class='bx bx-wrench iconX'></i>
                            <span class="title">Serviços</span>
                            <span class="title-tooltip">Serviços</span>
                        </a>
                    </li>
                <?php } ?>

                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vPdv')) { ?>
                    <li class="<?php if (isset($menuPdv)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('pdv') ?>"><i class='bx bx-store-alt iconX'></i>
                            <span class="title">Frente de Caixa</span>
                            <span class="title-tooltip" style="white-space: nowrap; width: max-content; line-height: 26px; padding: 2px 10px; z-index: 9999;">Frente de Caixa (PDV)</span>
                        </a>
                    </li>
                <?php } ?>

                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vVenda')) { ?>
                    <li class="<?php if (isset($menuVendas)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('vendas') ?>"><i class='bx bx-cart-alt iconX'></i>
                            <span class="title">Vendas</span>
                            <span class="title-tooltip">Vendas</span>
                        </a>
                    </li>
                <?php } ?>

                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vVitrine')) { ?>
                    <li class="<?php if (isset($menuVitrine)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('vitrine_admin') ?>"><i class='bx bx-shopping-bag iconX'></i>
                            <span class="title">Vitrine Online</span>
                            <span class="title-tooltip" style="white-space: nowrap; width: max-content; line-height: 26px; padding: 2px 10px; z-index: 9999;">Vitrine Online</span>
                        </a>
                    </li>
                <?php } ?>

                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) { ?>
                    <li class="<?php if (isset($menuOs)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('os') ?>"><i class='bx bx-file iconX'></i>
                            <span class="title">Ordens de Serviço</span>
                            <span class="title-tooltip">Ordens</span>
                        </a>
                    </li>
                <?php } ?>

                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vPosServico')) { ?>
                    <li class="<?php if (isset($menuPosServico)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('pos_servico') ?>"><i class='bx bx-heart-circle iconX'></i>
                            <span class="title">Pós-Serviço</span>
                            <span class="title-tooltip">Pós-Serviço</span>
                        </a>
                    </li>
                <?php } ?>

                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vChecklist')) { ?>
                    <li class="<?php if (isset($menuChecklists)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('checklists') ?>"><i class='bx bx-check-shield iconX'></i>
                            <span class="title">Checklists</span>
                            <span class="title-tooltip">Checklists</span>
                        </a>
                    </li>
                <?php } ?>

                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vGarantia')) { ?>
                    <li class="<?php if (isset($menuGarantia)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('garantias') ?>"><i class='bx bx-receipt iconX'></i>
                            <span class="title">Termos de Garantias</span>
                            <span class="title-tooltip">Garantias</span>
                        </a>
                    </li>
                <?php } ?>

                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vArquivo')) { ?>
                    <li class="<?php if (isset($menuArquivos)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('arquivos') ?>"><i class='bx bx-box iconX'></i>
                            <span class="title">Arquivos</span>
                            <span class="title-tooltip">Arquivos</span>
                        </a>
                    </li>
                <?php } ?>

                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vLancamento')) { ?>
                    <li class="<?php if (isset($menuLancamentos)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('financeiro/lancamentos') ?>"><i class="bx bx-bar-chart-alt-2 iconX"></i>
                            <span class="title">Lançamentos</span>
                            <span class="title-tooltip">Lançamentos</span>
                        </a>
                    </li>
                    <li class="<?php if (isset($menuContasPagar)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('contas_pagar') ?>"><i class="bx bx-money-withdraw iconX"></i>
                            <span class="title">Contas a Pagar</span>
                            <span class="title-tooltip">Contas a Pagar</span>
                        </a>
                    </li>
                    <li class="<?php if (isset($menuTesouraria)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('tesouraria') ?>"><i class="bx bx-wallet-alt iconX"></i>
                            <span class="title">Caixa & Bancos</span>
                            <span class="title-tooltip">Caixa e Bancos</span>
                        </a>
                    </li>
                <?php } ?>
                <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vCobranca')) { ?>
                    <li class="<?php if (isset($menuCobrancas)) {
                        echo 'active';
                    }; ?>">
                        <a class="tip-bottom" title="" href="<?= site_url('cobrancas/cobrancas') ?>"><i class='bx bx-dollar-circle iconX'></i>
                            <span class="title">Cobranças</span>
                            <span class="title-tooltip">Cobranças</span>
                        </a>
                    </li>
                <?php } ?>
                <?php endif; ?>
            </ul>
        </div>

        <div class="botton-content">
            <li class="">
                <a class="tip-bottom" title="" href="<?= site_url('login/sair'); ?>">
                    <i class='bx bx-log-out-circle iconX'></i>
                    <span class="title">Sair</span>
                    <span class="title-tooltip">Sair</span>
                </a>
            </li>
        </div>
    </div>
</nav>
<div id="sidebar-float-tip" role="tooltip" aria-hidden="true"></div>
<div id="sidebar-mobile-backdrop" aria-hidden="true"></div>
<script>
(function () {
    var sidebar = document.getElementById('sidebar');
    if (!sidebar) return;
    var menuBar = sidebar.querySelector('.menu-bar');
    if (!menuBar) return;

    var floatTip = document.getElementById('sidebar-float-tip');
    if (floatTip && document.body) {
        if (floatTip.parentNode !== document.body) {
            document.body.appendChild(floatTip);
        }
        document.body.classList.add('sidebar-float-tip-ready');
    }

    var mobileBackdrop = document.getElementById('sidebar-mobile-backdrop');
    if (mobileBackdrop && document.body && mobileBackdrop.parentNode !== document.body) {
        document.body.appendChild(mobileBackdrop);
    }

    function syncMobileBackdrop() {
        if (!mobileBackdrop) return;
        var shouldShow = window.innerWidth <= 480 && sidebar.classList.contains('open');
        mobileBackdrop.classList.toggle('is-open', shouldShow);
        mobileBackdrop.setAttribute('aria-hidden', shouldShow ? 'false' : 'true');
    }

    if (mobileBackdrop) {
        mobileBackdrop.addEventListener('click', function () {
            sidebar.classList.remove('open');
            syncMobileBackdrop();
        });
    }

    document.addEventListener('keydown', function (e) {
        if ((e.key === 'Escape' || e.keyCode === 27) && window.innerWidth <= 480 && sidebar.classList.contains('open')) {
            sidebar.classList.remove('open');
            syncMobileBackdrop();
        }
    });

    if (window.MutationObserver) {
        var sbObserver = new MutationObserver(syncMobileBackdrop);
        sbObserver.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
    }
    window.addEventListener('resize', syncMobileBackdrop, { passive: true });
    syncMobileBackdrop();

    function hideFloatTip() {
        if (floatTip) {
            floatTip.style.display = 'none';
        }
    }

    function showFloatTip(target) {
        if (!floatTip || !target) return;
        if (sidebar.classList.contains('is-labs-submenus') && target.classList && target.classList.contains('sb-group-toggle')) {
            hideFloatTip();
            return;
        }
        var sRect = sidebar.getBoundingClientRect();
        if (sRect.width <= 0 || sRect.width > 105) {
            hideFloatTip();
            return;
        }
        var tipSource = target.querySelector('.title-tooltip');
        var text = tipSource ? tipSource.textContent.replace(/\s+/g, ' ').trim() : '';
        if (!text) {
            hideFloatTip();
            return;
        }
        var tRect = target.getBoundingClientRect();
        if (tRect.bottom <= 0 || tRect.top >= window.innerHeight) {
            hideFloatTip();
            return;
        }
        floatTip.textContent = text;
        floatTip.style.left = Math.round(sRect.right + 8) + 'px';
        floatTip.style.top = Math.round(tRect.top + (tRect.height / 2)) + 'px';
        floatTip.style.display = 'block';
    }

    var tipTargets = sidebar.querySelectorAll('.menu-bar li a, .search-box');
    for (var i = 0; i < tipTargets.length; i++) {
        (function (el) {
            el.addEventListener('mouseenter', function () {
                showFloatTip(el);
            });
            el.addEventListener('mouseleave', hideFloatTip);
            el.addEventListener('click', hideFloatTip);
        })(tipTargets[i]);
    }
    menuBar.addEventListener('scroll', hideFloatTip, { passive: true });
    window.addEventListener('resize', hideFloatTip, { passive: true });

    // Submenus Labs (labs_menu_submenus) — Flyout lateral no hover + Sanfonado no clique
    if (sidebar.classList.contains('is-labs-submenus')) {
        var menuLinks = menuBar.querySelector('ul.menu-links');
        var allGroups = sidebar.querySelectorAll('.sb-has-sub');
        var groupToggles = sidebar.querySelectorAll('.sb-group-toggle');
        var directLinks = menuLinks ? menuLinks.querySelectorAll(':scope > li:not(.sb-has-sub)') : [];
        var flyout = document.getElementById('sidebar-labs-flyout');
        if (!flyout) {
            flyout = document.createElement('div');
            flyout.id = 'sidebar-labs-flyout';
            flyout.setAttribute('role', 'menu');
            flyout.setAttribute('aria-hidden', 'true');
            document.body.appendChild(flyout);
        }

        var flyoutOpenTimer = null;
        var flyoutCloseTimer = null;
        var activeFlyoutGroup = null;

        function isSidebarCompact() {
            var r = sidebar.getBoundingClientRect();
            return r.width > 0 && r.width <= 105;
        }

        function setGroupExpanded(li, isOpen) {
            if (!li) return;
            li.classList.toggle('is-expanded', !!isOpen);
            var btn = li.querySelector('.sb-group-toggle');
            if (btn) btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }

        function cancelFlyoutTimers() {
            if (flyoutOpenTimer) {
                clearTimeout(flyoutOpenTimer);
                flyoutOpenTimer = null;
            }
            if (flyoutCloseTimer) {
                clearTimeout(flyoutCloseTimer);
                flyoutCloseTimer = null;
            }
        }

        function closeFlyout() {
            cancelFlyoutTimers();
            if (activeFlyoutGroup) {
                activeFlyoutGroup.classList.remove('is-flyout-open');
                activeFlyoutGroup = null;
            }
            flyout.classList.remove('is-open');
            flyout.setAttribute('aria-hidden', 'true');
        }

        function scheduleCloseFlyout(delay) {
            if (flyoutOpenTimer) {
                clearTimeout(flyoutOpenTimer);
                flyoutOpenTimer = null;
            }
            if (flyoutCloseTimer) {
                clearTimeout(flyoutCloseTimer);
            }
            flyoutCloseTimer = setTimeout(closeFlyout, typeof delay === 'number' ? delay : 160);
        }

        function openFlyout(li, force) {
            if (!li || window.innerWidth <= 480) {
                closeFlyout();
                return;
            }
            var sRect = sidebar.getBoundingClientRect();
            if (sRect.width <= 0) {
                closeFlyout();
                return;
            }
            // Na sidebar larga, se o grupo já estiver expandido inline, não abrir flyout duplicado (exceto via teclado)
            if (!force && !isSidebarCompact() && li.classList.contains('is-expanded')) {
                closeFlyout();
                return;
            }
            var toggle = li.querySelector('.sb-group-toggle');
            var subItems = li.querySelectorAll('.sb-sub-list > li');
            if (!toggle || !subItems.length) {
                closeFlyout();
                return;
            }

            // Monta o conteúdo do painel flutuante com segurança (DOM/textContent)
            while (flyout.firstChild) {
                flyout.removeChild(flyout.firstChild);
            }
            var head = document.createElement('div');
            head.className = 'sb-flyout-head';
            var headIconSrc = toggle.querySelector('.iconX');
            if (headIconSrc) {
                var headIcon = document.createElement('i');
                headIcon.className = headIconSrc.className.replace(/\biconX\b/g, '').trim();
                headIcon.setAttribute('aria-hidden', 'true');
                head.appendChild(headIcon);
            }
            var headTitleSrc = toggle.querySelector('.title');
            var headTitle = document.createElement('span');
            headTitle.textContent = headTitleSrc ? headTitleSrc.textContent.replace(/\s+/g, ' ').trim() : '';
            head.appendChild(headTitle);
            flyout.appendChild(head);

            var list = document.createElement('ul');
            list.className = 'sb-flyout-list';
            for (var i = 0; i < subItems.length; i++) {
                var srcLi = subItems[i];
                var srcA = srcLi.querySelector('a');
                if (!srcA) continue;
                var fLi = document.createElement('li');
                fLi.className = 'sb-flyout-item' + (srcLi.classList.contains('active') ? ' active' : '');
                var fA = document.createElement('a');
                fA.className = 'sb-flyout-link';
                fA.setAttribute('role', 'menuitem');
                fA.href = srcA.getAttribute('href') || '#';
                var srcIcon = srcA.querySelector('.iconX');
                if (srcIcon) {
                    var fIcon = document.createElement('i');
                    fIcon.className = srcIcon.className.replace(/\biconX\b/g, '').trim();
                    fIcon.setAttribute('aria-hidden', 'true');
                    fA.appendChild(fIcon);
                }
                var srcText = srcA.querySelector('.title');
                var fSpan = document.createElement('span');
                fSpan.textContent = srcText ? srcText.textContent.replace(/\s+/g, ' ').trim() : '';
                fA.appendChild(fSpan);
                fA.addEventListener('mouseenter', function () {
                    clearFlyoutKbdFocus();
                });
                fLi.appendChild(fA);
                list.appendChild(fLi);
            }
            flyout.appendChild(list);

            if (activeFlyoutGroup && activeFlyoutGroup !== li) {
                activeFlyoutGroup.classList.remove('is-flyout-open');
            }
            activeFlyoutGroup = li;
            li.classList.add('is-flyout-open');
            hideFloatTip();

            // Mede altura real e limita à viewport para nunca cortar itens próximos ao rodapé
            flyout.style.visibility = 'hidden';
            flyout.classList.add('is-open');
            flyout.setAttribute('aria-hidden', 'false');
            var tRect = toggle.getBoundingClientRect();
            var flyoutH = flyout.offsetHeight || 160;
            var left = Math.round(sRect.right + 6);
            var maxTop = Math.max(8, window.innerHeight - flyoutH - 8);
            var top = Math.max(8, Math.min(Math.round(tRect.top - 6), maxTop));
            flyout.style.left = left + 'px';
            flyout.style.top = top + 'px';
            flyout.style.visibility = '';
        }

        var supportsPointer = !!window.PointerEvent;
        var fineHoverQuery = window.matchMedia ? window.matchMedia('(hover: hover) and (pointer: fine)') : null;
        var enterEvt = supportsPointer ? 'pointerenter' : 'mouseenter';
        var leaveEvt = supportsPointer ? 'pointerleave' : 'mouseleave';

        function isMouseHoverAllowed(e) {
            if (window.innerWidth <= 480) return false;
            if (supportsPointer) {
                if (e && e.pointerType && e.pointerType !== 'mouse') return false;
                return true;
            }
            return fineHoverQuery ? fineHoverQuery.matches : true;
        }

        for (var g = 0; g < allGroups.length; g++) {
            (function (li) {
                li.addEventListener(enterEvt, function (e) {
                    if (!isMouseHoverAllowed(e)) return;
                    if (flyoutCloseTimer) {
                        clearTimeout(flyoutCloseTimer);
                        flyoutCloseTimer = null;
                    }
                    if (flyoutOpenTimer) {
                        clearTimeout(flyoutOpenTimer);
                        flyoutOpenTimer = null;
                    }
                    // Se já há um flyout aberto, troca imediatamente; senão aplica intenção leve de 55ms
                    if (activeFlyoutGroup && flyout.classList.contains('is-open')) {
                        openFlyout(li);
                    } else {
                        flyoutOpenTimer = setTimeout(function () {
                            flyoutOpenTimer = null;
                            openFlyout(li);
                        }, 55);
                    }
                });
                li.addEventListener(leaveEvt, function (e) {
                    if (supportsPointer && e && e.pointerType && e.pointerType !== 'mouse') return;
                    scheduleCloseFlyout(160);
                });
            })(allGroups[g]);
        }

        for (var d = 0; d < directLinks.length; d++) {
            directLinks[d].addEventListener(enterEvt, function (e) {
                if (!isMouseHoverAllowed(e)) return;
                if (activeFlyoutGroup || flyoutOpenTimer) {
                    closeFlyout();
                }
            });
        }

        flyout.addEventListener(enterEvt, function (e) {
            if (!isMouseHoverAllowed(e)) return;
            if (flyoutCloseTimer) {
                clearTimeout(flyoutCloseTimer);
                flyoutCloseTimer = null;
            }
        });
        flyout.addEventListener(leaveEvt, function (e) {
            if (supportsPointer && e && e.pointerType && e.pointerType !== 'mouse') return;
            scheduleCloseFlyout(160);
        });

        sidebar.addEventListener(leaveEvt, function (e) {
            if (!isMouseHoverAllowed(e)) return;
            scheduleCloseFlyout(160);
        });

        function getFlyoutLinks() {
            return Array.prototype.slice.call(flyout.querySelectorAll('.sb-flyout-link'));
        }

        function clearFlyoutKbdFocus() {
            var links = getFlyoutLinks();
            for (var i = 0; i < links.length; i++) {
                links[i].classList.remove('is-kbd-focus');
            }
        }

        function focusFlyoutIndex(idx) {
            var links = getFlyoutLinks();
            if (!links.length) return;
            var targetIdx = ((idx % links.length) + links.length) % links.length;
            for (var i = 0; i < links.length; i++) {
                links[i].classList.toggle('is-kbd-focus', i === targetIdx);
            }
            try {
                links[targetIdx].focus();
            } catch (e) {}
        }

        function isEditableTarget(el) {
            if (!el) return false;
            var tag = (el.tagName || '').toUpperCase();
            return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || !!el.isContentEditable;
        }

        menuBar.addEventListener('scroll', closeFlyout, { passive: true });
        window.addEventListener('resize', closeFlyout, { passive: true });
        document.addEventListener('keydown', function (e) {
            if (!flyout.classList.contains('is-open')) return;
            var key = e.key || '';
            var code = e.keyCode || 0;
            var focusInFlyout = flyout.contains(document.activeElement);

            if (key === 'Escape' || code === 27) {
                e.preventDefault();
                var escParent = activeFlyoutGroup ? activeFlyoutGroup.querySelector('.sb-group-toggle') : null;
                closeFlyout();
                if (focusInFlyout && escParent) {
                    try { escParent.focus(); } catch (err) {}
                }
                return;
            }
            if (isEditableTarget(e.target)) return;

            var links = getFlyoutLinks();
            if (!links.length) return;
            var curIdx = links.indexOf(document.activeElement);
            if (curIdx === -1) {
                for (var k = 0; k < links.length; k++) {
                    if (links[k].classList.contains('is-kbd-focus')) {
                        curIdx = k;
                        break;
                    }
                }
            }

            if (key === 'ArrowDown' || code === 40) {
                e.preventDefault();
                if (curIdx === -1) {
                    var activeIdx = 0;
                    for (var a = 0; a < links.length; a++) {
                        if (links[a].parentElement && links[a].parentElement.classList.contains('active')) {
                            activeIdx = a;
                            break;
                        }
                    }
                    focusFlyoutIndex(activeIdx);
                } else {
                    focusFlyoutIndex(curIdx + 1);
                }
            } else if (key === 'ArrowUp' || code === 38) {
                e.preventDefault();
                focusFlyoutIndex(curIdx === -1 ? links.length - 1 : curIdx - 1);
            } else if (key === 'ArrowLeft' || code === 37) {
                if (focusInFlyout || curIdx !== -1) {
                    e.preventDefault();
                    var leftParent = activeFlyoutGroup ? activeFlyoutGroup.querySelector('.sb-group-toggle') : null;
                    closeFlyout();
                    if (leftParent) {
                        try { leftParent.focus(); } catch (err) {}
                    }
                }
            } else if (key === 'Enter' || code === 13) {
                if (document.activeElement && document.activeElement.classList && document.activeElement.classList.contains('sb-flyout-link')) {
                    return;
                }
                if (curIdx !== -1 && links[curIdx]) {
                    e.preventDefault();
                    links[curIdx].click();
                }
            }
        });
        document.addEventListener('click', function (e) {
            if (!flyout.classList.contains('is-open')) return;
            if (flyout.contains(e.target) || sidebar.contains(e.target)) return;
            closeFlyout();
        });
        if (window.MutationObserver) {
            var flyoutSbObs = new MutationObserver(function () {
                if (flyout.classList.contains('is-open')) {
                    closeFlyout();
                }
            });
            flyoutSbObs.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
        }

        // Clique continua funcionando como sanfonado inline real (desktop e mobile)
        for (var t = 0; t < groupToggles.length; t++) {
            groupToggles[t].addEventListener('keydown', function (e) {
                if ((e.key === 'ArrowRight' || e.keyCode === 39) && window.innerWidth > 480) {
                    var li = this.closest('.sb-has-sub');
                    if (!li) return;
                    e.preventDefault();
                    cancelFlyoutTimers();
                    openFlyout(li, true);
                    focusFlyoutIndex(0);
                }
            });
            groupToggles[t].addEventListener('click', function (e) {
                e.preventDefault();
                hideFloatTip();
                closeFlyout();
                var li = this.closest('.sb-has-sub');
                if (!li) return;
                if (li.classList.contains('is-expanded')) {
                    setGroupExpanded(li, false);
                } else {
                    for (var k = 0; k < allGroups.length; k++) {
                        if (allGroups[k] !== li && allGroups[k].classList.contains('is-expanded')) {
                            setGroupExpanded(allGroups[k], false);
                        }
                    }
                    setGroupExpanded(li, true);
                }
            });
        }
    }

    // Isola completamente o scroll (mouse wheel e toque/dedo) dentro da barra lateral
    sidebar.addEventListener('wheel', function (e) {
        var deltaY = e.deltaY || 0;
        var inMenuBar = menuBar.contains(e.target);

        if (!inMenuBar) {
            if (menuBar.scrollHeight > menuBar.clientHeight + 1 && deltaY !== 0) {
                menuBar.scrollTop += deltaY;
            }
            e.preventDefault();
            e.stopPropagation();
            return;
        }

        var canScroll = menuBar.scrollHeight > menuBar.clientHeight + 1;
        if (!canScroll) {
            e.preventDefault();
            e.stopPropagation();
            return;
        }

        var atTop = menuBar.scrollTop <= 0;
        var atBottom = menuBar.scrollTop + menuBar.clientHeight >= menuBar.scrollHeight - 1;
        if ((deltaY < 0 && atTop) || (deltaY > 0 && atBottom)) {
            e.preventDefault();
        }
        e.stopPropagation();
    }, { passive: false });

    var lastTouchY = null;
    var touchStartedInMenuBar = false;

    sidebar.addEventListener('touchstart', function (e) {
        if (e.touches && e.touches.length === 1) {
            lastTouchY = e.touches[0].clientY;
            touchStartedInMenuBar = menuBar.contains(e.target);
        } else {
            lastTouchY = null;
        }
    }, { passive: true });

    sidebar.addEventListener('touchmove', function (e) {
        if (!e.touches || e.touches.length !== 1 || lastTouchY === null) return;
        var currentY = e.touches[0].clientY;
        var dy = currentY - lastTouchY;
        lastTouchY = currentY;

        if (!touchStartedInMenuBar || menuBar.scrollHeight <= menuBar.clientHeight + 1) {
            e.preventDefault();
            e.stopPropagation();
            return;
        }

        var atTop = menuBar.scrollTop <= 0;
        var atBottom = menuBar.scrollTop + menuBar.clientHeight >= menuBar.scrollHeight - 1;
        if ((dy > 0 && atTop) || (dy < 0 && atBottom)) {
            e.preventDefault();
        }
        e.stopPropagation();
    }, { passive: false });
})();
</script>
<!--End sidebar-menu-->
