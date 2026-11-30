<?php
namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Validators\PlanValidator;

class Plan extends BaseController {

    public function read(Request $request, Response $response, array $args): Response {
        return $this->llamar($response, function () use ($response, $args) {
            $path = isset($args['id']) ? 'planes/' . rawurlencode($args['id']) : 'planes';
            return $this->proxy($response, $this->data()->get($path));
        });
    }

    public function filter(Request $request, Response $response, array $args): Response {
        return $this->llamar($response, function () use ($request, $response, $args) {
            $path = 'planes/filter/' . rawurlencode($args['offset']) . '/' . rawurlencode($args['limit']);
            return $this->proxy($response, $this->data()->get($path, $request->getQueryParams()));
        });
    }

    public function create(Request $request, Response $response, array $args): Response {
        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 422);
        }
        $data = array_intersect_key($data, array_flip(PlanValidator::CAMPOS_EDITABLES));
        $errors = (new PlanValidator())->validate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        return $this->llamar($response, fn () =>
            $this->proxy($response, $this->data()->post('planes', json_encode($data, JSON_THROW_ON_ERROR))));
    }

    public function update(Request $request, Response $response, array $args): Response {
        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 422);
        }
        $data = array_intersect_key($data, array_flip(PlanValidator::CAMPOS_EDITABLES));
        $errors = (new PlanValidator())->validate($data, true);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        return $this->llamar($response, fn () =>
            $this->proxy($response, $this->data()->put('planes/' . rawurlencode($args['id']), json_encode($data, JSON_THROW_ON_ERROR))));
    }

    public function delete(Request $request, Response $response, array $args): Response {
        return $this->llamar($response, fn () =>
            $this->proxy($response, $this->data()->delete('planes/' . rawurlencode($args['id']))));
    }
}
