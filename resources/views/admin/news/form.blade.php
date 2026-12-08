@extends('layout.admin')

@section('title', ($story->exists ? 'Edit' : 'New') . ' Story | News | Admin | StocksWitty')

@section('content')
<div class="admin-main">

    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <h1 class="admin-page-title">{{ $story->exists ? 'Edit Story' : 'New Story' }}</h1>
        <a href="{{ route('admin.news.index') }}" class="cms-back-link"><i class="fa-solid fa-arrow-left"></i> Back to News</a>
    </div>

    @include('admin.articles.banners', ['noun' => 'story'])

    <fieldset id="postFieldset" @if($lockedBy) disabled @endif style="border:none;padding:0;margin:0;">
    <form id="postForm" method="POST"
          action="{{ $story->exists ? route('admin.news.update', $story->id) : route('admin.news.store') }}"
          enctype="multipart/form-data">
        @csrf
        @if($story->exists) @method('PUT') @endif

        <div class="cms-form-grid">

            {{-- Main column --}}
            <div class="admin-card cms-main-col">

                <div class="cms-field">
                    <label>Headline <span class="req">*</span></label>
                    <input type="text" name="title" id="titleInput" value="{{ old('title', $story->title) }}" required maxlength="255"
                           class="cms-input" placeholder="What happened, in one line">
                    @error('title') <div class="cms-error">{{ $message }}</div> @enderror
                </div>

                @include('admin.articles.slug-field', ['article' => $story, 'base' => 'news', 'noun' => 'story'])

                @include('admin.articles.main-fields', ['article' => $story, 'summaryHint' => 'One or two lines shown on the /news/ cards and in search results'])

                <div class="cms-field blog-section">
                    <label>What we'd wait to confirm</label>
                    <textarea name="watch_items_text" rows="4" class="cms-input"
                              placeholder="One item per line (up to {{ config('news.max_watch_items') }}), e.g. The DRHP itself — issue size, fresh issue versus offer for sale">{{ old('watch_items_text', implode("\n", $story->watch_items ?? [])) }}</textarea>
                    <p class="cms-field-hint">Shown as a list at the end of the story: the open questions readers should watch before acting.</p>
                    @error('watch_items') <div class="cms-error">{{ $message }}</div> @enderror
                    @error('watch_items.*') <div class="cms-error">{{ $message }}</div> @enderror
                </div>

            </div>

            {{-- Sidebar --}}
            <div class="cms-side-col">

                <div class="admin-card">
                    <div class="cms-side-title">
                        Publish
                        <span class="admin-badge" style="float:right;{{ $story->isPublished() ? 'background:#e8f5e9;color:#2e7d32;' : 'background:#fff3e0;color:#e65100;' }}">
                            {{ $story->isPublished() ? 'Live' : 'Draft' }}
                        </span>
                    </div>
                    <div class="cms-field" style="margin-bottom:12px;">
                        <label style="display:flex;align-items:center;gap:8px;text-transform:none;font-size:13px;">
                            <input type="hidden" name="is_featured" value="0">
                            <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $story->is_featured))>
                            Top story on /news/
                        </label>
                        <p class="cms-field-hint">If several are ticked, the newest one leads the page.</p>
                    </div>
                    @include('admin.articles.publish-buttons', ['article' => $story, 'noun' => 'story'])
                    @if($story->exists)
                        <a href="{{ route('admin.news.preview', $story->id) }}" target="_blank" rel="noopener" class="cms-back-link" style="margin-top:10px;margin-right:14px;">
                            <i class="fa-solid fa-eye"></i> Preview
                        </a>
                    @endif
                    @if($story->exists && $story->isPublished())
                        <a href="{{ url($story->url()) }}" target="_blank" rel="noopener" class="cms-back-link" style="margin-top:10px;">
                            View live <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </a>
                    @endif
                </div>

                <div class="admin-card">
                    <div class="cms-side-title">Category <span class="req" title="Required to publish">*</span></div>
                    <select name="category" class="cms-input">
                        <option value="">— Choose —</option>
                        @foreach($categories as $slug => $label)
                            <option value="{{ $slug }}" @selected(old('category', $story->category) === $slug)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="cms-field-hint">The badge on the story and the filter it shows under on /news/.</p>
                    @error('category') <div class="cms-error">{{ $message }}</div> @enderror
                </div>

                <div class="admin-card">
                    <div class="cms-side-title">Story Details</div>
                    <div class="cms-field">
                        <label>Byline</label>
                        <input type="text" name="byline" value="{{ old('byline', $story->byline) }}" maxlength="100"
                               class="cms-input" placeholder="{{ config('news.default_byline') }}">
                        <p class="cms-field-hint">Leave blank for "{{ config('news.default_byline') }}".</p>
                        @error('byline') <div class="cms-error">{{ $message }}</div> @enderror
                    </div>
                    <div class="cms-field" style="margin-bottom:0;">
                        <label>Top-story callout</label>
                        <input type="text" name="callout" value="{{ old('callout', $story->callout) }}" maxlength="120"
                               class="cms-input" placeholder="NSE India: SEBI no-objection granted">
                        <p class="cms-field-hint">One short line on the dark panel when this story leads /news/.</p>
                        @error('callout') <div class="cms-error">{{ $message }}</div> @enderror
                    </div>
                </div>

                @if($story->exists)
                    @include('admin.articles.info-card', ['article' => $story, 'title' => 'Story Info'])
                @endif

                @include('admin.articles.side-cards', ['article' => $story])

                @include('admin.articles.stock-picker', [
                    'selectedStocks' => $selectedStocks,
                    'hint'           => 'The stocks this story is about. Each gets a link box on the story.',
                ])

                @include('admin.articles.seo-card', ['article' => $story])

            </div>
        </div>
    </form>
    </fieldset>
</div>

@include('admin.articles.row-templates')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/admin/cms-form.css') }}?v={{ filemtime(public_path('assets/css/admin/cms-form.css')) }}">
@endpush
@endsection

@push('scripts')
@include('admin.articles.editor-script', [
    'uploadUrl'      => route('admin.news.upload-image'),
    'heartbeatUrl'   => $story->exists ? route('admin.news.heartbeat', $story->id) : null,
    'releaseLockUrl' => $story->exists ? route('admin.news.release-lock', $story->id) : null,
    'isLockedOut'    => (bool) $lockedBy,
])
@include('admin.articles.slug-script', ['noun' => 'story'])
@include('admin.articles.stock-picker-script', ['searchUrl' => route('admin.blog.posts.stocks.search')])
@endpush
