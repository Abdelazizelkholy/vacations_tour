@props(['package'])

@php
    $hasImage = $package->image_path && Storage::disk('public')->exists($package->image_path);
    $imageUrl = $hasImage ? Storage::url($package->image_path) : Storage::url('packages/sea-2.jpg');

    $amenityLabels = [
        'has_aqua_park' => 'أكوا بارك',
        'is_all_inclusive' => 'شامل',
        'is_beachfront' => 'صف أول',
        'is_kids_friendly' => 'مناسب للأطفال',
    ];
    $activeAmenities = collect($amenityLabels)->filter(fn ($label, $field) => $package->{$field})->values();
    $isSoldOut = $package->isSoldOut();
@endphp

<div class="bg-white rounded-2xl overflow-hidden shadow hover:shadow-xl transition h-full flex flex-col">
    <a href="{{ route('packages.show', $package) }}" class="block">
        <div class="relative">
            <img src="{{ $imageUrl }}" alt="{{ t($package->title) }}" class="h-48 w-full object-cover">

            @if($package->duration_text)
                <span class="absolute top-3 right-3 bg-[#0071C2] text-white text-xs px-3 py-1 rounded-full">
                    {{ t($package->duration_text) }}
                </span>
            @endif

            @if($package->is_day_use)
                <span class="absolute top-3 left-3 bg-emerald-600 text-white text-xs px-3 py-1 rounded-full">
                    Day Use
                </span>
            @endif

            @if($isSoldOut)
                <span class="absolute inset-0 bg-black/50 flex items-center justify-center">
                    <span class="bg-red-600 text-white font-black text-lg px-5 py-2 rounded-full -rotate-6 shadow">Sold Out</span>
                </span>
            @endif

            @unless($hasImage)
                <a href="https://commons.wikimedia.org/wiki/File:Agiba_Beach_-_Marsa_Matrouh_-_Egypt.JPG"
                   target="_blank" rel="noopener" onclick="event.stopPropagation()"
                   class="absolute bottom-1 left-2 text-[9px] text-white/70 hover:text-white transition">
                    Photo: Ahmed Elkastawy (CC BY-SA 3.0)
                </a>
            @endunless
        </div>

        <div class="p-5">
            <small class="text-gray-400">{{ t($package->destination) }}</small>
            <h3 class="font-bold text-xl mt-1">{{ t($package->title) }}</h3>

            @if($package->rating)
                <div class="flex items-center gap-1 text-sm mt-1">
                    <x-heroicon-s-star class="w-4 h-4 text-amber-400" />
                    <span class="font-bold text-gray-700">{{ $package->rating }}</span>
                    @if($package->review_count)
                        <span class="text-gray-400">({{ $package->review_count }} {{ __('تقييم') }})</span>
                    @endif
                </div>
            @endif
        </div>

        @if($activeAmenities->isNotEmpty())
            <div class="px-5 pb-2 flex flex-wrap gap-2">
                @foreach($activeAmenities->take(2) as $label)
                    <span class="text-xs bg-[#F2F4F7] text-[#00499D] px-3 py-1 rounded-full">{{ __($label) }}</span>
                @endforeach
            </div>
        @endif
    </a>

    <div class="border-t p-5 mt-auto flex flex-col gap-3">
        <div>
            <div class="text-xs text-gray-400">{{ __('يبدأ من') }}</div>
            <div class="text-2xl font-black text-[#0071C2]">
                {{ number_format($package->startingPrice()) }} EGP
                <span class="text-xs font-normal text-gray-500">/ {{ $package->price_type === 'per_person' ? __('للفرد') : __('لليلة') }}</span>
            </div>
        </div>

        @if($isSoldOut)
            <span class="block w-full text-center bg-gray-200 text-gray-500 px-3 py-2.5 rounded-xl font-bold text-sm cursor-not-allowed">
                {{ __('كامل العدد') }}
            </span>
        @else
            <a href="{{ route('bookings.create', $package) }}"
               class="block w-full text-center bg-black hover:bg-gray-800 text-white px-3 py-2.5 rounded-xl font-bold text-sm transition">
                {{ __('احجز') }}
            </a>
        @endif
    </div>
</div>
