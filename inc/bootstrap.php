<?php
// inc/bootstrap.php - loaded at the top of every page.
// Starts the session, connects to the database and defines the helper functions.

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
date_default_timezone_set('Africa/Kampala');
require_once __DIR__ . '/../db.php';

const APP_NAME   = 'School Transport Management System';
const APP_SHORT  = 'STMS-T';
const CURRENCY   = 'UGX';
const IDLE_LIMIT = 1800;   // log out after 30 minutes of inactivity
const PER_PAGE   = 10;     // rows per page in tables

const ALL_ROLES = ['Administrator', 'Transport Officer', 'Head Teacher', 'Bursar'];
const OPS_VIEW  = ['Administrator', 'Transport Officer', 'Head Teacher'];
const OPS_EDIT  = ['Administrator', 'Transport Officer'];

// Who may view / change what. Edit this one table to change permissions.
const ACCESS = [
    'dashboard'   => ['view' => ALL_ROLES, 'edit' => []],
    'routes'      => ['view' => OPS_VIEW,  'edit' => OPS_EDIT],
    'stops'       => ['view' => OPS_VIEW,  'edit' => OPS_EDIT],
    'vehicles'    => ['view' => OPS_VIEW,  'edit' => OPS_EDIT],
    'assignments' => ['view' => OPS_VIEW,  'edit' => OPS_EDIT],
    'trips'       => ['view' => OPS_VIEW,  'edit' => OPS_EDIT],
    'students'    => ['view' => ALL_ROLES, 'edit' => OPS_EDIT],
    'payments'    => ['view' => ['Administrator', 'Bursar', 'Head Teacher'], 'edit' => ['Administrator', 'Bursar']],
    'terms'       => ['view' => ['Administrator'], 'edit' => ['Administrator']],
    'users'       => ['view' => ['Administrator'], 'edit' => ['Administrator']],
];

// The fee payments table is created automatically the first time any page loads.
if (empty($_SESSION['fee_table_ok'])) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS fee_payments (
            payment_id   INT AUTO_INCREMENT PRIMARY KEY,
            transport_id INT NOT NULL,
            amount_paid  DECIMAL(12,2) NOT NULL,
            payment_date DATE NOT NULL,
            method       ENUM('Cash','Mobile Money','Bank Deposit','Cheque') NOT NULL DEFAULT 'Cash',
            reference_no VARCHAR(60) NULL,
            notes        VARCHAR(200) NULL,
            received_by  INT NULL,
            created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_fp_transport FOREIGN KEY (transport_id) REFERENCES student_transport(transport_id),
            CONSTRAINT fk_fp_user FOREIGN KEY (received_by) REFERENCES users(user_id) ON DELETE SET NULL,
            CONSTRAINT chk_fp_amount CHECK (amount_paid > 0)
        ) ENGINE=InnoDB");
        $_SESSION['fee_table_ok'] = 1;
    } catch (PDOException $ex) {
        // The payments page will report the problem if this table is really missing.
    }
}

// ---------- output and navigation helpers ----------
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function money($n): string
{
    return CURRENCY . ' ' . number_format((float)$n);
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flash_all(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---------- CSRF protection (every POST form carries a hidden token) ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Security check failed. Go back, refresh the page and try again.');
    }
}

// ---------- database helpers (all use prepared statements) ----------
function db_run(string $sql, array $params = []): PDOStatement
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function db_all(string $sql, array $params = []): array
{
    return db_run($sql, $params)->fetchAll();
}

function db_one(string $sql, array $params = []): ?array
{
    $row = db_run($sql, $params)->fetch();
    return $row ?: null;
}

function db_val(string $sql, array $params = [])
{
    return db_run($sql, $params)->fetchColumn();
}

function audit(string $action, string $table, ?string $recordId = null, ?string $details = null): void
{
    global $pdo;
    try {
        $pdo->prepare('INSERT INTO audit_log (user_id, action, table_affected, record_id, details) VALUES (?, ?, ?, ?, ?)')
            ->execute([$_SESSION['user_id'] ?? null, $action, $table, $recordId, $details]);
    } catch (Throwable $ex) {
        // never let logging break a page
    }
}

function current_term(): ?array
{
    static $term = false;
    if ($term === false) {
        $term = db_one('SELECT * FROM terms WHERE is_current = 1 ORDER BY term_id DESC LIMIT 1')
             ?? db_one('SELECT * FROM terms ORDER BY start_date DESC LIMIT 1');
    }
    return $term;
}

