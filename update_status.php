<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_login($user);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect("dashboard.php");

$order_id = (int) ($_POST['order_id'] ?? 0);
$new_status = $_POST['status'] ?? '';

$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$order) error_page(404, "Order not found", "This order does not exist.");

$is_seller = $user['id'] == $order['seller_id'];
$is_buyer = $user['id'] == $order['buyer_id'];
if (!$is_seller && !$is_buyer) error_page(403, "Not allowed", "You are not part of this order.");

// Only the provider moves an order forward; either side may cancel while it is still early.
$forward = ['pending' => 'accepted', 'accepted' => 'in_progress', 'in_progress' => 'completed'];
$back = "order_detail.php?id=" . $order_id;
$other = $is_seller ? $order['buyer_id'] : $order['seller_id'];

if ($new_status === 'cancelled' && in_array($order['status'], ['pending', 'accepted'])) {
    $stmt = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
    $stmt->bind_param("i", $order_id); $stmt->execute(); $stmt->close();
    $msg = "Order #$order_id was cancelled.";
    if ($order['payment_status'] === 'paid') {
        $msg .= refund_order($conn, $order_id) ? " The payment has been refunded." : " The refund could not be processed automatically; support will help.";
    }
    notify($conn, $other, $msg, $back);
    set_flash($msg, "success");
    redirect($back);
}

if (!$is_seller || ($forward[$order['status']] ?? null) !== $new_status) {
    set_flash("That status change is not allowed.", "error");
    redirect($back);
}
if ($new_status === 'in_progress' && $order['payment_status'] !== 'paid') {
    set_flash("The customer has not paid yet. You can start work once payment is received.", "error");
    redirect($back);
}
if ($new_status === 'completed' && $order['item_type'] === 'gig') {
    set_flash("For online gigs, deliver the work from the order page. The order completes when the customer accepts it.", "error");
    redirect($back);
}

$stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
$stmt->bind_param("si", $new_status, $order_id);
$stmt->execute();
$stmt->close();
$label = str_replace('_', ' ', $new_status);
notify($conn, $order['buyer_id'], "Your order #$order_id is now $label.", $back);
set_flash("Order marked as $label.", "success");
redirect($back);
