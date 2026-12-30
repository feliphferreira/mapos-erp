<div class="row-fluid" style="margin-top: 0;">
    <div class="span12">
        <div class="widget-box">
            <div class="widget-title af-header-wrap">
                <div class="af-header-title">
                    <span class="icon"><i class="bx bx-calendar-event"></i></span>
                    <h5>Agenda de Fluxos &amp; Agendamentos</h5>
                </div>
                <div class="af-header-actions">
                    <button type="button" class="button btn btn-mini btn-inverse af-tb-btn" id="afStartTourBtn" title="Ver guia passo a passo">
                        <span class="button__icon"><i class="bx bx-compass"></i></span>
                        <span class="button__text2">Tour</span>
                    </button>
                </div>
            </div>
            <div class="widget-content" style="padding: 12px; min-width: 0;">
                <?php
                $this->load->view('agenda/partials/calendario_fluxo_widget', [
                    'af_context' => 'modulo',
                ]);
                ?>
            </div>
        </div>
    </div>
</div>
