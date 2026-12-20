@extends('layouts.site')

@section('content')
<article class="px-4 sm:px-6 lg:px-12 pt-6 pb-space-3xl">
    <div class="max-w-5xl mx-auto">
        <header class="rounded-[2rem] bg-text-primary text-surface-clean p-8 sm:p-12 lg:p-16">
            <nav class="font-body-sm text-body-sm text-surface-variant" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-primary-fixed">Home</a>
                <span class="mx-2">/</span>
                <a href="{{ route('insights') }}" class="hover:text-primary-fixed">Insights</a>
            </nav>
            <time datetime="{{ $post->published_at?->toDateString() }}" class="block mt-8 font-label-md text-label-md text-primary-fixed uppercase tracking-wider">{{ $post->published_at?->format('F j, Y') }} · {{ $post->reading_minutes }} min read</time>
            <h1 class="mt-4 font-display text-display-mobile sm:text-display font-semibold tracking-tight leading-[1.05]">{{ $post->title }}</h1>
            @if ($post->excerpt)<p class="mt-6 max-w-3xl font-body-lg text-body-lg text-surface-variant">{{ $post->excerpt }}</p>@endif
        </header>

        @if ($post->cover_image)
            <img src="{{ $post->cover_image }}" alt="{{ $post->cover_alt ?: $post->title }}" class="w-full aspect-[16/9] object-cover rounded-[2rem] mt-5" fetchpriority="high" decoding="async">
        @endif

        <div class="max-w-3xl mx-auto mt-space-2xl">
            <div class="prose-post font-body-lg text-body-lg text-on-surface leading-relaxed">{!! ($s['lazy_images'] ?? '1') === '1' ? \App\Support\Html::lazy($post->content) : $post->content !!}</div>
            <div class="mt-space-2xl p-7 sm:p-9 rounded-3xl bg-accent-emerald-soft border border-primary-container/30">
                <h2 class="font-headline-sm text-headline-sm text-text-primary">{{ $s['cta_title'] }}</h2>
                <p class="mt-3 font-body-md text-body-md text-text-muted">{{ $s['cta_text'] }}</p>
                <a class="mt-6 inline-flex items-center justify-center rounded-full bg-text-primary text-surface-clean px-6 py-3 font-body-sm text-body-sm font-semibold hover:bg-primary" href="{{ route('services') }}#contact">{{ $s['cta_button'] }}</a>
            </div>
        </div>
    </div>
</article>

@if ($related->isNotEmpty())
<section class="w-full px-6 lg:px-12 pb-space-3xl">
    <div class="max-w-7xl mx-auto">
        <h2 class="mb-space-xl font-headline-lg text-headline-lg font-semibold text-text-primary">Keep reading</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            @foreach ($related as $post) @include('partials.post-card', ['post' => $post]) @endforeach
        </div>
    </div>
</section>
@endif
@endsection
