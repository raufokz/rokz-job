<?php

namespace App\Actions\Application;

use App\Models\Application;
use App\Models\ApplicationNote;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/** A note for the hiring team. The candidate never sees it. */
class AddApplicationNote
{
    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return ['note' => ['required', 'string', 'max:2000']];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return ['note.required' => __('Write the note first.'), 'note.max' => __('Keep the note under 2,000 characters.')];
    }

    public function handle(Application $application, string $note, User $author): ApplicationNote
    {
        Gate::forUser($author)->authorize('changeStatus', $application);
        $data = Validator::make(['note' => trim($note)], self::rules(), self::messages())->validate();

        $saved = new ApplicationNote(['application_id' => $application->id, 'note' => $data['note']]);
        $saved->forceFill(['user_id' => $author->id])->save();

        return $saved;
    }
}
