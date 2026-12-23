<?php

declare(strict_types=1);

require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/src/db.php';
require_once __DIR__ . '/src/auth.php';
require_once __DIR__ . '/src/ua.php';
require_once __DIR__ . '/src/links.php';

$config = load_config();
start_secure_session($config);

// Basic security headers for PHP built-in server & non-Apache environments
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Resolve normalized request route relative to base_path()
$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$path = (string) (parse_url($requestUri, PHP_URL_PATH) ?: '/');
$base = base_path();
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}
$route = trim($path, '/');
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

// Allow PHP built-in server (`php -S`) to serve static assets cleanly
if (PHP_SAPI === 'cli-server' && str_starts_with($route, 'assets/')) {
    $assetPath = realpath(__DIR__ . '/' . $route);
    $assetsDir = realpath(__DIR__ . '/assets');
    if ($assetPath !== false && $assetsDir !== false && str_starts_with($assetPath, $assetsDir) && is_file($assetPath)) {
        return false;
    }
}

// Block direct access to internal paths when running on PHP built-in server
if (
    preg_match('#^(src|views)(/|$)#i', $route)
    || preg_match('#^(\.git|\.env|config(\.example)?\.php|schema\.mysql\.sql)#i', $route)
    || preg_match('#\.(db|db-wal|db-shm|sqlite|sqlite3|sql|log)$#i', $route)
) {
    render_view('error', [
        'title' => '403 — Erişim Engellendi',
        'code' => 403,
        'message' => 'Bu kaynağa erişim izniniz yok.',
        'user' => null,
        'route' => $route,
        'config' => $config,
    ], 403);
}

try {
    $pdo = get_db($config);
} catch (Throwable $e) {
    error_log('[phplink] DB connection error: ' . $e->getMessage());
    render_view('error', [
        'title' => '500 — Veritabanı Hatası',
        'code' => 500,
        'message' => 'Veritabanı bağlantısı kurulamadı. Lütfen config.php ayarlarını kontrol edin.',
        'user' => null,
        'route' => $route,
        'config' => $config,
    ], 500);
}

$user = current_user($pdo);
$origin = full_origin($config);

// Central CSRF guard for all POST routes
if ($method === 'POST') {
    $submittedToken = isset($_POST['_csrf']) && is_string($_POST['_csrf']) ? $_POST['_csrf'] : null;
    if (!verify_csrf($submittedToken)) {
        render_view('error', [
            'title' => '403 — Geçersiz Güvenlik Anahtarı',
            'code' => 403,
            'message' => 'CSRF doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.',
            'user' => $user,
            'route' => $route,
            'config' => $config,
        ], 403);
    }
}

// 1. Home: GET / and POST /
if ($route === '') {
    $error = null;
    $result = null;

    if ($method === 'POST') {
        $res = create_short_link($pdo, (string) ($_POST['url'] ?? ''), $user['id'] ?? null);
        if (!empty($res['error'])) {
            $error = $res['error'];
        } else {
            $result = $origin . '/' . $res['data']['short_code'];
        }
    }

    render_view('home', [
        'title' => 'phplink — URL Kısaltıcı ve Analitik',
        'user' => $user,
        'route' => $route,
        'config' => $config,
        'error' => $error,
        'result' => $result,
    ]);
}

// 2. Login: GET /login and POST /login
if ($route === 'login') {
    if ($user !== null) {
        redirect_to(app_url('/dashboard'));
    }

    $error = null;
    $emailValue = '';

    if ($method === 'POST') {
        $emailValue = trim((string) ($_POST['email'] ?? ''));
        $res = login_user($pdo, $emailValue, (string) ($_POST['password'] ?? ''));
        if (!empty($res['error'])) {
            $error = $res['error'];
        } else {
            redirect_to(app_url('/dashboard'));
        }
    }

    render_view('login', [
        'title' => 'Giriş Yap — phplink',
        'user' => null,
        'route' => $route,
        'config' => $config,
        'error' => $error,
        'emailValue' => $emailValue,
        'notice' => flash_get('notice'),
    ]);
}

// 3. Register: GET /register and POST /register
if ($route === 'register') {
    if ($user !== null) {
        redirect_to(app_url('/dashboard'));
    }

    $error = null;
    $emailValue = '';

    if ($method === 'POST') {
        $emailValue = trim((string) ($_POST['email'] ?? ''));
        $res = register_user($pdo, $emailValue, (string) ($_POST['password'] ?? ''));
        if (!empty($res['error'])) {
            $error = $res['error'];
        } else {
            flash_set('notice', 'Kayıt tamamlandı. Şimdi oturum açabilirsiniz.');
            redirect_to(app_url('/login'));
        }
    }

    render_view('register', [
        'title' => 'Kayıt Ol — phplink',
        'user' => null,
        'route' => $route,
        'config' => $config,
        'error' => $error,
        'emailValue' => $emailValue,
    ]);
}

