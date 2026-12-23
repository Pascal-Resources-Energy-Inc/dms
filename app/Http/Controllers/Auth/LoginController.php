<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\AreaDistributor;
use App\ProvincialDistributor;
use App\User;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = '/home';

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    // public function login(Request $request)
    // {
    //     $this->validateLogin($request);

    //     if ($this->attemptLogin($request)) {
    //         $user = Auth::user();

    //         if (strtolower($user->role) !== 'admin') {
    //             Auth::logout();

    //             throw ValidationException::withMessages([
    //                 $this->username() => ['The provided credentials are incorrect.'],
    //             ]);
    //         }

    //         return $this->sendLoginResponse($request);
    //     }

    //     return $this->sendFailedLoginResponse($request);
    // }

    public function login(Request $request)
    {
        $request->attributes->set('audit_login_pending', true);
        $request->validate([
            'email' => 'required',
            'password' => 'required',
        ]);

        if (!Auth::attempt($request->only('email', 'password'))) {
            return $this->errorResponse($request, 'Invalid credentials.');
        }

        $user = Auth::user();

        // role check
        if (!$this->validateSelectedRole($request, $user)) {
            app(\App\Services\AuditTrail::class)->record('login_failed', $user, $request, $request->expectsJson() ? 422 : 302, 'Workspace does not match account role');
            Auth::logout();
            return $this->errorResponse($request, 'Invalid role selected.');
        }

        // inactive check
        if ($this->isUserInactive($user)) {
            app(\App\Services\AuditTrail::class)->record('login_failed', $user, $request, $request->expectsJson() ? 422 : 302, 'Account is inactive or distributor assignment is unavailable');
            Auth::logout();
            return $this->errorResponse($request, 'Your account is inactive.');
        }

        return $this->successResponse($request, $user);
    }

    protected function validateSelectedRole($request, $user)
    {
        $selectedRole = strtolower(trim($request->selected_role));
        $userRole = strtolower(trim($user->role));

        if (!$selectedRole) {
            return true;
        }

        if ($selectedRole === $userRole) {
            return true;
        }
        if ($selectedRole === 'mfi' && $user->hasOrganizationAccess()) return true;

        return $selectedRole === 'area distributor'
            && $user->hasAreaDistributorAccess();
    }

    protected function isUserInactive($user)
    {
        if ($user->hasAreaDistributorAccess()) {
            if ($user->is_distributor_personnel && $user->assigned_distributor_user_id) {
                $profile = $user->assignedDistributorProfile();
                return !$profile || strcasecmp((string) $profile->status, 'Active') !== 0;
            }
            $ad = $user->role === User::ROLE_PROVINCIAL_DISTRIBUTOR
                ? ProvincialDistributor::where('user_id', $user->id)->first()
                : AreaDistributor::where('user_id', $user->id)->first();

            return !$ad || strtolower($ad->status ?? '') === 'inactive';
        }

        return false;
    }

    protected function sendFailedLoginResponse(Request $request)
    {
        throw ValidationException::withMessages([
            $this->username() => ['The provided credentials are incorrect.'],
        ]);
    }

    protected function successResponse(Request $request, $user)
    {
        $request->session()->regenerate();
        app(\App\Services\AuditTrail::class)->record('login', $user, $request, $request->expectsJson() ? 200 : 302);
        $redirect = $this->redirectByRole($user);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => $redirect
            ]);
        }

        return redirect($redirect);
    }

    protected function errorResponse(Request $request, $message)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message
            ], 422);
        }

        return back()->withErrors(['email' => $message]);
    }

    protected function redirectByRole($user)
    {
        $permissions = json_decode($user->access_permissions ?? '{}', true);
        if ($user->isDistributorPersonnel() && is_array($permissions) && !empty($permissions)) {
            $navigation = \App\Support\ModulePermissions::personnelNavigation($user);
            foreach ($navigation as $group) {
                foreach ($group['links'] as $link) {
                    if ($link['route']) return route($link['route'], [], false);
                }
            }
            return route('access.unavailable', [], false);
        }
        switch (strtolower($user->role)) {
            case 'admin':
            case 'mfi':
            case 'cooperative':
                return '/';
            case 'area distributor':
            case 'provincial distributor':
                return '/ad-dashboard';
            default:
                return '/dashboard';
        }
    }
}
