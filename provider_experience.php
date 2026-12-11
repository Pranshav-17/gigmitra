<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_role($user, ['provider']);

$errors = [];
$old = ['role_title' => '', 'organisation' => '', 'start_year' => '', 'end_year' => '', 'description' => ''];
$this_year = (int) date('Y');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        // "AND user_id = ?" makes sure a provider can only delete their OWN rows.
        $stmt = $conn->prepare("DELETE FROM provider_experience WHERE id = ? AND user_id = ?");
        $exp_id = (int) $_POST['id'];
        $stmt->bind_param("ii", $exp_id, $user['id']);
        $stmt->execute();
        $stmt->close();
        set_flash("Experience removed.", "success");
        redirect("provider_experience.php");
    }

    if ($action === 'add') {
        $old['role_title'] = trim($_POST['role_title'] ?? '');
        $old['organisation'] = trim($_POST['organisation'] ?? '');
        $old['start_year'] = trim($_POST['start_year'] ?? '');
        $old['end_year'] = trim($_POST['end_year'] ?? '');
        $old['description'] = trim($_POST['description'] ?? '');

        $start = (int) $old['start_year'];
        $end = $old['end_year'] === '' ? null : (int) $old['end_year']; // blank = still working here

        if (strlen($old['role_title']) < 2) $errors[] = "Please enter your role or job title.";
        if (strlen($old['organisation']) < 2) $errors[] = "Please enter the organisation or 'Self-employed'.";
        if ($start < 1980 || $start > $this_year) $errors[] = "Start year must be between 1980 and $this_year.";
        if ($end !== null && ($end < $start || $end > $this_year)) $errors[] = "End year must be between the start year and $this_year (or leave it blank if you still work there).";

        if (empty($errors)) {
            $stmt = $conn->prepare("INSERT INTO provider_experience (user_id, role_title, organisation, start_year, end_year, description)
                                     VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issiis", $user['id'], $old['role_title'], $old['organisation'], $start, $end, $old['description']);
            $stmt->execute();
            $stmt->close();
            set_flash("Experience added.", "success");
            redirect("provider_experience.php");
        }
    }
}

$stmt = $conn->prepare("SELECT * FROM provider_experience WHERE user_id = ? ORDER BY COALESCE(end_year, 9999) DESC, start_year DESC");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$items = $stmt->get_result();

$page_title = "Experience — GigMitra";
require "includes/header.php";
?>

<section class="wrap page-narrow">
  <?php $active_tab = 'experience'; require "includes/provider_nav.php"; ?>
  <h1>Your experience</h1>
  <p class="auth-sub">Jobs and roles you have held. Shown on your public profile.</p>

  <?php if ($items->num_rows === 0): ?>
    <p class="empty-note">You haven't added any experience yet.</p>
  <?php endif; ?>
  <div class="entry-list">
    <?php while ($e = $items->fetch_assoc()): ?>
      <div class="entry-card">
        <div>
          <strong><?= h($e['role_title']) ?></strong>
          <span class="entry-meta"><?= h($e['organisation']) ?> &middot; <?= (int)$e['start_year'] ?> &ndash; <?= $e['end_year'] ? (int)$e['end_year'] : 'Present' ?></span>
          <?php if ($e['description']): ?><p><?= nl2br(h($e['description'])) ?></p><?php endif; ?>
        </div>
        <form method="post" action="provider_experience.php" onsubmit="return confirm('Remove this experience?');">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
          <button class="btn-danger btn-small" type="submit">Remove</button>
        </form>
      </div>
    <?php endwhile; ?>
  </div>

  <h2 class="section-title">Add experience</h2>
  <?php if ($errors): ?>
    <div class="flash flash-error form-errors"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <form class="form-grid card-form" method="post" action="provider_experience.php" novalidate>
    <input type="hidden" name="action" value="add">
    <div class="form-row">
      <label>Role / job title <input type="text" name="role_title" value="<?= h($old['role_title']) ?>" required></label>
      <label>Organisation <input type="text" name="organisation" value="<?= h($old['organisation']) ?>" placeholder="Company or Self-employed" required></label>
    </div>
    <div class="form-row">
      <label>Start year <input type="number" name="start_year" min="1980" max="<?= $this_year ?>" value="<?= h($old['start_year']) ?>" required></label>
      <label>End year <input type="number" name="end_year" min="1980" max="<?= $this_year ?>" value="<?= h($old['end_year']) ?>">
        <span class="field-hint">Leave blank if you still work here.</span></label>
    </div>
    <label>What did you do? <textarea name="description" rows="3"><?= h($old['description']) ?></textarea></label>
    <button class="btn-primary btn-local" type="submit">Add experience</button>
  </form>
</section>

<?php require "includes/footer.php"; ?>
