<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table): void {
            $table->index(['status', 'deleted_at', 'price'], 'packages_status_deleted_price_idx');
        });

        Schema::table('agents', function (Blueprint $table): void {
            $table->index(
                ['organization_id', 'status', 'direction', 'deleted_at'],
                'agents_campaign_picker_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->dropIndex('agents_campaign_picker_idx');
        });

        Schema::table('packages', function (Blueprint $table): void {
            $table->dropIndex('packages_status_deleted_price_idx');
        });
    }
};
