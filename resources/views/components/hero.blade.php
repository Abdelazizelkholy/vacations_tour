<section class="relative overflow-hidden text-white min-h-[55vh] md:min-h-[70vh] flex items-center pb-16">

    <video autoplay muted loop playsinline preload="auto"
           poster="https://upload.wikimedia.org/wikipedia/commons/b/b0/Nuweiba%2C_Beach%2C_Red_Sea%2C_Sinai%2C_Egypt.jpg"
           class="absolute inset-0 w-full h-full object-cover">
        <source src="{{ Storage::url('videos/hero-waves.webm') }}" type="video/webm">
    </video>
    <div class="absolute inset-0 bg-black/45"></div>

    <svg class="absolute bottom-0 left-0 w-full text-white/5" viewBox="0 0 1440 120" fill="currentColor" preserveAspectRatio="none">
        <path d="M0,64 C240,120 480,0 720,32 C960,64 1200,120 1440,64 L1440,120 L0,120 Z"/>
    </svg>

    <div class="relative w-full max-w-7xl mx-auto px-6 text-center md:text-right">
        <h1 class="text-4xl md:text-5xl font-black drop-shadow">{{ __('اكتشف مصر') }}</h1>
        <p class="mt-4 text-xl md:text-2xl italic font-semibold text-amber-300 drop-shadow">{{ __('مش بنبيع رحلة... بنصنع ذكريات') }}</p>
        <p class="mt-3 text-lg text-blue-100 drop-shadow">{{ __('استكشف أفضل الفنادق والباقات مع Vacations.') }}</p>

        <div class="mt-10 max-w-4xl mx-auto md:mx-0 bg-white rounded-2xl shadow-2xl p-2 flex flex-col md:flex-row md:items-stretch gap-1 md:gap-0">
            <div class="flex-[2] flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 transition">
                <x-heroicon-o-map-pin class="w-5 h-5 text-[#0284C7] shrink-0" />
                <div class="flex-1 text-right">
                    <label for="heroSearch" class="block text-[11px] font-semibold text-gray-400 tracking-wide">{{ __('الوجهة أو الفندق') }}</label>
                    <input type="text" id="heroSearch" oninput="applyFilters()" placeholder="{{ __('ابحث عن وجهة أو اسم فندق...') }}"
                           class="w-full outline-none text-gray-800 text-sm font-semibold text-right bg-transparent placeholder:font-normal placeholder:text-gray-400">
                </div>
            </div>

            <div class="hidden md:block w-px bg-gray-200 my-3"></div>
            <div class="md:hidden h-px bg-gray-100"></div>

            <div class="flex-1 flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 transition">
                <x-heroicon-o-calendar class="w-5 h-5 text-[#0284C7] shrink-0" />
                <div class="flex-1">
                    <label for="heroDateFrom" class="block text-[11px] font-semibold text-gray-400 tracking-wide">{{ __('من') }}</label>
                    <input type="date" id="heroDateFrom" onchange="syncHeroDates()"
                           class="w-full outline-none text-gray-800 text-sm font-semibold bg-transparent">
                </div>
            </div>

            <div class="hidden md:block w-px bg-gray-200 my-3"></div>
            <div class="md:hidden h-px bg-gray-100"></div>

            <div class="flex-1 flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 transition">
                <div class="flex-1">
                    <label for="heroDateTo" class="block text-[11px] font-semibold text-gray-400 tracking-wide">{{ __('إلى') }}</label>
                    <input type="date" id="heroDateTo" onchange="syncHeroDates()"
                           class="w-full outline-none text-gray-800 text-sm font-semibold bg-transparent">
                </div>
            </div>

            <div class="hidden md:block w-px bg-gray-200 my-3"></div>
            <div class="md:hidden h-px bg-gray-100"></div>

            <div class="relative flex-1">
                <button type="button" id="guestsToggle" onclick="toggleGuestsPopover()"
                        class="w-full h-full flex items-center gap-3 px-4 py-2.5 rounded-xl hover:bg-gray-50 transition text-right">
                    <x-heroicon-o-users class="w-5 h-5 text-[#0284C7] shrink-0" />
                    <div class="flex-1">
                        <label class="block text-[11px] font-semibold text-gray-400 tracking-wide">{{ __('عدد المسافرين') }}</label>
                        <span id="guestsSummary" class="text-sm font-semibold text-gray-800 whitespace-nowrap">{{ __('بالغين') }}: 2, {{ __('طفل') }}: 0</span>
                    </div>
                </button>

                <div id="guestsPopover" class="hidden absolute z-20 top-full mt-2 right-0 bg-white rounded-xl shadow-xl border border-gray-100 p-4 w-80 text-right text-gray-800">
                    <div class="flex items-center justify-between mb-4">
                        <select id="roomsCount" onchange="renderRoomRows()" class="border border-gray-300 rounded-lg px-2 py-1 text-sm text-gray-800">
                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="3">3</option>
                            <option value="4">4</option>
                        </select>
                        <label class="text-sm font-semibold text-gray-800">{{ __('الغرف') }}:</label>
                    </div>

                    <div id="roomRows" class="space-y-3 max-h-56 overflow-y-auto"></div>

                    <button type="button" onclick="confirmGuests()"
                            class="mt-4 w-full bg-emerald-600 hover:bg-emerald-700 text-white py-2 rounded-lg font-bold text-sm">
                        {{ __('اضغط موافق') }}
                    </button>
                </div>
            </div>

            <button type="button" onclick="document.getElementById('packages').scrollIntoView({ behavior: 'smooth' })"
                    class="bg-[#0284C7] text-white px-6 py-3 md:py-0 rounded-xl font-bold hover:bg-[#0369A1] transition flex items-center justify-center gap-2 shrink-0">
                <x-heroicon-o-magnifying-glass class="w-5 h-5" />
                {{ __('بحث') }}
            </button>
        </div>
    </div>

    <a href="https://commons.wikimedia.org/wiki/File:Waves_of_the_sea_(Video).webm"
       target="_blank" rel="noopener"
       class="absolute bottom-2 left-3 text-[10px] text-white/60 hover:text-white/90 transition">
        Video: Amada44 (CC BY-SA 4.0)
    </a>
