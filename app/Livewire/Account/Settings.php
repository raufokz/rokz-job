<?php

namespace App\Livewire\Account;

use App\Actions\Account\ChangePassword;
use App\Actions\Account\RequestEmailChange;
use App\Actions\Account\SetEmailPreference;
use App\Actions\Account\UpdateAccountDetails;
use App\Enums\EmailPreference;
use App\Rules\PermanentEmail;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

/** Account settings, the same page in the candidate and the employer portal. Each card saves on its own. */
class Settings extends Component
{
    public string $name = '';

    public string $timezone = '';

    public string $new_email = '';

    public string $email_password = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    /** @var array<string, bool> email type => on */
    public array $emails = [];

    /** The card last submitted: its errors and its success message show there. */
    public string $card = '';

    public ?string $saved = null;

    public bool $emailFailed = false;

    public function mount(): void
    {
        $user = auth()->user();
        $this->name = $user->name;
        $this->timezone = $user->timezone;
        foreach (EmailPreference::for($user) as $type) {
            $this->emails[$type->value] = $user->wantsEmail($type);
        }

        if (session('email-change') === 'done') {
            $this->succeed('email', __('Your email was changed. Use it the next time you sign in.'));
        }
        $this->emailFailed = session('email-change') === 'failed';
    }

    /** @return array<string, list<mixed>> */
    private function rulesFor(string $card): array
    {
        $user = auth()->user();

        return match ($card) {
            'details' => [
                'name' => ['required', 'string', 'max:255'],
                'timezone' => ['required', 'timezone:all'],
            ],
            'email' => [
                'new_email' => ['bail', 'required', 'string', 'email', 'max:255', Rule::notIn([$user->email]), ...($user->isEmployer() ? [new PermanentEmail] : []), 'unique:users,email'],
                'email_password' => ['required', 'string'],
            ],
            'password' => [
                'current_password' => ['required', 'string'],
                'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::defaults()],
            ],
            default => [],
        };
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'new_email.not_in' => __('This is already your email.'),
            'password.different' => __('Choose a password you are not using now.'),
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'name' => __('full name'), 'timezone' => __('timezone'), 'new_email' => __('new email'),
            'email_password' => __('password'), 'current_password' => __('current password'), 'password' => __('new password'),
        ];
    }

    /** Inline validation on blur. */
    public function updated(string $property): void
    {
        $field = $property === 'password_confirmation' ? 'password' : $property;
        $rules = [...$this->rulesFor('details'), ...$this->rulesFor('email'), ...$this->rulesFor('password')];

        // The new password is judged once both boxes are filled in.
        if (isset($rules[$field]) && ! ($field === 'password' && $this->password_confirmation === '')) {
            $this->validateOnly($field, $rules);
        }
    }

    public function saveDetails(UpdateAccountDetails $update): void
    {
        $this->start('details');
        $data = $this->validate($this->rulesFor('details'));
        $update->handle(auth()->user(), $data['name'], $data['timezone']);
        $this->succeed('details', __('Saved.'));
    }

    public function changeEmail(RequestEmailChange $change): void
    {
        $this->start('email');
        $this->new_email = mb_strtolower(trim($this->new_email));
        $data = $this->validate($this->rulesFor('email'));
        $change->handle(auth()->user(), $data['new_email'], $data['email_password']);
        $this->reset('new_email', 'email_password');
        $this->card = 'email';
    }

    public function cancelEmailChange(RequestEmailChange $change): void
    {
        $this->start('email');
        $change->cancel(auth()->user());
        $this->succeed('email', __('The change was cancelled. Your email stays the same.'));
    }

    public function changePassword(ChangePassword $change): void
    {
        $this->start('password');
        $this->validate($this->rulesFor('password'));
        $change->handle(auth()->user(), $this->current_password, $this->password);
        $this->reset('current_password', 'password', 'password_confirmation');
        $this->succeed('password', __('Password changed. Every other device was signed out.'));
    }

    public function updatedEmails(mixed $on, string $type): void
    {
        $user = auth()->user();
        $preference = EmailPreference::tryFrom($type);
        abort_unless($preference !== null && in_array($preference, EmailPreference::for($user), true), 404);

        $this->start('emails');
        app(SetEmailPreference::class)->handle($user, $preference, (bool) $on);
        $this->succeed('emails', $on
            ? __('":type" emails are on.', ['type' => $preference->label()])
            : __('":type" emails are off.', ['type' => $preference->label()]));
    }

    private function start(string $card): void
    {
        $this->reset('saved', 'emailFailed');
        $this->resetErrorBag();
        $this->card = $card;
    }

    private function succeed(string $card, string $message): void
    {
        $this->card = $card;
        $this->saved = $message;
    }

    public function render(): View
    {
        return view('livewire.account.settings', [
            'user' => auth()->user(),
            'types' => EmailPreference::for(auth()->user()),
            'timezones' => timezone_identifiers_list(),
        ])->layout('layouts.app', ['title' => __('Settings')]);
    }
}
