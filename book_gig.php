<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_login($user);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect("gig_list.php");
}

$gig_id = (int) ($_POST['gig_id'] ?? 0);

$stmt = $conn->prepare("SELECT g.*, u.is_active AS provider_active FROM gigs g JOIN users u ON u.id = g.user_id WHERE g.id = ?");
$stmt->bind_param("i", $gig_id);
$stmt->execute();
$gig = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$gig) {
    error_page(404, "Gig not found", "This gig does not exist.");
}
if ($user['role'] !== 'customer') {
    set_flash("Only customers can book gigs.", "error");
    redirect("gig_detail.php?id=" . $gig_id);
}
if ($gig['status'] !== 'active' || !$gig['provider_active']) {
    set_flash("This gig is not available right now.", "error");
    redirect("gig_detail.php?id=" . $gig_id);
}

// Price comes from the database (never from the browser): the chosen package + the chosen extras.
$price = (int) $gig['base_price'];
$package = null;
$tier = $_POST['package'] ?? '';
if ($tier !== '') {
    $stmt = $conn->prepare("SELECT * FROM gig_packages WHERE gig_id = ? AND tier = ?");
    $stmt->bind_param("is", $gig_id, $tier);
    $stmt->execute();
    $package = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$package) {
        set_flash("Please choose one of the packages.", "error");
        redirect("gig_detail.php?id=" . $gig_id);
    }
    $price = (int) $package['price'];
}
$addon_texts = [];
foreach ((array) ($_POST['addons'] ?? []) as $aid) {
    $stmt = $conn->prepare("SELECT title, price FROM gig_addons WHERE id = ? AND gig_id = ?");
    $aid = (int) $aid;
    $stmt->bind_param("ii", $aid, $gig_id);
    $stmt->execute();
    if ($a = $stmt->get_result()->fetch_assoc()) {
        $price += (int) $a['price'];
        $addon_texts[] = $a['title'] . " (+Rs. " . (int) $a['price'] . ")";
    }
    $stmt->close();
}
$addons_text = $addon_texts ? implode(", ", $addon_texts) : null;
$package_name = $package ? $package['tier'] : null;

list($discount, $coupon_error, $coupon) = apply_coupon($conn, $_POST['coupon'] ?? '', $price);
if ($coupon_error) {
    set_flash($coupon_error, "error");
    redirect("gig_detail.php?id=" . $gig_id);
}
$code = $coupon ? $coupon['code'] : null;

$commission = calculate_commission($price);
$stmt = $conn->prepare("INSERT INTO orders (buyer_id, seller_id, item_type, item_id, item_title, price, commission_amount, package_name, addons_text, coupon_code, discount_amount)
                         VALUES (?, ?, 'gig', ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("iiisiisssi", $user['id'], $gig['user_id'], $gig['id'], $gig['title'], $price, $commission, $package_name, $addons_text, $code, $discount);
$stmt->execute();
$order_id = $stmt->insert_id;
$stmt->close();
if ($coupon) {
    $stmt = $conn->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = ?");
    $stmt->bind_param("i", $coupon['id']);
    $stmt->execute();
}
notify($conn, $gig['user_id'], "New order #$order_id: " . $gig['title'] . " (waiting for the customer's payment)", "order_detail.php?id=$order_id");

set_flash("Order placed! Complete the payment so the provider can start.", "success");
redirect("pay_order.php?id=" . $order_id);
