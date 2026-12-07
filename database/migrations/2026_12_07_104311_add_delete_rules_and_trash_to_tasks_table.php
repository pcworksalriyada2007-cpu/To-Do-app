<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            // never | after_done | timer | after_reminders | once_read | after_readings
            // Old tasks get "never" so nothing disappears after updating.
            $table->string('delete_rule', 20)->default('never')->after('done_at');
            $table->unsignedInteger('delete_count')->nullable()->after('delete_rule'); // N reminders / N readings
            $table->dateTime('delete_at')->nullable()->after('delete_count');          // timer
            $table->unsignedInteger('read_count')->default(0)->after('delete_at');     // times the task page was opened
            $table->unsignedInteger('reminded_count')->default(0)->after('read_count'); // reminders sent for this task
            $table->boolean('auto_deleted')->default(false)->after('reminded_count');  // moved to trash by its rule
            $table->softDeletes(); // deleted_at: in the trash since …
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['delete_rule', 'delete_count', 'delete_at', 'read_count', 'reminded_count', 'auto_deleted']);
        });
    }
};
