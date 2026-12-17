<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class NewUserAwardedAreas
{
    public function validate(Request $request)
    {
        $provinceAwards = $request->role === \App\User::ROLE_PROVINCIAL_DISTRIBUTOR
            && (filter_var($request->input('province_awards'), FILTER_VALIDATE_BOOLEAN)
                || $request->has('area_region_code') || $request->has('area_province_code'));
        $locationField = $provinceAwards ? 'area_province_code' : 'area_name';
        $rules = [
            'business_name' => 'required|string|max:255',
            'business_type' => ['required', 'string', Rule::in(DistributorProjectAreas::BUSINESS_TYPES)],
            'nature_of_business' => ['required', 'string', Rule::in(config('distributors.natures_of_business'))],
            'province_awards' => 'nullable|boolean',
            'area_name' => $provinceAwards ? 'nullable|array|max:100' : 'required|array|min:1|max:100',
            'area_name.*' => $provinceAwards ? 'nullable|string|max:255' : 'required|string|max:255|exists:areas,name',
            'joining_date' => 'required|array',
            'package_amount' => 'nullable|array',
            'area_business_name' => 'nullable|array',
            'area_business_type' => 'nullable|array',
            'area_business_type.*' => ['nullable', 'string', Rule::in(DistributorProjectAreas::BUSINESS_TYPES)],
            'area_same_business_name' => 'nullable|array',
            'area_same_business_name.*' => 'boolean',
            'area_same_business_type' => 'nullable|array',
            'area_same_business_type.*' => 'boolean',
            'area_nature_of_business' => 'nullable|array',
            'area_nature_of_business.*' => ['nullable', 'string', Rule::in(config('distributors.natures_of_business'))],
            'area_same_nature_of_business' => 'nullable|array',
            'area_same_nature_of_business.*' => 'boolean',
            'area_offer_sheet' => 'nullable|array',
            'area_offer_sheet.*' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
        ];
        if ($provinceAwards) {
            foreach (['area_region_code', 'area_province_code'] as $field) {
                $rules[$field] = 'required|array|min:1|max:100';
                $rules[$field.'.*'] = 'required|string|max:20';
            }
        }
        $attributes = [];
        foreach ((array) $request->input($locationField, []) as $index => $name) {
            if (!ctype_digit((string) $index)) {
                throw ValidationException::withMessages([$locationField => 'Please remove and re-add the invalid award.']);
            }
            $same = filter_var($request->input("area_same_business_name.{$index}", false), FILTER_VALIDATE_BOOLEAN);
            $rules["joining_date.{$index}"] = 'required|date_format:Y-m-d';
            $rules["package_amount.{$index}"] = 'nullable|numeric|min:0|max:9999999999.99|regex:/^\d+(\.\d{1,2})?$/';
            $rules["area_business_name.{$index}"] = $same ? 'nullable|string|max:255' : 'required|string|max:255';
            foreach (['area_name' => 'area', 'joining_date' => 'joining date', 'package_amount' => 'package amount',
                'area_business_name' => 'business name', 'area_business_type' => 'business type',
                'area_nature_of_business' => 'nature of business', 'area_offer_sheet' => 'offer sheet'] as $field => $label) {
                $attributes["{$field}.{$index}"] = ($provinceAwards ? 'Awarded province' : (is_string($name) && $name !== '' ? $name : 'Awarded area')) . ' ' . $label;
            }
        }
        $request->validate($rules, [], $attributes);
        if ($provinceAwards && (array_diff_key($request->area_region_code, $request->area_province_code)
            || array_diff_key($request->area_province_code, $request->area_region_code))) {
            throw ValidationException::withMessages(['area_region_code' => 'Select a region and province for every award.']);
        }

        $rows = [];
        $seen = [];
        foreach ($request->input($locationField) as $index => $name) {
            $province = $provinceAwards ? app(ProvincialAwardLocations::class)->resolve(
                $request->input("area_region_code.{$index}"), $name, 'awarded_area.'.$index,
                ['region_code' => "area_region_code.{$index}", 'province_code' => "area_province_code.{$index}"]
            ) : [];
            $name = $provinceAwards ? $province['area_name'] : trim($name);
            $key = $provinceAwards ? $province['province_code'] : mb_strtolower($name);
            if (in_array($key, $seen, true)) {
                throw ValidationException::withMessages(["{$locationField}.{$index}" => $provinceAwards
                    ? 'Each province can be awarded only once.' : 'Each awarded area can only be selected once.']);
            }
            $seen[] = $key;
            $same = filter_var($request->input("area_same_business_name.{$index}", false), FILTER_VALIDATE_BOOLEAN);
            $sameType = filter_var($request->input("area_same_business_type.{$index}", false), FILTER_VALIDATE_BOOLEAN);
            $sameNature = filter_var($request->input("area_same_nature_of_business.{$index}", false), FILTER_VALIDATE_BOOLEAN);
            $amount = $request->input("package_amount.{$index}");
            $rows[$index] = array_merge($province, [
                'area_name' => $name,
                'joining_date' => $request->input("joining_date.{$index}"),
                'business_name' => trim($same ? $request->business_name : $request->input("area_business_name.{$index}")),
                'business_type' => $sameType ? $request->business_type : ($request->input("area_business_type.{$index}") ?: null),
                'nature_of_business' => $sameNature ? $request->nature_of_business : ($request->input("area_nature_of_business.{$index}") ?: null),
                'package_amount' => $amount !== null && $amount !== '' ? number_format((float) $amount, 2, '.', '') : null,
            ]);
        }
        return $rows;
    }
}
