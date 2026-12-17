<?php

namespace App\Http\Controllers;
use App\TransactionDetail;
use App\OrderDetail;
use App\Item;
use App\Client;
use App\Dealer;
use App\MegaDealer;
use App\AreaAd;
use App\Services\TransactionProjects;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use RealRashid\SweetAlert\Facades\Alert;
class TransactionController extends Controller
{
    //

    public function index(Request $request)
    {
        $projects = new TransactionProjects;
        $selectedProject = $projects->selected($request);
        $projectTabs = auth()->user()->role === 'Admin' ? $projects->tabs() : [];
        if ($selectedProject !== 'Regular') {
            $projectLoadError = false;
            try {
                $summary = $projects->summary($selectedProject);
            } catch (\Exception $exception) {
                report($exception);
                $projectLoadError = true;
                $summary = ['total' => 0, 'sales' => 0, 'qty' => 0, 'points' => 0];
            }
            return view('transactions', [
                'transactions' => collect(), 'items' => collect(), 'customers' => collect(), 'dealers' => collect(),
                'selectedProject' => $selectedProject, 'projectTabs' => $projectTabs,
                'transactionSummary' => $summary, 'projectLoadError' => $projectLoadError,
            ]);
        }
        $customers = Client::where('status', 'Active')->whereHas('serial')->get();
        $items = Item::get();
        $dealers = Dealer::get();
         $transactions = [];
        //  dd(auth()->user());
        if(auth()->user()->role == "Admin")
        {
            $transactions = TransactionDetail::with(['dealer', 'customer'])->get();
        }
        elseif(auth()->user()->role == "Dealer")
        {
            $transactions = TransactionDetail::with(['dealer', 'customer'])->where('dealer_id',auth()->user()->id)->get();
        }
        return view('transactions',
            array(
                'transactions' => $transactions,
                'items' => $items,
                'customers' => $customers,
                'dealers' => $dealers,
                'selectedProject' => $selectedProject,
                'projectTabs' => $projectTabs,
            )
        );
    }

    public function projectData(Request $request)
    {
        $projects = new TransactionProjects;
        abort_unless(isset(TransactionProjects::CONNECTIONS[$projects->selected($request)]), 422);
        try {
            return $projects->data($request);
        } catch (\Exception $exception) {
            report($exception);
            return response()->json(['error' => 'Unable to load transactions. Please try again.'], 503);
        }
    }

    public function projectExport(Request $request)
    {
        $projects = new TransactionProjects;
        abort_unless(isset(TransactionProjects::CONNECTIONS[$projects->selected($request)]), 422);
        return $projects->export($request);
    }

    public function adTransactions(Request $request)
    {
        $user = auth()->user();
        $centers = optional($user->ad)
            ->areas
            ? $user->ad->areas->pluck('area_name')->toArray()
            : [];

        $dealers = Dealer::whereIn('area', $centers)->get();
        
        $dealerCenters = $dealers->pluck('center')->filter()->unique()->values()->toArray();
        $customers = Client::where('status', 'Active')
            ->whereHas('serial')
            ->when(!empty($dealerCenters), function ($q) use ($dealerCenters) {
                $q->whereIn('center', $dealerCenters);
            })
            ->get();
        $items = Item::get();

        $adUser = optional(auth()->user()->ad)->id;
        $pendingOrdersCount = OrderDetail::where('ad_id', $adUser)
            ->where('status', 'Pending')
            ->count();
        
        $transactions = [];

        $transactions = TransactionDetail::whereHas('adDealer', function($q) use ($centers) {
            $q->whereIn('area', $centers);
        })->get();

        return view('area_distributor.transactions',
            array(
                'transactions' => $transactions,
                'items' => $items,
                'customers' => $customers,
                'dealers' => $dealers,
                'pendingOrdersCount' => $pendingOrdersCount
            )
        );
    }

