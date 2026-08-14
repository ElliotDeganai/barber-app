<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\MagicLink;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * §1 — accès des clients "offline" créés par le barbier, via lien à usage unique.
 * Réponse volontairement identique que le compte existe ou non (pas d'énumération).
 */
class MagicLinkController extends Controller
{
    /** Page de connexion client : réseaux sociaux + lien magique */
    public function create()
    {
        if (auth()->check()) {
            return redirect()->route('home');
        }

        return Inertia::render('Auth/ClientLogin');
    }

    public function send(Request $request)
    {
        $data = $request->validate([
            'email' => ['required_without:phone', 'nullable', 'email'],
            'phone' => ['required_without:email', 'nullable', 'string', 'max:30'],
        ]);

        $user = User::query()
            ->when($data['email'] ?? null, fn ($q, $e) => $q->where('email', $e))
            ->when($data['phone'] ?? null, fn ($q, $p) => $q->orWhere('phone', $p))
            ->first();

        if ($user && ! $user->is_admin) {
            $link = MagicLink::create([
                'user_id'    => $user->id,
                'token'      => Str::random(64),
                'channel'    => ($data['email'] ?? null) ? 'email' : 'sms',
                'expires_at' => now()->addMinutes(30),
            ]);

            if ($link->channel === 'email' && $user->email) {
                Mail::raw(
                    "Votre lien de connexion (valable 30 minutes) :\n\n" . route('magic.consume', $link->token),
                    fn ($m) => $m->to($user->email)->subject('Votre lien de connexion'),
                );
            }
            // TODO SMS : brancher un provider (Twilio, OVH SMS) pour $link->channel === 'sms'
        }

        return back()->with('success', 'Si un compte existe, un lien de connexion vient d\'être envoyé.');
    }

    public function consume(string $token)
    {
        $link = MagicLink::where('token', $token)->first();

        if (! $link || ! $link->isValid()) {
            return redirect()->route('home')->with('error', 'Lien expiré ou déjà utilisé.');
        }

        $link->update(['used_at' => now()]);

        Auth::login($link->user, remember: true);
        $request = request();
        $request->session()->regenerate();

        return redirect()->route('home');
    }
}
