<?php

class rpg
{

    /**
     * @param string $name
     * @param mixed $data
     * @return void
     */
    public static function view(string $name, mixed $data = null): void
    {
        if (is_file(settings::$root.'/app/views/'.$name.'.php'))
        {
            if (is_array($data))
            {
                extract($data, EXTR_SKIP);
            }
            else if (is_object($data))
            {
                extract(get_object_vars($data), EXTR_SKIP);
            }

            require settings::$root.'/app/views/'.$name.'.php';
        }
        else if (is_file(settings::$root."/app/views/".$name.".html") && (is_array($data) || is_object($data)))
        {
            $file = file_get_contents(settings::$root."/app/views/".$name.".html");

            foreach ($data as $content => $value)
            {
                if (is_array($value) || is_object($value))
                {
                    foreach ($value as $key => $val)
                    {
                        $file = str_replace("{{".$key."}}", (string) $val, $file);
                    }
                }
                else
                {
                    $file = str_replace("{{".$content."}}", (string) $value, $file);
                }
            }

            echo $file;
        }
        else if (is_file(settings::$root."/app/views/".$name.".html") && $data == null)
        {
            echo file_get_contents(settings::$root."/app/views/".$name.".html");
        }
    }

    /**
     * @param string $name
     * @return object|null
     */
    public static function model(string $name): ?object
    {
        if (!is_string($name) || !preg_match('/^[a-zA-Z0-9_]+$/', $name))
        {
            return null;
        }

        if (is_file(settings::$root.'/app/models/'.$name.'.php'))
        {
            require settings::$root.'/app/models/'.$name.'.php';
            return new $name;
        }

        return null;
    }

    /**
     * @param string $name
     * @return object|null
     */
    public static function module(string $name): ?object
    {
        if (!is_string($name) || !preg_match('/^[a-zA-Z0-9_]+$/', $name))
        {
            return null;
        }

        if (is_file(settings::$root.'/system/modules/'.$name.'.php'))
        {
            require settings::$root.'/system/modules/'.$name.'.php';
            return new $name;
        }

        return null;
    }

    /**
     * @param string $dir
     * @param string $script
     * @return void
     */
    public static function controller(string $dir, string $script): void
    {
        if (!is_string($dir) || !preg_match('/^[a-zA-Z0-9_]+$/', $dir))
        {
            route::not_found();
            return;
        }

        if (!is_string($script) || !preg_match('/^[a-zA-Z0-9_]+$/', $script))
        {
            route::not_found();
            return;
        }

        if (is_dir(settings::$root.'/app/controllers/'.$dir))
        {
            if (is_file(settings::$root.'/app/controllers/'.$dir.'/'.$script.'.php'))
            {
                require settings::$root.'/app/controllers/'.$dir.'/'.$script.'.php';

                if (class_exists($script))
                {
                    call_user_func([new $script, "main"]);
                    return;
                }
            }
        }

        route::not_found();
    }

    /**
     * @param string $url
     * @param int $wait
     * @return void
     */
    public static function redirect(string $url, int $wait = 0): void
    {
        if ($wait != 0)
        {
            header("Refresh: ".$wait."; url=".$url);
            exit;
        }

        header("Location: ".$url);
        exit;
    }

    /**
     * @param mixed $data
     * @return void
     */
    public static function dump(mixed $data): void
    {
        header("Content-Type: text/plain; charset=UTF-8");
        print_r($data);
        die();
    }

    /**
     * @param int $no
     * @return string|null
     */
    public static function segment(int $no): ?string
    {
        $path = parse_url(settings::$uri, PHP_URL_PATH);
        $path = $path ?: settings::$uri;
        $uri = array_values(array_filter(explode("/", (string) $path), "strlen"));

        if ($no > 0 && $no <= count($uri))
        {
            return $uri[$no - 1];
        }

        return null;
    }

    /**
     * @param string|null $name
     * @return mixed
     */
    public static function get(?string $name = null): mixed
    {
        if ($name != null)
        {
            return $_GET[$name] ?? null;
        }

        return $_GET;
    }

    /**
     * @param string|null $name
     * @return mixed
     */
    public static function post(?string $name = null): mixed
    {
        if ($name != null)
        {
            return $_POST[$name] ?? null;
        }

        return $_POST;
    }

    /**
     * @param string|null $name
     * @return mixed
     */
    public static function file(?string $name = null): mixed
    {
        if ($name != null)
        {
            return $_FILES[$name] ?? null;
        }

        return $_FILES;
    }

    /**
     * @param string|null $name
     * @return mixed
     */
    public static function cookie(?string $name = null): mixed
    {
        if ($name != null)
        {
            return $_COOKIE[$name] ?? null;
        }

        return $_COOKIE;
    }

}
