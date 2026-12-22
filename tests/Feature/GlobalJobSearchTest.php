<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GlobalJobSearchTest extends TestCase
{
    public function test_it_searches_jooble_and_returns_global_jobs(): void
    {
        config()->set('services.jooble.api_key', 'test-jooble-key');

        Http::fake([
            'my.jooble.org/api/test-jooble-key' => Http::response([
                'totalCount' => 1,
                'jobs' => [
                    [
                        'id' => 'global-job-1',
                        'title' => 'Software Engineer',
                        'company' => 'Example Company',
                    ],
                ],
            ]),
        ]);

        $this->postJson('/api/v1/global-jobs/search', [
            'keywords' => 'software engineer',
            'location' => 'Bern',
            'page' => 2,
        ])->assertOk()
            ->assertJsonPath('data.totalCount', 1)
            ->assertJsonPath('data.jobs.0.title', 'Software Engineer');

        Http::assertSent(fn (ClientRequest $request) =>
            $request->method() === 'POST'
            && $request->url() === 'https://my.jooble.org/api/test-jooble-key'
            && $request['keywords'] === 'software engineer'
            && $request['location'] === 'Bern'
            && $request['page'] === 2
        );
    }

    public function test_it_returns_service_unavailable_when_jooble_is_not_configured(): void
    {
        config()->set('services.jooble.api_key', null);

        $this->postJson('/api/v1/global-jobs/search', [
            'keywords' => 'software engineer',
        ])->assertServiceUnavailable()
            ->assertJsonPath('message', 'Global job search is not configured.');

        Http::assertNothingSent();
    }
}
