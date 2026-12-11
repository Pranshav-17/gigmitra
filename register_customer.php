<?php
require_once "config.php";
require_once "includes/functions.php";

if (current_user($conn)) {
    redirect("dashboard.php");
}

$errors = [];
$old = ['name' => '', 'email' => '', 'city' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = strtolower(trim($_POST['email']));
    $password = $_POST['password'];
    $city = trim($_POST['city']);
    $phone = trim($_POST['phone']);
    $old = compact('name', 'email', 'city', 'phone');

    // Run every validation check and collect ALL the problems at
    // once, rather than stopping at the first one — the visitor
    // gets one clear list instead of fixing one field, resubmitting,
    // and immediately hitting the next error.
    if ($msg = validate_name($name)) $errors[] = $msg;
    if ($msg = validate_email_format($email)) $errors[] = $msg;
    if ($msg = validate_phone($phone)) $errors[] = $msg;
    if ($msg = validate_password($password)) $errors[] = $msg;
    if (empty($city)) $errors[] = "Please enter your city.";
    if (empty($errors) && email_already_registered($conn, $email)) {
        $errors[] = "An account with that email already exists.";
    }

    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        // Customers don't need approval — is_approved = 1 right away.
        $stmt = $conn->prepare("INSERT INTO users (name, email, password_hash, role, phone, city, is_approved)
                                 VALUES (?, ?, ?, 'customer', ?, ?, 1)");
        $stmt->bind_param("sssss", $name, $email, $password_hash, $phone, $city);
        $stmt->execute();
        $new_id = $stmt->insert_id;
        $stmt->close();

        // Fetch the row we just made and log the person straight in —
        // no need to make them type their password again immediately.
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->bind_param("i", $new_id);
        $stmt->execute();
        $new_user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        log_in_as($new_user);
        set_flash("Welcome to GigMitra, " . explode(' ', $name)[0] . "!", "success");
        redirect("dashboard.php");
    }
}

$page_title = "Sign up as a Customer — GigMitra";
require "includes/header.php";
?>

<section class="auth-wrap">
  <div class="auth-card">
    <h1>Create a customer account</h1>
    <p class="auth-sub">Book technical and non-technical work.</p>

    <?php if (!empty($errors)): ?>
      <div class="flash flash-error form-errors">
        <ul>
          <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form class="form-grid" method="post" action="register_customer.php" novalidate>
      <label>Full name
        <input type="text" name="name" value="<?= h($old['name']) ?>" required>
      </label>
      <label>Email
        <input type="email" name="email" value="<?= h($old['email']) ?>" required>
      </label>
      <label>Password
        <input type="password" name="password" required minlength="8" pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,}" title="At least 8 characters with a letter and a number">
        <span class="field-hint">At least 6 characters.</span>
      </label>
      <div class="form-row">
        <label>City
          <input type="text" name="city" value="<?= h($old['city']) ?>" placeholder="e.g. Ahmedabad" required>
        </label>
        <label>Phone
          <input type="tel" name="phone" value="<?= h($old['phone']) ?>" placeholder="10-digit number"
                 pattern="[0-9]{10}" maxlength="10" title="Exactly 10 digits, numbers only" required>
        </label>
      </div>
      <button class="btn-primary btn-block" type="submit">Create account</button>
    </form>
    <p class="auth-switch">Already have an account? <a href="login_customer.php">Log in</a></p>
    <p class="auth-switch">Want to list gigs/services instead? <a href="register_provider.php">Sign up as a provider</a></p>
  </div>
</section>

<?php require "includes/footer.php"; ?>
