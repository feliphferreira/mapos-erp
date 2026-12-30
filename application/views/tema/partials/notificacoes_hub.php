<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div id="maposNotifHub"
     data-endpoint="<?= site_url('mapos/resumoNotificacoes') ?>"
     data-pos-log-endpoint="<?= site_url('pos_servico/registrar_envio') ?>"
     data-pref-endpoint="<?= site_url('mapos/salvarPreferenciasNotificacoes') ?>"
     data-acao-endpoint="<?= site_url('mapos/acaoNotificacao') ?>"
     data-restore-endpoint="<?= site_url('mapos/restaurarNotificacoes') ?>"
     data-cobranca-endpoint="<?= site_url('mapos/registrarCobrancaNotif') ?>"
     data-agenda-concluir-endpoint="<?= site_url('agenda/concluir_item') ?>"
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
                <button type="button" id="maposNotifPrefsBtn" class="mapos-notif-ctrl-btn" title="Preferências" aria-label="Preferências de notificações">
                    <i class="bx bx-slider-alt"></i>
                </button>
                <button type="button" id="maposNotifRefreshBtn" class="mapos-notif-ctrl-btn" title="Atualizar" aria-label="Atualizar notificações">
                    <i class="bx bx-refresh"></i>
                </button>
                <button type="button" id="maposNotifCloseCardBtn" class="mapos-notif-ctrl-btn" title="Fechar" aria-label="Fechar painel">
                    <i class="bx bx-x"></i>
                </button>
            </div>
        </div>

        <div id="maposNotifItemView">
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

                <div class="mapos-notif-snooze-row">
                    <button type="button" id="maposNotifCompleteBtn" class="mapos-notif-snooze-btn mapos-notif-snooze-btn--complete" title="Marcar como concluído" hidden>
                        <i class="bx bx-check-circle"></i>
                        <span>Concluir</span>
                    </button>
                    <button type="button" id="maposNotifSnooze2hBtn" class="mapos-notif-snooze-btn" title="Adiar por 2 horas">
                        <i class="bx bx-time-five"></i>
                        <span>Adiar 2h</span>
                    </button>
                    <button type="button" id="maposNotifSeenTodayBtn" class="mapos-notif-snooze-btn" title="Ocultar até o fim do dia">
                        <i class="bx bx-check-double"></i>
                        <span>Visto hoje</span>
                    </button>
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

        <div id="maposNotifPrefsView" class="mapos-notif-prefs-view" hidden>
            <div class="mapos-notif-prefs-scroll">
                <div class="mapos-notif-prefs-section">
                    <div class="mapos-notif-prefs-label">Assuntos exibidos</div>
                    <div id="maposNotifPrefsModules" class="mapos-notif-prefs-list"></div>
                </div>

                <div class="mapos-notif-prefs-section">
                    <div class="mapos-notif-prefs-label">Alertas em tempo real</div>

                    <div class="mapos-notif-pref-row mapos-notif-pref-row--sound">
                        <label for="maposNotifPrefSound" class="mapos-notif-pref-text">
                            <i class="bx bx-volume-full"></i>
                            <span>Som de alertas</span>
                        </label>
                        <div class="mapos-notif-pref-sound-controls">
                            <button type="button" id="maposNotifTestSoundBtn" class="mapos-notif-test-sound-btn" title="Ouvir alerta de tempo vencido">Testar</button>
                            <input type="checkbox" id="maposNotifPrefSound" class="mapos-notif-switch" />
                        </div>
                    </div>

                    <label class="mapos-notif-pref-row">
                        <span class="mapos-notif-pref-text">
                            <i class="bx bx-bell-plus"></i>
                            <span>Alerta do navegador</span>
                        </span>
                        <input type="checkbox" id="maposNotifPrefDesktop" class="mapos-notif-switch" />
                    </label>

                    <div id="maposNotifDesktopHint" class="mapos-notif-pref-hint" hidden></div>

                    <div class="mapos-notif-pref-row mapos-notif-pref-row--select">
                        <label for="maposNotifPrefInterval" class="mapos-notif-pref-text">
                            <i class="bx bx-sync"></i>
                            <span>Atualização automática</span>
                        </label>
                        <select id="maposNotifPrefInterval" class="mapos-notif-pref-select">
                            <option value="120">2 min</option>
                            <option value="180">3 min</option>
                            <option value="300">5 min</option>
                            <option value="0">Desligado</option>
                        </select>
                    </div>
                </div>

                <div id="maposNotifRestoreWrap" class="mapos-notif-restore-wrap" hidden>
                    <button type="button" id="maposNotifRestoreBtn" class="mapos-notif-restore-btn">
                        <i class="bx bx-revision"></i>
                        <span id="maposNotifRestoreText">Restaurar ocultas</span>
                    </button>
                </div>
            </div>

            <div class="mapos-notif-card-footer">
                <button type="button" id="maposNotifPrefsBackBtn" class="mapos-notif-action-btn">
                    <i class="bx bx-arrow-back"></i>
                    <span>Voltar</span>
                </button>
                <button type="button" id="maposNotifPrefsSaveBtn" class="mapos-notif-action-btn mapos-notif-action-btn--primary">
                    <i class="bx bx-check"></i>
                    <span>Salvar</span>
                </button>
            </div>
        </div>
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
