<?php
$pageTitle = "Page Not Found | GREY946 Digital Solutions";
require_once __DIR__ . '/includes/config.php';
http_response_code(404);
require_once __DIR__ . '/includes/header.php';
?>
<section class="section-pad" style="text-align:center">
  <div class="container">
    <span class="eyebrow">ERROR 404</span>
    <h1 class="gradient-text" style="font-size:clamp(4rem,12vw,8rem);margin:0">404</h1>
    <h2 style="margin-top:-10px">This page could not be found.</h2>
    <p>The page you are looking for may have been moved or no longer exists.</p>
    <div style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap;margin-top:26px">
      <a class="btn btn-primary-custom" href="<?= e(SITE_URL) ?>/index.php">Back to home</a>
      <a class="btn btn-outline-custom" href="<?= e(SITE_URL) ?>/contact.php">Contact us</a>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>