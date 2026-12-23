<?php

namespace App\Actions\Resume;

use App\Actions\Candidate\ProfileCompletion;
use App\Enums\ResumeTemplate;
use App\Enums\ResumeType;
use App\Models\Resume;
use App\Models\User;
use App\Services\AtsScoreService;
use App\Support\ResumeContent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** Saves a CV from the builder. Called on every change, so an incomplete draft is fine. */
class SaveBuiltResume
{
    public function __construct(private AtsScoreService $ats) {}

    /** @param  array<array-key, mixed>  $content */
    public function handle(User $candidate, ?int $resumeId, array $content, ResumeTemplate $template): Resume
    {
        $content = ResumeContent::shape($content);
        ResumeContent::validator($content)->validate();

        if ($resumeId === null) {
            Gate::forUser($candidate)->authorize('create', Resume::class);
        }

        [$resume, $stale] = DB::transaction(function () use ($candidate, $resumeId, $content, $template) {
            // The other CV actions take the same lock: the limit, the default and a send all hold.
            User::query()->whereKey($candidate->id)->lockForUpdate()->first();

            if ($resumeId === null) {
                ResumeAllowance::ensureRoom($candidate, 'content');

                $resume = new Resume(['title' => $content['personal']['headline'] ?: __('My CV')]);
                $resume->forceFill([
                    'user_id' => $candidate->id,
                    'type' => ResumeType::BUILT,
                    'is_default' => ! $candidate->resumes()->where('is_default', true)->exists(),
                ]);
            } else {
                $resume = $candidate->resumes()->where('type', ResumeType::BUILT)->lockForUpdate()->findOrFail($resumeId);
            }

            // The step alone does not change the PDF. MySQL reorders JSON keys, so compare loosely.
            $same = $resume->exists && $resume->template_key === $template
                && ['step' => 0] + ResumeContent::shape($resume->content) == ['step' => 0] + $content;
            $stale = $same ? null : $resume->rendered_pdf_path;

            $resume->fill(['content' => $content, 'template_key' => $template]);
            $report = $this->ats->report($content);
            $resume->forceFill(['ats_report' => $report, 'ats_score' => $this->ats->total($report)]);
            if (! $same) {
                $resume->forceFill(['rendered_pdf_path' => null]);
            }
            $resume->save();

            return [$resume, $stale];
        });

        if ($stale !== null) {
            Storage::disk((string) config('rokz.cvs.disk'))->delete($stale);
        }
        if ($resumeId === null) {
            ProfileCompletion::store($candidate);
        }

        return $resume;
    }
}
