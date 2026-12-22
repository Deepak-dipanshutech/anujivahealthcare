<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PageResource\Pages\ManagePage;
use App\Models\Page;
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

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Storefront';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\TextInput::make('title')->required(),
            F\TextInput::make('slug')->required()->alphaDash()->unique(ignoreRecord: true),
            F\RichEditor::make('body')->columnSpanFull(),
            F\TextInput::make('meta_title'),
            F\Textarea::make('meta_description'),
            F\Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                C\TextColumn::make('title'),
                C\TextColumn::make('slug'),
                C\ToggleColumn::make('is_active'),
            ])
            ->recordActions([EditAction::make()->slideOver(), DeleteAction::make()]);
    }

    /** The four pages are fixed; the admin edits them but does not add new ones. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManagePage::route('/')];
    }
}
