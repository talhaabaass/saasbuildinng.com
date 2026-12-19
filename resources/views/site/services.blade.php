@extends('layouts.site')

@section('content')
{{-- HERO --}}
<section class="w-full bg-surface pt-space-xl pb-space-3xl border-b border-border-hairline">
    <div class="max-w-7xl mx-auto px-6 lg:px-12">
        <div class="inline-flex items-center gap-2 bg-accent-emerald-soft text-accent-emerald-deep px-3 py-1 font-label-md text-label-md uppercase tracking-wider mb-6">
            <span class="w-1.5 h-1.5 rounded-full bg-primary-container"></span>{{ $s['sp_badge'] }}
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start mb-space-2xl">
            <div data-aos="fade-right" class="lg:col-span-8">
                <h1 class="font-display text-display text-text-primary tracking-tight leading-[1.1] mb-6">{{ $s['sp_title'] }}</h1>
            </div>
            <div data-aos="fade-left" data-aos-delay="120" class="lg:col-span-4 lg:pt-3">
                <p class="font-body-lg text-body-lg text-text-muted leading-relaxed mb-6">{{ $s['sp_text'] }}</p>
                <div class="flex items-center gap-4">
                    <a class="inline-flex items-center justify-center bg-text-primary text-surface-clean px-6 py-3 font-body-md text-body-sm font-medium hover:bg-on-surface-variant transition-colors" href="#contact">{{ $s['sp_primary'] }}</a>
                    <a class="inline-flex items-center gap-1.5 text-text-primary font-body-md text-body-sm font-medium hover:text-primary transition-colors" href="#standards"><span>{{ $s['sp_secondary'] }}</span><span class="material-symbols-outlined text-[16px]">arrow_downward</span></a>
                </div>
            </div>
        </div>

        <div class="pt-6 border-t border-border-subtle flex flex-wrap gap-2 items-center">
            <span class="font-label-md text-label-md text-secondary uppercase tracking-widest mr-3">Index:</span>
            @foreach ($services as $svc)
                <a class="px-3.5 py-1.5 bg-surface-clean text-text-primary font-body-sm text-body-sm hover:bg-surface-container-high transition-colors border border-border-subtle" href="#{{ $svc->slug }}">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}. {{ $svc->short_title ?: $svc->title }}</a>
            @endforeach
        </div>

        @if (($items['standard'] ?? collect())->isNotEmpty())
        <div id="standards" class="mt-space-xl grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-border-subtle border border-border-subtle bg-surface-clean">
            @foreach ($items['standard'] as $std)
                <div data-aos="fade-up" data-aos-delay="{{ $loop->index * 70 }}" class="card-motion p-6 md:p-8 flex flex-col gap-2">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="material-symbols-outlined text-primary text-[20px]">{{ $std->meta ?: 'verified' }}</span>
                        <span class="font-headline-sm text-headline-sm text-text-primary">{{ $std->title }}</span>
                    </div>
                    <p class="font-body-md text-body-md text-secondary">{{ $std->body }}</p>
                </div>
            @endforeach
        </div>
        @endif
    </div>
</section>

