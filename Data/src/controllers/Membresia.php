<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\MembresiaModel;
use App\Models\PlanModel;
use Illuminate\Database\QueryException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class Membresia
{
    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');
        $eloquent->connection()->statement('CALL sp_actualizar_membresias_vencidas()');

        $membresia = MembresiaModel::query()
            ->select([
                'membresias.*',
                'clientes.nombre_completo as cliente',
                'planes.nombre as plan',
            ])
            ->join('clientes', 'membresias.cliente_id', '=', 'clientes.id')
            ->join('planes', 'membresias.plan_id', '=', 'planes.id')
            ->find($args['id'] ?? null);

        if ($membresia === null) {
            return $this->json($response, ['error' => 'Membresía no encontrada.'], 404);
        }
        return $this->json($response, ['data' => $membresia->toArray()], 200);
    }

    public function readCliente(Request $request, Response $response, array $args): Response
    {
        $clienteId = $args['id'] ?? null;

        $eloquent = $this->container->get('eloquent');
        $eloquent->connection()->statement('CALL sp_actualizar_membresias_vencidas()');
        $membresias = $eloquent->connection()->select(
            'CALL sp_obtener_membresias_cliente(?)',
            [$clienteId]
        );
        return $this->json($response, ['data' => $membresias], 200);
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');
        $offset = filter_var($args['offset'] ?? 0, FILTER_VALIDATE_INT);
        $limit = filter_var($args['limit'] ?? 20, FILTER_VALIDATE_INT);
        if ($offset === false || $offset < 0 || $limit === false || $limit < 1 || $limit > 100) {
            return $this->json($response, [
                'error' => 'El offset debe ser mayor o igual a 0 y el límite debe estar entre 1 y 100.',
            ], 422);
        }
        $eloquent->connection()->statement('CALL sp_actualizar_membresias_vencidas()');

        $params = $request->getQueryParams();
        $cliente = trim((string) ($params['cliente'] ?? ''));
        $plan = trim((string) ($params['plan'] ?? ''));
        $estado = trim((string) ($params['estado'] ?? ''));
        $desde = trim((string) ($params['desde'] ?? ''));
        $hasta = trim((string) ($params['hasta'] ?? ''));

        $query = MembresiaModel::query()
            ->select([
                'membresias.id',
                'membresias.cliente_id',
                'clientes.nombre_completo as cliente',
                'membresias.plan_id',
                'planes.nombre as plan',
                'membresias.fecha_inicio',
                'membresias.fecha_fin',
                'membresias.monto',
                'membresias.estado',
            ])
            ->join('clientes', 'membresias.cliente_id', '=', 'clientes.id')
            ->join('planes', 'membresias.plan_id', '=', 'planes.id');

        if ($cliente !== '') {
            $query->where('clientes.nombre_completo', 'like', "%{$cliente}%");
        }
        if ($plan !== '') {
            $query->where('planes.nombre', 'like', "%{$plan}%");
        }
        if ($estado !== '') {
            $query->where('membresias.estado', $estado);
        }
        if ($desde !== '') {
            $query->where('membresias.fecha_inicio', '>=', $desde);
        }
        if ($hasta !== '') {
            $query->where('membresias.fecha_inicio', '<=', $hasta);
        }

        $total = (clone $query)->count('membresias.id');
        $membresias = $query
            ->orderBy('membresias.fecha_inicio', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $membresias,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total,
            ],
        ], 200);
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $clienteId = $data['cliente_id'] ?? null;
        $planId = $data['plan_id'] ?? null;
        $fechaInicio = trim((string) ($data['fecha_inicio'] ?? ''));

        try {
            $eloquent->connection()->statement(
                'CALL sp_registrar_membresia(?, ?, ?, @resultado)',
                [$clienteId, $planId, $fechaInicio]
            );
            $result = $eloquent->connection()->selectOne('SELECT @resultado AS resultado');
            $message = (string) ($result->resultado ?? '');
        } catch (QueryException $exception) {
            return $this->json($response, [
                'error' => 'No fue posible registrar la membresía. Verifique que el cliente y el plan existan.',
            ], 422);
        }

        if (str_starts_with($message, 'Error:')) {
            return $this->json($response, ['error' => $message], 409);
        }

        return $this->json($response, ['message' => $message], 201);
    }

    // Modificar plan o fecha de inicio: se recalculan la fecha de fin y el monto según el plan
    public function update(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $membresia = MembresiaModel::find($args['id'] ?? null);
        if ($membresia === null) {
            return $this->json($response, ['error' => 'Membresía no encontrada.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $planId = $data['plan_id'] ?? $membresia->plan_id;
        $fechaInicio = $data['fecha_inicio'] ?? $membresia->fecha_inicio;

        $plan = PlanModel::find($planId);
        if ($plan === null) {
            return $this->json($response, ['error' => 'El plan indicado no existe.'], 422);
        }

        $traslape = MembresiaModel::query()
            ->where('cliente_id', $membresia->cliente_id)
            ->where('estado', 'Activa')
            ->where('id', '<>', $membresia->id)
            ->where('fecha_fin', '>=', $fechaInicio)
            ->exists();
        if ($traslape) {
            return $this->json($response, ['error' => 'El cliente ya tiene una membresía activa en esas fechas.'], 409);
        }

        $membresia->plan_id = (int) $planId;
        $membresia->fecha_inicio = $fechaInicio;
        $membresia->fecha_fin = (new \DateTimeImmutable($fechaInicio))
            ->modify('+' . $plan->duracion_dias . ' days')
            ->format('Y-m-d');
        $membresia->monto = $plan->precio;
        $membresia->save();

        return $this->json($response, ['data' => $membresia->toArray()], 200);
    }

    public function cancel(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $membresia = MembresiaModel::find($args['id'] ?? null);
        if ($membresia === null) {
            return $this->json($response, ['error' => 'Membresía no encontrada.'], 404);
        }
        $membresia->estado = 'Cancelada';
        $membresia->save();

        return $this->json($response, ['data' => $membresia->toArray()], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $membresia = MembresiaModel::find($args['id'] ?? null);
        if ($membresia === null) {
            return $this->json($response, ['error' => 'Membresía no encontrada.'], 404);
        }
        $membresia->delete();

        return $this->json($response, ['message' => 'Membresía eliminada exitosamente.'], 200);
    }

    private function json(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write(json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
