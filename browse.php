<?php
// Browse one skill group (Technical or Non-technical): gigs and services together,
// with search, category, price, rating and sort filters and pagination.
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);

$groups = skill_groups();
$group = valid_skill_group($_GET['group'] ?? '') ?? 'technical';
$G = $groups[$group];

$f = [
    'q' => trim($_GET['q'] ?? ''),
    'category' => (int) ($_GET['category'] ?? 0),
    'max_price' => ($_GET['max_price'] ?? '') !== '' ? max(0, (int) $_GET['max_price']) : null,
    'min_rating' => (float) ($_GET['min_rating'] ?? 0),
    'type' => in_array($_GET['type'] ?? '', ['gig', 'service'], true) ? $_GET['type'] : '',
    'sort' => $_GET['sort'] ?? 'popular',
];
$sorts = ['popular' => 'COALESCE(t.review_count, 0) DESC, t.id', 'rating' => 'COALESCE(t.avg_rating, 0) DESC, t.review_count DESC, t.id',
          'newest' => 't.created_at DESC', 'price_low' => 't.base_price ASC, t.id', 'price_high' => 't.base_price DESC, t.id'];
if (!isset($sorts[$f['sort']])) $f['sort'] = 'popular';

// Categories of this group, with live listing counts.
$stmt = $conn->prepare("SELECT c.*, (SELECT COUNT(*) FROM gigs g WHERE g.category_id = c.id AND g.status = 'active')
                              + (SELECT COUNT(*) FROM local_services l WHERE l.category_id = c.id AND l.status = 'active') AS n
                        FROM categories c WHERE c.skill_group = ? ORDER BY n DESC, c.name");
$stmt->bind_param("s", $group);
$stmt->execute();
$cats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Gigs and services in one list. Each half gets its own rating summary (hidden reviews ignored).
$rating = function ($kind) {
    return "LEFT JOIN (SELECT o.item_id, AVG(r.rating) AS avg_rating, COUNT(*) AS review_count FROM reviews r JOIN orders o ON o.id = r.order_id
                       WHERE o.item_type = '$kind' AND r.is_hidden = 0 GROUP BY o.item_id) rt ON rt.item_id = x.id";
};
$union = "SELECT 'gig' AS kind, x.id, x.user_id, x.category_id, x.title, x.description, x.base_price, x.delivery_time_days, NULL AS duration_minutes,
                 NULL AS city, x.cover, x.created_at, c.name AS category_name, u.name AS provider_name, rt.avg_rating, rt.review_count
          FROM gigs x JOIN categories c ON c.id = x.category_id JOIN users u ON u.id = x.user_id " . $rating('gig') . "
          WHERE x.status = 'active' AND u.is_active = 1 AND c.skill_group = ?
          UNION ALL
          SELECT 'service', x.id, x.user_id, x.category_id, x.title, x.description, x.base_price, NULL, x.duration_minutes,
                 x.city, NULL, x.created_at, c.name, u.name, rt.avg_rating, rt.review_count
          FROM local_services x JOIN categories c ON c.id = x.category_id JOIN users u ON u.id = x.user_id " . $rating('service') . "
          WHERE x.status = 'active' AND u.is_active = 1 AND c.skill_group = ?";
$where = []; $types = 'ss'; $params = [$group, $group];
if ($f['q'] !== '') {
    $like = '%' . addcslashes(mb_substr($f['q'], 0, 80), '%_\\') . '%';
    $where[] = "(t.title LIKE ? OR t.description LIKE ? OR t.category_name LIKE ?)"; $types .= 'sss'; array_push($params, $like, $like, $like);
}
if ($f['category']) { $where[] = "t.category_id = ?"; $types .= 'i'; $params[] = $f['category']; }
if ($f['max_price']) { $where[] = "t.base_price <= ?"; $types .= 'i'; $params[] = $f['max_price']; }
if ($f['min_rating'] > 0) { $where[] = "COALESCE(t.avg_rating, 0) >= ?"; $types .= 'd'; $params[] = $f['min_rating']; }
if ($f['type']) { $where[] = "t.kind = ?"; $types .= 's'; $params[] = $f['type']; }
$from = "FROM ($union) t" . ($where ? ' WHERE ' . implode(' AND ', $where) : '');

$stmt = $conn->prepare("SELECT COUNT(*) AS c $from");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

$per_page = 12;
$page = current_page();
$offset = ($page - 1) * $per_page;
$stmt = $conn->prepare("SELECT t.* $from ORDER BY " . $sorts[$f['sort']] . " LIMIT $per_page OFFSET $offset");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$rows = $stmt->get_result();

$fav_ids = null;
if ($user && $user['role'] === 'customer') {
    $fav_ids = [];
    $fs = $conn->prepare("SELECT item_type, item_id FROM favourites WHERE user_id = ?");
    $fs->bind_param("i", $user['id']);
    $fs->execute();
    $fr = $fs->get_result();
    while ($x = $fr->fetch_assoc()) $fav_ids[$x['item_type'] . ':' . $x['item_id']] = true;
    $fs->close();
}
$other = $group === 'technical' ? 'non_technical' : 'technical';
$current_cat = null;
foreach ($cats as $c) if ((int) $c['id'] === $f['category']) $current_cat = $c;

