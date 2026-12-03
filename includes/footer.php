</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div class="footer-brand">
      <span class="brand-mark">G<span>9</span></span>
      <p><?= e(SITE_NAME) ?></p>
      <p class="footer-lead">We design and build reliable websites, software and digital experiences that help businesses work smarter.</p>
    </div>
    <div class="footer-col">
      <h4>Company</h4>
      <ul>
        <li><a href="about.php">About us</a></li>
        <li><a href="portfolio.php">Portfolio</a></li>
        <li><a href="pricing.php">Pricing</a></li>
        <li><a href="contact.php">Contact</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h4>Services</h4>
      <ul>
        <li><a href="services.php#web">Web development</a></li>
        <li><a href="services.php#software">Software development</a></li>
        <li><a href="services.php#design">UI/UX &amp; design</a></li>
        <li><a href="services.php#consultancy">Consultancy</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h4>Get in touch</h4>
      <ul>
        <li><a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a></li>
        <li><a href="https://wa.me/<?= e(SITE_WHATSAPP_INTL) ?>" target="_blank" rel="noopener">WhatsApp: <?= e(SITE_WHATSAPP) ?></a></li>
        <li><a href="<?= e(SITE_MAP_URL) ?>" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:6px"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg><?= e(SITE_LOCATION) ?></a></li>
        <li><span>Working worldwide</span></li>
      </ul>
    </div>
  </div>
  <div class="container footer-bottom">
    <p>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. All rights reserved.</p>
    <p><a href="privacy.php">Privacy policy</a> &middot; <a href="admin/">Admin</a></p>
  </div>
</footer>
<a class="whatsapp-float" href="https://wa.me/<?= e(SITE_WHATSAPP_INTL) ?>?text=<?= e(rawurlencode('Hello GREY946, I would like to discuss a project.')) ?>" target="_blank" rel="noopener" aria-label="Chat with GREY946 on WhatsApp">
  <svg viewBox="0 0 32 32" width="30" height="30" aria-hidden="true" focusable="false">
    <path fill="currentColor" d="M16.04 3C9.4 3 4 8.4 4 15.04c0 2.12.56 4.2 1.62 6.02L4 27l6.12-1.6a12 12 0 0 0 5.92 1.56h.01c6.63 0 12.03-5.4 12.03-12.04S22.67 3 16.04 3zm0 21.86h-.01a10 10 0 0 1-5.1-1.4l-.37-.22-3.63.95.97-3.54-.24-.36a9.9 9.9 0 0 1-1.52-5.27c0-5.52 4.5-10.02 10.03-10.02 2.68 0 5.2 1.05 7.09 2.94a9.96 9.96 0 0 1 2.93 7.09c0 5.52-4.5 10.02-10.03 10.02zm5.5-7.5c-.3-.15-1.78-.88-2.06-.98-.27-.1-.47-.15-.67.15-.2.3-.77.98-.95 1.18-.17.2-.35.22-.65.07-.3-.15-1.27-.47-2.42-1.49-.9-.8-1.5-1.79-1.68-2.09-.17-.3-.02-.46.13-.6.14-.14.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.48-.5-.67-.51l-.57-.01c-.2 0-.52.07-.79.37-.27.3-1.03 1.01-1.03 2.46s1.06 2.85 1.21 3.05c.15.2 2.09 3.19 5.06 4.47.71.3 1.26.48 1.69.62.71.22 1.35.19 1.86.12.57-.08 1.78-.73 2.03-1.43.25-.7.25-1.3.17-1.43-.07-.13-.27-.2-.57-.35z"/>
  </svg>
</a>
</body>
</html>
