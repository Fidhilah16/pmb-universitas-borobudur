<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

auth_require_admin();

$documentId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT file_name, file_path, file_extension
    FROM application_documents
    WHERE id = :id
    LIMIT 1
");
$stmt->execute(['id' => $documentId]);
$document = $stmt->fetch();

if (!$document) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}

// File hanya boleh berasal dari uploads/dokumen.
$relativePath = str_replace('\\', '/', trim($document['file_path']));

if (
    str_starts_with($relativePath, '/') ||
    preg_match('/^[A-Za-z]:/', $relativePath) ||
    str_contains($relativePath, '..') ||
    !str_starts_with($relativePath, 'uploads/dokumen/')
) {
    http_response_code(403);
    exit('Lokasi dokumen tidak diizinkan.');
}

$projectRoot = realpath(__DIR__ . '/../..');
$uploadDirectory = realpath($projectRoot . '/uploads/dokumen');
$filePath = realpath($projectRoot . '/' . $relativePath);

if (
    !$projectRoot ||
    !$uploadDirectory ||
    !$filePath ||
    !is_file($filePath) ||
    !str_starts_with($filePath, $uploadDirectory . DIRECTORY_SEPARATOR)
) {
    http_response_code(404);
    exit('File tidak ditemukan atau lokasi file tidak valid.');
}

$extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];

if (!in_array($extension, $allowedExtensions, true)) {
    http_response_code(403);
    exit('Jenis file tidak diizinkan.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($filePath);

$allowedMimeTypes = [
    'pdf' => ['application/pdf'],
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png' => ['image/png'],
];

if (!in_array($mimeType, $allowedMimeTypes[$extension], true)) {
    http_response_code(403);
    exit('Tipe file tidak sesuai dengan ekstensi.');
}

$downloadName = basename($document['file_name']);

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($filePath));
header('Content-Disposition: inline; filename="' .
    str_replace('"', '', $downloadName) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');

readfile($filePath);
exit;