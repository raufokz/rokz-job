<?php

namespace App\Filament\Resources\GovernmentJobs;

use App\Actions\Job\SaveGovernmentJob;
use App\Enums\JobStatus;
use App\Filament\Resources\GovernmentJobs\Pages\CreateGovernmentJob;
use App\Filament\Resources\GovernmentJobs\Pages\EditGovernmentJob;
use App\Filament\Resources\GovernmentJobs\Pages\ListGovernmentJobs;
use App\Models\City;
use App\Models\Company;
use App\Models\EducationLevel;
use App\Models\ExperienceLevel;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobType;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Government jobs, copied by staff from official advertisements (spec §3.17).
 * Every save goes through SaveGovernmentJob, never Filament's own save.
 */
class GovernmentJobResource extends Resource
{
    protected static ?string $model = Job::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'government-jobs';

    public static function getNavigationLabel(): string
    {
        return __('Government jobs');
    }

    public static function getModelLabel(): string
    {
        return __('government job');
    }

    /**
     * Staff only. JobPolicy's create/update are about employers (Filament asks the policy
     * before any can*() override), so this resource answers for itself.
     */
    private static function staffOnly(): Response
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdmin() ? Response::allow() : Response::deny();
    }

    public static function getViewAnyAuthorizationResponse(): Response
    {
        return self::staffOnly();
    }

    public static function getCreateAuthorizationResponse(): Response
    {
        return self::staffOnly();
    }

    public static function getEditAuthorizationResponse(Model $record): Response
    {
        return self::staffOnly();
    }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return Response::deny();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('company', fn (Builder $query) => $query->where('is_government', true))
            ->with(['company:id,name', 'city:id,name']);
    }

    public static function form(Schema $schema): Schema
    {
        $options = fn (string $model) => fn () => $model::query()->orderBy('name')->pluck('name', 'id')->all();

        return $schema->columns(1)->components([
            Section::make(__('Official source'))
                ->description(__('Copy the job from the official advertisement only. Never add a job you cannot link to.'))
                ->columns(2)->schema([
                    TextInput::make('source_url')->label(__('Official ad or portal link'))->required()->url()->maxLength(500)
                        ->helperText(__('The department\'s own page, the official PDF, or the e-paper page.')),
                    TextInput::make('source_reference')->label(__('Where it appeared'))->required()->minLength(5)->maxLength(200)
                        ->placeholder(__('Daily Jang, 20 Dec 2026')),
                ]),
            Section::make(__('The post'))->columns(2)->schema([
                Select::make('company_id')->label(__('Department'))->required()->searchable()->preload()
                    ->options(fn () => Company::query()->where('is_government', true)->orderBy('name')->pluck('name', 'id')->all())
                    ->createOptionForm([
                        TextInput::make('name')->label(__('Department name'))->required()->minLength(3)->maxLength(150),
                        TextInput::make('website')->label(__('Official website'))->url()->maxLength(255),
                    ])
                    ->createOptionUsing(function (array $data): int {
                        /** @var User $user */
                        $user = auth()->user();

                        return app(SaveGovernmentJob::class)->department($data, $user)->id;
                    })
                    ->columnSpanFull(),
                TextInput::make('title')->label(__('Post'))->required()->minLength(3)->maxLength(120)->placeholder(__('Assistant Director (BPS-17)')),
                TextInput::make('vacancies')->label(__('Seats'))->required()->integer()->minValue(1)->maxValue(10000)->default(1),
                Select::make('city_id')->label(__('City'))->required()->searchable()->options($options(City::class)),
                Select::make('job_category_id')->label(__('Category'))->required()->searchable()->options($options(JobCategory::class)),
                Select::make('job_type_id')->label(__('Job type'))->required()->options($options(JobType::class)),
                Select::make('experience_level_id')->label(__('Experience'))->required()->options($options(ExperienceLevel::class)),
                Select::make('education_level_id')->label(__('Education'))->required()->options($options(EducationLevel::class)),
                DatePicker::make('last_date')->label(__('Last date to apply'))->required()->native(false)
                    ->displayFormat('d M Y')->format('Y-m-d')
                    ->helperText(__('The job closes at the end of this day, Pakistan time.')),
                TextInput::make('salary_min')->label(__('Monthly pay from (PKR, optional)'))->integer()->minValue(1),
                TextInput::make('salary_max')->label(__('Monthly pay to (PKR, optional)'))->integer()->minValue(1),
                TextInput::make('apply_url')->label(__('Online apply link (optional)'))->url()->maxLength(500)->columnSpanFull()
                    ->helperText(__('https only. Leave empty when applications go by post or through the ad: candidates are sent to the official ad.')),
            ]),
            Section::make(__('Details'))->schema([
                RichEditor::make('description')->label(__('About the post and how to apply'))->required()
                    ->toolbarButtons([['bold', 'italic', 'link'], ['h3'], ['bulletList', 'orderedList'], ['undo', 'redo']])
                    ->fileAttachments(false)
                    ->helperText(__('Include the BPS scale, the test (NTS, PPSC, FPSC) and exactly how to apply, as the ad says.')),
                RichEditor::make('requirements')->label(__('Eligibility (optional)'))
                    ->toolbarButtons([['bold', 'italic'], ['bulletList', 'orderedList'], ['undo', 'redo']])
                    ->fileAttachments(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')->label(__('Post'))->weight('bold')->wrap()->searchable()
                    ->description(fn (Job $job) => $job->company?->name),
                TextColumn::make('city.name')->label(__('City')),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (JobStatus $state) => $state->label())
                    ->color(fn (JobStatus $state) => $state === JobStatus::APPROVED ? 'success' : 'gray'),
                TextColumn::make('expires_at')->label(__('Last date'))->date('d M Y', SaveGovernmentJob::TIMEZONE)->sortable(),
                TextColumn::make('source_reference')->label(__('Source'))->wrap(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('close')->label(__('Close'))->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (Job $job) => in_array($job->status, [JobStatus::APPROVED, JobStatus::PAUSED], true))
                    ->requiresConfirmation()
                    ->modalHeading(fn (Job $job) => __('Close ":title"?', ['title' => $job->title]))
                    ->modalDescription(__('Candidates will see it as no longer open, before its last date. Use this when the department withdraws the advertisement.'))
                    ->action(function (Job $job, SaveGovernmentJob $save) {
                        /** @var User $user */
                        $user = auth()->user();
                        $save->close($job, $user);
                        Notification::make()->title(__('Job closed'))->success()->send();
                    }),
            ])
            ->emptyStateHeading(__('No government jobs yet'))
            ->emptyStateDescription(__('Add one from an official advertisement. It goes live at once and closes on its last date.'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGovernmentJobs::route('/'),
            'create' => CreateGovernmentJob::route('/create'),
            'edit' => EditGovernmentJob::route('/{record}/edit'),
        ];
    }

    /**
     * Saves through the Action, reporting its validation errors against the form's fields.
     *
     * @param  array<string, mixed>  $data
     */
    public static function save(?Job $job, array $data): Job
    {
        /** @var User $actor */
        $actor = auth()->user();

        try {
            return app(SaveGovernmentJob::class)->handle($job, $data, $actor);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(collect($e->errors())->mapWithKeys(fn (array $messages, string $key) => ['data.'.$key => $messages])->all());
        }
    }
}
