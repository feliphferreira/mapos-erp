<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Gerencia configurações, agendamento, histórico e geração do pacote .zip
 * da extensão Chrome (Manifest V3) de backup automático silencioso.
 */
class Backup_auto_lib
{
    private const CFG_KEY = 'backup_auto_config_json';
    private const HIST_KEY = 'backup_auto_historico_json';
    private const MAX_HIST = 15;

    private const FREQUENCIAS = [
        'diario',
        '12h',
        '6h',
        'semanal',
        'manual',
    ];

    public const ALERTAS_HORAS = [0, 48, 168, 336];

    public const RETENCOES_QTD = [0, 10, 20, 30, 60];

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    public static function sanitizarSubpasta(string $raw): string
    {
        $s = str_replace('\\', '/', $raw);
        $s = preg_replace('/\.\.+/', '', $s);
        $s = preg_replace('/[^a-zA-Z0-9_\-\/ ]/', '', $s);
        $s = preg_replace('/\/+/', '/', (string) $s);
        $s = trim((string) $s, " /");
        if ($s === '') {
            return 'MapOS-Backups';
        }

        return substr($s, 0, 80);
    }

    public function getConfig(): array
    {
        $defaults = [
            'ativo' => false,
            'frequencia' => 'diario',
            'subpasta_padrao' => 'MapOS-Backups',
            'organizar_por_mes' => true,
            'alerta_sem_backup_horas' => 48,
            'retencao_qtd' => 30,
            'limpar_antigos_ext' => false,
            'ultimo_backup_em' => null,
            'ultimo_arquivo' => '',
            'backup_token' => '',
        ];

        $raw = $this->lerConfigDb(self::CFG_KEY);
        if ($raw === '') {
            return $defaults;
        }
        $dec = @json_decode($raw, true);
        if (! is_array($dec)) {
            return $defaults;
        }

        $freq = (string) ($dec['frequencia'] ?? 'diario');
        if (! in_array($freq, self::FREQUENCIAS, true)) {
            $freq = 'diario';
        }

        $alertaHoras = isset($dec['alerta_sem_backup_horas']) ? (int) $dec['alerta_sem_backup_horas'] : 48;
        if (! in_array($alertaHoras, self::ALERTAS_HORAS, true)) {
            $alertaHoras = 48;
        }

        $retencaoQtd = isset($dec['retencao_qtd']) ? (int) $dec['retencao_qtd'] : 30;
        if (! in_array($retencaoQtd, self::RETENCOES_QTD, true)) {
            $retencaoQtd = 30;
        }

        return [
            'ativo' => ! empty($dec['ativo']),
            'frequencia' => $freq,
            'subpasta_padrao' => self::sanitizarSubpasta((string) ($dec['subpasta_padrao'] ?? 'MapOS-Backups')),
            'organizar_por_mes' => ! isset($dec['organizar_por_mes']) || ! empty($dec['organizar_por_mes']),
            'alerta_sem_backup_horas' => $alertaHoras,
            'retencao_qtd' => $retencaoQtd,
            'limpar_antigos_ext' => ! empty($dec['limpar_antigos_ext']),
            'ultimo_backup_em' => ! empty($dec['ultimo_backup_em']) ? (string) $dec['ultimo_backup_em'] : null,
            'ultimo_arquivo' => (string) ($dec['ultimo_arquivo'] ?? ''),
            'backup_token' => (string) ($dec['backup_token'] ?? ''),
        ];
    }

