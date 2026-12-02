<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->string('phone_number', 16)->nullable();
            $table->string('voice', 100)->nullable();
            $table->json('languages')->nullable();
            $table->string('direction', 12)->default('inbound');
            $table->string('call_type', 10)->default('web');
            $table->boolean('transfer_enabled')->default(false);
            $table->string('transfer_number', 16)->nullable();

            $table->index(['status', 'direction', 'call_type', 'deleted_at'], 'agents_status_direction_type_idx');
            $table->index(['organization_id', 'direction', 'call_type', 'deleted_at'], 'agents_org_direction_type_idx');
            $table->index('name', 'agents_name_idx');
            $table->index('phone_number', 'agents_phone_number_idx');
        });

        DB::table('agents')
            ->whereNull('languages')
            ->update(['languages' => json_encode(['en'])]);
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->dropIndex('agents_status_direction_type_idx');
            $table->dropIndex('agents_org_direction_type_idx');
            $table->dropIndex('agents_name_idx');
            $table->dropIndex('agents_phone_number_idx');
            $table->dropColumn([
                'phone_number',
                'voice',
                'languages',
                'direction',
                'call_type',
                'transfer_enabled',
                'transfer_number',
            ]);
        });
    }
};
