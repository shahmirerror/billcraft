<?php

namespace App\Filament\Widgets;

use App\Enums\InvoiceStatus;
use App\Models\Company;
use App\Models\Invoice;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class InvoiceStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $currency = Company::query()->value('currency') ?? 'EUR';

        $revenueThisMonth = (int) Invoice::query()
            ->where('status', InvoiceStatus::Paid)
            ->whereBetween('issued_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total');

        $outstanding = (int) Invoice::query()
            ->whereIn('status', [InvoiceStatus::Sent, InvoiceStatus::Overdue])
            ->sum('total');

        $overdueCount = Invoice::query()
            ->where('status', InvoiceStatus::Overdue)
            ->count();

        return [
            Stat::make('Revenue this month', Number::currency($revenueThisMonth / 100, $currency))
                ->description('Paid invoices, current month')
                ->descriptionIcon('heroicon-o-banknotes')
                ->color('success'),
            Stat::make('Outstanding', Number::currency($outstanding / 100, $currency))
                ->description('Sent + overdue, awaiting payment')
                ->descriptionIcon('heroicon-o-clock')
                ->color('warning'),
            Stat::make('Overdue', (string) $overdueCount)
                ->description('Invoices past their due date')
                ->descriptionIcon('heroicon-o-exclamation-triangle')
                ->color($overdueCount > 0 ? 'danger' : 'gray'),
        ];
    }
}
