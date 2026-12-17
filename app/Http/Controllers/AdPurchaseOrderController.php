<?php

namespace App\Http\Controllers;

use App\AdPurchaseOrder;
use App\AdpoTaxCertificate;
use App\Services\AdpoTaxService;
use App\Services\AdpoRouting;
use App\AdPurchaseOrderPartialReceipt;
use App\InventoryTransfer;
use App\Exports\AdPurchaseOrdersExport;
use App\Mail\AdPurchaseOrderSoCreatedNotification;
use App\Mail\AdPurchaseOrderVerificationIncompleteNotification;
use App\Mail\AdPurchaseOrderStatusUpdatedMail;
use App\Mail\AdPurchaseOrderWarehouseStatusNotification;
use App\Mail\AdPurchaseOrderWarehouseNotification;
use App\Item;
use App\User;
use App\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use RealRashid\SweetAlert\Facades\Alert;

class AdPurchaseOrderController extends Controller
{
    private function verificationProducts(AdPurchaseOrder $order)
    {
        $submittedProducts = $order->verificationItems;
        if ($submittedProducts->isEmpty()) {
            $submittedProducts = collect(json_decode($order->verification_items ?: '[]', true) ?: []);
        }

        // A non-crate/refill row means this was a delivery verification, where
        // every product in the DPO must be reviewed.
        $isDeliveryVerification = $submittedProducts->contains(function ($item) {
            return preg_match('/\b(crate|refill)s?\b/i', (string) data_get($item, 'product_name')) !== 1;
        });

        return $isDeliveryVerification
            ? $order->items
            : $order->items->filter(function ($item) {
                return preg_match('/\b(crate|refill)s?\b/i', (string) $item->product_name) === 1;
            });
    }

    private function normalizePartialDrNumber($drNumber)
    {
        $drNumber = strtoupper(trim((string) $drNumber));
        $drNumber = preg_replace('/\s*-\s*(\d+)\s*$/', '-$1', $drNumber);

        if ($drNumber !== '' && strpos($drNumber, 'DR') !== 0) {
            $drNumber = 'DR' . $drNumber;
        }

        return $drNumber;
    }

    private function incrementPartialDrNumber($drNumber, $isExistingPartialDr = false)
    {
        $drNumber = $this->normalizePartialDrNumber($drNumber);

        // Preserve the original DR as the base, including an original number
        // such as DRS-DR-2. Partial deliveries use a clear separate suffix:
        // DRS-DR-2(1), DRS-DR-2(2), and so on.
        if ($isExistingPartialDr && preg_match('/^(.*)\((\d+)\)$/', $drNumber, $matches)) {
            return $matches[1] . '(' . ((int) $matches[2] + 1) . ')';
        }

        return $drNumber !== '' ? $drNumber . '(1)' : '';
    }

    public function index(Request $request)
    {
        $orders = $this->adpoIndexQuery($request)->get();
        $favoriteOrders = $this->adpoIndexQuery($request, false)->get();

        $summary = [
            'total' => $orders->count(),
            'pending' => $orders->where('status', 'Pending')->count(),
            'for_delivery' => $orders->where('status', 'For Delivery')->count(),
            'for_verification' => $orders->where('status', 'For Verification')->count(),
            'so_created' => $orders->where('status', 'SO Created')->count(),
            'partial_received' => $orders->where('status', 'Partial Received')->count(),
            'completed' => $orders->where('status', 'Completed')->count(),
            'cancelled' => $orders->where('status', 'Cancelled')->count(),
            'amount' => $orders->where('status', '!=', 'Cancelled')->sum('total_amount')
        ];

        $favoriteSummary = [
            'total' => $favoriteOrders->count(),
            'pending' => $favoriteOrders->where('status', 'Pending')->count(),
            'for_delivery' => $favoriteOrders->where('status', 'For Delivery')->count(),
            'for_verification' => $favoriteOrders->where('status', 'For Verification')->count(),
            'so_created' => $favoriteOrders->where('status', 'SO Created')->count(),
            'partial_received' => $favoriteOrders->where('status', 'Partial Received')->count(),
            'completed' => $favoriteOrders->where('status', 'Completed')->count(),
            'cancelled' => $favoriteOrders->where('status', 'Cancelled')->count(),
        ];

        return view('ad_purchase_orders.index', [
            'orders' => $orders,
            'summary' => $summary,
            'favoriteSummary' => $favoriteSummary,
            'exportRoute' => route('ad-purchase-orders.export', request()->query()),
        ]);
    }

