<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $site = trim($_POST['site_name'] ?? '');
    $com = $_POST['commission_percent'] ?? '';
    $minp = $_POST['min_payout'] ?? '';
    if ($site === '' || mb_strlen($site) > 40) $errors[] = "Site name must be 1 to 40 characters.";
    if (!is_numeric($com) || $com < 0 || $com > 50) $errors[] = "Commission must be between 0 and 50 percent.";
    if (!ctype_digit((string) $minp) || (int) $minp < 1) $errors[] = "Minimum payout must be a whole number of rupees (1 or more).";
    if (!$errors) {
        set_setting($conn, 'site_name', $site);
        set_setting($conn, 'commission_percent', (string) (float) $com);
        set_setting($conn, 'min_payout', (string) (int) $minp);
        set_setting($conn, 'email_notifications', empty($_POST['email_notifications']) ? '0' : '1');
        set_setting($conn, 'show_reset_link', empty($_POST['show_reset_link']) ? '0' : '1');
        audit($conn, $user['id'], 'settings_changed', 'settings', null, "Commission $com%, min payout $minp");
        set_flash("Settings saved.", "success");
        redirect("admin_settings.php");
    }
}
$v = function ($k, $d = '') use ($conn) { return $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST[$k]) ? $_POST[$k] : setting($conn, $k, $d); };
$page_title = "Settings — GigMitra";
require "includes/header.php";
?>
<section class="wrap page-narrow">
  <?php $active_tab = 'settings'; require "includes/admin_nav.php"; ?>
  <h1>Site settings</h1>
  <?php if ($errors): ?><div class="flash flash-error form-errors"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form class="form-grid card-form" method="post" action="admin_settings.php">
    <label>Site name <input type="text" name="site_name" maxlength="40" value="<?= h($v('site_name', 'GigMitra')) ?>" required></label>
    <div class="form-row">
      <label>Platform commission (%) <input type="number" name="commission_percent" min="0" max="50" step="0.5" value="<?= h($v('commission_percent', '18')) ?>" required></label>
      <label>Minimum payout (&#8377;) <input type="number" name="min_payout" min="1" value="<?= h($v('min_payout', '200')) ?>" required></label>
    </div>
    <p class="note">A new commission rate applies to orders placed after you save. Existing orders keep their old rate.</p>
    <label class="check-row"><input type="checkbox" name="email_notifications" value="1" <?= setting($conn, 'email_notifications', '1') === '1' && $_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($_POST['email_notifications']) ? 'checked' : '' ?>> Save an email copy of every notification (see the Emails tab)</label>
    <label class="check-row"><input type="checkbox" name="show_reset_link" value="1" <?= setting($conn, 'show_reset_link', '1') === '1' && $_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($_POST['show_reset_link']) ? 'checked' : '' ?>> Demo mode: show the password-reset link on screen (turn off when real emails are sent)</label>
    <div class="form-actions"><button class="btn-primary" type="submit">Save settings</button></div>
  </form>
</section>
<?php require "includes/footer.php"; ?>
