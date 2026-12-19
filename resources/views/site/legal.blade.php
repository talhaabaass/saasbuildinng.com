@extends('layouts.site')

@section('content')
<article class="w-full bg-surface-clean py-space-3xl px-6 lg:px-12 border-b border-border-hairline">
    <div class="max-w-3xl mx-auto">
        <nav class="font-body-sm text-body-sm text-text-muted mb-space-lg" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-primary">Home</a>
            <span class="mx-1">/</span>
            <span>{{ $page->title }}</span>
        </nav>
        <h1 class="font-display text-display font-semibold text-text-primary tracking-tight leading-[1.1] mb-space-xl">{{ $page->title }}</h1>
        <div class="prose-post font-body-lg text-body-lg text-on-surface leading-relaxed">
            {!! $page->content !!}
        </div>
        @if ($s['contact_email'])
            <p class="mt-space-xl font-body-md text-body-md text-text-muted">
                Questions? Contact us at
                <a class="text-primary hover:underline" href="mailto:{{ $s['contact_email'] }}">{{ $s['contact_email'] }}</a>.
            </p>
        @endif
    </div>
</article>
@endsection
