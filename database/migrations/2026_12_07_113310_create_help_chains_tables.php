<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A help chain asks people, one by one, to remind the user:
     * person 1 by way 1, way 2, …, then person 2 …
     * If nobody answers within `wait_minutes`, it moves to the next step by itself.
     */
    public function up(): void
    {
        Schema::create('help_chains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('wait_minutes')->default(10);
            $table->string('status', 20)->default('running'); // running | answered | done | no_answer | stopped
            $table->dateTime('next_at')->nullable()->index();   // when to send the next step
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('help_chain_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('help_chain_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20);                     // whatsapp | email | sms
            $table->string('status', 20)->default('pending');  // pending | sent | skipped
            $table->string('note')->nullable();                // why skipped, provider id …
            $table->foreignId('share_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('done_at')->nullable();
            $table->timestamps();
        });

        Schema::table('shares', function (Blueprint $table) {
            // The contact pressed "OK, I'll remind them".
            $table->dateTime('answered_at')->nullable()->after('viewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('shares', function (Blueprint $table) {
            $table->dropColumn('answered_at');
        });
        Schema::dropIfExists('help_chain_steps');
        Schema::dropIfExists('help_chains');
    }
};
