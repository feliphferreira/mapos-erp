<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Regras dos padrões de cookie e sessão (adaptado da v5.3.2).
 */
function cookieEnvFlag($valor, $padrao)
{
    if ($valor === null || trim((string) $valor) === '') {
        return $padrao;
    }

    $flag = filter_var($valor, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

    return $flag ?? $padrao;
}

function cookieIpConfiavel($ip, $lista)
{
    $binario = @inet_pton((string) $ip);

    if ($binario === false) {
        return false;
    }

    $itens = is_array($lista) ? $lista : explode(',', (string) $lista);

    foreach ($itens as $item) {
        $item = trim((string) $item);

        if ($item === '') {
            continue;
        }

        $partes = array_pad(explode('/', $item, 2), 2, null);
        $rede = $partes[0];
        $mascara = $partes[1];
        $redeBinaria = @inet_pton($rede);

        if ($redeBinaria === false || strlen($redeBinaria) !== strlen($binario)) {
            continue;
        }

        $bits = strlen($binario) * 8;
        $mascara = $mascara === null ? $bits : (int) $mascara;

        if ($mascara < 0 || $mascara > $bits) {
            continue;
        }

        $bytesInteiros = intdiv($mascara, 8);
        $restoBits = $mascara % 8;

        if (substr($binario, 0, $bytesInteiros) !== substr($redeBinaria, 0, $bytesInteiros)) {
            continue;
        }

        if ($restoBits === 0) {
            return true;
        }

        $mascaraByte = (0xFF << (8 - $restoBits)) & 0xFF;

        if ((ord($binario[$bytesInteiros]) & $mascaraByte) === (ord($redeBinaria[$bytesInteiros]) & $mascaraByte)) {
            return true;
        }
    }

    return false;
}

function cookieRequisicaoHttps(array $server, $proxyIps)
{
    $https = strtolower((string) ($server['HTTPS'] ?? ''));

    if ($https !== '' && $https !== 'off') {
        return true;
    }

    $encaminhado = strtolower(trim((string) ($server['HTTP_X_FORWARDED_PROTO'] ?? '')));
    $partes = explode(',', $encaminhado);
    $encaminhado = trim($partes[0]);

    if ($encaminhado === 'https' && cookieIpConfiavel($server['REMOTE_ADDR'] ?? '', $proxyIps)) {
        return true;
    }

    return false;
}

function cookieSecure($valor, array $server, $proxyIps)
{
    $texto = strtolower(trim((string) $valor));

    if ($valor === null || $texto === '' || $texto === 'auto') {
        return cookieRequisicaoHttps($server, $proxyIps);
    }

    $flag = filter_var($texto, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

    return $flag ?? cookieRequisicaoHttps($server, $proxyIps);
}

function cookieSameSite($valor, $secure)
{
    $valor = ucfirst(strtolower(trim((string) $valor)));

    if (! in_array($valor, ['Lax', 'Strict', 'None'], true)) {
        return 'Lax';
    }

    if ($valor === 'None' && ! $secure) {
        return 'Lax';
    }

    return $valor;
}
