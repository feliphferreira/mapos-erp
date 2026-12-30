<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Biblioteca unificada da Central de Notificações Flutuante ERP (v2).
 * Reúne ocorrências pendentes de múltiplos módulos respeitando permissões,
 * preferências por usuário, snooze/visto hoje e cobrança WhatsApp no Financeiro.
 */
class Notificacoes_lib
{
    private const MAX_ITENS_POR_MODULO = 20;

    private const MODULOS_PERMITIDOS = [
        'agenda',
        'pos_servico',
        'financeiro',
        'os',
        'estoque',
        'pedido_compra',
        'backup',
    ];

    private const INTERVALOS_PERMITIDOS = [0, 120, 180, 300];

    /** @var CI_Controller */
    private $CI;

    /** @var bool */
    private static $schemaChecked = false;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    /**
     * Garante tabelas auxiliares da Central de Notificações com cache de sessão isolado por banco.
     */
    public function ensureSchema(): void
    {
        if (self::$schemaChecked) {
            return;
        }
        $dbName = (string) ($this->CI->db->database ?? 'default');
        $sessKey = 'notif_hub_schema_v1_' . $dbName;
        if ($this->CI->session->userdata($sessKey) === '1'
            && $this->CI->db->table_exists('notificacoes_preferencias')
            && $this->CI->db->table_exists('notificacoes_estado')
            && $this->CI->db->table_exists('notificacoes_cobrancas_log')
        ) {
            self::$schemaChecked = true;
            return;
        }

        if (! $this->CI->db->table_exists('notificacoes_preferencias')) {
            $this->CI->db->query("
                CREATE TABLE IF NOT EXISTS `notificacoes_preferencias` (
                    `usuario_id` INT NOT NULL,
                    `modulos_ocultos` TEXT NULL,
                    `som_ativo` TINYINT(1) NOT NULL DEFAULT 1,
                    `desktop_ativo` TINYINT(1) NOT NULL DEFAULT 0,
                    `intervalo_seg` SMALLINT UNSIGNED NOT NULL DEFAULT 180,
                    `updated_at` DATETIME NOT NULL,
                    PRIMARY KEY (`usuario_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        if (! $this->CI->db->table_exists('notificacoes_estado')) {
            $this->CI->db->query("
                CREATE TABLE IF NOT EXISTS `notificacoes_estado` (
                    `id` INT NOT NULL AUTO_INCREMENT,
                    `usuario_id` INT NOT NULL,
                    `item_chave` VARCHAR(80) NOT NULL,
                    `acao` VARCHAR(20) NOT NULL,
                    `ocultar_ate` DATETIME NOT NULL,
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_notif_user_item` (`usuario_id`, `item_chave`),
                    KEY `idx_notif_ocultar_ate` (`ocultar_ate`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        if (! $this->CI->db->table_exists('notificacoes_cobrancas_log')) {
            $this->CI->db->query("
                CREATE TABLE IF NOT EXISTS `notificacoes_cobrancas_log` (
                    `id` INT NOT NULL AUTO_INCREMENT,
                    `lancamento_id` INT NOT NULL,
                    `usuario_id` INT NULL,
                    `enviado_em` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_notif_cobranca_lanc` (`lancamento_id`, `enviado_em`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        $this->CI->session->set_userdata($sessKey, '1');
        self::$schemaChecked = true;
    }

    public function obterPreferenciasUsuario(int $usuarioId): array
    {
        $padrao = [
            'modulos_ocultos' => [],
            'som_ativo' => true,
            'desktop_ativo' => false,
            'intervalo_seg' => 180,
        ];

        if ($usuarioId <= 0) {
            return $padrao;
        }

        try {
            $this->ensureSchema();
            $row = $this->CI->db
                ->where('usuario_id', $usuarioId)
                ->limit(1)
                ->get('notificacoes_preferencias')
                ->row();
            if (! $row) {
                return $padrao;
            }

            $ocultos = [];
            $decoded = json_decode((string) ($row->modulos_ocultos ?? '[]'), true);
            if (is_array($decoded)) {
                foreach ($decoded as $id) {
                    if (is_string($id) && in_array($id, self::MODULOS_PERMITIDOS, true)) {
                        $ocultos[] = $id;
                    }
                }
            }
            $intervalo = (int) ($row->intervalo_seg ?? 180);
            if (! in_array($intervalo, self::INTERVALOS_PERMITIDOS, true)) {
                $intervalo = 180;
            }

            return [
                'modulos_ocultos' => array_values(array_unique($ocultos)),
                'som_ativo' => ((int) ($row->som_ativo ?? 0)) === 1,
                'desktop_ativo' => ((int) ($row->desktop_ativo ?? 0)) === 1,
                'intervalo_seg' => $intervalo,
            ];
        } catch (\Throwable $e) {
            log_message('debug', 'Notificacoes_lib::obterPreferenciasUsuario - ' . $e->getMessage());
            return $padrao;
        }
    }

    public function salvarPreferenciasUsuario(int $usuarioId, array $dados): array
    {
        $this->ensureSchema();

        $ocultosRaw = $dados['modulos_ocultos'] ?? [];
        if (is_string($ocultosRaw)) {
            $decoded = json_decode($ocultosRaw, true);
            $ocultosRaw = is_array($decoded) ? $decoded : [];
        }
        $ocultos = [];
        if (is_array($ocultosRaw)) {
            foreach ($ocultosRaw as $id) {
                if (is_string($id) && in_array($id, self::MODULOS_PERMITIDOS, true)) {
                    $ocultos[] = $id;
                }
            }
        }
        $ocultos = array_values(array_unique($ocultos));

        $somAtivo = ! empty($dados['som_ativo']) && (string) $dados['som_ativo'] !== '0' && $dados['som_ativo'] !== 'false' ? 1 : 0;
        $desktopAtivo = ! empty($dados['desktop_ativo']) && (string) $dados['desktop_ativo'] !== '0' && $dados['desktop_ativo'] !== 'false' ? 1 : 0;
        $intervalo = (int) ($dados['intervalo_seg'] ?? 180);
        if (! in_array($intervalo, self::INTERVALOS_PERMITIDOS, true)) {
            $intervalo = 180;
        }

        $agora = date('Y-m-d H:i:s');
        $payload = [
            'usuario_id' => $usuarioId,
            'modulos_ocultos' => json_encode($ocultos),
            'som_ativo' => $somAtivo,
            'desktop_ativo' => $desktopAtivo,
            'intervalo_seg' => $intervalo,
            'updated_at' => $agora,
        ];

        $existe = $this->CI->db
            ->where('usuario_id', $usuarioId)
            ->limit(1)
            ->get('notificacoes_preferencias')
            ->num_rows() > 0;

        if ($existe) {
            $this->CI->db->where('usuario_id', $usuarioId)->update('notificacoes_preferencias', $payload);
        } else {
            $this->CI->db->insert('notificacoes_preferencias', $payload);
        }

        return [
            'modulos_ocultos' => $ocultos,
            'som_ativo' => $somAtivo === 1,
            'desktop_ativo' => $desktopAtivo === 1,
            'intervalo_seg' => $intervalo,
        ];
    }

    public function registrarAcaoItem(int $usuarioId, string $itemChave, string $acao): array
    {
        $this->ensureSchema();

        $itemChave = preg_replace('/[^a-zA-Z0-9_\-:]/', '', trim($itemChave));
        if ($usuarioId <= 0 || $itemChave === '' || strlen($itemChave) > 80) {
            return ['ok' => false, 'message' => 'Item inválido'];
        }
        if (! in_array($acao, ['adiar_2h', 'visto_hoje'], true)) {
            return ['ok' => false, 'message' => 'Ação inválida'];
        }

        $agora = date('Y-m-d H:i:s');
        $ocultarAte = $acao === 'adiar_2h'
            ? date('Y-m-d H:i:s', time() + 7200)
            : date('Y-m-d 23:59:59');

        $sql = "INSERT INTO `notificacoes_estado` (`usuario_id`, `item_chave`, `acao`, `ocultar_ate`, `created_at`)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE `acao` = VALUES(`acao`), `ocultar_ate` = VALUES(`ocultar_ate`), `created_at` = VALUES(`created_at`)";
        $this->CI->db->query($sql, [$usuarioId, $itemChave, $acao, $ocultarAte, $agora]);

        return [
            'ok' => true,
            'item_chave' => $itemChave,
            'acao' => $acao,
            'ocultar_ate' => $ocultarAte,
            'ocultas_count' => $this->contarOcultasUsuario($usuarioId),
        ];
    }

    public function restaurarOcultasUsuario(int $usuarioId): int
    {
        $this->ensureSchema();
        if ($usuarioId <= 0) {
            return 0;
        }
        $this->CI->db
            ->where('usuario_id', $usuarioId)
            ->where('ocultar_ate >=', date('Y-m-d H:i:s'))
            ->delete('notificacoes_estado');

        return (int) $this->CI->db->affected_rows();
    }

    public function registrarCobrancaFinanceiro(int $lancamentoId, int $usuarioId): bool
    {
        $this->ensureSchema();
        if ($lancamentoId <= 0) {
            return false;
        }
        return (bool) $this->CI->db->insert('notificacoes_cobrancas_log', [
            'lancamento_id' => $lancamentoId,
            'usuario_id' => $usuarioId > 0 ? $usuarioId : null,
            'enviado_em' => date('Y-m-d H:i:s'),
        ]);
    }

    private function contarOcultasUsuario(int $usuarioId): int
    {
        if ($usuarioId <= 0 || ! $this->CI->db->table_exists('notificacoes_estado')) {
            return 0;
        }

        return (int) $this->CI->db
            ->where('usuario_id', $usuarioId)
            ->where('ocultar_ate >=', date('Y-m-d H:i:s'))
            ->count_all_results('notificacoes_estado');
    }

    private function obterMapaOcultos(int $usuarioId): array
    {
        if ($usuarioId <= 0) {
            return [];
        }
        try {
            $agora = date('Y-m-d H:i:s');
            // Limpeza ocasional leve de registros vencidos
            if (mt_rand(1, 20) === 1) {
                $this->CI->db->where('ocultar_ate <', $agora)->delete('notificacoes_estado');
            }
            $rows = $this->CI->db
                ->select('item_chave, acao, ocultar_ate')
                ->where('usuario_id', $usuarioId)
                ->where('ocultar_ate >=', $agora)
                ->get('notificacoes_estado')
                ->result();
            $map = [];
            foreach ($rows as $r) {
                $map[(string) $r->item_chave] = (string) $r->ocultar_ate;
            }
            return $map;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Retorna resumo agrupado por módulo para o usuário autenticado.
     */
    public function obterResumoUsuario(): array
    {
        $usuarioId = (int) $this->CI->session->userdata('id_admin');
        try {
            $this->ensureSchema();
        } catch (\Throwable $e) {
            log_message('debug', 'Notificacoes_lib::ensureSchema - ' . $e->getMessage());
        }

        $preferencias = $this->obterPreferenciasUsuario($usuarioId);
        $modulosOcultos = $preferencias['modulos_ocultos'];
        $ocultosMap = $this->obterMapaOcultos($usuarioId);

        $modulos = [];
        $catalogoModulos = [];
        $totalGeral = 0;
        $totalUrgentes = 0;
        $ocultasNoResultado = 0;

        $definicoes = [
            ['id' => 'agenda', 'perm' => 'vAgenda', 'titulo' => 'Agenda', 'icone' => 'bx-calendar-event', 'cor' => '#0284c7', 'metodo' => 'coletarAgenda'],
            ['id' => 'pos_servico', 'perm' => 'vPosServico', 'titulo' => 'Pós-Serviço', 'icone' => 'bx-heart-circle', 'cor' => '#15803d', 'metodo' => 'coletarPosServico'],
            ['id' => 'financeiro', 'perm' => 'vLancamento', 'titulo' => 'Financeiro', 'icone' => 'bx-wallet', 'cor' => '#b45309', 'metodo' => 'coletarFinanceiro'],
            ['id' => 'os', 'perm' => 'vOs', 'titulo' => 'Ordens de Serviço', 'icone' => 'bx-wrench', 'cor' => '#334155', 'metodo' => 'coletarOs'],
            ['id' => 'estoque', 'perm' => 'vProduto', 'titulo' => 'Estoque Crítico', 'icone' => 'bx-package', 'cor' => '#c2410c', 'metodo' => 'coletarEstoque'],
            ['id' => 'pedido_compra', 'perm' => 'vPedidoCompra', 'titulo' => 'Pedidos de Clientes', 'icone' => 'bx-notepad', 'cor' => '#4338ca', 'metodo' => 'coletarPedidosCompra'],
            ['id' => 'backup', 'perm' => 'cBackup|cSistema', 'titulo' => 'Backup', 'icone' => 'bx-cloud-download', 'cor' => '#0f766e', 'metodo' => 'coletarBackup'],
        ];

        foreach ($definicoes as $def) {
            if (! $this->temPermissao($def['perm'])) {
                continue;
            }
            $habilitado = ! in_array($def['id'], $modulosOcultos, true);
            $modulo = null;
            $totalBruto = 0;

            try {
                $modulo = $this->{$def['metodo']}();
                if (is_array($modulo) && ! empty($modulo['itens'])) {
                    $totalBruto = count($modulo['itens']);
                }
            } catch (\Throwable $e) {
                log_message('debug', 'Notificacoes_lib::' . $def['metodo'] . ' - ' . $e->getMessage());
            }

            $catalogoModulos[] = [
                'id' => $def['id'],
                'titulo' => $def['titulo'],
                'icone' => $def['icone'],
                'cor' => $def['cor'],
                'habilitado' => $habilitado,
                'total_bruto' => $totalBruto,
            ];

            if (! $habilitado || ! is_array($modulo) || empty($modulo['itens'])) {
                continue;
            }

            $visiveis = [];
            foreach ($modulo['itens'] as $it) {
                $chave = (string) ($it['id'] ?? '');
                if ($chave !== '' && isset($ocultosMap[$chave])) {
                    $ocultasNoResultado++;
                    continue;
                }
                $visiveis[] = $it;
            }

            if (empty($visiveis)) {
                continue;
            }

            $modulo['itens'] = $visiveis;
            $modulo['total'] = count($visiveis);
            $urgentes = 0;
            foreach ($visiveis as $it) {
                if (! empty($it['urgente'])) {
                    $urgentes++;
                }
            }
            $modulo['urgentes'] = $urgentes;
            $totalGeral += $modulo['total'];
            $totalUrgentes += $urgentes;
            $modulos[] = $modulo;
        }

        $ocultasTotal = max($ocultasNoResultado, $this->contarOcultasUsuario($usuarioId));

        return [
            'ok' => true,
            'total' => $totalGeral,
            'urgentes' => $totalUrgentes,
            'ocultas_count' => $ocultasTotal,
            'gerado_em' => date('Y-m-d H:i:s'),
            'preferencias' => $preferencias,
            'catalogo_modulos' => $catalogoModulos,
            'modulos' => $modulos,
        ];
    }

    private function temPermissao(string $chave): bool
    {
        if (! isset($this->CI->permission)) {
            $this->CI->load->library('permission');
        }

        $permissao = $this->CI->session->userdata('permissao');
        if (strpos($chave, '|') !== false) {
            foreach (explode('|', $chave) as $part) {
                $part = trim($part);
                if ($part !== '' && $this->CI->permission->checkPermission($permissao, $part)) {
                    return true;
                }
            }

            return false;
        }

        return (bool) $this->CI->permission->checkPermission($permissao, $chave);
    }

    private function limparTexto($texto, int $maxLen = 0): string
    {
        $limpo = html_entity_decode((string) $texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $limpo = strip_tags($limpo);
        $limpo = preg_replace('/\s+/u', ' ', $limpo);
        $limpo = trim((string) $limpo);

        if ($maxLen > 0 && mb_strlen($limpo) > $maxLen) {
            $limpo = rtrim(mb_substr($limpo, 0, max(1, $maxLen - 3))) . '...';
        }

        return $limpo;
    }

    private function normalizarTelefone(string $bruto): string
    {
        $digits = preg_replace('/\D/', '', $bruto);
        $len = strlen($digits);
        if ($len < 10 || $len > 15) {
            return '';
        }
        if (($len === 12 || $len === 13) && strpos($digits, '55') === 0) {
            return $digits;
        }
        if ($len === 10 || $len === 11) {
            return '55' . $digits;
        }

        return $digits;
    }

    private function extrairWhatsapp(string $celular, string $telefone = ''): string
    {
        $zap = $this->normalizarTelefone($celular);
        if ($zap !== '') {
            return $zap;
        }

        return $this->normalizarTelefone($telefone);
    }

    private function obterNomeEmitente(): string
    {
        $this->CI->load->model('Mapos_model');
        $emitente = $this->CI->Mapos_model->getEmitente();

        return $this->limparTexto(
            ($emitente && ! empty($emitente->nome)) ? $emitente->nome : ($this->CI->config->item('app_name') ?: 'Map-OS')
        );
    }

    private function coletarAgenda(): ?array
    {
        if (! $this->CI->db->table_exists('agenda_eventos')) {
            return null;
        }

        $this->CI->load->model('Agenda_model');
        if (method_exists($this->CI->Agenda_model, 'ensureSchema')) {
            $this->CI->Agenda_model->ensureSchema();
        }

        $hoje = date('Y-m-d');
        $agoraTs = time();
        $inicio = date('Y-m-d', strtotime('-7 days'));
        $brutos = $this->CI->Agenda_model->listarItensPeriodo($inicio, $hoje);
        if (empty($brutos) || ! is_array($brutos)) {
            return null;
        }

        $temPermOs = $this->temPermissao('vOs');
        $podeEditarAgenda = $this->temPermissao('eOs') || $this->temPermissao('aOs');
        $filtrados = [];

        foreach ($brutos as $ev) {
            $props = is_array($ev['extendedProps'] ?? null) ? $ev['extendedProps'] : [];
            if (! empty($props['concluido'])) {
                continue;
            }
            $tipoItem = (string) ($props['tipo_item'] ?? '');
            $dataIni = substr((string) ($props['data_inicio'] ?? ($ev['start'] ?? '')), 0, 10);
            if ($dataIni === '' || $dataIni > $hoje) {
                continue;
            }
            $dataFim = substr((string) ($props['data_fim'] ?? $dataIni), 0, 10) ?: $dataIni;

            $fluxoOrigem = (string) ($props['fluxo_origem'] ?? '');
            $fluxoNome = $this->limparTexto($props['fluxo_nome'] ?? '', 40);
            $tipoRotulo = (string) ($props['tipo_rotulo'] ?? 'padrao');
            $permiteConcluir = ! isset($props['permite_concluir']) || (bool) $props['permite_concluir'];
            $isOnibusOuTransporte = (bool) preg_match('/\b(onibus|ônibus|transporte|rota|viagem|van)\b/iu', $fluxoNome);

            // Horários de ônibus/permanência nunca entram na contagem nem nas notificações
            if ($tipoRotulo === 'permanencia' || $isOnibusOuTransporte) {
                continue;
            }

            $horaIni = trim((string) ($props['hora_inicio'] ?? ''));
            $horaFim = trim((string) ($props['hora_fim'] ?? ''));
            $diaInteiro = ! empty($props['dia_inteiro']) || ! empty($props['sem_horario']);
            $temHorario = ! $diaInteiro && $horaIni !== '' && $horaIni !== '00:00';

            // O.S. sem horário já aparece no módulo Ordens de Serviço (evita redundância);
            // O.S. agendada com horário entra na Agenda para alertas de início e tempo vencido.
            if ($temPermOs && $tipoItem === 'os' && ! $temHorario) {
                continue;
            }

            $isAgendaGeral = ($fluxoOrigem === 'sistema_os' || mb_stripos($fluxoNome, 'geral') !== false);

            // Fluxos auxiliares fora da Agenda Geral não ficam marcados como atrasados
            if (! $isAgendaGeral && $dataIni < $hoje) {
                continue;
            }

            $osId = ! empty($props['os_id']) ? (int) $props['os_id'] : 0;
            $eventoId = ! empty($props['evento_id']) ? (int) $props['evento_id'] : 0;
            $isOsAgendada = ($tipoItem === 'os' || $osId > 0);

            if ($tipoItem === 'os') {
                $cliNome = $this->limparTexto($props['cliente_nome'] ?? '', 48);
                $titulo = $osId > 0
                    ? ('OS #' . $osId . ($cliNome !== '' ? ' — ' . $cliNome : ''))
                    : $this->limparTexto($props['titulo'] ?? ($ev['title'] ?? 'Ordem de Serviço'), 80);
                $local = $this->limparTexto($props['tecnico_nome'] ?? '', 44);
                $statusOs = $this->limparTexto($props['status_os'] ?? '', 28);
                $subtituloParts = array_filter([$statusOs, $local], static function ($v) {
                    return $v !== '';
                });
                $detalhe = $this->limparTexto($props['descricao_produto'] ?? ($props['agendamento_obs'] ?? ''), 95);
            } else {
                $titulo = $this->limparTexto($props['titulo'] ?? ($ev['title'] ?? 'Compromisso'), 80);
                $local = $this->limparTexto($props['local_ou_veiculo'] ?? ($props['os_cliente'] ?? ''), 52);
                $subtituloParts = array_filter([$fluxoNome, $local], static function ($v) {
                    return $v !== '';
                });
                $detalhe = $this->limparTexto($props['descricao'] ?? '', 95);
            }

            $horaIniHm = $temHorario ? substr($horaIni, 0, 5) : '';
            $horaFimHm = ($temHorario && $horaFim !== '') ? substr($horaFim, 0, 5) : '';
            $inicioTs = ($temHorario && $horaIniHm !== '') ? strtotime($dataIni . ' ' . $horaIniHm . ':00') : false;
            $fimTs = false;
            if ($temHorario && $inicioTs) {
                $fimTs = $horaFimHm !== '' ? strtotime($dataFim . ' ' . $horaFimHm . ':00') : ($inicioTs + 3600);
                if (! $fimTs || $fimTs <= $inicioTs) {
                    $fimTs = $inicioTs + 1800;
                }
            }

            $alertaFase = 'normal';
            $urgente = false;
            $sortPrefix = '03_';

            if ($isAgendaGeral && $dataIni < $hoje) {
                $dias = (int) round((strtotime($hoje) - strtotime($dataIni)) / 86400);
                $badge = $dias === 1 ? 'Atrasado 1 dia' : "Atrasado {$dias} dias";
                $tone = 'danger';
                $urgente = true;
                $alertaFase = $isOsAgendada ? 'tempo_vencido' : 'normal';
                $sortPrefix = $isOsAgendada ? '00_' : '02_';
            } elseif ($temHorario && $fimTs && $agoraTs >= $fimTs) {
                $badge = $horaFimHm !== '' ? ('Tempo vencido · ' . $horaFimHm) : 'Tempo vencido';
                $tone = 'danger';
                $urgente = true;
                $alertaFase = 'tempo_vencido';
                $sortPrefix = '00_';
            } elseif ($temHorario && $inicioTs && $agoraTs >= ($inicioTs - 900) && $agoraTs < $inicioTs) {
                $minFaltam = max(1, (int) ceil(($inicioTs - $agoraTs) / 60));
                $badge = "Inicia em {$minFaltam} min";
                $tone = 'warning';
                $alertaFase = 'inicio_proximo';
                $sortPrefix = '01_';
            } elseif ($temHorario && $inicioTs && $fimTs && $agoraTs >= $inicioTs && $agoraTs < $fimTs) {
                $badge = $horaFimHm !== '' ? ("Em andamento · {$horaIniHm}–{$horaFimHm}") : ("Iniciou · {$horaIniHm}");
                $tone = 'info';
                $alertaFase = ($agoraTs <= ($inicioTs + 900)) ? 'em_inicio' : 'normal';
                $sortPrefix = '01_';
            } elseif (! $temHorario) {
                $badge = 'Hoje';
                $tone = 'info';
            } else {
                $badge = 'Hoje ' . $horaIniHm;
                $tone = 'info';
            }

            $acoes = [];
            if ($osId > 0 && $temPermOs) {
                $acoes[] = [
                    'label' => 'Ver O.S.',
                    'url' => site_url('os/visualizar/' . $osId),
                    'icone' => 'bx-wrench',
                    'tipo' => 'secondary',
                ];
            }
            $acoes[] = [
                'label' => 'Abrir Agenda',
                'url' => site_url('agenda'),
                'icone' => 'bx-calendar-event',
                'tipo' => 'primary',
            ];

            $itemAgenda = [
                'id' => (string) ($ev['id'] ?? ('ag_' . md5($titulo . $dataIni))),
                'titulo' => $titulo,
                'subtitulo' => implode(' • ', $subtituloParts),
                'detalhe' => $detalhe,
                'badge' => $badge,
                'badge_tone' => $tone,
                'urgente' => $urgente,
                'is_os_agendada' => $isOsAgendada,
                'alerta_fase' => $alertaFase,
                'inicio_iso' => ($temHorario && $inicioTs) ? date('Y-m-d\TH:i:s', $inicioTs) : null,
                'fim_iso' => ($temHorario && $fimTs) ? date('Y-m-d\TH:i:s', $fimTs) : null,
                'hora_inicio_hm' => $horaIniHm,
                'hora_fim_hm' => $horaFimHm,
                'sort_key' => $sortPrefix . $dataIni . '_' . ($horaIniHm ?: '23:59'),
                'acoes' => $acoes,
            ];

            if ($podeEditarAgenda && $permiteConcluir) {
                if ($tipoItem === 'os' && $osId > 0) {
                    $itemAgenda['agenda_concluir'] = [
                        'tipo_item' => 'os',
                        'id' => $osId,
                        'data_original' => $dataIni,
                    ];
                } elseif ($eventoId > 0) {
                    $itemAgenda['agenda_concluir'] = [
                        'tipo_item' => 'fluxo_evento',
                        'id' => $eventoId,
                        'data_original' => (string) ($props['data_original'] ?? $dataIni),
                    ];
                }
            }

            $filtrados[] = $itemAgenda;
        }

        if (empty($filtrados)) {
            return null;
        }

        usort($filtrados, static function ($a, $b) {
            return strcmp($a['sort_key'], $b['sort_key']);
        });
        $filtrados = array_slice($filtrados, 0, self::MAX_ITENS_POR_MODULO);
        foreach ($filtrados as &$item) {
            unset($item['sort_key']);
        }
        unset($item);

        return [
            'id' => 'agenda',
            'titulo' => 'Agenda',
            'icone' => 'bx-calendar-event',
            'cor' => '#0284c7',
            'url_painel' => site_url('agenda'),
            'itens' => $filtrados,
        ];
    }

    private function coletarPosServico(): ?array
    {
        $this->CI->load->model('Pos_servico_model', 'pos_servico_model');
        if (method_exists($this->CI->pos_servico_model, 'ensureSchema')) {
            $this->CI->pos_servico_model->ensureSchema();
        }

        $configs = $this->CI->pos_servico_model->getConfigs();
        if (($configs['pos_popup_ativo'] ?? '1') !== '1') {
            return null;
        }

        $nomeEmitente = $this->obterNomeEmitente();

        $pendentes = $this->CI->pos_servico_model->getListaPosServico([
            'janela' => 'elegiveis',
            'status' => 'pendente',
            'dias_minimos' => $configs['pos_dias_apos'],
            'dias_maximo' => $configs['pos_dias_maximo'],
            'limit' => self::MAX_ITENS_POR_MODULO,
        ]);

        $itens = [];
        $osJaListadas = [];

        foreach ($pendentes as $row) {
            $oid = (int) $row->idOs;
            $osJaListadas[$oid] = true;

            $cliente = $this->limparTexto($row->nomeCliente ?? 'Cliente', 60);
            $aparelho = $this->limparTexto(
                ! empty($row->modelo_aparelho)
                    ? $row->modelo_aparelho
                    : (! empty($row->checklist_modelo) ? $row->checklist_modelo : ($row->descricaoProduto ?? '')),
                56
            );
            if ($aparelho === '') {
                $aparelho = $this->limparTexto($row->lista_servicos ?? 'Serviço técnico', 56);
            }
            $servicos = $this->limparTexto(
                ! empty($row->lista_servicos) ? $row->lista_servicos : (! empty($row->lista_produtos) ? $row->lista_produtos : $aparelho),
                90
            );
            $dias = (int) ($row->dias_faturado ?? 0);
            $zap = $this->extrairWhatsapp((string) ($row->celular_cliente ?? ''), (string) ($row->telefone_cliente ?? ''));

            $msgFeedback = $this->montarMensagemPos($configs['pos_msg_feedback'] ?? '', $row, $configs, $nomeEmitente);
            $msgGoogle = $this->montarMensagemPos($configs['pos_msg_google'] ?? '', $row, $configs, $nomeEmitente);
            $urlFeedback = $zap !== ''
                ? 'https://api.whatsapp.com/send?phone=' . $zap . '&text=' . rawurlencode($msgFeedback)
                : site_url('pos_servico?focus_os=' . $oid . '&abrir_whats=feedback');
            $urlGoogle = $zap !== ''
                ? 'https://api.whatsapp.com/send?phone=' . $zap . '&text=' . rawurlencode($msgGoogle)
                : site_url('pos_servico?focus_os=' . $oid . '&abrir_whats=google');

            $acoes = [
                [
                    'label' => 'Feedback',
                    'url' => $urlFeedback,
                    'icone' => 'bxl-whatsapp',
                    'tipo' => 'whatsapp',
                    'externo' => ($zap !== ''),
                    'pos_log' => $zap !== '' ? ['os_id' => $oid, 'tipo' => 'feedback'] : null,
                ],
                [
                    'label' => 'Google',
                    'url' => $urlGoogle,
                    'icone' => 'bx-star',
                    'tipo' => 'secondary',
                    'externo' => ($zap !== ''),
                    'pos_log' => $zap !== '' ? ['os_id' => $oid, 'tipo' => 'google'] : null,
                ],
            ];

            $itens[] = [
                'id' => 'pos_' . $oid,
                'os_id' => $oid,
                'item_tipo' => 'pos_servico',
                'titulo' => $cliente,
                'subtitulo' => 'OS #' . $oid . ' • ' . $aparelho,
                'detalhe' => $servicos,
                'badge' => $dias === 1 ? 'Faz 1 dia' : "Faz {$dias} dias",
                'badge_tone' => $dias >= 14 ? 'warning' : 'success',
                'urgente' => ($dias >= 14),
                'url_item' => site_url('pos_servico?focus_os=' . $oid),
                'acoes' => $acoes,
            ];
        }

        $retornos = $this->CI->pos_servico_model->getRetornosProximos(7, 14, 10);
        $prioritarios = [];
        $restantes = [];

        foreach ($retornos as $ret) {
            $oid = (int) $ret->idOs;
            if (isset($osJaListadas[$oid])) {
                continue;
            }
            $diasPara = (int) ($ret->dias_para_retorno ?? 0);
            if ($diasPara === 0) {
                $badge = 'Retorno hoje';
                $tone = 'warning';
                $urgente = false;
            } elseif ($diasPara === 1) {
                $badge = 'Retorno amanhã';
                $tone = 'info';
                $urgente = false;
            } elseif ($diasPara > 1) {
                $badge = "Em {$diasPara} dias";
                $tone = 'info';
                $urgente = false;
            } else {
                $atraso = abs($diasPara);
                $badge = $atraso === 1 ? 'Atrasado 1 dia' : "Atrasado {$atraso} dias";
                $tone = 'danger';
                $urgente = true;
            }

            $cliente = $this->limparTexto($ret->nomeCliente ?? 'Cliente', 60);
            $dataRetFmt = date('d/m/Y', strtotime((string) $ret->retorno_agendado_data));
            $motivo = $this->limparTexto(
                ! empty($ret->retorno_agendado_motivo) ? $ret->retorno_agendado_motivo : 'Revisão preventiva agendada',
                90
            );
            $aparelho = $this->limparTexto(
                ! empty($ret->modelo_aparelho) ? $ret->modelo_aparelho : ($ret->descricaoProduto ?? 'seu equipamento'),
                56
            );
            $zap = $this->extrairWhatsapp((string) ($ret->celular_cliente ?? ''), (string) ($ret->telefone_cliente ?? ''));
            $msgRet = "Olá, *{$cliente}*! Passando para lembrar da sua revisão preventiva referente à OS *#{$oid}* ({$aparelho}), prevista para *{$dataRetFmt}*. Gostaria de confirmar o melhor horário? — *{$nomeEmitente}*";
            $urlRet = $zap !== ''
                ? 'https://api.whatsapp.com/send?phone=' . $zap . '&text=' . rawurlencode($msgRet)
                : site_url('pos_servico?focus_os=' . $oid);

            $card = [
                'id' => 'ret_' . $oid,
                'os_id' => $oid,
                'item_tipo' => 'retorno',
                'titulo' => $cliente,
                'subtitulo' => 'OS #' . $oid . ' • ' . $aparelho,
                'detalhe' => $motivo,
                'badge' => $badge,
                'badge_tone' => $tone,
                'urgente' => $urgente,
                'url_item' => site_url('pos_servico?focus_os=' . $oid),
                'acoes' => [
                    [
                        'label' => 'Lembrar',
                        'url' => $urlRet,
                        'icone' => 'bxl-whatsapp',
                        'tipo' => 'whatsapp',
                        'externo' => ($zap !== ''),
                        'pos_log' => null,
                    ],
                    [
                        'label' => 'Abrir',
                        'url' => site_url('pos_servico?focus_os=' . $oid),
                        'icone' => 'bx-right-arrow-alt',
                        'tipo' => 'primary',
                    ],
                ],
            ];

            if ($diasPara <= 0) {
                $prioritarios[] = $card;
            } else {
                $restantes[] = $card;
            }
        }

        $finais = array_slice(array_merge($prioritarios, $itens, $restantes), 0, self::MAX_ITENS_POR_MODULO);
        if (empty($finais)) {
            return null;
        }

        return [
            'id' => 'pos_servico',
            'titulo' => 'Pós-Serviço',
            'icone' => 'bx-heart-circle',
            'cor' => '#15803d',
            'url_painel' => site_url('pos_servico'),
            'itens' => $finais,
        ];
    }

    private function montarMensagemPos($template, $item, array $configs, string $nomeEmitente): string
    {
        $nomeCliente = $this->limparTexto($item->nomeCliente ?? '');
        $aparelho = $this->limparTexto(
            ! empty($item->modelo_aparelho)
                ? $item->modelo_aparelho
                : (! empty($item->checklist_modelo) ? $item->checklist_modelo : ($item->descricaoProduto ?? ''))
        );
        if ($aparelho === '') {
            $aparelho = 'seu equipamento';
        }

        $servicos = $this->limparTexto(
            ! empty($item->lista_servicos)
                ? $item->lista_servicos
                : (! empty($item->lista_produtos) ? $item->lista_produtos : 'manutenção técnica')
        );

        $valorFinal = ((float) ($item->valor_desconto ?? 0)) > 0
            ? (float) $item->valor_desconto
            : ((float) ($item->totalProdutos ?? 0) + (float) ($item->totalServicos ?? 0));
        $valorFormatado = 'R$ ' . number_format($valorFinal, 2, ',', '.');

        $cupomCodigo = ! empty($item->cupom_codigo)
            ? $item->cupom_codigo
            : $this->CI->pos_servico_model->gerarCodigoCupom($item->idOs, $nomeCliente);

        $cupomTipo = ! empty($item->cupom_tipo) ? $item->cupom_tipo : ($configs['pos_cupom_padrao_tipo'] ?? 'porcento');
        $cupomVal = (! empty($item->cupom_valor) && $item->cupom_valor > 0)
            ? $item->cupom_valor
            : ($configs['pos_cupom_padrao_valor'] ?? 10);
        $cupomDescontoStr = $cupomTipo === 'real'
            ? 'R$ ' . number_format((float) $cupomVal, 2, ',', '.')
            : rtrim(rtrim(number_format((float) $cupomVal, 2, ',', '.'), '0'), ',') . '% OFF';

        $cupomValidadeStr = ! empty($item->cupom_validade)
            ? date('d/m/Y', strtotime((string) $item->cupom_validade))
            : date('d/m/Y', strtotime('+' . ($configs['pos_cupom_padrao_dias'] ?? 30) . ' days'));

        $linkGoogle = ! empty($configs['pos_google_maps_url']) ? $configs['pos_google_maps_url'] : '[Link do Google Maps]';
        $linkInsta = ! empty($configs['pos_instagram_url']) ? $configs['pos_instagram_url'] : '@' . preg_replace('/\s+/', '', strtolower($nomeEmitente));

        $map = [
            '{CLIENTE_NOME}' => $nomeCliente,
            '{NUMERO_OS}' => (string) $item->idOs,
            '{DIAS_CONCLUIDO}' => (string) max(1, (int) ($item->dias_faturado ?? 1)),
            '{APARELHO}' => $aparelho,
            '{SERVICOS}' => $servicos,
            '{VALOR_OS}' => $valorFormatado,
            '{EMITENTE}' => $nomeEmitente,
            '{LINK_GOOGLE}' => $linkGoogle,
            '{LINK_INSTAGRAM}' => $linkInsta,
            '{CUPOM_CODIGO}' => $cupomCodigo,
            '{CUPOM_DESCONTO}' => $cupomDescontoStr,
            '{CUPOM_VALIDADE}' => $cupomValidadeStr,
        ];

        $texto = str_replace(array_keys($map), array_values($map), (string) $template);
        $texto = preg_replace('/\?{3,}\x{FE0F}?\s*/u', '', $texto);

        return trim((string) $texto);
    }

    private function coletarFinanceiro(): ?array
    {
        if (! $this->CI->db->table_exists('lancamentos')) {
            return null;
        }

        $hasStatusTitulo = $this->CI->db->field_exists('status_titulo', 'lancamentos');
        $hasPagoAcum = $this->CI->db->field_exists('valor_pago_acumulado', 'lancamentos');
        $hasDescPago = $this->CI->db->field_exists('valor_desconto_pago', 'lancamentos');
        $liq = "CASE WHEN COALESCE(l.valor_desconto, 0) > 0 THEN l.valor_desconto WHEN COALESCE(l.desconto, 0) > 0 THEN GREATEST(0, l.valor - IF(l.tipo_desconto = 'porcento', (COALESCE(l.desconto, 0) * l.valor) / 100, COALESCE(l.desconto, 0))) ELSE l.valor END";
        $valorAlerta = ($hasPagoAcum && $hasDescPago)
            ? "CASE WHEN LOWER(l.tipo) = 'despesa' THEN GREATEST(0, COALESCE(l.valor, 0) - COALESCE(l.valor_pago_acumulado, 0) - COALESCE(l.valor_desconto_pago, 0)) ELSE ({$liq}) END"
            : "({$liq})";
        $condStatus = $hasStatusTitulo ? " AND COALESCE(l.status_titulo, 'aberto') != 'cancelado'" : '';
        $sql = "SELECT l.idLancamentos, l.tipo, l.cliente_fornecedor, l.descricao, l.data_vencimento, l.forma_pgto,
                       l.clientes_id, c.celular, c.telefone, c.nomeCliente, {$valorAlerta} AS valor_liquido
                FROM lancamentos l
                LEFT JOIN clientes c ON c.idClientes = l.clientes_id
                WHERE l.baixado = 0
                  AND l.data_vencimento IS NOT NULL
                  AND DATE(l.data_vencimento) <= DATE_ADD(CURDATE(), INTERVAL 1 DAY){$condStatus}
                ORDER BY l.data_vencimento ASC, l.idLancamentos DESC
                LIMIT " . self::MAX_ITENS_POR_MODULO;

        $query = $this->CI->db->query($sql);
        $rows = $query !== false ? $query->result() : [];
        if (empty($rows)) {
            return null;
        }

        // Consulta registros de cobrança enviados hoje
        $cobradosHoje = [];
        if ($this->CI->db->table_exists('notificacoes_cobrancas_log')) {
            $ids = array_map(static function ($r) {
                return (int) $r->idLancamentos;
            }, $rows);
            if (! empty($ids)) {
                $logs = $this->CI->db
                    ->select('lancamento_id')
                    ->where_in('lancamento_id', $ids)
                    ->where('DATE(enviado_em) = CURDATE()', null, false)
                    ->get('notificacoes_cobrancas_log')
                    ->result();
                foreach ($logs as $lg) {
                    $cobradosHoje[(int) $lg->lancamento_id] = true;
                }
            }
        }

        $hoje = date('Y-m-d');
        $nomeEmitente = $this->obterNomeEmitente();
        $itens = [];

        foreach ($rows as $r) {
            $idLanc = (int) $r->idLancamentos;
            $dataVenc = substr((string) $r->data_vencimento, 0, 10);
            $dataVencFmt = date('d/m/Y', strtotime($dataVenc));
            $isReceita = strtolower((string) $r->tipo) === 'receita';
            $tipo = $isReceita ? 'Receita' : 'Conta a Pagar';
            $valorFmt = 'R$ ' . number_format((float) $r->valor_liquido, 2, ',', '.');
            $desc = $this->limparTexto($r->descricao ?: ($tipo . ' #' . $idLanc), 72);
            $pessoa = $this->limparTexto($r->cliente_fornecedor ?: ($r->nomeCliente ?? ''), 52);

            if ($dataVenc < $hoje) {
                $dias = (int) round((strtotime($hoje) - strtotime($dataVenc)) / 86400);
                $badge = $dias === 1 ? 'Vencido há 1 dia' : "Vencido há {$dias} dias";
                $tone = 'danger';
                $urgente = true;
            } elseif ($dataVenc === $hoje) {
                $badge = 'Vence hoje';
                $tone = 'warning';
                $urgente = false;
            } else {
                $badge = 'Vence amanhã';
                $tone = 'info';
                $urgente = false;
            }

            $detalheParts = [$tipo . ' • ' . $valorFmt, $dataVencFmt];
            if (! empty($cobradosHoje[$idLanc])) {
                $detalheParts[] = 'Cobrança enviada hoje';
            }

            $acoes = [];
            if ($isReceita) {
                $zap = $this->extrairWhatsapp((string) ($r->celular ?? ''), (string) ($r->telefone ?? ''));
                if ($zap !== '') {
                    $saudacao = $pessoa !== '' ? "Olá, *{$pessoa}*!" : 'Olá!';
                    $situacao = $dataVenc < $hoje
                        ? "identificamos o vencimento em *{$dataVencFmt}*"
                        : ($dataVenc === $hoje ? 'lembramos do vencimento *hoje*' : "lembramos do vencimento em *{$dataVencFmt}*");
                    $msgCobranca = "{$saudacao} Passando da *{$nomeEmitente}*: {$situacao} referente a *{$desc}*, no valor de *{$valorFmt}*. Caso já tenha efetuado o pagamento, desconsidere esta mensagem. Qualquer dúvida estamos à disposição!";
                    $acoes[] = [
                        'label' => 'Cobrar',
                        'url' => 'https://api.whatsapp.com/send?phone=' . $zap . '&text=' . rawurlencode($msgCobranca),
                        'icone' => 'bxl-whatsapp',
                        'tipo' => 'whatsapp',
                        'externo' => true,
                        'cobranca_log' => ['lancamento_id' => $idLanc],
                    ];
                }
            }

            if ($isReceita) {
                $acoes[] = [
                    'label' => 'Abrir Financeiro',
                    'url' => site_url('financeiro/lancamentos'),
                    'icone' => 'bx-wallet',
                    'tipo' => 'primary',
                ];
            } else {
                $acoes[] = [
                    'label' => 'Pagar agora',
                    'url' => site_url('contas_pagar?pagar=' . $idLanc),
                    'icone' => 'bx-money-withdraw',
                    'tipo' => 'primary',
                ];
                $acoes[] = [
                    'label' => 'Contas a Pagar',
                    'url' => site_url('contas_pagar'),
                    'icone' => 'bx-receipt',
                    'tipo' => 'secondary',
                ];
            }

            $itens[] = [
                'id' => 'fin_' . $idLanc,
                'titulo' => $desc,
                'subtitulo' => $pessoa !== '' ? $pessoa : $tipo,
                'detalhe' => implode(' • ', $detalheParts),
                'badge' => $badge,
                'badge_tone' => $tone,
                'urgente' => $urgente,
                'acoes' => $acoes,
            ];
        }

        return [
            'id' => 'financeiro',
            'titulo' => 'Financeiro',
            'icone' => 'bx-wallet',
            'cor' => '#b45309',
            'url_painel' => site_url('financeiro/lancamentos'),
            'itens' => $itens,
        ];
    }

    private function coletarOs(): ?array
    {
        if (! $this->CI->db->table_exists('os')) {
            return null;
        }

        $sql = "SELECT os.idOs, os.status, os.dataFinal, os.descricaoProduto, clientes.nomeCliente
                FROM os
                LEFT JOIN clientes ON clientes.idClientes = os.clientes_id
                WHERE os.status NOT IN ('Finalizado', 'Faturado', 'Cancelado')
                  AND os.dataFinal IS NOT NULL
                  AND os.dataFinal != '0000-00-00'
                  AND DATE(os.dataFinal) <= CURDATE()
                ORDER BY os.dataFinal ASC, os.idOs DESC
                LIMIT " . self::MAX_ITENS_POR_MODULO;

        $query = $this->CI->db->query($sql);
        $rows = $query !== false ? $query->result() : [];
        if (empty($rows)) {
            return null;
        }

        $hoje = date('Y-m-d');
        $podeEditar = $this->temPermissao('eOs');
        $itens = [];

        foreach ($rows as $r) {
            $oid = (int) $r->idOs;
            $dataFinal = substr((string) $r->dataFinal, 0, 10);
            $cliente = $this->limparTexto($r->nomeCliente ?? 'Cliente', 56);
            $status = $this->limparTexto($r->status ?? '', 30);
            $equip = $this->limparTexto($r->descricaoProduto ?? '', 72);

            if ($dataFinal < $hoje) {
                $dias = (int) round((strtotime($hoje) - strtotime($dataFinal)) / 86400);
                $badge = $dias === 1 ? 'Atrasada 1 dia' : "Atrasada {$dias} dias";
                $tone = 'danger';
                $urgente = true;
            } else {
                $badge = 'Entrega hoje';
                $tone = 'warning';
                $urgente = false;
            }

            $acoes = [
                [
                    'label' => 'Visualizar',
                    'url' => site_url('os/visualizar/' . $oid),
                    'icone' => 'bx-show',
                    'tipo' => 'secondary',
                ],
            ];
            if ($podeEditar) {
                $acoes[] = [
                    'label' => 'Editar',
                    'url' => site_url('os/editar/' . $oid),
                    'icone' => 'bx-edit',
                    'tipo' => 'primary',
                ];
            }

            $itens[] = [
                'id' => 'os_' . $oid,
                'titulo' => 'OS #' . $oid . ' • ' . $cliente,
                'subtitulo' => $status,
                'detalhe' => $equip !== '' ? $equip : 'Previsão ' . date('d/m/Y', strtotime($dataFinal)),
                'badge' => $badge,
                'badge_tone' => $tone,
                'urgente' => $urgente,
                'acoes' => $acoes,
            ];
        }

        return [
            'id' => 'os',
            'titulo' => 'Ordens de Serviço',
            'icone' => 'bx-wrench',
            'cor' => '#334155',
            'url_painel' => site_url('os'),
            'itens' => $itens,
        ];
    }

    private function coletarEstoque(): ?array
    {
        if (! $this->CI->db->table_exists('produtos')) {
            return null;
        }

        $whereExtra = '';
        if ($this->CI->db->field_exists('controla_estoque', 'produtos')) {
            $whereExtra .= ' AND controla_estoque = 1';
        }
        if ($this->CI->db->field_exists('ativo', 'produtos')) {
            $whereExtra .= ' AND ativo = 1';
        }

        $sql = "SELECT idProdutos, codDeBarra, descricao, estoque, estoqueMinimo
                FROM produtos
                WHERE estoqueMinimo > 0
                  AND estoque <= estoqueMinimo{$whereExtra}
                ORDER BY (estoque <= 0) DESC, estoque ASC, idProdutos DESC
                LIMIT " . self::MAX_ITENS_POR_MODULO;

        $query = $this->CI->db->query($sql);
        $rows = $query !== false ? $query->result() : [];
        if (empty($rows)) {
            return null;
        }

        $temPedidoCompra = $this->temPermissao('vPedidoCompra');
        $itens = [];

        foreach ($rows as $r) {
            $id = (int) $r->idProdutos;
            $estoque = (int) $r->estoque;
            $minimo = (int) $r->estoqueMinimo;
            $zerado = ($estoque <= 0);
            $codigo = $this->limparTexto($r->codDeBarra ?? '', 30);

            $acoes = [
                [
                    'label' => 'Ver Produto',
                    'url' => site_url('produtos/visualizar/' . $id),
                    'icone' => 'bx-show',
                    'tipo' => 'secondary',
                ],
            ];
            if ($temPedidoCompra) {
                $acoes[] = [
                    'label' => 'Pedido de Compra',
                    'url' => site_url('pedido_compra'),
                    'icone' => 'bx-cart-add',
                    'tipo' => 'primary',
                ];
            }

            $itens[] = [
                'id' => 'est_' . $id,
                'titulo' => $this->limparTexto($r->descricao ?? 'Produto', 74),
                'subtitulo' => 'Mínimo configurado: ' . $minimo,
                'detalhe' => $codigo !== '' ? 'Código ' . $codigo : 'Reposição recomendada',
                'badge' => $zerado ? 'Zerado' : 'Restam ' . $estoque,
                'badge_tone' => $zerado ? 'danger' : 'warning',
                'urgente' => $zerado,
                'acoes' => $acoes,
            ];
        }

        return [
            'id' => 'estoque',
            'titulo' => 'Estoque Crítico',
            'icone' => 'bx-package',
            'cor' => '#c2410c',
            'url_painel' => site_url('produtos'),
            'itens' => $itens,
        ];
    }

    private function coletarPedidosCompra(): ?array
    {
        if (! $this->CI->db->table_exists('pedidos_compra_itens')) {
            return null;
        }

        $this->CI->load->model('Produtos_model');
        $rows = $this->CI->Produtos_model->getPedidosCompraItens();
        if (empty($rows) || ! is_array($rows)) {
            return null;
        }

        $rows = array_slice($rows, 0, self::MAX_ITENS_POR_MODULO);
        $itens = [];

        foreach ($rows as $r) {
            $qtd = max(1, (int) ($r->quantidade ?? 1));
            $votos = (int) ($r->votos ?? 0);
            $categoria = $this->limparTexto($r->categoria ?? '', 40);
            $urgente = ($votos >= 3);

            $itens[] = [
                'id' => 'pc_' . (int) $r->id,
                'titulo' => $this->limparTexto($r->descricao ?? 'Item solicitado', 74),
                'subtitulo' => $categoria !== '' ? $categoria : 'Sem categoria',
                'detalhe' => $votos > 1 ? $votos . ' solicitações registradas' : 'Solicitação pendente de vínculo',
                'badge' => 'Qtd ' . $qtd,
                'badge_tone' => $urgente ? 'warning' : 'info',
                'urgente' => $urgente,
                'acoes' => [
                    [
                        'label' => 'Abrir Pedidos',
                        'url' => site_url('pedido_compra?tab=pedidos'),
                        'icone' => 'bx-notepad',
                        'tipo' => 'primary',
                    ],
                ],
            ];
        }

        return [
            'id' => 'pedido_compra',
            'titulo' => 'Pedidos de Clientes',
            'icone' => 'bx-notepad',
            'cor' => '#4338ca',
            'url_painel' => site_url('pedido_compra?tab=pedidos'),
            'itens' => $itens,
        ];
    }

    private function coletarBackup(): ?array
    {
        $this->CI->load->library('backup_auto_lib');
        $alerta = $this->CI->backup_auto_lib->verificarAlertaAtraso();
        if (! is_array($alerta) || empty($alerta['atrasado'])) {
            return null;
        }

        $nuncaFeito = ! empty($alerta['nunca_feito']);
        $horas = isset($alerta['horas']) ? (int) $alerta['horas'] : 0;
        $dias = (int) floor($horas / 24);
        $urgente = ! empty($alerta['urgente']);

        if ($nuncaFeito) {
            $titulo = 'Nenhum backup registrado';
            $subtitulo = 'Nenhuma cópia salva até o momento';
            $detalhe = 'Faça uma cópia de segurança do banco de dados.';
            $badge = 'Sem backup';
        } else {
            $titulo = 'Backup do banco atrasado';
            $ultimoFmt = ! empty($alerta['ultimo_backup_em']) ? date('d/m/Y H:i', strtotime((string) $alerta['ultimo_backup_em'])) : '-';
            $subtitulo = 'Último em ' . $ultimoFmt;
            $tempoTxt = $dias >= 2 ? ($dias . ' dias') : ($horas . ' horas');
            $detalhe = 'Há ' . $tempoTxt . ' sem nova cópia de segurança.';
            $badge = $dias >= 2 ? ('Há ' . $dias . 'd') : ('Há ' . $horas . 'h');
        }

        return [
            'id' => 'backup',
            'titulo' => 'Backup',
            'icone' => 'bx-cloud-download',
            'cor' => '#0f766e',
            'url_painel' => site_url('mapos/configurar?tab=backup'),
            'itens' => [
                [
                    'id' => 'backup_atrasado_' . date('Ymd'),
                    'titulo' => $titulo,
                    'subtitulo' => $subtitulo,
                    'detalhe' => $detalhe,
                    'badge' => $badge,
                    'badge_tone' => $urgente ? 'danger' : 'warning',
                    'urgente' => $urgente,
                    'acoes' => [
                        [
                            'label' => 'Fazer backup',
                            'url' => site_url('mapos/backupAutoDownload?origem=manual'),
                            'icone' => 'bx-download',
                            'tipo' => 'primary',
                        ],
                        [
                            'label' => 'Configurar',
                            'url' => site_url('mapos/configurar?tab=backup'),
                            'icone' => 'bx-cog',
                            'tipo' => 'secondary',
                        ],
                    ],
                ],
            ],
        ];
    }
}
