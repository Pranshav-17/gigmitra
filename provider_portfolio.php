<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_role($user, ['provider']);

$errors = [];
$old = ['title' => '', 'description' => '', 'project_url' => '', 'completed_year' => ''];
$this_year = (int) date('Y');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM provider_portfolio WHERE id = ? AND user_id = ?");
        $work_id = (int) $_POST['id'];
        $stmt->bind_param("ii", $work_id, $user['id']);
        $stmt->execute();
        $stmt->close();
        set_flash("Previous work removed.", "success");
        redirect("provider_portfolio.php");
    }

    if ($action === 'add') {
        foreach (['title', 'description', 'project_url', 'completed_year'] as $f) {
            $old[$f] = trim($_POST[$f] ?? '');
        }
        $year = (int) $old['completed_year'];

        if (strlen($old['title']) < 3) $errors[] = "Please give the project a title.";
        if ($year < 1990 || $year > $this_year) $errors[] = "Year completed must be between 1990 and $this_year.";
        if ($old['project_url'] !== '' && !preg_match('#^https?://#i', $old['project_url'])) {
            $errors[] = "The project link must start with http:// or https://";
        }
        if ($old['project_url'] !== '' && !filter_var($old['project_url'], FILTER_VALIDATE_URL)) {
            $errors[] = "That project link doesn't look valid.";
        }

        if (empty($errors)) {
            $url = $old['project_url'] === '' ? null : $old['project_url'];
            $stmt = $conn->prepare("INSERT INTO provider_portfolio (user_id, title, description, project_url, completed_year)
                                     VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("isssi", $user['id'], $old['title'], $old['description'], $url, $year);
            $stmt->execute();
            $stmt->close();
            set_flash("Previous work added.", "success");
            redirect("provider_portfolio.php");
        }
    }
}

$stmt = $conn->prepare("SELECT * FROM provider_portfolio WHERE user_id = ? ORDER BY completed_year DESC, id DESC");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$items = $stmt->get_result();

$page_title = "Previous work — GigMitra";
require "includes/header.php";
?>

<section class="wrap page-narrow">
  <?php $active_tab = 'portfolio'; require "includes/provider_nav.php"; ?>
  <h1>Your previous work</h1>
  <p class="auth-sub">Show customers examples of projects you have completed.</p>

  <?php if ($items->num_rows === 0): ?>
    <p class="empty-note">You haven't added any previous work yet.</p>
  <?php endif; ?>
  <div class="entry-list">
    <?php while ($w = $items->fetch_assoc()): ?>
      <div class="entry-card">
        <div>
          <strong><?= h($w['title']) ?></strong>
          <span class="entry-meta"><?= (int)$w['completed_year'] ?></span>
          <?php if ($w['description']): ?><p><?= nl2br(h($w['description'])) ?></p><?php endif; ?>
          <?php if ($w['project_url']): ?><p><a class="text-link" href="<?= h($w['project_url']) ?>" target="_blank" rel="noopener noreferrer">View project &rarr;</a></p><?php endif; ?>
        </div>
        <form method="post" action="provider_portfolio.php" onsubmit="return confirm('Remove this project?');">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
          <button class="btn-danger btn-small" type="submit">Remove</button>
        </form>
      </div>
    <?php endwhile; ?>
  </div>

  <h2 class="section-title">Add previous work</h2>
  <?php if ($errors): ?>
    <div class="flash flash-error form-errors"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <form class="form-grid card-form" method="post" action="provider_portfolio.php" novalidate>
    <input type="hidden" name="action" value="add">
    <div class="form-row">
      <label>Project title <input type="text" name="title" value="<?= h($old['title']) ?>" required></label>
      <label>Year completed <input type="number" name="completed_year" min="1990" max="<?= $this_year ?>" value="<?= h($old['completed_year']) ?>" required></label>
    </div>
    <label>Description <textarea name="description" rows="3"><?= h($old['description']) ?></textarea></label>
    <label>Link to the project (optional) <input type="url" name="project_url" value="<?= h($old['project_url']) ?>" placeholder="https://..."></label>
    <button class="btn-primary btn-local" type="submit">Add project</button>
  </form>
</section>

<?php require "includes/footer.php"; ?>
