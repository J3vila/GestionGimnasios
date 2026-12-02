<?php

use Slim\Factory\AppFactory;
use DI\Container;

require __DIR__ . '/../../vendor/autoload.php';


$dotenv = Dotenv\Dotenv::createImmutable('/var/www/html');
$dotenv->load();

date_default_timezone_set($_ENV['APP_TZ'] ?? 'America/Costa_Rica');

$container = new Container();

AppFactory::setContainer($container);

$app = AppFactory::create();
$app->addBodyParsingMiddleware();

require_once "routes.php";
require_once "config.php";
require_once "conexion.php";
require_once "eloquent.php";

// Manejo centralizado de errores en JSON (igual que en la capa de Negocio)
$displayErrors = filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN);
$errorMiddleware = $app->addErrorMiddleware($displayErrors, true, true);
$defaultErrorHandler = $errorMiddleware->getDefaultErrorHandler();
if ($defaultErrorHandler instanceof \Slim\Handlers\ErrorHandler) {
    $defaultErrorHandler->forceContentType('application/json');
}

$app->run();