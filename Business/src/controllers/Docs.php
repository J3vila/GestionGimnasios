<?php

declare(strict_types=1);

namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Sirve la documentación interactiva OpenAPI 3 (Swagger UI) y el archivo
 * de especificación YAML de la API REST de la capa de Negocio.
 */
final class Docs extends BaseController
{
    public function ui(Request $request, Response $response): Response
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gestión de Gimnasios — Swagger UI</title>
  <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
  <style>
    html { box-sizing: border-box; overflow-y: scroll; }
    *, *:before, *:after { box-sizing: inherit; }
    body { margin: 0; background: #fafafa; }
  </style>
</head>
<body>
  <div id="swagger-ui"></div>
  <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js" crossorigin></script>
  <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-standalone-preset.js" crossorigin></script>
  <script>
    window.onload = function () {
      window.ui = SwaggerUIBundle({
        url: '/api/docs/openapi.yaml',
        dom_id: '#swagger-ui',
        deepLinking: true,
        persistAuthorization: true,
        displayRequestDuration: true,
        docExpansion: 'list',
        defaultModelsExpandDepth: 1,
        presets: [
          SwaggerUIBundle.presets.apis,
          SwaggerUIStandalonePreset
        ],
        layout: 'StandaloneLayout'
      });
    };
  </script>
</body>
</html>
HTML;

        $response->getBody()->write($html);

        return $response
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withStatus(200);
    }

    public function spec(Request $request, Response $response): Response
    {
        $path = $this->specPath();
        if (!is_file($path) || !is_readable($path)) {
            return $this->json($response, ['error' => 'Especificación OpenAPI no encontrada.'], 404);
        }

        $content = file_get_contents($path);
        if ($content === false) {
            return $this->json($response, ['error' => 'No se pudo leer la especificación OpenAPI.'], 500);
        }

        $response->getBody()->write($content);

        return $response
            ->withHeader('Content-Type', 'application/yaml; charset=utf-8')
            ->withHeader('Cache-Control', 'no-cache')
            ->withStatus(200);
    }

    private function specPath(): string
    {
        if ($this->container->has('openapi_path')) {
            return (string) $this->container->get('openapi_path');
        }

        $candidatos = [
            dirname(__DIR__, 2) . '/docs/openapi.yaml',
            dirname(__DIR__, 3) . '/docs/openapi.yaml',
        ];

        foreach ($candidatos as $ruta) {
            if (is_file($ruta)) {
                return $ruta;
            }
        }

        return $candidatos[0];
    }
}
