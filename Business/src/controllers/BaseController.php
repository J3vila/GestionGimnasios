<?php

declare(strict_types=1);

namespace App\controllers;

use App\Services\DataService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

abstract class BaseController
{
    public function __construct(protected ContainerInterface $container) {}

    protected function data(): DataService
    {
        return $this->container->get(DataService::class);
    }

    protected function llamar(Response $response, callable $accion): Response
    {
        try {
            return $accion();
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible.'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos.'], 502);
        }
    }

    protected function leerJson(Request $request): ?array
    {
        $request->getBody()->rewind();
        $data = json_decode((string) $request->getBody(), true);
        return is_array($data) && json_last_error() === JSON_ERROR_NONE ? $data : null;
    }

    protected function perfilUsuario(Request $request): array
    {
        $upstream = $this->data()->get('usuarios/perfil/' . rawurlencode((string) $request->getAttribute('usuario_id')));
        $body = json_decode((string) $upstream->getBody(), true);
        return is_array($body['data'] ?? null) ? $body['data'] : [];
    }

    protected function obtener(string $path): array
    {
        $upstream = $this->data()->get($path);
        $body = json_decode((string) $upstream->getBody(), true);
        return [$upstream->getStatusCode(), is_array($body['data'] ?? null) ? $body['data'] : null];
    }

    protected function proxy(Response $response, Response $upstream): Response
    {
        $response->getBody()->write((string) $upstream->getBody());
        return $response
            ->withHeader('Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
            ->withStatus($upstream->getStatusCode());
    }

    protected function json(Response $response, array $payload, int $status): Response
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
