<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
use App\Http\Controllers\UserController;
use App\Http\Controllers\DealerController;

Route::get('/', 'HomeController@index')->middleware(['auth', 'module.access'])->name('home');
Route::get('/ad-dashboard', 'HomeController@adDashboard')->middleware(['auth', 'module.access'])->name('ad-dashboard');
Route::get('/guest-order', 'OrderController@guestOrder')->middleware(['auth', 'module.access'])->name('guest-order');
Route::post('/guest-order', 'OrderController@storeGuest')->middleware(['auth', 'module.access'])->name('guest-order.store');

Auth::routes();

Route::get('password/reset', 'Auth\ForgotPasswordController@showLinkRequestForm')->name('password.request');
Route::post('password/email', 'Auth\ForgotPasswordController@sendResetLinkEmail')->name('password.email');
Route::get('password/otp', 'Auth\ForgotPasswordController@showOtpForm')->name('password.otp');
Route::post('password/verify-otp', 'Auth\ForgotPasswordController@verifyOtp')->name('password.verify-otp');
Route::get('password/reset/form', 'Auth\ForgotPasswordController@showResetForm')->name('password.reset.form');
Route::post('password/update', 'Auth\ForgotPasswordController@reset')->name('password.update');
Route::group(['middleware' => ['auth', 'module.access']], function () {

Route::view('/access-unavailable', 'users.no-access')->name('access.unavailable');

Route::get('/audit-trail', 'AuditTrailController@index')->name('audit-trail.index');
Route::get('/audit-trail/data', 'AuditTrailController@data')->name('audit-trail.data');
Route::get('/audit-trail/{id}', 'AuditTrailController@show')->where('id', '[0-9]+')->name('audit-trail.show');

Route::get('/bmc', 'BmcController@index')->name('bmc.index');
Route::get('/bmc/create', 'BmcController@create')->name('bmc.create');
Route::post('/bmc', 'BmcController@store')->name('bmc.store');
Route::get('/bmc/{id}', 'BmcController@show')->name('bmc.show');
Route::get('/bmc/{id}/edit', 'BmcController@edit')->name('bmc.edit');
Route::patch('/bmc/{id}', 'BmcController@update')->name('bmc.update');
Route::patch('/bmc/{id}/cancel', 'BmcController@cancel')->name('bmc.cancel');
Route::post('/bmc/{id}/payment', 'BmcController@payment')->name('bmc.payment');
Route::get('/bmc/{id}/payment-proof', 'BmcController@paymentProof')->name('bmc.payment-proof');
Route::get('/bmc/{id}/refund-proof', 'BmcController@refundProof')->name('bmc.refund-proof');
Route::get('/bmc/accountabilities/{id}', 'BmcController@accountability')->name('bmc.accountability');
Route::get('/bmc/accountabilities/{id}/preview', 'BmcController@accountabilityPreview')->name('bmc.accountability.preview');
Route::get('/bmc/accountabilities/{id}/signature-image', 'BmcController@signatureImage')->name('bmc.accountability.signature-image');
Route::get('/bmc/accountabilities/{id}/payment-proof', 'BmcController@accountabilityPaymentProof')->name('bmc.accountability-payment-proof');
Route::post('/bmc/accountabilities/{id}/signature', 'BmcController@signature')->name('bmc.signature');
Route::post('/bmc/accountabilities/{id}/returns', 'BmcController@returnItems')->name('bmc.return');
Route::post('/bmc/accountabilities/{id}/extensions', 'BmcController@extension')->name('bmc.extension');

// ldr
Route::get('/ldr', 'LayoutDesignController@index')->name('layout.index');
Route::get('/ldr/create', 'LayoutDesignController@create')->name('layout.create');
Route::post('/ldr', 'LayoutDesignController@store')->name('layout.store');
Route::get('/ldr/{id}', 'LayoutDesignController@show')->name('layout.show');
Route::get('/ldr/{id}/edit', 'LayoutDesignController@edit')->name('layout.edit');
Route::put('/ldr/{id}', 'LayoutDesignController@update')->name('layout.update');
Route::patch('/ldr/{id}/cancel', 'LayoutDesignController@cancel')->name('layout.cancel');

// Partner survey
Route::get('/surveys/create', 'SurveyController@create')->name('surveys.create');
Route::post('/surveys', 'SurveyController@store')->name('surveys.store');

Route::get('/home', 'HomeController@index')->name('home');
Route::get('/transactions','TransactionController@index')->name('transactions');
Route::get('/transactions/data', 'TransactionController@projectData')->name('transactions.data');
Route::get('/transactions/export', 'TransactionController@projectExport')->name('transactions.export');
Route::get('/ad-transactions','TransactionController@adTransactions')->name('ad-transactions');
Route::get('/customer-ads','TransactionController@customerAds')->name('customer-ads');
Route::delete('/transactions/{id}', 'TransactionController@destroy')->name('transactions.destroy');
Route::post('/transactions/bulk-delete', 'TransactionController@bulkDelete')->name('transactions.bulkDelete');

Route::get('/get-province-details', 'HomeController@getProvinceDetails')->name('province.details');

// Products
Route::get('/about', 'HomeController@about')->name('about');
Route::get('/items', 'ItemController@index')->name('items');
Route::post('/items', 'ItemController@store')->name('items.store');
Route::put('/items/{item}', 'ItemController@update')->name('items.update');
Route::delete('/items/{item}', 'ItemController@destroy')->name('items.destroy');
Route::get('/areas', 'AreaController@index')->name('areas');
Route::post('/areas', 'AreaController@store')->name('areas.store');
Route::put('/areas/{area}', 'AreaController@update')->name('areas.update');
Route::delete('/areas/{area}', 'AreaController@destroy')->name('areas.destroy');
Route::get('/mfis', 'MfiController@index')->name('mfis.index');
Route::post('/mfis', 'MfiController@store')->name('mfis.store');
Route::put('/mfis/{mfi}', 'MfiController@update')->name('mfis.update');
Route::delete('/mfis/{mfi}', 'MfiController@destroy')->name('mfis.destroy');
Route::get('/cooperatives', 'CooperativeController@index')->name('cooperatives.index');
Route::post('/cooperatives', 'CooperativeController@store')->name('cooperatives.store');
Route::put('/cooperatives/{cooperative}', 'CooperativeController@update')->name('cooperatives.update');
Route::delete('/cooperatives/{cooperative}', 'CooperativeController@destroy')->name('cooperatives.destroy');
Route::get('/products', 'ProductController@index')->name('products');
Route::get('/products/create', 'ProductController@create')->name('products.create');
Route::post('/products', 'ProductController@store')->name('products.store');
Route::put('/products/{id}', 'ProductController@update')->name('products.update');
Route::delete('/products/{product}', 'ProductController@destroy')->name('products.destroy');
Route::post('/products/bulk-update', 'ProductController@storeBulk')
    ->name('products.storeBulk');

// Inventory Transfer
Route::get('/inventory-transfers', 'InventoryTransferController@index')->name('inventory-transfers.index');
Route::get('/inventory-transfers/data', 'InventoryTransferController@movementHistoryData')->name('inventory-transfers.data');
Route::get('/inventory-transfers/stock-data', 'InventoryTransferController@stockBalancesData')->name('inventory-transfers.stock-data');
Route::post('/inventory-transfers', 'InventoryTransferController@store')->name('inventory-transfers.store');
Route::delete('/inventory-transfers/{id}', 'InventoryTransferController@destroy')->name('inventory-transfers.destroy');
Route::get('/warehouse/pull-out-requests', 'InventoryTransferController@warehousePullOuts')->name('warehouse-pull-outs.index');
Route::get('/warehouse/pull-out-requests/data', 'InventoryTransferController@warehousePullOutsData')->name('warehouse-pull-outs.data');
Route::post('/warehouse/pull-out-requests/{id}/review', 'InventoryTransferController@reviewPullOut')->name('warehouse-pull-outs.review');
Route::post('/warehouse/pull-out-requests/{id}/approve', 'InventoryTransferController@approvePullOutProducts')->name('warehouse-pull-outs.approve');
Route::post('/warehouse/pull-out-requests/{id}/release', 'InventoryTransferController@releasePullOutProducts')->name('warehouse-pull-outs.release');
Route::get('/warehouse/pull-out-requests/{id}/delivery-receipts', 'InventoryTransferController@pullOutDeliveryReceipts')->name('warehouse-pull-outs.delivery-receipts');
Route::get('/return-refund-requests', 'InventoryTransferController@returnRefundRequests')->middleware('auth')->name('return-refunds.index');
Route::post('/return-refund-requests/{id}/approve', 'InventoryTransferController@approveReturnRefund')->middleware('auth')->name('return-refunds.approve');
Route::post('/return-refund-requests/{id}/approve-products', 'InventoryTransferController@approveReturnRefundProducts')->middleware('auth')->name('return-refunds.approve-products');
Route::post('/return-refund-requests/{id}/documents', 'InventoryTransferController@uploadReturnDocuments')->middleware('auth')->name('return-refunds.documents');
Route::post('/return-refund-requests/{id}/receive', 'InventoryTransferController@receiveReturnRefund')->middleware('auth')->name('return-refunds.receive');
Route::post('/return-refund-requests/{id}/credit-memo', 'InventoryTransferController@submitReturnRefundCreditMemo')->middleware('auth')->name('return-refunds.credit-memo');
Route::post('/return-refund-requests/{id}/revert', 'InventoryTransferController@revertReturnRefund')->middleware('auth')->name('return-refunds.revert');
Route::post('/return-refund-requests/{id}/reviewed', 'InventoryTransferController@markReturnRefundReviewed')->middleware('auth')->name('return-refunds.reviewed');
Route::post('/return-refund-requests/{id}/president-approve', 'InventoryTransferController@approveReturnRefundByPresident')->middleware('auth')->name('return-refunds.president-approve');
Route::post('/return-refund-requests/{id}/president-revert', 'InventoryTransferController@revertReturnRefundByPresident')->middleware('auth')->name('return-refunds.president-revert');

Route::get('/storelocation', 'HomeController@storelocation')->name('storelocation');
Route::get('/api/locations-map', 'HomeController@getLocationsForMap')->name('locations.map');
Route::get('/api/location-details/{id}/{type}', 'HomeController@getLocationDetails')->name('location.details');
Route::get('/home/monthly-data', 'HomeController@getMonthlyDataAjax')->name('home.monthly-data');
Route::get('/home/chart-data', 'HomeController@getChartDataAjax')->name('home.chart-data');
Route::get('/home/live-overview', 'HomeController@liveOverview')->name('home.live-overview');
// Route::get('/ad/philippine-map', 'HomeController@philippineDealerMap');

Route::post('/store-transaction','TransactionController@store')->name('new-transaction');
Route::post('/store-transaction-admin','TransactionController@storeAdmin')->name('new-transaction');
Route::post('/store-transaction-ad','TransactionController@storeAd')->name('ad.new-transaction');
Route::get('user-profile','UserController@view');
Route::get('get-user/{id}','CustomerController@getUser');

Route::get('/search', 'SearchController@search')->name('search');
Route::get('/search/suggestions', 'SearchController@searchSuggestions')->name('search.suggestions');
Route::post('/loyalty-card/scan', 'SearchController@scanLoyaltyCard')->name('loyalty-card.scan');
Route::get('/profile/{id}/{type}', 'SearchController@viewProfile')->name('profile.view');
Route::post('/notification/save', 'NotificationController@saveNotification')->name('notification.save');
Route::post('/notification/mark-read', 'NotificationController@markAsRead')->name('notification.markRead');
Route::post('/notifications/mark-all-read', 'NotificationController@markAllAsRead')->name('notifications.markAllAsRead');
Route::get('/notifications/unread-count', 'NotificationController@getUnreadCount')->name('notifications.unreadCount');

// Route::get('/users','EditUserController@index')->name('users');
Route::put('edit-users/{id}', 'EditUserController@update')->name('edit-users');
Route::post('/new-admin','EditUserController@store')->name('new-admin');
Route::post('admin-privillege/{id}', 'EditUserController@updatePrivilege')->name('admin.privilege.update');
// Route::get('/users-data', 'EditUserController@datatable')->name('users.data');

// Area Distributor
Route::get('/ads','AreaDistributorController@index')->name('ads');
Route::get('/ads/data', 'AreaDistributorController@datatable')->name('ads.data');
Route::get('/ads/{id}/modal/{modal}', 'AreaDistributorController@directoryModal')->name('ads.modal');
Route::get('view-ad/{id}', 'AreaDistributorController@view')->name('ad.view');
Route::post('/new-ad','AreaDistributorController@store')->name('new-ad');
Route::put('edit-ads/{id}', 'AreaDistributorController@update')->name('edit-ads');
Route::post('/geocode-location', 'AreaDistributorController@geocodeLocation')->name('geocode.location');
Route::post('ad/{id}/areas/update', 'AreaDistributorController@updateAreas')->name('update.areas');
Route::get('ad/{id}/areas/{area}/offer-sheet', 'DistributorOfferSheetController@area')->name('ad.areas.offer-sheet');


// Provincial Distributor
Route::get('/pds','ProvincialDistributorController@index')->name('pds');
Route::get('/pds/data', 'ProvincialDistributorController@datatable')->name('pds.data');
Route::get('/pds/award-locations', 'ProvincialDistributorController@awardLocations')->name('pds.award-locations');
Route::get('/pds/{id}/modal/{modal}', 'ProvincialDistributorController@directoryModal')->name('pds.modal');
Route::get('/pds/{id}', 'ProvincialDistributorController@view')->name('pd.view');
Route::post('/pds', 'ProvincialDistributorController@store')->name('pds.store');
Route::put('/pds/{id}', 'ProvincialDistributorController@update')->name('pds.update');
Route::delete('/pds/{id}', 'ProvincialDistributorController@destroy')->name('pds.destroy');
Route::post('/pds/{id}/areas', 'ProvincialDistributorController@updateAreas')->name('pds.areas.update');
Route::get('/pds/{id}/areas/{area}/offer-sheet', 'DistributorOfferSheetController@provincial')->name('pds.areas.offer-sheet');

// Dealers Area Distributor
Route::get('/dealer-ads','AreaDistributorController@myDealer')->name('dealer-ads');
Route::get('/md-ads','AreaDistributorController@myMegaDealer')->name('md-ads');
Route::get('/charges', 'OtherChargeController@index')->name('charges');
Route::post('/charges', 'OtherChargeController@store')->name('charges.store');
Route::put('/charges/{charge}', 'OtherChargeController@update')->name('charges.update');
Route::delete('/charges/{charge}', 'OtherChargeController@destroy')->name('charges.destroy');

// Orders
Route::get('/orders','OrderController@index')->name('orders');
Route::get('/orders/export','OrderController@export')->name('orders.export');
Route::get('/orders/purchase-order','OrderController@purchaseOrder')->name('orders.purchase-order');
Route::post('/orders','OrderController@store')->name('orders.store');
Route::put('/orders/{id}', 'OrderController@update')->name('orders.update');

// Area Distributor Purchase Orders
Route::get('/adpo-tax/template', 'AdpoTaxCertificateController@template')->name('adpo-tax.template');
Route::get('/adpo-tax/{id}/download', 'AdpoTaxCertificateController@download')->name('adpo-tax.download');
Route::post('/adpo-tax/{id}/retry', 'AdpoTaxCertificateController@retry')->middleware('throttle:5,1')->name('adpo-tax.retry');
Route::get('/ad-purchase-orders', 'AdPurchaseOrderController@index')->name('ad-purchase-orders.index');
Route::get('/ad-purchase-orders/export', 'AdPurchaseOrderController@export')->name('ad-purchase-orders.export');
Route::get('/ad-purchase-orders/create', 'AdPurchaseOrderController@create')->name('ad-purchase-orders.create');
Route::post('/ad-purchase-orders', 'AdPurchaseOrderController@store')->name('ad-purchase-orders.store');
Route::get('/ad-purchase-orders/{id}/edit', 'AdPurchaseOrderController@edit')->name('ad-purchase-orders.edit');
Route::patch('/ad-purchase-orders/{id}', 'AdPurchaseOrderController@update')->name('ad-purchase-orders.update');
Route::post('/ad-purchase-orders/products/{item}/favorite', 'AdPurchaseOrderController@toggleFavoriteProduct')->name('ad-purchase-orders.products.favorite');
Route::get('/warehouse/ad-purchase-orders/region-v', 'AdPurchaseOrderController@regionVWarehouseIndex')->name('warehouse-ad-purchase-orders.region-v');
Route::get('/warehouse/ad-purchase-orders/region-v/export', 'AdPurchaseOrderController@exportRegionVWarehouse')->name('warehouse-ad-purchase-orders.region-v.export');
Route::get('/warehouse/ad-purchase-orders/plant', 'AdPurchaseOrderController@plantWarehouseIndex')->name('warehouse-ad-purchase-orders.plant');
Route::get('/warehouse/ad-purchase-orders/plant/export', 'AdPurchaseOrderController@exportPlantWarehouse')->name('warehouse-ad-purchase-orders.plant.export');
Route::get('/provincial-distributor/purchase-orders', 'AdPurchaseOrderController@provincialDistributorOrders')->name('provincial-distributor.purchase-orders');
Route::get('/ad-purchase-orders/{id}', 'AdPurchaseOrderController@show')->name('ad-purchase-orders.show');
Route::patch('/ad-purchase-orders/{id}/status', 'AdPurchaseOrderController@updateStatus')->name('ad-purchase-orders.updateStatus');
Route::post('/ad-purchase-orders/{id}/verification-incomplete', 'AdPurchaseOrderController@notifyIncompleteVerification')->name('ad-purchase-orders.verification-incomplete');
Route::post('/ad-purchase-orders/{id}/verification-complete', 'AdPurchaseOrderController@completeVerification')->name('ad-purchase-orders.verification-complete');
Route::delete('/ad-purchase-orders/{id}', 'AdPurchaseOrderController@destroy')->name('ad-purchase-orders.destroy');

Route::get('/dealers','DealerController@index')->name('dealers');
Route::get('/mds/data', 'DealerController@megaDealersData')->name('mds.data');
Route::get('/mds','DealerController@megaDealers')->name('mds');
Route::delete('/mds/{id}', 'DealerController@destroyMegaDealer')->name('mds.destroy');
Route::post('/new-dealer','DealerController@newDealer');
Route::post('/check-dealer-duplicate', 'DealerController@checkDuplicate')->name('check.dealer.duplicate');
Route::get('admin-crm-dealer/{source}/{id}', 'DealerController@viewAdminCrmDealer')->name('admin.crm.dealer.view');
Route::get('admin-crm-mega-dealer/{source}/{id}', 'DealerController@viewAdminCrmMegaDealer')->name('admin.crm.mega-dealer.view');
Route::get('view-dealer/{id}', 'DealerController@view')->name('dealer.view');
Route::get('view-mega-dealer/{id}', 'DealerController@viewMegaDealer')->name('mega-dealer.view');
Route::post('/change-avatar-dealer/{id}', 'DealerController@changeAvatar')->name('dealer.avatar.update');
Route::post('valid-id-dealer/{id}', 'DealerController@uploadValidId')->name('dealer.valid-id.update');
Route::post('/submit-contract-dealer/{id}','DealerController@contractSign')->name('sign');
Route::get('/dashboard-dealer','DealerController@show')->name('Dealer');
Route::post('/dealer/update/{id}', 'DealerController@update')->name('dealer.update');
Route::post('/mega-dealer/update/{id}', 'DealerController@updateMegaDealer')->name('mega-dealer.update');
Route::get('/get-zipcode1', [DealerController::class, 'getZipCode1']);

Route::get('/customers','CustomerController@index')->name('customers');
Route::get('/customers/data', 'CustomerController@datatable')->name('customers.data');
Route::get('/my-customers', 'CustomerController@myCustomers')->name('my-customers');
Route::get('/customer','CustomerController@view')->name('customer');
Route::get('/dashboard-customer','CustomerController@show')->name('customer');
Route::get('/new-customer','CustomerController@newCustomer')->name('newcustomer');
Route::get('admin-crm-customer/{source}/{id}', 'CustomerController@viewAdminCrmCustomer')->name('admin.crm.customer.view');
Route::get('view-client/{id}', 'CustomerController@view')->name('client.view');
Route::post('new-customer','CustomerController@saveCustomer')->name('saveCustomer');
Route::post('/customer/update/{id}', 'CustomerController@update')->name('customer.update');
Route::post('/change-avatar/{id}','CustomerController@changeAvatar')->name('changeAvatar');
Route::post('/valid-id/{id}','CustomerController@uploadValidId')->name('uploadValidId');
Route::post('/submit-contract/{id}','CustomerController@contractSign')->name('sign');

Route::get('/signature/{id}','CustomerController@sign');
Route::get('/signature-dealer/{id}','DealerController@sign');

Route::get('/rewards', 'RewardController@index')->name('rewards');
Route::post('/rewards', 'RewardController@store')->name('rewards.store');
Route::put('/rewards/{reward}', 'RewardController@update')->name('rewards.update');
Route::delete('/rewards/{reward}', 'RewardController@destroy')->name('rewards.destroy');

Route::post('/rewards/{id}/update-status', 'RewardController@updateStatus')->name('rewards.updateStatus');

Route::get('/vouchers', 'VoucherController@index')->name('vouchers');
Route::get('/my-vouchers', 'VoucherController@myVouchers')->name('vouchers.mine');
Route::get('/vouchers/export', 'VoucherController@export')->name('vouchers.export');
Route::get('/vouchers/distributor-areas', 'VoucherController@distributorAreas')->name('vouchers.distributor-areas');
Route::get('/vouchers/{voucher}/ad-orders', 'VoucherController@adOrders')->name('vouchers.ad-orders');
Route::get('/vouchers/{voucher}/ad-orders/export', 'VoucherController@exportAdOrders')->name('vouchers.ad-orders.export');
Route::get('/vouchers/import-template', 'VoucherController@exportImportTemplate')->name('vouchers.import-template');
Route::post('/vouchers', 'VoucherController@store')->name('vouchers.store');
Route::post('/vouchers/upload', 'VoucherController@upload')->name('vouchers.upload');
Route::put('/vouchers/{voucher}', 'VoucherController@update')->name('vouchers.update');
Route::delete('/vouchers/{voucher}', 'VoucherController@destroy')->name('vouchers.destroy');
Route::get('/vouchers/available-for-territory', 'VoucherController@availableForTerritory')->name('vouchers.available-for-territory');
Route::post('/vouchers/check', 'VoucherController@check')->name('vouchers.check');

// Raffles
Route::get('/raffles', 'RaffleController@index')->name('raffles');
Route::post('/raffles', 'RaffleController@store')->name('raffles.store');
Route::put('/raffles/{raffle}', 'RaffleController@update')->name('raffles.update');
Route::delete('/raffles/{raffle}', 'RaffleController@destroy')->name('raffles.destroy');
Route::post('/raffles/{raffle}/entries', 'RaffleController@storeEntry')->name('raffles.entries.store');
Route::delete('/raffles/{raffle}/entries/{entry}', 'RaffleController@destroyEntry')->name('raffles.entries.destroy');
Route::post('/raffles/{raffle}/draw', 'RaffleController@draw')->name('raffles.draw');

// Users
Route::get('/users/{id}/show', 'UserController@show')->name('users.show');

Route::post('/users/update', 'UserController@update')->name('users.update');
Route::post('/users/access-update', 'UserController@updateAccess')->name('users.access.update');

Route::get('/users/data', 'UserController@datatable')->name('users.data');

Route::get('/users','UserController@index')->name('users');
Route::post('/new-user','UserController@store')->name('new-admin');
Route::get('/users/award-locations', 'UserController@awardLocations')->name('users.award-locations');
Route::post('/users/mobile-otp/send', 'UserController@sendMobileOtp')->name('users.mobile-otp.send');
Route::post('/users/mobile-otp/verify', 'UserController@verifyMobileOtp')->name('users.mobile-otp.verify');
Route::post('/generate-partner-code', 'UserController@generatePartnerCode')->name('generate.partner.code');
Route::post('/check-mothers-name', 'UserController@checkMothersName')->name('check.mothers.name');
Route::post('/check-user-duplicate', 'UserController@checkDuplicate')->name('check.user.duplicate');
Route::post('/get-zipcode', [UserController::class, 'getZipCode'])->name('get.zipcode');

Route::get('/stock-requests', 'DealerStockRequestController@adminIndex')->name('admin.stock.requests');
Route::post('/stock-requests', 'DealerStockRequestController@store')->name('dealer.stock.requests.store');
Route::post('/stock-requests/{id}/approve', 'DealerStockRequestController@approve')->name('admin.stock.requests.approve');
Route::post('/stock-requests/{id}/reject', 'DealerStockRequestController@reject')->name('admin.stock.requests.reject');

// Reports
Route::get('/reports/daily-sales', 'ReportController@dailySalesReport')->name('dsr');
Route::get('/reports/pull-out-requests', 'InventoryTransferController@pullOutReport')->name('pull-out-report');
Route::get('/reports/pull-out-requests/data', 'InventoryTransferController@pullOutReportData')->name('pull-out-report.data');
Route::get('/reports/return-refund-requests', 'InventoryTransferController@returnRefundReport')->middleware('auth')->name('return-refund-report');
Route::get('/reports/return-refund-requests/data', 'InventoryTransferController@returnRefundReportData')->middleware('auth')->name('return-refund-report.data');
Route::post('/reports/pull-out-requests/{id}/confirm-replacement', 'InventoryTransferController@confirmPullOutReplacement')->middleware('auth')->name('pull-out-report.confirm-replacement');
Route::get('/reports/daily-sales/export', 'ReportController@exportDailySales')->name('reports.daily.export');
Route::get('/reports/distributor-other-charges', 'ReportController@distributorOtherChargesReport')->name('reports.distributor-other-charges');
Route::get('/reports/aging', 'ReportController@agingReport')->name('aging');
Route::get('/reports/aging-report-dealer', 'ReportController@dealerAgingReport')->name('aging-report-dealer');
Route::get('/reports/aging-report-customer', 'ReportController@customerAgingReport')->name('aging-report-customer');
Route::get('/reports/dpo-report', 'ReportController@dpoReport')->name('dpo');
Route::get('/reports/isl-report', 'ReportController@inventoryStockLevelReport')->name('isl');
Route::get('/reports/isl-report/export', 'ReportController@exportInventoryStockLevel')->name('isl.export');
Route::get('/reports/stock-inventory', 'ReportController@inventoryStockLevelReport')->name('stock-inventory');
Route::get('/reports/stock-inventory/export', 'ReportController@exportInventoryStockLevel')->name('stock-inventory.export');
Route::get('/reports/monthly-sales', 'ReportController@monthlySalesReport')->name('monthly-sales');
Route::get('/reports/monthly-sales/export', 'ReportController@exportMonthlySales')->name('monthly-sales.export');
Route::get('/reports/voucher-history', 'ReportController@voucherHistoryReport')->name('voucher-history');
Route::get('/reports/voucher-history/export', 'ReportController@exportVoucherHistory')->name('voucher-history.export');
Route::get('/reports/partner-surveys', 'SurveyReportController@index')->name('surveys.reports');
Route::get('/reports/signup-incentives', 'ReportController@signupIncentivesReport')->name('signup-incentives');
Route::get('/reports/signup-incentives/clients', 'ReportController@signupIncentiveClients')->name('signup-incentives.clients');
Route::get('/reports/signup-incentives/export', 'ReportController@exportSignupIncentives')->name('signup-incentives.export');
Route::get('/reports/signup-incentives/ad-export', 'ReportController@exportAdSignupIncentives')->name('signup-incentives.ad-export');
Route::get('/reports/ad-awarded-areas', 'ReportController@adAwardedAreasReport')->name('ad-awarded-areas');
Route::get('/reports/ad-awarded-areas/export', 'ReportController@exportAdAwardedAreas')->name('ad-awarded-areas.export');
Route::get('/reports/repeat-purchase-incentives', 'ReportController@repeatPurchaseIncentivesReport')->name('repeat-purchase-incentives');
Route::get('/reports/repeat-purchase-incentives/transactions', 'ReportController@repeatPurchaseTransactions')->name('repeat-purchase-incentives.transactions');
Route::get('/reports/repeat-purchase-incentives/export', 'ReportController@exportRepeatPurchaseIncentives')->name('repeat-purchase-incentives.export');
Route::get('/reports/center-chief-incentives', 'ReportController@centerChiefIncentivesReport')->name('center-chief-incentives');
Route::get('/reports/center-chief-incentives/transactions', 'ReportController@centerChiefIncentiveTransactions')->name('center-chief-incentives.transactions');
Route::get('/reports/center-chief-incentives/export', 'ReportController@exportCenterChiefIncentives')->name('center-chief-incentives.export');


});

Route::get('/test-db', function () {
    try {
        DB::connection('admin_crms2')->getPdo();

        return 'Connected!';
    } catch (\Exception $e) {
        return $e->getMessage();
    }
});
