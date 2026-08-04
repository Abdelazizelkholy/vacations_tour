@props(['categories', 'featuredCategory' => null, 'dayUseCategory' => null])

<div class="flex flex-nowrap gap-3 sm:gap-4 overflow-x-auto pb-2 -mx-1 px-1 snap-x snap-proximity" style="-webkit-overflow-scrolling: touch;">
    @foreach($categories as $category)
        <button type="button"
                data-category-card="{{ $category->slug }}"
                onclick="selectCategory('{{ $category->slug }}')"
                class="category-tile shrink-0 w-20 sm:w-28 text-center p-1 rounded-2xl transition snap-start">
            <div class="w-20 h-20 sm:w-28 sm:h-28 rounded-xl overflow-hidden bg-[#F3EAD8]">
                @if($category->image && Storage::disk('public')->exists($category->image))
                    <img src="{{ Storage::url($category->image) }}" alt="{{ t($category->name) }}" class="block w-full h-full object-cover">
                @else
                    <div class="w-full h-full flex items-center justify-center"><x-heroicon-o-map-pin class="w-8 h-8 text-[#A0522D]" /></div>
                @endif
            </div>
            <span class="block mt-2 text-xs sm:text-sm font-semibold">{{ t($category->name) }}</span>
        </button>
    @endforeach

    <button type="button"
            data-category-card="__day_use__"
            onclick="selectCategory('__day_use__')"
            class="category-tile shrink-0 w-20 sm:w-28 text-center p-1 rounded-2xl transition snap-start">
        <div class="w-20 h-20 sm:w-28 sm:h-28 rounded-xl overflow-hidden bg-[#F3EAD8]">
            @if($dayUseCategory && $dayUseCategory->image && Storage::disk('public')->exists($dayUseCategory->image))
                <img src="{{ Storage::url($dayUseCategory->image) }}" alt="{{ $dayUseCategory ? t($dayUseCategory->name) : 'Day Use' }}" class="block w-full h-full object-cover">
            @else
                <div class="w-full h-full flex items-center justify-center"><x-heroicon-o-clock class="w-8 h-8 sm:w-10 sm:h-10 text-[#A0522D]" /></div>
            @endif
        </div>
        <span class="block mt-2 text-xs sm:text-sm font-semibold">{{ $dayUseCategory ? t($dayUseCategory->name) : 'Day Use' }}</span>
    </button>
</div>
