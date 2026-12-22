<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrders extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->latest()->limit(8))
            ->paginated(false)
            ->columns([
                TextColumn::make('order_number'),
                TextColumn::make('customer_name'),
                TextColumn::make('total_amount')->money('INR'),
                TextColumn::make('order_status')->badge()->formatStateUsing(fn ($state) => Order::STATUSES[$state] ?? $state),
                TextColumn::make('created_at')->dateTime('d M, h:i A'),
            ])
            ->recordActions([Action::make('open')->url(fn (Order $record) => OrderResource::getUrl('edit', ['record' => $record]))]);
    }
}
