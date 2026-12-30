<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Github_updater
{
    const API_URL = 'https://api.github.com/repos/';
    const GITHUB_URL = 'https://github.com/';
    const CONFIG_FILE = 'application/config/config.php';
    const DEFAULT_USER = 'feliphferreira';
    const DEFAULT_REPO = 'mapos-erp';
    const DEFAULT_BRANCH = 'main';
    const DEFAULT_CHANNEL = 'stable';
    const DEFAULT_CACHE_TTL = 21600; // 6 horas
    const BACKUP_DIR = 'application/cache/gh_backups';
    const MAX_BACKUPS = 5;

    /** @var CI_Controller */
    private $ci;

    public function __construct()
    {
        $this->ci = &get_instance();
        $this->ci->load->config('github_updater');
    }

    /**
     * Retorna a versão atual instalada lida de config.php.
     *
     * @return string
     */
    public function getCurrentInstalledVersion()
    {
        $ver = trim((string) $this->ci->config->item('app_version'));
        return $ver !== '' ? $ver : '5.0.0';
    }

    /**
     * Normaliza o nome do canal.
     *
     * @param string $channel
     * @return string
     */
    public static function normalizeChannel($channel)
    {
        $c = strtolower(trim((string) $channel));
        if (in_array($c, ['stable', 'beta', 'canary'], true)) {
            return $c;
        }
        return self::DEFAULT_CHANNEL;
    }

    /**
     * Rótulo legível do canal.
     *
     * @param string $channel
     * @return string
     */
    public static function channelLabel($channel)
    {
        switch (self::normalizeChannel($channel)) {
            case 'canary':
                return 'Canary';
            case 'beta':
                return 'Beta';
            default:
                return 'Estável';
        }
    }

    /**
     * Decompõe uma versão SemVer com pré-lançamento opcional.
     *
     * @param string $version
     * @return array
     */
    private static function parseSemver($version)
    {
        $raw = trim((string) $version);
        $raw = preg_replace('/^[vV]+/', '', $raw);
        $raw = preg_replace('/\+.*/', '', $raw); // ignora build metadata

        if (! preg_match('/^(\d+)(?:\.(\d+))?(?:\.(\d+))?(?:-([0-9A-Za-z.-]+))?$/', $raw, $m)) {
            return [
                'valid' => false,
                'major' => 0,
                'minor' => 0,
                'patch' => 0,
                'pre_rank' => 0,
                'pre_parts' => [],
                'pre_raw' => '',
            ];
        }

        $preRaw = isset($m[4]) ? strtolower($m[4]) : '';
        $preRank = 100; // stable
        $preParts = [];

        if ($preRaw !== '') {
            $preParts = explode('.', $preRaw);
            $head = $preParts[0];
            if (strpos($head, 'canary') === 0 || strpos($head, 'nightly') === 0 || strpos($head, 'dev') === 0) {
                $preRank = 10;
            } elseif (strpos($head, 'alpha') === 0) {
                $preRank = 20;
            } elseif (strpos($head, 'beta') === 0) {
                $preRank = 30;
            } elseif (strpos($head, 'rc') === 0) {
                $preRank = 40;
            } else {
                $preRank = 15;
            }
        }

        return [
            'valid' => true,
            'major' => (int) $m[1],
            'minor' => isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0,
            'patch' => isset($m[3]) && $m[3] !== '' ? (int) $m[3] : 0,
            'pre_rank' => $preRank,
            'pre_parts' => $preParts,
            'pre_raw' => $preRaw,
        ];
    }

    /**
     * Compara duas versões SemVer.
     * Retorna -1 se $a < $b, 0 se iguais, 1 se $a > $b.
     * Ordem de pré-lançamento: canary (10) < alpha (20) < beta (30) < rc (40) < stable (100).
     *
     * @param string $a
     * @param string $b
     * @return int
     */
    public static function compareVersions($a, $b)
    {
        $pa = self::parseSemver($a);
        $pb = self::parseSemver($b);

        if (! $pa['valid'] || ! $pb['valid']) {
            return version_compare(ltrim((string) $a, 'vV'), ltrim((string) $b, 'vV'));
        }

        foreach (['major', 'minor', 'patch'] as $part) {
            if ($pa[$part] !== $pb[$part]) {
                return $pa[$part] <=> $pb[$part];
            }
        }

        if ($pa['pre_rank'] !== $pb['pre_rank']) {
            return $pa['pre_rank'] <=> $pb['pre_rank'];
        }

        // Ambas estáveis ou mesmo tipo de pré-lançamento
        if ($pa['pre_raw'] === $pb['pre_raw']) {
            return 0;
        }

        $len = max(count($pa['pre_parts']), count($pb['pre_parts']));
        for ($i = 0; $i < $len; $i++) {
            $hasA = array_key_exists($i, $pa['pre_parts']);
            $hasB = array_key_exists($i, $pb['pre_parts']);
            if ($hasA && ! $hasB) {
                return 1;
            }
            if (! $hasA && $hasB) {
                return -1;
            }
            $xa = $pa['pre_parts'][$i];
            $xb = $pb['pre_parts'][$i];
            if ($xa === $xb) {
                continue;
            }
            $isNumA = ctype_digit($xa);
            $isNumB = ctype_digit($xb);
            if ($isNumA && $isNumB) {
                return ((int) $xa) <=> ((int) $xb);
            }
            if ($isNumA !== $isNumB) {
                return $isNumA ? -1 : 1;
            }
            // Se ambos forem texto com número no final (ex.: canary1 vs canary2)
            if (preg_match('/^([a-z]+)(\d+)$/', $xa, $ma) && preg_match('/^([a-z]+)(\d+)$/', $xb, $mb) && $ma[1] === $mb[1]) {
                return ((int) $ma[2]) <=> ((int) $mb[2]);
            }
            return strcmp($xa, $xb);
        }

        return 0;
    }

    /**
     * Identifica o canal de uma release a partir da tag e flag prerelease.
     *
     * @param string $tag
     * @param bool $isPrerelease
     * @return string
     */
    public static function detectReleaseChannel($tag, $isPrerelease = false)
    {
        $parsed = self::parseSemver($tag);
        if ($parsed['pre_raw'] !== '') {
            if ($parsed['pre_rank'] <= 20) {
                return 'canary';
            }
            return 'beta';
        }
        return $isPrerelease ? 'beta' : 'stable';
    }

    /**
     * Verifica se um canal de release é compatível com o canal selecionado.
     *
     * @param string $releaseChannel
     * @param string $selectedChannel
     * @return bool
     */
    private static function isReleaseAllowedForChannel($releaseChannel, $selectedChannel)
    {
        $selected = self::normalizeChannel($selectedChannel);
        if ($selected === 'canary') {
            return true;
        }
        if ($selected === 'beta') {
            return in_array($releaseChannel, ['stable', 'beta'], true);
        }
        return $releaseChannel === 'stable';
    }

    /**
     * Carrega mapa de configurações do banco sem disparar HTTP.
     *
     * @param array|null $dbConfig
     * @return array
     */
    private function resolveDbConfig(array $dbConfig = null)
    {
        if (is_array($dbConfig)) {
            return $dbConfig;
        }
        if (isset($this->ci->data['configuration']) && is_array($this->ci->data['configuration'])) {
            return $this->ci->data['configuration'];
        }
        $cfg = [];
        if (isset($this->ci->db) && $this->ci->db->table_exists('configuracoes')) {
            $rows = $this->ci->db->select('config, valor')
                ->like('config', 'github_', 'after')
                ->get('configuracoes')
                ->result();
            foreach ($rows as $row) {
                $cfg[$row->config] = $row->valor;
            }
        }
        return $cfg;
    }

    /**
     * Salva chaves de configuração na tabela configuracoes (upsert seguro).
     *
     * @param array $pairs
     * @return bool
     */
    private function upsertDbConfig(array $pairs)
    {
        if (! isset($this->ci->db) || ! $this->ci->db->table_exists('configuracoes')) {
            return false;
        }
        foreach ($pairs as $key => $val) {
            $keyStr = (string) $key;
            $valStr = (string) $val;
            $exists = $this->ci->db->where('config', $keyStr)->count_all_results('configuracoes') > 0;
            if ($exists) {
                $this->ci->db->where('config', $keyStr)->update('configuracoes', ['valor' => $valStr]);
            } else {
                $this->ci->db->insert('configuracoes', ['config' => $keyStr, 'valor' => $valStr]);
            }
            if (isset($this->ci->data['configuration']) && is_array($this->ci->data['configuration'])) {
                $this->ci->data['configuration'][$keyStr] = $valStr;
            }
        }
        return true;
    }

    /**
     * Remove caracteres 4-bytes (emojis) para compatibilidade com tabelas utf8mb3.
     *
     * @param string $text
     * @return string
     */
    private static function sanitizeBmpText($text)
    {
        $clean = preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', (string) $text);
        return $clean !== null ? trim($clean) : trim((string) $text);
    }

    /**
     * Retorna as configurações atuais do GitHub (banco com fallback para config file).
     *
     * @param array|null $dbConfig
     * @param bool $includeToken
     * @return array
     */
    public function getSettings(array $dbConfig = null, $includeToken = false)
    {
        $cfg = $this->resolveDbConfig($dbConfig);

        $user = trim((string) ($cfg['github_user'] ?? ''));
        if ($user === '') {
            $user = trim((string) $this->ci->config->item('github_user')) ?: self::DEFAULT_USER;
        }

        $repo = trim((string) ($cfg['github_repo'] ?? ''));
        if ($repo === '') {
            $repo = trim((string) $this->ci->config->item('github_repo')) ?: self::DEFAULT_REPO;
        }

        $branch = trim((string) ($cfg['github_branch'] ?? ''));
        if ($branch === '') {
            $branch = trim((string) $this->ci->config->item('github_branch')) ?: self::DEFAULT_BRANCH;
        }

        $token = trim((string) ($cfg['github_token'] ?? ''));
        $unlocked = (string) ($cfg['github_channels_unlocked'] ?? '0') === '1';

        $channelRaw = (string) ($cfg['github_channel'] ?? ($this->ci->config->item('github_channel') ?: self::DEFAULT_CHANNEL));
        $channel = self::normalizeChannel($channelRaw);
        if (! $unlocked) {
            $channel = 'stable';
        }

        $autoCheckRaw = array_key_exists('github_auto_check', $cfg)
            ? (string) $cfg['github_auto_check']
            : ($this->ci->config->item('github_auto_check') === false ? '0' : '1');
        $autoCheck = $autoCheckRaw !== '0';

        $cacheTtl = (int) $this->ci->config->item('github_cache_ttl');
        if ($cacheTtl < 300) {
            $cacheTtl = self::DEFAULT_CACHE_TTL;
        }

        $data = [
            'github_user' => $user,
            'github_repo' => $repo,
            'github_branch' => $branch,
            'github_channel' => $channel,
            'github_channel_label' => self::channelLabel($channel),
            'github_auto_check' => $autoCheck,
            'github_channels_unlocked' => $unlocked,
            'has_token' => $token !== '',
            'cache_ttl' => $cacheTtl,
            'repo_slug' => $user . '/' . $repo,
            'repo_url' => self::GITHUB_URL . rawurlencode($user) . '/' . rawurlencode($repo),
            'installed_tag' => trim((string) ($cfg['github_installed_tag'] ?? '')),
        ];

        if ($includeToken) {
            $data['github_token'] = $token;
        }

        return $data;
    }

    /**
     * Salva configurações do repositório/canal no banco.
     *
     * @param array $input
     * @return array
     */
    public function saveSettings(array $input)
    {
        $current = $this->getSettings(null, true);

        $user = trim((string) ($input['github_user'] ?? $current['github_user']));
        $repo = trim((string) ($input['github_repo'] ?? $current['github_repo']));
        $branch = trim((string) ($input['github_branch'] ?? $current['github_branch']));

        if (! preg_match('/^[A-Za-z0-9._-]{1,100}$/', $user)) {
            return ['success' => false, 'message' => 'Usuário GitHub inválido.'];
        }
        if (! preg_match('/^[A-Za-z0-9._-]{1,100}$/', $repo)) {
            return ['success' => false, 'message' => 'Nome do repositório inválido.'];
        }
        if (! preg_match('/^[A-Za-z0-9._\/-]{1,120}$/', $branch) || strpos($branch, '..') !== false) {
            return ['success' => false, 'message' => 'Branch inválida.'];
        }

        $unlocked = ! empty($current['github_channels_unlocked']);
        $channel = self::normalizeChannel($input['github_channel'] ?? $current['github_channel']);
        if (! $unlocked) {
            $channel = 'stable';
        }

        $autoCheck = ! empty($input['github_auto_check']) ? '1' : '0';

        $toSave = [
            'github_user' => $user,
            'github_repo' => $repo,
            'github_branch' => $branch,
            'github_channel' => $channel,
            'github_auto_check' => $autoCheck,
        ];

        $clearToken = ! empty($input['clear_token']);
        $newToken = trim((string) ($input['github_token'] ?? ''));
        if ($clearToken) {
            $toSave['github_token'] = '';
        } elseif ($newToken !== '') {
            $toSave['github_token'] = $newToken;
        }

        // Limpa cache anterior ao salvar novas configurações
        $toSave['github_update_cache_json'] = '';
        $toSave['github_update_checked_at'] = '0';

        $ok = $this->upsertDbConfig($toSave);
        if (! $ok) {
            return ['success' => false, 'message' => 'Não foi possível salvar as configurações no banco de dados.'];
        }

        return [
            'success' => true,
            'message' => 'Configurações do GitHub salvas com sucesso.',
            'settings' => $this->getSettings(),
        ];
    }

    /**
     * Desbloqueia ou tranca os canais experimentais (Beta / Canary).
     *
     * @param bool $unlocked
     * @return array
     */
    public function setChannelsUnlocked($unlocked)
    {
        $flag = (bool) $unlocked;
        $toSave = [
            'github_channels_unlocked' => $flag ? '1' : '0',
            'github_update_cache_json' => '',
            'github_update_checked_at' => '0',
        ];
        if (! $flag) {
            $toSave['github_channel'] = 'stable';
        }

        $ok = $this->upsertDbConfig($toSave);
        if (! $ok) {
            return ['success' => false, 'message' => 'Falha ao atualizar o estado dos canais.'];
        }

        return [
            'success' => true,
            'github_channels_unlocked' => $flag,
            'settings' => $this->getSettings(),
            'message' => $flag
                ? 'Canais Beta e Canary desbloqueados!'
                : 'Canais experimentais ocultados. Canal restaurado para Estável.',
        ];
    }

    /**
     * Lê apenas o cache salvo no banco (0 chamadas HTTP).
     *
     * @param array|null $dbConfig
     * @return array
     */
    public function getCachedStatus(array $dbConfig = null)
    {
        $cfg = $this->resolveDbConfig($dbConfig);
        $settings = $this->getSettings($cfg, false);
        $currentVersion = $this->getCurrentInstalledVersion();

        $checkedAt = (int) ($cfg['github_update_checked_at'] ?? 0);
        $rawJson = trim((string) ($cfg['github_update_cache_json'] ?? ''));
        $cached = $rawJson !== '' ? json_decode($rawJson, true) : null;
        if (! is_array($cached)) {
            $cached = [];
        }

        $cacheChannel = self::normalizeChannel($cached['channel'] ?? 'stable');
        $cacheRepo = trim((string) ($cached['repo_slug'] ?? ''));
        $cacheMatches = ($cacheChannel === $settings['github_channel']) && ($cacheRepo === '' || $cacheRepo === $settings['repo_slug']);

        $isStale = ($checkedAt <= 0)
            || ((time() - $checkedAt) >= $settings['cache_ttl'])
            || ! $cacheMatches
            || empty($cached);

        $latestTag = $cacheMatches ? trim((string) ($cached['latest_tag'] ?? '')) : '';
        $latestVersion = $latestTag !== '' ? ltrim($latestTag, 'vV') : '';
        $hasUpdate = false;
        if ($latestVersion !== '' && empty($cached['error'])) {
            $hasUpdate = self::compareVersions($latestVersion, $currentVersion) > 0;
        }

        return [
            'success' => empty($cached['error']),
            'current_version' => $currentVersion,
            'current_tag' => 'v' . ltrim($currentVersion, 'vV'),
            'latest_tag' => $latestTag,
            'latest_version' => $latestVersion,
            'release_name' => $cacheMatches ? (string) ($cached['release_name'] ?? '') : '',
            'release_channel' => $cacheMatches ? (string) ($cached['release_channel'] ?? 'stable') : 'stable',
            'release_channel_label' => self::channelLabel($cacheMatches ? ($cached['release_channel'] ?? 'stable') : 'stable'),
            'is_prerelease' => $cacheMatches ? ! empty($cached['is_prerelease']) : false,
            'published_at' => $cacheMatches ? (string) ($cached['published_at'] ?? '') : '',
            'published_label' => $cacheMatches ? self::formatDatePtBr($cached['published_at'] ?? '') : '',
            'notes' => $cacheMatches ? (string) ($cached['notes'] ?? '') : '',
            'notes_short' => $cacheMatches ? self::truncatePlainText($cached['notes'] ?? '', 220) : '',
            'html_url' => $cacheMatches ? (string) ($cached['html_url'] ?? $settings['repo_url'] . '/releases') : ($settings['repo_url'] . '/releases'),
            'download_url' => $cacheMatches ? (string) ($cached['download_url'] ?? '') : '',
            'download_is_asset' => $cacheMatches ? ! empty($cached['download_is_asset']) : false,
            'asset_name' => $cacheMatches ? (string) ($cached['asset_name'] ?? '') : '',
            'asset_size' => $cacheMatches ? (int) ($cached['asset_size'] ?? 0) : 0,
            'asset_size_label' => $cacheMatches ? self::formatBytes((int) ($cached['asset_size'] ?? 0)) : '',
            'has_update' => $hasUpdate,
            'checked_at' => $checkedAt,
            'checked_at_label' => $checkedAt > 0 ? date('d/m/Y H:i', $checkedAt) : 'Nunca verificado',
            'is_stale' => $isStale,
            'error' => $cacheMatches ? (string) ($cached['error'] ?? '') : '',
            'channel' => $settings['github_channel'],
            'channel_label' => $settings['github_channel_label'],
            'channels_unlocked' => $settings['github_channels_unlocked'],
            'auto_check' => $settings['github_auto_check'],
            'repo_slug' => $settings['repo_slug'],
            'repo_url' => $settings['repo_url'],
            'branch' => $settings['github_branch'],
            'source' => $cacheMatches ? (string) ($cached['source'] ?? 'releases') : 'cache',
            'no_releases' => $cacheMatches ? ! empty($cached['no_releases']) : false,
            'from_cache' => true,
        ];
    }

    /**
     * Consulta o GitHub por atualizações respeitando cache TTL ou forçando atualização.
     *
     * @param bool $force
     * @return array
     */
    public function checkForUpdate($force = false)
    {
        $cached = $this->getCachedStatus();
        if (! $force && ! $cached['is_stale']) {
            return $cached;
        }

        $settings = $this->getSettings(null, true);
        $currentVersion = $this->getCurrentInstalledVersion();
        $user = $settings['github_user'];
        $repo = $settings['github_repo'];
        $token = $settings['github_token'];
        $channel = $settings['github_channel'];
        $now = time();

        $releasesUrl = self::API_URL . rawurlencode($user) . '/' . rawurlencode($repo) . '/releases?per_page=25';
        $resp = $this->httpGetJson($releasesUrl, $token, 12);

        $selected = null;
        $source = 'releases';
        $noReleases = false;
        $errorMsg = '';

        if (! $resp['ok']) {
            if ((int) $resp['status'] === 404) {
                $errorMsg = 'Repositório "' . $user . '/' . $repo . '" não encontrado ou privado sem token configurado.';
            } elseif ((int) $resp['status'] === 403) {
                $errorMsg = 'Limite de consultas da API do GitHub atingido ou acesso negado. Tente novamente mais tarde ou configure um token.';
            } elseif ((int) $resp['status'] === 401) {
                $errorMsg = 'Token do GitHub inválido ou expirado.';
            } else {
                $errorMsg = $resp['error'] !== '' ? $resp['error'] : 'Não foi possível consultar o GitHub neste servidor.';
            }
        } else {
            $releases = is_array($resp['data']) ? $resp['data'] : [];
            $selected = $this->pickBestRelease($releases, $channel);

            if ($selected === null) {
                // Fallback para /tags caso o repositório ainda não tenha Releases publicadas
                $tagsUrl = self::API_URL . rawurlencode($user) . '/' . rawurlencode($repo) . '/tags?per_page=20';
                $tagResp = $this->httpGetJson($tagsUrl, $token, 10);
                if ($tagResp['ok'] && is_array($tagResp['data']) && ! empty($tagResp['data'])) {
                    $source = 'tags';
                    $selected = $this->pickBestTag($tagResp['data'], $user, $repo, $channel);
                }
                if ($selected === null) {
                    $noReleases = true;
                }
            }
        }

        $payload = [
            'repo_slug' => $settings['repo_slug'],
            'channel' => $channel,
            'source' => $source,
            'no_releases' => $noReleases,
            'error' => self::sanitizeBmpText($errorMsg),
            'latest_tag' => '',
            'release_name' => '',
            'release_channel' => $channel,
            'is_prerelease' => false,
            'published_at' => '',
            'notes' => '',
            'html_url' => $settings['repo_url'] . '/releases',
            'download_url' => '',
            'download_is_asset' => false,
            'asset_name' => '',
            'asset_size' => 0,
        ];

        if ($selected !== null) {
            $payload = array_merge($payload, $selected);
            $payload['notes'] = self::sanitizeBmpText(mb_substr((string) ($selected['notes'] ?? ''), 0, 6000, 'UTF-8'));
            $payload['release_name'] = self::sanitizeBmpText((string) ($selected['release_name'] ?? ''));
        }

        // Em erro temporário de rede, mantém cache curto (evita loop contínuo) sem apagar info útil
        $saveCheckedAt = $now;
        if ($errorMsg !== '' && ! empty($cached['latest_tag']) && ! $cached['error']) {
            // Não sobrescreve release válida antiga se erro for transitório; apenas atualiza timestamp de erro
            $saveCheckedAt = max(1, $now - ($settings['cache_ttl'] - 900));
        }

        $this->upsertDbConfig([
            'github_update_cache_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'github_update_checked_at' => (string) $saveCheckedAt,
        ]);

        $result = $this->getCachedStatus();
        $result['from_cache'] = false;
        $result['current_version'] = $currentVersion;
        $result['checked_at'] = $saveCheckedAt;
        $result['checked_at_label'] = date('d/m/Y H:i', $saveCheckedAt);
        $result['is_stale'] = false;

        return $result;
    }

    /**
     * Escolhe a release mais recente compatível com o canal.
     *
     * @param array $releases
     * @param string $channel
     * @return array|null
     */
    private function pickBestRelease(array $releases, $channel)
    {
        $best = null;
        $bestVersion = '';

        foreach ($releases as $rel) {
            if (! is_array($rel) || ! empty($rel['draft'])) {
                continue;
            }
            $tag = trim((string) ($rel['tag_name'] ?? ''));
            if ($tag === '') {
                continue;
            }
            $relChannel = self::detectReleaseChannel($tag, ! empty($rel['prerelease']));
            if (! self::isReleaseAllowedForChannel($relChannel, $channel)) {
                continue;
            }

            $ver = ltrim($tag, 'vV');
            if ($best === null || self::compareVersions($ver, $bestVersion) > 0) {
                $bestVersion = $ver;
                $downloadUrl = '';
                $downloadIsAsset = false;
                $assetName = '';
                $assetSize = 0;

                if (! empty($rel['assets']) && is_array($rel['assets'])) {
                    foreach ($rel['assets'] as $asset) {
                        $name = (string) ($asset['name'] ?? '');
                        if (strtolower((string) pathinfo($name, PATHINFO_EXTENSION)) === 'zip') {
                            $downloadUrl = (string) ($asset['browser_download_url'] ?? '');
                            $assetName = $name;
                            $assetSize = (int) ($asset['size'] ?? 0);
                            $downloadIsAsset = $downloadUrl !== '';
                            if ($downloadIsAsset) {
                                break;
                            }
                        }
                    }
                }

                if ($downloadUrl === '') {
                    $downloadUrl = (string) ($rel['zipball_url'] ?? '');
                    $assetName = 'mapos-erp-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $tag) . '.zip';
                }

                $best = [
                    'latest_tag' => $tag,
                    'release_name' => (string) ($rel['name'] ?? $tag),
                    'release_channel' => $relChannel,
                    'is_prerelease' => ! empty($rel['prerelease']),
                    'published_at' => (string) ($rel['published_at'] ?? ($rel['created_at'] ?? '')),
                    'notes' => (string) ($rel['body'] ?? ''),
                    'html_url' => (string) ($rel['html_url'] ?? ''),
                    'download_url' => $downloadUrl,
                    'download_is_asset' => $downloadIsAsset,
                    'asset_name' => $assetName,
                    'asset_size' => $assetSize,
                ];
            }
        }

        return $best;
    }

    /**
     * Fallback: escolhe a maior tag compatível com o canal quando não há Releases.
     *
     * @param array $tags
     * @param string $user
     * @param string $repo
     * @param string $channel
     * @return array|null
     */
    private function pickBestTag(array $tags, $user, $repo, $channel)
    {
        $best = null;
        $bestVersion = '';

        foreach ($tags as $t) {
            if (! is_array($t)) {
                continue;
            }
            $tag = trim((string) ($t['name'] ?? ''));
            if ($tag === '') {
                continue;
            }
            $relChannel = self::detectReleaseChannel($tag, false);
            if (! self::isReleaseAllowedForChannel($relChannel, $channel)) {
                continue;
            }
            $ver = ltrim($tag, 'vV');
            if ($best === null || self::compareVersions($ver, $bestVersion) > 0) {
                $bestVersion = $ver;
                $zipUrl = (string) ($t['zipball_url'] ?? (self::API_URL . rawurlencode($user) . '/' . rawurlencode($repo) . '/zipball/' . rawurlencode($tag)));
                $best = [
                    'latest_tag' => $tag,
                    'release_name' => $tag,
                    'release_channel' => $relChannel,
                    'is_prerelease' => $relChannel !== 'stable',
                    'published_at' => '',
                    'notes' => '',
                    'html_url' => self::GITHUB_URL . rawurlencode($user) . '/' . rawurlencode($repo) . '/releases/tag/' . rawurlencode($tag),
                    'download_url' => $zipUrl,
                    'download_is_asset' => false,
                    'asset_name' => 'mapos-erp-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $tag) . '.zip',
                    'asset_size' => 0,
                ];
            }
        }

        return $best;
    }

    /**
     * Garante que a pasta de backups pré-atualização exista e bloqueie acesso HTTP direto.
     *
     * @return string|null
     */
    private function ensureBackupDir()
    {
        $dir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::BACKUP_DIR);
        if (! is_dir($dir) && ! @mkdir($dir, 0750, true) && ! is_dir($dir)) {
            return null;
        }
        $ht = $dir . DIRECTORY_SEPARATOR . '.htaccess';
        if (! is_file($ht)) {
            @file_put_contents($ht, "Order Deny,Allow\nDeny from all\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n");
        }
        $idx = $dir . DIRECTORY_SEPARATOR . 'index.html';
        if (! is_file($idx)) {
            @file_put_contents($idx, '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body></body></html>');
        }
        return is_writable($dir) ? $dir : null;
    }

    /**
     * Cria backup compactado do banco antes de aplicar atualização via GitHub e aplica rotação.
     *
     * @param string $targetTag
     * @return array
     */
    public function createPreUpdateBackup($targetTag = '')
    {
        $dir = $this->ensureBackupDir();
        if ($dir === null) {
            return [
                'ok' => false,
                'message' => 'Pasta de backup pré-atualização sem permissão de escrita.',
            ];
        }

        try {
            $curVer = preg_replace('/[^0-9A-Za-z._-]/', '-', ltrim($this->getCurrentInstalledVersion(), 'vV'));
            $stamp = date('Ymd-His');
            $baseName = 'backup-pre-update-' . ($curVer !== '' ? $curVer : 'sistema') . '-' . $stamp;
            $zipName = $baseName . '.zip';
            $sqlName = $baseName . '.sql';
            $fullPath = $dir . DIRECTORY_SEPARATOR . $zipName;

            $this->ci->load->dbutil();
            $prefs = [
                'format' => 'zip',
                'foreign_key_checks' => false,
                'ignore' => ['ci_sessions', 'login_attempts', 'resets_de_senha', 'multilojas_tokens_troca'],
                'filename' => $sqlName,
            ];
            $backupData = $this->ci->dbutil->backup($prefs);
            if ($backupData === false || $backupData === null || strlen($backupData) < 64) {
                return [
                    'ok' => false,
                    'message' => 'Não foi possível gerar o dump compactado do banco de dados.',
                ];
            }

            if (@file_put_contents($fullPath, $backupData) === false || ! is_file($fullPath)) {
                return [
                    'ok' => false,
                    'message' => 'Falha ao gravar o arquivo de backup no servidor.',
                ];
            }

            // Mantém apenas os MAX_BACKUPS mais recentes
            $files = (array) @glob($dir . DIRECTORY_SEPARATOR . 'backup-pre-update-*.zip');
            usort($files, static function ($a, $b) {
                return (@filemtime($b) ?: 0) <=> (@filemtime($a) ?: 0);
            });
            foreach (array_slice($files, self::MAX_BACKUPS) as $oldFile) {
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }

            $sizeBytes = (int) (@filesize($fullPath) ?: 0);
            return [
                'ok' => true,
                'file_name' => $zipName,
                'size_bytes' => $sizeBytes,
                'size_label' => self::formatBytes($sizeBytes) ?: '0 B',
                'created_at_label' => date('d/m/Y H:i'),
                'target_tag' => (string) $targetTag,
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Erro ao gerar backup do banco: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Lista os backups pré-atualização salvos no servidor do mais recente ao mais antigo.
     *
     * @return array
     */
    public function listPreUpdateBackups()
    {
        $dir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::BACKUP_DIR);
        if (! is_dir($dir)) {
            return [];
        }

        $files = (array) @glob($dir . DIRECTORY_SEPARATOR . 'backup-pre-update-*.zip');
        usort($files, static function ($a, $b) {
            return (@filemtime($b) ?: 0) <=> (@filemtime($a) ?: 0);
        });

        $list = [];
        foreach (array_slice($files, 0, self::MAX_BACKUPS) as $file) {
            if (! is_file($file)) {
                continue;
            }
            $size = (int) (@filesize($file) ?: 0);
            $mtime = (int) (@filemtime($file) ?: 0);
            $list[] = [
                'name' => basename($file),
                'size_bytes' => $size,
                'size_label' => self::formatBytes($size) ?: '0 B',
                'date_label' => $mtime > 0 ? date('d/m/Y H:i', $mtime) : '',
            ];
        }

        return $list;
    }

    /**
     * Valida e resolve o caminho real de um backup pré-atualização (bloqueia path traversal).
     *
     * @param string $fileName
     * @return string|null
     */
    public function resolveBackupFilePath($fileName)
    {
        $clean = basename((string) $fileName);
        if ($clean === '' || ! preg_match('/^backup-pre-update-[A-Za-z0-9._-]+\.zip$/', $clean)) {
            return null;
        }
        $dir = realpath(rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::BACKUP_DIR));
        if ($dir === false || ! is_dir($dir)) {
            return null;
        }
        $target = realpath($dir . DIRECTORY_SEPARATOR . $clean);
        if ($target === false || ! is_file($target)) {
            return null;
        }
        if (strpos($target, rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) !== 0) {
            return null;
        }
        return $target;
    }

    /**
     * Retorna o histórico de releases do GitHub compatíveis com o canal ativo.
     *
     * @param int $limit
     * @return array
     */
    public function getReleaseHistory($limit = 15)
    {
        $limit = max(1, min(30, (int) $limit));
        $settings = $this->getSettings(null, true);
        $currentVersion = $this->getCurrentInstalledVersion();
        $user = $settings['github_user'];
        $repo = $settings['github_repo'];
        $token = $settings['github_token'];
        $channel = $settings['github_channel'];

        $releasesUrl = self::API_URL . rawurlencode($user) . '/' . rawurlencode($repo) . '/releases?per_page=30';
        $resp = $this->httpGetJson($releasesUrl, $token, 12);
        $items = [];
        $source = 'releases';

        if (! $resp['ok']) {
            if ((int) $resp['status'] === 404) {
                $msg = 'Repositório "' . $user . '/' . $repo . '" não encontrado ou privado sem token.';
            } elseif ((int) $resp['status'] === 403) {
                $msg = 'Limite de consultas da API do GitHub atingido ou acesso negado.';
            } elseif ((int) $resp['status'] === 401) {
                $msg = 'Token do GitHub inválido ou expirado.';
            } else {
                $msg = $resp['error'] !== '' ? $resp['error'] : 'Não foi possível consultar o histórico no GitHub.';
            }
            return [
                'success' => false,
                'message' => $msg,
                'channel' => $channel,
                'channel_label' => self::channelLabel($channel),
                'repo_slug' => $settings['repo_slug'],
                'current_version' => $currentVersion,
                'current_tag' => 'v' . ltrim($currentVersion, 'vV'),
                'items' => [],
            ];
        }

        $rawReleases = is_array($resp['data']) ? $resp['data'] : [];
        foreach ($rawReleases as $rel) {
            if (! is_array($rel) || ! empty($rel['draft'])) {
                continue;
            }
            $tag = trim((string) ($rel['tag_name'] ?? ''));
            if ($tag === '') {
                continue;
            }
            $relChannel = self::detectReleaseChannel($tag, ! empty($rel['prerelease']));
            if (! self::isReleaseAllowedForChannel($relChannel, $channel)) {
                continue;
            }

            $ver = ltrim($tag, 'vV');
            $cmp = self::compareVersions($ver, $currentVersion);
            $downloadUrl = '';
            $assetName = '';
            $assetSize = 0;
            if (! empty($rel['assets']) && is_array($rel['assets'])) {
                foreach ($rel['assets'] as $asset) {
                    $name = (string) ($asset['name'] ?? '');
                    if (strtolower((string) pathinfo($name, PATHINFO_EXTENSION)) === 'zip') {
                        $downloadUrl = (string) ($asset['browser_download_url'] ?? '');
                        $assetName = $name;
                        $assetSize = (int) ($asset['size'] ?? 0);
                        if ($downloadUrl !== '') {
                            break;
                        }
                    }
                }
            }
            if ($downloadUrl === '') {
                $downloadUrl = (string) ($rel['zipball_url'] ?? '');
                $assetName = 'mapos-erp-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $tag) . '.zip';
            }

            $items[] = [
                'tag' => $tag,
                'version' => $ver,
                'name' => self::sanitizeBmpText((string) ($rel['name'] ?? $tag)),
                'channel' => $relChannel,
                'channel_label' => self::channelLabel($relChannel),
                'is_prerelease' => ! empty($rel['prerelease']),
                'published_at' => (string) ($rel['published_at'] ?? ($rel['created_at'] ?? '')),
                'published_label' => self::formatDatePtBr($rel['published_at'] ?? ($rel['created_at'] ?? '')),
                'notes' => self::sanitizeBmpText(mb_substr((string) ($rel['body'] ?? ''), 0, 5000, 'UTF-8')),
                'html_url' => (string) ($rel['html_url'] ?? ($settings['repo_url'] . '/releases/tag/' . rawurlencode($tag))),
                'download_url' => $downloadUrl,
                'asset_name' => $assetName,
                'asset_size' => $assetSize,
                'asset_size_label' => self::formatBytes($assetSize),
                'is_current' => $cmp === 0,
                'is_newer' => $cmp > 0,
            ];
        }

        if (empty($items)) {
            $tagsUrl = self::API_URL . rawurlencode($user) . '/' . rawurlencode($repo) . '/tags?per_page=20';
            $tagResp = $this->httpGetJson($tagsUrl, $token, 10);
            if ($tagResp['ok'] && is_array($tagResp['data'])) {
                $source = 'tags';
                foreach ($tagResp['data'] as $t) {
                    $tag = trim((string) ($t['name'] ?? ''));
                    if ($tag === '') {
                        continue;
                    }
                    $relChannel = self::detectReleaseChannel($tag, false);
                    if (! self::isReleaseAllowedForChannel($relChannel, $channel)) {
                        continue;
                    }
                    $ver = ltrim($tag, 'vV');
                    $cmp = self::compareVersions($ver, $currentVersion);
                    $items[] = [
                        'tag' => $tag,
                        'version' => $ver,
                        'name' => $tag,
                        'channel' => $relChannel,
                        'channel_label' => self::channelLabel($relChannel),
                        'is_prerelease' => $relChannel !== 'stable',
                        'published_at' => '',
                        'published_label' => '',
                        'notes' => '',
                        'html_url' => self::GITHUB_URL . rawurlencode($user) . '/' . rawurlencode($repo) . '/releases/tag/' . rawurlencode($tag),
                        'download_url' => (string) ($t['zipball_url'] ?? ''),
                        'asset_name' => 'mapos-erp-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $tag) . '.zip',
                        'asset_size' => 0,
                        'asset_size_label' => '',
                        'is_current' => $cmp === 0,
                        'is_newer' => $cmp > 0,
                    ];
                }
            }
        }

        usort($items, static function ($a, $b) {
            return self::compareVersions($b['version'], $a['version']);
        });

        return [
            'success' => true,
            'source' => $source,
            'channel' => $channel,
            'channel_label' => self::channelLabel($channel),
            'repo_slug' => $settings['repo_slug'],
            'repo_url' => $settings['repo_url'],
            'current_version' => $currentVersion,
            'current_tag' => 'v' . ltrim($currentVersion, 'vV'),
            'items' => array_slice($items, 0, $limit),
        ];
    }

    /**
     * Baixa e aplica a atualização mais recente do GitHub usando Zip_updater.
     *
     * @param array $options
     * @return array
     */
    public function applyUpdate(array $options = [])
    {
        @set_time_limit(0);

        $status = $this->checkForUpdate(true);
        if (empty($status['success'])) {
            return [
                'success' => false,
                'message' => $status['error'] ?: 'Não foi possível verificar atualizações no GitHub.',
                'download_fallback_url' => $status['html_url'] ?? '',
            ];
        }

        if (empty($status['has_update']) && empty($options['force_reinstall'])) {
            return [
                'success' => false,
                'up_to_date' => true,
                'message' => 'Seu sistema já está na versão mais recente disponível no canal ' . $status['channel_label'] . ' (' . $status['current_tag'] . ').',
            ];
        }

        $downloadUrl = trim((string) ($status['download_url'] ?? ''));
        if ($downloadUrl === '') {
            return [
                'success' => false,
                'message' => 'Nenhum pacote ZIP encontrado para esta versão no GitHub.',
                'download_fallback_url' => $status['html_url'] ?? '',
            ];
        }

        if (! class_exists('ZipArchive')) {
            return [
                'success' => false,
                'message' => 'A extensão PHP ZipArchive não está habilitada neste servidor.',
                'download_fallback_url' => $status['download_url'] ?: ($status['html_url'] ?? ''),
            ];
        }

        $settings = $this->getSettings(null, true);
        $token = $settings['github_token'];

        $tmpDir = sys_get_temp_dir();
        if (! is_dir($tmpDir) || ! is_writable($tmpDir)) {
            $tmpDir = APPPATH . 'cache/ota_chunks';
            if (! is_dir($tmpDir)) {
                @mkdir($tmpDir, 0755, true);
            }
        }
        $tmpDir = rtrim($tmpDir, '/\\');
        if (! is_dir($tmpDir) || ! is_writable($tmpDir)) {
            return [
                'success' => false,
                'message' => 'Sem permissão de escrita na pasta temporária do servidor para baixar o pacote.',
                'download_fallback_url' => $downloadUrl,
            ];
        }

        $suffix = function_exists('random_bytes') ? bin2hex(random_bytes(5)) : uniqid('', true);
        $tmpZip = $tmpDir . DIRECTORY_SEPARATOR . 'mapos_gh_' . $suffix . '.zip';
        $assetName = (string) ($status['asset_name'] ?: ('mapos-erp-' . $status['latest_tag'] . '.zip'));

        $backupInfo = null;
        $shouldBackup = array_key_exists('backup_before_update', $options) ? (bool) $options['backup_before_update'] : true;

        try {
            $dl = $this->downloadToFile($downloadUrl, $tmpZip, $token, 120);
            if (! $dl['ok'] || ! is_file($tmpZip) || filesize($tmpZip) < 1024) {
                return [
                    'success' => false,
                    'network_blocked' => true,
                    'message' => 'Falha ao baixar o pacote diretamente do GitHub: ' . ($dl['error'] ?: 'arquivo vazio ou bloqueado pela hospedagem.') . ' Você pode baixar o ZIP manualmente e aplicar pela opção Atualizar via ZIP.',
                    'download_fallback_url' => $downloadUrl,
                    'release_url' => $status['html_url'] ?? '',
                ];
            }

            if ($shouldBackup) {
                $backupInfo = $this->createPreUpdateBackup($status['latest_tag'] ?? '');
                if (empty($backupInfo['ok'])) {
                    return [
                        'success' => false,
                        'backup_failed' => true,
                        'message' => 'Atualização cancelada por segurança: falha no backup automático do banco. ' . ($backupInfo['message'] ?? ''),
                        'download_fallback_url' => $downloadUrl,
                    ];
                }
            }

            $this->ci->load->library('zip_updater');
            $zipOpts = [
                'preservar_sql_env' => array_key_exists('preservar_sql_env', $options) ? (bool) $options['preservar_sql_env'] : true,
                'preservar_assets_midias' => array_key_exists('preservar_assets_midias', $options) ? (bool) $options['preservar_assets_midias'] : true,
                'preservar_assets_total' => false,
                'preservar_htaccess' => array_key_exists('preservar_htaccess', $options) ? (bool) $options['preservar_htaccess'] : true,
                'reset_opcache' => true,
            ];

            $applyResult = $this->ci->zip_updater->apply($tmpZip, $assetName, $zipOpts);
            if (empty($applyResult['success'])) {
                $applyResult['download_fallback_url'] = $downloadUrl;
                if (! empty($backupInfo['ok'])) {
                    $applyResult['backup_file'] = $backupInfo['file_name'];
                    $applyResult['backup_size_label'] = $backupInfo['size_label'];
                }
                return $applyResult;
            }

            // Garante app_version atualizado com a tag aplicada
            $newVersion = ltrim((string) $status['latest_tag'], 'vV');
            if ($newVersion !== '') {
                $this->setConfigAppVersion($newVersion);
            }

            $migrationMsg = '';
            if (! empty($options['run_migrations'])) {
                try {
                    $this->ci->load->library('migration');
                    if ($this->ci->migration->latest() === false) {
                        $migrationMsg = ' Aviso na migração do banco: ' . trim(strip_tags((string) $this->ci->migration->error_string()));
                    } else {
                        $migrationMsg = ' Banco de dados verificado.';
                    }
                } catch (Throwable $e) {
                    $migrationMsg = ' Aviso ao executar migrações: ' . $e->getMessage();
                }
            }

            $this->upsertDbConfig([
                'github_installed_tag' => (string) $status['latest_tag'],
                'github_update_checked_at' => (string) time(),
            ]);

            $backupMsg = '';
            if (! empty($backupInfo['ok'])) {
                $applyResult['backup_file'] = $backupInfo['file_name'];
                $applyResult['backup_size_label'] = $backupInfo['size_label'];
                $backupMsg = ' Backup salvo: ' . $backupInfo['file_name'] . ' (' . $backupInfo['size_label'] . ').';
            }

            $applyResult['message'] = 'Atualização via GitHub (' . $status['latest_tag'] . ') concluída! '
                . (int) ($applyResult['updated_count'] ?? 0) . ' arquivo(s) atualizado(s), '
                . (int) ($applyResult['preserved_count'] ?? 0) . ' preservado(s).'
                . $backupMsg
                . $migrationMsg;
            $applyResult['installed_tag'] = (string) $status['latest_tag'];
            $applyResult['installed_version'] = $newVersion;

            return $applyResult;
        } finally {
            if (is_file($tmpZip)) {
                @unlink($tmpZip);
            }
        }
    }

    /**
     * Atualiza $config['app_version'] em application/config/config.php com gravação atômica.
     *
     * @param string $version
     * @return bool
     */
    private function setConfigAppVersion($version)
    {
        $clean = preg_replace('/[^0-9A-Za-z._-]/', '', ltrim(trim((string) $version), 'vV'));
        if ($clean === '') {
            return false;
        }

        $path = FCPATH . self::CONFIG_FILE;
        if (! is_file($path) || ! is_writable($path)) {
            return false;
        }

        $content = @file_get_contents($path);
        if ($content === false) {
            return false;
        }

        $count = 0;
        $updated = preg_replace(
            '/(\$config\[\'app_version\'\]\s*=\s*)([\'"])[^\'"]*(\2\s*;)/',
            '$1\'' . $clean . '\';',
            $content,
            1,
            $count
        );

        if ($updated === null || $count === 0) {
            return false;
        }

        $tmp = $path . '.ota_tmp_' . uniqid();
        if (@file_put_contents($tmp, $updated) === false) {
            @unlink($tmp);
            return false;
        }
        if (! @rename($tmp, $path)) {
            $ok = @copy($tmp, $path);
            @unlink($tmp);
            return $ok;
        }
        return true;
    }

    /**
     * Realiza GET JSON na API do GitHub com IPv4 e fallback SSL/file_get_contents.
     *
     * @param string $url
     * @param string $token
     * @param int $timeout
     * @return array
     */
    private function httpGetJson($url, $token = '', $timeout = 12)
    {
        $headers = [
            'User-Agent: MapOS-ERP-Updater/5.0',
            'Accept: application/vnd.github+json',
            'X-GitHub-Api-Version: 2022-11-28',
        ];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        if (function_exists('curl_init')) {
            $attempt = $this->curlRequest($url, $headers, $timeout, true);
            // Retry sem verify SSL somente se erro de certificado CA local em hospedagem compartilhada
            if (! $attempt['ok'] && in_array($attempt['curl_errno'], [60, 77, 51], true)) {
                $attempt = $this->curlRequest($url, $headers, $timeout, false);
            }
            if ($attempt['ok']) {
                $decoded = json_decode($attempt['body'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return [
                        'ok' => $attempt['status'] >= 200 && $attempt['status'] < 300,
                        'status' => $attempt['status'],
                        'data' => $decoded,
                        'error' => ($attempt['status'] >= 200 && $attempt['status'] < 300)
                            ? ''
                            : (is_array($decoded) && ! empty($decoded['message']) ? (string) $decoded['message'] : ('HTTP ' . $attempt['status'])),
                    ];
                }
                return ['ok' => false, 'status' => $attempt['status'], 'data' => null, 'error' => 'Resposta JSON inválida do GitHub.'];
            }
            return ['ok' => false, 'status' => $attempt['status'], 'data' => null, 'error' => $attempt['error']];
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", $headers),
                'timeout' => $timeout,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        $status = 0;
        if (isset($http_response_header) && is_array($http_response_header) && isset($http_response_header[0])) {
            if (preg_match('/HTTP\/\S+\s+(\d{3})/', $http_response_header[0], $m)) {
                $status = (int) $m[1];
            }
        }
        if ($body === false) {
            return ['ok' => false, 'status' => $status, 'data' => null, 'error' => 'Falha de conexão com o GitHub (cURL indisponível).'];
        }
        $decoded = json_decode($body, true);
        return [
            'ok' => $status >= 200 && $status < 300 && is_array($decoded),
            'status' => $status,
            'data' => $decoded,
            'error' => ($status >= 200 && $status < 300) ? '' : (is_array($decoded) && ! empty($decoded['message']) ? (string) $decoded['message'] : ('HTTP ' . $status)),
        ];
    }

    /**
     * Executa requisição cURL básica.
     *
     * @param string $url
     * @param array $headers
     * @param int $timeout
     * @param bool $verifySsl
     * @return array
     */
    private function curlRequest($url, array $headers, $timeout, $verifySsl)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => min(8, $timeout),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            CURLOPT_ENCODING => '',
        ]);
        if (defined('CURL_IPRESOLVE_V4')) {
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        }

        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0 || $body === false) {
            return ['ok' => false, 'status' => $status, 'body' => '', 'curl_errno' => $errno, 'error' => $error !== '' ? $error : 'Erro de rede cURL'];
        }

        return ['ok' => true, 'status' => $status, 'body' => (string) $body, 'curl_errno' => 0, 'error' => ''];
    }

    /**
     * Faz download em streaming direto para arquivo em disco.
     *
     * @param string $url
     * @param string $destPath
     * @param string $token
     * @param int $timeout
     * @return array
     */
    private function downloadToFile($url, $destPath, $token = '', $timeout = 120)
    {
        $headers = [
            'User-Agent: MapOS-ERP-Updater/5.0',
            'Accept: application/octet-stream, application/zip, */*',
        ];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        if (function_exists('curl_init')) {
            $attempt = $this->curlDownload($url, $destPath, $headers, $timeout, true);
            if (! $attempt['ok'] && in_array($attempt['curl_errno'], [60, 77, 51], true)) {
                $attempt = $this->curlDownload($url, $destPath, $headers, $timeout, false);
            }
            return $attempt;
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", $headers),
                'follow_location' => 1,
                'max_redirects' => 5,
                'timeout' => $timeout,
            ],
        ]);
        $in = @fopen($url, 'rb', false, $ctx);
        if (! $in) {
            return ['ok' => false, 'curl_errno' => 0, 'error' => 'Não foi possível abrir o download remoto.'];
        }
        $out = @fopen($destPath, 'wb');
        if (! $out) {
            fclose($in);
            return ['ok' => false, 'curl_errno' => 0, 'error' => 'Não foi possível criar arquivo temporário local.'];
        }
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);
        return ['ok' => is_file($destPath) && filesize($destPath) > 0, 'curl_errno' => 0, 'error' => ''];
    }

    /**
     * Executa download streaming via cURL.
     *
     * @param string $url
     * @param string $destPath
     * @param array $headers
     * @param int $timeout
     * @param bool $verifySsl
     * @return array
     */
    private function curlDownload($url, $destPath, array $headers, $timeout, $verifySsl)
    {
        $fp = @fopen($destPath, 'wb');
        if (! $fp) {
            return ['ok' => false, 'curl_errno' => 0, 'error' => 'Não foi possível criar arquivo temporário de download.'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FILE => $fp,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
        ]);
        if (defined('CURL_IPRESOLVE_V4')) {
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        }

        $execOk = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);

        if (! $execOk || $errno !== 0 || $status < 200 || $status >= 300) {
            @unlink($destPath);
            $msg = $error !== '' ? $error : ('HTTP ' . $status);
            return ['ok' => false, 'curl_errno' => $errno, 'error' => $msg];
        }

        return ['ok' => true, 'curl_errno' => 0, 'error' => ''];
    }

    /**
     * Formata data ISO-8601 do GitHub para dd/mm/YYYY.
     *
     * @param string $iso
     * @return string
     */
    private static function formatDatePtBr($iso)
    {
        $iso = trim((string) $iso);
        if ($iso === '') {
            return '';
        }
        $ts = @strtotime($iso);
        return $ts ? date('d/m/Y', $ts) : '';
    }

    /**
     * Converte markdown simples em resumo curto em texto puro.
     *
     * @param string $text
     * @param int $limit
     * @return string
     */
    private static function truncatePlainText($text, $limit = 220)
    {
        $plain = (string) $text;
        $plain = preg_replace('/`([^`]*)`/', '$1', $plain);
        $plain = preg_replace('/[#*_>\[\]]+/', ' ', $plain);
        $plain = preg_replace('/\((https?:\/\/[^\)]+)\)/', '', $plain);
        $plain = preg_replace('/\s+/', ' ', $plain);
        $plain = trim($plain);
        if (mb_strlen($plain, 'UTF-8') > $limit) {
            return rtrim(mb_substr($plain, 0, $limit - 1, 'UTF-8')) . '…';
        }
        return $plain;
    }

    /**
     * Formata bytes em texto legível.
     *
     * @param int $bytes
     * @return string
     */
    private static function formatBytes($bytes)
    {
        $bytes = (float) $bytes;
        if ($bytes <= 0) {
            return '';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $idx = 0;
        while ($bytes >= 1024 && $idx < count($units) - 1) {
            $bytes /= 1024;
            $idx++;
        }
        $decimals = $idx === 0 ? 0 : ($bytes >= 100 ? 0 : 1);
        return number_format($bytes, $decimals, ',', '.') . ' ' . $units[$idx];
    }

    /* ------------------------------------------------------------------
     * Wrappers de compatibilidade com chamadas legadas
     * ------------------------------------------------------------------ */

    public function has_update()
    {
        $status = $this->checkForUpdate(false);
        return ! empty($status['has_update']);
    }

    public function get_update_comments()
    {
        $status = $this->checkForUpdate(false);
        if (! empty($status['has_update']) && ! empty($status['notes'])) {
            return [$status['notes']];
        }
        return false;
    }

    public function update()
    {
        $res = $this->applyUpdate();
        return ! empty($res['success']);
    }
}
