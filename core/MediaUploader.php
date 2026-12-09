<?php
declare(strict_types=1);

namespace Core;

use finfo;

/**
 * Class MediaUploader
 * Shared media validation, orientation fix, WebP conversion, protection and SQLite registration helper
 * used by both admin/upload.php and the REST/MCP APIs.
 */
final class MediaUploader
{
    public const ALLOWED_MIMES = [
        'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml', 'image/x-icon',
        'video/mp4', 'video/webm', 'video/ogg', 'video/quicktime',
        'audio/mpeg', 'audio/wav', 'audio/x-wav', 'audio/ogg', 'audio/webm',
        'application/pdf', 'text/plain',
        'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/zip', 'application/x-zip-compressed', 'application/x-tar', 'application/gzip',
    ];

    private const EXT_MAP = [
        'image/jpeg'    => 'jpg',
        'image/png'     => 'png',
        'image/webp'    => 'webp',
        'image/gif'     => 'gif',
        'image/svg+xml' => 'svg',
        'image/x-icon'  => 'ico',
        'video/mp4'     => 'mp4',
        'video/webm'    => 'webm',
        'video/quicktime'=> 'mov',
        'video/ogg'     => 'ogv',
        'audio/mpeg'    => 'mp3',
        'audio/wav'     => 'wav',
        'audio/x-wav'   => 'wav',
        'audio/ogg'     => 'ogg',
        'audio/webm'    => 'weba',
        'application/pdf'=> 'pdf',
        'text/plain'    => 'txt',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'application/zip' => 'zip',
        'application/x-zip-compressed' => 'zip',
        'application/x-tar' => 'tar',
        'application/gzip' => 'gz',
    ];

    /**
     * Converts php.ini size notations (e.g. "64M") to bytes.
     */
    public static function parseIniBytes(string $val): int
    {
        $val = trim($val);
        $last = strtolower($val[strlen($val) - 1] ?? '');
        $num = (int) $val;
        return match ($last) {
            'g' => $num * 1024 * 1024 * 1024,
            'm' => $num * 1024 * 1024,
            'k' => $num * 1024,
            default => $num,
        };
    }

    /**
     * Returns the effective maximum upload size in bytes.
     */
    public static function maxUploadBytes(): int
    {
        $iniUploadMax = self::parseIniBytes(ini_get('upload_max_filesize') ?: '32M');
        $iniPostMax = self::parseIniBytes(ini_get('post_max_size') ?: '32M');
        $maxSize = min($iniUploadMax, $iniPostMax);

        $cfgMax = (int) (Config::get('upload_max_size') ?? 0);
        if ($cfgMax > 0) {
            $maxSize = min($maxSize, $cfgMax * 1024 * 1024);
        }

        if ($maxSize < 1024 * 1024) {
            $maxSize = 32 * 1024 * 1024;
        }

        return $maxSize;
    }

    /**
     * Stores an uploaded $_FILES['file'] entry.
     *
     * @throws \RuntimeException With HTTP code passed via exception code (400 or 500)
     */
    public static function storeUploadedFile(array $file, int $userId, array $options = []): array
    {
        $maxSize = self::maxUploadBytes();
        $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        $fileSize = (int) ($file['size'] ?? 0);

        if ($errCode !== UPLOAD_ERR_OK || $fileSize > $maxSize) {
            $limitMb = round($maxSize / (1024 * 1024), 1);
            $errMsg = match ($errCode) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "Plik przekracza maksymalny dopuszczalny rozmiar ({$limitMb} MB).",
                UPLOAD_ERR_PARTIAL => 'Przesyłanie pliku zostało przerwane.',
                UPLOAD_ERR_NO_FILE => 'Nie przesłano żadnego pliku.',
                UPLOAD_ERR_NO_TMP_DIR => 'Brak katalogu tymczasowego na serwerze.',
                UPLOAD_ERR_CANT_WRITE => 'Nie udało się zapisać pliku na dysku serwera.',
                default => ($fileSize > $maxSize)
                    ? "Plik przekracza maksymalny dopuszczalny rozmiar ({$limitMb} MB)."
                    : 'Wystąpił błąd podczas przesyłania pliku (kod ' . $errCode . ').',
            };
            throw new \RuntimeException($errMsg, 400);
        }

