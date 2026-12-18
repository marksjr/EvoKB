<?php

namespace Core;

class Router
{
    private $routes = [];

    public function add($method, $path, $callback, $middlewares = [])
    {
        // Aceitar mais caracteres em slugs (letras, números, hífen, underline, ponto, til, etc)
        $path = preg_replace('/\{([a-zA-Z0-9]+)\}/', '(?P<\1>[a-zA-Z0-9-._~%]+)', $path);
        $this->routes[] = [
            'method' => $method,
            'path' => '#^' . $path . '$#i',
            'callback' => $callback,
            'middlewares' => (array) $middlewares
        ];
    }

    public function dispatch()
    {
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Usar BASE_URL se definido, senão calcular do SCRIPT_NAME
        $basePath = defined('BASE_URL') ? rtrim(BASE_URL, '/') : str_replace(['/public/index.php', '/index.php'], '', $_SERVER['SCRIPT_NAME']);
        
        if ($basePath !== '' && strpos($uri, $basePath) === 0) {
            $uri = substr($uri, strlen($basePath));
        }
        
        // Remover index.php da URI se presente (caso o usuário digite manualmente)
        $uri = str_replace('/index.php', '', $uri);
        
        if (empty($uri)) $uri = '/';
        
        // Garantir que a URI comece com barra mas não termine com barra (exceto se for apenas /)
        if ($uri !== '/') $uri = rtrim($uri, '/');
        if (strpos($uri, '/') !== 0) $uri = '/' . $uri;

        $method = $_SERVER['REQUEST_METHOD'];

        foreach ($this->routes as $route) {
            // Permitir barra opcional no final da URI
            $pathPattern = $route['path'];
            if (substr($pathPattern, -3) === '$#i') {
                $pathPattern = substr($pathPattern, 0, -3) . '/?$#i';
            }

            if ($route['method'] === $method && preg_match($pathPattern, $uri, $matches)) {
                
                // Executar Middlewares
                foreach ($route['middlewares'] as $middleware) {
                    $middlewareClass = "App\\Middleware\\" . $middleware;
                    if (class_exists($middlewareClass)) {
                        (new $middlewareClass())->handle();
                    }
                }

                $callback = $route['callback'];
                
                if (is_array($callback)) {
                    $controllerName = "App\\Controllers\\" . $callback[0];
                    $methodName = $callback[1];
                    
                    if (!class_exists($controllerName)) {
                        error_log("Router: Controller '$controllerName' não encontrado.");
                        $errorController = new \App\Controllers\ErrorController();
                        return $errorController->notFound();
                    }
                    
                    $controller = new $controllerName();
                    
                    // Passar parâmetros nomeados para o método
                    $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                    return call_user_func_array([$controller, $methodName], $params);
                }
                
                return call_user_func($callback);
            }
        }

        $errorController = new \App\Controllers\ErrorController();
        return $errorController->notFound();
    }
}
