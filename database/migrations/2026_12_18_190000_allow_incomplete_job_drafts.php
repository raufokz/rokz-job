<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The posting wizard saves a draft after step 1, before the description and
 * location exist. PublishJob refuses to submit a job without them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->longText('description')->nullable()->change();
            $table->foreignId('city_id')->nullable()->change();
            $table->foreignId('country_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->longText('description')->nullable(false)->change();
            $table->foreignId('city_id')->nullable(false)->change();
            $table->foreignId('country_id')->nullable(false)->change();
        });
    }
};
