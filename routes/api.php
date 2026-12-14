<?php

use App\Http\Controllers\Api\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\CandidateController;
use App\Http\Controllers\Api\ClientProfileController;
use App\Http\Controllers\Api\CommonTableController;
use App\Http\Controllers\Api\JobController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\JobCategoryController;
use App\Http\Controllers\Api\JobOptionController;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\OAuthController;
use App\Http\Controllers\Auth\OtpVerificationController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;

use App\Http\Controllers\TwoFactorController;
use App\Http\Resources\UserResource;

use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\CompanyInvitationController;
use App\Http\Controllers\Api\SavedJobController;

use App\Http\Controllers\Api\NotificationController;

use App\Http\Controllers\Api\InterviewController;
use App\Http\Controllers\Api\Admin\AdminDashboardController;

use App\Http\Controllers\Api\Admin\AdminCompanyController;
use App\Http\Controllers\Api\Admin\AdminUserController;

use App\Http\Controllers\Api\Admin\AdminPostController;
/*
|--------------------------------------------------------------------------
| 1. AUTHENTICATION ROUTES
|--------------------------------------------------------------------------
| Guest authentication routes.
| No authentication token is required.
*/

Route::middleware('guest')->prefix('auth')->group(function () {

    // Registration
    Route::post('register', [RegisteredUserController::class, 'register']);
    Route::post('frontend/register', [RegisteredUserController::class, 'registerFrontend']);

    // Email verification
    Route::post('verify-email', [OtpVerificationController::class, 'verify']);
    Route::post('frontend/verify-email', [OtpVerificationController::class, 'verifyFrontend']);

    // Resend verification code
    Route::post('resend-code', [RegisteredUserController::class, 'resendCode']);
    Route::post('frontend/resend-code', [RegisteredUserController::class, 'resendFrontendCode']);

    // Login
    Route::post('login', [AuthenticatedSessionController::class, 'apiLogin']);

    // Password recovery
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store']);
    Route::post('reset-password', [NewPasswordController::class, 'verifyForgotcode']);
    Route::post('resend-code-password', [NewPasswordController::class, 'resendCodePassword']);

    // OAuth
    Route::get('google', [OAuthController::class, 'redirectToGoogle']);
    Route::get('github', [OAuthController::class, 'redirectToGithub']);
});


/*
|--------------------------------------------------------------------------
| 2. PUBLIC APIs - JOB SEEKER / VISITOR
|--------------------------------------------------------------------------
| Public data accessible without authentication.
*/

// Location data
Route::prefix('v1/locations')->controller(LocationController::class)->group(function () {
    Route::get('countries', 'countries');
    Route::get('states/{countryId}', 'states');
    Route::get('districts/{stateId}', 'districts');
    Route::get('townships/{districtId}', 'townships');
    Route::get('wards/{townshipId}', 'wards');
});

// Job discovery
Route::prefix('v1/jobs')->controller(JobController::class)->group(function () {
    Route::get('/', 'getPublishedJobs');
    Route::get('{id}', 'getPublishedJobById')->whereNumber('id');
    Route::get(
        'company/{companyId}',
        'getPublishedCompanyJobs'
    )->whereNumber('companyId');
});

// Company discovery
Route::prefix('v1/public/companies')->controller(CompanyController::class)->group(function () {
    Route::get('/', 'publicIndex');
    Route::get('{companyId}', 'publicShow')->whereNumber('companyId');
});


/*
|--------------------------------------------------------------------------
| 3. SEEKER PROFILE APIs
|--------------------------------------------------------------------------
| Requires authentication.
*/

