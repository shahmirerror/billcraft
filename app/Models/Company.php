<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'logo_path',
        'currency',
        'invoice_prefix',
    ];

    /**
     * The single workspace company (one row per deployment).
     */
    public static function current(): ?self
    {
        return static::query()->orderBy('id')->first();
    }
}
