<?php

namespace App\Services;

use App\Repositories\CandidateRepository;

class CandidateService extends Common
{
    protected CandidateRepository $candidateRepository;

    public function __construct(CandidateRepository $candidateRepository)
    {
        parent::__construct($candidateRepository);
        $this->candidateRepository = $candidateRepository;
    }

    public function findContactableCandidate(int $candidateId)
    {
        return $this->candidateRepository->findContactableCandidate(
            $candidateId
        );
    }
}