</section>

<script>
    let guestsSelection = { rooms: 1, adults: 2, children: 0 };

    const roomLabel = @json(__('غرفة'));
    const adultsLabel = @json(__('بالغين'));
    const childrenLabel = @json(__('طفل'));

    function renderRoomRows() {
        const roomsCount = parseInt(document.getElementById('roomsCount').value, 10);
        const container = document.getElementById('roomRows');
        container.innerHTML = '';

        for (let i = 1; i <= roomsCount; i++) {
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2 text-sm text-gray-800 border-b border-gray-100 pb-2 last:border-b-0 last:pb-0';
            row.innerHTML = `
                <span class="text-gray-500 shrink-0">${roomLabel} ${i}:</span>
                <span class="flex items-center gap-1 text-gray-800">
                    ${adultsLabel}:
                    <select class="room-adults border border-gray-300 rounded-lg px-1 py-1 text-sm text-gray-800 bg-white">
                        ${[1, 2, 3, 4].map((n) => `<option value="${n}" ${n === 2 ? 'selected' : ''}>${n}</option>`).join('')}
                    </select>
                </span>
                <span class="flex items-center gap-1 text-gray-800">
                    ${childrenLabel}:
                    <select class="room-children border border-gray-300 rounded-lg px-1 py-1 text-sm text-gray-800 bg-white">
                        ${[0, 1, 2, 3].map((n) => `<option value="${n}">${n}</option>`).join('')}
                    </select>
                </span>
            `;
            container.appendChild(row);
        }
    }

    function toggleGuestsPopover() {
        document.getElementById('guestsPopover').classList.toggle('hidden');
    }

    function confirmGuests() {
        const roomsCount = parseInt(document.getElementById('roomsCount').value, 10);
        let totalAdults = 0;
        let totalChildren = 0;

        document.querySelectorAll('.room-adults').forEach((el) => totalAdults += parseInt(el.value, 10));
        document.querySelectorAll('.room-children').forEach((el) => totalChildren += parseInt(el.value, 10));

        guestsSelection = { rooms: roomsCount, adults: totalAdults, children: totalChildren };
        document.getElementById('guestsSummary').textContent = `${adultsLabel}: ${totalAdults}, ${childrenLabel}: ${totalChildren}`;
        document.getElementById('guestsPopover').classList.add('hidden');
    }

    document.addEventListener('click', (event) => {
        const popover = document.getElementById('guestsPopover');
        const toggle = document.getElementById('guestsToggle');
        if (!popover.contains(event.target) && !toggle.contains(event.target)) {
            popover.classList.add('hidden');
        }
    });

    renderRoomRows();
</script>
