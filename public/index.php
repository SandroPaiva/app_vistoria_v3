<?php
ini_set('session.use_strict_mode', '1');
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
define('BASE_URL', $scriptDir === '/' || $scriptDir === '\\' ? '' : $scriptDir);

// Autoloader simples
spl_autoload_register(function ($class) {
    $class = str_replace('\\', DIRECTORY_SEPARATOR, $class);
    $file = BASE_PATH . DIRECTORY_SEPARATOR . $class . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

// Load Router
require_php_files(APP_PATH . '/Core');

// Carregar variáveis de ambiente (.env)
\app\Core\Env::load(BASE_PATH . '/.env');

// Definir fuso horário da aplicação (evita virada de dia antecipada em UTC)
$appTimezone = getenv('APP_TIMEZONE') ?: ($_ENV['APP_TIMEZONE'] ?? 'America/Sao_Paulo');
date_default_timezone_set($appTimezone);

// Helper para requerir arquivos
function require_php_files($dir) {
    if (!is_dir($dir)) return;
    $files = scandir($dir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..') {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                require_php_files($path);
            } elseif (pathinfo($path, PATHINFO_EXTENSION) === 'php') {
                require_once $path;
            }
        }
    }
}

use app\Core\Router;

$router = new Router();

// Routes
$router->get('/', 'DashboardController@index');
$router->get('/login', 'AuthController@login');
$router->post('/login', 'AuthController@authenticate');
$router->get('/logout', 'AuthController@logout');

// Perfil e Troca de Senha
$router->get('/perfil', 'PerfilController@index');
$router->post('/perfil/nome', 'PerfilController@updateNome');
$router->get('/perfil/senha', 'PerfilController@senha');
$router->post('/perfil/senha', 'PerfilController@updateSenha');

// Dashboard Routes
$router->get('/dashboard', 'DashboardController@index');

// Vistoria Routes
$router->get('/vistorias', 'VistoriaController@index');
$router->get('/vistorias/nova', 'VistoriaController@create');
$router->post('/vistorias/store', 'VistoriaController@store');
$router->get('/vistorias/iniciar/{id}', 'VistoriaController@startScheduled');
$router->get('/vistorias/executar/{id}', 'VistoriaController@execute');
$router->post('/vistorias/salvar_etapa', 'VistoriaController@saveStep');
$router->get('/vistorias/pdf/{id}', 'VistoriaController@pdf');
$router->get('/vistorias/cancelar/{id}', 'VistoriaController@cancel');

// Usuarios
$router->get('/usuarios', 'UsuarioController@index');
$router->get('/usuarios/novo', 'UsuarioController@create');
$router->post('/usuarios/store', 'UsuarioController@store');
$router->get('/usuarios/editar/{id}', 'UsuarioController@edit');
$router->post('/usuarios/update', 'UsuarioController@update');
$router->get('/usuarios/desativar/{id}', 'UsuarioController@deactivate');
$router->get('/usuarios/ativar/{id}', 'UsuarioController@activate');

// Veiculos
$router->get('/veiculos', 'VeiculoController@index');
$router->get('/veiculos/novo', 'VeiculoController@create');
$router->post('/veiculos/store', 'VeiculoController@store');
$router->get('/veiculos/editar/{id}', 'VeiculoController@edit');
$router->post('/veiculos/update', 'VeiculoController@update');
$router->get('/veiculos/desativar/{id}', 'VeiculoController@deactivate');
$router->get('/veiculos/ativar/{id}', 'VeiculoController@activate');
$router->get('/veiculos/visualizar/{id}', 'VeiculoController@show');
$router->get('/veiculos/novo-servico/{id}', 'VeiculoController@novoServicoForm');
$router->post('/veiculos/novo-servico', 'VeiculoController@storeNovoServico');

// Itens de Reparo
$router->get('/itens', 'ItemController@index');
$router->get('/itens/novo', 'ItemController@create');
$router->post('/itens/store', 'ItemController@store');
$router->get('/itens/editar/{id}', 'ItemController@edit');
$router->post('/itens/update', 'ItemController@update');
$router->get('/itens/desativar/{id}', 'ItemController@deactivate');
$router->get('/itens/ativar/{id}', 'ItemController@activate');

// Faixas de Horas e Disponibilidade de Agendamento
$router->get('/faixas-horas', 'FaixaHoraController@index');
$router->get('/faixas-horas/novo', 'FaixaHoraController@create');
$router->post('/faixas-horas/store', 'FaixaHoraController@store');
$router->get('/faixas-horas/editar/{id}', 'FaixaHoraController@edit');
$router->post('/faixas-horas/update', 'FaixaHoraController@update');
$router->get('/faixas-horas/desativar/{id}', 'FaixaHoraController@deactivate');
$router->get('/faixas-horas/ativar/{id}', 'FaixaHoraController@activate');
$router->get('/api/tecnicos-disponiveis', 'FaixaHoraController@tecnicosDisponiveis');

// Perfis de Acesso (RBAC Personalizável)
$router->get('/perfis', 'PerfilAcessoController@index');
$router->get('/perfis/novo', 'PerfilAcessoController@create');
$router->post('/perfis/store', 'PerfilAcessoController@store');
$router->get('/perfis/editar/{id}', 'PerfilAcessoController@edit');
$router->post('/perfis/update', 'PerfilAcessoController@update');
$router->get('/perfis/desativar/{id}', 'PerfilAcessoController@deactivate');
$router->get('/perfis/ativar/{id}', 'PerfilAcessoController@activate');

// Configurações da Empresa (White-label)
$router->get('/empresa', 'EmpresaController@index');
$router->post('/empresa/salvar', 'EmpresaController@update');

// Web App Manifest (PWA Mobile)
$router->get('/manifest.json', 'EmpresaController@manifest');

// Dispatch
$url = isset($_GET['url']) ? $_GET['url'] : (isset($_SERVER['PATH_INFO']) ? $_SERVER['PATH_INFO'] : '/');
$router->dispatch($url);
