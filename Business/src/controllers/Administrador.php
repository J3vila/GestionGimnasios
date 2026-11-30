<?php
namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Validators\AdministradorValidator;

class Administrador extends BaseController {

    public function read(Request $request, Response $response, array $args): Response {
        return $this->llamar($response, function () use ($response, $args) {
            $path = isset($args['id']) ? 'administradores/' . rawurlencode($args['id']) : 'administradores';
            return $this->proxy($response, $this->data()->get($path));
        });
    }

    public function filter(Request $request, Response $response, array $args): Response {
        return $this->llamar($response, function () use ($request, $response, $args) {
            $path = 'administradores/filter/' . rawurlencode($args['offset']) . '/' . rawurlencode($args['limit']);
            return $this->proxy($response, $this->data()->get($path, $request->getQueryParams()));
        });
    }

    public function create(Request $request, Response $response, array $args): Response {
        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 422);
        }
        $errors = (new AdministradorValidator())->validate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        return $this->llamar($response, fn () =>
            $this->proxy($response, $this->data()->post('administradores', json_encode($data, JSON_THROW_ON_ERROR))));
    }

    public function update(Request $request, Response $response, array $args): Response {
        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 422);
        }
        $data = array_intersect_key($data, array_flip(AdministradorValidator::CAMPOS_EDITABLES));
        $errors = (new AdministradorValidator())->validate($data, true);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        return $this->llamar($response, fn () =>
            $this->proxy($response, $this->data()->put('administradores/' . rawurlencode($args['id']), json_encode($data, JSON_THROW_ON_ERROR))));
    }

    public function delete(Request $request, Response $response, array $args): Response {
        return $this->llamar($response, function () use ($request, $response, $args) {
            [$status, $administrador] = $this->obtener('administradores/' . rawurlencode($args['id']));
            if ($administrador === null) {
                return $this->json($response, ['error' => 'Administrativo no encontrado.'], $status === 200 ? 404 : $status);
            }
            // Un administrativo no puede eliminarse a sí mismo
            if ((string) $administrador['usuario_id'] === (string) $request->getAttribute('usuario_id')) {
                return $this->json($response, ['error' => 'No puede eliminar su propio usuario administrativo.'], 403);
            }
            return $this->proxy($response, $this->data()->delete('administradores/' . rawurlencode($args['id'])));
        });
    }
}
