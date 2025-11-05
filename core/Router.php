<?php
/**
 * Sistema de Roteamento
 * Kylin Prime - Sistema de Controle de Gastos
 */

class Router {
    private static $routes = [];
    private static $basePath = '/gastos';

    /**
     * Registra rota GET
     */
    public static function get($uri, $callback) {
        self::addRoute('GET', $uri, $callback);
    }

    /**
     * Registra rota POST
     */
    public static function post($uri, $callback) {
        self::addRoute('POST', $uri, $callback);
    }

    /**
     * Registra rota PUT
     */
    public static function put($uri, $callback) {
        self::addRoute('PUT', $uri, $callback);
    }

    /**
     * Registra rota DELETE
     */
    public static function delete($uri, $callback) {
        self::addRoute('DELETE', $uri, $callback);
    }

    /**
     * Adiciona rota
     */
    private static function addRoute($method, $uri, $callback) {
        $uri = self::$basePath . $uri;
        self::$routes[] = [
            'method' => $method,
            'uri' => $uri,
            'callback' => $callback
        ];
    }

    /**
     * Executa o roteamento
     */
    public static function dispatch() {
        $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $requestMethod = $_SERVER['REQUEST_METHOD'];

        // Suporte para métodos PUT e DELETE via _method
        if ($requestMethod === 'POST' && isset($_POST['_method'])) {
            $requestMethod = strtoupper($_POST['_method']);
        }

        foreach (self::$routes as $route) {
            $pattern = self::convertToRegex($route['uri']);
            
            if ($route['method'] === $requestMethod && preg_match($pattern, $requestUri, $matches)) {
                array_shift($matches);
                
                $params = [];
                foreach ($matches as $key => $value) {
                    if (!is_numeric($key)) {
                        $params[$key] = $value;
                    }
                }

                return self::executeCallback($route['callback'], $params);
            }
        }

        http_response_code(404);
        echo "404 - Página não encontrada";
    }

    /**
     * Converte URI para regex
     */
    private static function convertToRegex($uri) {
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $uri);
        return '#^' . $pattern . '$#';
    }

    /**
     * Executa o callback
     */
    private static function executeCallback($callback, $params) {
        if (is_callable($callback)) {
            return call_user_func_array($callback, [$params]);
        }

        if (is_string($callback)) {
            list($controller, $method) = explode('@', $callback);
            $controllerPath = __DIR__ . '/../controllers/' . $controller . '.php';
            
            if (!file_exists($controllerPath)) {
                throw new Exception("Controller $controller não encontrado");
            }

            require_once $controllerPath;
            
            if (!class_exists($controller)) {
                throw new Exception("Classe $controller não encontrada");
            }

            $instance = new $controller();
            
            if (!method_exists($instance, $method)) {
                throw new Exception("Método $method não encontrado");
            }

            return call_user_func_array([$instance, $method], [$params]);
        }
    }

    /**
     * Redireciona
     */
    public static function redirect($uri, $statusCode = 302) {
        header('Location: ' . self::$basePath . $uri, true, $statusCode);
        exit;
    }

    /**
     * Gera URL
     */
    public static function url($uri) {
        return self::$basePath . $uri;
    }

    /**
     * URL atual
     */
    public static function currentUrl() {
        return $_SERVER['REQUEST_URI'];
    }
}