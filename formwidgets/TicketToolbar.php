<?php

namespace Quendistudio\Support\FormWidgets;

use Backend\Classes\FormWidgetBase;
use Quendistudio\Support\Models\TicketStatus;

/**
 * Class TicketToolbar
 * @package Quendistudio\Support\FormWidgets
 */
class TicketToolbar extends FormWidgetBase
{

    /**
     * @inheritdoc
     */
    protected $defaultAlias = 'quendistudio_support_ticket_toolbar';

    /**
     * @inheritdoc
     */
    public function render()
    {
        $this->prepareVars();

        return $this->makePartial('tickettoolbar');
    }

    /**
     * @return void
     */
    public function prepareVars()
    {
        $this->vars['statuses'] = TicketStatus::active()->get()->lists('name', 'id');
        $this->vars['model'] = $this->model;
    }

}
