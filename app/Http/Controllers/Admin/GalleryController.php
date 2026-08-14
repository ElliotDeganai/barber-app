<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryItem;
use App\Models\Service;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class GalleryController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Gallery', [
            'items' => GalleryItem::with('service:id,name')->orderBy('position')->get()
                ->map(fn ($item) => [
                    'id'           => $item->id,
                    // URL absolue prête à l'emploi : la vue n'a pas à préfixer /storage
                    'url'          => asset('storage/' . $item->path),
                    'alt'          => $item->alt,
                    'service_id'   => $item->service_id,
                    'is_published' => $item->is_published,
                ]),
            'services' => Service::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, ImageUploadService $images)
    {
        $data = $request->validate([
            'images'     => ['required', 'array'],
            'images.*'   => ImageUploadService::rules(),
            'service_id' => ['nullable', 'exists:services,id'],
            'alt'        => ['nullable', 'string', 'max:160'],
        ]);

        foreach ($data['images'] as $image) {
            GalleryItem::create([
                'path'       => $images->store($image, 'gallery', 'gallery'),
                'alt'        => $data['alt'] ?? null,
                'service_id' => $data['service_id'] ?? null,
            ]);
        }

        return back()->with('success', 'Photos ajoutées.');
    }

    public function update(Request $request, GalleryItem $gallery)
    {
        $gallery->update($request->validate([
            'alt'          => ['nullable', 'string', 'max:160'],
            'service_id'   => ['nullable', 'exists:services,id'],
            'is_published' => ['boolean'],
            'position'     => ['integer', 'min:0'],
        ]));

        return back()->with('success', 'Photo mise à jour.');
    }

    public function destroy(GalleryItem $gallery, ImageUploadService $images)
    {
        $images->delete($gallery->path);
        $gallery->delete();

        return back()->with('success', 'Photo supprimée.');
    }
}
