{{-- Social profile + email icons for the footer. Managed in Admin > Site settings > Social media & email. --}}
@php($socialLinks = \App\Support\Social::links($s))
@if ($socialLinks)
    <ul class="mt-space-sm flex flex-wrap items-center gap-space-sm" aria-label="Social media">
        @foreach ($socialLinks as $link)
            <li class="list-none">
                <a href="{{ $link['url'] }}" @if ($link['external']) target="_blank" rel="noopener noreferrer" @endif
                   aria-label="{{ $link['label'] }}" title="{{ $link['label'] }}"
                   class="{{ $link['key'] === 'email' ? 'h-9 px-3 gap-2 rounded-full' : 'w-9 h-9 rounded-full' }} flex items-center justify-center border border-surface-variant/30 text-surface-variant hover:text-primary-fixed hover:border-primary-fixed transition-colors">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $link['icon'] !!}</svg>
                    @if ($link['key'] === 'email')
                        <span class="font-body-sm text-body-sm break-all">{{ substr($link['url'], 7) }}</span>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
@endif
