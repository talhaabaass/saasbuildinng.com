<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Setting;

/** Builds the <head> SEO data (title, description, canonical, robots, OG, JSON-LD) for a public page. */
class SeoMeta
{
    public static function for(string $pageSlug, array $override = []): array
    {
        $s = Setting::map();
        $page = Page::bySlug($pageSlug);
        $indexSite = ($s['index_site'] ?? '1') === '1';

        $meta = [
            'title' => $override['title'] ?? ($page?->meta_title ?: $s['default_meta_title']),
            'description' => $override['description'] ?? ($page?->meta_description ?: $s['default_meta_description']),
            'canonical' => $override['canonical'] ?? ($page?->canonical_url ?: url()->current()),
            'image' => $override['image'] ?? ($page?->og_image ?: ($s['og_image'] ?? '')),
            'image_alt' => $override['image_alt'] ?? ($s['site_name'] ?? ''),
            'type' => $override['type'] ?? 'website',
            'noindex' => ! $indexSite || ($override['noindex'] ?? false) || ($page?->noindex ?? false),
            'schema' => $override['schema'] ?? [],
            'published' => $override['published'] ?? null,
            'modified' => $override['modified'] ?? null,
            'prev' => $override['prev'] ?? null,
            'next' => $override['next'] ?? null,
        ];

        if (str_starts_with((string) $meta['image'], '/')) {
            $meta['image'] = url($meta['image']);
        }

        return $meta;
    }

    public static function organization(): array
    {
        $s = Setting::map();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $s['site_name'],
            'url' => url('/'),
            'logo' => $s['logo_url'] ?: null,
            'email' => ($s['contact_email'] ?? '') ?: null,
            'telephone' => ($s['contact_phone'] ?? '') ?: null,
            'sameAs' => Social::sameAs($s) ?: null,
        ]);
    }

    public static function website(): array
    {
        $s = Setting::map();

        return ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $s['site_name'], 'url' => url('/')];
    }

    /** @param array<int, array{0:string,1:string}> $trail [[name, url], ...] */
    public static function breadcrumb(array $trail): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn ($t, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $t[0], 'item' => $t[1]], $trail, array_keys($trail)),
        ];
    }
}
