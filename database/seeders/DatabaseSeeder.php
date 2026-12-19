<?php

namespace Database\Seeders;

use App\Services\SiteHealthAuditor;
use App\Models\SeoAudit;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            SiteContentSeeder::class,
        ]);

        // First site-wide SEO health audit so the dashboard has a score straight away.
        $result = app(SiteHealthAuditor::class)->run();
        SeoAudit::create(['score' => $result['score'], 'results' => $result]);
    }
}
