@extends('layouts.site')

@section('content')
{{-- HERO --}}
<section class="w-full bg-surface-ivory pt-space-xl pb-space-2xl px-6 lg:px-12 border-b border-border-hairline">
    <div class="max-w-7xl mx-auto">
        <div data-aos="fade-down" class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-desktop items-center">
            <div data-aos="fade-right" class="lg:col-span-7 flex flex-col items-start pr-0 lg:pr-space-lg">
                <div class="inline-flex items-center gap-2 px-3 py-1 bg-accent-emerald-soft text-accent-emerald-deep rounded-full mb-space-md">
                    <span class="w-2 h-2 rounded-full bg-primary-container"></span>
                    <span class="font-label-md text-label-md uppercase tracking-wider font-semibold">{{ $s['hero_badge'] }}</span>
                </div>
                <h1 class="font-headline-lg lg:font-display text-headline-lg lg:text-display font-semibold text-text-primary tracking-tight leading-[1.1] mb-space-md">{{ $s['hero_title'] }}</h1>
                <p class="font-body-lg text-body-lg text-text-muted leading-relaxed max-w-xl mb-space-lg">{{ $s['hero_text'] }}</p>
                <div class="flex flex-wrap items-center gap-4 mb-space-xl">
                    <a class="inline-flex items-center justify-center bg-text-primary text-surface-clean px-7 py-3 rounded-full font-body-md text-body-md font-medium hover:bg-on-surface-variant transition-colors shadow-sm" href="{{ route('services') }}#contact">{{ $s['hero_primary'] }}</a>
                    <a class="inline-flex items-center justify-center bg-surface-clean border border-border-subtle text-text-primary px-7 py-3 rounded-full font-body-md text-body-md font-medium hover:bg-surface-container-low transition-colors" href="#services">{{ $s['hero_secondary'] }}</a>
                </div>
            </div>
            <div data-aos="fade-left" data-aos-delay="120" class="lg:col-span-5 relative flex items-center justify-center">
                <div class="relative w-full max-w-md aspect-square flex items-center justify-center">
                    <div class="absolute -top-4 -right-2 w-32 h-32 rounded-full bg-emerald-100/70 blur-xl pointer-events-none"></div>
                    <div class="absolute top-6 right-6 w-14 h-14 rounded-full bg-primary-container/20 pointer-events-none"></div>
                    <div class="absolute -bottom-6 -left-6 w-28 h-28 rounded-full bg-sky-200/50 blur-lg pointer-events-none"></div>
                    <div class="absolute bottom-10 left-4 w-7 h-7 rounded-full bg-sky-500/80 pointer-events-none"></div>
                    <div class="absolute -top-8 left-12 w-48 h-48 rounded-full bg-surface-container-high/60 pointer-events-none"></div>
                    <div class="hero-image-motion relative z-10 w-full rounded-2xl p-2 bg-surface-clean shadow-md border border-border-hairline">
                        <div class="w-full aspect-[4/3] rounded-xl overflow-hidden bg-surface-container">
                            @if ($s['hero_image'])<img alt="{{ $s['hero_image_alt'] }}" class="w-full h-full object-cover" src="{{ $s['hero_image'] }}" fetchpriority="high" decoding="async">@endif
                        </div>
                    </div>
                    <div class="hero-float absolute -bottom-4 right-4 z-20 bg-surface-clean border border-border-hairline p-4 rounded-xl shadow-lg flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-accent-emerald-soft flex items-center justify-center text-primary"><span class="material-symbols-outlined text-[20px]">verified</span></div>
                        <div>
                            <p class="font-label-numeric text-label-numeric font-bold text-text-primary">{{ $s['hero_float_title'] }}</p>
                            <p class="font-body-sm text-body-sm text-text-muted">{{ $s['hero_float_text'] }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @if (($items['trait'] ?? collect())->isNotEmpty())
            <div class="mt-space-xl pt-space-lg border-t border-border-hairline grid grid-cols-1 md:grid-cols-3 gap-8">
                @foreach ($items['trait'] as $trait)
                    <div class="flex flex-col gap-1">
                        <span class="font-label-md text-label-md uppercase tracking-wider text-text-primary font-bold">{{ $trait->title }}</span>
                        <p class="font-body-md text-body-md text-text-muted leading-relaxed">{{ $trait->body }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- WHY --}}
