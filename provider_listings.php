<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_role($user, ['provider']);

$stmt = $conn->prepare("SELECT g.*, c.name AS category_name,
                          (SELECT COUNT(*) FROM orders o WHERE o.item_type = 'gig' AND o.item_id = g.id) AS order_count
                        FROM gigs g JOIN categories c ON g.category_id = c.id
                        WHERE g.user_id = ? ORDER BY g.created_at DESC");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$gigs = $stmt->get_result();

$stmt = $conn->prepare("SELECT s.*, c.name AS category_name,
                          (SELECT COUNT(*) FROM orders o WHERE o.item_type = 'service' AND o.item_id = s.id) AS order_count
                        FROM local_services s JOIN categories c ON s.category_id = c.id
                        WHERE s.user_id = ? ORDER BY s.created_at DESC");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$services = $stmt->get_result();

$page_title = "My listings — GigMitra";
require "includes/header.php";
?>

<section class="wrap">
  <?php $active_tab = 'listings'; require "includes/provider_nav.php"; ?>
  <div class="listing-header">
    <h1>My listings</h1>
    <div class="dash-links">
      <a href="create_gig.php" class="btn-secondary">+ Post a gig</a>
      <a href="create_service.php" class="btn-secondary btn-secondary-local">+ Post a service</a>
    </div>
  </div>
  <?php if (!$user['is_approved']): ?>
    <p class="empty-note">Your account is awaiting admin approval. You can post gigs and services once it is approved.</p>
  <?php endif; ?>

  <?php
  // One reusable block that prints either table, so gigs and services share the same layout.
  function render_listing_table($rows, $type, $detail_page) { ?>
    <?php if ($rows->num_rows === 0): ?>
      <p class="empty-note">Nothing posted here yet.</p>
    <?php else: ?>
    <div class="table-responsive">
      <table class="order-table">
        <thead><tr><th>Title</th><th>Category</th><th>Price</th><th>Orders</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php while ($row = $rows->fetch_assoc()): ?>
            <tr>
              <td><a class="text-link" href="<?= $detail_page ?>?id=<?= (int)$row['id'] ?>"><?= h($row['title']) ?></a></td>
              <td><?= h($row['category_name']) ?></td>
              <td>&#8377;<?= (int)$row['base_price'] ?></td>
              <td><?= (int)$row['order_count'] ?></td>
              <td><span class="status-pill status-<?= h($row['status']) ?>"><?= h($row['status']) ?></span></td>
              <td class="admin-actions">
                <a class="btn-secondary btn-small" href="edit_listing.php?type=<?= $type ?>&id=<?= (int)$row['id'] ?>">Edit</a>
                <form method="post" action="listing_action.php">
                  <input type="hidden" name="type" value="<?= $type ?>">
                  <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                  <input type="hidden" name="action" value="toggle">
                  <button class="btn-secondary btn-small" type="submit"><?= $row['status'] === 'active' ? 'Pause' : 'Activate' ?></button>
                </form>
                <form method="post" action="listing_action.php" onsubmit="return confirm('Delete this listing permanently?');">
                  <input type="hidden" name="type" value="<?= $type ?>">
                  <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                  <input type="hidden" name="action" value="delete">
                  <button class="btn-danger btn-small" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  <?php } ?>

  <h2 class="section-title">Gigs <small class="note">delivered online</small></h2>
  <?php render_listing_table($gigs, 'gig', 'gig_detail.php'); ?>
  <h2 class="section-title">Services <small class="note">at the customer's place</small></h2>
  <?php render_listing_table($services, 'service', 'service_detail.php'); ?>
</section>

<?php require "includes/footer.php"; ?>
