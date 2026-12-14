<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->string('image')->nullable()->change();
        });
        // Widen placement so every option offered by the admin CMS form is storable.
        DB::statement("ALTER TABLE banners MODIFY placement VARCHAR(30) NOT NULL DEFAULT 'web_hero'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE banners MODIFY placement ENUM('web_hero','web_promo','app_home','app_banner') NOT NULL DEFAULT 'web_hero'");
        Schema::table('banners', function (Blueprint $table) {
            $table->string('image')->nullable(false)->change();
        });
    }
};
