<?php
require_once __DIR__ . '/../includes/config.php';
try {
    db()->prepare('INSERT INTO activity_log (action, details) VALUES (:action, :details)')
        ->execute([':action' => 'admin_logout', ':details' => null]);
} catch (Throwable $e) {
    error_log($e->getMessage());
}
unset($_SESSION['admin_logged_in']);
header('Location: ' . SITE_URL . '/admin/');
exit;