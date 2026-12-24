<?php

class route
{

    /** @return void */
    public static function app() : void
    {
        if (settings::$logs == 1)
        {
            register_shutdown_function([__CLASS__, "log_access"]);
        }

        require_once settings::$root."/app/root/controller.php";

        self::set_from_query(settings::$query);

        $routes_file = settings::$root."/app/root/routes.php";

        if (is_file($routes_file))
        {
            require_once $routes_file;

            if (class_exists("routes", false) && routes::dispatch(settings::$method, settings::$path))
            {
                return;
            }
        }

        $url = explode("/", settings::$path);
        $name = $url[1] ?? "";

        if (self::valid_name($name) && self::has_controller($name))
        {
            self::dispatch($name);
            return;
        }

        if (settings::$path === "/" || settings::$path === "")
        {
            if (self::valid_name(settings::$index) && self::has_controller(settings::$index))
            {
                self::dispatch(settings::$index);
                return;
            }

            self::index();
            return;
        }

        self::not_found();
    }

    /**
     * @param array<int,string>|string $param
     * @return void
     */
    public static function set(array|string $param = array()) : void
    {
        $query = is_array($param) ? implode("&", $param) : (string)$param;

        self::set_from_query($query);
    }

    /**
     * @param string $query
     * @return void
     */
    public static function set_from_query(string $query) : void
    {
        $parsed = [];

        parse_str((string)$query, $parsed);

        $_GET = $parsed;
    }

    /** @return void */
    public static function index() : void
    {
        rpg::template("index", rpg::language());
    }

    /** @return void */
    public static function not_found() : void
    {
        if (!headers_sent())
        {
            http_response_code(404);
        }

        if (rpg::is_api())
        {
            header("Content-Type: application/json");
            echo json_encode(["status" => 404, "message" => "Not Found"]);
            return;
        }

        $name = settings::$not_found;

        if (self::valid_name($name) && self::has_controller($name))
        {
            require_once settings::$root."/app/controllers/".$name.".php";

            $controller = new $name;

            if (is_callable([$controller, "main"]))
            {
                call_user_func([$controller, "main"]);
                return;
            }
        }

        rpg::template("404", rpg::language());
    }

    /** @return void */
    public static function log_access() : void
    {
        log::access();
    }

    /**
     * @param mixed $name
     * @return bool
     */
    private static function valid_name(mixed $name) : bool
    {
        return is_string($name) && preg_match("/^[a-zA-Z_][a-zA-Z0-9_]*$/D", $name) === 1;
    }

    /**
     * @param string $name
     * @return bool
     */
    private static function has_controller(string $name) : bool
    {
        return is_file(settings::$root."/app/controllers/".$name.".php");
    }

    /**
     * @param string $name
     * @return void
     */
    private static function dispatch(string $name) : void
    {
        require_once settings::$root."/app/controllers/".$name.".php";

        $controller = new $name;

        if (!is_callable([$controller, "main"]))
        {
            self::not_found();
            return;
        }

        call_user_func([$controller, "main"]);
    }

}
