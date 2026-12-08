{{-- URL slug field of the blog and news editors (with articles.slug-script).
       $article  the model being edited
       $base     URL folder, e.g. "blog" → /blog/{slug}/
       $noun     "post", "story" --}}
@unless($article->exists)
{{-- New article: the slug follows the title until it's typed in by hand. --}}
<div class="cms-field">
    <label>URL Slug</label>
    <input type="text" name="slug" id="newSlugInput" value="{{ old('slug') }}" maxlength="200"
           class="cms-input" placeholder="Filled in from the title — or type your own" autocomplete="off">
    <p class="cms-field-hint">
        <i class="fa-solid fa-link"></i>
        stockswitty.com/{{ $base }}/<strong id="newSlugPreview">{{ old('slug') ? \Illuminate\Support\Str::slug(old('slug')) : 'your-' . $noun . '-title' }}</strong>/
    </p>
    <p class="cms-field-hint">Lowercase letters, numbers and hyphens. Pick it carefully — once the {{ $noun }} is live, the URL should not change.</p>
    @error('slug') <div class="cms-error">{{ $message }}</div> @enderror
</div>
@else
<div class="cms-field">
    <label>URL Slug</label>
    <div class="cms-slug-row">
        <input type="text" name="slug" id="slugInput"
               value="{{ old('slug', $article->slug) }}"
               data-original="{{ $article->slug }}"
               readonly class="cms-input cms-input-locked">
        <button type="button" id="slugEditToggle" class="cms-slug-toggle-btn">Edit</button>
    </div>
    <p class="cms-field-hint">/{{ $base }}/<strong id="slugPreview">{{ $article->slug }}</strong>/</p>
    <p class="cms-field-hint cms-field-warning" id="slugWarning" style="display:none;">
        <i class="fa-solid fa-triangle-exclamation"></i>
        The old URL will redirect to the new one, but only change it if you really need to — shared links and Google rankings settle on the current URL.
    </p>
    @error('slug') <div class="cms-error">{{ $message }}</div> @enderror
</div>
@endunless
