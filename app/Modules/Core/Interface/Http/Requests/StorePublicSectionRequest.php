<?php

declare(strict_types=1);

namespace App\Modules\Core\Interface\Http\Requests;

use App\Modules\Core\Domain\PublicSectionType;
use App\Modules\Core\Interface\Http\Requests\Rules\SafePublicUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePublicSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('public-content.edit') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $schoolId = (int) $this->user()?->school_id;
        $page = (string) $this->route('page');

        return [
            'key' => [
                'required',
                'string',
                'max:60',
                'regex:/^[a-z0-9_-]+$/',
                Rule::unique('public_sections', 'key')
                    ->where(static fn ($q) => $q->where('school_id', $schoolId)->where('page', $page)->whereNull('deleted_at')),
            ],
            'type' => ['required', 'string', Rule::in(PublicSectionType::values())],
            'visible' => ['sometimes', 'boolean'],
            'visible_from' => ['nullable', 'date'],
            'visible_until' => ['nullable', 'date', 'after_or_equal:visible_from'],
            'eyebrow' => ['nullable', 'string', 'max:200'],
            'title' => ['nullable', 'string', 'max:400'],
            'subtitle' => ['nullable', 'string', 'max:2000'],
            'body' => ['nullable', 'string', 'max:10000'],
            'cta_label' => ['nullable', 'string', 'max:120'],
            'cta_url' => ['nullable', 'string', 'max:500', new SafePublicUrl],
            'media_alt' => ['nullable', 'string', 'max:200'],
            'media' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'options' => ['nullable', 'array'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            SafePublicUrl::validateArrayUrlKeys($validator, $this->input('options'), 'options');
        });
    }
}
