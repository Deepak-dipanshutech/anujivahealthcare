<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReviewResource\Pages\ManageReview;
use App\Models\Review;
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

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-star';

    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            F\Select::make('product_id')->relationship('product', 'name')->searchable()->preload(),
            F\TextInput::make('name')->required(),
            F\Select::make('rating')->options([5 => 5, 4 => 4, 3 => 3, 2 => 2, 1 => 1])->default(5)->required(),
            F\TextInput::make('title'),
            F\Textarea::make('comment')->required(),
            F\Select::make('status')->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'])->default('pending')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                C\TextColumn::make('name')->searchable(),
                C\TextColumn::make('product.name')->placeholder('—')->wrap(),
                C\TextColumn::make('rating'),
                C\TextColumn::make('comment')->limit(60)->wrap(),
                C\TextColumn::make('status')->badge()->color(fn ($state) => ['approved' => 'success', 'rejected' => 'danger'][$state] ?? 'warning'),
            ])
            ->filters([SelectFilter::make('status')->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'])])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageReview::route('/')];
    }
}
