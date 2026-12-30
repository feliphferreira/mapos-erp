<div class="row-fluid mapos-footer-row">
    <div id="footer" class="span12">
        <a class="pecolor" href="https://github.com/RamonSilva20/mapos" target="_blank">
            <?= date('Y') ?> &copy; Ramon Silva - Map-OS - Versão: <?= $this->config->item('app_version') ?>
        </a>
    </div>
</div>
<!--end-Footer-part-->
<?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vOs') && ! in_array(strtolower((string) $this->uri->segment(1)), ['pos_servico', 'pdv'], true)) { ?>
<style>
    /* Popup Persistente e Discreto de Pós-Serviço (7 dias) */
    #mapos-pos-popup-wrap {
        position: fixed;
        bottom: 16px;
        right: 18px;
        z-index: 99990;
        font-family: 'Roboto', 'Open Sans', sans-serif;
        max-width: calc(100vw - 28px);
        transition: all 0.25s ease;
    }
    .pos-popup-card {
        width: 355px;
        max-width: 100%;
        background: rgba(20, 24, 38, 0.97);
        color: #f1f5f9;
        border-radius: 12px;
        border: 1px solid rgba(72, 192, 192, 0.45);
        border-left: 4px solid #48C0C0;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.42);
        overflow: hidden;
        backdrop-filter: blur(10px);
        animation: posSlideUp 0.3s ease;
    }
    @keyframes posSlideUp {
        from { opacity: 0; transform: translateY(18px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .pos-popup-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 9px 12px;
        background: rgba(255, 255, 255, 0.04);
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }
    .pos-popup-title {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 12px;
        font-weight: 700;
        color: #48C0C0;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        cursor: pointer;
    }
    .pos-popup-badge {
        background: #ef4444;
        color: #fff;
        font-size: 10.5px;
        font-weight: 800;
        padding: 1px 6px;
        border-radius: 10px;
        line-height: 1.4;
    }
    .pos-popup-controls {
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .pos-popup-ctrl-btn {
        background: transparent;
        border: none;
        color: #94a3b8;
        cursor: pointer;
        padding: 2px 5px;
        border-radius: 4px;
        font-size: 14px;
        line-height: 1;
        transition: color 0.15s, background 0.15s;
    }
    .pos-popup-ctrl-btn:hover {
        color: #fff;
        background: rgba(255, 255, 255, 0.1);
    }
    .pos-popup-body {
        padding: 11px 13px;
        cursor: pointer;
        transition: background 0.15s;
    }
    .pos-popup-body:hover {
        background: rgba(72, 192, 192, 0.06);
    }
    .pos-popup-headline {
        font-size: 13px;
        font-weight: 700;
        color: #ffffff;
        margin-bottom: 4px;
        line-height: 1.35;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }
    .pos-popup-days {
        font-size: 10.5px;
        font-weight: 700;
        background: rgba(245, 158, 11, 0.2);
        color: #fbbf24;
        border: 1px solid rgba(245, 158, 11, 0.35);
        padding: 1px 7px;
        border-radius: 12px;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .pos-popup-days.is-retorno {
        background: rgba(139, 92, 246, 0.22);
        color: #c4b5fd;
        border-color: rgba(167, 139, 250, 0.45);
    }
    .pos-popup-service {
        font-size: 11.8px;
        color: #cbd5e1;
        margin-bottom: 6px;
        line-height: 1.35;
    }
    .pos-popup-question {
        font-size: 11.3px;
        color: #94a3b8;
        background: rgba(15, 23, 42, 0.65);
        border: 1px dashed rgba(148, 163, 184, 0.28);
        border-radius: 7px;
        padding: 6px 9px;
        line-height: 1.35;
    }
    .pos-popup-question strong {
        color: #38bdf8;
    }
    .pos-popup-question .insta-tag {
        color: #f472b6;
        font-weight: 600;
    }
    .pos-popup-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        padding: 8px 12px;
        background: rgba(15, 23, 42, 0.8);
        border-top: 1px solid rgba(255, 255, 255, 0.07);
    }
    .pos-popup-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        font-size: 11.2px;
        font-weight: 600;
        padding: 5px 9px;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        text-decoration: none !important;
        transition: opacity 0.15s, transform 0.1s;
        white-space: nowrap;
    }
    .pos-popup-btn:hover {
        opacity: 0.92;
    }
    .pos-popup-btn-whats {
        background: #16a34a;
        color: #fff !important;
    }
    .pos-popup-btn-google {
        background: #2563eb;
        color: #fff !important;
    }
    .pos-popup-btn-open {
        background: #48C0C0;
        color: #0f172a !important;
        font-weight: 700;
        margin-left: auto;
    }
    /* Pílula minimizada super discreta */
    .pos-popup-pill {
        display: none;
        align-items: center;
        gap: 8px;
        background: rgba(20, 24, 38, 0.96);
        color: #f8fafc;
        padding: 8px 13px;
        border-radius: 30px;
        border: 1px solid rgba(72, 192, 192, 0.55);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.35);
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .pos-popup-pill:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(72, 192, 192, 0.25);
    }
    .pos-popup-pill i {
        color: #48C0C0;
        font-size: 16px;
    }
    #mapos-pos-popup-wrap.minimized .pos-popup-card {
        display: none;
    }
    #mapos-pos-popup-wrap.minimized .pos-popup-pill {
        display: inline-flex;
    }
    @media (max-width: 480px) {
        #mapos-pos-popup-wrap {
            right: 10px;
            left: 10px;
            bottom: 10px;
        }
        .pos-popup-card {
            width: 100%;
        }
    }
