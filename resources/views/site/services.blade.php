@extends('layouts.site')

@section('content')
<section class="px-4 sm:px-6 lg:px-12 pt-6 pb-space-3xl">
    <div class="max-w-7xl mx-auto rounded-[2rem] bg-text-primary text-surface-clean p-8 sm:p-12 lg:p-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-end">
            <div class="lg:col-span-8">
                <span class="inline-flex px-3 py-1.5 rounded-full bg-on-surface-variant/40 text-primary-fixed font-label-md text-label-md uppercase tracking-wider">{{ $s['sp_badge'] }}</span>
                <h1 class="mt-7 font-display text-display-mobile sm:text-display font-semibold tracking-tight leading-[1.04]">{{ $s['sp_title'] }}</h1>
            </div>
            <div class="lg:col-span-4">
                <p class="font-body-lg text-body-lg text-surface-variant">{{ $s['sp_text'] }}</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a class="inline-flex items-center justify-center rounded-full bg-primary-fixed text-on-primary-fixed px-6 py-3 font-body-sm text-body-sm font-semibold" href="#contact">{{ $s['sp_primary'] }}</a>
                    <a class="inline-flex items-center gap-2 rounded-full border border-surface-variant/40 px-6 py-3 font-body-sm text-body-sm font-semibold" href="#standards">{{ $s['sp_secondary'] }} <span class="material-symbols-outlined text-[18px]">south</span></a>
                </div>
            </div>
        </div>
        <div class="mt-12 pt-6 border-t border-surface-variant/20 flex flex-wrap gap-2">
            @foreach ($services as $svc)
                <a class="px-4 py-2 rounded-full bg-on-surface-variant/30 hover:bg-on-surface-variant/60 font-body-sm text-body-sm" href="#{{ $svc->slug }}">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }} · {{ $svc->short_title ?: $svc->title }}</a>
            @endforeach
        </div>
    </div>
</section>

@if (($items['standard'] ?? collect())->isNotEmpty())
<section id="standards" class="w-full px-6 lg:px-12 pb-space-3xl">
    <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach ($items['standard'] as $std)
            <div class="p-7 rounded-3xl bg-accent-emerald-soft border border-primary-container/20">
                <span class="material-symbols-outlined text-primary">{{ $std->meta ?: 'verified' }}</span>
                <h2 class="mt-8 font-headline-sm text-headline-sm text-text-primary">{{ $std->title }}</h2>
                <p class="mt-3 font-body-md text-body-md text-text-muted">{{ $std->body }}</p>
            </div>
        @endforeach
    </div>
</section>
@endif

