<?php
$afContext = $af_context ?? 'painel';
$afTheme = $configuration['app_theme'] ?? 'default';
$permUser = $this->session->userdata('permissao');
$podeEditarAgenda = $this->permission->checkPermission($permUser, 'eOs') || $this->permission->checkPermission($permUser, 'aOs');
$podeExcluirOs = $this->permission->checkPermission($permUser, 'dOs');
$podeEditarOs = $this->permission->checkPermission($permUser, 'eOs');
$podeVerOs = $this->permission->checkPermission($permUser, 'vOs');
$fluxosLista = $agenda_fluxos ?? [];
$tecnicosLista = $agenda_tecnicos ?? [];
$masterToken = $agenda_master_token ?? '';
$feedGeralUrl = site_url('agenda_ics/feed/' . $masterToken);
$userIdAtual = (int) $this->session->userdata('id_admin');
$afSessionUid = (string) ($this->session->userdata('af_session_uid') ?? '');
if ($afSessionUid === '') {
    try {
        $afSessionUid = bin2hex(random_bytes(8));
    } catch (Exception $e) {
        $afSessionUid = sha1(uniqid('afsess_', true));
    }
    $this->session->set_userdata('af_session_uid', $afSessionUid);
}
$afBtnCount = ($podeEditarAgenda ? 2 : 0) + 1 + ($afContext === 'painel' ? 1 : 0);
?>
<link rel="stylesheet" href="<?= base_url('assets/css/agenda-fluxos.css?v=' . (@filemtime(FCPATH . 'assets/css/agenda-fluxos.css') ?: '1')); ?>" />
<script>if (typeof window.Swal === 'undefined') { document.write('<script src="<?= base_url('assets/js/sweetalert2.all.min.js'); ?>"><\/script>'); }</script>

