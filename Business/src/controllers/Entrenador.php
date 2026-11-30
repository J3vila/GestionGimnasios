<?php
namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Validators\EntrenadorValidator;

class Entrenador extends BaseController {

    public function read(Request $request, Response $response, array $args): Response {
        return $this->llamar($response, function () use ($response, $args) {
            $path = isset($args['id']) ? 'entrenadores/' . rawurlencode($args['id']) : 'entrenadores';
            return $this->proxy($response, $this->data()->get($path));
        });
    }

    public function filter(Request $request, Response $response, array $args): Response {
        return $this->llamar($response, function () use ($request, $response, $args) {
            $path = 'entrenadores/filter/' . rawurlencode($args['offset']) . '/' . rawurlencode($args['limit']);
            return $this->proxy($response, $this->data()->get($path, $request->getQueryParams()));
        });
    }

    public function especialidades(Request $request, Response $response, array $args): Response {
        return $this->llamar($response, fn () => $this->proxy($response, $this->data()->get('especialidades')));
    }

    public function create(Request $request, Response $response, array $args): Response {
        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 422);
        }
        $errors = (new EntrenadorValidator())->validate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        return $this->llamar($response, fn () =>
            $this->proxy($response, $this->data()->post('entrenadores', json_encode($data, JSON_THROW_ON_ERROR))));
    }

    public function update(Request $request, Response $response, array $args): Response {
        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 422);
        }
        // Solo se reenvían los campos editables (username y password no se modifican aquí)
        $data = array_intersect_key($data, array_flip(EntrenadorValidator::CAMPOS_EDITABLES));
        $errors = (new EntrenadorValidator())->validate($data, true);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        return $this->llamar($response, fn () =>
            $this->proxy($response, $this->data()->put('entrenadores/' . rawurlencode($args['id']), json_encode($data, JSON_THROW_ON_ERROR))));
    }

    public function delete(Request $request, Response $response, array $args): Response {
        return $this->llamar($response, fn () =>
            $this->proxy($response, $this->data()->delete('entrenadores/' . rawurlencode($args['id']))));
    }
}
