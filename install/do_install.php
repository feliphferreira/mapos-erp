<?php

ini_set('max_execution_time', 300);
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Captura erros fatais e os retorna como JSON
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        echo json_encode([
            'success' => false,
            'message' => 'Erro PHP fatal: ' . $error['message'] . ' (arquivo: ' . basename($error['file']) . ', linha: ' . $error['line'] . ')'
        ]);
    }
});

header('Content-Type: application/json');

try {

$settings_file = __DIR__ . DIRECTORY_SEPARATOR . 'settings.json';

if (! file_exists($settings_file)) {
    echo json_encode(['success' => false, 'message' => 'Arquivo settings.json não encontrado!']);
    exit();
}

$contents = file_get_contents($settings_file);
$settings = json_decode($contents, true);

if (! empty($_POST)) {
    $host           = $_POST['host']           ?? '';
    $dbuser         = $_POST['dbuser']         ?? '';
    $dbpassword     = $_POST['dbpassword']     ?? '';
    $dbname         = $_POST['dbname']         ?? '';
    $full_name      = $_POST['full_name']      ?? '';
    $email          = $_POST['email']          ?? '';
    $login_password = $_POST['password']       ?? '';
    $base_url       = $_POST['base_url']       ?? '';

    // Verificar campos obrigatórios
    if (! ($host && $dbuser && $dbname && $full_name && $email && $login_password && $base_url)) {
        echo json_encode(['success' => false, 'message' => 'Por favor insira todos os campos.']);
        exit();
    }

    // Verificar email
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        echo json_encode(['success' => false, 'message' => 'Por favor insira um email válido.']);
        exit();
    }

    // Verificar conexão com o banco
    mysqli_report(MYSQLI_REPORT_OFF);
    try {
        $mysqli = @new mysqli($host, $dbuser, $dbpassword, $dbname);
        if (mysqli_connect_errno()) {
            echo json_encode(['success' => false, 'message' => 'Erro de banco de dados: ' . $mysqli->connect_error]);
            exit();
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro de banco de dados: ' . $e->getMessage()]);
        exit();
    }

    // Verificar arquivo SQL
    $sql_file = __DIR__ . DIRECTORY_SEPARATOR . $settings['database_file'];
    $sql_file = realpath($settings['database_file'] === '../banco.sql'
        ? __DIR__ . '/../banco.sql'
        : $settings['database_file']);

    if (! $sql_file || ! is_file($sql_file)) {
        echo json_encode(['success' => false, 'message' => 'O arquivo banco.sql não foi encontrado. Esperado em: ' . dirname(__DIR__) . '/banco.sql']);
        exit();
    }

    // Verificar se já está instalado
    $env_path    = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'application' . DIRECTORY_SEPARATOR . '.env';
    $is_installed = file_exists($env_path);
    if ($is_installed) {
        echo json_encode(['success' => false, 'message' => 'Este sistema já está instalado! Remova o arquivo application/.env para reinstalar.']);
        exit();
    }

    // Verificar .env.example
    $env_example_path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'application' . DIRECTORY_SEPARATOR . '.env.example';
    if (! file_exists($env_example_path)) {
        echo json_encode(['success' => false, 'message' => 'Arquivo application/.env.example não encontrado no servidor!']);
        exit();
    }

    // Importar SQL (suprime erros de "table already exists" de instalações anteriores)
    mysqli_report(MYSQLI_REPORT_OFF);
    $sql = file_get_contents($sql_file);
    $now = date('Y-m-d H:i:s');
    $sql = str_replace('admin_name',       $full_name,                                         $sql);
    $sql = str_replace('admin_email',      $email,                                             $sql);
    $sql = str_replace('admin_password',   password_hash($login_password, PASSWORD_DEFAULT),   $sql);
    $sql = str_replace('admin_created_at', $now,                                               $sql);

    $mysqli->multi_query($sql);
    do {
        // consumir todos os resultados
    } while (mysqli_more_results($mysqli) && mysqli_next_result($mysqli));
    $mysqli->close();

    // Nova conexão limpa para atualizar credenciais do admin
    $mysqli2 = new mysqli($host, $dbuser, $dbpassword, $dbname);
    if (!mysqli_connect_errno()) {
        $hashed = password_hash($login_password, PASSWORD_DEFAULT);
        // Atualiza as credenciais do admin (id=1) com os dados do formulário
        $mysqli2->query(
            "UPDATE `usuarios` SET
                `nome`    = '" . $mysqli2->real_escape_string($full_name) . "',
                `email`   = '" . $mysqli2->real_escape_string($email) . "',
                `senha`   = '" . $mysqli2->real_escape_string($hashed) . "',
                `situacao` = 1
            WHERE `idUsuarios` = 1 LIMIT 1"
        );
        $mysqli2->close();
    }


    // Montar .env
    $base_url = rtrim(trim($base_url), '/') . '/';
    $env_file = file_get_contents($env_example_path);
    $encryption_key = bin2hex(random_bytes(16));
    $jwt_key        = function_exists('openssl_random_pseudo_bytes')
        ? base64_encode(openssl_random_pseudo_bytes(32))
        : base64_encode(bin2hex(random_bytes(16)));

    $env_file = str_replace('enter_db_hostname',    $host,           $env_file);
    $env_file = str_replace('enter_db_username',    $dbuser,         $env_file);
    $env_file = str_replace('enter_db_password',    $dbpassword,     $env_file);
    $env_file = str_replace('enter_db_name',        $dbname,         $env_file);
    $env_file = str_replace('enter_encryption_key', $encryption_key, $env_file);
    $env_file = str_replace('enter_baseurl',        $base_url,       $env_file);
    $env_file = str_replace('enter_jwt_key',        $jwt_key,        $env_file);
    $env_file = str_replace('enter_token_expire_time', $_POST['enter_token_expire_time'] ?? '86400', $env_file);
    $env_file = str_replace('enter_api_enabled',    $_POST['enter_api_enabled'] ?? 'false',   $env_file);
    $env_file = str_replace('pre_installation',     'production',    $env_file);

    // Tentar gravar o .env
    if (file_put_contents($env_path, $env_file) !== false) {
        echo json_encode([
            'success' => true,
            'message' => 'Instalação concluída! Use o email "' . $email . '" e a senha que você definiu para fazer login.'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao gravar o arquivo application/.env — verifique as permissões da pasta (deve ser gravável pelo servidor web).']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Nenhum dado recebido. Acesse esta página pelo formulário de instalação.']);
}

} catch (Throwable $t) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro inesperado: ' . $t->getMessage() . ' (linha ' . $t->getLine() . ')'
    ]);
}

exit();
