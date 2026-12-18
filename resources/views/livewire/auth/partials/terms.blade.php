{{-- Terms acceptance. The Terms and Privacy pages do not exist yet, so nothing is linked. --}}
<div>
    <label for="terms" class="flex items-start gap-3 min-h-11 py-2 cursor-pointer">
        <input
            type="checkbox"
            id="terms"
            wire:model.blur="terms"
            @if($errors->has('terms')) aria-invalid="true" aria-describedby="terms-error" @endif
            class="mt-1 w-5 h-5 rounded-controls border-line text-primary focus:ring-primary"
            required
        />
        <span class="text-base text-slate">{{ __('I agree to the ROKZ Terms of Service and Privacy Policy.') }}</span>
    </label>
    @error('terms')
        <p id="terms-error" class="text-sm font-medium text-danger">{{ $message }}</p>
    @enderror
</div>
