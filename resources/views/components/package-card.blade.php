@props(['package'])

@php
    $hasImage = $package->image_path && Storage::disk('public')->exists($package->image_path);
    $imageUrl = $hasImage ? Storage::url($package->image_path) : Storage::url('packages/sea-2.jpg');
@endphp

<div class="bg-white rounded-2xl overflow-hidden shadow hover:shadow-xl transition h-full flex flex-col">
    <a href="{{ route('packages.show', $package) }}" class="block">
        <div class="relative">
            <img src="{{ $imageUrl }}" alt="{{ t($package->title) }}" class="h-48 w-full object-cover">

            @if($package->duration_text)
                <span class="absolute top-3 right-3 bg-[#283575] text-white text-xs px-3 py-1 rounded-full">
                    {{ t($package->duration_text) }}
                </span>
            @endif

            @if($package->is_day_use)
                <span class="absolute top-3 left-3 bg-emerald-600 text-white text-xs px-3 py-1 rounded-full">
                    Day Use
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

            @if($package->stars)
                <div class="text-amber-400 text-sm mt-1" aria-label="{{ $package->stars }} stars">
                    {{ str_repeat('⭐', $package->stars) }}
                </div>
            @endif
        </div>
    </a>

    <div class="border-t p-5 mt-auto flex flex-col gap-3">
        <div>
            <div class="text-xs text-gray-400">{{ __('يبدأ من') }}</div>
            <div class="text-2xl font-black text-[#283575]">
                {{ number_format($package->price) }} EGP
                <span class="text-xs font-normal text-gray-500">/ {{ $package->price_type === 'per_person' ? __('للفرد') : __('لليلة') }}</span>
            </div>
        </div>

        <div class="flex gap-2">
            <a href="{{ route('packages.show', $package) }}"
               class="flex-1 text-center border border-[#283575] text-[#283575] px-3 py-2.5 rounded-xl font-bold text-sm hover:bg-[#283575]/5 transition">
                {{ __('عرض التفاصيل') }}
            </a>
            <button onclick="openBookingModal({{ $package->id }}, '{{ addslashes(t($package->title)) }}', {{ Illuminate\Support\Js::from($package->room_types ?? []) }})"
                    class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2.5 rounded-xl font-bold text-sm transition">
                {{ __('احجز') }}
            </button>
        </div>
    </div>
</div>
