<?php
// Small tab bar shown at the top of every provider-only page.
// The page sets $active_tab before including this file.
$tabs = [
    'dashboard'  => ['dashboard.php', 'Dashboard'],
    'listings'   => ['provider_listings.php', 'My listings'],
    'availability' => ['provider_availability.php', 'Working hours'],
    'payouts'    => ['provider_payouts.php', 'Earnings'],
    'verify'     => ['provider_verification.php', 'ID verification'],
    'reviews'    => ['provider_reviews.php', 'Reviews'],
    'profile'    => ['provider_profile.php', 'Profile'],
    'experience' => ['provider_experience.php', 'Experience'],
    'portfolio'  => ['provider_portfolio.php', 'Previous work'],
];
?>
<nav class="sub-nav" aria-label="Provider sections">
  <?php foreach ($tabs as $key => $tab): ?>
    <a href="<?= $tab[0] ?>" class="<?= ($active_tab ?? '') === $key ? 'is-active' : '' ?>"><?= h($tab[1]) ?></a>
  <?php endforeach; ?>
  <a href="provider.php?id=<?= (int)$user['id'] ?>">View public page &rarr;</a>
</nav>
