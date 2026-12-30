<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Agenda_model extends CI_Model
{
    /** @var bool */
    private static $schemaVerified = false;

    /** @var string */
    private $timezone = 'America/Sao_Paulo';

    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
    }

    /**
     * Garante automaticamente tabelas e colunas da Agenda com Fluxos (executa DDL apenas na primeira carga)
     */
    public function ensureSchema()
    {
        if (self::$schemaVerified) {
            return;
        }

        $CI = &get_instance();
        if (isset($CI->data['configuration']['agenda_schema_v6']) && $CI->data['configuration']['agenda_schema_v6'] === '1') {
            self::$schemaVerified = true;
            return;
        }

        if ($this->db->table_exists('agenda_fluxos')
            && $this->db->table_exists('agenda_eventos')
            && $this->db->table_exists('agenda_eventos_excecoes')
            && $this->db->table_exists('agenda_usuario_preferencias')
            && $this->db->table_exists('configuracoes')
        ) {
            $jaInstalado = $this->db->where('config', 'agenda_schema_v6')->where('valor', '1')->count_all_results('configuracoes');
            if ($jaInstalado > 0) {
                self::$schemaVerified = true;
                return;
            }
        }

        // 1. Colunas opcionais de agendamento com hora na tabela os
        if ($this->db->table_exists('os')) {
            $osFields = $this->db->list_fields('os');
            if (! in_array('agendamento_inicio', $osFields)) {
                $this->db->query("ALTER TABLE `os` ADD COLUMN `agendamento_inicio` DATETIME DEFAULT NULL AFTER `dataFinal`");
            }
            if (! in_array('agendamento_fim', $osFields)) {
                $this->db->query("ALTER TABLE `os` ADD COLUMN `agendamento_fim` DATETIME DEFAULT NULL AFTER `agendamento_inicio`");
            }
            if (! in_array('agendamento_obs', $osFields)) {
                $this->db->query("ALTER TABLE `os` ADD COLUMN `agendamento_obs` VARCHAR(255) DEFAULT NULL AFTER `agendamento_fim`");
            }
            if (! in_array('agendamento_concluido', $osFields)) {
                $this->db->query("ALTER TABLE `os` ADD COLUMN `agendamento_concluido` TINYINT(1) NOT NULL DEFAULT 0 AFTER `agendamento_obs`");
            }
            if (! in_array('agendamento_concluido_em', $osFields)) {
                $this->db->query("ALTER TABLE `os` ADD COLUMN `agendamento_concluido_em` DATETIME DEFAULT NULL AFTER `agendamento_concluido`");
            }
            $idxQuery = $this->db->query("SHOW INDEX FROM `os` WHERE Key_name = 'idx_os_agendamento'");
            if ($idxQuery && $idxQuery->num_rows() === 0) {
                $this->db->query("ALTER TABLE `os` ADD INDEX `idx_os_agendamento` (`agendamento_inicio`, `agendamento_fim`)");
            }
        }

        // 2. Tabela de Fluxos
        $this->db->query("CREATE TABLE IF NOT EXISTS `agenda_fluxos` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `slug` VARCHAR(60) DEFAULT NULL,
            `nome` VARCHAR(120) NOT NULL,
            `descricao` VARCHAR(255) DEFAULT NULL,
            `cor` VARCHAR(20) NOT NULL DEFAULT '#0ea5e9',
            `icone` VARCHAR(50) NOT NULL DEFAULT 'bx-calendar-event',
            `tipo_rotulo` ENUM('padrao', 'permanencia') NOT NULL DEFAULT 'padrao',
            `origem` ENUM('sistema_os', 'manual', 'ics_externo') NOT NULL DEFAULT 'manual',
            `ics_url` TEXT DEFAULT NULL,
            `ics_token` VARCHAR(64) NOT NULL,
            `ics_ultima_sync` DATETIME DEFAULT NULL,
            `ativo` TINYINT(1) NOT NULL DEFAULT 1,
            `visivel_padrao` TINYINT(1) NOT NULL DEFAULT 1,
            `permite_concluir` TINYINT(1) NOT NULL DEFAULT 1,
            `ordem` INT NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_origem_ativo` (`origem`, `ativo`),
            UNIQUE KEY `uk_ics_token` (`ics_token`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $flFields = $this->db->list_fields('agenda_fluxos');
        if (! in_array('permite_concluir', $flFields)) {
            $this->db->query("ALTER TABLE `agenda_fluxos` ADD COLUMN `permite_concluir` TINYINT(1) NOT NULL DEFAULT 1 AFTER `visivel_padrao`");
            $this->db->where('tipo_rotulo', 'permanencia')->update('agenda_fluxos', ['permite_concluir' => 0]);
        }

        // 3. Tabela de Eventos dos Fluxos
        $this->db->query("CREATE TABLE IF NOT EXISTS `agenda_eventos` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `fluxo_id` INT NOT NULL,
            `os_id` INT DEFAULT NULL,
            `titulo` VARCHAR(180) NOT NULL,
            `local_ou_veiculo` VARCHAR(150) DEFAULT NULL,
            `descricao` TEXT DEFAULT NULL,
            `cor_custom` VARCHAR(20) DEFAULT NULL,
            `data_inicio` DATE NOT NULL,
            `hora_inicio` TIME NOT NULL,
            `data_fim` DATE NOT NULL,
            `hora_fim` TIME NOT NULL,
            `dia_inteiro` TINYINT(1) NOT NULL DEFAULT 0,
            `recorrencia_tipo` ENUM('nenhuma', 'diaria', 'semanal', 'mensal_dias') NOT NULL DEFAULT 'nenhuma',
            `recorrencia_intervalo` INT NOT NULL DEFAULT 1,
            `recorrencia_dias_semana` VARCHAR(30) DEFAULT NULL,
            `recorrencia_dias_mes` VARCHAR(120) DEFAULT NULL,
            `recorrencia_fim` DATE DEFAULT NULL,
            `uid_externo` VARCHAR(190) DEFAULT NULL,
            `concluido` TINYINT(1) NOT NULL DEFAULT 0,
            `concluido_em` DATETIME DEFAULT NULL,
            `criado_por` INT DEFAULT NULL,
            `ativo` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_fluxo_ativo` (`fluxo_id`, `ativo`),
            INDEX `idx_ev_os_id` (`os_id`),
            INDEX `idx_datas` (`data_inicio`, `recorrencia_tipo`),
            INDEX `idx_uid_ext` (`uid_externo`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $evFields = $this->db->list_fields('agenda_eventos');
        if (! in_array('os_id', $evFields)) {
            $this->db->query("ALTER TABLE `agenda_eventos` ADD COLUMN `os_id` INT DEFAULT NULL AFTER `fluxo_id`");
        }
        $idxOsEv = $this->db->query("SHOW INDEX FROM `agenda_eventos` WHERE Key_name = 'idx_ev_os_id'");
        if ($idxOsEv && $idxOsEv->num_rows() === 0) {
            $this->db->query("ALTER TABLE `agenda_eventos` ADD INDEX `idx_ev_os_id` (`os_id`)");
        }
        if (! in_array('concluido', $evFields)) {
            $this->db->query("ALTER TABLE `agenda_eventos` ADD COLUMN `concluido` TINYINT(1) NOT NULL DEFAULT 0 AFTER `uid_externo`");
        }
        if (! in_array('concluido_em', $evFields)) {
            $this->db->query("ALTER TABLE `agenda_eventos` ADD COLUMN `concluido_em` DATETIME DEFAULT NULL AFTER `concluido`");
        }

        // 4. Tabela de Exceções (edição ou cancelamento de um dia único em séries recorrentes)
        $this->db->query("CREATE TABLE IF NOT EXISTS `agenda_eventos_excecoes` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `evento_id` INT NOT NULL,
            `data_original` DATE NOT NULL,
            `cancelado` TINYINT(1) NOT NULL DEFAULT 0,
            `concluido` TINYINT(1) NOT NULL DEFAULT 0,
            `concluido_em` DATETIME DEFAULT NULL,
            `novo_titulo` VARCHAR(180) DEFAULT NULL,
            `nova_data_inicio` DATE DEFAULT NULL,
            `nova_hora_inicio` TIME DEFAULT NULL,
            `nova_data_fim` DATE DEFAULT NULL,
            `nova_hora_fim` TIME DEFAULT NULL,
            `nova_observacao` VARCHAR(255) DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uk_evento_data` (`evento_id`, `data_original`),
            INDEX `idx_nova_data` (`nova_data_inicio`, `nova_data_fim`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $exFields = $this->db->list_fields('agenda_eventos_excecoes');
        if (! in_array('concluido', $exFields)) {
            $this->db->query("ALTER TABLE `agenda_eventos_excecoes` ADD COLUMN `concluido` TINYINT(1) NOT NULL DEFAULT 0 AFTER `cancelado`");
        }
        if (! in_array('concluido_em', $exFields)) {
            $this->db->query("ALTER TABLE `agenda_eventos_excecoes` ADD COLUMN `concluido_em` DATETIME DEFAULT NULL AFTER `concluido`");
        }

        // 5. Seed / migração do fluxo principal unificado: Agenda Geral & O.S.
        $fluxoOs = $this->db->where('origem', 'sistema_os')->order_by('id', 'ASC')->limit(1)->get('agenda_fluxos')->row();
        if (! $fluxoOs) {
            $this->db->insert('agenda_fluxos', [
                'slug' => 'ordens_servico',
                'nome' => 'Agenda Geral & O.S.',
                'descricao' => 'Agenda geral, compromissos avulsos e Ordens de Serviço agendadas.',
                'cor' => '#436eee',
                'icone' => 'bx-calendar-check',
                'tipo_rotulo' => 'padrao',
                'origem' => 'sistema_os',
                'ics_token' => $this->gerarTokenSeguro(),
                'ativo' => 1,
                'visivel_padrao' => 1,
                'ordem' => 1,
            ]);
            $fluxoOs = $this->db->where('id', (int) $this->db->insert_id())->limit(1)->get('agenda_fluxos')->row();
        } else {
            $updOsFlow = [];
            if ($fluxoOs->nome === 'Ordens de Serviço') {
                $updOsFlow['nome'] = 'Agenda Geral & O.S.';
                $updOsFlow['descricao'] = 'Agenda geral, compromissos avulsos e Ordens de Serviço agendadas.';
            }
            if ($fluxoOs->icone === 'bx-wrench') {
                $updOsFlow['icone'] = 'bx-calendar-check';
            }
            if (! empty($updOsFlow)) {
                $this->db->where('id', (int) $fluxoOs->id)->update('agenda_fluxos', $updOsFlow);
            }
        }

        // Unifica eventos do antigo fluxo separado "agenda_geral" para o fluxo principal "Agenda Geral & O.S."
        $fluxoGeral = $this->db->where('slug', 'agenda_geral')->limit(1)->get('agenda_fluxos')->row();
        if ($fluxoGeral && $fluxoOs && (int) $fluxoGeral->id !== (int) $fluxoOs->id) {
            $this->db->where('fluxo_id', (int) $fluxoGeral->id)->update('agenda_eventos', [
                'fluxo_id' => (int) $fluxoOs->id,
            ]);
            $this->db->where('id', (int) $fluxoGeral->id)->delete('agenda_fluxos');
        }

        // 6. Configurações de token mestre e flag de versão do schema
        if ($this->db->table_exists('configuracoes')) {
            $colQuery = $this->db->query("SHOW COLUMNS FROM `configuracoes` LIKE 'config'");
            if ($colQuery && ($colRow = $colQuery->row())) {
                if (preg_match('/varchar\((\d+)\)/i', (string) $colRow->Type, $m) && (int) $m[1] < 60) {
                    $this->db->query("ALTER TABLE `configuracoes` MODIFY COLUMN `config` VARCHAR(60) NOT NULL");
                }
            }

            $masterExists = $this->db->where('config', 'agenda_ics_master_token')->count_all_results('configuracoes');
            if ($masterExists === 0) {
                $this->db->insert('configuracoes', [
                    'config' => 'agenda_ics_master_token',
                    'valor' => $this->gerarTokenSeguro(),
                ]);
            }

            foreach (['agenda_schema_v1', 'agenda_schema_v2', 'agenda_schema_v3', 'agenda_schema_v4', 'agenda_schema_v5', 'agenda_schema_v6'] as $cfgVer) {
                $schemaFlag = $this->db->where('config', $cfgVer)->count_all_results('configuracoes');
                if ($schemaFlag === 0) {
                    $this->db->insert('configuracoes', [
                        'config' => $cfgVer,
                        'valor' => '1',
                    ]);
                } else {
                    $this->db->where('config', $cfgVer)->update('configuracoes', ['valor' => '1']);
                }
            }
        }

        // 7. Preferências persistentes da Agenda por usuário (ordem das pílulas, modo, filtros)
        $this->db->query("CREATE TABLE IF NOT EXISTS `agenda_usuario_preferencias` (
            `usuario_id` INT(11) NOT NULL,
            `fluxo_ordem` TEXT NULL DEFAULT NULL,
            `view_mode` VARCHAR(10) NOT NULL DEFAULT 'dia',
            `selected_fluxo_id` INT(11) NULL DEFAULT NULL,
            `status_os` VARCHAR(60) NOT NULL DEFAULT '',
            `tecnico_id` INT(11) NOT NULL DEFAULT 0,
            `live_lock` TINYINT(1) NOT NULL DEFAULT 1,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`usuario_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        self::$schemaVerified = true;
    }

    public function gerarTokenSeguro($bytes = 16)
    {
        try {
            return bin2hex(random_bytes($bytes));
        } catch (Exception $e) {
            return sha1(uniqid('af_', true) . mt_rand());
        }
    }

    public function getMasterToken()
    {
        $row = $this->db->where('config', 'agenda_ics_master_token')->get('configuracoes')->row();
        if ($row && ! empty($row->valor)) {
            return (string) $row->valor;
        }
        $token = $this->gerarTokenSeguro();
        if ($row) {
            $this->db->where('config', 'agenda_ics_master_token')->update('configuracoes', ['valor' => $token]);
        } else {
            $this->db->insert('configuracoes', ['config' => 'agenda_ics_master_token', 'valor' => $token]);
        }

        return $token;
    }

    public function getFluxos($apenasAtivos = false)
    {
        if ($apenasAtivos) {
            $this->db->where('ativo', 1);
        }
        $this->db->order_by("CASE WHEN origem = 'sistema_os' THEN 0 ELSE 1 END", '', false);
        $this->db->order_by('ordem', 'ASC');
        $this->db->order_by('id', 'ASC');

        return $this->db->get('agenda_fluxos')->result();
    }

    public function getFluxoById($id)
    {
        return $this->db->where('id', (int) $id)->limit(1)->get('agenda_fluxos')->row();
    }

    public function getFluxoByToken($token)
    {
        $token = trim((string) $token);
        if ($token === '') {
            return null;
        }

        return $this->db->where('ics_token', $token)->limit(1)->get('agenda_fluxos')->row();
    }

    public function getFluxoSistemaOs()
    {
        return $this->db->where('origem', 'sistema_os')->limit(1)->get('agenda_fluxos')->row();
    }

    public function getPreferenciasUsuario($usuarioId): array
    {
        $padrao = [
            'has_saved' => false,
            'fluxo_ordem' => [],
            'view_mode' => 'dia',
            'selected_fluxo_id' => null,
            'status_os' => '',
            'tecnico_id' => 0,
            'live_lock' => true,
        ];

        $uid = (int) $usuarioId;
        if ($uid <= 0 || ! $this->db->table_exists('agenda_usuario_preferencias')) {
            return $padrao;
        }

        $row = $this->db->where('usuario_id', $uid)->limit(1)->get('agenda_usuario_preferencias')->row();
        if (! $row) {
            return $padrao;
        }

        $ordemIds = [];
        if (! empty($row->fluxo_ordem)) {
            $decoded = json_decode((string) $row->fluxo_ordem, true);
            if (is_array($decoded)) {
                $ordemIds = array_values(array_unique(array_filter(array_map('intval', $decoded), static function ($v) {
                    return $v > 0;
                })));
            }
        }

        $viewMode = ($row->view_mode ?? 'dia') === 'mes' ? 'mes' : 'dia';
        $selFluxo = ! empty($row->selected_fluxo_id) ? (int) $row->selected_fluxo_id : null;

        return [
            'has_saved' => true,
            'fluxo_ordem' => $ordemIds,
            'view_mode' => $viewMode,
            'selected_fluxo_id' => $selFluxo,
            'status_os' => trim((string) ($row->status_os ?? '')),
            'tecnico_id' => max(0, (int) ($row->tecnico_id ?? 0)),
            'live_lock' => ! isset($row->live_lock) || (int) $row->live_lock === 1,
        ];
    }

    public function salvarPreferenciasUsuario($usuarioId, array $dados): array
    {
        $uid = (int) $usuarioId;
        if ($uid <= 0 || ! $this->db->table_exists('agenda_usuario_preferencias')) {
            return ['success' => false, 'prefs' => $this->getPreferenciasUsuario(0)];
        }

        $atual = $this->db->where('usuario_id', $uid)->limit(1)->get('agenda_usuario_preferencias')->row();
        $payload = [
            'usuario_id' => $uid,
            'fluxo_ordem' => $atual ? ($atual->fluxo_ordem ?? null) : null,
            'view_mode' => $atual && ($atual->view_mode ?? '') === 'mes' ? 'mes' : 'dia',
            'selected_fluxo_id' => ($atual && ! empty($atual->selected_fluxo_id)) ? (int) $atual->selected_fluxo_id : null,
            'status_os' => $atual ? trim((string) ($atual->status_os ?? '')) : '',
            'tecnico_id' => $atual ? max(0, (int) ($atual->tecnico_id ?? 0)) : 0,
            'live_lock' => ($atual && isset($atual->live_lock)) ? ((int) $atual->live_lock ? 1 : 0) : 1,
        ];

        if (array_key_exists('fluxo_ordem', $dados)) {
            $ordemRaw = $dados['fluxo_ordem'];
            if (is_string($ordemRaw)) {
                $decoded = json_decode($ordemRaw, true);
                if (is_array($decoded)) {
                    $ordemRaw = $decoded;
                } elseif (trim($ordemRaw) !== '') {
                    $ordemRaw = explode(',', $ordemRaw);
                } else {
                    $ordemRaw = [];
                }
            }
            $ordemClean = [];
            if (is_array($ordemRaw)) {
                $ordemClean = array_values(array_unique(array_filter(array_map('intval', $ordemRaw), static function ($v) {
                    return $v > 0;
                })));
            }
            $payload['fluxo_ordem'] = ! empty($ordemClean) ? json_encode($ordemClean) : null;
        }

        if (array_key_exists('view_mode', $dados)) {
            $payload['view_mode'] = ($dados['view_mode'] === 'dia') ? 'dia' : 'mes';
        }

        if (array_key_exists('selected_fluxo_id', $dados)) {
            $sel = (int) $dados['selected_fluxo_id'];
            $payload['selected_fluxo_id'] = $sel > 0 ? $sel : null;
        }

        if (array_key_exists('status_os', $dados)) {
            $payload['status_os'] = mb_substr(trim(strip_tags((string) $dados['status_os'])), 0, 60);
        }

        if (array_key_exists('tecnico_id', $dados)) {
            $payload['tecnico_id'] = max(0, (int) $dados['tecnico_id']);
        }

        if (array_key_exists('live_lock', $dados)) {
            $liveVal = $dados['live_lock'];
            $payload['live_lock'] = ($liveVal === true || $liveVal === 1 || $liveVal === '1' || $liveVal === 'true') ? 1 : 0;
        }

        if ($atual) {
            unset($payload['usuario_id']);
            $this->db->where('usuario_id', $uid)->update('agenda_usuario_preferencias', $payload);
        } else {
            $this->db->insert('agenda_usuario_preferencias', $payload);
        }

        return [
            'success' => true,
            'prefs' => $this->getPreferenciasUsuario($uid),
        ];
    }

    public function ordenarFluxosPorPreferencia(array $fluxos, array $prefs): array
    {
        $ordem = ! empty($prefs['fluxo_ordem']) && is_array($prefs['fluxo_ordem']) ? $prefs['fluxo_ordem'] : [];
        if (empty($ordem) || count($fluxos) <= 1) {
            return array_values($fluxos);
        }

        $posicoes = array_flip(array_map('intval', $ordem));
        $indexed = [];
        foreach (array_values($fluxos) as $origIdx => $fl) {
            $indexed[] = [
                'origIdx' => $origIdx,
                'pos' => $posicoes[(int) ($fl->id ?? 0)] ?? (100000 + $origIdx),
                'fluxo' => $fl,
            ];
        }

        usort($indexed, static function ($a, $b) {
            if ($a['pos'] === $b['pos']) {
                return $a['origIdx'] <=> $b['origIdx'];
            }

            return $a['pos'] <=> $b['pos'];
        });

        return array_map(static function ($entry) {
            return $entry['fluxo'];
        }, $indexed);
    }

    public function getTecnicosAtivos()
    {
        return $this->db->select('idUsuarios, nome')
            ->from('usuarios')
            ->where('situacao', 1)
            ->order_by('nome', 'ASC')
            ->get()
            ->result();
    }

    public function salvarFluxo(array $dados, $id = null)
    {
        $nome = trim((string) ($dados['nome'] ?? ''));
        if ($nome === '') {
            return ['success' => false, 'message' => 'Informe o nome do fluxo.'];
        }

        $cor = trim((string) ($dados['cor'] ?? '#0ea5e9'));
        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $cor)) {
            $cor = '#0ea5e9';
        }

        $icone = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($dados['icone'] ?? 'bx-calendar-event'));
        if ($icone === '') {
            $icone = 'bx-calendar-event';
        }

        $tipoRotulo = ($dados['tipo_rotulo'] ?? 'padrao') === 'permanencia' ? 'permanencia' : 'padrao';
        $descricao = trim((string) ($dados['descricao'] ?? ''));
        $icsUrl = trim((string) ($dados['ics_url'] ?? ''));
        $visivelPadrao = isset($dados['visivel_padrao']) ? ((int) $dados['visivel_padrao'] ? 1 : 0) : 1;
        $permiteConcluir = array_key_exists('permite_concluir', $dados) && $dados['permite_concluir'] !== null
            ? ((int) $dados['permite_concluir'] ? 1 : 0)
            : ($tipoRotulo === 'permanencia' ? 0 : 1);
        $ativo = isset($dados['ativo']) ? ((int) $dados['ativo'] ? 1 : 0) : 1;
        $ordem = isset($dados['ordem']) ? (int) $dados['ordem'] : 10;

        if ($id) {
            $atual = $this->getFluxoById($id);
            if (! $atual) {
                return ['success' => false, 'message' => 'Fluxo não encontrado.'];
            }

            $payload = [
                'nome' => $nome,
                'descricao' => $descricao !== '' ? $descricao : null,
                'cor' => $cor,
                'icone' => $icone,
                'visivel_padrao' => $visivelPadrao,
                'permite_concluir' => $permiteConcluir,
                'ordem' => $ordem,
            ];

            if ($atual->origem !== 'sistema_os') {
                $payload['tipo_rotulo'] = $tipoRotulo;
                $payload['ativo'] = $ativo;
                $origemPost = $dados['origem'] ?? $atual->origem;
                $payload['origem'] = ($origemPost === 'ics_externo' || $icsUrl !== '') ? 'ics_externo' : 'manual';
                $payload['ics_url'] = $icsUrl !== '' ? $icsUrl : null;
            }

            $this->db->where('id', (int) $id)->update('agenda_fluxos', $payload);
            $fluxoSalvo = $this->getFluxoById($id);

            return ['success' => true, 'id' => (int) $id, 'fluxo' => $fluxoSalvo];
        }

        $origem = ($dados['origem'] ?? 'manual') === 'ics_externo' || $icsUrl !== '' ? 'ics_externo' : 'manual';
        $slug = $this->gerarSlug($nome);

        $payload = [
            'slug' => $slug,
            'nome' => $nome,
            'descricao' => $descricao !== '' ? $descricao : null,
            'cor' => $cor,
            'icone' => $icone,
            'tipo_rotulo' => $tipoRotulo,
            'origem' => $origem,
            'ics_url' => $icsUrl !== '' ? $icsUrl : null,
            'ics_token' => $this->gerarTokenSeguro(),
            'ativo' => $ativo,
            'visivel_padrao' => $visivelPadrao,
            'permite_concluir' => $permiteConcluir,
            'ordem' => $ordem,
        ];

        $this->db->insert('agenda_fluxos', $payload);
        $newId = (int) $this->db->insert_id();

        return ['success' => true, 'id' => $newId, 'fluxo' => $this->getFluxoById($newId)];
    }

    public function excluirFluxo($id)
    {
        $fluxo = $this->getFluxoById($id);
        if (! $fluxo) {
            return ['success' => false, 'message' => 'Fluxo não encontrado.'];
        }
        if ($fluxo->origem === 'sistema_os') {
            return ['success' => false, 'message' => 'O fluxo principal Agenda Geral & O.S. não pode ser excluído.'];
        }

        $eventos = $this->db->select('id')->where('fluxo_id', (int) $id)->get('agenda_eventos')->result();
        if (! empty($eventos)) {
            $eventoIds = array_map(function ($ev) {
                return (int) $ev->id;
            }, $eventos);
            $this->db->where_in('evento_id', $eventoIds)->delete('agenda_eventos_excecoes');
        }
        $this->db->where('fluxo_id', (int) $id)->delete('agenda_eventos');
        $this->db->where('id', (int) $id)->delete('agenda_fluxos');

        return ['success' => true];
    }

    public function getEventoById($id)
    {
        return $this->db->select('agenda_eventos.*, agenda_fluxos.nome AS fluxo_nome, agenda_fluxos.cor AS fluxo_cor, agenda_fluxos.icone AS fluxo_icone, agenda_fluxos.tipo_rotulo')
            ->from('agenda_eventos')
            ->join('agenda_fluxos', 'agenda_fluxos.id = agenda_eventos.fluxo_id', 'inner')
            ->where('agenda_eventos.id', (int) $id)
            ->limit(1)
            ->get()
            ->row();
    }

    public function salvarEvento(array $dados, $id = null)
    {
        $fluxoId = (int) ($dados['fluxo_id'] ?? 0);
        $fluxo = $this->getFluxoById($fluxoId);
        if (! $fluxo) {
            return ['success' => false, 'message' => 'Selecione um fluxo válido para este agendamento.'];
        }

        $titulo = trim((string) ($dados['titulo'] ?? ''));
        if ($titulo === '') {
            return ['success' => false, 'message' => 'Informe um título para o agendamento.'];
        }

        $dataInicio = $this->normalizarDataSql($dados['data_inicio'] ?? '');
        $dataFim = $this->normalizarDataSql($dados['data_fim'] ?? $dataInicio);
        if (! $dataInicio) {
            return ['success' => false, 'message' => 'Informe uma data inicial válida.'];
        }
        if (! $dataFim || $dataFim < $dataInicio) {
            $dataFim = $dataInicio;
        }

        $diaInteiro = ! empty($dados['dia_inteiro']) ? 1 : 0;
        $horaInicio = $diaInteiro ? '00:00:00' : $this->normalizarHoraSql($dados['hora_inicio'] ?? '09:00');
        $horaFim = $diaInteiro ? '23:59:59' : $this->normalizarHoraSql($dados['hora_fim'] ?? '10:00');

        if (! $diaInteiro && $dataInicio === $dataFim && $horaFim <= $horaInicio) {
            return ['success' => false, 'message' => 'O horário de saída/término deve ser posterior ao horário de chegada/início.'];
        }

        $recTipo = $dados['recorrencia_tipo'] ?? 'nenhuma';
        if (! in_array($recTipo, ['nenhuma', 'diaria', 'semanal', 'mensal_dias'], true)) {
            $recTipo = 'nenhuma';
        }

        $recIntervalo = max(1, (int) ($dados['recorrencia_intervalo'] ?? 1));
        $recFim = $this->normalizarDataSql($dados['recorrencia_fim'] ?? '');
        if ($recFim && $recFim < $dataInicio) {
            $recFim = $dataInicio;
        }

        $diasSemana = $this->sanitizarListaInteiros($dados['recorrencia_dias_semana'] ?? '', 0, 6);
        if ($recTipo === 'semanal' && $diasSemana === '') {
            $ts = strtotime($dataInicio . ' 12:00:00');
            $diasSemana = (string) ((int) date('w', $ts));
        }

        $diasMes = $this->sanitizarListaInteiros($dados['recorrencia_dias_mes'] ?? '', 1, 31);
        if ($recTipo === 'mensal_dias' && $diasMes === '') {
            $ts = strtotime($dataInicio . ' 12:00:00');
            $diasMes = (string) ((int) date('j', $ts));
        }

        $corCustom = trim((string) ($dados['cor_custom'] ?? ''));
        if ($corCustom !== '' && ! preg_match('/^#[0-9a-fA-F]{6}$/', $corCustom)) {
            $corCustom = '';
        }

        $osId = ! empty($dados['os_id']) ? (int) $dados['os_id'] : null;
        if ($osId !== null && $osId <= 0) {
            $osId = null;
        }

        $payload = [
            'fluxo_id' => $fluxoId,
            'os_id' => $osId,
            'titulo' => $titulo,
            'local_ou_veiculo' => trim((string) ($dados['local_ou_veiculo'] ?? '')) ?: null,
            'descricao' => trim((string) ($dados['descricao'] ?? '')) ?: null,
            'cor_custom' => $corCustom !== '' ? $corCustom : null,
            'data_inicio' => $dataInicio,
            'hora_inicio' => $horaInicio,
            'data_fim' => $dataFim,
            'hora_fim' => $horaFim,
            'dia_inteiro' => $diaInteiro,
            'recorrencia_tipo' => $recTipo,
            'recorrencia_intervalo' => $recIntervalo,
            'recorrencia_dias_semana' => $recTipo === 'semanal' ? $diasSemana : null,
            'recorrencia_dias_mes' => $recTipo === 'mensal_dias' ? $diasMes : null,
            'recorrencia_fim' => $recTipo !== 'nenhuma' ? ($recFim ?: null) : null,
            'ativo' => 1,
        ];

        if (! empty($dados['uid_externo'])) {
            $payload['uid_externo'] = substr(trim((string) $dados['uid_externo']), 0, 190);
        }

        if ($id) {
            $existente = $this->db->where('id', (int) $id)->get('agenda_eventos')->row();
            if (! $existente) {
                return ['success' => false, 'message' => 'Agendamento não encontrado.'];
            }
            $this->db->where('id', (int) $id)->update('agenda_eventos', $payload);
            $evId = (int) $id;
        } else {
            $payload['criado_por'] = $dados['criado_por'] ?? null;
            $this->db->insert('agenda_eventos', $payload);
            $evId = (int) $this->db->insert_id();
        }

        return ['success' => true, 'id' => $evId, 'evento' => $this->getEventoById($evId)];
    }

    public function excluirEvento($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return ['success' => false, 'message' => 'Agendamento inválido.'];
        }
        $this->db->where('evento_id', $id)->delete('agenda_eventos_excecoes');
        $this->db->where('id', $id)->delete('agenda_eventos');

        return ['success' => true];
    }

    public function salvarExcecao($eventoId, $dataOriginal, array $dados)
    {
        $eventoId = (int) $eventoId;
        $evento = $this->getEventoById($eventoId);
        $dataOrigSql = $this->normalizarDataSql($dataOriginal);
        if (! $evento || ! $dataOrigSql) {
            return ['success' => false, 'message' => 'Ocorrência inválida para exceção de data.'];
        }

        $cancelado = ! empty($dados['cancelado']) ? 1 : 0;
        $novaDataIni = $this->normalizarDataSql($dados['nova_data_inicio'] ?? $dataOrigSql) ?: $dataOrigSql;
        $novaDataFim = $this->normalizarDataSql($dados['nova_data_fim'] ?? $novaDataIni) ?: $novaDataIni;
        if ($novaDataFim < $novaDataIni) {
            $novaDataFim = $novaDataIni;
        }

        $novaHoraIni = $this->normalizarHoraSql($dados['nova_hora_inicio'] ?? $evento->hora_inicio);
        $novaHoraFim = $this->normalizarHoraSql($dados['nova_hora_fim'] ?? $evento->hora_fim);

        if (! $cancelado && (int) $evento->dia_inteiro !== 1 && $novaDataIni === $novaDataFim && $novaHoraFim <= $novaHoraIni) {
            return ['success' => false, 'message' => 'O horário final deve ser maior que o inicial.'];
        }

        $payload = [
            'evento_id' => $eventoId,
            'data_original' => $dataOrigSql,
            'cancelado' => $cancelado,
            'novo_titulo' => trim((string) ($dados['novo_titulo'] ?? '')) ?: null,
            'nova_data_inicio' => $novaDataIni,
            'nova_hora_inicio' => $novaHoraIni,
            'nova_data_fim' => $novaDataFim,
            'nova_hora_fim' => $novaHoraFim,
            'nova_observacao' => trim((string) ($dados['nova_observacao'] ?? '')) ?: null,
        ];

        $existente = $this->db->where('evento_id', $eventoId)
            ->where('data_original', $dataOrigSql)
            ->get('agenda_eventos_excecoes')
            ->row();

        if ($existente) {
            $this->db->where('id', (int) $existente->id)->update('agenda_eventos_excecoes', $payload);
        } else {
            $this->db->insert('agenda_eventos_excecoes', $payload);
        }

        return ['success' => true];
    }

    public function cancelarOcorrenciaDia($eventoId, $dataOriginal)
    {
        return $this->salvarExcecao($eventoId, $dataOriginal, ['cancelado' => 1]);
    }

    public function restaurarOcorrenciaDia($eventoId, $dataOriginal)
    {
        $dataOrigSql = $this->normalizarDataSql($dataOriginal);
        if (! $dataOrigSql) {
            return ['success' => false, 'message' => 'Data inválida.'];
        }
        $this->db->where('evento_id', (int) $eventoId)
            ->where('data_original', $dataOrigSql)
            ->delete('agenda_eventos_excecoes');

        return ['success' => true];
    }

    /**
     * Lista todos os itens (Fluxos customizados + OS) expandidos no intervalo inclusivo [$startYmd, $endYmd]
     */
    public function listarItensPeriodo($startYmd, $endYmd, array $opcoes = [])
    {
        $startSql = $this->normalizarDataSql($startYmd) ?: date('Y-m-01');
        $endSql = $this->normalizarDataSql($endYmd) ?: date('Y-m-t');
        if ($endSql < $startSql) {
            $endSql = $startSql;
        }

        $fluxosAtivos = $this->getFluxos(true);
        $fluxosPorId = [];
        foreach ($fluxosAtivos as $fl) {
            $fluxosPorId[(int) $fl->id] = $fl;
        }

        // Seleção de fluxos:
        // null => padrão (visivel_padrao = 1)
        // array vazio => nenhum fluxo marcado
        if (array_key_exists('fluxo_ids', $opcoes) && $opcoes['fluxo_ids'] !== null) {
            $selecionados = array_values(array_unique(array_filter(array_map('intval', (array) $opcoes['fluxo_ids']))));
        } else {
            $selecionados = [];
            foreach ($fluxosAtivos as $fl) {
                if ((int) $fl->visivel_padrao === 1) {
                    $selecionados[] = (int) $fl->id;
                }
            }
        }

        if (empty($selecionados)) {
            return [];
        }

        $fluxosCustomIds = [];
        $incluirOs = false;
        $fluxoOsObj = null;

        foreach ($selecionados as $fId) {
            if (! isset($fluxosPorId[$fId])) {
                continue;
            }
            if ($fluxosPorId[$fId]->origem === 'sistema_os') {
                $incluirOs = true;
                $fluxoOsObj = $fluxosPorId[$fId];
            }
            $fluxosCustomIds[] = $fId;
        }

        $itens = [];

        if (! empty($fluxosCustomIds)) {
            $itens = array_merge($itens, $this->expandirEventosFluxos($fluxosCustomIds, $fluxosPorId, $startSql, $endSql));
        }

        if ($incluirOs && $fluxoOsObj) {
            $statusOs = trim((string) ($opcoes['status_os'] ?? ''));
            $tecnicoId = isset($opcoes['tecnico_id']) ? (int) $opcoes['tecnico_id'] : 0;
            $itens = array_merge($itens, $this->listarOsPeriodo($fluxoOsObj, $startSql, $endSql, $statusOs, $tecnicoId));
        }

        usort($itens, function ($a, $b) {
            $cmp = strcmp((string) ($a['start'] ?? ''), (string) ($b['start'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcmp((string) ($a['title'] ?? ''), (string) ($b['title'] ?? ''));
        });

        return $itens;
    }

    private function expandirEventosFluxos(array $fluxoIds, array $fluxosPorId, $startSql, $endSql)
    {
        $this->db->from('agenda_eventos')
            ->where_in('fluxo_id', $fluxoIds)
            ->where('ativo', 1)
            ->where('data_inicio <=', $endSql)
            ->group_start()
                ->where('recorrencia_tipo !=', 'nenhuma')
                ->or_where('data_fim >=', $startSql)
            ->group_end()
            ->group_start()
                ->where('recorrencia_fim IS NULL', null, false)
                ->or_where('recorrencia_fim >=', $startSql)
            ->group_end();

        $eventos = $this->db->get()->result();
        if (empty($eventos)) {
            return [];
        }

        $evIds = array_map(function ($ev) {
            return (int) $ev->id;
        }, $eventos);

        $osIds = [];
        foreach ($eventos as $ev) {
            if (! empty($ev->os_id)) {
                $osIds[(int) $ev->os_id] = (int) $ev->os_id;
            }
        }
        $osMap = [];
        if (! empty($osIds) && $this->db->table_exists('os')) {
            $osRows = $this->db->select('os.idOs, os.descricaoProduto, os.defeito, os.status, clientes.nomeCliente')
                ->from('os')
                ->join('clientes', 'clientes.idClientes = os.clientes_id', 'left')
                ->where_in('os.idOs', array_values($osIds))
                ->get()
                ->result();
            foreach ($osRows as $or) {
                $osMap[(int) $or->idOs] = $or;
            }
        }

        $excecoesRows = $this->db->where_in('evento_id', $evIds)->get('agenda_eventos_excecoes')->result();
        $excecoesPorEvento = [];
        foreach ($excecoesRows as $ex) {
            $excecoesPorEvento[(int) $ex->evento_id][$ex->data_original] = $ex;
        }

        $tz = new DateTimeZone($this->timezone);
        $rangeStartDt = new DateTimeImmutable($startSql, $tz);
        $rangeEndDt = new DateTimeImmutable($endSql, $tz);
        $itens = [];

        foreach ($eventos as $ev) {
            $evId = (int) $ev->id;
            $fluxo = $fluxosPorId[(int) $ev->fluxo_id] ?? null;
            if (! $fluxo) {
                continue;
            }
            $osInfo = ! empty($ev->os_id) ? ($osMap[(int) $ev->os_id] ?? null) : null;

            $evStartDt = new DateTimeImmutable($ev->data_inicio, $tz);
            $evEndDt = new DateTimeImmutable($ev->data_fim ?: $ev->data_inicio, $tz);
            $spanDays = max(0, (int) $evStartDt->diff($evEndDt)->days);

            $excecoesDoEvento = $excecoesPorEvento[$evId] ?? [];
            $excecoesConsumidas = [];

            if ($ev->recorrencia_tipo === 'nenhuma') {
                $ex = $excecoesDoEvento[$ev->data_inicio] ?? null;
                if ($ex) {
                    $excecoesConsumidas[$ev->data_inicio] = true;
                }
                if ($ex && (int) $ex->cancelado === 1) {
                    continue;
                }

                $occStart = ($ex && ! empty($ex->nova_data_inicio)) ? $ex->nova_data_inicio : $ev->data_inicio;
                $occEnd = ($ex && ! empty($ex->nova_data_fim)) ? $ex->nova_data_fim : ($ev->data_fim ?: $occStart);
                if ($occEnd >= $startSql && $occStart <= $endSql) {
                    $itens[] = $this->montarItemFluxo($ev, $fluxo, $ev->data_inicio, $occStart, $occEnd, $ex, $osInfo);
                }
                continue;
            }

            // Recorrência: inicia busca recuando $spanDays antes de $startSql para capturar eventos iniciados antes e que invadem o período
            $buscaInicio = $rangeStartDt->modify('-' . $spanDays . ' days');
            if ($buscaInicio < $evStartDt) {
                $buscaInicio = $evStartDt;
            }

            $buscaFim = $rangeEndDt;
            if (! empty($ev->recorrencia_fim)) {
                $recFimDt = new DateTimeImmutable($ev->recorrencia_fim, $tz);
                if ($recFimDt < $buscaFim) {
                    $buscaFim = $recFimDt;
                }
            }

            if ($buscaInicio <= $buscaFim) {
                $intervalo = max(1, (int) $ev->recorrencia_intervalo);
                $diasSemana = $ev->recorrencia_dias_semana !== null && $ev->recorrencia_dias_semana !== ''
                    ? array_map('intval', explode(',', $ev->recorrencia_dias_semana))
                    : [(int) $evStartDt->format('w')];
                $diasMes = $ev->recorrencia_dias_mes !== null && $ev->recorrencia_dias_mes !== ''
                    ? array_map('intval', explode(',', $ev->recorrencia_dias_mes))
                    : [(int) $evStartDt->format('j')];

                $cursor = $buscaInicio;
                while ($cursor <= $buscaFim) {
                    $candYmd = $cursor->format('Y-m-d');
                    $match = false;

                    if ($ev->recorrencia_tipo === 'diaria') {
                        $diffDias = (int) $evStartDt->diff($cursor)->days;
                        $match = ($diffDias % $intervalo) === 0;
                    } elseif ($ev->recorrencia_tipo === 'semanal') {
                        $w = (int) $cursor->format('w');
                        if (in_array($w, $diasSemana, true)) {
                            $domIni = $evStartDt->modify('-' . ((int) $evStartDt->format('w')) . ' days');
                            $domCur = $cursor->modify('-' . $w . ' days');
                            $semanas = (int) round(((int) $domIni->diff($domCur)->days) / 7);
                            $match = ($semanas % $intervalo) === 0;
                        }
                    } elseif ($ev->recorrencia_tipo === 'mensal_dias') {
                        $diaMes = (int) $cursor->format('j');
                        if (in_array($diaMes, $diasMes, true)) {
                            $mesesDiff = (((int) $cursor->format('Y') - (int) $evStartDt->format('Y')) * 12)
                                + ((int) $cursor->format('n') - (int) $evStartDt->format('n'));
                            $match = ($mesesDiff >= 0) && (($mesesDiff % $intervalo) === 0);
                        }
                    }

                    if ($match) {
                        $ex = $excecoesDoEvento[$candYmd] ?? null;
                        if ($ex) {
                            $excecoesConsumidas[$candYmd] = true;
                        }
                        if (! $ex || (int) $ex->cancelado !== 1) {
                            $occStart = ($ex && ! empty($ex->nova_data_inicio)) ? $ex->nova_data_inicio : $candYmd;
                            if ($ex && ! empty($ex->nova_data_fim)) {
                                $occEnd = $ex->nova_data_fim;
                            } elseif ($spanDays > 0) {
                                $occEnd = (new DateTimeImmutable($occStart, $tz))->modify('+' . $spanDays . ' days')->format('Y-m-d');
                            } else {
                                $occEnd = $occStart;
                            }

                            if ($occEnd >= $startSql && $occStart <= $endSql) {
                                $itens[] = $this->montarItemFluxo($ev, $fluxo, $candYmd, $occStart, $occEnd, $ex, $osInfo);
                            }
                        }
                    }

                    $cursor = $cursor->modify('+1 day');
                }
            }

            // Exceções cuja nova_data foi movida para dentro de [$startSql, $endSql]
            foreach ($excecoesDoEvento as $origYmd => $ex) {
                if (isset($excecoesConsumidas[$origYmd]) || (int) $ex->cancelado === 1) {
                    continue;
                }
                $occStart = ! empty($ex->nova_data_inicio) ? $ex->nova_data_inicio : $origYmd;
                $occEnd = ! empty($ex->nova_data_fim) ? $ex->nova_data_fim : $occStart;
                if ($occEnd >= $startSql && $occStart <= $endSql) {
                    $itens[] = $this->montarItemFluxo($ev, $fluxo, $origYmd, $occStart, $occEnd, $ex, $osInfo);
                }
            }
        }

        return $itens;
    }

    private function montarItemFluxo($ev, $fluxo, $dataOriginal, $occStartDate, $occEndDate, $ex = null, $osInfo = null)
    {
        $diaInteiro = (int) $ev->dia_inteiro === 1;
        $horaIni = ($ex && ! empty($ex->nova_hora_inicio)) ? $ex->nova_hora_inicio : $ev->hora_inicio;
        $horaFim = ($ex && ! empty($ex->nova_hora_fim)) ? $ex->nova_hora_fim : $ev->hora_fim;
        $titulo = html_entity_decode((string) (($ex && ! empty($ex->novo_titulo)) ? $ex->novo_titulo : $ev->titulo), ENT_QUOTES, 'UTF-8');
        $descricao = html_entity_decode((string) (($ex && ! empty($ex->nova_observacao)) ? $ex->nova_observacao : ($ev->descricao ?? '')), ENT_QUOTES, 'UTF-8');
        $localOuVeiculo = html_entity_decode((string) ($ev->local_ou_veiculo ?? ''), ENT_QUOTES, 'UTF-8');
        $fluxoNome = html_entity_decode((string) ($fluxo->nome ?? ''), ENT_QUOTES, 'UTF-8');
        $serieTitulo = html_entity_decode((string) ($ev->titulo ?? ''), ENT_QUOTES, 'UTF-8');
        $serieDescricao = html_entity_decode((string) ($ev->descricao ?? ''), ENT_QUOTES, 'UTF-8');
        $cor = ! empty($ev->cor_custom) ? $ev->cor_custom : $fluxo->cor;
        $concluido = $ex
            ? (! empty($ex->concluido))
            : (! empty($ev->concluido));
        $concluidoEm = $ex
            ? (string) ($ex->concluido_em ?? '')
            : (string) ($ev->concluido_em ?? '');

        if ($diaInteiro) {
            $startIso = $occStartDate;
            $endIso = date('Y-m-d', strtotime($occEndDate . ' +1 day'));
        } else {
            $startIso = $occStartDate . 'T' . substr($horaIni, 0, 8);
            $endIso = $occEndDate . 'T' . substr($horaFim, 0, 8);
        }

        $itemMeta = [
            'titulo' => $titulo,
            'local' => $localOuVeiculo,
            'descricao' => $descricao,
            'dia_inteiro' => $diaInteiro,
            'data_inicio' => $occStartDate,
            'hora_inicio' => substr($horaIni, 0, 5),
            'data_fim' => $occEndDate,
            'hora_fim' => substr($horaFim, 0, 5),
            'recorrencia_tipo' => $ex ? 'nenhuma' : $ev->recorrencia_tipo,
            'recorrencia_intervalo' => (int) $ev->recorrencia_intervalo,
            'recorrencia_dias_semana' => $ev->recorrencia_dias_semana,
            'recorrencia_dias_mes' => $ev->recorrencia_dias_mes,
            'recorrencia_fim' => $ev->recorrencia_fim,
        ];

        return [
            'id' => 'fluxo_' . (int) $ev->id . '_' . $dataOriginal,
            'title' => $titulo,
            'start' => $startIso,
            'end' => $endIso,
            'allDay' => $diaInteiro,
            'color' => $cor,
            'extendedProps' => [
                'tipo_item' => 'fluxo_evento',
                'evento_id' => (int) $ev->id,
                'titulo' => $titulo,
                'fluxo_id' => (int) $fluxo->id,
                'fluxo_nome' => $fluxoNome,
                'fluxo_cor' => $fluxo->cor,
                'fluxo_icone' => $fluxo->icone,
                'tipo_rotulo' => $fluxo->tipo_rotulo,
                'fluxo_origem' => $fluxo->origem,
                'permite_concluir' => ! isset($fluxo->permite_concluir) || (int) $fluxo->permite_concluir === 1,
                'cor' => $cor,
                'cor_custom' => (string) ($ev->cor_custom ?? ''),
                'data_original' => $dataOriginal,
                'data_inicio' => $occStartDate,
                'data_fim' => $occEndDate,
                'hora_inicio' => substr($horaIni, 0, 5),
                'hora_fim' => substr($horaFim, 0, 5),
                'dia_inteiro' => $diaInteiro,
                'sem_horario' => $diaInteiro,
                'local_ou_veiculo' => $localOuVeiculo,
                'descricao' => $descricao,
                'recorrencia_tipo' => $ev->recorrencia_tipo,
                'recorrencia_intervalo' => (int) $ev->recorrencia_intervalo,
                'recorrencia_dias_semana' => (string) ($ev->recorrencia_dias_semana ?? ''),
                'recorrencia_dias_mes' => (string) ($ev->recorrencia_dias_mes ?? ''),
                'recorrencia_fim' => (string) ($ev->recorrencia_fim ?? ''),
                'is_recorrente' => $ev->recorrencia_tipo !== 'nenhuma',
                'is_excecao' => $ex !== null,
                'concluido' => $concluido,
                'concluido_em' => $concluidoEm,
                'os_id' => ! empty($ev->os_id) ? (int) $ev->os_id : null,
                'os_cliente' => $osInfo ? $this->limparTextoCurto($osInfo->nomeCliente ?? '') : '',
                'os_status' => $osInfo ? $this->limparTextoCurto($osInfo->status ?? '') : '',
                'descricao_produto' => $osInfo ? $this->limparTextoCurto($osInfo->descricaoProduto ?? '') : '',
                'defeito_texto' => $osInfo ? $this->limparTextoCurto($osInfo->defeito ?? '') : '',
                'serie_data_inicio' => $ev->data_inicio,
                'serie_data_fim' => $ev->data_fim,
                'serie_hora_inicio' => substr($ev->hora_inicio, 0, 5),
                'serie_hora_fim' => substr($ev->hora_fim, 0, 5),
                'serie_titulo' => $serieTitulo,
                'serie_descricao' => $serieDescricao,
                'google_url' => $this->gerarGoogleTemplateUrl($itemMeta),
            ],
        ];
    }

    private function listarOsPeriodo($fluxoOsObj, $startSql, $endSql, $statusOs = '', $tecnicoId = 0)
    {
        $this->load->model('os_model');
        $this->os_model->ensureDescontoItensColumns();

        $startDt = $startSql . ' 00:00:00';
        $endDt = $endSql . ' 23:59:59';

        $this->db->select(
            'os.*,
            clientes.nomeCliente,
            usuarios.nome AS nomeTecnico,
            COALESCE((SELECT SUM(produtos_os.subTotal) FROM produtos_os WHERE produtos_os.os_id = os.idOs), 0) AS totalProdutos,
            COALESCE((SELECT SUM(CASE WHEN servicos_os.desconto > 0 THEN servicos_os.subTotal ELSE COALESCE(NULLIF(servicos_os.subTotal, 0), servicos_os.preco * COALESCE(NULLIF(servicos_os.quantidade, 0), 1)) END) FROM servicos_os WHERE servicos_os.os_id = os.idOs), 0) AS totalServicos'
        );
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->join('usuarios', 'usuarios.idUsuarios = os.usuarios_id', 'left');

        $this->db->group_start()
            ->group_start()
                ->where('os.agendamento_inicio IS NOT NULL', null, false)
                ->where('os.agendamento_fim IS NOT NULL', null, false)
                ->where('os.agendamento_inicio <=', $endDt)
                ->where('os.agendamento_fim >=', $startDt)
            ->group_end()
            ->or_group_start()
                ->where('os.agendamento_inicio IS NULL', null, false)
                ->where('os.dataFinal >=', $startSql)
                ->where('os.dataFinal <=', $endSql)
            ->group_end()
        ->group_end();

        if ($statusOs !== '') {
            $this->db->where('os.status', $statusOs);
        }
        if ($tecnicoId > 0) {
            $this->db->where('os.usuarios_id', $tecnicoId);
        }

        $this->db->order_by('os.idOs', 'DESC');
        $rows = $this->db->get()->result();

        $itens = [];
        foreach ($rows as $os) {
            $cor = $this->getOsStatusCor((string) $os->status);
            $temHorario = ! empty($os->agendamento_inicio) && ! empty($os->agendamento_fim);

            $valorTotal = (float) ($os->valorTotal ?? 0);
            $descontoVal = (float) ($os->desconto ?? 0);
            $tipoDesc = (string) ($os->tipo_desconto ?? '');
            $descontoCalc = $tipoDesc === 'porcento' ? ($valorTotal * ($descontoVal / 100)) : $descontoVal;
            $brutoItens = (float) $os->totalProdutos + (float) $os->totalServicos;

            if ($temHorario) {
                $iniTs = strtotime($os->agendamento_inicio);
                $fimTs = strtotime($os->agendamento_fim);
                $startIso = date('Y-m-d\TH:i:s', $iniTs);
                $endIso = date('Y-m-d\TH:i:s', $fimTs);
                $dataIniYmd = date('Y-m-d', $iniTs);
                $dataFimYmd = date('Y-m-d', $fimTs);
                $horaIniHm = date('H:i', $iniTs);
                $horaFimHm = date('H:i', $fimTs);
                $agIniBr = date('d/m/Y H:i', $iniTs);
                $agFimBr = date('d/m/Y H:i', $fimTs);
            } else {
                $startIso = $os->dataFinal;
                $endIso = $os->dataFinal;
                $dataIniYmd = $os->dataFinal;
                $dataFimYmd = $os->dataFinal;
                $horaIniHm = '';
                $horaFimHm = '';
                $agIniBr = '';
                $agFimBr = '';
            }

            $nomeCliLimpo = $this->limparTextoCurto($os->nomeCliente ?? '');
            $tecnicoLimpo = $this->limparTextoCurto($os->nomeTecnico ?? '');
            $statusLimpo = $this->limparTextoCurto($os->status ?? '');
            $descTexto = $this->limparTextoCurto($os->descricaoProduto ?? '');
            $defeitoTexto = $this->limparTextoCurto($os->defeito ?? '');
            $obsOsTexto = $this->limparTextoCurto($os->observacoes ?? '');
            $agObsLimpo = $this->limparTextoCurto($os->agendamento_obs ?? '');
            $fluxoNomeLimpo = html_entity_decode((string) ($fluxoOsObj->nome ?? ''), ENT_QUOTES, 'UTF-8');
            $googleUrl = $this->gerarGoogleTemplateUrl([
                'titulo' => "OS #{$os->idOs} - {$nomeCliLimpo}",
                'local' => $agObsLimpo !== '' ? $agObsLimpo : ('Atendimento OS #' . $os->idOs),
                'descricao' => trim("Status: {$statusLimpo}\nTécnico: " . ($tecnicoLimpo ?: '-') . "\n" . $descTexto),
                'dia_inteiro' => ! $temHorario,
                'data_inicio' => $dataIniYmd,
                'hora_inicio' => $horaIniHm ?: '08:00',
                'data_fim' => $dataFimYmd,
                'hora_fim' => $horaFimHm ?: '18:00',
            ]);

            $itens[] = [
                'id' => 'os_' . (int) $os->idOs,
                'title' => "OS #{$os->idOs} - {$nomeCliLimpo}" . ($temHorario ? " ({$horaIniHm}–{$horaFimHm})" : ''),
                'start' => $startIso,
                'end' => $endIso,
                'allDay' => ! $temHorario,
                'color' => $cor,
                'extendedProps' => [
                    'tipo_item' => 'os',
                    'id' => (int) $os->idOs,
                    'os_id' => (int) $os->idOs,
                    'fluxo_id' => (int) $fluxoOsObj->id,
                    'fluxo_nome' => $fluxoNomeLimpo,
                    'fluxo_cor' => $fluxoOsObj->cor,
                    'fluxo_icone' => $fluxoOsObj->icone,
                    'tipo_rotulo' => 'padrao',
                    'fluxo_origem' => 'sistema_os',
                    'permite_concluir' => ! isset($fluxoOsObj->permite_concluir) || (int) $fluxoOsObj->permite_concluir === 1,
                    'cor' => $cor,
                    'sem_horario' => ! $temHorario,
                    'dia_inteiro' => ! $temHorario,
                    'data_inicio' => $dataIniYmd,
                    'data_fim' => $dataFimYmd,
                    'hora_inicio' => $horaIniHm,
                    'hora_fim' => $horaFimHm,
                    'status_os' => $statusLimpo,
                    'tecnico_id' => (int) $os->usuarios_id,
                    'tecnico_nome' => $tecnicoLimpo,
                    'cliente_nome' => $nomeCliLimpo,
                    'agendamento_obs' => $agObsLimpo,
                    'agendamento_inicio_raw' => $os->agendamento_inicio,
                    'agendamento_fim_raw' => $os->agendamento_fim,
                    'agendamento_inicio_br' => $agIniBr,
                    'agendamento_fim_br' => $agFimBr,
                    'cliente' => '<b>Cliente:</b> ' . htmlspecialchars($nomeCliLimpo, ENT_QUOTES, 'UTF-8'),
                    'dataInicial' => '<b>Data Inicial:</b> ' . ($os->dataInicial ? date('d/m/Y', strtotime($os->dataInicial)) : '-'),
                    'dataFinal' => '<b>Data Final:</b> ' . ($os->dataFinal ? date('d/m/Y', strtotime($os->dataFinal)) : '-'),
                    'agendamentoHtml' => $temHorario
                        ? '<b>Agendamento:</b> ' . $agIniBr . ' até ' . $agFimBr . ($agObsLimpo !== '' ? ' <br><small>' . htmlspecialchars($agObsLimpo, ENT_QUOTES, 'UTF-8') . '</small>' : '')
                        : '<b>Agendamento:</b> <span class="muted">Sem horário definido</span>',
                    'garantia' => '<b>Garantia:</b> ' . (int) $os->garantia . ' dias',
                    'status' => '<b>Status da OS:</b> ' . htmlspecialchars($statusLimpo, ENT_QUOTES, 'UTF-8'),
                    'description' => '<b>Descrição/Produto:</b> ' . htmlspecialchars($descTexto, ENT_QUOTES, 'UTF-8'),
                    'defeito' => '<b>Defeito:</b> ' . htmlspecialchars($defeitoTexto, ENT_QUOTES, 'UTF-8'),
                    'descricao_produto' => $descTexto,
                    'defeito_texto' => $defeitoTexto,
                    'observacoes' => '<b>Observações:</b> ' . htmlspecialchars($obsOsTexto, ENT_QUOTES, 'UTF-8'),
                    'total' => '<b>Valor Total:</b> R$ ' . number_format($brutoItens, 2, ',', '.'),
                    'desconto' => '<b>Desconto:</b> R$ ' . number_format($descontoCalc, 2, ',', '.'),
                    'valorFaturado' => '<b>Valor Faturado:</b> ' . ($os->faturado ? 'R$ ' . number_format($valorTotal - $descontoCalc, 2, ',', '.') : 'PENDENTE'),
                    'editar' => $this->os_model->isEditable($os->idOs),
                    'concluido' => ! empty($os->agendamento_concluido) || in_array((string) $os->status, ['Finalizado', 'Faturado', 'Cancelado'], true),
                    'agendamento_concluido' => ! empty($os->agendamento_concluido) ? 1 : 0,
                    'concluido_em' => (string) ($os->agendamento_concluido_em ?? ''),
                    'google_url' => $googleUrl,
                ],
            ];
        }

        return $itens;
    }

    /**
     * Retorna os IDs de fluxos elegíveis para checagem de conflito e adiantamento em bloco.
     * Fluxos de trabalho (Ordens de Serviço + fluxos manuais padrão como Agenda Geral)
     * checam entre si; fluxos de horário fixo (ex.: Ônibus / permanência) checam apenas o próprio fluxo.
     */
    private function getFluxosEscopoTrabalho($fluxoId = 0, $isOs = false)
    {
        $fluxosAtivos = $this->getFluxos(true);
        $destino = null;

        if ($isOs) {
            foreach ($fluxosAtivos as $fl) {
                if ($fl->origem === 'sistema_os') {
                    $destino = $fl;
                    break;
                }
            }
        } elseif ($fluxoId > 0) {
            foreach ($fluxosAtivos as $fl) {
                if ((int) $fl->id === (int) $fluxoId) {
                    $destino = $fl;
                    break;
                }
            }
        }

        if ($destino && $destino->origem !== 'sistema_os' && $destino->tipo_rotulo === 'permanencia') {
            return [(int) $destino->id];
        }

        $ids = [];
        foreach ($fluxosAtivos as $fl) {
            if ($fl->origem === 'sistema_os' || ($fl->origem === 'manual' && $fl->tipo_rotulo === 'padrao')) {
                $ids[] = (int) $fl->id;
            }
        }

        return $ids;
    }

    /**
     * Detecta sobreposição de horários e calcula a próxima janela livre para a mesma duração.
     */
    public function verificarConflitoHorario(array $params)
    {
        $dataIni = $this->normalizarDataSql($params['data_inicio'] ?? '');
        $dataFim = $this->normalizarDataSql($params['data_fim'] ?? $dataIni) ?: $dataIni;
        if (! $dataIni) {
            return ['tem_conflito' => false, 'conflitos' => [], 'sugestao' => null];
        }
        if ($dataFim < $dataIni) {
            $dataFim = $dataIni;
        }

        $horaIni = $this->normalizarHoraSql($params['hora_inicio'] ?? '09:00');
        $horaFim = $this->normalizarHoraSql($params['hora_fim'] ?? '10:00');

        $reqStartTs = strtotime($dataIni . ' ' . $horaIni);
        $reqEndTs = strtotime($dataFim . ' ' . $horaFim);
        if (! $reqStartTs || ! $reqEndTs || $reqEndTs <= $reqStartTs) {
            return ['tem_conflito' => false, 'conflitos' => [], 'sugestao' => null];
        }

        $fluxoId = (int) ($params['fluxo_id'] ?? 0);
        $isOs = ! empty($params['is_os']);
        $ignorarOsId = (int) ($params['ignorar_os_id'] ?? 0);
        $ignorarEvId = (int) ($params['ignorar_evento_id'] ?? 0);
        $ignorarDataOrig = trim((string) ($params['ignorar_data_original'] ?? ''));

        $checkFluxoIds = $this->getFluxosEscopoTrabalho($fluxoId, $isOs);
        if (empty($checkFluxoIds)) {
            return ['tem_conflito' => false, 'conflitos' => [], 'sugestao' => null];
        }

        $itens = $this->listarItensPeriodo($dataIni, $dataFim, ['fluxo_ids' => $checkFluxoIds]);
        $ocupados = [];
        $conflitos = [];

        foreach ($itens as $it) {
            $ext = $it['extendedProps'] ?? [];
            if (! empty($ext['sem_horario']) || ! empty($ext['dia_inteiro']) || ! empty($ext['concluido'])) {
                continue;
            }
            if ($ignorarOsId > 0 && ($ext['tipo_item'] ?? '') === 'os' && (int) ($ext['os_id'] ?? 0) === $ignorarOsId) {
                continue;
            }
            if ($ignorarEvId > 0 && ($ext['tipo_item'] ?? '') === 'fluxo_evento' && (int) ($ext['evento_id'] ?? 0) === $ignorarEvId) {
                if ($ignorarDataOrig === '' || ($ext['data_original'] ?? '') === $ignorarDataOrig) {
                    continue;
                }
            }

            $dIniItem = $ext['data_inicio'] ?? $dataIni;
            $dFimItem = $ext['data_fim'] ?? $dIniItem;
            $hIniItem = $this->normalizarHoraSql($ext['hora_inicio'] ?? '00:00');
            $hFimItem = $this->normalizarHoraSql($ext['hora_fim'] ?? '23:59');

            $occStartTs = strtotime($dIniItem . ' ' . $hIniItem);
            $occEndTs = strtotime($dFimItem . ' ' . $hFimItem);
            if (! $occStartTs || ! $occEndTs || $occEndTs <= $occStartTs) {
                continue;
            }

            $ocupados[] = [
                'start' => $occStartTs,
                'end' => $occEndTs,
            ];

            if ($occStartTs < $reqEndTs && $occEndTs > $reqStartTs) {
                $conflitos[] = [
                    'id' => $it['id'],
                    'tipo_item' => $ext['tipo_item'] ?? 'fluxo_evento',
                    'idOs' => $ext['os_id'] ?? null,
                    'titulo' => (string) ($it['title'] ?? ''),
                    'cliente' => (string) ($ext['cliente_nome'] ?? ''),
                    'status' => (string) ($ext['status_os'] ?? ''),
                    'fluxo_nome' => (string) ($ext['fluxo_nome'] ?? ''),
                    'fluxo_cor' => (string) ($ext['fluxo_cor'] ?? ($it['color'] ?? '#0284c7')),
                    'inicio' => date('d/m H:i', $occStartTs),
                    'fim' => date('d/m H:i', $occEndTs),
                    'inicio_hm' => date('H:i', $occStartTs),
                    'fim_hm' => date('H:i', $occEndTs),
                    'end_ts' => $occEndTs,
                ];
            }
        }

        if (empty($conflitos)) {
            return ['tem_conflito' => false, 'conflitos' => [], 'sugestao' => null];
        }

        usort($ocupados, function ($a, $b) {
            if ($a['start'] !== $b['start']) {
                return $a['start'] <=> $b['start'];
            }
            return $a['end'] <=> $b['end'];
        });

        $durSec = max(60, $reqEndTs - $reqStartTs);
        $candStart = $reqStartTs;
        foreach ($conflitos as $cf) {
            if ((int) $cf['end_ts'] > $candStart) {
                $candStart = (int) $cf['end_ts'];
            }
        }

        foreach ($ocupados as $occ) {
            if ($occ['end'] <= $candStart) {
                continue;
            }
            if ($occ['start'] < ($candStart + $durSec)) {
                $candStart = max($candStart, $occ['end']);
            } else {
                break;
            }
        }

        $candEnd = $candStart + $durSec;
        $limiteDiaTs = strtotime($dataIni . ' 23:59:00');
        $mesmoDia = ($candEnd <= $limiteDiaTs);

        if (! $mesmoDia) {
            $candStart = strtotime($dataIni . ' +1 day 08:00:00');
            $candEnd = $candStart + $durSec;
        }

        $sugestao = [
            'mesmo_dia' => $mesmoDia,
            'data_inicio' => date('Y-m-d', $candStart),
            'hora_inicio' => date('H:i', $candStart),
            'data_fim' => date('Y-m-d', $candEnd),
            'hora_fim' => date('H:i', $candEnd),
            'label' => $mesmoDia
                ? (date('H:i', $candStart) . ' – ' . date('H:i', $candEnd))
                : (date('d/m H:i', $candStart) . ' – ' . date('H:i', $candEnd)),
        ];

        return [
            'tem_conflito' => true,
            'conflitos' => $conflitos,
            'sugestao' => $sugestao,
        ];
    }

    /**
     * Retorna prévia dos fluxos ativos em uma data e verifica conflito de horário para O.S.
     */
    public function obterPreviaDiaOs($dataYmd, $inicioSql = null, $fimSql = null, $tecnicoId = 0, $ignorarOsId = 0)
    {
        $dataYmd = $this->normalizarDataSql($dataYmd) ?: date('Y-m-d');
        $fluxosAtivos = $this->getFluxos(true);
        $todosIds = array_map(function ($f) {
            return (int) $f->id;
        }, $fluxosAtivos);

        $itensDia = $this->listarItensPeriodo($dataYmd, $dataYmd, ['fluxo_ids' => $todosIds]);
        $previa = [];
        foreach ($itensDia as $it) {
            $ext = $it['extendedProps'] ?? [];
            if (! empty($ext['sem_horario'])) {
                continue;
            }
            $previa[] = [
                'id' => $it['id'],
                'tipo_item' => $ext['tipo_item'] ?? 'fluxo_evento',
                'os_id' => $ext['os_id'] ?? null,
                'fluxo_id' => $ext['fluxo_id'] ?? 0,
                'fluxo_nome' => $ext['fluxo_nome'] ?? '',
                'fluxo_cor' => $ext['fluxo_cor'] ?? $it['color'],
                'tipo_rotulo' => $ext['tipo_rotulo'] ?? 'padrao',
                'concluido' => ! empty($ext['concluido']),
                'titulo' => $it['title'],
                'data_inicio' => $ext['data_inicio'] ?? $dataYmd,
                'data_fim' => $ext['data_fim'] ?? $dataYmd,
                'hora_inicio' => $ext['hora_inicio'] ?? '00:00',
                'hora_fim' => $ext['hora_fim'] ?? '23:59',
                'local_ou_veiculo' => $ext['local_ou_veiculo'] ?? ($ext['tecnico_nome'] ?? ''),
                'status_os' => $ext['status_os'] ?? '',
            ];
        }

        $conflitos = [];
        $sugestao = null;
        if ($inicioSql && $fimSql) {
            $tsI = strtotime($inicioSql);
            $tsF = strtotime($fimSql);
            if ($tsI && $tsF && $tsF > $tsI) {
                $check = $this->verificarConflitoHorario([
                    'is_os' => true,
                    'ignorar_os_id' => (int) $ignorarOsId,
                    'tecnico_id' => (int) $tecnicoId,
                    'data_inicio' => date('Y-m-d', $tsI),
                    'hora_inicio' => date('H:i', $tsI),
                    'data_fim' => date('Y-m-d', $tsF),
                    'hora_fim' => date('H:i', $tsF),
                ]);
                $conflitos = $check['conflitos'] ?? [];
                $sugestao = $check['sugestao'] ?? null;
            }
        }

        return [
            'data' => $dataYmd,
            'itens_dia' => $previa,
            'conflitos' => $conflitos,
            'sugestao' => $sugestao,
        ];
    }

    /**
     * Prévia de conclusão de um agendamento (OS ou evento de fluxo), calculando tempo economizado e agendamentos elegíveis para adiantamento.
     */
    public function obterPreviaConclusao($tipoItem, $id, $dataOriginal = null, $horaConclusao = null)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return ['success' => false, 'message' => 'Item inválido.'];
        }

        $tz = new DateTimeZone($this->timezone);
        $hojeYmd = (new DateTimeImmutable('now', $tz))->format('Y-m-d');
        $agoraHmReal = (new DateTimeImmutable('now', $tz))->format('H:i');

        $horaCli = $horaConclusao !== null && trim((string) $horaConclusao) !== ''
            ? substr($this->normalizarHoraSql($horaConclusao), 0, 5)
            : $agoraHmReal;

        $isOs = ($tipoItem === 'os');
        $titulo = '';
        $fluxoId = 0;
        $dataRef = '';
        $dataOrigSql = $this->normalizarDataSql($dataOriginal ?: '');
        $horaIniHm = '';
        $horaFimHm = '';
        $jaConcluido = false;
        $statusOsAtual = '';

        if ($isOs) {
            $os = $this->db->select('os.*, clientes.nomeCliente')
                ->from('os')
                ->join('clientes', 'clientes.idClientes = os.clientes_id', 'left')
                ->where('os.idOs', $id)
                ->limit(1)
                ->get()
                ->row();
            if (! $os || empty($os->agendamento_inicio) || empty($os->agendamento_fim)) {
                return ['success' => false, 'message' => 'Agendamento da O.S. não encontrado.'];
            }
            $tsIni = strtotime($os->agendamento_inicio);
            $tsFim = strtotime($os->agendamento_fim);
            if (! $tsIni || ! $tsFim || date('Y-m-d', $tsIni) !== date('Y-m-d', $tsFim)) {
                return ['success' => false, 'message' => 'Somente agendamentos com horário no mesmo dia podem ser concluídos antecipadamente.'];
            }
            $fluxoOs = $this->getFluxoSistemaOs();
            if ($fluxoOs && isset($fluxoOs->permite_concluir) && (int) $fluxoOs->permite_concluir === 0) {
                return ['success' => false, 'message' => 'Este fluxo não utiliza conclusão de agendamentos.'];
            }
            $fluxoId = $fluxoOs ? (int) $fluxoOs->id : 0;
            $titulo = 'OS #' . (int) $os->idOs . ' - ' . ($os->nomeCliente ?: 'Cliente');
            $dataRef = date('Y-m-d', $tsIni);
            $horaIniHm = date('H:i', $tsIni);
            $horaFimHm = date('H:i', $tsFim);
            $statusOsAtual = (string) ($os->status ?? '');
            $jaConcluido = ! empty($os->agendamento_concluido) || in_array($statusOsAtual, ['Finalizado', 'Faturado', 'Cancelado'], true);
        } else {
            $ev = $this->getEventoById($id);
            if (! $ev || (int) ($ev->dia_inteiro ?? 0) === 1) {
                return ['success' => false, 'message' => 'Agendamento não encontrado ou marcado como dia inteiro.'];
            }
            $fluxoEv = $this->getFluxoById($ev->fluxo_id);
            if ($fluxoEv && isset($fluxoEv->permite_concluir) && (int) $fluxoEv->permite_concluir === 0) {
                return ['success' => false, 'message' => 'Este fluxo não utiliza conclusão de agendamentos.'];
            }
            $dataOrigSql = $dataOrigSql ?: $ev->data_inicio;
            $ex = $this->db->where('evento_id', $id)->where('data_original', $dataOrigSql)->limit(1)->get('agenda_eventos_excecoes')->row();

            $dIni = ($ex && ! empty($ex->nova_data_inicio)) ? $ex->nova_data_inicio : ($ev->recorrencia_tipo === 'nenhuma' ? $ev->data_inicio : $dataOrigSql);
            $dFim = ($ex && ! empty($ex->nova_data_fim)) ? $ex->nova_data_fim : ($ev->recorrencia_tipo === 'nenhuma' ? ($ev->data_fim ?: $dIni) : $dIni);
            if ($dFim !== $dIni) {
                return ['success' => false, 'message' => 'Este evento abrange múltiplos dias e não suporta conclusão antecipada.'];
            }
            $hIni = ($ex && ! empty($ex->nova_hora_inicio)) ? $ex->nova_hora_inicio : $ev->hora_inicio;
            $hFim = ($ex && ! empty($ex->nova_hora_fim)) ? $ex->nova_hora_fim : $ev->hora_fim;

            $fluxoId = (int) $ev->fluxo_id;
            $titulo = ($ex && ! empty($ex->novo_titulo)) ? $ex->novo_titulo : $ev->titulo;
            $dataRef = $dIni;
            $horaIniHm = substr($hIni, 0, 5);
            $horaFimHm = substr($hFim, 0, 5);
            $jaConcluido = $ex ? (! empty($ex->concluido)) : (! empty($ev->concluido));
        }

        if ($jaConcluido) {
            return ['success' => false, 'message' => 'Este agendamento já foi concluído.'];
        }

        $iniTs = strtotime($dataRef . ' ' . $horaIniHm . ':00');
        $fimTs = strtotime($dataRef . ' ' . $horaFimHm . ':00');
        $agoraMinTs = strtotime($dataRef . ' ' . $horaCli . ':00');

        $tempoSobrouMin = 0;
        $fimRealTs = $fimTs;

        if ($dataRef === $hojeYmd && $iniTs && $fimTs && $agoraMinTs && $agoraMinTs < $fimTs) {
            $fimRealTarget = max($iniTs + 60, $agoraMinTs);
            if ($fimRealTarget < $fimTs) {
                $tempoSobrouMin = (int) floor(($fimTs - $fimRealTarget) / 60);
                $fimRealTs = $fimTs - ($tempoSobrouMin * 60);
            }
        }

        $concluidoAntes = $tempoSobrouMin >= 1;
        $novoFimHm = date('H:i', $fimRealTs);
        $proximos = [];

        if ($concluidoAntes) {
            $escopoIds = $this->getFluxosEscopoTrabalho($fluxoId, $isOs);
            if (! empty($escopoIds)) {
                $itensDia = $this->listarItensPeriodo($dataRef, $dataRef, ['fluxo_ids' => $escopoIds]);
                foreach ($itensDia as $it) {
                    $ext = $it['extendedProps'] ?? [];
                    if (! empty($ext['sem_horario']) || ! empty($ext['dia_inteiro']) || ! empty($ext['concluido'])) {
                        continue;
                    }
                    if ($isOs && ($ext['tipo_item'] ?? '') === 'os' && (int) ($ext['os_id'] ?? 0) === $id) {
                        continue;
                    }
                    if (! $isOs && ($ext['tipo_item'] ?? '') === 'fluxo_evento' && (int) ($ext['evento_id'] ?? 0) === $id) {
                        continue;
                    }
                    if (($ext['data_inicio'] ?? '') !== $dataRef || ($ext['data_fim'] ?? '') !== $dataRef) {
                        continue;
                    }

                    $cIniTs = strtotime($dataRef . ' ' . ($ext['hora_inicio'] ?? '00:00') . ':00');
                    $cFimTs = strtotime($dataRef . ' ' . ($ext['hora_fim'] ?? '00:00') . ':00');
                    if (! $cIniTs || ! $cFimTs || $cFimTs <= $cIniTs) {
                        continue;
                    }

                    if ($cIniTs >= $fimTs) {
                        $novoIniCand = $cIniTs - ($tempoSobrouMin * 60);
                        $novoFimCand = $cFimTs - ($tempoSobrouMin * 60);
                        if ($novoIniCand < $fimRealTs) {
                            $deltaAdj = $fimRealTs - $novoIniCand;
                            $novoIniCand += $deltaAdj;
                            $novoFimCand += $deltaAdj;
                        }
                        $proximos[] = [
                            'tipo_item' => $ext['tipo_item'] ?? 'fluxo_evento',
                            'id' => ($ext['tipo_item'] ?? '') === 'os' ? (int) ($ext['os_id'] ?? 0) : (int) ($ext['evento_id'] ?? 0),
                            'data_original' => (string) ($ext['data_original'] ?? $dataRef),
                            'data_ref' => $dataRef,
                            'titulo' => (string) ($it['title'] ?? ''),
                            'fluxo_nome' => (string) ($ext['fluxo_nome'] ?? ''),
                            'fluxo_cor' => (string) ($ext['fluxo_cor'] ?? ($it['color'] ?? '#0284c7')),
                            'atual_ini' => date('H:i', $cIniTs),
                            'atual_fim' => date('H:i', $cFimTs),
                            'novo_ini' => date('H:i', $novoIniCand),
                            'novo_fim' => date('H:i', $novoFimCand),
                        ];
                    }
                }
            }
        }

        return [
            'success' => true,
            'item' => [
                'tipo_item' => $isOs ? 'os' : 'fluxo_evento',
                'id' => $id,
                'data_original' => $dataOrigSql ?: $dataRef,
                'data_ref' => $dataRef,
                'titulo' => $titulo,
                'hora_inicio' => $horaIniHm,
                'hora_fim_previsto' => $horaFimHm,
                'novo_fim_item' => $novoFimHm,
            ],
            'concluido_antes' => $concluidoAntes,
            'tempo_sobrou_min' => $tempoSobrouMin,
            'novo_fim_item' => $novoFimHm,
            'is_os' => $isOs,
            'status_os_atual' => $statusOsAtual,
            'proximos' => $proximos,
        ];
    }

    /**
     * Conclui um agendamento e, opcionalmente, adianta os agendamentos posteriores do mesmo dia e/ou finaliza a O.S.
     */
    public function concluirItem($tipoItem, $id, $dataOriginal = null, $horaConclusao = null, $adiantarDemais = false, $finalizarOs = false)
    {
        $previa = $this->obterPreviaConclusao($tipoItem, $id, $dataOriginal, $horaConclusao);
        if (empty($previa['success'])) {
            return $previa;
        }

        $itemInfo = $previa['item'];
        $dataRef = $itemInfo['data_ref'];
        $novoFimHm = $previa['novo_fim_item'];
        $agoraSql = date('Y-m-d H:i:s');

        $this->db->trans_start();

        if ($previa['is_os']) {
            $osUpd = [
                'agendamento_concluido' => 1,
                'agendamento_concluido_em' => $agoraSql,
            ];
            if (! empty($previa['concluido_antes'])) {
                $osUpd['agendamento_fim'] = $dataRef . ' ' . $novoFimHm . ':00';
            }
            if ($finalizarOs) {
                $osUpd['status'] = 'Finalizado';
            }
            $this->db->where('idOs', (int) $itemInfo['id'])->update('os', $osUpd);
        } else {
            $ev = $this->getEventoById((int) $itemInfo['id']);
            if ($ev && $ev->recorrencia_tipo !== 'nenhuma') {
                $dataOrig = $itemInfo['data_original'] ?: $dataRef;
                $ex = $this->db->where('evento_id', (int) $ev->id)->where('data_original', $dataOrig)->limit(1)->get('agenda_eventos_excecoes')->row();
                $exPayload = [
                    'evento_id' => (int) $ev->id,
                    'data_original' => $dataOrig,
                    'cancelado' => 0,
                    'concluido' => 1,
                    'concluido_em' => $agoraSql,
                    'nova_data_inicio' => ($ex && ! empty($ex->nova_data_inicio)) ? $ex->nova_data_inicio : $dataRef,
                    'nova_hora_inicio' => ($ex && ! empty($ex->nova_hora_inicio)) ? $ex->nova_hora_inicio : $ev->hora_inicio,
                    'nova_data_fim' => ($ex && ! empty($ex->nova_data_fim)) ? $ex->nova_data_fim : $dataRef,
                    'nova_hora_fim' => ! empty($previa['concluido_antes'])
                        ? ($novoFimHm . ':00')
                        : (($ex && ! empty($ex->nova_hora_fim)) ? $ex->nova_hora_fim : $ev->hora_fim),
                ];
                if ($ex) {
                    $this->db->where('id', (int) $ex->id)->update('agenda_eventos_excecoes', $exPayload);
                } else {
                    $this->db->insert('agenda_eventos_excecoes', $exPayload);
                }
            } elseif ($ev) {
                $evUpd = [
                    'concluido' => 1,
                    'concluido_em' => $agoraSql,
                ];
                if (! empty($previa['concluido_antes'])) {
                    $evUpd['hora_fim'] = $novoFimHm . ':00';
                }
                $this->db->where('id', (int) $ev->id)->update('agenda_eventos', $evUpd);
            }
        }

        $adiantados = 0;
        if ($adiantarDemais && ! empty($previa['concluido_antes']) && ! empty($previa['proximos'])) {
            foreach ($previa['proximos'] as $px) {
                $dPx = $px['data_ref'];
                $nIniSql = $px['novo_ini'] . ':00';
                $nFimSql = $px['novo_fim'] . ':00';

                if ($px['tipo_item'] === 'os') {
                    $this->db->where('idOs', (int) $px['id'])->update('os', [
                        'agendamento_inicio' => $dPx . ' ' . $nIniSql,
                        'agendamento_fim' => $dPx . ' ' . $nFimSql,
                    ]);
                    $adiantados++;
                } else {
                    $evPx = $this->getEventoById((int) $px['id']);
                    if (! $evPx) {
                        continue;
                    }
                    if ($evPx->recorrencia_tipo !== 'nenhuma') {
                        $origPx = $px['data_original'] ?: $dPx;
                        $exPx = $this->db->where('evento_id', (int) $evPx->id)->where('data_original', $origPx)->limit(1)->get('agenda_eventos_excecoes')->row();
                        $exPxPayload = [
                            'evento_id' => (int) $evPx->id,
                            'data_original' => $origPx,
                            'cancelado' => 0,
                            'nova_data_inicio' => $dPx,
                            'nova_hora_inicio' => $nIniSql,
                            'nova_data_fim' => $dPx,
                            'nova_hora_fim' => $nFimSql,
                        ];
                        if ($exPx) {
                            $this->db->where('id', (int) $exPx->id)->update('agenda_eventos_excecoes', $exPxPayload);
                        } else {
                            $this->db->insert('agenda_eventos_excecoes', $exPxPayload);
                        }
                    } else {
                        $exPx = $this->db->where('evento_id', (int) $evPx->id)->where('data_original', $evPx->data_inicio)->limit(1)->get('agenda_eventos_excecoes')->row();
                        if ($exPx) {
                            $this->db->where('id', (int) $exPx->id)->update('agenda_eventos_excecoes', [
                                'nova_hora_inicio' => $nIniSql,
                                'nova_hora_fim' => $nFimSql,
                            ]);
                        } else {
                            $this->db->where('id', (int) $evPx->id)->update('agenda_eventos', [
                                'hora_inicio' => $nIniSql,
                                'hora_fim' => $nFimSql,
                            ]);
                        }
                    }
                    $adiantados++;
                }
            }
        }

        $this->db->trans_complete();

        if (! $this->db->trans_status()) {
            return ['success' => false, 'message' => 'Erro ao concluir agendamento no banco de dados.'];
        }

        $msg = 'Agendamento concluído com sucesso!';
        if ($adiantados > 0) {
            $msg = "Concluído! {$adiantados} agendamento(s) posterior(es) adiantado(s) em {$previa['tempo_sobrou_min']} min.";
        }

        return [
            'success' => true,
            'adiantados' => $adiantados,
            'tempo_sobrou_min' => (int) $previa['tempo_sobrou_min'],
            'message' => $msg,
        ];
    }

    /**
     * Conclui automaticamente todos os agendamentos vinculados a uma O.S. (tabela `os` e `agenda_eventos`).
     * Deve ser chamado ao faturar a O.S., preservando consistência Multi-Lojas via $this->db.
     */
    public function concluirAgendamentosPorOs(int $osId, ?string $agoraSql = null): array
    {
        if ($osId <= 0) {
            return ['os_atualizada' => false, 'eventos_concluidos' => 0];
        }

        $this->ensureSchema();
        $agoraSql = $agoraSql ?: date('Y-m-d H:i:s');
        $hoje = substr($agoraSql, 0, 10);
        $osAtualizada = false;
        $eventosConcluidos = 0;
        $chavesLimpar = ['agenda:os_' . $osId];

        // 1. Marca o agendamento direto da tabela `os` como concluído
        if ($this->db->table_exists('os') && $this->db->field_exists('agendamento_concluido', 'os')) {
            $osRow = $this->db->select('idOs, agendamento_inicio, agendamento_fim, agendamento_concluido')
                ->where('idOs', $osId)
                ->limit(1)
                ->get('os')
                ->row();
            if ($osRow && empty($osRow->agendamento_concluido)) {
                $upd = ['agendamento_concluido' => 1];
                if ($this->db->field_exists('agendamento_concluido_em', 'os')) {
                    $upd['agendamento_concluido_em'] = $agoraSql;
                }
                $this->db->where('idOs', $osId)->update('os', $upd);
                $osAtualizada = (! empty($osRow->agendamento_inicio) || ! empty($osRow->agendamento_fim));
            }
        }

        // 2. Marca todos os eventos pendentes da agenda vinculados a esta O.S.
        if ($this->db->table_exists('agenda_eventos') && $this->db->field_exists('os_id', 'agenda_eventos')) {
            $evs = $this->db->where('os_id', $osId)
                ->where('ativo', 1)
                ->where('concluido', 0)
                ->get('agenda_eventos')
                ->result();

            $hasExcecoes = $this->db->table_exists('agenda_eventos_excecoes');
            foreach ($evs as $ev) {
                $evId = (int) $ev->id;
                $this->db->where('id', $evId)->update('agenda_eventos', [
                    'concluido' => 1,
                    'concluido_em' => $agoraSql,
                ]);
                if ($hasExcecoes && (string) ($ev->recorrencia_tipo ?? 'nenhuma') !== 'nenhuma') {
                    $ex = $this->db->where('evento_id', $evId)
                        ->where('data_original', $hoje)
                        ->limit(1)
                        ->get('agenda_eventos_excecoes')
                        ->row();
                    $exPayload = [
                        'evento_id' => $evId,
                        'data_original' => $hoje,
                        'cancelado' => 0,
                        'concluido' => 1,
                        'concluido_em' => $agoraSql,
                        'nova_data_inicio' => ($ex && ! empty($ex->nova_data_inicio)) ? $ex->nova_data_inicio : $hoje,
                        'nova_hora_inicio' => ($ex && ! empty($ex->nova_hora_inicio)) ? $ex->nova_hora_inicio : $ev->hora_inicio,
                        'nova_data_fim' => ($ex && ! empty($ex->nova_data_fim)) ? $ex->nova_data_fim : $hoje,
                        'nova_hora_fim' => ($ex && ! empty($ex->nova_hora_fim)) ? $ex->nova_hora_fim : $ev->hora_fim,
                    ];
                    if ($ex) {
                        $this->db->where('id', (int) $ex->id)->update('agenda_eventos_excecoes', $exPayload);
                    } else {
                        $this->db->insert('agenda_eventos_excecoes', $exPayload);
                    }
                }
                $chavesLimpar[] = 'agenda:ev_' . $evId;
                $chavesLimpar[] = 'agenda:evt_' . $evId;
                $eventosConcluidos++;
            }
        }

        // 3. Limpa eventuais snoozes/adiamentos antigos da Central de Notificações
        if ($this->db->table_exists('notificacoes_estado') && ! empty($chavesLimpar)) {
            $this->db->group_start();
            foreach ($chavesLimpar as $idx => $chave) {
                if ($idx === 0) {
                    $this->db->like('item_chave', $chave, 'after');
                } else {
                    $this->db->or_like('item_chave', $chave, 'after');
                }
            }
            $this->db->group_end();
            $this->db->delete('notificacoes_estado');
        }

        return [
            'os_atualizada' => $osAtualizada,
            'eventos_concluidos' => $eventosConcluidos,
        ];
    }

    public function gerarGoogleTemplateUrl(array $item)
    {
        $titulo = trim((string) ($item['titulo'] ?? 'Agendamento Map-OS'));
        $diaInteiro = ! empty($item['dia_inteiro']);
        $dataIni = $this->normalizarDataSql($item['data_inicio'] ?? date('Y-m-d')) ?: date('Y-m-d');
        $dataFim = $this->normalizarDataSql($item['data_fim'] ?? $dataIni) ?: $dataIni;

        if ($diaInteiro) {
            $iniCompact = str_replace('-', '', $dataIni);
            $fimExclusive = date('Ymd', strtotime($dataFim . ' +1 day'));
            $datesParam = $iniCompact . '/' . $fimExclusive;
        } else {
            $hIni = str_replace(':', '', $this->normalizarHoraSql($item['hora_inicio'] ?? '09:00'));
            $hFim = str_replace(':', '', $this->normalizarHoraSql($item['hora_fim'] ?? '10:00'));
            $datesParam = str_replace('-', '', $dataIni) . 'T' . $hIni . '/' . str_replace('-', '', $dataFim) . 'T' . $hFim;
        }

        $params = [
            'action' => 'TEMPLATE',
            'text' => $titulo,
            'dates' => $datesParam,
            'ctz' => $this->timezone,
        ];

        if (! empty($item['descricao'])) {
            $params['details'] = trim((string) $item['descricao']);
        }
        if (! empty($item['local'])) {
            $params['location'] = trim((string) $item['local']);
        }

        $rrule = $this->montarRrule($item);
        if ($rrule !== '') {
            $params['recur'] = 'RRULE:' . $rrule;
        }

        return 'https://calendar.google.com/calendar/render?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public function gerarIcs($fluxoId = null)
    {
        $fluxo = $fluxoId ? $this->getFluxoById($fluxoId) : null;
        $calNome = $fluxo ? ('Map-OS - ' . $fluxo->nome) : 'Map-OS - Todos os Fluxos';

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Map-OS//Agenda Fluxos//PT-BR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:' . $this->escaparTextoIcs($calNome),
            'X-WR-TIMEZONE:' . $this->timezone,
        ];

        $incluirCustom = [];
        $incluirOs = false;
        if ($fluxo) {
            if ($fluxo->origem === 'sistema_os') {
                $incluirOs = true;
            }
            $incluirCustom[] = (int) $fluxo->id;
        } else {
            foreach ($this->getFluxos(true) as $fl) {
                if ($fl->origem === 'sistema_os') {
                    $incluirOs = true;
                }
                $incluirCustom[] = (int) $fl->id;
            }
        }

        if (! empty($incluirCustom)) {
            $eventos = $this->db->where_in('fluxo_id', $incluirCustom)->where('ativo', 1)->get('agenda_eventos')->result();
            $evIds = array_map(function ($e) {
                return (int) $e->id;
            }, $eventos);
            $exPorEvento = [];
            if (! empty($evIds)) {
                foreach ($this->db->where_in('evento_id', $evIds)->get('agenda_eventos_excecoes')->result() as $ex) {
                    $exPorEvento[(int) $ex->evento_id][] = $ex;
                }
            }

            foreach ($eventos as $ev) {
                $uid = ! empty($ev->uid_externo) ? $ev->uid_externo : ('mapos-fluxo-ev-' . $ev->id . '@mapos.local');
                $lines[] = 'BEGIN:VEVENT';
                $lines[] = 'UID:' . $uid;
                $lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
                if ((int) $ev->dia_inteiro === 1) {
                    $lines[] = 'DTSTART;VALUE=DATE:' . str_replace('-', '', $ev->data_inicio);
                    $lines[] = 'DTEND;VALUE=DATE:' . date('Ymd', strtotime(($ev->data_fim ?: $ev->data_inicio) . ' +1 day'));
                } else {
                    $lines[] = 'DTSTART;TZID=' . $this->timezone . ':' . str_replace('-', '', $ev->data_inicio) . 'T' . str_replace(':', '', $ev->hora_inicio);
                    $lines[] = 'DTEND;TZID=' . $this->timezone . ':' . str_replace('-', '', $ev->data_fim ?: $ev->data_inicio) . 'T' . str_replace(':', '', $ev->hora_fim);
                }
                $rrule = $this->montarRrule((array) $ev);
                if ($rrule !== '') {
                    $lines[] = 'RRULE:' . $rrule;
                }

                $exDates = [];
                $exList = $exPorEvento[(int) $ev->id] ?? [];
                foreach ($exList as $ex) {
                    if ((int) $ex->cancelado === 1 || ! empty($ex->nova_data_inicio)) {
                        if ((int) $ev->dia_inteiro === 1) {
                            $exDates[] = str_replace('-', '', $ex->data_original);
                        } else {
                            $exDates[] = str_replace('-', '', $ex->data_original) . 'T' . str_replace(':', '', $ev->hora_inicio);
                        }
                    }
                }
                if (! empty($exDates)) {
                    $lines[] = ((int) $ev->dia_inteiro === 1 ? 'EXDATE;VALUE=DATE:' : 'EXDATE;TZID=' . $this->timezone . ':') . implode(',', $exDates);
                }

                $lines[] = 'SUMMARY:' . $this->escaparTextoIcs($ev->titulo);
                if (! empty($ev->local_ou_veiculo)) {
                    $lines[] = 'LOCATION:' . $this->escaparTextoIcs($ev->local_ou_veiculo);
                }
                if (! empty($ev->descricao)) {
                    $lines[] = 'DESCRIPTION:' . $this->escaparTextoIcs($ev->descricao);
                }
                $lines[] = 'END:VEVENT';

                // Emite eventos avulsos para exceções reagendadas
                foreach ($exList as $ex) {
                    if ((int) $ex->cancelado === 1 || empty($ex->nova_data_inicio)) {
                        continue;
                    }
                    $lines[] = 'BEGIN:VEVENT';
                    $lines[] = 'UID:' . $uid . '-exc-' . $ex->data_original;
                    $lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
                    $nIniD = $ex->nova_data_inicio;
                    $nFimD = $ex->nova_data_fim ?: $nIniD;
                    if ((int) $ev->dia_inteiro === 1) {
                        $lines[] = 'DTSTART;VALUE=DATE:' . str_replace('-', '', $nIniD);
                        $lines[] = 'DTEND;VALUE=DATE:' . date('Ymd', strtotime($nFimD . ' +1 day'));
                    } else {
                        $nIniH = $ex->nova_hora_inicio ?: $ev->hora_inicio;
                        $nFimH = $ex->nova_hora_fim ?: $ev->hora_fim;
                        $lines[] = 'DTSTART;TZID=' . $this->timezone . ':' . str_replace('-', '', $nIniD) . 'T' . str_replace(':', '', $nIniH);
                        $lines[] = 'DTEND;TZID=' . $this->timezone . ':' . str_replace('-', '', $nFimD) . 'T' . str_replace(':', '', $nFimH);
                    }
                    $lines[] = 'SUMMARY:' . $this->escaparTextoIcs($ex->novo_titulo ?: $ev->titulo);
                    if (! empty($ex->nova_observacao)) {
                        $lines[] = 'DESCRIPTION:' . $this->escaparTextoIcs($ex->nova_observacao);
                    }
                    $lines[] = 'END:VEVENT';
                }
            }
        }

        if ($incluirOs) {
            $osList = $this->db->select('os.*, clientes.nomeCliente, usuarios.nome AS nomeTecnico')
                ->from('os')
                ->join('clientes', 'clientes.idClientes = os.clientes_id', 'left')
                ->join('usuarios', 'usuarios.idUsuarios = os.usuarios_id', 'left')
                ->where('os.agendamento_inicio IS NOT NULL', null, false)
                ->where('os.agendamento_fim IS NOT NULL', null, false)
                ->order_by('os.agendamento_inicio', 'ASC')
                ->limit(400)
                ->get()
                ->result();

            foreach ($osList as $os) {
                $iniTs = strtotime($os->agendamento_inicio);
                $fimTs = strtotime($os->agendamento_fim);
                $lines[] = 'BEGIN:VEVENT';
                $lines[] = 'UID:mapos-os-' . $os->idOs . '@mapos.local';
                $lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
                $lines[] = 'DTSTART;TZID=' . $this->timezone . ':' . date('Ymd\THis', $iniTs);
                $lines[] = 'DTEND;TZID=' . $this->timezone . ':' . date('Ymd\THis', $fimTs);
                $lines[] = 'SUMMARY:' . $this->escaparTextoIcs("OS #{$os->idOs} - " . ($os->nomeCliente ?: 'Cliente'));
                $desc = "Status: {$os->status}\nTécnico: " . ($os->nomeTecnico ?: '-') . "\n"
                    . trim(strip_tags(html_entity_decode((string) $os->descricaoProduto)));
                $lines[] = 'DESCRIPTION:' . $this->escaparTextoIcs($desc);
                if (! empty($os->agendamento_obs)) {
                    $lines[] = 'LOCATION:' . $this->escaparTextoIcs($os->agendamento_obs);
                }
                $lines[] = 'END:VEVENT';
            }
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines) . "\r\n";
    }

    public function sincronizarIcsUrl($fluxoId)
    {
        $fluxo = $this->getFluxoById($fluxoId);
        if (! $fluxo || empty($fluxo->ics_url)) {
            return ['success' => false, 'message' => 'Fluxo não possui um link iCal (.ics) configurado.'];
        }

        $url = trim((string) $fluxo->ics_url);
        if (stripos($url, 'webcal://') === 0) {
            $url = 'https://' . substr($url, 9);
        }

        if (! preg_match('#^https?://#i', $url)) {
            return ['success' => false, 'message' => 'Informe uma URL válida começando com https://, http:// ou webcal://.'];
        }

        $conteudo = $this->baixarUrlExterna($url);
        if ($conteudo === false || stripos($conteudo, 'BEGIN:VCALENDAR') === false) {
            return [
                'success' => false,
                'message' => 'Não foi possível ler automaticamente o link .ics neste servidor (verifique se a URL é do iCal particular/público ou use a opção "Importar arquivo .ics").',
            ];
        }

        $res = $this->importarIcsTexto((int) $fluxo->id, $conteudo);
        if ($res['success']) {
            $this->db->where('id', (int) $fluxo->id)->update('agenda_fluxos', [
                'ics_ultima_sync' => date('Y-m-d H:i:s'),
            ]);
        }

        return $res;
    }

    public function importarIcsTexto($fluxoId, $icsRaw)
    {
        $fluxo = $this->getFluxoById($fluxoId);
        if (! $fluxo) {
            return ['success' => false, 'message' => 'Fluxo inválido para importação .ics.'];
        }

        $texto = str_replace(["\r\n", "\r"], "\n", (string) $icsRaw);
        // Desdobra linhas continuadas conforme RFC 5545
        $texto = preg_replace("/\n[ \t]/", '', $texto);
        $linhas = explode("\n", $texto);

        $dentroEvento = false;
        $bloco = [];
        $blocos = [];

        foreach ($linhas as $linha) {
            $trim = trim($linha);
            if ($trim === 'BEGIN:VEVENT') {
                $dentroEvento = true;
                $bloco = [];
                continue;
            }
            if ($trim === 'END:VEVENT') {
                $dentroEvento = false;
                if (! empty($bloco)) {
                    $blocos[] = $bloco;
                }
                continue;
            }
            if (! $dentroEvento || strpos($linha, ':') === false) {
                continue;
            }
            list($chaveCompleta, $valor) = explode(':', $linha, 2);
            $partesChave = explode(';', $chaveCompleta);
            $prop = strtoupper(trim($partesChave[0]));
            $params = array_slice($partesChave, 1);
            $bloco[$prop] = ['valor' => $valor, 'params' => $params];
        }

        $importados = 0;
        $atualizados = 0;

        foreach ($blocos as $b) {
            if (empty($b['DTSTART']['valor'])) {
                continue;
            }
            $summary = isset($b['SUMMARY']['valor']) ? $this->desescaparTextoIcs($b['SUMMARY']['valor']) : 'Evento Google Agenda';
            $desc = isset($b['DESCRIPTION']['valor']) ? $this->desescaparTextoIcs($b['DESCRIPTION']['valor']) : '';
            $loc = isset($b['LOCATION']['valor']) ? $this->desescaparTextoIcs($b['LOCATION']['valor']) : '';
            $uid = isset($b['UID']['valor']) ? trim($b['UID']['valor']) : md5($summary . $b['DTSTART']['valor']);

            $ini = $this->parseDataIcs($b['DTSTART']['valor'], $b['DTSTART']['params'] ?? []);
            if (! $ini) {
                continue;
            }
            $fim = isset($b['DTEND']['valor']) ? $this->parseDataIcs($b['DTEND']['valor'], $b['DTEND']['params'] ?? []) : null;

            $diaInteiro = $ini['dia_inteiro'] ? 1 : 0;
            if ($diaInteiro) {
                $dataFim = $fim ? date('Y-m-d', strtotime($fim['data'] . ' -1 day')) : $ini['data'];
                if ($dataFim < $ini['data']) {
                    $dataFim = $ini['data'];
                }
                $horaIni = '00:00:00';
                $horaFim = '23:59:59';
            } else {
                $dataFim = $fim ? $fim['data'] : $ini['data'];
                $horaIni = $ini['hora'];
                $horaFim = $fim ? $fim['hora'] : date('H:i:s', strtotime($ini['data'] . ' ' . $ini['hora'] . ' +1 hour'));
                if ($dataFim === $ini['data'] && $horaFim <= $horaIni) {
                    $horaFim = date('H:i:s', strtotime($ini['data'] . ' ' . $horaIni . ' +1 hour'));
                }
            }

            $recData = $this->parseRruleIcs($b['RRULE']['valor'] ?? '');
            $payload = [
                'fluxo_id' => (int) $fluxo->id,
                'titulo' => substr($summary, 0, 180),
                'local_ou_veiculo' => $loc !== '' ? substr($loc, 0, 150) : null,
                'descricao' => $desc !== '' ? $desc : null,
                'data_inicio' => $ini['data'],
                'hora_inicio' => $horaIni,
                'data_fim' => $dataFim,
                'hora_fim' => $horaFim,
                'dia_inteiro' => $diaInteiro,
                'recorrencia_tipo' => $recData['tipo'],
                'recorrencia_intervalo' => $recData['intervalo'],
                'recorrencia_dias_semana' => $recData['dias_semana'],
                'recorrencia_dias_mes' => $recData['dias_mes'],
                'recorrencia_fim' => $recData['fim'],
                'uid_externo' => substr($uid, 0, 190),
                'ativo' => 1,
            ];

            $existente = $this->db->where('fluxo_id', (int) $fluxo->id)
                ->where('uid_externo', $payload['uid_externo'])
                ->limit(1)
                ->get('agenda_eventos')
                ->row();

            if ($existente) {
                $this->db->where('id', (int) $existente->id)->update('agenda_eventos', $payload);
                $atualizados++;
            } else {
                $this->db->insert('agenda_eventos', $payload);
                $importados++;
            }
        }

        return [
            'success' => true,
            'importados' => $importados,
            'atualizados' => $atualizados,
            'message' => "Sincronização concluída: {$importados} novo(s), {$atualizados} atualizado(s).",
        ];
    }

    public function getOsStatusCor($status)
    {
        switch ($status) {
            case 'Aberto':
                return '#00cd00';
            case 'Negociação':
                return '#AEB404';
            case 'Em Andamento':
                return '#436eee';
            case 'Orçamento':
                return '#CDB380';
            case 'Cancelado':
                return '#CD0000';
            case 'Finalizado':
                return '#256';
            case 'Faturado':
                return '#B266FF';
            case 'Aguardando Peças':
                return '#FF7F00';
            case 'Aprovado':
                return '#808080';
            default:
                return '#E0E4CC';
        }
    }

    private function montarRrule(array $item)
    {
        $tipo = $item['recorrencia_tipo'] ?? 'nenhuma';
        if ($tipo === 'nenhuma') {
            return '';
        }

        $intervalo = max(1, (int) ($item['recorrencia_intervalo'] ?? 1));
        $parts = [];
        $mapDias = ['SU', 'MO', 'TU', 'WE', 'TH', 'FR', 'SA'];

        if ($tipo === 'diaria') {
            $parts[] = 'FREQ=DAILY';
        } elseif ($tipo === 'semanal') {
            $parts[] = 'FREQ=WEEKLY';
            $raw = array_filter(explode(',', (string) ($item['recorrencia_dias_semana'] ?? '')), 'strlen');
            $byDay = [];
            foreach ($raw as $d) {
                $idx = (int) $d;
                if (isset($mapDias[$idx])) {
                    $byDay[] = $mapDias[$idx];
                }
            }
            if (! empty($byDay)) {
                $parts[] = 'BYDAY=' . implode(',', array_unique($byDay));
            }
        } elseif ($tipo === 'mensal_dias') {
            $parts[] = 'FREQ=MONTHLY';
            $raw = array_filter(explode(',', (string) ($item['recorrencia_dias_mes'] ?? '')), 'strlen');
            $byMonthDay = array_values(array_unique(array_filter(array_map('intval', $raw), function ($v) {
                return $v >= 1 && $v <= 31;
            })));
            if (! empty($byMonthDay)) {
                $parts[] = 'BYMONTHDAY=' . implode(',', $byMonthDay);
            }
        }

        if ($intervalo > 1) {
            $parts[] = 'INTERVAL=' . $intervalo;
        }
        if (! empty($item['recorrencia_fim'])) {
            $fimCompact = str_replace('-', '', substr((string) $item['recorrencia_fim'], 0, 10));
            if (strlen($fimCompact) === 8) {
                $parts[] = 'UNTIL=' . $fimCompact . 'T235959Z';
            }
        }

        return implode(';', $parts);
    }

    private function parseDataIcs($valor, array $params = [])
    {
        $v = trim((string) $valor);
        $isDateOnly = false;
        foreach ($params as $p) {
            if (stripos($p, 'VALUE=DATE') !== false) {
                $isDateOnly = true;
            }
        }

        if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $v, $m)) {
            return ['data' => "{$m[1]}-{$m[2]}-{$m[3]}", 'hora' => '00:00:00', 'dia_inteiro' => true];
        }

        if (preg_match('/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})(Z?)$/', $v, $m)) {
            $dtStr = "{$m[1]}-{$m[2]}-{$m[3]} {$m[4]}:{$m[5]}:{$m[6]}";
            if ($m[7] === 'Z') {
                $dt = new DateTimeImmutable($dtStr, new DateTimeZone('UTC'));
                $dt = $dt->setTimezone(new DateTimeZone($this->timezone));
                return ['data' => $dt->format('Y-m-d'), 'hora' => $dt->format('H:i:s'), 'dia_inteiro' => $isDateOnly];
            }
            return ['data' => "{$m[1]}-{$m[2]}-{$m[3]}", 'hora' => "{$m[4]}:{$m[5]}:{$m[6]}", 'dia_inteiro' => $isDateOnly];
        }

        return null;
    }

    private function parseRruleIcs($rruleStr)
    {
        $res = [
            'tipo' => 'nenhuma',
            'intervalo' => 1,
            'dias_semana' => null,
            'dias_mes' => null,
            'fim' => null,
        ];
        if (trim((string) $rruleStr) === '') {
            return $res;
        }

        $pares = [];
        foreach (explode(';', strtoupper($rruleStr)) as $seg) {
            if (strpos($seg, '=') !== false) {
                list($k, $v) = explode('=', $seg, 2);
                $pares[trim($k)] = trim($v);
            }
        }

        $freq = $pares['FREQ'] ?? '';
        $res['intervalo'] = max(1, (int) ($pares['INTERVAL'] ?? 1));
        if (! empty($pares['UNTIL']) && preg_match('/^(\d{4})(\d{2})(\d{2})/', $pares['UNTIL'], $mu)) {
            $res['fim'] = "{$mu[1]}-{$mu[2]}-{$mu[3]}";
        }

        if ($freq === 'DAILY') {
            $res['tipo'] = 'diaria';
        } elseif ($freq === 'WEEKLY') {
            $res['tipo'] = 'semanal';
            $rev = ['SU' => '0', 'MO' => '1', 'TU' => '2', 'WE' => '3', 'TH' => '4', 'FR' => '5', 'SA' => '6'];
            $dias = [];
            foreach (explode(',', $pares['BYDAY'] ?? '') as $d) {
                $d2 = preg_replace('/[^A-Z]/', '', $d);
                if (isset($rev[$d2])) {
                    $dias[] = $rev[$d2];
                }
            }
            $res['dias_semana'] = ! empty($dias) ? implode(',', array_unique($dias)) : null;
        } elseif ($freq === 'MONTHLY') {
            $res['tipo'] = 'mensal_dias';
            $res['dias_mes'] = $this->sanitizarListaInteiros($pares['BYMONTHDAY'] ?? '', 1, 31) ?: null;
        }

        return $res;
    }

    private function baixarUrlExterna($url)
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 4,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_USERAGENT => 'MapOS-AgendaFluxos/1.0',
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($body !== false && $code >= 200 && $code < 400) {
                return $body;
            }
        }

        if (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
            $ctx = stream_context_create([
                'http' => ['timeout' => 10, 'user_agent' => 'MapOS-AgendaFluxos/1.0'],
            ]);
            $body = @file_get_contents($url, false, $ctx);
            if ($body !== false) {
                return $body;
            }
        }

        return false;
    }

    private function escaparTextoIcs($txt)
    {
        $txt = str_replace(['\\', ';', ',', "\r\n", "\r", "\n"], ['\\\\', '\;', '\,', '\n', '\n', '\n'], (string) $txt);
        return $txt;
    }

    private function desescaparTextoIcs($txt)
    {
        return str_replace(['\n', '\N', '\;', '\,', '\\\\'], ["\n", "\n", ';', ',', '\\'], (string) $txt);
    }

    public function normalizarDataSql($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $raw, $m)) {
            if (checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return "{$m[1]}-{$m[2]}-{$m[3]}";
            }
        }
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $raw, $m)) {
            if (checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                return "{$m[3]}-{$m[2]}-{$m[1]}";
            }
        }

        return null;
    }

    public function normalizarHoraSql($raw)
    {
        $raw = trim((string) $raw);
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?/', $raw, $m)) {
            $h = min(23, max(0, (int) $m[1]));
            $i = min(59, max(0, (int) $m[2]));
            $s = isset($m[3]) ? min(59, max(0, (int) $m[3])) : 0;
            return sprintf('%02d:%02d:%02d', $h, $i, $s);
        }

        return '09:00:00';
    }

    private function sanitizarListaInteiros($raw, $min, $max)
    {
        $arr = is_array($raw) ? $raw : explode(',', (string) $raw);
        $validos = [];
        foreach ($arr as $v) {
            $vStr = trim((string) $v);
            if ($vStr === '' || ! is_numeric($vStr)) {
                continue;
            }
            $n = (int) $vStr;
            if ($n >= $min && $n <= $max) {
                $validos[$n] = $n;
            }
        }
        ksort($validos);

        return implode(',', $validos);
    }

    public function buscarOsParaVinculo($termo = '', $limit = 15)
    {
        if (! $this->db->table_exists('os')) {
            return [];
        }

        $termo = trim((string) $termo);
        $limit = max(1, min(30, (int) $limit));

        $this->db->select('os.idOs, os.status, os.dataInicial, os.descricaoProduto, os.defeito, clientes.nomeCliente')
            ->from('os')
            ->join('clientes', 'clientes.idClientes = os.clientes_id', 'left');

        if ($termo !== '') {
            $termoNum = preg_replace('/[^0-9]/', '', $termo);
            $this->db->group_start();
            if ($termoNum !== '' && ctype_digit($termoNum)) {
                $this->db->where('os.idOs', (int) $termoNum);
                $this->db->or_like('clientes.nomeCliente', $termo);
            } else {
                $this->db->like('clientes.nomeCliente', $termo);
            }
            $this->db->or_like('os.descricaoProduto', $termo);
            $this->db->or_like('os.defeito', $termo);
            $this->db->group_end();
        }

        $rows = $this->db->order_by('os.idOs', 'DESC')
            ->limit($limit)
            ->get()
            ->result();

        $itens = [];
        foreach ($rows as $row) {
            $nomeCli = $this->limparTextoCurto($row->nomeCliente ?? '');
            $itens[] = [
                'idOs' => (int) $row->idOs,
                'nomeCliente' => $nomeCli !== '' ? $nomeCli : 'Consumidor Final',
                'status' => $this->limparTextoCurto($row->status ?? ''),
                'dataInicial' => ! empty($row->dataInicial) ? date('d/m/Y', strtotime($row->dataInicial)) : '',
                'descricao_produto' => $this->limparTextoCurto($row->descricaoProduto ?? ''),
                'defeito_texto' => $this->limparTextoCurto($row->defeito ?? ''),
            ];
        }

        return $itens;
    }

    private function limparTextoCurto($html)
    {
        $raw = (string) $html;
        if ($raw === '') {
            return '';
        }
        $raw = preg_replace('/<(?:br|\/p|\/div|\/li)\b[^>]*>/i', ' ', $raw);
        $plain = strip_tags($raw);
        $plain = html_entity_decode($plain, ENT_QUOTES, 'UTF-8');
        $plain = preg_replace('/\s+/u', ' ', $plain);

        return trim((string) $plain);
    }

    private function gerarSlug($texto)
    {
        $s = strtolower(trim($texto));
        $map = [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e',
            'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c',
        ];
        $s = strtr($s, $map);
        $s = preg_replace('/[^a-z0-9]+/', '_', $s);
        $s = trim($s, '_');

        return substr($s ?: 'fluxo', 0, 50) . '_' . substr(md5((string) microtime(true)), 0, 5);
    }
}
