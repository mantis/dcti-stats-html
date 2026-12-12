<?php
include "error.php";

define('MAX_OLD_TEAM_ID', 28999); // Used to handle team IDs that have been re-numbered. Set to 28889 for d.net.
define('MAX_PASS_LEN',8); // Used to define the legacy password length for teams/participants

// Classes live in ../lib, one per file, named after the lowercase class name (Participant -> lib/participant.php).
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/../lib/' . strtolower($class) . '.php';
    if (is_file($file)) require_once $file;
});
require "config.inc";
include "modules.php";