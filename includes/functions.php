<?php
// ============================================================
// functions.php — small helper functions used on almost every
// page. Nothing fancy: plain functions, no classes, no "magic".
// ============================================================

// Session cookie hardening: not readable by JavaScript, not sent on cross-site requests,
// only over HTTPS when the site is served over HTTPS, and only ever created by the server.
$is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $is_https, 'httponly' => true, 'samesite' => 'Lax']);
ini_set('session.use_strict_mode', '1');
session_start(); // must run before any HTML output, on every page that needs login state

// Security headers sent on every page (clickjacking, MIME sniffing, referrer leaks, unwanted browser features).
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
if ($is_https) header("Strict-Transport-Security: max-age=31536000");

// Idle timeout: a logged-in session that has been silent for 2 hours is ended.
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > 7200) {
        $_SESSION = [];
        session_regenerate_id(true);
    } else {
        $_SESSION['last_seen'] = time();
    }
}

// Simple anti-spam throttle for public forms: returns true when the same visitor repeats the
// same action sooner than $seconds ago. (Stored in the session, so no extra table is needed.)
function too_fast($key, $seconds) {
    $now = time();
    if (isset($_SESSION['throttle'][$key]) && $now - $_SESSION['throttle'][$key] < $seconds) return true;
    $_SESSION['throttle'][$key] = $now;
    return false;
}

// ---------------------------------------------------------------
// CSRF protection. Every POST request must carry the secret token that was
// placed in the visitor's session. The token is added to every <form method="post">
// automatically (see the output filter below), so forms don't need to remember it.
// This stops other websites from tricking a logged-in user into submitting our forms.
// ---------------------------------------------------------------
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}
// The Razorpay webhook is called by Razorpay's servers (no browser session); it is protected by its own HMAC signature instead.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && basename($_SERVER['SCRIPT_NAME']) !== 'razorpay_webhook.php') {
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(403);
        die("<!DOCTYPE html><meta charset='utf-8'><body style='font-family:sans-serif;max-width:560px;margin:60px auto;padding:0 16px'><h1>Session expired</h1><p>Your form could not be verified (security token missing or expired). Please go back, refresh the page and try again.</p><p><a href='index.php'>Go home</a></p></body>");
    }
}
ob_start(function ($html) {
    if (stripos($html, '<form') === false) return $html;
    $field = '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
    return preg_replace('/(<form\b[^>]*\bmethod\s*=\s*["\']post["\'][^>]*>)/i', '$1' . $field, $html);
});

// Shortcut for escaping text before printing it into HTML.
// This stops someone typing "<script>...</script>" into a form
// field from actually running as code on your site.
function h($text) {
    return htmlspecialchars($text ?? "", ENT_QUOTES, "UTF-8");
}

// Returns the logged-in user's full row from the database, or
// null if nobody is logged in. We keep only the user's id in the
// session and look the rest up when we need it — that way, if an
// admin disables the account, the very next page load can catch it.
function current_user($conn) {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    return $user; // will be null if the account was deleted
}

// Sends the visitor to another page and stops the script.
// Used after logins, form submissions, etc. so the same form
// can't be resubmitted by refreshing the page.
function redirect($path) {
    header("Location: " . $path);
    exit();
}

// Stops the page unless someone is logged in.
function require_login($user) {
    if (!$user) {
        redirect("login.php");
    }
}

// Stops the page unless the logged-in user has one of the allowed roles.
// Example: require_role($user, ['provider']);
function require_role($user, $allowed_roles) {
    require_login($user);
    if (!in_array($user['role'], $allowed_roles)) {
        error_page(403, "No permission", "You don't have permission to view this page.");
    }
}

