<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_role($user, ['provider']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect("provider_listings.php");
}

$type = $_POST['type'] ?? '';
$id = (int) ($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';

// Pick the table from a fixed list — never put user input straight into a table name.
$table = ($type === 'gig') ? 'gigs' : (($type === 'service') ? 'local_services' : null);
if ($table === null || !in_array($action, ['toggle', 'delete'])) {
    redirect("provider_listings.php");
}

// "AND user_id = ?" in every query means providers can only touch their own listings.
if ($action === 'toggle') {
    $stmt = $conn->prepare("UPDATE $table SET status = IF(status = 'active', 'paused', 'active') WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $id, $user['id']);
    $stmt->execute();
    $stmt->close();
    set_flash("Listing status updated.", "success");
    redirect("provider_listings.php");
}

// Delete: refuse if customers already ordered it, so order history stays intact.
$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM orders WHERE item_type = ? AND item_id = ?");
$stmt->bind_param("si", $type, $id);
$stmt->execute();
$has_orders = $stmt->get_result()->fetch_assoc()['c'] > 0;
$stmt->close();

if ($has_orders) {
    set_flash("This listing already has orders, so it can't be deleted. Pause it instead.", "error");
    redirect("provider_listings.php");
}

$stmt = $conn->prepare("DELETE FROM $table WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $user['id']);
$stmt->execute();
$stmt->close();
set_flash("Listing deleted.", "success");
redirect("provider_listings.php");
