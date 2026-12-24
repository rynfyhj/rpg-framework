<?php

class init
{

    public function __construct()
    {
        self::directory_access();
    }

    /** @return void */
    public static function directory_access() : void
    {
        $access_dir = settings::$root."/system/logs/access";
        $error_dir  = settings::$root."/system/logs/error";

        foreach ([$access_dir, $error_dir] as $dir)
        {
            if (!is_dir($dir))
            {
                @mkdir($dir, 0775, true);
            }
        }

        if (!is_writable($access_dir) || !is_writable($error_dir))
        {
            $result = json_encode
            ([
                "status"  => "error",
                "path"    => settings::$root."/system/logs",
                "message" => "Logs directory is not writable!"
            ]);

            if (!headers_sent())
            {
                header("Content-Type: application/json");
                http_response_code(500);
            }

            echo $result;
            die();
        }
    }

}
