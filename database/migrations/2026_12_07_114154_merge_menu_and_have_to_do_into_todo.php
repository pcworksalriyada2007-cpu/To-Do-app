<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * MENU and HAVE TO DO become one type: "To do list" (items and verb are optional).
     *
     * Only the data changes. The column default is not changed on purpose:
     * on SQLite, changing a column rebuilds the table, and that would delete
     * the items, reminders and shares of every task (cascade). The Task model
     * already gives new tasks the type "todo".
     */
    public function up(): void
    {
        DB::table('tasks')->whereIn('type', ['menu', 'have_to_do'])->update(['type' => 'todo']);
    }

    public function down(): void
    {
        // Lists with items go back to "menu", the rest to "have_to_do".
        $withItems = DB::table('task_items')->distinct()->pluck('task_id');
        DB::table('tasks')->where('type', 'todo')->whereIn('id', $withItems)->update(['type' => 'menu']);
        DB::table('tasks')->where('type', 'todo')->update(['type' => 'have_to_do']);
    }
};
