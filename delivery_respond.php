<?php
// Customer accepts a delivery (order completes) or asks for a revision.
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['customer']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect("dashboard.php");

$delivery_id = (int) ($_POST['delivery_id'] ?? 0);
$action = $_POST['action'] ?? '';
$feedback = trim($_POST['feedback'] ?? '');

$stmt = $conn->prepare("SELECT d.*, o.buyer_id, o.seller_id, o.status AS order_status FROM deliveries d JOIN orders o ON o.id = d.order_id WHERE d.id = ? AND o.buyer_id = ?");
$stmt->bind_param("ii", $delivery_id, $user['id']);
$stmt->execute();
$d = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$d) error_page(404, "Delivery not found", "This delivery does not exist.");
$back = "order_detail.php?id=" . $d['order_id'];
if ($d['status'] !== 'submitted' || $d['order_status'] !== 'in_progress') { set_flash("This delivery has already been answered.", "error"); redirect($back); }

if ($action === 'accept') {
    $stmt = $conn->prepare("UPDATE deliveries SET status = 'accepted', responded_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $delivery_id); $stmt->execute();
    $stmt = $conn->prepare("UPDATE orders SET status = 'completed' WHERE id = ?");
    $stmt->bind_param("i", $d['order_id']); $stmt->execute();
    notify($conn, $d['seller_id'], "Order #" . $d['order_id'] . " was accepted and is now completed. Your earnings were updated.", $back);
    set_flash("Delivery accepted. Please leave a review for the provider.", "success");
    redirect($back . "#review");
}
if ($action === 'revision') {
    if (strlen($feedback) < 10) { set_flash("Please tell the provider what to change (at least 10 characters).", "error"); redirect($back); }
    $feedback = mb_substr($feedback, 0, 1000);
    $stmt = $conn->prepare("UPDATE deliveries SET status = 'revision_requested', feedback = ?, responded_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $feedback, $delivery_id); $stmt->execute();
    notify($conn, $d['seller_id'], "The customer asked for changes on order #" . $d['order_id'] . ".", $back);
    set_flash("Revision requested.", "success");
    redirect($back);
}
redirect($back);
