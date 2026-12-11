<?php
// Reusable card for one gig or service. Expects $row (the listing + provider_name, category_name,
// avg_rating, review_count) and $kind ('gig' or 'service'); $fav_ids (optional) = keys like "gig:5" the viewer saved.
$is_gig = $kind === 'gig';
$page_link = ($is_gig ? 'gig_detail.php' : 'service_detail.php') . '?id=' . (int) $row['id'];
$saved = isset($fav_ids[$kind . ':' . $row['id']]);
?>
<div class="listing-card <?= $is_gig ? '' : 'listing-card-local' ?>">
  <a class="card-cover-link" href="<?= $page_link ?>"><img class="card-cover" src="<?= h(cover_src($row)) ?>" alt="<?= h($row['title']) ?>" loading="lazy"></a>
  <div class="card-top">
    <span class="listing-cat"><?= h($row['category_name']) ?></span>
    <?php if (isset($fav_ids)): ?>
      <form method="post" action="favourite_toggle.php" class="fav-form">
        <input type="hidden" name="item_type" value="<?= $kind ?>">
        <input type="hidden" name="item_id" value="<?= (int) $row['id'] ?>">
        <input type="hidden" name="return" value="<?= h(basename($_SERVER['SCRIPT_NAME']) . (($_SERVER['QUERY_STRING'] ?? '') ? '?' . ($_SERVER['QUERY_STRING'] ?? '') : '')) ?>">
        <button class="fav-btn <?= $saved ? 'is-saved' : '' ?>" type="submit" aria-label="<?= $saved ? 'Remove from saved' : 'Save' ?>" title="<?= $saved ? 'Remove from saved' : 'Save for later' ?>"><?= $saved ? '&#9829;' : '&#9825;' ?></button>
      </form>
    <?php endif; ?>
  </div>
  <a class="card-link" href="<?= $page_link ?>">
    <h3><?= h($row['title']) ?></h3>
    <span class="listing-provider">by <?= h($row['provider_name']) ?> <?= level_badge($conn, $row['user_id']) ?><?= $is_gig ? '' : ' &middot; ' . h($row['city']) ?></span>
    <span class="card-rating">
      <?php if (!empty($row['review_count'])): ?><span class="review-stars">&#9733;</span> <?= number_format($row['avg_rating'], 1) ?> <span class="note">(<?= (int) $row['review_count'] ?>)</span>
      <?php else: ?><span class="note">New</span><?php endif; ?>
    </span>
    <div class="listing-foot">
      <span class="price"><?= $is_gig ? 'From ' : '' ?>&#8377;<?= (int) $row['base_price'] ?></span>
      <span class="delivery"><?= $is_gig ? (int) $row['delivery_time_days'] . ' day delivery' : (int) $row['duration_minutes'] . ' min' ?></span>
    </div>
  </a>
</div>
