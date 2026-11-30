<?php

declare(strict_types=1);

namespace App\Tests\Middleware;

use App\Middleware\RoleMiddleware;
use Firebase\JWT\JWT;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Response as SlimResponse;

final class RoleMiddlewareTest extends TestCase
{
    private const TEST_KEY = 'clave-secreta-pruebas-phpunit-gimnasio-2026';
    private ?string $originalKey = null;

    protected function setUp(): void
    {
        $this->originalKey = $_ENV['KEY'] ?? null;
        $_ENV['KEY'] = self::TEST_KEY;
    }

    protected function tearDown(): void
    {
        if ($this->originalKey === null) {
            unset($_ENV['KEY']);
        } else {
            $_ENV['KEY'] = $this->originalKey;
        }
    }

    public function testRejectsRequestWithoutBearerToken(): void
    {
        $middleware = new RoleMiddleware([RoleMiddleware::ADMIN]);
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/api/clientes');

        $response = $middleware->process($request, $this->okHandler());

        self::assertSame(401, $response->getStatusCode());
    }

    public function testRejectsTokenSignedWithWrongKey(): void
    {
        $token = JWT::encode(
            ['sub' => 1, 'rol_id' => RoleMiddleware::ADMIN, 'exp' => time() + 3600],
            'otra-clave-invalida-distinta-de-la-configurada',
            'HS256'
        );
        $middleware = new RoleMiddleware([RoleMiddleware::ADMIN]);
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/api/clientes')
            ->withHeader('Authorization', 'Bearer ' . $token);

        $response = $middleware->process($request, $this->okHandler());

        self::assertSame(401, $response->getStatusCode());
    }

    public function testRejectsDisallowedRoleWith403(): void
    {
        $token = JWT::encode(
            ['sub' => 4, 'rol_id' => RoleMiddleware::CLIENTE, 'exp' => time() + 3600],
            self::TEST_KEY,
            'HS256'
        );
        $middleware = new RoleMiddleware([RoleMiddleware::ADMIN]);
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/api/entrenadores')
            ->withHeader('Authorization', 'Bearer ' . $token);

        $response = $middleware->process($request, $this->okHandler());

        self::assertSame(403, $response->getStatusCode());
    }

    public function testAllowsAuthorizedRoleAndAttachesUserAttributes(): void
    {
        $token = JWT::encode(
            ['sub' => 7, 'rol_id' => RoleMiddleware::ENTRENADOR, 'exp' => time() + 3600],
            self::TEST_KEY,
            'HS256'
        );
        $capturedRequest = null;
        $handler = new class ($capturedRequest) implements RequestHandlerInterface {
            public function __construct(private mixed &$captured) {}

            public function handle(Request $request): Response
            {
                $this->captured = $request;
                return new SlimResponse(200);
            }
        };

        $middleware = new RoleMiddleware([RoleMiddleware::ADMIN, RoleMiddleware::ENTRENADOR]);
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/api/clientes')
            ->withHeader('Authorization', 'Bearer ' . $token);

        $response = $middleware->process($request, $handler);

        self::assertSame(200, $response->getStatusCode());
        self::assertInstanceOf(Request::class, $capturedRequest);
        self::assertSame('7', $capturedRequest->getAttribute('usuario_id'));
        self::assertSame(RoleMiddleware::ENTRENADOR, $capturedRequest->getAttribute('rol_id'));
    }

    private function okHandler(): RequestHandlerInterface
    {
        return new class implements RequestHandlerInterface {
            public function handle(Request $request): Response
            {
                return new SlimResponse(200);
            }
        };
    }
}
