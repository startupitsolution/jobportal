<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index(['created_at']);
            $table->index(['user_type', 'created_at']);
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->index(['created_at']);
        });

        Schema::table('job_applications', function (Blueprint $table) {
            $table->index(['applied_at']);
            $table->index(['applied_at', 'status']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['status', 'paid_at']);
        });

        Schema::table('refunds', function (Blueprint $table) {
            $table->index(['status', 'processed_at']);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->index(['created_at']);
            $table->index(['status', 'ends_at']);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->index(['created_at']);
        });

        Schema::table('resumes', function (Blueprint $table) {
            $table->index(['created_at']);
        });

        Schema::table('resume_downloads', function (Blueprint $table) {
            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['user_type', 'created_at']);
        });
        Schema::table('jobs', fn (Blueprint $t) => $t->dropIndex(['created_at']));
        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropIndex(['applied_at']);
            $table->dropIndex(['applied_at', 'status']);
        });
        Schema::table('payments', fn (Blueprint $t) => $t->dropIndex(['status', 'paid_at']));
        Schema::table('refunds', fn (Blueprint $t) => $t->dropIndex(['status', 'processed_at']));
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['status', 'ends_at']);
        });
        Schema::table('companies', fn (Blueprint $t) => $t->dropIndex(['created_at']));
        Schema::table('resumes', fn (Blueprint $t) => $t->dropIndex(['created_at']));
        Schema::table('resume_downloads', fn (Blueprint $t) => $t->dropIndex(['created_at']));
    }
};
