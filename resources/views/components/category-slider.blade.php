@props(['categories'])

<div class="flex gap-4 overflow-x-auto pb-2 -mx-1 px-1" style="scroll-snap-type: x proximity;">
    <button type="button"
            data-category-card=""
            onclick="selectCategory('')"
            class="category-tile flex-none w-28 text-center p-1 rounded-2xl transition">
        <div class="w-28 h-28 rounded-xl overflow-hidden bg-[#F3EAD8]">
            <img src="{{ Storage::url('packages/sea.jpg') }}" alt="{{ __('باقات مميزة') }}" class="w-full h-full object-cover">
        </div>
        <span class="block mt-2 text-sm font-semibold">{{ __('باقات مميزة') }}</span>
    </button>

    @foreach($categories as $category)
        <button type="button"
                data-category-card="{{ $category->slug }}"
                onclick="selectCategory('{{ $category->slug }}')"
                class="category-tile flex-none w-28 text-center p-1 rounded-2xl transition">
            <div class="w-28 h-28 rounded-xl overflow-hidden bg-[#F3EAD8]">
                @if($category->image && Storage::disk('public')->exists($category->image))
                    <img src="{{ Storage::url($category->image) }}" alt="{{ t($category->name) }}" class="w-full h-full object-cover">
                @else
                    <div class="w-full h-full flex items-center justify-center">
                        <x-heroicon-o-map-pin class="w-8 h-8 text-[#A0522D]" />
                    </div>
                @endif
            </div>
            <span class="block mt-2 text-sm font-semibold">{{ t($category->name) }}</span>
        </button>
    @endforeach

    <button type="button"
            data-category-card="__day_use__"
            onclick="selectCategory('__day_use__')"
            class="category-tile flex-none w-28 text-center p-1 rounded-2xl transition">
        <div class="w-28 h-28 rounded-xl overflow-hidden bg-[#F3EAD8] flex items-center justify-center">
            <x-heroicon-o-clock class="w-10 h-10 text-[#A0522D]" />
        </div>
        <span class="block mt-2 text-sm font-semibold">Day Use</span>
    </button>
</div>
