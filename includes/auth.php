<?php
/**
 * KLOP — Session, CSRF, flash messages and role-based access control.
 *
 * Roles (NAVEGACAO.md):
 *   owner     → Dashboard, Estoque, Cadastro de Produto, Gestão da Loja (categorias + equipe)
 *   manager   → Dashboard, Estoque, Cadastro de Produto, Gestão da Loja (somente categorias)
 *   attendant → Estoque (apenas + / -)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

const ROLE_LABELS = [
    'owner'     => 'Proprietário',
    'manager'   => 'Gerente',
    'attendant' => 'Atendente',
];

/** Inactivity limit for authenticated sessions (seconds). */
const SESSION_IDLE_TIMEOUT = 7200;

// =====================================================================
// SESSION
// =====================================================================

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    session_name('KLOPSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

start_secure_session();
send_security_headers();

// =====================================================================
// HELPERS
// =====================================================================

/** Escapes any value for safe HTML output. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function role_label(string $role): string
{
    return ROLE_LABELS[$role] ?? 'Usuário';
}

/** Two-letter initials used by the user avatar (e.g. "Ana Silva" → "AS"). */
function user_initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (!$parts) {
        return '?';
    }
    $first = mb_substr($parts[0], 0, 1, 'UTF-8');
    $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1, 'UTF-8') : '';

    return mb_strtoupper($first . $last, 'UTF-8');
}

function home_path_for_role(string $role): string
{
    return $role === 'attendant' ? 'products.php' : 'dashboard.php';
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

// =====================================================================
// CSRF
// =====================================================================

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '" />';
}

function verify_csrf(): bool
{
    $sent = $_POST['_csrf_token'] ?? '';
    $stored = $_SESSION['_csrf_token'] ?? '';

    return is_string($sent) && is_string($stored) && $stored !== '' && hash_equals($stored, $sent);
}

// =====================================================================
// FLASH MESSAGES (Post-Redirect-Get)
// =====================================================================

/** Queues a one-time message. $type: success | error | info */
function flash(string $type, string $message): void
{
    $_SESSION['_flash']['messages'][] = ['type' => $type, 'message' => $message];
}

/** Returns and clears all queued messages. */
function get_flash_messages(): array
{
    $messages = $_SESSION['_flash']['messages'] ?? [];
    unset($_SESSION['_flash']['messages']);

    return is_array($messages) ? $messages : [];
}

/** Stores arbitrary one-time data (e.g. old input and field errors). */
function flash_set(string $key, mixed $value): void
{
    $_SESSION['_flash']['data'][$key] = $value;
}

function flash_get(string $key, mixed $default = null): mixed
{
    $value = $_SESSION['_flash']['data'][$key] ?? $default;
    unset($_SESSION['_flash']['data'][$key]);

    return $value;
}

// =====================================================================
// AUTHENTICATION
// =====================================================================

function is_authenticated(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['store_id']);
}

/** Saves the authenticated user + store data in the session. */
function store_user_in_session(array $row): void
{
    $_SESSION['user_id']    = (int) $row['id'];
    $_SESSION['user_name']  = (string) $row['name'];
    $_SESSION['user_email'] = (string) $row['email'];
    $_SESSION['user_role']  = (string) $row['role'];
    $_SESSION['store_id']   = (int) $row['store_id'];
    $_SESSION['store_name'] = (string) $row['store_name'];
}

/** Called right after a successful password_verify(). */
function login_user(array $row): void
{
    session_regenerate_id(true);
    unset($_SESSION['_csrf_token']); // new token for the authenticated session
    store_user_in_session($row);
    $_SESSION['last_activity'] = time();
}

/** Destroys the session data and the session cookie. */
function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/** Ends the current session and sends the user to the login page with a message. */
function force_logout(string $type, string $message): never
{
    logout_user();
    start_secure_session();
    session_regenerate_id(true);
    flash($type, $message);
    redirect('login.php');
}

function current_user(): ?array
{
    if (!is_authenticated()) {
        return null;
    }

    return [
        'user_id'    => (int) $_SESSION['user_id'],
        'user_name'  => (string) $_SESSION['user_name'],
        'user_email' => (string) $_SESSION['user_email'],
        'user_role'  => (string) $_SESSION['user_role'],
        'store_id'   => (int) $_SESSION['store_id'],
        'store_name' => (string) $_SESSION['store_name'],
    ];
}

/**
 * Blocks anonymous access. Also re-validates the user in the database on every
 * request, so removed members lose access immediately and role changes apply.
 */
function require_auth(): array
{
    if (!is_authenticated()) {
        flash('info', 'Faça login para acessar o painel da sua loja.');
        redirect('login.php');
    }

    $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);
    if ($lastActivity > 0 && (time() - $lastActivity) > SESSION_IDLE_TIMEOUT) {
        force_logout('info', 'Sua sessão expirou por inatividade. Entre novamente.');
    }

    $stmt = db()->prepare(
        'SELECT u.id, u.name, u.email, u.role, u.store_id, s.name AS store_name
           FROM users u
           INNER JOIN stores s ON s.id = u.store_id
          WHERE u.id = :id
          LIMIT 1'
    );
    $stmt->execute([':id' => (int) $_SESSION['user_id']]);
    $row = $stmt->fetch();

    if ($row === false) {
        force_logout('error', 'Seu acesso foi removido. Fale com o proprietário da loja.');
    }

    store_user_in_session($row);
    $_SESSION['last_activity'] = time();

    // Private pages must never be served from the browser cache after logout
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }

    return current_user();
}

/** Restricts a page to the given roles (owner | manager | attendant). */
function require_role(array $allowedRoles): array
{
    $user = require_auth();

    if (!in_array($user['user_role'], $allowedRoles, true)) {
        flash('error', 'Você não tem permissão para acessar esta página.');
        redirect(home_path_for_role($user['user_role']));
    }

    return $user;
}

/** Keeps authenticated users away from the login page. */
function redirect_if_authenticated(): void
{
    if (is_authenticated()) {
        redirect(home_path_for_role((string) $_SESSION['user_role']));
    }
}

function user_can(string $permission, ?array $user = null): bool
{
    $user ??= current_user();
    if ($user === null) {
        return false;
    }

    $permissions = [
        'view_dashboard'  => ['owner', 'manager'],
        'create_product'  => ['owner', 'manager'],
        'view_settings'   => ['owner', 'manager'],
        'manage_category' => ['owner', 'manager'],
        'manage_team'     => ['owner'],
    ];

    return in_array($user['user_role'], $permissions[$permission] ?? [], true);
}
