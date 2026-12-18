<?php

namespace App\Actions\Company;

use App\Enums\CompanySize;
use App\Models\City;
use App\Models\Company;
use App\Models\User;
use App\Support\RichText;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Exceptions\DecoderException;
use Intervention\Image\ImageManager;

class UpdateCompanyProfile
{
    public function __construct(private VerifyCompanyDomain $verifyDomain) {}

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'industry_id' => ['required', 'integer', Rule::exists('industries', 'id')],
            'company_size' => ['required', Rule::enum(CompanySize::class)],
            'founded_year' => ['nullable', 'integer', 'min:1800', 'max:'.now()->year],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')],
            'phone' => ['nullable', 'string', 'max:50'],
            'linkedin' => ['nullable', 'url:https', 'max:255'],
            'about' => ['required', 'string', 'min:80', 'max:5000'],
            // mimetypes sniffs the file's real content; mimes alone trusts the name.
            'logo' => ['nullable', 'file', 'max:'.config('rokz.companies.logo.max_kb'), 'mimetypes:image/png,image/jpeg,image/webp', 'mimes:png,jpg,jpeg,webp'],
        ];
    }

    /** @param  array<string, mixed>  $data */
    public function handle(Company $company, User $actor, array $data, ?UploadedFile $logo = null): Company
    {
        return DB::transaction(function () use ($company, $actor, $data, $logo) {
            $company->fill([
                'name' => $data['name'],
                'website' => $data['website'] ?: null,
                'industry_id' => $data['industry_id'],
                'company_size' => $data['company_size'],
                'founded_year' => $data['founded_year'] ?: null,
                'city_id' => $data['city_id'],
                'country_id' => City::query()->whereKey($data['city_id'])->value('country_id'),
                'phone' => $data['phone'] ?: null,
                'linkedin' => $data['linkedin'] ?: null,
                'about' => RichText::clean(nl2br(e($data['about']), false)),
            ]);

            if ($logo) {
                $company->logo = $this->storeLogo($company, $logo);
            }

            $company->save();

            activity('companies')->performedOn($company)->causedBy($actor)->log('profile updated');

            $this->verifyDomain->handle($company, $actor);

            return $company->refresh();
        });
    }

    /** Re-encodes the image (drops metadata and anything hidden in it) and returns its path. */
    private function storeLogo(Company $company, UploadedFile $file): string
    {
        $disk = Storage::disk(config('rokz.companies.logo.disk'));

        try {
            $image = ImageManager::gd()->read($file->getRealPath())->scaleDown(512, 512)->toWebp(85);
        } catch (DecoderException) {
            // Second line of defence after the MIME sniff: it must really decode as an image.
            throw ValidationException::withMessages(['logo' => __('This file is not a readable image.')]);
        }

        $path = 'logos/'.$company->id.'-'.Str::lower(Str::random(12)).'.webp';
        $disk->put($path, (string) $image);

        if ($company->logo && $company->logo !== $path) {
            $disk->delete($company->logo);
        }

        return $path;
    }
}
