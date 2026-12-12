<?php

namespace App\Repositories;

use App\Contracts\JobCategoryInterface;
use Illuminate\Database\Eloquent\Collection;

class JobCategoryRepository extends BaseRepository implements JobCategoryInterface
{
    public function __construct()
    {
        // Initialize BaseRepository with the JobCategory model.
        parent::__construct('JobCategory');
    }

    /**
     * Retrieve all job categories.
     */
    public function getAllCategories(): Collection
    {
        return $this->model->newQuery()
            ->orderBy('name', 'asc')
            ->get([
                'id',
                'name',
                'description',
            ]);
    }
}
