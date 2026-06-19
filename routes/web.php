<?php

use App\Http\Controllers\SystemPingController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BannerController;
use App\Livewire\Admin\Login as LivewireLogin;
use App\Livewire\Admin\Dashboard as LivewireDashboard;
use App\Livewire\Admin\Products\LoketBayar as LivewireLoketBayar;
use App\Livewire\Admin\Products\LoketBayarDetail as LivewireLoketBayarDetail;
use App\Livewire\Admin\Users\Index as LivewireUsers;
use App\Livewire\Admin\Kyc\Index as LivewireKyc;
use App\Livewire\Admin\MerchantKyc\Index as LivewireMerchantKyc;
use App\Livewire\Admin\MerchantKyc\MerchantList as LivewireMerchantList;
use App\Http\Controllers\Admin\MerchantKycController as AdminMerchantKycController;
use App\Livewire\Admin\Qris\Index as LivewireQris;
use App\Livewire\Admin\Brands\Index as LivewireBrands;
use App\Livewire\Admin\Products\DigiflazzProducts as LivewireDigiflazzProducts;
use App\Livewire\Admin\Products\DigiflazzDetail as LivewireDigiflazzDetail;
use App\Livewire\Admin\Transactions\Index as LivewireTransactions;
use App\Livewire\Admin\QrisTransactions\Index as LivewireQrisTransactions;
use App\Http\Controllers\Admin\BankTransferController;
use App\Http\Controllers\Admin\CategoryController;
use App\Livewire\Admin\Categories\Index as LivewireCategories;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KycController;
use App\Http\Controllers\Admin\OtpLogController;
use App\Http\Controllers\Admin\PaymentRequestController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\QrisMerchantController;
use App\Http\Controllers\Admin\QrisTransactionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SendNotificationController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TopupController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\TransferController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WithdrawalController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Http;

Route::post('/sys/ping', [SystemPingController::class, 'handle'])->name('sys.ping');

Route::get('/', function () {
    return redirect()->route('admin.login');
});

// Admin Auth
Route::get('/admin/login', LivewireLogin::class)->name('admin.login');
Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');

// Admin Panel
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/', LivewireDashboard::class)->name('dashboard');

    // Read-only pages
    Route::get('/users', LivewireUsers::class)->name('users.index');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('/kyc', LivewireKyc::class)->name('kyc.index');
    Route::get('/kyc/{user}', [KycController::class, 'show'])->name('kyc.show');
