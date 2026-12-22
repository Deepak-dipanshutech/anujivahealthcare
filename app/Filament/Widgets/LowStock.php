<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStock extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Low stock (10 or less; below zero means oversold)';

    public static function canView(): bool
    {
        return Product::active()->where('stock', '<=', 10)->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Product::active()->where('stock', '<=', 10)->orderBy('stock'))
            ->columns([TextColumn::make('name')->wrap(), TextColumn::make('stock')])
            ->recordActions([Action::make('open')->url(fn (Product $record) => ProductResource::getUrl('edit', ['record' => $record]))]);
    }
}
