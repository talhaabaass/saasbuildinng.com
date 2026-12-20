@extends('layouts.site')

@section('content')
<section class="px-4 sm:px-6 lg:px-12 pt-6 pb-space-3xl">
    <div class="max-w-7xl mx-auto rounded-[2rem] bg-text-primary text-surface-clean p-8 sm:p-12 lg:p-16">
        <span class="inline-flex px-3 py-1.5 rounded-full bg-on-surface-variant/40 text-primary-fixed font-label-md text-label-md uppercase tracking-wider">{{ $s['insights_eyebrow'] }}</span>
        <h1 class="mt-7 max-w-4xl font-display text-display-mobile sm:text-display font-semibold tracking-tight">{{ $s['insights_title'] }}</h1>
        <p class="mt-6 max-w-2xl font-body-lg text-body-lg text-surface-variant">Practical notes on backlinks, link quality and editorial outreach.</p>
    </div>
</section>

<section class="w-full px-6 lg:px-12 pb-space-3xl">
    <div class="max-w-7xl mx-auto">
        @if ($posts->isEmpty())
            <p class="font-body-md text-body-md text-text-muted">No articles published yet.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($posts as $post) @include('partials.post-card', ['post' => $post]) @endforeach
            </div>
            <div class="mt-space-xl">{{ $posts->links() }}</div>
        @endif
    </div>
</section>
@endsection
