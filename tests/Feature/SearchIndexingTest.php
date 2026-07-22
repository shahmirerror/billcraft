<?php

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\InvoiceItem;

// These cover the search DOCUMENTS the models hand to Scout/Meilisearch —
// the shape most likely to silently drift and break global search. The engine
// itself is null in the test env (SCOUT_DRIVER=null), so no index is touched.

beforeEach(function () {
    Company::factory()->create(['currency' => 'EUR', 'invoice_prefix' => 'INV']);
});

it('indexes a client by name, company, and email', function () {
    $client = Client::factory()->create([
        'name' => 'Ada Lovelace',
        'company_name' => 'Analytical Engines Ltd',
        'email' => 'ada@analytical.test',
    ]);

    expect($client->toSearchableArray())->toBe([
        'id' => (string) $client->id,
        'name' => 'Ada Lovelace',
        'company_name' => 'Analytical Engines Ltd',
        'email' => 'ada@analytical.test',
    ]);
});

it('indexes an invoice with its number, client, and line-item descriptions', function () {
    $client = Client::factory()->create([
        'name' => 'Grace Hopper',
        'company_name' => 'Compiler Works',
    ]);

    $invoice = Invoice::create([
        'client_id' => $client->id,
        'status' => InvoiceStatus::Draft,
        'currency' => 'EUR',
        'issued_at' => now(),
        'due_at' => now()->addDays(14),
        'tax_rate' => 19,
    ]);

    InvoiceItem::factory()->for($invoice)->create(['description' => 'Backend API development']);
    InvoiceItem::factory()->for($invoice)->create(['description' => 'Security review']);

    $document = $invoice->fresh()->toSearchableArray();

    expect($document['id'])->toBe((string) $invoice->id)
        ->and($document['number'])->toBe($invoice->number)
        ->and($document['status'])->toBe(InvoiceStatus::Draft->value)
        ->and($document['client_name'])->toBe('Grace Hopper')
        ->and($document['client_company'])->toBe('Compiler Works')
        ->and($document['items'])->toBe('Backend API development Security review');
});

it('makes a client searchable by the invoice document for its own invoices', function () {
    $client = Client::factory()->create(['name' => 'Katherine Johnson']);

    $invoice = Invoice::create([
        'client_id' => $client->id,
        'status' => InvoiceStatus::Draft,
        'currency' => 'EUR',
        'issued_at' => now(),
        'due_at' => now()->addDays(14),
        'tax_rate' => 0,
    ]);

    // The invoice carries the client's name so searching a client surfaces
    // their invoices (InvoiceResource::getGloballySearchableAttributes).
    expect($invoice->toSearchableArray()['client_name'])->toBe('Katherine Johnson');
});
