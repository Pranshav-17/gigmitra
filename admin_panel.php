<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_role($user, ['admin']);

function one($conn, $sql) { return (int) $conn->query($sql)->fetch_assoc()['c']; }
$provider_count = one($conn, "SELECT COUNT(*) AS c FROM users WHERE role = 'provider'");
$customer_count = one($conn, "SELECT COUNT(*) AS c FROM users WHERE role = 'customer'");
$pending_count  = one($conn, "SELECT COUNT(*) AS c FROM users WHERE role = 'provider' AND is_approved = 0");
$gig_count      = one($conn, "SELECT COUNT(*) AS c FROM gigs");
$service_count  = one($conn, "SELECT COUNT(*) AS c FROM local_services");
$order_count    = one($conn, "SELECT COUNT(*) AS c FROM orders");
$review_count   = one($conn, "SELECT COUNT(*) AS c FROM reviews");
$report_count   = open_report_count($conn);

$totals = $conn->query("SELECT COALESCE(SUM(price),0) AS gmv, COALESCE(SUM(commission_amount),0) AS commission
                         FROM orders WHERE status = 'completed'")->fetch_assoc();

$pending = $conn->query("SELECT * FROM users WHERE role = 'provider' AND is_approved = 0 ORDER BY created_at DESC");
$orders = $conn->query("SELECT o.*, buyer.name AS buyer_name, seller.name AS seller_name
                         FROM orders o
                         JOIN users buyer ON o.buyer_id = buyer.id
                         JOIN users seller ON o.seller_id = seller.id
                         ORDER BY o.created_at DESC LIMIT 10");

$page_title = "Admin Panel — GigMitra";
require "includes/header.php";
?>

<section class="wrap">
  <?php $active_tab = 'overview'; require "includes/admin_nav.php"; ?>
  <h1>Admin Panel</h1>

  <div class="stat-row">
    <div class="stat-box"><span class="stat-value"><?= $provider_count ?></span><span class="stat-label">Providers</span></div>
    <div class="stat-box"><span class="stat-value"><?= $customer_count ?></span><span class="stat-label">Customers</span></div>
    <div class="stat-box"><a href="admin_users.php?status=pending"><span class="stat-value"><?= $pending_count ?></span><span class="stat-label">Pending approvals</span></a></div>
    <div class="stat-box"><a href="admin_reports.php"><span class="stat-value"><?= $report_count ?></span><span class="stat-label">Open reports</span></a></div>
    <div class="stat-box"><span class="stat-value"><?= $gig_count + $service_count ?></span><span class="stat-label">Listings</span></div>
    <div class="stat-box"><span class="stat-value"><?= $order_count ?></span><span class="stat-label">Orders</span></div>
    <div class="stat-box"><a href="admin_reviews.php"><span class="stat-value"><?= $review_count ?></span><span class="stat-label">Reviews</span></a></div>
    <div class="stat-box"><span class="stat-value">&#8377;<?= (int)$totals['gmv'] ?></span><span class="stat-label">GMV (completed)</span></div>
    <div class="stat-box"><span class="stat-value">&#8377;<?= (int)$totals['commission'] ?></span><span class="stat-label">Commission earned</span></div>
  </div>

  <h2 class="section-title">Providers waiting for approval</h2>
  <?php if ($pending->num_rows === 0): ?>
    <p class="empty-note">Nobody is waiting.</p>
  <?php else: ?>
  <div class="table-responsive">
    <table class="order-table">
      <thead><tr><th>Name</th><th>Email</th><th>City</th><th></th></tr></thead>
      <tbody>
      <?php while ($p = $pending->fetch_assoc()): ?>
        <tr>
          <td><a class="text-link" href="provider.php?id=<?= (int)$p['id'] ?>"><?= h($p['name']) ?></a></td>
          <td><?= h($p['email']) ?></td>
          <td><?= h($p['city']) ?></td>
          <td class="admin-actions">
            <form method="post" action="approve_provider.php">
              <input type="hidden" name="user_id" value="<?= (int)$p['id'] ?>">
              <input type="hidden" name="return" value="admin_panel.php">
              <button class="btn-primary btn-small" type="submit">Approve</button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <h2 class="section-title">Recent orders</h2>
  <div class="table-responsive">
    <table class="order-table">
      <thead><tr><th>Order</th><th>Item</th><th>Customer</th><th>Provider</th><th>Price</th><th>Commission</th><th>Status</th></tr></thead>
      <tbody>
      <?php while ($o = $orders->fetch_assoc()): ?>
        <tr onclick="window.location='order_detail.php?id=<?= (int)$o['id'] ?>'">
          <td>#<?= (int)$o['id'] ?></td>
          <td><?= h($o['item_title']) ?></td>
          <td><?= h($o['buyer_name']) ?></td>
          <td><?= h($o['seller_name']) ?></td>
          <td>&#8377;<?= (int)$o['price'] ?></td>
          <td>&#8377;<?= (int)$o['commission_amount'] ?></td>
          <td><span class="status-pill status-<?= h($o['status']) ?>"><?= h(str_replace('_', ' ', $o['status'])) ?></span></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require "includes/footer.php"; ?>
