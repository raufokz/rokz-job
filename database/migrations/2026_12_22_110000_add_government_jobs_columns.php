<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Government jobs (spec §3.17): a department is a company flagged is_government, and every
 * government job names the official advertisement it was copied from.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->boolean('is_government')->default(false)->after('is_verified')->index();
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->string('source_url', 500)->nullable()->after('apply_email');
            $table->string('source_reference', 200)->nullable()->after('source_url');
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropColumn(['source_url', 'source_reference']);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['is_government']);
            $table->dropColumn('is_government');
        });
    }
};
