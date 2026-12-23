<?php

namespace App\Services;

use App\AuditLog;
use App\Support\ModulePermissions;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuditTrail
{
    public const EVENTS = [
        'login'=>'Signed in', 'login_failed'=>'Sign-in failed', 'logout'=>'Signed out',
        'module_access'=>'Module opened', 'access_denied'=>'Access denied', 'module_error'=>'Module error',
        'created'=>'Created record', 'updated'=>'Updated record', 'deleted'=>'Deleted record', 'restored'=>'Restored record',
    ];

    public static function modelModules()
    {
        return [
            'User'=>'users.accounts', 'Area'=>'settings.areas', 'Item'=>'settings.items', 'Product'=>'products.catalog',
            'AreaDistributor'=>'distributors.records', 'AreaAd'=>'distributors.records',
            'ProvincialDistributor'=>'distributors.provincial', 'ProvincialDistributorArea'=>'distributors.provincial',
            'Dealer'=>'dealers.records', 'MegaDealer'=>'dealers.mega', 'Client'=>'customers.records',
            'AdPurchaseOrder'=>'purchase_orders.adpo', 'AdPurchaseOrderItem'=>'purchase_orders.adpo',
            'Order'=>'orders.sales_orders', 'OrderDetail'=>'orders.sales_orders', 'TransactionDetail'=>'transactions.sales',
            'InventoryTransfer'=>'inventory_transfers.transfers', 'OtherCharge'=>'charges.records',
            'Voucher'=>'settings.campaigns', 'Reward'=>'settings.rewards', 'Raffle'=>'settings.raffles', 'RaffleEntry'=>'settings.raffles',
            'Mfi'=>'settings.mfis', 'Cooperative'=>'settings.cooperatives', 'Center'=>'data.records',
        ];
    }

    public static function modules()
    {
        return collect(ModulePermissions::modules())->map(function ($module) { return $module['label']; })
            ->put('authentication', 'Authentication')->put('data.records', 'Other records')->sort();
    }

    public function record($event, $user, Request $request, $status = null, $reason = null)
    {
        if (!config('audit.enabled', true)) return;
        $route = $request->route();
        $routeName = $route ? $route->getName() : null;
        $access = ModulePermissions::routeAccess($routeName);
        $authentication = in_array($event, ['login', 'login_failed', 'logout'], true);
        $module = $authentication ? 'authentication' : ($access ? $access[0].'.'.$access[1] : 'data.records');
        $labels = self::modules();
        // Store route templates rather than query strings, credentials, or URL tokens.
        $path = '/'.ltrim($route ? $route->uri() : $request->path(), '/');
        try {
            $log = new AuditLog;
            $log->getConnection()->table($log->getTable())->insert([
                'user_type'=>$user ? get_class($user) : null, 'user_id'=>$user ? $user->id : null,
                'actor_name'=>$user ? mb_substr((string) $user->name, 0, 255) : null,
                'actor_role'=>$user ? mb_substr((string) $user->role, 0, 100) : null,
                'event'=>$event, 'auditable_type'=>User::class, 'auditable_id'=>$user ? $user->id : 0,
                'old_values'=>'[]', 'new_values'=>json_encode($reason ? ['reason'=>$reason] : []),
                'module_key'=>$module, 'module_name'=>$labels->get($module, 'Other records'),
                'route_name'=>mb_substr((string) $routeName, 0, 255), 'http_method'=>$request->method(),
                'response_status'=>$status, 'url'=>$path, 'ip_address'=>$request->ip(),
                'user_agent'=>mb_substr((string) $request->userAgent(), 0, 255), 'tags'=>'activity',
                'created_at'=>now(), 'updated_at'=>now(),
            ]);
        } catch (\Throwable $exception) {
            // A logging outage must not prevent sign-in or normal application work.
            Log::warning('Audit activity could not be recorded.', ['event'=>$event, 'route'=>$routeName, 'exception'=>get_class($exception)]);
        }
    }

    public static function canView($user)
    {
        return $user && $user->role === 'Admin' && ModulePermissions::allows($user, 'users.audit_trail');
    }

    public static function moduleFor($row)
    {
        return $row->module_key ?: (self::modelModules()[class_basename($row->auditable_type)] ?? 'data.records');
    }

    public static function safeValue($value, $key = '', $depth = 0)
    {
        if (preg_match('/password|token|secret|authorization|cookie|otp|signature|private.?key|credential/i', $key)) return '[Redacted]';
        if ($depth > 4) return '[Nested value]';
        if (is_array($value)) {
            $result = [];
            foreach (array_slice($value, 0, 30, true) as $childKey=>$child) $result[$childKey] = self::safeValue($child, (string) $childKey, $depth + 1);
            return $result;
        }
        return is_string($value) ? mb_substr($value, 0, 1500) : $value;
    }

    public static function safePath($url)
    {
        $path = parse_url((string) $url, PHP_URL_PATH) ?: '—';
        return preg_match('~/(password|otp|verify-email|reset-password)/~i', $path) ? '[Protected authentication path]' : $path;
    }
}
