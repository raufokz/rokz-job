{{-- One-tap CV upload for a component using App\Livewire\Concerns\UploadsResume. One per page. --}}
<div
    x-data="{ uploading: false, progress: 0, failed: false }"
    x-on:livewire-upload-start="uploading = true; failed = false; progress = 0"
    x-on:livewire-upload-progress="progress = $event.detail.progress"
    x-on:livewire-upload-finish="uploading = false"
    x-on:livewire-upload-cancel="uploading = false"
    x-on:livewire-upload-error="uploading = false; failed = true"
    class="space-y-2"
>
    {{-- The input covers the whole box: a tap anywhere opens the picker, and a file can be dropped on it. --}}
    <div class="relative flex flex-col items-center justify-center gap-2 p-6 text-center bg-canvas border border-dashed rounded-cards transition-colors duration-150 ease-out hover:bg-wash focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary {{ $errors->has('file') ? 'border-danger' : 'border-slate' }}">
        <svg aria-hidden="true" class="w-6 h-6 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>
        <label for="cv-file" class="text-base font-semibold text-ink">{{ __('Upload a CV') }}</label>
        <p id="cv-file-hint" class="text-sm text-slate">{{ __('PDF or Word (.pdf, .doc, .docx), up to 5 MB') }}</p>
        <input
            id="cv-file"
            type="file"
            wire:model="file"
            accept=".pdf,.doc,.docx"
            x-bind:disabled="uploading"
            @if($errors->has('file')) aria-invalid="true" @endif
            aria-describedby="cv-file-hint cv-file-error"
            class="absolute inset-0 w-full h-full opacity-0 cursor-pointer disabled:cursor-not-allowed"
        >
    </div>

    <div x-show="uploading" x-cloak class="space-y-2">
        <progress class="block w-full h-2 accent-primary" max="100" x-bind:value="progress" aria-label="{{ __('Upload progress') }}"></progress>
        <p class="text-sm text-slate" role="status">{{ __('Uploading…') }} <span x-text="progress + '%'"></span></p>
    </div>
    <p wire:loading wire:target="file" x-show="! uploading" class="text-sm text-slate" role="status">{{ __('Checking the file…') }}</p>

    <div id="cv-file-error" role="alert">
        @error('file')
            <p x-show="! uploading && ! failed" class="text-sm font-medium text-danger">{{ $message }}</p>
        @enderror
        <p x-show="failed" x-cloak class="text-sm font-medium text-danger">{{ __('The upload did not finish. Check that the file is under 5 MB and your connection works, then choose it again.') }}</p>
    </div>
</div>
