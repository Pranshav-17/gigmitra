<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
$page = current_page(); $per = 30;
$total = (int) $conn->query("SELECT COUNT(*) AS c FROM audit_log")->fetch_assoc()['c'];
$offset = ($page - 1) * $per;
$rows = $conn->query("SELECT a.*, u.name FROM audit_log a JOIN users u ON u.id = a.admin_id ORDER BY a.created_at DESC, a.id DESC LIMIT $per OFFSET $offset");
$page_title = "Audit log — GigMitra";
require "includes/header.php";
?>
<section class="wrap">
  <?php $active_tab = 'audit'; require "includes/admin_nav.php"; ?>
  <h1>Audit log <span class="result-count"><?= number_format($total) ?> actions</span></h1>
  <p class="note">Every important admin action is recorded here: who did it, what changed and when.</p>
  <div class="table-responsive"><table class="order-table"><thead><tr><th>When</th><th>Admin</th><th>Action</th><th>Target</th><th>Details</th></tr></thead><tbody>
  <?php while ($a = $rows->fetch_assoc()): ?>
    <tr><td><?= h(date('d M Y, H:i', strtotime($a['created_at']))) ?></td><td><?= h($a['name']) ?></td><td><?= h(str_replace('_', ' ', $a['action'])) ?></td>
      <td><?= h($a['target_type']) ?><?= $a['target_id'] ? ' #' . (int)$a['target_id'] : '' ?></td><td><?= h($a['details']) ?></td></tr>
  <?php endwhile; ?></tbody></table></div>
  <?= pager($total, $per, $page) ?>
</section>
<?php require "includes/footer.php"; ?>