// A short flash message shown once on the next page (e.g. "Order booked!").
function set_flash($message, $type = "success") {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Works out how much of a price is platform commission vs.
// provider payout, using the COMMISSION_PERCENT set in config.php.
function calculate_commission($price) {
    global $conn;
    return (int) round($price * (float) setting($conn, 'commission_percent', COMMISSION_PERCENT) / 100);
}

// ============================================================
// Validation helpers — each returns an error string, or "" if
// the value is fine. Keeping them here means register_customer.php
// and register_provider.php both check things the exact same way,
// instead of two copies of validation logic drifting apart.
// ============================================================

function validate_name($name) {
    if (strlen(trim($name)) < 2) {
        return "Please enter your full name.";
    }
    return "";
}

function validate_email_format($email) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Please enter a valid email address.";
    }
    return "";
}

// Exactly 10 digits, nothing else (no spaces, no +91, no dashes).
// This matches the CHECK constraint on the phone column in the
// database, so the same rule is enforced in two places: a friendly
// PHP error message first, and the database as a hard backstop.
function validate_phone($phone) {
    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        return "Phone number must be exactly 10 digits.";
    }
    return "";
}

function validate_password($password) {
    if (strlen($password) < 8) {
        return "Password must be at least 8 characters.";
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return "Password must contain at least one letter and one number.";
    }
    return "";
}

function email_already_registered($conn, $email) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $exists = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $exists;
}

// Starts a logged-in session for a user row we already have (used
// right after a successful registration, so the person lands in
// their dashboard immediately instead of having to log in again).
function log_in_as($user) {
    session_regenerate_id(true); // issues a fresh session id, so a pre-login session can't be reused after login
    $_SESSION['user_id'] = $user['id'];
}

// Shared by login_customer.php / login_provider.php / login_admin.php.
// Checks the email+password, AND that the account's role matches the
// login page the person is on — so a provider can't accidentally (or
// deliberately) log in through the customer page. Returns the user
// row on success, or null on failure (with a flash message already set).
function attempt_role_login($conn, $email, $password, $expected_role, $wrong_role_login_page) {
    $email = strtolower(trim($email));
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    // Rate limit: 5 wrong passwords for the same email (or 15 from one IP) in 15 minutes locks logins for a while.
    $stmt = $conn->prepare("SELECT SUM(email = ?) AS by_email, COUNT(*) AS by_ip FROM login_attempts
                             WHERE success = 0 AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE) AND (email = ? OR ip = ?)");
    $stmt->bind_param("sss", $email, $email, $ip);
    $stmt->execute();
    $att = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ((int) $att['by_email'] >= 5 || (int) $att['by_ip'] >= 15) {
        set_flash("Too many failed attempts. Please wait 15 minutes and try again, or reset your password.", "error");
        return null;
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $found_user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$found_user || !password_verify($password, $found_user['password_hash'])) {
        $ok = 0;
        $stmt = $conn->prepare("INSERT INTO login_attempts (email, ip, success) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $email, $ip, $ok);
        $stmt->execute();
        $stmt->close();
        set_flash("Invalid email or password.", "error");
        return null;
    }
    if (!$found_user['is_active']) {
        set_flash("This account has been disabled by the admin.", "error");
        return null;
    }
    if ($found_user['role'] !== $expected_role) {
        set_flash("That email is registered as a " . $found_user['role'] . " account. Please use the " . $found_user['role'] . " login instead.", "error");
        return null;
    }

    $stmt = $conn->prepare("DELETE FROM login_attempts WHERE email = ?");   // success clears the failure counter
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->close();
    log_in_as($found_user);
    return $found_user;
}

// ============================================================
// Helpers added for profiles, reviews, reports and admin pages
// ============================================================

// Turns a rating like 4 into "★★★★☆" (HTML entities, safe to echo directly).
function stars($rating) {
    $n = (int) round($rating);
    return str_repeat('&#9733;', $n) . str_repeat('&#9734;', 5 - $n);
}

// Average rating + number of reviews a provider has received.
// A review belongs to an order, and the order knows the seller,
// so we join reviews -> orders to find a provider's reviews.
function provider_rating($conn, $provider_id) {
    $stmt = $conn->prepare("SELECT AVG(r.rating) AS avg_rating, COUNT(*) AS review_count
                             FROM reviews r JOIN orders o ON r.order_id = o.id
                             WHERE o.seller_id = ? AND r.is_hidden = 0");
    $stmt->bind_param("i", $provider_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return ['avg' => $row['avg_rating'], 'count' => (int) $row['review_count']];
}

// First letters of a name, used for the round "avatar" on profiles.
function initials($name) {
    $parts = preg_split('/\s+/', trim($name));
    $letters = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) {
        $letters .= strtoupper(substr(end($parts), 0, 1));
    }
    return $letters;
}

// Forms can send a hidden "return" field so an action page knows
// where to send the visitor back to. We only accept plain page
// names like "admin_users.php?role=provider" — never a full URL —
// so nobody can use it to bounce a visitor to another website.
function safe_return($default) {
    $r = $_POST['return'] ?? '';
    if (preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_=&%.-]*)?$/', $r)) {
        return $r;
    }
    return $default;
}

