<?php
require_once "config.php";
require_once "includes/functions.php";

// Steps for each audience: icon, title, short text, and two detail points shown in the moving panel.
$flows = [
    'customers' => ['label' => 'For customers', 'steps' => [
        ['&#128269;', 'Find the right pro', 'Pick Technical or Non-technical, then filter by category, price, rating and city.', ['Compare packages side by side', 'Read reviews from real, completed orders']],
        ['&#128179;', 'Book and pay securely', 'Choose a package or a time slot, add a coupon and pay through Razorpay.', ['UPI, cards and netbanking', 'Every payment is signature-checked on our server']],
        ['&#128666;', 'Track and receive', 'Chat with your provider and follow the order from pending to completed.', ['Accept the delivery or ask for a revision', 'Download an invoice any time']],
        ['&#11088;', 'Review or get help', 'Rate the work so the next customer can choose with confidence.', ['Something wrong? Open a dispute', 'An admin can refund the order']],
    ]],
    'providers' => ['label' => 'For providers', 'steps' => [
        ['&#128221;', 'Create your account', 'Sign up as a provider with a valid email and a 10-digit phone number.', ['An admin approves new providers', 'No fee to join']],
        ['&#129706;', 'Build your profile', 'Add skills, experience and previous work, then upload an ID document.', ['Earn the ID-verified badge', 'Set your weekly working hours']],
        ['&#128640;', 'Post gigs and services', 'Create packages and paid add-ons, or a time-slot service with a price.', ['Pause or edit a listing any time', 'Listings appear in Technical or Non-technical']],
        ['&#128176;', 'Deliver and get paid', 'Finish the work, collect a review and request a payout to your UPI id.', ['Climb seller levels as you grow', 'Reply to reviews publicly']],
    ]],
];

$page_title = "How GigMitra works — GigMitra";
require "includes/header.php";
?>
<section class="info-hero how-hero"><div class="wrap">
  <span class="eyebrow">Simple by design</span>
  <h1>How GigMitra works</h1>
  <p>Whether you are buying or selling, it takes four steps. Watch them play, or tap any step.</p>
</div></section>

<section class="section"><div class="wrap">
  <div class="how-tabs" role="tablist" data-how-tabs>
    <?php $first = true; foreach ($flows as $key => $flow): ?>
      <button type="button" role="tab" class="how-tab <?= $first ? 'is-active' : '' ?>" data-how-tab="<?= $key ?>" aria-selected="<?= $first ? 'true' : 'false' ?>"><?= h($flow['label']) ?></button>
    <?php $first = false; endforeach; ?>
  </div>

  <?php $first = true; foreach ($flows as $key => $flow): $n = count($flow['steps']); ?>
  <div class="how-flow" data-how-flow="<?= $key ?>" <?= $first ? '' : 'hidden' ?> style="--n:<?= $n ?>">
    <div class="how-track" aria-hidden="true"><span class="how-track-fill"></span><span class="how-runner">&#10148;</span></div>
    <ol class="how-steps">
      <?php foreach ($flow['steps'] as $i => $s): ?>
        <li class="how-card <?= $i === 0 ? 'is-active' : '' ?>" data-step="<?= $i ?>" data-reveal style="--d:<?= $i ?>">
          <div class="how-card-btn" role="button" tabindex="0" aria-label="Step <?= $i + 1 ?>: <?= h($s[1]) ?>">
            <span class="how-dot"><span class="how-ico"><?= $s[0] ?></span><span class="how-n"><?= $i + 1 ?></span></span>
            <h3><?= h($s[1]) ?></h3>
            <p><?= h($s[2]) ?></p>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
    <div class="how-stage" aria-live="polite">
      <?php foreach ($flow['steps'] as $i => $s): ?>
        <div class="how-panel <?= $i === 0 ? 'is-active' : '' ?>" data-panel="<?= $i ?>">
          <span class="how-panel-ico"><?= $s[0] ?></span>
          <div><span class="how-panel-step">Step <?= $i + 1 ?> of <?= $n ?></span><h3><?= h($s[1]) ?></h3>
            <ul class="tick-list"><?php foreach ($s[3] as $pt): ?><li><?= h($pt) ?></li><?php endforeach; ?></ul></div>
          <span class="how-timer"><span></span></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php $first = false; endforeach; ?>
</div></section>

<section class="section"><div class="wrap info-body" data-reveal>
<h2>Seller levels</h2>
<p>As providers complete orders and earn good ratings they move up automatically. Levels appear on every listing so customers can choose with confidence.</p>
<table class="info-table"><tr><th>Level</th><th>How to reach it</th></tr><tr><td><span class="level-badge level-new">New seller</span></td><td>Just joined</td></tr><tr><td><span class="level-badge level-1">Level 1</span></td><td>3 completed orders</td></tr><tr><td><span class="level-badge level-2">Level 2</span></td><td>6 completed orders and a 4.3+ average rating</td></tr><tr><td><span class="level-badge level-top">&#9733; Top Rated</span></td><td>10 completed orders and a 4.7+ average rating</td></tr></table>
<div class="cta-band"><div><h2>Ready to start?</h2><p>Browse verified providers, or list your own skills and start earning.</p></div>
  <div class="cta-actions"><a class="btn-saffron" href="browse.php?group=technical">Find a provider</a> <a class="btn-ghost-light" href="register_provider.php">Become a provider</a></div></div>
</div></section>
<?php require "includes/footer.php"; ?>
