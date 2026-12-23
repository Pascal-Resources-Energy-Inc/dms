<?php

namespace App\Http\Controllers;

use App\AuditLog;
use App\Services\AuditTrail;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AuditTrailController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeView($request);
        return view('audit_trail.index', ['events'=>AuditTrail::EVENTS, 'modules'=>AuditTrail::modules()]);
    }

    public function data(Request $request)
    {
        $this->authorizeView($request);
        $this->validateFilters($request);
        $this->ensureStorage();
        $query = $this->filteredQuery($request);
        $stats = (clone $query)->selectRaw("COUNT(*) as total,
            COALESCE(SUM(CASE WHEN audits.event = 'login' THEN 1 ELSE 0 END), 0) as signins,
            COALESCE(SUM(CASE WHEN audits.event = 'module_access' THEN 1 ELSE 0 END), 0) as visits,
            COALESCE(SUM(CASE WHEN audits.event IN ('created', 'updated', 'deleted', 'restored') THEN 1 ELSE 0 END), 0) as changes")->first();
        $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $rows = $query->select('audits.*', 'users.name as current_actor_name', 'users.role as current_actor_role')
            ->orderBy('audits.created_at', $direction)->orderBy('audits.id', $direction)
            ->offset((int) $request->input('start', 0))->limit((int) $request->input('length', 25))->get();
        return response()->json([
            'draw'=>(int) $request->input('draw', 0), 'recordsTotal'=>AuditLog::count(),
            'recordsFiltered'=>(int) $stats->total,
            'stats'=>['total'=>(int) $stats->total, 'signins'=>(int) $stats->signins, 'visits'=>(int) $stats->visits, 'changes'=>(int) $stats->changes],
            'data'=>$rows->map(function ($row) { return $this->present($row); })->all(),
        ]);
    }

    public function show(Request $request, $id)
    {
        $this->authorizeView($request);
        $this->ensureStorage();
        $row = $this->baseQuery()->select('audits.*', 'users.name as current_actor_name', 'users.role as current_actor_role')
            ->where('audits.id', $id)->firstOrFail();
        $values = $this->present($row);
        $old = is_array($row->old_values) ? $row->old_values : [];
        $new = is_array($row->new_values) ? $row->new_values : [];
        $changes = [];
        if (in_array($row->event, ['created','updated','deleted','restored'], true)) {
            foreach (array_slice(array_unique(array_merge(array_keys($old), array_keys($new))), 0, 60) as $key) {
                $changes[] = ['field'=>$key, 'before'=>AuditTrail::safeValue($old[$key] ?? null, $key), 'after'=>AuditTrail::safeValue($new[$key] ?? null, $key)];
            }
        }
        $values += [
            'route'=>$row->route_name ?: '—', 'method'=>$row->http_method ?: '—',
            'path'=>AuditTrail::safePath($row->url),
            'status'=>$row->response_status, 'user_agent'=>$row->user_agent ?: '—',
            'changes'=>$changes, 'reason'=>isset($new['reason']) && is_string($new['reason']) ? mb_substr($new['reason'], 0, 500) : null,
        ];
        return response()->json($values);
    }

    private function authorizeView(Request $request)
    {
        abort_unless(AuditTrail::canView($request->user()), 403, 'You do not have permission to view the audit trail.');
    }

    private function ensureStorage()
    {
        $log = new AuditLog;
        abort_unless($log->getConnection()->getSchemaBuilder()->hasColumn($log->getTable(), 'actor_name'),
            503, 'The audit trail is not available yet. Please contact your administrator.');
    }

    private function baseQuery()
    {
        $log = new AuditLog;
        return AuditLog::query()->from($log->getTable().' as audits')->leftJoin('users', function ($join) {
            $join->on('users.id', '=', 'audits.user_id')->where('audits.user_type', '=', User::class);
        });
    }

    private function validateFilters(Request $request)
    {
        $request->validate([
            'draw'=>'nullable|integer|min:0', 'start'=>'nullable|integer|min:0',
            'length'=>'nullable|integer|min:1|max:100', 'search.value'=>'nullable|string|max:200',
            'actor'=>'nullable|string|max:120', 'event'=>['nullable', Rule::in(array_keys(AuditTrail::EVENTS))],
            'module'=>['nullable', Rule::in(AuditTrail::modules()->keys()->all())],
            'from'=>'nullable|date_format:Y-m-d',
            'to'=>'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
            'order.0.dir'=>'nullable|in:asc,desc',
        ]);
    }

    private function filteredQuery(Request $request)
    {
        $query = $this->baseQuery();
        if ($request->filled('from')) $query->where('audits.created_at', '>=', $request->input('from').' 00:00:00');
        if ($request->filled('to')) $query->where('audits.created_at', '<', \Carbon\Carbon::parse($request->input('to'))->addDay()->toDateString().' 00:00:00');
        if ($request->filled('event')) $query->where('audits.event', $request->input('event'));
        if ($request->filled('actor')) {
            $actor = trim($request->input('actor'));
            $query->where(function ($part) use ($actor) {
                $part->where('audits.actor_name', 'like', '%'.$actor.'%')->orWhere('users.name', 'like', '%'.$actor.'%');
                if (ctype_digit($actor)) $part->orWhere('audits.user_id', (int) $actor);
            });
        }
        if ($request->filled('module')) {
            $module = $request->input('module');
            $map = AuditTrail::modelModules();
            $types = collect($map)->filter(function ($key) use ($module) { return $key === $module; })
                ->keys()->map(function ($type) { return 'App\\'.$type; })->all();
            $query->where(function ($part) use ($module, $types, $map) {
                $part->where('audits.module_key', $module);
                if ($types) $part->orWhere(function ($legacy) use ($types) {
                    $legacy->whereNull('audits.module_key')->whereIn('audits.auditable_type', $types);
                });
                if ($module === 'data.records') $part->orWhere(function ($legacy) use ($map) {
                    $legacy->whereNull('audits.module_key')->whereNotIn('audits.auditable_type',
                        array_map(function ($type) { return 'App\\'.$type; }, array_keys($map)));
                });
            });
        }
        $search = trim((string) $request->input('search.value'));
        if ($search !== '') $query->where(function ($part) use ($search) {
            foreach (['audits.actor_name','users.name','audits.actor_role','users.role','audits.module_name','audits.event','audits.ip_address','audits.route_name','audits.auditable_type'] as $column)
                $part->orWhere($column, 'like', '%'.$search.'%');
            if (ctype_digit($search)) $part->orWhere('audits.id', (int) $search)->orWhere('audits.user_id', (int) $search)->orWhere('audits.auditable_id', (int) $search);
        });
        return $query;
    }

    private function present($row)
    {
        $key = AuditTrail::moduleFor($row);
        $recordChange = in_array($row->event, ['created','updated','deleted','restored'], true);
        $failed = in_array($row->event, ['login_failed','access_denied','module_error'], true);
        return [
            'id'=>(int) $row->id, 'date'=>$row->created_at ? $row->created_at->format('M d, Y') : '—',
            'time'=>$row->created_at ? $row->created_at->format('h:i:s A') : '—',
            'actor'=>$row->actor_name ?: ($row->current_actor_name ?: ($row->user_id ? 'User #'.$row->user_id : ($row->event === 'login_failed' ? 'Unknown account' : 'System'))),
            'role'=>$row->actor_role ?: ($row->current_actor_role ?: '—'), 'user_id'=>$row->user_id,
            'event'=>$row->event, 'event_label'=>AuditTrail::EVENTS[$row->event] ?? ucfirst($row->event),
            'module'=>$row->module_name ?: AuditTrail::modules()->get($key, 'Other records'),
            'record'=>$recordChange ? class_basename($row->auditable_type).' #'.$row->auditable_id : ($row->route_name ?: 'Authentication'),
            'ip'=>$row->ip_address ?: '—', 'outcome'=>$failed ? 'Unsuccessful' : 'Successful',
            'tone'=>$failed ? 'danger' : ($row->event === 'module_access' ? 'blue' : ($recordChange ? 'neutral' : 'green')),
        ];
    }
}
