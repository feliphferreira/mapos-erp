<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Agenda_ics extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('agenda_model');
    }

    /**
     * Feed completo (.ics) autenticado por token para assinatura no Google Agenda
     */
    public function feed($token = '')
    {
        $token = trim((string) $token);
        $master = (string) $this->agenda_model->getMasterToken();

        if ($token === '' || ! hash_equals($master, $token)) {
            return $this->output
                ->set_status_header(403)
                ->set_content_type('text/plain', 'utf-8')
                ->set_output('Token de agenda inválido.');
        }

        $ics = $this->agenda_model->gerarIcs(null);
        $download = $this->input->get('download') === '1';

        if ($download) {
            $this->output->set_header('Content-Disposition: attachment; filename="mapos-agenda-fluxos.ics"');
        }

        return $this->output
            ->set_status_header(200)
            ->set_content_type('text/calendar', 'utf-8')
            ->set_output($ics);
    }

    /**
     * Feed individual (.ics) de um fluxo específico autenticado por token
     */
    public function fluxo($token = '')
    {
        $token = trim((string) $token);
        $fluxo = $token !== '' ? $this->agenda_model->getFluxoByToken($token) : null;

        if (! $fluxo || (int) $fluxo->ativo !== 1 || ! hash_equals((string) $fluxo->ics_token, $token)) {
            return $this->output
                ->set_status_header(404)
                ->set_content_type('text/plain', 'utf-8')
                ->set_output('Fluxo não encontrado.');
        }

        $ics = $this->agenda_model->gerarIcs((int) $fluxo->id);
        $slug = preg_replace('/[^a-zA-Z0-9_-]/', '-', (string) ($fluxo->slug ?: 'fluxo-' . $fluxo->id));

        if ($this->input->get('download') === '1') {
            $this->output->set_header('Content-Disposition: attachment; filename="mapos-' . $slug . '.ics"');
        }

        return $this->output
            ->set_status_header(200)
            ->set_content_type('text/calendar', 'utf-8')
            ->set_output($ics);
    }
}