Route::middleware('auth:api')->group(function () {

    // Basic profile
    Route::get('/v1/profile', [ProfileController::class, 'getProfile']);
    Route::put('/v1/profile', [ProfileController::class, 'updateProfile']);
    Route::post('/v1/profile/photo', [ProfileController::class, 'updateProfilePhoto']);
    Route::get('/v1/profile/photo', [ProfileController::class, 'getProfilePhoto']);

    // Education management
    Route::get('/v1/profile/educations', [ProfileController::class, 'getEducations']);
    Route::post('/v1/profile/educations', [ProfileController::class, 'storeEducation']);
    Route::put('/v1/profile/educations/{id}', [ProfileController::class, 'updateEducation']);
    Route::delete('/v1/profile/educations/{id}', [ProfileController::class, 'deleteEducation']);

    // Work Experience
    Route::get('/v1/profile/experiences', [ProfileController::class, 'getExperiences']);
    Route::post('/v1/profile/experiences', [ProfileController::class, 'storeExperience']);
    Route::put('/v1/profile/experiences/{id}', [ProfileController::class, 'updateExperience']);
    Route::delete('/v1/profile/experiences/{id}', [ProfileController::class, 'deleteExperience']);

    // Profile Skills
    Route::get('/v1/profile/skills', [ProfileController::class, 'getSkills']);
    Route::post('/v1/profile/skills', [ProfileController::class, 'storeSkill']);
    Route::put('/v1/profile/skills/{id}', [ProfileController::class, 'updateSkill']);
    Route::delete('/v1/profile/skills/{id}', [ProfileController::class, 'deleteSkill']);

    Route::get(
        '/v1/profile/proficiency-levels',
        [ProfileController::class, 'getProficiencyLevels']
    );

    // Job Applications
    Route::prefix('v1/applications')
        ->controller(ApplicationController::class)
        ->group(function () {
            Route::post('/jobs/{job}', 'apply');
            Route::get('/my-applications', 'myApplications');
            Route::patch('/{applicationId}/offer-response', 'respondToOffer')->whereNumber('applicationId');
            Route::get('/{applicationId}', 'applicationDetails');
        });
});


/*
|--------------------------------------------------------------------------
| 4. CAREER PROFILE, CERTIFICATIONS AND RESUMES
|--------------------------------------------------------------------------
| Requires authentication.
*/

Route::middleware('auth:api')->prefix('v1/profile')->group(function () {

    // Career interests
    Route::get('/career-interests/options', [ProfileController::class, 'getCareerInterestOptions']);
    Route::get('/career-interests', [ProfileController::class, 'getCareerInterests']);
    Route::put('/career-interests', [ProfileController::class, 'updateCareerInterests']);

    // Certifications
    Route::get('/certifications', [ProfileController::class, 'getCertifications']);
    Route::post('/certifications', [ProfileController::class, 'storeCertification']);
    Route::put('/certifications/{id}', [ProfileController::class, 'updateCertification']);
    Route::delete('/certifications/{id}', [ProfileController::class, 'deleteCertification']);
    Route::get('/certifications/{id}/image', [ProfileController::class, 'getCertificationImage']);

    // Resume management
    Route::get('/resumes', [ProfileController::class, 'getResumes']);
    Route::post('/resumes', [ProfileController::class, 'uploadResume']);
    Route::get('/resumes/{id}/download', [ProfileController::class, 'downloadResume']);
    Route::delete('/resumes/{id}', [ProfileController::class, 'deleteResume']);
});


/*
|--------------------------------------------------------------------------
| 5. PROTECTED AUTHENTICATION ROUTES
|--------------------------------------------------------------------------
| Authentication token and ACL middleware required.
*/

Route::middleware(['auth:api', 'acl'])->prefix('v1')->group(function () {

    // Email verification
    Route::get('verify-email', EmailVerificationPromptController::class);

    Route::get('verify-email/{id}/{hash}', [VerifyEmailController::class])
        ->middleware(['signed', 'throttle:6,1']);

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1');

    // Password management
    Route::post('confirm-password', [ConfirmablePasswordController::class, 'passwordConfirm']);
    Route::post('change-password', [ConfirmablePasswordController::class, 'passwordchange']);
    Route::put('password', [PasswordController::class, 'update']);

    // Two-factor authentication
    Route::post('two-factor/enable', [TwoFactorController::class, 'enable']);
    Route::post('two-factor/disable', [TwoFactorController::class, 'disable']);
    Route::post('two-factor/verify', [TwoFactorController::class, 'verifyCode']);
});


/*
|--------------------------------------------------------------------------
| 6. BASECODE API MODULES
|--------------------------------------------------------------------------
| Reusable application functionality.
| Requires authentication.
*/

