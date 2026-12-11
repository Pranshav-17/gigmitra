<?php
// Razorpay webhook: Razorpay's servers call this URL when a payment is captured, even if the customer
// closed the browser tab before returning to payment_verify.php. Without it, a paid order could stay "unpaid".
// Setup: Razorpay Dashboard -> Settings -> Webhooks -> URL https://YOUR-SITE/razorpay_webhook.php,
// event payment.captured, and put the same secret in GM_RZP_WEBHOOK_SECRET (see config.php).
require_once "config.php";
require_once "includes/functions.php";
ob_end_clean();   // this endpoint answers with plain text, not HTML

$raw = file_get_contents('php://input');
$sig = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';
if (RAZORPAY_WEBHOOK_SECRET === '' || !hash_equals(hash_hmac('sha256', $raw, RAZORPAY_WEBHOOK_SECRET), $sig)) {
    http_response_code(400);
    exit("invalid signature");
}
$event = json_decode($raw, true);
if (($event['event'] ?? '') !== 'payment.captured') { http_response_code(200); exit("ignored"); }

$p = $event['payload']['payment']['entity'] ?? [];
$rzp_order = $p['order_id'] ?? '';
$rzp_pay   = $p['id'] ?? '';
$paise     = (int) ($p['amount'] ?? 0);

$stmt = $conn->prepare("SELECT p.id, p.order_id, p.amount, o.seller_id, o.item_title FROM payments p JOIN orders o ON o.id = p.order_id
                         WHERE p.razorpay_order_id = ? AND p.mode = 'razorpay' AND o.payment_status = 'unpaid'");
$stmt->bind_param("s", $rzp_order); $stmt->execute();
$pay = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$pay || $pay['amount'] * 100 !== $paise) { http_response_code(200); exit("nothing to do"); }   // already paid, unknown order or wrong amount

$conn->begin_transaction();
$stmt = $conn->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ? AND payment_status = 'unpaid'");
$stmt->bind_param("i", $pay['order_id']); $stmt->execute();
if ($stmt->affected_rows === 1) {
    $stmt = $conn->prepare("UPDATE payments SET status = 'paid', razorpay_payment_id = ?, paid_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $rzp_pay, $pay['id']); $stmt->execute();
    $conn->commit();
    notify($conn, $pay['seller_id'], "Payment received for order #" . $pay['order_id'] . " (" . $pay['item_title'] . "). You can start work now.", "order_detail.php?id=" . $pay['order_id']);
} else {
    $conn->rollback();
}
http_response_code(200);
echo "ok";
