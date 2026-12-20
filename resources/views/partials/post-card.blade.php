<article data-aos="fade-up" data-aos-delay="{{ ($loop->index ?? 0) * 70 }}" class="blog-card card-motion flex flex-col items-start p-5 rounded-3xl border border-border-hairline bg-surface-clean">
    @if ($post->cover_image)
        <a href="{{ $post->url }}" class="block w-full mb-5 overflow-hidden bg-surface-container aspect-[16/9] rounded-2xl">
            <img src="{{ $post->cover_image }}" alt="{{ $post->cover_alt ?: $post->title }}" class="w-full h-full object-cover object-center" loading="lazy">
        </a>
    @endif
    <time datetime="{{ $post->published_at?->toDateString() }}" class="font-label-md text-label-md text-text-muted mb-space-xs uppercase tracking-wider">{{ $post->published_at?->format('F j, Y') }}</time>
    <h3 class="font-headline-sm text-headline-sm font-semibold text-text-primary mb-2 hover:text-primary transition-colors"><a href="{{ $post->url }}">{{ $post->title }}</a></h3>
    <p class="font-body-md text-body-md text-text-muted leading-relaxed">{{ $post->excerpt }}</p>
</article>
