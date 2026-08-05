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
                    <button type="button" onclick="openTripLightbox({{ $trip->id }})"
                            data-trip-destination="{{ \Illuminate\Support\Str::slug($trip->destination['ar'] ?? '') }}"
                            class="past-trip-card text-right rounded-2xl overflow-hidden bg-white shadow hover:shadow-lg transition">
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
                    </button>
                @endforeach
            </div>

            <p id="noPastTripsMessage" class="hidden text-center text-gray-500 mt-10">{{ __('لا توجد رحلات لهذه الوجهة.') }}</p>
        </div>
    </section>

    <dialog id="tripLightbox" class="m-auto rounded-2xl shadow-2xl backdrop:bg-black/70 p-0 w-full max-w-3xl max-h-[90vh] border-0">
        <div class="bg-white max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b p-4">
                <h3 id="tripLightboxTitle" class="text-lg font-bold"></h3>
                <button type="button" onclick="closeTripLightbox()" class="text-2xl leading-none">&times;</button>
            </div>

            <div class="relative">
                <img id="tripLightboxImage" src="" alt="" class="w-full h-72 md:h-96 object-cover">

                <button type="button" onclick="changeTripLightboxImage(-1)"
                        class="absolute top-1/2 -translate-y-1/2 right-4 bg-white/90 rounded-full w-10 h-10 flex items-center justify-center shadow hover:bg-white">
                    <x-heroicon-o-chevron-right class="w-5 h-5" />
                </button>
                <button type="button" onclick="changeTripLightboxImage(1)"
                        class="absolute top-1/2 -translate-y-1/2 left-4 bg-white/90 rounded-full w-10 h-10 flex items-center justify-center shadow hover:bg-white">
                    <x-heroicon-o-chevron-left class="w-5 h-5" />
                </button>
            </div>

            <div class="p-6 space-y-3">
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-500">
                    <span id="tripLightboxDate"></span>
                    <span id="tripLightboxParticipants"></span>
                </div>
                <p id="tripLightboxStory" class="text-gray-700 leading-relaxed"></p>
            </div>
        </div>
    </dialog>

    @php
        $pastTripsJs = $pastTrips->map(fn ($trip) => [
            'id' => $trip->id,
            'destination' => t($trip->destination),
            'date' => $trip->trip_date->translatedFormat('F Y'),
            'participants' => $trip->participants_count,
            'story' => t($trip->story),
            'images' => collect([$trip->image])->merge($trip->gallery ?? [])
                ->filter(fn ($path) => $path && \Illuminate\Support\Facades\Storage::disk('public')->exists($path))
                ->map(fn ($path) => \Illuminate\Support\Facades\Storage::url($path))
                ->values(),
        ])->values();
    @endphp

    <script>
        const pastTripsData = @json($pastTripsJs);

        const participantsTemplate = @json(__(':count مسافر شارك في الرحلة'));

        let tripLightboxImages = [];
        let tripLightboxIndex = 0;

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

        function openTripLightbox(id) {
            const trip = pastTripsData.find((t) => t.id === id);
            if (!trip) return;

            document.getElementById('tripLightboxTitle').textContent = trip.destination;
            document.getElementById('tripLightboxDate').textContent = trip.date;
            document.getElementById('tripLightboxParticipants').textContent = trip.participants
                ? participantsTemplate.replace(':count', trip.participants)
                : '';
            document.getElementById('tripLightboxStory').textContent = trip.story || '';

            tripLightboxImages = trip.images;
            tripLightboxIndex = 0;
            updateTripLightboxImage();

            document.getElementById('tripLightbox').showModal();
        }

        function updateTripLightboxImage() {
            document.getElementById('tripLightboxImage').src = tripLightboxImages[tripLightboxIndex] ?? '';
        }

        function changeTripLightboxImage(delta) {
            if (tripLightboxImages.length === 0) return;
            tripLightboxIndex = (tripLightboxIndex + delta + tripLightboxImages.length) % tripLightboxImages.length;
            updateTripLightboxImage();
        }

        function closeTripLightbox() {
            document.getElementById('tripLightbox').close();
        }
    </script>
@endif