    public function export(Request $request)
    {
        $orders = $this->adpoIndexQuery($request)->get();

        return Excel::download(
            new AdPurchaseOrdersExport($orders),
            'ad-purchase-orders-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function regionVWarehouseIndex(Request $request)
    {
        return $this->warehouseOrderIndex($request, 'guinobatan');
    }

    public function plantWarehouseIndex(Request $request)
    {
        return $this->warehouseOrderIndex($request, 'lubao');
    }

    private function warehouseOrderIndex(Request $request, $warehouse)
    {
        $user = auth()->user();

        if ($user->role !== 'Admin' || strtolower(trim((string) $user->warehouse)) !== $warehouse) {
            abort(403);
        }

        $orders = $this->adpoIndexQuery($request)->get();
        $favoriteOrders = $this->adpoIndexQuery($request, false)->get();
        $isPlant = $warehouse === 'lubao';
        $deskRoute = $isPlant ? 'warehouse-ad-purchase-orders.plant' : 'warehouse-ad-purchase-orders.region-v';

        $summary = [
            'total' => $orders->count(),
            'pending' => $orders->where('status', 'Pending')->count(),
            'for_delivery' => $orders->where('status', 'For Delivery')->count(),
            'for_verification' => $orders->where('status', 'For Verification')->count(),
            'so_created' => $orders->where('status', 'SO Created')->count(),
            'partial_received' => $orders->where('status', 'Partial Received')->count(),
            'completed' => $orders->where('status', 'Completed')->count(),
            'cancelled' => $orders->where('status', 'Cancelled')->count(),
            'amount' => $orders->sum('total_amount'),
        ];

        $favoriteSummary = [
            'total' => $favoriteOrders->count(),
            'pending' => $favoriteOrders->where('status', 'Pending')->count(),
            'for_delivery' => $favoriteOrders->where('status', 'For Delivery')->count(),
            'for_verification' => $favoriteOrders->where('status', 'For Verification')->count(),
            'so_created' => $favoriteOrders->where('status', 'SO Created')->count(),
            'partial_received' => $favoriteOrders->where('status', 'Partial Received')->count(),
            'completed' => $favoriteOrders->where('status', 'Completed')->count(),
            'cancelled' => $favoriteOrders->where('status', 'Cancelled')->count(),
        ];

        return view('ad_purchase_orders.index', [
            'orders' => $orders,
            'summary' => $summary,
            'favoriteSummary' => $favoriteSummary,
            'pageTitle' => $isPlant ? 'Plant Orders' : 'Region V Warehouse Orders',
            'pageSubtitle' => $isPlant
                ? 'Review and fulfill distributor purchase orders supplied by PREI Plant in Lubao.'
                : 'Guinobatan warehouse module for DPO deliveries in Region V / Bicol.',
            'panelTitle' => 'Purchase Order History',
            'showCreateButton' => false,
            'clearRoute' => route($deskRoute),
            'exportRoute' => route($deskRoute . '.export', request()->query()),
            'viewRouteName' => 'ad-purchase-orders.show',
        ]);
    }

    public function exportRegionVWarehouse(Request $request)
    {
        return $this->exportWarehouseOrders($request, 'guinobatan');
    }

    public function exportPlantWarehouse(Request $request)
    {
        return $this->exportWarehouseOrders($request, 'lubao');
    }

    private function exportWarehouseOrders(Request $request, $warehouse)
    {
        $user = auth()->user();

        if ($user->role !== 'Admin' || strtolower(trim((string) $user->warehouse)) !== $warehouse) {
            abort(403);
        }

        $orders = $this->adpoIndexQuery($request)->get();

        return Excel::download(
            new AdPurchaseOrdersExport($orders),
            ($warehouse === 'lubao' ? 'plant-orders-' : 'region-v-ad-purchase-orders-') . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function provincialDistributorOrders(Request $request)
    {
        $user = auth()->user();
        if ($user->role !== 'Provincial Distributor') {
            abort(403);
        }

        $orders = $this->adpoIndexQuery($request, true, true)
            ->where('order_source', 'provincial_distributor')
            ->where('provincial_distributor_id', $user->id)
            ->get();
        $favoriteOrders = $this->adpoIndexQuery($request, false, true)
            ->where('order_source', 'provincial_distributor')
            ->where('provincial_distributor_id', $user->id)
            ->get();

        $summary = [
            'total' => $orders->count(), 'pending' => $orders->where('status', 'Pending')->count(),
            'for_delivery' => $orders->where('status', 'For Delivery')->count(), 'for_verification' => $orders->where('status', 'For Verification')->count(),
            'so_created' => $orders->where('status', 'SO Created')->count(), 'partial_received' => $orders->where('status', 'Partial Received')->count(),
            'completed' => $orders->where('status', 'Completed')->count(), 'cancelled' => $orders->where('status', 'Cancelled')->count(),
            'amount' => $orders->sum('total_amount'),
        ];

        return view('ad_purchase_orders.index', compact('orders', 'summary'))->with([
            'favoriteSummary' => $this->purchaseOrderSummary($favoriteOrders),
            'pageTitle' => 'Provincial Distributor Orders',
            'pageSubtitle' => 'Incoming purchase orders submitted by Area Distributors to your Provincial Distributor inventory.',
            'panelTitle' => 'Incoming Purchase Orders',
            'showCreateButton' => false,
            'isSupplierTaskView' => true,
            'clearRoute' => route('provincial-distributor.purchase-orders'),
            'exportRoute' => route('provincial-distributor.purchase-orders', request()->query()),
            'viewRouteName' => 'ad-purchase-orders.show',
        ]);
    }

    private function purchaseOrderSummary($orders)
    {
        return [
            'total' => $orders->count(), 'pending' => $orders->where('status', 'Pending')->count(),
            'for_delivery' => $orders->where('status', 'For Delivery')->count(), 'for_verification' => $orders->where('status', 'For Verification')->count(),
            'so_created' => $orders->where('status', 'SO Created')->count(), 'partial_received' => $orders->where('status', 'Partial Received')->count(),
            'completed' => $orders->where('status', 'Completed')->count(), 'cancelled' => $orders->where('status', 'Cancelled')->count(),
        ];
    }

    private function adpoIndexQuery(Request $request, $applyStatus = true, $includeSuppliedOrders = false)
    {
        $user = auth()->user();

        return AdPurchaseOrder::with(['items.partialReceipts', 'partialReceipts.item', 'paymentProofs', 'verificationItems', 'ad', 'provincialDistributor', 'distributorUser.ad', 'distributorUser.provincialDistributor'])
            ->when($user->role !== 'Admin', function ($query) use ($user, $includeSuppliedOrders) {
                $query->where(function ($accessQuery) use ($user, $includeSuppliedOrders) {
                    $accessQuery->where('ad_user_id', $user->id);
                    if ($includeSuppliedOrders && $user->role === 'Provincial Distributor') {
                        $accessQuery->orWhere('provincial_distributor_id', $user->id);
                    }
                });
            })
            ->when($user->role === 'Admin' && filled($user->warehouse), function ($query) use ($user) {
                $query->forWarehouse($user->warehouse);
            })
            ->when($applyStatus && $request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->when($request->filled('shipping_type'), function ($query) use ($request) {
                $query->where('shipping_type', $request->shipping_type);
            })
            ->when($request->filled('payment_method'), function ($query) use ($request) {
                $query->where('payment_method', $request->payment_method);
            })
            ->when($request->filled('order_source'), function ($query) use ($request) {
                if (in_array($request->order_source, [AdpoRouting::WAREHOUSE, AdpoRouting::PLANT], true)) {
                    $query->forWarehouse($request->order_source === AdpoRouting::PLANT ? 'lubao' : 'guinobatan');
                } else {
                    $query->where('order_source', $request->order_source);
                }
            })
            ->when($request->filled('date_from'), function ($query) use ($request) {
                $query->whereDate('submitted_at', '>=', $request->date_from);
            })
            ->when($request->filled('date_to'), function ($query) use ($request) {
                $query->whereDate('submitted_at', '<=', $request->date_to);
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;
                $query->where(function ($inner) use ($search) {
                    $inner->where('po_number', 'like', '%' . $search . '%')
                        ->orWhere('business_name', 'like', '%' . $search . '%')
                        ->orWhere('delivery_address', 'like', '%' . $search . '%')
                        ->orWhere('authorized_territory', 'like', '%' . $search . '%')
                        ->orWhereHas('distributorUser', function ($buyerQuery) use ($search) {
                            $buyerQuery->where('name', 'like', '%' . $search . '%');
                        })
                        ->orWhereHas('ad', function ($adQuery) use ($search) {
                            $adQuery->where('name', 'like', '%' . $search . '%')
                                ->orWhere('business_name', 'like', '%' . $search . '%');
                        });
                });
            })
            ->orderBy('id', 'desc');
    }

    public function create()
    {
        $user = auth()->user();
        $taxService = app(AdpoTaxService::class);
        $requiresTaxSignature = $taxService->required($user);
        $taxProfile = $taxService->profile($user);
        $ad = $user->ad;
        $isProvincialDistributor = $user->role === User::ROLE_PROVINCIAL_DISTRIBUTOR;
        $isAdmin = $user->role === 'Admin';
        $selectedOrderSource = request('order_source', 'prei_warehouse');
        $selectedProvincialDistributorId = (int) request('provincial_distributor_id');
        $orderForUser = $user;

        if (!$ad && !$isProvincialDistributor && $user->role !== 'Admin') {
            Alert::error('ADPO Error', 'Area Distributor profile not found.');

            return redirect()
                ->route('ad-purchase-orders.index');
        }

        $orderProfile = $this->purchaseOrderProfile($user);
        $warehouseOrderSource = app(AdpoRouting::class)->sourceFor($user);
        $territoryOptions = $this->territoryOptions($orderProfile);
        $provincialDistributors = $this->provincialDistributorQueryFor($user, $ad)
            ->with(['provincialDistributor.areas', 'ad.areas'])->orderBy('name')->orderBy('id')
            ->get(['id', 'name']);
        $provincialDistributorAreas = $provincialDistributors->mapWithKeys(function ($supplier) use ($territoryOptions, $ad) {
            $profile = $supplier->provincialDistributor ?: $supplier->ad;
            return [$supplier->id => app(\App\Services\DistributorTerritories::class)->orderAreaNames($profile, $ad)->intersect($territoryOptions)->values()->all()];
        });
        $selectedTerritory = old('authorized_territory', $territoryOptions->count() === 1 ? $territoryOptions->first() : '');
        $eligibleSuppliers = $provincialDistributors->filter(function ($supplier) use ($selectedTerritory, $provincialDistributorAreas, $isAdmin) {
            return $isAdmin || !$selectedTerritory || in_array($selectedTerritory, $provincialDistributorAreas->get($supplier->id, []), true);
        });
        $lockOrderSource = $user->hasAreaDistributorAccess();
        if ($lockOrderSource) {
            $selectedOrderSource = $user->role === User::ROLE_AREA_DISTRIBUTOR && $eligibleSuppliers->isNotEmpty()
                ? AdpoRouting::PROVINCIAL : $warehouseOrderSource;
        }
        $selectedProvincialDistributorId = (int) old('provincial_distributor_id', $selectedProvincialDistributorId);
        if (!$eligibleSuppliers->contains('id', $selectedProvincialDistributorId)) {
            $selectedProvincialDistributorId = (int) optional($eligibleSuppliers->first())->id;
        }
        $isPlantOrder = $selectedOrderSource === AdpoRouting::PLANT;
        $storeCode = data_get($orderProfile, 'store_code');
        $authorizedAreas = $territoryOptions;
        $userVouchers = Voucher::where('name', $storeCode)
            ->where('is_active', 1)
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhereDate('starts_at', '<=', now()->toDateString());
            })
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhereDate('expires_at', '>=', now()->toDateString());
            })
            ->where(function ($query) {
                $query->whereNull('usage_limit')
                    ->orWhereNull('used_count')
                    ->orWhereColumn('used_count', '<', 'usage_limit');
            })
            ->orderBy('code')
            ->get()
            ->filter(function ($voucher) use ($authorizedAreas) {
                return $authorizedAreas->contains(function ($areaName) use ($voucher) {
                    return $voucher->hasArea($areaName);
                });
            })
            ->values();

        $products = Item::where('status', 'Activate')->orderBy('item')->get();
        $prefillProductId = null;

        if (request('prefill_product') === 'refurbished-store-signage') {
            $prefillProduct = $products->first(function ($product) {
                $productName = trim((string) ($product->item ?: $product->product_name));

                return strcasecmp($productName, 'Mktg Collateral - AD Store Signage (Refurbished)') === 0;
            });
            $prefillProductId = optional($prefillProduct)->id;
        }

        $favoriteProductIds = DB::table('adpo_product_favorites')
            ->where('user_id', $user->id)
            ->pluck('item_id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->all();
        $showPickupLubao = $selectedOrderSource === AdpoRouting::PLANT;

        return view('ad_purchase_orders.create', compact(
            'ad', 
            'orderProfile',
            'products', 
            'prefillProductId', 
            'favoriteProductIds', 
            'userVouchers', 
            'showPickupLubao', 
            'warehouseOrderSource',
            'isPlantOrder',
            'lockOrderSource',
            'isAdmin', 
            'provincialDistributors', 
            'provincialDistributorAreas',
            'selectedOrderSource', 
            'selectedProvincialDistributorId', 
            'orderForUser', 
            'isProvincialDistributor', 
            'territoryOptions',
            'requiresTaxSignature',
            'taxProfile'
        ));
    }

    public function toggleFavoriteProduct(Request $request, Item $item)
    {
        $user = auth()->user();
        $favorite = DB::table('adpo_product_favorites')
            ->where('user_id', $user->id)
            ->where('item_id', $item->id)
            ->first();

        if ($favorite) {
            DB::table('adpo_product_favorites')
                ->where('id', $favorite->id)
                ->delete();

            return response()->json([
                'favorited' => false,
                'message' => 'Product removed from favorites.',
            ]);
        }

        DB::table('adpo_product_favorites')->insert([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'favorited' => true,
            'message' => 'Product added to favorites.',
        ]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $taxService = app(AdpoTaxService::class);
        $requiresTaxSignature = $taxService->required($user);
        $taxSigning = $taxService->validateSigning($request, $user);
        $ad = $user->ad;
        $isProvincialDistributor = $user->role === User::ROLE_PROVINCIAL_DISTRIBUTOR;

        if (!$ad && !$isProvincialDistributor && $user->role !== 'Admin') {
            Alert::error('ADPO Error', 'Area Distributor profile not found.');

            return back()->withInput();
        }

        $orderProfile = $this->purchaseOrderProfile($user);
        $warehouseOrderSource = app(AdpoRouting::class)->sourceFor($user);
        $territoryOptions = $this->territoryOptions($orderProfile);
        $request->validate([
            'authorized_territory' => ($territoryOptions->isNotEmpty() ? 'required' : 'nullable') . '|string|max:255',
        ]);
        if ($request->filled('authorized_territory') && $territoryOptions->isNotEmpty() && !$territoryOptions->contains($request->authorized_territory)) {
            return back()->withInput()->withErrors(['authorized_territory' => 'Please select a valid authorized territory.']);
        }

        if ($user->role === User::ROLE_AREA_DISTRIBUTOR) {
            $suppliers = $this->provincialDistributorQueryFor($user, $ad, $request->authorized_territory)
                ->orderBy('name')->orderBy('id')->get(['id', 'name']);
            $supplier = $suppliers->firstWhere('id', (int) $request->provincial_distributor_id) ?: $suppliers->first();
            // Resolve again at submission: source and supplier cannot bypass the area's current assignment.
            $request->merge([
                'order_source' => $supplier ? AdpoRouting::PROVINCIAL : $warehouseOrderSource,
                'provincial_distributor_id' => optional($supplier)->id,
            ]);
        } elseif ($isProvincialDistributor) {
            $request->merge([
                'order_source' => $warehouseOrderSource,
                'provincial_distributor_id' => null,
            ]);
        }
        $isPlantOrder = $request->order_source === AdpoRouting::PLANT;

        $request->validate([
            'order_source' => $isPlantOrder || $user->role === 'Admin'
                ? 'required|in:prei_warehouse,prei_plant,provincial_distributor'
                : 'required|in:prei_warehouse,provincial_distributor',
            'provincial_distributor_id' => 'nullable|required_if:order_source,provincial_distributor|integer',
            'phone_number' => 'nullable|string|max:50',
            'email_address' => 'nullable|email|max:255',
            'shipping_type' => 'required|in:delivered,pickup,pickup_lubao,pickup_guinobatan',
            'use_rebate_voucher' => 'required|in:yes,no',
            'voucher_codes' => 'nullable|required_if:use_rebate_voucher,yes|array|min:1',
            'voucher_codes.*' => 'required|string|max:100|distinct',
            'rebate_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:voucher,cash,gcash,bank_transfer,credit',
            'bank_name' => 'nullable|required_if:payment_method,bank_transfer|string|max:255',
            'other_bank_name' => 'nullable|required_if:bank_name,Other Bank|string|max:255',
            'delivery_fee' => 'nullable|numeric|min:0',
            'uniform_size' => 'nullable|string|max:100',
            'remarks' => 'nullable|string',
            'products' => 'required|array',
            'products.*.qty' => 'nullable|integer|min:0',
            'products.*.colors' => 'nullable|array',
            'products.*.colors.*' => 'nullable|integer|min:0',
            'products.*.sizes' => 'nullable|array',
            'products.*.sizes.*' => 'nullable|integer|min:0',
            'products.*.other_size' => 'nullable|string|max:100',
        ]);

        $supplyingProvincialDistributor = null;
        if ($request->order_source === 'provincial_distributor') {
            $supplyingProvincialDistributor = $this->provincialDistributorQueryFor($user, $ad, $request->authorized_territory)
                ->whereKey($request->provincial_distributor_id)
                ->first();
            if (!$supplyingProvincialDistributor) {
                return back()->withInput()->withErrors(['provincial_distributor_id' => 'Please select a Provincial Distributor assigned to your area.']);
            }
        }

        $isRegionVAd = $request->order_source === AdpoRouting::WAREHOUSE && $warehouseOrderSource === AdpoRouting::WAREHOUSE;

        if ($request->shipping_type === 'pickup_lubao' && $isRegionVAd) {
            Alert::error('ADPO Error', 'Pick Up in Lubao Plant is not available for Region V or Albay addresses.');

            return back()
                ->withInput()
                ->withErrors(['shipping_type' => 'Pick Up in Lubao Plant is not available for Region V or Albay addresses.']);
        }

        $selectedProducts = collect($request->input('products'))
            ->filter(function ($row) {
                $colorQty = collect($row['colors'] ?? [])->sum(function ($qty) {
                    return (int) $qty;
                });
                $sizeQty = collect($row['sizes'] ?? [])->sum(function ($qty) {
                    return (int) $qty;
                });

                return isset($row['selected']) && ((int) ($row['qty'] ?? 0) > 0 || $colorQty > 0 || $sizeQty > 0);
            });

        if ($selectedProducts->isEmpty()) {
            Alert::error('ADPO Error', 'Please select at least one product and quantity.');

            return back()
                ->withInput();
        }

        $productIds = $selectedProducts->keys()->map(function ($id) {
            return (int) $id;
        })->values();

        $products = Item::where('status', 'Activate')
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        if ($products->count() !== $productIds->count()) {
            Alert::error('ADPO Error', 'One or more selected products are unavailable. Please refresh the page and try again.');

            return back()
                ->withInput();
        }

        $authorizedTerritory = $request->authorized_territory ?: $this->authorizedTerritory($orderProfile);
        $bankName = $request->payment_method === 'bank_transfer'
            ? ($request->bank_name === 'Other Bank' ? trim($request->other_bank_name) : $request->bank_name)
            : null;
        $shippingType = $request->shipping_type;
        if (strpos($shippingType, 'pickup') === 0) {
            $shippingType = $request->order_source === AdpoRouting::PROVINCIAL
                ? 'pickup' : ($isRegionVAd ? 'pickup_guinobatan' : 'pickup_lubao');
        }

        $po = DB::transaction(function () use ($request, $user, $ad, $orderProfile, $supplyingProvincialDistributor, $selectedProducts, $products, $authorizedTerritory, $shippingType, $bankName, $requiresTaxSignature, $taxSigning, $taxService) {
            $poNumber = $this->nextPoNumber();
            $subtotal = 0;
            $totalQty = 0;
            $adUserId = optional($ad)->user_id ?: $user->id;
            $rebateAmount = 0;
            $vouchers = collect();

            $po = AdPurchaseOrder::create([
                'po_number' => $poNumber,
                'ad_id' => optional($ad)->id,
                'ad_user_id' => $adUserId,
                'order_source' => $request->order_source,
                'provincial_distributor_id' => optional($supplyingProvincialDistributor)->id,
                'business_name' => data_get($orderProfile, 'business_name') ?: data_get($orderProfile, 'name') ?: $user->name,
                'authorized_territory' => $authorizedTerritory,
                'phone_number' => $request->phone_number ?: data_get($orderProfile, 'contact_number') ?: $user->mobile_number,
                'email_address' => $request->email_address ?: data_get($orderProfile, 'email_address') ?: $user->email,
                'delivery_address' => $request->delivery_address ?: data_get($orderProfile, 'delivery_address') ?: $user->delivery_address,
                'shipping_type' => $shippingType,
                'payment_method' => $request->payment_method,
                'bank_name' => $bankName,
                'voucher_id' => null,
                'voucher_code' => null,
                'rebate_amount' => 0,
                'pickup_discount' => 0,
                'delivery_fee' => $shippingType === 'delivered' ? ($request->delivery_fee ?: 0) : 0,
                'uniform_size' => $request->uniform_size,
                'status' => 'Pending',
                'remarks' => $request->remarks,
                'submitted_at' => now(),
                'created_by' => $user->id,
            ]);

            foreach ($selectedProducts as $productId => $line) {
                $product = $products->get((int) $productId);

                if (!$product) {
                    continue;
                }

                $colorBreakdown = $this->colorBreakdown($product, $line);
                $sizeBreakdown = $this->sizeBreakdown($product, $line);
                $colorQty = array_sum($colorBreakdown);
                $sizeQty = array_sum($sizeBreakdown);
                $hasColorVariants = $product->isGazLiteStoveKit();
                $hasSizeVariants = strpos(strtolower(trim((string) ($product->item ?: $product->product_name))), 'gaz lite authorized retail partner uniform') !== false;
                $qty = $hasColorVariants ? $colorQty : ($hasSizeVariants ? $sizeQty : (int) $line['qty']);

                if ($qty <= 0) {
                    continue;
                }

                $unitPrice = $product->distributorPurchaseOrderPrice($user);
                $lineTotal = $unitPrice * $qty;
                $subtotal += $lineTotal;
                $totalQty += $qty;

                $po->items()->create([
                    'product_id' => $product->id,
                    'sku' => null,
                    'product_name' => $product->item ?: $product->product_name,
                    'description' => $product->item_description ?: $product->description,
                    'product_image' => $product->item_image,
                    'color_breakdown' => $colorBreakdown ? json_encode($colorBreakdown) : null,
                    'size_breakdown' => $sizeBreakdown ? json_encode($sizeBreakdown) : null,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'dealer_points' => 0,
                ]);
            }

            if ($totalQty <= 0) {
                throw ValidationException::withMessages([
                    'products' => 'Please select at least one product and quantity.',
                ]);
            }

            if ($request->use_rebate_voucher === 'yes') {
                $voucherCodes = collect($request->input('voucher_codes', []))
                    ->map(function ($code) {
                        return strtoupper(trim((string) $code));
                    })
                    ->filter()
                    ->unique()
                    ->values();

                foreach ($voucherCodes as $voucherCode) {
                    $voucher = Voucher::where('code', $voucherCode)
                        ->where('name', data_get($orderProfile, 'store_code'))
                        ->lockForUpdate()
                        ->first();

                    if (!$voucher || !$voucher->isUsable($subtotal) || !$voucher->hasArea($authorizedTerritory)) {
                        throw ValidationException::withMessages([
                            'voucher_codes' => 'Voucher ' . $voucherCode . ' is invalid, unavailable, or does not meet its minimum order amount.',
                        ]);
                    }

                    $discount = $voucher->discountFor($subtotal);
                    $rebateAmount += $discount;
                    $voucher->used_count = (int) $voucher->used_count + 1;
                    $voucher->save();
                    $vouchers->push(['model' => $voucher, 'rebate_amount' => $discount]);
                }
            }

            $po->subtotal = $subtotal;
            $po->total_qty = $totalQty;
            $firstVoucher = $vouchers->isNotEmpty() ? $vouchers->first()['model'] : null;
            $po->voucher_id = $firstVoucher ? $firstVoucher->id : null;
            $po->voucher_code = $vouchers->map(function ($voucherData) {
                return $voucherData['model']->code;
            })->implode(', ');
            $po->rebate_amount = min($rebateAmount, $subtotal);
            $po->pickup_discount = $this->pickupLubaoDiscount($shippingType, $po->items()->get());
            $taxableTotal = max(0, $subtotal - (float) $po->rebate_amount - (float) $po->pickup_discount);
            $ewtBase = $taxableTotal / 1.12;
            $withholdingTax = $requiresTaxSignature ? ($ewtBase * 0.01) : 0;
            $po->withholding_tax = $withholdingTax;
            $po->total_amount = max(0, $taxableTotal - $withholdingTax);
            $po->save();

            $remainingRebate = (float) $po->rebate_amount;

            $vouchers->each(function ($voucherData) use ($po, &$remainingRebate) {
                $appliedRebate = min((float) $voucherData['rebate_amount'], max(0, $remainingRebate));

                $po->vouchers()->attach($voucherData['model']->id, [
                    'rebate_amount' => $appliedRebate,
                ]);

                $remainingRebate -= $appliedRebate;
            });

            if ($taxSigning) {
                $taxService->capture($po, $user, $taxSigning);
            }

            return $po;
        });

        $taxService->deliverForOrder($po);
        $this->notifyAssignedWarehouse($po);

        Alert::success('ADPO Created', 'ADPO ' . $po->po_number . ' submitted successfully.');

        return redirect()->route('ad-purchase-orders.show', $po->id);
    }

    public function show($id)
    {
        $user = auth()->user();

        $order = AdPurchaseOrder::with(['items.partialReceipts', 'partialReceipts.item', 'paymentProofs', 'verificationItems', 'ad', 'provincialDistributor', 'distributorUser.ad', 'distributorUser.provincialDistributor'])
            ->when($user->role !== 'Admin', function ($query) use ($user) {
                $query->where(function ($accessQuery) use ($user) {
                    $accessQuery->where('ad_user_id', $user->id);
                    if ($user->role === 'Provincial Distributor') {
                        $accessQuery->orWhere('provincial_distributor_id', $user->id);
                    }
                });
            })
            ->when($user->role === 'Admin' && filled($user->warehouse), function ($query) use ($user) {
                $query->forWarehouse($user->warehouse);
            })
            ->findOrFail($id);

        $assignedWarehouse = $this->warehouseForOrder($order);
        $canReviewIncompleteVerification = $user->role === 'Admin'
            && filled($user->warehouse)
            && (!$assignedWarehouse || strtolower(trim((string) $user->warehouse)) === $assignedWarehouse);

        $provincialDistributorStock = collect();
        if (
            $user->role === User::ROLE_PROVINCIAL_DISTRIBUTOR
            && $order->order_source === 'provincial_distributor'
            && (int) $order->provincial_distributor_id === (int) $user->id
        ) {
            $provincialDistributorStock = $this->provincialDistributorAvailableStock(
                $user->id,
                $order->items->pluck('product_id')->filter()->unique()->values()
            );
        }

        return view('ad_purchase_orders.show', compact('order', 'canReviewIncompleteVerification', 'provincialDistributorStock'));
    }

    public function edit($id)
    {
        $user = auth()->user();
        $order = $this->pendingOrderForEditing($id, $user);
        $orderProfile = $this->purchaseOrderProfile($user);
        $territoryOptions = $this->territoryOptions($orderProfile);

        if ($order->authorized_territory && !$territoryOptions->contains($order->authorized_territory)) {
            $territoryOptions->push($order->authorized_territory);
        }

        $availableProducts = Item::where('status', 'Activate')
            ->whereNotIn('id', $order->items->pluck('product_id')->filter()->all())
            ->orderBy('item')
            ->get();

        $taxService = app(AdpoTaxService::class);
        $requiresTaxSignature = $taxService->required($user) || $order->taxCertificates()->exists();
        $taxProfile = $taxService->profile($user);
        return view('ad_purchase_orders.edit', compact('order', 'territoryOptions', 'availableProducts', 'requiresTaxSignature', 'taxProfile'));
    }

    public function update(Request $request, $id)
    {
        $user = auth()->user();
        $order = $this->pendingOrderForEditing($id, $user);
        $taxService = app(AdpoTaxService::class);
        $taxSigning = $taxService->validateSigning($request, $user, $taxService->required($user) || $order->taxCertificates()->exists());
        $orderProfile = $this->purchaseOrderProfile($user);
        $territoryOptions = $this->territoryOptions($orderProfile);

        $request->validate([
            'phone_number' => 'nullable|string|max:50',
            'email_address' => 'nullable|email|max:255',
            'authorized_territory' => 'nullable|string|max:255',
            'delivery_address' => 'nullable|string|max:1000',
            'shipping_type' => $order->order_source === AdpoRouting::PROVINCIAL
                ? 'required|in:delivered,pickup' : 'required|in:delivered,pickup_lubao,pickup_guinobatan',
            'payment_method' => 'required|in:voucher,cash,gcash,bank_transfer,credit',
            'bank_name' => 'nullable|required_if:payment_method,bank_transfer|string|max:255',
            'remarks' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.qty' => 'nullable|integer|min:0',
            'items.*.colors' => 'nullable|array',
            'items.*.colors.*' => 'nullable|integer|min:0',
            'items.*.sizes' => 'nullable|array',
            'items.*.sizes.*' => 'nullable|integer|min:0',
            'new_products' => 'nullable|array',
            'new_products.*.qty' => 'nullable|integer|min:0',
            'new_products.*.colors' => 'nullable|array',
            'new_products.*.colors.*' => 'nullable|integer|min:0',
            'new_products.*.sizes' => 'nullable|array',
            'new_products.*.sizes.*' => 'nullable|integer|min:0',
            'new_products.*.other_size' => 'nullable|string|max:100',
        ]);

        if ($request->filled('authorized_territory')
            && $territoryOptions->isNotEmpty()
            && !$territoryOptions->contains($request->authorized_territory)) {
            throw ValidationException::withMessages([
                'authorized_territory' => 'Please select a valid authorized territory.',
            ]);
        }

        if ($request->shipping_type === 'pickup_lubao' && app(AdpoRouting::class)->warehouseFor($order) === 'guinobatan') {
            throw ValidationException::withMessages([
                'shipping_type' => 'Pick Up in Lubao Plant is not available for Region V or Albay addresses.',
            ]);
        }

        if ($request->shipping_type === 'pickup_guinobatan' && app(AdpoRouting::class)->warehouseFor($order) === 'lubao') {
            throw ValidationException::withMessages([
                'shipping_type' => 'Please select delivery or pickup at PREI Plant in Lubao.',
            ]);
        }

        DB::transaction(function () use ($request, $id, $user, $taxService, $taxSigning) {
            $lockedOrder = AdPurchaseOrder::with(['items', 'ad'])
                ->lockForUpdate()
                ->findOrFail($id);

            if ($lockedOrder->status !== 'Pending' || !$this->canEditPendingOrder($lockedOrder, $user)) {
                throw ValidationException::withMessages([
                    'order' => 'Only an authorized Pending purchase order can be edited.',
                ]);
            }

            $submittedItems = collect($request->input('items', []));
            $subtotal = 0;
            $totalQty = 0;

            foreach ($lockedOrder->items as $item) {
                $line = (array) $submittedItems->get($item->id, []);
                $currentColors = collect(json_decode($item->color_breakdown ?: '[]', true) ?: []);
                $currentSizes = collect(json_decode($item->size_breakdown ?: '[]', true) ?: []);
                $colorBreakdown = [];
                $sizeBreakdown = [];

                if ($currentColors->isNotEmpty()) {
                    foreach ($currentColors->keys() as $color) {
                        $quantity = max(0, (int) data_get($line, 'colors.' . $color, 0));
                        if ($quantity > 0) {
                            $colorBreakdown[$color] = $quantity;
                        }
                    }
                    $quantity = array_sum($colorBreakdown);
                } elseif ($currentSizes->isNotEmpty()) {
                    foreach ($currentSizes->keys() as $size) {
                        $quantity = max(0, (int) data_get($line, 'sizes.' . $size, 0));
                        if ($quantity > 0) {
                            $sizeBreakdown[$size] = $quantity;
                        }
                    }
                    $quantity = array_sum($sizeBreakdown);
                } else {
                    $quantity = max(0, (int) data_get($line, 'qty', 0));
                }

                if ($quantity <= 0) {
                    $item->delete();
                    continue;
                }

                $lineTotal = (float) $item->unit_price * $quantity;
                $item->update([
                    'qty' => $quantity,
                    'color_breakdown' => $currentColors->isNotEmpty() ? json_encode($colorBreakdown) : null,
                    'size_breakdown' => $currentSizes->isNotEmpty() ? json_encode($sizeBreakdown) : null,
                    'line_total' => $lineTotal,
                ]);
                $subtotal += $lineTotal;
                $totalQty += $quantity;
            }

            $newProductLines = collect($request->input('new_products', []));
            $newProductIds = $newProductLines->keys()->map(function ($productId) {
                return (int) $productId;
            })->filter()->unique()->values();
            $existingProductIds = $lockedOrder->items->pluck('product_id')->filter()->map(function ($productId) {
                return (int) $productId;
            })->unique()->values();
            $newProducts = Item::where('status', 'Activate')
                ->whereIn('id', $newProductIds)
                ->whereNotIn('id', $existingProductIds)
                ->get()
                ->keyBy('id');

            foreach ($newProductLines as $productId => $line) {
                $product = $newProducts->get((int) $productId);
                if (!$product) {
                    continue;
                }

                $line = (array) $line;
                $colorBreakdown = $this->colorBreakdown($product, $line);
                $sizeBreakdown = $this->sizeBreakdown($product, $line);
                $quantity = $colorBreakdown
                    ? array_sum($colorBreakdown)
                    : ($sizeBreakdown ? array_sum($sizeBreakdown) : max(0, (int) data_get($line, 'qty', 0)));

                if ($quantity <= 0) {
                    continue;
                }

                $unitPrice = $product->distributorPurchaseOrderPrice($user);
                $lineTotal = $unitPrice * $quantity;
                $lockedOrder->items()->create([
                    'product_id' => $product->id,
                    'sku' => null,
                    'product_name' => $product->item ?: $product->product_name,
                    'description' => $product->item_description ?: $product->description,
                    'product_image' => $product->item_image,
                    'color_breakdown' => $colorBreakdown ? json_encode($colorBreakdown) : null,
                    'size_breakdown' => $sizeBreakdown ? json_encode($sizeBreakdown) : null,
                    'qty' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'dealer_points' => 0,
                ]);
                $subtotal += $lineTotal;
                $totalQty += $quantity;
            }

            if ($totalQty <= 0) {
                throw ValidationException::withMessages([
                    'items' => 'At least one product must have a quantity greater than zero.',
                ]);
            }

            $lockedOrder->load('items');
            $pickupDiscount = $this->pickupLubaoDiscount($request->shipping_type, $lockedOrder->items);
            $rebateAmount = min((float) $lockedOrder->rebate_amount, $subtotal);
            $taxableTotal = max(0, $subtotal - $rebateAmount - $pickupDiscount);
            $orderingUser = User::with('provincialDistributor')->find($lockedOrder->ad_user_id);
            $withholdingEnabled = (bool) (optional($lockedOrder->ad)->withholding_tax
                ?: optional(optional($orderingUser)->provincialDistributor)->withholding_tax
                ?: optional($orderingUser)->withholding_tax);
            $withholdingTax = $withholdingEnabled ? (($taxableTotal / 1.12) * 0.01) : 0;

            $lockedOrder->update([
                'phone_number' => $request->phone_number,
                'email_address' => $request->email_address,
                'authorized_territory' => $request->authorized_territory,
                'delivery_address' => $request->delivery_address,
                'shipping_type' => $request->shipping_type,
                'payment_method' => $request->payment_method,
                'bank_name' => $request->payment_method === 'bank_transfer' ? $request->bank_name : null,
                'remarks' => $request->remarks,
                'subtotal' => $subtotal,
                'total_qty' => $totalQty,
                'rebate_amount' => $rebateAmount,
                'pickup_discount' => $pickupDiscount,
                'withholding_tax' => $withholdingTax,
                'total_amount' => max(0, $taxableTotal - $withholdingTax),
            ]);
            if ($taxSigning) {
                $taxService->capture($lockedOrder, $user, $taxSigning);
            }
        });

        $taxService->deliverForOrder($order);
        Alert::success('DPO Updated', 'Pending purchase order updated successfully.');

        return redirect()->route('ad-purchase-orders.show', $order->id);
    }

    private function pendingOrderForEditing($id, User $user)
    {
        if (!$user->hasAreaDistributorAccess()) {
            abort(403, 'Only Provincial Distributors and Area Distributors can edit purchase orders.');
        }

        $query = AdPurchaseOrder::with(['items', 'ad', 'vouchers'])
            ->where('status', 'Pending')
            ->where('ad_user_id', $user->id);

        return $query->findOrFail($id);
    }

    private function canEditPendingOrder(AdPurchaseOrder $order, User $user)
    {
        if ($order->status !== 'Pending') {
            return false;
        }

        return $user->hasAreaDistributorAccess()
            && (int) $order->ad_user_id === (int) $user->id;
    }

    /**
     * Current stock that a Provincial Distributor can fulfill from.
     * Completed purchase orders add stock; inventory in/out movements adjust it.
     */
    private function provincialDistributorAvailableStock($provincialDistributorId, $productIds)
    {
        $productIds = collect($productIds)->filter()->map(function ($id) {
            return (int) $id;
        })->unique()->values();

        if ($productIds->isEmpty()) {
            return collect();
        }

        $received = DB::table('ad_purchase_order_items')
            ->join('ad_purchase_orders', 'ad_purchase_order_items.ad_purchase_order_id', '=', 'ad_purchase_orders.id')
            ->where('ad_purchase_orders.ad_user_id', $provincialDistributorId)
            ->where('ad_purchase_orders.status', 'Completed')
            ->whereIn('ad_purchase_order_items.product_id', $productIds)
            ->selectRaw('ad_purchase_order_items.product_id, SUM(ad_purchase_order_items.qty) as received_qty')
            ->groupBy('ad_purchase_order_items.product_id')
            ->get()
            ->pluck('received_qty', 'product_id');

        $movementAdjustments = InventoryTransfer::query()
            ->where('ad_user_id', $provincialDistributorId)
            ->whereIn('product_id', $productIds)
            ->get(['product_id', 'movement_type', 'qty'])
            ->groupBy('product_id')
            ->map(function ($movements) {
                return $movements->sum(function ($movement) {
                    if ($movement->movement_type === 'in') {
                        return (int) $movement->qty;
                    }

                    return $movement->movement_type === 'out' ? -1 * (int) $movement->qty : 0;
                });
            });

        return $productIds->mapWithKeys(function ($productId) use ($received, $movementAdjustments) {
            return [$productId => max(0, (int) ($received[$productId] ?? 0) + (int) ($movementAdjustments[$productId] ?? 0))];
        });
    }

    public function updateStatus(Request $request, $id)
    {
        if (auth()->user()->role !== 'Admin' && !auth()->user()->hasAreaDistributorAccess()) {
            abort(403);
        }

        $order = AdPurchaseOrder::with(['items', 'verificationItems', 'ad.userAds', 'paymentProofs'])
            ->when(auth()->user()->hasAreaDistributorAccess(), function ($query) {
                $query->where(function ($accessQuery) {
                    $accessQuery->where('ad_user_id', auth()->id());
                    if (auth()->user()->role === 'Provincial Distributor') {
                        $accessQuery->orWhere('provincial_distributor_id', auth()->id());
                    }
                });
            })
            ->when(auth()->user()->role === 'Admin' && filled(auth()->user()->warehouse), function ($query) {
                $query->forWarehouse(auth()->user()->warehouse);
            })
            ->findOrFail($id);

        if (in_array($order->status, ['Completed', 'Cancelled'])) {
            Alert::error('ADPO Locked', 'Completed or cancelled ADPO records can no longer be updated.');

            return back();
        }

        $isSupplyingProvincialDistributor = auth()->user()->role === 'Provincial Distributor'
            && $order->order_source === 'provincial_distributor'
            && (int) $order->provincial_distributor_id === (int) auth()->id();
        $canManageWarehouseStylePartialDelivery = (auth()->user()->role === 'Admin' && filled(auth()->user()->warehouse))
            || $isSupplyingProvincialDistributor;

        $remarksRules = in_array($request->input('status'), ['Cancelled', 'Partial Received'], true)
            ? ['required', 'string', 'max:1000']
            : ['nullable', 'string', 'max:1000'];
        $hasPaymentProof = filled($order->proof_of_payment) || $order->paymentProofs->isNotEmpty();
        // A delivery that has reached the AD can be submitted back to warehouse
        // for verification.  In that case, verify the whole delivery—not only
        // crate/refill lines—so the warehouse sees the exact delivered products.
        $isExistingDeliveryVerification = $order->verificationItems->contains(function ($item) {
            return preg_match('/\b(crate|refill)s?\b/i', (string) $item->product_name) !== 1;
        });
        $isDeliveryVerification = ($order->status === 'For Delivery' || $isExistingDeliveryVerification)
            && $request->input('status') === 'For Verification';
        $verificationItemIds = $isDeliveryVerification
            ? $order->items->pluck('id')
            : $order->items->filter(function ($item) { return preg_match('/\b(crate|refill)s?\b/i', (string) $item->product_name) === 1; })->pluck('id');
        // Persist verification quantities based on the order transition, not the
        // current user's role. The first submission changes SO Created to For
        // Verification; later corrections retain For Verification. Restricting this
        // to a role made the first transition capable of changing status without
        // storing its product quantities in other valid submission paths.
        $isCrateRefillVerification = (
            in_array($order->status, ['SO Created', 'Partial Received', 'For Verification'], true)
            && $request->input('status') === 'For Verification'
        ) || $isDeliveryVerification;
        $existingVerificationProofs = collect(json_decode($order->verification_proofs ?: '[]', true) ?: [])
            ->filter(function ($proof) {
                return filled(data_get($proof, 'path'));
            })
            ->values();
        $verificationAttachmentsRequired = $isCrateRefillVerification && $existingVerificationProofs->isEmpty();
        $proofOfPaymentRules = ($request->input('status') === 'Cancelled'
            // Area Distributors submit verification files instead of a second,
            // hidden proof-of-payment field when sending an ADPO for review.
            || auth()->user()->hasAreaDistributorAccess()
            || $hasPaymentProof)
            ? 'nullable'
            : 'required';

        $request->validate([
            'status' => 'required|in:Pending,For Delivery,SO Created,Partial Received,For Verification,Completed,Cancelled',
            'payment_method' => 'sometimes|required|in:voucher,cash,gcash,bank_transfer,credit',
            'proof_of_payment' => $proofOfPaymentRules . '|array|max:5',
            'proof_of_payment.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120',
            'so_number' => 'nullable|required_if:status,SO Created|string|max:255',
            'payment_date' => 'nullable|required_if:status,SO Created|date',
            'delivery_date' => 'nullable|required_if:status,For Delivery|date',
            'dr_number' => 'nullable|required_if:status,For Delivery|string|max:255',
            'si_number' => 'nullable|required_if:status,For Delivery|string|max:255',
            'remarks' => $remarksRules,
            'items' => 'sometimes|array',
            'items.*.qty' => 'required_with:items|integer|min:0',
            'partial_items' => 'sometimes|array',
            'partial_items.*.received_qty' => 'required_with:partial_items|integer|min:0',
            'partial_items.*.receive_mode' => 'nullable|in:increment,cumulative',
            'partial_items.*.delivery_date' => 'nullable|date',
            'partial_items.*.dr_number' => 'nullable|string|max:255',
            'partial_receipts' => 'sometimes|array',
            'partial_receipts.*.confirmed_qty' => 'required_with:partial_receipts|integer|min:0',
            'verification_items' => $isCrateRefillVerification ? 'required|array' : 'nullable|array',
            'verification_items.*.qty' => 'required_with:verification_items|integer|min:0',
            // Existing proof files remain valid when an AD corrects a submission. A new
            // upload is required only for the first verification submission.
            'verification_attachments' => $verificationAttachmentsRequired ? 'required|array|max:5' : 'nullable|array|max:5',
            'verification_attachments.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($isSupplyingProvincialDistributor && !in_array($request->status, ['Pending', 'For Delivery', 'Partial Received', 'For Verification', 'Completed', 'Cancelled'])) {
            throw ValidationException::withMessages([
                'status' => 'Provincial Distributors may update a routed AD order through delivery, verification, partial receipt, completion, or cancellation.',
            ]);
        }

        if (!$isSupplyingProvincialDistributor && auth()->user()->hasAreaDistributorAccess() && !in_array($request->status, ['Pending', 'For Verification', 'Partial Received', 'Completed', 'Cancelled'])) {
            throw ValidationException::withMessages([
                'status' => 'Area Distributors may only select Pending, For Verification, Partial Received, Completed, or Cancelled.',
            ]);
        }

        if (
            !$isSupplyingProvincialDistributor
            && auth()->user()->hasAreaDistributorAccess()
            && in_array($order->status, ['Pending', 'SO Created'], true)
            && $request->status === 'Completed'
        ) {
            throw ValidationException::withMessages([
                'status' => 'A Pending or SO Created DPO cannot be marked Completed. Continue the delivery and verification workflow first.',
            ]);
        }

        if (!$isSupplyingProvincialDistributor && auth()->user()->hasAreaDistributorAccess() && $order->status === 'For Verification' && $request->status !== 'For Verification') {
            throw ValidationException::withMessages([
                'status' => 'This crate or refill order is under warehouse verification. You may update its submitted quantities and attachments, but only warehouse can change the status.',
            ]);
        }

        if ($isCrateRefillVerification) {
            if ($verificationItemIds->isEmpty()) {
                throw ValidationException::withMessages([
                    'verification_items' => 'This order has no products available for verification.',
                ]);
            }

            if ($order->status === 'Partial Received' && $order->items->contains(function ($item) {
                return (int) ($item->partial_received_qty ?? 0) < (int) $item->qty;
            })) {
                throw ValidationException::withMessages([
                    'verification_items' => 'Crate and refill verification is available only after every product in this DPO is fully received.',
                ]);
            }

            $submitted = collect($request->input('verification_items', []));
            if ($submitted->sum(function ($item) { return (int) data_get($item, 'qty', 0); }) < 1) {
                throw ValidationException::withMessages(['verification_items' => 'Enter a quantity for at least one product.']);
            }
            foreach ($submitted as $itemId => $input) {
                $item = $order->items->firstWhere('id', (int) $itemId);
                if (!$item || !$verificationItemIds->contains((int) $itemId) || (int) data_get($input, 'qty', 0) > (int) $item->qty) {
                    throw ValidationException::withMessages(['verification_items' => 'Verification quantities must match the products ordered.']);
                }
            }

            $newAttachmentCount = $request->hasFile('verification_attachments')
                ? count($request->file('verification_attachments'))
                : 0;
            if ($existingVerificationProofs->count() + $newAttachmentCount > 5) {
                throw ValidationException::withMessages([
                    'verification_attachments' => 'You can keep or attach a maximum of 5 verification proof files.',
                ]);
            }
        }

        if (
            $request->status === 'Partial Received'
            && $canManageWarehouseStylePartialDelivery
            && !$request->filled('dr_number')
            && !filled(
                $order->partialReceipts()->latest('id')->value('dr_number')
                    ?: $order->dr_number
            )
        ) {
            throw ValidationException::withMessages([
                'dr_number' => 'DR number is required and will be used for all received products.',
            ]);
        }

        if ($request->status === 'Cancelled' && !in_array($order->status, ['Pending', 'SO Created'])) {
            throw ValidationException::withMessages([
                'status' => 'Only Pending or SO Created orders may be cancelled.',
            ]);
        }

        $allowedPendingStatuses = $isSupplyingProvincialDistributor
            ? ['Pending', 'For Delivery', 'Partial Received', 'Cancelled']
            : ['Pending', 'SO Created', 'Cancelled'];
        if ($order->status === 'Pending' && !in_array($request->status, $allowedPendingStatuses)) {
            throw ValidationException::withMessages([
                'status' => $isSupplyingProvincialDistributor
                    ? 'Select For Delivery, Partial Delivery, or Cancelled to update this Provincial Distributor order.'
                    : 'The status must be changed to SO Created before selecting a later status.',
            ]);
        }

        $postedPartialItems = collect($request->input('partial_items', []));
        $postedPartialReceipts = collect($request->input('partial_receipts', []));
        $previousWarehouseDrNumber = null;

        if (
            $request->status === 'Partial Received'
            && $canManageWarehouseStylePartialDelivery
        ) {
            $latestPartialDrNumber = $order->partialReceipts()
                ->latest('id')
                ->value('dr_number');
            $previousWarehouseDrNumber = $latestPartialDrNumber ?: $order->dr_number;

            if (filled($previousWarehouseDrNumber)) {
                $request->merge([
                    'dr_number' => $this->incrementPartialDrNumber($previousWarehouseDrNumber, filled($latestPartialDrNumber)),
                ]);
            } elseif ($request->filled('dr_number')) {
                $request->merge([
                    'dr_number' => $this->normalizePartialDrNumber($request->dr_number),
                ]);
            }
        }

        $allReceivingConfirmed = $order->items()->get()->isNotEmpty()
            && $order->items()->get()->every(function ($item) {
                $confirmedQty = max(
                    (int) ($item->partial_received_qty ?? 0),
                    (int) $item->partialReceipts()->sum('confirmed_qty')
                );

                return $confirmedQty >= (int) $item->qty;
            })
            && !$order->partialReceipts()->get()->contains(function ($receipt) {
                return (int) $receipt->confirmed_qty < (int) $receipt->received_qty;
            });

        if ($request->status === 'Partial Received' && $postedPartialItems->isEmpty() && $request->has('items')) {
            $postedPartialItems = collect($request->items)->map(function ($item) {
                return ['received_qty' => data_get($item, 'qty', 0)];
            });
        }

        if ($request->status === 'Partial Received' && $request->filled('delivery_date')) {
            $postedPartialItems = $postedPartialItems->map(function ($item) use ($request) {
                $item['delivery_date'] = $request->delivery_date;

                return $item;
            });
        }

        if (
            $request->status === 'Partial Received'
            && $canManageWarehouseStylePartialDelivery
            && $request->filled('dr_number')
        ) {
            $postedPartialItems = $postedPartialItems->map(function ($item) use ($request) {
                if ((int) data_get($item, 'received_qty', 0) > 0) {
                    $item['dr_number'] = strtoupper(trim((string) $request->dr_number));
                }

                return $item;
            });
        }

        if ($request->status === 'Partial Received' && $postedPartialItems->isEmpty() && $postedPartialReceipts->isEmpty()) {
            throw ValidationException::withMessages([
                'partial_items' => 'Please enter at least one received product quantity.',
            ]);
        }

        if ($request->status === 'Completed' && $order->status === 'Partial Received' && auth()->user()->hasAreaDistributorAccess() && $postedPartialItems->isEmpty() && $postedPartialReceipts->isEmpty()) {
            if (!$allReceivingConfirmed) {
                throw ValidationException::withMessages([
                    'partial_items' => 'Please confirm all received products before completing this DPO.',
                ]);
            }
        }

        if ($request->has('items') || $postedPartialItems->isNotEmpty() || $postedPartialReceipts->isNotEmpty()) {
            $postedItems = collect($request->items ?? []);

            if ($request->status !== 'Partial Received' && $postedItems->contains(function ($item) {
                return (int) data_get($item, 'qty', 0) < 1;
            })) {
                throw ValidationException::withMessages([
                    'items' => 'Item quantities must be at least 1.',
                ]);
            }

            if ($request->status === 'Partial Received' && $postedPartialItems->isNotEmpty()) {
                if ($postedPartialItems->sum(function ($item) {
                    return (int) data_get($item, 'received_qty', 0);
                }) <= 0) {
                    throw ValidationException::withMessages([
                        'partial_items' => 'Please enter at least one received product quantity.',
                    ]);
                }

                $orderItems = $order->items()->whereIn('id', $postedPartialItems->keys()->all())->get()->keyBy('id');

                foreach ($postedPartialItems as $itemId => $item) {
                    $postedReceivedQty = (int) data_get($item, 'received_qty', 0);
                    $orderedItem = $orderItems->get((int) $itemId);

                    if (!$orderedItem) {
                        throw ValidationException::withMessages([
                            'partial_items' => 'Invalid received product selected.',
                        ]);
                    }

                    $orderedQty = (int) $orderedItem->qty;
                    $currentReceivedQty = min(max((int) ($orderedItem->partial_received_qty ?? 0), 0), $orderedQty);
                    $isIncrementReceive = data_get($item, 'receive_mode') === 'increment';
                    $receivedQty = $isIncrementReceive ? $currentReceivedQty + $postedReceivedQty : $postedReceivedQty;
                    $remainingQty = max($orderedQty - $currentReceivedQty, 0);
                    $isAdConfirmation = auth()->user()->hasAreaDistributorAccess();

                    if ($isAdConfirmation && !$isIncrementReceive && $postedReceivedQty > $currentReceivedQty) {
                        throw ValidationException::withMessages([
                            'partial_items' => 'AD confirmed quantity cannot be greater than the For Receiving quantity.',
                        ]);
                    }

                    if ($isIncrementReceive && $postedReceivedQty > $remainingQty) {
                        throw ValidationException::withMessages([
                            'partial_items' => 'For receiving quantity cannot be greater than the pending quantity.',
                        ]);
                    }

                    if ($receivedQty > $orderedQty) {
                        throw ValidationException::withMessages([
                            'partial_items' => 'Received quantity cannot be greater than the ordered quantity.',
                        ]);
                    }

                    $isNotFullyReceived = $receivedQty < $orderedQty;

                    $needsPartialDocs = $canManageWarehouseStylePartialDelivery
                        && (
                            ($isIncrementReceive && $postedReceivedQty > 0)
                            || (!$isIncrementReceive && $isNotFullyReceived)
                        );
                    $itemPartialDrNumber = $orderedItem->partialReceipts()
                        ->latest('id')
                        ->value('dr_number');
                    $orderPartialDrNumber = $order->partialReceipts()
                            ->latest('id')
                            ->value('dr_number');
                    $previousPartialDrNumber = $itemPartialDrNumber
                        ?: $orderedItem->partial_dr_number
                        ?: $orderPartialDrNumber
                        ?: $order->dr_number;
                    $isExistingPartialDr = filled($itemPartialDrNumber)
                        || filled($orderedItem->partial_dr_number)
                        || filled($orderPartialDrNumber);

                    if (
                        $needsPartialDocs
                        && $isIncrementReceive
                        && $postedReceivedQty > 0
                        && $currentReceivedQty > 0
                        && blank(data_get($item, 'dr_number'))
                        && filled($previousPartialDrNumber)
                    ) {
                        $item['dr_number'] = $this->incrementPartialDrNumber($previousPartialDrNumber, $isExistingPartialDr);
                        $postedPartialItems->put($itemId, $item);
                    }

                    if ($needsPartialDocs && blank(data_get($item, 'delivery_date'))) {
                        throw ValidationException::withMessages([
                            'partial_items' => 'Delivery date is required for each product that is not fully received.',
                        ]);
                    }

                    if ($needsPartialDocs && blank(data_get($item, 'dr_number'))) {
                        throw ValidationException::withMessages([
                            'partial_items' => 'DR number is required for each product that is not fully received.',
                        ]);
                    }
                }
            }

            if (in_array($request->status, ['Partial Received', 'Completed']) && auth()->user()->hasAreaDistributorAccess() && $postedPartialReceipts->isNotEmpty()) {
                if ($postedPartialReceipts->sum(function ($receipt) {
                    return (int) data_get($receipt, 'confirmed_qty', 0);
                }) <= 0) {
                    throw ValidationException::withMessages([
                        'partial_receipts' => 'Please confirm at least one received product quantity.',
                    ]);
                }

                $receiptModels = AdPurchaseOrderPartialReceipt::where('ad_purchase_order_id', $order->id)
                    ->whereIn('id', $postedPartialReceipts->keys()->all())
                    ->get()
                    ->keyBy('id');

                foreach ($postedPartialReceipts as $receiptId => $receiptInput) {
                    $receipt = $receiptModels->get((int) $receiptId);
                    $confirmedQty = (int) data_get($receiptInput, 'confirmed_qty', 0);

                    if (!$receipt) {
                        throw ValidationException::withMessages([
                            'partial_receipts' => 'Invalid partial receipt selected.',
                        ]);
                    }

                    $forConfirmationQty = max((int) $receipt->received_qty - (int) $receipt->confirmed_qty, 0);

                    if ($confirmedQty > $forConfirmationQty) {
                        throw ValidationException::withMessages([
                            'partial_receipts' => 'AD confirmed quantity cannot be greater than the DR quantity for receiving.',
                        ]);
                    }
                }
            }

            if ($request->status === 'Completed' && auth()->user()->hasAreaDistributorAccess() && ($postedPartialItems->isNotEmpty() || $postedPartialReceipts->isNotEmpty())) {
                $orderItems = $order->items()->get()->keyBy('id');
                $receiptModels = $postedPartialReceipts->isNotEmpty()
                    ? AdPurchaseOrderPartialReceipt::where('ad_purchase_order_id', $order->id)
                        ->whereIn('id', $postedPartialReceipts->keys()->all())
                        ->get()
                        ->keyBy('id')
                    : collect();
                $postedConfirmedByItem = [];

                foreach ($postedPartialReceipts as $receiptId => $receiptInput) {
                    $receipt = $receiptModels->get((int) $receiptId);

                    if ($receipt) {
                        $itemId = (int) $receipt->ad_purchase_order_item_id;
                        $postedConfirmedByItem[$itemId] = ($postedConfirmedByItem[$itemId] ?? 0) + (int) data_get($receiptInput, 'confirmed_qty', 0);
                    }
                }

                foreach ($orderItems as $orderedItem) {
                    $postedPartialItem = $postedPartialItems->get($orderedItem->id) ?: $postedPartialItems->get((string) $orderedItem->id, []);
                    $orderedQty = (int) $orderedItem->qty;
                    $currentReceivedQty = min(max((int) ($orderedItem->partial_received_qty ?? 0), 0), $orderedQty);
                    $postedReceivedQty = (int) data_get($postedPartialItem, 'received_qty', $currentReceivedQty);
                    $isIncrementReceive = data_get($postedPartialItem, 'receive_mode') === 'increment';
                    $finalReceivedQty = $isIncrementReceive
                        ? min($currentReceivedQty + $postedReceivedQty, $orderedQty)
                        : $postedReceivedQty;
                    $confirmedFromReceiptsQty = $orderedItem->partialReceipts()->sum('confirmed_qty') + ($postedConfirmedByItem[$orderedItem->id] ?? 0);

                    if ($postedPartialItems->isNotEmpty() && !$isIncrementReceive && $postedReceivedQty > $currentReceivedQty) {
                        throw ValidationException::withMessages([
                            'partial_items' => 'AD confirmed quantity cannot be greater than the For Receiving quantity.',
                        ]);
                    }

                    if (max($finalReceivedQty, $confirmedFromReceiptsQty) < $orderedQty) {
                        throw ValidationException::withMessages([
                            'partial_items' => 'All products must be confirmed received before completing this DPO.',
                        ]);
                    }
                }
            }
        }

        $oldStatus = $order->status;

        DB::transaction(function () use ($request, $order, $oldStatus, $postedPartialItems, $postedPartialReceipts, $isCrateRefillVerification, $verificationItemIds, $existingVerificationProofs) {
            $order->status = $request->status;

            if ($request->status === 'Cancelled' && $oldStatus !== 'Cancelled') {
                $voucherIds = $order->vouchers()->pluck('vouchers.id');

                // Keep compatibility with purchase orders created before multiple vouchers were supported.
                if ($voucherIds->isEmpty() && $order->voucher_id) {
                    $voucherIds->push($order->voucher_id);
                }

                Voucher::whereIn('id', $voucherIds->unique()->values())
                    ->lockForUpdate()
                    ->get()
                    ->each(function ($voucher) {
                        $voucher->used_count = max(0, (int) $voucher->used_count - 1);
                        $voucher->save();
                    });
            }

            if ($request->has('payment_method')) {
                $order->payment_method = $request->payment_method;
            }

            if ($request->hasFile('proof_of_payment')) {
                $uploadPath = public_path('uploads/adpo/proof-of-payment');

                if (!is_dir($uploadPath)) {
                    mkdir($uploadPath, 0755, true);
                }

                foreach ($request->file('proof_of_payment') as $file) {
                    $originalName = $file->getClientOriginalName();
                    $mimeType = $file->getClientMimeType();
                    $fileSize = $file->getSize();
                    $filename = 'adpo-' . $order->id . '-' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $path = 'uploads/adpo/proof-of-payment/' . $filename;

                    $file->move($uploadPath, $filename);
                    $order->paymentProofs()->create([
                        'path' => $path,
                        'original_name' => $originalName,
                        'mime_type' => $mimeType,
                        'file_size' => $fileSize,
                        'uploaded_by' => auth()->id(),
                    ]);

                    // Preserve compatibility with older screens that read this single-file column.
                    if (blank($order->proof_of_payment)) {
                        $order->proof_of_payment = $path;
                    }
                }
            }

            if ($request->has('so_number')) {
                $order->so_number = $request->so_number;
            }

            if ($request->has('payment_date')) {
                $order->payment_date = $request->payment_date;
            }

            if ($request->has('delivery_date')) {
                $order->delivery_date = $request->delivery_date;
            }

            if ($request->filled('dr_number') && blank($order->dr_number)) {
                $order->dr_number = $request->dr_number;
            }

            if ($request->has('si_number')) {
                $order->si_number = $request->si_number;
            }

            if ($request->filled('manual_dr_number') && blank($order->manual_dr_number)) {
                $order->manual_dr_number = $request->manual_dr_number;
            }

            if ($request->has('manual_si_number')) {
                $order->manual_si_number = $request->manual_si_number;
            }

            if ($request->has('remarks')) {
                $order->remarks = $request->remarks;
            }

            if ($isCrateRefillVerification && $request->hasFile('verification_attachments')) {
                $uploadPath = public_path('uploads/adpo/verification-proofs');
                if (!is_dir($uploadPath)) {
                    mkdir($uploadPath, 0755, true);
                }

                // Keep previously submitted proof files so a corrected quantity does not
                // discard the evidence that warehouse has already received.
                $proofs = $existingVerificationProofs->all();
                foreach ($request->file('verification_attachments') as $file) {
                    $filename = 'verification-' . $order->id . '-' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $path = 'uploads/adpo/verification-proofs/' . $filename;
                    $file->move($uploadPath, $filename);
                    $proofs[] = ['path' => $path, 'name' => $file->getClientOriginalName()];
                }
                $order->verification_proofs = json_encode($proofs);
            }

            if ($isCrateRefillVerification) {
                $legacyVerificationItems = [];
                // Save a row for every verification product, including a submitted
                // quantity of zero. This makes a later correction an update instead
                // of silently omitting the product from the verification record.
                foreach ($order->items->whereIn('id', $verificationItemIds) as $item) {
                    $submittedQty = min(
                        max((int) data_get($request->input('verification_items', []), $item->id . '.qty', 0), 0),
                        (int) $item->qty
                    );
                    $existingItem = $order->verificationItems()
                        ->where('ad_purchase_order_item_id', $item->id)
                        ->first();
                    $attributes = [
                        'product_name' => $item->product_name,
                        'ordered_qty' => (int) $item->qty,
                        'submitted_qty' => $submittedQty,
                        // A revised AD submission requires warehouse review again.
                        'warehouse_verified_qty' => !$existingItem || (int) $existingItem->submitted_qty !== $submittedQty
                            ? null
                            : $existingItem->warehouse_verified_qty,
                    ];
                    $order->verificationItems()->updateOrCreate(
                        ['ad_purchase_order_item_id' => (int) $item->id],
                        $attributes
                    );
                    $legacyVerificationItems[] = array_merge(['item_id' => (int) $item->id], $attributes);
                }

                // Retain a JSON snapshot for orders created before the normalized table
                // was introduced and for safe display if a relation is unavailable.
                $order->verification_items = json_encode($legacyVerificationItems);
                // The AD has submitted a corrected verification; remove the prior
                // warehouse incomplete notice from the order screen.
                $order->verification_incomplete_remarks = null;
                $order->verification_incomplete_notified_at = null;
                $order->verification_incomplete_notified_by = null;
            }

            if ($request->status === 'For Delivery' && $request->filled('delivery_date')) {
                $order->items()->get()->each(function ($item) use ($request) {
                    $item->partial_delivery_date = $request->delivery_date;
                    $item->save();
                });
            }

            if (in_array($request->status, ['Partial Received', 'Completed']) && $postedPartialItems->isNotEmpty()) {
                $items = $order->items()->whereIn('id', $postedPartialItems->keys()->all())->get();

                foreach ($items as $item) {
                    $postedPartialItem = $postedPartialItems->get($item->id) ?: $postedPartialItems->get((string) $item->id, []);
                    $postedReceivedQty = (int) data_get($postedPartialItem, 'received_qty', 0);
                    $orderedQty = (int) $item->qty;
                    $currentReceivedQty = min(max((int) ($item->partial_received_qty ?? 0), 0), $orderedQty);
                    $isIncrementReceive = data_get($postedPartialItem, 'receive_mode') === 'increment';
                    $receivedQty = $isIncrementReceive ? $currentReceivedQty + $postedReceivedQty : $postedReceivedQty;
                    $receiptQty = $isIncrementReceive ? $postedReceivedQty : max($receivedQty - $currentReceivedQty, 0);
                    $item->partial_received_qty = $receivedQty;

                    if (auth()->user()->role === 'Admin' && (!$isIncrementReceive || $postedReceivedQty > 0)) {
                        $isNotFullyReceived = $receivedQty < $orderedQty;
                        $shouldStorePartialDocs = ($isIncrementReceive && $postedReceivedQty > 0) || $isNotFullyReceived;
                        $item->partial_delivery_date = $shouldStorePartialDocs ? data_get($postedPartialItem, 'delivery_date') : null;
                        $item->partial_dr_number = $shouldStorePartialDocs ? data_get($postedPartialItem, 'dr_number') : null;

                        if ($receiptQty > 0 && filled(data_get($postedPartialItem, 'delivery_date')) && filled(data_get($postedPartialItem, 'dr_number'))) {
                            AdPurchaseOrderPartialReceipt::create([
                                'ad_purchase_order_id' => $order->id,
                                'ad_purchase_order_item_id' => $item->id,
                                'delivery_date' => data_get($postedPartialItem, 'delivery_date'),
                                'dr_number' => strtoupper((string) data_get($postedPartialItem, 'dr_number')),
                                'received_qty' => $receiptQty,
                                'confirmed_qty' => 0,
                                'status' => 'Pending',
                                'created_by' => auth()->id(),
                            ]);
                        }
                    }

                    $item->save();
                }
            } elseif ($request->has('items') && auth()->user()->role === 'Admin' && in_array($oldStatus, ['Pending', 'SO Created'])) {
                $items = $order->items()->whereIn('id', array_keys($request->items))->get();

                foreach ($items as $item) {
                    $qty = (int) data_get($request->items, $item->id . '.qty', $item->qty);
                    $item->qty = $qty;
                    $item->line_total = (float) $item->unit_price * $qty;
                    $item->save();
                }

                $order->subtotal = $order->items()->sum('line_total');
                $order->total_qty = $order->items()->sum('qty');
                $order->pickup_discount = $this->pickupLubaoDiscount($order->shipping_type, $order->items()->get());
                $taxableTotal = max(0, (float) $order->subtotal - (float) ($order->rebate_amount ?? 0) - (float) ($order->pickup_discount ?? 0));
                $ewtBase = $taxableTotal / 1.12;
                $withholdingTax = optional($order->ad)->withholding_tax ? ($ewtBase * 0.01) : 0;
                $order->withholding_tax = $withholdingTax;
                $order->total_amount = max(0, $taxableTotal - $withholdingTax);
            }

            if (in_array($request->status, ['Partial Received', 'Completed']) && auth()->user()->hasAreaDistributorAccess() && $postedPartialReceipts->isNotEmpty()) {
                $receipts = AdPurchaseOrderPartialReceipt::where('ad_purchase_order_id', $order->id)
                    ->whereIn('id', $postedPartialReceipts->keys()->all())
                    ->get();

                foreach ($receipts as $receipt) {
                    $receiptInput = $postedPartialReceipts->get($receipt->id) ?: $postedPartialReceipts->get((string) $receipt->id, []);
                    $confirmedQty = (int) data_get($receiptInput, 'confirmed_qty', 0);

                    if ($confirmedQty <= 0) {
                        continue;
                    }

                    $receipt->confirmed_qty = min((int) $receipt->received_qty, (int) $receipt->confirmed_qty + $confirmedQty);
                    $receipt->status = $receipt->confirmed_qty >= $receipt->received_qty ? 'Confirmed' : 'Partial Confirmed';
                    $receipt->confirmed_by = auth()->id();
                    $receipt->confirmed_at = now();
                    $receipt->save();
                }

            }

            if (
                auth()->user()->hasAreaDistributorAccess()
                && $oldStatus === 'Partial Received'
                && in_array($request->status, ['Partial Received', 'Completed'])
            ) {
                $items = $order->items()->with('partialReceipts')->get();
                $orderedTotal = $items->sum(function ($item) {
                    return (int) $item->qty;
                });
                $confirmedTotal = $items->sum(function ($item) {
                    return min(
                        (int) $item->qty,
                        max(
                            (int) ($item->partial_received_qty ?? 0),
                            (int) $item->partialReceipts->sum('confirmed_qty')
                        )
                    );
                });
                $pendingTotal = max($orderedTotal - $confirmedTotal, 0);
                $requiresCrateRefillVerification = $items->contains(function ($item) {
                    return preg_match('/\b(crate|refill)s?\b/i', (string) $item->product_name) === 1;
                });

                // A fully received DPO containing crates/refills is not complete
                // until the AD has submitted its verification details and the
                // warehouse has reviewed them.
                $order->status = $orderedTotal > 0 && $pendingTotal === 0 && !$requiresCrateRefillVerification
                    ? 'Completed'
                    : 'Partial Received';
            }

            $order->save();
        });

        $order->refresh();

        if ($oldStatus !== $order->status) {
            $this->notifyAdpoStatusChanged($order, $oldStatus);

            if ($order->status === 'SO Created') {
                $this->notifySoCreated($order, $oldStatus);
            }
        }

        if ($oldStatus !== $order->status || $isCrateRefillVerification) {
            $this->notifyWarehouseStatusChanged($order, $oldStatus);
        }

        Alert::success('ADPO Updated', 'ADPO updated successfully.');

        return back();
    }

    /**
     * Let the assigned warehouse return an incomplete crate/refill verification
     * submission to the Area Distributor without changing the ADPO status.
     */
    public function notifyIncompleteVerification(Request $request, $id)
    {
        $user = auth()->user();
        if ($user->role !== 'Admin' || blank($user->warehouse)) {
            abort(403);
        }

        $order = AdPurchaseOrder::with(['items', 'verificationItems', 'ad.userAds'])->findOrFail($id);
        $assignedWarehouse = $this->warehouseForOrder($order);
        if (!$assignedWarehouse || strtolower(trim((string) $user->warehouse)) !== $assignedWarehouse) {
            abort(403);
        }

        if ($order->status !== 'For Verification') {
            Alert::warning('Verification Unavailable', 'Only ADPOs currently under verification can be returned for incomplete quantities.');

            return back();
        }

        $request->validate([
            'warehouse_remarks' => 'nullable|string|max:1000',
            'warehouse_attachments' => 'nullable|array|max:5',
            'warehouse_attachments.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120',
            'warehouse_verification_items' => 'required|array',
            'warehouse_verification_items.*.qty' => 'required|integer|min:0',
        ]);

        $submittedByItem = $this->verificationSubmissionByItem($order);
        $incompleteItems = $this->verificationProducts($order)
            ->map(function ($item) use ($submittedByItem, $request) {
                $submittedItem = $submittedByItem->get($item->id);
                $submittedQty = (int) data_get($submittedItem, 'submitted_qty', 0);
                $warehouseQty = (int) data_get($request->input('warehouse_verification_items', []), $item->id . '.qty', -1);

                if ($warehouseQty < 0 || $warehouseQty > (int) $item->qty) {
                    throw ValidationException::withMessages([
                        'warehouse_verification_items' => 'Warehouse quantities must match the products ordered.',
                    ]);
                }

                if ($submittedItem instanceof \App\AdPurchaseOrderVerificationItem) {
                    $submittedItem->warehouse_verified_qty = $warehouseQty;
                    $submittedItem->save();
                }

                return [
                    'product_name' => $item->product_name,
                    'ordered_qty' => (int) $item->qty,
                    'ad_submitted_qty' => $submittedQty,
                    'warehouse_qty' => $warehouseQty,
                    'missing_qty' => max((int) $item->qty - $warehouseQty, 0),
                ];
            })
            ->filter(function ($item) {
                return $item['missing_qty'] > 0;
            })
            ->values();

        if ($incompleteItems->isEmpty()) {
            Alert::info('Submission Complete', 'All verification quantities have been fully submitted; no incomplete notice was sent.');

            return back();
        }

        $recipients = collect([
                $order->email_address,
                optional($order->ad)->email_address,
                optional(optional($order->ad)->userAds)->email,
            ])
            ->filter()
            ->unique()
            ->values();

        if ($recipients->isEmpty()) {
            Log::warning('ADPO incomplete-verification email skipped: no AD recipient email found.', [
                'ad_purchase_order_id' => $order->id,
                'po_number' => $order->po_number,
            ]);
            Alert::error('Email Not Sent', 'No email address is available for this Area Distributor.');

            return back();
        }

        // Keep a visible warehouse-to-AD response in the ADPO, even after the
        // email has been delivered, until the AD submits corrected quantities.
        $warehouseProofs = collect(json_decode($order->warehouse_verification_proofs ?: '[]', true) ?: [])
            ->filter(function ($proof) {
                return filled(data_get($proof, 'path'));
            })
            ->values()
            ->all();

        if ($request->hasFile('warehouse_attachments')) {
            if (count($warehouseProofs) + count($request->file('warehouse_attachments')) > 5) {
                throw ValidationException::withMessages([
                    'warehouse_attachments' => 'You can attach a maximum of 5 warehouse verification files.',
                ]);
            }

            $uploadPath = public_path('uploads/adpo/warehouse-verification-proofs');
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            foreach ($request->file('warehouse_attachments') as $file) {
                $filename = 'warehouse-verification-' . $order->id . '-' . uniqid() . '.' . $file->getClientOriginalExtension();
                $path = 'uploads/adpo/warehouse-verification-proofs/' . $filename;
                $file->move($uploadPath, $filename);
                $warehouseProofs[] = ['path' => $path, 'name' => $file->getClientOriginalName()];
            }
            $order->warehouse_verification_proofs = json_encode($warehouseProofs);
        }

        // Sending an incomplete notice never approves the order. Keep it in
        // warehouse review until the AD submits corrected quantities.
        $order->status = 'Completed';
        $order->verification_incomplete_remarks = $request->input('warehouse_remarks');
        $order->verification_incomplete_notified_at = now();
        $order->verification_incomplete_notified_by = $user->id;
        $order->save();

        try {
            Mail::to($recipients->all())->send(new AdPurchaseOrderVerificationIncompleteNotification(
                $order,
                $incompleteItems,
                $request->input('warehouse_remarks')
            ));
        } catch (\Exception $exception) {
            Log::error('ADPO incomplete-verification email failed.', [
                'ad_purchase_order_id' => $order->id,
                'po_number' => $order->po_number,
                'error' => $exception->getMessage(),
            ]);
            Alert::error('Email Not Sent', 'The incomplete verification notice could not be sent. Please try again.');

            return back();
        }

        Alert::success('Incomplete Notice Sent', 'The Area Distributor was emailed the incomplete crate/refill quantities.');

        return back();
    }

    /**
     * Complete a crate/refill verification only after the assigned warehouse has
     * confirmed that every submitted quantity meets the quantity ordered.
     */
    public function completeVerification($id)
    {
        $user = auth()->user();
        if ($user->role !== 'Admin' || blank($user->warehouse)) {
            abort(403);
        }

        $order = AdPurchaseOrder::with(['items', 'verificationItems', 'ad.userAds'])->findOrFail($id);
        $assignedWarehouse = $this->warehouseForOrder($order);
        if (!$assignedWarehouse || strtolower(trim((string) $user->warehouse)) !== $assignedWarehouse) {
            abort(403);
        }

        if ($order->status !== 'For Verification') {
            Alert::warning('Verification Unavailable', 'Only ADPOs currently under verification can be marked complete.');

            return back();
        }

        $verificationProducts = $this->verificationProducts($order);
        $submittedByItem = $this->verificationSubmissionByItem($order);
        $hasIncompleteQuantity = $verificationProducts->isEmpty() || $verificationProducts->contains(function ($item) use ($submittedByItem) {
            return (int) optional($submittedByItem->get($item->id))->submitted_qty < (int) $item->qty;
        });

        if ($hasIncompleteQuantity) {
            Alert::warning('Verification Incomplete', 'Every product under verification must have its full ordered quantity submitted before warehouse can complete this verification.');

            return back();
        }

        $oldStatus = $order->status;
        $order->status = 'Completed';
        $order->verification_incomplete_remarks = null;
        $order->verification_incomplete_notified_at = null;
        $order->verification_incomplete_notified_by = null;
        $order->save();

        // The standard ADPO status email notifies the AD that warehouse has
        // accepted the complete verification and completed the order.
        $this->notifyAdpoStatusChanged($order, $oldStatus);

        Alert::success('Verification Completed', 'Warehouse verified the submitted quantities and emailed the Area Distributor.');

        return back();
    }

    public function destroy($id)
    {
        $user = auth()->user();

        $order = AdPurchaseOrder::when($user->role !== 'Admin', function ($query) use ($user) {
                $query->where('ad_user_id', $user->id);
            })
            ->when($user->role === 'Admin' && filled($user->warehouse), function ($query) use ($user) {
                $query->forWarehouse($user->warehouse);
            })
            ->where('status', 'Pending')
            ->findOrFail($id);

        $order->delete();

        Alert::success('ADPO Deleted', 'ADPO deleted successfully.');

        return redirect()
            ->route('ad-purchase-orders.index');
    }

    private function pickupLubaoDiscount($shippingType, $items)
    {
        if ($shippingType !== 'pickup_lubao') {
            return 0;
        }

        return collect($items)->filter(function ($item) {
                return strpos(strtolower((string) $item->product_name), 'lpg refill') !== false;
            })
            ->sum(function ($item) {
                return (float) $item->line_total;
            }) * 0.02;
    }

    private function colorBreakdown(Item $product, array $line)
    {
        $productName = strtolower(trim((string) ($product->item ?: $product->product_name)));

        if (!$product->isGazLiteStoveKit()) {
            return [];
        }

        $colors = [];

        foreach (array_keys($product->availableStoveKitColors()) as $color) {
            $qty = (int) data_get($line, 'colors.' . $color, 0);

            if ($qty > 0) {
                $colors[$color] = $qty;
            }
        }

        return $colors;
    }

    private function sizeBreakdown(Item $product, array $line)
    {
        $productName = strtolower(trim((string) ($product->item ?: $product->product_name)));

        if (strpos($productName, 'gaz lite authorized retail partner uniform') === false) {
            return [];
        }

        $sizes = [];

        foreach ([
            'extra_small' => 'Extra Small',
            'small' => 'Small',
            'medium' => 'Medium',
            'large' => 'Large',
            'extra_large' => 'Extra Large',
        ] as $size => $label) {
            $qty = (int) data_get($line, 'sizes.' . $size, 0);

            if ($qty > 0) {
                $sizes[$label] = $qty;
            }
        }

        $otherQty = (int) data_get($line, 'sizes.other', 0);
        $otherLabel = trim((string) data_get($line, 'other_size', ''));

        if ($otherQty > 0) {
            $sizes[$otherLabel !== '' ? $otherLabel : 'Other'] = $otherQty;
        }

        return $sizes;
    }

    private function nextPoNumber()
    {
        do {
            $number = 'ADPO-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
        } while (AdPurchaseOrder::where('po_number', $number)->exists());

        return $number;
    }

    private function purchaseOrderProfile(User $user)
    {
        // Keep ad_id linked to the legacy AD table; only the submitter details
        // and awarded areas come from the role's current distributor profile.
        if ($user->role === User::ROLE_PROVINCIAL_DISTRIBUTOR) {
            return $user->provincialDistributor ?: $user->ad ?: $user;
        }

        return $user->ad ?: $user;
    }

    private function authorizedTerritory($ad)
    {
        $territories = $this->territoryOptions($ad);

        if ($territories->isEmpty()) {
            return null;
        }

        return $territories->implode(', ');
    }

    private function territoryOptions($ad)
    {
        if ($ad instanceof User) {
            $territory = collect([$ad->barangay, $ad->city, $ad->province, $ad->region])
                ->filter()
                ->implode(', ');

            return $territory !== '' ? collect([$territory]) : collect();
        }

        if (!$ad || !$ad->areas) {
            return collect();
        }

        return $ad->areas
            ->pluck('area_name')
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * Area Distributors may submit an order to a Provincial Distributor only
     * through a shared area or a PD province award matching the AD's saved region and province.
     */
    private function provincialDistributorQueryFor(User $user, $ad, $territory = null)
    {
        $query = User::query()->where('role', User::ROLE_PROVINCIAL_DISTRIBUTOR)
            ->where(function ($owners) {
                $owners->whereNull('is_distributor_personnel')->orWhere('is_distributor_personnel', false);
            });

        if (!in_array($user->role, [User::ROLE_AREA_DISTRIBUTOR, 'Admin'], true)) return $query->whereRaw('1 = 0');

        $areaNames = $territory ? collect([$territory]) : $this->territoryOptions($ad);
        $provinceAwardIds = $user->role === 'Admin' ? [] : app(\App\Services\DistributorTerritories::class)->matchingProvinceAwardIds($areaNames->all(), $ad);
        if ($user->role !== 'Admin' && $areaNames->isEmpty() && !$provinceAwardIds) return $query->whereRaw('1 = 0');
        $matchingProfile = function ($profile) use ($user, $areaNames, $provinceAwardIds) {
            $profile->where('status', 'Active');
            if ($user->role !== 'Admin') {
                $profile->whereHas('areas', function ($areas) use ($areaNames, $provinceAwardIds) {
                    $areas->where(function ($matching) use ($areaNames, $provinceAwardIds) {
                        $matching->whereIn('area_name', $areaNames->all());
                        if ($matching->getModel() instanceof \App\ProvincialDistributorArea && $provinceAwardIds) {
                            $matching->orWhereIn('id', $provinceAwardIds);
                        }
                    });
                });
            }
        };
        return $query->where(function ($profiles) use ($matchingProfile) {
            $profiles->whereHas('provincialDistributor', $matchingProfile)
                ->orWhere(function ($legacy) use ($matchingProfile) {
                    // Use the old AD profile only when no dedicated PD profile exists, even a deleted one.
                    $legacy->whereDoesntHave('provincialDistributor', function ($profile) { $profile->withTrashed(); })
                        ->whereHas('ad', function ($profile) use ($matchingProfile) {
                            $profile->whereNull('deleted_at');
                            $matchingProfile($profile);
                        });
                });
        });
    }

    /**
     * Uses the normalized verification table first, with the JSON snapshot as a
     * backward-compatible fallback for older ADPO submissions.
     */
    private function verificationSubmissionByItem(AdPurchaseOrder $order)
    {
        $submittedItems = $order->verificationItems->keyBy('ad_purchase_order_item_id');

        if ($submittedItems->isNotEmpty()) {
            return $submittedItems;
        }

        return collect(json_decode($order->verification_items ?: '[]', true) ?: [])
            ->filter(function ($item) {
                return filled(data_get($item, 'item_id'));
            })
            ->keyBy(function ($item) {
                return (int) data_get($item, 'item_id');
            });
    }

    private function notifyAssignedWarehouse(AdPurchaseOrder $po)
    {
        $po->loadMissing(['items', 'ad']);

        $warehouse = $this->warehouseForOrder($po);
        if (!$warehouse) return;

        $recipients = User::where('role', 'Admin')
            ->whereRaw('LOWER(TRIM(warehouse)) = ?', [$warehouse])
            ->whereNotNull('email')
            ->pluck('email')
            ->filter()
            ->unique()
            ->values();

        if ($recipients->isEmpty()) {
            Log::warning('ADPO notification skipped: no assigned warehouse email found.', [
                'ad_purchase_order_id' => $po->id,
                'po_number' => $po->po_number,
                'warehouse' => $warehouse,
            ]);

            return;
        }

        try {
            Mail::to($recipients->all())->send(new AdPurchaseOrderWarehouseNotification($po));
        } catch (\Exception $exception) {
            Log::error('ADPO warehouse notification failed.', [
                'ad_purchase_order_id' => $po->id,
                'po_number' => $po->po_number,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function notifyAdpoStatusChanged(AdPurchaseOrder $order, $oldStatus)
    {
        $order->loadMissing(['ad.userAds']);

        $recipients = collect([
                $order->email_address,
                optional($order->ad)->email_address,
                optional(optional($order->ad)->userAds)->email,
            ])
            ->filter()
            ->unique()
            ->values();

        if ($recipients->isEmpty()) {
            Log::warning('ADPO status email skipped: no AD recipient email found.', [
                'ad_purchase_order_id' => $order->id,
                'po_number' => $order->po_number,
            ]);

            return;
        }

        try {
            Mail::to($recipients->all())->send(new AdPurchaseOrderStatusUpdatedMail($order, $oldStatus));
        } catch (\Exception $exception) {
            Log::error('ADPO status email failed.', [
                'ad_purchase_order_id' => $order->id,
                'po_number' => $order->po_number,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function notifySoCreated(AdPurchaseOrder $order, $oldStatus)
    {
        try {
            Mail::to('emmanuel.novero@pascalresources.com.ph')
                ->send(new AdPurchaseOrderSoCreatedNotification($order, $oldStatus));
        } catch (\Exception $exception) {
            Log::error('ADPO SO-created email failed.', [
                'ad_purchase_order_id' => $order->id,
                'po_number' => $order->po_number,
                'so_number' => $order->so_number,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function notifyWarehouseStatusChanged(AdPurchaseOrder $order, $oldStatus)
    {
        if (!in_array($order->status, ['For Delivery', 'SO Created', 'Partial Received', 'For Verification'])) {
            return;
        }

        $order->loadMissing(['items', 'ad']);

        $warehouse = $this->warehouseForOrder($order);
        if (!$warehouse) return;
        $recipients = User::where('role', 'Admin')
            ->when($warehouse, function ($query) use ($warehouse) {
                $query->whereRaw('LOWER(warehouse) = ?', [$warehouse]);
            }, function ($query) {
                $query->whereNotNull('warehouse');
            })
            ->whereNotNull('email')
            ->pluck('email')
            ->filter()
            ->unique()
            ->values();

        if ($recipients->isEmpty()) {
            Log::warning('ADPO warehouse status email skipped: no warehouse recipient email found.', [
                'ad_purchase_order_id' => $order->id,
                'po_number' => $order->po_number,
                'status' => $order->status,
                'warehouse' => $warehouse,
            ]);

            return;
        }

        try {
            Mail::to($recipients->all())->send(new AdPurchaseOrderWarehouseStatusNotification($order, $oldStatus));
        } catch (\Exception $exception) {
            Log::error('ADPO warehouse status email failed.', [
                'ad_purchase_order_id' => $order->id,
                'po_number' => $order->po_number,
                'status' => $order->status,
                'warehouse' => $warehouse,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function warehouseForOrder(AdPurchaseOrder $order)
    {
        return app(AdpoRouting::class)->warehouseFor($order);
    }
}
