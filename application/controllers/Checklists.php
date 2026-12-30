<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

use Mpdf\Mpdf;

class Checklists extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('checklists_model');
        $this->load->model('os_model');
        $this->data['menuChecklists'] = 'Checklists';
    }

    private function exigirChecklist(bool $escrita = false, bool $excluir = false, bool $ajax = false): bool
    {
        $perm = $this->session->userdata('permissao');
        $ok = $this->permission->checkPermission($perm, 'vChecklist');
        if ($ok && $excluir) {
            $ok = $this->permission->checkPermission($perm, 'dOs');
        } elseif ($ok && $escrita) {
            $ok = $this->permission->checkPermission($perm, 'aOs') || $this->permission->checkPermission($perm, 'eOs');
        }
        if ($ok) {
            return true;
        }
        $msg = 'Você não tem permissão para esta ação nos Checklists.';
        if ($ajax) {
            $this->output->set_status_header(403)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['success' => false, 'error' => $msg]));
        } else {
            $this->session->set_flashdata('error', $msg);
            redirect(base_url());
        }

        return false;
    }

    private function limparTextoOs($valor): string
    {
        $txt = html_entity_decode((string) $valor, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $txt = preg_replace('/<\s*br\s*\/?>/i', "\n", $txt);
        $txt = preg_replace('/<\/\s*(p|div|li|tr|h[1-6])\s*>/i', "\n", $txt);
        $txt = strip_tags($txt);
        $txt = html_entity_decode($txt, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $txt = preg_replace("/[ \t]+\n/", "\n", $txt);
        $txt = preg_replace("/\n{3,}/", "\n\n", $txt);

        return trim($txt);
    }

    public function index()
    {
        if (! $this->exigirChecklist(false, false, false)) {
            return;
        }
        $this->data['checklists'] = $this->checklists_model->getAll();
        $this->data['title'] = 'Histórico de Checklists';
        $this->data['page'] = 'home';
        $this->data['content_view'] = 'checklists/dashboard';
        $this->data['view'] = 'checklists/layout';

        return $this->layout();
    }

    public function entrada()
    {
        if (! $this->exigirChecklist(true, false, false)) {
            return;
        }
        $checklist = null;
        $osData = null;
        $returnToOs = $this->input->get('return_to_os');

        if ($this->input->get('id')) {
            $checklist = $this->checklists_model->getById($this->input->get('id'));
        } elseif ($this->input->get('os_id')) {
            $os_id = (int) $this->input->get('os_id');
            // Verifica se já existe checklist de entrada para esta OS
            $existing = $this->checklists_model->getByOsAndType($os_id, 'entrada');
            if ($existing) {
                $checklist = $existing;
            } else {
                // Busca dados da OS e do Cliente no MapOS para preencher automaticamente
                $osData = $this->os_model->getById($os_id);
                if ($osData) {
                    $contato = ! empty($osData->celular_cliente) ? $osData->celular_cliente : ($osData->telefone_cliente ?? $osData->contato_cliente ?? '');
                    $modelo = $this->limparTextoOs($osData->modelo_aparelho ?? '');
                    $checklist = [
                        'id' => null,
                        'os_id' => $osData->idOs,
                        'client_name' => $this->limparTextoOs($osData->nomeCliente ?? ''),
                        'contact' => trim($contato),
                        'device_model' => $modelo,
                        'observations' => $this->limparTextoOs($osData->observacoes ?? ''),
                    ];
                } else {
                    $checklist = [
                        'id' => null,
                        'os_id' => $os_id,
                    ];
                }
            }
        }

        $nextOsId = 1;
        if (! $checklist) {
            $nextOsId = $this->checklists_model->getNextOsId();
        }

        $paymentMethods = $this->checklists_model->getPaymentMethods();

        $this->data['checklist'] = $checklist;
        $this->data['nextOsId'] = $nextOsId;
        $this->data['paymentMethods'] = $paymentMethods;
        $this->data['return_to_os'] = $returnToOs;
        $this->data['title'] = ($checklist && ! empty($checklist['id'])) ? 'Editar Checklist de Entrada' : 'Checklist de Entrada';
        $this->data['page'] = 'entrada';
        $this->data['content_view'] = 'checklists/entry_form';
        $this->data['view'] = 'checklists/layout';

        return $this->layout();
    }

    public function saida()
    {
        if (! $this->exigirChecklist(true, false, false)) {
            return;
        }
        $checklist = null;
        $entryTests = [];
        $returnToOs = $this->input->get('return_to_os');

        if ($this->input->get('id')) {
            $checklist = $this->checklists_model->getById($this->input->get('id'));
            if ($checklist && ! empty($checklist['os_id'])) {
                $entryRef = $this->checklists_model->getByOsAndType((int) $checklist['os_id'], 'entrada');
                if ($entryRef && ! empty($entryRef['tests'])) {
                    $entryTests = json_decode($entryRef['tests'], true) ?: [];
                }
            }
        } elseif ($this->input->get('os_id')) {
            $os_id = (int) $this->input->get('os_id');
            $entryRef = $this->checklists_model->getByOsAndType($os_id, 'entrada');
            if ($entryRef && ! empty($entryRef['tests'])) {
                $entryTests = json_decode($entryRef['tests'], true) ?: [];
            }
            // Verifica se já existe checklist de saída para esta OS
            $existingExit = $this->checklists_model->getByOsAndType($os_id, 'saida');
            if ($existingExit) {
                $checklist = $existingExit;
            } else {
                // Busca o checklist de entrada para importar os dados compartilhados
                $entry = $entryRef;
                if ($entry) {
                    $checklist = $entry;
                    $checklist['id'] = null;
                    $checklist['type'] = 'saida';
                    $checklist['created_at'] = null;
                } else {
                    // Caso inicie saída direto sem entrada prévia, puxa dados da OS do MapOS
                    $osData = $this->os_model->getById($os_id);
                    if ($osData) {
                        $contato = ! empty($osData->celular_cliente) ? $osData->celular_cliente : ($osData->telefone_cliente ?? $osData->contato_cliente ?? '');
                        $checklist = [
                            'id' => null,
                            'os_id' => $osData->idOs,
                            'type' => 'saida',
                            'client_name' => $this->limparTextoOs($osData->nomeCliente ?? ''),
                            'contact' => trim($contato),
                            'device_model' => $this->limparTextoOs($osData->modelo_aparelho ?? ''),
                            'observations' => $this->limparTextoOs($osData->observacoes ?? ''),
                        ];
                    } else {
                        $checklist = [
                            'id' => null,
                            'os_id' => $os_id,
                            'type' => 'saida',
                        ];
                    }
                }
            }
        }

        $paymentMethods = $this->checklists_model->getPaymentMethods();

        $this->data['checklist'] = $checklist;
        $this->data['entry_tests'] = $entryTests;
        $this->data['paymentMethods'] = $paymentMethods;
        $this->data['return_to_os'] = $returnToOs;
        $this->data['title'] = ($checklist && ! empty($checklist['id'])) ? 'Editar Checklist de Saída' : 'Checklist de Saída';
        $this->data['page'] = 'saida';
        $this->data['content_view'] = 'checklists/exit_form';
        $this->data['view'] = 'checklists/layout';

        return $this->layout();
    }

    public function salvar()
    {
        if (! $this->exigirChecklist(true, false, false)) {
            return;
        }
        if ($this->input->method() !== 'post') {
            redirect('checklists');
        }

        try {
            $data = $this->input->post();
            // Lê campos de senha e assinaturas sem passar por xss_clean para preservar data:image/png;base64 e caracteres especiais
            $data['password_pattern'] = (string) $this->input->post('password_pattern', false);
            $data['password_text'] = (string) $this->input->post('password_text', false);
            $data['defect_diagram'] = (string) $this->input->post('defect_diagram', false);
            if (array_key_exists('client_signature', $_POST)) {
                $data['client_signature'] = (string) $this->input->post('client_signature', false);
            }
            if (array_key_exists('technician_signature', $_POST)) {
                $data['technician_signature'] = (string) $this->input->post('technician_signature', false);
            }

            if (empty($data['os_id'])) {
                throw new \Exception('ID da OS é obrigatório');
            }

            $final_id = $this->checklists_model->saveChecklist($data);

            log_info('Salvou Checklist (' . ($data['type'] ?? '') . ') da OS ID: ' . $data['os_id']);

            if ($this->input->post('generate_pdf_and_send') == '1') {
                $osIdInt = (int) $data['os_id'];
                $contact = preg_replace('/\D/', '', (string) ($data['contact'] ?? ''));
                if (strlen($contact) >= 10 && strlen($contact) <= 11) {
                    $contact = '55' . $contact;
                }
                $publicPdfUrl = multilojas_anexar_param_publico(site_url('pedido/checklist/' . $osIdInt . '/' . $this->os_model->gerarTokenPublico($osIdInt)));
                $msg = "Olá! Segue o checklist técnico da Ordem de Serviço #{$osIdInt} para conferência:\n" . $publicPdfUrl;
                $query = [];
                if (strlen($contact) >= 12) {
                    $query['phone'] = $contact;
                }
                $query['text'] = $msg;
                $whatsappUrl = 'https://api.whatsapp.com/send?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
                redirect($whatsappUrl);
                return;
            } elseif ($this->input->post('generate_pdf') == '1') {
                redirect('checklists/pdf?id=' . $final_id);
                return;
            }

            if (! empty($data['os_id'])) {
                $this->session->set_flashdata('active_tab', 'tabChecklist');
                $this->session->set_flashdata('success', 'Checklist salvo e sincronizado com a O.S. #' . $data['os_id'] . ' com sucesso!');
                redirect('os/editar/' . (int) $data['os_id'] . '?tab=checklist#tabChecklist');
                return;
            }

            redirect('checklists');
        } catch (\Exception $e) {
            $this->session->set_flashdata('error', 'Erro ao salvar checklist: ' . $e->getMessage());
            $osRedirectId = (int) $this->input->post('os_id');
            if ($osRedirectId > 0) {
                $this->session->set_flashdata('active_tab', 'tabChecklist');
                redirect('os/editar/' . $osRedirectId . '?tab=checklist#tabChecklist');
            } else {
                redirect('checklists');
            }
        }
    }

    public function pdf()
    {
        if (! $this->exigirChecklist(false, false, false)) {
            return;
        }
        $id = $this->input->get('id');
        $os = $this->input->get('os_id');

        if (! $id && ! $os) {
            die('ID ou OS não especificado');
        }

        if ($id && ! $os) {
            $row = $this->checklists_model->getById($id);
            $os = $row['os_id'] ?? null;
        }

        if (! $os) {
            die('Checklist não encontrado');
        }

        $rows = $this->checklists_model->getByOsId($os);
        if (empty($rows)) {
            die('Checklist não encontrado para esta OS');
        }

        $entryData = null;
        $exitData = null;

        foreach ($rows as $r) {
            if ($r['type'] == 'entrada') {
                $entryData = $r;
            }
            if ($r['type'] == 'saida') {
                $exitData = $r;
            }
        }

        // Caso tenha apenas Saída sem Entrada, garante exibição dos dados principais do cabeçalho/sidebar
        if (! $entryData && $exitData) {
            $entryData = $exitData;
            $entryData['tests'] = json_encode([]);
        }

        $data = $entryData ?? $exitData;

        $this->load->helper('mpdf');

        $mpdf = new Mpdf([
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

        $filename = "checklist-os-{$os}.pdf";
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

    public function delete()
    {
        if (! $this->exigirChecklist(false, true, false)) {
            return;
        }
        $id = $this->input->get('id');
        $os_id = $this->input->get('os_id');
        $returnToOs = $this->input->get('return_to_os');

        if ($id) {
            $deletedOsId = $this->checklists_model->deleteByIdOrOs($id);
            if ($deletedOsId) {
                log_info('Removeu checklist da OS ID: ' . $deletedOsId);
            }
        } elseif ($os_id) {
            $this->checklists_model->deleteByOsId($os_id);
            log_info('Removeu checklist da OS ID: ' . $os_id);
        }

        if ($os_id || ! empty($deletedOsId)) {
            $targetOs = $os_id ?: $deletedOsId;
            $this->session->set_flashdata('active_tab', 'tabChecklist');
            $this->session->set_flashdata('success', 'Checklist removido com sucesso!');
            redirect('os/editar/' . (int) $targetOs . '?tab=checklist#tabChecklist');
            return;
        }

        redirect('checklists');
    }

    public function backup()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cBackup')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para fazer backup dos Checklists.');
            redirect(base_url());
            return;
        }
        $filename = 'backup_checklists_' . date('Y-m-d_H-i') . '.sql';
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        echo "-- Checklist Pro Backup\n";
        echo "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";

        $rows = $this->checklists_model->getAll();

        foreach ($rows as $row) {
            $cols = array_keys($row);
            $vals = array_map(function ($v) {
                return $v === null ? 'NULL' : "'" . addslashes($v) . "'";
            }, array_values($row));

            echo 'INSERT INTO checklists (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ");\n";
        }
        exit;
    }

    /**
     * Endpoint JSON para buscar dados de uma OS do MapOS ao digitar o Nº da OS no Checklist
     */
    public function buscar_os()
    {
        if (! $this->exigirChecklist(false, false, true)) {
            return;
        }
        $os_id = (int) $this->input->get('os_id');
        if (! $os_id) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['found' => false]));
        }

        $osData = $this->os_model->getById($os_id);
        if (! $osData) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['found' => false]));
        }

        $contato = ! empty($osData->celular_cliente) ? $osData->celular_cliente : ($osData->telefone_cliente ?? $osData->contato_cliente ?? '');

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'found' => true,
                'os_id' => $osData->idOs,
                'client_name' => $this->limparTextoOs($osData->nomeCliente ?? ''),
                'contact' => trim($contato),
                'device_model' => $this->limparTextoOs($osData->modelo_aparelho ?? ''),
                'observations' => $this->limparTextoOs($osData->observacoes ?? ''),
                'status' => $osData->status ?? '',
            ]));
    }

    /**
     * Endpoint JSON para autocomplete de clientes do MapOS no Checklist 3.0
     */
    public function buscar_clientes()
    {
        if (! $this->exigirChecklist(false, false, true)) {
            return;
        }
        $q = trim($this->input->get('q') ?? '');
        if (strlen($q) < 2) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([]));
        }

        $this->db->select('nomeCliente, celular, telefone, contato');
        $this->db->like('nomeCliente', $q);
        $this->db->limit(15);
        $rows = $this->db->get('clientes')->result_array();

        $result = [];
        foreach ($rows as $r) {
            $phone = ! empty($r['celular']) ? $r['celular'] : (! empty($r['telefone']) ? $r['telefone'] : ($r['contato'] ?? ''));
            $result[] = [
                'name' => $r['nomeCliente'],
                'phone' => trim($phone),
            ];
        }

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($result));
    }

    /**
     * Endpoints JSON para gerenciar Formas de Pagamento / Propostas de Orçamento (Checklist 3.0)
     */
    public function payment_methods()
    {
        if (! $this->exigirChecklist(false, false, true)) {
            return;
        }
        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($this->checklists_model->getPaymentMethods()));
    }

    public function add_payment_method()
    {
        if (! $this->exigirChecklist(true, false, true)) {
            return;
        }
        $raw = json_decode(file_get_contents('php://input'), true);
        $name = trim($raw['name'] ?? $this->input->post('name') ?? '');
        if (! empty($name)) {
            $this->checklists_model->addPaymentMethod($name);
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['success' => true]));
        }
        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['error' => 'Nome inválido']));
    }

    public function delete_payment_method()
    {
        if (! $this->exigirChecklist(true, false, true)) {
            return;
        }
        $raw = json_decode(file_get_contents('php://input'), true);
        $id = $raw['id'] ?? $this->input->post('id') ?? null;
        if ($id) {
            $this->checklists_model->deletePaymentMethod($id);
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['success' => true]));
        }
        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['error' => 'ID inválido']));
    }
}
