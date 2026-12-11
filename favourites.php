<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['customer']);

$stmt = $conn->prepare("SELECT 'gig' AS kind, g.id, g.title, g.base_price, g.delivery_time_days, NULL AS duration_minutes, NULL AS city, g.cover, g.user_id,
                               c.name AS category_name, u.name AS provider_name, f.created_at AS saved_at,
                               (SELECT AVG(r.rating) FROM reviews r JOIN orders o ON o.id = r.order_id WHERE o.item_type = 'gig' AND o.item_id = g.id AND r.is_hidden = 0) AS avg_rating,
                               (SELECT COUNT(*) FROM reviews r JOIN orders o ON o.id = r.order_id WHERE o.item_type = 'gig' AND o.item_id = g.id AND r.is_hidden = 0) AS review_count
                        FROM favourites f JOIN gigs g ON f.item_type = 'gig' AND g.id = f.item_id
                        JOIN categories c ON c.id = g.category_id JOIN users u ON u.id = g.user_id
                        WHERE f.user_id = ?
                        UNION ALL
                        SELECT 'service', s.id, s.title, s.base_price, NULL, s.duration_minutes, s.city, NULL, s.user_id,
                               c.name, u.name, f.created_at,
                               (SELECT AVG(r.rating) FROM reviews r JOIN orders o ON o.id = r.order_id WHERE o.item_type = 'service' AND o.item_id = s.id AND r.is_hidden = 0),
                               (SELECT COUNT(*) FROM reviews r JOIN orders o ON o.id = r.order_id WHERE o.item_type = 'service' AND o.item_id = s.id AND r.is_hidden = 0)
                        FROM favourites f JOIN local_services s ON f.item_type = 'service' AND s.id = f.item_id
                        JOIN categories c ON c.id = s.category_id JOIN users u ON u.id = s.user_id
                        WHERE f.user_id = ?
                        ORDER BY saved_at DESC");
$stmt->bind_param("ii", $user['id'], $user['id']);
$stmt->execute();
$items = $stmt->get_result();

$fav_ids = [];                       // everything on this page is saved, so every heart is filled
$page_title = "Saved — GigMitra";
require "includes/header.php";
?>
<section class="listing-page">
  <div class="wrap">
    <div class="listing-header"><h1>Saved for later <span class="result-count"><?= $items->num_rows ?></span></h1></div>
    <div class="card-grid">
      <?php if ($items->num_rows === 0): ?>
        <p class="empty-note">Nothing saved yet. Tap the heart on any gig or service to keep it here.</p>
      <?php endif; ?>
      <?php while ($row = $rows_item = $items->fetch_assoc()):
          $kind = $row['kind']; $fav_ids = [$kind . ':' . $row['id'] => true];
          require "includes/listing_card.php";
      endwhile; ?>
    </div>
  </div>
</section>
<?php require "includes/footer.php"; ?>
