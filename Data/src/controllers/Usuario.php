<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\User;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Usuario
{
    public function __construct(private ContainerInterface $container) {}

    // Datos del usuario y su registro asociado (cliente, entrenador o administrativo)
    public function perfil(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');
        $user = User::find($args['id'] ?? null);
        if ($user === null) {
            return $this->json($response, ['error' => 'Usuario no encontrado.'], 404);
        }

        $cliente = $eloquent->table('clientes')->where('usuario_id', $user->id)->first(['id', 'nombre_completo']);
        $entrenador = $eloquent->table('entrenadores')->where('usuario_id', $user->id)->first(['id', 'nombre_completo']);
        $administrador = $eloquent->table('administradores')->where('usuario_id', $user->id)->first(['id', 'nombre_completo']);
        $registro = $cliente ?? $entrenador ?? $administrador;

        return $this->json($response, ['data' => [
            'id' => $user->id,
            'username' => $user->username,
            'rol_id' => $user->rol_id,
            'nombre_completo' => $registro->nombre_completo ?? $user->username,
            'cliente_id' => $cliente?->id,
            'entrenador_id' => $entrenador?->id,
            'administrador_id' => $administrador?->id,
        ]], 200);
    }

    // Cambiar la contraseña propia: verifica la actual con password_verify
    public function changePassword(Request $request, Response $response, array $args): Response
    {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $actual = (string) ($data['actual'] ?? '');
        $nueva = (string) ($data['nueva'] ?? '');

        $this->container->get('eloquent');
        $user = User::find($args['id'] ?? null);
        if ($user === null) {
            return $this->json($response, ['error' => 'Usuario no encontrado.'], 404);
        }
        if (!password_verify($actual, (string) $user->password)) {
            return $this->json($response, ['error' => 'La contraseña actual es incorrecta.'], 422);
        }
        if (password_verify($nueva, (string) $user->password)) {
            return $this->json($response, ['error' => 'La nueva contraseña debe ser distinta de la actual.'], 422);
        }

        $user->password = password_hash($nueva, PASSWORD_DEFAULT);
        $user->save();
        return $this->json($response, ['message' => 'Contraseña actualizada correctamente.'], 200);
    }

    // Resetear la contraseña de otro usuario (solo Admin, validado en Business)
    public function resetPassword(Request $request, Response $response, array $args): Response
    {
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $nueva = (string) ($data['nueva'] ?? '');

        $this->container->get('eloquent');
        $user = User::find($args['id'] ?? null);
        if ($user === null) {
            return $this->json($response, ['error' => 'Usuario no encontrado.'], 404);
        }

        $user->password = password_hash($nueva, PASSWORD_DEFAULT);
        // Al resetear se invalida la sesión abierta (token de refresco)
        $user->tkRef = '';
        $user->save();
        return $this->json($response, ['message' => 'Contraseña reseteada correctamente.'], 200);
    }

    private function json(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus($status);
    }
}
