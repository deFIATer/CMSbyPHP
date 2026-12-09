<?php
declare(strict_types=1);

namespace Core;

/**
 * Class McpServer
 * Model Context Protocol (MCP) JSON-RPC 2.0 server over Streamable HTTP for CMSbyPHP.
 */
final class McpServer
{
    public const SUPPORTED_PROTOCOL_VERSIONS = ['2025-03-26', '2024-11-05'];

    /**
     * Handles a decoded JSON-RPC 2.0 request object and returns the JSON-RPC response array
     * (or null for JSON-RPC notifications without an id).
     */
    public static function handleRequest(array $request, array $authUser): ?array
    {
        $hasId = array_key_exists('id', $request);
        $id = $request['id'] ?? null;
        $jsonrpc = (string) ($request['jsonrpc'] ?? '');
        $method = (string) ($request['method'] ?? '');
        $params = is_array($request['params'] ?? null) ? $request['params'] : [];

        if ($jsonrpc !== '2.0' || $method === '') {
            return self::errorResponse($id, -32600, 'Invalid JSON-RPC 2.0 Request');
        }

        // Notifications do not produce a response payload
        if (!$hasId || str_starts_with($method, 'notifications/')) {
            return null;
        }

        try {
            $result = match ($method) {
                'initialize' => self::handleInitialize($params),
                'ping' => new \stdClass(),
                'tools/list' => ['tools' => self::getToolDefinitions()],
                'tools/call' => self::handleToolCall($params, $authUser),
                'resources/list' => ['resources' => self::getResourceDefinitions()],
                'resources/read' => self::handleResourceRead($params),
                default => null,
            };

            if ($result === null) {
                return self::errorResponse($id, -32601, 'Method not found: ' . $method);
            }

            return [
                'jsonrpc' => '2.0',
                'id' => $id,
                'result' => $result,
            ];
        } catch (\InvalidArgumentException $e) {
            return self::errorResponse($id, -32602, $e->getMessage());
        } catch (\Throwable $e) {
            return self::errorResponse($id, -32603, $e->getMessage());
        }
    }

