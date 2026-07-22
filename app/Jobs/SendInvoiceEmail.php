<?php

namespace App\Jobs;

use App\Enums\InvoiceStatus;
use App\Mail\InvoiceIssued;
use App\Models\Invoice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Step 2 of the issuing chain: email the client with the stored PDF attached,
 * then mark the invoice sent. Idempotent — an already-sent invoice is never
 * re-emailed (re-issuing only regenerates the PDF in step 1).
 */
class SendInvoiceEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public Invoice $invoice) {}

    public function handle(): void
    {
        $invoice = $this->invoice->fresh('client');

        // Already issued once — do not send a duplicate email.
        if ($invoice->sent_at !== null) {
            return;
        }

        if (blank($invoice->client?->email)) {
            return;
        }

        Mail::to($invoice->client->email)->send(new InvoiceIssued($invoice));

        $invoice->forceFill([
            'status' => InvoiceStatus::Sent,
            'sent_at' => now(),
        ])->saveQuietly();
    }
}
