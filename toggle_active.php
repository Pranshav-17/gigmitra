<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_role($user, ['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect("admin_panel.php");
}

$target_id = (int) $_POST['user_id'];

// Flip is_active between 0 and 1 in a single SQL statement, rather
// than reading it into PHP first — "1 - is_active" turns 1 into 0
// and 0 into 1.
$stmt = $conn->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ? AND role <> 'admin'");
$stmt->bind_param("i", $target_id);
$stmt->execute();
$stmt->close();
audit($conn, $user['id'], 'account_toggled', 'user', $target_id, "Toggled active status of user #$target_id");

set_flash("Account status updated.", "success");
redirect(safe_return("admin_panel.php"));
