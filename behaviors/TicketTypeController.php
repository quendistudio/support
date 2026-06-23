<?php

namespace Quendistudio\Support\Behaviors;

use Flash;
use Quendistudio\Support\Models\TicketType;

/**
 * Class TicketTypeController
 * @package Quendistudio\Support\Behaviors
 */
class TicketTypeController extends BaseController
{

    /**
     * @return void
     */
    protected function deleteChecked()
    {
        foreach (post('checked') as $typeId) {
            if ( ! $type = TicketType::find($typeId)) {
                continue;
            }

            $type->delete();
        }

        Flash::success(trans('quendistudio.support::lang.tickettype.delete_selected_success'));
    }

    /**
     * @return string
     */
    protected function getEmptyCheckMessage()
    {
        return trans('quendistudio.support::lang.tickettype.delete_selected_empty');
    }

}
