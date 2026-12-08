{{-- "Related Unlisted Stocks" card of the blog and news editors (with
     articles.stock-picker-script). $selectedStocks: the linked stocks. --}}
<div class="admin-card">
    <div class="cms-side-title">Related Unlisted Stocks</div>
    <div class="cms-tag-picker">
        <div class="cms-tag-chips" id="tagChips">
            @foreach($selectedStocks as $stock)
                <span class="cms-tag-chip" data-fincode="{{ $stock->UL_STOCKS_FINCODE }}">
                    {{ $stock->UL_STOCKS_COMPNAME }}
                    <input type="hidden" name="stock_tickers[]" value="{{ $stock->UL_STOCKS_FINCODE }}">
                    <i class="fa-solid fa-xmark cms-tag-remove"></i>
                </span>
            @endforeach
        </div>
        <input type="text" id="tagSearchInput" class="cms-input" placeholder="Search stock by name..." autocomplete="off">
        <ul id="tagSuggestions" class="cms-tag-suggestions"></ul>
    </div>
    @if(!empty($hint))
        <p class="cms-field-hint">{{ $hint }}</p>
    @endif
    @error('stock_tickers.*') <div class="cms-error">{{ $message }}</div> @enderror
</div>
