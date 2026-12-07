<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            // How the task becomes done: after_remind | on_click | on_see
            $table->string('done_mode', 20)->default('on_click')->after('is_done');
            // When it became done (used later by "delete after done")
            $table->timestamp('done_at')->nullable()->after('done_mode');
        });

        // Old tasks: give blank sheets their default, and fill done_at for done tasks.
        DB::table('tasks')->where('type', 'blank_sheet')->update(['done_mode' => 'on_see']);
        DB::table('tasks')->where('is_done', true)->update(['done_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['done_mode', 'done_at']);
        });
    }
};
