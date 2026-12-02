<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('category', 50)->nullable()->after('event');
            $table->string('actor_type', 30)->nullable()->after('user_id');
            $table->string('correlation_id', 64)->nullable()->after('actor_type');
            $table->string('request_id', 64)->nullable()->after('correlation_id');
            $table->json('old_values')->nullable()->after('properties');
            $table->json('new_values')->nullable()->after('old_values');

            $table->index(['category', 'created_at']);
            $table->index('actor_type');
            $table->index('correlation_id');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['category', 'created_at']);
            $table->dropIndex(['actor_type']);
            $table->dropIndex(['correlation_id']);

            $table->dropColumn([
                'category',
                'actor_type',
                'correlation_id',
                'request_id',
                'old_values',
                'new_values',
            ]);
        });
    }
};
