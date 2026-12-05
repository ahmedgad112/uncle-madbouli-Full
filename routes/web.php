<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AddonController as AdminAddonController;
use App\Http\Controllers\Admin\BranchController as AdminBranchController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CodeController as AdminCodeController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GovernorateController as AdminGovernorateController;
use App\Http\Controllers\Admin\OfferController as AdminOfferController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PermissionController as AdminPermissionController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ShopSettingController as AdminShopSettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\GoogleAuthController as StaffGoogleAuthController;
use App\Http\Controllers\CallCenterController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\Customer\AuthController as CustomerAuthController;
use App\Http\Controllers\Customer\GoogleAuthController as CustomerGoogleAuthController;
use App\Http\Controllers\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Customer\ProductReviewController as CustomerProductReviewController;
use App\Http\Controllers\Customer\ProfileController as CustomerProfileController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\DeliveryProfileController;
use App\Http\Controllers\RoleDashboardController;
use App\Http\Controllers\OrderDispatchController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/menu', [StorefrontController::class, 'menu'])->name('storefront.menu');
Route::get('/branches', [StorefrontController::class, 'branches'])->name('storefront.branches');
Route::get('/offers', [StorefrontController::class, 'offers'])->name('storefront.offers');
Route::get('/about', [StorefrontController::class, 'about'])->name('storefront.about');
Route::get('/contact', [StorefrontController::class, 'contact'])->name('storefront.contact');
Route::get('/track', [StorefrontController::class, 'track'])->name('storefront.track');
Route::get('/products/{product}', [StorefrontController::class, 'show'])->name('storefront.products.show');

Route::middleware('guest')->group(function () {
    Route::get('/auth/google', [StaffGoogleAuthController::class, 'redirect'])->name('auth.google');
});

Route::get('/auth/google/callback', [StaffGoogleAuthController::class, 'callback'])->name('auth.google.callback');

Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
Route::delete('/cart/offers/{offer}', [CartController::class, 'destroyOffer'])->name('cart.offers.destroy');
Route::delete('/cart/{lineKey}', [CartController::class, 'destroy'])->name('cart.destroy')->where('lineKey', '[A-Za-z0-9_\-]+');

Route::middleware('storefront.ordering')->group(function () {
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::post('/cart/offers', [CartController::class, 'storeOffer'])->name('cart.offers.store');
    Route::patch('/cart', [CartController::class, 'update'])->name('cart.update');
    Route::patch('/cart/offers', [CartController::class, 'updateOffer'])->name('cart.offers.update');
});

Route::middleware(['customer.auth', 'storefront.ordering'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/discount', [CheckoutController::class, 'applyDiscount'])->name('checkout.discount.apply');
    Route::delete('/checkout/discount', [CheckoutController::class, 'removeDiscount'])->name('checkout.discount.remove');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
});

Route::middleware('guest:customer')->prefix('customer')->name('customer.')->group(function () {
    Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [CustomerAuthController::class, 'login'])->name('login.store');
    Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [CustomerAuthController::class, 'register'])->name('register.store');
    Route::get('/auth/google', [CustomerGoogleAuthController::class, 'redirect'])->name('auth.google');
});

Route::get('/customer/auth/google/callback', [CustomerGoogleAuthController::class, 'callback'])
    ->name('customer.auth.google.callback');

