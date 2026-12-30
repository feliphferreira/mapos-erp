<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/../helpers/vitrine_host_helper.php';
require_once __DIR__ . '/../helpers/multilojas_boot_helper.php';

$active_group = 'default';
$query_builder = true;
$dbMatriz = [
    'dsn' => $_ENV['DB_DSN'] ?? '',
    'hostname' => $_ENV['DB_HOSTNAME'] ?? 'enter_hostname',
    'username' => $_ENV['DB_USERNAME'] ?? 'enter_db_username',
    'password' => $_ENV['DB_PASSWORD'] ?? 'enter_db_password',
    'database' => $_ENV['DB_DATABASE'] ?? 'enter_database_name',
    'dbdriver' => $_ENV['DB_DRIVER'] ?? 'mysqli',
    'dbprefix' => $_ENV['DB_PREFIX'] ?? '',
    'pconnect' => false,
    'db_debug' => (ENVIRONMENT !== 'production'),
    'cache_on' => false,
    'cachedir' => '',
    'char_set' => $_ENV['DB_CHARSET'] ?? 'utf8',
    'dbcollat' => $_ENV['DB_COLLATION'] ?? 'utf8_general_ci',
    'swap_pre' => '',
    'encrypt' => false,
    'compress' => false,
    'stricton' => false,
    'failover' => [],
    'save_queries' => true,
];

$db['matriz'] = $dbMatriz;
$db['default'] = multilojas_aplicar_db_config($dbMatriz);
