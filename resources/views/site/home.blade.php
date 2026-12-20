@extends('layouts.site')

@section('content')
<section class="w-full px-4 sm:px-6 lg:px-12 pt-6 pb-space-3xl">
    <div class="hero-banner max-w-7xl mx-auto overflow-hidden rounded-[2rem] bg-text-primary text-surface-clean">
        @if ($s['hero_image'])
            <img alt="" aria-hidden="true" src="{{ $s['hero_image'] }}" fetchpriority="high" decoding="async" class="hero-banner-image">
        @endif
        <div class="hero-banner-overlay"></div>
        <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 min-h-[680px]">
            <div class="lg:col-span-8 p-8 sm:p-12 lg:p-16 flex flex-col justify-between">
                <div>
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-on-surface-variant/40 text-primary-fixed font-label-md text-label-md uppercase tracking-wider">
                        <span class="w-2 h-2 rounded-full bg-primary-fixed"></span>{{ $s['hero_badge'] }}
                    </div>
                    <h1 class="mt-8 max-w-4xl font-display text-display-mobile sm:text-display font-semibold tracking-tight leading-[1.04]">{{ $s['hero_title'] }}</h1>
                    <p class="mt-6 max-w-2xl font-body-lg text-body-lg text-surface-variant leading-relaxed">{{ $s['hero_text'] }}</p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a class="inline-flex items-center justify-center bg-primary-fixed text-on-primary-fixed px-6 py-3.5 rounded-full font-body-md text-body-sm font-semibold hover:bg-surface-clean transition-colors" href="{{ route('services') }}#contact">{{ $s['hero_primary'] }}</a>
                        <a class="inline-flex items-center justify-center border border-surface-variant/40 text-surface-clean px-6 py-3.5 rounded-full font-body-md text-body-sm font-semibold hover:bg-on-surface-variant/30 transition-colors" href="#services">{{ $s['hero_secondary'] }}</a>
                    </div>
                </div>
                @if (($items['trait'] ?? collect())->isNotEmpty())
                    <div class="mt-12 grid grid-cols-1 sm:grid-cols-3 gap-5 pt-6 border-t border-surface-variant/20">
                        @foreach ($items['trait'] as $trait)
                            <div>
                                <p class="font-label-md text-label-md uppercase tracking-wider text-primary-fixed">{{ $trait->title }}</p>
                                <p class="mt-2 font-body-sm text-body-sm text-surface-variant">{{ $trait->body }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="lg:col-span-4 relative p-5 sm:p-8 lg:p-10 flex items-end">
                <div class="w-full rounded-[1.5rem] border border-white/25 bg-[#0b1f3a]/55 backdrop-blur-xl p-5 sm:p-7 text-surface-clean shadow-2xl flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="font-label-md text-label-md uppercase tracking-widest text-primary-fixed">Campaign signal</span>
                        <span class="w-3 h-3 rounded-full bg-primary-container shadow-[0_0_0_6px_rgba(16,185,129,.14)]"></span>
                    </div>
                    <div class="mt-8 grid grid-cols-1 gap-3">
                        <div class="p-4 rounded-2xl bg-white/10 border border-white/10">
                            <p class="font-label-numeric text-label-numeric text-primary-fixed">{{ $s['hero_float_title'] }}</p>
                            <p class="mt-1 font-body-sm text-body-sm text-surface-variant">{{ $s['hero_float_text'] }}</p>
                        </div>
                        <div class="p-4 rounded-2xl bg-white/10 border border-white/10">
                            <p class="font-label-numeric text-label-numeric text-surface-clean">Editorial fit</p>
                            <p class="mt-1 font-body-sm text-body-sm text-surface-variant">Relevant publishers, useful context.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="w-full py-space-3xl px-6 lg:px-12 bg-surface-clean">
    <div class="max-w-7xl mx-auto">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end mb-space-2xl">
            <div class="lg:col-span-8">
                <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep">{{ $s['why_eyebrow'] }}</span>
                <h2 class="mt-3 font-headline-lg text-headline-lg sm:text-display-mobile font-semibold text-text-primary tracking-tight">{{ $s['why_title'] }}</h2>
            </div>
            <p class="lg:col-span-4 font-body-lg text-body-lg text-text-muted">{{ $s['why_text'] }}</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach (($items['reason'] ?? []) as $reason)
                <article data-aos="fade-up" data-aos-delay="{{ $loop->index * 80 }}" class="group p-7 rounded-3xl border border-border-hairline bg-surface hover:bg-accent-emerald-soft transition-colors">
                    <div class="flex items-center justify-between mb-12">
                        <span class="w-10 h-10 rounded-full bg-text-primary text-surface-clean flex items-center justify-center font-label-numeric text-label-numeric">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="material-symbols-outlined text-primary">north_east</span>
                    </div>
                    <h3 class="font-headline-sm text-headline-sm text-text-primary">{{ $reason->title }}</h3>
                    <p class="mt-3 font-body-md text-body-md text-text-muted">{{ $reason->body }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section id="about" class="w-full py-space-3xl px-6 lg:px-12 bg-surface-ivory">
    <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-5">
            @if ($s['about_image'])
                <img alt="{{ $s['about_title'] }}" src="{{ $s['about_image'] }}" loading="lazy" class="w-full aspect-[5/6] object-cover rounded-[2rem]">
            @endif
        </div>
        <div class="lg:col-span-7 lg:pl-8">
            <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep">{{ $s['about_eyebrow'] }}</span>
            <h2 class="mt-3 font-headline-lg text-headline-lg sm:text-display-mobile font-semibold text-text-primary tracking-tight">{{ $s['about_title'] }}</h2>
            <p class="mt-5 max-w-2xl font-body-lg text-body-lg text-text-muted">{{ $s['about_text'] }}</p>
            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach (($items['about_point'] ?? []) as $point)
                    <div class="p-5 rounded-2xl bg-surface-clean border border-border-hairline">
                        <h3 class="font-headline-sm text-headline-sm text-text-primary">{{ $point->title }}</h3>
                        <p class="mt-2 font-body-sm text-body-sm text-text-muted">{{ $point->body }}</p>
                    </div>
                @endforeach
            </div>
            <a class="mt-8 inline-flex items-center gap-2 font-body-md text-body-sm font-semibold text-text-primary" href="{{ route('about') }}">{{ $s['about_button'] }} <span class="material-symbols-outlined text-[18px]">arrow_forward</span></a>
        </div>
    </div>
</section>

<section id="services" class="w-full py-space-3xl px-6 lg:px-12 bg-surface-clean">
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-space-2xl">
            <div>
                <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep">{{ $s['services_eyebrow'] }}</span>
                <h2 class="mt-3 font-headline-lg text-headline-lg font-semibold text-text-primary">{{ $s['services_title'] }}</h2>
            </div>
            <a class="inline-flex items-center gap-2 font-body-md text-body-sm font-semibold text-text-primary" href="{{ route('services') }}">{{ $s['services_link'] }} <span class="material-symbols-outlined text-[18px]">arrow_forward</span></a>
        </div>
        <div class="service-carousel" aria-label="Available backlink services">
            <div class="service-carousel-track">
                @foreach ($services as $service)
                    <a href="{{ route('services') }}#{{ $service->slug }}" class="service-carousel-card group">
                        <div class="flex items-start justify-between gap-4">
                            <span class="font-label-numeric text-label-numeric text-primary group-hover:text-primary-fixed">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="material-symbols-outlined text-primary group-hover:text-primary-fixed">north_east</span>
                        </div>
                        <h3 class="mt-10 font-headline-sm text-headline-sm text-text-primary group-hover:text-surface-clean">{{ $service->short_title ?: $service->title }}</h3>
                        <p class="mt-3 font-body-md text-body-md text-text-muted group-hover:text-surface-variant">{{ $service->excerpt }}</p>
                    </a>
                @endforeach
                @foreach ($services as $service)
                    <a href="{{ route('services') }}#{{ $service->slug }}" class="service-carousel-card group" aria-hidden="true" tabindex="-1">
                        <div class="flex items-start justify-between gap-4">
                            <span class="font-label-numeric text-label-numeric text-primary group-hover:text-primary-fixed">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="material-symbols-outlined text-primary group-hover:text-primary-fixed">north_east</span>
                        </div>
                        <h3 class="mt-10 font-headline-sm text-headline-sm text-text-primary group-hover:text-surface-clean">{{ $service->short_title ?: $service->title }}</h3>
                        <p class="mt-3 font-body-md text-body-md text-text-muted group-hover:text-surface-variant">{{ $service->excerpt }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section class="w-full py-space-3xl px-6 lg:px-12 bg-surface-ivory">
    <div class="max-w-7xl mx-auto">
        <div class="mb-space-2xl">
            <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep">{{ $s['process_eyebrow'] }}</span>
            <h2 class="mt-3 font-headline-lg text-headline-lg font-semibold text-text-primary">{{ $s['process_title'] }}</h2>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach (($items['process'] ?? []) as $step)
                <article data-pointer-glow class="process-card p-6 rounded-3xl bg-surface-clean border border-border-hairline">
                    <span class="font-label-numeric text-label-numeric text-primary">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="mt-10 font-headline-sm text-headline-sm text-text-primary">{{ $step->title }}</h3>
                    <p class="mt-3 font-body-md text-body-md text-text-muted">{{ $step->body }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section id="pricing" class="w-full py-space-3xl px-6 lg:px-12 bg-surface-clean">
    <div class="max-w-7xl mx-auto">
        <div class="max-w-2xl mb-space-2xl">
            <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep">{{ $s['pricing_eyebrow'] }}</span>
            <h2 class="mt-3 font-headline-lg text-headline-lg font-semibold text-text-primary">{{ $s['pricing_title'] }}</h2>
            <p class="mt-4 font-body-lg text-body-lg text-text-muted">{{ $s['pricing_text'] }}</p>
        </div>
        @include('partials.pricing-cards')
    </div>
</section>

@if ($posts->isNotEmpty())
<section class="w-full py-space-3xl px-6 lg:px-12 bg-surface-ivory">
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-space-2xl">
            <div>
                <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep">{{ $s['insights_eyebrow'] }}</span>
                <h2 class="mt-3 font-headline-lg text-headline-lg font-semibold text-text-primary">{{ $s['insights_title'] }}</h2>
            </div>
            <a class="inline-flex items-center gap-2 font-body-md text-body-sm font-semibold text-text-primary" href="{{ route('insights') }}">{{ $s['insights_link'] }} <span class="material-symbols-outlined text-[18px]">arrow_forward</span></a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            @foreach ($posts as $post) @include('partials.post-card', ['post' => $post]) @endforeach
        </div>
    </div>
</section>
@endif

@if ($faqs->isNotEmpty())
<section id="faq" class="faq-section w-full py-space-3xl px-6 lg:px-12">
    <div class="faq-glass max-w-4xl mx-auto p-6 sm:p-10 rounded-[2rem]">
        <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep">{{ $s['faq_eyebrow'] }}</span>
        <h2 class="mt-3 mb-space-xl font-headline-lg text-headline-lg font-semibold text-text-primary">{{ $s['faq_title'] }}</h2>
        @include('partials.faq-list')
    </div>
</section>
@endif

<section class="px-4 sm:px-6 lg:px-12 pb-8">
    <div class="cta-logo-gradient max-w-7xl mx-auto rounded-[2rem] px-8 py-12 sm:p-14 flex flex-col md:flex-row md:items-center justify-between gap-8">
        <div class="max-w-2xl">
            <span class="font-label-md text-label-md uppercase tracking-widest text-primary-fixed">{{ $s['cta_eyebrow'] }}</span>
            <h2 class="mt-3 font-headline-lg text-headline-lg font-semibold text-surface-clean">{{ $s['cta_title'] }}</h2>
            <p class="mt-4 font-body-lg text-body-lg text-surface-variant">{{ $s['cta_text'] }}</p>
        </div>
        <a class="shrink-0 inline-flex items-center justify-center bg-surface-clean text-text-primary px-7 py-3.5 rounded-full font-body-md text-body-sm font-semibold hover:bg-primary-fixed transition-colors" href="{{ route('services') }}#contact">{{ $s['cta_button'] }}</a>
    </div>
</section>
@endsection
