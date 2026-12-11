<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['provider']);

$min_payout = (int) setting($conn, 'min_payout', 200);
$bal = provider_balance($conn, $user['id']);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (int) ($_POST['amount'] ?? 0);
    $upi = trim($_POST['upi'] ?? '');
    if ($amount < $min_payout) $errors[] = "The minimum payout is Rs. $min_payout.";
    if ($amount > $bal['available']) $errors[] = "You can withdraw at most Rs. " . $bal['available'] . " right now.";
    if (!preg_match('/^[A-Za-z0-9._-]{2,}@[A-Za-z]{2,}$/', $upi)) $errors[] = "Please enter a valid UPI ID, like name@bank.";
    if ($bal['requested'] > 0) $errors[] = "You already have a payout request waiting for the admin.";
    if (!$errors) {
        // Re-check the balance inside a transaction while holding a lock on this provider's row,
        // so two quick clicks (or two tabs) can never withdraw the same money twice.
        $conn->begin_transaction();
        $lock = $conn->prepare("SELECT id FROM users WHERE id = ? FOR UPDATE");
        $lock->bind_param("i", $user['id']); $lock->execute(); $lock->close();
        $bal = provider_balance($conn, $user['id']);
        if ($amount > $bal['available'] || $bal['requested'] > 0) {
            $conn->rollback();
            set_flash("Your balance changed. Please check the amount and try again.", "error");
            redirect("provider_payouts.php");
        }
        $method = "UPI: " . $upi;
        $stmt = $conn->prepare("INSERT INTO payouts (provider_id, amount, method) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $user['id'], $amount, $method);
        $stmt->execute();
        $conn->commit();
        $admins = $conn->query("SELECT id FROM users WHERE role = 'admin'");
        while ($a = $admins->fetch_assoc()) notify($conn, $a['id'], $user['name'] . " requested a payout of Rs. $amount", "admin_payouts.php");
        set_flash("Payout request sent. The admin will process it shortly.", "success");
        redirect("provider_payouts.php");
    }
}
$stmt = $conn->prepare("SELECT * FROM payouts WHERE provider_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$payouts = $stmt->get_result();

$stmt = $conn->prepare("SELECT id, item_title, price, commission_amount, status, created_at FROM orders
                         WHERE seller_id = ? AND status = 'completed' AND payment_status = 'paid' ORDER BY created_at DESC LIMIT 10");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$recent = $stmt->get_result();

$page_title = "Earnings — GigMitra";
require "includes/header.php";
?>
<section class="wrap">
  <?php $active_tab = 'payouts'; require "includes/provider_nav.php"; ?>
  <h1>Earnings &amp; payouts</h1>
  <div class="stat-row">
    <div class="stat-box"><span class="stat-value"><?= money($bal['available']) ?></span><span class="stat-label">Available to withdraw</span></div>
    <div class="stat-box"><span class="stat-value"><?= money($bal['pending']) ?></span><span class="stat-label">On the way (paid, not completed)</span></div>
    <div class="stat-box"><span class="stat-value"><?= money($bal['requested']) ?></span><span class="stat-label">Requested</span></div>
    <div class="stat-box"><span class="stat-value"><?= money($bal['withdrawn']) ?></span><span class="stat-label">Already paid out</span></div>
  </div>

  <div class="two-col">
    <div>
      <h2 class="section-title">Request a payout</h2>
      <?php if ($errors): ?><div class="flash flash-error form-errors"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <form class="card-form" method="post" action="provider_payouts.php">
        <label>Amount (&#8377;, minimum <?= $min_payout ?>)
          <input type="number" name="amount" min="<?= $min_payout ?>" max="<?= max($bal['available'], 0) ?>" value="<?= h($_POST['amount'] ?? '') ?>" required>
        </label>
        <label>UPI ID
          <input type="text" name="upi" placeholder="yourname@bank" value="<?= h($_POST['upi'] ?? '') ?>" required>
        </label>
        <button class="btn-primary" type="submit" <?= $bal['available'] < $min_payout ? 'disabled' : '' ?>>Request payout</button>
        <?php if ($bal['available'] < $min_payout): ?><p class="note">You need at least &#8377;<?= $min_payout ?> available to request a payout.</p><?php endif; ?>
      </form>
    </div>
    <div>
      <h2 class="section-title">Recent completed orders</h2>
      <?php if ($recent->num_rows === 0): ?><p class="empty-note">No completed paid orders yet.</p><?php endif; ?>
      <div class="table-responsive"><table class="order-table">
        <?php while ($o = $recent->fetch_assoc()): ?>
          <tr onclick="window.location='order_detail.php?id=<?= (int)$o['id'] ?>'"><td>#<?= (int)$o['id'] ?></td><td><?= h($o['item_title']) ?></td>
              <td><?= money($o['price'] - $o['commission_amount']) ?> <span class="note">(fee <?= money($o['commission_amount']) ?>)</span></td></tr>
        <?php endwhile; ?>
      </table></div>
    </div>
  </div>

  <h2 class="section-title">Payout history</h2>
  <?php if ($payouts->num_rows === 0): ?><p class="empty-note">No payouts yet.</p><?php else: ?>
  <div class="table-responsive"><table class="order-table">
    <thead><tr><th>Requested</th><th>Amount</th><th>Method</th><th>Status</th><th>Reference / note</th></tr></thead><tbody>
    <?php while ($p = $payouts->fetch_assoc()): ?>
      <tr><td><?= h(date('d M Y', strtotime($p['created_at']))) ?></td><td><?= money($p['amount']) ?></td><td><?= h($p['method']) ?></td>
          <td><span class="status-pill status-<?= $p['status'] === 'paid' ? 'completed' : ($p['status'] === 'rejected' ? 'cancelled' : 'pending') ?>"><?= h($p['status']) ?></span></td>
          <td><?= h($p['reference'] ?: $p['admin_note'] ?: '—') ?></td></tr>
    <?php endwhile; ?></tbody></table></div>
  <?php endif; ?>
</section>
<?php require "includes/footer.php"; ?>
