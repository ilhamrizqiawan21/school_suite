<?php

declare(strict_types=1);

namespace App\Modules\Core\Infrastructure\PublicContent;

use App\Modules\Core\Domain\PublicSectionType;

/**
 * Peta eksplisit blok JSON lama (schools.settings.public_content) ke public_sections.
 * Blok `copy.*` (microcopy UI) sengaja tidak dipetakan: ADR-0012 butir 4.
 * Blok `seo.vue_*` / `seo.blade_*` dipetakan ke page=<slug>, key=seo, type=seo (ADR A5).
 */
final class LegacyBlockMap
{
    /**
     * Peta eksplisit blok SEO lama → slug halaman publik target.
     *
     * @var array<string, string>
     */
    public const SEO_PAGE_MAP = [
        'seo.vue_school_home' => 'home',
        'seo.blade_home' => 'home',
        'seo.vue_school_profile' => 'profile',
        'seo.blade_profile' => 'profile',
        'seo.vue_school_programs' => 'programs',
        'seo.vue_school_studentlife' => 'student-life',
        'seo.vue_school_achievements' => 'achievements',
        'seo.blade_achievements' => 'achievements',
        'seo.vue_school_contact' => 'contact',
        'seo.vue_news_index' => 'news',
        'seo.blade_news' => 'news',
        'seo.vue_news_show' => 'news-show',
        'seo.vue_gallery_index' => 'gallery',
        'seo.blade_gallery' => 'gallery',
        'seo.blade_videos' => 'videos',
        'seo.vue_directory_teachers' => 'teachers',
        'seo.blade_teachers' => 'teachers',
        'seo.vue_organization_index' => 'organization',
        'seo.vue_downloads_index' => 'downloads',
        'seo.vue_library_index' => 'library-portal',
        'seo.blade_perpustakaan' => 'perpustakaan',
        'seo.vue_integrity_index' => 'integrity',
        'seo.vue_prayer_index' => 'prayer',
        'seo.vue_admissions_index' => 'admissions',
        'seo.vue_students_index' => 'students',
        'seo.vue_tracking_index' => 'tracking',
        'seo.vue_verification_index' => 'verification',
        'seo.vue_alumni_home' => 'alumni',
        'seo.vue_alumni_portal' => 'alumni-portal',
        'seo.vue_alumni_directory' => 'alumni-directory',
        'seo.vue_services_index' => 'services',
        'seo.vue_services_ptsp' => 'services-ptsp',
        'seo.vue_services_ptspreceipt' => 'services-ptsp-receipt',
        'seo.vue_services_ptsprevision' => 'services-ptsp-revision',
        'seo.vue_services_ptspaccount' => 'services-ptsp-account',
        'seo.vue_services_externalletter' => 'services-external-letter',
        'seo.vue_services_externalletterreceipt' => 'services-external-letter-receipt',
        'seo.vue_services_studentpermit' => 'services-student-permit',
        'seo.vue_services_mutation' => 'services-mutation',
        'seo.vue_services_graduation' => 'services-graduation',
        'seo.vue_services_powerofattorney' => 'services-power-of-attorney',
        'seo.vue_services_complaint' => 'services-complaint',
        'seo.vue_services_complainttransparency' => 'services-complaint-transparency',
        'seo.vue_services_guestbook' => 'services-guestbook',
        'seo.vue_services_legalization' => 'services-legalization',
    ];

    /** Peta eksplisit jenis section per blockId non-SEO. */
    private const BLOCK_TYPES = [
        'home.hero' => PublicSectionType::HERO,
        'home.welcome' => PublicSectionType::TEXT,
        'home.zi' => PublicSectionType::CONFIG,
        'home.services' => PublicSectionType::CARDS,
        'home.notice' => PublicSectionType::NOTICE,
        'home.programs' => PublicSectionType::CARDS,
        'home.facilities' => PublicSectionType::CARDS,
        'home.ticker' => PublicSectionType::LIST,
        'school.programs' => PublicSectionType::CARDS,
        'school.student_life' => PublicSectionType::CARDS,
        'profile.values' => PublicSectionType::CARDS,
        'profile.pillars' => PublicSectionType::CARDS,
        'integrity.config' => PublicSectionType::CONFIG,
        'integrity.areas' => PublicSectionType::CARDS,
        'library.spotlight' => PublicSectionType::TEXT,
        'shell.footer' => PublicSectionType::CONFIG,
    ];

    /** Field blok lama → kolom section per kategori. */
    private const COLUMN_FIELDS = [
        'eyebrow' => 'eyebrow', 'badge' => 'eyebrow', 'badge_primary' => 'eyebrow', 'label' => 'eyebrow', 'pill_label' => 'eyebrow',
        'title' => 'title', 'headline' => 'title', 'headline_prefix' => 'title',
        'subtitle' => 'subtitle', 'lead' => 'subtitle', 'tagline' => 'subtitle',
        'description' => 'body', 'message' => 'body',
        'cta_label' => 'cta_label', 'link_label' => 'cta_label',
        'cta_url' => 'cta_url', 'link_url' => 'cta_url',
        'image_url' => 'media_path', 'media_path' => 'media_path', 'og_image' => 'media_path',
        'media_alt' => 'media_alt',
        'starts_at' => 'visible_from', 'visible_from' => 'visible_from',
        'ends_at' => 'visible_until', 'visible_until' => 'visible_until',
    ];

