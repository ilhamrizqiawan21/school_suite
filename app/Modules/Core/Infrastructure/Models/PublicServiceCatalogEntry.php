<?php

declare(strict_types=1);

namespace App\Modules\Core\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class PublicServiceCatalogEntry extends Model
{
    protected $table = 'public_service_catalog';

    protected $fillable = [
        'school_id',
        'code',
        'available',
        'maintenance_message',
        'sort_order',
        'visible',
        'label_override',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'available' => 'boolean',
            'visible' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
