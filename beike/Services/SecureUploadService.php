<?php

namespace Beike\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class SecureUploadService
{
    public const MEDIA_TYPES = [
        'jpg'  => ['mime' => ['image/jpeg']],
        'jpeg' => ['mime' => ['image/jpeg']],
        'png'  => ['mime' => ['image/png']],
        'gif'  => ['mime' => ['image/gif']],
        'webp' => ['mime' => ['image/webp']],
        'mp4'  => ['mime' => ['video/mp4']],
    ];

    public const ADMIN_TYPES = [
        'image' => [
            'jpg'  => ['mime' => ['image/jpeg']],
            'jpeg' => ['mime' => ['image/jpeg']],
            'png'  => ['mime' => ['image/png']],
            'gif'  => ['mime' => ['image/gif']],
            'webp' => ['mime' => ['image/webp']],
        ],
        'document' => [
            'pdf'  => ['mime' => ['application/pdf']],
            'doc'  => ['mime' => ['application/msword']],
            'docx' => ['mime' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document']],
        ],
        'video' => [
            'mp4' => ['mime' => ['video/mp4']],
            'avi' => ['mime' => ['video/x-msvideo']],
            'mov' => ['mime' => ['video/quicktime']],
        ],
        'plugin_file' => [
            'zip' => ['mime' => ['application/zip', 'application/x-zip-compressed']],
        ],
    ];

    private const IMAGE_FORMATS = [
        'image/jpeg' => ['jpg', IMAGETYPE_JPEG],
        'image/png'  => ['png', IMAGETYPE_PNG],
        'image/gif'  => ['gif', IMAGETYPE_GIF],
        'image/webp' => ['webp', IMAGETYPE_WEBP],
    ];

    public function store(UploadedFile $file, string $directory, string $disk, array $allowedTypes): string
    {
        $mime      = $file->getMimeType();
        $extension = strtolower($file->getClientOriginalExtension());
        $type      = $allowedTypes[$extension] ?? null;
        if (! self::isSafeUploadName($file->getClientOriginalName())) {
            throw new RuntimeException(trans('admin/file_manager.invalid_filename'));
        }
        if (! $type || ! in_array($mime, $type['mime'], true)) {
            throw new RuntimeException(trans('admin/file_manager.upload_type_fail'));
        }

        if (isset(self::IMAGE_FORMATS[$mime])) {
            [$canonicalExtension, $imageType] = self::IMAGE_FORMATS[$mime];
            $imageInfo                        = @getimagesize($file->getPathname());
            if (! $imageInfo || $imageInfo[2] !== $imageType) {
                throw new RuntimeException(trans('admin/file_manager.upload_type_fail'));
            }
            $encoded = (new ImageManager(new Driver))->read($file->getPathname())->encodeByExtension($canonicalExtension);
            $name    = Str::random(40) . '.' . $canonicalExtension;
            if (! Storage::disk($disk)->put(trim($directory . '/' . $name, '/'), (string) $encoded)) {
                throw new RuntimeException(trans('admin/file_manager.upload_type_fail'));
            }

            return trim($directory . '/' . $name, '/');
        }

        $name = Str::random(40) . '.' . $extension;
        $path = $file->storeAs($directory, $name, $disk);
        if (! $path) {
            throw new RuntimeException(trans('admin/file_manager.upload_type_fail'));
        }

        return $path;
    }

    public static function isAllowedRename(string $fileName): bool
    {
        if (! self::isSafeUploadName($fileName)) {
            return false;
        }

        $extension         = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'txt', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
        if (! in_array($extension, $allowedExtensions, true)) {
            return false;
        }

        return true;
    }

    private static function isSafeUploadName(string $fileName): bool
    {
        if ($fileName === '' || strlen($fileName) > 255 || trim($fileName) === '' || str_ends_with($fileName, '.')
                             || str_contains($fileName, '..') || str_contains($fileName, '/') || str_contains($fileName, '\\')
                             || preg_match('#[<>:"|?*\\x00-\\x1f]#', $fileName)) {
            return false;
        }

        $parts               = explode('.', strtolower($fileName));
        $dangerousExtensions = ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps', 'asp', 'aspx', 'jsp', 'cgi', 'pl', 'py', 'sh'];

        return ! array_intersect(array_slice($parts, 1), $dangerousExtensions);
    }
}