</style>

<div id="mapos-pos-popup-wrap" style="display:none;">
    <!-- Pílula compacta quando minimizado -->
    <div class="pos-popup-pill" id="pos-popup-pill-btn" title="Clique para expandir lembretes de Pós-Serviço">
        <i class="bx bx-heart-circle"></i>
        <span>Pós-Serviço</span>
        <span class="pos-popup-badge" id="pos-pill-count">0</span>
    </div>

    <!-- Card discreto no rodapé -->
    <div class="pos-popup-card">
        <div class="pos-popup-header">
            <div class="pos-popup-title" id="pos-header-link" title="Abrir Central de Pós-Serviço">
                <i class="bx bx-bell" style="font-size:15px;"></i>
                <span>Pós-Serviço • <span id="pos-curr-index">1</span>/<span id="pos-total-count">1</span></span>
            </div>
            <div class="pos-popup-controls">
                <button type="button" class="pos-popup-ctrl-btn" id="pos-prev-btn" title="Anterior"><i class="bx bx-chevron-left"></i></button>
                <button type="button" class="pos-popup-ctrl-btn" id="pos-next-btn" title="Próximo"><i class="bx bx-chevron-right"></i></button>
                <button type="button" class="pos-popup-ctrl-btn" id="pos-min-btn" title="Minimizar no rodapé"><i class="bx bx-minus"></i></button>
            </div>
        </div>

        <div class="pos-popup-body" id="pos-body-click" title="Clique para abrir a Central de Pós-Serviço com detalhes, notas e cupons">
            <div class="pos-popup-headline">
                <span id="pos-cliente-os">OS #00 - Cliente</span>
                <span class="pos-popup-days" id="pos-dias-badge">7 dias concluído</span>
            </div>
            <div class="pos-popup-service" id="pos-aparelho-servico">Aparelho / Serviço realizado</div>
            <div class="pos-popup-question">
                Mandar mensagem de feedback e avaliação?
            </div>
        </div>

        <div class="pos-popup-footer">
            <a href="#" target="_blank" class="pos-popup-btn pos-popup-btn-whats" id="pos-btn-whats" title="Enviar mensagem de acompanhamento (Feedback) no WhatsApp">
                <i class="bx bxl-whatsapp"></i> Feedback
            </a>
            <a href="#" target="_blank" class="pos-popup-btn pos-popup-btn-google" id="pos-btn-google" title="Solicitar avaliação no Google Maps e postagem no Instagram">
                <i class="bx bxs-star"></i> Google/Insta
            </a>
            <a href="<?= site_url('pos_servico') ?>" class="pos-popup-btn pos-popup-btn-open" id="pos-btn-central" title="Abrir Central de Pós-Serviço">
                Abrir Painel <i class="bx bx-right-arrow-alt"></i>
            </a>
        </div>
    </div>
