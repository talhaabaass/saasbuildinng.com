<div class="flex flex-col divide-y divide-border-subtle border-t border-border-subtle">
    @foreach ($faqs as $faq)
        <details class="faq-item group py-space-md" @if($loop->first) open @endif>
            <summary class="flex justify-between items-center cursor-pointer list-none focus:outline-none">
                <h4 class="font-headline-sm text-headline-sm font-semibold text-text-primary pr-6">{{ $faq->question }}</h4>
                <span class="text-primary font-bold text-headline-sm transition-transform group-open:rotate-45">+</span>
            </summary>
            <div class="faq-answer pt-space-sm text-text-muted font-body-md text-body-md leading-relaxed">{{ $faq->answer }}</div>
        </details>
    @endforeach
</div>
