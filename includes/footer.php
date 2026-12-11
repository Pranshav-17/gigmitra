<?php if (defined("ADMIN_SHELL")): ?>
    </main>
  </div>
</div>
<script src="static/js/script.js?v=<?= @filemtime(__DIR__ . '/../static/js/script.js') ?>"></script>
</body>
</html>
<?php return; endif; ?>
</main>

<footer class="site-footer">
  <div class="wrap footer-cols">
    <div class="footer-about"><strong class="footer-brand">Gig<span>Mitra</span></strong><p>Technical and non-technical work on one trusted platform. Book verified professionals, pay securely and get your work done.</p>
      <div class="pay-row"><span>UPI</span><span>Cards</span><span>Netbanking</span><span>Razorpay</span></div></div>
    <div><h4>Explore</h4><a href="browse.php?group=technical">Technical</a><a href="browse.php?group=non_technical">Non-technical</a><a href="how_it_works.php">How it works</a><a href="faq.php">Help &amp; FAQ</a></div>
    <div><h4>Earn with us</h4><a href="register_provider.php">Become a seller</a><a href="login_provider.php">Provider login</a><a href="safety.php">Seller guidelines</a></div>
    <div><h4>Company</h4><a href="about.php">About GigMitra</a><a href="contact.php">Contact us</a><a href="safety.php">Trust &amp; safety</a></div>
    <div><h4>Legal</h4><a href="terms.php">Terms of service</a><a href="privacy.php">Privacy policy</a><a href="login_admin.php">Admin</a></div>
  </div>
  <div class="wrap footer-inner">
    <span>&copy; <?= date('Y') ?> GigMitra &mdash; a final-year project. Made with PHP &amp; MySQL.</span>
    <span class="footer-note">Payments run in demo mode unless Razorpay keys are set.</span>
  </div>
</footer>
<script src="static/js/script.js?v=<?= @filemtime(__DIR__ . '/../static/js/script.js') ?>"></script>
</body>
</html>
