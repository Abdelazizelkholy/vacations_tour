<dialog id="bookingModal" class="rounded-2xl shadow-2xl backdrop:bg-gray-900/60 p-0 w-full max-w-md border-0">
    <div class="p-6 bg-white space-y-6">
        <div class="flex justify-between items-center border-b pb-3">
            <h3 class="text-lg font-bold">احجز باقتك</h3>
            <button type="button" onclick="closeBookingModal()" class="text-xl leading-none">&times;</button>
        </div>

        <form id="bookingForm" onsubmit="submitBooking(event)">
            @csrf
            <input type="hidden" id="modal_package_id" name="package_id">

            <div class="mb-4">
                <label class="block mb-2 font-semibold">الباقة</label>
                <input id="modal_package_title" class="w-full border rounded-lg p-2 bg-gray-100" readonly>
            </div>

            <div class="mb-4">
                <label class="block mb-2 font-semibold">الاسم بالكامل</label>
                <input id="customer_name" name="customer_name" class="w-full border rounded-lg p-2" required>
            </div>

            <div class="mb-4">
                <label class="block mb-2 font-semibold">رقم الهاتف</label>
                <input id="phone_number" name="phone_number" class="w-full border rounded-lg p-2" required>
            </div>

            <div id="bookingAlert" class="hidden mb-4 text-sm rounded-lg p-3"></div>

            <button id="submitBtn" class="bg-[#283575] text-white w-full py-3 rounded-lg font-bold">
                تأكيد الحجز
            </button>
        </form>
    </div>
</dialog>

<script>
    const bookingModal = document.getElementById('bookingModal');

    function openBookingModal(id, title) {
        document.getElementById('modal_package_id').value = id;
        document.getElementById('modal_package_title').value = title;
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
                }),
            });

            const data = await response.json();

            if (response.ok) {
                showBookingAlert(data.message, false);
                document.getElementById('bookingForm').reset();
                setTimeout(closeBookingModal, 1500);
            } else {
                showBookingAlert(data.message ?? 'حدث خطأ، برجاء المحاولة مرة أخرى.', true);
            }
        } finally {
            submitBtn.disabled = false;
        }
    }
</script>
