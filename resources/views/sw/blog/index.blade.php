@extends('layouts.sw')

@if ($active || $posts->currentPage() > 1)
    @section('title', $pageTitle . ' | StocksWitty')
@else
    @section('title', 'Unlisted Shares Blog — Honest Guides & Tax Explainers | StocksWitty')
@endif
@section('description', $active
    ? 'StocksWitty guides on ' . $active->name . ' for unlisted and pre-IPO shares in India — plain English, no sales pitch.'
    : 'Plain-English guides on unlisted and pre-IPO shares in India: what they are, how to buy and sell them, how they are taxed, and what the risks really are.')
@section('canonical', $canonical)

@section('content')
<div class="min-h-screen bg-background">
    <div class="pt-16">
        <x-sw.breadcrumb :items="[['label' => 'Home', 'href' => '/'], ['label' => 'Blog']]" />
    </div>

    <main>
        <x-sw.page-hero eyebrow="StocksWitty research" title="Unlisted shares, explained — honestly."
                        subtitle="No jargon walls, no sales pitch dressed up as research. Just what we'd tell a friend before they wired money for pre-IPO shares." />

        <x-sw.swap-listing id="posts" status="Guides updated">
            @include('sw.blog.partials.listing')
        </x-sw.swap-listing>
    </main>
</div>
@endsection
