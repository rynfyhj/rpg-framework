<?php

/**
 * Route definitions.
 * Routes must come only from this file.
 */
class routes extends route {}

routes::get("/", settings::$index . "@main");
