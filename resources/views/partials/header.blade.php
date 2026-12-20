@php
    $nav = [
        ['About', route('about'), request()->routeIs('about')],
        ['Services', route('services'), request()->routeIs('services')],
        ['Pricing', route('home').'#pricing', false],
        ['Insights', route('insights'), request()->routeIs('insights', 'post')],
        ['FAQ', route('home').'#faq', false],
    ];
@endphp
<header class="fixed top-0 inset-x-0 z-50 px-4 sm:px-6 pt-3">
    <div class="max-w-7xl mx-auto h-16 px-4 sm:px-5 flex items-center justify-between gap-4 bg-surface-clean/95 backdrop-blur-xl border border-border-hairline shadow-[0_8px_30px_rgba(18,23,20,.08)] rounded-full">
        <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0" aria-label="{{ $s['site_name'] }} home">
            @if ($s['logo_url'])
                <img alt="{{ $s['site_name'] }} logo" class="h-8 w-auto object-contain" src="{{ $s['logo_url'] }}">
            @endif
            <span class="font-headline-sm text-headline-sm font-semibold tracking-tight text-text-primary">{{ $s['site_name'] }}</span>
        </a>

        <nav class="hidden lg:flex items-center gap-1" aria-label="Primary navigation">
            @foreach ($nav as [$label, $href, $active])
                <a href="{{ $href }}" @if($active) aria-current="page" @endif
                   class="px-3 py-2 rounded-full transition-colors font-body-sm text-body-sm {{ $active ? 'bg-accent-emerald-soft text-accent-emerald-deep font-semibold' : 'text-on-surface-variant hover:bg-surface-container-low hover:text-text-primary' }}">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2">
            <a class="hidden sm:inline-flex items-center justify-center bg-text-primary text-surface-clean px-5 py-2.5 rounded-full font-body-sm text-body-sm font-semibold hover:bg-primary transition-colors"
               href="{{ route('services') }}#contact">Get a quote</a>
            <a href="{{ route('admin.login') }}" title="Admin login" class="hidden sm:flex w-10 h-10 rounded-full border border-border-subtle items-center justify-center text-text-primary hover:bg-surface-container-low">
                <span class="material-symbols-outlined text-[20px]">person</span>
            </a>
            <button type="button" class="lg:hidden w-10 h-10 flex items-center justify-center rounded-full border border-border-subtle" aria-label="Open menu"
                    onclick="document.getElementById('mobile-nav').classList.toggle('hidden')">
                <span class="material-symbols-outlined">menu</span>
            </button>
        </div>
    </div>
    <nav id="mobile-nav" class="hidden lg:hidden max-w-7xl mx-auto mt-2 p-4 rounded-2xl border border-border-hairline bg-surface-clean shadow-lg flex flex-col gap-1">
        @foreach ($nav as [$label, $href, $active])
            <a href="{{ $href }}" class="px-4 py-3 rounded-xl {{ $active ? 'bg-accent-emerald-soft text-accent-emerald-deep font-semibold' : 'text-on-surface-variant hover:bg-surface-container-low' }}">{{ $label }}</a>
        @endforeach
        <a href="{{ route('services') }}#contact" class="mt-2 inline-flex justify-center bg-text-primary text-surface-clean px-5 py-3 rounded-full font-body-sm text-body-sm font-semibold">Get a quote</a>
    </nav>
</header>
