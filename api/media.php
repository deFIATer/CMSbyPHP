<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

use Core\ApiAuth;
use Core\ApiService;
use Core\MediaUploader;

ApiAuth::handleCorsPreflight('GET, POST, DELETE, OPTIONS');
$authUser = ApiAuth::authenticate('api_enabled');
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

try {
    if ($method === 'GET') {
        $result = ApiService::listMedia([
            'search' => $_GET['search'] ?? '',
            'mime_prefix' => $_GET['mime_prefix'] ?? '',
            'limit' => $_GET['limit'] ?? 24,
            'offset' => $_GET['offset'] ?? 0,
        ]);
        ApiAuth::sendJson(['status' => 'success', 'data' => $result], 200);
    }

    if ($method === 'POST') {
        ApiAuth::requireCapability($authUser, 'manage_pages');

        if (!empty($_FILES['file'])) {
            $uploaded = MediaUploader::storeUploadedFile($_FILES['file'], (int) $authUser['id'], [
                'is_private' => !empty($_POST['is_private']) && $_POST['is_private'] !== '0',
                'password'   => (string) ($_POST['password'] ?? ''),
                'alt_text'   => (string) ($_POST['alt_text'] ?? ''),
                'caption'    => (string) ($_POST['caption'] ?? ''),
            ]);
            ApiAuth::sendJson(['status' => 'success', 'data' => $uploaded], 201);
        }

        $input = ApiAuth::parseInputBody();
        $filename = trim((string) ($input['filename'] ?? ''));
        $base64 = (string) ($input['content_base64'] ?? '');
        if ($filename === '' || trim($base64) === '') {
            throw new \InvalidArgumentException('Provide either multipart "file" upload or JSON "filename" + "content_base64".', 422);
        }

        $uploaded = MediaUploader::storeFromBase64($filename, $base64, (int) $authUser['id'], [
            'is_private' => !empty($input['is_private']),
            'password'   => (string) ($input['password'] ?? ''),
            'alt_text'   => (string) ($input['alt_text'] ?? ''),
            'caption'    => (string) ($input['caption'] ?? ''),
        ]);

        ApiAuth::sendJson(['status' => 'success', 'data' => $uploaded], 201);
    }

    if ($method === 'DELETE') {
        $input = ApiAuth::parseInputBody();
        $id = (int) ($_GET['id'] ?? ($input['id'] ?? 0));
        $deleted = ApiService::deleteMedia($id, $authUser);
        ApiAuth::sendJson(['status' => 'success', 'data' => $deleted], 200);
    }

    ApiAuth::sendError('Method not allowed. Supported: GET, POST, DELETE.', 405, 'method_not_allowed');
} catch (\Throwable $e) {
    ApiAuth::sendException($e);
}
