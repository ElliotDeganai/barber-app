<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Products/Index', [
            'products' => Product::withCount('sales')->orderBy('position')->get()
                ->map(fn ($product) => array_merge($product->only([
                    'id', 'name', 'price', 'is_published', 'position',
                ]), [
                    'sales_count' => $product->sales_count,
                    'photo'       => $product->photo_path ? asset('storage/' . $product->photo_path) : null,
                ])),
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Products/Form', ['product' => null]);
    }

    public function store(Request $request, ImageUploadService $images)
    {
        $data = $this->validated($request);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $images->store($request->file('photo'), 'products', 'product');
        }

        Product::create($data);

        return redirect()->route('admin.products.index')->with('success', 'Produit créé.');
    }

    public function edit(Product $product)
    {
        return Inertia::render('Admin/Products/Form', ['product' => $product]);
    }

    public function update(Request $request, Product $product, ImageUploadService $images)
    {
        $data = $this->validated($request);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $images->replace($request->file('photo'), $product->photo_path, 'products', 'product');
        }

        $product->update($data);

        return redirect()->route('admin.products.index')->with('success', 'Produit mis à jour.');
    }

    public function destroy(Product $product, ImageUploadService $images)
    {
        if ($product->sales()->exists()) {
            return back()->with('error', 'Produit déjà vendu : dépubliez-le plutôt que de le supprimer.');
        }

        $images->delete($product->photo_path);

        $product->delete();

        return back()->with('success', 'Produit supprimé.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name'         => ['required', 'string', 'max:120'],
            'description'  => ['nullable', 'string', 'max:2000'],
            'price'        => ['required', 'numeric', 'min:0'],
            'vat_rate'     => ['required', 'numeric', 'min:0', 'max:100'],
            'is_published' => ['boolean'],
            'position'     => ['integer', 'min:0'],
            'photo'        => ImageUploadService::rules(),
        ]);
    }
}
