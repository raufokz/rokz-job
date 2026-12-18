<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_reports', function (Blueprint $table) {
            $table->unique(['job_id', 'reported_by'], 'job_reports_job_reporter_unique');
            $table->index(['status', 'created_at'], 'job_reports_status_created_index');
        });
    }

    public function down(): void
    {
        Schema::table('job_reports', function (Blueprint $table) {
            $table->dropUnique('job_reports_job_reporter_unique');
            $table->dropIndex('job_reports_status_created_index');
        });
    }
};
