<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('call_transactions', function (Blueprint $table): void {
            $table->dropForeign(['organization_id', 'agent_id']);
            $table->foreign('agent_id')
                ->references('id')
                ->on('agents')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('call_transactions', function (Blueprint $table): void {
            $table->dropForeign(['agent_id']);
            $table->foreign(['organization_id', 'agent_id'])
                ->references(['organization_id', 'id'])
                ->on('agents')
                ->restrictOnDelete();
        });
    }
};
