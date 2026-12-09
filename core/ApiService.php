<?php
declare(strict_types=1);

namespace Core;

use PDO;

/**
 * Class ApiService
 * Unified CRUD and media operations shared across the MCP server and REST API endpoints.
 */
final class ApiService
{
    /**
     * Returns basic site metadata, theme state, and content counts.
     */
    public static function getSiteInfo(): array
    {
        $db = Database::getConnection();

        $counts = [
            'posts_published' => (int) $db->query("SELECT COUNT(*) FROM pages WHERE type = 'post' AND status = 'published' AND deleted_at IS NULL")->fetchColumn(),
            'posts_draft'     => (int) $db->query("SELECT COUNT(*) FROM pages WHERE type = 'post' AND status = 'draft' AND deleted_at IS NULL")->fetchColumn(),
            'pages_published' => (int) $db->query("SELECT COUNT(*) FROM pages WHERE type = 'page' AND status = 'published' AND deleted_at IS NULL")->fetchColumn(),
            'pages_draft'     => (int) $db->query("SELECT COUNT(*) FROM pages WHERE type = 'page' AND status = 'draft' AND deleted_at IS NULL")->fetchColumn(),
            'categories'      => (int) $db->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
            'tags'            => (int) $db->query("SELECT COUNT(*) FROM tags")->fetchColumn(),
            'media'           => (int) $db->query("SELECT COUNT(*) FROM media")->fetchColumn(),
        ];

        return [
            'cms' => 'CMSbyPHP',
            'version' => Version::CURRENT,
            'site_title' => Router::getOption('site_title', 'CMSbyPHP'),
            'site_description' => Router::getOption('site_description', ''),
            'site_url' => self::detectBaseUrl(),
            'posts_base_slug' => Router::getPostsPageSlug(),
            'active_theme' => Router::getOption('active_theme', 'default'),
            'default_language' => I18n::getDefaultLocale(),
            'multilingual_frontend' => Router::getOption('multilingual_frontend', '0') === '1',
            'counts' => $counts,
        ];
    }

