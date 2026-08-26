<?php
/**
 * Single entry point every page includes first. Boots config, autoloading,
 * the session, and a handful of small helpers shared across all pages.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Auto-detects the URL prefix MediLink is actually being served under, so
 * the same codebase works whether the docroot IS the project (e.g. `php -S
 * localhost:8000` from inside MediLink/) or the project sits in a
 * subdirectory of the docroot (e.g. XAMPP's htdocs/MediLink/, reached as
 * http://localhost/MediLink/...). Root-absolute hrefs like "/login.php"
 * only work in the first case; every internal link goes through url()
 * below instead so both deployments resolve correctly.
 */
if (!defined('BASE_URL')) {
    if (isset($_SERVER['SCRIPT_NAME'], $_SERVER['SCRIPT_FILENAME'])) {
        $scriptUrlDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $scriptFileDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME']));
        $projectRoot = str_replace('\\', '/', BASE_PATH);

        // How many directories deep is the current script relative to the
        // project root (0 for index.php, 1 for patient/dashboard.php, ...)?
        $relative = trim(str_replace($projectRoot, '', $scriptFileDir), '/');
        $depth = $relative === '' ? 0 : substr_count($relative, '/') + 1;

        $urlParts = explode('/', $scriptUrlDir);
        if ($depth > 0) {
            $urlParts = array_slice($urlParts, 0, count($urlParts) - $depth);
        }
        define('BASE_URL', rtrim(implode('/', $urlParts), '/'));
    } else {
        define('BASE_URL', '');
    }
}

/** @return array<string,mixed>|null */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        redirect('/login.php');
    }
}

function require_role(string $role): void
{
    require_login();
    if (current_user()['role'] !== $role) {
        http_response_code(403);
        die('Forbidden: this page requires the "' . htmlspecialchars($role) . '" role.');
    }
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function url(string $path): string
{
    return BASE_URL . $path;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function flash(string $key, ?string $message = null)
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(400);
        die('Invalid or expired form submission (CSRF check failed). Go back and try again.');
    }
}
