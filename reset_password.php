<?php
require_once "config.php";
require_once "includes/functions.php";
$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$hash = hash('sha256', $token);
$stmt = $conn->prepare("SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()");
$stmt->bind_param("s", $hash); $stmt->execute();
$reset = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$reset) error_page(400, "Link expired", "This reset link is invalid or has expired. Please request a new one.");
$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';
    $error = validate_password($pw);
    if (!$error && $pw !== $pw2) $error = "The two passwords do not match.";
    if (!$error) {
        $new = password_hash($pw, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->bind_param("si", $new, $reset['user_id']); $stmt->execute();
        $stmt = $conn->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL");
        $stmt->bind_param("i", $reset['user_id']); $stmt->execute();
        $stmt = $conn->prepare("DELETE FROM login_attempts WHERE email = (SELECT email FROM users WHERE id = ?)");
        $stmt->bind_param("i", $reset['user_id']); $stmt->execute();
        set_flash("Password changed. You can log in now.", "success");
        redirect("login.php");
    }
}
$page_title = "Choose a new password — GigMitra";
require "includes/header.php";
?>
<section class="auth-wrap"><div class="auth-card">
  <h1>Choose a new password</h1>
  <?php if ($error): ?><div class="flash flash-error"><?= h($error) ?></div><?php endif; ?>
  <form method="post" action="reset_password.php" class="form-grid">
    <input type="hidden" name="token" value="<?= h($token) ?>">
    <label>New password <input type="password" name="password" required minlength="8" pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,}" title="At least 8 characters with a letter and a number"></label>
    <label>Repeat password <input type="password" name="password2" required></label>
    <button class="btn-primary" type="submit">Save password</button>
  </form>
</div></section>
<?php require "includes/footer.php"; ?>
