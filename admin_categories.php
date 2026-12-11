<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? '');
    if ($a === 'add_category' || $a === 'rename_category') {
        if (mb_strlen($name) < 3 || mb_strlen($name) > 60) { set_flash("Category name must be 3 to 60 characters.", "error"); redirect("admin_categories.php"); }
        if ($a === 'add_category') {
            $kind = ($_POST['kind'] ?? '') === 'local' ? 'local' : 'digital';
            $stmt = $conn->prepare("SELECT id FROM categories WHERE name = ?"); $stmt->bind_param("s", $name); $stmt->execute();
            if ($stmt->get_result()->num_rows) { set_flash("That category already exists.", "error"); redirect("admin_categories.php"); }
            $group = valid_skill_group($_POST['skill_group'] ?? '') ?? 'non_technical';
            $stmt = $conn->prepare("INSERT INTO categories (name, kind, skill_group) VALUES (?, ?, ?)"); $stmt->bind_param("sss", $name, $kind, $group); $stmt->execute();
            audit($conn, $user['id'], 'category_added', 'category', $stmt->insert_id, "Added $name ($kind, $group)");
            set_flash("Category added.", "success");
        } else {
            $id = (int) $_POST['id'];
            $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE id = ?"); $stmt->bind_param("si", $name, $id); $stmt->execute();
            audit($conn, $user['id'], 'category_renamed', 'category', $id, "Renamed to $name");
            set_flash("Category renamed.", "success");
        }
    } elseif ($a === 'set_group') {
        $id = (int) ($_POST['id'] ?? 0);
        $group = valid_skill_group($_POST['skill_group'] ?? '');
        if ($id && $group) {
            $stmt = $conn->prepare("UPDATE categories SET skill_group = ? WHERE id = ?"); $stmt->bind_param("si", $group, $id); $stmt->execute();
            audit($conn, $user['id'], 'category_group', 'category', $id, "Moved to $group");
            set_flash("Category moved to " . skill_groups()[$group]['label'] . ".", "success");
        }
    } elseif ($a === 'add_city') {
        $state = trim($_POST['state'] ?? '');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60 || mb_strlen($state) < 2) { set_flash("Enter a city and a state.", "error"); redirect("admin_categories.php"); }
        $stmt = $conn->prepare("INSERT IGNORE INTO cities (name, state) VALUES (?, ?)"); $stmt->bind_param("ss", $name, $state); $stmt->execute();
        if ($stmt->affected_rows) { audit($conn, $user['id'], 'city_added', 'city', $stmt->insert_id, "Added $name, $state"); set_flash("City added.", "success"); }
        else set_flash("That city already exists.", "error");
    }
    redirect("admin_categories.php");
}
$cats = $conn->query("SELECT c.*, (SELECT COUNT(*) FROM gigs g WHERE g.category_id = c.id) + (SELECT COUNT(*) FROM local_services s WHERE s.category_id = c.id) AS listings FROM categories c ORDER BY c.kind, c.name");
$cities = $conn->query("SELECT * FROM cities ORDER BY state, name");
$page_title = "Categories & cities — GigMitra";
require "includes/header.php";
?>
<section class="wrap">
  <?php $active_tab = 'categories'; require "includes/admin_nav.php"; ?>
  <h1>Categories &amp; cities</h1>
  <div class="chart-grid">
    <div class="chart-card"><h3>Categories</h3>
      <form class="inline-form" method="post" action="admin_categories.php"><input type="hidden" name="action" value="add_category">
        <input type="text" name="name" placeholder="New category name" maxlength="60" required>
        <select name="kind" title="How orders work"><option value="digital">Gig (delivered online)</option><option value="local">Service (at the customer's place)</option></select>
        <select name="skill_group" title="Where customers find it"><option value="technical">Technical</option><option value="non_technical">Non-technical</option></select>
        <button class="btn-primary btn-small" type="submit">Add</button></form>
      <div class="table-responsive"><table class="order-table"><thead><tr><th>Name</th><th>Type</th><th>Group</th><th>Listings</th><th>Rename</th></tr></thead><tbody>
      <?php while ($c = $cats->fetch_assoc()): ?>
        <tr><td><?= h($c['name']) ?></td><td><?= $c['kind'] === 'local' ? 'Service (on-site)' : 'Gig (online)' ?></td>
          <td><form class="inline-form" method="post" action="admin_categories.php"><input type="hidden" name="action" value="set_group"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <select name="skill_group" onchange="this.form.submit()"><?php foreach (skill_groups() as $gk => $gv): ?><option value="<?= $gk ?>" <?= $c['skill_group'] === $gk ? 'selected' : '' ?>><?= h($gv['label']) ?></option><?php endforeach; ?></select></form></td><td><?= (int)$c['listings'] ?></td>
          <td><form class="inline-form" method="post" action="admin_categories.php"><input type="hidden" name="action" value="rename_category"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <input type="text" name="name" value="<?= h($c['name']) ?>" maxlength="60" required><button class="btn-secondary btn-small" type="submit">Save</button></form></td></tr>
      <?php endwhile; ?></tbody></table></div></div>
    <div class="chart-card"><h3>Cities</h3>
      <form class="inline-form" method="post" action="admin_categories.php"><input type="hidden" name="action" value="add_city">
        <input type="text" name="name" placeholder="City" maxlength="60" required><input type="text" name="state" placeholder="State" maxlength="60" required>
        <button class="btn-primary btn-small" type="submit">Add</button></form>
      <div class="table-responsive"><table class="order-table"><thead><tr><th>City</th><th>State</th></tr></thead><tbody>
      <?php while ($c = $cities->fetch_assoc()): ?><tr><td><?= h($c['name']) ?></td><td><?= h($c['state']) ?></td></tr><?php endwhile; ?></tbody></table></div></div>
  </div>
</section>
<?php require "includes/footer.php"; ?>
