<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_login($user);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect("dashboard.php");
}

$order_id = (int) $_POST['order_id'];
$rating = (int) $_POST['rating'];
$comment = trim($_POST['comment'] ?? '');
if (strlen($comment) > 500) { $comment = substr($comment, 0, 500); }

$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($rating < 1 || $rating > 5) {
    set_flash("Please choose a rating from 1 to 5.", "error");
    redirect("order_detail.php?id=" . $order_id);
}

if (!$order) {
    http_response_code(404);
    die("Order not found.");
}
if ($user['id'] != $order['buyer_id']) {
    http_response_code(403);
    die("Only the customer who placed this order can review it.");
}
if ($order['status'] !== 'completed') {
    set_flash("You can only review a completed order.", "error");
    redirect("order_detail.php?id=" . $order_id);
}

// The "order_id" column has a UNIQUE constraint in the database, so a
// second INSERT for the same order would fail — but we check first
// anyway, so we can show a friendly message instead of a DB error.
$stmt = $conn->prepare("SELECT id FROM reviews WHERE order_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    set_flash("You already reviewed this order.", "error");
    redirect("order_detail.php?id=" . $order_id);
}
$stmt->close();

$stmt = $conn->prepare("INSERT INTO reviews (order_id, reviewer_id, rating, comment) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiis", $order_id, $user['id'], $rating, $comment);
$stmt->execute();
$stmt->close();

set_flash("Thanks for your review!", "success");
redirect("order_detail.php?id=" . $order_id);
