<?php

namespace App\Services;

use App\Client;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerDirectory
{
    private $sources = [];

    public function hasProjects(User $user)
    {
        return in_array($user->role, ['Admin', User::ROLE_PROVINCIAL_DISTRIBUTOR, User::ROLE_AREA_DISTRIBUTOR], true);
    }

    private function source($key)
    {
        if (array_key_exists($key, $this->sources)) return $this->sources[$key];
        $connection = $key === 'Regular' ? ((new Client)->getConnectionName() ?: config('database.default')) : $key;
        $db = DB::connection($connection);
        $schema = $db->getSchemaBuilder();
        $table = $schema->hasTable('clients') ? 'clients' : ($key !== 'Regular' && $schema->hasTable('customers') ? 'customers' : null);
        return $this->sources[$key] = $table ? [
            'db' => $db, 'table' => $table, 'columns' => $schema->getColumnListing($table), 'remote' => $key !== 'Regular',
        ] : null;
    }

    private function column(array $source, array $names, $fallback = "''")
    {
        $columns = array_filter($names, function ($name) use ($source) { return in_array($name, $source['columns'], true); });
        if (!$columns) return $fallback;
        $expressions = array_map(function ($name) use ($source) {
            return $source['db']->getQueryGrammar()->wrap($source['table'].'.'.$name);
        }, array_values($columns));
        return 'COALESCE('.implode(', ', $expressions).', '.$fallback.')';
    }

    private function concat(array $source, array $parts)
    {
        return $source['db']->getDriverName() === 'sqlite' ? '('.implode(' || ', $parts).')' : 'CONCAT('.implode(', ', $parts).')';
    }

    private function status(array $source)
    {
        $status = $this->column($source, ['status'], $source['remote'] ? "'Active'" : "''");
        return "CASE WHEN LOWER(TRIM($status)) = 'active' THEN 'Active' ELSE 'Inactive' END";
    }

    private function base(array $source, array $areas = null)
    {
        $query = $source['db']->table($source['table']);
        if ($source['remote'] && in_array('deleted_at', $source['columns'], true)) $query->whereNull($source['table'].'.deleted_at');
        if ($areas !== null) {
            if (!in_array('area', $source['columns'], true) || !$areas) return $query->whereRaw('1 = 0');
            $query->whereIn(DB::raw('LOWER(TRIM('.$source['db']->getQueryGrammar()->wrap($source['table'].'.area').'))'),
                array_map(function ($area) { return mb_strtolower(trim($area)); }, $areas));
        }
        return $query;
    }

    public function summary(User $user, array $areas = null)
    {
        $counts = ['Regular' => 0, 'admin_crms' => 0, 'admin_crms2' => 0];
        $active = 0; $inactive = 0;
        foreach ($this->hasProjects($user) ? array_keys($counts) : ['Regular'] as $key) {
            try {
                $source = $this->source($key);
                if (!$source) continue;
                $status = $this->status($source);
                $stats = $this->base($source, $areas)->selectRaw("COUNT(*) AS total, SUM(CASE WHEN ($status) = 'Active' THEN 1 ELSE 0 END) AS active")->first();
                $counts[$key] = (int) $stats->total;
                $active += (int) $stats->active;
                $inactive += (int) $stats->total - (int) $stats->active;
            } catch (\Exception $exception) {
                if ($key === 'Regular') throw $exception;
                report($exception);
            }
        }
        return ['customerSourceCounts' => $counts, 'totalCustomers' => array_sum($counts),
            'activeCustomers' => $active, 'inactiveCustomers' => $inactive];
    }

    private function points($query, array $source)
    {
        $db = $source['db']; $schema = $db->getSchemaBuilder();
        $columns = $schema->hasTable('transaction_details') ? $schema->getColumnListing('transaction_details') : [];
        $points = collect($source['remote'] ? ['points_client', 'customer_points', 'points', 'total_points'] : ['points_client'])
            ->first(function ($column) use ($columns) { return in_array($column, $columns, true); });
        $foreignKey = collect($source['remote'] ? ['client_id', 'customer_id', 'user_id'] : ['client_id'])
            ->first(function ($column) use ($columns) { return in_array($column, $columns, true); });
        $customerKey = $foreignKey === 'user_id' ? 'user_id' : 'id';
        if (!$points || !$foreignKey || !in_array($customerKey, $source['columns'], true)) return '0';
        $totals = $db->table('transaction_details')->select($foreignKey)
            ->selectRaw('SUM('.$db->getQueryGrammar()->wrap($points).') AS points_total')
            ->whereNotNull($foreignKey)->groupBy($foreignKey);
        if ($source['remote']) {
            $totals->where($foreignKey, '<>', '0');
            if (in_array('deleted_at', $columns, true)) $totals->whereNull('deleted_at');
        }
        $query->leftJoinSub($totals, 'directory_customer_points', $source['table'].'.'.$customerKey, '=', 'directory_customer_points.'.$foreignKey);
        return 'COALESCE(directory_customer_points.points_total, 0)';
    }

    private function rowsQuery(array $source, array $areas = null)
    {
        $db = $source['db']; $query = $this->base($source, $areas);
        $fields = [];
        foreach (['id', 'area', 'center', 'spo', 'street_address', 'location_barangay', 'location_city', 'location_province', 'postal_code', 'address'] as $field) {
            $fields[$field] = $this->column($source, [$field]);
        }
        $fields['reference'] = $this->column($source, ['client_reference', 'customer_reference'], $this->concat($source, ["'CRM-'", $fields['id']]));
        $nameParts = array_map(function ($field) use ($source) { return $this->column($source, [$field]); }, ['first_name', 'middle_name', 'last_name']);
        $fields['customer_name'] = $this->column($source, ['name'], 'TRIM('.$this->concat($source, [$nameParts[0], "' '", $nameParts[1], "' '", $nameParts[2]]).')');
        $fields['contact'] = $this->column($source, ['number', 'phone_number', 'contact_number']);
        $fields['email'] = $this->column($source, ['email_address', 'email']);
        $fields['status'] = $this->status($source);
        $fields['serial'] = $this->column($source, ['serial_number']);
        $schema = $db->getSchemaBuilder();
        $stoveColumns = $schema->hasTable('stoves') ? $schema->getColumnListing('stoves') : [];
        if (in_array('serial_number', $source['columns'], true) && in_array('id', $stoveColumns, true) && in_array('serial_number', $stoveColumns, true)) {
            $query->leftJoin('stoves', $source['table'].'.serial_number', '=', 'stoves.id');
            $fields['serial'] = 'COALESCE(stoves.serial_number, '.($source['remote'] ? $fields['serial'] : "''").')';
        }
        $fields['points'] = $this->points($query, $source);
        // Search the displayed address components without loading customer profiles or purchases.
        $addressParts = [];
        foreach (['street_address', 'location_barangay', 'location_city', 'location_province', 'postal_code', 'address'] as $field) {
            $addressParts[] = $fields[$field]; $addressParts[] = "' '";
        }
        $fields['address_search'] = $this->concat($source, $addressParts);
        foreach ($fields as $alias => $expression) $query->selectRaw($expression.' AS '.$db->getQueryGrammar()->wrap($alias));
        return $db->query()->fromSub($query, 'customer_directory');
    }

    public function data(Request $request, array $areas = null)
    {
        $projects = $this->hasProjects($request->user());
        $tab = $request->input('tab', $projects ? 'Regular' : 'All');
        abort_unless(is_string($tab) && in_array($tab, ['Regular', 'admin_crms', 'admin_crms2', 'All', 'Active', 'Inactive'], true), 422);
        abort_unless($projects || !in_array($tab, ['admin_crms', 'admin_crms2'], true), 403);
        $key = in_array($tab, ['admin_crms', 'admin_crms2'], true) ? $tab : 'Regular';
        $draw = max(0, (int) $request->input('draw', 0));
        $source = $this->source($key);
        if (!$source) return response()->json(['draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        $base = $this->base($source, $areas);
        if (in_array($tab, ['Active', 'Inactive'], true)) $base->whereRaw('('.$this->status($source).') = ?', [$tab]);
        $total = $base->count();
        $query = $this->rowsQuery($source, $areas);
        if (in_array($tab, ['Active', 'Inactive'], true)) $query->where('status', $tab);
        $canSeeNames = $request->user()->canViewCustomerFullNames();
        $fields = ['reference', 'customer_name', 'contact', 'email', 'serial', 'address_search', 'points', $areas !== null ? 'area' : 'center', 'spo', 'status'];
        $keyword = mb_substr(trim((string) $request->input('search.value', '')), 0, 255);
        if ($keyword !== '') {
            $query->where(function ($match) use ($fields, $keyword, $canSeeNames) {
                foreach ($fields as $field) {
                    // Never search hidden full names for MFI accounts.
                    if ($field === 'customer_name' && !$canSeeNames) continue;
                    $match->orWhere($field, 'like', '%'.$keyword.'%');
                }
            });
        }
        $filtered = $keyword === '' ? $total : (clone $query)->count();
        foreach (array_slice((array) $request->input('order', []), 0, 3) as $order) {
            if (!is_array($order)) continue;
            $column = filter_var($order['column'] ?? null, FILTER_VALIDATE_INT);
            if ($column === false || !isset($fields[$column]) || ($column === 1 && !$canSeeNames)) continue;
            $query->orderBy($fields[$column], ($order['dir'] ?? '') === 'desc' ? 'desc' : 'asc');
        }
        $query->orderBy('id');
        $length = (int) $request->input('length', 10);
        $length = $length > 0 ? min($length, 100) : 10;
        $rows = $query->offset(max(0, (int) $request->input('start', 0)))->limit($length)->get();
        return response()->json(['draw' => $draw, 'recordsTotal' => $total, 'recordsFiltered' => $filtered,
            'data' => $rows->map(function ($row) use ($key, $request, $areas) { return $this->displayRow($row, $key, $request->user(), $areas !== null); })->all()]);
    }

    private function displayRow($row, $key, User $user, $distributor)
    {
        $url = $key === 'Regular' ? url('view-client/'.$row->id) : url('admin-crm-customer/'.$key.'/'.$row->id);
        $address = strtoupper(trim(implode(', ', array_filter([$row->street_address, $row->location_barangay, $row->location_city, $row->location_province])).' '.$row->postal_code));
        return [
            'reference' => '<span class="customer-ref">'.e(mb_strtoupper($row->reference)).'</span>',
            'customer' => '<a href="'.e($url).'" class="customer-link">'.e(mb_strtoupper($user->customerNameForDisplay($row->customer_name))).'</a>',
            'contact' => e($row->contact ?: '-'), 'email' => e(mb_strtoupper($row->email ?: '-')), 'serial' => e($row->serial ?: '-'),
            'address' => '<div class="customer-muted">'.e($address ?: ($row->address ?: '-')).'</div>',
            'points' => '<span class="customer-points">'.number_format((float) $row->points).'</span>',
            'territory' => e(mb_strtoupper(($distributor ? $row->area : $row->center) ?: '-')), 'spo' => e(mb_strtoupper($row->spo ?: '-')),
            'status' => '<span class="customer-status '.($row->status === 'Active' ? 'is-active' : 'is-inactive').'">'.e($row->status).'</span>',
            'action' => '<a href="'.e($url).'" class="customer-action-btn" title="View customer"><i class="ti ti-eye"></i></a>',
        ];
    }
}
