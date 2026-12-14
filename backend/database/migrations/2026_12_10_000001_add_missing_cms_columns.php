<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // blogs: columns expected by CmsController / Web\BlogController / website views
        if (Schema::hasTable('blogs')) {
            Schema::table('blogs', function (Blueprint $table) {
                if (!Schema::hasColumn('blogs', 'category')) {
                    $table->string('category')->nullable()->after('slug');
                }
                if (!Schema::hasColumn('blogs', 'cover_image')) {
                    $table->string('cover_image')->nullable()->after('featured_image');
                }
                if (!Schema::hasColumn('blogs', 'is_featured')) {
                    $table->boolean('is_featured')->default(false)->after('status');
                }
            });
        }

        // career_resources: 'category' & 'sort_order' are used by admin + web controllers
        if (Schema::hasTable('career_resources')) {
            Schema::table('career_resources', function (Blueprint $table) {
                if (!Schema::hasColumn('career_resources', 'category')) {
                    $table->string('category')->default('general')->after('slug');
                }
                if (!Schema::hasColumn('career_resources', 'sort_order')) {
                    $table->unsignedSmallInteger('sort_order')->default(0)->after('is_active');
                }
            });
        }

        // pages: 'show_in_header' is validated by admin PageController
        if (Schema::hasTable('pages') && !Schema::hasColumn('pages', 'show_in_header')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->boolean('show_in_header')->default(false)->after('show_in_footer');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('blogs')) {
            Schema::table('blogs', function (Blueprint $table) {
                foreach (['category', 'cover_image', 'is_featured'] as $col) {
                    if (Schema::hasColumn('blogs', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
        if (Schema::hasTable('career_resources')) {
            Schema::table('career_resources', function (Blueprint $table) {
                foreach (['category', 'sort_order'] as $col) {
                    if (Schema::hasColumn('career_resources', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
        if (Schema::hasTable('pages') && Schema::hasColumn('pages', 'show_in_header')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->dropColumn('show_in_header');
            });
        }
    }
};
