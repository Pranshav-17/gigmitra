<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_role($user, ['provider']);

if (!$user['is_approved']) {
    set_flash("Your provider account is awaiting admin approval before you can list a gig.", "error");
    redirect("dashboard.php");
}

$categories = $conn->query("SELECT * FROM categories WHERE kind = 'digital'");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = (int) $_POST['category_id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $base_price = (int) $_POST['base_price'];
    $delivery_time_days = (int) $_POST['delivery_time_days'];

    $errors = [];
    if (strlen($title) < 5) $errors[] = "Title must be at least 5 characters.";
    if (strlen($description) < 10) $errors[] = "Please write a short description (10+ characters).";
    if ($base_price < 50) $errors[] = "Price must be at least ₹50.";
    if ($delivery_time_days < 1) $errors[] = "Delivery time must be at least 1 day.";
    list($cover, $cover_err) = save_image_upload($_FILES['cover'] ?? null, 'covers', 'gig' . $user['id']);
    if ($cover_err) $errors[] = $cover_err;

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO gigs (user_id, category_id, title, description, base_price, delivery_time_days, cover)
                                 VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iissiis", $user['id'], $category_id, $title, $description, $base_price, $delivery_time_days, $cover);
        $stmt->execute();
        $new_gig_id = $stmt->insert_id; // the auto-increment id MySQL just assigned
        $stmt->close();
        $opt_err = save_gig_options($conn, $new_gig_id, $base_price, $delivery_time_days, $_POST);
        set_flash($opt_err ? "Gig published, but packages/extras were not saved: $opt_err" : "Gig published!", $opt_err ? "error" : "success");
        redirect("gig_detail.php?id=" . $new_gig_id);
    }
}

$page_title = "List a Gig — GigMitra";
require "includes/header.php";
?>

<section class="auth-wrap">
  <div class="auth-card">
    <h1>List a new gig</h1>
    <p class="auth-sub">Digital, Fiverr-style: fixed price, fixed delivery time, no location needed.</p>

    <?php if (!empty($errors)): ?>
      <div class="flash flash-error form-errors"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form class="form-grid" method="post" action="create_gig.php" enctype="multipart/form-data">
      <label>Category
        <select name="category_id" required>
          <?php while ($cat = $categories->fetch_assoc()): ?>
            <option value="<?= (int)$cat['id'] ?>"><?= h($cat['name']) ?></option>
          <?php endwhile; ?>
        </select>
      </label>
      <label>Title
        <input type="text" name="title" placeholder="e.g. I will design a minimal logo" required>
      </label>
      <label>Description
        <textarea name="description" rows="4" required></textarea>
      </label>
      <div class="form-row">
        <label>Base price (&#8377;)
          <input type="number" name="base_price" min="50" required>
        </label>
        <label>Delivery time (days)
          <input type="number" name="delivery_time_days" min="1" value="3" required>
        </label>
      </div>
      <label>Cover image (optional, JPG/PNG/WEBP, max 1 MB)
        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp">
      </label>
      <?= gig_options_fields($conn, null) ?>
      <button class="btn-primary btn-block" type="submit">Publish gig</button>
    </form>
  </div>
</section>

<?php require "includes/footer.php"; ?>
