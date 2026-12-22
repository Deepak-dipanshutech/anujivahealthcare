<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use Filament\Actions\EditAction;
use Filament\Forms\Components as F;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns as C;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'order_number';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        $money = fn (string $name, string $label) => TextEntry::make($name)->label($label)->money('INR');

        return $schema->components([
            Section::make('Status')->columns(3)->columnSpanFull()->schema([
                F\Select::make('order_status')->options(Order::STATUSES)->required(),
                F\Select::make('payment_status')->options(Order::PAYMENT_STATUSES)->required(),
                F\TextInput::make('tracking_note')->helperText('Shown to the customer on order tracking.')->maxLength(255),
            ]),
            Section::make('Customer')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('customer_name'),
                TextEntry::make('customer_phone'),
                TextEntry::make('customer_email')->placeholder('—'),
                TextEntry::make('shipping_address')->columnSpanFull()
                    ->formatStateUsing(fn (Order $record) => "{$record->shipping_address}, {$record->city}, {$record->state} - {$record->postal_code}"),
                TextEntry::make('payment_method')->badge(),
                TextEntry::make('razorpay_payment_id')->label('Razorpay payment')->placeholder('—'),
                TextEntry::make('created_at')->label('Placed on')->dateTime('d M Y, h:i A'),
            ]),
            Section::make('Items')->columnSpanFull()->schema([
                RepeatableEntry::make('items')->hiddenLabel()->columns(5)->schema([
                    TextEntry::make('product_name')->label('Product')->columnSpan(2),
                    TextEntry::make('pack_label')->label('Pack')->placeholder('—'),
                    TextEntry::make('quantity')->label('Qty'),
                    TextEntry::make('total_price')->label('Amount')->money('INR'),
                ]),
            ]),
            Section::make('Totals')->columns(5)->columnSpanFull()->schema([
                $money('subtotal', 'Subtotal'),
                $money('discount_amount', 'Discount'),
                $money('shipping_cost', 'Shipping'),
                $money('cod_fee', 'COD fee'),
                $money('total_amount', 'Total'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                C\TextColumn::make('order_number')->searchable(),
                C\TextColumn::make('created_at')->label('Date')->dateTime('d M Y')->sortable(),
                C\TextColumn::make('customer_name')->searchable(),
                C\TextColumn::make('order_status')->badge()->formatStateUsing(fn ($state) => Order::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['delivered' => 'success', 'cancelled' => 'danger', 'shipped' => 'info'][$state] ?? 'warning'),
                C\TextColumn::make('customer_phone')->searchable(),
                C\TextColumn::make('total_amount')->money('INR')->sortable(),
                C\TextColumn::make('payment_method')->badge(),
                C\TextColumn::make('payment_status')->badge()->formatStateUsing(fn ($state) => Order::PAYMENT_STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['paid' => 'success', 'failed' => 'danger', 'refunded' => 'gray'][$state] ?? 'warning'),
            ])
            ->filters([
                SelectFilter::make('order_status')->options(Order::STATUSES),
                SelectFilter::make('payment_status')->options(Order::PAYMENT_STATUSES),
                SelectFilter::make('payment_method')->options(['cod' => 'COD', 'razorpay' => 'Online']),
            ])
            ->recordActions([EditAction::make()->label('Open')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'edit' => Pages\EditOrder::route('/{record}'),
        ];
    }
}
