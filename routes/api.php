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
use App\Http\Controllers\Api\IndustryController;
use App\Http\Controllers\Api\GlobalJobSearchController;

use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\Company\ActivityLogController;

/*
|--------------------------------------------------------------------------
| 1. AUTHENTICATION ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->prefix('auth')->group(function () {

    Route::post('complete-reset-password', [
        NewPasswordController::class,
        'resetPassword'
    ]);

    Route::post('complete-reset-password', [
        NewPasswordController::class,
        'resetPassword'
    ]);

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

Route::post('auth/google/two-factor', [OAuthController::class, 'verifyGoogleTwoFactor'])
    ->middleware('throttle:6,1');


/*
|--------------------------------------------------------------------------
| 2. PUBLIC APIs - JOB SEEKER / VISITOR
|--------------------------------------------------------------------------
*/

// Location data
Route::prefix('v1/locations')->controller(LocationController::class)->group(function () {
    Route::get('countries', 'countries');
    Route::get('states/{countryId}', 'states');
    Route::get('districts/{stateId}', 'districts');
    Route::get('townships/{districtId}', 'townships');
    Route::get('wards/{townshipId}', 'wards');
});

// Public job discovery
Route::prefix('v1/jobs')->controller(JobController::class)->group(function () {
    Route::get('/', 'getPublishedJobs');
    Route::get('{id}', 'getPublishedJobById')->whereNumber('id');

    Route::get(
        'company/{companyId}',
        'getPublishedCompanyJobs'
    )->whereNumber('companyId');
});

Route::post(
    'v1/global-jobs/search',
    [GlobalJobSearchController::class, 'search']
)->middleware('throttle:30,1');

// Public company discovery
Route::prefix('v1/public/companies')->controller(CompanyController::class)->group(function () {
    Route::get('/', 'publicIndex');
    Route::get('{companyId}', 'publicShow')->whereNumber('companyId');
});

// Contact Us
Route::post('v1/contact', [ContactController::class, 'send'])
    ->middleware('throttle:5,1');

/*
|--------------------------------------------------------------------------
| 3. SEEKER PROFILE APIs
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:api', 'user.active'])->group(function () {

    // Basic profile
    Route::get('/v1/profile', [ProfileController::class, 'getProfile']);
    Route::get('/v1/profile/career-statuses', [ProfileController::class, 'getCareerStatuses']);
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
            Route::patch('/{applicationId}/offer-response', 'respondToOffer')
                ->whereNumber('applicationId');
            Route::get('/{applicationId}', 'applicationDetails');
        });

    Route::get('/profile/completion', [
        ProfileController::class,
        'getProfileCompletion',
    ]);
});


/*
|--------------------------------------------------------------------------
| 4. CAREER PROFILE, CERTIFICATIONS AND RESUMES
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:api', 'user.active'])->prefix('v1/profile')->group(function () {

    // Career interests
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
*/

