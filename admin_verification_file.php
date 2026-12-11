<?php
// Streams a verification document to the admin only (the uploads/verification folder is not public).
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
$id = (int) ($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT file_path FROM provider_verifications WHERE id = ?");
$stmt->bind_param("i", $id); $stmt->execute();
$row = $stmt->get_result()->fetch_assoc(); $stmt->close();
$file = $row ? realpath(__DIR__ . '/' . $row['file_path']) : false;
$base = realpath(__DIR__ . '/uploads/verification');
if (!$file || !$base || strpos($file, $base) !== 0) error_page(404, "File not found", "No document is stored for this request.");
$info = getimagesize($file);
ob_end_clean();
header("Content-Type: " . ($info['mime'] ?? 'application/octet-stream'));
header("X-Content-Type-Options: nosniff");
readfile($file);
