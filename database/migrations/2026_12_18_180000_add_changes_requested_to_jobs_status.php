<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->enum('status', ['draft', 'pending', 'changes_requested', 'approved', 'rejected', 'paused', 'closed', 'expired'])
                ->default('draft')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->enum('status', ['draft', 'pending', 'approved', 'rejected', 'paused', 'closed', 'expired'])
                ->default('draft')
                ->change();
        });
    }
};
