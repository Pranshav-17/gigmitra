<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect("admin_reports.php");

$id = (int) ($_POST['report_id'] ?? 0);
$action = $_POST['action'] ?? '';
$note = substr(trim($_POST['admin_note'] ?? ''), 0, 500);
if (!in_array($action, ['resolve', 'resolve_disable', 'dismiss'])) redirect("admin_reports.php");

$new_status = ($action === 'dismiss') ? 'dismissed' : 'resolved';
$stmt = $conn->prepare("UPDATE reports SET status = ?, admin_note = ?, handled_by = ?, resolved_at = NOW()
                         WHERE id = ? AND status = 'open'");
$stmt->bind_param("ssii", $new_status, $note, $user['id'], $id);
$stmt->execute();
$changed = $stmt->affected_rows;
$stmt->close();

if ($changed && $action === 'resolve_disable') {
    $stmt = $conn->prepare("UPDATE users SET is_active = 0 WHERE role <> 'admin' AND id = (SELECT reported_user_id FROM reports WHERE id = ?)");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}
if ($changed) {
    $stmt = $conn->prepare("SELECT reporter_id, reported_user_id FROM reports WHERE id = ?");
    $stmt->bind_param("i", $id); $stmt->execute();
    $rp = $stmt->get_result()->fetch_assoc(); $stmt->close();
    audit($conn, $user['id'], 'report_' . $new_status . ($action === 'resolve_disable' ? '_disable' : ''), 'report', $id, $note);
    notify($conn, $rp['reporter_id'], "Your report #$id was $new_status." . ($note ? " Note: $note" : ""), "dashboard.php");
    if ($action === 'resolve_disable') notify($conn, $rp['reported_user_id'], "Your account was disabled after a report review.", null);
}
set_flash($changed ? "Report " . $new_status . "." : "That report was already handled.", $changed ? "success" : "error");
redirect("admin_reports.php");
