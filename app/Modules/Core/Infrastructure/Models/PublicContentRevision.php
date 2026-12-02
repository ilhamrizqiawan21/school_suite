<?php

declare(strict_types=1);

namespace App\Modules\Core\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class PublicContentRevision extends Model
{
    protected $table = 'public_content_revisions';

    protected $fillable = [
        'school_id',
        'revision_no',
        'status',
        'snapshot',
        'note',
        'publish_at',
        'published_at',
        'restored_from_revision_no',
        'published_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'publish_at' => 'datetime',
            'published_at' => 'datetime',
            'revision_no' => 'integer',
            'restored_from_revision_no' => 'integer',
        ];
    }
}
