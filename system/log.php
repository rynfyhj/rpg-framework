<?php

class log
{

    /**
     * @param Throwable $e
     * @return int|false
     */
    public static function error_response(Throwable $e): int|false
    {
        $error = [
            "Status"      => "Error",
            "File"        => $e->getFile(),
            "Line"        => $e->getLine(),
            "Message"     => $e->getMessage(),
            "Stack Trace" => explode("\n", $e->getTraceAsString())
        ];

        $json = json_encode($error, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (!headers_sent())
        {
            header("Content-Type: application/json; charset=UTF-8");
            http_response_code(500);
        }

        echo $json;

        if (settings::$logs == 1)
        {
            $path = settings::$root."/system/logs/error/".settings::$date.".json";
            $dir = dirname($path);

            if (!is_dir($dir))
            {
                mkdir($dir, 0775, true);
            }

            return file_put_contents($path, $json."\n", FILE_APPEND | LOCK_EX);
        }

        return false;
    }

    /**
     * @return string
     */
    public static function request(): string
    {
        $request = new stdClass;
        $request->time      = settings::$time;
        $request->protocol  = settings::$protocol;
        $request->method    = settings::$method;
        $request->host      = settings::$host;
        $request->port      = settings::$port;
        $request->path      = settings::$uri;
        $request->request   = settings::$method." ".settings::$uri." ".settings::$protocol;
        $request->useragent = settings::$ua;

        return (string) json_encode($request, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_IGNORE);
    }

    /**
     * @return int|false
     */
    public static function access(): int|false
    {
        $path = settings::$root."/system/logs/access/".settings::$date.".json";
        $dir = dirname($path);

        if (!is_dir($dir))
        {
            mkdir($dir, 0775, true);
        }

        return file_put_contents($path, self::request()."\n", FILE_APPEND | LOCK_EX);
    }

    /**
     * @param int $line
     * @param int $return
     * @return mixed
     */
    public static function access_logs(int $line = 10, int $return = 0): mixed
    {
        $path = settings::$root."/system/logs/access/".settings::$date.".json";

        if (!is_file($path))
        {
            $access_logs = "[]";
        }
        else
        {
            $log = file_get_contents($path);
            $parse = array_reverse(explode("\n", (string) $log));
            $build = implode(",", array_slice($parse, 1, $line));
            $access_logs = "[".ltrim($build, ",")."]";
        }

        if ($return == 1)
        {
            return self::obj(json_decode($access_logs));
        }

        header("Content-Type: application/json; charset=UTF-8");
        echo $access_logs;
        return null;
    }

    /**
     * @param int $line
     * @param int $return
     * @return mixed
     */
    public static function error_logs(int $line = 10, int $return = 0): mixed
    {
        $path = settings::$root."/system/logs/error/".settings::$date.".json";

        if (!is_file($path))
        {
            $error_logs = "[]";
        }
        else
        {
            $log = file_get_contents($path);
            $parse = array_reverse(explode("\n", (string) $log));
            $build = implode(",", array_slice($parse, 1, $line));
            $error_logs = "[".ltrim($build, ",")."]";
        }

        if ($return == 1)
        {
            return self::obj(json_decode($error_logs));
        }

        header("Content-Type: application/json; charset=UTF-8");
        echo $error_logs;
        return null;
    }

    /**
     * @param mixed $array
     * @return \stdClass
     */
    public static function obj(mixed $array): \stdClass
    {
        $data = new stdClass;
        $super = "_";

        if (!is_array($array))
        {
            return $data;
        }

        foreach ($array as $key => $val)
        {
            $key = $super.$key;
            $data->$key = $val;
        }

        return $data;
    }

}
