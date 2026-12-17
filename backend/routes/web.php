<?php

use App\Modules\Billing\Http\Controllers\FakeCheckoutController;
use Illuminate\Support\Facades\Route;

// Le backend ne sert que l'API. La PWA est servie séparément (Cloudflare Pages / Nginx).
Route::get('/', fn () => response()->json(['name' => config('app.name'), 'api' => url('/api/v1')]));

// Laravel redirige les invités vers la route nommée « login » : on la fait pointer vers la PWA.
Route::get('/login', fn () => redirect(rtrim(config('app.frontend_url'), '/').'/login'))->name('login');

// Page de paiement simulée (prestataire « fake », développement local uniquement, introuvable en production).
Route::middleware(['billing', 'signed'])->prefix('billing/fake-checkout/{reference}')->group(function () {
    Route::get('/', [FakeCheckoutController::class, 'show'])->name('billing.fake-checkout');
    Route::get('{outcome}', [FakeCheckoutController::class, 'decide'])->name('billing.fake-decide');
});
