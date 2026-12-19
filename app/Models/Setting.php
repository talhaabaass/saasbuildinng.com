<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    protected static ?array $memo = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::$memo = null);
        static::deleted(fn () => static::$memo = null);
    }

    /**
     * Single source of truth for every editable site setting.
     * Add a field here and it appears in the admin "Site settings" screen,
     * is seeded with its default and becomes available as $s['key'] in views.
     * Field = [label, type (text|textarea|image|toggle), default]
     */
    public static function schema(): array
    {
        return [
            'general' => ['label' => 'Brand', 'fields' => [
                'site_name' => ['Site name', 'text', 'Backylinks'],
                'tagline' => ['Tagline', 'text', 'Link building for B2B & SaaS'],
                'logo_url' => ['Logo (URL or upload)', 'image', 'https://lh3.googleusercontent.com/aida-public/AB6AXuCDIpwu44lEeCj3YrOkxLxQ3JaKAN3ZnuADvi_vEztOI6qt7ZExd39_rNpsqD-lDc6qDAKHhpobNt1oLoscnR-l_Zkh2lJ6AGaFfOg4_TeJ9_DtiQdY1aM_6PpjnYkAGwDnvhOTTwXQnIzgZ2n4vmdBYHfJ2TV8LOt0SSqI8YNfRokI0-5-WqR6Nb7pIZmBIH6Dh_tfUUmCJTG8w2mUJw9zFwHNOocAaaItDo4y3ps'],
                'favicon_url' => ['Favicon (URL or upload)', 'image', ''],
            ]],
            'hero' => ['label' => 'Home hero', 'fields' => [
                'hero_badge' => ['Badge text', 'text', 'Link building for B2B & SaaS'],
                'hero_title' => ['Headline', 'textarea', 'Relevant backlinks from real publishers — no spam, no shortcuts.'],
                'hero_text' => ['Intro text', 'textarea', 'Backylinks plans, writes and places guest posts and niche edits for companies that already have a product. Every campaign is reported with live URLs you can check yourself.'],
                'hero_primary' => ['Primary button', 'text', 'Get a quote'],
                'hero_secondary' => ['Secondary button', 'text', 'See services'],
                'hero_image' => ['Hero image', 'image', 'https://lh3.googleusercontent.com/aida-public/AB6AXuD_91PARajfJ8_7I2sL_4elJFVj57qYKGNoBbDEe01Z2eggFzDi6YyT1QVHDfeuJVQyN4833HaER_1GdENY92jHOln0HfN3_C9Tpj0Ag3dYHkStex5yjsw6lceGuIr3uj3Fv4ERZ6sxGek88Y4IKH7bZpYGIETpErxxdJ6prQEXuwFGzEEAz8-dt8CU_1ZbFD2M8UUrMxiuQbEi9PnTluPMkqBEIJmrqOvwcda_7mM'],
                'hero_image_alt' => ['Hero image alt text', 'text', 'Backylinks editorial outreach team collaborating'],
                'hero_float_title' => ['Floating badge title', 'text', '100% Live URLs'],
                'hero_float_text' => ['Floating badge text', 'text', 'Real editorial validation'],
            ]],
            'home' => ['label' => 'Home sections', 'fields' => [
                'why_eyebrow' => ['Why: eyebrow', 'text', 'Why it works'],
                'why_title' => ['Why: title', 'text', 'Why brands still invest in link building'],
                'why_text' => ['Why: text', 'textarea', 'Search engines treat a link from a related site as a citation. The right placements support rankings, authority and referral traffic. The wrong ones waste budget — or worse.'],
                'about_eyebrow' => ['About: eyebrow', 'text', 'About us'],
                'about_title' => ['About: title', 'text', 'A specialist partner for editorial outreach'],
                'about_text' => ['About: text', 'textarea', 'Backylinks helps B2B and SaaS companies earn coverage on sites their customers already read. We handle the briefing, writing and publisher outreach — then send you every live URL.'],
                'about_button' => ['About: button', 'text', 'About Backylinks'],
                'about_image' => ['About image', 'image', 'https://lh3.googleusercontent.com/aida-public/AB6AXuD_91PARajfJ8_7I2sL_4elJFVj57qYKGNoBbDEe01Z2eggFzDi6YyT1QVHDfeuJVQyN4833HaER_1GdENY92jHOln0HfN3_C9Tpj0Ag3dYHkStex5yjsw6lceGuIr3uj3Fv4ERZ6sxGek88Y4IKH7bZpYGIETpErxxdJ6prQEXuwFGzEEAz8-dt8CU_1ZbFD2M8UUrMxiuQbEi9PnTluPMkqBEIJmrqOvwcda_7mM'],
                'services_eyebrow' => ['Services: eyebrow', 'text', 'Services'],
                'services_title' => ['Services: title', 'text', 'Services built around real placements'],
                'services_link' => ['Services: link label', 'text', 'Full service list'],
                'process_eyebrow' => ['Process: eyebrow', 'text', 'Process'],
                'process_title' => ['Process: title', 'text', 'How a campaign runs'],
                'pricing_eyebrow' => ['Pricing: eyebrow', 'text', 'Packages'],
                'pricing_title' => ['Pricing: title', 'text', 'Simple monthly campaigns'],
                'pricing_text' => ['Pricing: text', 'textarea', 'Content, outreach and publisher fees are included. Start with one month or continue as a retainer. Restricted niches are quoted separately.'],
                'insights_eyebrow' => ['Insights: eyebrow', 'text', 'Insights'],
                'insights_title' => ['Insights: title', 'text', 'Insights from the work'],
                'insights_link' => ['Insights: link label', 'text', 'All articles'],
                'faq_eyebrow' => ['FAQ: eyebrow', 'text', 'FAQ'],
                'faq_title' => ['FAQ: title', 'text', 'Frequently asked questions'],
                'cta_eyebrow' => ['CTA banner: eyebrow', 'text', 'Next step'],
                'cta_title' => ['CTA banner: title', 'text', 'Ready to grow your backlink profile?'],
                'cta_text' => ['CTA banner: text', 'textarea', 'Send your URL and goals. We’ll reply with a recommended package and what we can place in the first month.'],
                'cta_button' => ['CTA banner: button', 'text', 'Get a quote'],
            ]],
            'services_page' => ['label' => 'Services page', 'fields' => [
                'sp_badge' => ['Badge', 'text', 'Our services & capabilities'],
                'sp_title' => ['Headline', 'textarea', 'Editorial link building services built around genuine placements.'],
                'sp_text' => ['Intro text', 'textarea', 'We plan, write, pitch and secure placements on authoritative, index-backed publications your customers actually read. Every campaign is executed manually — zero private blog networks, zero link farms, 100% transparent reporting.'],
                'sp_primary' => ['Primary link', 'text', 'Request bespoke scope'],
                'sp_secondary' => ['Secondary link', 'text', 'Inspect vetting criteria'],
                'sp_detail_eyebrow' => ['Detail: eyebrow', 'text', 'Core Methodologies'],
                'sp_detail_title' => ['Detail: title', 'text', 'Detailed Service Capabilities'],
                'sp_detail_text' => ['Detail: text', 'textarea', 'Explore our individual placement execution streams. Available standalone or blended as an integrated monthly authority retainer.'],
                'sp_quality_eyebrow' => ['Quality: eyebrow', 'text', 'Editorial Hygiene'],
                'sp_quality_title' => ['Quality: title', 'text', 'Strict Quality Thresholds: What We Secure vs. What We Reject.'],
                'sp_quality_text' => ['Quality: text', 'textarea', 'Not all backlinks are created equal. The difference between an algorithmic penalty and durable first-page rankings lies in the editorial integrity of the linking domain.'],
                'sp_accept_title' => ['Accept column title', 'text', 'Sites We Pitch & Place On'],
                'sp_accept_result' => ['Accept column footer', 'text', 'Result: Permanent, index-stable ranking power'],
                'sp_reject_title' => ['Reject column title', 'text', 'Sites We Flatly Reject & Blacklist'],
                'sp_reject_result' => ['Reject column footer', 'text', 'Zero Compromise: We protect client domain safety'],
                'sp_method_eyebrow' => ['Method: eyebrow', 'text', 'The Rigor'],
                'sp_method_title' => ['Method: title', 'text', 'Our 4-Stage Execution Methodology'],
                'sp_method_text' => ['Method: text', 'textarea', 'A systematic framework that eliminates guesswork and delivers predictable search performance.'],
                'sp_pricing_eyebrow' => ['Pricing: eyebrow', 'text', 'Engagement Models'],
                'sp_pricing_title' => ['Pricing: title', 'text', 'Predictable Monthly Retainers'],
                'sp_pricing_text' => ['Pricing: text', 'textarea', 'No long-term lock-ins. Switch tiers, pause, or request custom deliverables with 30 days notice.'],
                'sp_faq_title' => ['FAQ: title', 'text', 'Frequently Asked Questions'],
            ]],
            'contact' => ['label' => 'Contact & quote form', 'fields' => [
                'contact_email' => ['Contact email', 'text', 'talhaabaass@gmail.com'],
                'contact_phone' => ['Phone', 'text', '+923284334815'],
                'contact_hours' => ['Opening hours', 'text', 'Monday–Saturday 9:00–17:00'],
                'contact_badge' => ['Form block: badge', 'text', 'Confidential scope & audit'],
                'contact_title' => ['Form block: title', 'text', 'Need a tailored link building campaign for your site?'],
                'contact_text' => ['Form block: text', 'textarea', 'Send us your target URLs and primary competitors. Our senior team will run a free backlink gap analysis, review your anchor equity, and deliver a clear, transparent placement roadmap within 24 hours.'],
                'contact_check_1' => ['Tick 1', 'text', 'No automated sales sequences'],
                'contact_check_2' => ['Tick 2', 'text', '24h proposal delivery'],
                'contact_check_3' => ['Tick 3', 'text', 'Direct strategist consultation'],
                'form_title' => ['Form title', 'text', 'Request Custom Scope'],
                'form_subtitle' => ['Form subtitle', 'text', 'Direct quote and competitive link gap overview.'],
                'form_button' => ['Form button', 'text', 'Request Free Placement Proposal'],
                'form_note' => ['Form note', 'text', 'Strict NDA enforced. We never disclose your domain.'],
                'form_success' => ['Success message', 'text', 'Thank you. A senior strategist will review your domain and email your custom scope within 24 hours.'],
                'inquiry_notify' => ['Email me when a new inquiry arrives', 'toggle', '1', 'Needs working mail settings (MAIL_* in .env). Until then emails are only written to the log.'],
                'inquiry_notify_email' => ['Send inquiry notifications to', 'text', '', 'Leave empty to use the Contact email above.'],
            ]],
            'social' => ['label' => 'Social media & email', 'fields' => [
                'social_facebook' => ['Facebook page URL', 'text', '', 'Full profile URL, e.g. https://facebook.com/yourpage. Empty fields are hidden in the footer.'],
                'social_instagram' => ['Instagram URL', 'text', ''],
                'social_x' => ['X (Twitter) URL', 'text', ''],
                'social_linkedin' => ['LinkedIn URL', 'text', ''],
                'social_youtube' => ['YouTube URL', 'text', ''],
                'social_tiktok' => ['TikTok URL', 'text', ''],
                'social_pinterest' => ['Pinterest URL', 'text', ''],
                'social_github' => ['GitHub URL', 'text', ''],
                'social_whatsapp' => ['WhatsApp number or link', 'text', '', 'e.g. +923001234567 — opens a WhatsApp chat.'],
                'social_email' => ['Footer email icon', 'text', '', 'Leave empty to use the Contact email. The icon is shown in the footer next to the social links.'],
            ]],
            'footer' => ['label' => 'Footer', 'fields' => [
                'footer_text' => ['Footer text', 'textarea', 'Guest posts, niche edits and outreach for B2B and SaaS companies that want relevant coverage — not cheap link volume.'],
                'footer_badge' => ['Footer badge', 'text', 'Vetted Authority & Transparent Metrics'],
                'copyright' => ['Copyright line', 'textarea', 'Copyright © 2026 Backylinks Ltd. Registered in England & Wales (No. 14285910). All rights reserved.'],
                'footer_status' => ['Status label', 'text', 'Network Operational'],
                'footer_iso' => ['Quality label', 'text', 'ISO-Aligned Quality Control'],
            ]],
            'seo' => ['label' => 'SEO defaults', 'perm' => 'settings.seo', 'fields' => [
                'default_meta_title' => ['Default meta title', 'text', 'Backylinks | Link Building for B2B & SaaS Companies'],
                'default_meta_description' => ['Default meta description', 'textarea', 'Relevant backlinks from real publishers. Backylinks plans, writes and places guest posts and niche edits for B2B and SaaS brands, with live URLs reported.'],
                'og_image' => ['Social share image (OG)', 'image', 'https://lh3.googleusercontent.com/aida-public/AB6AXuD_91PARajfJ8_7I2sL_4elJFVj57qYKGNoBbDEe01Z2eggFzDi6YyT1QVHDfeuJVQyN4833HaER_1GdENY92jHOln0HfN3_C9Tpj0Ag3dYHkStex5yjsw6lceGuIr3uj3Fv4ERZ6sxGek88Y4IKH7bZpYGIETpErxxdJ6prQEXuwFGzEEAz8-dt8CU_1ZbFD2M8UUrMxiuQbEi9PnTluPMkqBEIJmrqOvwcda_7mM'],
                'index_site' => ['Allow search engines to index the site', 'toggle', '1'],
                'twitter_handle' => ['Twitter / X handle', 'text', ''],
                'og_locale' => ['Language / locale for social sharing', 'text', 'en_US', 'e.g. en_US, en_GB'],
                'google_verification' => ['Google Search Console verification code', 'text', '', 'Only the content value, not the whole meta tag.'],
                'bing_verification' => ['Bing Webmaster verification code', 'text', ''],
            ]],
            'seo_tech' => ['label' => 'Technical SEO', 'perm' => 'settings.seo', 'fields' => [
                'trailing_slash_redirect' => ['Redirect /page/ to /page (301)', 'toggle', '1', 'Stops the same page being indexed under two URLs.'],
                'force_https' => ['Force HTTPS (301 redirect)', 'toggle', '0', 'Turn on only after your SSL certificate works and APP_URL starts with https://.'],
                'force_canonical_host' => ['Force the main domain (www / non-www)', 'toggle', '0', 'Redirects any other host name to the domain in APP_URL. Make sure APP_URL is your live domain first.'],
                'sitemap_images' => ['Add cover images to sitemap.xml', 'toggle', '1'],
                'lazy_images' => ['Lazy-load images inside blog posts', 'toggle', '1', 'Faster pages (better Core Web Vitals).'],
                'log_404' => ['Record 404 errors (404 monitor)', 'toggle', '1', 'See broken URLs under Redirects & 404s and fix them with a redirect.'],
                'robots_extra' => ['Extra robots.txt rules', 'code', '', 'One rule per line, added after the default rules, e.g. Disallow: /private'],
            ]],
            'tracking' => ['label' => 'Analytics', 'perm' => 'settings.seo', 'fields' => [
                'ga_measurement_id' => ['Google Analytics 4 measurement ID', 'text', '', 'Looks like G-XXXXXXXXXX. Ignored when a Tag Manager ID is set.'],
                'gtm_id' => ['Google Tag Manager container ID', 'text', '', 'Looks like GTM-XXXXXXX.'],
            ]],
            'custom_code' => ['label' => 'Custom code', 'fields' => [
                'head_code' => ['Code before </head>', 'code', '', 'Admins only. Scripts or meta tags added here run on every public page.'],
                'body_code' => ['Code before </body>', 'code', ''],
            ]],
        ];
    }

    public static function defaults(): array
    {
        $out = [];
        foreach (static::schema() as $group) {
            foreach ($group['fields'] as $key => $field) {
                $out[$key] = $field[2];
            }
        }

        return $out;
    }

    /** All settings merged over the defaults (memoised per request). */
    public static function map(): array
    {
        if (static::$memo === null) {
            try {
                $stored = static::query()->pluck('value', 'key')->all();
            } catch (\Throwable $e) {
                $stored = [];
            }
            static::$memo = array_merge(static::defaults(), array_filter($stored, fn ($v) => $v !== null));
        }

        return static::$memo;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::map()[$key] ?? $default;
    }

    /** Persist an array of key => value, only for keys that exist in the schema. */
    public static function put(array $values): void
    {
        $groups = [];
        foreach (static::schema() as $group => $def) {
            foreach (array_keys($def['fields']) as $key) {
                $groups[$key] = $group;
            }
        }
        foreach ($values as $key => $value) {
            if (! isset($groups[$key])) {
                continue;
            }
            static::updateOrCreate(['key' => $key], ['group' => $groups[$key], 'value' => (string) $value]);
        }
    }
}