<section class="w-full py-space-3xl px-6 lg:px-12 bg-surface-clean">
    <div class="max-w-7xl mx-auto">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end mb-space-2xl">
            <div class="lg:col-span-8">
                <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep">{{ $s['sp_detail_eyebrow'] }}</span>
                <h2 class="mt-3 font-headline-lg text-headline-lg font-semibold text-text-primary">{{ $s['sp_detail_title'] }}</h2>
            </div>
            <p class="lg:col-span-4 font-body-lg text-body-lg text-text-muted">{{ $s['sp_detail_text'] }}</p>
        </div>

        <div class="flex flex-col gap-5">
            @foreach ($services as $svc)
                <article id="{{ $svc->slug }}" class="scroll-mt-28 p-7 sm:p-10 rounded-[2rem] border border-border-hairline bg-surface-ivory">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                        <div class="lg:col-span-4">
                            <div class="flex items-center gap-3">
                                <span class="font-label-numeric text-label-numeric text-primary">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                @if ($svc->badge)<span class="px-3 py-1 rounded-full bg-accent-emerald-soft text-accent-emerald-deep font-label-md text-label-md uppercase">{{ $svc->badge }}</span>@endif
                            </div>
                            <h3 class="mt-8 font-headline-md text-headline-md text-text-primary">{{ $svc->title }}</h3>
                            <p class="mt-4 font-body-md text-body-md text-text-muted">{{ $svc->description }}</p>
                            @if ($svc->deliverable)
                                <div class="mt-8 p-5 rounded-2xl bg-surface-clean border border-border-hairline">
                                    <span class="font-label-md text-label-md uppercase text-secondary">Standard deliverable</span>
                                    <p class="mt-2 font-body-sm text-body-sm text-text-primary">{{ $svc->deliverable }}</p>
                                </div>
                            @endif
                        </div>
                        <div class="lg:col-span-8 lg:border-l lg:border-border-hairline lg:pl-10">
                            <h4 class="font-headline-sm text-headline-sm text-text-primary">{{ $svc->execute_heading }}</h4>
                            <p class="mt-3 font-body-md text-body-md text-text-muted">{{ $svc->execute_text }}</p>
                            @if (! empty($svc->highlights))
                                <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach ($svc->highlights as $hl)
                                        <div class="p-4 rounded-2xl bg-surface-clean border border-border-hairline">
                                            <span class="font-body-md text-body-md font-semibold text-text-primary">{{ $hl['title'] }}</span>
                                            <p class="mt-1 font-body-sm text-body-sm text-text-muted">{{ $hl['text'] ?? '' }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            <div class="mt-8 pt-5 border-t border-border-hairline flex flex-wrap items-center justify-between gap-4">
                                <span class="font-label-numeric text-label-numeric text-text-primary">{{ $svc->metrics }}</span>
                                <a class="inline-flex items-center gap-2 font-body-sm text-body-sm font-semibold text-primary" href="#contact">{{ $svc->cta_label ?: 'Request a quote' }} <span class="material-symbols-outlined text-[18px]">arrow_forward</span></a>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

@if (($items['accept'] ?? collect())->isNotEmpty() || ($items['reject'] ?? collect())->isNotEmpty())
<section class="w-full py-space-3xl px-6 lg:px-12 bg-surface-ivory">
    <div class="max-w-7xl mx-auto">
        <div class="max-w-3xl mb-space-2xl">
            <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep">{{ $s['sp_quality_eyebrow'] }}</span>
            <h2 class="mt-3 font-headline-lg text-headline-lg font-semibold text-text-primary">{{ $s['sp_quality_title'] }}</h2>
            <p class="mt-4 font-body-lg text-body-lg text-text-muted">{{ $s['sp_quality_text'] }}</p>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            @foreach (['accept' => ['sp_accept_title', 'sp_accept_result', 'verified', 'text-primary', 'bg-accent-emerald-soft'], 'reject' => ['sp_reject_title', 'sp_reject_result', 'block', 'text-error', 'bg-error-container/40']] as $type => [$titleKey, $footKey, $icon, $iconColor, $footBg])
                <div class="p-8 rounded-[2rem] bg-surface-clean border border-border-hairline">
                    <div class="flex items-center gap-3"><span class="material-symbols-outlined {{ $iconColor }}">{{ $icon }}</span><h3 class="font-headline-sm text-headline-sm text-text-primary">{{ $s[$titleKey] }}</h3></div>
                    <ul class="mt-7 flex flex-col gap-4">
                        @foreach (($items[$type] ?? []) as $row)
                            <li><span class="block font-body-md text-body-md font-semibold text-text-primary">{{ $row->title }}</span><span class="block mt-1 font-body-sm text-body-sm text-text-muted">{{ $row->body }}</span></li>
                        @endforeach
                    </ul>
                    <div class="mt-7 px-4 py-3 rounded-xl {{ $footBg }} font-label-md text-label-md uppercase text-text-primary">{{ $s[$footKey] }}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if (($items['stage'] ?? collect())->isNotEmpty())
<section class="w-full py-space-3xl px-6 lg:px-12 bg-surface-clean">
    <div class="max-w-7xl mx-auto">
        <div class="max-w-3xl mb-space-2xl">
            <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep">{{ $s['sp_method_eyebrow'] }}</span>
            <h2 class="mt-3 font-headline-lg text-headline-lg font-semibold text-text-primary">{{ $s['sp_method_title'] }}</h2>
            <p class="mt-4 font-body-lg text-body-lg text-text-muted">{{ $s['sp_method_text'] }}</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ($items['stage'] as $stage)
                <article class="p-6 rounded-3xl bg-surface-ivory border border-border-hairline">
                    <span class="font-label-numeric text-label-numeric text-primary">STAGE {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="mt-10 font-headline-sm text-headline-sm text-text-primary">{{ $stage->title }}</h3>
                    <p class="mt-3 font-body-md text-body-md text-text-muted">{{ $stage->body }}</p>
                    @if ($stage->meta)<p class="mt-6 pt-4 border-t border-border-hairline font-body-sm text-body-sm font-semibold text-text-primary">{{ $stage->meta }}</p>@endif
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="w-full py-space-3xl px-6 lg:px-12 bg-surface-ivory">
    <div class="max-w-7xl mx-auto">
        <div class="max-w-2xl mb-space-2xl">
            <span class="font-label-md text-label-md uppercase tracking-widest text-accent-emerald-deep">{{ $s['sp_pricing_eyebrow'] }}</span>
            <h2 class="mt-3 font-headline-lg text-headline-lg font-semibold text-text-primary">{{ $s['sp_pricing_title'] }}</h2>
            <p class="mt-4 font-body-lg text-body-lg text-text-muted">{{ $s['sp_pricing_text'] }}</p>
        </div>
        @include('partials.pricing-cards')
    </div>
</section>

@if ($faqs->isNotEmpty())
<section class="w-full py-space-3xl px-6 lg:px-12 bg-surface-clean">
    <div class="max-w-4xl mx-auto">
        <h2 class="mb-space-xl font-headline-lg text-headline-lg font-semibold text-text-primary">{{ $s['sp_faq_title'] }}</h2>
        @include('partials.faq-list')
    </div>
</section>
@endif

<section id="contact" class="scroll-mt-24 px-4 sm:px-6 lg:px-12 pb-8">
    <div class="max-w-7xl mx-auto rounded-[2rem] bg-text-primary text-surface-clean p-8 sm:p-12 lg:p-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            <div class="lg:col-span-6">
                <span class="inline-flex px-3 py-1.5 rounded-full bg-on-surface-variant/40 text-primary-fixed font-label-md text-label-md uppercase tracking-wider">{{ $s['contact_badge'] }}</span>
                <h2 class="mt-7 font-display text-display-mobile sm:text-display font-semibold tracking-tight">{{ $s['contact_title'] }}</h2>
                <p class="mt-6 max-w-xl font-body-lg text-body-lg text-surface-variant">{{ $s['contact_text'] }}</p>
                <div class="mt-8 flex flex-col gap-3">
                    @foreach (['contact_check_1', 'contact_check_2', 'contact_check_3'] as $key)
                        @if ($s[$key])<span class="flex items-center gap-2 font-body-sm text-body-sm text-surface-variant"><span class="material-symbols-outlined text-primary-fixed text-[18px]">verified</span>{{ $s[$key] }}</span>@endif
                    @endforeach
                </div>
            </div>
            <div class="lg:col-span-6 bg-surface-clean text-text-primary p-6 sm:p-8 rounded-[1.5rem]">
                <h3 class="font-headline-sm text-headline-sm">{{ $s['form_title'] }}</h3>
                <p class="mt-2 mb-6 font-body-sm text-body-sm text-secondary">{{ $s['form_subtitle'] }}</p>
                @if (session('quote_sent'))<div class="mb-5 p-4 rounded-xl bg-accent-emerald-soft text-accent-emerald-deep font-body-sm text-body-sm">{{ $s['form_success'] }}</div>@endif
                <form method="POST" action="{{ route('quote') }}" class="flex flex-col gap-4">
                    @csrf
                    <div class="hidden" aria-hidden="true"><label>Company <input type="text" name="company" tabindex="-1" autocomplete="off"></label></div>
                    @foreach ([['website','Your Website URL','url','https://example.com'],['email','Work Email','email','name@company.com']] as [$key,$label,$type,$placeholder])
                        <div>
                            <label class="block font-label-md text-label-md uppercase text-secondary mb-1" for="f-{{ $key }}">{{ $label }}</label>
                            <input id="f-{{ $key }}" name="{{ $key }}" type="{{ $type }}" required value="{{ old($key) }}" placeholder="{{ $placeholder }}" class="w-full px-4 py-3 rounded-xl bg-surface-ivory border border-border-subtle focus:outline-none focus:border-primary">
                            @error($key)<p class="mt-1 text-error font-body-sm text-body-sm">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                    <div>
                        <label class="block font-label-md text-label-md uppercase text-secondary mb-1" for="f-service">Target Service Focus</label>
                        <select id="f-service" name="service" class="w-full px-4 py-3 rounded-xl bg-surface-ivory border border-border-subtle">
                            <option>Full Monthly Retainer (Blended)</option>
                            @foreach ($allServices as $opt)<option @selected(old('service') === $opt->title)>{{ $opt->title }}</option>@endforeach
                        </select>
                    </div>
                    @php($chosenPackage = old('package', request('package')))
                    <div>
                        <label class="block font-label-md text-label-md uppercase text-secondary mb-1" for="f-package">Package</label>
                        <select id="f-package" name="package" class="w-full px-4 py-3 rounded-xl bg-surface-ivory border border-border-subtle">
                            <option value="">Not sure yet, recommend one</option>
                            @foreach ($packages as $pkg)<option value="{{ $pkg->name }}" @selected($chosenPackage === $pkg->name)>{{ $pkg->name }} ({{ $pkg->price }} {{ $pkg->period }})</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-label-md text-label-md uppercase text-secondary mb-1" for="f-message">Anything we should know? <span class="normal-case">(optional)</span></label>
                        <textarea id="f-message" name="message" rows="3" class="w-full px-4 py-3 rounded-xl bg-surface-ivory border border-border-subtle">{{ old('message') }}</textarea>
                    </div>
                    <button type="submit" class="mt-2 w-full py-3.5 rounded-full bg-text-primary text-surface-clean font-body-sm text-body-sm font-semibold hover:bg-primary">{{ $s['form_button'] }}</button>
                </form>
                <p class="mt-4 text-center font-body-sm text-body-sm text-secondary">{{ $s['form_note'] }}</p>
            </div>
        </div>
    </div>
</section>
@endsection
