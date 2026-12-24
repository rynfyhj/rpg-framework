<?php

/**
 * Sunucu, zaman ve framework geneli varsayılan ayarlar.
 * Server, datetime and framework-wide defaults.
 */
class settings
{

    /** @var string */
    public static $root;

    /** @var string */
    public static $method;

    /** @var string */
    public static $script;

    /** @var string */
    public static $scheme;

    /** @var int */
    public static $status;

    /** @var string|null */
    public static $cookie;

    /** @var string */
    public static $protocol;

    /** @var string */
    public static $host;

    /** @var string */
    public static $uri;

    /** @var string */
    public static $path;

    /** @var string */
    public static $query;

    /** @var string */
    public static $ip;

    /** @var string */
    public static $ua;

    /** @var string */
    public static $date;

    /** @var string */
    public static $time;

    /** @var string */
    public static $today;

    /** @var string */
    public static $clock;

    /** @var int 0 = kapalı / off, 1 = açık / on */
    public static $logs      = 0;

    /** @var int 1 = geliştirme / development, 0 = üretim / production */
    public static $debug     = 1;

    /** @var string Site dili / Site language: "tr" veya "en" (tek satırda değişir) */
    public static string $lang_code = "tr";

    /** @var string */
    private static $lang     = "tr_TR.UTF-8";

    /** @var string */
    private static $timezone = "Europe/Istanbul";

    /** @var string */
    public static $index     = "index";

    /** @var string */
    public static $not_found = "not_found";

    public function __construct()
    {
        error_reporting(self::$debug ? E_ALL : (E_ALL & ~E_DEPRECATED & ~E_STRICT));
        ini_set("display_errors", (string)(int)self::$debug);
        ini_set("log_errors", "1");

        setlocale(LC_ALL, self::$lang);
        date_default_timezone_set(self::$timezone);

        self::server();
        self::datetime();
    }

    /** @return void */
    private static function server() : void
    {
        self::$root = dirname(__DIR__);

        self::$method   = self::server_string("REQUEST_METHOD", "CLI");
        self::$script   = self::server_string("SCRIPT_NAME", "");
        self::$scheme   = self::server_string("REQUEST_SCHEME", (self::server_string("HTTPS", "") !== "off" && self::server_string("HTTPS", "") !== "") ? "https" : "http");
        self::$status   = self::server_status();
        self::$protocol = self::server_string("SERVER_PROTOCOL", "HTTP/1.1");
        self::$host     = self::server_string("HTTP_HOST", "localhost");
        self::$uri      = self::server_string("REQUEST_URI", "/");
        self::$ip       = self::server_string("REMOTE_ADDR", "127.0.0.1");
        self::$ua       = self::server_string("HTTP_USER_AGENT", "");

        $parts = parse_url(self::$uri);

        self::$path  = is_array($parts) ? ($parts["path"] ?? "/") : "/";
        self::$query = is_array($parts) ? ($parts["query"] ?? "") : "";

        self::$cookie = self::server_string("HTTP_COOKIE", "");

        if (self::$cookie === "")
        {
            self::$cookie = null;
        }
    }

    /**
     * @param string $key
     * @param string $default
     * @return string
     */
    private static function server_string(string $key, string $default) : string
    {
        $value = $_SERVER[$key] ?? null;

        return is_string($value) ? $value : $default;
    }

    /** @return int */
    private static function server_status() : int
    {
        $value = $_SERVER["REDIRECT_STATUS"] ?? null;

        return is_numeric($value) ? (int)$value : 200;
    }

    /** @return void */
    private static function datetime() : void
    {
        self::$date  = date("Y-m-d");
        self::$time  = date("H:i:s");

        self::$today = date("j F Y, l");
        self::$clock = date("H:i");
    }

}
