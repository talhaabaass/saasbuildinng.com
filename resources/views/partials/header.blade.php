
@php
    $nav = [
        ['About', route('about'), request()->routeIs('about')],
        ['Services', route('services'), request()->routeIs('services')],
        ['Pricing', route('home').'#pricing', false],
        ['Blogs', route('insights'), request()->routeIs('insights', 'post')],
        ['FAQ', route('home').'#faq', false],
    ];
@endphp

<header class="fixed top-0 inset-x-0 z-50 px-4 sm:px-6 pt-3">
    <div class="max-w-7xl mx-auto h-16 sm:h-[76px] px-4 sm:px-5 grid grid-cols-12 items-center gap-2 sm:gap-4 bg-surface-clean/95 backdrop-blur-xl border border-border-hairline shadow-[0_8px_30px_rgba(18,23,20,.08)] rounded-full">

        {{-- Logo --}}
        <a href="{{ route('home') }}"
           class="col-span-7 sm:col-span-5 lg:col-span-3 flex items-center shrink-0"
           aria-label="{{ $s['site_name'] }} home">

            @if ($s['logo_url'])
                <img
                    alt="{{ $s['site_name'] }} logo"
                    class="h-14 sm:h-[68px] w-auto max-w-[240px] object-contain"
                    src="{{ $s['logo_url'] }}"
                >
            @endif

        </a>

        {{-- Desktop Navigation --}}
        <nav class="hidden lg:flex lg:col-span-6 justify-center items-center gap-1"
             aria-label="Primary navigation">

            @foreach ($nav as [$label, $href, $active])
                <a href="{{ $href }}"
                   @if($active) aria-current="page" @endif
                   class="px-3 py-2 rounded-full transition-colors font-body-md text-body-md {{ $active ? 'bg-accent-emerald-soft text-accent-emerald-deep font-semibold' : 'text-on-surface-variant hover:bg-surface-container-low hover:text-text-primary' }}">
                    {{ $label }}
                </a>
            @endforeach

        </nav>

        {{-- Header Actions --}}
        <div class="col-span-5 sm:col-span-7 lg:col-span-3 flex justify-end items-center gap-2 shrink-0">

            <a class="hidden sm:inline-flex items-center justify-center bg-text-primary text-surface-clean px-5 py-2.5 rounded-full font-body-sm text-body-sm font-semibold hover:bg-primary transition-colors"
               href="{{ route('services') }}#contact">
                Get a quote
            </a>

            {{-- Mobile Menu Button --}}
            <button type="button"
                    id="mobile-menu-toggle"
                    class="lg:hidden w-10 h-10 flex items-center justify-center rounded-full border border-border-subtle hover:bg-surface-container-low transition-colors"
                    aria-label="Open menu"
                    aria-controls="mobile-nav"
                    aria-expanded="false">

                <span class="material-symbols-outlined">menu</span>

            </button>

        </div>
    </div>

    {{-- Mobile offcanvas navigation --}}
    <div id="mobile-menu-overlay"
         class="fixed inset-0 z-[55] bg-text-primary/55 backdrop-blur-sm lg:hidden"
         hidden></div>

    <aside id="mobile-nav"
           class="fixed inset-y-0 right-0 z-[60] w-[min(86vw,340px)] max-w-full bg-surface-clean shadow-[-20px_0_60px_rgba(18,23,20,.18)] lg:hidden flex flex-col translate-x-full transition-transform duration-300 ease-out"
           aria-label="Mobile navigation"
           aria-hidden="true">
        <div class="h-20 px-5 flex items-center justify-between border-b border-border-hairline">
            <a href="{{ route('home') }}" class="flex items-center" aria-label="{{ $s['site_name'] }} home">
                @if ($s['logo_url'])
                    <img alt="{{ $s['site_name'] }} logo" class="h-12 w-auto max-w-[180px] object-contain" src="{{ $s['logo_url'] }}">
                @endif
            </a>
            <button id="mobile-menu-close" type="button" class="w-10 h-10 flex items-center justify-center rounded-full border border-border-subtle hover:bg-surface-container-low" aria-label="Close menu">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <nav class="p-5 flex flex-col gap-1" aria-label="Mobile navigation links">
            @foreach ($nav as [$label, $href, $active])
                <a href="{{ $href }}"
                   class="px-4 py-3.5 rounded-xl transition-colors font-body-md text-body-md {{ $active ? 'bg-accent-emerald-soft text-accent-emerald-deep font-semibold' : 'text-on-surface-variant hover:bg-surface-container-low' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="mt-auto p-5 border-t border-border-hairline">
            <a href="{{ route('services') }}#contact"
               class="w-full inline-flex justify-center bg-text-primary text-surface-clean px-5 py-3.5 rounded-full font-body-sm text-body-sm font-semibold hover:bg-primary transition-colors">
                Get a quote
            </a>
        </div>
    </aside>
</header>
