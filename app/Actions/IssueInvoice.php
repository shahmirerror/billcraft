<?php

namespace App\Actions;

use App\Jobs\GenerateInvoicePdf;
use App\Jobs\SendInvoiceEmail;
use App\Models\Invoice;
use Illuminate\Support\Facades\Bus;

/**
 * Dispatches the queued, chained issuing pipeline: render + store the PDF,
 * then email the client and mark the invoice sent. Runs on the worker.
 */
class IssueInvoice
{
    public function __invoke(Invoice $invoice): void
    {
        Bus::chain([
            new GenerateInvoicePdf($invoice),
            new SendInvoiceEmail($invoice),
        ])->dispatch();
    }
}
