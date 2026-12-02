<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 14, 2);
            $table->decimal('credits', 14, 2);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });

        Schema::create('package_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->decimal('credits', 14, 2);
            $table->string('status', 20)->default('pending');
            $table->string('gateway', 32)->nullable();
            $table->string('gateway_reference', 191)->nullable();
            $table->timestamp('purchased_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'gateway_reference']);
            $table->index(['organization_id', 'created_at']);
            $table->index(['package_id', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['purchased_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_purchases');
        Schema::dropIfExists('packages');
    }
};