</div>

<script type="text/javascript">
(function() {
    var STORAGE_MIN_KEY = 'mapos_pos_popup_minimized';
    var STORAGE_IDX_KEY = 'mapos_pos_popup_index';
    var itens = [];
    var currentIndex = parseInt(sessionStorage.getItem(STORAGE_IDX_KEY) || '0', 10) || 0;

    function renderCurrent() {
        if (!itens.length) {
            $('#mapos-pos-popup-wrap').hide();
            return;
        }
        if (currentIndex >= itens.length) currentIndex = 0;
        if (currentIndex < 0) currentIndex = itens.length - 1;
        sessionStorage.setItem(STORAGE_IDX_KEY, String(currentIndex));

        var it = itens[currentIndex];
        var isRetorno = it.item_tipo === 'retorno';
        $('#pos-curr-index').text(currentIndex + 1);
        $('#pos-total-count').text(itens.length);
        $('#pos-pill-count').text(itens.length);

        if (isRetorno) {
            $('#pos-cliente-os').text('Retorno • OS #' + it.os_id + ' • ' + it.cliente_nome);
            $('#pos-dias-badge').addClass('is-retorno').text(it.retorno_badge || 'Retorno agendado');
            $('#pos-aparelho-servico').text(it.aparelho);
            $('.pos-popup-question').text('Revisão (' + (it.retorno_data || '') + '): ' + (it.retorno_motivo || 'Revisão preventiva'));
            $('#pos-btn-whats').html('<i class="bx bxl-whatsapp"></i> Lembrar');
        } else {
            var diasInt = parseInt(it.dias_faturado, 10) || 0;
            var diasTxt = diasInt <= 0 ? 'Concluída hoje' : (diasInt === 1 ? 'Faz 1 dia' : 'Faz ' + diasInt + ' dias');
            $('#pos-cliente-os').text('OS #' + it.os_id + ' • ' + it.cliente_nome);
            $('#pos-dias-badge').removeClass('is-retorno').text(diasTxt);
            $('#pos-aparelho-servico').text(it.aparelho + (it.servicos && it.servicos !== it.aparelho ? ' — ' + it.servicos : ''));
            $('.pos-popup-question').text(
                it.retorno_badge
                    ? ('Mandar feedback? (' + it.retorno_badge + ' — ' + (it.retorno_data || '') + ')')
                    : 'Mandar mensagem de feedback e avaliação?'
            );
            $('#pos-btn-whats').html('<i class="bx bxl-whatsapp"></i> Feedback');
        }
        $('#pos-btn-central').attr('href', it.url_painel);

        if (it.whatsapp) {
            var msgWa = isRetorno ? (it.msg_retorno || '') : (it.msg_feedback || '');
            var zapFeed = 'https://api.whatsapp.com/send?phone=' + encodeURIComponent(it.whatsapp) + '&text=' + encodeURIComponent(msgWa);
            var zapGoog = 'https://api.whatsapp.com/send?phone=' + encodeURIComponent(it.whatsapp) + '&text=' + encodeURIComponent(it.msg_google || '');
            $('#pos-btn-whats').attr('href', zapFeed).attr('target', '_blank').show();
            if (isRetorno) {
                $('#pos-btn-google').hide();
            } else {
                $('#pos-btn-google').attr('href', zapGoog).attr('target', '_blank').show();
            }
        } else {
            $('#pos-btn-whats').attr('href', it.url_whats_feedback || it.url_painel).removeAttr('target').show();
            if (isRetorno) {
                $('#pos-btn-google').hide();
            } else {
                $('#pos-btn-google').attr('href', it.url_whats_google || it.url_painel).removeAttr('target').show();
            }
        }

        if (itens.length <= 1) {
            $('#pos-prev-btn, #pos-next-btn').hide();
        } else {
            $('#pos-prev-btn, #pos-next-btn').show();
        }

        if (sessionStorage.getItem(STORAGE_MIN_KEY) === '1') {
            $('#mapos-pos-popup-wrap').addClass('minimized');
        } else {
            $('#mapos-pos-popup-wrap').removeClass('minimized');
        }
        $('#mapos-pos-popup-wrap').show();
    }

    function carregarPosPopup() {
        $.ajax({
            url: '<?= site_url("pos_servico/resumo_popup") ?>',
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (res && res.ativo && res.itens && res.itens.length > 0) {
                    itens = res.itens;
                    renderCurrent();
                } else {
                    $('#mapos-pos-popup-wrap').hide();
                }
            }
        });
    }

    $(document).ready(function() {
        carregarPosPopup();

        $('#pos-prev-btn').on('click', function(e) {
            e.stopPropagation();
            currentIndex--;
            renderCurrent();
        });
        $('#pos-next-btn').on('click', function(e) {
            e.stopPropagation();
            currentIndex++;
            renderCurrent();
        });
        $('#pos-min-btn').on('click', function(e) {
            e.stopPropagation();
            sessionStorage.setItem(STORAGE_MIN_KEY, '1');
            $('#mapos-pos-popup-wrap').addClass('minimized');
        });
        $('#pos-popup-pill-btn').on('click', function() {
            sessionStorage.setItem(STORAGE_MIN_KEY, '0');
            $('#mapos-pos-popup-wrap').removeClass('minimized');
        });
        $('#pos-body-click, #pos-header-link').on('click', function() {
            if (!itens.length) return;
            var it = itens[currentIndex];
            window.location.href = it.url_painel || '<?= site_url("pos_servico") ?>';
        });
        $('#pos-btn-whats').on('click', function() {
            if (!itens.length) return;
            var it = itens[currentIndex];
            if (it.whatsapp) {
                $.post('<?= site_url("pos_servico/registrar_envio") ?>', { os_id: it.os_id, tipo: 'feedback' });
            }
        });
        $('#pos-btn-google').on('click', function() {
            if (!itens.length) return;
            var it = itens[currentIndex];
            if (it.whatsapp) {
                $.post('<?= site_url("pos_servico/registrar_envio") ?>', { os_id: it.os_id, tipo: 'google' });
            }
        });
    });
})();
</script>
<?php } ?>
<?php $this->load->view('tema/busca_rapida'); ?>
<?php if (! empty($multilojas_header['ver_estoque_rede'])) : ?>
<?php $this->load->view('tema/partials/multilojas_estoque_rede_modal'); ?>
<?php endif; ?>
<script src="<?= base_url() ?>assets/js/bootstrap.min.js"></script>
<script src="<?= base_url() ?>assets/js/matrix.js?v=<?= @filemtime(FCPATH . 'assets/js/matrix.js') ?: '1'; ?>"></script>
<script src="<?= base_url() ?>assets/js/mapos-dots-menu.js?v=<?= @filemtime(FCPATH . 'assets/js/mapos-dots-menu.js') ?: '1'; ?>"></script>
<script src="<?= base_url() ?>assets/js/mapos-pill-tabs.js?v=<?= @filemtime(FCPATH . 'assets/js/mapos-pill-tabs.js') ?: '1'; ?>"></script>
</body>
<script type="text/javascript">
    // Logout automático à meia-noite
    (function() {
        function calcMsAteMeiaNoite() {
            var agora = new Date();
            var meiaNoite = new Date(agora.getFullYear(), agora.getMonth(), agora.getDate() + 1, 0, 0, 0);
            return meiaNoite.getTime() - agora.getTime();
        }
        setTimeout(function() {
            window.location.href = '<?= site_url("login/sair"); ?>';
        }, calcMsAteMeiaNoite());
    })();
</script>
<script type="text/javascript">
    $(document).ready(function() {
        // DataTables desativado globalmente — cada view agora gerencia seu próprio layout
    } );
</script>
</html>
