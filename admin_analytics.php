<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);

// Small helper: draws horizontal bars with plain HTML/CSS (no chart library needed, works offline).
function bar_chart($rows, $fmt = 'num') {
    $max = 0; foreach ($rows as $r) $max = max($max, $r[1]);
    echo '<div class="bars">';
    foreach ($rows as $r) {
        $pct = $max > 0 ? max(2, round($r[1] / $max * 100)) : 0;
        $val = $fmt === 'money' ? money($r[1]) : number_format($r[1]);
        echo '<div class="bar-row"><span class="bar-label">' . h($r[0]) . '</span><span class="bar-track"><span class="bar-fill" style="width:' . $pct . '%"></span></span><span class="bar-value">' . $val . '</span></div>';
    }
    echo '</div>';
}
function rows_of($conn, $sql) { $o = []; $r = $conn->query($sql); while ($x = $r->fetch_row()) $o[] = $x; return $o; }

$months = rows_of($conn, "SELECT DATE_FORMAT(created_at, '%b %Y') m, SUM(price - discount_amount) gmv, SUM(commission_amount) com, COUNT(*) n, MIN(created_at) ord
        FROM orders WHERE status = 'completed' AND payment_status = 'paid' AND created_at >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL 11 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY ord");
$rev = array_map(function ($m) { return [$m[0], (int) $m[1]]; }, $months);
$com = array_map(function ($m) { return [$m[0], (int) $m[2]]; }, $months);
$cats = rows_of($conn, "SELECT c.name, COUNT(*) n FROM orders o JOIN categories c ON c.id = IF(o.item_type = 'gig', (SELECT category_id FROM gigs WHERE id = o.item_id), (SELECT category_id FROM local_services WHERE id = o.item_id))
        WHERE o.status <> 'cancelled' GROUP BY c.id ORDER BY n DESC");
$top = rows_of($conn, "SELECT u.name, SUM(o.price - o.commission_amount) e FROM orders o JOIN users u ON u.id = o.seller_id WHERE o.status = 'completed' AND o.payment_status = 'paid' GROUP BY u.id ORDER BY e DESC LIMIT 8");
$status = rows_of($conn, "SELECT status, COUNT(*) FROM orders GROUP BY status ORDER BY COUNT(*) DESC");
$signups = rows_of($conn, "SELECT DATE_FORMAT(created_at, '%b %Y') m, COUNT(*) n, MIN(created_at) ord FROM users WHERE role <> 'admin' AND created_at >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL 11 MONTH) GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY ord");
$signups = array_map(function ($m) { return [$m[0], (int) $m[1]]; }, $signups);
$ratings = rows_of($conn, "SELECT CONCAT(rating, ' star') s, COUNT(*) FROM reviews WHERE is_hidden = 0 GROUP BY rating ORDER BY rating DESC");
$tot = $conn->query("SELECT COALESCE(SUM(price - discount_amount),0) gmv, COALESCE(SUM(commission_amount),0) com, COUNT(*) n FROM orders WHERE status = 'completed' AND payment_status = 'paid'")->fetch_assoc();
$cnt = function ($v) { return array_map(function ($r) { return [$r[0], (int) $r[1]]; }, $v); };

$page_title = "Analytics — GigMitra";
require "includes/header.php";
?>
<section class="wrap">
  <?php $active_tab = 'analytics'; require "includes/admin_nav.php"; ?>
  <div class="listing-header"><h1>Analytics</h1>
    <div class="dash-links">
      <a class="btn-secondary btn-small" href="admin_export.php?type=orders">Export orders (CSV)</a>
      <a class="btn-secondary btn-small" href="admin_export.php?type=users">Export users (CSV)</a>
      <a class="btn-secondary btn-small" href="admin_export.php?type=payments">Export payments (CSV)</a>
      <a class="btn-secondary btn-small" href="admin_export.php?type=reviews">Export reviews (CSV)</a>
    </div></div>
  <div class="stat-row stat-row-3">
    <div class="stat-box"><span class="stat-value"><?= money($tot['gmv']) ?></span><span class="stat-label">Paid and completed orders value</span></div>
    <div class="stat-box"><span class="stat-value"><?= money($tot['com']) ?></span><span class="stat-label">Platform commission earned</span></div>
    <div class="stat-box"><span class="stat-value"><?= number_format($tot['n']) ?></span><span class="stat-label">Completed paid orders</span></div>
  </div>
  <div class="chart-grid">
    <div class="chart-card"><h3>Order value per month</h3><?php $rev ? bar_chart($rev, 'money') : print('<p class="empty-note">No data.</p>'); ?></div>
    <div class="chart-card"><h3>Commission per month</h3><?php $com ? bar_chart($com, 'money') : print('<p class="empty-note">No data.</p>'); ?></div>
    <div class="chart-card"><h3>Orders by category</h3><?php bar_chart($cnt($cats)); ?></div>
    <div class="chart-card"><h3>Top providers by earnings</h3><?php bar_chart(array_map(function ($r) { return [$r[0], (int) $r[1]]; }, $top), 'money'); ?></div>
    <div class="chart-card"><h3>Orders by status</h3><?php bar_chart($cnt($status)); ?></div>
    <div class="chart-card"><h3>New sign-ups per month</h3><?php $signups ? bar_chart($signups) : print('<p class="empty-note">No data.</p>'); ?></div>
    <div class="chart-card"><h3>Review ratings</h3><?php bar_chart($cnt($ratings)); ?></div>
  </div>
</section>
<?php require "includes/footer.php"; ?>
