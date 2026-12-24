<?php

class log
{

    /**
     * @param \Throwable $e
     * @return void
     */
    public static function error_response(Throwable $e) : void
    {
        $error = [
            "Line" => $e->getLine(),
            "Status" => get_class($e),
            "File" => $e->getFile(),
            "Message" => $e->getMessage(),
            "Stack Trace" => explode("\n", $e->getTraceAsString())
        ];

        $json = json_encode($error, JSON_INVALID_UTF8_IGNORE);

        if (settings::$logs == 1)
        {
            @file_put_contents
            (
                settings::$root."/system/logs/error/".settings::$date.".json",
                $json."\n", FILE_APPEND | LOCK_EX
            );
        }

        if (!headers_sent())
        {
            http_response_code(500);
        }

        if (class_exists("rpg", false) && rpg::is_api())
        {
            if (!headers_sent())
            {
                header("Content-Type: application/json");
            }

            echo settings::$debug ? $json : json_encode(["status" => "error", "message" => "Internal Server Error"]);
            return;
        }

        if (class_exists("rpg", false) && is_file(settings::$root."/system/templates/500.html"))
        {
            $data = rpg::language();
            $data->error_detail = settings::$debug
                ? $e->getMessage()." (".$e->getFile().":".$e->getLine().")"
                : "";

            rpg::template("500", $data);
            return;
        }

        if (settings::$debug)
        {
            echo $json;
        }
        else
        {
            echo json_encode(["status" => "error", "message" => "Internal Server Error"]);
        }
    }

    /** @return string */
    public static function request() : string
    {
        $request = new stdClass;

        $request->status    = http_response_code() ?: settings::$status;
        $request->time      = settings::$time;
        $request->date      = settings::$date;
        $request->ip        = settings::$ip;
        $request->host      = settings::$scheme."://".settings::$host;
        $request->request   = settings::$method." ".settings::$uri." ".settings::$protocol;
        $request->useragent = settings::$ua;

        return json_encode($request, JSON_INVALID_UTF8_IGNORE) ?: "{}";
    }

    /** @return int|false */
    public static function access() : int|false
    {
        return @file_put_contents
        (
            settings::$root."/system/logs/access/".settings::$date.".json",
            self::request()."\n", FILE_APPEND | LOCK_EX
        );
    }

    /**
     * @param int $line
     * @param int $return
     * @return string|\stdClass
     */
    public static function access_logs(int $line = 10, int $return = 0) : string|stdClass
    {
        return self::read("access", $line, $return);
    }

    /**
     * @param int $line
     * @param int $return
     * @return string|\stdClass
     */
    public static function error_logs(int $line = 10, int $return = 0) : string|stdClass
    {
        return self::read("error", $line, $return);
    }

    /**
     * @param string $type
     * @param int $line
     * @param int $return
     * @return string|\stdClass
     */
    private static function read(string $type, int $line, int $return) : string|stdClass
    {
        $log_path = settings::$root."/system/logs/".$type."/".settings::$date.".json";

        $entries = [];
        $line = max(0, (int)$line);

        if ($line > 0 && is_file($log_path))
        {
            $content = @file_get_contents($log_path);

            if ($content !== false)
            {
                foreach (array_reverse(explode("\n", $content)) as $row)
                {
                    $row = trim($row);

                    if ($row !== "" && json_decode($row) !== null)
                    {
                        $entries[] = $row;

                        if (count($entries) >= $line)
                        {
                            break;
                        }
                    }
                }
            }
        }

        $json = "[".implode(",", $entries)."]";

        if ($return == 1)
        {
            return self::obj(json_decode($json));
        }

        if (!headers_sent())
        {
            header("Content-Type: application/json");
        }

        return $json;
    }

    /**
     * @param mixed $array
     * @return \stdClass
     */
    public static function obj(mixed $array) : stdClass
    {
        $data = new stdClass;
        $super = "_";

        if (!is_array($array) && !is_object($array))
        {
            return $data;
        }

        foreach ((array)$array as $key => $val)
        {
            $key = $super.$key;
            $data->$key = $val;
        }

        return $data;
    }

}
