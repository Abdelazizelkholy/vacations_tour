@props(['categories'])

@php
    $styles = [
        'dahab' => ['icon' => 'lifebuoy', 'from' => '#22d3ee', 'to' => '#0e7490'],
        'ain-sokhna' => ['icon' => 'sun', 'from' => '#fb923c', 'to' => '#c2410c'],
        'sharm' => ['icon' => 'sparkles', 'from' => '#60a5fa', 'to' => '#1e40af'],
        'siwa' => ['icon' => 'moon', 'from' => '#fbbf24', 'to' => '#92400e'],
    ];
    $default = ['icon' => 'map-pin', 'from' => '#9ca3af', 'to' => '#4b5563'];

    $amenities = [
        'aqua_park' => 'أكوا بارك',
        'all_inclusive' => 'شامل',
        'beachfront' => 'صف أول',
        'kids_friendly' => 'مناسب للأطفال',
    ];
@endphp

<aside class="md:sticky md:top-24 h-fit space-y-2">
    <div>
        <h3 class="font-bold text-lg mb-3">{{ __('السعر') }}</h3>
        <select id="priceFilter" onchange="applyFilters()"
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#A0522D] outline-none">
            <option value="">{{ __('كل الأسعار') }}</option>
            <option value="under-3000">{{ __('أقل من 3,000 EGP') }}</option>
            <option value="3000-6000">3,000 - 6,000 EGP</option>
            <option value="over-6000">{{ __('أكثر من 6,000 EGP') }}</option>
        </select>
    </div>

    <div class="pt-6">
        <h3 class="font-bold text-lg mb-3">{{ __('النجوم') }}</h3>
        <select id="starsFilter" onchange="applyFilters()"
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#A0522D] outline-none">
            <option value="">{{ __('كل التصنيفات') }}</option>
            <option value="3">{{ __('3 نجوم فأكثر') }}</option>
            <option value="4">{{ __('4 نجوم فأكثر') }}</option>
            <option value="5">{{ __('5 نجوم') }}</option>
        </select>
    </div>

    <div class="pt-6">
        <h3 class="font-bold text-lg mb-3">{{ __('تاريخ الرحلة') }}</h3>
        <div class="flex items-stretch border border-gray-300 rounded-xl overflow-hidden focus-within:ring-2 focus-within:ring-[#A0522D] bg-white">
            <div class="flex items-center pr-3 pl-1 text-gray-400">
                <x-heroicon-o-calendar class="w-5 h-5" />
            </div>
            <div class="flex-1 px-2 py-1.5 border-l border-gray-200">
                <label for="dateFrom" class="block text-[10px] text-gray-400">{{ __('من') }}</label>
                <input type="date" id="dateFrom" onchange="applyFilters()"
                       class="w-full text-sm outline-none text-gray-800 bg-transparent">
            </div>
            <div class="flex-1 px-2 py-1.5">
                <label for="dateTo" class="block text-[10px] text-gray-400">{{ __('إلى') }}</label>
                <input type="date" id="dateTo" onchange="applyFilters()"
                       class="w-full text-sm outline-none text-gray-800 bg-transparent">
            </div>
        </div>
    </div>

    <div class="pt-6 pb-6 border-b border-gray-100 space-y-2">
        <h3 class="font-bold text-lg mb-3">{{ __('المرافق') }}</h3>
        @foreach($amenities as $key => $label)
            <label class="flex items-center gap-2 text-sm cursor-pointer">
                <input type="checkbox" id="amenity-{{ $key }}" onchange="applyFilters()"
                       class="rounded border-gray-300 text-[#A0522D] focus:ring-[#A0522D]">
                {{ __($label) }}
            </label>
        @endforeach
    </div>

    <h3 class="font-bold text-lg mb-3 pt-2">{{ __('تصفح حسب القسم') }}</h3>

    <button type="button"
            data-category-card=""
            onclick="selectCategory('')"
            class="category-card w-full flex items-center gap-3 rounded-xl p-3 text-right border transition-all duration-200 border-[#E4D5B7] bg-[#FAF6EC] hover:border-[#A0522D]/40">
        <span class="flex items-center justify-center w-10 h-10 rounded-full shrink-0"
              style="background: linear-gradient(135deg, #A0522D, #7C3F22);">
            <x-heroicon-s-star class="w-5 h-5 text-white" />
        </span>
        <span class="font-semibold">{{ __('باقات مميزة') }}</span>
    </button>

    @foreach($categories as $category)
        @php($style = $styles[$category->slug] ?? $default)
        <button type="button"
                data-category-card="{{ $category->slug }}"
                onclick="selectCategory('{{ $category->slug }}')"
                class="category-card w-full flex items-center gap-3 rounded-xl p-3 text-right border transition-all duration-200 border-[#E4D5B7] bg-[#FAF6EC] hover:border-[#A0522D]/40">
            <span class="flex items-center justify-center w-10 h-10 rounded-full shrink-0"
                  style="background: linear-gradient(135deg, {{ $style['from'] }}, {{ $style['to'] }});">
                <x-dynamic-component :component="'heroicon-s-'.$style['icon']" class="w-5 h-5 text-white" />
            </span>
            <span class="font-semibold">{{ t($category->name) }}</span>
        </button>
    @endforeach

    <button type="button"
            data-category-card="__day_use__"
            onclick="selectCategory('__day_use__')"
            class="category-card w-full flex items-center gap-3 rounded-xl p-3 text-right border transition-all duration-200 border-[#E4D5B7] bg-[#FAF6EC] hover:border-[#A0522D]/40">
        <span class="flex items-center justify-center w-10 h-10 rounded-full shrink-0"
              style="background: linear-gradient(135deg, #10b981, #047857);">
            <x-heroicon-s-clock class="w-5 h-5 text-white" />
        </span>
        <span class="font-semibold">Day Use</span>
    </button>
</aside>
