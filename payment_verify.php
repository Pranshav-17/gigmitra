<?php
// Step 2: the browser comes back with a payment id + signature.
// We recompute the signature ourselves — only then is the payment trusted.
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_role($user, ['customer']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect("dashboard.php");

$order_id   = (int) ($_POST['order_id'] ?? 0);
$rzp_order  = trim($_POST['razorpay_order_id'] ?? '');
$rzp_pay    = trim($_POST['razorpay_payment_id'] ?? '');
$rzp_sig    = trim($_POST['razorpay_signature'] ?? '');

// The attempt we recorded on pay_order.php, belonging to this buyer and still unpaid.
$stmt = $conn->prepare("SELECT p.id, p.amount, p.mode, o.price, o.discount_amount, o.seller_id, o.item_title FROM payments p JOIN orders o ON o.id = p.order_id
                         WHERE p.order_id = ? AND p.buyer_id = ? AND p.razorpay_order_id = ?
                           AND p.status = 'created' AND o.payment_status = 'unpaid'");
$stmt->bind_param("iis", $order_id, $user['id'], $rzp_order);
$stmt->execute();
$pay = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pay || $rzp_pay === '' || $pay['amount'] != payable_amount($pay)) {
    set_flash("Payment could not be verified.", "error");
    redirect("order_detail.php?id=" . $order_id);
}

if ($pay['mode'] === 'demo') {
    $valid = RAZORPAY_DEMO_MODE;                       // demo payments only count while in demo mode
} else {
    $expected = hash_hmac('sha256', $rzp_order . '|' . $rzp_pay, RAZORPAY_KEY_SECRET);
    $valid = hash_equals($expected, $rzp_sig);         // constant-time compare
}

if (!$valid) {
    $stmt = $conn->prepare("UPDATE payments SET status = 'failed' WHERE id = ?");
    $stmt->bind_param("i", $pay['id']);
    $stmt->execute();
    set_flash("Payment verification failed. You have not been charged by us; contact support if money was deducted.", "error");
    redirect("order_detail.php?id=" . $order_id);
}

// Atomic: only the first request that flips the order from unpaid to paid wins, so a double
// click / refresh / second tab can never record the same payment twice.
$conn->begin_transaction();
$stmt = $conn->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ? AND payment_status = 'unpaid'");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$won = $stmt->affected_rows === 1;
$stmt->close();
if (!$won) {
    $conn->rollback();
    set_flash("This order is already paid.", "info");
    redirect("order_detail.php?id=" . $order_id);
}
$stmt = $conn->prepare("UPDATE payments SET status = 'paid', razorpay_payment_id = ?, razorpay_signature = ?, paid_at = NOW() WHERE id = ?");
$stmt->bind_param("ssi", $rzp_pay, $rzp_sig, $pay['id']);
$stmt->execute();
$stmt->close();
// Any other abandoned attempts for this order are now dead.
$stmt = $conn->prepare("UPDATE payments SET status = 'failed' WHERE order_id = ? AND status = 'created'");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$stmt->close();
$conn->commit();

notify($conn, $pay['seller_id'], "Payment received for order #$order_id (" . $pay['item_title'] . "). You can start work now.", "order_detail.php?id=$order_id");
set_flash("Payment successful! The provider has been notified to start.", "success");
redirect("order_detail.php?id=" . $order_id);
