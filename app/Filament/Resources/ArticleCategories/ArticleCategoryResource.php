<?php

namespace App\Filament\Resources\ArticleCategories;

use App\Filament\Resources\ArticleCategories\Pages\EditArticleCategory;
use App\Filament\Resources\ArticleCategories\Pages\ListArticleCategories;
use App\Models\ArticleCategory;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Rename and reorder the career advice topics. Their URLs never change. */
class ArticleCategoryResource extends Resource
{
    protected static ?string $model = ArticleCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 11;

    public static function getNavigationLabel(): string
    {
        return __('Advice topics');
    }

    public static function getModelLabel(): string
    {
        return __('topic');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label(__('Name'))->required()->maxLength(100),
            Textarea::make('description')->label(__('Description'))->maxLength(300)->rows(2)
                ->helperText(__('Shown on the topic page and in search results.')),
            TextInput::make('sort_order')->label(__('Order'))->integer()->minValue(0)->maxValue(999)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->label(__('Name'))->weight('bold')
                    ->description(fn (ArticleCategory $c) => '/career-advice/topic/'.$c->slug),
                TextColumn::make('articles_count')->label(__('Articles'))->counts('articles'),
                TextColumn::make('sort_order')->label(__('Order')),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticleCategories::route('/'),
            'edit' => EditArticleCategory::route('/{record}/edit'),
        ];
    }
}
