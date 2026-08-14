<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\BlockingService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Admin/Clients', [
            'filters' => $request->only('search', 'debt', 'blocked'),
            'clients' => User::clients()
                ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w
                    ->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")))
                ->when($request->boolean('debt'), fn ($q) => $q->inDebt())
                ->when($request->boolean('blocked'), fn ($q) => $q->blocked())
                ->orderByDesc('visits_count')
                ->paginate(25)
                ->withQueryString()
                ->through(fn ($u) => [
                    'id'          => $u->id,
                    'name'        => $u->name,
                    'email'       => $u->email,
                    'phone'       => $u->phone,
                    'visits'      => $u->visits_count,
                    'tier'        => $u->tier,
                    'debt_amount' => (float) $u->debt_amount,
                    'debt_note'   => $u->debt_note,
                    'is_blocked'  => $u->is_blocked,
                    'is_offline'  => $u->is_offline,
                ]),
        ]);
    }

    /** Création d'un client "offline" par le barbier (§1) */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'  => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        abort_if(! $data['email'] && ! ($data['phone'] ?? null), 422, 'Email ou téléphone requis.');

        User::create($data + [
            'role'       => 'client',
            'is_offline' => true,
            'password'   => Str::random(40),
        ]);

        return back()->with('success', 'Client créé. Envoyez-lui un lien magique pour qu\'il accède à son compte.');
    }

    /** §7 — régler ou modifier la dette (partiel possible) */
    public function updateDebt(Request $request, User $client)
    {
        $data = $request->validate([
            'debt_amount' => ['required', 'numeric', 'min:0'],
            'debt_note'   => ['nullable', 'string', 'max:500'],
        ]);

        $client->update($data);

        return back()->with('success', 'Dette mise à jour.');
    }

    public function toggleBlock(Request $request, User $client, BlockingService $blocking)
    {
        $client->is_blocked
            ? $blocking->unblock($client)
            : $blocking->block($client, $request->input('reason'));

        return back()->with('success', $client->is_blocked ? 'Client bloqué.' : 'Client débloqué.');
    }
}
