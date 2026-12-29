<?php
// Step 1 of payment: create a Razorpay order on the server, then show the checkout.
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_role($user, ['customer']);

$order_id = (int) ($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND buyer_id = ?");
$stmt->bind_param("ii", $order_id, $user['id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) { http_response_code(404); die("<h1>404 — Order not found</h1>"); }
if ($order['payment_status'] !== 'unpaid' || $order['status'] === 'cancelled') {
    set_flash("This order doesn't need a payment.", "error");
    redirect("order_detail.php?id=" . $order_id);
}

$payable = payable_amount($order);   // price minus any coupon discount
$amount_paise = $payable * 100;      // Razorpay amounts are in paise

$mode = RAZORPAY_DEMO_MODE ? 'demo' : 'razorpay';

// Reuse an open attempt for the same amount, so refreshing this page doesn't pile up payment rows.
$stmt = $conn->prepare("SELECT razorpay_order_id FROM payments WHERE order_id = ? AND buyer_id = ? AND status = 'created' AND amount = ? AND mode = ?
                         AND created_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE) ORDER BY id DESC LIMIT 1");
$stmt->bind_param("iiis", $order_id, $user['id'], $payable, $mode);
$stmt->execute();
$open = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($open) {
    $rzp_order_id = $open['razorpay_order_id'];
} else {
  // Older unfinished attempts (or ones with a different amount, e.g. after a coupon) are retired.
  $stmt = $conn->prepare("UPDATE payments SET status = 'failed' WHERE order_id = ? AND status = 'created'");
  $stmt->bind_param("i", $order_id);
  $stmt->execute();
  $stmt->close();
  if (RAZORPAY_DEMO_MODE) {
    $rzp_order_id = "order_demo" . $order_id . bin2hex(random_bytes(4));
  } else {
    // Server-to-server call: create the order with Razorpay using the secret key.
    if (!function_exists('curl_init')) {
        error_log("GigMitra: PHP cURL extension is off, cannot reach Razorpay.");
        set_flash("Payments are not available: the PHP cURL extension is turned off on this server.", "error");
        redirect("order_detail.php?id=" . $order_id);
    }
    $payload = json_encode(["amount" => $amount_paise, "currency" => "INR", "receipt" => "gigmitra_" . $order_id]);
    $ch = curl_init("https://api.razorpay.com/v1/orders");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
        CURLOPT_USERPWD => RAZORPAY_KEY_ID . ":" . RAZORPAY_KEY_SECRET,
        CURLOPT_TIMEOUT => 20,
    ]);
    // XAMPP on Windows usually has no certificate list set up for cURL, which makes every
    // secure call fail. Use the certificate bundle that XAMPP itself ships with.
    if (!ini_get('curl.cainfo')) {
        $xampp = dirname(rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/'));
        foreach ([$xampp . '/apache/bin/curl-ca-bundle.crt', $xampp . '/php/extras/ssl/cacert.pem'] as $ca) {
            if (is_file($ca)) { curl_setopt($ch, CURLOPT_CAINFO, $ca); break; }
        }
    }
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    $data = json_decode((string) $resp, true);
    if ($code !== 200 || empty($data['id'])) {
        $why = $curl_error !== '' ? $curl_error : ($data['error']['description'] ?? "HTTP $code");
        error_log("GigMitra: Razorpay order creation failed for order $order_id: $why");
        // While developing, show the real reason (for example a wrong key) so it can be fixed quickly.
        set_flash("Could not start the payment. Please try again." . (APP_ENV !== 'production' ? " (Razorpay: $why)" : ""), "error");
        redirect("order_detail.php?id=" . $order_id);
    }
    $rzp_order_id = $data['id'];
  }

  // Remember this attempt. The verify step checks the amount and order id against THIS row,
  // never against anything the browser sends.
  $stmt = $conn->prepare("INSERT INTO payments (order_id, buyer_id, amount, razorpay_order_id, mode) VALUES (?, ?, ?, ?, ?)");
  $stmt->bind_param("iiiss", $order_id, $user['id'], $payable, $rzp_order_id, $mode);
  $stmt->execute();
  $stmt->close();
}

$page_title = "Pay for order #" . $order_id . " — GigMitra";
require "includes/header.php";
?>
<section class="wrap page-narrow">
  <h1>Pay for your order</h1>
  <div class="card-form">
    <p><strong><?= h($order['item_title']) ?></strong> &mdash; order #<?= (int)$order_id ?></p>
    <p class="pay-amount">&#8377;<?= (int)$payable ?></p>
    <?php if ($order['discount_amount'] > 0): ?><p class="note">Price &#8377;<?= (int)$order['price'] ?> &minus; coupon <?= h($order['coupon_code']) ?> &#8377;<?= (int)$order['discount_amount'] ?></p><?php endif; ?>
    <?php if ($order['package_name']): ?><p class="note">Package: <?= h(ucfirst($order['package_name'])) ?><?= $order['addons_text'] ? ' &middot; Extras: ' . h($order['addons_text']) : '' ?></p><?php endif; ?>
    <p class="note">Includes the platform fee. The provider is paid after the work is completed.</p>

    <form id="verify-form" method="post" action="payment_verify.php">
      <input type="hidden" name="order_id" value="<?= (int)$order_id ?>">
      <input type="hidden" name="razorpay_order_id" value="<?= h($rzp_order_id) ?>">
      <input type="hidden" name="razorpay_payment_id" id="rzp_pid" value="">
      <input type="hidden" name="razorpay_signature" id="rzp_sig" value="">
    </form>

    <?php if (RAZORPAY_DEMO_MODE): ?>
      <p class="flash flash-info">Demo mode: no real money moves. Add your Razorpay test keys in <code>config.local.php</code> to use the real checkout.</p>
      <button class="btn-primary" id="pay-btn" type="button"
              onclick="this.disabled=true;this.textContent='Processing...';document.getElementById('rzp_pid').value='pay_demo'+Date.now();document.getElementById('verify-form').submit();">Pay &#8377;<?= (int)$payable ?> (demo)</button>
    <?php else: ?>
      <p id="pay-error" class="flash flash-error" hidden></p>
      <button class="btn-primary" id="pay-btn" type="button">Pay &#8377;<?= (int)$payable ?> with Razorpay</button>
      <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
      <script>
        var options = {
          key: <?= json_encode(RAZORPAY_KEY_ID) ?>,
          amount: <?= (int)$amount_paise ?>,
          currency: "INR",
          name: "GigMitra",
          description: <?= json_encode($order['item_title']) ?>,
          order_id: <?= json_encode($rzp_order_id) ?>,
          prefill: { name: <?= json_encode($user['name']) ?>, email: <?= json_encode($user['email']) ?>, contact: <?= json_encode($user['phone']) ?> },
          theme: { color: "#14213D" },
          handler: function (resp) {
            document.getElementById('rzp_pid').value = resp.razorpay_payment_id;
            document.getElementById('rzp_sig').value = resp.razorpay_signature;
            document.getElementById('verify-form').submit();
          }
        };
        document.getElementById('pay-btn').onclick = function () {
          var rzp = new Razorpay(options);
          rzp.on('payment.failed', function (r) {
            var m = document.getElementById('pay-error');
            m.textContent = 'Payment failed: ' + ((r.error && r.error.description) || 'please try again or use another method.');
            m.hidden = false;
          });
          rzp.open();
        };
      </script>
    <?php endif; ?>
    <p><a class="text-link" href="order_detail.php?id=<?= (int)$order_id ?>">&larr; Back to order</a></p>
  </div>
</section>
<?php require "includes/footer.php"; ?>
