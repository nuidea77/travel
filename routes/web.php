<?php

use App\Http\Controllers\SitemapController;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap']);
Route::get('/robots.txt', [SitemapController::class, 'robots']);

// Single-page app: every non-API path renders the Vue shell with
// server-side SEO for that URL (meta, JSON-LD, crawlable content and
// a real 404 status for unknown pages). Real files in public/ are
// served before Laravel is ever hit.
Route::get('/{any?}', function (Request $request) {
    $seo = new Seo($request->path());

    return response()->view('app', ['seo' => $seo], $seo->status);
})->where('any', '^(?!api(?:/|$)).*$');
