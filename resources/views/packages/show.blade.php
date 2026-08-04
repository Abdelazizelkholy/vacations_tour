@extends('layouts.app')

@section('title', t($package->title).' - Vacations Tours')

@section('content')

    <section class="max-w-5xl mx-auto px-6 py-12">

        <a href="{{ route('home') }}" class="text-sm text-gray-500 hover:text-[#283575]">&rarr; {{ __('الرئيسية') }}</a>

        <div class="mt-4 mb-8">
            <span class="text-xs text-gray-400">{{ t($package->category->name) }}</span>
            <h1 class="text-3xl md:text-4xl font-black mt-1">{{ t($package->title) }}</h1>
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
        @endphp

        <div class="relative rounded-2xl overflow-hidden shadow-lg mb-4">
            @foreach($images as $i => $path)
                <img src="{{ Storage::url($path) }}" alt="{{ t($package->title) }}"
                     class="detail-slide w-full h-72 md:h-[420px] object-cover {{ $i === 0 ? '' : 'hidden' }}">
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
                    <x-heroicon-o-camera class="w-5 h-5 text-[#0e7490]" /> {{ __('معرض الصور') }}
                </h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    @foreach($images as $i => $path)
                        <button type="button" onclick="goToSlide({{ $i }})"
                                class="rounded-xl overflow-hidden border-2 border-transparent hover:border-[#283575] transition">
                            <img src="{{ Storage::url($path) }}" alt="{{ t($package->title) }}" class="h-24 w-full object-cover">
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="mb-10">
            <h2 class="font-bold text-lg mb-3 flex items-center gap-2">
                <x-heroicon-o-information-circle class="w-5 h-5 text-[#0e7490]" /> {{ __('عن هذه الرحلة') }}
            </h2>
            <div class="bg-gray-50 rounded-xl p-6 text-gray-700 leading-relaxed">
                {{ t($package->description) }}
            </div>
        </div>

        @if(!empty($package->itinerary))
            <div class="mb-10">
                <h2 class="font-bold text-lg mb-3 flex items-center gap-2">
                    <x-heroicon-o-map class="w-5 h-5 text-[#0e7490]" /> {{ __('برنامج الرحلة') }}
                </h2>

                <div class="flex flex-wrap gap-2 mb-4">
                    @foreach($package->itinerary as $i => $day)
                        <button type="button" onclick="switchTab('itinerary', {{ $i }})"
                                data-itinerary-tab="{{ $i }}"
                                class="px-4 py-2 text-sm font-bold rounded-lg transition {{ $i === 0 ? 'bg-[#283575] text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                            {{ t($day['day_label'] ?? null) }}
                        </button>
                    @endforeach
                </div>

                @foreach($package->itinerary as $i => $day)
                    <div data-itinerary-panel="{{ $i }}" class="{{ $i === 0 ? '' : 'hidden' }}">
                        <div class="bg-gray-50 rounded-xl p-6 text-gray-700 leading-relaxed whitespace-pre-line">
                            {{ t($day['details'] ?? null) }}
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @php($schedules = $package->upcomingSchedules())
        @if(count($schedules))
            <div class="mb-10">
                <h2 class="font-bold text-lg mb-3 flex items-center gap-2">
                    <x-heroicon-o-calendar class="w-5 h-5 text-[#0e7490]" /> {{ __('مواعيد الرحلة') }}
                </h2>

                <div class="space-y-4">
                    @foreach($schedules as $schedule)
                        <div class="bg-emerald-50 rounded-xl p-5">
                            <div class="flex justify-between items-center flex-wrap gap-2 mb-3">
                                <div>
                                    <span class="font-bold">{{ __('كل') }} {{ t($schedule['day_label']) }}</span>
                                    <span class="text-sm text-emerald-700">
                                        ({{ __('أقرب موعد') }}: {{ $schedule['next_date']->translatedFormat('d M Y') }})
                                    </span>
                                </div>
                                @if($schedule['duration_text'])
                                    <span class="text-sm text-gray-500">{{ t($schedule['duration_text']) }}</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach($schedule['dates'] as $date)
                                    <span class="bg-emerald-600 text-white text-xs px-3 py-1.5 rounded-full">
                                        {{ $date->translatedFormat('d M') }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(!empty($package->room_types))
            <div class="mb-10">
                <h2 class="font-bold text-lg mb-3 flex items-center gap-2">
                    <x-heroicon-o-home class="w-5 h-5 text-[#0e7490]" /> {{ __('أنواع الغرف') }}
                </h2>
                <div class="bg-gray-50 rounded-xl p-6 space-y-2">
                    @foreach($package->room_types as $roomType)
                        <p class="text-gray-700">
                            - {{ t($roomType['name'] ?? null) }}
                            @if(($roomType['extra_price'] ?? 0) > 0)
                                {{ __('يتم اضافة :price جنيه للفرد في الليلة', ['price' => number_format($roomType['extra_price'])]) }}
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
                    <x-heroicon-o-home-modern class="w-5 h-5 text-[#0e7490]" /> {{ __('الإقامة') }}
                </h2>

                <div class="flex flex-wrap gap-2 mb-4">
                    @foreach($package->accommodations as $i => $accommodation)
                        <button type="button" onclick="switchTab('accommodation', {{ $i }})"
                                data-accommodation-tab="{{ $i }}"
                                class="px-4 py-2 text-sm font-bold rounded-lg transition {{ $i === 0 ? 'bg-[#283575] text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                            {{ t($accommodation['title'] ?? null) }}
                        </button>
                    @endforeach
                </div>

                @foreach($package->accommodations as $i => $accommodation)
                    <div data-accommodation-panel="{{ $i }}" class="{{ $i === 0 ? '' : 'hidden' }}">
                        <div class="bg-gray-50 rounded-xl p-6 text-gray-700 leading-relaxed whitespace-pre-line">
                            {{ t($accommodation['details'] ?? null) }}
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="border-t pt-8 flex flex-wrap justify-between items-center gap-4">
            <div>
                <div class="text-3xl font-black text-[#283575]">{{ number_format($package->price) }} EGP</div>
                <div class="text-xs text-gray-500">{{ $package->price_type === 'per_person' ? __('للفرد') : __('لليلة') }}</div>
            </div>
            <button onclick="openBookingModal({{ $package->id }}, '{{ addslashes(t($package->title)) }}', {{ Illuminate\Support\Js::from($package->room_types ?? []) }})"
                    class="bg-emerald-600 hover:bg-emerald-700 text-white px-8 py-3 rounded-xl font-bold transition">
                {{ __('احجز الآن') }}
            </button>
        </div>
    </section>

    <x-booking-modal />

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

        function switchTab(group, index) {
            const tabKey = group + 'Tab';
            const panelKey = group + 'Panel';

            document.querySelectorAll(`[data-${group}-tab]`).forEach((btn) => {
                const isActive = parseInt(btn.dataset[tabKey], 10) === index;
                btn.classList.toggle('bg-[#283575]', isActive);
                btn.classList.toggle('text-white', isActive);
                btn.classList.toggle('bg-gray-100', !isActive);
                btn.classList.toggle('text-gray-600', !isActive);
            });

            document.querySelectorAll(`[data-${group}-panel]`).forEach((panel) => {
                panel.classList.toggle('hidden', parseInt(panel.dataset[panelKey], 10) !== index);
            });
        }
    </script>

@endsection
