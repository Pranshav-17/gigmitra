<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
$filter = $_GET['status'] ?? 'pending';
if (!in_array($filter, ['pending', 'approved', 'rejected', 'all'])) $filter = 'pending';
$where = $filter === 'all' ? '' : "WHERE v.status = '$filter'";
$rows = $conn->query("SELECT v.*, u.name, u.city FROM provider_verifications v JOIN users u ON u.id = v.provider_id $where ORDER BY v.submitted_at DESC LIMIT 100");
$page_title = "ID verification — GigMitra";
require "includes/header.php";
?>
<section class="wrap">
  <?php $active_tab = 'verifications'; require "includes/admin_nav.php"; ?>
  <h1>Provider ID verification</h1>
  <div class="chip-row"><?php foreach (['pending', 'approved', 'rejected', 'all'] as $f): ?><a class="chip <?= $filter === $f ? 'chip-active' : '' ?>" href="admin_verifications.php?status=<?= $f ?>"><?= ucfirst($f) ?></a><?php endforeach; ?></div>
  <?php if ($rows->num_rows === 0): ?><p class="empty-note">Nothing here.</p><?php endif; ?>
  <?php while ($v = $rows->fetch_assoc()): ?>
    <div class="report-card">
      <div class="report-head"><strong><a class="text-link" href="provider.php?id=<?= (int)$v['provider_id'] ?>"><?= h($v['name']) ?></a></strong> <span class="note"><?= h($v['city']) ?></span>
        <span class="status-pill status-<?= $v['status'] === 'approved' ? 'completed' : ($v['status'] === 'rejected' ? 'cancelled' : 'pending') ?>"><?= h($v['status']) ?></span>
        <span class="entry-meta"><?= h(str_replace('_', ' ', $v['doc_type'])) ?> &middot; <?= h(date('d M Y', strtotime($v['submitted_at']))) ?></span></div>
      <?php if (is_file(__DIR__ . '/' . $v['file_path'])): ?><p><a class="text-link" href="admin_verification_file.php?id=<?= (int)$v['id'] ?>" target="_blank">View document</a></p><?php else: ?><p class="note">(demo record, no file attached)</p><?php endif; ?>
      <?php if ($v['status'] === 'pending'): ?>
        <form class="report-form" method="post" action="admin_verification_action.php">
          <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
          <textarea name="admin_note" rows="2" maxlength="250" placeholder="Note (shown to the provider if you reject)"></textarea>
          <div class="form-actions"><button class="btn-primary btn-small" name="action" value="approve" type="submit">Approve</button><button class="btn-danger btn-small" name="action" value="reject" type="submit">Reject</button></div>
        </form>
      <?php else: ?><p class="note">Note: <?= h($v['admin_note'] ?: '—') ?></p><?php endif; ?>
    </div>
  <?php endwhile; ?>
</section>
<?php require "includes/footer.php"; ?>
