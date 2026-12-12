<?php

namespace App\Services;

use App\Contracts\JobCategoryInterface;
use Illuminate\Database\Eloquent\Collection;

class JobCategoryService
{
    protected JobCategoryInterface $jobCategoryRepository;

    public function __construct(JobCategoryInterface $jobCategoryRepository)
    {
        $this->jobCategoryRepository = $jobCategoryRepository;
    }

    public function getAllCategories(): Collection
    {
        return $this->jobCategoryRepository->getAllCategories();
    }
}