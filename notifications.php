<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_login($user);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_all') {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    redirect("notifications.php");
}

$page = current_page(); $per = 20;
$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM notifications WHERE user_id = ?");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['c'];
$offset = ($page - 1) * $per;
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT $per OFFSET $offset");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$items = $stmt->get_result();

$page_title = "Notifications — GigMitra";
require "includes/header.php";
?>
<section class="wrap page-narrow">
  <div class="listing-header">
    <h1>Notifications</h1>
    <form method="post" action="notifications.php"><input type="hidden" name="action" value="mark_all"><button class="btn-secondary btn-small" type="submit">Mark all as read</button></form>
  </div>
  <?php if ($items->num_rows === 0): ?><p class="empty-note">You're all caught up.</p><?php endif; ?>
  <div class="notif-list">
    <?php while ($n = $items->fetch_assoc()): ?>
      <a class="notif <?= $n['is_read'] ? '' : 'is-unread' ?>" href="notification_open.php?id=<?= (int)$n['id'] ?>">
        <span><?= h($n['message']) ?></span>
        <span class="entry-meta"><?= h(date('d M Y, g:i A', strtotime($n['created_at']))) ?></span>
      </a>
    <?php endwhile; ?>
  </div>
  <?= pager($total, $per, $page) ?>
</section>
<?php require "includes/footer.php"; ?>
