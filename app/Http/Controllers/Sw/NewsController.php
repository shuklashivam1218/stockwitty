<?php

namespace App\Http\Controllers\Sw;

use App\Http\Controllers\Controller;
use App\Models\NewsArticle;
use App\Models\StockArticle;
use App\Support\ArticlePage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Public news pages, rendered from news_articles. There are two: the hub
 * (/news/, optionally ?category= and ?page=) and a story (/news/{slug}/).
 */
class NewsController extends Controller
{
    public const PER_PAGE = 9;

    private const DEFAULT_LEAD = [
        'heading' => 'Holding or eyeing a share in the news? Talk to a human.',
        'subtext' => 'Tell us what you are looking at. A StocksWitty specialist will call you back on a working day — nothing is bought or sold without your written confirmation.',
    ];

    /**
     * /news/ — the top story on the unfiltered first page, then PER_PAGE
     * cards per page. Like /blog/, the category filter is a query parameter
     * so it keeps working across pages, and in-page changes get only the
     * listing partial back.
     */
    public function index(Request $request)
    {
        // Only offer filters that would show something, in config order.
        $used       = NewsArticle::published()->distinct()->pluck('category')->filter()->all();
        $categories = array_intersect_key(NewsArticle::categories(), array_flip($used));

        $active = null;
        if ($request->filled('category')) {
            $active = (string) $request->query('category');
            abort_unless(array_key_exists($active, $categories), 404);
        }

        $base = NewsArticle::published()->when($active, fn ($q) => $q->inCategory($active));

        // The top story is always kept out of the grid, so paging is the
        // same whether or not its card is showing.
        $featured = $active ? null : (clone $base)->orderByDesc('is_featured')->orderByDesc('published_at')->first();

        $stories = (clone $base)
            ->when($featured, fn ($q) => $q->whereKeyNot($featured->id))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->fragment('stories');

        abort_if($stories->currentPage() > 1 && $stories->isEmpty(), 404);

        $page        = $stories->currentPage();
        $activeLabel = $active ? $categories[$active] : null;

        $data = [
            'categories'  => $categories,
            'active'      => $active,
            'activeLabel' => $activeLabel,
            'featured'    => $featured && $page === 1 ? self::card($featured) : null,
            'stories'     => $stories->through(fn ($s) => self::card($s)),
            'total'       => $stories->total() + ($featured ? 1 : 0),
            'pageTitle'   => trim(($activeLabel ? $activeLabel . ' News' : 'Pre-IPO, IPO & Unlisted Market News') . ($page > 1 ? " — Page {$page}" : '')),
            'canonical'   => rtrim(config('app.url'), '/') . '/news/' . (($q = http_build_query(array_filter([
                'category' => $active,
                'page'     => $page > 1 ? $page : null,
            ]))) ? '?' . $q : ''),
        ];

        $response = $request->ajax()
            ? response()->view('sw.news.partials.listing', $data)
            : response()->view('sw.news.index', $data);

        return $response->header('Vary', 'X-Requested-With');
    }

    public function show(string $slug)
    {
        $story = NewsArticle::published()->with('author')->where('slug', $slug)->first();

        if (!$story) {
            $moved = NewsArticle::movedFrom($slug);
            abort_unless($moved, 404);

            return redirect($moved->url(), 301);
        }

        return view('sw.news.show', $this->page($story));
    }

    /** Admin-only (privilege:author,reviewer) — any story, any status, never indexed. */
    public function preview(int $id)
    {
        $story = NewsArticle::withTrashed()->with('author')->findOrFail($id);

        return response()
            ->view('sw.news.show', ['preview' => true] + $this->page($story))
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** The shape a hub card renders. */
    public static function card(NewsArticle $s): array
    {
        return [
            'href'     => $s->url(),
            'title'    => $s->title,
            'category' => $s->categoryLabel() ?? 'News',
            'excerpt'  => $s->summary,
            'callout'  => $s->callout,
            'read'     => $s->readLabel(),
            'date'     => $s->published_at?->format('d M Y'),
            'image'    => $s->featured_image ? asset($s->featured_image) : null,
            'imageAlt' => $s->featured_image_alt ?: $s->title,
            'heroIcon' => $s->hero_icon,
        ];
    }

    private function page(NewsArticle $story): array
    {
        $category = $story->categoryLabel();
        $stocks   = $this->stockLinks($story);

        $data = ArticlePage::data(
            $story,
            crumbs: array_values(array_filter([
                ['label' => 'Home', 'href' => '/'],
                ['label' => 'News', 'href' => '/news/'],
                $category ? ['label' => $category, 'href' => '/news/?category=' . urlencode($story->category)] : null,
                ['label' => Str::limit($story->title, 48)],
            ])),
            chips: [$category],
            lead: self::DEFAULT_LEAD,
            tocAfter: $story->watch_items ? [['id' => 'watch', 'label' => "What we'd wait to confirm"]] : [],
        );

        // News carries a byline, not a personal author card: the story is
        // the newsroom's, whoever typed it into the CMS.
        return [
            'authorLine' => $story->bylineLabel(),
            'author'     => null,
            'stocks'     => $stocks,
        ] + $data;
    }

    /**
     * The active stocks a story is linked to, each with its company page and
     * whichever About / Thesis / WittyScore pages are published.
     */
    private function stockLinks(NewsArticle $story): array
    {
        $stocks = $story->unlistedStocks()->where('UL_STOCKS_STATUS', '1')->orderBy('UL_STOCKS_COMPNAME')->get();

        return $stocks->map(function ($stock) {
            $pages = $stock->articles()->published()->get()
                ->sortBy(fn ($a) => array_search($a->type, array_keys(StockArticle::TYPES)))
                ->map(fn ($a) => [
                    'label' => StockArticle::typeLabel($a->type),
                    'href'  => $a->setRelation('stock', $stock)->url(),
                ])->values()->all();

            return [
                'name'  => $stock->UL_STOCKS_COMPNAME,
                'href'  => '/unlisted-shares/' . $stock->UL_STOCKS_SLUG . '/',
                'pages' => $pages,
            ];
        })->all();
    }
}
