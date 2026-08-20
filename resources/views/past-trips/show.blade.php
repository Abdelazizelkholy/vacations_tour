@extends('layouts.app')

@section('title', t($pastTrip->destination).' - Vacations Tours')

@section('content')

    <section class="max-w-5xl mx-auto px-6 py-12">

        <a href="{{ route('home') }}" class="text-sm text-gray-500 hover:text-[#0071C2]">&rarr; {{ __('الرئيسية') }}</a>

        <div class="mt-4 mb-8">
            @if($pastTrip->tag)
                <span class="inline-block bg-[#0071C2] text-white text-xs px-3 py-1 rounded-full mb-2">
                    {{ t($pastTrip->tag) }}
                </span>
            @endif
            <h1 class="text-3xl md:text-4xl font-black text-[#003580]">{{ t($pastTrip->destination) }}</h1>
            <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-500 mt-2">
                <span>{{ $pastTrip->trip_date->translatedFormat('F Y') }}</span>
                @if($pastTrip->participants_count)
                    <span>{{ __(':count مسافر شارك في الرحلة', ['count' => $pastTrip->participants_count]) }}</span>
                @endif
            </div>
        </div>

        @php
            $images = collect([$pastTrip->image])
                ->merge($pastTrip->gallery ?? [])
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
                    <img src="{{ Storage::url($path) }}" alt="{{ t($pastTrip->destination) }}"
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
                <div class="flex flex-nowrap gap-4 overflow-x-auto pb-2 snap-x snap-proximity" style="-webkit-overflow-scrolling: touch;">
                    @foreach($images as $i => $path)
                        <button type="button" onclick="goToSlide({{ $i }})"
                                class="relative shrink-0 w-40 h-28 snap-start rounded-xl overflow-hidden shadow-sm border-2 border-transparent hover:border-[#0071C2] transition">
                            @if($isVideo($path))
                                <video class="w-full h-full object-cover" muted preload="metadata">
                                    <source src="{{ Storage::url($path) }}">
                                </video>
                                <span class="absolute inset-0 flex items-center justify-center bg-black/30">
                                    <x-heroicon-s-play class="w-8 h-8 text-white" />
                                </span>
                            @else
                                <img src="{{ Storage::url($path) }}" alt="{{ t($pastTrip->destination) }}" class="w-full h-full object-cover">
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        @if($pastTrip->story)
            @php($storySegments = $pastTrip->storySegments())
            @if(count($storySegments))
                <div class="mb-10">
                    <h2 class="font-bold text-lg mb-3 flex items-center gap-2">
                        <x-heroicon-o-book-open class="w-5 h-5 text-[#0071C2]" /> {{ __('قصة الرحلة') }}
                    </h2>
                    <div class="bg-[#F2F4F7] rounded-xl p-6 space-y-4">
                        @foreach($storySegments as $segment)
                            @if($segment['type'] === 'list')
                                <div class="flex flex-wrap gap-2">
                                    @foreach($segment['items'] as $item)
                                        <span class="bg-white text-[#0071C2] text-sm font-semibold px-3 py-1.5 rounded-full border border-[#E3E8EF]">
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
            @endif
        @endif
    </section>

    <x-testimonials :testimonials="$testimonials" />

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
    </script>

@endsection
