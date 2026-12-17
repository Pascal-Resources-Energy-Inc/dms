@php $editProvinceAwards = $ad instanceof \App\ProvincialDistributor; @endphp
<div id="edit_area_distributor-{{ $ad->id }}" class="modal fade modal-select2 ad-edit-modal" tabindex="-1" aria-labelledby="editAreaDistributorTitle-{{ $ad->id }}" aria-hidden="true" style="display: none;" @if($editProvinceAwards) data-province-location-url="{{ route('pds.award-locations') }}" @endif>
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header d-flex align-items-center">
                <div class="ad-modal-heading">
                    <span class="ad-modal-icon"><i class="ti ti-building-store"></i></span>
                    <div>
                        <h4 class="modal-title" id="editAreaDistributorTitle-{{ $ad->id }}">Edit Partner Information</h4>
                        <small>{{ $ad->store_code }} - {{ $ad->business_name ?: 'Partner profile' }}</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route($updateRoute ?? 'edit-ads', $ad->id) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="latitude" id="hidden_latitude_{{ $ad->id }}" value="{{ $ad->latitude }}">
                <input type="hidden" name="longitude" id="hidden_longitude_{{ $ad->id }}" value="{{ $ad->longitude }}">
                <div class="modal-body">
                    <div class="row">
                        @php
                            $profileUser = $ad->userAds;
                            $distributorFormKey = get_class($ad) . ':' . $ad->id;
                            $restoreProjectAreas = old('distributor_form') === $distributorFormKey;
                            $selectedTypes = $restoreProjectAreas
                                ? (array) old('type', [])
                                : \App\Services\DistributorProjectAreas::projectTags($profileUser);
                            $projectAreaRows = $restoreProjectAreas
                                ? collect(old('rows', []))->filter(function ($row) { return is_array($row); })->map(function ($row) { return (object) array_merge(['id' => null, 'project_type' => null, 'area_name' => '', 'region_code' => null, 'region' => null, 'province_code' => null, 'province' => null, 'joining_date' => null, 'package_amount' => null, 'business_name' => null, 'business_type' => null, 'nature_of_business' => null], $row); })->values()
                                : $ad->areas->values();
                            $profileNameParts = preg_split('/\s+/', trim((string) $ad->name), 3);
                            $profileFirstName = optional($profileUser)->first_name ?: ($profileNameParts[0] ?? '');
                            $profileMiddleName = optional($profileUser)->middle_name ?: (count($profileNameParts) === 3 ? $profileNameParts[1] : '');
                            $profileLastName = optional($profileUser)->last_name ?: ($profileNameParts[count($profileNameParts) - 1] ?? '');
                            $contractAttachments = collect($ad->contract_attachments ?: [])->filter()->values();
                            $awardedAreaOptions = collect($areas ?? []);

                            if ($awardedAreaOptions->isEmpty()) {
                                $awardedAreaOptions = collect($centers ?? []);
                            }

                            $existingAwardedAreaNames = $ad->areas->pluck('area_name')->merge($projectAreaRows->pluck('area_name'));
                            $awardedAreaOptions = $awardedAreaOptions
                                ->pluck('name')
                                ->merge($existingAwardedAreaNames)
                                ->filter()
                                ->map(function ($name) {
                                    return trim((string) $name);
                                })
                                ->unique()
                                ->sort()
                                ->values();

                            $deletedAwardedAreas = $ad->relationLoaded('trashedAreas')
                                ? $ad->trashedAreas
                                : collect();
                        @endphp
                        <input type="hidden" name="distributor_form" value="{{ $distributorFormKey }}">
                        @if($restoreProjectAreas)
                            @foreach((array) old('removed_area_ids', []) as $removedAreaId)
                                <input type="hidden" name="removed_area_ids[]" value="{{ $removedAreaId }}">
                            @endforeach
                        @endif
                        <div class="col-12 ad-edit-errors" role="alert" tabindex="-1" @if(!$restoreProjectAreas || !$errors->any()) hidden @endif>
                            <div class="alert alert-danger"><strong>Please review the following:</strong><ul class="mb-0">@if($restoreProjectAreas) @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach @endif</ul></div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <div class="ad-section-card h-100">
                                <div class="ad-section-title"><i class="ti ti-id"></i><span>Partner Tags</span></div>
                                <label class="form-label" for="store_code_{{ $ad->id }}">Store Code</label>
                                <input type="text" class="form-control mb-3" id="store_code_{{ $ad->id }}" name="store_code" placeholder="Enter Store Code" value="{{ $ad->store_code }}" readonly>
                                <label class="form-label fw-semibold">Project Tag</label>
                                <div class="ad-project-list">
                                    <label class="project-card">
                                        <input type="checkbox"
                                            class="project-type"
                                            name="type[]"
                                            value="Project Rise"
                                            {{ in_array('Project Rise', $selectedTypes ?? []) ? 'checked' : '' }}>
                                        <span><i class="bi bi-graph-up text-success"></i> Project Rise</span>
                                    </label>
                                    <label class="project-card">
                                        <input type="checkbox"
                                            class="project-type"
                                            name="type[]"
                                            value="Project Genesis"
                                            {{ in_array('Project Genesis', $selectedTypes ?? []) ? 'checked' : '' }}>
                                        <span><i class="bi bi-lightning text-primary"></i> Project Genesis</span>
                                    </label>
                                    <label class="project-card">
                                        <input type="checkbox"
                                            class="project-type"
                                            name="type[]"
                                            value="Regular"
                                            {{ in_array('Regular', $selectedTypes ?? []) ? 'checked' : '' }}>
                                        <span><i class="bi bi-person-badge text-warning"></i> Regular</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 text-center">
                            <div class="ad-section-card ad-profile-card h-100">
                                <div class="avatar-wrapper mx-auto mb-2">
                                    <img id="avatar-{{ $ad->id }}" 
                                        src="{{ $ad->avatar ? asset($ad->avatar) : asset('design/assets/images/profile/user-1.png') }}"
                                        alt="Partner photo">
                                </div>
                                <label for="inputImage-{{ $ad->id }}" class="btn btn-outline-primary btn-sm">
                                    <i class="ti ti-upload"></i> Upload Image
                                </label>

                                <input type="file" 
                                    name="avatar"
                                    id="inputImage-{{ $ad->id }}"
                                    hidden
                                    accept="image/*"
                                    onchange="uploadAdImage(this, {{ $ad->id }})">

                                <small class="d-block text-muted mt-1">
                                    JPG, PNG (Max: 2MB)
                                </small>
                            </div>
                        </div>
                        {{-- <div class="col-md-12 mb-2">
                            <label class="form-label" for="name">Full Name&nbsp;<span class="text-danger">*</span></label>
                            <input type="text" class="form-control required" id="name" name="name" placeholder="Enter Full Name" value="{{ $ad->name }}" required/>
                        </div> --}}
                        <div class="col-md-4 mb-2">
                            <label class="form-label" for="first_name_{{ $ad->id }}">First Name&nbsp;<span class="text-danger">*</span></label>
                            <input type="text" class="form-control required" id="first_name_{{ $ad->id }}" name="first_name" placeholder="Enter First Name" data-uppercase value="{{ $profileFirstName }}" required/>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label" for="middle_name_{{ $ad->id }}">Middle Name</label>
                            <input type="text" class="form-control required" id="middle_name_{{ $ad->id }}" name="middle_name" placeholder="Enter Middle Name" data-uppercase value="{{ $profileMiddleName }}">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label" for="last_name_{{ $ad->id }}">Last Name&nbsp;<span class="text-danger">*</span></label>
                            <input type="text" class="form-control required" id="last_name_{{ $ad->id }}" name="last_name" placeholder="Enter Last Name" data-uppercase value="{{ $profileLastName }}" required/>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label" for="email_address_{{ $ad->id }}">Email Address&nbsp;<span class="text-danger">*</span></label>
                            <input type="email" class="form-control required" id="email_address_{{ $ad->id }}" name="email_address" placeholder="Enter Email Address" value="{{ $ad->email_address }}" required/>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label" for="contact_number_{{ $ad->id }}">Contact Number&nbsp;<span class="text-danger">*</span></label>
                            <input type="text" class="form-control required" id="contact_number_{{ $ad->id }}" name="contact_number" placeholder="Enter Contact Number" value="{{ $ad->contact_number }}" maxlength="11" pattern="09[0-9]{9}" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label" for="birthdate_{{ $ad->id }}">Birthdate&nbsp;<span class="text-danger">*</span></label>
                            <input type="date" class="form-control required" id="birthdate_{{ $ad->id }}" name='birthdate' placeholder="Enter Birthdate" value="{{ optional($profileUser)->birthdate }}">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label" for="facebook_{{ $ad->id }}">Facebook</label>
                            <input type="text" class="form-control required" id="facebook_{{ $ad->id }}" name='facebook' placeholder="Enter Facebook" data-uppercase value="{{ $ad->facebook }}"/>
                        </div>
                        <div class="col-md-12 mt-2">
                            <div class="ad-location-panel">
                                <div class="ad-location-title">
                                    <i class="bi bi-geo-alt"></i>
                                    <span>Location Details</span>
                                </div>
                                <div class="row">
                                    <div class="col-md-12 mb-2">
                                        <label class="form-label">Street Name, Building, House No.</label>
                                        <input type="text" class="form-control" name="street_address" id="street_address_{{ $ad->id }}" value="{{ old('street_address', $ad->street_address ?? '') }}" placeholder="e.g., 1868 Kapalaran St" data-uppercase>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label class="form-label">Region <span class="text-danger">*</span></label>
                                        <select class="form-select ad-location-select" id="location_region_{{ $ad->id }}" name="location_region" required onclick="event.stopPropagation();">
                                            <option value="">-- Select Region --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label class="form-label">Province <span class="text-danger">*</span></label>
                                        <select class="form-select ad-location-select" id="location_province_{{ $ad->id }}" name="location_province" required onclick="event.stopPropagation();" disabled>
                                            <option value="">-- Select Region First --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label class="form-label">City/Municipality <span class="text-danger">*</span></label>
                                        <select class="form-select ad-location-select" id="location_city_{{ $ad->id }}" name="location_city" required onclick="event.stopPropagation();" disabled>
                                            <option value="">-- Select Province First --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label class="form-label">Barangay <span class="text-danger">*</span></label>
                                        <select class="form-select ad-location-select"
                                                name="location_barangay"
                                                id="location_barangay_{{ $ad->id }}"
                                                required
                                                onclick="event.stopPropagation();"
                                                disabled>
                                            <option value="">-- Select City First --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label class="form-label">Zip Code&nbsp;<span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="location_zipcode_{{ $ad->id }}" name="zipcode" value="{{ old('zipcode', $ad->zipcode ?? '') }}" readonly required>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-12 mt-3">
                            @php
                                $savedDeliveryAddress = old('delivery_address', $ad->delivery_address ?? '');
                                $sameAsAddress = trim($savedDeliveryAddress) !== '' && trim($savedDeliveryAddress) === trim($ad->address ?? '');
                            @endphp
                            <div class="ad-delivery-panel">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                    <div class="ad-delivery-title">
                                        <i class="bi bi-truck"></i>
                                        <div>
                                            <span>Delivery Address</span>
                                            <small>Use a separate destination when delivery differs from the partner address.</small>
                                        </div>
                                    </div>
                                    <div class="form-check ad-same-address-check">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               name="same_as_delivery_address"
                                               id="same_as_delivery_address_{{ $ad->id }}"
                                               value="1"
                                               {{ $sameAsAddress ? 'checked' : '' }}>
                                        <label class="form-check-label" for="same_as_delivery_address_{{ $ad->id }}">
                                            Same as address
                                        </label>
                                    </div>
                                </div>
                                <textarea class="form-control ad-delivery-address-box"
                                          id="delivery_address_{{ $ad->id }}"
                                          name="delivery_address"
                                          rows="3"
                                          placeholder="Enter delivery address"
                                          data-uppercase>{{ $sameAsAddress ? ($ad->address ?? '') : $savedDeliveryAddress }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label" for="business_name_{{ $ad->id }}">Business Name&nbsp;<span class="text-danger">*</span></label>
                            <input type="text" class="form-control required" id="business_name_{{ $ad->id }}" name="business_name" placeholder="Enter Business Name" data-uppercase value="{{ $restoreProjectAreas ? old('business_name', $ad->business_name) : $ad->business_name }}" required/>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label" for="business_type_{{ $ad->id }}">Business Type&nbsp;<span class="text-danger">*</span></label>
                            {{-- <input type="text" class="form-control required" id="business_type" name="business_type" placeholder="Enter Business Type" value="{{ $ad->business_type }}" required/> --}}
                            <select id="business_type_{{ $ad->id }}" name="business_type" class="form-select" data-placeholder="Select Business Type" required>
                                <option value="">Select Business Type</option>
                                @foreach(array_merge(\App\Services\DistributorProjectAreas::BUSINESS_TYPES, ['Sari Sari Store', 'Mini Mart', 'Retail Shop', 'Wholesale', 'Grocery']) as $profileBusinessType)
                                    <option value="{{ $profileBusinessType }}" {{ ($restoreProjectAreas ? old('business_type', $ad->business_type) : $ad->business_type) === $profileBusinessType ? 'selected' : '' }}>{{ $profileBusinessType }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 mb-3 ad-nature-field">
                            <label class="form-label" for="nature_of_business_{{ $ad->id }}">Nature of Business <span class="text-danger">*</span></label>
                            <select id="nature_of_business_{{ $ad->id }}" name="nature_of_business" class="form-select select2" data-placeholder="Search or select nature of business" aria-describedby="natureOfBusinessHelp_{{ $ad->id }}" required>
                                <option value="">Search or select nature of business</option>
                                @foreach(config('distributors.natures_of_business', []) as $nature)
                                    <option value="{{ $nature }}" {{ ($restoreProjectAreas ? old('nature_of_business', $ad->nature_of_business) : $ad->nature_of_business) === $nature ? 'selected' : '' }}>{{ $nature }}</option>
                                @endforeach
                            </select>
                            <small id="natureOfBusinessHelp_{{ $ad->id }}" class="form-text text-muted">Select the main activity of this business.</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="tin_{{ $ad->id }}">TIN</label>
                            <input
                                type="text"
                                class="form-control"
                                id="tin_{{ $ad->id }}"
                                name="tin"
                                placeholder="Enter TIN (Optional)"
                                value="{{ old('tin', $ad->tin) }}"
                                maxlength="50"
                            >
                            <small class="text-muted">Optional. Tax identification number if applicable.</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label d-block">Service Vehicle <span class="text-danger">*</span></label>
                            <div class="d-flex gap-3 flex-wrap border rounded-3 px-3 py-2 bg-light">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="radio" name="has_service_vehicle" id="service_vehicle_yes_{{ $ad->id }}" value="1" {{ $ad->has_service_vehicle === true ? 'checked' : '' }} required>
                                    <label class="form-check-label" for="service_vehicle_yes_{{ $ad->id }}"><i class="bi bi-truck me-1"></i>Yes</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="radio" name="has_service_vehicle" id="service_vehicle_no_{{ $ad->id }}" value="0" {{ $ad->has_service_vehicle === false ? 'checked' : '' }} required>
                                    <label class="form-check-label" for="service_vehicle_no_{{ $ad->id }}">No</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="business_years_operation_{{ $ad->id }}">Years in Business Operation <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="business_years_operation_{{ $ad->id }}" name="business_years_operation" value="{{ old('business_years_operation', $ad->business_years_operation) }}" min="0" max="200" step="1" placeholder="e.g., 5" required>
                                <span class="input-group-text">year(s)</span>
                            </div>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label" for="contract_attachments_{{ $ad->id }}">Contract Attachments</label>
                            <input type="file" class="form-control" id="contract_attachments_{{ $ad->id }}" name="contract_attachments[]" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                            <small class="text-muted d-block mt-1">New files are added to the current contracts. Up to 10 files per upload, maximum 10MB each.</small>
                            @if($contractAttachments->isNotEmpty())
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    @foreach($contractAttachments as $contractIndex => $contractPath)
                                        <a href="{{ asset($contractPath) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-file-earmark-text"></i> Contract {{ $contractIndex + 1 }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="store_picture_{{ $ad->id }}">Store Picture</label>
                            <div class="ad-store-picture-editor">
                                <div class="ad-store-picture-preview" id="storePicturePreview-{{ $ad->id }}">
                                    @if($ad->store_picture)
                                        <img src="{{ asset($ad->store_picture) }}" alt="{{ $ad->business_name ?: 'Store' }} picture">
                                    @else
                                        <div class="ad-store-picture-empty">
                                            <i class="ti ti-building-store"></i>
                                            <span>No store picture</span>
                                        </div>
                                    @endif
                                </div>
                                <div class="ad-store-picture-actions">
                                    <input
                                        type="file"
                                        class="form-control"
                                        id="store_picture_{{ $ad->id }}"
                                        name="store_picture"
                                        accept="image/*"
                                        onchange="previewAdStorePicture(this, {{ $ad->id }})"
                                    >
                                    <small class="text-muted d-block mt-1">Optional. Upload JPG, PNG, or WEBP up to 5MB.</small>
                                    @if($ad->store_picture)
                                        <a href="{{ asset($ad->store_picture) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary mt-2">
                                            <i class="bi bi-image"></i> View current store picture
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="attachment-{{ $ad->id }}">Attachment</label>
                            <input type="file" class="form-control" id="attachment-{{ $ad->id }}" name="attachment">
                            @if($ad->attachment)
                                <a href="{{ asset($ad->attachment) }}" target="_blank" class="btn btn-sm btn-outline-primary mt-2">
                                    <i class="bi bi-paperclip"></i> View current attachment
                                </a>
                            @endif
                        </div>
                         <div class="col-md-6 mb-3">
                            <label class="form-label d-block">Withholding Tax</label>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="withholding_tax" value="1" {{ $ad->withholding_tax ? 'checked' : '' }}>
                                <label class="form-check-label">Enabled</label>
                            </div>
                        </div>
                        {{-- <div class="col-md-6 mb-2 business-fields">
                            <label class="form-label" for="joining_date">Joining Date<span class="text-danger">*</span></label>
                            <input type="date" class="form-control required" id="joining_date" name="joining_date" placeholder="Enter Joining Date" value="{{ $ad->joining_date }}">
                        </div> --}}
                        <div class="col-md-6">
                            <label for="status_{{ $ad->id }}" class="form-label">Status</label>
                            <select id="status_{{ $ad->id }}" name="status" class="form-select">
                                <option value="Active" @if($ad->status == 'Active') selected @endif>Active</option>
                                <option value="Inactive" @if($ad->status == 'Inactive') selected @endif>Inactive</option>
                            </select>
                        </div>
                        <input type="hidden" name="sync_project_areas" value="1">
                        @if($editProvinceAwards)<input type="hidden" name="province_awards" value="1">@endif
                        <div id="dynamic-area-wrapper-{{ $ad->id }}" class="col-md-12 business-fields ad-awarded-area-wrapper">
                            <div class="ad-awarded-area-card">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                    <div class="ad-awarded-area-title">
                                        <i class="ti ti-map-pin"></i>
                                        <div>
                                            <span>{{ $editProvinceAwards ? 'Awarded Provinces Per Project' : 'Awarded Areas Per Project' }}</span>
                                            <small>{{ $editProvinceAwards ? 'Choose the region and province for each award, then update its business details and offer sheet.' : 'Manage the business details, package amount, and offer sheet for each area.' }}</small>
                                        </div>
                                    </div>
                                    <button type="button"
                                            class="btn btn-sm btn-primary ad-add-project-row"
                                            data-ad-id="{{ $ad->id }}">
                                        <i class="ti ti-plus"></i> {{ $editProvinceAwards ? 'Add province' : 'Add area' }}
                                    </button>
                                </div>
                                @if($editProvinceAwards)
                                    <div class="ad-province-notice"><div><strong>Whole-province coverage</strong><p>Each award covers the entire selected province.</p><small class="ad-province-location-status" role="status" aria-live="polite"></small></div><button type="button" class="btn btn-outline-primary ad-province-retry" hidden>Retry locations</button></div>
                                @endif
                                <div id="projectRows-{{ $ad->id }}" class="ad-project-rows">
                                    @foreach($projectAreaRows as $areaIndex => $area)
                                        @include('area_distributor.partials.awarded-area-row')
                                    @endforeach
                                </div>
                                <template id="ad-area-row-template-{{ $ad->id }}">
                                    @include('area_distributor.partials.awarded-area-row', [
                                        'areaIndex' => '__INDEX__', 'restoreProjectAreas' => false,
                                        'area' => (object) ['id' => null, 'project_type' => null, 'area_name' => '', 'region_code' => null, 'region' => null, 'province_code' => null, 'province' => null, 'joining_date' => null, 'package_amount' => null, 'business_name' => null, 'business_type' => null, 'nature_of_business' => null],
                                    ])
                                </template>
                                <div id="projectRowsEmpty-{{ $ad->id }}" class="ad-project-empty">
                                    <i class="ti ti-map-pin-off"></i>
                                    <span>{{ $editProvinceAwards ? 'No awarded provinces yet.' : 'No awarded area rows yet.' }}</span>
                                </div>
                                @if($deletedAwardedAreas->isNotEmpty())
                                    <div class="ad-deleted-area-log">
                                        <div class="ad-deleted-area-title">
                                            <i class="ti ti-history"></i>
                                            <span>Deleted Awarded Areas</span>
                                        </div>
                                        @foreach($deletedAwardedAreas as $deletedArea)
                                            <div class="ad-deleted-area-item">
                                                <span>{{ $deletedArea->project_type ?: 'No project assigned' }} - {{ $deletedArea->area_name }}</span>
                                                <small>Deleted: {{ optional($deletedArea->deleted_at)->format('M d, Y h:i A') ?? 'No timestamp' }}</small>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- <template id="project-row-template">
                            <div class="row align-items-end project-row mb-3 border rounded-3 p-3 bg-white">
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold">Joining Date</label>
                                    <input type="date" name="joining_date[]" class="form-control" required>
                                </div>
                                <div class="col-md-4 project-rise-area" style="display:none;">
                                    <label class="form-label fw-semibold">Project Rise Area</label>
                                    <select class="form-control area_name select2" name="area_name_rise[]">
                                        @foreach($centers as $center)
                                            <option value="{{ $center->name }}">{{ $center->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 project-genesis-area" style="display:none;">
                                    <label class="form-label fw-semibold">Project Genesis Area</label>
                                    <select class="form-control area_name select2" name="area_name_genesis[]">
                                        @foreach($centers as $center)
                                            <option value="{{ $center->name }}">{{ $center->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-1 text-center">
                                    <button type="button" class="btn btn-danger remove-row mt-4">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </template> --}}
                        {{-- <template id="project-row-template">

                            <div class="row align-items-end project-row mb-3 border rounded-3 p-3 bg-white">

                                <div class="col-md-3">
                                    <label>Joining Date</label>

                                    <input
                                        type="date"
                                        class="form-control joining-date"
                                    >
                                </div>

                                <div class="col-md-4 project-rise-area d-none">

                                    <label>Project Rise Area</label>

                                    <select class="form-control select2 rise-select">
                                        <option value="">Select Area</option>

                                        @foreach($areas as $area)
                                            <option value="{{ $area->name }}">
                                                {{ $area->name }}
                                            </option>
                                        @endforeach
                                    </select>

                                </div>

                                <div class="col-md-4 project-genesis-area d-none">

                                    <label>Project Genesis Area</label>

                                    <select class="form-control select2 genesis-select">
                                        <option value="">Select Area</option>

                                        @foreach($centers as $center)
                                            <option value="{{ $center->name }}">
                                                {{ $center->name }}
                                            </option>
                                        @endforeach
                                    </select>

                                </div>

                                <div class="col-md-1 text-center">
                                    <button
                                        type="button"
                                        class="btn btn-danger remove-row"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>

                            </div>

                        </template> --}}

                        {{-- <div class="col-md-12 mb-2">
                            <label class="form-label">Awarded Area&nbsp;<span class="text-danger">*</span></label>
                            @php
                                $selectedAreas = $ad->areas->pluck('area_name')->toArray();
                            @endphp

                            <select class="form-control area_name" name="area_name[]" multiple required>
                                @foreach($centers as $center)
                                    <option value="{{ $center->name }}"
                                        {{ in_array($center->name, $selectedAreas) ? 'selected' : '' }}>
                                        {{ $center->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div> --}}
                        <div class="col-md-12">
                            <div class="form-group">
                            <label>Pin Exact Location</span></label>
                            <div class="alert alert-warning d-flex align-items-start" role="alert">
                                <svg width="24" height="24" fill="currentColor" viewBox="0 0 16 16" style="min-width: 24px; margin-right: 10px;">
                                    <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                                </svg>
                                <div>
                                    <strong>Place an accurate pin</strong><br>
                                    <small>We will deliver to your map location. Please check if it is correct, else click the map to adjust the pin location.</small>
                                </div>
                            </div>
                            <div id="location_map_{{ $ad->id }}" class="location-map" style="height: 400px; border-radius: 8px; border: 2px solid #dee2e6;"></div>
                                <div class="mt-2 p-2 bg-light rounded">
                                    <strong>Current Pin Location:</strong><br>
                                    Latitude: <span id="display_lat_{{ $ad->id }}">--</span>, Longitude: <span id="display_lng_{{ $ad->id }}">--</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <label>Complete Address Preview</label>
                            <textarea class="form-control bg-light" id="full_address_preview_{{ $ad->id }}" rows="2" readonly>{{ $ad->address }}</textarea>
                            <input type="hidden" name="address" id="location_hidden_{{ $ad->id }}" value="{{ $ad->address }}" data-uppercase>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light waves-effect" data-bs-dismiss="modal"><i class="ti ti-x me-1"></i> Close</button>
                    <button type="submit" class="btn btn-primary waves-effect"><i class="ti ti-device-floppy me-1"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .ad-edit-modal .ad-nature-field { min-width: 0; }
    .ad-edit-modal .ad-nature-field .select2-container { width: 100% !important; max-width: 100%; }
    .ad-edit-modal .ad-nature-field .select2-selection--single { position: relative; min-height: 44px; height: auto !important; border: 1px solid #cbd5e1; border-radius: 7px; }
    .ad-edit-modal .ad-nature-field .select2-selection__rendered { height: auto !important; white-space: normal; overflow-wrap: anywhere; line-height: 1.5 !important; padding: 10px 58px 10px 12px; }
    .ad-edit-modal .ad-nature-field .select2-selection__arrow { top: 50% !important; right: 8px !important; width: 20px !important; height: 26px !important; transform: translateY(-50%); }
    .ad-edit-modal .ad-nature-field .select2-selection__clear { position: absolute; top: 50%; right: 32px; transform: translateY(-50%); line-height: 1; }
    #edit_area_distributor-{{ $ad->id }} .modal-content { max-height: 100%; }
    #edit_area_distributor-{{ $ad->id }} form { display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
    #edit_area_distributor-{{ $ad->id }} .modal-body { overflow-y: auto; overscroll-behavior: contain; }
    #edit_area_distributor-{{ $ad->id }} .modal-header, #edit_area_distributor-{{ $ad->id }} .modal-footer { flex-shrink: 0; }
    #edit_area_distributor-{{ $ad->id }} .modal-header { display: flex; align-items: center; justify-content: space-between; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-heading { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-heading small { display: block; font-size: 12px; color: #607389; margin-top: 4px; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-heading .ad-remove-project-row { width: auto; padding: 7px 10px; gap: 6px; font-size: 12px; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-fields { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) minmax(0, 1fr); gap: 18px 16px; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-fields > div { min-width: 0; }
    #edit_area_distributor-{{ $ad->id }} .ad-province-award-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    #edit_area_distributor-{{ $ad->id }} .ad-province-selection { grid-column: 1 / -1; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; padding: 16px; background: #f5f9fd; border: 1px solid #dce7f1; border-radius: 8px; }
    #edit_area_distributor-{{ $ad->id }} .ad-province-selection > div { min-width: 0; }
    #edit_area_distributor-{{ $ad->id }} .ad-province-selection .select2-container { width: 100% !important; max-width: 100%; }
    #edit_area_distributor-{{ $ad->id }} .ad-province-selection .select2-selection--single { min-height: 42px; height: auto !important; position: relative; border: 1px solid #bdcddd; border-radius: 6px; }
    #edit_area_distributor-{{ $ad->id }} .ad-province-selection .select2-selection__rendered { height: auto !important; min-height: 40px; white-space: normal; overflow-wrap: anywhere; line-height: 1.5 !important; padding: 10px 54px 10px 12px; }
    #edit_area_distributor-{{ $ad->id }} .ad-province-selection .select2-selection__arrow { top: 50% !important; right: 6px !important; transform: translateY(-50%); }
    #edit_area_distributor-{{ $ad->id }} .ad-province-selection .select2-selection__clear { position: absolute; top: 50%; right: 30px; transform: translateY(-50%); line-height: 1; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-heading > div { min-width: 0; overflow-wrap: anywhere; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-heading .ad-remove-project-row { flex-shrink: 0; }
    #edit_area_distributor-{{ $ad->id }} .ad-province-notice { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 16px; margin-bottom: 16px; background: #edf6fd; border: 1px solid #d8e8f5; border-radius: 8px; color: #30475e; font-size: 13px; }
    #edit_area_distributor-{{ $ad->id }} .ad-province-notice p { margin: 4px 0 0; color: #607389; }
    #edit_area_distributor-{{ $ad->id }} .ad-province-notice [hidden] { display: none !important; }
    #edit_area_distributor-{{ $ad->id }} .ad-province-location-status { display: block; color: #9c2838; margin-top: 4px; }
    #edit_area_distributor-{{ $ad->id }} .ad-award-previous-area { grid-column: 1 / -1; padding: 10px 12px; margin: 0; background: #fff8e9; border-radius: 6px; color: #785822; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-nature { grid-column: 2 / -1; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-offer { grid-column: 1 / -1; padding-top: 16px; border-top: 1px solid #e1e8f0; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-fields .form-control, #edit_area_distributor-{{ $ad->id }} .ad-area-fields .form-select { min-height: 42px; max-width: 100%; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-fields input[readonly], #edit_area_distributor-{{ $ad->id }} .ad-area-fields select:disabled { background-color: #f3f7fb; color: #566b80; opacity: 1; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-fields small { display: block; font-size: 12px; color: #607389; margin-top: 8px; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-same-name { display: flex; align-items: center; gap: 8px; font-size: 12px; color: #42607c; margin-top: 9px; cursor: pointer; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-same-name input { width: 17px; height: 17px; accent-color: #1263ad; flex-shrink: 0; }
    #edit_area_distributor-{{ $ad->id }} .ad-area-current-file { display: flex; gap: 8px; align-items: center; margin-bottom: 10px; overflow-wrap: anywhere; font-size: 13px; }
    @media (max-width: 767.98px) {
        #edit_area_distributor-{{ $ad->id }} .ad-area-fields { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
        #edit_area_distributor-{{ $ad->id }} .ad-area-selection, #edit_area_distributor-{{ $ad->id }} .ad-area-business, #edit_area_distributor-{{ $ad->id }} .ad-area-nature { grid-column: 1 / -1; }
    }
    @media (max-width: 399.98px) {
        #edit_area_distributor-{{ $ad->id }} .ad-area-fields { grid-template-columns: minmax(0, 1fr); }
        #edit_area_distributor-{{ $ad->id }} .ad-area-fields > div { grid-column: 1; }
    }
    @media (max-width: 575.98px) {
        #edit_area_distributor-{{ $ad->id }} .ad-province-selection { grid-template-columns: minmax(0, 1fr); padding: 12px; }
        #edit_area_distributor-{{ $ad->id }} .ad-province-notice { flex-direction: column; align-items: flex-start; }
    }
    .location-map {
        height: 400px;
        width: 100%;
    }
    #edit_area_distributor-{{ $ad->id }} .modal-content {
        border: 0;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 24px 70px rgba(15, 23, 42, 0.24);
    }
    #edit_area_distributor-{{ $ad->id }} .modal-header {
        background: #ffffff;
        border-bottom: 1px solid #e5e7eb;
        padding: 18px 22px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-modal-heading {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-modal-heading h4 {
        color: #111827;
        font-size: 18px;
        font-weight: 700;
        line-height: 1.2;
        margin: 0;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-modal-heading small {
        color: #6b7280;
        display: block;
        margin-top: 3px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-modal-icon {
        align-items: center;
        background: #eaf4ff;
        border-radius: 10px;
        color: #0d6efd;
        display: inline-flex;
        flex: 0 0 42px;
        font-size: 22px;
        height: 42px;
        justify-content: center;
        width: 42px;
    }
    #edit_area_distributor-{{ $ad->id }} .modal-body {
        background: #f6f8fb;
        max-height: calc(100vh - 180px);
        overflow-y: auto;
        padding: 20px 22px;
    }
    #edit_area_distributor-{{ $ad->id }} .modal-body > .row {
        row-gap: 10px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-section-card,
    #edit_area_distributor-{{ $ad->id }} .ad-location-panel {
        border: 1px solid #d9e2ec;
        border-radius: 8px;
        background: #ffffff;
        padding: 16px;
        margin-bottom: 14px;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
    }
    #edit_area_distributor-{{ $ad->id }} .ad-section-title {
        align-items: center;
        color: #1f2937;
        display: flex;
        font-weight: 700;
        gap: 8px;
        margin-bottom: 12px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-location-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 12px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-store-picture-editor {
        display: grid;
        grid-template-columns: 150px minmax(0, 1fr);
        gap: 12px;
        align-items: stretch;
        border: 1px solid #d9e2ec;
        border-radius: 8px;
        background: #fff;
        padding: 10px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-store-picture-preview {
        min-height: 112px;
        overflow: hidden;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background: #f8fafc;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-store-picture-preview img {
        display: block;
        width: 100%;
        height: 100%;
        min-height: 112px;
        object-fit: cover;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-store-picture-empty {
        display: grid;
        min-height: 112px;
        place-items: center;
        gap: 4px;
        color: #94a3b8;
        text-align: center;
        font-size: 12px;
        font-weight: 700;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-store-picture-empty i {
        font-size: 28px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-store-picture-actions {
        min-width: 0;
        align-self: center;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-project-list {
        display: grid;
        gap: 8px;
    }
    #edit_area_distributor-{{ $ad->id }} .project-card {
        align-items: center;
        background: #f8fafc;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        cursor: pointer;
        display: flex;
        gap: 9px;
        margin: 0;
        padding: 10px 12px;
        transition: border-color 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
    }
    #edit_area_distributor-{{ $ad->id }} .project-card:hover {
        background: #ffffff;
        border-color: #b6d4fe;
        box-shadow: 0 6px 16px rgba(13, 110, 253, 0.08);
    }
    #edit_area_distributor-{{ $ad->id }} .project-card input {
        flex: 0 0 auto;
    }
    #edit_area_distributor-{{ $ad->id }} .project-card span {
        align-items: center;
        display: flex;
        font-weight: 600;
        gap: 8px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-awarded-area-wrapper {
        display: block;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-awarded-area-card {
        background: #ffffff;
        border: 1px solid #d9e2ec;
        border-radius: 8px;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
        padding: 16px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-awarded-area-title {
        align-items: flex-start;
        display: flex;
        gap: 10px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-awarded-area-title > i {
        align-items: center;
        background: #eaf4ff;
        border-radius: 8px;
        color: #0d6efd;
        display: inline-flex;
        flex: 0 0 36px;
        height: 36px;
        justify-content: center;
        width: 36px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-awarded-area-title span {
        color: #1f2937;
        display: block;
        font-weight: 700;
        line-height: 1.2;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-awarded-area-title small {
        color: #6b7280;
        display: block;
        line-height: 1.35;
        margin-top: 2px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-project-row {
        background: #f8fafc;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        margin-bottom: 10px;
        padding: 12px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-remove-project-row {
        align-items: center;
        display: inline-flex;
        height: 38px;
        justify-content: center;
        width: 38px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-project-empty {
        align-items: center;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        color: #6b7280;
        display: none;
        gap: 8px;
        justify-content: center;
        min-height: 64px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-deleted-area-log {
        background: #fff7ed;
        border: 1px solid #fed7aa;
        border-radius: 8px;
        margin-top: 14px;
        padding: 12px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-deleted-area-title {
        align-items: center;
        color: #9a3412;
        display: flex;
        font-weight: 700;
        gap: 8px;
        margin-bottom: 8px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-deleted-area-item {
        align-items: center;
        border-top: 1px solid #fed7aa;
        display: flex;
        gap: 8px;
        justify-content: space-between;
        padding: 8px 0;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-deleted-area-item:first-of-type {
        border-top: 0;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-deleted-area-item span {
        color: #7c2d12;
        font-weight: 600;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-deleted-area-item small {
        color: #9a3412;
        white-space: nowrap;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-location-select:disabled {
        background-color: #eef2f6;
        color: #6b7280;
        cursor: not-allowed;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-delivery-panel {
        border: 1px solid #d7e3f1;
        border-radius: 8px;
        background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
        padding: 16px;
        box-shadow: 0 8px 20px rgba(33, 37, 41, 0.04);
    }
    #edit_area_distributor-{{ $ad->id }} .ad-delivery-title {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-weight: 700;
        color: #1f2937;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-delivery-title i {
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        background: #e7f1ff;
        color: #0d6efd;
        flex: 0 0 auto;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-delivery-title span,
    #edit_area_distributor-{{ $ad->id }} .ad-delivery-title small {
        display: block;
        line-height: 1.25;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-delivery-title small {
        color: #6b7280;
        font-weight: 400;
        margin-top: 2px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-same-address-check {
        min-height: 34px;
        display: flex;
        align-items: center;
        gap: 6px;
        border-radius: 8px;
        background: #fff;
        padding: 6px 10px;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-delivery-address-box {
        min-height: 92px;
        resize: vertical;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-delivery-address-box[readonly] {
        background: #eef2f6;
        cursor: not-allowed;
    }
    #edit_area_distributor-{{ $ad->id }} .form-label {
        font-weight: 600;
        color: #374151;
    }
    #edit_area_distributor-{{ $ad->id }} .ad-profile-card {
        align-items: center;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    #edit_area_distributor-{{ $ad->id }} .avatar-wrapper {
        width: 116px;
        height: 116px;
        border-radius: 50%;
        overflow: hidden;
        border: 4px solid #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f8f9fa;
        box-shadow: 0 10px 26px rgba(15, 23, 42, 0.16);
    }

    #edit_area_distributor-{{ $ad->id }} .avatar-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* Project Box */
    .project-box {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    #edit_area_distributor-{{ $ad->id }} .location-map {
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.55);
    }
    #edit_area_distributor-{{ $ad->id }} .modal-footer {
        background: #ffffff;
        border-top: 1px solid #e5e7eb;
        padding: 14px 22px;
    }
    @media (max-width: 767.98px) {
        #edit_area_distributor-{{ $ad->id }} .ad-store-picture-editor {
            grid-template-columns: 1fr;
        }
        #edit_area_distributor-{{ $ad->id }} .modal-header,
        #edit_area_distributor-{{ $ad->id }} .modal-body,
        #edit_area_distributor-{{ $ad->id }} .modal-footer {
            padding-left: 14px;
            padding-right: 14px;
        }
        #edit_area_distributor-{{ $ad->id }} .ad-modal-heading h4 {
            font-size: 16px;
        }
    }
    @media (max-width: 575.98px) {
        #edit_area_distributor-{{ $ad->id }} .ad-area-heading .ad-remove-project-row { width: 36px; min-width: 36px; height: 36px; padding: 0; justify-content: center; }
        #edit_area_distributor-{{ $ad->id }} .ad-area-heading .ad-remove-project-row span { display: none; }
        #edit_area_distributor-{{ $ad->id }} .modal-footer { display: flex; flex-wrap: nowrap; gap: 8px; padding: 12px; }
        #edit_area_distributor-{{ $ad->id }} .modal-footer button.btn { flex: 1; min-width: 0; margin: 0; padding: 10px 8px; font-size: 13px; justify-content: center; }
    }
</style>
@php
    static $adEditAssetsLoaded = false;
@endphp
@if(!$adEditAssetsLoaded)
@php
    $adEditAssetsLoaded = true;
@endphp
@if(empty($deferDistributorAssets))
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endif

<script>
    function uploadAdImage(input, id) {
        const file = input.files[0];

        if (!file) return;

        if (!file.type.startsWith('image/')) {
            Swal.fire('Error', 'Please upload a valid image file.', 'error');
            input.value = '';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            Swal.fire('Error', 'Image must be less than 2MB.', 'error');
            input.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('avatar-' + id).src = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    function previewAdStorePicture(input, id) {
        const file = input.files[0];
        const preview = document.getElementById('storePicturePreview-' + id);

        if (!file || !preview) return;

        if (!file.type.startsWith('image/')) {
            Swal.fire('Error', 'Please upload a valid store image.', 'error');
            input.value = '';
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            Swal.fire('Error', 'Store picture must be less than 5MB.', 'error');
            input.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = e => {
            preview.innerHTML = `<img src="${e.target.result}" alt="Selected store picture">`;
        };
        reader.readAsDataURL(file);
    }
</script>
@endif

<script>
    (function () {
        const adId = @json($ad->id);
        const modal = document.getElementById(`edit_area_distributor-${adId}`);

        if (!modal) return;

        const BASE_URL = 'https://psgc.cloud/api';
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
        const saved = {
            region: @json($ad->location_region ?? ''),
            province: @json($ad->location_province ?? ''),
            city: @json($ad->location_city ?? ''),
            barangay: @json($ad->location_barangay ?? ''),
            zipcode: @json($ad->zipcode ?? ''),
            address: @json($ad->address ?? ''),
            deliveryAddress: @json($ad->delivery_address ?? ''),
            lat: Number(@json($ad->latitude ?? null)) || 14.6507,
            lng: Number(@json($ad->longitude ?? null)) || 121.0494,
        };

        const fields = {
            street: document.getElementById(`street_address_${adId}`),
            region: document.getElementById(`location_region_${adId}`),
            province: document.getElementById(`location_province_${adId}`),
            city: document.getElementById(`location_city_${adId}`),
            barangay: document.getElementById(`location_barangay_${adId}`),
            zipcode: document.getElementById(`location_zipcode_${adId}`),
            map: document.getElementById(`location_map_${adId}`),
            latText: document.getElementById(`display_lat_${adId}`),
            lngText: document.getElementById(`display_lng_${adId}`),
            latInput: document.getElementById(`hidden_latitude_${adId}`),
            lngInput: document.getElementById(`hidden_longitude_${adId}`),
            addressPreview: document.getElementById(`full_address_preview_${adId}`),
            addressInput: document.getElementById(`location_hidden_${adId}`),
            deliveryAddress: document.getElementById(`delivery_address_${adId}`),
            sameAsDeliveryAddress: document.getElementById(`same_as_delivery_address_${adId}`),
        };

        if (!fields.street || !fields.region || !fields.province || !fields.city || !fields.barangay || !fields.zipcode || !fields.addressPreview || !fields.addressInput) {
            return;
        }

        let initialized = false;
        let map = null;
        let marker = null;
        let currentLat = saved.lat;
        let currentLng = saved.lng;
        let geocodeTimeout = null;
        let zipTimeout = null;
        let areaRowIndex = Date.now();

        function normalize(value) {
            return String(value || '').trim().toLowerCase();
        }

        function selectedOption(select) {
            return select && select.options ? select.options[select.selectedIndex] : null;
        }

        function selectedText(select) {
            const option = selectedOption(select);
            const text = option && option.text ? option.text.trim() : '';

            if (!text || text.includes('Select') || text.includes('Loading') || text.includes('Error')) {
                return '';
            }

            return text;
        }

        function selectedCode(select) {
            const option = selectedOption(select);
            return (option && option.dataset && option.dataset.code) || (option && option.value) || '';
        }

        function setOptions(select, placeholder, items, selectedValue = '') {
            const selected = normalize(selectedValue);
            let matchedValue = '';

            select.innerHTML = `<option value="">${placeholder}</option>`;

            items.forEach(item => {
                const option = document.createElement('option');
                option.value = item.name;
                option.textContent = item.name;

                if (item.code) {
                    option.dataset.code = item.code;
                }

                if (selected && (normalize(item.name) === selected || normalize(item.code) === selected)) {
                    matchedValue = item.name;
                }

                select.appendChild(option);
            });

            select.value = matchedValue;
            select.disabled = false;
        }

        function resetSelect(select, placeholder, disabled = true) {
            select.innerHTML = `<option value="">${placeholder}</option>`;
            select.value = '';
            select.disabled = disabled;
        }

        function syncProjectAreaVisibility() {
            const wrapper = document.getElementById(`dynamic-area-wrapper-${adId}`);
            const empty = document.getElementById(`projectRowsEmpty-${adId}`);
            const rows = Array.from(modal.querySelectorAll('[data-project-row]'));

            if (!wrapper) return;

            wrapper.style.display = 'block';

            rows.forEach(row => {
                row.style.display = 'block';
            });

            if (empty) {
                empty.style.display = rows.length === 0 ? 'flex' : 'none';
            }

            initializeDynamicSelects(wrapper);
        }

        const mainBusinessName = modal.querySelector('[name="business_name"]');
        const mainNatureOfBusiness = modal.querySelector('[name="nature_of_business"]');
        const areaNaturesOfBusiness = @json(config('distributors.natures_of_business'));
        function syncAreaNatureOfBusiness(row) {
            const checkbox = row.querySelector('.ad-row-same-nature');
            const select = row.querySelector('.ad-row-nature-of-business');
            if (!checkbox || !select || !mainNatureOfBusiness) return;
            const validNature = areaNaturesOfBusiness.includes(mainNatureOfBusiness.value);
            select.disabled = checkbox.checked;
            if (checkbox.checked) select.value = validNature ? mainNatureOfBusiness.value : '';
            checkbox.setCustomValidity(checkbox.checked && !validNature
                ? 'Select the main nature of business above, or uncheck this box to choose a nature of business for this area.' : '');
        }
        if (mainNatureOfBusiness) {
            const syncAreaNatures = () => modal.querySelectorAll('[data-project-row]').forEach(syncAreaNatureOfBusiness);
            if (window.jQuery) {
                window.jQuery(mainNatureOfBusiness).on('change.distributorAreaNature', syncAreaNatures);
            } else {
                mainNatureOfBusiness.addEventListener('change', syncAreaNatures);
            }
        }
        function syncAreaBusinessName(row) {
            const checkbox = row.querySelector('.ad-row-same-business');
            const input = row.querySelector('.ad-row-business-name');
            if (!checkbox || !input) return;
            input.readOnly = checkbox.checked;
            if (checkbox.checked) input.value = mainBusinessName.value;
        }
        if (mainBusinessName) {
            mainBusinessName.addEventListener('input', () => {
                modal.querySelectorAll('[data-project-row]').forEach(syncAreaBusinessName);
            });
        }
        modal.addEventListener('change', event => {
            if (event.target.matches('.ad-row-same-nature')) {
                const row = event.target.closest('[data-project-row]');
                const select = row.querySelector('.ad-row-nature-of-business');
                if (event.target.checked) select.dataset.customNatureOfBusiness = select.value;
                else select.value = select.dataset.customNatureOfBusiness || '';
                syncAreaNatureOfBusiness(row);
                if (!event.target.checked) select.focus();
                else event.target.reportValidity();
            }
            if (event.target.matches('.ad-row-same-business')) {
                const row = event.target.closest('[data-project-row]');
                const input = row.querySelector('.ad-row-business-name');
                if (event.target.checked) input.dataset.customBusinessName = input.value;
                else input.value = input.dataset.customBusinessName || '';
                syncAreaBusinessName(row);
                if (!event.target.checked) input.focus();
            }
            if (event.target.matches('.ad-row-offer-sheet')) {
                const input = event.target;
                input.setCustomValidity(input.files[0] && input.files[0].size > 10 * 1024 * 1024 ? 'The offer sheet must be no larger than 10 MB.' : '');
                input.reportValidity();
            }
        });

        @include('area_distributor.partials.edit-province-awards-script')

        function initializeDynamicSelects(scope) {
            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
                window.jQuery(scope).find('select.select2').each(function () {
                    const $select = window.jQuery(this);

                    if ($select.hasClass('select2-hidden-accessible')) return;

                    $select.select2({
                        width: '100%',
                        dropdownParent: $select.closest('.modal'),
                        placeholder: $select.data('placeholder') || 'Select Option',
                        allowClear: true,
                    });
                });
            }
        }

        function addProjectAreaRow() {
            const container = document.getElementById(`projectRows-${adId}`);

            if (!container) return;

            const index = areaRowIndex++;
            const source = document.getElementById(`ad-area-row-template-${adId}`);
            const template = source.content.firstElementChild.cloneNode(true);
            template.querySelectorAll('[name], [id], [for]').forEach(element => {
                ['name', 'id', 'for'].forEach(attribute => {
                    if (element.hasAttribute(attribute)) element.setAttribute(attribute, element.getAttribute(attribute).replace(/__INDEX__/g, index));
                });
            });
            syncAreaBusinessName(template);
            // New areas inherit the current main nature, including unsaved changes.
            template.querySelector('.ad-row-same-nature').checked = true;
            syncAreaNatureOfBusiness(template);

            container.appendChild(template);
            initializeDynamicSelects(template);
            syncProjectAreaVisibility();
            if (provinceLocationUrl) {
                template.scrollIntoView({ block: 'nearest' });
                loadAwardRegions(template).then(ready => {
                    if (!ready || !template.isConnected) return;
                    const region = template.querySelector('.ad-row-region');
                    if (window.jQuery && window.jQuery.fn.select2) window.jQuery(region).select2('open');
                    else region.focus();
                });
            }
        }

        function isNCR(regionCode, regionName) {
            return String(regionCode || '').startsWith('13') ||
                normalize(regionName).includes('ncr') ||
                normalize(regionName).includes('national capital');
        }

        function syncDeliveryAddress() {
            if (!fields.sameAsDeliveryAddress || !fields.sameAsDeliveryAddress.checked || !fields.deliveryAddress) return;

            fields.deliveryAddress.value = (fields.addressInput && fields.addressInput.value) || (fields.addressPreview && fields.addressPreview.value) || '';
        }

        function updateFullAddress() {
            const street = fields.street && fields.street.value ? fields.street.value.trim() : '';
            const barangay = selectedText(fields.barangay);
            const city = selectedText(fields.city);
            const province = selectedText(fields.province);
            const region = selectedText(fields.region);
            const zipcode = fields.zipcode && fields.zipcode.value ? fields.zipcode.value.trim() : '';

            const parts = [];

            if (street) parts.push(street);
            if (barangay) parts.push(barangay);
            if (city) parts.push(city);

            if (isNCR(selectedCode(fields.region), region)) {
                parts.push('Metro Manila');
            } else if (province) {
                parts.push(province);
            }

            if (zipcode) parts.push(zipcode);
            if (region) parts.push(region);

            const fullAddress = parts.length ? parts.join(', ') : saved.address;

            fields.addressPreview.value = fullAddress;
            fields.addressInput.value = fullAddress;
            syncDeliveryAddress();
        }

        function updateCoordinates(lat, lng, fetchZip = true) {
            currentLat = Number(lat);
            currentLng = Number(lng);

            if (fields.latText) fields.latText.textContent = currentLat.toFixed(6);
            if (fields.lngText) fields.lngText.textContent = currentLng.toFixed(6);
            if (fields.latInput) fields.latInput.value = currentLat;
            if (fields.lngInput) fields.lngInput.value = currentLng;

            if (fetchZip) {
                updateZipCode(currentLat, currentLng);
            }
        }

        function updateZipCode(lat, lng) {
            if (!csrfToken || !lat || !lng) return;

            clearTimeout(zipTimeout);
            zipTimeout = setTimeout(() => {
                fetch("{{ route('get.zipcode') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        latitude: lat,
                        longitude: lng,
                    }),
                })
                    .then(response => response.json())
                    .then(data => {
                        fields.zipcode.value = data.zipcode || fields.zipcode.value || saved.zipcode || '';
                        updateFullAddress();
                    })
                    .catch(error => console.error('Zip code lookup error:', error));
            }, 300);
        }

        function initMap() {
            if (!fields.map || !window.L) return;

            if (map) {
                setTimeout(() => map.invalidateSize(), 200);
                return;
            }

            map = L.map(fields.map).setView([currentLat, currentLng], 13);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19,
            }).addTo(map);

            marker = L.marker([currentLat, currentLng], {
                draggable: true,
            }).addTo(map);

            updateCoordinates(currentLat, currentLng, false);

            marker.on('dragend', function () {
                const position = marker.getLatLng();
                updateCoordinates(position.lat, position.lng);
            });

            map.on('click', function (event) {
                marker.setLatLng(event.latlng);
                updateCoordinates(event.latlng.lat, event.latlng.lng);
            });

            setTimeout(() => map.invalidateSize(), 200);
        }

        async function loadRegions(selectedValue = '') {
            try {
                const response = await fetch(`${BASE_URL}/regions`);
                const regions = await response.json();

                setOptions(fields.region, '-- Select Region --', regions, selectedValue);
            } catch (error) {
                console.error('Error loading regions:', error);
                resetSelect(fields.region, '-- Error loading --', false);
            }
        }

        async function loadNCRCities(selectedValue = '') {
            const regionCode = selectedCode(fields.region);

            if (!regionCode) {
                resetSelect(fields.city, '-- Select Region First --');
                return;
            }

            try {
                const response = await fetch(`${BASE_URL}/regions/${regionCode}/cities-municipalities`);
                const cities = await response.json();

                cities.sort((a, b) => a.name.localeCompare(b.name));
                setOptions(fields.city, '-- Select City --', cities, selectedValue);
            } catch (error) {
                console.error('Error loading NCR cities:', error);
                resetSelect(fields.city, '-- Error loading --', false);
            }
        }

        async function loadProvinces(selectedValue = '') {
            const regionCode = selectedCode(fields.region);
            const regionName = selectedText(fields.region);

            resetSelect(fields.city, '-- Select Province First --');
            resetSelect(fields.barangay, '-- Select City First --');

            if (!regionCode) {
                resetSelect(fields.province, '-- Select Region First --');
                return;
            }

            if (isNCR(regionCode, regionName)) {
                setOptions(fields.province, '-- Select Province --', [
                    { name: 'Metro Manila', code: 'NCR' },
                ], selectedValue || 'Metro Manila');

                await loadNCRCities(saved.city);
                return;
            }

            try {
                const response = await fetch(`${BASE_URL}/regions/${regionCode}/provinces`);
                const provinces = await response.json();

                setOptions(fields.province, '-- Select Province --', provinces, selectedValue);
            } catch (error) {
                console.error('Error loading provinces:', error);
                resetSelect(fields.province, '-- Error loading --', false);
            }
        }

        async function loadCities(selectedValue = '') {
            const provinceCode = selectedCode(fields.province);

            resetSelect(fields.barangay, '-- Select City First --');

            if (!provinceCode) {
                resetSelect(fields.city, '-- Select Province First --');
                return;
            }

            if (provinceCode === 'NCR') {
                await loadNCRCities(selectedValue);
                return;
            }

            try {
                const [citiesResponse, municipalitiesResponse] = await Promise.all([
                    fetch(`${BASE_URL}/provinces/${provinceCode}/cities`),
                    fetch(`${BASE_URL}/provinces/${provinceCode}/municipalities`),
                ]);

                const cities = await citiesResponse.json();
                const municipalities = await municipalitiesResponse.json();
                const allCities = [...cities, ...municipalities].sort((a, b) => a.name.localeCompare(b.name));

                setOptions(fields.city, '-- Select City --', allCities, selectedValue);
            } catch (error) {
                console.error('Error loading cities:', error);
                resetSelect(fields.city, '-- Error loading --', false);
            }
        }

        async function loadBarangays(selectedValue = '') {
            const cityCode = selectedCode(fields.city);

            if (!cityCode) {
                resetSelect(fields.barangay, '-- Select City First --');
                return;
            }

            try {
                const response = await fetch(`${BASE_URL}/cities-municipalities/${cityCode}/barangays`);
                const barangays = await response.json();

                barangays.sort((a, b) => a.name.localeCompare(b.name));
                setOptions(fields.barangay, '-- Select Barangay --', barangays, selectedValue);
            } catch (error) {
                console.error('Error loading barangays:', error);
                resetSelect(fields.barangay, '-- Error loading --', false);
            }
        }

        async function geocodeSelectedBarangay() {
            const barangay = selectedText(fields.barangay);
            const city = selectedText(fields.city);
            const province = selectedText(fields.province);

            if (!barangay || !city || !province || !csrfToken) return;

            try {
                const response = await fetch("{{ route('geocode.location') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        barangay,
                        city,
                        province,
                    }),
                });

                const data = await response.json();

                if (data.success && map && marker) {
                    const lat = Number(data.lat);
                    const lng = Number(data.lng);

                    map.setView([lat, lng], 16);
                    marker.setLatLng([lat, lng]);
                    updateCoordinates(lat, lng);
                }
            } catch (error) {
                console.error('Geocoding error:', error);
            }
        }

        async function initializeLocationFields() {
            if (initialized) return;

            initialized = true;

            fields.zipcode.value = saved.zipcode || fields.zipcode.value || '';
            fields.addressPreview.value = saved.address || '';
            fields.addressInput.value = saved.address || '';

            if (fields.deliveryAddress && fields.sameAsDeliveryAddress) {
                const deliveryMatchesAddress = normalize(fields.deliveryAddress.value) !== '' &&
                    normalize(fields.deliveryAddress.value) === normalize(saved.address);

                fields.sameAsDeliveryAddress.checked = fields.sameAsDeliveryAddress.checked || deliveryMatchesAddress;
                fields.deliveryAddress.readOnly = fields.sameAsDeliveryAddress.checked;

                if (fields.sameAsDeliveryAddress.checked) {
                    syncDeliveryAddress();
                } else if (!fields.deliveryAddress.value && saved.deliveryAddress) {
                    fields.deliveryAddress.value = saved.deliveryAddress;
                }
            }

            await loadRegions(saved.region);
            await loadProvinces(saved.province);

            if (selectedCode(fields.province) !== 'NCR') {
                await loadCities(saved.city);
            }

            await loadBarangays(saved.barangay);

            updateFullAddress();
        }

        if (fields.region) {
            fields.region.addEventListener('change', async function () {
                fields.zipcode.value = '';
                await loadProvinces();
                updateFullAddress();
            });
        }

        if (fields.province) {
            fields.province.addEventListener('change', async function () {
                fields.zipcode.value = '';
                await loadCities();
                updateFullAddress();
            });
        }

        if (fields.city) {
            fields.city.addEventListener('change', async function () {
                fields.zipcode.value = '';
                await loadBarangays();
                updateFullAddress();
            });
        }

        if (fields.barangay) {
            fields.barangay.addEventListener('change', function () {
                clearTimeout(geocodeTimeout);
                geocodeTimeout = setTimeout(geocodeSelectedBarangay, 300);
                updateFullAddress();
            });
        }

        if (fields.street) {
            fields.street.addEventListener('input', updateFullAddress);
        }

        modal.querySelectorAll('.project-type').forEach(input => {
            input.addEventListener('change', function () {
                syncProjectAreaVisibility();
            });
        });

        const addProjectRowButton = modal.querySelector('.ad-add-project-row');

        if (addProjectRowButton) {
            addProjectRowButton.addEventListener('click', addProjectAreaRow);
        }

        modal.addEventListener('click', function (event) {
            const button = event.target.closest('.ad-remove-project-row');

            if (!button) return;

            const row = button.closest('[data-project-row]');

            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
                window.jQuery(row).find('select.select2').each(function () {
                    const $select = window.jQuery(this);

                    if ($select.hasClass('select2-hidden-accessible')) {
                        $select.select2('destroy');
                    }
                });
            }

            if (row) {
                const savedId = row.querySelector('.ad-row-id');
                if (savedId && savedId.value) {
                    const removed = document.createElement('input');
                    removed.type = 'hidden';
                    removed.name = 'removed_area_ids[]';
                    removed.value = savedId.value;
                    modal.querySelector('form').appendChild(removed);
                }
                row.remove();
            }
            syncProjectAreaVisibility();
            refreshProvinceChoices();
        });

        if (fields.sameAsDeliveryAddress) {
            fields.sameAsDeliveryAddress.addEventListener('change', function () {
                fields.deliveryAddress.readOnly = this.checked;
                syncDeliveryAddress();

                if (!this.checked) {
                    fields.deliveryAddress.focus();
                }
            });
        }

        modal.addEventListener('shown.bs.modal', async function () {
            syncProjectAreaVisibility();
            initializeDynamicSelects(modal);
            loadAwardRegions();
            await initializeLocationFields();
            initMap();
        });

        syncProjectAreaVisibility();
        modal.querySelectorAll('[data-project-row]').forEach(syncAreaNatureOfBusiness);

        @if($restoreProjectAreas && $errors->any())
        window.addEventListener('load', function () {
            if (window.bootstrap && window.bootstrap.Modal) {
                new window.bootstrap.Modal(modal).show();
            }
        });
        @endif

        const form = modal.querySelector('form');

        if (form) {
            let saving = false;
            form.addEventListener('submit', async function (event) {
                event.preventDefault();
                if (saving) return;
                syncProjectAreaVisibility();
                updateFullAddress();
                syncDeliveryAddress();
                modal.querySelectorAll('[data-project-row]').forEach(syncAreaBusinessName);
                modal.querySelectorAll('[data-project-row]').forEach(syncAreaNatureOfBusiness);
                if (!form.reportValidity()) return;
                const panel = modal.querySelector('.ad-edit-errors');
                const list = panel.querySelector('ul');
                const button = form.querySelector('[type="submit"]');
                const label = button.innerHTML;
                panel.hidden = true;
                saving = true;
                button.disabled = true;
                button.textContent = 'Saving changes...';
                form.setAttribute('aria-busy', 'true');
                try {
                    const response = await fetch(form.action, {
                        method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json' }, body: new FormData(form)
                    });
                    const data = (response.headers.get('content-type') || '').includes('application/json') ? await response.json() : {};
                    if (response.ok && data.success) { window.location.reload(); return; }
                    const messages = response.status === 422 && data.errors
                        ? Object.values(data.errors).reduce((all, errors) => all.concat(errors), [])
                        : [response.status === 419 || response.status === 401 ? 'Your session expired. Refresh the page and sign in again.' : 'Unable to save changes. Please try again.'];
                    list.textContent = '';
                    messages.forEach(message => { const item = document.createElement('li'); item.textContent = message; list.appendChild(item); });
                    panel.hidden = false;
                } catch (error) {
                    list.textContent = '';
                    const item = document.createElement('li'); item.textContent = 'Unable to confirm the save. Check your connection and the distributor profile before retrying.'; list.appendChild(item);
                    panel.hidden = false;
                } finally {
                    saving = false; button.disabled = false; button.innerHTML = label; form.removeAttribute('aria-busy');
                    if (!panel.hidden) { panel.scrollIntoView({ block: 'nearest' }); panel.focus({ preventScroll: true }); }
                }
            });
        }
    })();
</script>
