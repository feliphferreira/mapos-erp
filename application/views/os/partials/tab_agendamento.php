<?php
$osRow = isset($result) ? $result : null;
$isEdicao = $osRow && ! empty($osRow->idOs);
$osIdAtual = $isEdicao ? (int) $osRow->idOs : 0;

$prefill = $agendar_prefill ?? ['ativo' => false, 'data' => date('Y-m-d'), 'hora_inicio' => '09:00', 'hora_fim' => '10:00'];

$agAtivo = false;
$agDataIniYmd = $prefill['data'];
$agHoraIni = $prefill['hora_inicio'];
$agDataFimYmd = $prefill['data'];
$agHoraFim = $prefill['hora_fim'];
$agObs = '';

if ($osRow && ! empty($osRow->agendamento_inicio) && ! empty($osRow->agendamento_fim)) {
    $agAtivo = true;
    $tsI = strtotime($osRow->agendamento_inicio);
    $tsF = strtotime($osRow->agendamento_fim);
    $agDataIniYmd = date('Y-m-d', $tsI);
    $agHoraIni = date('H:i', $tsI);
    $agDataFimYmd = date('Y-m-d', $tsF);
    $agHoraFim = date('H:i', $tsF);
    $agObs = (string) ($osRow->agendamento_obs ?? '');
} elseif (! empty($prefill['ativo'])) {
    $agAtivo = true;
}

$agGoogleUrl = $agendamento_google_url ?? '';
?>

