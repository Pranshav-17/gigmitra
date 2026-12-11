<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_login($user);

$service_id = (int) ($_POST['service_id'] ?? $_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT s.*, u.name AS provider_name, u.is_active AS provider_active
                         FROM local_services s JOIN users u ON u.id = s.user_id WHERE s.id = ?");
$stmt->bind_param("i", $service_id);
$stmt->execute();
$service = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$service) {
    error_page(404, "Service not found", "This service does not exist.");
}
if ($user['role'] !== 'customer') {
    set_flash("Only customers can book services.", "error");
    redirect("service_detail.php?id=" . $service_id);
}
if ($service['status'] !== 'active' || !$service['provider_active']) {
    set_flash("This service is not available right now.", "error");
    redirect("service_detail.php?id=" . $service_id);
}

$date = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d', strtotime('+1 day'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false || $date < date('Y-m-d') || $date > date('Y-m-d', strtotime('+60 days'))) {
    $date = date('Y-m-d', strtotime('+1 day'));
}
$slots = available_slots($conn, $service, $date);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['time'])) {
    $time = $_POST['time'];
    $notes = mb_substr(trim($_POST['notes'] ?? ''), 0, 500);
    if (!in_array($time, $slots, true)) {
        set_flash("That time slot is no longer available. Please pick another one.", "error");
        redirect("book_service.php?id=$service_id&date=$date");
    }
    list($discount, $coupon_error, $coupon) = apply_coupon($conn, $_POST['coupon'] ?? '', (int) $service['base_price']);
    if ($coupon_error) {
        set_flash($coupon_error, "error");
        redirect("book_service.php?id=$service_id&date=$date");
    }
    $code = $coupon ? $coupon['code'] : null;
    $scheduled = $date . ' ' . $time . ':00';
    $commission = calculate_commission($service['base_price']);

    $stmt = $conn->prepare("INSERT INTO orders
        (buyer_id, seller_id, item_type, item_id, item_title, price, commission_amount, scheduled_date_time, requirements, coupon_code, discount_amount)
        VALUES (?, ?, 'service', ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiisiisssi", $user['id'], $service['user_id'], $service['id'], $service['title'],
                       $service['base_price'], $commission, $scheduled, $notes, $code, $discount);
    $stmt->execute();
    $order_id = $stmt->insert_id;
    $stmt->close();
    if ($coupon) {
        $stmt = $conn->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = ?");
        $stmt->bind_param("i", $coupon['id']);
        $stmt->execute();
    }
    notify($conn, $service['user_id'], "New booking #$order_id: " . $service['title'] . " on " . date('d M, g:i A', strtotime($scheduled)), "order_detail.php?id=$order_id");

    set_flash("Slot reserved! Complete the payment to confirm your booking.", "success");
    redirect("pay_order.php?id=" . $order_id);
}

$page_title = "Book — " . $service['title'];
require "includes/header.php";
?>

<section class="auth-wrap">
  <div class="auth-card auth-card-wide">
    <h1>Book: <?= h($service['title']) ?></h1>
    <p class="auth-sub">&#8377;<?= (int)$service['base_price'] ?> &middot; <?= (int)$service['duration_minutes'] ?> minutes &middot; <?= h($service['city']) ?> &middot; by <?= h($service['provider_name']) ?></p>

    <form class="date-pick" method="get" action="book_service.php">
      <input type="hidden" name="id" value="<?= (int)$service['id'] ?>">
      <label>Choose a date
        <input type="date" name="date" value="<?= h($date) ?>" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+60 days')) ?>" onchange="this.form.submit()">
      </label>
      <button class="btn-secondary btn-small" type="submit">Show times</button>
    </form>

    <?php if (!$slots): ?>
      <p class="empty-note">No free time on <?= h(date('l, d M', strtotime($date))) ?>. Please try another date.</p>
    <?php else: ?>
    <form class="form-grid" method="post" action="book_service.php">
      <input type="hidden" name="service_id" value="<?= (int)$service['id'] ?>">
      <input type="hidden" name="date" value="<?= h($date) ?>">
      <span class="form-label">Available times on <?= h(date('l, d M', strtotime($date))) ?></span>
      <div class="slot-grid">
        <?php foreach ($slots as $i => $t): ?>
          <label class="slot"><input type="radio" name="time" value="<?= h($t) ?>" required <?= $i === 0 ? 'checked' : '' ?>><span><?= h(date('g:i A', strtotime($t))) ?></span></label>
        <?php endforeach; ?>
      </div>
      <label>Notes for the provider (optional)
        <textarea name="notes" rows="3" maxlength="500" placeholder="e.g. Please call before arriving"></textarea>
      </label>
      <label>Coupon code (optional)
        <input type="text" name="coupon" maxlength="30" placeholder="e.g. WELCOME10" autocomplete="off">
      </label>
      <div class="price-summary"><span>Total</span><strong>&#8377;<?= (int)$service['base_price'] ?></strong></div>
      <button class="btn-primary btn-local btn-block" type="submit">Reserve slot and pay</button>
    </form>
    <?php endif; ?>
  </div>
</section>

<?php require "includes/footer.php"; ?>
