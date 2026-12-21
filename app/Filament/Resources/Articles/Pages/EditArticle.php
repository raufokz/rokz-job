<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Actions\Content\PublishArticle;
use App\Filament\Resources\Articles\ArticleResource;
use App\Models\Article;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** @property Article $record */
class EditArticle extends EditRecord
{
    protected static string $resource = ArticleResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Article $record */
        return ArticleResource::save($record, $data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label(__('Preview'))->icon(Heroicon::OutlinedEye)->color('gray')
                ->url(fn () => route('articles.show', $this->record->slug))->openUrlInNewTab(),
            Action::make('publish')->label(__('Publish'))->icon(Heroicon::OutlinedGlobeAlt)->color('success')
                ->visible(fn () => ! $this->record->isPublished())
                ->requiresConfirmation()
                ->modalDescription(__('Publishes the last saved version. Anyone can read it and search engines can index it.'))
                ->action(fn () => $this->changeStatus(fn (PublishArticle $a, User $u) => $a->publish($this->record, $u), __('Article published'))),
            Action::make('unpublish')->label(__('Unpublish'))->icon(Heroicon::OutlinedEyeSlash)->color('warning')
                ->visible(fn () => $this->record->isPublished())
                ->requiresConfirmation()
                ->modalDescription(__('Takes the article off ROKZ. Its link will show "not found" and it drops out of search results until you publish it again.'))
                ->action(fn () => $this->changeStatus(fn (PublishArticle $a, User $u) => $a->unpublish($this->record, $u), __('Article unpublished'))),
            DeleteAction::make()
                ->modalDescription(__('Deletes this draft for good. It has never been published.')),
        ];
    }

    /** @param  callable(PublishArticle, User): Article  $change */
    private function changeStatus(callable $change, string $done): void
    {
        /** @var User $user */
        $user = auth()->user();

        try {
            $change(app(PublishArticle::class), $user);
            Notification::make()->title($done)->success()->send();
        } catch (ValidationException $e) {
            Notification::make()->title(__('Not published'))->body(collect($e->errors())->flatten()->first())->danger()->send();
        }

        $this->refreshFormData(['status', 'published_at', 'slug']);
    }
}
