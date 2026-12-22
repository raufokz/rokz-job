<?php

namespace App\Actions\Resume;

use App\Models\Resume;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class RenameResume
{
    public const MAX_TITLE = 100;

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return ['title' => ['required', 'string', 'max:'.self::MAX_TITLE]];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'title.required' => __('Give this CV a name.'),
            'title.max' => __('Keep the name under :max characters.', ['max' => self::MAX_TITLE]),
        ];
    }

    public function handle(Resume $resume, string $title, User $candidate): Resume
    {
        Gate::forUser($candidate)->authorize('update', $resume);
        $data = Validator::make(['title' => Str::squish($title)], self::rules(), self::messages())->validate();

        $resume->update(['title' => $data['title']]);

        return $resume;
    }
}
