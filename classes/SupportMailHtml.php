<?php

namespace Quendistudio\Support\Classes;

use Illuminate\Mail\Message;
use System\Models\File;

/**
 * Embeds private support inline images as CID attachments in outbound mail.
 */
class SupportMailHtml
{
    /**
     * @param string $html
     * @param Message $message
     * @return string
     */
    public static function embedInlineImages(string $html, Message $message): string
    {
        if ($html === '' || stripos($html, '<img') === false) {
            return $html;
        }

        return preg_replace_callback(
            '/<img\b([^>]*\s)src=(["\'])([^"\']+)\2/i',
            function (array $matches) use ($message) {
                $src = html_entity_decode($matches[3], ENT_QUOTES, 'UTF-8');

                if (self::shouldSkipSrc($src)) {
                    return $matches[0];
                }

                $localPath = self::resolveLocalPath($src);
                if (!$localPath || !is_file($localPath)) {
                    return $matches[0];
                }

                $cid = $message->embed($localPath);

                return '<img' . $matches[1] . 'src=' . $matches[2] . $cid . $matches[2];
            },
            $html
        ) ?? $html;
    }

    /**
     * @param string $src
     * @return bool
     */
    protected static function shouldSkipSrc(string $src): bool
    {
        if ($src === '') {
            return true;
        }

        if (stripos($src, 'cid:') === 0) {
            return true;
        }

        if (stripos($src, 'data:') === 0) {
            return true;
        }

        return false;
    }

    /**
     * @param string $src
     * @return string|null
     */
    public static function resolveLocalPath(string $src): ?string
    {
        $code = SupportFileCode::extractFromUrl($src);
        if ($code) {
            try {
                $file = SupportFileCode::find($code);

                return $file->getLocalPath();
            } catch (\Exception $ex) {
                return null;
            }
        }

        $legacyPath = SupportInlineImage::resolvePublicMediaPath($src);
        if ($legacyPath) {
            return $legacyPath;
        }

        return self::resolveBackendFilesPath($src);
    }

    /**
     * @param string $src
     * @return string|null
     */
    protected static function resolveBackendFilesPath(string $src): ?string
    {
        if (!preg_match('#/backend/files/get/([^/?#"\'\s]+)#', $src, $matches)) {
            return null;
        }

        try {
            $file = SupportFileCode::find($matches[1]);

            return $file->getLocalPath();
        } catch (\Exception $ex) {
            return null;
        }
    }
}