<section class="w-full bg-surface-clean py-space-3xl px-6 lg:px-12 border-b border-border-hairline">
    <div class="max-w-7xl mx-auto">
        <div class="mb-space-2xl max-w-3xl">
            <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep font-semibold">{{ $s['why_eyebrow'] }}</span>
            <h2 class="font-headline-lg text-headline-lg font-semibold text-text-primary tracking-tight mt-2 mb-space-sm">{{ $s['why_title'] }}</h2>
            <p class="font-body-lg text-body-lg text-text-muted leading-relaxed">{{ $s['why_text'] }}</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter-desktop">
            @foreach (($items['reason'] ?? []) as $reason)
                <div data-aos="fade-up" data-aos-delay="{{ $loop->index * 80 }}" class="card-motion flex flex-col p-space-lg bg-surface rounded-none border border-border-hairline">
                    <span class="font-label-numeric text-label-numeric text-primary font-bold mb-space-md">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="font-headline-sm text-headline-sm font-semibold text-text-primary mb-space-xs">{{ $reason->title }}</h3>
                    <p class="font-body-md text-body-md text-text-muted leading-relaxed">{{ $reason->body }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ABOUT --}}
<section id="about" class="w-full bg-surface-ivory py-space-3xl px-6 lg:px-12 border-b border-border-hairline">
    <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-gutter-desktop items-center">
        <div data-aos="fade-right" class="lg:col-span-5 relative flex items-center justify-center order-2 lg:order-1">
            <div class="relative w-full max-w-md aspect-square flex items-center justify-center">
                <div class="absolute -top-6 -left-6 w-36 h-36 rounded-full bg-emerald-100/60 blur-md pointer-events-none"></div>
                <div class="absolute top-4 left-6 w-12 h-12 rounded-full bg-primary-container/20 pointer-events-none"></div>
                <div class="absolute bottom-4 right-6 w-24 h-24 rounded-full bg-sky-200/40 pointer-events-none"></div>
                <div class="absolute bottom-8 right-2 w-6 h-6 rounded-full bg-sky-600/80 pointer-events-none"></div>
                <div class="relative z-10 w-full rounded-2xl p-2 bg-surface-clean border border-border-hairline shadow-md">
                    <div class="w-full aspect-[4/3] rounded-xl overflow-hidden bg-surface-container">
                        @if ($s['about_image'])<img alt="{{ $s['about_title'] }}" class="w-full h-full object-cover" src="{{ $s['about_image'] }}" loading="lazy">@endif
                    </div>
                </div>
            </div>
        </div>
        <div data-aos="fade-left" data-aos-delay="120" class="lg:col-span-7 flex flex-col items-start pl-0 lg:pl-space-lg order-1 lg:order-2">
            <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep font-semibold">{{ $s['about_eyebrow'] }}</span>
            <h2 class="font-headline-lg text-headline-lg font-semibold text-text-primary tracking-tight mt-2 mb-space-sm">{{ $s['about_title'] }}</h2>
            <p class="font-body-lg text-body-lg text-text-muted leading-relaxed mb-space-lg">{{ $s['about_text'] }}</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md w-full mb-space-xl">
                @foreach (($items['about_point'] ?? []) as $point)
                    <div data-aos="fade-up" data-aos-delay="{{ $loop->index * 70 }}" class="card-motion p-space-md bg-surface-clean border border-border-hairline">
                        <h4 class="font-headline-sm text-headline-sm font-semibold text-text-primary mb-1">{{ $point->title }}</h4>
                        <p class="font-body-sm text-body-sm text-text-muted leading-relaxed">{{ $point->body }}</p>
                    </div>
                @endforeach
            </div>
            <a class="inline-flex items-center justify-center bg-text-primary text-surface-clean px-7 py-3 rounded-full font-body-md text-body-md font-medium hover:bg-on-surface-variant transition-colors" href="{{ route('services') }}">{{ $s['about_button'] }}</a>
        </div>
    </div>
</section>

{{-- SERVICES --}}
<section id="services" class="w-full bg-surface-clean py-space-3xl px-6 lg:px-12 border-b border-border-hairline">
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-space-xl pb-space-md border-b border-border-hairline">
            <div>
                <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep font-semibold">{{ $s['services_eyebrow'] }}</span>
                <h2 class="font-headline-lg text-headline-lg font-semibold text-text-primary tracking-tight mt-1">{{ $s['services_title'] }}</h2>
            </div>
            <a class="inline-flex items-center gap-1 font-body-md text-body-md font-semibold text-text-primary hover:text-primary transition-colors mt-4 md:mt-0" href="{{ route('services') }}">{{ $s['services_link'] }} <span class="text-primary font-bold">→</span></a>
        </div>
        <div class="flex flex-col divide-y divide-border-subtle">
            @foreach ($services as $service)
                <a href="{{ route('services') }}#{{ $service->slug }}" class="py-space-md grid grid-cols-1 md:grid-cols-12 gap-4 items-baseline hover:bg-surface-ivory px-3 transition-colors">
                    <div class="md:col-span-4 font-headline-sm text-headline-sm font-semibold text-text-primary">{{ $service->short_title ?: $service->title }}</div>
                    <div class="md:col-span-8 font-body-md text-body-md text-text-muted leading-relaxed">{{ $service->excerpt }}</div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- PROCESS --}}
