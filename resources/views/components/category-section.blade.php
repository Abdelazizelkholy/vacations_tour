@props(['categories'])

@php
    $styles = [
        'dahab' => ['icon' => 'lifebuoy', 'from' => '#22d3ee', 'to' => '#0e7490'],
        'ain-sokhna' => ['icon' => 'sun', 'from' => '#fb923c', 'to' => '#c2410c'],
        'sharm' => ['icon' => 'sparkles', 'from' => '#60a5fa', 'to' => '#1e40af'],
        'siwa' => ['icon' => 'moon', 'from' => '#fbbf24', 'to' => '#92400e'],
    ];
    $default = ['icon' => 'map-pin', 'from' => '#9ca3af', 'to' => '#4b5563'];
@endphp

<aside class="md:sticky md:top-24 h-fit space-y-2">
    <div>
        <h3 class="font-bold text-lg mb-3">السعر</h3>
        <select id="priceFilter" onchange="applyFilters()"
                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#283575] outline-none">
            <option value="">كل الأسعار</option>
            <option value="under-3000">أقل من 3,000 EGP</option>
            <option value="3000-6000">3,000 - 6,000 EGP</option>
            <option value="over-6000">أكثر من 6,000 EGP</option>
        </select>
    </div>

    <div class="pt-6 pb-6 border-b border-gray-100">
        <h3 class="font-bold text-lg mb-3">الوجهة</h3>
        <input type="text" id="destinationFilter" oninput="applyFilters()" placeholder="ابحث عن وجهة..."
               class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#283575] outline-none">
    </div>

    <h3 class="font-bold text-lg mb-3 pt-2">تصفح حسب القسم</h3>

    <button type="button"
            data-category-card=""
            onclick="selectCategory('')"
            class="category-card w-full flex items-center gap-3 rounded-xl p-3 text-right border transition-all duration-200 border-gray-100 bg-gray-50 hover:border-gray-200">
        <span class="flex items-center justify-center w-10 h-10 rounded-full shrink-0"
              style="background: linear-gradient(135deg, #283575, #0e7490);">
            <x-heroicon-s-star class="w-5 h-5 text-white" />
        </span>
        <span class="font-semibold">باقات مميزة</span>
    </button>

    @foreach($categories as $category)
        @php($style = $styles[$category->slug] ?? $default)
        <button type="button"
                data-category-card="{{ $category->slug }}"
                onclick="selectCategory('{{ $category->slug }}')"
                class="category-card w-full flex items-center gap-3 rounded-xl p-3 text-right border transition-all duration-200 border-gray-100 bg-gray-50 hover:border-gray-200">
            <span class="flex items-center justify-center w-10 h-10 rounded-full shrink-0"
                  style="background: linear-gradient(135deg, {{ $style['from'] }}, {{ $style['to'] }});">
                <x-dynamic-component :component="'heroicon-s-'.$style['icon']" class="w-5 h-5 text-white" />
            </span>
            <span class="font-semibold">{{ $category->name }}</span>
        </button>
    @endforeach
</aside>
