<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}
/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	http://codeigniter.com/user_guide/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There area two reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router what URI segments to use if those provided
| in the URL cannot be matched to a valid route.
|
*/

require_once APPPATH . 'helpers' . DIRECTORY_SEPARATOR . 'vitrine_host_helper.php';

// Rotas permanentes do painel e da vitrine pública (funcionam independente do subdomínio)
$route['painel'] = 'mapos';
$route['loja'] = 'loja/index';
$route['loja/buscar'] = 'loja/index';
$route['loja/produtos'] = 'loja/produtos';
$route['loja/servicos'] = 'loja/servicos';
$route['loja/contato'] = 'loja/contato';
$route['loja/pedido_whatsapp'] = 'loja/pedido_whatsapp';
$route['loja/p/(:any)'] = 'loja/produto/$1';
$route['loja/produto/(:any)'] = 'loja/produto/$1';
$route['loja/s/(:any)'] = 'loja/servico/$1';
$route['loja/servico/(:any)'] = 'loja/servico/$1';
$route['loja/pagina/(:any)'] = 'loja/pagina/$1';
$route['loja/pg/(:any)'] = 'loja/pagina/$1';

if (vitrine_resolver_papel_host($_SERVER) === 'vitrine') {
    $route['default_controller'] = 'loja';
    $route['produtos'] = 'loja/produtos';
    $route['servicos'] = 'loja/servicos';
    $route['p/(:any)'] = 'loja/produto/$1';
    $route['s/(:any)'] = 'loja/servico/$1';
    $route['pagina/(:any)'] = 'loja/pagina/$1';
    $route['pg/(:any)'] = 'loja/pagina/$1';
    $route['contato'] = 'loja/contato';
} else {
    $route['default_controller'] = 'mapos';
}

$route['404_override'] = '';

// Rotas da API
if (filter_var($_ENV['API_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
    require APPPATH . 'config/routes_api.php';
}

/* End of file routes.php */
/* Location: ./application/config/routes.php */
