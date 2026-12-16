<?php
declare(strict_types=1);

namespace App\Security;

use finfo;
use GdImage;

/**
 * Validates and stores uploaded images safely.
 *
 * The visitor's file is never kept. It is checked, decoded, cropped to the requested size and
 * saved again as a new JPG with a random name, which also removes any hidden data inside it.
 */
final class ImageUploader
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    private const MAX_SIDE   = 4096;
    private const MAX_PIXELS = 16000000;
    private const FOLDERS    = ['portfolio', 'blog'];

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    private const TYPES = [
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG  => 'image/png',
        IMAGETYPE_WEBP => 'image/webp',
    ];

    /** Parts of a file name (such as in "shell.php.jpg") that must never appear. */
    private const BLOCKED_PARTS = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'phps', 'pht',
        'pl', 'py', 'cgi', 'sh', 'bash', 'exe', 'dll', 'bat', 'cmd', 'com',
        'js', 'mjs', 'html', 'htm', 'shtml', 'svg', 'asp', 'aspx', 'jsp', 'htaccess',
    ];

    /**
     * @param array<string, mixed> $file One entry of $_FILES
     * @return array{ok: bool, path: ?string, error: ?string} path is relative to public/uploads
     */
    public static function store(array $file, string $folder, int $targetWidth, int $targetHeight): array
    {
        if (!in_array($folder, self::FOLDERS, true)) {
            throw new \InvalidArgumentException('Unknown upload folder.');
        }

        if (!extension_loaded('gd')) {
            error_log('ImageUploader: the GD extension is not available.');

            return self::fail('Images cannot be processed on this server right now.');
        }

        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($uploadError !== UPLOAD_ERR_OK) {
            return self::fail(self::uploadErrorMessage($uploadError));
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return self::fail('The file could not be received. Please try again.');
        }

        $bytes = (int) ($file['size'] ?? 0);

        if ($bytes <= 0 || $bytes > self::MAX_BYTES) {
            return self::fail('The image is too large. The maximum size is 2 MB.');
        }

        if (!self::hasSafeName((string) ($file['name'] ?? ''))) {
            return self::fail('Please upload a JPG, PNG or WebP image.');
        }

        // The real type comes from the file's contents, never from its name or the browser's claim.
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpPath);

        if (!is_string($mime) || !in_array($mime, self::TYPES, true)) {
            return self::fail('Please upload a JPG, PNG or WebP image.');
        }

        $info = @getimagesize($tmpPath);

        if ($info === false || (self::TYPES[$info[2]] ?? null) !== $mime) {
            return self::fail('This file is not a valid image.');
        }

        [$width, $height, $type] = $info;

        $minWidth  = (int) ceil($targetWidth / 2);
        $minHeight = (int) ceil($targetHeight / 2);

        if ($width < $minWidth || $height < $minHeight) {
            return self::fail('The image is too small. Please upload one at least ' . $minWidth . ' x ' . $minHeight . ' pixels.');
        }

        if ($width > self::MAX_SIDE || $height > self::MAX_SIDE || $width * $height > self::MAX_PIXELS) {
            return self::fail('The image has too many pixels. The maximum is 4096 x 4096.');
        }

        if ($type === IMAGETYPE_WEBP && !function_exists('imagecreatefromwebp')) {
            return self::fail('WebP images are not supported on this server. Please use a JPG or PNG.');
        }

        $source = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($tmpPath),
            IMAGETYPE_PNG  => @imagecreatefrompng($tmpPath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($tmpPath),
            default        => false,
        };

        if (!$source instanceof GdImage) {
            return self::fail('This image could not be read. Please try a different file.');
        }

        if ($type === IMAGETYPE_JPEG) {
            $source = self::fixOrientation($source, $tmpPath);
        }

        // Crop from the centre to the target shape, then resize.
        $sourceWidth  = imagesx($source);
        $sourceHeight = imagesy($source);
        $targetRatio  = $targetWidth / $targetHeight;

        if ($sourceWidth / $sourceHeight > $targetRatio) {
            $cropHeight = $sourceHeight;
            $cropWidth  = (int) round($sourceHeight * $targetRatio);
        } else {
            $cropWidth  = $sourceWidth;
            $cropHeight = (int) round($sourceWidth / $targetRatio);
        }

        $cropX = intdiv($sourceWidth - $cropWidth, 2);
        $cropY = intdiv($sourceHeight - $cropHeight, 2);

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);

        if ($canvas === false) {
            return self::fail('This image could not be processed. Please try a different file.');
        }

        // White behind the picture, so transparent PNGs do not turn black as JPGs.
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, $cropX, $cropY, $targetWidth, $targetHeight, $cropWidth, $cropHeight);
        imageinterlace($canvas, true);

        $directory = PUBLIC_PATH . '/uploads/' . $folder;

        if (!is_dir($directory) && !@mkdir($directory, 0755, true)) {
            error_log('ImageUploader: could not create ' . $directory);

            return self::fail('The image could not be saved. Please try again later.');
        }

        $fileName = bin2hex(random_bytes(16)) . '.jpg';
        $target   = $directory . '/' . $fileName;

        if (!is_writable($directory) || !imagejpeg($canvas, $target, 85)) {
            error_log('ImageUploader: could not write ' . $target);

            return self::fail('The image could not be saved. Please try again later.');
        }

        @chmod($target, 0644);

        return ['ok' => true, 'path' => $folder . '/' . $fileName, 'error' => null];
    }

    /** Deletes a stored image, but only when the path has exactly the shape we create. */
    public static function delete(?string $path): void
    {
        if ($path === null || preg_match('~^(?:portfolio|blog)/[a-f0-9]{32}\.jpg$~', $path) !== 1) {
            return;
        }

        $file = PUBLIC_PATH . '/uploads/' . $path;

        if (is_file($file)) {
            @unlink($file);
        }
    }

    /** Rejects missing, odd or double extensions such as "shell.php.jpg". */
    private static function hasSafeName(string $name): bool
    {
        $name = strtolower(basename(str_replace('\\', '/', $name)));

        if ($name === '' || strlen($name) > 255 || preg_match('/[\x00-\x1F]/', $name) === 1) {
            return false;
        }

        $parts = explode('.', $name);

        if (count($parts) < 2) {
            return false;
        }

        $extension = array_pop($parts);

        if (!in_array($extension, self::EXTENSIONS, true)) {
            return false;
        }

        foreach ($parts as $part) {
            if (in_array($part, self::BLOCKED_PARTS, true)) {
                return false;
            }
        }

        return true;
    }

    /** Phone photos carry a rotation note; apply it so the picture is the right way up. */
    private static function fixOrientation(GdImage $image, string $path): GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }

        $exif        = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $angle = match ($orientation) {
            3       => 180,
            6       => -90,
            8       => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private static function uploadErrorMessage(int $code): string
    {
        if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
            return 'The image is too large. The maximum size is 2 MB.';
        }

        if ($code === UPLOAD_ERR_PARTIAL) {
            return 'The upload was interrupted. Please try again.';
        }

        error_log('ImageUploader: upload error code ' . $code);

        return 'The image could not be uploaded. Please try again.';
    }

    /** @return array{ok: bool, path: ?string, error: ?string} */
    private static function fail(string $message): array
    {
        return ['ok' => false, 'path' => null, 'error' => $message];
    }
}