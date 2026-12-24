<?php

ob_start();

require_once __DIR__."/../system/boot.php";

try
{
    route::app();
    ob_end_flush();
}
catch (Throwable $e)
{
    if (ob_get_level() > 0)
    {
        ob_end_clean();
    }

    log::error_response($e);
}
