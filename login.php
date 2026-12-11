<?php
require_once "config.php";
require_once "includes/functions.php";

if (current_user($conn)) {
    redirect("dashboard.php");
}

$page_title = "Log in — GigMitra";
require "includes/header.php";
?>

<section class="auth-wrap">
  <div class="role-chooser">
    <h1>Log in to GigMitra</h1>
    <p class="auth-sub">Choose your account type.</p>

    <div class="role-chooser-grid role-chooser-grid-3">
      <a class="role-card" href="login_customer.php">
        <span class="role-card-icon">&#128100;</span>
        <h2>Customer</h2>
        <p>Book &amp; track orders</p>
      </a>
      <a class="role-card role-card-local" href="login_provider.php">
        <span class="role-card-icon">&#128736;</span>
        <h2>Provider</h2>
        <p>Manage your listings</p>
      </a>
      <a class="role-card role-card-admin" href="login_admin.php">
        <span class="role-card-icon">&#128274;</span>
        <h2>Admin</h2>
        <p>Platform moderation</p>
      </a>
    </div>

    <p class="auth-switch">New here? <a href="register.php">Create an account</a></p>
  </div>
</section>

<?php require "includes/footer.php"; ?>
