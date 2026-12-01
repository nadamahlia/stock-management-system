
<?php

use App\DataTable\DataTable;
use App\DataTable\Resources\ProductsTable;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubFamilyController;
use App\Http\Controllers\UnitController;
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

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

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
});

require __DIR__.'/auth.php';
