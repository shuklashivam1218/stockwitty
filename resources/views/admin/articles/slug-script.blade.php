{{-- Behaviour of articles.slug-field. Include inside @push('scripts').
       $noun  "post", "story" — for the placeholder slug --}}
<script>
$(function () {
    const PLACEHOLDER = @json('your-' . $noun . '-title');

    // Saved article: the slug is locked until "Edit" is clicked.
    $('#slugEditToggle').on('click', function () {
        const $input  = $('#slugInput');
        const editing = !$input.prop('readonly');

        if (editing) {
            $input.val($input.data('original')).prop('readonly', true).addClass('cms-input-locked');
            $('#slugPreview').text($input.data('original'));
            $('#slugWarning').hide();
            $(this).text('Edit');
        } else {
            $input.prop('readonly', false).removeClass('cms-input-locked').trigger('focus');
            $('#slugWarning').show();
            $(this).text('Cancel');
        }
    });

    // Same shape as Str::slug for the common case; the server has the final say.
    function toSlug(text) {
        return text.toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '')
            .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 200);
    }

    $('#slugInput').on('input', function () {
        $('#slugPreview').text(toSlug($(this).val()));
    });

    // New article: follow the title until the slug is edited by hand;
    // clearing it hands control back to the title.
    const $newSlug = $('#newSlugInput');
    if ($newSlug.length) {
        let slugTouched = $newSlug.val().trim() !== '';
        const showPreview = function () {
            $('#newSlugPreview').text(toSlug($newSlug.val()) || PLACEHOLDER);
        };
        $('#titleInput').on('input', function () {
            if (!slugTouched) {
                $newSlug.val(toSlug($(this).val()));
                showPreview();
            }
        });
        $newSlug.on('input', function () {
            slugTouched = $(this).val().trim() !== '';
            showPreview();
        });
        $newSlug.on('blur', function () {
            if ($(this).val().trim() !== '') $(this).val(toSlug($(this).val()));
            showPreview();
        });
    }
});
</script>
