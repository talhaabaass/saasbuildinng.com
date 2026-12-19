@php
    $nav = [
        ['About', route('about'), request()->routeIs('about')],
        ['Services', route('services'), request()->routeIs('services')],
        ['Pricing', route('home').'#pricing', false],
        ['Insights', route('insights'), request()->routeIs('insights', 'post')],
        ['FAQ', route('home').'#faq', false],
        ['Contact', route('services').'#contact', false],
    ];
@endphp
<header class="fixed top-0 left-0 right-0 z-50 bg-surface-clean/95 backdrop-blur-md border-b border-border-hairline">
    <div class="h-20 max-w-7xl mx-auto px-6 lg:px-12 flex items-center justify-between gap-8">
        <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0">
            @if ($s['logo_url'])
                <img alt="{{ $s['site_name'] }} logo" class="h-8 w-auto object-contain" src="{{ $s['logo_url'] }}">
            @endif
            <span class="font-headline-sm text-headline-sm font-semibold tracking-tight text-text-primary">{{ $s['site_name'] }}</span>
        </a>

        <nav class="hidden lg:flex items-center gap-8">
            @foreach ($nav as [$label, $href, $active])
                <a href="{{ $href }}" @if($active) aria-current="page" @endif
                   class="transition-colors {{ $active ? 'text-text-primary font-semibold' : 'text-on-surface-variant hover:text-text-primary font-body-md text-body-md' }}">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-4 shrink-0">
            <a class="hidden sm:inline-flex items-center justify-center bg-text-primary text-surface-clean px-6 py-2.5 rounded-full font-body-md text-body-sm font-medium hover:bg-on-surface-variant transition-colors"
               href="{{ route('services') }}#contact">Get a quote</a>
            <a href="{{ route('admin.login') }}" title="Admin login" class="w-8 h-8 rounded-full bg-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-on-primary text-[18px]">person</span>
            </a>
            <button type="button" class="lg:hidden w-9 h-9 flex items-center justify-center border border-border-subtle" aria-label="Menu"
                    onclick="document.getElementById('mobile-nav').classList.toggle('hidden')">
                <span class="material-symbols-outlined">menu</span>
            </button>
        </div>
    </div>
    <nav id="mobile-nav" class="hidden lg:hidden border-t border-border-hairline bg-surface-clean px-6 py-4 flex flex-col gap-3">
        @foreach ($nav as [$label, $href, $active])
            <a href="{{ $href }}" class="{{ $active ? 'text-text-primary font-semibold' : 'text-on-surface-variant' }}">{{ $label }}</a>
        @endforeach
        <a href="{{ route('services') }}#contact" class="inline-flex justify-center bg-text-primary text-surface-clean px-6 py-2.5 rounded-full text-body-sm font-medium">Get a quote</a>
    </nav>
</header>
