<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Helper leve para resolução dinâmica de base_url, domínio principal e subdomínios
 * (ex.: painel.sitedousuario.com vs loja.sitedousuario.com), sem depender do banco durante o boot.
 */
if (! function_exists('vitrine_cache_roteamento_path')) {
    function vitrine_cache_roteamento_path(): string
    {
        $root = defined('FCPATH')
            ? rtrim((string) FCPATH, "/\\")
            : dirname(__DIR__, 2);

        if (empty($GLOBALS['__ml_resolving_store']) && function_exists('multilojas_asset_rel_dir')) {
            $GLOBALS['__ml_resolving_store'] = true;
            try {
                $rel = multilojas_asset_rel_dir('uploads');
            } finally {
                $GLOBALS['__ml_resolving_store'] = false;
            }

            return $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel) . DIRECTORY_SEPARATOR . 'temp' . DIRECTORY_SEPARATOR . 'vitrine_routing_cache.json';
        }

        return $root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'temp' . DIRECTORY_SEPARATOR . 'vitrine_routing_cache.json';
    }
}

if (! function_exists('vitrine_normalizar_host')) {
    function vitrine_normalizar_host(?string $rawHost): string
    {
        $val = strtolower(trim((string) $rawHost));
        if ($val === '') {
            return '';
        }

        if (strpos($val, '://') !== false) {
            $parsed = @parse_url($val, PHP_URL_HOST);
            $val = $parsed ? strtolower(trim((string) $parsed)) : '';
        } else {
            $val = preg_replace('#/.*$#', '', $val);
            $val = preg_replace('/:\d+$/', '', $val);
        }

        $val = trim((string) $val, ". \t\n\r\0\x0B");
        if ($val === '' || ! preg_match('/^[a-z0-9.\-]+$/', $val)) {
            return '';
        }

        return $val;
    }
}

if (! function_exists('vitrine_ler_cache_roteamento')) {
    function vitrine_ler_cache_roteamento(): array
    {
        $padrao = [
            'routing_mode' => 'erp_root',
            'vitrine_ativa' => 1,
            'dominio_principal' => '',
            'subdominio_painel' => '',
            'subdominio_loja' => '',
            'aceitar_subdominios' => 1,
            'urls_amigaveis' => 1,
        ];

        $path = vitrine_cache_roteamento_path();
        if (! is_file($path) || ! is_readable($path)) {
            return $padrao;
        }

        $raw = @file_get_contents($path);
        if (! is_string($raw) || $raw === '') {
            return $padrao;
        }

        $decoded = @json_decode($raw, true);
        if (! is_array($decoded)) {
            return $padrao;
        }

        $mode = ($decoded['routing_mode'] ?? 'erp_root') === 'vitrine_root' ? 'vitrine_root' : 'erp_root';

        return [
            'routing_mode' => $mode,
            'vitrine_ativa' => isset($decoded['vitrine_ativa']) ? ((int) $decoded['vitrine_ativa'] ? 1 : 0) : 1,
            'dominio_principal' => vitrine_normalizar_host($decoded['dominio_principal'] ?? ''),
            'subdominio_painel' => vitrine_normalizar_host($decoded['subdominio_painel'] ?? ''),
            'subdominio_loja' => vitrine_normalizar_host($decoded['subdominio_loja'] ?? ''),
            'aceitar_subdominios' => isset($decoded['aceitar_subdominios']) ? ((int) $decoded['aceitar_subdominios'] ? 1 : 0) : 1,
            'urls_amigaveis' => isset($decoded['urls_amigaveis']) ? ((int) $decoded['urls_amigaveis'] ? 1 : 0) : 1,
        ];
    }
}

