<?php

declare(strict_types=1);

namespace App\controllers;

use App\Services\DataService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Métodos comunes de los controladores de la capa de Negocio:
 * respuesta JSON, reenvío de la respuesta de Datos, lectura del cuerpo
 * y manejo centralizado de errores de comunicación con la capa de Datos.
 */
abstract class BaseController
{
    public function __construct(protected ContainerInterface $container) {}

    protected function data(): DataService
    {
        return $this->container->get(DataService::class);
    }

    // Ejecuta la llamada a la capa de Datos y traduce los errores de conexión a 502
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

    // Lee el cuerpo JSON de la petición; null si no es un objeto JSON válido
    protected function leerJson(Request $request): ?array
    {
        $request->getBody()->rewind();
        $data = json_decode((string) $request->getBody(), true);
        return is_array($data) && json_last_error() === JSON_ERROR_NONE ? $data : null;
    }

    // Datos del usuario del token (rol y registro asociado: cliente_id / entrenador_id)
    protected function perfilUsuario(Request $request): array
    {
        $upstream = $this->data()->get('usuarios/perfil/' . rawurlencode((string) $request->getAttribute('usuario_id')));
        $body = json_decode((string) $upstream->getBody(), true);
        return is_array($body['data'] ?? null) ? $body['data'] : [];
    }

    // Obtiene un registro de la capa de Datos: [status, data]
    protected function obtener(string $path): array
    {
        $upstream = $this->data()->get($path);
        $body = json_decode((string) $upstream->getBody(), true);
        return [$upstream->getStatusCode(), is_array($body['data'] ?? null) ? $body['data'] : null];
    }

    protected function proxy(Response $response, Response $upstream): Response
    {
        // Reenvía la respuesta de la capa de datos tal cual (aunque no sea JSON válido)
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