Route::get('/merchant-kyc', LivewireMerchantKyc::class)->name('merchant-kyc.index');    Route::get('/merchant-kyc/{merchant}', [AdminMerchantKycController::class, 'show'])->name('merchant-kyc.show');
Route::get('/merchants', LivewireMerchantList::class)->name('merchants.index');
Route::get('/merchants/{merchant}', [AdminMerchantKycController::class, 'detail'])->name('merchants.show');
    Route::get('/products', LivewireDigiflazzProducts::class)->name('products.index');
    Route::get('/transactions', LivewireTransactions::class)->name('transactions.index');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::get('/qris', LivewireQris::class)->name('qris.index');
    Route::get('/qris/{merchant}', [QrisMerchantController::class, 'show'])->name('qris.show');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::get('/banners', [BannerController::class, 'index'])->name('banners.index');
    Route::get('/categories', LivewireCategories::class)->name('categories.index');
    Route::get('/notifications', [SendNotificationController::class, 'index'])->name('notifications.index');
    Route::get("/topups", \App\Livewire\Admin\Topups\Index::class)->name("topups.index");
    Route::get('/transfers', [TransferController::class, 'index'])->name('transfers.index');
    Route::get('/bank-transfers', [BankTransferController::class, 'index'])->name('bank-transfers.index');
    Route::get('/payment-requests', [PaymentRequestController::class, 'index'])->name('payment-requests.index');
    Route::get('/qris-transactions', LivewireQrisTransactions::class)->name('qris-transactions.index');
    Route::get('/withdrawals', [WithdrawalController::class, 'index'])->name('withdrawals.index');
    Route::get('/brands', LivewireBrands::class)->name('brands.index');
    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/otp-logs', [OtpLogController::class, 'index'])->name('otp-logs.index');

    Route::middleware('admin.write')->group(function () {
        // Users
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/adjust-balance', [UserController::class, 'adjustBalance'])->name('users.adjust-balance');
        Route::post('/users/{user}/reset-pin', [UserController::class, 'resetPin'])->name('users.reset-pin');

        // KYC
        Route::post('/kyc/{user}/approve', [KycController::class, 'approve'])->name('kyc.approve');
        Route::post('/kyc/{user}/reject', [KycController::class, 'reject'])->name('kyc.reject');
Route::post('/merchant-kyc/{merchant}/approve', [AdminMerchantKycController::class, 'approve'])->name('merchant-kyc.approve');        Route::post('/merchant-kyc/{merchant}/reject', [AdminMerchantKycController::class, 'reject'])->name('merchant-kyc.reject');

        // Products
        Route::get('/products/loketbayar', LivewireLoketBayar::class)->name('products.loketbayar');
        Route::get('/products/loketbayar/{product}', LivewireLoketBayarDetail::class)->name('products.loketbayar.detail');
        Route::get('/products/loketbayar/template', function () {
            // Kolom minimal — cmd/is_active/category/group_name di-resolve otomatis dari product_type
            $headers  = ['product_code','product_name','product_type','operator_name','price','admin','fee'];
            $examples = [
                ['PLNTOKEN20000' ,'PLN Token 20.000' ,''              ,''          ,'1770','3000','0'],
                ['TELKOMSEL10000','Telkomsel 10.000' ,'pulsa_reguler' ,'TELKOMSEL' ,''    ,'2000','0'],
                ['TELKOMSEL25000','Telkomsel 25.000' ,'pulsa_reguler' ,'TELKOMSEL' ,''    ,'3000','0'],
            ];
            $csv = implode(',', $headers) . "\n";
            foreach ($examples as $row) { $csv .= implode(',', $row) . "\n"; }
            return response($csv, 200, [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="template_loket_bayar.csv"',
            ]);
        })->name('products.loketbayar.template');
        Route::post('/products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('products.toggle-status');
        Route::post('/products/loketbayar/{id}/toggle-status', [ProductController::class, 'toggleLoketbayarStatus'])->name('products.loketbayar.toggle-status');
        Route::get('/products/{product}/edit', LivewireDigiflazzDetail::class)->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::post('/products/bulk-price', [ProductController::class, 'bulkPrice'])->name('products.bulk-price');
        Route::post('/products/bulk-level-pricing', [ProductController::class, 'bulkLevelPricing'])->name('products.bulk-level-pricing');
        Route::post('/products/bulk-move-category', [ProductController::class, 'bulkMoveCategory'])->name('products.bulk-move-category');
        Route::post('/products/move-selected', [ProductController::class, 'moveSelected'])->name('products.move-selected');
        Route::post('/products/bulk-status', [ProductController::class, 'bulkStatus'])->name('products.bulk-status');
        Route::delete('/products/bulk-delete-category', [ProductController::class, 'bulkDeleteByCategory'])->name('products.bulk-delete-category');
        Route::post('/products/sync', [ProductController::class, 'sync'])->name('products.sync');

        // Transactions
        Route::post('/transactions/{transaction}/approve-withdrawal', [TransactionController::class, 'approveWithdrawal'])->name('transactions.approve-withdrawal');
        Route::post('/transactions/{transaction}/reject-withdrawal', [TransactionController::class, 'rejectWithdrawal'])->name('transactions.reject-withdrawal');
        Route::post('/transactions/{transaction}/update-status', [TransactionController::class, 'updateStatus'])->name('transactions.update-status');

        // QRIS Merchants
        Route::post('/qris/{merchant}/approve', [QrisMerchantController::class, 'approve'])->name('qris.approve');
        Route::post('/qris/{merchant}/reject', [QrisMerchantController::class, 'reject'])->name('qris.reject');

        // Settings
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/admin', [SettingController::class, 'createAdmin'])->name('settings.create-admin');
        Route::delete('/settings/admin/{user}', [SettingController::class, 'removeAdmin'])->name('settings.remove-admin');
        Route::post('/settings/ppob-provider', [SettingController::class, 'switchPpobProvider'])->name('settings.ppob-provider');

        // Banners
        Route::get('/banners/create', [BannerController::class, 'create'])->name('banners.create');
        Route::get('/banners/{banner}/edit', [BannerController::class, 'edit'])->name('banners.edit');
        Route::post('/banners', [BannerController::class, 'store'])->name('banners.store');
        Route::put('/banners/{banner}', [BannerController::class, 'update'])->name('banners.update');
        Route::delete('/banners/{banner}', [BannerController::class, 'destroy'])->name('banners.destroy');

        // Categories
        Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
        Route::post('/categories/reorder', [CategoryController::class, 'reorder'])->name('categories.reorder');

        // Send Notifications
        Route::post('/notifications/send', [SendNotificationController::class, 'send'])->name('notifications.send');

        // Services (CRUD)
        Route::get('/services/create', [ServiceController::class, 'create'])->name('services.create');
        Route::get('/services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
        Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
        Route::put('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
        Route::delete('/services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');
    });
});
