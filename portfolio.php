<?php
$pageTitle = "Portfolio | GREY946 Digital Solutions";
$pageDescription = "Project concepts and demonstration builds by GREY946 Digital Solutions.";
require_once __DIR__ . "/includes/config.php";
require_once __DIR__ . "/includes/header.php";

$portfolio = [];
try {
    $portfolio = db()->query("SELECT * FROM portfolio_items ORDER BY sort_order ASC, created_at DESC")->fetchAll();
} catch (Throwable $ex) {
    error_log($ex->getMessage());
}
?>
<section class="page-hero"><div class="container"><span class="eyebrow">CONCEPTS &amp; SELECTED WORK</span><h1>Ideas become useful<br><span class="gradient-text">digital experiences.</span></h1><p>Explore sample directions for websites and systems. Concept pieces show our approach; published client work is identified when available.</p></div></section>
<section class="section-pad"><div class="container">
  <div class="portfolio-notice"><strong>About these examples</strong><p>These demonstration concepts illustrate possible layouts and features. They are not presented as live client deployments or performance results. For a project tailored to your organisation, <a href="contact.php">tell us what you need</a>.</p></div>
  <?php if (empty($portfolio)): ?>
    <div class="admin-empty" style="max-width:600px;margin:24px auto;padding:40px;text-align:center">
      No portfolio items yet. Add some from the admin dashboard.
    </div>
  <?php else: ?>
    <div class="portfolio-grid">
    <?php
    $demoMap = [
        'travel'  => ['card' => 'project-blue',  'art' => 'travel-art',  'label' => 'TRAVEL / BOOKING',  'artInner' => '<b>Explore beyond.</b><i></i><i></i><i></i>'],
        'school'  => ['card' => 'project-dark',  'art' => 'school-art',  'label' => 'EDUCATION / MANAGEMENT', 'artInner' => '<b>School Portal</b><div class="dash-row"></div><div class="dash-row short"></div><div class="dash-stats"><i></i><i></i><i></i></div>'],
        'shop'    => ['card' => 'project-light', 'art' => 'shop-art',    'label' => 'RETAIL / E-COMMERCE', 'artInner' => '<b>Everyday essentials.</b><div><i></i><i></i><i></i></div>'],
    ];
    $n = 0;
    foreach ($portfolio as $item): $n++; ?>
      <?php
      $isDemo = $item['image_src'] === 'demo' && !empty($item['demo_type']);
      $info   = $isDemo ? ($demoMap[$item['demo_type']] ?? null) : null;
      $cardClass = $info ? $info['card'] : ('project-' . (['blue','dark','light'][$n % 3]));
      $artClass  = $info ? $info['art'] : 'custom-art';
      $artLabel  = $info ? $info['label'] : strtoupper(substr($item['type'], 0, 3));
      $artInner  = $info ? $info['artInner'] : ('<b>' . e($item['title']) . '</b>');
      ?>
      <article class="project-card <?= $cardClass ?> reveal">
        <div class="project-art <?= $artClass ?>" aria-hidden="true">
          <?php if (!$isDemo && !empty($item['image_url'])): ?>
            <img src="<?= e(SITE_URL) . '/' . $item['image_url'] ?>" alt="<?= e($item['title']) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:12px;">
          <?php else: ?>
            <span><?= e($artLabel) ?></span>
            <div class="art-window"><?= $artInner ?></div>
          <?php endif; ?>
        </div>
        <div class="project-info">
          <span class="eyebrow"><?= $item['featured'] ? 'FEATURED' : 'PROJECT' ?></span>
          <h3><?= e($item['title']) ?></h3>
          <p><?= e($item['description']) ?></p>
          <span class="project-type"><?= e($item['category'] ?: $item['type']) ?></span>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div></section>
<section class="cta-band"><div class="container cta-inner"><div><span class="eyebrow">YOUR PROJECT COULD BE NEXT</span><h2>Let's create something together.</h2><p>Every great build starts with a conversation about your goals.</p></div><a class="btn btn-light-custom" href="contact.php">Start a project <span aria-hidden="true">↗</span></a></div></section>
<?php require_once __DIR__ . "/includes/footer.php"; ?>
