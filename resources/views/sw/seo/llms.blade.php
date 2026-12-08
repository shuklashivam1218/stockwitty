# StocksWitty

> StocksWitty is an investment platform for unlisted and pre-IPO shares in India — with honest research, transparent pricing and human support. Each company carries a WittyScore rating, a full profile and an investment thesis. StocksWitty is a distributor of unlisted shares, not a SEBI-registered investment adviser.

## Markdown for AI agents
Every page listed below is also available as clean Markdown: request the same path ending in `.md` (for example https://www.stockswitty.com/blog/tax-on-unlisted-shares.md, or https://www.stockswitty.com/index.md for the homepage), or send `Accept: text/markdown` to the page URL. The Markdown is generated from the live page, including current indicative prices.

## Core pages
- [Home](https://www.stockswitty.com/)
- [Unlisted Shares](https://www.stockswitty.com/unlisted-shares/): directory of unlisted & pre-IPO companies
- [WittyScore](https://www.stockswitty.com/wittyscore/): our 0–10 rating methodology (5 pillars)
- [Screener](https://www.stockswitty.com/screener/): filter unlisted companies
- [Compare](https://www.stockswitty.com/compare/): compare two unlisted shares
- [Calculators](https://www.stockswitty.com/calculators/): investment calculators
- [Why StocksWitty](https://www.stockswitty.com/why-witty/)
- [Contact](https://www.stockswitty.com/contact/): email, New Delhi office address, map and business hours

## Unlisted company research ({{ $companies->count() }} companies, each with live price; About, Thesis and WittyScore pages listed where published)
@foreach ($companies as $company)
- [{{ $company->UL_STOCKS_COMPNAME }}](https://www.stockswitty.com/unlisted-shares/{{ $company->UL_STOCKS_SLUG }}/)@foreach ($stockPages->get($company->UL_STOCKS_FINCODE, collect())->sortBy(fn ($p) => array_search($p->type, array_keys(\App\Models\StockArticle::TYPES))) as $page) · [{{ \App\Models\StockArticle::typeLabel($page->type) }}](https://www.stockswitty.com{{ $page->url() }})@endforeach

@endforeach

## Products
- [Listed stocks](https://www.stockswitty.com/listed/)
- [Mutual funds](https://www.stockswitty.com/mutual-funds/)
- [PMS](https://www.stockswitty.com/pms/)
- [Fixed deposits](https://www.stockswitty.com/fixed-deposits/)
- [Digital gold](https://www.stockswitty.com/digital-gold/) · [Digital silver](https://www.stockswitty.com/digital-silver/)
- [ETFs](https://www.stockswitty.com/etf/)

## Learn
- [Blog](https://www.stockswitty.com/blog/): guides on unlisted shares, tax & investing
@foreach ($posts as $p)
- [{!! $p['title'] !!}]({{ $p['url'] }})
@endforeach
- [News](https://www.stockswitty.com/news/): IPO, unlisted & startup-funding updates{{ $stories->isNotEmpty() ? ' (latest ' . $stories->count() . ')' : '' }}
@foreach ($stories as $s)
- [{!! $s['title'] !!}]({{ $s['url'] }})
@endforeach
- [Case Studies](https://www.stockswitty.com/case-studies/): honest investor journeys

## How buying works
Complete KYC (PAN, CML copy, cancelled cheque, Aadhaar), pay only into a verified company account (never a personal one), and receive shares in your own CDSL/NSDL demat — usually the same day, with independent ISIN verification.

## Important
Unlisted shares are illiquid and high-risk, with no guarantee of any IPO, listing or exit. All content is information only, not investment advice. StocksWitty is a distributor of unlisted shares, not a SEBI-registered investment adviser.
