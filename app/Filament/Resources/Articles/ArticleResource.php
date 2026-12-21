<?php

namespace App\Filament\Resources\Articles;

use App\Actions\Content\SaveArticle;
use App\Enums\ArticleStatus;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Models\Article;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/** Career advice at /career-advice. Saving and publishing go through Actions, never Filament's own save. */
class ArticleResource extends Resource
{
    protected static ?string $model = Article::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?int $navigationSort = 10;

    public static function getNavigationLabel(): string
    {
        return __('Career advice');
    }

    public static function getModelLabel(): string
    {
        return __('article');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['category:id,name', 'author:id,name']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Select::make('article_category_id')->label(__('Topic'))
                ->relationship('category', 'name', fn (Builder $query) => $query->orderBy('sort_order'))
                ->required()->native(false),
            TextInput::make('title')->label(__('Title'))->required()->minLength(10)->maxLength(160)
                ->helperText(__('Also the page title in Google. Say what the reader will learn.')),
            TextInput::make('slug')->label(__('URL'))->maxLength(180)->prefix('/career-advice/')
                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                ->disabled(fn (?Article $record) => $record?->published_at !== null)
                ->helperText(fn (?Article $record) => $record?->published_at !== null
                    ? __('Fixed once published, so links to it keep working.')
                    : __('Leave blank to make one from the title. Lowercase letters, numbers and dashes.')),
            Textarea::make('excerpt')->label(__('Summary'))->required()->minLength(50)->maxLength(300)->rows(3)
                ->helperText(__('One or two sentences. Shown in search results and on the article list.')),
            RichEditor::make('body')->label(__('Article'))->required()
                ->toolbarButtons([['bold', 'italic', 'underline', 'link'], ['h2', 'h3'], ['blockquote', 'bulletList', 'orderedList'], ['undo', 'redo']])
                ->fileAttachments(false)
                ->helperText(__('At least :min words before it can be published. Headings, lists, quotes and links only.', ['min' => config('rokz.articles.min_words_to_publish')])),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')->label(__('Title'))->weight('bold')->wrap()->searchable()
                    ->description(fn (Article $a) => '/career-advice/'.$a->slug),
                TextColumn::make('category.name')->label(__('Topic')),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (ArticleStatus $state) => $state->label())
                    ->color(fn (ArticleStatus $state) => $state === ArticleStatus::PUBLISHED ? 'success' : 'gray'),
                TextColumn::make('published_at')->label(__('Published'))->dateTime()->sortable()->placeholder('—'),
                TextColumn::make('updated_at')->label(__('Last edited'))->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))
                    ->options(collect(ArticleStatus::cases())->mapWithKeys(fn (ArticleStatus $s) => [$s->value => $s->label()])),
            ])
            ->recordActions([EditAction::make()])
            ->emptyStateHeading(__('No articles yet'))
            ->emptyStateDescription(__('Write the first piece of career advice. It stays a draft until you publish it.'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticles::route('/'),
            'create' => CreateArticle::route('/create'),
            'edit' => EditArticle::route('/{record}/edit'),
        ];
    }

    /**
     * Saves through the Action, reporting its validation errors against the form's fields.
     *
     * @param  array<string, mixed>  $data
     */
    public static function save(?Article $article, array $data): Article
    {
        /** @var User $actor */
        $actor = auth()->user();

        try {
            return app(SaveArticle::class)->handle($article, $data, $actor);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(collect($e->errors())->mapWithKeys(fn (array $messages, string $key) => ['data.'.$key => $messages])->all());
        }
    }
}
