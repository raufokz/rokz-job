<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            // MySQL FULLTEXT is the MVP search driver (JobSearchService).
            $table->fullText(['title', 'description', 'requirements'], 'jobs_search_fulltext');
            $table->index(['status', 'remote_type'], 'jobs_status_remote_type_index');
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropFullText('jobs_search_fulltext');
            $table->dropIndex('jobs_status_remote_type_index');
        });
    }
};
