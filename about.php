<?php
require_once "config.php";
require_once "includes/functions.php";

$page_title = "About GigMitra — GigMitra";
require "includes/header.php";
?>
<section class="info-hero"><div class="wrap">
  <span class="eyebrow">Our story</span>
  <h1>About GigMitra</h1>
  <p>GigMitra brings technical and non-technical work, done online or at your place, together on one simple, trusted platform.</p>
</div></section>
<section class="section"><div class="wrap info-body">

<div class="info-grid">
  <div><h2>Why we built it</h2><p>If you need a logo, you open a freelance site. If you need a plumber, you call a neighbour. Two very different experiences, and neither guarantees good work. GigMitra puts both in one place, with the same simple booking flow, secure payment and honest reviews.</p>
  <p>Customers get fixed prices and verified professionals. Providers get a public profile, a steady flow of orders and a simple payout process. The platform keeps a small, transparent commission (18% by default) to keep everything running.</p></div>
  <div class="info-card"><h3>GigMitra at a glance</h3><ul class="tick-list"><li>Technical <em>and</em> non-technical work in one app</li><li>Three roles: customer, provider, admin</li><li>Razorpay payments with refund protection</li><li>Admin-approved and ID-verified providers</li><li>Reviews only from completed orders</li></ul></div>
</div>
<h2>What we believe</h2>
<div class="feat-grid">
  <div class="feat"><span class="feat-ico">&#129309;</span><h3>Trust first</h3><p>Every provider is approved by a human. Every payment is verified by the server. Every dispute is read by an admin.</p></div>
  <div class="feat"><span class="feat-ico">&#128176;</span><h3>Fair for everyone</h3><p>Clear prices for customers and a low, visible commission for providers. No hidden fees.</p></div>
  <div class="feat"><span class="feat-ico">&#127968;</span><h3>Local and digital</h3><p>From a Python tutor in Pune to a deep-clean in Surat, great work should be a few clicks away.</p></div>
</div>
<div class="cta-band"><div><h2>Ready to try it?</h2><p>Browse gigs and services, or open a free provider account and start earning.</p></div><a class="btn btn-saffron" href="register.php">Join GigMitra</a></div>
</div></section>
<?php require "includes/footer.php"; ?>