function report_reason_label($reason) {
    $labels = [
        'no_show' => 'No-show / very late',
        'poor_quality' => 'Poor quality work',
        'rude_behavior' => 'Rude behaviour',
        'fraud' => 'Fraud / scam',
        'other' => 'Other',
    ];
    return $labels[$reason] ?? $reason;
}

// How many reports are waiting for the admin (shown as a badge).
function open_report_count($conn) {
    return (int) $conn->query("SELECT COUNT(*) AS c FROM reports WHERE status = 'open'")->fetch_assoc()['c'];
}


// ============================================================
// v3.1 helpers: settings, notifications, audit log, coupons,
// refunds, pagination, avatars, error pages
// ============================================================

// Site-wide settings stored in the "settings" table (admin can change them).
function setting($conn, $key, $default = null) {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        $res = @$conn->query("SELECT k, v FROM settings");
        if ($res) while ($r = $res->fetch_assoc()) $cache[$r['k']] = $r['v'];
    }
    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}
function set_setting($conn, $key, $value) {
    $stmt = $conn->prepare("INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)");
    $stmt->bind_param("ss", $key, $value);
    $stmt->execute();
    $stmt->close();
}

function money($amount) { return '&#8377;' . number_format((int) $amount); }

// What the customer actually pays: listing price minus any coupon discount.
function payable_amount($order) { return max(0, (int) $order['price'] - (int) $order['discount_amount']); }

// In-app notification (bell icon). Also writes an "email" into email_log (no mail server needed).
function notify($conn, $user_id, $message, $link = null) {
    if (!$user_id) return;
    $message = mb_substr($message, 0, 250);
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $message, $link);
    $stmt->execute();
    $stmt->close();
    if (setting($conn, 'email_notifications', '1') === '1') {
        $stmt = $conn->prepare("INSERT INTO email_log (user_id, to_email, subject, body)
                                 SELECT id, email, ?, ? FROM users WHERE id = ?");
        $body = "Hello,\n\n" . $message . ($link ? "\n\nOpen: " . $link : "") . "\n\n— GigMitra";
        $subject = "GigMitra: " . mb_substr($message, 0, 80);
        $stmt->bind_param("ssi", $subject, $body, $user_id);
        $stmt->execute();
        $stmt->close();
    }
}
function unread_notification_count($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $c = (int) $stmt->get_result()->fetch_assoc()['c'];
    $stmt->close();
    return $c;
}

// Records an admin action so there is always a trail of who did what.
function audit($conn, $admin_id, $action, $target_type, $target_id, $details = '') {
    $stmt = $conn->prepare("INSERT INTO audit_log (admin_id, action, target_type, target_id, details) VALUES (?, ?, ?, ?, ?)");
    $details = mb_substr($details, 0, 250);
    $stmt->bind_param("issis", $admin_id, $action, $target_type, $target_id, $details);
    $stmt->execute();
    $stmt->close();
}

