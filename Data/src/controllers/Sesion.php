<?php

declare(strict_types=1);

namespace App\controllers;

use Illuminate\Database\QueryException;
use App\Models\SesionModel;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class Sesion
{
    public function __construct(private ContainerInterface $container)   {  }

    public function create(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $clientId = $data['cliente_id'] ?? null;
        $trainerId = $data['entrenador_id'] ?? null;
        $dateTime = trim((string) ($data['fecha_hora'] ?? ''));
        $goal = isset($data['objetivo']) ? trim((string) $data['objetivo']) : null;
        if ($goal !== null && $goal === '') {
            $goal = null;
        }

        try {
            $eloquent->connection()->statement(
                'CALL sp_crear_sesion(?, ?, ?, ?, @resultado)',
                [$clientId, $trainerId, $dateTime, $goal]
            );
            $result = $eloquent->connection()->selectOne('SELECT @resultado AS resultado');
            $message = (string) ($result->resultado ?? '');
        } catch (QueryException $exception) {
            if ($this->esDuplicado($exception)) {
                return $this->json($response, ['error' => 'Ya existe una sesión programada en ese horario.'], 409);
            }
            return $this->json($response, [
                'error' => 'No fue posible reservar la sesión. Verifique que el cliente y el entrenador existan.',
            ], 422);
        }

        if (str_starts_with($message, 'Error:')) {
            return $this->json($response, ['error' => $message], 409);
        }

        return $this->json($response, ['message' => $message], 201);
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $sesion = SesionModel::query()
            ->select([
                'sesiones.*',
                'clientes.nombre_completo as cliente',
                'entrenadores.nombre_completo as entrenador',
            ])
            ->join('clientes', 'sesiones.cliente_id', '=', 'clientes.id')
            ->join('entrenadores', 'sesiones.entrenador_id', '=', 'entrenadores.id')
            ->find($args['id'] ?? null);

        if ($sesion === null) {
            return $this->json($response, ['error' => 'Sesión no encontrada.'], 404);
        }
        return $this->json($response, ['data' => $sesion->toArray()], 200);
    }

    public function readCliente(Request $request, Response $response, array $args): Response
    {
        $clientId = $args['id'] ?? $request->getQueryParams()['cliente_id'] ?? null;

        $eloquent = $this->container->get('eloquent');
        $sesiones = $eloquent->connection()->select(
            'CALL sp_obtener_sesiones_cliente(?)',
            [$clientId]
        );
        return $this->json($response, ['data' => $sesiones], 200);
    }

    public function readEntrenador(Request $request, Response $response, array $args): Response
    {
        $trainerId = $args['id'] ?? $request->getQueryParams()['entrenador_id'] ?? null;

        $eloquent = $this->container->get('eloquent');
        $sesiones = $eloquent->connection()->select(
            'CALL sp_obtener_sesiones_entrenador(?)',
            [$trainerId]
        );
        return $this->json($response, ['data' => $sesiones], 200);
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $offset = filter_var($args['offset'] ?? 0, FILTER_VALIDATE_INT);
        $limit = filter_var($args['limit'] ?? 20, FILTER_VALIDATE_INT);
        if ($offset === false || $offset < 0 || $limit === false || $limit < 1 || $limit > 100) {
            return $this->json($response, [
                'error' => 'El offset debe ser mayor o igual a 0 y el límite debe estar entre 1 y 100.',
            ], 422);
        }

        $params = $request->getQueryParams();
        $estado = trim((string) ($params['estado'] ?? ''));
        $cliente = trim((string) ($params['cliente'] ?? ''));
        $entrenador = trim((string) ($params['entrenador'] ?? ''));
        $desde = trim((string) ($params['desde'] ?? ''));
        $hasta = trim((string) ($params['hasta'] ?? ''));

        $query = SesionModel::query()
            ->select([
                'sesiones.id',
                'sesiones.cliente_id',
                'clientes.nombre_completo as cliente',
                'sesiones.entrenador_id',
                'entrenadores.nombre_completo as entrenador',
                'sesiones.fecha_hora',
                'sesiones.estado',
                'sesiones.objetivo',
            ])
            ->join('clientes', 'sesiones.cliente_id', '=', 'clientes.id')
            ->join('entrenadores', 'sesiones.entrenador_id', '=', 'entrenadores.id');

        if ($estado !== '') {
            $query->where('sesiones.estado', $estado);
        }
        if ($cliente !== '') {
            $query->where('clientes.nombre_completo', 'like', "%{$cliente}%");
        }
        if ($entrenador !== '') {
            $query->where('entrenadores.nombre_completo', 'like', "%{$entrenador}%");
        }
        if ($desde !== '') {
            $query->whereDate('sesiones.fecha_hora', '>=', $desde);
        }
        if ($hasta !== '') {
            $query->whereDate('sesiones.fecha_hora', '<=', $hasta);
        }

        $total = (clone $query)->count('sesiones.id');
        $sesiones = $query
            ->orderBy('sesiones.fecha_hora', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $sesiones,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total,
            ],
        ], 200);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $sesion = SesionModel::find($args['id'] ?? null);
        if ($sesion === null) {
            return $this->json($response, ['error' => 'Sesión no encontrada.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $changes = array_intersect_key($data, array_flip(['cliente_id', 'entrenador_id', 'fecha_hora', 'objetivo']));

        $updatedTrainerId = $changes['entrenador_id'] ?? $sesion->entrenador_id;
        $updatedClientId = $changes['cliente_id'] ?? $sesion->cliente_id;
        $updatedDateTime = $changes['fecha_hora'] ?? $sesion->fecha_hora;
        if ($sesion->estado === 'Programada') {
            $ocupadoEntrenador = SesionModel::query()
                ->where('entrenador_id', $updatedTrainerId)
                ->where('fecha_hora', $updatedDateTime)
                ->where('estado', 'Programada')
                ->where('id', '<>', $sesion->id)
                ->exists();
            if ($ocupadoEntrenador) {
                return $this->json($response, ['error' => 'El entrenador ya tiene una sesión programada en ese horario.'], 409);
            }
            $ocupadoCliente = SesionModel::query()
                ->where('cliente_id', $updatedClientId)
                ->where('fecha_hora', $updatedDateTime)
                ->where('estado', 'Programada')
                ->where('id', '<>', $sesion->id)
                ->exists();
            if ($ocupadoCliente) {
                return $this->json($response, ['error' => 'El cliente ya tiene una sesión programada en ese horario.'], 409);
            }
        }

        try {
            $sesion->fill($changes);
            $sesion->save();
        } catch (QueryException $exception) {
            if ($this->esDuplicado($exception)) {
                return $this->json($response, ['error' => 'Ya existe una sesión programada en ese horario.'], 409);
            }
            return $this->json($response, [
                'error' => 'No fue posible actualizar la sesión. Verifique que el cliente y el entrenador existan.',
            ], 422);
        }

        return $this->json($response, ['data' => $sesion->toArray()], 200);
    }

    public function cancel(Request $request, Response $response, array $args): Response
    {
        return $this->cambiarEstado($response, $args['id'] ?? null, 'Cancelada');
    }

    public function updateEstado(Request $request, Response $response, array $args): Response
    {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $estado = (string) ($data['estado'] ?? '');
        if (!in_array($estado, ['Programada', 'Completada', 'Cancelada'], true)) {
            return $this->json($response, ['error' => 'Estado inválido.'], 422);
        }
        return $this->cambiarEstado($response, $args['id'] ?? null, $estado);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $sesion = SesionModel::find($args['id'] ?? null);
        if ($sesion === null) {
            return $this->json($response, ['error' => 'Sesión no encontrada.'], 404);
        }
        $sesion->delete();
        return $this->json($response, ['message' => 'Sesión eliminada exitosamente.'], 200);
    }

    private function cambiarEstado(Response $response, mixed $id, string $estado): Response
    {
        $this->container->get('eloquent');
        $sesion = SesionModel::find($id);
        if ($sesion === null) {
            return $this->json($response, ['error' => 'Sesión no encontrada.'], 404);
        }
        try {
            $sesion->estado = $estado;
            $sesion->save();
        } catch (QueryException $exception) {
            if ($this->esDuplicado($exception)) {
                return $this->json($response, ['error' => 'Ya existe una sesión programada en ese horario.'], 409);
            }
            throw $exception;
        }
        return $this->json($response, ['data' => $sesion->toArray()], 200);
    }

    // 1062 = violación de índice único (uq_sesion_entrenador_horario / uq_sesion_cliente_horario)
    private function esDuplicado(QueryException $exception): bool
    {
        return (int) ($exception->errorInfo[1] ?? 0) === 1062;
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