if (! function_exists('vitrine_gravar_cache_roteamento')) {
    function vitrine_gravar_cache_roteamento(array $cfg): bool
    {
        $path = vitrine_cache_roteamento_path();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (! is_dir($dir) || ! is_writable($dir)) {
            return false;
        }

        $payload = [
            'routing_mode' => ($cfg['routing_mode'] ?? 'erp_root') === 'vitrine_root' ? 'vitrine_root' : 'erp_root',
            'vitrine_ativa' => ! empty($cfg['vitrine_ativa']) ? 1 : 0,
            'dominio_principal' => vitrine_normalizar_host($cfg['dominio_principal'] ?? ''),
            'subdominio_painel' => vitrine_normalizar_host($cfg['subdominio_painel'] ?? ''),
            'subdominio_loja' => vitrine_normalizar_host($cfg['subdominio_loja'] ?? ''),
            'aceitar_subdominios' => ! isset($cfg['aceitar_subdominios']) || ! empty($cfg['aceitar_subdominios']) ? 1 : 0,
            'urls_amigaveis' => ! isset($cfg['urls_amigaveis']) || ! empty($cfg['urls_amigaveis']) ? 1 : 0,
            'updated_at' => date('c'),
        ];

        $tmp = $path . '.tmp.' . uniqid('', true);
        $bytes = @file_put_contents($tmp, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        if ($bytes === false) {
            @unlink($tmp);

            return false;
        }

        if (! @rename($tmp, $path)) {
            @unlink($tmp);

            return false;
        }

        return true;
    }
}

if (! function_exists('vitrine_host_corresponde')) {
    function vitrine_host_corresponde(string $reqHost, string $alvo, string $dominioPrincipal = '', bool $aceitarPrefixoSubdominio = true): bool
    {
        if ($reqHost === '' || $alvo === '') {
            return false;
        }

        if ($reqHost === $alvo || $reqHost === 'www.' . $alvo || ('www.' . $reqHost) === $alvo) {
            return true;
        }

        // Caso o usuário informe apenas o prefixo do subdomínio (ex.: "painel" ou "loja")
        if ($aceitarPrefixoSubdominio && strpos($alvo, '.') === false) {
            if ($dominioPrincipal !== '' && $reqHost === $alvo . '.' . $dominioPrincipal) {
                return true;
            }
            if (strpos($reqHost, $alvo . '.') === 0) {
                return true;
            }
        }

        return false;
    }
}

if (! function_exists('vitrine_resolver_papel_host')) {
    function vitrine_resolver_papel_host(?array $server = null): string
    {
        $server = $server ?? ($_SERVER ?? []);
        $cfg = vitrine_ler_cache_roteamento();

        if (empty($cfg['vitrine_ativa'])) {
            return 'erp';
        }

        $reqHost = vitrine_normalizar_host($server['HTTP_HOST'] ?? '');
        $dominioPrincipal = $cfg['dominio_principal'];
        $subPainel = $cfg['subdominio_painel'];
        $subLoja = $cfg['subdominio_loja'];
        $aceitarSub = ! empty($cfg['aceitar_subdominios']);

        if ($reqHost !== '' && $subPainel !== '' && vitrine_host_corresponde($reqHost, $subPainel, $dominioPrincipal, $aceitarSub)) {
            return 'erp';
        }

        if ($reqHost !== '' && $subLoja !== '' && vitrine_host_corresponde($reqHost, $subLoja, $dominioPrincipal, $aceitarSub)) {
            return 'vitrine';
        }

        if ($cfg['routing_mode'] === 'vitrine_root') {
            return 'vitrine';
        }

        return 'erp';
    }
}

if (! function_exists('vitrine_mesmo_dominio_base')) {
    function vitrine_mesmo_dominio_base(string $hostA, string $hostB): bool
    {
        $a = preg_replace('/^www\./', '', $hostA);
        $b = preg_replace('/^www\./', '', $hostB);
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b) {
            return true;
        }

        return substr($a, -(strlen($b) + 1)) === '.' . $b || substr($b, -(strlen($a) + 1)) === '.' . $a;
    }
}