    /** Blok yang diabaikan karena konfigurasi tampilan, bukan konten. */
    private const SKIPPED = ['shell.options'];

    public static function isMicrocopy(string $blockId): bool
    {
        return str_starts_with($blockId, 'copy.');
    }

    public static function isSkipped(string $blockId): bool
    {
        return in_array($blockId, self::SKIPPED, true);
    }

    public static function isMapped(string $blockId): bool
    {
        return ! self::isMicrocopy($blockId)
            && ! self::isSkipped($blockId)
            && self::target($blockId) !== null;
    }

    /** @return ?array{page: string, key: string, type: PublicSectionType} */
    public static function target(string $blockId): ?array
    {
        if (str_starts_with($blockId, 'seo.')) {
            $slug = self::SEO_PAGE_MAP[$blockId] ?? null;
            if ($slug === null) {
                return null;
            }

            return ['page' => $slug, 'key' => 'seo', 'type' => PublicSectionType::SEO];
        }

        if (! str_contains($blockId, '.')) {
            return null;
        }

        [$page, $key] = explode('.', $blockId, 2);
        if ($page === '' || $key === '') {
            return null;
        }

        $type = self::BLOCK_TYPES[$blockId] ?? self::inferType($key);

        return ['page' => $page, 'key' => $key, 'type' => $type];
    }

    private static function inferType(string $key): PublicSectionType
    {
        if ($key === 'hero' || str_ends_with($key, '_hero')) {
            return PublicSectionType::HERO;
        }
        if ($key === 'notice') {
            return PublicSectionType::NOTICE;
        }
        if (in_array($key, ['news', 'achievements', 'gallery', 'videos', 'downloads', 'teachers'], true)) {
            return PublicSectionType::COLLECTION;
        }

        return PublicSectionType::TEXT;
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array{columns: array<string, mixed>, options: array<string, mixed>, items: list<array<string, mixed>>}
     */
    public static function split(array $block, PublicSectionType $type = PublicSectionType::TEXT): array
    {
        $columns = [];
        $options = [];
        $items = [];

        foreach ($block as $field => $value) {
            if ($field === 'id' || $field === 'visible') {
                continue;
            }
            if ($field === 'items' && is_array($value)) {
                foreach (array_values($value) as $item) {
                    if (is_array($item)) {
                        $rawItem = [
                            'title' => (string) ($item['title'] ?? ''),
                            'subtitle' => isset($item['subtitle']) ? (string) $item['subtitle'] : null,
                            'body' => (string) ($item['description'] ?? ($item['body'] ?? '')),
                            'badge' => isset($item['badge']) ? (string) $item['badge'] : null,
                            'icon' => isset($item['icon']) ? (string) $item['icon'] : null,
                            'image_path' => (string) ($item['image_url'] ?? ($item['image_path'] ?? '')),
                            'image_alt' => isset($item['image_alt']) ? (string) $item['image_alt'] : null,
                            'link_url' => (string) ($item['link'] ?? ($item['link_url'] ?? '')),
                            'link_label' => isset($item['link_label']) ? (string) $item['link_label'] : null,
                            'meta' => array_diff_key($item, array_flip(['id', 'title', 'subtitle', 'description', 'body', 'badge', 'icon', 'image_url', 'image_path', 'image_alt', 'link', 'link_url', 'link_label'])),
                        ];
                        $filteredItem = $type->allowsItems() ? $type->filterItemAttributes($rawItem) : [];
                        if ($filteredItem !== []) {
                            $items[] = $filteredItem;
                        }
                    }
                }

                continue;
            }

            $column = self::mapFieldForType((string) $field, $type);
            if ($column !== null && (is_string($value) || $value === null) && ! array_key_exists($column, $columns)) {
                $columns[$column] = $value === '' && in_array($column, ['visible_from', 'visible_until'], true) ? null : $value;
            } else {
                $options[$field] = $value;
            }
        }

        $filteredColumns = $type->filterSectionAttributes([...$columns, 'options' => $options]);
        $filteredOptions = is_array($filteredColumns['options'] ?? null) ? $filteredColumns['options'] : [];
        unset($filteredColumns['options']);

        return ['columns' => $filteredColumns, 'options' => $filteredOptions, 'items' => $items];
    }

    private static function mapFieldForType(string $field, PublicSectionType $type): ?string
    {
        if ($type === PublicSectionType::SEO) {
            return match ($field) {
                'title' => 'title',
                'description', 'subtitle' => 'subtitle',
                'og_image', 'image_url', 'media_path' => 'media_path',
                'media_alt' => 'media_alt',
                default => null,
            };
        }

        if ($type === PublicSectionType::HERO && $field === 'description') {
            return 'subtitle';
        }

        return self::COLUMN_FIELDS[$field] ?? null;
    }
}
