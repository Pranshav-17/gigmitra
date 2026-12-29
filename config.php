<?php
// ============================================================
// config.php — database connection and site settings.
//
// Every value can be overridden with an environment variable (or a
// config.local.php file next to this one) so that real passwords and
// payment keys never have to be written into the code. The defaults
// below are the XAMPP development defaults (user "root", no password).
// ============================================================

// Optional private overrides, kept out of version control / the public repo.
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';

function env_or($name, $default) {
    $v = getenv($name);
    return ($v === false || $v === '') ? $default : $v;
}

// Production switch: APP_ENV=production hides PHP errors from visitors and writes them to logs/error.log.
define("APP_ENV", env_or('GM_ENV', defined('LOCAL_APP_ENV') ? LOCAL_APP_ENV : 'development'));
ini_set('display_errors', APP_ENV === 'production' ? '0' : '1');
ini_set('log_errors', '1');
if (!is_dir(__DIR__ . '/logs')) @mkdir(__DIR__ . '/logs', 0775, true);
ini_set('error_log', __DIR__ . '/logs/error.log');
date_default_timezone_set('Asia/Kolkata');

$DB_HOST = env_or('GM_DB_HOST', defined('LOCAL_DB_HOST') ? LOCAL_DB_HOST : "localhost");
$DB_USER = env_or('GM_DB_USER', defined('LOCAL_DB_USER') ? LOCAL_DB_USER : "root");
$DB_PASS = env_or('GM_DB_PASS', defined('LOCAL_DB_PASS') ? LOCAL_DB_PASS : "");
$DB_NAME = env_or('GM_DB_NAME', defined('LOCAL_DB_NAME') ? LOCAL_DB_NAME : "gigmitra");

// mysqli is PHP's built-in way to talk to a MySQL/MariaDB database.
// We open ONE connection here, and every other page includes this
// file to reuse it via the $conn variable.
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_error) {
    error_log("DB connection failed: " . $conn->connect_error);           // details go to the log, not to the visitor
    http_response_code(503);
    die("<!DOCTYPE html><meta charset='utf-8'><body style='font-family:sans-serif;max-width:560px;margin:60px auto;padding:0 16px'><h1>We'll be right back</h1><p>GigMitra can't reach its database right now. Please try again in a few minutes.</p></body>");
}
$conn->set_charset("utf8mb4");

// Platform commission percentage, same idea as Fiverr/Urban Company
// taking a cut of every order. Change this one number and every
// price calculation in the app updates with it.
define("COMMISSION_PERCENT", 18);

// Show one-click demo accounts on the login pages. Automatically off in production.
define("DEMO_MODE", APP_ENV !== 'production');

// ------------------------------------------------------------
// Razorpay keys. Get TEST keys free from dashboard.razorpay.com
// (Settings -> API Keys). Test keys start with "rzp_test_".
// While these are left as the placeholders below, the site runs in
// DEMO mode: the pay button simulates a successful payment so the
// whole flow can be shown without an internet connection or account.
// NEVER put the secret in JavaScript or commit it to a public repo.
// Put your keys in config.local.php (copy config.local.example.php), which is
// never uploaded to GitHub, or set GM_RZP_KEY_ID / GM_RZP_KEY_SECRET /
// GM_RZP_WEBHOOK_SECRET as environment variables.
// ------------------------------------------------------------
define("RAZORPAY_KEY_ID", trim(env_or('GM_RZP_KEY_ID', defined('LOCAL_RZP_KEY_ID') ? LOCAL_RZP_KEY_ID : "YOUR_KEY_ID")));
define("RAZORPAY_KEY_SECRET", trim(env_or('GM_RZP_KEY_SECRET', defined('LOCAL_RZP_KEY_SECRET') ? LOCAL_RZP_KEY_SECRET : "YOUR_KEY_SECRET")));
define("RAZORPAY_WEBHOOK_SECRET", trim(env_or('GM_RZP_WEBHOOK_SECRET', defined('LOCAL_RZP_WEBHOOK_SECRET') ? LOCAL_RZP_WEBHOOK_SECRET : "")));   // set the same value in Razorpay Dashboard -> Webhooks
define("RAZORPAY_DEMO_MODE", RAZORPAY_KEY_ID === "YOUR_KEY_ID" || RAZORPAY_KEY_SECRET === "YOUR_KEY_SECRET");

// Safety net: a live site must never fall back to fake payments.
if (APP_ENV === 'production' && RAZORPAY_DEMO_MODE) {
    error_log("GigMitra: production mode is on but Razorpay keys are not configured.");
}
