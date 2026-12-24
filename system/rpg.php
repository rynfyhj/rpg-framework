<?php

class rpg
{

    /**
     * @param string $name
     * @param array<string,mixed>|object|null $data
     * @return void
     */
    public static function view(string $name, array|object|null $data = null) : void
    {
        $php = self::safe_path(settings::$root."/app/views", $name, ".php");

        if ($php !== null)
        {
            $render = static function (string $__file, array|object|null $__data) : void
            {
                if (is_array($__data) || is_object($__data))
                {
                    extract((array)$__data, EXTR_SKIP);
                }

                require $__file;
            };

            $render($php, $data);
            return;
        }

        $html = self::safe_path(settings::$root."/app/views", $name, ".html");

        if ($html !== null)
        {
            self::render($html, $data);
        }
    }

    /**
     * Sistem şablonlarını (`system/templates/`) aynı yer tutucu kurallarıyla basar.
     * Renders system templates with the same placeholder rules.
     *
     * @param string $name
     * @param array<string,mixed>|object|null $data
     * @return void
     */
    public static function template(string $name, array|object|null $data = null) : void
    {
        $path = self::safe_path(settings::$root."/system/templates", $name, ".html");

        if ($path !== null)
        {
            self::render($path, $data);
        }
    }

    /**
     * @param string $name
     * @return object|null
     */
    public static function model(string $name) : ?object
    {
        $path = self::safe_class_path(settings::$root."/app/models", $name);

        if ($path === null)
        {
            return null;
        }

        require_once $path;

        return class_exists($name, false) ? new $name : null;
    }

    /**
     * @param string $name
     * @return object|null
     */
    public static function module(string $name) : ?object
    {
        $path = self::safe_class_path(settings::$root."/system/modules", $name);

        if ($path === null)
        {
            return null;
        }

        require_once $path;

        return class_exists($name, false) ? new $name : null;
    }

    /**
     * @param string $dir
     * @param string $script
     * @return void
     */
    public static function controller(string $dir, string $script) : void
    {
        if (!self::valid_segment($dir))
        {
            route::not_found();
            return;
        }

        $path = self::safe_class_path(settings::$root."/app/controllers/".$dir, $script);

        if ($path === null)
        {
            route::not_found();
            return;
        }

        require_once $path;

        if (!class_exists($script, false))
        {
            route::not_found();
            return;
        }

        $controller = new $script;

        if (is_callable([$controller, "main"]))
        {
            call_user_func([$controller, "main"]);
        }
        else
        {
            route::not_found();
        }
    }

    /** JSON hata yanıtı gerektiren istek mi? / Is this an API request? */
    public static function is_api() : bool
    {
        $accept = $_SERVER["HTTP_ACCEPT"] ?? "";
        $accept = is_string($accept) ? strtolower($accept) : "";

        return str_contains($accept, "application/json")
            || str_starts_with(settings::$path, "/api")
            || rpg::get("format") === "json";
    }

    /**
     * @param string $url
     * @param int $wait
     * @return never
     */
    public static function redirect(string $url, int $wait = 0) : never
    {
        $url = str_replace(["\r", "\n"], "", $url);

        if ($wait != 0)
        {
            header("Refresh: ".$wait."; url=".$url);
        }
        else
        {
            header("Location: ".$url);
        }

        exit;
    }

    /**
     * @param mixed $data
     * @return never
     */
    public static function dump(mixed $data) : never
    {
        header("Content-Type: text/plain; charset=UTF-8");
        print_r($data);
        die();
    }

    /**
     * @param int $no
     * @return string|null
     */
    public static function segment(int $no) : ?string
    {
        if ($no < 0)
        {
            return null;
        }

        $uri = explode("/", settings::$path);

        return $uri[$no] ?? null;
    }

    /**
     * Dil dosyasını yükler, lang butonlarını üretir.
     * Loads the JSON language file and builds the language switch buttons.
     *
     * @param string|null $code
     * @return \stdClass
     */
    public static function language(?string $code = null) : stdClass
    {
        $requested = $code ?? self::get("lang");
        $code = is_string($requested) && preg_match("/^[a-z]{2}$/D", $requested) === 1
            ? $requested
            : settings::$lang_code;

        $file = settings::$root."/app/lang/".$code.".json";

        if (!is_file($file))
        {
            $code = settings::$lang_code;
            $file = settings::$root."/app/lang/".$code.".json";
        }

        $messages = is_file($file) ? json_decode((string)@file_get_contents($file), true) : null;

        $data = new stdClass;
        $data->lang_code = $code;
        $data->lang      = is_array($messages) ? (object)$messages : new stdClass;

        $buttons = [];

        foreach (["tr", "en"] as $language)
        {
            $url   = security::escape_html(self::lang_url($language));
            $class = $language === $code ? " class=\"active\"" : "";
            $buttons[] = "<a href=\"".$url."\"".$class.">".strtoupper($language)."</a>";
        }

        $data->lang_switch = implode(" ", $buttons);

        return $data;
    }

