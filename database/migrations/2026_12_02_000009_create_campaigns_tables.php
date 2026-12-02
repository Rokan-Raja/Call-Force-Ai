<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('agent_id');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->string('outbound_number', 16);
            $table->string('status', 20)->default('queued');
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('stopped_at')->nullable();
            $table->timestamps();

            $table->foreign(['organization_id', 'agent_id'])
                ->references(['organization_id', 'id'])
                ->on('agents')
                ->restrictOnDelete();
            $table->unique(['organization_id', 'id']);
            $table->index(['organization_id', 'status', 'created_at']);
            $table->index(['agent_id', 'status']);
        });

        Schema::create('campaign_contacts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('campaign_id');
            $table->string('phone', 16);
            $table->string('name')->nullable();
            $table->text('context')->nullable();
            $table->json('custom_data')->nullable();
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('dial_token', 36)->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->string('failure_reason', 500)->nullable();
            $table->timestamps();

            $table->foreign(['organization_id', 'campaign_id'])
                ->references(['organization_id', 'id'])
                ->on('campaigns')
                ->restrictOnDelete();
            $table->unique(['campaign_id', 'phone']);
            $table->index(['organization_id', 'phone']);
            $table->index(['campaign_id', 'status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_contacts');
        Schema::dropIfExists('campaigns');
    }
};
