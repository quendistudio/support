<?php namespace Quendistudio\Support\Updates;

use Db;
use Schema;
use Winter\Storm\Database\Updates\Migration;

class ConvertData extends Migration
{
    public function up()
    {
        Schema::rename('renatio_support_tickets', 'quendistudio_support_tickets');
        Schema::rename('renatio_support_ticket_messages', 'quendistudio_support_ticket_messages');
        Schema::rename('renatio_support_ticket_types', 'quendistudio_support_ticket_types');
        Schema::rename('renatio_support_ticket_statuses', 'quendistudio_support_ticket_statuses');

        Db::table('system_settings')->where('item', 'renatio_support_settings')->update(['item' => 'quendistudio_support_settings']);
    }

    public function down()
    {
        Db::table('system_settings')->where('item', 'quendistudio_support_settings')->update(['item' => 'renatio_support_settings']);
        
        Schema::rename('quendistudio_support_tickets', 'renatio_support_tickets');
        Schema::rename('quendistudio_support_ticket_messages', 'renatio_support_ticket_messages');
        Schema::rename('quendistudio_support_ticket_types', 'renatio_support_ticket_types');
        Schema::rename('quendistudio_support_ticket_statuses', 'renatio_support_ticket_statuses');
    }
}
