<?php

use App\Models\CommonValue;
use App\Models\Job;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Example built-in command
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('jobs:publish-scheduled', function () {
    $draftStatusId = CommonValue::query()
        ->where('category', 'job_status')
        ->where('value', 'draft')
        ->where('is_active', true)
        ->value('id');
    $publishedStatusId = CommonValue::query()
        ->where('category', 'job_status')
        ->where('value', 'published')
        ->where('is_active', true)
        ->value('id');

    if (!$draftStatusId || !$publishedStatusId) {
        $this->error('Draft and published job statuses must be configured.');
        return 1;
    }

    $publishedCount = Job::query()
        ->where('status_id', $draftStatusId)
        ->whereNotNull('scheduled_at')
        ->where('scheduled_at', '<=', now())
        ->update([
            'status_id' => $publishedStatusId,
            'scheduled_at' => null,
        ]);

    $this->info("Published {$publishedCount} scheduled job(s).");
    return 0;
})->purpose('Publish job posts whose scheduled time has arrived');

Schedule::command('jobs:publish-scheduled')->everyMinute();