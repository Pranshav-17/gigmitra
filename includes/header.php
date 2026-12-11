<?php
// Every page starts by including config.php (database connection)
// and functions.php (helpers), then this header.
// $page_title can be set by the page BEFORE including this file.
if (!isset($page_title)) {
    $page_title = "GigMitra";
}
$user = current_user($conn); // available to every page as $user
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= h(csrf_token()) ?>">
<script>try{var t=localStorage.getItem("gm-theme");if(t)document.documentElement.setAttribute("data-theme",t);}catch(e){}</script>
<title><?= h($page_title) ?></title>
<meta name="description" content="<?= h($meta_description ?? 'GigMitra - book verified professionals for technical and non-technical work, from websites and AC repair to tutoring and home cleaning. Secure Razorpay payments, reviews and refund protection.') ?>">
<meta name="theme-color" content="#C2573A">
<meta property="og:site_name" content="GigMitra">
<meta property="og:title" content="<?= h($page_title) ?>">
<meta property="og:description" content="<?= h($meta_description ?? 'Technical and non-technical work on one trusted platform.') ?>">
<meta property="og:type" content="website">
<link rel="stylesheet" href="static/css/style.css?v=<?= @filemtime(__DIR__ . '/../static/css/style.css') ?>">
<?php $script = basename($_SERVER['SCRIPT_NAME']); if (strpos($script, 'admin_') === 0 || $script === 'login_admin.php'): ?><link rel="stylesheet" href="static/css/admin.css?v=<?= @filemtime(__DIR__ . '/../static/css/admin.css') ?>"><?php endif; ?>
</head>
<?php
$is_admin_page = $user && $user['role'] === 'admin' && strpos($script, 'admin_') === 0;
if ($is_admin_page) {
    define('ADMIN_SHELL', true);
    $active_tab = $active_tab ?? '';
    require_once __DIR__ . '/admin_nav.php';           // builds $tabs and $tab_icons
    if ($active_tab === '') foreach ($tabs as $k => $t) if ($t[0] === $script) $active_tab = $k;
?>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-side" data-admin-side>
    <a class="admin-brand" href="admin_panel.php"><span class="admin-logo">G</span><span>GigMitra <small>Admin Console</small></span></a>
    <nav>
      <?php foreach ($tabs as $key => $tab): ?>
        <a href="<?= $tab[0] ?>" class="<?= $active_tab === $key ? 'is-active' : '' ?>"><span class="ai"><?= $tab_icons[$key] ?></span><?= h($tab[1]) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="admin-side-foot"><a href="index.php" target="_blank">&#8599; View live site</a><a href="logout.php">&#10140; Log out</a></div>
  </aside>
  <div class="admin-content">
    <header class="admin-top">
      <button class="admin-burger" type="button" onclick="document.querySelector('[data-admin-side]').classList.toggle('is-open')" aria-label="Menu">&#9776;</button>
      <strong class="admin-title"><?= h($tabs[$active_tab][1] ?? 'Admin') ?></strong>
      <span class="admin-top-r"><button class="theme-toggle" type="button" data-theme-toggle aria-label="Theme">&#9789;</button><span class="admin-chip"><?= h($user['name']) ?> &middot; Administrator</span></span>
    </header>
    <main class="admin-main">
      <?php $flash = get_flash(); if ($flash): ?><div class="flash flash-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
<?php } else { ?>
<body class="<?= $script === 'login_admin.php' ? 'admin-login-body' : '' ?>">
<div class="announce">&#10024; Secure Razorpay payments &middot; ID-verified providers &middot; Refund protection on every order &nbsp;<a href="how_it_works.php">See how it works &rarr;</a></div>
<header class="site-header">
  <div class="wrap header-inner">
    <a class="brand" href="index.php">
      <span class="brand-mark">Gig<span class="brand-mark-accent">Mitra</span></span>
    </a>
    <button class="nav-toggle" type="button" aria-label="Toggle menu" aria-expanded="false" data-nav-toggle>
      <span></span><span></span><span></span>
    </button>
    <nav class="main-nav" data-nav>
      <?php $nav_group = ($script === 'browse.php') ? ($_GET['group'] ?? '') : ''; ?>
      <a href="browse.php?group=technical" class="<?= $nav_group === 'technical' ? 'is-current' : '' ?>">Technical</a>
      <a href="browse.php?group=non_technical" class="<?= $nav_group === 'non_technical' ? 'is-current' : '' ?>">Non-technical</a>
      <a href="how_it_works.php" class="<?= $script === 'how_it_works.php' ? 'is-current' : '' ?>">How it works</a>
      <?php if (!$user): ?><a href="register_provider.php">Become a seller</a><?php endif; ?>
      <?php if ($user): ?>
        <a href="dashboard.php">Dashboard</a>
        <?php if ($user['role'] === 'admin'): ?>
          <a href="admin_panel.php">Admin</a>
        <?php endif; ?>
        <?php if ($user['role'] === 'customer'): ?><a href="favourites.php">&#9825; Saved</a><?php endif; ?>
        <?php $unread = unread_notification_count($conn, $user['id']); ?>
        <a class="nav-bell" href="notifications.php" aria-label="Notifications">&#128276;<?php if ($unread): ?><span class="bell-count"><?= $unread > 99 ? '99+' : $unread ?></span><?php endif; ?></a>
        <a href="logout.php">Log out</a>
        <span class="nav-user"><?= h(explode(' ', $user['name'])[0]) ?> &middot; <?= h($user['role']) ?></span>
      <?php else: ?>
        <a href="login.php">Log in</a>
        <a class="nav-cta" href="register.php">Join free</a>
      <?php endif; ?>
      <button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch light/dark theme">&#9789;</button>
    </nav>
  </div>
</header>
<?php /* The second (category) bar was removed: categories now live on the Technical / Non-technical pages. */ ?>

<main>
  <?php $flash = get_flash(); ?>
  <?php if ($flash): ?>
    <div class="wrap flash-stack">
      <div class="flash flash-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
    </div>
  <?php endif; ?>
<?php } ?>
