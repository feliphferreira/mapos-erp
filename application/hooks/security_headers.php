<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

require_once APPPATH . 'helpers' . DIRECTORY_SEPARATOR . 'seguranca_cabecalhos_helper.php';

function enviarCabecalhosSeguranca()
{
    if (headers_sent() || PHP_SAPI === 'cli') {
        return;
    }

    foreach (segurancaCabecalhos($_ENV, $_SERVER) as $nome => $valor) {
        header($nome . ': ' . $valor);
    }
}
