<?php

namespace App\Services;

use App\Models\Faq;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use App\Support\Check;
use Illuminate\Support\Facades\Route;

/** Site-wide SEO health score (0-100) built from settings, pages, posts and content. */
class SiteHealthAuditor
{
    public function run(): array
    {
        $s = Setting::map();
        $pages = Page::all();
        $posts = Post::published()->get();
        $checks = [];
        $add = function (string $group, string $key, string $label, string $status, int $max, string $msg, ?string $fix = null) use (&$checks) {
            $checks[] = Check::make($key, $label, $status, $max, $msg, $fix, $group);
        };

        // ---- Site basics
        $t = mb_strlen(trim($s['default_meta_title'] ?? ''));
        $add('Site basics', 'site_title', 'Default meta title', $t === 0 ? 'fail' : Check::range($t, 30, 60, 20, 70), 4,
            $t === 0 ? 'No default meta title set.' : "Default title is $t characters (aim for 30–60).", '#/settings/seo');
        $d = mb_strlen(trim($s['default_meta_description'] ?? ''));
        $add('Site basics', 'site_description', 'Default meta description', $d === 0 ? 'fail' : Check::range($d, 120, 160, 70, 200), 4,
            $d === 0 ? 'No default meta description set.' : "Default description is $d characters (aim for 120–160).", '#/settings/seo');
        $add('Site basics', 'logo', 'Logo', ! empty($s['logo_url']) ? 'pass' : 'fail', 3, ! empty($s['logo_url']) ? 'Logo is set.' : 'Upload a logo.', '#/settings/general');
        $add('Site basics', 'favicon', 'Favicon', ! empty($s['favicon_url']) ? 'pass' : 'fail', 3, ! empty($s['favicon_url']) ? 'Favicon is set.' : 'Add a favicon so your site is recognisable in browser tabs and results.', '#/settings/general');
        $add('Site basics', 'og_image', 'Social share image', ! empty($s['og_image']) ? 'pass' : 'fail', 4, ! empty($s['og_image']) ? 'Open Graph image is set.' : 'Add a social share image.', '#/settings/seo');

        // ---- Crawling & indexing
        $indexable = ($s['index_site'] ?? '1') === '1';
        $noindexPages = $pages->where('noindex', true)->count();
        $add('Crawling & indexing', 'indexable', 'Search engines allowed', ! $indexable ? 'fail' : ($noindexPages ? 'warn' : 'pass'), 8,
            ! $indexable ? 'The whole site is set to noindex. Turn indexing on before launch.' : ($noindexPages ? "$noindexPages page(s) are set to noindex." : 'Site and pages are indexable.'),
            ! $indexable ? '#/settings/seo' : '#/pages');
        $url = (string) config('app.url');
        $host = (string) parse_url($url, PHP_URL_HOST);
        $local = in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.test') || str_ends_with($host, '.local');
        $https = str_starts_with($url, 'https://');
        $add('Crawling & indexing', 'https', 'HTTPS', $https ? 'pass' : ($local ? 'warn' : 'fail'), 5,
            $https ? 'APP_URL uses HTTPS.' : 'APP_URL is not HTTPS. Install an SSL certificate and set APP_URL=https://your-domain.');
        $add('Crawling & indexing', 'canonical', 'Production domain', $local ? 'warn' : 'pass', 2,
            $local ? 'APP_URL points at a local address. Canonical URLs and the sitemap will use it until you change it.' : 'Canonical URLs use your live domain.');
        $add('Crawling & indexing', 'crawl', 'Sitemap & robots.txt', Route::has('sitemap') && Route::has('robots') ? 'pass' : 'fail', 2,
            'sitemap.xml and robots.txt are generated automatically from your content.');

        // ---- Page metadata
        $okTitles = $pages->filter(fn ($p) => ($l = mb_strlen((string) $p->meta_title)) >= 30 && $l <= 60)->count();
        $okDescs = $pages->filter(fn ($p) => ($l = mb_strlen((string) $p->meta_description)) >= 120 && $l <= 160)->count();
        $n = max(1, $pages->count());
        $ratio = fn (int $ok) => $ok === $pages->count() && $pages->count() > 0 ? 'pass' : ($ok / $n >= 0.5 ? 'warn' : 'fail');
        $add('Page metadata', 'pages_titles', 'Page SEO titles', $ratio($okTitles), 7, "$okTitles of {$pages->count()} pages have a 30–60 character SEO title.", '#/pages');
        $add('Page metadata', 'pages_desc', 'Page meta descriptions', $ratio($okDescs), 7, "$okDescs of {$pages->count()} pages have a 120–160 character meta description.", '#/pages');
        $titles = $pages->map(fn ($p) => mb_strtolower(trim((string) $p->meta_title)))->toBase()
            ->merge($posts->map(fn ($p) => mb_strtolower(trim((string) ($p->meta_title ?: $p->title)))))->filter();
        $dupes = $titles->countBy()->filter(fn ($c) => $c > 1)->count();
        $add('Page metadata', 'duplicates', 'Unique SEO titles', $dupes ? 'fail' : 'pass', 3,
            $dupes ? "$dupes SEO title(s) are used more than once." : 'Every page and post has a unique SEO title.');

        // ---- Blog
        $count = $posts->count();
        $add('Blog', 'blog_count', 'Published articles', $count >= 3 ? 'pass' : ($count > 0 ? 'warn' : 'fail'), 3,
            "$count published article(s). Publish at least 3 to build topical depth.", '#/posts');
        $scored = $posts->whereNotNull('seo_score');
        $avg = $scored->count() ? (int) round($scored->avg('seo_score')) : 0;
        $add('Blog', 'blog_avg', 'Average article SEO score', $avg >= 75 ? 'pass' : ($avg >= 50 ? 'warn' : 'fail'), 8,
            $scored->count() ? "Average score across published articles is $avg/100 (aim for 75+)." : 'No scored articles yet.', '#/posts');
        $noMeta = $posts->filter(fn ($p) => trim((string) $p->meta_description) === '')->count();
        $add('Blog', 'blog_meta', 'Articles with meta description', $noMeta === 0 && $count ? 'pass' : ($noMeta < $count ? 'warn' : 'fail'), 3,
            $count ? ($noMeta ? "$noMeta published article(s) have no meta description." : 'Every published article has a meta description.') : 'No published articles.', '#/posts');
        $withCover = $posts->filter(fn ($p) => ! empty($p->cover_image))->count();
        $add('Blog', 'blog_covers', 'Articles with cover image', $count && $withCover === $count ? 'pass' : ($withCover ? 'warn' : 'fail'), 3,
            "$withCover of $count published article(s) have a cover image.", '#/posts');

        // ---- Content
        $svc = Service::active()->get();
        $thin = $svc->filter(fn ($x) => mb_strlen((string) $x->excerpt) < 60)->count();
        $add('Content', 'services', 'Service descriptions', $svc->isNotEmpty() && ! $thin ? 'pass' : ($thin < $svc->count() ? 'warn' : 'fail'), 3,
            $thin ? "$thin service(s) have a very short description." : 'All active services have a meaningful description.', '#/services');
        $faq = Faq::active()->count();
        $add('Content', 'faq', 'FAQ content (rich results)', $faq >= 3 ? 'pass' : ($faq ? 'warn' : 'fail'), 2,
            "$faq active FAQ(s). FAQs are published with FAQPage structured data.", '#/faqs');
        $add('Content', 'contact', 'Contact details', ! empty($s['contact_email']) && ! empty($s['contact_phone']) ? 'pass' : 'warn', 3,
            'Email and phone support trust signals and local SEO.', '#/settings/contact');

        // ---- Technical SEO
        $analytics = ! empty($s['gtm_id']) || ! empty($s['ga_measurement_id']);
        $add('Technical SEO', 'analytics', 'Analytics', $analytics ? 'pass' : 'fail', 3,
            $analytics ? 'Analytics is installed.' : 'Add a Google Analytics or Tag Manager ID so you can measure organic traffic.', '#/settings/tracking');
        $verified = ! empty($s['google_verification']) || ! empty($s['bing_verification']);
        $add('Technical SEO', 'verification', 'Search Console verification', $verified ? 'pass' : 'warn', 3,
            $verified ? 'Site ownership verification code is set.' : 'Verify the site in Google Search Console and add its code under SEO defaults.', '#/settings/seo');
        $profiles = count(\App\Support\Social::sameAs($s));
        $add('Technical SEO', 'social_profiles', 'Social profiles (schema sameAs)', $profiles >= 2 ? 'pass' : ($profiles ? 'warn' : 'fail'), 2,
            "$profiles social profile(s) linked. They are published in the footer and in Organization structured data.", '#/settings/social');

        try {
            $missing = \App\Models\NotFoundLog::where('hits', '>=', 3)->count();
            $monitor = ($s['log_404'] ?? '1') === '1';
        } catch (\Throwable $e) {
            $missing = 0;
            $monitor = false;
        }
        $add('Technical SEO', 'broken_urls', 'Broken URLs (404)', ! $monitor ? 'warn' : ($missing === 0 ? 'pass' : ($missing <= 5 ? 'warn' : 'fail')), 4,
            ! $monitor ? '404 monitoring is switched off.' : ($missing === 0 ? 'No frequently requested missing URLs.' : "$missing missing URL(s) were requested 3+ times. Redirect them to the right page."), '#/redirects/404');

        $thin = $posts->filter(fn ($p) => str_word_count(strip_tags((string) $p->content)) < 300)->count();
        $add('Technical SEO', 'thin_posts', 'Thin articles', $thin === 0 ? 'pass' : ($thin <= max(1, (int) floor($count / 3)) ? 'warn' : 'fail'), 3,
            $thin === 0 ? 'Every published article has 300+ words.' : "$thin published article(s) have fewer than 300 words.", '#/posts');
        $noAlt = $posts->filter(function ($p) {
            preg_match_all('/<img\b[^>]*>/i', (string) $p->content, $m);
            foreach ($m[0] as $img) {
                if (! preg_match('/\balt=([\"\'])\s*\S[^\"\']*\1/i', $img)) {
                    return true;
                }
            }

            return false;
        })->count();
        $add('Technical SEO', 'img_alt', 'Image alt text in articles', $noAlt === 0 ? 'pass' : 'fail', 3,
            $noAlt === 0 ? 'All article images have alt text.' : "$noAlt published article(s) contain images without alt text.", '#/posts');

        $slugs = $posts->pluck('slug')->all();
        $broken = 0;
        foreach ($posts as $p) {
            preg_match_all('#href=[\"\']/insights/([a-z0-9-]+)/?[\"\']#i', (string) $p->content, $m);
            foreach ($m[1] as $slug) {
                if (! in_array($slug, $slugs, true)) {
                    $broken++;
                }
            }
        }
        $add('Technical SEO', 'broken_links', 'Broken internal links', $broken === 0 ? 'pass' : 'fail', 3,
            $broken === 0 ? 'No broken internal article links found.' : "$broken internal link(s) point to articles that do not exist.", '#/posts');
        $noindexPosts = $posts->where('noindex', true)->count();
        $add('Technical SEO', 'noindex_posts', 'Posts hidden from search', $noindexPosts === 0 ? 'pass' : 'warn', 2,
            $noindexPosts === 0 ? 'No published article is set to noindex.' : "$noindexPosts published article(s) are set to noindex.", '#/posts');

        $score = (int) min(100, array_sum(array_column($checks, 'points')));
        $by = collect($checks)->groupBy('status')->map->count();

        return [
            'score' => $score,
            'grade' => Check::grade($score),
            'checks' => $checks,
            'summary' => ['pass' => $by['pass'] ?? 0, 'warn' => $by['warn'] ?? 0, 'fail' => $by['fail'] ?? 0],
        ];
    }
}