{{-- DETAILED SERVICES --}}
<section class="w-full bg-surface-ivory py-space-3xl">
    <div class="max-w-7xl mx-auto px-6 lg:px-12 flex flex-col gap-space-3xl">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 pb-6 border-b border-border-subtle">
            <div>
                <span class="font-label-numeric text-label-numeric text-primary uppercase">{{ $s['sp_detail_eyebrow'] }}</span>
                <h2 class="font-headline-lg text-headline-lg text-text-primary mt-1">{{ $s['sp_detail_title'] }}</h2>
            </div>
            <p class="font-body-md text-body-md text-secondary max-w-md">{{ $s['sp_detail_text'] }}</p>
        </div>

        @foreach ($services as $svc)
            <div data-aos="fade-up" id="{{ $svc->slug }}" class="card-motion bg-surface-clean border border-border-subtle p-8 lg:p-12 scroll-mt-28">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    <div data-aos="fade-right" data-aos-delay="80" class="lg:col-span-4 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-3 mb-4">
                                <span class="font-label-numeric text-label-numeric text-primary">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }} / CAPABILITY</span>
                                @if ($svc->badge)<span class="px-2.5 py-0.5 bg-accent-emerald-soft text-accent-emerald-deep font-label-md text-label-md uppercase">{{ $svc->badge }}</span>@endif
                            </div>
                            <h3 class="font-headline-md text-headline-md text-text-primary mb-3">{{ $svc->title }}</h3>
                            <p class="font-body-md text-body-md text-secondary">{{ $svc->description }}</p>
                        </div>
                        @if ($svc->deliverable)
                            <div class="mt-8 p-4 bg-surface-container-low border border-border-hairline">
                                <span class="font-label-md text-label-md uppercase text-secondary block mb-1">Standard Deliverable:</span>
                                <p class="font-body-sm text-body-sm text-text-primary">{{ $svc->deliverable }}</p>
                            </div>
                        @endif
                    </div>
                    <div data-aos="fade-left" data-aos-delay="160" class="lg:col-span-8 flex flex-col justify-between border-t lg:border-t-0 lg:border-l border-border-subtle pt-6 lg:pt-0 lg:pl-10">
                        <div>
                            <h4 class="font-headline-sm text-headline-sm text-text-primary mb-3">{{ $svc->execute_heading }}</h4>
                            <p class="font-body-md text-body-md text-secondary mb-8">{{ $svc->execute_text }}</p>
                            @if (! empty($svc->highlights))
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-border-hairline mb-8">
                                    @foreach ($svc->highlights as $hl)
                                        <div class="flex items-start gap-2.5">
                                            <span class="material-symbols-outlined text-primary text-[20px] shrink-0 mt-0.5">check_circle</span>
                                            <div class="flex flex-col">
                                                <span class="font-body-md text-body-md font-semibold text-text-primary">{{ $hl['title'] }}</span>
                                                <span class="font-body-sm text-body-sm text-secondary">{{ $hl['text'] ?? '' }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-6 border-t border-border-subtle">
                            <span class="font-label-numeric text-label-numeric text-text-primary">{{ $svc->metrics }}</span>
                            <a class="inline-flex items-center gap-1 font-body-sm text-body-sm font-semibold text-text-primary hover:text-primary transition-colors" href="#contact">
                                <span>{{ $svc->cta_label ?: 'Request a quote' }}</span><span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- QUALITY THRESHOLDS --}}
@if (($items['accept'] ?? collect())->isNotEmpty() || ($items['reject'] ?? collect())->isNotEmpty())
<section class="w-full bg-surface-clean py-space-3xl border-y border-border-hairline">
    <div class="max-w-7xl mx-auto px-6 lg:px-12">
        <div class="max-w-3xl mb-space-2xl">
            <span class="font-label-numeric text-label-numeric text-primary uppercase">{{ $s['sp_quality_eyebrow'] }}</span>
            <h2 class="font-headline-lg text-headline-lg text-text-primary mt-1 mb-4">{{ $s['sp_quality_title'] }}</h2>
            <p class="font-body-lg text-body-lg text-text-muted leading-relaxed">{{ $s['sp_quality_text'] }}</p>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            @foreach (['accept' => ['sp_accept_title', 'sp_accept_result', '✓', 'text-primary', 'bg-accent-emerald-soft'], 'reject' => ['sp_reject_title', 'sp_reject_result', '✕', 'text-error', 'bg-error-container/40']] as $type => [$titleKey, $footKey, $mark, $markColor, $footBg])
                <div data-aos="fade-down" data-aos-delay="{{ $loop->index * 80 }}" class="card-motion border border-border-subtle bg-surface-ivory p-8">
                    <div class="flex items-center gap-2 mb-6">
                        <span class="material-symbols-outlined {{ $markColor }}">{{ $type === 'accept' ? 'verified' : 'block' }}</span>
                        <h3 class="font-headline-sm text-headline-sm text-text-primary">{{ $s[$titleKey] }}</h3>
                    </div>
                    <ul class="flex flex-col gap-5 mb-6">
                        @foreach (($items[$type] ?? []) as $row)
                            <li class="flex items-start gap-3">
                                <span class="{{ $markColor }} font-bold mt-0.5">{{ $mark }}</span>
                                <div>
                                    <span class="block font-body-md text-body-md font-semibold text-text-primary">{{ $row->title }}</span>
                                    <span class="block font-body-sm text-body-sm text-secondary">{{ $row->body }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <div class="px-4 py-3 {{ $footBg }} font-label-md text-label-md uppercase tracking-wider text-text-primary">{{ $s[$footKey] }}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- METHODOLOGY --}}
