<?php
/**
 * GREY946 Admin - PHP dashboard (sidebar).
 * Sections: Dashboard, Enquiries, Analytics, Settings.
 * Access: <SITE_URL>/admin/  (login required)
 */
require_once __DIR__ . '/../includes/config.php';

$IDLE_LIMIT = 1800; // 30 minutes

$error    = '';
$notice   = '';
$loggedIn = !empty($_SESSION['admin_logged_in']);

function admin_credentials(): array
{
    try {
        $user = db()->query("SELECT svalue FROM settings WHERE skey = 'admin_username'")->fetchColumn();
        $hash = db()->query("SELECT svalue FROM settings WHERE skey = 'admin_password_hash'")->fetchColumn();
        if ($user && $hash) {
            return [(string) $user, (string) $hash];
        }
    } catch (Throwable $e) { /* fall back to config */ }
    return [ADMIN_USER, ADMIN_PASS_HASH];
}

/* Login */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $token = $_POST['csrf_token'] ?? '';
    $user  = trim($_POST['username'] ?? '');
    $pass  = (string) ($_POST['password'] ?? '');
    [$adminUser, $adminHash] = admin_credentials();
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        $error = 'Your session expired. Please refresh and try again.';
    } elseif (hash_equals($adminUser, $user) && password_verify($pass, $adminHash)) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['last_active']     = time();
        $_SESSION['csrf_token']      = bin2hex(random_bytes(32));
        log_activity('admin_login');
        header('Location: ' . SITE_URL . '/admin/');
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
    $loggedIn = false;
}

/* Idle timeout */
if ($loggedIn) {
    if (isset($_SESSION['last_active']) && (time() - $_SESSION['last_active']) > $IDLE_LIMIT) {
        unset($_SESSION['admin_logged_in']);
        $loggedIn = false;
        log_activity('admin_idle_logout');
        $error = 'You were signed out after a period of inactivity. Please sign in again.';
    } else {
        $_SESSION['last_active'] = time();
    }
}

