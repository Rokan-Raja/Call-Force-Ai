<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->index(['deleted_at', 'created_at'], 'organizations_deleted_created_idx');
        });

        Schema::table('agents', function (Blueprint $table): void {
            $table->index(['deleted_at', 'updated_at'], 'agents_deleted_updated_idx');
            $table->index('voice', 'agents_voice_idx');
        });

        Schema::table('packages', function (Blueprint $table): void {
            $table->index(['deleted_at', 'updated_at'], 'packages_deleted_updated_idx');
        });

        Schema::table('package_purchases', function (Blueprint $table): void {
            $table->index('created_at', 'package_purchases_created_idx');
        });

        Schema::table('campaign_contacts', function (Blueprint $table): void {
            $table->index(['campaign_id', 'id'], 'campaign_contacts_campaign_id_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['role']);
            $table->index(['role', 'name'], 'users_role_name_idx');
        });

        Schema::table('jobs', function (Blueprint $table): void {
            $table->dropIndex(['queue']);
            $table->index(['queue', 'available_at'], 'jobs_queue_available_idx');
            $table->index(['queue', 'reserved_at'], 'jobs_queue_reserved_idx');
        });

        Schema::table('job_batches', function (Blueprint $table): void {
            $table->index('finished_at', 'job_batches_finished_at_idx');
        });

        Schema::table('failed_jobs', function (Blueprint $table): void {
            $table->index('failed_at', 'failed_jobs_failed_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('failed_jobs', function (Blueprint $table): void {
            $table->dropIndex('failed_jobs_failed_at_idx');
        });

        Schema::table('job_batches', function (Blueprint $table): void {
            $table->dropIndex('job_batches_finished_at_idx');
        });

        Schema::table('jobs', function (Blueprint $table): void {
            $table->dropIndex('jobs_queue_available_idx');
            $table->dropIndex('jobs_queue_reserved_idx');
            $table->index('queue');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_role_name_idx');
            $table->index('role');
        });

        Schema::table('campaign_contacts', function (Blueprint $table): void {
            $table->dropIndex('campaign_contacts_campaign_id_idx');
        });

        Schema::table('package_purchases', function (Blueprint $table): void {
            $table->dropIndex('package_purchases_created_idx');
        });

        Schema::table('packages', function (Blueprint $table): void {
            $table->dropIndex('packages_deleted_updated_idx');
        });

        Schema::table('agents', function (Blueprint $table): void {
            $table->dropIndex('agents_voice_idx');
            $table->dropIndex('agents_deleted_updated_idx');
        });

        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropIndex('organizations_deleted_created_idx');
        });
    }
};
