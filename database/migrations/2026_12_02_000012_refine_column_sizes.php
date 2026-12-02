<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // role holds only client|super_admin|finance|support (<= 11 chars).
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('client')->change();
        });

        // E.164 phone numbers are at most 16 characters.
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('contact_phone', 16)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 255)->default('client')->change();
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->string('contact_phone', 32)->nullable()->change();
        });
    }
};
