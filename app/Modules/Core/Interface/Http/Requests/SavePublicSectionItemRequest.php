<?php

declare(strict_types=1);

namespace App\Modules\Core\Interface\Http\Requests;

use App\Modules\Core\Interface\Http\Requests\Rules\SafePublicUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SavePublicSectionItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('public-content.edit') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'visible' => ['sometimes', 'boolean'],
            'visible_from' => ['nullable', 'date'],
            'visible_until' => ['nullable', 'date', 'after_or_equal:visible_from'],
            'title' => ['nullable', 'string', 'max:300'],
            'subtitle' => ['nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string', 'max:5000'],
            'badge' => ['nullable', 'string', 'max:80'],
            'icon' => ['nullable', 'string', 'max:80'],
            'image_alt' => ['nullable', 'string', 'max:200'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['sometimes', 'boolean'],
            'link_url' => ['nullable', 'string', 'max:500', new SafePublicUrl],
            'link_label' => ['nullable', 'string', 'max:120'],
            'meta' => ['nullable', 'array'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            SafePublicUrl::validateArrayUrlKeys($validator, $this->input('meta'), 'meta');
        });
    }
}
