<?php

class settings
{

    // Server
    public static $root;

    public static $method;

    public static $script;

    public static $scheme;

    public static $status;

    public static $cookie;

    public static $protocol;

    public static $host;

    public static $uri;

    public static $ip;

    public static $ua;

    // Datetime
    public static $date;

    public static $time;

    public static $today;

    public static $clock;

    // Constants
    public static $logs      = 0;

    private static $debug    = 0;

    private static $lang     = "tr_TR.UTF-8";

    private static $timezone = "Europe/Istanbul";

    // Defaults
    public static $index     = "index";

    public static $not_found = "not_found";

    public function __construct()
    {
        if (self::$debug == 1)
        {
            error_reporting(E_ALL);
            ini_set("display_errors", "1");
        }
        else
        {
            error_reporting(0);
            ini_set("display_errors", "0");
        }

        setlocale(LC_ALL, self::$lang);
        date_default_timezone_set(self::$timezone);

        self::server();
        self::datetime();
    }

    /**
     * @return void
     */
    private static function server(): void
    {
        self::$root = dirname(__DIR__);

        self::$method   = $_SERVER["REQUEST_METHOD"]   ?? "";
        self::$script   = $_SERVER["SCRIPT_NAME"]     ?? "";
        self::$scheme   = $_SERVER["REQUEST_SCHEME"]   ?? "http";
        self::$status   = $_SERVER["REDIRECT_STATUS"]  ?? 200;
        self::$protocol = $_SERVER["SERVER_PROTOCOL"]  ?? "HTTP/1.1";
        self::$host     = $_SERVER["HTTP_HOST"]       ?? "localhost";

        $request_uri = $_SERVER["REQUEST_URI"] ?? "/";
        $path = parse_url($request_uri, PHP_URL_PATH);
        self::$uri = urldecode($path ?: "/");

        self::$ip = $_SERVER["REMOTE_ADDR"]      ?? "";
        self::$ua = $_SERVER["HTTP_USER_AGENT"]   ?? "";

        if (isset($_SERVER["HTTP_COOKIE"]))
        {
            self::$cookie = $_SERVER["HTTP_COOKIE"];
        }
        else
        {
            self::$cookie = null;
        }
    }

    /**
     * @return void
     */
    private static function datetime(): void
    {
        self::$date  = date("Y-m-d");
        self::$time  = date("H:i:s");

        self::$today = date("j F Y, l");
        self::$clock = date("H:i");
    }

}
