@extends('layouts.site')

@section('content')
<article class="w-full bg-surface-clean pt-space-xl pb-space-3xl px-6 lg:px-12 border-b border-border-hairline">
    <div class="max-w-3xl mx-auto">
        <nav class="font-body-sm text-body-sm text-text-muted mb-space-lg" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-primary">Home</a> <span class="mx-1">/</span>
            <a href="{{ route('insights') }}" class="hover:text-primary">Insights</a>
        </nav>
        <time datetime="{{ $post->published_at?->toDateString() }}" class="font-label-md text-label-md text-text-muted uppercase tracking-wider">{{ $post->published_at?->format('F j, Y') }} · {{ $post->reading_minutes }} min read</time>
        <h1 class="font-headline-lg lg:font-display text-headline-lg lg:text-display font-semibold text-text-primary tracking-tight leading-[1.1] mt-3 mb-space-md">{{ $post->title }}</h1>
        @if ($post->excerpt)<p class="font-body-lg text-body-lg text-text-muted leading-relaxed mb-space-lg">{{ $post->excerpt }}</p>@endif
        @if ($post->cover_image)
            <img src="{{ $post->cover_image }}" alt="{{ $post->cover_alt ?: $post->title }}" class="w-full aspect-[16/9] object-cover mb-space-lg border border-border-hairline" fetchpriority="high" decoding="async">
        @endif
        <div class="prose-post font-body-lg text-body-lg text-on-surface leading-relaxed">{!! ($s['lazy_images'] ?? '1') === '1' ? \App\Support\Html::lazy($post->content) : $post->content !!}</div>

        <div class="mt-space-2xl p-space-lg bg-accent-emerald-soft border border-primary-container/30">
            <h2 class="font-headline-sm text-headline-sm font-semibold text-text-primary mb-2">{{ $s['cta_title'] }}</h2>
            <p class="font-body-md text-body-md text-text-muted mb-4">{{ $s['cta_text'] }}</p>
            <a class="inline-flex items-center justify-center bg-text-primary text-surface-clean px-6 py-2.5 rounded-full font-body-md text-body-sm font-medium hover:bg-on-surface-variant transition-colors" href="{{ route('services') }}#contact">{{ $s['cta_button'] }}</a>
        </div>
    </div>
</article>

@if ($related->isNotEmpty())
<section class="w-full bg-surface-ivory py-space-3xl px-6 lg:px-12">
    <div class="max-w-7xl mx-auto">
        <h2 class="font-headline-md text-headline-md font-semibold text-text-primary mb-space-lg">Keep reading</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter-desktop">
            @foreach ($related as $post) @include('partials.post-card', ['post' => $post]) @endforeach
        </div>
    </div>
</section>
@endif
@endsection
