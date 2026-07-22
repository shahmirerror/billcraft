<?php

use App\Http\Controllers\DownloadInvoicePdf;
use Illuminate\Support\Facades\Route;

// Single-purpose deployment: the app IS the Filament panel.
Route::redirect('/', '/admin');

// Authenticated download that streams the stored PDF from object storage
// (the S3 endpoint is internal-only, so the app proxies the file).
Route::get('/invoices/{invoice}/pdf', DownloadInvoicePdf::class)
    ->middleware('auth')
    ->name('invoices.pdf');
