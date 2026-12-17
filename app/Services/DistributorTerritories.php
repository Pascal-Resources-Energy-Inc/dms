<?php

namespace App\Services;

use App\ProvincialDistributor;
use App\ProvincialDistributorArea;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DistributorTerritories
{
    /** Expand province awards only for screens which match customers and partners by catalog area. */
    public function areaAwards($profile)
    {
        if (!$profile) return collect();
        $awards = $profile->areas->filter(function ($award) { return !$award->deleted_at && filled($award->area_name); });
        if (!($profile instanceof ProvincialDistributor) || !$awards->contains(function ($award) { return filled($award->province_code); })) return $awards->values();
        $coverage = $this->coverageRows();
        return $awards->flatMap(function ($award) use ($coverage) {
            if (blank($award->province_code)) return [$award];
            return $coverage->filter(function ($location) use ($award) {
                return $this->matches($award, $location);
            })->unique('area_name')->map(function ($location) use ($award) {
                $covered = clone $award;
                $covered->area_name = $location->area_name;
                return $covered;
            })->values()->all();
        })->values();
    }

    public function areaNames($profile)
    {
        return $this->areaAwards($profile)->pluck('area_name')->map(function ($name) {
            return trim($name);
        })->filter()->unique()->values();
    }

    public function orderAreaNames($supplier, $buyer)
    {
        $names = $this->areaNames($supplier);
        $location = $this->profileLocation($buyer);
        if ($supplier instanceof ProvincialDistributor && $location && $supplier->areas->contains(function ($award) use ($location) {
            return !$award->deleted_at && filled($award->province_code) && $this->matches($award, $location);
        })) {
            // An AD whose saved address is in this awarded province can order for their authorized areas.
            $names = $names->merge($buyer->areas->filter(function ($award) { return !$award->deleted_at; })->pluck('area_name'));
        }
        return $names->filter()->unique()->values();
    }

    public function matchingProvinceAwardIds(array $areaNames, $buyer = null)
    {
        $location = $this->profileLocation($buyer);
        if ((!$areaNames && !$location) || !Schema::hasColumn('provincial_distributor_areas', 'province_code')) return [];
        $coverage = $areaNames ? $this->coverageRows($areaNames) : collect();
        if ($location) $coverage->push($location);
        if ($coverage->isEmpty()) return [];
        return ProvincialDistributorArea::whereNotNull('province_code')->get(['id', 'region', 'province', 'region_code', 'province_code'])
            ->filter(function ($award) use ($coverage) {
                return $coverage->contains(function ($location) use ($award) { return $this->matches($award, $location); });
            })->pluck('id')->all();
    }

    private function matches($award, $location)
    {
        if (blank($award->region) || blank($award->province) || blank($location->region) || blank($location->province)) return false;
        $provinceMatches = $this->locationText($award->province) === $this->locationText($location->province)
            || (filled($award->province_code ?? null) && $this->locationText($award->province_code) === $this->locationText($location->province));
        $regionMatches = $this->regionKey($award->region) === $this->regionKey($location->region)
            || (filled($award->region_code ?? null) && trim($award->region_code) === trim($location->region));
        return $provinceMatches && $regionMatches;
    }

    private function profileLocation($profile)
    {
        if (!$profile || blank($profile->location_region) || blank($profile->location_province)) return null;
        return (object) ['region' => $profile->location_region, 'province' => $profile->location_province];
    }

    private function locationText($value)
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $value)), 'UTF-8');
    }

    private function regionKey($region)
    {
        $region = mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $region)));
        foreach (['mimaropa' => 'region 4b', 'calabarzon' => 'region 4a', 'negros island' => 'nir',
            'bangsamoro' => 'barmm', 'caraga' => 'region 13'] as $name => $key) {
            if (strpos($region, $name) !== false) return $key;
        }
        if (preg_match('/^region\s+([ivxlcdm]+|\d+)(?:\s*-?\s*([ab]))?\b/i', $region, $match)) {
            $numbers = ['i' => 1, 'ii' => 2, 'iii' => 3, 'iv' => 4, 'v' => 5, 'vi' => 6, 'vii' => 7,
                'viii' => 8, 'ix' => 9, 'x' => 10, 'xi' => 11, 'xii' => 12, 'xiii' => 13];
            return 'region '.($numbers[$match[1]] ?? $match[1]).($match[2] ?? '');
        }
        if (strpos($region, 'ncr') !== false || strpos($region, 'national capital') !== false) return 'ncr';
        if (strpos($region, 'cordillera') !== false || $region === 'car') return 'car';
        return $region;
    }

    private function coverageRows(array $areaNames = null)
    {
        if (!Schema::hasTable('areas')) return collect();
        $rows = collect();
        if (Schema::hasTable('area_geographic_coverages')) {
            $query = DB::table('area_geographic_coverages as territory_coverage')
                ->join('areas as territory_area', 'territory_area.id', '=', 'territory_coverage.area_id');
            if ($areaNames !== null) $query->whereIn('territory_area.name', $areaNames);
            if (Schema::hasColumn('areas', 'deleted_at')) $query->whereNull('territory_area.deleted_at');
            $rows = $query->distinct()->get(['territory_area.name as area_name', 'territory_coverage.region', 'territory_coverage.province']);
        }
        if (Schema::hasColumn('areas', 'region') && Schema::hasColumn('areas', 'province')) {
            $query = DB::table('areas')->whereNotNull('region')->whereNotNull('province');
            if ($areaNames !== null) $query->whereIn('name', $areaNames);
            if (Schema::hasColumn('areas', 'deleted_at')) $query->whereNull('deleted_at');
            // Prefer coverage rows over the legacy single location on an area.
            $rows = $rows->merge($query->get(['name as area_name', 'region', 'province'])->reject(function ($row) use ($rows) {
                return $rows->contains('area_name', $row->area_name);
            }));
        }
        return $rows;
    }
}
