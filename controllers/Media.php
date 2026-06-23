<?php

namespace Quendistudio\Support\Controllers;

use Backend\Classes\Controller;
use Exception;
use Quendistudio\Support\Classes\SupportFileCode;
use Quendistudio\Support\Classes\SupportInlineImage;
use Response;
use View;

/**
 * Serves private support ticket inline images with ticket-scoped access control.
 */
class Media extends Controller
{
    /**
     * @var array
     */
    public $requiredPermissions = ['quendistudio.support.access_tickets'];

    /**
     * @param string|null $code
     * @return mixed
     */
    public function get($code = null)
    {
        try {
            $file = SupportFileCode::find($code);

            if (!SupportInlineImage::userCanAccess($file)) {
                abort(403);
            }

            return $file->output('inline', true);
        } catch (Exception $ex) {
        }

        return Response::make(View::make('backend::404'), 404);
    }
}
