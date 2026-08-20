@props(['testimonials'])

@if($testimonials->isNotEmpty())
    @php
        $ratedCount = $testimonials->whereNotNull('rating')->count();
        $fiveStarPercent = $ratedCount > 0
            ? round($testimonials->where('rating', 5)->count() / $ratedCount * 100)
            : null;

        $hasCategories = $testimonials->pluck('category')->filter()->unique()->count() > 1;
    @endphp

    <section class="py-20 bg-[#F2F4F7]">
        <div class="max-w-6xl mx-auto px-6">
            <h2 class="text-2xl md:text-3xl font-black text-center text-[#0071C2] mb-3">{{ __('ليه تختار Vacations؟') }}</h2>

            @if($fiveStarPercent !== null)
                <p class="text-center text-gray-600 mb-8">
                    {{ __(':percent% من عملائنا قيّمونا 5 نجوم', ['percent' => $fiveStarPercent]) }}
                </p>
            @endif

            @if($hasCategories)
                <div class="flex flex-wrap justify-center gap-2 mb-8">
                    <button type="button" onclick="filterTestimonials('')" data-testimonial-filter=""
                            class="testimonial-filter-btn px-4 py-2 rounded-full text-sm font-semibold border border-gray-300 bg-[#0071C2] text-white transition">
                        {{ __('الكل') }}
                    </button>
                    <button type="button" onclick="filterTestimonials('hotel')" data-testimonial-filter="hotel"
                            class="testimonial-filter-btn px-4 py-2 rounded-full text-sm font-semibold border border-gray-300 text-gray-600 transition">
                        {{ __('تقييمات الفنادق') }}
                    </button>
                    <button type="button" onclick="filterTestimonials('group_trip')" data-testimonial-filter="group_trip"
                            class="testimonial-filter-btn px-4 py-2 rounded-full text-sm font-semibold border border-gray-300 text-gray-600 transition">
                        {{ __('تقييمات الرحلات الجماعية') }}
                    </button>
                </div>
            @endif

            <div class="relative">
                <button type="button" onclick="scrollTestimonialsSlider(-1)" aria-label="{{ __('السابق') }}"
                        class="hidden sm:flex absolute right-0 top-1/2 -translate-y-1/2 z-10 w-9 h-9 items-center justify-center rounded-full bg-white border border-gray-200 shadow-md hover:bg-gray-50 transition cursor-pointer disabled:opacity-0 disabled:pointer-events-none disabled:cursor-default"
                        id="testimonialsSliderPrev">
                    <x-heroicon-o-chevron-right class="w-5 h-5 text-[#0071C2]" />
                </button>

                <div id="testimonialsSliderTrack" class="flex flex-nowrap gap-6 overflow-x-auto pb-2 px-1 sm:px-10 scroll-smooth snap-x snap-proximity" style="-webkit-overflow-scrolling: touch;">
                    @foreach($testimonials as $testimonial)
                        <div data-testimonial-category="{{ $testimonial->category }}"
                             class="testimonial-card shrink-0 w-80 snap-start bg-white rounded-2xl shadow-sm p-6 flex flex-col">
                            @if($testimonial->video && \Illuminate\Support\Facades\Storage::disk('public')->exists($testimonial->video))
                                <video controls preload="metadata" class="w-full h-40 rounded-lg object-cover bg-black mb-4">
                                    <source src="{{ Storage::url($testimonial->video) }}">
                                </video>
                            @else
                                <div class="w-16 h-16 rounded-full overflow-hidden bg-gray-100 mb-4">
                                    @if($testimonial->photo && \Illuminate\Support\Facades\Storage::disk('public')->exists($testimonial->photo))
                                        <img src="{{ Storage::url($testimonial->photo) }}" alt="{{ $testimonial->name }}" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-gray-300">
                                            <x-heroicon-o-user class="w-8 h-8" />
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if($testimonial->rating)
                                <div class="flex items-center gap-1 text-amber-400 mb-2">
                                    @for ($i = 0; $i < $testimonial->rating; $i++)
                                        <x-heroicon-s-star class="w-4 h-4" />
                                    @endfor
                                </div>
                            @endif

                            <p class="text-sm text-gray-500 leading-relaxed flex-grow whitespace-pre-line">{{ t($testimonial->review) }}</p>

                            <div class="flex items-center justify-between gap-3 mt-5 pt-5 border-t border-gray-100">
                                <span class="font-semibold text-gray-800 text-sm">{{ $testimonial->name }}</span>

                                @if($testimonial->source_url)
                                    <a href="{{ $testimonial->source_url }}" target="_blank" rel="noopener"
                                       class="text-xs text-[#0071C2] hover:underline shrink-0">
                                        {{ __('عرض المصدر') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <button type="button" onclick="scrollTestimonialsSlider(1)" aria-label="{{ __('التالي') }}"
                        class="hidden sm:flex absolute left-0 top-1/2 -translate-y-1/2 z-10 w-9 h-9 items-center justify-center rounded-full bg-white border border-gray-200 shadow-md hover:bg-gray-50 transition cursor-pointer disabled:opacity-0 disabled:pointer-events-none disabled:cursor-default"
                        id="testimonialsSliderNext">
                    <x-heroicon-o-chevron-left class="w-5 h-5 text-[#0071C2]" />
                </button>
            </div>
        </div>
    </section>

    <script>
        (function () {
            const track = document.getElementById('testimonialsSliderTrack');
            const prevBtn = document.getElementById('testimonialsSliderPrev');
            const nextBtn = document.getElementById('testimonialsSliderNext');

            function updateArrows() {
                const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth - 4);

                if (maxScroll <= 0) {
                    prevBtn.disabled = true;
                    nextBtn.disabled = true;
                    return;
                }

                const isRtl = document.documentElement.dir === 'rtl';
                const scrollStart = isRtl ? -maxScroll : 0;
                const scrollEnd = isRtl ? 0 : maxScroll;

                prevBtn.disabled = track.scrollLeft <= scrollStart;
                nextBtn.disabled = track.scrollLeft >= scrollEnd;
            }

            window.scrollTestimonialsSlider = function (direction) {
                const isRtl = document.documentElement.dir === 'rtl';
                const amount = 336 * (isRtl ? -direction : direction);
                track.scrollBy({ left: amount, behavior: 'smooth' });
            };

            track.addEventListener('scroll', updateArrows);
            window.addEventListener('resize', updateArrows);
            updateArrows();
        })();

        function filterTestimonials(category) {
            document.querySelectorAll('[data-testimonial-filter]').forEach((btn) => {
                const isActive = btn.dataset.testimonialFilter === category;
                btn.classList.toggle('bg-[#0071C2]', isActive);
                btn.classList.toggle('text-white', isActive);
                btn.classList.toggle('text-gray-600', !isActive);
            });

            document.querySelectorAll('.testimonial-card').forEach((card) => {
                const matches = category === '' || card.dataset.testimonialCategory === category;
                card.classList.toggle('hidden', !matches);
            });
        }
    </script>
@endif
