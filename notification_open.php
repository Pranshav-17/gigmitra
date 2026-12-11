<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_login($user);
$id = (int) ($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT link FROM notifications WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $user['id']);
$stmt->execute();
$n = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$n) redirect("notifications.php");
$stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$link = $n['link'];
redirect(($link && preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_=&%.-]*)?$/', $link)) ? $link : "notifications.php");
