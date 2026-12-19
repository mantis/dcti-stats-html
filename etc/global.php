<?php
include "error.php";

define('MAX_OLD_TEAM_ID', 28999); // Used to handle team IDs that have been re-numbered. Set to 28889 for d.net.
define('MAX_PASS_LEN',8); // Used to define the legacy password length for teams/participants

// Look up lowercase filenames in lib, lib/traits and lib/repositories.
spl_autoload_register(function ($class) {
    $name = strtolower($class) . '.php';
    foreach (['', 'traits/', 'repositories/'] as $directory) {
        $file = __DIR__ . '/../lib/' . $directory . $name;
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
require "config.inc";
include "modules.php";