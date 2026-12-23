<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // The new address someone asked for, until they open the link sent to it.
            $table->string('pending_email')->nullable()->after('email_verified_at');
            $table->string('timezone', 50)->default('Asia/Karachi')->change();
        });

        // Nobody could choose a timezone before now, so UTC only ever meant "the default".
        DB::table('users')->where('timezone', 'UTC')->update(['timezone' => 'Asia/Karachi']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('pending_email');
            $table->string('timezone', 50)->default('UTC')->change();
        });
    }
};
