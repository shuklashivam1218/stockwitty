@extends('layouts.sw')

@if ($active || $stories->currentPage() > 1)
    @section('title', $pageTitle . ' | StocksWitty')
@else
    @section('title', 'Pre-IPO, IPO & Unlisted Market News | StocksWitty')
@endif
@section('description', $activeLabel
    ? $activeLabel . " news that moves unlisted and pre-IPO prices in India, with StocksWitty's honest take on what changed and what to wait for."
    : "News that moves unlisted and pre-IPO prices in India — SEBI approvals, DRHP filings, startup funding rounds and mutual fund flows, with StocksWitty's honest take.")
@section('canonical', $canonical)

@section('content')
<div class="min-h-screen bg-background">
    <div class="pt-16">
        <x-sw.breadcrumb :items="[['label' => 'Home', 'href' => '/'], ['label' => 'News']]" />
    </div>

    <main>
        <x-sw.page-hero eyebrow="Market news" title="Pre-IPO, IPO &amp; unlisted market news."
                        subtitle="What actually changed today, why it matters for the price you're being quoted, and what we'd wait to confirm." />

        <x-sw.swap-listing id="stories" status="Stories updated">
            @include('sw.news.partials.listing')
        </x-sw.swap-listing>
    </main>
</div>
@endsection
