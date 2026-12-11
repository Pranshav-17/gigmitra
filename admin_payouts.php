<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);

$filter = $_GET['status'] ?? 'requested';
if (!in_array($filter, ['requested', 'paid', 'rejected', 'all'])) $filter = 'requested';
$page = current_page(); $per = 25;
$where = $filter === 'all' ? '' : "WHERE p.status = '$filter'";
$total = (int) $conn->query("SELECT COUNT(*) AS c FROM payouts p $where")->fetch_assoc()['c'];
$offset = ($page - 1) * $per;
$rows = $conn->query("SELECT p.*, u.name AS provider_name FROM payouts p JOIN users u ON u.id = p.provider_id $where ORDER BY p.created_at DESC LIMIT $per OFFSET $offset");
$sum = $conn->query("SELECT COALESCE(SUM(CASE WHEN status='requested' THEN amount END),0) AS waiting, COALESCE(SUM(CASE WHEN status='paid' THEN amount END),0) AS paid FROM payouts")->fetch_assoc();

$page_title = "Payouts — GigMitra";
require "includes/header.php";
?>
<section class="wrap">
  <?php $active_tab = 'payouts'; require "includes/admin_nav.php"; ?>
  <h1>Provider payouts</h1>
  <div class="stat-row stat-row-2">
    <div class="stat-box"><span class="stat-value"><?= money($sum['waiting']) ?></span><span class="stat-label">Waiting to be paid</span></div>
    <div class="stat-box"><span class="stat-value"><?= money($sum['paid']) ?></span><span class="stat-label">Paid out so far</span></div>
  </div>
  <div class="chip-row"><?php foreach (['requested', 'paid', 'rejected', 'all'] as $f): ?><a class="chip <?= $filter === $f ? 'chip-active' : '' ?>" href="admin_payouts.php?status=<?= $f ?>"><?= ucfirst($f) ?></a><?php endforeach; ?></div>
  <?php if ($rows->num_rows === 0): ?><p class="empty-note">Nothing here.</p><?php else: ?>
  <div class="table-responsive"><table class="order-table">
    <thead><tr><th>Date</th><th>Provider</th><th>Amount</th><th>Method</th><th>Status</th><th>Action / note</th></tr></thead><tbody>
    <?php while ($p = $rows->fetch_assoc()): ?>
      <tr><td><?= h(date('d M Y', strtotime($p['created_at']))) ?></td>
          <td><a class="text-link" href="provider.php?id=<?= (int)$p['provider_id'] ?>"><?= h($p['provider_name']) ?></a></td>
          <td><?= money($p['amount']) ?></td><td><?= h($p['method']) ?></td>
          <td><span class="status-pill status-<?= $p['status'] === 'paid' ? 'completed' : ($p['status'] === 'rejected' ? 'cancelled' : 'pending') ?>"><?= h($p['status']) ?></span></td>
          <td>
            <?php if ($p['status'] === 'requested'): ?>
              <form class="inline-form" method="post" action="admin_payout_action.php">
                <input type="hidden" name="payout_id" value="<?= (int)$p['id'] ?>">
                <input type="text" name="reference" placeholder="UTR / reference" maxlength="60">
                <button class="btn-primary btn-small" name="action" value="pay" type="submit">Mark paid</button>
                <button class="btn-danger btn-small" name="action" value="reject" type="submit">Reject</button>
              </form>
            <?php else: ?><?= h($p['reference'] ?: $p['admin_note'] ?: '—') ?><?php endif; ?>
          </td></tr>
    <?php endwhile; ?></tbody></table></div>
  <?php endif; ?>
  <?= pager($total, $per, $page) ?>
</section>
<?php require "includes/footer.php"; ?>
