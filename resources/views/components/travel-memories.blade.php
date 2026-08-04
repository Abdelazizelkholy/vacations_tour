@props(['images'])

<section class="py-20 bg-gradient-to-b from-[#F0F9FF] to-[#E0F2FE]">
    <div class="max-w-4xl mx-auto px-6 text-center">
        <h2 class="text-3xl md:text-4xl font-black text-[#0284C7]">{{ __('ذكريات السفر') }}</h2>
        <p class="text-gray-500 mt-3">{{ __('التقط سحر الرحلات التي لا تُنسى من خلال عيون مسافرينا') }}</p>
        <div class="w-16 h-1 bg-[#0284C7] mx-auto mt-4 rounded-full"></div>
    </div>

    @php
        $isVideo = fn (string $path) => \Illuminate\Support\Str::endsWith(strtolower($path), ['.mp4', '.webm', '.mov', '.m4v']);
    @endphp

    <div class="relative max-w-4xl mx-auto px-6 mt-10">
        <div class="rounded-2xl overflow-hidden shadow-xl">
            @foreach($images as $i => $path)
                @if($isVideo($path))
                    <video class="memory-slide w-full h-[300px] md:h-[420px] object-cover {{ $i === 0 ? '' : 'hidden' }}" controls preload="metadata">
                        <source src="{{ Storage::url($path) }}">
                    </video>
                @else
                    <img src="{{ Storage::url($path) }}" alt="ذكرى سفر"
                         class="memory-slide w-full h-[300px] md:h-[420px] object-cover {{ $i === 0 ? '' : 'hidden' }}">
                @endif
            @endforeach
        </div>

        @if($images->count() > 1)
            <button type="button" onclick="changeMemorySlide(-1)"
                    class="absolute top-1/2 -translate-y-1/2 right-2 md:-right-5 bg-white rounded-full w-10 h-10 flex items-center justify-center shadow hover:bg-gray-50">
                <x-heroicon-o-chevron-right class="w-5 h-5" />
            </button>
            <button type="button" onclick="changeMemorySlide(1)"
                    class="absolute top-1/2 -translate-y-1/2 left-2 md:-left-5 bg-white rounded-full w-10 h-10 flex items-center justify-center shadow hover:bg-gray-50">
                <x-heroicon-o-chevron-left class="w-5 h-5" />
            </button>
        @endif
    </div>
</section>

<script>
    let currentMemorySlide = 0;
    const memorySlides = document.querySelectorAll('.memory-slide');

    function changeMemorySlide(delta) {
        if (memorySlides.length === 0) return;
        memorySlides[currentMemorySlide].classList.add('hidden');
        currentMemorySlide = (currentMemorySlide + delta + memorySlides.length) % memorySlides.length;
        memorySlides[currentMemorySlide].classList.remove('hidden');
    }
</script>
