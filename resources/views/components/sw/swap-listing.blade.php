{{-- A paged, filterable card listing (/blog/, /news/) whose page and filter
     changes load in place, with no URL change: clicks on [data-blog-nav]
     links fetch the same URL with X-Requested-With, and the controller
     answers with just the listing partial, which is swapped into the slot.
     If anything fails, the browser follows the link, which renders the
     same listing server-side. The partial's first element may carry
     data-blog-status, read out to screen readers after a swap.
       $id      section id, also the #fragment the listing links end in
       $status  what to announce when the partial gives no status --}}
@props(['id', 'status' => 'Listing updated'])

<section id="{{ $id }}" class="scroll-mt-24 py-14 sm:py-20"
         x-data="{
             loading: false,
             status: '',
             async go(url) {
                 if (this.loading) return;
                 this.loading = true;
                 try {
                     const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' } });
                     if (!res.ok) throw new Error(res.status);
                     this.$refs.list.innerHTML = await res.text();
                     this.status = this.$refs.list.firstElementChild?.dataset.blogStatus || @js($status);
                     this.$el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                     this.$refs.list.focus({ preventScroll: true });
                 } catch (e) {
                     window.location.href = url;
                 } finally {
                     this.loading = false;
                 }
             },
         }"
         @click="
             const link = $event.target.closest('a[data-blog-nav]');
             if (!link || $event.ctrlKey || $event.metaKey || $event.shiftKey || $event.button !== 0) return;
             $event.preventDefault();
             go(link.href);
         ">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <p class="sr-only" aria-live="polite" x-text="status"></p>

        <div x-ref="list" tabindex="-1" :aria-busy="loading"
             :class="loading ? 'pointer-events-none opacity-50' : ''"
             class="outline-none transition-opacity duration-200">
            {{ $slot }}
        </div>
    </div>
</section>
