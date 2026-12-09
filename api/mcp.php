<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

use Core\ApiAuth;
use Core\ApiService;
use Core\McpServer;

ApiAuth::handleCorsPreflight('GET, POST, DELETE, OPTIONS');
$authUser = ApiAuth::authenticate('mcp_enabled');

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($method === 'DELETE') {
    http_response_code(204);
    exit;
}

if ($method === 'GET') {
    ApiAuth::sendJson([
        'status' => 'ok',
        'server' => 'CMSbyPHP MCP Server',
        'transport' => 'streamable-http',
        'protocolVersions' => McpServer::SUPPORTED_PROTOCOL_VERSIONS,
        'user' => $authUser['username'],
        'role' => $authUser['role'],
        'site' => ApiService::getSiteInfo(),
        'tools' => array_map(static fn (array $t): string => (string) $t['name'], McpServer::getToolDefinitions()),
    ], 200);
}

if ($method !== 'POST') {
    ApiAuth::sendError('Method not allowed. Use POST for JSON-RPC 2.0, GET for server info.', 405, 'method_not_allowed');
}

$raw = (string) file_get_contents('php://input');
$decoded = json_decode($raw, true);

if (!is_array($decoded)) {
    ApiAuth::sendJson([
        'jsonrpc' => '2.0',
        'id' => null,
        'error' => [
            'code' => -32700,
            'message' => 'Parse error: expected valid JSON-RPC 2.0 payload.',
        ],
    ], 400);
}

// Distinguish single JSON-RPC object vs batch array of requests
$isBatch = array_is_list($decoded);
if ($isBatch) {
    if ($decoded === []) {
        ApiAuth::sendJson([
            'jsonrpc' => '2.0',
            'id' => null,
            'error' => ['code' => -32600, 'message' => 'Invalid empty batch request.'],
        ], 400);
    }

    $responses = [];
    foreach ($decoded as $item) {
        if (!is_array($item)) {
            $responses[] = [
                'jsonrpc' => '2.0',
                'id' => null,
                'error' => ['code' => -32600, 'message' => 'Invalid JSON-RPC request item.'],
            ];
            continue;
        }
        $res = McpServer::handleRequest($item, $authUser);
        if ($res !== null) {
            $responses[] = $res;
        }
    }

    if ($responses === []) {
        http_response_code(202);
        exit;
    }

    ApiAuth::sendJson($responses, 200);
}

$response = McpServer::handleRequest($decoded, $authUser);
if ($response === null) {
    http_response_code(202);
    exit;
}

ApiAuth::sendJson($response, 200);
