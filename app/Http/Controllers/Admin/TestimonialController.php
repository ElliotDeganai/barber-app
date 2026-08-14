<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TestimonialController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Testimonials', [
            'testimonials' => Testimonial::orderBy('position')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['position'] = (int) Testimonial::max('position') + 1;

        Testimonial::create($data);

        return back()->with('success', 'Avis ajouté.');
    }

    public function update(Request $request, Testimonial $testimonial)
    {
        $testimonial->update($this->validated($request));

        return back()->with('success', 'Avis mis à jour.');
    }

    public function destroy(Testimonial $testimonial)
    {
        $testimonial->delete();

        return back()->with('success', 'Avis supprimé.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'author'       => ['required', 'string', 'max:80'],
            'role'         => ['nullable', 'string', 'max:80'],
            'quote'        => ['required', 'string', 'max:600'],
            'rating'       => ['required', 'integer', 'min:1', 'max:5'],
            'avatar_seed'  => ['required', 'integer', 'min:1', 'max:6'],
            'is_published' => ['boolean'],
            'position'     => ['nullable', 'integer', 'min:0'],
        ]);
    }
}
