<?php
require_once "config.php";
require_once "includes/functions.php";

$sent = false; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $msg = trim($_POST['message'] ?? '');
    if (!empty($_POST['website']) || too_fast('contact', 30)) $errors[] = 'Please wait a little before sending another message.';
    if ($name === '' || mb_strlen($name) > 80) $errors[] = 'Please enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
    if (mb_strlen($msg) < 10 || mb_strlen($msg) > 1500) $errors[] = 'Message must be 10 to 1500 characters.';
    if (!$errors) {
        $admin = $conn->query("SELECT id, email FROM users WHERE role='admin' ORDER BY id LIMIT 1")->fetch_assoc();
        $subject = 'Contact form: ' . mb_substr($name, 0, 60);
        $body = "From: $name <$email>\n\n$msg";
        $stmt = $conn->prepare("INSERT INTO email_log (user_id, to_email, subject, body) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $admin['id'], $admin['email'], $subject, $body);
        $stmt->execute();
        $sent = true;
    }
}
$page_title = "Contact us — GigMitra";
require "includes/header.php";
?>
<section class="info-hero"><div class="wrap">
  <span class="eyebrow">We are here to help</span>
  <h1>Contact us</h1>
  <p>Questions, feedback or a problem with an order? Send us a message.</p>
</div></section>
<section class="section"><div class="wrap info-body">

<?php if ($sent): ?><div class="flash flash-success">Thank you! Your message has been sent to our team.</div><?php endif; ?>
<?php foreach ($errors as $e): ?><div class="flash flash-error"><?= h($e) ?></div><?php endforeach; ?>
<div class="info-grid">
  <form class="card-form" method="post" action="contact.php" style="max-width:none">
    <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
    <label>Your name<input type="text" name="name" required maxlength="80" value="<?= h($_POST['name'] ?? '') ?>"></label>
    <label>Email<input type="email" name="email" required value="<?= h($_POST['email'] ?? '') ?>"></label>
    <label>Message<textarea name="message" rows="6" required minlength="10" maxlength="1500"><?= h($_POST['message'] ?? '') ?></textarea></label>
    <button class="btn-primary" type="submit">Send message</button>
  </form>
  <div class="info-card"><h3>Other ways to reach us</h3><ul class="tick-list"><li>Read the <a class="text-link" href="faq.php">Help &amp; FAQ</a></li><li>Open a dispute from your order page</li><li>Report a user from their profile</li></ul><p class="note">Messages are saved in the admin&rsquo;s e-mail log in this demo.</p></div>
</div>
</div></section>
<?php require "includes/footer.php"; ?>