<div id="afRootWidget"
     class="af-root af-context-<?= htmlspecialchars($afContext, ENT_QUOTES, 'UTF-8'); ?>"
     data-af-theme="<?= htmlspecialchars($afTheme, ENT_QUOTES, 'UTF-8'); ?>">

    <!-- Barra Principal Clean (Linha Única: Modo + Ação Principal + Menu Secundário) -->
    <div class="af-toolbar">
        <div class="af-toolbar-group af-toolbar-modes">
            <div class="af-segmented" role="group" aria-label="Alternar visualização">
                <button type="button" class="af-seg-btn is-active" data-af-mode="dia" id="afBtnModeDia">
                    <i class="bx bx-time-five"></i> <span>Diário</span>
                </button>
                <button type="button" class="af-seg-btn" data-af-mode="mes" id="afBtnModeMes">
                    <i class="bx bx-calendar"></i> <span>Mês</span>
                </button>
            </div>
        </div>

        <div class="af-toolbar-group af-toolbar-clean-actions">
            <?php if ($podeEditarAgenda) : ?>
                <button type="button" class="button btn btn-mini btn-success af-tb-btn af-primary-cta" id="afBtnNovoEvento">
                    <span class="button__icon"><i class="bx bx-plus"></i></span>
                    <span class="button__text2">Agendar</span>
                </button>
            <?php endif; ?>

            <div class="af-more-wrap" id="afMoreWrap">
                <button type="button" class="af-more-trigger" id="afBtnMoreActions" aria-haspopup="true" aria-expanded="false" title="Mais opções da agenda">
                    <i class="bx bx-dots-vertical-rounded"></i>
                </button>
                <div class="af-more-menu" id="afMoreMenu" role="menu">
                    <?php if ($podeEditarAgenda) : ?>
                        <button type="button" class="af-more-item" id="afBtnGerenciarFluxos" role="menuitem">
                            <i class="bx bx-git-branch"></i>
                            <span>Gerenciar fluxos</span>
                        </button>
                    <?php endif; ?>
                    <button type="button" class="af-more-item" id="afBtnGoogleAgenda" role="menuitem">
                        <i class="bx bxl-google"></i>
                        <span>Google Agenda</span>
                    </button>
                    <?php if ($afContext === 'painel') : ?>
                        <a href="<?= site_url('agenda'); ?>" class="af-more-item" role="menuitem">
                            <i class="bx bx-expand-alt"></i>
                            <span>Abrir módulo completo</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Barra de Seleção de Fluxos + Filtros de OS -->
    <div class="af-fluxos-bar">
        <div class="af-fluxo-chips" id="afFluxoChipsContainer"></div>

        <div class="af-os-filters" id="afOsFiltersContainer">
            <?php $statusAtivosAgenda = $configuration['os_status_list_array'] ?? MY_Controller::getTodosStatusSistema(); ?>
            <select id="afFilterStatusOs" aria-label="Filtrar OS por Status">
                <option value="">Status: Todos</option>
                <?php foreach ($statusAtivosAgenda as $stOpt) : ?>
                    <option value="<?= htmlspecialchars($stOpt, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($stOpt, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>

            <select id="afFilterTecnicoOs" aria-label="Filtrar OS por Técnico">
                <option value="0">Técnico: Todos</option>
                <?php foreach ($tecnicosLista as $tec) : ?>
                    <option value="<?= (int) $tec->idUsuarios; ?>"><?= htmlspecialchars($tec->nome, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- Visão Mensal (Quadrados com Pontos Coloridos sem Rolagem) -->
    <div class="af-mes-container" id="afMesContainer">
        <div class="af-mes-layout">
            <div class="af-month-cal-box">
                <div class="af-month-head">
                    <div class="af-month-nav-group">
                        <button type="button" class="button btn btn-mini btn-inverse af-tb-btn af-icon-only" id="afBtnPrevMonth" title="Mês anterior">
                            <span class="button__icon"><i class="bx bx-chevron-left"></i></span>
                        </button>
                        <button type="button" class="button btn btn-mini btn-inverse af-tb-btn af-nav-short" id="afBtnMonthToday" title="Ir para o mês atual">
                            <span class="button__text2">Hoje</span>
                        </button>
                        <button type="button" class="button btn btn-mini btn-inverse af-tb-btn af-icon-only" id="afBtnNextMonth" title="Próximo mês">
                            <span class="button__icon"><i class="bx bx-chevron-right"></i></span>
                        </button>
                    </div>
                    <div class="af-month-title" id="afMonthTitleLabel"></div>
                </div>

                <div class="af-month-weekdays" aria-hidden="true">
                    <span><em class="af-wd-full">Dom</em><em class="af-wd-short">D</em></span>
                    <span><em class="af-wd-full">Seg</em><em class="af-wd-short">S</em></span>
                    <span><em class="af-wd-full">Ter</em><em class="af-wd-short">T</em></span>
                    <span><em class="af-wd-full">Qua</em><em class="af-wd-short">Q</em></span>
                    <span><em class="af-wd-full">Qui</em><em class="af-wd-short">Q</em></span>
                    <span><em class="af-wd-full">Sex</em><em class="af-wd-short">S</em></span>
                    <span><em class="af-wd-full">Sáb</em><em class="af-wd-short">S</em></span>
                </div>

                <div class="af-month-grid" id="afMonthGrid" role="grid" aria-label="Calendário mensal"></div>

                <div class="af-month-legend" id="afMonthLegend"></div>
            </div>

            <div class="af-month-side" id="afMonthSidePanel">
                <div class="af-month-side-head">
                    <span><i class="bx bx-list-ul"></i> Agendamentos do Mês</span>
                    <span class="af-month-side-badge" id="afMonthSideCount">0</span>
                </div>
                <div class="af-month-side-body" id="afMonthSideList"></div>
            </div>
        </div>
    </div>

    <!-- Visão Fluxo Diário (Linha Horizontal do Agora + Trava Inteligente de Scroll) -->
    <div class="af-dia-container" id="afDiaContainer" style="display: none;">
        <div class="af-dia-head">
            <div class="af-date-nav" id="afDayNavControls">
                <button type="button" class="af-nav-circle" id="afBtnPrevDay" title="Dia anterior" aria-label="Dia anterior">
                    <i class="bx bx-chevron-left"></i>
                </button>
                <button type="button" class="af-date-pill-btn" id="afDateTriggerBtn" title="Escolher outra data">
                    <i class="bx bx-calendar"></i>
                    <span class="af-date-human" id="afSelectedDateHuman"></span>
                    <input type="date" id="afSelectedDateInput" class="af-date-native-overlay" value="<?= date('Y-m-d'); ?>" aria-label="Selecionar data" />
                </button>
                <button type="button" class="af-nav-circle" id="afBtnNextDay" title="Próximo dia" aria-label="Próximo dia">
                    <i class="bx bx-chevron-right"></i>
                </button>
                <button type="button" class="af-today-ghost-btn" id="afBtnToday" title="Ir para hoje" style="display: none;">
                    Hoje
                </button>
            </div>

            <div class="af-dia-head-right">
                <span class="af-hscroll-hint" id="afHScrollHint" style="display:none;"><i class="bx bx-move-horizontal"></i> Deslize</span>
                <button type="button" class="af-live-pill is-locked" id="afLivePillBtn" title="Travar ou destravar a grade de horários">
                    <span class="af-live-dot"></span>
                    <i class="bx bx-lock-alt af-live-lock-icon" id="afLiveLockIcon"></i>
                    <span id="afLivePillText">Travado em Agora</span>
                </button>
            </div>
        </div>

        <div class="af-allday-strip" id="afAllDayStrip"></div>

        <div class="af-day-columns-header is-single-lane" id="afDayColumnsHeader">
            <div class="af-gutter-head">Hora</div>
            <div class="af-cols-head-scroller" id="afColsHeadScroller">
                <div class="af-cols-head-track" id="afColsHeadTrack"></div>
            </div>
        </div>

        <div class="af-day-shell is-scroll-locked" id="afDayShell">
            <div class="af-day-viewport is-scroll-locked" id="afDayViewport">
                <div class="af-day-canvas" id="afDayCanvas">
                    <div class="af-time-gutter" id="afTimeGutter">
                        <div class="af-hour-labels" id="afHourLabels"></div>
                        <div class="af-now-gutter-pin" id="afNowGutterPin" style="display: none;">
                            <span class="af-now-badge" id="afNowBadge">00:00</span>
                        </div>
                    </div>
                    <div class="af-lanes-area" id="afLanesArea">
                        <div class="af-grid-lines" id="afGridLines"></div>
                        <div class="af-now-line" id="afNowLine" style="display: none;"><span class="af-now-dot"></span></div>
                        <div id="afLanesColumns" style="display: flex; flex: 1 1 auto; width: 100%; position: relative; z-index: 5;"></div>
                    </div>
                </div>
            </div>
            <button type="button" class="af-scroll-lock-float is-locked" id="afScrollLockOverlayBtn" aria-label="Alternar trava da grade de horários">
                <i class="bx bx-lock-open-alt" id="afScrollLockFloatIcon"></i>
                <span id="afScrollLockFloatText">Destravar horários</span>
            </button>
        </div>
    </div>
</div>

<!-- Modal Tour Passo a Passo (Exibido 1 vez ao usuário ou ao clicar no botão Tour) -->
<div id="afModalTour" class="modal hide fade af-modal af-modal-tour" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h4><i class="bx bx-compass"></i> Guia Rápido — Agenda com Fluxos</h4>
    </div>
    <div class="modal-body">
        <div class="af-tour-progress-bar">
            <span class="af-tour-step-badge" id="afTourStepBadge">Passo 1 de 5</span>
            <div class="af-tour-dots" id="afTourDots"></div>
        </div>

        <div class="af-tour-hero">
            <div class="af-tour-hero-icon" id="afTourIconBox" style="background: #0284c7;">
                <i class="bx bx-git-branch" id="afTourIcon"></i>
            </div>
            <div>
                <h5 id="afTourTitle"></h5>
                <p id="afTourDesc"></p>
            </div>
        </div>

        <div class="af-tour-preview" id="afTourPreview"></div>
    </div>
    <div class="modal-footer">
        <div class="af-modal-footer-actions">
            <button type="button" class="button btn btn-mini btn-inverse af-tb-btn" id="afTourBtnPular">
                <span class="button__icon"><i class="bx bx-skip-next"></i></span>
                <span class="button__text2">Pular Tour</span>
            </button>
            <button type="button" class="button btn btn-mini btn-warning af-tb-btn" id="afTourBtnAction" style="display:none;">
                <span class="button__icon"><i class="bx bx-bus"></i></span>
                <span class="button__text2">Criar Ônibus</span>
            </button>
            <button type="button" class="button btn btn-mini btn-warning af-tb-btn" id="afTourBtnPrev">
                <span class="button__icon"><i class="bx bx-chevron-left"></i></span>
                <span class="button__text2">Anterior</span>
            </button>
            <button type="button" class="button btn btn-mini btn-success af-tb-btn" id="afTourBtnNext">
                <span class="button__icon"><i class="bx bx-chevron-right"></i></span>
                <span class="button__text2" id="afTourNextTxt">Próximo</span>
            </button>
        </div>
    </div>
</div>

<!-- Modal Criar / Editar Agendamento no Fluxo -->
<div id="afModalEvento" class="modal hide fade af-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h4><i class="bx bx-calendar-plus"></i> <span id="afModalEventoTitle">Novo Agendamento no Fluxo</span></h4>
    </div>
    <div class="modal-body">
        <form id="afFormEvento" onsubmit="return false;">
            <input type="hidden" id="afEvId" value="" />
            <input type="hidden" id="afEvDataOriginal" value="" />
            <input type="hidden" id="afEvIsExcecao" value="0" />
            <input type="hidden" id="afEvIsRecorrente" value="0" />

            <div class="af-scope-box" id="afEvScopeBox" style="display: none;">
                <div class="af-scope-title">
                    <i class="bx bx-repeat"></i> Série recorrente • <span id="afEvScopeDateLabel"></span>
                </div>
                <div class="af-scope-radios">
                    <label class="af-scope-radio-label">
                        <input type="radio" name="afEvEscopo" value="excecao_dia" checked> Somente este dia
                    </label>
                    <label class="af-scope-radio-label">
                        <input type="radio" name="afEvEscopo" value="serie"> Toda a série
                    </label>
                </div>
                <div class="af-scope-actions">
                    <button type="button" class="button btn btn-mini btn-danger af-tb-btn" id="afBtnCancelarDia">
                        <span class="button__icon"><i class="bx bx-block"></i></span>
                        <span class="button__text2">Cancelar só hoje</span>
                    </button>
                    <button type="button" class="button btn btn-mini btn-info af-tb-btn" id="afBtnRestaurarDia" style="display: none;">
                        <span class="button__icon"><i class="bx bx-reset"></i></span>
                        <span class="button__text2">Restaurar série</span>
                    </button>
                </div>
            </div>

            <div class="af-ev-grid">
                <div>
                    <div class="af-mini-cal">
                        <div class="af-mini-cal-head">
                            <button type="button" class="af-mini-cal-nav" id="afMiniCalPrev"><i class="bx bx-chevron-left"></i></button>
                            <span id="afMiniCalLabel">Novembro 2026</span>
                            <button type="button" class="af-mini-cal-nav" id="afMiniCalNext"><i class="bx bx-chevron-right"></i></button>
                        </div>
                        <div class="af-mini-cal-weekdays">
                            <span>D</span><span>S</span><span>T</span><span>Q</span><span>Q</span><span>S</span><span>S</span>
                        </div>
                        <div class="af-mini-cal-days" id="afMiniCalDays"></div>
                    </div>

                    <div style="margin-top: 10px;">
                        <div class="mapos-field-pair">
                            <div>
                                <label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 3px;">Data Inicial *</label>
                                <input type="date" id="afEvDataInicio" style="width: 100%; height: 32px; margin-bottom: 6px; box-sizing: border-box;" required />
                            </div>
                            <div>
                                <label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 3px;">Data Final *</label>
                                <input type="date" id="afEvDataFim" style="width: 100%; height: 32px; margin-bottom: 6px; box-sizing: border-box;" required />
                            </div>
                        </div>
                        <label style="font-size: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 6px; margin-top: 4px;">
                            <input type="checkbox" id="afEvDiaInteiro" value="1" style="margin: 0;"> Dia inteiro
                        </label>
                    </div>
                </div>

                <div>
                    <div class="af-grid-fluxo-cor">
                        <div>
                            <label style="font-size: 12px; font-weight: 700;">Fluxo *</label>
                            <select id="afEvFluxoId" class="af-select-clean" style="width: 100% !important;"></select>
                        </div>
                        <div>
                            <label style="font-size: 12px; font-weight: 700;">Cor</label>
                            <input type="color" id="afEvCorCustom" value="#0284c7" style="width: 100%; height: 32px; padding: 2px; box-sizing: border-box;" />
                        </div>
                    </div>

                    <div id="afEvOsWrap" class="af-os-link-wrap" style="margin-top: 6px;">
                        <label style="font-size: 12px; font-weight: 700;" for="afEvOsBusca">
                            <i class="bx bx-wrench"></i> Vincular a uma Ordem de Serviço
                        </label>
                        <input type="hidden" id="afEvOsId" value="" />
                        <div id="afEvOsSearchBox" class="af-os-search-box">
                            <input type="text" id="afEvOsBusca" autocomplete="off" placeholder="Digite nº da O.S., cliente ou aparelho..." style="width: 100%; height: 32px; margin: 0; box-sizing: border-box;" />
                            <div id="afEvOsResultados" class="af-os-search-results" style="display: none;"></div>
                        </div>
                        <div id="afEvOsVinculadaCard" class="af-os-linked-card" style="display: none;"></div>
                    </div>

                    <div style="margin-top: 6px;">
                        <label style="font-size: 12px; font-weight: 700;">Título / Linha / Compromisso *</label>
                        <input type="text" id="afEvTitulo" placeholder="Ex.: Ônibus Linha 402 - Viação Alfa" style="width: 100%; height: 32px; box-sizing: border-box;" required />
                    </div>

                    <div class="af-grid-3 mapos-field-triple" style="margin-top: 4px;" id="afEvHorasWrap">
                        <div>
                            <label style="font-size: 12px; font-weight: 700;" id="afEvLblHoraIni">Hora Chegada / Início</label>
                            <input type="time" id="afEvHoraInicio" value="09:00" style="width: 100%; height: 32px; box-sizing: border-box;" />
                        </div>
                        <div>
                            <label style="font-size: 12px; font-weight: 700;" id="afEvLblHoraFim">Hora Saída / Término</label>
                            <input type="time" id="afEvHoraFim" value="11:00" style="width: 100%; height: 32px; box-sizing: border-box;" />
                        </div>
                        <div>
                            <label style="font-size: 12px; font-weight: 700;">Duração</label>
                            <input type="text" id="afEvDuracaoPreview" readonly value="2h 00min" style="width: 100%; height: 32px; background: #f1f5f9; font-weight: 700; box-sizing: border-box;" />
                        </div>
                    </div>

                    <div class="af-dur-chips" id="afEvDurChips">
                        <span class="af-dur-label">Duração rápida:</span>
                        <button type="button" class="af-dur-chip" data-dur="30">30m</button>
                        <button type="button" class="af-dur-chip" data-dur="60">1h</button>
                        <button type="button" class="af-dur-chip" data-dur="90">1h30</button>
                        <button type="button" class="af-dur-chip" data-dur="120">2h</button>
                    </div>

                    <div style="margin-top: 4px;">
                        <label style="font-size: 12px; font-weight: 700;">Plataforma / Veículo / Local</label>
                        <input type="text" id="afEvLocal" placeholder="Ex.: Box 04 / Placa ABC-1234" style="width: 100%; height: 32px; box-sizing: border-box;" />
                    </div>

                    <div id="afEvRecorrenciaBox" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px 10px; margin-top: 6px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                            <label style="font-size: 12px; font-weight: 700; margin: 0;"><i class="bx bx-repeat"></i> Repetição</label>
                            <select id="afEvRecTipo" class="af-select-clean" style="flex: 1 1 170px; width: auto !important; margin: 0 !important;">
                                <option value="nenhuma">Não se repete</option>
                                <option value="diaria">Todos os dias</option>
                                <option value="semanal">Semanal</option>
                                <option value="mensal_dias">Mensal</option>
                            </select>
                        </div>

                        <div id="afEvRecDiasSemanaWrap" style="display: none; margin-top: 6px;">
                            <span style="font-size: 11px; font-weight: 600; color: #475569;">Repetir nos dias da semana:</span>
                            <div class="af-weekday-chips" id="afEvWeekdayChips">
                                <button type="button" class="af-wday-chip" data-w="0">D</button>
                                <button type="button" class="af-wday-chip" data-w="1">S</button>
                                <button type="button" class="af-wday-chip" data-w="2">T</button>
                                <button type="button" class="af-wday-chip" data-w="3">Q</button>
                                <button type="button" class="af-wday-chip" data-w="4">Q</button>
                                <button type="button" class="af-wday-chip" data-w="5">S</button>
                                <button type="button" class="af-wday-chip" data-w="6">S</button>
                            </div>
                        </div>

                        <div id="afEvRecDiasMesWrap" style="display: none; margin-top: 6px;">
                            <span style="font-size: 11px; font-weight: 600; color: #475569;">Repetir nos dias do mês:</span>
                            <div class="af-monthday-grid" id="afEvMonthdayGrid"></div>
                        </div>

                        <div id="afEvRecExtraWrap" class="af-grid-rec-extra" style="display: none;">
                            <div>
                                <label style="font-size: 11px; font-weight: 600;">A cada</label>
                                <input type="number" min="1" max="90" id="afEvRecIntervalo" value="1" style="width: 100%; height: 28px; margin: 0; box-sizing: border-box;" />
                            </div>
                            <div>
                                <label style="font-size: 11px; font-weight: 600;">Repetir até</label>
                                <input type="date" id="afEvRecFim" style="width: 100%; height: 28px; margin: 0; box-sizing: border-box;" />
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 6px;">
                        <label style="font-size: 12px; font-weight: 700;">Observações</label>
                        <textarea id="afEvDescricao" rows="2" style="width: 100%; margin: 0; box-sizing: border-box;" placeholder="Detalhes operacionais, motorista, rota..."></textarea>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <div class="modal-footer">
        <div class="af-modal-footer-actions">
            <a href="#" target="_blank" rel="noopener" id="afEvGoogleLink" class="button btn btn-mini btn-info af-tb-btn" style="display: none;">
                <span class="button__icon"><i class="bx bxl-google"></i></span>
                <span class="button__text2">Google Agenda</span>
            </a>
            <?php if ($podeEditarAgenda) : ?>
                <button type="button" class="button btn btn-mini btn-danger af-tb-btn" id="afBtnExcluirEvento" style="display: none;">
                    <span class="button__icon"><i class="bx bx-trash"></i></span>
                    <span class="button__text2">Excluir Série</span>
                </button>
                <button type="button" class="button btn btn-mini btn-primary af-tb-btn" id="afBtnConcluirEvento" style="display: none;">
                    <span class="button__icon"><i class="bx bx-check-double"></i></span>
                    <span class="button__text2">Concluir</span>
                </button>
            <?php endif; ?>
            <button type="button" class="button btn btn-mini btn-warning af-tb-btn" data-dismiss="modal">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Fechar</span>
            </button>
            <?php if ($podeEditarAgenda) : ?>
                <button type="button" class="button btn btn-mini btn-success af-tb-btn" id="afBtnSalvarEvento">
                    <span class="button__icon"><i class="bx bx-check"></i></span>
                    <span class="button__text2">Salvar</span>
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Gerenciar Fluxos -->
<div id="afModalFluxos" class="modal hide fade af-modal af-modal-fluxos" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h4><i class="bx bx-git-branch"></i> Gerenciar Fluxos</h4>
    </div>
    <div class="modal-body">
        <div id="afFluxosListView">
            <div class="af-fl-list-head">
                <span class="af-fl-list-intro">Ordem dos fluxos</span>
                <span class="af-fl-count-pill" id="afFluxosCountBadge">0 fluxos</span>
            </div>
            <div id="afFluxosListAdmin" class="af-fl-list"></div>
        </div>

        <div id="afFluxosFormView" style="display: none;">
            <div class="af-fl-form-head">
                <button type="button" class="af-fl-back-btn" id="afBtnVoltarListaFluxo">
                    <i class="bx bx-arrow-back"></i> Voltar
                </button>
                <h5 class="af-fl-form-title" id="afFluxoFormHeading">Novo Fluxo</h5>
            </div>

            <div class="af-fl-form-card">
                <input type="hidden" id="afFlId" value="" />
                <div class="af-grid-2">
                    <div class="af-fl-field">
                        <label class="af-fl-label" for="afFlNome">Nome do Fluxo *</label>
                        <input type="text" id="afFlNome" class="af-fl-input" placeholder="Ex.: Entregas, Reuniões, Manutenção" />
                    </div>
                    <div class="af-fl-field">
                        <label class="af-fl-label" for="afFlTipoRotulo">Estilo dos Rótulos</label>
                        <select id="afFlTipoRotulo" class="af-select-clean">
                            <option value="permanencia">Chegada • Permanência • Saída</option>
                            <option value="padrao">Início • Em Andamento • Término</option>
                        </select>
                    </div>
                </div>

                <div class="af-fl-field" style="margin-top: 10px;">
                    <label class="af-fl-label" for="afFlDescricao">Descrição</label>
                    <input type="text" id="afFlDescricao" class="af-fl-input" placeholder="Breve descrição da finalidade deste fluxo" />
                </div>

                <div class="af-grid-2" style="margin-top: 12px;">
                    <div class="af-fl-field">
                        <label class="af-fl-label">Cor Principal</label>
                        <div class="af-color-swatches" id="afFlColorSwatches">
                            <button type="button" class="af-swatch" data-color="#436eee" style="background:#436eee;" aria-label="Azul"></button>
                            <button type="button" class="af-swatch" data-color="#f59e0b" style="background:#f59e0b;" aria-label="Âmbar"></button>
                            <button type="button" class="af-swatch" data-color="#10b981" style="background:#10b981;" aria-label="Verde"></button>
                            <button type="button" class="af-swatch" data-color="#ef4444" style="background:#ef4444;" aria-label="Vermelho"></button>
                            <button type="button" class="af-swatch" data-color="#8b5cf6" style="background:#8b5cf6;" aria-label="Violeta"></button>
                            <button type="button" class="af-swatch" data-color="#0ea5e9" style="background:#0ea5e9;" aria-label="Ciano"></button>
                            <input type="color" id="afFlCor" class="af-fl-color-input" value="#0ea5e9" title="Escolher cor personalizada" />
                        </div>
                    </div>
                    <div class="af-fl-field">
                        <label class="af-fl-label">Ícone</label>
                        <div class="af-icon-swatches" id="afFlIconSwatches">
                            <button type="button" class="af-icon-btn" data-icon="bx-bus" title="Ônibus"><i class="bx bx-bus"></i></button>
                            <button type="button" class="af-icon-btn" data-icon="bx-wrench" title="Serviço"><i class="bx bx-wrench"></i></button>
                            <button type="button" class="af-icon-btn is-active" data-icon="bx-calendar-event" title="Agenda"><i class="bx bx-calendar-event"></i></button>
                            <button type="button" class="af-icon-btn" data-icon="bx-car" title="Veículo"><i class="bx bx-car"></i></button>
                            <button type="button" class="af-icon-btn" data-icon="bx-package" title="Entrega"><i class="bx bx-package"></i></button>
                            <button type="button" class="af-icon-btn" data-icon="bx-time-five" title="Turno"><i class="bx bx-time-five"></i></button>
                        </div>
                        <input type="hidden" id="afFlIcone" value="bx-calendar-event" />
                    </div>
                </div>

                <div class="af-fl-switches">
                    <label class="af-fl-switch-row" for="afFlVisivelPadrao">
                        <span class="af-fl-switch-text">Ativo por padrão ao abrir a agenda</span>
                        <span class="af-fl-switch-control">
                            <input type="checkbox" id="afFlVisivelPadrao" checked />
                            <span class="af-fl-switch-slider"></span>
                        </span>
                    </label>
                    <label class="af-fl-switch-row" for="afFlPermiteConcluir">
                        <span class="af-fl-switch-text">Permitir concluir agendamentos</span>
                        <span class="af-fl-switch-control">
                            <input type="checkbox" id="afFlPermiteConcluir" />
                            <span class="af-fl-switch-slider"></span>
                        </span>
                    </label>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <div id="afFluxosFooterList" class="af-fl-footer-bar">
            <button type="button" class="af-ui-btn af-ui-btn-primary" id="afBtnAbrirNovoFluxo">
                <i class="bx bx-plus"></i> Novo Fluxo
            </button>
            <button type="button" class="af-ui-btn af-ui-btn-ghost" data-dismiss="modal">
                <i class="bx bx-x"></i> Fechar
            </button>
        </div>
        <div id="afFluxosFooterForm" class="af-fl-footer-bar" style="display: none;">
            <button type="button" class="af-ui-btn af-ui-btn-ghost" id="afBtnCancelarFormFluxo">
                <i class="bx bx-arrow-back"></i> Cancelar
            </button>
            <button type="button" class="af-ui-btn af-ui-btn-success" id="afBtnSalvarFluxo">
                <i class="bx bx-check"></i> Salvar Fluxo
            </button>
        </div>
    </div>
</div>

<!-- Modal Integração Google Agenda Zero-API -->
<div id="afModalGoogle" class="modal hide fade af-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h4><i class="bx bxl-google"></i> Integração Google Agenda</h4>
    </div>
    <div class="modal-body">
        <div class="af-info-banner">
            <strong>Com sua própria conta Google:</strong> conecte qualquer fluxo ao Google Agenda via assinatura iCal <code>.ics</code> ou arquivo exportado, sem criar chaves de API.
        </div>

        <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; margin-bottom: 12px; background: #ffffff;">
            <h5 style="margin: 0 0 6px 0; font-size: 13.5px;"><i class="bx bx-export"></i> 1. Assinar ou Baixar no seu Google Agenda</h5>
            <label style="font-size: 12px; font-weight: 700;">Selecione qual feed deseja conectar:</label>
            <select id="afGoogleFeedSelect" class="af-select-clean" style="width: 100% !important;"></select>
            <input type="text" id="afGoogleFeedUrl" readonly value="<?= htmlspecialchars($feedGeralUrl, ENT_QUOTES, 'UTF-8'); ?>" style="width: 100%; height: 32px; font-size: 11.5px; background: #f8fafc; margin-top: 6px; box-sizing: border-box;" />
            <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px;">
                <a href="#" target="_blank" rel="noopener" id="afBtnAssinarGoogle" class="button btn btn-mini btn-info af-tb-btn">
                    <span class="button__icon"><i class="bx bxl-google"></i></span>
                    <span class="button__text2">Assinar no Google</span>
                </a>
                <button type="button" class="button btn btn-mini btn-inverse af-tb-btn" id="afBtnCopiarFeedIcs">
                    <span class="button__icon"><i class="bx bx-copy"></i></span>
                    <span class="button__text2">Copiar Link .ics</span>
                </button>
                <a href="#" target="_blank" id="afBtnBaixarFeedIcs" class="button btn btn-mini btn-warning af-tb-btn">
                    <span class="button__icon"><i class="bx bx-download"></i></span>
                    <span class="button__text2">Baixar .ics</span>
                </a>
            </div>
        </div>

        <?php if ($podeEditarAgenda) : ?>
            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; background: #f8fafc;">
                <h5 style="margin: 0 0 6px 0; font-size: 13.5px;"><i class="bx bx-import"></i> 2. Importar eventos da sua conta Google para um Fluxo</h5>
                <p style="font-size: 12px; color: #475569; margin-bottom: 8px;">
                    No Google Agenda: <strong>Configurações → Integrar agenda → Endereço secreto iCal</strong> ou exporte <code>.ics</code>:
                </p>
                <label style="font-size: 12px; font-weight: 700;">Fluxo de destino *</label>
                <select id="afGoogleImportFluxo" class="af-select-clean" style="width: 100% !important;"></select>

                <label style="font-size: 12px; font-weight: 700; margin-top: 6px;">Link iCal</label>
                <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                    <input type="url" id="afGoogleImportUrl" placeholder="https://calendar.google.com/calendar/ical/.../basic.ics" style="flex: 1 1 200px; min-width: 0; height: 32px; margin: 0; box-sizing: border-box;" />
                    <button type="button" class="button btn btn-mini btn-primary af-tb-btn" id="afBtnSyncIcsUrl">
                        <span class="button__icon"><i class="bx bx-refresh"></i></span>
                        <span class="button__text2">Sincronizar</span>
                    </button>
                </div>

                <div style="margin-top: 8px; padding-top: 8px; border-top: 1px dashed #cbd5e1;">
                    <label style="font-size: 12px; font-weight: 700;">Ou enviar arquivo <code>.ics</code></label>
                    <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                        <input type="file" id="afGoogleImportFile" accept=".ics,text/calendar" style="max-width: 100%;" />
                        <button type="button" class="button btn btn-mini btn-success af-tb-btn" id="afBtnImportIcsFile">
                            <span class="button__icon"><i class="bx bx-upload"></i></span>
                            <span class="button__text2">Importar .ics</span>
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <div class="modal-footer">
        <div class="af-modal-footer-actions af-footer-single">
            <button type="button" class="button btn btn-mini btn-warning af-tb-btn" data-dismiss="modal">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Fechar</span>
            </button>
        </div>
    </div>
</div>

<!-- Modal Visualizar Detalhes do Agendamento (Somente Leitura + Botão Editar) -->
<div id="afModalDetalheEvento" class="modal hide fade af-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h4><i class="bx bx-calendar-event"></i> Detalhes do Agendamento</h4>
    </div>
    <div class="modal-body">
        <div class="af-det-badges" id="afDetEvBadges"></div>
        <h5 class="af-det-title" id="afDetEvTitulo"></h5>
        <div class="af-det-schedule-box" id="afDetEvHorarioBox"></div>
        <div class="af-det-row" id="afDetEvLocalRow" style="display: none;"></div>
        <div class="af-det-row" id="afDetEvRecRow" style="display: none;"></div>
        <div class="af-det-os-wrap" id="afDetEvOsRow" style="display: none;"></div>
        <div class="af-det-desc-box" id="afDetEvDescRow" style="display: none;"></div>
    </div>
    <div class="modal-footer">
        <div class="af-modal-footer-actions">
            <a href="#" target="_blank" rel="noopener" id="afDetEvGoogleUrl" class="button btn btn-mini btn-info af-tb-btn" style="display: none;">
                <span class="button__icon"><i class="bx bxl-google"></i></span>
                <span class="button__text2">Google Agenda</span>
            </a>
            <?php if ($podeEditarAgenda) : ?>
                <button type="button" class="button btn btn-mini btn-success af-tb-btn" id="afDetEvBtnConcluir" style="display: none;">
                    <span class="button__icon"><i class="bx bx-check-double"></i></span>
                    <span class="button__text2">Concluir</span>
                </button>
                <button type="button" class="button btn btn-mini btn-primary af-tb-btn" id="afDetEvBtnEditar">
                    <span class="button__icon"><i class="bx bx-edit"></i></span>
                    <span class="button__text2">Editar</span>
                </button>
                <button type="button" class="button btn btn-mini btn-danger af-tb-btn" id="afDetEvBtnExcluir">
                    <span class="button__icon"><i class="bx bx-trash"></i></span>
                    <span class="button__text2">Excluir</span>
                </button>
            <?php endif; ?>
            <button type="button" class="button btn btn-mini btn-warning af-tb-btn" data-dismiss="modal">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Fechar</span>
            </button>
        </div>
    </div>
</div>

<!-- Modal Detalhe da OS no Fluxo -->
<div id="afModalDetalheOs" class="modal hide fade af-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h4><i class="bx bx-wrench"></i> Ordem de Serviço #<span id="afOsModalId"></span></h4>
    </div>
    <div class="modal-body">
        <div id="afOsModalCliente" style="font-size: 14px; margin-bottom: 4px;"></div>
        <div id="afOsModalTecnico" style="margin-bottom: 4px;"></div>
        <div id="afOsModalStatus" style="margin-bottom: 4px;"></div>
        <div id="afOsModalAgendamento" style="margin-bottom: 6px; padding: 8px; border-radius: 6px; background: #eff6ff; border: 1px solid #bfdbfe;"></div>
        <div id="afOsModalDataInicial"></div>
        <div id="afOsModalDataFinal"></div>
        <div id="afOsModalGarantia"></div>
        <div id="afOsModalDescription" style="margin-top: 6px;"></div>
        <div id="afOsModalDefeito"></div>
        <div id="afOsModalObservacoes"></div>
        <div id="afOsModalTotal" style="margin-top: 6px;"></div>
        <div id="afOsModalDesconto"></div>
        <div id="afOsModalValorFaturado"></div>
    </div>
    <div class="modal-footer">
        <div class="af-modal-footer-actions">
            <a href="#" target="_blank" rel="noopener" id="afOsModalGoogleUrl" class="button btn btn-mini btn-info af-tb-btn">
                <span class="button__icon"><i class="bx bxl-google"></i></span>
                <span class="button__text2">Google Agenda</span>
            </a>
            <?php if ($podeEditarAgenda) : ?>
                <button type="button" class="button btn btn-mini btn-success af-tb-btn" id="afOsModalConcluir" style="display: none;">
                    <span class="button__icon"><i class="bx bx-check-double"></i></span>
                    <span class="button__text2">Concluir</span>
                </button>
            <?php endif; ?>
            <?php if ($podeVerOs) : ?>
                <a id="afOsModalVer" href="#" class="button btn btn-mini btn-inverse af-tb-btn">
                    <span class="button__icon"><i class="bx bx-show"></i></span>
                    <span class="button__text2">Visualizar</span>
                </a>
            <?php endif; ?>
            <?php if ($podeEditarOs) : ?>
                <a id="afOsModalEditar" href="#" class="button btn btn-mini btn-primary af-tb-btn">
                    <span class="button__icon"><i class="bx bx-edit"></i></span>
                    <span class="button__text2">Editar / Agendar</span>
                </a>
            <?php endif; ?>
            <?php if ($podeExcluirOs) : ?>
                <button type="button" id="afOsModalExcluir" class="button btn btn-mini btn-danger af-tb-btn" style="display: none;">
                    <span class="button__icon"><i class="bx bx-trash"></i></span>
                    <span class="button__text2">Excluir</span>
                </button>
            <?php endif; ?>
            <button type="button" class="button btn btn-mini btn-warning af-tb-btn" data-dismiss="modal">
                <span class="button__icon"><i class="bx bx-x"></i></span>
                <span class="button__text2">Fechar</span>
            </button>
        </div>
    </div>
</div>

<script>
window.MAPOS_AGENDA_CONFIG = {
    context: <?= json_encode($afContext); ?>,
    userId: <?= (int) $userIdAtual; ?>,
    sessionUid: <?= json_encode($afSessionUid); ?>,
    userPrefs: <?= json_encode($agenda_user_prefs ?? null); ?>,
    urls: {
        eventos: <?= json_encode(site_url('agenda/eventos')); ?>,
        salvarFluxo: <?= json_encode(site_url('agenda/salvar_fluxo')); ?>,
        excluirFluxo: <?= json_encode(site_url('agenda/excluir_fluxo')); ?>,
        salvarPreferencias: <?= json_encode(site_url('agenda/salvar_preferencias')); ?>,
        salvarEvento: <?= json_encode(site_url('agenda/salvar_evento')); ?>,
        excluirEvento: <?= json_encode(site_url('agenda/excluir_evento')); ?>,
        buscarOs: <?= json_encode(site_url('agenda/buscar_os')); ?>,
        verificarConflito: <?= json_encode(site_url('agenda/verificar_conflito')); ?>,
        previaConcluir: <?= json_encode(site_url('agenda/previa_concluir')); ?>,
        concluirItem: <?= json_encode(site_url('agenda/concluir_item')); ?>,
        sincronizarIcs: <?= json_encode(site_url('agenda/sincronizar_ics')); ?>,
        icsFeedBase: <?= json_encode(site_url('agenda_ics/feed/' . $masterToken)); ?>,
        icsFluxoBase: <?= json_encode(site_url('agenda_ics/fluxo/')); ?>,
        osVisualizar: <?= json_encode(site_url('os/visualizar/')); ?>,
        osEditar: <?= json_encode(site_url('os/editar/')); ?>,
        osAdicionar: <?= json_encode(site_url('os/adicionar')); ?>,
        agendaModulo: <?= json_encode(site_url('agenda')); ?>
    },
    permissoes: {
        editarAgenda: <?= $podeEditarAgenda ? 'true' : 'false'; ?>,
        verOs: <?= $podeVerOs ? 'true' : 'false'; ?>,
        editarOs: <?= $podeEditarOs ? 'true' : 'false'; ?>,
        excluirOs: <?= ($podeExcluirOs && $afContext === 'painel') ? 'true' : 'false'; ?>
    },
    hoje: <?= json_encode(date('Y-m-d')); ?>,
    fluxos: <?= json_encode($fluxosLista); ?>
};
</script>
<script src="<?= base_url('assets/js/agenda-fluxos.js?v=' . (@filemtime(FCPATH . 'assets/js/agenda-fluxos.js') ?: '1')); ?>"></script>
