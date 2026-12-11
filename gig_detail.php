<?php
require_once "config.php";
require_once "includes/functions.php";

$gig_id = (int) ($_GET['id'] ?? 0);
$user = current_user($conn);

$stmt = $conn->prepare("SELECT g.*, c.name AS category_name, c.skill_group, u.id AS provider_id, u.name AS provider_name, u.avatar AS provider_avatar,
                                u.is_approved AS provider_approved, u.is_verified AS provider_verified, u.is_active AS provider_active
                         FROM gigs g JOIN categories c ON g.category_id = c.id
                         JOIN users u ON g.user_id = u.id
                         WHERE g.id = ?");
$stmt->bind_param("i", $gig_id);
$stmt->execute();
$gig = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$gig) {
    error_page(404, "Gig not found", "This gig does not exist or was removed.");
}
$is_owner = $user && $user['id'] == $gig['provider_id'];
if (($gig['status'] !== 'active' || !$gig['provider_active']) && !$is_owner && !($user && $user['role'] === 'admin')) {
    error_page(404, "Gig not available", "This gig is currently paused or unavailable.");
}

$stmt = $conn->prepare("SELECT r.*, u.name AS reviewer_name
                         FROM reviews r JOIN orders o ON r.order_id = o.id JOIN users u ON r.reviewer_id = u.id
                         WHERE o.item_type = 'gig' AND o.item_id = ? AND r.is_hidden = 0
                         ORDER BY r.created_at DESC LIMIT 20");
$stmt->bind_param("i", $gig_id);
$stmt->execute();
$reviews = $stmt->get_result();

$stmt = $conn->prepare("SELECT AVG(r.rating) AS avg_rating, COUNT(*) AS review_count FROM reviews r JOIN orders o ON r.order_id = o.id
                         WHERE o.item_type = 'gig' AND o.item_id = ? AND r.is_hidden = 0");
$stmt->bind_param("i", $gig_id);
$stmt->execute();
$gig_rating = $stmt->get_result()->fetch_assoc();
$prov = provider_rating($conn, $gig['provider_id']);

$packages = [];
$r = $conn->query("SELECT * FROM gig_packages WHERE gig_id = " . (int) $gig_id . " ORDER BY FIELD(tier,'basic','standard','premium')");
while ($x = $r->fetch_assoc()) $packages[] = $x;
$addons = $conn->query("SELECT * FROM gig_addons WHERE gig_id = " . (int) $gig_id . " ORDER BY id")->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare("SELECT g.*, (SELECT COUNT(*) FROM reviews r JOIN orders o ON o.id = r.order_id WHERE o.item_type = 'gig' AND o.item_id = g.id AND r.is_hidden = 0) AS reviews
                         FROM gigs g WHERE category_id = ? AND id != ? AND status = 'active' ORDER BY reviews DESC LIMIT 3");
$stmt->bind_param("ii", $gig['category_id'], $gig_id);
$stmt->execute();
$similar = $stmt->get_result();

$is_saved = false;
if ($user && $user['role'] === 'customer') {
    $stmt = $conn->prepare("SELECT 1 FROM favourites WHERE user_id = ? AND item_type = 'gig' AND item_id = ?");
    $stmt->bind_param("ii", $user['id'], $gig_id);
    $stmt->execute();
    $is_saved = $stmt->get_result()->num_rows > 0;
}

$page_title = $gig['title'] . " — GigMitra";
require "includes/header.php";
?>

<section class="detail-page">
  <div class="wrap detail-page">
    <div class="detail-main">
      <nav class="crumbs"><a href="index.php">Home</a> &rsaquo; <a href="browse.php?group=<?= h($gig['skill_group']) ?>"><?= h(skill_groups()[$gig['skill_group']]['label'] ?? 'Browse') ?></a> &rsaquo; <a href="browse.php?group=<?= h($gig['skill_group']) ?>&amp;category=<?= (int) $gig['category_id'] ?>"><?= h($gig['category_name']) ?></a><button type="button" class="share-btn" data-share>&#128279; Share</button></nav>
      <img class="detail-cover" src="<?= h(cover_src($gig, $gig['category_name'])) ?>" alt="<?= h($gig['title']) ?>">
      <span class="listing-cat"><?= h($gig['category_name']) ?></span>
      <h1><?= h($gig['title']) ?></h1>
      <p class="detail-provider">by <a class="text-link" href="provider.php?id=<?= (int)$gig['provider_id'] ?>"><?= h($gig['provider_name']) ?></a>
        <?php if ($gig['provider_verified']): ?><span class="badge-id" title="ID verified">&#10003; ID verified</span><?php endif; ?>
        <?php if ($gig_rating['review_count'] > 0): ?>
          &middot; <span class="review-stars">&#9733;</span> <?= number_format($gig_rating['avg_rating'], 1) ?> (<?= (int)$gig_rating['review_count'] ?> reviews for this gig)
        <?php elseif ($prov['count'] > 0): ?>
          &middot; <span class="review-stars">&#9733;</span> <?= number_format($prov['avg'], 1) ?> provider rating (<?= $prov['count'] ?> reviews)
        <?php endif; ?>
      </p>
      <?php if ($gig['status'] !== 'active'): ?><p class="empty-note">This gig is paused, so only you and the admin can see it.</p><?php endif; ?>

      <div class="detail-body">
        <h3>Description</h3>
        <p><?= nl2br(h($gig['description'])) ?></p>
      </div>

      <?php if ($packages): ?>
      <div class="detail-body">
        <h3>Packages</h3>
        <div class="pkg-compare">
          <?php foreach ($packages as $pk): ?>
            <div class="pkg-col">
              <span class="pkg-tier"><?= h(ucfirst($pk['tier'])) ?></span>
              <strong class="pkg-price">&#8377;<?= (int)$pk['price'] ?></strong>
              <span class="note"><?= (int)$pk['delivery_days'] ?> day delivery</span>
              <p><?= h($pk['description']) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="reviews-block">
        <h3>Reviews</h3>
        <?php if ($reviews->num_rows === 0): ?><p class="empty-note">No reviews yet.</p><?php endif; ?>
        <?php while ($rev = $reviews->fetch_assoc()): ?>
          <div class="review-item">
            <span class="review-stars"><?= stars($rev['rating']) ?></span>
            <strong><?= h($rev['reviewer_name']) ?></strong>
            <span class="entry-meta"><?= h(date('d M Y', strtotime($rev['created_at']))) ?></span>
            <?php if ($rev['comment'] !== ''): ?><p><?= h($rev['comment']) ?></p><?php endif; ?>
            <?php if ($rev['provider_reply']): ?><div class="review-reply"><strong>Reply from <?= h($gig['provider_name']) ?>:</strong> <?= h($rev['provider_reply']) ?></div><?php endif; ?>
          </div>
        <?php endwhile; ?>
      </div>

      <?php if ($similar->num_rows > 0): ?>
      <div class="similar-block">
        <h3>Similar gigs</h3>
        <div class="mini-grid">
          <?php while ($s = $similar->fetch_assoc()): ?>
            <a class="mini-card" href="gig_detail.php?id=<?= (int)$s['id'] ?>">
              <span class="mini-card-title"><?= h($s['title']) ?></span>
              <span class="mini-card-price">&#8377;<?= (int)$s['base_price'] ?></span>
            </a>
          <?php endwhile; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div class="detail-sidebar">
      <div class="price-card" data-checkout>
        <?php if ($user && $user['role'] === 'customer' && $gig['status'] === 'active'): ?>
          <form method="post" action="book_gig.php">
            <input type="hidden" name="gig_id" value="<?= (int)$gig['id'] ?>">
            <?php if ($packages): ?>
              <span class="price-card-label">Choose a package</span>
              <?php foreach ($packages as $i => $pk): ?>
                <label class="pick-row">
                  <input type="radio" name="package" value="<?= h($pk['tier']) ?>" data-price="<?= (int)$pk['price'] ?>" <?= $i === 0 ? 'checked' : '' ?>>
                  <span><strong><?= h(ucfirst($pk['tier'])) ?></strong> <span class="note"><?= (int)$pk['delivery_days'] ?>d</span></span>
                  <span class="pick-price">&#8377;<?= (int)$pk['price'] ?></span>
                </label>
              <?php endforeach; ?>
            <?php else: ?>
              <span class="price-card-label">Price</span>
              <span class="price-card-amount">&#8377;<?= (int)$gig['base_price'] ?></span>
              <span class="price-card-delivery"><?= (int)$gig['delivery_time_days'] ?> day delivery</span>
              <input type="hidden" name="package" value="">
              <span hidden data-base-price="<?= (int)$gig['base_price'] ?>"></span>
            <?php endif; ?>
            <?php if ($addons): ?>
              <span class="price-card-label">Extras</span>
              <?php foreach ($addons as $a): ?>
                <label class="pick-row">
                  <input type="checkbox" name="addons[]" value="<?= (int)$a['id'] ?>" data-price="<?= (int)$a['price'] ?>">
                  <span><?= h($a['title']) ?></span><span class="pick-price">+&#8377;<?= (int)$a['price'] ?></span>
                </label>
              <?php endforeach; ?>
            <?php endif; ?>
            <label class="coupon-row">Coupon code <input type="text" name="coupon" maxlength="30" placeholder="e.g. WELCOME10" autocomplete="off"></label>
            <div class="price-summary"><span>Total</span><strong>&#8377;<span data-live-total><?= (int)($packages ? $packages[0]['price'] : $gig['base_price']) ?></span></strong></div>
            <button class="btn-primary btn-block" type="submit">Continue to payment</button>
          </form>
          <form method="post" action="favourite_toggle.php" class="fav-inline">
            <input type="hidden" name="item_type" value="gig"><input type="hidden" name="item_id" value="<?= (int)$gig['id'] ?>">
            <input type="hidden" name="return" value="gig_detail.php?id=<?= (int)$gig['id'] ?>">
            <button class="btn-link" type="submit"><?= $is_saved ? '&#9829; Saved. Click to remove' : '&#9825; Save for later' ?></button>
          </form>
        <?php else: ?>
          <span class="price-card-label">Starting at</span>
          <span class="price-card-amount">&#8377;<?= (int)$gig['base_price'] ?></span>
          <span class="price-card-delivery"><?= (int)$gig['delivery_time_days'] ?> day delivery</span>
          <?php if (!$user): ?>
            <a class="btn-primary btn-block" href="login.php">Log in to book</a>
          <?php elseif ($is_owner): ?>
            <a class="btn-secondary btn-block" href="edit_listing.php?type=gig&id=<?= (int)$gig['id'] ?>">Edit this gig</a>
          <?php elseif ($user['role'] === 'customer'): ?>
            <p class="note">This gig is paused right now.</p>
          <?php else: ?>
            <p class="note">Only customer accounts can book a gig.</p>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<script>try{var k="gm-recent",l=JSON.parse(localStorage.getItem(k)||"[]");l=l.filter(function(x){return x.u!==location.pathname.split("/").pop()+location.search});l.unshift({u:location.pathname.split("/").pop()+location.search,t:<?= json_encode($gig['title']) ?>,c:<?= json_encode(cover_src($gig, $gig['category_name'])) ?>,p:<?= (int) $gig['base_price'] ?>,k:"gig"});localStorage.setItem(k,JSON.stringify(l.slice(0,4)));}catch(e){}</script>
<?php require "includes/footer.php"; ?>
