{{-- One news story, laid out like a blog post (see Sw\NewsController). --}}
@extends('layouts.sw')

@section('title', $metaTitle)
@section('description', $metaDesc)
@if ($post->meta_keywords)
    @section('keywords', $post->meta_keywords)
@endif

@section('content')
<x-sw.blog-post
    :post="$post"
    :crumbs="$crumbs"
    :chips="$chips"
    :authorLine="$authorLine"
    :author="$author"
    :dateLabel="$dateLabel"
    :hero="$hero"
    :introParas="$introParas"
    :toc="$toc"
    :body="$body"
    :related="$related"
    :leadForm="$leadForm"
    :preview="$preview"
    schemaType="NewsArticle"
    :fallbackAuthor="$authorLine"
    shareLabel="Share this story"
    :heroText="$post->callout"
>
    <x-slot:afterBody>
        @if ($post->watch_items)
            <h2 id="watch" class="mt-14 scroll-mt-28 text-2xl font-bold text-foreground sm:text-3xl">What we'd wait to confirm</h2>
            <ul class="mt-5 space-y-3">
                @foreach ($post->watch_items as $item)
                    <li class="flex gap-3 text-base leading-relaxed text-muted-foreground">
                        <x-sw.icon name="check" class="mt-1 size-4 shrink-0 text-primary" />
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        @foreach ($stocks as $stock)
            <x-sw.reveal>
                <aside class="mt-10 rounded-2xl border border-border bg-green-50 p-6">
                    <p class="text-xs font-bold tracking-widest text-primary uppercase">Related</p>
                    <a href="{{ $stock['href'] }}" class="mt-2 inline-flex items-center gap-2 text-lg font-bold text-foreground hover:text-primary">
                        {{ $stock['name'] }} unlisted share price &amp; details <x-sw.icon name="arrow-right" class="size-4" />
                    </a>
                    @if ($stock['pages'])
                        <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
                            Also read:
                            @foreach ($stock['pages'] as $page)
                                <a href="{{ $page['href'] }}" class="font-semibold text-primary underline">{{ $stock['name'] }} {{ $page['label'] }}</a>
                            @endforeach
                        </p>
                    @endif
                </aside>
            </x-sw.reveal>
        @endforeach
    </x-slot:afterBody>
</x-sw.blog-post>
@endsection
