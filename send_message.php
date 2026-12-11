<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_login($user);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect("dashboard.php");
}

$order_id = (int) $_POST['order_id'];
$body = trim($_POST['body'] ?? '');

$stmt = $conn->prepare("SELECT buyer_id, seller_id FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    http_response_code(404);
    die("Order not found.");
}
if ($user['id'] != $order['buyer_id'] && $user['id'] != $order['seller_id']) {
    http_response_code(403);
    die("Not allowed.");
}

$body = mb_substr($body, 0, 1500);
if ($body !== '' && too_fast('msg', 2)) {
    set_flash("You are sending messages too quickly. Please wait a moment.", "error");
    redirect("order_detail.php?id=" . $order_id);
}
if ($body !== '') {
    $stmt = $conn->prepare("INSERT INTO messages (order_id, sender_id, body) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $order_id, $user['id'], $body);
    $stmt->execute();
    $stmt->close();
    $other = $user['id'] == $order['buyer_id'] ? $order['seller_id'] : $order['buyer_id'];
    notify($conn, $other, "New message on order #$order_id from " . explode(' ', $user['name'])[0] . ".", "order_detail.php?id=" . $order_id);
}

redirect("order_detail.php?id=" . $order_id);