$page_title = ($current_cat ? $current_cat['name'] . ' — ' : '') . $G['label'] . " work — GigMitra";
$meta_description = $G['tagline'];
require "includes/header.php";
?>

<section class="group-hero group-<?= h($group) ?>">
  <div class="group-hero-art" aria-hidden="true">
    <?php foreach ($G['art'] as $i => $a): ?><img src="static/img/covers/<?= h($a) ?>.svg" alt="" style="--i:<?= $i ?>"><?php endforeach; ?>
  </div>
  <div class="wrap group-hero-inner">
    <nav class="crumbs"><a href="index.php">Home</a> &rsaquo; <a href="browse.php?group=<?= h($group) ?>"><?= h($G['label']) ?></a><?php if ($current_cat): ?> &rsaquo; <span><?= h($current_cat['name']) ?></span><?php endif; ?></nav>
    <span class="group-pill"><?= $G['icon'] ?> <?= h($G['label']) ?></span>
    <h1><?= $current_cat ? h($current_cat['name']) : h($G['label']) . ' work' ?></h1>
    <p><?= h($G['tagline']) ?></p>
    <form class="group-search" method="get" action="browse.php">
      <input type="hidden" name="group" value="<?= h($group) ?>">
      <?php if ($f['category']): ?><input type="hidden" name="category" value="<?= (int) $f['category'] ?>"><?php endif; ?>
      <input type="text" name="q" value="<?= h($f['q']) ?>" placeholder="Search <?= h(strtolower($G['label'])) ?> work...">
      <button type="submit">Search</button>
    </form>
    <a class="group-switch" href="browse.php?group=<?= h($other) ?>">Looking for <?= h(strtolower($groups[$other]['label'])) ?> work instead? &rarr;</a>
  </div>
</section>

<section class="listing-page">
  <div class="wrap">
    <div class="cat-rail" data-reveal>
      <a class="cat-pill <?= $f['category'] ? '' : 'is-active' ?>" href="browse.php?group=<?= h($group) ?>"><span>&#10024;</span>All <small><?= array_sum(array_column($cats, 'n')) ?></small></a>
      <?php foreach ($cats as $c): ?>
        <a class="cat-pill <?= (int) $c['id'] === $f['category'] ? 'is-active' : '' ?>" href="<?= h(category_link($c)) ?>"><span><?= category_icon($c['name']) ?></span><?= h($c['name']) ?> <small><?= (int) $c['n'] ?></small></a>
      <?php endforeach; ?>
    </div>

    <form class="filter-bar filter-bar-wide" method="get" action="browse.php">
      <input type="hidden" name="group" value="<?= h($group) ?>">
      <input type="text" name="q" placeholder="Search..." value="<?= h($f['q']) ?>">
      <select name="category">
        <option value="">All categories</option>
        <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $f['category'] === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?>
      </select>
      <select name="type">
        <option value="">Online and at home</option>
        <option value="gig" <?= $f['type'] === 'gig' ? 'selected' : '' ?>>Delivered online</option>
        <option value="service" <?= $f['type'] === 'service' ? 'selected' : '' ?>>At your place</option>
      </select>
      <input type="number" name="max_price" min="0" placeholder="Max &#8377;" value="<?= h($f['max_price'] ?? '') ?>">
      <select name="min_rating">
        <option value="">Any rating</option>
        <?php foreach ([4.5, 4, 3] as $r): ?><option value="<?= $r ?>" <?= $f['min_rating'] == $r ? 'selected' : '' ?>><?= $r ?>+ stars</option><?php endforeach; ?>
      </select>
      <select name="sort">
        <option value="popular" <?= $f['sort'] === 'popular' ? 'selected' : '' ?>>Most popular</option>
        <option value="rating" <?= $f['sort'] === 'rating' ? 'selected' : '' ?>>Top rated</option>
        <option value="newest" <?= $f['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option>
        <option value="price_low" <?= $f['sort'] === 'price_low' ? 'selected' : '' ?>>Price: low to high</option>
        <option value="price_high" <?= $f['sort'] === 'price_high' ? 'selected' : '' ?>>Price: high to low</option>
      </select>
      <button class="btn-secondary" type="submit">Apply</button>
      <a class="btn-link" href="browse.php?group=<?= h($group) ?>">Reset</a>
    </form>

    <p class="result-line"><strong><?= $total ?></strong> <?= $total === 1 ? 'listing' : 'listings' ?> found</p>
    <div class="card-grid card-grid-4">
      <?php if ($total === 0): ?><p class="empty-note">Nothing matches those filters. Try a different search or <a class="text-link" href="browse.php?group=<?= h($group) ?>">reset the filters</a>.</p><?php endif; ?>
      <?php while ($row = $rows->fetch_assoc()): $kind = $row['kind']; require "includes/listing_card.php"; endwhile; ?>
    </div>
    <?= pager($total, $per_page, $page) ?>
  </div>
</section>

<?php require "includes/footer.php"; ?>
