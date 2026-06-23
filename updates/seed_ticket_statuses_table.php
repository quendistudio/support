<?php

namespace Quendistudio\Support\Updates;

use Lang;
use Quendistudio\Support\Models\TicketStatus;
use Seeder;

/**
 * Class SeedTicketStatusesTable
 * @package Quendistudio\Support\Updates
 */
class SeedTicketStatusesTable extends Seeder
{

    /**
     * @return void
     */
    public function run()
    {
        $keys = ['new', 'in_progress', 'resolved', 'customer', 'question'];

        foreach ($keys as $key) {
            TicketStatus::create([
                'name' => Lang::get('quendistudio.support::lang.seeds.statuses.' . $key),
            ]);
        }
    }

}
