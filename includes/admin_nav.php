<?php
// Tab bar for admin pages. Page sets $active_tab first. Badges show how much work is waiting.
if (!function_exists("_cnt")) { function _cnt($conn, $sql) { $r = $conn->query($sql); return $r ? (int) $r->fetch_assoc()['c'] : 0; } }
$n_reports = open_report_count($conn);
$n_disputes = _cnt($conn, "SELECT COUNT(*) AS c FROM disputes WHERE status = 'open'");
$n_verif = _cnt($conn, "SELECT COUNT(*) AS c FROM provider_verifications WHERE status = 'pending'");
$n_payouts = _cnt($conn, "SELECT COUNT(*) AS c FROM payouts WHERE status = 'requested'");
$badge = function ($n) { return $n ? " ($n)" : ''; };
$tabs = [
    'overview'      => ['admin_panel.php', 'Overview'],
    'analytics'     => ['admin_analytics.php', 'Analytics'],
    'users'         => ['admin_users.php', 'Users & Providers'],
    'verifications' => ['admin_verifications.php', 'ID checks' . $badge($n_verif)],
    'reports'       => ['admin_reports.php', 'Reports' . $badge($n_reports)],
    'disputes'      => ['admin_disputes.php', 'Disputes' . $badge($n_disputes)],
    'reviews'       => ['admin_reviews.php', 'Reviews'],
    'payouts'       => ['admin_payouts.php', 'Payouts' . $badge($n_payouts)],
    'coupons'       => ['admin_coupons.php', 'Coupons'],
    'categories'    => ['admin_categories.php', 'Categories'],
    'settings'      => ['admin_settings.php', 'Settings'],
    'audit'         => ['admin_audit.php', 'Audit log'],
    'emails'        => ['admin_emails.php', 'Emails'],
];
$tab_icons = ['overview'=>'&#9638;','analytics'=>'&#128200;','users'=>'&#128101;','verifications'=>'&#128737;','reports'=>'&#9873;','disputes'=>'&#9878;','reviews'=>'&#9733;','payouts'=>'&#8377;','coupons'=>'&#127915;','categories'=>'&#9776;','settings'=>'&#9881;','audit'=>'&#128220;','emails'=>'&#9993;'];
?>
<?php if (!defined("ADMIN_SHELL")): ?>
<nav class="sub-nav" aria-label="Admin sections">
  <?php foreach ($tabs as $key => $tab): ?>
    <a href="<?= $tab[0] ?>" class="<?= ($active_tab ?? '') === $key ? 'is-active' : '' ?>"><?= h($tab[1]) ?></a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
