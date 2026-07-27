@props(['package'])

@php
    $hasImage = $package->image_path && Storage::disk('public')->exists($package->image_path);
    $imageUrl = $hasImage ? Storage::url($package->image_path) : Storage::url('packages/sea-2.jpg');
@endphp

<div class="bg-white rounded-2xl overflow-hidden shadow hover:shadow-xl transition">
    <a href="{{ route('packages.show', $package) }}" class="block">
        <div class="relative">
            <img src="{{ $imageUrl }}" alt="{{ $package->title }}" class="h-56 w-full object-cover">

            @if($package->duration_text)
                <span class="absolute top-4 right-4 bg-[#283575] text-white text-xs px-3 py-1 rounded-full">
                    {{ $package->duration_text }}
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

        <div class="p-6">
            <small class="text-gray-400">{{ $package->destination }}</small>
            <h3 class="font-bold text-2xl mt-2">{{ $package->title }}</h3>
            <p class="text-gray-500 mt-3">{{ Str::limit($package->description, 100) }}</p>
        </div>
    </a>

    <div class="border-t p-6 flex justify-between items-center">
        <div>
            <div class="text-3xl font-black text-[#283575]">{{ number_format($package->price) }} EGP</div>
            <div class="text-xs text-gray-500">
                {{ $package->price_type === 'per_person' ? 'للفرد' : 'لليلة' }}
            </div>
        </div>

        <button onclick="openBookingModal({{ $package->id }}, '{{ addslashes($package->title) }}')"
                class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-3 rounded-xl font-bold transition">
            احجز الآن
        </button>
    </div>
</div>
