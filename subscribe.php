<?php
require_once "config.php";
require_once "includes/functions.php";
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect("index.php");
$email = trim($_POST['email'] ?? '');
if (too_fast('subscribe', 20)) { set_flash("Please wait a few seconds before subscribing again.", "error"); redirect("index.php#newsletter"); }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { set_flash("Please enter a valid email address.", "error"); redirect("index.php#newsletter"); }
$admin = $conn->query("SELECT id, email FROM users WHERE role='admin' ORDER BY id LIMIT 1")->fetch_assoc();
$subject = "Newsletter signup"; $body = "Please add to the newsletter list: " . $email;
$stmt = $conn->prepare("INSERT INTO email_log (user_id, to_email, subject, body) VALUES (?, ?, ?, ?)");
$stmt->bind_param("isss", $admin['id'], $admin['email'], $subject, $body);
$stmt->execute();
set_flash("Thanks for subscribing! You will hear from us soon.");
redirect("index.php");
