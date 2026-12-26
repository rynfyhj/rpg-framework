<?php

class init
{

    public function __construct()
    {
        self::directory_access();
    }

    /**
     * @return void
     */
    public static function directory_access() : void
    {
        $checks = array(
            settings::$root."/system/logs/access",
            settings::$root."/system/logs/error",
        );

        foreach ($checks as $dir)
        {
            if (!is_dir($dir))
            {
                @mkdir($dir, 0775, true);
            }

            if (!is_dir($dir) || !is_writable($dir))
            {
                if (PHP_SAPI === 'cli')
                {
                    continue;
                }

                $result = json_encode(
                    [
                        "status"  => "error",
                        "path"    => $dir,
                        "message" => "Directory is not writable!",
                    ],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                if (!headers_sent())
                {
                    header("Content-Type: application/json; charset=UTF-8");
                    http_response_code(500);
                }

                echo $result;
                exit;
            }
        }
    }

}
