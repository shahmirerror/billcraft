<?php

namespace App\Observers;

use App\Models\Company;
use App\Models\Invoice;
use App\Support\InvoiceNumberGenerator;

class InvoiceObserver
{
    public function __construct(private readonly InvoiceNumberGenerator $numbers) {}

    public function creating(Invoice $invoice): void
    {
        if (blank($invoice->number)) {
            $invoice->number = $this->numbers->next($invoice);
        }

        if (blank($invoice->currency)) {
            $invoice->currency = Company::query()->value('currency') ?? 'EUR';
        }
    }
}