    public function customerAds(Request $request)
    {
        $user = auth()->user();

        if ($user->role !== 'Admin' && !$user->hasAreaDistributorAccess()) {
            abort(403);
        }

        $projects = collect(['Regular', 'Project Rise', 'Project Genesis']);
        $selectedProject = $projects->contains($request->input('project'))
            ? $request->input('project')
            : 'Regular';

        if ($user->hasAreaDistributorAccess()) {
            $profile = $user->role === 'Provincial Distributor' ? $user->provincialDistributor : $user->ad;
            if ($profile) $profile->load('areas');
            $areas = app(\App\Services\DistributorTerritories::class)->areaAwards($profile);
        } else {
            $areas = AreaAd::get(['project_type', 'area_name']);
        }
        $assignedAreas = $areas->pluck('area_name')->filter()->unique()->values();

        if ($selectedProject !== 'Regular') {
            $connection = $selectedProject === 'Project Rise' ? 'admin_crms' : 'admin_crms2';
            // Older awarded areas have no project tag. The CRM connection identifies
            // their project; a missing tag must not hide their dealer transactions.
            $assignedProjectAreas = $areas->filter(function ($area) use ($selectedProject) {
                return blank($area->project_type) || $area->project_type === $selectedProject;
            })->pluck('area_name')->filter()->unique()->values();
            $remoteData = $this->crmCustomerTransactions(
                $request,
                $connection,
                $assignedProjectAreas,
                $assignedAreas
            );

            return view('area_distributor.customer_transactions', [
                'transactions' => $remoteData['transactions'],
                'items' => collect(),
                'customers' => $remoteData['customers'],
                'dealers' => $remoteData['dealers'],
                'projects' => $projects,
                'selectedProject' => $selectedProject,
                'pendingOrdersCount' => $this->pendingAdPurchaseOrdersCount($user),
            ]);
        }

        $regularAreas = $areas->filter(function ($area) {
                return blank($area->project_type) || $area->project_type === 'Regular';
            })
            ->pluck('area_name')
            ->filter()
            ->unique()
            ->values();

        $applyProjectFilter = function ($query) use ($user, $assignedAreas, $regularAreas) {
            if ($user->hasAreaDistributorAccess()) {
                if ($assignedAreas->isEmpty()) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $this->whereOverviewTextIn($query, 'area', $assignedAreas);
            }

            $query->where(function ($dealerQuery) use ($regularAreas) {
                $dealerQuery->where('dealer_type', 'Regular');

                if ($regularAreas->isNotEmpty()) {
                    $this->whereOverviewTextIn($dealerQuery, 'area', $regularAreas, 'or');
                }
            });
        };

        $dealersQuery = Dealer::with('user');
        $applyProjectFilter($dealersQuery);
        $megaDealersQuery = MegaDealer::with('user');
        $applyProjectFilter($megaDealersQuery);

        $dealers = $megaDealersQuery->get()->concat($dealersQuery->get())
            ->filter(function ($dealer) { return filled($dealer->user_id); })
            ->unique('user_id')->sortBy('name')->values()
            ->map(function ($dealer) {
                $dealer->seller_type = $dealer instanceof MegaDealer || optional($dealer->user)->role === 'Mega Dealer'
                    ? 'Mega Dealer' : 'Dealer';
                return $dealer;
            });

        $dealerCenters = $dealers->pluck('center')->filter()->unique()->values()->toArray();
        $customersQuery = Client::where('status', 'Active')->whereHas('serial');

        if (!empty($dealerCenters)) {
            $this->whereOverviewTextIn($customersQuery, 'center', $dealerCenters);
        } else {
            $customersQuery->whereRaw('1 = 0');
        }

        $customers = $customersQuery->orderBy('name')->get();
        $items = Item::orderBy('item')->get();

        $transactionsQuery = TransactionDetail::with('customer')
            ->whereIn('dealer_id', $dealers->pluck('user_id'))
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('dealer')) {
            $transactionsQuery->where('dealer_id', $request->input('dealer'));
        }

        if ($request->filled('customer')) {
            $transactionsQuery->where('client_id', $request->input('customer'));
        }

        if ($request->filled('date_from')) {
            $transactionsQuery->whereDate('date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $transactionsQuery->whereDate('date', '<=', $request->input('date_to'));
        }

        $transactions = $transactionsQuery->get();
        $dealersById = $dealers->keyBy('user_id');
        foreach ($transactions as $transaction) {
            $transaction->setRelation('dealer', $dealersById->get($transaction->dealer_id));
        }
        $customers = $customers->concat($transactions->pluck('customer')->filter())
            ->unique('id')->sortBy('name')->values();

        $pendingOrdersCount = $this->pendingAdPurchaseOrdersCount($user);

        return view('area_distributor.customer_transactions', array(
            'transactions' => $transactions,
            'items' => $items,
            'customers' => $customers,
            'dealers' => $dealers,
            'projects' => $projects,
            'selectedProject' => $selectedProject,
            'pendingOrdersCount' => $pendingOrdersCount
        ));
    }

