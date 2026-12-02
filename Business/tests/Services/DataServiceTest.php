<?php

declare(strict_types=1);

namespace App\Tests\Services;

use App\Services\DataService;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class DataServiceTest extends TestCase
{
    public function testSendsGetWithNormalizedPathAndQueryParams(): void
    {
        $history = [];
        $service = $this->createService([new Response(200, [], '{"data":[]}')], $history);

        $response = $service->get('/clientes/filter/0/5', ['nombre' => 'Andrea']);

        self::assertSame(200, $response->getStatusCode());
        self::assertCount(1, $history);
        $request = $history[0]['request'];
        self::assertSame('GET', $request->getMethod());
        self::assertSame('http://webdatos/api/clientes/filter/0/5?nombre=Andrea', (string) $request->getUri());
    }

    public function testSendsPostPutPatchAndDeleteWithJsonContentType(): void
    {
        $history = [];
        $service = $this->createService([
            new Response(201, [], '{"data":{"id":1}}'),
            new Response(200, [], '{"data":{"id":1}}'),
            new Response(200, [], '{"message":"ok"}'),
            new Response(200, [], '{"message":"deleted"}'),
        ], $history);

        self::assertSame(201, $service->post('planes', '{"nombre":"VIP"}')->getStatusCode());
        self::assertSame(200, $service->put('planes/1', '{"precio":30000}')->getStatusCode());
        self::assertSame(200, $service->patch('membresias/cancel/1')->getStatusCode());
        self::assertSame(200, $service->delete('planes/1')->getStatusCode());

        self::assertCount(4, $history);
        self::assertSame('POST', $history[0]['request']->getMethod());
        self::assertSame('application/json', $history[0]['request']->getHeaderLine('Content-Type'));
        self::assertSame('PUT', $history[1]['request']->getMethod());
        self::assertSame('PATCH', $history[2]['request']->getMethod());
        self::assertSame('{}', (string) $history[2]['request']->getBody());
        self::assertSame('DELETE', $history[3]['request']->getMethod());
    }

    /**
     * @param Response[] $responses
     * @param array<int, array<string, mixed>> $history
     */
    private function createService(array $responses, array &$history): DataService
    {
        $mock = new MockHandler($responses);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));

        $client = new Client([
            'base_uri' => 'http://webdatos/api/',
            'http_errors' => false,
            'handler' => $stack,
            'headers' => ['Accept' => 'application/json'],
        ]);

        return new DataService((object) ['api_data' => 'http://webdatos/api', 'timeout' => 5], $client);
    }
}
