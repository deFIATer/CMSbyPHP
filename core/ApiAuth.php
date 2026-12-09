<?php
declare(strict_types=1);

namespace Core;

/**
 * Class ApiAuth
 * Shared Bearer-token authentication, RBAC and JSON response helpers for REST API and MCP endpoints.
 */
final class ApiAuth
{
    /**
     * Sends CORS headers and terminates cleanly on HTTP OPTIONS preflight.
     */
    public static function handleCorsPreflight(string $methods = 'GET, POST, PUT, PATCH, DELETE, OPTIONS'): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: ' . $methods);
        header('Access-Control-Allow-Headers: Authorization, Content-Type, X-API-Key, Mcp-Session-Id, Accept');
        header('Access-Control-Expose-Headers: Mcp-Session-Id');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    /**
     * Extracts a Bearer token (or X-API-Key fallback) from incoming HTTP headers across Apache/CGI/Nginx.
     */
    public static function extractToken(): ?string
    {
        $candidates = [];

        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $key => $val) {
                    $lower = strtolower((string) $key);
                    if ($lower === 'authorization' || $lower === 'x-api-key') {
                        $candidates[] = ($lower === 'x-api-key' ? 'Bearer ' : '') . (string) $val;
                    }
                }
            }
        }

        foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION', 'HTTP_X_API_KEY'] as $serverKey) {
            if (!empty($_SERVER[$serverKey])) {
                $val = (string) $_SERVER[$serverKey];
                $candidates[] = ($serverKey === 'HTTP_X_API_KEY' && stripos($val, 'Bearer ') !== 0)
                    ? ('Bearer ' . $val)
                    : $val;
            }
        }

        foreach ($candidates as $raw) {
            $raw = trim($raw);
            if (preg_match('/^Bearer\s+(\S+)$/i', $raw, $m)) {
                return $m[1];
            }
        }

        return null;
    }

    /**
     * Validates an API/MCP Bearer token against the users table.
     * Returns the user row on success, or sends a JSON error and exits if $haltOnError is true.
     */
    public static function authenticate(string $featureFlag = 'api_enabled', bool $haltOnError = true): ?array
    {
        if ($featureFlag !== '' && Router::getOption($featureFlag, '1') !== '1') {
            if ($haltOnError) {
                self::sendError('This API endpoint is disabled in Settings → MCP & AI API.', 403, 'endpoint_disabled');
            }
            return null;
        }

        $token = self::extractToken();
        if ($token === null || $token === '') {
            if ($haltOnError) {
                self::sendError('Missing or malformed Authorization header. Use: Bearer <API_TOKEN>', 401, 'unauthorized');
            }
            return null;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, username, email, role, api_token FROM users WHERE api_token = :token LIMIT 1");
        $stmt->execute([':token' => $token]);
        $user = $stmt->fetch();

        if (!$user || !is_string($user['api_token']) || !hash_equals($user['api_token'], $token)) {
            if ($haltOnError) {
                self::sendError('Invalid API token.', 401, 'invalid_token');
            }
            return null;
        }

        unset($user['api_token']);
        return $user;
    }

    /**
     * Checks whether the authenticated API user owns a capability.
     */
    public static function can(array $user, string $capability): bool
    {
        $role = (string) ($user['role'] ?? 'guest');
        return Auth::hasRoleCapability($role, $capability);
    }

    /**
     * Enforces an RBAC capability (throws RuntimeException with HTTP 403 on failure).
     */
    public static function requireCapability(array $user, string $capability): void
    {
        if (!self::can($user, $capability)) {
            throw new \RuntimeException('Forbidden: missing capability "' . $capability . '".', 403);
        }
    }

    /**
     * Enforces page/post ownership for edit or delete actions.
     */
    public static function canAccessPage(array $user, array $page, string $action = 'edit'): bool
    {
        $isOwner = (int) ($page['author_id'] ?? 0) === (int) ($user['id'] ?? 0);

        if ($action === 'delete') {
            if (!self::can($user, 'delete_pages')) {
                return false;
            }
            return $isOwner || self::can($user, 'edit_others_pages');
        }

        if ($isOwner && (self::can($user, 'manage_pages') || self::can($user, 'edit_own_pages'))) {
            return true;
        }

        return self::can($user, 'edit_others_pages');
    }

    /**
     * Reads JSON request payload (or falls back to $_POST form fields).
     */
    public static function parseInputBody(): array
    {
        $rawBody = (string) file_get_contents('php://input');
        $decoded = json_decode($rawBody, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        return $_POST;
    }

    /**
     * Emits a JSON payload and terminates.
     */
    public static function sendJson(array $payload, int $status = 200): never
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($status);
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Emits a structured JSON error payload and terminates.
     */
    public static function sendError(string $message, int $status = 400, string $code = 'error'): never
    {
        self::sendJson([
            'status' => 'error',
            'code' => $code,
            'message' => $message,
        ], $status);
    }

    /**
     * Maps service-layer exceptions to clean REST HTTP error responses.
     */
    public static function sendException(\Throwable $e): never
    {
        $code = (int) $e->getCode();
        if ($code < 400 || $code >= 600) {
            $code = $e instanceof \InvalidArgumentException ? 422 : 500;
        }
        self::sendError($e->getMessage(), $code, $code === 404 ? 'not_found' : ($code === 403 ? 'forbidden' : 'error'));
    }
}
