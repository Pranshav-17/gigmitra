<?php
require_once "config.php";
require_once "includes/functions.php";

// Wiping the session array logs the user out; destroying the session
// also removes it server-side so the old session id can't be reused.
$_SESSION = [];
session_destroy();
redirect("index.php");
