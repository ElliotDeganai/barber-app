<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\Product;
use Inertia\Inertia;

/** §10 — vitrine seule : mention "Disponible uniquement au salon", pas de panier */
class ProductController extends Controller
{
    public function index()
    {
        return Inertia::render('Client/Products', [
            'content'  => SiteSetting::tree('products'),
            'products' => Product::published()
                ->get(['id', 'name', 'description', 'photo_path', 'price'])
                ->map(fn ($product) => [
                    'id'          => $product->id,
                    'name'        => $product->name,
                    'description' => $product->description,
                    'price'       => (float) $product->price,
                    'photo'       => $product->photo_path ? asset('storage/' . $product->photo_path) : null,
                ]),
        ]);
    }
}
