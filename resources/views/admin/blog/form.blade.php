@extends('layout.admin')

@section('title', ($post->exists ? 'Edit' : 'New') . ' Post | Blog | Admin | StocksWitty')

@section('content')
<div class="admin-main">

    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <h1 class="admin-page-title">{{ $post->exists ? 'Edit Post' : 'New Post' }}</h1>
        <a href="{{ route('admin.blog.posts') }}" class="cms-back-link"><i class="fa-solid fa-arrow-left"></i> Back to Posts</a>
    </div>

    @include('admin.articles.banners', ['noun' => 'post'])

    <fieldset id="postFieldset" @if($lockedBy) disabled @endif style="border:none;padding:0;margin:0;">
    <form id="postForm" method="POST"
          action="{{ $post->exists ? route('admin.blog.posts.update', $post->id) : route('admin.blog.posts.store') }}"
          enctype="multipart/form-data">
        @csrf
        @if($post->exists) @method('PUT') @endif

        <div class="cms-form-grid">

            {{-- Main column --}}
            <div class="admin-card cms-main-col">

                <div class="cms-field">
                    <label>Title <span class="req">*</span></label>
                    <input type="text" name="title" id="titleInput" value="{{ old('title', $post->title) }}" required maxlength="255"
                           class="cms-input" placeholder="Post title">
                    @error('title') <div class="cms-error">{{ $message }}</div> @enderror
                </div>

                @include('admin.articles.slug-field', ['article' => $post, 'base' => 'blog', 'noun' => 'post'])

                @include('admin.articles.main-fields', ['article' => $post, 'summaryHint' => 'One or two lines shown on the blog list and homepage cards'])

            </div>

            {{-- Sidebar --}}
            <div class="cms-side-col">

                <div class="admin-card">
                    <div class="cms-side-title">
                        Publish
                        <span class="admin-badge" style="float:right;{{ $post->isPublished() ? 'background:#e8f5e9;color:#2e7d32;' : 'background:#fff3e0;color:#e65100;' }}">
                            {{ $post->isPublished() ? 'Live' : 'Draft' }}
                        </span>
                    </div>
                    <div class="cms-field" style="margin-bottom:12px;">
                        <label style="display:flex;align-items:center;gap:8px;text-transform:none;font-size:13px;">
                            <input type="hidden" name="is_featured" value="0">
                            <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $post->is_featured))>
                            Feature at the top of /blog/
                        </label>
                    </div>
                    @include('admin.articles.publish-buttons', ['article' => $post, 'noun' => 'post'])
                    @if($post->exists)
                        <a href="{{ route('admin.blog.posts.preview', $post->id) }}" target="_blank" rel="noopener" class="cms-back-link" style="margin-top:10px;margin-right:14px;">
                            <i class="fa-solid fa-eye"></i> Preview
                        </a>
                    @endif
                    @if($post->exists && $post->isPublished())
                        <a href="{{ url($post->url()) }}" target="_blank" rel="noopener" class="cms-back-link" style="margin-top:10px;">
                            View live <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </a>
                    @endif
                </div>

                <div class="admin-card">
                    <div class="cms-side-title">Category <span class="req" title="Required to publish">*</span></div>
                    <select name="category_id" class="cms-input">
                        <option value="">— Choose —</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((int) old('category_id', $post->category_id) === $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <div class="cms-error">{{ $message }}</div> @enderror
                </div>

                @if($post->exists)
                    @include('admin.articles.info-card', ['article' => $post, 'title' => 'Post Info'])
                @endif

                @include('admin.articles.side-cards', ['article' => $post])

                @include('admin.articles.stock-picker', ['selectedStocks' => $selectedStocks])

                @include('admin.articles.seo-card', ['article' => $post])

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
    'uploadUrl'      => route('admin.blog.posts.upload-image'),
    'heartbeatUrl'   => $post->exists ? route('admin.blog.posts.heartbeat', $post->id) : null,
    'releaseLockUrl' => $post->exists ? route('admin.blog.posts.release-lock', $post->id) : null,
    'isLockedOut'    => (bool) $lockedBy,
])
@include('admin.articles.slug-script', ['noun' => 'post'])
@include('admin.articles.stock-picker-script', ['searchUrl' => route('admin.blog.posts.stocks.search')])
@endpush
