<?php

declare(strict_types=1);

namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Reporte extends BaseController
{
    public function dashboard(Request $request, Response $response, array $args): Response
    {
        return $this->llamar($response, fn () => $this->proxy($response, $this->data()->get('reportes/dashboard')));
    }

    public function ingresosMensuales(Request $request, Response $response, array $args): Response
    {
        $anio = filter_var($args['anio'] ?? null, FILTER_VALIDATE_INT);
        if ($anio === false || $anio < 2000 || $anio > 2100) {
            return $this->json($response, ['errors' => ['anio' => 'Debe ser un año válido (2000-2100).']], 422);
        }
        return $this->llamar($response, fn () => $this->proxy($response, $this->data()->get('reportes/ingresos/' . $anio)));
    }

    public function membresiasPorPlan(Request $request, Response $response, array $args): Response
    {
        return $this->porRango($request, $response, 'reportes/membresias-plan');
    }

    public function sesionesPorEntrenador(Request $request, Response $response, array $args): Response
    {
        return $this->porRango($request, $response, 'reportes/sesiones-entrenador');
    }

    public function sesionesPorEstado(Request $request, Response $response, array $args): Response
    {
        return $this->porRango($request, $response, 'reportes/sesiones-estado');
    }

    // Valida el rango de fechas (desde <= hasta, formato Y-m-d) antes de consultar
    private function porRango(Request $request, Response $response, string $path): Response
    {
        $params = $request->getQueryParams();
        $desde = (string) ($params['desde'] ?? '');
        $hasta = (string) ($params['hasta'] ?? '');
        $errors = [];
        if (!$this->esFecha($desde)) {
            $errors['desde'] = 'Debe tener el formato Y-m-d.';
        }
        if (!$this->esFecha($hasta)) {
            $errors['hasta'] = 'Debe tener el formato Y-m-d.';
        }
        if ($errors === [] && $desde > $hasta) {
            $errors['hasta'] = 'La fecha final debe ser mayor o igual a la inicial.';
        }
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        return $this->llamar($response, fn () =>
            $this->proxy($response, $this->data()->get($path, ['desde' => $desde, 'hasta' => $hasta])));
    }

    private function esFecha(string $value): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $parsed !== false && $parsed->format('Y-m-d') === $value;
    }
}
