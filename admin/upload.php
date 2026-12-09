<?php
declare(strict_types=1);

define('IN_ADMIN', true);
require_once __DIR__ . '/../core/bootstrap.php';

use Core\Auth;
use Core\MediaUploader;

header('Content-Type: application/json; charset=utf-8');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No file uploaded']);
    exit;
}

try {
    $result = MediaUploader::storeUploadedFile($_FILES['file'], Auth::id(), [
        'is_private' => (!empty($_POST['is_private']) && $_POST['is_private'] === '1'),
        'password'   => (string) ($_POST['password'] ?? ''),
        'alt_text'   => (string) ($_POST['alt_text'] ?? ''),
        'caption'    => (string) ($_POST['caption'] ?? ''),
    ]);

    echo json_encode([
        'id'         => $result['id'],
        'filename'   => $result['filename'],
        'location'   => $result['location'],
        'url'        => $result['url'],
        'is_private' => $result['is_private'],
    ]);
} catch (\RuntimeException $e) {
    $code = $e->getCode();
    http_response_code(($code >= 400 && $code < 600) ? $code : 400);
    echo json_encode(['error' => $e->getMessage()]);
}
