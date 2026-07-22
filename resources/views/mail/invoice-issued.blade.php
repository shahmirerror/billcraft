@php
    $currency = $invoice->currency ?: ($company?->currency ?? 'EUR');
    $total = number_format(((int) $invoice->total) / 100, 2).' '.$currency;
@endphp
<x-mail::message>
# Invoice {{ $invoice->number }}

Dear {{ $invoice->client?->name }},

Please find attached invoice **{{ $invoice->number }}** for **{{ $total }}**,
issued by {{ $company?->name ?? config('app.name') }}.

@if ($invoice->due_at)
Payment is due by **{{ $invoice->due_at->format('d M Y') }}**.
@endif

The PDF is attached to this email for your records.

Thanks,<br>
{{ $company?->name ?? config('app.name') }}
</x-mail::message>
