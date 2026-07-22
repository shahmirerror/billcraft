<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadInvoicePdf extends Controller
{
    public function __invoke(Invoice $invoice): StreamedResponse
    {
        abort_unless(
            $invoice->pdfIsAvailable() && Storage::disk('s3')->exists($invoice->pdf_path),
            404,
        );

        return Storage::disk('s3')->download($invoice->pdf_path, $invoice->number.'.pdf');
    }
}
