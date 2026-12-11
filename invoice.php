<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_login($user);

$order_id = (int) ($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT o.*, b.name AS buyer_name, b.email AS buyer_email, b.city AS buyer_city, s.name AS seller_name, s.city AS seller_city,
                               (SELECT razorpay_payment_id FROM payments p WHERE p.order_id = o.id AND p.status IN ('paid','refunded') ORDER BY p.id DESC LIMIT 1) AS pay_ref,
                               (SELECT paid_at FROM payments p WHERE p.order_id = o.id AND p.status IN ('paid','refunded') ORDER BY p.id DESC LIMIT 1) AS paid_at
                        FROM orders o JOIN users b ON b.id = o.buyer_id JOIN users s ON s.id = o.seller_id WHERE o.id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$o = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$o) error_page(404, "Invoice not found", "That order does not exist.");
if (!in_array($user['id'], [$o['buyer_id'], $o['seller_id']]) && $user['role'] !== 'admin') error_page(403, "No permission", "You cannot view this invoice.");
if ($o['payment_status'] === 'unpaid') { set_flash("An invoice is available after the order is paid.", "error"); redirect("order_detail.php?id=" . $order_id); }

$payable = payable_amount($o);
$page_title = "Invoice GM-" . str_pad($order_id, 6, '0', STR_PAD_LEFT);
require "includes/header.php";
?>
<section class="wrap page-narrow">
  <div class="invoice" id="invoice">
    <div class="invoice-head">
      <div><h1>Invoice</h1><span class="note">GM-<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?></span></div>
      <div class="invoice-brand">Gig<span class="brand-mark-accent">Mitra</span></div>
    </div>
    <div class="invoice-parties">
      <div><span class="label">Billed to</span><strong><?= h($o['buyer_name']) ?></strong><br><?= h($o['buyer_email']) ?><br><?= h($o['buyer_city']) ?></div>
      <div><span class="label">Provider</span><strong><?= h($o['seller_name']) ?></strong><br><?= h($o['seller_city']) ?></div>
      <div><span class="label">Order date</span><?= h(date('d M Y', strtotime($o['created_at']))) ?><br><span class="label">Paid on</span><?= $o['paid_at'] ? h(date('d M Y', strtotime($o['paid_at']))) : '—' ?><br><span class="label">Payment ref</span><?= h($o['pay_ref'] ?: '—') ?></div>
    </div>
    <table class="invoice-table">
      <thead><tr><th>Description</th><th class="num">Amount</th></tr></thead>
      <tbody>
        <tr><td><?= h($o['item_title']) ?><?= $o['package_name'] ? ' <span class="note">(' . h(ucfirst($o['package_name'])) . ' package)</span>' : '' ?>
            <?php if ($o['addons_text']): ?><br><span class="note">Extras: <?= h($o['addons_text']) ?></span><?php endif; ?></td><td class="num">&#8377;<?= number_format($o['price']) ?></td></tr>
        <?php if ($o['discount_amount'] > 0): ?><tr><td>Coupon <?= h($o['coupon_code']) ?></td><td class="num">&minus; &#8377;<?= number_format($o['discount_amount']) ?></td></tr><?php endif; ?>
        <tr class="invoice-total"><td>Total paid</td><td class="num">&#8377;<?= number_format($payable) ?></td></tr>
      </tbody>
    </table>
    <p class="note">Includes the GigMitra platform fee of &#8377;<?= number_format($o['commission_amount']) ?>. Status: <strong><?= h($o['payment_status']) ?></strong>.
       This is a computer-generated demo invoice for a student project.</p>
  </div>
  <p class="no-print"><button class="btn-primary" type="button" onclick="window.print()">Print / save as PDF</button>
     <a class="btn-secondary" href="order_detail.php?id=<?= (int)$order_id ?>">Back to order</a></p>
</section>
<?php require "includes/footer.php"; ?>
