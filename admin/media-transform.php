<?php
declare(strict_types=1);

define('IN_ADMIN', true);
require_once __DIR__ . '/../core/bootstrap.php';

use Core\Auth;
use Core\Database;
use Core\ImageOptimizer;
use Core\ImageTransform;
use Core\ProtectedMedia;
use Core\Security;

header('Content-Type: application/json; charset=utf-8');
@set_time_limit(180);

function mediaTransformError(int $status, string $error, string $message = ''): void
{
    http_response_code($status);
    echo json_encode([
        'ok'      => false,
        'error'   => $error,
        'message' => $message !== '' ? $message : $error,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!Auth::check()) {
    mediaTransformError(401, 'unauthorized', 'Wymagane logowanie.');
}
if (!Auth::can('manage_media') && !Auth::can('manage_pages')) {
    mediaTransformError(403, 'forbidden', 'Brak uprawnień.');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    mediaTransformError(405, 'method', 'Niedozwolona metoda HTTP.');
}

if (!Security::verifyCsrfToken((string) ($_POST['csrf'] ?? ''))) {
    mediaTransformError(419, 'csrf', 'Nieprawidłowy token CSRF.');
}

$mediaId = (int) ($_POST['media_id'] ?? 0);
if ($mediaId <= 0) {
    mediaTransformError(400, 'missing', 'Nieprawidłowy identyfikator pliku.');
}

$db = Database::getConnection();
$stmt = $db->prepare("SELECT * FROM media WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $mediaId]);
$media = $stmt->fetch(\PDO::FETCH_ASSOC);

if (!$media) {
    mediaTransformError(404, 'missing', 'Plik nie został znaleziony w bibliotece.');
}

$baseDir = dirname(__DIR__);
$relPath = '/' . ltrim((string) $media['filepath'], '/');
$source = $baseDir . $relPath;
if (!is_file($source)) {
    mediaTransformError(404, 'missing', 'Plik fizyczny nie istnieje na dysku.');
}

$mode = (string) ($_POST['mode'] ?? 'overwrite');
if (!in_array($mode, ['overwrite', 'copy'], true)) {
    mediaTransformError(400, 'invalid', 'Nieprawidłowy tryb zapisu.');
}

$crop = null;
if (isset($_POST['crop']) && is_array($_POST['crop'])) {
    $crop = [
        'x'      => (float) ($_POST['crop']['x'] ?? 0),
        'y'      => (float) ($_POST['crop']['y'] ?? 0),
        'width'  => (float) ($_POST['crop']['width'] ?? 0),
        'height' => (float) ($_POST['crop']['height'] ?? 0),
    ];
}

$info = @getimagesize($source);
$sourceMime = is_array($info) ? strtolower((string) ($info['mime'] ?? '')) : strtolower((string) ($media['mime_type'] ?? ''));

$options = [
    'rotate'     => (int) ($_POST['rotate'] ?? 0),
    'flip_x'     => !empty($_POST['flip_x']),
    'flip_y'     => !empty($_POST['flip_y']),
    'crop'       => $crop,
    'max_width'  => max(0, (int) ($_POST['max_width'] ?? 0)),
    'max_height' => max(0, (int) ($_POST['max_height'] ?? 0)),
    'quality'    => max(1, min(100, (int) ($_POST['quality'] ?? 90))),
    'format'     => $sourceMime,
];

$result = ImageTransform::render($source, $options);
if (empty($result['ok']) || empty($result['tmp'])) {
    $error = (string) ($result['error'] ?? 'failed');
    $status = match ($error) {
        'missing', 'invalid' => 400,
        'unsupported' => 503,
        default => 500,
    };
    mediaTransformError($status, $error, 'Nie udało się przetworzyć obrazu po stronie serwera.');
}

$tmp = (string) $result['tmp'];
$mime = (string) ($result['mime'] ?? $sourceMime);
$isPrivate = !empty($media['is_private']);

if ($mode === 'overwrite') {
    if (!@rename($tmp, $source)) {
        if (!@copy($tmp, $source)) {
            @unlink($tmp);
            mediaTransformError(500, 'save_failed', 'Nie udało się zapisać zmodyfikowanego pliku.');
        }
        @unlink($tmp);
    }
    @chmod($source, 0664);

    $newSize = (int) (@filesize($source) ?: 0);
    $webpPath = $media['webp_path'] ?? null;

    // Regenerate WebP counterpart for public images when WebP optimization is active
    if (!$isPrivate && class_exists(ImageOptimizer::class) && ImageOptimizer::isEnabled() && ImageOptimizer::isSupported()) {
        $converted = ImageOptimizer::convertToWebp($source);
        if ($converted !== null) {
            $webpPath = '/uploads/' . basename($converted);
        }
    }

    $upd = $db->prepare("UPDATE media SET file_size = :s, mime_type = :m, webp_path = :w WHERE id = :id");
    $upd->execute([
        ':s'  => $newSize,
        ':m'  => $mime,
        ':w'  => $webpPath,
        ':id' => $mediaId,
    ]);

    $mtime = (int) (@filemtime($source) ?: time());
    $url = ProtectedMedia::getAccessUrl($media);
    $sep = str_contains($url, '?') ? '&' : '?';

    echo json_encode([
        'ok'       => true,
        'id'       => $mediaId,
        'filename' => (string) $media['filename'],
        'url'      => $url . $sep . 'v=' . $mtime,
        'mtime'    => $mtime,
        'size'     => $newSize,
        'width'    => (int) ($result['width'] ?? 0),
        'height'   => (int) ($result['height'] ?? 0),
        'backend'  => (string) ($result['backend'] ?? 'gd'),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Mode: copy — preserve original filename with "-edited" suffix
$targetDir = dirname($source);
$origFilename = (string) $media['filename'];
$baseName = pathinfo($origFilename, PATHINFO_FILENAME);
$ext = strtolower(pathinfo($origFilename, PATHINFO_EXTENSION) ?: pathinfo($source, PATHINFO_EXTENSION) ?: 'jpg');

$candidate = $baseName . '-edited.' . $ext;
$counter = 1;
while (file_exists($targetDir . '/' . $candidate)) {
    $candidate = $baseName . '-edited-' . $counter . '.' . $ext;
    $counter++;
}

$destPath = $targetDir . '/' . $candidate;
if (!@rename($tmp, $destPath)) {
    if (!@copy($tmp, $destPath)) {
        @unlink($tmp);
        mediaTransformError(500, 'save_failed', 'Nie udało się utworzyć kopii pliku.');
    }
    @unlink($tmp);
}
@chmod($destPath, 0664);

$newSize = (int) (@filesize($destPath) ?: 0);
$storagePath = $isPrivate
    ? ('/' . ProtectedMedia::PROTECTED_DIR . '/' . $candidate)
    : ('/uploads/' . $candidate);

$webpPath = null;
if (!$isPrivate && class_exists(ImageOptimizer::class) && ImageOptimizer::isEnabled() && ImageOptimizer::isSupported()) {
    $converted = ImageOptimizer::convertToWebp($destPath);
    if ($converted !== null) {
        $webpPath = '/uploads/' . basename($converted);
    }
}

$uploaderId = Auth::id();
if ($uploaderId <= 0) {
    $uploaderId = null;
}

$ins = $db->prepare("
    INSERT INTO media (filename, filepath, mime_type, file_size, webp_path, is_private, password_hash, access_token, user_id)
    VALUES (:f, :p, :m, :s, :w, :ip, :ph, :at, :u)
");
$ins->execute([
    ':f'  => $candidate,
    ':p'  => $storagePath,
    ':m'  => $mime,
    ':s'  => $newSize,
    ':w'  => $webpPath,
    ':ip' => $isPrivate ? 1 : 0,
    ':ph' => $isPrivate ? ($media['password_hash'] ?? null) : null,
    ':at' => $isPrivate ? bin2hex(random_bytes(16)) : null,
    ':u'  => $uploaderId,
]);

$newId = (int) $db->lastInsertId();
$newRecord = [
    'id'         => $newId,
    'filename'   => $candidate,
    'filepath'   => $storagePath,
    'is_private' => $isPrivate ? 1 : 0,
];
$mtime = (int) (@filemtime($destPath) ?: time());
$url = ProtectedMedia::getAccessUrl($newRecord);
$sep = str_contains($url, '?') ? '&' : '?';

echo json_encode([
    'ok'       => true,
    'id'       => $newId,
    'filename' => $candidate,
    'url'      => $url . $sep . 'v=' . $mtime,
    'mtime'    => $mtime,
    'size'     => $newSize,
    'width'    => (int) ($result['width'] ?? 0),
    'height'   => (int) ($result['height'] ?? 0),
    'backend'  => (string) ($result['backend'] ?? 'gd'),
], JSON_UNESCAPED_UNICODE);
exit;
