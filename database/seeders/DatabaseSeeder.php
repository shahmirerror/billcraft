<?php

namespace Database\Seeders;

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    // NOTE: deliberately NOT using WithoutModelEvents — the invoice numbering
    // and totals observers must fire while seeding.
    public function run(): void
    {
        // Bulk-load without firing a synchronous search-index write per row
        // (that would be slow and would abort the seed if the engine hiccups).
        // The searchable indexes are (re)built afterwards via `scout:import`.
        Invoice::disableSearchSyncing();
        Client::disableSearchSyncing();

        $company = Company::query()->firstOr(fn () => Company::factory()->create([
            'name' => 'Northwind Studio',
            'address' => "12 Harbour Lane\n1010 Vienna",
            'currency' => 'EUR',
            'invoice_prefix' => 'INV',
        ]));

        User::query()->updateOrCreate(
            ['email' => 'owner@invoicehub.test'],
            [
                'name' => 'Olivia Owner',
                'password' => Hash::make('password'),
                'role' => UserRole::Owner,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'member@invoicehub.test'],
            [
                'name' => 'Marty Member',
                'password' => Hash::make('password'),
                'role' => UserRole::Member,
                'email_verified_at' => now(),
            ]
        );

        // Idempotent reseed: clear transactional data and restart the
        // invoice-number sequence so a re-run yields a clean dataset.
        Invoice::query()->delete(); // cascades to invoice_items
        Client::query()->delete();
        DB::statement("SELECT setval('invoice_number_seq', 1, false)");

        $clients = Client::factory(10)->create();

        // Weighted status mix so the panel looks like a real, active workspace.
        $statuses = [
            InvoiceStatus::Paid, InvoiceStatus::Paid, InvoiceStatus::Paid,
            InvoiceStatus::Sent, InvoiceStatus::Sent,
            InvoiceStatus::Overdue,
            InvoiceStatus::Draft,
        ];

        $target = fake()->numberBetween(60, 80);

        for ($i = 0; $i < $target; $i++) {
            $status = fake()->randomElement($statuses);

            // Bias a handful of paid invoices into the current month so the
            // "revenue this month" widget always has something to show.
            $issuedAt = ($status === InvoiceStatus::Paid && $i % 9 === 0)
                ? Carbon::now()->subDays(fake()->numberBetween(0, 20))
                : Carbon::instance(fake()->dateTimeBetween('-6 months', 'now'));

            $invoice = Invoice::create([
                'client_id' => $clients->random()->id,
                'status' => $status,
                'currency' => $company->currency,
                'issued_at' => $issuedAt,
                'due_at' => match ($status) {
                    InvoiceStatus::Overdue => $issuedAt->copy()->subDays(fake()->numberBetween(5, 40)),
                    default => $issuedAt->copy()->addDays(14),
                },
                'sent_at' => $status === InvoiceStatus::Draft ? null : $issuedAt->copy()->addHours(2),
                'tax_rate' => fake()->randomElement([0, 19, 21]),
            ]);

            InvoiceItem::factory(fake()->numberBetween(1, 5))
                ->for($invoice)
                ->sequence(fn ($seq) => ['sort_order' => $seq->index])
                ->create();

            // Observers recalc on each item save; force a final settle.
            $invoice->recalculateTotals();
        }
    }
}