    /**
     * Returns metadata & definitions for all registered MCP tools (also used for Admin documentation UI).
     */
    public static function getToolDefinitions(): array
    {
        $objSchema = static fn (array $props, array $required = []): array => [
            'type' => 'object',
            'properties' => empty($props) ? new \stdClass() : $props,
            'required' => $required,
        ];

        return [
            [
                'name' => 'get_site_info',
                'description' => 'Get CMSbyPHP site configuration, version, active theme, and published/draft content statistics.',
                'inputSchema' => $objSchema([]),
            ],
            [
                'name' => 'list_posts',
                'description' => 'List blog posts or static pages with filtering by type, status, category, language, or search keyword.',
                'inputSchema' => $objSchema([
                    'type' => ['type' => 'string', 'enum' => ['post', 'page', 'all'], 'description' => 'Content type (default: post)'],
                    'status' => ['type' => 'string', 'enum' => ['published', 'draft'], 'description' => 'Optional status filter'],
                    'category' => ['type' => 'string', 'description' => 'Category ID or slug filter'],
                    'lang' => ['type' => 'string', 'description' => 'Language code (e.g. pl, en)'],
                    'search' => ['type' => 'string', 'description' => 'Search query across title, slug and content'],
                    'include_trashed' => ['type' => 'boolean', 'description' => 'Include entries in Trash (default: false)'],
                    'limit' => ['type' => 'integer', 'description' => 'Max results (1-100, default: 20)'],
                    'offset' => ['type' => 'integer', 'description' => 'Pagination offset (default: 0)'],
                ]),
            ],
            [
                'name' => 'get_post',
                'description' => 'Get the full details, HTML content, categories, tags, custom fields and SEO metadata of a single post or page by ID or slug.',
                'inputSchema' => $objSchema([
                    'id' => ['type' => 'integer', 'description' => 'Entry ID'],
                    'slug' => ['type' => 'string', 'description' => 'Entry URL slug (used if id is omitted)'],
                    'lang' => ['type' => 'string', 'description' => 'Language code when resolving by slug'],
                ]),
            ],
            [
                'name' => 'create_post',
                'description' => 'Create and publish (or save as draft) a new post or page in CMSbyPHP, optionally assigning categories, tags, featured image and SEO metadata.',
                'inputSchema' => $objSchema([
                    'title' => ['type' => 'string', 'description' => 'Title of the post or page'],
                    'content' => ['type' => 'string', 'description' => 'HTML body content'],
                    'type' => ['type' => 'string', 'enum' => ['post', 'page'], 'description' => 'Entry type (default: post)'],
                    'status' => ['type' => 'string', 'enum' => ['published', 'draft'], 'description' => 'Publication status (default: published)'],
                    'slug' => ['type' => 'string', 'description' => 'Optional custom URL slug (auto-transliterated)'],
                    'lang' => ['type' => 'string', 'description' => 'Language code (default: site default)'],
                    'categories' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Category names, slugs, or IDs (missing categories are created automatically)'],
                    'tags' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Tag names'],
                    'featured_image' => ['type' => 'string', 'description' => 'URL or path returned by upload_media'],
                    'meta_title' => ['type' => 'string', 'description' => 'Optional SEO meta title'],
                    'meta_description' => ['type' => 'string', 'description' => 'Optional SEO description / excerpt'],
                    'published_at' => ['type' => 'string', 'description' => 'Optional SQL datetime (YYYY-MM-DD HH:MM:SS)'],
                ], ['title']),
            ],
            [
                'name' => 'update_post',
                'description' => 'Partially update an existing post or page by ID (creates a revision snapshot before updating and purges cache).',
                'inputSchema' => $objSchema([
                    'id' => ['type' => 'integer', 'description' => 'ID of the entry to update'],
                    'title' => ['type' => 'string'],
                    'content' => ['type' => 'string'],
                    'status' => ['type' => 'string', 'enum' => ['published', 'draft']],
                    'slug' => ['type' => 'string'],
                    'categories' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'tags' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'featured_image' => ['type' => 'string'],
                    'meta_title' => ['type' => 'string'],
                    'meta_description' => ['type' => 'string'],
                    'published_at' => ['type' => 'string'],
                ], ['id']),
            ],
            [
                'name' => 'delete_post',
                'description' => 'Move a post or page to Trash, or permanently delete it when force=true.',
                'inputSchema' => $objSchema([
                    'id' => ['type' => 'integer', 'description' => 'Entry ID'],
                    'force' => ['type' => 'boolean', 'description' => 'Permanently delete instead of moving to Trash (default: false)'],
                ], ['id']),
            ],
            [
                'name' => 'list_categories',
                'description' => 'List all post categories including parent_id hierarchy and post counts.',
                'inputSchema' => $objSchema([]),
            ],
            [
                'name' => 'create_category',
                'description' => 'Create a new category or update an existing category when id is provided.',
                'inputSchema' => $objSchema([
                    'name' => ['type' => 'string', 'description' => 'Display name of the category'],
                    'slug' => ['type' => 'string', 'description' => 'Optional URL slug'],
                    'parent_id' => ['type' => 'integer', 'description' => 'Optional parent category ID (0 for root)'],
                    'description' => ['type' => 'string', 'description' => 'Optional category description'],
                    'id' => ['type' => 'integer', 'description' => 'Provide ID to update an existing category'],
                ], ['name']),
            ],
            [
                'name' => 'delete_category',
                'description' => 'Delete a category by ID (child categories are safely promoted to its parent).',
                'inputSchema' => $objSchema([
                    'id' => ['type' => 'integer', 'description' => 'Category ID'],
                ], ['id']),
            ],
            [
                'name' => 'list_tags',
                'description' => 'List all tags with attached post counts.',
                'inputSchema' => $objSchema([]),
            ],
            [
                'name' => 'list_media',
                'description' => 'List or search uploaded media files (images, PDFs, videos) with URLs and WebP paths.',
                'inputSchema' => $objSchema([
                    'search' => ['type' => 'string', 'description' => 'Search filename, alt_text or caption'],
                    'mime_prefix' => ['type' => 'string', 'description' => 'Filter by MIME prefix, e.g. "image/"'],
                    'limit' => ['type' => 'integer', 'description' => 'Max items (1-100, default: 24)'],
                    'offset' => ['type' => 'integer', 'description' => 'Pagination offset'],
                ]),
            ],
            [
                'name' => 'upload_media',
                'description' => 'Upload an image or file (Base64 encoded or data URI) into the CMSbyPHP Media Library, automatically applying EXIF rotation and WebP optimization if enabled.',
                'inputSchema' => $objSchema([
                    'filename' => ['type' => 'string', 'description' => 'Original filename with extension, e.g. hero-banner.png'],
                    'content_base64' => ['type' => 'string', 'description' => 'Raw Base64 content or data:<mime>;base64,... URI'],
                    'alt_text' => ['type' => 'string', 'description' => 'Optional image alt attribute'],
                    'caption' => ['type' => 'string', 'description' => 'Optional media caption'],
                    'is_private' => ['type' => 'boolean', 'description' => 'Protect file with a password (requires password)'],
                    'password' => ['type' => 'string', 'description' => 'Password when is_private=true'],
                ], ['filename', 'content_base64']),
            ],
            [
                'name' => 'delete_media',
                'description' => 'Delete a media item by ID from the Media Library and remove its files from disk.',
                'inputSchema' => $objSchema([
                    'id' => ['type' => 'integer', 'description' => 'Media item ID'],
                ], ['id']),
            ],
        ];
    }

