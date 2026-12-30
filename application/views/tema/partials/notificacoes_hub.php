<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div id="maposNotifHub"
     data-endpoint="<?= site_url('mapos/resumoNotificacoes') ?>"
     data-pos-log-endpoint="<?= site_url('pos_servico/registrar_envio') ?>"
     hidden>
    <div id="maposNotifBackdrop" class="mapos-notif-backdrop"></div>

    <div id="maposNotifCard" class="mapos-notif-card" role="dialog" aria-label="Notificações do módulo" aria-hidden="true">
        <div class="mapos-notif-card-header">
            <div class="mapos-notif-card-heading">
                <span id="maposNotifCardIcon" class="mapos-notif-card-icon">
                    <i id="maposNotifCardIconEl" class="bx bx-bell"></i>
                </span>
                <div class="mapos-notif-card-titles">
                    <span id="maposNotifCardTitle" class="mapos-notif-card-title">Notificações</span>
                    <span id="maposNotifCardSub" class="mapos-notif-card-sub"></span>
                </div>
            </div>
            <div class="mapos-notif-card-controls">
                <button type="button" id="maposNotifRefreshBtn" class="mapos-notif-ctrl-btn" title="Atualizar" aria-label="Atualizar notificações">
                    <i class="bx bx-refresh"></i>
                </button>
                <button type="button" id="maposNotifCloseCardBtn" class="mapos-notif-ctrl-btn" title="Fechar" aria-label="Fechar painel">
                    <i class="bx bx-x"></i>
                </button>
            </div>
        </div>

        <div class="mapos-notif-card-body">
            <div id="maposNotifItemContent" class="mapos-notif-item-content">
                <div class="mapos-notif-item-top">
                    <span id="maposNotifItemBadge" class="mapos-notif-badge mapos-notif-badge--neutral"></span>
                    <span id="maposNotifPageCounter" class="mapos-notif-page-counter"></span>
                </div>
                <div id="maposNotifItemTitle" class="mapos-notif-item-title"></div>
                <div id="maposNotifItemSub" class="mapos-notif-item-sub"></div>
                <div id="maposNotifItemDetail" class="mapos-notif-item-detail"></div>
            </div>

            <div class="mapos-notif-pager">
                <div class="mapos-notif-pager-arrows">
                    <button type="button" id="maposNotifPrevBtn" class="mapos-notif-pager-btn" title="Anterior" aria-label="Ocorrência anterior">
                        <i class="bx bx-chevron-left"></i>
                    </button>
                    <button type="button" id="maposNotifNextBtn" class="mapos-notif-pager-btn" title="Próxima" aria-label="Próxima ocorrência">
                        <i class="bx bx-chevron-right"></i>
                    </button>
                </div>
                <div id="maposNotifDots" class="mapos-notif-dots" aria-hidden="true"></div>
                <a id="maposNotifAllLink" class="mapos-notif-pager-all" href="#">
                    Ver módulo <i class="bx bx-right-arrow-alt"></i>
                </a>
            </div>
        </div>

        <div id="maposNotifCardFooter" class="mapos-notif-card-footer"></div>
    </div>

    <div id="maposNotifBubbles" class="mapos-notif-bubbles" role="group" aria-label="Assuntos com notificações"></div>

    <button type="button"
            id="maposNotifFab"
            class="mapos-notif-fab"
            aria-label="Central de Notificações"
            aria-expanded="false"
            aria-controls="maposNotifBubbles">
        <i class="bx bx-bell mapos-notif-fab-icon mapos-notif-fab-icon--bell"></i>
        <i class="bx bx-x mapos-notif-fab-icon mapos-notif-fab-icon--close"></i>
        <span id="maposNotifFabBadge" class="mapos-notif-fab-badge">0</span>
    </button>
</div>
