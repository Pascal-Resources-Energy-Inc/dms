<?php

namespace App\Http\Controllers;
use App\User;
use App\Dealer;
use App\Client;
use App\Stove;
use App\Area;
use App\Center;
use App\TransactionDetail;
use App\AreaDistributor;
use App\AreaAd;
use App\ProvincialDistributor;
use App\ProvincialDistributorArea;
use App\Services\SemaphoreSmsService;
use RealRashid\SweetAlert\Facades\Alert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use App\Services\NewUserAwardedAreas;
use Illuminate\Support\Facades\Validator;
use OwenIt\Auditing\Facades\Auditor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $stoves = Stove::whereNull('client_id')->get(['id', 'serial_number']);
        // Keep areas assigned to an inactive AD available, but do not offer
        // an area that is currently assigned to an active AD.
        $activeAdAreaKeys = $this->activeAdAreaKeys();
        $allAreas = Area::query()
            ->orderBy('name')
            ->get();
        $areas = Area::query()
            ->when($activeAdAreaKeys->isNotEmpty(), function ($query) use ($activeAdAreaKeys) {
                $query->whereNotIn(DB::raw('LOWER(TRIM(name))'), $activeAdAreaKeys->all());
            })
            ->orderBy('name')
            ->get();
        $centers = Center::orderBy('name')->where('deleted_at', '=', null)->get();
        $mfiTypes = $this->availableMfiTypes();
        $cooperativeTypes = $this->availableMfiTypes(User::ROLE_COOPERATIVE);
        $users = User::with([
                'dealer:id,user_id,address,status',
                'client:id,user_id,address,status',
                'ad'
            ])
            ->select('id', 'name', 'email', 'role', 'address', 'can_add', 'can_edit')
            ->latest()
            ->paginate(20); // ✅ IMPORTANT

        $personnelDistributors = $this->personnelDistributorOptions();

        return view('users.index', compact('stoves', 'users', 'areas', 'allAreas', 'centers', 'mfiTypes', 'cooperativeTypes', 'personnelDistributors'));
    }

    private function personnelDistributorQuery($role)
    {
        $model = $role === User::ROLE_PROVINCIAL_DISTRIBUTOR ? new ProvincialDistributor : new AreaDistributor;

        return $model->newQuery()->where('status', 'Active')->whereNull('deleted_at')
            ->whereHas('userAds', function ($query) use ($role) {
                $query->where('role', $role)->where(function ($query) {
                    $query->where('is_distributor_personnel', false)->orWhereNull('is_distributor_personnel');
                });
            });
    }

    private function personnelDistributorOptions()
    {
        return collect([User::ROLE_PROVINCIAL_DISTRIBUTOR, User::ROLE_AREA_DISTRIBUTOR])
            ->flatMap(function ($role) {
                return $this->personnelDistributorQuery($role)->with('areas')->orderBy('name')->get()
                    ->map(function ($profile) use ($role) {
                        return [
                            'user_id' => (int) $profile->user_id, 'role' => $role, 'name' => $profile->name,
                            'code' => $profile->store_code, 'business_name' => $profile->business_name,
                            'address' => $profile->address,
                            'areas' => $profile->areas->pluck('area_name')->filter()->unique()->values()->all(),
                        ];
                    });
            })->values();
    }

    public function store(Request $request)
    {
       abort_unless($request->user() && $request->user()->canManageUsers('add'), 403,
            'You do not have permission to create users. Ask an administrator to enable Users > Add access.');

       $isAdmin = $request->role === 'Admin';
       $isSedp = in_array($request->role, ['MFI', User::ROLE_COOPERATIVE], true);
       $isAdminLike = $isAdmin || $isSedp;
       $request->validate(['is_distributor_personnel' => 'nullable|boolean']);
       $isPersonnel = filter_var($request->input('is_distributor_personnel', false), FILTER_VALIDATE_BOOLEAN)
            && in_array($request->role, [User::ROLE_PROVINCIAL_DISTRIBUTOR, User::ROLE_AREA_DISTRIBUTOR], true);
       $assignedDistributor = null;
       if ($isPersonnel) {
            $request->validate(['assigned_distributor_user_id' => 'required|integer|min:1']);
            $assignedDistributor = $this->personnelDistributorQuery($request->role)
                ->where('user_id', $request->assigned_distributor_user_id)->first();
            if (!$assignedDistributor) {
                throw ValidationException::withMessages([
                    'assigned_distributor_user_id' => 'Please select an active distributor matching the selected Role Type.',
                ]);
            }
       }
       $isProvincialDistributor = $request->role === User::ROLE_PROVINCIAL_DISTRIBUTOR;
       $isDistributorProfile = in_array($request->role, [
            User::ROLE_PROVINCIAL_DISTRIBUTOR,
            User::ROLE_AREA_DISTRIBUTOR,
       ], true) && !$isPersonnel;
       $needsDeliveryAddress = $isDistributorProfile;
       $normalizedContactNumber = $this->normalizeMobileNumber($request->contact_number);
       $newAwardedAreas = $isDistributorProfile ? (new NewUserAwardedAreas)->validate($request) : [];

       if ($isAdminLike && $request->has('same_as_address')) {
            $request->merge([
                'delivery_address' => $request->address,
            ]);
       }

       if ($needsDeliveryAddress && $request->has('same_as_delivery_address')) {
            $request->merge([
                'delivery_address' => $request->address,
            ]);
       }

       if ($needsDeliveryAddress && trim((string) $request->delivery_address) === '') {
            throw ValidationException::withMessages(['delivery_address' => 'Delivery address is required.']);
       }

       $requestedAreaKeys = collect($request->input('area_name', []))
            ->map(function ($areaName) {
                return strtolower(trim((string) $areaName));
            })
            ->filter()
            ->unique();

       $unavailableAreaKeys = $isPersonnel || $requestedAreaKeys->isEmpty() || $request->role === User::ROLE_PROVINCIAL_DISTRIBUTOR
            ? collect()
            : $requestedAreaKeys->intersect($this->activeAdAreaKeys());

       if ($unavailableAreaKeys->isNotEmpty()) {
            throw ValidationException::withMessages(['area_name' => 'One or more awarded areas are already assigned to an active Area Distributor.']);
       }

       if ($isSedp && is_string($request->input('mfi_type'))) {
            $request->merge(['mfi_type' => app(\App\Services\OrganizationDirectory::class)->normalize($request->input('mfi_type'))]);
       }

       $rules = [
            'warehouse' => 'nullable|in:lubao,guinobatan',
            'mfi_type' => ['required_if:role,MFI,Cooperative', 'nullable', 'string', Rule::in($this->availableMfiTypes($request->role)->all())],
            'sedp_center' => 'required_if:role,MFI,Cooperative|array',
            'sedp_center.*' => 'string|max:255',
            'delivery_address' => 'nullable|string|max:1000',
            'designation' => 'required_if:role,Admin|required_if:role,MFI,Cooperative|nullable|string|max:255',
            'employee_number' => 'required_if:role,Admin|nullable|string|max:255',
            'department' => 'required_if:role,Admin|nullable|string|max:255',
            'approval_types' => 'nullable|array|max:1',
            'approval_types.*' => 'in:Accounting,PQD/IAD',
            'is_distributor_personnel' => 'nullable|boolean',
            'contact_number' => 'nullable|regex:/^09[0-9]{9}$/',
            'type' => 'nullable|array',
            'type.*' => 'in:Project Rise,Project Genesis,Regular',
            'has_service_vehicle' => $isDistributorProfile ? 'required|boolean' : 'nullable|boolean',
            'business_years_operation' => $isDistributorProfile ? 'required|integer|min:0|max:200' : 'nullable|integer|min:0|max:200',
            'contract_attachments' => 'nullable|array|max:10',
            'contract_attachments.*' => 'file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            // 'tin' => 'nullable|string|max:50',
            // 'store_picture' => 'nullable|image|max:2048',
        ];

       if ($isSedp || $isDistributorProfile || $isPersonnel) {
            $rules += [
                'first_name' => 'required|string|max:255',
                'middle_name' => 'nullable|string|max:255',
                'last_name' => 'required|string|max:255',
                'email_address' => 'required|email|max:255|unique:users,email',
            ];
       }

       if ($isDistributorProfile) {
            $rules['nature_of_business'] = ['required', 'string', Rule::in(config('distributors.natures_of_business'))];
       }

       $request->validate($rules, [
            'nature_of_business.required' => 'Please select the nature of business.',
            'nature_of_business.in' => 'Please choose a nature of business from the available options.',
            'mfi_type.required_if' => 'Please select an MFI or cooperative.',
            'mfi_type.in' => 'The selected organization is no longer available. Please select an existing MFI or cooperative.',
            'sedp_center.required_if' => 'Please select at least one center for this organization.',
            'designation.required_if' => 'Please select a designation.',
            'email_address.unique' => 'This email address is already assigned to another user.',
       ]);

       if ($isSedp) {
            app(\App\Services\OrganizationDirectory::class)->validateUserCenters($request, $request->role);
            $request->merge(['sedp_center' => collect($request->sedp_center)->map(function ($name) { return trim($name); })->unique()->values()->all()]);
       }

       if (!$isAdminLike && trim((string) $request->contact_number) === '' && trim((string) $request->facebook) === '') {
            throw ValidationException::withMessages(['contact_number' => 'Mobile Number or Facebook is required.']);
       }

       if ($normalizedContactNumber && !$this->isVerifiedMobileNumber($request, $normalizedContactNumber)) {
            throw ValidationException::withMessages([
                'contact_number' => 'Please verify the mobile number by OTP before submitting. Your verification may have expired.',
            ]);
       }

       $duplicate = false;

       if (!$isAdminLike) {
            $duplicate = User::where('first_name', $request->first_name)
                ->where('last_name', $request->last_name)
                ->where('mothers_name', $request->mothers_name)
                ->exists();
       }

        if ($duplicate) {

            throw ValidationException::withMessages([
                'duplicate' => 'User already exists.'
            ]);

        }

        $projectTags = collect((array) $request->input('type', []))
            ->map(function ($type) {
                return trim((string) $type);
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($isPersonnel) {
            // Business/project fields belong to the existing distributor.
            $projectTags = [];
        }


        $offerSheetPaths = [];
        try {
            return DB::transaction(function () use ($request, $isAdmin, $isSedp, $isAdminLike, $isProvincialDistributor,
                $isDistributorProfile, $isPersonnel, $assignedDistributor, $needsDeliveryAddress, $normalizedContactNumber, $projectTags, $newAwardedAreas, &$offerSheetPaths) {
                $imagePath = null;
                if ($request->hasFile('avatar')) {
                    $file = $request->file('avatar');
                    $filename = time() . '_' . $file->getClientOriginalName();
                    $file->move(public_path('uploads/area_distributor'), $filename);
                    $imagePath = 'uploads/area_distributor/' . $filename;
                }

                $fullName = trim(collect([
                    $request->first_name,
                    $request->middle_name,
                    $request->last_name,
                ])->filter()->implode(' '));

                if ($isPersonnel && !$this->personnelDistributorQuery($request->role)
                    ->where('user_id', $assignedDistributor->user_id)->lockForUpdate()->first()) {
                    throw ValidationException::withMessages([
                        'assigned_distributor_user_id' => 'This distributor is no longer available. Please choose another distributor.',
                    ]);
                }

                $user = new User();
                $user->first_name = $request->first_name;
                $user->middle_name = $request->middle_name;
                $user->last_name = $request->last_name;
                $user->name = $fullName;
                $user->email = $request->email_address;
                $user->address = $isAdminLike ? null : $request->address;
                $user->warehouse = $isAdmin ? $request->warehouse : null;
                if (Schema::hasColumn('users', 'territory')) {
                    $user->territory = $isSedp ? implode(', ', (array) $request->input('sedp_center', [])) : null;
                }
                $user->delivery_address = $isAdminLike
                    ? ($request->has('same_as_address') ? $request->address : $request->delivery_address)
                    : null;
                $user->role = $request->role;
                if (Schema::hasColumn('users', 'is_distributor_personnel')) {
                    $user->is_distributor_personnel = in_array($request->role, ['Provincial Distributor', 'Area Distributor', 'Mega Dealer'], true)
                        && filter_var($request->input('is_distributor_personnel', false), FILTER_VALIDATE_BOOLEAN);
                }
                if (Schema::hasColumn('users', 'assigned_distributor_user_id')) {
                    $user->assigned_distributor_user_id = $isPersonnel ? $assignedDistributor->user_id : null;
                    if ($isPersonnel) {
                        $user->personnel_contact_number = $normalizedContactNumber ?: null;
                        $user->personnel_facebook = $request->facebook;
                    }
                } elseif ($isPersonnel) {
                    throw new \RuntimeException('Please run the distributor personnel migration before creating personnel accounts.');
                }
                if (Schema::hasColumn('users', 'mfi_type')) {
                    $user->mfi_type = $isSedp ? $request->mfi_type : null;
                }

                if (Schema::hasColumn('users', 'type')) {
                    $user->type = json_encode($projectTags);
                }

                if (Schema::hasColumn('users', 'project_tag')) {
                    $user->project_tag = implode(', ', $projectTags);
                }

                $user->birthdate = $isAdminLike ? null : $request->birthdate;
                $user->age = $isAdminLike ? null : $request->age;
                $user->mothers_name = $isAdminLike ? null : $request->mothers_name;
                $user->designation = $isAdminLike ? $request->designation : null;
                $user->employee_number = $isAdmin ? $request->employee_number : null;
                $user->department = $isAdmin ? $request->department : null;
                if (Schema::hasColumn('users', 'approval_types')) {
                    $user->approval_types = $isAdmin ? array_values((array) $request->input('approval_types', [])) : null;
                }
                $user->password = bcrypt('12345678');

                if ($imagePath) {
                    $user->avatar = $imagePath;
                }

                $user->save();

                if ($isAdminLike || $isPersonnel) {
                    session()->forget('mobile_otp');

                    if ($request->expectsJson()) {
                        session()->flash('success', $request->role . ' successfully created');
                        return response()->json([
                            'success' => true,
                            'message' => $request->role . ' successfully created',
                            'redirect' => route('users'),
                        ], 201);
                    }

                    return redirect()
                        ->route('users')
                        ->with('success', $request->role . ' successfully created');
                }

                $distributorModel = $isProvincialDistributor
                    ? new ProvincialDistributor()
                    : new AreaDistributor();
                $latestAd = $distributorModel->newQuery()->orderBy('id', 'desc')->first();

                $number = ($latestAd && $latestAd->ad_reference)
                    ? ((int) preg_replace('/\D+/', '', $latestAd->ad_reference)) + 1
                    : 1;

                $ad_reference = ($isProvincialDistributor ? 'PRPD' : 'PRP')
                    . str_pad($number, 5, '0', STR_PAD_LEFT);


                $attachmentPath = null;
                if ($request->hasFile('attachment')) {
                    $file = $request->file('attachment');
                    $filename = time() . '_' . $file->getClientOriginalName();
                    $file->move(public_path('uploads/attachments'), $filename);
                    $attachmentPath = 'uploads/attachments/' . $filename;
                }

                $storePicturePath = null;
                if ($request->hasFile('store_picture')) {
                    $file = $request->file('store_picture');
                    $filename = time() . '_' . $file->getClientOriginalName();
                    $file->move(public_path('uploads/store_pictures'), $filename);
                    $storePicturePath = 'uploads/store_pictures/' . $filename;
                }

                $contractAttachments = $isDistributorProfile
                    ? $this->storeContractAttachments($request)
                    : [];

                $areaDistributor = $distributorModel;
                $distributorTable = $areaDistributor->getTable();
                $areaDistributor->user_id = $user->id;
                $areaDistributor->ad_reference = $ad_reference;
                $areaDistributor->name = $fullName;
                // The preview can be stale when another distributor was saved
                // while the form was open. Allocate the code during this save.
                $areaDistributor->store_code = $isDistributorProfile
                    ? $this->nextPartnerCode($request->role, true)
                    : $request->store_code;
                $areaDistributor->email_address = $request->email_address;
                $areaDistributor->contact_number = $normalizedContactNumber ?: $request->contact_number;
                $areaDistributor->facebook = $request->facebook;
                $areaDistributor->address = $request->address;
                $areaDistributor->delivery_address = $needsDeliveryAddress
                    ? $request->delivery_address
                    : null;

                $areaDistributor->street_address = $request->street_address;
                $areaDistributor->location_region = $request->location_region;
                $areaDistributor->location_province = $request->location_province;
                $areaDistributor->location_city = $request->location_city;
                $areaDistributor->location_barangay = $request->location_barangay;
                $areaDistributor->zipcode = $request->zipcode;

                $areaDistributor->business_name = $request->business_name;
                $areaDistributor->business_type = $request->business_type;
                if ($isDistributorProfile) {
                    $areaDistributor->nature_of_business = $request->input('nature_of_business');
                }
                $areaDistributor->has_service_vehicle = $isDistributorProfile
                    ? (bool) $request->input('has_service_vehicle')
                    : null;
                $areaDistributor->business_years_operation = $isDistributorProfile
                    ? (int) $request->input('business_years_operation')
                    : null;
                $areaDistributor->contract_attachments = $contractAttachments;
                if (Schema::hasColumn($distributorTable, 'tin')) {
                    $areaDistributor->tin = trim((string) $request->tin) ?: null;
                }
                $areaDistributor->withholding_tax = $request->has('withholding_tax') ? 1 : 0;

                $areaDistributor->latitude = $request->latitude;
                $areaDistributor->longitude = $request->longitude;

                if ($attachmentPath) {
                    $areaDistributor->attachment = $attachmentPath;
                }

                if ($storePicturePath && Schema::hasColumn($distributorTable, 'store_picture')) {
                    $areaDistributor->store_picture = $storePicturePath;
                }

                if ($imagePath) {
                    $areaDistributor->avatar = $imagePath;
                }

                $areaDistributor->status = "Active";
                $areaDistributor->save();


                $joiningDates = $request->input('joining_date', []);
                $awardedAreas = $isDistributorProfile ? $newAwardedAreas : collect($request->input('area_name', []))->map(function ($areaName, $index) use ($joiningDates) {
                    return ['area_name' => $areaName, 'joining_date' => $joiningDates[$index] ?? null];
                })->all();
                foreach ($awardedAreas as $index => $attributes) {
                    if (empty($attributes['area_name'])) continue;
                    if ($isDistributorProfile && $request->hasFile("area_offer_sheet.{$index}")) {
                        $file = $request->file("area_offer_sheet.{$index}");
                        $path = $file->store('distributor-offer-sheets/' . $user->id, 'local');
                        if (!$path) throw new \RuntimeException('Unable to store the awarded area offer sheet.');
                        $offerSheetPaths[] = $path;
                        $attributes['offer_sheet_path'] = $path;
                        $attributes['offer_sheet_name'] = mb_substr(basename($file->getClientOriginalName()), 0, 255);
                    }
                    foreach ($projectTags ?: [null] as $projectTag) {
                        $areaDistributor->areas()->create(array_merge($attributes, [
                            $isProvincialDistributor ? 'user_id' : 'ad_user_id' => $user->id,
                            'project_type' => $projectTag,
                            'user_role' => $request->role,
                        ]));
                    }
                }

                session()->forget('mobile_otp');

                if ($request->expectsJson()) {
                    session()->flash('success', 'Successfully encoded');
                    return response()->json(['success' => true, 'redirect' => route('users')], 201);
                }
                return redirect()
                    ->route('users')
                    ->with('success', 'Successfully encoded');
            });
        } catch (\Throwable $error) {
            if ($offerSheetPaths) Storage::disk('local')->delete($offerSheetPaths);
            throw $error;
        }
    }

    public function awardLocations(Request $request)
    {
        abort_unless($request->user() && $request->user()->canManageUsers('add'), 403,
            'You do not have permission to create users.');
        $request->validate(['region' => 'nullable|string|max:20']);
        try {
            $locations = app(\App\Services\ProvincialAwardLocations::class);
            return response()->json(['locations' => $request->filled('region')
                ? $locations->provinces($request->region) : $locations->regions()]);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            return response()->json(['message' => 'Locations could not be loaded. Please try again.'], 503);
        }
    }

    public function sendMobileOtp(Request $request, SemaphoreSmsService $sms)
    {
        $validator = Validator::make($request->all(), [
            'contact_number' => 'required|regex:/^09[0-9]{9}$/',
        ], [
            'contact_number.regex' => 'Enter a valid Philippine mobile number starting with 09.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first('contact_number'),
            ], 422);
        }

        $mobileNumber = $this->normalizeMobileNumber($request->contact_number);
        $lastSentAt = session('mobile_otp.last_sent_at');

        if ($lastSentAt && time() - (int) $lastSentAt < 60) {
            return response()->json([
                'success' => false,
                'message' => 'Please wait before sending another OTP.',
                'retry_after' => 60 - (time() - (int) $lastSentAt),
            ], 429);
        }

        $otp = (string) random_int(100000, 999999);
        $result = $sms->sendOtp($this->formatSemaphoreMobileNumber($mobileNumber), $otp);

        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 422);
        }

        session([
            'mobile_otp' => [
                'number' => $mobileNumber,
                'hash' => hash('sha256', $otp),
                'expires_at' => time() + 300,
                'attempts' => 0,
                'last_sent_at' => time(),
                'verified' => false,
            ],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'OTP sent. Please check the mobile number.',
            'expires_in' => 300,
        ]);
    }

    public function verifyMobileOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'contact_number' => 'required|regex:/^09[0-9]{9}$/',
            'otp' => 'required|digits:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $otpState = session('mobile_otp');
        $mobileNumber = $this->normalizeMobileNumber($request->contact_number);

        if (!$otpState || !isset($otpState['number'], $otpState['hash'], $otpState['expires_at'])) {
            return response()->json([
                'success' => false,
                'message' => 'Please request a new OTP.',
            ], 422);
        }

        if ($otpState['number'] !== $mobileNumber) {
            return response()->json([
                'success' => false,
                'message' => 'This OTP was sent to a different mobile number.',
            ], 422);
        }

        if (time() > (int) $otpState['expires_at']) {
            session()->forget('mobile_otp');

            return response()->json([
                'success' => false,
                'message' => 'OTP expired. Please request a new code.',
            ], 422);
        }

        $attempts = (int) array_get($otpState, 'attempts', 0) + 1;

        if (!hash_equals($otpState['hash'], hash('sha256', $request->otp))) {
            $otpState['attempts'] = $attempts;
            session(['mobile_otp' => $otpState]);

            if ($attempts >= 5) {
                session()->forget('mobile_otp');
                return response()->json([
                    'success' => false,
                    'message' => 'Too many incorrect attempts. Please request a new OTP.',
                ], 422);
            }

            return response()->json([
                'success' => false,
                'message' => 'Incorrect OTP. Please check the code and try again.',
            ], 422);
        }

        $otpState['verified'] = true;
        $otpState['verified_at'] = time();
        session(['mobile_otp' => $otpState]);

        return response()->json([
            'success' => true,
            'message' => 'Mobile number verified.',
        ]);
    }

    private function availableMfiTypes($role = null)
    {
        return app(\App\Services\OrganizationDirectory::class)->names($role);
    }

    protected function normalizeMobileNumber($mobileNumber)
    {
        $digits = preg_replace('/\D+/', '', (string) $mobileNumber);

        if (preg_match('/^09[0-9]{9}$/', $digits)) {
            return $digits;
        }

        if (preg_match('/^639[0-9]{9}$/', $digits)) {
            return '0' . substr($digits, 2);
        }

        return $digits;
    }

    protected function formatSemaphoreMobileNumber($mobileNumber)
    {
        $mobileNumber = $this->normalizeMobileNumber($mobileNumber);

        if (preg_match('/^09[0-9]{9}$/', $mobileNumber)) {
            return '63' . substr($mobileNumber, 1);
        }

        return $mobileNumber;
    }

    protected function isVerifiedMobileNumber(Request $request, $mobileNumber)
    {
        $otpState = session('mobile_otp');

        return $otpState
            && array_get($otpState, 'verified') === true
            && array_get($otpState, 'number') === $mobileNumber
            && time() <= (int) array_get($otpState, 'expires_at', 0);
    }

    // public function store(Request $request)
    // {
    //     $latestAd = AreaDistributor::orderBy('id', 'desc')->first();

    //     $number = ($latestAd && $latestAd->ad_reference)
    //         ? intval(substr($latestAd->ad_reference, 4)) + 1
    //         : 1;

    //     $ad_reference = 'PRAD' . str_pad($number, 5, '0', STR_PAD_LEFT);

    //     $imagePath = null;

    //     if ($request->hasFile('avatar')) {
    //         $file = $request->file('avatar');
    //         $filename = time() . '_' . $file->getClientOriginalName();
    //         $file->move(public_path('uploads/area_distributor'), $filename);
    //         $imagePath = 'uploads/area_distributor/' . $filename;
    //     }

    //     // ✅ Attachment fix
    //     $attachmentPath = null;
    //     if ($request->hasFile('attachment')) {
    //         $file = $request->file('attachment');
    //         $filename = time() . '_' . $file->getClientOriginalName();
    //         $file->move(public_path('uploads/attachments'), $filename);
    //         $attachmentPath = 'uploads/attachments/' . $filename;
    //     }

    //     $fullAddress = $request->address;

    //     $user = new User;
    //     $user->name = $request->name;
    //     $user->email = $request->email_address;
    //     $user->address = $fullAddress;
    //     $user->role = $request->role;
    //     $user->type = $request->type;
    //     $user->birthdate = $request->birthdate;
    //     $user->password = bcrypt('12345678');

    //     if ($imagePath) {
    //         $user->avatar = $imagePath;
    //     }

    //     $user->save();

    //     $areaDistributor = new AreaDistributor;
    //     $areaDistributor->user_id = $user->id;
    //     $areaDistributor->ad_reference = $ad_reference;
    //     $areaDistributor->name = $request->name;
    //     $areaDistributor->store_code = $request->store_code;
    //     $areaDistributor->email_address = $request->email_address;
    //     $areaDistributor->contact_number = $request->contact_number;
    //     $areaDistributor->facebook = $request->facebook;
    //     $areaDistributor->address = $fullAddress;

    //     // ✅ ZIPCODE SAVED PROPERLY
    //     $areaDistributor->location_region = $request->location_region;

    //     $areaDistributor->business_name = $request->business_name;
    //     $areaDistributor->business_type = $request->business_type;
    //     $areaDistributor->joining_date = $request->joining_date;
    //     $areaDistributor->latitude = $request->latitude;
    //     $areaDistributor->longitude = $request->longitude;

    //     if ($attachmentPath) {
    //         $areaDistributor->attachment = $attachmentPath;
    //     }

    //     if ($imagePath) {
    //         $areaDistributor->avatar = $imagePath;
    //     }

    //     $areaDistributor->status = "Active";
    //     $areaDistributor->save();

    //     $areas = $request->input('area_name', []);

    //     foreach ($areas as $area) {
    //         AreaAd::create([
    //             'ad_id' => $areaDistributor->id,
    //             'ad_user_id' => $user->id,
    //             'area_name' => $area,
    //             'user_role' => $request->role,
    //             'joining_date' => $request->joining_date
    //         ]);
    //     }

    //     return redirect()->route('users')->with('success', 'Successfully encoded');
    // }

    public function view(){

        if(auth()->user()->role == "Dealer")
        {
            $profile = Dealer::where('user_id',auth()->user()->id)->first();
             $transactions = TransactionDetail::where('dealer_id',$profile->user_id)->get();
        }
        else
        {
            $profile = Client::where('user_id',auth()->user()->id)->first();
            $transactions = TransactionDetail::where('client_id',$profile->id)->get();
        }

       return view('view_profile',
            array(
                'profile' => $profile,
                'transactions' => $transactions,
            )
        );
    }

    public function generatePartnerCode(Request $request)
    {
        $code = $this->nextPartnerCode($request->input('role'));
        if ($code === null) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid role selected.'
            ]);
        }

        return response()->json([
            'success' => true,
            'code' => $code,
        ]);
    }

    private function nextPartnerCode($role, $lockForUpdate = false)
    {
        $prefixes = [
            User::ROLE_PROVINCIAL_DISTRIBUTOR => 'PD',
            User::ROLE_AREA_DISTRIBUTOR => 'AD',
            'Mega Dealer' => 'MD',
        ];
        if (!is_string($role) || !isset($prefixes[$role])) return null;

        $prefix = $prefixes[$role] . '-' . now()->format('Y') . '-';
        $table = $role === User::ROLE_PROVINCIAL_DISTRIBUTOR
            ? (new ProvincialDistributor)->getTable()
            : (new AreaDistributor)->getTable();

        // Include removed profiles so their codes are never reused. Use the
        // largest numeric suffix; imported records may not be in code order.
        $query = DB::table($table)->where('store_code', 'like', $prefix . '%');
        if ($lockForUpdate) $query->lockForUpdate();
        $lastNumber = 0;
        foreach ($query->pluck('store_code') as $code) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/i', $code, $matches)) {
                $lastNumber = max($lastNumber, (int) $matches[1]);
            }
        }

        return $prefix . str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
    }

    public function checkDuplicate(Request $request)
    {
        $exists = User::where('first_name', $request->first_name)
            ->where('last_name', $request->last_name)
            ->where('mothers_name', $request->mothers_name)
            ->exists();

        return response()->json([
            'exists' => $exists
        ]);
    }

    public function checkMothersName(Request $request)
    {
        $mothersName = trim($request->input('mothers_name', ''));
        $firstName = trim($request->input('first_name', ''));
        $middleName = trim($request->input('middle_name', ''));
        $lastName = trim($request->input('last_name', ''));

        if ($firstName !== '' && $lastName !== '') {
            $exists = User::whereRaw('LOWER(TRIM(first_name)) = ?', [mb_strtolower($firstName)])
                ->whereRaw("LOWER(TRIM(COALESCE(middle_name, ''))) = ?", [mb_strtolower($middleName)])
                ->whereRaw('LOWER(TRIM(last_name)) = ?', [mb_strtolower($lastName)])
                ->exists();

            if ($exists) {
                return response()->json([
                    'exists' => true
                ]);
            }
        }

        if ($mothersName === '') {
            return response()->json([
                'exists' => false
            ]);
        }

        $exists = User::whereRaw(
            'LOWER(TRIM(mothers_name)) = ?',
            [mb_strtolower($mothersName)]
        )->exists();

        return response()->json([
            'exists' => $exists
        ]);
    }

    public function getZipCode(Request $request)
    {
        $lat = $request->latitude;
        $lng = $request->longitude;

        if (!$lat || !$lng) {
            return response()->json([
                'success' => false,
                'zipcode' => null,
                'message' => 'Missing coordinates'
            ]);
        }

        try {
            $client = new \GuzzleHttp\Client([
                'timeout' => 10
            ]);

            $response = $client->get('https://nominatim.openstreetmap.org/reverse', [
                'headers' => [
                    'User-Agent' => 'LaravelApp/1.0 (zipcode lookup)'
                ],
                'query' => [
                    'format' => 'json',
                    'lat' => $lat,
                    'lon' => $lng,
                    'addressdetails' => 1
                ]
            ]);

            $data = json_decode($response->getBody(), true);

            $zipcode = null;

            if (!empty($data['address'])) {
                $address = $data['address'];

                $zipcode =
                    $address['postcode']
                    ?? $address['postal_code']
                    ?? $address['zip']
                    ?? null;
            }

            return response()->json([
                'success' => true,
                'zipcode' => $zipcode
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'zipcode' => null,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function show($id)
    {
        try {
            $user = User::with([
                'dealer:id,user_id,address,status',
                'client:id,user_id,address,status'
            ])->findOrFail($id);

            return response()->json([
                'id' => $user->id,
                'name' => $user->name ?? '',
                'email' => $user->email ?? '',
                'role' => $user->role ?? '',
                'mfi_type' => $user->mfi_type,
                'sedp_center' => array_values(array_filter(array_map('trim', explode(',', (string) $user->territory)))),
                'mfi_types' => $user->hasOrganizationAccess() ? $this->availableMfiTypes() : [],
                'cooperative_types' => $user->hasOrganizationAccess() ? $this->availableMfiTypes(User::ROLE_COOPERATIVE) : [],
                'mfi_centers' => $user->hasOrganizationAccess() ? app(\App\Services\OrganizationDirectory::class)->centers() : [],
                'is_distributor_personnel' => (bool) $user->is_distributor_personnel,
                'assigned_distributor_user_id' => $user->assigned_distributor_user_id,
                'has_distributor_profile' => $user->hasAreaDistributorAccess()
                    && ($user->role === User::ROLE_PROVINCIAL_DISTRIBUTOR
                        ? ProvincialDistributor::where('user_id', $user->id)->exists()
                        : AreaDistributor::where('user_id', $user->id)->whereNull('deleted_at')->exists()),
                'personnel_distributors' => $user->hasAreaDistributorAccess()
                    ? $this->personnelDistributorOptions()->reject(function ($option) use ($user) {
                        return $option['user_id'] === (int) $user->id;
                    })->values() : [],
                'assigned_distributor_name' => optional($user->assignedDistributor)->name,
                'can_edit' => $user->can_edit,
                'can_add' => $user->can_add,
                'can_delete' => $user->can_delete,

                'can_edit_rewards' => $user->can_edit_rewards,
                'can_add_rewards' => $user->can_add_rewards,
                'can_delete_rewards' => $user->can_delete_rewards,
                'can_access_transactions' => $user->can_access_transactions,
                'can_access_distributors' => $user->can_access_distributors,
                'can_access_dealers' => $user->can_access_dealers,
                'can_access_customers' => $user->can_access_customers,
                'can_access_purchase_orders' => $user->can_access_purchase_orders,
                'can_access_inventory' => $user->can_access_inventory,
                'can_access_reports' => $user->can_access_reports,
                'can_access_settings' => $user->can_access_settings,
                'can_access_stock_requests' => $user->can_access_stock_requests,
                'access_permissions' => \App\Support\ModulePermissions::expand($this->decodeAccessPermissions($user->access_permissions ?? null)),
                'address' => optional($user->dealer)->address
                    ?? optional($user->client)->address
                    ?? $user->address
                    ?? '',
                'status' => optional($user->dealer)->status
                    ?? optional($user->client)->status
                    ?? ''
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'User not found',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    public function update(Request $request)
    {
        abort_unless($request->user() && $request->user()->canManageUsers('edit'), 403,
            'You do not have permission to edit users.');

        $request->validate([
            'id' => 'required|integer|exists:users,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $request->id,
            'address' => 'nullable|string|max:1000',
            'is_distributor_personnel' => 'nullable|boolean',
        ]);

        try {
            DB::transaction(function () use ($request) {
                $user = User::where('id', $request->id)->lockForUpdate()->firstOrFail();
                $organizationRole = $request->input('role', $user->role);
                if ($user->hasOrganizationAccess() && $request->has('role') &&
                    !in_array($organizationRole, ['MFI', User::ROLE_COOPERATIVE], true)) {
                    throw ValidationException::withMessages(['role' => 'Role changes here are available only between MFI and Cooperative accounts.']);
                }
                if ($user->hasOrganizationAccess() && ($request->has('mfi_type') || $request->has('sedp_center') || $organizationRole !== $user->role)) {
                    list($user->mfi_type, $user->territory) = app(\App\Services\OrganizationDirectory::class)->validateUserCenters($request, $organizationRole);
                    $user->role = $organizationRole;
                }
                $isPersonnel = $request->has('is_distributor_personnel')
                    ? filter_var($request->input('is_distributor_personnel'), FILTER_VALIDATE_BOOLEAN)
                    : (bool) $user->is_distributor_personnel;

                if ($request->has('is_distributor_personnel') && $user->hasAreaDistributorAccess()) {
                    if ($isPersonnel) {
                        $request->validate(['assigned_distributor_user_id' => 'required|integer|min:1']);
                        if ((int) $request->assigned_distributor_user_id === (int) $user->id) {
                            throw ValidationException::withMessages([
                                'assigned_distributor_user_id' => 'A user cannot be assigned to themselves.',
                            ]);
                        }
                        if ($user->distributorPersonnel()->exists()) {
                            throw ValidationException::withMessages([
                                'is_distributor_personnel' => 'Reassign this distributor\'s personnel before making this account personnel.',
                            ]);
                        }
                        $owner = $this->personnelDistributorQuery($user->role)
                            ->where('user_id', $request->assigned_distributor_user_id)->lockForUpdate()->first();
                        if (!$owner) {
                            throw ValidationException::withMessages([
                                'assigned_distributor_user_id' => 'Please select an active distributor matching this user\'s Role Type.',
                            ]);
                        }
                        $user->assigned_distributor_user_id = $owner->user_id;
                    } else {
                        $ownProfile = $user->role === User::ROLE_PROVINCIAL_DISTRIBUTOR
                            ? ProvincialDistributor::where('user_id', $user->id)->exists()
                            : AreaDistributor::where('user_id', $user->id)->whereNull('deleted_at')->exists();
                        if ($user->is_distributor_personnel && !$ownProfile) {
                            throw ValidationException::withMessages([
                                'is_distributor_personnel' => 'This account has no distributor profile. Keep Distributor Personnel checked and select its distributor. Use New Users to create a distributor account.',
                            ]);
                        }
                        $user->assigned_distributor_user_id = null;
                    }
                    $user->is_distributor_personnel = $isPersonnel;
                } elseif ($request->has('is_distributor_personnel') && $isPersonnel) {
                    throw ValidationException::withMessages([
                        'is_distributor_personnel' => 'Distributor Personnel is available only for Provincial Distributor and Area Distributor accounts.',
                    ]);
                }

                $user->name = $request->name;
                $user->email = $request->email;
                if ($user->role === 'Admin' || ($user->hasAreaDistributorAccess() && $isPersonnel)) {
                    $user->address = $request->address ?? $user->address;
                }
                $user->save();

                if ($user->role === 'Dealer' && $user->dealer) {
                    $user->dealer->address = $request->address ?? $user->dealer->address;
                    $user->dealer->save();
                }
                if ($user->role === 'Client' && $user->client) {
                    $user->client->address = $request->address ?? $user->client->address;
                    $user->client->save();
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'User updated successfully'
            ]);

        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {

            \Log::error('Update error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Update failed'
            ], 500);
        }
    }

    public function updateAccess(Request $request)
    {
        abort_unless(auth()->user() && (auth()->user()->canManageUsers('edit') || auth()->user()->canManageUsers('add')), 403,
            'You do not have permission to change user access.');

        $request->validate([
            'id' => 'required|exists:users,id',
            'can_edit' => 'nullable|in:on,off',
            'can_add' => 'nullable|in:on,off',
            'can_delete' => 'nullable|in:on,off',
            'can_edit_rewards' => 'nullable|in:on,off',
            'can_add_rewards' => 'nullable|in:on,off',
            'can_delete_rewards' => 'nullable|in:on,off',
            'can_access_transactions' => 'nullable|in:on,off',
            'can_access_distributors' => 'nullable|in:on,off',
            'can_access_dealers' => 'nullable|in:on,off',
            'can_access_customers' => 'nullable|in:on,off',
            'can_access_purchase_orders' => 'nullable|in:on,off',
            'can_access_inventory' => 'nullable|in:on,off',
            'can_access_reports' => 'nullable|in:on,off',
            'can_access_settings' => 'nullable|in:on,off',
            'can_access_stock_requests' => 'nullable|in:on,off',
            'access_permissions' => 'nullable|string',
        ]);

        $user = User::findOrFail($request->id);

        if (!$user->supportsAccessControl()) {
            return response()->json([
                'success' => false,
                'message' => 'Access can only be assigned to Admin, MFI, Cooperative, or distributor personnel accounts.'
            ], 422);
        }

        if (!Schema::hasColumn('users', 'access_permissions')) {
            \Log::error('User access update failed because the access_permissions column is missing.', [
                'target_user_id' => $user->id,
                'updated_by' => auth()->id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'User access storage is not ready. Please run the latest database migrations.'
            ], 503);
        }

        $decodedPermissions = json_decode($request->input('access_permissions', '{}'), true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decodedPermissions)) {
            return response()->json([
                'success' => false,
                'message' => 'The submitted access permissions are invalid. Please refresh and try again.'
            ], 422);
        }

        $permissions = $this->sanitizeAccessPermissions($decodedPermissions);
        if ($user->isDistributorPersonnel()) {
            // Save explicit empty rows too, so Clear All means no module access
            // rather than returning personnel to their original default access.
            foreach (\App\Support\ModulePermissions::modules() as $key => $definition) {
                list($module, $submodule) = explode('.', $key, 2);
                if (!isset($permissions[$module][$submodule])) $permissions[$module][$submodule] = [];
            }
        }

        $hasPermission = function ($module, $submodule = null, $action = null) use ($permissions) {
            if (!isset($permissions[$module]) || !is_array($permissions[$module])) {
                return false;
            }

            foreach ($permissions[$module] as $key => $actions) {
                if ($submodule !== null && $key !== $submodule) {
                    continue;
                }

                if (!is_array($actions)) {
                    continue;
                }

                if ($action === null && !empty($actions)) {
                    return true;
                }

                if ($action !== null && in_array($action, $actions, true)) {
                    return true;
                }
            }

            return false;
        };

        $legacyPermissions = [
            'can_edit' => $hasPermission('users', 'accounts', 'edit') ? 'on' : null,
            'can_add' => $hasPermission('users', 'accounts', 'add') ? 'on' : null,
            'can_delete' => $hasPermission('users', 'accounts', 'delete') ? 'on' : null,
            'can_edit_rewards' => $hasPermission('settings', 'rewards', 'edit') ? 'on' : null,
            'can_add_rewards' => $hasPermission('settings', 'rewards', 'add') ? 'on' : null,
            'can_delete_rewards' => $hasPermission('settings', 'rewards', 'delete') ? 'on' : null,
            'can_access_transactions' => $hasPermission('transactions') ? 'on' : null,
            'can_access_distributors' => $hasPermission('distributors') ? 'on' : null,
            'can_access_dealers' => $hasPermission('dealers') ? 'on' : null,
            'can_access_customers' => $hasPermission('customers') ? 'on' : null,
            'can_access_purchase_orders' => $hasPermission('purchase_orders') ? 'on' : null,
            'can_access_inventory' => $hasPermission('inventory') ? 'on' : null,
            'can_access_reports' => $hasPermission('reports') ? 'on' : null,
            'can_access_settings' => $hasPermission('settings') ? 'on' : null,
            'can_access_stock_requests' => $hasPermission('stock_requests') ? 'on' : null,
        ];

        try {
            DB::transaction(function () use ($user, $permissions, $legacyPermissions) {
                foreach ($legacyPermissions as $column => $value) {
                    if (Schema::hasColumn('users', $column)) {
                        $user->{$column} = $value;
                    }
                }

                $user->access_permissions = json_encode($permissions);
                $user->save();
            });
        } catch (\Throwable $e) {
            \Log::error('Unable to update user access.', [
                'target_user_id' => $user->id,
                'updated_by' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to update user access right now. Please try again.'
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'User access updated successfully.'
        ]);
    }

    private function decodeAccessPermissions($permissions)
    {
        if (!$permissions) {
            return [];
        }

        $decoded = json_decode($permissions, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function sanitizeAccessPermissions(array $permissions)
    {
        return \App\Support\ModulePermissions::sanitize($permissions);
    }

    public function datatable(Request $request)
    {
        $query = User::with([
            'dealer:id,user_id,address,status',
            'client:id,user_id,address,status',
            'ad',
            'provincialDistributor',
            'assignedDistributor'
        ])->select('users.*');

        if ($request->role) {
            $query->where('role', $request->role);
        }

        return \Yajra\DataTables\Facades\DataTables::of($query)

            ->addColumn('name', function ($user) {
                $name = $user->name
                    ?: trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));

                return strtoupper($name);
            })

            ->addColumn('email', function ($user) {
                return strtoupper($user->email ?? '');
            })

            ->addColumn('role', function ($user) {
                $role = strtoupper($user->role ?? 'N/A');
                $roleClass = 'is-muted';

                if ($user->role === 'Admin' || $user->hasOrganizationAccess()) {
                    $roleClass = 'is-admin';
                } elseif ($user->role === 'Client') {
                    $roleClass = 'is-client';
                } elseif ($user->role === 'Dealer') {
                    $roleClass = 'is-dealer';
                } elseif (in_array($user->role, ['Area Distributor', 'Provincial Distributor', 'Mega Dealer'], true)) {
                    $roleClass = 'is-distributor';
                }

                if ($user->is_distributor_personnel && $user->hasAreaDistributorAccess()) {
                    return '<span class="user-pill '.$roleClass.'">'.e($role).' PERSONNEL</span>'
                        . '<small class="d-block text-muted mt-1">Assigned to: '.e(optional($user->assignedDistributor)->name ?: 'Unassigned').'</small>';
                }

                return '<span class="user-pill '.$roleClass.'">'.$role.'</span>';
            })

            // ->addColumn('address', function ($user) {
            //     return optional($user->dealer)->address
            //         ?? optional($user->client)->address
            //         ?? $user->address
            //         ?? 'N/A';
            //     return strtoupper($address);
            // })
            ->addColumn('address', function ($user) {

                $address = optional($user->dealer)->address
                    ?? optional($user->client)->address
                    ?? $user->address
                    ?? 'N/A';

                return strtoupper($address);
            })

            ->addColumn('status', function ($user) {
                $distributorProfile = $user->role === User::ROLE_PROVINCIAL_DISTRIBUTOR
                    ? $user->provincialDistributor
                    : $user->ad;
                $status = optional($user->dealer)->status
                    ?? optional($user->client)->status
                    ?? optional($distributorProfile)->status
                    ?? 'N/A';

                $statusText = strtoupper($status);
                $statusClass = strcasecmp($status, 'Active') === 0
                    ? 'is-active'
                    : (strcasecmp($status, 'Inactive') === 0 ? 'is-inactive' : 'is-muted');

                return '<span class="user-pill '.$statusClass.'">'.$statusText.'</span>';
            })

            ->addColumn('actions', function ($user) {
                $currentUser = auth()->user();
                $canEdit = $currentUser && $currentUser->canManageUsers('edit');
                $canAdd = $currentUser && $currentUser->canManageUsers('add');

                $distributorProfile = $user->role === User::ROLE_PROVINCIAL_DISTRIBUTOR
                    ? $user->provincialDistributor
                    : $user->ad;
                $status = optional($user->dealer)->status
                    ?? optional($user->client)->status
                    ?? optional($distributorProfile)->status
                    ?? 'N/A';

                $buttons = [];

                if ($status !== 'Inactive') {
                    if ($user->role === 'Dealer' && $user->dealer) {
                        $buttons[] = '<a href="'.url('view-dealer/'.$user->dealer->id).'" class="btn-custom btn-view-custom" title="View Details"><i class="fas fa-eye"></i></a>';
                    } elseif ($user->role === 'Client' && $user->client) {
                        $buttons[] = '<a href="'.url('view-client/'.$user->client->id).'" class="btn-custom btn-view-custom" title="View Details"><i class="fas fa-eye"></i></a>';
                    } elseif ($user->role === User::ROLE_PROVINCIAL_DISTRIBUTOR && $user->provincialDistributor) {
                        $buttons[] = '<a href="'.route('pd.view', $user->provincialDistributor->id).'" class="btn-custom btn-view-custom" title="View Details"><i class="fas fa-eye"></i></a>';
                    } elseif (in_array($user->role, ['Area Distributor', 'Mega Dealer'], true) && $user->ad) {
                        $buttons[] = '<a href="'.url('view-ad/'.$user->ad->id).'" class="btn-custom btn-view-custom" title="View Details"><i class="fas fa-eye"></i></a>';
                    }
                }

                if ($canEdit) {
                    $buttons[] = '<button type="button" class="btn-custom btn-edit-custom btn-edit-user" data-id="'.$user->id.'" title="Edit User"><i class="fas fa-edit"></i></button>';
                }

                if ($user->supportsAccessControl() && ($canEdit || $canAdd)) {
                    $buttons[] = '<button type="button" class="btn-custom btn-access-custom btn-access-user" data-id="'.$user->id.'" title="Access Control"><i class="fas fa-key"></i></button>';
                }

                return '<div class="action-buttons">'.implode('', $buttons).'</div>';
            })

            ->filter(function ($query) use ($request) {

                if ($request->has('search') && $request->search['value']) {

                    $search = $request->search['value'];

                    $query->where(function ($q) use ($search) {

                        $q->whereRaw(
                            "CONCAT(users.first_name, ' ', users.last_name) LIKE ?",
                            ["%{$search}%"]
                        )
                        ->orWhere('users.name', 'LIKE', "%{$search}%")
                        ->orWhere('users.email', 'LIKE', "%{$search}%")
                        ->orWhere('users.role', 'LIKE', "%{$search}%")
                        ->orWhere('users.address', 'LIKE', "%{$search}%");

                        $q->orWhereHas('dealer', function ($q2) use ($search) {
                            $q2->where('address', 'LIKE', "%{$search}%")
                            ->orWhere('status', 'LIKE', "%{$search}%");
                        });

                        $q->orWhereHas('client', function ($q2) use ($search) {
                            $q2->where('address', 'LIKE', "%{$search}%")
                            ->orWhere('status', 'LIKE', "%{$search}%");
                        });

                    });
                }
            })

            ->rawColumns(['status', 'role', 'actions'])
            ->make(true);
    }

    private function activeAdAreaKeys()
    {
        return AreaAd::query()
            ->join('area_distributors as assigned_ads', 'ad_areas.ad_id', '=', 'assigned_ads.id')
            ->whereRaw("LOWER(TRIM(COALESCE(assigned_ads.status, ''))) = ?", ['active'])
            ->whereNotNull('ad_areas.area_name')
            ->pluck('ad_areas.area_name')
            ->map(function ($areaName) {
                return strtolower(trim((string) $areaName));
            })
            ->filter()
            ->unique()
            ->values();
    }

    private function storeContractAttachments(Request $request)
    {
        if (!$request->hasFile('contract_attachments')) {
            return [];
        }

        $directory = 'uploads/contracts';

        if (!is_dir(public_path($directory))) {
            mkdir(public_path($directory), 0755, true);
        }

        return collect($request->file('contract_attachments'))
            ->filter()
            ->map(function ($file) use ($directory) {
                $filename = 'contract_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path($directory), $filename);

                return $directory . '/' . $filename;
            })
            ->values()
            ->all();
    }
}
