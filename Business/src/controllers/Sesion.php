<?php

declare(strict_types=1);

namespace App\controllers;

use App\Middleware\RoleMiddleware;
use App\Validators\SesionValidator;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Sesion extends BaseController
{
    // Admin: listado paginado con filtros (estado, cliente, entrenador, rango de fechas)
    public function filter(Request $request, Response $response, array $args): Response
    {
        return $this->llamar($response, function () use ($request, $response, $args) {
            $path = 'sesiones/filter/' . rawurlencode($args['offset']) . '/' . rawurlencode($args['limit']);
            return $this->proxy($response, $this->data()->get($path, $request->getQueryParams()));
        });
    }

    // Entrenador o Cliente: sesiones del usuario del token
    public function misSesiones(Request $request, Response $response, array $args): Response
    {
        return $this->llamar($response, function () use ($request, $response) {
            $perfil = $this->perfilUsuario($request);
            if (!empty($perfil['entrenador_id'])) {
                return $this->proxy($response, $this->data()->get('sesiones/entrenador/' . $perfil['entrenador_id']));
            }
            if (!empty($perfil['cliente_id'])) {
                return $this->proxy($response, $this->data()->get('sesiones/cliente/' . $perfil['cliente_id']));
            }
            return $this->json($response, ['error' => 'El usuario no está asociado a un cliente ni a un entrenador.'], 403);
        });
    }

    public function readCliente(Request $request, Response $response, array $args): Response
    {
        return $this->readPor($request, $response, $args['id'] ?? null, 'cliente');
    }

    public function readEntrenador(Request $request, Response $response, array $args): Response
    {
        return $this->readPor($request, $response, $args['id'] ?? null, 'entrenador');
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        $errors = (new SesionValidator())->validateId($args['id'] ?? null);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        return $this->llamar($response, function () use ($request, $response, $args) {
            [$status, $sesion] = $this->obtener('sesiones/' . rawurlencode($args['id']));
            if ($sesion === null) {
                return $this->json($response, ['error' => 'Sesión no encontrada.'], $status === 200 ? 404 : $status);
            }
            if (!$this->esDuenio($request, $sesion)) {
                return $this->json($response, ['error' => 'No tiene permisos para ver esta sesión.'], 403);
            }
            return $this->json($response, ['data' => $sesion], 200);
        });
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = (new SesionValidator())->validateCreate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        $body = json_encode($this->normalize($data), JSON_THROW_ON_ERROR);

        return $this->llamar($response, fn () => $this->proxy($response, $this->data()->post('sesiones', $body)));
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $validator = new SesionValidator();
        $idErrors = $validator->validateId($args['id'] ?? null);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = $validator->validateUpdate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        $body = json_encode($this->normalize($data), JSON_THROW_ON_ERROR);

        return $this->llamar($response, function () use ($response, $args, $validator, $body) {
            [$status, $sesion] = $this->obtener('sesiones/' . rawurlencode($args['id']));
            if ($sesion === null) {
                return $this->json($response, ['error' => 'Sesión no encontrada.'], $status === 200 ? 404 : $status);
            }
            if (!$validator->puedeCambiar($sesion['estado'])) {
                return $this->json($response, ['error' => 'Solo se pueden modificar sesiones en estado Programada.'], 409);
            }
            return $this->proxy($response, $this->data()->put('sesiones/' . rawurlencode($args['id']), $body));
        });
    }

    // Admin: cualquier sesión Programada. Cliente: solo las suyas y con la anticipación mínima.
    public function cancel(Request $request, Response $response, array $args): Response
    {
        $validator = new SesionValidator();
        $idErrors = $validator->validateId($args['id'] ?? null);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        return $this->llamar($response, function () use ($request, $response, $args, $validator) {
            [$status, $sesion] = $this->obtener('sesiones/' . rawurlencode($args['id']));
            if ($sesion === null) {
                return $this->json($response, ['error' => 'Sesión no encontrada.'], $status === 200 ? 404 : $status);
            }
            if (!$this->esDuenio($request, $sesion)) {
                return $this->json($response, ['error' => 'No puede cancelar sesiones de otro cliente.'], 403);
            }
            if (!$validator->puedeCambiar($sesion['estado'])) {
                return $this->json($response, ['error' => 'Solo se pueden cancelar sesiones en estado Programada.'], 409);
            }
            $horas = $this->container->get('config')->horas_min_cancelacion;
            if ($request->getAttribute('rol_id') === RoleMiddleware::CLIENTE
                && !$validator->cumpleAnticipacion($sesion['fecha_hora'], $horas)) {
                return $this->json($response, [
                    'error' => "Solo puede cancelar con al menos {$horas} horas de anticipación.",
                ], 409);
            }
            return $this->proxy($response, $this->data()->patch('sesiones/cancel/' . rawurlencode($args['id'])));
        });
    }

    // Admin: cambia a Completada o Cancelada. Entrenador: solo sus sesiones y solo a Completada.
    public function updateEstado(Request $request, Response $response, array $args): Response
    {
        $validator = new SesionValidator();
        $idErrors = $validator->validateId($args['id'] ?? null);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }
        $data = $this->leerJson($request) ?? [];
        $estado = $data['estado'] ?? null;
        $errors = $validator->validateEstado($estado);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->llamar($response, function () use ($request, $response, $args, $validator, $estado) {
            if ($request->getAttribute('rol_id') === RoleMiddleware::ENTRENADOR && $estado !== 'Completada') {
                return $this->json($response, ['error' => 'El entrenador solo puede marcar la sesión como Completada.'], 403);
            }
            [$status, $sesion] = $this->obtener('sesiones/' . rawurlencode($args['id']));
            if ($sesion === null) {
                return $this->json($response, ['error' => 'Sesión no encontrada.'], $status === 200 ? 404 : $status);
            }
            if (!$this->esDuenio($request, $sesion)) {
                return $this->json($response, ['error' => 'No puede cambiar el estado de sesiones de otro entrenador.'], 403);
            }
            if (!$validator->puedeCambiar($sesion['estado'])) {
                return $this->json($response, ['error' => 'Una sesión Cancelada o Completada no cambia de estado.'], 409);
            }
            if ($estado === 'Completada' && !$validator->yaOcurrio($sesion['fecha_hora'])) {
                return $this->json($response, ['error' => 'No se puede marcar como completada antes de su fecha y hora.'], 409);
            }
            $body = json_encode(['estado' => $estado], JSON_THROW_ON_ERROR);
            return $this->proxy($response, $this->data()->patch('sesiones/estado/' . rawurlencode($args['id']), $body));
        });
    }

    // Solo se eliminan sesiones Canceladas; las Completadas forman parte del historial
    public function delete(Request $request, Response $response, array $args): Response
    {
        $idErrors = (new SesionValidator())->validateId($args['id'] ?? null);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }
        return $this->llamar($response, function () use ($response, $args) {
            [$status, $sesion] = $this->obtener('sesiones/' . rawurlencode($args['id']));
            if ($sesion === null) {
                return $this->json($response, ['error' => 'Sesión no encontrada.'], $status === 200 ? 404 : $status);
            }
            if ($sesion['estado'] !== 'Cancelada') {
                return $this->json($response, ['error' => 'Solo se pueden eliminar sesiones en estado Cancelada.'], 409);
            }
            return $this->proxy($response, $this->data()->delete('sesiones/' . rawurlencode($args['id'])));
        });
    }

    private function readPor(Request $request, Response $response, mixed $id, string $tipo): Response
    {
        $errors = (new SesionValidator())->validateId($id, $tipo . '_id');
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        return $this->llamar($response, function () use ($request, $response, $id, $tipo) {
            if ($request->getAttribute('rol_id') !== RoleMiddleware::ADMIN) {
                $perfil = $this->perfilUsuario($request);
                if ((string) ($perfil[$tipo . '_id'] ?? '') !== (string) $id) {
                    return $this->json($response, ['error' => 'No tiene permisos para ver estas sesiones.'], 403);
                }
            }
            return $this->proxy($response, $this->data()->get("sesiones/{$tipo}/" . rawurlencode((string) $id)));
        });
    }

    // El Admin accede a todo; el Cliente y el Entrenador solo a sus propias sesiones
    private function esDuenio(Request $request, array $sesion): bool
    {
        $rol = $request->getAttribute('rol_id');
        if ($rol === RoleMiddleware::ADMIN) {
            return true;
        }
        $perfil = $this->perfilUsuario($request);
        if ($rol === RoleMiddleware::CLIENTE) {
            return (string) ($perfil['cliente_id'] ?? '') === (string) $sesion['cliente_id'];
        }
        if ($rol === RoleMiddleware::ENTRENADOR) {
            return (string) ($perfil['entrenador_id'] ?? '') === (string) $sesion['entrenador_id'];
        }
        return false;
    }

    private function normalize(array $data): array
    {
        foreach (['cliente_id', 'entrenador_id'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = (int) $data[$field];
            }
        }

        if (array_key_exists('fecha_hora', $data)) {
            $data['fecha_hora'] = trim($data['fecha_hora']);
        }
        if (isset($data['objetivo'])) {
            $data['objetivo'] = trim($data['objetivo']);
            if ($data['objetivo'] === '') {
                $data['objetivo'] = null;
            }
        }

        return $data;
    }
}
