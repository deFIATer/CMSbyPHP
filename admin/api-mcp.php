<?php
declare(strict_types=1);

define('IN_ADMIN', true);
require_once __DIR__ . '/../core/bootstrap.php';

use Core\Auth;
use Core\Config;
use Core\Database;
use Core\McpServer;
use Core\Router;
use Core\Security;

Auth::requireCapability('manage_settings');

$db = Database::getConnection();
$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_flags') {
        $mcpEnabled = !empty($_POST['mcp_enabled']) ? '1' : '0';
        $apiEnabled = !empty($_POST['api_enabled']) ? '1' : '0';

        $stmt = $db->prepare("INSERT INTO settings (key, value) VALUES (:k, :v) ON CONFLICT(key) DO UPDATE SET value = :v");
        $stmt->execute([':k' => 'mcp_enabled', ':v' => $mcpEnabled]);
        $stmt->execute([':k' => 'api_enabled', ':v' => $apiEnabled]);

        $message = __('MCP & AI API settings have been saved.');
    } elseif ($action === 'generate_token') {
        $newToken = bin2hex(random_bytes(24));
        $db->prepare("UPDATE users SET api_token = :t WHERE id = :id")
            ->execute([':t' => $newToken, ':id' => Auth::id()]);

        $message = __('A new API Bearer token has been generated for your account.');
    }
}

$mcpEnabled = Router::getOption('mcp_enabled', '1') === '1';
$apiEnabled = Router::getOption('api_enabled', '1') === '1';

$tokenStmt = $db->prepare("SELECT api_token FROM users WHERE id = :id LIMIT 1");
$tokenStmt->execute([':id' => Auth::id()]);
$currentToken = (string) ($tokenStmt->fetchColumn() ?: '');

$scheme = Config::requestIsHttps() ? 'https' : 'http';
$host = trim((string) ($_SERVER['HTTP_HOST'] ?? 'twojadomena.pl'));
$baseSubdir = Router::getBaseSubdirectory();
$configuredUrl = trim(Router::getOption('site_url', ''));
$siteBase = $configuredUrl !== '' ? rtrim($configuredUrl, '/') : ($scheme . '://' . $host . $baseSubdir);

$mcpUrl = $siteBase . '/api/mcp.php';
$tokenDisplay = $currentToken !== '' ? $currentToken : 'TWOJ_TOKEN_BEARER';

