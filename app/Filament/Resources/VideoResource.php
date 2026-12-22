<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VideoResource\Pages\ManageVideo;
use App\Models\Video;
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

class VideoResource extends Resource
{
    protected static ?string $model = Video::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-play-circle';

    protected static string|\UnitEnum|null $navigationGroup = 'Storefront';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\TextInput::make('title')->required(),
            F\TextInput::make('url')->label('YouTube link')->url()->required(),
            F\Select::make('product_id')->relationship('product', 'name')->searchable()->preload(),
            F\TextInput::make('sort_order')->numeric()->default(0),
            F\Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                C\TextColumn::make('title')->searchable()->wrap(),
                C\TextColumn::make('product.name')->placeholder('—')->wrap(),
                C\ToggleColumn::make('is_active'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVideo::route('/')];
    }
}
