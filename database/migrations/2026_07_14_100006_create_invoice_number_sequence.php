<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Globally sequential, race-safe invoice numbers are backed by a native
 * PostgreSQL sequence. nextval() is atomic under concurrency, so no two
 * transactions can ever draw the same value — this is the DB-level guarantee
 * the spec requires (never max()+1 in PHP).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Native sequences are a PostgreSQL feature (production). The sqlite
        // test database has no equivalent; the generator falls back there.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE SEQUENCE IF NOT EXISTS invoice_number_seq START WITH 1 INCREMENT BY 1');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP SEQUENCE IF EXISTS invoice_number_seq');
        }
    }
};
