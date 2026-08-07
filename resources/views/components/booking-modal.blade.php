<dialog id="bookingModal" class="m-auto rounded-2xl shadow-2xl backdrop:bg-gray-900/60 p-0 w-full max-w-md max-h-[90vh] border-0">
    <div class="p-6 bg-white space-y-6 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center border-b pb-3">
            <h3 class="text-lg font-bold">{{ __('احجز باقتك') }}</h3>
            <button type="button" onclick="closeBookingModal()" class="text-xl leading-none">&times;</button>
        </div>

        <form id="bookingForm" onsubmit="submitBooking(event)">
            @csrf
            <input type="hidden" id="modal_package_id" name="package_id">

            <div class="mb-4">
                <label class="block mb-2 font-semibold">{{ __('الباقة') }}</label>
                <input id="modal_package_title" class="w-full border rounded-lg p-2 bg-gray-100" readonly>
            </div>

            <div id="modal_room_type_wrapper" class="mb-4 hidden">
                <label class="block mb-2 font-semibold">{{ __('نوع الغرفة') }}</label>
                <select id="modal_room_type" onchange="updateEstimatedTotal()" class="w-full border rounded-lg p-2"></select>
            </div>

            <div class="mb-4">
                <label class="block mb-2 font-semibold">{{ __('التاريخ المفضل للرحلة') }}</label>
                <input type="date" id="trip_date" name="trip_date" class="w-full border rounded-lg p-2">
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

            <div id="modal_child_policy_note" class="hidden mb-4 text-xs text-gray-500 bg-gray-50 rounded-lg p-3"></div>

            <div id="modal_children_ages_container" class="space-y-2 mb-4"></div>

            <div class="mb-4">
                <label class="block mb-2 font-semibold">{{ __('الاسم بالكامل') }}</label>
                <input id="customer_name" name="customer_name" class="w-full border rounded-lg p-2" required>
            </div>

            <div class="mb-4">
                <label class="block mb-2 font-semibold">{{ __('رقم الهاتف') }}</label>
                <input id="phone_number" name="phone_number" class="w-full border rounded-lg p-2" required>
            </div>

            <div class="mb-4">
                <label class="block mb-2 font-semibold">{{ __('ملاحظات إضافية') }}</label>
                <textarea id="notes" name="notes" rows="3" class="w-full border rounded-lg p-2" placeholder="{{ __('أي تفاصيل إضافية حابب تقولهالنا؟ (اختياري)') }}"></textarea>
            </div>

            <div class="flex items-center justify-between bg-[#F2F4F7] rounded-lg p-4 mb-4">
                <span class="font-semibold text-gray-700">{{ __('الإجمالي التقديري') }}</span>
                <span id="estimatedTotalValue" class="text-xl font-black text-[#0071C2]">0 EGP</span>
            </div>

            <div id="bookingAlert" class="hidden mb-4 text-sm rounded-lg p-3"></div>

            <button id="submitBtn" class="bg-[#0071C2] text-white w-full py-3 rounded-lg font-bold">
                {{ __('تأكيد الحجز') }}
            </button>
        </form>
    </div>
</dialog>

