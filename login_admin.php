<?php
require_once "config.php";
require_once "includes/functions.php";

if (current_user($conn)) {
    redirect("dashboard.php");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $logged_in_user = attempt_role_login($conn, $_POST['email'], $_POST['password'], 'admin', null);
    if ($logged_in_user) {
        redirect("admin_panel.php");
    }
}

$page_title = "Admin Log in — GigMitra";
require "includes/header.php";
?>

<section class="auth-wrap">
  <div class="auth-card">
    <span class="auth-role-tag auth-role-tag-admin">Admin login</span>
    <h1>Platform administration</h1>
    <p class="auth-sub">There's no admin sign-up form — admin accounts are created directly in the database (see <code>schema.sql</code>).</p>

    <form class="form-grid" method="post" action="login_admin.php">
      <label>Email
        <input type="email" name="email" required autofocus>
      </label>
      <label>Password
        <input type="password" name="password" required>
      </label>
      <button class="btn-primary btn-block" type="submit">Log in</button>
    </form>
    <?php $demo_role = "admin"; include "includes/demo_accounts.php"; ?>
    <p class="auth-switch"><a href="forgot_password.php">Forgot your password?</a></p>
    <p class="auth-switch"><a href="login.php">Choose a different login</a></p>
  </div>
</section>

<?php require "includes/footer.php"; ?>
