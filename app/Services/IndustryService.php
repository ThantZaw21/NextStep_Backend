<?php

namespace App\Services;

use App\Contracts\IndustryInterface;
use Illuminate\Database\Eloquent\Collection;

class IndustryService
{
    protected IndustryInterface $industryRepository;

    public function __construct(IndustryInterface $industryRepository)
    {
        $this->industryRepository = $industryRepository;
    }

    public function getAllIndustries(): Collection
    {
        return $this->industryRepository->getAllIndustries();
    }
}