    public function saveConfig(array $input): array
    {
        $atual = $this->getConfig();
        $freq = (string) ($input['frequencia'] ?? $atual['frequencia']);
        if (! in_array($freq, self::FREQUENCIAS, true)) {
            $freq = 'diario';
        }

        $alertaHoras = array_key_exists('alerta_sem_backup_horas', $input)
            ? (int) $input['alerta_sem_backup_horas']
            : (int) $atual['alerta_sem_backup_horas'];
        if (! in_array($alertaHoras, self::ALERTAS_HORAS, true)) {
            $alertaHoras = 48;
        }

        $retencaoQtd = array_key_exists('retencao_qtd', $input)
            ? (int) $input['retencao_qtd']
            : (int) $atual['retencao_qtd'];
        if (! in_array($retencaoQtd, self::RETENCOES_QTD, true)) {
            $retencaoQtd = 30;
        }

        $limparAntigos = array_key_exists('limpar_antigos_ext', $input)
            ? ! empty($input['limpar_antigos_ext'])
            : ! empty($atual['limpar_antigos_ext']);

        $token = $atual['backup_token'];
        if (! empty($input['rotacionar_token']) || $token === '') {
            $token = bin2hex(random_bytes(24));
        }

        $novo = [
            'ativo' => ! empty($input['ativo']),
            'frequencia' => $freq,
            'subpasta_padrao' => self::sanitizarSubpasta((string) ($input['subpasta_padrao'] ?? $atual['subpasta_padrao'])),
            'organizar_por_mes' => ! empty($input['organizar_por_mes']),
            'alerta_sem_backup_horas' => $alertaHoras,
            'retencao_qtd' => $retencaoQtd,
            'limpar_antigos_ext' => $limparAntigos,
            'ultimo_backup_em' => $atual['ultimo_backup_em'],
            'ultimo_arquivo' => $atual['ultimo_arquivo'],
            'backup_token' => $token,
        ];

        $this->gravarConfigDb(self::CFG_KEY, json_encode($novo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $novo;
    }

    public function verificarAlertaAtraso(?array $cfg = null): ?array
    {
        $cfg = $cfg ?? $this->getConfig();
        $limite = (int) ($cfg['alerta_sem_backup_horas'] ?? 48);
        if ($limite <= 0) {
            return null;
        }

        $ultimo = ! empty($cfg['ultimo_backup_em']) ? (string) $cfg['ultimo_backup_em'] : '';
        if ($ultimo === '') {
            return [
                'atrasado' => true,
                'nunca_feito' => true,
                'horas' => null,
                'limite_horas' => $limite,
                'ultimo_backup_em' => null,
                'urgente' => true,
            ];
        }

        $ts = strtotime($ultimo);
        if (! $ts) {
            return [
                'atrasado' => true,
                'nunca_feito' => true,
                'horas' => null,
                'limite_horas' => $limite,
                'ultimo_backup_em' => null,
                'urgente' => true,
            ];
        }

        $diffSeg = time() - $ts;
        if ($diffSeg < ($limite * 3600)) {
            return null;
        }

        $horas = (int) floor($diffSeg / 3600);
        $urgente = $horas >= max(72, $limite * 2);

        return [
            'atrasado' => true,
            'nunca_feito' => false,
            'horas' => $horas,
            'limite_horas' => $limite,
            'ultimo_backup_em' => $ultimo,
            'urgente' => $urgente,
        ];
    }

    public function validarToken(string $token): bool
    {
        $token = trim($token);
        if ($token === '') {
            return false;
        }
        $cfg = $this->getConfig();
        if (empty($cfg['backup_token'])) {
            return false;
        }

        return hash_equals((string) $cfg['backup_token'], $token);
    }

    public function deveDispararAgora(?array $cfg = null): bool
    {
        $cfg = $cfg ?? $this->getConfig();
        if (empty($cfg['ativo']) || ($cfg['frequencia'] ?? 'manual') === 'manual') {
            return false;
        }
        if (empty($cfg['ultimo_backup_em'])) {
            return true;
        }

        $ultimoTs = strtotime((string) $cfg['ultimo_backup_em']);
        if (! $ultimoTs) {
            return true;
        }
        $agora = time();
        $diff = $agora - $ultimoTs;

        switch ($cfg['frequencia']) {
            case '6h':
                return $diff >= 21600;
            case '12h':
                return $diff >= 43200;
            case 'semanal':
                return $diff >= 604800;
            case 'diario':
            default:
                return date('Y-m-d', $ultimoTs) !== date('Y-m-d', $agora);
        }
    }

    public function getHistorico(): array
    {
        $raw = $this->lerConfigDb(self::HIST_KEY);
        if ($raw === '') {
            return [];
        }
        $dec = @json_decode($raw, true);

        return is_array($dec) ? array_values($dec) : [];
    }

    public function registrarExecucao(array $info): void
    {
        $agora = date('Y-m-d H:i:s');
        $cfg = $this->getConfig();
        $cfg['ultimo_backup_em'] = $agora;
        $cfg['ultimo_arquivo'] = (string) ($info['arquivo'] ?? '');
        $this->gravarConfigDb(self::CFG_KEY, json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $hist = $this->getHistorico();
        array_unshift($hist, [
            'em' => $agora,
            'arquivo' => (string) ($info['arquivo'] ?? ''),
            'loja' => (string) ($info['loja'] ?? 'matriz'),
            'origem' => (string) ($info['origem'] ?? 'manual'),
            'usuario' => (string) ($info['usuario'] ?? ''),
            'tamanho_kb' => (int) ($info['tamanho_kb'] ?? 0),
        ]);
        $hist = array_slice($hist, 0, self::MAX_HIST);
        $this->gravarConfigDb(self::HIST_KEY, json_encode($hist, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function gerarPacoteExtensaoZip(string $baseUrl, string $lojaSlug, ?array $cfg = null): array
    {
        if (! class_exists('ZipArchive')) {
            return ['ok' => false, 'message' => 'A extensão PHP ZipArchive não está disponível neste servidor.'];
        }

        $srcDir = rtrim((string) FCPATH, '/\\') . '/assets/extensao-backup';
        if (! is_dir($srcDir)) {
            return ['ok' => false, 'message' => 'Arquivos da extensão não encontrados no servidor.'];
        }

        $cfg = $cfg ?? $this->getConfig();
        $parts = @parse_url($baseUrl);
        $origin = ($parts && ! empty($parts['scheme']) && ! empty($parts['host']))
            ? ($parts['scheme'] . '://' . $parts['host'] . (! empty($parts['port']) ? ':' . $parts['port'] : ''))
            : '';

        $tmpZip = tempnam(sys_get_temp_dir(), 'mapos_ext_') . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return ['ok' => false, 'message' => 'Não foi possível criar o arquivo ZIP da extensão.'];
        }

        $iter = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($srcDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iter as $item) {
            $fullPath = $item->getPathname();
            $rel = str_replace('\\', '/', substr($fullPath, strlen($srcDir) + 1));
            if ($item->isDir()) {
                $zip->addEmptyDir($rel);
            } elseif ($item->isFile()) {
                $zip->addFile($fullPath, $rel);
            }
        }

        // Injeta defaults pré-configurados com o endereço e pasta do cliente (sem expor tokens sensíveis)
        $defaultsJson = json_encode([
            'erpOrigin' => $origin,
            'backupUrl' => site_url('mapos/backupAutoDownload'),
            'lojaSlug' => preg_replace('/[^a-zA-Z0-9_\-]/', '-', strtolower($lojaSlug ?: 'matriz')),
            'subpasta' => self::sanitizarSubpasta((string) ($cfg['subpasta_padrao'] ?? 'MapOS-Backups')),
            'organizarPorMes' => ! empty($cfg['organizar_por_mes']),
            'retencaoQtd' => (int) ($cfg['retencao_qtd'] ?? 30),
            'limparAntigos' => ! empty($cfg['limpar_antigos_ext']),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $zip->addFromString('defaults.json', $defaultsJson);
        $zip->close();

        $bytes = @file_get_contents($tmpZip);
        @unlink($tmpZip);
        if ($bytes === false || strlen($bytes) < 100) {
            return ['ok' => false, 'message' => 'Falha ao ler o pacote ZIP gerado.'];
        }

        return [
            'ok' => true,
            'bytes' => $bytes,
            'filename' => 'mapos-extensao-backup-chrome.zip',
        ];
    }

    private function lerConfigDb(string $chave): string
    {
        if (! $this->CI->db->table_exists('configuracoes')) {
            return '';
        }
        $row = $this->CI->db->select('valor')->where('config', $chave)->limit(1)->get('configuracoes')->row();

        return $row ? (string) ($row->valor ?? '') : '';
    }

    private function gravarConfigDb(string $chave, string $valor): void
    {
        if (! $this->CI->db->table_exists('configuracoes')) {
            return;
        }
        $exists = $this->CI->db->where('config', $chave)->count_all_results('configuracoes') > 0;
        if ($exists) {
            $this->CI->db->where('config', $chave)->update('configuracoes', ['valor' => $valor]);
        } else {
            $this->CI->db->insert('configuracoes', ['config' => $chave, 'valor' => $valor]);
        }
    }
}
