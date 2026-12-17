@php
    $savedArea = $area->id ? $ad->areas->firstWhere('id', $area->id) : null;
    $mainBusinessName = $restoreProjectAreas ? old('business_name', $ad->business_name) : $ad->business_name;
    $areaBusinessName = $area->business_name ?? $mainBusinessName;
    $sameBusinessName = $restoreProjectAreas
        ? filter_var($area->same_business_name ?? false, FILTER_VALIDATE_BOOLEAN)
        : (!$area->business_name || $area->business_name === $mainBusinessName);
    $mainNatureOfBusiness = $restoreProjectAreas ? old('nature_of_business', $ad->nature_of_business) : $ad->nature_of_business;
    $sameNatureOfBusiness = $restoreProjectAreas
        ? filter_var($area->same_nature_of_business ?? false, FILTER_VALIDATE_BOOLEAN)
        : (!$area->id || blank($area->nature_of_business ?? null) || $area->nature_of_business === $mainNatureOfBusiness);
    $areaNatureOfBusiness = $sameNatureOfBusiness ? $mainNatureOfBusiness : ($area->nature_of_business ?? null);
    $offerSheetPath = optional($savedArea)->offer_sheet_path;
    $offerSheetName = optional($savedArea)->offer_sheet_name;
@endphp
<div class="ad-project-row" data-project-row>
    <input type="hidden" class="ad-row-id" name="rows[{{ $areaIndex }}][id]" value="{{ $area->id }}">
    <input type="hidden" class="ad-row-project-value" name="rows[{{ $areaIndex }}][project_type]" value="{{ $area->project_type }}">
    <div class="ad-area-heading">
        <div><strong class="ad-award-row-title">{{ $editProvinceAwards ? ($area->area_name ?: 'New province') : 'Awarded area' }}</strong><small>{{ $area->project_type ?: 'No project assigned' }}</small></div>
        <button type="button" class="btn btn-outline-danger ad-remove-project-row" aria-label="{{ $editProvinceAwards ? 'Remove awarded province' : 'Remove awarded area' }}"><i class="ti ti-trash" aria-hidden="true"></i> <span>Remove</span></button>
    </div>
    <div class="ad-area-fields {{ $editProvinceAwards ? 'ad-province-award-fields' : '' }}">
        @if($editProvinceAwards)
            <div class="ad-province-selection">
                <div><label class="form-label" for="ad_award_region_{{ $ad->id }}_{{ $areaIndex }}">Region <span class="text-danger">*</span></label>
                    <select id="ad_award_region_{{ $ad->id }}_{{ $areaIndex }}" class="form-select select2 ad-row-region" name="rows[{{ $areaIndex }}][region_code]" data-placeholder="Search regions..." required>
                        <option value="">Select region</option>
                        @if(!empty($area->region_code))<option selected value="{{ $area->region_code }}">{{ $area->region ?? (optional($savedArea)->region_code === $area->region_code ? $savedArea->region : 'Selected region') }}</option>@endif
                    </select>
                </div>
                <div><label class="form-label" for="ad_award_province_{{ $ad->id }}_{{ $areaIndex }}">Province <span class="text-danger">*</span></label>
                    <select id="ad_award_province_{{ $ad->id }}_{{ $areaIndex }}" class="form-select select2 ad-row-province" name="rows[{{ $areaIndex }}][province_code]" data-placeholder="Search provinces..." required {{ empty($area->region_code) ? 'disabled' : '' }}>
                        <option value="">Select province</option>
                        @if(!empty($area->province_code))<option selected value="{{ $area->province_code }}">{{ $area->province ?? (optional($savedArea)->province_code === $area->province_code ? $savedArea->province : 'Selected province') }}</option>@endif
                    </select>
                    <small class="ad-award-province-status" role="status" aria-live="polite">{{ empty($area->province_code) ? 'Choose a region to see its provinces.' : 'Entire province is covered.' }}</small>
                </div>
                @if($area->id && empty($area->province_code))<small class="ad-award-previous-area">Previous area: {{ $area->area_name }}. Saving will replace it with the province selected above.</small>@endif
            </div>
            <input type="hidden" class="ad-row-area-name" name="rows[{{ $areaIndex }}][area_name]" value="{{ $area->area_name }}">
        @else
        <div class="ad-area-selection">
            <label class="form-label" for="ad_area_name_{{ $ad->id }}_{{ $areaIndex }}">Awarded area <span class="text-danger">*</span></label>
            <select class="form-select ad-row-area-name select2" id="ad_area_name_{{ $ad->id }}_{{ $areaIndex }}" name="rows[{{ $areaIndex }}][area_name]" data-placeholder="Search awarded areas..." required>
                <option value="">Select area</option>
                @foreach($awardedAreaOptions as $areaOption)
                    <option value="{{ $areaOption }}" {{ trim((string) $area->area_name) === $areaOption ? 'selected' : '' }}>{{ $areaOption }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div>
            <label class="form-label" for="ad_area_date_{{ $ad->id }}_{{ $areaIndex }}">Joining date</label>
            <input type="date" class="form-control" id="ad_area_date_{{ $ad->id }}_{{ $areaIndex }}" name="rows[{{ $areaIndex }}][joining_date]" value="{{ $restoreProjectAreas ? $area->joining_date : ($area->joining_date ? \Carbon\Carbon::parse($area->joining_date)->format('Y-m-d') : '') }}">
        </div>
        <div>
            <label class="form-label" for="ad_area_amount_{{ $ad->id }}_{{ $areaIndex }}">Package amount</label>
            <div class="input-group">
                <span class="input-group-text">₱</span>
                <input type="number" class="form-control ad-row-package-amount" id="ad_area_amount_{{ $ad->id }}_{{ $areaIndex }}" name="rows[{{ $areaIndex }}][package_amount]" value="{{ $restoreProjectAreas ? $area->package_amount : ($area->package_amount !== null ? number_format((float) $area->package_amount, 2, '.', '') : '') }}" min="0" max="9999999999.99" step="0.01" inputmode="decimal" placeholder="Not set">
            </div>
        </div>
        <div class="ad-area-business">
            <label class="form-label" for="ad_area_business_{{ $ad->id }}_{{ $areaIndex }}">Business name <span class="text-danger">*</span></label>
            <input type="text" class="form-control ad-row-business-name" id="ad_area_business_{{ $ad->id }}_{{ $areaIndex }}" name="rows[{{ $areaIndex }}][business_name]" value="{{ $sameBusinessName ? $mainBusinessName : $areaBusinessName }}" maxlength="255" placeholder="Business name for this area" required @if($sameBusinessName) readonly @endif>
            <input type="hidden" name="rows[{{ $areaIndex }}][same_business_name]" value="0">
            <label class="ad-area-same-name" for="ad_area_same_name_{{ $ad->id }}_{{ $areaIndex }}">
                <input type="checkbox" class="ad-row-same-business" id="ad_area_same_name_{{ $ad->id }}_{{ $areaIndex }}" name="rows[{{ $areaIndex }}][same_business_name]" value="1" @if($sameBusinessName) checked @endif>
                <span>Same as main business name</span>
            </label>
        </div>
        <div class="ad-area-nature">
            <label class="form-label" for="ad_area_nature_{{ $ad->id }}_{{ $areaIndex }}">Nature of business</label>
            <select class="form-select ad-row-nature-of-business" id="ad_area_nature_{{ $ad->id }}_{{ $areaIndex }}" name="rows[{{ $areaIndex }}][nature_of_business]" @if($sameNatureOfBusiness) disabled @endif>
                <option value="">Select nature of business</option>
                @foreach(config('distributors.natures_of_business') as $nature)
                    <option value="{{ $nature }}" {{ $areaNatureOfBusiness === $nature ? 'selected' : '' }}>{{ $nature }}</option>
                @endforeach
            </select>
            <input type="hidden" name="rows[{{ $areaIndex }}][same_nature_of_business]" value="0">
            <label class="ad-area-same-name" for="ad_area_same_nature_{{ $ad->id }}_{{ $areaIndex }}">
                <input type="checkbox" class="ad-row-same-nature" id="ad_area_same_nature_{{ $ad->id }}_{{ $areaIndex }}" name="rows[{{ $areaIndex }}][same_nature_of_business]" value="1" @if($sameNatureOfBusiness) checked @endif>
                <span>Same as main nature of business</span>
            </label>
        </div>
        <div class="ad-area-offer">
            <label class="form-label" for="ad_area_offer_{{ $ad->id }}_{{ $areaIndex }}">Offer sheet <span class="text-muted fw-normal">(optional)</span></label>
            @if($offerSheetPath)
                <a class="ad-area-current-file" href="{{ route($ad instanceof \App\ProvincialDistributor ? 'pds.areas.offer-sheet' : 'ad.areas.offer-sheet', ['id' => $ad->id, 'area' => $savedArea->id]) }}">
                    <i class="ti ti-file-download" aria-hidden="true"></i><span>{{ $offerSheetName ?: 'Download current offer sheet' }}</span>
                </a>
            @endif
            <input type="file" class="form-control ad-row-offer-sheet" id="ad_area_offer_{{ $ad->id }}_{{ $areaIndex }}" name="rows[{{ $areaIndex }}][offer_sheet]" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
            <small>PDF, Word, JPG or PNG · Up to 10 MB. @if($offerSheetPath) Upload a new file to replace this offer sheet. @endif</small>
        </div>
    </div>
</div>
