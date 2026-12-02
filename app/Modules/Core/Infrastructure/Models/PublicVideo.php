<?php

declare(strict_types=1);

namespace App\Modules\Core\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PublicVideo extends Model
{
    use SoftDeletes;

    protected $table = 'public_videos';

    protected $fillable = [
        'school_id',
        'title',
        'youtube_id',
        'description',
        'published_at',
        'is_featured',
        'sort_order',
        'visible',
        'meta',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'visible' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
            'meta' => 'array',
        ];
    }
}
