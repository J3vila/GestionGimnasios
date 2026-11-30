<?php
namespace App\controllers;
use App\Models\ClienteModel;
use App\Models\User;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class Cliente {

    public function __construct(private ContainerInterface $container) {

    }

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        if (isset($args['id'])) {
            $cliente = ClienteModel::query()
                ->select(['id', 'usuario_id', 'cedula', 'nombre_completo', 'fecha_nacimiento', 'telefono'])
                ->find($args['id']);
            if ($cliente === null) {
                return $this->json($response, ['error' => 'Cliente no encontrado.'], 404);
            }

            return $this->json($response, ['data' => $cliente->toArray()], 200);
        }

        $clientes = ClienteModel::query()
            ->select(['id', 'cedula', 'nombre_completo', 'fecha_nacimiento', 'telefono'])
            ->orderBy('nombre_completo')
            ->get()
            ->toArray();
        return $this->json($response, ['data' => $clientes], 200);
    }

    public function filter(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        //?? coalescing operator to provide default values if offset or limit are not provided
        $offset = filter_var($args['offset'] ?? 0, FILTER_VALIDATE_INT);
        $limit = filter_var($args['limit'] ?? 20, FILTER_VALIDATE_INT);
        if ($offset === false || $offset < 0 || $limit === false || $limit < 1 || $limit > 100) {
            return $this->json($response, [
                'error' => 'El offset debe ser mayor o igual a 0 y el límite debe estar entre 1 y 100.',
            ], 422);
        }

        $params = $request->getQueryParams();
        //Operador de coalescencia nula (??) para proporcionar valores predeterminados si los parámetros no están presentes
        $cedula = trim((string) ($params['cedula'] ?? ''));
        $name = trim((string) ($params['nombre'] ?? $params['nombre_completo'] ?? ''));

        $query = ClienteModel::query()
            ->select([
                'clientes.id',
                'clientes.usuario_id',
                'clientes.cedula',
                'clientes.nombre_completo',
                'clientes.fecha_nacimiento',
                'clientes.telefono',
            ]);
        if ($name !== '') {
            $query->where('clientes.nombre_completo', 'like', "%{$name}%");
        }
        if ($cedula !== '') {
            $query->where('clientes.cedula', 'like', "%{$cedula}%");
        }

        $total = (clone $query)->count('clientes.id');
        $clientes = $query
            ->orderBy('clientes.nombre_completo')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $clientes,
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
        $cedula  = trim((string) ($data['cedula'] ?? ''));
        $fullName = trim((string) ($data['nombre_completo'] ?? ''));
        $birth_date = trim((string) ($data['fecha_nacimiento'] ?? ''));
        $phone = isset($data['telefono']) ? trim((string) $data['telefono']) : null;

        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');


        if ($cedula === '' || mb_strlen($cedula) > 20) {
            $errors['cedula'] = 'Es obligatoria y debe tener máximo 20 caracteres.';
        }
        if ($fullName === '' || mb_strlen($fullName) > 150) {
            $errors['nombre_completo'] = 'Es obligatorio y debe tener máximo 150 caracteres.';
        }
        if ($birth_date === '' || !strtotime($birth_date)) {
            $errors['fecha_nacimiento'] = 'Es obligatoria y debe ser una fecha válida.';
        }

        if ($username === '' || mb_strlen($username) > 50) {
            $errors['username'] = 'Es obligatorio y debe tener máximo 50 caracteres.';
        }
        if (mb_strlen($password) < 8) {
            $errors['password'] = 'Debe tener al menos 8 caracteres.';
        }
        if ($phone !== null && $phone === '') {
            $phone = null;
        } elseif ($phone !== null && mb_strlen($phone) > 20) {
            $errors['telefono'] = 'Debe tener máximo 20 caracteres.';
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        try {
            $eloquent = $this->container->get('eloquent');
            $cliente = $eloquent->connection()->transaction(
                static function () use ($cedula, $fullName, $birth_date, $phone, $username, $password): ClienteModel {
                    $roleId = User::query()
                        ->from('roles')
                        ->where('nombre', 'Cliente')
                        ->value('id');

                    if ($roleId === null) {
                        throw new \RuntimeException('El rol Cliente no está configurado.');
                    }
                    $user = User::create([
                        'username' => $username,
                        'password' => password_hash($password, PASSWORD_DEFAULT),
                        'rol_id' => $roleId,
                        'activo' => true,
                    ]);
                    return ClienteModel::create([
                        'usuario_id' => $user->id,
                        'cedula' => $cedula,
                        'nombre_completo' => $fullName,
                        'fecha_nacimiento' => $birth_date,
                        'telefono' => $phone,
                    ]);
                }
            );
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $message = (string) ($exception->errorInfo[2] ?? '');

                if (str_contains($message, 'username')) {
                    return $this->json($response, ['error' => 'El nombre de usuario ya está registrado.'], 409);
                }
                return $this->json($response, ['error' => 'La cédula ya está registrada.'], 409);
            }
            throw $exception;
        }
        return $this->json($response, ['data' => $cliente->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        $cliente = ClienteModel::find($args['id'] ?? null);

        if ($cliente === null) {
            return $this->json($response, ['error' => 'Cliente no encontrado.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        if (isset($data['nombre_completo'])) {
            $fullName = trim((string) $data['nombre_completo']);
            if ($fullName === '' || mb_strlen($fullName) > 150) {
                return $this->json($response, ['error' => 'Nombre completo inválido.'], 422);
            }
            $cliente->nombre_completo = $fullName;
        }
        if (isset($data['cedula'])) {
            $cedula = trim((string) $data['cedula']);
            if ($cedula === '' || mb_strlen($cedula) > 20) {
                return $this->json($response, ['error' => 'Cédula inválida.'], 422);
            }
            $cliente->cedula = $cedula;
        }
        if (array_key_exists('telefono', $data)) {
            $phone = trim((string) $data['telefono']);
            if ($phone !== '' && mb_strlen($phone) > 20) {
                return $this->json($response, ['error' => 'Teléfono inválido.'], 422);
            }
            $cliente->telefono = $phone !== '' ? $phone : null;
        }
        if (isset($data['fecha_nacimiento'])) {
            $birth_date = trim((string) $data['fecha_nacimiento']);
            if ($birth_date === '' || !\DateTime::createFromFormat('Y-m-d', $birth_date)) {
                return $this->json($response, ['error' => 'Fecha de nacimiento inválida.'], 422);
            }
            $cliente->fecha_nacimiento = $birth_date;
        }

        try {
            $cliente->save();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, ['error' => 'La cédula ya está registrada.'], 409);
            }
            throw $exception;
        }

        return $this->json($response, ['data' => $cliente->toArray()], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response {

        $eloquent = $this->container->get('eloquent');
        $cliente = ClienteModel::find($args['id'] ?? null);

        if ($cliente === null) {
            return $this->json($response, ['error' => 'Cliente no encontrado.'], 404);
        }

        // Verificar si el cliente tiene sesiones o membresías registradas (historial)
        $sesionesCount = $eloquent->table('sesiones')
            ->where('cliente_id', $cliente->id)
            ->count();
        $membresiasCount = $eloquent->table('membresias')
            ->where('cliente_id', $cliente->id)
            ->count();

        if ($sesionesCount > 0 || $membresiasCount > 0) {
            return $this->json($response, ['error' => 'No se puede eliminar el cliente porque tiene sesiones o membresías registradas.'], 409);
        }

        $eloquent->connection()->transaction(static function () use ($cliente): void {
            // Obtener el ID del usuario asociado antes de eliminar el cliente
            $usuarioId = $cliente->usuario_id;

            // Eliminar el cliente
            $cliente->delete();

            // Eliminar el usuario relacionado
            if ($usuarioId !== null) {
                $usuario = User::find($usuarioId);
                if ($usuario !== null) {
                    $usuario->delete();
                }
            }
        });

        return $this->json($response, ['message' => 'Cliente y usuario eliminados exitosamente.'], 200);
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
