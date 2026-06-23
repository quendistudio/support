<?php

namespace Quendistudio\Support\Controllers;

use BackendMenu;
use Backend\Classes\Controller;
use Quendistudio\Support\Models\Ticket;


use Backend\Behaviors\FormController;
use Backend\Behaviors\ListController;
use Quendistudio\Support\Behaviors\TicketController;

/**
 * Class Tickets
 * @package Quendistudio\Support\Controllers
 */
class Tickets extends Controller
{

    /**
     * @var array
     */
    public $requiredPermissions = ['quendistudio.support.access_tickets'];

    /**
     * @var array
     */
    public $implement = [
        FormController::class,
        ListController::class,
        TicketController::class
    ];

    /**
     * @var string
     */
    public $formConfig = 'config_form.yaml';

    /**
     * @var string
     */
    public $listConfig = 'config_list.yaml';

    public function __construct()
    {
        parent::__construct();

        $this->addCss('/plugins/quendistudio/support/assets/css/main.css', 'Quendistudio.Support');

        BackendMenu::setContext('Quendistudio.Support', 'support', 'tickets');
    }

    /**
     * @return void
     */
    public function index()
    {
        $this->vars['open'] = Ticket::getOpenedCount();
        $this->vars['closed'] = Ticket::getClosedCount();

        $this->asExtension('ListController')->index();
    }

    /**
     * @param Ticket $ticket
     * @return string
     */
    public function listInjectRowClass(Ticket $ticket)
    {
        if ($ticket->is_closed) {
            return 'strike';
        }
    }

}
