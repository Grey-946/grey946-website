<?php
/**
 * Site header: <head>, navigation and opening <body>.
 * Pages set $pageTitle and $pageDescription before requiring this file.
 */
if (!defined('SITE_NAME')) {
    require_once __DIR__ . '/config.php';
}
$pageTitle       = $pageTitle       ?? SITE_NAME;
$pageDescription = $pageDescription ?? SITE_TAGLINE;
$currentScript   = basename($_SERVER['SCRIPT_NAME'] ?? '');
$scheme         = 'http';
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') { $scheme = 'https'; }
if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) { $scheme = $_SERVER['HTTP_X_FORWARDED_PROTO']; }
$host           = $_SERVER['HTTP_HOST'] ?? 'localhost';
$reqDir         = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
$siteBaseUrl    = $scheme . '://' . $host . $reqDir;
$canonicalUrl    = $siteBaseUrl . '/' . rawurlencode($currentScript ?: 'index.php');
$assetVersion    = max((int) @filemtime(__DIR__ . '/assets/css/upgrade.css'), (int) @filemtime(__DIR__ . '/assets/js/main.js'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($pageDescription) ?>">
  <meta name="theme-color" content="#0b1020">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($pageDescription) ?>">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
  <meta property="og:locale" content="en_TZ">
  <meta property="og:url" content="<?= e($canonicalUrl) ?>">
  <link rel="canonical" href="<?= e($canonicalUrl) ?>">
  <script type="application/ld+json"><?php
    echo json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => $siteBaseUrl . '#organization',
                'name' => SITE_NAME,
                'url' => $siteBaseUrl,
                'description' => SITE_TAGLINE,
                'email' => SITE_EMAIL,
                'telephone' => '+' . SITE_WHATSAPP_INTL,
                'areaServed' => ['@type' => 'Country', 'name' => SITE_LOCATION],
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'contactType' => 'customer support',
                    'email' => SITE_EMAIL,
                    'telephone' => '+' . SITE_WHATSAPP_INTL,
                    'availableLanguage' => 'English',
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => $siteBaseUrl . '#website',
                'url' => $siteBaseUrl,
                'name' => SITE_NAME,
                'inLanguage' => 'en',
                'publisher' => ['@id' => $siteBaseUrl . '#organization'],
            ],
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
  ?></script>
  <link rel="icon" type="image/svg+xml" href="includes/assets/img/favicon.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="includes/assets/css/upgrade.css?v=<?= $assetVersion ?>">
  <script src="includes/assets/js/main.js?v=<?= $assetVersion ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header" id="top">
  <div class="container header-inner">
    <a class="brand" href="index.php" aria-label="<?= e(SITE_NAME) ?> home">
      <span class="brand-mark">G<span>9</span></span>
      <span class="brand-text">GREY<span>946</span></span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Toggle menu">
      <span></span><span></span><span></span>
    </button>
    <nav class="primary-nav" id="primary-nav" aria-label="Primary">
      <a href="index.php"<?= $currentScript === 'index.php' ? ' class="active" aria-current="page"' : '' ?>>Home</a>
      <a href="about.php"<?= $currentScript === 'about.php' ? ' class="active" aria-current="page"' : '' ?>>About</a>
      <a href="services.php"<?= $currentScript === 'services.php' ? ' class="active" aria-current="page"' : '' ?>>Services</a>
      <a href="portfolio.php"<?= $currentScript === 'portfolio.php' ? ' class="active" aria-current="page"' : '' ?>>Portfolio</a>
      <a href="pricing.php"<?= $currentScript === 'pricing.php' ? ' class="active" aria-current="page"' : '' ?>>Pricing</a>
      <a href="contact.php"<?= $currentScript === 'contact.php' ? ' class="active" aria-current="page"' : '' ?>>Contact</a>
      <a class="btn btn-primary-custom nav-cta" href="contact.php">Start a project</a>
    </nav>
  </div>
</header>
<main id="main">
