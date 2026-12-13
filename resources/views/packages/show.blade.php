@extends('layouts.app')

@section('title', t($package->title).' - Vacations Tours')

@section('content')

    <section class="max-w-5xl mx-auto px-6 py-12">

        <a href="{{ route('home') }}" class="text-sm text-gray-500 hover:text-[#0071C2]">&rarr; {{ __('الرئيسية') }}</a>

        <div class="mt-4 mb-8">
            <span class="text-xs text-gray-400">{{ t($package->category->name) }}</span>
            <h1 class="text-3xl md:text-4xl font-black mt-1 text-[#003580]">{{ t($package->title) }}</h1>
            <p class="text-gray-500 mt-1">{{ t($package->destination) }}</p>
        </div>

        @php
            $images = collect([$package->image_path])
                ->merge($package->gallery ?? [])
                ->filter(fn ($path) => $path && Storage::disk('public')->exists($path))
                ->values();

            if ($images->isEmpty()) {
                $images = collect(['packages/sea-2.jpg']);
            }

            $isVideo = fn (string $path) => \Illuminate\Support\Str::endsWith(strtolower($path), ['.mp4', '.webm', '.mov', '.m4v']);
        @endphp

        <div class="relative rounded-2xl overflow-hidden shadow-lg mb-4">
            @foreach($images as $i => $path)
                @if($isVideo($path))
                    <video class="detail-slide w-full h-72 md:h-[420px] object-cover {{ $i === 0 ? '' : 'hidden' }}" controls preload="metadata">
                        <source src="{{ Storage::url($path) }}">
                    </video>
                @else
                    <img src="{{ Storage::url($path) }}" alt="{{ t($package->title) }}"
                         class="detail-slide w-full h-72 md:h-[420px] object-cover {{ $i === 0 ? '' : 'hidden' }}">
                @endif
            @endforeach

            @if($images->count() > 1)
                <button type="button" onclick="changeSlide(-1)"
                        class="absolute top-1/2 -translate-y-1/2 right-4 bg-white/90 rounded-full w-10 h-10 flex items-center justify-center shadow hover:bg-white">
                    <x-heroicon-o-chevron-right class="w-5 h-5" />
                </button>
                <button type="button" onclick="changeSlide(1)"
                        class="absolute top-1/2 -translate-y-1/2 left-4 bg-white/90 rounded-full w-10 h-10 flex items-center justify-center shadow hover:bg-white">
                    <x-heroicon-o-chevron-left class="w-5 h-5" />
                </button>
            @endif
        </div>

        @if($images->count() > 1)
            <div class="mb-10">
                <h2 class="font-bold text-lg mb-3 flex items-center gap-2">
                    <x-heroicon-o-camera class="w-5 h-5 text-[#0071C2]" /> {{ __('معرض الصور') }}
                </h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    @foreach($images as $i => $path)
                        <button type="button" onclick="goToSlide({{ $i }})"
                                class="relative rounded-xl overflow-hidden border-2 border-transparent hover:border-[#0071C2] transition">
                            @if($isVideo($path))
                                <video class="h-24 w-full object-cover" muted preload="metadata">
                                    <source src="{{ Storage::url($path) }}">
                                </video>
                                <span class="absolute inset-0 flex items-center justify-center bg-black/20">
                                    <x-heroicon-s-play class="w-6 h-6 text-white" />
                                </span>
                            @else
                                <img src="{{ Storage::url($path) }}" alt="{{ t($package->title) }}" class="h-24 w-full object-cover">
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="mb-10">
            <h2 class="font-bold text-lg mb-3 flex items-center gap-2">
                <x-heroicon-o-information-circle class="w-5 h-5 text-[#0071C2]" /> {{ __('عن هذه الرحلة') }}
            </h2>
            <div class="bg-[#FFFFFF] rounded-xl p-6 text-gray-700 leading-relaxed whitespace-pre-line">
                {{ t($package->description) }}
            </div>
        </div>

        @if(!empty($package->itinerary))
            <div class="mb-10">
                <h2 class="font-bold text-lg mb-3 flex items-center gap-2">
                    <x-heroicon-o-map class="w-5 h-5 text-[#0071C2]" /> {{ __('برنامج الرحلة') }}
                </h2>

                <div class="flex flex-wrap justify-center gap-1 mb-6 bg-[#F2F4F7] rounded-full p-1 w-fit mx-auto">
                    @foreach($package->itinerary as $i => $day)
                        <button type="button" onclick="switchTab('itinerary', {{ $i }})"
                                data-itinerary-tab="{{ $i }}"
                                class="px-5 py-2 text-sm font-bold rounded-full transition {{ $i === 0 ? 'bg-white text-[#0071C2] shadow-sm' : 'text-gray-500 hover:text-[#0071C2]' }}">
                            {{ t($day['day_label'] ?? null) }}
                        </button>
                    @endforeach
                </div>

                @foreach($package->itinerary as $i => $day)
                    <div data-itinerary-panel="{{ $i }}" class="{{ $i === 0 ? '' : 'hidden' }}">
                        <div class="bg-[#FFFFFF] rounded-2xl p-6 md:p-8">
                            @if(t($day['day_title'] ?? null))
                                <h3 class="text-2xl font-bold text-[#0071C2] text-center mb-6">{{ t($day['day_title']) }}</h3>
                            @endif

                            @if(!empty($day['image']) && Storage::disk('public')->exists($day['image']))
                                <img src="{{ Storage::url($day['image']) }}"
                                     alt="{{ t($day['day_title'] ?? $day['day_label'] ?? null) }}"
                                     class="w-full h-64 md:h-96 object-cover rounded-xl mb-6">
                            @endif

                            <div class="space-y-4">
                                @foreach(text_segments($day['details'] ?? null) as $segment)
                                    @if($segment['type'] === 'list')
                                        <div class="flex flex-wrap gap-2">
                                            @foreach($segment['items'] as $item)
                                                <span class="bg-[#F2F4F7] text-[#0071C2] text-sm font-semibold px-3 py-1.5 rounded-full border border-[#E3E8EF]">
                                                    {{ $item }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-gray-700 leading-relaxed">{{ $segment['content'] }}</p>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if($package->upcomingDepartures->isNotEmpty())
            <div class="mb-10">
                <h2 class="font-bold text-lg mb-3 flex items-center gap-2">
                    <x-heroicon-o-calendar class="w-5 h-5 text-[#0071C2]" /> {{ __('مواعيد الرحلة') }}
                </h2>

                <div class="space-y-3">
                    @foreach($package->upcomingDepartures as $departure)
                        <div class="bg-[#FFFFFF] rounded-xl p-5 flex flex-wrap justify-between items-center gap-3 {{ $departure->isSoldOut() ? 'opacity-60' : '' }}">
                            <div>
                                <div class="font-bold">
                                    {{ $departure->departure_date->translatedFormat('l d M Y') }}
                                    @if($departure->return_date)
                                        <span class="text-gray-400 mx-1">&larr;</span>
                                        {{ $departure->return_date->translatedFormat('l d M Y') }}
                                    @endif
                                </div>
                                @if($package->duration_text && t($package->duration_text))
                                    <div class="text-sm text-gray-500 mt-1">{{ t($package->duration_text) }}</div>
                                @endif
                            </div>

                            <div class="flex items-center gap-3">
                                @if($departure->isSoldOut())
                                    <span class="bg-red-600 text-white text-sm font-black px-4 py-2 rounded-full">Sold Out</span>
                                @else
                                    <span class="text-sm font-semibold {{ $departure->remainingSeats() <= 5 ? 'text-red-600' : 'text-emerald-700' }}">
                                        {{ __('متبقي :count مكان', ['count' => $departure->remainingSeats()]) }}
                                    </span>
                                    <a href="{{ route('bookings.create', ['package' => $package, 'departure' => $departure->id]) }}"
                                       class="bg-emerald-600 hover:bg-emerald-700 text-white px-6 py-2 rounded-xl font-bold text-sm transition">
                                        {{ __('احجز هذا الموعد') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($package->hotels->isEmpty() && !empty($package->room_types))
            <div class="mb-10">
                <h2 class="font-bold text-lg mb-3 flex items-center gap-2">
                    <x-heroicon-o-home class="w-5 h-5 text-[#0071C2]" /> {{ __('أنواع الغرف') }}
                </h2>
                <div class="bg-[#FFFFFF] rounded-xl p-6 space-y-2">
                    @foreach($package->room_types as $roomType)
                        <p class="text-gray-700">
                            - {{ t($roomType['name'] ?? null) }}
                            @if(($roomType['extra_price'] ?? 0) > 0)
                                {{ __('يتم إضافة :price جنيه في الليلة', ['price' => number_format($roomType['extra_price'])]) }}
                            @else
                                ({{ __('متضمن في السعر الأساسي') }})
                            @endif
                        </p>
                    @endforeach
                </div>
            </div>
        @endif

        @if(!empty($package->accommodations))
            <div class="mb-10">
                <h2 class="font-bold text-lg mb-3 flex items-center gap-2">
                    <x-heroicon-o-home-modern class="w-5 h-5 text-[#0071C2]" /> {{ __('الإقامة') }}
                </h2>

                <div class="flex flex-wrap justify-center gap-1 mb-6 bg-[#F2F4F7] rounded-full p-1 w-fit mx-auto">
                    @foreach($package->accommodations as $i => $accommodation)
                        <button type="button" onclick="switchTab('accommodation', {{ $i }})"
                                data-accommodation-tab="{{ $i }}"
                                class="px-5 py-2 text-sm font-bold rounded-full transition {{ $i === 0 ? 'bg-white text-[#0071C2] shadow-sm' : 'text-gray-500 hover:text-[#0071C2]' }}">
                            {{ t($accommodation['title'] ?? null) }}
                        </button>
                    @endforeach
                </div>

                @foreach($package->accommodations as $i => $accommodation)
                    <div data-accommodation-panel="{{ $i }}" class="{{ $i === 0 ? '' : 'hidden' }}">
                        <div class="bg-[#FFFFFF] rounded-2xl p-6 md:p-8 text-gray-700 leading-relaxed whitespace-pre-line">
                            {{ t($accommodation['details'] ?? null) }}
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if($package->hotels->isNotEmpty())
            <div class="mb-10">
                <h2 class="font-bold text-lg mb-3 flex items-center gap-2">
                    <x-heroicon-o-building-office-2 class="w-5 h-5 text-[#0071C2]" /> {{ __('الفنادق والأسعار') }}
                </h2>

                <div class="space-y-6">
                    @foreach($package->hotels as $h => $hotel)
                        <div class="bg-[#FFFFFF] rounded-2xl p-5 md:p-6">
                            <div class="flex flex-wrap justify-between items-start gap-4 mb-4">
                                <div>
                                    <h3 class="text-xl font-bold text-[#003580]">{{ t($hotel->name) }}</h3>
                                    @if($hotel->stars)
                                        <div class="flex items-center gap-0.5 mt-1">
                                            @for($s = 0; $s < $hotel->stars; $s++)
                                                <x-heroicon-s-star class="w-4 h-4 text-amber-400" />
                                            @endfor
                                        </div>
                                    @endif
                                </div>
                                @php
                                    $hotelFrom = $hotel->startingPriceFor($package->upcomingDepartures);
                                    $priceUnit = $package->price_type === 'per_person' ? __('للفرد') : __('لليلة');
                                    $hotelSeasons = $hotel->upcomingSeasons();
                                @endphp
                                <div class="text-end">
                                    @if($hotelFrom !== null)
                                        @if($hotel->hasSeasons())
                                            <div class="text-xs text-gray-500">{{ __('تبدأ من') }}</div>
                                        @endif
                                        <div class="text-2xl font-black text-[#0071C2]">{{ number_format($hotelFrom) }} EGP</div>
                                        <div class="text-xs text-gray-500">{{ $priceUnit }} — {{ __('غرفة دبل / تريبل') }}</div>
                                        @if(! $hotel->hasSeasons() && $hotel->single_price !== null)
                                            <div class="text-xs text-gray-500 mt-1">{{ __('سنجل') }}: {{ number_format($hotel->single_price) }} EGP</div>
                                        @endif
                                    @else
                                        <div class="text-sm font-semibold text-red-600">{{ __('غير متاح في المواعيد الحالية') }}</div>
                                    @endif
                                </div>
                            </div>

                            @if($hotel->description && t($hotel->description))
                                <p class="text-gray-700 leading-relaxed whitespace-pre-line mb-4">{{ t($hotel->description) }}</p>
                            @endif

                            @if(!empty($hotelSeasons))
                                <div class="mb-4 overflow-x-auto">
                                    <table class="w-full text-sm">
                                        <thead>
                                            <tr class="text-gray-500 text-xs">
                                                <th class="text-start font-semibold py-1">{{ __('الفترة') }}</th>
                                                <th class="text-start font-semibold py-1">{{ __('دبل / تريبل') }} ({{ $priceUnit }})</th>
                                                <th class="text-start font-semibold py-1">{{ __('سنجل') }} ({{ $priceUnit }})</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($hotelSeasons as $season)
                                                <tr class="border-t border-gray-100">
                                                    <td class="py-1.5 text-gray-700">
                                                        {{ \Illuminate\Support\Carbon::parse($season['from'])->translatedFormat('d M') }}
                                                        &ndash;
                                                        {{ \Illuminate\Support\Carbon::parse($season['to'])->translatedFormat('d M Y') }}
                                                    </td>
                                                    @if(($season['available'] ?? true) && isset($season['price']) && $season['price'] !== '')
                                                        <td class="py-1.5 font-bold text-[#0071C2]">{{ number_format($season['price']) }} EGP</td>
                                                        <td class="py-1.5 text-gray-700">{{ isset($season['single_price']) && $season['single_price'] !== '' ? number_format($season['single_price']).' EGP' : '—' }}</td>
                                                    @else
                                                        <td colspan="2" class="py-1.5 text-red-600 font-semibold">{{ __('غير متاح') }}</td>
                                                    @endif
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            @if(!empty($hotel->room_types))
                                <div class="mb-4">
                                    <div class="text-sm font-bold text-gray-700 mb-2">{{ __('أنواع الغرف') }}</div>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($hotel->room_types as $roomType)
                                            <span class="text-sm bg-[#F2F4F7] text-gray-700 px-3 py-1.5 rounded-full">
                                                {{ t($roomType['name'] ?? null) }}
                                                @if(($roomType['extra_price'] ?? 0) > 0)
                                                    <span class="font-bold text-[#0071C2]">+{{ number_format($roomType['extra_price']) }} {{ !empty($roomType['per_person']) ? __('جنيه للفرد في الليلة') : __('جنيه لليلة') }}</span>
                                                @else
                                                    <span class="text-gray-500">({{ __('متضمن في السعر الأساسي') }})</span>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if(!empty($hotel->gallery))
                                <div class="flex flex-nowrap gap-4 overflow-x-auto pb-2 mb-4 snap-x snap-proximity" style="-webkit-overflow-scrolling: touch;">
                                    @foreach($hotel->gallery as $i => $path)
                                        <button type="button" onclick="openHotelLightbox({{ $h }}, {{ $i }})"
                                                class="relative shrink-0 w-56 h-40 md:w-64 md:h-48 snap-start rounded-xl overflow-hidden shadow-sm border-2 border-transparent hover:border-[#0071C2] transition">
                                            @if($isVideo($path))
                                                <video class="w-full h-full object-cover" muted preload="metadata">
                                                    <source src="{{ Storage::url($path) }}">
                                                </video>
                                                <span class="absolute inset-0 flex items-center justify-center bg-black/30">
                                                    <x-heroicon-s-play class="w-10 h-10 text-white" />
                                                </span>
                                            @else
                                                <img src="{{ Storage::url($path) }}" alt="{{ t($hotel->name) }}" class="w-full h-full object-cover">
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            @endif

                            @unless($package->isSoldOut())
                                <a href="{{ route('bookings.create', ['package' => $package, 'hotel' => $hotel->id]) }}"
                                   class="inline-block bg-[#0071C2] hover:bg-[#00499D] text-white px-6 py-2 rounded-xl font-bold text-sm transition">
                                    {{ __('احجز في هذا الفندق') }}
                                </a>
                            @endunless
                        </div>
                    @endforeach
                </div>
            </div>

            <div id="hotelLightbox" class="hidden fixed inset-0 bg-black/90 z-50 items-center justify-center p-4"
                 onclick="if (event.target === this) closeHotelLightbox()">
                <button type="button" onclick="closeHotelLightbox()"
                        class="absolute top-4 left-4 text-white/80 hover:text-white">
                    <x-heroicon-o-x-mark class="w-8 h-8" />
                </button>
                <button type="button" onclick="hotelLightboxNav(-1)"
                        class="absolute top-1/2 -translate-y-1/2 right-4 bg-white/90 rounded-full w-12 h-12 flex items-center justify-center shadow hover:bg-white">
                    <x-heroicon-o-chevron-right class="w-6 h-6" />
                </button>
                <button type="button" onclick="hotelLightboxNav(1)"
                        class="absolute top-1/2 -translate-y-1/2 left-4 bg-white/90 rounded-full w-12 h-12 flex items-center justify-center shadow hover:bg-white">
                    <x-heroicon-o-chevron-left class="w-6 h-6" />
                </button>
                <div id="hotelLightboxContent" class="max-w-4xl max-h-[85vh] w-full flex items-center justify-center"></div>
            </div>
        @endif

        @if($package->extras->isNotEmpty())
            <div class="mb-10">
                <h2 class="font-bold text-lg mb-3 flex items-center gap-2">
                    <x-heroicon-o-sparkles class="w-5 h-5 text-[#0071C2]" /> {{ __('إضافات اختيارية') }}
                </h2>
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($package->extras as $extra)
                        <div class="bg-[#FFFFFF] rounded-2xl overflow-hidden shadow-sm flex flex-col">
                            @if($extra->image && Storage::disk('public')->exists($extra->image))
                                <img src="{{ Storage::url($extra->image) }}" alt="{{ t($extra->title) }}" class="h-40 w-full object-cover">
                            @endif
                            <div class="p-4 flex flex-col flex-1">
                                <h3 class="font-bold text-[#003580]">{{ t($extra->title) }}</h3>
                                @if($extra->description && t($extra->description))
                                    <p class="text-sm text-gray-600 mt-1 whitespace-pre-line flex-1">{{ t($extra->description) }}</p>
                                @endif
                                <div class="mt-3 font-black text-[#0071C2]">
                                    + {{ number_format($extra->price) }} EGP
                                    <span class="text-xs font-normal text-gray-500">/ {{ $extra->isPerPerson() ? __('للفرد') : __('للحجز') }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="text-xs text-gray-500 mt-2">{{ __('تقدر تضيف أي إضافة منهم وقت الحجز، وسعرها هيتضاف على سعر الفندق.') }}</p>
            </div>
        @endif

        <div class="border-t pt-8 flex flex-wrap justify-between items-center gap-4">
            <div>
                @if($package->hotels->isNotEmpty())
                    <div class="text-xs text-gray-400">{{ __('يبدأ من') }}</div>
                @endif
                <div class="text-3xl font-black text-[#0071C2]">{{ number_format($package->startingPrice()) }} EGP</div>
                <div class="text-xs text-gray-500">{{ $package->price_type === 'per_person' ? __('للفرد') : __('لليلة') }}</div>
            </div>
            @if($package->isSoldOut())
                <span class="bg-red-600 text-white px-8 py-3 rounded-xl font-black">Sold Out</span>
            @else
                <a href="{{ route('bookings.create', $package) }}"
                   class="bg-emerald-600 hover:bg-emerald-700 text-white px-8 py-3 rounded-xl font-bold transition">
                    {{ __('احجز الآن') }}
                </a>
            @endif
        </div>
    </section>

    <script>
        let currentSlide = 0;
        const detailSlides = document.querySelectorAll('.detail-slide');

        function goToSlide(index) {
            currentSlide = index;
            detailSlides.forEach((slide, i) => slide.classList.toggle('hidden', i !== currentSlide));
        }

        function changeSlide(delta) {
            goToSlide((currentSlide + delta + detailSlides.length) % detailSlides.length);
        }

        const hotelGalleries = @json($package->hotels->map(fn ($hotel) => collect($hotel->gallery ?? [])->map(fn ($path) => [
            'url' => Storage::url($path),
            'isVideo' => $isVideo($path),
        ])->values())->values());

        let hotelGalleryItems = [];
        let hotelLightboxIndex = 0;

        function renderHotelLightbox() {
            const item = hotelGalleryItems[hotelLightboxIndex];
            const content = document.getElementById('hotelLightboxContent');
            if (!item) return;

            content.innerHTML = item.isVideo
                ? `<video src="${item.url}" class="max-w-full max-h-[85vh] rounded-xl" controls autoplay></video>`
                : `<img src="${item.url}" class="max-w-full max-h-[85vh] rounded-xl object-contain">`;
        }

        function openHotelLightbox(hotel, index) {
            hotelGalleryItems = hotelGalleries[hotel] || [];
            hotelLightboxIndex = index;
            renderHotelLightbox();
            document.getElementById('hotelLightbox').classList.remove('hidden');
            document.getElementById('hotelLightbox').classList.add('flex');
        }

        function closeHotelLightbox() {
            document.getElementById('hotelLightbox').classList.add('hidden');
            document.getElementById('hotelLightbox').classList.remove('flex');
            document.getElementById('hotelLightboxContent').innerHTML = '';
        }

        function hotelLightboxNav(delta) {
            hotelLightboxIndex = (hotelLightboxIndex + delta + hotelGalleryItems.length) % hotelGalleryItems.length;
            renderHotelLightbox();
        }

        function switchTab(group, index) {
            const tabKey = group + 'Tab';
            const panelKey = group + 'Panel';

            document.querySelectorAll(`[data-${group}-tab]`).forEach((btn) => {
                const isActive = parseInt(btn.dataset[tabKey], 10) === index;
                btn.classList.toggle('bg-white', isActive);
                btn.classList.toggle('text-[#0071C2]', isActive);
                btn.classList.toggle('shadow-sm', isActive);
                btn.classList.toggle('text-gray-500', !isActive);
            });

            document.querySelectorAll(`[data-${group}-panel]`).forEach((panel) => {
                panel.classList.toggle('hidden', parseInt(panel.dataset[panelKey], 10) !== index);
            });
        }
    </script>

@endsection
