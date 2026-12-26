<?php

require __DIR__."/../system/boot.php";

/** @var route $route */
/** @var log $log */

ob_start();

try
{
    require_once settings::$root."/app/root/controller.php";

    $routes_file = settings::$root."/app/root/routes.php";
    $dispatched = false;
    if (is_file($routes_file))
    {
        require_once $routes_file;
        $dispatched = route::dispatch(settings::$method, settings::$uri);
    }

    if (!$dispatched)
    {
        $path = urldecode(parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH) ?: "/");
        $segments = array_values(array_filter(explode("/", $path), "strlen"));
        $name = ($path === "/" || $path === "") ? settings::$index : ($segments[0] ?? settings::$index);

        if (is_string($name) && preg_match('/^[a-zA-Z0-9_]+$/', $name) && is_file(settings::$root."/app/controllers/".$name.".php"))
        {
            require_once settings::$root."/app/controllers/".$name.".php";
            if (class_exists($name) && is_callable([new $name, "main"]))
            {
                call_user_func([new $name, "main"]);
                $dispatched = true;
            }
        }

        if (!$dispatched)
        {
            $route->not_found();
        }
    }

    echo ob_get_clean();
}
catch (Throwable $e)
{
    if (ob_get_level() > 0)
    {
        ob_end_clean();
    }

    $log->error_response($e);
}

if (ob_get_level() > 0)
{
    ob_end_flush();
}