<link rel="stylesheet" href="<?= base_url('assets/css/mapos-time-picker.css?v=' . (@filemtime(FCPATH . 'assets/css/mapos-time-picker.css') ?: '1')); ?>" />
<style>
    .os-ag-wrap {
        padding: 12px;
        margin-left: 0 !important;
        box-sizing: border-box;
        width: 100%;
        max-width: 100%;
        float: none !important;
    }
    .os-ag-wrap * {
        box-sizing: border-box;
    }
    .os-ag-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        padding: 14px 16px;
        margin-bottom: 12px;
        min-width: 0;
        color: #0f172a;
    }
    .os-ag-card-soft {
        background: #f8fafc;
    }
    html.mapos-theme-dark .os-ag-card {
        background: #1e2230;
        border-color: #334155;
        color: #f1f5f9;
    }
    html.mapos-theme-dark .os-ag-card-soft {
        background: #161b26;
    }
    html.mapos-theme-dark .os-ag-previa-item {
        background: #0f172a;
        border-color: #334155;
        color: #f1f5f9;
    }
    html.mapos-theme-dark .os-ag-previa-title {
        color: #f8fafc !important;
    }
    html.mapos-theme-dark .os-ag-conflito-alert {
        background: #450a0a;
        border-color: #991b1b;
        color: #fecaca;
    }
    html.mapos-theme-dark .os-ag-muted {
        color: #94a3b8 !important;
    }
    .os-ag-muted {
        color: #64748b;
    }
    .os-ag-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.18fr) minmax(0, 0.82fr);
        gap: 14px;
    }
    .os-ag-previa-title {
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .os-ag-btn.button.btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        width: auto !important;
        min-width: 0 !important;
        max-width: none !important;
        height: 32px !important;
        margin: 0 !important;
        padding: 0 !important;
        white-space: nowrap !important;
        flex-shrink: 0;
        text-decoration: none !important;
    }
    .os-ag-btn.button.btn .button__icon {
        height: 100% !important;
        padding: 0 8px !important;
        justify-content: center !important;
        font-size: 15px !important;
    }
    .os-ag-btn.button.btn .button__text2 {
        height: 100% !important;
        padding: 0 10px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        white-space: nowrap !important;
        justify-content: center !important;
    }
    .os-ag-btn.os-ag-icon-only.button.btn {
        min-width: 30px !important;
        height: 28px !important;
    }
    .os-ag-btn.os-ag-icon-only.button.btn .button__icon {
        width: 100% !important;
        padding: 0 8px !important;
        background: transparent !important;
    }
    .os-ag-btn-row {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
        margin-top: 12px;
        padding-top: 10px;
        border-top: 1px dashed #e2e8f0;
    }
    .os-ag-previa-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 7px 9px;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #0284c7;
        border-radius: 7px;
        background: #ffffff;
        margin-bottom: 6px;
        font-size: 12px;
    }
    .os-ag-conflito-alert {
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-left: 4px solid #ef4444;
        color: #991b1b;
        border-radius: 8px;
        padding: 9px 12px;
        margin-top: 10px;
        font-size: 12.5px;
    }
    @media (max-width: 979px) {
        .os-ag-grid {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 639px) {
        .os-ag-wrap {
            padding: 8px;
        }
        .os-ag-card {
            padding: 10px;
        }
        .os-ag-field-grid {
            grid-template-columns: 1fr;
            gap: 6px;
        }
        .os-ag-btn-row .os-ag-btn.button.btn {
            width: 100% !important;
            height: 34px !important;
        }
        .os-ag-previa-item {
            flex-direction: column;
            align-items: flex-start;
        }
        .os-ag-previa-item .os-ag-snap-btn {
            width: 100% !important;
        }
    }
</style>

<div class="span12 os-ag-wrap">
    <div class="os-ag-card os-ag-card-soft">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
            <label style="display:inline-flex;align-items:center;gap:8px;margin:0;cursor:pointer;font-size:13.5px;font-weight:700;">
                <input type="checkbox" id="osAgAtivoCheck" <?= $agAtivo ? 'checked' : ''; ?> style="margin:0;width:17px;height:17px;">
                <span><i class="bx bx-calendar-check" style="color:#0284c7;"></i> Ativar agendamento com horário para esta O.S.</span>
            </label>
            <span class="label label-info">Exibido no Fluxo de O.S.</span>
        </div>
        <div class="os-ag-muted" style="font-size:12px;margin-top:4px;">
            As datas iniciais e finais da aba Detalhes continuam preservadas normalmente.
        </div>
    </div>

    <div id="osAgCamposWrap" style="<?= $agAtivo ? '' : 'display:none;'; ?>">
        <div class="os-ag-grid">
            <div class="os-ag-card">
                <h5 style="margin:0 0 10px 0;font-size:14px;"><i class="bx bx-time-five"></i> Janela de Atendimento</h5>

                <div id="osAgTimePickerMount"></div>
                <div class="mtp-hidden-inputs" aria-hidden="true">
                    <input type="date" id="osAgDataIni" value="<?= htmlspecialchars($agDataIniYmd, ENT_QUOTES, 'UTF-8'); ?>" />
                    <input type="time" id="osAgHoraIni" value="<?= htmlspecialchars($agHoraIni, ENT_QUOTES, 'UTF-8'); ?>" />
                    <input type="date" id="osAgDataFim" value="<?= htmlspecialchars($agDataFimYmd, ENT_QUOTES, 'UTF-8'); ?>" />
                    <input type="time" id="osAgHoraFim" value="<?= htmlspecialchars($agHoraFim, ENT_QUOTES, 'UTF-8'); ?>" />
                </div>

                <div style="margin-top:10px;">
                    <label for="osAgObs" style="font-size:12px;font-weight:700;">Local ou Observação</label>
                    <input type="text" id="osAgObs" value="<?= htmlspecialchars($agObs, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ex.: Bancada 2, Box 04 ou atendimento externo" style="width:100%;height:34px;" />
                </div>

                <div id="osAgConflitoContainer"></div>

                <div class="os-ag-btn-row">
                    <?php if ($isEdicao) : ?>
                        <button type="button" class="button btn btn-mini btn-primary os-ag-btn" id="osBtnSalvarAgendamentoAjax">
                            <span class="button__icon"><i class="bx bx-save"></i></span>
                            <span class="button__text2">Salvar Agendamento Agora</span>
                        </button>
                    <?php else : ?>
                        <button type="button" class="button btn btn-mini btn-success os-ag-btn" id="osBtnVoltarDetalhesSalvar">
                            <span class="button__icon"><i class="bx bx-check"></i></span>
                            <span class="button__text2">Aplicar e Voltar p/ OS</span>
                        </button>
                        <span style="font-size:12px;color:#475569;">Será salvo ao clicar em <strong>Continuar</strong> na aba Detalhes da OS.</span>
                    <?php endif; ?>

                    <a href="<?= $agGoogleUrl ? htmlspecialchars($agGoogleUrl, ENT_QUOTES, 'UTF-8') : '#'; ?>"
                       target="_blank"
                       rel="noopener"
                       id="osAgGoogleLinkBtn"
                       class="button btn btn-mini btn-info os-ag-btn"
                       style="<?= $agGoogleUrl ? '' : 'display:none;'; ?>">
                        <span class="button__icon"><i class="bx bxl-google"></i></span>
                        <span class="button__text2">Google Agenda</span>
                    </a>
                </div>
            </div>

            <div class="os-ag-card os-ag-card-soft">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:8px;">
                    <h5 style="margin:0;font-size:14px;"><i class="bx bx-git-branch"></i> Prévia dos Fluxos no Dia</h5>
                    <button type="button" class="button btn btn-mini btn-inverse os-ag-btn os-ag-icon-only" id="osAgAtualizarPreviaBtn" title="Atualizar prévia">
                        <span class="button__icon"><i class="bx bx-refresh"></i></span>
                    </button>
                </div>
                <div class="os-ag-muted" style="font-size:11.5px;margin-bottom:8px;">
                    Veja os horários ocupados no dia ou clique em <strong>Usar horário</strong> para encaixar este serviço:
                </div>
                <div id="osAgPreviaLista" style="max-height: 290px; overflow-y: auto;">
                    <span class="muted" style="font-size:12px;">Carregando fluxos do dia...</span>
                </div>
            </div>
        </div>
    </div>

    <?php if ($isEdicao) : ?>
        <div id="osAgRemoverSemAtivoWrap" style="<?= $agAtivo ? 'display:none;' : ''; ?>margin-top:8px;">
            <button type="button" class="button btn btn-mini btn-warning os-ag-btn" id="osBtnRemoverAgendamentoAjax">
                <span class="button__icon"><i class="bx bx-calendar-x"></i></span>
                <span class="button__text2">Confirmar Remoção de Horário</span>
            </button>
        </div>
    <?php endif; ?>
</div>

<?php if (! $isEdicao) : ?>
<script>if (typeof window.Swal === 'undefined') { document.write('<script src="<?= base_url('assets/js/sweetalert2.all.min.js'); ?>"><\/script>'); }</script>
<?php endif; ?>
<script src="<?= base_url('assets/js/mapos-time-picker.js?v=' . (@filemtime(FCPATH . 'assets/js/mapos-time-picker.js') ?: '1')); ?>"></script>
<script>
$(document).ready(function () {
    var osIdAtual = <?= (int) $osIdAtual; ?>;
    var urlPrevia = <?= json_encode(site_url('agenda/previa_dia_os')); ?>;
    var urlSalvarAjax = <?= json_encode(site_url('os/salvarAgendamento')); ?>;
    var ultimoConflitoRes = { conflitos: [], sugestao: null };
    var osPreviaDebounce = null;
    var osTimePicker = null;
    if (window.MaposTimePicker && document.getElementById('osAgTimePickerMount')) {
        osTimePicker = window.MaposTimePicker.mount({
            container: '#osAgTimePickerMount',
            startDate: '#osAgDataIni',
            startTime: '#osAgHoraIni',
            endDate: '#osAgDataFim',
            endTime: '#osAgHoraFim',
            chips: [15, 30, 60, 90, 120],
            onChange: function () {
                syncHiddenAgendamentoInputs();
                clearTimeout(osPreviaDebounce);
                osPreviaDebounce = setTimeout(carregarPreviaEConflito, 180);
            }
        });
    }

    function syncHiddenAgendamentoInputs() {
        var isChecked = $('#osAgAtivoCheck').is(':checked');
        var ativo = isChecked ? '1' : '0';
        $('#osHidAgendamentoAtivo').val(ativo);
        $('#osTabAgDot').toggle(isChecked);
        $('#osHidAgendamentoDataIni').val($('#osAgDataIni').val() || '');
        $('#osHidAgendamentoHoraIni').val($('#osAgHoraIni').val() || '');
        $('#osHidAgendamentoDataFim').val($('#osAgDataFim').val() || '');
        $('#osHidAgendamentoHoraFim').val($('#osAgHoraFim').val() || '');
        $('#osHidAgendamentoObs').val($('#osAgObs').val() || '');
    }

    function escapeAgHtml(s) {
        return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function carregarPreviaEConflito() {
        syncHiddenAgendamentoInputs();
        if (!$('#osAgAtivoCheck').is(':checked')) {
            return;
        }
        var dataIni = $('#osAgDataIni').val();
        var dataFim = $('#osAgDataFim').val() || dataIni;
        var horaIni = $('#osAgHoraIni').val() || '09:00';
        var horaFim = $('#osAgHoraFim').val() || '10:00';
        var tecnicoId = $('#usuarios_id').val() || '0';

        if (!dataIni) return;

        var qs = new URLSearchParams({
            data: dataIni,
            inicio: dataIni + ' ' + horaIni + ':00',
            fim: dataFim + ' ' + horaFim + ':00',
            tecnico_id: tecnicoId,
            os_id: osIdAtual
        });

        fetch(urlPrevia + '?' + qs.toString(), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                var conflitos = (res && Array.isArray(res.conflitos)) ? res.conflitos : [];
                var sugestao = (res && res.sugestao) ? res.sugestao : null;
                ultimoConflitoRes = { conflitos: conflitos, sugestao: sugestao };

                if (conflitos.length > 0) {
                    var cHtml = '<div class="os-ag-conflito-alert"><strong><i class="bx bx-error"></i> Atenção — Sobreposição de horário detectada:</strong><ul style="margin:4px 0 6px 18px;">';
                    conflitos.forEach(function (c) {
                        var desc = c.idOs
                            ? ('OS #' + c.idOs + ' (' + escapeAgHtml(c.cliente || 'Cliente') + ' • ' + escapeAgHtml(c.status || '') + ')')
                            : (escapeAgHtml(c.titulo || '') + (c.fluxo_nome ? ' (' + escapeAgHtml(c.fluxo_nome) + ')' : ''));
                        cHtml += '<li>' + desc + ': <strong>' + escapeAgHtml(c.inicio) + ' até ' + escapeAgHtml(c.fim) + '</strong></li>';
                    });
                    cHtml += '</ul>';
                    if (sugestao && sugestao.hora_inicio && sugestao.hora_fim) {
                        cHtml += '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:6px;">'
                            + '<span style="color:#166534;font-weight:700;"><i class="bx bx-time-five"></i> Próximo livre: ' + escapeAgHtml(sugestao.label) + '</span>'
                            + '<button type="button" class="button btn btn-mini btn-success os-ag-btn" id="osAgAplicarSugestaoBtn">'
                            + '<span class="button__icon"><i class="bx bx-check"></i></span>'
                            + '<span class="button__text2">Usar ' + escapeAgHtml(sugestao.hora_inicio + ' – ' + sugestao.hora_fim) + '</span>'
                            + '</button></div>';
                    }
                    cHtml += '</div>';
                    $('#osAgConflitoContainer').html(cHtml);
                } else {
                    $('#osAgConflitoContainer').empty();
                }

                var itens = (res && Array.isArray(res.itens_dia)) ? res.itens_dia : [];
                if (itens.length === 0) {
                    $('#osAgPreviaLista').html('<div class="alert" style="margin:0;font-size:12px;">Nenhum fluxo ou OS com horário marcado nesta data.</div>');
                    return;
                }

                var listHtml = '';
                itens.forEach(function (it) {
                    var badgeTipo = it.tipo_rotulo === 'permanencia'
                        ? ('Chegada ' + it.hora_inicio + ' • Saída ' + it.hora_fim)
                        : (it.hora_inicio + ' – ' + it.hora_fim);
                    listHtml += '<div class="os-ag-previa-item" style="border-left-color:' + escapeAgHtml(it.fluxo_cor || '#0284c7') + ';">'
                        + '<div style="min-width:0;">'
                        + '  <div class="os-ag-previa-title">' + escapeAgHtml(it.titulo) + '</div>'
                        + '  <div class="os-ag-muted" style="font-size:11px;">' + escapeAgHtml(it.fluxo_nome) + ' • <strong>' + escapeAgHtml(badgeTipo) + '</strong></div>'
                        + '</div>'
                        + '<button type="button" class="button btn btn-mini btn-info os-ag-btn os-ag-snap-btn" '
                        + 'data-dini="' + escapeAgHtml(it.data_inicio) + '" '
                        + 'data-dfim="' + escapeAgHtml(it.data_fim) + '" '
                        + 'data-hini="' + escapeAgHtml(it.hora_inicio) + '" '
                        + 'data-hfim="' + escapeAgHtml(it.hora_fim) + '" '
                        + 'title="Copiar início e saída/término para esta O.S.">'
                        + '<span class="button__icon"><i class="bx bx-time"></i></span>'
                        + '<span class="button__text2">Usar horário</span>'
                        + '</button>'
                        + '</div>';
                });
                $('#osAgPreviaLista').html(listHtml);
            })
            .catch(function () {});
    }

    $('#osAgAtivoCheck').on('change', function () {
        var ativo = $(this).is(':checked');
        $('#osAgCamposWrap').toggle(ativo);
        $('#osAgRemoverSemAtivoWrap').toggle(!ativo);
        syncHiddenAgendamentoInputs();
        if (ativo) {
            carregarPreviaEConflito();
        }
    });

    $('#osAgDataIni').on('change', function () {
        var v = $(this).val();
        if (v && ($('#osAgDataFim').val() < v || !$('#osAgDataFim').val())) {
            $('#osAgDataFim').val(v);
        }
        carregarPreviaEConflito();
    });

    $('#osAgHoraIni, #osAgDataFim, #osAgHoraFim, #osAgObs').on('change input', function () {
        carregarPreviaEConflito();
    });

    $('#osAgAtualizarPreviaBtn').on('click', carregarPreviaEConflito);

    $(document).on('click', '.os-ag-snap-btn', function () {
        $('#osAgDataIni').val($(this).attr('data-dini'));
        $('#osAgDataFim').val($(this).attr('data-dfim'));
        $('#osAgHoraIni').val($(this).attr('data-hini'));
        $('#osAgHoraFim').val($(this).attr('data-hfim'));
        if (osTimePicker) osTimePicker.syncFromInputs();
        carregarPreviaEConflito();
        if (window.showMaposToast) {
            window.showMaposToast('Janela de horário aplicada à O.S.!', 'success', 1800);
        }
    });

    $(document).on('click', '#osAgAplicarSugestaoBtn', function () {
        if (!ultimoConflitoRes || !ultimoConflitoRes.sugestao) return;
        var s = ultimoConflitoRes.sugestao;
        $('#osAgDataIni').val(s.data_inicio);
        $('#osAgHoraIni').val(s.hora_inicio);
        $('#osAgDataFim').val(s.data_fim);
        $('#osAgHoraFim').val(s.hora_fim);
        if (osTimePicker) osTimePicker.syncFromInputs();
        carregarPreviaEConflito();
        if (window.showMaposToast) {
            window.showMaposToast('Próximo horário livre aplicado: ' + s.label, 'success', 2200);
        }
    });

    function confirmarConflitoOsAntesDeContinuar(onConfirm) {
        if (!$('#osAgAtivoCheck').is(':checked') || !ultimoConflitoRes || !ultimoConflitoRes.conflitos.length || typeof window.Swal === 'undefined') {
            onConfirm();
            return;
        }
        var sug = ultimoConflitoRes.sugestao;
        var lista = '<div style="text-align:left;font-size:13px;"><p>Você já possui compromisso(s) neste horário:</p><ul>';
        ultimoConflitoRes.conflitos.forEach(function (c) {
            var label = c.idOs ? ('OS #' + c.idOs + ' (' + escapeAgHtml(c.cliente || 'Cliente') + ')') : escapeAgHtml(c.titulo || '');
            lista += '<li><strong>' + label + '</strong>: ' + escapeAgHtml(c.inicio) + ' – ' + escapeAgHtml(c.fim) + '</li>';
        });
        lista += '</ul>';
        if (sug) {
            lista += '<div style="margin-top:8px;padding:8px;border-radius:6px;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;"><strong>Próximo horário livre sugerido:</strong> ' + escapeAgHtml(sug.label) + '</div>';
        }
        lista += '</div>';

        Swal.fire({
            title: 'Horário ocupado!',
            html: lista,
            icon: 'warning',
            showCancelButton: true,
            showDenyButton: !!sug,
            confirmButtonText: sug ? ('Usar ' + sug.hora_inicio + ' – ' + sug.hora_fim) : 'Continuar mesmo assim',
            confirmButtonColor: sug ? '#16a34a' : '#d97706',
            denyButtonText: 'Salvar mesmo assim',
            denyButtonColor: '#d97706',
            cancelButtonText: 'Cancelar'
        }).then(function (r) {
            if (r.isConfirmed && sug) {
                $('#osAgDataIni').val(sug.data_inicio);
                $('#osAgHoraIni').val(sug.hora_inicio);
                $('#osAgDataFim').val(sug.data_fim);
                $('#osAgHoraFim').val(sug.hora_fim);
                if (osTimePicker) osTimePicker.syncFromInputs();
                syncHiddenAgendamentoInputs();
                onConfirm();
            } else if ((r.isConfirmed && !sug) || r.isDenied) {
                onConfirm();
            }
        });
    }

    $('#osBtnVoltarDetalhesSalvar').on('click', function () {
        confirmarConflitoOsAntesDeContinuar(function () {
            syncHiddenAgendamentoInputs();
            $('a[href="#tab1"]').tab('show');
        });
    });

    function salvarAgendamentoAjax(forcarRemover) {
        if (forcarRemover) {
            $('#osAgAtivoCheck').prop('checked', false).trigger('change');
        }
        syncHiddenAgendamentoInputs();
        $.ajax({
            type: 'POST',
            url: urlSalvarAjax,
            data: {
                idOs: osIdAtual,
                agendamento_ativo: $('#osHidAgendamentoAtivo').val(),
                agendamento_data_inicio: $('#osHidAgendamentoDataIni').val(),
                agendamento_hora_inicio: $('#osHidAgendamentoHoraIni').val(),
                agendamento_data_fim: $('#osHidAgendamentoDataFim').val(),
                agendamento_hora_fim: $('#osHidAgendamentoHoraFim').val(),
                agendamento_obs: $('#osHidAgendamentoObs').val()
            },
            dataType: 'json',
            success: function (res) {
                if (res && res.success) {
                    if (res.google_url) {
                        $('#osAgGoogleLinkBtn').attr('href', res.google_url).show();
                    } else {
                        $('#osAgGoogleLinkBtn').hide();
                    }
                    if (window.showMaposToast) {
                        window.showMaposToast(res.message || 'Agendamento salvo!', 'success', 2500);
                    }
                    carregarPreviaEConflito();
                } else {
                    alert((res && res.message) || 'Erro ao salvar agendamento.');
                }
            },
            error: function () {
                alert('Falha de comunicação ao salvar agendamento.');
            }
        });
    }

    $('#osBtnSalvarAgendamentoAjax').on('click', function () {
        confirmarConflitoOsAntesDeContinuar(function () {
            salvarAgendamentoAjax(false);
        });
    });
    $('#osBtnRemoverAgendamentoAjax').on('click', function () { salvarAgendamentoAjax(true); });

    $('#formOs').on('submit', syncHiddenAgendamentoInputs);
    $('a[href="#tabAgendamento"]').on('shown shown.bs.tab', carregarPreviaEConflito);

    syncHiddenAgendamentoInputs();
    if ($('#osAgAtivoCheck').is(':checked')) {
        carregarPreviaEConflito();
    }
});
</script>
