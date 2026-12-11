<?php
// Provider submits finished work for an online gig.
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['provider']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect("dashboard.php");

$order_id = (int) ($_POST['order_id'] ?? 0);
$message = trim($_POST['message'] ?? '');
$link = trim($_POST['link'] ?? '');
$back = "order_detail.php?id=" . $order_id;

$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND seller_id = ?");
$stmt->bind_param("ii", $order_id, $user['id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$order) error_page(404, "Order not found", "This order does not exist.");

if ($order['item_type'] !== 'gig' || $order['status'] !== 'in_progress' || $order['payment_status'] !== 'paid') {
    set_flash("You can deliver work only for a paid online gig that is in progress.", "error"); redirect($back);
}
$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM deliveries WHERE order_id = ? AND status = 'submitted'");
$stmt->bind_param("i", $order_id); $stmt->execute();
if ($stmt->get_result()->fetch_assoc()['c'] > 0) { set_flash("Your last delivery is still waiting for the customer.", "error"); redirect($back); }
$stmt->close();
if (strlen($message) < 10) { set_flash("Please write a short note (at least 10 characters) about what you are delivering.", "error"); redirect($back); }
if ($link !== '' && (!filter_var($link, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $link))) {
    set_flash("The delivery link must start with http:// or https://", "error"); redirect($back);
}
$message = mb_substr($message, 0, 2000); $link = $link === '' ? null : mb_substr($link, 0, 250);
$stmt = $conn->prepare("INSERT INTO deliveries (order_id, message, link) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $order_id, $message, $link);
$stmt->execute(); $stmt->close();
notify($conn, $order['buyer_id'], "Your order #$order_id has been delivered. Please review it.", $back);
set_flash("Work delivered. The customer can now accept it or ask for changes.", "success");
redirect($back);
