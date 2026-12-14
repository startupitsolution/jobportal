<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('resume_id')->nullable();
            $table->text('cover_letter')->nullable();
            $table->decimal('expected_salary', 12, 2)->nullable();
            $table->enum('status', [
                'applied', 'in_review', 'shortlisted', 'interview_scheduled',
                'interview_completed', 'assessment', 'offered', 'offer_accepted',
                'offer_declined', 'hired', 'rejected', 'withdrawn'
            ])->default('applied');
            $table->timestamp('applied_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();
            $table->unique(['job_id', 'candidate_id']);
            $table->index(['candidate_id', 'status']);
            $table->index(['job_id', 'status']);
        });

        Schema::create('application_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_screening_question_id')->constrained()->cascadeOnDelete();
            $table->text('answer')->nullable();
            $table->timestamps();
        });

        Schema::create('application_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->text('candidate_message')->nullable();
            $table->timestamps();
            $table->index(['job_application_id', 'created_at']);
        });

        Schema::create('application_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->text('note');
            $table->boolean('is_private')->default(true);
            $table->timestamps();
        });

        Schema::create('interviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scheduled_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->dateTime('scheduled_at');
            $table->string('timezone')->default('Asia/Kolkata');
            $table->enum('type', ['online', 'phone', 'in_person'])->default('online');
            $table->string('meeting_link')->nullable();
            $table->string('location')->nullable();
            $table->string('interviewer_name')->nullable();
            $table->text('instructions')->nullable();
            $table->enum('status', ['scheduled', 'rescheduled', 'completed', 'cancelled', 'no_show'])->default('scheduled');
            $table->timestamps();
            $table->index(['scheduled_at', 'status']);
        });

        Schema::create('interview_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('interview_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('feedback');
            $table->string('recommendation')->nullable();
            $table->timestamps();
        });

        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type')->default('test');
            $table->dateTime('due_at')->nullable();
            $table->enum('status', ['assigned', 'submitted', 'evaluated', 'expired'])->default('assigned');
            $table->timestamps();
        });

        Schema::create('assessment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('users')->cascadeOnDelete();
            $table->text('submission_text')->nullable();
            $table->string('attachment')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->text('evaluator_notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('job_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('designation');
            $table->decimal('salary', 12, 2);
            $table->string('salary_currency', 10)->default('INR');
            $table->string('salary_period')->default('yearly');
            $table->date('joining_date')->nullable();
            $table->string('employment_type')->nullable();
            $table->text('terms')->nullable();
            $table->string('offer_letter_path')->nullable();
            $table->date('valid_until')->nullable();
            $table->enum('status', ['draft', 'sent', 'accepted', 'declined', 'expired', 'revoked'])->default('draft');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('saved_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('saved_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['company_id', 'candidate_id']);
        });

        Schema::create('talent_pools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('talent_pool_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('talent_pool_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['talent_pool_id', 'candidate_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('talent_pool_candidates');
        Schema::dropIfExists('talent_pools');
        Schema::dropIfExists('saved_candidates');
        Schema::dropIfExists('job_offers');
        Schema::dropIfExists('assessment_submissions');
        Schema::dropIfExists('assessments');
        Schema::dropIfExists('interview_feedback');
        Schema::dropIfExists('interviews');
        Schema::dropIfExists('application_notes');
        Schema::dropIfExists('application_status_histories');
        Schema::dropIfExists('application_answers');
        Schema::dropIfExists('job_applications');
    }
};
