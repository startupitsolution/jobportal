<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->foreign('industry_id')->references('id')->on('industries')->nullOnDelete();
        });

        Schema::table('company_locations', function (Blueprint $table) {
            $table->foreign('country_id')->references('id')->on('countries')->nullOnDelete();
            $table->foreign('state_id')->references('id')->on('states')->nullOnDelete();
            $table->foreign('city_id')->references('id')->on('cities')->nullOnDelete();
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->foreign('country_id')->references('id')->on('countries')->nullOnDelete();
            $table->foreign('state_id')->references('id')->on('states')->nullOnDelete();
            $table->foreign('city_id')->references('id')->on('cities')->nullOnDelete();
        });

        Schema::table('job_applications', function (Blueprint $table) {
            $table->foreign('resume_id')->references('id')->on('resumes')->nullOnDelete();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreign('coupon_id')->references('id')->on('coupons')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['coupon_id']);
        });
        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropForeign(['resume_id']);
        });
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropForeign(['country_id', 'state_id', 'city_id']);
        });
        Schema::table('company_locations', function (Blueprint $table) {
            $table->dropForeign(['country_id', 'state_id', 'city_id']);
        });
        Schema::table('companies', function (Blueprint $table) {
            $table->dropForeign(['industry_id']);
        });
    }
};