<section class="w-full bg-surface-ivory py-space-3xl px-6 lg:px-12 border-b border-border-hairline">
    <div class="max-w-7xl mx-auto">
        <div class="mb-space-2xl">
            <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep font-semibold">{{ $s['process_eyebrow'] }}</span>
            <h2 class="font-headline-lg text-headline-lg font-semibold text-text-primary tracking-tight mt-1">{{ $s['process_title'] }}</h2>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-gutter-desktop">
            @foreach (($items['process'] ?? []) as $step)
                <div data-aos="fade-up" data-aos-delay="{{ $loop->index * 70 }}" class="card-motion flex flex-col border-t-2 border-text-primary pt-space-sm">
                    <span class="font-label-numeric text-label-numeric font-bold text-primary mb-2">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="font-headline-sm text-headline-sm font-semibold text-text-primary mb-space-xs">{{ $step->title }}</h3>
                    <p class="font-body-md text-body-md text-text-muted leading-relaxed">{{ $step->body }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- PRICING --}}
<section id="pricing" class="w-full bg-surface-clean py-space-3xl px-6 lg:px-12 border-b border-border-hairline">
    <div class="max-w-7xl mx-auto">
        <div class="mb-space-2xl max-w-2xl">
            <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep font-semibold">{{ $s['pricing_eyebrow'] }}</span>
            <h2 class="font-headline-lg text-headline-lg font-semibold text-text-primary tracking-tight mt-1 mb-2">{{ $s['pricing_title'] }}</h2>
            <p class="font-body-md text-body-md text-text-muted leading-relaxed">{{ $s['pricing_text'] }}</p>
        </div>
        @include('partials.pricing-cards')
    </div>
</section>

{{-- INSIGHTS --}}
@if ($posts->isNotEmpty())
<section class="w-full bg-surface-ivory py-space-3xl px-6 lg:px-12 border-b border-border-hairline">
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-space-xl pb-space-md border-b border-border-hairline">
            <div>
                <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep font-semibold">{{ $s['insights_eyebrow'] }}</span>
                <h2 class="font-headline-lg text-headline-lg font-semibold text-text-primary tracking-tight mt-1">{{ $s['insights_title'] }}</h2>
            </div>
            <a class="inline-flex items-center gap-1 font-body-md text-body-md font-semibold text-text-primary hover:text-primary transition-colors mt-4 md:mt-0" href="{{ route('insights') }}">{{ $s['insights_link'] }} <span class="text-primary font-bold">→</span></a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter-desktop">
            @foreach ($posts as $post) @include('partials.post-card', ['post' => $post]) @endforeach
        </div>
    </div>
</section>
@endif

{{-- FAQ --}}
@if ($faqs->isNotEmpty())
<section id="faq" class="w-full bg-surface-clean py-space-3xl px-6 lg:px-12 border-b border-border-hairline">
    <div class="max-w-4xl mx-auto">
        <div class="mb-space-xl">
            <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep font-semibold">{{ $s['faq_eyebrow'] }}</span>
            <h2 class="font-headline-lg text-headline-lg font-semibold text-text-primary tracking-tight mt-1">{{ $s['faq_title'] }}</h2>
        </div>
        @include('partials.faq-list')
    </div>
</section>
@endif

{{-- CTA --}}
<section class="w-full bg-text-primary text-surface-clean py-space-2xl px-6 lg:px-12">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row md:items-center justify-between gap-space-lg">
        <div class="max-w-2xl">
            <span class="font-label-md text-label-md uppercase tracking-widest text-primary-fixed font-bold">{{ $s['cta_eyebrow'] }}</span>
            <h2 class="font-headline-lg text-headline-lg font-semibold tracking-tight mt-1 mb-2 text-surface-clean">{{ $s['cta_title'] }}</h2>
            <p class="font-body-md text-body-md text-surface-variant leading-relaxed">{{ $s['cta_text'] }}</p>
        </div>
        <div class="shrink-0">
            <a class="inline-flex items-center justify-center bg-surface-clean text-text-primary hover:bg-surface-ivory px-8 py-3.5 rounded-full font-body-md text-body-md font-semibold transition-colors shadow-md" href="{{ route('services') }}#contact">{{ $s['cta_button'] }}</a>
        </div>
    </div>
</section>
@endsection
