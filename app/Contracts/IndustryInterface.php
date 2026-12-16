<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface IndustryInterface
{
    public function getAllIndustries(): Collection;
}
