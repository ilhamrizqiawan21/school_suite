<?php

declare(strict_types=1);

namespace App\Modules\Core\Interface\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePublicServiceCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('public-content.edit') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_-]+$/'],
            'available' => ['required', 'boolean'],
            'maintenance_message' => ['nullable', 'string', 'max:255'],
            'label_override' => ['nullable', 'string', 'max:80'],
            'visible' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
