<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;

final class UploadedPhoto
{
    public static function read(?UploadedFile $file): string
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        if (! $file->isValid() || $file->getSize() > 2 * 1024 * 1024) {
            throw new DomainException('Choose a photo up to 2 MB.');
        }
        $path = $file->getTempName();
        $image = @getimagesize($path);
        $allowedTypes = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp'];
        $type = $allowedTypes[$image[2] ?? 0] ?? null;
        if ($type === null) {
            throw new DomainException('Choose a JPEG, PNG, or WebP image.');
        }
        $bytes = file_get_contents($path);
        if ($bytes === false) {
            throw new DomainException('The photo could not be read.');
        }
        return 'data:' . $type . ';base64,' . base64_encode($bytes);
    }
}
