
<?php

use App\DataTable\DataTable;
use App\DataTable\Resources\ProductsTable;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CostEntryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductBarcodeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SubFamilyController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Toutes les routes protégées par authentification
Route::middleware('auth')->group(function () {

    // Orders
    Route::post('/products/{product}/buy', [OrderController::class, 'store'])
        ->name('orders.store');

    Route::get('/orders', [OrderController::class, 'index'])
        ->name('orders.index');

    // Products Export, Selection Aggregates & Bulk Actions
    Route::get('/products/export', [ProductController::class, 'export'])
        ->name('products.export');
    Route::get('/products/aggregates', [ProductController::class, 'selectionAggregates'])
        ->name('products.aggregates');
    Route::post('/products/bulk', [ProductController::class, 'bulk'])
        ->name('products.bulk');

    // Products CRUD
    Route::resource('products', ProductController::class)
        ->except(['show']);

    // Product Variants
    Route::post('/products/{product}/variants', [ProductVariantController::class, 'store'])
        ->name('products.variants.store');
    Route::put('/products/{product}/variants/{variant}', [ProductVariantController::class, 'update'])
        ->name('products.variants.update');
    Route::delete('/products/{product}/variants/{variant}', [ProductVariantController::class, 'destroy'])
        ->name('products.variants.destroy');

    // Product Barcodes
    Route::get('/barcodes/lookup', [ProductBarcodeController::class, 'lookup'])
        ->name('barcodes.lookup');
    Route::post('/products/{product}/barcodes', [ProductBarcodeController::class, 'store'])
        ->name('products.barcodes.store');
    Route::post('/products/{product}/barcodes/generate', [ProductBarcodeController::class, 'generateInternal'])
        ->name('products.barcodes.generate');
    Route::patch('/products/{product}/barcodes/{barcode}/primary', [ProductBarcodeController::class, 'setPrimary'])
        ->name('products.barcodes.primary');
    Route::delete('/products/{product}/barcodes/{barcode}', [ProductBarcodeController::class, 'destroy'])
        ->name('products.barcodes.destroy');

    // Families
    Route::get('/families/create', [FamilyController::class, 'create'])
        ->name('families.create');

    Route::post('/families', [FamilyController::class, 'store'])
        ->name('families.store');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
    Route::get('/datatable-test', function (\Illuminate\Http\Request $request) {
        $table = DataTable::make(new ProductsTable, $request);
        $products = $table->paginate();

        return Inertia::render('DataTableTest', [
            'products' => $products,
            'table' => $table->meta($products),
            'aggregates' => $table->aggregates($products),
        ]);
    })->name('datatable.test');
    // Subfamilies CRUD
    Route::resource('sub-families', SubFamilyController::class);

    // Brands CRUD
    Route::resource('brands', BrandController::class)
        ->except(['show']);

    // Measurement Units CRUD
    Route::resource('units', UnitController::class)
        ->except(['show']);

    // Warehouses CRUD
    Route::resource('warehouses', WarehouseController::class)
        ->only(['index']);
    Route::middleware('role:admin,manager,user')->group(function () {
        Route::resource('warehouses', WarehouseController::class)
            ->only(['create', 'store', 'edit', 'update', 'destroy']);
    });

    // Stock Movements & Balances
    Route::get('/stock', [StockMovementController::class, 'index'])
        ->name('stock.index');
    Route::get('/stock/lots', [StockMovementController::class, 'lots'])
        ->name('stock.lots');
    Route::get('/stock/serials', [StockMovementController::class, 'serials'])
        ->name('stock.serials');
    Route::middleware('role:admin,manager,user')->group(function () {
        Route::get('/stock/create', [StockMovementController::class, 'create'])
            ->name('stock.create');
        Route::post('/stock', [StockMovementController::class, 'store'])
            ->name('stock.store');
    });

    // Suppliers & Customers
    Route::middleware('role:admin,manager,user')->group(function () {
        Route::resource('suppliers', SupplierController::class)
            ->except(['index', 'show']);
    });
    Route::middleware('role:admin,manager,seller,user')->group(function () {
        Route::resource('customers', CustomerController::class)
            ->except(['index', 'show']);
    });
    Route::resource('suppliers', SupplierController::class)->only(['index', 'show']);
    Route::resource('customers', CustomerController::class)->only(['index', 'show']);

    // Commercial Purchasing
    Route::middleware('role:admin,manager,user')->group(function () {
        Route::resource('purchases', PurchaseController::class)
            ->only(['create', 'store']);
        Route::post('/purchases/{purchase}/validate', [PurchaseController::class, 'validatePurchase'])
            ->name('purchases.validate');
        Route::post('/purchases/{purchase}/cancel', [PurchaseController::class, 'cancelPurchase'])
            ->name('purchases.cancel');
        Route::post('/purchases/{purchase}/payments', [PurchaseController::class, 'addPayment'])
            ->name('purchases.payments.store');
    });
    Route::resource('purchases', PurchaseController::class)->only(['index', 'show']);

    // Commercial Sales (separate from marketplace orders)
    Route::middleware('role:admin,manager,seller,user')->group(function () {
        Route::resource('sales', SaleController::class)
            ->only(['create', 'store']);
        Route::post('/sales/{sale}/validate', [SaleController::class, 'validateSale'])
            ->name('sales.validate');
        Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancelSale'])
            ->name('sales.cancel');
        Route::post('/sales/{sale}/payments', [SaleController::class, 'addPayment'])
            ->name('sales.payments.store');

        Route::resource('returns', ReturnController::class)
            ->only(['create', 'store']);
    });
    Route::resource('sales', SaleController::class)->only(['index', 'show']);
    Route::resource('returns', ReturnController::class)->only(['index']);

    // Cost Management (Actual Expenses vs Estimated Losses)
    Route::middleware('role:admin,manager,user')->group(function () {
        Route::resource('costs', CostEntryController::class)
            ->only(['create', 'store', 'destroy']);
    });
    Route::resource('costs', CostEntryController::class)->only(['index']);

    // Administration: Users & Settings (admin only)
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});

require __DIR__.'/auth.php';
