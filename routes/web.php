<?php

use Illuminate\Support\Facades\Route;

// Single-page app: every non-API path renders the Vue shell.
// Real files in public/ (images, build assets, ...) are served before
// Laravel is ever hit, so only virtual routes land here.
Route::get('/{any?}', fn () => view('app'))
    ->where('any', '^(?!api(?:/|$)).*$');
