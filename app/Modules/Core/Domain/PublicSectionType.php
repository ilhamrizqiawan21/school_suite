<?php

declare(strict_types=1);

namespace App\Modules\Core\Domain;

/**
 * Katalog tertutup jenis section konten publik (ADR-0012 Addendum 1 A3).
 */
enum PublicSectionType: string
{
    case HERO = 'hero';
    case TEXT = 'text';
    case CARDS = 'cards';
    case LIST = 'list';
    case NOTICE = 'notice';
    case COLLECTION = 'collection';
    case SEO = 'seo';
    case CONFIG = 'config';

    /**
     * Definisi field wajib, field yang diizinkan, field item, dan opsi per jenis section.
     *
     * @return array{
     *     required: list<string>,
     *     allowed: list<string>,
     *     item_allowed: list<string>,
     *     option_allowed: list<string>,
     *     allows_schedule: bool,
     * }
     */
    public function fields(): array
    {
        return match ($this) {
            self::HERO => [
                'required' => ['title'],
                'allowed' => ['eyebrow', 'title', 'subtitle', 'cta_label', 'cta_url', 'media_path', 'media_alt'],
                'item_allowed' => [],
                'option_allowed' => [],
                'allows_schedule' => false,
            ],
            self::TEXT => [
                'required' => ['title'],
                'allowed' => ['eyebrow', 'title', 'body', 'media_path', 'media_alt'],
                'item_allowed' => [],
                'option_allowed' => [],
                'allows_schedule' => false,
            ],
            self::CARDS => [
                'required' => ['title'],
                'allowed' => ['eyebrow', 'title', 'subtitle'],
                'item_allowed' => ['title', 'subtitle', 'icon', 'image_path', 'image_alt', 'link_url', 'link_label', 'badge', 'visible_from', 'visible_until', 'meta'],
                'option_allowed' => [],
                'allows_schedule' => false,
            ],
            self::LIST => [
                'required' => ['title'],
                'allowed' => ['title'],
                'item_allowed' => ['title', 'body'],
                'option_allowed' => [],
                'allows_schedule' => false,
            ],
            self::NOTICE => [
                'required' => ['title', 'body'],
                'allowed' => ['title', 'body', 'cta_label', 'cta_url', 'visible_from', 'visible_until', 'options'],
                'item_allowed' => [],
                'option_allowed' => ['variant', 'dismissible'],
                'allows_schedule' => true,
            ],
            self::COLLECTION => [
                'required' => ['title'],
                'allowed' => ['eyebrow', 'title', 'subtitle', 'options'],
                'item_allowed' => [],
                'option_allowed' => ['empty_message', 'limit'],
                'allows_schedule' => false,
            ],
            self::SEO => [
                'required' => [],
                'allowed' => ['title', 'subtitle', 'media_path', 'media_alt'],
                'item_allowed' => [],
                'option_allowed' => [],
                'allows_schedule' => false,
            ],
            self::CONFIG => [
                'required' => [],
                'allowed' => ['title', 'body', 'options'],
                'item_allowed' => [],
                'option_allowed' => ['*'],
                'allows_schedule' => false,
            ],
        };
    }

    public function allowsItems(): bool
    {
        return $this->fields()['item_allowed'] !== [];
    }

    public function allowsSchedule(): bool
    {
        return $this->fields()['allows_schedule'];
    }

    /**
     * Saring atribut section agar hanya kolom yang diizinkan oleh jenis ini yang disimpan.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function filterSectionAttributes(array $attributes): array
    {
        $spec = $this->fields();
        $allowed = array_flip($spec['allowed']);
        $filtered = array_intersect_key($attributes, $allowed);

        if (isset($filtered['options']) && is_array($filtered['options']) && $spec['option_allowed'] !== ['*']) {
            $filtered['options'] = array_intersect_key($filtered['options'], array_flip($spec['option_allowed']));
            if ($filtered['options'] === []) {
                $filtered['options'] = null;
            }
        }

        return $filtered;
    }

    /**
     * Saring atribut item agar hanya kolom yang diizinkan oleh jenis ini yang disimpan.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function filterItemAttributes(array $attributes): array
    {
        $allowed = $this->fields()['item_allowed'];
        if ($allowed === []) {
            return [];
        }

        return array_intersect_key($attributes, array_flip($allowed));
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $t): string => $t->value, self::cases());
    }
}
