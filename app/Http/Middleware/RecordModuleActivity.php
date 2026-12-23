<?php

namespace App\Http\Middleware;

use App\Services\AuditTrail;
use Closure;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class RecordModuleActivity
{
    public function handle($request, Closure $next)
    {
        // DataTable polling, lookups, assets and background API calls are not page visits.
        $track = $request->isMethod('GET') && !$request->ajax() && !$request->expectsJson()
            && strpos((string) $request->header('Accept'), 'text/html') !== false;
        try {
            $response = $next($request);
        } catch (\Throwable $exception) {
            if ($track) $this->record($request, $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500);
            throw $exception;
        }
        if ($track && (strpos((string) $response->headers->get('Content-Type'), 'text/html') !== false || $response->getStatusCode() >= 400))
            $this->record($request, $response->getStatusCode());
        return $response;
    }

    private function record($request, $status)
    {
        if (!$request->user() || !$request->route()) return;
        $name = $request->route()->getName();
        if (in_array($name, ['audit-trail.data', 'audit-trail.show', 'login', 'logout', 'register'], true)
            || preg_match('/^(password[.\-]|verification\.|debugbar\.|ignition\.)/', (string) $name)) return;
        if ($status >= 300 && $status < 400) return;
        app(AuditTrail::class)->record($status === 403 ? 'access_denied' : ($status >= 400 ? 'module_error' : 'module_access'),
            $request->user(), $request, $status);
    }
}