    private static function handleInitialize(array $params): array
    {
        $requestedVersion = (string) ($params['protocolVersion'] ?? self::SUPPORTED_PROTOCOL_VERSIONS[0]);
        $negotiated = in_array($requestedVersion, self::SUPPORTED_PROTOCOL_VERSIONS, true)
            ? $requestedVersion
            : self::SUPPORTED_PROTOCOL_VERSIONS[0];

        return [
            'protocolVersion' => $negotiated,
            'capabilities' => [
                'tools' => ['listChanged' => false],
                'resources' => ['subscribe' => false, 'listChanged' => false],
            ],
            'serverInfo' => [
                'name' => 'CMSbyPHP MCP Server',
                'version' => Version::CURRENT,
            ],
            'instructions' => 'Use these tools to read and manage CMSbyPHP posts, pages, categories, tags, and media files.',
        ];
    }

    private static function handleToolCall(array $params, array $authUser): array
    {
        $name = (string) ($params['name'] ?? '');
        $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

        if ($name === '') {
            throw new \InvalidArgumentException('Tool "name" is required.');
        }

        try {
            $data = match ($name) {
                'get_site_info'   => ApiService::getSiteInfo(),
                'list_posts'      => ApiService::listPosts($args),
                'get_post'        => ApiService::getPost(
                    isset($args['id']) ? (int) $args['id'] : null,
                    isset($args['slug']) ? (string) $args['slug'] : null,
                    isset($args['lang']) ? (string) $args['lang'] : null
                ),
                'create_post'     => ApiService::createPost($args, $authUser),
                'update_post'     => ApiService::updatePost((int) ($args['id'] ?? 0), $args, $authUser),
                'delete_post'     => ApiService::deletePost((int) ($args['id'] ?? 0), $authUser, !empty($args['force'])),
                'list_categories' => ['categories' => ApiService::listCategories()],
                'create_category' => ApiService::saveCategory($args, $authUser),
                'delete_category' => ApiService::deleteCategory((int) ($args['id'] ?? 0), $authUser),
                'list_tags'       => ['tags' => ApiService::listTags()],
                'list_media'      => ApiService::listMedia($args),
                'upload_media'    => self::toolUploadMedia($args, $authUser),
                'delete_media'    => ApiService::deleteMedia((int) ($args['id'] ?? 0), $authUser),
                default           => throw new \InvalidArgumentException('Unknown tool: ' . $name),
            };

            return [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
                    ],
                ],
                'structuredContent' => $data,
                'isError' => false,
            ];
        } catch (\Throwable $e) {
            return [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => 'Error (' . $name . '): ' . $e->getMessage(),
                    ],
                ],
                'isError' => true,
            ];
        }
    }

    private static function toolUploadMedia(array $args, array $authUser): array
    {
        ApiAuth::requireCapability($authUser, 'manage_pages');
        $filename = trim((string) ($args['filename'] ?? ''));
        $base64 = (string) ($args['content_base64'] ?? '');
        if ($filename === '' || trim($base64) === '') {
            throw new \InvalidArgumentException('Both "filename" and "content_base64" are required.');
        }

        return MediaUploader::storeFromBase64($filename, $base64, (int) $authUser['id'], [
            'alt_text'   => (string) ($args['alt_text'] ?? ''),
            'caption'    => (string) ($args['caption'] ?? ''),
            'is_private' => !empty($args['is_private']),
            'password'   => (string) ($args['password'] ?? ''),
        ]);
    }

    private static function getResourceDefinitions(): array
    {
        return [
            [
                'uri' => 'cmsbyphp://site',
                'name' => 'CMSbyPHP Site Overview',
                'description' => 'Active theme, URL, version and post/media counts.',
                'mimeType' => 'application/json',
            ],
            [
                'uri' => 'cmsbyphp://categories',
                'name' => 'Categories Directory',
                'description' => 'All CMSbyPHP categories with hierarchy and post counts.',
                'mimeType' => 'application/json',
            ],
            [
                'uri' => 'cmsbyphp://recent-posts',
                'name' => 'Recent Blog Posts',
                'description' => 'Latest 15 published/draft blog posts.',
                'mimeType' => 'application/json',
            ],
        ];
    }

    private static function handleResourceRead(array $params): array
    {
        $uri = trim((string) ($params['uri'] ?? ''));
        $payload = match ($uri) {
            'cmsbyphp://site'         => ApiService::getSiteInfo(),
            'cmsbyphp://categories'   => ApiService::listCategories(),
            'cmsbyphp://recent-posts' => ApiService::listPosts(['type' => 'all', 'limit' => 15]),
            default                   => throw new \InvalidArgumentException('Resource not found: ' . $uri),
        };

        return [
            'contents' => [
                [
                    'uri' => $uri,
                    'mimeType' => 'application/json',
                    'text' => (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
                ],
            ],
        ];
    }

    private static function errorResponse(mixed $id, int $code, string $message): array
    {
        return [
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ];
    }
}
