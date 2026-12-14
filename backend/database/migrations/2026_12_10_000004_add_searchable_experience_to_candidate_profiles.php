<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidate_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('candidate_profiles', 'searchable')) {
                $table->boolean('searchable')->default(true)->after('show_resume');
            }
            if (!Schema::hasColumn('candidate_profiles', 'total_experience_years')) {
                $table->decimal('total_experience_years', 4, 1)->default(0)->after('notice_period');
            }
        });
    }

    public function down(): void
    {
        Schema::table('candidate_profiles', function (Blueprint $table) {
            $table->dropColumn(['searchable', 'total_experience_years']);
        });
    }
};
