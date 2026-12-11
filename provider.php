<?php
require_once "config.php";
require_once "includes/functions.php";

$provider_id = (int) ($_GET['id'] ?? 0);
$viewer = current_user($conn);

$stmt = $conn->prepare("SELECT u.*, p.headline, p.bio, p.skills, p.years_experience, p.languages
                         FROM users u LEFT JOIN provider_profiles p ON p.user_id = u.id
                         WHERE u.id = ? AND u.role = 'provider'");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$provider = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Visitors only see providers who are approved and active.
// The provider themself and the admin can always see the page.
$can_see_hidden = $viewer && ($viewer['role'] === 'admin' || $viewer['id'] == $provider_id);
if (!$provider || (!$can_see_hidden && (!$provider['is_approved'] || !$provider['is_active']))) {
    http_response_code(404);
    die("<h1>404 — Provider not found</h1><p><a href='index.php'>Go home</a></p>");
}

$rating = provider_rating($conn, $provider_id);

$stmt = $conn->prepare("SELECT * FROM provider_experience WHERE user_id = ? ORDER BY COALESCE(end_year, 9999) DESC, start_year DESC");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$experience = $stmt->get_result();

$stmt = $conn->prepare("SELECT * FROM provider_portfolio WHERE user_id = ? ORDER BY completed_year DESC, id DESC");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$portfolio = $stmt->get_result();

$stmt = $conn->prepare("SELECT g.*, c.name AS category_name FROM gigs g JOIN categories c ON g.category_id = c.id
                         WHERE g.user_id = ? AND g.status = 'active' ORDER BY g.created_at DESC");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$gigs = $stmt->get_result();

$stmt = $conn->prepare("SELECT s.*, c.name AS category_name FROM local_services s JOIN categories c ON s.category_id = c.id
                         WHERE s.user_id = ? AND s.status = 'active' ORDER BY s.created_at DESC");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$services = $stmt->get_result();

$stmt = $conn->prepare("SELECT r.*, u.name AS reviewer_name, o.item_title
                         FROM reviews r JOIN orders o ON r.order_id = o.id JOIN users u ON r.reviewer_id = u.id
                         WHERE o.seller_id = ? AND r.is_hidden = 0 ORDER BY r.created_at DESC LIMIT 40");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$reviews = $stmt->get_result();

$skills = array_filter(array_map('trim', explode(',', $provider['skills'] ?? '')));

$page_title = h($provider['name']) . " — GigMitra";
require "includes/header.php";
?>

<section class="wrap profile-page">
  <div class="profile-head">
    <?= avatar_html($provider['name'], $provider['avatar'] ?? null, 'avatar avatar-lg') ?>
    <div class="profile-head-text">
      <h1><?= h($provider['name']) ?>
        <?php if (!empty($provider['is_verified'])): ?><span class="badge-verified" title="ID checked by GigMitra">&#10003; ID verified</span><?php elseif ($provider['is_approved']): ?><span class="badge-approved">Approved provider</span><?php endif; ?>
        <?= level_badge($conn, $provider['id']) ?>
      </h1>
      <?php if ($provider['headline']): ?><p class="profile-headline"><?= h($provider['headline']) ?></p><?php endif; ?>
      <p class="profile-meta">
        <?= h($provider['city']) ?>
        &middot; Member since <?= h(date('M Y', strtotime($provider['created_at']))) ?>
        <?php if ((int)$provider['years_experience'] > 0): ?>&middot; <?= (int)$provider['years_experience'] ?> yrs experience<?php endif; ?>
        <?php if ($provider['languages']): ?>&middot; <?= h($provider['languages']) ?><?php endif; ?>
      </p>
      <p class="profile-rating">
        <?php if ($rating['count'] > 0): ?>
          <span class="review-stars"><?= stars($rating['avg']) ?></span>
          <strong><?= number_format($rating['avg'], 1) ?></strong> (<?= $rating['count'] ?> review<?= $rating['count'] == 1 ? '' : 's' ?>)
        <?php else: ?>
          <span class="note">No reviews yet</span>
        <?php endif; ?>
      </p>
    </div>
    <div class="profile-actions">
      <?php if ($viewer && $viewer['id'] == $provider_id): ?>
        <a class="btn-secondary" href="provider_profile.php">Edit profile</a>
      <?php elseif ($viewer && in_array($viewer['role'], ['customer', 'provider'])): ?>
        <a class="btn-danger" href="report_user.php?user_id=<?= (int)$provider_id ?>">Report</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!$provider['is_approved'] || !$provider['is_active']): ?>
    <p class="empty-note">Only you and the admin can see this page right now (<?= !$provider['is_approved'] ? 'awaiting approval' : 'account disabled' ?>).</p>
  <?php endif; ?>

  <div class="profile-grid">
    <div class="profile-main">
      <div class="detail-body">
        <h3>About</h3>
        <p><?= $provider['bio'] ? nl2br(h($provider['bio'])) : '<span class="note">This provider has not written a bio yet.</span>' ?></p>
        <?php if ($skills): ?>
          <div class="chip-row">
            <?php foreach ($skills as $s): ?><span class="chip"><?= h($s) ?></span><?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <h2 class="section-title">Experience</h2>
      <?php if ($experience->num_rows === 0): ?><p class="empty-note">No experience added yet.</p><?php endif; ?>
      <div class="timeline-list">
        <?php while ($e = $experience->fetch_assoc()): ?>
          <div class="timeline-item">
            <strong><?= h($e['role_title']) ?></strong>
            <span class="entry-meta"><?= h($e['organisation']) ?> &middot; <?= (int)$e['start_year'] ?> &ndash; <?= $e['end_year'] ? (int)$e['end_year'] : 'Present' ?></span>
            <?php if ($e['description']): ?><p><?= nl2br(h($e['description'])) ?></p><?php endif; ?>
          </div>
        <?php endwhile; ?>
      </div>

      <h2 class="section-title">Previous work</h2>
      <?php if ($portfolio->num_rows === 0): ?><p class="empty-note">No previous work added yet.</p><?php endif; ?>
      <div class="portfolio-grid">
        <?php while ($w = $portfolio->fetch_assoc()): ?>
          <div class="portfolio-card">
            <span class="entry-meta"><?= (int)$w['completed_year'] ?></span>
            <h3><?= h($w['title']) ?></h3>
            <?php if ($w['description']): ?><p><?= h($w['description']) ?></p><?php endif; ?>
            <?php if ($w['project_url']): ?><a class="text-link" href="<?= h($w['project_url']) ?>" target="_blank" rel="noopener noreferrer">View project &rarr;</a><?php endif; ?>
          </div>
        <?php endwhile; ?>
      </div>

      <h2 class="section-title">Reviews</h2>
      <?php if ($reviews->num_rows === 0): ?><p class="empty-note">No reviews yet.</p><?php endif; ?>
      <?php while ($r = $reviews->fetch_assoc()): ?>
        <div class="review-item">
          <span class="review-stars"><?= stars($r['rating']) ?></span>
          <strong><?= h($r['reviewer_name']) ?></strong>
          <span class="entry-meta">on &ldquo;<?= h($r['item_title']) ?>&rdquo; &middot; <?= h(date('d M Y', strtotime($r['created_at']))) ?></span>
          <p><?= h($r['comment']) ?></p>
          <?php if ($r['provider_reply']): ?><div class="review-reply"><strong>Reply from <?= h($provider['name']) ?>:</strong> <?= h($r['provider_reply']) ?></div><?php endif; ?>
        </div>
      <?php endwhile; ?>
    </div>

    <aside class="profile-side">
      <h2 class="section-title">Gigs <small class="note">delivered online</small></h2>
      <?php if ($gigs->num_rows === 0): ?><p class="empty-note">None active.</p><?php endif; ?>
      <?php while ($g = $gigs->fetch_assoc()): ?>
        <a class="mini-card" href="gig_detail.php?id=<?= (int)$g['id'] ?>">
          <span class="mini-card-title"><?= h($g['title']) ?></span>
          <span class="mini-card-price">&#8377;<?= (int)$g['base_price'] ?> &middot; <?= (int)$g['delivery_time_days'] ?> day delivery</span>
        </a>
      <?php endwhile; ?>
      <h2 class="section-title">Services <small class="note">at your place</small></h2>
      <?php if ($services->num_rows === 0): ?><p class="empty-note">None active.</p><?php endif; ?>
      <?php while ($s = $services->fetch_assoc()): ?>
        <a class="mini-card" href="service_detail.php?id=<?= (int)$s['id'] ?>">
          <span class="mini-card-title"><?= h($s['title']) ?></span>
          <span class="mini-card-price">&#8377;<?= (int)$s['base_price'] ?> &middot; <?= h($s['city']) ?></span>
        </a>
      <?php endwhile; ?>
    </aside>
  </div>
</section>

<?php require "includes/footer.php"; ?>
