<?php

declare(strict_types=1);

namespace App\Tests\Services;

use App\controllers\Tokens;
use DI\Container;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use PHPUnit\Framework\TestCase;

final class TokensTest extends TestCase
{
    private const ACCESS_KEY = 'clave-acceso-pruebas-phpunit-gimnasio-2026';
    private const REFRESH_KEY = 'clave-refresco-pruebas-phpunit-gimnasio-2026';

    private Tokens $tokens;

    protected function setUp(): void
    {
        $container = new Container();
        $container->set('config', static fn () => (object) [
            'key' => self::ACCESS_KEY,
            'key_ref' => self::REFRESH_KEY,
            'jwt_ttl' => 3600,
            'jwt_ref_ttl' => 604800,
        ]);
        $this->tokens = new Tokens($container);
    }

    public function testGeneratesDistinctAccessAndRefreshTokensWithExpectedClaims(): void
    {
        $result = $this->tokens->generateTokens([
            'id' => 4,
            'username' => 'cliente01',
            'rol_id' => 3,
        ]);

        self::assertArrayHasKey('token', $result);
        self::assertArrayHasKey('tkRef', $result);
        self::assertNotSame($result['token'], $result['tkRef']);

        $access = JWT::decode($result['token'], new Key(self::ACCESS_KEY, 'HS256'));
        self::assertSame('gestion-gimnasios-business', $access->iss);
        self::assertSame(4, $access->sub);
        self::assertSame('cliente01', $access->username);
        self::assertSame(3, $access->rol_id);
        self::assertSame(3600, $access->exp - $access->iat);

        $refresh = JWT::decode($result['tkRef'], new Key(self::REFRESH_KEY, 'HS256'));
        self::assertSame('gestion-gimnasios-business', $refresh->iss);
        self::assertSame('refresh', $refresh->typ);
        self::assertSame(4, $refresh->sub);
        self::assertSame(604800, $refresh->exp - $refresh->iat);
    }

    public function testRefreshTokenCannotBeVerifiedWithAccessKey(): void
    {
        $result = $this->tokens->generateTokens([
            'id' => 1,
            'username' => 'admin',
            'rol_id' => 1,
        ]);

        $this->expectException(\Throwable::class);
        JWT::decode($result['tkRef'], new Key(self::ACCESS_KEY, 'HS256'));
    }
}