@if (($items['stage'] ?? collect())->isNotEmpty())
<section class="w-full bg-surface-ivory py-space-3xl border-b border-border-hairline">
    <div class="max-w-7xl mx-auto px-6 lg:px-12">
        <div class="max-w-3xl mb-space-2xl">
            <span class="font-label-numeric text-label-numeric text-primary uppercase">{{ $s['sp_method_eyebrow'] }}</span>
            <h2 class="font-headline-lg text-headline-lg text-text-primary mt-1 mb-4">{{ $s['sp_method_title'] }}</h2>
            <p class="font-body-lg text-body-lg text-text-muted leading-relaxed">{{ $s['sp_method_text'] }}</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-gutter-desktop">
            @foreach ($items['stage'] as $stage)
                <div data-aos="fade-up" data-aos-delay="{{ $loop->index * 70 }}" class="card-motion flex flex-col border-t-2 border-text-primary pt-space-sm bg-surface-ivory">
                    <span class="font-label-numeric text-label-numeric font-bold text-primary mb-2">STAGE {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="font-headline-sm text-headline-sm text-text-primary mb-space-xs">{{ $stage->title }}</h3>
                    <p class="font-body-md text-body-md text-text-muted leading-relaxed mb-4">{{ $stage->body }}</p>
                    @if ($stage->meta)
                        <div class="mt-auto pt-3 border-t border-border-hairline">
                            <span class="font-label-md text-label-md uppercase text-secondary">Milestone:</span>
                            <p class="font-body-sm text-body-sm font-semibold text-text-primary">{{ $stage->meta }}</p>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- PRICING --}}
<section class="w-full bg-surface-clean py-space-3xl border-b border-border-hairline">
    <div class="max-w-7xl mx-auto px-6 lg:px-12">
        <div class="max-w-2xl mb-space-2xl">
            <span class="font-label-numeric text-label-numeric text-primary uppercase">{{ $s['sp_pricing_eyebrow'] }}</span>
            <h2 class="font-headline-lg text-headline-lg text-text-primary mt-1 mb-2">{{ $s['sp_pricing_title'] }}</h2>
            <p class="font-body-md text-body-md text-secondary">{{ $s['sp_pricing_text'] }}</p>
        </div>
        @include('partials.pricing-cards')
    </div>
</section>

{{-- FAQ --}}
@if ($faqs->isNotEmpty())
<section class="w-full bg-surface-ivory py-space-3xl border-b border-border-hairline">
    <div class="max-w-4xl mx-auto px-6 lg:px-12">
        <h2 class="font-headline-lg text-headline-lg text-text-primary mb-space-xl">{{ $s['sp_faq_title'] }}</h2>
        @include('partials.faq-list')
    </div>
</section>
@endif

