<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Visualização pública do pedido e O.S. para compartilhamento com o cliente (via link protegido por HMAC).
 *
 * @property CI_DB_query_builder $db
 * @property CI_Output $output
 * @property Vendas_model $vendas_model
 * @property Os_model $os_model
 * @property Mapos_model $mapos_model
 * @property Checklists_model $checklists_model
 */
class Pedido extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('vendas_model');
        $this->load->model('os_model');
        $this->load->model('mapos_model');
        $this->load->model('checklists_model');
        $this->load->helper('general');
        $this->load->helper('mpdf');
    }

    private function setNoCacheHeaders(): void
    {
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        $this->output->set_header('Cache-Control: post-check=0, pre-check=0', false);
        $this->output->set_header('Pragma: no-cache');
        $this->output->set_header('Expires: 0');
    }

    private function getLojaConfig($emitente, string $fallbackName = 'Pedido'): array
    {
        $cfgRows = $this->db->select('config, valor')
            ->from('configuracoes')
            ->where_in('config', ['pix_key', 'app_name'])
            ->get()
            ->result();

        $pixKey = '';
        $appName = ($emitente && ! empty($emitente->nome)) ? (string) $emitente->nome : $fallbackName;
        foreach ($cfgRows as $cfg) {
            if ($cfg->config === 'pix_key') {
                $pixKey = (string) $cfg->valor;
            } elseif ($cfg->config === 'app_name' && trim((string) $cfg->valor) !== '') {
                $appName = (string) $cfg->valor;
            }
        }

        return [$pixKey, $appName];
    }

    private function renderNotFound(string $tipoDocumento = 'venda', $emitente = null, string $appName = 'Pedido')
    {
        $this->output->set_status_header(404);

        return $this->load->view('pedido/publico', [
            'naoEncontrado' => true,
            'tipoDocumento' => $tipoDocumento,
            'appName' => $appName,
            'emitente' => $emitente ?: $this->mapos_model->getEmitente(),
            'resumo' => null,
            'urlPdf' => '',
        ]);
    }

    private function outputPublicPdf(array $resumo, $emitente, string $appName, string $tipoDocumento, string $filename)
    {
        $html = $this->load->view('pedido/publico_pdf', [
            'tipoDocumento' => $tipoDocumento,
            'appName' => $appName,
            'emitente' => $emitente,
            'resumo' => $resumo,
        ], true);

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => mpdf_resolve_temp_dir(),
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 14,
        ]);
        $mpdf->showImageErrors = false;
        $mpdf->WriteHTML($html);
        $pdfBytes = $mpdf->Output($filename, \Mpdf\Output\Destination::STRING_RETURN);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Cache-Control: post-check=0, pre-check=0', false);
        header('Pragma: no-cache');
        header('Expires: 0');
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdfBytes));
        echo $pdfBytes;
        exit;
    }

    public function v($id = null, $token = '')
    {
        $this->setNoCacheHeaders();
        $id = (int) $id;
        $token = trim((string) $token);

        $venda = $id > 0 ? $this->vendas_model->getById($id) : null;
        if (! $venda || $token === '' || ! $this->vendas_model->validarTokenPublico($venda, $token)) {
            return $this->renderNotFound('venda', null, 'Pedido');
        }

        $emitente = $this->mapos_model->getEmitente();
        [$pixKey, $appName] = $this->getLojaConfig($emitente, 'Pedido');

        $resumo = $this->vendas_model->getResumoPublicoVenda($id, $pixKey, $emitente);
        if (! $resumo) {
            return $this->renderNotFound('venda', $emitente, $appName);
        }

        return $this->load->view('pedido/publico', [
            'naoEncontrado' => false,
            'tipoDocumento' => 'venda',
            'appName' => $appName,
            'emitente' => $emitente,
            'resumo' => $resumo,
            'urlPdf' => site_url('pedido/pdf_v/' . $id . '/' . rawurlencode($token)),
        ]);
    }

    public function os($id = null, $token = '')
    {
        $this->setNoCacheHeaders();
        $id = (int) $id;
        $token = trim((string) $token);

        $os = $id > 0 ? $this->os_model->getById($id) : null;
        if (! $os || $token === '' || ! $this->os_model->validarTokenPublico($os, $token)) {
            return $this->renderNotFound('os', null, 'Ordem de Serviço');
        }

        $emitente = $this->mapos_model->getEmitente();
        [$pixKey, $appName] = $this->getLojaConfig($emitente, 'Ordem de Serviço');

        $resumo = $this->os_model->getResumoPublicoOs($id, $pixKey, $emitente);
        if (! $resumo) {
            return $this->renderNotFound('os', $emitente, $appName);
        }

        return $this->load->view('pedido/publico', [
            'naoEncontrado' => false,
            'tipoDocumento' => 'os',
            'appName' => $appName,
            'emitente' => $emitente,
            'resumo' => $resumo,
            'urlPdf' => site_url('pedido/pdf_os/' . $id . '/' . rawurlencode($token)),
        ]);
    }

    public function pdf_v($id = null, $token = '')
    {
        $this->setNoCacheHeaders();
        $id = (int) $id;
        $token = trim((string) $token);

        $venda = $id > 0 ? $this->vendas_model->getById($id) : null;
        if (! $venda || $token === '' || ! $this->vendas_model->validarTokenPublico($venda, $token)) {
            return $this->renderNotFound('venda', null, 'Pedido');
        }

        $emitente = $this->mapos_model->getEmitente();
        [$pixKey, $appName] = $this->getLojaConfig($emitente, 'Pedido');
        $resumo = $this->vendas_model->getResumoPublicoVenda($id, $pixKey, $emitente);
        if (! $resumo) {
            return $this->renderNotFound('venda', $emitente, $appName);
        }

        return $this->outputPublicPdf($resumo, $emitente, $appName, 'venda', 'pedido-' . $id . '.pdf');
    }

    public function pdf_os($id = null, $token = '')
    {
        $this->setNoCacheHeaders();
        $id = (int) $id;
        $token = trim((string) $token);

        $os = $id > 0 ? $this->os_model->getById($id) : null;
        if (! $os || $token === '' || ! $this->os_model->validarTokenPublico($os, $token)) {
            return $this->renderNotFound('os', null, 'Ordem de Serviço');
        }

        $emitente = $this->mapos_model->getEmitente();
        [$pixKey, $appName] = $this->getLojaConfig($emitente, 'Ordem de Serviço');
        $resumo = $this->os_model->getResumoPublicoOs($id, $pixKey, $emitente);
        if (! $resumo) {
            return $this->renderNotFound('os', $emitente, $appName);
        }

        return $this->outputPublicPdf($resumo, $emitente, $appName, 'os', 'ordem-servico-' . $id . '.pdf');
    }

    public function checklist($osId = null, $token = '')
    {
        $this->setNoCacheHeaders();
        $osId = (int) $osId;
        $token = trim((string) $token);

        $os = $osId > 0 ? $this->os_model->getById($osId) : null;
        if (! $os || $token === '' || ! $this->os_model->validarTokenPublico($os, $token)) {
            return $this->renderNotFound('os', null, 'Checklist Técnico');
        }

        $rows = $this->checklists_model->getByOsId($osId);
        if (empty($rows)) {
            return $this->renderNotFound('os', null, 'Checklist Técnico');
        }

        $entryData = null;
        $exitData = null;
        foreach ($rows as $r) {
            if ($r['type'] === 'entrada') {
                $entryData = $r;
            } elseif ($r['type'] === 'saida') {
                $exitData = $r;
            }
        }
        if (! $entryData && $exitData) {
            $entryData = $exitData;
            $entryData['tests'] = json_encode([]);
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 10,
            'tempDir' => mpdf_resolve_temp_dir(),
        ]);
        $mpdf->showImageErrors = false;

        ob_start();
        require APPPATH . 'views/checklists/pdf_template.php';
        $html = ob_get_clean();

        $filename = 'checklist-os-' . $osId . '.pdf';
        $mpdf->WriteHTML($html);
        $pdfBytes = $mpdf->Output($filename, \Mpdf\Output\Destination::STRING_RETURN);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Cache-Control: post-check=0, pre-check=0', false);
        header('Pragma: no-cache');
        header('Expires: 0');
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdfBytes));
        echo $pdfBytes;
        exit;
    }
}
