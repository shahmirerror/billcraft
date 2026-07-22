<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InvoiceNumberGenerator
{
    /**
     * Draw the next globally-sequential number, e.g. INV-2026-0001.
     *
     * The counter comes from a PostgreSQL sequence (nextval is atomic), so
     * concurrent inserts never collide — the race-safety lives in the DB,
     * not in PHP.
     */
    public function next(Invoice $invoice): string
    {
        $prefix = Company::query()->value('invoice_prefix') ?? 'INV';
        $year = ($invoice->issued_at ? Carbon::parse($invoice->issued_at) : Carbon::now())->year;

        return sprintf('%s-%d-%04d', $prefix, $year, $this->nextSequence());
    }

    private function nextSequence(): int
    {
        // Production: atomic PostgreSQL sequence — no two concurrent inserts
        // can draw the same value.
        if (DB::getDriverName() === 'pgsql') {
            return (int) DB::selectOne("SELECT nextval('invoice_number_seq') AS n")->n;
        }

        // Portable fallback for the sqlite test database only (no concurrency).
        return (int) (Invoice::query()->max('id') ?? 0) + 1;
    }
}
