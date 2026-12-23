<?php

namespace App\Listeners;

use App\Services\AuditTrail;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

class RecordAuthenticationActivity
{
    public function handle($event)
    {
        if ($event->guard !== 'web') return;
        $request = request();
        if ($event instanceof Failed) {
            app(AuditTrail::class)->record('login_failed', $event->user, $request, $request->expectsJson() ? 422 : 302, 'Invalid credentials');
        } elseif ($event instanceof Logout) {
            // Rejected login attempts are never successful sessions.
            if (!$request->attributes->get('audit_login_pending') && $event->user)
                app(AuditTrail::class)->record('logout', $event->user, $request, 302);
        } elseif ($event instanceof Login && !$request->attributes->get('audit_login_pending')) {
            app(AuditTrail::class)->record('login', $event->user, $request, 302);
        }
    }
}
