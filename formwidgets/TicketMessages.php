<?php

namespace Quendistudio\Support\FormWidgets;

use Backend\Classes\FormWidgetBase;
use Quendistudio\Support\Models\Ticket;

/**
 * Class TicketMessages
 * @package Quendistudio\Support\FormWidgets
 */
class TicketMessages extends FormWidgetBase
{

    /**
     * @var string
     */
    protected $defaultAlias = 'quendistudio_support_ticket_messages';

    /**
     * @inheritdoc
     */
    public function render()
    {
        $this->prepareVars();

        return $this->makePartial('ticketmessages');
    }

    /**
     * @return void
     */
    public function prepareVars()
    {
        $this->vars['ticket'] = Ticket::with(['messages.user', 'user'])->find($this->model->id);
    }

    /**
     * @inheritdoc
     */
    public function loadAssets()
    {
        $this->addCss('css/ticketmessages.min.css', 'Quendistudio.Support');
        $this->addJs('js/ticketmessages.min.js', 'Quendistudio.Support');
    }

}
