<?php

namespace App\Core;

class Router
{
    private array $routes = [];

    public function add(string $method, string $path, array $controllerAction, ?string $middleware = null): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'controller' => $controllerAction[0],
            'action' => $controllerAction[1],
            'middleware' => $middleware
        ];
    }

    public function dispatch(string $requestUri, string $requestMethod): void
    {
        $path = parse_url($requestUri, PHP_URL_PATH);
        $path = rtrim($path, '/');
        if ($path === '') {
            $path = '/';
        }

        foreach ($this->routes as $route) {
            // Capture n'importe quel caractère sauf '/' (pour les paramètres comme id, lang, etc.)
            $pattern = preg_replace('/\{[a-zA-Z0-9_]+\}/', '([^/]+)', $route['path']);
            $pattern = '#^' . $pattern . '$#';

            if ($route['method'] === $requestMethod && preg_match($pattern, $path, $matches)) {
                array_shift($matches); // Retirer le match complet

                if ($route['middleware'] === 'auth') {
                    AuthMiddleware::verifier();
                }

                $controllerClass = 'App\\Controllers\\' . $route['controller'];
                if (class_exists($controllerClass)) {
                    $controller = new $controllerClass();
                    if (method_exists($controller, $route['action'])) {
                        call_user_func_array([$controller, $route['action']], $matches);
                        return;
                    }
                }
            }
        }

        http_response_code(404);
        echo "Page non trouvée (404)";
    }
}
