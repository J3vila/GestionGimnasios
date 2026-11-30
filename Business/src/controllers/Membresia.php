<?php

declare(strict_types=1);

namespace App\controllers;

use App\Validators\MembresiaValidator;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Membresia extends BaseController
{
    public function filter(Request $request, Response $response, array $args): Response
    {
        return $this->llamar($response, function () use ($request, $response, $args) {
            $path = 'membresias/filter/' . rawurlencode($args['offset']) . '/' . rawurlencode($args['limit']);
            return $this->proxy($response, $this->data()->get($path, $request->getQueryParams()));
        });
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        return $this->llamar($response, fn () =>
            $this->proxy($response, $this->data()->get('membresias/' . rawurlencode($args['id']))));
    }

    public function readCliente(Request $request, Response $response, array $args): Response
    {
        return $this->llamar($response, fn () =>
            $this->proxy($response, $this->data()->get('membresias/cliente/' . rawurlencode($args['id']))));
    }

    // Membresías del cliente del token
    public function misMembresias(Request $request, Response $response, array $args): Response
    {
        return $this->llamar($response, function () use ($request, $response) {
            $perfil = $this->perfilUsuario($request);
            if (empty($perfil['cliente_id'])) {
                return $this->json($response, ['error' => 'El usuario no está asociado a un cliente.'], 403);
            }
            return $this->proxy($response, $this->data()->get('membresias/cliente/' . $perfil['cliente_id']));
        });
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }
        $errors = (new MembresiaValidator())->validateCreate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        $data['cliente_id'] = (int) $data['cliente_id'];
        $data['plan_id'] = (int) $data['plan_id'];

        return $this->llamar($response, fn () =>
            $this->proxy($response, $this->data()->post('membresias', json_encode($data, JSON_THROW_ON_ERROR))));
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }
        $validator = new MembresiaValidator();
        $errors = $validator->validateUpdate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->llamar($response, function () use ($response, $args, $data, $validator) {
            [$status, $membresia] = $this->obtener('membresias/' . rawurlencode($args['id']));
            if ($membresia === null) {
                return $this->json($response, ['error' => 'Membresía no encontrada.'], $status === 200 ? 404 : $status);
            }
            if (!$validator->puedeModificar($membresia['estado'])) {
                return $this->json($response, ['error' => 'Solo se pueden modificar membresías activas.'], 409);
            }
            return $this->proxy($response, $this->data()->put('membresias/' . rawurlencode($args['id']), json_encode($data, JSON_THROW_ON_ERROR)));
        });
    }

    public function cancel(Request $request, Response $response, array $args): Response
    {
        return $this->llamar($response, function () use ($response, $args) {
            [$status, $membresia] = $this->obtener('membresias/' . rawurlencode($args['id']));
            if ($membresia === null) {
                return $this->json($response, ['error' => 'Membresía no encontrada.'], $status === 200 ? 404 : $status);
            }
            if (!(new MembresiaValidator())->puedeModificar($membresia['estado'])) {
                return $this->json($response, ['error' => 'Solo se pueden cancelar membresías activas.'], 409);
            }
            return $this->proxy($response, $this->data()->patch('membresias/cancel/' . rawurlencode($args['id'])));
        });
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        return $this->llamar($response, function () use ($response, $args) {
            [$status, $membresia] = $this->obtener('membresias/' . rawurlencode($args['id']));
            if ($membresia === null) {
                return $this->json($response, ['error' => 'Membresía no encontrada.'], $status === 200 ? 404 : $status);
            }
            if (!(new MembresiaValidator())->puedeEliminar($membresia['estado'])) {
                return $this->json($response, ['error' => 'Solo se pueden eliminar membresías canceladas; las demás forman parte del historial.'], 409);
            }
            return $this->proxy($response, $this->data()->delete('membresias/' . rawurlencode($args['id'])));
        });
    }
}
