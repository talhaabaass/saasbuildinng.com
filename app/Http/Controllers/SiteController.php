<?php

namespace App\Http\Controllers;

use App\Models\ContentItem;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\Package;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use App\Support\SeoMeta;
use App\Support\Social;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    public function home()
    {
        $faqs = Faq::active()->get();

        return view('site.home', [
            'seo' => SeoMeta::for('home', ['schema' => array_filter([
                SeoMeta::organization(),
                SeoMeta::website(),
                $this->faqSchema($faqs),
            ])]),
            'services' => Service::active()->get(),
            'items' => ContentItem::grouped(),
            'packages' => Package::active()->get(),
            'posts' => Post::published()->limit(3)->get(),
            'faqs' => $faqs,
        ]);
    }

    public function services()
    {
        $faqs = Faq::active()->get();

        return view('site.services', [
            'seo' => SeoMeta::for('services', ['schema' => array_filter([
                SeoMeta::organization(),
                SeoMeta::breadcrumb([['Home', url('/')], ['Services', route('services')]]),
                $this->faqSchema($faqs),
            ])]),
            'services' => Service::detailed()->get(),
            'allServices' => Service::active()->get(),
            'items' => ContentItem::grouped(),
            'packages' => Package::active()->get(),
            'faqs' => $faqs,
        ]);
    }

    public function insights()
    {
        $posts = Post::published()->paginate(9);
        $page = $posts->currentPage();
        $base = SeoMeta::for('insights');
        $suffix = $page > 1 ? " – Page $page" : '';

        return view('site.insights', [
            'seo' => SeoMeta::for('insights', [
                // Every page of the list is its own canonical page, with its own title.
                'canonical' => $page > 1 ? route('insights', ['page' => $page]) : route('insights'),
                'title' => $base['title'].$suffix,
                'description' => $page > 1 ? $base['description'].' (Page '.$page.')' : $base['description'],
                'prev' => $posts->previousPageUrl(),
                'next' => $posts->nextPageUrl(),
                'schema' => [SeoMeta::breadcrumb([['Home', url('/')], ['Insights', route('insights')]])],
            ]),
            'posts' => $posts,
        ]);
    }

    public function privacy()
    {
        return $this->legalPage('privacy-policy', 'Privacy Policy');
    }

    public function about()
    {
        return $this->legalPage('about', 'About');
    }

    public function terms()
    {
        return $this->legalPage('terms-and-conditions', 'Terms & Conditions');
    }

    public function post(string $slug)
    {
        $post = Post::published()->with('author:id,name')->where('slug', $slug)->firstOrFail();
        $s = Setting::map();
        $image = $post->cover_image ?: ($s['og_image'] ?? '');

        $seo = SeoMeta::for('insights', [
            'title' => $post->meta_title ?: $post->title,
            'description' => $post->meta_description ?: $post->excerpt,
            'canonical' => $post->canonical_url ?: $post->url,
            'noindex' => (bool) $post->noindex,
            'image' => $image,
            'image_alt' => $post->cover_image ? ($post->cover_alt ?: $post->title) : ($s['site_name'] ?? ''),
            'type' => 'article',
            'published' => $post->published_at?->toIso8601String(),
            'modified' => $post->updated_at?->toIso8601String(),
            'schema' => [SeoMeta::breadcrumb([['Home', url('/')], ['Insights', route('insights')], [$post->title, $post->url]]), [
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $post->title,
                'wordCount' => str_word_count(strip_tags((string) $post->content)),
                'keywords' => $post->focus_keyword ?: null,
                'inLanguage' => str_replace('_', '-', $s['og_locale'] ?? 'en_US'),
                'description' => $post->meta_description ?: $post->excerpt,
                'image' => $image ?: null,
                'datePublished' => $post->published_at?->toIso8601String(),
                'dateModified' => $post->updated_at?->toIso8601String(),
                'mainEntityOfPage' => $post->url,
                'author' => $post->author
                    ? ['@type' => 'Person', 'name' => $post->author->name]
                    : ['@type' => 'Organization', 'name' => $s['site_name']],
                'publisher' => ['@type' => 'Organization', 'name' => $s['site_name'], 'logo' => ['@type' => 'ImageObject', 'url' => $s['logo_url']]],
            ]],
        ]);

        return view('site.post', [
            'seo' => $seo,
            'post' => $post,
            'related' => Post::published()->where('id', '!=', $post->id)->limit(3)->get(),
        ]);
    }

    public function quote(Request $request)
    {
        // Honeypot: real visitors never fill the hidden "company" field.
        if ($request->filled('company')) {
            return redirect(route('services').'#contact');
        }

        $data = $request->validate([
            'website' => ['required', 'url', 'max:255'],
            'email' => ['required', 'email', 'max:190'],
            'service' => ['nullable', 'string', 'max:190'],
            'package' => ['nullable', 'string', 'max:190'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        // Only accept a package name that really exists (packages can be renamed in the admin).
        if (! empty($data['package']) && ! Package::active()->where('name', $data['package'])->exists()) {
            $data['package'] = null;
        }

        $inquiry = Inquiry::create($data + ['ip' => $request->ip()]);
        $this->notify($inquiry);

        return redirect(route('services').'#contact')->with('quote_sent', true);
    }

    /** Emails the site owner after the response is sent, so a slow mail server never delays the visitor. */
    private function notify(Inquiry $inquiry): void
    {
        $s = Setting::map();
        $to = trim((string) ($s['inquiry_notify_email'] ?? '')) ?: trim((string) ($s['contact_email'] ?? ''));
        if (($s['inquiry_notify'] ?? '1') !== '1' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $lines = [
            'New quote request from the '.$s['site_name'].' website',
            '',
            'Website: '.$inquiry->website,
            'Email: '.$inquiry->email,
            'Service: '.($inquiry->service ?: '-'),
            'Package: '.($inquiry->package ?: '-'),
            'Message: '.($inquiry->message ?: '-'),
            '',
            'Open the admin panel > Inquiries to follow up.',
        ];

        dispatch(function () use ($to, $inquiry, $lines, $s) {
            try {
                Mail::raw(implode("\n", $lines), function ($m) use ($to, $inquiry, $s) {
                    $m->to($to)->replyTo($inquiry->email)->subject('New inquiry: '.$inquiry->website.' ['.$s['site_name'].']');
                });
            } catch (\Throwable $e) {
                report($e);
            }
        })->afterResponse();
    }

    private function faqSchema($faqs): ?array
    {
        if ($faqs->isEmpty()) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faqs->map(fn ($f) => [
                '@type' => 'Question',
                'name' => $f->question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer],
            ])->all(),
        ];
    }

    private function legalPage(string $slug, string $fallbackTitle)
    {
        $page = Page::bySlug($slug);
        abort_unless($page, 404);

        return view('site.legal', [
            'seo' => SeoMeta::for($slug, [
                'schema' => [SeoMeta::breadcrumb([
                    ['Home', url('/')],
                    [$page->title ?: $fallbackTitle, url()->current()],
                ])],
            ]),
            'page' => $page,
        ]);
    }
}
