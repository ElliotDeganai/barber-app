<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServicePhoto;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ServiceController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Services/Index', [
            'services' => Service::with('photos')->orderBy('position')->get()
                ->map(fn ($service) => array_merge($service->only([
                    'id', 'name', 'base_price', 'duration_min', 'is_active', 'position',
                ]), [
                    'photos' => $service->photos->map(fn ($photo) => [
                        'id'  => $photo->id,
                        'url' => asset('storage/' . $photo->path),
                        'alt' => $photo->alt,
                    ]),
                ])),
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Services/Form', ['service' => null]);
    }

    public function store(Request $request)
    {
        $service = Service::create($this->validated($request));
        $this->syncPhotos($request, $service);

        return redirect()->route('admin.services.index')->with('success', 'Prestation créée.');
    }

    public function edit(Service $service)
    {
        return Inertia::render('Admin/Services/Form', [
            'service' => array_merge($service->only([
                'id', 'name', 'description', 'base_price', 'duration_min', 'is_active', 'position',
            ]), [
                // URL absolue prête à l'emploi : la vue n'a pas à préfixer /storage
                'photos' => $service->photos->map(fn ($photo) => [
                    'id'  => $photo->id,
                    'url' => asset('storage/' . $photo->path),
                    'alt' => $photo->alt,
                ]),
            ]),
        ]);
    }

    public function update(Request $request, Service $service)
    {
        $service->update($this->validated($request));
        $this->syncPhotos($request, $service);

        return redirect()->route('admin.services.index')->with('success', 'Prestation mise à jour.');
    }

    public function destroy(Service $service)
    {
        if ($service->appointments()->exists()) {
            return back()->with('error', 'Prestation utilisée par des RDV : désactivez-la plutôt que de la supprimer.');
        }

        foreach ($service->photos as $photo) {
            app(ImageUploadService::class)->delete($photo->path);
        }

        $service->delete();

        return back()->with('success', 'Prestation supprimée.');
    }

    /** Supprime une seule photo d'exemple, sans toucher à la prestation. */
    public function destroyPhoto(ServicePhoto $photo, ImageUploadService $images)
    {
        $images->delete($photo->path);
        $photo->delete();

        return back()->with('success', 'Photo supprimée.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name'         => ['required', 'string', 'max:120'],
            'description'  => ['nullable', 'string', 'max:2000'],
            'base_price'   => ['required', 'numeric', 'min:0'],
            'duration_min' => ['required', 'integer', 'min:5', 'max:480'], // §2 durée obligatoire
            'is_active'    => ['boolean'],
            'position'     => ['integer', 'min:0'],
        ]);
    }

    private function syncPhotos(Request $request, Service $service): void
    {
        $request->validate(['photos.*' => ImageUploadService::rules()]);

        foreach ($request->file('photos', []) as $i => $file) {
            $service->photos()->create([
                'path'     => app(ImageUploadService::class)->store($file, 'services', 'service'),
                'position' => $i,
            ]);
        }
    }
}