/* Flash */
if (!empty($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    if (($flash['type'] ?? '') === 'success') { $notice = $flash['msg'] ?? ''; }
    else { $error = $flash['msg'] ?? ''; }
}

/* Helpers */
function admin_url(array $params = []): string
{
    return SITE_URL . '/admin/' . ($params ? '?' . http_build_query($params) : '');
}
function status_label(string $s): string
{
    return ['new' => 'New', 'in_progress' => 'In progress', 'closed' => 'Closed'][$s] ?? ucfirst($s);
}
function status_badge(string $s): string
{
    return '<span class="badge badge-' . preg_replace('/[^a-z_]/', '', $s) . '">' . e(status_label($s)) . '</span>';
}
function log_activity(string $action, ?string $details = null): void
{
    try {
        db()->prepare('INSERT INTO activity_log (action, details) VALUES (:action, :details)')
            ->execute([':action' => $action, ':details' => $details]);
    } catch (Throwable $e) {
        error_log($e->getMessage());
    }
}

/* POST actions (login required + CSRF) */
if ($loggedIn && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token  = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Invalid request token. Please try again.'];
        header('Location: ' . admin_url());
        exit;
    }
    $id = (int) ($_POST['id'] ?? 0);
    try {
        switch ($action) {
            case 'delete':
                if ($id > 0) {
                    db()->prepare('DELETE FROM enquiries WHERE id = :id')->execute(['id' => $id]);
                    log_activity('delete_enquiry', 'Enquiry #'.$id);
                    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Enquiry #' . $id . ' deleted.'];
                }
                header('Location: ' . admin_url(['page' => 'enquiries']));
                exit;
            case 'set_status':
                $status = $_POST['status'] ?? '';
                if ($id > 0 && in_array($status, ['new', 'in_progress', 'closed'], true)) {
                    db()->prepare('UPDATE enquiries SET status = :status WHERE id = :id')
                        ->execute(['status' => $status, 'id' => $id]);
                    log_activity('set_status', 'Enquiry #'.$id.' -> '.status_label($status));
                    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Status updated to "' . status_label($status) . '".'];
                }
                header('Location: ' . admin_url(['page' => 'enquiries', 'view' => $id]));
                exit;
            case 'save_note':
                $notes = trim($_POST['admin_notes'] ?? '');
                if ($id > 0) {
                    db()->prepare('UPDATE enquiries SET admin_notes = :notes WHERE id = :id')
                        ->execute(['notes' => $notes !== '' ? $notes : null, 'id' => $id]);
                    log_activity('save_note', 'Enquiry #'.$id);
                    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Note saved.'];
                }
                header('Location: ' . admin_url(['page' => 'enquiries', 'view' => $id]));
                exit;
            case 'change_password':
                $current = (string) ($_POST['current_password'] ?? '');
                $new     = (string) ($_POST['new_password'] ?? '');
                $confirm = (string) ($_POST['confirm_password'] ?? '');
                [$adminUser, $adminHash] = admin_credentials();
                if (!password_verify($current, $adminHash)) {
                    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Current password is incorrect.'];
                } elseif (strlen($new) < 8) {
                    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'New password must be at least 8 characters.'];
                } elseif ($new !== $confirm) {
                    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'New passwords do not match.'];
                } else {
                    $hash = password_hash($new, PASSWORD_DEFAULT);
                    db()->prepare("UPDATE settings SET svalue = :v WHERE skey = 'admin_password_hash'")->execute(['v' => $hash]);
                    log_activity('change_password');
                    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Password changed successfully.'];
                }
                header('Location: ' . admin_url(['page' => 'settings']));
                exit;
            case 'change_username':
                $newUser = trim($_POST['new_username'] ?? '');
                if ($newUser === '' || strlen($newUser) > 60) {
                    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Username must be 1–60 characters.'];
                } else {
                    db()->prepare("UPDATE settings SET svalue = :v WHERE skey = 'admin_username'")->execute(['v' => $newUser]);
                    log_activity('change_username');
                    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Username updated. Use it next time you sign in.'];
                }
                header('Location: ' . admin_url(['page' => 'settings']));
                exit;
            case 'clear_closed':
                $n = db()->query("SELECT COUNT(*) FROM enquiries WHERE status = 'closed'")->fetchColumn();
                db()->exec("DELETE FROM enquiries WHERE status = 'closed'");
                log_activity('clear_closed', (string) $n.' closed enquiries');
                $_SESSION['flash'] = ['type' => 'success', 'msg' => $n . ' closed enquir' . ($n == 1 ? 'y' : 'ies') . ' cleared.'];
                header('Location: ' . admin_url(['page' => 'settings']));
                exit;

            case 'portfolio_add':
                $title = trim($_POST['title'] ?? '');
                $category = trim($_POST['category'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $type = $_POST['type'] ?? 'other';
                $imageSrc = $_POST['image_src'] ?? 'demo';
                $demoType = $_POST['demo_type'] ?? null;
                $featured = isset($_POST['featured']) ? 1 : 0;
                $sortOrder = (int) ($_POST['sort_order'] ?? 0);
                $imageUrl = null;
                if ($title === '' || $description === '') {
                    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Title and description are required.'];
                    header('Location: ' . admin_url(['page' => 'portfolio']));
                    exit;
                }
                if (!in_array($type, ['web', 'app', 'ecommerce', 'other'], true)) $type = 'other';
                if (!in_array($imageSrc, ['demo', 'upload'], true)) $imageSrc = 'demo';
                if ($imageSrc === 'demo' && !in_array($demoType, ['travel', 'school', 'shop'], true)) $demoType = null;
                if ($imageSrc === 'upload') {
                    $file = $_FILES['image'] ?? null;
                    if ($file && $file['error'] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true)) {
                            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Invalid image type.'];
                            header('Location: ' . admin_url(['page' => 'portfolio']));
                            exit;
                        }
                        $imageUrl = 'includes/assets/img/portfolio/' . uniqid('pf_', true) . '.' . $ext;
                        if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../' . $imageUrl)) {
                            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Failed to upload image.'];
                            header('Location: ' . admin_url(['page' => 'portfolio']));
                            exit;
                        }
                    } else {
                        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Please upload an image.'];
                        header('Location: ' . admin_url(['page' => 'portfolio']));
                        exit;
                    }
                }
                db()->prepare(
                    "INSERT INTO portfolio_items (title, category, description, type, image_src, demo_type, image_url, featured, sort_order)
                     VALUES (:title, :category, :description, :type, :image_src, :demo_type, :image_url, :featured, :sort_order)"
                )->execute([
                    'title' => $title, 'category' => $category, 'description' => $description,
                    'type' => $type, 'image_src' => $imageSrc, 'demo_type' => $demoType,
                    'image_url' => $imageUrl, 'featured' => $featured, 'sort_order' => $sortOrder,
                ]);
                $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Portfolio item added.'];
                log_activity('portfolio_add', $title.' ('.$type.')');
                header('Location: ' . admin_url(['page' => 'portfolio']));
                exit;

            case 'portfolio_edit':
                $id = (int) ($_POST['id'] ?? 0);
                $title = trim($_POST['title'] ?? '');
                $category = trim($_POST['category'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $type = $_POST['type'] ?? 'other';
                $imageSrc = $_POST['image_src'] ?? 'demo';
                $demoType = $_POST['demo_type'] ?? null;
                $featured = isset($_POST['featured']) ? 1 : 0;
                $sortOrder = (int) ($_POST['sort_order'] ?? 0);
                if ($id <= 0 || $title === '' || $description === '') {
                    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Invalid item.'];
                    header('Location: ' . admin_url(['page' => 'portfolio']));
                    exit;
                }
                if (!in_array($type, ['web', 'app', 'ecommerce', 'other'], true)) $type = 'other';
                if (!in_array($imageSrc, ['demo', 'upload'], true)) $imageSrc = 'demo';
                if ($imageSrc === 'demo' && !in_array($demoType, ['travel', 'school', 'shop'], true)) $demoType = null;
                $imageUrl = null;
                if ($imageSrc === 'upload') {
                    $file = $_FILES['image'] ?? null;
                    if ($file && $file['error'] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true)) {
                            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Invalid image type.'];
                            header('Location: ' . admin_url(['page' => 'portfolio']));
                            exit;
                        }
                        $imageUrl = 'includes/assets/img/portfolio/' . uniqid('pf_', true) . '.' . $ext;
                        if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../' . $imageUrl)) {
                            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Failed to upload image.'];
                            header('Location: ' . admin_url(['page' => 'portfolio']));
                            exit;
                        }
                    }
                }
                $fields = ['title' => $title, 'category' => $category, 'description' => $description,
                    'type' => $type, 'image_src' => $imageSrc, 'demo_type' => $demoType,
                    'featured' => $featured, 'sort_order' => $sortOrder];
                $sets = []; $params = ['id' => $id];
                foreach ($fields as $k => $v) {
                    $sets[] = "$k = :$k";
                    $params[$k] = $v;
                }
                if ($imageUrl !== null) {
                    $sets[] = 'image_url = :image_url';
                    $params['image_url'] = $imageUrl;
                } elseif ($imageSrc === 'demo') {
                    $sets[] = 'image_url = NULL';
                }
                $sql = 'UPDATE portfolio_items SET ' . implode(', ', $sets) . ' WHERE id = :id';
                db()->prepare($sql)->execute($params);
                $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Portfolio item updated.'];
                log_activity('portfolio_edit', 'Portfolio #'.$id);
                header('Location: ' . admin_url(['page' => 'portfolio']));
                exit;

            case 'portfolio_delete':
                $id = (int) ($_POST['id'] ?? 0);
                if ($id > 0) {
                    $row = db()->prepare('SELECT image_url FROM portfolio_items WHERE id = :id')
                        ->execute(['id' => $id])->fetch();
                    if ($row && !empty($row['image_url'])) {
                        $p = __DIR__ . '/../' . $row['image_url'];
                        if (file_exists($p)) { @unlink($p); }
                    }
                    db()->prepare('DELETE FROM portfolio_items WHERE id = :id')->execute(['id' => $id]);
                    log_activity('portfolio_delete', 'Portfolio #'.$id);
                    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Portfolio item deleted.'];
                }
                header('Location: ' . admin_url(['page' => 'portfolio']));
                exit;

            case 'portfolio_featured':
                $id = (int) ($_POST['id'] ?? 0);
                $featured = isset($_POST['featured']) ? 1 : 0;
                if ($id > 0) {
                    db()->prepare('UPDATE portfolio_items SET featured = :featured WHERE id = :id')
                        ->execute(['featured' => $featured, 'id' => $id]);
                    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Featured flag updated.'];
                    log_activity('portfolio_featured', 'Portfolio #'.$id.' featured='.(int) $featured);
                }
                header('Location: ' . admin_url(['page' => 'portfolio']));
                exit;
        }
    } catch (Throwable $ex) {
        error_log($ex->getMessage());
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'The action could not be completed. Please try again.'];
        header('Location: ' . admin_url());
        exit;
    }
}

/* Data loading */
$page    = $_GET['page'] ?? 'dashboard';
$viewId  = isset($_GET['view']) ? (int) $_GET['view'] : 0;
$perPage = 15;
$pageNum = max(1, (int) ($_GET['p'] ?? 1));

