<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The church's own colour, and whether the accent follows the church year (owner 2026-12-13: free, off by default). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('churches', function (Blueprint $t) {
            $t->string('colour', 7)->nullable();
            $t->boolean('church_year')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('churches', fn (Blueprint $t) => $t->dropColumn(['colour', 'church_year']));
    }
};
