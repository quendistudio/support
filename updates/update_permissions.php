<?php

namespace Quendistudio\Support\Updates;

use Db;
use Illuminate\Support\Collection;
use Winter\Storm\Database\Updates\Migration;

class UpdatePermissions extends Migration
{
    public function up()
    {
        DB::table('backend_user_roles')->where('permissions', 'like', '%renatio.support.%')->chunkById(100, function (Collection $items) {
            foreach ($items as $item) {
                DB::table('backend_user_roles')
                    ->where('id', $item->id)
                    ->update(['permissions' => str_replace('renatio.support.', 'quendistudio.support.', $item->permissions)]);
            }
        });
        DB::table('backend_users')->where('permissions', 'like', '%renatio.support.%')->chunkById(100, function (Collection $items) {
            foreach ($items as $item) {
                DB::table('backend_users')
                    ->where('id', $item->id)
                    ->update(['permissions' => str_replace('renatio.support.', 'quendistudio.support.', $item->permissions)]);
            }
        });
    }

    public function down()
    {
        DB::table('backend_user_roles')->where('permissions', 'like', '%quendistudio.support.%')->chunkById(100, function (Collection $items) {
            foreach ($items as $item) {
                DB::table('backend_user_roles')
                    ->where('id', $item->id)
                    ->update(['permissions' => str_replace('quendistudio.support.', 'renatio.support.', $item->permissions)]);
            }
        });
        DB::table('backend_users')->where('permissions', 'like', '%quendistudio.support.%')->chunkById(100, function (Collection $items) {
            foreach ($items as $item) {
                DB::table('backend_users')
                    ->where('id', $item->id)
                    ->update(['permissions' => str_replace('quendistudio.support.', 'renatio.support.', $item->permissions)]);
            }
        });
    }
}
