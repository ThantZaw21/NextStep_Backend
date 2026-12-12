<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CommonValue;
use App\Services\InterviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InterviewController extends Controller
{
    protected InterviewService $interviewService;

    public function __construct(InterviewService $interviewService)
    {
        parent::__construct($interviewService);

        $this->interviewService = $interviewService;
    }

    public function types(): JsonResponse
    {
        $types = CommonValue::query()
            ->where('category', 'interview_type')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'label', 'value']);

        return $this->apiResponse(
            $types,
            200,
            'Interview types retrieved successfully.'
        );
    }

    /**
     * Schedule an interview for a company applicant.
     */
    public function schedule(
        Request $request,
        int $applicationId
    ): JsonResponse {
        $validated = $request->validate([
            'interview_type_id' => [
                'required',
                'integer',
            ],
            'scheduled_at' => [
                'required',
                'date',
                'after:now',
            ],
            'meeting_link' => [
                'nullable',
                'url',
                'max:255',
            ],
            'location' => [
                'nullable',
                'string',
                'max:255',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        $interview = $this->interviewService->scheduleInterview(
            $request->user(),
            $applicationId,
            $validated
        );

        return $this->apiResponse(
            $interview,
            201,
            'Interview scheduled successfully.'
        );
    }

    /**
     * Retrieve all interviews for a company applicant.
     */
    public function listInterviews(
        Request $request,
        int $applicationId
    ): JsonResponse {
        $interviews = $this->interviewService->getInterviews(
            $request->user(),
            $applicationId
        );

        return $this->apiResponse(
            $interviews,
            200,
            'Interviews retrieved successfully.'
        );
    }

    /**
     * Reschedule an existing interview.
     */
    public function reschedule(
        Request $request,
        int $applicationId,
        int $interviewId
    ): JsonResponse {
        $validated = $request->validate([
            'interview_type_id' => [
                'sometimes',
                'integer',
            ],
            'scheduled_at' => [
                'sometimes',
                'required',
                'date',
                'after:now',
            ],
            'meeting_link' => [
                'sometimes',
                'nullable',
                'url',
                'max:255',
            ],
            'location' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],
            'notes' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ]);

        $interview = $this->interviewService->rescheduleInterview(
            $request->user(),
            $applicationId,
            $interviewId,
            $validated
        );

        return $this->apiResponse(
            $interview,
            200,
            'Interview rescheduled successfully.'
        );
    }

    /**
     * Cancel a scheduled interview.
     */
    public function cancel(
        Request $request,
        int $applicationId,
        int $interviewId
    ): JsonResponse {
        $interview = $this->interviewService->cancelInterview(
            $request->user(),
            $applicationId,
            $interviewId
        );

        return $this->apiResponse(
            $interview,
            200,
            'Interview cancelled successfully.'
        );
    }

    public function myInterviews(Request $request): JsonResponse
    {
        $interviews = $this->interviewService->getMyInterviews(
            $request->user()
        );

        return $this->apiResponse(
            $interviews,
            200,
            'Your interviews retrieved successfully.'
        );
    }

    /**
     * Retrieve all interviews belonging to the authenticated company.
     */
    public function companyInterviews(Request $request): JsonResponse
    {
        $interviews = $this->interviewService->getCompanyInterviews(
            $request->user()
        );

        return $this->apiResponse(
            $interviews,
            200,
            'Company interviews retrieved successfully.'
        );
    }
}
