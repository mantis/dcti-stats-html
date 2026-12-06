<?php
include "error.php";

// Classes live in ../lib, one per file, named after the lowercase class name (Participant -> lib/participant.php).
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/../lib/' . strtolower($class) . '.php';
    if (is_file($file)) require_once $file;
});
require "config.inc";
include "modules.php";