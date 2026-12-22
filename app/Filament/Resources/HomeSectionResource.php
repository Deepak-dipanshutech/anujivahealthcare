<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HomeSectionResource\Pages\ManageHomeSection;
use App\Models\HomeSection;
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

class HomeSectionResource extends Resource
{
    protected static ?string $model = HomeSection::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Storefront';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Home page';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\TextInput::make('key')->disabled(),
            F\TextInput::make('eyebrow')->label('Small label'),
            F\TextInput::make('heading'),
            F\Textarea::make('subheading'),
            F\Repeater::make('items')->schema([
                F\Select::make('icon')->options(array_combine($i = ['leaf', 'flask', 'shield', 'award', 'check', 'users'], $i))->required(),
                F\TextInput::make('title')->required(),
            ])->columns(2)->visible(fn ($record) => $record?->key === 'why'),
            F\Toggle::make('is_active'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')->reorderable('sort_order')->paginated(false)
            ->columns([
                C\TextColumn::make('key')->label('Section')->formatStateUsing(fn ($state) => Str::headline($state)),
                C\TextColumn::make('heading')->placeholder('—'),
                C\ToggleColumn::make('is_active')->label('Shown'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageHomeSection::route('/')];
    }
}
