<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            // menu | have_to_do | blank_sheet
            $table->string('type', 20)->default('have_to_do')->after('user_id');
            // HAVE TO DO only: "remind me when ..." (e.g. "I open Claude on my phone")
            $table->string('verb')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['type', 'verb']);
        });
    }
};
