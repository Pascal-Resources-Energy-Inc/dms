<?php

namespace App\Services;

use App\Area;
use App\AreaAd;
use App\AreaDistributor;
use App\ProvincialDistributor;
use App\ProvincialDistributorArea;
use App\User;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class DistributorDirectory
{
    public function options($provincial)
    {
        return [
            'indexRoute' => $provincial ? 'pds' : 'ads',
            'dataRoute' => $provincial ? 'pds.data' : 'ads.data',
            'modalRoute' => $provincial ? 'pds.modal' : 'ads.modal',
            'viewRoute' => $provincial ? 'pd.view' : 'ad.view',
            'storeRoute' => $provincial ? 'pds.store' : 'new-ad',
            'updateRoute' => $provincial ? 'pds.update' : 'edit-ads',
            'destroyRoute' => $provincial ? 'pds.destroy' : null,
            'updateAreasRoute' => $provincial ? 'pds.areas.update' : 'update.areas',
            'distributorTitle' => $provincial ? 'Provincial Distributors' : 'Area Distributors',
            'distributorSingular' => $provincial ? 'Provincial Distributor' : 'Area Distributor',
            'distributorCopy' => 'Monitor distributor status, business information, and awarded territories.',
        ];
    }

    private function visibleAreaNames(Request $request, $provincial)
    {
        $user = $request->user();
        if ($provincial || !$user || $user->role !== User::ROLE_PROVINCIAL_DISTRIBUTOR) return null;
        if (!$request->attributes->has('directory_visible_areas')) {
            $profile = $user->provincialDistributor ?: $user->ad;
            $names = $profile ? $profile->areas()->whereNotNull('area_name')->where('area_name', '<>', '')
                ->pluck('area_name')->unique()->values()->all() : [];
            $request->attributes->set('directory_visible_areas', $names);
        }
        return $request->attributes->get('directory_visible_areas');
    }

    private function scopeAwards($query, Request $request, $provincial)
    {
        $names = $this->visibleAreaNames($request, $provincial);
        if ($names !== null) $query->whereIn('area_name', $names);
    }

    public function query(Request $request, $provincial)
    {
        $query = $provincial ? ProvincialDistributor::withoutPersonnel() : AreaDistributor::withoutPersonnel()
            ->whereHas('userAds', function ($users) { $users->where('role', User::ROLE_AREA_DISTRIBUTOR); });
        if ($this->visibleAreaNames($request, $provincial) !== null) {
            $query->whereHas('areas', function ($areas) use ($request, $provincial) { $this->scopeAwards($areas, $request, $provincial); });
        }
        return $query;
    }

    public function page(Request $request, $provincial)
    {
        $base = $this->query($request, $provincial);
        $stats = (clone $base)->selectRaw("COUNT(*) AS total_count, SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) AS active_count, SUM(CASE WHEN status = 'Inactive' THEN 1 ELSE 0 END) AS inactive_count")->first();
        $awards = $provincial ? ProvincialDistributorArea::query() : AreaAd::query();
        $foreignKey = $provincial ? 'provincial_distributor_id' : 'ad_id';
        $awards->whereIn($foreignKey, (clone $base)->select('id'));
        $this->scopeAwards($awards, $request, $provincial);
        return view('area_distributor.index', array_merge($this->options($provincial), [
            'totalAds' => (int) $stats->total_count, 'activeAds' => (int) $stats->active_count,
            'inactiveAds' => (int) $stats->inactive_count, 'totalAwardedAreas' => (clone $awards)->count(),
            'regions' => (clone $base)->whereNotNull('location_region')->where('location_region', '<>', '')
                ->distinct()->orderBy('location_region')->pluck('location_region'),
            'projectTypes' => (clone $awards)->whereNotNull('project_type')->where('project_type', '<>', '')
                ->distinct()->orderBy('project_type')->pluck('project_type'),
        ]));
    }

    private function filter($query, Request $request, $provincial)
    {
        $keyword = trim((string) $request->input('keyword', $request->input('search.value', '')));
        if ($keyword !== '') {
            $query->where(function ($match) use ($keyword, $request, $provincial) {
                foreach (['store_code', 'name', 'business_name', 'contact_number', 'location_region', 'address'] as $field) {
                    $match->orWhere($field, 'like', '%'.$keyword.'%');
                }
                $match->orWhereHas('areas', function ($areas) use ($keyword, $request, $provincial) {
                    $this->scopeAwards($areas, $request, $provincial);
                    $areas->where(function ($match) use ($keyword) {
                        $match->where('area_name', 'like', '%'.$keyword.'%')->orWhere('project_type', 'like', '%'.$keyword.'%');
                    });
                });
            });
        }
        foreach (['status' => 'status', 'region' => 'location_region'] as $input => $field) {
            if ($request->filled($input)) $query->where($field, $request->input($input));
        }
        foreach (['project_type', 'area'] as $input) {
            if (!$request->filled($input)) continue;
            $query->whereHas('areas', function ($areas) use ($input, $request, $provincial) {
                $this->scopeAwards($areas, $request, $provincial);
                $areas->where($input === 'area' ? 'area_name' : 'project_type', $input === 'area' ? 'like' : '=',
                    $input === 'area' ? '%'.trim($request->input($input)).'%' : $request->input($input));
            });
        }
    }

    public function table(Request $request, $provincial)
    {
        // Bound each request; the browser never downloads the complete directory.
        $request->merge(['length' => max(1, min(100, (int) $request->input('length', 10))), 'start' => max(0, (int) $request->input('start', 0))]);
        $model = $provincial ? new ProvincialDistributor : new AreaDistributor;
        $tableName = $model->getTable();
        $query = $this->query($request, $provincial)->select(array_map(function ($field) use ($tableName) { return $tableName.'.'.$field; },
            ['id', 'store_code', 'name', 'contact_number', 'business_name', 'business_type', 'address', 'location_region', 'status']))
            ->with(['areas' => function ($areas) use ($request, $provincial) {
                $this->scopeAwards($areas, $request, $provincial);
                $areas->select(['id', $provincial ? 'provincial_distributor_id' : 'ad_id', 'area_name', 'project_type'])->orderBy('project_type')->orderBy('area_name');
            }]);
        $options = $this->options($provincial);
        $options['canManageDistributor'] = $provincial || optional($request->user())->role !== User::ROLE_PROVINCIAL_DISTRIBUTOR;
        $columns = ['actions', 'code', 'distributor', 'contact', 'business', 'region', 'awards', 'status'];
        $data = DataTables::of($query)->filter(function ($query) use ($request, $provincial) { $this->filter($query, $request, $provincial); })
            ->order(function ($query) use ($request, $tableName) {
                $sorts = [1 => 'store_code', 2 => 'name', 3 => 'contact_number', 4 => 'business_name', 5 => 'location_region', 7 => 'status'];
                $field = $sorts[(int) $request->input('order.0.column', 2)] ?? 'name';
                $direction = $request->input('order.0.dir') === 'desc' ? 'desc' : 'asc';
                $query->orderBy($tableName.'.'.$field, $direction)->orderBy($tableName.'.id');
            });
        foreach ($columns as $column) {
            $data->addColumn($column, function ($ad) use ($column, $options) {
                return view('area_distributor.partials.directory-cell', array_merge($options, compact('ad', 'column')))->render();
            });
        }
        return $data->only($columns)->rawColumns($columns)->make(true);
    }

    public function modal(Request $request, $provincial, $id, $modal)
    {
        abort_unless(in_array($modal, ['edit', 'areas'], true), 404);
        abort_if(!$provincial && optional($request->user())->role === User::ROLE_PROVINCIAL_DISTRIBUTOR, 403,
            'Provincial Distributors have view-only access to Area Distributors.');
        $ad = $this->query($request, $provincial)->with(['areas' => function ($areas) { $areas->orderBy('project_type')->orderBy('area_name'); },
            'trashedAreas' => function ($areas) { $areas->orderByDesc('deleted_at'); }, 'userAds'])->findOrFail($id);
        return response()->view($modal === 'areas' ? 'area_distributor.manage_areas' : 'area_distributor.edit',
            array_merge($this->options($provincial), ['ad' => $ad, 'areas' => Area::orderBy('name')->get(['id', 'name']),
                'centers' => collect(), 'deferDistributorAssets' => true]));
    }
}
