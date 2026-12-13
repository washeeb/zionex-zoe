<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Off-site copies of backups (owner 2026-12-13: free in Zoe): the places each backup is copied to after it is made
 * (a USB drive or second disk, S3-compatible storage, Google Drive, another server by SFTP). Each server keeps its own
 * list; the settings (keys, passwords) are encrypted with the server's key.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_destinations', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name', 80);
            $t->string('type', 10); // folder, s3, gdrive, sftp
            $t->text('config'); // encrypted JSON
            $t->unsignedSmallInteger('keep')->default(14); // newest copies kept there
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_ok_at')->nullable();
            $t->string('last_error', 255)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::table('backup_runs', function (Blueprint $t) {
            $t->jsonb('copies')->default('[]'); // [{id, name, ok, error}] one per destination
        });
    }

    public function down(): void
    {
        Schema::table('backup_runs', fn (Blueprint $t) => $t->dropColumn('copies'));
        Schema::dropIfExists('backup_destinations');
    }
};
