<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (!is_installed()) {
    header('Location: install/');
    exit;
}

$route = trim((string) ($_GET['route'] ?? ''), '/');
if ($route === '') {
    $route = 'home';
}

$router = new Router();
$router->dispatch($route);
