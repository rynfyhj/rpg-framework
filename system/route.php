<?php

class route
{

    /** @var array<string,array<int,array{pattern:string,params:array<int,string>,target:string|callable}>> */
    public static $map = array();

    /** @var array<string,mixed> */
    public static $params = array();

    /**
     * @param mixed $uri
     * @param mixed $target
     * @return void
     */
    public static function get($uri, $target) : void
    {
        self::add("GET", $uri, $target);
    }

    /**
     * @param mixed $uri
     * @param mixed $target
     * @return void
     */
    public static function post($uri, $target) : void
    {
        self::add("POST", $uri, $target);
    }

    /**
     * @param mixed $uri
     * @param mixed $target
     * @return void
     */
    public static function any($uri, $target) : void
    {
        self::add("GET", $uri, $target);
        self::add("POST", $uri, $target);
    }

    /**
     * @param mixed $method
     * @param mixed $uri
     * @param mixed $target
     * @return void
     */
    public static function add($method, $uri, $target) : void
    {
        $uri     = "/".trim((string)$uri, "/");
        $params  = array();
        $pattern = array();

        foreach (explode("/", $uri) as $segment)
        {
            if (preg_match("/^\\{([a-zA-Z_][a-zA-Z0-9_]*)\\}$/D", $segment, $match) === 1)
            {
                $params[]  = $match[1];
                $pattern[] = "([^/]+)";
            }
            else
            {
                $pattern[] = preg_quote($segment, "#");
            }
        }

        $method = strtoupper((string)$method);
        if (!isset(self::$map[$method]))
        {
            self::$map[$method] = array();
        }

        self::$map[$method][] = array(
            "pattern" => "#^".implode("/", $pattern)."$#D",
            "params"  => $params,
            "target"  => $target,
        );
    }

    /**
     * @param mixed $method
     * @param mixed $path
     * @return bool
     */
    public static function dispatch($method, $path) : bool
    {
        $path = "/".trim((string)$path, "/");
        if ($path === "//")
        {
            $path = "/";
        }

        $method = strtoupper((string)$method);
        $list = isset(self::$map[$method]) ? self::$map[$method] : array();

        foreach ($list as $route)
        {
            $matches = array();

            if (preg_match($route["pattern"], $path, $matches) !== 1)
            {
                continue;
            }

            self::$params = array();

            foreach ($route["params"] as $i => $name)
            {
                $value = urldecode((string)($matches[$i + 1] ?? ""));
                self::$params[$name] = $value;
                if (!isset($_GET[$name]))
                {
                    $_GET[$name] = $value;
                }
            }

            $target = $route["target"];

            if (is_string($target))
            {
                $parts = explode("@", $target, 2);
                $class = $parts[0];
                $action = isset($parts[1]) ? $parts[1] : "main";

                if (preg_match("/^[a-zA-Z_][a-zA-Z0-9_]*$/D", $class) !== 1
                    || preg_match("/^[a-zA-Z_][a-zA-Z0-9_]*$/D", $action) !== 1)
                {
                    continue;
                }

                $file = settings::$root."/app/controllers/".$class.".php";

                if (!is_file($file))
                {
                    continue;
                }

                require_once $file;

                if (!class_exists($class, false))
                {
                    continue;
                }

                $controller = new $class;

                if (!is_callable(array($controller, $action)))
                {
                    continue;
                }

                call_user_func(array($controller, $action));

                return true;
            }

            if (is_callable($target))
            {
                call_user_func_array($target, array_values(self::$params));
                return true;
            }
        }

        return false;
    }

    /**
     * @param mixed $name
     * @return mixed
     */
    public static function param($name = null) : mixed
    {
        if ($name !== null)
        {
            return isset(self::$params[$name]) ? self::$params[$name] : null;
        }

        return self::$params;
    }

    public static function app(): void
    {
        if (settings::$logs == 1)
        {
            log::access();
        }

        require settings::$root."/app/root/controller.php";

        $path = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH);
        $path = urldecode($path ?: "/");

        if ($path == "/")
        {
            $controller = settings::$index;
        }
        else
        {
            $segments = array_values(array_filter(explode("/", $path), "strlen"));
            $controller = $segments[0] ?? settings::$index;
        }

        if (!self::is_valid_name($controller))
        {
            self::not_found();
            return;
        }

        $file = settings::$root."/app/controllers/".$controller.".php";

        if (is_file($file))
        {
            require $file;

            if (class_exists($controller))
            {
                call_user_func([new $controller, "main"]);
                return;
            }

            self::not_found();
            return;
        }

        if ($path == "/")
        {
            self::index();
            return;
        }

        self::not_found();
    }

    public static function is_valid_name(mixed $name): bool
    {
        return is_string($name) && preg_match('/^[a-zA-Z0-9_]+$/', $name);
    }

    /**
     * @param array<int,string> $param
     * @return void
     */
    public static function set(array $param = array()): void
    {
        unset($_GET);

        if (count($param) > 0)
        {
            foreach ($param as $value)
            {
                $x = explode("=", $value, 2);

                if (isset($x[0]) && $x[0] !== "")
                {
                    $_GET[$x[0]] = isset($x[1]) ? urldecode($x[1]) : "";
                }
            }
        }
    }

    public static function index(): void
    {
        echo file_get_contents(settings::$root."/system/templates/index.html");
    }

    public static function not_found(): void
    {
        http_response_code(404);

        $controller = settings::$not_found;

        if (self::is_valid_name($controller) && is_file(settings::$root."/app/controllers/".$controller.".php"))
        {
            require settings::$root."/app/controllers/".$controller.".php";

            if (class_exists($controller))
            {
                call_user_func([new $controller, "main"]);
                return;
            }
        }

        echo file_get_contents(settings::$root."/system/templates/404.html");
    }

}