    private function crmCustomerTransactions(Request $request, $connection, $allowedAreas, $centerChiefAreas = null)
    {
        try {
            $schema = DB::connection($connection)->getSchemaBuilder();

            $hasDealers = $schema->hasTable('dealers');
            $hasMegaDealers = $schema->hasTable('mega_dealers');
            $hasCenterChiefs = $schema->hasTable('center_chiefs')
                && $schema->hasColumn('center_chiefs', 'user_id')
                && $schema->hasColumn('center_chiefs', 'name');

            if (!$schema->hasTable('transaction_details') || (!$hasDealers && !$hasMegaDealers && !$hasCenterChiefs)) {
                return ['transactions' => collect(), 'customers' => collect(), 'dealers' => collect()];
            }

            $transactionTable = 'transaction_details';
            $dealerColumn = $this->firstExistingColumn($schema, $transactionTable, ['dealer_id', 'user_id']);
            $customerColumn = $this->firstExistingColumn($schema, $transactionTable, ['client_id', 'customer_id']);

            if (!$dealerColumn || !$customerColumn) {
                return ['transactions' => collect(), 'customers' => collect(), 'dealers' => collect()];
            }

            $dealers = collect();
            foreach (['mega_dealers' => 'Mega Dealer', 'dealers' => 'Dealer'] as $table => $sellerType) {
                if (!$schema->hasTable($table)) {
                    continue;
                }
                $dealerQuery = DB::connection($connection)->table($table);

                if ($schema->hasColumn($table, 'deleted_at')) {
                    $dealerQuery->whereNull('deleted_at');
                }

                if (auth()->user()->hasAreaDistributorAccess()) {
                    $areaColumn = $this->firstExistingColumn($schema, $table, ['area', 'sales_territory']);
                    if ($allowedAreas->isEmpty() || !$areaColumn) {
                        $dealerQuery->whereRaw('1 = 0');
                    } else {
                        $this->whereOverviewTextIn($dealerQuery, $areaColumn, $allowedAreas);
                    }
                }

                $dealers = $dealers->concat($dealerQuery->get()->map(function ($dealer) use ($sellerType) {
                    // Transaction seller IDs reference users, not profile row IDs.
                    // Only older schemas without a user link fall back to the row ID.
                    $dealer->user_id = $dealer->user_id ?? $dealer->id;
                    $dealer->name = $dealer->name ?? '-';
                    $dealer->seller_type = $sellerType;

                    return $dealer;
                }));
            }

            // Some CRM versions still keep mega dealer profiles in dealers.
            if ($dealers->isNotEmpty() && $schema->hasTable('users') && $schema->hasColumn('users', 'role')) {
                $megaDealerUserIds = DB::connection($connection)->table('users')
                    ->whereIn('id', $dealers->pluck('user_id'))->where('role', 'Mega Dealer')->pluck('id')->all();
                foreach ($dealers as $dealer) {
                    if (in_array($dealer->user_id, $megaDealerUserIds)) {
                        $dealer->seller_type = 'Mega Dealer';
                    }
                }
            }

            $centerChiefs = collect();
            if ($hasCenterChiefs) {
                $centerChiefQuery = DB::connection($connection)->table('center_chiefs');
                $centerChiefAreas = $centerChiefAreas ?: $allowedAreas;

                if ($schema->hasColumn('center_chiefs', 'deleted_at')) {
                    $centerChiefQuery->whereNull('deleted_at');
                }

                if (auth()->user()->hasAreaDistributorAccess()) {
                    if ($centerChiefAreas->isEmpty() || !$schema->hasColumn('center_chiefs', 'area')) {
                        $centerChiefQuery->whereRaw('1 = 0');
                    } else {
                        $this->whereOverviewTextIn($centerChiefQuery, 'area', $centerChiefAreas);
                    }
                }

                $centerChiefs = $centerChiefQuery->get()->map(function ($centerChief) {
                    $centerChief->user_id = $centerChief->user_id ?? $centerChief->id;
                    $centerChief->name = $centerChief->name ?? '-';
                    $centerChief->seller_type = 'Center Chief';

                    return $centerChief;
                })->values();
            }

            $dealers = $dealers->concat($centerChiefs)
                ->filter(function ($seller) { return filled($seller->user_id); })
                ->unique('user_id')
                ->sortBy('name')
                ->values();
            $dealerIds = $dealers->pluck('user_id');

            if ($dealerIds->isEmpty()) {
                return ['transactions' => collect(), 'customers' => collect(), 'dealers' => $dealers];
            }

            $transactionsQuery = DB::connection($connection)->table($transactionTable)
                ->whereIn($dealerColumn, $dealerIds);

            if ($request->filled('dealer')) {
                $transactionsQuery->where($dealerColumn, $request->input('dealer'));
            }

            if ($schema->hasColumn($transactionTable, 'deleted_at')) {
                $transactionsQuery->whereNull('deleted_at');
            }

            if ($request->filled('customer')) {
                $transactionsQuery->where($customerColumn, $request->input('customer'));
            }

            $dateColumn = $this->firstExistingColumn($schema, $transactionTable, ['date', 'created_at']);

            if ($dateColumn && $request->filled('date_from')) {
                $transactionsQuery->whereDate($dateColumn, '>=', $request->input('date_from'));
            }

            if ($dateColumn && $request->filled('date_to')) {
                $transactionsQuery->whereDate($dateColumn, '<=', $request->input('date_to'));
            }

            if ($dateColumn) {
                $transactionsQuery->orderBy($dateColumn, 'desc');
            }

            if ($schema->hasColumn($transactionTable, 'id')) {
                $transactionsQuery->orderBy('id', 'desc');
            }

            $transactions = $transactionsQuery->get();
            $customerTable = $schema->hasTable('clients') ? 'clients' : ($schema->hasTable('customers') ? 'customers' : null);
            $customerIds = $transactions->pluck($customerColumn)->filter()->unique()->values();
            $customers = collect();

            if ($customerTable && $customerIds->isNotEmpty()) {
                $customerQuery = DB::connection($connection)->table($customerTable)->whereIn('id', $customerIds);

                if ($schema->hasColumn($customerTable, 'deleted_at')) {
                    $customerQuery->whereNull('deleted_at');
                }

                $currentUser = auth()->user();
                $customers = $customerQuery->get()->map(function ($customer) use ($currentUser) {
                    $customer->name = $customer->name ?? trim(collect([
                        $customer->first_name ?? null,
                        $customer->last_name ?? null,
                    ])->filter()->implode(' ')) ?: '-';
                    $customer->name = $currentUser
                        ? $currentUser->customerNameForDisplay($customer->name)
                        : '-';

                    return $customer;
                })->values();
            }

            $dealersById = $dealers->keyBy('user_id');
            $customersById = $customers->keyBy('id');

            $transactions = $transactions->map(function ($transaction) use ($dealerColumn, $customerColumn, $dealersById, $customersById) {
                $quantity = (float) ($transaction->qty ?? $transaction->quantity ?? 0);
                $amount = (float) ($transaction->amount ?? $transaction->total_amount ?? 0);

                $transaction->dealer = $dealersById->get($transaction->{$dealerColumn}) ?: (object) ['name' => '-'];
                $transaction->customer = $customersById->get($transaction->{$customerColumn}) ?: (object) ['name' => '-'];
                $transaction->date = $transaction->date ?? ($transaction->created_at ?? null);
                $transaction->item = $transaction->item ?? ($transaction->product ?? ($transaction->product_name ?? '-'));
                $transaction->qty = $quantity;
                $transaction->price = $transaction->price ?? ($quantity > 0 && $amount > 0 ? $amount / $quantity : 0);

                return $transaction;
            })->values();

            return compact('transactions', 'customers', 'dealers');
        } catch (\Exception $exception) {
            report($exception);
            return ['transactions' => collect(), 'customers' => collect(), 'dealers' => collect()];
        }
    }

