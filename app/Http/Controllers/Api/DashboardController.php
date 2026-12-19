<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Post;
use App\Models\SeoAudit;
use App\Models\Service;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Each role only receives the figures it is allowed to see. */
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $seeAll = $user->hasPermission('posts.all');
        $posts = fn () => Post::query()->when(! $seeAll, fn ($q) => $q->where('author_id', $user->id));

        $data = [
            'counts' => [
                'posts_published' => $posts()->where('status', 'published')->count(),
                'posts_draft' => $posts()->where('status', 'draft')->count(),
                'posts_pending' => $posts()->where('status', 'pending')->count(),
            ],
            'avg_post_score' => (int) round($posts()->where('status', 'published')->whereNotNull('seo_score')->avg('seo_score') ?? 0),
            'weakest_posts' => $posts()->select('id', 'title', 'seo_score', 'status')->whereNotNull('seo_score')->orderBy('seo_score')->limit(5)->get(),
        ];

        if ($user->hasPermission('content.manage')) {
            $data['counts']['services'] = Service::where('is_active', true)->count();
        }

        if ($user->hasPermission('inquiries.manage')) {
            $data['counts']['inquiries_new'] = Inquiry::where('status', 'new')->count();
            $data['counts']['inquiries_total'] = Inquiry::count();
            $data['latest_inquiries'] = Inquiry::latest('id')->limit(5)->get();
        }

        if ($user->hasPermission('seo.view')) {
            $audits = SeoAudit::latest('id')->limit(2)->get();
            $latest = $audits->first();
            $previous = $audits->get(1);
            $data['site_score'] = $latest?->score;
            $data['site_score_delta'] = ($latest && $previous) ? $latest->score - $previous->score : null;
            $data['site_score_at'] = $latest?->created_at;
            $data['top_issues'] = $latest
                ? collect($latest->results['checks'] ?? [])->where('status', '!=', 'pass')->sortByDesc(fn ($c) => $c['max'] - $c['points'])->take(5)->values()
                : collect();
        }

        return response()->json($data);
    }
}