{{-- CONTACT / QUOTE FORM --}}
<section id="contact" class="w-full bg-text-primary py-space-3xl scroll-mt-20">
    <div class="max-w-7xl mx-auto px-6 lg:px-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <div class="lg:col-span-7">
                <div class="inline-flex items-center gap-2 bg-on-surface-variant/40 text-primary-fixed px-3 py-1 font-label-md text-label-md uppercase tracking-wider mb-6">
                    <span class="w-1.5 h-1.5 rounded-full bg-primary-fixed"></span>{{ $s['contact_badge'] }}
                </div>
                <h2 class="font-display text-display text-surface-clean tracking-tight mb-6">{{ $s['contact_title'] }}</h2>
                <p class="font-body-lg text-body-lg text-surface-variant max-w-xl leading-relaxed mb-8">{{ $s['contact_text'] }}</p>
                <div class="flex flex-wrap items-center gap-6 font-body-sm text-body-sm text-surface-variant">
                    @foreach (['contact_check_1', 'contact_check_2', 'contact_check_3'] as $key)
                        @if ($s[$key])
                            <div class="flex items-center gap-2"><span class="material-symbols-outlined text-primary-fixed text-[18px]">verified</span><span>{{ $s[$key] }}</span></div>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-5 bg-surface-clean text-text-primary p-8 md:p-10 border border-border-subtle shadow-sm">
                <h3 class="font-headline-sm text-headline-sm text-text-primary mb-2">{{ $s['form_title'] }}</h3>
                <p class="font-body-sm text-body-sm text-secondary mb-6">{{ $s['form_subtitle'] }}</p>

                @if (session('quote_sent'))
                    <div class="mb-4 p-4 bg-accent-emerald-soft text-accent-emerald-deep font-body-sm text-body-sm border border-primary-container/30">{{ $s['form_success'] }}</div>
                @endif

                <form method="POST" action="{{ route('quote') }}" class="flex flex-col gap-4">
                    @csrf
                    <div class="hidden" aria-hidden="true"><label>Company <input type="text" name="company" tabindex="-1" autocomplete="off"></label></div>
                    <div>
                        <label class="block font-label-md text-label-md uppercase text-secondary mb-1" for="f-website">Your Website URL</label>
                        <input id="f-website" name="website" type="url" required value="{{ old('website') }}" placeholder="https://example.com"
                               class="w-full px-4 py-3 bg-surface-ivory border border-border-subtle text-text-primary font-body-md text-body-sm focus:outline-none focus:border-text-primary">
                        @error('website')<p class="mt-1 text-error font-body-sm text-body-sm">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block font-label-md text-label-md uppercase text-secondary mb-1" for="f-email">Work Email</label>
                        <input id="f-email" name="email" type="email" required value="{{ old('email') }}" placeholder="name@company.com"
                               class="w-full px-4 py-3 bg-surface-ivory border border-border-subtle text-text-primary font-body-md text-body-sm focus:outline-none focus:border-text-primary">
                        @error('email')<p class="mt-1 text-error font-body-sm text-body-sm">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block font-label-md text-label-md uppercase text-secondary mb-1" for="f-service">Target Service Focus</label>
                        <select id="f-service" name="service" class="w-full px-4 py-3 bg-surface-ivory border border-border-subtle text-text-primary font-body-md text-body-sm focus:outline-none focus:border-text-primary">
                            <option>Full Monthly Retainer (Blended)</option>
                            @foreach ($allServices as $opt)
                                <option @selected(old('service') === $opt->title)>{{ $opt->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    @php($chosenPackage = old('package', request('package')))
                    <div>
                        <label class="block font-label-md text-label-md uppercase text-secondary mb-1" for="f-package">Package</label>
                        <select id="f-package" name="package" class="w-full px-4 py-3 bg-surface-ivory border border-border-subtle text-text-primary font-body-md text-body-sm focus:outline-none focus:border-text-primary">
                            <option value="">Not sure yet, recommend one</option>
                            @foreach ($packages as $pkg)
                                <option value="{{ $pkg->name }}" @selected($chosenPackage === $pkg->name)>{{ $pkg->name }} ({{ $pkg->price }} {{ $pkg->period }})</option>
                            @endforeach
                        </select>
                        @error('package')<p class="mt-1 text-error font-body-sm text-body-sm">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block font-label-md text-label-md uppercase text-secondary mb-1" for="f-message">Anything we should know? <span class="normal-case">(optional)</span></label>
                        <textarea id="f-message" name="message" rows="3" class="w-full px-4 py-3 bg-surface-ivory border border-border-subtle text-text-primary font-body-md text-body-sm focus:outline-none focus:border-text-primary">{{ old('message') }}</textarea>
                    </div>
                    <button type="submit" class="w-full mt-2 py-3.5 bg-text-primary text-surface-clean font-body-md text-body-sm font-semibold hover:bg-primary transition-colors">{{ $s['form_button'] }}</button>
                </form>
                <div class="mt-4 text-center"><span class="font-body-sm text-body-sm text-secondary text-xs">{{ $s['form_note'] }}</span></div>
            </div>
        </div>
    </div>
</section>
@endsection
