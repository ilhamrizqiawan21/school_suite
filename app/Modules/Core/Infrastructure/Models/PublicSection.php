<?php

declare(strict_types=1);

namespace App\Modules\Core\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PublicSection extends Model
{
    use SoftDeletes;

    protected $table = 'public_sections';

    protected $fillable = [
        'uuid',
        'school_id',
        'page',
        'key',
        'type',
        'visible',
        'visible_from',
        'visible_until',
        'sort_order',
        'eyebrow',
        'title',
        'subtitle',
        'body',
        'cta_label',
        'cta_url',
        'media_path',
        'media_alt',
        'options',
        'updated_by',
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $section): void {
            if (empty($section->uuid)) {
                $section->uuid = (string) Str::uuid();
            }
            if (empty($section->type)) {
                $section->type = 'text';
            }
        });
    }

    protected function casts(): array
    {
        return [
            'visible' => 'boolean',
            'visible_from' => 'datetime',
            'visible_until' => 'datetime',
            'sort_order' => 'integer',
            'options' => 'array',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PublicSectionItem::class, 'section_id')->orderBy('sort_order')->orderBy('id');
    }
}
