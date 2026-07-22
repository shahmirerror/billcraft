<?php

use App\Actions\IssueInvoice;
use App\Enums\InvoiceStatus;
use App\Jobs\GenerateInvoicePdf;
use App\Jobs\SendInvoiceEmail;
use App\Mail\InvoiceIssued;
use App\Models\Client;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Company::factory()->create(['currency' => 'EUR', 'invoice_prefix' => 'INV']);
});

function makeDraftInvoice(array $attributes = []): Invoice
{
    $client = Client::factory()->create();

    $invoice = Invoice::create(array_merge([
        'client_id' => $client->id,
        'status' => InvoiceStatus::Draft,
        'currency' => 'EUR',
        'issued_at' => now(),
        'due_at' => now()->addDays(14),
        'tax_rate' => 19,
    ], $attributes));

    InvoiceItem::factory(2)->for($invoice)->create();
    $invoice->recalculateTotals();

    return $invoice->refresh();
}

it('dispatches GenerateInvoicePdf then SendInvoiceEmail as a chain', function () {
    Bus::fake();

    app(IssueInvoice::class)(makeDraftInvoice());

    Bus::assertChained([
        GenerateInvoicePdf::class,
        SendInvoiceEmail::class,
    ]);
});

it('renders + stores the PDF, emails the client, and marks the invoice sent', function () {
    Storage::fake('s3');
    Mail::fake();

    $invoice = makeDraftInvoice();

    (new GenerateInvoicePdf($invoice))->handle();
    (new SendInvoiceEmail($invoice))->handle();

    $invoice->refresh();
    $path = "invoices/{$invoice->issued_at->year}/{$invoice->number}.pdf";

    Storage::disk('s3')->assertExists($path);

    expect($invoice->pdf_path)->toBe($path)
        ->and($invoice->pdf_generated_at)->not->toBeNull()
        ->and($invoice->status)->toBe(InvoiceStatus::Sent)
        ->and($invoice->sent_at)->not->toBeNull();

    Mail::assertSent(InvoiceIssued::class, fn (InvoiceIssued $mail) => $mail->hasTo($invoice->client->email)
        && $mail->invoice->is($invoice));
});

it('regenerates the PDF but never re-emails an already-sent invoice', function () {
    Storage::fake('s3');
    Mail::fake();

    $invoice = makeDraftInvoice([
        'status' => InvoiceStatus::Sent,
        'sent_at' => now(),
    ]);

    (new GenerateInvoicePdf($invoice))->handle();
    (new SendInvoiceEmail($invoice))->handle();

    Storage::disk('s3')->assertExists("invoices/{$invoice->issued_at->year}/{$invoice->number}.pdf");
    Mail::assertNothingSent();
});

it('retries three times with backoff on failure', function () {
    $job = new GenerateInvoicePdf(makeDraftInvoice());

    expect($job->tries)->toBe(3)
        ->and($job->backoff)->toBe([10, 30, 60]);
});
