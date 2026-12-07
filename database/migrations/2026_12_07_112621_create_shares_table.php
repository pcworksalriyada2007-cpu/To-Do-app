<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A task sent to a contact, so that the contact reminds the user. */
    public function up(): void
    {
        Schema::create('shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20);           // email | whatsapp | sms
            $table->string('token', 64)->unique();   // secret part of the link the contact gets
            $table->dateTime('sent_at');
            $table->dateTime('viewed_at')->nullable(); // first time the contact opened the link
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shares');
    }
};
