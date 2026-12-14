<?php

namespace App\Services;

use App\TransactionDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionProjects
{
    const CONNECTIONS = ['Project Rise' => 'admin_crms', 'Project Genesis' => 'admin_crms2'];
    private $schemas = [];
    private $fields = ['id', 'date', 'dealer_name', 'customer_name', 'item', 'qty', 'amount', 'points_dealer', 'points_client'];

    public function selected(Request $request)
    {
        $project = $request->input('project', 'Regular');
        abort_unless(is_string($project) && in_array($project, ['Regular', 'Project Rise', 'Project Genesis'], true), 422);
        abort_unless($project === 'Regular' || $request->user()->role === 'Admin', 403);
        return $project;
    }

    private function columns($connection, $table)
    {
        $key = $connection.'.'.$table;
        if (!array_key_exists($key, $this->schemas)) {
            $schema = DB::connection($connection)->getSchemaBuilder();
            $this->schemas[$key] = $schema->hasTable($table) ? $schema->getColumnListing($table) : [];
        }
        return $this->schemas[$key];
    }

    private function value($connection, $table, array $names, $fallback = "''")
    {
        $columns = $this->columns($connection, $table);
        $parts = [];
        foreach ($names as $name) {
            if (in_array($name, $columns, true)) $parts[] = DB::connection($connection)->getQueryGrammar()->wrap($table.'.'.$name);
        }
        return $parts ? 'COALESCE('.implode(', ', $parts).', '.$fallback.')' : $fallback;
    }

    private function name($connection, $table)
    {
        $parts = array_map(function ($name) use ($connection, $table) { return $this->value($connection, $table, [$name]); }, ['first_name', 'middle_name', 'last_name']);
        $fullName = DB::connection($connection)->getDriverName() === 'sqlite'
            ? '('.implode(" || ' ' || ", $parts).')' : 'CONCAT_WS(\' \', '.implode(', ', $parts).')';
        return $this->value($connection, $table, ['name'], 'TRIM('.$fullName.')');
    }

    public function query($project)
    {
        abort_unless(isset(self::CONNECTIONS[$project]), 422);
        $connection = self::CONNECTIONS[$project];
        $db = DB::connection($connection);
        $columns = $this->columns($connection, 'transaction_details');
        $query = $db->table('transaction_details');
        if (!$columns) return null;
        if (in_array('deleted_at', $columns, true)) $query->whereNull('transaction_details.deleted_at');
        $expressions = [
            'id' => $this->value($connection, 'transaction_details', ['id'], '0'),
            'date' => $this->value($connection, 'transaction_details', ['date', 'created_at']),
            'dealer_name' => "''", 'customer_name' => "''",
            'item' => $this->value($connection, 'transaction_details', ['item', 'product', 'product_name']),
            'qty' => $this->value($connection, 'transaction_details', ['qty', 'quantity'], '0'),
            'points_dealer' => $this->value($connection, 'transaction_details', ['points_dealer', 'dealer_points'], '0'),
            'points_client' => $this->value($connection, 'transaction_details', ['points_client', 'customer_points', 'points', 'total_points'], '0'),
        ];
        $storedAmount = $this->value($connection, 'transaction_details', ['amount', 'total_amount'], '0');
        $unitPrice = $this->value($connection, 'transaction_details', ['price', 'unit_price'], '0');
        $hasPrice = array_intersect(['price', 'unit_price'], $columns);
        $expressions['amount'] = $hasPrice ? '('.$expressions['qty'].' * '.$unitPrice.')' : $storedAmount;
        $sellerKey = collect(['dealer_id', 'user_id'])->first(function ($column) use ($columns) { return in_array($column, $columns, true); });
        if ($sellerKey && in_array('id', $this->columns($connection, 'users'), true)) {
            $query->leftJoin('users', 'transaction_details.'.$sellerKey, '=', 'users.id');
            $expressions['dealer_name'] = $this->name($connection, 'users');
        }
        $customerTable = $this->columns($connection, 'clients') ? 'clients' : ($this->columns($connection, 'customers') ? 'customers' : null);
        $customerKey = collect(['client_id', 'customer_id'])->first(function ($column) use ($columns) { return in_array($column, $columns, true); });
        if ($customerTable && $customerKey && in_array('id', $this->columns($connection, $customerTable), true)) {
            $query->leftJoin($customerTable, 'transaction_details.'.$customerKey, '=', $customerTable.'.id');
            $expressions['customer_name'] = $this->name($connection, $customerTable);
        }
        foreach ($expressions as $alias => $expression) $query->selectRaw($expression.' AS '.$db->getQueryGrammar()->wrap($alias));
        return $db->query()->fromSub($query, 'project_transactions');
    }

    public function tabs()
    {
        $tabs = [['label' => 'Regular', 'count' => TransactionDetail::count(), 'unavailable' => false]];
        foreach (self::CONNECTIONS as $project => $connection) {
            try {
                $columns = $this->columns($connection, 'transaction_details');
                $query = DB::connection($connection)->table('transaction_details');
                if (in_array('deleted_at', $columns, true)) $query->whereNull('deleted_at');
                $tabs[] = ['label' => $project, 'count' => $columns ? $query->count() : 0, 'unavailable' => false];
            } catch (\Exception $exception) {
                report($exception);
                $tabs[] = ['label' => $project, 'count' => 0, 'unavailable' => true];
            }
        }
        return $tabs;
    }

    public function summary($project)
    {
        $query = $this->query($project);
        $stats = $query ? $query->selectRaw('COUNT(*) AS total, COALESCE(SUM(amount),0) AS sales, COALESCE(SUM(qty),0) AS qty, COALESCE(SUM(points_dealer + points_client),0) AS points')->first() : null;
        return ['total' => (int) ($stats->total ?? 0), 'sales' => (float) ($stats->sales ?? 0),
            'qty' => (float) ($stats->qty ?? 0), 'points' => (float) ($stats->points ?? 0)];
    }

    private function filtered($query, Request $request)
    {
        $keyword = mb_substr(trim((string) $request->input('search.value', '')), 0, 255);
        if ($keyword !== '') $query->where(function ($match) use ($keyword) {
            foreach ($this->fields as $field) $match->orWhere($field, 'like', '%'.$keyword.'%');
        });
        return $query;
    }

    private function ordered($query, Request $request)
    {
        foreach (array_slice((array) $request->input('order', []), 0, 3) as $order) {
            if (!is_array($order)) continue;
            $index = filter_var($order['column'] ?? null, FILTER_VALIDATE_INT);
            if ($index !== false && isset($this->fields[$index])) $query->orderBy($this->fields[$index], ($order['dir'] ?? '') === 'asc' ? 'asc' : 'desc');
        }
        return $query->orderBy('id', 'desc');
    }

    public function data(Request $request)
    {
        $project = $this->selected($request);
        $query = $this->query($project);
        $total = $query ? (clone $query)->count() : 0;
        $filtered = $query ? $this->filtered($query, $request) : null;
        $filteredCount = $filtered ? (clone $filtered)->count() : 0;
        $length = (int) $request->input('length', 10);
        $length = $length > 0 ? min($length, 100) : 10;
        $rows = $filtered ? $this->ordered($filtered, $request)->offset(max(0, (int) $request->input('start', 0)))->limit($length)->get() : collect();
        return response()->json(['draw' => max(0, (int) $request->input('draw', 0)), 'recordsTotal' => $total,
            'recordsFiltered' => $filteredCount, 'data' => $rows->map(function ($row) { return $this->display($row); })->all()]);
    }

    private function display($row)
    {
        $date = $row->date ? strtotime($row->date) : false;
        $values = [$row->id, $date ? date('M d, Y', $date) : '—', $row->dealer_name ?: '—', $row->customer_name ?: '—', strtoupper($row->item ?: '—'),
            number_format($row->qty, 2), number_format($row->amount, 2), number_format($row->points_dealer, 2), number_format($row->points_client, 2)];
        $sorts = [(int) $row->id, $date ?: 0, $row->dealer_name, $row->customer_name, $row->item,
            (float) $row->qty, (float) $row->amount, (float) $row->points_dealer, (float) $row->points_client];
        return array_map(function ($value, $sort) { return ['display' => e($value), 'sort' => $sort]; }, $values, $sorts);
    }

    public function export(Request $request)
    {
        $project = $this->selected($request);
        $query = $this->query($project);
        $filename = 'transactions-'.strtolower(str_replace(' ', '-', $project)).'.csv';
        return response()->streamDownload(function () use ($query, $request) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['ID', 'Date', 'Dealer', 'Customer', 'Product', 'Quantity', 'Amount (PHP)', 'Dealer points', 'Customer points']);
            if ($query) {
                $this->ordered($this->filtered($query, $request), $request)->chunk(500, function ($rows) use ($output) {
                    foreach ($rows as $row) {
                        $cells = $this->display($row);
                        fputcsv($output, array_map(function ($cell) {
                            $text = html_entity_decode($cell['display'], ENT_QUOTES, 'UTF-8');
                            return preg_match('/^[=+\-@\t\r]/u', $text) ? "'".$text : $text;
                        }, $cells));
                    }
                });
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
