<div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter-desktop items-stretch">
    @foreach ($packages as $pkg)
        <div class="relative pt-3">
            @if ($pkg->is_featured && $pkg->badge)
                <div class="absolute z-10 right-6 top-0 bg-accent-emerald-deep text-surface-clean px-3 py-1 rounded-full font-label-md text-label-md uppercase tracking-wider font-bold whitespace-nowrap">{{ $pkg->badge }}</div>
            @endif
            <div data-aos="fade-up" data-aos-delay="{{ $loop->index * 90 }}" data-pointer-glow class="pricing-card card-motion h-full flex flex-col justify-between p-space-xl bg-surface-clean {{ $pkg->is_featured ? 'border-2 border-primary shadow-[0_18px_50px_rgba(0,108,73,.12)]' : 'border border-border-subtle' }} rounded-3xl">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <h3 class="font-headline-sm text-headline-sm font-semibold text-text-primary">{{ $pkg->name }}</h3>
                    @if ($pkg->tag)
                        <span class="px-2.5 py-1 rounded-full bg-surface-container text-text-primary font-label-md text-label-md">{{ $pkg->tag }}</span>
                    @endif
                </div>
                <div class="flex items-baseline gap-1 mb-space-md">
                    <span class="font-headline-lg text-headline-lg font-bold text-text-primary">{{ $pkg->price }}</span>
                    <span class="font-body-sm text-body-sm text-text-muted">{{ $pkg->period }}</span>
                </div>
                <p class="font-body-sm text-body-sm text-text-muted leading-relaxed mb-space-lg pb-space-md border-b border-border-hairline">{{ $pkg->description }}</p>
                <ul class="flex flex-col gap-3 font-body-sm text-body-sm text-text-primary mb-space-xl">
                    @foreach ($pkg->features ?? [] as $feature)
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-primary-container"></span>
                            <span>{{ $feature }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
                <a href="{{ route('services', ['package' => $pkg->name]) }}#contact"
                   class="w-full py-3 px-6 rounded-full text-center font-body-md text-body-sm font-semibold transition-colors {{ $pkg->is_featured ? 'bg-text-primary text-surface-clean hover:bg-primary' : 'border border-border-subtle bg-surface hover:bg-surface-container text-text-primary' }}">
                    {{ $pkg->cta_label }}
                </a>
            </div>
        </div>
    @endforeach
</div>
