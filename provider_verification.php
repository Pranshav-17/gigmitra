<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['provider']);

$docs = ['aadhaar' => 'Aadhaar card', 'pan' => 'PAN card', 'driving_license' => 'Driving licence', 'voter_id' => 'Voter ID'];
$errors = [];
$stmt = $conn->prepare("SELECT * FROM provider_verifications WHERE provider_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $user['id']); $stmt->execute();
$history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
$has_pending = false; foreach ($history as $hrow) if ($hrow['status'] === 'pending') $has_pending = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['doc_type'] ?? '';
    if ($has_pending) $errors[] = "Your earlier document is still being reviewed.";
    if ($user['is_verified']) $errors[] = "You are already verified.";
    if (!isset($docs[$type])) $errors[] = "Please choose a document type.";
    if (!$errors) {
        list($path, $err) = save_image_upload($_FILES['document'] ?? null, 'verification', 'v' . $user['id']);
        if ($err) $errors[] = $err;
        elseif (!$path) $errors[] = "Please attach a photo or scan of the document.";
        else {
            $stmt = $conn->prepare("INSERT INTO provider_verifications (provider_id, doc_type, file_path) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $user['id'], $type, $path); $stmt->execute(); $stmt->close();
            $admins = $conn->query("SELECT id FROM users WHERE role = 'admin'");
            while ($a = $admins->fetch_assoc()) notify($conn, $a['id'], $user['name'] . " submitted an ID document for verification.", "admin_verifications.php");
            set_flash("Document submitted. The admin will review it soon.", "success");
            redirect("provider_verification.php");
        }
    }
}
$page_title = "ID verification — GigMitra";
require "includes/header.php";
?>
<section class="wrap page-narrow">
  <?php $active_tab = 'verify'; require "includes/provider_nav.php"; ?>
  <h1>ID verification</h1>
  <p class="note">Verified providers get a &#10003; badge on their profile, which builds customer trust. Your document is visible only to the admin.</p>
  <?php if ($user['is_verified']): ?><p class="flash flash-success">You are a verified provider.</p><?php endif; ?>
  <?php if ($errors): ?><div class="flash flash-error form-errors"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <?php if (!$user['is_verified'] && !$has_pending): ?>
  <form class="form-grid card-form" method="post" enctype="multipart/form-data" action="provider_verification.php">
    <label>Document type
      <select name="doc_type" required><option value="">Choose...</option><?php foreach ($docs as $k => $v): ?><option value="<?= $k ?>"><?= h($v) ?></option><?php endforeach; ?></select></label>
    <label>Photo or scan (JPG, PNG or WEBP, max 1 MB) <input type="file" name="document" accept="image/jpeg,image/png,image/webp" required></label>
    <div class="form-actions"><button class="btn-primary" type="submit">Submit for review</button></div>
  </form>
  <?php elseif ($has_pending): ?><p class="flash flash-info">Your document is waiting for review.</p><?php endif; ?>
  <?php if ($history): ?>
    <h2 class="section-title">Your submissions</h2>
    <div class="table-responsive"><table class="order-table"><thead><tr><th>Date</th><th>Document</th><th>Status</th><th>Admin note</th></tr></thead><tbody>
    <?php foreach ($history as $hr): ?>
      <tr><td><?= h(date('d M Y', strtotime($hr['submitted_at']))) ?></td><td><?= h($docs[$hr['doc_type']] ?? $hr['doc_type']) ?></td>
          <td><span class="status-pill status-<?= $hr['status'] === 'approved' ? 'completed' : ($hr['status'] === 'rejected' ? 'cancelled' : 'pending') ?>"><?= h($hr['status']) ?></span></td><td><?= h($hr['admin_note'] ?: '—') ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</section>
<?php require "includes/footer.php"; ?>
