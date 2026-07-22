<?php

namespace App\Mail;

use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceIssued extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice) {}

    public function envelope(): Envelope
    {
        $company = Company::current();

        return new Envelope(
            subject: "Invoice {$this->invoice->number} from ".($company?->name ?? config('app.name')),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.invoice-issued',
            with: [
                'invoice' => $this->invoice,
                'company' => Company::current(),
            ],
        );
    }

    /**
     * Attach the stored PDF straight from the S3 disk.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromStorageDisk('s3', $this->invoice->pdf_path)
                ->as($this->invoice->number.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
