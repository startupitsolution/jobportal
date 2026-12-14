<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidate_profiles', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable()->after('about');
            $table->string('gender', 20)->nullable()->after('date_of_birth');
            $table->string('hometown', 150)->nullable()->after('current_location');
            $table->boolean('hide_contact_info')->default(false)->after('show_resume');
            $table->boolean('hide_current_company')->default(false)->after('hide_contact_info');
        });
    }

    public function down(): void
    {
        Schema::table('candidate_profiles', function (Blueprint $table) {
            $table->dropColumn(['date_of_birth', 'gender', 'hometown', 'hide_contact_info', 'hide_current_company']);
        });
    }
};
