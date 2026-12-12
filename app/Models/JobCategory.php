<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobCategory extends BaseModel
{
    protected $fillable = [
        'name',
        'description',
    ];
}