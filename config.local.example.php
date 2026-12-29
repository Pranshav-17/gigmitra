<?php
// ============================================================
// Private settings for ONE computer. Copy this file, name the copy
// config.local.php, and put your own values in the copy.
// config.local.php is listed in .gitignore, so it is never uploaded to GitHub.
// ============================================================

// Razorpay TEST keys (free, no real money):
// dashboard.razorpay.com -> switch to Test Mode -> Account & Settings -> API Keys -> Generate Key.
// Paste them between the quotes. While they stay as below, the site runs in demo mode.
define('LOCAL_RZP_KEY_ID', 'YOUR_KEY_ID');          // looks like rzp_test_xxxxxxxxxxxxxx
define('LOCAL_RZP_KEY_SECRET', 'YOUR_KEY_SECRET');

// Optional: only if you set up a webhook in the Razorpay dashboard (same secret there and here).
define('LOCAL_RZP_WEBHOOK_SECRET', '');
