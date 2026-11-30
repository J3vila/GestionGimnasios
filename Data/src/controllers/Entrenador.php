<?php

namespace App\controllers;

use App\Models\EntrenadorModel;
use App\Models\User;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class Entrenador {
    private ContainerInterface $container;

    public function __construct(ContainerInterface $c) {
        $this->container = $c;
    }

    public function read(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $entrenador = EntrenadorModel::query()
                ->select(['entrenadores.id', 'entrenadores.usuario_id', 'especialidad_id', 'especialidades.nombre as especialidad_nombre', 'nombre_completo', 'certificacion', 'telefono'])
                ->join('especialidades', 'entrenadores.especialidad_id', '=', 'especialidades.id')
                ->find($args['id']);

            if ($entrenador === null) {
                return $this->json($response, ['error' => 'Entrenador no encontrado.'], 404);
            }

            return $this->json($response, ['data' => $entrenador->toArray()], 200);
        }

        $entrenadores = EntrenadorModel::query()
            ->select(['id', 'especialidad_id', 'nombre_completo', 'certificacion', 'telefono'])
            ->orderBy('nombre_completo')
            ->get()
            ->toArray();
        return $this->json($response, ['data' => $entrenadores], 200);
    }

    public function filter(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');

        $offset = filter_var($args['offset'] ?? 0, FILTER_VALIDATE_INT);
        $limit = filter_var($args['limit'] ?? 20, FILTER_VALIDATE_INT);

        if ($offset === false || $offset < 0 || $limit === false || $limit < 1 || $limit > 100) {
           return $this->json($response,
                ['error' => 'El offset debe ser mayor o igual a 0 y el límite deber estar entre 1 y 100'],
                422);
        }
        $params = $request->getQueryParams();
        $name = trim ((string) ($params['nombre'] ?? $params['nombre_completo'] ?? ''));
        $certification = trim ((string) ($params['certificacion'] ?? ''));
        $speciality = trim ((string) ($params['especialidad'] ?? ''));

        $query = EntrenadorModel::query()
            ->select([
                'entrenadores.id',
                'entrenadores.usuario_id',
                'entrenadores.nombre_completo',
                'entrenadores.especialidad_id',
                'especialidades.nombre as especialidad_nombre',
                'entrenadores.certificacion',
                'entrenadores.telefono'
            ])
            ->join('especialidades', 'entrenadores.especialidad_id', '=', 'especialidades.id');

            if($name !== '') {
                $query->where('entrenadores.nombre_completo', 'like', "%{$name}%");
            }
            if($certification !== '') {
                $query->where('entrenadores.certificacion', 'like', "%{$certification}%");
            }
            if($speciality !== '') {
                $query->where('especialidades.nombre', 'like', "%{$speciality}%");
            }

            $total = (clone $query)->count('entrenadores.id');

            $entrenadores = $query
             ->orderBy('entrenadores.nombre_completo')
             ->offset($offset)
             ->limit($limit)
             ->get()
             ->toArray();

             return $this->json($response, [
                'data' => $entrenadores,
                'pagination' => [
                    'offset' => $offset,
                    'limit' => $limit,
                    'total' => $total
                ]
             ], 200);
    }

    public function especialidades(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $especialidades = $eloquent->table('especialidades')
            ->select(['id', 'nombre'])
            ->orderBy('nombre')
            ->get()
            ->toArray();
        return $this->json($response, ['data' => $especialidades], 200);
    }

    public function create(Request $request, Response $response, array $args): Response {
        $data = $request->getParsedBody();

        $data = is_array($data) ? $data : [];

        $errors = [];
        $specialtyId = filter_var($data['especialidad_id'] ?? null, FILTER_VALIDATE_INT);
        $fullName = trim((string) ($data['nombre_completo'] ?? ''));
        $certification = trim((string) ($data['certificacion'] ?? ''));
        $phone = isset($data['telefono']) ? trim((string) $data['telefono']) : null;
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($specialtyId === false || $specialtyId === null || $specialtyId < 1) {
            $errors['especialidad_id'] = 'Debe ser un entero positivo.';
        }
        if ($fullName === '' || mb_strlen($fullName) > 150) {
            $errors['nombre_completo'] = 'Es obligatorio y debe tener máximo 150 caracteres.';
        }
        if ($certification === '' || mb_strlen($certification) > 50) {
            $errors['certificacion'] = 'Es obligatoria y debe tener máximo 50 caracteres.';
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
            $entrenador = $eloquent->connection()->transaction(
                static function () use ($specialtyId, $fullName, $certification, $phone, $username, $password): EntrenadorModel {
                    $roleId = User::query()
                        ->from('roles')
                        ->where('nombre', 'Entrenador')
                        ->value('id');

                    if ($roleId === null) {
                        throw new \RuntimeException('El rol Entrenador no está configurado.');
                    }

                    $user = User::create([
                        'username' => $username,
                        'password' => password_hash($password, PASSWORD_DEFAULT),
                        'rol_id' => $roleId,
                        'activo' => true,
                    ]);

                    return EntrenadorModel::create([
                        'usuario_id' => $user->id,
                        'especialidad_id' => $specialtyId,
                        'nombre_completo' => $fullName,
                        'certificacion' => $certification,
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

                return $this->json($response, ['error' => 'La certificación ya está registrada.'], 409);
            }
            if ((int) ($exception->errorInfo[1] ?? 0) === 1452) {
                return $this->json($response, ['error' => 'La especialidad indicada no existe.'], 422);
            }

            throw $exception;
        }

        return $this->json($response, ['data' => $entrenador->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response {
        $this->container->get('eloquent');
        $entrenador = EntrenadorModel::find($args['id'] ?? null);

        if ($entrenador === null) {
            return $this->json($response, ['error' => 'Entrenador no encontrado.'], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        if (isset($data['nombre_completo'])) {
            $fullName = trim((string) $data['nombre_completo']);
            if ($fullName === '' || mb_strlen($fullName) > 150) {
                return $this->json($response, ['error' => 'Nombre completo inválido.'], 422);
            }
            $entrenador->nombre_completo = $fullName;
        }
        if (array_key_exists('telefono', $data)) {
            $phone = trim((string) $data['telefono']);
            if ($phone !== '' && mb_strlen($phone) > 20) {
                return $this->json($response, ['error' => 'Teléfono inválido.'], 422);
            }
            $entrenador->telefono = $phone !== '' ? $phone : null;
        }
        if (isset($data['especialidad_id'])) {
            $specialtyId = filter_var($data['especialidad_id'], FILTER_VALIDATE_INT);
            if ($specialtyId === false || $specialtyId < 1) {
                return $this->json($response, ['error' => 'Especialidad inválida.'], 422);
            }
            $entrenador->especialidad_id = $specialtyId;
        }
        if (isset($data['certificacion'])) {
            $certification = trim((string) $data['certificacion']);
            if ($certification === '' || mb_strlen($certification) > 50) {
                return $this->json($response, ['error' => 'Certificación inválida.'], 422);
            }
            $entrenador->certificacion = $certification;
        }

        try {
            $entrenador->save();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, ['error' => 'La certificación ya está registrada.'], 409);
            }
            if ((int) ($exception->errorInfo[1] ?? 0) === 1452) {
                return $this->json($response, ['error' => 'La especialidad indicada no existe.'], 422);
            }
            throw $exception;
        }

        return $this->json($response, ['data' => $entrenador->toArray()], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response {
        $eloquent = $this->container->get('eloquent');
        $entrenador = EntrenadorModel::find($args['id'] ?? null);

        if ($entrenador === null) {
            return $this->json($response, ['error' => 'Entrenador no encontrado.'], 404);
        }
        //Verificar si el entrenador a eliminar tiene sesiones asignadas
        $sesionesCount = $eloquent->table('sesiones')
            ->where('entrenador_id', $entrenador->id)
            ->count();

        if ($sesionesCount > 0) {
            return $this->json($response, ['error' => 'No se puede eliminar al entrenador porque tiene sesiones registradas.'], 409);
        }
        $eloquent->connection()->transaction(static function() use ($entrenador) : void {
            //Obtener el ID del usuario asociado al entrenador antes de eliminar
            $usuarioId = $entrenador->usuario_id;

            //Eliminar el entrenador
            $entrenador->delete();

            //Eliminar el usuario relacionado
            if ($usuarioId !== null) {
                $usuario = User::find($usuarioId);
                if ($usuario !== null) {
                    $usuario->delete();
                }
            }
        });
        return $this->json($response, ['message' => 'Entrenador eliminado exitosamente.'], 200);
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
