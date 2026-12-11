<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
$filter = $_GET['show'] ?? 'all';
$q = trim($_GET['q'] ?? '');
$where = ["1=1"]; $types = ''; $params = [];
if ($filter === 'low') $where[] = "r.rating <= 2";
if ($filter === 'hidden') $where[] = "r.is_hidden = 1";
if ($q !== '') { $where[] = "(r.comment LIKE ? OR c.name LIKE ? OR p.name LIKE ?)"; $types = 'sss'; $like = "%$q%"; $params = [$like, $like, $like]; }
$from = "FROM reviews r JOIN orders o ON r.order_id = o.id JOIN users c ON r.reviewer_id = c.id JOIN users p ON o.seller_id = p.id WHERE " . implode(' AND ', $where);
$page = current_page(); $per = 20;
$stmt = $conn->prepare("SELECT COUNT(*) AS c $from");
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute(); $total = (int) $stmt->get_result()->fetch_assoc()['c']; $stmt->close();
$offset = ($page - 1) * $per;
$stmt = $conn->prepare("SELECT r.*, c.name AS customer_name, p.name AS provider_name, p.id AS provider_id, o.item_title $from ORDER BY r.created_at DESC LIMIT $per OFFSET $offset");
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute(); $rows = $stmt->get_result();
$self = 'admin_reviews.php' . (($_SERVER['QUERY_STRING'] ?? '') ? '?' . ($_SERVER['QUERY_STRING'] ?? '') : '');
$page_title = "Reviews — GigMitra";
require "includes/header.php";
?>
<section class="wrap">
  <?php $active_tab = 'reviews'; require "includes/admin_nav.php"; ?>
  <h1>Reviews <span class="result-count"><?= number_format($total) ?></span></h1>
  <form class="filter-bar" method="get" action="admin_reviews.php">
    <input type="text" name="q" placeholder="Search comment, customer or provider" value="<?= h($q) ?>">
    <select name="show"><option value="all">All reviews</option><option value="low" <?= $filter === 'low' ? 'selected' : '' ?>>1-2 stars</option><option value="hidden" <?= $filter === 'hidden' ? 'selected' : '' ?>>Hidden only</option></select>
    <button class="btn-primary" type="submit">Filter</button>
  </form>
  <?php if ($rows->num_rows === 0): ?><p class="empty-note">No reviews match.</p><?php else: ?>
  <div class="table-responsive"><table class="order-table">
    <thead><tr><th>Rating</th><th>Customer</th><th>Provider</th><th>Item</th><th>Comment</th><th>Actions</th></tr></thead><tbody>
    <?php while ($r = $rows->fetch_assoc()): ?>
      <tr class="<?= $r['is_hidden'] ? 'row-muted' : '' ?>">
        <td><span class="review-stars"><?= stars($r['rating']) ?></span><?= $r['is_hidden'] ? '<br><span class="note">hidden</span>' : '' ?></td>
        <td><?= h($r['customer_name']) ?></td>
        <td><a class="text-link" href="provider.php?id=<?= (int)$r['provider_id'] ?>"><?= h($r['provider_name']) ?></a></td>
        <td><?= h($r['item_title']) ?></td>
        <td><?= h($r['comment']) ?><?php if ($r['provider_reply']): ?><div class="review-reply"><strong>Reply:</strong> <?= h($r['provider_reply']) ?></div><?php endif; ?></td>
        <td class="admin-actions">
          <form method="post" action="admin_review_hide.php"><input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return" value="<?= h($self) ?>">
            <button class="btn-secondary btn-small" type="submit"><?= $r['is_hidden'] ? 'Show' : 'Hide' ?></button></form>
          <form method="post" action="admin_review_delete.php" onsubmit="return confirm('Delete this review permanently?');"><input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
            <button class="btn-danger btn-small" type="submit">Delete</button></form>
        </td></tr>
    <?php endwhile; ?></tbody></table></div>
  <?php endif; ?>
  <?= pager($total, $per, $page) ?>
</section>
<?php require "includes/footer.php"; ?>
