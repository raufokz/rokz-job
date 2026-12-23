<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The PDF exactly as it was sent: a built CV can be edited after applying. Null for uploaded CVs, which never change. */
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('resume_file_path')->nullable()->after('resume_id');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn('resume_file_path');
        });
    }
};