// Checks a coupon code for an order amount. Returns [discount, error, coupon_row].
function apply_coupon($conn, $code, $amount) {
    $code = strtoupper(trim($code));
    if ($code === '') return [0, null, null];
    $stmt = $conn->prepare("SELECT * FROM coupons WHERE code = ?");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $c = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $today = date('Y-m-d');
    if (!$c || !$c['is_active']) return [0, "Coupon \"$code\" is not valid.", null];
    if ($today < $c['valid_from'] || $today > $c['valid_until']) return [0, "Coupon \"$code\" has expired.", null];
    if ($c['usage_limit'] !== null && $c['used_count'] >= $c['usage_limit']) return [0, "Coupon \"$code\" has been fully used.", null];
    if ($amount < $c['min_order']) return [0, "Coupon \"$code\" needs an order of at least Rs. " . (int) $c['min_order'] . ".", null];
    $d = $c['kind'] === 'percent' ? (int) round($amount * $c['value'] / 100) : (int) $c['value'];
    if ($c['max_discount'] !== null) $d = min($d, (int) $c['max_discount']);
    $d = min($d, max(0, $amount - 1));   // the customer always pays at least Rs. 1
    return [$d, null, $c];
}

// Marks a paid order as refunded (and calls Razorpay's refund API when real keys are configured).
function refund_order($conn, $order_id) {
    $stmt = $conn->prepare("SELECT id, razorpay_payment_id, amount, mode FROM payments WHERE order_id = ? AND status = 'paid' ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $pay = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$pay) return false;
    $refund_id = 'rfnd_demo' . bin2hex(random_bytes(4));
    if ($pay['mode'] === 'razorpay' && !RAZORPAY_DEMO_MODE) {
        $ch = curl_init("https://api.razorpay.com/v1/payments/" . rawurlencode($pay['razorpay_payment_id']) . "/refund");
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(["amount" => $pay['amount'] * 100]),
            CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
            CURLOPT_USERPWD => RAZORPAY_KEY_ID . ":" . RAZORPAY_KEY_SECRET, CURLOPT_TIMEOUT => 20]);
        $resp = json_decode((string) curl_exec($ch), true);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code !== 200 || empty($resp['id'])) return false;
        $refund_id = $resp['id'];
    }
    $stmt = $conn->prepare("UPDATE payments SET status = 'refunded', refund_id = ? WHERE id = ?");
    $stmt->bind_param("si", $refund_id, $pay['id']);
    $stmt->execute();
    $stmt = $conn->prepare("UPDATE orders SET payment_status = 'refunded' WHERE id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    return true;
}

// Pagination: current page number from ?page=, and the HTML links for a result set.
function current_page() { return max(1, (int) ($_GET['page'] ?? 1)); }
function pager($total, $per_page, $page) {
    $pages = (int) ceil($total / $per_page);
    if ($pages <= 1) return '';
    $params = $_GET; unset($params['page']);
    $base = basename($_SERVER['SCRIPT_NAME']);
    $url = function ($p) use ($params, $base) { return h($base . '?' . http_build_query($params + ['page' => $p])); };
    $out = '<nav class="pager" aria-label="Pages">';
    if ($page > 1) $out .= '<a href="' . $url($page - 1) . '">&larr; Prev</a>';
    $window = array_unique(array_filter([1, $page - 2, $page - 1, $page, $page + 1, $page + 2, $pages], function ($p) use ($pages) { return $p >= 1 && $p <= $pages; }));
    sort($window);
    $last = 0;
    foreach ($window as $p) {
        if ($last && $p > $last + 1) $out .= '<span class="pager-gap">&hellip;</span>';
        $out .= $p == $page ? '<span class="pager-current">' . $p . '</span>' : '<a href="' . $url($p) . '">' . $p . '</a>';
        $last = $p;
    }
    if ($page < $pages) $out .= '<a href="' . $url($page + 1) . '">Next &rarr;</a>';
    return $out . '</nav>';
}

