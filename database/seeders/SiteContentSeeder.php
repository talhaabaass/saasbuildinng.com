<?php

namespace Database\Seeders;

use App\Models\ContentItem;
use App\Models\Faq;
use App\Models\Package;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use App\Services\SeoScorer;
use Illuminate\Database\Seeder;

class SiteContentSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/site.json')), true);

        // Settings: write every schema default (existing values are kept)
        foreach (Setting::defaults() as $key => $value) {
            if (! Setting::where('key', $key)->exists()) {
                Setting::put([$key => $value]);
            }
        }

        $pages = [
            ['home', 'Home', 'Backylinks | Link Building for B2B & SaaS Companies', 'Relevant backlinks from real publishers. Backylinks plans, writes and places guest posts and niche edits for B2B and SaaS brands, with live URLs reported.'],
            ['services', 'Services', 'Link Building Services: Guest Posts & Niche Edits', 'Explore editorial link building services: guest posts, niche edits, digital PR, SaaS outreach and competitor intercepts, all manually placed on real sites.'],
            ['insights', 'Insights', 'Link Building Insights and SEO Guides | Backylinks', 'Practical articles on backlinks, link quality and editorial outreach from the Backylinks team. Learn what earns links and what to avoid before you buy.'],
        ];
        foreach ($pages as [$slug, $title, $mt, $md]) {
            Page::firstOrCreate(['slug' => $slug], ['title' => $title, 'meta_title' => $mt, 'meta_description' => $md]);
        }

        if (Service::count() === 0) {
            foreach ($data['services'] as $row) {
                Service::create($row);
            }
        }
        if (Package::count() === 0) {
            foreach ($data['packages'] as $row) {
                Package::create($row);
            }
        }
        if (Faq::count() === 0) {
            foreach ($data['faqs'] as $row) {
                Faq::create($row);
            }
        }
        if (ContentItem::count() === 0) {
            $order = [];
            foreach ($data['items'] as $row) {
                $row['sort_order'] = $order[$row['type']] = ($order[$row['type']] ?? 0) + 1;
                ContentItem::create($row);
            }
        }
        if (Post::count() === 0) {
            $scorer = app(SeoScorer::class);
            foreach ($data['posts'] as $row) {
                $row['status'] = 'published';
                $result = $scorer->analyze($row);
                $row['seo_score'] = $result['score'];
                $row['seo_report'] = $result;
                Post::create($row);
            }
        }
    }
}