Route::middleware('auth:api')->prefix('v1')->group(function () {

    // Current authenticated user
    Route::get('me', function (Request $request) {
        return response()->json([
            'user' => new UserResource($request->user()),
        ]);
    });

    // User management
    Route::apiResource('users', UserController::class);

    // Organization management
    Route::get('organizations', [OrganizationController::class, 'index']);
    Route::get('organizations/{id}', [OrganizationController::class, 'show']);

    // Client profile management
    Route::apiResource('client-profiles', ClientProfileController::class);

    // Role and permission management
    Route::apiResource('roles', RoleController::class);

    // Dynamic common tables
    Route::apiResource('common-tables', CommonTableController::class);

    // Logout
    Route::post('logout', [AuthenticatedSessionController::class, 'apiLogout']);
});


/*
|--------------------------------------------------------------------------
| 7. NEXTSTEP API MODULES
|--------------------------------------------------------------------------
| Project-specific functionality.
| Requires authentication.
*/

Route::middleware('auth:api')->prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | COMPANY MODULE
    |--------------------------------------------------------------------------
    */

    // Company registration
    Route::post('companies/register', [CompanyController::class, 'register']);

    // Companies belonging to the authenticated user
    Route::get('companies', [CompanyController::class, 'index']);

    // Update company profile
    Route::put('companies/{companyId}', [CompanyController::class, 'updateCompanyProfile'])
        ->whereNumber('companyId');

    Route::post(
        'companies/{companyId}/logo',
        [CompanyController::class, 'uploadLogo']
    )->whereNumber('companyId');

    // Company recruiters
    Route::get('companies/{companyId}/recruiters', [CompanyController::class, 'recruiters']);
    Route::get(
        'companies/{companyId}/recruiters/{recruiterId}/photo',
        [CompanyController::class, 'recruiterPhoto']
    )->whereNumber('companyId')->whereNumber('recruiterId');

    Route::get(
        'companies/{company}/invitations/pending',
        [CompanyInvitationController::class, 'pending']
    );

    Route::delete(
        'companies/{companyId}/recruiters/{recruiterId}',
        [CompanyController::class, 'removeRecruiter']
    );

    // Company invitations
    Route::post(
        'companies/{company}/invitations',
        [CompanyInvitationController::class, 'invite']
    )->middleware('verified');

    // Accept a company recruiter invitation
    Route::post(
        'companies/invitations/accept',
        [CompanyInvitationController::class, 'accept']
    )->middleware('verified');

    Route::get(
        'company/shortlisted-applicants',
        [ApplicationController::class, 'shortlistedApplicants']
    );


    /*
    |--------------------------------------------------------------------------
    | JOB MANAGEMENT MODULE
    |--------------------------------------------------------------------------
    */

    // Job creation
    Route::post('jobs', [JobController::class, 'create']);

    // Job categories and options
    Route::get('job-categories', [JobCategoryController::class, 'index']);
    Route::get('job-options', [JobOptionController::class, 'index']);

    // Company job management
    Route::get('company/jobs', [JobController::class, 'getCompanyJobs']);

    // Update company job
    Route::put(
        'company/jobs/{id}',
        [JobController::class, 'updateCompanyJob']
    )->whereNumber('id');

    // Delete company job
    Route::delete('company/jobs/{id}', [JobController::class, 'deleteCompanyJob'])
        ->whereNumber('id');


    /*
    |--------------------------------------------------------------------------
    | APPLICATION MANAGEMENT MODULE
    |--------------------------------------------------------------------------
    */

    // Company applicants
    Route::get('company/applicants', [ApplicationController::class, 'companyApplicants']);

    Route::get(
        'company/applicants/{applicationId}',
        [ApplicationController::class, 'companyApplicantDetails']
    );

    Route::get(
        'company/applicants/{applicationId}/photo',
        [ApplicationController::class, 'companyApplicantPhoto']
    );

    Route::get(
        'company/applicants/{applicationId}/resume',
        [ApplicationController::class, 'downloadApplicantResume']
    );

    // Shortlist an applicant for further recruitment consideration.
    Route::post(
        'company/applicants/{applicationId}/shortlist',
        [ApplicationController::class, 'shortlistApplicant']
    )->whereNumber('applicationId');

    // Send a formal job offer to an applicant.
    Route::post(
        'company/applicants/{applicationId}/offer',
        [ApplicationController::class, 'sendOffer']
    )->whereNumber('applicationId');

    Route::post(
        'company/applicants/{applicationId}/reject',
        [ApplicationController::class, 'rejectApplicant']
    );

    Route::patch(
        'company/applicants/{applicationId}/status',
        [ApplicationController::class, 'updateApplicantStatus']
    )->whereNumber('applicationId');

    // Company Applicant Interviews
    Route::get('company/interview-types', [InterviewController::class, 'types']);

    // Retrieve all company interviews
    Route::get(
        'company/interviews',
        [InterviewController::class, 'companyInterviews']
    );

    Route::prefix('company/applicants/{applicationId}/interviews')
        ->whereNumber('applicationId')
        ->group(function () {

            // Schedule an interview
            Route::post('/', [InterviewController::class, 'schedule']);

            // Retrieve interview history
            Route::get('/', [InterviewController::class, 'listInterviews']);

            // Reschedule an existing interview
            Route::patch('/{interviewId}', [
                InterviewController::class,
                'reschedule'
            ])->whereNumber('interviewId');

            // Cancel a scheduled interview.
            Route::patch('/{interviewId}/cancel', [
                InterviewController::class,
                'cancel'
            ])->whereNumber('interviewId');

        });

    // Candidate Interviews
    Route::get(
        'candidate/interviews',
        [InterviewController::class, 'myInterviews']
    );

    /*
    |--------------------------------------------------------------------------
    | SAVED JOBS MODULE
    |--------------------------------------------------------------------------
    */

    Route::prefix('saved-jobs')
        ->controller(SavedJobController::class)
        ->group(function () {
            Route::get('/', 'listSavedJobs');
            Route::post('/{jobId}', 'save')->whereNumber('jobId');
            Route::delete('/{jobId}', 'remove')->whereNumber('jobId');
            Route::get('/{jobId}/check', 'check')->whereNumber('jobId');
        });


    /*
    |--------------------------------------------------------------------------
    | CANDIDATE DISCOVERY MODULE
    |--------------------------------------------------------------------------
    */

    // Candidates available to companies
    Route::get('company/candidates', [CandidateController::class, 'index']);
    Route::get(
        'company/candidates/{candidateId}',
        [CandidateController::class, 'show']
    )->whereNumber('candidateId');
    Route::get(
        'company/candidates/{candidateId}/photo',
        [CandidateController::class, 'photo']
    )->whereNumber('candidateId');
    Route::get(
        'company/candidates/{candidateId}/resumes/{resumeId}/download',
        [CandidateController::class, 'downloadResume']
    )->whereNumber('candidateId')->whereNumber('resumeId');

    // Send a predefined recruitment contact email to a candidate
    Route::post(
        'company/candidates/{candidateId}/contact',
        [CandidateController::class, 'contact']
    )->whereNumber('candidateId');

    /*
|--------------------------------------------------------------------------
| NOTIFICATION MODULE
|--------------------------------------------------------------------------
*/

    Route::prefix('notifications')
        ->controller(NotificationController::class)
        ->group(function () {

            // Retrieve authenticated user's notifications.
            Route::get('/', 'getNotifications');

            // Get unread notification count.
            Route::get('/unread-count', 'unreadCount');

            // Mark one notification as read.
            Route::patch('/{notificationId}/read', 'markAsRead')
                ->whereNumber('notificationId');

            // Mark all notifications as read.
            Route::patch('/read-all', 'markAllAsRead');
        });

    /*
|--------------------------------------------------------------------------
| ADMIN MODULE
|--------------------------------------------------------------------------
*/

    /*
    |--------------------------------------------------------------------------
    | ADMIN MODULE
    |--------------------------------------------------------------------------
    */

    Route::middleware(['auth:api', 'permission:view admin dashboard'])
        ->prefix('admin')
        ->group(function () {
            Route::get('/dashboard', [AdminDashboardController::class, 'index']);

            Route::get('/companies', [AdminCompanyController::class, 'index']);

            Route::get('/users', [AdminUserController::class, 'index']);

            Route::get('/posts', [AdminPostController::class, 'index']);
        });


});

