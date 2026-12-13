<?php
declare(strict_types=1);

/**
 * Helper URL relatif terhadap root aplikasi
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '/');
}

/**
 * Escape HTML untuk mencegah XSS
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Manajemen CSRF Token
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    if (empty($token) or empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Flash Message (Session)
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash_message'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash_message'])) {
        return null;
    }
    $flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
    return $flash;
}

/**
 * Format Tanggal Indonesia
 */
function format_tanggal_indo(?string $dateString, bool $withTime = false): string
{
    if (empty($dateString)) {
        return '-';
    }
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $ts = strtotime($dateString);
    if ($ts === false) {
        return e($dateString);
    }
    $result = date('d', $ts) . ' ' . ($bulan[(int) date('m', $ts)] ?? '') . ' ' . date('Y', $ts);
    if ($withTime) {
        $result .= ' ' . date('H:i', $ts) . ' WIB';
    }
    return $result;
}

/**
 * Resolusi URL gambar (mendukung URL eksternal maupun path lokal)
 */
function asset_or_url(?string $path, string $fallback = ''): string
{
    if (empty($path)) {
        return $fallback !== '' ? url($fallback) : '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return url($path);
}

/**
 * Cek apakah menu navigasi sedang aktif
 */
function is_active_route(string $needle): bool
{
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    return str_contains($uri, $needle);
}