    /**
     * Mevcut URL'de dil parametresini değiştirir (lang butonları için).
     * Returns the current URL with the language query parameter replaced.
     *
     * @param string $code
     * @return string
     */
    public static function lang_url(string $code) : string
    {
        $query = [];
        parse_str(settings::$query, $query);
        $query["lang"] = $code;

        return settings::$path."?".http_build_query($query);
    }

    /**
     * @param string|int|null $name
     * @return mixed
     */
    public static function get(string|int|null $name = null) : mixed
    {
        if ($name !== null)
        {
            return $_GET[$name] ?? null;
        }

        return $_GET;
    }

    /**
     * @param string|int|null $name
     * @return mixed
     */
    public static function post(string|int|null $name = null) : mixed
    {
        if ($name !== null)
        {
            return $_POST[$name] ?? null;
        }

        return $_POST;
    }

    /**
     * @param string|int|null $name
     * @return mixed
     */
    public static function file(string|int|null $name = null) : mixed
    {
        if ($name !== null)
        {
            return $_FILES[$name] ?? null;
        }

        return $_FILES;
    }

    /**
     * @param string|int|null $name
     * @return mixed
     */
    public static function cookie(string|int|null $name = null) : mixed
    {
        if ($name !== null)
        {
            return $_COOKIE[$name] ?? null;
        }

        return $_COOKIE;
    }

    /**
     * HTML şablonunu tek geçişte işler: `{{key}}` kaçırır, `{{{key}}}` / `{{ key|raw }}` ham basar.
     *
     * @param string $file
     * @param array<string,mixed>|object|null $data
     * @return void
     */
    private static function render(string $file, array|object|null $data) : void
    {
        $content = @file_get_contents($file);

        if ($content === false)
        {
            return;
        }

        if ($data === null)
        {
            echo $content;
            return;
        }

        $values = self::flatten($data);

        echo preg_replace_callback
        (
            "/\{\{\{\s*([a-zA-Z0-9_]+)\s*\}\}\}|\{\{\s*([a-zA-Z0-9_]+)(\s*\|\s*raw)?\s*\}\}/",
            static function (array $match) use ($values) : string
            {
                if (($match[1] ?? "") !== "")
                {
                    return $values[$match[1]] ?? $match[0];
                }

                $key = $match[2] ?? "";

                if (!array_key_exists($key, $values))
                {
                    return $match[0];
                }

                $value = $values[$key];

                return ($match[3] ?? "") !== "" ? $value : self::escape($value);
            },
            $content
        );
    }

    /**
     * @param string $segment
     * @return bool
     */
    private static function valid_segment(string $segment) : bool
    {
        return preg_match("/^[a-zA-Z0-9_-]+$/D", $segment) === 1;
    }

    /**
     * @param string $base
     * @param string $name
     * @param string $ext
     * @return string|null
     */
    private static function safe_path(string $base, string $name, string $ext) : ?string
    {
        $name = (string)$name;

        if ($name === "" || $name[0] === "/")
        {
            return null;
        }

        foreach (explode("/", $name) as $segment)
        {
            if (!self::valid_segment($segment))
            {
                return null;
            }
        }

        $path = $base."/".$name.$ext;

        return is_file($path) ? $path : null;
    }

    /**
     * @param string $base
     * @param string $name
     * @return string|null
     */
    private static function safe_class_path(string $base, string $name) : ?string
    {
        if (preg_match("/^[a-zA-Z_][a-zA-Z0-9_]*$/D", $name) !== 1)
        {
            return null;
        }

        $path = $base."/".$name.".php";

        return is_file($path) ? $path : null;
    }

    /**
     * @param array<mixed,mixed>|object $data
     * @return array<string,string>
     */
    private static function flatten(array|object $data) : array
    {
        $values = [];

        foreach ((array)$data as $key => $value)
        {
            if (is_array($value) || ($value instanceof stdClass))
            {
                $values = array_merge($values, self::flatten((array)$value));
            }
            else
            {
                $values[(string)$key] = self::stringify($value);
            }
        }

        return $values;
    }

    /**
     * @param mixed $value
     * @return string
     */
    private static function stringify(mixed $value) : string
    {
        if (is_string($value))
        {
            return $value;
        }

        if (is_scalar($value))
        {
            return (string)$value;
        }

        if (is_object($value) && method_exists($value, "__toString"))
        {
            return (string)$value;
        }

        return "";
    }

    /**
     * @param mixed $value
     * @return string
     */
    private static function escape(mixed $value) : string
    {
        return security::escape_html($value);
    }

}
