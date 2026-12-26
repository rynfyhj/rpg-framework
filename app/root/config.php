<?php

abstract class config extends settings
{

    // Database
    public static $driver    = "mysql"; // mysql | pgsql | sqlite

    public static $db_host   = "localhost";

    public static $db_port   = ""; // mysql: 3306, pgsql: 5432

    public static $db_user   = "";

    public static $db_pass   = "";

    public static $db_name   = "";

    public static $db_path   = ""; // sqlite: /absolute/path/to/database.sqlite

    public static $db_charset = "utf8mb4";

}
