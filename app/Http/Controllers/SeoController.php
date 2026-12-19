<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;

class SeoController extends Controller
{
    public function sitemap()
    {
        if ((Setting::get('index_site', '1')) !== '1') {
            return response('', 404);
        }

        $withImages = Setting::get('sitemap_images', '1') === '1';
        $noindex = Page::where('noindex', true)->pluck('slug')->all();
        // Only posts that are indexable and are their own canonical page belong in a sitemap.
        $posts = Post::published()->get(['slug', 'updated_at', 'cover_image', 'cover_alt', 'title', 'noindex', 'canonical_url'])
            ->filter(fn ($p) => ! $p->noindex && (! $p->canonical_url || rtrim($p->canonical_url, '/') === rtrim($p->url, '/')));
        $latestPost = $posts->max('updated_at');

        $urls = [];
        foreach ([
            'home' => url('/'),
            'about' => route('about'),
            'services' => route('services'),
            'insights' => route('insights'),
            'privacy-policy' => route('privacy'),
            'terms-and-conditions' => route('terms'),
        ] as $slug => $loc) {
            if (in_array($slug, $noindex, true)) {
                continue;
            }
            $page = Page::bySlug($slug);
            $lastmod = $page?->updated_at;
            if ($latestPost && in_array($slug, ['home', 'insights'], true) && (! $lastmod || $latestPost->gt($lastmod))) {
                $lastmod = $latestPost;
            }
            $urls[] = ['loc' => $loc, 'lastmod' => $lastmod, 'priority' => $slug === 'home' ? '1.0' : (in_array($slug, ['privacy-policy', 'terms-and-conditions'], true) ? '0.6' : '0.8'), 'image' => null];
        }
        foreach ($posts as $post) {
            $image = $withImages ? $post->cover_image : null;
            if ($image && str_starts_with($image, '/')) {
                $image = url($image);
            }
            $urls[] = ['loc' => url('/insights/'.$post->slug), 'lastmod' => $post->updated_at, 'priority' => '0.6',
                'image' => $image && preg_match('#^https?://#i', $image) ? ['loc' => $image, 'title' => $post->cover_alt ?: $post->title] : null];
        }

        return response()->view('seo.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots()
    {
        $lines = ['User-agent: *'];
        if ((Setting::get('index_site', '1')) === '1') {
            $lines[] = 'Disallow: /admin';
            $lines[] = 'Disallow: /api/';
            foreach (preg_split('/\R/', (string) Setting::get('robots_extra', '')) as $extra) {
                $extra = trim($extra);
                if ($extra !== '') {
                    $lines[] = $extra;
                }
            }
            $lines[] = '';
            $lines[] = 'Sitemap: '.route('sitemap');
        } else {
            $lines[] = 'Disallow: /';
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
