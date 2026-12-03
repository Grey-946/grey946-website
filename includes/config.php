<?php
/**
 * GREY946 Digital Solutions - shared configuration
 * ------------------------------------------------
 * Edit the SITE_* and DB_* constants below to match your environment.
 */

declare(strict_types=1);

/* ----------------------------------------------------------------------------
 | Site identity
 | ------------------------------------------------------------------------- */
define('SITE_NAME', 'GREY946 Digital Solutions');
define('SITE_URL', 'http://localhost/Grey%20946'); // no trailing slash
define('SITE_EMAIL', 'info@grey946.co.tz');
define('SITE_PHONE', '0747209476');            // display format
define('SITE_WHATSAPP', '0747209476');         // display format
define('SITE_WHATSAPP_INTL', '255747209476');  // wa.me format (country code, no +/leading 0)
define('SITE_LOCATION', 'Dar es Salaam, Tanzania');
define('SITE_MAP_URL', 'https://maps.app.goo.gl/QT3mUfgEiGd6rpYa6?g_st=ac');
define('SITE_TAGLINE', 'Transforming Ideas Into Digital Reality');

/* ----------------------------------------------------------------------------
 | Database (XAMPP MySQL / MariaDB)
 | ------------------------------------------------------------------------- */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'grey946_db');
define('DB_USER', 'root');
define('DB_PASS', '');

/* ----------------------------------------------------------------------------
 | Admin access
 | Change ADMIN_USER and ADMIN_PASS before going live.
 | ADMIN_PASS_HASH below is bcrypt of: Grey946@2024
 | To regenerate: php -r "echo password_hash('YOUR_PASSWORD', PASSWORD_DEFAULT);"
 | ------------------------------------------------------------------------- */
define('ADMIN_USER', 'admin');
define('ADMIN_PASS_HASH', '$2y$12$nXq7W3O4c9Sjzqk/lnJZW.A4CSbjBGNYMTvcrKBvSKOGO0sPtMWfy');

/* ----------------------------------------------------------------------------
 | Runtime
 | ------------------------------------------------------------------------- */
date_default_timezone_set('Africa/Dar_es_Salaam');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* Make sure a CSRF token always exists in the session. */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Escape a value for safe HTML output.
 */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Shared PDO database connection (created lazily, reused per request).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $ex) {
        error_log('DB connection failed: ' . $ex->getMessage());
        http_response_code(500);
        exit('The website database is temporarily unavailable. Please try again later.');
    }

    return $pdo;
}