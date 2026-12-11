<?php
require_once "config.php";
require_once "includes/functions.php";

if (current_user($conn)) {
    redirect("dashboard.php");
}

$page_title = "Join GigMitra";
require "includes/header.php";
?>

<section class="auth-wrap">
  <div class="role-chooser">
    <h1>Create your account</h1>
    <p class="auth-sub">Choose how you want to join GigMitra.</p>

    <div class="role-chooser-grid">
      <a class="role-card" href="register_customer.php">
        <span class="role-card-icon">&#128100;</span>
        <h2>Customer</h2>
        <p>Book technical and non-technical work from verified providers.</p>
      </a>
      <a class="role-card role-card-local" href="register_provider.php">
        <span class="role-card-icon">&#128736;</span>
        <h2>Provider</h2>
        <p>List your skills, technical or not, and start earning.</p>
      </a>
    </div>

    <p class="auth-switch">Already have an account? <a href="login.php">Log in</a></p>
  </div>
</section>

<?php require "includes/footer.php"; ?>
