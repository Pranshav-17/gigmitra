<?php
require_once "config.php";
require_once "includes/functions.php";

$page_title = "Privacy Policy — GigMitra";
require "includes/header.php";
?>
<section class="info-hero"><div class="wrap">
  <span class="eyebrow">Legal</span>
  <h1>Privacy Policy</h1>
  <p>What we collect, why, and how we protect it.</p>
</div></section>
<section class="section"><div class="wrap info-body">

<h2>What we collect</h2><p>Your name, email, phone number, city, the orders you place or receive, messages inside orders, reviews, and (for providers) an optional ID document.</p>
<h2>How we use it</h2><p>To run your account, process orders and payments, show public provider profiles and reviews, prevent fraud and resolve disputes.</p>
<h2>How we protect it</h2><ul class="tick-list"><li>Passwords are stored only as bcrypt hashes.</li><li>All database queries use prepared statements.</li><li>Every form carries a CSRF token.</li><li>ID documents are stored in a private folder and shown only to admins.</li><li>Card and UPI details are handled by Razorpay and never stored on GigMitra.</li></ul>
<h2>Sharing</h2><p>We do not sell your data. Providers see the details needed to complete your order (name, schedule, requirements).</p>
<h2>Your choices</h2><p>You can update your details from your dashboard and ask the admin to disable your account.</p>
<p class="note">This is a student project; this policy is a template and not legal advice.</p>
</div></section>
<?php require "includes/footer.php"; ?>
