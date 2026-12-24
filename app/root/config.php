<?php

/**
 * Uygulama ve veritabanı yapılandırması.
 * Application and database configuration.
 */
abstract class config extends settings
{

    /** @var string mysql | pgsql | sqlite */
    public static string $driver    = "mysql";

    /** @var string */
    public static string $db_host   = "localhost";

    /** @var int */
    public static int    $db_port   = 3306;

    /** @var string */
    public static string $db_user   = "";

    /** @var string */
    public static string $db_pass   = "";

    /** @var string Veritabanı adı veya SQLite dosya yolu / :memory: */
    public static string $db_name   = "";

    /** @var string */
    public static string $db_charset = "utf8mb4";

    /** @var string Boşsa sürücüye göre DSN üretilir */
    public static string $dsn       = "";

    /** @var array<int,mixed> Ek PDO seçenekleri */
    public static array  $options   = [];

    /**
     * Ortam değişkenlerinden yapılandırmayı geçersiz kılınabilir kılar.
     * Environment variables override static defaults.
     *
     * @return void
     */
    public static function load() : void
    {
        $env = [
            "RPG_DB_DRIVER"  => "driver",
            "RPG_DB_HOST"    => "db_host",
            "RPG_DB_PORT"    => "db_port",
            "RPG_DB_USER"    => "db_user",
            "RPG_DB_PASS"    => "db_pass",
            "RPG_DB_NAME"    => "db_name",
            "RPG_DB_CHARSET" => "db_charset",
            "RPG_DB_DSN"     => "dsn",
        ];

        foreach ($env as $key => $property)
        {
            $value = getenv($key);

            if ($value !== false && $value !== "")
            {
                self::$$property = $property === "db_port" ? (int)$value : $value;
            }
        }
    }

}
