{{-- Behaviour of articles.stock-picker. Include inside @push('scripts').
       $searchUrl  JSON endpoint: ?term= → [{fincode, name}] --}}
<script>
$(function () {
    const SEARCH_URL = @json($searchUrl);

    // Names come from the DB: always set as text, never concatenated into HTML.
    let searchTimer = null;
    $('#tagSearchInput').on('input', function () {
        const term = $(this).val().trim();
        clearTimeout(searchTimer);
        if (term.length < 2) { $('#tagSuggestions').hide().empty(); return; }

        searchTimer = setTimeout(function () {
            $.get(SEARCH_URL, { term: term }).done(function (stocks) {
                const existing = $('#tagChips [data-fincode]').map(function () { return String($(this).data('fincode')); }).get();
                const $list = $('#tagSuggestions').empty();
                stocks.forEach(function (s) {
                    if (existing.indexOf(String(s.fincode)) !== -1) return;
                    $('<li>').text(s.name).attr('data-fincode', s.fincode).attr('data-name', s.name).appendTo($list);
                });
                $list.toggle($list.children().length > 0);
            });
        }, 250);
    });

    $(document).on('click', '#tagSuggestions li', function () {
        const fincode = String($(this).data('fincode'));
        const $chip = $('<span>').addClass('cms-tag-chip').attr('data-fincode', fincode)
            .append(document.createTextNode($(this).data('name') + ' '))
            .append($('<input>', { type: 'hidden', name: 'stock_tickers[]', value: fincode }))
            .append($('<i>').addClass('fa-solid fa-xmark cms-tag-remove'));
        $('#tagChips').append($chip);
        $('#tagSearchInput').val('');
        $('#tagSuggestions').hide().empty();
    });

    $(document).on('click', '.cms-tag-remove', function () {
        $(this).closest('.cms-tag-chip').remove();
    });

    $(document).on('click', function (e) {
        if (!$(e.target).closest('.cms-tag-picker').length) $('#tagSuggestions').hide();
    });
});
</script>