// 4. Logout: POST /logout
if ($route === 'logout') {
    if ($method !== 'POST') {
        redirect_to(app_url('/'));
    }
    logout_user();
    redirect_to(app_url('/'));
}

// 5. Dashboard: GET /dashboard and POST /dashboard (create / delete)
if ($route === 'dashboard') {
    if ($user === null) {
        redirect_to(app_url('/login'));
    }

    $error = flash_get('error');
    $success = flash_get('success');

    if ($method === 'POST') {
        $action = (string) ($_POST['action'] ?? 'create');

        if ($action === 'delete') {
            $linkId = trim((string) ($_POST['link_id'] ?? ''));
            $res = delete_user_link($pdo, $linkId, (string) $user['id']);
            if (!empty($res['error'])) {
                $status = (int) ($res['status'] ?? 400);
                if ($status === 403) {
                    render_view('error', [
                        'title' => '403 — Yetkisiz İşlem',
                        'code' => 403,
                        'message' => $res['error'],
                        'user' => $user,
                        'route' => $route,
                        'config' => $config,
                    ], 403);
                }
                flash_set('error', $res['error']);
            } else {
                flash_set('success', 'Bağlantı ve ilişkili analitik kayıtları silindi.');
            }
            redirect_to(app_url('/dashboard'));
        } else {
            $res = create_short_link($pdo, (string) ($_POST['url'] ?? ''), (string) $user['id']);
            if (!empty($res['error'])) {
                flash_set('error', $res['error']);
            } else {
                flash_set('success', 'Bağlantı oluşturuldu: /' . $res['data']['short_code']);
            }
            redirect_to(app_url('/dashboard'));
        }
    }

    $links = get_user_links($pdo, (string) $user['id']);
    $analytics = get_user_analytics($pdo, (string) $user['id']);

    $metrics = [
        'os' => [],
        'browser' => [],
        'device' => [],
        'country' => [],
    ];
    $clicksByLink = [];

    foreach ($analytics as $row) {
        $linkId = (string) $row['link_id'];
        $clicksByLink[$linkId] = ($clicksByLink[$linkId] ?? 0) + 1;

        $osKey = trim(((string) ($row['os'] ?? 'Diğer')) . ' ' . ((string) ($row['os_version'] ?? '')));
        $metrics['os'][$osKey] = ($metrics['os'][$osKey] ?? 0) + 1;

        $browserKey = trim(((string) ($row['browser'] ?? 'Diğer')) . ' ' . ((string) ($row['browser_version'] ?? '')));
        $metrics['browser'][$browserKey] = ($metrics['browser'][$browserKey] ?? 0) + 1;

        $deviceKey = (string) ($row['device_type'] ?? 'Bilinmiyor');
        $metrics['device'][$deviceKey] = ($metrics['device'][$deviceKey] ?? 0) + 1;

        $countryRaw = trim((string) ($row['country'] ?? ''));
        if (preg_match('/^[a-zA-Z]{2}$/', $countryRaw)) {
            $code = strtolower($countryRaw);
            $metrics['country'][$code] = ($metrics['country'][$code] ?? 0) + 1;
        }
    }

    arsort($metrics['os']);
    arsort($metrics['browser']);
    arsort($metrics['device']);
    arsort($metrics['country']);

    $topDevice = count($metrics['device']) > 0 ? (string) array_key_first($metrics['device']) : '—';
    $topBrowser = count($metrics['browser']) > 0 ? (string) array_key_first($metrics['browser']) : '—';

    render_view('dashboard', [
        'title' => 'Dashboard — phplink',
        'user' => $user,
        'route' => $route,
        'config' => $config,
        'origin' => $origin,
        'links' => $links,
        'analytics' => $analytics,
        'clicksByLink' => $clicksByLink,
        'metrics' => $metrics,
        'topDevice' => $topDevice,
        'topBrowser' => $topBrowser,
        'error' => $error,
        'success' => $success,
    ]);
}

// 6. Dynamic short code redirect: GET /<short_code>
if ($method === 'GET' && preg_match('/^[A-Za-z0-9]{4,32}$/', $route)) {
    $link = get_link_by_code($pdo, $route);
    if ($link !== null && is_valid_http_url((string) $link['original_url'])) {
        if (!is_prefetch_request()) {
            $analyticsData = extract_request_analytics($config);
            record_click($pdo, (string) $link['id'], $analyticsData);
        }
        redirect_to((string) $link['original_url'], 302);
    }
}

// 7. 404 Not Found
render_view('error', [
    'title' => '404 — Sayfa Bulunamadı',
    'code' => 404,
    'message' => 'Aradığınız kısa bağlantı veya sayfa bulunamadı.',
    'user' => $user,
    'route' => $route,
    'config' => $config,
], 404);
