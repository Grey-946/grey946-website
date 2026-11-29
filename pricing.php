<?php
$pageTitle = "Pricing | GREY946 Digital Solutions";
$pageDescription = "Transparent starting prices for websites and web applications from GREY946 Digital Solutions, in Tanzanian shillings.";
require_once __DIR__ . "/includes/config.php";
require_once __DIR__ . "/includes/header.php";
?>
<section class="page-hero"><div class="container"><span class="eyebrow">CLEAR STARTING POINTS</span><h1>Solutions planned around<br><span class="gradient-text">your goals and budget.</span></h1><p>Indicative starting prices in Tanzanian shillings. Final quotations depend on project scope and requirements.</p></div></section>
<section class="section-pad"><div class="container">
  <div class="pricing-grid">
    <?php
    $plans = [
      ['tier'=>'STARTER','name'=>'Basic Website','price'=>'From TZS 450,000','range'=>'','desc'=>'A focused online presence for individuals and small businesses.','features'=>['Core business pages','Responsive layout','Contact information or enquiry form','Basic on-page SEO setup','Launch handover'],'btn'=>'Request a quote','btnClass'=>'btn-outline-custom','pkg'=>'Starter','featured'=>false],
      ['tier'=>'BUSINESS','name'=>'Professional Website','price'=>'From TZS 850,000','range'=>'','desc'=>'A tailored website for businesses ready to present more and do more online.','features'=>['Expanded page structure','Custom visual direction','Dynamic content features','Contact enquiry workflow','Basic SEO and launch support'],'btn'=>'Request a quote','btnClass'=>'btn-primary-custom','pkg'=>'Professional','featured'=>true],
      ['tier'=>'CUSTOM','name'=>'Web Application','price'=>'From TZS 3,000,000','range'=>'','desc'=>'For organisations that need workflows, user roles and database features.','features'=>['Requirements and scope planning','Database-driven features','Authentication and access roles','Testing and deployment'],'btn'=>'Discuss a project','btnClass'=>'btn-outline-custom','pkg'=>'Custom','featured'=>false],
    ];
    foreach ($plans as $p): ?>
    <article class="price-card reveal<?= $p['featured'] ? ' price-featured' : '' ?>">
      <?php if ($p['featured']): ?><span class="price-ribbon">POPULAR OPTION</span><?php endif; ?>
      <span class="eyebrow"><?= $p['tier'] ?></span>
      <h2><?= $p['name'] ?></h2>
      <div class="price"><?= $p['price'] ?><?= $p['range'] ? '<span>' . $p['range'] . '</span>' : '' ?></div>
      <p><?= $p['desc'] ?></p>
      <ul><?php foreach ($p['features'] as $f) echo '<li>' . e($f) . '</li>'; ?></ul>
      <a class="btn <?= $p['btnClass'] ?> w-100" href="contact.php?package=<?= e($p['pkg']) ?>"><?= $p['btn'] ?></a>
    </article>
    <?php endforeach; ?>
  </div>
  <div class="pricing-note"><h2>What shapes your quotation?</h2><p>Page count, design requirements, content preparation, integrations and custom functionality all affect the final scope. E-commerce, booking platforms and management systems are quoted after a requirements review.</p><p>Hosting, domain registration, paid third-party services, extensive content entry and ongoing maintenance may be charged separately. Every project quotation confirms deliverables, costs, payment milestones and timeline before work starts.</p><a class="text-link" href="contact.php">Discuss your requirements <span aria-hidden="true">↗</span></a></div>
</div></section>
<?php require_once __DIR__ . "/includes/footer.php"; ?>