    private function whereOverviewTextIn($query, $column, $values, $boolean = 'and')
    {
        $connection = $query->getConnection();

        // Older dealer/client columns are latin1 while awarded areas and newer
        // profiles use utf8mb4. Compare in Unicode without altering stored data.
        if ($connection->getDriverName() === 'mysql') {
            $wrapped = $connection->getQueryGrammar()->wrap($column);
            $column = DB::raw('CONVERT('.$wrapped.' USING utf8mb4) COLLATE utf8mb4_unicode_ci');
        }

        return $query->whereIn($column, $values, $boolean);
    }

    private function firstExistingColumn($schema, $table, array $columns)
    {
        return collect($columns)->first(function ($column) use ($schema, $table) {
            return $schema->hasColumn($table, $column);
        });
    }

    private function pendingAdPurchaseOrdersCount($user)
    {
        return OrderDetail::where('ad_id', optional($user->ad)->id)
            ->where('status', 'Pending')
            ->count();
    }

    public function store(Request $request)
    {
        // dd($request->all());
        $item = Item::findOrfail($request->item_id);
        
        $transaction = new TransactionDetail;
        $transaction->item = $item->item;
        $transaction->points_dealer = $item->dealer_points * $request->qty;
        $transaction->points_client = $item->customer_points * $request->qty;
        $transaction->item_description = $item->item_description;
        $transaction->qty = $request->qty;
        $transaction->price = $item->price;
        $transaction->client_id = $request->customer_id;
        $transaction->date = date('Y-m-d');
        $transaction->dealer_id = auth()->user()->id;
        $transaction->created_by = auth()->user()->id;
        $transaction->save();


        Alert::success('Successfully Save')->persistent('Dismiss');
        return back();
    }

