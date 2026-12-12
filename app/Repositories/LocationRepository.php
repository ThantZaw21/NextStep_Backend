<?php

namespace App\Repositories;

use App\Models\Country;
use App\Models\State;
use App\Models\District;
use App\Models\Township;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Collection;

class LocationRepository extends BaseRepository
{
    public function __construct()
    {
        // Initialize BaseRepository with the Country model.
        parent::__construct('Country');
    }

    /**
     * Retrieve all countries.
     */
    public function getCountries(): Collection
    {
        return $this->model->newQuery()
            ->select('id', 'name')
            ->orderBy('name')
            ->get();
    }

    /**
     * Retrieve states belonging to a country.
     */
    public function getStates(int $countryId): Collection
    {
        return State::query()
            ->where('country_id', $countryId)
            ->select('id', 'name')
            ->orderBy('name')
            ->get();
    }

    /**
     * Retrieve districts belonging to a state.
     */
    public function getDistricts(int $stateId): Collection
    {
        return District::query()
            ->where('state_id', $stateId)
            ->select('id', 'name')
            ->orderBy('name')
            ->get();
    }

    /**
     * Retrieve townships belonging to a district.
     */
    public function getTownships(int $districtId): Collection
    {
        return Township::query()
            ->where('district_id', $districtId)
            ->select('id', 'name')
            ->orderBy('name')
            ->get();
    }

    /**
     * Retrieve wards belonging to a township.
     */
    public function getWards(int $townshipId): Collection
    {
        return Ward::query()
            ->where('township_id', $townshipId)
            ->select('id', 'name', 'postal_code')
            ->orderBy('name')
            ->get();
    }
}
