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

                @if(!empty($package->room_types))
                    <div class="mb-4">
                        <label class="block mb-2 font-semibold">{{ __('نوع الغرفة') }}</label>
                        <select id="modal_room_type" onchange="updateEstimatedTotal()" class="w-full border rounded-lg p-2">
                            <option value="" data-extra-price="0">{{ __('بدون ترقية غرفة') }}</option>
                            @foreach($package->room_types as $room)
                                <option value="{{ t($room['name'] ?? null) }}" data-extra-price="{{ $room['extra_price'] ?? 0 }}">
                                    {{ t($room['name'] ?? null) }}
                                    @if(($room['extra_price'] ?? 0) > 0)
                                        (+{{ number_format($room['extra_price']) }} {{ __('جنيه لليلة') }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="mb-4">
                    <label class="block mb-2 font-semibold">{{ __('التاريخ المفضل للرحلة') }}</label>
                    <input type="date" id="trip_date" class="w-full border rounded-lg p-2">
                </div>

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

                <p id="priceBreakdown" class="text-xs text-gray-500 mb-2"></p>

                <div class="flex items-center justify-between bg-[#F2F4F7] rounded-lg p-4 mb-4">
                    <span class="font-semibold text-gray-700">{{ __('الإجمالي التقديري') }}</span>
                    <span id="estimatedTotalValue" class="text-xl font-black text-[#0071C2]">0 EGP</span>
                </div>

                <div id="bookingAlert" class="hidden mb-4 text-sm rounded-lg p-3"></div>

                <div id="payOnlineSection" class="hidden mb-4">
                    <a id="payOnlineLink" href="#" class="block text-center bg-emerald-600 hover:bg-emerald-700 text-white py-3 rounded-lg font-bold">
                        {{ __('ادفع أونلاين الآن') }}
                    </a>
                    <p class="text-xs text-gray-400 text-center mt-2">{{ __('اختياري — تقدر برضه تدفع لاحقًا عن طريق التحويل البنكي') }}</p>
                </div>

                <button id="submitBtn" class="bg-[#0071C2] text-white w-full py-3 rounded-lg font-bold">
                    {{ __('تأكيد الحجز') }}
                </button>
            </form>
        </div>
    </section>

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

        const guests = (typeof guestsSelection !== 'undefined' && guestsSelection) ? guestsSelection : null;
        document.getElementById('modal_adults_count').value = guests ? guests.adults : 2;
        document.getElementById('modal_children_count').value = guests ? guests.children : 0;

        const tripDateInput = document.getElementById('trip_date');
        tripDateInput.min = new Date().toISOString().split('T')[0];

        function showBookingAlert(message, isError) {
            const alertBox = document.getElementById('bookingAlert');
            alertBox.textContent = message;
            alertBox.classList.remove('hidden', 'bg-red-100', 'text-red-700', 'bg-emerald-100', 'text-emerald-700');
            alertBox.classList.add(isError ? 'bg-red-100' : 'bg-emerald-100', isError ? 'text-red-700' : 'text-emerald-700');
        }

        function adultBasePrice() {
            return currentPriceType === 'per_night' ? currentPackagePrice * currentPackageNights : currentPackagePrice;
        }

        function selectedRoomExtraPrice() {
            const roomTypeSelect = document.getElementById('modal_room_type');
            const selectedOption = roomTypeSelect ? roomTypeSelect.options[roomTypeSelect.selectedIndex] : null;
            return selectedOption ? parseFloat(selectedOption.dataset.extraPrice || 0) : 0;
        }

        function roomUpgradeCost() {
            return selectedRoomExtraPrice() * currentPackageNights;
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
            const roomExtra = selectedRoomExtraPrice();
            const roomUpgrade = roomUpgradeCost();

            const breakdownLines = [];
            if (currentPriceType === 'per_night') {
                breakdownLines.push(`${currentPackagePrice.toLocaleString()} EGP × ${currentPackageNights} ${nightsUnitLabel} = ${adultPrice.toLocaleString()} EGP (${perAdultLabel})`);
            }
            if (roomExtra > 0) {
                breakdownLines.push(`${roomExtra.toLocaleString()} EGP × ${currentPackageNights} ${nightsUnitLabel} = ${roomUpgrade.toLocaleString()} EGP (${roomUpgradeLabel})`);
            }
            document.getElementById('priceBreakdown').textContent = breakdownLines.join(' — ');

            let childrenTotal = 0;
            document.querySelectorAll('.child-age-input').forEach((input) => {
                const age = parseInt(input.value, 10);
                if (!isNaN(age)) childrenTotal += childPriceForAge(age, adultPrice);
            });

            const total = (adults * adultPrice) + roomUpgrade + childrenTotal;
            document.getElementById('estimatedTotalValue').textContent = total.toLocaleString() + ' EGP';
        }

        async function submitBooking(event) {
            event.preventDefault();

            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;

            const childrenAges = Array.from(document.querySelectorAll('.child-age-input'))
                .map((input) => parseInt(input.value, 10))
                .filter((age) => !isNaN(age));

            const roomTypeSelect = document.getElementById('modal_room_type');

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
                        customer_name: document.getElementById('customer_name').value,
                        phone_number: document.getElementById('phone_number').value,
                        email: document.getElementById('email').value || null,
                        room_type: roomTypeSelect ? (roomTypeSelect.value || null) : null,
                        trip_date: document.getElementById('trip_date').value || null,
                        adults_count: parseInt(document.getElementById('modal_adults_count').value, 10) || null,
                        children_count: parseInt(document.getElementById('modal_children_count').value, 10) || null,
                        children_ages: childrenAges,
                        notes: document.getElementById('notes').value || null,
                    }),
                });

                const data = await response.json();

                if (response.ok) {
                    showBookingAlert(data.message, false);
                    document.getElementById('bookingForm').reset();
                    submitBtn.classList.add('hidden');

                    if (data.pay_url) {
                        document.getElementById('payOnlineLink').href = data.pay_url;
                        document.getElementById('payOnlineSection').classList.remove('hidden');
                    }
                } else {
                    showBookingAlert(data.message ?? '{{ __('حدث خطأ، برجاء المحاولة مرة أخرى.') }}', true);
                }
            } finally {
                submitBtn.disabled = false;
            }
        }

        renderChildAgeInputs();
    </script>

@endsection
