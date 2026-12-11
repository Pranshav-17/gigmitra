<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect("admin_reviews.php");
$id = (int) ($_POST['review_id'] ?? 0);
$stmt = $conn->prepare("DELETE FROM reviews WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();
audit($conn, $user['id'], 'review_deleted', 'review', $id, "Deleted review #$id");
set_flash("Review deleted.", "success");
redirect("admin_reviews.php");
