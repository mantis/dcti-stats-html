<?php
include "error.php";

define('MAX_OLD_TEAM_ID', 28999); // Used to handle team IDs that have been re-numbered. Set to 28889 for d.net.
define('MAX_PASS_LEN',8); // Used to define the legacy password length for teams/participants

// Look up lowercase filenames in lib, then lib/traits.
spl_autoload_register(function ($class) {
    $name = strtolower($class) . '.php';
    $file = __DIR__ . '/../lib/' . $name;
    if (!is_file($file)) $file = __DIR__ . '/../lib/traits/' . $name;
    if (is_file($file)) require_once $file;
});
require "config.inc";
include "modules.php";