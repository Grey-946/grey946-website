<?php
$pageTitle = "Privacy Policy | GREY946 Digital Solutions";
$pageDescription = "How GREY946 Digital Solutions collects, uses and protects your enquiry data.";
require_once __DIR__ . "/includes/config.php";
require_once __DIR__ . "/includes/header.php";
?>
<section class="page-hero"><div class="container"><span class="eyebrow">LEGAL</span><h1>Privacy <span class="gradient-text">Policy</span></h1><p>Last updated: <?= date('F Y') ?>. This policy explains how we handle information you share with us.</p></div></section>
<section class="section-pad"><div class="container content-page">
  <h2>Information we collect</h2>
  <p>When you submit our contact form we collect the details you provide: your name, email address, phone number (optional), the service and budget you select, and your project message. We do not collect this information any other way unless you contact us directly.</p>
  <h2>How we use it</h2>
  <ul>
    <li>To respond to your enquiry and discuss your project.</li>
    <li>To prepare quotations and follow up on your request.</li>
    <li>To keep a record of our communication with you.</li>
  </ul>
  <p>We do not sell, rent or share your information with third parties for marketing purposes.</p>
  <h2>Storage and retention</h2>
  <p>Enquiries are stored in our database and kept only as long as needed to respond and maintain a business record. You may ask us to delete your enquiry at any time by emailing <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>.</p>
  <h2>Cookies and analytics</h2>
  <p>This website does not use tracking cookies. If we add analytics in the future, this policy will be updated and cookies will be used only to understand how the site is used.</p>
  <h2>Security</h2>
  <p>We apply reasonable technical measures, including validated forms, protected database access and HTTPS on our live domain, to safeguard your information. No method of transmission over the internet is completely secure, and we cannot guarantee absolute security.</p>
  <h2>Your rights</h2>
  <p>You may request access to, correction of, or deletion of the personal information you have shared with us. Contact us at <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a> and we will respond within a reasonable time.</p>
  <h2>Changes to this policy</h2>
  <p>We may update this policy from time to time. Changes will be posted on this page with an updated date.</p>
</div></section>
<?php require_once __DIR__ . "/includes/footer.php"; ?>
