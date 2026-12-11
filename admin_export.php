<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
$type = $_GET['type'] ?? '';
$queries = [
 'users' => "SELECT id, name, email, role, phone, city, is_approved, is_active, is_verified, created_at FROM users ORDER BY id",
 'orders' => "SELECT o.id, o.created_at, b.name AS customer, s.name AS provider, o.item_type, o.item_title, o.price, o.discount_amount, o.commission_amount, o.status, o.payment_status FROM orders o JOIN users b ON b.id = o.buyer_id JOIN users s ON s.id = o.seller_id ORDER BY o.id",
 'payments' => "SELECT id, order_id, amount, currency, mode, status, razorpay_order_id, razorpay_payment_id, created_at, paid_at FROM payments ORDER BY id",
 'reviews' => "SELECT r.id, r.order_id, u.name AS reviewer, r.rating, r.comment, r.provider_reply, r.is_hidden, r.created_at FROM reviews r JOIN users u ON u.id = r.reviewer_id ORDER BY r.id",
];
if (!isset($queries[$type])) error_page(404, "Unknown export", "Choose an export from the analytics page.");
audit($conn, $user['id'], 'export_csv', 'export', null, "Exported $type");
$res = $conn->query($queries[$type]);
ob_end_clean();
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=gigmitra_{$type}_" . date('Ymd') . ".csv");
$out = fopen("php://output", "w");
fwrite($out, "\xEF\xBB\xBF");   // BOM so Excel reads UTF-8 correctly
$first = true;
while ($row = $res->fetch_assoc()) {
    if ($first) { fputcsv($out, array_keys($row)); $first = false; }
    // Stop spreadsheet formula injection: a cell starting with = + - @ would run as a formula in Excel.
    fputcsv($out, array_map(function ($v) { return (is_string($v) && preg_match('/^[=+\-@\t\r]/', $v)) ? "'" . $v : $v; }, $row));
}
fclose($out);
