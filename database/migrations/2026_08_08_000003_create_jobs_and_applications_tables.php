<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('headline')->nullable();
            $table->text('summary')->nullable();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->text('address')->nullable();
            $table->foreignId('job_category_id')->nullable()->constrained('job_categories')->nullOnDelete();
            $table->foreignId('experience_level_id')->nullable()->constrained('experience_levels')->nullOnDelete();
            $table->foreignId('education_level_id')->nullable()->constrained('education_levels')->nullOnDelete();
            $table->unsignedTinyInteger('total_experience_years')->default(0);
            $table->decimal('expected_salary', 12, 2)->nullable();
            $table->char('salary_currency', 3)->default('PKR');
            $table->unsignedSmallInteger('notice_period_days')->default(0);
            $table->enum('availability', ['immediate', '1_month', '2_months', 'not_looking'])->default('immediate');
            $table->unsignedBigInteger('default_resume_id')->nullable();
            $table->string('linkedin')->nullable();
            $table->string('github')->nullable();
            $table->string('portfolio_url')->nullable();
            $table->enum('visibility', ['private', 'employers_applied', 'all_employers'])->default('employers_applied');
            $table->boolean('is_open_to_work')->default(true);
            $table->unsignedTinyInteger('profile_completion')->default(0);
            $table->timestamps();
        });

        Schema::create('resumes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->enum('type', ['built', 'uploaded'])->default('built');
            $table->boolean('is_default')->default(false);
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->string('template_key', 50)->default('classic');
            $table->json('content')->nullable();
            $table->unsignedTinyInteger('ats_score')->nullable();
            $table->json('ats_report')->nullable();
            $table->timestamp('last_rendered_at')->nullable();
            $table->string('rendered_pdf_path')->nullable();
            $table->json('parsed_data')->nullable();
            $table->unsignedInteger('downloads_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'is_default']);
        });

        Schema::create('cover_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('content');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('description');
            $table->longText('responsibilities')->nullable();
            $table->longText('requirements')->nullable();
            $table->longText('benefits')->nullable();
            $table->foreignId('job_category_id')->constrained('job_categories')->restrictOnDelete();
            $table->foreignId('job_type_id')->constrained('job_types')->restrictOnDelete();
            $table->foreignId('experience_level_id')->constrained('experience_levels')->restrictOnDelete();
            $table->foreignId('education_level_id')->constrained('education_levels')->restrictOnDelete();
            $table->foreignId('country_id')->constrained('countries')->restrictOnDelete();
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->text('address')->nullable();
            $table->boolean('is_remote')->default(false);
            $table->enum('remote_type', ['onsite', 'hybrid', 'remote'])->default('onsite');
            $table->decimal('salary_min', 12, 2)->nullable();
            $table->decimal('salary_max', 12, 2)->nullable();
            $table->char('salary_currency', 3)->default('PKR');
            $table->enum('salary_period', ['hour', 'day', 'month', 'year'])->default('month');
            $table->boolean('hide_salary')->default(false);
            $table->unsignedSmallInteger('vacancies')->default(1);
            $table->unsignedTinyInteger('min_experience_years')->default(0);
            $table->enum('status', ['draft', 'pending', 'approved', 'rejected', 'paused', 'closed', 'expired'])->default('draft')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('rejection_reason_code', 50)->nullable();
            $table->text('rejection_note')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamp('featured_until')->nullable();
            $table->boolean('is_urgent')->default(false);
            $table->enum('apply_method', ['internal', 'external_url', 'email'])->default('internal');
            $table->string('external_url')->nullable();
            $table->string('apply_email')->nullable();
            $table->boolean('requires_cover_letter')->default(false);
            $table->boolean('requires_resume')->default(true);
            $table->unsignedTinyInteger('quality_score')->default(0);
            $table->string('duplicate_hash', 64)->nullable()->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('applications_count')->default(0);
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['job_category_id', 'status']);
            $table->index(['city_id', 'status']);
            $table->index(['company_id', 'status']);
            $table->index(['status', 'expires_at']);
        });

        Schema::create('job_skill', function (Blueprint $table) {
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->boolean('is_required')->default(true);

            $table->primary(['job_id', 'skill_id']);
        });

        Schema::create('job_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip_hash', 64);
            $table->string('referrer')->nullable();
            $table->timestamps();

            $table->index(['job_id', 'created_at']);
        });

        Schema::create('job_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('reported_by')->constrained('users')->cascadeOnDelete();
            $table->string('reason_code', 50);
            $table->text('description')->nullable();
            $table->enum('status', ['pending', 'investigating', 'resolved', 'dismissed'])->default('pending');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resume_id')->constrained()->restrictOnDelete();
            $table->text('cover_letter_text')->nullable();
            $table->decimal('expected_salary', 12, 2)->nullable();
            $table->date('available_from')->nullable();
            $table->enum('status', ['applied', 'viewed', 'screening', 'shortlisted', 'interview', 'offered', 'hired', 'rejected', 'withdrawn'])->default('applied');
            $table->timestamp('status_updated_at')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->enum('source', ['easy_apply', 'standard', 'alert', 'recommended', 'external'])->default('standard');
            $table->boolean('is_viewed_by_employer')->default(false);
            $table->timestamp('viewed_at')->nullable();
            $table->string('rejection_reason_code', 50)->nullable();
            $table->text('rejection_message')->nullable();
            $table->timestamp('applied_at')->nullable()->useCurrent();
            $table->timestamps();

            $table->unique(['job_id', 'user_id']);
            $table->index(['company_id', 'status']);
            $table->index(['job_id', 'status']);
            $table->index(['user_id', 'applied_at']);
        });

        Schema::create('application_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 50)->nullable();
            $table->string('to_status', 50);
            $table->foreignId('changed_by')->constrained('users')->cascadeOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('screening_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->text('question');
            $table->enum('type', ['text', 'textarea', 'boolean', 'select', 'number'])->default('text');
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(true);
            $table->boolean('is_knockout')->default(false);
            $table->string('expected_answer')->nullable();
            $table->integer('sort_order')->default(0);
        });

        Schema::create('application_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('screening_question_id')->constrained()->cascadeOnDelete();
            $table->text('answer');
        });

        Schema::create('application_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('note');
            $table->timestamps();
        });

        Schema::create('saved_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'job_id']);
        });

        Schema::create('job_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('keywords')->nullable();
            $table->foreignId('job_category_id')->nullable()->constrained('job_categories')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('job_type_id')->nullable()->constrained('job_types')->nullOnDelete();
            $table->foreignId('experience_level_id')->nullable()->constrained('experience_levels')->nullOnDelete();
            $table->boolean('is_remote')->nullable();
            $table->decimal('salary_min', 12, 2)->nullable();
            $table->enum('frequency', ['daily', 'weekly'])->default('daily');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('email_suppressions', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->enum('reason', ['bounce', 'complaint', 'unsubscribe']);
            $table->timestamps();
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('channel', ['email', 'in_app'])->default('email');
            $table->string('type', 100);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('email_suppressions');
        Schema::dropIfExists('job_alerts');
        Schema::dropIfExists('saved_jobs');
        Schema::dropIfExists('application_notes');
        Schema::dropIfExists('application_answers');
        Schema::dropIfExists('screening_questions');
        Schema::dropIfExists('application_status_histories');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('job_reports');
        Schema::dropIfExists('job_views');
        Schema::dropIfExists('job_skill');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('cover_letters');
        Schema::dropIfExists('resumes');
        Schema::dropIfExists('candidate_profiles');
    }
};
