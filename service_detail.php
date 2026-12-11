<?php
require_once "config.php";
require_once "includes/functions.php";

$service_id = (int) ($_GET['id'] ?? 0);
$user = current_user($conn);

$stmt = $conn->prepare("SELECT s.*, c.name AS category_name, c.skill_group, u.id AS provider_id, u.name AS provider_name, u.is_verified AS provider_verified, u.is_active AS provider_active
                         FROM local_services s JOIN categories c ON s.category_id = c.id
                         JOIN users u ON s.user_id = u.id
                         WHERE s.id = ?");
$stmt->bind_param("i", $service_id);
$stmt->execute();
$service = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$service) {
    error_page(404, "Service not found", "This service does not exist or was removed.");
}
$is_owner = $user && $user['id'] == $service['provider_id'];
if (($service['status'] !== 'active' || !$service['provider_active']) && !$is_owner && !($user && $user['role'] === 'admin')) {
    error_page(404, "Service not available", "This service is currently paused or unavailable.");
}

$stmt = $conn->prepare("SELECT r.*, u.name AS reviewer_name
                         FROM reviews r
                         JOIN orders o ON r.order_id = o.id
                         JOIN users u ON r.reviewer_id = u.id
                         WHERE o.item_type = 'service' AND o.item_id = ? AND r.is_hidden = 0
                         ORDER BY r.created_at DESC LIMIT 20");
$stmt->bind_param("i", $service_id);
$stmt->execute();
$reviews = $stmt->get_result();

$avg_stmt = $conn->prepare("SELECT AVG(r.rating) AS avg_rating, COUNT(*) AS review_count
                             FROM reviews r JOIN orders o ON r.order_id = o.id
                             WHERE o.seller_id = ? AND r.is_hidden = 0");
$avg_stmt->bind_param("i", $service['provider_id']);
$avg_stmt->execute();
$rating_row = $avg_stmt->get_result()->fetch_assoc();

$page_title = h($service['title']) . " — GigMitra";
require "includes/header.php";
?>

<section class="detail-page">
  <div class="wrap detail-page">
    <div class="detail-main">
      <nav class="crumbs"><a href="index.php">Home</a> &rsaquo; <a href="browse.php?group=<?= h($service['skill_group']) ?>"><?= h(skill_groups()[$service['skill_group']]['label'] ?? 'Browse') ?></a> &rsaquo; <a href="browse.php?group=<?= h($service['skill_group']) ?>&amp;category=<?= (int) $service['category_id'] ?>"><?= h($service['category_name']) ?></a><button type="button" class="share-btn" data-share>&#128279; Share</button></nav>
      <img class="detail-cover" src="<?= h(cover_src($service, $service['category_name'])) ?>" alt="<?= h($service['title']) ?>">
      <span class="listing-cat"><?= h($service['category_name']) ?></span>
      <h1><?= h($service['title']) ?></h1>
      <p class="detail-provider">by <a class="text-link" href="provider.php?id=<?= (int)$service['provider_id'] ?>"><?= h($service['provider_name']) ?></a><?php if ($service['provider_verified']): ?> <span class="badge-id" title="ID verified">&#10003; ID verified</span><?php endif; ?> &middot; <?= h($service['city']) ?>
        <?php if ($rating_row['review_count'] > 0): ?>
          &middot; &#9733; <?= number_format($rating_row['avg_rating'], 1) ?> (<?= (int)$rating_row['review_count'] ?> reviews)
        <?php endif; ?>
      </p>

      <div class="detail-body">
        <h3>Description</h3>
        <p><?= nl2br(h($service['description'])) ?></p>
        <h3>Service area</h3>
        <p>Within <?= (int)$service['service_radius_km'] ?> km of <?= h($service['city']) ?></p>
      </div>

      <div class="reviews-block">
        <h3>Reviews</h3>
        <?php if ($reviews->num_rows === 0): ?>
          <p class="empty-note">No reviews yet.</p>
        <?php endif; ?>
        <?php while ($rev = $reviews->fetch_assoc()): ?>
          <div class="review-item">
            <span class="review-stars"><?= stars($rev['rating']) ?></span>
            <strong><?= h($rev['reviewer_name']) ?></strong>
            <span class="entry-meta"><?= h(date('d M Y', strtotime($rev['created_at']))) ?></span>
            <?php if ($rev['comment'] !== ''): ?><p><?= h($rev['comment']) ?></p><?php endif; ?>
            <?php if ($rev['provider_reply']): ?><div class="review-reply"><strong>Reply from <?= h($service['provider_name']) ?>:</strong> <?= h($rev['provider_reply']) ?></div><?php endif; ?>
          </div>
        <?php endwhile; ?>
      </div>
    </div>

    <div class="detail-sidebar">
      <div class="price-card price-card-local">
        <span class="price-card-label">Price</span>
        <span class="price-card-amount">&#8377;<?= (int)$service['base_price'] ?></span>
        <span class="price-card-delivery"><?= (int)$service['duration_minutes'] ?> minutes</span>

        <?php if ($user && $user['role'] === 'customer' && $service['status'] === 'active'): ?>
          <a class="btn-primary btn-local btn-block" href="book_service.php?id=<?= (int)$service['id'] ?>">Pick a time slot</a>
          <form method="post" action="favourite_toggle.php" class="fav-inline">
            <input type="hidden" name="item_type" value="service"><input type="hidden" name="item_id" value="<?= (int)$service['id'] ?>">
            <input type="hidden" name="return" value="service_detail.php?id=<?= (int)$service['id'] ?>">
            <button class="btn-link" type="submit">&#9825; Save for later</button>
          </form>
        <?php elseif ($is_owner): ?>
          <a class="btn-secondary btn-block" href="edit_listing.php?type=service&id=<?= (int)$service['id'] ?>">Edit this service</a>
        <?php elseif (!$user): ?>
          <a class="btn-primary btn-local btn-block" href="login.php">Log in to book</a>
        <?php else: ?>
          <p class="note">Only customer accounts can book a service.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<script>try{var k="gm-recent",l=JSON.parse(localStorage.getItem(k)||"[]");l=l.filter(function(x){return x.u!==location.pathname.split("/").pop()+location.search});l.unshift({u:location.pathname.split("/").pop()+location.search,t:<?= json_encode($service['title']) ?>,c:<?= json_encode(cover_src($service, $service['category_name'])) ?>,p:<?= (int) $service['base_price'] ?>,k:"service"});localStorage.setItem(k,JSON.stringify(l.slice(0,4)));}catch(e){}</script>
<?php require "includes/footer.php"; ?>
