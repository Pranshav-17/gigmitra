<?php
require_once "config.php";
require_once "includes/functions.php";

// Home page: a short hero with search, then the two skill groups (Technical / Non-technical).
$groups = skill_groups();
$cats = ['technical' => [], 'non_technical' => []];
$res = $conn->query("SELECT c.*, (SELECT COUNT(*) FROM gigs g WHERE g.category_id = c.id AND g.status = 'active')
                           + (SELECT COUNT(*) FROM local_services l WHERE l.category_id = c.id AND l.status = 'active') AS n
                     FROM categories c ORDER BY n DESC, c.name");
while ($c = $res->fetch_assoc()) $cats[$c['skill_group']][] = $c;

$stats = $conn->query("SELECT (SELECT COUNT(*) FROM users WHERE role = 'provider' AND is_approved = 1) AS providers,
                              (SELECT COUNT(*) FROM orders WHERE status = 'completed') AS jobs,
                              (SELECT ROUND(AVG(rating), 1) FROM reviews WHERE is_hidden = 0) AS avg_rating,
                              (SELECT COUNT(DISTINCT city) FROM local_services) AS cities")->fetch_assoc();

// One real, well-reviewed listing per group for the floating cards in the hero.
$spot = [];
foreach (['technical' => "SELECT g.title, g.base_price, CONCAT(g.delivery_time_days, ' day delivery') AS extra, c.name AS cat FROM gigs g JOIN categories c ON c.id = g.category_id
                           WHERE g.status = 'active' AND c.skill_group = 'technical' ORDER BY (SELECT COUNT(*) FROM orders o WHERE o.item_type = 'gig' AND o.item_id = g.id) DESC LIMIT 1",
          'non_technical' => "SELECT s.title, s.base_price, CONCAT(s.duration_minutes, ' min at home') AS extra, c.name AS cat FROM local_services s JOIN categories c ON c.id = s.category_id
                           WHERE s.status = 'active' AND c.skill_group = 'non_technical' ORDER BY (SELECT COUNT(*) FROM orders o WHERE o.item_type = 'service' AND o.item_id = s.id) DESC LIMIT 1"] as $g => $sql) {
    $r = $conn->query($sql);
    $spot[$g] = $r ? $r->fetch_assoc() : null;
}

// Slideshow in the hero: full illustrated job pictures, each with its group and category.
$slides = [
    ['job-i-will-build-a-responsive-business-website', 'technical', 'Web Development'],
    ['job-deep-home-cleaning-2bhk', 'non_technical', 'Home Cleaning'],
    ['job-split-ac-service-foam-jet-wash', 'technical', 'AC & Appliance Repair'],
    ['job-maths-tuition-for-class-9-to-10-per-hour', 'non_technical', 'Tutoring'],
    ['job-i-will-design-a-modern-minimal-logo', 'technical', 'Design'],
    ['job-haircut-for-men-at-home', 'non_technical', 'Salon at Home'],
    ['job-youtube-video-editing-up-to-10-minutes', 'technical', 'Video Editing'],
    ['job-birthday-party-decoration', 'non_technical', 'Event Help'],
];
$slides = array_values(array_filter($slides, function ($x) { return is_file("static/img/covers/{$x[0]}.svg"); }));

$floats = ['&#128187;', '&#127912;', '&#128295;', '&#127891;', '&#129529;', '&#127916;', '&#10052;&#65039;', '&#128135;', '&#127880;', '&#9997;&#65039;', '&#9889;', '&#11088;'];

$page_title = "GigMitra — Technical & Non-technical work, one trusted platform";
require "includes/header.php";
?>

<section class="hero hero-v6" data-mode="technical" data-hero>
  <div class="hero-floats" aria-hidden="true">
    <?php foreach ($floats as $i => $ico): ?><span class="float-ico fi-<?= $i ?>" data-depth="<?= 0.2 + ($i % 4) * 0.25 ?>"><?= $ico ?></span><?php endforeach; ?>
  </div>
  <div class="wrap hero-inner">
    <div class="hero-copy">
      <span class="eyebrow">Technical &middot; Non-technical &middot; One trusted platform</span>
      <h1>Get skilled work done, <span class="hero-highlight">technical</span> or <span class="hero-highlight hl-2">not</span>.</h1>
      <p class="hero-sub">From a new website or an AC repair to tutoring or a deep home clean: verified people, fixed prices and secure payment.</p>

      <div class="mode-toggle" role="tablist">
        <button class="mode-btn is-active" type="button" data-mode-btn="technical" role="tab" aria-selected="true">&#9881;&#65039; Technical</button>
        <button class="mode-btn" type="button" data-mode-btn="non_technical" role="tab" aria-selected="false">&#129309; Non-technical</button>
      </div>

      <form class="hero-search" action="browse.php" method="get" data-hero-form>
        <input type="hidden" name="group" value="technical" data-hero-group>
        <input type="text" name="q" placeholder="What do you need done?" aria-label="Search">
        <button type="submit">Search</button>
      </form>

      <div class="hero-cats">
        <?php foreach ($cats as $g => $list): ?>
          <div class="hero-cats-group" data-cats="<?= $g ?>" <?= $g === 'technical' ? '' : 'hidden' ?>>
            <?php foreach ($list as $c): ?><a class="cat-chip" href="<?= h(category_link($c)) ?>"><?= category_icon($c['name']) ?> <?= h($c['name']) ?></a><?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="hero-stats">
        <div><strong data-count="<?= (int) $stats['providers'] ?>"><?= (int) $stats['providers'] ?></strong><span>verified providers</span></div>
        <div><strong data-count="<?= (int) $stats['jobs'] ?>"><?= (int) $stats['jobs'] ?></strong><span>jobs completed</span></div>
        <div><strong><?= h($stats['avg_rating']) ?>&#9733;</strong><span>average rating</span></div>
        <div><strong data-count="<?= (int) $stats['cities'] ?>"><?= (int) $stats['cities'] ?></strong><span>cities</span></div>
      </div>
    </div>

    <div class="hero-stage" aria-hidden="true">
      <div class="showcase" data-showcase>
        <?php foreach ($slides as $i => $sl): ?>
          <figure class="slide <?= $i === 0 ? 'is-active' : '' ?>">
            <img src="static/img/covers/<?= h($sl[0]) ?>.svg" alt="" <?= $i > 1 ? 'loading="lazy"' : '' ?>>
            <figcaption><span class="slide-tag slide-<?= $sl[1] ?>"><?= $sl[1] === 'technical' ? 'Technical' : 'Non-technical' ?></span> <?= h($sl[2]) ?></figcaption>
          </figure>
        <?php endforeach; ?>
        <div class="slide-dots"><?php foreach ($slides as $i => $sl): ?><span class="<?= $i === 0 ? 'is-active' : '' ?>"></span><?php endforeach; ?></div>
      </div>
      <div class="hero-cards-row">
      <?php if ($spot['technical']): ?>
      <div class="hero-card hero-card-1" ><span class="hero-card-tag">&#9881;&#65039; Technical &middot; <?= h($spot['technical']['cat']) ?></span><strong><?= h($spot['technical']['title']) ?></strong><span class="hero-card-sub">From &#8377;<?= (int) $spot['technical']['base_price'] ?> &middot; <?= h($spot['technical']['extra']) ?></span></div>
      <?php endif; if ($spot['non_technical']): ?>
      <div class="hero-card hero-card-2" ><span class="hero-card-tag tag-amber">&#129309; Non-technical &middot; <?= h($spot['non_technical']['cat']) ?></span><strong><?= h($spot['non_technical']['title']) ?></strong><span class="hero-card-sub">&#8377;<?= (int) $spot['non_technical']['base_price'] ?> &middot; <?= h($spot['non_technical']['extra']) ?></span></div>
      <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="section groups-section">
  <div class="wrap">
    <div class="section-head" data-reveal><h2>What do you need help with?</h2><a class="see-all" href="how_it_works.php">New here? See how it works &rarr;</a></div>
    <div class="group-grid">
      <?php foreach ($groups as $g => $G): $n = array_sum(array_column($cats[$g], 'n')); ?>
        <article class="group-tile group-tile-<?= $g ?>" data-reveal data-tilt>
          <div class="group-tile-art" aria-hidden="true">
            <?php foreach (array_slice($G['art'], 0, 3) as $i => $a): ?><img src="static/img/covers/<?= h($a) ?>.svg" alt="" class="gta-<?= $i ?>" loading="lazy"><?php endforeach; ?>
          </div>
          <div class="group-tile-body">
            <span class="group-pill"><?= $G['icon'] ?> <?= (int) $n ?> listings</span>
            <h3><?= h($G['label']) ?></h3>
            <p><?= h($G['tagline']) ?></p>
            <div class="group-tile-cats">
              <?php foreach ($cats[$g] as $c): ?><a href="<?= h(category_link($c)) ?>"><?= category_icon($c['name']) ?> <?= h($c['name']) ?></a><?php endforeach; ?>
            </div>
            <a class="btn-primary group-cta" href="browse.php?group=<?= $g ?>">Explore <?= h(strtolower($G['label'])) ?> work &rarr;</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require "includes/footer.php"; ?>
