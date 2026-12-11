<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
$kind = 'gig';
require "includes/listing_query.php";
$categories = $conn->query("SELECT * FROM categories WHERE kind = 'digital' ORDER BY name");
$page_title = "All gigs (delivered online) — GigMitra";
require "includes/header.php";
?>

<section class="listing-page">
  <div class="wrap">
    <div class="listing-header">
      <h1>All gigs <small class="note">delivered online</small> <span class="result-count"><?= $total ?> found</span></h1>
      <?php if ($user && $user['role'] === 'provider'): ?>
        <a class="btn-secondary" href="create_gig.php">+ List a gig</a>
      <?php endif; ?>
    </div>

    <form class="filter-bar filter-bar-wide" method="get" action="gig_list.php">
      <input type="text" name="q" placeholder="Search gigs..." value="<?= h($f['q']) ?>">
      <select name="category">
        <option value="">All categories</option>
        <?php while ($cat = $categories->fetch_assoc()): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= $f['category'] == $cat['id'] ? 'selected' : '' ?>><?= h($cat['name']) ?></option>
        <?php endwhile; ?>
      </select>
      <input type="number" name="min_price" min="0" placeholder="Min &#8377;" value="<?= h($f['min_price'] ?? '') ?>">
      <input type="number" name="max_price" min="0" placeholder="Max &#8377;" value="<?= h($f['max_price'] ?? '') ?>">
      <select name="min_rating">
        <option value="">Any rating</option>
        <?php foreach ([4.5, 4, 3] as $r): ?><option value="<?= $r ?>" <?= $f['min_rating'] == $r ? 'selected' : '' ?>><?= $r ?>+ stars</option><?php endforeach; ?>
      </select>
      <select name="max_days">
        <option value="">Any delivery time</option>
        <?php foreach ([1, 3, 7] as $d): ?><option value="<?= $d ?>" <?= $f['max_days'] == $d ? 'selected' : '' ?>>Within <?= $d ?> day<?= $d > 1 ? 's' : '' ?></option><?php endforeach; ?>
      </select>
      <select name="sort">
        <option value="newest" <?= $f['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option>
        <option value="rating" <?= $f['sort'] === 'rating' ? 'selected' : '' ?>>Top rated</option>
        <option value="popular" <?= $f['sort'] === 'popular' ? 'selected' : '' ?>>Most reviewed</option>
        <option value="price_low" <?= $f['sort'] === 'price_low' ? 'selected' : '' ?>>Price: low to high</option>
        <option value="price_high" <?= $f['sort'] === 'price_high' ? 'selected' : '' ?>>Price: high to low</option>
      </select>
      <button class="btn-secondary" type="submit">Apply</button>
      <a class="btn-link" href="gig_list.php">Reset</a>
    </form>

    <div class="card-grid">
      <?php if ($rows->num_rows === 0): ?>
        <p class="empty-note">No gigs match those filters.</p>
      <?php endif; ?>
      <?php while ($row = $rows->fetch_assoc()): require "includes/listing_card.php"; endwhile; ?>
    </div>
    <?= pager($total, $per_page, $page) ?>
  </div>
</section>

<?php require "includes/footer.php"; ?>
