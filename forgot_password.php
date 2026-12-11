<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
$link = null; $sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $stmt = $conn->prepare("SELECT id, name, email FROM users WHERE email = ? AND is_active = 1");
    $stmt->bind_param("s", $email); $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc(); $stmt->close();
    $sent = true;                                  // same message whether or not the email exists
    if ($u && !too_fast('forgot', 60)) {
        $token = bin2hex(random_bytes(24));
        $hash = hash('sha256', $token);
        $stmt = $conn->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))");
        $stmt->bind_param("is", $u['id'], $hash); $stmt->execute(); $stmt->close();
        $path = "reset_password.php?token=" . $token;
        $body = "Hello " . $u['name'] . ",\n\nUse this link within 30 minutes to choose a new password:\n" . $path . "\n\nIf you did not ask for this, ignore this email.";
        $subj = "GigMitra password reset";
        $stmt = $conn->prepare("INSERT INTO email_log (user_id, to_email, subject, body) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $u['id'], $u['email'], $subj, $body); $stmt->execute(); $stmt->close();
        if (setting($conn, 'show_reset_link', '1') === '1') $link = $path;   // demo: no mail server, so show the link
    }
}
$page_title = "Forgot password — GigMitra";
require "includes/header.php";
?>
<section class="auth-wrap"><div class="auth-card">
  <h1>Forgot your password?</h1>
  <p class="auth-sub">Enter your email and we will send you a reset link.</p>
  <?php if ($sent): ?>
    <p class="flash flash-success">If that email is registered, a reset link has been sent.</p>
    <?php if ($link): ?><p class="flash flash-info">Demo mode (no mail server): <a class="text-link" href="<?= h($link) ?>">click here to reset your password</a>.</p><?php endif; ?>
  <?php endif; ?>
  <form method="post" action="forgot_password.php" class="form-grid">
    <label>Email <input type="email" name="email" required></label>
    <button class="btn-primary" type="submit">Send reset link</button>
  </form>
  <p class="auth-switch"><a href="login.php">Back to login</a></p>
</div></section>
<?php require "includes/footer.php"; ?>
