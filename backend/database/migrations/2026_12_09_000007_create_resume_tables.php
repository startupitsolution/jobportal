<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resume_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('preview_image')->nullable();
            $table->text('description')->nullable();
            $table->string('category')->default('general');
            $table->boolean('is_premium')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_ats_friendly')->default(true);
            $table->json('config')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('resumes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resume_template_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title')->default('My Resume');
            $table->json('content')->nullable();
            $table->json('layout_config')->nullable();
            $table->string('font_family')->nullable();
            $table->string('accent_color')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_draft')->default(true);
            $table->unsignedTinyInteger('completeness')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('resume_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resume_id')->constrained()->cascadeOnDelete();
            $table->string('section_key');
            $table->string('title');
            $table->json('content')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('resume_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resume_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->json('content');
            $table->string('created_via')->default('manual');
            $table->timestamps();
            $table->unique(['resume_id', 'version_number']);
        });

        Schema::create('resume_downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resume_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('format')->default('pdf');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resume_downloads');
        Schema::dropIfExists('resume_versions');
        Schema::dropIfExists('resume_sections');
        Schema::dropIfExists('resumes');
        Schema::dropIfExists('resume_templates');
    }
};
