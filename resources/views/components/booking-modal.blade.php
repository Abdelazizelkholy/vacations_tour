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
                <select id="modal_room_type" class="w-full border rounded-lg p-2"></select>
            </div>

            <div class="mb-4">
                <label class="block mb-2 font-semibold">{{ __('التاريخ المفضل للرحلة') }}</label>
                <input type="date" id="trip_date" name="trip_date" class="w-full border rounded-lg p-2">
            </div>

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

            <div id="bookingAlert" class="hidden mb-4 text-sm rounded-lg p-3"></div>

            <button id="submitBtn" class="bg-[#0284C7] text-white w-full py-3 rounded-lg font-bold">
                {{ __('تأكيد الحجز') }}
            </button>
        </form>
    </div>
</dialog>

<script>
    const bookingModal = document.getElementById('bookingModal');

    function openBookingModal(id, title, roomTypes) {
        document.getElementById('modal_package_id').value = id;
        document.getElementById('modal_package_title').value = title;

        const tripDateInput = document.getElementById('trip_date');
        tripDateInput.value = '';
        tripDateInput.min = new Date().toISOString().split('T')[0];

        const roomTypeWrapper = document.getElementById('modal_room_type_wrapper');
        const roomTypeSelect = document.getElementById('modal_room_type');
        roomTypeSelect.innerHTML = '';

        if (Array.isArray(roomTypes) && roomTypes.length > 0) {
            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.textContent = '{{ __('بدون ترقية غرفة') }}';
            roomTypeSelect.appendChild(defaultOption);

            roomTypes.forEach((room) => {
                const roomName = window.t(room.name);
                const option = document.createElement('option');
                option.value = roomName;
                option.textContent = room.extra_price > 0
                    ? `${roomName} (+${room.extra_price} جنيه للفرد/الليلة)`
                    : roomName;
                roomTypeSelect.appendChild(option);
            });

            roomTypeWrapper.classList.remove('hidden');
        } else {
            roomTypeWrapper.classList.add('hidden');
        }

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

    async function submitBooking(event) {
        event.preventDefault();

        const submitBtn = document.getElementById('submitBtn');
        submitBtn.disabled = true;

        const guests = (typeof guestsSelection !== 'undefined' && guestsSelection) ? guestsSelection : null;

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
                    rooms_count: guests ? guests.rooms : null,
                    adults_count: guests ? guests.adults : null,
                    children_count: guests ? guests.children : null,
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