// ---------- login and permissions ----------
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'user_id'   => (int)$_SESSION['user_id'],
        'username'  => $_SESSION['username'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role'      => $_SESSION['role'] ?? '',
    ];
}

function can_view(string $module): bool
{
    $u = current_user();
    return $u !== null && in_array($u['role'], ACCESS[$module]['view'] ?? [], true);
}

function can_edit(string $module): bool
{
    $u = current_user();
    return $u !== null && in_array($u['role'], ACCESS[$module]['edit'] ?? [], true);
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect('login.php');
    }
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > IDLE_LIMIT) {
        $_SESSION = [];
        session_destroy();
        session_start();
        flash('error', 'You were logged out after 30 minutes of inactivity.');
        redirect('login.php');
    }
    $_SESSION['last_activity'] = time();
}

function deny(): never
{
    http_response_code(403);
    $pageTitle = 'Access denied';
    $active = '';
    require __DIR__ . '/header.php';
    echo '<div class="card"><h2>Access denied</h2><p>Your role (' . e(current_user()['role'] ?? '') . ') cannot open this page.</p>'
       . '<a class="btn" href="dashboard.php">Back to dashboard</a></div>';
    require __DIR__ . '/footer.php';
    exit;
}

function require_view(string $module): void
{
    require_login();
    if (!can_view($module)) {
        deny();
    }
}

function require_edit(string $module): void
{
    require_login();
    if (!can_edit($module)) {
        deny();
    }
}

// ---------- table helpers: search query string and paging ----------
function qs(array $set = []): string
{
    $q = array_merge($_GET, $set);
    foreach ($q as $k => $v) {
        if ($v === '' || $v === null) {
            unset($q[$k]);
        }
    }
    return '?' . http_build_query($q);
}

function paginate(int $total, int $per = PER_PAGE): array
{
    $pages = max(1, (int)ceil($total / $per));
    $page  = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
    return ['total' => $total, 'per' => $per, 'pages' => $pages, 'page' => $page, 'offset' => ($page - 1) * $per];
}

function pager(array $p): string
{
    $info = '<span class="muted">' . ($p['pages'] > 1 ? 'Page ' . $p['page'] . ' of ' . $p['pages'] . ' &middot; ' : '')
          . $p['total'] . ' record' . ($p['total'] == 1 ? '' : 's') . '</span>';
    if ($p['pages'] <= 1) {
        return '<div class="pager">' . $info . '</div>';
    }
    $link = function (int $n, string $label, bool $current = false) {
        return '<a class="' . ($current ? 'is-current' : '') . '" href="' . e(qs(['page' => $n])) . '">' . $label . '</a>';
    };
    $links = '';
    $links .= $p['page'] > 1 ? $link($p['page'] - 1, '&lsaquo; Prev') : '<span class="disabled">&lsaquo; Prev</span>';
    for ($i = max(1, $p['page'] - 2); $i <= min($p['pages'], $p['page'] + 2); $i++) {
        $links .= $link($i, (string)$i, $i === $p['page']);
    }
    $links .= $p['page'] < $p['pages'] ? $link($p['page'] + 1, 'Next &rsaquo;') : '<span class="disabled">Next &rsaquo;</span>';
    return '<div class="pager">' . $info . '<span class="pager-links">' . $links . '</span></div>';
}

// ---------- icons (inline SVG, no internet needed) ----------
function icon(string $name): string
{
    static $paths = [
        'home'     => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'map'      => '<polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/><line x1="8" y1="2" x2="8" y2="18"/><line x1="16" y1="6" x2="16" y2="22"/>',
        'pin'      => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'truck'    => '<rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'clipboard'=> '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>',
        'card'     => '<rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'link'     => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
        'userplus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'menu'     => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . ($paths[$name] ?? '') . '</svg>';
}

// ---------- simple centred pages without the sidebar (first-time setup) ----------
function plain_head(string $title): void
{
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . e($title) . ' | ' . APP_SHORT . '</title><link rel="stylesheet" href="style.css"></head><body class="plain"><main class="plain-wrap">';
    foreach (flash_all() as $f) {
        echo '<div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    }
}

function plain_foot(): void
{
    echo '</main></body></html>';
}
