<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface JobCategoryInterface extends BaseInterface
{
    public function getAllCategories(): Collection;
}