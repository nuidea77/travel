<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Models\Tour;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $base = rtrim((string) config('app.url'), '/');
        $abs = fn (?string $p) => $p ? (preg_match('#^https?://#', $p) ? $p : $base.'/'.ltrim($p, '/')) : null;

        $latestTour = Tour::where('is_published', true)->max('updated_at');
        $latestPost = Post::where('is_published', true)->max('updated_at');

        $urls = [
            ['loc' => '/', 'lastmod' => max($latestTour, $latestPost), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => '/tours', 'lastmod' => $latestTour, 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => '/trip-calendar', 'lastmod' => $latestTour, 'changefreq' => 'weekly', 'priority' => '0.7'],
            ['loc' => '/blogs', 'lastmod' => $latestPost, 'changefreq' => 'weekly', 'priority' => '0.7'],
            ['loc' => '/contact', 'changefreq' => 'yearly', 'priority' => '0.5'],
        ];

        foreach (Page::whereIn('slug', ['about-us', 'about-mongolia', 'car-rental'])->get(['slug', 'updated_at', 'image', 'title']) as $page) {
            $urls[] = ['loc' => '/'.$page->slug, 'lastmod' => $page->updated_at, 'changefreq' => 'monthly', 'priority' => '0.6',
                'image' => $abs($page->image), 'image_title' => $page->title];
        }

        foreach (Tour::where('is_published', true)->orderBy('sort_order')->get(['slug', 'title', 'image', 'updated_at']) as $tour) {
            $urls[] = ['loc' => '/tours/'.$tour->slug, 'lastmod' => $tour->updated_at, 'changefreq' => 'monthly', 'priority' => '0.8',
                'image' => $abs($tour->image), 'image_title' => $tour->title];
        }

        foreach (Post::where('is_published', true)->latest('published_at')->get(['slug', 'title', 'image', 'updated_at']) as $post) {
            $urls[] = ['loc' => '/blogs/'.$post->slug, 'lastmod' => $post->updated_at, 'changefreq' => 'monthly', 'priority' => '0.6',
                'image' => $abs($post->image), 'image_title' => $post->title];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.e($base.($u['loc'] === '/' ? '/' : $u['loc'])).'</loc>';
            if (! empty($u['lastmod'])) {
                $xml .= '<lastmod>'.\Illuminate\Support\Carbon::parse($u['lastmod'])->toAtomString().'</lastmod>';
            }
            $xml .= '<changefreq>'.$u['changefreq'].'</changefreq><priority>'.$u['priority'].'</priority>';
            if (! empty($u['image']) && ! str_ends_with($u['image'], '.svg')) {
                $xml .= '<image:image><image:loc>'.e($u['image']).'</image:loc><image:title>'.e($u['image_title'] ?? '').'</image:title></image:image>';
            }
            $xml .= "</url>\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $base = rtrim((string) config('app.url'), '/');
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /api/\n\nSitemap: {$base}/sitemap.xml\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
