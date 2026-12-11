<?php
// Dashboard for providers and customers (admins are sent to the Admin Console).
// Everything shown here is calculated live from the orders, reviews, deliveries and payouts tables.
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_login($user);
if ($user['role'] === 'admin') redirect("admin_panel.php");

$uid = (int) $user['id'];
$first = h(explode(' ', $user['name'])[0]);
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

// Small helpers used by both dashboards.
function q_all($conn, $sql, $types = '', ...$params) {
    $st = $conn->prepare($sql);
    if ($types) $st->bind_param($types, ...$params);
    $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
    return $rows;
}
function q_one($conn, $sql, $types = '', ...$params) { $r = q_all($conn, $sql, $types, ...$params); return $r[0] ?? []; }
function status_steps($status) {
    // Where an order is on the pending -> accepted -> in progress -> completed line (0-3).
    return ['pending' => 0, 'accepted' => 1, 'in_progress' => 2, 'completed' => 3][$status] ?? 0;
}
function nice_date($ts) {
    $d = strtotime(date('Y-m-d', $ts)); $today = strtotime(date('Y-m-d'));
    if ($d === $today) return 'Today, ' . date('g:i A', $ts);
    if ($d === $today + 86400) return 'Tomorrow, ' . date('g:i A', $ts);
    if ($d === $today - 86400) return 'Yesterday';
    return date('D, j M', $ts) . (date('H:i', $ts) !== '00:00' ? ', ' . date('g:i A', $ts) : '');
}
function ago($ts) {
    $s = time() - $ts;
    if ($s < 3600) return max(1, (int) ($s / 60)) . ' min ago';
    if ($s < 86400) return (int) ($s / 3600) . ' h ago';
    if ($s < 86400 * 30) return (int) ($s / 86400) . ' d ago';
    return date('j M', $ts);
}
function trend_html($now, $before) {
    if ($before <= 0) return $now > 0 ? '<span class="trend up">Up from &#8377;0</span>' : '<span class="trend">No change</span>';
    $pct = (int) round(($now - $before) / $before * 100);
    return '<span class="trend ' . ($pct >= 0 ? 'up' : 'down') . '">' . ($pct >= 0 ? '&#9650; ' : '&#9660; ') . abs($pct) . '% vs previous 30 days</span>';
}

