<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What the scam and duplicate checks found when the job was submitted. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->json('moderation_flags')->nullable()->after('quality_score');
            $table->timestamp('submitted_at')->nullable()->after('moderation_flags');
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropColumn(['moderation_flags', 'submitted_at']);
        });
    }
};
