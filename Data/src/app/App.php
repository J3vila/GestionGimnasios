<?php

use Slim\Factory\AppFactory;
use DI\Container;

require __DIR__ . '/../../vendor/autoload.php';


$dotenv = Dotenv\Dotenv::createImmutable('/var/www/html');
$dotenv->load();

date_default_timezone_set($_ENV['APP_TZ'] ?? 'America/Costa_Rica');

// APP_DEBUG=true solo en desarrollo: en producción no se muestran trazas ni errores internos al cliente
$appDebug = filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN);
ini_set('display_errors', $appDebug ? '1' : '0');

$container = new Container();

AppFactory::setContainer($container);

$app = AppFactory::create();
$app->addBodyParsingMiddleware();

require_once "routes.php";
require_once "config.php";
require_once "conexion.php";
require_once "eloquent.php";

// Manejo centralizado de errores (igual que en la capa de Negocio)
$app->addErrorMiddleware($appDebug, true, true);

$app->run();