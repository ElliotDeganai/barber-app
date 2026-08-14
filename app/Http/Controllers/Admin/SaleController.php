<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductSale;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** §10 — saisie des ventes réalisées au salon (pas de paiement en ligne) */
class SaleController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Admin/Sales', [
            'filters' => $request->only('from', 'to'),
            'sales'   => ProductSale::with(['product:id,name', 'user:id,name'])
                ->when($request->from, fn ($q, $d) => $q->where('sold_at', '>=', $d))
                ->when($request->to, fn ($q, $d) => $q->where('sold_at', '<=', $d))
                ->orderByDesc('sold_at')
                ->paginate(25)
                ->withQueryString()
                ->through(fn ($sale) => [
                    'id'        => $sale->id,
                    'product'   => $sale->product?->name,
                    'user'      => $sale->user ? ['name' => $sale->user->name] : null,
                    'quantity'  => $sale->quantity,
                    'total_ht'  => (float) $sale->total_ht,
                    'total_ttc' => (float) $sale->total_ttc,
                    'sold_at'   => $sale->sold_at->toDateString(),   // jour, pas instant
                ]),
            'products' => Product::orderBy('name')->get(['id', 'name', 'price', 'vat_rate']),
            'clients'  => User::clients()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'user_id'    => ['nullable', 'exists:users,id'],   // client optionnel
            'quantity'   => ['required', 'integer', 'min:1', 'max:99'],
            'sold_at'    => ['required', 'date'],
            'unit_price_ttc' => ['nullable', 'numeric', 'min:0'],
        ]);

        $product = Product::findOrFail($data['product_id']);

        // Prix modifiable à la saisie (remise, ancien tarif), sinon prix courant du produit
        $ttc = round((float) ($data['unit_price_ttc'] ?? $product->price), 2);
        $ht  = round($ttc / (1 + (float) $product->vat_rate / 100), 2);

        ProductSale::create([
            'product_id'     => $product->id,
            'user_id'        => $data['user_id'] ?? null,
            'quantity'       => $data['quantity'],
            'unit_price_ht'  => $ht,
            'unit_price_ttc' => $ttc,
            'total_ht'       => round($ht * $data['quantity'], 2),
            'total_ttc'      => round($ttc * $data['quantity'], 2),
            'sold_at'        => $data['sold_at'],
        ]);

        return back()->with('success', 'Vente enregistrée.');
    }

    public function destroy(ProductSale $sale)
    {
        $sale->delete();

        return back()->with('success', 'Vente supprimée.');
    }
}
