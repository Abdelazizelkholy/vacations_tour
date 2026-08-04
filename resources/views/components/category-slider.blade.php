@props(['categories', 'featuredCategory' => null, 'dayUseCategory' => null])

<div class="relative group">
    <button type="button" onclick="scrollCategorySlider(-1)" aria-label="{{ __('السابق') }}"
            class="hidden sm:flex absolute right-0 top-1/2 -translate-y-1/2 z-10 w-9 h-9 items-center justify-center rounded-full bg-white border border-gray-200 shadow-md hover:bg-[#E0F2FE] transition cursor-pointer disabled:opacity-0 disabled:pointer-events-none disabled:cursor-default"
            id="categorySliderPrev">
        <x-heroicon-o-chevron-right class="w-5 h-5 text-[#0284C7]" />
    </button>

    <div id="categorySliderTrack" class="flex flex-nowrap gap-3 sm:gap-4 overflow-x-auto pb-2 px-1 sm:px-10 scroll-smooth snap-x snap-proximity" style="-webkit-overflow-scrolling: touch;">
        @foreach($categories as $category)
            <button type="button"
                    data-category-card="{{ $category->slug }}"
                    onclick="selectCategory('{{ $category->slug }}')"
                    class="category-tile shrink-0 w-20 sm:w-28 text-center p-1 rounded-2xl transition snap-start">
                <div class="w-20 h-20 sm:w-28 sm:h-28 rounded-xl overflow-hidden bg-[#E0F2FE]">
                    @if($category->image && Storage::disk('public')->exists($category->image))
                        <img src="{{ Storage::url($category->image) }}" alt="{{ t($category->name) }}" class="block w-full h-full object-cover">
                    @else
                        <div class="w-full h-full flex items-center justify-center"><x-heroicon-o-map-pin class="w-8 h-8 text-[#0284C7]" /></div>
                    @endif
                </div>
                <span class="block mt-2 text-xs sm:text-sm font-semibold">{{ t($category->name) }}</span>
            </button>
        @endforeach

        @if($dayUseCategory)
            <button type="button"
                    data-category-card="__day_use__"
                    onclick="selectCategory('__day_use__')"
                    class="category-tile shrink-0 w-20 sm:w-28 text-center p-1 rounded-2xl transition snap-start">
                <div class="w-20 h-20 sm:w-28 sm:h-28 rounded-xl overflow-hidden bg-[#E0F2FE]">
                    @if($dayUseCategory->image && Storage::disk('public')->exists($dayUseCategory->image))
                        <img src="{{ Storage::url($dayUseCategory->image) }}" alt="{{ t($dayUseCategory->name) }}" class="block w-full h-full object-cover">
                    @else
                        <div class="w-full h-full flex items-center justify-center"><x-heroicon-o-clock class="w-8 h-8 sm:w-10 sm:h-10 text-[#0284C7]" /></div>
                    @endif
                </div>
                <span class="block mt-2 text-xs sm:text-sm font-semibold">{{ t($dayUseCategory->name) }}</span>
            </button>
        @endif
    </div>

    <button type="button" onclick="scrollCategorySlider(1)" aria-label="{{ __('التالي') }}"
            class="hidden sm:flex absolute left-0 top-1/2 -translate-y-1/2 z-10 w-9 h-9 items-center justify-center rounded-full bg-white border border-gray-200 shadow-md hover:bg-[#E0F2FE] transition cursor-pointer disabled:opacity-0 disabled:pointer-events-none disabled:cursor-default"
            id="categorySliderNext">
        <x-heroicon-o-chevron-left class="w-5 h-5 text-[#0284C7]" />
    </button>
</div>

<script>
    (function () {
        const track = document.getElementById('categorySliderTrack');
        const prevBtn = document.getElementById('categorySliderPrev');
        const nextBtn = document.getElementById('categorySliderNext');

        function updateArrows() {
            const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth - 4);

            if (maxScroll <= 0) {
                prevBtn.disabled = true;
                nextBtn.disabled = true;
                return;
            }

            const isRtl = document.documentElement.dir === 'rtl';
            const scrollStart = isRtl ? -maxScroll : 0;
            const scrollEnd = isRtl ? 0 : maxScroll;

            prevBtn.disabled = track.scrollLeft <= scrollStart;
            nextBtn.disabled = track.scrollLeft >= scrollEnd;
        }

        window.scrollCategorySlider = function (direction) {
            const isRtl = document.documentElement.dir === 'rtl';
            const amount = 140 * (isRtl ? -direction : direction);
            track.scrollBy({ left: amount, behavior: 'smooth' });
        };

        track.addEventListener('scroll', updateArrows);
        window.addEventListener('resize', updateArrows);
        updateArrows();
    })();
</script>
