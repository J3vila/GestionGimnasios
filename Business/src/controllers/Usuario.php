<?php

declare(strict_types=1);

namespace App\controllers;

use App\Validators\PasswordValidator;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Usuario extends BaseController
{
    // Perfil del usuario del token (nombre y registro asociado)
    public function perfil(Request $request, Response $response, array $args): Response
    {
        return $this->llamar($response, fn () => $this->proxy($response,
            $this->data()->get('usuarios/perfil/' . rawurlencode((string) $request->getAttribute('usuario_id')))));
    }

    // Cambiar la contraseña propia: el usuario se toma del token (sub), no del cliente
    public function changePassword(Request $request, Response $response, array $args): Response
    {
        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }
        $errors = (new PasswordValidator())->validateChange($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        $body = json_encode(['actual' => $data['actual'], 'nueva' => $data['nueva']], JSON_THROW_ON_ERROR);
        return $this->llamar($response, fn () => $this->proxy($response,
            $this->data()->patch('usuarios/password/' . rawurlencode((string) $request->getAttribute('usuario_id')), $body)));
    }

    // El Admin resetea la contraseña de otro usuario
    public function resetPassword(Request $request, Response $response, array $args): Response
    {
        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }
        if ((string) $args['id'] === (string) $request->getAttribute('usuario_id')) {
            return $this->json($response, ['error' => 'Para su propia contraseña use la opción Cambiar contraseña.'], 403);
        }
        $errors = (new PasswordValidator())->validateReset($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        $body = json_encode(['nueva' => $data['nueva']], JSON_THROW_ON_ERROR);
        return $this->llamar($response, fn () => $this->proxy($response,
            $this->data()->patch('usuarios/reset-password/' . rawurlencode($args['id']), $body)));
    }
}