if (! function_exists('vitrine_resolver_base_url')) {
    function vitrine_resolver_base_url(string $envBaseUrl, ?array $server = null): string
    {
        $server = $server ?? ($_SERVER ?? []);
        $rawHost = trim((string) ($server['HTTP_HOST'] ?? ''));

        if ($rawHost === '' || ! preg_match('/^[a-zA-Z0-9.\-]+(:\d+)?$/', $rawHost)) {
            return rtrim($envBaseUrl, '/') . '/';
        }

        $reqHost = vitrine_normalizar_host($rawHost);
        $envParsedHost = vitrine_normalizar_host((string) @parse_url($envBaseUrl, PHP_URL_HOST));
        $cfg = vitrine_ler_cache_roteamento();

        $isLocalReq = in_array($reqHost, ['localhost', '127.0.0.1'], true);
        $envPadrao = in_array($envParsedHost, ['', 'localhost', 'enter_baseurl'], true) || strpos($envBaseUrl, 'enter_baseurl') !== false;
        $aceitarSub = ! empty($cfg['aceitar_subdominios']);

        $permitido = $envPadrao
            || $isLocalReq
            || ($envParsedHost !== '' && vitrine_mesmo_dominio_base($reqHost, $envParsedHost))
            || ($cfg['dominio_principal'] !== '' && vitrine_mesmo_dominio_base($reqHost, $cfg['dominio_principal']))
            || ($cfg['subdominio_painel'] !== '' && vitrine_host_corresponde($reqHost, $cfg['subdominio_painel'], $cfg['dominio_principal'], $aceitarSub))
            || ($cfg['subdominio_loja'] !== '' && vitrine_host_corresponde($reqHost, $cfg['subdominio_loja'], $cfg['dominio_principal'], $aceitarSub))
            || (function_exists('multilojas_host_registrado') && multilojas_host_registrado($reqHost, $cfg['dominio_principal']));

        if (! $permitido) {
            return rtrim($envBaseUrl, '/') . '/';
        }

        $httpsServer = strtolower((string) ($server['HTTPS'] ?? ''));
        $fwdProto = strtolower(trim(explode(',', (string) ($server['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        $envScheme = strtolower((string) (@parse_url($envBaseUrl, PHP_URL_SCHEME) ?: 'http'));

        $isHttps = ($httpsServer !== '' && $httpsServer !== 'off')
            || $fwdProto === 'https'
            || ((string) ($server['SERVER_PORT'] ?? '') === '443')
            || (! $isLocalReq && $envScheme === 'https');

        $scheme = $isHttps ? 'https' : 'http';

        $scriptName = str_replace('\\', '/', (string) ($server['SCRIPT_NAME'] ?? ''));
        $posIdx = strpos($scriptName, '/index.php');
        if ($posIdx !== false) {
            $baseDir = substr($scriptName, 0, $posIdx);
        } else {
            $baseDir = dirname($scriptName);
        }
        $baseDir = '/' . trim((string) $baseDir, '/');
        $baseDir = ($baseDir === '/') ? '/' : $baseDir . '/';

        return $scheme . '://' . $rawHost . $baseDir;
    }
}

if (! function_exists('vitrine_host_ja_e_subdominio')) {
    function vitrine_host_ja_e_subdominio(string $host): bool
    {
        $clean = preg_replace('/^www\./', '', vitrine_normalizar_host($host));
        if ($clean === '' || $clean === 'localhost' || filter_var($clean, FILTER_VALIDATE_IP)) {
            return false;
        }

        $freeSuffixes = [
            '.free.nf',
            '.rf.gd',
            '.epizy.com',
            '.infinityfreeapp.com',
            '.42web.io',
            '.kesug.com',
            '.lovestoblog.com',
            '.000webhostapp.com',
            '.byethost',
        ];
        foreach ($freeSuffixes as $suffix) {
            if (stripos($clean, $suffix) !== false) {
                return true;
            }
        }

        $doubleTlds = [
            'com.br', 'net.br', 'org.br', 'gov.br', 'edu.br', 'ind.br',
            'emp.br', 'loja.br', 'dev.br', 'app.br', 'co.uk', 'com.ar',
            'com.pt', 'com.mx',
        ];
        $parts = explode('.', $clean);
        $numParts = count($parts);
        if ($numParts >= 3) {
            $tail2 = $parts[$numParts - 2] . '.' . $parts[$numParts - 1];
            if (in_array($tail2, $doubleTlds, true)) {
                return $numParts >= 4;
            }

            return true;
        }

        return false;
    }
}

if (! function_exists('vitrine_htaccess_suporta_urls_limpas')) {
    function vitrine_htaccess_suporta_urls_limpas(): bool
    {
        if (PHP_SAPI === 'cli-server') {
            return true;
        }

        $root = defined('FCPATH')
            ? rtrim((string) FCPATH, "/\\")
            : dirname(__DIR__, 2);
        $htaccess = $root . DIRECTORY_SEPARATOR . '.htaccess';
        if (! is_file($htaccess) || ! is_readable($htaccess)) {
            return false;
        }

        $conteudo = @file_get_contents($htaccess);
        if (! is_string($conteudo) || $conteudo === '') {
            return false;
        }

        return (bool) preg_match('/RewriteRule\s+\^.*index\.php/i', $conteudo);
    }
}

if (! function_exists('vitrine_construir_url_limpa')) {
    function vitrine_construir_url_limpa(string $uri = '', ?array $cfg = null): string
    {
        $cfg = $cfg ?? vitrine_ler_cache_roteamento();
        $base = function_exists('base_url') ? rtrim((string) base_url(), '/') : '';
        $cleanUri = ltrim($uri, '/');

        if ((! isset($cfg['urls_amigaveis']) || ! empty($cfg['urls_amigaveis'])) && vitrine_htaccess_suporta_urls_limpas()) {
            return $cleanUri === '' ? ($base . '/') : ($base . '/' . $cleanUri);
        }

        if ($cleanUri === '') {
            return $base . '/';
        }

        return function_exists('site_url') ? site_url($cleanUri) : ($base . '/index.php/' . $cleanUri);
    }
}
