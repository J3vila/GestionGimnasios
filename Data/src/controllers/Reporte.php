<?php

declare(strict_types=1);

namespace App\controllers;

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Reporte
{
    public function __construct(private ContainerInterface $container) {}

    public function dashboard(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');
        $metricas = $eloquent->connection()->select('CALL sp_dashboard_metricas()');
        return $this->json($response, ['data' => $metricas[0] ?? new \stdClass()], 200);
    }

    public function ingresosMensuales(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');
        $filas = $eloquent->connection()->select(
            'CALL sp_reporte_ingresos_mensuales(?)',
            [(int) ($args['anio'] ?? date('Y'))]
        );
        return $this->json($response, ['data' => $filas], 200);
    }

    public function membresiasPorPlan(Request $request, Response $response, array $args): Response
    {
        [$desde, $hasta] = $this->rango($request);
        $eloquent = $this->container->get('eloquent');
        $filas = $eloquent->connection()->select(
            'CALL sp_reporte_membresias_por_plan(?, ?)',
            [$desde, $hasta]
        );
        return $this->json($response, ['data' => $filas], 200);
    }

    public function sesionesPorEntrenador(Request $request, Response $response, array $args): Response
    {
        [$desde, $hasta] = $this->rango($request);
        $eloquent = $this->container->get('eloquent');
        $filas = $eloquent->connection()->select(
            'CALL sp_reporte_sesiones_por_entrenador(?, ?)',
            [$desde, $hasta]
        );
        return $this->json($response, ['data' => $filas], 200);
    }

    public function sesionesPorEstado(Request $request, Response $response, array $args): Response
    {
        [$desde, $hasta] = $this->rango($request);
        $eloquent = $this->container->get('eloquent');
        $filas = $eloquent->connection()->select(
            'CALL sp_reporte_sesiones_por_estado(?, ?)',
            [$desde, $hasta]
        );
        return $this->json($response, ['data' => $filas], 200);
    }

    private function rango(Request $request): array
    {
        $params = $request->getQueryParams();
        return [
            (string) ($params['desde'] ?? date('Y-01-01')),
            (string) ($params['hasta'] ?? date('Y-12-31')),
        ];
    }

    private function json(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus($status);
    }
}
