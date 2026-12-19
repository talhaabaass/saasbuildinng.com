@extends('layouts.site')

@section('content')
<section class="w-full bg-surface-ivory pt-space-xl pb-space-3xl px-6 lg:px-12 border-b border-border-hairline">
    <div class="max-w-7xl mx-auto">
        <div class="mb-space-2xl max-w-3xl">
            <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep font-semibold">{{ $s['insights_eyebrow'] }}</span>
            <h1 class="font-headline-lg text-headline-lg font-semibold text-text-primary tracking-tight mt-2 mb-space-sm">{{ $s['insights_title'] }}</h1>
            <p class="font-body-lg text-body-lg text-text-muted leading-relaxed">Practical notes on backlinks, link quality and editorial outreach.</p>
        </div>
        @if ($posts->isEmpty())
            <p class="font-body-md text-body-md text-text-muted">No articles published yet.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter-desktop">
                @foreach ($posts as $post) @include('partials.post-card', ['post' => $post]) @endforeach
            </div>
            <div class="mt-space-xl">{{ $posts->links() }}</div>
        @endif
    </div>
</section>
@endsection
