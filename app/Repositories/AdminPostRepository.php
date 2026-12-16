<?php

namespace App\Repositories;

use App\Models\CommonValue;
use App\Models\Job;

class AdminPostRepository
{
    /**
     * Get job post statistics.
     */
    public function getStatistics(): array
    {
        return [
            'total_posts' => Job::count(),

            'published_posts' => Job::whereHas('status', function ($query) {
                $query->where('category', 'job_status')
                    ->where('value', 'published');
            })->count(),

            'draft_posts' => Job::whereHas('status', function ($query) {
                $query->where('category', 'job_status')
                    ->where('value', 'draft');
            })->count(),

            'internship_posts' => Job::whereHas('jobType', function ($query) {
                $query->where('category', 'job_type')
                    ->where('value', 'internship');
            })->count(),
        ];
    }

    /**
     * Retrieve all posts with their related information.
     */
    public function getAllPosts()
    {
        return Job::with([
            'company:id,name',
            'creator:id,first_name,middle_name,last_name,email',
            'jobType:id,label,value',
            'status:id,label,value',
        ])
            ->latest()
            ->get([
                'id',
                'company_id',
                'created_by',
                'title',
                'job_type_id',
                'location',
                'description',
                'status_id',
                'created_at',
            ]);
    }

    /**
     * Update a post's job status.
     */
    public function updatePostStatus(int $postId, string $statusValue): Job
    {
        $status = CommonValue::query()
            ->where('category', 'job_status')
            ->where('value', $statusValue)
            ->where('is_active', true)
            ->firstOrFail();

        $post = Job::findOrFail($postId);
        $post->status_id = $status->id;
        $post->save();

        return $post->load('status');
    }
}
