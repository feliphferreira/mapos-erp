<?php

require_once __DIR__ . DIRECTORY_SEPARATOR . 'cookie_seguro_helper.php';

/**
 * Cabeçalhos HTTP de segurança para o Map-OS (compatível com views Bootstrap 2 / jQuery).
 */
function segurancaCabecalhos(array $env, array $server)
{
    if (! cookieEnvFlag($env['APP_SECURITY_HEADERS'] ?? null, true)) {
        return [];
    }

    $cabecalhos = [
        'X-Frame-Options' => 'SAMEORIGIN',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(self), microphone=(), geolocation=(), payment=(), usb=()',
        'X-Permitted-Cross-Domain-Policies' => 'none',
    ];

    $padraoMaxAge = ($env['APP_ENVIRONMENT'] ?? '') === 'development' ? 0 : 31536000;
    $maxAge = filter_var($env['APP_HSTS_MAX_AGE'] ?? $padraoMaxAge, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($maxAge === false) {
        $maxAge = $padraoMaxAge;
    }

    if ($maxAge > 0 && cookieRequisicaoHttps($server, $env['APP_PROXY_IPS'] ?? '')) {
        $hsts = 'max-age=' . $maxAge;
        if (cookieEnvFlag($env['APP_HSTS_INCLUDE_SUBDOMAINS'] ?? null, false)) {
            $hsts .= '; includeSubDomains';
        }
        $cabecalhos['Strict-Transport-Security'] = $hsts;
    }

    return $cabecalhos;
}
