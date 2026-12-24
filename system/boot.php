<?php

if (is_file(__DIR__."/../vendor/autoload.php"))
{
    require_once __DIR__."/../vendor/autoload.php";
}

require_once __DIR__."/settings.php";
require_once __DIR__."/security.php";
require_once __DIR__."/route.php";
require_once __DIR__."/init.php";
require_once __DIR__."/log.php";

$settings = new settings;
$security = new security;
$route    = new route;
$init     = new init;
$log      = new log;

// Config
require_once settings::$root."/app/root/config.php";

// Database
require_once __DIR__."/database/driver.php";
require_once __DIR__."/database/model.php";

// Framework
require_once __DIR__."/rpg.php";
require_once __DIR__."/compat.php";