// Round avatar: the uploaded photo if there is one, otherwise the person's initials.
function avatar_html($name, $avatar = null, $class = 'avatar') {
    if ($avatar && is_file(__DIR__ . '/../' . $avatar)) {
        return '<img class="' . h($class) . ' avatar-img" src="' . h($avatar) . '" alt="' . h($name) . '">';
    }
    return '<div class="' . h($class) . '">' . h(initials($name)) . '</div>';
}

// A friendly error page with the site layout (used for 403 / 404).
function error_page($code, $title, $message) {
    global $conn;
    http_response_code($code);
    $page_title = $title . " — GigMitra";
    require __DIR__ . '/header.php';
    echo '<section class="auth-wrap"><div class="auth-card error-card"><span class="error-code">' . (int) $code . '</span><h1>' . h($title) . '</h1><p class="auth-sub">' . h($message) . '</p><p><a class="btn-primary" href="index.php">Go to home page</a></p></div></section>';
    require __DIR__ . '/footer.php';
    exit();
}

// Saves an uploaded image (jpg/png/webp, max 1 MB) into uploads/<folder>/ and returns the relative path.
// Returns [path, error]. We trust the real file contents (getimagesize), not the filename or browser-sent type.
function save_image_upload($file, $folder, $basename) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, "The upload failed. Please try again."];
    if ($file['size'] > 1024 * 1024) return [null, "The image must be smaller than 1 MB."];
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) return [null, "Please upload a JPG, PNG or WEBP image."];
    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $name = $basename . '-' . bin2hex(random_bytes(3)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) return [null, "Could not save the image on the server."];
    return ['uploads/' . $folder . '/' . $name, null];
}

// Saves the optional packages (Basic = the gig's own price/days, Standard, Premium) and add-ons that a
// provider typed into the create/edit gig form. Returns an error string or "".
function save_gig_options($conn, $gig_id, $base_price, $base_days, $post) {
    $stmt = $conn->prepare("DELETE FROM gig_packages WHERE gig_id = ?");
    $stmt->bind_param("i", $gig_id); $stmt->execute(); $stmt->close();
    $stmt = $conn->prepare("DELETE FROM gig_addons WHERE gig_id = ?");
    $stmt->bind_param("i", $gig_id); $stmt->execute(); $stmt->close();

    if (!empty($post['use_packages'])) {
        $tiers = ['basic' => [$base_price, $base_days, trim($post['pkg_basic_desc'] ?? '')]];
        foreach (['standard', 'premium'] as $t) {
            $tiers[$t] = [(int) ($post["pkg_{$t}_price"] ?? 0), (int) ($post["pkg_{$t}_days"] ?? 0), trim($post["pkg_{$t}_desc"] ?? '')];
        }
        if ($tiers['standard'][0] <= $base_price || $tiers['premium'][0] <= $tiers['standard'][0]) {
            return "Package prices must go up: Basic < Standard < Premium.";
        }
        if ($tiers['standard'][1] < 1 || $tiers['premium'][1] < 1) return "Please enter delivery days for each package.";
        $stmt = $conn->prepare("INSERT INTO gig_packages (gig_id, tier, price, delivery_days, description) VALUES (?, ?, ?, ?, ?)");
        foreach ($tiers as $tier => $v) {
            $desc = mb_substr($v[2], 0, 250);
            $stmt->bind_param("isiis", $gig_id, $tier, $v[0], $v[1], $desc);
            $stmt->execute();
        }
        $stmt->close();
    }
    $titles = $post['addon_title'] ?? []; $prices = $post['addon_price'] ?? [];
    $stmt = $conn->prepare("INSERT INTO gig_addons (gig_id, title, price) VALUES (?, ?, ?)");
    foreach ($titles as $i => $t) {
        $t = trim($t); $p = (int) ($prices[$i] ?? 0);
        if ($t === '' && $p === 0) continue;
        if ($t === '' || $p < 10) return "Each add-on needs a name and a price of at least Rs. 10.";
        $t = mb_substr($t, 0, 80);
        $stmt->bind_param("isi", $gig_id, $t, $p);
        $stmt->execute();
    }
    $stmt->close();
    return "";
}

