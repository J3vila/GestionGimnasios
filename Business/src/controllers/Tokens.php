<?php
namespace App\controllers;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use App\Services\DataService;
use Psr\Container\ContainerInterface;

class Tokens {
    public function __construct(protected ContainerInterface $container) { }
    public function generateTokens(array $credencials): array {
        $id = $credencials['id'];
        $username = $credencials['username'];
        $rol_id = $credencials['rol_id'];   
        $now = time();
        $config = $this->container->get('config');
        $payload = [
            'iss' => 'citas-medicas-business',
            'iat' => $now,
            'exp' => $now + $config->jwt_ttl,
            'sub' => $id,
            'username' => $username,
            'rol_id' => $rol_id,
        ];
        $payloadRef = [
            'iss' => 'citas-medicas-business',
            'iat' => $now,
            'exp' => $now + $config->jwt_ref_ttl,
            'typ' => 'refresh',
            'sub' => $id,
        ];
        return [
            'token' => JWT::encode($payload, $config->key, 'HS256'),
            'tkRef' => JWT::encode($payloadRef, $config->key_ref, 'HS256'),
        ];
    }
    protected function saveRefreshToken(string  $id, string $tkRef) {
        $service = $this->container->get(DataService::class);
        return $service->put('auth/tkref/'.$id, json_encode(
            ['tkRef' => $tkRef], JSON_THROW_ON_ERROR));
    }
    protected function verifyToken(string $id, string $tkRef) {
        // Validar firma, expiración, tipo y dueño del token antes de consultar la BD
        try {
            $claims = JWT::decode($tkRef, new Key($this->container->get('config')->key_ref, 'HS256'));
        } catch (\Throwable) {
            return [];
        }
        if (($claims->typ ?? null) !== 'refresh' || (string) ($claims->sub ?? '') !== $id) {
            return [];
        }

        $service = $this->container->get(DataService::class);
        $upstream = $service->post('auth/verify_token/'. $id, json_encode(
            ['tkRef' => $tkRef], JSON_THROW_ON_ERROR));

        return json_decode((string) $upstream->getBody(), true);

    }

    // Verifica que el token de acceso (Authorization: Bearer) sea auténtico y pertenezca al usuario $id.
    // Se acepta un token vencido (hasta la vigencia del token de refresco) porque el cierre de sesión
    // también ocurre cuando el token ya expiró.
    protected function esTokenDelUsuario(\Psr\Http\Message\ServerRequestInterface $request, string $id): bool {
        if (!preg_match('/^Bearer\s+(\S+)$/i', $request->getHeaderLine('Authorization'), $match)) {
            return false;
        }
        $leewayAnterior = JWT::$leeway;
        JWT::$leeway = $this->container->get('config')->jwt_ref_ttl;
        try {
            $claims = JWT::decode($match[1], new Key($this->container->get('config')->key, 'HS256'));
        } catch (\Throwable) {
            return false;
        } finally {
            JWT::$leeway = $leewayAnterior;
        }
        return (string) ($claims->sub ?? '') === $id;
    }

}