<?php

namespace Quendistudio\Support\Updates;

use Lang;
use Quendistudio\Support\Models\TicketType;
use Seeder;

/**
 * Class SeedTicketTypesTable
 * @package Quendistudio\Support\Updates
 */
class SeedTicketTypesTable extends Seeder
{

    /**
     * @return void
     */
    public function run()
    {
        foreach (['technical_support', 'other_issues'] as $key) {
            TicketType::create([
                'name'        => Lang::get('quendistudio.support::lang.seeds.types.' . $key . '.name'),
                'description' => Lang::get('quendistudio.support::lang.seeds.types.' . $key . '.description'),
            ]);
        }
    }

}
