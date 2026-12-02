<?php

declare(strict_types=1);

namespace App\Modules\Core\Interface\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SavePublicVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('public-content.edit') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:250'],
            'youtube_url' => ['required', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_featured' => ['sometimes', 'boolean'],
            'visible' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->extractYoutubeId((string) $this->input('youtube_url', '')) === null) {
                $validator->errors()->add('youtube_url', 'Masukkan URL atau ID YouTube yang valid (11 karakter).');
            }
        });
    }

    public function extractYoutubeId(string $input): ?string
    {
        $trimmed = trim($input);
        if (preg_match('/^[\w-]{11}$/', $trimmed) === 1) {
            return $trimmed;
        }
        if (preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([\w-]{11})~', $trimmed, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }
}
