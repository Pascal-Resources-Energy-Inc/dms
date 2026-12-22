<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class OrganizationDirectory
{
    public function names($role = null)
    {
        // Keep existing MFI/cooperative assignments compatible; the distinct
        // Cooperative role can select records from the cooperative catalog only.
        $names = $role === \App\User::ROLE_COOPERATIVE ? collect()
            : (Schema::hasTable('mfis') ? DB::table('mfis')->pluck('name') : collect(['SEDP', 'ASHI']));
        if (Schema::hasTable('cooperatives')) $names = $names->merge(DB::table('cooperatives')->pluck('name'));
        return $names->map(function ($name) { return $this->normalize($name); })->filter()->unique()->sort()->values();
    }

    public function normalize($name)
    {
        return mb_strtoupper(trim((string) $name));
    }

    public function assertUniqueName($name, $table, $id = null)
    {
        foreach (['mfis', 'cooperatives'] as $source) {
            if (!Schema::hasTable($source)) continue;
            $query = DB::table($source)->whereRaw('UPPER(TRIM(name)) = ?', [$name]);
            if ($source === $table && $id !== null) $query->where('id', '<>', $id);
            if ($query->exists()) throw ValidationException::withMessages([
                'name' => 'This name is already used by an MFI or cooperative. Choose a different organization name.',
            ]);
        }
    }

    public function showsCustomerNames($name, $role = null)
    {
        $name = $this->normalize($name);
        if ($name === '') return false;
        foreach ($role === \App\User::ROLE_COOPERATIVE ? ['cooperatives'] : ['mfis', 'cooperatives'] as $table) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'show_customer_full_name')) continue;
            $record = DB::table($table)->whereRaw('UPPER(TRIM(name)) = ?', [$name])->first();
            if ($record) return (bool) $record->show_customer_full_name;
        }
        return false;
    }

    public function centers()
    {
        if (!Schema::hasTable('centers') || !Schema::hasColumn('centers', 'mfi')) return collect();
        return DB::table('centers')->when(Schema::hasColumn('centers', 'deleted_at'), function ($query) {
            $query->whereNull('deleted_at');
        })->orderBy('name')->get(['id', 'name', 'mfi']);
    }

    public function validateUserCenters($request, $role = null)
    {
        $request->merge(['mfi_type' => is_string($request->input('mfi_type')) ? $this->normalize($request->mfi_type) : $request->input('mfi_type')]);
        $request->validate([
            'mfi_type' => ['required', 'string', \Illuminate\Validation\Rule::in($this->names($role)->all())],
            'sedp_center' => 'required|array|min:1|max:1000', 'sedp_center.*' => 'required|string|max:255',
        ]);
        $requested = collect($request->sedp_center)->map(function ($name) { return trim($name); })->unique()->values();
        $available = $this->centers()->filter(function ($center) use ($request) {
            return $this->normalize($center->mfi) === $request->mfi_type;
        })->pluck('name')->map(function ($name) { return trim($name); });
        if ($requested->diff($available)->isNotEmpty()) throw ValidationException::withMessages([
            'sedp_center' => 'Select active centers assigned to the selected MFI or cooperative.',
        ]);
        return [$request->mfi_type, $requested->implode(', ')];
    }
}
