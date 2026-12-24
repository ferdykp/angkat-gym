<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Custom exercises with logged sets are archived instead of deleted (deleting cascaded the history away),
 * and each profile gets its own IANA timezone for "today", weeks and the calendar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', fn (Blueprint $table) => $table->timestamp('archived_at')->nullable());
        Schema::table('user_profiles', fn (Blueprint $table) => $table->string('timezone', 64)->nullable());
    }

    public function down(): void
    {
        Schema::table('exercises', fn (Blueprint $table) => $table->dropColumn('archived_at'));
        Schema::table('user_profiles', fn (Blueprint $table) => $table->dropColumn('timezone'));
    }
};
