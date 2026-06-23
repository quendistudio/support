<?php

namespace Quendistudio\Support\Classes;

use ApplicationException;
use Backend\FormWidgets\RichEditor;
use Illuminate\Support\Facades\Lang;
use Quendistudio\Support\Controllers\Tickets;
use Quendistudio\Support\Models\Ticket;
use Request;
use Response;
use System\Models\File;
use Winter\Storm\Filesystem\Definitions as FileDefinitions;
use Winter\Storm\Support\Facades\File as FileHelper;
use Winter\Storm\Support\Svg;

/**
 * Handles private inline image uploads for support ticket RichEditor fields.
 */
class SupportRichEditorUpload
{
    protected const ALLOWED_FIELDS = ['content', 'reply'];

    /**
     * @param mixed $widget
     * @return \Illuminate\Http\Response|null
     */
    public static function handle($widget): ?\Illuminate\Http\Response
    {
        if (!self::isSupportRichEditor($widget)) {
            return null;
        }

        if (!Request::hasFile('file_data')) {
            throw new ApplicationException('File missing from request');
        }

        try {
            $uploadedFile = Request::file('file_data');
            $fileName = self::validateFileName(
                $uploadedFile->getClientOriginalName(),
                $uploadedFile->getClientOriginalExtension()
            );

            if (!$uploadedFile->isValid()) {
                throw new ApplicationException($uploadedFile->getErrorMessage() ?: 'File is not valid');
            }

            $realPath = empty(trim($uploadedFile->getRealPath()))
                ? $uploadedFile->getPath() . DIRECTORY_SEPARATOR . $uploadedFile->getFileName()
                : $uploadedFile->getRealPath();

            if (strtolower(FileHelper::extension($fileName)) === 'svg') {
                file_put_contents($realPath, Svg::extract($realPath));
            }

            $file = new File();
            $file->is_public = false;
            $file->fromPost($uploadedFile);
            $file->metadata = ['uploaded_by' => \Backend\Facades\BackendAuth::getUser()->id];
            $file->save();

            /** @var Ticket|null $ticket */
            $ticket = $widget->model instanceof Ticket ? $widget->model : null;

            if ($ticket && $ticket->exists) {
                $ticket->inline_images()->add($file);
            } else {
                SupportInlineImage::stage($file);
            }

            return Response::make([
                'link'   => SupportInlineImage::getUrl($file),
                'result' => 'success',
            ]);
        } catch (\Exception $ex) {
            throw new ApplicationException($ex->getMessage());
        }
    }

    /**
     * @param mixed $widget
     * @return bool
     */
    public static function isSupportRichEditor($widget): bool
    {
        if (!$widget instanceof RichEditor) {
            return false;
        }

        if (!in_array(self::resolveFieldName($widget), self::ALLOWED_FIELDS, true)) {
            return false;
        }

        return $widget->getController() instanceof Tickets;
    }

    /**
     * Form save names are nested (e.g. Ticket[content]); Froala field id is content.
     *
     * @param RichEditor $widget
     * @return string
     */
    protected static function resolveFieldName(RichEditor $widget): string
    {
        $name = $widget->getFieldName();

        if (preg_match('/\[([^\]]+)\]$/', $name, $matches)) {
            return $matches[1];
        }

        return $name;
    }

    /**
     * @param string $fileName
     * @param string $extension
     * @return string
     * @throws ApplicationException
     */
    protected static function validateFileName(string $fileName, string $extension): string
    {
        $extension = strtolower($extension);
        $fileName = FileHelper::name($fileName) . '.' . $extension;

        if (!preg_match('/^[\w@\.\s_\-]+$/iu', $fileName)) {
            $fileName = self::cleanFileName(FileHelper::name($fileName)) . '.' . $extension;
        }

        if (strpos($fileName, '..') !== false) {
            throw new ApplicationException(Lang::get('backend::lang.media.type_blocked'));
        }

        if (!in_array($extension, FileDefinitions::get('defaultExtensions'), true)) {
            throw new ApplicationException(Lang::get('backend::lang.media.type_blocked'));
        }

        return $fileName;
    }

    /**
     * @param string $name
     * @return string
     */
    protected static function cleanFileName(string $name): string
    {
        $title = \Winter\Storm\Support\Str::ascii($name);
        $separator = '-';
        $flip = $separator;
        $title = preg_replace('![' . preg_quote($flip) . ']+!u', $separator, $title);
        $title = preg_replace('![^' . preg_quote($separator) . '\pL\pN\s@]+!u', '', mb_strtolower($title));
        $title = preg_replace('![' . preg_quote($separator) . '\s]+!u', $separator, $title);

        return trim($title, $separator);
    }
}
