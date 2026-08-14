<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\GalleryItem;
use App\Models\Service;
use Illuminate\Http\Request;
use Inertia\Inertia;

class GalleryController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Client/Gallery', [
            'content'  => SiteSetting::tree('gallery'),
            'services' => Service::active()->get(['id', 'name']),
            'filter'   => $request->integer('service_id') ?: null,
            'items' => GalleryItem::published()
                ->when($request->integer('service_id'), fn ($q, $id) => $q->where('service_id', $id))
                ->get(['id', 'path', 'alt', 'service_id'])
                ->map(fn ($item) => [
                    'id'         => $item->id,
                    // URL absolue construite côté serveur : la vue n'a pas à
                    // préfixer /storage, ce qui évite les URL sans port en local.
                    'url'        => asset('storage/' . $item->path),
                    'alt'        => $item->alt,
                    'service_id' => $item->service_id,
                ]),
        ]);
    }
}
