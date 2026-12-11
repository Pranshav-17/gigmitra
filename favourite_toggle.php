<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['customer']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect("favourites.php");

$type = $_POST['item_type'] ?? '';
$id = (int) ($_POST['item_id'] ?? 0);
if (!in_array($type, ['gig', 'service']) || $id < 1) redirect("favourites.php");

$stmt = $conn->prepare("SELECT 1 FROM favourites WHERE user_id = ? AND item_type = ? AND item_id = ?");
$stmt->bind_param("isi", $user['id'], $type, $id);
$stmt->execute();
$exists = $stmt->get_result()->num_rows > 0;
$stmt->close();
if ($exists) {
    $stmt = $conn->prepare("DELETE FROM favourites WHERE user_id = ? AND item_type = ? AND item_id = ?");
    set_flash("Removed from your saved list.", "success");
} else {
    $stmt = $conn->prepare("INSERT INTO favourites (user_id, item_type, item_id) VALUES (?, ?, ?)");
    set_flash("Saved! Find it under Saved in the menu.", "success");
}
$stmt->bind_param("isi", $user['id'], $type, $id);
$stmt->execute();
$stmt->close();
redirect(safe_return("favourites.php"));
