<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CouponResource\Pages\ManageCoupon;
use App\Models\Coupon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components as F;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns as C;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-ticket';

    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\TextInput::make('code')->required()->unique(ignoreRecord: true)->maxLength(40)->dehydrateStateUsing(fn ($state) => strtoupper(trim($state))),
            F\Select::make('type')->options(['flat' => 'Flat ₹', 'percent' => 'Percent %'])->default('flat')->required(),
            F\TextInput::make('value')->numeric()->minValue(0)->required(),
            F\TextInput::make('min_order')->numeric()->minValue(0)->default(0),
            F\TextInput::make('max_discount')->numeric()->minValue(0),
            F\DateTimePicker::make('starts_at'),
            F\DateTimePicker::make('ends_at'),
            F\TextInput::make('usage_limit')->integer()->minValue(1),
            F\Toggle::make('first_order_only')->label('First order only')->helperText('Only customers who have not placed an order before (matched by account, e-mail or phone).'),
            F\Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                C\TextColumn::make('code')->searchable(),
                C\TextColumn::make('type'),
                C\TextColumn::make('value'),
                C\IconColumn::make('first_order_only')->label('First order')->boolean(),
                C\TextColumn::make('used_count')->label('Used'),
                C\ToggleColumn::make('is_active'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCoupon::route('/')];
    }
}
