<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductBarcode;
use App\Services\BarcodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductBarcodeController extends Controller
{
    public function __construct(private readonly BarcodeService $barcodeService)
    {
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $this->ensureCanManage($request, $product);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:100', 'unique:product_barcodes,code'],
            'type' => ['required', Rule::in(['ean13', 'code128', 'internal'])],
            'product_variant_id' => [
                'nullable',
                Rule::exists('product_variants', 'id')->where('product_id', $product->id),
            ],
            'is_primary' => ['sometimes', 'boolean'],
        ]);

        if ($validated['type'] === 'ean13' && ! $this->barcodeService->isValidEan13($validated['code'])) {
            return back()->withErrors([
                'code' => 'Code EAN-13 invalide : il doit contenir 13 chiffres avec une clé de contrôle valide.',
            ]);
        }

        $makePrimary = (bool) ($validated['is_primary'] ?? false)
            || ! $product->barcodes()->exists();

        if ($makePrimary) {
            $product->barcodes()->update(['is_primary' => false]);
        }

        $product->barcodes()->create([
            'code' => trim($validated['code']),
            'type' => $validated['type'],
            'product_variant_id' => $validated['product_variant_id'] ?? null,
            'is_primary' => $makePrimary,
        ]);

        return back()->with('success', 'Code-barres ajouté avec succès.');
    }

    public function generateInternal(Request $request, Product $product): RedirectResponse
    {
        $this->ensureCanManage($request, $product);

        $code = $this->barcodeService->generateInternalCode($product);
        $makePrimary = ! $product->barcodes()->exists();

        $product->barcodes()->create([
            'code' => $code,
            'type' => 'internal',
            'is_primary' => $makePrimary,
        ]);

        return back()->with('success', "Code-barres interne {$code} généré.");
    }

    public function setPrimary(Request $request, Product $product, ProductBarcode $barcode): RedirectResponse
    {
        $this->ensureCanManage($request, $product);
        abort_unless((int) $barcode->product_id === (int) $product->id, 404);

        $product->barcodes()->update(['is_primary' => false]);
        $barcode->update(['is_primary' => true]);

        return back()->with('success', 'Code-barres principal mis à jour.');
    }

    public function destroy(Request $request, Product $product, ProductBarcode $barcode): RedirectResponse
    {
        $this->ensureCanManage($request, $product);
        abort_unless((int) $barcode->product_id === (int) $product->id, 404);

        $wasPrimary = $barcode->is_primary;
        $barcode->delete();

        if ($wasPrimary) {
            $next = $product->barcodes()->first();
            if ($next) {
                $next->update(['is_primary' => true]);
            }
        }

        return back()->with('success', 'Code-barres supprimé.');
    }

    public function lookup(Request $request)
    {
        $code = trim((string) $request->query('code', ''));

        if ($code === '') {
            return response()->json(['product' => null], 422);
        }

        $barcode = ProductBarcode::with(['product.unit', 'product.brand', 'variant'])
            ->where('code', $code)
            ->first();

        if (! $barcode) {
            return response()->json(['product' => null], 404);
        }

        return response()->json([
            'barcode' => $barcode,
            'product' => $barcode->product,
        ]);
    }

    private function ensureCanManage(Request $request, Product $product): void
    {
        $user = $request->user();

        abort_unless(
            $user->role === 'admin'
                || ($user->role === 'user' && (int) $product->user_id === (int) $user->id),
            403
        );
    }
}
