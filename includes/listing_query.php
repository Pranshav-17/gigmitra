<?php
// Shared search/sort/filter/pagination for gig_list.php and service_list.php.
// Expects $kind ('gig' or 'service'). Sets: $rows, $total, $page, $per_page, $f (the filter values), $fav_ids.
$is_gig = $kind === 'gig';
$table = $is_gig ? 'gigs' : 'local_services';
$per_page = 12;
$page = current_page();

$f = [
    'q' => trim($_GET['q'] ?? ''),
    'category' => (int) ($_GET['category'] ?? 0),
    'min_price' => ($_GET['min_price'] ?? '') !== '' ? max(0, (int) $_GET['min_price']) : null,
    'max_price' => ($_GET['max_price'] ?? '') !== '' ? max(0, (int) $_GET['max_price']) : null,
    'min_rating' => (float) ($_GET['min_rating'] ?? 0),
    'city' => trim($_GET['city'] ?? ''),
    'max_days' => ($_GET['max_days'] ?? '') !== '' ? (int) $_GET['max_days'] : null,
    'sort' => $_GET['sort'] ?? 'newest',
];
$sorts = ['newest' => 'x.created_at DESC', 'price_low' => 'x.base_price ASC, x.id', 'price_high' => 'x.base_price DESC, x.id',
          'rating' => 'COALESCE(rt.avg_rating, 0) DESC, rt.review_count DESC, x.id', 'popular' => 'COALESCE(rt.review_count, 0) DESC, x.id'];
if (!isset($sorts[$f['sort']])) $f['sort'] = 'newest';

// Average rating of the listing's own reviews (hidden reviews are ignored).
$from = "FROM $table x JOIN categories c ON x.category_id = c.id JOIN users u ON x.user_id = u.id
         LEFT JOIN (SELECT o.item_id, AVG(r.rating) AS avg_rating, COUNT(*) AS review_count
                    FROM reviews r JOIN orders o ON o.id = r.order_id
                    WHERE o.item_type = '$kind' AND r.is_hidden = 0 GROUP BY o.item_id) rt ON rt.item_id = x.id
         WHERE x.status = 'active' AND u.is_active = 1";
$types = ''; $params = [];
$add = function ($sql, $type, $val) use (&$from, &$types, &$params) { $from .= " AND $sql"; $types .= $type; $params[] = $val; };
if ($f['q'] !== '') {
    $like = '%' . addcslashes(mb_substr($f['q'], 0, 80), '%_\\') . '%';   // a typed % or _ is searched literally
    $add("(x.title LIKE ? OR x.description LIKE ?)", 's', $like); $types .= 's'; $params[] = $like;
}
if ($f['category']) $add("x.category_id = ?", 'i', $f['category']);
if ($f['min_price'] !== null) $add("x.base_price >= ?", 'i', $f['min_price']);
if ($f['max_price'] !== null && $f['max_price'] > 0) $add("x.base_price <= ?", 'i', $f['max_price']);
if ($f['min_rating'] > 0) $add("COALESCE(rt.avg_rating, 0) >= ?", 'd', $f['min_rating']);
if (!$is_gig && $f['city'] !== '') $add("x.city = ?", 's', $f['city']);
if ($is_gig && $f['max_days']) $add("x.delivery_time_days <= ?", 'i', $f['max_days']);

$stmt = $conn->prepare("SELECT COUNT(*) AS c $from");
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

$offset = ($page - 1) * $per_page;
$select = "SELECT x.*, c.name AS category_name, u.name AS provider_name, rt.avg_rating, rt.review_count";
$stmt = $conn->prepare("$select $from ORDER BY " . $sorts[$f['sort']] . " LIMIT $per_page OFFSET $offset");
if ($types) $stmt->bind_param($types, ...$params);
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
