<?php

namespace App\Http\Controllers\Api;

use App\Area;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class AvailableTargetAreas extends Controller {
    public function areas() {
        $areas = Area::query()
            ->whereNotExists(function ($query) {
                $query->select(DB::raw('1'))
                    ->from('ad_areas')
                    ->whereNull('ad_areas.deleted_at')
                    ->whereRaw('LOWER(TRIM(ad_areas.area_name)) = LOWER(TRIM(areas.name))');
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json(['data' => $areas]);
    }
}