Route::middleware(['auth:api', 'user.active', 'acl'])->prefix('v1')->group(function () {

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
*/

Route::middleware(['auth:api', 'user.active'])->prefix('v1')->group(function () {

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
*/

Route::middleware(['auth:api', 'user.active'])->prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | COMPANY REGISTRATION
    |--------------------------------------------------------------------------
    | Accessible without company suspension checks.
    */

    Route::post('companies/register', [CompanyController::class, 'register']);

    Route::post(
        'companies/invitations/accept',
        [CompanyInvitationController::class, 'accept']
    )->middleware('verified');

    /*
    |--------------------------------------------------------------------------
    | COMPANY WORKSPACE
    |--------------------------------------------------------------------------
    | Only company-side routes are protected.
    */

    Route::middleware('company.active')->group(function () {

        // Companies belonging to the authenticated user
        Route::get('companies', [CompanyController::class, 'index']);

        // Company dashboard overview
        Route::get('company/overview', [CompanyController::class, 'overview']);

        // Update company profile
        Route::put('companies/{companyId}', [
            CompanyController::class,
            'updateCompanyProfile'
        ])->whereNumber('companyId');

        // Company logo
        Route::post('companies/{companyId}/logo', [
            CompanyController::class,
            'uploadLogo'
        ])->whereNumber('companyId');

        // Company recruiters
        Route::get('companies/{companyId}/recruiters', [
            CompanyController::class,
            'recruiters'
        ])->whereNumber('companyId');

        Route::get(
            'companies/{companyId}/recruiters/{recruiterId}/photo',
            [CompanyController::class, 'recruiterPhoto']
        )->whereNumber('companyId')->whereNumber('recruiterId');

        Route::delete(
            'companies/{companyId}/recruiters/{recruiterId}',
            [CompanyController::class, 'removeRecruiter']
        )->whereNumber('companyId')->whereNumber('recruiterId');

        // Company invitations
        Route::get(
            'companies/{company}/invitations/pending',
            [CompanyInvitationController::class, 'pending']
        );

        Route::post(
            'companies/{company}/invitations',
            [CompanyInvitationController::class, 'invite']
        )->middleware('verified');

        Route::post(
            'companies/{company}/invitations/{invitation}/resend',
            [CompanyInvitationController::class, 'resend']
        )->middleware('verified');

        Route::delete(
            'companies/{company}/invitations/{invitation}',
            [CompanyInvitationController::class, 'cancel']
        )->middleware('verified');

        Route::get(
            '/companies/{companyId}/activities',
            [ActivityLogController::class, 'history']
        );

        // Shortlisted applicants
        Route::get(
            'company/shortlisted-applicants',
            [ApplicationController::class, 'shortlistedApplicants']
        );

        /*
        |--------------------------------------------------------------------------
        | JOB MANAGEMENT
        |--------------------------------------------------------------------------
        */

        Route::post('jobs', [JobController::class, 'create']);

        Route::get('company/jobs', [
            JobController::class,
            'getCompanyJobs'
        ]);

        Route::get('company/jobs/{id}', [
            JobController::class,
            'getCompanyJob'
        ])->whereNumber('id');

        Route::put('company/jobs/{id}', [
            JobController::class,
            'updateCompanyJob'
        ])->whereNumber('id');

        Route::delete('company/jobs/{id}', [
            JobController::class,
            'deleteCompanyJob'
        ])->whereNumber('id');

        /*
        |--------------------------------------------------------------------------
        | APPLICATION MANAGEMENT
        |--------------------------------------------------------------------------
        */

        Route::get('company/applicants', [
            ApplicationController::class,
            'companyApplicants'
        ]);

        Route::get('company/applicants/{applicationId}', [
            ApplicationController::class,
            'companyApplicantDetails'
        ])->whereNumber('applicationId');

        Route::get('company/applicants/{applicationId}/photo', [
            ApplicationController::class,
            'companyApplicantPhoto'
        ])->whereNumber('applicationId');

        Route::get('company/applicants/{applicationId}/resume', [
            ApplicationController::class,
            'downloadApplicantResume'
        ])->whereNumber('applicationId');

        Route::get('company/applicants/{applicationId}/certifications/{certificationId}/download', [
            ApplicationController::class,
            'downloadApplicantCertification'
        ])->whereNumber('applicationId')->whereNumber('certificationId');

        Route::post('company/applicants/{applicationId}/shortlist', [
            ApplicationController::class,
            'shortlistApplicant'
        ])->whereNumber('applicationId');

        Route::post('company/applicants/{applicationId}/offer', [
            ApplicationController::class,
            'sendOffer'
        ])->whereNumber('applicationId');

        Route::post('company/applicants/{applicationId}/reject', [
            ApplicationController::class,
            'rejectApplicant'
        ])->whereNumber('applicationId');

        Route::patch('company/applicants/{applicationId}/status', [
            ApplicationController::class,
            'updateApplicantStatus'
        ])->whereNumber('applicationId');

        /*
        |--------------------------------------------------------------------------
        | COMPANY INTERVIEWS
        |--------------------------------------------------------------------------
        */

        Route::get('company/interview-types', [
            InterviewController::class,
            'types'
        ]);

        Route::get('company/interviews', [
            InterviewController::class,
            'companyInterviews'
        ]);

        Route::prefix('company/applicants/{applicationId}/interviews')
            ->whereNumber('applicationId')
            ->group(function () {

                Route::post('/', [
                    InterviewController::class,
                    'schedule'
                ]);

                Route::get('/', [
                    InterviewController::class,
                    'listInterviews'
                ]);

                Route::patch('/{interviewId}', [
                    InterviewController::class,
                    'reschedule'
                ])->whereNumber('interviewId');

                Route::patch('/{interviewId}/cancel', [
                    InterviewController::class,
                    'cancel'
                ])->whereNumber('interviewId');
            });

        /*
        |--------------------------------------------------------------------------
        | CANDIDATE DISCOVERY FOR COMPANIES
        |--------------------------------------------------------------------------
        */

        Route::get('company/candidates', [
            CandidateController::class,
            'index'
        ]);

        Route::get('company/candidates/{candidateId}', [
            CandidateController::class,
            'show'
        ])->whereNumber('candidateId');

        Route::get('company/candidates/{candidateId}/photo', [
            CandidateController::class,
            'photo'
        ])->whereNumber('candidateId');

        Route::get(
            'company/candidates/{candidateId}/resumes/{resumeId}/download',
            [CandidateController::class, 'downloadResume']
        )->whereNumber('candidateId')->whereNumber('resumeId');

        Route::get(
            'company/candidates/{candidateId}/certifications/{certificationId}/download',
            [CandidateController::class, 'downloadCertification']
        )->whereNumber('candidateId')->whereNumber('certificationId');

        Route::post('company/candidates/{candidateId}/contact', [
            CandidateController::class,
            'contact'
        ])->whereNumber('candidateId');
    });

    /*
    |--------------------------------------------------------------------------
    | JOB CATEGORIES AND OPTIONS
    |--------------------------------------------------------------------------
    | Shared form data.
    */

    Route::get('job-categories', [JobCategoryController::class, 'index']);
    Route::get('job-options', [JobOptionController::class, 'index']);

    Route::get('industries', [IndustryController::class, 'index']);
    Route::get('job-categories', [JobCategoryController::class, 'index']);

    /*
    |--------------------------------------------------------------------------
    | CANDIDATE INTERVIEWS
    |--------------------------------------------------------------------------
    */

    Route::get('candidate/interviews', [
        InterviewController::class,
        'myInterviews'
    ]);

    /*
    |--------------------------------------------------------------------------
    | SAVED JOBS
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
    | NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    Route::prefix('notifications')
        ->controller(NotificationController::class)
        ->group(function () {
            Route::get('/', 'getNotifications');
            Route::get('/unread-count', 'unreadCount');
            Route::get('/unread-applications-count', 'unreadApplicationCount');
            Route::patch('/{notificationId}/read', 'markAsRead')
                ->whereNumber('notificationId');
            Route::patch('/read-all', 'markAllAsRead');
        });

    /*
    |--------------------------------------------------------------------------
    | ADMIN MODULE
    |--------------------------------------------------------------------------
    */

    Route::middleware('permission:view admin dashboard')
        ->prefix('admin')
        ->group(function () {

            Route::get('/dashboard', [
                AdminDashboardController::class,
                'index'
            ]);

            Route::get('/companies', [
                AdminCompanyController::class,
                'index'
            ]);

            Route::patch('/companies/{companyId}/status', [
                AdminCompanyController::class,
                'updateStatus'
            ])->whereNumber('companyId')
                ->middleware('permission:manage companies');

            Route::get('/users', [
                AdminUserController::class,
                'index'
            ]);

            Route::get('/users/{userId}/photo', [
                AdminUserController::class,
                'photo'
            ])->whereNumber('userId');

            Route::patch('/users/{userId}/status', [
                AdminUserController::class,
                'updateStatus'
            ])->whereNumber('userId')
                ->middleware('permission:manage users');

            Route::get('/posts', [
                AdminPostController::class,
                'index'
            ]);

            Route::patch('/posts/{postId}/status', [
                AdminPostController::class,
                'updateStatus'
            ])->whereNumber('postId')
                ->middleware('permission:manage posts');
        });
});
