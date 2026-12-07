<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Timer reminders of a task.
     *   once      : one time, at remind_at
     *   every     : every N units, starting at remind_at
     *   in_and_in : several times, e.g. "in 1 hour and in 1 day" (saved as a list of times)
     */
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);                         // once | every | in_and_in
            $table->dateTime('remind_at')->nullable();          // once: the time; every: the first time
            $table->unsignedInteger('every_value')->nullable(); // every: N
            $table->string('every_unit', 10)->nullable();       // every: minute | hour | day | week | month
            $table->json('times')->nullable();                  // in_and_in: all the times
            $table->json('offsets')->nullable();                // in_and_in: what the user typed, for display
            $table->dateTime('next_at')->nullable()->index();   // next time to send (null = finished)
            $table->unsignedInteger('sent_count')->default(0);  // how many times it was sent
            $table->dateTime('last_sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