    public function storeAd(Request $request)
    {
        $request->validate([
            'dealer' => 'required|integer',
            'customer_id' => 'required|integer',
            'item_id' => 'required|integer',
            'qty' => 'required|numeric|min:1',
            'date' => 'nullable|date',
        ]);

        $user = auth()->user();
        $areas = optional($user->ad)
            ->areas
            ? $user->ad->areas->pluck('area_name')->toArray()
            : [];

        $dealer = Dealer::where('user_id', $request->dealer)
            ->whereIn('area', $areas)
            ->first();
        $dealer = $dealer ?: MegaDealer::where('user_id', $request->dealer)
            ->whereIn('area', $areas)
            ->firstOrFail();

        $customer = Client::where('status', 'Active')
            ->whereHas('serial')
            ->where('id', $request->customer_id)
            ->where('center', $dealer->center)
            ->firstOrFail();

        $item = Item::findOrFail($request->item_id);

        $transaction = new TransactionDetail;
        $transaction->item = $item->item;
        $transaction->points_dealer = $item->dealer_points * $request->qty;
        $transaction->points_client = $item->customer_points * $request->qty;
        $transaction->item_description = $item->item_description;
        $transaction->qty = $request->qty;
        $transaction->price = $item->price;
        $transaction->client_id = $customer->id;
        $transaction->dealer_id = $dealer->user_id;
        $transaction->date = $request->date ?: date('Y-m-d');
        $transaction->created_by = $user->id;
        $transaction->save();

        Alert::success('Successfully Save')->persistent('Dismiss');
        return back();
    }
    
    public function storeAdmin(Request $request)
    {
        // dd($request->all());
        $item = Item::findOrfail($request->item_id);


        $transaction = new TransactionDetail;
        $transaction->item = $item->item;
        $transaction->points_dealer = $item->dealer_points * $request->qty;
        $transaction->points_client = $item->customer_points * $request->qty;
        $transaction->item_description = $item->item_description;
        $transaction->qty = $request->qty;
        $transaction->price = $item->price;
        $transaction->client_id = $request->customer_id;
        $transaction->dealer_id = $request->dealer;
        $transaction->date = $request->date;
        $transaction->created_by = auth()->user()->id;
        $transaction->save();


         Alert::success('Successfully Save')->persistent('Dismiss');
        return back();
    }

  public function destroy($id)
    {
        try {
            if (!is_numeric($id) || $id <= 0) {
                return response()->json(['error' => 'Invalid transaction ID'], 400);
            }

            $transaction = TransactionDetail::findOrFail($id);

            if (auth()->user()->role === "Dealer" && $transaction->dealer_id != auth()->user()->id) {
                return response()->json(['error' => 'Unauthorized to delete this transaction'], 403);
            }

            $transaction->delete();

            return response()->json([
                'success' => 'Transaction deleted successfully',
                'transaction_id' => $id
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => 'Transaction not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete transaction'], 500);
        }
    }


   public function bulkDelete(Request $request)
    {
        try {
            $ids = $request->input('ids');

            if (!$ids || !is_array($ids) || empty($ids)) {
                return response()->json(['error' => 'No transactions selected'], 400);
            }

            $validIds = array_filter($ids, function ($id) {
                return is_numeric($id) && intval($id) > 0;
            });

            if (empty($validIds)) {
                return response()->json(['error' => 'Invalid transaction IDs provided'], 400);
            }

            $validIds = array_map('intval', $validIds);

            $query = TransactionDetail::whereIn('id', $validIds);

            if (auth()->user()->role === "Dealer") {
                $query->where('dealer_id', auth()->user()->id);
            }

            $transactions = $query->get();

            if ($transactions->isEmpty()) {
                return response()->json(['error' => 'No valid transactions found or unauthorized'], 403);
            }

            $deletedIds = $transactions->pluck('id')->toArray();
            $deletedCount = TransactionDetail::whereIn('id', $deletedIds)->delete();

            return response()->json([
                'success' => "Successfully deleted {$deletedCount} transaction(s)",
                'deleted_count' => $deletedCount,
                'deleted_ids' => $deletedIds
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete transactions'], 500);
        }
    }


       
}
