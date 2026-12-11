<?php
// Demo-only helper: shows ready-made accounts on the login pages with a one-click "fill" button.
// REMOVE (or set DEMO_MODE to false in config.php) before putting the site on a real server.
if (defined('DEMO_MODE') && !DEMO_MODE) return;
$demo = [
  'customer' => [['Diya Kapoor (demo)','diya.kapoor@gigmitra.demo','Customer@123'],['Pritesh Chatterjee','pritesh.chatterjee@example.com','pass123'],['Kavya Ansari','kavya.ansari@example.com','pass123'],['Shreya Amin','shreya.amin@example.com','pass123']],
  'provider' => [['Ishita Nair (ID-verified, demo listings)','ishita.nair@gigmitra.demo','Provider@123'],['Lavanya Reddy (approved, verified)','lavanya.reddy@example.com','pass123'],['Trisha Sharma','trisha.sharma@example.com','pass123'],['Hiral Gandhi (waiting for approval)','hiral.gandhi@example.com','pass123']],
  'admin'    => [['Super Admin','admin@gigmitra.local','admin123'],['Support Admin','support@gigmitra.local','admin123'],['Finance Admin','finance@gigmitra.local','admin123']],
][$demo_role ?? 'customer'];
?>
<div class="demo-box">
  <strong>Demo accounts</strong> <span class="note">(click to fill)</span>
  <?php foreach ($demo as $d): ?>
    <button type="button" class="demo-fill" data-email="<?= h($d[1]) ?>" data-pass="<?= h($d[2]) ?>"><?= h($d[0]) ?><small><?= h($d[1]) ?></small></button>
  <?php endforeach; ?>
</div>
<script>document.querySelectorAll('.demo-fill').forEach(function(b){b.addEventListener('click',function(){var f=b.closest('form')||document.querySelector('form.form-grid');f.querySelector('[name=email]').value=b.dataset.email;f.querySelector('[name=password]').value=b.dataset.pass;});});</script>
