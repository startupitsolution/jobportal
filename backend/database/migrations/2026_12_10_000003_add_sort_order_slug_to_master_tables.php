<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['skills', 'designations', 'countries', 'states', 'cities'] as $table) {
            if (!Schema::hasColumn($table, 'sort_order')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedSmallInteger('sort_order')->default(0)->after('is_active');
                });
            }
        }
        foreach (['countries', 'states', 'cities'] as $table) {
            if (!Schema::hasColumn($table, 'slug')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->string('slug')->nullable()->after('name');
                });
            }
        }
        Schema::table('countries', function (Blueprint $t) {
            $t->string('code', 5)->nullable()->change();
        });
    }

    public function down(): void
    {
        foreach (['skills', 'designations', 'countries', 'states', 'cities'] as $table) {
            if (Schema::hasColumn($table, 'sort_order')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('sort_order'));
            }
        }
        foreach (['countries', 'states', 'cities'] as $table) {
            if (Schema::hasColumn($table, 'slug')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('slug'));
            }
        }
    }
};
