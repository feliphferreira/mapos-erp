<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Helper leve de boot para Multi-Lojas e Filiais (multi-banco SQL + ativos isolados).
 * Sem dependências de runtime do CodeIgniter — seguro para carregar em config.php e database.php.
 */

if (! function_exists('multilojas_registry_path')) {
    function multilojas_registry_path(): string
    {
        $appPath = defined('APPPATH')
            ? rtrim((string) APPPATH, "/\\")
            : dirname(__DIR__);

        return $appPath . DIRECTORY_SEPARATOR . '.multilojas.json';
    }
}

if (! function_exists('multilojas_secret_key')) {
    function multilojas_secret_key(): string
    {
        $raw = (string) ($_ENV['APP_ENCRYPTION_KEY'] ?? '');
        if ($raw === '') {
            $raw = (string) ($_ENV['DB_PASSWORD'] ?? '') . '|' . (string) ($_ENV['DB_DATABASE'] ?? 'mapos');
        }

        return hash('sha256', 'mapos_multilojas_v1|' . $raw, true);
    }
}

if (! function_exists('multilojas_b64url_encode')) {
    function multilojas_b64url_encode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

if (! function_exists('multilojas_b64url_decode')) {
    function multilojas_b64url_decode(string $data): string
    {
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        return $decoded === false ? '' : $decoded;
    }
}

if (! function_exists('multilojas_encrypt_secret')) {
    function multilojas_encrypt_secret(string $plain): string
    {
        if ($plain === '') {
            return '';
        }

        $key = multilojas_secret_key();
        if (function_exists('openssl_encrypt') && defined('OPENSSL_RAW_DATA')) {
            $ciphers = array_map('strtolower', openssl_get_cipher_methods());
            if (in_array('aes-256-gcm', $ciphers, true)) {
                $iv = random_bytes(12);
                $tag = '';
                $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
                if ($cipher !== false && strlen($tag) === 16) {
                    return 'mlgcm:' . multilojas_b64url_encode($iv . $tag . $cipher);
                }
            }
            if (in_array('aes-256-cbc', $ciphers, true)) {
                $iv = random_bytes(16);
                $cipher = openssl_encrypt($plain, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
                if ($cipher !== false) {
                    $mac = hash_hmac('sha256', $iv . $cipher, $key, true);

                    return 'mlcbc:' . multilojas_b64url_encode($iv . $mac . $cipher);
                }
            }
        }

        return '';
    }
}

if (! function_exists('multilojas_decrypt_secret')) {
    function multilojas_decrypt_secret(string $encoded): string
    {
        if ($encoded === '') {
            return '';
        }

        $key = multilojas_secret_key();
        if (strpos($encoded, 'mlgcm:') === 0 && function_exists('openssl_decrypt')) {
            $raw = multilojas_b64url_decode(substr($encoded, 6));
            if (strlen($raw) > 28) {
                $iv = substr($raw, 0, 12);
                $tag = substr($raw, 12, 16);
                $cipher = substr($raw, 28);
                $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

                return $plain === false ? '' : $plain;
            }

            return '';
        }

        if (strpos($encoded, 'mlcbc:') === 0 && function_exists('openssl_decrypt')) {
            $raw = multilojas_b64url_decode(substr($encoded, 6));
            if (strlen($raw) > 48) {
                $iv = substr($raw, 0, 16);
                $mac = substr($raw, 16, 32);
                $cipher = substr($raw, 48);
                $calc = hash_hmac('sha256', $iv . $cipher, $key, true);
                if (hash_equals($calc, $mac)) {
                    $plain = openssl_decrypt($cipher, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);

                    return $plain === false ? '' : $plain;
                }
            }

            return '';
        }

        return '';
    }
}

if (! function_exists('multilojas_hmac_sign')) {
    function multilojas_hmac_sign(string $payload): string
    {
        return multilojas_b64url_encode(hash_hmac('sha256', $payload, multilojas_secret_key(), true));
    }
}

if (! function_exists('multilojas_hmac_verify')) {
    function multilojas_hmac_verify(string $payload, string $sig): bool
    {
        if ($sig === '') {
            return false;
        }
        $expected = multilojas_hmac_sign($payload);

        return hash_equals($expected, $sig);
    }
}

if (! function_exists('multilojas_sanitizar_slug')) {
    function multilojas_sanitizar_slug(string $raw): string
    {
        $val = strtolower(trim($raw));
        if (function_exists('iconv')) {
            $conv = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $val);
            if (is_string($conv) && $conv !== '') {
                $val = strtolower($conv);
            }
        }
        $val = (string) preg_replace('/[^a-z0-9]+/', '-', $val);
        $val = trim($val, '-');
        if ($val === '') {
            return '';
        }

        return substr($val, 0, 56);
    }
}

if (! function_exists('multilojas_registro_padrao')) {
    function multilojas_registro_padrao(): array
    {
        return [
            'ativo' => 0,
            'permitir_troca_supervisores' => 0,
            'ver_estoque_rede' => 1,
            'updated_at' => '',
            'lojas' => [
                1 => [
                    'id' => 1,
                    'slug' => 'matriz',
                    'nome' => 'Matriz',
                    'sigla' => 'MAT',
                    'cor' => '#2563eb',
                    'is_matriz' => 1,
                    'ativo' => 1,
                    'em_manutencao' => 0,
                    'subdominio' => '',
                    'db_usa_padrao' => 1,
                    'db_hostname' => '',
                    'db_port' => 3306,
                    'db_username' => '',
                    'db_password_enc' => '',
                    'db_ssl' => 0,
                    'db_database' => (string) ($_ENV['DB_DATABASE'] ?? ''),
                ],
            ],
        ];
    }
}

if (! function_exists('multilojas_ler_registro')) {
    function multilojas_ler_registro(bool $forceReload = false): array
    {
        static $cache = null;
        if ($cache !== null && ! $forceReload) {
            return $cache;
        }

        $padrao = multilojas_registro_padrao();
        $path = multilojas_registry_path();
        if (! is_file($path) || ! is_readable($path)) {
            $cache = $padrao;

            return $cache;
        }

        $raw = @file_get_contents($path);
        if (! is_string($raw) || $raw === '') {
            $cache = $padrao;

            return $cache;
        }

        $decoded = @json_decode($raw, true);
        if (! is_array($decoded) || empty($decoded['lojas']) || ! is_array($decoded['lojas'])) {
            $cache = $padrao;

            return $cache;
        }

        $lojas = [];
        foreach ($decoded['lojas'] as $k => $row) {
            if (! is_array($row)) {
                continue;
            }
            $id = (int) ($row['id'] ?? $k);
            if ($id <= 0) {
                continue;
            }
            $slug = multilojas_sanitizar_slug((string) ($row['slug'] ?? ($id === 1 ? 'matriz' : 'loja-' . $id)));
            if ($slug === '') {
                $slug = $id === 1 ? 'matriz' : 'loja-' . $id;
            }
            $cor = trim((string) ($row['cor'] ?? '#2563eb'));
            if (! preg_match('/^#[0-9a-fA-F]{6}$/', $cor)) {
                $cor = '#2563eb';
            }
            $lojas[$id] = [
                'id' => $id,
                'slug' => $slug,
                'nome' => trim((string) ($row['nome'] ?? ($id === 1 ? 'Matriz' : 'Loja ' . $id))),
                'sigla' => strtoupper(substr(trim((string) ($row['sigla'] ?? ($id === 1 ? 'MAT' : 'L' . $id))), 0, 8)),
                'cor' => $cor,
                'is_matriz' => ! empty($row['is_matriz']) || $id === 1 ? 1 : 0,
                'ativo' => isset($row['ativo']) ? ((int) $row['ativo'] ? 1 : 0) : 1,
                'em_manutencao' => ! empty($row['em_manutencao']) ? 1 : 0,
                'subdominio' => function_exists('vitrine_normalizar_host')
                    ? vitrine_normalizar_host((string) ($row['subdominio'] ?? ''))
                    : strtolower(trim((string) ($row['subdominio'] ?? ''))),
                'db_usa_padrao' => ! isset($row['db_usa_padrao']) || ! empty($row['db_usa_padrao']) ? 1 : 0,
                'db_hostname' => trim((string) ($row['db_hostname'] ?? '')),
                'db_port' => max(1, min(65535, (int) ($row['db_port'] ?? 3306))),
                'db_username' => trim((string) ($row['db_username'] ?? '')),
                'db_password_enc' => (string) ($row['db_password_enc'] ?? ''),
                'db_ssl' => ! empty($row['db_ssl']) ? 1 : 0,
                'db_database' => trim((string) ($row['db_database'] ?? '')),
            ];
        }

        if (! isset($lojas[1])) {
            $lojas[1] = $padrao['lojas'][1];
        }
        ksort($lojas);

        $cache = [
            'ativo' => ! empty($decoded['ativo']) ? 1 : 0,
            'permitir_troca_supervisores' => ! empty($decoded['permitir_troca_supervisores']) ? 1 : 0,
            'ver_estoque_rede' => ! isset($decoded['ver_estoque_rede']) || ! empty($decoded['ver_estoque_rede']) ? 1 : 0,
            'updated_at' => (string) ($decoded['updated_at'] ?? ''),
            'lojas' => $lojas,
        ];

        return $cache;
    }
}

if (! function_exists('multilojas_limpar_cache_memoria')) {
    function multilojas_limpar_cache_memoria(): void
    {
        multilojas_ler_registro(true);
        multilojas_resolver_loja_ativa(null, true);
    }
}

if (! function_exists('multilojas_esta_ativo')) {
    function multilojas_esta_ativo(): bool
    {
        $reg = multilojas_ler_registro();

        return ! empty($reg['ativo']);
    }
}

if (! function_exists('multilojas_host_registrado')) {
    function multilojas_host_registrado(string $reqHost, string $dominioPrincipal = ''): bool
    {
        $host = function_exists('vitrine_normalizar_host')
            ? vitrine_normalizar_host($reqHost)
            : strtolower(trim($reqHost));
        if ($host === '') {
            return false;
        }

        $reg = multilojas_ler_registro();
        if (empty($reg['ativo'])) {
            return false;
        }

        foreach ($reg['lojas'] as $loja) {
            if (empty($loja['ativo']) || empty($loja['subdominio'])) {
                continue;
            }
            if (function_exists('vitrine_host_corresponde')) {
                if (vitrine_host_corresponde($host, $loja['subdominio'], $dominioPrincipal, true)) {
                    return true;
                }
            } elseif ($host === $loja['subdominio']) {
                return true;
            }
        }

        return false;
    }
}

if (! function_exists('multilojas_primeiro_segmento_uri')) {
    function multilojas_primeiro_segmento_uri(?array $server = null): string
    {
        $server = $server ?? ($_SERVER ?? []);
        $reqUri = (string) ($server['REQUEST_URI'] ?? '');
        $path = (string) (@parse_url($reqUri, PHP_URL_PATH) ?? '');
        $scriptName = str_replace('\\', '/', (string) ($server['SCRIPT_NAME'] ?? ''));

        $posIdx = strpos($scriptName, '/index.php');
        $baseDir = $posIdx !== false ? substr($scriptName, 0, $posIdx) : rtrim(dirname($scriptName), '/');
        if ($baseDir !== '' && $baseDir !== '/' && strpos($path, $baseDir) === 0) {
            $path = substr($path, strlen($baseDir));
        }

        $path = ltrim($path, '/');
        if (stripos($path, 'index.php/') === 0) {
            $path = substr($path, 10);
        } elseif (strtolower($path) === 'index.php') {
            $path = '';
        }

        $path = trim($path, '/');
        if ($path === '') {
            return '';
        }

        $parts = explode('/', $path);

        return strtolower((string) ($parts[0] ?? ''));
    }
}

if (! function_exists('multilojas_capturar_prefixo_url_boot')) {
    function multilojas_capturar_prefixo_url_boot(): int
    {
        if (PHP_SAPI === 'cli') {
            return 0;
        }
        $reg = multilojas_ler_registro();
        if (empty($reg['ativo'])) {
            return 0;
        }

        $reqUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if ($reqUri === '') {
            return 0;
        }
        $qPos = strpos($reqUri, '?');
        $rawPath = $qPos !== false ? substr($reqUri, 0, $qPos) : $reqUri;
        $query = $qPos !== false ? substr($reqUri, $qPos + 1) : '';

        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $posIdx = strpos($scriptName, '/index.php');
        $baseDir = $posIdx !== false ? substr($scriptName, 0, $posIdx) : rtrim(dirname($scriptName), '/');
        if ($baseDir === '/' || $baseDir === '.') {
            $baseDir = '';
        }

        $rel = $rawPath;
        if ($baseDir !== '' && strpos($rel, $baseDir) === 0) {
            $rel = substr($rel, strlen($baseDir));
        }

        $hasIdx = false;
        if (preg_match('#^/index\.php(?:/|$)#i', $rel)) {
            $hasIdx = true;
            $rel = (string) preg_replace('#^/index\.php#i', '', $rel);
        }

        $trimmed = ltrim($rel, '/');
        if ($trimmed === '') {
            return 0;
        }
        $parts = explode('/', $trimmed, 2);
        $first = (string) ($parts[0] ?? '');
        $rest = (string) ($parts[1] ?? '');

        if (! ctype_digit($first)) {
            return 0;
        }
        $lojaId = (int) $first;
        if ($lojaId <= 0 || ! isset($reg['lojas'][$lojaId]) || empty($reg['lojas'][$lojaId]['ativo'])) {
            return 0;
        }

        $GLOBALS['__ml_url_loja_id'] = $lojaId;

        $prefixRebuilt = $baseDir . ($hasIdx ? '/index.php' : '');
        $newPath = $prefixRebuilt . ($rest !== '' ? '/' . $rest : '/');
        $_SERVER['REQUEST_URI'] = $newPath . ($query !== '' ? '?' . $query : '');

        foreach (['PATH_INFO', 'ORIG_PATH_INFO'] as $svKey) {
            if (! empty($_SERVER[$svKey])) {
                $pv = (string) $_SERVER[$svKey];
                $pv = (string) preg_replace('#^/' . $lojaId . '(?=/|$)#', '', $pv, 1);
                $_SERVER[$svKey] = $pv !== '' ? $pv : '/';
            }
        }
        if (! empty($_SERVER['PHP_SELF'])) {
            $_SERVER['PHP_SELF'] = (string) preg_replace('#(/index\.php)?/' . $lojaId . '(?=/|$)#i', '$1', (string) $_SERVER['PHP_SELF'], 1);
        }

        return $lojaId;
    }
}

if (! function_exists('multilojas_cookie_loja_id')) {
    function multilojas_cookie_loja_id(): int
    {
        $cookieVal = isset($_COOKIE['mapos_loja_ctx']) ? trim((string) $_COOKIE['mapos_loja_ctx']) : '';
        if ($cookieVal === '') {
            return 0;
        }
        $parts = explode('.', $cookieVal);
        if (count($parts) !== 4) {
            return 0;
        }
        [$idStr, $slugPart, $tsStr, $sig] = $parts;
        if (! ctype_digit($idStr) || ! ctype_digit($tsStr)) {
            return 0;
        }
        $payload = $idStr . '.' . $slugPart . '.' . $tsStr;

        return multilojas_hmac_verify($payload, $sig) ? (int) $idStr : 0;
    }
}

if (! function_exists('multilojas_resolver_loja_ativa')) {
    function multilojas_resolver_loja_ativa(?array $server = null, bool $forceReload = false): array
    {
        static $resolved = null;
        if ($resolved !== null && ! $forceReload && $server === null) {
            return $resolved;
        }

        $reg = multilojas_ler_registro($forceReload);
        $lojas = $reg['lojas'];
        $matriz = $lojas[1];
        $matriz['resolved_by'] = 'default';
        $matriz['multilojas_ativo'] = ! empty($reg['ativo']) ? 1 : 0;

        if (empty($reg['ativo'])) {
            if ($server === null) {
                $resolved = $matriz;
            }

            return $matriz;
        }

        $srv = $server ?? ($_SERVER ?? []);
        $rawHost = trim((string) ($srv['HTTP_HOST'] ?? ''));
        $reqHost = function_exists('vitrine_normalizar_host')
            ? vitrine_normalizar_host($rawHost)
            : strtolower((string) preg_replace('/:\d+$/', '', $rawHost));
        $domPrincipal = '';
        $vitRoutingModeMatriz = 'erp_root';
        $rootVitCache = (defined('FCPATH') ? rtrim((string) FCPATH, "/\\") : dirname(__DIR__, 2))
            . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'temp' . DIRECTORY_SEPARATOR . 'vitrine_routing_cache.json';
        if (is_file($rootVitCache) && is_readable($rootVitCache)) {
            $rawVit = @file_get_contents($rootVitCache);
            $decVit = is_string($rawVit) ? @json_decode($rawVit, true) : null;
            if (is_array($decVit)) {
                $rawDom = (string) ($decVit['dominio_principal'] ?? '');
                $domPrincipal = function_exists('vitrine_normalizar_host') ? vitrine_normalizar_host($rawDom) : strtolower(trim($rawDom));
                $vitRoutingModeMatriz = ($decVit['routing_mode'] ?? 'erp_root') === 'vitrine_root' ? 'vitrine_root' : 'erp_root';
            }
        }

        // 1) Correspondência por subdomínio / domínio próprio da loja
        if ($reqHost !== '') {
            foreach ($lojas as $loja) {
                if (empty($loja['ativo']) || empty($loja['subdominio'])) {
                    continue;
                }
                $match = function_exists('vitrine_host_corresponde')
                    ? vitrine_host_corresponde($reqHost, $loja['subdominio'], $domPrincipal, true)
                    : ($reqHost === $loja['subdominio']);
                if ($match) {
                    $loja['resolved_by'] = 'host';
                    $loja['multilojas_ativo'] = 1;
                    if ($server === null) {
                        $resolved = $loja;
                    }

                    return $loja;
                }
            }
        }

        // 2) Prefixo numérico explícito na URL (ex.: /2, /index.php/2/login)
        $urlLojaId = ($server === null) ? (int) ($GLOBALS['__ml_url_loja_id'] ?? 0) : 0;
        if ($urlLojaId > 0 && isset($lojas[$urlLojaId]) && ! empty($lojas[$urlLojaId]['ativo'])) {
            $lojaUrl = $lojas[$urlLojaId];
            $lojaUrl['resolved_by'] = 'url_prefix';
            $lojaUrl['multilojas_ativo'] = 1;
            if (! headers_sent() && multilojas_cookie_loja_id() !== $urlLojaId) {
                multilojas_definir_cookie_contexto($urlLojaId, (string) $lojaUrl['slug']);
            }
            if ($server === null) {
                $resolved = $lojaUrl;
            }

            return $lojaUrl;
        }

        // 2.5) Isolamento explícito por aba/requisição (Header X-Mapos-Loja-Id e fallback Referer em POST/XHR)
        $primeiroSegCtx = multilojas_primeiro_segmento_uri($srv);
        $isTrocaLojaRoute = ($primeiroSegCtx === 'multilojas');
        if (! $isTrocaLojaRoute) {
            $hdrLojaRaw = trim((string) ($srv['HTTP_X_MAPOS_LOJA_ID'] ?? ''));
            if ($hdrLojaRaw !== '' && ctype_digit($hdrLojaRaw)) {
                $hdrLojaId = (int) $hdrLojaRaw;
                if ($hdrLojaId > 0 && isset($lojas[$hdrLojaId]) && ! empty($lojas[$hdrLojaId]['ativo'])) {
                    $lojaHdr = $lojas[$hdrLojaId];
                    $lojaHdr['resolved_by'] = 'header';
                    $lojaHdr['multilojas_ativo'] = 1;
                    if ($server === null) {
                        $resolved = $lojaHdr;
                    }

                    return $lojaHdr;
                }
            }

            $reqMethod = strtoupper((string) ($srv['REQUEST_METHOD'] ?? 'GET'));
            $isXhr = strtolower((string) ($srv['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
            if ((! in_array($reqMethod, ['GET', 'HEAD', 'OPTIONS'], true) || $isXhr) && ! empty($srv['HTTP_REFERER'])) {
                $refParts = @parse_url((string) $srv['HTTP_REFERER']);
                $refHostRaw = trim((string) ($refParts['host'] ?? ''));
                $refHost = function_exists('vitrine_normalizar_host')
                    ? vitrine_normalizar_host($refHostRaw)
                    : strtolower($refHostRaw);
                if ($refHost !== '' && $reqHost !== '' && $refHost === $reqHost) {
                    $refRel = (string) ($refParts['path'] ?? '');
                    $scriptNameRef = str_replace('\\', '/', (string) ($srv['SCRIPT_NAME'] ?? ''));
                    $posIdxRef = strpos($scriptNameRef, '/index.php');
                    $baseDirRef = $posIdxRef !== false ? substr($scriptNameRef, 0, $posIdxRef) : rtrim(dirname($scriptNameRef), '/');
                    if ($baseDirRef === '/' || $baseDirRef === '.') {
                        $baseDirRef = '';
                    }
                    if ($baseDirRef !== '' && strpos($refRel, $baseDirRef) === 0) {
                        $refRel = substr($refRel, strlen($baseDirRef));
                    }
                    if (preg_match('#^/(?:index\.php/)?(\d+)(?:/|$)#i', $refRel, $refM)) {
                        $refLojaId = (int) $refM[1];
                        if ($refLojaId > 0 && isset($lojas[$refLojaId]) && ! empty($lojas[$refLojaId]['ativo'])) {
                            $lojaRef = $lojas[$refLojaId];
                            $lojaRef['resolved_by'] = 'referer';
                            $lojaRef['multilojas_ativo'] = 1;
                            if ($server === null) {
                                $resolved = $lojaRef;
                            }

                            return $lojaRef;
                        }
                    }
                }
            }
        }

        // 3) Parâmetro público ?u=<slug|id> apenas em rotas públicas (WhatsApp / links de cliente)
        $uParam = isset($_GET['u']) ? trim((string) $_GET['u']) : '';
        if ($uParam !== '') {
            $primeiro = multilojas_primeiro_segmento_uri($srv);
            $isPublicRoute = in_array($primeiro, ['pedido', 'loja', 'mine', 'agenda_ics'], true);
            if (! $isPublicRoute && $primeiro === '' && $vitRoutingModeMatriz === 'vitrine_root') {
                $isPublicRoute = true;
            }
            if ($isPublicRoute) {
                $uSlug = multilojas_sanitizar_slug($uParam);
                foreach ($lojas as $loja) {
                    if (empty($loja['ativo'])) {
                        continue;
                    }
                    if ($loja['slug'] === $uSlug || (ctype_digit($uParam) && (int) $loja['id'] === (int) $uParam)) {
                        $loja['resolved_by'] = 'public_param';
                        $loja['multilojas_ativo'] = 1;
                        if ($server === null) {
                            $resolved = $loja;
                        }

                        return $loja;
                    }
                }
            }
        }

        // 4) Cookie assinado HMAC para operação em domínio principal compartilhado
        $cookieVal = isset($_COOKIE['mapos_loja_ctx']) ? trim((string) $_COOKIE['mapos_loja_ctx']) : '';
        if ($cookieVal !== '') {
            $parts = explode('.', $cookieVal);
            if (count($parts) === 4) {
                [$idStr, $slugPart, $tsStr, $sig] = $parts;
                if (ctype_digit($idStr) && ctype_digit($tsStr)) {
                    $payload = $idStr . '.' . $slugPart . '.' . $tsStr;
                    if (multilojas_hmac_verify($payload, $sig)) {
                        $idCookie = (int) $idStr;
                        if (isset($lojas[$idCookie]) && ! empty($lojas[$idCookie]['ativo'])) {
                            $lojaCookie = $lojas[$idCookie];
                            $lojaCookie['resolved_by'] = 'cookie';
                            $lojaCookie['multilojas_ativo'] = 1;
                            if ($server === null) {
                                $resolved = $lojaCookie;
                            }

                            return $lojaCookie;
                        }
                    }
                }
            }
        }

        if ($server === null) {
            $resolved = $matriz;
        }

        return $matriz;
    }
}

if (! function_exists('multilojas_definir_cookie_contexto')) {
    function multilojas_definir_cookie_contexto(int $lojaId, string $slug): void
    {
        $cleanSlug = multilojas_sanitizar_slug($slug);
        if ($cleanSlug === '') {
            $cleanSlug = $lojaId === 1 ? 'matriz' : 'loja-' . $lojaId;
        }
        $ts = (string) time();
        $payload = $lojaId . '.' . $cleanSlug . '.' . $ts;
        $val = $payload . '.' . multilojas_hmac_sign($payload);
        $expires = time() + (86400 * 90);

        if (function_exists('mapos_set_cookie_seguro')) {
            mapos_set_cookie_seguro('mapos_loja_ctx', $val, [
                'expires' => $expires,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            @setcookie('mapos_loja_ctx', $val, [
                'expires' => $expires,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        $_COOKIE['mapos_loja_ctx'] = $val;
    }
}

if (! function_exists('multilojas_sess_cookie_name')) {
    function multilojas_sess_cookie_name(string $baseName): string
    {
        $cleanBase = strtolower((string) preg_replace('/[^0-9a-z_-]/i', '', $baseName));
        if ($cleanBase === '') {
            $cleanBase = 'app_session';
        }

        $loja = multilojas_resolver_loja_ativa();
        $id = (int) ($loja['id'] ?? 1);
        if ($id <= 1 || empty($loja['multilojas_ativo'])) {
            return $cleanBase;
        }

        return $cleanBase . '_s' . $id;
    }
}

if (! function_exists('multilojas_aplicar_db_config')) {
    function multilojas_aplicar_db_config(array $dbMatriz): array
    {
        $loja = multilojas_resolver_loja_ativa();
        $id = (int) ($loja['id'] ?? 1);
        if ($id <= 1 || ! empty($loja['is_matriz']) || empty($loja['multilojas_ativo'])) {
            return $dbMatriz;
        }

        $targetDb = trim((string) ($loja['db_database'] ?? ''));
        if ($targetDb === '') {
            return $dbMatriz;
        }

        $cfg = $dbMatriz;
        $cfg['dsn'] = '';
        $cfg['database'] = $targetDb;

        if (empty($loja['db_usa_padrao'])) {
            $host = trim((string) ($loja['db_hostname'] ?? ''));
            $port = (int) ($loja['db_port'] ?? 3306);
            $user = trim((string) ($loja['db_username'] ?? ''));
            $pass = multilojas_decrypt_secret((string) ($loja['db_password_enc'] ?? ''));
            if ($host !== '') {
                $cfg['hostname'] = $host;
            }
            if ($port > 0 && $port !== 3306) {
                $cfg['port'] = $port;
            }
            if ($user !== '') {
                $cfg['username'] = $user;
            }
            $cfg['password'] = $pass;
            if (! empty($loja['db_ssl'])) {
                $cfg['encrypt'] = ['ssl_verify' => false];
            }
        }

        return $cfg;
    }
}

if (! function_exists('multilojas_loja_atual_id')) {
    function multilojas_loja_atual_id(): int
    {
        $loja = multilojas_resolver_loja_ativa();

        return (int) ($loja['id'] ?? 1);
    }
}

if (! function_exists('multilojas_loja_atual_slug')) {
    function multilojas_loja_atual_slug(): string
    {
        $loja = multilojas_resolver_loja_ativa();
        $slug = multilojas_sanitizar_slug((string) ($loja['slug'] ?? 'matriz'));

        return $slug !== '' ? $slug : 'matriz';
    }
}

if (! function_exists('multilojas_is_matriz_ativa')) {
    function multilojas_is_matriz_ativa(): bool
    {
        $loja = multilojas_resolver_loja_ativa();

        return (int) ($loja['id'] ?? 1) <= 1 || ! empty($loja['is_matriz']);
    }
}

if (! function_exists('multilojas_asset_rel_dir')) {
    function multilojas_asset_rel_dir(string $tipo): string
    {
        $permitidos = ['uploads', 'anexos', 'arquivos', 'userImage'];
        $cleanTipo = in_array($tipo, $permitidos, true) ? $tipo : 'uploads';

        if (! multilojas_esta_ativo() || multilojas_is_matriz_ativa()) {
            return 'assets/' . $cleanTipo;
        }

        $slug = multilojas_loja_atual_slug();

        return 'assets/' . $cleanTipo . '/lojas/' . $slug;
    }
}

if (! function_exists('multilojas_asset_abs_dir')) {
    function multilojas_asset_abs_dir(string $tipo): string
    {
        $root = defined('FCPATH')
            ? rtrim((string) FCPATH, "/\\")
            : dirname(__DIR__, 2);

        return $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, multilojas_asset_rel_dir($tipo));
    }
}

if (! function_exists('multilojas_user_image_url')) {
    function multilojas_user_image_url(?string $filename, bool $returnNullIfMissing = false): ?string
    {
        $clean = basename(trim((string) $filename));
        $root = defined('FCPATH')
            ? rtrim((string) FCPATH, "/\\")
            : dirname(__DIR__, 2);

        if ($clean !== '' && $clean !== '.' && $clean !== '..') {
            $lojaRel = multilojas_asset_rel_dir('userImage') . '/' . $clean;
            if (is_file($root . '/' . $lojaRel)) {
                return function_exists('base_url') ? base_url($lojaRel) : ('/' . $lojaRel);
            }

            $matrizRel = 'assets/userImage/' . $clean;
            if ($lojaRel !== $matrizRel && is_file($root . '/' . $matrizRel)) {
                return function_exists('base_url') ? base_url($matrizRel) : ('/' . $matrizRel);
            }
        }

        if ($returnNullIfMissing) {
            return null;
        }

        return function_exists('base_url') ? base_url('assets/img/User.png') : '/assets/img/User.png';
    }
}

if (! function_exists('multilojas_anexar_param_publico')) {
    function multilojas_anexar_param_publico(string $url): string
    {
        if ($url === '' || ! multilojas_esta_ativo() || multilojas_is_matriz_ativa()) {
            return $url;
        }

        $loja = multilojas_resolver_loja_ativa();
        $resolvedBy = (string) ($loja['resolved_by'] ?? 'default');
        if ($resolvedBy === 'host' && ! empty($loja['subdominio'])) {
            return $url;
        }

        if (preg_match('/([?&])u=/i', $url)) {
            return $url;
        }

        $slug = multilojas_loja_atual_slug();
        $sep = strpos($url, '?') !== false ? '&' : '?';

        return $url . $sep . 'u=' . rawurlencode($slug);
    }
}

if (! function_exists('multilojas_index_page')) {
    function multilojas_index_page(string $default = 'index.php'): string
    {
        if (! multilojas_esta_ativo()) {
            return $default;
        }
        $loja = multilojas_resolver_loja_ativa();
        $id = (int) ($loja['id'] ?? 1);
        $resolvedBy = (string) ($loja['resolved_by'] ?? 'default');
        if ($id > 1 && $resolvedBy !== 'host' && empty($loja['subdominio'])) {
            return rtrim($default, '/') . '/' . $id;
        }

        return $default;
    }
}

if (! function_exists('multilojas_url_rota_loja')) {
    function multilojas_url_rota_loja(array $loja, string $rota = '', ?string $currentBaseUrl = null): string
    {
        $base = rtrim(multilojas_url_base_loja($loja, $currentBaseUrl), '/');
        $id = (int) ($loja['id'] ?? 1);
        $sub = trim((string) ($loja['subdominio'] ?? ''));
        $rotaClean = ltrim(trim($rota), '/');

        $url = $base . '/index.php';
        if ($id > 1 && $sub === '') {
            $url .= '/' . $id;
        }
        if ($rotaClean !== '') {
            $url .= '/' . $rotaClean;
        }

        return $url;
    }
}

if (! function_exists('multilojas_url_atalho_loja')) {
    function multilojas_url_atalho_loja(array $loja, ?string $currentBaseUrl = null): string
    {
        $base = rtrim(multilojas_url_base_loja($loja, $currentBaseUrl), '/');
        $id = (int) ($loja['id'] ?? 1);
        $sub = trim((string) ($loja['subdominio'] ?? ''));

        if ($sub !== '' || $id <= 1) {
            return $base . '/';
        }

        return $base . '/' . $id;
    }
}

if (! function_exists('multilojas_url_base_loja')) {
    function multilojas_url_base_loja(array $loja, ?string $currentBaseUrl = null): string
    {
        $base = $currentBaseUrl;
        if ($base === null || $base === '') {
            $base = function_exists('base_url') ? (string) base_url() : '/';
        }
        $base = rtrim($base, '/') . '/';

        $sub = trim((string) ($loja['subdominio'] ?? ''));
        if ($sub === '') {
            return $base;
        }

        $parsed = @parse_url($base);
        $scheme = $parsed['scheme'] ?? 'http';
        $curHost = strtolower((string) ($parsed['host'] ?? ''));
        $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';
        $path = $parsed['path'] ?? '/';

        $targetHost = $sub;
        if (strpos($sub, '.') === false) {
            $domBase = '';
            if (function_exists('vitrine_ler_cache_roteamento')) {
                $vitCfg = vitrine_ler_cache_roteamento();
                $domBase = (string) ($vitCfg['dominio_principal'] ?? '');
            }
            if ($domBase === '' && $curHost !== '' && strpos($curHost, '.') !== false && ! filter_var($curHost, FILTER_VALIDATE_IP)) {
                $domBase = preg_replace('/^www\./', '', $curHost);
            }
            if ($domBase === '') {
                return $base;
            }
            $targetHost = $sub . '.' . $domBase;
        }

        return $scheme . '://' . $targetHost . $port . $path;
    }
}