        return self::persistFile(
            (string) ($file['tmp_name'] ?? ''),
            (string) ($file['name'] ?? 'upload.bin'),
            $fileSize,
            true,
            $userId,
            $options
        );
    }

    /**
     * Stores a file provided as raw Base64 or a RFC 2397 data URI (data:<mime>;base64,...).
     *
     * @throws \RuntimeException With HTTP code passed via exception code (400 or 500)
     */
    public static function storeFromBase64(string $filename, string $base64Data, int $userId, array $options = []): array
    {
        $payload = trim($base64Data);
        if ($payload === '') {
            throw new \RuntimeException('Missing base64 file content.', 400);
        }

        if (preg_match('#^data:([^;]+);base64,(.+)$#is', $payload, $m)) {
            $payload = $m[2];
        }

        $binary = base64_decode($payload, true);
        if ($binary === false || $binary === '') {
            throw new \RuntimeException('Invalid Base64 content.', 400);
        }

        $maxSize = self::maxUploadBytes();
        $fileSize = strlen($binary);
        if ($fileSize > $maxSize) {
            $limitMb = round($maxSize / (1024 * 1024), 1);
            throw new \RuntimeException("File exceeds maximum allowed size ({$limitMb} MB).", 400);
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'cms_api_upload_');
        if ($tmpFile === false || file_put_contents($tmpFile, $binary) === false) {
            throw new \RuntimeException('Failed to write temporary upload file.', 500);
        }

        try {
            return self::persistFile($tmpFile, $filename, $fileSize, false, $userId, $options);
        } finally {
            if (file_exists($tmpFile)) {
                @unlink($tmpFile);
            }
        }
    }

    private static function persistFile(
        string $tmpPath,
        string $origName,
        int $fileSize,
        bool $isUploadedFile,
        int $userId,
        array $options
    ): array {
        if ($tmpPath === '' || !file_exists($tmpPath)) {
            throw new \RuntimeException('Temporary file missing.', 400);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);

        $baseOrig = basename($origName);
        $origExt = strtolower((string) pathinfo($baseOrig, PATHINFO_EXTENSION));
        if ($mime === 'application/octet-stream' || $mime === 'video/mp4') {
            if ($origExt === 'mp4') $mime = 'video/mp4';
            elseif ($origExt === 'webm') $mime = 'video/webm';
            elseif ($origExt === 'mov') $mime = 'video/quicktime';
            elseif ($origExt === 'mp3') $mime = 'audio/mpeg';
            elseif ($origExt === 'pdf') $mime = 'application/pdf';
            elseif ($origExt === 'zip') $mime = 'application/zip';
        } elseif (($mime === 'text/plain' || $mime === 'text/html' || $mime === 'application/xml') && $origExt === 'svg') {
            $snippet = (string) file_get_contents($tmpPath, false, null, 0, 512);
            if (stripos($snippet, '<svg') !== false) {
                $mime = 'image/svg+xml';
            }
        }

        if (!in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new \RuntimeException(
                'Disallowed format (' . htmlspecialchars($mime, ENT_QUOTES, 'UTF-8') . '). Allowed: JPG, PNG, WEBP, GIF, SVG, MP4, WEBM, MOV, MP3, WAV, PDF, DOCX, ZIP',
                400
            );
        }

        if ($mime === 'image/svg+xml') {
            $svgContent = (string) file_get_contents($tmpPath);
            if (preg_match('/<script|javascript:|onload|onerror|onclick/i', $svgContent)) {
                throw new \RuntimeException('SVG file contains disallowed embedded scripts.', 400);
            }
        }

        $ext = self::EXT_MAP[$mime] ?? ($origExt ?: 'bin');

        $rawBase = (string) pathinfo($baseOrig, PATHINFO_FILENAME);
        $rawExt = $origExt !== '' ? $origExt : $ext;

        $cleanBase = (string) preg_replace('/[\/\\\\?*:;"<>|\x00-\x1f\x7f]+/u', '', $rawBase);
        $cleanBase = trim($cleanBase);
        if ($cleanBase === '') {
            $cleanBase = 'plik';
        }
        $displayFilename = $cleanBase . ($rawExt !== '' ? ('.' . $rawExt) : '');

        $isPrivateUpload = !empty($options['is_private']) && !empty($options['password']);
        $uploadPassword = $isPrivateUpload ? trim((string) $options['password']) : null;

        $uploadDir = $isPrivateUpload
            ? ProtectedMedia::getProtectedDir() . '/'
            : dirname(__DIR__) . '/uploads/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        $finalName = $displayFilename;
        $counter = 1;
        while (file_exists($uploadDir . $finalName)) {
            $finalName = $cleanBase . '-' . $counter . ($rawExt !== '' ? ('.' . $rawExt) : '');
            $counter++;
        }
        $safeName = $finalName;
        $targetFile = $uploadDir . $safeName;

        $moved = $isUploadedFile
            ? move_uploaded_file($tmpPath, $targetFile)
            : @rename($tmpPath, $targetFile);

        if (!$moved && !$isUploadedFile) {
            $moved = @copy($tmpPath, $targetFile);
        }

        if (!$moved) {
            throw new \RuntimeException('Failed to save file on disk.', 500);
        }

        @chmod($targetFile, 0644);

        if ($mime === 'image/jpeg' && class_exists(ImageOrientation::class)) {
            $ori = ImageOrientation::read($targetFile);
            if ($ori > 1 && function_exists('imagecreatefromjpeg') && function_exists('imagejpeg')) {
                $gd = @imagecreatefromjpeg($targetFile);
                if ($gd) {
                    $gd = ImageOrientation::applyGd($gd, $targetFile);
                    @imagejpeg($gd, $targetFile, 92);
                    @imagedestroy($gd);
                }
            }
        }

        $webpPath = null;
        if (
            !$isPrivateUpload
            && str_starts_with($mime, 'image/')
            && class_exists(ImageOptimizer::class)
            && ImageOptimizer::isEnabled()
            && ImageOptimizer::isSupported()
        ) {
            $converted = ImageOptimizer::convertToWebp($targetFile);
            if ($converted !== null) {
                $webpPath = '/uploads/' . basename($converted);
            }
        }

        $storagePath = $isPrivateUpload
            ? ('/' . ProtectedMedia::PROTECTED_DIR . '/' . $safeName)
            : ('/uploads/' . $safeName);
        $passwordHash = $isPrivateUpload ? password_hash((string) $uploadPassword, PASSWORD_DEFAULT) : null;
        $accessToken = $isPrivateUpload ? bin2hex(random_bytes(16)) : null;

        $altText = trim((string) ($options['alt_text'] ?? ''));
        $caption = trim((string) ($options['caption'] ?? ''));

        $db = Database::getConnection();
        $uploaderId = $userId > 0 ? $userId : null;
        if ($uploaderId !== null) {
            $checkUser = $db->prepare("SELECT id FROM users WHERE id = :uid LIMIT 1");
            $checkUser->execute([':uid' => $uploaderId]);
            if (!$checkUser->fetchColumn()) {
                $uploaderId = null;
            }
        }

        $stmt = $db->prepare("
            INSERT INTO media (filename, filepath, mime_type, file_size, webp_path, alt_text, caption, is_private, password_hash, access_token, user_id)
            VALUES (:f, :p, :m, :s, :w, :alt, :cap, :ip, :ph, :at, :u)
        ");
        $stmt->execute([
            ':f'   => $safeName,
            ':p'   => $storagePath,
            ':m'   => $mime,
            ':s'   => $fileSize,
            ':w'   => $webpPath,
            ':alt' => $altText !== '' ? $altText : null,
            ':cap' => $caption !== '' ? $caption : null,
            ':ip'  => $isPrivateUpload ? 1 : 0,
            ':ph'  => $passwordHash,
            ':at'  => $accessToken,
            ':u'   => $uploaderId,
        ]);

        $newId = (int) $db->lastInsertId();
        $mediaRecord = [
            'id' => $newId,
            'filename' => $safeName,
            'filepath' => $storagePath,
            'is_private' => $isPrivateUpload ? 1 : 0,
        ];
        $publicUrl = ProtectedMedia::getAccessUrl($mediaRecord);

        return [
            'id' => $newId,
            'filename' => $safeName,
            'filepath' => $storagePath,
            'location' => $publicUrl,
            'url' => $publicUrl,
            'webp_path' => $webpPath,
            'mime_type' => $mime,
            'file_size' => $fileSize,
            'alt_text' => $altText,
            'caption' => $caption,
            'is_private' => $isPrivateUpload ? 1 : 0,
        ];
    }
}