if ($user['role'] === 'provider') {
    // ---------------- PROVIDER ----------------
    $lvl = seller_level($conn, $uid);
    $bal = provider_balance($conn, $uid);
    // "Recent" figures use rolling 30-day windows, so they still make sense on the 1st of a month.
    $month_start = date('Y-m-d H:i:s', strtotime('-30 days'));
    $last_start = date('Y-m-d H:i:s', strtotime('-60 days'));

    $k = q_one($conn, "SELECT
        COALESCE(SUM(CASE WHEN status='completed' AND payment_status='paid' AND created_at >= ? THEN price - commission_amount END), 0) AS earned_month,
        COALESCE(SUM(CASE WHEN status='completed' AND payment_status='paid' AND created_at >= ? AND created_at < ? THEN price - commission_amount END), 0) AS earned_last,
        SUM(status = 'pending') AS new_orders, SUM(status IN ('accepted','in_progress')) AS active,
        SUM(status = 'completed') AS completed, SUM(status = 'cancelled') AS cancelled,
        SUM(created_at >= ?) AS orders_month
        FROM orders WHERE seller_id = ?", 'ssssi', $month_start, $last_start, $month_start, $month_start, $uid);
    $rating = q_one($conn, "SELECT ROUND(AVG(r.rating), 1) AS avg, COUNT(*) AS n FROM reviews r JOIN orders o ON o.id = r.order_id WHERE o.seller_id = ? AND r.is_hidden = 0", 'i', $uid);
    $finished = (int) $k['completed'] + (int) $k['cancelled'];
    $completion = $finished ? (int) round($k['completed'] / $finished * 100) : 100;

    // Earnings per month for the last 6 months (completed and paid orders).
    $months = [];
    for ($i = 5; $i >= 0; $i--) $months[date('Y-m', strtotime("first day of -$i month"))] = 0;
    foreach (q_all($conn, "SELECT DATE_FORMAT(created_at, '%Y-%m') AS m, SUM(price - commission_amount) AS v FROM orders
                           WHERE seller_id = ? AND status = 'completed' AND payment_status = 'paid' AND created_at >= ? GROUP BY m", 'is', $uid, array_key_first($months) . '-01') as $r)
        if (isset($months[$r['m']])) $months[$r['m']] = (int) $r['v'];
    $max_month = max(1, max($months));

    // Orders that need the provider: new, accepted, in progress. Gigs get a due date from their delivery time.
    $active = q_all($conn, "SELECT o.*, u.name AS buyer_name, u.avatar AS buyer_avatar,
            COALESCE(gp.delivery_days, g.delivery_time_days) AS days,
            (SELECT d.status FROM deliveries d WHERE d.order_id = o.id ORDER BY d.id DESC LIMIT 1) AS last_delivery
        FROM orders o JOIN users u ON u.id = o.buyer_id
        LEFT JOIN gigs g ON o.item_type = 'gig' AND g.id = o.item_id
        LEFT JOIN gig_packages gp ON gp.gig_id = g.id AND gp.tier = o.package_name
        WHERE o.seller_id = ? AND o.status IN ('pending','accepted','in_progress')
        ORDER BY FIELD(o.status, 'pending', 'in_progress', 'accepted'), o.created_at DESC LIMIT 12", 'i', $uid);
    foreach ($active as &$a) {
        $a['due'] = $a['item_type'] === 'service' ? ($a['scheduled_date_time'] ? strtotime($a['scheduled_date_time']) : null)
                                                   : strtotime($a['created_at']) + (int) $a['days'] * 86400;
        $a['late'] = $a['item_type'] === 'gig' && $a['status'] !== 'pending' && $a['due'] && $a['due'] < time() && $a['last_delivery'] !== 'submitted';
    }
    unset($a);

    $upcoming = q_all($conn, "SELECT o.id, o.item_title, o.scheduled_date_time, o.status, u.name AS buyer_name, u.city
        FROM orders o JOIN users u ON u.id = o.buyer_id
        WHERE o.seller_id = ? AND o.item_type = 'service' AND o.status IN ('pending','accepted','in_progress') AND o.scheduled_date_time >= NOW()
        ORDER BY o.scheduled_date_time LIMIT 5", 'i', $uid);

    $revisions = (int) (q_one($conn, "SELECT COUNT(*) AS n FROM orders o WHERE o.seller_id = ? AND o.status = 'in_progress'
        AND (SELECT d.status FROM deliveries d WHERE d.order_id = o.id ORDER BY d.id DESC LIMIT 1) = 'revision_requested'", 'i', $uid)['n'] ?? 0);
    $unreplied = (int) (q_one($conn, "SELECT COUNT(*) AS n FROM reviews r JOIN orders o ON o.id = r.order_id WHERE o.seller_id = ? AND r.is_hidden = 0 AND (r.provider_reply IS NULL OR r.provider_reply = '')", 'i', $uid)['n'] ?? 0);
    $late = count(array_filter($active, function ($a) { return $a['late']; }));
    $has_hours = (int) (q_one($conn, "SELECT COUNT(*) AS n FROM provider_availability WHERE provider_id = ? AND start_time IS NOT NULL", 'i', $uid)['n'] ?? 0);
    $listing_counts = q_one($conn, "SELECT (SELECT COUNT(*) FROM gigs WHERE user_id = ?) AS gigs, (SELECT COUNT(*) FROM local_services WHERE user_id = ?) AS services", 'ii', $uid, $uid);
    $profile = q_one($conn, "SELECT headline, bio, skills FROM provider_profiles WHERE user_id = ?", 'i', $uid);

    $todo = [];
    if (!$user['is_approved']) $todo[] = ['warn', '&#9203;', 'Your account is waiting for admin approval', 'You can set up your profile now; listings go live once approved.', 'provider_profile.php', 'Complete profile'];
    if ($k['new_orders']) $todo[] = ['hot', '&#128276;', $k['new_orders'] . ' new order' . ($k['new_orders'] > 1 ? 's' : '') . ' to review', 'Accept quickly: fast responses rank you higher.', '#orders', 'Review'];
    if ($late) $todo[] = ['hot', '&#9200;', $late . ' order' . ($late > 1 ? 's are' : ' is') . ' past the delivery date', 'Deliver now or message the customer.', '#orders', 'Open'];
    if ($revisions) $todo[] = ['warn', '&#9998;', $revisions . ' revision request' . ($revisions > 1 ? 's' : ''), 'The customer asked for changes to a delivery.', '#orders', 'View'];
    if ($unreplied) $todo[] = ['info', '&#128172;', $unreplied . ' review' . ($unreplied > 1 ? 's' : '') . ' without a reply', 'A short thank-you builds trust with new customers.', 'provider_reviews.php', 'Reply'];
    if (!$user['is_verified']) $todo[] = ['info', '&#129706;', 'Get the ID-verified badge', 'Upload an ID document; verified providers get more orders.', 'provider_verification.php', 'Verify'];
    if ($listing_counts['services'] && !$has_hours) $todo[] = ['warn', '&#128197;', 'Set your working hours', 'Customers cannot book your services until you do.', 'provider_availability.php', 'Set hours'];
    if (!$listing_counts['gigs'] && !$listing_counts['services'] && $user['is_approved']) $todo[] = ['info', '&#10133;', 'Create your first listing', 'Post a gig or a home service to start earning.', 'create_gig.php', 'Create'];

    // Profile strength: simple checklist.
    $checks = ['Profile photo' => !empty($user['avatar']), 'Headline and bio' => !empty($profile['headline']) && !empty($profile['bio']), 'Skills' => !empty($profile['skills']),
               'ID verified' => (bool) $user['is_verified'], 'At least one listing' => ($listing_counts['gigs'] + $listing_counts['services']) > 0, 'Working hours' => $has_hours > 0 || !$listing_counts['services']];
    $strength = (int) round(count(array_filter($checks)) / count($checks) * 100);

    // Next seller level.
    $next = null;
    if ($lvl['key'] === 'new') $next = ['Level 1', 3, null];
    elseif ($lvl['key'] === '1') $next = ['Level 2', 6, 4.3];
    elseif ($lvl['key'] === '2') $next = ['Top Rated', 10, 4.7];
    $lvl_pct = $next ? (int) round(min(1, $lvl['done'] / $next[1]) * ($next[2] ? 70 : 100) + ($next[2] ? min(1, $lvl['avg'] / $next[2]) * 30 : 0)) : 100;

    $top = q_all($conn, "SELECT x.kind, x.id, x.title, x.status, COUNT(o.id) AS orders, COALESCE(SUM(CASE WHEN o.status='completed' AND o.payment_status='paid' THEN o.price - o.commission_amount END), 0) AS revenue
        FROM (SELECT 'gig' AS kind, id, title, status FROM gigs WHERE user_id = ? UNION ALL SELECT 'service', id, title, status FROM local_services WHERE user_id = ?) x
        LEFT JOIN orders o ON o.item_type = x.kind AND o.item_id = x.id
        GROUP BY x.kind, x.id ORDER BY orders DESC, x.id DESC LIMIT 5", 'ii', $uid, $uid);
    $reviews = q_all($conn, "SELECT r.rating, r.comment, r.created_at, r.provider_reply, u.name, o.item_title FROM reviews r JOIN orders o ON o.id = r.order_id JOIN users u ON u.id = r.reviewer_id
        WHERE o.seller_id = ? AND r.is_hidden = 0 ORDER BY r.created_at DESC LIMIT 3", 'i', $uid);

    $page_title = "Dashboard — GigMitra";
    require "includes/header.php";
    ?>
<section class="wrap dash">
  <div class="dash-hello">
    <div class="dash-hello-l">
      <?= avatar_html($user['name'], $user['avatar'] ?? null, 'avatar dash-avatar') ?>
      <div>
        <p class="note"><?= date('l, j F Y') ?></p>
        <h1><?= $greeting ?>, <?= $first ?></h1>
        <p class="dash-sub"><?= level_badge($conn, $uid) ?><?php if ($user['is_verified']): ?> <span class="badge-id-pill">&#10003; ID verified</span><?php endif; ?>
          <?php if ($rating['n']): ?><span class="dash-dot">&middot;</span><span class="review-stars">&#9733;</span> <?= h($rating['avg']) ?> (<?= (int) $rating['n'] ?> reviews)<?php endif; ?></p>
      </div>
    </div>
    <div class="dash-actions">
      <a href="create_gig.php" class="btn-primary">+ New gig</a>
      <a href="create_service.php" class="btn-secondary">+ New service</a>
      <a href="provider_payouts.php" class="btn-secondary">Withdraw</a>
    </div>
  </div>
  <?php $active_tab = 'dashboard'; require "includes/provider_nav.php"; ?>

  <div class="kpi-grid" data-reveal>
    <div class="kpi"><span class="kpi-label">Earned &middot; last 30 days</span><strong class="kpi-value"><?= money($k['earned_month']) ?></strong><?= trend_html((int) $k['earned_month'], (int) $k['earned_last']) ?></div>
    <div class="kpi"><span class="kpi-label">Available to withdraw</span><strong class="kpi-value"><?= money(max(0, $bal['available'])) ?></strong><span class="trend"><?= money($bal['pending']) ?> clearing from active orders</span></div>
    <div class="kpi"><span class="kpi-label">Active orders</span><strong class="kpi-value"><?= (int) $k['active'] ?></strong><span class="trend <?= $k['new_orders'] ? 'warn' : '' ?>"><?= (int) $k['new_orders'] ?> new waiting &middot; <?= (int) $k['orders_month'] ?> in 30 days</span></div>
    <div class="kpi"><span class="kpi-label">Completion rate</span><strong class="kpi-value"><?= $completion ?>%</strong><span class="meter"><span style="width:<?= $completion ?>%"></span></span><span class="trend"><?= (int) $k['completed'] ?> completed &middot; <?= (int) $k['cancelled'] ?> cancelled</span></div>
  </div>

  <div class="dash-grid">
    <div class="dash-main">
      <?php if ($todo): ?>
      <div class="panel" data-reveal>
        <div class="panel-head"><h2>Needs your attention</h2><span class="count-pill"><?= count($todo) ?></span></div>
        <ul class="todo">
          <?php foreach ($todo as $t): ?>
            <li class="todo-<?= $t[0] ?>"><span class="todo-ico"><?= $t[1] ?></span><div><strong><?= h($t[2]) ?></strong><span class="note"><?= h($t[3]) ?></span></div><a class="btn-secondary btn-small" href="<?= h($t[4]) ?>"><?= h($t[5]) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <div class="panel" data-reveal>
        <div class="panel-head"><h2>Earnings</h2><span class="note">Last 6 months &middot; completed and paid orders, after the <?= (int) setting($conn, 'commission_percent', COMMISSION_PERCENT) ?>% platform fee</span></div>
        <?php if (!array_sum($months)): ?>
          <div class="earn-empty"><span>&#128200;</span><p><strong>Your earnings chart starts with your first completed order.</strong><br><span class="note">Each month's bar shows what you earned after the platform fee.</span></p></div>
        <?php else: ?>
        <div class="earn-chart">
          <?php foreach ($months as $m => $v): $cur = $m === date('Y-m'); ?>
            <div class="earn-col <?= $cur ? 'is-current' : '' ?>"><span class="earn-val"><?= $v ? money($v) : '&mdash;' ?></span><span class="earn-bar" style="--h:<?= max(3, round($v / $max_month * 100)) ?>%"></span><span class="earn-m"><?= date('M', strtotime("$m-01")) ?><?= $cur ? ' (so far)' : '' ?></span></div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="earn-foot"><span>Total earned <strong><?= money($bal['earned']) ?></strong></span><span>Withdrawn <strong><?= money($bal['withdrawn']) ?></strong></span><span>Requested <strong><?= money($bal['requested']) ?></strong></span></div>
      </div>

      <div class="panel" id="orders" data-reveal>
        <div class="panel-head"><h2>Active orders</h2><a class="see-all" href="provider_payouts.php">Order history &rarr;</a></div>
        <?php if (!$active): ?><p class="empty-note">No active orders right now. Share your profile link to get your next order.</p><?php else: ?>
        <div class="table-responsive"><table class="order-table dash-table">
          <thead><tr><th>Customer</th><th>Order</th><th>Due</th><th>Amount</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach ($active as $o): ?>
            <tr onclick="window.location='order_detail.php?id=<?= (int) $o['id'] ?>'">
              <td><div class="who"><?= avatar_html($o['buyer_name'], $o['buyer_avatar'], 'avatar avatar-xs') ?><span><?= h($o['buyer_name']) ?></span></div></td>
              <td><a class="row-title" href="order_detail.php?id=<?= (int) $o['id'] ?>"><?= h($o['item_title']) ?></a><span class="note">#<?= (int) $o['id'] ?> &middot; <?= $o['item_type'] === 'gig' ? 'Gig' : 'Visit' ?><?= $o['payment_status'] === 'paid' ? '' : ' &middot; <span class="unpaid">awaiting payment</span>' ?></span></td>
              <td><?php if ($o['status'] === 'pending'): ?><span class="note">After you accept</span><?php elseif ($o['due']): ?><span class="<?= $o['late'] ? 'late' : '' ?>"><?= $o['late'] ? 'Late &middot; ' : '' ?><?= nice_date($o['due']) ?></span><?php else: ?><span class="note">&mdash;</span><?php endif; ?></td>
              <td><?= money($o['price']) ?></td>
              <td><span class="status-pill status-<?= h($o['status']) ?>"><?= h(str_replace('_', ' ', $o['status'])) ?></span>
                <?php if ($o['last_delivery'] === 'revision_requested'): ?><span class="mini-flag">revision</span><?php elseif ($o['last_delivery'] === 'submitted'): ?><span class="mini-flag ok">delivered</span><?php endif; ?>
                <span class="step-bar"><?php for ($s = 0; $s < 3; $s++): ?><i class="<?= $s < status_steps($o['status']) + 1 ? 'on' : '' ?>"></i><?php endfor; ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
        <?php endif; ?>
      </div>

      <div class="panel" data-reveal>
        <div class="panel-head"><h2>Your listings</h2><a class="see-all" href="provider_listings.php">Manage &rarr;</a></div>
        <?php if (!$top): ?><p class="empty-note">No listings yet. <a class="text-link" href="create_gig.php">Create a gig</a> or <a class="text-link" href="create_service.php">a home service</a>.</p><?php else: ?>
        <ul class="perf">
          <?php $max_o = max(1, max(array_column($top, 'orders'))); foreach ($top as $l): ?>
            <li><a href="<?= $l['kind'] === 'gig' ? 'gig_detail.php' : 'service_detail.php' ?>?id=<?= (int) $l['id'] ?>"><?= h($l['title']) ?></a>
              <span class="perf-bar"><span style="width:<?= round($l['orders'] / $max_o * 100) ?>%"></span></span>
              <span class="perf-num"><?= (int) $l['orders'] ?> orders &middot; <?= money($l['revenue']) ?></span>
              <span class="status-pill status-<?= h($l['status']) ?>"><?= h($l['status']) ?></span></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>
    </div>

    <aside class="dash-side">
      <div class="panel" data-reveal>
        <div class="panel-head"><h2>Upcoming visits</h2></div>
        <?php if (!$upcoming): ?><p class="empty-note">No home visits booked.</p><?php else: ?>
        <ul class="visits">
          <?php foreach ($upcoming as $v): $ts = strtotime($v['scheduled_date_time']); ?>
            <li><a href="order_detail.php?id=<?= (int) $v['id'] ?>"><span class="cal"><b><?= date('j', $ts) ?></b><?= date('M', $ts) ?></span>
              <span><strong><?= h($v['item_title']) ?></strong><span class="note"><?= date('D, g:i A', $ts) ?> &middot; <?= h($v['buyer_name']) ?></span></span></a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>

      <div class="panel" data-reveal>
        <div class="panel-head"><h2>Seller level</h2><?= level_badge($conn, $uid) ?></div>
        <?php if ($next): ?>
          <p class="note">Next: <strong><?= h($next[0]) ?></strong> needs <?= $next[1] ?> completed orders<?= $next[2] ? ' and a ' . $next[2] . '+ rating' : '' ?>. You have <?= (int) $lvl['done'] ?><?= $next[2] ? ' and ' . number_format($lvl['avg'], 2) . '&#9733;' : '' ?>.</p>
          <span class="meter big"><span style="width:<?= $lvl_pct ?>%"></span></span>
          <?php $need = max(0, $next[1] - $lvl['done']); $low = $next[2] && $lvl['avg'] < $next[2]; ?>
          <p class="note"><?php if ($need): ?><?= $need ?> more completed order<?= $need > 1 ? 's' : '' ?> to go<?= $low ? ', and raise your rating from ' . number_format($lvl['avg'], 2) . ' to ' . $next[2] : '' ?>.<?php elseif ($low): ?>You already have enough orders. Raise your average rating from <?= number_format($lvl['avg'], 2) ?> to <?= $next[2] ?> to move up.<?php else: ?>You qualify: the new level appears automatically.<?php endif; ?></p>
        <?php else: ?><p class="note">You have reached the highest level. Keep your rating above 4.7 to stay there.</p><?php endif; ?>
      </div>

      <div class="panel" data-reveal>
        <div class="panel-head"><h2>Profile strength</h2><strong><?= $strength ?>%</strong></div>
        <span class="meter big"><span style="width:<?= $strength ?>%"></span></span>
        <ul class="checklist"><?php foreach ($checks as $label => $ok): ?><li class="<?= $ok ? 'ok' : '' ?>"><?= $ok ? '&#10003;' : '&#9675;' ?> <?= h($label) ?></li><?php endforeach; ?></ul>
      </div>

      <div class="panel" data-reveal>
        <div class="panel-head"><h2>Latest reviews</h2><a class="see-all" href="provider_reviews.php">All &rarr;</a></div>
        <?php if (!$reviews): ?><p class="empty-note">No reviews yet.</p><?php endif; ?>
        <?php foreach ($reviews as $r): ?>
          <div class="mini-review"><span class="review-stars"><?= stars($r['rating']) ?></span> <span class="note"><?= ago(strtotime($r['created_at'])) ?></span>
            <p>&ldquo;<?= h(mb_strimwidth($r['comment'] ?? '', 0, 110, '…')) ?>&rdquo;</p><span class="note">&mdash; <?= h($r['name']) ?><?= $r['provider_reply'] ? ' &middot; replied' : '' ?></span></div>
        <?php endforeach; ?>
      </div>
    </aside>
  </div>
</section>
    <?php
    require "includes/footer.php";
    exit();
}

// ---------------- CUSTOMER ----------------
$k = q_one($conn, "SELECT SUM(status IN ('pending','accepted','in_progress')) AS active, SUM(status = 'completed') AS completed,
        COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN price - discount_amount END), 0) AS spent,
        COALESCE(SUM(CASE WHEN payment_status IN ('paid','refunded') THEN discount_amount END), 0) AS saved_coupons
        FROM orders WHERE buyer_id = ?", 'i', $uid);
$fav_count = (int) (q_one($conn, "SELECT COUNT(*) AS n FROM favourites WHERE user_id = ?", 'i', $uid)['n'] ?? 0);

$unpaid = q_all($conn, "SELECT id, item_title, price, discount_amount FROM orders WHERE buyer_id = ? AND status = 'pending' AND payment_status = 'unpaid' ORDER BY created_at DESC LIMIT 3", 'i', $uid);
$to_check = q_all($conn, "SELECT o.id, o.item_title FROM orders o WHERE o.buyer_id = ? AND o.status = 'in_progress'
        AND (SELECT d.status FROM deliveries d WHERE d.order_id = o.id ORDER BY d.id DESC LIMIT 1) = 'submitted' LIMIT 3", 'i', $uid);
$to_review = q_all($conn, "SELECT o.id, o.item_title FROM orders o LEFT JOIN reviews r ON r.order_id = o.id WHERE o.buyer_id = ? AND o.status = 'completed' AND r.id IS NULL ORDER BY o.created_at DESC LIMIT 3", 'i', $uid);

$upcoming = q_all($conn, "SELECT o.id, o.item_title, o.scheduled_date_time, u.name AS seller_name FROM orders o JOIN users u ON u.id = o.seller_id
        WHERE o.buyer_id = ? AND o.item_type = 'service' AND o.status IN ('pending','accepted','in_progress') AND o.scheduled_date_time >= NOW()
        ORDER BY o.scheduled_date_time LIMIT 4", 'i', $uid);
$active = q_all($conn, "SELECT o.*, u.name AS seller_name, u.avatar AS seller_avatar,
        (SELECT d.status FROM deliveries d WHERE d.order_id = o.id ORDER BY d.id DESC LIMIT 1) AS last_delivery
        FROM orders o JOIN users u ON u.id = o.seller_id WHERE o.buyer_id = ? AND o.status IN ('pending','accepted','in_progress')
        ORDER BY o.created_at DESC LIMIT 6", 'i', $uid);

$tab = in_array($_GET['tab'] ?? '', ['active', 'completed', 'cancelled'], true) ? $_GET['tab'] : 'all';
$where = ['all' => '', 'active' => " AND o.status IN ('pending','accepted','in_progress')", 'completed' => " AND o.status = 'completed'", 'cancelled' => " AND o.status = 'cancelled'"][$tab];
$total = (int) (q_one($conn, "SELECT COUNT(*) AS n FROM orders o WHERE o.buyer_id = ?$where", 'i', $uid)['n'] ?? 0);
$per_page = 8; $page = current_page(); $offset = ($page - 1) * $per_page;
$history = q_all($conn, "SELECT o.*, u.name AS seller_name, r.rating AS review_rating FROM orders o JOIN users u ON u.id = o.seller_id
        LEFT JOIN reviews r ON r.order_id = o.id WHERE o.buyer_id = ?$where ORDER BY o.created_at DESC LIMIT $per_page OFFSET $offset", 'i', $uid);
$saved = q_all($conn, "SELECT f.item_type, f.item_id, COALESCE(g.title, s.title) AS title, COALESCE(g.base_price, s.base_price) AS price, c.name AS category_name
        FROM favourites f LEFT JOIN gigs g ON f.item_type = 'gig' AND g.id = f.item_id LEFT JOIN local_services s ON f.item_type = 'service' AND s.id = f.item_id
        LEFT JOIN categories c ON c.id = COALESCE(g.category_id, s.category_id)
        WHERE f.user_id = ? AND COALESCE(g.status, s.status) = 'active' ORDER BY f.created_at DESC LIMIT 4", 'i', $uid);

$page_title = "My dashboard — GigMitra";
require "includes/header.php";
$tabs = ['all' => 'All', 'active' => 'Active', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
?>
<section class="wrap dash">
  <div class="dash-hello">
    <div class="dash-hello-l">
      <?= avatar_html($user['name'], $user['avatar'] ?? null, 'avatar dash-avatar') ?>
      <div><p class="note"><?= date('l, j F Y') ?></p><h1><?= $greeting ?>, <?= $first ?></h1><p class="dash-sub">Here is what is happening with your orders.</p></div>
    </div>
    <div class="dash-actions">
      <a href="browse.php?group=technical" class="btn-primary">&#9881;&#65039; Technical work</a>
      <a href="browse.php?group=non_technical" class="btn-secondary">&#129309; Non-technical work</a>
    </div>
  </div>

  <div class="kpi-grid" data-reveal>
    <div class="kpi"><span class="kpi-label">Active orders</span><strong class="kpi-value"><?= (int) $k['active'] ?></strong><span class="trend"><?= count($upcoming) ?> upcoming visit<?= count($upcoming) === 1 ? '' : 's' ?></span></div>
    <div class="kpi"><span class="kpi-label">Completed</span><strong class="kpi-value"><?= (int) $k['completed'] ?></strong><span class="trend"><?= count($to_review) ? count($to_review) . ' waiting for your review' : 'All reviewed, thank you!' ?></span></div>
    <div class="kpi"><span class="kpi-label">Total spent</span><strong class="kpi-value"><?= money($k['spent']) ?></strong><span class="trend up"><?= money($k['saved_coupons']) ?> saved with coupons</span></div>
    <div class="kpi"><span class="kpi-label">Saved for later</span><strong class="kpi-value"><?= $fav_count ?></strong><a class="trend" href="favourites.php">View saved &rarr;</a></div>
  </div>

  <div class="dash-grid">
    <div class="dash-main">
      <?php if ($unpaid || $to_check || $to_review): ?>
      <div class="panel" data-reveal>
        <div class="panel-head"><h2>Needs your attention</h2><span class="count-pill"><?= count($unpaid) + count($to_check) + count($to_review) ?></span></div>
        <ul class="todo">
          <?php foreach ($unpaid as $o): ?><li class="todo-hot"><span class="todo-ico">&#128179;</span><div><strong>Pay for &ldquo;<?= h($o['item_title']) ?>&rdquo;</strong><span class="note">The provider starts once <?= money(payable_amount($o)) ?> is paid.</span></div><a class="btn-primary btn-small" href="pay_order.php?id=<?= (int) $o['id'] ?>">Pay now</a></li><?php endforeach; ?>
          <?php foreach ($to_check as $o): ?><li class="todo-warn"><span class="todo-ico">&#128230;</span><div><strong>Delivery ready: &ldquo;<?= h($o['item_title']) ?>&rdquo;</strong><span class="note">Accept it or ask for a revision.</span></div><a class="btn-secondary btn-small" href="order_detail.php?id=<?= (int) $o['id'] ?>">Check</a></li><?php endforeach; ?>
          <?php foreach ($to_review as $o): ?><li class="todo-info"><span class="todo-ico">&#11088;</span><div><strong>Rate &ldquo;<?= h($o['item_title']) ?>&rdquo;</strong><span class="note">Your review helps the next customer choose.</span></div><a class="btn-secondary btn-small" href="order_detail.php?id=<?= (int) $o['id'] ?>#review">Rate</a></li><?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <?php if ($active): ?>
      <div class="panel" data-reveal>
        <div class="panel-head"><h2>In progress</h2></div>
        <div class="track-grid">
          <?php foreach ($active as $o): $st = status_steps($o['status']); ?>
            <a class="track-card" href="order_detail.php?id=<?= (int) $o['id'] ?>">
              <div class="who"><?= avatar_html($o['seller_name'], $o['seller_avatar'], 'avatar avatar-xs') ?><span><?= h($o['seller_name']) ?></span><span class="note">#<?= (int) $o['id'] ?></span></div>
              <strong><?= h($o['item_title']) ?></strong>
              <ol class="stepper"><?php foreach (['Placed', 'Accepted', 'In progress', 'Done'] as $i => $lab): ?><li class="<?= $i <= $st ? 'on' : '' ?> <?= $i === $st ? 'cur' : '' ?>"><span></span><?= $lab ?></li><?php endforeach; ?></ol>
              <span class="note"><?php
                if ($o['payment_status'] !== 'paid') echo 'Waiting for your payment';
                elseif ($o['last_delivery'] === 'submitted') echo 'Delivered &mdash; please check it';
                elseif ($o['item_type'] === 'service' && $o['scheduled_date_time']) echo 'Visit: ' . nice_date(strtotime($o['scheduled_date_time']));
                else echo 'Ordered ' . ago(strtotime($o['created_at'])); ?> &middot; <?= money(payable_amount($o)) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="panel" id="history" data-reveal>
        <div class="panel-head"><h2>Order history</h2>
          <nav class="seg"><?php foreach ($tabs as $tk => $tl): ?><a class="<?= $tab === $tk ? 'is-active' : '' ?>" href="dashboard.php?tab=<?= $tk ?>#history"><?= $tl ?></a><?php endforeach; ?></nav></div>
        <?php if (!$history): ?><p class="empty-note"><?= $tab === 'all' ? 'You haven\'t booked anything yet. Browse <a class="text-link" href="browse.php?group=technical">technical</a> or <a class="text-link" href="browse.php?group=non_technical">non-technical</a> work to get started.' : 'No orders here.' ?></p><?php else: ?>
        <div class="table-responsive"><table class="order-table dash-table">
          <thead><tr><th>Order</th><th>Provider</th><th>Date</th><th>Amount</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($history as $o): ?>
            <tr onclick="window.location='order_detail.php?id=<?= (int) $o['id'] ?>'">
              <td><a class="row-title" href="order_detail.php?id=<?= (int) $o['id'] ?>"><?= h($o['item_title']) ?></a><span class="note">#<?= (int) $o['id'] ?> &middot; <?= $o['item_type'] === 'gig' ? 'Delivered online' : 'At your place' ?></span></td>
              <td><a class="text-link" href="provider.php?id=<?= (int) $o['seller_id'] ?>" onclick="event.stopPropagation()"><?= h($o['seller_name']) ?></a></td>
              <td><?= date('j M Y', strtotime($o['created_at'])) ?></td>
              <td><?= money(payable_amount($o)) ?><?= $o['payment_status'] === 'refunded' ? ' <span class="mini-flag ok">refunded</span>' : '' ?></td>
              <td><span class="status-pill status-<?= h($o['status']) ?>"><?= h(str_replace('_', ' ', $o['status'])) ?></span></td>
              <td class="row-act">
                <?php if ($o['review_rating']): ?><span class="review-stars" title="Your rating"><?= stars($o['review_rating']) ?></span>
                <?php elseif ($o['status'] === 'completed'): ?><a class="btn-secondary btn-small" href="order_detail.php?id=<?= (int) $o['id'] ?>#review" onclick="event.stopPropagation()">Rate</a>
                <?php elseif ($o['status'] === 'pending' && $o['payment_status'] === 'unpaid'): ?><a class="btn-primary btn-small" href="pay_order.php?id=<?= (int) $o['id'] ?>" onclick="event.stopPropagation()">Pay</a>
                <?php else: ?><span class="note">&mdash;</span><?php endif; ?>
                <?php if ($o['status'] === 'completed'): ?> <a class="btn-link" href="invoice.php?id=<?= (int) $o['id'] ?>" onclick="event.stopPropagation()">Invoice</a><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
        <?= pager($total, $per_page, $page) ?>
        <?php endif; ?>
      </div>
    </div>

    <aside class="dash-side">
      <div class="panel" data-reveal>
        <div class="panel-head"><h2>Upcoming visits</h2></div>
        <?php if (!$upcoming): ?><p class="empty-note">No home visits booked. <a class="text-link" href="browse.php?group=non_technical&amp;type=service">Book one</a>.</p><?php else: ?>
        <ul class="visits">
          <?php foreach ($upcoming as $v): $ts = strtotime($v['scheduled_date_time']); ?>
            <li><a href="order_detail.php?id=<?= (int) $v['id'] ?>"><span class="cal"><b><?= date('j', $ts) ?></b><?= date('M', $ts) ?></span>
              <span><strong><?= h($v['item_title']) ?></strong><span class="note"><?= date('D, g:i A', $ts) ?> &middot; <?= h($v['seller_name']) ?></span></span></a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>

      <div class="panel" data-reveal>
        <div class="panel-head"><h2>Saved for later</h2><a class="see-all" href="favourites.php">All &rarr;</a></div>
        <?php if (!$saved): ?><p class="empty-note">Tap the &#9825; on any listing to save it here.</p><?php endif; ?>
        <ul class="saved-list">
          <?php foreach ($saved as $s): ?>
            <li><a href="<?= $s['item_type'] === 'gig' ? 'gig_detail.php' : 'service_detail.php' ?>?id=<?= (int) $s['item_id'] ?>">
              <img src="<?= h(cover_src(['title' => $s['title'], 'id' => $s['item_id'], 'category_name' => $s['category_name']])) ?>" alt="" loading="lazy">
              <span><strong><?= h($s['title']) ?></strong><span class="note"><?= h($s['category_name']) ?> &middot; from <?= money($s['price']) ?></span></span></a></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="panel panel-promo" data-reveal>
        <h2>Save on your next order</h2>
        <p>Use code <strong>WELCOME10</strong> for 10% off orders above &#8377;300.</p>
        <a class="btn-saffron" href="browse.php?group=technical">Find a provider</a>
      </div>
    </aside>
  </div>
</section>
<?php require "includes/footer.php"; ?>
