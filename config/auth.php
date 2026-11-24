<?php
/**
 * Session dan helper autentikasi PMB.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Token CSRF.
 */
if (!function_exists('auth_csrf_token')) {
    function auth_csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }
}

/**
 * Verifikasi CSRF.
 */
if (!function_exists('auth_verify_csrf')) {
    function auth_verify_csrf(): bool
    {
        $submitted = $_POST['csrf_token'] ?? '';

        return is_string($submitted)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $submitted);
    }
}

/**
 * Escape output HTML.
 */
if (!function_exists('auth_escape')) {
    function auth_escape(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Mendapatkan base URL proyek.
 * Mendukung folder utama, mahasiswa, dan admin.
 */

if (!function_exists('auth_project_base')) {
    function auth_project_base(): string
    {
        $script = str_replace(
            '\\',
            '/',
            $_SERVER['SCRIPT_NAME'] ?? '/'
        );

        $dir = rtrim(dirname($script), '/');

        // Hapus bagian folder admin atau mahasiswa,
        // termasuk seluruh subfolder di dalamnya.
        $dir = preg_replace(
            '~/(admin|mahasiswa)(/.*)?$~',
            '',
            $dir
        );

        return $dir === '/' ? '' : $dir;
    }
}


/**
 * Menentukan halaman berdasarkan role.
 */
if (!function_exists('auth_role_home')) {
    function auth_role_home(string $role): string
    {
        $base = auth_project_base();

        if ($role === 'admin') {
            return $base . '/admin/';
        }

        if ($role === 'applicant') {
            return $base . '/mahasiswa/';
        }

        return $base . '/login.php';
    }
}

/**
 * Mengarahkan pengguna yang sudah login.
 */
if (!function_exists('auth_redirect_if_logged_in')) {
    function auth_redirect_if_logged_in(): void
    {
        if (empty($_SESSION['user']['id'])) {
            return;
        }

        $role = $_SESSION['user']['role'] ?? '';

        if (in_array($role, ['admin', 'applicant'], true)) {
            header('Location: ' . auth_role_home($role));
            exit;
        }
    }
}

/**
 * Memastikan pengguna sudah login dan memiliki role tertentu.
 */
if (!function_exists('auth_require_role')) {
    function auth_require_role(string $requiredRole): void
    {
        $user = $_SESSION['user'] ?? null;

        if (
            !is_array($user) ||
            empty($user['id']) ||
            ($user['role'] ?? '') !== $requiredRole
        ) {
            if ($requiredRole === 'admin') {
                $_SESSION['flash_error'] = 'Silakan login menggunakan akun administrator.';
            } else {
                $_SESSION['flash_error'] = 'Silakan login menggunakan akun calon mahasiswa.';
            }

            header('Location: ' . auth_project_base() . '/login.php');
            exit;
        }
    }
}

/**
 * Khusus halaman mahasiswa.
 */
if (!function_exists('auth_require_login')) {
    function auth_require_login(): void
    {
        auth_require_role('applicant');
    }
}

/**
 * Khusus halaman administrator.
 */
if (!function_exists('auth_require_admin')) {
    function auth_require_admin(): void
    {
        auth_require_role('admin');
    }
}