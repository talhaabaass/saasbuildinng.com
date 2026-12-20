@extends('layouts.site')

@section('content')
<article class="px-4 sm:px-6 lg:px-12 pt-6 pb-space-3xl">
    <div class="max-w-5xl mx-auto">
        <div class="rounded-[2rem] bg-text-primary text-surface-clean p-8 sm:p-12 lg:p-16">
            <nav class="font-body-sm text-body-sm text-surface-variant" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-primary-fixed">Home</a>
                <span class="mx-2">/</span>
                <span>{{ $page->title }}</span>
            </nav>
            <h1 class="mt-8 font-display text-display-mobile sm:text-display font-semibold tracking-tight">{{ $page->title }}</h1>
        </div>
        <div class="max-w-3xl mx-auto mt-space-2xl">
            <div class="prose-post font-body-lg text-body-lg text-on-surface leading-relaxed">{!! $page->content !!}</div>
            @if ($s['contact_email'])
                <p class="mt-space-xl p-6 rounded-2xl bg-accent-emerald-soft font-body-md text-body-md text-text-muted">
                    Questions? Contact us at <a class="text-primary font-semibold hover:underline" href="mailto:{{ $s['contact_email'] }}">{{ $s['contact_email'] }}</a>.
                </p>
            @endif
        </div>
    </div>
</article>
@endsection
