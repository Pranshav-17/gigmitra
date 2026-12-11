<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect("admin_payouts.php");

$id = (int) ($_POST['payout_id'] ?? 0);
$action = $_POST['action'] ?? '';
$ref = mb_substr(trim($_POST['reference'] ?? ''), 0, 60);
$stmt = $conn->prepare("SELECT * FROM payouts WHERE id = ? AND status = 'requested'");
$stmt->bind_param("i", $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$p || !in_array($action, ['pay', 'reject'])) { set_flash("That payout was already handled.", "error"); redirect("admin_payouts.php"); }

if ($action === 'pay') {
    if ($ref === '') { set_flash("Please enter the payment reference (UTR) before marking it as paid.", "error"); redirect("admin_payouts.php"); }
    $stmt = $conn->prepare("UPDATE payouts SET status = 'paid', reference = ?, processed_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $ref, $id);
    $stmt->execute();
    notify($conn, $p['provider_id'], "Your payout of Rs. " . $p['amount'] . " has been paid (ref " . $ref . ").", "provider_payouts.php");
    audit($conn, $user['id'], 'payout_paid', 'payout', $id, "Paid payout #$id of Rs. " . $p['amount'] . " ref $ref");
    set_flash("Payout marked as paid.", "success");
} else {
    $note = $ref !== '' ? $ref : 'Rejected by admin';
    $stmt = $conn->prepare("UPDATE payouts SET status = 'rejected', admin_note = ?, processed_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $note, $id);
    $stmt->execute();
    notify($conn, $p['provider_id'], "Your payout request of Rs. " . $p['amount'] . " was rejected: $note", "provider_payouts.php");
    audit($conn, $user['id'], 'payout_rejected', 'payout', $id, "Rejected payout #$id: $note");
    set_flash("Payout rejected.", "success");
}
redirect("admin_payouts.php");
