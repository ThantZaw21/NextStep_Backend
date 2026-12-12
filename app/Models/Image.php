<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Image extends BaseModel
{
    protected $table = 'images';

    protected $fillable = [
        'related_table',
        'related_record_id',
        'image_type',
        'file_name',
        'file_path',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'related_record_id')
            ->where('related_table', 'companies');
    }
}