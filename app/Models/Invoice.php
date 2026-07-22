<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Observers\InvoiceObserver;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Searchable;

#[ObservedBy(InvoiceObserver::class)]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory, Searchable;

    protected $fillable = [
        'client_id',
        'number',
        'status',
        'currency',
        'issued_at',
        'due_at',
        'sent_at',
        'subtotal',
        'tax_rate',
        'tax_amount',
        'total',
        'pdf_path',
        'pdf_generated_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'issued_at' => 'date',
            'due_at' => 'date',
            'sent_at' => 'datetime',
            'pdf_generated_at' => 'datetime',
            'subtotal' => 'integer',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'integer',
            'total' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * Recalculate money columns from the line items. All values are integer
     * cents; tax is derived from the whole-invoice tax_rate percentage.
     */
    public function recalculateTotals(bool $persist = true): void
    {
        $subtotal = (int) $this->items()->sum('amount');
        $taxAmount = (int) round($subtotal * ((float) $this->tax_rate) / 100);

        $this->subtotal = $subtotal;
        $this->tax_amount = $taxAmount;
        $this->total = $subtotal + $taxAmount;

        if ($persist) {
            $this->saveQuietly();
        }
    }

    public function pdfIsAvailable(): bool
    {
        return filled($this->pdf_path);
    }

    /**
     * Full-text search document: invoice number, client name/company, and the
     * line-item descriptions.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        $this->loadMissing(['client', 'items']);

        return [
            'id' => (string) $this->id,
            'number' => $this->number,
            'status' => $this->status?->value,
            'client_name' => $this->client?->name,
            'client_company' => $this->client?->company_name,
            'items' => $this->items->pluck('description')->implode(' '),
        ];
    }
}
