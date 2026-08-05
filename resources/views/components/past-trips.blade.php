@props(['pastTrips'])

@if($pastTrips->isNotEmpty())
    @php
        $destinationFilters = $pastTrips
            ->groupBy(fn ($trip) => \Illuminate\Support\Str::slug($trip->destination['ar'] ?? ''))
            ->map(fn ($group) => t($group->first()->destination));
    @endphp

    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-6">
            <h2 class="text-3xl md:text-4xl font-black text-center mb-4">{{ __('رحلات سابقة') }}</h2>
            <p class="text-center text-gray-500 mb-10">{{ __('لحظات حقيقية من رحلات سافرها عملاؤنا بالفعل') }}</p>

            @if($destinationFilters->count() > 1)
                <div class="flex flex-wrap justify-center gap-2 mb-10">
                    <button type="button" onclick="filterPastTrips('')" data-trip-filter=""
                            class="trip-filter-btn px-4 py-2 rounded-full text-sm font-semibold border border-gray-300 bg-[#0071C2] text-white transition">
                        {{ __('الكل') }}
                    </button>
                    @foreach($destinationFilters as $slug => $label)
                        <button type="button" onclick="filterPastTrips('{{ $slug }}')" data-trip-filter="{{ $slug }}"
                                class="trip-filter-btn px-4 py-2 rounded-full text-sm font-semibold border border-gray-300 text-gray-600 transition">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($pastTrips as $trip)
                    <a href="{{ route('past-trips.show', $trip) }}"
                       data-trip-destination="{{ \Illuminate\Support\Str::slug($trip->destination['ar'] ?? '') }}"
                       class="past-trip-card block text-right rounded-2xl overflow-hidden bg-white shadow hover:shadow-lg transition">
                        <div class="relative">
                            <img src="{{ Storage::url($trip->image) }}" alt="{{ t($trip->destination) }}" class="h-48 w-full object-cover">
                            @if($trip->tag)
                                <span class="absolute top-3 right-3 bg-[#0071C2] text-white text-xs px-3 py-1 rounded-full">
                                    {{ t($trip->tag) }}
                                </span>
                            @endif
                        </div>
                        <div class="p-4">
                            <h3 class="font-bold text-gray-800">{{ t($trip->destination) }}</h3>
                            <p class="text-sm text-gray-500 mt-1">{{ $trip->trip_date->translatedFormat('F Y') }}</p>
                            @if($trip->participants_count)
                                <p class="text-xs text-gray-400 mt-1">{{ __(':count مسافر شارك في الرحلة', ['count' => $trip->participants_count]) }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>

            <p id="noPastTripsMessage" class="hidden text-center text-gray-500 mt-10">{{ __('لا توجد رحلات لهذه الوجهة.') }}</p>
        </div>
    </section>

    <script>
        function filterPastTrips(destination) {
            document.querySelectorAll('[data-trip-filter]').forEach((btn) => {
                const isActive = btn.dataset.tripFilter === destination;
                btn.classList.toggle('bg-[#0071C2]', isActive);
                btn.classList.toggle('text-white', isActive);
                btn.classList.toggle('text-gray-600', !isActive);
            });

            let visibleCount = 0;
            document.querySelectorAll('.past-trip-card').forEach((card) => {
                const matches = destination === '' || card.dataset.tripDestination === destination;
                card.classList.toggle('hidden', !matches);
                if (matches) visibleCount++;
            });

            document.getElementById('noPastTripsMessage').classList.toggle('hidden', visibleCount > 0);
        }
    </script>
@endif
