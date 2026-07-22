<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/**
 * Step 1 of the issuing chain: render the invoice to PDF and store it in
 * object storage. Idempotent — re-running overwrites the same S3 key.
 */
class GenerateInvoicePdf implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public Invoice $invoice) {}

    public function handle(): void
    {
        $invoice = $this->invoice->fresh(['client', 'items']);
        $year = ($invoice->issued_at ?? now())->year;
        $path = "invoices/{$year}/{$invoice->number}.pdf";

        $pdf = Pdf::loadView('invoices.pdf', [
            'invoice' => $invoice,
            'company' => Company::current(),
        ]);

        Storage::disk('s3')->put($path, $pdf->output());

        $invoice->forceFill([
            'pdf_path' => $path,
            'pdf_generated_at' => now(),
        ])->saveQuietly();
    }
}
