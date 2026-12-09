<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

use Core\ApiAuth;
use Core\ApiService;

ApiAuth::handleCorsPreflight('GET, POST, PUT, PATCH, DELETE, OPTIONS');
$authUser = ApiAuth::authenticate('api_enabled');
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

try {
    if ($method === 'GET') {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
        $slug = isset($_GET['slug']) ? (string) $_GET['slug'] : null;
        $lang = isset($_GET['lang']) ? (string) $_GET['lang'] : null;

        if (($id !== null && $id > 0) || ($slug !== null && trim($slug) !== '')) {
            $entry = ApiService::getPost($id, $slug, $lang);
            ApiAuth::sendJson(['status' => 'success', 'data' => $entry], 200);
        }

        $result = ApiService::listPosts([
            'type' => $_GET['type'] ?? 'post',
            'status' => $_GET['status'] ?? '',
            'category' => $_GET['category'] ?? '',
            'lang' => $_GET['lang'] ?? '',
            'search' => $_GET['search'] ?? '',
            'include_trashed' => !empty($_GET['include_trashed']),
            'limit' => $_GET['limit'] ?? 20,
            'offset' => $_GET['offset'] ?? 0,
        ]);

        ApiAuth::sendJson(['status' => 'success', 'data' => $result], 200);
    }

    if ($method === 'POST') {
        $input = ApiAuth::parseInputBody();
        $created = ApiService::createPost($input, $authUser);
        $created['author'] = $authUser['username'];

        ApiAuth::sendJson([
            'status' => 'success',
            'message' => 'Entry created successfully.',
            'data' => $created,
        ], 201);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $input = ApiAuth::parseInputBody();
        $id = (int) ($input['id'] ?? ($_GET['id'] ?? 0));
        $updated = ApiService::updatePost($id, $input, $authUser);

        ApiAuth::sendJson([
            'status' => 'success',
            'message' => 'Entry updated successfully.',
            'data' => $updated,
        ], 200);
    }

    if ($method === 'DELETE') {
        $input = ApiAuth::parseInputBody();
        $id = (int) ($_GET['id'] ?? ($input['id'] ?? 0));
        $force = !empty($_GET['force']) || !empty($input['force']);
        $deleted = ApiService::deletePost($id, $authUser, $force);

        ApiAuth::sendJson([
            'status' => 'success',
            'data' => $deleted,
        ], 200);
    }

    ApiAuth::sendError('Method not allowed. Supported: GET, POST, PUT, PATCH, DELETE.', 405, 'method_not_allowed');
} catch (\Throwable $e) {
    ApiAuth::sendException($e);
}
