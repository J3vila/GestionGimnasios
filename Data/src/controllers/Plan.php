<?php
namespace App\controllers;
use App\Models\PlanModel;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class Plan {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        if (isset($args['id'])) {
            $plan = PlanModel::find($args['id']);
            if ($plan === null) {
                return $this->json($response, ['error' => 'Plan no encontrado.'], 404);
            }
            return $this->json($response, ['data' => $plan->toArray()], 200);
        }

        $planes = PlanModel::query()
            ->orderBy('duracion_dias')
            ->get()
            ->toArray();
        return $this->json($response, ['data' => $planes], 200);
    }

    public function filter(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        $offset = filter_var($args['offset'] ?? 0, FILTER_VALIDATE_INT);
        $limit = filter_var($args['limit'] ?? 20, FILTER_VALIDATE_INT);
        if ($offset === false || $offset < 0 || $limit === false || $limit < 1 || $limit > 100) {
            return $this->json($response, [
                'error' => 'El offset debe ser mayor o igual a 0 y el límite debe estar entre 1 y 100.',
            ], 422);
        }

        $params = $request->getQueryParams();
        $name = trim((string) ($params['nombre'] ?? ''));

        $query = PlanModel::query();
        if ($name !== '') {
            $query->where('planes.nombre', 'like', "%{$name}%");
        }

        $total = (clone $query)->count('planes.id');
        $planes = $query
            ->orderBy('planes.duracion_dias')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $planes,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total,
            ],
        ], 200);
    }

    public function create(Request $request, Response $response, array $args): Response {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $errors = [];
        $name = trim((string) ($data['nombre'] ?? ''));
        $days = filter_var($data['duracion_dias'] ?? null, FILTER_VALIDATE_INT);
        $price = filter_var($data['precio'] ?? null, FILTER_VALIDATE_FLOAT);
        $description = isset($data['descripcion']) ? trim((string) $data['descripcion']) : null;

        if ($name === '' || mb_strlen($name) > 100) {
            $errors['nombre'] = 'Es obligatorio y debe tener máximo 100 caracteres.';
        }
        if ($days === false || $days === null || $days < 1) {
            $errors['duracion_dias'] = 'Debe ser un entero positivo.';
        }
        if ($price === false || $price === null || $price <= 0) {
            $errors['precio'] = 'Debe ser un número mayor a 0.';
        }
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $this->container->get('eloquent');
            $plan = PlanModel::create([
                'nombre' => $name,
                'duracion_dias' => $days,
                'precio' => $price,
                'descripcion' => $description !== '' ? $description : null,
                'activo' => (bool) ($data['activo'] ?? true),
            ]);
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, ['error' => 'Ya existe un plan con ese nombre.'], 409);
            }
            throw $exception;
        }
        return $this->json($response, ['data' => $plan->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        $plan = PlanModel::find($args['id'] ?? null);
        if ($plan === null) {
            return $this->json($response, ['error' => 'Plan no encontrado.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        if (isset($data['nombre'])) {
            $name = trim((string) $data['nombre']);
            if ($name === '' || mb_strlen($name) > 100) {
                return $this->json($response, ['error' => 'Nombre inválido.'], 422);
            }
            $plan->nombre = $name;
        }
        if (isset($data['duracion_dias'])) {
            $days = filter_var($data['duracion_dias'], FILTER_VALIDATE_INT);
            if ($days === false || $days < 1) {
                return $this->json($response, ['error' => 'Duración inválida.'], 422);
            }
            $plan->duracion_dias = $days;
        }
        if (isset($data['precio'])) {
            $price = filter_var($data['precio'], FILTER_VALIDATE_FLOAT);
            if ($price === false || $price <= 0) {
                return $this->json($response, ['error' => 'Precio inválido.'], 422);
            }
            $plan->precio = $price;
        }
        if (array_key_exists('descripcion', $data)) {
            $description = trim((string) $data['descripcion']);
            $plan->descripcion = $description !== '' ? $description : null;
        }
        if (isset($data['activo'])) {
            $plan->activo = (bool) $data['activo'];
        }

        try {
            $plan->save();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, ['error' => 'Ya existe un plan con ese nombre.'], 409);
            }
            throw $exception;
        }
        return $this->json($response, ['data' => $plan->toArray()], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $plan = PlanModel::find($args['id'] ?? null);
        if ($plan === null) {
            return $this->json($response, ['error' => 'Plan no encontrado.'], 404);
        }

        // Verificar si el plan tiene membresías registradas
        $membresiasCount = $eloquent->table('membresias')
            ->where('plan_id', $plan->id)
            ->count();
        if ($membresiasCount > 0) {
            return $this->json($response, ['error' => 'No se puede eliminar el plan porque tiene membresías registradas. Puede desactivarlo.'], 409);
        }

        $plan->delete();
        return $this->json($response, ['message' => 'Plan eliminado exitosamente.'], 200);
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
