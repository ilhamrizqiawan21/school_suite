<?php

declare(strict_types=1);

namespace App\Modules\Core\Interface\Http\Requests\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

/**
 * Validasi URL publik yang aman terhadap XSS (hanya https://, http://, mailto:, tel:, atau path relatif /...).
 */
class SafePublicUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || ! self::isSafe($value)) {
            $fail('URL harus diawali https://, http://, mailto:, tel:, atau path relatif /.');
        }
    }

    public static function isSafe(string $url): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return true;
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            return false;
        }

        if (str_starts_with($trimmed, '#')) {
            return true;
        }

        if (str_starts_with($trimmed, '/')) {
            return ! str_starts_with($trimmed, '//') && ! str_starts_with($trimmed, '/\\');
        }

        return preg_match('/^(https?:\/\/|mailto:|tel:)/i', $trimmed) === 1;
    }

    public static function sanitize(?string $url, string $fallback = '#'): string
    {
        if (! is_string($url)) {
            return $fallback;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || ! self::isSafe($trimmed)) {
            return $fallback;
        }

        return $trimmed;
    }

    public static function forApplication(?string $url, string $fallback = '#'): string
    {
        $safe = self::sanitize($url, $fallback);
        $basePath = rtrim(parse_url((string) config('app.url'), PHP_URL_PATH) ?: '', '/');

        if ($basePath === '' || ! str_starts_with($safe, '/') || str_starts_with($safe, '//')
            || $safe === $basePath || str_starts_with($safe, $basePath.'/')
            || str_starts_with($safe, $basePath.'?') || str_starts_with($safe, $basePath.'#')) {
            return $safe;
        }

        return $basePath.$safe;
    }

    /**
     * Periksa kunci bertipe URL di dalam array options/meta.
     *
     * @param  array<string, mixed>|null  $data
     */
    public static function validateArrayUrlKeys(Validator $validator, ?array $data, string $prefix): void
    {
        if (! is_array($data)) {
            return;
        }

        foreach ($data as $key => $val) {
            $path = "{$prefix}.{$key}";
            if (is_array($val)) {
                self::validateArrayUrlKeys($validator, $val, $path);

                continue;
            }
            if (! is_string($key) || ! is_string($val) || trim($val) === '') {
                continue;
            }
            if (preg_match('/(^|_)(url|href|link)$/i', $key) === 1 && ! self::isSafe($val)) {
                $validator->errors()->add($path, 'URL pada opsi harus diawali https://, http://, mailto:, tel:, atau path relatif /.');
            }
        }
    }
}
