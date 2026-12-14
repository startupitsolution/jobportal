<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pages') && !Schema::hasColumn('pages', 'views_count')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->unsignedInteger('views_count')->default(0)->after('is_active');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pages') && Schema::hasColumn('pages', 'views_count')) {
            Schema::table('pages', fn (Blueprint $t) => $t->dropColumn('views_count'));
        }
    }
};
