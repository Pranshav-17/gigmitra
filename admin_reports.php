<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['admin']);

$filter = $_GET['status'] ?? 'open';
if (!in_array($filter, ['open', 'resolved', 'dismissed', 'all'])) $filter = 'open';

$sql = "SELECT r.*, a.name AS reporter_name, a.role AS reporter_role, b.name AS reported_name, b.role AS reported_role,
               b.is_active AS reported_active, o.item_title
        FROM reports r
        JOIN users a ON r.reporter_id = a.id
        JOIN users b ON r.reported_user_id = b.id
        LEFT JOIN orders o ON r.order_id = o.id";
if ($filter !== 'all') $sql .= " WHERE r.status = ?";
$sql .= " ORDER BY r.created_at DESC";
$stmt = $conn->prepare($sql);
if ($filter !== 'all') $stmt->bind_param("s", $filter);
$stmt->execute();
$reports = $stmt->get_result();

$page_title = "Handle reports — GigMitra";
require "includes/header.php";
?>
<section class="wrap">
  <?php $active_tab = 'reports'; require "includes/admin_nav.php"; ?>
  <h1>Reports</h1>
  <div class="chip-row">
    <?php foreach (['open', 'resolved', 'dismissed', 'all'] as $f): ?>
      <a class="chip <?= $filter === $f ? 'chip-active' : '' ?>" href="admin_reports.php?status=<?= $f ?>"><?= ucfirst($f) ?></a>
    <?php endforeach; ?>
  </div>

  <?php if ($reports->num_rows === 0): ?><p class="empty-note">No <?= h($filter) ?> reports.</p><?php endif; ?>
  <?php while ($r = $reports->fetch_assoc()): ?>
    <div class="report-card">
      <div class="report-head">
        <strong><?= h(report_reason_label($r['reason'])) ?></strong>
        <span class="status-pill status-<?= $r['status'] === 'open' ? 'pending' : ($r['status'] === 'resolved' ? 'completed' : 'cancelled') ?>"><?= h($r['status']) ?></span>
        <span class="entry-meta"><?= h(date('d M Y, H:i', strtotime($r['created_at']))) ?></span>
      </div>
      <p><span class="label">Reported by</span> <?= h($r['reporter_name']) ?> (<?= h($r['reporter_role']) ?>)
         &rarr; <span class="label">Against</span> <strong><?= h($r['reported_name']) ?></strong> (<?= h($r['reported_role']) ?>)<?= $r['reported_active'] ? '' : ' <em>— disabled</em>' ?></p>
      <?php if ($r['order_id']): ?><p><span class="label">Order</span> <a class="text-link" href="order_detail.php?id=<?= (int)$r['order_id'] ?>">#<?= (int)$r['order_id'] ?> <?= h($r['item_title']) ?></a></p><?php endif; ?>
      <p class="report-details"><?= nl2br(h($r['details'])) ?></p>
      <?php if ($r['status'] !== 'open'): ?>
        <p class="note">Admin note: <?= h($r['admin_note'] ?: '—') ?></p>
      <?php else: ?>
        <form class="report-form" method="post" action="admin_report_action.php">
          <input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
          <textarea name="admin_note" rows="2" placeholder="Admin note (optional)"></textarea>
          <div class="form-actions">
            <button class="btn-primary btn-small" name="action" value="resolve" type="submit">Resolve</button>
            <button class="btn-danger btn-small" name="action" value="resolve_disable" type="submit" onclick="return confirm('Resolve and disable the reported account?');">Resolve &amp; disable user</button>
            <button class="btn-secondary btn-small" name="action" value="dismiss" type="submit">Dismiss</button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  <?php endwhile; ?>
</section>
<?php require "includes/footer.php"; ?>