<script>
    const bookingModal = document.getElementById('bookingModal');

    let currentPackagePrice = 0;
    let currentChildPricingTiers = [];

    const childAgeLabel = @json(__('عمر الطفل'));

    function openBookingModal(id, title, roomTypes, price, childPricingTiers, childPolicyNote) {
        document.getElementById('modal_package_id').value = id;
        document.getElementById('modal_package_title').value = title;

        currentPackagePrice = parseFloat(price) || 0;
        currentChildPricingTiers = Array.isArray(childPricingTiers) ? childPricingTiers : [];

        const policyNoteEl = document.getElementById('modal_child_policy_note');
        if (childPolicyNote) {
            policyNoteEl.textContent = childPolicyNote;
            policyNoteEl.classList.remove('hidden');
        } else {
            policyNoteEl.classList.add('hidden');
        }

        const tripDateInput = document.getElementById('trip_date');
        tripDateInput.value = '';
        tripDateInput.min = new Date().toISOString().split('T')[0];

        const guests = (typeof guestsSelection !== 'undefined' && guestsSelection) ? guestsSelection : null;
        document.getElementById('modal_adults_count').value = guests ? guests.adults : 2;
        document.getElementById('modal_children_count').value = guests ? guests.children : 0;

        const roomTypeWrapper = document.getElementById('modal_room_type_wrapper');
        const roomTypeSelect = document.getElementById('modal_room_type');
        roomTypeSelect.innerHTML = '';

        if (Array.isArray(roomTypes) && roomTypes.length > 0) {
            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.dataset.extraPrice = 0;
            defaultOption.textContent = '{{ __('بدون ترقية غرفة') }}';
            roomTypeSelect.appendChild(defaultOption);

            roomTypes.forEach((room) => {
                const roomName = window.t(room.name);
                const option = document.createElement('option');
                option.value = roomName;
                option.dataset.extraPrice = room.extra_price || 0;
                option.textContent = room.extra_price > 0
                    ? `${roomName} (+${room.extra_price} جنيه للفرد/الليلة)`
                    : roomName;
                roomTypeSelect.appendChild(option);
            });

            roomTypeWrapper.classList.remove('hidden');
        } else {
            roomTypeWrapper.classList.add('hidden');
        }

        renderChildAgeInputs();
        bookingModal.showModal();
    }

    function closeBookingModal() {
        bookingModal.close();
    }

    function showBookingAlert(message, isError) {
        const alertBox = document.getElementById('bookingAlert');
        alertBox.textContent = message;
        alertBox.classList.remove('hidden', 'bg-red-100', 'text-red-700', 'bg-emerald-100', 'text-emerald-700');
        alertBox.classList.add(isError ? 'bg-red-100' : 'bg-emerald-100', isError ? 'text-red-700' : 'text-emerald-700');
    }

    function currentAdultPrice() {
        const roomTypeSelect = document.getElementById('modal_room_type');
        const selectedOption = roomTypeSelect.options[roomTypeSelect.selectedIndex];
        const extra = selectedOption ? parseFloat(selectedOption.dataset.extraPrice || 0) : 0;
        return currentPackagePrice + extra;
    }

    function childPriceForAge(age, adultPrice) {
        const tiers = [...currentChildPricingTiers].sort((a, b) => parseInt(a.max_age, 10) - parseInt(b.max_age, 10));
        const tier = tiers.find((t) => age <= parseInt(t.max_age, 10));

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
        const adultPrice = currentAdultPrice();

        let childrenTotal = 0;
        document.querySelectorAll('.child-age-input').forEach((input) => {
            const age = parseInt(input.value, 10);
            if (!isNaN(age)) childrenTotal += childPriceForAge(age, adultPrice);
        });

        const total = (adults * adultPrice) + childrenTotal;
        document.getElementById('estimatedTotalValue').textContent = total.toLocaleString() + ' EGP';
    }

    async function submitBooking(event) {
        event.preventDefault();

        const submitBtn = document.getElementById('submitBtn');
        submitBtn.disabled = true;

        const childrenAges = Array.from(document.querySelectorAll('.child-age-input'))
            .map((input) => parseInt(input.value, 10))
            .filter((age) => !isNaN(age));

        try {
            const response = await fetch("{{ route('bookings.store') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({
                    package_id: document.getElementById('modal_package_id').value,
                    customer_name: document.getElementById('customer_name').value,
                    phone_number: document.getElementById('phone_number').value,
                    room_type: document.getElementById('modal_room_type').value || null,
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
                setTimeout(closeBookingModal, 1500);
            } else {
                showBookingAlert(data.message ?? '{{ __('حدث خطأ، برجاء المحاولة مرة أخرى.') }}', true);
            }
        } finally {
            submitBtn.disabled = false;
        }
    }
</script>
