@php
    $amenities = [
        'aqua_park' => 'أكوا بارك',
        'all_inclusive' => 'شامل',
        'beachfront' => 'صف أول',
        'kids_friendly' => 'مناسب للأطفال',
    ];
@endphp

<div class="flex flex-wrap items-center gap-3 mb-4">
    <div class="relative">
        <select id="priceFilter" onchange="applyFilters()"
                class="h-12 appearance-none border border-gray-300 rounded-full pr-4 pl-9 text-sm bg-white shadow-sm focus:ring-2 focus:ring-[#0284C7] outline-none cursor-pointer">
            <option value="">{{ __('كل الأسعار') }}</option>
            <option value="under-3000">{{ __('أقل من 3,000 EGP') }}</option>
            <option value="3000-6000">3,000 - 6,000 EGP</option>
            <option value="over-6000">{{ __('أكثر من 6,000 EGP') }}</option>
        </select>
        <x-heroicon-o-chevron-down class="w-4 h-4 text-[#0284C7] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
    </div>

    <div class="relative">
        <select id="starsFilter" onchange="applyFilters()"
                class="h-12 appearance-none border border-gray-300 rounded-full pr-4 pl-9 text-sm bg-white shadow-sm focus:ring-2 focus:ring-[#0284C7] outline-none cursor-pointer">
            <option value="">{{ __('كل التصنيفات') }}</option>
            <option value="3">{{ __('3 نجوم فأكثر') }}</option>
            <option value="4">{{ __('4 نجوم فأكثر') }}</option>
            <option value="5">{{ __('5 نجوم') }}</option>
        </select>
        <x-heroicon-o-chevron-down class="w-4 h-4 text-[#0284C7] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
    </div>

    <div class="h-12 flex items-center gap-3 border border-gray-300 rounded-full bg-white shadow-sm focus-within:ring-2 focus-within:ring-[#0284C7] px-4">
        <x-heroicon-o-calendar class="w-4 h-4 text-[#0284C7] shrink-0" />

        <div class="flex flex-col justify-center leading-tight">
            <label for="dateFrom" class="text-[10px] text-gray-400">{{ __('من') }}</label>
            <input type="date" id="dateFrom" onchange="applyFilters()"
                   class="text-sm outline-none text-gray-800 bg-transparent w-28">
        </div>

        <span class="w-px h-6 bg-gray-200 shrink-0"></span>

        <div class="flex flex-col justify-center leading-tight">
            <label for="dateTo" class="text-[10px] text-gray-400">{{ __('إلى') }}</label>
            <input type="date" id="dateTo" onchange="applyFilters()"
                   class="text-sm outline-none text-gray-800 bg-transparent w-28">
        </div>
    </div>

    <span class="hidden md:block w-px self-stretch bg-gray-300"></span>

    @foreach($amenities as $key => $label)
        <span>
            <input type="checkbox" id="amenity-{{ $key }}" onchange="applyFilters()" class="peer hidden">
            <label for="amenity-{{ $key }}"
                   class="h-12 flex items-center cursor-pointer text-sm px-4 rounded-full border border-gray-300 bg-white shadow-sm text-gray-600 transition peer-checked:bg-[#0284C7] peer-checked:text-white peer-checked:border-[#0284C7]">
                {{ __($label) }}
            </label>
        </span>
    @endforeach
</div>

<p id="resultsCount" class="text-sm text-gray-500 mb-6"></p>
