<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_role($user, ['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect("admin_panel.php");
}

$target_id = (int) $_POST['user_id'];

$stmt = $conn->prepare("UPDATE users SET is_approved = 1 WHERE id = ? AND role = 'provider'");
$stmt->bind_param("i", $target_id);
$stmt->execute();
$stmt->close();
audit($conn, $user['id'], 'provider_approved', 'user', $target_id, "Approved provider #$target_id");
notify($conn, $target_id, "Your provider account was approved. You can now post gigs and services!", "provider_listings.php");

set_flash("Provider approved.", "success");
redirect(safe_return("admin_panel.php"));
