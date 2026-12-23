<?php

namespace App\Actions\Resume;

use App\Enums\ResumeType;
use App\Models\Application;
use App\Models\Resume;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

/** The only way to a CV file: a signed link, then a short-lived storage URL. Every download is logged. */
class DownloadResume
{
    public function __construct(private RenderResumePdf $render) {}

    /**
     * The signed link to the download route, for someone who may download this CV. With an
     * application it opens the CV as it was sent, whatever the candidate changed since.
     */
    public function link(Resume $resume, User $actor, ?Application $application = null): string
    {
        Gate::forUser($actor)->authorize('download', $resume);

        return URL::temporarySignedRoute('cv.download', $this->expiry(), array_filter([
            'resume' => $resume->id,
            'application' => $application?->id,
        ]));
    }

    public function handle(Resume $resume, User $actor, ?string $ip, ?Application $application = null): string
    {
        Gate::forUser($actor)->authorize('download', $resume);

        $disk = Storage::disk((string) config('rokz.cvs.disk'));
        $path = $this->path($resume, $actor, $application);
        abort_if($path === null || ! $disk->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $name = (Str::slug($resume->title) ?: 'cv').'.'.$extension;

        $url = $disk->temporaryUrl($path, $this->expiry(), [
            'ResponseContentDisposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $name),
        ]);

        activity('cvs')->performedOn($resume)->causedBy($actor)->withProperties(['ip' => $ip])->log('downloaded');

        return $url;
    }

    private function path(Resume $resume, User $actor, ?Application $application): ?string
    {
        if ($application !== null) {
            abort_unless($application->resume_id === $resume->id, 404);
            Gate::forUser($actor)->authorize('view', $application);

            return $application->resume_file_path ?? $resume->file_path;
        }
        if ($resume->type !== ResumeType::BUILT) {
            return $resume->file_path;
        }

        // An employer only ever gets the copy sent to them, never the version being edited now.
        abort_unless($actor->id === $resume->user_id || $actor->isSuperAdmin(), 403);

        return $this->render->handle($resume);
    }

    private function expiry(): \DateTimeInterface
    {
        return now()->addMinutes((int) config('rokz.cvs.url_minutes'));
    }
}
