<?php
namespace App\controllers;

use App\Middleware\RoleMiddleware;
use Slim\Routing\RouteCollectorProxy;

// Roles: 1 = Administrador, 2 = Entrenador, 3 = Cliente
$admin = new RoleMiddleware([RoleMiddleware::ADMIN]);
$todos = new RoleMiddleware([RoleMiddleware::ADMIN, RoleMiddleware::ENTRENADOR, RoleMiddleware::CLIENTE]);
$adminEntrenador = new RoleMiddleware([RoleMiddleware::ADMIN, RoleMiddleware::ENTRENADOR]);
$adminCliente = new RoleMiddleware([RoleMiddleware::ADMIN, RoleMiddleware::CLIENTE]);
$entrenadorCliente = new RoleMiddleware([RoleMiddleware::ENTRENADOR, RoleMiddleware::CLIENTE]);
$cliente = new RoleMiddleware([RoleMiddleware::CLIENTE]);

$app->group('/api', function(RouteCollectorProxy $api) use ($admin, $todos, $adminEntrenador, $adminCliente, $entrenadorCliente, $cliente) {
    // Rutas públicas (excluidas de la validación JWT en App.php)
    $api->group('/auth', function(RouteCollectorProxy $endpoint) {
        $endpoint->post('/login', Auth::class . ':login');
        $endpoint->delete('/loggout/{id}', Auth::class . ':loggout');
        $endpoint->patch('/refresh-session/{id}', Auth::class . ':refreshSession');
    });

    // Documentación interactiva OpenAPI / Swagger UI (pública, excluida de JWT en App.php)
    $api->group('/docs', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/]', Docs::class . ':ui');
        $endpoint->get('/openapi.yaml', Docs::class . ':spec');
    });

    // Usuarios: fuera de /api/auth para que exijan token
    $api->group('/usuarios', function(RouteCollectorProxy $endpoint) use ($admin, $todos) {
        $endpoint->get('/perfil', Usuario::class . ':perfil')->add($todos);
        $endpoint->patch('/password', Usuario::class . ':changePassword')->add($todos);
        $endpoint->patch('/reset-password/{id}', Usuario::class . ':resetPassword')->add($admin);
    });

    $api->get('/especialidades', Entrenador::class . ':especialidades')->add($admin);
    $api->group('/entrenadores', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Entrenador::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Entrenador::class . ':filter');
        $endpoint->post('', Entrenador::class . ':create');
        $endpoint->put('/{id}', Entrenador::class . ':update');
        $endpoint->delete('/{id}', Entrenador::class . ':delete');
    })->add($admin);

    $api->group('/clientes', function(RouteCollectorProxy $endpoint) use ($admin, $adminEntrenador) {
        $endpoint->get('[/{id}]', Cliente::class . ':read')->add($adminEntrenador);
        $endpoint->get('/filter/{offset}/{limit}', Cliente::class . ':filter')->add($adminEntrenador);
        $endpoint->post('', Cliente::class . ':create')->add($admin);
        $endpoint->put('/{id}', Cliente::class . ':update')->add($admin);
        $endpoint->delete('/{id}', Cliente::class . ':delete')->add($admin);
    });

    $api->group('/administradores', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Administrador::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Administrador::class . ':filter');
        $endpoint->post('', Administrador::class . ':create');
        $endpoint->put('/{id}', Administrador::class . ':update');
        $endpoint->delete('/{id}', Administrador::class . ':delete');
    })->add($admin);

    $api->group('/planes', function(RouteCollectorProxy $endpoint) use ($admin, $todos) {
        $endpoint->get('[/{id}]', Plan::class . ':read')->add($todos);
        $endpoint->get('/filter/{offset}/{limit}', Plan::class . ':filter')->add($admin);
        $endpoint->post('', Plan::class . ':create')->add($admin);
        $endpoint->put('/{id}', Plan::class . ':update')->add($admin);
        $endpoint->delete('/{id}', Plan::class . ':delete')->add($admin);
    });

    $api->group('/membresias', function(RouteCollectorProxy $endpoint) use ($admin, $cliente) {
        $endpoint->get('/filter/{offset}/{limit}', Membresia::class . ':filter')->add($admin);
        $endpoint->get('/mis-membresias', Membresia::class . ':misMembresias')->add($cliente);
        $endpoint->get('/cliente/{id}', Membresia::class . ':readCliente')->add($admin);
        $endpoint->get('/{id}', Membresia::class . ':read')->add($admin);
        $endpoint->post('', Membresia::class . ':create')->add($admin);
        $endpoint->put('/{id}', Membresia::class . ':update')->add($admin);
        $endpoint->patch('/cancel/{id}', Membresia::class . ':cancel')->add($admin);
        $endpoint->delete('/{id}', Membresia::class . ':delete')->add($admin);
    });

    $api->group('/sesiones', function(RouteCollectorProxy $endpoint) use ($admin, $todos, $adminEntrenador, $adminCliente, $entrenadorCliente) {
        $endpoint->get('/filter/{offset}/{limit}', Sesion::class . ':filter')->add($admin);
        $endpoint->get('/mis-sesiones', Sesion::class . ':misSesiones')->add($entrenadorCliente);
        $endpoint->get('/cliente/{id}', Sesion::class . ':readCliente')->add($adminCliente);
        $endpoint->get('/entrenador/{id}', Sesion::class . ':readEntrenador')->add($adminEntrenador);
        $endpoint->get('/{id}', Sesion::class . ':read')->add($todos);
        $endpoint->post('', Sesion::class . ':create')->add($admin);
        $endpoint->put('/{id}', Sesion::class . ':update')->add($admin);
        $endpoint->patch('/cancel/{id}', Sesion::class . ':cancel')->add($adminCliente);
        $endpoint->patch('/estado/{id}', Sesion::class . ':updateEstado')->add($adminEntrenador);
        $endpoint->delete('/{id}', Sesion::class . ':delete')->add($admin);
    });

    $api->group('/reportes', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('/dashboard', Reporte::class . ':dashboard');
        $endpoint->get('/ingresos/{anio}', Reporte::class . ':ingresosMensuales');
        $endpoint->get('/membresias-plan', Reporte::class . ':membresiasPorPlan');
        $endpoint->get('/sesiones-entrenador', Reporte::class . ':sesionesPorEntrenador');
        $endpoint->get('/sesiones-estado', Reporte::class . ':sesionesPorEstado');
    })->add($admin);
});
