<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SeoAudit;
use App\Services\SiteHealthAuditor;

class SeoController extends Controller
{
    public function __construct(private SiteHealthAuditor $auditor) {}

    /** Latest stored audit plus a short score history for the trend chart. */
    public function site()
    {
        $latest = SeoAudit::latest('id')->first() ?? $this->store();

        return response()->json([
            'audit' => $this->payload($latest),
            'history' => SeoAudit::latest('id')->limit(12)->get(['id', 'score', 'created_at'])->reverse()->values(),
        ]);
    }

    public function run()
    {
        $audit = $this->store();

        return response()->json([
            'audit' => $this->payload($audit),
            'history' => SeoAudit::latest('id')->limit(12)->get(['id', 'score', 'created_at'])->reverse()->values(),
        ]);
    }

    private function store(): SeoAudit
    {
        $result = $this->auditor->run();

        return SeoAudit::create(['score' => $result['score'], 'results' => $result]);
    }

    private function payload(SeoAudit $a): array
    {
        return [
            'id' => $a->id,
            'score' => $a->score,
            'grade' => $a->results['grade'] ?? null,
            'summary' => $a->results['summary'] ?? [],
            'checks' => $a->results['checks'] ?? [],
            'created_at' => $a->created_at,
        ];
    }
}
