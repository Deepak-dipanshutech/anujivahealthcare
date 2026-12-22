<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContactMessageResource\Pages\ManageContactMessage;
use App\Models\ContactMessage;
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

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Messages';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\TextInput::make('name')->disabled(),
            F\TextInput::make('email')->disabled(),
            F\TextInput::make('phone')->disabled(),
            F\TextInput::make('subject')->disabled(),
            F\Textarea::make('message')->disabled()->rows(6),
            F\Toggle::make('is_read'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                C\TextColumn::make('created_at')->dateTime('d M Y H:i'),
                C\TextColumn::make('type')->badge(),
                C\TextColumn::make('name')->searchable(),
                C\TextColumn::make('phone')->searchable(),
                C\TextColumn::make('subject')->placeholder('—')->limit(40),
                C\ToggleColumn::make('is_read')->label('Read'),
            ])
            ->recordActions([EditAction::make()->label('Open'), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageContactMessage::route('/')];
    }
}
