<?php

namespace App\Services;

use App\Repositories\AdminPostRepository;

class AdminPostService
{
    public function __construct(
        protected AdminPostRepository $repository
    ) {
    }

    /**
     * Get all admin posts page data.
     */
    public function getPostsData(): array
    {
        return [
            'statistics' => $this->repository->getStatistics(),
            'posts' => $this->repository->getAllPosts(),
        ];
    }
}