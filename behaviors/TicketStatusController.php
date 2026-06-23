<?php

namespace Quendistudio\Support\Behaviors;

use Flash;
use Quendistudio\Support\Models\TicketStatus;

/**
 * Class TicketStatusController
 * @package Quendistudio\Support\Behaviors
 */
class TicketStatusController extends BaseController
{

    /**
     * @return void
     */
    protected function deleteChecked()
    {
        foreach (post('checked') as $statusId) {
            if ( ! $status = TicketStatus::find($statusId)) {
                continue;
            }

            $status->delete();
        }

        Flash::success(trans('quendistudio.support::lang.ticketstatus.delete_selected_success'));
    }

    /**
     * @return string
     */
    protected function getEmptyCheckMessage()
    {
        return trans('quendistudio.support::lang.ticketstatus.delete_selected_empty');
    }

}
