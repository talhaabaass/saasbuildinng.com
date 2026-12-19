<footer class="w-full bg-inverse-surface text-inverse-on-surface border-t border-border-subtle">
    <div class="max-w-7xl mx-auto px-6 lg:px-12 pt-space-3xl pb-space-2xl">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-gutter-desktop">
            <div class="lg:col-span-5 flex flex-col gap-space-md pr-0 lg:pr-space-xl">
                <div class="flex items-center gap-3">
                    @if ($s['logo_url'])
                        <img alt="{{ $s['site_name'] }} logo" class="h-8 w-auto object-contain brightness-0 invert" src="{{ $s['logo_url'] }}">
                    @endif
                    <span class="font-headline-sm text-headline-sm font-semibold tracking-tight text-surface-clean">{{ $s['site_name'] }}</span>
                </div>
                <p class="font-body-md text-body-md text-surface-variant max-w-md leading-relaxed">{{ $s['footer_text'] }}</p>
                <div class="mt-space-sm flex items-center gap-space-xs">
                    <span class="material-symbols-outlined text-primary-fixed text-[18px]">verified</span>
                    <span class="font-label-md text-label-md uppercase tracking-wider text-surface-variant">{{ $s['footer_badge'] }}</span>
                </div>
                @include('partials.social-links')
            </div>

            <div class="lg:col-span-2 flex flex-col gap-space-md">
                <span class="font-label-md text-label-md uppercase tracking-widest text-surface-variant">Company</span>
                <ul class="flex flex-col gap-space-sm font-body-md text-body-md">
                    <li class="list-none"><a class="text-inverse-on-surface hover:text-primary-fixed transition-colors" href="{{ route('about') }}">About</a></li>
                    <li class="list-none"><a class="text-inverse-on-surface hover:text-primary-fixed transition-colors" href="{{ route('services') }}">Services</a></li>
                    <li class="list-none"><a class="text-inverse-on-surface hover:text-primary-fixed transition-colors" href="{{ route('insights') }}">Insights</a></li>
                    <li class="list-none"><a class="text-inverse-on-surface hover:text-primary-fixed transition-colors" href="{{ route('home') }}#faq">FAQ</a></li>
                    <li class="list-none"><a class="text-inverse-on-surface hover:text-primary-fixed transition-colors" href="{{ route('privacy') }}">Privacy Policy</a></li>
                    <li class="list-none"><a class="text-inverse-on-surface hover:text-primary-fixed transition-colors" href="{{ route('terms') }}">Terms & Conditions</a></li>
                </ul>
            </div>

            <div class="lg:col-span-2 flex flex-col gap-space-md">
                <span class="font-label-md text-label-md uppercase tracking-widest text-surface-variant">Explore</span>
                <ul class="flex flex-col gap-space-sm font-body-md text-body-md">
                    <li class="list-none"><a class="text-inverse-on-surface hover:text-primary-fixed transition-colors" href="{{ route('home') }}#pricing">Pricing</a></li>
                    <li class="list-none"><a class="text-inverse-on-surface hover:text-primary-fixed transition-colors" href="{{ route('services') }}#contact">Contact</a></li>
                    <li class="list-none"><a class="text-inverse-on-surface hover:text-primary-fixed transition-colors" href="{{ route('sitemap') }}">Sitemap</a></li>
                </ul>
            </div>

            <div class="lg:col-span-3 flex flex-col gap-space-md">
                <span class="font-label-md text-label-md uppercase tracking-widest text-surface-variant">Contact</span>
                <div class="flex flex-col gap-space-sm font-body-md text-body-md text-inverse-on-surface">
                    @if ($s['contact_email'])<a class="hover:text-primary-fixed transition-colors" href="mailto:{{ $s['contact_email'] }}">{{ $s['contact_email'] }}</a>@endif
                    @if ($s['contact_phone'])<a class="hover:text-primary-fixed transition-colors" href="tel:{{ preg_replace('/[^+\d]/', '', $s['contact_phone']) }}">{{ $s['contact_phone'] }}</a>@endif
                    @if ($s['contact_hours'])<span class="text-surface-variant">{{ $s['contact_hours'] }}</span>@endif
                </div>
            </div>
        </div>

        <div class="mt-space-2xl pt-space-lg border-t border-surface-variant/20 flex flex-col md:flex-row items-center justify-between gap-space-md">
            <p class="font-body-sm text-body-sm text-surface-variant">{{ $s['copyright'] }}</p>
            <div class="flex items-center gap-space-lg font-body-sm text-body-sm text-surface-variant">
                <span class="inline-flex items-center gap-1.5"><span class="inline-block w-1.5 h-1.5 rounded-full bg-primary-container"></span>{{ $s['footer_status'] }}</span>
                <span>{{ $s['footer_iso'] }}</span>
            </div>
        </div>
    </div>
</footer>
