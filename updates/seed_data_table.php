<?php

namespace Quendistudio\Support\Updates;

use Seeder;
use Laracasts\TestDummy\Factory as TestDummy;

use Quendistudio\Support\Models\Ticket;
use Quendistudio\Support\Models\TicketMessage;

/**
 * Class SeedDataTable
 * @package Quendistudio\Support\Updates
 */
class SeedDataTable extends Seeder
{

    const TICKETS = 10;
    const TICKET_MESSAGES = 5;

    public function __construct()
    {
        TestDummy::$factoriesPath = 'plugins/quendistudio/support/tests/factories';
    }

    /**
     * @return void
     */
    public function run()
    {
        $tickets = TestDummy::times(self::TICKETS)->create(Ticket::class);

        foreach ($tickets as $ticket) {
            TestDummy::times(self::TICKET_MESSAGES)->create(TicketMessage::class,
                ['ticket' => $ticket->id]);
        }
    }

}