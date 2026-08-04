@php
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

    <div class="pt-6 pb-2 space-y-2">
        <h3 class="font-bold text-lg mb-3">{{ __('المرافق') }}</h3>
        @foreach($amenities as $key => $label)
            <label class="flex items-center gap-2 text-sm cursor-pointer">
                <input type="checkbox" id="amenity-{{ $key }}" onchange="applyFilters()"
                       class="rounded border-gray-300 text-[#A0522D] focus:ring-[#A0522D]">
                {{ __($label) }}
            </label>
        @endforeach
    </div>
</aside>
