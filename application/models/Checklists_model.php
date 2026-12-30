<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Checklists_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTable();
    }

    /**
     * Garante que as tabelas checklists e payment_methods e todas as colunas da versão 3.0
     * existam automaticamente no banco de dados do MapOS
     */
    public function ensureTable()
    {
        $sql = "CREATE TABLE IF NOT EXISTS `checklists` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `os_id` INT NOT NULL,
            `type` ENUM('entrada', 'saida') NOT NULL,
            `client_name` VARCHAR(255),
            `contact` VARCHAR(255),
            `device_model` VARCHAR(255),
            `password_pattern` TEXT,
            `password_text` VARCHAR(255),
            `physical_state` LONGTEXT,
            `battery_health` VARCHAR(255),
            `tests` LONGTEXT,
            `imei_entry` VARCHAR(255),
            `budgets` LONGTEXT,
            `return_status` VARCHAR(100),
            `observations` TEXT,
            `technician_signature` LONGTEXT,
            `client_signature` LONGTEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_os_id` (`os_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $this->db->query($sql);

        // Verifica migrações da tabela caso já existisse uma versão 2.0 anterior
        $fields = $this->db->list_fields('checklists');

        if (! in_array('password_text', $fields)) {
            $this->db->query("ALTER TABLE `checklists` ADD COLUMN `password_text` VARCHAR(255) AFTER `password_pattern`");
        }
        if (! in_array('technician_signature', $fields)) {
            $this->db->query("ALTER TABLE `checklists` ADD COLUMN `technician_signature` LONGTEXT");
        }
        if (! in_array('client_signature', $fields)) {
            $this->db->query("ALTER TABLE `checklists` ADD COLUMN `client_signature` LONGTEXT");
        }
        $patternCol = $this->db->query("SHOW COLUMNS FROM `checklists` LIKE 'password_pattern'");
        if ($patternCol && ($patternRow = $patternCol->row())) {
            if (strtolower((string) $patternRow->Type) === 'text') {
                $this->db->query("ALTER TABLE `checklists` MODIFY COLUMN `password_pattern` MEDIUMTEXT");
            }
        }
        foreach (['password_pattern', 'client_signature', 'technician_signature'] as $imgCol) {
            $corruptedRows = $this->db->select("id, {$imgCol}")->like($imgCol, '[removed]', 'after')->get('checklists')->result_array();
            foreach ($corruptedRows as $corRow) {
                $repaired = self::sanitizePatternDataUri($corRow[$imgCol]);
                if ($repaired !== '') {
                    $this->db->where('id', (int) $corRow['id'])->update('checklists', [$imgCol => $repaired]);
                }
            }
        }
        if (in_array('imei', $fields) && ! in_array('imei_entry', $fields)) {
            $this->db->query("ALTER TABLE `checklists` CHANGE `imei` `imei_entry` VARCHAR(255)");
        } elseif (! in_array('imei_entry', $fields)) {
            $this->db->query("ALTER TABLE `checklists` ADD COLUMN `imei_entry` VARCHAR(255)");
        }

        // Migração inteligente 3.0: Coluna budgets (Propostas de Orçamento)
        if (! in_array('budgets', $fields)) {
            $this->db->query("ALTER TABLE `checklists` ADD COLUMN `budgets` LONGTEXT AFTER `imei_entry`");

            // Migra dados antigos de payment_method se existirem
            if (in_array('payment_method', $fields)) {
                $rows = $this->db->select('id, payment_method')->get('checklists')->result_array();
                foreach ($rows as $row) {
                    $arr = [];
                    if (! empty($row['payment_method'])) {
                        $arr[] = [
                            'method' => $row['payment_method'],
                            'amount' => '',
                            'obs' => '',
                        ];
                    }
                    $this->db->where('id', $row['id'])->update('checklists', ['budgets' => json_encode($arr)]);
                }
            }
        }

        // Garante que return_status aceite valores como 'orcamento_aprovado' sem truncamento de ENUM antigo
        $colQuery = $this->db->query("SHOW COLUMNS FROM `checklists` LIKE 'return_status'");
        if ($colQuery && $colRow = $colQuery->row()) {
            if (stripos($colRow->Type, 'enum') !== false && stripos($colRow->Type, 'orcamento_aprovado') === false) {
                $this->db->query("ALTER TABLE `checklists` MODIFY COLUMN `return_status` VARCHAR(100)");
            }
        }

        // Tabela de Formas de Pagamento / Propostas de Orçamento (Versão 3.0)
        $sqlPM = "CREATE TABLE IF NOT EXISTS `payment_methods` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        $this->db->query($sqlPM);

        $countPM = $this->db->count_all('payment_methods');
        if ($countPM == 0) {
            $this->db->query("INSERT INTO `payment_methods` (`name`) VALUES ('Orçamento à vista'), ('Orçamento no cartão'), ('Orçamento parcelado')");
        }
    }

    public function getPaymentMethods()
    {
        return $this->db->order_by('id', 'ASC')->get('payment_methods')->result_array();
    }

    public function addPaymentMethod($name)
    {
        return $this->db->insert('payment_methods', ['name' => $name]);
    }

    public function deletePaymentMethod($id)
    {
        return $this->db->where('id', $id)->delete('payment_methods');
    }

    public static function sanitizePatternDataUri($raw)
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return '';
        }

        // Recupera payloads corrompidos pelo filtro GLOBAL_XSS_FILTERING do CodeIgniter 3
        if (stripos($val, '[removed]') === 0) {
            $after = ltrim(substr($val, 9));
            if (preg_match('/^iVBORw0KGgo/i', $after)) {
                $val = 'data:image/png;base64,' . $after;
            }
        }

        if (! preg_match('/^data:image\/png;base64,([A-Za-z0-9+\/\r\n]+=*)$/i', $val, $m)) {
            return '';
        }

        $cleanB64 = preg_replace('/\s+/', '', $m[1]);
        if ($cleanB64 === '' || strlen($cleanB64) > 360000) {
            return '';
        }

        $decoded = base64_decode($cleanB64, true);
        if ($decoded === false || strlen($decoded) > 262144 || strpos($decoded, "\x89PNG\r\n\x1a\n") !== 0) {
            return '';
        }

        return 'data:image/png;base64,' . $cleanB64;
    }

    private function normalizeRow($row)
    {
        if (! is_array($row)) {
            return $row;
        }
        foreach (['password_pattern', 'client_signature', 'technician_signature'] as $imgCol) {
            if (isset($row[$imgCol]) && $row[$imgCol] !== '') {
                $row[$imgCol] = self::sanitizePatternDataUri($row[$imgCol]);
            }
        }
        return $row;
    }

    public function getAll()
    {
        $rows = $this->db
            ->order_by('os_id', 'DESC')
            ->order_by('type', 'ASC')
            ->get('checklists')
            ->result_array();

        return array_map([$this, 'normalizeRow'], $rows);
    }

    public function getById($id)
    {
        $row = $this->db
            ->where('id', $id)
            ->get('checklists')
            ->row_array();

        return $row ? $this->normalizeRow($row) : $row;
    }

    public function getByOsId($os_id)
    {
        $rows = $this->db
            ->where('os_id', $os_id)
            ->order_by('created_at', 'ASC')
            ->get('checklists')
            ->result_array();

        return array_map([$this, 'normalizeRow'], $rows);
    }

    public function getByOsAndType($os_id, $type)
    {
        $row = $this->db
            ->where('os_id', $os_id)
            ->where('type', $type)
            ->get('checklists')
            ->row_array();

        return $row ? $this->normalizeRow($row) : $row;
    }

    public function getNextOsId()
    {
        $row = $this->db->select_max('os_id')->get('checklists')->row();
        return ($row && $row->os_id) ? ($row->os_id + 1) : 1;
    }

    public function saveChecklist($data)
    {
        $defectDiagram = self::sanitizePatternDataUri($data['defect_diagram'] ?? '');
        $passwordPattern = self::sanitizePatternDataUri($data['password_pattern'] ?? '');
        $passwordText = mb_substr(trim((string) ($data['password_text'] ?? '')), 0, 255);
        $hasClientSig = array_key_exists('client_signature', $data);
        $hasTechSig = array_key_exists('technician_signature', $data);
        $clientSignature = $hasClientSig ? self::sanitizePatternDataUri($data['client_signature']) : '';
        $techSignature = $hasTechSig ? self::sanitizePatternDataUri($data['technician_signature']) : '';

        $physical_state = json_encode([
            'tela_trincada' => $data['tela_trincada'] ?? 0,
            'tampa_trincada' => $data['tampa_trincada'] ?? 0,
            'arranhoes' => $data['arranhoes'] ?? 0,
            'liquido' => $data['liquido'] ?? 0,
            'defect_diagram' => $defectDiagram,
        ]);

        $tests = json_encode($data['tests'] ?? []);

        $budgets = [];
        if (! empty($data['budget_method']) && is_array($data['budget_method'])) {
            foreach ($data['budget_method'] as $index => $method) {
                $amount = trim($data['budget_amount'][$index] ?? '');
                $obs = trim($data['budget_obs'][$index] ?? '');
                if (! empty(trim($method)) || ! empty($amount)) {
                    $budgets[] = [
                        'method' => trim($method),
                        'amount' => $amount,
                        'obs' => $obs,
                    ];
                }
            }
        }
        $budgets_json = json_encode($budgets);
        $return_status = $data['return_status'] ?? null;
        $old_os_id = ! empty($data['original_os_id']) ? $data['original_os_id'] : null;

        if (! empty($data['id'])) {
            $updateData = [
                'os_id' => $data['os_id'],
                'client_name' => $data['client_name'] ?? '',
                'contact' => $data['contact'] ?? '',
                'device_model' => $data['device_model'] ?? '',
                'password_pattern' => $passwordPattern,
                'password_text' => $passwordText,
                'imei_entry' => $data['imei_entry'] ?? '',
                'budgets' => $budgets_json,
                'physical_state' => $physical_state,
                'battery_health' => $data['battery_health'] ?? '',
                'tests' => $tests,
                'observations' => $data['observations'] ?? '',
            ];
            if ($return_status !== null) {
                $updateData['return_status'] = $return_status;
            }
            if ($hasClientSig) {
                $updateData['client_signature'] = $clientSignature;
            }
            if ($hasTechSig) {
                $updateData['technician_signature'] = $techSignature;
            }

            $this->db->where('id', $data['id'])->update('checklists', $updateData);
            $savedId = $data['id'];
        } else {
            $insertData = [
                'os_id' => $data['os_id'],
                'type' => $data['type'],
                'client_name' => $data['client_name'] ?? '',
                'contact' => $data['contact'] ?? '',
                'device_model' => $data['device_model'] ?? '',
                'password_pattern' => $passwordPattern,
                'password_text' => $passwordText,
                'imei_entry' => $data['imei_entry'] ?? '',
                'budgets' => $budgets_json,
                'physical_state' => $physical_state,
                'battery_health' => $data['battery_health'] ?? '',
                'tests' => $tests,
                'return_status' => $return_status,
                'observations' => $data['observations'] ?? '',
                'client_signature' => $hasClientSig ? $clientSignature : '',
                'technician_signature' => $hasTechSig ? $techSignature : '',
                'created_at' => date('Y-m-d H:i:s'),
            ];

            $this->db->insert('checklists', $insertData);
            $savedId = $this->db->insert_id();
        }

        // Sincronização bidirecional entre Entrada e Saída da mesma OS (Lógica 3.0 incluindo observações dos testes)
        if (! empty($data['os_id']) && ! empty($data['type'])) {
            $target_type = ($data['type'] == 'entrada') ? 'saida' : 'entrada';
            $search_os_id = $old_os_id ? $old_os_id : $data['os_id'];

            $counterRow = $this->getByOsAndType($search_os_id, $target_type);

            $syncData = [
                'os_id' => $data['os_id'],
                'client_name' => $data['client_name'] ?? '',
                'contact' => $data['contact'] ?? '',
                'device_model' => $data['device_model'] ?? '',
                'password_pattern' => $passwordPattern,
                'password_text' => $passwordText,
                'imei_entry' => $data['imei_entry'] ?? '',
                'budgets' => $budgets_json,
                'battery_health' => $data['battery_health'] ?? '',
                'observations' => $data['observations'] ?? '',
            ];

            if ($counterRow && isset($counterRow['tests'])) {
                $counter_tests = json_decode($counterRow['tests'], true) ?: [];
                $current_tests = $data['tests'] ?? [];

                foreach ($current_tests as $key => $testData) {
                    if (! isset($counter_tests[$key])) {
                        $counter_tests[$key] = ['status' => 'não verificado', 'obs' => ''];
                    } elseif (! is_array($counter_tests[$key])) {
                        $counter_tests[$key] = ['status' => $counter_tests[$key], 'obs' => ''];
                    }
                    if (is_array($testData)) {
                        $counter_tests[$key]['obs'] = $testData['obs'] ?? '';
                    }
                }
                $syncData['tests'] = json_encode($counter_tests);
            }

            $this->db
                ->where('os_id', $search_os_id)
                ->where('type', $target_type)
                ->update('checklists', $syncData);
        }

        // Sincroniza Modelo do Aparelho com o cabeçalho da O.S. quando preenchido no Checklist
        $osId = (int) ($data['os_id'] ?? 0);
        $deviceModelSync = trim((string) ($data['device_model'] ?? ''));
        if ($osId > 0 && $deviceModelSync !== '' && $this->db->table_exists('os')) {
            $ci = &get_instance();
            $ci->load->model('os_model');
            $ci->os_model->ensureModeloAparelhoColumn();
            $this->db->where('idOs', $osId)->update('os', ['modelo_aparelho' => mb_substr($deviceModelSync, 0, 255)]);
        }

        // Sincroniza o contato (WhatsApp/Telefone) e/ou nome do cliente diretamente com o cadastro de Clientes do MapOS
        $contact = trim($data['contact'] ?? '');
        $clientName = trim($data['client_name'] ?? '');

        if ($osId > 0 && ($contact !== '' || $clientName !== '')) {
            $osRow = $this->db->select('clientes_id')->where('idOs', $osId)->limit(1)->get('os')->row();
            $targetClientId = ($osRow && ! empty($osRow->clientes_id)) ? (int) $osRow->clientes_id : 0;

            if ($targetClientId > 0) {
                $cliRow = $this->db->where('idClientes', $targetClientId)->limit(1)->get('clientes')->row();
                if ($cliRow) {
                    // Se a OS estava em Consumidor Final mas um nome específico foi informado no Checklist, vincula/cria o cliente
                    if (mb_strtolower(trim($cliRow->nomeCliente)) === 'consumidor final' && $clientName !== '' && mb_strtolower($clientName) !== 'consumidor final') {
                        $existingCli = $this->db->where('nomeCliente', $clientName)->limit(1)->get('clientes')->row();
                        if ($existingCli) {
                            $targetClientId = (int) $existingCli->idClientes;
                        } else {
                            $newCli = [
                                'nomeCliente' => $clientName,
                                'contato' => $clientName,
                                'pessoa_fisica' => 1,
                                'documento' => '',
                                'telefone' => $contact,
                                'celular' => $contact,
                                'email' => '',
                                'senha' => password_hash(uniqid(), PASSWORD_DEFAULT),
                                'rua' => '',
                                'numero' => '',
                                'bairro' => '',
                                'cidade' => '',
                                'estado' => '',
                                'cep' => '',
                                'complemento' => '',
                                'fornecedor' => 0,
                                'dataCadastro' => date('Y-m-d'),
                            ];
                            $this->db->insert('clientes', $newCli);
                            $targetClientId = (int) $this->db->insert_id();
                        }
                        $this->db->where('idOs', $osId)->update('os', ['clientes_id' => $targetClientId]);
                    }

                    if ($contact !== '') {
                        $updateCli = ['celular' => $contact];
                        if (empty($cliRow->telefone)) {
                            $updateCli['telefone'] = $contact;
                        }
                        $this->db->where('idClientes', $targetClientId)->update('clientes', $updateCli);
                    }
                }
            } elseif ($clientName !== '') {
                $existingCli = $this->db->where('nomeCliente', $clientName)->limit(1)->get('clientes')->row();
                if ($existingCli) {
                    $updateCli = [];
                    if ($contact !== '') {
                        $updateCli['celular'] = $contact;
                        if (empty($existingCli->telefone)) {
                            $updateCli['telefone'] = $contact;
                        }
                    }
                    if (! empty($updateCli)) {
                        $this->db->where('idClientes', $existingCli->idClientes)->update('clientes', $updateCli);
                    }
                }
            }
        }

        return $savedId;
    }

    public function deleteByIdOrOs($id)
    {
        $row = $this->getById($id);
        if ($row && ! empty($row['os_id'])) {
            $this->db->where('os_id', $row['os_id'])->delete('checklists');
            return $row['os_id'];
        }
        return false;
    }

    public function deleteByOsId($os_id)
    {
        return $this->db->where('os_id', $os_id)->delete('checklists');
    }
}
