<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('call_transactions', function (Blueprint $table): void {
            $table->decimal('profit', 15, 2)->storedAs('revenue - cost');
            $table->index(['profit', 'occurred_at'], 'call_transactions_profit_occurred_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('call_transactions', function (Blueprint $table): void {
            $table->dropIndex('call_transactions_profit_occurred_at_index');
            $table->dropColumn('profit');
        });
    }
};