$streamableConfigJson = json_encode([
    'mcpServers' => [
        'cmsbyphp' => [
            'url' => $mcpUrl,
            'headers' => [
                'Authorization' => 'Bearer ' . $tokenDisplay,
            ],
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

$claudeRemoteConfigJson = json_encode([
    'mcpServers' => [
        'cmsbyphp' => [
            'command' => 'npx',
            'args' => [
                '-y',
                'mcp-remote',
                $mcpUrl,
                '--header',
                'Authorization: Bearer ' . $tokenDisplay,
            ],
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

$tools = McpServer::getToolDefinitions();

require_once __DIR__ . '/views/header.php';
?>

<div class="page-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
    <div>
        <h1 class="page-title"><?= _e('MCP & AI API') ?></h1>
        <p style="color: var(--text-muted); font-size: 13px; margin: 4px 0 0 0;">
            <?= _e('Connect AI agents (Claude, Cursor, Antigravity, ChatGPT, n8n) directly to CMSbyPHP to manage posts, categories, tags, and media.') ?>
        </p>
    </div>
    <div style="display: flex; gap: 8px; align-items: center;">
        <span class="badge" style="background: <?= $mcpEnabled ? 'rgba(16,185,129,0.14)' : 'rgba(239,68,68,0.14)' ?>; color: <?= $mcpEnabled ? '#059669' : '#dc2626' ?>; font-weight: 700;">
            MCP: <?= $mcpEnabled ? _e('Active') : _e('Disabled') ?>
        </span>
        <span class="badge" style="background: <?= $apiEnabled ? 'rgba(37,99,235,0.14)' : 'rgba(239,68,68,0.14)' ?>; color: <?= $apiEnabled ? '#2563eb' : '#dc2626' ?>; font-weight: 700;">
            REST API: <?= $apiEnabled ? _e('Active') : _e('Disabled') ?>
        </span>
    </div>
</div>

<?php if ($message !== ''): ?>
    <div class="alert alert-<?= $messageType ?>" style="margin-bottom: 20px;">
        <?= Security::sanitize($message) ?>
    </div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin-bottom: 24px;">
    <!-- 1. Endpoints & Access Switches -->
    <div class="card">
        <h2 style="font-size: 15px; font-weight: 700; margin-bottom: 8px;"><?= _e('Access Switches') ?></h2>
        <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 16px;">
            <?= _e('Control external AI agent access over Model Context Protocol (MCP) and REST endpoints.') ?>
        </p>

        <form method="POST" action="">
            <input type="hidden" name="action" value="save_flags">
            <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">

            <label style="display: flex; align-items: flex-start; gap: 10px; padding: 12px; border: 1px solid var(--border-subtle); border-radius: 10px; margin-bottom: 12px; cursor: pointer;">
                <input type="checkbox" name="mcp_enabled" value="1" <?= $mcpEnabled ? 'checked' : '' ?> style="margin-top: 3px;">
                <div>
                    <div style="font-weight: 600; font-size: 13px;"><?= _e('Enable MCP Server (/api/mcp.php)') ?></div>
                    <div style="font-size: 12px; color: var(--text-muted);"><?= _e('Streamable HTTP JSON-RPC 2.0 server exposing 13 CMS tools and resources.') ?></div>
                </div>
            </label>

            <label style="display: flex; align-items: flex-start; gap: 10px; padding: 12px; border: 1px solid var(--border-subtle); border-radius: 10px; margin-bottom: 16px; cursor: pointer;">
                <input type="checkbox" name="api_enabled" value="1" <?= $apiEnabled ? 'checked' : '' ?> style="margin-top: 3px;">
                <div>
                    <div style="font-weight: 600; font-size: 13px;"><?= _e('Enable Full REST API (/api/content.php, categories, media)') ?></div>
                    <div style="font-size: 12px; color: var(--text-muted);"><?= _e('CRUD HTTP endpoints for automations, webhooks, and custom AI scripts.') ?></div>
                </div>
            </label>

            <button type="submit" class="btn btn-primary"><?= _e('Save Settings') ?></button>
        </form>
    </div>

    <!-- 2. Bearer Token & Live Diagnostics -->
    <div class="card">
        <h2 style="font-size: 15px; font-weight: 700; margin-bottom: 8px;"><?= _e('Bearer Token & Diagnostics') ?></h2>
        <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 14px;">
            <?= _e('Authenticated requests inherit your account role capabilities. Keep this key secret.') ?>
        </p>

        <div class="form-group">
            <label class="form-label"><?= _e('Your Bearer Token') ?></label>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <input
                    id="mcp-token-input"
                    type="password"
                    class="form-control"
                    readonly
                    value="<?= Security::sanitize($currentToken) ?>"
                    placeholder="<?= _e('Click Generate Token below...') ?>"
                    style="flex: 1; min-width: 180px; font-family: monospace; font-size: 12px; background: var(--bg-subtle);"
                >
                <button type="button" class="btn btn-secondary" onclick="toggleTokenMask()"><?= _e('Show') ?></button>
                <button type="button" class="btn btn-secondary" onclick="copyText('#mcp-token-input', this)"><?= _e('Copy') ?></button>
            </div>
        </div>

        <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 12px;">
            <form method="POST" action="" style="flex: 1;"
                  data-confirm
                  data-confirm-title="<?= empty($currentToken) ? _e('Generate API Token') : _e('Regenerate API Token') ?>"
                  data-confirm-message="<?= _e('Regenerate API token? Previous integrations using this token will lose access immediately.') ?>"
                  data-confirm-ok="<?= _e('Confirm') ?>">
                <input type="hidden" name="action" value="generate_token">
                <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                <button type="submit" class="btn btn-secondary" style="width: 100%;">
                    <?= empty($currentToken) ? _e('Generate API Token') : _e('Regenerate API Token') ?>
                </button>
            </form>

            <button type="button" id="btn-test-mcp" class="btn btn-primary" onclick="testMcpConnection()" <?= ($currentToken === '' || !$mcpEnabled) ? 'disabled' : '' ?>>
                <?= _e('Test MCP Connection') ?>
            </button>
        </div>

        <div id="mcp-test-result" style="display: none; margin-top: 14px; padding: 10px 12px; border-radius: 8px; font-size: 12px; font-family: monospace; background: var(--bg-subtle); border: 1px solid var(--border-subtle);"></div>
    </div>
</div>

<!-- 3. Ready-to-copy AI client configs -->
<div class="card" style="margin-bottom: 24px;">
    <h2 style="font-size: 15px; font-weight: 700; margin-bottom: 8px;"><?= _e('Client Configuration Snippets') ?></h2>
    <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 16px;">
        <?= _e('Copy the configuration below directly into your AI assistant or automation workflow.') ?>
    </p>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px;">
        <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <strong style="font-size: 13px;"><?= _e('Streamable HTTP (Cursor / Antigravity / Cline / VS Code)') ?></strong>
                <button type="button" class="btn btn-secondary" style="padding: 4px 10px; font-size: 11px;" onclick="copyText('#cfg-streamable', this)"><?= _e('Copy') ?></button>
            </div>
            <textarea id="cfg-streamable" readonly rows="10" class="form-control" style="font-family: monospace; font-size: 12px; background: var(--bg-subtle);"><?= htmlspecialchars((string) $streamableConfigJson, ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <strong style="font-size: 13px;"><?= _e('Claude Desktop (via mcp-remote bridge)') ?></strong>
                <button type="button" class="btn btn-secondary" style="padding: 4px 10px; font-size: 11px;" onclick="copyText('#cfg-claude', this)"><?= _e('Copy') ?></button>
            </div>
            <textarea id="cfg-claude" readonly rows="10" class="form-control" style="font-family: monospace; font-size: 12px; background: var(--bg-subtle);"><?= htmlspecialchars((string) $claudeRemoteConfigJson, ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>
    </div>

    <div style="margin-top: 20px; border-top: 1px solid var(--border-subtle); padding-top: 16px;">
        <strong style="font-size: 13px; display: block; margin-bottom: 8px;"><?= _e('REST API Endpoints Reference') ?></strong>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px; font-size: 12px;">
            <div style="padding: 10px; border-radius: 8px; background: var(--bg-subtle);">
                <div style="font-weight: 700; margin-bottom: 4px;">MCP Endpoint</div>
                <code style="word-break: break-all;">POST/GET <?= Security::sanitize($siteBase . '/api/mcp.php') ?></code>
            </div>
            <div style="padding: 10px; border-radius: 8px; background: var(--bg-subtle);">
                <div style="font-weight: 700; margin-bottom: 4px;"><?= _e('Posts & Pages') ?></div>
                <code style="word-break: break-all;">GET/POST/PUT/DELETE <?= Security::sanitize($siteBase . '/api/content.php') ?></code>
            </div>
            <div style="padding: 10px; border-radius: 8px; background: var(--bg-subtle);">
                <div style="font-weight: 700; margin-bottom: 4px;"><?= _e('Categories & Tags') ?></div>
                <code style="word-break: break-all;">GET/POST/PUT/DELETE <?= Security::sanitize($siteBase . '/api/categories.php') ?></code>
            </div>
            <div style="padding: 10px; border-radius: 8px; background: var(--bg-subtle);">
                <div style="font-weight: 700; margin-bottom: 4px;"><?= _e('Media Upload & Library') ?></div>
                <code style="word-break: break-all;">GET/POST/DELETE <?= Security::sanitize($siteBase . '/api/media.php') ?></code>
            </div>
        </div>
    </div>
</div>

<!-- 4. MCP Tools Reference -->
<div class="card">
    <h2 style="font-size: 15px; font-weight: 700; margin-bottom: 8px;">
        <?= _e('Available MCP Tools') ?> (<?= count($tools) ?>)
    </h2>
    <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 14px;">
        <?= _e('Every connected AI agent automatically discovers and uses these capabilities:') ?>
    </p>

    <div style="overflow-x: auto;">
        <table class="table" style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="text-align: left; border-bottom: 1px solid var(--border-subtle);">
                    <th style="padding: 8px 10px;"><?= _e('Tool Name') ?></th>
                    <th style="padding: 8px 10px;"><?= _e('Description') ?></th>
                    <th style="padding: 8px 10px;"><?= _e('Parameters') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tools as $tool):
                    $props = $tool['inputSchema']['properties'] ?? [];
                    $paramKeys = is_array($props) ? array_keys($props) : [];
                    $reqKeys = $tool['inputSchema']['required'] ?? [];
                ?>
                    <tr style="border-bottom: 1px solid var(--border-subtle);">
                        <td style="padding: 10px; font-family: monospace; font-weight: 700; white-space: nowrap;">
                            <?= Security::sanitize((string) $tool['name']) ?>
                        </td>
                        <td style="padding: 10px; color: var(--text-muted);">
                            <?= Security::sanitize((string) $tool['description']) ?>
                        </td>
                        <td style="padding: 10px; font-size: 12px;">
                            <?php if (empty($paramKeys)): ?>
                                <span style="color: var(--text-muted);">&mdash;</span>
                            <?php else: ?>
                                <?php foreach ($paramKeys as $pk): ?>
                                    <code style="display: inline-block; margin: 2px 4px 2px 0; padding: 2px 6px; border-radius: 4px; background: var(--bg-subtle);">
                                        <?= Security::sanitize((string) $pk) ?><?= in_array($pk, $reqKeys, true) ? '*' : '' ?>
                                    </code>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function toggleTokenMask() {
    var inp = document.getElementById('mcp-token-input');
    if (!inp) return;
    inp.type = inp.type === 'password' ? 'text' : 'password';
}

function copyText(selector, btn) {
    var el = document.querySelector(selector);
    if (!el) return;
    var val = el.value || el.textContent || '';
    if (!val) return;
    navigator.clipboard.writeText(val).then(function () {
        if (btn) {
            var orig = btn.textContent;
            btn.textContent = <?= json_encode(__('Copied!')) ?>;
            setTimeout(function () { btn.textContent = orig; }, 1600);
        }
    });
}

async function testMcpConnection() {
    var token = (document.getElementById('mcp-token-input') || {}).value || '';
    var box = document.getElementById('mcp-test-result');
    if (!box || !token) return;

    box.style.display = 'block';
    box.textContent = <?= json_encode(__('Testing MCP JSON-RPC endpoint...')) ?>;
    var started = performance.now();

    try {
        var initRes = await fetch(<?= json_encode($mcpUrl) ?>, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + token
            },
            body: JSON.stringify({
                jsonrpc: '2.0',
                id: 1,
                method: 'initialize',
                params: { protocolVersion: '2025-03-26', clientInfo: { name: 'CMSbyPHP-Admin-Tester', version: '1.0' } }
            })
        });
        var initJson = await initRes.json();

        var toolsRes = await fetch(<?= json_encode($mcpUrl) ?>, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + token
            },
            body: JSON.stringify({ jsonrpc: '2.0', id: 2, method: 'tools/list', params: {} })
        });
        var toolsJson = await toolsRes.json();
        var elapsed = Math.round(performance.now() - started);

        if (initJson.result && toolsJson.result && Array.isArray(toolsJson.result.tools)) {
            box.style.color = '#059669';
            box.textContent = 'OK (' + elapsed + ' ms) • ' +
                initJson.result.serverInfo.name + ' v' + initJson.result.serverInfo.version +
                ' • protocol ' + initJson.result.protocolVersion +
                ' • tools: ' + toolsJson.result.tools.length;
        } else {
            box.style.color = '#dc2626';
            box.textContent = 'Error: ' + JSON.stringify(initJson.error || toolsJson.error || initJson);
        }
    } catch (err) {
        box.style.color = '#dc2626';
        box.textContent = 'Request failed: ' + err.message;
    }
}
</script>

<?php require_once __DIR__ . '/views/footer.php'; ?>
