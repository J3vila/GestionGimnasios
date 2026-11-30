<?php
namespace App\controllers;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

use Slim\Routing\RouteCollectorProxy;

$app->get('/', function (Request $request, Response $response, array $args) {

    $response->getBody()->write("Hola Slim - Capa de Datos Gimnasio");
    return $response;
});

$app->group('/api', function(RouteCollectorProxy $api) {
    $api->group('/auth', function(RouteCollectorProxy $endpoint) {
        $endpoint->post('/credentials', Auth::class . ':credentials');
        $endpoint->put('/tkref/{id}', Auth::class . ':updateTokenRef');
        $endpoint->post('/verify_token/{id}', Auth::class . ':verifyToken');
    });
    $api->group('/usuarios', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('/perfil/{id}', Usuario::class . ':perfil');
        $endpoint->patch('/password/{id}', Usuario::class . ':changePassword');
        $endpoint->patch('/reset-password/{id}', Usuario::class . ':resetPassword');
    });
    $api->get('/especialidades', Entrenador::class . ':especialidades');
    $api->group('/entrenadores', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Entrenador::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Entrenador::class . ':filter');
        $endpoint->post('', Entrenador::class . ':create');
        $endpoint->put('/{id}', Entrenador::class . ':update');
        $endpoint->delete('/{id}', Entrenador::class . ':delete');
    });
    $api->group('/clientes', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Cliente::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Cliente::class . ':filter');
        $endpoint->post('', Cliente::class . ':create');
        $endpoint->put('/{id}', Cliente::class . ':update');
        $endpoint->delete('/{id}', Cliente::class . ':delete');
    });
    $api->group('/administradores', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Administrador::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Administrador::class . ':filter');
        $endpoint->post('', Administrador::class . ':create');
        $endpoint->put('/{id}', Administrador::class . ':update');
        $endpoint->delete('/{id}', Administrador::class . ':delete');
    });
    $api->group('/planes', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Plan::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Plan::class . ':filter');
        $endpoint->post('', Plan::class . ':create');
        $endpoint->put('/{id}', Plan::class . ':update');
        $endpoint->delete('/{id}', Plan::class . ':delete');
    });
    $api->group('/membresias', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('/filter/{offset}/{limit}', Membresia::class . ':filter');
        $endpoint->get('/cliente/{id}', Membresia::class . ':readCliente');
        $endpoint->get('/{id}', Membresia::class . ':read');
        $endpoint->post('', Membresia::class . ':create');
        $endpoint->put('/{id}', Membresia::class . ':update');
        $endpoint->patch('/cancel/{id}', Membresia::class . ':cancel');
        $endpoint->delete('/{id}', Membresia::class . ':delete');
    });
    $api->group('/sesiones', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('/filter/{offset}/{limit}', Sesion::class . ':filter');
        $endpoint->get('/cliente/{id}', Sesion::class . ':readCliente');
        $endpoint->get('/entrenador/{id}', Sesion::class . ':readEntrenador');
        $endpoint->get('/{id}', Sesion::class . ':read');
        $endpoint->post('', Sesion::class . ':create');
        $endpoint->put('/{id}', Sesion::class . ':update'); //modificar sesión: fecha/hora, entrenador, cliente, objetivo
        $endpoint->patch('/cancel/{id}', Sesion::class . ':cancel'); //cancelar sesión
        $endpoint->patch('/estado/{id}', Sesion::class . ':updateEstado'); //actualizar estado de la sesión
        $endpoint->delete('/{id}', Sesion::class . ':delete');
    });
    $api->group('/reportes', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('/dashboard', Reporte::class . ':dashboard');
        $endpoint->get('/ingresos/{anio}', Reporte::class . ':ingresosMensuales');
        $endpoint->get('/membresias-plan', Reporte::class . ':membresiasPorPlan');
        $endpoint->get('/sesiones-entrenador', Reporte::class . ':sesionesPorEntrenador');
        $endpoint->get('/sesiones-estado', Reporte::class . ':sesionesPorEstado');
    });
});
