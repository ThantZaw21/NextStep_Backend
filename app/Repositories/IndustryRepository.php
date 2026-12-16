<?php

namespace App\Repositories;

use App\Contracts\IndustryInterface;
use App\Models\Industry;
use Illuminate\Database\Eloquent\Collection;

class IndustryRepository implements IndustryInterface
{
    public function getAllIndustries(): Collection
    {
        return Industry::with('jobCategories')
            ->orderBy('name')
            ->get();
    }
}
