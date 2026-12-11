<?php
require_once "config.php";
require_once "includes/functions.php";

if (current_user($conn)) {
    redirect("dashboard.php");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $logged_in_user = attempt_role_login($conn, $_POST['email'], $_POST['password'], 'customer', null);
    if ($logged_in_user) {
        redirect("dashboard.php");
    }
    // on failure, attempt_role_login already set a flash message — fall through and re-show the form
}

$page_title = "Customer Log in — GigMitra";
require "includes/header.php";
?>

<section class="auth-wrap">
  <div class="auth-card">
    <span class="auth-role-tag">Customer login</span>
    <h1>Welcome back</h1>
    <p class="auth-sub">Log in to book and track your orders.</p>

    <form class="form-grid" method="post" action="login_customer.php">
      <label>Email
        <input type="email" name="email" required autofocus>
      </label>
      <label>Password
        <input type="password" name="password" required>
      </label>
      <button class="btn-primary btn-block" type="submit">Log in</button>
    </form>
    <?php $demo_role = "customer"; include "includes/demo_accounts.php"; ?>
    <p class="auth-switch"><a href="forgot_password.php">Forgot your password?</a></p>
    <p class="auth-switch">New here? <a href="register_customer.php">Create a customer account</a></p>
    <p class="auth-switch">Not a customer? <a href="login.php">Choose a different login</a></p>
  </div>
</section>

<?php require "includes/footer.php"; ?>
