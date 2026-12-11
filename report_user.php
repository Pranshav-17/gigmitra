<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_role($user, ['customer', 'provider']);

$target_id = (int) ($_GET['user_id'] ?? $_POST['user_id'] ?? 0);
$order_id = (int) ($_GET['order_id'] ?? $_POST['order_id'] ?? 0);

$stmt = $conn->prepare("SELECT id, name, role FROM users WHERE id = ? AND role IN ('customer','provider')");
$stmt->bind_param("i", $target_id);
$stmt->execute();
$target = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$target || $target['id'] == $user['id']) {
    set_flash("You can't report that account.", "error");
    redirect("dashboard.php");
}

// If an order is given, both people must be the buyer and seller of it.
$order = null;
if ($order_id > 0) {
    $stmt = $conn->prepare("SELECT id, item_title, buyer_id, seller_id FROM orders WHERE id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $pair_ok = $order && (
        ($order['buyer_id'] == $user['id'] && $order['seller_id'] == $target_id) ||
        ($order['seller_id'] == $user['id'] && $order['buyer_id'] == $target_id));
    if (!$pair_ok) {
        set_flash("That order doesn't involve both of you.", "error");
        redirect("dashboard.php");
    }
}

$reasons = ['no_show', 'poor_quality', 'rude_behavior', 'fraud', 'other'];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = $_POST['reason'] ?? '';
    $details = trim($_POST['details'] ?? '');
    if (!in_array($reason, $reasons)) $errors[] = "Please choose a reason.";
    if (strlen($details) < 15) $errors[] = "Please describe the problem in at least 15 characters.";
    if (strlen($details) > 1000) $errors[] = "Details must be under 1000 characters.";

    // Block duplicate open reports against the same person by the same reporter.
    $stmt = $conn->prepare("SELECT id FROM reports WHERE reporter_id = ? AND reported_user_id = ? AND status = 'open'");
    $stmt->bind_param("ii", $user['id'], $target_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) $errors[] = "You already have an open report against this user. The admin will review it soon.";
    $stmt->close();

    if (empty($errors)) {
        $oid = $order ? $order['id'] : null;
        $stmt = $conn->prepare("INSERT INTO reports (reporter_id, reported_user_id, order_id, reason, details) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiss", $user['id'], $target_id, $oid, $reason, $details);
        $stmt->execute();
        $stmt->close();
        set_flash("Report submitted. Our admin team will review it.", "success");
        redirect($order ? "order_detail.php?id=" . $order['id'] : "dashboard.php");
    }
}

$page_title = "Report user — GigMitra";
require "includes/header.php";
?>
<section class="wrap page-narrow">
  <h1>Report <?= h($target['name']) ?></h1>
  <?php if ($order): ?><p class="note">About order #<?= (int)$order['id'] ?> &mdash; <?= h($order['item_title']) ?></p><?php endif; ?>
  <?php if ($errors): ?>
    <div class="flash flash-error form-errors"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <form class="form-grid card-form" method="post" action="report_user.php" novalidate>
    <input type="hidden" name="user_id" value="<?= (int)$target_id ?>">
    <input type="hidden" name="order_id" value="<?= (int)$order_id ?>">
    <label>Reason
      <select name="reason" required>
        <option value="">Choose a reason...</option>
        <?php foreach ($reasons as $r): ?>
          <option value="<?= $r ?>" <?= ($_POST['reason'] ?? '') === $r ? 'selected' : '' ?>><?= h(report_reason_label($r)) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>What happened? <textarea name="details" rows="5" maxlength="1000" required><?= h($_POST['details'] ?? '') ?></textarea></label>
    <div class="form-actions">
      <button class="btn-danger" type="submit">Submit report</button>
      <a class="btn-secondary" href="javascript:history.back()">Cancel</a>
    </div>
  </form>
</section>
<?php require "includes/footer.php"; ?>
