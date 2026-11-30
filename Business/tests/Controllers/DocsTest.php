<?php

declare(strict_types=1);

namespace App\Tests\Controllers;

use App\controllers\Docs;
use DI\Container;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Response;

final class DocsTest extends TestCase
{
    private Container $container;
    private Docs $controller;

    protected function setUp(): void
    {
        $this->container = new Container();
        $this->controller = new Docs($this->container);
    }

    public function testUiReturnsSwaggerHtmlPage(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/api/docs');
        $response = $this->controller->ui($request, new Response());

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));

        $body = (string) $response->getBody();
        self::assertStringContainsString('SwaggerUIBundle', $body);
        self::assertStringContainsString('/api/docs/openapi.yaml', $body);
    }

    public function testSpecReturnsOpenApiYamlWhenFileExists(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/api/docs/openapi.yaml');
        $response = $this->controller->spec($request, new Response());

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('application/yaml', $response->getHeaderLine('Content-Type'));

        $body = (string) $response->getBody();
        self::assertStringContainsString('openapi: 3.0.3', $body);
        self::assertStringContainsString('/auth/login:', $body);
    }

    public function testSpecReturns404WhenFileDoesNotExist(): void
    {
        $this->container->set('openapi_path', '/ruta/inexistente/openapi.yaml');
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/api/docs/openapi.yaml');
        $response = $this->controller->spec($request, new Response());

        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));

        $payload = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('error', $payload);
    }
}
