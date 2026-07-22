<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    public function definition(): array
    {
        $descriptions = [
            'Brand strategy workshop',
            'UI/UX design — mobile app',
            'Backend API development',
            'Frontend implementation (Vue)',
            'Monthly retainer — support & maintenance',
            'Cloud infrastructure setup',
            'Database performance audit',
            'Copywriting & content design',
            'Logo & identity package',
            'Technical consulting (hourly)',
            'Automated test suite build-out',
            'Security review',
        ];

        $quantity = fake()->numberBetween(1, 12);
        $unitPrice = fake()->numberBetween(2500, 250000); // integer cents

        return [
            'invoice_id' => Invoice::factory(),
            'description' => fake()->randomElement($descriptions),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'amount' => $quantity * $unitPrice,
            'sort_order' => 0,
        ];
    }
}
