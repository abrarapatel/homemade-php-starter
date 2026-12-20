<?php
// app/Core/Router.php

namespace App\Core;

class Router
{
    private $routes;

    public function __construct(?array $routes = null)
    {
        $this->routes = $routes ?? require __DIR__ . '/../config/routes.php';
    }

    public function resolve()
    {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $requestUri = explode('?', $requestUri)[0];

        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        // Determine the base path only when SCRIPT_NAME points to the front controller
        $basePath = '';
        if (preg_match('#^(.*?)(?:/public_html|/public)?/index\.php$#', $scriptName, $matches)) {
            $basePath = $matches[1];
        }

        $path = ($basePath !== '' && strpos($requestUri, $basePath) === 0)
            ? substr($requestUri, strlen($basePath))
            : $requestUri;

        // If the path still starts with /public_html or /public, strip it
        if (strpos($path, '/public_html/') === 0) {
            $path = substr($path, 12);
        } elseif ($path === '/public_html') {
            $path = '/';
        } elseif (strpos($path, '/public/') === 0) {
            $path = substr($path, 7);
        } elseif ($path === '/public') {
            $path = '/';
        }

        $path = $this->normalizePath($path);

        // Check if it's an API route
        if ($path === '/api' || strpos($path, '/api/') === 0) {
            Response::setCorsHeaders();
            return $this->handleRoute($path, $this->routes['api'] ?? [], true);
        }

        // Handle page route
        return $this->handleRoute($path, $this->routes['pages'] ?? [], false);
    }

    private function handleRoute(string $path, array $routes, bool $isApi)
    {
        $requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $allowedMethods = [];

        $staticRoutes = [];
        $paramRoutes = [];

        foreach ($routes as $routeKey => $handler) {
            if (strpos((string) $routeKey, '{') !== false) {
                $paramRoutes[$routeKey] = $handler;
            } else {
                $staticRoutes[$routeKey] = $handler;
            }
        }

        foreach ([$staticRoutes, $paramRoutes] as $group) {
            foreach ($group as $routeKey => $handler) {
                [$routeMethod, $routePattern] = $this->parseRouteKey((string) $routeKey);
                $params = [];

                if (!$this->matchPath($routePattern, $path, $params)) {
                    continue;
                }

                if ($routeMethod !== null) {
                    $allowedMethods[] = $routeMethod;
                }

                if ($routeMethod !== null && $routeMethod !== $requestMethod) {
                    continue;
                }

                $executed = false;
                $result = $this->dispatch($handler, $params, $executed, $isApi);
                if ($executed) {
                    return $result;
                }
            }
        }

        if ($isApi && !empty($allowedMethods)) {
            $uniqueAllowed = array_values(array_unique(array_merge($allowedMethods, ['OPTIONS'])));
            header('Allow: ' . implode(', ', $uniqueAllowed));

            if ($requestMethod === 'OPTIONS') {
                Response::noContent(204);
            }

            Response::json(['success' => false, 'message' => 'Method Not Allowed'], 405);
        }

        // 404
        if ($isApi) {
            Response::json(['success' => false, 'message' => 'API Not Found'], 404);
        }

        $this->render404();
    }

    private function parseRouteKey(string $routeKey): array
    {
        $trimmed = trim($routeKey);
        if (preg_match('/^(GET|POST|PUT|PATCH|DELETE|OPTIONS)\s+(.+)$/i', $trimmed, $matches)) {
            return [strtoupper($matches[1]), $this->normalizePath($matches[2])];
        }

        return [null, $this->normalizePath($trimmed)];
    }

    private function normalizePath(string $path): string
    {
        if ($path === '' || $path === '/') {
            return '/';
        }

        $normalized = '/' . ltrim($path, '/');
        $normalized = rtrim($normalized, '/');
        return $normalized === '' ? '/' : $normalized;
    }

    private function matchPath(string $routePattern, string $path, array &$params): bool
    {
        $params = [];

        if (strpos($routePattern, '{') === false) {
            return $routePattern === $path;
        }

        $regex = preg_quote($routePattern, '@');
        $regexPattern = preg_replace('/\\\{[a-zA-Z0-9_]+\\\}/', '([^/]+)', $regex);
        $regexPattern = '@^' . $regexPattern . '$@';

        if (preg_match($regexPattern, $path, $matches)) {
            array_shift($matches);
            $params = $matches;
            return true;
        }

        return false;
    }

    private function dispatch(string $handler, array $params, bool &$executed, bool $isApi)
    {
        $parts = explode('@', $handler);
        if (count($parts) !== 2) {
            $executed = false;
            return null;
        }

        $controllerName = "App\\Controllers\\" . $parts[0];
        $method = $parts[1];

        if (class_exists($controllerName)) {
            $controller = new $controllerName();
            if (method_exists($controller, $method)) {
                $executed = true;
                if ($isApi) {
                    try {
                        return call_user_func_array([$controller, $method], $params);
                    } catch (\Throwable $e) {
                        error_log('API Unhandled Error: ' . $e->getMessage());
                        Response::json(['success' => false, 'message' => 'Internal server error'], 500);
                    }
                }
                return call_user_func_array([$controller, $method], $params);
            }
        }
        $executed = false;
        return null;
    }

    private function render404()
    {
        http_response_code(404);
        require __DIR__ . '/../views/404.php';
        exit;
    }
}
