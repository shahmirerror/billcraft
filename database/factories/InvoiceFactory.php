<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        $issuedAt = Carbon::instance(fake()->dateTimeBetween('-6 months', 'now'));

        return [
            'client_id' => Client::factory(),
            'status' => InvoiceStatus::Draft,
            'currency' => 'EUR',
            'issued_at' => $issuedAt,
            'due_at' => $issuedAt->copy()->addDays(14),
            'sent_at' => null,
            'tax_rate' => fake()->randomElement([0, 19, 21]),
        ];
    }
}
