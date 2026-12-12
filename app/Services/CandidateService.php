<?php

namespace App\Services;

use App\Repositories\CandidateRepository;

class CandidateService
{
    protected CandidateRepository $candidateRepository;

    public function __construct(CandidateRepository $candidateRepository)
    {
        $this->candidateRepository = $candidateRepository;
    }

    public function getCandidates()
    {
        return $this->candidateRepository->getCandidates();
    }

    public function findContactableCandidate(int $candidateId)
    {
        return $this->candidateRepository->findContactableCandidate(
            $candidateId
        );
    }
}