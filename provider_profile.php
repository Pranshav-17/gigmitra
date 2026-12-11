<?php
require_once "config.php";
require_once "includes/functions.php";

$user = current_user($conn);
require_role($user, ['provider']);

// Load the existing profile (a brand-new provider may not have one yet).
$stmt = $conn->prepare("SELECT * FROM provider_profiles WHERE user_id = ?");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();

$form = [
    'name' => $user['name'], 'city' => $user['city'], 'phone' => $user['phone'],
    'headline' => $profile['headline'] ?? '', 'bio' => $profile['bio'] ?? '',
    'skills' => $profile['skills'] ?? '', 'years_experience' => $profile['years_experience'] ?? 0,
    'languages' => $profile['languages'] ?? '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['name', 'city', 'phone', 'headline', 'bio', 'skills', 'languages'] as $f) {
        $form[$f] = trim($_POST[$f] ?? '');
    }
    $form['years_experience'] = (int) ($_POST['years_experience'] ?? 0);

    if ($msg = validate_name($form['name'])) $errors[] = $msg;
    if ($msg = validate_phone($form['phone'])) $errors[] = $msg;
    if ($form['city'] === '') $errors[] = "Please enter your city.";
    if (strlen($form['headline']) > 140) $errors[] = "Headline must be 140 characters or fewer.";
    if ($form['years_experience'] < 0 || $form['years_experience'] > 60) $errors[] = "Years of experience must be between 0 and 60.";

    if (empty($errors)) {
        // 1) basic account details live in the users table
        $stmt = $conn->prepare("UPDATE users SET name = ?, city = ?, phone = ? WHERE id = ?");
        $stmt->bind_param("sssi", $form['name'], $form['city'], $form['phone'], $user['id']);
        $stmt->execute();
        $stmt->close();

        // 2) profile details live in provider_profiles. "ON DUPLICATE KEY UPDATE"
        //    means: insert a new row, or if this provider already has one, update it.
        $stmt = $conn->prepare("INSERT INTO provider_profiles (user_id, headline, bio, skills, years_experience, languages)
                                 VALUES (?, ?, ?, ?, ?, ?)
                                 ON DUPLICATE KEY UPDATE headline = VALUES(headline), bio = VALUES(bio),
                                   skills = VALUES(skills), years_experience = VALUES(years_experience),
                                   languages = VALUES(languages)");
        $stmt->bind_param("isssis", $user['id'], $form['headline'], $form['bio'], $form['skills'],
                          $form['years_experience'], $form['languages']);
        $stmt->execute();
        $stmt->close();

        set_flash("Profile saved.", "success");
        redirect("provider_profile.php");
    }
}

$page_title = "Edit profile — GigMitra";
require "includes/header.php";
?>

<section class="wrap page-narrow">
  <?php $active_tab = 'profile'; require "includes/provider_nav.php"; ?>
  <h1>Edit your profile</h1>
  <p class="auth-sub">This is what customers see on your public page.</p>

  <?php if ($errors): ?>
    <div class="flash flash-error form-errors"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <form class="form-grid card-form" method="post" action="provider_profile.php" novalidate>
    <div class="form-row">
      <label>Full name <input type="text" name="name" value="<?= h($form['name']) ?>" required></label>
      <label>Phone <input type="tel" name="phone" value="<?= h($form['phone']) ?>" maxlength="10" pattern="[0-9]{10}" title="Exactly 10 digits" required></label>
    </div>
    <div class="form-row">
      <label>City <input type="text" name="city" value="<?= h($form['city']) ?>" required></label>
      <label>Years of experience <input type="number" name="years_experience" min="0" max="60" value="<?= (int)$form['years_experience'] ?>"></label>
    </div>
    <label>Headline
      <input type="text" name="headline" maxlength="140" value="<?= h($form['headline']) ?>" placeholder="e.g. Brand & graphic designer">
      <span class="field-hint">One line that describes what you do.</span>
    </label>
    <label>About you
      <textarea name="bio" rows="5" placeholder="Tell customers about yourself and how you work."><?= h($form['bio']) ?></textarea>
    </label>
    <label>Skills
      <input type="text" name="skills" maxlength="255" value="<?= h($form['skills']) ?>" placeholder="Logo design, Branding, Canva">
      <span class="field-hint">Separate skills with commas.</span>
    </label>
    <label>Languages
      <input type="text" name="languages" maxlength="120" value="<?= h($form['languages']) ?>" placeholder="English, Hindi, Gujarati">
    </label>
    <button class="btn-primary btn-local" type="submit">Save profile</button>
  </form>
</section>

<?php require "includes/footer.php"; ?>
