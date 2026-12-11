<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'toggle') {
        $id = (int) $_POST['id'];
        $stmt = $conn->prepare("UPDATE coupons SET is_active = 1 - is_active WHERE id = ?");
        $stmt->bind_param("i", $id); $stmt->execute();
        audit($conn, $user['id'], 'coupon_toggle', 'coupon', $id, "Toggled coupon #$id");
        set_flash("Coupon updated.", "success"); redirect("admin_coupons.php");
    }
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $kind = $_POST['kind'] ?? ''; $value = (int) ($_POST['value'] ?? 0);
    $min = (int) ($_POST['min_order'] ?? 0);
    $maxd = ($_POST['max_discount'] ?? '') === '' ? null : (int) $_POST['max_discount'];
    $from = $_POST['valid_from'] ?? ''; $until = $_POST['valid_until'] ?? '';
    $limit = ($_POST['usage_limit'] ?? '') === '' ? null : (int) $_POST['usage_limit'];
    if (!preg_match('/^[A-Z0-9]{3,20}$/', $code)) $errors[] = "Code must be 3 to 20 letters or digits.";
    if (!in_array($kind, ['percent', 'flat'])) $errors[] = "Choose percent or flat.";
    if ($value < 1 || ($kind === 'percent' && $value > 90)) $errors[] = "Value must be 1+ (and at most 90 for percent).";
    if (!strtotime($from) || !strtotime($until) || $until < $from) $errors[] = "Enter valid dates (end on or after start).";
    if ($limit !== null && $limit < 1) $errors[] = "Usage limit must be 1 or more, or empty for unlimited.";
    if (!$errors) {
        $stmt = $conn->prepare("SELECT id FROM coupons WHERE code = ?");
        $stmt->bind_param("s", $code); $stmt->execute();
        if ($stmt->get_result()->num_rows) $errors[] = "That code already exists.";
        $stmt->close();
    }
    if (!$errors) {
        $stmt = $conn->prepare("INSERT INTO coupons (code, kind, value, min_order, max_discount, valid_from, valid_until, usage_limit) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssiiissi", $code, $kind, $value, $min, $maxd, $from, $until, $limit);
        $stmt->execute();
        audit($conn, $user['id'], 'coupon_created', 'coupon', $stmt->insert_id, "Created $code");
        set_flash("Coupon $code created.", "success"); redirect("admin_coupons.php");
    }
}
$rows = $conn->query("SELECT * FROM coupons ORDER BY is_active DESC, valid_until DESC");
$page_title = "Coupons — GigMitra";
require "includes/header.php";
?>
<section class="wrap">
  <?php $active_tab = 'coupons'; require "includes/admin_nav.php"; ?>
  <h1>Coupons</h1>
  <?php if ($errors): ?><div class="flash flash-error form-errors"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form class="card-form coupon-form" method="post" action="admin_coupons.php">
    <div class="form-row"><label>Code <input type="text" name="code" maxlength="20" placeholder="DIWALI25" value="<?= h($_POST['code'] ?? '') ?>" required></label>
      <label>Type <select name="kind"><option value="percent">Percent off</option><option value="flat" <?= ($_POST['kind'] ?? '') === 'flat' ? 'selected' : '' ?>>Flat amount off</option></select></label></div>
    <div class="form-row"><label>Value (% or &#8377;) <input type="number" name="value" min="1" required value="<?= h($_POST['value'] ?? '') ?>"></label>
      <label>Minimum order (&#8377;) <input type="number" name="min_order" min="0" value="<?= h($_POST['min_order'] ?? '0') ?>"></label>
      <label>Max discount (&#8377;, optional) <input type="number" name="max_discount" min="1" value="<?= h($_POST['max_discount'] ?? '') ?>"></label></div>
    <div class="form-row"><label>Valid from <input type="date" name="valid_from" required value="<?= h($_POST['valid_from'] ?? date('Y-m-d')) ?>"></label>
      <label>Valid until <input type="date" name="valid_until" required value="<?= h($_POST['valid_until'] ?? '') ?>"></label>
      <label>Usage limit (optional) <input type="number" name="usage_limit" min="1" value="<?= h($_POST['usage_limit'] ?? '') ?>"></label></div>
    <div class="form-actions"><button class="btn-primary" type="submit">Create coupon</button></div>
  </form>
  <div class="table-responsive"><table class="order-table"><thead><tr><th>Code</th><th>Discount</th><th>Min order</th><th>Valid</th><th>Used</th><th>Status</th><th></th></tr></thead><tbody>
  <?php while ($c = $rows->fetch_assoc()): $expired = date('Y-m-d') > $c['valid_until']; ?>
    <tr><td><strong><?= h($c['code']) ?></strong></td>
      <td><?= $c['kind'] === 'percent' ? (int)$c['value'] . '%' . ($c['max_discount'] ? ' (max ' . money($c['max_discount']) . ')' : '') : money($c['value']) ?></td>
      <td><?= money($c['min_order']) ?></td><td><?= h(date('d M Y', strtotime($c['valid_from']))) ?> &ndash; <?= h(date('d M Y', strtotime($c['valid_until']))) ?></td>
      <td><?= (int)$c['used_count'] ?><?= $c['usage_limit'] ? ' / ' . (int)$c['usage_limit'] : '' ?></td>
      <td><span class="status-pill status-<?= $c['is_active'] && !$expired ? 'completed' : 'cancelled' ?>"><?= $expired ? 'expired' : ($c['is_active'] ? 'active' : 'off') ?></span></td>
      <td><form method="post" action="admin_coupons.php"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn-secondary btn-small" type="submit"><?= $c['is_active'] ? 'Turn off' : 'Turn on' ?></button></form></td></tr>
  <?php endwhile; ?></tbody></table></div>
</section>
<?php require "includes/footer.php"; ?>
