<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_role($user, ['provider']);

if (!$user['is_approved']) {
    set_flash("Your provider account is awaiting admin approval before you can list a service.", "error");
    redirect("dashboard.php");
}

$categories = $conn->query("SELECT * FROM categories WHERE kind = 'local'");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = (int) $_POST['category_id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $base_price = (int) $_POST['base_price'];
    $duration_minutes = (int) $_POST['duration_minutes'];
    $city = trim($_POST['city']);
    $service_radius_km = (int) ($_POST['service_radius_km'] ?: 5);

    $stmt = $conn->prepare("INSERT INTO local_services
        (user_id, category_id, title, description, base_price, duration_minutes, city, service_radius_km)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissiisi", $user['id'], $category_id, $title, $description,
                       $base_price, $duration_minutes, $city, $service_radius_km);
    $stmt->execute();
    $new_service_id = $stmt->insert_id;
    $stmt->close();

    set_flash("Service published!", "success");
    redirect("service_detail.php?id=" . $new_service_id);
}

$page_title = "List a Service — GigMitra";
require "includes/header.php";
?>

<section class="auth-wrap">
  <div class="auth-card">
    <h1>List a new home service</h1>
    <p class="auth-sub">Urban-Company style: fixed price, fixed duration, tied to a city and radius.</p>

    <form class="form-grid" method="post" action="create_service.php">
      <label>Category
        <select name="category_id" required>
          <?php while ($cat = $categories->fetch_assoc()): ?>
            <option value="<?= (int)$cat['id'] ?>"><?= h($cat['name']) ?></option>
          <?php endwhile; ?>
        </select>
      </label>
      <label>Title
        <input type="text" name="title" placeholder="e.g. Deep home cleaning (2BHK)" required>
      </label>
      <label>Description
        <textarea name="description" rows="4" required></textarea>
      </label>
      <div class="form-row">
        <label>Base price (&#8377;)
          <input type="number" name="base_price" min="50" required>
        </label>
        <label>Duration (minutes)
          <input type="number" name="duration_minutes" min="15" value="60" required>
        </label>
      </div>
      <div class="form-row">
        <label>City
          <input type="text" name="city" required>
        </label>
        <label>Service radius (km)
          <input type="number" name="service_radius_km" min="1" value="10">
        </label>
      </div>
      <button class="btn-primary btn-local btn-block" type="submit">Publish service</button>
    </form>
  </div>
</section>

<?php require "includes/footer.php"; ?>
