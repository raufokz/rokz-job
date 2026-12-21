<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Spec §11 names this table candidate_blocked_companies.
    public function up(): void
    {
        Schema::rename('candidate_company_blocks', 'candidate_blocked_companies');
    }

    public function down(): void
    {
        Schema::rename('candidate_blocked_companies', 'candidate_company_blocks');
    }
};
