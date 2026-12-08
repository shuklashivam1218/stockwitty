<?php

namespace App\Http\Controllers;

use App\Helpers\ImageUpload;
use App\Http\Controllers\Concerns\ChoosesSlugs;
use App\Http\Controllers\Concerns\EditsArticles;
use App\Models\BlogPost;
use App\Models\NewsArticle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Admin CRUD for news stories (/news/{slug}/). Same privilege as the blog
 * (author or reviewer, both may write and publish); publishing, trash,
 * images, the edit lock and the slug history are shared with the blog.
 */
class NewsArticlesController extends Controller
{
    use ChoosesSlugs;
    use EditsArticles;

    public function index(Request $request)
    {
        $status   = $request->query('status', '');
        $search   = trim((string) $request->query('search', ''));
        $category = (string) $request->query('category', '');
        $category = array_key_exists($category, NewsArticle::categories()) ? $category : '';

        $query = NewsArticle::query()->with('author')->orderByDesc('updated_at');

        if ($status === 'trash') {
            $query->onlyTrashed();
        } elseif (in_array($status, NewsArticle::STATUSES, true)) {
            $query->where('status', $status);
        }

        if ($category !== '') {
            $query->inCategory($category);
        }

        if ($search !== '') {
            $query->where('title', 'like', '%' . $search . '%');
        }

        $stories    = $query->paginate(20)->withQueryString();
        $categories = NewsArticle::categories();

        return view('admin.news.index', compact('stories', 'status', 'search', 'category', 'categories'));
    }

    public function create()
    {
        return view('admin.news.form', $this->formData(new NewsArticle()));
    }

    public function store(Request $request)
    {
        $data = $this->validateStory($request);

        $chosen             = $this->requestedSlug($request);
        $data['slug']       = $chosen ?? NewsArticle::uniqueSlug($data['title']);
        $data['created_by'] = session('uid');
        $this->applyPublishState($data);

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $this->storeFeaturedImage($request);
        }

        $story = DB::transaction(function () use ($request, $data) {
            $story = NewsArticle::create($data);
            $story->unlistedStocks()->sync($request->input('stock_tickers', []));

            return $story;
        });

        return redirect()->route('admin.news.edit', $story->id)->with('success', 'Story created.');
    }

    public function edit(int $id)
    {
        $story = NewsArticle::findOrFail($id);

        return view('admin.news.form', ['lockedBy' => $this->openForEditing($story)] + $this->formData($story));
    }

    public function update(Request $request, int $id)
    {
        $story = NewsArticle::findOrFail($id);

        // Enforced here too, not just via the disabled form — a client can replay the POST.
        if ($this->isLockedByOther($story, session('uid'))) {
            $lock = $this->lockInfo($story);
            return redirect()->route('admin.news.edit', $story->id)
                ->with('lock_error', "{$lock['name']} is currently editing this story (started {$lock['since']}). Your changes were not saved.");
        }

        $data = $this->validateStory($request, $story);
        $this->applyPublishState($data, $story);

        // The URL only changes through its own field. Checked before any
        // upload so a refused slug doesn't leave an orphaned image behind.
        $newSlug = $this->requestedSlug($request, $story);
        $newSlug = $newSlug !== $story->slug ? $newSlug : null;

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $this->storeFeaturedImage($request);
            ImageUpload::delete($story->featured_image);
        }

        DB::transaction(function () use ($request, $story, $data, $newSlug) {
            if ($newSlug) {
                $data['slug'] = $newSlug;
                $story->rememberOldSlug($newSlug);
            }

            $story->update($data);
            $story->unlistedStocks()->sync($request->input('stock_tickers', []));
        });

        return redirect()->route('admin.news.edit', $story->id)->with('success', 'Story updated.');
    }

    protected function findArticle(int $id, bool $trashed = false): Model
    {
        return ($trashed ? NewsArticle::onlyTrashed() : NewsArticle::query())->findOrFail($id);
    }

    protected function imageFolder(): string
    {
        return 'news';
    }

    protected function slugModel(): string
    {
        return NewsArticle::class;
    }

    protected function publishChecks(): array
    {
        return [
            'summary'          => 'summary',
            'content'          => 'content',
            'category'         => 'category',
            'meta_title'       => 'meta title',
            'meta_description' => 'meta description',
        ];
    }

    private function formData(NewsArticle $story): array
    {
        return [
            'story'          => $story,
            'categories'     => NewsArticle::categories(),
            // Related links point at blog posts (guides that explain the news).
            'otherPosts'     => BlogPost::query()
                ->orderByDesc('published_at')->orderBy('title')
                ->get(['id', 'title', 'status']),
            'selectedStocks' => $story->exists
                ? $story->unlistedStocks()->get(['unlisted_stocks.UL_STOCKS_FINCODE', 'unlisted_stocks.UL_STOCKS_COMPNAME'])
                : collect(),
            'lockedBy'       => null,
        ];
    }

    /** The shared article blocks plus what only news has. */
    private function validateStory(Request $request, ?NewsArticle $story = null): array
    {
        $this->normaliseBlocks($request);
        $request->merge([
            'watch_items' => array_values(array_filter(
                array_map('trim', preg_split('/\R/', (string) $request->input('watch_items_text', ''))),
                fn ($v) => $v !== ''
            )),
        ]);

        $publishing = $request->input('status') === NewsArticle::STATUS_PUBLISHED;

        $data = $request->validate($this->articleRules($publishing) + [
            'title'           => 'required|string|max:255',
            'category'        => [$publishing ? 'required' : 'nullable', Rule::in(array_keys(NewsArticle::categories()))],
            'status'          => ['required', Rule::in(NewsArticle::STATUSES)],
            'is_featured'     => 'nullable|boolean',
            'callout'         => 'nullable|string|max:120',
            'byline'          => 'nullable|string|max:100',
            'watch_items'     => 'nullable|array|max:' . config('news.max_watch_items'),
            'watch_items.*'   => 'string|max:300',
            'stock_tickers'   => 'nullable|array',
            'stock_tickers.*' => 'exists:unlisted_stocks,UL_STOCKS_FINCODE',
        ], $this->articleMessages() + [
            'category.required' => 'Pick a category before publishing.',
        ]);

        unset($data['stock_tickers']);
        $data = $this->cleanArticle($data);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['callout']     = $this->plain($data['callout'] ?? null);
        $data['byline']      = $this->plain($data['byline'] ?? null);
        $data['watch_items'] = $this->plainList($data['watch_items'] ?? []);

        return $data;
    }
}
