<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'deleted_at']);
        });

        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status', 'deleted_at']);
            $table->unique(['organization_id', 'id']);
        });

        Schema::create('call_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('agent_id');
            $table->decimal('cost', 14, 2);
            $table->decimal('revenue', 14, 2);
            $table->dateTime('occurred_at');
            $table->timestamps();

            $table->foreign(['organization_id', 'agent_id'])
                ->references(['organization_id', 'id'])
                ->on('agents')
                ->restrictOnDelete();
            $table->index('occurred_at');
            $table->index(['organization_id', 'occurred_at']);
            $table->index(['agent_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_transactions');
        Schema::dropIfExists('agents');
        Schema::dropIfExists('organizations');
    }
};
