<?php

declare(strict_types=1);

namespace App\Modules\Core\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PublicSectionItem extends Model
{
    use SoftDeletes;

    protected $table = 'public_section_items';

    protected $fillable = [
        'uuid',
        'section_id',
        'sort_order',
        'visible',
        'visible_from',
        'visible_until',
        'title',
        'subtitle',
        'body',
        'badge',
        'icon',
        'image_path',
        'image_alt',
        'link_url',
        'link_label',
        'meta',
        'updated_by',
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $item): void {
            if (empty($item->uuid)) {
                $item->uuid = (string) Str::uuid();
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
            'meta' => 'array',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(PublicSection::class, 'section_id');
    }
}
