@extends('layouts.app')

@section('title', __('احجز باقتك').' - '.t($package->title))

@section('content')

    <section class="max-w-2xl mx-auto px-6 py-12">

        <a href="{{ route('packages.show', $package) }}" class="text-sm text-gray-500 hover:text-[#0071C2]">&rarr; {{ t($package->title) }}</a>

        <div class="bg-white rounded-2xl shadow-lg p-6 md:p-8 mt-4">
            <h1 class="text-2xl font-black text-gray-800 mb-6">{{ __('احجز باقتك') }}</h1>

            <form id="bookingForm" onsubmit="submitBooking(event)">
                @csrf

                <div class="mb-4">
                    <label class="block mb-2 font-semibold">{{ __('الباقة') }}</label>
                    <input value="{{ t($package->title) }}" class="w-full border rounded-lg p-2 bg-gray-100" readonly>
                </div>

                @if($package->hotels->isNotEmpty())
                    <div class="mb-4">
                        <label class="block mb-2 font-semibold">{{ __('الفندق') }}</label>
                        <div class="space-y-2">
                            @foreach($package->hotels as $hotel)
                                <label data-hotel-row class="flex items-center justify-between gap-3 border rounded-lg p-3 cursor-pointer has-[:checked]:border-[#0071C2] has-[:checked]:bg-[#F2F4F7] has-[:disabled]:opacity-50 has-[:disabled]:cursor-not-allowed">
                                    <span class="flex items-center gap-2">
                                        <input type="radio" name="package_hotel_id" value="{{ $hotel->id }}"
                                               data-title="{{ t($hotel->name) }}"
                                               onchange="onHotelChange()"
                                               @checked($hotel->id === $selectedHotelId)>
                                        <span class="font-semibold">{{ t($hotel->name) }}</span>
                                        @if($hotel->stars)
                                            <span class="text-amber-400 text-xs">{{ str_repeat('★', $hotel->stars) }}</span>
                                        @endif
                                    </span>
                                    <span class="text-sm font-bold text-[#0071C2] text-end">
                                        <span data-hotel-price>{{ number_format($hotel->price) }} EGP</span>
                                        <span data-hotel-unit class="text-xs font-normal text-gray-500">/ {{ $package->price_type === 'per_person' ? __('للفرد') : __('لليلة') }}</span>
                                        <span data-hotel-unavailable class="hidden text-xs font-semibold text-red-600">{{ __('غير متاح في هذا الموعد') }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Shown by updateHotelPricing() only when the chosen hotel offers single rooms on the chosen date. --}}
                <div id="occupancyWrapper" class="mb-4 hidden">
                    <label class="block mb-2 font-semibold">{{ __('نوع الإقامة') }}</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex items-center gap-2 border rounded-lg p-3 cursor-pointer has-[:checked]:border-[#0071C2] has-[:checked]:bg-[#F2F4F7]">
                            <input type="radio" name="occupancy" value="double" onchange="updateEstimatedTotal()" checked>
                            <span>
                                <span class="block font-semibold">{{ __('غرفة دبل / تريبل') }}</span>
                                <span id="occupancyDoublePrice" class="block text-xs text-gray-500"></span>
                            </span>
                        </label>
                        <label class="flex items-center gap-2 border rounded-lg p-3 cursor-pointer has-[:checked]:border-[#0071C2] has-[:checked]:bg-[#F2F4F7]">
                            <input type="radio" name="occupancy" value="single" onchange="updateEstimatedTotal()">
                            <span>
                                <span class="block font-semibold">{{ __('غرفة سنجل (فردية)') }}</span>
                                <span id="occupancySinglePrice" class="block text-xs text-gray-500"></span>
                            </span>
                        </label>
                    </div>
                </div>

                {{-- Options are filled by renderRoomTypes() from the selected hotel's own room upgrades. --}}
                <div id="roomTypeWrapper" class="mb-4 hidden">
                    <label class="block mb-2 font-semibold">{{ __('نوع الغرفة') }}</label>
                    <select id="modal_room_type" onchange="updateEstimatedTotal()" class="w-full border rounded-lg p-2"></select>
                </div>

                @if($package->upcomingDepartures->isNotEmpty())
                    <div class="mb-4">
                        <label class="block mb-2 font-semibold">{{ __('موعد الرحلة') }}</label>
                        <div class="space-y-2">
                            @foreach($package->upcomingDepartures as $departure)
                                @php
                                    $soldOut = $departure->isSoldOut();
                                @endphp
                                <label class="flex items-center justify-between gap-3 border rounded-lg p-3 {{ $soldOut ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer has-[:checked]:border-[#0071C2] has-[:checked]:bg-[#F2F4F7]' }}">
                                    <span class="flex items-center gap-2">
                                        <input type="radio" name="package_departure_id" value="{{ $departure->id }}"
                                               data-remaining="{{ $departure->remainingSeats() }}"
                                               onchange="updateHotelPricing()"
                                               @disabled($soldOut)
                                               @checked(! $soldOut && $departure->id === $selectedDepartureId)>
                                        <span class="font-semibold">
                                            {{ $departure->departure_date->translatedFormat('d M Y') }}
                                            @if($departure->return_date)
                                                &larr; {{ $departure->return_date->translatedFormat('d M Y') }}
                                            @endif
                                        </span>
                                    </span>
                                    @if($soldOut)
                                        <span class="bg-red-600 text-white text-xs font-black px-3 py-1 rounded-full">Sold Out</span>
                                    @else
                                        <span class="text-xs font-semibold text-emerald-700">{{ __('متبقي :count مكان', ['count' => $departure->remainingSeats()]) }}</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="mb-4">
                        <label class="block mb-2 font-semibold">{{ __('التاريخ المفضل للرحلة') }}</label>
                        <input type="date" id="trip_date" class="w-full border rounded-lg p-2">
                    </div>
                @endif

                <p id="seatsLimitNote" class="hidden mb-4 text-sm rounded-lg p-3 bg-amber-50 text-amber-800"></p>

                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div>
                        <label class="block mb-2 font-semibold">{{ __('بالغين') }}</label>
                        <input type="number" id="modal_adults_count" min="1" max="20" value="2"
                               oninput="updateEstimatedTotal()" class="w-full border rounded-lg p-2">
                    </div>
                    <div>
                        <label class="block mb-2 font-semibold">{{ __('طفل') }}</label>
                        <input type="number" id="modal_children_count" min="0" max="10" value="0"
                               oninput="renderChildAgeInputs()" class="w-full border rounded-lg p-2">
                    </div>
                </div>

                @if($package->child_policy_note && t($package->child_policy_note))
                    <div class="mb-4 text-xs text-gray-500 bg-gray-50 rounded-lg p-3 whitespace-pre-line">{{ t($package->child_policy_note) }}</div>
                @endif

                <div id="modal_children_ages_container" class="space-y-2 mb-4"></div>

                @if($package->extras->isNotEmpty())
                    <div class="mb-4">
                        <label class="block mb-2 font-semibold">{{ __('إضافات اختيارية') }}</label>
                        <div class="space-y-2">
                            @foreach($package->extras as $extra)
                                <label class="flex items-center gap-3 border rounded-lg p-3 cursor-pointer has-[:checked]:border-[#0071C2] has-[:checked]:bg-[#F2F4F7]">
                                    <input type="checkbox" name="extra_ids" value="{{ $extra->id }}"
                                           data-price="{{ (float) $extra->price }}"
                                           data-per-person="{{ $extra->isPerPerson() ? '1' : '0' }}"
                                           data-title="{{ t($extra->title) }}"
                                           onchange="updateEstimatedTotal()">
                                    @if($extra->image && Storage::disk('public')->exists($extra->image))
                                        <img src="{{ Storage::url($extra->image) }}" alt="{{ t($extra->title) }}" class="w-14 h-14 rounded-lg object-cover shrink-0">
                                    @endif
                                    <span class="flex-1">
                                        <span class="block font-semibold">{{ t($extra->title) }}</span>
                                        @if($extra->description && t($extra->description))
                                            <span class="block text-xs text-gray-500">{{ t($extra->description) }}</span>
                                        @endif
                                    </span>
                                    <span class="text-sm font-bold text-[#0071C2] shrink-0">
                                        +{{ number_format($extra->price) }} EGP
                                        <span class="block text-xs font-normal text-gray-500">{{ $extra->isPerPerson() ? __('للفرد') : __('للحجز') }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mb-4">
                    <label class="block mb-2 font-semibold">{{ __('الاسم بالكامل') }}</label>
                    <input id="customer_name" class="w-full border rounded-lg p-2" required>
                </div>

                <div class="mb-4">
                    <label class="block mb-2 font-semibold">{{ __('رقم الهاتف') }}</label>
                    <input id="phone_number" class="w-full border rounded-lg p-2" required>
                </div>

                <div class="mb-4">
                    <label class="block mb-2 font-semibold">{{ __('البريد الإلكتروني') }} <span class="text-xs text-gray-400 font-normal">({{ __('اختياري') }})</span></label>
                    <input type="email" id="email" class="w-full border rounded-lg p-2" placeholder="{{ __('لإرسال إيصال الدفع لو دفعت أونلاين') }}">
                </div>

                <div class="mb-4">
                    <label class="block mb-2 font-semibold">{{ __('ملاحظات إضافية') }}</label>
                    <textarea id="notes" rows="3" class="w-full border rounded-lg p-2" placeholder="{{ __('أي تفاصيل إضافية حابب تقولهالنا؟ (اختياري)') }}"></textarea>
                </div>

                <ul id="priceBreakdown" class="text-xs text-gray-500 mb-2 space-y-1"></ul>

                <div class="flex items-center justify-between bg-[#F2F4F7] rounded-lg p-4 mb-4">
                    <span class="font-semibold text-gray-700">{{ __('الإجمالي التقديري') }}</span>
                    <span id="estimatedTotalValue" class="text-xl font-black text-[#0071C2]">0 EGP</span>
                </div>

                @if(!empty($paymentMethods))
                    @php
                        $paymentIcons = [
                            \App\Support\PaymentOptions::ONLINE => 'heroicon-o-credit-card',
                            \App\Support\PaymentOptions::INSTAPAY => 'heroicon-o-device-phone-mobile',
                            \App\Support\PaymentOptions::BANK_TRANSFER => 'heroicon-o-building-library',
                        ];
                        $paymentHints = [
                            \App\Support\PaymentOptions::ONLINE => __('هتتحول لصفحة دفع آمنة بعد تأكيد الحجز'),
                            \App\Support\PaymentOptions::INSTAPAY => __('طلبك هيتبعت للإدارة وهنتواصل معاك ببيانات التحويل'),
                            \App\Support\PaymentOptions::BANK_TRANSFER => __('طلبك هيتبعت للإدارة وهنتواصل معاك ببيانات التحويل'),
                        ];
                    @endphp
                    <div class="mb-4">
                        <label class="block mb-2 font-semibold">{{ __('طريقة الدفع') }}</label>
                        <div class="space-y-2">
                            @foreach($paymentMethods as $i => $method)
                                <label class="flex items-center gap-3 border rounded-lg p-3 cursor-pointer has-[:checked]:border-[#0071C2] has-[:checked]:bg-[#F2F4F7]">
                                    <input type="radio" name="payment_method" value="{{ $method }}" @checked($i === 0)>
                                    <x-dynamic-component :component="$paymentIcons[$method]" class="w-6 h-6 text-[#0071C2] shrink-0" />
                                    <span>
                                        <span class="block font-semibold">{{ \App\Support\PaymentOptions::label($method) }}</span>
                                        <span class="block text-xs text-gray-500">{{ $paymentHints[$method] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div id="bookingAlert" class="hidden mb-4 text-sm rounded-lg p-3"></div>

                @if($package->isSoldOut())
                    <div class="bg-red-600 text-white text-center w-full py-3 rounded-lg font-black">
                        Sold Out — {{ __('كل مواعيد هذه الرحلة كاملة العدد') }}
                    </div>
                @else
                    <button id="submitBtn" class="bg-[#0071C2] text-white w-full py-3 rounded-lg font-bold">
                        {{ __('تأكيد الحجز') }}
                    </button>
                @endif
            </form>
        </div>
    </section>

    @php
        $roomTypesByHotel = $package->hotels
            ->mapWithKeys(fn ($hotel) => [$hotel->id => $package->roomTypesFor($hotel)])
            ->put('package', $package->hotels->isEmpty() ? $package->roomTypesFor(null) : [])
            ->map(fn ($rooms) => collect($rooms)->map(fn ($room) => [
                'name' => t($room['name'] ?? null),
                'extra_price' => (float) ($room['extra_price'] ?? 0),
                'per_person' => ! empty($room['per_person']),
            ])->values());

        // Per hotel: base prices (no date chosen) + availability/prices for each upcoming departure.
        $hotelPricing = $package->hotels->mapWithKeys(fn ($hotel) => [$hotel->id => [
            'price' => $hotel->priceFor(),
            'single_price' => $hotel->singlePriceFor(),
            'departures' => (object) $hotel->pricingByDeparture($package->upcomingDepartures),
        ]]);
    @endphp

    <script>
        const currentPackageId = {{ $package->id }};
        const currentPackagePrice = {{ (float) $package->price }};
        const currentPackageNights = {{ (int) $package->nights }};
        const currentPriceType = @json($package->price_type);
        const currentChildPricingTiers = @json($package->child_pricing_tiers ?? []);

        const childAgeLabel = @json(__('عمر الطفل'));
        const nightsUnitLabel = @json(__('ليالي'));
        const perAdultLabel = @json(__('سعر الفرد'));
        const roomUpgradeLabel = @json(__('ترقية الغرفة'));
        const noUpgradeLabel = @json(__('بدون ترقية غرفة'));
        const perNightUnitLabel = @json(__('جنيه لليلة'));

        // Room upgrades belong to each hotel; 'package' holds the fallback list for packages without hotels.
        const roomTypesByHotel = @json($roomTypesByHotel);
        const hotelPricing = @json($hotelPricing);
        const perPersonNightUnitLabel = @json(__('جنيه للفرد في الليلة'));
        const singleLabel = @json(__('سنجل'));

        // Prices of a hotel for the chosen departure (mirrors PackageHotel::priceFor()/singlePriceFor()).
        function hotelPricesFor(hotelId) {
            const pricing = hotelPricing[hotelId];
            if (!pricing) return null;

            const departure = checkedValue('package_departure_id');
            if (departure && pricing.departures[departure.value]) {
                return pricing.departures[departure.value];
            }

            return { available: true, price: pricing.price, single_price: pricing.single_price };
        }

        // Re-price every hotel for the chosen date, disable unavailable ones, and show/hide the single option.
        function updateHotelPricing() {
            const hotelInputs = Array.from(document.querySelectorAll('input[name="package_hotel_id"]'));

            hotelInputs.forEach((input) => {
                const prices = hotelPricesFor(input.value);
                const row = input.closest('[data-hotel-row]');
                const available = prices ? prices.available : true;

                input.disabled = !available;
                row.querySelector('[data-hotel-price]').textContent = prices ? prices.price.toLocaleString() + ' EGP' : '';
                row.querySelector('[data-hotel-price]').classList.toggle('hidden', !available);
                row.querySelector('[data-hotel-unit]').classList.toggle('hidden', !available);
                row.querySelector('[data-hotel-unavailable]').classList.toggle('hidden', available);
            });

            const checked = checkedValue('package_hotel_id');
            if (checked && checked.disabled) checked.checked = false;
            if (!checkedValue('package_hotel_id')) {
                const firstAvailable = hotelInputs.find((input) => !input.disabled);
                if (firstAvailable) firstAvailable.checked = true;
            }

            onHotelChange();
        }

        function onHotelChange() {
            const hotel = checkedValue('package_hotel_id');
            const prices = hotel ? hotelPricesFor(hotel.value) : null;
            const hasSingle = !!(prices && prices.available && prices.single_price !== null);
            const unit = currentPriceType === 'per_person' ? @json(__('للفرد')) : @json(__('لليلة'));

            document.getElementById('occupancyWrapper').classList.toggle('hidden', !hasSingle);
            if (!hasSingle) {
                document.querySelector('input[name="occupancy"][value="double"]').checked = true;
            } else {
                document.getElementById('occupancyDoublePrice').textContent = `${prices.price.toLocaleString()} EGP ${unit}`;
                document.getElementById('occupancySinglePrice').textContent = `${prices.single_price.toLocaleString()} EGP ${unit}`;
            }

            renderRoomTypes();
        }

        function isSingle() {
            const occupancy = checkedValue('occupancy');
            return !document.getElementById('occupancyWrapper').classList.contains('hidden')
                && occupancy && occupancy.value === 'single';
        }

        function renderRoomTypes() {
            const hotel = checkedValue('package_hotel_id');
            const rooms = roomTypesByHotel[hotel ? hotel.value : 'package'] || [];
            const select = document.getElementById('modal_room_type');

            select.innerHTML = '';
            select.appendChild(new Option(noUpgradeLabel, ''));
            select.options[0].dataset.extraPrice = '0';

            rooms.forEach((room) => {
                const unit = room.per_person ? perPersonNightUnitLabel : perNightUnitLabel;
                const label = room.extra_price > 0
                    ? `${room.name} (+${room.extra_price.toLocaleString()} ${unit})`
                    : room.name;
                const option = new Option(label, room.name);
                option.dataset.extraPrice = room.extra_price;
                option.dataset.perPerson = room.per_person ? '1' : '0';
                select.appendChild(option);
            });

            document.getElementById('roomTypeWrapper').classList.toggle('hidden', rooms.length === 0);
            updateEstimatedTotal();
        }

        const adultsLabel = @json(__('بالغين'));
        const childrenLabel = @json(__('أطفال'));
        const travellersLabel = @json(__('أفراد'));

        const guests = (typeof guestsSelection !== 'undefined' && guestsSelection) ? guestsSelection : null;
        document.getElementById('modal_adults_count').value = guests ? guests.adults : 2;
        document.getElementById('modal_children_count').value = guests ? guests.children : 0;

        const tripDateInput = document.getElementById('trip_date');
        if (tripDateInput) tripDateInput.min = new Date().toISOString().split('T')[0];

        const seatsLimitTemplate = @json(__('المتبقي في هذا الموعد :count أماكن فقط (بالغين + أطفال).'));

        function checkedValue(name) {
            const input = document.querySelector(`input[name="${name}"]:checked`);
            return input || null;
        }

        // Travellers (adults + children) can't exceed the seats left on the chosen date.
        function updateSeatsLimit() {
            const departure = checkedValue('package_departure_id');
            const note = document.getElementById('seatsLimitNote');
            const submitBtn = document.getElementById('submitBtn');

            if (!submitBtn) return;

            if (!departure) {
                note.classList.add('hidden');
                submitBtn.disabled = false;
                return;
            }

            const remaining = parseInt(departure.dataset.remaining, 10);
            const adults = parseInt(document.getElementById('modal_adults_count').value || '0', 10);
            const children = parseInt(document.getElementById('modal_children_count').value || '0', 10);
            const tooMany = Math.max(1, adults + children) > remaining;

            note.textContent = seatsLimitTemplate.replace(':count', remaining);
            note.classList.toggle('hidden', !tooMany);
            submitBtn.disabled = tooMany;
        }

        function showBookingAlert(message, isError) {
            const alertBox = document.getElementById('bookingAlert');
            alertBox.textContent = message;
            alertBox.classList.remove('hidden', 'bg-red-100', 'text-red-700', 'bg-emerald-100', 'text-emerald-700');
            alertBox.classList.add(isError ? 'bg-red-100' : 'bg-emerald-100', isError ? 'text-red-700' : 'text-emerald-700');
        }

        function travellersCount() {
            const adults = parseInt(document.getElementById('modal_adults_count').value || '0', 10);
            const children = parseInt(document.getElementById('modal_children_count').value || '0', 10);
            return Math.max(1, adults + children);
        }

        // Each ticked extra: its price once per booking, or × travellers when charged per person.
        function selectedExtras() {
            const travellers = travellersCount();
            return Array.from(document.querySelectorAll('input[name="extra_ids"]:checked')).map((input) => {
                const price = parseFloat(input.dataset.price);
                const perPerson = input.dataset.perPerson === '1';
                return {
                    id: parseInt(input.value, 10),
                    title: input.dataset.title,
                    price,
                    perPerson,
                    total: perPerson ? price * travellers : price,
                };
            });
        }

        // Per-person price for the chosen hotel + date; single = the single-room rate when chosen.
        function selectedNightlyOrPersonPrice(single = isSingle()) {
            const hotel = checkedValue('package_hotel_id');
            if (!hotel) return currentPackagePrice;

            const prices = hotelPricesFor(hotel.value);
            if (!prices) return currentPackagePrice;

            return single && prices.single_price !== null ? prices.single_price : prices.price;
        }

        function adultBasePrice(single = isSingle()) {
            const price = selectedNightlyOrPersonPrice(single);
            return currentPriceType === 'per_night' ? price * currentPackageNights : price;
        }

        function selectedRoomOption() {
            const roomTypeSelect = document.getElementById('modal_room_type');
            return roomTypeSelect ? roomTypeSelect.options[roomTypeSelect.selectedIndex] : null;
        }

        function selectedRoomExtraPrice() {
            const selectedOption = selectedRoomOption();
            return selectedOption ? parseFloat(selectedOption.dataset.extraPrice || 0) : 0;
        }

        function selectedRoomIsPerPerson() {
            const selectedOption = selectedRoomOption();
            return !!selectedOption && selectedOption.dataset.perPerson === '1';
        }

        // Mirrors Package::roomUpgradeCost(): × nights, and × adults when charged per person.
        function roomUpgradeCost() {
            const adults = parseInt(document.getElementById('modal_adults_count').value || '0', 10);
            const cost = selectedRoomExtraPrice() * currentPackageNights;
            return selectedRoomIsPerPerson() ? cost * Math.max(1, adults) : cost;
        }

        function childPriceForAge(age, adultPrice) {
            const tiers = [...currentChildPricingTiers].sort((a, b) => parseFloat(a.max_age) - parseFloat(b.max_age));
            const tier = tiers.find((t) => age <= parseFloat(t.max_age));

            if (!tier) return adultPrice;

            if (tier.charge_type === 'free') return 0;
            if (tier.charge_type === 'percentage') return Math.round(adultPrice * (parseFloat(tier.charge_value) / 100) * 100) / 100;
            if (tier.charge_type === 'fixed') return parseFloat(tier.charge_value);

            return adultPrice;
        }

        function renderChildAgeInputs() {
            const count = parseInt(document.getElementById('modal_children_count').value || '0', 10);
            const container = document.getElementById('modal_children_ages_container');
            container.innerHTML = '';

            for (let i = 1; i <= count; i++) {
                const wrapper = document.createElement('div');
                wrapper.className = 'flex items-center gap-2';
                wrapper.innerHTML = `
                    <span class="text-sm text-gray-500 shrink-0">${childAgeLabel} ${i}:</span>
                    <input type="number" min="0" max="17" placeholder="{{ __('السن') }}"
                           class="child-age-input w-20 border rounded-lg p-1.5 text-sm">
                `;
                container.appendChild(wrapper);
            }

            container.querySelectorAll('.child-age-input').forEach((input) => {
                input.addEventListener('input', updateEstimatedTotal);
            });

            updateEstimatedTotal();
        }

        function updateEstimatedTotal() {
            const adults = parseInt(document.getElementById('modal_adults_count').value || '0', 10);
            const adultPrice = adultBasePrice();
            const sharedRoomPrice = adultBasePrice(false);
            const roomExtra = selectedRoomExtraPrice();
            const roomUpgrade = roomUpgradeCost();

            // Children share a room, so they're priced off the double/triple rate.
            let childrenTotal = 0;
            document.querySelectorAll('.child-age-input').forEach((input) => {
                const age = parseInt(input.value, 10);
                if (!isNaN(age)) childrenTotal += childPriceForAge(age, sharedRoomPrice);
            });

            const extras = selectedExtras();
            const extrasTotal = extras.reduce((sum, extra) => sum + extra.total, 0);

            const hotel = checkedValue('package_hotel_id');
            const hotelName = hotel ? hotel.dataset.title : null;
            const fmt = (value) => value.toLocaleString() + ' EGP';

            const breakdownLines = [];
            if (currentPriceType === 'per_night') {
                breakdownLines.push(`${hotelName ? hotelName + ': ' : ''}${fmt(selectedNightlyOrPersonPrice())} × ${currentPackageNights} ${nightsUnitLabel} = ${fmt(adultPrice)} (${perAdultLabel})`);
            } else if (hotelName) {
                breakdownLines.push(`${hotelName}${isSingle() ? ' (' + singleLabel + ')' : ''}: ${fmt(adultPrice)} (${perAdultLabel})`);
            }
            breakdownLines.push(`${adults} ${adultsLabel} × ${fmt(adultPrice)} = ${fmt(adults * adultPrice)}`);
            if (childrenTotal > 0) {
                breakdownLines.push(`${childrenLabel}: ${fmt(childrenTotal)}`);
            }
            if (roomExtra > 0) {
                breakdownLines.push(selectedRoomIsPerPerson()
                    ? `${roomUpgradeLabel}: ${fmt(roomExtra)} × ${currentPackageNights} ${nightsUnitLabel} × ${adults} ${adultsLabel} = ${fmt(roomUpgrade)}`
                    : `${roomUpgradeLabel}: ${fmt(roomExtra)} × ${currentPackageNights} ${nightsUnitLabel} = ${fmt(roomUpgrade)}`);
            }
            extras.forEach((extra) => {
                breakdownLines.push(extra.perPerson
                    ? `+ ${extra.title}: ${fmt(extra.price)} × ${travellersCount()} ${travellersLabel} = ${fmt(extra.total)}`
                    : `+ ${extra.title}: ${fmt(extra.total)}`);
            });

            const list = document.getElementById('priceBreakdown');
            list.innerHTML = '';
            breakdownLines.forEach((line) => {
                const item = document.createElement('li');
                item.textContent = line;
                list.appendChild(item);
            });

            const total = (adults * adultPrice) + roomUpgrade + childrenTotal + extrasTotal;
            document.getElementById('estimatedTotalValue').textContent = total.toLocaleString() + ' EGP';

            updateSeatsLimit();
        }

        async function submitBooking(event) {
            event.preventDefault();

            const submitBtn = document.getElementById('submitBtn');
            if (!submitBtn || submitBtn.disabled) return;
            submitBtn.disabled = true;

            const childrenAges = Array.from(document.querySelectorAll('.child-age-input'))
                .map((input) => parseInt(input.value, 10))
                .filter((age) => !isNaN(age));

            const roomTypeSelect = document.getElementById('modal_room_type');
            const hotelInput = checkedValue('package_hotel_id');
            const departureInput = checkedValue('package_departure_id');

            try {
                const response = await fetch("{{ route('bookings.store') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({
                        package_id: currentPackageId,
                        package_hotel_id: hotelInput ? parseInt(hotelInput.value, 10) : null,
                        package_departure_id: departureInput ? parseInt(departureInput.value, 10) : null,
                        extra_ids: selectedExtras().map((extra) => extra.id),
                        payment_method: checkedValue('payment_method') ? checkedValue('payment_method').value : null,
                        customer_name: document.getElementById('customer_name').value,
                        phone_number: document.getElementById('phone_number').value,
                        email: document.getElementById('email').value || null,
                        room_type: roomTypeSelect ? (roomTypeSelect.value || null) : null,
                        occupancy: hotelInput ? (isSingle() ? 'single' : 'double') : null,
                        trip_date: tripDateInput ? (tripDateInput.value || null) : null,
                        adults_count: parseInt(document.getElementById('modal_adults_count').value, 10) || null,
                        children_count: parseInt(document.getElementById('modal_children_count').value, 10) || null,
                        children_ages: childrenAges,
                        notes: document.getElementById('notes').value || null,
                    }),
                });

                const data = await response.json();

                if (response.ok) {
                    showBookingAlert(data.message, false);
                    submitBtn.classList.add('hidden');

                    // Online → Paymob checkout; InstaPay / bank → page with the transfer details.
                    if (data.redirect_url) {
                        window.location.href = data.redirect_url;
                        return;
                    }

                    document.getElementById('bookingForm').reset();
                } else {
                    showBookingAlert(data.message ?? '{{ __('حدث خطأ، برجاء المحاولة مرة أخرى.') }}', true);
                }
            } finally {
                submitBtn.disabled = false;
            }
        }

        updateHotelPricing();
        renderChildAgeInputs();
    </script>

@endsection
