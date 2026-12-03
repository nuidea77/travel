<?php

namespace App\Support;

use App\Models\Destination;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Tour;
use Illuminate\Support\Str;

/**
 * Server-side SEO for the single-page app: every URL gets its own title,
 * description, canonical link, Open Graph / Twitter tags, JSON-LD and a
 * crawlable HTML snapshot of the main content, plus the right HTTP
 * status (404 for unknown pages). Vue replaces the snapshot on mount.
 */
class Seo
{
    public int $status = 200;

    public string $title = '';

    public string $description = '';

    public string $canonical = '';

    public string $image = '';

    public string $ogType = 'website';

    public bool $index = true;

    /** @var array<int, array<string, mixed>> */
    public array $jsonLd = [];

    /** crawlable HTML rendered inside #app before Vue mounts */
    public string $body = '';

    private array $settings;

    private string $base;

    public function __construct(string $path)
    {
        $this->base = rtrim((string) config('app.url'), '/');
        $this->settings = Setting::pluck('value', 'key')->all();
        $path = '/'.trim($path, '/');

        $this->canonical = $this->url($path);
        $this->image = $this->url($this->settings['hero_image'] ?? '/images/hero.jpg');
        $this->jsonLd[] = $this->organization();

        $this->resolve($path);

        $this->title = Str::limit($this->title, 65, '…');
        $this->description = Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->description))), 158, '…');
    }

    public function siteName(): string
    {
        return $this->settings['site_name'] ?? 'Magnificent Mongolia';
    }

    public function fullTitle(): string
    {
        return $this->title === '' || $this->title === $this->siteName()
            ? $this->siteName().' — Mongolia Tours & Travel'
            : $this->title.' | '.$this->siteName();
    }

    /* ── routing ─────────────────────────────────────────── */

    private function resolve(string $path): void
    {
        $tagline = $this->settings['tagline'] ?? 'Authentic Mongolian tours across all five regions of the country';

        if ($path === '/') {
            $this->title = $this->settings['hero_title'] ?? $this->siteName();
            $this->description = $tagline.'. Small-group departures and tailor-made private journeys run by a local team since '.($this->settings['founded_year'] ?? '2017').'.';
            $this->body = $this->homeBody();

            return;
        }

        if ($path === '/tours') {
            $this->title = 'Mongolia Tours';
            $this->description = 'Small group and private tours across Mongolia — the Gobi, Naadam, Khuvsgul, the Altai and beyond. Filter by theme, duration and destination.';
            $this->body = $this->listBody('Mongolia Tours', $this->description, $this->tourLinks());
            $this->jsonLd[] = $this->breadcrumbs([['Tours', '/tours']]);

            return;
        }

        if (preg_match('#^/tours/([a-z0-9-]+)$#', $path, $m)) {
            $tour = Tour::where('slug', $m[1])->where('is_published', true)
                ->with(['itineraryDays', 'destinations:id,name', 'categories:id,name'])->first();
            $tour ? $this->tour($tour) : $this->notFound();

            return;
        }

        if ($path === '/blogs') {
            $this->title = 'Mongolia Travel Blog';
            $this->description = 'Travel tips, festival guides, places to visit and the culture and history of Mongolia, written by our local team.';
            $this->body = $this->listBody('Mongolia Travel Blog', $this->description, $this->postLinks());
            $this->jsonLd[] = $this->breadcrumbs([['Blogs', '/blogs']]);

            return;
        }

        if (preg_match('#^/blogs/([a-z0-9-]+)$#', $path, $m)) {
            $post = Post::where('slug', $m[1])->where('is_published', true)->with('category:id,name')->first();
            $post ? $this->post($post) : $this->notFound();

            return;
        }

        if ($path === '/trip-calendar') {
            $this->title = 'Trip Calendar — Group Departures';
            $this->description = 'All upcoming small-group departure dates for our Mongolia tours, month by month, with prices and seats.';
            $this->body = $this->listBody('Trip Calendar', $this->description, $this->tourLinks(true));
            $this->jsonLd[] = $this->breadcrumbs([['Trip Calendar', '/trip-calendar']]);

            return;
        }

        if ($path === '/contact') {
            $this->title = 'Contact Us';
            $this->description = 'Plan your Mongolia trip with our team in Ulaanbaatar — call '.($this->settings['phone'] ?? '').', email '.($this->settings['email'] ?? '').' or send us a message.';
            $this->body = '<h1>Contact us</h1><p>'.e($this->description).'</p><p>'.e($this->settings['address'] ?? '').'</p>';
            $this->jsonLd[] = $this->breadcrumbs([['Contact', '/contact']]);

            return;
        }

        if (in_array($path, ['/about-us', '/about-mongolia', '/car-rental'], true)) {
            $page = Page::where('slug', ltrim($path, '/'))->first();
            $page ? $this->page($page, $path) : $this->notFound();

            return;
        }

        if ($path === '/admin' || str_starts_with($path, '/admin/')) {
            $this->title = 'Admin';
            $this->index = false;

            return;
        }

        $this->notFound();
    }

    /* ── page types ──────────────────────────────────────── */

    private function tour(Tour $tour): void
    {
        $this->title = $tour->title;
        $this->description = $tour->excerpt ?: strip_tags((string) $tour->overview);
        $this->ogType = 'article';
        if ($tour->image) {
            $this->image = $this->url($tour->image);
        }

        $days = $tour->itineraryDays->sortBy('day_number');
        $html = '<article><h1>'.e($tour->title).'</h1>';
        $html .= '<p>'.e($tour->duration_days.' days · '.($tour->type === 'join' ? 'Small group tour' : 'Private tour')
            .($tour->price_from > 0 ? ' · from '.number_format((float) $tour->price_from).' USD' : '')).'</p>';
        $html .= '<p>'.e($this->description).'</p>';
        if ($days->isNotEmpty()) {
            $html .= '<h2>Itinerary</h2><ol>';
            foreach ($days as $day) {
                $html .= '<li><strong>Day '.$day->day_number.': '.e($day->title).'</strong> '.e(Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags(str_replace('<', ' <', (string) $day->description)))), 220)).'</li>';
            }
            $html .= '</ol>';
        }
        if ($tour->destinations->isNotEmpty()) {
            $html .= '<p>Destinations: '.e($tour->destinations->pluck('name')->join(', ')).'</p>';
        }
        $this->body = $html.'</article><p><a href="/tours">All Mongolia tours</a></p>';

        $trip = [
            '@context' => 'https://schema.org',
            '@type' => 'TouristTrip',
            'name' => $tour->title,
            'description' => $this->plain($this->description),
            'url' => $this->canonical,
            'image' => $this->image,
            'touristType' => $tour->categories->pluck('name')->values()->all(),
            'provider' => ['@type' => 'TravelAgency', 'name' => $this->siteName(), 'url' => $this->base],
            'itinerary' => [
                '@type' => 'ItemList',
                'numberOfItems' => $days->count(),
                'itemListElement' => $days->values()->map(fn ($d, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'item' => ['@type' => 'TouristAttraction', 'name' => $d->map_label ?: $d->title],
                ])->all(),
            ],
        ];
        if ($tour->price_from > 0) {
            $trip['offers'] = [
                '@type' => 'Offer',
                'price' => (string) (float) $tour->price_from,
                'priceCurrency' => 'USD',
                'availability' => 'https://schema.org/InStock',
                'url' => $this->canonical,
            ];
        }
        $this->jsonLd[] = $trip;
        $this->jsonLd[] = $this->breadcrumbs([['Tours', '/tours'], [$tour->title, '/tours/'.$tour->slug]]);
    }

    private function post(Post $post): void
    {
        $this->title = $post->title;
        $this->description = $post->excerpt ?: strip_tags((string) $post->body);
        $this->ogType = 'article';
        if ($post->image) {
            $this->image = $this->url($post->image);
        }

        $this->body = '<article><h1>'.e($post->title).'</h1>'
            .'<p>'.e($this->description).'</p>'
            .HtmlSanitizer::clean((string) $post->body)
            .'</article><p><a href="/blogs">More articles</a></p>';

        $this->jsonLd[] = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => $this->plain($this->description),
            'image' => $this->image,
            'url' => $this->canonical,
            'mainEntityOfPage' => $this->canonical,
            'datePublished' => optional($post->published_at ?? $post->created_at)->toAtomString(),
            'dateModified' => optional($post->updated_at)->toAtomString(),
            'author' => ['@type' => 'Organization', 'name' => $post->author ?: $this->siteName()],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $this->siteName(),
                'logo' => ['@type' => 'ImageObject', 'url' => $this->url('/images/logo.png')],
            ],
            'articleSection' => $post->category?->name,
        ];
        $this->jsonLd[] = $this->breadcrumbs([['Blogs', '/blogs'], [$post->title, '/blogs/'.$post->slug]]);
    }

    private function page(Page $page, string $path): void
    {
        $this->title = $page->title;
        $this->description = $page->subtitle ?: strip_tags((string) $page->body);
        if ($page->image) {
            $this->image = $this->url($page->image);
        }
        $html = '<article><h1>'.e($page->title).'</h1>'.HtmlSanitizer::clean((string) $page->body).'</article>';
        if ($path === '/about-mongolia') {
            $html .= '<h2>Destinations</h2><ul>';
            foreach (Destination::orderBy('name')->get(['name', 'region']) as $d) {
                $html .= '<li>'.e($d->name).($d->region ? ' — '.e($d->region).' Mongolia' : '').'</li>';
            }
            $html .= '</ul>';
        }
        $this->body = $html;
        $this->jsonLd[] = $this->breadcrumbs([[$page->title, $path]]);
    }

    private function notFound(): void
    {
        $this->status = 404;
        $this->index = false;
        $this->title = 'Page not found';
        $this->description = 'This page does not exist. Browse our Mongolia tours or return to the homepage.';
        $this->body = '<h1>Page not found</h1><p><a href="/">Home</a> · <a href="/tours">Tours</a></p>';
    }

    /* ── snapshots ───────────────────────────────────────── */

    private function homeBody(): string
    {
        return '<h1>'.e($this->title).'</h1><p>'.e($this->description).'</p>'
            .'<h2>Featured tours</h2>'.$this->tourLinks(false, true)
            .'<h2>Travel guide</h2>'.$this->postLinks(6)
            .'<p><a href="/about-mongolia">About Mongolia</a> · <a href="/trip-calendar">Trip calendar</a> · <a href="/contact">Contact</a></p>';
    }

    private function listBody(string $h1, string $intro, string $links): string
    {
        return '<h1>'.e($h1).'</h1><p>'.e($intro).'</p>'.$links;
    }

    private function tourLinks(bool $joinOnly = false, bool $featuredFirst = false): string
    {
        $q = Tour::where('is_published', true);
        if ($joinOnly) {
            $q->where('type', 'join');
        }
        if ($featuredFirst) {
            $q->orderByDesc('is_featured');
        }
        $html = '<ul>';
        foreach ($q->orderBy('sort_order')->get(['title', 'slug', 'duration_days', 'excerpt']) as $t) {
            $html .= '<li><a href="/tours/'.e($t->slug).'">'.e($t->title).'</a> — '.$t->duration_days.' days. '.e(Str::limit((string) $t->excerpt, 140)).'</li>';
        }

        return $html.'</ul>';
    }

    private function postLinks(int $limit = 50): string
    {
        $html = '<ul>';
        foreach (Post::where('is_published', true)->latest('published_at')->limit($limit)->get(['title', 'slug', 'excerpt']) as $p) {
            $html .= '<li><a href="/blogs/'.e($p->slug).'">'.e($p->title).'</a> — '.e(Str::limit((string) $p->excerpt, 140)).'</li>';
        }

        return $html.'</ul>';
    }

    /* ── structured data ─────────────────────────────────── */

    private function organization(): array
    {
        $socials = json_decode($this->settings['socials'] ?? '{}', true) ?: [];

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'TravelAgency',
            'name' => $this->siteName(),
            'legalName' => $this->settings['legal_name'] ?? null,
            'url' => $this->base,
            'logo' => $this->url('/images/logo.png'),
            'image' => $this->url($this->settings['hero_image'] ?? '/images/hero.jpg'),
            'description' => $this->settings['tagline'] ?? null,
            'telephone' => $this->settings['phone'] ?? null,
            'email' => $this->settings['email'] ?? null,
            'foundingDate' => $this->settings['founded_year'] ?? null,
            'address' => isset($this->settings['address'])
                ? ['@type' => 'PostalAddress', 'streetAddress' => $this->settings['address'], 'addressLocality' => 'Ulaanbaatar', 'addressCountry' => 'MN']
                : null,
            'sameAs' => array_values(array_filter($socials, fn ($u) => HtmlSanitizer::safeUrl((string) $u))),
        ]);
    }

    /** @param array<int, array{0: string, 1: string}> $trail */
    private function breadcrumbs(array $trail): array
    {
        $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $this->base.'/']];
        foreach ($trail as $i => [$name, $path]) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $name, 'item' => $this->url($path)];
        }

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /* ── helpers ─────────────────────────────────────────── */

    public function url(string $path): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return $this->base.'/'.ltrim($path, '/');
    }

    private function plain(string $text): string
    {
        return trim(preg_replace('/\s+/', ' ', strip_tags($text)));
    }

    public function jsonLdScripts(): string
    {
        $out = '';
        foreach ($this->jsonLd as $block) {
            $json = json_encode($block, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
            $out .= '<script type="application/ld+json">'.$json.'</script>'."\n";
        }

        return $out;
    }
}
