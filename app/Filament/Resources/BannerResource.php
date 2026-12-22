<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages\ManageBanner;
use App\Models\Banner;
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

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static string|\UnitEnum|null $navigationGroup = 'Storefront';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\FileUpload::make('image')->image()->disk('uploads')->directory('banners')->visibility('public')->maxSize(4096)->required(),
            F\FileUpload::make('mobile_image')->image()->disk('uploads')->directory('banners')->visibility('public')->maxSize(4096),
            F\TextInput::make('title'),
            F\TextInput::make('subtitle'),
            F\TextInput::make('link')->helperText('e.g. /product/smile-care or /shop'),
            F\TextInput::make('sort_order')->numeric()->default(0),
            F\Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                C\ImageColumn::make('image')->disk('uploads')->visibility('public')->imageHeight(50)->imageWidth(130),
                C\TextColumn::make('title')->placeholder('—'),
                C\TextColumn::make('link')->placeholder('—'),
                C\ToggleColumn::make('is_active'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBanner::route('/')];
    }
}
