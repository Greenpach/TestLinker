<?php

use Illuminate\Support\Facades\Route;

// Le backend ne sert que l'API. La PWA est servie séparément (Cloudflare Pages / Nginx).
Route::get('/', fn () => response()->json(['name' => config('app.name'), 'api' => url('/api/v1')]));

// Laravel redirige les invités vers la route nommée « login » : on la fait pointer vers la PWA.
Route::get('/login', fn () => redirect(rtrim(config('app.frontend_url'), '/').'/login'))->name('login');
