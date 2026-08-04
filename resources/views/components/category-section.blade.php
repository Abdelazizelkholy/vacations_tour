@php
    $amenities = [
        'aqua_park' => 'أكوا بارك',
        'all_inclusive' => 'شامل',
        'beachfront' => 'صف أول',
        'kids_friendly' => 'مناسب للأطفال',
    ];
@endphp

<div class="flex flex-wrap items-center gap-3 mb-4">
    <select id="priceFilter" onchange="applyFilters()"
            class="border border-gray-300 rounded-full px-4 py-2 text-sm bg-white focus:ring-2 focus:ring-[#A0522D] outline-none">
        <option value="">{{ __('كل الأسعار') }}</option>
        <option value="under-3000">{{ __('أقل من 3,000 EGP') }}</option>
        <option value="3000-6000">3,000 - 6,000 EGP</option>
        <option value="over-6000">{{ __('أكثر من 6,000 EGP') }}</option>
    </select>

    <select id="starsFilter" onchange="applyFilters()"
            class="border border-gray-300 rounded-full px-4 py-2 text-sm bg-white focus:ring-2 focus:ring-[#A0522D] outline-none">
        <option value="">{{ __('كل التصنيفات') }}</option>
        <option value="3">{{ __('3 نجوم فأكثر') }}</option>
        <option value="4">{{ __('4 نجوم فأكثر') }}</option>
        <option value="5">{{ __('5 نجوم') }}</option>
    </select>

    <div class="flex items-stretch border border-gray-300 rounded-full overflow-hidden focus-within:ring-2 focus-within:ring-[#A0522D] bg-white">
        <div class="flex items-center px-3 text-gray-400">
            <x-heroicon-o-calendar class="w-4 h-4" />
        </div>
        <div class="px-1 py-1.5 border-l border-gray-200">
            <label for="dateFrom" class="block text-[9px] text-gray-400 px-1">{{ __('من') }}</label>
            <input type="date" id="dateFrom" onchange="applyFilters()"
                   class="text-sm outline-none text-gray-800 bg-transparent px-1 w-28">
        </div>
        <div class="px-1 py-1.5 pl-3">
            <label for="dateTo" class="block text-[9px] text-gray-400 px-1">{{ __('إلى') }}</label>
            <input type="date" id="dateTo" onchange="applyFilters()"
                   class="text-sm outline-none text-gray-800 bg-transparent px-1 w-28">
        </div>
    </div>

    <span class="hidden md:block w-px self-stretch bg-gray-300"></span>

    @foreach($amenities as $key => $label)
        <span>
            <input type="checkbox" id="amenity-{{ $key }}" onchange="applyFilters()" class="peer hidden">
            <label for="amenity-{{ $key }}"
                   class="cursor-pointer text-sm px-4 py-2 rounded-full border border-gray-300 bg-white text-gray-600 transition peer-checked:bg-[#A0522D] peer-checked:text-white peer-checked:border-[#A0522D]">
                {{ __($label) }}
            </label>
        </span>
    @endforeach
</div>

<p id="resultsCount" class="text-sm text-gray-500 mb-6"></p>
