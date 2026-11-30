<?php

declare(strict_types=1);

namespace App\Middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Middleware reutilizable de autorización por rol.
 * Lee los datos del token JWT (sub y rol_id), rechaza con 403 si el rol no
 * está permitido y deja usuario_id y rol_id como atributos de la petición
 * para que los controladores verifiquen la pertenencia de los datos.
 */
final class RoleMiddleware implements MiddlewareInterface
{
    public const ADMIN = 1;
    public const ENTRENADOR = 2;
    public const CLIENTE = 3;

    public function __construct(private array $roles) {}

    public function process(Request $request, RequestHandlerInterface $handler): Response
    {
        if (!preg_match('/^Bearer\s+(\S+)$/i', $request->getHeaderLine('Authorization'), $match)) {
            return $this->json(['error' => 'Token inválido o ausente.'], 401);
        }

        try {
            $claims = JWT::decode($match[1], new Key($_ENV['KEY'], 'HS256'));
        } catch (\Throwable) {
            return $this->json(['error' => 'Token inválido o ausente.'], 401);
        }

        $rolId = (int) ($claims->rol_id ?? 0);
        if (!in_array($rolId, $this->roles, true)) {
            return $this->json(['error' => 'No tiene permisos para realizar esta operación.'], 403);
        }

        $request = $request
            ->withAttribute('usuario_id', (string) ($claims->sub ?? ''))
            ->withAttribute('rol_id', $rolId);

        return $handler->handle($request);
    }

    private function json(array $payload, int $status): Response
    {
        $response = new \Slim\Psr7\Response($status);
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
}
