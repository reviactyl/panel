<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('backups', function (Blueprint $table) {
            $table->renameColumn('sha256_hash', 'checksum');
        });

        // Use the database agnostic concatenation operator for SQLite and fall back to
        // CONCAT() for MySQL/MariaDB and PostgreSQL. Versions of SQLite before 3.44 do
        // not provide a CONCAT() function, so a raw CONCAT() statement fails there.
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::update("UPDATE backups SET checksum = 'sha256:' || checksum");
        } else {
            DB::update("UPDATE backups SET checksum = CONCAT('sha256:', checksum)");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('backups', function (Blueprint $table) {
            $table->renameColumn('checksum', 'sha256_hash');
        });

        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::update('UPDATE backups SET sha256_hash = substr(sha256_hash, 8)');
        } else {
            DB::update('UPDATE backups SET sha256_hash = SUBSTRING(sha256_hash, 8)');
        }
    }
};
