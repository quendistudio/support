<?php

namespace Quendistudio\Support\Classes;

use ApplicationException;
use System\Models\File;

/**
 * Encode and decode support inline image file identifiers for URLs.
 */
class SupportFileCode
{
    /**
     * @param File $file
     * @return string|null
     */
    public static function encode(File $file): ?string
    {
        if (!$file || !$file->id) {
            return null;
        }

        $hash = md5($file->file_name . '!' . $file->disk_name);

        return base64_encode($file->id . '!' . $hash);
    }

    /**
     * @param string|null $code
     * @return File
     * @throws ApplicationException
     */
    public static function find(?string $code): File
    {
        if (!$code) {
            throw new ApplicationException('Missing code');
        }

        $code = rawurldecode($code);

        $decoded = base64_decode($code, true);
        if ($decoded === false) {
            throw new ApplicationException('Invalid code');
        }

        $parts = explode('!', $decoded);
        if (count($parts) < 2) {
            throw new ApplicationException('Invalid code');
        }

        [$id, $hash] = $parts;

        $file = File::find((int) $id);
        if (!$file) {
            throw new ApplicationException('Unable to find file');
        }

        if (self::encode($file) !== $code) {
            throw new ApplicationException('Invalid hash');
        }

        return $file;
    }

    /**
     * @param string $src
     * @return string|null
     */
    public static function extractFromUrl(string $src): ?string
    {
        if (preg_match('~/quendistudio/support/media/get/([^?\s"\'<>]+)~', $src, $matches)) {
            return rawurldecode($matches[1]);
        }

        if (preg_match('~/quendistudio/support/media/(?!get/)([^?\s"\'<>]+)~', $src, $matches)) {
            return rawurldecode($matches[1]);
        }

        return null;
    }
}