Route::middleware('customer.auth')->prefix('customer')->name('customer.')->group(function () {
    Route::get('/profile', [CustomerProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [CustomerProfileController::class, 'update'])->name('profile.update');
    Route::get('/auth/google/link', [CustomerGoogleAuthController::class, 'link'])->name('auth.google.link');
    Route::post('/auth/google/unlink', [CustomerGoogleAuthController::class, 'unlink'])->name('auth.google.unlink');
    Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
    Route::delete('/orders/{order}', [CustomerOrderController::class, 'destroy'])->name('orders.destroy');
    Route::post('/orders/{order}/reviews', [CustomerProductReviewController::class, 'store'])->name('orders.reviews.store');
    Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        Route::get('/products', [AdminProductController::class, 'index'])
            ->middleware('permission:products.view')
            ->name('products.index');
        Route::get('/products/import/template', [AdminProductController::class, 'importTemplate'])
            ->middleware('permission:products.create')
            ->name('products.import.template');
        Route::post('/products/import', [AdminProductController::class, 'import'])
            ->middleware('permission:products.create')
            ->name('products.import');
        Route::get('/products/create', [AdminProductController::class, 'create'])
            ->middleware('permission:products.create')
            ->name('products.create');
        Route::post('/products', [AdminProductController::class, 'store'])
            ->middleware('permission:products.create')
            ->name('products.store');
        Route::get('/products/{product}/edit', [AdminProductController::class, 'edit'])
            ->middleware('permission:products.update')
            ->name('products.edit');
        Route::put('/products/{product}', [AdminProductController::class, 'update'])
            ->middleware('permission:products.update')
            ->name('products.update');
        Route::patch('/products/{product}/availability', [AdminProductController::class, 'toggleAvailability'])
            ->middleware('permission:products.update')
            ->name('products.toggle-availability');
        Route::patch('/products/{product}/stock', [AdminProductController::class, 'updateStock'])
            ->middleware('permission:products.update')
            ->name('products.update-stock');
        Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])
            ->middleware('permission:products.delete')
            ->name('products.destroy');

        Route::get('/addons', [AdminAddonController::class, 'index'])
            ->middleware('permission:products.view')
            ->name('addons.index');
        Route::post('/addons', [AdminAddonController::class, 'store'])
            ->middleware('permission:products.create')
            ->name('addons.store');
        Route::put('/addons/{addon}', [AdminAddonController::class, 'update'])
            ->middleware('permission:products.update')
            ->name('addons.update');
        Route::delete('/addons/{addon}', [AdminAddonController::class, 'destroy'])
            ->middleware('permission:products.delete')
            ->name('addons.destroy');

        Route::get('/categories', [AdminCategoryController::class, 'index'])
            ->middleware('permission:categories.view')
            ->name('categories.index');
        Route::get('/categories/{category}', [AdminCategoryController::class, 'show'])
            ->middleware('permission:categories.view')
            ->name('categories.show');
        Route::post('/categories', [AdminCategoryController::class, 'store'])
            ->middleware('permission:categories.create')
            ->name('categories.store');
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])
            ->middleware('permission:categories.update')
            ->name('categories.update');
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])
            ->middleware('permission:categories.delete')
            ->name('categories.destroy');

        Route::get('/branches', [AdminBranchController::class, 'index'])
            ->middleware('permission:branches.view')
            ->name('branches.index');
        Route::post('/branches', [AdminBranchController::class, 'store'])
            ->middleware('permission:branches.create')
            ->name('branches.store');
        Route::put('/branches/{branch}', [AdminBranchController::class, 'update'])
            ->middleware('permission:branches.update')
            ->name('branches.update');
        Route::delete('/branches/{branch}', [AdminBranchController::class, 'destroy'])
            ->middleware('permission:branches.delete')
            ->name('branches.destroy');

        Route::get('/codes', [AdminCodeController::class, 'index'])
            ->middleware('permission:codes.view')
            ->name('codes.index');
        Route::post('/codes', [AdminCodeController::class, 'store'])
            ->middleware('permission:codes.create')
            ->name('codes.store');
        Route::post('/codes/bulk', [AdminCodeController::class, 'bulkStore'])
            ->middleware('permission:codes.create')
            ->name('codes.bulk-store');
        Route::put('/codes/{discountCode}', [AdminCodeController::class, 'update'])
            ->middleware('permission:codes.update')
            ->name('codes.update');
        Route::delete('/codes/{discountCode}', [AdminCodeController::class, 'destroy'])
            ->middleware('permission:codes.delete')
            ->name('codes.destroy');

        Route::get('/offers', [AdminOfferController::class, 'index'])
            ->middleware('permission:offers.view')
            ->name('offers.index');
        Route::post('/offers', [AdminOfferController::class, 'store'])
            ->middleware('permission:offers.create')
            ->name('offers.store');
        Route::put('/offers/{offer}', [AdminOfferController::class, 'update'])
            ->middleware('permission:offers.update')
            ->name('offers.update');
        Route::delete('/offers/{offer}', [AdminOfferController::class, 'destroy'])
            ->middleware('permission:offers.delete')
            ->name('offers.destroy');

        Route::get('/orders', [AdminOrderController::class, 'index'])
            ->middleware('permission:orders.view')
            ->name('orders.index');
        Route::get('/orders/create', [AdminOrderController::class, 'create'])
            ->middleware('permission:orders.create')
            ->name('orders.create');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])
            ->middleware('permission:orders.view')
            ->name('orders.show');
        Route::post('/orders', [AdminOrderController::class, 'store'])
            ->middleware('permission:orders.create')
            ->name('orders.store');
        Route::patch('/orders/{order}', [AdminOrderController::class, 'update'])
            ->middleware('permission:orders.update')
            ->name('orders.update');
        Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy'])
            ->middleware('permission:orders.delete')
            ->name('orders.destroy');

        Route::get('/reports', [AdminReportController::class, 'index'])
            ->middleware('permission:reports.view')
            ->name('reports.index');
        Route::get('/reports/export', [AdminReportController::class, 'exportExcel'])
            ->middleware('permission:reports.view')
            ->name('reports.export');

        Route::get('/customers/search', [AdminCustomerController::class, 'search'])
            ->middleware('permission:customers.view,customers.create')
            ->name('customers.search');
        Route::get('/customers', [AdminCustomerController::class, 'index'])
            ->middleware('permission:customers.view')
            ->name('customers.index');
        Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])
            ->middleware('permission:customers.view')
            ->name('customers.show');
        Route::post('/customers', [AdminCustomerController::class, 'store'])
            ->middleware('permission:customers.create')
            ->name('customers.store');
        Route::put('/customers/{customer}', [AdminCustomerController::class, 'update'])
            ->middleware('permission:customers.update')
            ->name('customers.update');
        Route::delete('/customers/{customer}', [AdminCustomerController::class, 'destroy'])
            ->middleware('permission:customers.delete')
            ->name('customers.destroy');

        Route::get('/users', [AdminUserController::class, 'index'])
            ->middleware('permission:users.view')
            ->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])
            ->middleware('permission:users.create')
            ->name('users.store');
        Route::patch('/users/{user}', [AdminUserController::class, 'update'])
            ->middleware('permission:users.update')
            ->name('users.update');
        Route::get('/users/{driver}/deliveries', [DeliveryProfileController::class, 'showDriver'])
            ->middleware('permission:users.view')
            ->name('users.deliveries');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])
            ->middleware('permission:users.delete')
            ->name('users.destroy');

        Route::get('/permissions', [AdminPermissionController::class, 'index'])
            ->middleware('permission:permissions.manage')
            ->name('permissions.index');
        Route::put('/permissions', [AdminPermissionController::class, 'update'])
            ->middleware('permission:permissions.manage')
            ->name('permissions.update');
        Route::post('/permissions/roles', [AdminPermissionController::class, 'storeRole'])
            ->middleware('permission:permissions.manage')
            ->name('permissions.roles.store');
        Route::patch('/permissions/roles/{role}', [AdminPermissionController::class, 'updateRole'])
            ->middleware('permission:permissions.manage')
            ->name('permissions.roles.update');
        Route::delete('/permissions/roles/{role}', [AdminPermissionController::class, 'destroyRole'])
            ->middleware('permission:permissions.manage')
            ->name('permissions.roles.destroy');

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])
            ->middleware('permission:activity_log.view')
            ->name('activity-logs.index');

        Route::get('/delivery-fee', [AdminShopSettingController::class, 'edit'])
            ->middleware('permission:orders.view')
            ->name('delivery-fee.edit');
        Route::put('/delivery-fee', [AdminShopSettingController::class, 'update'])
            ->middleware('permission:orders.update')
            ->name('delivery-fee.update');
        Route::put('/governorates', [AdminGovernorateController::class, 'update'])
            ->middleware('permission:orders.update')
            ->name('governorates.update');
    });

    Route::prefix('call-center')->name('call-center.')->middleware('permission:call_center.access')->group(function () {
        Route::get('/', [CallCenterController::class, 'index'])->name('index');
        Route::get('/customers/search', [CallCenterController::class, 'searchCustomer'])
            ->middleware('permission:call_center.customers.manage')
            ->name('customers.search');
        Route::post('/customers', [CallCenterController::class, 'storeCustomer'])
            ->middleware('permission:call_center.customers.manage')
            ->name('customers.store');
        Route::post('/orders', [CallCenterController::class, 'storeOrder'])
            ->middleware('permission:call_center.orders.create')
            ->name('orders.store');
    });

    Route::prefix('cashier')->name('cashier.')->middleware('permission:cashier.access')->group(function () {
        Route::get('/orders', [CashierController::class, 'index'])
            ->middleware('permission:cashier.orders.view')
            ->name('orders');
        Route::post('/branch', [CashierController::class, 'selectBranch'])
            ->middleware('permission:cashier.orders.view')
            ->name('branch.select');
        Route::delete('/branch', [CashierController::class, 'clearBranch'])
            ->middleware('permission:cashier.orders.view')
            ->name('branch.clear');
        Route::patch('/orders/{order}/status', [CashierController::class, 'updateStatus'])
            ->middleware('permission:cashier.orders.update')
            ->name('orders.update-status');
    });

    Route::prefix('delivery')->name('delivery.')->middleware('permission:delivery.access')->group(function () {
        Route::get('/profile', [DeliveryProfileController::class, 'show'])
            ->middleware('permission:delivery.orders.view')
            ->name('profile');
        Route::get('/orders', [DeliveryController::class, 'index'])
            ->middleware('permission:delivery.orders.view')
            ->name('orders');
        Route::patch('/orders/{order}/complete', [DeliveryController::class, 'complete'])
            ->middleware('permission:delivery.orders.complete')
            ->name('orders.complete');
        Route::patch('/pos-orders/{desktopOrder}/complete', [DeliveryController::class, 'completeDesktopOrder'])
            ->middleware('permission:delivery.orders.complete')
            ->name('pos-orders.complete');
    });

    Route::prefix('orders')->name('orders.')->group(function () {
        Route::patch('/{order}/assign-branch', [OrderDispatchController::class, 'assignBranch'])
            ->middleware('permission:orders.assign_branch')
            ->name('assign-branch');
        Route::patch('/{order}/assign-delivery', [OrderDispatchController::class, 'assignDelivery'])
            ->middleware('permission:orders.assign_delivery')
            ->name('assign-delivery');
    });

    Route::get('/dashboard', RoleDashboardController::class)->name('dashboard');
    Route::redirect('/cashier', '/cashier/orders')->name('cashier.index');
});

require __DIR__.'/settings.php';
