<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['provider']);
$filter = $_GET['show'] ?? 'all';
$where = $filter === 'unanswered' ? "AND r.provider_reply IS NULL" : "";
$page = current_page(); $per = 15;
$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM reviews r JOIN orders o ON o.id = r.order_id WHERE o.seller_id = ? AND r.is_hidden = 0 $where");
$stmt->bind_param("i", $user['id']); $stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['c']; $stmt->close();
$offset = ($page - 1) * $per;
$stmt = $conn->prepare("SELECT r.*, o.item_title, u.name AS reviewer FROM reviews r JOIN orders o ON o.id = r.order_id JOIN users u ON u.id = r.reviewer_id
                         WHERE o.seller_id = ? AND r.is_hidden = 0 $where ORDER BY r.created_at DESC LIMIT $per OFFSET $offset");
$stmt->bind_param("i", $user['id']); $stmt->execute();
$rows = $stmt->get_result(); 
$page_title = "My reviews — GigMitra";
require "includes/header.php";
?>
<section class="wrap page-narrow">
  <?php $active_tab = 'reviews'; require "includes/provider_nav.php"; ?>
  <h1>Reviews you received</h1>
  <div class="chip-row"><a class="chip <?= $filter !== 'unanswered' ? 'chip-active' : '' ?>" href="provider_reviews.php">All</a><a class="chip <?= $filter === 'unanswered' ? 'chip-active' : '' ?>" href="provider_reviews.php?show=unanswered">Not answered yet</a></div>
  <?php if ($rows->num_rows === 0): ?><p class="empty-note">No reviews here.</p><?php endif; ?>
  <?php while ($r = $rows->fetch_assoc()): ?>
    <div class="review-item">
      <span class="review-stars"><?= stars($r['rating']) ?></span> <strong><?= h($r['reviewer']) ?></strong>
      <span class="entry-meta">on &ldquo;<?= h($r['item_title']) ?>&rdquo; &middot; <?= h(date('d M Y', strtotime($r['created_at']))) ?></span>
      <p><?= h($r['comment'] ?: '(no comment)') ?></p>
      <?php if ($r['provider_reply']): ?><div class="review-reply"><strong>Your reply:</strong> <?= h($r['provider_reply']) ?></div>
      <?php else: ?>
        <form class="report-form" method="post" action="review_reply.php">
          <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
          <textarea name="reply" rows="2" maxlength="500" minlength="5" required placeholder="Write a polite public reply"></textarea>
          <button class="btn-secondary btn-small" type="submit">Post reply</button>
        </form>
      <?php endif; ?>
    </div>
  <?php endwhile; ?>
  <?= pager($total, $per, $page) ?>
</section>
<?php require "includes/footer.php"; ?>
