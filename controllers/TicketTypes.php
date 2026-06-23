<?php

namespace Quendistudio\Support\Controllers;

use BackendMenu;
use Backend\Classes\Controller;

use Backend\Behaviors\FormController;
use Backend\Behaviors\ListController;
use Quendistudio\Support\Behaviors\TicketTypeController;

/**
 * Class TicketTypes
 * @package Quendistudio\Support\Controllers
 */
class TicketTypes extends Controller
{

    /**
     * @var array
     */
    public $requiredPermissions = ['quendistudio.support.access_ticket_types'];

    /**
     * @var array
     */
    public $implement = [
        FormController::class,
        ListController::class,
        TicketTypeController::class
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

        BackendMenu::setContext('Quendistudio.Support', 'support', 'tickettypes');
    }

}
