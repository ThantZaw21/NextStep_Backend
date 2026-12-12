<?php

namespace App\Services;

use App\Repositories\LocationRepository;

class LocationService
{
    public function __construct(
        protected LocationRepository $locationRepository
    ) {}

    public function getCountries()
    {
        return $this->locationRepository->getCountries();
    }

    public function getStates(int $countryId)
    {
        return $this->locationRepository->getStates($countryId);
    }

    public function getDistricts(int $stateId)
    {
        return $this->locationRepository->getDistricts($stateId);
    }

    public function getTownships(int $districtId)
    {
        return $this->locationRepository->getTownships($districtId);
    }

    public function getWards(int $townshipId)
    {
        return $this->locationRepository->getWards($townshipId);
    }
}
