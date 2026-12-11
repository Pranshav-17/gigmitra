<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
$page = current_page(); $per = 25;
$total = (int) $conn->query("SELECT COUNT(*) AS c FROM email_log")->fetch_assoc()['c'];
$offset = ($page - 1) * $per;
$rows = $conn->query("SELECT * FROM email_log ORDER BY created_at DESC, id DESC LIMIT $per OFFSET $offset");
$page_title = "Email log — GigMitra";
require "includes/header.php";
?>
<section class="wrap">
  <?php $active_tab = 'emails'; require "includes/admin_nav.php"; ?>
  <h1>Email log <span class="result-count"><?= number_format($total) ?> emails</span></h1>
  <p class="note">This demo does not send real emails. Every email it would send is saved here, so you can show the flow without a mail server.</p>
  <?php while ($e = $rows->fetch_assoc()): ?>
    <details class="email-item"><summary><strong><?= h($e['subject']) ?></strong> <span class="entry-meta">to <?= h($e['to_email']) ?> &middot; <?= h(date('d M Y, H:i', strtotime($e['created_at']))) ?></span></summary>
      <pre><?= h($e['body']) ?></pre></details>
  <?php endwhile; ?>
  <?= pager($total, $per, $page) ?>
</section>
<?php require "includes/footer.php"; ?>
