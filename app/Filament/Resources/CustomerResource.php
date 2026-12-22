<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages\ManageCustomer;
use App\Models\User;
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

class CustomerResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Customers';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\TextInput::make('name')->required(),
            F\TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
            F\TextInput::make('phone')->maxLength(20),
            F\TextInput::make('password')->password()->revealable()->minLength(8)
                ->required(fn ($operation) => $operation === 'create')->dehydrated(fn ($state) => filled($state)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                C\TextColumn::make('name')->searchable(),
                C\TextColumn::make('email')->searchable(),
                C\TextColumn::make('phone')->searchable(),
                C\TextColumn::make('role')->badge(),
                C\TextColumn::make('status')->badge()->color(fn ($state) => $state === 'active' ? 'success' : 'danger'),
                C\TextColumn::make('orders_count')->counts('orders')->label('Orders'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('toggle')
                    ->label(fn (User $record) => $record->status === 'active' ? 'Block' : 'Unblock')
                    ->requiresConfirmation()
                    ->hidden(fn (User $record) => $record->role === 'admin')
                    ->action(fn (User $record) => $record->forceFill(['status' => $record->status === 'active' ? 'inactive' : 'active'])->save()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCustomer::route('/')];
    }
}
