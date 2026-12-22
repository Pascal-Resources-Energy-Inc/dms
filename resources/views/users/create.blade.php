@php
    $restoreMfiForm = old('user_form') === 'new_user' && in_array(old('role'), ['MFI', 'Cooperative'], true);
@endphp
<div id="new_users" class="modal fade modal-select2" tabindex="-1" aria-labelledby="myModalLabel" aria-hidden="true" style="display: none;">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header d-flex align-items-center">
                <h4 class="modal-title" id="myModalLabel">
                    New Users
                </h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method='POST' action='{{url('new-user')}}' id="newUserForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="user_form" value="new_user">
                <input type="hidden" name="latitude" id="hidden_latitude">
                <input type="hidden" name="longitude" id="hidden_longitude">
                <div class="modal-body">
                    <div id="newUserErrors" class="alert alert-danger" role="alert" tabindex="-1" @if(!$restoreMfiForm || !$errors->any()) hidden @endif>
                        <strong>Unable to create user. Please check the following:</strong>
                        <ul class="mb-0 mt-2" id="newUserErrorList">
                            @if($restoreMfiForm)
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            @endif
                        </ul>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-semibold">Role Type&nbsp;<span class="text-danger">*</span></label>
                            <select id="roleFilter2" name="role" class="form-control select2 shadow-sm mb-2" required>
                                <option value="">Select Role</option>
                                <option value="Admin">Admin</option>
                                <option value="MFI" {{ $restoreMfiForm && old('role') === 'MFI' ? 'selected' : '' }}>MFI</option>
                                <option value="Cooperative" {{ $restoreMfiForm && old('role') === 'Cooperative' ? 'selected' : '' }}>Cooperative</option>
                                <option value="Provincial Distributor">Provincial Distributor</option>
                                <option value="Area Distributor">Area Distributor</option>
                                <option value="Mega Dealer">Mega Dealer</option>
                            </select>
                            <label class="distributor-personnel-card distributor-personnel-field" style="display: none;" for="is_distributor_personnel">
                                <input type="checkbox" id="is_distributor_personnel" name="is_distributor_personnel" value="1">
                                <span class="distributor-personnel-icon"><i class="bi bi-person-workspace"></i></span>
                                <span class="distributor-personnel-copy">
                                    <strong>Distributor Personnel</strong>
                                    <small>Create a personnel account under an existing distributor.</small>
                                </span>
                                <span class="distributor-personnel-check"><i class="bi bi-check-lg"></i></span>
                            </label>
                            <div id="personnelAssignment" class="personnel-assignment mt-3" style="display:none;">
                                <label class="form-label fw-semibold" for="assigned_distributor_user_id">Assign to distributor <span class="text-danger">*</span></label>
                                <select id="assigned_distributor_user_id" name="assigned_distributor_user_id" class="form-select" aria-describedby="personnelAssignmentHelp" disabled>
                                    <option value="">Search distributor name, code or area</option>
                                </select>
                                <small id="personnelAssignmentHelp" class="d-block text-muted mt-2">Select the distributor this personnel belongs to.</small>
                                <div id="personnelDistributorSummary" class="personnel-distributor-summary mt-3" hidden>
                                    <div class="personnel-assignment-label">Selected distributor</div>
                                    <strong data-personnel-summary="name"></strong>
                                    <dl>
                                        <div><dt>Store code</dt><dd data-personnel-summary="code"></dd></div>
                                        <div><dt>Business</dt><dd data-personnel-summary="business_name"></dd></div>
                                        <div><dt>Awarded areas</dt><dd data-personnel-summary="areas"></dd></div>
                                    </dl>
                                </div>
                                <div class="personnel-assignment-note mt-3"><i class="bi bi-info-circle" aria-hidden="true"></i><span>Personnel will appear in Users. This will not create another distributor or awarded-area record.</span></div>
                            </div>
                            <label class="form-label fw-semibold business-fields project-tag-fields">Project Tag</label>
                            <div class="border rounded p-2 bg-light business-fields project-tag-fields">
                                <label class="project-card">
                                    <input type="checkbox" name="type[]" value="Project Rise">
                                    <span><i class="bi bi-graph-up text-success"></i> Project Rise</span>
                                </label>
                                <label class="project-card">
                                    <input type="checkbox" name="type[]" value="Project Genesis">
                                    <span><i class="bi bi-lightning text-primary"></i> Project Genesis</span>
                                </label>
                                <label class="project-card">
                                    <input type="checkbox" name="type[]" value="Regular">
                                    <span><i class="bi bi-person-badge text-warning"></i> Regular</span>
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6 text-center">
                            <div class="avatar-wrapper mx-auto mb-2">
                                <img id="avatar"
                                    src="{{ asset('design/assets/images/profile/user-1.png') }}"
                                    onerror="this.src='{{ asset('design/assets/images/profile/user-1.png') }}'"
                                    alt="Avatar Preview">
                            </div>

                            <label for="inputImage" class="btn btn-outline-primary btn-sm">
                                <i class="ti ti-upload"></i> Upload Image
                            </label>
                            <input type="file" 
                                accept="image/*" 
                                name="avatar" 
                                id="inputImage" 
                                hidden 
                                onchange="uploadImage(this)">
                            
                            <small class="d-block text-muted mt-1">
                                JPG, PNG (Max: 2MB)
                            </small><br>
                            <div class="input-group shadow-sm business-fields mb-2">
                                <span class="input-group-text bg-light">
                                    <i class="bi bi-upc-scan"></i>
                                </span>
                                <input 
                                    type="text"
                                    class="form-control"
                                    id="store_code"
                                    name="store_code"
                                    placeholder="Auto Generated Partner Code"
                                    readonly
                                    required
                                >
                            </div>
                            <small class="text-muted business-fields">
                                Automatically generated by role and year. The next available code is assigned when you save.
                            </small>
                        </div>
                        {{-- <div class="col-md-4 mb-3">
                            <label class="form-label">Role Type&nbsp;<span class="text-danger">*</span></label>
                            <select id="roleFilter2" name="role" class="form-control select2" required>
                                <option value="">Select Role</option>
                                <option value="Admin">Admin</option>
                                <option value="Provincial Distributor">Provincial Distributor</option>
                                <option value="Area Distributor">Area Distributor</option>
                                <option value="Mega Dealer">Mega Dealer</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3 business-fields">
                            <label class="form-label">User Type&nbsp;<span class="text-danger">*</span></label>
                            <select id="type" name="type" class="form-control select2" required>
                                <option value="">Select Role</option>
                                <option value="Project Rise">For Project Rise</option>
                                <option value="Project Genesis">For Project Genesis</option>
                                <option value="Both">Both</option>
                                <option value="Ordinary">Ordinary</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3 business-fields">
                            <label class="form-label">
                                Partner Code <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="store_code" name="store_code" placeholder="Auto Generated Partner Code" readonly required>
                        </div> --}}
                        <!-- Avatar Upload -->
                        <div class="fs-6 fw-bold col-md-12 mb-3">
                            <i class="bi bi-person"></i> Personal Information
                        </div>
                        {{-- <div class="col-md-12 mb-2">
                            <label class="form-label" for="name">Full Name&nbsp;<span class="text-danger">*</span></label>
                            <input type="text" class="form-control required" id="name" name="name" placeholder="Enter Full Name" required/>
                        </div> --}}
                        <div class="col-md-4 mb-2">
                            <label class="form-label" for="name">First Name&nbsp;<span class="text-danger">*</span></label>
                            <input type="text" class="form-control required" id="first_name" name="first_name" value="{{ $restoreMfiForm ? old('first_name') : '' }}" placeholder="Enter First Name" data-uppercase required/>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label" for="middle_name">Middle Name</label>
                            <input type="text" class="form-control required" id="middle_name" name="middle_name" value="{{ $restoreMfiForm ? old('middle_name') : '' }}" placeholder="Enter Middle Name" data-uppercase>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label" for="last_name">Last Name&nbsp;<span class="text-danger">*</span></label>
                            <input type="text" class="form-control required" id="last_name" name="last_name" value="{{ $restoreMfiForm ? old('last_name') : '' }}" placeholder="Enter Last Name" data-uppercase required/>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label" for="email_address">Email Address&nbsp;<span class="text-danger">*</span></label>
                            <input type="email" class="form-control required" id="email_address" name="email_address" value="{{ $restoreMfiForm ? old('email_address') : '' }}" placeholder="Enter Email Address" required/>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label" for="contact_number">Mobile Number&nbsp;<span class="text-danger" id="contactRequiredMark">*</span></label>
                            <div class="mobile-verify-shell" id="mobileVerifyShell">
                                <div class="mobile-verify-input">
                                    <span class="mobile-phone-icon" aria-hidden="true"><i class="bi bi-phone"></i></span>
                                    <input type="text" class="form-control" id="contact_number" name="contact_number" value="{{ $restoreMfiForm ? old('contact_number') : '' }}" placeholder="09xxxxxxxxx" maxlength="11" pattern="09[0-9]{9}" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, ''); toggleContactRequired();">
                                    <button type="button" class="btn btn-primary" id="sendMobileOtpBtn">
                                        <i class="bi bi-send"></i><span>Send OTP</span>
                                    </button>
                                </div>
                                <div class="mobile-verify-hint"><i class="bi bi-shield-check"></i> We’ll send a 6-digit verification code to this number.</div>
                                <div class="mobile-otp-panel" id="mobileOtpPanel" hidden>
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="text" class="form-control otp-code-input" id="mobile_otp" placeholder="6-digit OTP" maxlength="6" inputmode="numeric" autocomplete="one-time-code">
                                        <button type="button" class="btn btn-primary" id="verifyMobileOtpBtn">Verify</button>
                                    </div>
                                    <div class="mobile-otp-help">
                                        <span id="mobileOtpStatus">Enter the code sent by Semaphore SMS.</span>
                                        <button type="button" class="btn btn-link p-0 mobile-resend-link" id="resendMobileOtpBtn" disabled>Resend</button>
                                    </div>
                                </div>
                                <div class="mobile-verify-status" id="mobileVerifyStatus" aria-live="polite"></div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3 non-admin-personal-fields">
                            <label class="form-label" for="birthdate">Birthdate&nbsp;<span class="text-danger">*</span></label>
                            <input type="date" class="form-control required" id="birthdate" name='birthdate' placeholder="Enter Birthdate" required/>
                        </div>
                        <div class="col-md-2 mb-3 non-admin-personal-fields">
                            <label class="form-label" for="age">Age</label>
                            <input type="number" class="form-control" id="age" name="age" placeholder="Age" readonly>
                        </div>
                        <div class="col-md-6 mb-3 non-admin-personal-fields">
                            <label class="form-label" for="facebook">Facebook&nbsp;<span class="text-danger" id="facebookRequiredMark">*</span></label>
                            <input type="text" class="form-control" id="facebook" name="facebook" placeholder="Enter Facebook" oninput="toggleContactRequired()" data-uppercase>
                        </div>
                        <div class="col-md-12 mb-2 non-admin-personal-fields">
                            <label class="form-label" for="name">Mother's Full Name&nbsp;<span class="text-danger">*</span></label>
                            <input type="text" class="form-control required" id="mothers_name" name="mothers_name" placeholder="Enter Mother's Name" data-uppercase required/>
                            <div class="invalid-feedback" id="duplicateUserFeedback">
                                User with same First Name, Last Name, and Mother's Name already exists.
                            </div>
                        </div>
                        <div class="fs-6 fw-bold col-md-12 mb-3 personnel-business-heading">
                            <i class="bi bi-building-fill"></i> Business Information
                        </div>
                        <div class="col-md-6 mb-3 business-fields">
                            <label class="form-label" for="business_name">Business Name&nbsp;<span class="text-danger">*</span></label>
                            <input type="text" class="form-control required" id="business_name" name="business_name" placeholder="Enter Business Name" data-uppercase required>
                        </div>
                        <div class="col-md-6 mb-3 business-fields">
                            <label class="form-label" for="business_type">Business Type&nbsp;<span class="text-danger">*</span></label>
                            {{-- <input type="text" class="form-control required" id="business_type" name="business_type" placeholder="Enter Business Type" required/> --}}
                            <select id="business_type" name="business_type" class="form-control select2" data-placeholder="Select Business Type" required>
                                <option value="">Select Business Type</option>
                                <option value="Sari Sari Store">Sari Sari Store</option>
                                <option value="Mini Mart">Mini Mart</option>
                                <option value="Retail Shop">Retail Shop</option>
                                <option value="Wholesale">Wholesale</option>
                                <option value="Grocery">Grocery</option>
                            </select>
                        </div>
                        <div class="col-12 mb-3 distributor-nature-field" style="display: none;">
                            <label class="form-label" for="nature_of_business">Nature of Business <span class="text-danger">*</span></label>
                            <select id="nature_of_business" name="nature_of_business" class="form-select select2" data-placeholder="Search or select nature of business" aria-describedby="natureOfBusinessHelp" disabled>
                                <option value="">Search or select nature of business</option>
                                @foreach(config('distributors.natures_of_business', []) as $nature)
                                    <option value="{{ $nature }}" {{ old('nature_of_business') === $nature ? 'selected' : '' }}>{{ $nature }}</option>
                                @endforeach
                            </select>
                            <small id="natureOfBusinessHelp" class="form-text text-muted">Select the main activity of this business.</small>
                        </div>
                        <div class="col-12 mb-3 distributor-profile-fields" style="display: none;">
                            <div class="border rounded-3 p-3 bg-light">
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <span class="badge bg-primary-subtle text-primary"><i class="bi bi-briefcase"></i></span>
                                    <div>
                                        <div class="fw-bold">Distributor Operations</div>
                                        <small class="text-muted">Operational capacity and supporting contracts.</small>
                                    </div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label d-block">Service Vehicle <span class="text-danger">*</span></label>
                                        <div class="d-flex gap-3 flex-wrap">
                                            <div class="form-check">
                                                <input class="form-check-input distributor-profile-input" type="radio" name="has_service_vehicle" id="service_vehicle_yes" value="1">
                                                <label class="form-check-label" for="service_vehicle_yes"><i class="bi bi-truck me-1"></i>Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input distributor-profile-input" type="radio" name="has_service_vehicle" id="service_vehicle_no" value="0">
                                                <label class="form-check-label" for="service_vehicle_no">No</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="business_years_operation">Years in Business Operation <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="number" class="form-control distributor-profile-input" id="business_years_operation" name="business_years_operation" min="0" max="200" step="1" placeholder="e.g., 5">
                                            <span class="input-group-text">year(s)</span>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="contract_attachments">Contract Attachments</label>
                                        <input type="file" class="form-control distributor-profile-input" id="contract_attachments" name="contract_attachments[]" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                        <small class="text-muted">Select up to 10 PDF, Word, JPG, or PNG files. Maximum 10MB each.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3 business-fields">
                            <label class="form-label" for="tin">TIN</label>
                            <input
                                type="text"
                                class="form-control"
                                id="tin"
                                name="tin"
                                value="{{ old('tin') }}"
                                placeholder="Enter TIN (Optional)"
                                maxlength="50"
                            >
                            <small class="form-text text-muted">Optional. Tax identification number if applicable.</small>
                        </div>
                        <div class="col-md-6 mb-3 business-fields">
                            <label class="form-label" for="store_picture">Store Picture</label>
                            <input
                                type="file"
                                class="form-control"
                                id="store_picture"
                                name="store_picture"
                                accept="image/*"
                            >
                            <small class="form-text text-muted">Optional. JPG or PNG, max 2MB.</small>
                        </div>
                        <div class="col-md-6 mb-3 attachment-field">
                            <label class="form-label" for="attachment">Upload Attachment&nbsp;<span class="text-danger">*</span></label>
                            <input type="file" class="form-control required" id="attachment" name="attachment" required> 
                        </div>
                        <div class="col-md-6 mb-3 business-fields">
                            <label class="form-label d-block">Withholding Tax</label>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="withholding_tax" name="withholding_tax" value="1">
                                <label class="form-check-label" for="withholding_tax">
                                    Enabled
                                </label>
                            </div>
                        </div>
                        <div class="col-md-12 location-fields">
                            <div class="location-panel">
                                <div class="location-panel-header">
                                    <div>
                                        <div class="fs-6 fw-bold">
                                            <i class="bi bi-geo-alt me-1"></i> Location Details
                                        </div>
                                        <small class="text-muted">Complete the address and the pin will update automatically.</small>
                                    </div>
                                    <span class="location-status" id="locationMapStatus">Waiting for address</span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-lg-5">
                                        <div class="location-input-grid">
                                            <div>
                                                <label class="form-label">Street Name, Building, House No. <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="street_address" id="street_address" value="{{ old('street_address') }}" placeholder="e.g., 1868 Kapalaran St" data-uppercase required>
                                            </div>
                                            <div>
                                                <label class="form-label">Region <span class="text-danger">*</span></label>
                                                <select class="form-control" id="location_region" name="location_region" data-placeholder="Select Region" required>
                                                    <option value="">-- Select Region --</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="form-label">Province <span class="text-danger">*</span></label>
                                                <select class="form-control" id="location_province" name="location_province" data-placeholder="Select Province" required disabled>
                                                    <option value="">-- Select Region First --</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="form-label">City/Municipality <span class="text-danger">*</span></label>
                                                <select class="form-control" id="location_city" name="location_city" data-placeholder="Select City/Municipality" required disabled>
                                                    <option value="">-- Select Province First --</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="form-label">Barangay <span class="text-danger">*</span></label>
                                                <select class="form-control"
                                                        name="location_barangay"
                                                        id="location_barangay"
                                                        data-placeholder="Select Barangay"
                                                        required
                                                        disabled>
                                                    <option value="">-- Select City First --</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="form-label">Zip Code&nbsp;<span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="location_zipcode" name="zipcode" readonly required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-7">
                                        <div class="location-map-shell">
                                            <div class="location-map-toolbar">
                                                <div>
                                                    <strong>Exact Pin Location</strong>
                                                    <small>Drag the pin or click the map to adjust.</small>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-primary location-locate-btn" id="refreshLocationMapBtn">
                                                    <i class="bi bi-crosshair"></i> Locate
                                                </button>
                                            </div>
                                            <div id="location_map"></div>
                                            <div class="location-coordinate-bar">
                                                <span><strong>Lat:</strong> <span id="display_lat">--</span></span>
                                                <span><strong>Lng:</strong> <span id="display_lng">--</span></span>
                                            </div>
                                        </div>
                                        <div class="mt-3">
                                            <label class="form-label">Complete Address Preview</label>
                                            <textarea class="form-control location-preview" id="full_address_preview" rows="2" readonly></textarea>
                                            <input type="hidden" name="address" id="location_hidden" data-uppercase>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12 admin-only-fields" style="display:none;">
                            <div class="warehouse-panel">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                                    <div>
                                        <div class="fs-6 fw-bold">
                                            <i class="bi bi-box-seam me-1"></i> Admin Warehouse
                                        </div>
                                        <small class="text-muted">Choose which warehouse this admin account will manage.</small>
                                    </div>
                                </div>
                                <label class="form-label d-block">
                                    Warehouse <span class="text-muted">(Optional)</span>
                                </label>
                                <div class="warehouse-options">
                                    <label class="warehouse-card" for="warehouse_lubao">
                                        <input type="radio" name="warehouse" id="warehouse_lubao" value="lubao">
                                        <span class="warehouse-content">
                                            <span class="warehouse-icon"><i class="bi bi-building"></i></span>
                                            <span>
                                                <strong>Lubao</strong>
                                                <small>Pampanga warehouse</small>
                                            </span>
                                        </span>
                                    </label>

                                    <label class="warehouse-card" for="warehouse_guinobatan">
                                        <input type="radio" name="warehouse" id="warehouse_guinobatan" value="guinobatan">
                                        <span class="warehouse-content">
                                            <span class="warehouse-icon"><i class="bi bi-building"></i></span>
                                            <span>
                                                <strong>Guinobatan</strong>
                                                <small>Albay warehouse</small>
                                            </span>
                                        </span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12 admin-only-fields" style="display:none;">
                            <div class="warehouse-panel approval-type-panel {{ $errors->has('approval_types') ? 'is-invalid' : '' }}">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                                    <div>
                                        <div class="fs-6 fw-bold"><i class="bi bi-check2-square me-1"></i> Approval Type</div>
                                        <small class="text-muted">Optional: select one approval responsibility for this admin account.</small>
                                    </div>
                                </div>
                                <div class="approval-type-hint"><i class="bi bi-info-circle"></i> Optional — select one: Accounting or PQD/IAD.</div>
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <label class="warehouse-card approval-type-card" for="approval_type_accounting">
                                            <input type="checkbox" name="approval_types[]" id="approval_type_accounting" value="Accounting" {{ in_array('Accounting', old('approval_types', []), true) ? 'checked' : '' }}>
                                            <span class="warehouse-content">
                                                <span class="warehouse-icon"><i class="bi bi-calculator"></i></span>
                                                <span><strong>Accounting</strong><small>Accounting approval responsibility</small></span>
                                            </span>
                                        </label>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="warehouse-card approval-type-card" for="approval_type_pqd_iad">
                                            <input type="checkbox" name="approval_types[]" id="approval_type_pqd_iad" value="PQD/IAD" {{ in_array('PQD/IAD', old('approval_types', []), true) ? 'checked' : '' }}>
                                            <span class="warehouse-content">
                                                <span class="warehouse-icon"><i class="bi bi-shield-check"></i></span>
                                                <span><strong>PQD/IAD</strong><small>Quality and internal audit approval</small></span>
                                            </span>
                                        </label>
                                    </div>
                                </div>
                                <div id="approvalTypeFeedback" class="invalid-feedback approval-type-feedback {{ $errors->has('approval_types') ? 'd-block' : '' }}">{{ $errors->first('approval_types', 'Please select one approval type.') }}</div>
                            </div>
                        </div>
                        <div class="col-md-12 sedp-fields" style="display:none;">
                            <div class="sedp-panel">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="mfi_type"><span id="organizationTypeLabel">MFI / Cooperative</span>&nbsp;<span class="text-danger">*</span></label>
                                        <select class="form-control select2" id="mfi_type" name="mfi_type" data-placeholder="Select MFI or cooperative" disabled>
                                            <option value="">Select MFI or cooperative</option>
                                            @foreach($mfiTypes ?? ['SEDP', 'ASHI'] as $mfiType)
                                                <option value="{{ $mfiType }}" data-cooperative="{{ collect($cooperativeTypes ?? [])->contains($mfiType) ? '1' : '0' }}" {{ $restoreMfiForm && old('mfi_type') === $mfiType ? 'selected' : '' }}>{{ $mfiType }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="sedp-panel-header">
                                    <div>
                                        <div class="sedp-panel-title">
                                            <i class="bi bi-diagram-3 me-1"></i> <span id="organizationCoverageLabel">MFI Coverage</span>
                                        </div>
                                        <small>Assign one or more centers this account can manage.</small>
                                    </div>
                                    <span class="sedp-center-count" id="sedpCenterCount">0 centers selected</span>
                                </div>
                                <label class="form-label" for="sedp_center">Centers&nbsp;<span class="text-danger">*</span></label>
                                <select class="form-control select2 sedp-center-select"
                                        id="sedp_center"
                                        name="sedp_center[]"
                                        data-placeholder="Search and select centers"
                                        disabled
                                        multiple>
                                    @foreach($centers ?? [] as $center)
                                        <option value="{{ trim($center->name) }}" data-mfi="{{ strtoupper(trim((string) $center->mfi)) }}" {{ $restoreMfiForm && in_array(trim($center->name), (array) old('sedp_center', []), true) ? 'selected' : '' }}>{{ trim($center->name) }}</option>
                                    @endforeach
                                </select>
                                <div class="sedp-center-toolbar">
                                    <small class="text-muted">You can select multiple centers.</small>
                                    <div class="sedp-center-actions">
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllSedpCenters">
                                            <i class="bi bi-check2-square"></i> Select All
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="clearSedpCenters">
                                            <i class="bi bi-x-circle"></i> Clear
                                        </button>
                                    </div>
                                </div>
                                <div class="invalid-feedback sedp-center-feedback">
                                    Please select at least one center.
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12 admin-fields" style="display:none;">
                            <div class="warehouse-panel">
                                <div class="fs-6 fw-bold mb-3">
                                    <i class="bi bi-person-workspace me-1"></i> Employment Information
                                </div>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label" for="designation">Designation&nbsp;<span class="text-danger">*</span></label>
                                        <div class="admin-designation-wrapper">
                                            <input type="text"
                                                   class="form-control admin-required admin-like-required admin-designation-field"
                                                   id="designation"
                                                   name="designation"
                                                   placeholder="Enter Designation"
                                                   data-uppercase>
                                        </div>
                                        <div class="sedp-designation-wrapper" style="display:none;">
                                            <select class="form-control select2 admin-required admin-like-required sedp-designation-field"
                                                    id="sedp_designation"
                                                    name="designation"
                                                    data-placeholder="Select Designation"
                                                    disabled>
                                                <option value="">-- Select Designation --</option>
                                                @foreach(['CDW', 'CDW2', 'SPOM'] as $designation)
                                                    <option value="{{ $designation }}" {{ $restoreMfiForm && old('designation') === $designation ? 'selected' : '' }}>{{ $designation }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3 admin-only-employment">
                                        <label class="form-label" for="employee_number">Employee Number&nbsp;<span class="text-danger">*</span></label>
                                        <input type="text" class="form-control admin-required admin-only-required" id="employee_number" name="employee_number" placeholder="Enter Employee Number" data-uppercase>
                                    </div>
                                    <div class="col-md-4 mb-3 admin-only-employment">
                                        <label class="form-label" for="department">Department&nbsp;<span class="text-danger">*</span></label>
                                        <input type="text" class="form-control admin-required admin-only-required" id="department" name="department" placeholder="Enter Department" data-uppercase>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-12 distributor-delivery-fields" style="display:none;">
                            <div class="delivery-panel">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                    <div>
                                        <div class="fs-6 fw-bold">
                                            <i class="bi bi-truck me-1"></i> Distributor Delivery Details
                                        </div>
                                        <small class="text-muted">Use a different delivery destination for Area or Provincial Distributor accounts.</small>
                                    </div>
                                    <div class="form-check same-address-check">
                                        <input class="form-check-input" type="checkbox" name="same_as_delivery_address" id="same_as_delivery_address" value="1">
                                        <label class="form-check-label" for="same_as_delivery_address">
                                            Same as address
                                        </label>
                                    </div>
                                </div>
                                <label class="form-label" for="delivery_address">
                                    Business/ Delivery Address <span class="text-danger">*</span>
                                </label>
                                <textarea class="form-control distributor-delivery-required delivery-address-box" id="delivery_address" name="delivery_address" rows="3" placeholder="Enter Business/ Delivery Address" data-uppercase></textarea>
                            </div>
                        </div>
                        {{-- <div class="col-md-6 mb-2 business-fields">
                            <label class="form-label" for="joining_date">Joining Date<span class="text-danger">*</span></label>
                            <input type="date" class="form-control required" id="joining_date" name="joining_date" placeholder="Enter Joining Date" required/>
                        </div>
                        <div class="col-md-6 mb-2 project-area-field">
                            <label class="form-label">Awarded Area&nbsp;<span class="text-danger">*</span></label>
                            <select class="form-control area_name select2"
                                    id="area_name"
                                    name="area_name[]"
                                    data-placeholder="Select Awarded Area"
                                    multiple
                                    required>
                                @foreach($centers as $center)
                                    <option value="{{ $center->name }}">{{ $center->name }}</option>
                                @endforeach
                            </select>
                        </div> --}}
                        <!-- Dynamic Area Section -->
                        <div id="dynamic-area-wrapper" class="col-md-12 business-fields" style="display:none;">
                            <div class="new-user-awards">
                                <div class="new-user-awards-heading">
                                    <div>
                                        <h6><i class="bi bi-map me-2" aria-hidden="true"></i><span id="awardedAreaTitle">Awarded Areas</span> <span id="awardedAreaCount" class="new-user-area-count">0</span></h6>
                                        <p id="awardedAreaHelp">Add the business details and supporting offer sheet for each area.</p>
                                    </div>
                                    <button type="button" class="btn btn-outline-primary" id="addProjectRow">
                                        <i class="bi bi-plus-lg" aria-hidden="true"></i> <span id="awardedAreaAddLabel">Add area</span>
                                    </button>
                                </div>
                                <input type="hidden" id="newUserProvinceMode" name="province_awards" value="0" disabled>
                                <div id="newUserProvinceNotice" class="new-user-province-notice" hidden>
                                    <div><strong>Whole-province coverage</strong><p>Select a region and province for each award.</p><small id="newUserProvinceStatus" role="status" aria-live="polite"></small></div>
                                    <button type="button" class="btn btn-outline-primary" id="retryNewUserProvinces" hidden>Retry locations</button>
                                </div>
                                <div id="projectRows"></div>
                            </div>
                        </div>
                        <template id="project-row-template">
                            <div class="project-row new-user-area-card">
                                <div class="new-user-area-heading">
                                    <strong><span class="area-row-kind">Area</span> <span class="area-row-number"></span></strong>
                                    <button type="button" class="btn btn-outline-danger remove-row" aria-label="Remove awarded area"><i class="bi bi-trash" aria-hidden="true"></i><span>Remove</span></button>
                                </div>
                                <div class="new-user-area-grid">
                                <div class="new-user-province-fields" hidden>
                                    <div>
                                        <label class="form-label" data-label-for="area_region_code">Region <span class="text-danger">*</span></label>
                                        <select data-area-field="area_region_code" class="form-select new-user-award-location new-user-award-region" data-placeholder="Search regions..." disabled>
                                            <option value="">Select region</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label" data-label-for="area_province_code">Province <span class="text-danger">*</span></label>
                                        <select data-area-field="area_province_code" class="form-select new-user-award-location new-user-award-province" data-placeholder="Search provinces..." disabled>
                                            <option value="">Select province</option>
                                        </select>
                                        <small class="new-user-province-row-status" role="status" aria-live="polite">Choose a region to see its provinces.</small>
                                    </div>
                                </div>
                                <div class="project-area">
                                    <label class="form-label fw-semibold" data-label-for="area_name">
                                        <i class="bi bi-geo-alt me-1 text-primary"></i>Awarded Area&nbsp;<span class="text-danger">*</span>
                                    </label>
                                    <div class="awarded-area-select">
                                        <select name="area_name[]" data-area-field="area_name"
                                                class="form-control area_name select2"
                                                data-placeholder="Search awarded areas..."
                                                data-minimum-results-for-search="0"
                                                aria-label="Search and select awarded area"
                                                required>
                                            <option value=""></option>
                                            @foreach($allAreas as $area)
                                                <option value="{{ $area->name }}"
                                                    data-available-for-area-distributor="{{ $areas->contains('id', $area->id) ? 'true' : 'false' }}">
                                                    {{ $area->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label" data-label-for="joining_date">Joining date <span class="text-danger">*</span></label>
                                    <input type="date" name="joining_date[]" data-area-field="joining_date" class="form-control" required>
                                </div>
                                <div class="area-distributor-detail">
                                    <label class="form-label" data-label-for="package_amount">Package amount <span class="new-user-optional">(optional)</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text">₱</span>
                                        <input type="number" data-area-field="package_amount" class="form-control" min="0" max="9999999999.99" step="0.01" inputmode="decimal" placeholder="0.00">
                                    </div>
                                </div>
                                <div class="area-distributor-detail new-user-area-business">
                                    <label class="form-label" data-label-for="area_business_name">Business name <span class="text-danger">*</span></label>
                                    <input type="text" data-area-field="area_business_name" class="form-control" maxlength="255" placeholder="Business name for this area" data-uppercase>
                                    <label class="new-user-same-business" data-label-for="area_same_business_name">
                                        <input type="checkbox" data-area-field="area_same_business_name" value="1" checked>
                                        <span>Same as main business name</span>
                                    </label>
                                </div>
                                <div class="area-distributor-detail new-user-area-nature">
                                    <label class="form-label" data-label-for="area_nature_of_business">Nature of business</label>
                                    <select class="form-select" data-area-field="area_nature_of_business">
                                        <option value="">Select nature of business</option>
                                        @foreach(config('distributors.natures_of_business') as $areaNature)
                                            <option value="{{ $areaNature }}">{{ $areaNature }}</option>
                                        @endforeach
                                    </select>
                                    <label class="new-user-same-business" data-label-for="area_same_nature_of_business">
                                        <input type="checkbox" data-area-field="area_same_nature_of_business" value="1" checked>
                                        <span>Same as main nature of business</span>
                                    </label>
                                </div>
                                <div class="area-distributor-detail new-user-area-offer">
                                    <label class="form-label" data-label-for="area_offer_sheet">Offer sheet <span class="new-user-optional">(optional)</span></label>
                                    <input type="file" data-area-field="area_offer_sheet" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                    <small>PDF, Word, JPG or PNG · Up to 10 MB per area</small>
                                </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn bg-danger-subtle text-danger  waves-effect"data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn bg-info-subtle text-info  waves-effect" id="newUserSubmitBtn">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    :is(#new_users, #editUserModal) .personnel-assignment { border: 1px solid #d6e4f2; border-radius: 10px; padding: 16px; background: #f8fbff; min-width: 0; }
    :is(#new_users, #editUserModal) .personnel-assignment .select2-container { width: 100% !important; max-width: 100%; }
    :is(#new_users, #editUserModal) .personnel-assignment .select2-selection--single { min-height: 44px; height: auto; border-radius: 7px; }
    :is(#new_users, #editUserModal) .personnel-assignment .select2-selection__rendered { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; padding: 10px 32px 10px 12px; line-height: 1.5; }
    :is(#new_users, #editUserModal) .personnel-distributor-summary { padding: 14px; border: 1px solid #e0e8f1; border-radius: 8px; background: #fff; overflow-wrap: anywhere; }
    :is(#new_users, #editUserModal) .personnel-assignment-label { color: #64748b; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 4px; }
    :is(#new_users, #editUserModal) .personnel-distributor-summary dl { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 14px 0 0; }
    :is(#new_users, #editUserModal) .personnel-distributor-summary dl > div:last-child { grid-column: 1 / -1; }
    :is(#new_users, #editUserModal) .personnel-distributor-summary dt { color: #64748b; font-size: 12px; font-weight: 500; }
    :is(#new_users, #editUserModal) .personnel-distributor-summary dd { margin: 3px 0 0; font-size: 13px; }
    :is(#new_users, #editUserModal) .personnel-assignment-note { display: flex; align-items: flex-start; gap: 8px; color: #52677e; font-size: 12px; line-height: 1.5; }
    @media (max-width: 575.98px) {
        :is(#new_users, #editUserModal) .personnel-assignment { padding: 12px; }
        :is(#new_users, #editUserModal) .personnel-distributor-summary dl { grid-template-columns: 1fr; }
    }
    #new_users .modal-content { max-height: 100%; }
    #new_users #newUserForm { display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
    #new_users .modal-body { overflow-y: auto; overscroll-behavior: contain; }
    #new_users .modal-header, #new_users .modal-footer { flex-shrink: 0; }
    #new_users .new-user-awards { margin-top: 16px; border: 1px solid #dce5ef; border-radius: 12px; overflow: hidden; background: #f5f8fc; }
    #new_users .new-user-awards-heading, #new_users .new-user-area-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    #new_users .new-user-awards-heading { padding: 18px; border-bottom: 1px solid #dce5ef; background: #fff; }
    #new_users .new-user-awards-heading h6 { margin: 0 0 6px; font-size: 16px; color: #16324f; }
    #new_users .new-user-awards-heading p { margin: 0; font-size: 13px; color: #566b80; }
    #new_users .new-user-area-count { display: inline-block; padding: 3px 9px; border-radius: 16px; background: #eaf3ff; color: #1263ad; font-size: 12px; }
    #new_users #projectRows { display: grid; gap: 14px; padding: 16px; }
    #new_users .new-user-area-card { padding: 18px; background: #fff; border: 1px solid #dce5ef; border-radius: 10px; min-width: 0; }
    #new_users .new-user-area-heading { margin-bottom: 16px; color: #16324f; }
    #new_users .new-user-area-heading .remove-row { display: inline-flex; align-items: center; gap: 6px; padding: 7px 10px; font-size: 12px; }
    #new_users .new-user-area-grid { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) minmax(0, 1fr); gap: 18px 16px; }
    #new_users .new-user-area-grid > div { min-width: 0; }
    #new_users .is-province-award .new-user-area-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    #new_users .new-user-province-fields { grid-column: 1 / -1; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; padding: 16px; background: #f5f9fd; border: 1px solid #dce7f1; border-radius: 8px; }
    #new_users .new-user-province-fields > div { min-width: 0; }
    #new_users .new-user-province-fields .select2-container { max-width: 100%; width: 100% !important; }
    #new_users .new-user-province-fields .select2-selection--single { position: relative; min-height: 42px; height: auto !important; border: 1px solid #bdcddd; border-radius: 7px; }
    #new_users .new-user-province-fields .select2-selection__rendered { height: auto !important; min-height: 40px; white-space: normal; overflow-wrap: anywhere; line-height: 1.5 !important; padding: 10px 54px 10px 12px; }
    #new_users .new-user-province-fields .select2-selection__arrow { top: 50% !important; right: 6px !important; transform: translateY(-50%); }
    #new_users .new-user-province-fields .select2-selection__clear { position: absolute; top: 50%; right: 30px; transform: translateY(-50%); line-height: 1; }
    #new_users .new-user-province-notice { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 16px; margin: 16px 16px 0; background: #edf6fd; border: 1px solid #d8e8f5; border-radius: 8px; color: #30475e; font-size: 13px; }
    #new_users .new-user-province-notice p { margin: 4px 0 0; color: #607389; }
    #new_users #newUserProvinceStatus { display: block; margin-top: 4px; color: #9c2838; }
    #new_users .new-user-province-fields[hidden], #new_users .new-user-province-notice[hidden], #new_users #retryNewUserProvinces[hidden] { display: none !important; }
    #new_users .new-user-area-business { grid-column: 1; }
    #new_users .new-user-area-nature { grid-column: 2 / -1; }
    #new_users .new-user-area-offer { grid-column: 1 / -1; }
    #new_users .new-user-area-grid .form-label { display: block; color: #243e58; font-weight: 600; font-size: 13px; margin-bottom: 7px; }
    #new_users .new-user-area-grid .form-control, #new_users .new-user-area-grid .form-select, #new_users .new-user-area-grid .input-group-text { min-height: 42px; border-color: #cbd8e6; border-radius: 7px; }
    #new_users .new-user-area-grid .input-group-text { border-radius: 7px 0 0 7px; background: #f3f7fb; }
    #new_users .new-user-area-grid .input-group .form-control { border-radius: 0 7px 7px 0; }
    #new_users .new-user-area-grid input[readonly], #new_users .new-user-area-grid select:disabled { background: #f5f8fc; color: #566b80; opacity: 1; }
    #new_users .new-user-area-grid input[type=file] { max-width: 100%; font-size: 12px; }
    #new_users .new-user-area-grid small, #new_users .new-user-optional { color: #607389; font-size: 12px; font-weight: 400; }
    #new_users .new-user-area-grid small { display: block; margin-top: 8px; }
    #new_users .new-user-same-business { display: flex; align-items: center; gap: 8px; margin-top: 9px; color: #42607c; font-size: 12px; cursor: pointer; }
    #new_users .new-user-same-business input { width: 17px; height: 17px; flex-shrink: 0; accent-color: #1263ad; }
    @media (max-width: 767.98px) {
        #new_users .new-user-area-grid { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
        #new_users .new-user-area-grid .project-area, #new_users .new-user-area-business, #new_users .new-user-area-nature, #new_users .new-user-area-offer { grid-column: 1 / -1; }
        #new_users .new-user-awards-heading { align-items: flex-start; flex-wrap: wrap; padding: 14px; }
        #new_users #projectRows { padding: 10px; }
        #new_users .new-user-area-card { padding: 14px; }
    }
    @media (max-width: 399.98px) {
        #new_users .new-user-area-grid { grid-template-columns: minmax(0, 1fr); }
        #new_users .new-user-area-grid > div { grid-column: 1; }
    }
    @media (max-width: 575.98px) {
        #new_users .new-user-province-fields { grid-template-columns: minmax(0, 1fr); padding: 12px; }
        #new_users .new-user-province-notice { align-items: flex-start; flex-direction: column; margin: 10px 10px 0; }
        #new_users .new-user-awards-heading > button { width: 100%; }
        #new_users .is-province-award .new-user-area-grid { grid-template-columns: minmax(0, 1fr); }
    }
    #location_map {
        height: 420px;
        width: 100%;
        border-radius: 8px;
        border: 1px solid #d6e1ec;
        background: #eef3f7;
        position: relative;
        z-index: 1;
    }
    .avatar-wrapper {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        overflow: hidden;
        border: 3px solid #dee2e6;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f8f9fa;
    }

    .avatar-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .project-card {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px;
        border-radius: 10px;
        border: 1px solid #dee2e6;
        cursor: pointer;
        transition: 0.25s ease;
        background: #fff;
    }

    #new_users .distributor-nature-field { min-width: 0; }
    #new_users .distributor-nature-field .select2-container { width: 100% !important; max-width: 100%; }
    #new_users .distributor-nature-field .select2-selection--single { min-height: 44px; height: auto; border-radius: 7px; }
    #new_users .distributor-nature-field .select2-selection__rendered { white-space: normal; overflow-wrap: anywhere; line-height: 1.5; padding: 10px 36px 10px 12px; }
    #new_users .distributor-nature-field .select2-selection__arrow { top: 50%; transform: translateY(-50%); }

    .project-card:hover {
        border-color: #0d6efd;
        background: #f5f9ff;
        transform: translateY(-1px);
    }

    .project-card input {
        margin-top: 5px;
        transform: scale(1.2);
    }

    .distributor-personnel-card {
        align-items: center;
        background: linear-gradient(135deg, #f8fbff, #ffffff);
        border: 1px solid #d6e4f2;
        border-radius: 12px;
        color: #102a43;
        cursor: pointer;
        display: flex;
        gap: 11px;
        margin: 10px 0 12px;
        min-height: 72px;
        padding: 11px 12px;
        transition: border-color .2s ease, box-shadow .2s ease, background .2s ease, transform .2s ease;
    }

    .distributor-personnel-card:hover {
        border-color: #77aee6;
        box-shadow: 0 7px 18px rgba(13, 110, 253, .09);
        transform: translateY(-1px);
    }

    .distributor-personnel-card input {
        height: 1px;
        opacity: 0;
        position: absolute;
        width: 1px;
    }

    .distributor-personnel-icon,
    .distributor-personnel-check {
        align-items: center;
        border-radius: 10px;
        display: inline-flex;
        flex: 0 0 auto;
        height: 38px;
        justify-content: center;
        width: 38px;
    }

    .distributor-personnel-icon { background: #e9f3ff; color: #0d6efd; font-size: 18px; }
    .distributor-personnel-check { background: #fff; border: 1px solid #c7d5e4; color: transparent; height: 22px; margin-left: auto; width: 22px; }
    .distributor-personnel-copy { min-width: 0; }
    .distributor-personnel-copy strong,
    .distributor-personnel-copy small { display: block; line-height: 1.25; }
    .distributor-personnel-copy strong { font-size: 13px; font-weight: 800; }
    .distributor-personnel-copy small { color: #64748b; font-size: 11px; margin-top: 3px; }
    .distributor-personnel-card:has(input:checked) { background: #eef6ff; border-color: #0d6efd; box-shadow: 0 0 0 3px rgba(13, 110, 253, .12); }
    .distributor-personnel-card:has(input:checked) .distributor-personnel-icon,
    .distributor-personnel-card:has(input:checked) .distributor-personnel-check { background: #0d6efd; border-color: #0d6efd; color: #fff; }
    .distributor-personnel-card:has(input:focus-visible) { outline: 3px solid rgba(13, 110, 253, .22); outline-offset: 2px; }

    @media (max-width: 575.98px) {
        #new_users .modal-dialog { margin: 8px; }
        #new_users .modal-footer { display: grid; gap: 8px; grid-template-columns: 1fr 1fr; }
        #new_users .modal-footer .btn { margin: 0; width: 100%; }
        .distributor-personnel-card { align-items: flex-start; min-height: 0; padding: 12px; }
        .distributor-personnel-icon { height: 34px; width: 34px; }
        .distributor-personnel-check { margin-top: 5px; }
        .distributor-personnel-copy strong { font-size: 12px; }
    }

    .warehouse-panel {
        border: 1px solid #d7e3f1;
        border-radius: 8px;
        background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
        padding: 16px;
        margin-top: 12px;
        box-shadow: 0 8px 20px rgba(33, 37, 41, 0.04);
    }

    .warehouse-options {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .warehouse-card {
        cursor: pointer;
        margin: 0;
    }

    .warehouse-card input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .warehouse-content {
        min-height: 78px;
        display: flex;
        align-items: center;
        gap: 12px;
        border: 1px solid #d8dee6;
        border-radius: 8px;
        background: #fff;
        padding: 12px;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }

    .warehouse-card:hover .warehouse-content {
        border-color: #5b9bd5;
        background: #f5faff;
    }

    .warehouse-card input:checked + .warehouse-content {
        border-color: #0d6efd;
        background: #eef6ff;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.12);
    }

    .approval-type-panel { border-color: #d9e6f7; background: linear-gradient(135deg, #f7fbff 0%, #fff 78%); }
    .approval-type-hint { display: inline-flex; align-items: center; gap: 6px; padding: 6px 9px; margin: -4px 0 12px; color: #475467; font-size: 12px; font-weight: 600; background: #fff; border: 1px solid #e4e7ec; border-radius: 6px; }
    .approval-type-hint i { color: #0d6efd; }
    .approval-type-panel.is-invalid { border-color: #dc3545; box-shadow: 0 0 0 3px rgba(220, 53, 69, .10); }
    .approval-type-feedback { margin-top: 10px; font-weight: 700; }
    .approval-type-card { display: block; height: 100%; }
    .approval-type-card .warehouse-content { min-height: 88px; height: 100%; padding: 14px; }
    .approval-type-card .warehouse-content::after { content: 'Select'; margin-left: auto; padding: 3px 7px; color: #667085; font-size: 10px; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; background: #f2f4f7; border-radius: 999px; }
    .approval-type-card input:checked + .warehouse-content::after { content: 'Selected'; color: #075985; background: #dff4ff; }
    .approval-type-card input:checked + .warehouse-content .warehouse-icon { color: #fff; background: #0d6efd; }
    .approval-type-card input:focus-visible + .warehouse-content { outline: 3px solid rgba(13, 110, 253, .22); outline-offset: 2px; }

    .warehouse-icon {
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

    .warehouse-content strong,
    .warehouse-content small {
        display: block;
        line-height: 1.25;
    }

    .warehouse-content small {
        color: #6c757d;
        margin-top: 2px;
    }

    .delivery-panel {
        border: 1px solid #d7e3f1;
        border-radius: 8px;
        background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
        padding: 16px;
        margin-top: 12px;
        box-shadow: 0 8px 20px rgba(33, 37, 41, 0.04);
    }

    .same-address-check {
        min-height: 34px;
        display: flex;
        align-items: center;
        gap: 6px;
        border-radius: 8px;
        background: #fff;
    }

    .delivery-address-box {
        min-height: 92px;
        resize: vertical;
    }

    .delivery-address-box[readonly] {
        background: #eef2f6;
        cursor: not-allowed;
    }

    .location-panel {
        border: 1px solid #d7e3f1;
        border-radius: 8px;
        background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
        padding: 16px;
        margin-bottom: 16px;
        box-shadow: 0 8px 20px rgba(33, 37, 41, 0.04);
    }

    .location-panel-header,
    .location-map-toolbar,
    .location-coordinate-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .location-panel-header {
        border-bottom: 1px solid #e5edf5;
        padding-bottom: 12px;
        margin-bottom: 14px;
    }

    .location-status {
        display: inline-flex;
        align-items: center;
        min-height: 28px;
        border-radius: 999px;
        background: #eef2f7;
        color: #52606d;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 10px;
        white-space: nowrap;
    }

    .location-status.is-locating {
        background: #fff7e6;
        color: #9a6500;
    }

    .location-status.is-ready {
        background: #eaf7ef;
        color: #16794c;
    }

    .location-status.is-warning {
        background: #fff0f0;
        color: #b42318;
    }

    .location-input-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .location-map-shell {
        border: 1px solid #e0e7ef;
        border-radius: 8px;
        background: #f8fafc;
        padding: 10px;
        position: relative;
    }

    .location-map-toolbar {
        min-height: 40px;
        margin-bottom: 8px;
    }

    .location-locate-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }

    .location-map-toolbar strong,
    .location-map-toolbar small {
        display: block;
        line-height: 1.25;
    }

    .location-map-toolbar small {
        color: #6c757d;
        margin-top: 2px;
    }

    .location-coordinate-bar {
        flex-wrap: wrap;
        border: 1px solid #e3e9f1;
        border-radius: 8px;
        background: #fff;
        color: #495057;
        font-size: 12px;
        margin-top: 8px;
        padding: 8px 10px;
    }

    .location-coordinate-bar span {
        white-space: nowrap;
    }

    .location-input-grid .select2-container--bootstrap-5 .select2-selection,
    .location-input-grid .select2-container--default .select2-selection {
        min-height: 38px;
        border-color: #ced4da;
    }

    .location-input-grid .select2-container--bootstrap-5.select2-container--focus .select2-selection,
    .location-input-grid .select2-container--default.select2-container--focus .select2-selection {
        border-color: #86b7fe;
        box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.12);
    }

    .location-input-grid .select2-container--disabled .select2-selection {
        background: #eef2f6;
        cursor: not-allowed;
    }

    .location-preview {
        background: #f8fafc;
        border-color: #d8e3ee;
        resize: vertical;
    }

    .select2-container {
        width: 100% !important;
    }

    .awarded-area-select .select2-container--bootstrap-5 .select2-selection--single,
    .awarded-area-select .select2-container--default .select2-selection--single {
        align-items: center;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
        display: flex;
        min-height: 42px;
    }

    .awarded-area-select .select2-container--bootstrap-5.select2-container--focus .select2-selection--single,
    .awarded-area-select .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.13);
    }

    .awarded-area-search-hint {
        color: #64748b;
        display: block;
        font-size: 11px;
        margin-top: 6px;
    }

    .awarded-area-search-dropdown .select2-search--dropdown {
        padding: 8px;
    }

    .awarded-area-search-dropdown .select2-search__field {
        border: 1px solid #bfdbfe;
        border-radius: 7px;
        min-height: 36px;
        outline: 0;
        padding: 6px 9px;
    }

    .awarded-area-search-dropdown .select2-search__field:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .sedp-panel {
        border: 1px solid #d7e3f1;
        border-radius: 8px;
        background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
        padding: 16px;
        margin-top: 12px;
        box-shadow: 0 8px 20px rgba(33, 37, 41, 0.04);
    }

    .sedp-panel-header,
    .sedp-center-toolbar {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .sedp-panel-header {
        border-bottom: 1px solid #e5edf5;
        margin-bottom: 12px;
        padding-bottom: 12px;
    }

    .sedp-panel-title {
        color: #0f172a;
        font-size: 15px;
        font-weight: 900;
    }

    .sedp-panel-header small {
        display: block;
        color: #64748b;
        margin-top: 2px;
    }

    .sedp-center-count {
        border-radius: 999px;
        background: #e0f2fe;
        color: #075985;
        font-size: 11px;
        font-weight: 900;
        padding: 5px 9px;
        white-space: nowrap;
    }

    .sedp-center-select + .select2-container .select2-selection--multiple {
        min-height: 46px;
        border-color: #d7e3f1;
        border-radius: 8px;
        padding: 4px 7px;
        box-shadow: 0 8px 18px rgba(15, 23, 42, .04);
    }

    .sedp-center-select + .select2-container.select2-container--focus .select2-selection--multiple {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .12);
    }

    .sedp-center-select + .select2-container .select2-selection__choice {
        border: 1px solid #bfdbfe;
        border-radius: 999px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 12px;
        font-weight: 800;
        padding: 4px 8px;
    }

    .sedp-center-select.is-invalid + .select2-container .select2-selection--multiple {
        border-color: #dc3545;
        box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.12);
    }

    .sedp-center-toolbar {
        align-items: center;
        margin-top: 9px;
    }

    .sedp-center-actions {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .sedp-center-toolbar .btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 900;
    }

    .sedp-center-feedback {
        display: none;
    }

    .sedp-center-feedback.is-visible {
        display: block;
    }

    @media (max-width: 575.98px) {
        .sedp-center-actions,
        .sedp-center-actions .btn {
            width: 100%;
        }

        .sedp-center-actions {
            flex-direction: column;
            align-items: stretch;
        }
    }

    .mobile-verify-shell {
        border: 1px solid #dce6f1;
        border-radius: 12px;
        background: linear-gradient(145deg, #fbfdff, #f5f9fe);
        padding: 10px;
        box-shadow: 0 8px 20px rgba(39, 82, 128, .05);
    }

    .mobile-verify-input {
        display: grid;
        grid-template-columns: 46px minmax(0, 1fr) auto;
        align-items: stretch;
        /* min-height: 46px; */
        overflow: hidden;
        border: 1px solid #bfd1e4;
        border-radius: 9px;
        background: #fff;
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .mobile-verify-input:focus-within {
        border-color: #0d6efd;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, .12);
    }

    .mobile-phone-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-right: 1px solid #d8e3ef;
        background: #eff6ff;
        color: #0d6efd;
        font-size: 17px;
    }

    .mobile-verify-input .form-control {
        min-width: 0;
        border: 0;
        border-radius: 0;
        box-shadow: none;
        font-weight: 700;
        letter-spacing: .02em;
        padding-inline: 14px;
    }

    .mobile-verify-input .form-control:focus {
        box-shadow: none;
    }

    .mobile-verify-input .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-width: 118px;
        border: 0;
        border-left: 1px solid rgba(255, 255, 255, .24);
        border-radius: 0;
        font-size: 13px;
        font-weight: 800;
        white-space: nowrap;
        padding: 0 16px;
    }

    .mobile-verify-hint {
        display: flex;
        align-items: center;
        gap: 6px;
        margin: 8px 2px 0;
        color: #6b7c93;
        font-size: 11px;
        line-height: 1.35;
    }

    .mobile-verify-hint i {
        color: #168854;
    }

    .mobile-otp-panel {
        margin-top: 8px;
        border-top: 1px dashed #d4dde8;
        padding-top: 8px;
    }

    .otp-code-input {
        max-width: 150px;
        font-weight: 700;
        letter-spacing: 0;
        text-align: center;
    }

    .mobile-otp-help,
    .mobile-verify-status {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: 6px;
        font-size: 12px;
        color: #6c757d;
    }

    .mobile-verify-status.is-success {
        color: #198754;
        font-weight: 700;
    }

    .mobile-verify-status.is-error {
        color: #dc3545;
        font-weight: 700;
    }

    .mobile-resend-link {
        font-size: 12px;
        text-decoration: none;
        white-space: nowrap;
    }

    @media (max-width: 575.98px) {
        .warehouse-options {
            grid-template-columns: 1fr;
        }

        .approval-type-card .warehouse-content { min-height: 76px; }

        .mobile-verify-input {
            display: grid;
            grid-template-columns: 42px 1fr;
            overflow: visible;
        }

        .mobile-phone-icon {
            border-radius: 8px 0 0 8px;
        }

        .mobile-verify-input .btn {
            grid-column: 1 / -1;
            min-height: 42px;
            border: 0;
            border-radius: 8px;
            margin-top: 8px;
        }

        .mobile-otp-panel .d-flex,
        .mobile-otp-help {
            align-items: stretch !important;
            flex-direction: column;
        }

        .otp-code-input {
            max-width: none;
        }

        .location-panel-header,
        .location-map-toolbar {
            align-items: flex-start;
            flex-direction: column;
        }

        #location_map {
            height: 340px;
        }
    }

</style>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function uploadImage(input) {
        const file = input.files[0];

        if (!file) return;

        // ✅ Validate file type
        if (!file.type.startsWith('image/')) {
            alert('Please upload a valid image file.');
            input.value = '';
            return;
        }

        // ✅ Validate file size (2MB)
        if (file.size > 2 * 1024 * 1024) {
            alert('Image must be less than 2MB.');
            input.value = '';
            return;
        }

        const reader = new FileReader();

        reader.onload = function (e) {
            document.getElementById('avatar').src = e.target.result;
        };

        reader.readAsDataURL(file);
    }

    document.addEventListener('DOMContentLoaded', function() {
        const BASE_URL = 'https://psgc.cloud/api';
        const birthdateInput = document.getElementById('birthdate');
        const ageInput = document.getElementById('age');
        const newUserForm = document.getElementById('newUserForm');
        const firstNameInput = document.getElementById('first_name');
        const lastNameInput = document.getElementById('last_name');
        const mothersNameInput = document.getElementById('mothers_name');
        const submitButton = newUserForm ? newUserForm.querySelector('button[type="submit"]') : null;
        const sameAsDeliveryAddressInput = document.getElementById('same_as_delivery_address');
        const deliveryAddressInput = document.getElementById('delivery_address');
        const contactInput = document.getElementById('contact_number');
        const sendMobileOtpBtn = document.getElementById('sendMobileOtpBtn');
        const resendMobileOtpBtn = document.getElementById('resendMobileOtpBtn');
        const verifyMobileOtpBtn = document.getElementById('verifyMobileOtpBtn');
        const mobileOtpInput = document.getElementById('mobile_otp');
        const mobileOtpPanel = document.getElementById('mobileOtpPanel');
        const mobileOtpStatus = document.getElementById('mobileOtpStatus');
        const mobileVerifyStatus = document.getElementById('mobileVerifyStatus');
        const locationMapStatus = document.getElementById('locationMapStatus');
        const refreshLocationMapBtn = document.getElementById('refreshLocationMapBtn');
        const roleSelect = document.getElementById('roleFilter2');
        const mfiTypeSelect = document.getElementById('mfi_type');
        const sedpCenterSelect = document.getElementById('sedp_center');
        const sedpCenterCount = document.getElementById('sedpCenterCount');
        const clearSedpCentersBtn = document.getElementById('clearSedpCenters');
        const selectAllSedpCentersBtn = document.getElementById('selectAllSedpCenters');
        
        let map, marker;
        let currentLat = 14.6507, currentLng = 121.0494;
        let currentRegionName = '';
        let currentRegionCode = '';
        let currentProvinceName = '';
        let currentCityName = '';
        let geocodeCache = {};
        let geocodeTimeout = null;
        let lastGeocodedAddressKey = '';
        let pendingLocationGeocode = false;
        // let mothersNameTimeout = null;
        // let hasDuplicateMothersName = false;
        let duplicateTimeout = null;
        let hasDuplicateUser = false;
        let mobileOtpVerified = false;
        let verifiedMobileNumber = '';
        let isSubmittingUser = false;
        let resendTimer = null;
        let select2LoadPromise = null;
        const allMfiCenters = sedpCenterSelect
            ? Array.from(sedpCenterSelect.options).map(function (option) {
                return { value: option.value, label: option.text, mfi: option.dataset.mfi || '' };
            })
            : [];
        const allOrganizationOptions = mfiTypeSelect ? Array.from(mfiTypeSelect.options).filter(option => option.value).map(option => ({value: option.value, label: option.text, cooperative: option.dataset.cooperative === '1'})) : [];
        let organizationOptionsRole = null;

        function ensureSelect2Loaded() {
            if (window.jQuery && $.fn && $.fn.select2) {
                return Promise.resolve();
            }

            if (select2LoadPromise) {
                return select2LoadPromise;
            }

            select2LoadPromise = new Promise(function (resolve, reject) {
                const script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js';
                script.onload = resolve;
                script.onerror = reject;
                document.head.appendChild(script);
            });

            return select2LoadPromise;
        }

        function initModalSelect2(parent = document) {
            if (!window.jQuery || !$.fn || !$.fn.select2) {
                return;
            }

            const $modal = $('#new_users');
            const $parent = $(parent);
            const $selects = $parent.is('select.select2')
                ? $parent
                : $parent.find('select.select2');

            $selects.each(function () {
                const $select = $(this);

                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.trigger('change.select2');
                    return;
                }

                const isMultiple = $select.prop('multiple');

                $select.select2({
                    width: '100%',
                    dropdownParent: $modal.length ? $modal : $(document.body),
                    placeholder: $select.data('placeholder') || 'Select Option',
                    allowClear: !isMultiple,
                    closeOnSelect: !isMultiple,
                    theme: $select.data('select2-theme') || 'bootstrap-5'
                });
            });
        }

        initModalSelect2(document.getElementById('new_users'));

        function ensureSedpCenterSelect2() {
            if (!sedpCenterSelect) return;

            ensureSelect2Loaded().then(function () {
                const $select = $(sedpCenterSelect);

                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.select2('destroy');
                }

                $select.select2({
                    width: '100%',
                    dropdownParent: $('#new_users'),
                    placeholder: $select.data('placeholder') || 'Search and select centers',
                    allowClear: false,
                    closeOnSelect: false,
                    theme: $select.data('select2-theme') || 'bootstrap-5'
                });

                $select.off('change.sedpCenters').on('change.sedpCenters', function () {
                    updateSedpCenterState();
                    validateSedpCenters(false);
                });

                $select.off('select2:open.sedpFocus').on('select2:open.sedpFocus', function () {
                    setTimeout(function () {
                        const search = document.querySelector('.select2-container--open .select2-search__field');
                        if (search) search.focus();
                    }, 0);
                });

                updateSedpCenterState();
            }).catch(function () {
                console.error('Select2 could not be loaded for MFI centers.');
            });
        }

        window.ensureSedpCenterSelect2 = ensureSedpCenterSelect2;

        function updateMfiCenters() {
            if (!sedpCenterSelect) return;
            const role = roleSelect ? roleSelect.value : '';
            if (mfiTypeSelect && organizationOptionsRole !== role) {
                const previous = mfiTypeSelect.value, isCooperative = role === 'Cooperative';
                mfiTypeSelect.textContent = '';
                mfiTypeSelect.add(new Option(isCooperative ? 'Select cooperative' : 'Select MFI or cooperative', ''));
                allOrganizationOptions.filter(option => !isCooperative || option.cooperative).forEach(option => mfiTypeSelect.add(new Option(option.label, option.value)));
                mfiTypeSelect.value = Array.from(mfiTypeSelect.options).some(option => option.value === previous) ? previous : '';
                $('#organizationTypeLabel').text(isCooperative ? 'Cooperative' : 'MFI / Cooperative');
                $('#organizationCoverageLabel').text(isCooperative ? 'Cooperative Coverage' : 'MFI Coverage');
                $(mfiTypeSelect).trigger('change.select2');
                organizationOptionsRole = role;
            }

            const selectedMfiType = mfiTypeSelect ? mfiTypeSelect.value : '';
            const selectedValues = selectedSedpCenters();
            const matchingCenters = allMfiCenters.filter(function (center) {
                return center.mfi === selectedMfiType;
            });
            const $select = $(sedpCenterSelect);

            if ($select.hasClass('select2-hidden-accessible')) {
                $select.select2('destroy');
            }

            sedpCenterSelect.innerHTML = '';
            matchingCenters.forEach(function (center) {
                const option = document.createElement('option');
                option.value = center.value;
                option.textContent = center.label;
                option.dataset.mfi = center.mfi;
                option.selected = selectedValues.includes(center.value);
                sedpCenterSelect.appendChild(option);
            });

            sedpCenterSelect.disabled = !selectedMfiType;
            setSedpCenterInvalid(false);
            ensureSedpCenterSelect2();
            updateSedpCenterState();
        }

        if (mfiTypeSelect && window.jQuery) {
            // Select2 dispatches its value changes through jQuery, so bind here
            // to ensure the Centers list refreshes for both mouse and keyboard use.
            $(mfiTypeSelect).off('change.mfiCenters').on('change.mfiCenters', updateMfiCenters);
        }
        window.updateMfiCenters = updateMfiCenters;

        function selectedSedpCenters() {
            return sedpCenterSelect ? ($(sedpCenterSelect).val() || []) : [];
        }

        function updateSedpCenterState() {
            const count = selectedSedpCenters().length;
            const total = sedpCenterSelect ? sedpCenterSelect.options.length : 0;

            if (sedpCenterCount) {
                sedpCenterCount.textContent = count + (count === 1 ? ' center selected' : ' centers selected');
            }

            if (clearSedpCentersBtn) {
                clearSedpCentersBtn.disabled = count === 0;
            }

            if (selectAllSedpCentersBtn) {
                selectAllSedpCentersBtn.disabled = total === 0 || count === total;
            }
        }

        function setSedpCenterInvalid(isInvalid) {
            if (!sedpCenterSelect) return;

            const feedback = document.querySelector('.sedp-center-feedback');

            sedpCenterSelect.classList.toggle('is-invalid', isInvalid);
            if (feedback) {
                feedback.classList.toggle('is-visible', isInvalid);
            }
        }

        function validateSedpCenters(shouldOpen) {
            const isSedp = roleSelect && ['MFI', 'Cooperative'].includes(roleSelect.value);
            const isInvalid = isSedp && selectedSedpCenters().length === 0;

            setSedpCenterInvalid(isInvalid);

            if (isInvalid && shouldOpen && window.jQuery && $.fn && $.fn.select2 && $(sedpCenterSelect).hasClass('select2-hidden-accessible')) {
                $(sedpCenterSelect).select2('open');
            }

            return !isInvalid;
        }

        if (clearSedpCentersBtn && sedpCenterSelect) {
            clearSedpCentersBtn.addEventListener('click', function () {
                $(sedpCenterSelect).val(null).trigger('change');
            });
        }

        if (selectAllSedpCentersBtn && sedpCenterSelect) {
            selectAllSedpCentersBtn.addEventListener('click', function () {
                const allCenters = Array.from(sedpCenterSelect.options).map(function (option) {
                    return option.value;
                });

                $(sedpCenterSelect).val(allCenters).trigger('change');
            });
        }

        updateSedpCenterState();

        function setLocationStatus(message, state) {
            if (!locationMapStatus) return;

            locationMapStatus.textContent = message || '';
            locationMapStatus.classList.remove('is-locating', 'is-ready', 'is-warning');

            if (state) {
                locationMapStatus.classList.add(state);
            }
        }

        function getCsrfToken() {
            const token = document.querySelector('meta[name="csrf-token"]');
            return token ? token.getAttribute('content') : '';
        }

        function getMobileNumber() {
            return contactInput ? contactInput.value.replace(/[^0-9]/g, '') : '';
        }

        function isValidMobileNumber(number) {
            return /^09[0-9]{9}$/.test(number);
        }

        function mobileNeedsVerification() {
            return getMobileNumber() !== '';
        }

        function isMobileVerificationReady() {
            const number = getMobileNumber();
            return !number || (mobileOtpVerified && verifiedMobileNumber === number);
        }

        function updateSubmitState() {
            if (!submitButton) return;

            submitButton.disabled = isSubmittingUser || hasDuplicateUser || !isMobileVerificationReady();
        }

        function setMobileStatus(message, type) {
            if (!mobileVerifyStatus) return;

            mobileVerifyStatus.textContent = message || '';
            mobileVerifyStatus.classList.remove('is-success', 'is-error');

            if (type) {
                mobileVerifyStatus.classList.add(type === 'success' ? 'is-success' : 'is-error');
            }
        }

        function setMobileOtpStatus(message) {
            if (mobileOtpStatus) {
                mobileOtpStatus.textContent = message || '';
            }
        }

        function setOtpLoading(isLoading, button, loadingText) {
            if (!button) return;

            if (isLoading) {
                button.dataset.originalText = button.textContent;
                button.textContent = loadingText;
                button.disabled = true;
            } else {
                button.textContent = button.dataset.originalText || button.textContent;
                button.disabled = false;
            }
        }

        function startResendCountdown(seconds) {
            let remaining = seconds || 60;

            clearInterval(resendTimer);

            if (!resendMobileOtpBtn) return;

            resendMobileOtpBtn.disabled = true;
            resendMobileOtpBtn.textContent = 'Resend in ' + remaining + 's';

            resendTimer = setInterval(function () {
                remaining -= 1;

                if (remaining <= 0) {
                    clearInterval(resendTimer);
                    resendMobileOtpBtn.disabled = false;
                    resendMobileOtpBtn.textContent = 'Resend';
                    return;
                }

                resendMobileOtpBtn.textContent = 'Resend in ' + remaining + 's';
            }, 1000);
        }

        function resetMobileVerification(message) {
            mobileOtpVerified = false;
            verifiedMobileNumber = '';
            clearInterval(resendTimer);
            setMobileOtpStatus(message || 'Send OTP to verify this mobile number.');
            if (resendMobileOtpBtn) {
                resendMobileOtpBtn.disabled = true;
                resendMobileOtpBtn.textContent = 'Resend';
            }

            if (mobileOtpInput) {
                mobileOtpInput.value = '';
                mobileOtpInput.removeAttribute('readonly');
            }

            if (mobileNeedsVerification()) {
                setMobileStatus(message || 'Send OTP to verify this mobile number.', 'error');
            } else {
                setMobileStatus('', null);
                if (mobileOtpPanel) {
                    mobileOtpPanel.hidden = true;
                }
            }

            updateSubmitState();
        }

        function handleOtpResponse(response) {
            return response.json().then(function (data) {
                if (!response.ok || data.success !== true) {
                    throw data;
                }

                return data;
            });
        }

        function sendMobileOtp() {
            const number = getMobileNumber();

            if (!isValidMobileNumber(number)) {
                setMobileStatus('Enter a valid 11-digit mobile number starting with 09.', 'error');
                if (contactInput) contactInput.focus();
                return;
            }

            resetMobileVerification('');
            setOtpLoading(true, sendMobileOtpBtn, 'Sending...');
            setOtpLoading(true, resendMobileOtpBtn, 'Sending...');

            fetch("{{ route('users.mobile-otp.send') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ contact_number: number })
            })
            .then(handleOtpResponse)
            .then(function (data) {
                if (mobileOtpPanel) {
                    mobileOtpPanel.hidden = false;
                }

                setMobileStatus(data.message || 'OTP sent successfully.', 'success');
                setMobileOtpStatus('Code expires in 5 minutes.');
                startResendCountdown(60);

                if (mobileOtpInput) {
                    mobileOtpInput.focus();
                }
            })
            .catch(function (error) {
                const message = error && error.message ? error.message : 'Unable to send OTP. Please try again.';
                setMobileStatus(message, 'error');

                if (error && error.retry_after) {
                    startResendCountdown(error.retry_after);
                }
            })
            .finally(function () {
                setOtpLoading(false, sendMobileOtpBtn, 'Sending...');

                if (!resendMobileOtpBtn || resendMobileOtpBtn.textContent.indexOf('Resend in') === -1) {
                    setOtpLoading(false, resendMobileOtpBtn, 'Sending...');
                }

                updateSubmitState();
            });
        }

        function verifyMobileOtp() {
            const number = getMobileNumber();
            const otp = mobileOtpInput ? mobileOtpInput.value.replace(/[^0-9]/g, '') : '';

            if (!isValidMobileNumber(number)) {
                setMobileStatus('Enter a valid mobile number before verifying.', 'error');
                return;
            }

            if (!/^[0-9]{6}$/.test(otp)) {
                setMobileStatus('Enter the 6-digit OTP.', 'error');
                if (mobileOtpInput) mobileOtpInput.focus();
                return;
            }

            setOtpLoading(true, verifyMobileOtpBtn, 'Checking...');

            fetch("{{ route('users.mobile-otp.verify') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    contact_number: number,
                    otp: otp
                })
            })
            .then(handleOtpResponse)
            .then(function (data) {
                mobileOtpVerified = true;
                verifiedMobileNumber = number;
                setMobileStatus(data.message || 'Mobile number verified.', 'success');
                setMobileOtpStatus('Verified. You can submit the form.');
                clearInterval(resendTimer);

                if (resendMobileOtpBtn) {
                    resendMobileOtpBtn.disabled = true;
                    resendMobileOtpBtn.textContent = 'Verified';
                }

                if (mobileOtpInput) {
                    mobileOtpInput.setAttribute('readonly', 'readonly');
                }
            })
            .catch(function (error) {
                const message = error && error.message ? error.message : 'OTP verification failed.';
                mobileOtpVerified = false;
                verifiedMobileNumber = '';
                setMobileStatus(message, 'error');
            })
            .finally(function () {
                setOtpLoading(false, verifyMobileOtpBtn, 'Checking...');
                updateSubmitState();
            });
        }

        window.toggleContactRequired = function () {
            const facebookInput = document.getElementById('facebook');
            const contactRequiredMark = document.getElementById('contactRequiredMark');
            const facebookRequiredMark = document.getElementById('facebookRequiredMark');

            if (!contactInput || !facebookInput) return;

            if (roleSelect && ['Admin', 'MFI', 'Cooperative'].includes(roleSelect.value)) {
                setDuplicateValidation(false);
            }

            const hasContact = contactInput.value.trim() !== '';
            const hasFacebook = facebookInput.value.trim() !== '';

            contactInput.required = !hasFacebook;
            facebookInput.required = !hasContact;

            if (contactRequiredMark) {
                contactRequiredMark.style.display = contactInput.required ? 'inline' : 'none';
            }

            if (facebookRequiredMark) {
                facebookRequiredMark.style.display = facebookInput.required ? 'inline' : 'none';
            }

            updateSubmitState();
        };

        function calculateAge(birthdate) {
            if (!birthdate) return '';

            const today = new Date();
            const birthDate = new Date(birthdate);

            if (birthDate > today) return '';

            let age = today.getFullYear() - birthDate.getFullYear();
            const monthDifference = today.getMonth() - birthDate.getMonth();

            if (
                monthDifference < 0 ||
                (monthDifference === 0 && today.getDate() < birthDate.getDate())
            ) {
                age--;
            }

            return age;
        }

        if (birthdateInput && ageInput) {
            birthdateInput.max = new Date().toISOString().split('T')[0];

            birthdateInput.addEventListener('change', function () {
                ageInput.value = calculateAge(this.value);
            });
        }

        function setDuplicateValidation(isDuplicate) {

            hasDuplicateUser = isDuplicate;

            [firstNameInput, lastNameInput, mothersNameInput].forEach(input => {
                input.classList.toggle('is-invalid', isDuplicate);
            });

            if (submitButton) {
                updateSubmitState();
            }
        }

        function checkDuplicateUser() {

            const first_name = firstNameInput.value.trim();
            const last_name = lastNameInput.value.trim();
            const mothers_name = mothersNameInput.value.trim();

            if (['Admin', 'MFI', 'Cooperative'].includes(roleSelect.value) || !first_name || !last_name || !mothers_name) {
                setDuplicateValidation(false);
                return;
            }

            fetch("{{ route('check.user.duplicate') }}", {

                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },

                body: JSON.stringify({
                    first_name,
                    last_name,
                    mothers_name
                })

            })
            .then(response => response.json())
            .then(data => {
                // Ignore an old partner lookup after the role or name has changed.
                if (['Admin', 'MFI', 'Cooperative'].includes(roleSelect.value)
                    || firstNameInput.value.trim() !== first_name
                    || lastNameInput.value.trim() !== last_name
                    || mothersNameInput.value.trim() !== mothers_name) return;
                setDuplicateValidation(data.exists === true);

            })
            .catch(error => {

                console.error('Duplicate check error:', error);

            });
        }
        [firstNameInput, lastNameInput, mothersNameInput].forEach(input => {

            input.addEventListener('input', function () {

                clearTimeout(duplicateTimeout);

                duplicateTimeout = setTimeout(() => {

                    checkDuplicateUser();

                }, 500);

            });

        });
        function showNewUserErrors(messages) {
            const panel = document.getElementById('newUserErrors');
            const list = document.getElementById('newUserErrorList');
            list.textContent = '';
            messages.forEach(function (message) {
                const item = document.createElement('li');
                item.textContent = message;
                list.appendChild(item);
            });
            panel.hidden = false;
            panel.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            panel.focus({ preventScroll: true });
        }

        async function submitNewUser() {
            if (isSubmittingUser) return;
            const originalLabel = submitButton.textContent;
            isSubmittingUser = true;
            submitButton.textContent = 'Creating user...';
            updateSubmitState();
            newUserForm.setAttribute('aria-busy', 'true');
            document.getElementById('newUserErrors').hidden = true;

            try {
                const response = await fetch(newUserForm.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrfToken() },
                    body: new FormData(newUserForm)
                });
                const data = (response.headers.get('content-type') || '').includes('application/json')
                    ? await response.json() : {};

                if (response.ok && data.success === true && data.redirect) {
                    window.location.assign(data.redirect);
                    return;
                }

                if (response.status === 422 && data.errors) {
                    const messages = Object.keys(data.errors).reduce(function (all, field) {
                        return all.concat(data.errors[field]);
                    }, []);
                    if (data.errors.contact_number) {
                        resetMobileVerification(data.errors.contact_number[0]);
                    }
                    if (data.errors.sedp_center) {
                        setSedpCenterInvalid(true);
                    }
                    showNewUserErrors(messages);
                } else if (response.status === 403) {
                    showNewUserErrors(['You do not have permission to create users. Ask an administrator to enable Users > Add access.']);
                } else {
                    showNewUserErrors([response.status === 419 || response.status === 401
                        ? 'Your session has expired. Refresh the page, sign in if needed, and try again.'
                        : 'Unable to create the user. Please try again. If the problem continues, contact your administrator.']);
                }
            } catch (error) {
                showNewUserErrors(['Unable to confirm the save. Check your connection and the user list before trying again.']);
            } finally {
                isSubmittingUser = false;
                submitButton.textContent = originalLabel;
                newUserForm.removeAttribute('aria-busy');
                updateSubmitState();
            }
        }

        if (newUserForm) {

            newUserForm.addEventListener('submit', function (event) {

                if (hasDuplicateUser) {

                    event.preventDefault();

                    firstNameInput.focus();

                    return;
                }

                if (!isMobileVerificationReady()) {
                    event.preventDefault();
                    setMobileStatus('Please verify the mobile number before submitting.', 'error');

                    if (contactInput) {
                        contactInput.focus();
                    }

                    return;
                }

                if (!validateSedpCenters(true)) {
                    event.preventDefault();
                    return;
                }

                syncDeliveryAddress();

                if (roleSelect && ['MFI', 'Cooperative', 'Provincial Distributor', 'Area Distributor'].includes(roleSelect.value)) {
                    event.preventDefault();
                    submitNewUser();
                    return;
                }

                if (typeof show === 'function') {
                    show();
                }

            });

        }

        if (contactInput) {
            contactInput.addEventListener('input', function () {
                const number = getMobileNumber();

                if (mobileOtpInput) {
                    mobileOtpInput.removeAttribute('readonly');
                }

                if (!number) {
                    resetMobileVerification('');
                } else if (verifiedMobileNumber !== number) {
                    resetMobileVerification('Send OTP to verify this mobile number.');
                } else {
                    updateSubmitState();
                }
            });
        }

        if (mobileOtpInput) {
            mobileOtpInput.addEventListener('input', function () {
                this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
            });
        }

        if (sendMobileOtpBtn) {
            sendMobileOtpBtn.addEventListener('click', sendMobileOtp);
        }

        if (resendMobileOtpBtn) {
            resendMobileOtpBtn.addEventListener('click', sendMobileOtp);
        }

        if (verifyMobileOtpBtn) {
            verifyMobileOtpBtn.addEventListener('click', verifyMobileOtp);
        }

        updateSubmitState();

        // function setMothersNameValidation(isDuplicate) {
        //     hasDuplicateMothersName = isDuplicate;

        //     if (!mothersNameInput) return;

        //     mothersNameInput.classList.toggle('is-invalid', isDuplicate);

        //     if (submitButton) {
        //         submitButton.disabled = isDuplicate;
        //     }
        // }

        // function checkMothersName() {
        //     if (!mothersNameInput) return;

        //     const mothersName = mothersNameInput.value.trim();

        //     if (!mothersName) {
        //         setMothersNameValidation(false);
        //         return;
        //     }

        //     fetch("{{ route('check.mothers.name') }}", {
        //         method: 'POST',
        //         headers: {
        //             'Content-Type': 'application/json',
        //             'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        //             'Accept': 'application/json'
        //         },
        //         body: JSON.stringify({
        //             mothers_name: mothersName
        //         })
        //     })
        //     .then(response => response.json())
        //     .then(data => {
        //         setMothersNameValidation(data.exists === true);
        //     })
        //     .catch(error => {
        //         console.error('Mother name check error:', error);
        //     });
        // }

        // if (mothersNameInput) {
        //     mothersNameInput.addEventListener('input', function () {
        //         clearTimeout(mothersNameTimeout);
        //         mothersNameTimeout = setTimeout(checkMothersName, 400);
        //     });
        // }

        // if (newUserForm) {
        //     newUserForm.addEventListener('submit', function (event) {
        //         if (hasDuplicateMothersName) {
        //             event.preventDefault();
        //             mothersNameInput.focus();
        //             return;
        //         }

        //         if (typeof show === 'function') {
        //             show();
        //         }
        //     });
        // }

        toggleContactRequired();

        if (roleSelect && ['MFI', 'Cooperative'].includes(roleSelect.value)) {
            updateMfiCenters();
        }

        @if($restoreMfiForm && $errors->any())
            $(function () {
                $('#new_users').modal('show');
            });
        @endif

        function initMap() {
            map = L.map('location_map', {
                center: [currentLat, currentLng],
                zoom: 13
            });

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(map);

            marker = L.marker([currentLat, currentLng], {
                draggable: true
            }).addTo(map);

            // 🔥 Fix rendering issue
            setTimeout(() => {
                map.invalidateSize();
                if (pendingLocationGeocode) {
                    pendingLocationGeocode = false;
                    scheduleLocationGeocode(true);
                }
            }, 200);

            updateCoordinates(currentLat, currentLng);

            marker.on('dragend', function (e) {
                const position = marker.getLatLng();
                updateCoordinates(position.lat, position.lng);
            });

            map.on('click', function (e) {
                marker.setLatLng(e.latlng);
                updateCoordinates(e.latlng.lat, e.latlng.lng);
            });
        }

        // function updateCoordinates(lat, lng) {
        //     currentLat = lat;
        //     currentLng = lng;
        //     document.getElementById('display_lat').textContent = lat.toFixed(6);
        //     document.getElementById('display_lng').textContent = lng.toFixed(6);
        //     document.getElementById('hidden_latitude').value = lat.toFixed(6);
        //     document.getElementById('hidden_longitude').value = lng.toFixed(6);
        //     updateFullAddress();
        //     fetchZipCode(lat, lng);
        // }

        function updateCoordinates(lat, lng) {
            currentLat = lat;
            currentLng = lng;

            document.getElementById('display_lat').textContent = lat.toFixed(6);
            document.getElementById('display_lng').textContent = lng.toFixed(6);

            document.getElementById('hidden_latitude').value = lat.toFixed(6);
            document.getElementById('hidden_longitude').value = lng.toFixed(6);

            updateFullAddress();
            updateZipCode(lat, lng);
        }

        function getSelectedText(selectId) {
            const el = document.getElementById(selectId);

            if (!el || el.selectedIndex === -1) return '';

            const text = el.options[el.selectedIndex].text.trim();

            // 🚫 ignore placeholders
            if (
                text.includes('Select') ||
                text.includes('Loading') ||
                text.includes('Error')
            ) {
                return '';
            }

            return text;
        }

        function getSelectedCode(selectElement) {
            const selectedOption = selectElement.options[selectElement.selectedIndex];

            return selectedOption ? (selectedOption.getAttribute('data-code') || selectElement.value) : '';
        }

        function refreshSelect2Element(selectElement) {
            if (!selectElement) {
                return;
            }

            const $select = $(selectElement);

            if (!$select.hasClass('select2')) {
                return;
            }

            if ($.fn.select2 && !$select.data('select2')) {
                initModalSelect2(selectElement);
            }

            $select.trigger('change.select2');
        }

        function syncDeliveryAddress() {
            if (!sameAsDeliveryAddressInput || !deliveryAddressInput || !sameAsDeliveryAddressInput.checked) {
                return;
            }

            deliveryAddressInput.value = document.getElementById('location_hidden').value;
        }

        function updateFullAddress() {
            const street = document.getElementById('street_address').value.trim();
            const barangay = getSelectedText('location_barangay');
            const city = getSelectedText('location_city');
            const province = getSelectedText('location_province');
            const region = getSelectedText('location_region');
            const zipcode = document.getElementById('location_zipcode').value.trim(); // ✅ ADD THIS

            let parts = [];

            if (street) parts.push(street);
            if (barangay) parts.push(barangay);
            if (city) parts.push(city);

            // NCR logic
            const isNCR =
                region &&
                (region.toLowerCase().includes('ncr') ||
                region.toLowerCase().includes('national capital'));

            if (isNCR) {
                parts.push('Metro Manila');
            } else if (province) {
                parts.push(province);
            }

            // ✅ ADD ZIP CODE HERE (after province)
            if (zipcode) {
                parts.push(zipcode);
            }

            if (region) parts.push(region);

            const fullAddress = parts.join(', ');

            document.getElementById('full_address_preview').value = fullAddress;
            document.getElementById('location_hidden').value = fullAddress;
            syncDeliveryAddress();
        }

        if (sameAsDeliveryAddressInput && deliveryAddressInput) {
            sameAsDeliveryAddressInput.addEventListener('change', function () {
                deliveryAddressInput.readOnly = this.checked;
                syncDeliveryAddress();

                if (!this.checked) {
                    deliveryAddressInput.focus();
                }
            });
        }

        function showMapLoading() {
            const mapContainer = document.getElementById('location_map');
            let loadingDiv = document.getElementById('map-loading-overlay');
            
            if (!loadingDiv) {
                loadingDiv = document.createElement('div');
                loadingDiv.id = 'map-loading-overlay';
                loadingDiv.innerHTML = `
                    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); 
                                background: rgba(255,255,255,0.95); padding: 20px; border-radius: 8px; 
                                box-shadow: 0 2px 10px rgba(0,0,0,0.2); z-index: 1000; text-align: center;">
                        <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                            <span class="sr-only">Loading...</span>
                        </div>
                        <div class="mt-2" style="font-size: 14px; color: #495057;">
                            <strong>Locating address...</strong>
                        </div>
                    </div>
                `;
                loadingDiv.style.cssText = 'position: absolute; top: 0; left: 0; right: 0; bottom: 0; z-index: 999;';
                mapContainer.appendChild(loadingDiv);
            }
            loadingDiv.style.display = 'block';
        }

        function hideMapLoading() {
            const loadingDiv = document.getElementById('map-loading-overlay');
            if (loadingDiv) {
                loadingDiv.style.display = 'none';
            }
        }

        function getLocationParts() {
            return {
                street: document.getElementById('street_address').value.trim(),
                barangay: getSelectedText('location_barangay'),
                city: getSelectedText('location_city'),
                province: getSelectedText('location_province'),
                region: getSelectedText('location_region'),
                fullAddress: document.getElementById('location_hidden').value.trim()
            };
        }

        function hasCompleteLocationDetails(parts) {
            const provinceIsReady = parts.province || (
                parts.region &&
                (
                    parts.region.toLowerCase().includes('ncr') ||
                    parts.region.toLowerCase().includes('national capital')
                )
            );

            return Boolean(parts.street && parts.barangay && parts.city && provinceIsReady);
        }

        function getLocationAddressKey(parts) {
            return [
                parts.street,
                parts.barangay,
                parts.city,
                parts.province,
                parts.region
            ].map(function (part) {
                return (part || '').trim().toLowerCase();
            }).join('|');
        }

        function scheduleLocationGeocode(force) {
            updateFullAddress();
            const parts = getLocationParts();

            if (!hasCompleteLocationDetails(parts)) {
                clearTimeout(geocodeTimeout);
                pendingLocationGeocode = false;
                lastGeocodedAddressKey = '';
                setLocationStatus('Waiting for complete address', '');
                return;
            }

            const addressKey = getLocationAddressKey(parts);

            if (!force && addressKey === lastGeocodedAddressKey) {
                return;
            }

            clearTimeout(geocodeTimeout);

            if (!map || !marker) {
                pendingLocationGeocode = true;
                lastGeocodedAddressKey = '';
                setLocationStatus('Map is loading...', 'is-locating');
                return;
            }

            setLocationStatus('Locating address...', 'is-locating');

            geocodeTimeout = setTimeout(function () {
                lastGeocodedAddressKey = addressKey;
                geocodeAddress(parts);
            }, force ? 0 : 650);
        }

        async function geocodeAddress(parts) {
            if (!map || !marker) {
                pendingLocationGeocode = true;
                lastGeocodedAddressKey = '';
                setLocationStatus('Map is loading...', 'is-locating');
                return;
            }

            const street = parts.street || '';
            const barangay = parts.barangay || '';
            const city = parts.city || '';
            const province = parts.province || '';
            const region = parts.region || '';
            const fullAddress = parts.fullAddress || '';
            const cacheKey = `${street}|${barangay}|${city}|${province}|${region}`;
            
            if (geocodeCache[cacheKey]) {
                const cached = geocodeCache[cacheKey];
                map.setView([cached.lat, cached.lng], 16);
                marker.setLatLng([cached.lat, cached.lng]);
                updateCoordinates(cached.lat, cached.lng);
                setLocationStatus('Pin updated', 'is-ready');
                return;
            }

            showMapLoading();
            
            try {
                const geocodeUrl = "{{ route('geocode.location') }}";
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                
                if (!csrfToken) {
                    console.error('CSRF token not found');
                    throw new Error('CSRF token missing');
                }

                const response = await fetch(geocodeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        street: street,
                        barangay: barangay,
                        city: city,
                        province: province,
                        region: region,
                        full_address: fullAddress
                    })
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                
                if (data.success) {
                    const lat = parseFloat(data.lat);
                    const lng = parseFloat(data.lng);
                    
                    geocodeCache[cacheKey] = { lat, lng };
                    
                    map.setView([lat, lng], 16);
                    marker.setLatLng([lat, lng]);
                    updateCoordinates(lat, lng);
                    setLocationStatus('Pin updated', 'is-ready');
                } else {
                    console.log('Barangay not found, using city coordinates');
                    updateMapForCity(city);
                    setLocationStatus('Using city estimate', 'is-warning');
                }
            } catch (error) {
                console.error('Geocoding error:', error);
                updateMapForCity(city);
                setLocationStatus('Using city estimate', 'is-warning');
            } finally {
                hideMapLoading();
            }
        }

        async function loadRegions() {
            try {
                const regionSelect = document.getElementById('location_region');

                if (regionSelect && regionSelect.options.length > 1) {
                    refreshSelect2Element(regionSelect);
                    return;
                }

                const response = await fetch(`${BASE_URL}/regions`);
                const regions = await response.json();
                
                regionSelect.innerHTML = '<option value="">-- Select Region --</option>';
                
                // regions.forEach(region => {
                //     const option = document.createElement('option');
                //     option.value = region.code;
                //     option.textContent = region.name;
                //     regionSelect.appendChild(option);
                // });

                regions.forEach(region => {
                    const option = document.createElement('option');
                    option.value = region.name; // save region name instead of code
                    option.setAttribute('data-code', region.code); // keep code for API usage
                    option.textContent = region.name;
                    regionSelect.appendChild(option);
                });
                refreshSelect2Element(regionSelect);
            } catch (error) {
                console.error('Error loading regions:', error);
                alert('Failed to load regions. Please refresh the page.');
            }
        }

        function isNCR(regionCode, regionName) {
        return regionCode.startsWith('13') || 
                regionName.toLowerCase().includes('ncr') ||
                regionName.toLowerCase().includes('national capital');
        }


        document.getElementById('location_region').addEventListener('change', async function() {
            const regionCode = getSelectedCode(this);
            currentRegionCode = regionCode;
            currentRegionName = this.options[this.selectedIndex]?.text || '';

            const provinceSelect = document.getElementById('location_province');
            const citySelect = document.getElementById('location_city');
            const barangaySelect = document.getElementById('location_barangay');

            document.getElementById('location_zipcode').value = '';
            citySelect.innerHTML = '<option value="">-- Select City First --</option>';
            barangaySelect.innerHTML = '<option value="">-- Select City First --</option>';
            citySelect.disabled = true;
            barangaySelect.disabled = true;
            refreshSelect2Element(citySelect);
            refreshSelect2Element(barangaySelect);

            if (regionCode) {

                if (isNCR(regionCode, currentRegionName)) {

                    provinceSelect.innerHTML = '<option value="NCR" selected>Metro Manila</option>';
                    provinceSelect.disabled = true;
                    currentProvinceName = 'Metro Manila';
                    refreshSelect2Element(provinceSelect);

                    scheduleLocationGeocode(false);

                    await loadNCRCities(regionCode);

                } else {

                    provinceSelect.innerHTML = '<option value="">-- Select Province --</option>';
                    provinceSelect.disabled = false;
                    refreshSelect2Element(provinceSelect);

                    try {
                        provinceSelect.innerHTML = '<option value="">Loading...</option>';
                        refreshSelect2Element(provinceSelect);

                        const response = await fetch(`${BASE_URL}/regions/${regionCode}/provinces`);
                        const provinces = await response.json();

                        provinceSelect.innerHTML = '<option value="">-- Select Province --</option>';

                        provinces.forEach(province => {
                            const option = document.createElement('option');
                            // option.value = province.code;
                            option.value = province.name; 
                            option.setAttribute('data-code', province.code);
                            option.textContent = province.name;
                            provinceSelect.appendChild(option);
                        });
                        refreshSelect2Element(provinceSelect);

                    } catch (error) {
                        console.error('Error loading provinces:', error);
                        provinceSelect.innerHTML = '<option value="">-- Error loading --</option>';
                        refreshSelect2Element(provinceSelect);
                    }
                }

            } else {
                provinceSelect.innerHTML = '<option value="">-- Select Region First --</option>';
                provinceSelect.disabled = true;
                refreshSelect2Element(provinceSelect);
            }

            scheduleLocationGeocode(false);
        });

        async function loadNCRCities(regionCode) {
            const citySelect = document.getElementById('location_city');
            
            try {
                citySelect.innerHTML = '<option value="">Loading...</option>';
                refreshSelect2Element(citySelect);
                
                const response = await fetch(`${BASE_URL}/regions/${regionCode}/cities-municipalities`);
                const cities = await response.json();
                
                cities.sort((a, b) => a.name.localeCompare(b.name));
                
                citySelect.innerHTML = '<option value="">-- Select City --</option>';
                citySelect.disabled = false;
                
                cities.forEach(city => {
                    const option = document.createElement('option');
                    // option.value = city.code;
                    option.value = city.name; 
                    option.setAttribute('data-code', city.code);
                    option.textContent = city.name;
                    citySelect.appendChild(option);
                });
                refreshSelect2Element(citySelect);
                
            } catch (error) {
                console.error('Error loading NCR cities:', error);
                citySelect.innerHTML = '<option value="">-- Error loading --</option>';
                refreshSelect2Element(citySelect);
                alert('Failed to load cities.');
            }
        }

        document.getElementById('location_province').addEventListener('change', async function() {
            const provinceCode = getSelectedCode(this);
            currentProvinceName = this.options[this.selectedIndex]?.text || '';
            
            const citySelect = document.getElementById('location_city');
            const barangaySelect = document.getElementById('location_barangay');

            document.getElementById('location_zipcode').value = '';
            citySelect.innerHTML = '<option value="">-- Select City --</option>';
            barangaySelect.innerHTML = '<option value="">-- Select City First --</option>';
            barangaySelect.disabled = true;
            refreshSelect2Element(citySelect);
            refreshSelect2Element(barangaySelect);

            if (provinceCode && provinceCode !== 'NCR') {
                try {
                    citySelect.innerHTML = '<option value="">Loading...</option>';
                    refreshSelect2Element(citySelect);
                    
                    const [citiesResponse, municipalitiesResponse] = await Promise.all([
                        fetch(`${BASE_URL}/provinces/${provinceCode}/cities`),
                        fetch(`${BASE_URL}/provinces/${provinceCode}/municipalities`)
                    ]);
                    
                    const cities = await citiesResponse.json();
                    const municipalities = await municipalitiesResponse.json();
                    
                    const allCities = [...cities, ...municipalities].sort((a, b) => 
                        a.name.localeCompare(b.name)
                    );
                    
                    citySelect.innerHTML = '<option value="">-- Select City --</option>';
                    citySelect.disabled = false;
                    
                    allCities.forEach(city => {
                        const option = document.createElement('option');
                        // option.value = city.code;
                        option.value = city.name; 
                        option.setAttribute('data-code', city.code);
                        option.textContent = city.name;
                        citySelect.appendChild(option);
                    });
                    refreshSelect2Element(citySelect);
                } catch (error) {
                    console.error('Error loading cities:', error);
                    citySelect.innerHTML = '<option value="">-- Error loading --</option>';
                    refreshSelect2Element(citySelect);
                    alert('Failed to load cities. Please try again.');
                }
            } else {
                citySelect.disabled = true;
                refreshSelect2Element(citySelect);
            }
            scheduleLocationGeocode(false);
        });

        document.getElementById('location_city').addEventListener('change', async function() {
            const cityCode = getSelectedCode(this);
            currentCityName = this.options[this.selectedIndex]?.text || '';
            
            const barangaySelect = document.getElementById('location_barangay');

            document.getElementById('location_zipcode').value = '';
            barangaySelect.innerHTML = '<option value="">-- Select Barangay --</option>';
            refreshSelect2Element(barangaySelect);

            if (cityCode) {
                try {
                    barangaySelect.innerHTML = '<option value="">Loading...</option>';
                    barangaySelect.disabled = false;
                    refreshSelect2Element(barangaySelect);
                    
                    const response = await fetch(`${BASE_URL}/cities-municipalities/${cityCode}/barangays`);
                    const barangays = await response.json();
                    
                    barangays.sort((a, b) => a.name.localeCompare(b.name));
                    
                    barangaySelect.innerHTML = '<option value="">-- Select Barangay --</option>';
                    
                    barangays.forEach(barangay => {
                        const option = document.createElement('option');
                        // option.value = barangay.code;
                        option.value = barangay.name; 
                        option.setAttribute('data-code', barangay.code);
                        option.textContent = barangay.name;
                        barangaySelect.appendChild(option);
                    });
                    refreshSelect2Element(barangaySelect);
                    
                    updateMapForCity(currentCityName);
                    
                } catch (error) {
                    console.error('Error loading barangays:', error);
                    barangaySelect.innerHTML = '<option value="">-- Error loading --</option>';
                    refreshSelect2Element(barangaySelect);
                    alert('Failed to load barangays. Please try again.');
                }
            } else {
                barangaySelect.disabled = true;
                refreshSelect2Element(barangaySelect);
            }
            scheduleLocationGeocode(false);
        });

        // async function fetchZipCode(lat, lng) {
        //     const zipInput = document.getElementById('location_zipcode');

        //     if (!lat || !lng) {
        //         zipInput.value = '';
        //         return;
        //     }

        //     try {
        //         const response = await fetch("{{ route('get.zipcode') }}", {
        //             method: "POST",
        //             headers: {
        //                 "Content-Type": "application/json",
        //                 "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        //             },
        //             body: JSON.stringify({
        //                 latitude: lat,
        //                 longitude: lng
        //             })
        //         });

        //         const data = await response.json();

        //         console.log("ZIP RESPONSE:", data);

        //         zipInput.value = data.zipcode ?? '';

        //     } catch (error) {
        //         console.error('ZIP error:', error);
        //         zipInput.value = '';
        //     }
        // }
        let zipTimeout = null;

        function updateZipCode(lat, lng) {
            if (!lat || !lng) return;

            clearTimeout(zipTimeout);

            zipTimeout = setTimeout(() => {
                fetch("{{ route('get.zipcode') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ latitude: lat, longitude: lng })
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('location_zipcode').value = data.zipcode ?? '';
                    updateFullAddress();
                })
                .catch(err => {
                    console.error("Zip error:", err);
                    document.getElementById('location_zipcode').value = '';
                    updateFullAddress();
                });

            }, 300);
        }
        
        document.getElementById('location_barangay').addEventListener('change', function () {
            document.getElementById('location_zipcode').value = '';
            scheduleLocationGeocode(true);
        });

        document.getElementById('street_address').addEventListener('input', function () {
            scheduleLocationGeocode(false);
        });

        if (refreshLocationMapBtn) {
            refreshLocationMapBtn.addEventListener('click', function () {
                scheduleLocationGeocode(true);
            });
        }

        function updateMapForCity(city) {
            if (!map || !marker) {
                return;
            }

            const cityCoordinates = {
                'Manila': [14.5995, 120.9842],
                'Quezon City': [14.6760, 121.0437],
                'Makati': [14.5547, 121.0244],
                'Pasig': [14.5764, 121.0851],
                'Taguig': [14.5176, 121.0509],
                'Caloocan': [14.6507, 120.9820],
                'Pasay': [14.5378, 121.0014],
                'Mandaluyong': [14.5794, 121.0359],
                'San Juan': [14.6019, 121.0355],
                'Marikina': [14.6507, 121.1029],
                'Valenzuela': [14.6938, 120.9830],
                'Las Piñas': [14.4454, 120.9830],
                'Parañaque': [14.4793, 121.0198],
                'Muntinlupa': [14.4083, 121.0416],
                'Malabon': [14.6625, 120.9570],
                'Navotas': [14.6674, 120.9402],
                'Pateros': [14.5437, 121.0685],
                
                'Angeles City': [15.1450, 120.5887],
                'Olongapo': [14.8294, 120.2828],
                'San Fernando': [15.0285, 120.6898],
                'Mabalacat': [15.2167, 120.5714],
                'Tarlac City': [15.4754, 120.5964],
                'Balanga': [14.6760, 120.5368],
                
                'Antipolo': [14.5860, 121.1756],
                'Tagaytay': [14.1090, 120.9610],
                'Bacoor': [14.4590, 120.9390],
                'Calamba': [14.2118, 121.1653],
                'Santa Rosa': [14.3123, 121.1114],
                'Batangas City': [13.7565, 121.0583],
                'Lipa': [13.9411, 121.1624],
                'Lucena': [13.9372, 121.6175],
                
                'Cebu City': [10.3157, 123.8854],
                'Mandaue City': [10.3237, 123.9223],
                'Lapu-Lapu City': [10.3103, 123.9494],
                'Bacolod': [10.6560, 122.9500],
                'Iloilo City': [10.7202, 122.5621],
                'Tacloban': [11.2443, 125.0038],
                'Dumaguete': [9.3068, 123.3054],
                
                'Davao City': [7.1907, 125.4553],
                'Cagayan de Oro': [8.4542, 124.6319],
                'Zamboanga City': [6.9214, 122.0790],
                'General Santos': [6.1164, 125.1716],
                'Butuan': [8.9475, 125.5406],
                'Iligan': [8.2280, 124.2452],
                'Cotabato City': [7.2231, 124.2452],
                
                'Baguio': [16.4023, 120.5960],
                'Dagupan': [16.0433, 120.3333],
                'Laoag': [18.1984, 120.5931],
                'Vigan': [17.5747, 120.3869],
                'Santiago': [16.6879, 121.5468],
                'Tuguegarao': [17.6132, 121.7270]
            };
            
            if (cityCoordinates[city]) {
                const coords = cityCoordinates[city];
                map.setView(coords, 14);
                marker.setLatLng(coords);
                updateCoordinates(coords[0], coords[1]);
            }
        }

        $('#new_users').on('shown.bs.modal', function () {
            initModalSelect2(this);
            if (roleSelect && ['MFI', 'Cooperative'].includes(roleSelect.value)) {
                ensureSedpCenterSelect2();
            }
            loadRegions();

            setTimeout(() => {
                if (!map) {
                    initMap();
                } else {
                    map.invalidateSize();
                }
                scheduleLocationGeocode(false);
            }, 300); // delay is important
        });

    });
</script>
{{-- <script>
document.addEventListener("DOMContentLoaded", function () {

    // ADD NEW ROW
    document.addEventListener("click", function (e) {
        if (e.target.closest(".add-area")) {

            let wrapper = document.getElementById("area-wrapper");
            let firstRow = document.querySelector(".area-group");
            let newRow = firstRow.cloneNode(true);

            // Clear input values
            newRow.querySelectorAll("input").forEach(input => {
                input.value = "";
            });

            newRow.querySelectorAll("select").forEach(select => {
                Array.from(select.options).forEach(option => {
                    option.selected = false;
                });
            });

            wrapper.appendChild(newRow);
        }
    });

    // REMOVE ROW
    document.addEventListener("click", function (e) {
        if (e.target.closest(".remove-area")) {

            let rows = document.querySelectorAll(".area-group");

            if (rows.length > 1) {
                e.target.closest(".area-group").remove();
            } else {
                alert("At least one row is required.");
            }
        }
    });

});
</script> --}}

@if(session('success'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        Swal.fire({
            icon: 'success',
            title: 'Success',
            text: '{{ session('success') }}',
            confirmButtonText: 'OK'
        }).then(() => {
            location.reload(); // ✅ refresh page
        });
    });
</script>
@endif
