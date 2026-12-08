<?php
declare(strict_types=1);

// Use somente uma instalação local de desenvolvimento/homologação.
$panel = realpath((string) getenv('MVO_PANEL_PATH'));
if ($panel === false || !is_file($panel . '/vendor/autoload.php')) {
    throw new RuntimeException('Defina MVO_PANEL_PATH para a raiz de uma instalação local do MVO Panel.');
}
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
$_SERVER['REQUEST_METHOD'] = 'CLI';
$_SERVER['REQUEST_URI'] = '/tests';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['HTTP_HOST'] = 'localhost';
require_once $panel . '/vendor/autoload.php';
$GLOBALS['app'] = \App\Core\Application::bootstrap();
app(\App\Core\Session::class);
$router = app(\App\Core\Router::class);
require $panel . '/routes/web.php';
