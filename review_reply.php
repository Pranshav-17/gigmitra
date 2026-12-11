<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['provider']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect("provider_reviews.php");
$id = (int) ($_POST['review_id'] ?? 0);
$reply = mb_substr(trim($_POST['reply'] ?? ''), 0, 500);
if (mb_strlen($reply) < 5) { set_flash("Please write a reply of at least 5 characters.", "error"); redirect("provider_reviews.php"); }
$stmt = $conn->prepare("UPDATE reviews r JOIN orders o ON o.id = r.order_id SET r.provider_reply = ?, r.reply_at = NOW()
                         WHERE r.id = ? AND o.seller_id = ? AND r.provider_reply IS NULL AND r.is_hidden = 0");
$stmt->bind_param("sii", $reply, $id, $user['id']);
$stmt->execute();
if ($stmt->affected_rows) {
    $stmt2 = $conn->prepare("SELECT reviewer_id, order_id FROM reviews WHERE id = ?");
    $stmt2->bind_param("i", $id); $stmt2->execute();
    $rv = $stmt2->get_result()->fetch_assoc();
    notify($conn, $rv['reviewer_id'], $user['name'] . " replied to your review.", "order_detail.php?id=" . $rv['order_id']);
    set_flash("Reply posted.", "success");
} else set_flash("You can't reply to that review.", "error");
redirect("provider_reviews.php");
