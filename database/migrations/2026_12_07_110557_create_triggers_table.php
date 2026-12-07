<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * A trigger is a "verb" like "I open Claude" with a secret link.
     * A phone automation opens the link, and the app reminds all tasks that use this verb.
     */
    public function up(): void
    {
        Schema::create('triggers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');                       // as the user typed it: "I open Claude"
            $table->string('name_key');                   // for matching: "i open claude"
            $table->string('token', 64)->unique();        // secret part of the link
            $table->dateTime('last_fired_at')->nullable();
            $table->unsignedInteger('fire_count')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'name_key']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('trigger_id')->nullable()->after('verb')->constrained()->nullOnDelete();
        });

        // Old HAVE TO DO tasks that already have a verb get their trigger now.
        $thisApp = ['i open this app', 'i open the app', 'i open to do', 'i open the to do app'];
        $tasks = DB::table('tasks')->where('type', 'have_to_do')->whereNotNull('verb')->whereNotNull('user_id')->get();
        foreach ($tasks as $task) {
            $key = trim(preg_replace('/\s+/', ' ', mb_strtolower(rtrim(trim($task->verb), " .!?…"))));
            if ($key === '' || in_array($key, $thisApp, true)) {
                continue;
            }
            $trigger = DB::table('triggers')->where('user_id', $task->user_id)->where('name_key', $key)->first();
            $id = $trigger?->id ?? DB::table('triggers')->insertGetId([
                'user_id' => $task->user_id, 'name' => trim($task->verb), 'name_key' => $key,
                'token' => Str::random(40), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('tasks')->where('id', $task->id)->update(['trigger_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('trigger_id');
        });
        Schema::dropIfExists('triggers');
    }
};
