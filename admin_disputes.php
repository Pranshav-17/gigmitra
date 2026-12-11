<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
$filter = $_GET['status'] ?? 'open';
if (!in_array($filter, ['open', 'refunded', 'rejected', 'all'])) $filter = 'open';
$where = $filter === 'all' ? '' : "WHERE d.status = '$filter'";
$rows = $conn->query("SELECT d.*, o.item_title, o.price, o.discount_amount, o.status AS order_status, o.payment_status, b.name AS buyer_name, s.name AS seller_name, o.seller_id
                       FROM disputes d JOIN orders o ON o.id = d.order_id JOIN users b ON b.id = d.opened_by JOIN users s ON s.id = o.seller_id
                       $where ORDER BY d.created_at DESC LIMIT 100");
$page_title = "Disputes — GigMitra";
require "includes/header.php";
?>
<section class="wrap">
  <?php $active_tab = 'disputes'; require "includes/admin_nav.php"; ?>
  <h1>Disputes &amp; refunds</h1>
  <div class="chip-row"><?php foreach (['open', 'refunded', 'rejected', 'all'] as $f): ?><a class="chip <?= $filter === $f ? 'chip-active' : '' ?>" href="admin_disputes.php?status=<?= $f ?>"><?= ucfirst($f) ?></a><?php endforeach; ?></div>
  <?php if ($rows->num_rows === 0): ?><p class="empty-note">No <?= h($filter) ?> disputes.</p><?php endif; ?>
  <?php while ($d = $rows->fetch_assoc()): ?>
    <div class="report-card">
      <div class="report-head">
        <strong>Order #<?= (int)$d['order_id'] ?> &mdash; <?= h($d['item_title']) ?></strong>
        <span class="status-pill status-<?= $d['status'] === 'open' ? 'pending' : ($d['status'] === 'refunded' ? 'completed' : 'cancelled') ?>"><?= h($d['status']) ?></span>
        <span class="entry-meta"><?= h(date('d M Y, H:i', strtotime($d['created_at']))) ?></span>
      </div>
      <p><span class="label">Customer</span> <?= h($d['buyer_name']) ?> &rarr; <span class="label">Provider</span> <a class="text-link" href="provider.php?id=<?= (int)$d['seller_id'] ?>"><?= h($d['seller_name']) ?></a>
         &middot; <?= money(payable_amount($d)) ?> paid &middot; order <?= h(str_replace('_', ' ', $d['order_status'])) ?> &middot; payment <?= h($d['payment_status']) ?>
         &middot; <a class="text-link" href="order_detail.php?id=<?= (int)$d['order_id'] ?>">open order</a></p>
      <p class="report-details"><?= nl2br(h($d['reason'])) ?></p>
      <?php if ($d['status'] === 'open'): ?>
        <form class="report-form" method="post" action="admin_dispute_action.php">
          <input type="hidden" name="dispute_id" value="<?= (int)$d['id'] ?>">
          <textarea name="admin_note" rows="2" maxlength="250" placeholder="Note for both parties (optional)"></textarea>
          <div class="form-actions">
            <button class="btn-primary btn-small" name="action" value="refund" type="submit" onclick="return confirm('Refund this payment to the customer?');">Refund customer</button>
            <button class="btn-secondary btn-small" name="action" value="reject" type="submit">Reject dispute</button>
          </div>
        </form>
      <?php else: ?><p class="note">Admin note: <?= h($d['admin_note'] ?: '—') ?></p><?php endif; ?>
    </div>
  <?php endwhile; ?>
</section>
<?php require "includes/footer.php"; ?>
