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
        foreach ($this->legalPages() as $page) {
            Page::firstOrCreate(['slug' => $page['slug']], $page);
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

    private function legalPages(): array
    {
        return [
                [
                    'slug' => 'about',
                    'title' => 'About Backylinks',
                    'meta_title' => 'About Backylinks | Editorial Link Building',
                    'meta_description' => 'Learn about Backylinks, our editorial outreach process and how we help B2B and SaaS brands earn relevant backlinks.',
                    'content' => <<<'HTML'
    <p>Backylinks helps B2B and SaaS companies earn relevant backlinks through careful publisher research, editorial outreach and transparent reporting.</p>
    <h2>Our approach</h2>
    <p>We focus on links that make sense for the publisher, the reader and the client's website. Every campaign starts with the client's target pages, audience and goals, then moves through prospect research, outreach, content placement and live URL reporting.</p>
    <h2>Editorial relevance first</h2>
    <p>We prioritize real websites and useful context over large volumes of low-quality placements. The aim is to build a natural backlink profile that supports long-term search visibility and referral traffic.</p>
    <h2>Transparent communication</h2>
    <p>Clients receive clear campaign updates and a record of completed placements. We explain the work, report live URLs and keep the process practical and measurable.</p>
    <h2>Built for B2B and SaaS</h2>
    <p>Our process is designed around product-led businesses, comparison pages, software guides, service pages and other high-intent topics that benefit from relevant editorial links.</p>
    HTML,
                ],
                [
                    'slug' => 'privacy-policy',
                    'title' => 'Privacy Policy',
                    'meta_title' => 'Privacy Policy | Backylinks',
                    'meta_description' => 'Learn how Backylinks collects, uses and protects information submitted through this website.',
                    'content' => <<<'HTML'
    <p>This Privacy Policy explains how information is handled when you visit this website or submit a quote request. By using this website, you agree to the practices described below.</p>
    <h2>Information we collect</h2>
    <p>We may collect information you provide directly, including your email address, website URL, selected service or package, message, and any other details you choose to submit. We may also receive basic technical information such as IP address, browser type, device information, pages visited and referring URLs.</p>
    <h2>How we use information</h2>
    <p>We use submitted information to respond to enquiries, prepare proposals, provide requested services, improve this website, prevent abuse, and meet applicable legal obligations. We do not sell personal information.</p>
    <h2>Cookies and analytics</h2>
    <p>This website may use cookies or analytics tools to understand traffic, remember preferences and improve performance. You can control cookies through your browser settings. Where required, consent controls may be presented before optional analytics tools are activated.</p>
    <h2>Sharing information</h2>
    <p>We may share information with trusted service providers that help operate this website, process enquiries, host data or provide analytics. These providers may access information only as needed to perform their services. Information may also be disclosed when required by law or to protect rights, safety and security.</p>
    <h2>Data retention and security</h2>
    <p>We retain information only as long as reasonably necessary for the purposes described here or as required by law. We use reasonable administrative and technical safeguards, but no internet transmission or storage system can be guaranteed to be completely secure.</p>
    <h2>Your choices</h2>
    <p>You may request access to, correction of, or deletion of personal information you have provided, subject to applicable legal exceptions. You may also unsubscribe from marketing communications at any time.</p>
    <h2>Changes to this policy</h2>
    <p>We may update this Privacy Policy as this website or applicable requirements change. The latest version will always be published on this page.</p>
    HTML,
                ],
                [
                    'slug' => 'terms-and-conditions',
                    'title' => 'Terms & Conditions',
                    'meta_title' => 'Terms & Conditions | Backylinks',
                    'meta_description' => 'Review the terms that apply when you use the Backylinks website or request link building services.',
                    'content' => <<<'HTML'
    <p>These Terms & Conditions govern your use of this website and any enquiry or service request submitted through it. By using this website, you agree to these terms.</p>
    <h2>Website use</h2>
    <p>You may use this website for lawful information and enquiry purposes. You must not attempt to interfere with the website, introduce malicious code, scrape data without permission, impersonate another person, or use the website for fraudulent or unlawful activity.</p>
    <h2>Service enquiries and proposals</h2>
    <p>Information on this website is general and does not guarantee any specific ranking, traffic, placement or result. A quote or proposal is not a binding contract until both parties approve the scope, price, timeline and applicable terms in writing.</p>
    <h2>Client responsibilities</h2>
    <p>Clients must provide accurate website, audience and campaign information, and must have the rights needed for any content, trademarks or URLs supplied. Clients are responsible for confirming that proposed work is appropriate for their business and jurisdiction.</p>
    <h2>Payments and cancellation</h2>
    <p>Payment timing, refund eligibility, cancellation rules and any non-refundable costs will be stated in the applicable proposal or agreement. Where a proposal does not specify them, written approval is required before work begins.</p>
    <h2>Intellectual property</h2>
    <p>Website text, branding, graphics and other materials are owned by their respective owners and may not be copied or reused without permission. Content created for a client remains subject to the rights and licence stated in the applicable agreement.</p>
    <h2>Disclaimer and limitation of liability</h2>
    <p>This website is provided on an "as available" basis. We do not guarantee uninterrupted access or that all information is complete or current. To the maximum extent permitted by law, we are not liable for indirect, incidental or consequential losses arising from website use or reliance on website information.</p>
    <h2>Third-party websites</h2>
    <p>This website may link to third-party sites. We do not control or endorse those sites and are not responsible for their content, availability or policies.</p>
    <h2>Changes and governing terms</h2>
    <p>We may update these terms as the website or services change. The latest version will be published on this page. Any signed service agreement may include additional terms that apply to that engagement.</p>
    HTML,
                ],
        ];
    }
}
