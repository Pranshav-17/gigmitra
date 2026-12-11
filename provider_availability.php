<?php
require_once "config.php";
require_once "includes/functions.php";
$user = current_user($conn);
require_role($user, ['provider']);

$days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rows = [];
    foreach ($days as $n => $label) {
        if (!empty($_POST["off_$n"])) { $rows[$n] = [null, null]; continue; }
        $s = $_POST["start_$n"] ?? ''; $e = $_POST["end_$n"] ?? '';
        if (!preg_match('/^\d{2}:\d{2}$/', $s) || !preg_match('/^\d{2}:\d{2}$/', $e)) { $errors[] = "$label: please enter valid times."; continue; }
        if ($e <= $s) { $errors[] = "$label: closing time must be after opening time."; continue; }
        $rows[$n] = [$s . ':00', $e . ':00'];
    }
    if (!$errors) {
        $stmt = $conn->prepare("INSERT INTO provider_availability (provider_id, weekday, start_time, end_time) VALUES (?, ?, ?, ?)
                                 ON DUPLICATE KEY UPDATE start_time = VALUES(start_time), end_time = VALUES(end_time)");
        foreach ($rows as $n => $r) { $stmt->bind_param("iiss", $user['id'], $n, $r[0], $r[1]); $stmt->execute(); }
        set_flash("Working hours saved.", "success");
        redirect("provider_availability.php");
    }
}
$cur = [];
$stmt = $conn->prepare("SELECT * FROM provider_availability WHERE provider_id = ?");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) $cur[$r['weekday']] = $r;

$page_title = "Working hours — GigMitra";
require "includes/header.php";
?>
<section class="wrap page-narrow">
  <?php $active_tab = 'availability'; require "includes/provider_nav.php"; ?>
  <h1>Working hours</h1>
  <p class="note">Customers can only book home services inside these hours. Each booking blocks the time it takes.</p>
  <?php if ($errors): ?><div class="flash flash-error form-errors"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form class="card-form" method="post" action="provider_availability.php">
    <?php foreach ($days as $n => $label):
        $off = isset($cur[$n]) ? $cur[$n]['start_time'] === null : ($n == 7);
        $st = isset($cur[$n]) && $cur[$n]['start_time'] ? substr($cur[$n]['start_time'], 0, 5) : '09:00';
        $en = isset($cur[$n]) && $cur[$n]['end_time'] ? substr($cur[$n]['end_time'], 0, 5) : '19:00'; ?>
      <div class="hours-row">
        <strong><?= $label ?></strong>
        <input type="time" name="start_<?= $n ?>" value="<?= h($_POST["start_$n"] ?? $st) ?>"> <span>to</span> <input type="time" name="end_<?= $n ?>" value="<?= h($_POST["end_$n"] ?? $en) ?>">
        <label class="check-row"><input type="checkbox" name="off_<?= $n ?>" value="1" <?= (isset($_POST['start_1']) ? !empty($_POST["off_$n"]) : $off) ? 'checked' : '' ?>> Day off</label>
      </div>
    <?php endforeach; ?>
    <div class="form-actions"><button class="btn-primary btn-local" type="submit">Save working hours</button></div>
  </form>
</section>
<?php require "includes/footer.php"; ?>
