<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect("admin_reviews.php");
$id = (int) ($_POST['review_id'] ?? 0);
$stmt = $conn->prepare("UPDATE reviews SET is_hidden = 1 - is_hidden WHERE id = ?");
$stmt->bind_param("i", $id); $stmt->execute(); $stmt->close();
audit($conn, $user['id'], 'review_toggle_hidden', 'review', $id, "Toggled visibility of review #$id");
set_flash("Review visibility changed.", "success");
redirect(safe_return("admin_reviews.php"));
