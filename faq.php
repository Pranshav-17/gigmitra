<?php
require_once "config.php";
require_once "includes/functions.php";

$page_title = "Help & FAQ — GigMitra";
require "includes/header.php";
?>
<section class="info-hero"><div class="wrap">
  <span class="eyebrow">Support</span>
  <h1>Help & FAQ</h1>
  <p>Quick answers to the questions we hear most.</p>
</div></section>
<section class="section"><div class="wrap info-body">
<div class="faq"><details><summary>How does GigMitra earn money?</summary><p>We keep a small commission (18% by default) on each completed order. Customers pay no extra fee.</p></details><details><summary>Is my payment safe?</summary><p>Yes. Payments are processed by Razorpay and our server verifies each payment signature before the order is marked paid.</p></details><details><summary>What if the work is not as promised?</summary><p>On gig orders you can request a revision. On any paid order you can open a dispute; an admin will review it and can refund the money.</p></details><details><summary>How do I become a provider?</summary><p>Register on the provider sign-up page with a valid email and a 10-digit phone number. After an admin approves your account you can post gigs and services.</p></details><details><summary>How do providers get paid?</summary><p>Providers see their balance on the payouts page and request a payout to their UPI id. The admin marks it paid.</p></details><details><summary>What is the Verified badge?</summary><p>It means the provider uploaded an ID document and an admin checked it.</p></details><details><summary>Can I use a coupon?</summary><p>Yes. Enter a valid code on the booking card before you continue to payment.</p></details><details><summary>I forgot my password.</summary><p>Use the Forgot password link on any login page. A reset link valid for 30 minutes is sent (in this demo it appears in the e-mail log).</p></details></div><div class="cta-band"><div><h2>Still stuck?</h2><p>Send us a message and we will get back to you.</p></div><a class="btn btn-saffron" href="contact.php">Contact us</a></div>
</div></section>
<?php require "includes/footer.php"; ?>
