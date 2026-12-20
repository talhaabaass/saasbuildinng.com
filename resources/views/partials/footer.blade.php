<footer class="w-full bg-inverse-surface text-inverse-on-surface">
    <div class="max-w-7xl mx-auto px-6 lg:px-12 pt-space-3xl pb-space-xl">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10 lg:gap-8">
            <div class="lg:col-span-5">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3 mb-5">
                    @if ($s['logo_url'])
                        <img alt="{{ $s['site_name'] }} logo" class="h-8 w-auto object-contain brightness-0 invert" src="{{ $s['logo_url'] }}">
                    @endif
                    <span class="font-headline-sm text-headline-sm font-semibold text-surface-clean">{{ $s['site_name'] }}</span>
                </a>
                <p class="font-body-md text-body-md text-surface-variant max-w-md leading-relaxed">{{ $s['footer_text'] }}</p>
                <div class="mt-6">@include('partials.social-links')</div>
            </div>

            <div class="lg:col-span-2">
                <span class="font-label-md text-label-md uppercase tracking-widest text-surface-variant">Explore</span>
                <ul class="mt-5 flex flex-col gap-3 font-body-sm text-body-sm">
                    <li><a class="hover:text-primary-fixed" href="{{ route('about') }}">About</a></li>
                    <li><a class="hover:text-primary-fixed" href="{{ route('services') }}">Services</a></li>
                    <li><a class="hover:text-primary-fixed" href="{{ route('insights') }}">Insights</a></li>
                    <li><a class="hover:text-primary-fixed" href="{{ route('home') }}#pricing">Pricing</a></li>
                </ul>
            </div>

            <div class="lg:col-span-2">
                <span class="font-label-md text-label-md uppercase tracking-widest text-surface-variant">Legal</span>
                <ul class="mt-5 flex flex-col gap-3 font-body-sm text-body-sm">
                    <li><a class="hover:text-primary-fixed" href="{{ route('privacy') }}">Privacy Policy</a></li>
                    <li><a class="hover:text-primary-fixed" href="{{ route('terms') }}">Terms & Conditions</a></li>
                    <li><a class="hover:text-primary-fixed" href="{{ route('sitemap') }}">Sitemap</a></li>
                </ul>
            </div>

            <div class="lg:col-span-3">
                <span class="font-label-md text-label-md uppercase tracking-widest text-surface-variant">Contact</span>
                <div class="mt-5 flex flex-col gap-3 font-body-sm text-body-sm">
                    @if ($s['contact_email'])<a class="hover:text-primary-fixed" href="mailto:{{ $s['contact_email'] }}">{{ $s['contact_email'] }}</a>@endif
                    @if ($s['contact_phone'])<a class="hover:text-primary-fixed" href="tel:{{ preg_replace('/[^+\d]/', '', $s['contact_phone']) }}">{{ $s['contact_phone'] }}</a>@endif
                    @if ($s['contact_hours'])<span class="text-surface-variant">{{ $s['contact_hours'] }}</span>@endif
                </div>
            </div>
        </div>

        <div class="mt-space-2xl pt-6 border-t border-surface-variant/20 flex flex-col md:flex-row items-center justify-between gap-3 font-body-sm text-body-sm text-surface-variant">
            <p>{{ $s['copyright'] }}</p>
            <div class="flex items-center gap-5">
                <span class="inline-flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-primary-container"></span>{{ $s['footer_status'] }}</span>
                <span>{{ $s['footer_iso'] }}</span>
            </div>
        </div>
    </div>
</footer>
