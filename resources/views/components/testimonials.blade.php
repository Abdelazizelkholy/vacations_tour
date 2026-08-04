@props(['testimonials'])

@if($testimonials->isNotEmpty())
    <section class="py-20">
        <div class="max-w-4xl mx-auto px-6">
            <div class="w-16 h-px bg-gray-300 mx-auto mb-14"></div>

            <div class="grid md:grid-cols-2 gap-x-12 gap-y-14">
                @foreach($testimonials as $testimonial)
                    <div class="text-center">
                        <div class="w-24 h-24 rounded-full overflow-hidden bg-gray-100 mx-auto mb-4">
                            @if($testimonial->photo && \Illuminate\Support\Facades\Storage::disk('public')->exists($testimonial->photo))
                                <img src="{{ Storage::url($testimonial->photo) }}" alt="{{ $testimonial->name }}" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-gray-300">
                                    <x-heroicon-o-user class="w-10 h-10" />
                                </div>
                            @endif
                        </div>

                        <h3 class="font-semibold text-gray-800 mb-2">{{ $testimonial->name }}</h3>
                        <p class="text-sm text-gray-500 leading-relaxed">{{ t($testimonial->review) }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
