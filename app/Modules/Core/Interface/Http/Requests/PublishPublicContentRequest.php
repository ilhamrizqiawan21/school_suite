<?php

declare(strict_types=1);

namespace App\Modules\Core\Interface\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublishPublicContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('public-content.publish') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'expected_revision' => ['required', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
            'publish_at' => ['nullable', 'date'],
        ];
    }
}
