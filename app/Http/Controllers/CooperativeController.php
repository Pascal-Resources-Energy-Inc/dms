<?php

namespace App\Http\Controllers;

use App\Cooperative;
use App\Services\OrganizationDirectory;
use App\Support\ModulePermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CooperativeController extends Controller
{
    public function index(Request $request, OrganizationDirectory $directory)
    {
        $this->authorizeAction($request, 'view');
        $centers = $directory->centers();
        $centerCounts = Schema::hasTable('centers') && Schema::hasColumn('centers', 'mfi')
            ? DB::table('centers')->selectRaw('UPPER(TRIM(mfi)) as organization_name, COUNT(*) as total')->groupBy('organization_name')->pluck('total', 'organization_name') : collect();
        $accountCounts = Schema::hasColumn('users', 'mfi_type')
            ? DB::table('users')->selectRaw('UPPER(TRIM(mfi_type)) as organization_name, COUNT(*) as total')->groupBy('organization_name')->pluck('total', 'organization_name') : collect();
        $cooperatives = Cooperative::orderBy('name')->get()->map(function ($cooperative) use ($centers, $centerCounts, $accountCounts, $directory) {
            $cooperative->center_ids = $centers->filter(function ($center) use ($cooperative, $directory) {
                return $directory->normalize($center->mfi) === $cooperative->name;
            })->pluck('id')->all();
            $cooperative->centers_count = (int) $centerCounts->get($cooperative->name, 0);
            $cooperative->users_count = (int) $accountCounts->get($cooperative->name, 0);
            return $cooperative;
        });
        return view('cooperatives.index', compact('cooperatives', 'centers'));
    }

    public function store(Request $request, OrganizationDirectory $directory)
    {
        $this->authorizeAction($request, 'add');
        DB::transaction(function () use ($request, $directory) {
            $data = $this->validatedData($request, $directory);
            $cooperative = Cooperative::create($data);
            $this->syncCenters($request, $directory, '', $cooperative->name);
        });
        return redirect()->route('cooperatives.index')->with('success', 'Cooperative successfully added.');
    }

    public function update(Request $request, Cooperative $cooperative, OrganizationDirectory $directory)
    {
        $this->authorizeAction($request, 'edit');
        DB::transaction(function () use ($request, $cooperative, $directory) {
            $cooperative = Cooperative::where('id', $cooperative->id)->lockForUpdate()->firstOrFail();
            $data = $this->validatedData($request, $directory, $cooperative);
            $oldName = $cooperative->name;
            $this->syncCenters($request, $directory, $oldName, $data['name']);
            if ($oldName !== $data['name'] && Schema::hasColumn('users', 'mfi_type')) {
                DB::table('users')->whereRaw('UPPER(TRIM(mfi_type)) = ?', [$oldName])->update(['mfi_type' => $data['name']]);
            }
            $cooperative->update($data);
        });
        return redirect()->route('cooperatives.index')->with('success', 'Cooperative successfully updated.');
    }

    public function destroy(Request $request, Cooperative $cooperative, OrganizationDirectory $directory)
    {
        $this->authorizeAction($request, 'delete');
        $assigned = (Schema::hasTable('centers') && Schema::hasColumn('centers', 'mfi')
            && DB::table('centers')->whereRaw('UPPER(TRIM(mfi)) = ?', [$cooperative->name])->exists())
            || (Schema::hasColumn('users', 'mfi_type') && DB::table('users')->whereRaw('UPPER(TRIM(mfi_type)) = ?', [$cooperative->name])->exists());
        if ($assigned) return redirect()->route('cooperatives.index')->with('error', 'This cooperative is assigned to centers or user accounts and cannot be deleted.');
        $cooperative->delete();
        return redirect()->route('cooperatives.index')->with('success', 'Cooperative successfully deleted.');
    }

    private function validatedData(Request $request, OrganizationDirectory $directory, Cooperative $cooperative = null)
    {
        if (is_string($request->input('name'))) $request->merge(['name' => $directory->normalize($request->name)]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('cooperatives', 'name')->ignore(optional($cooperative)->id)],
            'show_customer_full_name' => ['required', Rule::in(['0', '1', 0, 1])],
            'sync_centers' => 'nullable|boolean', 'center_ids' => 'nullable|array|max:1000', 'center_ids.*' => 'required|integer|distinct',
        ], ['show_customer_full_name.required' => 'Choose Yes or No for customer full-name visibility.']);
        $directory->assertUniqueName($data['name'], 'cooperatives', optional($cooperative)->id);
        return ['name' => $data['name'], 'show_customer_full_name' => (bool) (int) $data['show_customer_full_name']];
    }

    private function syncCenters(Request $request, OrganizationDirectory $directory, $oldName, $newName)
    {
        if (!Schema::hasTable('centers') || !Schema::hasColumn('centers', 'mfi')) return;
        $sync = $request->input('sync_centers') || $request->has('center_ids');
        $current = $directory->centers()->filter(function ($center) use ($oldName, $directory) {
            return $oldName !== '' && $directory->normalize($center->mfi) === $oldName;
        });
        if ($sync) {
            $ids = collect($request->input('center_ids', []))->map(function ($id) { return (int) $id; });
            $selected = DB::table('centers')->whereIn('id', $ids)->lockForUpdate()->get();
            if ($selected->count() !== $ids->count() || $selected->contains(function ($center) use ($oldName, $directory) {
                return !empty($center->deleted_at) || ($directory->normalize($center->mfi) !== '' && $directory->normalize($center->mfi) !== $oldName);
            })) throw ValidationException::withMessages(['center_ids' => 'Select active, unassigned centers or centers already assigned to this cooperative.']);
            $removed = $current->whereNotIn('id', $ids->all());
            if ($removed->isNotEmpty() && Schema::hasColumn('users', 'mfi_type') && Schema::hasColumn('users', 'territory')) {
                $removedNames = $removed->pluck('name')->map(function ($name) { return trim($name); });
                $used = DB::table('users')->whereRaw('UPPER(TRIM(mfi_type)) = ?', [$oldName])->pluck('territory')->contains(function ($territory) use ($removedNames) {
                    return $removedNames->intersect(array_map('trim', explode(',', (string) $territory)))->isNotEmpty();
                });
                if ($used) throw ValidationException::withMessages(['center_ids' => 'Reassign users of the removed centers before removing those centers from this cooperative.']);
            }
            if ($removed->isNotEmpty()) DB::table('centers')->whereIn('id', $removed->pluck('id'))->update(['mfi' => '']);
            if ($ids->isNotEmpty()) DB::table('centers')->whereIn('id', $ids)->update(['mfi' => $newName]);
        }
        if ($oldName !== '' && $oldName !== $newName) DB::table('centers')->whereRaw('UPPER(TRIM(mfi)) = ?', [$oldName])->update(['mfi' => $newName]);
    }

    private function authorizeAction(Request $request, $action)
    {
        abort_unless(optional($request->user())->role === 'Admin' && ModulePermissions::allows($request->user(), 'settings.cooperatives', $action), 403,
            'You do not have permission to manage cooperatives.');
    }
}