    /**
     * Lists posts or pages with optional filtering and pagination.
     */
    public static function listPosts(array $filters = []): array
    {
        $db = Database::getConnection();
        $where = [];
        $params = [];

        if (empty($filters['include_trashed'])) {
            $where[] = 'p.deleted_at IS NULL';
        }

        $type = (string) ($filters['type'] ?? 'post');
        if (in_array($type, ['post', 'page'], true)) {
            $where[] = 'p.type = :type';
            $params[':type'] = $type;
        }

        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, ['published', 'draft'], true)) {
            $where[] = 'p.status = :status';
            $params[':status'] = $status;
        }

        $lang = trim((string) ($filters['lang'] ?? ''));
        if ($lang !== '') {
            $where[] = 'p.lang = :lang';
            $params[':lang'] = $lang;
        }

        $category = trim((string) ($filters['category'] ?? ''));
        if ($category !== '') {
            if (ctype_digit($category)) {
                $where[] = 'EXISTS (SELECT 1 FROM page_categories pc WHERE pc.page_id = p.id AND pc.category_id = :cat_id)';
                $params[':cat_id'] = (int) $category;
            } else {
                $where[] = 'EXISTS (SELECT 1 FROM page_categories pc JOIN categories c ON c.id = pc.category_id WHERE pc.page_id = p.id AND c.slug = :cat_slug)';
                $params[':cat_slug'] = Slug::slugify($category);
            }
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(p.title LIKE :q OR p.content LIKE :q OR p.slug LIKE :q)';
            $params[':q'] = '%' . $search . '%';
        }

        $limit = max(1, min(100, (int) ($filters['limit'] ?? 20)));
        $offset = max(0, (int) ($filters['offset'] ?? 0));

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $db->prepare("SELECT COUNT(*) FROM pages p {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "
            SELECT p.id, p.parent_id, p.title, p.slug, p.type, p.status, p.lang,
                   p.translation_group, p.featured_image, p.meta_title, p.meta_description,
                   p.author_id, p.published_at, p.created_at, p.updated_at, p.deleted_at,
                   u.username AS author_username
            FROM pages p
            LEFT JOIN users u ON u.id = p.author_id
            {$whereSql}
            ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $items = [];
        foreach ($rows as $row) {
            $items[] = self::hydrateEntrySummary($db, $row);
        }

        return [
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'items' => $items,
        ];
    }

    /**
     * Retrieves a single post or page with content, taxonomies, and custom fields.
     */
    public static function getPost(?int $id = null, ?string $slug = null, ?string $lang = null): array
    {
        $db = Database::getConnection();

        if ($id !== null && $id > 0) {
            $stmt = $db->prepare("
                SELECT p.*, u.username AS author_username
                FROM pages p
                LEFT JOIN users u ON u.id = p.author_id
                WHERE p.id = :id
                LIMIT 1
            ");
            $stmt->execute([':id' => $id]);
        } elseif ($slug !== null && trim($slug) !== '') {
            $targetLang = ($lang !== null && trim($lang) !== '') ? trim($lang) : I18n::getDefaultLocale();
            $stmt = $db->prepare("
                SELECT p.*, u.username AS author_username
                FROM pages p
                LEFT JOIN users u ON u.id = p.author_id
                WHERE p.slug = :slug AND p.lang = :lang
                LIMIT 1
            ");
            $stmt->execute([':slug' => trim($slug), ':lang' => $targetLang]);
        } else {
            throw new \InvalidArgumentException('Either "id" or "slug" is required.', 422);
        }

        $row = $stmt->fetch();
        if (!$row) {
            throw new \RuntimeException('Entry not found.', 404);
        }

        $summary = self::hydrateEntrySummary($db, $row);
        $summary['content'] = (string) ($row['content'] ?? '');

        $metaStmt = $db->prepare("SELECT meta_key, meta_value, meta_type FROM page_meta WHERE page_id = :pid ORDER BY meta_key ASC");
        $metaStmt->execute([':pid' => (int) $row['id']]);
        $summary['custom_fields'] = $metaStmt->fetchAll() ?: [];

        return $summary;
    }

    /**
     * Creates a post or page, syncs categories/tags, snapshots revision if applicable, and purges cache.
     */
    public static function createPost(array $data, array $authUser): array
    {
        ApiAuth::requireCapability($authUser, 'manage_pages');

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            throw new \InvalidArgumentException('Validation error: "title" field is required.', 422);
        }

        $type = in_array($data['type'] ?? '', ['post', 'page'], true) ? (string) $data['type'] : 'post';
        $requestedStatus = in_array($data['status'] ?? '', ['published', 'draft'], true) ? (string) $data['status'] : 'published';
        $status = ($requestedStatus === 'published' && !ApiAuth::can($authUser, 'publish_pages')) ? 'draft' : $requestedStatus;

        $content = (string) ($data['content'] ?? '');
        $lang = trim((string) ($data['lang'] ?? I18n::getDefaultLocale()));
        if ($lang === '') {
            $lang = I18n::getDefaultLocale();
        }
        $parentId = max(0, (int) ($data['parent_id'] ?? 0));
        $translationGroup = trim((string) ($data['translation_group'] ?? ''));
        if ($translationGroup === '') {
            $translationGroup = bin2hex(random_bytes(8));
        }

        $featuredImage = trim((string) ($data['featured_image'] ?? ''));
        $metaTitle = trim((string) ($data['meta_title'] ?? ''));
        $metaDescription = trim((string) ($data['meta_description'] ?? ($data['excerpt'] ?? '')));
        $publishedAt = isset($data['published_at']) && trim((string) $data['published_at']) !== ''
            ? trim((string) $data['published_at'])
            : ($status === 'published' ? date('Y-m-d H:i:s') : null);

        $slug = Slug::slugify((string) ($data['slug'] ?? ''));
        if ($slug === '') {
            $slug = Slug::slugify($title);
        }
        if ($slug === '') {
            $slug = 'entry-' . bin2hex(random_bytes(3));
        }

        $db = Database::getConnection();
        $checkStmt = $db->prepare("SELECT COUNT(*) FROM pages WHERE slug = :slug AND lang = :lang");
        $checkStmt->execute([':slug' => $slug, ':lang' => $lang]);
        if ((int) $checkStmt->fetchColumn() > 0) {
            $slug .= '-' . bin2hex(random_bytes(3));
        }

        $stmt = $db->prepare("
            INSERT INTO pages (
                parent_id, title, slug, content, type, status, lang,
                translation_group, featured_image, meta_title, meta_description, author_id, published_at
            ) VALUES (
                :parent_id, :title, :slug, :content, :type, :status, :lang,
                :group_key, :featured_image, :meta_title, :meta_description, :author_id, :published_at
            )
        ");

        $stmt->execute([
            ':parent_id' => $parentId,
            ':title' => $title,
            ':slug' => $slug,
            ':content' => $content,
            ':type' => $type,
            ':status' => $status,
            ':lang' => $lang,
            ':group_key' => $translationGroup,
            ':featured_image' => $featuredImage,
            ':meta_title' => $metaTitle,
            ':meta_description' => $metaDescription,
            ':author_id' => (int) $authUser['id'],
            ':published_at' => $publishedAt,
        ]);

        $newId = (int) $db->lastInsertId();

        if ($type === 'post') {
            if (array_key_exists('categories', $data) || array_key_exists('category_ids', $data)) {
                self::syncCategories($db, $newId, $data['category_ids'] ?? ($data['categories'] ?? []));
            }
            if (array_key_exists('tags', $data)) {
                self::syncTags($db, $newId, $data['tags']);
            }
        }

        if (isset($data['custom_fields']) && is_array($data['custom_fields'])) {
            self::syncCustomFields($db, $newId, $data['custom_fields']);
        }

        self::purgeCache();
        return self::getPost($newId);
    }

    /**
     * Partially updates an existing post or page by ID.
     */
    public static function updatePost(int $id, array $data, array $authUser): array
    {
        if ($id <= 0) {
            throw new \InvalidArgumentException('Valid entry "id" is required.', 422);
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM pages WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $existing = $stmt->fetch();

        if (!$existing) {
            throw new \RuntimeException('Entry not found.', 404);
        }

        if (!ApiAuth::canAccessPage($authUser, $existing, 'edit')) {
            throw new \RuntimeException('Forbidden: you cannot edit this entry.', 403);
        }

        if (class_exists(Revisions::class)) {
            Revisions::snapshot($id, 'save', 'MCP / API update');
        }

        $title = array_key_exists('title', $data) ? trim((string) $data['title']) : (string) $existing['title'];
        if ($title === '') {
            throw new \InvalidArgumentException('"title" cannot be empty.', 422);
        }

        $type = (array_key_exists('type', $data) && in_array($data['type'], ['post', 'page'], true))
            ? (string) $data['type']
            : (string) $existing['type'];

        $status = (string) $existing['status'];
        if (array_key_exists('status', $data) && in_array($data['status'], ['published', 'draft'], true)) {
            $status = ($data['status'] === 'published' && !ApiAuth::can($authUser, 'publish_pages'))
                ? 'draft'
                : (string) $data['status'];
        }

        $lang = array_key_exists('lang', $data) && trim((string) $data['lang']) !== ''
            ? trim((string) $data['lang'])
            : (string) $existing['lang'];

        $slug = (string) $existing['slug'];
        if (array_key_exists('slug', $data) && trim((string) $data['slug']) !== '') {
            $candidateSlug = Slug::slugify((string) $data['slug']);
            if ($candidateSlug !== '') {
                $slug = $candidateSlug;
            }
        }

        $checkStmt = $db->prepare("SELECT COUNT(*) FROM pages WHERE slug = :slug AND lang = :lang AND id != :id");
        $checkStmt->execute([':slug' => $slug, ':lang' => $lang, ':id' => $id]);
        if ((int) $checkStmt->fetchColumn() > 0) {
            $slug .= '-' . bin2hex(random_bytes(3));
        }

        $content = array_key_exists('content', $data) ? (string) $data['content'] : (string) $existing['content'];
        $parentId = array_key_exists('parent_id', $data) ? max(0, (int) $data['parent_id']) : (int) $existing['parent_id'];
        $featuredImage = array_key_exists('featured_image', $data)
            ? trim((string) $data['featured_image'])
            : (string) ($existing['featured_image'] ?? '');
        $metaTitle = array_key_exists('meta_title', $data)
            ? trim((string) $data['meta_title'])
            : (string) ($existing['meta_title'] ?? '');
        $metaDescription = array_key_exists('meta_description', $data)
            ? trim((string) $data['meta_description'])
            : (array_key_exists('excerpt', $data) ? trim((string) $data['excerpt']) : (string) ($existing['meta_description'] ?? ''));

        $publishedAt = $existing['published_at'] ?? null;
        if (array_key_exists('published_at', $data)) {
            $publishedAt = trim((string) $data['published_at']) !== '' ? trim((string) $data['published_at']) : null;
        } elseif ($status === 'published' && empty($publishedAt)) {
            $publishedAt = date('Y-m-d H:i:s');
        }

        $upd = $db->prepare("
            UPDATE pages SET
                parent_id = :parent_id,
                title = :title,
                slug = :slug,
                content = :content,
                type = :type,
                status = :status,
                lang = :lang,
                featured_image = :featured_image,
                meta_title = :meta_title,
                meta_description = :meta_description,
                published_at = :published_at,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ");
        $upd->execute([
            ':parent_id' => $parentId,
            ':title' => $title,
            ':slug' => $slug,
            ':content' => $content,
            ':type' => $type,
            ':status' => $status,
            ':lang' => $lang,
            ':featured_image' => $featuredImage,
            ':meta_title' => $metaTitle,
            ':meta_description' => $metaDescription,
            ':published_at' => $publishedAt,
            ':id' => $id,
        ]);

        if ($type === 'post') {
            if (array_key_exists('categories', $data) || array_key_exists('category_ids', $data)) {
                self::syncCategories($db, $id, $data['category_ids'] ?? ($data['categories'] ?? []));
            }
            if (array_key_exists('tags', $data)) {
                self::syncTags($db, $id, $data['tags']);
            }
        }

        if (isset($data['custom_fields']) && is_array($data['custom_fields'])) {
            self::syncCustomFields($db, $id, $data['custom_fields']);
        }

        self::purgeCache();
        return self::getPost($id);
    }

    /**
     * Moves a post or page to Trash (deleted_at) or permanently deletes it when $force is true.
     */
    public static function deletePost(int $id, array $authUser, bool $force = false): array
    {
        if ($id <= 0) {
            throw new \InvalidArgumentException('Valid entry "id" is required.', 422);
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM pages WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $existing = $stmt->fetch();

        if (!$existing) {
            throw new \RuntimeException('Entry not found.', 404);
        }

        if (!ApiAuth::canAccessPage($authUser, $existing, 'delete')) {
            throw new \RuntimeException('Forbidden: you cannot delete this entry.', 403);
        }

        if ($force || !empty($existing['deleted_at'])) {
            $db->prepare("DELETE FROM pages WHERE id = :id")->execute([':id' => $id]);
            $mode = 'deleted_permanently';
        } else {
            $db->prepare("UPDATE pages SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = :id")->execute([':id' => $id]);
            $mode = 'moved_to_trash';
        }

        self::purgeCache();
        return [
            'id' => $id,
            'title' => (string) $existing['title'],
            'action' => $mode,
        ];
    }

    /**
     * Lists all categories with hierarchy metadata and post counts.
     */
    public static function listCategories(): array
    {
        return CategoryTree::all(true);
    }

    /**
     * Lists all tags with attached post counts.
     */
    public static function listTags(): array
    {
        $db = Database::getConnection();
        $sql = "
            SELECT t.id, t.name, t.slug,
                   (SELECT COUNT(*) FROM page_tags pt JOIN pages p ON p.id = pt.page_id AND p.deleted_at IS NULL WHERE pt.tag_id = t.id) AS post_count
            FROM tags t
            ORDER BY t.name ASC, t.id ASC
        ";
        return $db->query($sql)->fetchAll() ?: [];
    }

    /**
     * Creates a new category or updates an existing one when "id" is supplied.
     */
    public static function saveCategory(array $data, array $authUser): array
    {
        ApiAuth::requireCapability($authUser, 'manage_pages');

        $categoryId = (int) ($data['id'] ?? 0);
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Category "name" is required.', 422);
        }

        $slug = Slug::slugify(trim((string) ($data['slug'] ?? '')));
        if ($slug === '') {
            $slug = Slug::slugify($name);
        }
        if ($slug === '') {
            throw new \InvalidArgumentException('Category "slug" could not be generated.', 422);
        }

        $parentId = max(0, (int) ($data['parent_id'] ?? 0));
        $description = trim((string) ($data['description'] ?? ''));

        $allCategories = CategoryTree::all(true);
        if (!CategoryTree::isValidParent($allCategories, $categoryId, $parentId)) {
            throw new \InvalidArgumentException('Invalid parent_id for category (circular or missing parent).', 422);
        }

        $db = Database::getConnection();
        try {
            if ($categoryId > 0) {
                $exists = CategoryTree::find($allCategories, $categoryId);
                if ($exists === null) {
                    throw new \RuntimeException('Category not found.', 404);
                }
                $stmt = $db->prepare("UPDATE categories SET parent_id = :p, name = :n, slug = :s, description = :d WHERE id = :id");
                $stmt->execute([':p' => $parentId, ':n' => $name, ':s' => $slug, ':d' => $description, ':id' => $categoryId]);
            } else {
                $stmt = $db->prepare("INSERT INTO categories (parent_id, name, slug, description) VALUES (:p, :n, :s, :d)");
                $stmt->execute([':p' => $parentId, ':n' => $name, ':s' => $slug, ':d' => $description]);
                $categoryId = (int) $db->lastInsertId();
            }
        } catch (\PDOException $e) {
            throw new \RuntimeException('A category with that slug already exists.', 409);
        }

        self::purgeCache();
        $fresh = CategoryTree::find(CategoryTree::all(true), $categoryId);
        return $fresh ?? ['id' => $categoryId, 'parent_id' => $parentId, 'name' => $name, 'slug' => $slug, 'description' => $description];
    }

    /**
     * Deletes a category safely, reparenting child categories to its parent.
     */
    public static function deleteCategory(int $id, array $authUser): array
    {
        ApiAuth::requireCapability($authUser, 'manage_pages');
        if ($id <= 0) {
            throw new \InvalidArgumentException('Valid category "id" is required.', 422);
        }

        $allCategories = CategoryTree::all();
        $target = CategoryTree::find($allCategories, $id);
        if ($target === null) {
            throw new \RuntimeException('Category not found.', 404);
        }

        $newParentId = (int) ($target['parent_id'] ?? 0);
        $db = Database::getConnection();
        $db->prepare("UPDATE categories SET parent_id = :parent WHERE parent_id = :id")->execute([':parent' => $newParentId, ':id' => $id]);
        $db->prepare("DELETE FROM categories WHERE id = :id")->execute([':id' => $id]);

        self::purgeCache();
        return ['id' => $id, 'name' => $target['name'], 'deleted' => true];
    }

    /**
     * Lists media items with optional search and MIME prefix filtering.
     */
    public static function listMedia(array $filters = []): array
    {
        $db = Database::getConnection();
        $where = [];
        $params = [];

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(filename LIKE :q OR alt_text LIKE :q OR caption LIKE :q)';
            $params[':q'] = '%' . $search . '%';
        }

        $mimePrefix = trim((string) ($filters['mime_prefix'] ?? ''));
        if ($mimePrefix !== '') {
            $where[] = 'mime_type LIKE :mime';
            $params[':mime'] = $mimePrefix . '%';
        }

        $limit = max(1, min(100, (int) ($filters['limit'] ?? 24)));
        $offset = max(0, (int) ($filters['offset'] ?? 0));
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $db->prepare("SELECT COUNT(*) FROM media {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $db->prepare("
            SELECT id, filename, filepath, mime_type, file_size, webp_path, alt_text, caption, is_private, created_at
            FROM media
            {$whereSql}
            ORDER BY id DESC
            LIMIT :limit OFFSET :offset
        ");
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll() ?: [];
        $baseUrl = self::detectBaseUrl();
        $items = [];
        foreach ($rows as $row) {
            $accessUrl = ProtectedMedia::getAccessUrl($row);
            $items[] = [
                'id' => (int) $row['id'],
                'filename' => (string) $row['filename'],
                'filepath' => (string) $row['filepath'],
                'url' => $accessUrl,
                'full_url' => ($baseUrl !== '' && str_starts_with($accessUrl, '/')) ? ($baseUrl . $accessUrl) : $accessUrl,
                'webp_path' => $row['webp_path'] ?? null,
                'mime_type' => (string) $row['mime_type'],
                'file_size' => (int) $row['file_size'],
                'alt_text' => (string) ($row['alt_text'] ?? ''),
                'caption' => (string) ($row['caption'] ?? ''),
                'is_private' => (int) ($row['is_private'] ?? 0),
                'created_at' => (string) ($row['created_at'] ?? ''),
            ];
        }

        return [
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'items' => $items,
        ];
    }

    /**
     * Deletes a media item from database and disk (including WebP/protected copies).
     */
    public static function deleteMedia(int $id, array $authUser): array
    {
        ApiAuth::requireCapability($authUser, 'manage_pages');
        if ($id <= 0) {
            throw new \InvalidArgumentException('Valid media "id" is required.', 422);
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM media WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $fileRecord = $stmt->fetch();

        if (!$fileRecord) {
            throw new \RuntimeException('Media item not found.', 404);
        }

        if ((int) ($fileRecord['user_id'] ?? 0) !== (int) $authUser['id'] && !ApiAuth::can($authUser, 'delete_pages')) {
            throw new \RuntimeException('Forbidden: you cannot delete this media item.', 403);
        }

        $rootDir = dirname(__DIR__);
        $physical = $rootDir . $fileRecord['filepath'];
        if (is_file($physical)) {
            @unlink($physical);
        }

        $protectedAlt = ProtectedMedia::getProtectedDir() . '/' . basename((string) $fileRecord['filepath']);
        if (is_file($protectedAlt)) {
            @unlink($protectedAlt);
        }

        if (!empty($fileRecord['webp_path'])) {
            $webpPhysical = $rootDir . $fileRecord['webp_path'];
            if (is_file($webpPhysical)) {
                @unlink($webpPhysical);
            }
        }

        $db->prepare("DELETE FROM media WHERE id = :id")->execute([':id' => $id]);
        self::purgeCache();

        return [
            'id' => $id,
            'filename' => (string) $fileRecord['filename'],
            'deleted' => true,
        ];
    }

    private static function hydrateEntrySummary(PDO $db, array $row): array
    {
        $id = (int) $row['id'];

        $catStmt = $db->prepare("
            SELECT c.id, c.name, c.slug
            FROM categories c
            JOIN page_categories pc ON pc.category_id = c.id
            WHERE pc.page_id = :pid
            ORDER BY c.name ASC
        ");
        $catStmt->execute([':pid' => $id]);
        $categories = $catStmt->fetchAll() ?: [];

        $tagStmt = $db->prepare("
            SELECT t.id, t.name, t.slug
            FROM tags t
            JOIN page_tags pt ON pt.tag_id = t.id
            WHERE pt.page_id = :pid
            ORDER BY t.name ASC
        ");
        $tagStmt->execute([':pid' => $id]);
        $tags = $tagStmt->fetchAll() ?: [];

        $defaultLang = I18n::getDefaultLocale();
        $lang = (string) ($row['lang'] ?? $defaultLang);
        $type = (string) ($row['type'] ?? 'post');
        $slug = (string) ($row['slug'] ?? '');
        $url = ($lang !== $defaultLang ? '/' . $lang : '')
            . ($type === 'post' ? '/' . Router::getPostsPageSlug() : '')
            . '/' . $slug;

        return [
            'id' => $id,
            'parent_id' => (int) ($row['parent_id'] ?? 0),
            'title' => (string) ($row['title'] ?? ''),
            'slug' => $slug,
            'url' => $url,
            'type' => $type,
            'status' => (string) ($row['status'] ?? 'draft'),
            'lang' => $lang,
            'translation_group' => (string) ($row['translation_group'] ?? ''),
            'featured_image' => (string) ($row['featured_image'] ?? ''),
            'meta_title' => (string) ($row['meta_title'] ?? ''),
            'meta_description' => (string) ($row['meta_description'] ?? ''),
            'author_id' => (int) ($row['author_id'] ?? 0),
            'author_username' => (string) ($row['author_username'] ?? ''),
            'categories' => $categories,
            'tags' => array_map(fn ($t) => $t['name'], $tags),
            'published_at' => $row['published_at'] ?? null,
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
            'deleted_at' => $row['deleted_at'] ?? null,
        ];
    }

    /**
     * Accepts category IDs, slugs, or names and links existing matching categories to the post.
     */
    private static function syncCategories(PDO $db, int $postId, mixed $rawCategories): void
    {
        if (!is_array($rawCategories)) {
            $rawCategories = is_string($rawCategories) && trim($rawCategories) !== ''
                ? array_map('trim', explode(',', $rawCategories))
                : [];
        }

        $all = CategoryTree::all(false);
        $byId = [];
        $bySlug = [];
        foreach ($all as $cat) {
            $cid = (int) $cat['id'];
            $byId[$cid] = $cid;
            $bySlug[(string) $cat['slug']] = $cid;
        }

        $selectedIds = [];
        foreach ($rawCategories as $item) {
            if (is_int($item) || (is_string($item) && ctype_digit(trim($item)))) {
                $cid = (int) $item;
                if (isset($byId[$cid])) {
                    $selectedIds[$cid] = $cid;
                }
            } elseif (is_string($item) && trim($item) !== '') {
                $slug = Slug::slugify($item);
                if (isset($bySlug[$slug])) {
                    $selectedIds[$bySlug[$slug]] = $bySlug[$slug];
                } else {
                    // Auto-create category when referenced by name/slug via AI/MCP
                    $ins = $db->prepare("INSERT OR IGNORE INTO categories (parent_id, name, slug, description) VALUES (0, :n, :s, '')");
                    $ins->execute([':n' => trim($item), ':s' => $slug]);
                    $lookup = $db->prepare("SELECT id FROM categories WHERE slug = :s LIMIT 1");
                    $lookup->execute([':s' => $slug]);
                    $cid = (int) $lookup->fetchColumn();
                    if ($cid > 0) {
                        $selectedIds[$cid] = $cid;
                        $bySlug[$slug] = $cid;
                    }
                }
            }
        }

        $db->prepare("DELETE FROM page_categories WHERE page_id = :pid")->execute([':pid' => $postId]);
        if (!empty($selectedIds)) {
            $attach = $db->prepare("INSERT OR IGNORE INTO page_categories (page_id, category_id) VALUES (:pid, :cid)");
            foreach ($selectedIds as $cid) {
                $attach->execute([':pid' => $postId, ':cid' => $cid]);
            }
        }
    }

    private static function syncTags(PDO $db, int $postId, mixed $rawTags): void
    {
        if (is_string($rawTags)) {
            $rawTags = array_filter(array_map('trim', explode(',', $rawTags)));
        }
        if (!is_array($rawTags)) {
            $rawTags = [];
        }

        $db->prepare("DELETE FROM page_tags WHERE page_id = :pid")->execute([':pid' => $postId]);

        $seen = [];
        foreach ($rawTags as $rawTag) {
            $name = trim((string) $rawTag);
            if ($name === '') {
                continue;
            }
            $tagSlug = Slug::slugify($name);
            if ($tagSlug === '' || isset($seen[$tagSlug])) {
                continue;
            }
            $seen[$tagSlug] = true;

            $check = $db->prepare("SELECT id FROM tags WHERE slug = :s LIMIT 1");
            $check->execute([':s' => $tagSlug]);
            $tagId = (int) $check->fetchColumn();

            if ($tagId <= 0) {
                $ins = $db->prepare("INSERT INTO tags (name, slug) VALUES (:n, :s)");
                $ins->execute([':n' => $name, ':s' => $tagSlug]);
                $tagId = (int) $db->lastInsertId();
            }

            $db->prepare("INSERT OR IGNORE INTO page_tags (page_id, tag_id) VALUES (:pid, :tid)")
                ->execute([':pid' => $postId, ':tid' => $tagId]);
        }
    }

    private static function syncCustomFields(PDO $db, int $postId, array $fields): void
    {
        $allowedTypes = ['text', 'textarea', 'richtext', 'image', 'checkbox', 'number', 'html', 'json', 'code'];
        $upsert = $db->prepare("INSERT OR REPLACE INTO page_meta (page_id, meta_key, meta_value, meta_type) VALUES (:pid, :k, :v, :t)");

        foreach ($fields as $key => $val) {
            if (is_array($val) && isset($val['key'])) {
                $rawKey = (string) $val['key'];
                $rawVal = (string) ($val['value'] ?? '');
                $rawType = in_array($val['type'] ?? '', $allowedTypes, true) ? (string) $val['type'] : 'text';
            } else {
                $rawKey = (string) $key;
                $rawVal = is_scalar($val) ? (string) $val : json_encode($val, JSON_UNESCAPED_UNICODE);
                $rawType = 'text';
            }

            $metaKey = strtolower(trim((string) preg_replace('/[^A-Za-z0-9_\-]+/', '_', $rawKey), '_'));
            if ($metaKey === '') {
                continue;
            }
            $upsert->execute([
                ':pid' => $postId,
                ':k' => $metaKey,
                ':v' => $rawVal,
                ':t' => $rawType,
            ]);
        }
    }

    private static function detectBaseUrl(): string
    {
        $configured = trim(Router::getOption('site_url', ''));
        if ($configured !== '') {
            return rtrim($configured, '/');
        }
        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($host === '') {
            return '';
        }
        $scheme = Config::requestIsHttps() ? 'https' : 'http';
        return $scheme . '://' . $host . Router::getBaseSubdirectory();
    }

    private static function purgeCache(): void
    {
        if (class_exists(PageCache::class)) {
            PageCache::purge();
        }
    }
}
