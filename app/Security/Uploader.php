<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Config;

/**
 * Secure file upload handler (validates extension, real MIME, image integrity, random filenames).
 */
final class Uploader
{
    public static function uploadImage(array $file, string $subDir = 'thumbnails'): array
    {
        $allowedDirs = ['thumbnails', 'posters', 'screenshots', 'cast', 'logos', 'advertisements'];
        if (!in_array($subDir, $allowedDirs, true)) {
            return ['ok' => false, 'error' => 'Invalid upload directory.'];
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'File upload failed.'];
        }
        $maxBytes = (int)Config::get('security.max_upload_bytes', 5 * 1024 * 1024);
        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) {
            return ['ok' => false, 'error' => 'File size exceeds allowed limit (5MB).'];
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmp)) {
            return ['ok' => false, 'error' => 'Invalid uploaded file source.'];
        }
        $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        $allowedExt = Config::get('security.allowed_image_extensions', ['jpg', 'jpeg', 'png', 'webp', 'gif']);
        if (!in_array($ext, $allowedExt, true)) {
            return ['ok' => false, 'error' => 'Unsupported image file extension.'];
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        $allowedMimes = Config::get('security.allowed_image_mimes', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
        if (!in_array($mime, $allowedMimes, true)) {
            return ['ok' => false, 'error' => 'Invalid image MIME type detected.'];
        }
        $imgInfo = @getimagesize($tmp);
        if ($imgInfo === false) {
            return ['ok' => false, 'error' => 'Uploaded file is not a valid image.'];
        }

        $targetDir = FF_ROOT . '/uploads/' . $subDir;
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }
        $filename = date('Ymd') . '_' . bin2hex(random_bytes(12)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        $targetPath = $targetDir . '/' . $filename;

        if (!move_uploaded_file($tmp, $targetPath)) {
            return ['ok' => false, 'error' => 'Failed to store uploaded file.'];
        }
        @chmod($targetPath, 0644);
        return [
            'ok' => true,
            'path' => 'uploads/' . $subDir . '/' . $filename,
            'url' => url('uploads/' . $subDir . '/' . $filename),
            'width' => $imgInfo[0],
            'height' => $imgInfo[1],
            'mime' => $mime,
        ];
    }
}