// HTML for the packages + add-ons part of the gig form. $gig_id = null for a new gig.
function gig_options_fields($conn, $gig_id) {
    $pk = []; $addons = [];
    if ($gig_id) {
        $r = $conn->query("SELECT * FROM gig_packages WHERE gig_id = " . (int) $gig_id);
        while ($x = $r->fetch_assoc()) $pk[$x['tier']] = $x;
        $r = $conn->query("SELECT * FROM gig_addons WHERE gig_id = " . (int) $gig_id . " ORDER BY id");
        while ($x = $r->fetch_assoc()) $addons[] = $x;
    }
    while (count($addons) < 3) $addons[] = ['title' => '', 'price' => ''];
    ob_start(); ?>
    <fieldset class="opt-box">
      <legend>Packages (optional)</legend>
      <label class="check-row"><input type="checkbox" name="use_packages" value="1" <?= $pk ? 'checked' : '' ?>> Offer Basic / Standard / Premium packages (Basic uses the price and delivery time above)</label>
      <label>Basic: what is included <input type="text" name="pkg_basic_desc" maxlength="250" value="<?= h($pk['basic']['description'] ?? '') ?>"></label>
      <?php foreach (['standard' => 'Standard', 'premium' => 'Premium'] as $t => $label): ?>
        <div class="form-row">
          <label><?= $label ?> price (&#8377;) <input type="number" name="pkg_<?= $t ?>_price" min="0" value="<?= h($pk[$t]['price'] ?? '') ?>"></label>
          <label><?= $label ?> delivery (days) <input type="number" name="pkg_<?= $t ?>_days" min="0" value="<?= h($pk[$t]['delivery_days'] ?? '') ?>"></label>
        </div>
        <label><?= $label ?>: what is included <input type="text" name="pkg_<?= $t ?>_desc" maxlength="250" value="<?= h($pk[$t]['description'] ?? '') ?>"></label>
      <?php endforeach; ?>
    </fieldset>
    <fieldset class="opt-box">
      <legend>Extras / add-ons (optional)</legend>
      <?php foreach (array_slice($addons, 0, 3) as $a): ?>
        <div class="form-row">
          <label>Extra <input type="text" name="addon_title[]" maxlength="80" placeholder="e.g. Source files included" value="<?= h($a['title']) ?>"></label>
          <label>Price (&#8377;) <input type="number" name="addon_price[]" min="0" value="<?= h($a['price']) ?>"></label>
        </div>
      <?php endforeach; ?>
    </fieldset>
    <?php return ob_get_clean();
}

// Free start times (as "HH:MM") for one service on one date: inside the provider's working hours for that
// weekday, not in the past, and not overlapping any other active booking of the same provider.
function available_slots($conn, $service, $date) {
    $ts = strtotime($date);
    if (!$ts) return [];
    $weekday = (int) date('N', $ts);
    $stmt = $conn->prepare("SELECT start_time, end_time FROM provider_availability WHERE provider_id = ? AND weekday = ?");
    $stmt->bind_param("ii", $service['user_id'], $weekday);
    $stmt->execute();
    $av = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$av || !$av['start_time'] || !$av['end_time']) return [];

    $dur = max(15, (int) $service['duration_minutes']) * 60;
    $open = strtotime("$date " . $av['start_time']);
    $close = strtotime("$date " . $av['end_time']);

    $stmt = $conn->prepare("SELECT UNIX_TIMESTAMP(o.scheduled_date_time) AS s, s2.duration_minutes AS d
                             FROM orders o JOIN local_services s2 ON o.item_type = 'service' AND s2.id = o.item_id
                             WHERE o.seller_id = ? AND o.status <> 'cancelled' AND DATE(o.scheduled_date_time) = ?");
    $stmt->bind_param("is", $service['user_id'], $date);
    $stmt->execute();
    $busy = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $slots = [];
    for ($t = $open; $t + $dur <= $close; $t += 3600) {
        if ($t < time() + 3600) continue;                         // at least one hour from now
        $clash = false;
        foreach ($busy as $b) {
            if ($t < $b['s'] + $b['d'] * 60 && $t + $dur > $b['s']) { $clash = true; break; }
        }
        if (!$clash) $slots[] = date('H:i', $t);
    }
    return $slots;
}

// What a provider has earned, what is still on the way and what can be withdrawn.
// Earnings = price minus the platform fee, for orders that are completed AND paid (refunds don't count).
function provider_balance($conn, $provider_id) {
    $stmt = $conn->prepare("SELECT
        COALESCE(SUM(CASE WHEN status = 'completed' AND payment_status = 'paid' THEN price - commission_amount END), 0) AS earned,
        COALESCE(SUM(CASE WHEN status IN ('accepted','in_progress') AND payment_status = 'paid' THEN price - commission_amount END), 0) AS pending
        FROM orders WHERE seller_id = ?");
    $stmt->bind_param("i", $provider_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $stmt = $conn->prepare("SELECT COALESCE(SUM(CASE WHEN status = 'paid' THEN amount END), 0) AS withdrawn,
                                   COALESCE(SUM(CASE WHEN status = 'requested' THEN amount END), 0) AS requested
                            FROM payouts WHERE provider_id = ?");
    $stmt->bind_param("i", $provider_id);
    $stmt->execute();
    $po = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return ['earned' => (int) $row['earned'], 'pending' => (int) $row['pending'], 'withdrawn' => (int) $po['withdrawn'],
            'requested' => (int) $po['requested'], 'available' => (int) $row['earned'] - (int) $po['withdrawn'] - (int) $po['requested']];
}

// Cover image for a gig/service card: the provider's uploaded cover if there is one,
// otherwise generated category artwork from static/img/covers (4 variants per category, chosen by listing id).
function cover_src($row, $category_name = null) {
    if (!empty($row['cover']) && is_file($row['cover'])) return $row['cover'];
    // Job-specific artwork: one friendly illustration per listing title (see tools/make_job_covers.py).
    $title = $row['title'] ?? ($row['item_title'] ?? '');
    if ($title !== '') {
        $key = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-');
        // A real photo wins if one was dropped into static/img/photos/ (job-<title>.jpg, or <category>.jpg for a whole category).
        $cat_slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($category_name ?? ($row['category_name'] ?? ''))), '-');
        foreach (['jpg', 'jpeg', 'webp', 'png'] as $ext) {
            if (is_file("static/img/photos/$key.$ext")) return "static/img/photos/$key.$ext";
        }
        foreach (['jpg', 'jpeg', 'webp', 'png'] as $ext) {
            if ($cat_slug !== '' && is_file("static/img/photos/$cat_slug.$ext")) return "static/img/photos/$cat_slug.$ext";
        }
        $job = "static/img/covers/job-$key.svg";
        if (is_file($job)) return $job;
    }
    $cat = $category_name ?? ($row['category_name'] ?? '');
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($cat)), '-');
    if ($slug === '' || !is_file("static/img/covers/$slug-1.svg")) $slug = 'design';
    return "static/img/covers/$slug-" . (((int) ($row['id'] ?? 0)) % 4 + 1) . ".svg";
}

// Seller level (like Fiverr's seller levels): New -> Level 1 -> Level 2 -> Top Rated.
// Worked out from completed orders and average rating, so no extra table is needed.
function seller_level($conn, $provider_id) {
    static $memo = [];
    $provider_id = (int) $provider_id;
    if (isset($memo[$provider_id])) return $memo[$provider_id];
    $r = $conn->query("SELECT COUNT(*) AS done, (SELECT AVG(rv.rating) FROM reviews rv JOIN orders o2 ON o2.id = rv.order_id WHERE o2.seller_id = $provider_id AND rv.is_hidden = 0) AS avg_rating
                        FROM orders WHERE seller_id = $provider_id AND status = 'completed'")->fetch_assoc();
    $done = (int) $r['done']; $avg = (float) $r['avg_rating'];
    if ($done >= 10 && $avg >= 4.7) $lvl = ['top', 'Top Rated'];
    elseif ($done >= 6 && $avg >= 4.3) $lvl = ['2', 'Level 2'];
    elseif ($done >= 3) $lvl = ['1', 'Level 1'];
    else $lvl = ['new', 'New seller'];
    return $memo[$provider_id] = ['key' => $lvl[0], 'label' => $lvl[1], 'done' => $done, 'avg' => $avg];
}
function level_badge($conn, $provider_id) {
    $l = seller_level($conn, $provider_id);
    return '<span class="level-badge level-' . $l['key'] . '" title="' . (int) $l['done'] . ' orders completed">' . ($l['key'] === 'top' ? '&#9733; ' : '') . h($l['label']) . '</span>';
}

// ============================================================
// Skill groups: every category belongs to "Technical" or "Non-technical".
// This is only how customers BROWSE. A category's `kind` (digital gig vs
// local time-slot service) still decides how an order works.
// ============================================================
function skill_groups() {
    return [
        'technical' => ['label' => 'Technical', 'tagline' => 'Skilled, tool-based work: websites, design, video, repairs and electrical jobs.',
                        'icon' => '&#9881;&#65039;', 'art' => ['job-i-will-build-a-responsive-business-website', 'job-split-ac-service-foam-jet-wash', 'job-i-will-design-a-modern-minimal-logo', 'job-switchboard-and-wiring-repair', 'job-youtube-video-editing-up-to-10-minutes', 'job-geyser-repair-and-service']],
        'non_technical' => ['label' => 'Non-technical', 'tagline' => 'Everyday help: writing, tutoring, cleaning, salon at home and events.',
                        'icon' => '&#129309;', 'art' => ['job-deep-home-cleaning-2bhk', 'job-haircut-for-men-at-home', 'job-maths-tuition-for-class-9-to-10-per-hour', 'job-birthday-party-decoration', 'job-blog-article-writing-1000-words-seo-friendly', 'job-mehendi-artist-for-events']],
    ];
}
// Categories counted as Technical when the column is first created. Admins can change any category later.
function default_technical_categories() { return ['Design', 'Web Development', 'Video Editing', 'AC & Appliance Repair', 'Plumbing & Electrical']; }

// One-time, automatic upgrade for databases imported before skill groups existed (no SQL to run by hand).
function ensure_skill_groups($conn) {
    static $checked = false;
    if ($checked) return;
    $checked = true;
    $r = $conn->query("SHOW COLUMNS FROM categories LIKE 'skill_group'");
    if (!$r || $r->num_rows) return;
    if ($conn->query("ALTER TABLE categories ADD COLUMN skill_group ENUM('technical','non_technical') NOT NULL DEFAULT 'non_technical'")) {
        $names = default_technical_categories();
        $stmt = $conn->prepare("UPDATE categories SET skill_group = 'technical' WHERE name IN (" . implode(',', array_fill(0, count($names), '?')) . ")");
        $stmt->bind_param(str_repeat('s', count($names)), ...$names);
        $stmt->execute();
        $stmt->close();
    }
}
function valid_skill_group($g) { return array_key_exists($g, skill_groups()) ? $g : null; }
function category_icon($name) {
    $icons = ['Design' => '&#127912;', 'Writing' => '&#9997;&#65039;', 'Web Development' => '&#128187;', 'Video Editing' => '&#127916;', 'Tutoring' => '&#127891;',
              'Home Cleaning' => '&#129529;', 'AC & Appliance Repair' => '&#10052;&#65039;', 'Salon at Home' => '&#128135;', 'Plumbing & Electrical' => '&#128295;', 'Event Help' => '&#127880;'];
    return $icons[$name] ?? '&#10024;';
}
// Link for one category inside its group page.
function category_link($cat) { return 'browse.php?group=' . urlencode($cat['skill_group']) . '&category=' . (int) $cat['id']; }

if (isset($conn) && $conn instanceof mysqli) ensure_skill_groups($conn);
