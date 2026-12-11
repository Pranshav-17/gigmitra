<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect("admin_disputes.php");

$id = (int) ($_POST['dispute_id'] ?? 0);
$action = $_POST['action'] ?? '';
$note = mb_substr(trim($_POST['admin_note'] ?? ''), 0, 250);
$stmt = $conn->prepare("SELECT d.*, o.buyer_id, o.seller_id, o.status AS order_status FROM disputes d JOIN orders o ON o.id = d.order_id WHERE d.id = ? AND d.status = 'open'");
$stmt->bind_param("i", $id);
$stmt->execute();
$d = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$d || !in_array($action, ['refund', 'reject'])) { set_flash("That dispute was already handled.", "error"); redirect("admin_disputes.php"); }

$link = "order_detail.php?id=" . $d['order_id'];
if ($action === 'refund') {
    if (!refund_order($conn, $d['order_id'])) { set_flash("The refund could not be processed. Check the payment record.", "error"); redirect("admin_disputes.php"); }
    if (in_array($d['order_status'], ['pending', 'accepted', 'in_progress'])) {
        $stmt = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
        $stmt->bind_param("i", $d['order_id']); $stmt->execute();
    }
    $new = 'refunded';
    notify($conn, $d['buyer_id'], "Your dispute on order #" . $d['order_id'] . " was accepted and the payment was refunded." . ($note ? " Note: $note" : ""), $link);
    notify($conn, $d['seller_id'], "The dispute on order #" . $d['order_id'] . " was decided in the customer's favour (refunded)." . ($note ? " Note: $note" : ""), $link);
} else {
    $new = 'rejected';
    notify($conn, $d['buyer_id'], "Your dispute on order #" . $d['order_id'] . " was rejected." . ($note ? " Note: $note" : ""), $link);
    notify($conn, $d['seller_id'], "The dispute on order #" . $d['order_id'] . " was rejected. No refund was made.", $link);
}
$stmt = $conn->prepare("UPDATE disputes SET status = ?, admin_note = ?, handled_by = ?, resolved_at = NOW() WHERE id = ?");
$stmt->bind_param("ssii", $new, $note, $user['id'], $id);
$stmt->execute(); $stmt->close();
audit($conn, $user['id'], 'dispute_' . $new, 'dispute', $id, "Order #" . $d['order_id'] . ($note ? ": $note" : ""));
set_flash("Dispute $new.", "success");
redirect("admin_disputes.php");
