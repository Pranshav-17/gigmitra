<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect("admin_verifications.php");
$id = (int) ($_POST['id'] ?? 0); $action = $_POST['action'] ?? '';
$note = mb_substr(trim($_POST['admin_note'] ?? ''), 0, 250);
$stmt = $conn->prepare("SELECT * FROM provider_verifications WHERE id = ? AND status = 'pending'");
$stmt->bind_param("i", $id); $stmt->execute();
$v = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$v || !in_array($action, ['approve', 'reject'])) { set_flash("That request was already handled.", "error"); redirect("admin_verifications.php"); }
$new = $action === 'approve' ? 'approved' : 'rejected';
$stmt = $conn->prepare("UPDATE provider_verifications SET status = ?, admin_note = ?, reviewed_at = NOW() WHERE id = ?");
$stmt->bind_param("ssi", $new, $note, $id); $stmt->execute(); $stmt->close();
if ($new === 'approved') {
    $stmt = $conn->prepare("UPDATE users SET is_verified = 1 WHERE id = ? AND role = 'provider'");
    $stmt->bind_param("i", $v['provider_id']); $stmt->execute(); $stmt->close();
}
notify($conn, $v['provider_id'], $new === 'approved' ? "Your ID was verified. You now have the Verified badge!" : "Your ID verification was rejected." . ($note ? " Reason: $note" : ""), "provider_verification.php");
audit($conn, $user['id'], 'verification_' . $new, 'user', $v['provider_id'], "Document #$id");
set_flash("Verification $new.", "success");
redirect("admin_verifications.php");
