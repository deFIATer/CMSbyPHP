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
        $resource = strtolower(trim((string) ($_GET['resource'] ?? 'categories')));
        if ($resource === 'tags') {
            ApiAuth::sendJson(['status' => 'success', 'data' => ApiService::listTags()], 200);
        }

        ApiAuth::sendJson([
            'status' => 'success',
            'data' => [
                'categories' => ApiService::listCategories(),
                'tags' => ApiService::listTags(),
            ],
        ], 200);
    }

    if ($method === 'POST') {
        $input = ApiAuth::parseInputBody();
        unset($input['id']);
        $saved = ApiService::saveCategory($input, $authUser);
        ApiAuth::sendJson(['status' => 'success', 'message' => 'Category created.', 'data' => $saved], 201);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $input = ApiAuth::parseInputBody();
        $id = (int) ($input['id'] ?? ($_GET['id'] ?? 0));
        if ($id <= 0) {
            throw new \InvalidArgumentException('Valid category "id" is required.', 422);
        }
        $input['id'] = $id;
        $saved = ApiService::saveCategory($input, $authUser);
        ApiAuth::sendJson(['status' => 'success', 'message' => 'Category updated.', 'data' => $saved], 200);
    }

    if ($method === 'DELETE') {
        $input = ApiAuth::parseInputBody();
        $id = (int) ($_GET['id'] ?? ($input['id'] ?? 0));
        $deleted = ApiService::deleteCategory($id, $authUser);
        ApiAuth::sendJson(['status' => 'success', 'data' => $deleted], 200);
    }

    ApiAuth::sendError('Method not allowed. Supported: GET, POST, PUT, PATCH, DELETE.', 405, 'method_not_allowed');
} catch (\Throwable $e) {
    ApiAuth::sendException($e);
}
