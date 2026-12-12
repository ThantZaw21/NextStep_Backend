<?php

namespace App\Policies;

use App\Models\Candidate;
use App\Models\User;

class CandidatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->companies()->exists();
    }

    public function view(User $user, Candidate $candidate): bool
    {
        return $user->companies()->exists()
            && $candidate->hasRole('job_seeker')
            && $candidate->is_active
            && $candidate->email_verified_at !== null;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Candidate $candidate): bool
    {
        return false;
    }

    public function delete(User $user, Candidate $candidate): bool
    {
        return false;
    }
}
