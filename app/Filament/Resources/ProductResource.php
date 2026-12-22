<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components as F;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns as C;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static string|\UnitEnum|null $navigationGroup = 'Catalogue';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make()->columnSpanFull()->tabs([
                Tab::make('Basic')->columns(2)->schema([
                    F\TextInput::make('name')->required()->maxLength(255)->columnSpanFull()->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, $set, $operation) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                    F\TextInput::make('slug')->required()->alphaDash()->unique(ignoreRecord: true),
                    F\Select::make('category_id')->relationship('category', 'name')->preload()->searchable(),
                    F\TextInput::make('volume')->maxLength(60)->helperText('e.g. 500 mL, 60 Capsules'),
                    F\TextInput::make('price')->label('MRP (₹)')->numeric()->minValue(0)->required(),
                    F\TextInput::make('sale_price')->label('Selling price (₹)')->numeric()->minValue(0)
                        ->helperText('Used when the product has no packs.'),
                    F\TextInput::make('stock')->integer()->minValue(0)->default(0)->required(),
                    F\Toggle::make('is_active')->label('Visible in shop')->default(true),
                    F\Toggle::make('is_featured')->label('Show in Best Sellers')->live(),
                    F\TextInput::make('bestseller_order')->label('Best seller position')->integer()->minValue(1)->visible(fn ($get) => (bool) $get('is_featured'))
                        ->helperText('1 = first on the home page. Leave empty to show after the numbered ones.'),
                    F\TextInput::make('collection_order')->label('Collection position')->integer()->minValue(1)
                        ->helperText('Place in the "All" tab of Shop our collections on the home page: 1 = first. Leave empty to show after the numbered ones.'),
                    F\Toggle::make('is_combo')->label('Combo product')->live(),
                    F\Select::make('comboItems')->label('Products in this combo')->relationship('comboItems', 'name', fn ($query) => $query->where('products.is_combo', false))
                        ->multiple()->preload()->searchable()->visible(fn ($get) => (bool) $get('is_combo'))->columnSpanFull()
                        ->helperText('Shown on the combo page as "What is in this combo", each with its photo and a link.'),
                    F\TextInput::make('variant_group')->label('Size group')->alphaDash()->maxLength(60)
                        ->datalist(fn () => Product::whereNotNull('variant_group')->distinct()->orderBy('variant_group')->pluck('variant_group')->all())
                        ->helperText('Give the same group name to every size of one product (e.g. sea-buckthorn). The shop then shows it as one product with size buttons named by "Volume" above. Leave empty for a normal product.'),
                    F\TextInput::make('variant_sort')->label('Size order')->integer()->minValue(0)->default(0)
                        ->helperText('1 = smallest size, 2 = next, and so on.'),
                ]),
                Tab::make('Packs & prices')->schema([
                    F\Repeater::make('packs')->relationship()->columns(3)->defaultItems(0)->addActionLabel('Add pack')
                        ->helperText('Leave empty to sell at the selling price only.')
                        ->schema([
                            F\TextInput::make('label')->required()->maxLength(80)->placeholder('2 Months'),
                            F\TextInput::make('units')->integer()->minValue(1)->maxValue(100)->required()
                                ->helperText('Bottles / boxes in this pack')->distinct(),
                            F\TextInput::make('badge')->maxLength(40),
                            F\TextInput::make('regular_price')->label('Regular price (₹)')->numeric()->minValue(0)->required(),
                            F\TextInput::make('price')->label('Offer price (₹)')->numeric()->minValue(1)->required()->lte('regular_price'),
                            F\Toggle::make('is_active')->default(true),
                        ]),
                ]),
                Tab::make('Images')->schema([
                    F\FileUpload::make('image')->label('Main image')->image()->disk('uploads')->directory('products')->visibility('public')->maxSize(4096),
                    F\Repeater::make('images')->label('Gallery')->relationship()->orderColumn('sort_order')->grid(3)->defaultItems(0)
                        ->schema([
                            F\FileUpload::make('path')->hiddenLabel()->image()->disk('uploads')->directory('products')->visibility('public')->maxSize(4096)->required(),
                        ]),
                ]),
                Tab::make('Details')->schema([
                    F\Textarea::make('short_description')->rows(3),
                    F\RichEditor::make('description'),
                    F\Textarea::make('key_ingredients')->rows(4),
                    F\Textarea::make('health_benefits')->rows(4),
                    F\Textarea::make('dosage')->rows(3),
                ]),
                Tab::make('FAQs')->schema([
                    F\Repeater::make('faqs')->relationship()->orderColumn('sort_order')->defaultItems(0)->collapsed()
                        ->itemLabel(fn (array $state) => $state['question'] ?? null)
                        ->schema([
                            F\TextInput::make('question')->required(),
                            F\Textarea::make('answer')->required(),
                        ]),
                ]),
                Tab::make('SEO')->schema([
                    F\TextInput::make('meta_title'),
                    F\Textarea::make('meta_keywords'),
                    F\Textarea::make('meta_description'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                C\ImageColumn::make('image')->disk('uploads')->visibility('public')->imageSize(48),
                C\TextColumn::make('name')->searchable()->wrap(),
                C\TextColumn::make('category.name')->placeholder('—'),
                C\TextColumn::make('variant_group')->label('Size group')->badge()->placeholder('—')->sortable(),
                C\TextColumn::make('sale_price')->label('Price')->money('INR')->sortable(),
                C\TextColumn::make('packs_count')->counts('packs')->label('Packs'),
                C\TextColumn::make('stock')->sortable()->badge()->color(fn ($state) => $state <= 0 ? 'danger' : ($state <= 10 ? 'warning' : 'success')),
                C\ToggleColumn::make('is_featured')->label('Best seller'),
                C\TextInputColumn::make('collection_order')->label('Collection position')->type('number')->sortable()->rules(['nullable', 'integer', 'min:1'])
                    ->tooltip('Place in the All tab of Shop our collections on the home page: 1 = first. Empty = after the numbered ones.'),
                C\TextInputColumn::make('bestseller_order')->label('Best seller position')->type('number')->sortable()->rules(['nullable', 'integer', 'min:1'])
                    ->tooltip('Place in Best Sellers on the home page: 1 = first. Empty = after the numbered ones.'),
                C\ToggleColumn::make('is_active')->label('Visible'),
            ])
            ->filters([SelectFilter::make('category_id')->relationship('category', 'name')->label('Category')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
