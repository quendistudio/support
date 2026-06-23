<?php

namespace Quendistudio\Support\Classes;

use Backend\Facades\Backend;
use Backend\Facades\BackendAuth;
use Quendistudio\Support\Models\Ticket;
use Session;
use System\Models\File;
use Winter\Storm\Support\Facades\Config;

/**
 * Shared helpers for private support inline images.
 */
class SupportInlineImage
{
    public const SESSION_KEY = 'support.staged_inline_images';

    public const INLINE_FIELDS = ['inline_images', 'attachments'];

    /**
     * @param File $file
     * @return string
     */
    public static function getUrl(File $file): string
    {
        $code = SupportFileCode::encode($file);

        return Backend::url('quendistudio/support/media/get/' . rawurlencode($code));
    }

    /**
     * Fix img src URLs generated before the /get/ route segment was added.
     *
     * @param string $html
     * @return string
     */
    public static function rewriteMediaUrlsInHtml(string $html): string
    {
        if ($html === '' || stripos($html, '/quendistudio/support/media/') === false) {
            return $html;
        }

        return preg_replace(
            '~(/quendistudio/support/media/)(?!get/)([^"\'?\s#]+)~',
            '$1get/$2',
            $html
        ) ?? $html;
    }

    /**
     * @param File $file
     * @return void
     */
    public static function stage(File $file): void
    {
        $staged = Session::get(self::SESSION_KEY, []);
        $staged[] = $file->id;
        Session::put(self::SESSION_KEY, array_values(array_unique($staged)));
    }

    /**
     * @param Ticket $ticket
     * @return void
     */
    public static function attachStagedToTicket(Ticket $ticket): void
    {
        $stagedIds = Session::get(self::SESSION_KEY, []);
        if (empty($stagedIds)) {
            return;
        }

        foreach ($stagedIds as $fileId) {
            $file = File::find($fileId);
            if (!$file) {
                continue;
            }

            if (!$ticket->inline_images->contains($file)) {
                $ticket->inline_images()->add($file);
            }
        }

        Session::forget(self::SESSION_KEY);
    }

    /**
     * @param File $file
     * @return bool
     */
    public static function userCanAccess(File $file): bool
    {
        $user = BackendAuth::getUser();
        if (!$user || !$user->hasAccess('quendistudio.support.access_tickets')) {
            return false;
        }

        if ($file->attachment_type === Ticket::class && in_array($file->field, self::INLINE_FIELDS, true)) {
            /** @var Ticket|null $ticket */
            $ticket = $file->attachment;
            if (!$ticket) {
                return false;
            }

            if (!$user->hasAccess('quendistudio.support.access_other_tickets') && (int) $ticket->user_id !== (int) $user->id) {
                return false;
            }

            return true;
        }

        $stagedIds = Session::get(self::SESSION_KEY, []);
        if (in_array($file->id, $stagedIds, true)) {
            return true;
        }

        $uploadedBy = (int) array_get($file->metadata, 'uploaded_by', 0);

        return $uploadedBy > 0 && $uploadedBy === (int) $user->id && !$file->attachment_id;
    }

    /**
     * @param Ticket $ticket
     * @return void
     */
    public static function deleteInlineImages(Ticket $ticket): void
    {
        foreach ($ticket->inline_images as $file) {
            $file->delete();
        }
    }

    /**
     * Rewrite public media library image URLs to protected inline image URLs.
     *
     * @param string $html
     * @param Ticket $ticket
     * @return string
     */
    public static function sanitizeHtml(string $html, Ticket $ticket): string
    {
        $html = self::rewriteMediaUrlsInHtml($html);

        if ($html === '' || stripos($html, '<img') === false) {
            return $html;
        }

        return preg_replace_callback(
            '/<img\b([^>]*\s)src=(["\'])([^"\']+)\2/i',
            function (array $matches) use ($ticket) {
                $src = html_entity_decode($matches[3], ENT_QUOTES, 'UTF-8');

                if (self::isProtectedUrl($src)) {
                    return $matches[0];
                }

                $localPath = self::resolvePublicMediaPath($src);
                if (!$localPath) {
                    return $matches[0];
                }

                $file = self::importPublicMediaImage($ticket, $localPath, $src);
                if (!$file) {
                    return $matches[0];
                }

                return '<img' . $matches[1] . 'src=' . $matches[2] . self::getUrl($file) . $matches[2];
            },
            $html
        ) ?? $html;
    }

    /**
     * @param string $src
     * @return bool
     */
    protected static function isProtectedUrl(string $src): bool
    {
        return SupportFileCode::extractFromUrl($src) !== null
            || strpos($src, '/backend/files/get/') !== false;
    }

    /**
     * @param string $src
     * @return string|null
     */
    public static function resolvePublicMediaPath(string $src): ?string
    {
        $mediaPath = rtrim(Config::get('cms.storage.media.path', '/storage/app/media'), '/');
        $path = parse_url($src, PHP_URL_PATH) ?: $src;

        if ($path === '' || $path[0] !== '/') {
            $path = '/' . ltrim($path, '/');
        }

        if (strpos($path, $mediaPath . '/') !== 0) {
            return null;
        }

        $relative = ltrim(substr($path, strlen($mediaPath)), '/');
        $fullPath = storage_path('app/media/' . str_replace('/', DIRECTORY_SEPARATOR, $relative));

        return is_file($fullPath) ? $fullPath : null;
    }

    /**
     * @param Ticket $ticket
     * @param string $localPath
     * @param string $src
     * @return File|null
     */
    protected static function importPublicMediaImage(Ticket $ticket, string $localPath, string $src): ?File
    {
        $existing = self::findExistingImport($ticket, $src);
        if ($existing) {
            return $existing;
        }

        try {
            $file = new File();
            $file->is_public = false;
            $file->fromFile($localPath, basename($localPath));
            $file->metadata = [
                'uploaded_by'  => BackendAuth::getUser()->id,
                'source_media' => $src,
            ];
            $file->save();

            if ($ticket->exists) {
                $ticket->inline_images()->add($file);
            } else {
                self::stage($file);
            }

            return $file;
        } catch (\Exception $ex) {
            return null;
        }
    }

    /**
     * @param Ticket $ticket
     * @param string $src
     * @return File|null
     */
    protected static function findExistingImport(Ticket $ticket, string $src): ?File
    {
        if ($ticket->exists) {
            foreach ($ticket->inline_images as $file) {
                if (array_get($file->metadata, 'source_media') === $src) {
                    return $file;
                }
            }
        }

        foreach (Session::get(self::SESSION_KEY, []) as $fileId) {
            $file = File::find($fileId);
            if ($file && array_get($file->metadata, 'source_media') === $src) {
                return $file;
            }
        }

        return null;
    }
}
