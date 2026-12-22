<?php

namespace App\Actions\Resume;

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
    /** The signed link to the download route, for someone who may download this CV. */
    public function link(Resume $resume, User $actor): string
    {
        Gate::forUser($actor)->authorize('download', $resume);

        return URL::temporarySignedRoute('cv.download', $this->expiry(), ['resume' => $resume->id]);
    }

    public function handle(Resume $resume, User $actor, ?string $ip): string
    {
        Gate::forUser($actor)->authorize('download', $resume);

        $disk = Storage::disk((string) config('rokz.cvs.disk'));
        $path = $resume->file_path;
        abort_if($path === null || ! $disk->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $name = (Str::slug($resume->title) ?: 'cv').'.'.$extension;

        $url = $disk->temporaryUrl($path, $this->expiry(), [
            'ResponseContentDisposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $name),
        ]);

        activity('cvs')->performedOn($resume)->causedBy($actor)->withProperties(['ip' => $ip])->log('downloaded');

        return $url;
    }

    private function expiry(): \DateTimeInterface
    {
        return now()->addMinutes((int) config('rokz.cvs.url_minutes'));
    }
}
