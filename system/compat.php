<?php

/**
 * CI / Laravel alışkanlıkları için ince uyum katmanı.
 * Thin compatibility layer for CodeIgniter / Laravel conventions.
 */

class request
{

    /** @return string */
    public static function method() : string
    {
        return settings::$method;
    }

    /** @return string */
    public static function path() : string
    {
        return settings::$path;
    }

    /** @param string $method @return bool */
    public static function is(string $method) : bool
    {
        return strtoupper($method) === strtoupper(self::method());
    }

    /**
     * @param string|int|null $key
     * @param mixed $default
     * @return mixed
     */
    public static function input(string|int|null $key = null, mixed $default = null) : mixed
    {
        $data = array_merge($_GET, $_POST);

        if ($key === null)
        {
            return $data;
        }

        return $data[$key] ?? $default;
    }

    /** @param string|int $key @return bool */
    public static function has(string|int $key) : bool
    {
        return array_key_exists($key, array_merge($_GET, $_POST));
    }

    /** @return array<mixed,mixed> */
    public static function all() : array
    {
        return array_merge($_GET, $_POST);
    }

    /** @param string $name @return string|null */
    public static function header(string $name) : ?string
    {
        $key = "HTTP_".strtoupper(str_replace("-", "_", $name));
        $value = $_SERVER[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    /** @return string|null */
    public static function bearer() : ?string
    {
        $header = self::header("Authorization");

        if ($header !== null && preg_match("/^Bearer\\s+(.+)$/i", $header, $match) === 1)
        {
            return trim($match[1]);
        }

        return null;
    }

}

class response
{

    /** @param int $code @return void */
    public static function status(int $code) : void
    {
        if (!headers_sent())
        {
            http_response_code($code);
        }
    }

    /**
     * @param mixed $data
     * @param int $code
     * @return never
     */
    public static function json(mixed $data, int $code = 200) : never
    {
        self::status($code);

        if (!headers_sent())
        {
            header("Content-Type: application/json; charset=UTF-8");
        }

        echo json_encode($data, JSON_INVALID_UTF8_IGNORE);
        exit;
    }

    /**
     * @param string $body
     * @param int $code
     * @return never
     */
    public static function text(string $body, int $code = 200) : never
    {
        self::status($code);

        if (!headers_sent())
        {
            header("Content-Type: text/plain; charset=UTF-8");
        }

        echo $body;
        exit;
    }

}

class app
{

    /**
     * @param string $name
     * @param mixed $default
     * @return mixed
     */
    public static function config(string $name, mixed $default = null) : mixed
    {
        if (property_exists(config::class, $name))
        {
            /** @var mixed $value */
            $value = config::$$name;

            return $value;
        }

        if (property_exists(settings::class, $name))
        {
            /** @var mixed $value */
            $value = settings::$$name;

            return $value;
        }

        return $default;
    }

    /**
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function env(string $key, mixed $default = null) : mixed
    {
        $value = getenv($key);

        if ($value === false || $value === "")
        {
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
        }

        if (!is_string($value))
        {
            return $default;
        }

        return match (strtolower($value))
        {
            "true", "(true)"  => true,
            "false", "(false)" => false,
            "null"            => null,
            default           => is_numeric($value) ? $value + 0 : $value,
        };
    }

    /** @return driver */
    public static function db() : driver
    {
        return driver::instance();
    }

    /**
     * @param string $name
     * @return object|null
     */
    public static function make(string $name) : ?object
    {
        return rpg::model($name) ?? rpg::module($name);
    }

}
