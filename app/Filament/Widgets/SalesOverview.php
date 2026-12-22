<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $valid = fn () => Order::whereNotIn('order_status', ['cancelled', 'awaiting_payment']);

        return [
            Stat::make('Orders today', $valid()->whereDate('created_at', today())->count()),
            Stat::make('To be shipped', Order::whereIn('order_status', ['pending', 'confirmed', 'processing'])->count()),
            Stat::make('Sales, last 30 days', '₹'.number_format((float) $valid()->where('created_at', '>=', now()->subDays(30))->sum('total_amount'))),
            Stat::make('Refunds due (cancelled but paid)', Order::where('order_status', 'cancelled')->where('payment_status', 'paid')->count()),
            Stat::make('Low stock (10 or less)', Product::where('is_active', true)->where('stock', '<=', 10)->count()),
        ];
    }
}
