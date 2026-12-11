<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_role($user, ['provider']);

$type = $_GET['type'] ?? $_POST['type'] ?? '';
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$is_gig = ($type === 'gig');
if (!$is_gig && $type !== 'service') {
    redirect("provider_listings.php");
}
$table = $is_gig ? 'gigs' : 'local_services';

$stmt = $conn->prepare("SELECT * FROM $table WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $user['id']);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$item) {
    http_response_code(404);
    die("<h1>404 — Listing not found</h1><p><a href='provider_listings.php'>Back to my listings</a></p>");
}

$kind = $is_gig ? 'digital' : 'local';
$stmt = $conn->prepare("SELECT * FROM categories WHERE kind = ?");
$stmt->bind_param("s", $kind);
$stmt->execute();
$categories = $stmt->get_result();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = (int) $_POST['category_id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = (int) $_POST['base_price'];

    if (strlen($title) < 5) $errors[] = "Title must be at least 5 characters.";
    if (strlen($description) < 10) $errors[] = "Please write a short description (10+ characters).";
    if ($price < 50) $errors[] = "Price must be at least ₹50.";

    if ($is_gig) {
        $days = (int) $_POST['delivery_time_days'];
        if ($days < 1) $errors[] = "Delivery time must be at least 1 day.";
    } else {
        $minutes = (int) $_POST['duration_minutes'];
        $city = trim($_POST['city']);
        $radius = (int) $_POST['service_radius_km'];
        if ($minutes < 15) $errors[] = "Duration must be at least 15 minutes.";
        if ($city === '') $errors[] = "Please enter the city.";
        if ($radius < 1) $errors[] = "Service radius must be at least 1 km.";
    }

    if (empty($errors)) {
        if ($is_gig) {
            $stmt = $conn->prepare("UPDATE gigs SET category_id = ?, title = ?, description = ?, base_price = ?, delivery_time_days = ?
                                     WHERE id = ? AND user_id = ?");
            $stmt->bind_param("issiiii", $category_id, $title, $description, $price, $days, $id, $user['id']);
        } else {
            $stmt = $conn->prepare("UPDATE local_services SET category_id = ?, title = ?, description = ?, base_price = ?,
                                     duration_minutes = ?, city = ?, service_radius_km = ? WHERE id = ? AND user_id = ?");
            $stmt->bind_param("issiisiii", $category_id, $title, $description, $price, $minutes, $city, $radius, $id, $user['id']);
        }
        $stmt->execute();
        $stmt->close();
        if ($is_gig) {
            list($cover, $cover_err) = save_image_upload($_FILES['cover'] ?? null, 'covers', 'gig' . $user['id']);
            if ($cover) { $cs = $conn->prepare("UPDATE gigs SET cover = ? WHERE id = ? AND user_id = ?"); $cs->bind_param("sii", $cover, $id, $user['id']); $cs->execute(); }
            $opt_err = save_gig_options($conn, $id, $price, $days, $_POST);
            if ($opt_err || $cover_err) { set_flash("Saved, but: " . ($opt_err ?: $cover_err), "error"); redirect("provider_listings.php"); }
        }
        set_flash("Listing updated.", "success");
        redirect("provider_listings.php");
    }
    // keep what the user typed if there were errors
    $item = array_merge($item, $_POST);
}

$page_title = "Edit listing — GigMitra";
require "includes/header.php";
?>

<section class="wrap page-narrow">
  <?php $active_tab = 'listings'; require "includes/provider_nav.php"; ?>
  <h1>Edit <?= $is_gig ? 'gig' : 'service' ?></h1>

  <?php if ($errors): ?>
    <div class="flash flash-error form-errors"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <form class="form-grid card-form" method="post" action="edit_listing.php" enctype="multipart/form-data" novalidate>
    <input type="hidden" name="type" value="<?= h($type) ?>">
    <input type="hidden" name="id" value="<?= (int)$id ?>">
    <label>Category
      <select name="category_id">
        <?php while ($cat = $categories->fetch_assoc()): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= $cat['id'] == $item['category_id'] ? 'selected' : '' ?>><?= h($cat['name']) ?></option>
        <?php endwhile; ?>
      </select>
    </label>
    <label>Title <input type="text" name="title" value="<?= h($item['title']) ?>" required></label>
    <label>Description <textarea name="description" rows="4" required><?= h($item['description']) ?></textarea></label>
    <div class="form-row">
      <label>Price (&#8377;) <input type="number" name="base_price" min="50" value="<?= (int)$item['base_price'] ?>" required></label>
      <?php if ($is_gig): ?>
        <label>Delivery time (days) <input type="number" name="delivery_time_days" min="1" value="<?= (int)$item['delivery_time_days'] ?>" required></label>
      <?php else: ?>
        <label>Duration (minutes) <input type="number" name="duration_minutes" min="15" value="<?= (int)$item['duration_minutes'] ?>" required></label>
      <?php endif; ?>
    </div>
    <?php if (!$is_gig): ?>
      <div class="form-row">
        <label>City <input type="text" name="city" value="<?= h($item['city']) ?>" required></label>
        <label>Service radius (km) <input type="number" name="service_radius_km" min="1" value="<?= (int)$item['service_radius_km'] ?>"></label>
      </div>
    <?php endif; ?>
    <?php if ($is_gig): ?>
      <label>Cover image (leave empty to keep the current one)
        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp">
      </label>
      <?= gig_options_fields($conn, $id) ?>
    <?php endif; ?>
    <div class="form-actions">
      <button class="btn-primary btn-local" type="submit">Save changes</button>
      <a class="btn-secondary" href="provider_listings.php">Cancel</a>
    </div>
  </form>
</section>

<?php require "includes/footer.php"; ?>
