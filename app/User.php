<?php

namespace App;

use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use OwenIt\Auditing\Contracts\Auditable;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use Notifiable;

    /** @var bool|null */
    protected $customerFullNameVisibility;

    public const ROLE_PROVINCIAL_DISTRIBUTOR = 'Provincial Distributor';
    public const ROLE_AREA_DISTRIBUTOR = 'Area Distributor';
    public const ROLE_COOPERATIVE = 'Cooperative';

    protected $fillable = [
        'name', 'email', 'password', 'role', 'serial', 'read_notifications',
        'warehouse', 'delivery_address', 'designation', 'employee_number', 'department', 'approval_types',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $auditExclude = ['password', 'remember_token'];

    protected $casts = [
        'is_distributor_personnel' => 'boolean',
        'email_verified_at' => 'datetime',
        'read_notifications' => 'array',
        'approval_types' => 'array',
    ];

    public function isSuperAdmin(): bool
    {
        return $this->role === 'Admin' && (int) $this->id === 1;
    }

    public function canManageUsers($action = 'add'): bool
    {
        if ($this->isSuperAdmin()) return true;
        if ($this->role !== 'Admin' && !$this->hasOrganizationAccess()) return false;

        $permissions = json_decode($this->access_permissions ?? '{}', true);
        if (is_array($permissions) && !empty($permissions)) {
            return \App\Support\ModulePermissions::allows($this, 'users.accounts', $action);
        }

        return in_array($action, ['add', 'edit', 'delete'], true)
            && $this->{'can_' . $action} === 'on';
    }

    public function dealer()
    {
        return $this->hasOne(Dealer::class, 'user_id');
    }

    public function megaDealer()
    {
        return $this->hasOne(MegaDealer::class, 'user_id');
    }

    public function client()
    {
        return $this->hasOne(Client::class, 'user_id');
    }

    // public function ad()
    // {
    //     return $this->belongsTo(AreaDistributor::class, 'id', 'user_id');
    // }

    // public function ad()
    // {
    //     return $this->hasOne(AreaDistributor::class);
    // }

    public function ad()
    {
        return $this->hasOne(AreaDistributor::class, 'user_id', 'id');
    }

    public function provincialDistributor()
    {
        return $this->hasOne(ProvincialDistributor::class, 'user_id', 'id');
    }

    // Personnel share the selected distributor's profile without owning another
    // distributor or awarded-area record. Their user ID remains their own.
    public function getAdAttribute()
    {
        if ($this->is_distributor_personnel && $this->assigned_distributor_user_id && $this->hasAreaDistributorAccess()) {
            return $this->assignedDistributorProfile() ? $this->assignedDistributor->ad : null;
        }

        return $this->getRelationValue('ad');
    }

    public function getProvincialDistributorAttribute()
    {
        if ($this->is_distributor_personnel && $this->assigned_distributor_user_id && $this->role === self::ROLE_PROVINCIAL_DISTRIBUTOR) {
            return $this->assignedDistributorProfile();
        }

        return $this->getRelationValue('provincialDistributor');
    }

    public function assignedDistributor()
    {
        return $this->belongsTo(self::class, 'assigned_distributor_user_id');
    }

    public function distributorPersonnel()
    {
        return $this->hasMany(self::class, 'assigned_distributor_user_id');
    }

    public function assignedDistributorProfile()
    {
        $owner = $this->assignedDistributor;
        if (!$this->is_distributor_personnel || !$owner || $owner->is_distributor_personnel || $owner->role !== $this->role) {
            return null;
        }

        $profile = $this->role === self::ROLE_PROVINCIAL_DISTRIBUTOR
            ? $owner->provincialDistributor : $owner->ad;

        return $profile && !$profile->deleted_at ? $profile : null;
    }
    
    public function redeemedHistory()
    {
        return $this->hasMany(RedeemedHistory::class);
    }

    /**
     * Provincial Distributors use the same partner portal and permissions as
     * Area Distributors while keeping their distinct stored role.
     */
    public function hasAreaDistributorAccess(): bool
    {
        return in_array($this->role, [
            self::ROLE_AREA_DISTRIBUTOR,
            self::ROLE_PROVINCIAL_DISTRIBUTOR,
        ], true);
    }

    public function isDistributorPersonnel(): bool
    {
        return $this->hasAreaDistributorAccess() && (bool) $this->is_distributor_personnel;
    }

    public function supportsAccessControl(): bool
    {
        return $this->role === 'Admin' || $this->hasOrganizationAccess() || $this->isDistributorPersonnel();
    }

    public function hasOrganizationAccess(): bool
    {
        return in_array(strtolower(trim((string) $this->role)), ['mfi', 'cooperative'], true);
    }

    public function raffleEntries()
    {
        return $this->hasMany(RaffleEntry::class);
    }

    /**
     * Customer names remain visible for every role except organization accounts whose
     * assigned MFI or cooperative explicitly disables full-name visibility.
     */
    public function canViewCustomerFullNames(): bool
    {
        if ($this->customerFullNameVisibility !== null) {
            return $this->customerFullNameVisibility;
        }

        if (!$this->hasOrganizationAccess()) {
            return $this->customerFullNameVisibility = true;
        }

        $mfiName = strtoupper(trim((string) ($this->mfi_type ?? '')));
        if ($mfiName === '') {
            return $this->customerFullNameVisibility = false;
        }

        return $this->customerFullNameVisibility = app(\App\Services\OrganizationDirectory::class)->showsCustomerNames($mfiName, $this->role);
    }

    public function customerNameForDisplay($fullName): string
    {
        $fullName = trim(preg_replace('/\s+/u', ' ', (string) $fullName));

        if ($fullName === '' || $fullName === '-') {
            return '-';
        }

        if ($this->canViewCustomerFullNames()) {
            return $fullName;
        }

        return collect(preg_split('/\s+/u', $fullName))
            ->filter()
            ->map(function ($namePart) {
                return mb_strtoupper(mb_substr($namePart, 0, 1)) . '•••';
            })
            ->implode(' ');
    }
}
