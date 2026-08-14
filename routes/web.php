<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\Client;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Front client
|--------------------------------------------------------------------------
*/
Route::get('/', Client\HomeController::class)->name('home');
Route::get('/galerie', [Client\GalleryController::class, 'index'])->name('gallery');
Route::get('/produits', [Client\ProductController::class, 'index'])->name('products');
Route::get('/p/{page:slug}', [Client\PageController::class, 'show'])->name('page');

/*
| Accès client — social login + lien magique (§1)
*/
Route::get('/auth/{provider}/redirect', [Auth\SocialLoginController::class, 'redirect'])
    ->whereIn('provider', ['instagram', 'facebook', 'tiktok'])->name('social.redirect');
Route::get('/auth/{provider}/callback', [Auth\SocialLoginController::class, 'callback'])->name('social.callback');

Route::get('/connexion', [Auth\MagicLinkController::class, 'create'])->name('client.login');
Route::post('/lien-magique', [Auth\MagicLinkController::class, 'send'])->middleware('throttle:5,1')->name('magic.send');
Route::get('/lien-magique/{token}', [Auth\MagicLinkController::class, 'consume'])->name('magic.consume');

/*
| Espace client authentifié
*/
Route::middleware(['auth'])->group(function () {
    // Cible de redirection de Breeze après connexion — aiguille selon le rôle
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Routes de profil fournies par Breeze (elles vivaient dans son routes/web.php)
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profil', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/mes-rendez-vous', [Client\AppointmentController::class, 'index'])->name('account.appointments');
    Route::post('/rendez-vous/{appointment}/annuler', [Client\AppointmentController::class, 'cancel'])->name('appointments.cancel');
    Route::post('/propositions/{proposal}/accepter', [Client\AppointmentController::class, 'acceptProposal'])->name('proposals.accept');
    Route::post('/rendez-vous/{appointment}/refuser-proposition', [Client\AppointmentController::class, 'refuseProposal'])->name('proposals.refuse');

    // Tunnel de réservation — bloqué pour un client blacklisté (§9)
    Route::middleware('not.blocked')->prefix('reserver')->name('booking.')->group(function () {
        Route::get('/', [Client\BookingController::class, 'services'])->name('services');
        Route::get('/{service:slug}/creneaux', [Client\BookingController::class, 'slots'])->name('slots');
        Route::get('/{service:slug}/confirmation', [Client\BookingController::class, 'confirm'])->name('confirm');
        Route::post('/{service:slug}', [Client\BookingController::class, 'store'])->name('store');
    });
});

/*
|--------------------------------------------------------------------------
| Back office barbier
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    // Prestations & galerie
    Route::resource('services', Admin\ServiceController::class)->except('show');
    Route::delete('prestations/photos/{photo}', [Admin\ServiceController::class, 'destroyPhoto'])->name('services.photos.destroy');
    Route::resource('gallery', Admin\GalleryController::class)->only(['index', 'store', 'update', 'destroy']);

    // Disponibilités (§3)
    Route::get('disponibilites', [Admin\AvailabilityController::class, 'index'])->name('availability.index');
    Route::post('disponibilites/hebdo', [Admin\AvailabilityController::class, 'saveWeekly'])->name('availability.weekly');
    Route::post('disponibilites/pauses', [Admin\AvailabilityController::class, 'saveBreaks'])->name('availability.breaks');
    Route::post('disponibilites/exceptions', [Admin\AvailabilityController::class, 'storeException'])->name('availability.exceptions.store');
    Route::delete('disponibilites/exceptions/{exception}', [Admin\AvailabilityController::class, 'destroyException'])->name('availability.exceptions.destroy');

    // Rendez-vous (§4, §5)
    Route::get('rendez-vous', [Admin\AppointmentController::class, 'index'])->name('appointments.index');
    Route::post('rendez-vous/{appointment}/confirmer', [Admin\AppointmentController::class, 'confirm'])->name('appointments.confirm');
    Route::post('rendez-vous/{appointment}/refuser', [Admin\AppointmentController::class, 'refuse'])->name('appointments.refuse');
    Route::post('rendez-vous/{appointment}/contre-proposer', [Admin\AppointmentController::class, 'counterPropose'])->name('appointments.counter');
    Route::post('rendez-vous/{appointment}/realise', [Admin\AppointmentController::class, 'complete'])->name('appointments.complete');

    // Clients, dettes, blocage (§7, §9)
    Route::get('clients', [Admin\ClientController::class, 'index'])->name('clients.index');
    Route::post('clients', [Admin\ClientController::class, 'store'])->name('clients.store');
    Route::post('clients/{client}/dette', [Admin\ClientController::class, 'updateDebt'])->name('clients.debt');
    Route::post('clients/{client}/blocage', [Admin\ClientController::class, 'toggleBlock'])->name('clients.block');

    // Produits & ventes (§10)
    Route::resource('products', Admin\ProductController::class)->except('show');
    Route::resource('sales', Admin\SaleController::class)->only(['index', 'store', 'destroy']);

    // Statistiques (§11)
    Route::get('statistiques', Admin\StatsController::class)->name('stats');

    // Avis clients affichés sur la page d'accueil
    Route::get('avis', [Admin\TestimonialController::class, 'index'])->name('testimonials.index');
    Route::post('avis', [Admin\TestimonialController::class, 'store'])->name('testimonials.store');
    Route::post('avis/{testimonial}', [Admin\TestimonialController::class, 'update'])->name('testimonials.update');
    Route::delete('avis/{testimonial}', [Admin\TestimonialController::class, 'destroy'])->name('testimonials.destroy');

    // Contenu et réglages du site : un formulaire, un enregistrement
    Route::get('contenu', [Admin\ContentController::class, 'index'])->name('content.index');
    Route::post('contenu', [Admin\ContentController::class, 'update'])->name('content.update');
});

require __DIR__ . '/auth.php';
