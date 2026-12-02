<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 32)->nullable();
            $table->boolean('sms_enabled')->default(false);
            $table->boolean('call_transfer_enabled')->default(false);
            $table->boolean('caller_memory_enabled')->default(false);

            $table->index(['status', 'created_at']);
            $table->index('contact_email');
            $table->index('sms_enabled');
            $table->index('call_transfer_enabled');
            $table->index('caller_memory_enabled');
        });

        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('balance', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->decimal('amount', 14, 2);
            $table->decimal('balance_after', 14, 2);
            $table->string('description')->nullable();
            $table->string('reference')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['wallet_id', 'created_at']);
        });

        $now = now();

        DB::table('organizations')
            ->select('id')
            ->orderBy('id')
            ->chunk(500, function ($organizations) use ($now): void {
                DB::table('wallets')->insertOrIgnore(
                    $organizations->map(fn (object $organization): array => [
                        'organization_id' => $organization->id,
                        'balance' => '0.00',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all(),
                );
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['contact_email']);
            $table->dropIndex(['sms_enabled']);
            $table->dropIndex(['call_transfer_enabled']);
            $table->dropIndex(['caller_memory_enabled']);
            $table->dropColumn([
                'contact_name',
                'contact_email',
                'contact_phone',
                'sms_enabled',
                'call_transfer_enabled',
                'caller_memory_enabled',
            ]);
        });
    }
};
