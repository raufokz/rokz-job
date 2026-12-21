<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Companies no longer wait for a moderator before posting (spec §3.16).
 * Every company still waiting is opened; rejected and suspended ones stay as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('companies')->where('status', 'pending')->update(['status' => 'approved', 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Not reversible: which companies were pending is not recorded.
    }
};
