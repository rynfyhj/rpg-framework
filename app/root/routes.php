<?php

/**
 * Açık rota tanımları (CI kolaylığı + Laravel stili).
 * Explicit route definitions (CodeIgniter simplicity + Laravel style).
 *
 * Örnekler / Examples:
 *   routes::get("/about", "about@main");
 *   routes::get("/user/{id}", function ($id) { echo $id; });
 *   routes::post("/login", "auth@login");
 *
 * Tanımlanmayan adresler otomatik controller eşlemesine düşer.
 * Undefined paths fall back to automatic controller mapping.
 */
class routes
{

    /** @var array<string,array<int,array{pattern:string,params:array<int,string>,target:string|callable}>> */
    public static array $map = [];

    /** @var array<string,mixed> */
    public static array $params = [];

    /**
     * @param string $uri
     * @param string|callable $target
     * @return void
     */
    public static function get(string $uri, string|callable $target) : void
    {
        self::add("GET", $uri, $target);
    }

    /**
     * @param string $uri
     * @param string|callable $target
     * @return void
     */
    public static function post(string $uri, string|callable $target) : void
    {
        self::add("POST", $uri, $target);
    }

    /**
     * @param string $uri
     * @param string|callable $target
     * @return void
     */
    public static function any(string $uri, string|callable $target) : void
    {
        self::add("GET", $uri, $target);
        self::add("POST", $uri, $target);
    }

    /**
     * @param string $method
     * @param string $uri
     * @param string|callable $target
     * @return void
     */
    public static function add(string $method, string $uri, string|callable $target) : void
    {
        $uri     = "/".trim($uri, "/");
        $params  = [];
        $pattern = [];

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

        self::$map[strtoupper($method)][] = [
            "pattern" => "#^".implode("/", $pattern)."$#D",
            "params"  => $params,
            "target"  => $target,
        ];
    }

    /**
     * @param string $method
     * @param string $path
     * @return bool
     */
    public static function dispatch(string $method, string $path) : bool
    {
        $path = "/".trim($path, "/");
        $list = self::$map[strtoupper($method)] ?? [];

        foreach ($list as $route)
        {
            $matches = [];

            if (preg_match($route["pattern"], $path, $matches) !== 1)
            {
                continue;
            }

            self::$params = [];

            foreach ($route["params"] as $i => $name)
            {
                $value = urldecode((string)($matches[$i + 1] ?? ""));
                self::$params[$name] = $value;
                $_GET[$name] = $_GET[$name] ?? $value;
            }

            $target = $route["target"];

            if (is_string($target))
            {
                $parts = explode("@", $target, 2);
                $class = $parts[0];
                $action = $parts[1] ?? "main";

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

                if (!is_callable([$controller, $action]))
                {
                    continue;
                }

                call_user_func([$controller, $action]);

                return true;
            }

            call_user_func($target, ...array_values(self::$params));

            return true;
        }

        return false;
    }

    /**
     * @param string|null $name
     * @return mixed
     */
    public static function param(?string $name = null) : mixed
    {
        if ($name !== null)
        {
            return self::$params[$name] ?? null;
        }

        return self::$params;
    }

}
