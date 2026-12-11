<?php
// A customer opens a payment dispute (refund request) for a paid order.
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['customer']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect("dashboard.php");

$order_id = (int) ($_POST['order_id'] ?? 0);
$reason = trim($_POST['reason'] ?? '');
$back = "order_detail.php?id=" . $order_id;

$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND buyer_id = ?");
$stmt->bind_param("ii", $order_id, $user['id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$order) error_page(404, "Order not found", "This order does not exist.");
if ($order['payment_status'] !== 'paid') { set_flash("Only paid orders can be disputed.", "error"); redirect($back); }
$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM disputes WHERE order_id = ? AND status = 'open'");
$stmt->bind_param("i", $order_id); $stmt->execute();
if ($stmt->get_result()->fetch_assoc()['c'] > 0) { set_flash("You already have an open dispute for this order.", "error"); redirect($back); }
$stmt->close();
if (strlen($reason) < 20) { set_flash("Please explain the problem in at least 20 characters.", "error"); redirect($back); }
$reason = mb_substr($reason, 0, 1000);
$stmt = $conn->prepare("INSERT INTO disputes (order_id, opened_by, reason) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $order_id, $user['id'], $reason);
$stmt->execute(); $stmt->close();
$admins = $conn->query("SELECT id FROM users WHERE role = 'admin'");
while ($a = $admins->fetch_assoc()) notify($conn, $a['id'], "New dispute on order #$order_id", "admin_disputes.php");
notify($conn, $order['seller_id'], "The customer opened a dispute on order #$order_id. The admin will review it.", $back);
set_flash("Dispute submitted. The admin will review it and decide on a refund.", "success");
redirect($back);