$stats       = ['total' => 0, 'new' => 0, 'in_progress' => 0, 'closed' => 0, 'today' => 0, 'week' => 0, 'unread' => 0];
$serviceOpts = [];
$enquiries   = [];
$view        = null;
$pages       = 1;
$filtered    = 0;
$baseQuery   = [];
$daily7      = [];
$byService   = [];
$recent      = [];
$activityLog = [];
$activityPages = null;
$portfolioItems = [];
$portfolioStats = ['total' => 0, 'featured' => 0];
$dbInfo      = ['version' => '—', 'tables' => []];

if ($loggedIn) {
    try {
        $pdo = db();

        $row = $pdo->query(
            "SELECT COUNT(*) total,
                    SUM(status='new') new_cnt,
                    SUM(status='in_progress') in_progress_cnt,
                    SUM(status='closed') closed_cnt,
                    SUM(created_at >= CURDATE()) today_cnt,
                    SUM(created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) week_cnt,
                    SUM(is_read = 0) unread_cnt
             FROM enquiries"
        )->fetch();
        $stats = [
            'total' => (int) ($row['total'] ?? 0),
            'new' => (int) ($row['new_cnt'] ?? 0),
            'in_progress' => (int) ($row['in_progress_cnt'] ?? 0),
            'closed' => (int) ($row['closed_cnt'] ?? 0),
            'today' => (int) ($row['today_cnt'] ?? 0),
            'week' => (int) ($row['week_cnt'] ?? 0),
            'unread' => (int) ($row['unread_cnt'] ?? 0),
        ];

        $serviceOpts = array_values(array_filter(
            $pdo->query("SELECT DISTINCT service FROM enquiries WHERE service IS NOT NULL AND service <> '' ORDER BY service")->fetchAll(PDO::FETCH_COLUMN)
        ));

        $d7 = $pdo->query("SELECT DATE(created_at) d, COUNT(*) c FROM enquiries WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY d")->fetchAll();
        $map7 = [];
        foreach ($d7 as $r) { $map7[$r['d']] = (int) $r['c']; }
        for ($i = 6; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-$i day"));
            $daily7[] = ['label' => date('D d', strtotime($day)), 'count' => $map7[$day] ?? 0];
        }

        $byService = $pdo->query(
            "SELECT COALESCE(NULLIF(service,''),'Unspecified') s, COUNT(*) c FROM enquiries GROUP BY s ORDER BY c DESC"
        )->fetchAll();

        $recent = $pdo->query("SELECT id, name, email, service, status, is_read, created_at FROM enquiries ORDER BY created_at DESC LIMIT 6")->fetchAll();

        $activityLog = $pdo->query("SELECT action, details, created_at FROM activity_log ORDER BY created_at DESC LIMIT 8")->fetchAll();

        $portfolioStats = $pdo->query(
            "SELECT COUNT(*) total, SUM(featured = 1) featured FROM portfolio_items"
        )->fetch();

        if ($viewId > 0) {
            $stmt = $pdo->prepare('SELECT * FROM enquiries WHERE id = :id');
            $stmt->execute(['id' => $viewId]);
            $view = $stmt->fetch();
            if ($view && empty($view['is_read'])) {
                $pdo->prepare('UPDATE enquiries SET is_read = 1 WHERE id = :id')->execute(['id' => $viewId]);
                $view['is_read'] = 1;
            }
        }

        if ($page === 'enquiries' && !$view) {
            $q = trim($_GET['q'] ?? '');
            $status = $_GET['status'] ?? '';
            $service = $_GET['service'] ?? '';
            $unreadOnly = ($_GET['unread'] ?? '') === '1';
            $where = []; $params = [];
            if ($q !== '') { $where[] = '(name LIKE :q OR email LIKE :q OR phone LIKE :q OR message LIKE :q)'; $params[':q'] = "%$q%"; }
            if (in_array($status, ['new', 'in_progress', 'closed'], true)) { $where[] = 'status = :status'; $params[':status'] = $status; }
            if ($service !== '' && $service !== 'all') { $where[] = 'service = :service'; $params[':service'] = $service; }
            if ($unreadOnly) { $where[] = 'is_read = 0'; }
            $wsql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM enquiries $wsql");
            $countStmt->execute($params);
            $filtered = (int) $countStmt->fetchColumn();
            $pages = max(1, (int) ceil($filtered / $perPage));
            $pageNum = min($pageNum, $pages);
            $offset = ($pageNum - 1) * $perPage;

            $stmt = $pdo->prepare("SELECT * FROM enquiries $wsql ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
            $stmt->execute($params);
            $enquiries = $stmt->fetchAll();

            $baseQuery = array_filter([
                'page' => 'enquiries',
                'q' => $q !== '' ? $q : null,
                'status' => in_array($status, ['new', 'in_progress', 'closed'], true) ? $status : null,
                'service' => ($service !== '' && $service !== 'all') ? $service : null,
                'unread' => $unreadOnly ? '1' : null,
            ]);
        }

        if ($page === 'settings') {
            $dbInfo['version'] = (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
            $tables = $pdo->query('SHOW TABLE STATUS')->fetchAll();
            foreach ($tables as $t) {
                $dbInfo['tables'][] = ['name' => $t['Name'], 'rows' => (int) $t['Rows'], 'size' => (int) $t['Data_length'] + (int) $t['Index_length']];
            }
        }

        /* Portfolio page list */
        if ($page === 'portfolio') {
            $stmt = $pdo->query("SELECT * FROM portfolio_items ORDER BY sort_order ASC, created_at DESC");
            $portfolioItems = $stmt->fetchAll();
        }

        /* Activity page list */
        if ($page === 'activity') {
            $perPage = 30;
            $pageNum = max(1, (int) ($_GET['p'] ?? 1));
            $total = (int) $pdo->query('SELECT COUNT(*) FROM activity_log')->fetchColumn();
            $pages = max(1, (int) ceil($total / $perPage));
            $pageNum = min($pageNum, $pages);
            $offset = ($pageNum - 1) * $perPage;
            $activityLog = $pdo->prepare("SELECT * FROM activity_log ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
            $activityLog->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $activityLog->bindValue(':offset', $offset, PDO::PARAM_INT);
            $activityLog = $activityLog->execute() ? $activityLog->fetchAll() : [];
            $activityPages = ['total' => $total, 'pages' => $pages, 'page' => $pageNum, 'perPage' => $perPage];
        }
    } catch (Throwable $ex) {
        error_log($ex->getMessage());
        $error = 'Could not load data. Check the database connection and import.';
    }
}

/* Nav */
$navItems = [
    'dashboard' => ['Dashboard', 'M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z'],
    'enquiries' => ['Enquiries', 'M21 11.5a8.5 8.5 0 0 1-12.6 7.4L3 21l1.8-5.4A8.5 8.5 0 1 1 21 11.5zM8 11.5h.01M12 11.5h.01M16 11.5h.01'],
    'analytics' => ['Analytics', 'M3 3v18h18M8 16v-5m5 5V6m5 10V9'],
    'portfolio' => ['Portfolio', 'M3 4h18v16H3zM3 15l5-5 4 4 3-3 6 6M8.5 8h.01'],
    'activity' => ['Activity', 'M3 12h4l3 7 4-14 3 7h4'],
    'settings' => ['Settings', 'M12 3v2m0 14v2M5.64 5.64l1.42 1.42m9.88 9.88 1.42 1.42M3 12h2m14 0h2M5.64 18.36l1.42-1.42m9.88-9.88 1.42-1.42M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z'],
];
if (!isset($navItems[$page]) && !$view) { $page = 'dashboard'; }
$activePage = $view ? 'enquiries' : $page;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Admin | <?= e(SITE_NAME) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(SITE_URL) ?>/includes/assets/img/favicon.svg">
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(SITE_URL) ?>/includes/assets/css/upgrade.css?v=<?= (int) @filemtime(__DIR__ . '/../includes/assets/css/upgrade.css') ?>">
</head>
<body class="admin-body">
<?php if (!$loggedIn): ?>
  <div class="admin-shell">
    <div class="admin-card admin-login">
      <a class="brand" href="<?= e(SITE_URL) ?>/index.php" style="margin-bottom:20px">
        <span class="brand-mark">G<span>9</span></span>
        <span class="brand-text">GREY<span>946</span></span>
      </a>
      <h1>Admin sign in</h1>
      <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(SITE_URL) ?>/admin/">
        <input type="hidden" name="action" value="login">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <div class="form-field"><label for="username">Username</label>
          <input id="username" name="username" required autofocus autocomplete="username"></div>
        <div class="form-field"><label for="password">Password</label>
          <input id="password" type="password" name="password" required autocomplete="current-password"></div>
        <button class="btn btn-primary-custom w-100" type="submit">Sign in</button>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="admin-layout">
    <aside class="sidebar">
      <a class="brand sidebar-brand" href="<?= e(admin_url()) ?>">
        <span class="brand-mark">G<span>9</span></span>
        <span class="brand-text">GREY<span>946</span></span>
      </a>
      <nav class="side-nav" aria-label="Admin">
        <?php foreach ($navItems as $key => $item): ?>
          <a class="side-link <?= $activePage === $key ? 'active' : '' ?>" <?= $activePage === $key ? 'aria-current="page"' : '' ?> href="<?= e(admin_url($key === 'dashboard' ? [] : ['page' => $key])) ?>">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $item[1] ?>"/></svg>
            <span><?= e($item[0]) ?></span>
            <?php if ($key === 'enquiries' && $stats['unread'] > 0): ?><span class="side-badge"><?= $stats['unread'] ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>
      <div class="side-foot">
        <a class="side-link" href="<?= e(SITE_URL) ?>/index.php" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3h7v7M21 3l-9 9M10 5H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"/></svg>
          <span>View website</span>
        </a>
        <a class="side-link" href="<?= e(SITE_URL) ?>/admin/logout.php">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
          <span>Log out</span>
        </a>
      </div>
    </aside>

    <div class="admin-main">
      <header class="admin-bar">
        <div class="admin-bar-left">
          <span class="eyebrow">GREY946 ADMIN</span>
          <h1><?= e($view ? 'Enquiry #' . (int) $view['id'] : ($navItems[$activePage][0] ?? 'Dashboard')) ?></h1>
        </div>
        <div class="admin-bar-right">
          <div class="admin-search">
            <label class="sr-only" for="admin-search">Search</label>
            <input type="search" id="admin-search" placeholder="Search…" autocomplete="off">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          </div>
          <button class="admin-theme-toggle" id="admin-theme-toggle" aria-label="Toggle theme" title="Toggle dark/light mode">
            <svg id="theme-sun" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="display:none"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>
            <svg id="theme-moon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
          </button>
          <span class="admin-user">Signed in as <strong><?= e(admin_credentials()[0]) ?></strong></span>
        </div>
      </header>

      <div class="admin-content">
        <?php if ($notice): ?><div class="alert alert-success" role="status"><?= e($notice) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<?php if ($view): ?>
        <a class="back-link" href="<?= e(admin_url(['page' => 'enquiries'])) ?>">← Back to all enquiries</a>
        <div class="admin-card detail-card">
          <div class="detail-head">
            <div>
              <span class="eyebrow">ENQUIRY #<?= (int) $view['id'] ?></span>
              <h2><?= e($view['name']) ?></h2>
              <?= status_badge($view['status']) ?>
            </div>
            <div class="detail-meta">
              Received <?= e(date('d M Y, H:i', strtotime($view['created_at']))) ?><br>
              Last update <?= e(date('d M Y, H:i', strtotime($view['updated_at']))) ?>
            </div>
          </div>
          <dl class="detail-grid">
            <div><dt>Email</dt><dd><a href="mailto:<?= e($view['email']) ?>"><?= e($view['email']) ?></a></dd></div>
            <div><dt>Phone</dt><dd><?= $view['phone'] ? '<a href="tel:' . e($view['phone']) . '">' . e($view['phone']) . '</a>' : '—' ?></dd></div>
            <div><dt>Service</dt><dd><?= e($view['service'] ?: '—') ?></dd></div>
            <div><dt>Budget</dt><dd><?= e($view['budget'] ?: '—') ?></dd></div>
          </dl>
          <div class="detail-message"><h4>Message</h4><p><?= nl2br(e($view['message'])) ?></p></div>
          <div class="quick-actions">
            <a class="btn btn-primary-custom" href="mailto:<?= e($view['email']) ?>?subject=<?= e(rawurlencode('Re: Your enquiry to ' . SITE_NAME)) ?>">Reply by email</a>
            <?php $digits = preg_replace('/\D+/', '', (string) $view['phone']); if ($digits && str_starts_with($digits, '0')) $digits = '255' . substr($digits, 1);
                  if ($digits): ?><a class="btn btn-outline-custom" href="https://wa.me/<?= e($digits) ?>" target="_blank" rel="noopener">Chat on WhatsApp</a><?php endif; ?>
            <?php if ($view['phone']): ?><a class="btn btn-outline-custom" href="tel:<?= e($view['phone']) ?>">Call</a><?php endif; ?>
          </div>
          <div class="detail-panels">
            <form method="post" action="<?= e(admin_url()) ?>" class="admin-card">
              <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
              <input type="hidden" name="action" value="set_status">
              <input type="hidden" name="id" value="<?= (int) $view['id'] ?>">
              <h4>Update status</h4>
              <div class="form-field"><select name="status">
                <?php foreach (['new' => 'New', 'in_progress' => 'In progress', 'closed' => 'Closed'] as $k => $label): ?>
                  <option value="<?= $k ?>" <?= $view['status'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select></div>
              <button class="btn btn-primary-custom" type="submit">Save status</button>
            </form>
            <form method="post" action="<?= e(admin_url()) ?>" class="admin-card">
              <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
              <input type="hidden" name="action" value="save_note">
              <input type="hidden" name="id" value="<?= (int) $view['id'] ?>">
              <h4>Internal note</h4>
              <div class="form-field"><textarea name="admin_notes" rows="4" placeholder="Add a private note…"><?= e($view['admin_notes'] ?? '') ?></textarea></div>
              <button class="btn btn-primary-custom" type="submit">Save note</button>
            </form>
          </div>
          <div class="detail-danger">
            <form method="post" action="<?= e(admin_url()) ?>" onsubmit="return confirm('Permanently delete enquiry #<?= (int) $view['id'] ?>?');">
              <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $view['id'] ?>">
              <button class="btn btn-danger" type="submit">Delete enquiry</button>
            </form>
          </div>
        </div>

<?php elseif ($page === 'dashboard'): ?>
        <?php $hour = (int) date('G'); $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening'); ?>
        <section class="dashboard-welcome">
          <div><span class="eyebrow">YOUR WORKSPACE</span><h2><?= e($greeting) ?>, <?= e(admin_credentials()[0]) ?>.</h2><p>Here’s the latest activity across your enquiries and portfolio.</p></div>
          <div class="dashboard-actions"><a class="btn btn-primary-custom" href="<?= e(admin_url(['page' => 'enquiries', 'status' => 'new'])) ?>">Review new enquiries <span aria-hidden="true">↗</span></a><a class="btn btn-outline-custom" href="<?= e(admin_url(['page' => 'portfolio'])) ?>">Manage portfolio</a></div>
        </section>
        <div class="stat-row">
          <a class="stat admin-kpi" href="<?= e(admin_url(['page' => 'enquiries'])) ?>"><span class="admin-kpi-top"><span>Total enquiries</span><span class="admin-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 5h16v14H4zM8 9h8M8 13h5"/></svg></span></span><strong><?= $stats['total'] ?></strong><small>All submissions</small></a>
          <a class="stat admin-kpi stat-new" href="<?= e(admin_url(['page' => 'enquiries', 'status' => 'new'])) ?>"><span class="admin-kpi-top"><span>New enquiries</span><span class="admin-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></span></span><strong><?= $stats['new'] ?></strong><small>Awaiting review</small></a>
          <a class="stat admin-kpi" href="<?= e(admin_url(['page' => 'enquiries', 'status' => 'in_progress'])) ?>"><span class="admin-kpi-top"><span>In progress</span><span class="admin-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span></span><strong><?= $stats['in_progress'] ?></strong><small>Being handled</small></a>
          <a class="stat admin-kpi stat-new" href="<?= e(admin_url(['page' => 'enquiries', 'unread' => '1'])) ?>"><span class="admin-kpi-top"><span>Unread</span><span class="admin-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 5h18v14H3zM3 6l9 7 9-7"/></svg></span></span><strong><?= $stats['unread'] ?></strong><small>Need a first look</small></a>
        </div>

        <div class="dash-grid">
          <div class="admin-card">
            <div class="card-head"><h3>Enquiries · last 7 days</h3></div>
            <?php $maxD = max(array_column($daily7, 'count')); ?>
            <div class="hbar-list">
              <?php foreach ($daily7 as $d): ?>
                <div class="hbar-row">
                  <span class="hbar-lbl"><?= e($d['label']) ?></span>
                  <div class="hbar-track"><div class="hbar-fill" style="width:<?= $maxD ? round($d['count'] / $maxD * 100) : 0 ?>%"></div></div>
                  <span class="hbar-val"><?= (int) $d['count'] ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="admin-card">
            <div class="card-head"><h3>By service</h3></div>
            <?php if (empty($byService)): ?><p class="muted-note">No data yet.</p><?php else: ?>
              <?php $maxS = max(array_column($byService, 'c')); ?>
              <div class="hbar-list">
                <?php foreach ($byService as $s): ?>
                  <div class="hbar-row">
                    <span class="hbar-lbl"><?= e($s['s']) ?></span>
                    <div class="hbar-track"><div class="hbar-fill" style="width:<?= round($s['c'] / max(1, $maxS) * 100) ?>%"></div></div>
                    <span class="hbar-val"><?= (int) $s['c'] ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="admin-card">
          <div class="card-head"><h3>Recent enquiries</h3><a class="text-link" href="<?= e(admin_url(['page' => 'enquiries'])) ?>">View all →</a></div>
          <?php if (empty($recent)): ?>
            <p class="muted-note">No enquiries yet.</p>
          <?php else: ?>
            <div class="table-wrap">
              <table class="data-table">
                <thead><tr><th>#</th><th>Name</th><th>Service</th><th>Status</th><th>Received</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($recent as $r): ?>
                  <tr class="<?= empty($r['is_read']) ? 'row-unread' : '' ?>">
                    <td><?= (int) $r['id'] ?></td>
                    <td><?= empty($r['is_read']) ? '<span class="dot"></span>' : '' ?><?= e($r['name']) ?></td>
                    <td><?= e($r['service'] ?: '—') ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td><small><?= e(date('d M, H:i', strtotime($r['created_at']))) ?></small></td>
                    <td><a class="btn btn-ghost btn-sm" href="<?= e(admin_url(['page' => 'enquiries', 'view' => (int) $r['id']])) ?>">View</a></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <div class="admin-card">
          <div class="card-head"><h3>Recent activity</h3><a class="text-link" href="<?= e(admin_url(['page' => 'activity'])) ?>">View all →</a></div>
          <?php if (empty($activityLog)): ?>
            <p class="muted-note">No activity logged yet.</p>
          <?php else: ?>
            <div class="table-wrap">
              <table class="data-table">
                <thead><tr><th>Action</th><th>Details</th><th>When</th></tr></thead>
                <tbody>
                <?php foreach ($activityLog as $a): ?>
                  <tr>
                    <td><?= e(str_replace('_', ' ', ucfirst($a['action']))) ?></td>
                    <td><?= $a['details'] !== null ? e($a['details']) : '<span class="muted-note">—</span>' ?></td>
                    <td><small><?= e(date('d M, H:i', strtotime($a['created_at']))) ?></small></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

<?php elseif ($page === 'enquiries'): ?>
        <form class="filter-bar" method="get" action="<?= e(admin_url()) ?>">
          <input type="hidden" name="page" value="enquiries">
          <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search name, email, phone or message…">
          <select name="status">
            <option value="">All statuses</option>
            <?php foreach (['new' => 'New', 'in_progress' => 'In progress', 'closed' => 'Closed'] as $k => $l): ?>
              <option value="<?= $k ?>" <?= (($_GET['status'] ?? '') === $k) ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
          <select name="service">
            <option value="all">All services</option>
            <?php foreach ($serviceOpts as $opt): ?>
              <option value="<?= e($opt) ?>" <?= (($_GET['service'] ?? '') === $opt) ? 'selected' : '' ?>><?= e($opt) ?></option>
            <?php endforeach; ?>
          </select>
          <select name="unread" aria-label="Read status">
            <option value="">All messages</option>
            <option value="1" <?= (($_GET['unread'] ?? '') === '1') ? 'selected' : '' ?>>Unread only</option>
          </select>
          <button class="btn btn-primary-custom" type="submit">Filter</button>
          <a class="btn btn-ghost" href="<?= e(admin_url(['page' => 'enquiries'])) ?>">Reset</a>
          <span class="filter-count"><?= $filtered ?> result<?= $filtered == 1 ? '' : 's' ?></span>
        </form>

        <?php if (empty($enquiries)): ?>
          <div class="admin-card admin-empty">No enquiries match your filters. Submissions from the contact form appear here.</div>
        <?php else: ?>
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>#</th><th>Name</th><th>Contact</th><th>Service</th><th>Budget</th><th>Status</th><th>Received</th><th>Actions</th></tr></thead>
              <tbody>
              <?php foreach ($enquiries as $r): ?>
                <tr class="<?= empty($r['is_read']) ? 'row-unread' : '' ?>">
                  <td><?= (int) $r['id'] ?></td>
                  <td><?= empty($r['is_read']) ? '<span class="dot" title="Unread"></span>' : '' ?><?= e($r['name']) ?></td>
                  <td><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?php if (!empty($r['phone'])): ?><br><small><?= e($r['phone']) ?></small><?php endif; ?></td>
                  <td><?= e($r['service'] ?: '—') ?></td>
                  <td><?= e($r['budget'] ?: '—') ?></td>
                  <td><?= status_badge($r['status']) ?></td>
                  <td><small><?= e(date('d M Y, H:i', strtotime($r['created_at']))) ?></small></td>
                  <td class="actions">
                    <a class="btn btn-ghost btn-sm" href="<?= e(admin_url(['page' => 'enquiries', 'view' => (int) $r['id']])) ?>">View</a>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Pagination">
              <?php for ($i = 1; $i <= $pages; $i++): ?>
                <a class="<?= $i === $pageNum ? 'current' : '' ?>" href="<?= e(admin_url(array_merge($baseQuery, ['p' => $i]))) ?>"><?= $i ?></a>
              <?php endfor; ?>
            </nav>
          <?php endif; ?>
        <?php endif; ?>

<?php elseif ($page === 'analytics'): ?>
        <div class="stat-row">
          <div class="stat"><strong><?= $stats['week'] ?></strong><span>Last 7 days</span></div>
          <div class="stat"><strong><?= $stats['unread'] ?></strong><span>Unread</span></div>
          <div class="stat"><strong><?= $stats['new'] ?></strong><span>New</span></div>
          <div class="stat"><strong><?= $stats['closed'] ?></strong><span>Closed</span></div>
        </div>
        <div class="admin-card">
          <div class="card-head"><h3>Enquiries · last 14 days</h3></div>
          <?php $d14 = $pdo->query("SELECT DATE(created_at) d, COUNT(*) c FROM enquiries WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY d")->fetchAll();
                $map14 = [];
                foreach ($d14 as $r) { $map14[$r['d']] = (int) $r['c']; }
                $daily14 = [];
                for ($i = 13; $i >= 0; $i--) { $day = date('Y-m-d', strtotime("-$i day")); $daily14[] = ['label' => date('d/m', strtotime($day)), 'count' => $map14[$day] ?? 0]; }
                $max14 = max(array_column($daily14, 'count')); ?>
          <div class="hbar-list">
            <?php foreach ($daily14 as $d): ?>
              <div class="hbar-row">
                <span class="hbar-lbl"><?= e($d['label']) ?></span>
                <div class="hbar-track"><div class="hbar-fill" style="width:<?= $max14 ? round($d['count'] / $max14 * 100) : 0 ?>%"></div></div>
                <span class="hbar-val"><?= (int) $d['count'] ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="dash-grid">
        <div class="admin-card">
          <div class="card-head"><h3>By service</h3></div>
          <?php if (empty($byService)): ?><p class="muted-note">No data yet.</p><?php else: ?>
            <?php $maxS = max(array_column($byService, 'c')); ?>
            <div class="hbar-list">
              <?php foreach ($byService as $s): ?>
                <div class="hbar-row">
                  <span class="hbar-lbl"><?= e($s['s']) ?></span>
                  <div class="hbar-track"><div class="hbar-fill" style="width:<?= round($s['c'] / max(1, $maxS) * 100) ?>%"></div></div>
                  <span class="hbar-val"><?= (int) $s['c'] ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
          <div class="admin-card">
            <div class="card-head"><h3>By status</h3></div>
            <?php $total = max(1, $stats['total']); ?>
            <div class="hbar-list">
              <?php foreach (['new' => $stats['new'], 'in_progress' => $stats['in_progress'], 'closed' => $stats['closed']] as $k => $c): ?>
                <div class="hbar-row">
                  <span class="hbar-lbl"><?= e(status_label($k)) ?></span>
                  <div class="hbar-track"><div class="hbar-fill bar-<?= $k ?>" style="width:<?= round($c / $total * 100) ?>%"></div></div>
                  <span class="hbar-val"><?= (int) $c ?></span>
                </div>
              <?php endforeach; ?>
            </div>
            </div>
        </div>

<?php elseif ($page === 'activity'): ?>
        <div class="stat-row">
          <div class="stat"><strong><?= $activityPages['total'] ?></strong><span>Logged actions</span></div>
        </div>
        <div class="admin-card">
          <div class="card-head"><h3>Activity log</h3>
            <div class="pagination">
              <?php for ($p = 1; $p <= $activityPages['pages']; $p++): ?>
                <a class="btn btn-ghost btn-sm <?= $p == $activityPages['page'] ? 'btn-primary-custom' : '' ?>" href="<?= e(admin_url(['page' => 'activity', 'p' => $p])) ?>"><?= $p ?></a>
              <?php endfor; ?>
            </div>
          </div>
          <?php if (empty($activityLog)): ?>
            <p class="muted-note">No activity logged yet.</p>
          <?php else: ?>
            <div class="table-wrap">
              <table class="data-table">
                <thead><tr><th>#</th><th>Action</th><th>Details</th><th>When</th></tr></thead>
                <tbody>
                <?php foreach ($activityLog as $a): ?>
                  <tr>
                    <td><?= (int) ($a['id'] ?? 0) ?></td>
                    <td><?= e(str_replace('_', ' ', ucfirst($a['action']))) ?></td>
                    <td><?= $a['details'] !== null ? e($a['details']) : '<span class="muted-note">—</span>' ?></td>
                    <td><small><?= e(date('d M Y, H:i', strtotime($a['created_at']))) ?></small></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

<?php elseif ($page === 'settings'): ?>
        <?php [$adminUser, ] = admin_credentials(); ?>
        <div class="dash-grid">
          <div class="admin-card">
            <div class="card-head"><h3>Account</h3></div>
            <p class="muted-note">Current username: <strong><?= e($adminUser) ?></strong></p>
            <form method="post" action="<?= e(admin_url()) ?>">
              <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
              <input type="hidden" name="action" value="change_username">
              <div class="form-field"><label for="new_username">New username</label>
                <input id="new_username" name="new_username" value="<?= e($adminUser) ?>" maxlength="60" required></div>
              <button class="btn btn-primary-custom" type="submit">Update username</button>
            </form>
            <hr class="sep">
            <form method="post" action="<?= e(admin_url()) ?>">
              <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
              <input type="hidden" name="action" value="change_password">
              <div class="form-field"><label for="current_password">Current password</label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password"></div>
              <div class="form-field"><label for="new_password">New password (min 8 chars)</label>
                <input id="new_password" type="password" name="new_password" required autocomplete="new-password"></div>
              <div class="form-field"><label for="confirm_password">Confirm new password</label>
                <input id="confirm_password" type="password" name="confirm_password" required autocomplete="new-password"></div>
              <button class="btn btn-primary-custom" type="submit">Change password</button>
            </form>
          </div>

          <div class="admin-card">
            <div class="card-head"><h3>Database</h3></div>
            <dl class="detail-grid settings-grid">
              <div><dt>Server</dt><dd><?= e($dbInfo['version']) ?></dd></div>
              <div><dt>Database</dt><dd><?= e(DB_NAME) ?></dd></div>
              <div><dt>Host</dt><dd><?= e(DB_HOST) ?></dd></div>
            </dl>
            <div class="table-wrap">
              <table class="data-table">
                <thead><tr><th>Table</th><th>Rows</th><th>Size</th></tr></thead>
                <tbody>
                <?php foreach ($dbInfo['tables'] as $t): ?>
                  <tr><td><?= e($t['name']) ?></td><td><?= number_format($t['rows']) ?></td><td><?= round($t['size'] / 1024, 1) ?> KB</td></tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <hr class="sep">
            <h4>Data tools</h4>
            <form method="post" action="<?= e(admin_url()) ?>" onsubmit="return confirm('Permanently delete ALL closed enquiries?');">
              <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
              <input type="hidden" name="action" value="clear_closed">
              <button class="btn btn-danger" type="submit">Clear closed enquiries (<?= $stats['closed'] ?>)</button>
            </form>
          </div>
        </div>

        <div class="admin-card">
          <div class="card-head"><h3>Site links</h3></div>
          <div class="quick-actions">
            <a class="btn btn-ghost" href="<?= e(SITE_URL) ?>/index.php" target="_blank" rel="noopener">Home</a>
            <a class="btn btn-ghost" href="<?= e(SITE_URL) ?>/contact.php" target="_blank" rel="noopener">Contact page</a>
            <a class="btn btn-ghost" href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>
            <a class="btn btn-ghost" href="https://wa.me/<?= e(SITE_WHATSAPP_INTL) ?>" target="_blank" rel="noopener">WhatsApp <?= e(SITE_WHATSAPP) ?></a>
          </div>
        </div>
<?php elseif ($page === 'portfolio'): ?>
        <!-- ============ PORTFOLIO ============ -->
        <div class="admin-card">
          <div class="card-head">
            <h3>Portfolio items</h3>
            <a class="btn btn-primary-custom btn-sm" href="#add-portfolio">Add item</a>
          </div>
          <?php if (empty($portfolioItems)): ?>
            <p class="muted-note">No portfolio items yet. Add your first item below.</p>
          <?php else: ?>
            <div class="table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>#</th><th>Image</th><th>Title</th><th>Category</th><th>Type</th><th>Featured</th><th>Order</th><th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                <?php foreach ($portfolioItems as $item): ?>
                  <tr>
                    <td><?= (int) $item['id'] ?></td>
                    <td>
                      <?php if ($item['image_src'] === 'upload' && !empty($item['image_url'])): ?>
                        <img src="<?= e(SITE_URL . '/' . $item['image_url']) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:6px;">
                      <?php elseif (!empty($item['demo_type'])): ?>
                        <div style="width:48px;height:48px;border-radius:6px;background:var(--border);display:flex;align-items:center;justify-content:center;font-size:0.7rem;color:var(--muted);">
                          <?= strtoupper(substr($item['demo_type'], 0, 3)) ?>
                        </div>
                      <?php else: ?>
                        —
                      <?php endif; ?>
                    </td>
                    <td><?= e($item['title']) ?></td>
                    <td><?= e($item['category'] ?: '—') ?></td>
                    <td><?= e(ucfirst($item['type'])) ?></td>
                    <td>
                      <form method="post" action="<?= e(admin_url()) ?>" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="portfolio_featured">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <label style="display:inline-flex;align-items:center;gap:6px;margin:0;cursor:pointer">
                          <input type="checkbox" name="featured" value="1" <?= $item['featured'] ? 'checked' : '' ?> onchange="this.form.submit()">
                          <span><?= $item['featured'] ? 'Yes' : 'No' ?></span>
                        </label>
                      </form>
                    </td>
                    <td><?= (int) $item['sort_order'] ?></td>
                    <td class="actions">
                      <button class="btn btn-ghost btn-sm" onclick="editItem(<?= (int) $item['id'] ?>, <?= json_encode($item['title']) ?>, <?= json_encode($item['category']) ?>, <?= json_encode($item['description']) ?>, <?= json_encode($item['type']) ?>, <?= json_encode($item['image_src']) ?>, <?= json_encode($item['demo_type']) ?>, <?= (int) $item['featured'] ?>, <?= (int) $item['sort_order'] ?>)">Edit</button>
                      <form method="post" action="<?= e(admin_url()) ?>" style="display:inline" onsubmit="return confirm('Delete portfolio item \"<?= e($item['title']) ?>\"?');">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="portfolio_delete">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>

          <div id="add-portfolio" class="admin-card" style="margin-top:24px">
            <div class="card-head"><h3>Add portfolio item</h3></div>
            <form method="post" action="<?= e(admin_url()) ?>" enctype="multipart/form-data">
              <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
              <input type="hidden" name="action" value="portfolio_add">
              <div class="form-field"><label for="pf_title">Title *</label>
                <input id="pf_title" name="title" required maxlength="120"></div>
              <div class="form-field"><label for="pf_category">Category</label>
                <input id="pf_category" name="category" maxlength="120" placeholder="e.g. Web design · PHP · MySQL"></div>
              <div class="form-field"><label for="pf_description">Description *</label>
                <textarea id="pf_description" name="description" rows="4" required></textarea></div>
              <div class="form-field"><label for="pf_type">Type</label>
                <select id="pf_type" name="type">
                  <option value="web">Web</option>
                  <option value="app">App / Software</option>
                  <option value="ecommerce">E-commerce</option>
                  <option value="other">Other</option>
                </select></div>
              <div class="form-field"><label for="pf_image_src">Image source</label>
                <select id="pf_image_src" name="image_src" onchange="toggleImageUpload(this)">
                  <option value="demo">Built-in demo art</option>
                  <option value="upload">Upload image</option>
                </select></div>
              <div id="pf_demo_type" class="form-field"><label for="pf_demo_type">Demo art style</label>
                <select id="pf_demo_type" name="demo_type">
                  <option value="travel">Travel / Booking</option>
                  <option value="school">School / Management</option>
                  <option value="shop">E-commerce / Retail</option>
                </select></div>
              <div id="pf_upload" class="form-field" style="display:none"><label for="pf_image">Upload image *</label>
                <input id="pf_image" type="file" name="image" accept="image/*"></div>
              <div class="form-field"><label for="pf_sort">Sort order</label>
                <input id="pf_sort" type="number" name="sort_order" value="0" min="0"></div>
              <div class="form-field"><label style="display:flex;align-items:center;gap:8px"><input type="checkbox" name="featured" value="1"> Featured (show on home/pricing)</label></div>
              <button class="btn btn-primary-custom" type="submit">Add item</button>
            </form>
          </div>
        </div>

        <script>
          function editItem(id, title, category, description, type, imageSrc, demoType, featured, sortOrder) {
            const modal = document.createElement('div');
            modal.style.position='fixed'; modal.style.inset='0'; modal.style.background='rgba(0,0,0,0.6)';
            modal.style.zIndex='1000'; modal.style.display='flex'; modal.style.alignItems='center'; modal.style.justifyContent='center';
            modal.innerHTML = '<div style="background:var(--surface-2);border:1px solid var(--border);border-radius:var(--radius);padding:24px;max-width:520px;width:90%;max-height:90vh;overflow-y:auto;color:var(--text);position:relative">' +
              '<button onclick="this.closest(\'div\').remove()" style="position:absolute;top:10px;right:10px;background:none;border:none;color:var(--muted);cursor:pointer">✕</button>' +
              '<h3 style="margin-top:0">Edit portfolio item</h3>' +
              '<form method="post" action="<?= e(admin_url()) ?>" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:12px">' +
              '<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">' +
              '<input type="hidden" name="action" value="portfolio_edit">' +
              '<input type="hidden" name="id" value="' + id + '">' +
              '<label>Title <input name="title" value="' + (title||'') + '" required style="width:100%;margin-top:4px;padding:8px;background:var(--bg-soft);border:1px solid var(--border);border-radius:8px;color:var(--text)"></label>' +
              '<label>Category <input name="category" value="' + (category||'') + '" style="width:100%;margin-top:4px;padding:8px;background:var(--bg-soft);border:1px solid var(--border);border-radius:8px;color:var(--text)"></label>' +
              '<label>Description <textarea name="description" rows="4" required style="width:100%;margin-top:4px;padding:8px;background:var(--bg-soft);border:1px solid var(--border);border-radius:8px;color:var(--text)">' + (description||'') + '</textarea></label>' +
              '<label>Type <select name="type" style="width:100%;margin-top:4px;padding:8px;background:var(--bg-soft);border:1px solid var(--border);border-radius:8px;color:var(--text)">' +
              '<option value="web"' + (type==='web'?'selected':'') + '>Web</option>' +
              '<option value="app"' + (type==='app'?'selected':'') + '>App / Software</option>' +
              '<option value="ecommerce"' + (type==='ecommerce'?'selected':'') + '>E-commerce</option>' +
              '<option value="other"' + (type==='other'?'selected':'') + '>Other</option>' +
              '</select></label>' +
              '<label>Image source <select name="image_src" style="width:100%;margin-top:4px;padding:8px;background:var(--bg-soft);border:1px solid var(--border);border-radius:8px;color:var(--text)" onchange="toggleDemoUpload(this)">' +
              '<option value="demo"' + (imageSrc==='demo'?'selected':'') + '>Built-in demo art</option>' +
              '<option value="upload"' + (imageSrc==='upload'?'selected':'') + '>Upload image</option>' +
              '</select></label>' +
              '<div id="edit_demo_type" style="margin-top:4px"><label>Demo art style <select name="demo_type" style="width:100%;margin-top:4px;padding:8px;background:var(--bg-soft);border:1px solid var(--border);border-radius:8px;color:var(--text)">' +
              '<option value="travel"' + (demoType==='travel'?'selected':'') + '>Travel / Booking</option>' +
              '<option value="school"' + (demoType==='school'?'selected':'') + '>School / Management</option>' +
              '<option value="shop"' + (demoType==='shop'?'selected':'') + '>E-commerce / Retail</option>' +
              '</select></label></div>' +
              '<div id="edit_upload" style="margin-top:4px;display:' + (imageSrc==='upload'?'block':'none') + '"><label>Upload image <input type="file" name="image" accept="image/*" style="margin-top:4px;padding:6px;background:var(--bg-soft);border:1px solid var(--border);border-radius:8px;color:var(--text)"></label></div>' +
              '<label>Sort order <input name="sort_order" type="number" value="' + sortOrder + '" min="0" style="width:100%;margin-top:4px;padding:8px;background:var(--bg-soft);border:1px solid var(--border);border-radius:8px;color:var(--text)"></label>' +
              '<label style="display:flex;align-items:center;gap:8px"><input type="checkbox" name="featured" value="1"' + (featured?'checked':'') + '> Featured</label>' +
              '<button type="submit" style="margin-top:8px;padding:10px 20px;background:var(--gradient);color:#0b1020;border:none;border-radius:8px;font-weight:600;cursor:pointer">Save changes</button>' +
              '</form></div>';
            document.body.appendChild(modal);
          }
          function toggleDemoUpload(sel){ document.getElementById('edit_demo_type').style.display = sel.value==='demo'?'block':'none'; document.getElementById('edit_upload').style.display = sel.value==='upload'?'block':'none'; }
          function toggleImageUpload(sel){ document.getElementById('pf_demo_type').style.display = sel.value==='demo'?'block':'none'; document.getElementById('pf_upload').style.display = sel.value==='upload'?'block':'none'; }
        </script>
<?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>
</body>
</html>
